<div class="space-y-6">
    <div class="bg-up-bg-surface rounded-3xl border border-up-border p-6 sm:p-8 shadow-sm">
        <div class="border-b border-up-border pb-4 mb-6 flex items-start justify-between gap-4 flex-wrap">
            <div>
                <h2 class="text-base sm:text-lg font-black text-up-text">Perangkat &amp; Sesi Aktif</h2>
                <p class="text-xs text-up-text-secondary mt-0.5">Kelola perangkat yang sedang login di akun Anda. Sesi yang diakhiri tidak bisa dipakai lagi.</p>
            </div>
            @if($perangkat->count() > 1)
                <button
                    type="button"
                    wire:click="akhiriSemuaSesiLain"
                    wire:confirm="Yakin mengakhiri semua sesi perangkat lain?"
                    class="px-4 py-2.5 rounded-xl bg-up-red/10 hover:bg-up-red/20 text-up-red border border-up-red/30 font-bold text-xs cursor-pointer min-h-[44px] active:scale-[0.98]"
                >
                    Akhiri Semua Sesi Lain
                </button>
            @endif
        </div>

        @if($perangkat->isEmpty())
            <p class="text-sm text-up-text-secondary py-6 text-center">Tidak ada perangkat aktif.</p>
        @else
            <ul class="divide-y divide-up-border space-y-0">
                @foreach($perangkat as $device)
                    @php
                        $isCurrent = $device->device_token === session('customer_device_token');
                    @endphp
                    <li class="py-4 flex items-center justify-between gap-4 flex-wrap">
                        <div class="min-w-[180px]">
                            <p class="text-sm font-bold text-up-text flex items-center gap-2 flex-wrap">
                                <span>{{ $device->device_name }}</span>
                                @if($isCurrent)
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-up-mint/10 text-up-mint border border-up-mint/30">Perangkat Ini</span>
                                @endif
                            </p>
                            <p class="text-[11px] text-up-text-muted font-mono mt-0.5">
                                {{ $device->ip_address ?: '-' }} • Terakhir aktif {{ $device->last_activity?->diffForHumans() ?? '-' }}
                            </p>
                        </div>
                        @unless($isCurrent)
                            <button
                                type="button"
                                wire:click="akhiriSesi('{{ $device->device_token }}')"
                                wire:confirm="Yakin mengakhiri sesi perangkat ini?"
                                class="px-3.5 py-2 rounded-xl bg-up-red/10 hover:bg-up-red/20 text-up-red border border-up-red/30 font-bold text-xs cursor-pointer min-h-[44px] active:scale-[0.98]"
                            >
                                Akhiri Sesi
                            </button>
                        @endunless
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
