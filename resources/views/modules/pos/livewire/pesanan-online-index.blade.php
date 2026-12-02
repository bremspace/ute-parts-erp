<div class="ui-v2 space-y-5" wire:poll.30s>
    {{-- Header & Cabang Selector --}}
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-up-text tracking-tight flex items-center gap-3">
                <span class="p-2 rounded-xl bg-up-primary/12 text-up-primary border border-up-primary/25 shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                    </svg>
                </span>
                <span>Pesanan Online &amp; Omnichannel</span>
            </h1>
            <p class="text-xs text-up-text-muted mt-1">
                Fulfillment pesanan Web Konsumen Ute, Shopee, Tokopedia, serah terima pickup kasir toko, dan pelacakan kurir.
            </p>
        </div>

        <div class="w-full sm:w-auto">
            <select wire:model.live="selectedCabangId" class="ui-input-native w-full sm:w-auto px-3.5 py-2 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-semibold text-up-text min-h-[44px] sm:min-h-[38px] cursor-pointer focus:outline-none focus:border-up-primary" aria-label="Pilih cabang">
                <option value="">Semua Cabang</option>
                @foreach($cabangs as $c)
                    <option value="{{ $c->id }}">{{ $c->nama }}</option>
                @endforeach
            </select>
        </div>
    </div>

    {{-- Quick Metrics Bar (Horizontal snap strip on mobile, 3/6 grid on tablet/desktop) --}}
    <div class="flex items-stretch gap-3 overflow-x-auto no-scrollbar snap-x py-1 sm:grid sm:grid-cols-3 lg:grid-cols-6 -mx-3 px-3 sm:mx-0 sm:px-0">
        <button
            type="button"
            wire:click="$set('statusFilter', 'lunas')"
            class="snap-start w-[150px] min-w-[150px] sm:w-auto sm:min-w-0 shrink-0 p-3.5 sm:p-4 rounded-2xl border text-left transition-colors duration-150 cursor-pointer {{ $statusFilter === 'lunas' ? 'bg-up-primary/12 border-up-primary ring-2 ring-up-primary/20' : 'bg-up-bg-surface border-up-border hover:border-up-primary/50' }}"
        >
            <div class="flex items-center justify-between gap-1">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-up-text-muted whitespace-nowrap">Siap Dikemas</span>
                @if($counts['lunas'] > 0)
                    <span class="w-2 h-2 rounded-full bg-up-primary shrink-0" aria-hidden="true"></span>
                @endif
            </div>
            <p class="text-2xl font-extrabold text-up-primary mt-1 tabular-nums">{{ $counts['lunas'] }}</p>
            <p class="text-[11px] text-up-text-muted mt-0.5 truncate">Sudah lunas, packing</p>
        </button>

        <button
            type="button"
            wire:click="$set('statusFilter', 'menunggu_pembayaran')"
            class="snap-start w-[150px] min-w-[150px] sm:w-auto sm:min-w-0 shrink-0 p-3.5 sm:p-4 rounded-2xl border text-left transition-colors duration-150 cursor-pointer {{ $statusFilter === 'menunggu_pembayaran' ? 'bg-amber-500/12 border-up-amber ring-2 ring-amber-500/20' : 'bg-up-bg-surface border-up-border hover:border-up-amber/50' }}"
        >
            <span class="text-[11px] font-semibold uppercase tracking-wider text-up-text-muted whitespace-nowrap">Menunggu Bayar</span>
            <p class="text-2xl font-extrabold text-amber-600 dark:text-amber-400 mt-1 tabular-nums">{{ $counts['menunggu_pembayaran'] }}</p>
            <p class="text-[11px] text-up-text-muted mt-0.5 truncate">Gateway / Konter</p>
        </button>

        <button
            type="button"
            wire:click="$set('statusFilter', 'diproses')"
            class="snap-start w-[150px] min-w-[150px] sm:w-auto sm:min-w-0 shrink-0 p-3.5 sm:p-4 rounded-2xl border text-left transition-colors duration-150 cursor-pointer {{ $statusFilter === 'diproses' ? 'bg-up-primary/12 border-up-primary ring-2 ring-up-primary/20' : 'bg-up-bg-surface border-up-border hover:border-up-primary/50' }}"
        >
            <span class="text-[11px] font-semibold uppercase tracking-wider text-up-text-muted whitespace-nowrap">Sedang Dikemas</span>
            <p class="text-2xl font-extrabold text-up-primary mt-1 tabular-nums">{{ $counts['diproses'] }}</p>
            <p class="text-[11px] text-up-text-muted mt-0.5 truncate">Proses penyiapan</p>
        </button>

        <button
            type="button"
            wire:click="$set('statusFilter', 'dikirim')"
            class="snap-start w-[150px] min-w-[150px] sm:w-auto sm:min-w-0 shrink-0 p-3.5 sm:p-4 rounded-2xl border text-left transition-colors duration-150 cursor-pointer {{ $statusFilter === 'dikirim' ? 'bg-sky-500/12 border-sky-500 ring-2 ring-sky-500/20' : 'bg-up-bg-surface border-up-border hover:border-sky-500/50' }}"
        >
            <span class="text-[11px] font-semibold uppercase tracking-wider text-up-text-muted whitespace-nowrap">Pengiriman / Ready</span>
            <p class="text-2xl font-extrabold text-sky-600 dark:text-sky-400 mt-1 tabular-nums">{{ $counts['dikirim'] }}</p>
            <p class="text-[11px] text-up-text-muted mt-0.5 truncate">Kurir / Siap Ambil</p>
        </button>

        <button
            type="button"
            wire:click="$set('statusFilter', 'selesai')"
            class="snap-start w-[150px] min-w-[150px] sm:w-auto sm:min-w-0 shrink-0 p-3.5 sm:p-4 rounded-2xl border text-left transition-colors duration-150 cursor-pointer {{ $statusFilter === 'selesai' ? 'bg-up-mint/12 border-up-mint ring-2 ring-up-mint/20' : 'bg-up-bg-surface border-up-border hover:border-up-mint/50' }}"
        >
            <span class="text-[11px] font-semibold uppercase tracking-wider text-up-text-muted whitespace-nowrap">Pesanan Selesai</span>
            <p class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">{{ $counts['selesai'] }}</p>
            <p class="text-[11px] text-up-text-muted mt-0.5 truncate">Terkirim / Diambil</p>
        </button>

        <button
            type="button"
            wire:click="$set('statusFilter', 'semua')"
            class="snap-start w-[150px] min-w-[150px] sm:w-auto sm:min-w-0 shrink-0 p-3.5 sm:p-4 rounded-2xl border text-left transition-colors duration-150 cursor-pointer {{ $statusFilter === 'semua' ? 'bg-up-bg-muted border-up-border-strong' : 'bg-up-bg-surface border-up-border hover:border-up-border-strong' }}"
        >
            <span class="text-[11px] font-semibold uppercase tracking-wider text-up-text-muted whitespace-nowrap">Total Semua</span>
            <p class="text-2xl font-extrabold text-up-text mt-1 tabular-nums">{{ $counts['semua'] }}</p>
            <p class="text-[11px] text-up-text-muted mt-0.5 truncate">Web + Omnichannel</p>
        </button>
    </div>

    {{-- Filter & Search Panel --}}
    <div class="bg-up-bg-surface rounded-2xl border border-up-border p-4 shadow-xs space-y-3">
        <div class="flex items-center justify-between pb-3 border-b border-up-border-subtle overflow-hidden">
            <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar py-0.5 w-full flex-nowrap">
                @php
                    $tabs = [
                        'lunas' => 'Siap Dikemas',
                        'menunggu_pembayaran' => 'Menunggu Bayar',
                        'diproses' => 'Sedang Dikemas',
                        'dikirim' => 'Pengiriman / Pickup',
                        'selesai' => 'Selesai',
                        'kadaluarsa' => 'Kadaluarsa',
                        'batal' => 'Dibatalkan',
                        'semua' => 'Semua',
                    ];
                @endphp
                @foreach($tabs as $k => $label)
                    <button
                        type="button"
                        wire:click="$set('statusFilter', '{{ $k }}')"
                        class="min-h-[38px] px-3 py-1.5 rounded-xl text-xs font-semibold whitespace-nowrap cursor-pointer transition-colors shrink-0 inline-flex items-center gap-1.5 {{ $statusFilter === $k ? 'bg-up-primary text-white' : 'text-up-text-secondary hover:bg-up-bg-muted hover:text-up-text' }}"
                    >
                        <span>{{ $label }}</span>
                        @if(isset($counts[$k]) && $counts[$k] > 0 && $k !== 'semua')
                            <span class="text-[11px] px-1.5 py-0.5 rounded-full tabular-nums leading-snug {{ $statusFilter === $k ? 'bg-white/20 text-white' : 'bg-up-bg-muted text-up-text-muted' }}">
                                {{ $counts[$k] }}
                            </span>
                        @endif
                    </button>
                @endforeach
            </div>
        </div>

        <div x-data="{ openFilter: false }" class="space-y-2.5">
            <div class="flex items-center gap-2">
                <div class="flex-1 relative">
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="search"
                        placeholder="No. Order, Pelanggan, Resi, Channel ID..."
                        class="ui-input-native w-full px-3.5 py-2 pl-10 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-medium text-up-text min-h-[44px] sm:min-h-[38px] focus:outline-none focus:border-up-primary focus:ring-2 focus:ring-up-primary/20"
                    />
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-up-text-muted">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>
                </div>

                <button
                    type="button"
                    @click="openFilter = !openFilter"
                    class="sm:hidden min-h-[44px] px-3.5 rounded-xl border text-xs font-semibold flex items-center gap-1.5 cursor-pointer shrink-0 transition-colors"
                    :class="openFilter || ('{{ $sumberFilter }}' !== 'semua' || '{{ $metodeFilter }}' !== 'semua') ? 'bg-up-primary text-white border-up-primary' : 'bg-up-bg-muted text-up-text-secondary border-up-border'"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                    <span>Filter</span>
                    @if($sumberFilter !== 'semua' || $metodeFilter !== 'semua')
                        <span class="w-2 h-2 rounded-full bg-up-accent"></span>
                    @endif
                </button>
            </div>

            <div :class="openFilter ? 'flex' : 'hidden sm:flex'" class="flex-col sm:flex-row items-stretch sm:items-center gap-2 pt-1 sm:pt-0">
                <select wire:model.live="sumberFilter" class="ui-input-native w-full sm:w-auto px-3.5 py-2 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-semibold text-up-text min-h-[44px] sm:min-h-[38px] cursor-pointer" aria-label="Filter platform">
                    <option value="semua">Semua Platform (Web &amp; Omni)</option>
                    <option value="marketplace">Web Store</option>
                    <option value="shopee">Shopee</option>
                    <option value="tokopedia">Tokopedia</option>
                    <option value="omni_lain">Omnichannel Lainnya</option>
                </select>

                <select wire:model.live="metodeFilter" class="ui-input-native w-full sm:w-auto px-3.5 py-2 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-semibold text-up-text min-h-[44px] sm:min-h-[38px] cursor-pointer" aria-label="Filter metode pengambilan">
                    <option value="semua">Semua Metode Ambil</option>
                    <option value="ambil_ke_toko">Ambil di Toko (Pickup Kasir)</option>
                    <option value="pengiriman">Kirim Ekspedisi / Kurir</option>
                </select>
            </div>
        </div>
    </div>

    {{-- Desktop Table + Mobile Card List --}}
    <div class="bg-up-bg-surface rounded-2xl border border-up-border overflow-hidden shadow-xs">
        {{-- Mobile Card List (<640px) --}}
        <div class="sm:hidden divide-y divide-up-border-subtle">
            @forelse($orders as $o)
                @php
                    $isPickup = str_contains(strtolower($o->catatan ?? ''), 'ambil_ke_toko');
                    $isShopee = str_contains($o->sumber, 'shopee');
                    $isTokopedia = str_contains($o->sumber, 'tokopedia');
                    $isChannel = str_starts_with($o->sumber, 'channel:');
                @endphp
                <div class="p-3.5 space-y-2.5" wire:key="mobile-order-{{ $o->id }}">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5 flex-wrap mb-1">
                                @if($isShopee)
                                    <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-orange-500/15 text-orange-600 dark:text-orange-400 border border-orange-500/30 leading-snug">Shopee</span>
                                @elseif($isTokopedia)
                                    <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-emerald-500/15 text-emerald-700 dark:text-emerald-400 border border-emerald-500/30 leading-snug">Tokopedia</span>
                                @elseif($isChannel)
                                    <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-up-primary/15 text-up-primary border border-up-primary/30 leading-snug">{{ ucfirst(str_replace('channel:', '', $o->sumber)) }}</span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-up-primary/15 text-up-primary border border-up-primary/30 leading-snug">Web Ute</span>
                                @endif

                                @if($isPickup)
                                    <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-amber-500/12 text-amber-700 dark:text-amber-400 border border-amber-500/25 leading-snug">Pickup Toko</span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-sky-500/12 text-sky-700 dark:text-sky-400 border border-sky-500/25 leading-snug">Ekspedisi</span>
                                @endif
                            </div>
                            <span class="font-mono font-bold text-xs text-up-text block">{{ $o->no_transaksi }}</span>
                            <span class="text-[11px] text-up-text-muted">{{ $o->created_at?->format('d/m/Y H:i') }}</span>
                        </div>
                        <div class="text-right shrink-0">
                            <div class="font-extrabold text-sm text-up-text tabular-nums">Rp {{ number_format($o->total_akhir, 0, ',', '.') }}</div>
                            <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[11px] font-semibold uppercase leading-snug bg-up-bg-muted text-up-text-secondary border border-up-border">
                                {{ str_replace('_', ' ', $o->status) }}
                            </span>
                        </div>
                    </div>

                    <div class="text-xs text-up-text-secondary flex items-center justify-between gap-2 pt-2 border-t border-up-border-subtle">
                        <span class="truncate font-medium text-up-text">{{ $o->pelanggan?->nama ?? ($o->channelOrder?->payload['buyer_username'] ?? 'Konsumen Umum') }}</span>
                        <span class="text-[11px] text-up-text-muted shrink-0">{{ $o->items->sum('jumlah') }} qty • {{ $o->cabang?->nama ?? 'Pusat' }}</span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        <button type="button" wire:click="lihatDetail({{ $o->id }})" class="min-h-[42px] px-3 rounded-xl border border-up-border bg-up-bg-muted text-xs font-semibold text-up-text cursor-pointer">
                            Detail
                        </button>
                        <button type="button" wire:click="cetakLabel({{ $o->id }})" class="min-h-[42px] px-3 rounded-xl border border-up-border bg-up-bg-muted text-xs font-semibold text-up-text cursor-pointer">
                            Struk
                        </button>
                        @if(!$isPickup)
                            <a href="{{ route('pesanan-online.print-label', $o->id) }}" target="_blank" class="min-h-[42px] px-3 rounded-xl border border-up-border bg-up-bg-muted text-xs font-semibold text-up-primary inline-flex items-center">
                                Resi
                            </a>
                        @endif

                        @if($isPickup && in_array($o->status, ['menunggu_pembayaran', 'lunas', 'siap_diambil', 'diproses']))
                            <button type="button" wire:click="bukaModalPickup({{ $o->id }})" class="flex-1 min-h-[42px] px-3 rounded-xl bg-up-amber text-slate-950 text-xs font-bold cursor-pointer">
                                {{ $o->status === 'menunggu_pembayaran' ? 'Bayar & Pickup' : 'Serahkan Barang' }}
                            </button>
                        @elseif(!$isPickup && $o->status === 'menunggu_pembayaran')
                            <button type="button" wire:click="konfirmasiLunas({{ $o->id }})" wire:confirm="Konfirmasi pembayaran pesanan {{ $o->no_transaksi }} sudah lunas?" class="flex-1 min-h-[42px] px-3 rounded-xl bg-emerald-600 text-white text-xs font-bold cursor-pointer">
                                Verifikasi Lunas
                            </button>
                        @elseif(!$isPickup && $o->status === 'lunas')
                            <button type="button" wire:click="mulaiKemas({{ $o->id }})" class="flex-1 min-h-[42px] px-3 rounded-xl bg-up-primary text-white text-xs font-bold cursor-pointer">
                                Mulai Kemas
                            </button>
                        @elseif(!$isPickup && $o->status === 'diproses')
                            <button type="button" wire:click="bukaModalKirim({{ $o->id }})" class="flex-1 min-h-[42px] px-3 rounded-xl bg-sky-600 text-white text-xs font-bold cursor-pointer">
                                Kirim / Resi
                            </button>
                        @elseif(!$isPickup && $o->status === 'dikirim')
                            <button type="button" wire:click="selesaikanPesanan({{ $o->id }})" wire:confirm="Tandai pesanan {{ $o->no_transaksi }} telah selesai diterima konsumen?" class="flex-1 min-h-[42px] px-3 rounded-xl bg-emerald-600 text-white text-xs font-bold cursor-pointer">
                                Selesaikan
                            </button>
                        @endif

                        @if(!in_array($o->status, ['selesai', 'batal', 'dibatalkan', 'kadaluarsa']))
                            <button type="button" wire:click="bukaModalBatal({{ $o->id }})" class="w-11 h-[42px] rounded-xl border border-up-red/30 text-up-red flex items-center justify-center cursor-pointer" aria-label="Batalkan pesanan">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        @endif
                    </div>
                </div>
            @empty
                <div class="py-10 px-4">
                    <x-ui.empty-state title="Tidak ada pesanan" description="Belum ada pesanan dengan filter status dan platform ini." />
                </div>
            @endforelse
        </div>

        {{-- Desktop Table (>=640px) --}}
        <div class="hidden sm:block overflow-x-auto">
            <table class="w-full text-left text-xs min-w-[860px]">
                <thead class="bg-up-bg-muted border-b border-up-border text-up-text-muted uppercase tracking-wider font-semibold text-[11px] whitespace-nowrap">
                    <tr>
                        <th class="px-4 py-3.5">Sumber &amp; No. Pesanan</th>
                        <th class="px-4 py-3.5">Pelanggan / Cabang</th>
                        <th class="px-4 py-3.5">Metode &amp; Pengiriman</th>
                        <th class="px-4 py-3.5">Item Barang</th>
                        <th class="px-4 py-3.5">Total Akhir</th>
                        <th class="px-4 py-3.5">Status</th>
                        <th class="px-4 py-3.5 text-right">Aksi Alur Kerja</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-up-border-subtle">
                    @forelse($orders as $o)
                        @php
                            $isPickup = str_contains(strtolower($o->catatan ?? ''), 'ambil_ke_toko');
                            $isShopee = str_contains($o->sumber, 'shopee');
                            $isTokopedia = str_contains($o->sumber, 'tokopedia');
                            $isChannel = str_starts_with($o->sumber, 'channel:');
                        @endphp
                        <tr class="hover:bg-up-bg-muted/40 transition-colors whitespace-nowrap" wire:key="desktop-order-{{ $o->id }}">
                            <td class="px-4 py-3.5">
                                <div class="flex items-center gap-1.5 mb-1">
                                    @if($isShopee)
                                        <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-orange-500/15 text-orange-600 dark:text-orange-400 border border-orange-500/30 leading-snug">
                                            Shopee
                                        </span>
                                    @elseif($isTokopedia)
                                        <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-emerald-500/15 text-emerald-700 dark:text-emerald-400 border border-emerald-500/30 leading-snug">
                                            Tokopedia
                                        </span>
                                    @elseif($isChannel)
                                        <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-up-primary/15 text-up-primary border border-up-primary/30 leading-snug">
                                            {{ ucfirst(str_replace('channel:', '', $o->sumber)) }}
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-up-primary/15 text-up-primary border border-up-primary/30 leading-snug">
                                            Web Ute
                                        </span>
                                    @endif
                                </div>
                                <span class="font-mono font-bold text-up-text">{{ $o->no_transaksi }}</span>
                                <div class="text-[11px] text-up-text-muted mt-0.5">
                                    {{ $o->created_at?->format('d/m/Y H:i') }}
                                </div>
                            </td>

                            <td class="px-4 py-3.5">
                                <div class="font-bold text-up-text">
                                    {{ $o->pelanggan?->nama ?? ($o->channelOrder?->payload['buyer_username'] ?? 'Konsumen Umum') }}
                                </div>
                                <div class="text-[11px] text-up-text-muted font-mono">{{ $o->pelanggan?->telepon ?? '-' }}</div>
                                <div class="text-[11px] text-up-text-secondary font-medium mt-0.5">
                                    Cabang: {{ $o->cabang?->nama ?? 'Pusat' }}
                                </div>
                            </td>

                            <td class="px-4 py-3.5">
                                @if($isPickup)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-lg text-[11px] font-semibold bg-amber-500/12 text-amber-700 dark:text-amber-400 border border-amber-500/25 leading-snug">
                                        Ambil di Toko (Pickup)
                                    </span>
                                    <div class="text-[11px] text-up-text-muted mt-0.5 font-medium">
                                        Konter Kasir {{ $o->cabang?->nama }}
                                    </div>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-lg text-[11px] font-semibold bg-sky-500/12 text-sky-700 dark:text-sky-400 border border-sky-500/25 leading-snug">
                                        Kirim Ekspedisi
                                    </span>
                                    @if($o->pengiriman?->kurir)
                                        <div class="text-[11px] font-medium text-up-text-secondary mt-1">
                                            {{ $o->pengiriman->kurir }}
                                            @if($o->pengiriman->tracking_id)
                                                — <span class="font-mono text-up-primary">{{ $o->pengiriman->tracking_id }}</span>
                                            @endif
                                        </div>
                                    @endif
                                @endif
                            </td>

                            <td class="px-4 py-3.5">
                                <div class="space-y-1">
                                    @foreach($o->items->take(2) as $it)
                                        <div class="text-xs text-up-text truncate max-w-xs">
                                            {{ $it->produk?->nama }} <span class="font-mono text-up-text-muted">{{ $it->qtyRingkas() }}</span>
                                        </div>
                                    @endforeach
                                    @if($o->items->count() > 2)
                                        <div class="text-[11px] text-up-text-muted font-semibold">+{{ $o->items->count() - 2 }} item lainnya</div>
                                    @endif
                                </div>
                            </td>

                            <td class="px-4 py-3.5">
                                <div class="font-extrabold text-up-text tabular-nums">
                                    Rp {{ number_format($o->total_akhir, 0, ',', '.') }}
                                </div>
                                <div class="text-[11px] text-up-text-muted uppercase font-mono">
                                    {{ $o->metode_bayar ?: 'Duitku' }}
                                </div>
                            </td>

                            <td class="px-4 py-3.5">
                                @if($o->status === 'menunggu_pembayaran')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold uppercase bg-amber-500/15 text-amber-700 dark:text-amber-400 border border-amber-500/30 leading-snug">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500" aria-hidden="true"></span>
                                        <span>Menunggu Bayar</span>
                                    </span>
                                @elseif($o->status === 'lunas')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold uppercase bg-up-primary/15 text-up-primary border border-up-primary/30 leading-snug">
                                        <span class="w-1.5 h-1.5 rounded-full bg-up-primary" aria-hidden="true"></span>
                                        <span>{{ $isPickup ? 'Siap Diambil di Toko' : 'Siap Dikemas' }}</span>
                                    </span>
                                @elseif($o->status === 'diproses')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold uppercase bg-up-primary/15 text-up-primary border border-up-primary/30 leading-snug">
                                        Sedang Dikemas
                                    </span>
                                @elseif($o->status === 'dikirim')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold uppercase bg-sky-500/15 text-sky-700 dark:text-sky-400 border border-sky-500/30 leading-snug">
                                        Sedang Dikirim
                                    </span>
                                @elseif($o->status === 'siap_diambil')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold uppercase bg-up-mint/15 text-emerald-700 dark:text-emerald-400 border border-up-mint/30 leading-snug">
                                        Siap Diambil
                                    </span>
                                @elseif($o->status === 'selesai')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold uppercase bg-up-mint/15 text-emerald-700 dark:text-emerald-400 border border-up-mint/30 leading-snug">
                                        Selesai
                                    </span>
                                @elseif($o->status === 'kadaluarsa')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold uppercase bg-up-red/15 text-up-red border border-up-red/30 leading-snug">
                                        <span class="w-1.5 h-1.5 rounded-full bg-up-red" aria-hidden="true"></span>
                                        <span>Kadaluarsa</span>
                                    </span>
                                @elseif(in_array($o->status, ['batal', 'dibatalkan']))
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold uppercase bg-up-red/15 text-up-red border border-up-red/30 leading-snug">
                                        Dibatalkan
                                    </span>
                                @endif
                            </td>

                            <td class="px-4 py-3.5 text-right">
                                <div class="flex items-center justify-end gap-1.5 flex-wrap">
                                    <button
                                        type="button"
                                        wire:click="lihatDetail({{ $o->id }})"
                                        class="w-8 h-8 rounded-lg text-up-text-muted hover:text-up-text hover:bg-up-bg-muted transition-colors cursor-pointer flex items-center justify-center"
                                        title="Detail Pesanan"
                                        aria-label="Detail pesanan"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </button>

                                    <button
                                        type="button"
                                        wire:click="cetakLabel({{ $o->id }})"
                                        class="w-8 h-8 rounded-lg text-up-text-muted hover:text-up-text hover:bg-up-bg-muted transition-colors cursor-pointer flex items-center justify-center"
                                        title="Cetak Struk Kasir"
                                        aria-label="Cetak struk kasir"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                    </button>

                                    @if(!$isPickup)
                                        <a
                                            href="{{ route('pesanan-online.print-label', $o->id) }}"
                                            target="_blank"
                                            class="w-8 h-8 rounded-lg text-up-text-muted hover:text-up-primary hover:bg-up-bg-muted transition-colors cursor-pointer flex items-center justify-center"
                                            title="Cetak Label Ekspedisi / Resi"
                                            aria-label="Cetak label ekspedisi"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                                        </a>
                                    @endif

                                    @if($isPickup)
                                        @if(in_array($o->status, ['menunggu_pembayaran', 'lunas', 'siap_diambil', 'diproses']))
                                            <button
                                                type="button"
                                                wire:click="bukaModalPickup({{ $o->id }})"
                                                class="min-h-[34px] px-3 rounded-lg text-xs font-bold text-slate-950 bg-up-amber hover:bg-amber-500 transition-colors cursor-pointer inline-flex items-center gap-1.5"
                                            >
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                                                <span>{{ $o->status === 'menunggu_pembayaran' ? 'Bayar & Pickup Kasir' : 'Serahkan Barang' }}</span>
                                            </button>
                                        @endif
                                    @else
                                        @if($o->status === 'menunggu_pembayaran')
                                            <button
                                                type="button"
                                                wire:click="konfirmasiLunas({{ $o->id }})"
                                                wire:confirm="Konfirmasi pembayaran pesanan {{ $o->no_transaksi }} sudah lunas?"
                                                class="min-h-[34px] px-3 rounded-lg text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-500 transition-colors cursor-pointer"
                                            >
                                                Verifikasi Lunas
                                            </button>
                                        @elseif($o->status === 'lunas')
                                            <button
                                                type="button"
                                                wire:click="mulaiKemas({{ $o->id }})"
                                                class="min-h-[34px] px-3 rounded-lg text-xs font-bold text-white bg-up-primary hover:bg-up-primary-dark transition-colors cursor-pointer inline-flex items-center gap-1"
                                            >
                                                <span>Mulai Kemas</span>
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                                            </button>
                                        @elseif($o->status === 'diproses')
                                            <button
                                                type="button"
                                                wire:click="bukaModalKirim({{ $o->id }})"
                                                class="min-h-[34px] px-3 rounded-lg text-xs font-bold text-white bg-sky-600 hover:bg-sky-500 transition-colors cursor-pointer inline-flex items-center gap-1"
                                            >
                                                <span>Kirim / Resi</span>
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                                            </button>
                                        @elseif($o->status === 'dikirim')
                                            <button
                                                type="button"
                                                wire:click="selesaikanPesanan({{ $o->id }})"
                                                wire:confirm="Tandai pesanan {{ $o->no_transaksi }} telah selesai diterima konsumen?"
                                                class="min-h-[34px] px-3 rounded-lg text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-500 transition-colors cursor-pointer"
                                            >
                                                Selesaikan
                                            </button>
                                        @endif
                                    @endif

                                    @if(!in_array($o->status, ['selesai', 'batal', 'dibatalkan', 'kadaluarsa']))
                                        <button
                                            type="button"
                                            wire:click="bukaModalBatal({{ $o->id }})"
                                            class="w-8 h-8 rounded-lg text-up-text-muted hover:text-up-red hover:bg-up-red/10 transition-colors cursor-pointer flex items-center justify-center"
                                            title="Batalkan Pesanan"
                                            aria-label="Batalkan pesanan"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 px-4">
                                <x-ui.empty-state title="Tidak ada pesanan" description="Belum ada pesanan dengan filter status dan platform ini." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($orders->hasPages())
            <div class="p-4 border-t border-up-border">
                {{ $orders->links() }}
            </div>
        @endif
    </div>

    {{-- MODAL DETAIL PESANAN (.ui-v2 opaque) --}}
    @if($showDetailModal && $selectedOrder)
        <div
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center sm:p-4 bg-slate-950/65 overscroll-contain"
            role="dialog"
            aria-modal="true"
            aria-labelledby="detail-order-title"
            @click.self="$wire.tutupDetail()"
            @keydown.escape.window="$wire.tutupDetail()"
        >
            <div class="bg-up-bg-surface rounded-t-2xl sm:rounded-2xl border-t sm:border border-up-border shadow-2xl w-full sm:max-w-2xl max-h-[92dvh] sm:max-h-[88dvh] flex flex-col overflow-hidden pb-[env(safe-area-inset-bottom)] sm:pb-0">
                <div class="sm:hidden pt-2.5 pb-1 flex justify-center shrink-0" aria-hidden="true">
                    <span class="w-10 h-1 rounded-full bg-up-border-strong"></span>
                </div>

                <div class="px-5 py-3.5 border-b border-up-border flex items-center justify-between gap-2 shrink-0">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-semibold uppercase tracking-wider text-up-primary">Detail Pesanan</span>
                            @if(str_contains($selectedOrder->sumber, 'shopee'))
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-orange-500/15 text-orange-600 dark:text-orange-400 border border-orange-500/30 leading-snug">Shopee</span>
                            @elseif(str_contains($selectedOrder->sumber, 'tokopedia'))
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-emerald-500/15 text-emerald-700 dark:text-emerald-400 border border-emerald-500/30 leading-snug">Tokopedia</span>
                            @else
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-up-primary/15 text-up-primary border border-up-primary/30 leading-snug">Web Ute</span>
                            @endif
                        </div>
                        <h3 id="detail-order-title" class="text-base font-extrabold text-up-text font-mono mt-0.5">{{ $selectedOrder->no_transaksi }}</h3>
                    </div>
                    <button type="button" wire:click="tutupDetail" class="w-11 h-11 sm:w-9 sm:h-9 rounded-xl text-up-text-muted hover:text-up-text hover:bg-up-bg-muted cursor-pointer flex items-center justify-center" aria-label="Tutup detail pesanan">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="p-4 sm:p-5 overflow-y-auto overscroll-contain space-y-4 text-xs">
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 p-3.5 rounded-xl bg-up-bg-muted border border-up-border">
                        <div>
                            <span class="text-up-text-muted">Pelanggan:</span>
                            <p class="font-bold text-up-text mt-0.5">{{ $selectedOrder->pelanggan?->nama ?? 'Konsumen Umum' }}</p>
                        </div>
                        <div>
                            <span class="text-up-text-muted">No. Kontak / WA:</span>
                            <p class="font-bold text-up-text mt-0.5 font-mono">{{ $selectedOrder->pelanggan?->telepon ?? '-' }}</p>
                        </div>
                        <div>
                            <span class="text-up-text-muted">Status Transaksi:</span>
                            <p class="font-bold text-up-primary mt-0.5 uppercase">{{ str_replace('_', ' ', $selectedOrder->status) }}</p>
                        </div>
                    </div>

                    @if($selectedOrder->status === 'kadaluarsa')
                        <div class="p-3.5 rounded-xl bg-up-red/12 border border-up-red/25 flex items-center gap-2.5 text-xs text-up-red font-medium">
                            <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Pesanan ini telah <strong>Kadaluarsa</strong> karena pembayaran tidak diselesaikan sebelum batas waktu berakhir.</span>
                        </div>
                    @endif

                    @if($selectedOrder->channelOrder)
                        <div class="p-3.5 rounded-xl bg-orange-500/10 border border-orange-500/25 space-y-1.5">
                            <span class="text-[11px] font-semibold text-orange-600 dark:text-orange-400 uppercase tracking-wider block">Informasi Omnichannel</span>
                            <div class="grid grid-cols-2 gap-2 text-up-text-secondary">
                                <div><span class="text-up-text-muted">Platform:</span> <span class="font-semibold text-up-text">{{ $selectedOrder->channelOrder->channel?->nama ?? 'Channel' }}</span></div>
                                <div><span class="text-up-text-muted">Channel Order ID:</span> <span class="font-mono font-bold text-up-text">{{ $selectedOrder->channelOrder->channel_order_id }}</span></div>
                                <div><span class="text-up-text-muted">Estimasi Fee Platform:</span> <span class="font-semibold text-up-red tabular-nums">Rp {{ number_format($selectedOrder->channelOrder->estimasi_biaya_platform, 0, ',', '.') }}</span></div>
                            </div>
                        </div>
                    @endif

                    @if($selectedOrder->pengiriman)
                        <div class="p-3.5 rounded-xl bg-sky-500/10 border border-sky-500/25 space-y-2">
                            <span class="text-[11px] font-semibold text-sky-600 dark:text-sky-400 uppercase tracking-wider block">Informasi Pengiriman</span>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-up-text-secondary">
                                <div>
                                    <span class="text-up-text-muted">Penerima:</span>
                                    <p class="font-semibold text-up-text">{{ $selectedOrder->pengiriman->nama_penerima }} ({{ $selectedOrder->pengiriman->telepon_tujuan }})</p>
                                </div>
                                <div>
                                    <span class="text-up-text-muted">Kurir / No. Resi:</span>
                                    <p class="font-semibold text-up-text">{{ $selectedOrder->pengiriman->kurir }} — <span class="font-mono text-up-primary">{{ $selectedOrder->pengiriman->tracking_id ?: 'Belum ada resi' }}</span></p>
                                </div>
                                <div class="sm:col-span-2">
                                    <span class="text-up-text-muted">Alamat Tujuan:</span>
                                    <p class="font-semibold text-up-text leading-relaxed">{{ $selectedOrder->pengiriman->alamat_tujuan }}</p>
                                </div>
                            </div>
                        </div>
                    @endif

                    <div>
                        <span class="text-[11px] font-semibold text-up-text-muted uppercase tracking-wider block mb-2">Daftar Suku Cadang</span>
                        <div class="divide-y divide-up-border-subtle border border-up-border rounded-xl overflow-hidden">
                            @foreach($selectedOrder->items as $it)
                                <div class="p-3 flex items-center justify-between gap-3 bg-up-bg-surface">
                                    <div class="min-w-0">
                                        <p class="font-bold text-up-text truncate">{{ $it->produk?->nama }}</p>
                                        <p class="text-[11px] text-up-text-muted font-mono">SKU: {{ $it->produk?->sku ?? '-' }}</p>
                                        @if(!empty($lokasiSelectedOrder[$it->produk_id]))
                                            <p class="text-[11px] font-semibold text-up-primary mt-0.5">Lokasi: {{ implode(' · ', $lokasiSelectedOrder[$it->produk_id]) }}</p>
                                        @else
                                            <p class="text-[11px] italic text-up-text-muted mt-0.5">Lokasi: Belum ada rak</p>
                                        @endif
                                    </div>
                                    <div class="text-right shrink-0">
                                        <p class="font-bold text-up-text tabular-nums">Rp {{ number_format($it->subtotal, 0, ',', '.') }}</p>
                                        <p class="text-[11px] text-up-text-muted">{{ $it->qtyLabel() }} x Rp {{ number_format($it->harga_satuan, 0, ',', '.') }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="pt-3 border-t border-up-border space-y-1.5 text-right">
                        <div class="flex justify-between text-up-text-secondary">
                            <span>Subtotal</span>
                            <span class="tabular-nums font-semibold text-up-text">Rp {{ number_format($selectedOrder->subtotal, 0, ',', '.') }}</span>
                        </div>
                        @if((float) $selectedOrder->ppn_nominal > 0)
                            <div class="flex justify-between text-up-text-secondary">
                                <span>PPN</span>
                                <span class="tabular-nums font-semibold text-up-text">Rp {{ number_format($selectedOrder->ppn_nominal, 0, ',', '.') }}</span>
                            </div>
                        @endif
                        <div class="flex justify-between text-base font-extrabold text-up-text pt-1.5 border-t border-up-border">
                            <span>Total Akhir</span>
                            <span class="tabular-nums text-up-primary">Rp {{ number_format($selectedOrder->total_akhir, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>

                <div class="px-5 py-3.5 border-t border-up-border bg-up-bg-muted flex justify-end shrink-0">
                    <button type="button" wire:click="tutupDetail" class="min-h-[44px] sm:min-h-[38px] px-5 rounded-xl border border-up-border bg-up-bg-surface font-semibold text-xs text-up-text hover:bg-up-border/50 cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL SERAH TERIMA & KASIR PICKUP TOKO (.ui-v2 opaque) --}}
    @if($showPickupModal && $pickupOrder)
        @php
            $isBelumLunas = $pickupOrder->status === 'menunggu_pembayaran';
        @endphp
        <div
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center sm:p-4 bg-slate-950/65 overscroll-contain"
            role="dialog"
            aria-modal="true"
            aria-labelledby="pickup-modal-title"
            @click.self="$wire.set('showPickupModal', false)"
            @keydown.escape.window="$wire.set('showPickupModal', false)"
        >
            <div class="bg-up-bg-surface rounded-t-2xl sm:rounded-2xl border-t sm:border border-up-border shadow-2xl w-full sm:max-w-lg max-h-[92dvh] flex flex-col overflow-hidden pb-[env(safe-area-inset-bottom)] sm:pb-0">
                <div class="sm:hidden pt-2.5 pb-1 flex justify-center shrink-0" aria-hidden="true">
                    <span class="w-10 h-1 rounded-full bg-up-border-strong"></span>
                </div>

                <div class="px-5 py-3.5 border-b border-up-border flex items-center justify-between shrink-0">
                    <h3 id="pickup-modal-title" class="text-sm font-bold text-up-text flex items-center gap-2">
                        <svg class="w-4 h-4 text-up-amber shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                        <span>{{ $isBelumLunas ? 'Pembayaran & Serah Terima Kasir Toko' : 'Serah Terima Pesanan Pickup' }}</span>
                    </h3>
                    <button type="button" wire:click="$set('showPickupModal', false)" class="w-11 h-11 sm:w-9 sm:h-9 rounded-xl text-up-text-muted hover:text-up-text hover:bg-up-bg-muted flex items-center justify-center cursor-pointer" aria-label="Tutup modal pickup">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="p-5 overflow-y-auto overscroll-contain space-y-4 text-xs">
                    <div class="p-3.5 rounded-xl bg-amber-500/12 border border-amber-500/25 text-amber-800 dark:text-amber-300 space-y-1">
                        <div class="flex justify-between">
                            <span>No. Pesanan:</span>
                            <strong class="font-mono text-up-text">{{ $pickupOrder->no_transaksi }}</strong>
                        </div>
                        <div class="flex justify-between">
                            <span>Pelanggan:</span>
                            <strong class="text-up-text">{{ $pickupOrder->pelanggan?->nama ?? 'Konsumen Umum' }}</strong>
                        </div>
                        <div class="flex justify-between">
                            <span>Total Tagihan:</span>
                            <strong class="text-sm font-extrabold text-up-primary tabular-nums">Rp {{ number_format($pickupOrder->total_akhir, 0, ',', '.') }}</strong>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <span class="font-semibold text-[11px] text-up-text-muted uppercase tracking-wider block">Periksa Item yang Diserahkan:</span>
                        <div class="max-h-40 overflow-y-auto overscroll-contain divide-y divide-up-border-subtle border border-up-border rounded-xl bg-up-bg-muted/50">
                            @foreach($pickupOrder->items as $it)
                                <div class="flex justify-between items-center gap-2 p-2.5 text-xs">
                                    <span class="min-w-0">
                                        <span class="block font-semibold text-up-text truncate">{{ $it->produk?->nama }}</span>
                                        @if(!empty($lokasiPickupOrder[$it->produk_id]))
                                            <span class="block text-[11px] font-semibold text-up-primary">Lokasi: {{ implode(' · ', $lokasiPickupOrder[$it->produk_id]) }}</span>
                                        @else
                                            <span class="block text-[11px] italic text-up-text-muted">Lokasi: Belum ada rak</span>
                                        @endif
                                    </span>
                                    <span class="text-right font-mono font-bold text-up-primary shrink-0">{{ $it->qtyLabel() }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    @if($isBelumLunas)
                        <div class="space-y-3 pt-2 border-t border-up-border">
                            <div>
                                <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Metode Bayar di Kasir Toko</label>
                                <div class="grid grid-cols-3 gap-2">
                                    <button type="button" wire:click="$set('metodeBayarPickup', 'tunai')" class="min-h-[44px] px-2 rounded-xl border text-center font-semibold transition-colors cursor-pointer {{ $metodeBayarPickup === 'tunai' ? 'border-up-primary bg-up-primary/12 text-up-primary' : 'border-up-border text-up-text-secondary bg-up-bg-muted' }}">
                                        Tunai (Laci)
                                    </button>
                                    <button type="button" wire:click="$set('metodeBayarPickup', 'qris')" class="min-h-[44px] px-2 rounded-xl border text-center font-semibold transition-colors cursor-pointer {{ $metodeBayarPickup === 'qris' ? 'border-up-primary bg-up-primary/12 text-up-primary' : 'border-up-border text-up-text-secondary bg-up-bg-muted' }}">
                                        QRIS Toko
                                    </button>
                                    <button type="button" wire:click="$set('metodeBayarPickup', 'edc')" class="min-h-[44px] px-2 rounded-xl border text-center font-semibold transition-colors cursor-pointer {{ $metodeBayarPickup === 'edc' ? 'border-up-primary bg-up-primary/12 text-up-primary' : 'border-up-border text-up-text-secondary bg-up-bg-muted' }}">
                                        EDC Kartu
                                    </button>
                                </div>
                            </div>

                            @if($metodeBayarPickup === 'tunai')
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-semibold text-up-text-secondary mb-1">Nominal Diterima</label>
                                        <input
                                            type="number"
                                            wire:model.live.debounce.200ms="nominalBayarPickup"
                                            class="ui-input-native w-full px-3.5 py-2 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-mono font-bold text-up-text min-h-[44px] sm:min-h-[38px]"
                                        />
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-up-text-secondary mb-1">Kembalian</label>
                                        <div class="px-3.5 py-2.5 rounded-xl bg-up-bg-muted border border-up-border text-sm font-mono font-extrabold text-emerald-600 dark:text-emerald-400 min-h-[44px] sm:min-h-[38px] flex items-center">
                                            Rp {{ number_format($kembalianPickup, 0, ',', '.') }}
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @else
                        <div class="p-3 rounded-xl bg-up-mint/15 border border-up-mint/30 text-emerald-700 dark:text-emerald-400 text-xs font-semibold flex items-center gap-2">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            <span>Pesanan ini sudah lunas via pembayaran online. Tinggal serahkan barang fisik.</span>
                        </div>
                    @endif
                </div>

                <div class="px-5 py-3.5 border-t border-up-border bg-up-bg-surface flex justify-end gap-2 shrink-0">
                    <button type="button" wire:click="$set('showPickupModal', false)" class="min-h-[44px] px-4 py-2 rounded-xl border border-up-border bg-up-bg-muted text-xs font-semibold text-up-text-secondary cursor-pointer">
                        Batal
                    </button>
                    <button type="button" wire:click="prosesPickupKasir" class="min-h-[44px] px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-xs font-bold text-white transition-colors cursor-pointer inline-flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        <span>{{ $isBelumLunas ? 'Terima Pembayaran & Serahkan' : 'Konfirmasi Serah Terima' }}</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL KIRIM & INPUT RESI (.ui-v2 opaque) --}}
    @if($showKirimModal)
        <div
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center sm:p-4 bg-slate-950/65 overscroll-contain"
            role="dialog"
            aria-modal="true"
            aria-labelledby="kirim-modal-title"
            @click.self="$wire.set('showKirimModal', false)"
            @keydown.escape.window="$wire.set('showKirimModal', false)"
        >
            <div class="bg-up-bg-surface rounded-t-2xl sm:rounded-2xl border-t sm:border border-up-border shadow-2xl w-full sm:max-w-md overflow-hidden pb-[env(safe-area-inset-bottom)] sm:pb-0">
                <div class="sm:hidden pt-2.5 pb-1 flex justify-center shrink-0" aria-hidden="true">
                    <span class="w-10 h-1 rounded-full bg-up-border-strong"></span>
                </div>

                <div class="px-5 py-3.5 border-b border-up-border flex items-center justify-between">
                    <h3 id="kirim-modal-title" class="text-sm font-bold text-up-text flex items-center gap-2">
                        <svg class="w-4 h-4 text-sky-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                        <span>Input Pengiriman &amp; Resi</span>
                    </h3>
                    <button type="button" wire:click="$set('showKirimModal', false)" class="w-11 h-11 sm:w-9 sm:h-9 rounded-xl text-up-text-muted hover:text-up-text hover:bg-up-bg-muted flex items-center justify-center cursor-pointer" aria-label="Tutup modal pengiriman">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="p-5 space-y-3.5 text-xs">
                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Pilih Ekspedisi / Kurir</label>
                        <select wire:model="kurirPilihan" class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-semibold text-up-text min-h-[44px] sm:min-h-[38px]">
                            <option value="J&T Express">J&amp;T Express</option>
                            <option value="JNE Express">JNE Express</option>
                            <option value="SiCepat">SiCepat Express</option>
                            <option value="AnterAja">AnterAja</option>
                            <option value="Shopee Xpress">Shopee Xpress</option>
                            <option value="Biteship Instant">Biteship Instant</option>
                            <option value="GoSend">GoSend (Gojek)</option>
                            <option value="GrabExpress">GrabExpress</option>
                            <option value="Kurir Toko / Internal">Kurir Toko / Internal</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Nomor Resi / Bukti Tracking</label>
                        <input
                            type="text"
                            wire:model="nomorResi"
                            placeholder="Contoh: JT98231024823"
                            class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-mono font-bold text-up-text min-h-[44px] sm:min-h-[38px]"
                        />
                        <p class="text-[11px] text-up-text-muted mt-1.5">Nomor resi otomatis dikirim via WhatsApp dan notifikasi akun konsumen.</p>
                    </div>
                </div>

                <div class="px-5 py-3.5 border-t border-up-border bg-up-bg-muted flex justify-end gap-2">
                    <button type="button" wire:click="$set('showKirimModal', false)" class="min-h-[44px] px-4 py-2 rounded-xl border border-up-border bg-up-bg-surface text-xs font-semibold text-up-text-secondary cursor-pointer">
                        Batal
                    </button>
                    <button type="button" wire:click="simpanPengiriman" class="min-h-[44px] px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-500 text-xs font-bold text-white transition-colors cursor-pointer">
                        Kirim &amp; Beritahu Konsumen
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL BATALKAN PESANAN (.ui-v2 opaque) --}}
    @if($showBatalModal)
        <div
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center sm:p-4 bg-slate-950/65 overscroll-contain"
            role="dialog"
            aria-modal="true"
            aria-labelledby="batal-order-modal-title"
            @click.self="$wire.set('showBatalModal', false)"
            @keydown.escape.window="$wire.set('showBatalModal', false)"
        >
            <div class="bg-up-bg-surface rounded-t-2xl sm:rounded-2xl border-t sm:border border-up-border shadow-2xl w-full sm:max-w-md overflow-hidden pb-[env(safe-area-inset-bottom)] sm:pb-0">
                <div class="sm:hidden pt-2.5 pb-1 flex justify-center shrink-0" aria-hidden="true">
                    <span class="w-10 h-1 rounded-full bg-up-border-strong"></span>
                </div>

                <div class="px-5 py-3.5 border-b border-up-border flex items-center justify-between">
                    <h3 id="batal-order-modal-title" class="text-sm font-bold text-up-red flex items-center gap-2">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <span>Batalkan Pesanan</span>
                    </h3>
                    <button type="button" wire:click="$set('showBatalModal', false)" class="w-11 h-11 sm:w-9 sm:h-9 rounded-xl text-up-text-muted hover:text-up-text hover:bg-up-bg-muted flex items-center justify-center cursor-pointer" aria-label="Tutup modal batal">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="p-5 space-y-3 text-xs">
                    <p class="text-up-text-secondary">
                        Jika pesanan sudah lunas atau diproses, stok yang telah terpotong akan <strong class="text-up-text">otomatis dikembalikan</strong> ke saldo gudang.
                    </p>
                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Alasan Pembatalan</label>
                        <textarea
                            wire:model="alasanBatal"
                            rows="2"
                            placeholder="Contoh: Stok barang habis / konsumen meminta pembatalan..."
                            class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs text-up-text focus:outline-none focus:border-up-red"
                        ></textarea>
                    </div>
                </div>

                <div class="px-5 py-3.5 border-t border-up-border bg-up-bg-muted flex justify-end gap-2">
                    <button type="button" wire:click="$set('showBatalModal', false)" class="min-h-[44px] px-4 py-2 rounded-xl border border-up-border bg-up-bg-surface text-xs font-semibold text-up-text-secondary cursor-pointer">
                        Kembali
                    </button>
                    <button type="button" wire:click="eksekusiBatal" class="min-h-[44px] px-4 py-2 rounded-xl bg-up-red hover:bg-red-600 text-xs font-bold text-white transition-colors cursor-pointer">
                        Konfirmasi Batalkan
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL CETAK STRUK KASIR & SERAH TERIMA TERSTANDAR (SOT PRINTER) --}}
    @include('partials.thermal-receipt-modal')
</div>
