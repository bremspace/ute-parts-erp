@php
    $standalonePrinter = $standalonePrinter ?? false;
    $standaloneMaster = $standaloneMaster ?? false;
    $integrasiSub = $integrasiSub ?? '';
@endphp

<div class="ui-v2 max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6"
     x-data="{
        subModul: @entangle('activeTab').live,
        mobileView: 'detail',
        searchQuery: '',
        searchOpen: false,
        menuItems: [
            { tab: 'users', label: 'User & Akses', desc: 'Kelola akun staf, teknisi, kasir & cabang', cat: 'Organisasi', badge: 'USR' },
            { tab: 'role', label: 'Role & Permission', desc: 'Matrix hak akses RBAC per jabatan', cat: 'Organisasi', badge: 'RBAC' },
            { tab: 'cabang', label: 'Cabang & Gudang', desc: 'Cabang toko fisik, gudang & rak penyimpanan', cat: 'Organisasi', badge: 'CBG' },
            { tab: 'jaringan', label: 'Jaringan & Domain', desc: 'Mode LAN lokal atau Full Online (Cloudflare Tunnel)', cat: 'Organisasi', badge: 'NET' },
            { tab: 'loyalitas', label: 'Poin & Loyalitas', desc: 'Aturan poin, voucher diskon & ulang tahun', cat: 'Komersial', badge: 'PNT' },
            { tab: 'pajak', label: 'Pajak PPN / PPh', desc: 'Tarif pajak transaksi & inklusivitas harga', cat: 'Komersial', badge: 'TAX' },
            { tab: 'qris', label: 'QRIS Toko & Bank', desc: 'Pembayaran QRIS statis/dinamis & rekening toko', cat: 'Komersial', badge: 'PAY' },
            { tab: 'printer', label: 'Printer & Format Cetak', desc: 'Struk kasir, label QR, dokumen WMS, slip HR & resi', cat: 'Operasional', badge: 'PRT' },
            { tab: 'master_produk', label: 'Katalog & Master Produk', desc: 'Kategori, brand part, kualitas, satuan, kondisi & tipe HP', cat: 'Operasional', badge: 'KAT' },
            { tab: 'export_import', label: 'Export & Import Atribut', desc: 'Template Excel/CSV & impor massal master atribut', cat: 'Operasional', badge: 'XLS' },
            { tab: 'master', label: 'Master Jenis Servis', desc: 'Daftar jasa perbaikan, estimasi durasi & garansi', cat: 'Operasional', badge: 'SRV' },
            { tab: 'integrasi', label: 'Integrasi & Gateway', desc: 'WhatsApp Gateway, Duitku, Biteship & Hybrid Sync', cat: 'Sistem', badge: 'API' },
            { tab: 'database', label: 'Basis Data & Backup Sistem', desc: 'Pencadangan database & pemulihan sistem', cat: 'Sistem', badge: 'DB' },
            { tab: 'audit', label: 'Log Aktivitas Audit', desc: 'Rekam jejak perubahan data & aksi pengguna', cat: 'Sistem', badge: 'LOG' },
            { tab: 'tema', label: 'Tampilan & Tema', desc: 'Mode gelap/terang & preferensi antarmuka', cat: 'Sistem', badge: 'UI' },
            { tab: 'keamanan', label: 'Keamanan & Sesi', desc: 'Timeout sesi, kebijakan password & akses aman', cat: 'Sistem', badge: 'SEC' },
        ],
        get filteredItems() {
            const q = this.searchQuery.trim().toLowerCase();
            if (!q) return this.menuItems;
            return this.menuItems.filter(i =>
                i.label.toLowerCase().includes(q) ||
                i.desc.toLowerCase().includes(q) ||
                i.cat.toLowerCase().includes(q) ||
                i.tab.toLowerCase().includes(q)
            );
        },
        selectMenuItem(item) {
            this.setSubModul(item.tab);
            this.mobileView = 'detail';
            this.searchQuery = '';
            this.searchOpen = false;
        },
        setSubModul(tab) {
            this.subModul = tab;
            this.mobileView = 'detail';
            $wire.switchTab(tab);
        }
     }"
     x-init="
        $watch('$wire.activeTab', val => { if (val) subModul = val; });
     "
     @keydown.window.ctrl.k.prevent="searchOpen = true; $nextTick(() => $refs.spotlightInput?.focus())"
     @keydown.window.slash.prevent="if (!['INPUT','TEXTAREA','SELECT'].includes($event.target.tagName)) { searchOpen = true; $nextTick(() => $refs.spotlightInput?.focus()); }"
     @keydown.escape.window="searchOpen = false">

    @if($standalonePrinter)
        <style>
            .rbac-hide-when-standalone { display: none !important; }
        </style>
    @endif

    @if(!$standalonePrinter && !$standaloneMaster)
        <!-- Header & Spotlight Search -->
        <div class="rbac-hide-when-standalone flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
                    Pengaturan Sistem &amp; RBAC
                </h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                    Pusat konfigurasi pengguna, hak akses, cabang, pajak, cetak dokumen, dan integrasi eksternal.
                </p>
            </div>

            <div class="flex items-center gap-2">
                @if(isSuperAdminOrOwner())
                    <x-ui.button type="button"
                                 variant="secondary"
                                 size="sm"
                                 wire:click="clearCacheServer"
                                 wire:loading.attr="disabled"
                                 wire:confirm="Bersihkan seluruh cache server sekarang?">
                        <span wire:loading.remove wire:target="clearCacheServer">Clear Cache Server</span>
                        <span wire:loading wire:target="clearCacheServer">Membersihkan...</span>
                    </x-ui.button>
                @endif
                <!-- Mobile Drawer Toggle -->
                <x-ui.button type="button"
                             variant="secondary"
                             size="sm"
                             class="md:hidden"
                             x-on:click="mobileView = (mobileView === 'menu' ? 'detail' : 'menu')">
                    <span x-text="mobileView === 'menu' ? 'Lihat Konten Tab' : 'Menu Pengaturan'"></span>
                </x-ui.button>

                <!-- Spotlight Search Trigger -->
                <div class="relative flex-1 md:w-72">
                    <input type="text"
                           x-ref="spotlightInput"
                           x-model="searchQuery"
                           @focus="searchOpen = true"
                           @click.outside="searchOpen = false"
                           placeholder="Cari pengaturan... ( / atau Ctrl+K )"
                           class="ui-input w-full pl-9 pr-3 py-2 text-xs" />
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>

                    <div x-show="searchOpen && filteredItems.length > 0"
                         x-cloak
                         class="absolute right-0 mt-2 w-full sm:w-80 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xl z-40 max-h-80 overflow-y-auto p-1.5 space-y-1">
                        <template x-for="item in filteredItems" :key="item.tab">
                            <button type="button"
                                    @click="selectMenuItem(item)"
                                    class="w-full text-left px-3 py-2 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors flex items-center gap-3 cursor-pointer">
                                <span class="px-1.5 py-0.5 rounded bg-up-primary/10 text-up-primary font-mono text-xs font-bold shrink-0" x-text="item.badge"></span>
                                <div class="min-w-0 flex-1">
                                    <div class="text-xs font-bold text-slate-900 dark:text-white truncate" x-text="item.label"></div>
                                    <div class="text-xs text-slate-500 dark:text-slate-400 truncate" x-text="item.desc"></div>
                                </div>
                                <span class="text-xs text-slate-400 shrink-0" x-text="item.cat"></span>
                            </button>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- Mobile Menu Grid (< 768px) -->
        <div class="md:hidden" x-show="mobileView === 'menu'" x-cloak>
            <x-ui.card class="p-4 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">Daftar Menu Pengaturan</h2>
                    <x-ui.button type="button" variant="ghost" size="sm" x-on:click="mobileView = 'detail'">Tutup</x-ui.button>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <template x-for="item in menuItems" :key="item.tab">
                        <button type="button"
                                @click="selectMenuItem(item)"
                                :class="subModul === item.tab ? 'bg-up-primary/15 border-up-primary text-up-primary dark:text-white' : 'bg-slate-50 dark:bg-slate-800/40 border-slate-200 dark:border-slate-700/60 text-slate-800 dark:text-slate-200'"
                                class="p-3 rounded-xl border text-left transition-colors flex items-start gap-3 cursor-pointer">
                            <span class="px-1.5 py-0.5 rounded bg-up-primary/10 text-up-primary font-mono text-xs font-bold shrink-0 mt-0.5" x-text="item.badge"></span>
                            <div class="min-w-0 flex-1">
                                <div class="text-xs font-bold truncate" x-text="item.label"></div>
                                <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 line-clamp-1" x-text="item.desc"></div>
                            </div>
                        </button>
                    </template>
                </div>
            </x-ui.card>
        </div>

        <!-- Desktop Horizontal Tab Navigation (>= 768px) -->
        <div class="hidden md:block rbac-hide-when-standalone">
            <div class="flex items-center gap-1.5 overflow-x-auto pb-2 border-b border-slate-200 dark:border-slate-800 scrollbar-none">
                <template x-for="item in menuItems" :key="item.tab">
                    <button type="button"
                            @click="setSubModul(item.tab)"
                            x-show="item.tab !== 'jaringan' || {{ isSuperAdminOrOwner() ? 'true' : 'false' }}"
                            :class="subModul === item.tab
                                ? 'bg-up-primary text-white shadow-sm'
                                : 'bg-slate-100 dark:bg-slate-800/80 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700'"
                            class="flex-shrink-0 whitespace-nowrap px-3 py-2 rounded-xl text-xs font-semibold transition-colors cursor-pointer">
                        <span x-text="item.label"></span>
                    </button>
                </template>
            </div>
        </div>
    @endif

    <!-- Mobile Back-to-Menu Bar & Active Tab Action Bar -->
    <div x-show="mobileView === 'detail' || {{ ($standalonePrinter || $standaloneMaster) ? 'true' : 'false' }}" class="space-y-4">
        @if(!$standalonePrinter && !$standaloneMaster)
            <div class="md:hidden flex items-center justify-between gap-2 pb-2 border-b border-slate-200 dark:border-slate-800">
                <x-ui.button type="button" variant="ghost" size="sm" x-on:click="mobileView = 'menu'">
                    &larr; Kembali ke Menu Pengaturan
                </x-ui.button>
                <span class="text-xs font-bold text-slate-900 dark:text-white truncate"
                      x-text="(menuItems.find(i => i.tab === subModul) || {}).label || 'Pengaturan'"></span>
            </div>
        @endif

        <!-- Contextual Tab Action Header -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="text-xs text-slate-500 dark:text-slate-400">
                @if($activeTab === 'users')
                    Kelola akun staf, peran, dan akses cabang operasional.
                @elseif($activeTab === 'role')
                    Atur daftar jabatan serta matriks izin per modul.
                @elseif($activeTab === 'cabang')
                    Kelola titik cabang toko, gudang stok, dan rak penyimpanan.
                @elseif($activeTab === 'master_produk')
                    Kelola master kategori, brand part, kualitas, satuan, kondisi, dan tipe HP.
                @elseif($activeTab === 'qris')
                    Kelola metode pembayaran QRIS toko dan rekening bank.
                @elseif($activeTab === 'integrasi')
                    Kelola integrasi WhatsApp Gateway, Duitku, Biteship, dan Hybrid Sync.
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if($activeTab === 'users')
                    <x-ui.button type="button" variant="primary" size="sm" wire:click="openUserModal()">+ User Baru</x-ui.button>
                @elseif($activeTab === 'role')
                    <x-ui.button type="button" variant="primary" size="sm" wire:click="openRoleModal()">+ Role Baru</x-ui.button>
                @elseif($activeTab === 'cabang')
                    <x-ui.button type="button" variant="primary" size="sm" wire:click="openCabangModal()">+ Cabang Baru</x-ui.button>
                    <x-ui.button type="button" variant="secondary" size="sm" wire:click="openGudangModal()">+ Gudang Baru</x-ui.button>
                    <x-ui.button type="button" variant="secondary" size="sm" wire:click="openRakModal()">+ Rak Baru</x-ui.button>
                    <x-ui.button type="button" variant="secondary" size="sm" wire:click="exportAtributTarget('rak', 'xlsx')">Export Rak</x-ui.button>
                    <x-ui.button type="button" variant="secondary" size="sm" wire:click="openImportModalFor('rak')">Import Rak</x-ui.button>
                @elseif($activeTab === 'master_produk')
                    @if($masterProdukSubTab === 'kategori')
                        <x-ui.button type="button" variant="secondary" size="sm" wire:click="openAtributImportModal('kategori')">Import Kategori</x-ui.button>
                        <x-ui.button type="button" variant="primary" size="sm" wire:click="openKategoriModal()">+ Kategori Baru</x-ui.button>
                    @elseif($masterProdukSubTab === 'brand')
                        <x-ui.button type="button" variant="secondary" size="sm" wire:click="openAtributImportModal('brand')">Import Brand</x-ui.button>
                        <x-ui.button type="button" variant="primary" size="sm" wire:click="openBrandModal()">+ Brand Baru</x-ui.button>
                    @elseif($masterProdukSubTab === 'kualitas')
                        <x-ui.button type="button" variant="secondary" size="sm" wire:click="openAtributImportModal('kualitas')">Import Kualitas</x-ui.button>
                        <x-ui.button type="button" variant="primary" size="sm" wire:click="openKualitasModal()">+ Kualitas Baru</x-ui.button>
                    @elseif($masterProdukSubTab === 'satuan')
                        <x-ui.button type="button" variant="secondary" size="sm" wire:click="openAtributImportModal('satuan')">Import Satuan</x-ui.button>
                        <x-ui.button type="button" variant="primary" size="sm" wire:click="openSatuanModal()">+ Satuan Baru</x-ui.button>
                    @elseif($masterProdukSubTab === 'kondisi')
                        <x-ui.button type="button" variant="primary" size="sm" wire:click="openKondisiModal()">+ Kondisi Baru</x-ui.button>
                    @elseif($masterProdukSubTab === 'merk_hp')
                        <x-ui.button type="button" variant="primary" size="sm" wire:click="openMerkHpModal()">+ Merk HP Baru</x-ui.button>
                    @elseif($masterProdukSubTab === 'tipe_hp')
                        <x-ui.button type="button" variant="secondary" size="sm" wire:click="openAtributImportModal('tipe_hp')">Import Tipe HP</x-ui.button>
                        <x-ui.button type="button" variant="primary" size="sm" wire:click="openTipeHpModal()">+ Tipe HP Baru</x-ui.button>
                    @endif
                @elseif($activeTab === 'export_import')
                    <x-ui.button type="button" variant="secondary" size="sm" wire:click="downloadTemplateAtribut">Unduh Template .xlsx</x-ui.button>
                @elseif($activeTab === 'integrasi')
                    <x-ui.button type="button" variant="primary" size="sm" wire:click="simpanIntegrasi">Simpan Konfigurasi Integrasi</x-ui.button>
                @elseif($activeTab === 'qris')
                    <x-ui.button type="button" variant="primary" size="sm" wire:click="simpanQris">Simpan Pengaturan QRIS</x-ui.button>
                @endif
            </div>
        </div>

        <!-- Active Tab Content -->
        @if($activeTab === 'users')
            @include('modules.rbac.livewire.partials.settings.users')
        @elseif($activeTab === 'role')
            @include('modules.rbac.livewire.partials.settings.role')
        @elseif($activeTab === 'cabang')
            @include('modules.rbac.livewire.partials.settings.cabang')
        @elseif($activeTab === 'loyalitas')
            @include('modules.rbac.livewire.partials.settings.loyalitas')
        @elseif($activeTab === 'pajak')
            @include('modules.rbac.livewire.partials.settings.pajak')
        @elseif($activeTab === 'qris')
            @include('modules.rbac.livewire.partials.settings.qris')
        @elseif($activeTab === 'printer')
            @include('modules.rbac.livewire.partials.settings.printer')
        @elseif($activeTab === 'master_produk')
            @include('modules.rbac.livewire.partials.settings.master-produk')
        @elseif($activeTab === 'export_import')
            @include('modules.rbac.livewire.partials.settings.export-import')
        @elseif($activeTab === 'master')
            @include('modules.rbac.livewire.partials.settings.master-operasional')
        @elseif($activeTab === 'integrasi')
            @include('modules.rbac.livewire.partials.settings.integrasi')
        @elseif($activeTab === 'database')
            @include('modules.rbac.livewire.partials.settings.database')
        @elseif($activeTab === 'audit')
            @include('modules.rbac.livewire.partials.settings.audit')
        @elseif($activeTab === 'tema')
            @include('modules.rbac.livewire.partials.settings.tema')
        @elseif($activeTab === 'keamanan')
            @include('modules.rbac.livewire.partials.settings.keamanan')
        @elseif($activeTab === 'jaringan')
            @include('modules.rbac.livewire.partials.settings.jaringan')
        @endif
    </div>

    <!-- Modals -->
    @include('modules.rbac.livewire.partials.settings.modals-organisasi')
    @include('modules.rbac.livewire.partials.settings.modals-katalog')

    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
        document.addEventListener('livewire:initialized', () => {
            Livewire.on('tab-changed', (event) => {
                if (event.url && window.location.href !== event.url) {
                    window.history.pushState(null, '', event.url);
                }
            });

            window.addEventListener('popstate', () => {
                const parts = window.location.pathname.split('/');
                const last = parts[parts.length - 1];
                if (last && @this) {
                    @this.call('switchTab', last);
                }
            });
        });
    </script>
</div>
