<?php

use App\Modules\Crm\Jobs\DispatchBroadcastKampanyeJob;
use App\Modules\Crm\Models\KampanyeBroadcast;
use App\Modules\Hr\Jobs\HitungKpiBulananJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('servis:cek-batas-waktu')->everyTenMinutes();
Schedule::command('duitku:rekon')->everyTenMinutes();

// Dispatch kampanye broadcast terjadwal yang sudah jatuh tempo
Schedule::call(function (): void {
    KampanyeBroadcast::where('status', 'dijadwalkan')
        ->whereNotNull('dijadwalkan_at')
        ->where('dijadwalkan_at', '<=', now())
        ->pluck('id')
        ->each(fn (int $id) => DispatchBroadcastKampanyeJob::dispatch($id));
})->name('crm:dispatch-scheduled-broadcast')->everyMinute()->withoutOverlapping(10);

// [F3-8b] Otomatis hitung KPI bulanan seluruh karyawan tiap tanggal 1 jam 01:00
Schedule::job(new HitungKpiBulananJob)->monthlyOn(1, '01:00');

// Ucapan ulang tahun member — hanya di cloud agar tidak dobel dengan client.
Schedule::command('crm:ucapan-ulang-tahun')
    ->dailyAt('08:00')
    ->withoutOverlapping(10)
    ->when(fn (): bool => config('sync.node_role') !== 'primary_store');

// Hybrid Sync Scheduler — aktif pada node mana pun yang punya remote_url.
$shouldRunSync = fn (): bool => (bool) config('sync.enabled')
    && ! empty(config('sync.remote_url'));

Schedule::command('sync:flush --batch')
    ->everyMinute()
    ->withoutOverlapping(10)
    ->when($shouldRunSync);

Schedule::command('sync:pull')
    ->everyMinute()
    ->withoutOverlapping(10)
    ->when($shouldRunSync);

// Foto hasil upload lokal dikirim ke cloud, lalu dibersihkan antreannya oleh sync:flush.
Schedule::command('sync:media-upload')
    ->everyFiveMinutes()
    ->withoutOverlapping(10)
    ->when(fn (): bool => $shouldRunSync() && config('sync.node_role') === 'primary_store');
