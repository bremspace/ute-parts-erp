{{-- Tab: Tema & Palet Desain --}}
<div class="space-y-6" x-data="themeManager()">
    <x-ui.card title="Tema Tampilan &amp; Sistem Palet Desain" subtitle="Pilih gaya visual ERP favoritmu. Perubahan langsung diaplikasikan secara instan dan tersimpan ke akunmu.">
    </x-ui.card>

    <x-ui.card title="Mode Pencahayaan" subtitle="Pilih tampilan kontras gelap untuk bengkel/ruang kerja redup, atau mode terang untuk kasir siang hari.">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <button
                type="button"
                @click="setPreference('dark')"
                class="p-4 rounded-xl border text-left flex items-center justify-between transition-colors cursor-pointer"
                :class="preference === 'dark' ? 'border-up-primary bg-up-primary/10 text-up-text' : 'border-up-border hover:bg-up-bg-hover text-up-text-secondary'"
            >
                <div>
                    <div class="text-xs font-bold">Mode Gelap (Dark)</div>
                    <div class="text-xs text-up-text-muted">Kontras tinggi &amp; nyaman di mata</div>
                </div>
                <span x-show="preference === 'dark'" class="w-2.5 h-2.5 rounded-full bg-up-primary"></span>
            </button>
            <button
                type="button"
                @click="setPreference('light')"
                class="p-4 rounded-xl border text-left flex items-center justify-between transition-colors cursor-pointer"
                :class="preference === 'light' ? 'border-up-primary bg-up-primary/10 text-up-text' : 'border-up-border hover:bg-up-bg-hover text-up-text-secondary'"
            >
                <div>
                    <div class="text-xs font-bold">Mode Terang (Light)</div>
                    <div class="text-xs text-up-text-muted">Jelas &amp; bersih untuk siang hari</div>
                </div>
                <span x-show="preference === 'light'" class="w-2.5 h-2.5 rounded-full bg-up-primary"></span>
            </button>
            <button
                type="button"
                @click="setPreference('auto')"
                class="p-4 rounded-xl border text-left flex items-center justify-between transition-colors cursor-pointer"
                :class="preference === 'auto' ? 'border-up-primary bg-up-primary/10 text-up-text' : 'border-up-border hover:bg-up-bg-hover text-up-text-secondary'"
            >
                <div>
                    <div class="text-xs font-bold">Otomatis (Sistem OS)</div>
                    <div class="text-xs text-up-text-muted">Ikuti jadwal perangkat Anda</div>
                </div>
                <span x-show="preference === 'auto'" class="w-2.5 h-2.5 rounded-full bg-up-primary"></span>
            </button>
        </div>
    </x-ui.card>

    <x-ui.card title="10 Palet Desain Taste-Skill" subtitle="Setiap palet mengubah nuansa warna aksen, warna tombol cockpit, background kartu, dan highlight tabular.">
        <x-slot:action>
            <x-ui.badge variant="info">
                Palet Aktif: <span class="capitalize ml-1" x-text="palettes.find(p => p.id === palette)?.name || palette"></span>
            </x-ui.badge>
        </x-slot:action>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3.5">
            <template x-for="item in palettes" :key="item.id">
                <div
                    class="p-3.5 rounded-xl border transition-colors flex flex-col justify-between gap-3 group relative cursor-pointer"
                    :class="palette === item.id ? 'border-up-primary bg-up-primary/10 shadow-sm' : 'border-up-border bg-up-bg-elevated hover:border-up-border-strong'"
                    @click="setPalette(item.id)"
                >
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-up-text" x-text="item.name"></span>
                            <span x-show="palette === item.id" class="px-2 py-0.5 rounded-full text-xs font-bold bg-up-primary text-up-primary-fg">Aktif</span>
                        </div>
                        <p class="text-xs text-up-text-muted line-clamp-1" x-text="item.desc"></p>
                    </div>

                    <div class="flex items-center gap-1.5 p-2 rounded-lg bg-up-bg-surface border border-up-border">
                        <span class="w-5 h-5 rounded-md border border-black/10 shrink-0" :style="'background: ' + item.primary" title="Primary Accent"></span>
                        <span class="w-5 h-5 rounded-md border border-black/10 shrink-0" :style="'background: ' + item.accent" title="Accent Warm"></span>
                        <span class="w-5 h-5 rounded-md border border-black/10 shrink-0" :style="'background: ' + item.bgDark" title="Dark Canvas"></span>
                        <span class="w-5 h-5 rounded-md border border-black/10 shrink-0" :style="'background: ' + item.bgLight" title="Light Canvas"></span>
                        <span class="ml-auto text-xs font-mono text-slate-500 dark:text-slate-400 font-bold" x-text="item.primary"></span>
                    </div>

                    <div class="pt-2 border-t border-slate-200 dark:border-slate-700 flex items-center justify-between">
                        <span class="text-xs font-mono font-bold text-slate-600 dark:text-slate-300">#SRV-042 · 285k</span>
                        <button
                            type="button"
                            class="text-xs font-bold px-2.5 py-1 rounded-lg transition-colors"
                            :class="palette === item.id ? 'bg-up-primary text-up-primary-fg' : 'bg-up-bg-muted text-up-text-secondary hover:bg-up-primary hover:text-up-primary-fg'"
                        >
                            <span x-text="palette === item.id ? 'Dipakai' : 'Pilih'"></span>
                        </button>
                    </div>
                </div>
            </template>
        </div>
    </x-ui.card>

    <x-ui.card title="Pratinjau Langsung (Live Cockpit Design Standard)" subtitle="Bagaimana token warna, tombol 3-tier, font monospace tabular, dan badge status tampil pada palet yang dipilih.">
        <x-slot:action>
            <x-ui.badge variant="info">
                data-palette="<span x-text="palette"></span>"
            </x-ui.badge>
        </x-slot:action>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="p-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/40 space-y-3">
                <div class="text-xs font-bold text-slate-900 dark:text-white">Sistem Tombol 3-Tier</div>
                <div class="flex flex-col gap-2">
                    <x-ui.button variant="primary" size="sm" class="w-full">Primary Cockpit (F2)</x-ui.button>
                    <x-ui.button variant="secondary" size="sm" class="w-full">Secondary Tactile (F3)</x-ui.button>
                    <x-ui.button variant="ghost" size="sm" class="w-full">Ghost Action (Esc)</x-ui.button>
                </div>
            </div>

            <div class="p-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/40 space-y-3">
                <div class="text-xs font-bold text-slate-900 dark:text-white">Workshop &amp; POS Monospace</div>
                <div class="space-y-2">
                    <div class="flex items-center justify-between text-xs pb-1.5 border-b border-slate-200 dark:border-slate-700">
                        <span class="text-slate-500">Nomor Servis:</span>
                        <span class="font-mono font-bold text-indigo-600 dark:text-indigo-400">#SRV-2026-089</span>
                    </div>
                    <div class="flex items-center justify-between text-xs pb-1.5 border-b border-slate-200 dark:border-slate-700">
                        <span class="text-slate-500">Total Tagihan POS:</span>
                        <span class="font-mono font-extrabold text-sm tabular-nums text-slate-900 dark:text-white">Rp 1.450.000</span>
                    </div>
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-slate-500">Margin Profit:</span>
                        <span class="font-mono font-bold text-emerald-600 dark:text-emerald-400 tabular-nums">+34.8%</span>
                    </div>
                </div>
            </div>

            <div class="p-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/40 space-y-3">
                <div class="text-xs font-bold text-slate-900 dark:text-white">Status Badges &amp; WMS</div>
                <div class="flex flex-wrap gap-2">
                    <x-ui.badge variant="info">Proses Servis</x-ui.badge>
                    <x-ui.badge variant="success">Selesai &amp; Lunas</x-ui.badge>
                    <x-ui.badge variant="warning">Menunggu Sparepart</x-ui.badge>
                    <x-ui.badge variant="danger">Stok Kritis: 1 Pcs</x-ui.badge>
                </div>
            </div>
        </div>
    </x-ui.card>
</div>
