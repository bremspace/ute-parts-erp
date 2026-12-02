<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Unduh backup cloud dari node client yang terpercaya (HMAC sync). */
class InternalBackupController extends Controller
{
    private function direktori(): string
    {
        return storage_path('app/backups');
    }

    /** @return array<int, \SplFileInfo> */
    private function berkas(): array
    {
        $dir = $this->direktori();
        if (! is_dir($dir)) {
            return [];
        }

        return collect(File::files($dir))
            ->filter(fn ($file) => preg_match('/^(backup|snapshot)-[A-Za-z0-9._-]+\.(sql\.gz|zip)$/', $file->getFilename()) === 1)
            ->sortByDesc(fn ($file) => $file->getMTime())
            ->values()
            ->all();
    }

    public function latest(): JsonResponse
    {
        $file = $this->berkas()[0] ?? null;
        if (! $file) {
            return response()->json([
                'success' => false, 'data' => null, 'message' => 'Belum ada backup di cloud.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'filename' => $file->getFilename(),
                'size' => $file->getSize(),
                'sha256' => hash_file('sha256', $file->getPathname()) ?: null,
                'created_at' => date('c', $file->getMTime()),
            ],
            'message' => 'Backup terbaru ditemukan.',
        ]);
    }

    public function download(string $filename): BinaryFileResponse|JsonResponse
    {
        if (preg_match('/^(backup|snapshot)-[A-Za-z0-9._-]+\.(sql\.gz|zip)$/', $filename) !== 1) {
            return response()->json([
                'success' => false, 'data' => null, 'message' => 'Nama berkas tidak valid.',
            ], 400);
        }

        $path = realpath($this->direktori().DIRECTORY_SEPARATOR.$filename);
        $dir = realpath($this->direktori());
        if (! $path || ! $dir || ! str_starts_with($path, $dir.DIRECTORY_SEPARATOR) || ! is_file($path)) {
            return response()->json([
                'success' => false, 'data' => null, 'message' => 'Berkas backup tidak ditemukan.',
            ], 404);
        }

        return response()->download($path, $filename);
    }
}
