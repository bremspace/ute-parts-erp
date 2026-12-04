<div class="space-y-3" x-data="duitkuPay()">
    @forelse($orders as $o)
        <div class="bg-up-bg-surface rounded-3xl border border-up-border p-4 sm:p-5 shadow-sm space-y-3">
            <div class="flex items-center justify-between flex-wrap gap-2">
                <div>
                    <span class="font-mono text-up-primary font-bold text-sm tabular-nums">{{ $o->no_transaksi }}</span>
                    <span class="text-xs text-up-text-muted ml-2 tabular-nums">{{ $o->created_at->format('d/m/Y H:i') }}</span>
                </div>
                <x-ui.badge :status="$o->status" />
            </div>

            {{-- Status Banners --}}
            @if($o->status === 'menunggu_pembayaran')
                <div class="p-3.5 rounded-2xl bg-up-amber/10 border border-up-amber/25 text-xs text-up-text flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                    <div>
                        <p class="font-bold text-up-amber flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-up-amber"></span>
                            <span>Menunggu Pembayaran</span>
                        </p>
                        <p class="text-[11px] text-up-text-secondary mt-0.5">Selesaikan pembayaran online agar barang segera disiapkan oleh tim gudang.</p>
                    </div>
                    <div class="flex items-center gap-2 w-full sm:w-auto">
                        <button
                            type="button"
                            data-order-no="{{ $o->no_transaksi }}"
                            x-on:click="bukaBayar({{ $o->id }}, '{{ $o->no_transaksi }}', {{ (float) $o->total_akhir }})"
                            class="flex-1 sm:flex-initial px-4 py-2 min-h-[44px] rounded-xl text-xs font-bold text-white bg-up-primary hover:bg-up-primary-dark shadow-sm transition-colors cursor-pointer"
                        >
                            Bayar Sekarang
                        </button>
                        <button
                            type="button"
                            wire:click="batalkanPesanan({{ $o->id }})"
                            wire:confirm="Batalkan pesanan ini?"
                            class="px-3 py-2 min-h-[44px] rounded-xl text-xs font-bold text-up-text-secondary hover:text-up-red hover:bg-up-red/5 transition-colors cursor-pointer"
                        >
                            Batal
                        </button>
                    </div>
                </div>
            @elseif($o->status === 'lunas')
                <div class="p-3 rounded-2xl bg-up-primary/10 border border-up-primary/25 text-xs text-up-text flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-up-primary shrink-0"></span>
                    <span>Pembayaran Terverifikasi — Menunggu giliran pengemasan di toko.</span>
                </div>
            @elseif($o->status === 'diproses')
                <div class="p-3 rounded-2xl bg-indigo-500/10 border border-indigo-500/25 text-xs text-up-text flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-indigo-500 shrink-0"></span>
                    <span>Sedang Dikemas — Tim staf kami sedang menyiapkan suku cadang Anda.</span>
                </div>
            @elseif($o->status === 'dikirim')
                <div class="p-3.5 rounded-2xl bg-sky-500/10 border border-sky-500/25 text-xs text-up-text space-y-1">
                    <div class="font-bold text-sky-600 dark:text-sky-400 flex items-center gap-1.5">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                        <span>Paket Sedang Dikirim via {{ $o->pengiriman?->kurir ?? 'Ekspedisi' }}</span>
                    </div>
                    <p class="text-[11px] text-up-text-secondary">
                        Nomor Resi: <strong class="font-mono text-up-primary">{{ $o->pengiriman?->tracking_id ?: 'Dalam penjemputan kurir' }}</strong>
                    </p>
                </div>
            @elseif($o->status === 'siap_diambil')
                <div class="p-3.5 rounded-2xl bg-up-mint/10 border border-up-mint/25 text-xs text-up-text space-y-1">
                    <div class="font-bold text-up-mint flex items-center gap-1.5">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9l1.5-5h15L21 9M4 9v10a2 2 0 002 2h12a2 2 0 002-2V9M9 21V13h6v8"/></svg>
                        <span>Siap Diambil di Konter Toko</span>
                    </div>
                    <p class="text-[11px] text-up-text-secondary">
                        Suku cadang sudah siap diambil di cabang <strong>{{ $o->cabang?->nama }}</strong>. Tunjukkan nomor pesanan ini ke kasir.
                    </p>
                </div>
            @elseif($o->status === 'selesai')
                <div class="p-3 rounded-2xl bg-up-mint/10 border border-up-mint/25 text-xs text-up-text flex items-center gap-2">
                    <svg class="w-4 h-4 text-up-mint shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    <span>Pesanan Selesai. Terima kasih telah berbelanja di toko kami!</span>
                </div>
            @elseif($o->status === 'batal')
                <div class="p-3 rounded-2xl bg-up-red/10 border border-up-red/25 text-xs text-up-red flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    <span>Pesanan Telah Dibatalkan.</span>
                </div>
            @endif

            <div class="flex flex-wrap gap-1.5">
                @foreach($o->items as $it)
                    <span class="text-[11px] px-2.5 py-1 rounded-xl bg-up-bg-muted border border-up-border text-up-text-secondary">{{ $it->produk?->nama }} ×{{ $it->jumlah }}</span>
                @endforeach
            </div>

            <div class="flex justify-between items-center pt-3 border-t border-up-border text-xs gap-2">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="text-up-text-secondary truncate">{{ $o->cabang?->nama }}</span>
                    <button
                        type="button"
                        wire:click="bukaDetailOrder({{ $o->id }})"
                        class="inline-flex items-center gap-1 min-h-[44px] text-xs font-bold text-up-primary hover:text-up-primary-dark transition-colors cursor-pointer shrink-0"
                    >
                        <span>Cek Detail</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                    </button>
                </div>
                <span class="font-black text-up-primary tabular-nums text-sm shrink-0">Rp {{ number_format($o->total_akhir, 0, ',', '.') }}</span>
            </div>
        </div>
    @empty
        <div class="py-12 bg-up-bg-surface rounded-3xl border border-up-border p-6 shadow-sm">
            <x-ui.empty-state
                icon="inbox"
                title="Belum Ada Pesanan"
                description="Anda belum memiliki riwayat pemesanan suku cadang."
            >
                <x-slot:action>
                    <x-ui.button href="{{ url('/') }}" variant="primary">
                        Mulai Belanja
                    </x-ui.button>
                </x-slot:action>
            </x-ui.empty-state>
        </div>
    @endforelse

    @include('modules.marketplace.livewire.partials.account.modal-duitku-pay')
    @include('modules.marketplace.livewire.partials.account.modal-order-detail')
</div>
