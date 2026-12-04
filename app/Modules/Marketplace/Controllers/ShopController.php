<?php

namespace App\Modules\Marketplace\Controllers;

use App\Modules\Crm\Models\Pelanggan;
use App\Modules\Marketplace\Services\OrderService;
use App\Modules\Pos\Models\Transaksi;
use App\Modules\Pos\Services\PricingService;
use App\Modules\Servis\Models\TiketServis;
use App\Modules\Wms\Models\Produk;
use App\Modules\Wms\Models\StokItem;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ShopController extends Controller
{
    use ApiResponse;

    public function __construct(
        protected PricingService $pricingService,
        protected OrderService $orderService
    ) {}

    /**
     * Ambil customer aktif (dari guard customer) — null jika guest.
     */
    private function customerAktif(): ?Pelanggan
    {
        $customer = auth('customer')->user();

        return $customer ? $customer->load('tierMembership') : null;
    }

    // [API: SHOP-01] Katalog produk publik
    public function produk(Request $request)
    {
        $search = $request->query('search');
        $kategori = $request->query('kategori');
        $kondisi = $request->query('kondisi');
        $brand = $request->query('brand');
        $hargaMin = $request->query('harga_min');
        $hargaMax = $request->query('harga_max');
        $tersedia = filter_var($request->query('tersedia', true), FILTER_VALIDATE_BOOLEAN);

        $query = Produk::query()
            ->where('is_active', true)
            ->with([
                'skuVariants' => fn ($q) => $q->where('is_active', true),
                'kategoriRelasi',
                'brand',
                'tipeHps',
                'hargaTier',
            ])
            ->withSum('stokItems', 'jumlah')
            ->urutKetersediaanDanTerlaris();

        if ($search) {
            $query->cariPintar($search);
        }
        if ($kategori) {
            if (is_numeric($kategori)) {
                $query->where('kategori_id', (int) $kategori);
            } else {
                $query->where(function ($q) use ($kategori) {
                    $q->where('kategori', $kategori)
                        ->orWhereHas('kategoriRelasi', fn ($kq) => $kq->where('nama', $kategori)->orWhere('slug', $kategori));
                });
            }
        }
        if ($kondisi) {
            $query->where('kondisi', $kondisi);
        }
        if ($brand) {
            $query->where(function ($q) use ($brand) {
                $q->where('brand_kompatibel', $brand)
                    ->orWhereHas('brand', fn ($bq) => $bq->where('nama', $brand));
            });
        }
        if ($hargaMin) {
            $query->where('harga_jual_retail', '>=', (float) $hargaMin);
        }
        if ($hargaMax) {
            $query->where('harga_jual_retail', '<=', (float) $hargaMax);
        }

        $customer = $this->customerAktif();

        $products = $query->paginate(24)->through(function ($p) use ($customer) {
            $pricing = $this->pricingService->resolve($p, $customer);
            $totalStok = (int) ($p->stok_items_sum_jumlah ?? 0);

            return [
                'id' => $p->id,
                'nama' => $p->nama,
                'slug' => $p->slug,
                'kategori' => $p->kategoriRelasi?->nama ?? $p->kategori,
                'kategori_id' => $p->kategori_id,
                'kondisi' => $p->kondisi,
                'brand_kompatibel' => $p->brand_kompatibel,
                'model_kompatibel' => $p->model_kompatibel,
                'gambar' => $p->thumbnail_url ?: $p->gambar,
                'foto_utama' => $p->foto_utama,
                'thumbnail_url' => $p->thumbnail_url,
                'foto' => $p->galeri_foto,
                'harga_retail' => (float) $p->harga_jual_retail,
                'harga_final' => $pricing['harga'],
                'diskon_nominal' => $pricing['diskon_nominal'],
                'alasan_harga' => $pricing['alasan'],
                'tier' => $pricing['tier'],
                'stok_total' => $totalStok,
                'tersedia' => $totalStok > 0,
            ];
        });

        return $this->success($products, 'Katalog produk berhasil dimuat');
    }

    // [API: SHOP-02] Detail produk publik
    public function produkDetail(string $slug)
    {
        $produk = Produk::where('slug', $slug)
            ->where('is_active', true)
            ->with([
                'skuVariants' => fn ($q) => $q->where('is_active', true),
                'kategoriRelasi',
                'brand',
                'kualitas',
                'tipeHps',
                'produkKompatibel',
                'hargaTier',
            ])
            ->firstOrFail();

        $customer = $this->customerAktif();
        $pricing = $this->pricingService->resolve($produk, $customer);

        // Stok per cabang & total & per varian dari 1 query (zero N+1)
        $stokRows = StokItem::with('gudang.cabang')
            ->where('produk_id', $produk->id)
            ->get();

        $stokPerCabang = $stokRows
            ->groupBy(fn ($s) => $s->gudang?->cabang_id)
            ->map(fn ($rows) => [
                'cabang' => $rows->first()->gudang?->cabang?->nama,
                'stok' => $rows->sum('jumlah'),
            ])
            ->values();

        $stokPerVariantMap = $stokRows->whereNotNull('sku_variant_id')->groupBy('sku_variant_id');

        $variants = $produk->skuVariants->map(function ($v) use ($produk, $customer, $stokPerVariantMap) {
            $vp = $this->pricingService->resolve($produk, $customer, $v);

            return [
                'id' => $v->id,
                'sku' => $v->sku,
                'nama_varian' => $v->nama_varian,
                'atribut' => $v->atribut,
                'harga_final' => $vp['harga'],
                'stok' => (int) ($stokPerVariantMap->get($v->id)?->sum('jumlah') ?? 0),
            ];
        });

        return $this->success([
            'produk' => $produk,
            'kategori' => $produk->kategoriRelasi?->nama ?? $produk->kategori,
            'foto_utama' => $produk->foto_utama,
            'thumbnail_url' => $produk->thumbnail_url,
            'galeri_foto' => $produk->galeri_foto,
            'tipe_hp_kompatibel' => $produk->tipeHps->map(fn ($t) => ['id' => $t->id, 'merk' => $t->merk, 'model' => $t->model, 'nama' => $t->nama]),
            'produk_kompatibel' => $produk->produkKompatibel->map(fn ($pk) => ['id' => $pk->id, 'nama' => $pk->nama, 'slug' => $pk->slug, 'harga' => (float) $pk->harga_jual_retail, 'gambar' => $pk->thumbnail_url ?: $pk->gambar, 'catatan' => $pk->pivot?->catatan]),
            'harga' => $pricing,
            'stok_per_cabang' => $stokPerCabang,
            'stok_total' => (int) $stokRows->sum('jumlah'),
            'variants' => $variants,
        ], 'Detail produk berhasil dimuat');
    }

    // Checkout: buat order (guest ditolak — wajib akun, PRD Frontend §6.4)
    public function checkout(Request $request)
    {
        $customer = auth('customer')->user();
        if (! $customer) {
            return $this->error('Silakan login sebagai pelanggan untuk checkout', 401);
        }

        $request->validate([
            'items' => 'required|array|min:1',
            'items.*.produk_id' => 'required|exists:produk,id',
            'items.*.sku_variant_id' => 'nullable|exists:sku_variants,id',
            'items.*.jumlah' => 'required|integer|min:1',
            'items.*.satuan' => 'nullable|string|max:50',
            'cabang_id' => 'required|exists:cabang,id',
            'metode_ambil' => 'required|in:ambil_ke_toko,pengiriman',
            'catatan' => 'nullable|string',
        ]);

        try {
            $order = $this->orderService->buatOrder(
                $customer,
                $request->items,
                (int) $request->cabang_id,
                $request->metode_ambil,
                $request->catatan
            );

            return $this->success([
                'no_transaksi' => $order->no_transaksi,
                'total_akhir' => $order->total_akhir,
                'status' => $order->status,
                'order' => $order->load('items.produk', 'cabang'),
            ], 'Pesanan dibuat — menunggu pembayaran', 201);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 400);
        }
    }

    // [API: ACCOUNT-01] Dashboard pelanggan (riwayat order)
    public function accountOrders(Request $request)
    {
        $customer = auth('customer')->user();
        if (! $customer) {
            return $this->error('Silakan login', 401);
        }

        $orders = Transaksi::with(['items.produk', 'cabang'])
            ->where('pelanggan_id', $customer->id)
            ->latest()
            ->paginate(10);

        return $this->success($orders, 'Riwayat pesanan berhasil dimuat');
    }

    // [API: ACCOUNT-02] Tracking servis publik (by telepon pelanggan auth)
    public function accountServis(Request $request)
    {
        $customer = auth('customer')->user();
        if (! $customer) {
            return $this->error('Silakan login', 401);
        }

        $servis = TiketServis::with(['garansi', 'jenisServis'])
            ->select([
                'id', 'no_tiket', 'pelanggan_id', 'cabang_id', 'jenis_servis_id', 'teknisi_id',
                'jenis_hp', 'seri_hp', 'keluhan', 'status', 'estimasi_biaya', 'status_pembayaran',
                'tanggal_bayar', 'metode_pembayaran', 'token_approval', 'tanggal_terima',
                'tanggal_selesai', 'tanggal_diambil', 'created_at',
            ])
            ->where('pelanggan_id', $customer->id)
            ->latest()
            ->paginate($request->integer('per_page', 20));

        $servis->getCollection()->makeHidden(['kunci_terenkripsi', 'tipe_kunci', 'pola_kunci', 'pin_kunci']);

        return $this->success($servis, 'Riwayat servis berhasil dimuat');
    }

    // Kategori unik untuk filter
    public function kategoriFilter()
    {
        $kategori = Produk::where('is_active', true)
            ->distinct()
            ->orderBy('kategori')
            ->pluck('kategori')
            ->filter()
            ->values();

        return $this->success($kategori, 'Daftar kategori berhasil dimuat');
    }
}
