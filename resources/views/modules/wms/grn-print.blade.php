@php
    $wmsConfig = app(\App\Modules\Crm\Services\KonfigurasiService::class)->getWmsDocConfig();
    $printHeader = app(\App\Modules\Crm\Services\KonfigurasiService::class)->getPrintHeader();
    $paperSize = request('paper', $wmsConfig['paper_size'] ?? 'a5');
    $orientation = request('orient', $wmsConfig['orientation'] ?? 'portrait');
    $marginMm = (int) request('margin', $wmsConfig['margin_mm'] ?? 8);
    $fontSize = request('font', $wmsConfig['font_size'] ?? '10pt');
    $showKop = (bool) ($wmsConfig['show_kop'] ?? true);
    $showTtd = (bool) ($wmsConfig['show_ttd'] ?? true);
    $po = $grn->purchaseOrder;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bukti Penerimaan Barang (GRN) — {{ $grn->no_grn }}</title>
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
            border-bottom: 2px solid #047857;
            padding-bottom: 10px;
            margin-bottom: 12px;
            gap: 12px;
        }
        .brand-title {
            font-size: 18px;
            font-weight: 800;
            line-height: 1.3;
            color: #047857;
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
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #6ee7b7;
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
        .notes-card {
            background: #f0fdf4;
            border: 1px solid #86efac;
            border-radius: 6px;
            padding: 8px 10px;
            font-size: 12px;
            color: #14532d;
            margin-bottom: 14px;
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
        .btn-print { background: #047857; color: #ffffff; }
        .btn-print:hover { background: #065f46; }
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
    <button type="button" onclick="window.print()" class="btn btn-print">
        <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
        <span>Cetak GRN</span>
    </button>
    <button type="button" onclick="window.close()" class="btn btn-close" aria-label="Tutup">
        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
    </button>
</div>

<div class="container">
    @if($showKop)
        <div class="header">
            <div>
                <div class="brand-title">{{ $grn->gudang?->cabang?->nama ?? $po?->gudangTujuan?->cabang?->nama ?? ($printHeader['nama_toko'] ?? config('app.name', 'BREMSPACE')) }}</div>
                <p class="brand-subtitle">
                    {{ $printHeader['slogan'] ?? 'Gudang Logistik & Penerimaan Barang' }}<br>
                    {{ $grn->gudang?->cabang?->alamat ?? ($printHeader['alamat'] ?? 'Kantor Cabang & Gudang Logistik') }}<br>
                    Telp/WA: {{ $grn->gudang?->cabang?->telepon ?? ($printHeader['telepon'] ?? '-') }}
                </p>
            </div>
            <div class="doc-title-box">
                <h1 class="doc-title">Bukti Terima Barang</h1>
                <div class="doc-number">{{ $grn->no_grn }}</div>
                <span class="doc-badge">{{ strtoupper($grn->status) }}</span>
            </div>
        </div>
    @endif

    <div class="grid-info">
        <div class="info-card">
            <h2 class="info-title">Penerimaan &amp; Gudang</h2>
            <div class="info-row">
                <span class="info-label">No. Purchase Order:</span>
                <span class="info-value font-mono">{{ $po?->no_po ?? '-' }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Gudang Tujuan:</span>
                <span class="info-value">{{ $grn->gudang?->nama ?? '-' }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Penerima Gudang:</span>
                <span class="info-value">{{ $grn->user?->name ?? 'Staf Gudang' }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Waktu Terima:</span>
                <span class="info-value tabular">{{ $grn->created_at->format('d/m/Y H:i') }}</span>
            </div>
        </div>

        <div class="info-card">
            <h2 class="info-title">Supplier &amp; Status Pembayaran</h2>
            <div class="info-row">
                <span class="info-label">Supplier Pengirim:</span>
                <span class="info-value">{{ $po?->supplier?->nama ?? '-' }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Metode Pembayaran:</span>
                <span class="info-value" style="color: {{ ($po?->metode_bayar ?? 'kredit') === 'tunai' ? '#047857' : '#b45309' }};">
                    {{ ($po?->metode_bayar ?? 'kredit') === 'tunai' ? 'TUNAI LANGSUNG' : 'KREDIT / TEMPO' }}
                </span>
            </div>
            @if(($po?->metode_bayar ?? 'kredit') === 'tunai')
                <div class="info-row">
                    <span class="info-label">Kas / Bank:</span>
                    <span class="info-value font-mono">{{ $grn->akun_kas_bank ?: ($po?->akun_kas_bank ?: '110-01') }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Dibayar Oleh:</span>
                    <span class="info-value">{{ $grn->dibayar_oleh ?: 'Kasir / Staf' }}</span>
                </div>
            @else
                <div class="info-row">
                    <span class="info-label">Jatuh Tempo:</span>
                    <span class="info-value tabular">{{ $po?->jatuh_tempo ? $po->jatuh_tempo->format('d/m/Y') : '-' }}</span>
                </div>
            @endif
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 30px;" class="text-center">No</th>
                <th>Deskripsi Produk &amp; SKU</th>
                <th style="width: 85px;" class="text-center">Lokasi Rak</th>
                <th style="width: 65px;" class="text-center">Qty PO</th>
                <th style="width: 75px;" class="text-center">Qty Masuk</th>
                <th style="width: 75px;" class="text-center">Kondisi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($grn->item_qty_received ?? [] as $index => $item)
                <tr>
                    <td class="text-center tabular">{{ $index + 1 }}</td>
                    <td>
                        <div style="font-weight: 700; color: #111827;">{{ $item['produk_nama'] ?? ('Produk #'.$item['produk_id']) }}</div>
                        @if(!empty($item['sku']))
                            <div class="font-mono" style="font-size: 12px; color: #4b5563;">SKU: {{ $item['sku'] }}</div>
                        @endif
                    </td>
                    <td class="text-center font-mono">
                        @if(!empty($item['rak_id']))
                            @php $rk = \App\Modules\Wms\Models\Rak::find($item['rak_id']); @endphp
                            {{ $rk ? $rk->kode : 'Rak #'.$item['rak_id'] }}
                        @else
                            -
                        @endif
                    </td>
                    <td class="text-center tabular">{{ $item['qty_po'] ?? '-' }}</td>
                    <td class="text-center tabular" style="font-weight: 700; color: #047857;">
                        {{ $item['qty_received'] ?? 0 }}
                    </td>
                    <td class="text-center">
                        <span style="font-size: 12px; font-weight: 700; text-transform: uppercase; color: {{ ($item['status'] ?? '') === 'lengkap' ? '#047857' : '#b45309' }};">
                            {{ $item['status'] ?? 'lengkap' }}
                        </span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center" style="padding: 16px; color: #4b5563;">Tidak ada rincian item dalam dokumen GRN ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="notes-card">
        <strong>Catatan Penerimaan Gudang:</strong><br>
        {{ $grn->catatan ?: 'Semua fisik barang telah diperiksa dan dicocokkan dengan surat jalan serta di-input ke stok gudang.' }}
        @if(($po?->metode_bayar ?? 'kredit') === 'tunai')
            <div style="margin-top: 4px; font-weight: 600;">
                Terverifikasi: Pembayaran tunai diselesaikan via kas {{ $grn->akun_kas_bank ?: '110-01' }} oleh {{ $grn->dibayar_oleh ?: 'Kasir' }}.
            </div>
        @endif
    </div>

    @if($showTtd)
        <div class="signatures">
            <div>
                <div class="signature-title">Petugas Penerima</div>
                <div class="signature-box">{{ $grn->user?->name ?? 'Staff Gudang' }}</div>
            </div>
            <div>
                <div class="signature-title">Mengetahui Kepala Cabang</div>
                <div class="signature-box">Kepala Cabang / Spv</div>
            </div>
            <div>
                <div class="signature-title">Kurir / Pengantar Supplier</div>
                <div class="signature-box">Nama Jelas &amp; Tanda Tangan</div>
            </div>
        </div>
    @endif
</div>

</body>
</html>
