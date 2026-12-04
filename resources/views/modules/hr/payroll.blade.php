<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
    {{-- Top Header & Quick Links --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-up-text">HR &amp; Payroll Management</h1>
            <p class="mt-1 text-sm text-up-text-secondary">Penggajian terpadu, master kompensasi karyawan, tunjangan, potongan, dan posting jurnal double-entry otomatis.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            @can('kelola-hr')
            <a href="/app/hr/komisi-skema" class="min-h-[40px] inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold rounded-xl border border-amber-500/30 bg-amber-500/8 text-amber-700 dark:text-amber-400 hover:bg-amber-500/15 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                <span>Skema Komisi</span>
            </a>
            <a href="/app/hr/absensi" class="min-h-[40px] inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold rounded-xl border border-emerald-500/30 bg-emerald-500/8 text-emerald-700 dark:text-emerald-400 hover:bg-emerald-500/15 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                <span>Absensi &amp; KPI</span>
            </a>
            @endcan
            @can('payroll.create')
            <button type="button" wire:click="bukaBuatPeriode"
                class="min-h-[40px] inline-flex items-center gap-1.5 px-4 py-2 text-xs sm:text-sm font-semibold rounded-xl shadow-xs text-white bg-up-primary hover:opacity-90 active:scale-[0.98] transition-opacity cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                <span>Buat Periode Baru</span>
            </button>
            @endcan
        </div>
    </div>

    {{-- Navigation Tabs --}}
    <div class="flex items-center gap-2 border-b border-up-border-subtle pb-3 overflow-x-auto no-scrollbar">
        <a
            href="{{ url('/app/hr/payroll/payroll') }}"
            wire:click.prevent="setTab('payroll')"
            class="min-h-[40px] inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold transition-colors cursor-pointer whitespace-nowrap shrink-0 {{ $activeTab === 'payroll' ? 'bg-up-primary text-white shadow-xs' : 'text-up-text-secondary hover:bg-up-bg-hover hover:text-up-text' }}">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" /></svg>
            <span>Pemrosesan Payroll &amp; Slip</span>
        </a>
        <a
            href="{{ url('/app/hr/payroll/karyawan') }}"
            wire:click.prevent="setTab('karyawan')"
            class="min-h-[40px] inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold transition-colors cursor-pointer whitespace-nowrap shrink-0 {{ $activeTab === 'karyawan' ? 'bg-up-primary text-white shadow-xs' : 'text-up-text-secondary hover:bg-up-bg-hover hover:text-up-text' }}">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
            <span>Pengaturan Gaji &amp; Komponen Karyawan</span>
        </a>
    </div>

    {{-- TAB 1: PEMROSESAN PAYROLL --}}
    @if($activeTab === 'payroll')
        <x-ui.card>
            <div class="space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between pb-3 border-b border-up-border-subtle gap-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs uppercase font-bold text-up-text-muted">Status Periode {{ $periode }}:</span>
                        @php
                            $pStatus = $periodeRecord?->status ?? 'draft';
                            $vPeriode = match($pStatus) {
                                'draft' => 'amber',
                                'selesai' => 'blue',
                                'dibayar' => 'mint',
                                default => 'neutral'
                            };
                        @endphp
                        <x-ui.badge :variant="$vPeriode" size="sm">{{ strtoupper($pStatus) }}</x-ui.badge>
                        @if($approvalRequest)
                            <span class="text-xs text-up-text-muted">|</span>
                            <span class="text-xs text-up-text-secondary">Approval Engine:</span>
                            <x-ui.badge :variant="$approvalRequest->status === 'disetujui' ? 'mint' : 'amber'" size="sm">
                                {{ ucfirst($approvalRequest->status) }}
                            </x-ui.badge>
                        @endif
                    </div>
                    <button type="button" wire:click="bukaBuatPeriode" class="text-xs font-semibold text-up-primary hover:underline self-start sm:self-auto cursor-pointer">
                        + Buat Periode Baru
                    </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-up-text-muted mb-1.5">Pilih Periode Penggajian</label>
                        <select wire:model.live="periode"
                            class="block w-full rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-sm min-h-[44px] px-3 py-2">
                            <option value="">-- Pilih Periode --</option>
                            @foreach($periodeList as $id => $label)
                                <option value="{{ $label }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-up-text-muted mb-1.5">Filter Cabang</label>
                        <select wire:model.live="cabangFilter"
                            class="block w-full rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-sm min-h-[44px] px-3 py-2">
                            <option value="semua">Semua Cabang</option>
                            @foreach($cabangList as $cab)
                                <option value="{{ $cab->id }}">{{ $cab->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-up-text-muted mb-1.5">Filter Status Slip</label>
                        <select wire:model.live="statusFilter"
                            class="block w-full rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-sm min-h-[44px] px-3 py-2">
                            <option value="semua">Semua Status</option>
                            <option value="draft">Draft</option>
                            <option value="approved">Approved / Disetujui</option>
                            <option value="dibayar">Dibayar</option>
                        </select>
                    </div>
                    <div class="flex flex-wrap sm:flex-nowrap items-center gap-2 pt-2 sm:pt-0">
                        <button type="button" wire:click="hitungDraft"
                            @if(in_array($periodeRecord?->status ?? '', ['selesai', 'dibayar'], true)) disabled @endif
                            class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2.5 text-xs font-semibold rounded-xl text-white bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 disabled:cursor-not-allowed min-h-[44px] shadow-xs transition-colors active:scale-[0.98] cursor-pointer">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>
                            <span class="truncate">Draft</span>
                        </button>
                        <button type="button" wire:click="bukaApproveModal"
                            @if(($periodeRecord?->status ?? '') === 'dibayar') disabled @endif
                            class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2.5 text-xs font-semibold rounded-xl text-white bg-sky-600 hover:bg-sky-700 disabled:opacity-50 disabled:cursor-not-allowed min-h-[44px] shadow-xs transition-colors active:scale-[0.98] cursor-pointer">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            <span class="truncate">Approve</span>
                        </button>
                        <button type="button" wire:click="bukaBayarModal"
                            @if(($periodeRecord?->status ?? '') !== 'selesai') disabled @endif
                            class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2.5 text-xs font-semibold rounded-xl text-white bg-up-primary hover:opacity-90 disabled:opacity-50 disabled:cursor-not-allowed min-h-[44px] shadow-xs transition-opacity active:scale-[0.98] cursor-pointer">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                            <span class="truncate">Bayar</span>
                        </button>
                    </div>
                </div>
            </div>
        </x-ui.card>

        @if($totalGaji > 0)
            <x-ui.card class="border-up-primary/30">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <span class="text-xs uppercase font-semibold text-up-text-muted">Total Pengeluaran Payroll Periode {{ $periode }}</span>
                        <p class="text-2xl font-bold tabular-nums font-mono text-up-primary mt-0.5">Rp {{ number_format($totalGaji, 0, ',', '.') }}</p>
                        <span class="text-xs text-up-text-secondary">Mencakup {{ count($slips) }} karyawan (Gaji Pokok, Tunjangan, Komisi, dipotong Disiplin &amp; Kasbon)</span>
                    </div>
                    <div class="text-xs text-up-text-secondary space-y-1 bg-up-bg-muted/60 border border-up-border-subtle p-3 rounded-xl">
                        <p class="font-semibold text-up-text">Kesesuaian Akuntansi Jurnal:</p>
                        <p>&bull; Finalisasi: <span class="font-mono text-up-text">D 520-01, D 520-09 / K 210-02 (Utang Gaji)</span></p>
                        <p>&bull; Pembayaran: <span class="font-mono text-up-text">D 210-02 / K 110-01 (Kas/Bank)</span></p>
                    </div>
                </div>
            </x-ui.card>
        @endif

        <x-ui.card padding="p-0" class="overflow-hidden">
            <x-ui.dual-scroll>
                <table class="min-w-full divide-y divide-up-border-subtle">
                    <thead class="bg-up-bg-muted/60">
                        <tr>
                            <th class="px-5 py-3.5 text-left text-xs font-semibold text-up-text-muted uppercase tracking-wider">Karyawan</th>
                            <th class="px-4 py-3.5 text-left text-xs font-semibold text-up-text-muted uppercase tracking-wider">Jabatan &amp; Cabang</th>
                            <th class="px-4 py-3.5 text-right text-xs font-semibold text-up-text-muted uppercase tracking-wider">Gaji Pokok</th>
                            <th class="px-4 py-3.5 text-right text-xs font-semibold text-up-text-muted uppercase tracking-wider">Tunjangan</th>
                            <th class="px-4 py-3.5 text-right text-xs font-semibold text-up-text-muted uppercase tracking-wider">Potongan</th>
                            <th class="px-4 py-3.5 text-right text-xs font-semibold text-up-text-muted uppercase tracking-wider">Komisi</th>
                            <th class="px-4 py-3.5 text-right text-xs font-semibold text-up-text-muted uppercase tracking-wider">Net Gaji</th>
                            <th class="px-4 py-3.5 text-center text-xs font-semibold text-up-text-muted uppercase tracking-wider">Status</th>
                            <th class="px-4 py-3.5 text-center text-xs font-semibold text-up-text-muted uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-up-border-subtle text-sm">
                        @forelse($slips as $slip)
                            <tr class="hover:bg-up-bg-hover/60 transition-colors">
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <div class="font-semibold text-up-text">{{ $slip['karyawan_nama'] }}</div>
                                    <div class="text-xs text-up-text-muted font-mono">{{ $slip['karyawan_nik'] }}</div>
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap">
                                    <div class="text-up-text capitalize">{{ $slip['karyawan_jabatan'] }}</div>
                                    <div class="text-xs text-up-text-muted">{{ $slip['karyawan_cabang'] }}</div>
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap text-right tabular-nums font-mono text-up-text">
                                    Rp {{ number_format($slip['gaji_pokok'], 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap text-right tabular-nums font-mono text-emerald-600 dark:text-emerald-400">
                                    +Rp {{ number_format($slip['total_tunjangan'], 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap text-right tabular-nums font-mono text-red-600 dark:text-red-400">
                                    -Rp {{ number_format($slip['total_potongan'], 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap text-right tabular-nums font-mono text-amber-600 dark:text-amber-400">
                                    +Rp {{ number_format($slip['total_komisi'], 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap text-right tabular-nums font-mono font-bold text-up-primary">
                                    Rp {{ number_format($slip['total_gaji'], 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap text-center">
                                    @php
                                        $vSlip = match($slip['status']) {
                                            'draft' => 'amber',
                                            'approved', 'disetujui' => 'blue',
                                            'dibayar' => 'mint',
                                            default => 'neutral'
                                        };
                                    @endphp
                                    <x-ui.badge :variant="$vSlip" size="sm">{{ ucfirst($slip['status']) }}</x-ui.badge>
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap text-center">
                                    <button type="button" wire:click="bukaDetailSlip({{ $slip['id'] }})"
                                        class="min-h-[34px] inline-flex items-center gap-1 px-3 py-1.5 text-xs font-medium rounded-lg border border-up-border text-up-text bg-up-bg-muted hover:bg-up-bg-hover transition-colors cursor-pointer">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                        <span>Rincian</span>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-6 py-12">
                                    <x-ui.empty-state
                                        size="sm"
                                        icon="document"
                                        title="Belum Ada Slip Gaji"
                                        description="Belum ada data slip pada periode ini. Klik 'Hitung Draft' untuk memproses kalkulasi gaji otomatis."
                                    />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </x-ui.dual-scroll>
        </x-ui.card>
    @endif

    {{-- TAB 2: PENGATURAN GAJI & KOMPONEN KARYAWAN --}}
    @if($activeTab === 'karyawan')
        <div class="space-y-4">
            <x-ui.card padding="p-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div class="flex flex-wrap items-center gap-3">
                        <div class="w-full sm:w-72 relative">
                            <input type="text" wire:model.live.debounce.300ms="searchKaryawan"
                                placeholder="Cari nama, NIK, jabatan..."
                                aria-label="Cari karyawan"
                                class="block w-full pl-9 pr-3 py-2 text-base sm:text-sm min-h-[44px] rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none">
                            <svg class="w-4 h-4 text-up-text-muted absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                        </div>
                        <button type="button" wire:click="bukaTambahKaryawan"
                            class="inline-flex items-center justify-center gap-1.5 px-4 py-2 text-xs font-semibold rounded-xl text-white bg-up-primary hover:opacity-90 min-h-[44px] shadow-xs transition-opacity active:scale-[0.98] cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" /></svg>
                            <span>Tambah Karyawan</span>
                        </button>
                    </div>
                    <div class="text-xs text-up-text-secondary">
                        Setiap karyawan dapat memiliki <strong class="text-up-text">Gaji Pokok</strong> dan komponen berulang seperti <strong class="text-up-text">Tunjangan Makan/Transport</strong>, <strong class="text-up-text">Bonus/Insentif</strong>, atau <strong class="text-up-text">Potongan Kasbon/BPJS</strong>.
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card padding="p-0" class="overflow-hidden">
                <x-ui.dual-scroll>
                    <table class="min-w-full divide-y divide-up-border-subtle">
                        <thead class="bg-up-bg-muted/60">
                            <tr>
                                <th class="px-5 py-3.5 text-left text-xs font-semibold text-up-text-muted uppercase tracking-wider">Karyawan &amp; NIK</th>
                                <th class="px-4 py-3.5 text-left text-xs font-semibold text-up-text-muted uppercase tracking-wider">Jabatan / Cabang</th>
                                <th class="px-4 py-3.5 text-right text-xs font-semibold text-up-text-muted uppercase tracking-wider">Gaji Pokok</th>
                                <th class="px-4 py-3.5 text-right text-xs font-semibold text-up-text-muted uppercase tracking-wider">Tunjangan Aktif</th>
                                <th class="px-4 py-3.5 text-right text-xs font-semibold text-up-text-muted uppercase tracking-wider">Potongan Aktif</th>
                                <th class="px-4 py-3.5 text-right text-xs font-semibold text-up-text-muted uppercase tracking-wider">Estimasi Bersih</th>
                                <th class="px-4 py-3.5 text-center text-xs font-semibold text-up-text-muted uppercase tracking-wider">Komponen</th>
                                <th class="px-4 py-3.5 text-center text-xs font-semibold text-up-text-muted uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-up-border-subtle text-sm">
                            @forelse($karyawans as $k)
                                <tr class="hover:bg-up-bg-hover/60 transition-colors">
                                    <td class="px-5 py-4 whitespace-nowrap">
                                        <div class="font-semibold text-up-text">{{ $k['nama'] }}</div>
                                        <div class="text-xs text-up-text-muted font-mono">{{ $k['nik'] }} &bull; {{ $k['rekening_bank'] }}</div>
                                    </td>
                                    <td class="px-4 py-4 whitespace-nowrap">
                                        <div class="text-up-text capitalize">{{ $k['jabatan'] }}</div>
                                        <div class="text-xs text-up-text-muted">{{ $k['cabang'] }}</div>
                                    </td>
                                    <td class="px-4 py-4 whitespace-nowrap text-right tabular-nums font-mono font-semibold text-up-text">
                                        Rp {{ number_format($k['gaji_pokok'], 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-4 whitespace-nowrap text-right tabular-nums font-mono text-emerald-600 dark:text-emerald-400">
                                        +Rp {{ number_format($k['tunjangan'], 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-4 whitespace-nowrap text-right tabular-nums font-mono text-red-600 dark:text-red-400">
                                        -Rp {{ number_format($k['potongan'], 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-4 whitespace-nowrap text-right tabular-nums font-mono font-bold text-up-primary">
                                        Rp {{ number_format($k['estimasi_bersih'], 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-4 whitespace-nowrap text-center">
                                        <x-ui.badge variant="neutral" size="sm" class="font-mono">{{ $k['komponen_count'] }} item</x-ui.badge>
                                    </td>
                                    <td class="px-4 py-4 whitespace-nowrap text-center space-x-1">
                                        <button type="button" wire:click="bukaEditKaryawan({{ $k['id'] }})"
                                            class="min-h-[34px] inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-semibold rounded-xl border border-up-border text-up-text bg-up-bg-muted hover:bg-up-bg-hover transition-colors cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                                            <span>Edit</span>
                                        </button>
                                        <button type="button" wire:click="bukaKompensasi({{ $k['id'] }})"
                                            class="min-h-[34px] inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold rounded-xl text-white bg-up-primary hover:opacity-90 shadow-xs transition-opacity active:scale-[0.98] cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                            <span>Kompensasi</span>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-6 py-12">
                                        <x-ui.empty-state
                                            size="sm"
                                            icon="search"
                                            title="Karyawan Tidak Ditemukan"
                                            description="Tidak ada data master karyawan yang cocok dengan kriteria pencarian."
                                        />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </x-ui.dual-scroll>
            </x-ui.card>
        </div>
    @endif

    @include('modules.hr.partials.payroll-modals')

    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
        document.addEventListener('livewire:initialized', () => {
            Livewire.on('tab-changed', (event) => {
                if (event.url && window.location.href !== event.url) {
                    window.history.pushState(null, '', event.url);
                }
            });

            window.addEventListener('popstate', () => {
                const parts = window.location.pathname.split('/');
                const last = parts[parts.length - 1];
                if (last && @this) {
                    @this.call('setTab', last);
                }
            });
        });
    </script>
</div>
