{{-- 2. Grafik Tren Omzet 30 Hari & Komposisi Produk per Kategori --}}
<div wire:key="widget-charts-omzet-kategori"
     class="grid grid-cols-1 lg:grid-cols-3 gap-6 transition-[opacity,transform] duration-200"
     x-show="layoutConfig?.charts_omzet_kategori?.visible !== false"
     style="order: 2"
     :style="'order: ' + (widgetOrder.indexOf('charts_omzet_kategori') + 1)"
     data-widget-key="charts_omzet_kategori">

    {{-- Chart 1: Tren Omzet 30 Hari (SVG Spline) --}}
    <x-ui.card title="Tren Omzet 30 Hari" subtitle="Riwayat akumulasi penjualan POS &amp; online cabang aktif" class="lg:col-span-2">
        <x-slot:action>
            <div class="flex items-center justify-end gap-4 text-xs">
                <div class="text-right">
                    <span class="text-xs uppercase text-up-text-muted font-bold block">Total 30 Hari</span>
                    <span class="text-sm font-bold text-up-text tabular-nums font-mono">
                        Rp {{ number_format($chartOmzet30['total'] ?? array_sum($chartOmzet30['values'] ?? []), 0, ',', '.') }}
                    </span>
                </div>
                <div class="border-l border-up-border-subtle pl-4 text-right">
                    <span class="text-xs uppercase text-up-text-muted font-bold block">Rata-rata/Hari</span>
                    <span class="text-sm font-bold text-emerald-600 dark:text-emerald-400 tabular-nums font-mono">
                        Rp {{ number_format($chartOmzet30['avg'] ?? 0, 0, ',', '.') }}
                    </span>
                </div>
            </div>
        </x-slot:action>

        @php
            $values = array_values(array_map('floatval', $chartOmzet30['values'] ?? []));
            $labels = array_values($chartOmzet30['labels'] ?? []);
            $count = count($values);
            $maxVal = max(1.0, ...($values ?: [1.0]));
            $svgW = 600;
            $svgH = 180;
            $padX = 15;
            $padY = 20;
            $chartW = $svgW - ($padX * 2);
            $chartH = $svgH - ($padY * 2);

            $pts = [];
            for ($i = 0; $i < $count; $i++) {
                $x = $padX + ($count > 1 ? ($i / ($count - 1)) * $chartW : $chartW / 2);
                $y = $padY + $chartH - (($values[$i] / $maxVal) * $chartH);
                $pts[] = [
                    'x' => round($x, 1),
                    'y' => round($y, 1),
                    'val' => $values[$i],
                    'label' => $labels[$i] ?? '',
                ];
            }

            $lineD = '';
            $areaD = '';
            if ($count > 0) {
                $lineD = 'M ' . $pts[0]['x'] . ' ' . $pts[0]['y'];
                for ($i = 1; $i < $count; $i++) {
                    $prev = $pts[$i - 1];
                    $curr = $pts[$i];
                    $cp1x = round($prev['x'] + ($curr['x'] - $prev['x']) * 0.45, 1);
                    $cp1y = $prev['y'];
                    $cp2x = round($prev['x'] + ($curr['x'] - $prev['x']) * 0.55, 1);
                    $cp2y = $curr['y'];
                    $lineD .= ' C ' . $cp1x . ' ' . $cp1y . ', ' . $cp2x . ' ' . $cp2y . ', ' . $curr['x'] . ' ' . $curr['y'];
                }
                $bottomY = $padY + $chartH;
                $areaD = $lineD . ' L ' . $pts[$count - 1]['x'] . ' ' . $bottomY . ' L ' . $pts[0]['x'] . ' ' . $bottomY . ' Z';
            }
        @endphp

        <div x-data="{
                activeIdx: {{ $count > 0 ? $count - 1 : 0 }},
                points: @js($pts),
                setActive(idx) { this.activeIdx = idx; },
                resetActive() { this.activeIdx = {{ $count > 0 ? $count - 1 : 0 }}; }
             }"
             class="relative mt-1"
             x-on:mouseleave="resetActive()">

            <div class="flex items-center justify-between mb-2 px-1 text-xs">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-up-primary" aria-hidden="true"></span>
                    <span class="text-up-text-muted">Tanggal:</span>
                    <span class="font-bold text-up-text font-mono" x-text="points[activeIdx]?.label || '-'"></span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-up-text-muted">Omzet:</span>
                    <span class="font-bold text-emerald-600 dark:text-emerald-400 tabular-nums font-mono"
                          x-text="'Rp ' + Number(points[activeIdx]?.val || 0).toLocaleString('id-ID')"></span>
                </div>
            </div>

            <div class="w-full aspect-[600/180] relative">
                <svg viewBox="0 0 {{ $svgW }} {{ $svgH }}" class="w-full h-full overflow-visible">
                    <defs>
                        <linearGradient id="omzetGrad" x1="0%" y1="0%" x2="0%" y2="100%">
                            <stop offset="0%" stop-color="var(--up-primary)" stop-opacity="0.32" />
                            <stop offset="80%" stop-color="var(--up-primary)" stop-opacity="0.04" />
                            <stop offset="100%" stop-color="var(--up-primary)" stop-opacity="0" />
                        </linearGradient>
                    </defs>

                    @for($g = 0; $g <= 3; $g++)
                        @php $gy = $padY + ($g / 3) * $chartH; @endphp
                        <line x1="{{ $padX }}" y1="{{ $gy }}" x2="{{ $svgW - $padX }}" y2="{{ $gy }}"
                              stroke="currentColor" class="text-up-border-subtle" stroke-width="1" stroke-dasharray="3 3"/>
                    @endfor

                    @if(!empty($areaD))
                        <path d="{{ $areaD }}" fill="url(#omzetGrad)" />
                        <path d="{{ $lineD }}" fill="none" stroke="var(--up-primary)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                    @endif

                    <template x-for="(pt, idx) in points" :key="idx">
                        <g>
                            <rect :x="pt.x - 10" y="0" width="20" height="{{ $svgH }}" fill="transparent" class="cursor-pointer"
                                  x-on:mouseenter="setActive(idx)" x-on:touchstart.passive="setActive(idx)" />
                            <line x1="0" y1="{{ $padY }}" x2="0" y2="{{ $svgH - $padY }}"
                                  stroke="currentColor" class="text-up-border-strong" stroke-width="1" stroke-dasharray="2 2"
                                  :transform="'translate(' + pt.x + ', 0)'" x-show="activeIdx === idx" />
                            <circle :cx="pt.x" :cy="pt.y" r="5" fill="var(--up-primary)" stroke="var(--up-bg-surface)" stroke-width="2"
                                    x-show="activeIdx === idx" />
                        </g>
                    </template>
                </svg>
            </div>

            <div class="flex justify-between items-center text-xs text-up-text-muted mt-2 px-1 font-mono">
                <span>{{ $labels[0] ?? '' }}</span>
                <span>{{ $labels[intdiv($count, 2)] ?? '' }}</span>
                <span>{{ $count > 0 ? ($labels[$count - 1] ?? '') : '' }}</span>
            </div>
        </div>
    </x-ui.card>

    {{-- Chart 2: Komposisi Omzet per Kategori Produk (Donut SVG) --}}
    <x-ui.card title="Komposisi Produk" subtitle="Proporsi omzet per kategori barang bulan ini">
        @php
            $katLabels = array_values($chartKategori['labels'] ?? []);
            $katValues = array_values(array_map('floatval', $chartKategori['values'] ?? []));
            $katTotalRaw = array_sum($katValues);
            $katTotal = max(1.0, $katTotalRaw);
            $donutRadius = 36;
            $circumference = 2 * M_PI * $donutRadius;
            $currentOffset = 0;
            $slices = [];
            foreach ($katLabels as $idx => $lbl) {
                $val = $katValues[$idx] ?? 0.0;
                $pct = $katTotalRaw > 0 ? round(($val / $katTotal) * 100, 1) : 0.0;
                $dashLength = ($pct / 100) * $circumference;
                $dashSpace = $circumference - $dashLength;
                $slices[] = [
                    'label' => $lbl,
                    'value' => $val,
                    'pct' => $pct,
                    'color' => $palette[$idx % count($palette)],
                    'dasharray' => $dashLength . ' ' . $dashSpace,
                    'dashoffset' => -$currentOffset,
                ];
                $currentOffset += $dashLength;
            }
        @endphp

        <div x-data="{
                hoveredSlice: null,
                totalVal: {{ $katTotalRaw }},
                slices: @js($slices)
             }"
             class="mt-1 flex flex-col items-center">

            <div class="relative w-36 h-36">
                <svg viewBox="0 0 100 100" class="w-full h-full -rotate-90">
                    <circle cx="50" cy="50" r="{{ $donutRadius }}" fill="transparent" stroke="currentColor" class="text-up-bg-muted" stroke-width="12" />

                    @forelse($slices as $idx => $s)
                        <circle cx="50" cy="50" r="{{ $donutRadius }}"
                                fill="transparent"
                                stroke="{{ $s['color'] }}"
                                stroke-width="12"
                                stroke-dasharray="{{ $s['dasharray'] }}"
                                stroke-dashoffset="{{ $s['dashoffset'] }}"
                                stroke-linecap="round"
                                class="cursor-pointer transition-opacity duration-150 hover:opacity-80"
                                x-on:mouseenter="hoveredSlice = {{ $idx }}"
                                x-on:mouseleave="hoveredSlice = null" />
                    @empty
                        <circle cx="50" cy="50" r="{{ $donutRadius }}" fill="transparent" stroke="currentColor" class="text-up-border" stroke-width="12" />
                    @endforelse
                </svg>

                <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none text-center px-2">
                    <span class="text-xs uppercase tracking-wider text-up-text-muted font-bold truncate max-w-full"
                          x-text="hoveredSlice !== null ? slices[hoveredSlice]?.label : 'Total'"></span>
                    <span class="text-sm font-bold text-up-text tabular-nums font-mono tracking-tight"
                          x-text="hoveredSlice !== null ? (slices[hoveredSlice]?.pct + '%') : 'Rp {{ number_format($katTotalRaw, 0, ',', '.') }}'"></span>
                </div>
            </div>

            <div class="w-full space-y-1.5 mt-3 pt-3 border-t border-up-border-subtle">
                @forelse($slices as $idx => $s)
                    <div class="flex items-center justify-between text-xs py-1 cursor-pointer rounded-lg px-2 transition-colors duration-150 gap-2"
                         :class="hoveredSlice === {{ $idx }} ? 'bg-up-bg-hover' : 'hover:bg-up-bg-hover/60'"
                         x-on:mouseenter="hoveredSlice = {{ $idx }}"
                         x-on:mouseleave="hoveredSlice = null">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $s['color'] }}" aria-hidden="true"></span>
                            <span class="text-up-text-secondary truncate font-medium">{{ $s['label'] }}</span>
                        </div>
                        <div class="flex items-center gap-2 tabular-nums font-mono shrink-0">
                            <span class="text-up-text font-bold">{{ $s['pct'] }}%</span>
                            <span class="text-up-text-muted">Rp {{ number_format($s['value'], 0, ',', '.') }}</span>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-up-text-muted text-center py-2">Belum ada transaksi bulan ini.</p>
                @endforelse
            </div>
        </div>
    </x-ui.card>
</div>
