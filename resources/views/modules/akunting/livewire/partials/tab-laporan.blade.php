<div class="space-y-6">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Laba Rugi --}}
        <x-ui.card title="Laba Rugi" :subtitle="($cakupanLaporan === 'konsolidasi' ? '[Konsolidasi Seluruh Cabang] ' : '') . 'Periode ' . $periodeDari . ' — ' . $periodeSampai">
            <div class="space-y-4">
                <div>
                    <p class="text-xs text-emerald-700 dark:text-emerald-400 uppercase font-bold mb-1.5">Pendapatan</p>
                    @forelse($labaRugi['pendapatan'] as $p)
                        @php
                            $pNama = is_array($p) ? ($p['nama'] ?? $p['akun'] ?? '') : (is_object($p) ? ($p->nama ?? $p->akun ?? '') : (string) $p);
                            $pKode = is_array($p) ? ($p['kode'] ?? '') : (is_object($p) ? ($p->kode ?? '') : '');
                            $pTotal = is_array($p) ? ($p['total'] ?? 0) : (is_object($p) ? ($p->total ?? 0) : 0);
                        @endphp
                        <div class="flex justify-between gap-2 text-xs py-1.5 border-b border-up-border-subtle">
                            <span class="text-up-text-secondary">{{ $pNama }} @if($pKode)<span class="text-up-text-muted font-mono">({{ $pKode }})</span>@endif</span>
                            <span class="font-bold text-up-text tabular-nums font-mono shrink-0">Rp {{ number_format($pTotal, 0, ',', '.') }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-up-text-muted py-1">Belum ada pendapatan di periode ini.</p>
                    @endforelse
                    <div class="flex justify-between text-xs font-bold pt-2 mt-1">
                        <span class="text-emerald-700 dark:text-emerald-400">Total Pendapatan</span>
                        <span class="text-emerald-700 dark:text-emerald-400 tabular-nums font-mono">Rp {{ number_format($labaRugi['total_pendapatan'] ?? 0, 0, ',', '.') }}</span>
                    </div>
                </div>

                <div>
                    <p class="text-xs text-red-600 dark:text-red-400 uppercase font-bold mb-1.5">Beban</p>
                    @forelse($labaRugi['beban'] as $b)
                        @php
                            $bNama = is_array($b) ? ($b['nama'] ?? $b['akun'] ?? '') : (is_object($b) ? ($b->nama ?? $b->akun ?? '') : (string) $b);
                            $bKode = is_array($b) ? ($b['kode'] ?? '') : (is_object($b) ? ($b->kode ?? '') : '');
                            $bTotal = is_array($b) ? ($b['total'] ?? 0) : (is_object($b) ? ($b->total ?? 0) : 0);
                        @endphp
                        <div class="flex justify-between gap-2 text-xs py-1.5 border-b border-up-border-subtle">
                            <span class="text-up-text-secondary">{{ $bNama }} @if($bKode)<span class="text-up-text-muted font-mono">({{ $bKode }})</span>@endif</span>
                            <span class="font-bold text-up-text tabular-nums font-mono shrink-0">Rp {{ number_format($bTotal, 0, ',', '.') }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-up-text-muted py-1">Belum ada beban di periode ini.</p>
                    @endforelse
                    <div class="flex justify-between text-xs font-bold pt-2 mt-1">
                        <span class="text-red-600 dark:text-red-400">Total Beban</span>
                        <span class="text-red-600 dark:text-red-400 tabular-nums font-mono">Rp {{ number_format($labaRugi['total_beban'] ?? 0, 0, ',', '.') }}</span>
                    </div>
                </div>

                <div class="p-4 rounded-2xl {{ $labaRugi['laba_bersih'] >= 0 ? 'bg-emerald-500/10 border border-emerald-500/25' : 'bg-red-500/10 border border-red-500/25' }} flex justify-between items-center gap-3">
                    <span class="text-xs font-bold {{ $labaRugi['laba_bersih'] >= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }} uppercase">Laba Bersih</span>
                    <span class="text-xl sm:text-2xl font-bold tabular-nums font-mono {{ $labaRugi['laba_bersih'] >= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">
                        {{ $labaRugi['laba_bersih'] >= 0 ? '+' : '-' }} Rp {{ number_format(abs($labaRugi['laba_bersih']), 0, ',', '.') }}
                    </span>
                </div>
            </div>
        </x-ui.card>

        {{-- Neraca --}}
        <x-ui.card title="Neraca" :subtitle="($cakupanLaporan === 'konsolidasi' ? '[Konsolidasi Seluruh Cabang] ' : '') . 'Saldo kumulatif s/d ' . $neraca['sampai_tanggal']">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="p-3 rounded-xl bg-up-bg-muted/50 border border-up-border-subtle">
                    <p class="text-xs text-up-text-muted uppercase font-bold mb-2">Aset</p>
                    @forelse($neraca['aset'] as $a)
                        @if(!is_array($a) && !is_object($a)) @continue @endif
                        @php
                            $aNama = is_array($a) ? ($a['nama'] ?? '') : ($a->nama ?? '');
                            $aSaldo = is_array($a) ? ($a['saldo'] ?? 0) : ($a->saldo ?? 0);
                        @endphp
                        <div class="flex justify-between gap-2 text-xs py-0.5">
                            <span class="text-up-text-secondary truncate">{{ $aNama }}</span>
                            <span class="text-up-text tabular-nums font-mono font-semibold shrink-0">{{ number_format($aSaldo, 0, ',', '.') }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-up-text-muted">Kosong</p>
                    @endforelse
                    <div class="border-t border-up-border-subtle mt-2 pt-1.5 flex justify-between text-xs font-bold gap-1">
                        <span class="text-up-text-secondary">Total</span>
                        <span class="text-up-text tabular-nums font-mono">Rp {{ number_format($neraca['total_aset'] ?? 0, 0, ',', '.') }}</span>
                    </div>
                </div>

                <div class="p-3 rounded-xl bg-up-bg-muted/50 border border-up-border-subtle">
                    <p class="text-xs text-up-text-muted uppercase font-bold mb-2">Kewajiban</p>
                    @forelse($neraca['kewajiban'] as $kw)
                        @if(!is_array($kw) && !is_object($kw)) @continue @endif
                        @php
                            $kwNama = is_array($kw) ? ($kw['nama'] ?? '') : ($kw->nama ?? '');
                            $kwSaldo = is_array($kw) ? ($kw['saldo'] ?? 0) : ($kw->saldo ?? 0);
                        @endphp
                        <div class="flex justify-between gap-2 text-xs py-0.5">
                            <span class="text-up-text-secondary truncate">{{ $kwNama }}</span>
                            <span class="text-up-text tabular-nums font-mono font-semibold shrink-0">{{ number_format($kwSaldo, 0, ',', '.') }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-up-text-muted">Kosong</p>
                    @endforelse
                    <div class="border-t border-up-border-subtle mt-2 pt-1.5 flex justify-between text-xs font-bold gap-1">
                        <span class="text-up-text-secondary">Total</span>
                        <span class="text-up-text tabular-nums font-mono">Rp {{ number_format($neraca['total_kewajiban'] ?? 0, 0, ',', '.') }}</span>
                    </div>
                </div>

                <div class="p-3 rounded-xl bg-up-bg-muted/50 border border-up-border-subtle">
                    <p class="text-xs text-up-text-muted uppercase font-bold mb-2">Ekuitas</p>
                    @forelse($neraca['ekuitas'] as $e)
                        @if(!is_array($e) && !is_object($e)) @continue @endif
                        @php
                            $eNama = is_array($e) ? ($e['nama'] ?? '') : ($e->nama ?? '');
                            $eSaldo = is_array($e) ? ($e['saldo'] ?? 0) : ($e->saldo ?? 0);
                        @endphp
                        <div class="flex justify-between gap-2 text-xs py-0.5">
                            <span class="text-up-text-secondary truncate">{{ $eNama }}</span>
                            <span class="text-up-text tabular-nums font-mono font-semibold shrink-0">{{ number_format($eSaldo, 0, ',', '.') }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-up-text-muted">Kosong</p>
                    @endforelse
                    <div class="flex justify-between gap-2 text-xs py-0.5">
                        <span class="text-up-text-secondary truncate">Laba Periode Berjalan</span>
                        <span class="text-up-text tabular-nums font-mono font-semibold shrink-0">{{ number_format($neraca['laba_periode_berjalan'], 0, ',', '.') }}</span>
                    </div>
                    <div class="border-t border-up-border-subtle mt-2 pt-1.5 flex justify-between text-xs font-bold gap-1">
                        <span class="text-up-text-secondary">Total</span>
                        <span class="text-up-text tabular-nums font-mono">Rp {{ number_format($neraca['total_ekuitas_bersama_laba'], 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>

            @php $balanceOk = (bool) $neraca['balance']; $selisihNeraca = (float) $neraca['selisih']; @endphp
            <div class="mt-4 p-3 rounded-xl {{ $balanceOk ? 'bg-emerald-500/10 border border-emerald-500/25' : 'bg-red-500/10 border border-red-500/25' }} flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="w-2 h-2 rounded-full {{ $balanceOk ? 'bg-emerald-500' : 'bg-red-500' }}" aria-hidden="true"></span>
                    <span class="{{ $balanceOk ? 'text-emerald-700 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }} font-semibold">
                        {{ $balanceOk ? 'SEIMBANG — Aset = Kewajiban + Ekuitas + Laba Periode Berjalan' : 'TIDAK SEIMBANG — Aset ≠ Kewajiban + Ekuitas + Laba Periode Berjalan' }}
                    </span>
                    <span class="tabular-nums font-mono {{ $balanceOk ? 'text-emerald-700 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }} font-semibold">
                        Selisih: {{ $selisihNeraca > 0 ? '+' : ($selisihNeraca < 0 ? '−' : '') }} Rp {{ number_format(abs($selisihNeraca), 0, ',', '.') }}
                    </span>
                </div>
                <button type="button" wire:click="jalankanDiagnosa"
                    class="min-h-[36px] px-3 py-1.5 rounded-lg {{ $balanceOk ? 'bg-emerald-600 text-white' : 'bg-red-600 text-white' }} font-bold text-xs hover:opacity-90 transition-opacity cursor-pointer flex items-center justify-center gap-1.5 shadow-xs whitespace-nowrap shrink-0">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                    <span>Diagnosa Cerdas</span>
                </button>
            </div>
            <p class="mt-2 text-xs text-up-text-muted">
                Angka saldo kumulatif sejak awal pembukuan s/d {{ $neraca['sampai_tanggal'] }} &mdash; bukan perubahan periode.
            </p>
        </x-ui.card>

        {{-- Arus Kas --}}
        <x-ui.card title="Laporan Arus Kas" :subtitle="($cakupanLaporan === 'konsolidasi' ? '[Konsolidasi Seluruh Cabang] ' : '') . 'Metode Tidak Langsung — ' . $periodeDari . ' s.d. ' . $periodeSampai" class="lg:col-span-2">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="p-4 rounded-xl bg-up-bg-muted/50 border border-up-border-subtle">
                    <p class="text-xs text-emerald-700 dark:text-emerald-400 uppercase font-bold mb-2">Arus Kas Operasi</p>
                    <div class="space-y-1.5 text-xs">
                        <div class="flex justify-between gap-2">
                            <span class="text-up-text-secondary">Laba bersih</span>
                            <span class="font-semibold text-up-text tabular-nums font-mono">Rp {{ number_format($arusKas['laba_bersih'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-up-text-secondary">Beban depresiasi (non-kas)</span>
                            <span class="font-semibold text-emerald-600 dark:text-emerald-400 tabular-nums font-mono">+{{ number_format($arusKas['penyesuaian']['beban_depresiasi'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-up-text-secondary">Kenaikan piutang</span>
                            <span class="font-semibold text-red-600 dark:text-red-400 tabular-nums font-mono">({{ number_format($arusKas['penyesuaian']['kenaikan_piutang'], 0, ',', '.') }})</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-up-text-secondary">Kenaikan persediaan</span>
                            <span class="font-semibold text-red-600 dark:text-red-400 tabular-nums font-mono">({{ number_format($arusKas['penyesuaian']['kenaikan_persediaan'], 0, ',', '.') }})</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-up-text-secondary">Kenaikan utang</span>
                            <span class="font-semibold text-emerald-600 dark:text-emerald-400 tabular-nums font-mono">+{{ number_format($arusKas['penyesuaian']['kenaikan_utang'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-up-text-secondary">Perubahan akun lain</span>
                            <span class="font-semibold text-up-text tabular-nums font-mono">{{ number_format($arusKas['penyesuaian']['perubahan_akun_lain'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between pt-2 border-t border-up-border-subtle font-bold mt-2">
                            <span class="text-emerald-700 dark:text-emerald-400">Kas dari operasi</span>
                            <span class="text-emerald-700 dark:text-emerald-400 tabular-nums font-mono">Rp {{ number_format($arusKas['arus_kas_operasi'], 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>

                <div class="p-4 rounded-xl bg-up-bg-muted/50 border border-up-border-subtle">
                    <p class="text-xs text-up-accent uppercase font-bold mb-2">Arus Kas Investasi</p>
                    <div class="space-y-1.5 text-xs">
                        <div class="flex justify-between gap-2">
                            <span class="text-up-text-secondary">Pembelian aset tetap &amp; peralatan</span>
                            <span class="font-semibold text-up-accent tabular-nums font-mono">Rp {{ number_format($arusKas['arus_kas_investasi'], 0, ',', '.') }}</span>
                        </div>
                        <p class="text-xs text-up-text-muted mt-3">Beban pendapatan &amp; pembelian aset jangka panjang periode ini.</p>
                    </div>
                </div>

                <div class="p-4 rounded-xl bg-up-bg-muted/50 border border-up-border-subtle">
                    <p class="text-xs text-up-primary uppercase font-bold mb-2">Arus Kas Pendanaan</p>
                    <div class="space-y-1.5 text-xs">
                        <div class="flex justify-between gap-2">
                            <span class="text-up-text-secondary">Setoran modal / laba</span>
                            <span class="font-semibold text-up-primary tabular-nums font-mono">Rp {{ number_format($arusKas['arus_kas_pendanaan'], 0, ',', '.') }}</span>
                        </div>
                        <p class="text-xs text-up-text-muted mt-3">Perubahan ekuitas &amp; laba ditahan periode ini.</p>
                    </div>
                </div>
            </div>

            <div class="mt-4 p-4 rounded-2xl bg-up-bg-muted/50 border border-up-border-subtle flex justify-between items-center gap-3">
                <span class="text-xs font-bold text-up-text uppercase tracking-wider">Kenaikan Kas Neto</span>
                <span class="text-xl sm:text-2xl font-bold tabular-nums font-mono {{ $arusKas['kenaikan_kas_neto'] >= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">
                    {{ $arusKas['kenaikan_kas_neto'] >= 0 ? '+' : '-' }} Rp {{ number_format(abs($arusKas['kenaikan_kas_neto']), 0, ',', '.') }}
                </span>
            </div>

            <div class="mt-3 p-4 rounded-2xl bg-up-bg-muted/50 border border-up-border-subtle">
                <p class="text-xs text-up-text-muted uppercase font-bold mb-2">Rekonsiliasi Kas/Bank</p>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-xs">
                    <div>
                        <p class="text-up-text-muted">Saldo awal</p>
                        <p class="font-semibold text-up-text tabular-nums font-mono">Rp {{ number_format($arusKas['rekonsiliasi']['saldo_awal_kas'], 0, ',', '.') }}</p>
                    </div>
                    <div>
                        <p class="text-up-text-muted">Mutasi kas aktual (GL)</p>
                        <p class="font-semibold text-up-text tabular-nums font-mono">Rp {{ number_format($arusKas['rekonsiliasi']['perubahan_kas_aktual'], 0, ',', '.') }}</p>
                    </div>
                    <div>
                        <p class="text-up-text-muted">Saldo akhir</p>
                        <p class="font-semibold text-up-text tabular-nums font-mono">Rp {{ number_format($arusKas['rekonsiliasi']['saldo_akhir_kas'], 0, ',', '.') }}</p>
                    </div>
                    <div>
                        <p class="text-up-text-muted">Selisih neto vs aktual</p>
                        <p class="font-bold tabular-nums font-mono {{ $arusKas['rekonsiliasi']['cocok'] ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">
                            {{ $arusKas['rekonsiliasi']['cocok'] ? 'COCOK' : 'Rp '.number_format($arusKas['rekonsiliasi']['selisih'], 0, ',', '.') }}
                        </p>
                    </div>
                </div>
            </div>
        </x-ui.card>
    </div>

    {{-- Riwayat Sesi Kas --}}
    <x-ui.card title="Riwayat Sesi Kas" subtitle="50 sesi terakhir — cabang aktif">
        @php $sumberLabel = ['manual' => 'Manual', 'legacy' => 'Legacy', 'carryover' => 'Lanjutan Shift']; @endphp
        <x-ui.data-table :headers="['Sesi', 'Kasir', 'Saldo Awal', 'Saldo Sistem', 'Saldo Fisik', 'Selisih', 'Sumber', 'Status', 'Dibuka', 'Ditutup']">
            @forelse($kasSesiRiwayat as $s)
                <tr class="hover:bg-up-bg-hover/60 transition-colors text-xs">
                    <td class="py-3.5 px-4 font-mono font-bold text-up-text">#{{ $s->id }}</td>
                    <td class="py-3.5 px-4 text-up-text font-medium">{{ $s->kasir }}</td>
                    <td class="py-3.5 px-4 tabular-nums font-mono text-up-text">Rp {{ number_format($s->saldo_awal, 0, ',', '.') }}</td>
                    <td class="py-3.5 px-4 tabular-nums font-mono text-up-text-secondary">{{ $s->saldo_akhir_sistem !== null ? 'Rp '.number_format($s->saldo_akhir_sistem, 0, ',', '.') : '-' }}</td>
                    <td class="py-3.5 px-4 tabular-nums font-mono text-up-text-secondary">{{ $s->saldo_akhir_fisik !== null ? 'Rp '.number_format($s->saldo_akhir_fisik, 0, ',', '.') : '-' }}</td>
                    <td class="py-3.5 px-4 tabular-nums font-mono {{ $s->selisih === null ? 'text-up-text-muted' : (abs($s->selisih) < 0.01 ? 'text-emerald-600 dark:text-emerald-400 font-semibold' : 'text-amber-600 dark:text-amber-400 font-semibold') }}">
                        {{ $s->selisih !== null ? ($s->selisih >= 0 ? '+' : '-') . ' Rp ' . number_format(abs($s->selisih), 0, ',', '.') : '-' }}
                    </td>
                    <td class="py-3.5 px-4">
                        <x-ui.badge :variant="$s->sumber === 'carryover' ? 'primary' : 'neutral'" size="sm">
                            {{ $sumberLabel[$s->sumber] ?? $s->sumber }}
                        </x-ui.badge>
                    </td>
                    <td class="py-3.5 px-4"><x-ui.badge :status="$s->status" size="sm" /></td>
                    <td class="py-3.5 px-4 text-up-text-secondary tabular-nums font-mono">{{ $s->dibuka_at ? \Carbon\Carbon::parse($s->dibuka_at)->format('d/m/Y H:i') : '-' }}</td>
                    <td class="py-3.5 px-4 text-up-text-secondary tabular-nums font-mono">{{ $s->ditutup_at ? \Carbon\Carbon::parse($s->ditutup_at)->format('d/m/Y H:i') : '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="py-10">
                        <x-ui.empty-state size="sm" icon="clock" title="Belum Ada Riwayat Sesi Kas" description="Belum ada riwayat sesi kas untuk cabang ini." />
                    </td>
                </tr>
            @endforelse
        </x-ui.data-table>
    </x-ui.card>
</div>
