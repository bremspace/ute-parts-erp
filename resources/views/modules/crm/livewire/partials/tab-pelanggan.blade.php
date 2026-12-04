{{-- Tab 1: Data Pelanggan & Membership --}}
<div class="space-y-4">
    {{-- Toolbar: Pencarian, Filter & Action Buttons --}}
    <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3 bg-up-bg-surface border border-up-border p-3 sm:p-3.5 rounded-2xl">
        <div class="flex flex-col md:flex-row items-stretch md:items-center gap-2 flex-1 min-w-0">
            <div class="flex-1 min-w-0 sm:min-w-[220px]">
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari nama, HP, email, kode agen..."
                    class="w-full px-3 py-2 rounded-xl border border-up-border bg-up-bg-elevated text-sm text-up-text min-h-[42px] focus:outline-none focus:ring-2 focus:ring-up-primary"
                />
            </div>
            <div class="grid grid-cols-2 sm:flex sm:items-center gap-2 w-full sm:w-auto">
                <select wire:model.live="filterTierId" class="px-3 py-2 rounded-xl border border-up-border bg-up-bg-elevated text-sm sm:text-xs font-medium text-up-text min-h-[42px] w-full sm:w-auto focus:outline-none focus:ring-2 focus:ring-up-primary">
                    <option value="">Semua Tier</option>
                    @foreach($tiers as $t)
                        <option value="{{ $t->id }}">{{ $t->nama }}</option>
                    @endforeach
                </select>

                <select wire:model.live="filterTipeKonsumen" class="px-3 py-2 rounded-xl border border-up-border bg-up-bg-elevated text-sm sm:text-xs font-medium text-up-text min-h-[42px] w-full sm:w-auto focus:outline-none focus:ring-2 focus:ring-up-primary">
                    <option value="">Semua Tipe</option>
                    <option value="retail">Retail</option>
                    <option value="reseller">Reseller</option>
                    <option value="agen">Agen B2B</option>
                </select>

                <label class="col-span-2 sm:col-span-1 flex items-center justify-center sm:justify-start gap-2 text-xs text-up-text font-medium cursor-pointer select-none px-3 py-2 rounded-xl bg-up-bg-elevated border border-up-border hover:bg-up-bg-hover transition-colors min-h-[42px] shrink-0" title="Tampilkan hanya pelanggan yang terdaftar sebagai mitra reseller atau agen">
                    <input type="checkbox" wire:model.live="filterReseller" class="accent-up-primary w-4 h-4 rounded cursor-pointer" />
                    <span class="whitespace-nowrap">Mitra Aktif</span>
                </label>

                @if($search !== '' || $filterTierId !== null || $filterReseller || $filterTipeKonsumen !== '')
                    <x-ui.button wire:click="resetFilter" variant="ghost" size="sm" class="col-span-2 sm:col-span-1 min-h-[42px]" title="Reset semua filter pencarian">
                        Reset
                    </x-ui.button>
                @endif
            </div>
        </div>

        <div class="flex items-center gap-2 pt-2 xl:pt-0 border-t xl:border-t-0 border-up-border-subtle justify-stretch sm:justify-end flex-wrap sm:flex-nowrap shrink-0">
            @can('crm.create')
                <x-ui.button wire:click="$set('showPelangganBaruModal', true)" variant="primary" class="flex-1 sm:flex-initial min-h-[42px] whitespace-nowrap">
                    + Tambah Pelanggan
                </x-ui.button>
            @endcan

            @can('crm.broadcast')
                <x-ui.button
                    wire:click="$set('showBroadcastModal', true)"
                    variant="secondary"
                    class="flex-1 sm:flex-initial min-h-[42px] whitespace-nowrap"
                    title="Kirim pesan massal via WA, Email, atau In-App Notifikasi"
                >
                    Broadcast Promo
                </x-ui.button>
            @endcan
        </div>
    </div>

    {{-- Tabel Pelanggan (Dual-Mode Desktop & Mobile Cards) --}}
    <x-ui.data-table
        :headers="[
            'Pelanggan',
            'Telepon',
            'Tier',
            ['label' => 'Belanja 12 Bln', 'align' => 'right'],
            ['label' => 'Poin Loyalty', 'align' => 'right'],
            'Tipe',
            ['label' => 'Aksi', 'align' => 'right'],
        ]"
        :empty="$customers->isEmpty()"
    >
        @foreach($customers as $c)
            <tr wire:key="pelanggan-row-{{ $c->id }}" class="hover:bg-up-bg-hover/60 transition-colors">
                <td class="py-3 px-4 align-middle">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <span class="font-semibold text-up-text">{{ $c->nama }}</span>
                        @if($c->status === 'pending')
                            <x-ui.badge variant="warning">PENDING</x-ui.badge>
                        @endif
                        @if($c->tipe_konsumen === 'agen' || $c->kode_agen)
                            <x-ui.badge variant="warning">AGEN B2B</x-ui.badge>
                        @elseif($c->is_reseller || $c->tipe_konsumen === 'reseller')
                            <x-ui.badge variant="info">RESELLER</x-ui.badge>
                        @endif
                    </div>
                    @if($c->email || $c->kode_agen || $c->referral_kode)
                        <div class="flex items-center gap-2 mt-0.5 flex-wrap text-xs text-up-text-muted">
                            @if($c->email)
                                <span class="truncate max-w-[200px]">{{ $c->email }}</span>
                            @endif
                            @if($c->kode_agen)
                                <span class="font-mono font-semibold text-up-amber bg-up-amber/10 px-1.5 py-0.5 rounded border border-up-amber/20">{{ $c->kode_agen }}</span>
                            @endif
                            @if($c->referral_kode)
                                <span class="font-mono">Ref: {{ $c->referral_kode }}</span>
                            @endif
                        </div>
                    @endif
                </td>
                <td class="py-3 px-4 align-middle text-xs text-up-text-secondary font-mono whitespace-nowrap">
                    {{ $c->telepon ?? '-' }}
                </td>
                <td class="py-3 px-4 align-middle whitespace-nowrap">
                    <x-ui.tier-badge :tier="$c->tierMembership?->nama ?? ($c->is_reseller ? 'Reseller' : 'Retail')" />
                </td>
                <td class="py-3 px-4 align-middle text-right tabular-nums font-mono font-semibold text-up-text text-sm whitespace-nowrap">
                    Rp {{ number_format($c->total_belanja_12bulan, 0, ',', '.') }}
                </td>
                <td class="py-3 px-4 align-middle text-right tabular-nums font-mono text-up-text-secondary text-sm whitespace-nowrap">
                    <span class="font-bold text-up-primary">{{ number_format($c->poin_loyalty) }}</span> pts
                </td>
                <td class="py-3 px-4 align-middle whitespace-nowrap">
                    @if($c->tipe_konsumen === 'agen' || $c->kode_agen)
                        <span class="text-xs font-bold text-up-amber">Agen / B2B</span>
                    @elseif($c->is_reseller || $c->tipe_konsumen === 'reseller')
                        <span class="text-xs font-semibold text-up-primary">Reseller</span>
                    @else
                        <span class="text-xs text-up-text-secondary">Retail</span>
                    @endif
                </td>
                <td class="py-3 px-4 align-middle text-right whitespace-nowrap">
                    <div class="inline-flex items-center justify-end gap-1.5"
                         x-data="{
                             menuOpen: false,
                             top: 0,
                             right: 0,
                             toggleMenu() {
                                 if (this.menuOpen) { this.menuOpen = false; return; }
                                 const r = this.$refs.menuBtn.getBoundingClientRect();
                                 const spaceBelow = window.innerHeight - r.bottom;
                                 this.top = spaceBelow < 220 ? Math.max(8, r.top - 210) : (r.bottom + 6);
                                 this.right = Math.max(8, window.innerWidth - r.right);
                                 this.menuOpen = true;
                             }
                         }"
                         @keydown.escape.window="menuOpen = false"
                         @scroll.window="menuOpen = false">
                        <x-ui.button wire:click="$set('selectedCustomerId', {{ $c->id }})" variant="secondary" size="sm">
                            Detail 360°
                        </x-ui.button>

                        @can('crm.edit')
                            <x-ui.button wire:click="openEditPelangganModal({{ $c->id }})" variant="ghost" size="sm" title="Edit Data Pelanggan">
                                Edit
                            </x-ui.button>
                        @endcan

                        <button
                            type="button"
                            x-ref="menuBtn"
                            @click="toggleMenu()"
                            aria-label="Menu aksi {{ $c->nama }}"
                            title="Aksi lainnya"
                            class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-up-border bg-up-bg-elevated text-up-text-secondary hover:text-up-text hover:bg-up-bg-hover active:scale-95 transition-[transform,background-color,color] duration-120 cursor-pointer"
                        >
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                <path d="M10 6a1.5 1.5 0 110-3 1.5 1.5 0 010 3zm0 5.5a1.5 1.5 0 110-3 1.5 1.5 0 010 3zm0 5.5a1.5 1.5 0 110-3 1.5 1.5 0 010 3z"/>
                            </svg>
                        </button>

                        <template x-teleport="body">
                            <div
                                x-show="menuOpen"
                                x-cloak
                                @click.outside="menuOpen = false"
                                x-transition:enter="transition-[transform,opacity] ease-[cubic-bezier(0.23,1,0.32,1)] duration-150"
                                x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                                x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                                x-transition:leave="transition-[transform,opacity] ease-[cubic-bezier(0.23,1,0.32,1)] duration-110"
                                x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                                x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                                :style="`top: ${top}px; right: ${right}px;`"
                                class="fixed z-[120] w-48 origin-top-right rounded-xl bg-up-bg-surface border border-up-border shadow-2xl py-1.5 text-left"
                            >
                                @if($c->status === 'pending' && (isSuperAdminOrOwner() || auth()->user()?->can('crm.edit')))
                                    <button type="button"
                                            wire:click="prosesApprovalPelanggan({{ $c->id }}, 'aktif')"
                                            wire:confirm="Setujui pelanggan '{{ $c->nama }}'? Akun akan aktif dan bisa dipakai di POS/Servis."
                                            @click="menuOpen = false"
                                            class="w-full px-3.5 py-2 text-xs font-semibold text-up-mint hover:bg-up-bg-hover flex items-center gap-2 transition-colors cursor-pointer">
                                        <span>✓ Setujui Pelanggan</span>
                                    </button>
                                    <button type="button"
                                            wire:click="prosesApprovalPelanggan({{ $c->id }}, 'ditolak')"
                                            wire:confirm="Tolak pendaftaran pelanggan '{{ $c->nama }}'?"
                                            @click="menuOpen = false"
                                            class="w-full px-3.5 py-2 text-xs font-semibold text-up-red hover:bg-up-bg-hover flex items-center gap-2 transition-colors cursor-pointer">
                                        <span>✕ Tolak Pelanggan</span>
                                    </button>
                                @endif

                                @if(!empty($c->telepon))
                                    <button type="button"
                                            wire:click="kirimDataWa({{ $c->id }})"
                                            @click="menuOpen = false"
                                            class="w-full px-3.5 py-2 text-xs font-medium text-up-mint hover:bg-up-bg-hover flex items-center gap-2 transition-colors cursor-pointer">
                                        <span>Kirim Data WA</span>
                                    </button>
                                @endif

                                @can('lihat-audit-log')
                                    <button type="button"
                                            wire:click="bukaRiwayat('pelanggan', {{ $c->id }})"
                                            @click="menuOpen = false"
                                            class="w-full px-3.5 py-2 text-xs font-medium text-up-text hover:bg-up-bg-hover flex items-center gap-2 transition-colors cursor-pointer">
                                        <span>Riwayat Audit</span>
                                    </button>
                                @endcan

                                @can('crm.edit')
                                    @if(empty($c->password))
                                        <button type="button"
                                                wire:click="openAktivasiModal({{ $c->id }})"
                                                @click="menuOpen = false"
                                                class="w-full px-3.5 py-2 text-xs font-medium text-up-primary hover:bg-up-bg-hover flex items-center gap-2 transition-colors cursor-pointer">
                                            <span>Buat Kode Aktivasi</span>
                                        </button>
                                    @endif
                                    <button type="button"
                                            wire:click="openResetPasswordModal({{ $c->id }})"
                                            @click="menuOpen = false"
                                            class="w-full px-3.5 py-2 text-xs font-medium text-up-text hover:bg-up-bg-hover flex items-center gap-2 transition-colors cursor-pointer">
                                        <span>Reset Sandi</span>
                                    </button>
                                @endcan

                                @if(isSuperAdminOrOwner() || auth()->user()?->can('crm.delete'))
                                    <div class="my-1 border-t border-up-border-subtle"></div>
                                    <button type="button"
                                            wire:click="hapusPelanggan({{ $c->id }})"
                                            wire:confirm="Yakin ingin menghapus pelanggan '{{ $c->nama }}'?"
                                            @click="menuOpen = false"
                                            class="w-full px-3.5 py-2 text-xs font-semibold text-up-red hover:bg-up-red/10 flex items-center gap-2 transition-colors cursor-pointer">
                                        <span>Hapus Pelanggan</span>
                                    </button>
                                @endif
                            </div>
                        </template>
                    </div>
                </td>
            </tr>
        @endforeach

        <x-slot:emptySlot>
            <div class="py-12">
                <x-ui.empty-state
                    size="sm"
                    icon="search"
                    title="Pelanggan Tidak Ditemukan"
                    description="Belum ada data pelanggan yang cocok dengan pencarian atau filter."
                />
            </div>
        </x-slot:emptySlot>

        <x-slot:mobileCards>
            @foreach($customers as $c)
                <div wire:key="pelanggan-card-{{ $c->id }}" class="p-4 space-y-3 bg-up-bg-surface">
                    <div class="flex items-start justify-between gap-2.5">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <h4 class="font-bold text-up-text text-sm truncate">{{ $c->nama }}</h4>
                                @if($c->status === 'pending')
                                    <x-ui.badge variant="warning">PENDING</x-ui.badge>
                                @endif
                                @if($c->tipe_konsumen === 'agen' || $c->kode_agen)
                                    <x-ui.badge variant="warning">AGEN B2B</x-ui.badge>
                                @elseif($c->is_reseller || $c->tipe_konsumen === 'reseller')
                                    <x-ui.badge variant="info">RESELLER</x-ui.badge>
                                @endif
                            </div>
                            <div class="flex items-center gap-2 mt-1 text-xs text-up-text-muted font-mono flex-wrap">
                                <span>{{ $c->telepon ?? '-' }}</span>
                                @if($c->kode_agen)
                                    <span class="text-up-amber bg-up-amber/10 px-1.5 py-0.5 rounded border border-up-amber/20">{{ $c->kode_agen }}</span>
                                @endif
                                @if($c->referral_kode)
                                    <span>Ref: {{ $c->referral_kode }}</span>
                                @endif
                            </div>
                            @if($c->email)
                                <span class="block text-xs text-up-text-muted truncate mt-0.5">{{ $c->email }}</span>
                            @endif
                        </div>
                        <div class="shrink-0">
                            <x-ui.tier-badge :tier="$c->tierMembership?->nama ?? ($c->is_reseller ? 'Reseller' : 'Retail')" />
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2 text-xs pt-2.5 border-t border-up-border-subtle">
                        <div class="p-2.5 rounded-xl bg-up-bg-elevated border border-up-border-subtle">
                            <span class="text-up-text-muted text-[11px] uppercase font-semibold block">Belanja 12 Bln</span>
                            <span class="font-bold text-up-text tabular-nums font-mono text-xs mt-0.5 block">Rp {{ number_format($c->total_belanja_12bulan, 0, ',', '.') }}</span>
                        </div>
                        <div class="p-2.5 rounded-xl bg-up-bg-elevated border border-up-border-subtle">
                            <span class="text-up-text-muted text-[11px] uppercase font-semibold block">Poin Loyalty</span>
                            <span class="font-bold text-up-primary tabular-nums font-mono text-xs mt-0.5 block">{{ number_format($c->poin_loyalty) }} pts</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 pt-1"
                         x-data="{
                             mobileMenu: false,
                             top: 0,
                             right: 0,
                             toggleMobileMenu() {
                                 if (this.mobileMenu) { this.mobileMenu = false; return; }
                                 const r = this.$refs.mBtn.getBoundingClientRect();
                                 const spaceBelow = window.innerHeight - r.bottom;
                                 this.top = spaceBelow < 240 ? Math.max(8, r.top - 230) : (r.bottom + 6);
                                 this.right = Math.max(8, window.innerWidth - r.right);
                                 this.mobileMenu = true;
                             }
                         }"
                         @keydown.escape.window="mobileMenu = false"
                         @scroll.window="mobileMenu = false">
                        <x-ui.button wire:click="$set('selectedCustomerId', {{ $c->id }})" variant="primary" size="sm" class="flex-1 min-h-[42px]">
                            Detail 360°
                        </x-ui.button>

                        @if(!empty($c->telepon))
                            <x-ui.button wire:click="kirimDataWa({{ $c->id }})" wire:loading.attr="disabled" variant="success" size="sm" class="min-h-[42px] px-3.5">
                                WA
                            </x-ui.button>
                        @endif

                        <button
                            type="button"
                            x-ref="mBtn"
                            @click="toggleMobileMenu()"
                            aria-label="Menu aksi {{ $c->nama }}"
                            class="inline-flex items-center justify-center w-[42px] h-[42px] rounded-xl border border-up-border bg-up-bg-elevated text-up-text-secondary hover:text-up-text hover:bg-up-bg-hover active:scale-95 transition-[transform,background-color,color] duration-120 cursor-pointer shrink-0"
                        >
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                <path d="M10 6a1.5 1.5 0 110-3 1.5 1.5 0 010 3zm0 5.5a1.5 1.5 0 110-3 1.5 1.5 0 010 3zm0 5.5a1.5 1.5 0 110-3 1.5 1.5 0 010 3z"/>
                            </svg>
                        </button>

                        <template x-teleport="body">
                            <div
                                x-show="mobileMenu"
                                x-cloak
                                @click.outside="mobileMenu = false"
                                x-transition:enter="transition-[transform,opacity] ease-[cubic-bezier(0.23,1,0.32,1)] duration-150"
                                x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                                x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                                x-transition:leave="transition-[transform,opacity] ease-[cubic-bezier(0.23,1,0.32,1)] duration-110"
                                x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                                x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                                :style="`top: ${top}px; right: ${right}px;`"
                                class="fixed z-[120] w-48 origin-top-right rounded-xl bg-up-bg-surface border border-up-border shadow-2xl py-1.5 text-left"
                            >
                                @can('crm.edit')
                                    <button type="button"
                                            wire:click="openEditPelangganModal({{ $c->id }})"
                                            @click="mobileMenu = false"
                                            class="w-full px-3.5 py-2.5 text-xs font-medium text-up-text hover:bg-up-bg-hover flex items-center gap-2 transition-colors cursor-pointer">
                                        <span>Edit Pelanggan</span>
                                    </button>
                                    @if(empty($c->password))
                                        <button type="button"
                                                wire:click="openAktivasiModal({{ $c->id }})"
                                                @click="mobileMenu = false"
                                                class="w-full px-3.5 py-2.5 text-xs font-medium text-up-primary hover:bg-up-bg-hover flex items-center gap-2 transition-colors cursor-pointer">
                                            <span>Buat Kode Aktivasi</span>
                                        </button>
                                    @endif
                                    <button type="button"
                                            wire:click="openResetPasswordModal({{ $c->id }})"
                                            @click="mobileMenu = false"
                                            class="w-full px-3.5 py-2.5 text-xs font-medium text-up-text hover:bg-up-bg-hover flex items-center gap-2 transition-colors cursor-pointer">
                                        <span>Reset Sandi</span>
                                    </button>
                                @endcan

                                @can('lihat-audit-log')
                                    <button type="button"
                                            wire:click="bukaRiwayat('pelanggan', {{ $c->id }})"
                                            @click="mobileMenu = false"
                                            class="w-full px-3.5 py-2.5 text-xs font-medium text-up-text hover:bg-up-bg-hover flex items-center gap-2 transition-colors cursor-pointer">
                                        <span>Riwayat Audit</span>
                                    </button>
                                @endcan

                                @if(isSuperAdminOrOwner() || auth()->user()?->can('crm.delete'))
                                    <div class="my-1 border-t border-up-border-subtle"></div>
                                    <button type="button"
                                            wire:click="hapusPelanggan({{ $c->id }})"
                                            wire:confirm="Yakin ingin menghapus pelanggan '{{ $c->nama }}'?"
                                            @click="mobileMenu = false"
                                            class="w-full px-3.5 py-2.5 text-xs font-semibold text-up-red hover:bg-up-red/10 flex items-center gap-2 transition-colors cursor-pointer">
                                        <span>Hapus Pelanggan</span>
                                    </button>
                                @endif
                            </div>
                        </template>
                    </div>
                </div>
            @endforeach
        </x-slot:mobileCards>

        <x-slot:pagination>{{ $customers->links() }}</x-slot:pagination>
    </x-ui.data-table>
</div>
