<div class="ui-v2 space-y-5 text-up-text">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <label for="komplainRentang" class="text-xs font-semibold text-up-text-secondary">Rentang Waktu:</label>
            <select
                id="komplainRentang"
                wire:model.live="rentang"
                class="ui-input-native px-3.5 py-2 rounded-xl bg-up-bg-surface border border-up-border text-base sm:text-xs font-semibold text-up-text min-h-[44px] sm:min-h-[38px] focus:outline-none focus:ring-2 focus:ring-up-primary/40"
            >
                <option value="7_hari">7 Hari Terakhir</option>
                <option value="30_hari">30 Hari Terakhir</option>
                <option value="90_hari">90 Hari Terakhir</option>
                <option value="semua">Semua</option>
            </select>
        </div>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3">
        @php
            $cards = [
                ['label' => 'Total Komplain', 'value' => $total, 'color' => 'text-up-text'],
                ['label' => 'Garansi Berlaku', 'value' => $garansiBerlaku, 'color' => 'text-emerald-600 dark:text-emerald-400'],
                ['label' => 'Gratis Disetujui', 'value' => $gratisDisetujui, 'color' => 'text-emerald-600 dark:text-emerald-400'],
                ['label' => 'Goodwill Disetujui', 'value' => $goodwillDisetujui, 'color' => 'text-amber-600 dark:text-amber-400'],
                ['label' => 'SLA Overdue', 'value' => $overdue, 'color' => 'text-rose-600 dark:text-rose-400'],
                ['label' => 'Eskalasi', 'value' => $eskalasi, 'color' => 'text-rose-600 dark:text-rose-400'],
            ];
        @endphp

        @foreach($cards as $card)
            <div class="bg-up-bg-surface rounded-2xl p-4 border border-up-border">
                <p class="text-xs uppercase tracking-wider text-up-text-muted font-semibold">{{ $card['label'] }}</p>
                <p class="text-2xl font-bold font-mono tabular-nums {{ $card['color'] }} mt-1">{{ $card['value'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="bg-up-bg-surface rounded-2xl p-5 border border-up-border">
            <h3 class="text-sm font-bold text-up-text mb-3">Komplain Berulang per Teknisi</h3>
            <div class="divide-y divide-up-border-subtle">
                @forelse($berulangTeknisi as $row)
                    <div class="flex items-center justify-between gap-3 py-2.5 first:pt-0 last:pb-0">
                        <span class="text-xs font-medium text-up-text truncate">{{ $row['nama'] }}</span>
                        <span class="px-2.5 py-0.5 rounded-full bg-rose-500/12 text-rose-700 dark:text-rose-300 text-xs font-bold font-mono tabular-nums shrink-0">{{ $row['jumlah'] }}x</span>
                    </div>
                @empty
                    <p class="text-xs text-up-text-muted py-2">Tidak ada komplain berulang.</p>
                @endforelse
            </div>
        </div>

        <div class="bg-up-bg-surface rounded-2xl p-5 border border-up-border">
            <h3 class="text-sm font-bold text-up-text mb-3">Komplain per Jenis HP</h3>
            <div class="space-y-3">
                @forelse($perJenis as $row)
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-xs font-medium text-up-text truncate">{{ $row['nama'] }}</span>
                            <span class="text-xs font-bold text-up-text-secondary font-mono tabular-nums shrink-0">{{ $row['jumlah'] }}</span>
                        </div>
                        <div class="h-1.5 rounded-full bg-up-bg-muted overflow-hidden">
                            <div class="h-full bg-up-primary rounded-full" style="width: {{ $total > 0 ? min(100, round($row['jumlah'] / $total * 100)) : 0 }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-up-text-muted py-2">Belum ada data.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="bg-up-bg-surface rounded-2xl border border-up-border overflow-hidden">
        <div class="px-5 py-4 border-b border-up-border flex items-center justify-between gap-2">
            <h3 class="text-sm font-bold text-up-text">Komplain Terbaru</h3>
            <span class="text-xs text-up-text-muted font-mono tabular-nums">{{ count($terbaru) }} tiket</span>
        </div>

        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-up-bg-muted text-up-text-secondary uppercase text-xs font-semibold tracking-wider border-b border-up-border">
                    <tr>
                        <th class="px-4 py-3">Tiket</th>
                        <th class="px-4 py-3">Asal</th>
                        <th class="px-4 py-3">HP</th>
                        <th class="px-4 py-3">Garansi</th>
                        <th class="px-4 py-3">Gratis</th>
                        <th class="px-4 py-3">Goodwill</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-up-border-subtle text-up-text-secondary">
                    @forelse($terbaru as $t)
                        <tr class="hover:bg-up-bg-hover/50 transition-colors">
                            <td class="px-4 py-3 font-mono font-bold text-up-text whitespace-nowrap">{{ $t->no_tiket }}</td>
                            <td class="px-4 py-3 font-mono whitespace-nowrap">{{ $t->tiketLama?->no_tiket ?? '-' }}</td>
                            <td class="px-4 py-3 text-up-text">{{ $t->jenis_hp }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $t->garansi_berlaku ? 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-300' : 'bg-up-bg-muted text-up-text-muted' }}">
                                    {{ $t->garansi_berlaku ? 'Berlaku' : 'Habis' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if($t->komplain_gratis)
                                    <span class="px-2 py-0.5 rounded-full text-xs font-bold {{ $t->komplain_gratis_approved_at ? 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-300' : 'bg-amber-500/12 text-amber-700 dark:text-amber-300' }}">
                                        {{ $t->komplain_gratis_approved_at ? 'Disetujui' : 'Pengajuan' }}
                                    </span>
                                @else
                                    <span class="text-up-text-muted">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 font-mono tabular-nums whitespace-nowrap">
                                @if($t->goodwill_approved_at)
                                    <span class="text-amber-700 dark:text-amber-300 font-semibold">Rp {{ number_format((float) $t->goodwill_amount, 0, ',', '.') }}</span>
                                @elseif($t->goodwill_proposed_at)
                                    <span class="text-amber-600 dark:text-amber-400">Diajukan</span>
                                @else
                                    <span class="text-up-text-muted">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 capitalize whitespace-nowrap">{{ str_replace('_', ' ', $t->status) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-6">
                                <x-ui.empty-state
                                    size="sm"
                                    icon="document"
                                    title="Belum Ada Komplain"
                                    description="Tidak ada komplain pasca-servis pada rentang waktu yang dipilih."
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="md:hidden divide-y divide-up-border-subtle">
            @forelse($terbaru as $t)
                <div class="p-4 space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-mono text-xs font-bold text-up-primary">{{ $t->no_tiket }}</span>
                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold capitalize bg-up-bg-muted text-up-text-secondary">
                            {{ str_replace('_', ' ', $t->status) }}
                        </span>
                    </div>
                    <p class="text-sm font-semibold text-up-text">{{ $t->jenis_hp }}</p>
                    <div class="flex flex-wrap items-center gap-2 text-xs text-up-text-secondary">
                        <span>Asal: <strong class="font-mono text-up-text">{{ $t->tiketLama?->no_tiket ?? '-' }}</strong></span>
                        <span>•</span>
                        <span>Garansi: <strong class="{{ $t->garansi_berlaku ? 'text-emerald-600 dark:text-emerald-400' : 'text-up-text-muted' }}">{{ $t->garansi_berlaku ? 'Berlaku' : 'Habis' }}</strong></span>
                    </div>
                </div>
            @empty
                <div class="p-4">
                    <x-ui.empty-state
                        size="sm"
                        icon="document"
                        title="Belum Ada Komplain"
                        description="Tidak ada komplain pasca-servis pada rentang waktu yang dipilih."
                    />
                </div>
            @endforelse
        </div>
    </div>
</div>
