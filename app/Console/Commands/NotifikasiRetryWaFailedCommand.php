<?php

namespace App\Console\Commands;

use App\Modules\Notifikasi\Jobs\KirimNotifikasiJob;
use App\Modules\Notifikasi\Models\NotifikasiKeluar;
use Illuminate\Console\Command;

class NotifikasiRetryWaFailedCommand extends Command
{
    protected $signature = 'notifikasi:retry-wa-failed {--limit=100 : Maksimum notifikasi WA gagal yang dikirim ulang}';

    protected $description = 'Kirim ulang notifikasi WhatsApp yang gagal setelah kredensial gateway diperbaiki';

    public function handle(): int
    {
        $limit = max(1, min(500, (int) $this->option('limit')));
        $rows = NotifikasiKeluar::where('tipe', 'wa')
            ->where('status', 'gagal')
            ->orderBy('id')
            ->limit($limit)
            ->get();

        foreach ($rows as $row) {
            $row->update(['status' => 'pending', 'error' => null]);
            KirimNotifikasiJob::dispatch($row->id);
        }

        $this->info('Diantrekan ulang '.$rows->count().' notifikasi WA yang gagal.');

        return self::SUCCESS;
    }
}
