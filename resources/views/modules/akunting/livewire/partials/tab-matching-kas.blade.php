<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-lg font-bold text-up-text flex items-center gap-2">
                <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                <span>Monitoring &amp; Pencocokan Kas Real vs Aplikasi</span>
            </h2>
            <p class="text-xs text-up-text-secondary mt-1">Bandingkan saldo kas buku besar (GL) aplikasi dengan uang fisik aktual di laci/brankas atau saldo mutasi rekening koran bank.</p>
        </div>
        <div class="shrink-0">
            <button type="button" wire:click="bukaFormMatching"
                class="min-h-[44px] px-4 py-2.5 rounded-xl bg-up-primary hover:opacity-90 text-white font-bold text-xs shadow-xs transition-opacity flex items-center gap-2 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                <span>Rekonsiliasi / Opname Kas</span>
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach($kasAccounts as $acc)
            <div class="ui-v2 p-4 rounded-2xl bg-up-bg-surface border border-up-border hover:border-up-border-strong transition-colors space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-mono text-xs font-bold text-up-accent">{{ $acc['kode'] }}</span>
                    <x-ui.badge variant="neutral" size="sm" class="uppercase">{{ $acc['kelompok'] }}</x-ui.badge>
                </div>
                <div>
                    <h3 class="text-sm font-semibold text-up-text">{{ $acc['nama'] }}</h3>
                    <p class="text-xl font-bold text-up-text tabular-nums font-mono mt-1">Rp {{ number_format($acc['saldo'], 0, ',', '.') }}</p>
                    <span class="text-xs text-up-text-muted">Saldo Buku Besar (GL) Sistem</span>
                </div>
                <div class="pt-2 border-t border-up-border-subtle flex justify-end">
                    <button type="button" wire:click="bukaFormMatching({{ $acc['id'] }})"
                        class="text-xs text-emerald-600 dark:text-emerald-400 hover:underline font-bold flex items-center gap-1 cursor-pointer">
                        <span>Cocokkan Fisik</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
                    </button>
                </div>
            </div>
        @endforeach
    </div>

    <x-ui.card title="Riwayat Pencocokan &amp; Opname Kas Real" subtitle="Daftar audit rekonsiliasi kas fisik vs catatan buku besar sistem">
        <x-ui.dual-scroll>
            <table class="w-full text-xs text-left min-w-[780px] whitespace-nowrap">
                <thead>
                    <tr class="border-b border-up-border-subtle text-up-text-muted font-semibold uppercase text-xs">
                        <th class="py-3 px-4">Tanggal</th>
                        <th class="py-3 px-4">Cabang</th>
                        <th class="py-3 px-4">Akun Kas / Bank</th>
                        <th class="py-3 px-4">Auditor / Petugas</th>
                        <th class="py-3 px-4 text-right">Saldo Sistem (GL)</th>
                        <th class="py-3 px-4 text-right">Saldo Fisik (Real)</th>
                        <th class="py-3 px-4 text-right">Selisih</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4">Catatan</th>
                        <th class="py-3 px-4 text-center">Tindak Lanjut</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-up-border-subtle">
                    @forelse($kasMatchings as $m)
                        <tr class="hover:bg-up-bg-hover/60 transition-colors">
                            <td class="py-3.5 px-4 font-mono text-up-text-secondary">{{ $m->tanggal->format('d/m/Y') }}</td>
                            <td class="py-3.5 px-4 text-up-text-secondary font-medium whitespace-nowrap">{{ $m->cabang?->nama ?? '-' }}</td>
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-up-text">{{ $m->akun?->nama ?? '-' }}</div>
                                <div class="text-xs text-up-text-muted font-mono">{{ $m->akun?->kode ?? '-' }}</div>
                            </td>
                            <td class="py-3.5 px-4 text-up-text-secondary">{{ $m->user?->name ?? 'Sistem' }}</td>
                            <td class="py-3.5 px-4 text-right tabular-nums font-mono text-up-text">Rp {{ number_format($m->saldo_sistem, 0, ',', '.') }}</td>
                            <td class="py-3.5 px-4 text-right tabular-nums font-mono text-up-text font-semibold">Rp {{ number_format($m->saldo_fisik, 0, ',', '.') }}</td>
                            <td class="py-3.5 px-4 text-right tabular-nums font-mono font-bold {{ abs($m->selisih) < 0.01 ? 'text-emerald-600 dark:text-emerald-400' : ($m->selisih > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-red-600 dark:text-red-400') }}">
                                {{ $m->selisih > 0 ? '+' : ($m->selisih < 0 ? '−' : '') }} Rp {{ number_format(abs($m->selisih), 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                @php
                                    $vMatch = match($m->status) {
                                        'cocok' => 'mint',
                                        'disesuaikan' => 'primary',
                                        default => 'danger'
                                    };
                                @endphp
                                <x-ui.badge :variant="$vMatch" size="sm">
                                    {{ $m->status === 'cocok' ? 'Cocok' : ($m->status === 'disesuaikan' ? 'Disesuaikan' : 'Selisih') }}
                                </x-ui.badge>
                            </td>
                            <td class="py-3.5 px-4 text-up-text-secondary max-w-xs truncate">{{ $m->catatan ?: '-' }}</td>
                            <td class="py-3.5 px-4 text-center">
                                @if($m->status === 'selisih' && ! $m->jurnal_id && auth()->user()?->can('akunting.approve'))
                                    <button type="button" wire:click="postingPenyesuaianKas({{ $m->id }})"
                                        class="min-h-[30px] px-2.5 py-1 rounded-lg bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs transition-colors cursor-pointer shadow-xs">
                                        Posting Penyesuaian
                                    </button>
                                @elseif($m->jurnal_id)
                                    <span class="text-xs text-emerald-600 dark:text-emerald-400 font-mono font-semibold">Jurnal #{{ $m->jurnal_id }}</span>
                                @else
                                    <span class="text-xs text-up-text-muted">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="py-10">
                                <x-ui.empty-state size="sm" icon="document" title="Belum Ada Riwayat Pencocokan Kas"
                                    description="Klik 'Rekonsiliasi / Opname Kas' untuk mencocokkan saldo kas fisik dengan sistem." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </x-ui.dual-scroll>
    </x-ui.card>
</div>
