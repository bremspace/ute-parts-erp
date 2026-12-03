{{-- 3. Funnel Status Servis & Umur Piutang --}}
<div wire:key="widget-operational-funnel"
     class="grid grid-cols-1 lg:grid-cols-2 gap-6 transition-[opacity,transform] duration-200"
     x-show="layoutConfig?.operational_funnel?.visible !== false"
     style="order: 3"
     :style="'order: ' + (widgetOrder.indexOf('operational_funnel') + 1)"
     data-widget-key="operational_funnel">

    {{-- 1. Pipeline Tahap Servis Aktif (Kanban Funnel) --}}
    <x-ui.card title="Status Servis Aktif" subtitle="Distribusi tahap kanban unit di bengkel">
        @php
            $servisLabels = array_values($chartServisStatus['labels'] ?? []);
            $servisValues = array_values(array_map('intval', $chartServisStatus['values'] ?? []));
            $totalServis = array_sum($servisValues);
        @endphp

        <div class="space-y-3">
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                @foreach($servisLabels as $i => $label)
                    @php
                        $val = $servisValues[$i] ?? 0;
                        $stageColor = match(strtolower(trim((string) $label))) {
                            'diajukan online' => 'text-up-text-secondary bg-up-bg-muted/60 border-up-border',
                            'diterima' => 'text-up-primary bg-up-primary/10 border-up-primary/25',
                            'diagnosa' => 'text-sky-700 dark:text-sky-400 bg-sky-500/10 border-sky-500/25',
                            'menunggu approval' => 'text-amber-700 dark:text-amber-400 bg-amber-500/10 border-amber-500/25',
                            'disetujui' => 'text-indigo-700 dark:text-indigo-300 bg-indigo-500/10 border-indigo-500/25',
                            'dikerjakan' => 'text-orange-700 dark:text-orange-400 bg-orange-500/10 border-orange-500/25',
                            'qc' => 'text-pink-700 dark:text-pink-400 bg-pink-500/10 border-pink-500/25',
                            'selesai' => 'text-emerald-700 dark:text-emerald-400 bg-emerald-500/10 border-emerald-500/25',
                            default => 'text-up-text-secondary bg-up-bg-muted/60 border-up-border',
                        };
                    @endphp
                    <div class="p-2.5 rounded-xl border {{ $stageColor }} flex flex-col justify-between min-w-0">
                        <span class="text-xs font-semibold tracking-tight block truncate" title="{{ $label }}">{{ $label }}</span>
                        <div class="flex items-baseline justify-between mt-1">
                            <span class="text-xl font-bold tabular-nums font-mono">{{ $val }}</span>
                            <span class="text-xs opacity-75">unit</span>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="pt-3 border-t border-up-border-subtle">
                <div class="flex flex-wrap justify-between items-center gap-2 text-xs text-up-text-secondary mb-2 font-medium">
                    <span>Total Antrian: <strong class="text-up-text tabular-nums font-mono">{{ $totalServis }} unit</strong></span>
                    @canany(['servis.view', 'servis.create'])
                        <a href="/app/servis" class="text-up-primary hover:underline font-semibold">Buka Board Kanban &rarr;</a>
                    @endcanany
                </div>
                <div class="h-2.5 w-full rounded-full bg-up-bg-muted overflow-hidden flex">
                    @foreach($servisLabels as $i => $label)
                        @php
                            $val = $servisValues[$i] ?? 0;
                            $pct = $totalServis > 0 ? ($val / $totalServis) * 100 : 0;
                        @endphp
                        @if($pct > 0)
                            <div class="h-full" style="width: {{ $pct }}%; background-color: {{ $palette[$i % count($palette)] }};" title="{{ $label }}: {{ $val }} unit"></div>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    </x-ui.card>

    {{-- 2. Piutang Aging Risk Matrix --}}
    <x-ui.card title="Analisis Umur Piutang" subtitle="Klasifikasi risiko tagihan berdasarkan jatuh tempo">
        @php
            $agingLabels = array_values($chartPiutangAging['labels'] ?? ['0-30 hari', '31-60 hari', '61-90 hari', '>90 hari']);
            $agingValues = array_values(array_map('floatval', $chartPiutangAging['values'] ?? [0, 0, 0, 0]));
            $totalAging = max(1.0, array_sum($agingValues));

            $riskConfig = [
                0 => ['title' => 'Lancar (0-30h)', 'color' => 'var(--up-mint)', 'bg' => 'bg-emerald-500/10 border-emerald-500/25 text-emerald-700 dark:text-emerald-400', 'desc' => 'Risiko Rendah'],
                1 => ['title' => 'Waspada (31-60h)', 'color' => 'var(--up-amber)', 'bg' => 'bg-amber-500/10 border-amber-500/25 text-amber-700 dark:text-amber-400', 'desc' => 'Perlu Follow Up'],
                2 => ['title' => 'Tinggi (61-90h)', 'color' => 'var(--up-accent)', 'bg' => 'bg-up-accent/10 border-up-accent/25 text-up-accent', 'desc' => 'Peringatan SP'],
                3 => ['title' => 'Kritis (>90h)', 'color' => 'var(--up-red)', 'bg' => 'bg-red-500/10 border-red-500/25 text-red-700 dark:text-red-400', 'desc' => 'Macet / Somasi'],
            ];
        @endphp

        <div class="space-y-4">
            <div class="h-3 w-full rounded-full bg-up-bg-muted overflow-hidden flex">
                @foreach($agingValues as $idx => $v)
                    @php
                        $pct = ($v / $totalAging) * 100;
                        $cfgBar = $riskConfig[$idx] ?? $riskConfig[0];
                    @endphp
                    @if($pct > 0)
                        <div class="h-full transition-[width] duration-300" style="width: {{ $pct }}%; background-color: {{ $cfgBar['color'] }}" title="{{ $agingLabels[$idx] ?? '' }}: Rp {{ number_format($v, 0, ',', '.') }}"></div>
                    @endif
                @endforeach
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
                @foreach($agingLabels as $idx => $lbl)
                    @php
                        $nominal = $agingValues[$idx] ?? 0.0;
                        $pct = round(($nominal / $totalAging) * 100, 1);
                        $cfg = $riskConfig[$idx] ?? $riskConfig[0];
                    @endphp
                    <div class="p-3 rounded-xl border {{ $cfg['bg'] }} flex flex-col justify-between min-w-0">
                        <div>
                            <span class="text-xs font-bold block truncate">{{ $cfg['title'] }}</span>
                            <span class="text-xs opacity-80 block">{{ $cfg['desc'] }}</span>
                        </div>
                        <div class="mt-2">
                            <p class="text-sm font-bold tabular-nums font-mono tracking-tight truncate">
                                Rp {{ number_format($nominal, 0, ',', '.') }}
                            </p>
                            <span class="text-xs opacity-80 font-semibold tabular-nums font-mono mt-0.5 block">
                                {{ $pct }}% dari total
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </x-ui.card>
</div>
