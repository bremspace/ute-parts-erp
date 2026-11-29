<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Throwable;

class GitDeployWebhookController extends Controller
{
    /**
     * Webhook deployment otomatis saat push ke branch produksi.
     *
     * URL: POST /webhook/git-deploy
     * Autentikasi (pilih salah satu):
     * - GitHub: header X-Hub-Signature-256 (HMAC SHA256 dari raw body)
     * - GitLab: header X-Gitlab-Token
     * - Gitea : header X-Gitea-Token
     * - Bearer token via header Authorization
     *
     * Secret TIDAK diterima lewat query/body URL agar tidak bocor di log.
     */
    public function handle(Request $request): JsonResponse
    {
        $secret = (string) (config('services.git_deploy.secret') ?: '');
        if ($secret === '') {
            return response()->json([
                'success' => false,
                'message' => 'Git Deploy webhook belum diaktifkan (GIT_DEPLOY_SECRET kosong).',
            ], 403);
        }

        if (! $this->isAuthorized($request, $secret)) {
            Log::warning('Git Deploy: kredensial tidak valid.', [
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak.',
            ], 401);
        }

        $branch = (string) (config('services.git_deploy.branch') ?: 'main');
        if ($branch === '' || ! preg_match('/^[A-Za-z0-9._\/-]+$/', $branch)) {
            return response()->json([
                'success' => false,
                'message' => 'Konfigurasi branch tidak valid.',
            ], 400);
        }

        // Hanya deploy untuk event push ke branch produksi. GitHub mengirim
        // event "ping" saat webhook didaftarkan — itu harus diabaikan, bukan error.
        $event = strtolower((string) (
            $request->header('X-GitHub-Event')
            ?: $request->header('X-Gitlab-Event')
            ?: $request->header('X-Gitea-Event')
            ?: ''
        ));
        if ($event !== '' && ! in_array($event, ['push', 'push hook'], true)) {
            return response()->json([
                'success' => true,
                'message' => 'Event bukan push, diabaikan.',
            ], 200);
        }

        $ref = $request->json('ref')
            ?: $request->header('X-Gitlab-Ref')
            ?: $request->header('X-Gitea-Ref');
        if (is_string($ref) && $ref !== '' && $ref !== 'refs/heads/'.$branch) {
            return response()->json([
                'success' => true,
                'message' => 'Push ke branch lain, diabaikan.',
            ], 200);
        }

        // Cegah dua deploy bersamaan (mis. push dua kali berdekatan).
        $lock = null;
        try {
            $lock = Cache::lock('git-deploy:'.base_path(), 300);
            if (! $lock->get()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Deploy lain masih berjalan.',
                ], 429);
            }
        } catch (Throwable) {
            // Cache store tidak mendukung lock — tetap lanjut tanpa lock.
            $lock = null;
        }

        try {
            $baseDir = base_path();

            // Jalankan per command terpisah sebagai array: tidak ada shell,
            // sehingga tidak ada injeksi lewat nama branch/path.
            $steps = [
                ['git', 'pull', '--no-rebase', 'origin', $branch],
                [PHP_BINARY, 'artisan', 'migrate', '--force'],
                [PHP_BINARY, 'artisan', 'optimize:clear'],
            ];

            foreach ($steps as $command) {
                $step = basename((string) ($command[0] ?? '')).' '.((string) ($command[1] ?? ''));
                $result = Process::path($baseDir)->timeout(600)->run($command);

                if (! $result->successful()) {
                    $error = Str::limit(trim($result->errorOutput()."\n".$result->output()), 1000);
                    Log::error('Git Deploy gagal: '.$step, ['detail' => $error]);

                    return response()->json([
                        'success' => false,
                        'message' => 'Deploy gagal pada langkah '.$step.'. Detail ada di log server.',
                    ], 500);
                }
            }

            // OPcache shared PHP-FPM hanya bisa di-reset dari dalam request FPM.
            // optimizing CLI tidak punya OPcache yang sama dengan worker web.
            $opcacheReset = false;
            if (function_exists('opcache_reset')) {
                $opcacheReset = (bool) @opcache_reset();
            }

            Log::info('Git Deploy sukses.', [
                'branch' => $branch,
                'opcache_reset' => $opcacheReset,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Deploy berhasil.',
                'opcache_reset' => $opcacheReset,
            ]);
        } finally {
            if ($lock !== null) {
                try {
                    $lock->release();
                } catch (Throwable) {
                    // Abaikan: lock akan kedaluwarsa sendiri.
                }
            }
        }
    }

    /** Verifikasi HMAC GitHub / token header. Query param sengaja tidak dipakai. */
    private function isAuthorized(Request $request, string $secret): bool
    {
        $signature = (string) $request->header('X-Hub-Signature-256', '');
        if ($signature !== '' && str_starts_with($signature, 'sha256=')) {
            $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);
            if (hash_equals($expected, $signature)) {
                return true;
            }
        }

        $token = $request->bearerToken()
            ?: $request->header('X-Gitlab-Token')
            ?: $request->header('X-Gitea-Token');

        return is_string($token) && $token !== '' && hash_equals($secret, $token);
    }
}
