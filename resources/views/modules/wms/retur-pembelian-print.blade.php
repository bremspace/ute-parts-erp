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
    <title>Surat Pengantar Retur Pembelian — {{ $retur->no_return }}</title>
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
            font-size: 20px;
            font-weight: 800;
            color: #b91c1c;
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
            font-size: 16px;
            font-weight: 800;
            color: #111827;
            margin: 0 0 2px 0;
            text-transform: uppercase;
            line-height: 1.3;
        }
        .doc-number {
            font-size: 13px;
            font-weight: 700;
            font-family: 'JetBrains Mono', monospace;
            color: #b91c1c;
        }
        .meta-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-bottom: 12px;
            font-size: 12px;
        }
        .meta-card {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            padding: 8px 10px;
        }
        .meta-card-title {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #4b5563;
            margin-bottom: 5px;
            border-bottom: 1px dashed #d1d5db;
            padding-bottom: 3px;
        }
        .meta-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 3px;
            gap: 6px;
        }
        .meta-label {
            color: #4b5563;
        }
        .meta-val {
            font-weight: 600;
            color: #111827;
            text-align: right;
        }
        table.items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            font-size: 12px;
        }
        table.items-table th {
            background: #f3f4f6;
            color: #1f2937;
            font-weight: 700;
            text-align: left;
            padding: 6px 8px;
            border-top: 1px solid #d1d5db;
            border-bottom: 1px solid #d1d5db;
            font-size: 12px;
            text-transform: uppercase;
            line-height: 1.3;
        }
        table.items-table td {
            padding: 6px 8px;
            border-bottom: 1px solid #e5e7eb;
            vertical-align: top;
        }
        table.items-table tr:last-child td {
            border-bottom: 2px solid #d1d5db;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .font-mono { font-family: 'JetBrains Mono', monospace; }
        .tabular-nums { font-variant-numeric: tabular-nums; }
        .summary-box {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 14px;
            gap: 12px;
            font-size: 12px;
        }
        .notes-box {
            width: 58%;
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-radius: 6px;
            padding: 8px 10px;
            font-size: 12px;
        }
        .notes-title {
            font-weight: 700;
            color: #991b1b;
            margin-bottom: 2px;
        }
        .notes-content {
            color: #7f1d1d;
            white-space: pre-line;
        }
        .totals-table {
            width: 38%;
            font-size: 12px;
        }
        .totals-row {
            display: flex;
            justify-content: space-between;
            padding: 4px 0;
            border-bottom: 1px dashed #d1d5db;
        }
        .totals-row.grand {
            border-top: 2px solid #111827;
            border-bottom: 2px solid #111827;
            font-size: 13px;
            font-weight: 800;
            color: #b91c1c;
            margin-top: 4px;
            padding: 6px 0;
        }
        .signatures {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-top: 18px;
            text-align: center;
            font-size: 12px;
            page-break-inside: avoid;
        }
        .sig-box {
            border: 1px dashed #d1d5db;
            border-radius: 4px;
            padding: 6px 4px 4px 4px;
            background: #fafafa;
        }
        .sig-role {
            font-weight: 700;
            color: #374151;
            margin-bottom: 40px;
        }
        .sig-name {
            font-weight: 700;
            color: #111827;
            border-top: 1px solid #9ca3af;
            padding-top: 3px;
            margin: 0 8px;
        }
        .sig-date {
            font-size: 12px;
            color: #4b5563;
            margin-top: 2px;
        }
        .print-btn-bar {
            position: fixed;
            top: 12px;
            right: 12px;
            display: flex;
            gap: 8px;
            z-index: 1000;
        }
        .btn-print {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            min-height: 44px;
            background: #b91c1c;
            color: #ffffff;
            border: none;
            padding: 8px 14px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
        }
        .btn-print:hover { background: #991b1b; }
        .btn-close {
            min-height: 44px;
            background: #334155;
            color: #ffffff;
            border: none;
            padding: 8px 14px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
        }
        .btn-close:hover { background: #1e293b; }
        @media print {
            body {
                background: #fff;
                padding: 0;
                font-size: {{ $fontSize }};
                line-height: 1.35;
            }
            .container {
                border: none;
                padding: 0;
                width: 100%;
                max-width: 100%;
            }
            .print-btn-bar {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="print-btn-bar">
        <button type="button" class="btn-print" onclick="window.print()">
            <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
            <span>Cetak Surat Jalan Retur</span>
        </button>
        <button type="button" class="btn-close" onclick="window.close()">Tutup</button>
    </div>

    <div class="container">
        @if($showKop)
            <div class="header">
                <div>
                    <h1 class="brand-title">{{ $printHeader['nama_toko'] ?? config('app.name', 'BREMSPACE') }}</h1>
                    <p class="brand-subtitle">
                        {{ $printHeader['alamat'] ?? 'Pusat Sparepart & Layanan Gadget Terpercaya' }}<br>
                        Telp: {{ $printHeader['telepon'] ?? '-' }}
                    </p>
                </div>
                <div class="doc-title-box">
                    <div class="doc-title">Surat Pengantar Retur Supplier</div>
                    <div class="doc-number">{{ $retur->no_return }}</div>
                    <div style="font-size: 12px; color: #4b5563; margin-top: 2px;">
                        Status: <strong style="text-transform: uppercase; color: {{ $retur->status === 'selesai' ? '#047857' : ($retur->status === 'draft' ? '#b45309' : '#1d4ed8') }}">{{ $retur->status }}</strong>
                    </div>
                </div>
            </div>
        @endif

        <div class="meta-grid">
            <div class="meta-card">
                <div class="meta-card-title">Tujuan Pengembalian (Supplier)</div>
                <div class="meta-row">
                    <span class="meta-label">Nama Vendor:</span>
                    <span class="meta-val">{{ $retur->supplier?->nama ?? '-' }}</span>
                </div>
                <div class="meta-row">
                    <span class="meta-label">PIC / Kontak:</span>
                    <span class="meta-val">{{ $retur->supplier?->kontak ?? '-' }} ({{ $retur->supplier?->telepon ?? '-' }})</span>
                </div>
                <div class="meta-row">
                    <span class="meta-label">Email:</span>
                    <span class="meta-val">{{ $retur->supplier?->email ?? '-' }}</span>
                </div>
                <div class="meta-row">
                    <span class="meta-label">Alamat:</span>
                    <span class="meta-val" style="font-size: 12px; max-width: 60%;">{{ $retur->supplier?->alamat ?? '-' }}</span>
                </div>
            </div>

            <div class="meta-card">
                <div class="meta-card-title">Informasi Pengiriman &amp; Dokumen</div>
                <div class="meta-row">
                    <span class="meta-label">Tanggal Dokumen:</span>
                    <span class="meta-val tabular-nums">{{ \Carbon\Carbon::parse($retur->tanggal ?? now())->isoFormat('D MMMM Y') }}</span>
                </div>
                <div class="meta-row">
                    <span class="meta-label">Gudang Asal:</span>
                    <span class="meta-val">{{ $retur->gudang?->nama ?? 'Gudang Utama' }} ({{ $retur->gudang?->cabang?->nama ?? '-' }})</span>
                </div>
                <div class="meta-row">
                    <span class="meta-label">Opsi Penyelesaian:</span>
                    <span class="meta-val">
                        @if($retur->metode_pengembalian === 'saldo')
                            Deposit Saldo Supplier
                        @elseif($retur->metode_pengembalian === 'utang')
                            Potong Utang Usaha (AP)
                        @elseif($retur->metode_pengembalian === 'kas')
                            Pengembalian Kas / Bank
                        @elseif($retur->metode_pengembalian === 'tukar_unit')
                            Tukar Unit Fisik Baru
                        @else
                            {{ ucfirst((string) $retur->metode_pengembalian) }}
                        @endif
                    </span>
                </div>
                <div class="meta-row">
                    <span class="meta-label">Acuan Klaim:</span>
                    <span class="meta-val">
                        @php
                            $kebijakan = $retur->kebijakan_retur ?: ($retur->supplier?->kebijakan_retur ?: 'faktur_asli');
                        @endphp
                        @if($kebijakan === 'harga_pasar')
                            Harga Pasar Terkini
                        @elseif($kebijakan === 'tukar_unit')
                            Tukar Unit Fisik
                        @else
                            Faktur Asli PO
                        @endif
                    </span>
                </div>
                <div class="meta-row">
                    <span class="meta-label">Dibuat Oleh:</span>
                    <span class="meta-val">{{ $retur->user?->name ?? (auth()->user()?->name ?? 'Staff Gudang') }}</span>
                </div>
            </div>
        </div>

        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 30px;" class="text-center">No</th>
                    <th>Produk / Deskripsi</th>
                    <th style="width: 120px;">Nomor Seri (SN)</th>
                    <th class="text-center" style="width: 55px;">Qty</th>
                    <th class="text-right" style="width: 90px;">Estimasi Satuan</th>
                    <th class="text-right" style="width: 100px;">Subtotal Klaim</th>
                </tr>
            </thead>
            <tbody>
                @forelse($retur->items as $idx => $it)
                    <tr>
                        <td class="text-center tabular-nums">{{ $idx + 1 }}</td>
                        <td>
                            <strong style="color: #111827;">{{ $it->produk?->nama ?? "Produk #{$it->produk_id}" }}</strong>
                            <div class="font-mono" style="font-size: 12px; color: #4b5563;">
                                SKU: {{ $it->produk?->sku ?? $it->produk?->barcode ?? '-' }}
                            </div>
                        </td>
                        <td class="font-mono" style="font-size: 12px; color: #4b5563;">
                            @php
                                $snArr = is_array($it->nomor_seri) ? $it->nomor_seri : (!empty($it->nomor_seri) ? json_decode($it->nomor_seri, true) : []);
                            @endphp
                            {{ !empty($snArr) ? implode(', ', $snArr) : '-' }}
                        </td>
                        <td class="text-center tabular-nums" style="font-weight: 700;">{{ (int) $it->jumlah }}</td>
                        <td class="text-right tabular-nums">
                            Rp {{ number_format($it->harga_beli, 0, ',', '.') }}
                        </td>
                        <td class="text-right tabular-nums" style="font-weight: 700; color: #111827;">
                            Rp {{ number_format($it->subtotal, 0, ',', '.') }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center" style="color: #4b5563; padding: 12px;">Tidak ada item retur.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="summary-box">
            <div class="notes-box">
                <div class="notes-title">Alasan Pengembalian / Kerusakan:</div>
                <div class="notes-content">{{ $retur->alasan ?: 'Retur barang rusak dari garansi toko untuk penggantian/klaim deposit supplier.' }}</div>
                @if($retur->catatan_penyelesaian)
                    <div style="margin-top: 4px; font-weight: 600; color: #374151;">Catatan Pengiriman: {{ $retur->catatan_penyelesaian }}</div>
                @endif
            </div>

            <div class="totals-table">
                <div class="totals-row">
                    <span style="color: #4b5563;">Total Qty:</span>
                    <span style="font-weight: 700;" class="tabular-nums">{{ (int) $retur->items->sum('jumlah') }} unit</span>
                </div>
                @if($retur->nilai_realisasi !== null && (float) $retur->nilai_realisasi > 0)
                    <div class="totals-row">
                        <span style="color: #4b5563;">Nilai Buku Awal:</span>
                        <span class="tabular-nums">Rp {{ number_format($retur->jumlah, 0, ',', '.') }}</span>
                    </div>
                    @if((float) $retur->selisih_klaim != 0)
                        <div class="totals-row">
                            <span style="color: {{ (float) $retur->selisih_klaim < 0 ? '#b91c1c' : '#047857' }};">
                                {{ (float) $retur->selisih_klaim < 0 ? 'Selisih Rugi Klaim:' : 'Selisih Lebih Klaim:' }}
                            </span>
                            <span class="tabular-nums" style="font-weight: 600; color: {{ (float) $retur->selisih_klaim < 0 ? '#b91c1c' : '#047857' }};">
                                {{ (float) $retur->selisih_klaim < 0 ? '-' : '+' }}Rp {{ number_format(abs((float) $retur->selisih_klaim), 0, ',', '.') }}
                            </span>
                        </div>
                    @endif
                    <div class="totals-row grand">
                        <span>Realisasi Klaim:</span>
                        <span class="tabular-nums">Rp {{ number_format($retur->nilai_realisasi, 0, ',', '.') }}</span>
                    </div>
                @else
                    <div class="totals-row grand">
                        <span>Estimasi Klaim:</span>
                        <span class="tabular-nums">Rp {{ number_format($retur->jumlah, 0, ',', '.') }}</span>
                    </div>
                @endif
            </div>
        </div>

        @if($showTtd)
            <div class="signatures">
                <div class="sig-box">
                    <div class="sig-role">Pengirim / Bag. Gudang</div>
                    <div class="sig-name">{{ $retur->user?->name ?? 'Staff Gudang' }}</div>
                    <div class="sig-date">Tgl: {{ \Carbon\Carbon::parse($retur->tanggal)->format('d/m/Y') }}</div>
                </div>
                <div class="sig-box">
                    <div class="sig-role">Kurir / Driver / Ekspedisi</div>
                    <div class="sig-name">( ..................................... )</div>
                    <div class="sig-date">No. Kend / Resi: ______________</div>
                </div>
                <div class="sig-box">
                    <div class="sig-role">Diterima Pihak Supplier</div>
                    <div class="sig-name">( ..................................... )</div>
                    <div class="sig-date">Tgl &amp; Cap: _______________</div>
                </div>
            </div>
        @endif
    </div>

    @if(request('autoprint'))
        <script nonce="{{ request()->attributes->get('csp_nonce') }}">
            window.addEventListener('load', function() {
                window.print();
            });
        </script>
    @endif
</body>
</html>
