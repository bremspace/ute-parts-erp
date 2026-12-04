<div class="space-y-6">
    {{-- Status & Benefits Grid --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        {{-- Current Tier Card --}}
        <div class="bg-up-bg-surface rounded-2xl border border-up-border p-6 relative overflow-hidden">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <span class="text-xs text-up-text-muted uppercase tracking-wider font-semibold">Tingkat Membership</span>
                    <h3 class="text-xl font-black text-up-text mt-0.5">{{ $membershipInfo['tierName'] }}</h3>
                </div>
                <x-ui.tier-badge :tier="$membershipInfo['tierName']" />
            </div>

            <div class="space-y-2.5 pt-3 border-t border-up-border text-xs">
                <div class="flex justify-between items-center">
                    <span class="inline-flex items-center gap-1.5 text-up-text-secondary">
                        <svg class="w-3.5 h-3.5 text-up-primary shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                        <span>Potongan Harga Katalog:</span>
                    </span>
                    <span class="font-bold text-up-text tabular-nums">{{ $membershipInfo['diskonPersen'] > 0 ? $membershipInfo['diskonPersen'] . '%' : 'Harga Normal' }}</span>
                </div>
                <div class="flex justify-between items-center">
                    <span class="inline-flex items-center gap-1.5 text-up-text-secondary">
                        <svg class="w-3.5 h-3.5 text-up-accent shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                        <span>Pengali Poin Loyalty:</span>
                    </span>
                    <span class="font-bold text-up-primary tabular-nums">{{ $membershipInfo['poinMultiplier'] }}x Poin</span>
                </div>
                <div class="flex justify-between items-center">
                    <span class="inline-flex items-center gap-1.5 text-up-text-secondary">
                        <svg class="w-3.5 h-3.5 text-up-mint shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Akumulasi Belanja 12 Bulan:</span>
                    </span>
                    <span class="font-bold text-up-text tabular-nums">Rp {{ number_format($membershipInfo['totalBelanja'], 0, ',', '.') }}</span>
                </div>
            </div>

            {{-- Progress to Next Tier --}}
            <div class="mt-5 pt-4 border-t border-up-border">
                @if($membershipInfo['nextTier'])
                    <div class="flex justify-between items-center text-xs mb-1.5">
                        <span class="text-up-text-secondary">Target ke <strong class="text-up-text">{{ $membershipInfo['nextTier']->nama }}</strong></span>
                        <span class="font-bold text-up-primary tabular-nums">{{ $membershipInfo['progress'] }}%</span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-up-bg-muted overflow-hidden">
                        <div class="h-full bg-gradient-to-r from-up-primary to-up-mint rounded-full transition-[width] duration-250 ease-out" style="width: {{ $membershipInfo['progress'] }}%"></div>
                    </div>
                    <p class="text-[11px] text-up-text-muted mt-2">
                        Belanja <strong class="text-up-text tabular-nums">Rp {{ number_format($membershipInfo['kekurangan'], 0, ',', '.') }}</strong> lagi untuk naik tingkat.
                    </p>
                @else
                    <div class="p-3 rounded-xl bg-up-mint/10 border border-up-mint/25 text-center">
                        <p class="inline-flex items-center gap-1.5 text-xs font-bold text-up-mint">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/></svg>
                            <span>Tingkat Membership Tertinggi</span>
                        </p>
                        <p class="text-[11px] text-up-text-secondary mt-0.5">Anda menikmati diskon dan multiplier poin maksimal.</p>
                    </div>
                @endif
            </div>
        </div>

        {{-- Loyalty Points Card --}}
        <div class="bg-up-bg-surface rounded-2xl border border-up-border p-6 flex flex-col justify-between">
            <div>
                <span class="text-xs text-up-text-muted uppercase tracking-wider font-semibold">Saldo Poin Loyalty</span>
                <div class="flex items-baseline gap-2 mt-1">
                    <span class="text-3xl font-black text-up-primary tabular-nums">{{ number_format($membershipInfo['poinLoyalty'], 0, ',', '.') }}</span>
                    <span class="text-sm font-bold text-up-text-secondary">Poin</span>
                </div>
                <p class="text-xs text-up-text-secondary mt-3 leading-relaxed">
                    Poin diperoleh otomatis dari setiap transaksi belanja suku cadang atau servis yang telah lunas.
                </p>
            </div>

            <div class="mt-4 p-3.5 rounded-xl bg-up-bg-muted border border-up-border text-xs space-y-1.5">
                <p class="inline-flex items-center gap-1.5 font-bold text-up-text">
                    <svg class="w-4 h-4 text-up-amber shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/></svg>
                    <span>Cara Perolehan Poin:</span>
                </p>
                <p class="text-up-text-secondary">
                    Setiap kelipatan <strong class="text-up-text">Rp 1.000</strong> belanja = <strong>1 poin dasar</strong> × multiplier tier (<strong class="text-up-primary tabular-nums">{{ $membershipInfo['poinMultiplier'] }}x</strong>).
                </p>
                <p class="text-[11px] text-up-text-muted">
                    Contoh: Belanja Rp 100.000 memperoleh <span class="font-bold text-up-primary tabular-nums">{{ (int)(100 * $membershipInfo['poinMultiplier']) }} poin</span>.
                </p>
            </div>
        </div>
    </div>

    {{-- Tier Comparison --}}
    <div class="bg-up-bg-surface rounded-2xl border border-up-border p-6">
        <h3 class="text-base font-bold text-up-text mb-1">Tingkatan Level Membership</h3>
        <p class="text-xs text-up-text-secondary mb-4">Level dievaluasi otomatis berdasarkan akumulasi total belanja Anda selama 12 bulan terakhir.</p>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            {{-- Retail Base Level --}}
            <div class="p-4 rounded-xl border {{ !$membershipInfo['currentTier'] && !$customer->is_reseller ? 'border-up-primary bg-up-primary/5 ring-2 ring-up-primary/20' : 'border-up-border bg-up-bg-muted' }}">
                <div class="flex items-center justify-between mb-2">
                    <span class="font-black text-up-text text-sm">Retail</span>
                    @if(!$membershipInfo['currentTier'] && !$customer->is_reseller)
                        <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-up-primary text-white">Aktif</span>
                    @endif
                </div>
                <p class="text-[11px] text-up-text-muted">Syarat: <span class="font-semibold text-up-text">Belanja awal</span></p>
                <div class="mt-3 pt-2 border-t border-up-border text-xs space-y-1">
                    <p class="text-up-text-secondary">Diskon: <strong class="text-up-text tabular-nums">0%</strong></p>
                    <p class="text-up-text-secondary">Multiplier: <strong class="text-up-text tabular-nums">1.0x</strong></p>
                </div>
            </div>

            {{-- Dynamic DB Tiers --}}
            @foreach($membershipInfo['allTiers'] as $tier)
                @php
                    $isCurrent = $membershipInfo['currentTier']?->id === $tier->id;
                @endphp
                <div class="p-4 rounded-xl border {{ $isCurrent ? 'border-up-primary bg-up-primary/5 ring-2 ring-up-primary/20' : 'border-up-border bg-up-bg-muted' }}">
                    <div class="flex items-center justify-between mb-2">
                        <span class="font-black text-up-text text-sm">{{ $tier->nama }}</span>
                        @if($isCurrent)
                            <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-up-primary text-white">Aktif</span>
                        @endif
                    </div>
                    <p class="text-[11px] text-up-text-muted">
                        Min. Belanja: <strong class="text-up-text tabular-nums">Rp {{ number_format($tier->min_belanja_12bulan, 0, ',', '.') }}</strong>
                    </p>
                    <div class="mt-3 pt-2 border-t border-up-border text-xs space-y-1">
                        <p class="text-up-text-secondary">Diskon: <strong class="text-up-text tabular-nums">{{ $tier->diskon_persen }}%</strong></p>
                        <p class="text-up-text-secondary">Multiplier: <strong class="text-up-primary tabular-nums">{{ $tier->poin_multiplier }}x</strong></p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Voucher Saya --}}
    <div class="bg-up-bg-surface rounded-2xl border border-up-border p-6 space-y-4">
        <div>
            <span class="text-xs text-up-text-muted uppercase tracking-wider font-semibold">Promo &amp; Reward</span>
            <h3 class="text-base font-bold text-up-text mt-0.5">Voucher Saya</h3>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            @forelse($vouchers ?? [] as $v)
                <div class="p-3.5 rounded-xl bg-up-bg-muted border border-up-border flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-up-text truncate">{{ $v['nama'] }}</p>
                        <p class="text-[11px] font-mono font-bold text-up-primary">{{ $v['kode'] }} • {{ $v['potongan'] }}</p>
                        <p class="text-[10px] text-up-text-muted">Berlaku s/d {{ $v['berakhir'] }}</p>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <button type="button" wire:click="bukaQrVoucher('{{ $v['kode'] }}')" class="px-2.5 py-1.5 rounded-lg bg-up-primary/15 text-up-primary text-[11px] font-bold cursor-pointer min-h-[34px]">
                            QR Kasir
                        </button>
                        <a href="/cart?voucher={{ $v['kode'] }}" class="px-2.5 py-1.5 rounded-lg bg-up-mint/15 text-emerald-700 dark:text-emerald-400 text-[11px] font-bold min-h-[34px] inline-flex items-center">
                            Pakai
                        </a>
                    </div>
                </div>
            @empty
                <p class="md:col-span-2 text-xs text-up-text-muted py-4 text-center">Belum ada voucher aktif tersedia saat ini.</p>
            @endforelse
        </div>
    </div>

    @if($showVoucherQrModal)
        @teleport('body')
            <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/65 p-4" role="dialog" aria-modal="true">
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-up-border p-6 w-full max-w-xs text-center space-y-4 shadow-2xl">
                    <div class="flex items-center justify-between">
                        <h4 class="text-sm font-bold text-up-text">Tunjukkan ke Kasir</h4>
                        <button type="button" wire:click="$set('showVoucherQrModal', false)" class="text-up-text-muted hover:text-up-text cursor-pointer">✕</button>
                    </div>
                    <div class="inline-block p-3 rounded-xl bg-white border border-slate-200">{!! $selectedVoucherQrSvg !!}</div>
                    <p class="font-mono text-lg font-extrabold tracking-widest text-up-primary">{{ $selectedVoucherKode }}</p>
                </div>
            </div>
        @endteleport
    @endif
</div>
