<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-lg font-bold text-up-text flex items-center gap-2">
                <svg class="w-5 h-5 text-up-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                <span>Sistem Kecerdasan Diagnosa Neraca &amp; Integritas Transaksi</span>
            </h2>
            <p class="text-xs text-up-text-secondary mt-1">Audit otomatis seluruh transaksi (Jurnal, POS, Servis, WMS/PO, HR Payroll, Kas Laci) untuk mendeteksi penyebab ketidakseimbangan neraca dan membagikannya ke departemen terkait.</p>
        </div>
        <div class="shrink-0">
            <button type="button" wire:click="jalankanDiagnosa"
                class="min-h-[44px] px-4 py-2.5 rounded-xl bg-up-primary hover:opacity-90 text-white font-bold text-xs shadow-xs transition-opacity flex items-center gap-2 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                <span>Jalankan Ulang Diagnosa</span>
            </button>
        </div>
    </div>

    @if($hasilDiagnosa)
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="ui-v2 p-4 rounded-2xl {{ $hasilDiagnosa['is_balance'] ? 'bg-emerald-500/10 border border-emerald-500/25' : 'bg-red-500/10 border border-red-500/25' }} space-y-1">
                <span class="text-xs uppercase font-bold tracking-wider {{ $hasilDiagnosa['is_balance'] ? 'text-emerald-700 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">Status Neraca Saldo</span>
                <div class="text-xl font-bold {{ $hasilDiagnosa['is_balance'] ? 'text-emerald-700 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">
                    {{ $hasilDiagnosa['is_balance'] ? 'SEIMBANG' : 'TIDAK SEIMBANG' }}
                </div>
                <p class="text-xs text-up-text-secondary tabular-nums font-mono">
                    Selisih: {{ $hasilDiagnosa['selisih'] > 0 ? '+' : ($hasilDiagnosa['selisih'] < 0 ? '−' : '') }} Rp {{ number_format(abs($hasilDiagnosa['selisih']), 0, ',', '.') }}
                </p>
            </div>

            <div class="ui-v2 p-4 rounded-2xl bg-up-bg-surface border border-up-border space-y-1">
                <span class="text-xs uppercase font-bold tracking-wider text-up-text-muted">Skor Kesehatan Akuntansi</span>
                <div class="text-2xl font-bold tabular-nums font-mono {{ $hasilDiagnosa['skor_kesehatan'] >= 90 ? 'text-emerald-600 dark:text-emerald-400' : ($hasilDiagnosa['skor_kesehatan'] >= 70 ? 'text-amber-600 dark:text-amber-400' : 'text-red-600 dark:text-red-400') }}">
                    {{ $hasilDiagnosa['skor_kesehatan'] }}%
                </div>
                <p class="text-xs text-up-text-muted">Integritas double-entry &amp; sinkronisasi</p>
            </div>

            <div class="ui-v2 p-4 rounded-2xl bg-up-bg-surface border border-up-border space-y-1">
                <span class="text-xs uppercase font-bold tracking-wider text-up-text-muted">Temuan Anomali</span>
                <div class="text-2xl font-bold tabular-nums font-mono text-up-text">
                    {{ $hasilDiagnosa['total_temuan'] }} <span class="text-xs font-sans font-normal text-up-text-muted">isu</span>
                </div>
                <p class="text-xs text-up-text-secondary">
                    <span class="text-red-600 dark:text-red-400 font-bold">{{ $hasilDiagnosa['jumlah_kritis'] }} Kritis</span> &bull;
                    <span class="text-amber-600 dark:text-amber-400 font-bold">{{ $hasilDiagnosa['jumlah_peringatan'] }} Peringatan</span>
                </p>
            </div>

            <div class="ui-v2 p-4 rounded-2xl bg-up-bg-surface border border-up-border space-y-1">
                <span class="text-xs uppercase font-bold tracking-wider text-up-text-muted">Waktu Analisis</span>
                <div class="text-sm font-bold font-mono text-up-text mt-1">{{ $hasilDiagnosa['waktu_analisis'] }}</div>
                <p class="text-xs text-up-text-muted">Snapshot transaksi real-time</p>
            </div>
        </div>

        <div class="ui-v2 p-4 rounded-2xl border {{ $hasilDiagnosa['is_balance'] ? 'border-emerald-500/25 bg-emerald-500/8' : 'border-red-500/25 bg-red-500/8' }} space-y-2">
            <span class="text-xs font-bold uppercase tracking-wider {{ $hasilDiagnosa['is_balance'] ? 'text-emerald-700 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">
                Analisa Otomatis Sistem Cerdas:
            </span>
            <p class="text-xs text-up-text leading-relaxed font-medium">
                {{ $hasilDiagnosa['kesimpulan_ai'] }}
            </p>
        </div>

        <div>
            <h3 class="text-xs uppercase font-bold tracking-wider text-up-text-muted mb-3">Distribusi Tindak Lanjut per Bagian / Departemen</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                @foreach($hasilDiagnosa['ringkasan_bagian'] as $namaBagian => $dataBagian)
                    <div class="ui-v2 p-3.5 rounded-xl bg-up-bg-surface border border-up-border space-y-2">
                        <div class="text-xs font-bold text-up-text truncate" title="{{ $namaBagian }}">{{ $namaBagian }}</div>
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-up-text-muted">Total Isu:</span>
                            <span class="font-bold tabular-nums font-mono {{ $dataBagian['total'] > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400' }}">{{ $dataBagian['total'] }}</span>
                        </div>
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-up-text-muted">Kritis:</span>
                            <span class="font-bold tabular-nums font-mono {{ $dataBagian['kritis'] > 0 ? 'text-red-600 dark:text-red-400' : 'text-up-text-muted' }}">{{ $dataBagian['kritis'] }}</span>
                        </div>
                        <div class="pt-1.5 border-t border-up-border-subtle text-xs flex justify-between">
                            <span class="text-up-text-muted">Dampak:</span>
                            <span class="tabular-nums font-mono font-semibold text-up-text">Rp {{ number_format($dataBagian['dampak'], 0, ',', '.') }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <x-ui.card title="Daftar Temuan, Akar Penyebab &amp; Solusi Rekomendasi" subtitle="Daftar masalah yang perlu ditindaklanjuti untuk menjaga keseimbangan neraca">
            <div class="space-y-4">
                @forelse($hasilDiagnosa['daftar_temuan'] as $item)
                    <div class="p-4 rounded-xl bg-up-bg-muted/50 border {{ $item['tingkat'] === 'kritis' ? 'border-red-500/30' : 'border-amber-500/30' }} space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div class="flex items-center gap-2 flex-wrap">
                                <x-ui.badge :variant="$item['tingkat'] === 'kritis' ? 'danger' : 'amber'" size="sm">
                                    {{ strtoupper($item['tingkat']) }}
                                </x-ui.badge>
                                <h4 class="text-xs font-bold text-up-text">{{ $item['judul'] }}</h4>
                            </div>
                            <div class="flex items-center gap-3 flex-wrap">
                                <x-ui.badge variant="accent" size="sm">Bagian: {{ $item['bagian'] }}</x-ui.badge>
                                @if($item['dampak_nominal'] > 0)
                                    <span class="text-xs font-bold tabular-nums font-mono text-up-text">
                                        Dampak: Rp {{ number_format($item['dampak_nominal'], 0, ',', '.') }}
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="text-xs text-up-text-secondary space-y-1">
                            <p><strong class="text-up-text">Akar Masalah:</strong> {{ $item['penyebab'] }}</p>
                            <p><strong class="text-emerald-700 dark:text-emerald-400">Rekomendasi Tindakan:</strong> {{ $item['rekomendasi'] }}</p>
                        </div>

                        @if(!empty($item['solusi_otomatis_tersedia']) && !empty($item['auto_fix_key']) && auth()->user()?->can('akunting.approve'))
                            <div class="pt-2 border-t border-up-border-subtle flex justify-end">
                                <button type="button" wire:click="eksekusiSolusiDiagnosa('{{ $item['auto_fix_key'] }}', @js($item['payload'] ?? []))"
                                    class="min-h-[36px] px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition-colors cursor-pointer flex items-center gap-1.5 shadow-xs">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                                    <span>Tindak Lanjut Otomatis (Perbaiki)</span>
                                </button>
                            </div>
                        @endif
                    </div>
                @empty
                    <x-ui.empty-state size="sm" icon="check" title="Semua Seimbang &amp; Sinkron"
                        description="Tidak terdeteksi anomali apapun. Seluruh modul dan jurnal transaksi dalam keadaan seimbang." />
                @endforelse
            </div>
        </x-ui.card>
    @else
        <x-ui.card class="text-center">
            <div class="py-6 space-y-3">
                <p class="text-sm text-up-text-secondary font-medium">Klik tombol di bawah untuk menjalankan analisa menyeluruh pada seluruh transaksi aplikasi.</p>
                <button type="button" wire:click="jalankanDiagnosa"
                    class="min-h-[44px] px-5 py-2.5 rounded-xl bg-up-primary text-white font-bold text-xs shadow-xs hover:opacity-90 transition-opacity cursor-pointer">
                    Mulai Diagnosa Cerdas Sekarang
                </button>
            </div>
        </x-ui.card>
    @endif
</div>
