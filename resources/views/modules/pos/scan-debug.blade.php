<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Debug Scanner POS — UTEParts</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #0b1120; color: #e6e9f0; font: 13px/1.45 ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif; }
        .wrap { max-width: 1100px; margin: 0 auto; padding: 20px; }
        h1 { font-size: 18px; margin: 0 0 4px; }
        .sub { color: #94a3b8; font-size: 12px; margin-bottom: 16px; }
        .panel { background: #111827; border: 1px solid #243044; border-radius: 14px; padding: 16px; margin-bottom: 14px; }
        .row { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
        input[type=text], select { background: #0b1120; border: 1px solid #334155; color: #fff; border-radius: 8px; padding: 10px 12px; font: inherit; }
        #barcode { flex: 1; min-width: 260px; font: 600 18px ui-monospace, monospace; letter-spacing: .5px; }
        button { background: #5b4fe9; color: #fff; border: 0; border-radius: 8px; padding: 10px 14px; font: 600 12px inherit; cursor: pointer; }
        button.secondary { background: #1f2937; color: #cbd5e1; }
        button.warn { background: #b45309; }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 8px; }
        .stat { background: #0b1120; border: 1px solid #243044; border-radius: 10px; padding: 10px 12px; }
        .stat b { display: block; font-size: 16px; color: #7dd3fc; }
        .stat span { color: #94a3b8; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; font: 12px ui-monospace, monospace; }
        th, td { text-align: left; padding: 5px 7px; border-bottom: 1px solid #1f2937; white-space: nowrap; }
        th { color: #94a3b8; position: sticky; top: 0; background: #111827; }
        .enter { background: #14532d; color: #bbf7d0; }
        .blur { background: #7c2d12; color: #fed7aa; }
        .logbox { max-height: 420px; overflow: auto; }
        .hint { color: #64748b; font-size: 11px; margin-top: 8px; }
        code { color: #a5b4fc; }
    </style>
</head>
<body>
<div class="wrap">
    <h1>Debug Scanner POS</h1>
    <div class="sub">Tempel kursor di input, lalu scan dengan scanner asli. Setiap event keyboard/input dicatat dengan timestamp. Halaman ini sengaja ringan — tidak memuat Livewire.</div>

    <div class="panel">
        <div class="row">
            <input id="barcode" type="text" data-scan-debug-input="true" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false"
                   placeholder="Klik di sini lalu scan barcode..." />
            <button type="button" id="focusBtn">Focus Input</button>
            <button type="button" id="clearBtn" class="secondary">Clear Log</button>
            <button type="button" id="copyBtn" class="secondary">Copy Log</button>
        </div>
        <div class="hint">Sekarang: <code id="focusInfo">-</code> · UA: <code id="ua"></code> · BarcodeDetector: <code id="bd"></code></div>
    </div>

    <div class="panel">
        <div class="row" style="margin-bottom:10px">
            <strong>Simulasi keyboard (bandingkan dengan scanner asli)</strong>
            <input id="simText" type="text" value="002545" style="width:130px" />
            <select id="simDelay">
                <option value="0">0 ms / karakter</option>
                <option value="1" selected>1 ms / karakter</option>
                <option value="5">5 ms / karakter</option>
                <option value="20">20 ms / karakter</option>
                <option value="100">100 ms / karakter</option>
            </select>
            <button type="button" id="simBtn" class="warn">Jalankan Simulasi</button>
            <button type="button" id="pasteBtn" class="secondary">Simulasi Paste</button>
        </div>
        <div class="stats" id="stats"></div>
    </div>

    <div class="panel logbox">
        <table>
            <thead><tr><th>#</th><th>Δ ms</th><th>Event</th><th>key</th><th>code</th><th>keyCode</th><th>repeat</th><th>activeElement</th><th>value</th></tr></thead>
            <tbody id="log"><tr><td colspan="9" style="color:#64748b">Belum ada event.</td></tr></tbody>
        </table>
    </div>
</div>
<script src="{{ asset('js/pos-scan-debug.js') }}"></script>
</body>
</html>
