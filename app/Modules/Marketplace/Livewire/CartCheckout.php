<?php

namespace App\Modules\Marketplace\Livewire;

use App\Modules\Crm\Services\VoucherService;
use App\Modules\Marketplace\Services\BiteshipService;
use App\Modules\Marketplace\Services\CartService;
use App\Modules\Marketplace\Services\OrderService;
use App\Modules\Marketplace\Support\HargaTampilan;
use App\Modules\Pos\Models\Transaksi;
use App\Modules\Pos\Services\PricingService;
use App\Modules\Rbac\Models\Cabang;
use App\Modules\Wms\Models\Brand;
use App\Modules\Wms\Models\Produk;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * @property-read array<string, array<string, mixed>> $cart
 * @property-read float $subtotal
 * @property-read float $subtotalRetail
 * @property-read float $diskonTier
 * @property-read float $potensiKomisi
 * @property-read array<string, mixed> $partaiInfo
 * @property-read float $diskonPartai
 * @property-read int $jumlahItem
 * @property-read array<string, array<string, mixed>> $hargaTampilan
 * @property-read float $potonganKemasan
 * @property-read float $potonganMember
 * @property-read array<int, array<string, mixed>> $rekomendasi
 * @property-read array<int, array<string, mixed>> $cartSearchSuggestions
 * @property-read Collection<int, Cabang> $cabangs
 * @property-read array<string, mixed> $pajakPreview
 */
class CartCheckout extends Component
{
    public string $mode = 'cart'; // cart | checkout

    public ?int $selectedCabangId = null;

    public string $metodeAmbil = 'ambil_ke_toko';

    public string $catatan = '';

    public string $namaPenerima = '';

    public string $teleponPenerima = '';

    public string $alamatPengiriman = '';

    /** Titik lokasi tujuan (opsional; bisa dari peta atau geolocation HP). */
    public float|string|null $latitude = null;

    public float|string|null $longitude = null;

    /** Pengiriman instan/sameday via Biteship (Gojek/Grab). */
    public string $kodePosTujuan = '';

    public string $jenisLayanan = 'reguler'; // reguler | sameday

    public array $samedayRates = [];

    public ?string $samedayPilihan = null;

    public bool $samedayDicari = false;

    /** Pengiriman reguler via Biteship (JNE/J&T/TIKI/SiCepat). */
    public array $regulerRates = [];

    public ?string $regulerPilihan = null;

    public bool $regulerDicari = false;

    public ?string $orderNo = null;

    public ?float $orderTotal = null;

    public bool $orderSuccess = false;

    public string $cartSearch = '';

    public string $voucherInput = '';

    public string $voucherKodeAktif = '';

    public float $diskonVoucher = 0.0;

    /** Daftar produk cepat: 5 per muat, bisa di-scroll terus (infinite). */
    public int $quickLimit = 5;

    public array $quickProducts = [];

    public bool $quickHasMore = true;

    public function mount()
    {
        // Parameter route bukan penting — deteksi dari URL
        $this->mode = request()->is('checkout') ? 'checkout' : 'cart';
        if (! $this->selectedCabangId) {
            $this->selectedCabangId = Cabang::where('is_active', true)->first()?->id;
        }

        $customer = auth('customer')->user();
        if ($customer) {
            $this->namaPenerima = $customer->nama ?? '';
            $this->teleponPenerima = $customer->telepon ?? '';
            $this->alamatPengiriman = $customer->alamat ?? '';
            $this->latitude = $customer->latitude;
            $this->longitude = $customer->longitude;
        }

        $this->loadMoreQuickProducts();

        $pendingVoucher = (string) (request()->query('voucher') ?: session('pending_voucher_code', ''));
        if ($pendingVoucher !== '' && ! empty($this->cart)) {
            $this->voucherInput = $pendingVoucher;
            $this->terapkanVoucher();
        }
    }

    public function terapkanVoucher(): void
    {
        $kode = trim($this->voucherInput);
        if ($kode === '') {
            $this->dispatch('alert', ['type' => 'warning', 'message' => 'Masukkan kode voucher terlebih dahulu.']);

            return;
        }

        $customer = auth('customer')->user();
        if (! $customer) {
            $this->dispatch('alert', ['type' => 'warning', 'message' => 'Silakan login terlebih dahulu untuk memakai voucher di Marketplace.']);

            return;
        }

        $items = [];
        $hasTierDiscount = false;
        foreach ($this->cart as $it) {
            $produk = Produk::find($it['produk_id']);
            $qty = (int) ($it['qty'] ?? 1);
            $harga = (float) ($it['harga'] ?? 0);
            $items[] = [
                'produk_id' => (int) $it['produk_id'],
                'kategori_id' => $produk?->kategori_id,
                'subtotal' => round($harga * $qty, 2),
            ];
            if (! empty($it['harga_retail']) && (float) $it['harga_retail'] > $harga) {
                $hasTierDiscount = true;
            }
        }

        $res = app(VoucherService::class)->validateAndCalculate($kode, [
            'kanal' => 'marketplace',
            'cabang_id' => $this->selectedCabangId,
            'pelanggan_id' => $customer->id,
            'items' => $items,
            'subtotal' => (float) $this->subtotal,
            'has_tier_discount' => $hasTierDiscount,
            'has_partai_discount' => $this->diskonPartai > 0,
        ]);

        if (! $res['valid']) {
            $this->dispatch('alert', ['type' => 'error', 'message' => $res['message']]);

            return;
        }

        $this->voucherKodeAktif = $res['code']->kode;
        $this->voucherInput = $res['code']->kode;
        $this->diskonVoucher = (float) $res['nilai_diskon'];
        $this->dispatch('alert', ['type' => 'success', 'message' => $res['message']]);
    }

    public function hapusVoucher(): void
    {
        $this->voucherInput = '';
        $this->voucherKodeAktif = '';
        $this->diskonVoucher = 0.0;
        session()->forget('pending_voucher_code');
    }

    /** Ambil tarif sameday (Gojek/Grab) dari Biteship memakai koordinat cabang asli. */
    public function cariSameday(): void
    {
        $this->validate([
            'kodePosTujuan' => 'required|digits:5',
            'alamatPengiriman' => 'required|string|min:5',
        ]);

        try {
            $biteship = app(BiteshipService::class);
            if (! $biteship->isConfigured()) {
                $this->addError('kodePosTujuan', 'Layanan kurir belum tersedia.');

                return;
            }

            $items = collect($this->cart)->map(fn ($i) => [
                'produk_id' => $i['product_id'],
                'jumlah' => (int) $i['qty'],
            ])->values()->all();

            $origins = $biteship->resolveOrigins($items);
            if ($origins === []) {
                $this->addError('kodePosTujuan', 'Tidak ada cabang dengan koordinat & stok mencukupi untuk seluruh item.');

                return;
            }

            $produkById = Produk::whereIn('id', collect($items)->pluck('produk_id')->unique()->all())
                ->get()->keyBy('id');
            $biteshipItems = collect($items)->map(function ($it) use ($produkById) {
                $produk = $produkById->get($it['produk_id']);

                return [
                    'name' => $produk?->nama ?? 'Sparepart',
                    'description' => $produk?->kategori ?? 'Sparepart',
                    'value' => (int) round($produk?->harga_jual_retail ?? 0),
                    'length' => 15, 'width' => 10, 'height' => 3,
                    'weight' => 200,
                    'quantity' => (int) $it['jumlah'],
                ];
            })->values()->all();

            $rates = $biteship->getRates($origins, $this->kodePosTujuan, $biteshipItems, 'gojek,grab');

            $this->samedayRates = collect($rates)->map(fn ($r) => [
                'kunci' => ($r['kurir'] ?? '').'|'.($r['layanan'] ?? ''),
                'kurir' => $r['kurir'] ?? '',
                'layanan' => $r['layanan'] ?? '',
                'deskripsi' => $r['deskripsi'] ?? '',
                'durasi' => $r['durasi'] ?? '',
                'harga' => (float) ($r['harga'] ?? 0),
            ])->values()->all();
            $this->samedayDicari = true;
            $this->samedayPilihan = null;
        } catch (\Throwable $e) {
            $pesan = $e->getMessage();
            if (stripos($pesan, 'top up') !== false || stripos($pesan, 'charged') !== false) {
                $pesan = 'saldo Biteship perlu di-top up';
            }
            $this->addError('kodePosTujuan', 'Gagal mengambil tarif: '.$pesan);
        }
    }

    /** Ambil tarif reguler (JNE/J&T/TIKI/SiCepat) agar total checkout tidak 0. */
    public function cariReguler(): void
    {
        $this->validate([
            'kodePosTujuan' => 'required|digits:5',
            'alamatPengiriman' => 'required|string|min:5',
        ]);

        try {
            $biteship = app(BiteshipService::class);
            if (! $biteship->isConfigured()) {
                $this->addError('kodePosTujuan', 'Layanan kurir belum tersedia.');

                return;
            }

            $items = collect($this->cart)->map(fn ($i) => [
                'produk_id' => $i['product_id'],
                'jumlah' => (int) $i['qty'],
            ])->values()->all();

            $origins = $biteship->resolveOrigins($items);
            if ($origins === []) {
                $this->addError('kodePosTujuan', 'Tidak ada cabang dengan koordinat & stok mencukupi untuk seluruh item.');

                return;
            }

            $produkById = Produk::whereIn('id', collect($items)->pluck('produk_id')->unique()->all())
                ->get()->keyBy('id');
            $biteshipItems = collect($items)->map(function ($it) use ($produkById) {
                $produk = $produkById->get($it['produk_id']);

                return [
                    'name' => $produk?->nama ?? 'Sparepart',
                    'description' => $produk?->kategori ?? 'Sparepart',
                    'value' => (int) round($produk?->harga_jual_retail ?? 0),
                    'length' => 15, 'width' => 10, 'height' => 3,
                    'weight' => 200,
                    'quantity' => (int) $it['jumlah'],
                ];
            })->values()->all();

            $rates = $biteship->getRates($origins, $this->kodePosTujuan, $biteshipItems, 'jne,jnt,tiki,siacourier');

            $this->regulerRates = collect($rates)->map(fn ($r) => [
                'kunci' => ($r['kurir'] ?? '').'|'.($r['layanan'] ?? ''),
                'kurir' => $r['kurir'] ?? '',
                'layanan' => $r['layanan'] ?? '',
                'deskripsi' => $r['deskripsi'] ?? '',
                'durasi' => $r['durasi'] ?? '',
                'harga' => (float) ($r['harga'] ?? 0),
            ])->values()->all();
            $this->regulerDicari = true;
            $this->regulerPilihan = null;
        } catch (\Throwable $e) {
            Log::error('Gagal mengambil tarif reguler: '.$e->getMessage());
            $this->addError('kodePosTujuan', 'Gagal mengambil tarif kurir. Silakan coba lagi.');
        }
    }

    public function getCartProperty(): array
    {
        return app(CartService::class)->all();
    }

    public function getSubtotalProperty(): float
    {
        return app(CartService::class)->hitungSubtotal();
    }

    public function getSubtotalRetailProperty(): float
    {
        return app(CartService::class)->hitungSubtotalRetail();
    }

    public function getDiskonTierProperty(): float
    {
        return app(CartService::class)->hitungDiskonTier();
    }

    public function getPotensiKomisiProperty(): float
    {
        return app(CartService::class)->hitungPotensiKomisi();
    }

    public function getPartaiInfoProperty(): array
    {
        return app(CartService::class)->hitungDiskonPartai(auth('customer')->user());
    }

    public function getDiskonPartaiProperty(): float
    {
        return (float) ($this->partaiInfo['diskon_nominal'] ?? 0.0);
    }

    public function getJumlahItemProperty(): int
    {
        return app(CartService::class)->jumlahItem();
    }

    /**
     * Data coret/potongan per item untuk cart & checkout.
     */
    public function getHargaTampilanProperty(): array
    {
        $rows = [];
        foreach ($this->cart as $key => $item) {
            $rows[$key] = HargaTampilan::dariCart($item);
        }

        return $rows;
    }

    public function getPotonganKemasanProperty(): float
    {
        return (float) array_sum(array_map(
            fn (array $row) => $row['is_kemasan'] ? $row['potongan_total'] : 0.0,
            $this->hargaTampilan
        ));
    }

    public function getPotonganMemberProperty(): float
    {
        return (float) array_sum(array_map(
            fn (array $row) => ! $row['is_kemasan'] ? $row['potongan_total'] : 0.0,
            $this->hargaTampilan
        ));
    }

    /**
     * Muat 5 produk cepat berikutnya. Dipanggi wire:init & IntersectionObserver.
     */
    public function loadMoreQuickProducts(): void
    {
        if (! $this->quickHasMore) {
            return;
        }

        $semua = Produk::query()
            ->where('produk.is_active', true)
            ->with(['kategoriRelasi', 'kualitas', 'brand', 'tipeHps'])
            ->withSum('stokItems', 'jumlah')
            ->orderBy('produk.nama')
            ->get()
            ->filter(fn (Produk $p) => (float) ($p->stok_items_sum_jumlah ?? 0) > 0)
            ->values();

        $batch = $semua->slice(count($this->quickProducts), $this->quickLimit);

        foreach ($batch as $p) {
            $this->quickProducts[] = [
                'id' => (int) $p->id,
                'nama' => (string) $p->nama,
                'sku' => (string) ($p->sku ?? ''),
                'gambar' => $p->thumbnail_url ?: $p->gambar,
                'harga' => (float) ($p->harga_jual_retail ?? 0),
                'stok' => (int) ($p->stok_items_sum_jumlah ?? 0),
                'kategori' => $p->kategori ?: ($p->kategoriRelasi?->nama ?? null),
                'kualitas' => $p->kualitas?->nama ?? null,
                'brand' => ($p->brand instanceof Brand ? $p->brand->nama : null) ?? ($p->brand_kompatibel ?? null),
                'kompatibel' => $p->tipeHps->isNotEmpty()
                    ? $p->tipeHps->take(2)->map(fn ($t) => trim((string) $t->merk.' '.(string) $t->model))->implode(', ')
                    : null,
            ];
        }

        $this->quickHasMore = count($this->quickProducts) < $semua->count();
    }

    /**
     * Produk rekomendasi keranjang kosong (maksimal 3, stok tersedia).
     */
    public function getRekomendasiProperty(): array
    {
        return Produk::query()
            ->where('is_active', true)
            ->withSum('stokItems', 'jumlah')
            ->orderBy('produk.nama')
            ->limit(20)
            ->get()
            // Disaring di koleksi, bukan HAVING: SQLite menolak HAVING tanpa
            // GROUP BY (MySQL menerimanya), jadi halaman gagal 500 saat test.
            ->filter(fn (Produk $p) => (float) ($p->stok_items_sum_jumlah ?? 0) > 0)
            ->take(3)
            ->map(fn (Produk $p) => [
                'id' => $p->id,
                'nama' => $p->nama,
                'sku' => $p->sku,
                'gambar' => $p->thumbnail_url ?: $p->gambar,
                'harga' => (float) ($p->harga_jual_retail ?? 0),
            ])
            ->all();
    }

    /**
     * Tambah produk rekomendasi langsung ke keranjang.
     */
    public function tambahRekomendasi(int $produkId): void
    {
        try {
            app(CartService::class)->isi($produkId, null, 1);
            $this->dispatch('cart-updated', count: app(CartService::class)->jumlahItem());
            $this->dispatch('alert', ['type' => 'success', 'message' => 'Produk ditambahkan ke keranjang']);
        } catch (\Throwable $e) {
            Log::error('CartCheckout: '.$e->getMessage());
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Terjadi kendala. Silakan coba lagi.']);
        }
    }

    /**
     * Suggestion pencarian cepat di dalam keranjang.
     */
    #[Computed]
    public function cartSearchSuggestions(): array
    {
        $q = trim($this->cartSearch);
        if (mb_strlen($q) < 2) {
            return [];
        }

        return Produk::query()
            ->where('produk.is_active', true)
            ->withSum('stokItems', 'jumlah')
            ->with(['hargaTier', 'satuanKonversi'])
            ->filterKatalog([
                'search' => $q,
                'auto_relevance' => true,
            ])
            // Disaring di koleksi, bukan HAVING (portabilitas SQLite/MySQL).
            ->limit(30)
            ->get()
            ->filter(fn (Produk $p) => (float) ($p->stok_items_sum_jumlah ?? 0) > 0)
            ->take(6)
            ->map(function (Produk $p) {
                $price = app(PricingService::class)->resolve($p, auth('customer')->user());

                return [
                    'id' => $p->id,
                    'nama' => $p->nama,
                    'sku' => $p->sku,
                    'gambar' => $p->thumbnail_url ?: $p->gambar,
                    'harga' => (float) $price['harga'],
                    'stok' => (int) ($p->stok_items_sum_jumlah ?? 0),
                ];
            })
            ->all();
    }

    /**
     * Tambah produk dari pencarian cepat keranjang.
     */
    public function tambahDariPencarian(int $produkId): void
    {
        try {
            app(CartService::class)->isi($produkId, null, 1);
            $this->dispatch('cart-updated', count: app(CartService::class)->jumlahItem());
            $this->dispatch('alert', ['type' => 'success', 'message' => 'Produk ditambahkan ke keranjang']);
            $this->cartSearch = '';
        } catch (\Throwable $e) {
            Log::error('CartCheckout: '.$e->getMessage());
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Terjadi kendala. Silakan coba lagi.']);
        }
    }

    public function getCabangsProperty()
    {
        return Cabang::where('is_active', true)->get();
    }

    public function updateQty(string $key, int|string $qty)
    {
        $qty = max(1, (int) $qty);
        app(CartService::class)->updateQty($key, $qty);
        $this->dispatch('cart-updated', count: app(CartService::class)->jumlahItem());
    }

    public ?string $lastRemovedKey = null;

    public ?array $lastRemovedItem = null;

    public function hapus(string $key)
    {
        $cart = app(CartService::class)->all();
        if (! isset($cart[$key])) {
            return;
        }

        $this->lastRemovedKey = $key;
        $this->lastRemovedItem = $cart[$key];
        app(CartService::class)->hapus($key);
        $this->dispatch('cart-updated', count: app(CartService::class)->jumlahItem());
        $this->dispatch('cart-removed', [
            'key' => $key,
            'nama' => $cart[$key]['name'] ?? 'Produk',
            'message' => 'Produk dihapus dari keranjang',
        ]);
    }

    #[On('undoHapus')]
    public function undoHapus(): void
    {
        if (! $this->lastRemovedKey || ! $this->lastRemovedItem) {
            return;
        }

        $item = $this->lastRemovedItem;
        try {
            app(CartService::class)->isi(
                (int) ($item['product_id'] ?? 0),
                $item['variant_id'] ?? null,
                (int) ($item['qty'] ?? 1),
                $item['catatan'] ?? null,
                $item['satuan'] ?? null
            );
            $this->dispatch('cart-updated', count: app(CartService::class)->jumlahItem());
            $this->dispatch('alert', ['type' => 'success', 'message' => 'Produk dikembalikan ke keranjang']);
        } catch (\Throwable $e) {
            Log::error('CartCheckout: '.$e->getMessage());
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Terjadi kendala. Silakan coba lagi.']);
        }

        $this->lastRemovedKey = null;
        $this->lastRemovedItem = null;
    }

    public function lanjutCheckout()
    {
        if (count($this->cart) === 0) {
            $this->dispatch('alert', ['type' => 'warning', 'message' => 'Keranjang kosong']);

            return;
        }

        return redirect()->to('/checkout');
    }

    public function placeOrder()
    {
        $customer = auth('customer')->user();
        if (! $customer) {
            return redirect('/login-pelanggan');
        }

        if (empty($this->cart)) {
            $this->dispatch('alert', ['type' => 'warning', 'message' => 'Keranjang kosong']);

            return;
        }

        $rules = [
            'selectedCabangId' => 'required|exists:cabang,id',
            'metodeAmbil' => 'required|in:ambil_ke_toko,pengiriman,sameday',
            'namaPenerima' => 'nullable|string|max:100',
            'teleponPenerima' => 'nullable|string|max:20',
            'alamatPengiriman' => $this->metodeAmbil !== 'ambil_ke_toko' ? 'required|string|min:5' : 'nullable|string',
            'kodePosTujuan' => in_array($this->metodeAmbil, ['pengiriman', 'sameday'], true) ? 'required|digits:5' : 'nullable|string|max:10',
            'latitude' => 'nullable|numeric|min:-90|max:90',
            'longitude' => 'nullable|numeric|min:-180|max:180',
        ];

        $this->validate($rules, [
            'alamatPengiriman.required' => 'Alamat pengiriman wajib diisi untuk pengiriman kurir.',
            'alamatPengiriman.min' => 'Alamat pengiriman minimal 5 karakter.',
        ]);

        $latitude = ($this->latitude === '' || $this->latitude === null) ? null : (float) $this->latitude;
        $longitude = ($this->longitude === '' || $this->longitude === null) ? null : (float) $this->longitude;
        if (($latitude === null) !== ($longitude === null)) {
            $this->addError('latitude', 'Latitude dan longitude harus diisi berdua, atau keduanya kosong.');

            return;
        }

        $layananSameday = null;
        $layananReguler = null;
        if ($this->metodeAmbil === 'sameday') {
            $layananSameday = collect($this->samedayRates)->firstWhere('kunci', $this->samedayPilihan);
            if (! $layananSameday) {
                $this->addError('samedayPilihan', 'Pilih layanan sameday yang tersedia.');

                return;
            }
        } elseif ($this->metodeAmbil === 'pengiriman') {
            $layananReguler = collect($this->regulerRates)->firstWhere('kunci', $this->regulerPilihan);
            if (! $layananReguler) {
                $this->addError('regulerPilihan', 'Cek tarif lalu pilih layanan kurir yang tersedia.');

                return;
            }
        }

        $items = [];
        foreach ($this->cart as $item) {
            $items[] = [
                'produk_id' => $item['product_id'],
                'sku_variant_id' => $item['variant_id'],
                'jumlah' => $item['qty'],
                'satuan' => $item['satuan'] ?? null,
                'sisa_pcs' => $item['sisa_pcs'] ?? 0,
                'catatan' => $item['catatan'] ?? null,
            ];
        }

        try {
            $shippingData = [
                'nama_penerima' => $this->namaPenerima ?: $customer->nama,
                'telepon_tujuan' => $this->teleponPenerima ?: $customer->telepon,
                'alamat_tujuan' => $this->alamatPengiriman ?: $customer->alamat,
                'kode_pos_tujuan' => $this->kodePosTujuan ?: null,
                'latitude' => $latitude,
                'longitude' => $longitude,
            ];

            if ($layananSameday) {
                $shippingData['kurir'] = $layananSameday['kurir'];
                $shippingData['layanan'] = $layananSameday['layanan'];
                $shippingData['ongkir'] = $layananSameday['harga'];
            } elseif ($layananReguler) {
                $shippingData['kurir'] = $layananReguler['kurir'];
                $shippingData['layanan'] = $layananReguler['layanan'];
                $shippingData['ongkir'] = $layananReguler['harga'];
            }

            $order = app(OrderService::class)->buatOrder(
                $customer,
                $items,
                $this->selectedCabangId,
                $this->metodeAmbil,
                $this->catatan,
                $shippingData,
                $this->voucherKodeAktif ?: null
            );

            // Simpan titik lokasi konsumen untuk transaksi berikutnya bila kolom tersedia.
            if ($latitude !== null && Schema::hasColumns('pelanggan', ['latitude', 'longitude'])) {
                $customer->update(['latitude' => $latitude, 'longitude' => $longitude]);
            }

            app(CartService::class)->kosongkan();
            $this->hapusVoucher();
            $this->dispatch('cart-updated', count: 0);

            $this->orderNo = $order->no_transaksi;
            $this->orderTotal = (float) $order->total_akhir;
            $this->orderSuccess = true;
        } catch (\Exception $e) {
            Log::error('CartCheckout: '.$e->getMessage());
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Terjadi kendala. Silakan coba lagi.']);
        }
    }

    public function getPajakPreviewProperty(): array
    {
        $diskonTotal = $this->diskonPartai + $this->diskonVoucher;
        if (! $this->selectedCabangId) {
            $dpp = max(0.0, $this->subtotal - $diskonTotal);

            return [
                'enabled' => false,
                'ppn_nominal' => 0.0,
                'ppn_percent' => 0.0,
                'dpp' => $dpp,
                'total_akhir' => $dpp,
            ];
        }

        return app(OrderService::class)->previewPajak($this->selectedCabangId, $this->subtotal, $diskonTotal);
    }

    public function render()
    {
        return view('modules.marketplace.livewire.cart-checkout', [
            'mode' => $this->mode,
            'pelanggan' => auth('customer')->user(),
            'cart' => $this->cart,
            'subtotal' => $this->subtotal,
            'subtotalRetail' => $this->subtotalRetail,
            'diskonTier' => $this->diskonTier,
            'potensiKomisi' => $this->potensiKomisi,
            'partaiInfo' => $this->partaiInfo,
            'diskonPartai' => $this->diskonPartai,
            'voucherKodeAktif' => $this->voucherKodeAktif,
            'diskonVoucher' => $this->diskonVoucher,
            'pajakPreview' => $this->pajakPreview,
            'jumlahItem' => $this->jumlahItem,
            'rekomendasi' => $this->rekomendasi,
            'quickProducts' => $this->quickProducts,
            'quickHasMore' => $this->quickHasMore,
            'cartSearchSuggestions' => $this->cartSearchSuggestions,
            'hargaTampilan' => $this->hargaTampilan,
            'potonganKemasan' => $this->potonganKemasan,
            'potonganMember' => $this->potonganMember,
            'cabangs' => $this->cabangs,
            'riwayatOrders' => $this->orderSuccess ? collect() : Transaksi::where('pelanggan_id', auth('customer')->id())
                ->where('sumber', 'marketplace')
                ->latest()->take(5)->get(),
        ])->layout('layouts.marketplace', ['title' => $this->mode === 'checkout' ? 'Checkout' : 'Keranjang']);
    }
}
