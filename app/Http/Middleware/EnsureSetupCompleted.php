<?php

namespace App\Http\Middleware;

use App\Modules\Crm\Services\KonfigurasiService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\Response;

class EnsureSetupCompleted
{
    /**
     * Memeriksa apakah setup wizard pasca-instalasi awal / factory reset telah diselesaikan.
     * Jika belum selesai dan user memiliki wewenang administratif, arahkan ke /app/setup-wizard.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        // Jalur pengecualian untuk mencegah redirection loop
        if (
            $request->is('app/setup-wizard*') ||
            $request->is('app/client-bootstrap*') ||
            $request->is('app/sync/status*') ||
            $request->is('livewire*') ||
            $request->is('logout') ||
            $request->is('app/logout')
        ) {
            return $next($request);
        }

        $config = app(KonfigurasiService::class);
        $defaultCompleted = app()->runningUnitTests();
        $rawSetup = $config->get('app_setup_completed');
        $isSetupCompleted = $rawSetup === null ? $defaultCompleted : filter_var($rawSetup, FILTER_VALIDATE_BOOLEAN);

        $isClient = config('sync.node_role') === 'primary_store' && (bool) config('sync.client_mode');
        $synced = File::exists(storage_path('.synced_from_cloud'));

        if ($isClient && ! $isSetupCompleted) {
            $progresPath = storage_path('framework/sync-bootstrap-progress.json');
            $decoded = File::exists($progresPath) ? json_decode((string) File::get($progresPath), true) : null;
            $status = is_array($decoded) ? (string) ($decoded['status'] ?? '') : '';
            $updatedAt = is_array($decoded) ? (string) ($decoded['updated_at'] ?? '') : '';
            $stale = $updatedAt !== '' && now()->parse($updatedAt)->lt(now()->subSeconds(4200));
            $bootstrapBerjalan = $status === 'running' && ! $stale;

            // Selama bootstrap belum selesai, semua menu ditutup. Halaman
            // client-bootstrap (dan livewire/poll) tetap dikecualikan di atas.
            if (! $synced || $bootstrapBerjalan) {
                return redirect()->route('client.bootstrap');
            }

            // Data sudah datang dari cloud — wizard lokal tidak boleh jalan.
            $config->set(
                'app_setup_completed',
                true,
                'Client tidak menjalankan setup wizard; semua data bersumber dari cloud.'
            );
            $isSetupCompleted = true;
        }

        if (! $isSetupCompleted) {
            // Super Admin, Owner, atau yang berhak atas pengaturan diarahkan ke wizard dan WAJIB menyelesaikan tanpa bisa di-skip
            if ($user->hasRole(['super-admin', 'owner']) || $user->can('pengaturan.manage')) {
                return redirect()->route('setup.wizard');
            }

            // Staf lain tanpa wewenang setup tidak dapat masuk sebelum inisialisasi selesai
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Sistem sedang dalam tahap inisialisasi awal oleh Administrator. Silakan tunggu hingga setup selesai.',
            ]);
        }

        return $next($request);
    }
}
