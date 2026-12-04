<div class="space-y-6 w-full min-w-0 max-w-full overflow-hidden">
    {{-- HEADER: Judul & Aksi Rekrutmen Karyawan --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-up-border-subtle pb-4">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-xl sm:text-2xl font-bold text-up-text tracking-tight">Manajemen Karyawan</h1>
                <x-ui.badge variant="neutral" size="sm" class="font-mono">HR &amp; RBAC</x-ui.badge>
            </div>
            <p class="text-xs sm:text-sm text-up-text-secondary mt-1">
                Kelola siklus hidup karyawan: rekrutmen (onboarding), integrasi akun login aplikasi, penugasan cabang, hingga pemutusan hubungan kerja (offboarding).
            </p>
        </div>

        <div class="flex items-center gap-2 flex-wrap shrink-0">
            <button type="button" wire:click="openCreateModal"
                class="min-h-[44px] inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-up-primary hover:opacity-90 text-white text-xs sm:text-sm font-semibold shadow-xs transition-opacity active:scale-[0.98] cursor-pointer">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" /></svg>
                <span>Rekrut Karyawan Baru</span>
            </button>
        </div>
    </div>

    {{-- METRIK RINGKASAN KARYAWAN --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="ui-v2 p-4 rounded-2xl border border-up-border bg-up-bg-surface">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold text-up-text-muted uppercase tracking-wider truncate">Total Karyawan</span>
                <span class="p-1.5 rounded-lg bg-up-primary/12 text-up-primary shrink-0" aria-hidden="true">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                </span>
            </div>
            <div class="mt-2 text-2xl font-bold tabular-nums font-mono text-up-text">{{ $totalKaryawan }}</div>
            <span class="text-xs text-up-text-muted">Terdaftar di cabang aktif</span>
        </div>

        <div class="ui-v2 p-4 rounded-2xl border border-up-border bg-up-bg-surface">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold text-emerald-700 dark:text-emerald-400 uppercase tracking-wider truncate">Karyawan Aktif</span>
                <span class="p-1.5 rounded-lg bg-emerald-500/12 text-emerald-600 dark:text-emerald-400 shrink-0" aria-hidden="true">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </span>
            </div>
            <div class="mt-2 text-2xl font-bold tabular-nums font-mono text-emerald-600 dark:text-emerald-400">{{ $totalAktif }}</div>
            <span class="text-xs text-up-text-muted">Bisa absensi &amp; payroll</span>
        </div>

        <div class="ui-v2 p-4 rounded-2xl border border-up-border bg-up-bg-surface">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold text-red-700 dark:text-red-400 uppercase tracking-wider truncate">Diberhentikan</span>
                <span class="p-1.5 rounded-lg bg-red-500/12 text-red-600 dark:text-red-400 shrink-0" aria-hidden="true">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </span>
            </div>
            <div class="mt-2 text-2xl font-bold tabular-nums font-mono text-red-600 dark:text-red-400">{{ $totalTerminated }}</div>
            <span class="text-xs text-up-text-muted">Resign / PHK / non-aktif</span>
        </div>

        <div class="ui-v2 p-4 rounded-2xl border border-up-border bg-up-bg-surface">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold text-up-accent uppercase tracking-wider truncate">Bertaut Akun Login</span>
                <span class="p-1.5 rounded-lg bg-up-accent/12 text-up-accent shrink-0" aria-hidden="true">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" /></svg>
                </span>
            </div>
            <div class="mt-2 text-2xl font-bold tabular-nums font-mono text-up-accent">{{ $totalLinkedUser }}</div>
            <span class="text-xs text-up-text-muted">Punya kredensial aplikasi</span>
        </div>
    </div>

    {{-- TOOLBAR FILTER & PENCARIAN --}}
    <x-ui.card padding="p-4">
        <div class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3">
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 flex-1">
                <div class="relative flex-1 min-w-[200px]">
                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-up-text-muted pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari nama, NIK, email, atau telepon..."
                        aria-label="Cari karyawan"
                        class="w-full pl-9 pr-3 py-2 rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-xs font-medium min-h-[44px]"
                    />
                </div>

                <select wire:model.live="filterStatus" aria-label="Filter status ketenagakerjaan"
                    class="px-3 py-2 rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-xs font-medium min-h-[44px]">
                    <option value="semua">Semua Status</option>
                    <option value="aktif">Hanya Aktif</option>
                    <option value="nonaktif">Hanya Nonaktif (Diberhentikan)</option>
                </select>

                <select wire:model.live="filterJabatan" aria-label="Filter jabatan"
                    class="px-3 py-2 rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-xs font-medium min-h-[44px]">
                    <option value="">Semua Jabatan</option>
                    <option value="teknisi">Teknisi</option>
                    <option value="kasir">Kasir</option>
                    <option value="admin">Admin</option>
                    <option value="marketing">Marketing</option>
                    <option value="manager">Manager</option>
                    <option value="staff">Staff</option>
                    <option value="other">Lainnya</option>
                </select>

                @if($isSuperAdmin)
                    <select wire:model.live="filterCabangId" aria-label="Filter cabang"
                        class="px-3 py-2 rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-xs font-medium min-h-[44px]">
                        <option value="">Semua Cabang</option>
                        @foreach($daftarCabang as $cb)
                            <option value="{{ $cb->id }}">{{ $cb->nama }}</option>
                        @endforeach
                    </select>
                @endif
            </div>

            <div class="text-xs text-up-text-secondary font-medium whitespace-nowrap self-end lg:self-center">
                Total hasil: <strong class="text-up-text tabular-nums font-mono">{{ $karyawans->total() }}</strong>
            </div>
        </div>
    </x-ui.card>

    {{-- TABEL DATA KARYAWAN --}}
    <x-ui.data-table :headers="['Karyawan / NIK', 'Kontak', 'Jabatan & Cabang', 'Status Kerja', 'Akun Login Aplikasi', 'Gaji Pokok', 'Aksi']">
        @forelse($karyawans as $k)
            <tr class="hover:bg-up-bg-hover/60 transition-colors text-xs">
                <td class="py-3.5 px-4">
                    <div class="font-bold text-up-text flex items-center gap-1.5 flex-wrap">
                        <span>{{ $k->nama }}</span>
                        @if(! $k->status_aktif)
                            <x-ui.badge variant="danger" size="sm">Terminated</x-ui.badge>
                        @endif
                    </div>
                    <div class="font-mono text-xs text-up-text-muted mt-0.5">{{ $k->nik ?: '-' }}</div>
                </td>

                <td class="py-3.5 px-4">
                    <div class="text-up-text-secondary">{{ $k->email ?: $k->user?->email ?: '-' }}</div>
                    <div class="text-xs text-up-text-muted font-mono mt-0.5">{{ $k->telepon ?: $k->user?->phone ?: '-' }}</div>
                </td>

                <td class="py-3.5 px-4">
                    @php
                        $vJabatan = match($k->jabatan) {
                            'teknisi' => 'mint',
                            'kasir' => 'accent',
                            'manager' => 'amber',
                            'marketing' => 'primary',
                            default => 'neutral'
                        };
                    @endphp
                    <div class="flex flex-wrap items-center gap-1">
                        <x-ui.badge :variant="$vJabatan" size="sm" class="uppercase">{{ $k->jabatan }}</x-ui.badge>
                        @if(($k->metode_penghasilan ?? 'gaji') === 'bagi_hasil')
                            <x-ui.badge variant="amber" size="sm" class="uppercase">Bagi Hasil</x-ui.badge>
                        @endif
                    </div>
                    <div class="text-xs text-up-text-muted mt-1 font-medium">
                        {{ $k->cabang?->nama ?? 'Cabang Tidak Ditentukan' }}
                    </div>
                </td>

                <td class="py-3.5 px-4">
                    @if($k->status_aktif)
                        <x-ui.badge variant="mint" size="sm">Aktif</x-ui.badge>
                        <div class="text-xs text-up-text-muted mt-1 font-mono">
                            Masuk: {{ $k->tgl_masuk ? $k->tgl_masuk->format('d/m/Y') : '-' }}
                        </div>
                    @else
                        <x-ui.badge variant="danger" size="sm">Nonaktif</x-ui.badge>
                        <div class="text-xs text-up-text-muted mt-1">
                            Keluar: <span class="font-mono">{{ $k->tgl_keluar ? $k->tgl_keluar->format('d/m/Y') : '-' }}</span>
                            @if($k->alasan_keluar)
                                <span class="capitalize">({{ $k->alasan_keluar }})</span>
                            @endif
                        </div>
                    @endif
                </td>

                <td class="py-3.5 px-4">
                    @if($k->user)
                        <div class="flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full shrink-0 {{ $k->user->is_active ? 'bg-emerald-500' : 'bg-red-500' }}" title="{{ $k->user->is_active ? 'Akun login aktif' : 'Akun login terkunci/nonaktif' }}" aria-hidden="true"></span>
                            <span class="font-mono text-xs text-up-text font-semibold truncate max-w-[150px]" title="{{ $k->user->email }}">
                                {{ $k->user->name }}
                            </span>
                        </div>
                        <div class="flex items-center gap-1.5 mt-1">
                            <x-ui.badge variant="primary" size="sm" class="uppercase">{{ $k->user->roles->first()?->name ?? 'User' }}</x-ui.badge>
                            @if(! $k->user->is_active)
                                <x-ui.badge variant="danger" size="sm" class="uppercase">Terkunci</x-ui.badge>
                            @endif
                        </div>
                    @else
                        <div class="text-up-text-muted text-xs italic">Belum punya akun login</div>
                        <button type="button" wire:click="openLinkUserModal({{ $k->id }})" class="text-xs text-up-primary hover:underline font-bold mt-1 cursor-pointer">
                            + Tautkan Akun
                        </button>
                    @endif
                </td>

                <td class="py-3.5 px-4 tabular-nums font-mono font-bold text-up-text whitespace-nowrap">
                    Rp {{ number_format($k->gaji_pokok, 0, ',', '.') }}
                </td>

                <td class="py-3.5 px-4">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <button type="button" wire:click="openHistoryModal({{ $k->id }})"
                            class="min-h-[32px] px-2.5 py-1 rounded-lg bg-up-primary/10 hover:bg-up-primary/20 text-up-primary border border-up-primary/25 font-semibold text-xs transition-colors cursor-pointer whitespace-nowrap"
                            title="Lihat Riwayat & Timeline Karir Karyawan">
                            Riwayat
                        </button>

                        <button type="button" wire:click="openEditModal({{ $k->id }})"
                            class="min-h-[32px] px-2.5 py-1 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-semibold text-xs transition-colors cursor-pointer"
                            title="Edit Data Karyawan">
                            Edit
                        </button>

                        @if($k->status_aktif)
                            <button type="button" wire:click="openTerminationModal({{ $k->id }})"
                                class="min-h-[32px] px-2.5 py-1 rounded-lg bg-red-500/10 hover:bg-red-500/20 text-red-600 dark:text-red-400 border border-red-500/25 font-semibold text-xs transition-colors cursor-pointer whitespace-nowrap"
                                title="Proses Pemutusan Hubungan Kerja (Offboarding)">
                                Pemutusan
                            </button>
                        @else
                            <button type="button" wire:click="rehireKaryawan({{ $k->id }})"
                                class="min-h-[32px] px-2.5 py-1 rounded-lg bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-700 dark:text-emerald-400 border border-emerald-500/25 font-semibold text-xs transition-colors cursor-pointer whitespace-nowrap"
                                title="Aktifkan Kembali Karyawan (Re-hire)">
                                Aktifkan Lagi
                            </button>
                        @endif

                        @if($k->user_id)
                            <button type="button" wire:click="unlinkUser({{ $k->id }})"
                                wire:confirm="Lepas kaitan akun login user '{{ $k->user?->name }}' dari karyawan ini?"
                                class="min-h-[32px] px-2 py-1 text-up-text-muted hover:text-amber-600 dark:hover:text-amber-400 text-xs font-semibold cursor-pointer"
                                title="Lepas tautan user">
                                Lepas Akun
                            </button>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="py-12">
                    <x-ui.empty-state
                        size="sm"
                        icon="search"
                        title="Karyawan Tidak Ditemukan"
                        description="Tidak ditemukan data karyawan yang sesuai dengan kriteria filter atau pencarian."
                    />
                </td>
            </tr>
        @endforelse

        <x-slot:pagination>
            {{ $karyawans->links() }}
        </x-slot:pagination>
    </x-ui.data-table>

    @include('modules.hr.partials.karyawan-modals')
</div>
