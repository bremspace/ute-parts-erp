<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Label Retur {{ $retur['no_return'] }}</title>
    @php
        $cfg = $config;
        $qr = app(\App\Modules\Wms\Services\QrCodeService::class)->generateSvg($url_detail, 90, 0);
        $copies = max(1, min(20, (int) ($cfg['copies'] ?? 1)));
    @endphp
    <style>
        *{box-sizing:border-box;margin:0;padding:0;-webkit-print-color-adjust:exact;print-color-adjust:exact}
        @page{size:{{ (float) $cfg['width'] }}mm {{ (float) $cfg['height'] }}mm;margin:0}
        body{font-family:Arial,Helvetica,sans-serif;color:#111;background:#e2e8f0}
        .toolbar{position:sticky;top:0;z-index:9;background:#0f172a;color:#fff;padding:10px 14px;display:flex;gap:10px;align-items:center;font-size:12px}
        .toolbar a,.toolbar button{background:#5B4FE9;color:#fff;border:0;border-radius:8px;padding:7px 12px;font-weight:700;text-decoration:none;cursor:pointer;font-size:12px}
        .toolbar a.sec{background:#334155}
        .sheet{display:flex;flex-wrap:wrap;gap:2mm;justify-content:center;padding:10px}
        .label{
            width:{{ (float) $cfg['width'] }}mm;height:{{ (float) $cfg['height'] }}mm;background:#fff;
            padding:{{ (float) $cfg['margin_top'] }}mm {{ (float) $cfg['margin_right'] }}mm {{ (float) $cfg['margin_bottom'] }}mm {{ (float) $cfg['margin_left'] }}mm;
            display:flex;gap:1.5mm;align-items:center;overflow:hidden;border-radius:1mm;
        }
        .qr{width:12mm;height:12mm;flex:0 0 12mm;display:flex;align-items:center;justify-content:center}
        .qr svg{width:100%;height:100%}
        .info{min-width:0;flex:1;line-height:1.18}
        .title{font-size:6.5px;font-weight:800;color:#b91c1c;letter-spacing:.02em}
        .no{font-size:8px;font-weight:800;word-break:break-all}
        .name{font-size:6.5px;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .meta{font-size:5.8px;color:#334155;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .warn{font-size:5.8px;font-weight:800;color:#b91c1c}
        .foot{font-size:5px;color:#64748b}
        @media print{.toolbar{display:none}body{background:#fff}.sheet{padding:0;gap:0}}
    </style>
</head>
<body>
<div class="toolbar no-print">
    <button type="button" onclick="window.print()">🖨️ Cetak Label</button>
    <a class="sec" href="{{ route('retur.label.public', $token) }}" target="_blank" rel="noopener">🔎 Lihat Detail Publik</a>
    <span>Ukuran: {{ (float) $cfg['width'] }} × {{ (float) $cfg['height'] }} mm · {{ $copies }} copy</span>
</div>

<div class="sheet">
    @for($i = 0; $i < $copies; $i++)
        <div class="label">
            <div class="qr">{!! $qr !!}</div>
            <div class="info">
                <div class="title">RETUR · TIDAK DIJUAL</div>
                <div class="no">{{ $retur['no_return'] }}</div>
                <div class="name">{{ $item['produk'] }}</div>
                <div class="meta">SKU: {{ $item['sku'] !== '-' ? $item['sku'] : $item['barcode_produk'] }} · {{ $item['jumlah'] }}{{ $item['satuan'] }}</div>
                <div class="warn">{{ $item['kondisi_barang'] }} · {{ strtoupper((string) $item['status_karantina']) }}</div>
                <div class="foot">{{ $item['gudang'] }} · Scan QR untuk rincian &amp; foto</div>
            </div>
        </div>
    @endfor
</div>

@if(request()->boolean('auto'))
<script>
    window.addEventListener('load', function () {
        setTimeout(function () { window.print(); }, 350);
    });
</script>
@endif
</body>
</html>
