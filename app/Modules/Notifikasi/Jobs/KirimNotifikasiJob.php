<?php

namespace App\Modules\Notifikasi\Jobs;

use App\Modules\Notifikasi\Models\NotifikasiKeluar;
use App\Modules\Notifikasi\Services\WhatsAppGatewayService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Queue job untuk kirim notifikasi outbound (WA/email/inapp).
 * Provider WA (Fonnte/Wablas) placeholder — user pilih provider, hook siap.
 *
 * PRD §4.9 & §7: notifikasi wajib lewat queue (database driver + Supervisor).
 */
class KirimNotifikasiJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(
        public int $notifikasiId
    ) {}

    public function handle(): void
    {
        $log = NotifikasiKeluar::find($this->notifikasiId);

        // `terlewat` = sengaja dimatikan lewat template WA; tidak perlu dikirim.
        if (! $log || in_array($log->status, ['terkirim', 'terlewat'], true)) {
            return;
        }

        // Client tidak pernah mengirim WA sendiri. Baris notifikasi sudah
        // disinkronkan ke cloud lewat notifikasi_keluar.upsert; cloud yang
        // menjalankan KirimNotifikasiJob dengan gateway WA aktif.
        if ($log->tipe === 'wa' && config('sync.enabled') && config('sync.node_role') === 'primary_store') {
            $log->update([
                'status' => 'terkirim',
                'error' => 'Diteruskan ke cloud untuk pengiriman WhatsApp.',
            ]);

            return;
        }

        try {
            $sent = match ($log->tipe) {
                'email' => $this->kirimEmail($log),
                'wa' => $this->kirimWhatsApp($log),
                default => true, // inapp — handled by database notification, no outbound
            };

            // Metode channel yang gagal sudah menandai status failed. Jangan
            // menimpanya menjadi terkirim hanya karena match selesai.
            if ($sent) {
                $log->update(['status' => 'terkirim', 'error' => null]);
            }
        } catch (\Exception $e) {
            $log->update([
                'status' => 'gagal',
                'error' => $e->getMessage(),
            ]);

            Log::error("Notifikasi {$log->tipe} gagal: {$e->getMessage()}", [
                'notifikasi_id' => $log->id,
                'tujuan' => $log->tujuan,
            ]);

            throw $e; // re-throw agar queue retry
        }
    }

    protected function kirimEmail(NotifikasiKeluar $log): bool
    {
        if (! filled($log->tujuan)) {
            $this->tandaiGagal($log, 'Tujuan email belum tersedia.');

            return false;
        }

        // Menggunakan mail driver dari config (log di local, SMTP di production)
        Mail::raw($log->konten, function ($message) use ($log) {
            $message->to($log->tujuan)
                ->subject($log->judul ?? ('Notifikasi '.config('app.name', 'Bremspace')));
        });

        return true;
    }

    protected function kirimWhatsApp(NotifikasiKeluar $log): bool
    {
        /**
         * Semua provider (Fonnte/Wablas/Custom/OpenWA) lewat satu pintu:
         * WhatsAppGatewayService. Kredensial dimask, timeout terpasang, dan
         * pesan error tidak memuat token.
         */
        $hasil = app(WhatsAppGatewayService::class)->kirim($log->tujuan, (string) $log->konten);

        if ($hasil['ok']) {
            return true;
        }

        $error = (string) $hasil['error'];

        if ($hasil['retryable'] && $this->attempts() < $this->tries) {
            $log->update([
                'status' => 'pending',
                'error' => 'Menunggu kirim ulang: '.$error,
            ]);

            Log::info("WA transient error, retrying (attempt {$this->attempts()}/{$this->tries})", [
                'notifikasi_id' => $log->id,
                'error' => $error,
            ]);
            $this->release($this->backoff);

            return false;
        }

        $this->tandaiGagal($log, $error);

        return false;
    }

    protected function tandaiGagal(NotifikasiKeluar $log, string $error): void
    {
        $log->update([
            'status' => 'gagal',
            'error' => $error,
        ]);

        Log::warning("Notifikasi {$log->tipe} gagal: {$error}", [
            'notifikasi_id' => $log->id,
            'tujuan' => $log->tujuan,
        ]);
    }

    public function failed(\Throwable $exception): void
    {
        Log::error("KirimNotifikasiJob permanent fail for notifikasi #{$this->notifikasiId}: {$exception->getMessage()}");
    }
}
