{{-- Top Control Bar POS Kasir (.ui-v2 clean opaque shell, desktop & mobile parity) --}}
<div class="ui-v2 relative z-40 bg-up-bg-surface p-2.5 sm:p-3.5 rounded-2xl border border-up-border shadow-sm shrink-0 flex flex-col gap-2.5">
    {{-- Row 1: Search/Scan + Desktop Filter/Gudang/CRM + Display Tagihan --}}
    <div class="flex items-center gap-2 sm:gap-2.5 flex-wrap lg:flex-nowrap justify-between">
        <div class="flex-1 min-w-[200px] sm:min-w-[260px] relative" @click.outside="searchOpen = false">
            <x-ui.barcode-scan-input
                placeholder="Scan Barcode / ketik nama barang (F2 / Kamera)..."
                model="search"
                wire:keydown.enter="scanEnter"
                :continuous="true"
                title="Kamera Scanner Barcode Kasir"
                @focus="searchOpen = true"
                @input="searchOpen = true"
            />
            @include('modules.pos.livewire.partials.kasir-search-pane')
        </div>

        <button
            type="button"
            @click="desktopFilterDrawerOpen = !desktopFilterDrawerOpen"
            :class="desktopFilterDrawerOpen ? 'bg-up-primary/12 border-up-primary/40 text-up-primary' : 'border-up-border text-up-text-secondary hover:text-up-text hover:bg-up-bg-muted'"
            class="hidden sm:inline-flex px-3.5 py-2 rounded-xl border text-xs font-semibold transition-colors duration-150 active:scale-[0.97] items-center gap-1.5 whitespace-nowrap cursor-pointer min-h-[40px]"
            title="Atur filter pencarian produk"
        >
            <svg class="w-4 h-4 text-up-primary" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
            </svg>
            <span>Filter</span>
            @if(collect($visibleFilters)->contains(true))
                <span class="w-2 h-2 rounded-full bg-up-primary"></span>
            @endif
        </button>

        @if(isset($gudangs) && $gudangs->count() > 1)
            <div class="hidden sm:block w-36 md:w-44 shrink-0">
                <select
                    wire:model.live="selectedGudangId"
                    class="ui-input-native w-full px-3 py-2 rounded-xl bg-up-bg-input border border-up-border text-xs font-semibold text-up-text min-h-[40px] cursor-pointer focus:outline-none focus:border-up-primary"
                    title="Pilih Gudang Sumber Stok POS"
                    aria-label="Gudang sumber stok POS"
                >
                    @foreach($gudangs as $g)
                        <option value="{{ $g->id }}" @selected($g->id == $selectedGudangId)>
                            {{ $g->nama }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endif

        {{-- Desktop Customer Search Box --}}
        <div
            class="hidden sm:block w-60 md:w-72 lg:w-80 shrink-0 relative"
            x-data="{ crmOpen: false }"
            @click.outside="crmOpen = false"
        >
            <div class="relative flex items-center">
                <input
                    type="text"
                    wire:model.live.debounce.250ms="pelangganSearch"
                    @focus="crmOpen = true"
                    @input="crmOpen = true"
                    placeholder="Cari konsumen (nama / no HP)..."
                    class="ui-input-native w-full pl-9 pr-8 py-2 rounded-xl bg-up-bg-input border border-up-border text-xs font-medium text-up-text placeholder:text-up-text-muted min-h-[40px] focus:outline-none focus:border-up-primary focus:ring-2 focus:ring-up-primary/20"
                    aria-label="Cari konsumen"
                />
                <div class="absolute left-3 pointer-events-none text-up-text-muted">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                </div>
                @if(strlen($pelangganSearch) > 0)
                    <button
                        type="button"
                        wire:click="$set('pelangganSearch', '')"
                        @click="crmOpen = false"
                        class="absolute right-2 text-up-text-muted hover:text-up-text p-1 rounded-md cursor-pointer"
                        aria-label="Hapus pencarian konsumen"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                @endif
            </div>

            <div
                x-show="crmOpen"
                x-transition:enter="transition-[opacity,transform] ease-[cubic-bezier(0.32,0.72,0,1)] duration-150"
                x-transition:enter-start="opacity-0 translate-y-1"
                x-transition:enter-end="opacity-100 translate-y-0"
                x-transition:leave="transition-[opacity,transform] ease-[cubic-bezier(0.23,1,0.32,1)] duration-100"
                x-transition:leave-start="opacity-100 translate-y-0"
                x-transition:leave-end="opacity-0 translate-y-1"
                class="absolute left-0 right-0 top-full mt-1.5 z-50 bg-up-bg-surface border border-up-border rounded-2xl shadow-xl overflow-hidden max-h-64 overflow-y-auto p-1.5 text-xs overscroll-contain"
                x-cloak
            >
                @if($pelangganCari->isNotEmpty())
                    <div class="px-2.5 py-1.5 text-[11px] uppercase font-semibold text-up-text-muted tracking-wider">
                        {{ strlen($pelangganSearch) >= 1 ? 'Hasil Pencarian Konsumen' : 'Konsumen Terakhir / Cepat' }}
                    </div>
                    @foreach($pelangganCari as $p)
                        <button
                            type="button"
                            wire:key="pelanggan-pilih-{{ $p->id }}"
                            wire:click="setPelanggan({{ $p->id }})"
                            @click="crmOpen = false"
                            class="w-full text-left p-2 rounded-xl flex items-center justify-between gap-2 hover:bg-up-primary/10 cursor-pointer transition-colors group"
                        >
                            <div class="min-w-0">
                                <div class="font-semibold text-up-text truncate group-hover:text-up-primary">
                                    {{ $p->nama }}
                                </div>
                                <div class="text-[11px] text-up-text-muted font-mono">
                                    {{ $p->telepon ?: '-' }}
                                </div>
                            </div>
                            <span class="px-2 py-0.5 rounded-full bg-up-primary/12 text-up-primary font-semibold text-[11px] whitespace-nowrap leading-snug">
                                {{ $p->tierMembership?->nama ?? 'Retail' }}
                            </span>
                        </button>
                    @endforeach
                @else
                    <div class="p-3 text-center space-y-2">
                        <p class="text-xs text-up-text-muted">
                            Konsumen "<span class="font-semibold text-up-text">{{ $pelangganSearch }}</span>" tidak ditemukan.
                        </p>
                        <button
                            type="button"
                            wire:click="openPelangganBaru"
                            @click="crmOpen = false"
                            class="w-full min-h-[38px] py-2 px-3 rounded-xl bg-up-primary hover:bg-up-primary-dark text-white font-semibold text-xs transition-colors flex items-center justify-center gap-1.5 cursor-pointer"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                            </svg>
                            <span>Tambah Konsumen Baru</span>
                        </button>
                    </div>
                @endif
            </div>
        </div>

        {{-- Display Tagihan Besar (Desktop) --}}
        <div class="hidden sm:flex px-3.5 py-1.5 rounded-xl bg-slate-900 dark:bg-black border border-slate-700/80 dark:border-white/15 flex-col justify-center items-end min-w-[165px] lg:min-w-[185px] min-h-[44px] shrink-0">
            <span class="text-[11px] uppercase font-semibold text-slate-400 tracking-wider leading-snug">TOTAL TAGIHAN</span>
            <span class="text-xl lg:text-2xl font-extrabold font-mono text-emerald-400 tabular-nums leading-tight">
                Rp {{ number_format($totalAkhir, 0, ',', '.') }}
            </span>
        </div>
    </div>

    {{-- Row 2: Desktop Quick Shortcuts + Customer Summary | Mobile Unified Control Strip --}}
    <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-2 pt-2 border-t border-up-border-subtle">
        {{-- Mobile Unified Bar (sm:hidden) --}}
        <div class="sm:hidden flex items-center gap-1.5 w-full">
            <button
                type="button"
                @click="mobileCrmOpen = true"
                class="flex-1 min-w-0 min-h-[44px] px-3 rounded-xl border text-xs font-semibold flex items-center justify-between gap-2 cursor-pointer transition-colors {{ $customer ? 'bg-up-primary/12 border-up-primary/35 text-up-primary' : 'bg-up-bg-muted border-up-border text-up-text' }}"
                title="Pilih atau ganti konsumen"
            >
                <span class="flex items-center gap-2 min-w-0">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                    <span class="truncate">{{ $customer ? $customer->nama : 'Pelanggan Umum' }}</span>
                </span>
                <svg class="w-3.5 h-3.5 opacity-60 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>

            <button
                type="button"
                @click="mobileFilterOpen = true"
                class="relative w-11 h-11 rounded-xl border border-up-border bg-up-bg-muted hover:bg-up-bg-surface text-up-text flex items-center justify-center shrink-0 cursor-pointer active:scale-95 transition-transform"
                aria-label="Filter produk"
            >
                <svg class="w-4 h-4 text-up-primary" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                </svg>
                @if(collect($visibleFilters)->contains(true))
                    <span class="absolute top-2 right-2 w-2 h-2 rounded-full bg-up-primary"></span>
                @endif
            </button>

            <button
                type="button"
                wire:click="openDiskonModal"
                class="min-h-[44px] px-3 rounded-xl border border-up-border bg-up-bg-muted text-up-text-secondary hover:text-up-text text-xs font-semibold shrink-0 cursor-pointer active:scale-95 transition-transform"
                title="Diskon transaksi"
            >
                Diskon
            </button>

            <button
                type="button"
                @click="mobileMenuOpen = true"
                class="relative min-h-[44px] px-3 rounded-xl border border-up-border bg-up-bg-muted text-up-text text-xs font-semibold flex items-center gap-1.5 shrink-0 cursor-pointer active:scale-95 transition-transform"
                aria-label="Menu kasir lainnya"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
                <span>Menu</span>
                @if(($jumlahPesananOnline + $ditahanList->count()) > 0)
                    <span class="min-w-[18px] h-[18px] px-1 rounded-full bg-up-amber text-slate-950 text-[11px] font-mono font-bold flex items-center justify-center tabular-nums leading-snug">
                        {{ $jumlahPesananOnline + $ditahanList->count() }}
                    </span>
                @endif
            </button>
        </div>

        {{-- Desktop Left Action Strip (hidden sm:flex) --}}
        <div class="hidden sm:flex items-center gap-1.5 flex-wrap">
            @canany(['pos.view', 'pos.view-own', 'pos.create'])
                <a
                    href="/app/pos/retur"
                    class="btn-erp-ghost text-xs font-medium text-up-text-secondary min-h-[36px] hover:text-up-red shrink-0 whitespace-nowrap"
                    title="Buka Manajemen Retur Konsumen"
                >
                    <svg class="w-3.5 h-3.5 text-rose-500 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6" />
                    </svg>
                    <span>Retur</span>
                </a>
            @endcanany

            <button
                type="button"
                wire:click="bukaRiwayatTransaksi"
                class="btn-erp-ghost text-xs font-medium text-up-text-secondary min-h-[36px] shrink-0 whitespace-nowrap cursor-pointer"
                title="Riwayat Transaksi Kasir Hari Ini"
            >
                <svg class="w-3.5 h-3.5 text-up-text-muted shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
                <span>Riwayat</span>
            </button>

            <button
                type="button"
                wire:click="bukaPesananOnlineModal"
                class="btn-erp-ghost text-xs font-medium text-up-text-secondary min-h-[36px] shrink-0 whitespace-nowrap cursor-pointer"
                title="Pesanan Online Pickup Cabang"
            >
                <svg class="w-3.5 h-3.5 text-amber-500 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                </svg>
                <span>Online</span>
                @if($jumlahPesananOnline > 0)
                    <span class="min-w-[18px] h-[18px] px-1 rounded-full bg-up-amber text-slate-950 text-[11px] font-mono font-bold flex items-center justify-center tabular-nums leading-snug">{{ $jumlahPesananOnline }}</span>
                @endif
            </button>

            <button
                type="button"
                wire:click="bukaBayarServisModal"
                class="btn-erp-ghost text-xs font-medium text-up-text-secondary min-h-[36px] shrink-0 whitespace-nowrap cursor-pointer"
                title="Bayar Tiket Servis di Kasir"
            >
                <svg class="w-3.5 h-3.5 text-sky-500 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                </svg>
                <span>Bayar Servis</span>
            </button>

            <button
                type="button"
                wire:click="bukaMutasiKasModal('keluar')"
                class="btn-erp-ghost text-xs font-medium text-up-text-secondary min-h-[36px] shrink-0 whitespace-nowrap cursor-pointer"
                title="Catat Mutasi Kas Masuk / Keluar Laci"
            >
                <svg class="w-3.5 h-3.5 text-emerald-500 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>Mutasi Kas</span>
            </button>

            <button
                type="button"
                wire:click="bukaDitahanPanel"
                class="btn-erp-ghost text-xs font-medium text-up-text-secondary min-h-[36px] shrink-0 whitespace-nowrap cursor-pointer"
                title="Lihat & Lanjutkan Transaksi yang Ditahan"
            >
                <svg class="w-3.5 h-3.5 text-amber-500 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>Ditahan</span>
                @if($ditahanList->count() > 0)
                    <span class="min-w-[18px] h-[18px] px-1 rounded-full bg-up-amber text-slate-950 text-[11px] font-mono font-bold flex items-center justify-center tabular-nums leading-snug">{{ $ditahanList->count() }}</span>
                @endif
            </button>

            <x-ui.sync-badge :compact="true" :detail-url="route('sync.dashboard')" class="shrink-0" />
        </div>

        {{-- Desktop Right Customer Summary & Shortcut Badges --}}
        <div class="hidden sm:flex items-center gap-2 flex-wrap ml-auto">
            @if($customer)
                <div class="flex px-3 py-1.5 rounded-xl bg-up-primary/10 border border-up-primary/30 text-up-text font-semibold items-center gap-2 flex-wrap text-xs">
                    <button
                        type="button"
                        @click="mobileCrmOpen = true"
                        class="text-up-primary font-bold hover:underline cursor-pointer flex items-center gap-1.5"
                        title="Klik untuk ganti konsumen"
                    >
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                        <span>{{ $customer->nama }}</span>
                    </button>

                    <span class="px-2 py-0.5 rounded-md bg-up-primary text-white text-[11px] font-semibold uppercase leading-snug">
                        {{ $customer->tierMembership?->nama ?? ($customer->tipe_konsumen === 'reseller' ? 'Reseller' : ($customer->tipe_konsumen === 'agen' ? 'Agen' : 'Member')) }}
                    </span>

                    <span class="px-2 py-0.5 rounded-md bg-amber-500/15 text-amber-700 dark:text-amber-400 text-[11px] font-semibold border border-amber-500/30 tabular-nums leading-snug">
                        {{ number_format($customer->poin_loyalty ?? 0) }} pts
                    </span>

                    @if(($customer->poin_loyalty ?? 0) > 0 || $poinDitukar > 0)
                        <button
                            type="button"
                            wire:click="toggleModePoinMember"
                            class="px-2 py-0.5 rounded-md text-[11px] font-semibold border transition-colors cursor-pointer flex items-center gap-1 leading-snug {{ $poinDitukar > 0 ? 'bg-up-mint/15 text-emerald-700 dark:text-emerald-400 border-up-mint/30' : 'bg-up-bg-surface text-up-text-secondary border-up-border hover:text-up-text' }}"
                            title="Klik untuk ubah: Simpan Poin (Akumulasi) vs Tukar Poin Jadi Diskon Langsung"
                        >
                            @if($poinDitukar > 0)
                                <span>Poin: Diskon (-Rp {{ number_format($diskonPoin, 0, ',', '.') }})</span>
                            @else
                                <span>Poin: Disimpan</span>
                            @endif
                        </button>
                    @endif

                    @if($customer->is_reseller || in_array($customer->tipe_konsumen, ['reseller', 'agen'], true))
                        <button
                            type="button"
                            wire:click="toggleModeRewardMitra"
                            class="px-2 py-0.5 rounded-md text-[11px] font-semibold border transition-colors cursor-pointer flex items-center gap-1 leading-snug {{ $modeRewardMitra === 'komisi_akumulasi' ? 'bg-up-amber text-slate-950 border-up-amber' : 'bg-up-mint/15 text-emerald-700 dark:text-emerald-400 border-up-mint/30' }}"
                            title="Klik untuk ubah: Diskon Langsung vs Simpan Komisi Mitra"
                        >
                            @if($modeRewardMitra === 'komisi_akumulasi')
                                <span>Mitra: Simpan Komisi {{ ($potensiKomisiTotal ?? 0) > 0 ? '(+Rp '.number_format($potensiKomisiTotal / 1000).'rb)' : '' }}</span>
                            @else
                                <span>Mitra: Diskon Langsung {{ ($diskonTierTotal ?? 0) > 0 ? '(-Rp '.number_format($diskonTierTotal / 1000).'rb)' : '' }}</span>
                            @endif
                        </button>
                    @endif

                    <button
                        type="button"
                        wire:click="openDiskonModal"
                        class="px-2 py-0.5 rounded-md text-[11px] font-semibold border transition-colors cursor-pointer flex items-center gap-1 leading-snug {{ ($diskonNominal > 0 || $diskonPersen > 0) ? 'bg-up-amber text-slate-950 border-up-amber' : 'bg-up-bg-surface text-up-text-secondary border-up-border hover:text-up-text' }}"
                        title="Buka Pengaturan Skema Poin, Komisi Mitra, dan Diskon Manual Khusus"
                    >
                        <span>Skema / Diskon</span>
                        @if($diskonPersen > 0)
                            <span class="bg-black/15 px-1 rounded font-bold">{{ $diskonPersen }}%</span>
                        @elseif($diskonNominal > 0)
                            <span class="bg-black/15 px-1 rounded font-bold">-Rp {{ number_format($diskonNominal / 1000) }}rb</span>
                        @endif
                    </button>

                    @if($customer->telepon)
                        <span class="text-xs text-up-text-muted font-mono hidden md:inline">({{ $customer->telepon }})</span>
                    @endif

                    <button
                        type="button"
                        wire:click="setPelanggan(null)"
                        class="p-1 text-up-text-muted hover:text-up-red rounded cursor-pointer"
                        title="Lepas / Ganti ke Pelanggan Umum"
                        aria-label="Lepas konsumen terpilih"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            @else
                <div class="flex px-2.5 py-1.5 rounded-xl bg-up-bg-muted border border-up-border text-up-text-secondary text-xs font-medium items-center gap-2">
                    <button
                        type="button"
                        @click="mobileCrmOpen = true"
                        class="hover:text-up-primary font-semibold flex items-center gap-1.5 cursor-pointer transition-colors"
                        title="Pilih Konsumen CRM"
                    >
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                        <span>Pelanggan Umum</span>
                        <svg class="w-3 h-3 opacity-60" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <button
                        type="button"
                        wire:click="openDiskonModal"
                        class="px-2 py-0.5 rounded-md bg-amber-500/15 text-amber-700 dark:text-amber-400 hover:bg-amber-500/25 text-[11px] font-semibold border border-amber-500/30 cursor-pointer leading-snug"
                        title="Beri Diskon Langsung pada transaksi"
                    >
                        Diskon
                    </button>
                </div>
            @endif

            <div class="hidden xl:flex items-center gap-1.5 text-[11px] text-up-text-muted font-mono">
                <span class="px-2 py-0.5 rounded bg-up-bg-muted border border-up-border font-semibold leading-snug">F2 Scan</span>
                <span class="px-2 py-0.5 rounded bg-up-bg-muted border border-up-border font-semibold leading-snug">F4 Bayar</span>
                <span class="px-2 py-0.5 rounded bg-up-bg-muted border border-up-border font-semibold leading-snug">F6 Tahan</span>
            </div>
        </div>
    </div>

    {{-- Desktop Custom Filter Drawer --}}
    <div
        x-show="desktopFilterDrawerOpen"
        x-cloak
        x-transition:enter="transition-[opacity,transform] ease-[cubic-bezier(0.32,0.72,0,1)] duration-150"
        x-transition:enter-start="opacity-0 -translate-y-1"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition-[opacity,transform] ease-[cubic-bezier(0.23,1,0.32,1)] duration-100"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 -translate-y-1"
        class="hidden sm:flex p-3 rounded-xl bg-up-bg-muted border border-up-border flex-wrap items-center justify-between gap-3 text-xs"
    >
        <div class="flex items-center gap-3 flex-wrap text-up-text-secondary">
            <span class="font-semibold text-up-text">Tampilkan Filter:</span>
            <label class="inline-flex items-center gap-1.5 cursor-pointer">
                <input type="checkbox" wire:key="pos-chk-kategori-{{ $visibleFilters['kategori'] ? '1' : '0' }}" wire:click="toggleFilter('kategori')" @checked($visibleFilters['kategori']) class="rounded border-up-border text-up-primary">
                <span>Kategori</span>
            </label>
            <label class="inline-flex items-center gap-1.5 cursor-pointer">
                <input type="checkbox" wire:key="pos-chk-brand-{{ $visibleFilters['brand'] ? '1' : '0' }}" wire:click="toggleFilter('brand')" @checked($visibleFilters['brand']) class="rounded border-up-border text-up-primary">
                <span>Merek Part</span>
            </label>
            <label class="inline-flex items-center gap-1.5 cursor-pointer">
                <input type="checkbox" wire:key="pos-chk-kualitas-{{ $visibleFilters['kualitas'] ? '1' : '0' }}" wire:click="toggleFilter('kualitas')" @checked($visibleFilters['kualitas']) class="rounded border-up-border text-up-primary">
                <span>Kualitas</span>
            </label>
            <label class="inline-flex items-center gap-1.5 cursor-pointer">
                <input type="checkbox" wire:key="pos-chk-brand_kompatibel-{{ $visibleFilters['brand_kompatibel'] ? '1' : '0' }}" wire:click="toggleFilter('brand_kompatibel')" @checked($visibleFilters['brand_kompatibel']) class="rounded border-up-border text-up-primary">
                <span>Merk HP</span>
            </label>
            <label class="inline-flex items-center gap-1.5 cursor-pointer">
                <input type="checkbox" wire:key="pos-chk-model_kompatibel-{{ ($visibleFilters['model_kompatibel'] || $visibleFilters['tipe_hp']) ? '1' : '0' }}" wire:click="toggleFilter('model_kompatibel')" @checked($visibleFilters['model_kompatibel'] || $visibleFilters['tipe_hp']) class="rounded border-up-border text-up-primary">
                <span>Tipe / Model HP</span>
            </label>
            <label class="inline-flex items-center gap-1.5 cursor-pointer">
                <input type="checkbox" wire:key="pos-chk-kondisi-{{ $visibleFilters['kondisi'] ? '1' : '0' }}" wire:click="toggleFilter('kondisi')" @checked($visibleFilters['kondisi']) class="rounded border-up-border text-up-primary">
                <span>Kondisi</span>
            </label>
            <label class="inline-flex items-center gap-1.5 cursor-pointer">
                <input type="checkbox" wire:key="pos-chk-satuan-{{ $visibleFilters['satuan'] ? '1' : '0' }}" wire:click="toggleFilter('satuan')" @checked($visibleFilters['satuan']) class="rounded border-up-border text-up-primary">
                <span>Satuan</span>
            </label>
            <label class="inline-flex items-center gap-1.5 cursor-pointer">
                <input type="checkbox" wire:key="pos-chk-abc_class-{{ $visibleFilters['abc_class'] ? '1' : '0' }}" wire:click="toggleFilter('abc_class')" @checked($visibleFilters['abc_class']) class="rounded border-up-border text-up-primary">
                <span>Kelas ABC</span>
            </label>
            <label class="inline-flex items-center gap-1.5 cursor-pointer">
                <input type="checkbox" wire:key="pos-chk-stok-{{ $visibleFilters['stok'] ? '1' : '0' }}" wire:click="toggleFilter('stok')" @checked($visibleFilters['stok']) class="rounded border-up-border text-up-primary">
                <span>Status Stok</span>
            </label>
        </div>
        <button type="button" wire:click="resetCustomFilters" class="text-xs text-up-red font-semibold hover:underline cursor-pointer">
            Reset Filter
        </button>
    </div>

    {{-- Active Dynamic Filter Bar --}}
    @if(collect($visibleFilters)->contains(true))
        <div class="hidden sm:flex items-center gap-2 flex-wrap pt-1 text-xs">
            @if($visibleFilters['kategori'])
                <div class="min-w-[160px] sm:w-44">
                    <x-ui.searchable-select
                        model="filterKategoriId"
                        :options="$posKategoriFilterOptions"
                        placeholder="Semua Kategori"
                        searchPlaceholder="Cari kategori..."
                        :sortable="true"
                        sort-mode="urutan"
                        sort-property=""
                    />
                </div>
            @endif
            @if($visibleFilters['brand'])
                <div class="min-w-[150px] sm:w-40">
                    <x-ui.searchable-select
                        model="filterBrandId"
                        :options="$posBrandFilterOptions"
                        placeholder="Semua Merek Part"
                        searchPlaceholder="Cari merek..."
                    />
                </div>
            @endif
            @if($visibleFilters['kualitas'])
                <div class="min-w-[150px] sm:w-40">
                    <x-ui.searchable-select
                        model="filterKualitasId"
                        :options="collect($kualitasList)->map(fn($k) => ['value' => $k->id, 'label' => $k->nama . ($k->brand_id ? ' (' . $k->brand?->nama . ')' : '')])"
                        placeholder="Semua Kualitas"
                        searchPlaceholder="Cari kualitas..."
                    />
                </div>
            @endif
            @if($visibleFilters['brand_kompatibel'])
                <div class="min-w-[150px] sm:w-40">
                    <x-ui.searchable-select
                        model="filterBrandKompatibel"
                        :options="$brandKompatibelList"
                        placeholder="Semua Merk HP"
                        searchPlaceholder="Cari merk HP..."
                    />
                </div>
            @endif
            @if($visibleFilters['model_kompatibel'] || $visibleFilters['tipe_hp'])
                <div class="min-w-[170px] sm:w-52">
                    <x-ui.searchable-select
                        model="filterModelKompatibel"
                        :options="$posTipeHpFilterOptions"
                        :placeholder="$filterBrandKompatibel ? 'Semua Tipe '.$filterBrandKompatibel : 'Semua Tipe / Model HP'"
                        searchPlaceholder="Cari model HP..."
                    />
                </div>
            @endif
            @if($visibleFilters['kondisi'])
                <div class="min-w-[140px] sm:w-40">
                    <x-ui.searchable-select
                        model="filterKondisi"
                        :options="collect($kondisiList)->map(fn($kd) => ['value' => is_array($kd) ? $kd['kode'] : $kd, 'label' => is_array($kd) ? $kd['nama'] : ucfirst($kd)])"
                        placeholder="Semua Kondisi"
                        searchPlaceholder="Cari kondisi..."
                    />
                </div>
            @endif
            @if($visibleFilters['satuan'])
                <div class="min-w-[140px] sm:w-40">
                    <x-ui.searchable-select
                        model="filterSatuan"
                        :options="collect($satuanList)->map(fn($su) => ['value' => is_object($su) ? $su->kode : $su, 'label' => is_object($su) ? ($su->nama . ' (' . $su->kode . ')') : strtoupper($su)])"
                        placeholder="Semua Satuan"
                        searchPlaceholder="Cari satuan..."
                    />
                </div>
            @endif
            @if($visibleFilters['abc_class'])
                <div class="min-w-[160px] sm:w-44">
                    <x-ui.searchable-select
                        model="filterAbcClass"
                        :options="[['value' => 'A', 'label' => 'Kelas A (Fast Moving)'], ['value' => 'B', 'label' => 'Kelas B (Medium Moving)'], ['value' => 'C', 'label' => 'Kelas C (Slow Moving)']]"
                        placeholder="Semua Kelas ABC"
                        searchPlaceholder="Cari kelas..."
                    />
                </div>
            @endif
            @if($visibleFilters['stok'])
                <div class="min-w-[160px] sm:w-44">
                    <x-ui.searchable-select
                        model="filterStokStatus"
                        :options="[['value' => 'semua', 'label' => 'Semua Stok'], ['value' => 'ready', 'label' => 'Ready Stok (> 0)'], ['value' => 'menipis', 'label' => 'Stok Menipis (≤ Min)'], ['value' => 'habis', 'label' => 'Stok Habis (0)']]"
                        placeholder="Semua Stok"
                        searchPlaceholder="Cari stok..."
                    />
                </div>
            @endif
        </div>

        @if($filterKategoriId || $filterBrandId || $filterBrandKompatibel || $filterModelKompatibel || $filterStokStatus !== 'semua')
            <div class="sm:hidden flex items-center gap-1.5 overflow-x-auto no-scrollbar pt-1 text-xs">
                <span class="text-[11px] uppercase font-semibold text-up-text-muted shrink-0">Filter:</span>
                @if($filterKategoriId)
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-up-primary/12 text-up-primary font-medium shrink-0">
                        <span>Kat: {{ $kategoriList->flatMap(fn($k) => collect([$k])->merge($k->children))->firstWhere('id', $filterKategoriId)?->nama ?? 'Dipilih' }}</span>
                        <button type="button" wire:click="$set('filterKategoriId', null)" class="hover:text-up-red cursor-pointer" aria-label="Hapus filter kategori">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </span>
                @endif
                @if($filterBrandId)
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-up-primary/12 text-up-primary font-medium shrink-0">
                        <span>Brand: {{ $brandList->firstWhere('id', $filterBrandId)?->nama ?? 'Dipilih' }}</span>
                        <button type="button" wire:click="$set('filterBrandId', null)" class="hover:text-up-red cursor-pointer" aria-label="Hapus filter brand">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </span>
                @endif
                @if($filterBrandKompatibel)
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-up-primary/12 text-up-primary font-medium shrink-0">
                        <span>HP: {{ $filterBrandKompatibel }}</span>
                        <button type="button" wire:click="$set('filterBrandKompatibel', null)" class="hover:text-up-red cursor-pointer" aria-label="Hapus filter HP">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </span>
                @endif
                @if($filterModelKompatibel)
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-up-primary/12 text-up-primary font-medium shrink-0">
                        <span>Model: {{ \App\Modules\Wms\Models\TipeHp::resolveLabelForModel($filterModelKompatibel, $filterBrandKompatibel ?? null) }}</span>
                        <button type="button" wire:click="$set('filterModelKompatibel', null)" class="hover:text-up-red cursor-pointer" aria-label="Hapus filter model HP">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </span>
                @endif
                @if($filterStokStatus !== 'semua')
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-500/12 text-emerald-700 dark:text-emerald-400 font-semibold uppercase text-[11px] shrink-0">
                        <span>Stok: {{ $filterStokStatus }}</span>
                        <button type="button" wire:click="$set('filterStokStatus', 'semua')" class="hover:text-up-red cursor-pointer" aria-label="Reset filter stok">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </span>
                @endif
                <button type="button" wire:click="resetFilterValues" class="text-[11px] font-semibold text-up-red hover:underline shrink-0 cursor-pointer px-1">Reset</button>
            </div>
        @endif
    @endif
</div>
