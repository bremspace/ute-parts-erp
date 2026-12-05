<?php

namespace App\Modules\Pos\Livewire;

use App\Modules\Crm\Services\KonfigurasiService;
use App\Modules\Pos\Models\ReturnPenjualan;
use App\Modules\Pos\Models\ReturnPenjualanItem;
use App\Modules\Pos\Models\Transaksi;
use App\Modules\Pos\Services\ReturnPenjualanService;
use App\Modules\Rbac\Traits\PunyaRiwayatAktivitas;
use App\Modules\Wms\Models\Gudang;
use App\Modules\Wms\Models\KategoriProduk;
use App\Modules\Wms\Models\Produk;
use App\Modules\Wms\Models\Rak;
use App\Modules\Wms\Models\StokItem;
use Carbon\Carbon;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class ReturPenjualanIndex extends Component
{
    use PunyaRiwayatAktivitas;
    use WithFileUploads;
    use WithPagination;

    // Filter
    public string $filterStatus = 'all'; // all, draft, disetujui, selesai, ditolak

    public string $filterTipe = 'all'; // all, refund, tukar_produk, campur

    public string $search = '';

    public string $filterTanggalDari = '';

    public string $filterTanggalSampai = '';

    // Modal Form Pengajuan Retur
    public bool $showCreateModal = false;

    public string $kwitansiInput = '';

    public ?Transaksi $selectedTransaksi = null;

    public array $transaksiItemData = [];

    public array $itemInputs = [];

    // Deteksi Cerdas Garansi
    public bool $isGaransiExpired = false;

    public string $garansiKeterangan = '';

    public ?string $garansiBerakhirTanggal = null;

    public int $durasiGaransiHari = 3;

    // Upload Foto dari Kamera per Item
    public array $uploadFotoPerItem = [];

    // Global Fallback Form Properties
    public string $tipePenyelesaian = 'refund'; // refund | tukar_produk

    public string $metodePengembalian = 'kas'; // kas | piutang

    public string $alasan = '';

    public string $catatanQc = '';

    // State Tukar Produk
    public string $tukarSearch = '';

    public string $tukarBarcode = '';

    public array $tukarItems = [];

    public ?int $activeTukarItemId = null; // Item yang sedang dipilih produk penggantinya

    // Alur Pembayaran Selisih Tukar Barang
    public string $metodeBayarSelisih = 'tunai'; // tunai | transfer | qris

    public int|float|string|null $jumlahBayarSelisih = 0;

    // Gudang & Rak tujuan untuk produk yang dikembalikan (retur)
    public ?int $gudangReturId = null;

    public ?int $rakReturId = null;

    // Gudang asal transaksi (untuk shortcut kembali ke stok)
    public ?int $asalGudangId = null;

    // Modal Struk Khusus Retur
    public bool $showReceiptModal = false;

    public array $receiptData = [];

    // Modal Detail
    public ?int $detailReturId = null;

    protected $queryString = [
        'search' => ['except' => ''],
        'filterStatus' => ['except' => 'all'],
        'filterTipe' => ['except' => 'all'],
    ];

    public function mount(): void
    {
        $input = null;
        if (request()->filled('no_faktur') || request()->has('no_faktur')) {
            $input = trim((string) (request()->query('no_faktur') ?? request('no_faktur')));
        } elseif (request()->filled('transaksi_id') || request()->has('transaksi_id')) {
            $trxId = (int) (request()->query('transaksi_id') ?? request('transaksi_id'));
            if ($trxId > 0) {
                $cabangId = session('cabang_id');
                $trx = Transaksi::when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId))->find($trxId);
                $input = $trx?->no_transaksi ?? (string) $trxId;
            }
        }

        if ($input !== null && $input !== '') {
            $this->bukaModalTambah();
            $this->kwitansiInput = $input;
            $this->cariKwitansi();
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterStatus(): void
    {
        $this->resetPage();
    }

    public function updatingFilterTipe(): void
    {
        $this->resetPage();
    }

    public function updatedTipePenyelesaian(string $val): void
    {
        foreach ($this->itemInputs as $k => $item) {
            $this->itemInputs[$k]['tipe_penyelesaian'] = $val;
            if ($val === 'tukar_produk' && (float) ($this->itemInputs[$k]['jumlah'] ?? 0) > 0) {
                $this->persiapkanTukarProduk($k);
            }
        }
    }

    /**
     * Pecah satu baris retur (qty>1) menjadi beberapa unit terpisah
     * agar tiap unit bisa punya kondisi/gudang/tukar berbeda.
     */
    public function pecahUnit(int $itemId): void
    {
        $itemInfo = $this->transaksiItemData[$itemId] ?? null;
        if (! $itemInfo) {
            return;
        }

        $qty = (int) ($this->itemInputs[$itemId]['jumlah'] ?? 0);
        if ($qty < 2) {
            $qty = (int) ($itemInfo['sisa_bisa_diretur'] ?? 0);
        }
        if ($qty < 2) {
            $this->dispatch('alert', ['type' => 'warning', 'message' => 'Minimal 2 unit untuk dipecah.']);

            return;
        }
        $qty = min($qty, (int) ($itemInfo['sisa_bisa_diretur'] ?? $qty));
        if ($qty < 2) {
            $this->dispatch('alert', ['type' => 'warning', 'message' => 'Minimal 2 unit untuk dipecah.']);

            return;
        }

        $baseKondisi = $this->itemInputs[$itemId]['kondisi_barang'] ?? 'rusak';
        $baseTipe = $this->itemInputs[$itemId]['tipe_penyelesaian'] ?? $this->tipePenyelesaian;
        $baseMetode = $this->itemInputs[$itemId]['metode_pengembalian'] ?? $this->metodePengembalian;
        $baseAlasan = $this->itemInputs[$itemId]['alasan'] ?? '';
        $baseGudang = $this->itemInputs[$itemId]['gudang_retur_id'] ?? null;
        $baseRak = $this->itemInputs[$itemId]['rak_retur_id'] ?? null;
        $realItemId = (int) ($this->itemInputs[$itemId]['transaksi_item_id'] ?? $itemId);

        unset($this->transaksiItemData[$itemId]);
        unset($this->itemInputs[$itemId]);

        for ($u = 1; $u <= $qty; $u++) {
            $vid = -($itemId * 1000 + $u);
            $this->transaksiItemData[$vid] = array_merge($itemInfo, [
                'item_id' => $vid,
                'qty_beli' => 1,
                'sisa_bisa_diretur' => 1,
                'sudah_diretur' => 0,
            ]);
            $this->itemInputs[$vid] = [
                'transaksi_item_id' => $realItemId,
                'jumlah' => 1,
                'kondisi_barang' => $baseKondisi,
                'alasan' => $baseAlasan,
                'tipe_penyelesaian' => $baseTipe,
                'metode_pengembalian' => $baseMetode,
                'sn_raw' => '',
                'foto_bukti' => [],
                'tukar_items' => [],
                'tukar_search' => '',
                'gudang_retur_id' => $baseGudang,
                'rak_retur_id' => $baseRak,
            ];
        }

        $this->dispatch('alert', ['type' => 'success', 'message' => "Dipecah menjadi {$qty} unit terpisah."]);
    }

    /**
     * Gudang penampung stok/return (karantina) untuk barang cacat.
     */
    public function penampungGudangId(int $cabangId): ?int
    {
        $id = Gudang::where('cabang_id', $cabangId)
            ->where(function ($q) {
                $q->where('nama', 'like', '%RETURN%')
                    ->orWhere('nama', 'like', '%PENAMPUNG%')
                    ->orWhere('kode', 'like', '%R%');
            })
            ->where('is_active', true)
            ->value('id');

        if (! $id) {
            $id = Gudang::where('cabang_id', $cabangId)->where('is_active', true)->value('id');
        }

        return $id ? (int) $id : null;
    }

    /**
     * Deteksi rak asal (rak dengan stok terbanyak) untuk produk di gudang tertentu.
     */
    public function detectAsalRak(?int $produkId, ?int $gudangId): ?int
    {
        if (! $produkId || ! $gudangId) {
            return null;
        }

        return StokItem::where('produk_id', $produkId)
            ->where('gudang_id', $gudangId)
            ->whereNotNull('rak_id')
            ->orderByDesc('jumlah')
            ->value('rak_id');
    }

    public function bukaModalTambah(): void
    {
        $this->resetForm();
        $this->showCreateModal = true;
    }

    public function tutupModalTambah(): void
    {
        $this->resetForm();
    }

    public function resetForm(): void
    {
        $this->kwitansiInput = '';
        $this->selectedTransaksi = null;
        $this->transaksiItemData = [];
        $this->itemInputs = [];
        $this->isGaransiExpired = false;
        $this->garansiKeterangan = '';
        $this->garansiBerakhirTanggal = null;
        $this->durasiGaransiHari = 3;
        $this->uploadFotoPerItem = [];
        $this->tipePenyelesaian = 'refund';
        $this->metodePengembalian = 'kas';
        $this->alasan = '';
        $this->catatanQc = '';
        $this->tukarSearch = '';
        $this->tukarBarcode = '';
        $this->tukarItems = [];
        $this->activeTukarItemId = null;
        $this->metodeBayarSelisih = 'tunai';
        $this->jumlahBayarSelisih = 0;
        $this->asalGudangId = null;
        $this->showCreateModal = false;
    }

    /**
     * Langkah 1 Wajib: Cari dan Verifikasi No Kwitansi / Faktur / Pesanan
     */
    public function cariKwitansi(): void
    {
        $term = trim($this->kwitansiInput);
        if (empty($term)) {
            $this->dispatch('alert', ['type' => 'warning', 'message' => 'Masukkan Nomor Kwitansi / No. Faktur Transaksi terlebih dahulu.']);

            return;
        }

        $cabangId = session('cabang_id');

        $transaksi = Transaksi::with(['items.produk', 'pelanggan', 'kasir'])
            ->when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId))
            ->where(function ($q) use ($term) {
                $q->where('no_transaksi', $term)
                    ->orWhere('id', is_numeric($term) ? (int) $term : 0);
            })
            ->first();

        if (! $transaksi) {
            $this->selectedTransaksi = null;
            $this->transaksiItemData = [];
            $this->itemInputs = [];
            $this->dispatch('alert', ['type' => 'error', 'message' => "Faktur/Kwitansi [{$term}] tidak ditemukan di cabang aktif."]);

            return;
        }

        if ($transaksi->status !== 'selesai') {
            $this->selectedTransaksi = null;
            $this->dispatch('alert', ['type' => 'warning', 'message' => "Transaksi {$transaksi->no_transaksi} berstatus [{$transaksi->status}]. Hanya transaksi berstatus 'selesai' yang dapat diproses retur."]);

            return;
        }

        // [ANTI-FRAUD] Deteksi Cerdas Masa Garansi
        $tglTransaksi = $transaksi->created_at ?: now();
        $durasiGaransi = (int) ($transaksi->durasi_garansi_hari ?? 3);
        if ($durasiGaransi <= 0) {
            $durasiGaransi = 3;
        }
        $garansiBerakhir = $transaksi->garansi_berakhir_pada
            ? Carbon::parse($transaksi->garansi_berakhir_pada)->endOfDay()
            : $tglTransaksi->copy()->addDays($durasiGaransi)->endOfDay();

        $this->isGaransiExpired = now()->greaterThan($garansiBerakhir);
        $this->garansiBerakhirTanggal = $garansiBerakhir->format('d/m/Y');
        $this->durasiGaransiHari = $durasiGaransi;

        if ($this->isGaransiExpired) {
            $selisihHari = max(1, (int) now()->diffInDays($garansiBerakhir));
            $this->garansiKeterangan = "Masa garansi telah habis sejak {$this->garansiBerakhirTanggal} ({$selisihHari} hari lalu). Garansi resmi berlaku {$durasiGaransi} hari sejak transaksi tanggal {$tglTransaksi->format('d/m/Y')}. Retur produk otomatis ditolak.";
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => "RETUR DITOLAK: {$this->garansiKeterangan}",
            ]);
        } else {
            $sisaHari = max(0, (int) now()->diffInDays($garansiBerakhir, false));
            $this->garansiKeterangan = "Garansi Aktif hingga {$this->garansiBerakhirTanggal} (Sisa {$sisaHari} hari).";
        }

        // Pastikan transaksi memiliki gudang_id valid untuk referensi stok tukar dan karantina
        if (! $transaksi->gudang_id || ! Gudang::where('id', $transaksi->gudang_id)->exists()) {
            $cabangRef = (int) ($transaksi->cabang_id ?: ($cabangId ?: 1));
            $resolvedGudangId = Gudang::where('cabang_id', $cabangRef)->where('is_active', true)->value('id')
                ?? Gudang::where('cabang_id', $cabangRef)->value('id')
                ?? (int) session('gudang_id')
                ?? Gudang::where('is_active', true)->value('id')
                ?? Gudang::value('id');

            if ($resolvedGudangId) {
                $transaksi->update(['gudang_id' => $resolvedGudangId]);
                $transaksi->gudang_id = $resolvedGudangId;
            }
        }

        $this->asalGudangId = $transaksi->gudang_id ? (int) $transaksi->gudang_id : null;

        $this->selectedTransaksi = $transaksi;
        $this->showCreateModal = true;
        $this->transaksiItemData = [];
        $this->itemInputs = [];

        foreach ($transaksi->items as $item) {
            $sudahDiretur = (float) ReturnPenjualanItem::whereHas('returnPenjualan', function ($q) {
                $q->whereIn('status', ['draft', 'disetujui', 'selesai']);
            })
                ->where('produk_id', $item->produk_id)
                ->where('sku_variant_id', $item->sku_variant_id)
                ->whereHas('returnPenjualan', fn ($q) => $q->where('transaksi_id', $transaksi->id))
                ->sum('jumlah');

            $sisaBisaDiretur = max(0, (float) $item->jumlah - $sudahDiretur);

            $this->transaksiItemData[$item->id] = [
                'item_id' => $item->id,
                'produk_id' => $item->produk_id,
                'produk_nama' => $item->produk?->nama ?? 'Produk ID #'.$item->produk_id,
                // Kolom `kode` tidak ada di tabel produk (legacy); baca magic selalu null, jadi nilai runtime konstan '-'.
                'kode' => '-',
                'kategori_id' => $item->produk?->kategori_id,
                'kategori' => $item->produk?->kategori,
                'brand_kompatibel' => $item->produk?->brand_kompatibel,
                'model_kompatibel' => $item->produk?->model_kompatibel,
                // Kolom `has_sn` tidak ada di tabel produk (legacy, flag SN asli = `sn`); baca magic selalu null, jadi nilai runtime konstan false.
                'has_sn' => false,
                'qty_beli' => (float) $item->jumlah * (float) ($item->konversi ?? 1),
                'satuan_beli' => $item->satuan ?? 'pcs',
                'konversi' => (float) ($item->konversi ?? 1),
                'sudah_diretur' => $sudahDiretur,
                'sisa_bisa_diretur' => max(0, (float) $item->jumlah * (float) ($item->konversi ?? 1) - $sudahDiretur),
                'harga_final' => (float) ($item->harga_final ?? $item->harga_satuan ?? 0) / max(1, (float) ($item->konversi ?? 1)),
            ];

            $this->itemInputs[$item->id] = [
                'transaksi_item_id' => $item->id,
                'jumlah' => 0,
                'kondisi_barang' => 'rusak', // rusak | bagus
                'alasan' => '',
                'tipe_penyelesaian' => $this->tipePenyelesaian, // refund | tukar_produk
                'metode_pengembalian' => $this->metodePengembalian,  // kas | piutang
                'sn_raw' => '',
                'foto_bukti' => [],
                'tukar_items' => [],
                'tukar_search' => '',
                'gudang_retur_id' => $this->penampungGudangId($cabangId),
                'rak_retur_id' => null,
            ];
        }

        if (! $this->isGaransiExpired) {
            $this->dispatch('alert', ['type' => 'success', 'message' => "Faktur {$transaksi->no_transaksi} diverifikasi. Garansi aktif s.d. {$this->garansiBerakhirTanggal}."]);
        }
    }

    /**
     * Upload foto kerusakan dari kamera / file per barang.
     */
    public function updatedUploadFotoPerItem($file, $itemId): void
    {
        $this->validate([
            "uploadFotoPerItem.{$itemId}" => 'image|max:10240',
        ], [
            "uploadFotoPerItem.{$itemId}.image" => 'File harus berupa gambar/foto.',
            "uploadFotoPerItem.{$itemId}.max" => 'Ukuran foto bukti maksimal 10MB.',
        ]);

        if (! $file) {
            return;
        }

        $path = $file->store('retur-bukti', 'public');
        if (! isset($this->itemInputs[$itemId]['foto_bukti'])) {
            $this->itemInputs[$itemId]['foto_bukti'] = [];
        }
        $this->itemInputs[$itemId]['foto_bukti'][] = $path;
        $this->uploadFotoPerItem[$itemId] = null;

        $this->dispatch('alert', ['type' => 'success', 'message' => 'Foto bukti kerusakan berhasil diunggah.']);
    }

    /**
     * Hook real-time pembatasan Qty Retur agar tidak melebihi sisa pembelian
     */
    public function updatedItemInputs($value, $key): void
    {
        if (str_ends_with($key, '.jumlah')) {
            $parts = explode('.', $key);
            $itemId = (int) $parts[0];
            $itemInfo = $this->transaksiItemData[$itemId] ?? null;
            if ($itemInfo) {
                $max = (float) ($itemInfo['sisa_bisa_diretur'] ?? 0);
                $val = (float) $value;
                if ($val > $max) {
                    $this->itemInputs[$itemId]['jumlah'] = $max;
                    $this->addError("itemInputs.{$itemId}.jumlah", "Qty maksimal yang dapat diretur adalah {$max} unit.");
                    $this->dispatch('alert', ['type' => 'warning', 'message' => "Qty retur {$itemInfo['produk_nama']} dibatasi maksimal {$max} unit sesuai riwayat pembelian."]);
                } elseif ($val < 0) {
                    $this->itemInputs[$itemId]['jumlah'] = 0;
                } else {
                    $this->resetErrorBag("itemInputs.{$itemId}.jumlah");
                }

                // Jika tipe tukar_produk dan jumlah > 0, siapkan tukar produk atau sinkronkan Qty tukar unit sama
                if (($this->itemInputs[$itemId]['tipe_penyelesaian'] ?? '') === 'tukar_produk' && (float) $this->itemInputs[$itemId]['jumlah'] > 0) {
                    if (empty($this->itemInputs[$itemId]['tukar_items'])) {
                        $this->persiapkanTukarProduk($itemId);
                    } else {
                        foreach ($this->itemInputs[$itemId]['tukar_items'] as $idx => $tItem) {
                            if (! empty($tItem['is_unit_sama']) || (int) ($tItem['produk_id'] ?? 0) === (int) ($itemInfo['produk_id'] ?? 0)) {
                                $newQty = min((int) $this->itemInputs[$itemId]['jumlah'], (int) ($tItem['stok_tersedia'] ?? 1));
                                $newQty = max(1, $newQty);
                                $this->itemInputs[$itemId]['tukar_items'][$idx]['jumlah'] = $newQty;
                                $this->itemInputs[$itemId]['tukar_items'][$idx]['subtotal'] = $newQty * (float) $tItem['harga_satuan'];
                            }
                        }
                    }
                }
            }
        }

        if (str_ends_with($key, '.tipe_penyelesaian')) {
            $parts = explode('.', $key);
            $itemId = (int) $parts[0];
            if ($value === 'tukar_produk' && (float) ($this->itemInputs[$itemId]['jumlah'] ?? 0) > 0) {
                $this->persiapkanTukarProduk($itemId);
            }
        }

        if (str_ends_with($key, '.kondisi_barang')) {
            $parts = explode('.', $key);
            $itemId = (int) $parts[0];
            if ($value === 'bagus') {
                // Auto-detect gudang & rak asal untuk barang normal (reset saat toggle)
                $asalGudangId = $this->asalGudangId
                    ?: (session('gudang_id') ?: (auth()->user()?->cabangs?->first()?->gudang->first()?->id));
                if ($asalGudangId) {
                    $this->itemInputs[$itemId]['gudang_retur_id'] = $asalGudangId;
                    $this->itemInputs[$itemId]['rak_retur_id'] = $this->detectAsalRak(
                        (int) ($this->transaksiItemData[$itemId]['produk_id'] ?? 0),
                        $asalGudangId
                    );
                }
            } else {
                // Cacat/rusak: default ke gudang penampung/return (karantina)
                $cabangId = session('cabang_id') ?: (auth()->user()?->cabangs?->first()?->id ?: 1);
                $penampungId = $this->penampungGudangId((int) $cabangId);
                if ($penampungId) {
                    $this->itemInputs[$itemId]['gudang_retur_id'] = $penampungId;
                    $this->itemInputs[$itemId]['rak_retur_id'] = null;
                }
            }
        }

        if (str_ends_with($key, '.gudang_retur_id')) {
            $parts = explode('.', $key);
            $itemId = (int) $parts[0];
            // Auto-detect rak asal untuk produk ini di gudang terpilih
            $produkId = (int) ($this->transaksiItemData[$itemId]['produk_id'] ?? 0);
            $gudangId = (int) ($value ?? 0);
            $asalRakId = null;
            if ($produkId > 0 && $gudangId > 0) {
                $asalRakId = StokItem::where('produk_id', $produkId)
                    ->where('gudang_id', $gudangId)
                    ->whereNotNull('rak_id')
                    ->orderByDesc('jumlah')
                    ->value('rak_id');
            }
            $this->itemInputs[$itemId]['rak_retur_id'] = $asalRakId;
        }
    }

    /**
     * Persiapkan produk pengganti: jika stok unit sama tersedia, otomatis masukkan ke list tukar
     * Jika stok unit sama kosong (0), buka panel pencarian dengan produk sejenis di paling atas.
     */
    public function persiapkanTukarProduk(int $itemId, bool $force = false): void
    {
        $target = $this->transaksiItemData[$itemId] ?? null;
        if (! $target) {
            return;
        }

        $cabangId = session('cabang_id') ?: ($this->selectedTransaksi?->cabang_id ?: 1);
        $gudangId = $this->selectedTransaksi?->gudang_id;
        if (! $gudangId || ! Gudang::where('id', $gudangId)->exists()) {
            $gudangId = Gudang::where('cabang_id', $cabangId)->where('is_active', true)->value('id')
                ?? Gudang::where('cabang_id', $cabangId)->value('id')
                ?? Gudang::value('id');
        }

        $targetProdukId = (int) $target['produk_id'];
        $stokUnitSama = (int) StokItem::where('produk_id', $targetProdukId)
            ->when($gudangId, fn ($q) => $q->where('gudang_id', $gudangId))
            ->value('jumlah');

        $currentTukarItems = $this->itemInputs[$itemId]['tukar_items'] ?? [];

        if ($stokUnitSama > 0) {
            // Jangan otomatis pilih; tampilkan sebagai opsi "Tukar Unit Sama" yang bisa diklik
            // Auto-add hanya jika force=true (user klik tombol "Tukar Unit Sama")
            if ($force) {
                $produk = Produk::find($targetProdukId);
                if ($produk) {
                    $hargaPengganti = (float) ($produk->harga_jual_retail ?? $produk->harga_jual ?? 0);
                    $qtyRetur = max(1, (int) ($this->itemInputs[$itemId]['jumlah'] ?? 1));
                    $qtyTukar = min($qtyRetur, $stokUnitSama);

                    $this->itemInputs[$itemId]['tukar_items'] = [
                        [
                            'produk_id' => $produk->id,
                            'nama' => $produk->nama,
                            'stok_tersedia' => $stokUnitSama,
                            'harga_satuan' => $hargaPengganti,
                            'jumlah' => $qtyTukar,
                            'subtotal' => $hargaPengganti * $qtyTukar,
                            'is_unit_sama' => true,
                        ],
                    ];
                    $this->dispatch('alert', [
                        'type' => 'success',
                        'message' => "Unit yang sama [{$produk->nama}] dipilih sebagai pengganti (Stok: {$stokUnitSama}).",
                    ]);
                }
            }
        } else {
            // Stok unit sama habis, otomatis buka panel rekomendasi produk sejenis
            $this->activeTukarItemId = $itemId;
            $this->dispatch('alert', [
                'type' => 'warning',
                'message' => "Stok untuk unit yang sama [{$target['produk_nama']}] KOSONG di toko ini. Rekomendasi produk sejenis ditampilkan di paling atas.",
            ]);
        }
    }

    /**
     * Opsi 1-klik untuk memilih produk pengganti unit yang sama
     */
    public function pilihUnitSama(int $itemId): void
    {
        $this->persiapkanTukarProduk($itemId, true);
    }

    public function hapusFotoBukti(int $itemId, int $idx): void
    {
        if (isset($this->itemInputs[$itemId]['foto_bukti'][$idx])) {
            unset($this->itemInputs[$itemId]['foto_bukti'][$idx]);
            $this->itemInputs[$itemId]['foto_bukti'] = array_values($this->itemInputs[$itemId]['foto_bukti']);
            $this->dispatch('alert', ['type' => 'info', 'message' => 'Foto bukti dihapus.']);
        }
    }

    /**
     * Buka / tutup panel picker produk pengganti untuk item tertentu.
     */
    public function updatedTukarSearch(string $value): void
    {
        if ($this->activeTukarItemId) {
            $this->itemInputs[$this->activeTukarItemId]['tukar_search'] = $value;
        }
    }

    public function bukaPilihTukar(int $itemId): void
    {
        $this->activeTukarItemId = $this->activeTukarItemId === $itemId ? null : $itemId;
        if ($this->activeTukarItemId === $itemId) {
            $this->tukarSearch = $this->itemInputs[$itemId]['tukar_search'] ?? '';
        } else {
            $this->tukarSearch = '';
        }
    }

    /**
     * Cari rekomendasi produk pengganti terurut prioritas (Sama -> Sejenis/Kompatibel -> Global)
     */
    public function getRekomendasiTukar(int $itemId): array
    {
        $target = $this->transaksiItemData[$itemId] ?? null;
        if (! $target) {
            return [
                'prioritas_1' => collect(),
                'prioritas_2' => collect(),
                'prioritas_3' => collect(),
                'produk_sama' => null,
                'is_stok_sama_kosong' => true,
            ];
        }

        $hargaKonsumen = (float) $target['harga_final'];
        $targetProdukId = (int) $target['produk_id'];
        $targetKategoriId = $target['kategori_id'] ? (int) $target['kategori_id'] : null;
        $targetKategoriString = $target['kategori'] ? trim(strtolower($target['kategori'])) : null;
        $targetBrand = $target['brand_kompatibel'] ? trim(strtolower($target['brand_kompatibel'])) : null;
        $targetModel = $target['model_kompatibel'] ? trim(strtolower($target['model_kompatibel'])) : null;
        $targetNama = strtolower(trim($target['produk_nama'] ?? ''));

        $cabangId = session('cabang_id') ?: ($this->selectedTransaksi?->cabang_id ?: 1);
        $gudangId = $this->selectedTransaksi?->gudang_id;
        if (! $gudangId || ! Gudang::where('id', $gudangId)->exists()) {
            $gudangId = Gudang::where('cabang_id', $cabangId)->where('is_active', true)->value('id')
                ?? Gudang::where('cabang_id', $cabangId)->value('id')
                ?? Gudang::value('id');
        }

        $term = trim($this->tukarSearch);

        // 1. Ambil produk yang sama persis secara definitif
        $pSama = Produk::with(['stokItems' => fn ($q) => $q->when($gudangId, fn ($sq) => $sq->where('gudang_id', $gudangId)), 'supplier', 'kualitas'])
            ->find($targetProdukId);

        $p1 = collect();
        $isStokSamaKosong = true;
        if ($pSama) {
            $hargaJual = (float) ($pSama->harga_jual_retail ?? $pSama->harga_jual ?? 0);
            $stokTersedia = (int) ($pSama->stokItems->first()?->jumlah ?? 0);
            $isLebihMurah = $hargaJual < ($hargaKonsumen - 0.01);
            $selisih = round($hargaJual - $hargaKonsumen, 2);

            $pSama->stok_tersedia_val = $stokTersedia;
            $pSama->harga_jual_val = $hargaJual;
            $pSama->is_lebih_murah = $isLebihMurah;
            $pSama->selisih_nominal = $selisih;
            $pSama->bisa_dipilih = ! $isLebihMurah && $stokTersedia > 0;

            if ($stokTersedia > 0) {
                $isStokSamaKosong = false;
            }

            // Jika tidak ada filter term atau term cocok dengan nama/barcode
            if (empty($term) || str_contains(strtolower($pSama->nama), strtolower($term)) || str_contains((string) $pSama->barcode, $term)) {
                $p1->push($pSama);
            }
        }

        // 2. Kumpulkan ID Kategori Sejenis (hierarki: kategori sama, subkategori turunan, sibling)
        $kategoriIdsSejenis = [];
        if ($targetKategoriId) {
            $kategoriIdsSejenis[] = $targetKategoriId;
            $katModel = KategoriProduk::with('parent.children')->find($targetKategoriId);
            if ($katModel) {
                $kategoriIdsSejenis = array_merge($kategoriIdsSejenis, $katModel->semuaKeturunanIds());
                if ($katModel->parent_id && $katModel->parent) {
                    $siblingIds = $katModel->parent->children->pluck('id')->all();
                    $kategoriIdsSejenis = array_merge($kategoriIdsSejenis, $siblingIds);
                }
            }
        }
        $kategoriIdsSejenis = array_values(array_unique(array_filter($kategoriIdsSejenis)));

        // 3. Tokenisasi kata kunci nama produk target
        $cleanTargetNama = preg_replace('/[^a-zA-Z0-9\s]/', ' ', $targetNama);
        $tokens = array_filter(
            explode(' ', $cleanTargetNama),
            fn ($w) => strlen($w) >= 3 && ! in_array($w, ['dan', 'atau', 'untuk', 'yang', 'dengan', 'dari', 'pro', 'max', 'plus', 'ori', 'original', 'tipe', 'type'])
        );
        $tokens = array_values(array_unique($tokens));

        // 4. Query produk kandidat (stok > 0 diutamakan)
        $query = Produk::where('is_active', true)
            ->where('id', '!=', $targetProdukId)
            ->with(['stokItems' => fn ($q) => $q->when($gudangId, fn ($sq) => $sq->where('gudang_id', $gudangId)), 'supplier', 'kualitas']);

        // Utamakan yang ada stok di gudang ini
        $query->whereHas('stokItems', function ($q) use ($gudangId) {
            $q->when($gudangId, fn ($sq) => $sq->where('gudang_id', $gudangId))
                ->where('jumlah', '>', 0);
        });

        // Filter pencarian jika ada manual input
        if (mb_strlen($term) >= 2) {
            $query->where(function ($q) use ($term) {
                $q->where('nama', 'like', "%{$term}%")
                    ->orWhere('barcode', 'like', "%{$term}%")
                    ->orWhere('kode_lama', 'like', "%{$term}%")
                    ->orWhere('slug', 'like', "%{$term}%");
            });
        }

        $allProduks = $query->limit(60)->get();

        $p2 = collect(); // Prioritas 2: Produk Sejenis (Kategori/Sub & Kecocokan Nama)
        $p3 = collect(); // Prioritas 3: Global / Lainnya

        foreach ($allProduks as $p) {
            $hargaJual = (float) ($p->harga_jual_retail ?? $p->harga_jual ?? 0);
            $stokTersedia = (int) ($p->stokItems->first()?->jumlah ?? 0);
            $isLebihMurah = $hargaJual < ($hargaKonsumen - 0.01);
            $selisih = round($hargaJual - $hargaKonsumen, 2);

            $p->stok_tersedia_val = $stokTersedia;
            $p->harga_jual_val = $hargaJual;
            $p->is_lebih_murah = $isLebihMurah;
            $p->selisih_nominal = $selisih;
            $p->bisa_dipilih = ! $isLebihMurah && $stokTersedia > 0;

            // Hitung skor kecocokan sejenis
            $score = 0;
            $alasan = [];

            if ($p->kategori_id && in_array((int) $p->kategori_id, $kategoriIdsSejenis, true)) {
                $score += 50;
                $alasan[] = 'Kategori Sejenis';
            } elseif ($targetKategoriString && strtolower(trim($p->kategori ?? '')) === $targetKategoriString) {
                $score += 40;
                $alasan[] = 'Kategori Sama';
            }

            if ($targetModel && strtolower(trim($p->model_kompatibel ?? '')) === $targetModel) {
                $score += 35;
                $alasan[] = 'Model Kompatibel';
            }
            if ($targetBrand && strtolower(trim($p->brand_kompatibel ?? '')) === $targetBrand) {
                $score += 15;
                $alasan[] = 'Brand Sama';
            }

            $namaLower = strtolower($p->nama);
            $matchedTokens = 0;
            foreach ($tokens as $token) {
                if (str_contains($namaLower, $token)) {
                    $score += 12;
                    $matchedTokens++;
                }
            }
            if ($matchedTokens > 0) {
                $alasan[] = 'Nama Cocok ('.$matchedTokens.' kata)';
            }

            $p->match_score = $score;
            $p->alasan_cocok = implode(' · ', array_unique($alasan));

            if ($score > 0) {
                $p2->push($p);
            } else {
                $p3->push($p);
            }
        }

        // Urutkan prioritas sejenis berdasarkan skor tertinggi & bisa dipilih
        $p2 = $p2->sortByDesc(fn ($item) => [$item->bisa_dipilih ? 1 : 0, $item->match_score, -$item->selisih_nominal])->values();
        $p3 = $p3->sortByDesc(fn ($item) => [$item->bisa_dipilih ? 1 : 0, -$item->selisih_nominal])->values();

        return [
            'prioritas_1' => $p1,
            'prioritas_2' => $p2,
            'prioritas_3' => $p3,
            'produk_sama' => $pSama,
            'is_stok_sama_kosong' => $isStokSamaKosong,
        ];
    }

    /**
     * Tambah produk pengganti (Exchange) untuk item tertentu.
     */
    public function tambahTukarItem(int $produkId, ?int $targetItemId = null): void
    {
        $targetItemId = $targetItemId ?: $this->activeTukarItemId;
        $produk = Produk::find($produkId);
        if (! $produk) {
            return;
        }

        $cabangId = session('cabang_id') ?: ($this->selectedTransaksi?->cabang_id ?: 1);
        $gudangId = $this->selectedTransaksi?->gudang_id;
        if (! $gudangId || ! Gudang::where('id', $gudangId)->exists()) {
            $gudangId = Gudang::where('cabang_id', $cabangId)->where('is_active', true)->value('id')
                ?? Gudang::where('cabang_id', $cabangId)->value('id')
                ?? Gudang::value('id');
        }

        $stokTersedia = (int) StokItem::where('produk_id', $produkId)
            ->when($gudangId, fn ($q) => $q->where('gudang_id', $gudangId))
            ->value('jumlah');

        if ($stokTersedia <= 0) {
            $this->dispatch('alert', ['type' => 'warning', 'message' => "Stok produk {$produk->nama} sedang kosong"]);

            return;
        }

        // Tentukan batas harga minimum dari item yang diretur
        $minHargaUnit = 0;
        if ($targetItemId && isset($this->transaksiItemData[$targetItemId])) {
            $minHargaUnit = (float) $this->transaksiItemData[$targetItemId]['harga_final'];
        } else {
            $selectedItems = array_filter($this->transaksiItemData, fn ($i) => ($this->itemInputs[$i['item_id']]['jumlah'] ?? 0) > 0);
            if (! empty($selectedItems)) {
                $minHargaUnit = (float) max(array_column($selectedItems, 'harga_final'));
            }
        }

        $hargaPengganti = (float) ($produk->harga_jual_retail ?? $produk->harga_jual ?? 0);
        if ($hargaPengganti < $minHargaUnit - 0.01) {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => "Produk [{$produk->nama}] (Rp ".number_format($hargaPengganti, 0, ',', '.').') TIDAK BISA DIPILIH karena lebih murah dari harga beli konsumen (Rp '.number_format($minHargaUnit, 0, ',', '.').').',
            ]);

            return;
        }

        // Jika targetItemId dispesifikasikan, simpan ke itemInputs target
        if ($targetItemId && isset($this->itemInputs[$targetItemId])) {
            $currentList = $this->itemInputs[$targetItemId]['tukar_items'] ?? [];
            if (count($currentList) === 1 && ! empty($currentList[0]['is_unit_sama']) && (int) $currentList[0]['produk_id'] !== $produkId) {
                $currentList = [];
                $this->itemInputs[$targetItemId]['tukar_items'] = [];
            }
            foreach ($currentList as $idx => $tItem) {
                if ($tItem['produk_id'] === $produkId) {
                    if ($currentList[$idx]['jumlah'] + 1 > $stokTersedia) {
                        $this->dispatch('alert', ['type' => 'warning', 'message' => "Stok hanya tersedia {$stokTersedia} unit"]);

                        return;
                    }
                    $this->itemInputs[$targetItemId]['tukar_items'][$idx]['jumlah'] += 1;
                    $this->itemInputs[$targetItemId]['tukar_items'][$idx]['subtotal'] = $this->itemInputs[$targetItemId]['tukar_items'][$idx]['jumlah'] * $hargaPengganti;
                    $this->itemInputs[$targetItemId]['tukar_search'] = '';
                    $this->dispatch('alert', ['type' => 'success', 'message' => "Qty produk pengganti {$produk->nama} ditambah."]);

                    return;
                }
            }

            $this->itemInputs[$targetItemId]['tukar_items'][] = [
                'produk_id' => $produk->id,
                'nama' => $produk->nama,
                'stok_tersedia' => $stokTersedia,
                'harga_satuan' => $hargaPengganti,
                'jumlah' => 1,
                'subtotal' => $hargaPengganti,
            ];
            $this->itemInputs[$targetItemId]['tukar_search'] = '';
            $this->dispatch('alert', ['type' => 'success', 'message' => "Produk pengganti [{$produk->nama}] berhasil dipilih."]);

            return;
        }

        // Fallback backward compatibility ke global tukarItems
        foreach ($this->tukarItems as $idx => $tItem) {
            if ($tItem['produk_id'] === $produkId) {
                if ($this->tukarItems[$idx]['jumlah'] + 1 > $stokTersedia) {
                    $this->dispatch('alert', ['type' => 'warning', 'message' => "Stok hanya tersedia {$stokTersedia} unit"]);

                    return;
                }
                $this->tukarItems[$idx]['jumlah'] += 1;
                $this->tukarItems[$idx]['subtotal'] = $this->tukarItems[$idx]['jumlah'] * $this->tukarItems[$idx]['harga_satuan'];
                $this->tukarSearch = '';

                return;
            }
        }

        $this->tukarItems[] = [
            'produk_id' => $produk->id,
            'nama' => $produk->nama,
            'stok_tersedia' => $stokTersedia,
            'harga_satuan' => $hargaPengganti,
            'jumlah' => 1,
            'subtotal' => $hargaPengganti,
        ];
        $this->tukarSearch = '';
    }

    public function hapusTukarItem(int $index, ?int $targetItemId = null): void
    {
        $targetItemId = $targetItemId ?: $this->activeTukarItemId;
        if ($targetItemId && isset($this->itemInputs[$targetItemId]['tukar_items'][$index])) {
            unset($this->itemInputs[$targetItemId]['tukar_items'][$index]);
            $this->itemInputs[$targetItemId]['tukar_items'] = array_values($this->itemInputs[$targetItemId]['tukar_items']);
            $this->dispatch('alert', ['type' => 'info', 'message' => 'Produk pengganti dihapus.']);

            return;
        }

        unset($this->tukarItems[$index]);
        $this->tukarItems = array_values($this->tukarItems);
    }

    public function cariTukarDenganBarcode(string $barcode, ?int $targetItemId = null): void
    {
        $barcode = trim($barcode);
        $this->tukarBarcode = '';

        if ($barcode === '') {
            return;
        }

        $produk = Produk::where('is_active', true)->where('barcode', $barcode)->first();
        if (! $produk) {
            $this->dispatch('alert', ['type' => 'warning', 'message' => "Produk dengan barcode {$barcode} tidak ditemukan."]);

            return;
        }

        $this->tambahTukarItem($produk->id, $targetItemId);
    }

    public function getHasilCariTukarProdukProperty()
    {
        $term = trim($this->tukarSearch);
        if (mb_strlen($term) < 2) {
            return collect();
        }

        $cabangId = session('cabang_id') ?: ($this->selectedTransaksi?->cabang_id ?: 1);
        $gudangId = $this->selectedTransaksi?->gudang_id;
        if (! $gudangId || ! Gudang::where('id', $gudangId)->exists()) {
            $gudangId = Gudang::where('cabang_id', $cabangId)->where('is_active', true)->value('id')
                ?? Gudang::where('cabang_id', $cabangId)->value('id')
                ?? Gudang::value('id');
        }

        return Produk::where('is_active', true)
            ->where(function ($q) use ($term) {
                $q->where('nama', 'like', "%{$term}%")
                    ->orWhere('barcode', 'like', "%{$term}%");
            })
            ->with(['stokItems' => fn ($q) => $q->when($gudangId, fn ($sq) => $sq->where('gudang_id', $gudangId)), 'supplier', 'kualitas'])
            ->limit(8)
            ->get();
    }

    /**
     * Hitung total nilai retur dan selisih secara realtime.
     */
    public function getRingkasanFinansialProperty(): array
    {
        $totalRetur = 0;
        $totalReturTukar = 0;
        $totalPengganti = 0;
        $hasTukar = false;

        foreach ($this->itemInputs as $itemId => $input) {
            $qty = (float) ($input['jumlah'] ?? 0);
            if ($qty > 0 && isset($this->transaksiItemData[$itemId])) {
                $subtotal = $qty * (float) $this->transaksiItemData[$itemId]['harga_final'];
                $totalRetur += $subtotal;

                $tipe = $input['tipe_penyelesaian'] ?? $this->tipePenyelesaian;
                if ($tipe === 'tukar_produk') {
                    $hasTukar = true;
                    $totalReturTukar += $subtotal;

                    foreach ($input['tukar_items'] ?? [] as $tIt) {
                        $hargaIt = (float) ($tIt['harga_satuan'] ?? $tIt['harga'] ?? 0);
                        $totalPengganti += ((float) $tIt['jumlah'] * $hargaIt);
                    }
                }
            }
        }

        // Tambah juga dari global tukarItems jika ada
        if (! empty($this->tukarItems)) {
            $hasTukar = true;
            foreach ($this->tukarItems as $tIt) {
                $hargaIt = (float) ($tIt['harga_satuan'] ?? $tIt['harga'] ?? 0);
                $totalPengganti += ((float) $tIt['jumlah'] * $hargaIt);
            }
        }

        $selisih = max(0, round($totalPengganti - $totalReturTukar, 2));
        $kembalian = max(0, round((float) $this->jumlahBayarSelisih - $selisih, 2));

        return [
            'total_retur' => $totalRetur,
            'total_retur_tukar' => $totalReturTukar,
            'total_pengganti' => $totalPengganti,
            'selisih' => $selisih,
            'kembalian' => $kembalian,
            'has_tukar' => $hasTukar,
        ];
    }

    public function simpanRetur(): void
    {
        $this->resetErrorBag();

        // Otomatis himpun alasan retur dari per-item agar kasir tidak perlu mengetik dua kali
        $alasanItems = collect($this->itemInputs)
            ->filter(fn ($it) => ((float) ($it['jumlah'] ?? 0)) > 0)
            ->pluck('alasan')
            ->filter()
            ->all();

        if (empty($this->alasan) && ! empty($alasanItems)) {
            $this->alasan = implode('; ', $alasanItems);
        }

        $this->validate([
            'alasan' => 'required',
        ], [
            'alasan.required' => 'Alasan retur / kerusakan pada barang wajib diisi.',
        ]);

        if (! $this->selectedTransaksi) {
            $this->addError('kwitansiInput', 'Wajib memasukkan dan memverifikasi nomor kwitansi / faktur terlebih dahulu.');
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Wajib memasukkan dan memverifikasi nomor kwitansi / faktur terlebih dahulu.']);

            return;
        }

        // Tolak otomatis jika garansi habis
        if ($this->isGaransiExpired) {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => "RETUR DITOLAK: {$this->garansiKeterangan}",
            ]);

            return;
        }

        $items = [];
        $totalReturQty = 0;
        $hasSnError = false;
        $hasTukarError = false;
        $hasGudangError = false;
        $allTukarPrepared = [];

        foreach ($this->itemInputs as $itemId => $input) {
            $qty = (float) ($input['jumlah'] ?? 0);
            if ($qty > 0) {
                $totalReturQty += $qty;
                $itemInfo = $this->transaksiItemData[$itemId] ?? null;
                $sisaMax = $itemInfo['sisa_bisa_diretur'] ?? 0;
                $nama = $itemInfo['produk_nama'] ?? 'Item';

                if ($qty > $sisaMax + 0.001) {
                    $this->addError("itemInputs.{$itemId}.jumlah", "Qty retur {$nama} melebihi sisa yang dapat diretur ({$sisaMax}).");
                    $this->dispatch('alert', ['type' => 'error', 'message' => "Jumlah retur untuk {$nama} melebihi sisa yang dapat diretur ({$sisaMax})."]);

                    return;
                }

                $snList = [];
                if (! empty($input['sn_raw'])) {
                    $snList = preg_split('/[\r\n,;]+/', (string) $input['sn_raw']) ?: [];
                    $snList = array_values(array_filter(array_map('trim', $snList)));
                }

                if (! empty($itemInfo['has_sn']) && empty($snList)) {
                    $this->addError("itemInputs.{$itemId}.sn_raw", "Produk {$nama} memerlukan Serial Number (SN) unit yang diretur.");
                    $hasSnError = true;
                }

                $itemTipe = $input['tipe_penyelesaian'] ?? $this->tipePenyelesaian;
                $itemTukar = $input['tukar_items'] ?? [];

                if ($itemTipe === 'tukar_produk' && empty($itemTukar) && empty($this->tukarItems)) {
                    $this->addError("itemInputs.{$itemId}.tukar_items", "Pilih minimal 1 produk pengganti untuk {$nama}.");
                    $this->addError('tukarItems', "Pilih minimal 1 produk pengganti untuk {$nama}.");
                    $hasTukarError = true;
                }

                $kondisiItem = $input['kondisi_barang'] ?? 'rusak';
                if ($kondisiItem === 'rusak' && empty($input['gudang_retur_id'])) {
                    $this->addError("itemInputs.{$itemId}.gudang_retur_id", 'Barang cacat wajib masuk gudang & rak karantina.');
                    $hasGudangError = true;
                }

                $itemTukarPrepared = [];
                foreach ($itemTukar as $t) {
                    $hargaT = (float) ($t['harga_satuan'] ?? $t['harga'] ?? 0);
                    $itemTukarPrepared[] = [
                        'produk_id' => (int) $t['produk_id'],
                        'jumlah' => (float) $t['jumlah'],
                        'harga_satuan' => $hargaT,
                    ];
                    $allTukarPrepared[] = [
                        'produk_id' => (int) $t['produk_id'],
                        'jumlah' => (float) $t['jumlah'],
                        'harga_satuan' => $hargaT,
                    ];
                }

                $items[] = [
                    'transaksi_item_id' => (int) $input['transaksi_item_id'],
                    'jumlah' => $qty,
                    'kondisi_barang' => $input['kondisi_barang'] ?? 'rusak',
                    'alasan' => ! empty($input['alasan']) ? $input['alasan'] : ($this->alasan ?: 'Retur konsumen'),
                    'tipe_penyelesaian' => $itemTipe,
                    'metode_pengembalian' => $input['metode_pengembalian'] ?? $this->metodePengembalian,
                    'sn' => $snList,
                    'foto_bukti' => $input['foto_bukti'] ?? [],
                    'tukar_items' => $itemTukarPrepared,
                    'gudang_retur_id' => $input['gudang_retur_id'] ?? $this->gudangReturId,
                    'rak_retur_id' => $input['rak_retur_id'] ?? $this->rakReturId,
                ];
            }
        }

        // Masukkan global tukarItems jika ada
        foreach ($this->tukarItems as $t) {
            $allTukarPrepared[] = [
                'produk_id' => (int) $t['produk_id'],
                'jumlah' => (float) $t['jumlah'],
                'harga_satuan' => (float) ($t['harga_satuan'] ?? $t['harga'] ?? 0),
            ];
        }

        if ($this->tipePenyelesaian === 'tukar_produk' && empty($allTukarPrepared)) {
            $this->addError('tukarItems', 'Pilih minimal satu produk pengganti untuk transaksi tukar barang.');
            $hasTukarError = true;
        }

        if ($hasSnError) {
            $this->dispatch('alert', ['type' => 'warning', 'message' => 'Lengkapi Nomor Seri (SN) untuk setiap barang yang mewajibkan Serial Number.']);

            return;
        }

        if ($hasTukarError) {
            $this->dispatch('alert', ['type' => 'warning', 'message' => 'Pilih minimal satu produk pengganti untuk setiap item berstatus Tukar Barang.']);

            return;
        }

        if ($hasGudangError) {
            $this->dispatch('alert', ['type' => 'warning', 'message' => 'Barang cacat wajib masuk gudang & rak karantina. Pilih gudang tujuan.']);

            return;
        }

        if ($totalReturQty <= 0 || empty($items)) {
            $this->addError('items', 'Belum ada barang yang dipilih untuk diretur. Masukkan kuantiti retur minimal 1 pada salah satu barang.');
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Belum memilih barang untuk diretur (kuantiti masih 0 semua). Masukkan kuantiti retur > 0.']);

            return;
        }

        $ringkasan = $this->ringkasanFinansial;
        if ($ringkasan['selisih'] > 0 && (float) $this->jumlahBayarSelisih < $ringkasan['selisih'] - 0.01) {
            $this->dispatch('alert', [
                'type' => 'warning',
                'message' => 'Jumlah bayar selisih (Rp '.number_format((float) $this->jumlahBayarSelisih, 0, ',', '.').') kurang dari selisih wajib dibayar (Rp '.number_format($ringkasan['selisih'], 0, ',', '.').').',
            ]);

            return;
        }

        try {
            $retur = app(ReturnPenjualanService::class)->buatRetur(
                $this->selectedTransaksi,
                $items,
                $this->alasan ?: 'Retur Konsumen',
                $this->metodePengembalian,
                auth()->id(),
                $this->tipePenyelesaian,
                $allTukarPrepared,
                $this->selectedTransaksi->sumber ?? 'pos',
                [],
                $this->catatanQc,
                $this->metodeBayarSelisih,
                (float) $this->jumlahBayarSelisih,
                (float) $ringkasan['kembalian'],
                $this->gudangReturId
            );

            $pesan = $retur->status === 'selesai'
                ? "Retur {$retur->no_return} berhasil diproses — transaksi tercatat resmi."
                : "Retur {$retur->no_return} dibuat — menunggu approval supervisor.";

            $this->dispatch('alert', ['type' => 'success', 'message' => $pesan]);
            $this->tutupModalTambah();

            // Buka Modal Struk Khusus Retur
            $this->siapkanStrukRetur($retur);

            // Opsi auto-print label stiker barang retur.
            $this->cetakLabelReturOtomatis($retur);
        } catch (\Throwable $e) {
            $this->dispatch('alert', ['type' => 'error', 'message' => $e->getMessage()]);
        }
    }

    private function cetakLabelReturOtomatis(ReturnPenjualan $retur): void
    {
        $cfg = app(KonfigurasiService::class)->getLabelReturConfig();
        if (empty($cfg['auto_print'])) {
            return;
        }

        $retur->loadMissing('items');
        foreach ($retur->items as $item) {
            if (empty($item->label_token)) {
                continue;
            }

            $this->dispatch('buka-tab-baru', url: route('retur.label.print', $item->label_token).'?auto=1');
        }
    }

    /**
     * Siapkan payload struk khusus transaksi retur (format standar global).
     */
    public function siapkanStrukRetur(ReturnPenjualan $retur): void
    {
        $retur->load(['transaksi.pelanggan', 'user', 'items.produk', 'tukarTransaksi.items.produk', 'cabang']);
        $strukConfig = app(KonfigurasiService::class)->getStrukConfig();

        $isTukar = in_array($retur->tipe_penyelesaian, ['tukar_produk', 'campur'], true) || $retur->tukarTransaksi;

        $receiptItems = [];
        foreach ($retur->items as $it) {
            $receiptItems[] = [
                'tipe' => 'retur',
                'nama' => '[RETUR] '.($it->produk?->nama ?? 'Produk'),
                'qty' => (float) $it->jumlah,
                'harga' => (float) $it->harga_satuan,
                'subtotal' => (float) $it->subtotal,
                'catatan' => 'Kondisi: '.strtoupper($it->kondisi_barang).' · '.($it->alasan ?: 'Retur Konsumen'),
            ];
        }

        if ($retur->tukarTransaksi) {
            foreach ($retur->tukarTransaksi->items as $tIt) {
                $receiptItems[] = [
                    'tipe' => 'part',
                    'nama' => '[PENGGANTI] '.($tIt->produk?->nama ?? 'Produk Pengganti'),
                    'qty' => (float) $tIt->jumlah,
                    'harga' => (float) $tIt->harga_final,
                    'subtotal' => (float) $tIt->subtotal,
                    'catatan' => 'Barang Tukar Baru (Garansi Toko)',
                ];
            }
        }

        $totalRetur = (float) $retur->jumlah;
        $totalPengganti = (float) ($retur->tukarTransaksi?->total_akhir ?? 0);
        $selisih = (float) $retur->selisih_nominal;

        $this->receiptData = [
            'cabang' => $retur->cabang?->nama ?? 'Cabang Utama',
            'waktu' => now()->format('d/m/Y H:i'),
            'no_transaksi' => $retur->no_return,
            'no_transaksi_asal' => $retur->transaksi?->no_transaksi ?? '-',
            'kasir' => $retur->user?->name ?? auth()->user()?->name ?? 'Kasir',
            'pelanggan' => $retur->pelanggan?->nama ?? $retur->transaksi?->pelanggan?->nama ?? 'Umum',
            'telepon_pelanggan' => $retur->pelanggan?->telepon ?? $retur->transaksi?->pelanggan?->telepon ?? null,
            'alamat_pelanggan' => $retur->pelanggan?->alamat ?? $retur->transaksi?->pelanggan?->alamat ?? null,
            'label_struk' => $isTukar ? '*** STRUK RETUR & TUKAR BARANG ***' : '*** STRUK RETUR PENGEMBALIAN DANA ***',
            'is_retur' => true,
            'tipe_retur' => $retur->tipe_penyelesaian,
            'items' => $receiptItems,
            'total_retur' => $totalRetur,
            'total_pengganti' => $totalPengganti,
            'selisih' => $selisih,
            'subtotal' => $selisih > 0 ? $selisih : $totalRetur,
            'total' => $selisih > 0 ? $selisih : $totalRetur,
            'metode' => strtoupper($retur->metode_bayar_selisih ?? $retur->metode_pengembalian ?? 'TUNAI'),
            'bayar' => (float) ($retur->jumlah_bayar_selisih > 0 ? $retur->jumlah_bayar_selisih : ($selisih > 0 ? $selisih : $totalRetur)),
            'kembali' => (float) $retur->kembalian_selisih,
            'qr_caption' => 'Scan QR ini untuk verifikasi retur & garansi',
            'kebijakan_retur' => $strukConfig['kebijakan_retur'] ?? 'Simpan struk ini sebagai bukti retur dan klaim garansi yang sah.',
        ];

        $this->showReceiptModal = true;
    }

    public function cetakStrukRetur(int $returId): void
    {
        $retur = ReturnPenjualan::find($returId);
        if ($retur) {
            $this->siapkanStrukRetur($retur);
        }
    }

    public function bukaDetail(int $id): void
    {
        $this->detailReturId = $id;
    }

    public function tutupDetail(): void
    {
        $this->detailReturId = null;
    }

    public function render()
    {
        $cabangId = session('cabang_id');

        $query = ReturnPenjualan::with(['transaksi', 'pelanggan', 'user', 'items.produk', 'tukarTransaksi'])
            ->when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId))
            ->when($this->filterStatus !== 'all', fn ($q) => $q->where('status', $this->filterStatus))
            ->when($this->filterTipe !== 'all', fn ($q) => $q->where('tipe_penyelesaian', $this->filterTipe))
            ->when(! empty($this->filterTanggalDari), fn ($q) => $q->whereDate('tanggal', '>=', $this->filterTanggalDari))
            ->when(! empty($this->filterTanggalSampai), fn ($q) => $q->whereDate('tanggal', '<=', $this->filterTanggalSampai))
            ->when(! empty($this->search), function ($q) {
                $term = $this->search;
                $q->where(function ($sub) use ($term) {
                    $sub->where('no_return', 'like', "%{$term}%")
                        ->orWhereHas('transaksi', fn ($t) => $t->where('no_transaksi', 'like', "%{$term}%"))
                        ->orWhereHas('pelanggan', fn ($p) => $p->where('nama', 'like', "%{$term}%"));
                });
            });

        $returList = $query->latest('id')->paginate(15);

        // Ringkasan Statistik
        $stats = [
            'total_retur_bulan_ini' => ReturnPenjualan::when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId))
                ->whereMonth('tanggal', now()->month)
                ->whereYear('tanggal', now()->year)
                ->count(),
            'total_nilai_bulan_ini' => ReturnPenjualan::when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId))
                ->where('status', 'selesai')
                ->whereMonth('tanggal', now()->month)
                ->whereYear('tanggal', now()->year)
                ->sum('jumlah'),
            'pending_approval' => ReturnPenjualan::when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId))
                ->where('status', 'draft')
                ->count(),
            'tukar_produk_count' => ReturnPenjualan::when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId))
                ->whereIn('tipe_penyelesaian', ['tukar_produk', 'campur'])
                ->whereMonth('tanggal', now()->month)
                ->whereYear('tanggal', now()->year)
                ->count(),
        ];

        $detailRetur = null;
        if ($this->detailReturId) {
            $detailRetur = ReturnPenjualan::with(['transaksi.items.produk', 'pelanggan', 'user', 'items.produk', 'items.gudang', 'items.supplier', 'tukarTransaksi.items.produk', 'cabang'])
                ->find($this->detailReturId);
        }

        $cabangId = session('cabang_id') ?: (auth()->user()?->cabangs?->first()?->id ?: 1);
        $gudangs = Gudang::where('cabang_id', $cabangId)->where('is_active', true)->orderBy('nama')->get();
        $raks = Rak::with('gudang')->whereHas('gudang', fn ($q) => $q->where('cabang_id', $cabangId))->where('is_active', true)->orderBy('nama')->get();

        return view('modules.pos.livewire.retur-penjualan-index', [
            'returList' => $returList,
            'stats' => $stats,
            'detailRetur' => $detailRetur,
            'ringkasanFinansial' => $this->ringkasanFinansial,
            'gudangs' => $gudangs,
            'raks' => $raks,
        ])->layout('layouts.backoffice', ['header' => 'Manajemen Retur Konsumen']);
    }
}
