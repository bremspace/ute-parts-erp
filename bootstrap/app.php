<?php

use App\Console\Commands\FixStoragePermissionsCommand;
use App\Console\Commands\ImagesBackfillToHostCommand;
use App\Console\Commands\NotifikasiRetryWaFailedCommand;
use App\Console\Commands\SidImportRaw;
use App\Console\Commands\SyncMediaUploadCommand;
use App\Console\Commands\SyncOnlineOrdersBackfillCommand;
use App\Console\Commands\SyncOnlineOrderStatusPushCommand;
use App\Console\Commands\SyncPushAllCommand;
use App\Http\Middleware\EnsureCabangSelected;
use App\Http\Middleware\EnsureLicenseValid;
use App\Http\Middleware\EnsurePelangganSesiAktif;
use App\Http\Middleware\EnsurePublicRouteOnCloud;
use App\Http\Middleware\EnsureSetupCompleted;
use App\Http\Middleware\ForceHttps;
use App\Http\Middleware\ForwardPublicWebhookToCloud;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetAssetUrl;
use App\Modules\Akunting\Jobs\DepresiasiAsetJob;
use App\Modules\Crm\Console\Commands\EksekusiBroadcastTerjadwal;
use App\Modules\Crm\Console\Commands\RecalcTierCommand;
use App\Modules\Hr\Jobs\HitungKpiBulananJob;
use App\Modules\Marketplace\Console\Commands\DuitkuHealthCommand;
use App\Modules\Marketplace\Console\Commands\DuitkuRekonCommand;
use App\Modules\Omnichannel\Services\ChannelSyncService;
use App\Modules\Rbac\Services\SessionManagementService;
use App\Modules\Servis\Console\Commands\CekBatasWaktuServisCommand;
use App\Modules\Sync\Middleware\VerifySyncSignature;
use App\Modules\Wms\Jobs\CycleCountJob;
use App\Modules\Wms\Jobs\ReorderOtomatisJob;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\HandleCors;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // F1-7: GET /healthz (db + queue check) — routes/web.php hot file,
        // diregistrasi via mekanisme additional-routing `then` milik ApplicationBuilder.
        then: function (): void {
            require __DIR__.'/../routes/healthz.php';
        },
    )
    ->withCommands(
        commands: [
            RecalcTierCommand::class,
            EksekusiBroadcastTerjadwal::class,
            SidImportRaw::class,
            CekBatasWaktuServisCommand::class,
            DuitkuHealthCommand::class,
            DuitkuRekonCommand::class,
            FixStoragePermissionsCommand::class,
            ImagesBackfillToHostCommand::class,
            SyncOnlineOrdersBackfillCommand::class,
            SyncOnlineOrderStatusPushCommand::class,
            NotifikasiRetryWaFailedCommand::class,
            SyncMediaUploadCommand::class,
            SyncPushAllCommand::class,
        ],
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Alias middleware Spatie Permission (dipakai semua route RBAC — PRD §3, Route middleware enforcement)
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,

            // Security middleware (T-28)
            'security.headers' => SecurityHeaders::class,
            'force.https' => ForceHttps::class,

            // Dynamic asset URL (T-30/T-31)
            'set.asset.url' => SetAssetUrl::class,

            // Enforce context cabang aktif di session (RBAC Multi-Cabang)
            'cabang.selected' => EnsureCabangSelected::class,

            // Enforce inisialisasi awal toko / post-factory reset
            'setup.completed' => EnsureSetupCompleted::class,

            // Penegakan sesi perangkat member (guard customer)
            'pelanggan.sesi' => EnsurePelangganSesiAktif::class,

            // Hybrid Sync verification middleware
            'verify.sync' => VerifySyncSignature::class,

            // Zona publik konsumen & webhook external dipusatkan di cloud
            'public.cloud' => EnsurePublicRouteOnCloud::class,
            'webhook.cloud' => ForwardPublicWebhookToCloud::class,
        ]);

        // Redirect publik harus terjadi SEBELUM auth: guest /account di toko
        // harus ke cloud, bukan ke form login lokal.
        $middleware->priority([
            EnsurePublicRouteOnCloud::class,
            ForwardPublicWebhookToCloud::class,
        ]);

        // Arahkan guest sesuai zona: /app/* ke backoffice login, lainnya ke customer login
        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->is('app') || $request->is('app/*')) {
                return route('login');
            }

            return route('customer.login');
        });

        // Sanctum SPA cookie-session auth on /api/* (T-32)
        $middleware->statefulApi();

        // Trust proxies for reverse proxy / load balancer (T-28).
        // JANGAN pakai '*': header X-Forwarded-* bisa dipalsukan dari internet.
        // Default hanya loopback + private network. Untuk Cloudflare / proxy publik,
        // set TRUSTED_PROXIES di .env dengan IP/CIDR proxy tersebut (dipisah koma).
        $trustedProxies = array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('TRUSTED_PROXIES', '127.0.0.1,::1,10.0.0.0/8,172.16.0.0/12,192.168.0.0/16'))
        )));
        $middleware->trustProxies(
            at: $trustedProxies,
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO,
        );

        // Set dynamic asset URL based on request host (IP vs domain)
        $middleware->web(prepend: [SetAssetUrl::class]);

        // Enforcement Lisensi Hardware Mesin (Anti-Duplikasi Aplikasi) - Hanya aktif jika BREMSPACE_LICENSE_ENABLED=true
        if (filter_var(env('BREMSPACE_LICENSE_ENABLED', false), FILTER_VALIDATE_BOOLEAN)) {
            $middleware->web(prepend: [EnsureLicenseValid::class]);
        }

        // Apply security headers to all responses
        $middleware->web(append: [SecurityHeaders::class]);
        $middleware->api(append: [SecurityHeaders::class]);
        $middleware->web(prepend: [HandleCors::class]);
        $middleware->api(prepend: [HandleCors::class]);

        // Force HTTPS in production (T-28)
        $middleware->web(prepend: [ForceHttps::class]);
        $middleware->api(prepend: [ForceHttps::class]);

        // Webhook Duitku & Omnichannel bebas CSRF (incoming server-to-server POST)
        $middleware->validateCsrfTokens(except: [
            'webhook/duitku',
            'webhook/channel/*',
            'webhook/qris-notif',
            'api/webhook/qris-notif',
            'api/payment/check-status',
        ]);
    })
    ->withSchedule(function (Schedule $schedule): void {
        // Rekalkulasi tier membership harian (PRD §4.4) — cloud saja; client menerima via sync.
        $schedule->command('tier:recalc')
            ->dailyAt('01:00')
            ->withoutOverlapping()
            ->when(fn (): bool => ! (bool) config('sync.client_mode'));

        // Upload foto hasil input lokal client → cloud lewat antrean media.
        $schedule->command('sync:media-upload')
            ->everyFiveMinutes()
            ->withoutOverlapping()
            ->onOneServer();

        // [IMAGE HOST] Scanner gambar. Jeda diatur dari UI (default 20 menit);
        // command yang sendiri yang mengecek due-time via cache.
        $schedule->command('images:sync-from-host')
            ->everyMinute()
            ->withoutOverlapping()
            ->onOneServer();

        // Garbage collection file orphan di host gambar (cloud punya akses penuh).
        $schedule->command('image-host:gc --days=7')
            ->dailyAt('03:45')
            ->withoutOverlapping();

        // [T-23] Eksekusi broadcast terjadwal tiap menit (satu registrasi saja;
        // cache lock mencegah invocation paralel antar scheduler).
        $schedule->command('crm:broadcast-terjadwal')
            ->everyMinute()
            ->withoutOverlapping()
            ->onOneServer();

        // [F1-6] Backup database harian 02:00 (mysqldump gzip, rotasi 7 hari) + siang 13:00
        $schedule->command('ute:backup')->dailyAt('02:00');
        $schedule->command('ute:backup')->dailyAt('13:00');

        // Health-check & self-healing auto-recovery tiap 10 menit
        $schedule->command('ute:db-health-check --auto-restore')
            ->everyTenMinutes()
            ->withoutOverlapping();

        // [F1-5] Reorder otomatis harian 03:00 (queue: stok < minimum → usulan PO)
        $schedule->job(ReorderOtomatisJob::class)->dailyAt('03:00');

        // [T-03] Rekonsiliasi & ekspirasi order Duitku — 04:00 (setelah reorder;
        // order menunggu_pembayaran lewat expiryPeriod ditanya via transactionStatus:
        // lunas → jalur prosesLunas idempoten; batal/pending-lewat-expiry → kadaluarsa).
        $schedule->command('duitku:rekon')
            ->dailyAt('04:00')
            ->withoutOverlapping();

        // [F3-7] Cycle count — cek jadwal jatuh tempo (hari/jam per schedule) → generate
        // sample task acak (queue database; hourly agar hormati field `jam` tiap jadwal)
        $schedule->job(CycleCountJob::class)->hourlyAt('17');

        // [F3-8b] KPI karyawan bulanan — hitung ulang tiap awal bulan 00:30
        $schedule->job(HitungKpiBulananJob::class)->monthlyOn(1, '00:30');

        // [B-10d / P1-4] Depresiasi aset tetap bulanan — job-nya sudah ada sejak
        // F3-3 tapi BELUM terdaftar di scheduler sehingga tidak pernah jalan.
        // Jalankan tgl 1 jam 01:30 (sepi, setelah KPI 00:30) untuk periode bulan
        // sebelumnya. Idempoten per periode (depresiasi_terakhir_bulan + cek
        // jurnal existing) jadi aman dijalankan dobel.
        // withoutOverlapping(): cegah 2 invocation tumpang tindih di server 1GB.
        $schedule->job(DepresiasiAsetJob::class)
            ->name(DepresiasiAsetJob::class)
            ->monthlyOn(1, '01:30')
            ->withoutOverlapping();

        // [PERM-1] Safety net: perbaiki permission storage harian 05:00
        // Mencegah 500 "touch(): Utime failed" jika CLI (root) regenerasi cache
        $schedule->command('ute:fix-permissions --force')->dailyAt('05:00');

        // [MEMBER] Ingatkan owner atas pendaftaran member yang mengendap > 12 jam
        // (member tak bisa login selama status masih pending).
        $schedule->command('ute:ingatkan-approval-member')->dailyAt('09:00')->withoutOverlapping();

        // [SES] Bersihkan sesi perangkat kedaluwarsa (staf & member) — jaga tabel
        // device session tetap kecil di server 1GB.
        $schedule->call(function () {
            $service = app(SessionManagementService::class);
            $service->cleanupExpired(30);
            $service->cleanupExpiredPelanggan(120);
        })->name('cleanup-device-sessions')->dailyAt('05:30')->withoutOverlapping();

        // Refresh token OAuth marketplace sebelum kedaluwarsa (tiap 2 jam)
        $schedule->call(function () {
            app(ChannelSyncService::class)->refreshExpiredTokens();
        })->name('refresh-marketplace-tokens')->everyTwoHours()->withoutOverlapping();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (QueryException|PDOException $e, Request $request) {
            $msg = $e->getMessage();
            $isConnectionFailure = str_contains($msg, 'Connection refused')
                || str_contains($msg, '[2002]')
                || str_contains($msg, 'No such file or directory')
                || str_contains($msg, 'Access denied for user');

            if ($isConnectionFailure) {
                if ($request->is('api/*') || $request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Layanan database tidak dapat dihubungi (Connection refused). Pastikan service MySQL sedang aktif atau gunakan SQLite.',
                    ], 503);
                }

                $dbHost = env('DB_HOST', '127.0.0.1');
                $dbPort = env('DB_PORT', '3306');
                $dbName = env('DB_DATABASE', 'erp_pos_db');
                if (app()->bound('config')) {
                    $dbHost = config('database.connections.mysql.host', $dbHost);
                    $dbPort = config('database.connections.mysql.port', $dbPort);
                    $dbName = config('database.connections.mysql.database', $dbName);
                }

                if (app()->bound('view')) {
                    $html = view('errors.database-connect', [
                        'errorMessage' => $msg,
                        'dbHost' => $dbHost,
                        'dbPort' => $dbPort,
                        'dbName' => $dbName,
                    ])->render();

                    return new Response($html, 503, ['Content-Type' => 'text/html; charset=UTF-8']);
                }
            }

            return null;
        });
    })->create();
