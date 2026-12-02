<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Label QR &amp; Barcode Produk — {{ config('app.name', 'Bremspace') }}</title>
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
            font-family: 'Plus Jakarta Sans', 'Instrument Sans', system-ui, sans-serif;
            background: #0f172a;
            color: #e2e8f0;
            line-height: 1.45;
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
            gap: 12px;
            justify-content: center;
            max-width: 1000px;
            margin: 0 auto;
        }

        /* Screen Preview Card: terbaca jelas tanpa elemen <11px */
        .qr-label-card {
            min-width: 240px;
            max-width: 300px;
            padding: 10px 12px;
            background: #ffffff;
            color: #09090b;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
            display: flex;
            align-items: center;
            gap: 10px;
            overflow: hidden;
            position: relative;
        }

        .qr-code-box {
            flex-shrink: 0;
            width: 56px;
            height: 56px;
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
            display: flex;
            flex-direction: column;
            justify-content: center;
            overflow: hidden;
            line-height: 1.35;
        }

        .brand-text {
            font-size: 12px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #3730a3;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .name-text {
            font-size: 12px;
            font-weight: 700;
            color: #09090b;
            margin-top: 2px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            word-break: break-word;
        }

        .sku-text {
            font-size: 12px;
            font-family: 'JetBrains Mono', monospace;
            font-weight: 600;
            color: #334155;
            margin-top: 2px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .price-text {
            font-size: 12px;
            font-weight: 800;
            color: #047857;
            font-variant-numeric: tabular-nums;
            margin-top: 2px;
            white-space: nowrap;
        }

        /* Toolbar Layar */
        .toolbar {
            background: #1e293b;
            color: #f8fafc;
            border: 1px solid #334155;
            border-radius: 16px;
            padding: 12px 18px;
            margin-bottom: 24px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
            max-width: 960px;
            width: 100%;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            min-height: 44px;
            padding: 8px 16px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            border: none;
            transition: background-color 0.15s ease, transform 0.15s ease;
        }

        .btn-primary {
            background: #4338CA;
            color: #ffffff;
        }
        .btn-primary:hover {
            background: #3730A3;
        }

        .btn-secondary {
            background: #334155;
            color: #f8fafc;
            border: 1px solid #475569;
        }
        .btn-secondary:hover {
            background: #475569;
        }

        .select-input, .number-input {
            background: #0f172a;
            color: #f8fafc;
            border: 1px solid #475569;
            border-radius: 8px;
            padding: 6px 10px;
            min-height: 44px;
            font-size: 13px;
        }

        .empty-note {
            color: #e2e8f0;
            text-align: center;
            padding: 40px 24px;
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 16px;
            font-size: 14px;
        }

        @media print {
            body {
                background: #ffffff !important;
                color: #000000 !important;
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
                width: {{ $cfg['width'] }}mm !important;
                height: {{ $cfg['height'] }}mm !important;
                min-width: 0 !important;
                max-width: none !important;
                padding: {{ $cfg['margin_top'] }}mm {{ $cfg['margin_right'] }}mm {{ $cfg['margin_bottom'] }}mm {{ $cfg['margin_left'] }}mm !important;
                border: none !important;
                border-radius: 0 !important;
                margin: 0 !important;
                gap: 1.2mm !important;
                page-break-inside: avoid;
                page-break-after: always;
                break-inside: avoid;
            }

            .qr-code-box {
                width: {{ max(10, min(14, $cfg['height'] - ($cfg['margin_top'] + $cfg['margin_bottom']) - 0.5)) }}mm !important;
                height: {{ max(10, min(14, $cfg['height'] - ($cfg['margin_top'] + $cfg['margin_bottom']) - 0.5)) }}mm !important;
            }

            .qr-info-box {
                line-height: 1.3 !important;
            }

            .brand-text { font-size: 4.5pt !important; }
            .name-text { font-size: 5pt !important; margin-top: 0.3mm !important; }
            .sku-text { font-size: 4.2pt !important; margin-top: 0.3mm !important; }
            .price-text { font-size: 5.4pt !important; margin-top: 0.3mm !important; }
        }
    </style>
</head>
<body>
    <div class="screen-canvas">
        {{-- Floating Toolbar (Screen Only) --}}
        <div class="toolbar no-print">
            <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                <button type="button" id="btn-print-label" onclick="window.print()" class="btn btn-primary">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Cetak Label ({{ $produks->count() }} Produk)</span>
                </button>
                <button
                    type="button"
                    id="btn-print-label-agent"
                    data-printer="{{ e($labelConfig['thermal_printer_name'] ?? '') }}"
                    class="btn btn-primary"
                >
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                    <span>Cetak via Print Agent</span>
                </button>
                <a href="{{ url('/app/wms') }}" class="btn btn-secondary">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    <span>Kembali ke WMS</span>
                </a>
            </div>

            <div style="display:flex; align-items:center; gap:12px; margin-left:auto; flex-wrap:wrap; font-size:12px; color:#e2e8f0;">
                <div style="display:flex; align-items:center; gap:6px;">
                    <span>Preset ({{ $cfg['width'] }}mm × {{ $cfg['height'] }}mm):</span>
                    <select class="select-input" onchange="updateParam('preset', this.value)" aria-label="Preset ukuran label">
                        <option value="33x15" {{ $cfg['preset'] === '33x15' ? 'selected' : '' }}>33mm × 15mm (Default)</option>
                        <option value="40x20" {{ $cfg['preset'] === '40x20' ? 'selected' : '' }}>40mm × 20mm</option>
                        <option value="50x30" {{ $cfg['preset'] === '50x30' ? 'selected' : '' }}>50mm × 30mm</option>
                        <option value="58x40" {{ $cfg['preset'] === '58x40' ? 'selected' : '' }}>58mm × 40mm</option>
                    </select>
                </div>

                <div style="display:flex; align-items:center; gap:6px;">
                    <span>Copy:</span>
                    <input type="number" min="1" max="20" value="{{ $cfg['copies'] }}" class="number-input" style="width:64px;" onchange="updateParam('copies', this.value)" aria-label="Jumlah copy label">
                </div>

                <a href="{{ url('/app/pengaturan?tab=printer') }}" class="btn btn-secondary" style="font-size:12px; padding:8px 12px;">
                    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span>Pengaturan Margin</span>
                </a>
            </div>
        </div>

        {{-- Render Labels --}}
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
                        <div class="qr-code-box">
                            {!! $qrSvg !!}
                        </div>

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
                <div class="empty-note">
                    Tidak ada produk yang dipilih untuk dicetak.
                </div>
            @endforelse
        </div>
    </div>

    <script src="{{ asset('js/print-agent.js') }}"></script>
    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
        document.getElementById('btn-print-label')?.addEventListener('click', function() { setTimeout(function() { window.print(); }, 100); });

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
