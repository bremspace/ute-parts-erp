<div class="ui-v2 space-y-5">
    {{-- KPI Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="p-4 rounded-2xl bg-up-bg-surface border border-up-border">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-up-text-muted">Voucher Aktif</p>
            <p class="text-2xl font-extrabold text-up-primary tabular-nums font-mono mt-1">{{ number_format($kpi['aktif']) }}</p>
        </div>
        <div class="p-4 rounded-2xl bg-up-bg-surface border border-up-border">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-up-text-muted">Klaim Bulan Ini</p>
            <p class="text-2xl font-extrabold text-up-mint tabular-nums font-mono mt-1">{{ number_format($kpi['klaim_bulan_ini']) }}</p>
        </div>
        <div class="p-4 rounded-2xl bg-up-bg-surface border border-up-border">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-up-text-muted">Diskon Diberikan</p>
            <p class="text-lg sm:text-xl font-extrabold text-up-amber tabular-nums font-mono mt-1 truncate">Rp {{ number_format($kpi['total_diskon'], 0, ',', '.') }}</p>
        </div>
        <div class="p-4 rounded-2xl bg-up-bg-surface border border-up-border">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-up-text-muted">Omzet dari Voucher</p>
            <p class="text-lg sm:text-xl font-extrabold text-up-text tabular-nums font-mono mt-1 truncate">Rp {{ number_format($kpi['omzet_voucher'], 0, ',', '.') }}</p>
        </div>
    </div>

    {{-- Toolbar Filter & Tambah --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 bg-up-bg-surface border border-up-border p-3.5 rounded-2xl">
        <div class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-2 flex-1 min-w-0">
            <input
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Cari nama atau kode voucher..."
                class="w-full sm:w-64 rounded-xl border border-up-border bg-up-bg-elevated px-3 py-2 text-sm sm:text-xs text-up-text focus:outline-none focus:ring-2 focus:ring-up-primary min-h-[42px]"
            />
            <div class="grid grid-cols-2 sm:flex gap-2">
                <select wire:model.live="filterStatus" class="rounded-xl border border-up-border bg-up-bg-elevated px-3 py-2 text-sm sm:text-xs font-medium text-up-text min-h-[42px] focus:outline-none focus:ring-2 focus:ring-up-primary">
                    <option value="">Semua Status</option>
                    <option value="aktif">Aktif</option>
                    <option value="menunggu_approval">Menunggu Approval</option>
                    <option value="dijeda">Dijeda</option>
                    <option value="ditolak">Ditolak</option>
                    <option value="kadaluarsa">Kadaluarsa</option>
                </select>
                <select wire:model.live="filterSumber" class="rounded-xl border border-up-border bg-up-bg-elevated px-3 py-2 text-sm sm:text-xs font-medium text-up-text min-h-[42px] focus:outline-none focus:ring-2 focus:ring-up-primary">
                    <option value="">Semua Sumber</option>
                    <option value="instagram">Instagram</option>
                    <option value="tiktok">TikTok</option>
                    <option value="wa_broadcast">WA Broadcast</option>
                    <option value="offline_poster">Poster Toko</option>
                    <option value="influencer">Influencer</option>
                </select>
            </div>
        </div>
        @can('voucher.create')
            <x-ui.button wire:click="bukaModalBuat" variant="primary" class="min-h-[44px] whitespace-nowrap active:scale-[0.97]">
                + Buat Voucher Promo
            </x-ui.button>
        @endcan
    </div>

    {{-- Tabel Kampanye Voucher (Dual-mode Desktop + Mobile Cards) --}}
    <x-ui.data-table
        :headers="['Kampanye & Kode', 'Potongan', 'Kuota', 'Target & Kanal', 'Berlaku s/d', 'Status', ['label' => 'Aksi', 'align' => 'right']]"
        :empty="$campaigns->isEmpty()"
        emptyIcon="inbox"
        emptyMessage="Belum Ada Voucher Promo"
    >
        <x-slot:mobile>
            @foreach($campaigns as $c)
                <div wire:key="voucher-mob-{{ $c->id }}" class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-bold text-sm text-up-text truncate">{{ $c->nama }}</p>
                            <div class="flex items-center gap-1.5 mt-1 flex-wrap">
                                @if($c->mode_kode === 'single_public')
                                    <span class="px-2 py-0.5 rounded-md bg-up-primary/15 text-up-primary font-mono text-xs font-bold">{{ $c->kode_utama }}</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-md bg-up-amber/15 text-up-amber font-mono text-xs font-bold">BATCH {{ $c->kode_prefix ?: 'UNIK' }}</span>
                                @endif
                                @if($c->sumber_kampanye)
                                    <span class="text-xs text-up-text-muted">#{{ $c->sumber_kampanye }}</span>
                                @endif
                            </div>
                        </div>
                        <x-ui.badge :variant="$c->status === 'aktif' ? 'success' : ($c->status === 'ditolak' ? 'danger' : 'warning')">
                            {{ str_replace('_', ' ', ucfirst($c->status)) }}
                        </x-ui.badge>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-xs bg-up-bg-muted p-2.5 rounded-xl border border-up-border-subtle">
                        <div>
                            <span class="text-up-text-muted block">Potongan</span>
                            <strong class="text-up-mint font-mono tabular-nums">
                                {{ $c->tipe_potongan === 'persen' ? rtrim(rtrim(number_format((float) $c->nilai_potongan, 2, '.', ''), '0'), '.').'%' : 'Rp '.number_format((float) $c->nilai_potongan, 0, ',', '.') }}
                            </strong>
                        </div>
                        <div>
                            <span class="text-up-text-muted block">Kuota</span>
                            <strong class="font-mono tabular-nums text-up-text">{{ number_format($c->kuota_terpakai) }} / {{ $c->kuota_total !== null ? number_format($c->kuota_total) : '∞' }}</strong>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" wire:click="bukaQrModal({{ $c->id }})" class="flex-1 min-h-[40px] px-3 rounded-xl bg-up-primary/15 text-up-primary text-xs font-semibold cursor-pointer active:scale-[0.97] transition-transform duration-150">QR &amp; Poster</button>
                        <button type="button" wire:click="bukaDetailModal({{ $c->id }})" class="min-h-[40px] px-3 rounded-xl bg-up-bg-elevated border border-up-border text-up-text text-xs font-semibold cursor-pointer active:scale-[0.97] transition-transform duration-150">ROI</button>
                        @can('crm.broadcast')
                            @if($c->status === 'aktif')
                                <button type="button" wire:click="sebarkanKeBroadcast({{ $c->id }})" class="min-h-[40px] px-3 rounded-xl bg-up-mint/15 text-up-mint text-xs font-semibold cursor-pointer active:scale-[0.97] transition-transform duration-150">Broadcast</button>
                            @endif
                        @endcan
                    </div>
                </div>
            @endforeach
        </x-slot:mobile>

        @foreach($campaigns as $c)
            <tr wire:key="voucher-row-{{ $c->id }}" class="hover:bg-up-bg-hover/60 transition-[background-color] duration-150 ease-[cubic-bezier(0.23,1,0.32,1)]">
                <td class="py-3 px-4 align-middle">
                    <p class="font-bold text-xs text-up-text">{{ $c->nama }}</p>
                    <div class="flex items-center gap-1.5 mt-1">
                        @if($c->mode_kode === 'single_public')
                            <span class="px-2 py-0.5 rounded-md bg-up-primary/15 text-up-primary font-mono text-[11px] font-bold">{{ $c->kode_utama }}</span>
                        @else
                            <span class="px-2 py-0.5 rounded-md bg-up-amber/15 text-up-amber font-mono text-[11px] font-bold">BATCH {{ $c->kode_prefix ?: 'UNIK' }}</span>
                        @endif
                        @if($c->sumber_kampanye)
                            <span class="text-[11px] text-up-text-muted">#{{ $c->sumber_kampanye }}</span>
                        @endif
                    </div>
                </td>
                <td class="py-3 px-4 align-middle text-xs font-bold tabular-nums font-mono whitespace-nowrap">
                    @if($c->tipe_potongan === 'persen')
                        <span class="text-up-mint">{{ rtrim(rtrim(number_format((float) $c->nilai_potongan, 2, '.', ''), '0'), '.') }}%</span>
                        @if($c->max_diskon_nominal)
                            <span class="block text-[11px] font-normal text-up-text-muted">Maks Rp {{ number_format((float) $c->max_diskon_nominal, 0, ',', '.') }}</span>
                        @endif
                    @else
                        <span class="text-up-mint">Rp {{ number_format((float) $c->nilai_potongan, 0, ',', '.') }}</span>
                    @endif
                    @if($c->min_belanja > 0)
                        <span class="block text-[11px] font-normal text-up-text-muted">Min Rp {{ number_format((float) $c->min_belanja, 0, ',', '.') }}</span>
                    @endif
                </td>
                <td class="py-3 px-4 align-middle text-xs font-mono tabular-nums whitespace-nowrap">
                    <span class="font-bold text-up-text">{{ number_format($c->kuota_terpakai) }}</span>
                    <span class="text-up-text-muted">/</span>
                    <span class="text-up-text-secondary">{{ $c->kuota_total !== null ? number_format($c->kuota_total) : '∞' }}</span>
                </td>
                <td class="py-3 px-4 align-middle text-xs text-up-text-secondary">
                    <span class="block capitalize">{{ str_replace('_', ' ', $c->target_audiens) }}</span>
                    <span class="text-[11px] text-up-text-muted">{{ implode(', ', array_map('strtoupper', $c->kanal_berlaku ?? [])) }}</span>
                </td>
                <td class="py-3 px-4 align-middle text-xs font-mono text-up-text-secondary whitespace-nowrap">
                    {{ $c->berakhir_at?->format('d/m/Y H:i') ?? '-' }}
                </td>
                <td class="py-3 px-4 align-middle whitespace-nowrap">
                    <x-ui.badge :variant="$c->status === 'aktif' ? 'success' : ($c->status === 'ditolak' ? 'danger' : 'warning')">
                        {{ str_replace('_', ' ', ucfirst($c->status)) }}
                    </x-ui.badge>
                </td>
                <td class="py-3 px-4 align-middle text-right whitespace-nowrap">
                    <div class="inline-flex items-center gap-1.5">
                        <button type="button" wire:click="bukaQrModal({{ $c->id }})" class="px-2.5 py-1.5 rounded-lg bg-up-primary/15 hover:bg-up-primary/25 text-up-primary text-[11px] font-semibold cursor-pointer min-h-[34px] active:scale-[0.97] transition-[background-color,transform] duration-150">
                            QR &amp; Poster
                        </button>
                        <button type="button" wire:click="bukaDetailModal({{ $c->id }})" class="px-2.5 py-1.5 rounded-lg bg-up-bg-elevated hover:bg-up-bg-hover border border-up-border text-up-text text-[11px] font-semibold cursor-pointer min-h-[34px] active:scale-[0.97] transition-[background-color,transform] duration-150">
                            ROI
                        </button>
                        @can('crm.broadcast')
                            @if($c->status === 'aktif')
                                <button type="button" wire:click="sebarkanKeBroadcast({{ $c->id }})" class="px-2.5 py-1.5 rounded-lg bg-up-mint/15 hover:bg-up-mint/25 text-up-mint text-[11px] font-semibold cursor-pointer min-h-[34px] active:scale-[0.97] transition-[background-color,transform] duration-150">
                                    Broadcast
                                </button>
                            @endif
                        @endcan
                        @can('voucher.edit')
                            @if(in_array($c->status, ['aktif', 'dijeda'], true))
                                <button type="button" wire:click="togglePause({{ $c->id }})" class="px-2.5 py-1.5 rounded-lg bg-up-amber/15 hover:bg-up-amber/25 text-up-amber text-[11px] font-semibold cursor-pointer min-h-[34px] active:scale-[0.97] transition-[background-color,transform] duration-150">
                                    {{ $c->status === 'aktif' ? 'Jeda' : 'Aktifkan' }}
                                </button>
                            @endif
                        @endcan
                    </div>
                </td>
            </tr>
        @endforeach
    </x-ui.data-table>

    <div>{{ $campaigns->links() }}</div>

    {{-- MODAL BUAT VOUCHER --}}
    @if($showFormModal)
        @teleport('body')
            <div class="ui-v2 fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-950/65 sm:p-4" role="dialog" aria-modal="true" @keydown.escape.window="$wire.set('showFormModal', false)">
                <x-ui.card title="Buat Kampanye Voucher Promo" class="w-full sm:max-w-2xl max-h-[92dvh] overflow-y-auto shadow-2xl rounded-t-2xl sm:rounded-2xl">
                    <x-slot:action>
                        <x-ui.button wire:click="$set('showFormModal', false)" variant="ghost" size="sm" class="min-h-11 min-w-11" aria-label="Tutup">✕</x-ui.button>
                    </x-slot:action>

                    <div class="space-y-4 text-xs">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="sm:col-span-2">
                                <label class="block font-semibold text-up-text-secondary mb-1">Nama Kampanye *</label>
                                <input type="text" wire:model="nama" placeholder="Promo Gajian IG Desember" class="w-full rounded-xl border border-up-border bg-up-bg-elevated px-3 py-2 text-sm sm:text-xs text-up-text min-h-[42px]" />
                            </div>
                            <div>
                                <label class="block font-semibold text-up-text-secondary mb-1">Mode Kode *</label>
                                <select wire:model.live="modeKode" class="w-full rounded-xl border border-up-border bg-up-bg-elevated px-3 py-2 text-sm sm:text-xs text-up-text min-h-[42px]">
                                    <option value="single_public">Kode Kata Publik (Sosmed / Poster)</option>
                                    <option value="unique_batch">Batch Kode Unik (Personal / Member)</option>
                                </select>
                            </div>
                            @if($modeKode === 'single_public')
                                <div>
                                    <label class="block font-semibold text-up-text-secondary mb-1">Kode Kata Voucher *</label>
                                    <div class="flex gap-1.5">
                                        <input type="text" wire:model="kodeUtama" class="flex-1 rounded-xl border border-up-border bg-up-bg-elevated px-3 py-2 font-mono uppercase font-bold text-sm sm:text-xs text-up-text min-h-[42px]" />
                                        <button type="button" wire:click="generateKodePreview" class="px-3.5 py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-xs font-semibold text-up-text cursor-pointer min-h-[42px] active:scale-[0.97]">Acak</button>
                                    </div>
                                </div>
                            @else
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label class="block font-semibold text-up-text-secondary mb-1">Prefix</label>
                                        <input type="text" wire:model="kodePrefix" class="w-full rounded-xl border border-up-border bg-up-bg-elevated px-3 py-2 font-mono uppercase text-sm sm:text-xs text-up-text min-h-[42px]" />
                                    </div>
                                    <div>
                                        <label class="block font-semibold text-up-text-secondary mb-1">Jumlah Kode</label>
                                        <input type="number" wire:model="jumlahKode" min="1" max="5000" class="w-full rounded-xl border border-up-border bg-up-bg-elevated px-3 py-2 font-mono text-sm sm:text-xs text-up-text min-h-[42px]" />
                                    </div>
                                </div>
                            @endif
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 p-3.5 rounded-xl bg-up-bg-muted border border-up-border">
                            <div>
                                <label class="block font-semibold text-up-text-secondary mb-1">Tipe Potongan *</label>
                                <select wire:model.live="tipePotongan" class="w-full rounded-xl border border-up-border bg-up-bg-elevated px-3 py-2 text-sm sm:text-xs text-up-text min-h-[42px]">
                                    <option value="nominal">Nominal (Rp)</option>
                                    <option value="persen">Persentase (%)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block font-semibold text-up-text-secondary mb-1">Nilai Potongan *</label>
                                <input type="text" inputmode="numeric" x-format-number wire:model.live.debounce.300ms="nilaiPotongan" class="w-full rounded-xl border border-up-border bg-up-bg-elevated px-3 py-2 font-mono font-bold tabular-nums text-sm sm:text-xs text-up-text min-h-[42px]" />
                            </div>
                            <div>
                                <label class="block font-semibold text-up-text-secondary mb-1">Maks Potongan (Rp)</label>
                                <input type="text" inputmode="numeric" x-format-number wire:model="maxDiskonNominal" placeholder="{{ $tipePotongan === 'persen' ? 'Contoh: 50000' : 'Opsional' }}" class="w-full rounded-xl border border-up-border bg-up-bg-elevated px-3 py-2 font-mono tabular-nums text-sm sm:text-xs text-up-text min-h-[42px]" />
                            </div>
                            <p class="sm:col-span-3 text-[11px] text-up-primary">{{ $ruleOf100Hint }}</p>
                        </div>

                        @if($guardrailPreview['butuh_approval'])
                            <div class="p-3 rounded-xl bg-up-amber/15 border border-up-amber/30 text-up-amber text-xs">
                                <strong>Peringatan Margin Guard &amp; Plafon:</strong> {{ $guardrailPreview['alasan'] }}. Jika disimpan oleh non-Owner, voucher otomatis masuk antrean persetujuan Owner.
                            </div>
                        @endif

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block font-semibold text-up-text-secondary mb-1">Min. Belanja (Rp)</label>
                                <input type="text" inputmode="numeric" x-format-number wire:model="minBelanja" class="w-full rounded-xl border border-up-border bg-up-bg-elevated px-3 py-2 font-mono tabular-nums text-sm sm:text-xs text-up-text min-h-[42px]" />
                            </div>
                            @if($modeKode === 'single_public')
                                <div>
                                    <label class="block font-semibold text-up-text-secondary mb-1">Kuota Total (Kosong = ∞)</label>
                                    <input type="text" inputmode="numeric" x-format-number wire:model="kuotaTotal" class="w-full rounded-xl border border-up-border bg-up-bg-elevated px-3 py-2 font-mono tabular-nums text-sm sm:text-xs text-up-text min-h-[42px]" />
                                </div>
                            @endif
                            <div>
                                <label class="block font-semibold text-up-text-secondary mb-1">Batas / Pelanggan (HP)</label>
                                <input type="number" wire:model="batasPerPelanggan" min="1" class="w-full rounded-xl border border-up-border bg-up-bg-elevated px-3 py-2 font-mono tabular-nums text-sm sm:text-xs text-up-text min-h-[42px]" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold text-up-text-secondary mb-1">Target Audiens</label>
                                <select wire:model.live="targetAudiens" class="w-full rounded-xl border border-up-border bg-up-bg-elevated px-3 py-2 text-sm sm:text-xs text-up-text min-h-[42px]">
                                    <option value="semua">Semua (Member &amp; Non-Member Sosmed)</option>
                                    <option value="member_only">Khusus Member Terdaftar</option>
                                    <option value="non_member_only">Khusus Non-Member / Pelanggan Baru</option>
                                    <option value="tier_tertentu">Tier Membership Tertentu</option>
                                </select>
                            </div>
                            <div>
                                <label class="block font-semibold text-up-text-secondary mb-1">Sumber / Kanal Promosi</label>
                                <select wire:model="sumberKampanye" class="w-full rounded-xl border border-up-border bg-up-bg-elevated px-3 py-2 text-sm sm:text-xs text-up-text min-h-[42px]">
                                    <option value="instagram">Instagram</option>
                                    <option value="tiktok">TikTok</option>
                                    <option value="wa_broadcast">WA Broadcast</option>
                                    <option value="offline_poster">Poster Meja Kasir</option>
                                    <option value="influencer">Influencer / Referral</option>
                                </select>
                            </div>
                        </div>

                        @if($targetAudiens === 'tier_tertentu')
                            <div class="flex flex-wrap gap-2">
                                @foreach($tiers as $t)
                                    <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-up-border bg-up-bg-elevated text-up-text cursor-pointer min-h-[38px]">
                                        <input type="checkbox" value="{{ $t->id }}" wire:model="targetTierIds" class="accent-up-primary rounded" />
                                        <span>{{ $t->nama }}</span>
                                    </label>
                                @endforeach
                            </div>
                        @endif

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold text-up-text-secondary mb-1">Mulai Berlaku *</label>
                                <input type="datetime-local" wire:model="mulaiAt" class="w-full rounded-xl border border-up-border bg-up-bg-elevated px-3 py-2 text-sm sm:text-xs text-up-text min-h-[42px]" />
                            </div>
                            <div>
                                <label class="block font-semibold text-up-text-secondary mb-1">Berakhir Pada *</label>
                                <input type="datetime-local" wire:model="berakhirAt" class="w-full rounded-xl border border-up-border bg-up-bg-elevated px-3 py-2 text-sm sm:text-xs text-up-text min-h-[42px]" />
                            </div>
                        </div>

                        <div class="flex flex-wrap gap-4 pt-1 text-up-text">
                            <label class="inline-flex items-center gap-2 cursor-pointer min-h-[36px]">
                                <input type="checkbox" value="pos" wire:model="kanalBerlaku" class="accent-up-primary rounded" /> <span>POS Kasir</span>
                            </label>
                            <label class="inline-flex items-center gap-2 cursor-pointer min-h-[36px]">
                                <input type="checkbox" value="marketplace" wire:model="kanalBerlaku" class="accent-up-primary rounded" /> <span>Web Marketplace</span>
                            </label>
                            <label class="inline-flex items-center gap-2 cursor-pointer min-h-[36px]">
                                <input type="checkbox" value="servis" wire:model="kanalBerlaku" class="accent-up-primary rounded" /> <span>Tiket Servis</span>
                            </label>
                        </div>

                        <div class="flex flex-wrap gap-4 pt-2 border-t border-up-border-subtle text-up-text">
                            <label class="inline-flex items-center gap-2 cursor-pointer min-h-[36px]">
                                <input type="checkbox" wire:model="izinkanResellerAgen" class="accent-up-primary rounded" /> <span>Izinkan Reseller/Agen</span>
                            </label>
                            <label class="inline-flex items-center gap-2 cursor-pointer min-h-[36px]">
                                <input type="checkbox" wire:model="bisaDigabungTier" class="accent-up-primary rounded" /> <span>Gabung Diskon Tier</span>
                            </label>
                            <label class="inline-flex items-center gap-2 cursor-pointer min-h-[36px]">
                                <input type="checkbox" wire:model="bisaDigabungPoin" class="accent-up-primary rounded" /> <span>Gabung Tukar Poin</span>
                            </label>
                            <label class="inline-flex items-center gap-2 cursor-pointer min-h-[36px]">
                                <input type="checkbox" wire:model="khususPelangganBaru" class="accent-up-primary rounded" /> <span>Khusus First Order</span>
                            </label>
                        </div>

                        <div>
                            <label class="block font-semibold text-up-text-secondary mb-1">Catatan S&amp;K (tampil di poster &amp; landing page)</label>
                            <textarea wire:model="deskripsi" rows="2" placeholder="Berlaku untuk semua sparepart kecuali item promo." class="w-full rounded-xl border border-up-border bg-up-bg-elevated px-3 py-2 text-sm sm:text-xs text-up-text"></textarea>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-4 mt-4 border-t border-up-border-subtle">
                        <x-ui.button wire:click="$set('showFormModal', false)" variant="ghost" class="min-h-11">Batal</x-ui.button>
                        <x-ui.button wire:click="simpanVoucher" wire:loading.attr="disabled" variant="primary" class="min-h-11 active:scale-[0.97]">Simpan Voucher</x-ui.button>
                    </div>
                </x-ui.card>
            </div>
        @endteleport
    @endif

    {{-- MODAL QR & POSTER SOSMED --}}
    @if($showQrModal)
        @teleport('body')
            <div class="ui-v2 fixed inset-0 z-50 flex items-center justify-center bg-slate-950/65 p-3 sm:p-4" role="dialog" aria-modal="true" @keydown.escape.window="$wire.set('showQrModal', false)" x-data="{
                copied: false,
                copiedUrl: false,
                downloadPoster(format) {
                    const isStory = format === 'story';
                    const w = 1080, h = isStory ? 1920 : 1080;
                    const canvas = document.createElement('canvas');
                    canvas.width = w; canvas.height = h;
                    const ctx = canvas.getContext('2d');
                    const grad = ctx.createLinearGradient(0, 0, w, h);
                    grad.addColorStop(0, '#090D16'); grad.addColorStop(0.55, '#1E1B4B'); grad.addColorStop(1, '#312E81');
                    ctx.fillStyle = grad; ctx.fillRect(0, 0, w, h);

                    ctx.fillStyle = '#E2E8F0'; ctx.textAlign = 'center';
                    ctx.font = 'bold 36px sans-serif';
                    ctx.fillText(@js($qrNamaToko), w/2, isStory ? 180 : 100);

                    ctx.fillStyle = '#F59E0B';
                    ctx.font = 'bold 72px sans-serif';
                    ctx.fillText(@js($qrPotonganLabel), w/2, isStory ? 330 : 210);

                    ctx.fillStyle = '#FFFFFF';
                    ctx.font = 'bold 40px sans-serif';
                    ctx.fillText(@js($qrJudul), w/2, isStory ? 410 : 275);

                    const qrSize = isStory ? 540 : 400;
                    const qrY = isStory ? 520 : 330;
                    ctx.fillStyle = '#FFFFFF';
                    ctx.fillRect((w - qrSize - 60)/2, qrY - 30, qrSize + 60, qrSize + 60);

                    const svgEl = this.$refs.qrSvgBox.querySelector('svg');
                    const svgData = new XMLSerializer().serializeToString(svgEl);
                    const img = new Image();
                    img.onload = () => {
                        ctx.drawImage(img, (w - qrSize)/2, qrY, qrSize, qrSize);
                        ctx.fillStyle = '#10B981';
                        ctx.font = 'bold 58px monospace';
                        ctx.fillText(@js($qrKode), w/2, qrY + qrSize + 130);
                        ctx.fillStyle = '#CBD5E1';
                        ctx.font = '32px sans-serif';
                        ctx.fillText(@js($qrMasaBerlaku), w/2, qrY + qrSize + 195);
                        ctx.font = '28px sans-serif';
                        ctx.fillText(@js($qrDeskripsi), w/2, qrY + qrSize + 250);
                        const a = document.createElement('a');
                        a.download = 'poster-' + @js($qrKode) + '-' + format + '.png';
                        a.href = canvas.toDataURL('image/png');
                        a.click();
                    };
                    img.src = 'data:image/svg+xml;base64,' + btoa(unescape(encodeURIComponent(svgData)));
                }
            }">
                <x-ui.card title="QR Code &amp; Poster Sosmed" class="w-full max-w-md shadow-2xl">
                    <x-slot:action>
                        <x-ui.button wire:click="$set('showQrModal', false)" variant="ghost" size="sm" class="min-h-11 min-w-11" aria-label="Tutup">✕</x-ui.button>
                    </x-slot:action>

                    <div class="text-center space-y-4">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-up-amber">{{ $qrPotonganLabel }}</p>
                            <h4 class="text-base font-bold text-up-text mt-0.5">{{ $qrJudul }}</h4>
                        </div>
                        <div class="inline-block p-4 rounded-2xl bg-white shadow-inner border border-slate-200" x-ref="qrSvgBox">
                            {!! $qrSvg !!}
                        </div>
                        <div>
                            <p class="font-mono text-xl font-extrabold tracking-widest text-up-primary">{{ $qrKode }}</p>
                            <p class="text-[11px] text-up-text-muted mt-1">{{ $qrMasaBerlaku }} • {{ $qrDeskripsi }}</p>
                        </div>
                        <div class="grid grid-cols-2 gap-2 text-xs">
                            <button type="button" @click="navigator.clipboard.writeText(@js($qrKode)); copied=true; setTimeout(()=>copied=false,1500)" class="min-h-[44px] px-3 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-semibold cursor-pointer active:scale-[0.97] transition-transform duration-150">
                                <span x-show="!copied">Salin Kode Kata</span>
                                <span x-show="copied" x-cloak class="text-up-mint">Tersalin!</span>
                            </button>
                            <button type="button" @click="navigator.clipboard.writeText(@js($qrUrl)); copiedUrl=true; setTimeout(()=>copiedUrl=false,1500)" class="min-h-[44px] px-3 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-semibold cursor-pointer active:scale-[0.97] transition-transform duration-150">
                                <span x-show="!copiedUrl">Salin Link /v/</span>
                                <span x-show="copiedUrl" x-cloak class="text-up-mint">Link Tersalin!</span>
                            </button>
                            <button type="button" @click="downloadPoster('feed')" class="min-h-[44px] px-3 rounded-xl bg-up-primary hover:bg-up-primary-dark text-white font-semibold cursor-pointer active:scale-[0.97] transition-transform duration-150">
                                Download Feed PNG
                            </button>
                            <button type="button" @click="downloadPoster('story')" class="min-h-[44px] px-3 rounded-xl bg-up-amber hover:opacity-90 text-white font-semibold cursor-pointer active:scale-[0.97] transition-transform duration-150">
                                Download Story PNG
                            </button>
                        </div>
                    </div>
                </x-ui.card>
            </div>
        @endteleport
    @endif

    {{-- MODAL DETAIL & ROI --}}
    @if($showDetailModal && $detailCampaign)
        @teleport('body')
            <div class="ui-v2 fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-950/65 sm:p-4" role="dialog" aria-modal="true" @keydown.escape.window="$wire.set('showDetailModal', false)">
                <x-ui.card :title="'Detail & ROI: '.$detailCampaign->nama" class="w-full sm:max-w-2xl max-h-[90dvh] overflow-y-auto shadow-2xl rounded-t-2xl sm:rounded-2xl">
                    <x-slot:action>
                        <x-ui.button wire:click="$set('showDetailModal', false)" variant="ghost" size="sm" class="min-h-11 min-w-11" aria-label="Tutup">✕</x-ui.button>
                    </x-slot:action>

                    <div class="space-y-4 text-xs">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border-subtle">
                                <p class="text-[11px] text-up-text-muted">Omzet Terhasilkan</p>
                                <p class="text-sm font-extrabold font-mono tabular-nums text-up-text mt-0.5">Rp {{ number_format($detailStats['omzet'], 0, ',', '.') }}</p>
                            </div>
                            <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border-subtle">
                                <p class="text-[11px] text-up-text-muted">Total Diskon</p>
                                <p class="text-sm font-extrabold font-mono tabular-nums text-up-amber mt-0.5">Rp {{ number_format($detailStats['diskon'], 0, ',', '.') }}</p>
                            </div>
                            <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border-subtle">
                                <p class="text-[11px] text-up-text-muted">Rasio Biaya Diskon</p>
                                <p class="text-sm font-extrabold font-mono tabular-nums text-up-primary mt-0.5">{{ $detailStats['biaya_rasio'] }}%</p>
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-2">
                            <h5 class="font-bold text-up-text">Daftar Kode ({{ $detailCodes->count() }} ditampilkan)</h5>
                            <button type="button" wire:click="exportCsv({{ $detailCampaign->id }})" class="min-h-[38px] px-3 py-1.5 rounded-xl bg-up-mint hover:opacity-90 text-white font-semibold cursor-pointer active:scale-[0.97]">
                                Export CSV Kode + QR
                            </button>
                        </div>

                        <div class="max-h-40 overflow-y-auto rounded-xl border border-up-border">
                            <table class="w-full text-left text-[11px]">
                                <thead class="bg-up-bg-elevated text-up-text-muted">
                                    <tr><th class="p-2.5">Kode</th><th class="p-2.5">Status</th><th class="p-2.5">Dipakai</th></tr>
                                </thead>
                                <tbody class="divide-y divide-up-border-subtle text-up-text">
                                    @foreach($detailCodes as $dc)
                                        <tr>
                                            <td class="p-2.5 font-mono font-bold">{{ $dc->kode }}</td>
                                            <td class="p-2.5">{{ $dc->status }}</td>
                                            <td class="p-2.5 font-mono tabular-nums">{{ $dc->terpakai_count }} / {{ $dc->max_pakai ?? '∞' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <h5 class="font-bold text-up-text">Riwayat Klaim Terbaru</h5>
                        <div class="max-h-44 overflow-y-auto rounded-xl border border-up-border">
                            <table class="w-full text-left text-[11px]">
                                <thead class="bg-up-bg-elevated text-up-text-muted">
                                    <tr><th class="p-2.5">Waktu</th><th class="p-2.5">Pengklaim</th><th class="p-2.5">Kanal</th><th class="p-2.5">Diskon</th><th class="p-2.5">Status</th></tr>
                                </thead>
                                <tbody class="divide-y divide-up-border-subtle text-up-text">
                                    @forelse($detailRedemptions as $dr)
                                        <tr>
                                            <td class="p-2.5 font-mono">{{ $dr->created_at->format('d/m H:i') }}</td>
                                            <td class="p-2.5">{{ $dr->pelanggan?->nama ?? $dr->klaim_nama ?? '-' }}</td>
                                            <td class="p-2.5 uppercase">{{ $dr->kanal }}</td>
                                            <td class="p-2.5 font-mono tabular-nums">Rp {{ number_format((float) $dr->nilai_diskon, 0, ',', '.') }}</td>
                                            <td class="p-2.5">{{ $dr->status }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="p-4 text-center text-up-text-muted">Belum ada klaim.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </x-ui.card>
            </div>
        @endteleport
    @endif
</div>
