@php
    $resolveKomisiBadge = static function (?string $status): array {
        $key = strtolower((string) $status);

        return match ($key) {
            'disetujui', 'cair', 'lunas', 'selesai', 'aktif' => [
                'variant' => 'mint',
                'label' => ucfirst($key === 'cair' ? 'Sudah Cair' : $key),
            ],
            'pending', 'menunggu' => [
                'variant' => 'amber',
                'label' => 'Pending',
            ],
            'ditolak', 'batal', 'dibatalkan' => [
                'variant' => 'danger',
                'label' => ucfirst($key),
            ],
            default => [
                'variant' => 'neutral',
                'label' => $key !== '' ? ucfirst($key) : '-',
            ],
        };
    };
@endphp

<div class="ui-v2 space-y-5 sm:space-y-6">
    {{-- Header Navigation & Quick Link --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pb-4 border-b border-up-border-subtle">
        <nav aria-label="Navigasi Reseller & Komisi" class="flex items-center gap-2 overflow-x-auto scrollbar-none py-1 -my-1 flex-nowrap">
            <a
                href="{{ url('/app/reseller/reseller') }}"
                wire:click.prevent="switchTab('reseller')"
                @if($activeTab === 'reseller') aria-current="page" @endif
                class="inline-flex items-center gap-2 px-3.5 sm:px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold transition-[background-color,border-color,color,transform] duration-150 active:scale-[0.97] min-h-[44px] sm:min-h-[38px] whitespace-nowrap shrink-0 cursor-pointer border {{ $activeTab === 'reseller' ? 'bg-up-accent text-white border-transparent shadow-xs' : 'bg-up-bg-surface text-up-text-secondary border-up-border hover:bg-up-bg-hover hover:text-up-text' }}"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                <span>Mitra Reseller &amp; Agen</span>
                <span class="font-mono tabular-nums px-2 py-0.5 rounded-full text-xs {{ $activeTab === 'reseller' ? 'bg-white/20 text-white' : 'bg-up-bg-elevated text-up-text-secondary' }}">
                    {{ $statsMitra['total'] ?? count($resellers) }}
                </span>
            </a>

            <a
                href="{{ url('/app/reseller/komisi') }}"
                wire:click.prevent="switchTab('komisi')"
                @if($activeTab === 'komisi') aria-current="page" @endif
                class="inline-flex items-center gap-2 px-3.5 sm:px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold transition-[background-color,border-color,color,transform] duration-150 active:scale-[0.97] min-h-[44px] sm:min-h-[38px] whitespace-nowrap shrink-0 cursor-pointer border {{ $activeTab === 'komisi' ? 'bg-up-primary text-up-primary-fg border-transparent shadow-xs' : 'bg-up-bg-surface text-up-text-secondary border-up-border hover:bg-up-bg-hover hover:text-up-text' }}"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>Approval Komisi</span>
                <span class="font-mono tabular-nums px-2 py-0.5 rounded-full text-xs {{ $activeTab === 'komisi' ? 'bg-white/20 text-white' : 'bg-up-bg-elevated text-up-text-secondary' }}">
                    {{ $komisiList->where('status', 'pending')->count() }}
                </span>
            </a>

            <a
                href="{{ url('/app/reseller/skema') }}"
                wire:click.prevent="switchTab('skema')"
                @if($activeTab === 'skema') aria-current="page" @endif
                class="inline-flex items-center gap-2 px-3.5 sm:px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold transition-[background-color,border-color,color,transform] duration-150 active:scale-[0.97] min-h-[44px] sm:min-h-[38px] whitespace-nowrap shrink-0 cursor-pointer border {{ $activeTab === 'skema' ? 'bg-up-primary text-up-primary-fg border-transparent shadow-xs' : 'bg-up-bg-surface text-up-text-secondary border-up-border hover:bg-up-bg-hover hover:text-up-text' }}"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                <span>Skema Komisi</span>
            </a>
        </nav>

        <div class="flex items-center gap-2 self-start md:self-auto shrink-0">
            <x-ui.button
                href="/app/crm"
                variant="secondary"
                size="sm"
                title="Kelola data pelanggan, tier, dan penambahan mitra baru"
                class="whitespace-nowrap"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                </svg>
                <span>Kelola di CRM</span>
            </x-ui.button>
        </div>
    </div>

    {{-- TAB: RESELLER & AGEN --}}
    @if($activeTab === 'reseller')
        {{-- Ringkasan Statistik Mitra --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
            <x-ui.card padding="p-4" class="flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wider text-up-text-secondary">Total Mitra Terdaftar</p>
                    <p class="text-xl sm:text-2xl font-bold text-up-text font-mono tabular-nums mt-1">
                        {{ number_format($statsMitra['total'] ?? 0, 0, ',', '.') }}
                    </p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-up-bg-elevated border border-up-border-subtle flex items-center justify-center text-up-primary shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
            </x-ui.card>

            <x-ui.card padding="p-4" class="flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wider text-amber-700 dark:text-amber-400">Mitra Agen B2B / Grosir</p>
                    <p class="text-xl sm:text-2xl font-bold text-up-text font-mono tabular-nums mt-1">
                        {{ number_format($statsMitra['agen'] ?? 0, 0, ',', '.') }}
                    </p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-amber-500/12 border border-amber-500/25 flex items-center justify-center text-amber-600 dark:text-amber-400 shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                    </svg>
                </div>
            </x-ui.card>

            <x-ui.card padding="p-4" class="flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wider text-up-accent">Mitra Reseller Retail</p>
                    <p class="text-xl sm:text-2xl font-bold text-up-text font-mono tabular-nums mt-1">
                        {{ number_format($statsMitra['reseller'] ?? 0, 0, ',', '.') }}
                    </p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-up-accent/12 border border-up-accent/25 flex items-center justify-center text-up-accent shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                    </svg>
                </div>
            </x-ui.card>
        </div>

        {{-- Pengaturan Persentase Diskon Default Reseller & Agen Global --}}
        <x-ui.card>
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="space-y-1 max-w-2xl">
                    <h3 class="text-sm sm:text-base font-bold text-up-text flex items-center gap-2">
                        <svg class="w-4 h-4 shrink-0 text-up-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                        </svg>
                        <span>Persentase Diskon Default Mitra (Reseller &amp; Agen)</span>
                    </h3>
                    <p class="text-xs sm:text-sm text-up-text-secondary leading-relaxed">
                        Persentase ini menjadi nilai bawaan global saat menambah produk baru di Master Produk WMS. Kolom nominal dan persen di produk terisi otomatis berdasarkan persentase ini dari harga retail.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3 shrink-0">
                    <div class="flex items-center gap-2 bg-up-bg-elevated px-3 py-1.5 rounded-xl border border-up-border">
                        <label for="reseller-default-persen" class="text-xs font-semibold text-up-accent whitespace-nowrap">Reseller:</label>
                        <div class="relative w-24">
                            <input
                                id="reseller-default-persen"
                                type="number"
                                step="0.1"
                                min="0"
                                max="100"
                                wire:model="resellerDefaultPersen"
                                class="ui-input-native w-full pl-2.5 pr-6 py-1.5 rounded-lg bg-up-bg-input border border-up-border text-base sm:text-sm font-mono tabular-nums font-bold text-right text-up-text focus:outline-none focus:ring-2 focus:border-up-primary focus:ring-up-primary/20"
                            />
                            <span class="pointer-events-none absolute right-2 inset-y-0 flex items-center text-xs text-up-text-muted font-bold">%</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 bg-up-bg-elevated px-3 py-1.5 rounded-xl border border-up-border">
                        <label for="agen-default-persen" class="text-xs font-semibold text-amber-700 dark:text-amber-400 whitespace-nowrap">Agen:</label>
                        <div class="relative w-24">
                            <input
                                id="agen-default-persen"
                                type="number"
                                step="0.1"
                                min="0"
                                max="100"
                                wire:model="agenDefaultPersen"
                                class="ui-input-native w-full pl-2.5 pr-6 py-1.5 rounded-lg bg-up-bg-input border border-up-border text-base sm:text-sm font-mono tabular-nums font-bold text-right text-up-text focus:outline-none focus:ring-2 focus:border-up-primary focus:ring-up-primary/20"
                            />
                            <span class="pointer-events-none absolute right-2 inset-y-0 flex items-center text-xs text-up-text-muted font-bold">%</span>
                        </div>
                    </div>

                    <x-ui.button
                        variant="primary"
                        size="sm"
                        wire:click="simpanKonfigurasiPersenDefault"
                        target="simpanKonfigurasiPersenDefault"
                    >
                        Simpan Pengaturan
                    </x-ui.button>
                </div>
            </div>
        </x-ui.card>

        {{-- Toolbar Pencarian & Filter Mitra --}}
        <x-ui.card padding="p-3 sm:p-4">
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                <div class="flex-1 min-w-0 sm:max-w-md">
                    <x-ui.input
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari nama mitra, telepon, atau kode agen..."
                        icon='<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>'
                    />
                </div>

                <div class="w-full sm:w-64">
                    <x-ui.select wire:model.live="filterMitra" aria-label="Filter tipe mitra">
                        <option value="">Semua Tipe Mitra (Reseller &amp; Agen)</option>
                        <option value="agen">Khusus Agen B2B</option>
                        <option value="reseller">Khusus Reseller</option>
                    </x-ui.select>
                </div>
            </div>
        </x-ui.card>

        {{-- Grid Kartu Mitra (Reseller & Agen) --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
            @forelse($resellers as $r)
                <x-ui.card hover class="flex flex-col justify-between gap-4">
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <h3 class="font-bold text-up-text text-sm sm:text-base truncate">{{ $r['nama'] }}</h3>
                                <p class="text-xs text-up-text-secondary font-mono tabular-nums mt-0.5">{{ $r['telepon'] ?? '-' }}</p>
                            </div>
                            <div class="shrink-0">
                                @if($r['is_agen'])
                                    <x-ui.badge variant="amber" :dot="false" label="AGEN B2B" />
                                @else
                                    <x-ui.tier-badge :tier="$r['tier'] ?? 'Reseller'" />
                                @endif
                            </div>
                        </div>

                        @if($r['is_agen'] && !empty($r['kode_agen']))
                            <div class="p-2.5 rounded-xl bg-amber-500/10 border border-amber-500/25 flex items-center justify-between text-xs">
                                <span class="text-amber-700 dark:text-amber-400 font-medium">Kode Agen Unik:</span>
                                <span class="font-mono font-bold text-amber-800 dark:text-amber-300 tracking-wider bg-up-bg-surface px-2 py-0.5 rounded border border-amber-500/25">{{ $r['kode_agen'] }}</span>
                            </div>
                        @elseif(!empty($r['referral_kode']))
                            <div class="text-xs text-up-text-secondary">
                                Referral dari Agen: <span class="font-mono font-semibold text-up-text">{{ $r['referral_kode'] }}</span>
                            </div>
                        @endif

                        @if($r['is_agen'])
                            <div class="grid grid-cols-2 gap-2 pt-3 border-t border-up-border-subtle">
                                <div class="p-2.5 rounded-xl bg-up-bg-elevated border border-up-border-subtle text-right">
                                    <p class="text-xs text-up-text-secondary font-medium">Downline Binaan</p>
                                    <p class="text-sm font-bold text-up-text font-mono tabular-nums mt-0.5">{{ number_format($r['downline_count'], 0, ',', '.') }}</p>
                                </div>
                                <div class="p-2.5 rounded-xl bg-up-bg-elevated border border-up-border-subtle text-right">
                                    <p class="text-xs text-up-text-secondary font-medium">Omzet Downline</p>
                                    <p class="text-sm font-bold text-emerald-700 dark:text-emerald-400 font-mono tabular-nums mt-0.5">Rp {{ number_format($r['downline_omzet'], 0, ',', '.') }}</p>
                                </div>
                            </div>
                        @endif

                        <div class="grid grid-cols-2 gap-2 pt-3 border-t border-up-border-subtle">
                            <div class="p-2.5 rounded-xl bg-up-bg-elevated border border-up-border-subtle text-right">
                                <p class="text-xs text-up-text-secondary font-medium">Omzet Pribadi</p>
                                <p class="text-sm font-bold text-up-text font-mono tabular-nums mt-0.5">Rp {{ number_format($r['total_belanja'], 0, ',', '.') }}</p>
                            </div>
                            <div class="p-2.5 rounded-xl bg-amber-500/8 border border-amber-500/20 text-right">
                                <p class="text-xs text-amber-700 dark:text-amber-400 font-medium">Pending</p>
                                <p class="text-sm font-bold text-amber-700 dark:text-amber-300 font-mono tabular-nums mt-0.5">Rp {{ number_format($r['komisi_pending'], 0, ',', '.') }}</p>
                            </div>
                            <div class="p-2.5 rounded-xl bg-emerald-500/8 border border-emerald-500/20 text-right">
                                <p class="text-xs text-emerald-700 dark:text-emerald-400 font-medium">Siap Cair</p>
                                <p class="text-sm font-bold text-emerald-700 dark:text-emerald-300 font-mono tabular-nums mt-0.5">Rp {{ number_format($r['komisi_terhutang'], 0, ',', '.') }}</p>
                            </div>
                            <div class="p-2.5 rounded-xl bg-sky-500/8 border border-sky-500/20 text-right">
                                <p class="text-xs text-sky-700 dark:text-sky-400 font-medium">Sudah Cair</p>
                                <p class="text-sm font-bold text-sky-700 dark:text-sky-300 font-mono tabular-nums mt-0.5">Rp {{ number_format($r['komisi_cair'] ?? 0, 0, ',', '.') }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-up-border-subtle flex items-center justify-between gap-2">
                        <span class="text-xs text-up-text-muted font-mono tabular-nums">ID #{{ $r['id'] }}</span>
                        <x-ui.button
                            :href="'/app/crm?search=' . urlencode($r['nama'])"
                            variant="ghost"
                            size="xs"
                            class="text-up-primary hover:text-up-primary"
                        >
                            Lihat Profil 360°
                        </x-ui.button>
                    </div>
                </x-ui.card>
            @empty
                <div class="col-span-full">
                    <x-ui.card>
                        <x-ui.empty-state
                            size="sm"
                            icon="users"
                            title="Mitra Tidak Ditemukan"
                            description="Belum ada mitra reseller atau agen yang cocok dengan filter. Tambahkan mitra di modul CRM."
                        />
                    </x-ui.card>
                </div>
            @endforelse
        </div>
    @endif

    {{-- TAB: APPROVAL KOMISI --}}
    @if($activeTab === 'komisi')
        <x-ui.card padding="p-3 sm:p-4">
            <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 w-full xl:w-auto">
                    <x-ui.select wire:model.live="filterStatus" aria-label="Filter status komisi">
                        <option value="">Semua Status Komisi</option>
                        <option value="pending">Pending</option>
                        <option value="disetujui">Disetujui</option>
                        <option value="cair">Sudah Cair</option>
                        <option value="ditolak">Ditolak</option>
                    </x-ui.select>
                    <x-ui.select wire:model.live="filterAktor" aria-label="Filter aktor komisi">
                        <option value="">Semua Aktor Komisi</option>
                        <option value="reseller">Reseller (Mitra)</option>
                        <option value="agen">Agen B2B (Referral)</option>
                        <option value="karyawan">Karyawan (Internal/Payroll)</option>
                    </x-ui.select>
                </div>

                <div class="flex items-center gap-2 pt-2 xl:pt-0 border-t xl:border-t-0 border-up-border-subtle flex-wrap sm:flex-nowrap justify-stretch sm:justify-end">
                    @can('laporan.cabang')
                        <div class="flex items-center gap-2 w-full sm:w-auto">
                            <x-ui.button
                                variant="secondary"
                                size="sm"
                                wire:click="exportLaporan('xlsx')"
                                target="exportLaporan"
                                class="flex-1 sm:flex-initial whitespace-nowrap"
                            >
                                Export Excel
                            </x-ui.button>
                            <x-ui.button
                                variant="secondary"
                                size="sm"
                                wire:click="exportLaporan('csv')"
                                target="exportLaporan"
                                class="flex-1 sm:flex-initial whitespace-nowrap"
                            >
                                Export CSV
                            </x-ui.button>
                        </div>
                    @endcan

                    <div class="flex items-center gap-2 w-full sm:w-auto flex-wrap sm:flex-nowrap">
                        <span class="px-3 py-2 rounded-xl bg-up-bg-elevated border border-up-border text-xs text-up-text-secondary font-mono tabular-nums whitespace-nowrap min-h-[44px] sm:min-h-[34px] inline-flex items-center justify-center flex-1 sm:flex-initial">
                            {{ count($selectedKomisiIds) }} terpilih
                        </span>

                        @if(count($selectedKomisiIds) > 0)
                            <x-ui.button
                                variant="danger"
                                size="sm"
                                wire:click="prosesApproval('reject')"
                                target="prosesApproval"
                                class="flex-1 sm:flex-initial whitespace-nowrap"
                            >
                                Tolak
                            </x-ui.button>
                            <x-ui.button
                                variant="mint"
                                size="sm"
                                wire:click="prosesApproval('approve')"
                                target="prosesApproval"
                                class="flex-1 sm:flex-initial whitespace-nowrap"
                            >
                                Setujui (Jurnal &amp; Utang)
                            </x-ui.button>
                        @endif
                    </div>
                </div>
            </div>
        </x-ui.card>

        <x-ui.data-table
            :headers="[
                '',
                'No. Komisi',
                'Penerima Komisi',
                'Tipe Aktor',
                'Referensi',
                ['label' => 'Jumlah Dasar', 'align' => 'right'],
                ['label' => 'Komisi', 'align' => 'right'],
                'Status',
                ['label' => 'Tanggal', 'align' => 'right'],
            ]"
            :empty="$komisiList->isEmpty()"
            emptyIcon="currency"
            emptyMessage="Tidak Ada Data Komisi"
            target="filterStatus,filterAktor,prosesApproval"
        >
            <x-slot:mobileCards>
                @foreach($komisiList as $k)
                    @php
                        $komisiBadge = $resolveKomisiBadge($k->status);
                        $aktorBadge = match ($k->aktor_tipe) {
                            'karyawan' => ['variant' => 'primary', 'label' => 'Karyawan'],
                            'agen' => ['variant' => 'amber', 'label' => 'Agen B2B'],
                            default => ['variant' => 'accent', 'label' => 'Reseller'],
                        };
                    @endphp
                    <div class="p-4 space-y-3 bg-up-bg-surface">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5 min-w-0">
                                @if($k->status === 'pending')
                                    <label class="inline-flex items-center justify-center w-9 h-9 -m-1.5 cursor-pointer">
                                        <input
                                            type="checkbox"
                                            wire:change="toggleKomisi({{ $k->id }})"
                                            {{ in_array($k->id, $selectedKomisiIds, true) ? 'checked' : '' }}
                                            aria-label="Pilih komisi {{ $k->no_komisi }}"
                                            class="accent-up-mint w-4 h-4 cursor-pointer"
                                        />
                                    </label>
                                @endif
                                <span class="font-mono tabular-nums font-bold text-up-text text-sm truncate">{{ $k->no_komisi }}</span>
                            </div>
                            <x-ui.badge :variant="$komisiBadge['variant']" :label="$komisiBadge['label']" />
                        </div>

                        <div class="flex justify-between items-start gap-3 text-xs">
                            <div class="min-w-0">
                                <p class="font-semibold text-up-text text-sm truncate">{{ $k->nama_penerima }}</p>
                                <p class="text-up-text-secondary font-mono tabular-nums mt-0.5">{{ $k->referensi_doc }}</p>
                            </div>
                            <div class="text-right shrink-0">
                                <p class="font-bold text-up-accent font-mono tabular-nums text-sm">
                                    Rp {{ number_format($k->nominal_komisi, 0, ',', '.') }}
                                </p>
                                <p class="text-up-text-muted font-mono tabular-nums mt-0.5">
                                    Dasar: Rp {{ number_format($k->jumlah_transaksi, 0, ',', '.') }}
                                </p>
                            </div>
                        </div>

                        <div class="flex justify-between items-center pt-2 border-t border-up-border-subtle text-xs">
                            <span class="text-up-text-muted font-mono tabular-nums">{{ $k->created_at->format('d/m/Y') }}</span>
                            <x-ui.badge :variant="$aktorBadge['variant']" :dot="false" :label="$aktorBadge['label']" />
                        </div>
                    </div>
                @endforeach
            </x-slot:mobileCards>

            @foreach($komisiList as $k)
                @php
                    $komisiBadge = $resolveKomisiBadge($k->status);
                    $aktorBadge = match ($k->aktor_tipe) {
                        'karyawan' => ['variant' => 'primary', 'label' => 'Karyawan / Payroll'],
                        'agen' => ['variant' => 'amber', 'label' => 'Agen B2B'],
                        default => ['variant' => 'accent', 'label' => 'Reseller Mitra'],
                    };
                @endphp
                <tr class="hover:bg-up-bg-hover/60 transition-colors text-xs sm:text-sm">
                    <td class="py-3.5 px-4">
                        @if($k->status === 'pending')
                            <input
                                type="checkbox"
                                wire:change="toggleKomisi({{ $k->id }})"
                                {{ in_array($k->id, $selectedKomisiIds, true) ? 'checked' : '' }}
                                aria-label="Pilih komisi {{ $k->no_komisi }}"
                                class="accent-up-mint w-4 h-4 cursor-pointer"
                            />
                        @endif
                    </td>
                    <td class="py-3.5 px-4 font-mono tabular-nums font-bold text-up-text whitespace-nowrap">{{ $k->no_komisi }}</td>
                    <td class="py-3.5 px-4 text-up-text font-medium">{{ $k->nama_penerima }}</td>
                    <td class="py-3.5 px-4">
                        <x-ui.badge :variant="$aktorBadge['variant']" :dot="false" :label="$aktorBadge['label']" />
                    </td>
                    <td class="py-3.5 px-4 text-up-text-secondary font-mono tabular-nums">{{ $k->referensi_doc }}</td>
                    <td class="py-3.5 px-4 text-right font-mono tabular-nums text-up-text-secondary whitespace-nowrap">
                        Rp {{ number_format($k->jumlah_transaksi, 0, ',', '.') }}
                    </td>
                    <td class="py-3.5 px-4 text-right font-mono tabular-nums font-bold text-up-accent whitespace-nowrap">
                        Rp {{ number_format($k->nominal_komisi, 0, ',', '.') }}
                    </td>
                    <td class="py-3.5 px-4">
                        <x-ui.badge :variant="$komisiBadge['variant']" :label="$komisiBadge['label']" />
                    </td>
                    <td class="py-3.5 px-4 text-right font-mono tabular-nums text-up-text-muted whitespace-nowrap">
                        {{ $k->created_at->format('d/m/Y') }}
                    </td>
                </tr>
            @endforeach
        </x-ui.data-table>
    @endif

    {{-- TAB: SKEMA KOMISI --}}
    @if($activeTab === 'skema')
        <x-ui.card padding="p-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm sm:text-base font-bold text-up-text">Konfigurasi Skema Komisi Mitra &amp; Karyawan</h3>
                    <p class="text-xs sm:text-sm text-up-text-secondary mt-1 max-w-xl">
                        Aturan persentase atau nominal komisi per kategori produk untuk mitra reseller, agen binaan, maupun internal.
                    </p>
                </div>
                <x-ui.button variant="primary" size="sm" wire:click="openSkemaModal" class="w-full sm:w-auto shrink-0">
                    + Tambah Skema
                </x-ui.button>
            </div>
        </x-ui.card>

        <x-ui.data-table
            :headers="[
                'Nama Skema',
                'Kategori Produk',
                'Tipe Perhitungan',
                ['label' => 'Nilai Komisi', 'align' => 'right'],
                'Status',
            ]"
            :empty="$skemaList->isEmpty()"
            emptyIcon="document"
            emptyMessage="Belum ada skema komisi global terdaftar."
        >
            <x-slot:mobileCards>
                @foreach($skemaList as $s)
                    <div class="p-4 space-y-2.5 bg-up-bg-surface">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-up-text truncate">{{ $s->nama }}</p>
                                <p class="text-xs text-up-text-secondary mt-0.5">{{ $s->kategori ?: 'Semua Kategori (Global)' }}</p>
                            </div>
                            <x-ui.badge
                                :variant="$s->is_active ? 'mint' : 'neutral'"
                                :label="$s->is_active ? 'Aktif' : 'Nonaktif'"
                            />
                        </div>
                        <div class="flex items-center justify-between pt-2 border-t border-up-border-subtle text-xs">
                            <span class="text-up-text-secondary capitalize">Tipe: {{ $s->tipe }}</span>
                            <span class="font-mono tabular-nums font-bold text-emerald-700 dark:text-emerald-400 text-sm">
                                {{ $s->tipe === 'persen' ? number_format($s->nilai, 1) . '%' : 'Rp ' . number_format($s->nilai, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>
                @endforeach
            </x-slot:mobileCards>

            @foreach($skemaList as $s)
                <tr class="hover:bg-up-bg-hover/60 transition-colors text-xs sm:text-sm">
                    <td class="py-3.5 px-4 font-bold text-up-text">{{ $s->nama }}</td>
                    <td class="py-3.5 px-4 text-up-text-secondary">{{ $s->kategori ?: 'Semua Kategori (Global)' }}</td>
                    <td class="py-3.5 px-4 text-up-text-secondary capitalize">{{ $s->tipe }}</td>
                    <td class="py-3.5 px-4 text-right font-mono tabular-nums font-bold text-emerald-700 dark:text-emerald-400 whitespace-nowrap">
                        {{ $s->tipe === 'persen' ? number_format($s->nilai, 1) . '%' : 'Rp ' . number_format($s->nilai, 0, ',', '.') }}
                    </td>
                    <td class="py-3.5 px-4">
                        <x-ui.badge
                            :variant="$s->is_active ? 'mint' : 'neutral'"
                            :label="$s->is_active ? 'Aktif' : 'Nonaktif'"
                        />
                    </td>
                </tr>
            @endforeach
        </x-ui.data-table>
    @endif

    {{-- MODAL: TAMBAH SKEMA KOMISI --}}
    @if($showSkemaModal)
        <x-ui.modal wire:model="showSkemaModal" title="Tambah Skema Komisi" maxWidth="md">
            <div class="space-y-4">
                <x-ui.input
                    wire:model="skemaForm.nama"
                    label="Nama Skema"
                    placeholder="Komisi LCD 5%"
                    required
                    :error="$errors->first('skemaForm.nama')"
                />

                <x-ui.select wire:model="skemaForm.target_mitra" label="Target Mitra" required>
                    <option value="semua">Semua Mitra (Reseller &amp; Agen)</option>
                    <option value="agen">Khusus Agen (Referral Downline)</option>
                    <option value="reseller">Khusus Reseller</option>
                </x-ui.select>

                <x-ui.input
                    wire:model="skemaForm.kategori"
                    label="Kategori Produk (opsional, kosongkan jika global)"
                    placeholder="LCD, Baterai, Flexible..."
                />

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <x-ui.select wire:model="skemaForm.tipe" label="Tipe" required>
                        <option value="persen">Persentase (%)</option>
                        <option value="nominal">Nominal Tetap (Rp)</option>
                    </x-ui.select>

                    <x-ui.input
                        wire:model="skemaForm.nilai"
                        label="Nilai Komisi"
                        inputmode="numeric"
                        x-format-number
                        mono
                        required
                        :error="$errors->first('skemaForm.nilai')"
                    />
                </div>
            </div>

            <x-slot:footer>
                <div class="flex flex-col-reverse sm:flex-row gap-2.5">
                    <x-ui.button variant="secondary" class="flex-1" wire:click="$set('showSkemaModal', false)">
                        Batal
                    </x-ui.button>
                    <x-ui.button variant="primary" class="flex-1" wire:click="simpanSkema" target="simpanSkema">
                        Simpan Skema
                    </x-ui.button>
                </div>
            </x-slot:footer>
        </x-ui.modal>
    @endif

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
                    @this.call('switchTab', last);
                }
            });
        });
    </script>
</div>
