<?php

namespace App\Modules\Omnichannel\Services;

use App\Modules\Akunting\Models\AkunCOA;
use App\Modules\Akunting\Models\JurnalAkuntansi;
use App\Modules\Akunting\Services\JurnalService;
use App\Modules\Akunting\Services\PajakService;
use App\Modules\Marketplace\Models\Pengiriman;
use App\Modules\Omnichannel\Adapters\ShopeeAdapter;
use App\Modules\Omnichannel\Contracts\ChannelAdapterInterface;
use App\Modules\Omnichannel\Jobs\PushStockToChannelJob;
use App\Modules\Omnichannel\Models\Channel;
use App\Modules\Omnichannel\Models\ChannelOrder;
use App\Modules\Omnichannel\Models\ChannelProductMapping;
use App\Modules\Pos\Models\Transaksi;
use App\Modules\Rbac\Models\Cabang;
use App\Modules\Sync\Observers\OrderOnlinePaidSyncObserver;
use App\Modules\Wms\Models\StockMutationLog;
use App\Modules\Wms\Models\StokItem;
use App\Modules\Wms\Services\StokDeductionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Orkestrasi sinkronisasi channel (PRD §4.10):
 * - pushStok: gudang sumber per mapping → debounce per SKU (dipanggil dari event StokItem berubah)
 * - pullOrders: webhook/polling → ChannelOrder → Transaksi lokal + potong stok
 */
class ChannelSyncService
{
    /** @var array<string, ChannelAdapterInterface> cache adapter per platform */
    private array $adapters = [];

    public function __construct()
    {
        $this->adapters['shopee'] = new ShopeeAdapter;
        // Fase 2: tokopedia, blibli, tiktok, lazada — implement interface yang sama
    }

    public function adapterFor(string $platform): ?ChannelAdapterInterface
    {
        return $this->adapters[$platform] ?? null;
    }

    /**
     * Dispatch queue job untuk sinkronisasi stok ke channel (debounced per produk).
     */
    public function dispatchSyncStok(int $produkId, ?int $skuVariantId = null): void
    {
        $hasActiveMapping = ChannelProductMapping::where('produk_id', $produkId)
            ->where('status', 'tersinkron')
            ->whereHas('channel', fn ($q) => $q->where('status', 'terhubung')->where('is_active', true))
            ->exists();

        if (! $hasActiveMapping) {
            return;
        }

        if (app()->environment('testing')) {
            $this->syncStokSemuaChannel($produkId, $skuVariantId);

            return;
        }

        PushStockToChannelJob::dispatch($produkId, $skuVariantId);
    }

    /**
     * Push stok semua mapping yang terkait produk — serialized per SKU (anti oversell race).
     */
    public function syncStokSemuaChannel(int $produkId, ?int $skuVariantId = null): void
    {
        $query = ChannelProductMapping::with('channel')
            ->where('produk_id', $produkId)
            ->where('status', 'tersinkron');

        if ($skuVariantId !== null) {
            $query->where(function ($q) use ($skuVariantId) {
                $q->whereNull('sku_variant_id')
                    ->orWhere('sku_variant_id', $skuVariantId);
            });
        }

        $mappings = $query->get();

        foreach ($mappings as $mapping) {
            if (! $mapping->channel || $mapping->channel->status !== 'terhubung' || ! $mapping->channel_item_id) {
                continue;
            }

            $stok = 0;
            if ($mapping->gudang_id) {
                // [T-26] SOT: stok = delta kumulatif StockMutationLog (urut terjadi_at) per produk+gudang.
                $mutasiQuery = StockMutationLog::where('produk_id', $produkId)
                    ->where('gudang_id', $mapping->gudang_id);

                if ($mapping->sku_variant_id) {
                    $mutasiQuery->where('sku_variant_id', $mapping->sku_variant_id);
                }

                $mutasi = $mutasiQuery->orderBy('terjadi_at')->get();

                $stokQuery = StokItem::where('produk_id', $produkId)
                    ->where('gudang_id', $mapping->gudang_id);

                if ($mapping->sku_variant_id) {
                    $stokQuery->where('sku_variant_id', $mapping->sku_variant_id);
                }

                $stok = $mutasi->isEmpty()
                    ? (int) $stokQuery->sum('jumlah')
                    : (int) $mutasi->sum('delta');
            }

            $adapter = $this->adapterFor($mapping->channel->platform);
            if (! $adapter) {
                continue;
            }

            try {
                $items = [
                    [
                        'item_id' => $mapping->channel_item_id,
                        'model_id' => $mapping->channel_model_id ?: 0,
                        'stock' => max(0, $stok),
                    ],
                ];

                $ok = $adapter->pushStock($mapping->channel->kredensial ?? [], $items);

                $mapping->update([
                    'status' => $ok ? 'tersinkron' : 'error',
                    'error_message' => $ok ? null : 'Push stok ditolak channel',
                ]);

                $mapping->channel->update([
                    'last_sync_at' => now(),
                    'last_sync_status' => $ok ? 'sukses' : 'error',
                ]);
            } catch (\Throwable $e) {
                $mapping->update([
                    'status' => 'error',
                    'error_message' => $e->getMessage(),
                ]);
                $mapping->channel->update(['last_sync_status' => 'error']);
            }
        }
    }

    /**
     * Tarik order dari sebuah channel → proses order & kurangi stok lokal.
     */
    public function pullOrders(Channel $channel, ?int $timeFrom = null, ?int $timeTo = null): int
    {
        $adapter = $this->adapterFor($channel->platform);
        if (! $adapter) {
            throw new \Exception("Adapter untuk platform {$channel->platform} belum tersedia");
        }

        $orders = $adapter->pullOrders($channel->kredensial ?? [], $timeFrom, $timeTo);
        $created = 0;

        DB::transaction(function () use ($channel, $orders, &$created) {
            $guard = $this->orderIdTerproses($channel, $orders);

            foreach ($orders as $order) {
                $orderId = $order['order_sn'] ?? $order['order_id'] ?? null;
                if (! $orderId) {
                    continue;
                }

                if (isset($guard[(string) $orderId])) {
                    continue;
                }

                $this->createChannelOrderFromPayload($channel, $order);
                $guard[(string) $orderId] = true;
                $created++;
            }
        });

        $channel->update(['last_sync_at' => now(), 'last_sync_status' => 'sukses']);

        return $created;
    }

    /**
     * [B-15d] Set order_id channel yang SUDAH pernah diproses (landmine idempotensi).
     * Satu query `whereIn` (di-chunk 500) alih-alih 1 query `exists()` per order.
     *
     * @param  array<int, array<string, mixed>>  $orders
     * @return array<string, true>
     */
    protected function orderIdTerproses(Channel $channel, array $orders): array
    {
        $ids = [];
        foreach ($orders as $order) {
            $orderId = $order['order_sn'] ?? $order['order_id'] ?? null;
            if ($orderId === null || $orderId === '') {
                continue;
            }
            $ids[(string) $orderId] = true;
        }

        if ($ids === []) {
            return [];
        }

        $sudah = [];
        foreach (array_chunk(array_keys($ids), 500) as $chunk) {
            $terdaftar = ChannelOrder::where('channel_id', $channel->id)
                ->whereIn('channel_order_id', $chunk)
                ->pluck('channel_order_id');

            foreach ($terdaftar as $s) {
                $sudah[(string) $s] = true;
            }
        }

        return $sudah;
    }

    /**
     * Buat ChannelOrder baru dari raw payload channel.
     */
    public function createChannelOrderFromPayload(Channel $channel, array $orderPayload): ChannelOrder
    {
        $orderId = (string) ($orderPayload['order_sn'] ?? $orderPayload['order_id'] ?? $orderPayload['data']['order_sn'] ?? '');
        $rawStatus = (string) ($orderPayload['order_status'] ?? $orderPayload['data']['status'] ?? $orderPayload['status'] ?? '');
        $totalAmount = (float) ($orderPayload['total_amount'] ?? $orderPayload['data']['total_amount'] ?? 0);
        $biayaPersen = (float) ($channel->kredensial['biaya_persen'] ?? 5);

        $jenisStatus = match ($rawStatus) {
            'COMPLETED' => 'selesai',
            'CANCELLED', 'IN_CANCEL' => 'batal',
            'READY_TO_SHIP', 'PROCESSED', 'SHIPPED', 'TO_CONFIRM_RECEIVE' => 'diproses',
            default => 'menunggu_pembayaran',
        };

        $channelOrder = ChannelOrder::create([
            'channel_id' => $channel->id,
            'channel_order_id' => $orderId,
            'payload' => $orderPayload,
            'channel_status' => $rawStatus ?: null,
            'status' => $jenisStatus,
            'estimasi_biaya_platform' => round($totalAmount * $biayaPersen / 100, 2),
        ]);

        if (in_array($jenisStatus, ['diproses', 'selesai'], true) && ! empty($orderPayload['item_list'])) {
            $this->potongStokDanBuatTransaksi($channel, $channelOrder);
        }

        if ($channelOrder->status === 'selesai') {
            $this->prosesBiayaAdmin($channelOrder);
        }

        return $channelOrder;
    }

    /**
     * Ingestion order masuk (baik via polling pullOrders maupun webhook).
     */
    public function prosesOrderMasuk(Channel $channel, array $orderPayload): ChannelOrder
    {
        $orderId = (string) ($orderPayload['order_sn'] ?? $orderPayload['order_id'] ?? $orderPayload['data']['order_sn'] ?? '');
        if ($orderId === '') {
            throw new \Exception('order_sn atau order_id wajib ada pada payload order channel.');
        }

        return DB::transaction(function () use ($channel, $orderId, $orderPayload) {
            $existing = ChannelOrder::where('channel_id', $channel->id)
                ->where('channel_order_id', $orderId)
                ->lockForUpdate()
                ->first();

            if (! $existing) {
                return $this->createChannelOrderFromPayload($channel, $orderPayload);
            }

            // Update status existing
            $rawStatus = (string) ($orderPayload['order_status'] ?? $orderPayload['data']['status'] ?? $orderPayload['status'] ?? $existing->channel_status);
            $totalAmount = (float) ($orderPayload['total_amount'] ?? $orderPayload['data']['total_amount'] ?? 0);
            $biayaPersen = (float) ($channel->kredensial['biaya_persen'] ?? 5);

            $jenisStatus = match ($rawStatus) {
                'COMPLETED' => 'selesai',
                'CANCELLED', 'IN_CANCEL' => 'batal',
                'READY_TO_SHIP', 'PROCESSED', 'SHIPPED', 'TO_CONFIRM_RECEIVE' => 'diproses',
                default => $existing->status,
            };

            $existing->channel_status = $rawStatus;
            $existing->payload = array_merge($existing->payload ?? [], $orderPayload);
            if ($totalAmount > 0) {
                $existing->estimasi_biaya_platform = round($totalAmount * $biayaPersen / 100, 2);
            }
            $existing->status = $jenisStatus;
            $existing->save();

            if (in_array($jenisStatus, ['diproses', 'selesai'], true) && ! $existing->transaksi_id && ! empty($existing->payload['item_list'])) {
                $this->potongStokDanBuatTransaksi($channel, $existing);
            }

            if ($existing->status === 'selesai') {
                $this->prosesBiayaAdmin($existing);
            }

            return $existing;
        });
    }

    /**
     * Buat Transaksi lokal dan potong stok gudang untuk order channel.
     * Fail-closed: jika pemotongan stok gagal / stok fisik tidak mencukupi /
     * jurnal penjualan gagal (periode tutup, akun nonaktif, tidak balance),
     * seluruh transaksi DB di-rollback dan status ChannelOrder dialihkan ke
     * 'stok_kurang' — tidak ada stok terpotong / transaksi jadi tanpa jurnal.
     */
    protected function potongStokDanBuatTransaksi(Channel $channel, ChannelOrder $channelOrder): void
    {
        $payload = $channelOrder->payload ?? [];
        $items = $payload['item_list'] ?? [];
        $totalAmount = (float) ($payload['total_amount'] ?? 0);
        $cabangId = $channel->kredensial['cabang_id'] ?? currentCabangId() ?? Cabang::value('id');

        try {
            DB::transaction(function () use ($channel, $channelOrder, $items, $totalAmount, $cabangId, $payload) {
                $itemsDipotong = [];
                $totalHpp = 0.0;

                foreach ($items as $item) {
                    $itemId = $item['item_id'] ?? null;
                    $modelId = $item['model_id'] ?? null;
                    $itemSku = $item['item_sku'] ?? $item['model_sku'] ?? null;
                    $qty = (int) ($item['model_quantity_purchased'] ?? $item['quantity_purchased'] ?? 1);
                    $itemPrice = (float) ($item['model_discounted_price'] ?? $item['item_price'] ?? 0);

                    if ($qty <= 0) {
                        continue;
                    }

                    // Cari mapping produk berdasarkan model_id atau item_id atau SKU
                    $mappingQuery = ChannelProductMapping::where('channel_id', $channel->id);
                    if ($modelId && $modelId !== 0 && $modelId !== '0') {
                        $mappingQuery->where(function ($q) use ($modelId, $itemId) {
                            $q->where('channel_model_id', (string) $modelId)
                                ->orWhere('channel_item_id', (string) $itemId);
                        });
                    } elseif ($itemId) {
                        $mappingQuery->where('channel_item_id', (string) $itemId);
                    } elseif ($itemSku) {
                        $mappingQuery->where('channel_sku', (string) $itemSku);
                    }

                    $mapping = $mappingQuery->first();

                    if (! $mapping || ! $mapping->gudang_id || ! $mapping->produk_id) {
                        throw new \Exception("Mapping produk atau gudang tidak ditemukan untuk item #{$itemId}/{$itemSku}");
                    }

                    // Fail-closed: potong stok wajib berhasil (izinkanNegatif: false)
                    app(StokDeductionService::class)->kurangi(
                        produkId: $mapping->produk_id,
                        skuVariantId: $mapping->sku_variant_id,
                        gudangId: $mapping->gudang_id,
                        qty: $qty,
                        jenis: 'penjualan',
                        referensiTipe: ChannelOrder::class,
                        referensiId: $channelOrder->id,
                        userId: null,
                        catatan: "Order {$channel->nama} #{$channelOrder->channel_order_id}",
                        izinkanNegatif: false
                    );

                    $hpp = (float) ($mapping->produk?->harga_beli ?? 0);
                    $totalHpp += ($hpp * $qty);

                    $itemsDipotong[] = [
                        'produk_id' => $mapping->produk_id,
                        'sku_variant_id' => $mapping->sku_variant_id,
                        'jumlah' => $qty,
                        // [H12] Kontrak satuan: qty channel dalam base unit (pcs),
                        // konversi 1 → qtyDasar = jumlah x konversi konsisten.
                        'satuan' => $mapping->produk?->satuan ?: 'pcs',
                        'konversi' => 1,
                        'harga_satuan' => $itemPrice > 0 ? $itemPrice : (float) ($mapping->produk->harga_jual ?? 0),
                        'diskon_nominal' => 0,
                        'subtotal' => round(($itemPrice > 0 ? $itemPrice : (float) ($mapping->produk->harga_jual ?? 0)) * $qty, 2),
                        'hpp' => $hpp,
                    ];
                }

                // [H12] Pisah DPP/PPN/ongkir (pola DuitkuPaymentProcessor::pisahDppPpn
                // / PajakService): total_amount channel termasuk ongkir; harga
                // marketplace bersifat PPN-inclusive, jadi PPN diekstrak dari
                // nilai barang bila pajak aktif utk cabang (tidak retroaktif —
                // pajak nonaktif → PPN 0, DPP = nilai barang penuh).
                $ongkir = max(0.0, min((float) ($payload['actual_shipping_fee'] ?? 0), $totalAmount));
                $totalBarang = round($totalAmount - $ongkir, 2);
                $pajakService = app(PajakService::class);
                $pajak = $pajakService->hitung($cabangId, $totalBarang, 'inclusive');
                $dpp = round((float) $pajak['dpp'], 2);
                $ppnNominal = round((float) $pajak['ppn_nominal'], 2);

                // Buat record Transaksi lokal setelah semua baris stok berhasil dipotong
                $noTransaksi = 'TRX-CH-'.$channel->id.'-'.$channelOrder->channel_order_id;
                $transaksi = Transaksi::firstOrCreate(
                    ['no_transaksi' => $noTransaksi],
                    [
                        'cabang_id' => $cabangId,
                        'sumber' => 'channel:'.$channel->platform,
                        'subtotal' => $totalBarang,
                        'dpp' => $dpp,
                        'ppn_nominal' => $ppnNominal,
                        'total_akhir' => $totalAmount,
                        'metode_bayar' => $channel->platform ?: 'marketplace',
                        'status' => 'selesai',
                        'catatan' => "Order {$channel->nama} #{$channelOrder->channel_order_id}",
                    ]
                );

                foreach ($itemsDipotong as $it) {
                    $transaksi->items()->create($it);
                }

                // Order channel ikut diproses di node client (offline docker).
                try {
                    app(OrderOnlinePaidSyncObserver::class)->enqueueOrderPaid($transaksi);
                } catch (\Throwable $e) {
                    Log::warning('Gagal mengantrekan order channel ke sync: '.$e->getMessage());
                }

                // Buat record pengiriman jika ada tracking/kurir
                $trackingNo = $payload['tracking_number'] ?? $payload['shipping_carrier_number'] ?? null;
                $carrier = $payload['shipping_carrier'] ?? $channel->nama;
                if ($trackingNo || $carrier) {
                    Pengiriman::firstOrCreate(
                        ['transaksi_id' => $transaksi->id],
                        [
                            'kurir' => $carrier,
                            'layanan' => 'Reguler',
                            'ongkir' => $ongkir,
                            'asal_cabang' => $transaksi->cabang?->nama ?? 'Cabang',
                            'nama_penerima' => $payload['recipient_address']['name'] ?? $payload['buyer_username'] ?? 'Konsumen Channel',
                            'alamat_tujuan' => $payload['recipient_address']['full_address'] ?? '-',
                            'telepon_tujuan' => $payload['recipient_address']['phone'] ?? '-',
                            'tracking_id' => $trackingNo,
                            'status' => 'dikirim',
                        ]
                    );
                }

                // [H12] Jurnal penjualan omnichannel — fail-CLOSED: bila jurnal
                // gagal (periode tutup/akun nonaktif/tidak balance) exception
                // diteruskan ke catch luar → DB::transaction rollback stok +
                // Transaksi. Tidak ada lagi penjualan tercatat tanpa jurnal.
                $akunPiutangChannel = str_contains($channel->platform, 'shopee') ? '120-03' : '120-04';
                $jurnalService = app(JurnalService::class);
                $noJurnal = $jurnalService->generateNoJurnal('channel', $cabangId);

                $lines = [
                    ['akun_kode' => $akunPiutangChannel, 'debit' => $totalAmount, 'kredit' => 0],
                    ['akun_kode' => '410-04', 'debit' => 0, 'kredit' => $dpp],
                ];
                // Titipan ongkir (210-04) — dilepas saat kurir ditagih/dibayar
                // (BiteshipService::catatPembayaranOngkir).
                if ($ongkir > 0) {
                    AkunCOA::firstOrCreate(
                        ['kode' => '210-04'],
                        ['nama' => 'Titipan Ongkir', 'tipe' => 'kewajiban', 'kelompok' => 'utang_lain', 'saldo_normal' => 'kredit', 'is_active' => true]
                    );
                    $lines[] = ['akun_kode' => '210-04', 'debit' => 0, 'kredit' => $ongkir];
                }
                // PPN Keluaran (220-01) — baris kanonik dari PajakService.
                foreach ($pajakService->jurnalLines($ppnNominal, $noJurnal, (int) $cabangId, 0) as $ppnLine) {
                    $lines[] = $ppnLine;
                }
                if ($totalHpp > 0) {
                    $lines[] = ['akun_kode' => '510-02', 'debit' => $totalHpp, 'kredit' => 0];
                    $lines[] = ['akun_kode' => '130-01', 'debit' => 0, 'kredit' => $totalHpp];
                }

                $jurnalService->post(
                    $noJurnal,
                    now(),
                    'channel',
                    $lines,
                    "Jurnal penjualan {$channel->nama} #{$channelOrder->channel_order_id}",
                    $cabangId,
                    null,
                    Transaksi::class,
                    $transaksi->id
                );

                $channelOrder->update(['transaksi_id' => $transaksi->id]);
            });
        } catch (\Throwable $e) {
            Log::error("Fail-closed: Pemrosesan order channel #{$channelOrder->channel_order_id} gagal (stok/jurnal di-rollback) — {$e->getMessage()}");
            $channelOrder->update([
                'status' => 'stok_kurang',
                'catatan' => 'Insiden: '.$e->getMessage(),
            ]);
        }
    }

    /**
     * [T-26] Jurnal beban biaya admin marketplace saat ChannelOrder diproses (status selesai).
     * Jurnal: Debit 520-06 "Beban Biaya Admin Marketplace" / Kredit 120-03 (Shopee) atau 120-04 (Lainnya) Piutang Saldo Channel.
     */
    public function prosesBiayaAdmin(ChannelOrder $order): void
    {
        $sudahAda = JurnalAkuntansi::where('referensi_tipe', 'channel_order')
            ->where('referensi_id', $order->id)
            ->exists();
        if ($sudahAda) {
            return;
        }

        $biaya = round((float) $order->estimasi_biaya_platform, 2);
        if ($biaya <= 0) {
            return;
        }

        $channel = $order->channel;
        $akunPiutangChannel = ($channel && str_contains($channel->platform, 'shopee')) ? '120-03' : '120-04';

        AkunCOA::firstOrCreate(
            ['kode' => '520-06'],
            ['nama' => 'Beban Biaya Admin Marketplace', 'tipe' => 'beban', 'kelompok' => 'biaya_marketplace', 'saldo_normal' => 'debit', 'is_active' => true]
        );
        AkunCOA::firstOrCreate(
            ['kode' => $akunPiutangChannel],
            ['nama' => 'Piutang / Saldo Channel Marketplace', 'tipe' => 'aset', 'kelompok' => 'piutang', 'saldo_normal' => 'debit', 'is_active' => true]
        );

        try {
            $cabangId = $order->payload['cabang_id'] ?? currentCabangId() ?? Cabang::value('id');
            app(JurnalService::class)->post(
                app(JurnalService::class)->generateNoJurnal('channel', $cabangId),
                $order->updated_at ?? now(),
                'channel',
                [
                    ['akun_kode' => '520-06', 'debit' => $biaya, 'kredit' => 0],
                    ['akun_kode' => $akunPiutangChannel, 'debit' => 0, 'kredit' => $biaya],
                ],
                'Biaya admin marketplace '.($order->channel?->nama ?? 'channel').' — order '.$order->channel_order_id,
                $cabangId,
                null,
                'channel_order',
                $order->id
            );
        } catch (\Throwable $e) {
            Log::warning("Jurnal biaya admin channel gagal (order #{$order->id}): {$e->getMessage()}");
        }
    }

    /**
     * [H7] Settlement piutang/saldo channel (120-03 Shopee / 120-04 lainnya)
     * ke bank saat dana pencairan marketplace masuk rekening.
     * Jurnal: Dr 110-02 dana diterima, selisih (kliring − diterima) → 520-06
     * (Dr bila fee tambahan, Cr bila koreksi fee estimasi), Cr akun channel
     * sebesar nominal kliring yang diselesaikan.
     *
     * `nominalKliring` = saldo kliring yang di-clear (untuk channel: neto
     * setelah biaya admin estimasi yang sudah dijurnal prosesBiayaAdmin).
     * Idempoten per referensi pencairan; fail-closed bila jurnal gagal.
     *
     * @return array{kode: string, no_jurnal: string|null}
     */
    public function catatSettlementChannel(Channel $channel, string $referensiPencairan, float $nominalKliring, float $nominalDiterima): array
    {
        $referensiPencairan = trim($referensiPencairan);
        if ($referensiPencairan === '') {
            throw new \Exception('Referensi pencairan settlement wajib diisi.');
        }
        $nominalKliring = round($nominalKliring, 2);
        $nominalDiterima = round($nominalDiterima, 2);
        if ($nominalKliring <= 0) {
            throw new \Exception('Nominal kliring settlement harus > 0.');
        }
        if ($nominalDiterima < 0) {
            throw new \Exception('Nominal diterima settlement tidak boleh negatif.');
        }

        $akunPiutangChannel = str_contains($channel->platform, 'shopee') ? '120-03' : '120-04';
        $cabangId = $channel->kredensial['cabang_id'] ?? currentCabangId() ?? Cabang::value('id');
        $kunci = 'settlement:'.$akunPiutangChannel.':'.$referensiPencairan;
        $deskripsi = "Settlement channel {$channel->nama} {$referensiPencairan}";

        $sudah = JurnalAkuntansi::where('referensi_tipe', 'settlement_channel')
            ->where('deskripsi', $deskripsi)
            ->exists();
        if ($sudah) {
            return ['kode' => 'sudah_diproses', 'no_jurnal' => null];
        }

        foreach ([
            ['kode' => '110-02', 'nama' => 'Bank', 'tipe' => 'aset', 'kelompok' => 'kas', 'saldo_normal' => 'debit'],
            ['kode' => $akunPiutangChannel, 'nama' => 'Piutang / Saldo Channel Marketplace', 'tipe' => 'aset', 'kelompok' => 'piutang', 'saldo_normal' => 'debit'],
            ['kode' => '520-06', 'nama' => 'Beban Biaya Admin Marketplace', 'tipe' => 'beban', 'kelompok' => 'biaya_marketplace', 'saldo_normal' => 'debit'],
        ] as $akun) {
            AkunCOA::firstOrCreate(['kode' => $akun['kode']], $akun + ['is_active' => true]);
        }

        $selisih = round($nominalKliring - $nominalDiterima, 2);
        $lines = [];
        if ($nominalDiterima > 0) {
            $lines[] = ['akun_kode' => '110-02', 'debit' => $nominalDiterima, 'kredit' => 0];
        }
        if ($selisih > 0) {
            $lines[] = ['akun_kode' => '520-06', 'debit' => $selisih, 'kredit' => 0];
        } elseif ($selisih < 0) {
            $lines[] = ['akun_kode' => '520-06', 'debit' => 0, 'kredit' => -$selisih];
        }
        $lines[] = ['akun_kode' => $akunPiutangChannel, 'debit' => 0, 'kredit' => $nominalKliring];

        $jurnalService = app(JurnalService::class);
        $noJurnal = $jurnalService->generateNoJurnal('channel', $cabangId);
        try {
            $jurnalService->post(
                $noJurnal,
                now(),
                'channel',
                $lines,
                $deskripsi,
                $cabangId,
                null,
                'settlement_channel',
                0,
                $kunci
            );
        } catch (\Throwable $e) {
            if (str_contains($e->getMessage(), 'idempotency guard')) {
                return ['kode' => 'sudah_diproses', 'no_jurnal' => null];
            }

            throw $e;
        }

        return ['kode' => 'sukses', 'no_jurnal' => $noJurnal];
    }

    /**
     * Periksa dan refresh access token yang akan kedaluwarsa dalam 1 jam.
     */
    public function refreshExpiredTokens(): int
    {
        $channels = Channel::where('status', 'terhubung')
            ->where('is_active', true)
            ->get();

        $refreshed = 0;
        foreach ($channels as $channel) {
            if (! $channel->shouldRefreshToken(3600)) {
                continue;
            }

            $adapter = $this->adapterFor($channel->platform);
            if (! $adapter) {
                continue;
            }

            try {
                $newTokens = $adapter->refreshAccessToken($channel->kredensial ?? []);
                $kredensial = array_merge($channel->kredensial ?? [], $newTokens);
                $channel->update([
                    'kredensial' => $kredensial,
                    'last_sync_at' => now(),
                    'last_sync_status' => 'sukses',
                ]);
                $refreshed++;
                Log::info("Token channel {$channel->nama} berhasil di-refresh");
            } catch (\Throwable $e) {
                $channel->update(['last_sync_status' => 'error']);
                Log::error("Gagal refresh token channel {$channel->nama}: {$e->getMessage()}");
            }
        }

        return $refreshed;
    }
}
