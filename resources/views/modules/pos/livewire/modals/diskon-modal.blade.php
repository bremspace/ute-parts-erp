{{-- MODAL PENGATURAN DISKON & SKEMA REWARD TRANSAKSI (.ui-v2 opaque) --}}
@if($showDiskonModal)
    <div
        class="ui-v2 fixed inset-0 z-[60] flex items-end sm:items-center justify-center sm:p-4 bg-slate-950/65 overscroll-contain"
        role="dialog"
        aria-modal="true"
        aria-labelledby="diskon-modal-title"
        @click.self="$wire.closeDiskonModal()"
        @keydown.escape.window="$wire.closeDiskonModal()"
    >
        <div class="w-full sm:max-w-lg bg-up-bg-surface border-t sm:border border-up-border rounded-t-2xl sm:rounded-2xl shadow-2xl overflow-hidden flex flex-col max-h-[92dvh] sm:max-h-[88dvh] pb-[env(safe-area-inset-bottom)] sm:pb-0">
            <div class="sm:hidden pt-2.5 pb-1 flex justify-center shrink-0" aria-hidden="true">
                <span class="w-10 h-1 rounded-full bg-up-border-strong"></span>
            </div>

            <div class="px-5 py-3.5 border-b border-up-border flex items-center justify-between gap-3 shrink-0">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-up-primary/12 text-up-primary border border-up-primary/25 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h3 id="diskon-modal-title" class="text-base font-bold text-up-text truncate">Skema Diskon &amp; Reward Transaksi</h3>
                        <p class="text-xs text-up-text-muted truncate">Atur skema reward poin member, komisi mitra, atau diskon manual</p>
                    </div>
                </div>
                <button
                    type="button"
                    wire:click="closeDiskonModal"
                    class="w-11 h-11 sm:w-9 sm:h-9 rounded-xl text-up-text-muted hover:text-up-text hover:bg-up-bg-muted flex items-center justify-center cursor-pointer shrink-0"
                    aria-label="Tutup modal diskon"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="p-5 overflow-y-auto overscroll-contain space-y-4 flex-1 text-xs">
                {{-- 0. KODE VOUCHER PROMO (SCAN QR / INPUT KATA) --}}
                <div class="p-4 rounded-xl bg-up-bg-muted border border-up-border space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-xs text-up-text">Kode Voucher Promo</span>
                        @if($voucherKodeAktif !== '')
                            <span class="px-2 py-0.5 rounded-md bg-up-mint/20 text-emerald-700 dark:text-emerald-400 font-mono text-[11px] font-bold">
                                {{ $voucherKodeAktif }} (-Rp {{ number_format($diskonVoucher, 0, ',', '.') }})
                            </span>
                        @endif
                    </div>
                    <div class="flex gap-2">
                        <input
                            type="text"
                            wire:model="voucherKodeInput"
                            wire:keydown.enter.prevent="terapkanVoucher"
                            placeholder="Ketik / scan kode voucher..."
                            class="ui-input-native flex-1 px-3 py-2 rounded-xl bg-up-bg-input border border-up-border font-mono uppercase text-xs text-up-text min-h-[42px]"
                        />
                        @if($voucherKodeAktif !== '')
                            <button type="button" wire:click="hapusVoucher" class="min-h-[42px] px-3 rounded-xl bg-up-red/15 text-up-red font-bold text-xs cursor-pointer">
                                Hapus
                            </button>
                        @else
                            <button type="button" wire:click="terapkanVoucher" class="min-h-[42px] px-4 rounded-xl bg-up-primary hover:bg-up-primary-dark text-white font-bold text-xs cursor-pointer">
                                Terapkan
                            </button>
                        @endif
                    </div>

                    @if($showVoucherIdentitasModal)
                        <div class="p-3 rounded-xl bg-amber-500/12 border border-amber-500/30 space-y-2">
                            <p class="text-[11px] font-bold text-amber-700 dark:text-amber-400">Identitas Pengunjung Sosmed / Non-Member Wajib Diisi</p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <input type="text" wire:model="voucherKlaimNama" placeholder="Nama lengkap" class="ui-input-native px-3 py-2 rounded-lg bg-up-bg-input border border-up-border text-xs min-h-[38px]" />
                                <input type="tel" wire:model="voucherKlaimTelepon" placeholder="No. HP/WA (0812...)" class="ui-input-native px-3 py-2 rounded-lg bg-up-bg-input border border-up-border text-xs min-h-[38px]" />
                            </div>
                            <button type="button" wire:click="konfirmasiIdentitasVoucher" class="w-full min-h-[38px] rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs cursor-pointer">
                                Simpan Identitas &amp; Klaim Voucher
                            </button>
                        </div>
                    @endif
                </div>

                {{-- 1. SKEMA REWARD OTOMATIS: MEMBER (POIN LOYALTY) --}}
                @if($customer)
                    @php
                        $ratePoin = app(\App\Modules\Crm\Services\PelangganService::class)->nilaiTukarPoinPelanggan($customer);
                        $saldoPoinKonsumen = (int) ($customer->poin_loyalty ?? 0);
                        $isMitra = $customer->is_reseller || in_array($customer->tipe_konsumen, ['reseller', 'agen'], true);
                    @endphp

                    <div class="p-4 rounded-xl bg-up-bg-muted border border-up-border space-y-3">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <div class="flex items-center gap-2 min-w-0">
                                <svg class="w-4 h-4 text-up-primary shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                                <span class="font-bold text-sm text-up-text truncate">{{ $customer->nama }}</span>
                                <span class="px-2 py-0.5 rounded-md bg-up-primary text-white text-[11px] font-semibold uppercase leading-snug">
                                    {{ $customer->tierMembership?->nama ?? ($customer->tipe_konsumen === 'reseller' ? 'Reseller' : ($customer->tipe_konsumen === 'agen' ? 'Agen' : 'Member')) }}
                                </span>
                            </div>
                            <span class="text-xs text-up-text-secondary">Saldo: <strong class="text-amber-600 dark:text-amber-400 tabular-nums">{{ number_format($saldoPoinKonsumen) }} pts</strong></span>
                        </div>

                        <div class="pt-2.5 border-t border-up-border-subtle space-y-2">
                            <label class="block text-[11px] font-semibold text-up-text-secondary uppercase tracking-wider">
                                Skema Poin Loyalitas Member:
                            </label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <button
                                    type="button"
                                    wire:click="batalTukarPoin"
                                    class="min-h-[48px] p-3 rounded-xl border text-left transition-colors cursor-pointer flex flex-col gap-0.5 {{ $poinDitukar === 0 ? 'bg-up-primary/12 border-up-primary text-up-primary' : 'bg-up-bg-surface border-up-border text-up-text-secondary hover:border-up-border-strong' }}"
                                >
                                    <span class="text-xs font-bold flex items-center gap-1.5 text-up-text">
                                        <svg class="w-4 h-4 text-up-primary shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v13m0-13V6a2 2 0 112 2h-2zm0 0V5.5A2.5 2.5 0 109.5 8H12zm-7 4h14M5 12a2 2 0 110-4h14a2 2 0 110 4M5 12v7a2 2 0 002 2h10a2 2 0 002-2v-7"/></svg>
                                        <span>Simpan Poin</span>
                                    </span>
                                    <span class="text-[11px] text-up-text-muted">Akumulasi saldo (tidak dipotong)</span>
                                </button>
                                <button
                                    type="button"
                                    wire:click="tukarSemuaPoin"
                                    class="min-h-[48px] p-3 rounded-xl border text-left transition-colors cursor-pointer flex flex-col gap-0.5 {{ $poinDitukar > 0 ? 'bg-up-mint/15 border-up-mint text-emerald-700 dark:text-emerald-400' : 'bg-up-bg-surface border-up-border text-up-text-secondary hover:border-up-border-strong' }}"
                                >
                                    <span class="text-xs font-bold flex items-center gap-1.5 text-up-text">
                                        <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                                        <span>Diskon dari Poin</span>
                                    </span>
                                    <span class="text-[11px] text-up-text-muted">Tukar jadi potongan belanja</span>
                                </button>
                            </div>

                            @if($poinDitukar > 0)
                                <div class="mt-2 p-3 rounded-xl bg-up-mint/12 border border-up-mint/25 space-y-2">
                                    <div class="flex items-center justify-between text-xs gap-2">
                                        <span class="text-up-text font-medium">Poin Ditukar:</span>
                                        <div class="flex items-center gap-2">
                                            <input
                                                type="number"
                                                wire:model.live.debounce.250ms="poinDitukar"
                                                min="0"
                                                max="{{ $saldoPoinKonsumen }}"
                                                class="ui-input-native w-24 px-2.5 py-1.5 rounded-lg bg-up-bg-input border border-up-border text-base sm:text-xs font-bold tabular-nums text-right text-up-text min-h-[40px] sm:min-h-[34px]"
                                                aria-label="Jumlah poin ditukar"
                                            />
                                            <span class="text-up-text-muted text-xs">pts</span>
                                        </div>
                                    </div>
                                    <div class="flex justify-between text-xs font-bold text-emerald-700 dark:text-emerald-400 pt-1.5 border-t border-up-mint/20">
                                        <span>Nilai Diskon Poin:</span>
                                        <span class="tabular-nums">-Rp {{ number_format($diskonPoin, 0, ',', '.') }}</span>
                                    </div>
                                    <div class="flex justify-between items-center text-[11px] text-up-text-muted pt-0.5">
                                        <span>Rate: 1 poin = Rp {{ number_format($ratePoin) }}</span>
                                        <button type="button" wire:click="batalTukarPoin" class="text-up-red hover:underline font-semibold cursor-pointer">Batal Tukar</button>
                                    </div>
                                </div>
                            @endif
                        </div>

                        @if($isMitra)
                            <div class="pt-2.5 border-t border-up-border-subtle space-y-2">
                                <label class="block text-[11px] font-semibold text-up-text-secondary uppercase tracking-wider">
                                    Skema Reward Mitra ({{ strtoupper($customer->tipe_konsumen) }}):
                                </label>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <button
                                        type="button"
                                        wire:click="setModeRewardMitra('diskon_langsung')"
                                        class="min-h-[52px] p-3 rounded-xl border text-left transition-colors cursor-pointer flex flex-col gap-0.5 {{ $modeRewardMitra === 'diskon_langsung' ? 'bg-up-mint/15 border-up-mint text-emerald-700 dark:text-emerald-400' : 'bg-up-bg-surface border-up-border text-up-text-secondary hover:border-up-border-strong' }}"
                                    >
                                        <span class="text-xs font-bold flex items-center justify-between gap-2 text-up-text">
                                            <span>Diskon Langsung</span>
                                            @if(($diskonTierTotal ?? 0) > 0)
                                                <span class="text-[11px] font-bold bg-up-mint/20 text-emerald-700 dark:text-emerald-400 px-1.5 py-0.5 rounded tabular-nums leading-snug">-Rp {{ number_format($diskonTierTotal / 1000) }}rb</span>
                                            @endif
                                        </span>
                                        <span class="text-[11px] text-up-text-muted">Harga dipotong langsung di kasir</span>
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="setModeRewardMitra('komisi_akumulasi')"
                                        class="min-h-[52px] p-3 rounded-xl border text-left transition-colors cursor-pointer flex flex-col gap-0.5 {{ $modeRewardMitra === 'komisi_akumulasi' ? 'bg-amber-500/15 border-amber-500 text-amber-700 dark:text-amber-400' : 'bg-up-bg-surface border-up-border text-up-text-secondary hover:border-up-border-strong' }}"
                                    >
                                        <span class="text-xs font-bold flex items-center justify-between gap-2 text-up-text">
                                            <span>Simpan Komisi</span>
                                            @if(($potensiKomisiTotal ?? 0) > 0)
                                                <span class="text-[11px] font-bold bg-amber-500/25 text-amber-700 dark:text-amber-300 px-1.5 py-0.5 rounded tabular-nums leading-snug">+Rp {{ number_format($potensiKomisiTotal / 1000) }}rb</span>
                                            @endif
                                        </span>
                                        <span class="text-[11px] text-up-text-muted">Harga retail, selisih jadi saldo komisi</span>
                                    </button>
                                </div>
                            </div>
                        @endif
                    </div>
                @endif

                {{-- 2. DISKON MANUAL KASIR (OTORISASI OWNER/SUPERADMIN) --}}
                <div class="p-4 rounded-xl bg-up-bg-muted border border-up-border space-y-3" x-data="{ openManual: {{ ($diskonPersen > 0 || $diskonNominal > 0) ? 'true' : 'false' }} }">
                    <button type="button" class="w-full flex items-center justify-between gap-2 text-left cursor-pointer" @click="openManual = !openManual">
                        <div class="flex items-center gap-2 min-w-0">
                            <svg class="w-4 h-4 text-up-amber shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                            <div class="min-w-0">
                                <span class="font-bold text-xs text-up-text block">Diskon Manual Kasir (Khusus / Override)</span>
                                <p class="text-[11px] text-up-text-muted">Opsional — memerlukan otorisasi Owner atau Super Admin</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            @if($diskonPersen > 0 || $diskonNominal > 0)
                                <span class="px-2 py-0.5 rounded-md bg-amber-500/20 text-amber-700 dark:text-amber-400 text-[11px] font-semibold leading-snug">
                                    Aktif: {{ $diskonPersen > 0 ? $diskonPersen.'%' : 'Rp '.number_format($diskonNominal) }}
                                </span>
                            @endif
                            <svg class="w-4 h-4 text-up-text-muted transition-transform duration-150" :class="openManual ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </div>
                    </button>

                    <div x-show="openManual" x-cloak class="pt-3 border-t border-up-border-subtle space-y-3">
                        <div>
                            <div class="grid grid-cols-2 gap-1.5 p-1 bg-up-bg-surface rounded-xl border border-up-border mb-2.5">
                                <button
                                    type="button"
                                    wire:click="$set('tipeDiskonPilihan', 'persen')"
                                    class="min-h-[40px] px-3 rounded-lg text-xs font-semibold transition-colors cursor-pointer {{ $tipeDiskonPilihan === 'persen' ? 'bg-up-primary text-white' : 'text-up-text-secondary hover:text-up-text' }}"
                                >
                                    Persen (%)
                                </button>
                                <button
                                    type="button"
                                    wire:click="$set('tipeDiskonPilihan', 'nominal')"
                                    class="min-h-[40px] px-3 rounded-lg text-xs font-semibold transition-colors cursor-pointer {{ $tipeDiskonPilihan === 'nominal' ? 'bg-up-primary text-white' : 'text-up-text-secondary hover:text-up-text' }}"
                                >
                                    Nominal (Rp)
                                </button>
                            </div>

                            @if($tipeDiskonPilihan === 'persen')
                                <div class="space-y-2">
                                    <div class="relative">
                                        <input
                                            type="number"
                                            wire:model.live.debounce.200ms="tempDiskonPersen"
                                            min="0"
                                            max="100"
                                            step="0.5"
                                            class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-lg font-extrabold tabular-nums text-up-text min-h-[46px] pr-9 focus:outline-none focus:border-up-amber focus:ring-2 focus:ring-up-amber/25"
                                            placeholder="0"
                                        />
                                        <span class="absolute right-3.5 top-1/2 -translate-y-1/2 font-bold text-up-text-muted text-sm">%</span>
                                    </div>
                                    <div class="grid grid-cols-5 gap-1.5">
                                        @foreach([3, 5, 10, 15, 20] as $presetP)
                                            <button
                                                type="button"
                                                wire:click="setPresetDiskonPersen({{ $presetP }})"
                                                class="min-h-[40px] px-1 rounded-lg bg-up-bg-surface hover:bg-up-border/50 text-xs font-bold tabular-nums text-up-text border border-up-border transition-transform active:scale-95 cursor-pointer text-center"
                                            >
                                                {{ $presetP }}%
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            @else
                                <div class="space-y-2">
                                    <input
                                        type="text"
                                        inputmode="numeric"
                                        x-format-number
                                        wire:model.live.debounce.200ms="tempDiskonNominal"
                                        class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-lg font-extrabold tabular-nums text-up-text min-h-[46px] focus:outline-none focus:border-up-amber focus:ring-2 focus:ring-up-amber/25"
                                        placeholder="0"
                                    />
                                    <div class="grid grid-cols-4 gap-1.5">
                                        @foreach([5000, 10000, 20000, 50000] as $presetN)
                                            <button
                                                type="button"
                                                wire:click="setPresetDiskonNominal({{ $presetN }})"
                                                class="min-h-[40px] px-1 rounded-lg bg-up-bg-surface hover:bg-up-border/50 text-xs font-bold tabular-nums text-up-text border border-up-border transition-transform active:scale-95 cursor-pointer text-center"
                                            >
                                                {{ number_format($presetN / 1000) }}rb
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-up-text-secondary mb-1">Alasan Diskon Manual (Opsional):</label>
                            <input
                                type="text"
                                wire:model="diskonManualAlasan"
                                placeholder="Contoh: Promo khusus toko, Clearance sale, dll"
                                class="ui-input-native w-full px-3 py-2 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs text-up-text min-h-[44px] sm:min-h-[38px]"
                            />
                        </div>

                        @php
                            $isOwnerSuperAdmin = $this->isUserOwnerOrSuperAdmin;
                        @endphp

                        @if($isOwnerSuperAdmin)
                            <div class="p-3 rounded-xl bg-up-mint/12 border border-up-mint/30 flex items-center gap-2 text-xs text-emerald-700 dark:text-emerald-400">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                <span>Terotentikasi: Anda login sebagai <strong>{{ auth()->user()->name }}</strong> (Owner/Super Admin). Diskon dapat langsung disetujui.</span>
                            </div>
                        @else
                            <div class="p-3 rounded-xl bg-amber-500/12 border border-amber-500/30 space-y-2">
                                <div class="flex items-center gap-1.5 text-xs font-bold text-amber-700 dark:text-amber-400">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                    <span>Otorisasi Owner / Super Admin Diperlukan</span>
                                </div>
                                <p class="text-[11px] text-up-text-secondary">
                                    Kasir tidak diizinkan memberi diskon manual tanpa persetujuan Owner atau Super Admin.
                                </p>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1">
                                    <div>
                                        <label class="block text-[11px] font-semibold text-up-text-secondary mb-1">Username / Email Owner</label>
                                        <input
                                            type="text"
                                            wire:model="diskonSupervisorAuth"
                                            autocomplete="username"
                                            placeholder="superadmin@uteparts.id"
                                            class="ui-input-native w-full px-3 py-2 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs text-up-text min-h-[42px] sm:min-h-[36px]"
                                        />
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold text-up-text-secondary mb-1">Password Owner</label>
                                        <input
                                            type="password"
                                            wire:model="diskonSupervisorPassword"
                                            autocomplete="current-password"
                                            placeholder="Password"
                                            class="ui-input-native w-full px-3 py-2 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs text-up-text min-h-[42px] sm:min-h-[36px]"
                                        />
                                    </div>
                                </div>
                            </div>
                        @endif

                        <div class="flex items-center justify-between pt-1">
                            @if($diskonPersen > 0 || $diskonNominal > 0)
                                <button
                                    type="button"
                                    wire:click="resetDiskonLangsung"
                                    class="text-xs text-up-red hover:underline font-semibold cursor-pointer min-h-[36px]"
                                >
                                    Hapus Diskon Manual
                                </button>
                            @else
                                <span></span>
                            @endif
                            <button
                                type="button"
                                wire:click="terapkanDiskonLangsung"
                                class="min-h-[42px] px-4 py-2 rounded-xl bg-up-primary hover:bg-up-primary-dark text-white font-bold text-xs cursor-pointer transition-transform active:scale-[0.98]"
                            >
                                Setujui &amp; Terapkan
                            </button>
                        </div>
                    </div>
                </div>

                {{-- 3. LIVE SIMULASI ESTIMASI TOTAL --}}
                @php
                    $potonganSimulasiManual = 0.0;
                    if ($tipeDiskonPilihan === 'persen') {
                        $p = max(0.0, min(100.0, (float) $tempDiskonPersen));
                        $potonganSimulasiManual = round(($subtotal * $p) / 100, 2);
                    } else {
                        $n = max(0.0, (float) preg_replace('/[^0-9]/', '', (string) $tempDiskonNominal));
                        $potonganSimulasiManual = min($subtotal, $n);
                    }
                    $estimasiTotalAkhir = max(0.0, $subtotal - $potonganSimulasiManual - $diskonPartai - $diskonVoucher - $diskonPoin);
                @endphp

                <div class="p-3.5 rounded-xl bg-up-primary/8 border border-up-primary/25 space-y-1.5 text-xs">
                    <div class="flex justify-between text-up-text-secondary">
                        <span>Subtotal Keranjang:</span>
                        <span class="font-bold tabular-nums text-up-text">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                    </div>
                    @if($diskonPartai > 0)
                        <div class="flex justify-between text-emerald-700 dark:text-emerald-400 font-semibold">
                            <span>- Diskon Partai ({{ $alasanPartai ?: 'Otomatis' }}):</span>
                            <span class="tabular-nums">-Rp {{ number_format($diskonPartai, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    @if($diskonVoucher > 0)
                        <div class="flex justify-between text-indigo-600 dark:text-indigo-400 font-semibold">
                            <span>- Voucher ({{ $voucherKodeAktif }}):</span>
                            <span class="tabular-nums">-Rp {{ number_format($diskonVoucher, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    @if($diskonPoin > 0)
                        <div class="flex justify-between text-emerald-700 dark:text-emerald-400 font-semibold">
                            <span>- Tukar Poin Member ({{ number_format($poinDitukar) }} pts):</span>
                            <span class="tabular-nums">-Rp {{ number_format($diskonPoin, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    @if($potonganSimulasiManual > 0)
                        <div class="flex justify-between text-amber-600 dark:text-amber-400 font-semibold">
                            <span>- Diskon Manual Kasir:</span>
                            <span class="tabular-nums">-Rp {{ number_format($potonganSimulasiManual, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between text-up-text font-extrabold pt-2 border-t border-up-primary/20 text-sm">
                        <span>Estimasi Total Akhir:</span>
                        <span class="text-emerald-600 dark:text-emerald-400 tabular-nums">Rp {{ number_format($estimasiTotalAkhir, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>

            <div class="px-5 py-3.5 border-t border-up-border bg-up-bg-surface flex justify-end shrink-0">
                <button
                    type="button"
                    wire:click="closeDiskonModal"
                    class="w-full sm:w-auto min-h-[44px] px-6 py-2.5 rounded-xl bg-up-bg-muted hover:bg-up-border text-up-text font-semibold text-xs cursor-pointer transition-colors"
                >
                    Tutup
                </button>
            </div>
        </div>
    </div>
@endif
