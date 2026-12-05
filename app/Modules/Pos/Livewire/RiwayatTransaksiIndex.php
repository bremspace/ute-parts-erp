<?php

namespace App\Modules\Pos\Livewire;

use App\Modules\Crm\Services\PelangganService;
use App\Modules\Marketplace\Services\DuitkuPaymentProcessor;
use App\Modules\Marketplace\Services\DuitkuService;
use App\Modules\Notifikasi\Services\CloudWaService;
use App\Modules\Omnichannel\Services\ChannelSyncService;
use App\Modules\Pos\Models\ReturnPenjualan;
use App\Modules\Pos\Models\Transaksi;
use App\Modules\Pos\Services\PembayaranPesananOnlineService;
use App\Modules\Pos\Services\TransaksiVoidService;
use App\Modules\Rbac\Models\Cabang;
use App\Modules\Rbac\Traits\PunyaRiwayatAktivitas;
use App\Modules\Servis\Models\TiketServis;
use App\Modules\Wms\Models\PurchaseOrder;
use App\Modules\Wms\Models\ReturnPembelian;
use App\Modules\Wms\Models\ReturnPembelianItem;
use App\Modules\Wms\Models\StokItem;
use App\Modules\Wms\Services\ReturnPembelianService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;
use Livewire\WithPagination;

class RiwayatTransaksiIndex extends Component
{
    use PunyaRiwayatAktivitas;
    use WithPagination;

    public const VALID_TABS = ['global', 'pos', 'online', 'servis', 'pembelian', 'retur', 'mutasi_kas', 'mutasi-kas'];

    public string $activeTab = 'global'; // 'global' | 'pos' | 'online' | 'servis' | 'pembelian' | 'retur' | 'mutasi_kas'

    public string $search = '';

    public string $filterTanggal = '';

    public string $filterTanggalPreset = 'today'; // 'today' | 'yesterday' | 'this_week' | 'this_month' | 'custom'

    public string $filterTanggalDari = '';

    public string $filterTanggalSampai = '';

    public string $filterMetode = '';

    public string $filterStatus = '';

    public string $filterPlatform = ''; // '' | 'marketplace' | 'shopee' | 'tokopedia'

    public string $filterMetodePengiriman = ''; // '' | 'pickup' | 'kurir'

    public string $filterJenisRetur = ''; // '' | 'penjualan' | 'pembelian'

    // Modal otorisasi void transaksi
    public bool $showVoidModal = false;

    public ?int $voidTransaksiId = null;

    public ?string $voidNoTransaksi = null;

    public float $voidTotalAkhir = 0;

    public string $voidAlasan = '';

    public string $voidSupervisorAuth = '';

    public string $voidSupervisorPassword = '';

    // Modal detail transaksi / servis / pembelian / retur / mutasi
    public bool $showDetailModal = false;

    public ?array $selectedDetail = null;

    // Modal Retur Pembelian
    public bool $showReturPembelianModal = false;

    public ?int $returPoId = null;

    public ?string $returNoPo = null;

    public ?string $returSupplierNama = null;

    public string $returAlasan = '';

    public string $returMetodePengembalian = 'utang'; // 'utang' | 'saldo' | 'kas'

    public array $returItems = [];

    // Modal struk thermal reusable
    public bool $showReceiptModal = false;

    public ?array $receiptData = null;

    public ?int $completedTransactionId = null;

    protected $queryString = [
        'activeTab' => ['except' => 'global'],
        'search' => ['except' => ''],
        'filterTanggalPreset' => ['except' => 'today'],
        'filterTanggalDari' => ['except' => ''],
        'filterTanggalSampai' => ['except' => ''],
        'filterMetode' => ['except' => ''],
        'filterStatus' => ['except' => ''],
        'filterPlatform' => ['except' => ''],
        'filterMetodePengiriman' => ['except' => ''],
        'filterJenisRetur' => ['except' => ''],
    ];

    public function mount(?string $tab = null, ?string $activeTab = null): void
    {
        $resolvedTab = $tab ?? $activeTab ?? request()->query('tab', request()->query('activeTab', $this->activeTab ?: 'global'));
        if ($resolvedTab === 'mutasi-kas') {
            $resolvedTab = 'mutasi_kas';
        }
        $this->activeTab = in_array($resolvedTab, self::VALID_TABS, true) ? $resolvedTab : 'global';

        $preset = request()->query('preset', request()->query('filterTanggalPreset', ''));
        $dari = request()->query('dari', request()->query('filterTanggalDari', ''));
        $sampai = request()->query('sampai', request()->query('filterTanggalSampai', ''));

        if ($dari || $sampai) {
            $this->filterTanggalPreset = 'custom';
            $this->filterTanggalDari = $dari ?: now()->toDateString();
            $this->filterTanggalSampai = $sampai ?: $this->filterTanggalDari;
        } elseif (in_array($preset, ['today', 'yesterday', 'this_week', 'this_month'], true)) {
            $this->filterTanggalPreset = $preset;
            $this->applyPresetDates($preset);
        } elseif (request()->has('filterTanggal')) {
            $tgl = (string) request()->query('filterTanggal');
            $this->filterTanggalPreset = 'custom';
            $this->filterTanggalDari = $tgl;
            $this->filterTanggalSampai = $tgl;
        } else {
            $this->filterTanggalPreset = 'today';
            $this->applyPresetDates('today');
        }

        $this->syncLegacyFilterTanggal();
    }

    public function switchTab(string $tab): void
    {
        $normalized = $tab === 'mutasi-kas' ? 'mutasi_kas' : $tab;
        if (! in_array($normalized, self::VALID_TABS, true)) {
            return;
        }

        $this->activeTab = $normalized;
        $this->resetPage();
        $this->dispatch('tab-changed', tab: $tab, url: url('/app/pos/riwayat/'.$tab));
    }

    public function updatedFilterTanggalPreset(string $preset): void
    {
        $this->resetPage();
        if ($preset !== 'custom') {
            $this->applyPresetDates($preset);
        } else {
            if (! $this->filterTanggalDari) {
                $this->filterTanggalDari = now()->toDateString();
            }
            if (! $this->filterTanggalSampai) {
                $this->filterTanggalSampai = $this->filterTanggalDari;
            }
        }
        $this->syncLegacyFilterTanggal();
    }

    public function updatedFilterTanggalDari(): void
    {
        $this->filterTanggalPreset = 'custom';
        $this->syncLegacyFilterTanggal();
        $this->resetPage();
    }

    public function updatedFilterTanggalSampai(): void
    {
        $this->filterTanggalPreset = 'custom';
        $this->syncLegacyFilterTanggal();
        $this->resetPage();
    }

    protected function applyPresetDates(string $preset): void
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $now = Carbon::now($tz);

        match ($preset) {
            'yesterday' => (function () use ($now) {
                $y = $now->copy()->subDay()->toDateString();
                $this->filterTanggalDari = $y;
                $this->filterTanggalSampai = $y;
            })(),
            'this_week' => (function () use ($now) {
                $this->filterTanggalDari = $now->copy()->startOfWeek()->toDateString();
                $this->filterTanggalSampai = $now->copy()->endOfWeek()->toDateString();
            })(),
            'this_month' => (function () use ($now) {
                $this->filterTanggalDari = $now->copy()->startOfMonth()->toDateString();
                $this->filterTanggalSampai = $now->copy()->endOfMonth()->toDateString();
            })(),
            default => (function () use ($now) {
                $t = $now->toDateString();
                $this->filterTanggalDari = $t;
                $this->filterTanggalSampai = $t;
            })(),
        };
    }

    protected function syncLegacyFilterTanggal(): void
    {
        $this->filterTanggal = $this->filterTanggalDari ?: now()->toDateString();
    }

    /**
     * Mendapatkan rentang batas waktu [start, end] dalam Carbon UTC
     * berdasarkan input tanggal lokal cabang/aplikasi.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    protected function getDateBoundaries(): array
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $dari = $this->filterTanggalDari ?: now($tz)->toDateString();
        $sampai = $this->filterTanggalSampai ?: $dari;

        if ($dari > $sampai) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        $startLocal = Carbon::parse($dari.' 00:00:00', $tz);
        $endLocal = Carbon::parse($sampai.' 23:59:59', $tz);

        return [$startLocal, $endLocal];
    }

    protected function getActiveCabangId(): ?int
    {
        $id = session('cabang_id');
        if ($id) {
            return (int) $id;
        }

        $userCabang = auth()->user()?->cabangs()->first()?->id;
        if ($userCabang) {
            session(['cabang_id' => $userCabang]);

            return (int) $userCabang;
        }

        $firstCabang = Cabang::value('id');
        if ($firstCabang) {
            session(['cabang_id' => $firstCabang]);

            return (int) $firstCabang;
        }

        return null;
    }

    public function bukaVoidModal(int $id): void
    {
        $cabangId = $this->getActiveCabangId();
        $transaksi = Transaksi::when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId))
            ->where('id', $id)
            ->first();

        if (! $transaksi) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Transaksi tidak ditemukan']);

            return;
        }

        if ($transaksi->status !== 'selesai') {
            $this->dispatch('alert', ['type' => 'error', 'message' => "Hanya transaksi berstatus 'selesai' yang dapat di-void (status saat ini: {$transaksi->status})"]);

            return;
        }

        $this->voidTransaksiId = $transaksi->id;
        $this->voidNoTransaksi = $transaksi->no_transaksi;
        $this->voidTotalAkhir = (float) $transaksi->total_akhir;
        $this->voidAlasan = '';
        $this->voidSupervisorAuth = '';
        $this->voidSupervisorPassword = '';
        $this->resetValidation(['voidAlasan', 'voidSupervisorAuth', 'voidSupervisorPassword']);

        $this->showVoidModal = true;
    }

    public function tutupVoidModal(): void
    {
        $this->showVoidModal = false;
        $this->voidTransaksiId = null;
        $this->voidNoTransaksi = null;
        $this->resetValidation(['voidAlasan', 'voidSupervisorAuth', 'voidSupervisorPassword']);
    }

    public function prosesVoidTransaksi(): void
    {
        $this->validate([
            'voidAlasan' => 'required|string|min:4|max:255',
            'voidSupervisorAuth' => 'required|string',
            'voidSupervisorPassword' => 'required|string',
        ], [
            'voidAlasan.required' => 'Alasan pembatalan (void) wajib diisi',
            'voidAlasan.min' => 'Alasan minimal 4 karakter',
            'voidSupervisorAuth.required' => 'Username/Email Supervisor wajib diisi',
            'voidSupervisorPassword.required' => 'Password Supervisor wajib diisi',
        ]);

        if (! $this->voidTransaksiId) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Tidak ada transaksi yang dipilih untuk di-void']);

            return;
        }

        $cabangId = $this->getActiveCabangId();
        $transaksi = Transaksi::when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId))
            ->where('id', $this->voidTransaksiId)
            ->first();

        if (! $transaksi) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Data transaksi tidak ditemukan']);

            return;
        }

        try {
            $voidService = app(TransaksiVoidService::class);
            $supervisor = $voidService->verifikasiSupervisor($this->voidSupervisorAuth, $this->voidSupervisorPassword);
            $voidService->voidTransaksi($transaksi, $supervisor, $this->voidAlasan);

            $noTrx = $transaksi->no_transaksi;
            $this->tutupVoidModal();

            if ($this->selectedDetail && ($this->selectedDetail['id'] ?? null) === $transaksi->id) {
                $this->selectedDetail['status'] = 'void';
                $this->selectedDetail['void'] = [
                    'oleh' => $supervisor->name,
                    'pada' => now()->format('d/m/Y H:i:s'),
                    'alasan' => $this->voidAlasan,
                ];
            }

            $this->dispatch('alert', [
                'type' => 'success',
                'message' => "Transaksi {$noTrx} berhasil di-VOID oleh {$supervisor->name}. Stok dan pembukuan jurnal telah dibalikkan.",
            ]);
        } catch (\Exception $e) {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function updatedActiveTab(): void
    {
        $this->resetPage();
        $this->resetValidation();
        $this->filterStatus = '';
        $this->filterMetode = '';
        $this->filterPlatform = '';
        $this->filterMetodePengiriman = '';
        $this->filterJenisRetur = '';
    }

    public function updatedFilterJenisRetur(): void
    {
        $this->resetPage();
    }

    public function updatedFilterPlatform(): void
    {
        $this->resetPage();
    }

    public function updatedFilterMetodePengiriman(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilterTanggal(): void
    {
        $this->filterTanggalPreset = 'custom';
        $this->filterTanggalDari = $this->filterTanggal;
        $this->filterTanggalSampai = $this->filterTanggal;
        $this->resetPage();
    }

    public function resetFilter(): void
    {
        $this->reset(['search', 'filterMetode', 'filterStatus', 'filterPlatform', 'filterMetodePengiriman', 'filterJenisRetur']);
        $this->filterTanggalPreset = 'today';
        $this->applyPresetDates('today');
        $this->syncLegacyFilterTanggal();
        $this->resetPage();
    }

    public function lihatDetailTransaksi(int $id): void
    {
        $cabangId = (int) ($this->getActiveCabangId() ?: Cabang::value('id'));
        $trx = Transaksi::with(['items.produk', 'pelanggan', 'kasir', 'voidBy', 'tiketServis', 'pengiriman', 'channelOrder.channel', 'returnPenjualan.items.produk', 'piutang'])
            ->where('cabang_id', $cabangId)
            ->findOrFail($id);

        $isOnline = in_array($trx->sumber, ['marketplace']) || str_starts_with((string) $trx->sumber, 'channel:');
        $diskonKasirItem = (float) $trx->diskon_nominal;
        if ((float) ($trx->diskon_persen ?? 0) > 0) {
            $diskonKasirItem += round(((float) $trx->subtotal * (float) $trx->diskon_persen) / 100, 2);
        }

        $this->selectedDetail = [
            'tipe' => $isOnline ? 'online' : 'pos',
            'id' => $trx->id,
            'no_transaksi' => $trx->no_transaksi,
            'tanggal' => $trx->created_at?->format('d/m/Y H:i:s'),
            'kasir' => $trx->kasir?->name ?? ($isOnline ? 'Sistem Online' : 'Kasir'),
            'pelanggan' => $trx->pelanggan?->nama ?? 'Pelanggan Umum',
            'telepon' => $trx->pelanggan?->telepon ?: ($trx->pengiriman?->getAttribute('telepon_tujuan') ?? null),
            'pelanggan_sync_uuid' => $trx->pelanggan?->sync_uuid,
            'metode_bayar' => $trx->metode_bayar,
            'subtotal' => (float) $trx->subtotal,
            'diskon' => $diskonKasirItem,
            'diskon_partai' => (float) ($trx->diskon_partai ?? 0),
            'diskon_poin' => (float) ($trx->diskon_poin ?? 0),
            'diskon_tier' => (float) ($trx->diskon_tier ?? 0),
            'pajak' => (float) $trx->pajak_nominal,
            'total' => (float) $trx->total_akhir,
            'bayar' => (float) $trx->jumlah_bayar,
            'kembalian' => (float) $trx->kembalian,
            'status' => $trx->status,
            'void' => $trx->status === 'void' ? [
                'oleh' => $trx->voidBy?->name ?? '-',
                'pada' => $trx->void_at?->format('d/m/Y H:i:s'),
                'alasan' => $trx->void_alasan,
            ] : null,
            'returns' => $trx->returnPenjualan->map(fn ($r) => [
                'id' => $r->id,
                'no_return' => $r->no_return,
                'tanggal' => $r->tanggal?->format('d/m/Y'),
                'status' => $r->status,
                'tipe_penyelesaian' => $r->tipe_penyelesaian,
                'jumlah' => (float) $r->jumlah,
                'alasan' => $r->alasan,
            ])->toArray(),
            'sumber' => $trx->sumber,
            'catatan' => $trx->catatan,
            'items' => $trx->items->map(fn ($it) => [
                'nama' => $it->produk?->nama ?? 'Produk',
                'sku' => $it->produk?->sku ?? '-',
                'qty' => (int) $it->jumlah,
                'satuan' => $it->satuan ?? 'pcs',
                'konversi' => (float) ($it->konversi ?? 1),
                'harga' => (float) $it->harga_satuan,
                'subtotal' => (float) $it->subtotal,
            ])->toArray(),
            'tiket_servis_id' => $trx->tiket_servis_id,
            'no_tiket' => $trx->tiketServis?->no_tiket,
            'pengiriman' => $trx->pengiriman ? [
                'kurir' => $trx->pengiriman->kurir,
                'layanan' => $trx->pengiriman->layanan,
                'no_resi' => $trx->pengiriman->tracking_id ?? $trx->pengiriman->no_resi ?? null,
                'status' => $trx->pengiriman->status,
                'ongkir' => (float) $trx->pengiriman->ongkir,
                'nama_penerima' => $trx->pengiriman->nama_penerima,
                'telepon_tujuan' => $trx->pengiriman->telepon_tujuan,
                'alamat_tujuan' => $trx->pengiriman->alamat_tujuan,
            ] : null,
            'channel' => $trx->channelOrder?->channel?->nama,
            'channel_platform' => $trx->channelOrder?->channel?->platform,
            'channel_order_id' => $trx->channelOrder?->channel_order_id,
            'piutang' => $trx->piutang ? [
                'id' => $trx->piutang->id,
                'no_piutang' => $trx->piutang->no_piutang,
                'status' => $trx->piutang->status,
                'jumlah' => (float) $trx->piutang->jumlah,
                'jumlah_dibayar' => (float) $trx->piutang->jumlah_dibayar,
                'sisa' => (float) $trx->piutang->sisa,
                'jatuh_tempo' => $trx->piutang->jatuh_tempo?->format('d/m/Y'),
            ] : null,
        ];

        $this->showDetailModal = true;
    }

    /** Kirim ringkasan transaksi ke WA pelanggan lewat gateway cloud. */
    public function kirimStrukWa(): void
    {
        $detail = $this->selectedDetail;
        if (! $detail || empty($detail['telepon'])) {
            $this->dispatch('alert', ['type' => 'warning', 'message' => 'Nomor WhatsApp pelanggan belum tersedia.']);

            return;
        }

        $baris = [
            config('app.name', 'Bremspace'),
            'STRUK TRANSAKSI',
            'No: '.($detail['no_transaksi'] ?? '-'),
            'Tanggal: '.($detail['tanggal'] ?? '-'),
            'Pelanggan: '.($detail['pelanggan'] ?? 'Umum'),
        ];
        foreach (($detail['items'] ?? []) as $item) {
            $baris[] = ($item['qty'] ?? 1).'x '.($item['nama'] ?? 'Item')
                .' = Rp '.number_format((float) ($item['subtotal'] ?? 0), 0, ',', '.');
        }
        $baris[] = 'TOTAL: Rp '.number_format((float) ($detail['total'] ?? 0), 0, ',', '.');
        $baris[] = 'Terima kasih atas kunjungan Anda.';

        $berhasil = app(CloudWaService::class)->kirim(
            (string) $detail['telepon'],
            'Struk Transaksi '.($detail['no_transaksi'] ?? ''),
            implode("\n", $baris),
            [
                'audience' => 'pelanggan',
                'kategori' => 'transaksi',
                'pelanggan_sync_uuid' => $detail['pelanggan_sync_uuid'] ?? null,
                'sumber' => 'kasir',
            ]
        );

        $this->dispatch('alert', $berhasil
            ? ['type' => 'success', 'message' => 'Struk dikirim via WA (cloud).']
            : ['type' => 'error', 'message' => 'Gagal mengirim WA. Coba lagi beberapa saat.']);
    }

    public function lihatDetailServis(int $id): void
    {
        $cabangId = $this->getActiveCabangId();
        $tiket = TiketServis::with(['pelanggan', 'teknisi', 'items.produk', 'estimasiItems.produk', 'spareparts.produk', 'transaksi.kasir', 'cabang'])
            ->when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId))
            ->findOrFail($id);

        $rincian = $tiket->getRincianBiayaLengkap();

        $this->selectedDetail = [
            'tipe' => 'servis',
            'id' => $tiket->id,
            'no_tiket' => $tiket->no_tiket,
            'no_transaksi' => $tiket->transaksi?->no_transaksi,
            'tanggal_masuk' => $tiket->created_at?->format('d/m/Y H:i'),
            'tanggal_selesai' => $tiket->tanggal_selesai?->format('d/m/Y H:i') ?? '-',
            'tanggal_bayar' => $tiket->tanggal_bayar?->format('d/m/Y H:i') ?? '-',
            'pelanggan' => $tiket->pelanggan?->nama ?? $tiket->nama_pelanggan ?? 'Pelanggan Umum',
            'telepon' => $tiket->pelanggan?->telepon ?? $tiket->telepon_pelanggan ?? '-',
            'perangkat' => $tiket->jenis_hp.($tiket->seri_hp ? ' ('.$tiket->seri_hp.')' : ''),
            'keluhan' => $tiket->keluhan ?? '-',
            'teknisi' => $tiket->teknisi?->name ?? 'Belum Ditugaskan',
            'kasir' => $tiket->transaksi?->kasir?->name ?? '-',
            'metode_bayar' => $tiket->metode_pembayaran ?? $tiket->transaksi?->metode_bayar ?? 'tunai',
            'status' => $tiket->status,
            'status_pembayaran' => $tiket->status_pembayaran,
            'no_jurnal' => $tiket->no_jurnal_bayar ?? '-',
            'total_jasa' => (float) $rincian['total_jasa'],
            'total_part' => (float) $rincian['total_part'],
            'total' => (float) $rincian['total'],
            'items' => $rincian['items'],
            'catatan' => $tiket->catatan_teknisi ?? $tiket->keterangan ?? '-',
        ];

        $this->showDetailModal = true;
    }

    public function lihatDetailMutasi(int $id): void
    {
        $cabangId = $this->getActiveCabangId();
        $mutasi = DB::table('kas_mutasi_laci')
            ->leftJoin('users', 'kas_mutasi_laci.user_id', '=', 'users.id')
            ->leftJoin('akun_coa', 'kas_mutasi_laci.akun_lawan_kode', '=', 'akun_coa.kode')
            ->select(
                'kas_mutasi_laci.*',
                'users.name as user_name',
                'akun_coa.nama as akun_nama'
            )
            ->when($cabangId, fn ($q) => $q->where('kas_mutasi_laci.cabang_id', $cabangId))
            ->where('kas_mutasi_laci.id', $id)
            ->first();

        if (! $mutasi) {
            return;
        }

        $this->selectedDetail = [
            'tipe' => 'mutasi',
            'id' => $mutasi->id,
            'no_jurnal' => $mutasi->no_jurnal ?? ('MUTASI-#'.$mutasi->id),
            'jenis' => $mutasi->jenis,
            'nominal' => (float) $mutasi->nominal,
            'tanggal' => Carbon::parse($mutasi->created_at)->format('d/m/Y H:i:s'),
            'operator' => $mutasi->user_name ?? 'Kasir',
            'akun_kode' => $mutasi->akun_lawan_kode ?? '-',
            'akun_nama' => $mutasi->akun_nama ?? 'Kas',
            'keterangan' => $mutasi->keterangan ?? '-',
        ];

        $this->showDetailModal = true;
    }

    public function lihatDetailRetur(int $id): void
    {
        $cabangId = $this->getActiveCabangId();
        $retur = ReturnPenjualan::with(['transaksi.items.produk', 'pelanggan', 'user', 'items.produk', 'items.gudang', 'items.supplier', 'tukarTransaksi', 'cabang'])
            ->when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId))
            ->findOrFail($id);

        $this->selectedDetail = [
            'tipe' => 'retur',
            'id' => $retur->id,
            'no_return' => $retur->no_return,
            'no_transaksi' => $retur->transaksi?->no_transaksi ?? '-',
            'transaksi_id' => $retur->transaksi_id,
            'tanggal' => $retur->tanggal?->format('d/m/Y') ?? $retur->created_at?->format('d/m/Y H:i'),
            'pelanggan' => $retur->pelanggan?->nama ?? 'Pelanggan Umum',
            'operator' => $retur->user?->name ?? 'Kasir',
            'tipe_penyelesaian' => $retur->tipe_penyelesaian,
            'metode_pengembalian' => $retur->metode_pengembalian,
            'status' => $retur->status,
            'jumlah' => (float) $retur->jumlah,
            'alasan' => $retur->alasan ?? '-',
            'catatan_qc' => $retur->catatan_qc ?? '-',
            'items' => $retur->items->map(fn ($it) => [
                'nama' => $it->produk?->nama ?? 'Produk',
                'sku' => $it->produk?->sku ?? '-',
                'qty' => (float) $it->jumlah,
                'harga' => (float) $it->harga_satuan,
                'subtotal' => (float) $it->subtotal,
                'kondisi' => $it->kondisi_barang,
                'lokasi' => $it->gudang?->nama ?: 'Gudang retur',
                'status_karantina' => $it->status_karantina,
                'supplier' => $it->supplier?->nama ?: '-',
                'sn' => $it->nomor_seri ?? [],
            ])->toArray(),
            'tukar_transaksi' => $retur->tukarTransaksi ? [
                'id' => $retur->tukarTransaksi->id,
                'no_transaksi' => $retur->tukarTransaksi->no_transaksi,
                'total' => (float) $retur->tukarTransaksi->total_akhir,
                'selisih' => (float) $retur->selisih_nominal,
            ] : null,
        ];

        $this->showDetailModal = true;
    }

    public function lihatDetailReturPembelian(int $id): void
    {
        $cabangId = $this->getActiveCabangId();
        $retur = ReturnPembelian::with(['purchaseOrder', 'supplier', 'user', 'items.produk', 'gudang.cabang'])
            ->when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId))
            ->findOrFail($id);

        $this->selectedDetail = [
            'tipe' => 'retur_pembelian',
            'id' => $retur->id,
            'no_return' => $retur->no_return,
            'no_po' => $retur->purchaseOrder?->no_po ?? 'Pool Karantina Supplier',
            'po_id' => $retur->purchase_order_id,
            'tanggal' => $retur->tanggal?->format('d/m/Y') ?? $retur->created_at?->format('d/m/Y H:i'),
            'supplier' => $retur->supplier?->nama ?? 'Supplier',
            'supplier_telepon' => $retur->supplier?->telepon ?? '-',
            'operator' => $retur->user?->name ?? 'Staff Gudang',
            'gudang' => $retur->gudang?->nama ?? 'Gudang',
            'metode_pengembalian' => $retur->metode_pengembalian,
            'status' => $retur->status,
            'jumlah' => (float) $retur->jumlah,
            'alasan' => $retur->alasan ?? '-',
            'items' => $retur->items->map(fn ($it) => [
                'nama' => $it->produk?->nama ?? 'Produk',
                'sku' => $it->produk?->sku ?? '-',
                'qty' => (float) $it->jumlah,
                'harga_beli' => (float) $it->harga_beli,
                'subtotal' => (float) $it->subtotal,
            ])->toArray(),
        ];

        $this->showDetailModal = true;
    }

    public function lihatDetailPembelian(int $id): void
    {
        $cabangId = $this->getActiveCabangId();
        $po = PurchaseOrder::with(['supplier', 'gudangTujuan.cabang', 'items.produk', 'returnPembelian.items.produk'])
            ->whereHas('gudangTujuan', fn ($q) => $q->where('cabang_id', $cabangId))
            ->findOrFail($id);

        $items = [];
        $totalBisaDireturCount = 0;

        foreach ($po->items as $it) {
            $qtyPo = (float) $it->jumlah;
            $sudahRetur = (float) ReturnPembelianItem::whereHas('returnPembelian', fn ($q) => $q->whereIn('status', ['draft', 'menunggu', 'disetujui', 'selesai']))
                ->where('produk_id', $it->produk_id)
                ->where('sku_variant_id', $it->sku_variant_id)
                ->whereHas('returnPembelian', fn ($q) => $q->where('purchase_order_id', $po->id))
                ->sum('jumlah');

            $sisaRetur = max(0, $qtyPo - $sudahRetur);

            $stokItem = StokItem::where('gudang_id', $po->gudang_tujuan_id)
                ->where('produk_id', $it->produk_id)
                ->where('sku_variant_id', $it->sku_variant_id)
                ->first();
            $stokTersedia = $stokItem ? (int) $stokItem->jumlah : 0;

            if ($sisaRetur > 0 && $stokTersedia > 0) {
                $totalBisaDireturCount++;
            }

            $items[] = [
                'id' => $it->id,
                'nama' => $it->produk?->nama ?? 'Produk',
                'sku' => $it->produk?->sku ?? '-',
                'satuan' => $it->produk?->satuan ?? 'pcs',
                'qty' => $qtyPo,
                'sudah_retur' => $sudahRetur,
                'sisa_retur' => $sisaRetur,
                'stok_tersedia' => $stokTersedia,
                'harga_beli' => (float) $it->harga_beli,
                'subtotal' => (float) $it->subtotal,
            ];
        }

        $bisaDiretur = $po->status === 'diterima' && $totalBisaDireturCount > 0;

        $this->selectedDetail = [
            'tipe' => 'pembelian',
            'id' => $po->id,
            'no_po' => $po->no_po,
            'tanggal' => $po->created_at?->format('d/m/Y H:i:s'),
            'supplier' => $po->supplier?->nama ?? 'Supplier',
            'supplier_telepon' => $po->supplier?->telepon ?? '-',
            'supplier_alamat' => $po->supplier?->alamat ?? '-',
            'gudang' => $po->gudangTujuan?->nama ?? 'Gudang',
            'metode_bayar' => $po->metode_bayar,
            'jatuh_tempo' => $po->jatuh_tempo?->format('d/m/Y') ?? '-',
            'status' => $po->status,
            'total' => (float) $po->total,
            'total_dibayar' => (float) $po->total_dibayar,
            'sisa_utang' => (float) $po->sisa,
            'catatan' => $po->catatan ?? '-',
            'bisa_diretur' => $bisaDiretur,
            'items' => $items,
            'returns' => $po->returnPembelian->map(fn ($r) => [
                'id' => $r->id,
                'no_return' => $r->no_return,
                'tanggal' => $r->tanggal?->format('d/m/Y'),
                'status' => $r->status,
                'metode_pengembalian' => $r->metode_pengembalian,
                'jumlah' => (float) $r->jumlah,
                'alasan' => $r->alasan,
            ])->toArray(),
        ];

        $this->showDetailModal = true;
    }

    public function bukaModalReturPembelian(int $poId): void
    {
        $cabangId = $this->getActiveCabangId();
        $po = PurchaseOrder::with(['items.produk', 'supplier', 'gudangTujuan'])
            ->whereHas('gudangTujuan', fn ($q) => $q->where('cabang_id', $cabangId))
            ->findOrFail($poId);

        if ($po->status !== 'diterima') {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => "Hanya transaksi pembelian berstatus 'diterima' yang dapat diretur ke supplier (status saat ini: {$po->status})",
            ]);

            return;
        }

        $returItems = [];
        foreach ($po->items as $it) {
            $qtyPo = (float) $it->jumlah;
            $sudahRetur = (float) ReturnPembelianItem::whereHas('returnPembelian', fn ($q) => $q->whereIn('status', ['draft', 'menunggu', 'disetujui', 'selesai']))
                ->where('produk_id', $it->produk_id)
                ->where('sku_variant_id', $it->sku_variant_id)
                ->whereHas('returnPembelian', fn ($q) => $q->where('purchase_order_id', $po->id))
                ->sum('jumlah');

            $sisaRetur = max(0, $qtyPo - $sudahRetur);

            $stokItem = StokItem::where('gudang_id', $po->gudang_tujuan_id)
                ->where('produk_id', $it->produk_id)
                ->where('sku_variant_id', $it->sku_variant_id)
                ->first();
            $stokTersedia = $stokItem ? (int) $stokItem->jumlah : 0;

            $returItems[$it->id] = [
                'po_item_id' => $it->id,
                'produk_id' => $it->produk_id,
                'produk_nama' => $it->produk?->nama ?? 'Produk',
                'sku' => $it->produk?->sku ?? '-',
                'satuan' => $it->produk?->satuan ?? 'pcs',
                'harga_beli' => (float) $it->harga_beli,
                'qty_po' => $qtyPo,
                'sudah_retur' => $sudahRetur,
                'sisa_bisa_retur' => $sisaRetur,
                'stok_tersedia' => $stokTersedia,
                'jumlah_retur' => 0,
                'sn_raw' => '',
            ];
        }

        $this->returPoId = $po->id;
        $this->returNoPo = $po->no_po;
        $this->returSupplierNama = $po->supplier?->nama ?? 'Supplier';
        $this->returAlasan = '';
        $this->returMetodePengembalian = ((float) $po->sisa > 0) ? 'utang' : 'saldo';
        $this->returItems = $returItems;
        $this->resetValidation();

        $this->showReturPembelianModal = true;
    }

    public function tutupModalReturPembelian(): void
    {
        $this->showReturPembelianModal = false;
        $this->returPoId = null;
        $this->returNoPo = null;
        $this->returSupplierNama = null;
        $this->returItems = [];
        $this->resetValidation();
    }

    public function prosesSimpanReturPembelian(): void
    {
        $this->validate([
            'returAlasan' => 'required|string|min:4|max:500',
            'returMetodePengembalian' => 'required|in:utang,saldo,kas',
        ], [
            'returAlasan.required' => 'Alasan retur pembelian wajib diisi',
            'returAlasan.min' => 'Alasan retur minimal 4 karakter',
            'returMetodePengembalian.required' => 'Pilih metode penyelesaian retur',
        ]);

        if (! $this->returPoId) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Tidak ada PO yang dipilih']);

            return;
        }

        $cabangId = $this->getActiveCabangId();
        $po = PurchaseOrder::whereHas('gudangTujuan', fn ($q) => $q->where('cabang_id', $cabangId))
            ->findOrFail($this->returPoId);

        $itemsPayload = [];
        $totalQtyRetur = 0;

        foreach ($this->returItems as $poItemId => $itemData) {
            $qty = (float) ($itemData['jumlah_retur'] ?? 0);
            if ($qty > 0) {
                $sisaBisaRetur = (float) ($itemData['sisa_bisa_retur'] ?? 0);
                $stokTersedia = (float) ($itemData['stok_tersedia'] ?? 0);

                if ($qty > $sisaBisaRetur + 0.001) {
                    $this->addError("returItems.{$poItemId}.jumlah_retur", "Jumlah retur ({$qty}) melebihi sisa item PO ({$sisaBisaRetur})");

                    return;
                }

                if ($qty > $stokTersedia + 0.001) {
                    $this->addError("returItems.{$poItemId}.jumlah_retur", "Jumlah retur ({$qty}) melebihi stok fisik tersedia di gudang ({$stokTersedia})");

                    return;
                }

                $snList = [];
                if (! empty($itemData['sn_raw'])) {
                    $snList = preg_split('/[\r\n,;]+/', (string) $itemData['sn_raw']) ?: [];
                    $snList = array_values(array_filter(array_map('trim', $snList)));
                }

                $itemsPayload[] = [
                    'purchase_order_item_id' => (int) $poItemId,
                    'jumlah' => $qty,
                    'sn' => $snList,
                ];

                $totalQtyRetur += $qty;
            }
        }

        if (empty($itemsPayload) || $totalQtyRetur <= 0) {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => 'Pilih minimal satu item barang dengan jumlah retur > 0',
            ]);

            return;
        }

        try {
            $retur = app(ReturnPembelianService::class)->buatRetur(
                $po,
                $itemsPayload,
                $this->returAlasan,
                $this->returMetodePengembalian,
                auth()->id()
            );

            $noReturn = $retur->no_return;
            $statusRetur = $retur->status;
            $this->tutupModalReturPembelian();

            if ($this->selectedDetail && ($this->selectedDetail['id'] ?? null) === $po->id && $this->selectedDetail['tipe'] === 'pembelian') {
                $this->lihatDetailPembelian($po->id);
            }

            $msg = $statusRetur === 'selesai'
                ? "Retur Pembelian {$noReturn} berhasil dieksekusi! Stok fisik terpotong & keuangan tersinkronisasi."
                : "Retur Pembelian {$noReturn} berhasil dibuat dan menunggu persetujuan (approval) workflow.";

            $this->dispatch('alert', [
                'type' => 'success',
                'message' => $msg,
            ]);
        } catch (\Throwable $e) {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => 'Gagal memproses retur pembelian: '.$e->getMessage(),
            ]);
        }
    }

    public function cetakUlangStruk(string $tipe, int $id): void
    {
        $cabangId = $this->getActiveCabangId();

        if ($tipe === 'pos' || $tipe === 'online') {
            $trx = Transaksi::with(['items.produk', 'pelanggan.tierMembership', 'kasir', 'cabang', 'pengiriman', 'piutang'])
                ->when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId))
                ->find($id);

            if (! $trx) {
                return;
            }

            $kasirName = $trx->kasir?->name;
            if (! $kasirName) {
                $kasirName = $trx->sumber === 'marketplace' ? 'Web Store' : (str_starts_with((string) $trx->sumber, 'channel:') ? strtoupper(str_replace('channel:', '', $trx->sumber)) : 'Kasir');
            }

            $pelanggan = $trx->pelanggan;
            $saldoPoin = $pelanggan?->poin_loyalty ?? 0;
            $tipeKonsumen = $pelanggan ? app(PelangganService::class)->tipeKonsumen($pelanggan) : 'retail';

            $isPiutang = in_array(strtolower($trx->metode_bayar ?? ''), ['piutang', 'kasbon']) || (bool) $trx->piutang;
            $piutangModel = $trx->piutang;
            $jatuhTempoTgl = $piutangModel?->jatuh_tempo ? Carbon::parse($piutangModel->jatuh_tempo)->format('d/m/Y') : ($isPiutang ? $trx->created_at?->copy()->addDays(30)->format('d/m/Y') : null);
            $sisaPiutang = $piutangModel ? (float) $piutangModel->sisa_piutang : ($isPiutang ? (float) $trx->total_akhir : 0);

            $items = $trx->items->map(function ($it) {
                $retailPerUnit = (float) ($it->produk?->harga_jual_retail ?? $it->harga_satuan);
                if ($it->konversi > 0 && $it->satuan !== ($it->produk?->satuan ?: 'pcs')) {
                    $retailPerUnit = round($retailPerUnit * (float) $it->konversi, 2);
                }
                $hargaSatuan = (float) $it->harga_satuan;
                $qty = (int) $it->jumlah;
                $diskonPerUnit = max(0, $retailPerUnit - $hargaSatuan);

                return [
                    'nama' => $it->produk?->nama ?? 'Produk',
                    'qty' => $qty,
                    'satuan' => $it->satuan,
                    'konversi' => $it->konversi,
                    'harga' => $hargaSatuan,
                    'harga_retail' => $retailPerUnit,
                    'diskon_per_unit' => $diskonPerUnit,
                    'diskon_total' => $diskonPerUnit * $qty,
                    'subtotal_retail' => $retailPerUnit * $qty,
                    'subtotal' => (float) $it->subtotal,
                    'catatan' => $it->catatan,
                ];
            })->toArray();

            $subtotalRetail = array_sum(array_column($items, 'subtotal_retail'));
            $modeReward = $trx->mode_reward_mitra ?? 'diskon_langsung';
            $diskonTier = $modeReward === 'komisi_akumulasi' ? 0.0 : max(0, $subtotalRetail - (float) $trx->subtotal);

            $diskonPartai = (float) ($trx->diskon_partai ?? 0);
            $diskonPoin = (float) ($trx->diskon_poin ?? 0);
            $poinDitukar = (int) ($trx->poin_ditukar ?? 0);
            $komisiMitra = (float) ($trx->komisi_mitra_nominal ?? 0);
            $diskonKasir = (float) $trx->diskon_nominal;
            if ((float) ($trx->diskon_persen ?? 0) > 0) {
                $diskonKasir += round(((float) $trx->subtotal * (float) $trx->diskon_persen) / 100, 2);
            }
            $hematTotal = $diskonTier + $diskonPartai + $diskonPoin + $diskonKasir;

            $isPickup = str_contains(strtolower($trx->catatan ?? ''), 'ambil_ke_toko');
            $ongkir = (float) ($trx->pengiriman?->ongkir ?? 0);
            $kurir = $isPickup ? 'Ambil di Toko (Pickup)' : ($trx->pengiriman?->kurir ?? ($trx->sumber !== 'pos' ? 'Ekspedisi' : null));
            $resi = $trx->pengiriman?->tracking_id ?? null;
            $alamat = $trx->pengiriman?->alamat_tujuan ?? $trx->pelanggan?->alamat ?? null;

            $this->completedTransactionId = $trx->id;
            $this->receiptData = [
                'no_transaksi' => $trx->no_transaksi,
                'waktu' => $trx->created_at?->format('d/m/Y H:i') ?? now()->format('d/m/Y H:i'),
                'kasir' => $kasirName,
                'pelanggan' => $trx->pelanggan?->nama ?? 'Pelanggan Umum',
                'telepon' => $trx->pelanggan?->telepon ?? null,
                'alamat' => $alamat,
                'kurir' => $kurir,
                'resi' => $resi,
                'is_pickup' => $isPickup,
                'sumber' => $trx->sumber,
                'tier' => $trx->pelanggan?->tierMembership?->nama ?? ($tipeKonsumen === 'reseller' ? 'Reseller' : ($tipeKonsumen === 'agen' ? 'Agen' : 'Retail')),
                'tipe_konsumen' => $tipeKonsumen,
                'saldo_poin' => $saldoPoin,
                'poin_ditukar' => $poinDitukar,
                'diskon_poin' => $diskonPoin,
                'diskon_partai' => $diskonPartai,
                'mode_reward_mitra' => $modeReward,
                'komisi_mitra_nominal' => $komisiMitra,
                'items' => $items,
                'subtotal_retail' => $subtotalRetail,
                'diskon_tier' => $diskonTier,
                'subtotal' => (float) $trx->subtotal,
                'ongkir' => $ongkir,
                'diskon' => $diskonKasir,
                'diskon_nominal' => (float) $trx->diskon_nominal,
                'diskon_persen' => (float) ($trx->diskon_persen ?? 0),
                'pajak' => (float) $trx->pajak_nominal,
                'ppn_persen' => (float) ($trx->ppn_persen ?? 0),
                'total' => (float) $trx->total_akhir,
                'bayar' => (float) ($trx->jumlah_bayar ?: $trx->total_akhir),
                'kembali' => (float) ($trx->kembalian ?? 0),
                'kembalian' => (float) ($trx->kembalian ?? 0),
                'hemat_total' => $hematTotal,
                'metode' => strtoupper($trx->metode_bayar ?: 'ONLINE'),
                'is_piutang' => $isPiutang,
                'jatuh_tempo' => $jatuhTempoTgl,
                'sisa_piutang' => $sisaPiutang,
                'cabang' => $trx->cabang?->nama ?? config('app.name', 'Bremspace'),
                'garansi' => $trx->garansi_teks ?: null,
            ];

            $this->showReceiptModal = true;
        } elseif ($tipe === 'servis') {
            $tiket = TiketServis::with(['pelanggan', 'cabang', 'transaksi.kasir', 'items.produk', 'estimasiItems.produk', 'spareparts.produk'])
                ->when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId))
                ->find($id);

            if (! $tiket) {
                return;
            }

            $rincian = $tiket->getRincianBiayaLengkap();
            $this->completedTransactionId = $tiket->transaksi?->id;
            $this->receiptData = [
                'no_transaksi' => $tiket->transaksi?->no_transaksi ?? $tiket->no_tiket,
                'no_tiket' => $tiket->no_tiket,
                'jenis_hp' => $tiket->jenis_hp,
                'waktu' => $tiket->tanggal_bayar?->format('d/m/Y H:i') ?? $tiket->tanggal_selesai?->format('d/m/Y H:i') ?? now()->format('d/m/Y H:i'),
                'kasir' => $tiket->transaksi?->kasir?->name ?? auth()->user()?->name ?? 'Kasir',
                'pelanggan' => $tiket->pelanggan?->nama ?? $tiket->nama_pelanggan ?? 'Pelanggan Umum',
                'telepon' => $tiket->telepon_pelanggan ?? $tiket->pelanggan?->telepon ?? null,
                'items' => array_map(fn ($it) => [
                    'nama' => $it['nama'],
                    'qty' => (int) $it['qty'],
                    'harga' => (float) $it['harga'],
                    'subtotal' => (float) $it['subtotal'],
                ], $rincian['items']),
                'subtotal' => (float) $rincian['total'],
                'diskon' => 0.0,
                'pajak' => 0.0,
                'total' => (float) $rincian['total'],
                'bayar' => (float) ($tiket->transaksi?->jumlah_bayar ?? $rincian['total']),
                'kembalian' => (float) ($tiket->transaksi?->kembalian ?? 0),
                'metode' => strtoupper($tiket->metode_pembayaran ?? $tiket->transaksi?->metode_bayar ?? 'TUNAI'),
                'cabang' => $tiket->cabang?->nama ?? (config('app.name', 'Bremspace').' Servis'),
            ];

            $this->showReceiptModal = true;
        } elseif ($tipe === 'retur' || $tipe === 'retur_penjualan') {
            $retur = ReturnPenjualan::with(['items.produk', 'pelanggan', 'user', 'cabang'])
                ->when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId))
                ->find($id);

            if (! $retur) {
                return;
            }

            $items = $retur->items->map(fn ($it) => [
                'nama' => '[RETUR] '.($it->produk?->nama ?? 'Produk'),
                'qty' => (int) $it->jumlah,
                'harga' => (float) $it->harga_satuan,
                'subtotal' => (float) $it->subtotal,
            ])->toArray();

            $this->completedTransactionId = $retur->transaksi_id;
            $this->receiptData = [
                'no_transaksi' => $retur->no_return,
                'waktu' => $retur->tanggal?->format('d/m/Y H:i') ?? $retur->created_at?->format('d/m/Y H:i') ?? now()->format('d/m/Y H:i'),
                'kasir' => $retur->user?->name ?? 'Kasir',
                'pelanggan' => $retur->pelanggan?->nama ?? 'Pelanggan Umum',
                'telepon' => $retur->pelanggan?->telepon ?? null,
                'items' => $items,
                'subtotal' => (float) $retur->jumlah,
                'diskon' => 0.0,
                'pajak' => 0.0,
                'total' => (float) $retur->jumlah,
                'bayar' => (float) $retur->jumlah,
                'kembalian' => 0.0,
                'metode' => 'RETUR ('.strtoupper($retur->metode_pengembalian ?? 'KAS').')',
                'cabang' => $retur->cabang?->nama ?? config('app.name', 'Bremspace'),
            ];

            $this->showReceiptModal = true;
        } elseif ($tipe === 'retur_pembelian') {
            $retur = ReturnPembelian::with(['items.produk', 'supplier', 'user', 'cabang', 'purchaseOrder'])
                ->when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId))
                ->find($id);

            if (! $retur) {
                return;
            }

            $items = $retur->items->map(fn ($it) => [
                'nama' => '[RETUR BELI] '.($it->produk?->nama ?? 'Produk'),
                'qty' => (int) $it->jumlah,
                'harga' => (float) $it->harga_beli,
                'subtotal' => (float) $it->subtotal,
            ])->toArray();

            $this->completedTransactionId = $retur->purchase_order_id;
            $this->receiptData = [
                'no_transaksi' => $retur->no_return,
                'waktu' => $retur->tanggal?->format('d/m/Y H:i') ?? $retur->created_at?->format('d/m/Y H:i') ?? now()->format('d/m/Y H:i'),
                'kasir' => $retur->user?->name ?? 'Staff Gudang',
                'pelanggan' => 'Supplier: '.($retur->supplier?->nama ?? '-'),
                'telepon' => $retur->supplier?->telepon ?? null,
                'items' => $items,
                'subtotal' => (float) $retur->jumlah,
                'diskon' => 0.0,
                'pajak' => 0.0,
                'total' => (float) $retur->jumlah,
                'bayar' => (float) $retur->jumlah,
                'kembalian' => 0.0,
                'metode' => 'RETUR BELI ('.strtoupper($retur->metode_pengembalian ?? 'UTANG').')',
                'cabang' => $retur->cabang?->nama ?? config('app.name', 'Bremspace'),
            ];

            $this->showReceiptModal = true;
        }
    }

    public function tutupDetailModal(): void
    {
        $this->showDetailModal = false;
        $this->selectedDetail = null;
    }

    public function render()
    {
        $cabangId = $this->getActiveCabangId();
        [$startUtc, $endUtc] = $this->getDateBoundaries();

        // Ringkasan metrik periode / tanggal terpilih
        $ringkasan = [
            'total_penjualan_pos' => 0.0,
            'count_penjualan_pos' => 0,
            'total_pesanan_online' => 0.0,
            'count_pesanan_online' => 0,
            'total_mutasi_masuk' => 0.0,
            'total_mutasi_keluar' => 0.0,
            'total_servis_selesai' => 0.0,
            'count_servis_selesai' => 0,
            'total_arus_masuk' => 0.0,
            'total_kas_bersih' => 0.0,
        ];

        if ($cabangId) {
            // POS penjualan (agregat total & count sekali query)
            $posStats = Transaksi::where('cabang_id', $cabangId)
                ->where(function ($q) {
                    $q->whereNull('sumber')->orWhere('sumber', 'pos');
                })
                ->whereBetween('created_at', [$startUtc, $endUtc])
                ->where('status', 'selesai')
                ->selectRaw('COALESCE(SUM(total_akhir), 0) as total, COUNT(*) as count')
                ->first();

            $ringkasan['total_penjualan_pos'] = (float) ($posStats->total ?? 0);
            $ringkasan['count_penjualan_pos'] = (int) ($posStats->count ?? 0);

            // Pesanan Online (Web Ute Store & Omnichannel)
            $onlineStats = Transaksi::where('cabang_id', $cabangId)
                ->where(function ($q) {
                    $q->where('sumber', 'marketplace')
                        ->orWhere('sumber', 'like', 'channel:%');
                })
                ->whereBetween('created_at', [$startUtc, $endUtc])
                ->whereIn('status', ['lunas', 'diproses', 'dikirim', 'siap_diambil', 'selesai'])
                ->selectRaw('COALESCE(SUM(total_akhir), 0) as total, COUNT(*) as count')
                ->first();

            $ringkasan['total_pesanan_online'] = (float) ($onlineStats->total ?? 0);
            $ringkasan['count_pesanan_online'] = (int) ($onlineStats->count ?? 0);

            // Mutasi kas laci
            $mutasiStats = DB::table('kas_mutasi_laci')
                ->where('cabang_id', $cabangId)
                ->whereBetween('created_at', [$startUtc, $endUtc])
                ->selectRaw("
                    COALESCE(SUM(CASE WHEN jenis = 'masuk' THEN nominal ELSE 0 END), 0) as total_masuk,
                    COALESCE(SUM(CASE WHEN jenis = 'keluar' THEN nominal ELSE 0 END), 0) as total_keluar
                ")
                ->first();

            $ringkasan['total_mutasi_masuk'] = (float) ($mutasiStats->total_masuk ?? 0);
            $ringkasan['total_mutasi_keluar'] = (float) ($mutasiStats->total_keluar ?? 0);

            // Servis selesai & lunas (transaksi pos servis + tiket servis lunas langsung)
            $servisTrxStats = Transaksi::where('cabang_id', $cabangId)
                ->where('sumber', 'servis')
                ->whereBetween('created_at', [$startUtc, $endUtc])
                ->where('status', 'selesai')
                ->selectRaw('COALESCE(SUM(total_akhir), 0) as total, COUNT(*) as count')
                ->first();

            $servisDirectStats = TiketServis::where('cabang_id', $cabangId)
                ->whereNull('transaksi_id')
                ->where('status_pembayaran', 'lunas')
                ->where(function ($q) use ($startUtc, $endUtc) {
                    $q->whereBetween('tanggal_bayar', [$startUtc, $endUtc])
                        ->orWhereBetween('tanggal_selesai', [$startUtc, $endUtc]);
                })
                ->selectRaw('COALESCE(SUM(estimasi_biaya), 0) as total, COUNT(*) as count')
                ->first();

            $servisTrxSum = (float) ($servisTrxStats->total ?? 0);
            $servisTrxCount = (int) ($servisTrxStats->count ?? 0);
            $servisDirectSum = (float) ($servisDirectStats->total ?? 0);
            $servisDirectCount = (int) ($servisDirectStats->count ?? 0);

            $ringkasan['total_servis_selesai'] = $servisTrxSum + $servisDirectSum;
            $ringkasan['count_servis_selesai'] = $servisTrxCount + $servisDirectCount;

            // Retur Penjualan (Konsumen)
            $returJualStats = DB::table('return_penjualan')
                ->where('cabang_id', $cabangId)
                ->whereDate('tanggal', '>=', $this->localDate($startUtc))
                ->whereDate('tanggal', '<=', $this->localDate($endUtc))
                ->selectRaw('COALESCE(SUM(jumlah), 0) as total, COUNT(*) as count')
                ->first();
            $ringkasan['total_retur_penjualan'] = (float) ($returJualStats->total ?? 0);
            $ringkasan['count_retur_penjualan'] = (int) ($returJualStats->count ?? 0);

            // Retur Pembelian (Supplier)
            $returBeliStats = DB::table('return_pembelian')
                ->where('cabang_id', $cabangId)
                ->whereDate('tanggal', '>=', $this->localDate($startUtc))
                ->whereDate('tanggal', '<=', $this->localDate($endUtc))
                ->selectRaw('COALESCE(SUM(jumlah), 0) as total, COUNT(*) as count')
                ->first();
            $ringkasan['total_retur_pembelian'] = (float) ($returBeliStats->total ?? 0);
            $ringkasan['count_retur_pembelian'] = (int) ($returBeliStats->count ?? 0);

            $ringkasan['total_retur'] = $ringkasan['total_retur_penjualan'] + $ringkasan['total_retur_pembelian'];
            $ringkasan['count_retur'] = $ringkasan['count_retur_penjualan'] + $ringkasan['count_retur_pembelian'];

            // Pembelian PO
            $poStats = DB::table('purchase_order as po')
                ->join('gudang as g', 'po.gudang_tujuan_id', '=', 'g.id')
                ->where('g.cabang_id', $cabangId)
                ->whereBetween('po.created_at', [$startUtc, $endUtc])
                ->selectRaw('COALESCE(SUM(po.total), 0) as total, COUNT(*) as count')
                ->first();
            $ringkasan['total_pembelian_po'] = (float) ($poStats->total ?? 0);
            $ringkasan['count_pembelian_po'] = (int) ($poStats->count ?? 0);

            // Total arus masuk & kas bersih
            $ringkasan['total_arus_masuk'] = $ringkasan['total_penjualan_pos'] + $ringkasan['total_pesanan_online'] + $ringkasan['total_servis_selesai'] + $ringkasan['total_mutasi_masuk'];
            $ringkasan['total_kas_bersih'] = $ringkasan['total_arus_masuk'] - $ringkasan['total_mutasi_keluar'];
        }

        // Query per Tab
        $dataList = null;
        if ($this->activeTab === 'global') {
            $dataList = $cabangId ? $this->getGlobalData($cabangId) : null;
        } elseif ($this->activeTab === 'pos') {
            $dataList = $cabangId ? $this->getPosData($cabangId) : null;
        } elseif ($this->activeTab === 'online') {
            $dataList = $cabangId ? $this->getOnlineData($cabangId) : null;
        } elseif ($this->activeTab === 'servis') {
            $dataList = $cabangId ? $this->getServisData($cabangId) : null;
        } elseif ($this->activeTab === 'pembelian') {
            $dataList = $cabangId ? $this->getPembelianData($cabangId) : null;
        } elseif ($this->activeTab === 'retur') {
            $dataList = $cabangId ? $this->getReturData($cabangId) : null;
        } elseif ($this->activeTab === 'mutasi_kas') {
            $dataList = $cabangId ? $this->getMutasiData($cabangId) : null;
        }

        return view('modules.pos.livewire.riwayat-transaksi-index', [
            'ringkasan' => $ringkasan,
            'dataList' => $dataList,
        ])->layout('layouts.backoffice', ['header' => 'Riwayat Transaksi']);
    }

    protected function getGlobalData(int $cabangId)
    {
        [$startUtc, $endUtc] = $this->getDateBoundaries();
        $metode = $this->filterMetode;
        $status = $this->filterStatus; // 'semua' | 'pos' | 'online' | 'servis' | 'retur' | 'void' | 'mutasi_masuk' | 'mutasi_keluar'
        $search = trim($this->search);

        // 1. Transaksi POS Reguler
        $qPos = DB::table('transaksi as t')
            ->leftJoin('users as u', 't.kasir_id', '=', 'u.id')
            ->leftJoin('pelanggan as p', 't.pelanggan_id', '=', 'p.id')
            ->where('t.cabang_id', $cabangId)
            ->where(function ($q) {
                $q->whereNull('t.sumber')->orWhere('t.sumber', 'pos');
            })
            ->whereBetween('t.created_at', [$startUtc, $endUtc])
            ->select([
                't.id as id',
                DB::raw("'pos' as jenis"),
                't.no_transaksi as no_referensi',
                't.created_at as waktu',
                DB::raw("COALESCE(p.nama, 'Pelanggan Umum') as pihak"),
                DB::raw("COALESCE(u.name, 'Kasir') as operator"),
                't.metode_bayar as metode',
                't.total_akhir as nominal',
                DB::raw("'in' as arah_kas"),
                't.status as status',
                DB::raw("COALESCE(t.catatan, 'Penjualan Kasir POS') as deskripsi"),
                't.id as target_id',
            ]);

        if ($metode) {
            $qPos->where('t.metode_bayar', $metode);
        }

        // 2. Transaksi Pesanan Online (Web Ute Store & Omnichannel)
        $qOnline = DB::table('transaksi as t')
            ->leftJoin('users as u', 't.kasir_id', '=', 'u.id')
            ->leftJoin('pelanggan as p', 't.pelanggan_id', '=', 'p.id')
            ->where('t.cabang_id', $cabangId)
            ->where(function ($q) {
                $q->where('t.sumber', 'marketplace')
                    ->orWhere('t.sumber', 'like', 'channel:%');
            })
            ->whereBetween('t.created_at', [$startUtc, $endUtc])
            ->select([
                't.id as id',
                DB::raw("'online' as jenis"),
                't.no_transaksi as no_referensi',
                't.created_at as waktu',
                DB::raw("COALESCE(p.nama, 'Pelanggan Online') as pihak"),
                DB::raw("CASE WHEN t.sumber = 'marketplace' THEN 'Web Ute' ELSE COALESCE(u.name, REPLACE(t.sumber, 'channel:', '')) END as operator"),
                't.metode_bayar as metode',
                't.total_akhir as nominal',
                DB::raw("'in' as arah_kas"),
                't.status as status',
                DB::raw("COALESCE(t.catatan, 'Pesanan Online') as deskripsi"),
                't.id as target_id',
            ]);

        if ($metode) {
            $qOnline->where('t.metode_bayar', $metode);
        }

        // 3. Transaksi Servis (Pelunasan via POS)
        $qServisTrx = DB::table('transaksi as t')
            ->leftJoin('users as u', 't.kasir_id', '=', 'u.id')
            ->leftJoin('pelanggan as p', 't.pelanggan_id', '=', 'p.id')
            ->leftJoin('tiket_servis as s', 't.tiket_servis_id', '=', 's.id')
            ->where('t.cabang_id', $cabangId)
            ->where('t.sumber', 'servis')
            ->whereBetween('t.created_at', [$startUtc, $endUtc])
            ->select([
                't.id as id',
                DB::raw("'servis' as jenis"),
                't.no_transaksi as no_referensi',
                't.created_at as waktu',
                DB::raw("COALESCE(p.nama, 'Pelanggan Umum') as pihak"),
                DB::raw("COALESCE(u.name, 'Kasir') as operator"),
                't.metode_bayar as metode',
                't.total_akhir as nominal',
                DB::raw("'in' as arah_kas"),
                't.status as status',
                DB::raw("COALESCE(s.jenis_hp, 'Pelunasan Servis') as deskripsi"),
                DB::raw('COALESCE(s.id, t.id) as target_id'),
            ]);

        if ($metode) {
            $qServisTrx->where('t.metode_bayar', $metode);
        }

        $isSqlite = DB::connection()->getDriverName() === 'sqlite';
        $returJualDeskripsi = $isSqlite
            ? "COALESCE(r.alasan, 'Retur Penjualan ' || COALESCE(t.no_transaksi, '-')) as deskripsi"
            : "COALESCE(r.alasan, CONCAT('Retur Penjualan ', COALESCE(t.no_transaksi, '-'))) as deskripsi";
        $returBeliDeskripsi = $isSqlite
            ? "COALESCE(rb.alasan, 'Retur Pembelian ' || COALESCE(po.no_po, '-')) as deskripsi"
            : "COALESCE(rb.alasan, CONCAT('Retur Pembelian ', COALESCE(po.no_po, '-'))) as deskripsi";

        // 3b. Riwayat retur penjualan. `tanggal` adalah tanggal bisnis retur,
        // bukan waktu pembuatan draft, sehingga filter tanggal tetap konsisten.
        $qRetur = DB::table('return_penjualan as r')
            ->leftJoin('users as u', 'r.user_id', '=', 'u.id')
            ->leftJoin('pelanggan as p', 'r.pelanggan_id', '=', 'p.id')
            ->leftJoin('transaksi as t', 'r.transaksi_id', '=', 't.id')
            ->where('r.cabang_id', $cabangId)
            ->whereDate('r.tanggal', '>=', $this->localDate($startUtc))
            ->whereDate('r.tanggal', '<=', $this->localDate($endUtc))
            ->select([
                'r.id as id',
                DB::raw("'retur' as jenis"),
                'r.no_return as no_referensi',
                DB::raw('COALESCE(r.updated_at, r.created_at) as waktu'),
                DB::raw("COALESCE(p.nama, 'Pelanggan Umum') as pihak"),
                DB::raw("COALESCE(u.name, 'Kasir') as operator"),
                DB::raw("COALESCE(r.metode_pengembalian, 'retur') as metode"),
                'r.jumlah as nominal',
                DB::raw("'keluar' as arah_kas"),
                'r.status as status',
                DB::raw($returJualDeskripsi),
                'r.id as target_id',
            ]);

        // 3c. Riwayat retur pembelian ke supplier
        $qReturBeli = DB::table('return_pembelian as rb')
            ->leftJoin('supplier as s', 'rb.supplier_id', '=', 's.id')
            ->leftJoin('purchase_order as po', 'rb.purchase_order_id', '=', 'po.id')
            ->leftJoin('users as u', 'rb.user_id', '=', 'u.id')
            ->where('rb.cabang_id', $cabangId)
            ->whereDate('rb.tanggal', '>=', $this->localDate($startUtc))
            ->whereDate('rb.tanggal', '<=', $this->localDate($endUtc))
            ->select([
                'rb.id as id',
                DB::raw("'retur_pembelian' as jenis"),
                'rb.no_return as no_referensi',
                DB::raw('COALESCE(rb.updated_at, rb.created_at) as waktu'),
                DB::raw("COALESCE(s.nama, 'Supplier') as pihak"),
                DB::raw("COALESCE(u.name, 'Staff Gudang') as operator"),
                DB::raw("COALESCE(rb.metode_pengembalian, 'utang') as metode"),
                'rb.jumlah as nominal',
                DB::raw("'masuk' as arah_kas"),
                'rb.status as status',
                DB::raw($returBeliDeskripsi),
                'rb.id as target_id',
            ]);

        // 3d. Transaksi Pembelian PO
        $qPembelian = DB::table('purchase_order as po')
            ->join('gudang as g', 'po.gudang_tujuan_id', '=', 'g.id')
            ->leftJoin('supplier as s', 'po.supplier_id', '=', 's.id')
            ->where('g.cabang_id', $cabangId)
            ->whereBetween('po.created_at', [$startUtc, $endUtc])
            ->select([
                'po.id as id',
                DB::raw("'pembelian' as jenis"),
                'po.no_po as no_referensi',
                'po.created_at as waktu',
                DB::raw("COALESCE(s.nama, 'Supplier') as pihak"),
                DB::raw("COALESCE(g.nama, 'Gudang') as operator"),
                'po.metode_bayar as metode',
                'po.total as nominal',
                DB::raw("'keluar' as arah_kas"),
                'po.status as status',
                DB::raw("COALESCE(po.catatan, 'Purchase Order Pembelian') as deskripsi"),
                'po.id as target_id',
            ]);

        // 3. Servis Direct (TiketServis lunas tanpa transaksi_id)
        $qServisDirect = null;
        if (Schema::hasTable('tiket_servis')) {
            $qServisDirect = DB::table('tiket_servis as s')
                ->leftJoin('users as u', 's.teknisi_id', '=', 'u.id')
                ->leftJoin('pelanggan as p', 's.pelanggan_id', '=', 'p.id')
                ->where('s.cabang_id', $cabangId)
                ->whereNull('s.transaksi_id')
                ->where('s.status_pembayaran', 'lunas')
                ->where(function ($q) use ($startUtc, $endUtc) {
                    $q->whereBetween('s.tanggal_bayar', [$startUtc, $endUtc])
                        ->orWhereBetween('s.tanggal_selesai', [$startUtc, $endUtc])
                        ->orWhereBetween('s.updated_at', [$startUtc, $endUtc]);
                })
                ->select([
                    's.id as id',
                    DB::raw("'servis' as jenis"),
                    's.no_tiket as no_referensi',
                    DB::raw('COALESCE(s.tanggal_bayar, s.tanggal_selesai, s.updated_at) as waktu'),
                    DB::raw("COALESCE(p.nama, s.nama_pelanggan, 'Pelanggan Umum') as pihak"),
                    DB::raw("COALESCE(u.name, 'Teknisi') as operator"),
                    DB::raw("COALESCE(s.metode_pembayaran, 'tunai') as metode"),
                    DB::raw('COALESCE(s.estimasi_biaya, 0) as nominal'),
                    DB::raw("'in' as arah_kas"),
                    's.status_pembayaran as status',
                    DB::raw("COALESCE(s.jenis_hp, 'Pelunasan Servis') as deskripsi"),
                    's.id as target_id',
                ]);

            if ($metode) {
                $qServisDirect->where('s.metode_pembayaran', $metode);
            }
        }

        // 4. Mutasi Kas Laci
        $qMutasi = null;
        if (Schema::hasTable('kas_mutasi_laci')) {
            $qMutasi = DB::table('kas_mutasi_laci as m')
                ->leftJoin('users as u', 'm.user_id', '=', 'u.id')
                ->where('m.cabang_id', $cabangId)
                ->whereBetween('m.created_at', [$startUtc, $endUtc])
                ->select([
                    'm.id as id',
                    DB::raw("CASE WHEN m.jenis = 'masuk' THEN 'mutasi_masuk' ELSE 'mutasi_keluar' END as jenis"),
                    DB::raw("COALESCE(m.no_jurnal, 'KAS-MUTASI') as no_referensi"),
                    'm.created_at as waktu',
                    DB::raw("COALESCE(m.akun_lawan_kode, 'Kas Laci') as pihak"),
                    DB::raw("COALESCE(u.name, 'Kasir') as operator"),
                    DB::raw("'Kas Laci' as metode"),
                    'm.nominal as nominal',
                    'm.jenis as arah_kas',
                    DB::raw("CASE WHEN m.jenis = 'masuk' THEN 'Kas Masuk' ELSE 'Kas Keluar' END as status"),
                    DB::raw("COALESCE(m.keterangan, 'Mutasi Kas Laci') as deskripsi"),
                    'm.id as target_id',
                ]);
        }

        // Susun queries berdasarkan filterStatus jenis
        $queries = [];
        if (! $status || $status === 'semua') {
            $queries = [$qPos, $qOnline, $qServisTrx, $qRetur, $qReturBeli, $qPembelian];
            if ($qServisDirect) {
                $queries[] = $qServisDirect;
            }
            if ($qMutasi && ! $metode) {
                $queries[] = $qMutasi;
            }
        } elseif ($status === 'pos') {
            $queries = [$qPos];
        } elseif ($status === 'online') {
            $queries = [$qOnline];
        } elseif ($status === 'servis') {
            $queries = [$qServisTrx];
            if ($qServisDirect) {
                $queries[] = $qServisDirect;
            }
        } elseif ($status === 'retur') {
            $queries = [$qRetur, $qReturBeli];
        } elseif ($status === 'retur_penjualan') {
            $queries = [$qRetur];
        } elseif ($status === 'retur_pembelian') {
            $queries = [$qReturBeli];
        } elseif ($status === 'pembelian') {
            $queries = [$qPembelian];
        } elseif ($status === 'void') {
            $qPos->where('t.status', 'void');
            $qOnline->where('t.status', 'void');
            $qServisTrx->where('t.status', 'void');
            $queries = [$qPos, $qOnline, $qServisTrx];
        } elseif ($status === 'mutasi_masuk' && $qMutasi) {
            $qMutasi->where('m.jenis', 'masuk');
            $queries = [$qMutasi];
        } elseif ($status === 'mutasi_keluar' && $qMutasi) {
            $qMutasi->where('m.jenis', 'keluar');
            $queries = [$qMutasi];
        }

        if (empty($queries)) {
            return null;
        }

        $first = array_shift($queries);
        foreach ($queries as $sub) {
            $first->unionAll($sub);
        }

        $base = DB::query()->fromSub($first, 'u');

        if ($search) {
            $base->where(function ($q) use ($search) {
                $q->where('no_referensi', 'like', "%{$search}%")
                    ->orWhere('pihak', 'like', "%{$search}%")
                    ->orWhere('operator', 'like', "%{$search}%")
                    ->orWhere('deskripsi', 'like', "%{$search}%");
            });
        }

        return $base->orderBy('waktu', 'desc')->paginate(15);
    }

    protected function getReturData(int $cabangId)
    {
        [$startUtc, $endUtc] = $this->getDateBoundaries();
        $status = $this->filterStatus;
        $jenisRetur = $this->filterJenisRetur;
        $search = trim($this->search);

        $qReturJual = DB::table('return_penjualan as r')
            ->leftJoin('pelanggan as p', 'r.pelanggan_id', '=', 'p.id')
            ->leftJoin('transaksi as t', 'r.transaksi_id', '=', 't.id')
            ->leftJoin('users as u', 'r.user_id', '=', 'u.id')
            ->where('r.cabang_id', $cabangId)
            ->whereDate('r.tanggal', '>=', $this->localDate($startUtc))
            ->whereDate('r.tanggal', '<=', $this->localDate($endUtc))
            ->select([
                'r.id as id',
                DB::raw("'penjualan' as jenis_retur"),
                'r.no_return as no_return',
                'r.tanggal as tanggal',
                DB::raw("COALESCE(p.nama, 'Pelanggan Umum') as pihak"),
                DB::raw("COALESCE(t.no_transaksi, '-') as no_referensi"),
                DB::raw("COALESCE(r.metode_pengembalian, 'retur') as metode"),
                DB::raw("COALESCE(r.tipe_penyelesaian, 'kembali_dana') as tipe_penyelesaian"),
                DB::raw("COALESCE(u.name, 'Kasir') as operator"),
                'r.jumlah as nominal',
                'r.status as status',
                DB::raw("COALESCE(r.alasan, '-') as deskripsi"),
                'r.id as target_id',
                'r.transaksi_id as ref_id',
            ]);

        $qReturBeli = DB::table('return_pembelian as rb')
            ->leftJoin('supplier as s', 'rb.supplier_id', '=', 's.id')
            ->leftJoin('purchase_order as po', 'rb.purchase_order_id', '=', 'po.id')
            ->leftJoin('users as u', 'rb.user_id', '=', 'u.id')
            ->where('rb.cabang_id', $cabangId)
            ->whereDate('rb.tanggal', '>=', $this->localDate($startUtc))
            ->whereDate('rb.tanggal', '<=', $this->localDate($endUtc))
            ->select([
                'rb.id as id',
                DB::raw("'pembelian' as jenis_retur"),
                'rb.no_return as no_return',
                'rb.tanggal as tanggal',
                DB::raw("COALESCE(s.nama, 'Supplier') as pihak"),
                DB::raw("COALESCE(po.no_po, 'Pool Karantina') as no_referensi"),
                DB::raw("COALESCE(rb.metode_pengembalian, 'utang') as metode"),
                DB::raw("COALESCE(rb.metode_pengembalian, 'utang') as tipe_penyelesaian"),
                DB::raw("COALESCE(u.name, 'Staff Gudang') as operator"),
                'rb.jumlah as nominal',
                'rb.status as status',
                DB::raw("COALESCE(rb.alasan, '-') as deskripsi"),
                'rb.id as target_id',
                'rb.purchase_order_id as ref_id',
            ]);

        $queries = [];
        if (! $jenisRetur || $jenisRetur === 'semua') {
            $queries = [$qReturJual, $qReturBeli];
        } elseif ($jenisRetur === 'penjualan') {
            $queries = [$qReturJual];
        } elseif ($jenisRetur === 'pembelian') {
            $queries = [$qReturBeli];
        }

        if (empty($queries)) {
            return null;
        }

        $first = array_shift($queries);
        foreach ($queries as $sub) {
            $first->unionAll($sub);
        }

        $base = DB::query()->fromSub($first, 'ret');

        if ($status) {
            $base->where('status', $status);
        }

        if ($search) {
            $base->where(function ($q) use ($search) {
                $q->where('no_return', 'like', "%{$search}%")
                    ->orWhere('pihak', 'like', "%{$search}%")
                    ->orWhere('no_referensi', 'like', "%{$search}%")
                    ->orWhere('operator', 'like', "%{$search}%")
                    ->orWhere('deskripsi', 'like', "%{$search}%");
            });
        }

        return $base->orderBy('tanggal', 'desc')->orderBy('id', 'desc')->paginate(15);
    }

    protected function getPembelianData(int $cabangId)
    {
        [$startUtc, $endUtc] = $this->getDateBoundaries();

        $query = PurchaseOrder::with(['supplier', 'gudangTujuan', 'items.produk', 'returnPembelian'])
            ->whereHas('gudangTujuan', fn ($q) => $q->where('cabang_id', $cabangId))
            ->whereBetween('created_at', [$startUtc, $endUtc])
            ->when($this->filterMetode, fn ($q) => $q->where('metode_bayar', $this->filterMetode))
            ->when($this->filterStatus, function ($q) {
                if ($this->filterStatus === 'bisa_retur') {
                    $q->where('status', 'diterima');
                } else {
                    $q->where('status', $this->filterStatus);
                }
            })
            ->when($this->search, function ($q) {
                $q->where(function ($sub) {
                    $sub->where('no_po', 'like', "%{$this->search}%")
                        ->orWhereHas('supplier', fn ($s) => $s->where('nama', 'like', "%{$this->search}%"))
                        ->orWhereHas('gudangTujuan', fn ($g) => $g->where('nama', 'like', "%{$this->search}%"));
                });
            })
            ->latest('id');

        return $query->paginate(15);
    }

    protected function localDate(Carbon $utc): string
    {
        return $utc->copy()->setTimezone(config('app.timezone', 'Asia/Jakarta'))->toDateString();
    }

    protected function getPosData(int $cabangId)
    {
        [$startUtc, $endUtc] = $this->getDateBoundaries();

        $query = Transaksi::with(['kasir', 'pelanggan', 'returnPenjualan', 'piutang'])
            ->where('cabang_id', $cabangId)
            ->where(function ($q) {
                $q->whereNull('sumber')->orWhere('sumber', 'pos');
            })
            ->whereBetween('created_at', [$startUtc, $endUtc])
            ->when($this->filterMetode, fn ($q) => $q->where('metode_bayar', $this->filterMetode))
            ->when($this->filterStatus, function ($q) {
                if ($this->filterStatus === 'retur') {
                    $q->has('returnPenjualan');
                } else {
                    $q->where('status', $this->filterStatus);
                }
            })
            ->when($this->search, function ($q) {
                $q->where(function ($sub) {
                    $sub->where('no_transaksi', 'like', "%{$this->search}%")
                        ->orWhereHas('pelanggan', fn ($p) => $p->where('nama', 'like', "%{$this->search}%"))
                        ->orWhereHas('kasir', fn ($k) => $k->where('name', 'like', "%{$this->search}%"));
                });
            })
            ->latest('id');

        return $query->paginate(15);
    }

    protected function getOnlineData(int $cabangId)
    {
        [$startUtc, $endUtc] = $this->getDateBoundaries();

        $query = Transaksi::with(['kasir', 'pelanggan', 'pengiriman', 'channelOrder.channel'])
            ->where('cabang_id', $cabangId)
            ->where(function ($q) {
                $q->where('sumber', 'marketplace')
                    ->orWhere('sumber', 'like', 'channel:%');
            })
            ->whereBetween('created_at', [$startUtc, $endUtc])
            ->when($this->filterPlatform, function ($q) {
                if ($this->filterPlatform === 'marketplace') {
                    $q->where('sumber', 'marketplace');
                } else {
                    $platform = $this->filterPlatform;
                    $q->where(function ($sub) use ($platform) {
                        $sub->where('sumber', 'channel:'.$platform)
                            ->orWhereHas('channelOrder.channel', fn ($ch) => $ch->where('platform', $platform));
                    });
                }
            })
            ->when($this->filterMetodePengiriman, function ($q) {
                if ($this->filterMetodePengiriman === 'pickup') {
                    $q->where('catatan', 'like', '%ambil_ke_toko%');
                } elseif ($this->filterMetodePengiriman === 'kurir') {
                    $q->where(function ($sub) {
                        $sub->whereNull('catatan')->orWhere('catatan', 'not like', '%ambil_ke_toko%');
                    });
                }
            })
            ->when($this->filterMetode, fn ($q) => $q->where('metode_bayar', $this->filterMetode))
            ->when($this->filterStatus, fn ($q) => $q->where('status', $this->filterStatus))
            ->when($this->search, function ($q) {
                $q->where(function ($sub) {
                    $sub->where('no_transaksi', 'like', "%{$this->search}%")
                        ->orWhere('sumber', 'like', "%{$this->search}%")
                        ->orWhereHas('pelanggan', fn ($p) => $p->where('nama', 'like', "%{$this->search}%"))
                        ->orWhereHas('pengiriman', fn ($pr) => $pr->where('tracking_id', 'like', "%{$this->search}%"));
                });
            })
            ->latest('id');

        return $query->paginate(15);
    }

    protected function getServisData(int $cabangId)
    {
        if (! Schema::hasTable('tiket_servis')) {
            return null;
        }

        [$startUtc, $endUtc] = $this->getDateBoundaries();

        $query = TiketServis::with(['pelanggan', 'teknisi', 'transaksi.kasir', 'items.produk', 'estimasiItems.produk', 'spareparts.produk'])
            ->where('cabang_id', $cabangId);

        // Filter status servis
        if ($this->filterStatus === '' || empty($this->filterStatus)) {
            // Default: Rekap Transaksi Servis Selesai & Lunas
            $query->where(function ($q) {
                $q->whereIn('status', ['selesai', 'diambil'])
                    ->orWhere('status_pembayaran', 'lunas');
            });
        } elseif ($this->filterStatus === 'selesai') {
            $query->where('status', 'selesai');
        } elseif ($this->filterStatus === 'diambil') {
            $query->where('status', 'diambil');
        } elseif ($this->filterStatus === 'lunas') {
            $query->where('status_pembayaran', 'lunas');
        } elseif ($this->filterStatus === 'belum_lunas') {
            $query->whereIn('status', ['selesai', 'diambil'])->where('status_pembayaran', '!=', 'lunas');
        }
        // Jika filterStatus === 'semua', tidak memfilter status pengerjaan tiket

        $query->where(function ($q) use ($startUtc, $endUtc) {
            $q->whereBetween('tanggal_selesai', [$startUtc, $endUtc])
                ->orWhereBetween('tanggal_bayar', [$startUtc, $endUtc])
                ->orWhereBetween('created_at', [$startUtc, $endUtc]);
        });

        if ($this->filterMetode) {
            $query->where(function ($q) {
                $q->where('metode_pembayaran', $this->filterMetode)
                    ->orWhereHas('transaksi', fn ($t) => $t->where('metode_bayar', $this->filterMetode));
            });
        }

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('no_tiket', 'like', "%{$this->search}%")
                    ->orWhere('jenis_hp', 'like', "%{$this->search}%")
                    ->orWhere('seri_hp', 'like', "%{$this->search}%")
                    ->orWhereHas('pelanggan', fn ($p) => $p->where('nama', 'like', "%{$this->search}%"))
                    ->orWhereHas('teknisi', fn ($t) => $t->where('name', 'like', "%{$this->search}%"))
                    ->orWhereHas('transaksi', fn ($tr) => $tr->where('no_transaksi', 'like', "%{$this->search}%"));
            });
        }

        return $query->orderByRaw('COALESCE(tanggal_bayar, tanggal_selesai, created_at) DESC')->paginate(15);
    }

    protected function getMutasiData(int $cabangId)
    {
        if (! Schema::hasTable('kas_mutasi_laci')) {
            return null;
        }

        [$startUtc, $endUtc] = $this->getDateBoundaries();

        $query = DB::table('kas_mutasi_laci')
            ->join('users', 'kas_mutasi_laci.user_id', '=', 'users.id')
            ->leftJoin('akun_coa', 'kas_mutasi_laci.akun_lawan_kode', '=', 'akun_coa.kode')
            ->select(
                'kas_mutasi_laci.*',
                'users.name as user_name',
                'akun_coa.nama as akun_nama'
            )
            ->where('kas_mutasi_laci.cabang_id', $cabangId)
            ->whereBetween('kas_mutasi_laci.created_at', [$startUtc, $endUtc])
            ->when($this->filterStatus, fn ($q) => $q->where('kas_mutasi_laci.jenis', $this->filterStatus))
            ->when($this->search, function ($q) {
                $q->where(function ($sub) {
                    $sub->where('kas_mutasi_laci.keterangan', 'like', "%{$this->search}%")
                        ->orWhere('kas_mutasi_laci.no_jurnal', 'like', "%{$this->search}%")
                        ->orWhere('kas_mutasi_laci.akun_lawan_kode', 'like', "%{$this->search}%")
                        ->orWhere('users.name', 'like', "%{$this->search}%");
                });
            })
            ->latest('kas_mutasi_laci.id');

        return $query->paginate(15);
    }

    public function sinkronkanStatusOnline(int $id): void
    {
        $cabangId = $this->getActiveCabangId();
        $transaksi = Transaksi::with(['channelOrder.channel', 'pelanggan', 'items'])
            ->when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId))
            ->find($id);

        if (! $transaksi) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Pesanan online tidak ditemukan']);

            return;
        }

        try {
            if ($transaksi->sumber === 'marketplace') {
                $duitku = app(DuitkuService::class);
                $res = $duitku->transactionStatus($transaksi->no_transaksi);
                $statusDuitku = $res['status'] ?? 'unknown';

                if ($statusDuitku === 'sukses') {
                    if (! in_array($transaksi->status, ['lunas', 'diproses', 'dikirim', 'siap_diambil', 'selesai'], true)) {
                        $processor = app(DuitkuPaymentProcessor::class);
                        $processor->prosesLunas($transaksi->no_transaksi, (int) round((float) $transaksi->total_akhir), $res['reference'] ?? null);
                        $this->dispatch('alert', ['type' => 'success', 'message' => "Pesanan {$transaksi->no_transaksi} berhasil disinkronkan: LUNAS"]);
                    } else {
                        $this->dispatch('alert', ['type' => 'info', 'message' => "Pesanan {$transaksi->no_transaksi} status Duitku: Sukses (Status ERP: {$transaksi->status})"]);
                    }
                } elseif ($statusDuitku === 'batal') {
                    if (! in_array($transaksi->status, ['batal', 'dibatalkan', 'kadaluarsa', 'gagal', 'selesai', 'lunas'], true)) {
                        $processor = app(DuitkuPaymentProcessor::class);
                        $processor->prosesGagal($transaksi->no_transaksi, $res['status_code'] ?? '02');
                        $this->dispatch('alert', ['type' => 'warning', 'message' => "Pesanan {$transaksi->no_transaksi} disinkronkan: BATAL di Duitku"]);
                    } else {
                        $this->dispatch('alert', ['type' => 'info', 'message' => "Pesanan {$transaksi->no_transaksi} status Duitku: BATAL"]);
                    }
                } elseif ($statusDuitku === 'pending') {
                    $this->dispatch('alert', ['type' => 'info', 'message' => "Pesanan {$transaksi->no_transaksi} masih menunggu pembayaran di Duitku"]);
                } else {
                    $this->dispatch('alert', ['type' => 'warning', 'message' => "Respon Duitku untuk {$transaksi->no_transaksi}: {$statusDuitku}"]);
                }
            } elseif ($transaksi->channelOrder) {
                $channel = $transaksi->channelOrder->channel;
                if ($channel) {
                    $channelSync = app(ChannelSyncService::class);
                    $adapter = $channelSync->adapterFor($channel->platform);
                    if ($adapter) {
                        $statusOnline = $adapter->getOrderStatus($channel, $transaksi->channelOrder->channel_order_id);
                        if (! empty($statusOnline)) {
                            $mappedStatus = match (strtolower((string) $statusOnline)) {
                                'unpaid', 'pending' => 'menunggu_pembayaran',
                                'ready_to_ship', 'processed', 'processing' => 'diproses',
                                'shipped' => 'dikirim',
                                'completed', 'delivered' => 'selesai',
                                'cancelled', 'canceled' => 'batal',
                                default => $transaksi->status,
                            };
                            if ($mappedStatus !== $transaksi->status && ! in_array($transaksi->status, ['selesai', 'void'], true)) {
                                $transaksi->update(['status' => $mappedStatus]);
                                $transaksi->channelOrder->update(['status_order' => $mappedStatus]);
                                $this->dispatch('alert', ['type' => 'success', 'message' => "Status pesanan channel {$channel->nama} disinkronkan: {$mappedStatus}"]);
                            } else {
                                $this->dispatch('alert', ['type' => 'info', 'message' => "Status pesanan channel {$channel->nama}: {$statusOnline} (mutakhir)"]);
                            }
                        } else {
                            $this->dispatch('alert', ['type' => 'info', 'message' => 'Status channel terkini tidak berubah']);
                        }
                    } else {
                        $this->dispatch('alert', ['type' => 'info', 'message' => "Adapter channel {$channel->platform} tidak aktif"]);
                    }
                }
            } else {
                $this->dispatch('alert', ['type' => 'info', 'message' => "Transaksi {$transaksi->no_transaksi} tidak terhubung gateway online"]);
            }

            if ($this->selectedDetail && ($this->selectedDetail['id'] ?? null) === $id) {
                $fresh = Transaksi::find($id);
                if ($fresh) {
                    $this->selectedDetail['status'] = $fresh->status;
                }
            }
        } catch (\Throwable $e) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Gagal sinkronisasi: '.$e->getMessage()]);
        }
    }

    public function sinkronkanSemuaOnline(): void
    {
        $cabangId = $this->getActiveCabangId();
        [$startUtc, $endUtc] = $this->getDateBoundaries();

        $pendingOrders = Transaksi::where('cabang_id', $cabangId)
            ->where(function ($q) {
                $q->where('sumber', 'marketplace')
                    ->orWhere('sumber', 'like', 'channel:%');
            })
            ->whereBetween('created_at', [$startUtc, $endUtc])
            ->whereIn('status', ['menunggu_pembayaran', 'diproses'])
            ->limit(20)
            ->get();

        if ($pendingOrders->isEmpty()) {
            $this->dispatch('alert', ['type' => 'info', 'message' => 'Semua pesanan online pada periode ini sudah termutakhirkan atau berstatus final.']);

            return;
        }

        $synced = 0;
        foreach ($pendingOrders as $order) {
            $this->sinkronkanStatusOnline($order->id);
            $synced++;
        }

        $this->dispatch('alert', ['type' => 'success', 'message' => "{$synced} pesanan online telah diproses sinkronisasi status."]);
    }

    public function serahkanPesananPickup(int $id): void
    {
        $cabangId = $this->getActiveCabangId();
        $transaksi = Transaksi::with(['items', 'pelanggan'])
            ->when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId))
            ->find($id);

        if (! $transaksi) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Pesanan tidak ditemukan']);

            return;
        }

        try {
            $onlineService = app(PembayaranPesananOnlineService::class);
            $onlineService->serahkanDiToko($transaksi);

            if ($this->selectedDetail && ($this->selectedDetail['id'] ?? null) === $id) {
                $this->selectedDetail['status'] = 'selesai';
            }

            $this->dispatch('alert', [
                'type' => 'success',
                'message' => "Pesanan {$transaksi->no_transaksi} berhasil diserahkan ke konsumen di toko.",
            ]);
        } catch (\Throwable $e) {
            $this->dispatch('alert', ['type' => 'error', 'message' => $e->getMessage()]);
        }
    }
}
