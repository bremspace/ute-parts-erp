<?php

namespace App\Modules\Notifikasi\Jobs;

use App\Modules\Notifikasi\Services\WhatsAppGatewayService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

/**
 * Kirim kode OTP lewat queue (database driver + Supervisor).
 * Request tidak boleh menunggu gateway WA — aturan WAIBS: notifikasi via queue.
 */
class KirimOtpWaJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 60;

    public function __construct(
        public string $phone,
        public string $otp,
        public string $purpose = 'register',
    ) {}

    public function handle(WhatsAppGatewayService $gateway): void
    {
        $gateway->kirim(
            $this->phone,
            'Kode OTP registrasi Anda: '.$this->otp.'. Berlaku 5 menit.'
        );
    }

    public function failed(?Throwable $exception = null): void
    {
        // OTP tetap tersimpan di cache; user bisa minta kirim ulang.
        // Jangan log OTP atau nomor penuh.
        report($exception);
    }
}
