<?php

namespace App\Console\Commands;

use App\Modules\Crm\Models\Pelanggan;
use App\Modules\Notifikasi\Models\NotifikasiKeluar;
use App\Modules\Notifikasi\Services\NotificationService;
use Illuminate\Console\Command;

class KirimUcapanUlangTahun extends Command
{
    protected $signature = 'crm:ucapan-ulang-tahun {--dry-run : Tampilkan calon penerima tanpa mengirim}';

    protected $description = 'Kirim ucapan ulang tahun otomatis ke member yang berulang tahun hari ini';

    public function handle(NotificationService $notif): int
    {
        $today = now();
        $dryRun = (bool) $this->option('dry-run');

        $calon = Pelanggan::query()
            ->whereMonth('tanggal_lahir', $today->month)
            ->whereDay('tanggal_lahir', $today->day)
            ->whereIn('status', ['aktif', 'approved'])
            ->whereNotNull('telepon')
            ->where('telepon', '!=', '')
            ->orderBy('id')
            ->get();

        $terkirim = 0;
        $dilewati = 0;
        foreach ($calon as $pelanggan) {
            $judul = 'Selamat Ulang Tahun, '.$pelanggan->nama.'!';
            $sudah = NotifikasiKeluar::where('judul', $judul)
                ->whereDate('created_at', $today->toDateString())
                ->exists();
            if ($sudah) {
                $dilewati++;
                continue;
            }

            if ($dryRun) {
                $this->line($pelanggan->nama.' — '.$pelanggan->telepon);
                continue;
            }

            $notif->kirim('wa', $pelanggan->telepon, $judul, '', [
                'audience' => 'pelanggan',
                'kategori' => 'crm',
                'pelanggan_id' => $pelanggan->id,
                'wa_template' => 'birthday_member',
                'wa_judul' => $judul,
                'wa_vars' => [
                    'nama' => $pelanggan->nama,
                    'tier' => $pelanggan->tierMembership?->nama ?? 'Member',
                    'nama_toko' => config('app.name', 'UTEParts'),
                ],
            ]);
            $terkirim++;
        }

        $this->info('Ulang tahun: '.count($calon).' calon, '.$terkirim.' dikirim, '.$dilewati.' sudah pernah.');
        return self::SUCCESS;
    }
}
