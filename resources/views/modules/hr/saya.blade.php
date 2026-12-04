<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="min-w-0">
            <h1 class="text-2xl font-bold tracking-tight text-up-text">Portal HR &amp; Absensi Saya</h1>
            <p class="mt-1 text-sm text-up-text-secondary truncate">
                {{ $karyawan ? "{$karyawan->nama} ({$karyawan->nik}) — ".ucfirst($karyawan->jabatan).' ('.($karyawan->cabang?->nama ?? 'Pusat').')' : 'Informasi Akun Karyawan' }}
            </p>
        </div>
        @if($karyawan)
            <div class="flex items-center gap-2 shrink-0">
                <label for="saya-periode" class="text-xs font-semibold text-up-text-muted uppercase">Periode:</label>
                <input id="saya-periode" type="month" wire:model.live="periode"
                    class="rounded-xl border border-up-border bg-up-bg-surface text-base sm:text-sm font-semibold text-up-text focus:border-up-primary focus:outline-none min-h-[44px] py-1.5 px-3">
            </div>
        @endif
    </div>

    @if(! $karyawan)
        <x-ui.card class="text-center">
            <div class="py-4 space-y-3">
                <div class="w-12 h-12 mx-auto rounded-full bg-amber-500/12 border border-amber-500/25 text-amber-600 dark:text-amber-400 flex items-center justify-center" aria-hidden="true">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <p class="text-base font-semibold text-up-text">Akun Anda belum terhubung ke data karyawan aktif.</p>
                <p class="text-xs text-up-text-secondary max-w-md mx-auto">Silakan hubungi administrator atau HR untuk menghubungkan User login ini dengan Master Karyawan di menu HR &amp; Payroll.</p>
            </div>
        </x-ui.card>
    @else
        {{-- CARD 1: AKSI ABSENSI HARI INI --}}
        <div class="ui-v2 bg-up-bg-surface border border-emerald-500/30 rounded-2xl p-4 sm:p-5 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="space-y-1.5 min-w-0">
                <div class="flex items-center gap-2">
                    <span class="inline-flex w-2.5 h-2.5 rounded-full shrink-0 {{ $logHariIni?->jam_masuk ? 'bg-emerald-500' : 'bg-amber-500' }}" aria-hidden="true"></span>
                    <h2 class="text-sm font-bold uppercase tracking-wider text-up-text">Presensi Hari Ini &mdash; {{ now()->translatedFormat('l, d F Y') }}</h2>
                </div>
                <div class="text-xs text-up-text-secondary flex flex-wrap items-center gap-x-4 gap-y-1 pt-0.5">
                    <span>Masuk: <strong class="text-up-text tabular-nums font-mono">{{ $logHariIni?->jam_masuk ? substr($logHariIni->jam_masuk, 0, 5) : 'Belum absen' }}</strong></span>
                    <span>Keluar: <strong class="text-up-text tabular-nums font-mono">{{ $logHariIni?->jam_keluar ? substr($logHariIni->jam_keluar, 0, 5) : 'Belum absen' }}</strong></span>
                    <span>Status: <strong class="capitalize {{ $logHariIni?->status === 'terlambat' ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400' }}">{{ $logHariIni?->status ?? 'Belum' }}</strong></span>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @if(! $logHariIni?->jam_masuk)
                    <button type="button" wire:click="clockIn"
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 text-xs font-bold rounded-xl text-white bg-emerald-600 hover:bg-emerald-700 min-h-[44px] shadow-xs active:scale-[0.98] transition-colors cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" /></svg>
                        <span>Clock-In Sekarang</span>
                    </button>
                @elseif(! $logHariIni?->jam_keluar)
                    <button type="button" wire:click="clockOut"
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 text-xs font-bold rounded-xl text-white bg-sky-600 hover:bg-sky-700 min-h-[44px] shadow-xs active:scale-[0.98] transition-colors cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" /></svg>
                        <span>Clock-Out (Pulang)</span>
                    </button>
                @else
                    <span class="inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold rounded-xl bg-emerald-500/12 border border-emerald-500/25 text-emerald-700 dark:text-emerald-400 min-h-[44px]">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                        <span>Presensi Hari Ini Selesai</span>
                    </span>
                @endif
            </div>
        </div>

        {{-- CARD 1B: BAGI HASIL SAYA (teknisi non-gaji) --}}
        @if(($karyawan->metode_penghasilan ?? 'gaji') === 'bagi_hasil')
            <x-ui.card title="Bagi Hasil Jasa Saya — {{ $periode }}">
                <x-slot:action>
                    <x-ui.badge variant="amber" size="sm">Teknisi Non-Gaji</x-ui.badge>
                </x-slot:action>

                <div class="space-y-4">
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div class="p-3.5 rounded-xl text-center border border-up-border-subtle bg-up-bg-muted/60 min-w-0">
                            <p class="text-xl sm:text-2xl font-bold tabular-nums font-mono text-up-text">{{ $bagiHasil['jumlah_tiket'] ?? 0 }}</p>
                            <p class="text-xs font-semibold mt-0.5 text-up-text-secondary">Tiket Selesai</p>
                        </div>
                        <div class="p-3.5 rounded-xl text-center border border-amber-500/25 bg-amber-500/8 min-w-0">
                            <p class="text-lg sm:text-2xl font-bold tabular-nums font-mono text-amber-600 dark:text-amber-400 truncate">Rp {{ number_format($bagiHasil['pending'] ?? 0, 0, ',', '.') }}</p>
                            <p class="text-xs font-semibold mt-0.5 text-up-text-secondary">Menunggu Payout</p>
                        </div>
                        <div class="p-3.5 rounded-xl text-center border border-up-primary/25 bg-up-primary/8 min-w-0">
                            <p class="text-lg sm:text-2xl font-bold tabular-nums font-mono text-up-primary truncate">Rp {{ number_format($bagiHasil['disetujui'] ?? 0, 0, ',', '.') }}</p>
                            <p class="text-xs font-semibold mt-0.5 text-up-text-secondary">Disetujui</p>
                        </div>
                        <div class="p-3.5 rounded-xl text-center border border-emerald-500/25 bg-emerald-500/8 min-w-0">
                            <p class="text-lg sm:text-2xl font-bold tabular-nums font-mono text-emerald-600 dark:text-emerald-400 truncate">Rp {{ number_format($bagiHasil['cair'] ?? 0, 0, ',', '.') }}</p>
                            <p class="text-xs font-semibold mt-0.5 text-up-text-secondary">Sudah Dibayar</p>
                        </div>
                    </div>

                    @if($bagiHasilRows->isNotEmpty())
                        <x-ui.dual-scroll>
                            <table class="min-w-full divide-y divide-up-border-subtle text-xs">
                                <thead class="bg-up-bg-muted/60">
                                    <tr>
                                        <th class="px-3 py-2 text-left font-semibold text-up-text-muted">Tiket</th>
                                        <th class="px-3 py-2 text-right font-semibold text-up-text-muted">Total Jasa</th>
                                        <th class="px-3 py-2 text-right font-semibold text-up-text-muted">Persen</th>
                                        <th class="px-3 py-2 text-right font-semibold text-up-text-muted">Nominal</th>
                                        <th class="px-3 py-2 text-center font-semibold text-up-text-muted">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-up-border-subtle">
                                    @foreach($bagiHasilRows as $r)
                                        <tr class="hover:bg-up-bg-hover/60">
                                            <td class="px-3 py-2 font-mono text-up-text">{{ $r['no_tiket'] }}</td>
                                            <td class="px-3 py-2 text-right tabular-nums font-mono text-up-text-secondary">Rp {{ number_format($r['total_jasa'], 0, ',', '.') }}</td>
                                            <td class="px-3 py-2 text-right tabular-nums font-mono text-up-text-secondary">{{ number_format($r['persen'], 2, ',', '.') }}%</td>
                                            <td class="px-3 py-2 text-right tabular-nums font-mono font-semibold text-up-text">Rp {{ number_format($r['nominal'], 0, ',', '.') }}</td>
                                            <td class="px-3 py-2 text-center">
                                                @php
                                                    $vStatus = match($r['status']) {
                                                        'pending' => 'amber',
                                                        'disetujui' => 'primary',
                                                        'cair' => 'mint',
                                                        default => 'neutral',
                                                    };
                                                @endphp
                                                <x-ui.badge :variant="$vStatus" size="sm">{{ ucfirst($r['status']) }}</x-ui.badge>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </x-ui.dual-scroll>
                    @endif
                </div>
            </x-ui.card>
        @endif

        {{-- CARD 2: REKAP BULANAN & SLIP GAJI SAYA --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <x-ui.card title="Rekapitulasi Kehadiran ({{ $periode }})" class="md:col-span-2">
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                    @foreach([
                        ['hadir', 'Hadir', 'text-emerald-700 dark:text-emerald-400 bg-emerald-500/8 border-emerald-500/20'],
                        ['terlambat', 'Terlambat', 'text-amber-700 dark:text-amber-400 bg-amber-500/8 border-amber-500/20'],
                        ['absen', 'Absen', 'text-red-700 dark:text-red-400 bg-red-500/8 border-red-500/20'],
                        ['izin', 'Izin', 'text-sky-700 dark:text-sky-400 bg-sky-500/8 border-sky-500/20'],
                        ['cuti', 'Cuti', 'text-up-primary bg-up-primary/8 border-up-primary/20'],
                    ] as [$key, $label, $style])
                        <div class="p-3.5 {{ $style }} rounded-xl text-center border">
                            <p class="text-2xl font-bold tabular-nums font-mono">{{ $rekap[$key] ?? 0 }}</p>
                            <p class="text-xs font-semibold mt-0.5">{{ $label }}</p>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>

            <x-ui.card class="flex flex-col justify-between border-up-primary/30">
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs uppercase font-bold text-up-text-muted">Slip Gaji Saya</span>
                        @if($slip)
                            <x-ui.badge :variant="$slip->status === 'dibayar' ? 'mint' : 'blue'" size="sm">
                                {{ ucfirst($slip->status) }}
                            </x-ui.badge>
                        @else
                            <x-ui.badge variant="neutral" size="sm">Belum Dihitung</x-ui.badge>
                        @endif
                    </div>
                    <p class="text-xs text-up-text-muted font-mono mt-1">Periode {{ $periode }}</p>

                    @if($slip)
                        <div class="mt-3">
                            <span class="text-xs text-up-text-secondary">Total Take Home Pay (Net):</span>
                            <p class="text-2xl font-bold tabular-nums font-mono text-up-primary mt-0.5">Rp {{ number_format($slip->total_gaji, 0, ',', '.') }}</p>
                            <div class="text-xs text-up-text-secondary space-y-1 mt-3 pt-2.5 border-t border-up-border-subtle">
                                <div class="flex justify-between"><span>Pokok:</span><span class="tabular-nums font-mono text-up-text">Rp {{ number_format($slip->gaji_pokok, 0, ',', '.') }}</span></div>
                                <div class="flex justify-between text-emerald-600 dark:text-emerald-400"><span>Tunjangan:</span><span class="tabular-nums font-mono">+Rp {{ number_format($slip->total_tunjangan, 0, ',', '.') }}</span></div>
                                <div class="flex justify-between text-amber-600 dark:text-amber-400"><span>Komisi:</span><span class="tabular-nums font-mono">+Rp {{ number_format($slip->total_komisi, 0, ',', '.') }}</span></div>
                                <div class="flex justify-between text-red-600 dark:text-red-400"><span>Potongan:</span><span class="tabular-nums font-mono">-Rp {{ number_format($slip->total_potongan, 0, ',', '.') }}</span></div>
                            </div>
                        </div>
                    @else
                        <p class="text-xs text-up-text-muted mt-4 italic">Kalkulasi slip gaji untuk periode ini belum diproses oleh tim HR/Finance.</p>
                    @endif
                </div>

                @if($slip)
                    <button type="button" wire:click="bukaDetailSlip"
                        class="mt-4 w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 text-xs font-bold rounded-xl text-white bg-up-primary hover:opacity-90 shadow-xs transition-opacity min-h-[44px] cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                        <span>Lihat &amp; Cetak Slip Gaji</span>
                    </button>
                @endif
            </x-ui.card>
        </div>

        {{-- CARD 3: TABEL LOG ABSENSI & KPI --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <x-ui.card title="Riwayat Presensi Bulanan">
                <x-ui.dual-scroll>
                    <div class="max-h-96 overflow-y-auto">
                        <table class="min-w-full divide-y divide-up-border-subtle text-xs">
                            <thead class="bg-up-bg-muted/80 sticky top-0">
                                <tr>
                                    <th class="px-3 py-2 text-left font-semibold text-up-text-muted">Tanggal</th>
                                    <th class="px-3 py-2 text-center font-semibold text-up-text-muted">Masuk</th>
                                    <th class="px-3 py-2 text-center font-semibold text-up-text-muted">Keluar</th>
                                    <th class="px-3 py-2 text-left font-semibold text-up-text-muted">Shift</th>
                                    <th class="px-3 py-2 text-center font-semibold text-up-text-muted">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-up-border-subtle">
                                @forelse($logs as $a)
                                    <tr class="hover:bg-up-bg-hover/60">
                                        <td class="px-3 py-2 text-up-text font-medium whitespace-nowrap">{{ \Carbon\Carbon::parse($a->tanggal)->format('d M Y') }}</td>
                                        <td class="px-3 py-2 text-center tabular-nums font-mono text-up-text-secondary">{{ $a->jam_masuk ? substr($a->jam_masuk, 0, 5) : '-' }}</td>
                                        <td class="px-3 py-2 text-center tabular-nums font-mono text-up-text-secondary">{{ $a->jam_keluar ? substr($a->jam_keluar, 0, 5) : '-' }}</td>
                                        <td class="px-3 py-2 text-up-text-secondary">{{ $a->shift?->nama ?? 'Standar' }}</td>
                                        <td class="px-3 py-2 text-center">
                                            @php
                                                $vLog = match($a->status) {
                                                    'terlambat' => 'amber',
                                                    'absen' => 'danger',
                                                    'izin' => 'blue',
                                                    'cuti' => 'primary',
                                                    default => 'mint',
                                                };
                                            @endphp
                                            <x-ui.badge :variant="$vLog" size="sm">{{ ucfirst($a->status) }}</x-ui.badge>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-3 py-8">
                                            <x-ui.empty-state size="sm" icon="clock" title="Belum Ada Catatan Presensi" description="Belum ada catatan presensi pada periode ini." />
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-ui.dual-scroll>
            </x-ui.card>

            <x-ui.card title="Capaian KPI Periode Ini">
                <x-ui.dual-scroll>
                    <div class="max-h-96 overflow-y-auto">
                        <table class="min-w-full divide-y divide-up-border-subtle text-xs">
                            <thead class="bg-up-bg-muted/80 sticky top-0">
                                <tr>
                                    <th class="px-3 py-2 text-left font-semibold text-up-text-muted">Indikator Kinerja</th>
                                    <th class="px-3 py-2 text-right font-semibold text-up-text-muted">Aktual</th>
                                    <th class="px-3 py-2 text-right font-semibold text-up-text-muted">Target</th>
                                    <th class="px-3 py-2 text-center font-semibold text-up-text-muted">Capaian</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-up-border-subtle">
                                @forelse($kpi as $h)
                                    <tr class="hover:bg-up-bg-hover/60">
                                        <td class="px-3 py-2 font-medium text-up-text">{{ $h->metric?->nama ?? '-' }}</td>
                                        <td class="px-3 py-2 text-right tabular-nums font-mono text-up-text-secondary">
                                            {{ number_format((float) $h->nilai_aktual, 0, ',', '.') }} {{ $h->metric?->satuan }}
                                        </td>
                                        <td class="px-3 py-2 text-right tabular-nums font-mono text-up-text-muted">
                                            {{ number_format((float) ($h->metric?->target ?? 0), 0, ',', '.') }} {{ $h->metric?->satuan }}
                                        </td>
                                        <td class="px-3 py-2 text-center">
                                            @php
                                                $persen = (float) $h->persen_capaian;
                                                $vKpi = $persen >= 100 ? 'mint' : ($persen >= 70 ? 'amber' : 'danger');
                                            @endphp
                                            <x-ui.badge :variant="$vKpi" size="sm" class="tabular-nums font-mono">{{ number_format($persen, 1, ',', '.') }}%</x-ui.badge>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-3 py-8">
                                            <x-ui.empty-state size="sm" icon="document" title="Belum Ada Evaluasi KPI" description="Belum ada evaluasi KPI untuk periode ini." />
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-ui.dual-scroll>
            </x-ui.card>
        </div>

        {{-- MODAL SLIP GAJI SAYA --}}
        @if($showDetailSlipModal && $detailSlip)
            @teleport('body')
            <div class="ui-v2 fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-950/60 print:p-0 print:bg-white"
                 role="dialog"
                 aria-modal="true"
                 aria-labelledby="saya-slip-modal-title"
                 wire:keydown.escape="tutupDetailSlip">
                <div class="max-w-lg w-full p-5 sm:p-6 space-y-5 bg-up-bg-surface border border-up-border rounded-2xl shadow-2xl print:border-none print:shadow-none print:max-w-none">
                    <div class="flex items-center justify-between border-b border-up-border-subtle pb-3 gap-3">
                        <div class="min-w-0">
                            <h3 id="saya-slip-modal-title" class="text-lg font-bold text-up-text">Slip Gaji Karyawan</h3>
                            <p class="text-xs text-up-text-muted font-mono">Periode: {{ $detailSlip['periode'] }}</p>
                        </div>
                        <div class="flex items-center gap-2 print:hidden shrink-0">
                            <a href="{{ route('hr.slip.print', $detailSlip['id']) }}" target="_blank"
                               class="min-h-[36px] inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-xl bg-up-primary hover:opacity-90 text-white transition-opacity cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                                <span>Cetak Slip</span>
                            </a>
                            <button type="button" wire:click="tutupDetailSlip" aria-label="Tutup modal"
                                class="min-h-[36px] min-w-[36px] rounded-xl text-up-text-muted hover:text-up-text hover:bg-up-bg-hover flex items-center justify-center cursor-pointer">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs bg-up-bg-muted/60 border border-up-border-subtle p-3.5 rounded-xl">
                        <div><span class="text-up-text-muted">Nama:</span><p class="font-semibold text-up-text mt-0.5">{{ $detailSlip['karyawan_nama'] }}</p></div>
                        <div><span class="text-up-text-muted">NIK:</span><p class="font-semibold text-up-text font-mono mt-0.5">{{ $detailSlip['karyawan_nik'] }}</p></div>
                        <div><span class="text-up-text-muted">Jabatan &amp; Cabang:</span><p class="font-semibold text-up-text capitalize mt-0.5">{{ $detailSlip['karyawan_jabatan'] }} ({{ $detailSlip['karyawan_cabang'] }})</p></div>
                        <div><span class="text-up-text-muted">Rekening:</span><p class="font-semibold text-up-text font-mono mt-0.5">{{ $detailSlip['rekening_bank'] }}</p></div>
                    </div>

                    <div class="space-y-2 text-xs">
                        <div class="flex justify-between py-1.5 border-b border-up-border-subtle">
                            <span class="text-up-text-secondary">Gaji Pokok:</span>
                            <span class="font-semibold tabular-nums font-mono text-up-text">Rp {{ number_format($detailSlip['gaji_pokok'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between py-1.5 border-b border-up-border-subtle">
                            <span class="text-emerald-600 dark:text-emerald-400">Tunjangan &amp; Insentif:</span>
                            <span class="font-semibold tabular-nums font-mono text-emerald-600 dark:text-emerald-400">+Rp {{ number_format($detailSlip['total_tunjangan'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between py-1.5 border-b border-up-border-subtle">
                            <span class="text-amber-600 dark:text-amber-400">Komisi:</span>
                            <span class="font-semibold tabular-nums font-mono text-amber-600 dark:text-amber-400">+Rp {{ number_format($detailSlip['total_komisi'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between py-1.5 border-b border-up-border-subtle">
                            <span class="text-red-600 dark:text-red-400">Potongan:</span>
                            <span class="font-semibold tabular-nums font-mono text-red-600 dark:text-red-400">-Rp {{ number_format($detailSlip['total_potongan'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between py-2.5 mt-2 bg-up-primary/10 border border-up-primary/25 p-3 rounded-xl text-sm font-bold text-up-primary">
                            <span>Total Take Home Pay (Net):</span>
                            <span class="tabular-nums font-mono">Rp {{ number_format($detailSlip['total_gaji'], 0, ',', '.') }}</span>
                        </div>
                    </div>

                    @if(!empty($detailSlip['komisi_details']))
                        <div class="pt-2 border-t border-up-border-subtle space-y-1.5">
                            <span class="text-xs font-bold uppercase text-up-text-muted">Rincian Komisi ({{ count($detailSlip['komisi_details']) }} tiket):</span>
                            <div class="max-h-28 overflow-y-auto divide-y divide-up-border-subtle text-xs">
                                @foreach($detailSlip['komisi_details'] as $kd)
                                    <div class="flex justify-between py-1.5 text-up-text-secondary">
                                        <span class="font-mono">{{ $kd['no_tiket'] }} ({{ $kd['jenis'] }})</span>
                                        <span class="tabular-nums font-mono font-medium text-amber-600 dark:text-amber-400">+Rp {{ number_format($kd['nominal'], 0, ',', '.') }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="flex items-center justify-between text-xs text-up-text-muted pt-2 border-t border-up-border-subtle print:hidden">
                        <div>Status: <span class="font-bold uppercase text-up-text">{{ $detailSlip['status'] }}</span></div>
                        <button type="button" wire:click="tutupDetailSlip" class="px-4 py-2 text-xs font-semibold rounded-xl border border-up-border text-up-text-secondary hover:bg-up-bg-hover min-h-[40px] inline-flex items-center justify-center cursor-pointer">Tutup</button>
                    </div>
                </div>
            </div>
            @endteleport
        @endif
    @endif
</div>
