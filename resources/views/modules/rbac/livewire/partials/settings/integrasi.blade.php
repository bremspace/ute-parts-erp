{{-- Partial Tab: Integrasi (WhatsApp, Duitku, Biteship, Hybrid Sync) --}}
<div class="space-y-6">
    @php $isub = $integrasiSub; @endphp
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Form (Col Span 2) -->
        <div class="lg:col-span-2 space-y-6">
            @if($isub === '' || $isub === 'wa')
                @include('modules.rbac.livewire.partials.settings.integrasi.wa')
            @endif

            @if($isub === '' || $isub === 'duitku' || $isub === 'biteship')
                @include('modules.rbac.livewire.partials.settings.integrasi.duitku-biteship')
            @endif

            @if($isub === '' || $isub === 'hybrid')
                @include('modules.rbac.livewire.partials.settings.integrasi.hybrid')
            @endif
        </div>

        <!-- Sidebar Status (Col Span 1) -->
        <div class="space-y-6">
            @if($isub === '' || $isub === 'wa')
                <x-ui.card class="p-5 space-y-3">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Ringkasan Cepat</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Kondisi gateway WhatsApp saat ini.</p>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-center">
                        <div class="p-2.5 rounded-xl bg-emerald-500/10 border border-emerald-500/20">
                            <p class="text-lg font-bold text-emerald-600 dark:text-emerald-400 tabular-nums">{{ $waRingkasan['aktif'] }}/{{ $waRingkasan['server'] }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Server aktif</p>
                        </div>
                        <div class="p-2.5 rounded-xl border {{ $waRingkasan['gagal'] > 0 ? 'bg-rose-500/10 border-rose-500/20' : 'bg-slate-50 dark:bg-slate-800/50 border-slate-200 dark:border-slate-700/60' }}">
                            <p class="text-lg font-bold tabular-nums {{ $waRingkasan['gagal'] > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-900 dark:text-white' }}">{{ $waRingkasan['gagal'] }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Pesan gagal</p>
                        </div>
                    </div>
                    <div class="space-y-1.5 text-xs text-slate-600 dark:text-slate-300">
                        <p class="flex items-start gap-2"><span class="text-up-primary font-bold">1.</span> Centang server yang boleh mengirim, lalu <strong class="text-slate-900 dark:text-white">Cek Koneksi</strong>.</p>
                        <p class="flex items-start gap-2"><span class="text-up-primary font-bold">2.</span> Isi <strong class="text-slate-900 dark:text-white">nomor uji</strong>, klik <strong class="text-slate-900 dark:text-white">Uji Kirim</strong> pada server.</p>
                        <p class="flex items-start gap-2"><span class="text-up-primary font-bold">3.</span> Ada yang gagal? Buka tab <strong class="text-slate-900 dark:text-white">Log</strong> &rarr; <strong class="text-slate-900 dark:text-white">Kirim Ulang</strong>.</p>
                    </div>
                    <x-ui.button type="button" variant="secondary" wire:click="setWaTab('log')" class="w-full justify-center text-xs">
                        Lihat Log &amp; Kirim Ulang
                    </x-ui.button>
                </x-ui.card>
            @endif

            <x-ui.card class="p-4 space-y-3">
                <div class="flex items-center gap-2">
                    <svg class="w-5 h-5 text-up-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    <h4 class="text-xs font-bold text-slate-900 dark:text-white">Keamanan Kredensial</h4>
                </div>
                <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                    Semua token dan kunci API disimpan terenkripsi di database sistem dan hanya dapat diubah oleh pengguna yang memiliki kewenangan <span class="text-up-primary font-semibold">pengaturan.manage</span>.
                </p>
                <p class="text-xs text-slate-500 dark:text-slate-400">Gunakan tombol <strong class="text-up-primary">Simpan Konfigurasi Integrasi</strong> di bagian atas untuk menyimpan perubahan.</p>
            </x-ui.card>
        </div>
    </div>
</div>
