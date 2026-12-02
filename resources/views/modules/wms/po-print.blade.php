@php
    $wmsConfig = app(\App\Modules\Crm\Services\KonfigurasiService::class)->getWmsDocConfig();
    $printHeader = app(\App\Modules\Crm\Services\KonfigurasiService::class)->getPrintHeader();
    $paperSize = request('paper', $wmsConfig['paper_size'] ?? 'a5');
    $orientation = request('orient', $wmsConfig['orientation'] ?? 'portrait');
    $marginMm = (int) request('margin', $wmsConfig['margin_mm'] ?? 8);
    $fontSize = request('font', $wmsConfig['font_size'] ?? '10pt');
    $showKop = (bool) ($wmsConfig['show_kop'] ?? true);
    $showTtd = (bool) ($wmsConfig['show_ttd'] ?? true);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase Order — {{ $po->no_po }}</title>
    <style nonce="{{ request()->attributes->get('csp_nonce') }}">
        @page {
            size: {{ $paperSize }} {{ $orientation }};
            margin: {{ $marginMm }}mm;
        }
        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        body {
            font-family: 'Plus Jakarta Sans', 'Instrument Sans', system-ui, sans-serif;
            font-size: 13px;
            color: #111827;
            background: #f3f4f6;
            margin: 0;
            padding: 12px;
            line-height: 1.45;
        }
        .container {
            width: 100%;
            max-width: {{ $paperSize === 'a5' && $orientation === 'portrait' ? '148mm' : '210mm' }};
            margin: 0 auto;
            background: #ffffff;
            padding: 16px 18px;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #d1d5db;
            padding-bottom: 10px;
            margin-bottom: 12px;
            gap: 12px;
        }
        .brand-title {
            font-size: 18px;
            font-weight: 800;
            line-height: 1.3;
            color: #4338CA;
            letter-spacing: -0.3px;
            margin: 0 0 2px 0;
        }
        .brand-subtitle {
            font-size: 12px;
            color: #4b5563;
            margin: 0;
            line-height: 1.4;
        }
        .doc-title-box {
            text-align: right;
        }
        .doc-title {
            font-size: 17px;
            font-weight: 800;
            color: #111827;
            margin: 0 0 2px 0;
            text-transform: uppercase;
            line-height: 1.3;
        }
        .doc-number {
            font-family: 'JetBrains Mono', monospace;
            font-size: 14px;
            font-weight: 700;
            margin-bottom: 4px;
        }
        .doc-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            background: #e0e7ff;
            color: #3730a3;
            border: 1px solid #c7d2fe;
        }
        .grid-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-bottom: 12px;
        }
        .info-card {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            padding: 8px 10px;
        }
        .info-title {
            margin: 0 0 6px 0;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            color: #4b5563;
            letter-spacing: 0.4px;
            border-bottom: 1px dashed #d1d5db;
            padding-bottom: 3px;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 3px;
            font-size: 12px;
            gap: 6px;
        }
        .info-row:last-child {
            margin-bottom: 0;
        }
        .info-label {
            color: #4b5563;
        }
        .info-value {
            font-weight: 600;
            color: #111827;
            text-align: right;
        }
        .font-mono { font-family: 'JetBrains Mono', monospace; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        th {
            background: #f3f4f6;
            color: #1f2937;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            padding: 6px 8px;
            border-top: 1px solid #d1d5db;
            border-bottom: 1px solid #d1d5db;
            text-align: left;
        }
        td {
            padding: 6px 8px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 12px;
            vertical-align: top;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .tabular { font-variant-numeric: tabular-nums; }
        .total-box {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 14px;
            gap: 10px;
        }
        .notes-card {
            flex: 1;
            background: #fffbeb;
            border: 1px solid #fde68a;
            border-radius: 6px;
            padding: 8px 10px;
            font-size: 12px;
            color: #78350f;
        }
        .total-card {
            width: 230px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            padding: 10px 12px;
            background: #f9fafb;
        }
        .total-row {
            display: flex;
            justify-content: space-between;
            font-size: 13px;
            font-weight: 800;
            color: #111827;
        }
        .signatures {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 10px;
            text-align: center;
            margin-top: 18px;
            page-break-inside: avoid;
        }
        .signature-box {
            padding-top: 42px;
            border-top: 1px dashed #9ca3af;
            font-size: 12px;
            font-weight: 600;
            color: #1f2937;
        }
        .signature-title {
            font-size: 12px;
            color: #4b5563;
            margin-bottom: 28px;
            text-transform: uppercase;
            line-height: 1.3;
        }
        .action-bar {
            position: fixed;
            top: 12px;
            right: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
            background: #0f172a;
            padding: 8px 12px;
            border-radius: 12px;
            border: 1px solid #334155;
            z-index: 999;
            color: #f8fafc;
            font-size: 12px;
        }
        .action-select {
            background: #1e293b;
            color: #f8fafc;
            border: 1px solid #475569;
            padding: 6px 10px;
            min-height: 44px;
            border-radius: 8px;
            font-size: 12px;
            outline: none;
            cursor: pointer;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 12px;
            min-height: 44px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 12px;
            cursor: pointer;
            text-decoration: none;
            border: none;
            transition: background-color 0.15s ease;
        }
        .btn-print { background: #4338CA; color: #ffffff; }
        .btn-print:hover { background: #3730A3; }
        .btn-wa { background: #047857; color: #ffffff; }
        .btn-wa:hover { background: #065f46; }
        .btn-close { background: #334155; color: #f8fafc; }
        .btn-close:hover { background: #475569; }

        @media print {
            body { background: #fff; padding: 0; margin: 0; font-size: {{ $fontSize }}; line-height: 1.35; }
            .container { border: none; padding: 0; max-width: 100% !important; border-radius: 0; }
            .action-bar { display: none !important; }
        }
    </style>
</head>
<body>

<div class="action-bar">
    <div style="font-weight: 600; margin-right: 4px;">Kertas:</div>
    <select class="action-select" onchange="location.href='?paper='+this.value+'&orient={{ $orientation }}&margin={{ $marginMm }}'" aria-label="Ukuran kertas">
        <option value="a5" {{ $paperSize === 'a5' ? 'selected' : '' }}>A5 (Setengah A4)</option>
        <option value="a4" {{ $paperSize === 'a4' ? 'selected' : '' }}>A4 Standar</option>
    </select>
    <select class="action-select" onchange="location.href='?paper={{ $paperSize }}&orient='+this.value+'&margin={{ $marginMm }}'" aria-label="Orientasi kertas">
        <option value="portrait" {{ $orientation === 'portrait' ? 'selected' : '' }}>Potret</option>
        <option value="landscape" {{ $orientation === 'landscape' ? 'selected' : '' }}>Lanskap</option>
    </select>
    @if($po->supplier?->telepon)
        <a href="{{ $po->generateWaPesananUrl() }}" target="_blank" class="btn btn-wa">
            <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
            <span>WA</span>
        </a>
    @endif
    <button type="button" onclick="window.print()" class="btn btn-print">
        <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
        <span>Cetak</span>
    </button>
    <button type="button" onclick="window.close()" class="btn btn-close" aria-label="Tutup">
        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
    </button>
</div>

<div class="container">
    @if($showKop)
        <div class="header">
            <div>
                <div class="brand-title">{{ $po->gudangTujuan?->cabang?->nama ?? ($printHeader['nama_toko'] ?? config('app.name', 'BREMSPACE')) }}</div>
                <p class="brand-subtitle">
                    {{ $printHeader['slogan'] ?? 'Gudang & Distribusi Sparepart Ponsel' }}<br>
                    {{ $po->gudangTujuan?->cabang?->alamat ?? ($printHeader['alamat'] ?? 'Kantor Pusat & Gudang Utama') }}<br>
                    Telp/WA: {{ $po->gudangTujuan?->cabang?->telepon ?? ($printHeader['telepon'] ?? '-') }}
                </p>
            </div>
            <div class="doc-title-box">
                <h1 class="doc-title">Purchase Order</h1>
                <div class="doc-number">{{ $po->no_po }}</div>
                <span class="doc-badge">{{ strtoupper($po->status) }}</span>
            </div>
        </div>
    @endif

    <div class="grid-info">
        <div class="info-card">
            <h2 class="info-title">Tujuan Pesanan (Kepada Supplier)</h2>
            <div class="info-row">
                <span class="info-label">Supplier:</span>
                <span class="info-value">{{ $po->supplier?->nama ?? '-' }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Kontak:</span>
                <span class="info-value">{{ $po->supplier?->kontak ?? '-' }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Telp/WA:</span>
                <span class="info-value font-mono">{{ $po->supplier?->telepon ?? '-' }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Alamat:</span>
                <span class="info-value" style="max-width: 170px; font-size: 12px;">{{ $po->supplier?->alamat ?? '-' }}</span>
            </div>
        </div>

        <div class="info-card">
            <h2 class="info-title">Detail Pengiriman &amp; Syarat</h2>
            <div class="info-row">
                <span class="info-label">Tanggal Order:</span>
                <span class="info-value tabular">{{ $po->created_at ? $po->created_at->format('d/m/Y H:i') : date('d/m/Y') }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Gudang Tujuan:</span>
                <span class="info-value">{{ $po->gudangTujuan?->nama ?? '-' }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Metode Bayar:</span>
                <span class="info-value" style="text-transform: uppercase; color: {{ $po->metode_bayar === 'tunai' ? '#047857' : '#b45309' }};">
                    {{ $po->metode_bayar === 'tunai' ? 'TUNAI LANGSUNG' : 'KREDIT / TEMPO' }}
                </span>
            </div>
            @if($po->metode_bayar === 'kredit')
                <div class="info-row">
                    <span class="info-label">Jatuh Tempo:</span>
                    <span class="info-value tabular">{{ $po->jatuh_tempo ? $po->jatuh_tempo->format('d/m/Y') : '-' }}</span>
                </div>
            @else
                <div class="info-row">
                    <span class="info-label">Jatuh Tempo:</span>
                    <span class="info-value" style="color: #047857;">Tanpa Jatuh Tempo (Tunai/COD)</span>
                </div>
            @endif
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 30px;" class="text-center">No</th>
                <th>Deskripsi Produk &amp; SKU</th>
                <th style="width: 75px;" class="text-center">Jumlah</th>
                <th style="width: 90px;" class="text-right">Harga Satuan</th>
                <th style="width: 100px;" class="text-right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @forelse($po->items as $index => $item)
                <tr>
                    <td class="text-center tabular">{{ $index + 1 }}</td>
                    <td>
                        <div style="font-weight: 700; color: #111827;">{{ $item->produk?->nama ?? '-' }}</div>
                        <div class="font-mono" style="font-size: 12px; color: #4b5563;">
                            SKU: {{ $item->skuVariant?->sku ?? $item->produk?->kode ?? '-' }}
                            @if($item->skuVariant && $item->skuVariant->warna)
                                · {{ $item->skuVariant->warna }}
                            @endif
                        </div>
                    </td>
                    <td class="text-center tabular" style="font-weight: 700;">
                        {{ $item->jumlah }} {{ $item->satuan ?? 'pcs' }}
                    </td>
                    <td class="text-right tabular">
                        Rp {{ number_format($item->harga_beli, 0, ',', '.') }}
                    </td>
                    <td class="text-right tabular" style="font-weight: 700;">
                        Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center" style="padding: 16px; color: #4b5563;">Tidak ada item dalam purchase order ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="total-box">
        <div class="notes-card">
            <strong>Catatan &amp; Ketentuan:</strong><br>
            {{ $po->catatan ?: 'Harap barang dikirim sesuai spesifikasi dan nomor seri/kondisi fisik dicek sebelum serah terima.' }}
            @if($po->metode_bayar === 'tunai')
                <div style="margin-top: 4px; font-weight: 600; color: #047857;">
                    Terverifikasi: Pembayaran dilakukan secara tunai/transfer saat barang tiba &amp; diverifikasi via GRN.
                </div>
            @endif
        </div>
        <div class="total-card">
            <div class="total-row">
                <span>TOTAL:</span>
                <span class="tabular">Rp {{ number_format($po->total, 0, ',', '.') }}</span>
            </div>
            @if($po->metode_bayar === 'tunai')
                <div style="font-size: 12px; color: #047857; font-weight: 600; text-align: right; margin-top: 2px;">
                    Metode: Tunai Langsung
                </div>
            @else
                <div style="font-size: 12px; color: #b45309; font-weight: 600; text-align: right; margin-top: 2px;">
                    Termin Kredit (Utang Dagang)
                </div>
            @endif
        </div>
    </div>

    @if($showTtd)
        <div class="signatures">
            <div>
                <div class="signature-title">Dibuat Oleh</div>
                <div class="signature-box">Staff Purchasing / Admin</div>
            </div>
            <div>
                <div class="signature-title">Disetujui Oleh</div>
                <div class="signature-box">Kepala Cabang / Gudang</div>
            </div>
            <div>
                <div class="signature-title">Diterima &amp; Disetujui</div>
                <div class="signature-box">{{ $po->supplier?->nama ?? 'Supplier' }}</div>
            </div>
        </div>
    @endif
</div>

</body>
</html>
