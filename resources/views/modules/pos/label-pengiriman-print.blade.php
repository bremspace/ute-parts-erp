@php
    $labelConfig = app(\App\Modules\Crm\Services\KonfigurasiService::class)->getLabelPengirimanConfig();
    $printHeader = app(\App\Modules\Crm\Services\KonfigurasiService::class)->getPrintHeader();
    $qrService = app(\App\Modules\Wms\Services\QrCodeService::class);

    $paperSize = request('paper', $labelConfig['paper_size'] ?? '100x150');
    $marginMm = (int) request('margin', $labelConfig['margin_mm'] ?? 5);
    $showSender = (bool) ($labelConfig['show_sender'] ?? true);
    $showItemList = (bool) ($labelConfig['show_item_list'] ?? true);
    $showQrResi = (bool) ($labelConfig['show_qr_resi'] ?? true);
    $showFragile = (bool) ($labelConfig['show_fragile_warning'] ?? true);
    $catatanPengiriman = $labelConfig['catatan_pengiriman'] ?? 'FRAGILE: Barang Elektronik & Sparepart HP. Jangan dibanting.';

    $isPickup = str_contains(strtolower($transaksi->catatan ?? ''), 'ambil_ke_toko');
    $kurir = $isPickup ? 'AMBIL DI TOKO (PICKUP)' : ($transaksi->pengiriman?->kurir ?? 'EKSPEDISI / REGULER');
    $resi = $transaksi->pengiriman?->tracking_id ?? ($transaksi->no_transaksi);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Label Pengiriman — {{ $transaksi->no_transaksi }}</title>
    <style nonce="{{ request()->attributes->get('csp_nonce') }}">
        @page {
            size: {{ $paperSize === '100x150' ? '100mm 150mm' : ($paperSize === '80x100' ? '80mm 100mm' : ($paperSize === '80mm' ? '80mm auto' : '105mm 148mm')) }};
            margin: {{ $marginMm }}mm;
        }
        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        body {
            font-family: 'Instrument Sans', system-ui, -apple-system, sans-serif;
            color: #09090b;
            background: #f4f4f5;
            margin: 0;
            padding: 12px;
            line-height: 1.4;
        }
        .container {
            width: 100%;
            max-width: {{ $paperSize === '100x150' ? '96mm' : ($paperSize === '80x100' ? '78mm' : ($paperSize === '80mm' ? '78mm' : '100mm')) }};
            margin: 0 auto;
            background: #fff;
            padding: 10px;
            border: 2px solid #09090b;
            border-radius: 4px;
            line-height: 1.38;
        }
        .courier-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #09090b;
            padding-bottom: 6px;
            margin-bottom: 6px;
        }
        .courier-badge {
            font-size: 13pt;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: -0.02em;
        }
        .courier-type {
            font-size: 8.5pt;
            font-weight: 700;
            background: #09090b;
            color: #fff;
            padding: 2px 6px;
            border-radius: 3px;
        }
        .resi-box {
            text-align: center;
            border-bottom: 2px dashed #09090b;
            padding-bottom: 8px;
            margin-bottom: 8px;
        }
        .resi-qr {
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .resi-code {
            font-family: 'JetBrains Mono', ui-monospace, monospace;
            font-size: 11pt;
            font-weight: 800;
            margin-top: 4px;
            letter-spacing: 0.06em;
        }
        .resi-trx {
            font-size: 8pt;
            color: #52525b;
        }
        .address-box {
            border-bottom: 1px solid #09090b;
            padding-bottom: 6px;
            margin-bottom: 6px;
            font-size: 9pt;
        }
        .address-title {
            font-size: 8pt;
            font-weight: 800;
            text-transform: uppercase;
            color: #3f3f46;
            margin-bottom: 2px;
        }
        .address-name {
            font-size: 10pt;
            font-weight: 800;
            margin: 2px 0;
        }
        .address-sender-name {
            font-size: 9pt;
            font-weight: 800;
            margin: 2px 0;
        }
        .address-detail {
            margin-top: 2px;
        }
        .items-box {
            font-size: 8.5pt;
            border-bottom: 1px solid #09090b;
            padding-bottom: 6px;
            margin-bottom: 6px;
        }
        .items-list {
            margin: 0;
            padding-left: 16px;
        }
        .summary-row {
            font-size: 8.5pt;
            display: flex;
            justify-content: space-between;
            margin-top: 4px;
        }
        .fragile-box {
            border: 1.5px solid #09090b;
            background: #09090b;
            color: #fff;
            padding: 5px 6px;
            text-align: center;
            font-size: 8pt;
            font-weight: 800;
            text-transform: uppercase;
            margin-top: 6px;
            letter-spacing: 0.04em;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
        }
        .action-bar {
            background: #18181b;
            color: #fff;
            padding: 10px 14px;
            border-radius: 10px;
            margin-bottom: 14px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-size: 13px;
            max-width: 560px;
            margin-left: auto;
            margin-right: auto;
        }
        .btn {
            border: none;
            padding: 8px 14px;
            min-height: 38px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 13px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-print { background: #5b4fe9; color: #fff; }
        .btn-close { background: #3f3f46; color: #fff; }
        .action-select {
            background: #27272a;
            color: #fff;
            border: 1px solid #52525b;
            border-radius: 8px;
            padding: 7px 10px;
            min-height: 38px;
            font-size: 13px;
        }
        @media print {
            body { background: #fff; padding: 0; margin: 0; }
            .container { border: 2px solid #000; box-shadow: none; border-radius: 0; }
            .action-bar { display: none !important; }
        }
    </style>
</head>
<body>

<div class="action-bar">
    <label for="paper-size-select">Kertas:</label>
    <select id="paper-size-select" class="action-select" data-margin="{{ $marginMm }}">
        <option value="100x150" {{ $paperSize === '100x150' ? 'selected' : '' }}>100 x 150 mm (Thermal Ekspedisi)</option>
        <option value="80x100" {{ $paperSize === '80x100' ? 'selected' : '' }}>80 x 100 mm (Label Box)</option>
        <option value="80mm" {{ $paperSize === '80mm' ? 'selected' : '' }}>80 mm Roll Continuous</option>
    </select>
    <button type="button" id="btn-print-label" class="btn btn-print">
        <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
        </svg>
        <span>Cetak Label</span>
    </button>
    <button type="button" id="btn-close-label" class="btn btn-close">
        <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
        </svg>
        <span>Tutup</span>
    </button>
</div>

<div class="container">
    <div class="courier-header">
        <div class="courier-badge">{{ $kurir }}</div>
        <div class="courier-type">{{ $isPickup ? 'SELF-PICKUP' : 'STANDARD PACK' }}</div>
    </div>

    @if($showQrResi && !empty($resi))
        <div class="resi-box">
            <div class="resi-qr">
                {!! $qrService->generateSvg($resi, 75, 0) !!}
            </div>
            <div class="resi-code">{{ $resi }}</div>
            <div class="resi-trx">No. TRX: {{ $transaksi->no_transaksi }}</div>
        </div>
    @endif

    <div class="address-box">
        <div class="address-title">Penerima (Tujuan):</div>
        <div class="address-name">{{ $transaksi->pelanggan?->nama ?? 'Pelanggan Umum' }}</div>
        <div>Telp/WA: <strong>{{ $transaksi->pengiriman?->telepon_tujuan ?? $transaksi->pelanggan?->telepon ?? '-' }}</strong></div>
        <div class="address-detail">{{ $isPickup ? 'Ambil di Toko / Counter Cabang' : ($transaksi->pengiriman?->alamat_tujuan ?? $transaksi->pelanggan?->alamat ?? 'Alamat pengiriman belum diisi') }}</div>
    </div>

    @if($showSender)
        <div class="address-box">
            <div class="address-title">Pengirim:</div>
            <div class="address-sender-name">{{ $transaksi->cabang?->nama ?? ($printHeader['nama_toko'] ?? config('app.name', 'BREMSPACE')) }}</div>
            <div>Telp: {{ $transaksi->cabang?->telepon ?? ($printHeader['telepon'] ?? '-') }}</div>
            <div>{{ $transaksi->cabang?->alamat ?? ($printHeader['alamat'] ?? 'Kantor Pusat') }}</div>
        </div>
    @endif

    @if($showItemList)
        <div class="items-box">
            <div class="address-title">Isi Paket ({{ $transaksi->items->count() }} macam item):</div>
            <ul class="items-list">
                @foreach($transaksi->items as $it)
                    <li>{{ $it->produk?->nama ?? 'Produk' }} <strong>x{{ (int) $it->jumlah }}</strong></li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="summary-row">
        <span>Bayar: <strong>{{ strtoupper($transaksi->metode_bayar ?? 'ONLINE') }}</strong></span>
        <span>Total: <strong>Rp {{ number_format((float) $transaksi->total_akhir, 0, ',', '.') }}</strong></span>
    </div>

    @if($showFragile)
        <div class="fragile-box">
            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            <span>{{ $catatanPengiriman }}</span>
        </div>
    @endif
</div>

<script nonce="{{ request()->attributes->get('csp_nonce') }}">
    document.getElementById('btn-print-label')?.addEventListener('click', () => window.print());
    document.getElementById('btn-close-label')?.addEventListener('click', () => window.close());
    document.getElementById('paper-size-select')?.addEventListener('change', (e) => {
        const margin = e.target.getAttribute('data-margin') || '5';
        window.location.href = '?paper=' + encodeURIComponent(e.target.value) + '&margin=' + encodeURIComponent(margin);
    });
</script>
</body>
</html>
