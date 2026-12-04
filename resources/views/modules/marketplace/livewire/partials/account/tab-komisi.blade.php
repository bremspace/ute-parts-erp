<div class="space-y-6">
    {{-- Banner Referral Agen / Mitra --}}
    @if($customer->kode_agen)
        <div class="bg-gradient-to-br from-up-accent/15 via-up-primary/10 to-transparent rounded-3xl border border-up-accent/30 p-5 sm:p-6 shadow-sm relative overflow-hidden">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <span class="text-xs uppercase tracking-wider font-bold text-up-accent">Program Afiliasi Mitra &amp; Downline</span>
                    <h3 class="text-lg font-black text-up-text mt-1">Kode Referral Agen Anda</h3>
                    <p class="text-xs text-up-text-secondary mt-1">
                        Bagikan kode referral ini kepada calon pembeli atau pelanggan toko Anda. Setiap transaksi yang mereka lakukan otomatis menghasilkan komisi untuk Anda.
                    </p>
                </div>
                <div class="flex items-center gap-2 self-start md:self-auto bg-up-bg-surface p-2 rounded-2xl border border-up-accent/40 shadow-sm">
                    <span class="font-mono text-base font-black text-up-accent px-3 select-all tracking-wider">{{ $customer->kode_agen }}</span>
                    <button
                        type="button"
                        x-data="{ copied: false }"
                        @click="navigator.clipboard.writeText('{{ $customer->kode_agen }}'); copied = true; setTimeout(() => copied = false, 2000)"
                        class="px-3.5 py-2 min-h-[44px] rounded-xl bg-up-accent text-white text-xs font-bold transition-colors hover:bg-up-accent/90 cursor-pointer flex items-center gap-1.5"
                    >
                        <span x-show="!copied">Salin Kode</span>
                        <span x-show="copied" class="inline-flex items-center gap-1 text-white">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            <span>Tersalin</span>
                        </span>
                    </button>
                </div>
            </div>

            {{-- Direct Referral Link --}}
            <div class="mt-4 pt-3 border-t border-up-accent/20 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                <span class="text-up-text-secondary">Link Pendaftaran Downline:</span>
                <div class="flex items-center gap-2">
                    <span class="font-mono text-[11px] text-up-text truncate max-w-xs select-all">{{ url('/daftar-pelanggan?ref='.$customer->kode_agen) }}</span>
                    <button
                        type="button"
                        x-data="{ copied: false }"
                        @click="navigator.clipboard.writeText('{{ url('/daftar-pelanggan?ref='.$customer->kode_agen) }}'); copied = true; setTimeout(() => copied = false, 2000)"
                        class="px-3 py-2 min-h-[44px] rounded-xl bg-up-bg-surface hover:bg-up-bg-muted border border-up-border text-[11px] font-bold text-up-text transition-colors cursor-pointer inline-flex items-center gap-1"
                    >
                        <span x-show="!copied">Salin Link</span>
                        <span x-show="copied" class="inline-flex items-center gap-1 text-up-mint">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            <span>Tersalin</span>
                        </span>
                    </button>
                </div>
            </div>
        </div>

        {{-- Downline List --}}
        <div class="bg-up-bg-surface rounded-3xl border border-up-border p-5 shadow-sm space-y-3">
            <div class="flex items-center justify-between">
                <h4 class="text-sm font-bold text-up-text flex items-center gap-2">
                    <svg class="w-4 h-4 text-up-primary shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span>Daftar Downline / Pelanggan Terhubung ({{ $downlines->count() }})</span>
                </h4>
            </div>
            <div class="divide-y divide-up-border">
                @forelse($downlines as $dl)
                    <div class="py-2.5 flex items-center justify-between text-xs gap-2">
                        <div class="min-w-0">
                            <p class="font-bold text-up-text truncate">{{ $dl->nama }}</p>
                            <p class="text-[11px] text-up-text-muted tabular-nums">{{ $dl->telepon }} • Terdaftar {{ $dl->created_at->format('d/m/Y') }}</p>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="text-[11px] text-up-text-muted block">Total Belanja</span>
                            <span class="font-bold tabular-nums text-up-text">Rp {{ number_format((float) $dl->total_belanja_12bulan, 0, ',', '.') }}</span>
                        </div>
                    </div>
                @empty
                    <div class="py-6 text-center text-xs text-up-text-muted">
                        Belum ada downline yang terdaftar menggunakan kode referral Anda.
                    </div>
                @endforelse
            </div>
        </div>
    @endif

    <div class="space-y-3">
        <h4 class="text-xs font-bold uppercase tracking-wider text-up-text-muted">Riwayat Komisi Transaksi</h4>
        @forelse($komisi as $k)
            <div class="bg-up-bg-surface rounded-3xl border border-up-border p-4 sm:p-5 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-mono text-up-accent font-bold text-sm tabular-nums">{{ $k->no_komisi }}</span>
                    <x-ui.badge :status="$k->status" />
                </div>
                <div class="flex justify-between items-center mt-2 gap-2">
                    <span class="text-xs text-up-text-secondary">{{ $k->keterangan }}</span>
                    <span class="font-black text-up-accent tabular-nums shrink-0">Rp {{ number_format($k->nominal_komisi, 0, ',', '.') }}</span>
                </div>
            </div>
        @empty
            <div class="text-center py-14 bg-up-bg-surface rounded-3xl border border-up-border p-6 shadow-sm">
                <p class="font-semibold text-up-text">Belum ada komisi</p>
                <p class="text-xs text-up-text-muted mt-1">Komisi otomatis terhitung dari transaksi atas nama Anda.</p>
            </div>
        @endforelse
    </div>
</div>
