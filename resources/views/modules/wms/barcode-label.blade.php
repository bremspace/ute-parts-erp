<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Label QR & Barcode Produk — {{ config('app.name', 'Bremspace') }}</title>
    @php
        $cfg = $labelConfig ?? [
            'preset' => '33x15',
            'width' => 33.0,
            'height' => 15.0,
            'margin_top' => 1.0,
            'margin_bottom' => 1.0,
            'margin_left' => 1.5,
            'margin_right' => 1.5,
            'show_brand' => true,
            'show_price' => true,
            'show_sku' => true,
            'copies' => 1,
        ];
        $qrService = app(\App\Modules\Wms\Services\QrCodeService::class);
    @endphp
    <style nonce="{{ request()->attributes->get('csp_nonce') }}">
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: #0f172a;
            color: #1e293b;
        }

        @page {
            size: {{ $cfg['width'] }}mm {{ $cfg['height'] }}mm;
            margin: 0;
        }

        .screen-canvas {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 24px 16px;
            min-height: 100vh;
        }

        .labels-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: center;
            max-width: 1000px;
            margin: 0 auto;
        }

        /* Label Container: Mengikuti ukuran mm persis */
        .qr-label-card {
            width: {{ $cfg['width'] }}mm;
            height: {{ $cfg['height'] }}mm;
            padding: {{ $cfg['margin_top'] }}mm {{ $cfg['margin_right'] }}mm {{ $cfg['margin_bottom'] }}mm {{ $cfg['margin_left'] }}mm;
            background: #ffffff;
            color: #000000;
            border-radius: 2px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.3);
            display: flex;
            align-items: center;
            overflow: hidden;
            position: relative;
            page-break-inside: avoid;
            page-break-after: always;
            break-inside: avoid;
        }

        .qr-code-box {
            flex-shrink: 0;
            width: {{ max(10, min(14, $cfg['height'] - ($cfg['margin_top'] + $cfg['margin_bottom']) - 0.5)) }}mm;
            height: {{ max(10, min(14, $cfg['height'] - ($cfg['margin_top'] + $cfg['margin_bottom']) - 0.5)) }}mm;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .qr-code-box svg {
            width: 100%;
            height: 100%;
            display: block;
        }

        .qr-info-box {
            flex: 1;
            min-width: 0;
            margin-left: 1.2mm;
            display: flex;
            flex-direction: column;
            justify-content: center;
            overflow: hidden;
            line-height: 1.15;
        }

        .brand-text {
            font-size: 6px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #312e81;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .name-text {
            font-size: 6.5px;
            font-weight: 700;
            color: #09090b;
            margin-top: 0.5px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            word-break: break-word;
        }

        .sku-text {
            font-size: 5.5px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-weight: 600;
            color: #4b5563;
            margin-top: 0.5px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .price-text {
            font-size: 7px;
            font-weight: 900;
            color: #047857;
            margin-top: 0.5px;
            white-space: nowrap;
        }

        /* Toolbar Layar */
        .toolbar {
            background: #1e293b;
            color: #ffffff;
            border: 1px solid #334155;
            border-radius: 16px;
            padding: 12px 20px;
            margin-bottom: 24px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 16px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.5);
            max-width: 950px;
            width: 100%;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            border: none;
            transition: all 0.15s ease;
        }

        .btn-primary {
            background: #5B4FE9;
            color: #ffffff;
            box-shadow: 0 4px 14px rgba(91, 79, 233, 0.4);
        }
        .btn-primary:hover {
            background: #4a3ec8;
            transform: translateY(-1px);
        }

        .btn-secondary {
            background: rgba(255, 255, 255, 0.08);
            color: #e2e8f0;
            border: 1px solid rgba(255, 255, 255, 0.15);
        }
        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.15);
        }

        .select-input, .number-input {
            background: #0f172a;
            color: #ffffff;
            border: 1px solid #334155;
            border-radius: 8px;
            padding: 6px 10px;
            font-size: 12px;
        }

        /* Mode Cetak: Sembunyikan chrome dan render pas 1 label per page */
        @media print {
            body {
                background: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            .no-print {
                display: none !important;
            }

            .screen-canvas {
                padding: 0 !important;
                margin: 0 !important;
                display: block !important;
            }

            .labels-grid {
                display: block !important;
                margin: 0 !important;
                padding: 0 !important;
                gap: 0 !important;
            }

            .qr-label-card {
                box-shadow: none !important;
                border: none !important;
                border-radius: 0 !important;
                margin: 0 !important;
            }
        }
    </style>
</head>
<body>
    <div class="screen-canvas">
        <!-- Floating Toolbar (Hanya Tampil di Layar) -->
        <div class="toolbar no-print">
            <div style="display:flex; align-items:center; gap:10px;">
                <button type="button" id="btn-print-label" onclick="window.print()" class="btn btn-primary" style="cursor:pointer; position:relative; z-index:9999;">
                    🖨️ Cetak Label ({{ $produks->count() }} Produk)
                </button>
                <button type="button" id="btn-print-label-qz"
                        data-printer="{{ e($labelConfig['thermal_printer_name'] ?? '') }}"
                        class="btn btn-primary" style="cursor:pointer; position:relative; z-index:9999; background:#1FBF8F; color:#06231a;">
                    ⚡ Kirim ke Printer Label Default (QZ)
                </button>
                <button type="button" id="btn-print-label-agent"
                        data-printer="{{ e($labelConfig['thermal_printer_name'] ?? '') }}"
                        class="btn btn-primary" style="cursor:pointer; position:relative; z-index:9999; background:#5B4FE9; color:#fff;">
                    🖨️ Cetak via Print Agent
                </button>
                <a href="{{ url('/app/wms') }}" class="btn btn-secondary">
                    ← Kembali ke WMS
                </a>
            </div>

            <div style="display:flex; align-items:center; gap:12px; margin-left:auto; font-size:12px; color:#cbd5e1;">
                <div>
                    <span>Preset:</span>
                    <select class="select-input" onchange="updateParam('preset', this.value)">
                        <option value="33x15" {{ $cfg['preset'] === '33x15' ? 'selected' : '' }}>33mm × 15mm (Default)</option>
                        <option value="40x20" {{ $cfg['preset'] === '40x20' ? 'selected' : '' }}>40mm × 20mm</option>
                        <option value="50x30" {{ $cfg['preset'] === '50x30' ? 'selected' : '' }}>50mm × 30mm</option>
                        <option value="58x40" {{ $cfg['preset'] === '58x40' ? 'selected' : '' }}>58mm × 40mm</option>
                    </select>
                </div>

                <div>
                    <span>Copy:</span>
                    <input type="number" min="1" max="20" value="{{ $cfg['copies'] }}" class="number-input" style="width:55px;" onchange="updateParam('copies', this.value)">
                </div>

                <a href="{{ url('/app/pengaturan?tab=printer') }}" class="btn btn-secondary" style="font-size:11px; padding:6px 10px;">
                    ⚙️ Pengaturan Margin
                </a>
            </div>
        </div>

        <!-- Render Labels -->
        <div class="labels-grid">
            @forelse($produks as $p)
                @php
                    $kode = $p->barcode ?: ($p->skuVariants->first()?->sku ?: ('UTP-' . str_pad((string)$p->id, 5, '0', STR_PAD_LEFT)));
                    $qrSvg = $qrService->generateSvg($kode, 100, 0);
                    $hargaJual = $p->harga_jual_retail ?: ($p->harga_jual ?: 0);
                    $brandNama = $p->brand?->nama ?: (app(\App\Modules\Crm\Services\KonfigurasiService::class)->getPrintHeader()['nama_toko'] ?? config('app.name', 'BREMSPACE'));
                    $copies = (int) ($cfg['copies'] ?? 1);
                @endphp

                @for($c = 0; $c < $copies; $c++)
                    <div class="qr-label-card" title="{{ $p->nama }} ({{ $kode }})">
                        <!-- QR Code Svg -->
                        <div class="qr-code-box">
                            {!! $qrSvg !!}
                        </div>

                        <!-- Info Produk -->
                        <div class="qr-info-box">
                            @if(!empty($cfg['show_brand']))
                                <div class="brand-text">{{ $brandNama }}</div>
                            @endif

                            <div class="name-text" title="{{ $p->nama }}">{{ $p->nama }}</div>

                            @if(!empty($cfg['show_sku']))
                                <div class="sku-text">{{ $kode }}</div>
                            @endif

                            @if(!empty($cfg['show_price']) && $hargaJual > 0)
                                <div class="price-text">Rp {{ number_format($hargaJual, 0, ',', '.') }}</div>
                            @endif
                        </div>
                    </div>
                @endfor
            @empty
                <div style="color:#94a3b8; text-align:center; padding:40px;">
                    Tidak ada produk yang dipilih untuk dicetak.
                </div>
            @endforelse
        </div>
    </div>

    <script src="{{ asset('vendor/qz-tray.js') }}"></script>
    <script src="{{ asset('js/print-agent.js') }}"></script>
    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
        document.getElementById('btn-print-label')?.addEventListener('click', function() { setTimeout(function() { window.print(); }, 100); });

        // [AUDIT] Kirim label ke printer default QZ (peta printer).
        document.getElementById('btn-print-label-qz')?.addEventListener('click', async function() {
            const btn = this;
            const printer = btn.dataset.printer || '';
            if (!window.qz) { alert('QZ Tray belum dimuat.'); return; }
            btn.disabled = true;
            try {
                if (!qz.websocket.isActive()) {
                    // Trust permanen — sama seperti qz-print.js
                    qz.security.setCertificatePromise(function (resolve, reject) {
                        fetch('/app/qz/digital-certificate.txt', { cache: 'no-store' })
                            .then(function (r) { r.ok ? resolve(r.text()) : reject(r.text()); });
                    });
                    qz.security.setSignatureAlgorithm('SHA512');
                    qz.security.setSignaturePromise(function (toSign) {
                        return function (resolve, reject) {
                            fetch('/app/qz/sign?request=' + encodeURIComponent(toSign), { cache: 'no-store' })
                                .then(function (r) { r.ok ? resolve(r.text()) : reject(r.text()); });
                        };
                    });
                    await qz.websocket.connect({ host: 'localhost', usingSecure: true, retries: 1 });
                }
                const name = printer || await qz.printers.getDefault();
                if (!name) throw new Error('Belum ada printer default QZ.');
                const html = document.querySelector('.labels-grid')?.outerHTML || document.body.innerHTML;
                const config = qz.configs.create(name, {
                    copies: {{ (int) ($labelConfig['copies'] ?? 1) }},
                    units: 'mm',
                    margin: 0,
                });
                await qz.print(config, [{ type: 'html', data: html }]);
            } catch (e) {
                alert('Gagal kirim ke QZ: ' + (e && e.message ? e.message : e));
            } finally {
                btn.disabled = false;
            }
        });

        async function labelCardToPng(card) {
            const svg = card.querySelector('svg');
            if (!svg) return null;
            const clone = svg.cloneNode(true);
            clone.setAttribute('xmlns', 'http://www.w3.org/2000/svg');
            const xml = new XMLSerializer().serializeToString(clone);
            const url = URL.createObjectURL(new Blob([xml], { type: 'image/svg+xml;charset=utf-8' }));
            const img = new Image();
            await new Promise((resolve, reject) => {
                img.onload = resolve;
                img.onerror = reject;
                img.src = url;
            });
            const canvas = document.createElement('canvas');
            canvas.width = 330;
            canvas.height = 150;
            const ctx = canvas.getContext('2d');
            ctx.fillStyle = '#fff';
            ctx.fillRect(0, 0, canvas.width, canvas.height);
            ctx.drawImage(img, 4, 4, 142, 142);
            ctx.fillStyle = '#000';
            ctx.font = 'bold 15px Arial';
            const text = (card.innerText || '').replace(/\s+/g, ' ').trim();
            ctx.fillText(text.slice(0, 34), 154, 45);
            ctx.font = '12px Arial';
            ctx.fillText(text.slice(34, 68), 154, 68);
            URL.revokeObjectURL(url);
            return canvas.toDataURL('image/png');
        }

        document.getElementById('btn-print-label-agent')?.addEventListener('click', async function() {
            const btn = this;
            btn.disabled = true;
            try {
                if (!window.PrintAgent) throw new Error('Print Agent tidak dimuat');
                const cards = [...document.querySelectorAll('.qr-label-card')];
                if (!cards.length) throw new Error('Tidak ada label untuk dicetak');
                let printer = btn.dataset.printer || '';
                if (!printer) printer = (await window.PrintAgent.printers())[0] || '';
                if (!printer) throw new Error('Belum ada printer di Print Agent');
                for (const card of cards) {
                    const png = await labelCardToPng(card);
                    if (!png) continue;
                    await window.PrintAgent.printImage(printer, png, { landscape: true });
                }
                alert('Label terkirim ke printer: ' + printer);
            } catch (e) {
                alert('Gagal cetak via Agent: ' + (e && e.message ? e.message : e));
            } finally {
                btn.disabled = false;
            }
        });

        function updateParam(key, value) {
            const url = new URL(window.location.href);
            if (key === 'preset') {
                if (value === '33x15') {
                    url.searchParams.set('preset', '33x15');
                    url.searchParams.set('w', '33');
                    url.searchParams.set('h', '15');
                    url.searchParams.set('m_top', '1');
                    url.searchParams.set('m_bottom', '1');
                    url.searchParams.set('m_left', '1.5');
                    url.searchParams.set('m_right', '1.5');
                } else if (value === '40x20') {
                    url.searchParams.set('preset', '40x20');
                    url.searchParams.set('w', '40');
                    url.searchParams.set('h', '20');
                    url.searchParams.set('m_top', '1.5');
                    url.searchParams.set('m_bottom', '1.5');
                    url.searchParams.set('m_left', '2');
                    url.searchParams.set('m_right', '2');
                } else if (value === '50x30') {
                    url.searchParams.set('preset', '50x30');
                    url.searchParams.set('w', '50');
                    url.searchParams.set('h', '30');
                    url.searchParams.set('m_top', '2');
                    url.searchParams.set('m_bottom', '2');
                    url.searchParams.set('m_left', '2.5');
                    url.searchParams.set('m_right', '2.5');
                } else if (value === '58x40') {
                    url.searchParams.set('preset', '58x40');
                    url.searchParams.set('w', '58');
                    url.searchParams.set('h', '40');
                    url.searchParams.set('m_top', '3');
                    url.searchParams.set('m_bottom', '3');
                    url.searchParams.set('m_left', '3');
                    url.searchParams.set('m_right', '3');
                }
            } else {
                url.searchParams.set(key, value);
            }
            window.location.href = url.toString();
        }
    </script>
</body>
</html>
