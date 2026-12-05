<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $retur['no_return'] }} — {{ $item['produk'] }} | Detail Retur</title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Arial,sans-serif;background:#f1f5f9;color:#0f172a;font-size:13px;line-height:1.5}
        .wrap{max-width:920px;margin:0 auto;padding:20px 14px 60px}
        .hero{background:linear-gradient(135deg,#5B4FE9,#7c3aed);color:#fff;border-radius:14px;padding:18px 20px;box-shadow:0 8px 24px rgba(91,79,233,.2)}
        .hero h1{margin:0 0 4px;font-size:19px}
        .hero .sub{opacity:.85;font-size:12px}
        .badges{display:flex;flex-wrap:wrap;gap:6px;margin-top:12px}
        .badge{background:rgba(255,255,255,.18);border:1px solid rgba(255,255,255,.28);border-radius:999px;padding:4px 10px;font-size:11px;font-weight:700}
        .warn{background:#dc2626;border-color:#b91c1c}
        .card{background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:16px 18px;margin-top:14px;box-shadow:0 2px 10px rgba(15,23,42,.04)}
        .card h2{font-size:13px;text-transform:uppercase;letter-spacing:.06em;color:#5B4FE9;margin:0 0 12px;border-bottom:1px solid #eef2ff;padding-bottom:8px}
        .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px 18px}
        .row{min-width:0}
        .k{color:#64748b;font-size:10px;text-transform:uppercase;letter-spacing:.04em;display:block}
        .v{font-weight:600;word-break:break-word}
        .muted{color:#64748b;font-weight:400}
        .photos{display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:10px}
        .photos a{display:block;border:1px solid #e2e8f0;border-radius:8px;overflow:hidden;background:#f8fafc}
        .photos img{width:100%;height:120px;object-fit:cover;display:block}
        .photos span{display:block;padding:6px;font-size:10px;color:#475569;word-break:break-all}
        table{width:100%;border-collapse:collapse;font-size:12px}
        th,td{text-align:left;padding:7px 8px;border-bottom:1px solid #eef2f7;vertical-align:top}
        th{color:#64748b;font-size:10px;text-transform:uppercase}
        .toolbar{display:flex;flex-wrap:wrap;gap:8px;margin-top:14px}
        .btn{display:inline-block;padding:9px 14px;border-radius:9px;background:#5B4FE9;color:#fff;text-decoration:none;font-weight:700;font-size:12px}
        .btn.secondary{background:#e2e8f0;color:#0f172a}
        .foot{color:#64748b;font-size:11px;text-align:center;margin-top:24px}
        @media print{.toolbar{display:none}body{background:#fff}.card{box-shadow:none}}
    </style>
</head>
<body>
<div class="wrap">
    <div class="hero">
        <h1>{{ $retur['no_return'] }} · {{ $item['produk'] }}</h1>
        <div class="sub">Detail barang retur konsumen — data bisa dibagikan ke supplier untuk proses retur pembelian.</div>
        <div class="badges">
            <span class="badge">{{ $retur['no_return'] }}</span>
            <span class="badge">{{ str_replace('_', ' ', strtoupper($retur['tipe_penyelesaian'])) }}</span>
            <span class="badge warn">{{ strtoupper($item['kondisi_barang']) }}</span>
            <span class="badge warn">{{ strtoupper((string) $item['status_karantina']) }} — TIDAK DIJUAL</span>
        </div>
    </div>

    <div class="toolbar">
        <a class="btn" href="{{ route('retur.label.print', $token) }}" target="_blank" rel="noopener">🖨️ Cetak Label 33×15</a>
        <button class="btn secondary" type="button" onclick="window.print()">🖨️ Cetak Halaman Detail</button>
        <a class="btn secondary" href="{{ url('/app/pos/retur') }}">← Kembali ke Retur</a>
    </div>

    <div class="card">
        <h2>Identitas Barang</h2>
        <div class="grid">
            <div class="row"><span class="k">Produk</span><span class="v">{{ $item['produk'] }}</span></div>
            <div class="row"><span class="k">Kode Produk</span><span class="v">{{ $item['kode_produk'] }}</span></div>
            <div class="row"><span class="k">Barcode</span><span class="v">{{ $item['barcode_produk'] }}</span></div>
            <div class="row"><span class="k">SKU / Varian</span><span class="v">{{ $item['sku'] }}</span></div>
            <div class="row"><span class="k">Qty Retur</span><span class="v">{{ $item['jumlah'] }} {{ $item['satuan'] }}</span></div>
            <div class="row"><span class="k">Konversi</span><span class="v">{{ $item['konversi'] }}</span></div>
            <div class="row"><span class="k">Kondisi Fisik</span><span class="v" style="color:#dc2626">{{ $item['kondisi_barang'] }}</span></div>
            <div class="row"><span class="k">Status Karantina</span><span class="v" style="color:#dc2626">{{ strtoupper((string) $item['status_karantina']) }}</span></div>
            <div class="row"><span class="k">Alasan per Item</span><span class="v">{{ $item['alasan'] ?: '-' }}</span></div>
            <div class="row"><span class="k">Serial Number</span><span class="v">{{ $item['nomor_seri'] ? implode(', ', $item['nomor_seri']) : '-' }}</span></div>
            <div class="row"><span class="k">Item ID / Sync UUID</span><span class="v muted">#{{ $item['id'] }} · {{ $item['sync_uuid'] ?: '-' }}</span></div>
            <div class="row"><span class="k">Dibuat / Diupdate</span><span class="v muted">{{ $item['dibuat'] }} / {{ $item['diupdate'] }}</span></div>
        </div>
    </div>

    <div class="card">
        <h2>Lokasi &amp; Tujuan Supplier</h2>
        <div class="grid">
            <div class="row"><span class="k">Gudang</span><span class="v">{{ $item['gudang'] }} ({{ $item['gudang_kode'] }})</span></div>
            <div class="row"><span class="k">Rak</span><span class="v">{{ $item['rak'] }}</span></div>
            <div class="row"><span class="k">Supplier Asal</span><span class="v">{{ $item['supplier'] }}</span></div>
            <div class="row"><span class="k">Retur ke Supplier</span><span class="v">{{ $item['return_pembelian'] }}</span></div>
            <div class="row"><span class="k">Cabang</span><span class="v">{{ $retur['cabang'] }}</span></div>
            <div class="row"><span class="k">Kasir / User</span><span class="v">{{ $retur['kasir'] }}</span></div>
        </div>
    </div>

    <div class="card">
        <h2>Dokumen Retur</h2>
        <div class="grid">
            <div class="row"><span class="k">No. Retur</span><span class="v">{{ $retur['no_return'] }}</span></div>
            <div class="row"><span class="k">Faktur Asal</span><span class="v">{{ $retur['no_transaksi_asal'] }}</span></div>
            <div class="row"><span class="k">Faktur Tukar</span><span class="v">{{ $retur['no_transaksi_tukar'] }}</span></div>
            <div class="row"><span class="k">Tanggal</span><span class="v">{{ $retur['tanggal'] }}</span></div>
            <div class="row"><span class="k">Status</span><span class="v">{{ $retur['status'] }}</span></div>
            <div class="row"><span class="k">Penyelesaian</span><span class="v">{{ str_replace('_', ' ', $retur['tipe_penyelesaian']) }}</span></div>
            <div class="row"><span class="k">Metode Pengembalian</span><span class="v">{{ $retur['metode_pengembalian'] }}</span></div>
            <div class="row"><span class="k">Metode Bayar Selisih</span><span class="v">{{ $retur['metode_bayar_selisih'] }}</span></div>
            <div class="row"><span class="k">Nilai Retur</span><span class="v">Rp {{ number_format($retur['jumlah'], 0, ',', '.') }}</span></div>
            <div class="row"><span class="k">Selisih</span><span class="v">Rp {{ number_format($retur['selisih_nominal'], 0, ',', '.') }}</span></div>
            <div class="row"><span class="k">Dibayar / Kembali</span><span class="v">Rp {{ number_format($retur['jumlah_bayar_selisih'], 0, ',', '.') }} / Rp {{ number_format($retur['kembalian_selisih'], 0, ',', '.') }}</span></div>
            <div class="row"><span class="k">Harga Satuan / Subtotal</span><span class="v">Rp {{ number_format($item['harga_satuan'], 0, ',', '.') }} / Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</span></div>
            <div class="row"><span class="k">PPN / HPP</span><span class="v">Rp {{ number_format($item['ppn_nominal'], 0, ',', '.') }} / Rp {{ number_format($item['hpp'], 0, ',', '.') }}</span></div>
            <div class="row"><span class="k">Channel</span><span class="v">{{ $retur['channel'] }}</span></div>
            <div class="row"><span class="k">Pelanggan</span><span class="v">{{ $retur['pelanggan'] }}@if($retur['telepon_pelanggan']) · {{ $retur['telepon_pelanggan'] }}@endif</span></div>
        </div>
        <p style="margin:14px 0 0"><span class="k">Alasan Retur</span><br><span class="v">{{ $retur['alasan'] ?: '-' }}</span></p>
        <p style="margin:10px 0 0"><span class="k">Catatan QC</span><br><span class="v">{{ $retur['catatan_qc'] ?: '-' }}</span></p>
    </div>

    @if($item['tukar_items'])
        <div class="card">
            <h2>Barang Pengganti (Tukar)</h2>
            <table>
                <thead><tr><th>Produk</th><th>Qty</th><th>Harga Satuan</th></tr></thead>
                <tbody>
                @foreach($item['tukar_items'] as $t)
                    <tr>
                        <td>{{ $t['produk'] }}</td>
                        <td>{{ $t['jumlah'] }}</td>
                        <td>Rp {{ number_format($t['harga_satuan'], 0, ',', '.') }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if(! empty($config['show_photos']) && $foto)
        <div class="card">
            <h2>Foto Bukti ({{ count($foto) }})</h2>
            <div class="photos">
                @foreach($foto as $url)
                    <a href="{{ $url }}" target="_blank" rel="noopener">
                        <img src="{{ $url }}" alt="Foto bukti retur {{ $retur['no_return'] }}">
                        <span>{{ basename(parse_url($url, PHP_URL_PATH) ?: 'foto') }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    @if($audit)
        <div class="card">
            <h2>Riwayat Audit</h2>
            <table>
                <thead><tr><th>Waktu</th><th>Keterangan</th></tr></thead>
                <tbody>
                @foreach($audit as $log)
                    <tr><td style="white-space:nowrap">{{ $log['waktu'] }}</td><td>{{ $log['keterangan'] }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="foot">
        Halaman ini dibuat dari label stiker barang retur. Token: <span style="font-family:monospace">{{ $token }}</span><br>
        {{ $config['catatan'] }}
    </div>
</div>
</body>
</html>
