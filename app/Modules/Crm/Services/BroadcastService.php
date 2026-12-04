<?php

namespace App\Modules\Crm\Services;

use App\Modules\Crm\Models\KampanyeBroadcast;
use App\Modules\Crm\Models\Pelanggan;
use App\Modules\Crm\Models\VoucherCode;
use App\Modules\Notifikasi\Models\NotifikasiKeluar;
use App\Modules\Notifikasi\Services\NotificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * [T-23] Broadcast lengkap: segment, kirim sekarang/jadwal, log per penerima (anti dobel).
 * Prinsip: 1 kampanye → 1 notifikasi per pelanggan; duplikat (konten+target sama) ditolak.
 */
class BroadcastService
{
    /**
     * Segment types yang didukung oleh resolver.
     *
     * @var list<string>
     */
    public const SEGMENT_TYPES = [
        'tier',
        'reseller',
        'belum_belanja_hari',
        'birthday_month',
        'birthday_day',
        'cabang_id',
        'tipe_konsumen',
        'belum_pernah_belanja',
    ];

    public function __construct(
        protected NotificationService $notifService
    ) {}

    /**
     * Bangun query target di SQL; caller dapat memproses hasilnya per chunk.
     * Eager load tier untuk menghindari N+1 saat mempersonalisasi pesan.
     *
     * @return Builder<Pelanggan>
     */
    public function resolveTarget(KampanyeBroadcast $kampanye): Builder
    {
        $target = Pelanggan::query()
            ->with('tierMembership')
            ->orderBy('id');

        if ($kampanye->channel === 'wa') {
            $target->whereNotNull('telepon')->where('telepon', '!=', '');
        } elseif ($kampanye->channel === 'email') {
            $target->whereNotNull('email')->where('email', '!=', '');
        }

        $segments = $kampanye->segment ?? [];

        foreach ($segments as $seg) {
            if (! is_array($seg)) {
                continue;
            }

            switch ($seg['tipe'] ?? '') {
                case 'tier':
                    if (array_key_exists('nilai', $seg) && $seg['nilai'] !== null && $seg['nilai'] !== '') {
                        $target->where('tier_membership_id', $seg['nilai']);
                    }
                    break;
                case 'reseller':
                    $isReseller = array_key_exists('nilai', $seg) && $seg['nilai'] !== null
                        ? filter_var($seg['nilai'], FILTER_VALIDATE_BOOLEAN)
                        : true;
                    $target->where('is_reseller', $isReseller);
                    break;
                case 'belum_belanja_hari':
                    if (! empty($seg['nilai'])) {
                        $target->whereDoesntHave(
                            'transaksi',
                            fn ($q) => $q->whereIn('status', ['selesai', 'lunas'])->where('created_at', '>=', now()->subDays((int) $seg['nilai']))
                        );
                    }
                    break;
                case 'birthday_month': // [T-37] Promo ulang tahun: semua pelanggan yg lahir di bulan ini
                    if (! empty($seg['nilai'])) {
                        $target->whereMonth('tanggal_lahir', (int) $seg['nilai']);
                    }
                    break;
                case 'birthday_day': // [T-37] Kombinasi month+day = tepat tanggal lahir
                    if (! empty($seg['nilai'])) {
                        $target->whereDay('tanggal_lahir', (int) $seg['nilai']);
                    }
                    break;
                case 'cabang_id':
                    if (! empty($seg['nilai'])) {
                        $target->where('cabang_id', (int) $seg['nilai']);
                    }
                    break;
                case 'tipe_konsumen':
                    if (! empty($seg['nilai'])) {
                        $target->where('tipe_konsumen', (string) $seg['nilai']);
                    }
                    break;
                case 'belum_pernah_belanja':
                    $target->whereDoesntHave(
                        'transaksi',
                        fn ($q) => $q->whereIn('status', ['selesai', 'lunas'])
                    );
                    break;
            }
        }

        return $target;
    }

    public function kirimSekarang(KampanyeBroadcast $kampanye): KampanyeBroadcast
    {
        // Anti-dobel: kalau sudah terkirim sukses, jangan kirim ulang
        if ($kampanye->status === 'terkirim') {
            return $kampanye;
        }

        // Idempotency: cek apakah sudah ada notifikasi untuk kampanye ini
        if (NotifikasiKeluar::where('kampanye_broadcast_id', $kampanye->id)->exists()) {
            $kampanye->update(['status' => 'terkirim', 'dikirim_at' => now()]);

            return $kampanye;
        }

        $kampanye->loadMissing('voucherCampaign');
        $voucherCampaign = $kampanye->voucherCampaign;
        $nilaiVoucherText = '';
        $expiredVoucherText = '';
        if ($voucherCampaign) {
            $nilaiVoucherText = $voucherCampaign->tipe_potongan === 'persen'
                ? rtrim(rtrim(number_format((float) $voucherCampaign->nilai_potongan, 2, '.', ''), '0'), '.').'%'
                : 'Rp '.number_format((float) $voucherCampaign->nilai_potongan, 0, ',', '.');
            $expiredVoucherText = $voucherCampaign->berakhir_at?->format('d/m/Y') ?? '-';
        }

        $targets = $this->resolveTarget($kampanye);
        $totalTarget = 0;
        $terkirim = 0;
        $gagal = 0;

        // Jangan get() seluruh pelanggan: query difilter di SQL, lalu outbox ditulis per chunk.
        $targets->chunkById(100, function (Collection $pelangganList) use (
            $kampanye,
            $voucherCampaign,
            $nilaiVoucherText,
            $expiredVoucherText,
            &$totalTarget,
            &$terkirim,
            &$gagal
        ): void {
            foreach ($pelangganList as $pelanggan) {
                $totalTarget++;
                $kodeVoucher = '';
                $linkVoucher = '';

                if ($voucherCampaign) {
                    if ($voucherCampaign->mode_kode === 'unique_batch') {
                        $assigned = VoucherCode::where('voucher_campaign_id', $voucherCampaign->id)
                            ->where('status', 'aktif')
                            ->where('assigned_pelanggan_id', $pelanggan->id)
                            ->first();
                        if (! $assigned) {
                            $assigned = VoucherCode::where('voucher_campaign_id', $voucherCampaign->id)
                                ->where('status', 'aktif')
                                ->whereNull('assigned_pelanggan_id')
                                ->where('terpakai_count', 0)
                                ->first();
                            if ($assigned) {
                                $assigned->update(['assigned_pelanggan_id' => $pelanggan->id]);
                            }
                        }
                        $kodeVoucher = $assigned?->kode ?? '';
                    } else {
                        $kodeVoucher = (string) ($voucherCampaign->kode_utama ?? '');
                    }

                    if ($kodeVoucher !== '') {
                        $linkVoucher = url('/v/'.$kodeVoucher);
                    }
                }

                $konten = str_replace(
                    ['{nama}', '{tier}', '{kode_voucher}', '{nilai_voucher}', '{expired_voucher}', '{link_voucher}'],
                    [
                        $pelanggan->nama,
                        $pelanggan->tierMembership?->nama ?? 'Member',
                        $kodeVoucher,
                        $nilaiVoucherText,
                        $expiredVoucherText,
                        $linkVoucher,
                    ],
                    $kampanye->pesan
                );

                try {
                    $tujuan = match ($kampanye->channel) {
                        'wa' => $pelanggan->telepon,
                        'email' => $pelanggan->email,
                        default => null,
                    };

                    $payload = [
                        'pelanggan_id' => $pelanggan->id,
                        'kampanye_id' => $kampanye->id,
                        'audience' => 'pelanggan',
                    ];
                    if ($kodeVoucher !== '') {
                        $payload['kode_voucher'] = $kodeVoucher;
                    }

                    // Broadcast WA tetap memakai pesan kampanye, tetapi dapat
                    // dimatikan/dibungkus lewat template global `broadcast`.
                    if ($kampanye->channel === 'wa') {
                        $payload['wa_template'] = 'broadcast';
                        $payload['wa_judul'] = $kampanye->judul;
                        $payload['wa_vars'] = [
                            'nama' => $pelanggan->nama,
                            'tier' => $pelanggan->tierMembership?->nama ?? 'Member',
                            'pesan' => $konten,
                            'kode_voucher' => $kodeVoucher,
                            'nilai_voucher' => $nilaiVoucherText,
                            'expired_voucher' => $expiredVoucherText,
                            'link_voucher' => $linkVoucher,
                        ];
                    }

                    $this->notifService->kirim(
                        $kampanye->channel,
                        $tujuan,
                        $kampanye->judul,
                        $konten,
                        $payload,
                        $kampanye->id
                    );
                    $terkirim++;
                } catch (\Throwable) {
                    $gagal++;
                }
            }
        });

        $kampanye->update([
            'status' => $gagal === 0 ? 'terkirim' : 'terkirim_sebagian',
            'dikirim_at' => now(),
            'total_target' => $totalTarget,
            'total_terkirim' => $terkirim,
            'total_gagal' => $gagal,
        ]);

        return $kampanye;
    }

    public function logPengiriman(int $kampanyeId): LengthAwarePaginator
    {
        return NotifikasiKeluar::where('kampanye_broadcast_id', $kampanyeId)
            ->orderByDesc('id')
            ->paginate(100);
    }
}
