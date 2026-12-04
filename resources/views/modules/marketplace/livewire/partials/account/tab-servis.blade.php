<div class="space-y-3">
    @forelse($servis as $sv)
        <div class="bg-up-bg-surface rounded-3xl border border-up-border p-4 sm:p-5 shadow-sm">
            <div class="flex items-center justify-between gap-2 flex-wrap">
                <div>
                    <span class="font-mono text-up-primary font-bold text-sm tabular-nums">{{ $sv->no_tiket }}</span>
                    <span class="font-bold text-up-text ml-2 text-sm">{{ $sv->jenis_hp }}</span>
                </div>
                <x-ui.badge :status="$sv->status" />
            </div>
            <p class="text-xs text-up-text-secondary mt-2 leading-relaxed">{{ $sv->keluhan }}</p>
            @if($sv->estimasi_biaya !== null || $sv->status_pembayaran)
                <div class="flex flex-wrap items-center gap-2 mt-2.5 pt-2.5 border-t border-up-border text-xs">
                    @if($sv->estimasi_biaya !== null)
                        <span class="text-up-text-secondary">
                            Estimasi Biaya: <strong class="text-up-text tabular-nums">Rp {{ number_format($sv->estimasi_biaya, 0, ',', '.') }}</strong>
                        </span>
                    @endif
                    @if($sv->status_pembayaran)
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $sv->status_pembayaran === 'lunas' ? 'bg-up-mint/10 text-up-mint' : 'bg-up-amber/10 text-up-amber' }}">
                            {{ $sv->status_pembayaran === 'lunas' ? 'Lunas' : 'Belum Bayar' }}
                        </span>
                    @endif
                </div>
            @endif
            <div class="flex items-center justify-between gap-3 flex-wrap mt-3 pt-3 border-t border-up-border">
                <span class="inline-flex items-center gap-1.5 text-xs {{ $sv->garansi && $sv->garansi->active ? 'text-up-mint font-bold' : 'text-up-text-muted' }}">
                    @if($sv->garansi && $sv->garansi->active)
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        <span>Dalam Garansi s.d {{ $sv->garansi->tanggal_berakhir->format('d/m/Y') }}</span>
                    @else
                        <span>Garansi {{ $sv->garansi ? 'habis' : 'belum ada' }}</span>
                    @endif
                </span>
                @if($sv->token_approval)
                    <a href="{{ url('/tracking/' . $sv->token_approval) }}" target="_blank" class="inline-flex items-center gap-1 min-h-[44px] text-up-primary font-bold text-xs hover:underline">
                        <span>Lihat Tracking &amp; Persetujuan</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </a>
                @endif
            </div>
        </div>
    @empty
        <div class="py-12 bg-up-bg-surface rounded-3xl border border-up-border p-6 shadow-sm">
            <x-ui.empty-state
                size="sm"
                icon="document"
                title="Belum Ada Tiket Servis"
                description="Riwayat perbaikan dan klaim garansi gadget Anda akan tercatat di sini."
            />
        </div>
    @endforelse
</div>
