<?php

namespace App\Modules\Pos\Livewire;

use App\Modules\Akunting\Services\JurnalService;
use App\Modules\Akunting\Services\PajakService;
use App\Modules\Crm\Services\PelangganService;
use App\Modules\Marketplace\Models\Pengiriman;
use App\Modules\Notifikasi\Services\NotificationService;
use App\Modules\Pos\Models\Transaksi;
use App\Modules\Pos\Models\TransaksiItem;
use App\Modules\Pos\Services\PembayaranPesananOnlineService;
use App\Modules\Rbac\Models\Cabang;
use App\Modules\Rbac\Traits\PunyaRiwayatAktivitas;
use App\Modules\Wms\Models\Gudang;
use App\Modules\Wms\Models\StokItem;
use App\Modules\Wms\Services\LokasiBarangService;
use App\Modules\Wms\Services\StokDeductionService;
use App\Traits\ParsesNominal;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * @property-read array $lokasiSelectedOrder
 * @property-read array $lokasiPickupOrder
 */
class PesananOnlineIndex extends Component
{
    use ParsesNominal;
    use PunyaRiwayatAktivitas;
    use WithPagination;

    public string $statusFilter = 'lunas'; // 'semua' | 'lunas' | 'menunggu_pembayaran' | 'diproses' | 'dikirim' | 'selesai' | 'kadaluarsa' | 'batal'

    public string $sumberFilter = 'semua'; // 'semua' | 'marketplace' | 'shopee' | 'tokopedia' | 'omni_lain'

    public string $metodeFilter = 'semua'; // 'semua' | 'ambil_ke_toko' | 'pengiriman'

    public string $search = '';

    public ?int $selectedCabangId = null;

    // Modal detail
    public bool $showDetailModal = false;

    public ?Transaksi $selectedOrder = null;

    // Modal kirim kurir
    public bool $showKirimModal = false;

    public ?int $kirimOrderId = null;

    public string $kurirPilihan = 'J&T Express';

    public string $nomorResi = '';

    public string $catatanPengiriman = '';

    // Modal serah terima / pickup kasir toko
    public bool $showPickupModal = false;

    public ?Transaksi $pickupOrder = null;

    public string $metodeBayarPickup = 'tunai'; // 'tunai' | 'qris' | 'edc' | 'transfer'

    public float $nominalBayarPickup = 0.0;

    public float $kembalianPickup = 0.0;

    // Modal pembatalan
    public bool $showBatalModal = false;

    public ?int $batalOrderId = null;

    public string $alasanBatal = '';

    // Struk / Label pengiriman
    public bool $showReceiptModal = false;

    public ?array $receiptData = null;

    protected $queryString = [
        'statusFilter' => ['except' => 'lunas'],
        'sumberFilter' => ['except' => 'semua'],
        'metodeFilter' => ['except' => 'semua'],
        'search' => ['except' => ''],
    ];

    public function mount(): void
    {
        $this->selectedCabangId = session('cabang_id');
        if (request()->has('filter')) {
            $this->statusFilter = request()->get('filter');
        }
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedSumberFilter(): void
    {
        $this->resetPage();
    }

    public function updatedMetodeFilter(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedNominalBayarPickup(): void
    {
        if ($this->pickupOrder) {
            $nominal = (float) $this->parseNominal($this->nominalBayarPickup);
            $this->kembalianPickup = max(0.0, round($nominal - (float) $this->pickupOrder->total_akhir, 2));
        }
    }

    public function getCountsProperty(): array
    {
        $cabangId = $this->selectedCabangId;

        $base = Transaksi::where(function ($q) {
            $q->where('sumber', 'marketplace')
                ->orWhere('sumber', 'like', 'channel:%');
        })->when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId));

        if ($this->sumberFilter !== 'semua') {
            if ($this->sumberFilter === 'marketplace') {
                $base->where('sumber', 'marketplace');
            } elseif ($this->sumberFilter === 'shopee') {
                $base->where('sumber', 'channel:shopee');
            } elseif ($this->sumberFilter === 'tokopedia') {
                $base->where('sumber', 'channel:tokopedia');
            } elseif ($this->sumberFilter === 'omni_lain') {
                $base->where('sumber', 'like', 'channel:%')->whereNotIn('sumber', ['channel:shopee', 'channel:tokopedia']);
            }
        }

        if ($this->metodeFilter !== 'semua') {
            if ($this->metodeFilter === 'ambil_ke_toko') {
                $base->where('catatan', 'like', '%ambil_ke_toko%');
            } else {
                $base->where('catatan', 'not like', '%ambil_ke_toko%');
            }
        }

        $stats = (clone $base)->selectRaw("
            COUNT(*) as total_semua,
            COALESCE(SUM(CASE WHEN status = 'menunggu_pembayaran' THEN 1 ELSE 0 END), 0) as total_menunggu,
            COALESCE(SUM(CASE WHEN status = 'lunas' THEN 1 ELSE 0 END), 0) as total_lunas,
            COALESCE(SUM(CASE WHEN status = 'diproses' THEN 1 ELSE 0 END), 0) as total_diproses,
            COALESCE(SUM(CASE WHEN status IN ('dikirim', 'siap_diambil') THEN 1 ELSE 0 END), 0) as total_dikirim,
            COALESCE(SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END), 0) as total_selesai,
            COALESCE(SUM(CASE WHEN status = 'kadaluarsa' THEN 1 ELSE 0 END), 0) as total_kadaluarsa,
            COALESCE(SUM(CASE WHEN status IN ('batal', 'dibatalkan') THEN 1 ELSE 0 END), 0) as total_batal
        ")->first();

        return [
            'semua' => (int) ($stats->total_semua ?? 0),
            'menunggu_pembayaran' => (int) ($stats->total_menunggu ?? 0),
            'lunas' => (int) ($stats->total_lunas ?? 0),
            'diproses' => (int) ($stats->total_diproses ?? 0),
            'dikirim' => (int) ($stats->total_dikirim ?? 0),
            'selesai' => (int) ($stats->total_selesai ?? 0),
            'kadaluarsa' => (int) ($stats->total_kadaluarsa ?? 0),
            'batal' => (int) ($stats->total_batal ?? 0),
        ];
    }

    public function lihatDetail(int $id): void
    {
        $this->selectedOrder = Transaksi::with(['items.produk', 'pelanggan', 'cabang', 'pengiriman', 'channelOrder.channel'])
            ->findOrFail($id);
        $this->showDetailModal = true;
    }

    public function tutupDetail(): void
    {
        $this->showDetailModal = false;
        $this->selectedOrder = null;
    }

    /**
     * Konfirmasi pembayaran lunas pesanan online (transfer / manual gateway).
     * COA Standar: Debit 120-02 (Kliring Gateway) / 110-01 (Kas), Kredit 410-03 (Pendapatan Web).
     */
    public function konfirmasiLunas(int $id): void
    {
        $transaksi = Transaksi::with(['items.produk', 'pelanggan', 'cabang'])->findOrFail($id);

        if ($transaksi->status !== 'menunggu_pembayaran') {
            $this->dispatch('alert', ['type' => 'warning', 'message' => 'Pesanan ini sudah bukan status menunggu pembayaran.']);

            return;
        }

        try {
            DB::transaction(function () use ($transaksi) {
                $transaksi->update([
                    'status' => 'lunas',
                'metode_bayar' => 'transfer_manual',
                'jumlah_bayar' => (float) $transaksi->total_akhir,
                'paid_at' => now(),
            ]);

            // Potong stok produk
            $stokDeduction = app(StokDeductionService::class);
            $cabangId = $transaksi->cabang_id ?: Cabang::firstOrFail()->id;

            foreach ($transaksi->items as $item) {
                $qtyDasar = (int) round($item->jumlah * ($item->konversi ?? 1));
                $stokDeduction->kurangiDariGudangTersedia(
                    $item->produk_id,
                    $item->sku_variant_id,
                    $qtyDasar,
                    $cabangId,
                    'penjualan',
                    Transaksi::class,
                    $transaksi->id,
                    null,
                    "Order online manual {$transaksi->no_transaksi}"
                );
            }

            // Jurnal akuntansi terintegrasi COA standar
            $jurnalService = app(JurnalService::class);
            $pajakService = app(PajakService::class);

            $totalAkhir = (float) $transaksi->total_akhir;
            $ppnNominal = max(0.0, (float) ($transaksi->ppn_nominal ?? 0));
            $dpp = $ppnNominal > 0 ? round($totalAkhir - $ppnNominal, 2) : $totalAkhir;
            $noJurnal = $jurnalService->generateNoJurnal('pos', $cabangId);

            // Debit Kliring Gateway 120-02 (atau Kas 110-01) / Kredit Pendapatan Web 410-03
            $lines = [
                ['akun_kode' => '120-02', 'debit' => $totalAkhir, 'kredit' => 0],
                ['akun_kode' => '410-03', 'debit' => 0, 'kredit' => $dpp],
            ];
            foreach ($pajakService->jurnalLines($ppnNominal, $noJurnal, (int) $cabangId, 0) as $ppnLine) {
                $lines[] = $ppnLine;
            }

            $totalHpp = (float) $transaksi->items->sum(fn ($i) => (float) $i->hpp * (int) $i->jumlah);
            if ($totalHpp > 0) {
                $lines[] = ['akun_kode' => '510-02', 'debit' => $totalHpp, 'kredit' => 0];
                $lines[] = ['akun_kode' => '130-01', 'debit' => 0, 'kredit' => $totalHpp];
            }

            $jurnalService->post(
                $noJurnal,
                now(),
                'pos',
                $lines,
                "Jurnal order online {$transaksi->no_transaksi} (lunas verifikasi)",
                $cabangId,
                null,
                Transaksi::class,
                $transaksi->id
            );

            // Integrasi CRM
            if ($transaksi->pelanggan_id) {
                app(PelangganService::class)->tambahBelanjaDanPoin($transaksi->pelanggan_id, $totalAkhir);
            }

            // Notifikasi ke Pelanggan
            $notif = app(NotificationService::class);
            $notif->kirim(
                'inapp',
                $transaksi->pelanggan?->email,
                'Pembayaran Terkonfirmasi',
                "Pembayaran untuk pesanan {$transaksi->no_transaksi} telah diverifikasi kasir. Pesanan Anda segera disiapkan.",
                [
                    'transaksi_id' => $transaksi->id,
                    'pelanggan_id' => $transaksi->pelanggan_id,
                    'kategori' => 'transaksi',
                    'action_url' => '/account',
                    'audience' => 'pelanggan',
                ]
            );

            if (! empty($transaksi->pelanggan?->telepon)) {
                $notif->kirim(
                    'wa',
                    $transaksi->pelanggan->telepon,
                    'Pembayaran Diterima',
                    '',
                    [
                        'transaksi_id' => $transaksi->id,
                        'pelanggan_id' => $transaksi->pelanggan_id,
                        'audience' => 'pelanggan',
                        'kategori' => 'transaksi',
                        'cabang_id' => $transaksi->cabang_id,
                        'wa_template' => 'pembayaran_kasir_diterima',
                        'wa_judul' => 'Pembayaran Diterima',
                        'wa_vars' => [
                            'nama' => $transaksi->pelanggan->nama,
                            'no_transaksi' => $transaksi->no_transaksi,
                            'total' => number_format($totalAkhir, 0, ',', '.'),
                            'metode' => 'kasir',
                        ],
                    ]
                );
            }

                $notif->sinkronkanStatusTransaksi($transaksi, 'lunas');
            });
        } catch (\Throwable $e) {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => 'Gagal mengonfirmasi pembayaran: '.$e->getMessage(),
            ]);

            return;
        }

        app(\App\Modules\Sync\Services\OnlineOrderStatusSyncService::class)->kirim($transaksi);

        $this->dispatch('alert', ['type' => 'success', 'message' => "Pesanan {$transaksi->no_transaksi} berhasil dikonfirmasi lunas."]);
    }

    /**
     * Buka modal proses pickup / serah terima kasir toko.
     */
    public function bukaModalPickup(int $id): void
    {
        $this->pickupOrder = Transaksi::with(['items.produk', 'pelanggan', 'cabang'])->findOrFail($id);
        $this->nominalBayarPickup = (float) $this->pickupOrder->total_akhir;
        $this->kembalianPickup = 0.0;
        $this->metodeBayarPickup = 'tunai';
        $this->showPickupModal = true;
    }

    /**
     * Selesaikan proses pickup di kasir: serah terima barang + bayar di kasir (jika belum lunas).
     *
     * Cabang BELUM LUNAS (menunggu_pembayaran) didelegasikan penuh ke
     * `PembayaranPesananOnlineService::bayarDiToko()` (kontrak API beku):
     * validasi status/pickup, guard sesi kas, potong stok sekali, jurnal
     * 110-04/110-02 + 410-03 + PPN + HPP, update status/kasir_id/paid_at,
     * poin loyalty, serta notifikasi konfirmasi pembayaran.
     * Setelah bayar, notifikasi SERAH TERIMA dikirim via
     * `kirimNotifikasiSerahTerima()` (service — satu-satunya sumber notif serah).
     * RuntimeException (Bahasa Indonesia) → alert error, modal tetap terbuka.
     *
     * Cabang SUDAH LUNAS didelegasikan ke
     * `PembayaranPesananOnlineService::serahkanDiToko()` (single source of truth
     * handover — juga dipakai lane kasir `PosKasir::serahkanPesananOnline()`):
     * status→selesai + catatan serah, TANPA stok/TANPA jurnal/TANPA kasir_id
     * (tidak ada uang masuk laci), plus notifikasi konsumen serah-terima.
     */
    public function prosesPickupKasir(): void
    {
        if (! $this->pickupOrder) {
            return;
        }

        $transaksi = $this->pickupOrder;
        $belumLunas = $transaksi->status === 'menunggu_pembayaran';
        $service = app(PembayaranPesananOnlineService::class);

        try {
            DB::transaction(function () use ($transaksi, $belumLunas, $service) {
                if ($belumLunas) {
                    // Delegasi ke service beku — semua langkah pembayaran di sana.
                    $service->bayarDiToko(
                        $transaksi,
                        $this->metodeBayarPickup, // 'tunai' | 'qris' | 'edc' — diterima service apa adanya
                        (float) $this->parseNominal($this->nominalBayarPickup)
                    );
                    // Serah terima fisik setelah bayar: notifikasi konsumen (pindahan dari sini)
                    $service->kirimNotifikasiSerahTerima($transaksi);
                } else {
                    // Sudah lunas (lunas/siap_diambil/diproses): serah terima fisik via service.
                    $service->serahkanDiToko($transaksi);
                }
            });
        } catch (\Throwable $e) {
            $this->dispatch('alert', ['type' => 'error', 'message' => $e->getMessage()]);

            return; // modal pickup tetap terbuka
        }

        // Tampilkan receipt struk kasir
        $this->cetakLabel($transaksi->id);

        $this->showPickupModal = false;
        $this->pickupOrder = null;

        $this->dispatch('alert', ['type' => 'success', 'message' => "Pesanan {$transaksi->no_transaksi} telah selesai diserahkan kepada konsumen."]);
    }

    /**
     * Staf gudang mulai proses kemas pesanan.
     */
    public function mulaiKemas(int $id): void
    {
        $transaksi = Transaksi::with(['pelanggan', 'pengiriman'])->findOrFail($id);

        $transaksi->update(['status' => 'diproses']);

        if ($transaksi->pengiriman) {
            $transaksi->pengiriman->update(['status' => 'diproses']);
        }

        // Notifikasi ke Pelanggan
        $notif = app(NotificationService::class);
        $notif->kirim(
            'inapp',
            $transaksi->pelanggan?->email,
            'Pesanan Sedang Dikemas',
            "Pesanan {$transaksi->no_transaksi} saat ini sedang dikemas dan dipersiapkan oleh tim gudang.",
            [
                'transaksi_id' => $transaksi->id,
                'pelanggan_id' => $transaksi->pelanggan_id,
                'kategori' => 'transaksi',
                'action_url' => '/account',
                'audience' => 'pelanggan',
            ]
        );

        $notif->sinkronkanStatusTransaksi($transaksi, 'diproses');
        app(\App\Modules\Sync\Services\OnlineOrderStatusSyncService::class)->kirim($transaksi);

        $this->dispatch('alert', ['type' => 'success', 'message' => "Pesanan {$transaksi->no_transaksi} dalam proses pengemasan."]);
    }

    /**
     * Buka modal input resi & kurir pengiriman.
     */
    public function bukaModalKirim(int $id): void
    {
        $this->kirimOrderId = $id;
        $transaksi = Transaksi::with('pengiriman')->findOrFail($id);

        if ($transaksi->pengiriman) {
            $this->kurirPilihan = $transaksi->pengiriman->kurir ?: 'J&T Express';
            $this->nomorResi = $transaksi->pengiriman->tracking_id ?: '';
        } else {
            $this->kurirPilihan = 'Kurir Toko / Internal';
            $this->nomorResi = '';
        }

        $this->showKirimModal = true;
    }

    public function simpanPengiriman(): void
    {
        if (! $this->kirimOrderId) {
            return;
        }

        $transaksi = Transaksi::with(['pelanggan', 'pengiriman', 'cabang'])->findOrFail($this->kirimOrderId);

        $isPickup = str_contains(strtolower($transaksi->catatan ?? ''), 'ambil_ke_toko');
        $newStatus = $isPickup ? 'siap_diambil' : 'dikirim';

        DB::transaction(function () use ($transaksi, $newStatus, $isPickup) {
            $transaksi->update(['status' => $newStatus]);

            if ($transaksi->pengiriman) {
                $transaksi->pengiriman->update([
                    'kurir' => $this->kurirPilihan,
                    'tracking_id' => $this->nomorResi,
                    'status' => 'dikirim',
                ]);
            } else {
                Pengiriman::create([
                    'transaksi_id' => $transaksi->id,
                    'kurir' => $this->kurirPilihan,
                    'layanan' => 'Reguler',
                    'ongkir' => 0,
                    'asal_cabang' => $transaksi->cabang?->nama ?? 'Cabang',
                    'nama_penerima' => $transaksi->pelanggan?->nama ?? 'Pelanggan',
                    'alamat_tujuan' => $transaksi->pelanggan?->alamat ?? '-',
                    'telepon_tujuan' => $transaksi->pelanggan?->telepon ?? '-',
                    'tracking_id' => $this->nomorResi,
                    'status' => 'dikirim',
                ]);
            }

            // Notifikasi ke Pelanggan
            $notif = app(NotificationService::class);
            $judul = $isPickup ? 'Pesanan Siap Diambil di Toko' : 'Pesanan Sedang Dikirim';
            $pesan = $isPickup
                ? "Pesanan {$transaksi->no_transaksi} sudah siap diambil di konter {$transaksi->cabang?->nama}."
                : "Pesanan {$transaksi->no_transaksi} telah dikirim via {$this->kurirPilihan} dengan nomor resi {$this->nomorResi}.";

            $notif->kirim(
                'inapp',
                $transaksi->pelanggan?->email,
                $judul,
                $pesan,
                [
                    'transaksi_id' => $transaksi->id,
                    'pelanggan_id' => $transaksi->pelanggan_id,
                    'kategori' => 'transaksi',
                    'action_url' => '/account',
                    'audience' => 'pelanggan',
                ]
            );

            if (! empty($transaksi->pelanggan?->telepon)) {
                $notif->kirim(
                    'wa',
                    $transaksi->pelanggan->telepon,
                    $judul,
                    '',
                    [
                        'transaksi_id' => $transaksi->id,
                        'pelanggan_id' => $transaksi->pelanggan_id,
                        'audience' => 'pelanggan',
                        'kategori' => 'transaksi',
                        'cabang_id' => $transaksi->cabang_id,
                        'wa_template' => $isPickup ? 'pesanan_siap_diambil' : 'pesanan_dikirim',
                        'wa_judul' => $judul,
                        'wa_vars' => [
                            'nama' => $transaksi->pelanggan->nama,
                            'no_transaksi' => $transaksi->no_transaksi,
                            'nama_cabang' => $transaksi->cabang?->nama ?? 'Cabang',
                            'kurir' => $this->kurirPilihan,
                            'no_resi' => $this->nomorResi,
                        ],
                    ]
                );
            }

            $notif->sinkronkanStatusTransaksi($transaksi, $newStatus);
            app(\App\Modules\Sync\Services\OnlineOrderStatusSyncService::class)->kirim($transaksi);
        });

        $this->showKirimModal = false;
        $this->kirimOrderId = null;
        $this->nomorResi = '';

        $this->dispatch('alert', ['type' => 'success', 'message' => "Pengiriman pesanan {$transaksi->no_transaksi} telah diperbarui."]);
    }

    /**
     * Tandai pesanan telah selesai diterima oleh konsumen.
     */
    public function selesaikanPesanan(int $id): void
    {
        $transaksi = Transaksi::with(['pelanggan', 'pengiriman'])->findOrFail($id);

        $transaksi->update(['status' => 'selesai']);

        if ($transaksi->pengiriman) {
            $transaksi->pengiriman->update(['status' => 'terkirim']);
        }

        // Notifikasi ke Pelanggan
        $notif = app(NotificationService::class);
        $notif->kirim(
            'inapp',
            $transaksi->pelanggan?->email,
            'Pesanan Selesai',
            "Pesanan {$transaksi->no_transaksi} telah diselesaikan. Terima kasih telah mempercayakan kebutuhan Anda kepada kami!",
            [
                'transaksi_id' => $transaksi->id,
                'pelanggan_id' => $transaksi->pelanggan_id,
                'kategori' => 'transaksi',
                'action_url' => '/account',
                'audience' => 'pelanggan',
            ]
        );

        $notif->sinkronkanStatusTransaksi($transaksi, 'selesai');
        app(\App\Modules\Sync\Services\OnlineOrderStatusSyncService::class)->kirim($transaksi);

        $this->dispatch('alert', ['type' => 'success', 'message' => "Pesanan {$transaksi->no_transaksi} selesai."]);
    }

    /**
     * Modal batalkan pesanan.
     */
    public function bukaModalBatal(int $id): void
    {
        $this->batalOrderId = $id;
        $this->alasanBatal = '';
        $this->showBatalModal = true;
    }

    public function eksekusiBatal(): void
    {
        if (! $this->batalOrderId) {
            return;
        }

        $transaksi = Transaksi::with(['items', 'pelanggan'])->findOrFail($this->batalOrderId);

        DB::transaction(function () use ($transaksi) {
            $wasPaidOrPacked = in_array($transaksi->status, ['lunas', 'diproses', 'dikirim']);

            // Jika stok sudah terpotong, kembalikan stok ke gudang via StokDeductionService
            if ($wasPaidOrPacked) {
                $deductionService = app(StokDeductionService::class);
                $targetGudangId = $transaksi->gudang_id
                    ?? Gudang::where('cabang_id', $transaksi->cabang_id)->where('is_active', true)->value('id')
                    ?? Gudang::where('cabang_id', $transaksi->cabang_id)->value('id');

                if ($targetGudangId) {
                    foreach ($transaksi->items as $it) {
                        $qtyDasar = (int) round((float) $it->jumlah * (float) ($it->konversi ?? 1));
                        if ($qtyDasar > 0) {
                            StokItem::firstOrCreate([
                                'gudang_id' => $targetGudangId,
                                'produk_id' => $it->produk_id,
                                'sku_variant_id' => $it->sku_variant_id,
                            ], ['jumlah' => 0]);

                            $deductionService->kembalikan(
                                (int) $it->produk_id,
                                $it->sku_variant_id,
                                (int) $targetGudangId,
                                $qtyDasar,
                                'masuk',
                                Transaksi::class,
                                $transaksi->id,
                                auth()->id(),
                                "Pengembalian stok pembatalan order {$transaksi->no_transaksi}"
                            );
                        }
                    }
                }
            }

            $transaksi->update([
                'status' => 'batal',
                'catatan' => trim(($transaksi->catatan ?? '')." [Dibatalkan: {$this->alasanBatal}]"),
            ]);

            // Notifikasi ke Pelanggan
            $notif = app(NotificationService::class);
            $notif->kirim(
                'inapp',
                $transaksi->pelanggan?->email,
                'Pesanan Dibatalkan',
                "Pesanan {$transaksi->no_transaksi} telah dibatalkan. Alasan: ".($this->alasanBatal ?: 'Dibatalkan oleh staf toko').'.',
                [
                    'transaksi_id' => $transaksi->id,
                    'pelanggan_id' => $transaksi->pelanggan_id,
                    'kategori' => 'transaksi',
                    'action_url' => '/account',
                    'audience' => 'pelanggan',
                ]
            );

            $notif->sinkronkanStatusTransaksi($transaksi, 'batal');
            app(\App\Modules\Sync\Services\OnlineOrderStatusSyncService::class)->kirim($transaksi);
        });

        $this->showBatalModal = false;
        $this->batalOrderId = null;
        $this->alasanBatal = '';

        $this->dispatch('alert', ['type' => 'warning', 'message' => "Pesanan {$transaksi->no_transaksi} telah dibatalkan."]);
    }

    /**
     * Siapkan struk kasir & label pengiriman untuk dicetak.
     */
    public function cetakLabel(int $id): void
    {
        $transaksi = Transaksi::with(['items.produk', 'pelanggan.tierMembership', 'cabang', 'pengiriman', 'kasir'])->findOrFail($id);

        $isPickup = str_contains(strtolower($transaksi->catatan ?? ''), 'ambil_ke_toko');
        $ongkir = (float) ($transaksi->pengiriman?->ongkir ?? 0);
        $kurir = $isPickup ? 'Ambil di Toko (Pickup)' : ($transaksi->pengiriman?->kurir ?? 'Ekspedisi');
        $resi = $transaksi->pengiriman?->tracking_id ?? '-';
        $alamat = $isPickup
            ? 'Ambil di Konter Toko (Pickup)'
            : ($transaksi->pengiriman?->alamat_tujuan ?? $transaksi->pelanggan?->alamat ?? 'Alamat pengiriman');

        $subtotalRetail = $transaksi->items->sum(function ($it) {
            $retail = (float) ($it->produk?->harga_jual_retail ?? ($it->harga_satuan + $it->diskon_nominal));

            return $retail * (int) $it->jumlah;
        });
        $diskonTier = max(0.0, $subtotalRetail - (float) $transaksi->subtotal);
        $tierNama = $transaksi->pelanggan?->tierMembership?->nama ?? ($transaksi->pelanggan?->is_reseller ? 'Reseller' : null);
        $tipeKonsumen = $transaksi->pelanggan?->tipe_konsumen ?? ($transaksi->pelanggan?->is_reseller ? 'reseller' : 'retail');

        $sumberLabel = $transaksi->sumber === 'marketplace'
            ? 'Marketplace'
            : (str_starts_with((string) $transaksi->sumber, 'channel:')
                ? strtoupper(str_replace('channel:', '', (string) $transaksi->sumber))
                : strtoupper((string) $transaksi->sumber));

        $this->completedTransactionId = $transaksi->id;
        $this->receiptData = [
            'no_transaksi' => $transaksi->no_transaksi,
            'tanggal' => $transaksi->created_at?->format('d/m/Y H:i') ?? now()->format('d/m/Y H:i'),
            'waktu' => $transaksi->created_at?->format('d/m/Y H:i') ?? now()->format('d/m/Y H:i'),
            'cabang' => $transaksi->cabang?->nama ?? config('app.name', 'Bremspace'),
            'kasir' => $transaksi->kasir?->name ?? 'Web Store',
            'pelanggan' => $transaksi->pelanggan?->nama ?? 'Pelanggan Umum',
            'telepon_pelanggan' => $transaksi->pengiriman?->telepon_tujuan ?? $transaksi->pelanggan?->telepon ?? '-',
            'alamat_pelanggan' => $alamat,
            'label_struk' => 'FAKTUR PESANAN ONLINE',
            'kurir' => $kurir,
            'resi' => $resi,
            'is_pickup' => $isPickup,
            'sumber' => $sumberLabel,
            'metode' => strtoupper($transaksi->metode_bayar ?? 'ONLINE'),
            'metode_bayar' => strtoupper($transaksi->metode_bayar ?? 'ONLINE'),
            'tier' => $tierNama,
            'tipe_konsumen' => $tipeKonsumen,
            'items' => $transaksi->items->map(function ($it) {
                $retail = (float) ($it->produk?->harga_jual_retail ?? ($it->harga_satuan + $it->diskon_nominal));
                $catatan = trim((string) ($it->catatan ?? '').' '.(string) ($it->catatanPicking() ?? ''));

                return [
                    'nama' => $it->produk?->nama ?? 'Produk',
                    'sku' => $it->produk?->sku ?? '-',
                    'qty' => (int) $it->jumlah,
                    'satuan' => $it->satuan ?? 'pcs',
                    'harga' => (float) $it->harga_satuan,
                    'harga_retail' => $retail,
                    'subtotal' => (float) $it->subtotal,
                    'breakdown' => $this->breakdownText($it),
                    'alasan_harga' => $this->alasanPotongan($it),
                    'catatan' => $catatan ?: null,
                ];
            })->toArray(),
            'subtotal_retail' => $subtotalRetail,
            'diskon_tier' => $diskonTier,
            'diskon_partai' => (float) ($transaksi->diskon_partai ?? 0),
            'diskon_poin' => (float) ($transaksi->diskon_poin ?? 0),
            'subtotal' => (float) $transaksi->subtotal,
            'ongkir' => $ongkir,
            'diskon' => (float) ($transaksi->diskon_nominal ?? 0),
            'diskon_nominal' => (float) ($transaksi->diskon_nominal ?? 0),
            'diskon_persen' => (float) ($transaksi->diskon_persen ?? 0),
            'dpp' => (float) ($transaksi->dpp ?? $transaksi->subtotal),
            'pajak' => (float) ($transaksi->pajak_nominal ?? 0),
            'ppn_persen' => (float) ($transaksi->ppn_persen ?? 0),
            'total' => (float) $transaksi->total_akhir,
            'hemat_total' => $diskonTier + (float) ($transaksi->diskon_partai ?? 0) + (float) ($transaksi->diskon_poin ?? 0) + (float) ($transaksi->diskon_nominal ?? 0),
            'bayar' => (float) ($transaksi->jumlah_bayar ?: $transaksi->total_akhir),
            'kembali' => (float) ($transaksi->kembalian ?? 0),
            'kembalian' => (float) ($transaksi->kembalian ?? 0),
            'status' => strtoupper($transaksi->status),
            'garansi' => $transaksi->garansi_teks ?: null,
        ];

        $this->showReceiptModal = true;
    }

    private function breakdownText(TransaksiItem $item): string
    {
        $faktor = max(1, (int) round((float) ($item->konversi ?? 1)));
        $qty = max(0, (int) ($item->jumlah ?? 0));
        if ($faktor <= 1 || $qty <= 0) {
            return '';
        }
        $box = intdiv($qty, $faktor);
        $sisa = $qty % $faktor;
        if ($box <= 0) {
            return '';
        }
        $satuan = strtoupper((string) ($item->satuan ?? 'box'));

        return $box.' '.$satuan.($sisa > 0 ? ' + '.$sisa.' PCS' : '');
    }

    private function alasanPotongan(TransaksiItem $item): string
    {
        $faktor = max(1, (int) round((float) ($item->konversi ?? 1)));
        $satuan = strtolower((string) ($item->satuan ?? 'pcs'));

        return ($faktor > 1 && $satuan !== 'pcs') ? 'Potongan Kemasan' : 'Potongan Member (Tier)';
    }

    private function gudangIdPesanan(?Transaksi $trx): ?int
    {
        if (! $trx) {
            return null;
        }

        return (int) ($trx->gudang_id ?: Gudang::getDefault($trx->cabang_id)->id);
    }

    /** Peta lokasi rak item pada modal detail pesanan online. */
    public function getLokasiSelectedOrderProperty(): array
    {
        if (! $this->selectedOrder) {
            return [];
        }

        return app(LokasiBarangService::class)->peta(
            $this->selectedOrder->items->pluck('produk_id'),
            $this->gudangIdPesanan($this->selectedOrder)
        );
    }

    /** Peta lokasi rak item pada modal pickup kasir. */
    public function getLokasiPickupOrderProperty(): array
    {
        if (! $this->pickupOrder) {
            return [];
        }

        return app(LokasiBarangService::class)->peta(
            $this->pickupOrder->items->pluck('produk_id'),
            $this->gudangIdPesanan($this->pickupOrder)
        );
    }

    public function render()
    {
        $cabangId = $this->selectedCabangId;

        $query = Transaksi::with(['items.produk', 'pelanggan', 'cabang', 'pengiriman', 'channelOrder.channel'])
            ->where(function ($q) {
                $q->where('sumber', 'marketplace')
                    ->orWhere('sumber', 'like', 'channel:%');
            })
            ->when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId))
            ->orderBy('created_at', 'desc');

        // Filter Sumber Platform
        if ($this->sumberFilter === 'marketplace') {
            $query->where('sumber', 'marketplace');
        } elseif ($this->sumberFilter === 'shopee') {
            $query->where('sumber', 'channel:shopee');
        } elseif ($this->sumberFilter === 'tokopedia') {
            $query->where('sumber', 'channel:tokopedia');
        } elseif ($this->sumberFilter === 'omni_lain') {
            $query->where('sumber', 'like', 'channel:%')->whereNotIn('sumber', ['channel:shopee', 'channel:tokopedia']);
        }

        // Filter Metode Pengambilan
        if ($this->metodeFilter === 'ambil_ke_toko') {
            $query->where('catatan', 'like', '%ambil_ke_toko%');
        } elseif ($this->metodeFilter === 'pengiriman') {
            $query->where('catatan', 'not like', '%ambil_ke_toko%');
        }

        // Filter Status
        if ($this->statusFilter === 'lunas') {
            $query->where('status', 'lunas');
        } elseif ($this->statusFilter === 'menunggu_pembayaran') {
            $query->where('status', 'menunggu_pembayaran');
        } elseif ($this->statusFilter === 'diproses') {
            $query->where('status', 'diproses');
        } elseif ($this->statusFilter === 'dikirim') {
            $query->whereIn('status', ['dikirim', 'siap_diambil']);
        } elseif ($this->statusFilter === 'selesai') {
            $query->where('status', 'selesai');
        } elseif ($this->statusFilter === 'kadaluarsa') {
            $query->where('status', 'kadaluarsa');
        } elseif ($this->statusFilter === 'batal') {
            $query->whereIn('status', ['batal', 'dibatalkan']);
        }

        if (! empty($this->search)) {
            $term = '%'.$this->search.'%';
            $query->where(function ($q) use ($term) {
                $q->where('no_transaksi', 'like', $term)
                    ->orWhereHas('pelanggan', fn ($sub) => $sub->where('nama', 'like', $term)->orWhere('telepon', 'like', $term))
                    ->orWhereHas('pengiriman', fn ($sub) => $sub->where('tracking_id', 'like', $term)->orWhere('nama_penerima', 'like', $term))
                    ->orWhereHas('channelOrder', fn ($sub) => $sub->where('channel_order_id', 'like', $term));
            });
        }

        $orders = $query->paginate(15);

        return view('modules.pos.livewire.pesanan-online-index', [
            'orders' => $orders,
            'counts' => $this->counts,
            'cabangs' => Cabang::where('is_active', true)->get(),
            'lokasiSelectedOrder' => $this->lokasiSelectedOrder,
            'lokasiPickupOrder' => $this->lokasiPickupOrder,
        ])->layout('layouts.backoffice', ['header' => 'Pesanan Online']);
    }
}
