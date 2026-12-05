<div class="space-y-6 {{ $standalonePrinter ? 'printer-standalone' : '' }}"
    x-data="{
        subModul: @js(in_array($activeTab, ['users', 'role', 'cabang']) ? 'akses' : (in_array($activeTab, ['master_produk', 'export_import']) ? 'katalog' : (in_array($activeTab, ['loyalitas', 'pajak', 'qris']) ? 'kebijakan' : (in_array($activeTab, ['master', 'printer']) ? 'operasional' : ($activeTab === 'integrasi' ? 'integrasi' : 'sistem'))))),
        searchQuery: '',
        searchOpen: false,
        menuItems: [
            { id: 'users', label: 'Manajemen Pengguna & Staf', subModul: 'akses', tab: 'users', subTab: null, icon: '👥', group: 'Akses & Organisasi', desc: 'Akun staf kasir, admin, teknisi, hak akses cabang toko', keywords: 'user pengguna staff staf kasir karyawan password email admin' },
            { id: 'role', label: 'Role & Izin Akses (RBAC)', subModul: 'akses', tab: 'role', subTab: null, icon: '🔐', group: 'Akses & Organisasi', desc: 'Matriks kewenangan Spatie, batasan modul & persetujuan', keywords: 'role permission izin rbac wewenang hak akses otoritas' },
            { id: 'cabang', label: 'Cabang, Gudang & Rak Part', subModul: 'akses', tab: 'cabang', subTab: null, icon: '🏬', group: 'Akses & Organisasi', desc: 'Lokasi cabang toko fisik, mapping gudang dan kode nomor rak', keywords: 'cabang toko gudang warehouse rak lokasi penyimpanan bin' },

            { id: 'kategori', label: 'Kategori Produk Hierarkis', subModul: 'katalog', tab: 'master_produk', subTab: 'kategori', icon: '🗂️', group: 'Katalog & Master Produk', desc: 'Struktur pohon kategori induk dan sub-kategori sparepart', keywords: 'kategori subkategori grup kelompok jenis produk part' },
            { id: 'brand', label: 'Brand Part Sparepart', subModul: 'katalog', tab: 'master_produk', subTab: 'brand', icon: '🏷️', group: 'Katalog & Master Produk', desc: 'Daftar pabrikan dan produsen sparepart suku cadang (Brand Part)', keywords: 'brand part merek pabrikan vendor produsen sparepart' },
            { id: 'kualitas', label: 'Tingkat Kualitas (Grade)', subModul: 'katalog', tab: 'master_produk', subTab: 'kualitas', icon: '⭐', group: 'Katalog & Master Produk', desc: 'Grade kualitas: Original, OEM, High Copy, Copotan', keywords: 'kualitas grade ori original oem grade copy kw kualitas' },
            { id: 'satuan', label: 'Satuan Unit Produk', subModul: 'katalog', tab: 'master_produk', subTab: 'satuan', icon: '📏', group: 'Katalog & Master Produk', desc: 'Pcs, Set, Rol, Box, Lembar, Strip', keywords: 'satuan unit pcs pieces pack dus box meter' },
            { id: 'kondisi', label: 'Kondisi Fisik Barang', subModul: 'katalog', tab: 'master_produk', subTab: 'kondisi', icon: '🔄', group: 'Katalog & Master Produk', desc: 'Kondisi Baru, Refurbished, Bekas / Copotan normal', keywords: 'kondisi baru bekas second copotan refurbished reject' },
            { id: 'merk_hp', label: 'Merk HP (Brand Smartphone)', subModul: 'katalog', tab: 'master_produk', subTab: 'merk_hp', icon: '📱', group: 'Katalog & Master Produk', desc: 'Daftar merek pabrikan ponsel smartphone (Apple, Samsung, Xiaomi, dll)', keywords: 'merk brand hp smartphone apple samsung xiaomi oppo vivo infinix' },
            { id: 'tipe_hp', label: 'Tipe HP Kompatibel', subModul: 'katalog', tab: 'master_produk', subTab: 'tipe_hp', icon: '📲', group: 'Katalog & Master Produk', desc: 'Model tipe ponsel smartphone yang kompatibel dengan part', keywords: 'tipe model hp ponsel smartphone iphone samsung xiaomi oppo vivo infinix' },
            { id: 'export_import', label: 'Export & Import Master', subModul: 'katalog', tab: 'export_import', subTab: null, icon: '📤', group: 'Katalog & Master Produk', desc: 'Export data master produk, import template, dan manajemen atribut produk', keywords: 'export import master produk template data atribut' },
            { id: 'web_konsumen', label: 'Pengaturan Toko & Web Konsumen (CMS)', subModul: 'katalog', tab: null, subTab: null, url: '{{ route('pengaturan.web-konsumen') }}', icon: '🌐', group: 'Katalog & Master Produk', desc: 'Branding logo toko, hero headline, banner promo, kebijakan stok & kontak toko', keywords: 'toko web konsumen cms banner promo logo hero branding kontak toko website storefront' },

            { id: 'loyalitas', label: 'Strategi Loyalitas & Poin', subModul: 'kebijakan', tab: 'loyalitas', subTab: null, icon: '💎', group: 'Kebijakan & Transaksi', desc: 'Rasio earn/redeem poin belanja & diskon tier membership', keywords: 'loyalitas point poin tier membership diskon potongan cashback member' },
            { id: 'komisi', label: 'Skema Komisi Reseller & Sales', subModul: 'kebijakan', tab: 'loyalitas', subTab: null, icon: '🤝', group: 'Kebijakan & Transaksi', desc: 'Komisi reseller, mitra teknisi dan insentif penjualan tim', keywords: 'komisi reseller komisi sales insentif bagi hasil affiliate bonus' },
            { id: 'pajak', label: 'Pajak & Pengaturan PPN', subModul: 'kebijakan', tab: 'pajak', subTab: null, icon: '⚖️', group: 'Kebijakan & Transaksi', desc: 'Tarif PPN (11%/12%), target POS kasir & akun penampung', keywords: 'pajak ppn tax tarif faktur pajak kasir pos marketplace b2b persentase' },
            { id: 'qris', label: 'QRIS Toko & Dinamis', subModul: 'kebijakan', tab: 'qris', subTab: null, icon: '📱', group: 'Kebijakan & Transaksi', desc: 'Upload QRIS toko, konversi otomatis ke QR dinamis nominal belanja kasir & kirim WA', keywords: 'qris dinamis barcode scan pembayaran kasir toko gopay ovo dana bca transfer tagihan' },

            { id: 'servis', label: 'Master Servis & Garansi', subModul: 'operasional', tab: 'master', subTab: null, icon: '🛠️', group: 'Operasional & Periferal', desc: 'Katalog jasa servis, estimasi waktu teknisi, masa garansi klaim', keywords: 'servis service jasa perbaikan teknisi garansi klaim pengerjaan tarif' },

            { id: 'wa', label: 'WhatsApp Gateway & Notifikasi', subModul: 'integrasi', tab: 'integrasi', subTab: null, icon: '💬', group: 'Gateway & Integrasi', desc: 'Konfigurasi Fonnte / Wablas, token API, dan pengujian kirim WA', keywords: 'whatsapp wa fonnte wablas gateway notifikasi pesan chat token phone' },
            { id: 'duitku', label: 'Payment Gateway Duitku', subModul: 'integrasi', tab: 'integrasi', subTab: null, icon: '💳', group: 'Gateway & Integrasi', desc: 'Atur Merchant Code, API Key, Sandbox vs Production, dan callback URL', keywords: 'payment pembayaran duitku gateway qris va virtual account kartu kredit sandbox' },
            { id: 'biteship', label: 'Logistik & Ekspedisi Biteship', subModul: 'integrasi', tab: 'integrasi', subTab: null, icon: '🚚', group: 'Gateway & Integrasi', desc: 'API kurir ongkir otomatis (JNE, SiCepat, J&T, GoSend, Grab)', keywords: 'ekspedisi kurir shipping ongkir pengiriman biteship jne sicepat jnt' },

            { id: 'coa', label: 'Chart of Accounts (COA)', subModul: 'sistem', tab: 'master', subTab: null, icon: '📊', group: 'Sistem & Keuangan', desc: 'Bagan akun buku besar akuntansi, debit, kredit, klasifikasi aset/beban', keywords: 'coa akun akuntansi buku besar jurnal debit kredit kas bank' },
            { id: 'database', label: 'Basis Data & Backup Sistem', subModul: 'sistem', tab: 'database', subTab: null, icon: '💾', group: 'Sistem & Keuangan', desc: 'Backup snapshot SQL, optimasi database, riwayat pencadangan data', keywords: 'database basis data backup restore dump sql download arsip cadangan' },
            { id: 'cache', label: 'Clear Cache Server & Optimasi', subModul: 'sistem', tab: 'database', subTab: null, icon: '⚡', group: 'Sistem & Keuangan', desc: 'Bersihkan cache aplikasi, view, route, config, dan OPcache server', keywords: 'cache clear cache server optimasi bersihkan cache flush ram' },
            { id: 'wilayah', label: 'Data Wilayah Indonesia & Kode Pos', subModul: 'sistem', tab: 'wilayah', subTab: null, url: '/app/pengaturan?tab=wilayah', icon: '🗺️', group: 'Sistem & Keuangan', desc: 'Perbarui dataset provinsi, kabupaten, kecamatan, dan kode pos tanpa deploy', keywords: 'wilayah provinsi kabupaten kota kecamatan kelurahan kode pos alamat update dataset indonesia' },
            { id: 'jaringan', label: 'Akses Jaringan & Domain Online', subModul: 'sistem', tab: 'jaringan', subTab: null, icon: '🌐', group: 'Sistem & Keuangan', desc: 'Upgrade server lokal ke mode online internet via Cloudflare Tunnel atau domain sendiri', keywords: 'jaringan network domain online internet cloudflare tunnel lokal lan url ip wifi' },
            { id: 'tema', label: 'Tema & Palet Desain Tampilan', subModul: 'sistem', tab: 'tema', subTab: null, icon: '🎨', group: 'Sistem & Keuangan', desc: '10 palet warna estetika (Linear, Apple, Raycast, Stripe, Supabase, Arc, Nordic, dll) & mode tampilan', keywords: 'tema theme palet palette warna desain mode gelap terang dark light visual' },
            { id: 'keamanan_2fa', label: 'Keamanan Akun & 2FA (Two-Factor)', subModul: 'sistem', tab: 'keamanan', subTab: null, icon: '🛡️', group: 'Sistem & Keuangan', desc: 'Verifikasi login dua langkah via Google Authenticator, secret key & kode cadangan', keywords: 'keamanan 2fa two factor totp autentikasi login otp google authenticator password' },
            { id: 'keamanan_sesi', label: 'Manajemen Sesi Perangkat & Login', subModul: 'sistem', tab: 'keamanan', subTab: null, icon: '💻', group: 'Sistem & Keuangan', desc: 'Pantau daftar login aktif, alamat IP, browser dan revoke sesi jarak jauh', keywords: 'sesi login perangkat device ip browser revoke logout aktif user' }
        ],
        get filteredItems() {
            if (!this.searchQuery.trim()) return [];
            const q = this.searchQuery.toLowerCase();
            return this.menuItems.filter(item => 
                item.label.toLowerCase().includes(q) ||
                item.desc.toLowerCase().includes(q) ||
                item.group.toLowerCase().includes(q) ||
                item.keywords.toLowerCase().includes(q)
            );
        },
        selectMenuItem(item) {
            if (item.url) {
                window.location.href = item.url;
                return;
            }
            this.subModul = item.subModul;
            $wire.set('activeTab', item.tab);
            if (item.subTab) {
                if (item.tab === 'master_produk') {
                    $wire.set('masterProdukSubTab', item.subTab);
                } else if (item.tab === 'printer') {
                    $wire.set('printerSubTab', item.subTab);
                }
            }
            this.searchQuery = '';
            this.searchOpen = false;
        },
        setSubModul(modul) {
            this.subModul = modul;
            const currentTab = $wire.get('activeTab');
            if (modul === 'akses') {
                if (!['users', 'role', 'cabang'].includes(currentTab)) {
                    $wire.set('activeTab', 'users');
                }
            } else if (modul === 'katalog') {
                if (!['master_produk', 'export_import'].includes(currentTab)) {
                    $wire.set('activeTab', 'master_produk');
                }
            } else if (modul === 'kebijakan') {
                if (!['loyalitas', 'pajak', 'qris'].includes(currentTab)) {
                    $wire.set('activeTab', 'loyalitas');
                }
            } else if (modul === 'operasional') {
                if (!['master', 'printer'].includes(currentTab)) {
                    $wire.set('activeTab', 'master');
                }
            } else if (modul === 'integrasi') {
                if (currentTab !== 'integrasi') {
                    $wire.set('activeTab', 'integrasi');
                }
            } else if (modul === 'sistem') {
                const target = @js(isSuperAdminOrOwner()) ? 'database' : 'tema';
                if (!['database', 'master', 'audit', 'keamanan', 'jaringan', 'tema'].includes(currentTab)) {
                    $wire.set('activeTab', target);
                } else if (@js(isSuperAdminOrOwner()) && !['database', 'audit', 'keamanan', 'jaringan', 'tema'].includes(currentTab)) {
                    $wire.set('activeTab', 'database');
                }
            }
        }
    }"
    x-init="
        $watch('$wire.activeTab', value => {
            if (['users', 'role', 'cabang'].includes(value)) subModul = 'akses';
            else if (['master_produk', 'export_import'].includes(value)) subModul = 'katalog';
            else if (['loyalitas', 'pajak', 'qris'].includes(value)) subModul = 'kebijakan';
            else if (['master', 'printer'].includes(value)) subModul = (value === 'master' && subModul === 'sistem') ? 'sistem' : 'operasional';
            else if (value === 'integrasi') subModul = 'integrasi';
            else if (['database', 'audit', 'keamanan', 'jaringan', 'tema'].includes(value)) subModul = 'sistem';

            const slug = value.replace(/_/g, '-');
            const target = '/pengaturan/' + slug;
            if (window.location.pathname !== target) {
                window.history.replaceState({}, '', target);
            }
        });
        window.addEventListener('popstate', () => {
            const seg = window.location.pathname.split('/').pop().replace(/-/g, '_');
            if (seg && seg !== $wire.get('activeTab')) {
                $wire.set('activeTab', seg);
            }
        });
    "
>
    @if($standalonePrinter)
        <style>
            .printer-standalone > div.glass-panel,
            .printer-standalone > div.grid { display: none !important; }
        </style>
    @endif

    <!-- TOP TOOLBAR: Redesigned Spotlight Finder & Overview -->
    <div class="glass-panel p-3.5 sm:p-5 rounded-2xl sm:rounded-3xl border border-black/10 dark:border-white/10 shadow-sm space-y-4">
        <!-- Header Title & Quick Search -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3.5">
            <div>
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-up-primary shadow-sm shadow-up-primary/50"></span>
                    <h1 class="text-base sm:text-lg font-bold text-ink-900 dark:text-white tracking-tight">Pusat Konfigurasi & Pengaturan Sistem</h1>
                </div>
                <p class="text-xs text-ink-500 dark:text-ink-400 mt-0.5">Kelola hak akses, katalog produk, aturan bisnis, periferal kasir, dan basis data secara terpusat.</p>
            </div>

            <div class="flex items-center gap-2.5 flex-wrap sm:flex-nowrap">
                <!-- Spotlight Search Input -->
                <div class="relative w-full md:w-80 lg:w-96 flex-shrink-0" @click.outside="searchOpen = false">
                <div class="relative flex items-center">
                    <span class="absolute left-3.5 text-ink-400 pointer-events-none text-sm">🔍</span>
                    <input
                        type="text"
                        x-model="searchQuery"
                        @focus="searchOpen = true"
                        @input="searchOpen = true"
                        @keydown.escape="searchOpen = false; searchQuery = ''"
                        placeholder="Cari pengaturan (contoh: PPN, Struk, Gudang)..."
                        class="w-full pl-9 pr-8 py-2 rounded-xl text-xs bg-black/5 dark:bg-white/5 border border-black/10 dark:border-white/10 text-ink-900 dark:text-white placeholder-ink-400 focus:outline-none focus:ring-2 focus:ring-up-primary/50 focus:border-up-primary transition min-h-[40px]"
                    />
                    <button
                        type="button"
                        x-show="searchQuery"
                        @click="searchQuery = ''; searchOpen = false"
                        class="absolute right-2.5 text-ink-400 hover:text-ink-700 dark:hover:text-white text-xs cursor-pointer"
                        x-cloak
                    >✕</button>
                </div>

                <!-- Floating Search Results Dropdown -->
                <div
                    x-show="searchOpen && searchQuery.trim().length > 0"
                    x-cloak
                    x-transition:enter="transition ease-out duration-150"
                    x-transition:enter-start="opacity-0 translate-y-1"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    x-transition:leave="transition ease-out duration-100"
                    x-transition:leave-start="opacity-100 translate-y-0"
                    x-transition:leave-end="opacity-0 translate-y-1"
                    class="absolute left-0 right-0 top-full mt-2 origin-top bg-white dark:bg-[#0B1120] border border-ink-200/90 dark:border-white/15 rounded-2xl shadow-2xl z-50 overflow-hidden max-h-80 overflow-y-auto"
                >
                    <div class="p-2 border-b border-black/5 dark:border-white/5 text-[11px] font-semibold text-ink-400 flex items-center justify-between">
                        <span>Hasil Pencarian</span>
                        <span x-text="filteredItems.length + ' fitur ditemukan'"></span>
                    </div>

                    <template x-if="filteredItems.length === 0">
                        <div class="p-4 text-center text-xs text-ink-400">
                            Tidak ditemukan pengaturan dengan kata kunci "<span class="font-bold text-ink-900 dark:text-white" x-text="searchQuery"></span>"
                        </div>
                    </template>

                    <div class="divide-y divide-black/5 dark:divide-white/5">
                        <template x-for="item in filteredItems" :key="item.id">
                            <button
                                type="button"
                                @click="selectMenuItem(item)"
                                class="w-full p-2.5 sm:p-3 text-left hover:bg-black/5 dark:hover:bg-white/[0.06] transition flex items-start gap-3 cursor-pointer group"
                            >
                                <span class="text-xl p-1.5 rounded-lg bg-black/5 dark:bg-white/5 flex-shrink-0" x-text="item.icon"></span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="text-xs font-bold text-ink-900 dark:text-white group-hover:text-up-primary transition-colors" x-text="item.label"></span>
                                        <span class="text-[10px] px-2 py-0.5 rounded-full bg-up-primary/10 text-up-primary font-bold" x-text="item.group"></span>
                                    </div>
                                    <p class="text-[11px] text-ink-500 dark:text-ink-400 mt-0.5 line-clamp-1" x-text="item.desc"></p>
                                </div>
                                <span class="text-xs text-ink-400 opacity-0 group-hover:opacity-100 transition-opacity self-center">→</span>
                            </button>
                        </template>
                    </div>
                </div>
            </div>
        </div>
        </div>

        <div>
            <!-- Tab Action Button: Responsive placement, never overlaps -->
            <div class="flex flex-wrap items-center gap-2 flex-shrink-0 w-full sm:w-auto justify-start sm:justify-end">
                @if($activeTab === 'users')
                    <button wire:click="openUserModal()" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-up-mint hover:opacity-90 text-ink-950 font-bold text-xs shadow-md shadow-up-mint/20 transition-[transform,opacity] active:scale-[0.97] min-h-[44px] flex items-center justify-center cursor-pointer">+ User Baru</button>
                @elseif($activeTab === 'role')
                    <button wire:click="openRoleModal" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-up-mint hover:opacity-90 text-ink-950 font-bold text-xs shadow-md shadow-up-mint/20 transition-[transform,opacity] active:scale-[0.97] min-h-[44px] flex items-center justify-center cursor-pointer">+ Role Baru</button>
                @elseif($activeTab === 'cabang')
                    <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap">
                        <div class="inline-flex rounded-xl bg-white/5 border border-white/10 p-0.5">
                            <button type="button" wire:click="exportAtributTarget('rak', 'xlsx')" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold text-ink-300 hover:text-white hover:bg-white/10 transition cursor-pointer flex items-center gap-1" title="Export data Rak ke Excel">
                                <span>📊 Export Rak</span>
                            </button>
                            <button type="button" wire:click="downloadTemplateAtributTarget('rak')" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold text-ink-300 hover:text-white hover:bg-white/10 transition cursor-pointer flex items-center gap-1" title="Unduh template Excel Rak">
                                <span>📥 Template Rak</span>
                            </button>
                            <button type="button" wire:click="openImportModalFor('rak')" class="px-2.5 py-1.5 rounded-lg text-xs font-bold text-up-mint hover:bg-up-mint/15 transition cursor-pointer flex items-center gap-1" title="Import Rak dari Excel/CSV">
                                <span>📤 Import Rak</span>
                            </button>
                        </div>
                        <button wire:click="openCabangModal()" class="flex-1 sm:flex-initial min-w-[90px] px-3.5 py-2.5 rounded-xl bg-up-mint hover:opacity-90 text-ink-950 font-bold text-xs shadow-md shadow-up-mint/20 transition-[transform,opacity] active:scale-[0.97] min-h-[44px] flex items-center justify-center cursor-pointer">+ Cabang</button>
                        <button wire:click="openGudangModal()" class="flex-1 sm:flex-initial min-w-[90px] px-3.5 py-2.5 rounded-xl bg-up-primary text-white font-bold text-xs shadow-md shadow-up-primary/25 transition-[transform,background-color] active:scale-[0.97] min-h-[44px] flex items-center justify-center cursor-pointer">+ Gudang</button>
                        <button wire:click="openRakModal()" class="flex-1 sm:flex-initial min-w-[80px] px-3.5 py-2.5 rounded-xl bg-white/10 hover:bg-white/15 text-white font-bold text-xs border border-white/10 transition-[transform,background-color] active:scale-[0.97] min-h-[44px] flex items-center justify-center cursor-pointer">+ Rak</button>
                    </div>
                @elseif($activeTab === 'master_produk')
                    <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap">
                        <div class="inline-flex rounded-xl bg-white/5 border border-white/10 p-0.5">
                            <button type="button" wire:click="exportAtributTarget('{{ $masterProdukSubTab }}', 'xlsx')" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold text-ink-300 hover:text-white hover:bg-white/10 transition cursor-pointer flex items-center gap-1" title="Export data atribut ini ke Excel">
                                <span>📊 Export</span>
                            </button>
                            <button type="button" wire:click="downloadTemplateAtributTarget('{{ $masterProdukSubTab }}')" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold text-ink-300 hover:text-white hover:bg-white/10 transition cursor-pointer flex items-center gap-1" title="Unduh template Excel atribut ini">
                                <span>📥 Template</span>
                            </button>
                            <button type="button" wire:click="openImportModalFor('{{ $masterProdukSubTab }}')" class="px-2.5 py-1.5 rounded-lg text-xs font-bold text-up-mint hover:bg-up-mint/15 transition cursor-pointer flex items-center gap-1" title="Import atribut ini dari Excel/CSV">
                                <span>📤 Import</span>
                            </button>
                        </div>

                        @if($masterProdukSubTab === 'kategori')
                            <button wire:click="openKategoriModal()" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-up-mint hover:opacity-90 text-ink-950 font-bold text-xs shadow-md shadow-up-mint/20 transition-[transform,opacity] active:scale-[0.97] min-h-[44px] flex items-center justify-center cursor-pointer">+ Kategori Baru</button>
                        @elseif($masterProdukSubTab === 'brand')
                            <button wire:click="openBrandModal()" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-up-mint hover:opacity-90 text-ink-950 font-bold text-xs shadow-md shadow-up-mint/20 transition-[transform,opacity] active:scale-[0.97] min-h-[44px] flex items-center justify-center cursor-pointer">+ Brand Part Baru</button>
                        @elseif($masterProdukSubTab === 'kualitas')
                            <button wire:click="openKualitasModal()" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-up-mint hover:opacity-90 text-ink-950 font-bold text-xs shadow-md shadow-up-mint/20 transition-[transform,opacity] active:scale-[0.97] min-h-[44px] flex items-center justify-center cursor-pointer">+ Kualitas Baru</button>
                        @elseif($masterProdukSubTab === 'satuan')
                            <button wire:click="openSatuanModal()" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-up-mint hover:opacity-90 text-ink-950 font-bold text-xs shadow-md shadow-up-mint/20 transition-[transform,opacity] active:scale-[0.97] min-h-[44px] flex items-center justify-center cursor-pointer">+ Satuan Baru</button>
                        @elseif($masterProdukSubTab === 'kondisi')
                            <button wire:click="openKondisiModal()" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-up-mint hover:opacity-90 text-ink-950 font-bold text-xs shadow-md shadow-up-mint/20 transition-[transform,opacity] active:scale-[0.97] min-h-[44px] flex items-center justify-center cursor-pointer">+ Kondisi Baru</button>
                        @elseif($masterProdukSubTab === 'merk_hp')
                            <button wire:click="openMerkHpModal()" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-up-mint hover:opacity-90 text-ink-950 font-bold text-xs shadow-md shadow-up-mint/20 transition-[transform,opacity] active:scale-[0.97] min-h-[44px] flex items-center justify-center cursor-pointer">+ Merk HP Baru</button>
                        @elseif($masterProdukSubTab === 'tipe_hp')
                            <button wire:click="openTipeHpModal()" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-up-mint hover:opacity-90 text-ink-950 font-bold text-xs shadow-md shadow-up-mint/20 transition-[transform,opacity] active:scale-[0.97] min-h-[44px] flex items-center justify-center cursor-pointer">+ Tipe HP Baru</button>
                        @endif
                    </div>
                    <div class="flex flex-col sm:flex-row sm:items-center gap-2 mt-3">
                        <div class="relative flex-1 min-w-0">
                            <svg class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-ink-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 105 10.5a7.5 7.5 0 0011.65 6.15z" />
                            </svg>
                            <input type="text" wire:model.live.debounce.300ms="masterAtributSearch"
                                   placeholder="Cari di {{ $masterProdukSubTab === 'kategori' ? 'kategori' : ($masterProdukSubTab === 'brand' ? 'brand part' : ($masterProdukSubTab === 'satuan' ? 'satuan' : ($masterProdukSubTab === 'tipe_hp' ? 'tipe HP' : 'daftar ini'))) }}..."
                                   class="w-full pl-9 pr-3 py-2.5 rounded-xl glass-input text-xs min-h-[44px]" />
                        </div>
                        <select wire:model.live="masterAtributSort" title="Urutkan daftar atribut"
                                class="px-3 py-2.5 rounded-xl glass-input text-xs min-h-[44px] sm:w-44">
                            <option value="nama">Urut: Nama / Urutan</option>
                            <option value="terpakai">Paling Banyak Dipakai</option>
                            <option value="terbaru">Terbaru</option>
                        </select>
                        @if($masterAtributSearch !== '')
                            <button type="button" wire:click="$set('masterAtributSearch', '')" class="px-3 py-2.5 rounded-xl text-xs font-semibold text-ink-300 hover:text-white hover:bg-white/10 min-h-[44px] cursor-pointer">✕ Hapus pencarian</button>
                        @endif
                    </div>
                @elseif($activeTab === 'export_import')
                    <button wire:click="downloadTemplateAtribut" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-up-primary/10 hover:bg-up-primary/20 text-up-primary border border-up-primary/30 font-bold text-xs transition-[transform,background-color] active:scale-[0.97] min-h-[44px] flex items-center justify-center gap-1.5 cursor-pointer">
                        <span>📥</span>
                        <span>Unduh Template .xlsx</span>
                    </button>

                @elseif($activeTab === 'integrasi')
                    <button wire:click="simpanIntegrasi" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-up-mint hover:opacity-90 text-ink-950 font-bold text-xs shadow-md shadow-up-mint/20 transition-[transform,opacity] active:scale-[0.97] min-h-[44px] flex items-center justify-center cursor-pointer">💾 Simpan Konfigurasi Integrasi</button>
                @elseif($activeTab === 'qris')
                    <button wire:click="simpanQris" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-up-mint hover:opacity-90 text-ink-950 font-bold text-xs shadow-md shadow-up-mint/20 transition-[transform,opacity] active:scale-[0.97] min-h-[44px] flex items-center justify-center cursor-pointer">💾 Simpan Konfigurasi QRIS</button>
                @endif
            </div>
        </div>
    </div>

    <!-- TAB: USERS -->
    @if($activeTab === 'users')
        <x-prism.data-table :headers="['Nama', 'Email', 'Role', 'Profil HR', 'Cabang', 'Status', 'Aksi']">
            @forelse($users as $u)
                <tr class="hover:bg-white/[0.02] transition-colors text-xs">
                    <td class="py-3.5 px-4 font-semibold text-white">
                        {{ $u->name }}
                        @if($u->phone)<span class="block text-[10px] text-ink-400 font-normal">{{ $u->phone }}</span>@endif
                    </td>
                    <td class="py-3.5 px-4 text-ink-300 font-mono">{{ $u->email }}</td>
                    <td class="py-3.5 px-4">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-up-primary/15 text-up-primary border border-up-primary/30">
                            {{ $u->roles->first()?->name ?? '-' }}
                        </span>
                    </td>
                    <td class="py-3.5 px-4">
                        @if($u->karyawan)
                            <div class="flex items-center gap-1.5" title="Tersinkronisasi ke HR & Payroll">
                                <span class="w-1.5 h-1.5 rounded-full bg-up-mint shrink-0"></span>
                                <span class="font-mono text-[11px] text-up-mint font-semibold">{{ $u->karyawan->nik }}</span>
                                <span class="text-[10px] text-ink-400 font-normal">({{ $u->karyawan->jabatan }})</span>
                            </div>
                        @else
                            <span class="text-[10px] text-ink-500 italic">Belum terhubung</span>
                        @endif
                    </td>
                    <td class="py-3.5 px-4 text-ink-300">{{ $u->cabangs->pluck('nama')->join(', ') ?: '-' }}</td>
                    <td class="py-3.5 px-4">
                        <button wire:click="toggleUserActive({{ $u->id }})" class="cursor-pointer" title="Klik untuk ubah status user & karyawan">
                            <x-prism.status-pill :status="$u->is_active ? 'aktif' : 'batal'" size="sm" />
                        </button>
                    </td>
                    <td class="py-3.5 px-4">
                        <div class="flex items-center gap-2">
                            <button wire:click="openUserModal({{ $u->id }})" class="px-3 py-1.5 rounded-lg bg-white/5 hover:bg-white/10 text-ink-200 font-semibold text-[11px] cursor-pointer">Edit</button>
                            @can('user.delete')
                                <button wire:click="hapusUser({{ $u->id }})"
                                        wire:confirm="Hapus permanen user '{{ $u->name }}'? Tindakan ini tidak bisa dibatalkan."
                                        class="px-3 py-1.5 rounded-lg bg-up-red/10 hover:bg-up-red/20 border border-up-red/25 text-up-red font-semibold text-[11px] cursor-pointer">Hapus</button>
                            @endcan
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="py-12">
                        <x-ui.empty-state
                            size="sm"
                            icon="users"
                            title="Belum Ada User"
                            description="Belum ada user staf yang terdaftar."
                        />
                    </td>
                </tr>
            @endforelse

            <x-slot:pagination>{{ $users->links() }}</x-slot:pagination>
        </x-prism.data-table>

        <!-- Role matrix viewer (read-only summary) -->
        <div class="glass-panel rounded-2xl p-5 mt-4">
            <p class="text-sm font-bold text-white mb-3">Matriks Role & Permission (rekomendasi default PRD §3)</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
                @foreach($roles as $r)
                    <div class="p-3 rounded-xl bg-white/[0.03] border border-white/5">
                        <p class="text-xs font-bold text-up-primary">{{ $r->name }}</p>
                        <p class="text-[10px] text-ink-400 mt-1">{{ $r->permissions->count() }} permission</p>
                        <p class="text-[9px] text-ink-500 mt-1 line-clamp-2">{{ $r->permissions->pluck('name')->take(6)->join(', ') }}</p>
                    </div>
                @endforeach
            </div>
            <p class="text-[10px] text-ink-500 mt-3">💡 Ubah akses per role di tab "<strong class="text-up-primary">Role & Permission</strong>".</p>
        </div>
    @endif

    <!-- TAB: ROLE & PERMISSION [T-25] -->
    @if($activeTab === 'role')
        <div class="space-y-4">
            @if($editRoleId)
                @php $roleEdit = $rolesFull->firstWhere('id', $editRoleId); @endphp
                <div class="glass-panel rounded-2xl p-5">
                    <div class="flex items-center justify-between mb-4">
                        <h4 class="text-sm font-bold text-white">Edit Permission — <span class="text-up-primary">{{ $roleEdit?->name }}</span></h4>
                        <button wire:click="$set('editRoleId', null)" class="text-ink-400 hover:text-white text-xs cursor-pointer">✕ tutup</button>
                    </div>
                    <div class="space-y-4 max-h-[30rem] overflow-y-auto pr-1">
                        @foreach($groupedPermissions as $modul => $items)
                            <div class="p-3.5 rounded-xl bg-white/[0.02] border border-white/5">
                                <div class="flex items-center justify-between mb-2.5 pb-2 border-b border-white/5">
                                    <span class="text-xs font-bold text-up-primary flex items-center gap-1.5">
                                        <span class="w-1.5 h-1.5 rounded-full bg-up-primary"></span>
                                        {{ $modul }}
                                    </span>
                                    <span class="text-[10px] text-ink-400">{{ count($items) }} hak akses</span>
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                                    @foreach($items as $item)
                                        <label class="flex items-start gap-2.5 text-xs text-ink-200 cursor-pointer p-2.5 rounded-xl hover:bg-white/5 border border-white/5 transition-colors">
                                            <input type="checkbox" wire:model="editRolePermissions" value="{{ $item['name'] }}" class="accent-up-mint w-4 h-4 mt-0.5 rounded cursor-pointer shrink-0" />
                                            <div class="flex-1 min-w-0">
                                                <div class="font-semibold text-white leading-tight">{{ $item['label'] }}</div>
                                                <div class="text-[10px] text-ink-400 mt-1 leading-snug">{{ $item['deskripsi'] }}</div>
                                            </div>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="mt-4 flex gap-2">
                        <button wire:click="$set('editRoleId', null)" class="px-4 py-2 rounded-xl bg-white/5 text-ink-300 text-xs font-semibold cursor-pointer">Batal</button>
                        <button wire:click="saveEditRolePermissions" class="px-4 py-2 rounded-xl bg-up-mint text-ink-950 text-xs font-bold cursor-pointer">Simpan Permission</button>
                    </div>
                    @if($roleEdit?->name === 'super-admin')
                        <p class="text-[10px] text-up-amber mt-2">⚠️ super-admin wajib minimal 1 permission (anti lockout).</p>
                    @endif
                </div>
            @endif

            <x-prism.data-table :headers="['Role', 'Permission', 'Aksi']">
                @forelse($rolesFull as $r)
                    <tr class="hover:bg-white/[0.02] transition-colors text-xs">
                        <td class="py-3.5 px-4 font-bold text-white">
                            {{ $r->name }}
                            @if(in_array($r->name, ['super-admin', 'owner'], true))
                                <span class="ml-1 text-[9px] text-up-amber bg-up-amber/10 px-1.5 py-0.5 rounded-full">guardrail</span>
                            @elseif(in_array($r->name, ['admin-toko', 'kasir', 'teknisi', 'staff-gudang', 'finance', 'marketing', 'kelola-hr', 'karyawan'], true))
                                <span class="ml-1 text-[9px] text-ink-400 bg-white/5 px-1.5 py-0.5 rounded-full">sistem</span>
                            @else
                                <span class="ml-1 text-[9px] text-up-mint bg-up-mint/10 px-1.5 py-0.5 rounded-full">custom</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-ink-300">{{ $r->permissions->count() }} permission</td>
                        <td class="py-3.5 px-4">
                            <div class="flex items-center gap-2">
                                <button wire:click="openEditRole({{ $r->id }})" class="px-3 py-1.5 rounded-lg bg-up-primary/20 hover:bg-up-primary/35 text-up-primary font-bold text-[11px] cursor-pointer">Edit</button>
                                @if(!in_array($r->name, ['super-admin', 'owner', 'admin-toko', 'kasir', 'teknisi', 'staff-gudang', 'finance', 'marketing', 'kelola-hr', 'karyawan'], true))
                                    <button wire:click="hapusRole({{ $r->id }})" wire:confirm="Yakin ingin menghapus role '{{ $r->name }}'?" class="px-3 py-1.5 rounded-lg bg-up-red/15 hover:bg-up-red/30 text-up-red font-bold text-[11px] cursor-pointer">Hapus</button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="py-12">
                            <x-ui.empty-state
                                size="sm"
                                icon="check"
                                title="Belum Ada Role"
                                description="Belum ada peran kustom yang dibuat."
                            />
                        </td>
                    </tr>
                @endforelse
            </x-prism.data-table>
        </div>

        <!-- MODAL: ROLE BARU -->
        @if($showRoleModal)
            <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 backdrop-blur-sm p-4">
                <div class="w-full max-w-3xl glass-panel p-6 rounded-3xl relative max-h-[90vh] overflow-y-auto">
                    <div class="flex items-center justify-between pb-4 mb-4 border-b border-white/10">
                        <h3 class="text-lg font-bold text-white">Role Baru</h3>
                        <button wire:click="$set('showRoleModal', false)" class="text-ink-400 hover:text-white">✕</button>
                    </div>
                    <div class="mb-4">
                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Nama Role *</label>
                        <input type="text" wire:model="roleBaruNama" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium" placeholder="Contoh: koordinator-servis, audit-stok" />
                        @error('roleBaruNama')
                            <p class="text-xs text-up-red font-medium mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>
                    <p class="text-xs font-bold text-ink-200 mb-2.5">Pilih Hak Akses (Permission)</p>
                    <div class="space-y-4 max-h-96 overflow-y-auto pr-1">
                        @foreach($groupedPermissions as $modul => $items)
                            <div class="p-3.5 rounded-xl bg-white/[0.02] border border-white/5">
                                <div class="flex items-center justify-between mb-2.5 pb-2 border-b border-white/5">
                                    <span class="text-xs font-bold text-up-primary flex items-center gap-1.5">
                                        <span class="w-1.5 h-1.5 rounded-full bg-up-primary"></span>
                                        {{ $modul }}
                                    </span>
                                    <span class="text-[10px] text-ink-400">{{ count($items) }} hak akses</span>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    @foreach($items as $item)
                                        <label class="flex items-start gap-2.5 text-xs text-ink-200 cursor-pointer p-2.5 rounded-xl hover:bg-white/5 border border-white/5 transition-colors">
                                            <input type="checkbox" wire:model="roleBaruPermissions" value="{{ $item['name'] }}" class="accent-up-mint w-4 h-4 mt-0.5 rounded cursor-pointer shrink-0" />
                                            <div class="flex-1 min-w-0">
                                                <div class="font-semibold text-white leading-tight">{{ $item['label'] }}</div>
                                                <div class="text-[10px] text-ink-400 mt-1 leading-snug">{{ $item['deskripsi'] }}</div>
                                            </div>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="flex gap-3 pt-4 border-t border-white/5 mt-4">
                        <button wire:click="$set('showRoleModal', false)" class="flex-1 py-3 rounded-xl bg-white/5 text-ink-300 font-semibold text-xs cursor-pointer min-h-[44px]">Batal</button>
                        <button wire:click="saveRoleBaru" class="flex-1 py-3 rounded-xl bg-up-primary text-white font-bold text-xs cursor-pointer min-h-[44px]">Simpan Role</button>
                    </div>
                </div>
            </div>
        @endif
    @endif

    <!-- TAB: CABANG & GUDANG -->
    @if($activeTab === 'cabang')
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <!-- Cabang -->
            <x-prism.glass-card title="Cabang" subtitle="Lokasi toko fisik">
                <div class="space-y-2">
                    @foreach($cabangs as $c)
                        <div class="flex justify-between items-center py-2 border-b border-white/5 last:border-0">
                            <div>
                                <p class="text-xs font-bold text-white">{{ $c->nama }} <span class="text-ink-500 font-mono">({{ $c->kode }})</span></p>
                                <p class="text-[10px] text-ink-400">{{ $c->alamat ?? '-' }} · {{ $c->gudang_count }} gudang · {{ $c->users_count }} staff</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <button wire:click="openCabangModal({{ $c->id }})" class="text-[11px] text-up-primary hover:text-indigo-400 font-semibold cursor-pointer">Edit</button>
                                <button wire:click="hapusCabang({{ $c->id }})" wire:confirm="Yakin ingin menghapus/menonaktifkan cabang ini?" class="text-up-red hover:underline text-[11px] cursor-pointer">Hapus</button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-prism.glass-card>

            <!-- Gudang -->
            <x-prism.glass-card title="Gudang" subtitle="Lokasi penyimpanan stok">
                <div class="space-y-2">
                    @foreach($gudangs as $g)
                        <div class="flex justify-between items-center py-2 border-b border-white/5 last:border-0">
                            <div>
                                <div class="flex items-center gap-1.5">
                                    <p class="text-xs font-bold text-white">{{ $g->nama }} <span class="text-ink-500 font-mono">({{ $g->kode }})</span></p>
                                    @if($g->is_default)
                                        <span class="px-1.5 py-0.5 text-[9px] rounded bg-emerald-500/20 text-emerald-400 font-semibold border border-emerald-500/30">Default</span>
                                    @endif
                                </div>
                                <p class="text-[10px] text-ink-400">{{ $g->cabang?->nama }}</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <button wire:click="openGudangModal({{ $g->id }})" class="text-[11px] text-up-primary hover:text-indigo-400 font-semibold cursor-pointer">Edit</button>
                                @if($g->is_default)
                                    <span class="text-ink-600 text-[11px] cursor-not-allowed select-none" title="Gudang default tidak dapat dihapus">Hapus</span>
                                @else
                                    <button wire:click="hapusGudang({{ $g->id }})" wire:confirm="Hapus gudang ini? Seluruh stok fisik dan riwayat operasional akan dialihkan ke gudang default cabang." class="text-up-red hover:underline text-[11px] cursor-pointer">Hapus</button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-prism.glass-card>

            <!-- Rak Penyimpanan -->
            <x-prism.glass-card title="Rak Penyimpanan" subtitle="Lokasi bin & slot per gudang">
                <div class="space-y-2 max-h-[420px] overflow-y-auto pr-1">
                    @forelse($raks as $r)
                        <div class="flex justify-between items-center py-2 border-b border-white/5 last:border-0">
                            <div>
                                <p class="text-xs font-bold text-white">{{ $r->nama }} <span class="text-ink-500 font-mono">({{ $r->kode }})</span></p>
                                <p class="text-[10px] text-ink-400">
                                    {{ $r->gudang?->nama ?? 'Tanpa Gudang' }}
                                    @if($r->gudang?->cabang)
                                        <span class="text-ink-500">({{ $r->gudang->cabang->nama }})</span>
                                    @endif
                                    @if($r->zona)
                                        · Zona: <span class="font-mono text-ink-300">{{ $r->zona }}</span>
                                    @endif
                                </p>
                            </div>
                            <div class="flex items-center gap-2">
                                <button wire:click="openRakModal({{ $r->id }})" class="text-[11px] text-up-primary hover:text-indigo-400 font-semibold cursor-pointer">Edit</button>
                                <button wire:click="hapusRak({{ $r->id }})" wire:confirm="Yakin ingin menghapus rak ini?" class="text-up-red hover:underline text-[11px] cursor-pointer">Hapus</button>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-ink-400 italic py-3 text-center">Belum ada data rak penyimpanan</p>
                    @endforelse
                </div>
            </x-prism.glass-card>
        </div>
    @endif

    <!-- TAB: STRATEGI LOYALITAS [T-22] -->
    @if($activeTab === 'loyalitas')
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <x-prism.glass-card title="Strategi Loyalitas" subtitle="Rasio poin & diskon per tier — editable tanpa deploy (T-22)">
                <form wire:submit="simpanLoyalitas" class="space-y-4">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-ink-300 mb-1.5">Rasio Earn Poin (% dari transaksi)</label>
                            <input type="number" step="0.01" wire:model="loyalitasForm.poin_earn_persen" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium tabular-nums" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-300 mb-1.5">Rasio Redeem (1 poin = Rp ...)</label>
                            <input type="text" inputmode="numeric" x-format-number wire:model="loyalitasForm.poin_redeem_rupiah" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium tabular-nums" />
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-ink-300 mb-1.5">Diskon Silver (%)</label>
                            <input type="number" step="0.01" wire:model="loyalitasForm.diskon_silver" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium tabular-nums" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-300 mb-1.5">Diskon Gold (%)</label>
                            <input type="number" step="0.01" wire:model="loyalitasForm.diskon_gold" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium tabular-nums" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-300 mb-1.5">Diskon Platinum (%)</label>
                            <input type="number" step="0.01" wire:model="loyalitasForm.diskon_platinum" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium tabular-nums" />
                        </div>
                    </div>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-up-mint hover:opacity-90 text-ink-950 font-bold text-xs cursor-pointer">Simpan Strategi</button>
                </form>
                <p class="text-[10px] text-up-amber mt-3">⚠️ Perubahan <strong>non-retroaktif</strong> — hanya berlaku untuk transaksi baru, riwayat lama tidak berubah.</p>
            </x-prism.glass-card>

            <x-prism.glass-card title="Skema Komisi Default" subtitle="Fallback komisi reseller bila tidak ada skema custom per reseller">
                <div class="space-y-3">
                    @foreach($skemaKomisiForm as $i => $sk)
                        <div class="flex items-center gap-2 pb-2.5 border-b border-white/5 last:border-0 flex-wrap">
                            <div class="flex-1 min-w-[140px]">
                                <p class="text-xs font-bold text-white">{{ $sk['nama'] }}</p>
                                <p class="text-[10px] text-ink-400">{{ $sk['kategori'] ?: 'Semua kategori' }}</p>
                            </div>
                            <select wire:model="skemaKomisiForm.{{ $i }}.tipe" class="px-2 py-1.5 rounded-lg glass-input text-[11px] font-medium">
                                <option value="persen" class="bg-ink-900">%</option>
                                <option value="nominal" class="bg-ink-900">Rp</option>
                            </select>
                            <input type="number" step="0.01" min="0" wire:model="skemaKomisiForm.{{ $i }}.nilai" class="w-24 px-2 py-1.5 rounded-lg glass-input text-[11px] font-medium tabular-nums" />
                        </div>
                    @endforeach
                </div>
                <p class="text-[10px] text-ink-500 mt-3">Disimpan bersama strategi loyalitas (tombol "Simpan Strategi").</p>
            </x-prism.glass-card>
        </div>
    @endif

    <!-- TAB: KONFIGURASI PAJAK & PPN -->
    @if($activeTab === 'pajak')
        <div class="space-y-6">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Form Pengaturan Pajak -->
                <div class="lg:col-span-2 space-y-6">
                    <x-prism.glass-card title="Pengaturan Pajak Aplikasi" subtitle="Pilih apakah aplikasi memungut pajak (PPN/lainnya) atau beroperasi tanpa pajak">
                        <form wire:submit.prevent="simpanPajak" class="space-y-5">
                            <!-- Cakupan Konfigurasi -->
                            <div class="p-4 rounded-xl bg-white/[0.02] border border-white/5 space-y-2">
                                <label class="block text-xs font-semibold text-ink-300">Target Penerapan Konfigurasi</label>
                                <select wire:model.live="pajakForm.target" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium">
                                    <option value="global" class="bg-ink-900">🌐 Global (Berlaku untuk Semua Cabang)</option>
                                    @foreach($cabangs as $c)
                                        <option value="{{ $c->id }}" class="bg-ink-900">🏬 Cabang: {{ $c->nama }} ({{ $c->kode }})</option>
                                    @endforeach
                                </select>
                                <p class="text-[11px] text-ink-400">Pilih cabang tertentu bila ada cabang PKP (Pengusaha Kena Pajak) dan cabang non-PKP.</p>
                            </div>

                            <!-- Sakelar Status Pajak -->
                            <div class="p-4 rounded-xl {{ $pajakForm['enabled'] ? 'bg-up-primary/10 border-up-primary/30' : 'bg-white/[0.02] border-white/5' }} border transition-[background-color,border-color] duration-140">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <p class="text-sm font-bold text-white flex items-center gap-2">
                                            <span>Status Pajak:</span>
                                            @if($pajakForm['enabled'])
                                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-up-mint/20 text-up-mint border border-up-mint/30">AKTIF (DENGAN PAJAK)</span>
                                            @else
                                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-white/10 text-ink-300 border border-white/10">NONAKTIF (TANPA PAJAK)</span>
                                            @endif
                                        </p>
                                        <p class="text-xs text-ink-400 mt-1">
                                            {{ $pajakForm['enabled'] ? 'Aplikasi akan menghitung pajak secara otomatis pada POS Kasir & Transaksi Marketplace.' : 'Aplikasi berjalan murni tanpa pungutan pajak. Subtotal = Total bayar tanpa potongan/beban pajak.' }}
                                        </p>
                                    </div>
                                    <label class="relative inline-flex items-center cursor-pointer">
                                        <input type="checkbox" wire:model.live="pajakForm.enabled" class="sr-only peer">
                                        <div class="w-11 h-6 bg-white/20 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-[background-color,border-color,transform] after:duration-140 peer-checked:bg-up-mint"></div>
                                    </label>
                                </div>
                            </div>

                            <!-- Detail Parameter Pajak (Muncul saat Pajak Aktif) -->
                            @if($pajakForm['enabled'])
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
                                    <div>
                                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Nama / Label Pajak *</label>
                                        <input type="text" wire:model="pajakForm.nama" placeholder="Contoh: PPN, PB1, Pajak Resto" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium" />
                                        <p class="text-[10px] text-ink-400 mt-1">Nama ini dicetak di struk belanja kasir dan faktur penjualan.</p>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Tarif Pajak (%) *</label>
                                        <div class="relative">
                                            <input type="number" step="0.1" min="0" max="100" wire:model="pajakForm.percent" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium tabular-nums pr-8" />
                                            <span class="absolute right-3 top-2.5 text-xs text-ink-400 font-bold">%</span>
                                        </div>
                                        <p class="text-[10px] text-ink-400 mt-1">Standar Indonesia: 11% (atau 12% sesuai regulasi UU HPP).</p>
                                    </div>

                                    <div class="md:col-span-2">
                                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Sistem Perhitungan Pajak</label>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            <label class="p-3.5 rounded-xl border cursor-pointer transition-[background-color,border-color] duration-140 {{ $pajakForm['mode'] === 'exclusive' ? 'border-up-primary bg-up-primary/10' : 'border-white/5 bg-white/[0.02] hover:bg-white/5' }}">
                                                <input type="radio" wire:model="pajakForm.mode" value="exclusive" class="sr-only">
                                                <p class="text-xs font-bold text-white">Tax-Exclusive (Tambahan)</p>
                                                <p class="text-[11px] text-ink-400 mt-1">Harga katalog adalah DPP murni. Pajak ditambahkan di akhir kasir (Total = Harga + Pajak).</p>
                                            </label>

                                            <label class="p-3.5 rounded-xl border cursor-pointer transition-[background-color,border-color] duration-140 {{ $pajakForm['mode'] === 'inclusive' ? 'border-up-primary bg-up-primary/10' : 'border-white/5 bg-white/[0.02] hover:bg-white/5' }}">
                                                <input type="radio" wire:model="pajakForm.mode" value="inclusive" class="sr-only">
                                                <p class="text-xs font-bold text-white">Tax-Inclusive (Sudah Termasuk)</p>
                                                <p class="text-[11px] text-ink-400 mt-1">Harga katalog sudah termasuk pajak. Pajak dihitung mundur dari nilai bayar konsumen.</p>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            <div class="pt-4 border-t border-white/5 flex items-center justify-between">
                                <button type="submit" class="px-6 py-2.5 rounded-xl bg-up-mint hover:opacity-90 text-ink-950 font-bold text-xs cursor-pointer">
                                    Simpan Pengaturan Pajak
                                </button>
                                <span class="text-[11px] text-ink-400">Target: <strong class="text-white">{{ $pajakForm['target'] === 'global' ? 'Global (Semua Cabang)' : 'Cabang Tertentu' }}</strong></span>
                            </div>
                        </form>
                    </x-prism.glass-card>
                </div>

                <!-- Panel Simulasi & Panduan Akuntansi -->
                <div class="space-y-6">
                    <x-prism.glass-card title="Simulasi Perhitungan" subtitle="Contoh transaksi nominal Rp 100.000">
                        @php
                            $nominalSimulasi = 100000;
                            $tarifSimulasi = (float) ($pajakForm['percent'] ?? 11);
                            $isAktif = (bool) ($pajakForm['enabled'] ?? false);
                            $modeSimulasi = $pajakForm['mode'] ?? 'exclusive';

                            if (! $isAktif) {
                                $dppSim = $nominalSimulasi;
                                $pajakSim = 0;
                                $totalSim = $nominalSimulasi;
                            } elseif ($modeSimulasi === 'inclusive') {
                                $dppSim = round($nominalSimulasi / (1 + ($tarifSimulasi / 100)), 2);
                                $pajakSim = round($nominalSimulasi - $dppSim, 2);
                                $totalSim = $nominalSimulasi;
                            } else {
                                $dppSim = $nominalSimulasi;
                                $pajakSim = round($nominalSimulasi * ($tarifSimulasi / 100), 2);
                                $totalSim = $dppSim + $pajakSim;
                            }
                        @endphp
                        <div class="space-y-3 text-xs">
                            <div class="flex justify-between py-1.5 border-b border-white/5">
                                <span class="text-ink-400">Status Pajak</span>
                                <span class="font-bold {{ $isAktif ? 'text-up-mint' : 'text-ink-300' }}">
                                    {{ $isAktif ? 'Aktif ('.($pajakForm['nama'] ?? 'PPN').' '.$tarifSimulasi.'%)' : 'Nonaktif (Tanpa Pajak)' }}
                                </span>
                            </div>
                            <div class="flex justify-between py-1.5 border-b border-white/5">
                                <span class="text-ink-400">Dasar Pengenaan Pajak (DPP)</span>
                                <span class="font-bold text-white font-mono tabular-nums">Rp {{ number_format($dppSim, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between py-1.5 border-b border-white/5">
                                <span class="text-ink-400">Nilai {{ $pajakForm['nama'] ?? 'Pajak' }}</span>
                                <span class="font-bold {{ $pajakSim > 0 ? 'text-up-mint' : 'text-ink-400' }} font-mono tabular-nums">Rp {{ number_format($pajakSim, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between py-2 border-t border-white/10 font-bold text-sm">
                                <span class="text-white">Total Akhir Ditagih</span>
                                <span class="text-up-primary font-mono tabular-nums">Rp {{ number_format($totalSim, 0, ',', '.') }}</span>
                            </div>
                        </div>

                        <div class="mt-5 p-3 rounded-xl bg-white/[0.02] border border-white/5 text-[11px] space-y-1.5 text-ink-300">
                            <p class="font-bold text-white">Pembukuan Akuntansi:</p>
                            <p>• Pendapatan Penjualan: diakui sebesar <strong class="text-white">DPP</strong> (akun 410-01).</p>
                            <p>• Utang Pajak Keluaran: dialokasikan ke akun <strong class="text-up-mint">220-01</strong>.</p>
                            <p>• Jika nonaktif: 100% total transaksi dibukukan ke pendapatan tanpa pos utang pajak.</p>
                        </div>
                    </x-prism.glass-card>

                    <x-prism.glass-card title="Kepatuhan & Laporan" subtitle="Konektivitas dengan modul Akunting">
                        <p class="text-xs text-ink-300">
                            Seluruh rekonsiliasi PPN Keluaran & PPN Masukan dapat dipantau dan diekspor ke format e-Faktur di menu:
                        </p>
                        <a href="{{ route('laporan.pajak') }}" class="mt-3 inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white/5 hover:bg-white/10 text-up-primary font-bold text-xs transition-colors">
                            <span>Buka Laporan Pajak Bulanan →</span>
                        </a>
                    </x-prism.glass-card>
                </div>
            </div>
        </div>
    @endif

    <!-- TAB: QRIS TOKO & DINAMIS -->
    @if($activeTab === 'qris')
        <div class="space-y-6">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Col Span 2: Input & Parsing Form -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- Scope Cabang Selector Card -->
                    <x-prism.glass-card title="Cakupan Cabang Toko" subtitle="Pilih cabang spesifik atau buat konfigurasi global default">
                        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                            <div class="w-full sm:w-80">
                                <label class="block text-xs font-semibold text-ink-700 dark:text-ink-300 mb-1.5">Target Cabang</label>
                                <select wire:model.live="qrisForm.cabang_id" class="w-full px-3.5 py-2.5 rounded-xl glass-input text-xs font-bold bg-white dark:bg-ink-900 border border-ink-200 dark:border-white/10">
                                    <option value="">🌐 Global (Semua Cabang Toko)</option>
                                    @foreach($cabangs as $cb)
                                        <option value="{{ $cb->id }}">🏬 Cabang: {{ $cb->nama }} ({{ $cb->kode }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="text-xs text-ink-500 dark:text-ink-400">
                                <span>QRIS cabang spesifik akan diutamakan di kasir cabang terkait. Jika belum ada, sistem otomatis memakai QRIS Global.</span>
                            </div>
                        </div>
                    </x-prism.glass-card>

                    <!-- Upload & Parse Card -->
                    <x-prism.glass-card title="Unggah Foto QRIS Toko" subtitle="Unggah foto QRIS statis toko untuk didekode dan diurai otomatis oleh server">
                        <div class="space-y-4">
                            <!-- File Upload Area -->
                            <div>
                                <label for="qris-file-input" class="w-full px-5 py-6 rounded-2xl border-2 border-dashed border-ink-300 dark:border-white/15 hover:border-up-primary dark:hover:border-up-primary bg-ink-50/50 dark:bg-white/[0.02] text-center cursor-pointer transition flex flex-col items-center justify-center gap-2 group">
                                    <div class="w-12 h-12 rounded-2xl bg-up-primary/10 group-hover:bg-up-primary/20 text-up-primary flex items-center justify-center transition-colors">
                                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                    </div>
                                    <div class="text-center">
                                        <span class="text-sm font-bold text-ink-800 dark:text-white block group-hover:text-up-primary transition-colors">Pilih Berkas Foto / Tangkapan Layar QRIS Toko</span>
                                        <span class="text-xs text-ink-400 mt-0.5 block">Format JPG, PNG, atau WebP (Diproses & didekode otomatis di server via multi-pass GD)</span>
                                    </div>
                                </label>
                                <input
                                    type="file"
                                    id="qris-file-input"
                                    accept="image/*"
                                    wire:model="qrisImageFile"
                                    class="hidden"
                                />
                            </div>

                            <!-- Server Processing Spinner -->
                            <div wire:loading wire:target="qrisImageFile, scanImageViaServer" class="p-3.5 rounded-xl bg-up-primary/10 border border-up-primary/20 flex items-center gap-3 text-xs text-up-primary font-bold">
                                <svg class="animate-spin h-4 w-4 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span>Sedang mengunggah dan mendekode QRIS di server (multi-pass auto-orient & contrast)...</span>
                            </div>

                            <!-- Scanning Error Banner -->
                            @if($qrisScanError)
                                <div class="p-3.5 rounded-xl bg-up-red/10 border border-up-red/25 text-xs text-up-red font-medium flex items-start gap-2">
                                    <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>{{ $qrisScanError }}</span>
                                </div>
                            @endif

                            @if($qrisImageFile)
                                <div class="flex items-center justify-between p-3 rounded-xl bg-ink-100 dark:bg-white/5 border border-ink-200 dark:border-white/10 text-xs">
                                    <span class="text-ink-600 dark:text-ink-300">File terpilih: <strong class="text-ink-800 dark:text-white">{{ $qrisImageFile->getClientOriginalName() }}</strong></span>
                                    <button
                                        type="button"
                                        wire:click="scanImageViaServer"
                                        wire:loading.attr="disabled"
                                        class="px-3.5 py-1.5 rounded-lg bg-up-primary hover:bg-up-primary-dark text-white font-bold text-xs flex items-center gap-1.5 transition cursor-pointer shadow-sm"
                                    >
                                        <span wire:loading.remove wire:target="scanImageViaServer">⚡ Pindai Ulang via Server</span>
                                        <span wire:loading wire:target="scanImageViaServer" class="flex items-center gap-1">
                                            <svg class="animate-spin h-3.5 w-3.5" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                            Memindai...
                                        </span>
                                    </button>
                                </div>
                            @endif

                            <!-- Manual Payload Textarea -->
                            <div class="pt-2">
                                <label class="block text-xs font-semibold text-ink-700 dark:text-ink-300 mb-1.5 flex items-center justify-between">
                                    <span>Kode Payload EMVCo (Teks Mentah QRIS)</span>
                                    <span class="text-[10px] text-ink-400 font-normal">Diawali 000201...</span>
                                </label>
                                <textarea
                                    wire:model.live.debounce.500ms="qrisForm.payload_static"
                                    rows="3"
                                    class="w-full px-3.5 py-2.5 rounded-xl glass-input text-xs font-mono border border-ink-200 dark:border-white/10 break-all"
                                    placeholder="00020101021126610016ID.CO.QRIS.WWW..."
                                ></textarea>
                                <div class="mt-2 flex justify-end">
                                    <button
                                        type="button"
                                        wire:click="parseUploadedPayload"
                                        class="px-3.5 py-1.5 rounded-xl bg-white/10 hover:bg-white/15 text-xs font-bold text-ink-800 dark:text-ink-200 border border-ink-200 dark:border-white/10 transition cursor-pointer"
                                    >
                                        🔍 Uraikan Metadata Payload
                                    </button>
                                </div>
                            </div>
                        </div>
                    </x-prism.glass-card>

                    <!-- Extracted Metadata Card -->
                    <x-prism.glass-card title="Informasi Merchant QRIS" subtitle="Data hasil parsing yang akan tertera pada QR dinamis">
                        <div class="space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-ink-700 dark:text-ink-300 mb-1">Nama Merchant (Tag 59) *</label>
                                    <input
                                        type="text"
                                        wire:model="qrisForm.merchant_name"
                                        class="w-full px-3.5 py-2.5 rounded-xl glass-input text-xs font-bold"
                                        placeholder="Contoh: UTEPARTS STORE"
                                    />
                                    @error('qrisForm.merchant_name') <span class="text-[10px] text-up-red">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-ink-700 dark:text-ink-300 mb-1">Kota Merchant (Tag 60)</label>
                                    <input
                                        type="text"
                                        wire:model="qrisForm.merchant_city"
                                        class="w-full px-3.5 py-2.5 rounded-xl glass-input text-xs font-medium"
                                        placeholder="Contoh: JAKARTA"
                                    />
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-ink-700 dark:text-ink-300 mb-1">NMID (National Merchant ID)</label>
                                    <input
                                        type="text"
                                        wire:model="qrisForm.nmid"
                                        class="w-full px-3.5 py-2.5 rounded-xl glass-input text-xs font-mono"
                                        placeholder="ID102..."
                                    />
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-ink-700 dark:text-ink-300 mb-1">Kode Pos (Tag 61)</label>
                                    <input
                                        type="text"
                                        wire:model="qrisForm.postal_code"
                                        class="w-full px-3.5 py-2.5 rounded-xl glass-input text-xs font-mono"
                                        placeholder="12345"
                                    />
                                </div>
                            </div>

                            <div class="pt-2 border-t border-ink-200/80 dark:border-white/10 flex items-center justify-between">
                                <div>
                                    <span class="text-xs font-bold text-ink-900 dark:text-white block">Status Penggunaan</span>
                                    <span class="text-[11px] text-ink-500">Aktifkan agar metode QRIS kasir otomatis menampilkan QR ini</span>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" wire:model="qrisForm.is_active" class="sr-only peer">
                                    <div class="w-11 h-6 bg-ink-200 peer-focus:outline-none rounded-full peer dark:bg-white/10 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-up-mint"></div>
                                </label>
                            </div>
                        </div>
                    </x-prism.glass-card>
                </div>

                <!-- Col Span 1: Dynamic Preview & Webhook Helper -->
                <div class="space-y-6">
                    <!-- Live Dynamic QR Preview Card -->
                    <x-prism.glass-card title="Simulasi QR Dinamis Kasir" subtitle="Contoh QRIS yang digenerate dengan nominal Rp 50.000">
                        <div class="flex flex-col items-center justify-center p-4">
                            @if($qrisPreviewSvg)
                                <div class="p-3 bg-white rounded-2xl shadow-lg border border-ink-200 flex flex-col items-center">
                                    <div class="w-48 h-48 flex items-center justify-center">
                                        {!! $qrisPreviewSvg !!}
                                    </div>
                                    <div class="mt-2 text-center">
                                        <span class="text-[11px] font-black tracking-tight text-ink-900 block uppercase">
                                            {{ $qrisForm['merchant_name'] ?: 'MERCHANT TOKO' }}
                                        </span>
                                        <span class="text-xs font-extrabold text-up-primary tabular-nums block mt-0.5">
                                            Rp 50.000
                                        </span>
                                    </div>
                                </div>
                                <div class="mt-4 p-3 rounded-xl bg-up-mint/10 border border-up-mint/25 text-left text-xs text-up-mint space-y-1 w-full">
                                    <div class="font-bold flex items-center gap-1.5">
                                        <span>✅ Standar EMVCo / ASPI Siap</span>
                                    </div>
                                    <p class="text-[11px] text-ink-600 dark:text-ink-300">
                                        Saat kasir bertransaksi, sistem secara otomatis mengubah Tag 01 menjadi dinamis, mengisi Tag 54 dengan total tagihan riil belanja, dan meregenerasi checksum CRC16.
                                    </p>
                                </div>
                            @else
                                <div class="w-48 h-48 rounded-2xl border-2 border-dashed border-ink-200 dark:border-white/10 flex flex-col items-center justify-center text-ink-400 p-4 text-center">
                                    <svg class="w-10 h-10 mb-2 opacity-50" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                                    </svg>
                                    <span class="text-xs">Unggah QRIS atau masukkan kode payload untuk melihat pratinjau</span>
                                </div>
                            @endif
                        </div>
                    </x-prism.glass-card>

                    <!-- Webhook Notif Auto-Detect Helper -->
                    <x-prism.glass-card title="Otomasi Deteksi Lunas (Tanpa PG)" subtitle="Webhook masuk dari forwarder notifikasi m-Banking di HP toko">
                        <div class="space-y-3 text-xs text-ink-600 dark:text-ink-300">
                            <p>
                                Pasang aplikasi pengirim notifikasi ringan (contoh: <em>MacroDroid</em> / <em>Tasker</em> / <em>Notification Forwarder</em>) di HP Android toko kasir yang menerima push SMS / m-Banking bank/e-wallet Anda.
                            </p>

                            <div class="p-2.5 rounded-xl bg-black/5 dark:bg-white/5 border border-black/10 dark:border-white/10 space-y-1">
                                <span class="text-[10px] text-ink-400 uppercase tracking-wider font-bold block">Webhook URL (POST)</span>
                                <code class="text-[11px] font-mono text-up-primary select-all break-all block">{{ url('/api/webhook/qris-notif') }}</code>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-ink-700 dark:text-ink-300 mb-1">Secret Key Webhook (Opsional)</label>
                                <input
                                    type="text"
                                    wire:model="qrisForm.webhook_secret"
                                    class="w-full px-3 py-2 rounded-xl glass-input text-xs font-mono"
                                    placeholder="Token rahasia pencegah spam"
                                />
                                <span class="text-[10px] text-ink-400">Kirim di header <code class="font-mono">X-QRIS-Secret</code> atau field JSON <code class="font-mono">secret</code>.</span>
                            </div>

                            <div class="p-2.5 rounded-xl bg-ink-50 dark:bg-white/[0.02] border border-ink-200 dark:border-white/10 text-[11px] text-ink-500">
                                💡 Begitu notifikasi diterima HP, forwarder langsung menembak server. Kasir POS otomatis mendeteksi status "Lunas" secara real-time.
                            </div>

                            <!-- Indikator Status & Tes Simulasi Webhook -->
                            <div class="pt-2 border-t border-black/10 dark:border-white/10 space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        @if($qrisLastWebhook)
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold {{ ($qrisLastWebhook['status'] ?? '') === 'sukses' ? 'bg-up-mint/20 text-up-mint border border-up-mint/30' : 'bg-up-red/20 text-up-red border border-up-red/30' }}">
                                                <span class="w-1.5 h-1.5 rounded-full {{ ($qrisLastWebhook['status'] ?? '') === 'sukses' ? 'bg-up-mint animate-pulse' : 'bg-up-red' }}"></span>
                                                Terkoneksi: {{ ($qrisLastWebhook['status'] ?? '') === 'sukses' ? 'Rp '.number_format((float) ($qrisLastWebhook['nominal'] ?? 0), 0, ',', '.') : 'Gagal' }}
                                            </span>
                                            <span class="text-[10px] text-ink-400 font-mono">{{ $qrisLastWebhook['waktu'] ?? '' }}</span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold bg-ink-100 dark:bg-white/5 text-ink-400 border border-black/5 dark:border-white/5">
                                                <span class="w-1.5 h-1.5 rounded-full bg-ink-400"></span>
                                                Belum ada webhook masuk
                                            </span>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            wire:click="tesSimulasiWebhook(50000)"
                                            class="px-2.5 py-1 rounded-lg bg-up-primary hover:bg-up-primary-dark text-white text-[11px] font-bold transition flex items-center gap-1 shadow-sm cursor-pointer"
                                            title="Kirim simulasi data webhook nominal Rp 50.000"
                                        >
                                            <span>⚡ Tes Simulasi</span>
                                        </button>
                                        @if(!empty($qrisWebhookLogs))
                                            <button
                                                type="button"
                                                wire:click="hapusRiwayatWebhook"
                                                class="px-2 py-1 rounded-lg bg-ink-200/50 hover:bg-up-red/20 hover:text-up-red text-ink-600 dark:text-ink-400 text-[10px] font-medium transition cursor-pointer"
                                                title="Bersihkan riwayat log"
                                            >
                                                Hapus Log
                                            </button>
                                        @endif
                                    </div>
                                </div>

                                <!-- Riwayat Webhook Log List -->
                                @if(!empty($qrisWebhookLogs))
                                    <div class="space-y-1.5 max-h-48 overflow-y-auto pr-1">
                                        <span class="text-[10px] uppercase font-bold text-ink-400 tracking-wider block">Riwayat Panggilan Terakhir</span>
                                        @foreach($qrisWebhookLogs as $log)
                                            <div class="p-2 rounded-lg bg-black/5 dark:bg-white/[0.03] border border-black/5 dark:border-white/5 text-[11px] flex items-center justify-between gap-2">
                                                <div class="min-w-0 flex-1">
                                                    <div class="flex items-center gap-1.5">
                                                        <span class="font-bold {{ ($log['status'] ?? '') === 'sukses' ? 'text-up-mint' : 'text-up-red' }}">
                                                            {{ strtoupper($log['status'] ?? 'UNKNOWN') }}
                                                        </span>
                                                        @if(!empty($log['nominal']))
                                                            <span class="font-mono font-bold text-ink-800 dark:text-ink-100">
                                                                Rp {{ number_format((float) $log['nominal'], 0, ',', '.') }}
                                                            </span>
                                                        @endif
                                                        <span class="text-[10px] text-ink-400 truncate">({{ $log['title'] ?: 'Tanpa Judul' }})</span>
                                                    </div>
                                                    <p class="text-[10px] text-ink-400 truncate font-mono mt-0.5">{{ $log['raw'] ?? '-' }}</p>
                                                </div>
                                                <div class="text-right flex-shrink-0">
                                                    <span class="text-[9px] text-ink-400 block font-mono">{{ $log['waktu'] ?? '' }}</span>
                                                    <span class="text-[9px] text-ink-500 block font-mono">{{ $log['ip'] ?? '' }}</span>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    </x-prism.glass-card>
                </div>
            </div>
        </div>
    @endif

    <!-- TAB: PRINTER, STRUK & LABEL QR -->
    @if($activeTab === 'printer')
        <div class="space-y-6">
            @if(!$standalonePrinter)
            <!-- Sub-tab Navigasi Single Source of Truth Printer & Formats -->
            <div class="flex items-center gap-2 border-b border-black/10 dark:border-white/10 pb-3 overflow-x-auto scrollbar-none scroll-smooth touch-pan-x flex-nowrap w-full min-w-0 -mx-1 px-1 sm:mx-0 sm:px-0">
                <button
                    type="button"
                    wire:click="$set('printerSubTab', 'struk')"
                    class="flex-shrink-0 px-3.5 py-2.5 rounded-xl text-xs font-bold transition flex items-center gap-2 cursor-pointer {{ $printerSubTab === 'struk' ? 'bg-up-primary text-white shadow-md shadow-up-primary/25' : 'bg-black/5 dark:bg-white/5 text-ink-300 hover:bg-black/10 dark:hover:bg-white/10' }}"
                >
                    <span>🧾 Template Struk & Faktur</span>
                </button>
                <button
                    type="button"
                    wire:click="$set('printerSubTab', 'label')"
                    class="flex-shrink-0 px-3.5 py-2.5 rounded-xl text-xs font-bold transition flex items-center gap-2 cursor-pointer {{ $printerSubTab === 'label' ? 'bg-up-primary text-white shadow-md shadow-up-primary/25' : 'bg-black/5 dark:bg-white/5 text-ink-300 hover:bg-black/10 dark:hover:bg-white/10' }}"
                >
                    <span>🏷️ Label Barcode & QR SKU</span>
                </button>
                <button
                    type="button"
                    wire:click="$set('printerSubTab', 'wms_doc')"
                    class="flex-shrink-0 px-3.5 py-2.5 rounded-xl text-xs font-bold transition flex items-center gap-2 cursor-pointer {{ $printerSubTab === 'wms_doc' ? 'bg-up-primary text-white shadow-md shadow-up-primary/25' : 'bg-black/5 dark:bg-white/5 text-ink-300 hover:bg-black/10 dark:hover:bg-white/10' }}"
                >
                    <span>📦 Dokumen WMS (PO & GRN)</span>
                </button>
                <button
                    type="button"
                    wire:click="$set('printerSubTab', 'hr_slip')"
                    class="flex-shrink-0 px-3.5 py-2.5 rounded-xl text-xs font-bold transition flex items-center gap-2 cursor-pointer {{ $printerSubTab === 'hr_slip' ? 'bg-up-primary text-white shadow-md shadow-up-primary/25' : 'bg-black/5 dark:bg-white/5 text-ink-300 hover:bg-black/10 dark:hover:bg-white/10' }}"
                >
                    <span>💼 Slip Gaji HR & Payroll</span>
                </button>
                <button
                    type="button"
                    wire:click="$set('printerSubTab', 'laporan')"
                    class="flex-shrink-0 px-3.5 py-2.5 rounded-xl text-xs font-bold transition flex items-center gap-2 cursor-pointer {{ $printerSubTab === 'laporan' ? 'bg-up-primary text-white shadow-md shadow-up-primary/25' : 'bg-black/5 dark:bg-white/5 text-ink-300 hover:bg-black/10 dark:hover:bg-white/10' }}"
                >
                    <span>📊 Laporan Keuangan & Pajak</span>
                </button>
                <button
                    type="button"
                    wire:click="$set('printerSubTab', 'pengiriman')"
                    class="flex-shrink-0 px-3.5 py-2.5 rounded-xl text-xs font-bold transition flex items-center gap-2 cursor-pointer {{ $printerSubTab === 'pengiriman' ? 'bg-up-primary text-white shadow-md shadow-up-primary/25' : 'bg-black/5 dark:bg-white/5 text-ink-300 hover:bg-black/10 dark:hover:bg-white/10' }}"
                >
                    <span>🚚 Label Pengiriman Ekspedisi</span>
                </button>
            </div>

            @endif

            {{-- [AUDIT] Peta printer sekali, tampil di atas semua sub-tab format --}}
            @include('partials.peta-printer', ['detectedPrinters' => $detectedPrinters])

            @if($printerSubTab === 'struk')
                <!-- SUB-TAB 1: KUSTOMISASI TEMPLATE STRUK / FAKTUR KASIR -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                    <!-- Form Kustomisasi Struk -->
                    <div class="lg:col-span-7 space-y-6">
                        <x-prism.glass-card title="Pengaturan Template Struk & Faktur" subtitle="Kustomisasi identitas toko, rincian faktur, QR code retur garansi, dan ketentuan">
                            <form wire:submit.prevent="simpanTemplateStruk" class="space-y-5">
                                <!-- Preset desain -->
                                <div class="p-3.5 rounded-2xl bg-up-primary/[0.06] border border-up-primary/25 space-y-2.5">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div>
                                            <p class="text-xs font-bold text-white">Preset Desain Struk</p>
                                            <p class="text-[10px] text-ink-400">Pilih model → semua pengaturan terisi otomatis. Setelah itu boleh diedit lagi (mode <strong class="text-white">Adat</strong>).</p>
                                        </div>
                                        @if(($strukForm['preset'] ?? '') === 'adat')
                                            <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-up-amber/15 text-up-amber border border-up-amber/25">ADAT / KUSTOM</span>
                                        @endif
                                    </div>
                                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                                        @foreach($strukPresets as $presetKey => $presetItem)
                                            <button type="button" wire:click="terapkanPresetStruk('{{ $presetKey }}')"
                                                    class="p-2.5 rounded-xl border text-left cursor-pointer transition {{ ($strukForm['preset'] ?? '') === $presetKey ? 'border-up-mint bg-up-mint/10' : 'border-white/10 hover:border-white/25' }}">
                                                <span class="block text-[11px] font-bold text-white">{{ $presetItem['label'] }}</span>
                                                <span class="block text-[10px] text-ink-400 mt-0.5 leading-snug">{{ $presetItem['ket'] }}</span>
                                            </button>
                                        @endforeach
                                    </div>
                                    <p class="text-[10px] text-ink-400 mt-1">Desain cetak aktif: <strong class="text-white">{{ ucfirst($strukForm['design'] ?? 'klasik') }}</strong> — pratinjau di samping menyesuaikan.</p>
                                </div>

                                <!-- Bagian 1: Header Toko -->
                                <div class="space-y-3">
                                    <h4 class="text-xs font-bold text-white uppercase tracking-wider flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full bg-up-primary"></span>
                                        <span>Identitas & Header Struk Toko</span>
                                    </h4>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-xs font-semibold text-ink-300 mb-1">Nama Toko / Brand *</label>
                                            <input type="text" wire:model.live.debounce.300ms="strukForm.nama_toko" class="w-full px-3 py-2 rounded-xl glass-input text-xs font-bold text-white" placeholder="Contoh: UTEPARTS">
                                            @error('strukForm.nama_toko') <span class="text-[10px] text-up-red">{{ $message }}</span> @enderror
                                        </div>

                                        <div>
                                            <label class="block text-xs font-semibold text-ink-300 mb-1">Slogan / Sub-header</label>
                                            <input type="text" wire:model.live.debounce.300ms="strukForm.slogan" class="w-full px-3 py-2 rounded-xl glass-input text-xs text-white" placeholder="Contoh: Pusat Sparepart & Servis HP">
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-semibold text-ink-300 mb-1">Alamat Toko</label>
                                        <input type="text" wire:model.live.debounce.300ms="strukForm.alamat" class="w-full px-3 py-2 rounded-xl glass-input text-xs text-white" placeholder="Contoh: Jl. Veteran No. 12, Jakarta">
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-xs font-semibold text-ink-300 mb-1">No. Telepon / WhatsApp</label>
                                            <input type="text" wire:model.live.debounce.300ms="strukForm.telepon" class="w-full px-3 py-2 rounded-xl glass-input text-xs text-white" placeholder="Contoh: 0812-3456-7890">
                                        </div>

                                        <div>
                                            <label class="block text-xs font-semibold text-ink-300 mb-1">Website / Media Sosial</label>
                                            <input type="text" wire:model.live.debounce.300ms="strukForm.website_medsos" class="w-full px-3 py-2 rounded-xl glass-input text-xs text-white" placeholder="Contoh: www.uteparts.com / @uteparts">
                                        </div>
                                    </div>
                                </div>

                                <!-- Bagian 2: Konten & Informasi Struk -->
                                <div class="pt-4 border-t border-white/5 space-y-3">
                                    <h4 class="text-xs font-bold text-white uppercase tracking-wider flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full bg-up-mint"></span>
                                        <span>Komponen & Informasi Transaksi</span>
                                    </h4>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                                        <label class="flex items-center gap-2 p-2.5 rounded-xl border border-white/5 bg-white/[0.02] cursor-pointer hover:bg-white/5">
                                            <input type="checkbox" wire:model.live="strukForm.show_cabang" class="rounded border-white/20 text-up-primary focus:ring-up-primary/30">
                                            <span class="text-ink-200">Tampilkan Nama Cabang</span>
                                        </label>

                                        <label class="flex items-center gap-2 p-2.5 rounded-xl border border-white/5 bg-white/[0.02] cursor-pointer hover:bg-white/5">
                                            <input type="checkbox" wire:model.live="strukForm.show_waktu" class="rounded border-white/20 text-up-primary focus:ring-up-primary/30">
                                            <span class="text-ink-200">Tampilkan Tanggal & Waktu</span>
                                        </label>

                                        <label class="flex items-center gap-2 p-2.5 rounded-xl border border-white/5 bg-white/[0.02] cursor-pointer hover:bg-white/5">
                                            <input type="checkbox" wire:model.live="strukForm.show_kasir" class="rounded border-white/20 text-up-primary focus:ring-up-primary/30">
                                            <span class="text-ink-200">Tampilkan Nama Kasir</span>
                                        </label>

                                        <label class="flex items-center gap-2 p-2.5 rounded-xl border border-white/5 bg-white/[0.02] cursor-pointer hover:bg-white/5">
                                            <input type="checkbox" wire:model.live="strukForm.show_pelanggan" class="rounded border-white/20 text-up-primary focus:ring-up-primary/30">
                                            <span class="text-ink-200">Tampilkan Nama Pelanggan</span>
                                        </label>

                                        <label class="flex items-center gap-2 p-2.5 rounded-xl border border-white/5 bg-white/[0.02] cursor-pointer hover:bg-white/5 sm:col-span-2">
                                            <input type="checkbox" wire:model.live="strukForm.show_subtotal_breakdown" class="rounded border-white/20 text-up-primary focus:ring-up-primary/30">
                                            <span class="text-ink-200">Pisahkan Subtotal Jasa & Sparepart (Bila Ada)</span>
                                        </label>
                                    </div>
                                </div>

                                <!-- Bagian 3: QR Code Faktur Retur & Garansi (Anti-Fraud) -->
                                <div class="pt-4 border-t border-white/5 space-y-3">
                                    <div class="flex items-center justify-between">
                                        <h4 class="text-xs font-bold text-white uppercase tracking-wider flex items-center gap-2">
                                            <span class="w-2 h-2 rounded-full bg-up-red"></span>
                                            <span>QR Code Faktur Retur & Garansi Anti-Fraud</span>
                                        </h4>
                                        <span class="px-2 py-0.5 rounded-full bg-up-primary/20 text-up-primary font-bold text-[10px]">Fitur Retur Instan</span>
                                    </div>

                                    <div class="p-3.5 rounded-2xl bg-up-primary/10 border border-up-primary/20 space-y-2">
                                        <label class="flex items-center gap-2 cursor-pointer">
                                            <input type="checkbox" wire:model.live="strukForm.show_qr_retur" class="rounded border-white/20 text-up-primary focus:ring-up-primary/30">
                                            <span class="text-xs font-bold text-white">Cetak QR Code Nomor Faktur pada Struk</span>
                                        </label>
                                        <p class="text-[11px] text-ink-300">
                                            Memudahkan pemindaian struk menggunakan kamera atau scanner barcode di halaman Retur Konsumen untuk verifikasi instan riwayat transaksi & nomor seri barang.
                                        </p>
                                    </div>

                                    @if($strukForm['show_qr_retur'] ?? true)
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                                            <div>
                                                <label class="block text-xs font-semibold text-ink-300 mb-1">Teks Petunjuk di Bawah QR</label>
                                                <input type="text" wire:model.live.debounce.300ms="strukForm.qr_caption" class="w-full px-3 py-2 rounded-xl glass-input text-xs text-white" placeholder="Contoh: Scan QR ini untuk retur & klaim garansi">
                                            </div>

                                            <div>
                                                <label class="block text-xs font-semibold text-ink-300 mb-1">Ukuran QR Code (modul)</label>
                                                <select wire:model.live="strukForm.qr_size" class="w-full px-3 py-2 rounded-xl glass-input text-xs text-white bg-ink-900">
                                                    <option value="3">Kecil (3) — ~36px</option>
                                                    <option value="4">Sedang (4) — ~48px, direkomendasikan</option>
                                                    <option value="5">Besar (5) — ~60px</option>
                                                </select>
                                                <p class="text-[11px] text-ink-300 mt-1">Ukuran modul printer. Pilih lebih besar bila QR kurang terbaca.</p>
                                            </div>
                                        </div>
                                    @endif
                                </div>

                                <!-- Bagian 4: Ketentuan Garansi, Retur & Footer -->
                                <div class="pt-4 border-t border-white/5 space-y-3">
                                    <h4 class="text-xs font-bold text-white uppercase tracking-wider flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full bg-up-amber"></span>
                                        <span>Ketentuan Garansi, Retur & Footer</span>
                                    </h4>

                                    <div>
                                        <label class="block text-xs font-semibold text-ink-300 mb-1">Ucapan Penutup / Terima Kasih *</label>
                                        <input type="text" wire:model.live.debounce.300ms="strukForm.footer_text" class="w-full px-3 py-2 rounded-xl glass-input text-xs text-white" placeholder="Contoh: Terima kasih atas kunjungan Anda!">
                                    </div>

                                    <div>
                                        <label class="block text-xs font-semibold text-ink-300 mb-1">Kebijakan Retur & Garansi Konsumen</label>
                                        <textarea wire:model.live.debounce.300ms="strukForm.kebijakan_retur" rows="2" class="w-full px-3 py-2 rounded-xl glass-input text-xs text-white" placeholder="Contoh: Maksimal retur/garansi 3 hari sejak tanggal pembelian dengan membawa struk ber-QR ini."></textarea>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-semibold text-ink-300 mb-1">Catatan Kaki Tambahan</label>
                                        <input type="text" wire:model.live.debounce.300ms="strukForm.catatan_kaki" class="w-full px-3 py-2 rounded-xl glass-input text-xs text-white" placeholder="Contoh: Segel garansi toko wajib utuh & unit tidak cacat fisik.">
                                    </div>
                                </div>

                                <!-- Bagian 5: Format Kertas Default -->
                                <div class="pt-4 border-t border-white/5 space-y-3">
                                    <label class="block text-xs font-semibold text-ink-300 mb-1">Format Kertas Default Transaksi</label>
                                    <div class="grid grid-cols-2 gap-2">
                                        <label class="p-3 rounded-xl border cursor-pointer transition-colors {{ ($strukForm['default_width'] ?? '') === '80mm' ? 'border-up-primary bg-up-primary/10' : 'border-white/5 bg-white/[0.02] hover:bg-white/5' }}">
                                            <input type="radio" wire:model.live="strukForm.default_width" value="80mm" class="sr-only">
                                            <p class="text-xs font-bold text-white">🖨️ Struk 80mm</p>
                                            <p class="text-[10px] text-ink-400 mt-0.5">Lebar & lengkap</p>
                                        </label>
                                        <label class="p-3 rounded-xl border cursor-pointer transition-colors {{ ($strukForm['default_width'] ?? '') === '58mm' ? 'border-up-primary bg-up-primary/10' : 'border-white/5 bg-white/[0.02] hover:bg-white/5' }}">
                                            <input type="radio" wire:model.live="strukForm.default_width" value="58mm" class="sr-only">
                                            <p class="text-xs font-bold text-white">🧾 Struk 58mm</p>
                                            <p class="text-[10px] text-ink-400 mt-0.5">Printer mini / Bluetooth</p>
                                        </label>
                                    </div>
                                    <p class="text-[10px] text-ink-400">Lebar kertas sudah ikut preset di atas — ubah di sini hanya kalau perlu. Faktur A4 bukan format printer termal.</p>
                                </div>

                                @include('partials.printer-hardware-section', ['form' => 'strukForm', 'label' => 'Struk & Faktur POS'])

                                <div class="pt-4 border-t border-white/5 flex items-center justify-between">
                                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-up-mint hover:opacity-90 text-ink-950 font-bold text-xs cursor-pointer shadow-md shadow-up-mint/20">
                                        Simpan Kustomisasi Template Struk
                                    </button>
                                    <span class="text-[11px] text-ink-400">Format aktif: <strong class="text-white">{{ strtoupper($strukForm['default_width'] ?? '80MM') }}</strong></span>
                                </div>
                            </form>
                        </x-prism.glass-card>
                    </div>

                    <!-- Live Pratinjau Interaktif Struk Thermal -->
                    <div class="lg:col-span-5 space-y-4">
                        <x-prism.glass-card title="Pratinjau Struk Thermal Live" subtitle="Hasil cetak fisik sesuai kustomisasi template Anda">
                            <div class="flex flex-col items-center justify-center p-4 sm:p-6 bg-ink-950/40 rounded-2xl border border-white/5">
                                <!-- Kertas Struk Simulasi -->
                                <div
                                    class="bg-white text-black rounded-xl font-mono text-[10px] shadow-2xl space-y-1.5 border border-gray-300 transition-all duration-200 select-text"
                                    style="width: {{ ($strukForm['default_width'] ?? '') === '58mm' ? '216px' : '302px' }}; max-width: 100%; padding: {{ ($strukForm['default_width'] ?? '') === '58mm' ? '8px 10px' : '12px 14px' }}; margin: 0 auto; line-height: 1.25;"
                                >
                                    <!-- Header Toko (Centered) -->
                                    <div class="text-center pb-0.5 space-y-0.5">
                                        <h3 class="{{ in_array(($strukForm['design'] ?? 'klasik'), ['ringkas', 'padat', 'minimalis'], true) ? 'text-xs' : 'text-sm' }} font-black tracking-wider text-gray-900 uppercase">{{ $strukForm['nama_toko'] ?: 'UTEParts' }}</h3>
                                        <p class="text-[9px] text-gray-700 font-semibold uppercase">{{ $strukForm['slogan'] ?: 'SPAREPARTS/ACCESORIES/SERVICE' }}</p>
                                        @if(!empty($strukForm['alamat']))
                                            <p class="text-[8px] text-gray-600 leading-tight">{{ $strukForm['alamat'] }}</p>
                                        @endif
                                        @if(!empty($strukForm['telepon']))
                                            <p class="text-[8.5px] text-gray-700">Telp/WA: {{ $strukForm['telepon'] }}</p>
                                        @endif
                                        @if($strukForm['show_cabang'] ?? false)
                                            <p class="text-[8.5px] text-gray-800 font-semibold">Cabang Pusat - Sukabumi</p>
                                        @endif
                                    </div>

                                    <!-- 2-COL: QR (Left) + URL/Date/Warranty (Right) -->
                                    <div class="flex flex-row items-center justify-between gap-2 py-1">
                                        @if($strukForm['show_qr_retur'] ?? true)
                                            <div class="shrink-0 flex items-center justify-center">
                                                {!! app(\App\Modules\Wms\Services\QrCodeService::class)->generateSvg('TRX-C01-20261113-0016', 68, 0) !!}
                                            </div>
                                        @endif
                                        <div class="flex-1 text-left text-[8.5px] leading-tight space-y-0.5">
                                            <div class="font-bold text-gray-900">{{ $strukForm['website_medsos'] ?: 'www.uteparts.id' }}</div>
                                            @if($strukForm['show_waktu'] ?? true)
                                                <div class="text-gray-700">{{ now()->format('d/m/Y H:i') }}</div>
                                            @endif
                                            <div class="text-[8px] text-gray-500 leading-snug">{{ $strukForm['qr_caption'] ?: 'Scan QR ini untuk retur & klaim garansi' }}</div>
                                        </div>
                                    </div>

                                    <div class="border-t border-dashed border-gray-400 my-1"></div>

                                    <!-- Meta Transaksi (Left-Right) -->
                                    <div class="text-[9px] space-y-0.5 leading-tight">
                                        <div class="flex justify-between">
                                            <span class="text-gray-600">No. TRX:</span>
                                            <span class="font-bold text-gray-900">TRX-C01-20261113-0016</span>
                                        </div>
                                        @if($strukForm['show_kasir'] ?? true)
                                            <div class="flex justify-between">
                                                <span class="text-gray-600">Kasir:</span>
                                                <span class="text-gray-900">{{ auth()->user()?->name ?? 'Super Admin UteParts' }}</span>
                                            </div>
                                        @endif
                                        @if($strukForm['show_pelanggan'] ?? true)
                                            <div class="flex justify-between">
                                                <span class="text-gray-600">Pelanggan:</span>
                                                <span class="text-gray-900 font-medium">Umum</span>
                                            </div>
                                        @endif
                                    </div>

                                    <!-- Sampel Item (Inline Strikethrough Discount) -->
                                    <div class="space-y-1.5 my-1 text-[9px]">
                                        <div>
                                            <div class="font-bold text-gray-900 text-[9.5px] leading-snug break-words">LCD+TS VIVO (Y20/Y21/Y22/Y33S/Y35) BLACK OG SUPER</div>
                                            <div class="flex justify-between items-baseline text-[9px] mt-0.5 gap-1">
                                                <span class="flex-1 min-w-0">
                                                    1 PCS x <span class="line-through text-gray-400 mr-1" style="text-decoration: line-through;">Rp 125.000</span>
                                                    <span class="font-bold text-gray-900">Rp 110.000</span>
                                                </span>
                                                <span class="font-bold text-gray-900 text-right whitespace-nowrap shrink-0 tabular-nums">110.000</span>
                                            </div>
                                        </div>
                                    </div>

                                    @if($strukForm['show_subtotal_breakdown'] ?? false)
                                        <div class="text-[9px] space-y-0.5 text-gray-600">
                                            <div class="flex justify-between gap-1">
                                                <span>Subtotal Retail:</span>
                                                <span class="whitespace-nowrap shrink-0">Rp 125.000</span>
                                            </div>
                                            <div class="flex justify-between gap-1">
                                                <span>Pot Mitra:</span>
                                                <span class="text-red-600 whitespace-nowrap shrink-0">-Rp 15.000</span>
                                            </div>
                                        </div>
                                    @endif

                                    <!-- Total & Bayar -->
                                    <div class="space-y-0.5 text-[9px] leading-tight">
                                        <div class="flex justify-between gap-1">
                                            <span class="text-gray-600">Subtotal:</span>
                                            <span class="whitespace-nowrap shrink-0">Rp 110.000</span>
                                        </div>
                                        <div class="flex justify-between items-baseline font-black text-xs text-gray-950 py-0.5 gap-1">
                                            <span>TOTAL:</span>
                                            <span class="text-[13px] whitespace-nowrap shrink-0">Rp 110.000</span>
                                        </div>
                                        <div class="flex justify-between text-gray-800 gap-1">
                                            <span class="text-gray-600">BAYAR (TUNAI):</span>
                                            <span class="font-bold whitespace-nowrap shrink-0">Rp 110.000</span>
                                        </div>
                                        <div class="flex justify-between text-gray-800 gap-1">
                                            <span class="text-gray-600">KEMBALI:</span>
                                            <span class="font-bold whitespace-nowrap shrink-0">Rp 0</span>
                                        </div>
                                        <div class="flex justify-between text-gray-600 gap-1">
                                            <span>Sisa Saldo Poin:</span>
                                            <span class="whitespace-nowrap shrink-0">0 pts</span>
                                        </div>
                                    </div>

                                    <div class="border-t border-dashed border-gray-400 my-1"></div>

                                    <!-- Footer & Ketentuan (Centered) -->
                                    <div class="text-center text-[8.5px] text-gray-600 space-y-0.5 pt-0.5 leading-tight">
                                        <p class="font-bold text-gray-900">Garansi: 3 Hari Toko (s/d 16/11/2026)</p>
                                        <p class="font-medium text-gray-700">{{ $strukForm['footer_text'] ?: 'Terima kasih atas kunjungan Anda!' }}</p>
                                        @if(in_array(($strukForm['design'] ?? 'klasik'), ['standar', 'premium'], true))
                                            <p class="text-[8px] text-gray-500">{{ $strukForm['kebijakan_retur'] ?: 'Segel toko wajib utuh & fisik barang tidak cacat.' }}</p>
                                        @endif
                                        @if(($strukForm['design'] ?? 'klasik') === 'premium' && !empty($strukForm['catatan_kaki']))
                                            <p class="text-[8px] text-gray-400">{{ $strukForm['catatan_kaki'] }}</p>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </x-prism.glass-card>
                    </div>
                </div>
            @elseif($printerSubTab === 'label')
                <!-- SUB-TAB 2: LABEL BARCODE & QR MASTER PRODUK -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                    <!-- Form Pengaturan -->
                    <div class="lg:col-span-7 space-y-6">
                        <x-prism.glass-card title="Pengaturan Label QR & Barcode Produk" subtitle="Konfigurasi dimensi label thermal roll dan margin custom">
                            <form wire:submit.prevent="simpanPengaturanPrinter" class="space-y-5">
                                <!-- Preset Ukuran -->
                                <div>
                                    <label class="block text-xs font-semibold text-ink-300 mb-1.5">Preset Ukuran Label Produk</label>
                                    <select wire:model.live="printerForm.label_preset" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium">
                                        <option value="33x15">🏷️ 33mm × 15mm (Default Rekomendasi)</option>
                                        <option value="40x20">🏷️ 40mm × 20mm (Sedang)</option>
                                        <option value="50x30">🏷️ 50mm × 30mm (Besar)</option>
                                        <option value="58x40">🏷️ 58mm × 40mm (Ekstra Besar)</option>
                                        <option value="custom">⚙️ Custom (Atur Manual)</option>
                                    </select>
                                    <p class="text-[11px] text-ink-400 mt-1">Default preset 33mm × 15mm adalah standar label rak dan sparepart HP.</p>
                                </div>

                                <!-- Dimensi Label (Width & Height) -->
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-semibold text-ink-300 mb-1">Lebar Label (mm)</label>
                                        <input type="number" step="0.5" wire:model.live="printerForm.label_width" class="w-full px-3 py-2 rounded-xl glass-input text-xs font-mono">
                                        @error('printerForm.label_width') <span class="text-[10px] text-up-red">{{ $message }}</span> @enderror
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-ink-300 mb-1">Tinggi Label (mm)</label>
                                        <input type="number" step="0.5" wire:model.live="printerForm.label_height" class="w-full px-3 py-2 rounded-xl glass-input text-xs font-mono">
                                        @error('printerForm.label_height') <span class="text-[10px] text-up-red">{{ $message }}</span> @enderror
                                    </div>
                                </div>

                                <!-- Margin Custom -->
                                <div>
                                    <label class="block text-xs font-semibold text-ink-300 mb-2">Margin & Padding Kertas Label (mm)</label>
                                    <div class="grid grid-cols-4 gap-2">
                                        <div>
                                            <span class="block text-[10px] text-ink-400 mb-1">Atas</span>
                                            <input type="number" step="0.5" wire:model.live="printerForm.label_margin_top" class="w-full px-2.5 py-1.5 rounded-lg glass-input text-xs font-mono text-center">
                                        </div>
                                        <div>
                                            <span class="block text-[10px] text-ink-400 mb-1">Bawah</span>
                                            <input type="number" step="0.5" wire:model.live="printerForm.label_margin_bottom" class="w-full px-2.5 py-1.5 rounded-lg glass-input text-xs font-mono text-center">
                                        </div>
                                        <div>
                                            <span class="block text-[10px] text-ink-400 mb-1">Kiri</span>
                                            <input type="number" step="0.5" wire:model.live="printerForm.label_margin_left" class="w-full px-2.5 py-1.5 rounded-lg glass-input text-xs font-mono text-center">
                                        </div>
                                        <div>
                                            <span class="block text-[10px] text-ink-400 mb-1">Kanan</span>
                                            <input type="number" step="0.5" wire:model.live="printerForm.label_margin_right" class="w-full px-2.5 py-1.5 rounded-lg glass-input text-xs font-mono text-center">
                                        </div>
                                    </div>
                                </div>

                                <!-- Opsi Tampilan Label -->
                                <div class="space-y-2 pt-2 border-t border-white/5">
                                    <label class="block text-xs font-semibold text-ink-300 mb-1">Konten Label QR</label>
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                        <label class="flex items-center gap-2 p-2.5 rounded-xl border border-white/5 bg-white/[0.02] cursor-pointer hover:bg-white/5">
                                            <input type="checkbox" wire:model.live="printerForm.label_show_brand" class="rounded border-white/20 text-up-primary focus:ring-up-primary/30">
                                            <span class="text-xs text-ink-200">Brand Toko</span>
                                        </label>
                                        <label class="flex items-center gap-2 p-2.5 rounded-xl border border-white/5 bg-white/[0.02] cursor-pointer hover:bg-white/5">
                                            <input type="checkbox" wire:model.live="printerForm.label_show_price" class="rounded border-white/20 text-up-primary focus:ring-up-primary/30">
                                            <span class="text-xs text-ink-200">Harga Jual</span>
                                        </label>
                                        <label class="flex items-center gap-2 p-2.5 rounded-xl border border-white/5 bg-white/[0.02] cursor-pointer hover:bg-white/5">
                                            <input type="checkbox" wire:model.live="printerForm.label_show_sku" class="rounded border-white/20 text-up-primary focus:ring-up-primary/30">
                                            <span class="text-xs text-ink-200">Teks SKU</span>
                                        </label>
                                    </div>
                                </div>

                                <div class="pt-4 border-t border-white/5 flex items-center justify-between">
                                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-up-mint hover:opacity-90 text-ink-950 font-bold text-xs cursor-pointer shadow-md shadow-up-mint/20">
                                        Simpan Pengaturan Label QR
                                    </button>
                                    <span class="text-[11px] text-ink-400">Preset: <strong class="text-white">{{ $printerForm['label_width'] }}mm × {{ $printerForm['label_height'] }}mm</strong></span>
                                </div>
                                @include('partials.printer-hardware-section', ['form' => 'printerForm', 'label' => 'Label Barcode & QR SKU'])
                            </form>
                        </x-prism.glass-card>

                        <x-prism.glass-card title="Label Stiker Barang Retur" subtitle="Label otomatis saat retur, QR detail publik (bisa dibagikan ke supplier)">
                            <form wire:submit.prevent="simpanPengaturanPrinter" class="space-y-4">
                                <div>
                                    <label class="block text-xs font-semibold text-ink-300 mb-1.5">Ukuran Label Retur</label>
                                    <select wire:model.live="printerForm.retur_label_preset" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium">
                                        <option value="33x15">🏷️ 33mm × 15mm (Default)</option>
                                        <option value="40x20">🏷️ 40mm × 20mm</option>
                                        <option value="50x30">🏷️ 50mm × 30mm</option>
                                        <option value="58x40">🏷️ 58mm × 40mm</option>
                                        <option value="custom">⚙️ Custom</option>
                                    </select>
                                </div>
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-semibold text-ink-300 mb-1">Lebar (mm)</label>
                                        <input type="number" step="0.5" wire:model.live="printerForm.retur_label_width" class="w-full px-3 py-2 rounded-xl glass-input text-xs font-mono">
                                        @error('printerForm.retur_label_width') <span class="text-[10px] text-up-red">{{ $message }}</span> @enderror
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-ink-300 mb-1">Tinggi (mm)</label>
                                        <input type="number" step="0.5" wire:model.live="printerForm.retur_label_height" class="w-full px-3 py-2 rounded-xl glass-input text-xs font-mono">
                                        @error('printerForm.retur_label_height') <span class="text-[10px] text-up-red">{{ $message }}</span> @enderror
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-semibold text-ink-300 mb-1">Jumlah Copy</label>
                                        <input type="number" min="1" max="20" wire:model.live="printerForm.retur_label_copies" class="w-full px-3 py-2 rounded-xl glass-input text-xs font-mono">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-ink-300 mb-1">Base URL Detail Publik</label>
                                        <input type="url" wire:model.live="printerForm.retur_label_public_url" class="w-full px-3 py-2 rounded-xl glass-input text-xs" placeholder="https://uteparts.id">
                                        @error('printerForm.retur_label_public_url') <span class="text-[10px] text-up-red">{{ $message }}</span> @enderror
                                    </div>
                                </div>
                                <div class="space-y-2">
                                    <label class="flex items-center gap-2 p-2.5 rounded-xl border border-white/5 bg-white/[0.02] cursor-pointer">
                                        <input type="checkbox" wire:model.live="printerForm.retur_label_auto_print" class="rounded border-white/20 text-up-primary">
                                        <span class="text-xs text-ink-200">Auto-print label saat retur disimpan</span>
                                    </label>
                                    <label class="flex items-center gap-2 p-2.5 rounded-xl border border-white/5 bg-white/[0.02] cursor-pointer">
                                        <input type="checkbox" wire:model.live="printerForm.retur_label_show_customer" class="rounded border-white/20 text-up-primary">
                                        <span class="text-xs text-ink-200">Tampilkan nomor telepon pelanggan di detail publik</span>
                                    </label>
                                    <label class="flex items-center gap-2 p-2.5 rounded-xl border border-white/5 bg-white/[0.02] cursor-pointer">
                                        <input type="checkbox" wire:model.live="printerForm.retur_label_show_photos" class="rounded border-white/20 text-up-primary">
                                        <span class="text-xs text-ink-200">Tampilkan foto bukti di detail publik</span>
                                    </label>
                                    <label class="flex items-center gap-2 p-2.5 rounded-xl border border-white/5 bg-white/[0.02] cursor-pointer">
                                        <input type="checkbox" wire:model.live="printerForm.retur_label_show_audit" class="rounded border-white/20 text-up-primary">
                                        <span class="text-xs text-ink-200">Tampilkan riwayat audit di detail publik</span>
                                    </label>
                                </div>
                                <p class="text-[10px] text-ink-400">QR pada label mengarah ke halaman detail berisi seluruh rincian barang, foto, dan audit. Gunakan Base URL cloud agar bisa diakses supplier.</p>
                                <button type="submit" class="px-5 py-2.5 rounded-xl bg-up-mint hover:opacity-90 text-ink-950 font-bold text-xs cursor-pointer">Simpan Pengaturan Label Retur</button>
                            </form>
                        </x-prism.glass-card>
                    </div>

                    <!-- Live Preview Interaktif Label -->
                    <div class="lg:col-span-5 space-y-6">
                        <x-prism.glass-card title="Simulasi Tampilan Label QR" subtitle="Ukuran proporsional: {{ $printerForm['label_width'] }}mm × {{ $printerForm['label_height'] }}mm">
                            <div class="flex flex-col items-center justify-center p-6 bg-ink-950/40 rounded-2xl border border-white/5">
                                <!-- Container Simulasi Label Fisik -->
                                <div
                                    class="bg-white text-black rounded shadow-lg overflow-hidden border border-gray-300 flex items-center transition-all duration-200"
                                    style="
                                        width: {{ min(360, max(180, (float)$printerForm['label_width'] * 7)) }}px;
                                        height: {{ min(180, max(85, (float)$printerForm['label_height'] * 7)) }}px;
                                        padding-top: {{ (float)$printerForm['label_margin_top'] * 2.5 }}px;
                                        padding-bottom: {{ (float)$printerForm['label_margin_bottom'] * 2.5 }}px;
                                        padding-left: {{ (float)$printerForm['label_margin_left'] * 2.5 }}px;
                                        padding-right: {{ (float)$printerForm['label_margin_right'] * 2.5 }}px;
                                    "
                                >
                                    <!-- Sisi Kiri: QR Code -->
                                    <div class="shrink-0 flex items-center justify-center bg-gray-50 border border-gray-200 rounded p-1" style="width: {{ min(80, max(45, (float)$printerForm['label_height'] * 5)) }}px; height: {{ min(80, max(45, (float)$printerForm['label_height'] * 5)) }}px;">
                                        {!! app(\App\Modules\Wms\Services\QrCodeService::class)->generateSvg('UTP-DEMO-001', 70, 0) !!}
                                    </div>

                                    <!-- Sisi Kanan: Detail Produk -->
                                    <div class="ml-2.5 min-w-0 flex-1 flex flex-col justify-center font-sans leading-tight">
                                        @if($printerForm['label_show_brand'])
                                            <span class="text-[9px] font-black uppercase tracking-wider text-indigo-700 truncate">{{ $strukForm['nama_toko'] ?: 'UTEPARTS' }}</span>
                                        @endif
                                        <span class="text-[10px] font-bold text-gray-900 line-clamp-2 mt-0.5">LCD Touchscreen iPhone 13 Pro Max</span>
                                        @if($printerForm['label_show_sku'])
                                            <span class="text-[8px] font-mono font-semibold text-gray-600 mt-0.5 truncate">SKU: LCD-IP13PM-OLED</span>
                                        @endif
                                        @if($printerForm['label_show_price'])
                                            <span class="text-[10px] font-black text-emerald-700 mt-1">Rp 1.450.000</span>
                                        @endif
                                    </div>
                                </div>
                                <span class="text-[11px] text-ink-400 mt-3 font-mono">Skala pratinjau ~7x layar</span>
                            </div>

                            <div class="mt-4 p-3 rounded-xl bg-white/[0.02] border border-white/5 text-[11px] text-ink-300 space-y-1.5">
                                <p class="font-bold text-white">💡 Panduan Printer Thermal Roll:</p>
                                <p>• <strong>Ukuran 33mm × 15mm</strong> adalah ukuran standar label barcode 3 kolom / 1 kolom yang sangat umum digunakan di toko sparepart & servis.</p>
                                <p>• QR Code vector SVG dapat di-scan secara presisi dari jarak dekat tanpa blur.</p>
                                <p>• Margin dapat disesuaikan jika hasil cetak printer fisik Anda sedikit bergeser.</p>
                            </div>

                            <div class="mt-4 pt-4 border-t border-white/5 flex gap-2">
                                <a href="{{ route('barcode.print') }}" target="_blank" class="flex-1 py-2.5 px-3 rounded-xl bg-up-primary hover:bg-up-primary/90 text-white font-bold text-xs text-center shadow-md shadow-up-primary/25 transition-colors">
                                    🖨️ Buka Sampel Cetak Label →
                                </a>
                            </div>
                        </x-prism.glass-card>
                    </div>
                </div>
            @elseif($printerSubTab === 'wms_doc')
                <!-- SUB-TAB 3: FORMAT CETAK DOKUMEN WMS (PURCHASE ORDER & GRN) -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                    <!-- Form Konfigurasi Dokumen WMS -->
                    <div class="lg:col-span-7 space-y-6">
                        <x-prism.glass-card title="Format Cetak Dokumen WMS & Logistik" subtitle="Atur ukuran kertas default (setengah A4 / A5), orientasi, dan margin cetak Purchase Order serta Bukti Penerimaan Barang">
                            <form wire:submit.prevent="simpanPengaturanWmsDoc" class="space-y-5">
                                <div class="space-y-4">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-xs font-semibold text-ink-300 mb-1.5">Ukuran Kertas Default *</label>
                                            <select wire:model="wmsDocForm.paper_size" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium min-h-[44px]">
                                                <option value="a5" class="bg-ink-900 text-white">Setengah A4 (A5 - 148 × 210 mm) [Rekomendasi Hemat Kertas]</option>
                                                <option value="a4" class="bg-ink-900 text-white">Standar A4 (210 × 297 mm)</option>
                                            </select>
                                            <p class="text-[11px] text-ink-500 mt-1">Ukuran A5 membagi lembar A4 menjadi dua nota, ideal untuk faktur dan PO fisik.</p>
                                        </div>

                                        <div>
                                            <label class="block text-xs font-semibold text-ink-300 mb-1.5">Orientasi Kertas *</label>
                                            <select wire:model="wmsDocForm.orientation" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium min-h-[44px]">
                                                <option value="portrait" class="bg-ink-900 text-white">Potret (Portrait / Tegak)</option>
                                                <option value="landscape" class="bg-ink-900 text-white">Lanskap (Landscape / Memanjang)</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-xs font-semibold text-ink-300 mb-1.5">Batas Margin Halaman (mm) *</label>
                                            <div class="relative">
                                                <input type="number" step="1" min="2" max="30" wire:model="wmsDocForm.margin_mm" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-bold font-mono text-white min-h-[44px]" required>
                                                <span class="absolute right-3.5 top-3 text-xs text-ink-400 font-mono">mm</span>
                                            </div>
                                            <p class="text-[11px] text-ink-500 mt-1">Margin 8mm memberi ruang cetak maksimal pada format setengah A4.</p>
                                        </div>

                                        <div>
                                            <label class="block text-xs font-semibold text-ink-300 mb-1.5">Ukuran Huruf / Font Dokumen *</label>
                                            <select wire:model="wmsDocForm.font_size" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium min-h-[44px]">
                                                <option value="9pt" class="bg-ink-900 text-white">9pt (Sangat Kompak & Padat)</option>
                                                <option value="10pt" class="bg-ink-900 text-white">10pt (Standar A5 - Jelas & Rapi)</option>
                                                <option value="11pt" class="bg-ink-900 text-white">11pt (Lebih Besar / Ramah Pembaca)</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="pt-2 border-t border-white/5 space-y-3">
                                        <label class="flex items-center gap-3 p-3 rounded-xl bg-white/[0.02] border border-white/5 cursor-pointer hover:bg-white/[0.04] transition">
                                            <input type="checkbox" wire:model="wmsDocForm.show_kop" class="rounded text-up-primary focus:ring-0 w-4 h-4 cursor-pointer">
                                            <div class="text-xs">
                                                <strong class="text-white block">Tampilkan Kop Surat / Identitas Toko & Cabang</strong>
                                                <span class="text-ink-400 text-[11px]">Mencantumkan nama toko, alamat cabang, dan nomor telepon pengirim di bagian atas dokumen.</span>
                                            </div>
                                        </label>

                                        <label class="flex items-center gap-3 p-3 rounded-xl bg-white/[0.02] border border-white/5 cursor-pointer hover:bg-white/[0.04] transition">
                                            <input type="checkbox" wire:model="wmsDocForm.show_ttd" class="rounded text-up-primary focus:ring-0 w-4 h-4 cursor-pointer">
                                            <div class="text-xs">
                                                <strong class="text-white block">Tampilkan Kolom Tanda Tangan & Verifikasi</strong>
                                                <span class="text-ink-400 text-[11px]">Menyediakan kolom tanda tangan pihak pembuat PO, pihak penerima barang (gudang), dan kurir/supplier.</span>
                                            </div>
                                        </label>
                                    </div>
                                </div>

                                <div class="pt-4 border-t border-white/10 flex items-center justify-between">
                                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-up-primary hover:bg-up-primary-dark text-white font-bold text-xs shadow-md shadow-up-primary/25 cursor-pointer transition active:scale-[0.98]">
                                        💾 Simpan Format Dokumen WMS
                                    </button>
                                    <span class="text-[11px] text-ink-400">Default: <strong class="text-white">A5 (Setengah A4) · Margin 8mm</strong></span>
                                </div>
                                @include('partials.printer-hardware-section', ['form' => 'wmsDocForm', 'label' => 'Dokumen WMS (PO & GRN)'])
                            </form>
                        </x-prism.glass-card>
                    </div>

                    <!-- Panduan & Pratinjau Dokumen WMS -->
                    <div class="lg:col-span-5 space-y-6">
                        <x-prism.glass-card title="Pratinjau Dokumen WMS (PO & GRN)" subtitle="Simulasi visual cetak dokumen operasional gudang sesuai setelan aktif">
                            <!-- Visual Preview Box -->
                            <div class="p-4 rounded-xl bg-white text-ink-900 border border-ink-200 text-[9.5px] space-y-2.5 font-sans shadow-md">
                                @if(!empty($wmsDocForm['show_kop']))
                                    <div class="flex justify-between items-start border-b border-ink-200 pb-2">
                                        <div>
                                            <div class="font-black text-xs text-up-primary">{{ $strukForm['nama_toko'] ?? 'UTEPARTS' }}</div>
                                            <div class="text-[8.5px] text-ink-500">{{ $strukForm['slogan'] ?? 'Pusat Sparepart & Servis HP' }}</div>
                                            <div class="text-[8px] text-ink-400 mt-0.5">{{ $strukForm['alamat'] ?? 'Kantor Pusat & Gudang Utama' }} · Telp: {{ $strukForm['telepon'] ?? '-' }}</div>
                                        </div>
                                        <div class="text-right">
                                            <div class="font-black text-[10px] text-ink-900 uppercase tracking-tight">PURCHASE ORDER</div>
                                            <div class="font-mono font-bold text-[9px] text-up-primary">PO-20261025-001</div>
                                            <span class="inline-block mt-0.5 px-1.5 py-0.2 rounded bg-indigo-100 text-indigo-800 text-[7.5px] font-bold">APPROVED</span>
                                        </div>
                                    </div>
                                @else
                                    <div class="flex justify-between items-center border-b border-ink-200 pb-2">
                                        <div class="font-black text-xs uppercase text-ink-900">PURCHASE ORDER</div>
                                        <div class="font-mono font-bold text-[9px] text-up-primary">PO-20261025-001</div>
                                    </div>
                                @endif

                                <div class="grid grid-cols-2 gap-2 bg-ink-50 p-2 rounded text-[8.5px]">
                                    <div>
                                        <span class="text-ink-400 block text-[7.5px] uppercase font-bold">Supplier:</span>
                                        <strong class="text-ink-900">PT Sinar Maju Parts</strong>
                                        <div class="text-[8px] text-ink-500">Jakarta Barat (PIC: David)</div>
                                    </div>
                                    <div>
                                        <span class="text-ink-400 block text-[7.5px] uppercase font-bold">Gudang Tujuan:</span>
                                        <strong class="text-ink-900">Gudang Utama Pusat</strong>
                                        <div class="text-[8px] text-ink-500">Target Kirim: 27/10/2026</div>
                                    </div>
                                </div>

                                <table class="w-full border-collapse text-[8px]">
                                    <thead>
                                        <tr class="bg-ink-100 text-ink-800">
                                            <th class="p-1 border border-ink-200 text-left">Item / SKU</th>
                                            <th class="p-1 border border-ink-200 text-center">Qty</th>
                                            <th class="p-1 border border-ink-200 text-right">Harga</th>
                                            <th class="p-1 border border-ink-200 text-right">Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td class="p-1 border border-ink-200">
                                                <div class="font-semibold text-ink-900">LCD iPhone 11 Original</div>
                                                <div class="text-[7px] text-ink-400 font-mono">LCD-IP11-ORI</div>
                                            </td>
                                            <td class="p-1 border border-ink-200 text-center font-mono font-bold">10 pcs</td>
                                            <td class="p-1 border border-ink-200 text-right font-mono">250.000</td>
                                            <td class="p-1 border border-ink-200 text-right font-mono font-bold">2.500.000</td>
                                        </tr>
                                        <tr>
                                            <td class="p-1 border border-ink-200">
                                                <div class="font-semibold text-ink-900">Baterai IP 12 Pro Max</div>
                                                <div class="text-[7px] text-ink-400 font-mono">BAT-IP12PM</div>
                                            </td>
                                            <td class="p-1 border border-ink-200 text-center font-mono font-bold">5 pcs</td>
                                            <td class="p-1 border border-ink-200 text-right font-mono">180.000</td>
                                            <td class="p-1 border border-ink-200 text-right font-mono font-bold">900.000</td>
                                        </tr>
                                    </tbody>
                                    <tfoot>
                                        <tr class="bg-ink-50 font-bold">
                                            <td colspan="3" class="p-1 text-right border border-ink-200 text-[8px]">Total Nilai PO:</td>
                                            <td class="p-1 text-right border border-ink-200 font-mono text-up-primary text-[8.5px]">Rp 3.400.000</td>
                                        </tr>
                                    </tfoot>
                                </table>

                                @if(!empty($wmsDocForm['show_ttd']))
                                    <div class="grid grid-cols-3 gap-2 text-center text-[7.5px] pt-2 text-ink-700 border-t border-ink-200">
                                        <div>
                                            <div>Dibuat:</div>
                                            <div class="mt-4 pt-1 border-t border-ink-400 font-semibold">( Admin WMS )</div>
                                        </div>
                                        <div>
                                            <div>Disetujui:</div>
                                            <div class="mt-4 pt-1 border-t border-ink-400 font-semibold">( Kepala Logistik )</div>
                                        </div>
                                        <div>
                                            <div>Supplier:</div>
                                            <div class="mt-4 pt-1 border-t border-ink-400 font-semibold">( Pengirim )</div>
                                        </div>
                                    </div>
                                @endif

                                <div class="text-[7.5px] text-ink-400 flex justify-between border-t border-dashed border-ink-200 pt-1">
                                    <span>Kertas: <strong>{{ strtoupper($wmsDocForm['paper_size'] ?? 'A5') }} ({{ ucfirst($wmsDocForm['orientation'] ?? 'portrait') }})</strong></span>
                                    <span>Margin: <strong>{{ $wmsDocForm['margin_mm'] ?? 8 }}mm</strong></span>
                                </div>
                            </div>

                            <div class="p-3 rounded-xl bg-up-mint/5 border border-up-mint/20 text-xs space-y-1">
                                <span class="text-up-mint font-bold block">✨ Otomatis Mengikuti Setelan</span>
                                <p class="text-[11px] text-ink-400 leading-relaxed">
                                    Semua dokumen cetak WMS seperti <strong>Purchase Order Fisik</strong>, <strong>Berita Acara Penolakan PO</strong>, dan <strong>Bukti Penerimaan Barang (GRN)</strong> akan otomatis mengacu pada pengaturan ini.
                                </p>
                            </div>

                            <div class="p-3 rounded-xl bg-white/[0.03] border border-white/10 space-y-2 text-[11px]">
                                <div class="text-white font-semibold">Petunjuk Setelan Printer Browser (Chrome / Edge / Firefox):</div>
                                <ol class="list-decimal list-inside space-y-1 text-ink-400">
                                    <li>Pilih <strong>Destination: Printer Anda</strong>.</li>
                                    <li>Pilih <strong>Paper size: A5</strong> (atau A4 jika mencetak 2 dokumen sekaligus).</li>
                                    <li>Pilih <strong>Margins: Default / Minimum</strong> (agar CSS margin {{ $wmsDocForm['margin_mm'] ?? 8 }}mm diterapkan presisi).</li>
                                    <li>Centang <strong>Background graphics</strong> agar border dan badge tampil tajam.</li>
                                </ol>
                            </div>
                        </x-prism.glass-card>
                    </div>
                </div>
            @elseif($printerSubTab === 'hr_slip')
                <!-- SUB-TAB 4: FORMAT CETAK SLIP GAJI HR & PAYROLL -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                    <div class="lg:col-span-7 space-y-6">
                        <x-prism.glass-card title="Format Cetak Slip Gaji HR & Payroll" subtitle="Atur ukuran kertas (A5, A4, atau Thermal 80mm), margin, rincian komisi teknisi, potongan kedisiplinan, dan tanda tangan">
                            <form wire:submit.prevent="simpanPengaturanHrSlip" class="space-y-5">
                                <div class="space-y-4">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-xs font-semibold text-ink-300 mb-1.5">Ukuran Kertas Default *</label>
                                            <select wire:model="hrSlipForm.paper_size" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs">
                                                <option value="a5">A5 (148 × 210 mm) — Standar</option>
                                                <option value="a4">A4 (210 × 297 mm) — Dokumen Formal</option>
                                                <option value="80mm">Thermal 80mm — Slip Ringkas Kasir</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-ink-300 mb-1.5">Orientasi Kertas *</label>
                                            <select wire:model="hrSlipForm.orientation" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs">
                                                <option value="portrait">Potret (Portrait)</option>
                                                <option value="landscape">Lanskap (Landscape)</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-xs font-semibold text-ink-300 mb-1.5">Margin Kertas (mm) *</label>
                                            <input type="number" step="1" min="1" max="30" wire:model="hrSlipForm.margin_mm" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs" />
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-ink-300 mb-1.5">Ukuran Huruf Dokumen *</label>
                                            <select wire:model="hrSlipForm.font_size" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs">
                                                <option value="8.5pt">8.5 pt (Kompak)</option>
                                                <option value="9.5pt">9.5 pt (Standar)</option>
                                                <option value="10pt">10 pt (Jelas & Nyaman)</option>
                                                <option value="11pt">11 pt (Besar)</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="p-4 rounded-xl bg-white/[0.02] border border-white/5 space-y-3">
                                        <div class="text-xs font-bold text-white uppercase tracking-wider mb-2">Visibilitas &amp; Elemen Slip</div>
                                        <label class="flex items-center gap-3 cursor-pointer">
                                            <input type="checkbox" wire:model="hrSlipForm.show_kop" class="rounded text-up-primary focus:ring-up-primary" />
                                            <span class="text-xs text-ink-300">Tampilkan KOP &amp; Identitas Toko (Nama, Slogan, Alamat, Telp)</span>
                                        </label>
                                        <label class="flex items-center gap-3 cursor-pointer">
                                            <input type="checkbox" wire:model="hrSlipForm.show_komisi_detail" class="rounded text-up-primary focus:ring-up-primary" />
                                            <span class="text-xs text-ink-300">Tampilkan Rincian Komisi Tiket Servis Teknisi</span>
                                        </label>
                                        <label class="flex items-center gap-3 cursor-pointer">
                                            <input type="checkbox" wire:model="hrSlipForm.show_potongan" class="rounded text-up-primary focus:ring-up-primary" />
                                            <span class="text-xs text-ink-300">Tampilkan Rincian Potongan (Disiplin, Terlambat, Kasbon)</span>
                                        </label>
                                        <label class="flex items-center gap-3 cursor-pointer">
                                            <input type="checkbox" wire:model="hrSlipForm.show_ttd" class="rounded text-up-primary focus:ring-up-primary" />
                                            <span class="text-xs text-ink-300">Tampilkan Kolom Tanda Tangan Penerima &amp; Keuangan</span>
                                        </label>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Catatan Kaki Dokumen (Disclaimer / Footer)</label>
                                        <textarea wire:model="hrSlipForm.catatan_kaki" rows="2" class="w-full px-3 py-2 rounded-xl glass-input text-xs resize-none"></textarea>
                                    </div>
                                </div>

                                <div class="flex justify-end pt-3 border-t border-white/5">
                                    <x-prism.prism-button type="submit" variant="primary" size="sm">
                                        💾 Simpan Format Slip Gaji
                                    </x-prism.prism-button>
                                </div>
                                @include('partials.printer-hardware-section', ['form' => 'hrSlipForm', 'label' => 'Slip Gaji HR & Payroll'])
                            </form>
                        </x-prism.glass-card>
                    </div>

                    <!-- Live Preview Slip Gaji -->
                    <div class="lg:col-span-5 space-y-4">
                        <x-prism.glass-card title="Pratinjau Slip Gaji" subtitle="Visual dokumen cetak slip gaji sesuai konfigurasi aktif">
                            <div class="p-4 rounded-xl bg-white text-ink-900 border border-ink-200 text-[10px] space-y-3 font-sans shadow-md">
                                @if(!empty($hrSlipForm['show_kop']))
                                    <div class="flex justify-between items-start border-b border-ink-200 pb-2">
                                        <div>
                                            <div class="font-black text-xs text-up-primary">{{ $strukForm['nama_toko'] ?? 'UTEPARTS' }}</div>
                                            <div class="text-[9px] text-ink-500">{{ $strukForm['slogan'] ?? 'Pusat Sparepart & Servis HP' }}</div>
                                        </div>
                                        <div class="text-right">
                                            <div class="font-black text-[10px] uppercase">SLIP GAJI</div>
                                            <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[8px] font-bold">DIBAYAR</span>
                                        </div>
                                    </div>
                                @endif

                                <div class="grid grid-cols-2 gap-1 bg-ink-50 p-2 rounded text-[9px]">
                                    <div>Karyawan: <strong>Budi Teknisi</strong></div>
                                    <div>NIK: <span class="font-mono">EMP-0012</span></div>
                                    <div>Jabatan: <strong>Senior Teknisi</strong></div>
                                    <div>Cabang: <strong>Pusat Veteran</strong></div>
                                </div>

                                <div class="space-y-1 text-[9px] border-b border-ink-200 pb-2">
                                    <div class="flex justify-between"><span>Gaji Pokok:</span><span class="font-mono font-semibold">Rp 3.500.000</span></div>
                                    <div class="flex justify-between text-emerald-700"><span>Tunjangan Kehadiran:</span><span class="font-mono">+Rp 400.000</span></div>
                                    @if(!empty($hrSlipForm['show_komisi_detail']))
                                        <div class="flex justify-between text-emerald-700"><span>Komisi Teknisi (8 Tiket):</span><span class="font-mono">+Rp 640.000</span></div>
                                    @endif
                                    @if(!empty($hrSlipForm['show_potongan']))
                                        <div class="flex justify-between text-red-600"><span>Potongan Kasbon / Terlambat:</span><span class="font-mono">-Rp 100.000</span></div>
                                    @endif
                                </div>

                                <div class="flex justify-between items-center p-2 rounded bg-indigo-50 border border-indigo-200 text-indigo-900 font-bold">
                                    <span class="text-[9px] uppercase">Gaji Bersih (THP):</span>
                                    <span class="text-xs font-mono font-black">Rp 4.440.000</span>
                                </div>

                                @if(!empty($hrSlipForm['show_ttd']) && $hrSlipForm['paper_size'] !== '80mm')
                                    <div class="grid grid-cols-2 gap-4 text-center text-[8px] pt-2 text-ink-600">
                                        <div>
                                            <div>Penerima,</div>
                                            <div class="mt-6 pt-1 border-t border-ink-300 font-semibold">Budi Teknisi</div>
                                        </div>
                                        <div>
                                            <div>Bagian Keuangan,</div>
                                            <div class="mt-6 pt-1 border-t border-ink-300 font-semibold">{{ $strukForm['nama_toko'] ?? 'UTEPARTS' }}</div>
                                        </div>
                                    </div>
                                @endif

                                @if(!empty($hrSlipForm['catatan_kaki']))
                                    <div class="text-[8px] text-ink-400 italic text-center border-t border-dashed border-ink-200 pt-1.5">
                                        {{ $hrSlipForm['catatan_kaki'] }}
                                    </div>
                                @endif
                            </div>

                            <div class="p-3 rounded-xl bg-up-mint/5 border border-up-mint/20 text-xs space-y-1">
                                <span class="text-up-mint font-bold block">✨ Sinkronisasi Menu HR</span>
                                <p class="text-[11px] text-ink-400 leading-relaxed">
                                    Format ini diterapkan langsung saat staf atau teknisi menekan tombol <strong>Cetak Slip</strong> pada menu <em>HR & Payroll</em> maupun dashboard <em>HR Saya</em>.
                                </p>
                            </div>
                        </x-prism.glass-card>
                    </div>
                </div>
            @elseif($printerSubTab === 'laporan')
                <!-- SUB-TAB 5: FORMAT CETAK LAPORAN KEUANGAN & AUDIT -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                    <div class="lg:col-span-7 space-y-6">
                        <x-prism.glass-card title="Format Cetak Laporan Keuangan & Operasional" subtitle="Atur ukuran kertas (A4, F4, Letter), orientasi lanskap, margin, dan 3 kolom tanda tangan otorisasi akuntansi">
                            <form wire:submit.prevent="simpanPengaturanLaporanDoc" class="space-y-5">
                                <div class="space-y-4">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-xs font-semibold text-ink-300 mb-1.5">Ukuran Kertas Laporan *</label>
                                            <select wire:model="laporanDocForm.paper_size" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs">
                                                <option value="a4">A4 (210 × 297 mm) — Standar Akuntansi</option>
                                                <option value="f4">F4 / Folio (215 × 330 mm)</option>
                                                <option value="letter">Letter (8.5 × 11 in)</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-ink-300 mb-1.5">Orientasi Kertas *</label>
                                            <select wire:model="laporanDocForm.orientation" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs">
                                                <option value="landscape">Lanskap (Landscape) — Direkomendasikan untuk Tabel</option>
                                                <option value="portrait">Potret (Portrait)</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-xs font-semibold text-ink-300 mb-1.5">Margin Kertas (mm) *</label>
                                            <input type="number" step="1" min="2" max="30" wire:model="laporanDocForm.margin_mm" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs" />
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-ink-300 mb-1.5">Ukuran Huruf *</label>
                                            <select wire:model="laporanDocForm.font_size" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs">
                                                <option value="8pt">8 pt (Kompak)</option>
                                                <option value="9pt">9 pt (Standar Laporan)</option>
                                                <option value="10pt">10 pt (Besar)</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="p-4 rounded-xl bg-white/[0.02] border border-white/5 space-y-3">
                                        <div class="text-xs font-bold text-white uppercase tracking-wider mb-2">Visibilitas &amp; Audit Trail Laporan</div>
                                        <label class="flex items-center gap-3 cursor-pointer">
                                            <input type="checkbox" wire:model="laporanDocForm.show_kop" class="rounded text-up-primary focus:ring-up-primary" />
                                            <span class="text-xs text-ink-300">Tampilkan KOP &amp; Identitas Entitas Perusahaan</span>
                                        </label>
                                        <label class="flex items-center gap-3 cursor-pointer">
                                            <input type="checkbox" wire:model="laporanDocForm.show_ttd" class="rounded text-up-primary focus:ring-up-primary" />
                                            <span class="text-xs text-ink-300">Tampilkan 3 Kolom Tanda Tangan Otorisasi (Pembuat, Pemeriksa, Penyetuju)</span>
                                        </label>
                                        <label class="flex items-center gap-3 cursor-pointer">
                                            <input type="checkbox" wire:model="laporanDocForm.show_audit_footer" class="rounded text-up-primary focus:ring-up-primary" />
                                            <span class="text-xs text-ink-300">Tampilkan Catatan Kaki Audit Trail (User pencetak &amp; Timestamp cetak)</span>
                                        </label>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                        <div>
                                            <label class="block text-xs font-semibold text-ink-300 mb-1.5">Jabatan Pembuat</label>
                                            <input type="text" wire:model="laporanDocForm.jabatan_pembuat" class="w-full px-3 py-2 rounded-xl glass-input text-xs" />
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-ink-300 mb-1.5">Jabatan Pemeriksa</label>
                                            <input type="text" wire:model="laporanDocForm.jabatan_pemeriksa" class="w-full px-3 py-2 rounded-xl glass-input text-xs" />
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-ink-300 mb-1.5">Jabatan Penyetuju</label>
                                            <input type="text" wire:model="laporanDocForm.jabatan_penyetuju" class="w-full px-3 py-2 rounded-xl glass-input text-xs" />
                                        </div>
                                    </div>
                                </div>

                                <div class="flex justify-end pt-3 border-t border-white/5">
                                    <x-prism.prism-button type="submit" variant="primary" size="sm">
                                        💾 Simpan Format Laporan
                                    </x-prism.prism-button>
                                </div>
                                @include('partials.printer-hardware-section', ['form' => 'laporanDocForm', 'label' => 'Laporan Keuangan & Pajak'])
                            </form>
                        </x-prism.glass-card>
                    </div>

                    <!-- Live Preview Laporan -->
                    <div class="lg:col-span-5 space-y-4">
                        <x-prism.glass-card title="Pratinjau Format Laporan" subtitle="Simulasi tata letak dokumen laporan keuangan cetak">
                            <div class="p-4 rounded-xl bg-white text-ink-900 border border-ink-200 text-[10px] space-y-3 font-sans shadow-md">
                                @if(!empty($laporanDocForm['show_kop']))
                                    <div class="flex justify-between items-start border-b-2 border-ink-900 pb-2">
                                        <div>
                                            <div class="font-black text-xs text-ink-900">{{ $strukForm['nama_toko'] ?? 'UTEPARTS' }}</div>
                                            <div class="text-[9px] text-ink-500">{{ $strukForm['alamat'] ?? 'Kantor Pusat' }}</div>
                                        </div>
                                        <div class="text-right">
                                            <div class="font-black text-[10px] uppercase">LAPORAN PAJAK BULANAN</div>
                                            <div class="text-[8px] text-ink-500">Periode: 01/10/2026 s/d 31/10/2026</div>
                                        </div>
                                    </div>
                                @endif

                                <div class="grid grid-cols-3 gap-2 bg-ink-50 p-2 rounded text-[9px] text-center">
                                    <div>PPN Keluaran: <strong class="block text-ink-900">Rp 12.450.000</strong></div>
                                    <div>PPN Masukan: <strong class="block text-amber-700">Rp 4.200.000</strong></div>
                                    <div>Terutang: <strong class="block text-emerald-700">Rp 8.250.000</strong></div>
                                </div>

                                <table class="w-full border-collapse text-[8px]">
                                    <thead>
                                        <tr class="bg-ink-100 text-ink-800">
                                            <th class="p-1 border border-ink-300 text-left">No. Transaksi</th>
                                            <th class="p-1 border border-ink-300 text-right">DPP (Rp)</th>
                                            <th class="p-1 border border-ink-300 text-right">PPN (Rp)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td class="p-1 border border-ink-200 font-mono">TRX-20261025-001</td>
                                            <td class="p-1 border border-ink-200 text-right font-mono">1.200.000</td>
                                            <td class="p-1 border border-ink-200 text-right font-mono font-bold">132.000</td>
                                        </tr>
                                    </tbody>
                                </table>

                                @if(!empty($laporanDocForm['show_ttd']))
                                    <div class="grid grid-cols-3 gap-2 text-center text-[7.5px] pt-3 text-ink-700 border-t border-ink-200">
                                        <div>
                                            <div>Dibuat:</div>
                                            <div class="text-[6.5px] text-ink-400">{{ $laporanDocForm['jabatan_pembuat'] ?? 'Staf Kasir' }}</div>
                                            <div class="mt-4 pt-1 border-t border-ink-400 font-semibold">( Admin )</div>
                                        </div>
                                        <div>
                                            <div>Diperiksa:</div>
                                            <div class="text-[6.5px] text-ink-400">{{ $laporanDocForm['jabatan_pemeriksa'] ?? 'Kepala Cabang' }}</div>
                                            <div class="mt-4 pt-1 border-t border-ink-400 font-semibold">( Spv )</div>
                                        </div>
                                        <div>
                                            <div>Disetujui:</div>
                                            <div class="text-[6.5px] text-ink-400">{{ $laporanDocForm['jabatan_penyetuju'] ?? 'Direktur' }}</div>
                                            <div class="mt-4 pt-1 border-t border-ink-400 font-semibold">( Owner )</div>
                                        </div>
                                    </div>
                                @endif

                                @if(!empty($laporanDocForm['show_audit_footer']))
                                    <div class="text-[7px] text-ink-400 flex justify-between border-t border-dashed border-ink-200 pt-1">
                                        <span>Dicetak: {{ auth()->user()?->name ?? 'User' }}</span>
                                        <span>Dokumen Resmi ERP</span>
                                    </div>
                                @endif
                            </div>
                        </x-prism.glass-card>
                    </div>
                </div>
            @elseif($printerSubTab === 'pengiriman')
                <!-- SUB-TAB 6: FORMAT LABEL PENGIRIMAN EKSPEDISI -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                    <div class="lg:col-span-7 space-y-6">
                        <x-prism.glass-card title="Format Label Pengiriman Ekspedisi (Pesanan Online)" subtitle="Atur ukuran stiker thermal pengiriman (100x150, 80x100), informasi pengirim, QR nomor resi, dan stiker peringatan fragile">
                            <form wire:submit.prevent="simpanPengaturanLabelPengiriman" class="space-y-5">
                                <div class="space-y-4">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-xs font-semibold text-ink-300 mb-1.5">Ukuran Stiker Label *</label>
                                            <select wire:model="labelPengirimanForm.paper_size" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs">
                                                <option value="100x150">100 × 150 mm (Standar Thermal Ekspedisi JNE/J&T/SiCepat)</option>
                                                <option value="80x100">80 × 100 mm (Label Box Sedang)</option>
                                                <option value="80mm">80 mm Continuous (Roll Kasir Thermal)</option>
                                                <option value="a6">A6 (105 × 148 mm)</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-ink-300 mb-1.5">Margin Label (mm) *</label>
                                            <input type="number" step="1" min="0" max="20" wire:model="labelPengirimanForm.margin_mm" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs" />
                                        </div>
                                    </div>

                                    <div class="p-4 rounded-xl bg-white/[0.02] border border-white/5 space-y-3">
                                        <div class="text-xs font-bold text-white uppercase tracking-wider mb-2">Komponen Informasi Label</div>
                                        <label class="flex items-center gap-3 cursor-pointer">
                                            <input type="checkbox" wire:model="labelPengirimanForm.show_sender" class="rounded text-up-primary focus:ring-up-primary" />
                                            <span class="text-xs text-ink-300">Tampilkan Kotak Identitas Pengirim (Cabang / Toko)</span>
                                        </label>
                                        <label class="flex items-center gap-3 cursor-pointer">
                                            <input type="checkbox" wire:model="labelPengirimanForm.show_item_list" class="rounded text-up-primary focus:ring-up-primary" />
                                            <span class="text-xs text-ink-300">Tampilkan Rincian Isi Paket Produk (SKU &amp; Qty)</span>
                                        </label>
                                        <label class="flex items-center gap-3 cursor-pointer">
                                            <input type="checkbox" wire:model="labelPengirimanForm.show_qr_resi" class="rounded text-up-primary focus:ring-up-primary" />
                                            <span class="text-xs text-ink-300">Tampilkan Barcode / QR Code No. Resi Otomatis</span>
                                        </label>
                                        <label class="flex items-center gap-3 cursor-pointer">
                                            <input type="checkbox" wire:model="labelPengirimanForm.show_fragile_warning" class="rounded text-up-primary focus:ring-up-primary" />
                                            <span class="text-xs text-ink-300">Tampilkan Peringatan Khusus FRAGILE / Pecah Belah</span>
                                        </label>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Teks Peringatan Fragile / Catatan Kurir</label>
                                        <textarea wire:model="labelPengirimanForm.catatan_pengiriman" rows="2" class="w-full px-3 py-2 rounded-xl glass-input text-xs resize-none"></textarea>
                                    </div>
                                </div>

                                <div class="flex justify-end pt-3 border-t border-white/5">
                                    <x-prism.prism-button type="submit" variant="primary" size="sm">
                                        💾 Simpan Format Label Pengiriman
                                    </x-prism.prism-button>
                                </div>
                                @include('partials.printer-hardware-section', ['form' => 'labelPengirimanForm', 'label' => 'Label Pengiriman Ekspedisi'])
                            </form>
                        </x-prism.glass-card>
                    </div>

                    <!-- Live Preview Label Pengiriman -->
                    <div class="lg:col-span-5 space-y-4">
                        <x-prism.glass-card title="Pratinjau Label Pengiriman" subtitle="Simulasi stiker thermal 100x150 mm untuk paket ekspedisi">
                            <div class="p-4 rounded-xl bg-white text-black border-2 border-black text-[10px] space-y-2.5 font-sans shadow-md max-w-xs mx-auto">
                                <div class="flex justify-between items-center border-b-2 border-black pb-1.5">
                                    <span class="font-black text-sm uppercase">J&amp;T REG</span>
                                    <span class="bg-black text-white px-2 py-0.5 rounded text-[8px] font-bold">STANDARD</span>
                                </div>

                                @if(!empty($labelPengirimanForm['show_qr_resi']))
                                    <div class="text-center border-b-2 border-dashed border-black pb-2">
                                        <div class="w-16 h-16 bg-black/10 mx-auto flex items-center justify-center font-mono text-[8px] border border-black/30">
                                            [ QR RESI ]
                                        </div>
                                        <div class="font-mono font-black text-xs mt-1">JX1234567890</div>
                                    </div>
                                @endif

                                <div class="border-b border-black pb-1.5 space-y-0.5">
                                    <div class="text-[7.5px] font-bold uppercase text-ink-600">Penerima (Tujuan):</div>
                                    <div class="font-bold text-xs">Agus Supriyanto</div>
                                    <div>0813-9876-5432</div>
                                    <div class="text-[8.5px]">Jl. Cempaka Putih No. 45, RT 02/05, Jakarta Pusat</div>
                                </div>

                                @if(!empty($labelPengirimanForm['show_sender']))
                                    <div class="border-b border-black pb-1.5 space-y-0.5 text-[8.5px]">
                                        <div class="text-[7.5px] font-bold uppercase text-ink-600">Pengirim:</div>
                                        <div class="font-bold">{{ $strukForm['nama_toko'] ?? 'UTEPARTS STORE' }}</div>
                                        <div>Telp: {{ $strukForm['telepon'] ?? '0812-3456-7890' }}</div>
                                    </div>
                                @endif

                                @if(!empty($labelPengirimanForm['show_item_list']))
                                    <div class="border-b border-black pb-1.5 text-[8px]">
                                        <div class="font-bold text-[7.5px] uppercase text-ink-600 mb-0.5">Isi Paket (2 items):</div>
                                        <div>• LCD Touchscreen iPhone 11 <strong>×1</strong></div>
                                        <div>• Lem B7000 15ml <strong>×1</strong></div>
                                    </div>
                                @endif

                                @if(!empty($labelPengirimanForm['show_fragile_warning']))
                                    <div class="bg-black text-white p-1 text-center font-bold text-[7.5px] uppercase tracking-wider">
                                        ⚠️ {{ $labelPengirimanForm['catatan_pengiriman'] ?? 'FRAGILE — JANGAN DIBANTING' }}
                                    </div>
                                @endif
                            </div>
                        </x-prism.glass-card>
                    </div>
                </div>
            @endif
        </div>
    @endif

    <!-- TAB: MASTER PRODUK & KATALOG -->
    @if($activeTab === 'master_produk')
        <div class="space-y-4">
            @if(!$standaloneMaster)
            <!-- Sub-tab Bar: Modern horizontal pill scrollbar with tactile active feedback -->
            <div class="flex items-center gap-2 overflow-x-auto pb-2 border-b border-black/10 dark:border-white/5 scrollbar-none scroll-smooth touch-pan-x flex-nowrap w-full min-w-0 -mx-1 px-1 sm:mx-0 sm:px-0">
                @foreach([
                    'kategori' => ['icon' => '🗂️', 'label' => 'Kategori Hierarkis', 'count' => count($kategoriList)],
                    'brand' => ['icon' => '🏷️', 'label' => 'Brand Part', 'count' => count($brandList)],
                    'kualitas' => ['icon' => '⭐', 'label' => 'Tingkat Kualitas', 'count' => count($kualitasList)],
                    'satuan' => ['icon' => '📏', 'label' => 'Satuan Unit', 'count' => count($satuanList)],
                    'kondisi' => ['icon' => '🔄', 'label' => 'Kondisi Produk', 'count' => count($kondisiList)],
                    'merk_hp' => ['icon' => '📱', 'label' => 'Merk HP', 'count' => count($merkHpList)],
                    'tipe_hp' => ['icon' => '📲', 'label' => 'Tipe HP Kompatibel', 'count' => count($tipeHpList)],
                ] as $subKey => $subData)
                    <button
                        wire:click="$set('masterProdukSubTab', '{{ $subKey }}')"
                        class="flex-shrink-0 whitespace-nowrap px-3.5 py-2 rounded-xl text-xs font-semibold flex items-center gap-2 transition-all active:scale-95 min-h-[40px] cursor-pointer {{ $masterProdukSubTab === $subKey ? 'bg-up-primary/20 text-white border border-up-primary/40 font-bold shadow-sm shadow-up-primary/10' : 'bg-black/5 dark:bg-white/5 text-ink-300 hover:bg-black/10 dark:hover:bg-white/10 border border-transparent' }}"
                    >
                        <span class="text-sm leading-none">{{ $subData['icon'] }}</span>
                        <span>{{ $subData['label'] }}</span>
                        <span class="text-[10px] px-1.5 py-0.5 rounded-full font-mono tabular-nums leading-none {{ $masterProdukSubTab === $subKey ? 'bg-up-primary text-white font-bold' : 'bg-black/10 dark:bg-white/10 text-ink-400' }}">{{ $subData['count'] }}</span>
                    </button>
                @endforeach
            </div>
            @endif

            <!-- SUB-TAB 1: KATEGORI -->
            @if($masterProdukSubTab === 'kategori')
                @if(count($selectedKategoriIds) > 0)
                    <div class="mb-3 p-3 bg-up-primary/15 border border-up-primary/30 rounded-2xl flex flex-wrap items-center justify-between gap-3 shadow-lg backdrop-blur-md">
                        <div class="flex items-center gap-2.5">
                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-xl bg-up-primary text-white font-bold text-xs shadow-sm tabular-nums">
                                {{ count($selectedKategoriIds) }}
                            </span>
                            <span class="text-xs font-bold text-white">Kategori Terpilih</span>
                        </div>
                        <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap w-full sm:w-auto justify-end">
                            <button type="button" wire:click="openBatchEditModal" class="flex-1 sm:flex-initial px-3 py-1.5 rounded-xl bg-up-primary hover:bg-up-primary/90 text-white font-bold text-xs flex items-center justify-center gap-1.5 transition active:scale-95 cursor-pointer shadow-sm min-h-[36px]">
                                <span>✏️ Edit ({{ count($selectedKategoriIds) }})</span>
                            </button>
                            <div class="inline-flex rounded-xl bg-white/5 border border-white/10 p-0.5">
                                <button type="button" wire:click="batchSetStatus(true)" class="px-2.5 py-1 rounded-lg text-xs font-semibold text-up-mint hover:bg-up-mint/15 transition cursor-pointer min-h-[32px] flex items-center">
                                    Set Aktif
                                </button>
                                <button type="button" wire:click="batchSetStatus(false)" class="px-2.5 py-1 rounded-lg text-xs font-semibold text-ink-300 hover:bg-white/10 transition cursor-pointer min-h-[32px] flex items-center">
                                    Set Nonaktif
                                </button>
                            </div>
                            <button type="button" wire:click="batchHapus" wire:confirm="Yakin ingin menghapus / menonaktifkan {{ count($selectedKategoriIds) }} kategori terpilih?" class="px-3 py-1.5 rounded-xl bg-up-red/15 hover:bg-up-red/25 text-up-red border border-up-red/30 font-bold text-xs flex items-center justify-center gap-1.5 transition active:scale-95 cursor-pointer min-h-[36px]">
                                <span>🗑️ Hapus</span>
                            </button>
                            <button type="button" wire:click="clearSelection" class="px-2.5 py-1.5 rounded-xl bg-white/5 hover:bg-white/10 text-ink-300 text-xs font-semibold transition cursor-pointer min-h-[36px] flex items-center">
                                ✕ Batal
                            </button>
                        </div>
                    </div>
                @endif
                <x-prism.glass-card title="Katalog Kategori Berjenjang" subtitle="Kelola kategori utama dan sub-kategori untuk pengelompokan produk">
                    <!-- Mobile Card View (< md) -->
                    <div class="block md:hidden space-y-2.5">
                        <div class="flex items-center justify-between px-1 py-1 text-xs text-ink-400">
                            <label class="flex items-center gap-2 cursor-pointer select-none">
                                <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg hover:bg-white/5">
                                    <input type="checkbox"
                                           wire:click="toggleSelectAll('kategori', @js($kategoriList->pluck('id')->all()))"
                                           @checked(count($selectedKategoriIds) > 0 && count($selectedKategoriIds) === count($kategoriList))
                                           class="w-4.5 h-4.5 rounded border border-white/20 bg-ink-900 text-up-primary accent-up-primary focus:ring-up-primary/40 cursor-pointer inline-block align-middle transition-transform active:scale-90">
                                </span>
                                <span class="font-semibold text-white">Pilih Semua ({{ count($kategoriList) }})</span>
                            </label>
                            <span class="text-[11px] font-mono tabular-nums text-ink-400">{{ count($selectedKategoriIds) }} dipilih</span>
                        </div>

                        @forelse($kategoriList as $k)
                            @php $isKategoriSelected = in_array($k->id, $selectedKategoriIds, true); @endphp
                            <div class="p-3.5 rounded-2xl border transition-all {{ $isKategoriSelected ? 'bg-up-primary/10 border-up-primary/40 shadow-sm shadow-up-primary/10' : 'bg-white/[0.02] border-white/5 hover:border-white/10' }}">
                                <div class="flex items-start gap-3">
                                    <label class="inline-flex items-center justify-center w-9 h-9 -m-1 rounded-xl hover:bg-white/5 cursor-pointer flex-shrink-0">
                                        <input type="checkbox"
                                               wire:model.live="selectedKategoriIds"
                                               value="{{ $k->id }}"
                                               class="w-4.5 h-4.5 rounded border border-white/20 bg-ink-900 text-up-primary accent-up-primary focus:ring-up-primary/40 cursor-pointer inline-block align-middle transition-transform active:scale-90">
                                    </label>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center justify-between gap-2">
                                            @php $kDepth = $k->tree_depth ?? $k->depth ?? 0; @endphp
                                            <div class="flex items-center gap-1.5 truncate {{ $kDepth >= 2 ? 'pl-4' : ($kDepth === 1 ? 'pl-2' : '') }}">
                                                @if($kDepth >= 2)
                                                    <span class="text-ink-500 text-xs font-mono select-none">↳↳</span>
                                                    <span class="font-medium text-ink-200 text-xs truncate">{{ $k->nama }}</span>
                                                @elseif($kDepth === 1)
                                                    <span class="text-ink-400 text-xs select-none">↳</span>
                                                    <span class="font-semibold text-white text-xs truncate">{{ $k->nama }}</span>
                                                @else
                                                    <span class="text-sm">{{ $k->icon ?? '📁' }}</span>
                                                    <span class="font-bold text-white text-xs truncate">{{ $k->nama }}</span>
                                                @endif
                                            </div>
                                            <button wire:click="toggleKategoriStatus({{ $k->id }})" class="cursor-pointer flex-shrink-0">
                                                <x-prism.status-pill :status="$k->is_active ? 'active' : 'inactive'" :label="$k->is_active ? 'Aktif' : 'Nonaktif'" size="xs" />
                                            </button>
                                        </div>

                                        <div class="flex flex-wrap items-center gap-1.5 mt-1.5">
                                            @if($k->is_default || $k->slug === 'umum')
                                                <span class="px-2 py-0.5 rounded bg-emerald-500/15 text-[10px] text-emerald-400 font-semibold border border-emerald-500/20">Default</span>
                                            @elseif($kDepth >= 2)
                                                <span class="px-2 py-0.5 rounded bg-purple-500/10 text-[10px] text-purple-400 border border-purple-500/20 font-medium">Sub-sub dari {{ $k->parent?->nama }}</span>
                                            @elseif($kDepth === 1)
                                                <span class="px-2 py-0.5 rounded bg-white/5 text-[10px] text-ink-300">Sub dari {{ $k->parent?->nama }}</span>
                                            @else
                                                <span class="px-2 py-0.5 rounded bg-up-primary/15 text-[10px] text-up-primary font-semibold">Kategori Utama</span>
                                            @endif
                                            <span class="font-mono text-[10px] text-ink-400">#{{ $k->urutan }}</span>
                                            <span class="font-mono text-[10px] text-ink-500 truncate max-w-[120px]">{{ $k->slug }}</span>
                                        </div>

                                        <div class="flex items-center justify-between pt-2.5 mt-2.5 border-t border-white/5">
                                            <span class="text-[11px] text-ink-400 font-medium">
                                                Produk: <span class="font-bold tabular-nums {{ $k->produk_count > 0 ? 'text-up-mint' : 'text-ink-500' }}">{{ $k->produk_count }}</span>
                                            </span>
                                            <div class="flex items-center gap-3">
                                                <button wire:click="openKategoriModal({{ $k->id }})" class="text-up-primary hover:underline font-semibold text-xs cursor-pointer">✏️ Edit</button>
                                                @if($k->is_default || $k->slug === 'umum')
                                                    <span class="text-ink-500 text-xs cursor-not-allowed" title="Kategori default sistem dilindungi">🔒 Default</span>
                                                @else
                                                    <button wire:click="hapusKategori({{ $k->id }})" wire:confirm="Hapus kategori ini? Semua produk terkait otomatis dialihkan ke kategori default Umum." class="text-up-red hover:underline text-xs cursor-pointer">🗑️ Hapus</button>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="py-8 text-center text-ink-500 text-xs">Belum ada kategori produk. Klik "+ Kategori Baru" untuk menambahkan.</div>
                        @endforelse
                    </div>

                    <!-- Desktop Dual-Scroll Table (>= md) -->
                    <div class="hidden md:block">
                        <x-prism.dual-scroll>
                            <table class="w-full text-left text-xs text-ink-200 min-w-[760px] whitespace-nowrap">
                                <thead class="text-ink-400 border-b border-white/10 uppercase text-[10px]">
                                    <tr>
                                        <th class="py-2.5 px-3 w-10 text-center">
                                            <label class="inline-flex items-center justify-center w-8 h-8 rounded hover:bg-white/5 cursor-pointer">
                                                <input type="checkbox"
                                                       wire:click="toggleSelectAll('kategori', @js($kategoriList->pluck('id')->all()))"
                                                       @checked(count($selectedKategoriIds) > 0 && count($selectedKategoriIds) === count($kategoriList))
                                                       class="w-4.5 h-4.5 rounded border border-white/20 bg-ink-900 text-up-primary accent-up-primary focus:ring-up-primary/40 cursor-pointer inline-block align-middle transition-transform active:scale-90">
                                            </label>
                                        </th>
                                        <th class="py-2.5 px-3">Urutan</th>
                                        <th class="py-2.5 px-3">Nama Kategori</th>
                                        <th class="py-2.5 px-3">Slug / Path</th>
                                        <th class="py-2.5 px-3">Tipe / Induk</th>
                                        <th class="py-2.5 px-3 text-center">Jml Produk</th>
                                        <th class="py-2.5 px-3 text-center">Status</th>
                                        <th class="py-2.5 px-3 text-right">
                                            @if(count($selectedKategoriIds) > 0)
                                                <div class="inline-flex items-center gap-1.5">
                                                    <button type="button" wire:click="openBatchEditModal" class="text-up-primary font-bold hover:underline" title="Batch Edit">✏️ Edit ({{ count($selectedKategoriIds) }})</button>
                                                    <span class="text-ink-600">|</span>
                                                    <button type="button" wire:click="batchHapus" wire:confirm="Hapus {{ count($selectedKategoriIds) }} item terpilih?" class="text-up-red font-bold hover:underline" title="Batch Hapus">🗑️ Hapus</button>
                                                </div>
                                            @else
                                                Aksi
                                            @endif
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-white/5">
                                    @forelse($kategoriList as $k)
                                        <tr draggable="true"
                                            data-kategori-id="{{ $k->id }}"
                                            class="hover:bg-white/[0.02] transition-colors cursor-move {{ in_array($k->id, $selectedKategoriIds, true) ? 'bg-up-primary/10' : '' }}"
                                            ondragstart="window.__katDragStart(event, {{ $k->id }})"
                                            ondragover="window.__katDragOver(event)"
                                            ondrop="window.__katDrop(event, {{ $k->id }})"
                                            ondragend="window.__katDragEnd(event)">
                                            <td class="py-2.5 px-3 text-center">
                                                <label class="inline-flex items-center justify-center w-8 h-8 rounded hover:bg-white/5 cursor-pointer">
                                                    <input type="checkbox"
                                                           wire:model.live="selectedKategoriIds"
                                                           value="{{ $k->id }}"
                                                           class="w-4.5 h-4.5 rounded border border-white/20 bg-ink-900 text-up-primary accent-up-primary focus:ring-up-primary/40 cursor-pointer inline-block align-middle transition-transform active:scale-90">
                                                </label>
                                            </td>
                                            <td class="py-2.5 px-3 font-mono text-ink-400">{{ $k->urutan }}</td>
                                            <td class="py-2.5 px-3">
                                                @php $kDepth = $k->tree_depth ?? $k->depth ?? 0; @endphp
                                                @if($kDepth >= 2)
                                                    <div class="flex items-center gap-1.5 pl-10">
                                                        <span class="text-ink-500 font-mono text-xs select-none">↳↳</span>
                                                        <span class="font-normal text-ink-200">{{ $k->nama }}</span>
                                                    </div>
                                                @elseif($kDepth === 1)
                                                    <div class="flex items-center gap-1.5 pl-5">
                                                        <span class="text-ink-400 select-none">↳</span>
                                                        <span class="font-medium text-white">{{ $k->nama }}</span>
                                                    </div>
                                                @else
                                                    <div class="flex items-center gap-2 font-bold text-white">
                                                        <span>{{ $k->icon ?? '📁' }}</span>
                                                        <span>{{ $k->nama }}</span>
                                                    </div>
                                                @endif
                                            </td>
                                            <td class="py-2.5 px-3 font-mono text-[11px] text-ink-400">{{ $k->slug }}</td>
                                            <td class="py-2.5 px-3">
                                                @if($kDepth >= 2)
                                                    <span class="px-2 py-0.5 rounded bg-purple-500/10 text-[10px] text-purple-400 border border-purple-500/20 font-medium">Sub-sub dari {{ $k->parent?->nama }}</span>
                                                @elseif($kDepth === 1)
                                                    <span class="px-2 py-0.5 rounded bg-white/5 text-[10px] text-ink-300">Sub dari {{ $k->parent?->nama }}</span>
                                                @else
                                                    <span class="px-2 py-0.5 rounded bg-up-primary/15 text-[10px] text-up-primary font-semibold">Kategori Utama</span>
                                                @endif
                                            </td>
                                            <td class="py-2.5 px-3 text-center font-bold tabular-nums {{ $k->produk_count > 0 ? 'text-up-mint' : 'text-ink-500' }}">
                                                {{ $k->produk_count }}
                                            </td>
                                            <td class="py-2.5 px-3 text-center">
                                                <button wire:click="toggleKategoriStatus({{ $k->id }})" class="cursor-pointer">
                                                    <x-prism.status-pill :status="$k->is_active ? 'active' : 'inactive'" :label="$k->is_active ? 'Aktif' : 'Nonaktif'" />
                                                </button>
                                            </td>
                                            <td class="py-2.5 px-3 text-right space-x-2">
                                                <button wire:click="openKategoriModal({{ $k->id }})" class="text-up-primary hover:underline font-semibold text-xs cursor-pointer">Edit</button>
                                                @if($k->is_default || $k->slug === 'umum')
                                                    <span class="text-ink-500 text-xs cursor-not-allowed" title="Kategori default sistem dilindungi">🔒 Default</span>
                                                @else
                                                    <button wire:click="hapusKategori({{ $k->id }})" wire:confirm="Hapus kategori ini? Semua produk terkait otomatis dialihkan ke kategori default Umum." class="text-up-red hover:underline text-xs cursor-pointer">Hapus</button>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="8" class="py-6 text-center text-ink-500">Belum ada kategori produk. Klik "+ Kategori Baru" untuk menambahkan.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </x-prism.dual-scroll>
                    </div>
                </x-prism.glass-card>

                    <script>
                        (function () {
                            let draggedId = null;
                            let draggedRow = null;
                            window.__katDragStart = function (e, id) {
                                draggedId = id;
                                draggedRow = e.currentTarget;
                                e.dataTransfer.effectAllowed = 'move';
                                e.dataTransfer.setData('text/plain', String(id));
                                if (draggedRow) draggedRow.classList.add('opacity-50');
                            };
                            window.__katDragOver = function (e) {
                                e.preventDefault();
                                e.dataTransfer.dropEffect = 'move';
                                const row = e.currentTarget;
                                if (row && row !== draggedRow) {
                                    row.classList.add('border-t-2', 'border-up-primary');
                                }
                            };
                            window.__katDrop = function (e, targetId) {
                                e.preventDefault();
                                const row = e.currentTarget;
                                if (row) row.classList.remove('border-t-2', 'border-up-primary');
                                if (!draggedId || draggedId === targetId) return;
                                const tbody = row.closest('tbody');
                                if (!tbody) return;
                                const draggedEl = tbody.querySelector('tr[data-kategori-id="' + draggedId + '"]');
                                const targetEl = tbody.querySelector('tr[data-kategori-id="' + targetId + '"]');
                                if (draggedEl && targetEl && draggedEl !== targetEl) {
                                    tbody.insertBefore(draggedEl, targetEl);
                                }
                                const newOrder = Array.from(tbody.querySelectorAll('tr[data-kategori-id]'))
                                    .map(r => parseInt(r.getAttribute('data-kategori-id'), 10))
                                    .filter(n => !isNaN(n));
                                if (newOrder.length > 0 && window.Livewire) {
                                    // Resolve THIS table's component by walking up to its own root
                                    // element. The layout renders NotificationCenter before the
                                    // slot, so a document-wide [wire:id] lookup picks the wrong one.
                                    let rootEl = tbody;
                                    while (rootEl && !rootEl.hasAttribute('wire:id')) rootEl = rootEl.parentElement;
                                    const comp = rootEl ? window.Livewire.find(rootEl.getAttribute('wire:id')) : null;
                                    if (comp) comp.call('reorderKategori', newOrder);
                                }
                            };
                            window.__katDragEnd = function (e) {
                                if (draggedRow) draggedRow.classList.remove('opacity-50');
                                document.querySelectorAll('tr[data-kategori-id]').forEach(r => r.classList.remove('border-t-2', 'border-up-primary'));
                                draggedId = null;
                                draggedRow = null;
                            };
                        })();
                    </script>

            <!-- SUB-TAB 2: BRAND PART -->
            @elseif($masterProdukSubTab === 'brand')
                @if(count($selectedBrandIds) > 0)
                    <div class="mb-3 p-3 bg-up-primary/15 border border-up-primary/30 rounded-2xl flex flex-wrap items-center justify-between gap-3 shadow-lg backdrop-blur-md">
                        <div class="flex items-center gap-2.5">
                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-xl bg-up-primary text-white font-bold text-xs shadow-sm tabular-nums">
                                {{ count($selectedBrandIds) }}
                            </span>
                            <span class="text-xs font-bold text-white">Brand Part Terpilih</span>
                        </div>
                        <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap w-full sm:w-auto justify-end">
                            <button type="button" wire:click="openBatchEditModal" class="flex-1 sm:flex-initial px-3 py-1.5 rounded-xl bg-up-primary hover:bg-up-primary/90 text-white font-bold text-xs flex items-center justify-center gap-1.5 transition active:scale-95 cursor-pointer shadow-sm min-h-[36px]">
                                <span>✏️ Edit ({{ count($selectedBrandIds) }})</span>
                            </button>
                            <div class="inline-flex rounded-xl bg-white/5 border border-white/10 p-0.5">
                                <button type="button" wire:click="batchSetStatus(true)" class="px-2.5 py-1 rounded-lg text-xs font-semibold text-up-mint hover:bg-up-mint/15 transition cursor-pointer min-h-[32px] flex items-center">
                                    Set Aktif
                                </button>
                                <button type="button" wire:click="batchSetStatus(false)" class="px-2.5 py-1 rounded-lg text-xs font-semibold text-ink-300 hover:bg-white/10 transition cursor-pointer min-h-[32px] flex items-center">
                                    Set Nonaktif
                                </button>
                            </div>
                            <button type="button" wire:click="batchHapus" wire:confirm="Yakin ingin menghapus / menonaktifkan {{ count($selectedBrandIds) }} brand part terpilih?" class="px-3 py-1.5 rounded-xl bg-up-red/15 hover:bg-up-red/25 text-up-red border border-up-red/30 font-bold text-xs flex items-center justify-center gap-1.5 transition active:scale-95 cursor-pointer min-h-[36px]">
                                <span>🗑️ Hapus</span>
                            </button>
                            <button type="button" wire:click="clearSelection" class="px-2.5 py-1.5 rounded-xl bg-white/5 hover:bg-white/10 text-ink-300 text-xs font-semibold transition cursor-pointer min-h-[36px] flex items-center">
                                ✕ Batal
                            </button>
                        </div>
                    </div>
                @endif
                <x-prism.glass-card title="Master Brand Part (Pabrikan Sparepart)" subtitle="Kelola merk pabrikan suku cadang (Brand Part) seperti Olike, Hippo, Shinetsu, Vizz, dll">
                    <!-- Mobile Card View (< md) -->
                    <div class="block md:hidden space-y-2.5">
                        <div class="flex items-center justify-between px-1 py-1 text-xs text-ink-400">
                            <label class="flex items-center gap-2 cursor-pointer select-none">
                                <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg hover:bg-white/5">
                                    <input type="checkbox"
                                           wire:click="toggleSelectAll('brand', @js($brandList->pluck('id')->all()))"
                                           @checked(count($selectedBrandIds) > 0 && count($selectedBrandIds) === count($brandList))
                                           class="w-4.5 h-4.5 rounded border border-white/20 bg-ink-900 text-up-primary accent-up-primary focus:ring-up-primary/40 cursor-pointer inline-block align-middle transition-transform active:scale-90">
                                </span>
                                <span class="font-semibold text-white">Pilih Semua ({{ count($brandList) }})</span>
                            </label>
                            <span class="text-[11px] font-mono tabular-nums text-ink-400">{{ count($selectedBrandIds) }} dipilih</span>
                        </div>

                        @forelse($brandList as $b)
                            @php $isBrandSelected = in_array($b->id, $selectedBrandIds, true); @endphp
                            <div class="p-3.5 rounded-2xl border transition-all {{ $isBrandSelected ? 'bg-up-primary/10 border-up-primary/40 shadow-sm shadow-up-primary/10' : 'bg-white/[0.02] border-white/5 hover:border-white/10' }}">
                                <div class="flex items-start gap-3">
                                    <label class="inline-flex items-center justify-center w-9 h-9 -m-1 rounded-xl hover:bg-white/5 cursor-pointer flex-shrink-0">
                                        <input type="checkbox"
                                               wire:model.live="selectedBrandIds"
                                               value="{{ $b->id }}"
                                               class="w-4.5 h-4.5 rounded border border-white/20 bg-ink-900 text-up-primary accent-up-primary focus:ring-up-primary/40 cursor-pointer inline-block align-middle transition-transform active:scale-90">
                                    </label>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-1.5 truncate">
                                                <span class="text-sm">🏷️</span>
                                                <span class="font-bold text-white text-xs truncate">{{ $b->nama }}</span>
                                                @if($b->is_default || $b->nama === 'Tanpa Merek')
                                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-semibold bg-emerald-500/15 text-emerald-400 border border-emerald-500/20">Default</span>
                                                @endif
                                            </div>
                                            <button wire:click="toggleBrandStatus({{ $b->id }})" class="cursor-pointer flex-shrink-0">
                                                <x-prism.status-pill :status="$b->is_active ? 'active' : 'inactive'" :label="$b->is_active ? 'Aktif' : 'Nonaktif'" size="xs" />
                                            </button>
                                        </div>

                                        @if($b->keterangan)
                                            <p class="text-[11px] text-ink-400 mt-1 line-clamp-2 leading-relaxed">{{ $b->keterangan }}</p>
                                        @endif

                                        <div class="flex items-center justify-between pt-2.5 mt-2.5 border-t border-white/5">
                                            <span class="text-[11px] text-ink-400 font-medium">
                                                Produk: <span class="font-bold tabular-nums {{ $b->produk_count > 0 ? 'text-up-mint' : 'text-ink-500' }}">{{ $b->produk_count }}</span>
                                            </span>
                                            <div class="flex items-center gap-3">
                                                <button wire:click="openBrandModal({{ $b->id }})" class="text-up-primary hover:underline font-semibold text-xs cursor-pointer">✏️ Edit</button>
                                                @if($b->is_default || $b->nama === 'Tanpa Merek')
                                                    <span class="text-ink-500 text-xs cursor-not-allowed" title="Brand default sistem dilindungi">🔒 Default</span>
                                                @else
                                                    <button wire:click="hapusBrand({{ $b->id }})" wire:confirm="Hapus brand part ini? Semua produk terkait otomatis dialihkan ke brand default Tanpa Merek." class="text-up-red hover:underline text-xs cursor-pointer">🗑️ Hapus</button>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="py-8 text-center text-ink-500 text-xs">Belum ada data brand part.</div>
                        @endforelse
                    </div>

                    <!-- Desktop Dual-Scroll Table (>= md) -->
                    <div class="hidden md:block">
                        <x-prism.dual-scroll>
                            <table class="w-full text-left text-xs text-ink-200 min-w-[760px] whitespace-nowrap">
                                <thead class="text-ink-400 border-b border-white/10 uppercase text-[10px]">
                                    <tr>
                                        <th class="py-2.5 px-3 w-10 text-center">
                                            <label class="inline-flex items-center justify-center w-8 h-8 rounded hover:bg-white/5 cursor-pointer">
                                                <input type="checkbox"
                                                       wire:click="toggleSelectAll('brand', @js($brandList->pluck('id')->all()))"
                                                       @checked(count($selectedBrandIds) > 0 && count($selectedBrandIds) === count($brandList))
                                                       class="w-4.5 h-4.5 rounded border border-white/20 bg-ink-900 text-up-primary accent-up-primary focus:ring-up-primary/40 cursor-pointer inline-block align-middle transition-transform active:scale-90">
                                            </label>
                                        </th>
                                        <th class="py-2.5 px-3">Nama Brand Part</th>
                                        <th class="py-2.5 px-3">Keterangan</th>
                                        <th class="py-2.5 px-3 text-center">Jml Produk</th>
                                        <th class="py-2.5 px-3 text-center">Status</th>
                                        <th class="py-2.5 px-3 text-right">
                                            @if(count($selectedBrandIds) > 0)
                                                <div class="inline-flex items-center gap-1.5">
                                                    <button type="button" wire:click="openBatchEditModal" class="text-up-primary font-bold hover:underline" title="Batch Edit">✏️ Edit ({{ count($selectedBrandIds) }})</button>
                                                    <span class="text-ink-600">|</span>
                                                    <button type="button" wire:click="batchHapus" wire:confirm="Hapus {{ count($selectedBrandIds) }} brand terpilih?" class="text-up-red font-bold hover:underline" title="Batch Hapus">🗑️ Hapus</button>
                                                </div>
                                            @else
                                                Aksi
                                            @endif
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-white/5">
                                    @forelse($brandList as $b)
                                        <tr class="hover:bg-white/[0.02] transition-colors {{ in_array($b->id, $selectedBrandIds, true) ? 'bg-up-primary/10' : '' }}">
                                            <td class="py-2.5 px-3 text-center">
                                                <label class="inline-flex items-center justify-center w-8 h-8 rounded hover:bg-white/5 cursor-pointer">
                                                    <input type="checkbox"
                                                           wire:model.live="selectedBrandIds"
                                                           value="{{ $b->id }}"
                                                           class="w-4.5 h-4.5 rounded border border-white/20 bg-ink-900 text-up-primary accent-up-primary focus:ring-up-primary/40 cursor-pointer inline-block align-middle transition-transform active:scale-90">
                                                </label>
                                            </td>
                                            <td class="py-2.5 px-3 font-bold text-white">
                                                {{ $b->nama }}
                                                @if($b->is_default || $b->nama === 'Tanpa Merek')
                                                    <span class="ml-1.5 px-1.5 py-0.5 rounded text-[9px] font-semibold bg-emerald-500/15 text-emerald-400 border border-emerald-500/20">Default</span>
                                                @endif
                                            </td>
                                            <td class="py-2.5 px-3 text-ink-400">{{ $b->keterangan ?? '—' }}</td>
                                            <td class="py-2.5 px-3 text-center font-bold tabular-nums {{ $b->produk_count > 0 ? 'text-up-mint' : 'text-ink-500' }}">
                                                {{ $b->produk_count }}
                                            </td>
                                            <td class="py-2.5 px-3 text-center">
                                                <button wire:click="toggleBrandStatus({{ $b->id }})" class="cursor-pointer">
                                                    <x-prism.status-pill :status="$b->is_active ? 'active' : 'inactive'" :label="$b->is_active ? 'Aktif' : 'Nonaktif'" />
                                                </button>
                                            </td>
                                            <td class="py-2.5 px-3 text-right space-x-2">
                                                <button wire:click="openBrandModal({{ $b->id }})" class="text-up-primary hover:underline font-semibold text-xs cursor-pointer">Edit</button>
                                                @if($b->is_default || $b->nama === 'Tanpa Merek')
                                                    <span class="text-ink-500 text-xs cursor-not-allowed" title="Brand default sistem dilindungi">🔒 Default</span>
                                                @else
                                                    <button wire:click="hapusBrand({{ $b->id }})" wire:confirm="Hapus brand part ini? Semua produk terkait otomatis dialihkan ke brand default Tanpa Merek." class="text-up-red hover:underline text-xs cursor-pointer">Hapus</button>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="py-6 text-center text-ink-500">Belum ada data brand part.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </x-prism.dual-scroll>
                    </div>
                </x-prism.glass-card>

            <!-- SUB-TAB 3: KUALITAS -->
            @elseif($masterProdukSubTab === 'kualitas')
                @if(count($selectedKualitasIds) > 0)
                    <div class="mb-3 p-3 bg-up-primary/15 border border-up-primary/30 rounded-2xl flex flex-wrap items-center justify-between gap-3 shadow-lg backdrop-blur-md">
                        <div class="flex items-center gap-2.5">
                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-xl bg-up-primary text-white font-bold text-xs shadow-sm tabular-nums">
                                {{ count($selectedKualitasIds) }}
                            </span>
                            <span class="text-xs font-bold text-white">Tingkat Kualitas Terpilih</span>
                        </div>
                        <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap w-full sm:w-auto justify-end">
                            <button type="button" wire:click="openBatchEditModal" class="flex-1 sm:flex-initial px-3 py-1.5 rounded-xl bg-up-primary hover:bg-up-primary/90 text-white font-bold text-xs flex items-center justify-center gap-1.5 transition active:scale-95 cursor-pointer shadow-sm min-h-[36px]">
                                <span>✏️ Edit ({{ count($selectedKualitasIds) }})</span>
                            </button>
                            <div class="inline-flex rounded-xl bg-white/5 border border-white/10 p-0.5">
                                <button type="button" wire:click="batchSetStatus(true)" class="px-2.5 py-1 rounded-lg text-xs font-semibold text-up-mint hover:bg-up-mint/15 transition cursor-pointer min-h-[32px] flex items-center">
                                    Set Aktif
                                </button>
                                <button type="button" wire:click="batchSetStatus(false)" class="px-2.5 py-1 rounded-lg text-xs font-semibold text-ink-300 hover:bg-white/10 transition cursor-pointer min-h-[32px] flex items-center">
                                    Set Nonaktif
                                </button>
                            </div>
                            <button type="button" wire:click="batchHapus" wire:confirm="Yakin ingin menghapus / menonaktifkan {{ count($selectedKualitasIds) }} tingkat kualitas terpilih?" class="px-3 py-1.5 rounded-xl bg-up-red/15 hover:bg-up-red/25 text-up-red border border-up-red/30 font-bold text-xs flex items-center justify-center gap-1.5 transition active:scale-95 cursor-pointer min-h-[36px]">
                                <span>🗑️ Hapus</span>
                            </button>
                            <button type="button" wire:click="clearSelection" class="px-2.5 py-1.5 rounded-xl bg-white/5 hover:bg-white/10 text-ink-300 text-xs font-semibold transition cursor-pointer min-h-[36px] flex items-center">
                                ✕ Batal
                            </button>
                        </div>
                    </div>
                @endif
                <x-prism.glass-card title="Master Tingkat Kualitas" subtitle="Klasifikasi kualitas suku cadang (Original, Grade A, OEM, dll)">
                    <!-- Mobile Card View (< md) -->
                    <div class="block md:hidden space-y-2.5">
                        <div class="flex items-center justify-between px-1 py-1 text-xs text-ink-400">
                            <label class="flex items-center gap-2 cursor-pointer select-none">
                                <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg hover:bg-white/5">
                                    <input type="checkbox"
                                           wire:click="toggleSelectAll('kualitas', @js($kualitasList->pluck('id')->all()))"
                                           @checked(count($selectedKualitasIds) > 0 && count($selectedKualitasIds) === count($kualitasList))
                                           class="w-4.5 h-4.5 rounded border border-white/20 bg-ink-900 text-up-primary accent-up-primary focus:ring-up-primary/40 cursor-pointer inline-block align-middle transition-transform active:scale-90">
                                </span>
                                <span class="font-semibold text-white">Pilih Semua ({{ count($kualitasList) }})</span>
                            </label>
                            <span class="text-[11px] font-mono tabular-nums text-ink-400">{{ count($selectedKualitasIds) }} dipilih</span>
                        </div>

                        @forelse($kualitasList as $k)
                            @php $isKualitasSelected = in_array($k->id, $selectedKualitasIds, true); @endphp
                            <div class="p-3.5 rounded-2xl border transition-all {{ $isKualitasSelected ? 'bg-up-primary/10 border-up-primary/40 shadow-sm shadow-up-primary/10' : 'bg-white/[0.02] border-white/5 hover:border-white/10' }}">
                                <div class="flex items-start gap-3">
                                    <label class="inline-flex items-center justify-center w-9 h-9 -m-1 rounded-xl hover:bg-white/5 cursor-pointer flex-shrink-0">
                                        <input type="checkbox"
                                               wire:model.live="selectedKualitasIds"
                                               value="{{ $k->id }}"
                                               class="w-4.5 h-4.5 rounded border border-white/20 bg-ink-900 text-up-primary accent-up-primary focus:ring-up-primary/40 cursor-pointer inline-block align-middle transition-transform active:scale-90">
                                    </label>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-1.5 truncate">
                                                <span class="text-sm">⭐</span>
                                                <span class="font-bold text-white text-xs truncate">{{ $k->nama }}</span>
                                            </div>
                                            <button wire:click="toggleKualitasStatus({{ $k->id }})" class="cursor-pointer flex-shrink-0">
                                                <x-prism.status-pill :status="$k->is_active ? 'active' : 'inactive'" :label="$k->is_active ? 'Aktif' : 'Nonaktif'" size="xs" />
                                            </button>
                                        </div>

                                        <div class="flex flex-wrap items-center gap-1.5 mt-1.5">
                                            @if($k->brand)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-up-primary/20 text-up-primary border border-up-primary/30">
                                                    <span>🏷️</span> {{ $k->brand->nama }}
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium bg-white/5 text-ink-400 border border-white/10">
                                                    Universal
                                                </span>
                                            @endif
                                        </div>

                                        @if($k->keterangan)
                                            <p class="text-[11px] text-ink-400 mt-1 line-clamp-2 leading-relaxed">{{ $k->keterangan }}</p>
                                        @endif

                                        <div class="flex items-center justify-between pt-2.5 mt-2.5 border-t border-white/5">
                                            <span class="text-[11px] text-ink-400 font-medium">
                                                Produk: <span class="font-bold tabular-nums {{ $k->produk_count > 0 ? 'text-up-mint' : 'text-ink-500' }}">{{ $k->produk_count }}</span>
                                            </span>
                                            <div class="flex items-center gap-3">
                                                <button wire:click="openKualitasModal({{ $k->id }})" class="text-up-primary hover:underline font-semibold text-xs cursor-pointer">✏️ Edit</button>
                                                @if($k->is_default || ($k->nama === 'Standar' && $k->brand_id === null))
                                                    <span class="text-ink-500 text-xs cursor-not-allowed" title="Kualitas default sistem dilindungi">🔒 Default</span>
                                                @else
                                                    <button wire:click="hapusKualitas({{ $k->id }})" wire:confirm="Hapus kualitas ini? Semua produk terkait otomatis dialihkan ke kualitas default Standar." class="text-up-red hover:underline text-xs cursor-pointer">🗑️ Hapus</button>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="py-8 text-center text-ink-500 text-xs">Belum ada data tingkat kualitas.</div>
                        @endforelse
                    </div>

                    <!-- Desktop Dual-Scroll Table (>= md) -->
                    <div class="hidden md:block">
                        <x-prism.dual-scroll>
                            <table class="w-full text-left text-xs text-ink-200 min-w-[760px] whitespace-nowrap">
                                <thead class="text-ink-400 border-b border-white/10 uppercase text-[10px]">
                                    <tr>
                                        <th class="py-2.5 px-3 w-10 text-center">
                                            <label class="inline-flex items-center justify-center w-8 h-8 rounded hover:bg-white/5 cursor-pointer">
                                                <input type="checkbox"
                                                       wire:click="toggleSelectAll('kualitas', @js($kualitasList->pluck('id')->all()))"
                                                       @checked(count($selectedKualitasIds) > 0 && count($selectedKualitasIds) === count($kualitasList))
                                                       class="w-4.5 h-4.5 rounded border border-white/20 bg-ink-900 text-up-primary accent-up-primary focus:ring-up-primary/40 cursor-pointer inline-block align-middle transition-transform active:scale-90">
                                            </label>
                                        </th>
                                        <th class="py-2.5 px-3">Tingkat Kualitas</th>
                                        <th class="py-2.5 px-3">Brand Part Induk</th>
                                        <th class="py-2.5 px-3">Keterangan</th>
                                        <th class="py-2.5 px-3 text-center">Jml Produk</th>
                                        <th class="py-2.5 px-3 text-center">Status</th>
                                        <th class="py-2.5 px-3 text-right">
                                            @if(count($selectedKualitasIds) > 0)
                                                <div class="inline-flex items-center gap-1.5">
                                                    <button type="button" wire:click="openBatchEditModal" class="text-up-primary font-bold hover:underline" title="Batch Edit">✏️ Edit ({{ count($selectedKualitasIds) }})</button>
                                                    <span class="text-ink-600">|</span>
                                                    <button type="button" wire:click="batchHapus" wire:confirm="Hapus {{ count($selectedKualitasIds) }} kualitas terpilih?" class="text-up-red font-bold hover:underline" title="Batch Hapus">🗑️ Hapus</button>
                                                </div>
                                            @else
                                                Aksi
                                            @endif
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-white/5">
                                    @forelse($kualitasList as $k)
                                        <tr class="hover:bg-white/[0.02] transition-colors {{ in_array($k->id, $selectedKualitasIds, true) ? 'bg-up-primary/10' : '' }}">
                                            <td class="py-2.5 px-3 text-center">
                                                <label class="inline-flex items-center justify-center w-8 h-8 rounded hover:bg-white/5 cursor-pointer">
                                                    <input type="checkbox"
                                                           wire:model.live="selectedKualitasIds"
                                                           value="{{ $k->id }}"
                                                           class="w-4.5 h-4.5 rounded border border-white/20 bg-ink-900 text-up-primary accent-up-primary focus:ring-up-primary/40 cursor-pointer inline-block align-middle transition-transform active:scale-90">
                                                </label>
                                            </td>
                                            <td class="py-2.5 px-3 font-bold text-white">
                                                {{ $k->nama }}
                                                @if($k->is_default || ($k->nama === 'Standar' && $k->brand_id === null))
                                                    <span class="ml-1.5 px-1.5 py-0.5 rounded text-[9px] font-semibold bg-emerald-500/15 text-emerald-400 border border-emerald-500/20">Default</span>
                                                @endif
                                            </td>
                                            <td class="py-2.5 px-3">
                                                @if($k->brand)
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-up-primary/20 text-up-primary border border-up-primary/30">
                                                        <span>🏷️</span> {{ $k->brand->nama }}
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium bg-white/5 text-ink-400 border border-white/10">
                                                        Universal
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="py-2.5 px-3 text-ink-400">{{ $k->keterangan ?? '—' }}</td>
                                            <td class="py-2.5 px-3 text-center font-bold tabular-nums {{ $k->produk_count > 0 ? 'text-up-mint' : 'text-ink-500' }}">
                                                {{ $k->produk_count }}
                                            </td>
                                            <td class="py-2.5 px-3 text-center">
                                                <button wire:click="toggleKualitasStatus({{ $k->id }})" class="cursor-pointer">
                                                    <x-prism.status-pill :status="$k->is_active ? 'active' : 'inactive'" :label="$k->is_active ? 'Aktif' : 'Nonaktif'" />
                                                </button>
                                            </td>
                                            <td class="py-2.5 px-3 text-right space-x-2">
                                                <button wire:click="openKualitasModal({{ $k->id }})" class="text-up-primary hover:underline font-semibold text-xs cursor-pointer">Edit</button>
                                                @if($k->is_default || ($k->nama === 'Standar' && $k->brand_id === null))
                                                    <span class="text-ink-500 text-xs cursor-not-allowed" title="Kualitas default sistem dilindungi">🔒 Default</span>
                                                @else
                                                    <button wire:click="hapusKualitas({{ $k->id }})" wire:confirm="Hapus kualitas ini? Semua produk terkait otomatis dialihkan ke kualitas default Standar." class="text-up-red hover:underline text-xs cursor-pointer">Hapus</button>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="py-6 text-center text-ink-500">Belum ada data tingkat kualitas.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </x-prism.dual-scroll>
                    </div>
                </x-prism.glass-card>

            <!-- SUB-TAB 4: SATUAN -->
            @elseif($masterProdukSubTab === 'satuan')
                @if(count($selectedSatuanIds) > 0)
                    <div class="mb-3 p-3 bg-up-primary/15 border border-up-primary/30 rounded-2xl flex flex-wrap items-center justify-between gap-3 shadow-lg backdrop-blur-md">
                        <div class="flex items-center gap-2.5">
                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-xl bg-up-primary text-white font-bold text-xs shadow-sm tabular-nums">
                                {{ count($selectedSatuanIds) }}
                            </span>
                            <span class="text-xs font-bold text-white">Satuan Terpilih</span>
                        </div>
                        <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap w-full sm:w-auto justify-end">
                            <button type="button" wire:click="openBatchEditModal" class="flex-1 sm:flex-initial px-3 py-1.5 rounded-xl bg-up-primary hover:bg-up-primary/90 text-white font-bold text-xs flex items-center justify-center gap-1.5 transition active:scale-95 cursor-pointer shadow-sm min-h-[36px]">
                                <span>✏️ Edit ({{ count($selectedSatuanIds) }})</span>
                            </button>
                            <div class="inline-flex rounded-xl bg-white/5 border border-white/10 p-0.5">
                                <button type="button" wire:click="batchSetStatus(true)" class="px-2.5 py-1 rounded-lg text-xs font-semibold text-up-mint hover:bg-up-mint/15 transition cursor-pointer min-h-[32px] flex items-center">
                                    Set Aktif
                                </button>
                                <button type="button" wire:click="batchSetStatus(false)" class="px-2.5 py-1 rounded-lg text-xs font-semibold text-ink-300 hover:bg-white/10 transition cursor-pointer min-h-[32px] flex items-center">
                                    Set Nonaktif
                                </button>
                            </div>
                            <button type="button" wire:click="batchHapus" wire:confirm="Yakin ingin menghapus / menonaktifkan {{ count($selectedSatuanIds) }} satuan unit terpilih?" class="px-3 py-1.5 rounded-xl bg-up-red/15 hover:bg-up-red/25 text-up-red border border-up-red/30 font-bold text-xs flex items-center justify-center gap-1.5 transition active:scale-95 cursor-pointer min-h-[36px]">
                                <span>🗑️ Hapus</span>
                            </button>
                            <button type="button" wire:click="clearSelection" class="px-2.5 py-1.5 rounded-xl bg-white/5 hover:bg-white/10 text-ink-300 text-xs font-semibold transition cursor-pointer min-h-[36px] flex items-center">
                                ✕ Batal
                            </button>
                        </div>
                    </div>
                @endif
                <x-prism.glass-card title="Master Satuan Unit (UOM)" subtitle="Daftar satuan kuantitas barang inventaris (pcs, unit, box, set, dll)">
                    <!-- Mobile Card View (< md) -->
                    <div class="block md:hidden space-y-2.5">
                        <div class="flex items-center justify-between px-1 py-1 text-xs text-ink-400">
                            <label class="flex items-center gap-2 cursor-pointer select-none">
                                <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg hover:bg-white/5">
                                    <input type="checkbox"
                                           wire:click="toggleSelectAll('satuan', @js($satuanList->pluck('id')->all()))"
                                           @checked(count($selectedSatuanIds) > 0 && count($selectedSatuanIds) === count($satuanList))
                                           class="w-4.5 h-4.5 rounded border border-white/20 bg-ink-900 text-up-primary accent-up-primary focus:ring-up-primary/40 cursor-pointer inline-block align-middle transition-transform active:scale-90">
                                </span>
                                <span class="font-semibold text-white">Pilih Semua ({{ count($satuanList) }})</span>
                            </label>
                            <span class="text-[11px] font-mono tabular-nums text-ink-400">{{ count($selectedSatuanIds) }} dipilih</span>
                        </div>

                        @forelse($satuanList as $s)
                            @php $isSatuanSelected = in_array($s->id, $selectedSatuanIds, true); @endphp
                            <div class="p-3.5 rounded-2xl border transition-all {{ $isSatuanSelected ? 'bg-up-primary/10 border-up-primary/40 shadow-sm shadow-up-primary/10' : 'bg-white/[0.02] border-white/5 hover:border-white/10' }}">
                                <div class="flex items-start gap-3">
                                    <label class="inline-flex items-center justify-center w-9 h-9 -m-1 rounded-xl hover:bg-white/5 cursor-pointer flex-shrink-0">
                                        <input type="checkbox"
                                               wire:model.live="selectedSatuanIds"
                                               value="{{ $s->id }}"
                                               class="w-4.5 h-4.5 rounded border border-white/20 bg-ink-900 text-up-primary accent-up-primary focus:ring-up-primary/40 cursor-pointer inline-block align-middle transition-transform active:scale-90">
                                    </label>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-2 truncate">
                                                <span class="px-2 py-0.5 rounded bg-up-primary/15 font-mono font-bold text-up-primary text-xs">{{ $s->kode }}</span>
                                                <span class="font-bold text-white text-xs truncate">{{ $s->nama }}</span>
                                                @if($s->is_default || strtolower($s->kode) === 'pcs')
                                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-semibold bg-emerald-500/15 text-emerald-400 border border-emerald-500/20">Default</span>
                                                @endif
                                            </div>
                                            <button wire:click="toggleSatuanStatus({{ $s->id }})" class="cursor-pointer flex-shrink-0">
                                                <x-prism.status-pill :status="$s->is_active ? 'active' : 'inactive'" :label="$s->is_active ? 'Aktif' : 'Nonaktif'" size="xs" />
                                            </button>
                                        </div>

                                        <div class="flex items-center justify-end gap-3 pt-2.5 mt-2.5 border-t border-white/5">
                                            <button wire:click="openSatuanModal({{ $s->id }})" class="text-up-primary hover:underline font-semibold text-xs cursor-pointer">✏️ Edit</button>
                                            @if($s->is_default || strtolower($s->kode) === 'pcs')
                                                <span class="text-ink-500 text-xs cursor-not-allowed" title="Satuan default sistem dilindungi">🔒 Default</span>
                                            @else
                                                <button wire:click="hapusSatuan({{ $s->id }})" wire:confirm="Hapus satuan ini? Semua produk terkait otomatis dialihkan ke satuan default pcs." class="text-up-red hover:underline text-xs cursor-pointer">🗑️ Hapus</button>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="py-8 text-center text-ink-500 text-xs">Belum ada data satuan unit.</div>
                        @endforelse
                    </div>

                    <!-- Desktop Dual-Scroll Table (>= md) -->
                    <div class="hidden md:block">
                        <x-prism.dual-scroll>
                            <table class="w-full text-left text-xs text-ink-200 min-w-[760px] whitespace-nowrap">
                                <thead class="text-ink-400 border-b border-white/10 uppercase text-[10px]">
                                    <tr>
                                        <th class="py-2.5 px-3 w-10 text-center">
                                            <label class="inline-flex items-center justify-center w-8 h-8 rounded hover:bg-white/5 cursor-pointer">
                                                <input type="checkbox"
                                                       wire:click="toggleSelectAll('satuan', @js($satuanList->pluck('id')->all()))"
                                                       @checked(count($selectedSatuanIds) > 0 && count($selectedSatuanIds) === count($satuanList))
                                                       class="w-4.5 h-4.5 rounded border border-white/20 bg-ink-900 text-up-primary accent-up-primary focus:ring-up-primary/40 cursor-pointer inline-block align-middle transition-transform active:scale-90">
                                            </label>
                                        </th>
                                        <th class="py-2.5 px-3">Kode Satuan</th>
                                        <th class="py-2.5 px-3">Nama Satuan</th>
                                        <th class="py-2.5 px-3 text-center">Status</th>
                                        <th class="py-2.5 px-3 text-right">
                                            @if(count($selectedSatuanIds) > 0)
                                                <div class="inline-flex items-center gap-1.5">
                                                    <button type="button" wire:click="openBatchEditModal" class="text-up-primary font-bold hover:underline" title="Batch Edit">✏️ Edit ({{ count($selectedSatuanIds) }})</button>
                                                    <span class="text-ink-600">|</span>
                                                    <button type="button" wire:click="batchHapus" wire:confirm="Hapus {{ count($selectedSatuanIds) }} satuan terpilih?" class="text-up-red font-bold hover:underline" title="Batch Hapus">🗑️ Hapus</button>
                                                </div>
                                            @else
                                                Aksi
                                            @endif
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-white/5">
                                    @forelse($satuanList as $s)
                                        <tr class="hover:bg-white/[0.02] transition-colors {{ in_array($s->id, $selectedSatuanIds, true) ? 'bg-up-primary/10' : '' }}">
                                            <td class="py-2.5 px-3 text-center">
                                                <label class="inline-flex items-center justify-center w-8 h-8 rounded hover:bg-white/5 cursor-pointer">
                                                    <input type="checkbox"
                                                           wire:model.live="selectedSatuanIds"
                                                           value="{{ $s->id }}"
                                                           class="w-4.5 h-4.5 rounded border border-white/20 bg-ink-900 text-up-primary accent-up-primary focus:ring-up-primary/40 cursor-pointer inline-block align-middle transition-transform active:scale-90">
                                                </label>
                                            </td>
                                            <td class="py-2.5 px-3 font-mono font-bold text-up-primary">
                                                {{ $s->kode }}
                                                @if($s->is_default || strtolower($s->kode) === 'pcs')
                                                    <span class="ml-1.5 px-1.5 py-0.5 rounded text-[9px] font-semibold bg-emerald-500/15 text-emerald-400 border border-emerald-500/20">Default</span>
                                                @endif
                                            </td>
                                            <td class="py-2.5 px-3 text-white font-medium">{{ $s->nama }}</td>
                                            <td class="py-2.5 px-3 text-center">
                                                <button wire:click="toggleSatuanStatus({{ $s->id }})" class="cursor-pointer">
                                                    <x-prism.status-pill :status="$s->is_active ? 'active' : 'inactive'" :label="$s->is_active ? 'Aktif' : 'Nonaktif'" />
                                                </button>
                                            </td>
                                            <td class="py-2.5 px-3 text-right space-x-2">
                                                <button wire:click="openSatuanModal({{ $s->id }})" class="text-up-primary hover:underline font-semibold text-xs cursor-pointer">Edit</button>
                                                @if($s->is_default || strtolower($s->kode) === 'pcs')
                                                    <span class="text-ink-500 text-xs cursor-not-allowed" title="Satuan default sistem dilindungi">🔒 Default</span>
                                                @else
                                                    <button wire:click="hapusSatuan({{ $s->id }})" wire:confirm="Hapus satuan ini? Semua produk terkait otomatis dialihkan ke satuan default pcs." class="text-up-red hover:underline text-xs cursor-pointer">Hapus</button>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="py-6 text-center text-ink-500">Belum ada data satuan unit.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </x-prism.dual-scroll>
                    </div>
                </x-prism.glass-card>

            <!-- SUB-TAB 5: KONDISI -->
            @elseif($masterProdukSubTab === 'kondisi')
                @if(count($selectedKondisiKodes) > 0)
                    <div class="mb-3 p-3 bg-up-primary/15 border border-up-primary/30 rounded-2xl flex flex-wrap items-center justify-between gap-3 shadow-lg backdrop-blur-md">
                        <div class="flex items-center gap-2.5">
                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-xl bg-up-primary text-white font-bold text-xs shadow-sm tabular-nums">
                                {{ count($selectedKondisiKodes) }}
                            </span>
                            <span class="text-xs font-bold text-white">Kondisi Terpilih</span>
                        </div>
                        <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap w-full sm:w-auto justify-end">
                            <button type="button" wire:click="openBatchEditModal" class="flex-1 sm:flex-initial px-3 py-1.5 rounded-xl bg-up-primary hover:bg-up-primary/90 text-white font-bold text-xs flex items-center justify-center gap-1.5 transition active:scale-95 cursor-pointer shadow-sm min-h-[36px]">
                                <span>✏️ Edit ({{ count($selectedKondisiKodes) }})</span>
                            </button>
                            <div class="inline-flex rounded-xl bg-white/5 border border-white/10 p-0.5">
                                <button type="button" wire:click="batchSetStatus(true)" class="px-2.5 py-1 rounded-lg text-xs font-semibold text-up-mint hover:bg-up-mint/15 transition cursor-pointer min-h-[32px] flex items-center">
                                    Set Aktif
                                </button>
                                <button type="button" wire:click="batchSetStatus(false)" class="px-2.5 py-1 rounded-lg text-xs font-semibold text-ink-300 hover:bg-white/10 transition cursor-pointer min-h-[32px] flex items-center">
                                    Set Nonaktif
                                </button>
                            </div>
                            <button type="button" wire:click="batchHapus" wire:confirm="Yakin ingin menghapus / menonaktifkan {{ count($selectedKondisiKodes) }} kondisi terpilih?" class="px-3 py-1.5 rounded-xl bg-up-red/15 hover:bg-up-red/25 text-up-red border border-up-red/30 font-bold text-xs flex items-center justify-center gap-1.5 transition active:scale-95 cursor-pointer min-h-[36px]">
                                <span>🗑️ Hapus</span>
                            </button>
                            <button type="button" wire:click="clearSelection" class="px-2.5 py-1.5 rounded-xl bg-white/5 hover:bg-white/10 text-ink-300 text-xs font-semibold transition cursor-pointer min-h-[36px] flex items-center">
                                ✕ Batal
                            </button>
                        </div>
                    </div>
                @endif
                <x-prism.glass-card title="Master Opsi Kondisi Produk (Gaya SID Retail Pro)" subtitle="Klasifikasi kondisi fisik suku cadang berindikator warna visual untuk kemudahan kasir & gudang">
                    <!-- Mobile Card View (< md) -->
                    <div class="block md:hidden space-y-2.5">
                        <div class="flex items-center justify-between px-1 py-1 text-xs text-ink-400">
                            <label class="flex items-center gap-2 cursor-pointer select-none">
                                <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg hover:bg-white/5">
                                    <input type="checkbox"
                                           wire:click="toggleSelectAll('kondisi', @js(collect($kondisiList)->pluck('kode')->all()))"
                                           @checked(count($selectedKondisiKodes) > 0 && count($selectedKondisiKodes) === count($kondisiList))
                                           class="w-4.5 h-4.5 rounded border border-white/20 bg-ink-900 text-up-primary accent-up-primary focus:ring-up-primary/40 cursor-pointer inline-block align-middle transition-transform active:scale-90">
                                </span>
                                <span class="font-semibold text-white">Pilih Semua ({{ count($kondisiList) }})</span>
                            </label>
                            <span class="text-[11px] font-mono tabular-nums text-ink-400">{{ count($selectedKondisiKodes) }} dipilih</span>
                        </div>

                        @forelse($kondisiList as $c)
                            @php
                                $warna = $c['warna'] ?? 'emerald';
                                $hex = $c['hex'] ?? '#10b981';
                                $badgeClasses = match($warna) {
                                    'emerald' => 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',
                                    'blue' => 'bg-blue-500/15 text-blue-300 border-blue-500/30',
                                    'cyan' => 'bg-cyan-500/15 text-cyan-300 border-cyan-500/30',
                                    'amber' => 'bg-amber-500/15 text-amber-300 border-amber-500/30',
                                    'rose' => 'bg-rose-500/15 text-rose-300 border-rose-500/30',
                                    'purple' => 'bg-purple-500/15 text-purple-300 border-purple-500/30',
                                    default => 'bg-slate-500/15 text-slate-300 border-slate-500/30',
                                };
                                $isKondisiSelected = in_array($c['kode'], $selectedKondisiKodes, true);
                            @endphp
                            <div class="p-3.5 rounded-2xl border transition-all {{ $isKondisiSelected ? 'bg-up-primary/10 border-up-primary/40 shadow-sm shadow-up-primary/10' : 'bg-white/[0.02] border-white/5 hover:border-white/10' }}">
                                <div class="flex items-start gap-3">
                                    <label class="inline-flex items-center justify-center w-9 h-9 -m-1 rounded-xl hover:bg-white/5 cursor-pointer flex-shrink-0">
                                        <input type="checkbox"
                                               wire:model.live="selectedKondisiKodes"
                                               value="{{ $c['kode'] }}"
                                               class="w-4.5 h-4.5 rounded border border-white/20 bg-ink-900 text-up-primary accent-up-primary focus:ring-up-primary/40 cursor-pointer inline-block align-middle transition-transform active:scale-90">
                                    </label>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-2 truncate">
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $badgeClasses }}">
                                                    <span class="w-2 h-2 rounded-full inline-block shadow-sm" style="background-color: {{ $hex }}"></span>
                                                    <span>{{ $c['nama'] }}</span>
                                                </span>
                                                <span class="font-mono text-[10px] text-ink-400">{{ $c['kode'] }}</span>
                                            </div>
                                            <button wire:click="toggleKondisiStatus('{{ $c['kode'] }}')" class="cursor-pointer flex-shrink-0">
                                                <x-prism.status-pill :status="($c['is_active'] ?? true) ? 'active' : 'inactive'" :label="($c['is_active'] ?? true) ? 'Aktif' : 'Nonaktif'" size="xs" />
                                            </button>
                                        </div>

                                        @if($c['keterangan'] ?? false)
                                            <p class="text-[11px] text-ink-300 mt-1.5 line-clamp-2 leading-relaxed">{{ $c['keterangan'] }}</p>
                                        @endif

                                        <div class="flex items-center justify-between pt-2.5 mt-2.5 border-t border-white/5">
                                            <div class="flex items-center gap-1.5">
                                                <span class="w-3 h-3 rounded-full border border-white/20 shadow-sm" style="background-color: {{ $hex }}"></span>
                                                <span class="font-mono text-[10px] text-ink-400">{{ ucfirst($warna) }}</span>
                                            </div>
                                            <div class="flex items-center gap-3">
                                                <button wire:click="openKondisiModal('{{ $c['kode'] }}')" class="text-up-primary hover:underline font-semibold text-xs cursor-pointer">✏️ Edit</button>
                                                @if($c['kode'] === 'baru' || ! empty($c['is_default']))
                                                    <span class="text-ink-500 text-xs cursor-not-allowed" title="Kondisi default sistem dilindungi">🔒 Default</span>
                                                @else
                                                    <button wire:click="hapusKondisi('{{ $c['kode'] }}')" wire:confirm="Hapus kondisi ini? Semua produk terkait otomatis dialihkan ke kondisi default Baru." class="text-up-red hover:underline text-xs cursor-pointer">🗑️ Hapus</button>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="py-8 text-center text-ink-500 text-xs">Belum ada opsi kondisi.</div>
                        @endforelse
                    </div>

                    <!-- Desktop Dual-Scroll Table (>= md) -->
                    <div class="hidden md:block">
                        <x-prism.dual-scroll>
                            <table class="w-full text-left text-xs text-ink-200 min-w-[760px] whitespace-nowrap">
                                <thead class="text-ink-400 border-b border-white/10 uppercase text-[10px]">
                                    <tr>
                                        <th class="py-2.5 px-3 w-10 text-center">
                                            <label class="inline-flex items-center justify-center w-8 h-8 rounded hover:bg-white/5 cursor-pointer">
                                                <input type="checkbox"
                                                       wire:click="toggleSelectAll('kondisi', @js(collect($kondisiList)->pluck('kode')->all()))"
                                                       @checked(count($selectedKondisiKodes) > 0 && count($selectedKondisiKodes) === count($kondisiList))
                                                       class="w-4.5 h-4.5 rounded border border-white/20 bg-ink-900 text-up-primary accent-up-primary focus:ring-up-primary/40 cursor-pointer inline-block align-middle transition-transform active:scale-90">
                                            </label>
                                        </th>
                                        <th class="py-2.5 px-3">Kode</th>
                                        <th class="py-2.5 px-3">Nama Label Kondisi</th>
                                        <th class="py-2.5 px-3">Indikator Warna</th>
                                        <th class="py-2.5 px-3">Keterangan / Karakteristik</th>
                                        <th class="py-2.5 px-3 text-center">Status</th>
                                        <th class="py-2.5 px-3 text-right">
                                            @if(count($selectedKondisiKodes) > 0)
                                                <div class="inline-flex items-center gap-1.5">
                                                    <button type="button" wire:click="openBatchEditModal" class="text-up-primary font-bold hover:underline" title="Batch Edit">✏️ Edit ({{ count($selectedKondisiKodes) }})</button>
                                                    <span class="text-ink-600">|</span>
                                                    <button type="button" wire:click="batchHapus" wire:confirm="Hapus {{ count($selectedKondisiKodes) }} kondisi terpilih?" class="text-up-red font-bold hover:underline" title="Batch Hapus">🗑️ Hapus</button>
                                                </div>
                                            @else
                                                Aksi
                                            @endif
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-white/5">
                                    @forelse($kondisiList as $c)
                                        @php
                                            $warna = $c['warna'] ?? 'emerald';
                                            $hex = $c['hex'] ?? '#10b981';
                                            $badgeClasses = match($warna) {
                                                'emerald' => 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',
                                                'blue' => 'bg-blue-500/15 text-blue-300 border-blue-500/30',
                                                'cyan' => 'bg-cyan-500/15 text-cyan-300 border-cyan-500/30',
                                                'amber' => 'bg-amber-500/15 text-amber-300 border-amber-500/30',
                                                'rose' => 'bg-rose-500/15 text-rose-300 border-rose-500/30',
                                                'purple' => 'bg-purple-500/15 text-purple-300 border-purple-500/30',
                                                default => 'bg-slate-500/15 text-slate-300 border-slate-500/30',
                                            };
                                        @endphp
                                        <tr class="hover:bg-white/[0.02] transition-colors {{ in_array($c['kode'], $selectedKondisiKodes, true) ? 'bg-up-primary/10' : '' }}">
                                            <td class="py-2.5 px-3 text-center">
                                                <label class="inline-flex items-center justify-center w-8 h-8 rounded hover:bg-white/5 cursor-pointer">
                                                    <input type="checkbox"
                                                           wire:model.live="selectedKondisiKodes"
                                                           value="{{ $c['kode'] }}"
                                                           class="w-4.5 h-4.5 rounded border border-white/20 bg-ink-900 text-up-primary accent-up-primary focus:ring-up-primary/40 cursor-pointer inline-block align-middle transition-transform active:scale-90">
                                                </label>
                                            </td>
                                            <td class="py-2.5 px-3 font-mono text-ink-400">{{ $c['kode'] }}</td>
                                            <td class="py-2.5 px-3 font-bold text-white">
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $badgeClasses }}">
                                                    <span class="w-2 h-2 rounded-full inline-block shadow-sm" style="background-color: {{ $hex }}"></span>
                                                    <span>{{ $c['nama'] }}</span>
                                                </span>
                                            </td>
                                            <td class="py-2.5 px-3">
                                                <div class="flex items-center gap-2">
                                                    <span class="w-3.5 h-3.5 rounded-full border border-white/20 shadow-sm" style="background-color: {{ $hex }}"></span>
                                                    <span class="font-mono text-[11px] text-ink-300">{{ ucfirst($warna) }} ({{ $hex }})</span>
                                                </div>
                                            </td>
                                            <td class="py-2.5 px-3 text-ink-300 text-[11px] max-w-xs">{{ $c['keterangan'] ?? '—' }}</td>
                                            <td class="py-2.5 px-3 text-center">
                                                <button wire:click="toggleKondisiStatus('{{ $c['kode'] }}')" class="cursor-pointer">
                                                    <x-prism.status-pill :status="($c['is_active'] ?? true) ? 'active' : 'inactive'" :label="($c['is_active'] ?? true) ? 'Aktif' : 'Nonaktif'" />
                                                </button>
                                            </td>
                                            <td class="py-2.5 px-3 text-right space-x-2">
                                                <button wire:click="openKondisiModal('{{ $c['kode'] }}')" class="text-up-primary hover:underline font-semibold text-xs cursor-pointer">Edit</button>
                                                @if($c['kode'] === 'baru' || ! empty($c['is_default']))
                                                    <span class="text-ink-500 text-xs cursor-not-allowed" title="Kondisi default sistem dilindungi">🔒 Default</span>
                                                @else
                                                    <button wire:click="hapusKondisi('{{ $c['kode'] }}')" wire:confirm="Hapus kondisi ini? Semua produk terkait otomatis dialihkan ke kondisi default Baru." class="text-up-red hover:underline text-xs cursor-pointer">Hapus</button>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="py-6 text-center text-ink-500">Belum ada opsi kondisi.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </x-prism.dual-scroll>
                    </div>
                </x-prism.glass-card>

            <!-- SUB-TAB 5B: MERK HP -->
            @elseif($masterProdukSubTab === 'merk_hp')
                <x-prism.glass-card title="Master Merk Smartphone" subtitle="Daftar pabrikan perangkat ponsel untuk pengelompokan tipe & model kompatibilitas">
                    <!-- Mobile Card View (< md) -->
                    <div class="block md:hidden space-y-2.5">
                        @forelse($merkHpList as $m)
                            <div class="p-3.5 rounded-2xl border bg-white/[0.02] border-white/5 hover:border-white/10">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <span class="text-base">📱</span>
                                        <span class="font-bold text-white text-xs">{{ $m->merk }}</span>
                                    </div>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-up-primary/15 text-up-primary">
                                        {{ $m->total_model }} Model ({{ $m->total_aktif }} Aktif)
                                    </span>
                                </div>
                                <div class="flex items-center justify-end gap-3 pt-2.5 mt-2.5 border-t border-white/5">
                                    <button wire:click="openMerkHpModal('{{ $m->merk }}')" class="text-up-primary hover:underline font-semibold text-xs cursor-pointer">✏️ Ubah Nama</button>
                                    @if(strtolower(trim($m->merk)) === 'universal')
                                        <span class="text-ink-500 text-xs cursor-not-allowed" title="Merk HP default sistem dilindungi">🔒 Default</span>
                                    @else
                                        <button wire:click="hapusMerkHp('{{ $m->merk }}')" wire:confirm="Hapus merk HP ini? Semua produk terkait otomatis dialihkan ke tipe HP default Universal." class="text-up-red hover:underline text-xs cursor-pointer">🗑️ Hapus</button>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="py-8 text-center text-ink-500 text-xs">Belum ada data merk HP terdaftar.</div>
                        @endforelse
                    </div>

                    <!-- Desktop Dual-Scroll Table (>= md) -->
                    <div class="hidden md:block">
                        <x-prism.dual-scroll>
                            <table class="w-full text-left text-xs text-ink-200 min-w-[500px] whitespace-nowrap">
                                <thead class="text-ink-400 border-b border-white/10 uppercase text-[10px]">
                                    <tr>
                                        <th class="py-2.5 px-3">Merek Smartphone</th>
                                        <th class="py-2.5 px-3 text-center">Jumlah Model Terdaftar</th>
                                        <th class="py-2.5 px-3 text-center">Model Aktif</th>
                                        <th class="py-2.5 px-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-white/5">
                                    @forelse($merkHpList as $m)
                                        <tr class="hover:bg-white/[0.02] transition-colors">
                                            <td class="py-2.5 px-3 font-semibold text-white flex items-center gap-2">
                                                <span>📱</span>
                                                <span>{{ $m->merk }}</span>
                                            </td>
                                            <td class="py-2.5 px-3 text-center font-bold tabular-nums text-up-mint">
                                                {{ $m->total_model }}
                                            </td>
                                            <td class="py-2.5 px-3 text-center font-bold tabular-nums text-ink-300">
                                                {{ $m->total_aktif }}
                                            </td>
                                            <td class="py-2.5 px-3 text-right space-x-2">
                                                <button wire:click="openMerkHpModal('{{ $m->merk }}')" class="text-up-primary hover:underline font-semibold text-xs cursor-pointer">Ubah Nama</button>
                                                @if(strtolower(trim($m->merk)) === 'universal')
                                                    <span class="text-ink-500 text-xs cursor-not-allowed" title="Merk HP default sistem dilindungi">🔒 Default</span>
                                                @else
                                                    <button wire:click="hapusMerkHp('{{ $m->merk }}')" wire:confirm="Hapus merk HP ini? Semua produk terkait otomatis dialihkan ke tipe HP default Universal." class="text-up-red hover:underline text-xs cursor-pointer">Hapus</button>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="py-6 text-center text-ink-500">Belum ada data merk HP terdaftar.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </x-prism.dual-scroll>
                    </div>
                </x-prism.glass-card>

            <!-- SUB-TAB 6: TIPE HP -->
            @elseif($masterProdukSubTab === 'tipe_hp')
                @if(count($selectedTipeHpIds) > 0)
                    <div class="mb-3 p-3 bg-up-primary/15 border border-up-primary/30 rounded-2xl flex flex-wrap items-center justify-between gap-3 shadow-lg backdrop-blur-md">
                        <div class="flex items-center gap-2.5">
                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-xl bg-up-primary text-white font-bold text-xs shadow-sm tabular-nums">
                                {{ count($selectedTipeHpIds) }}
                            </span>
                            <span class="text-xs font-bold text-white">Tipe HP Terpilih</span>
                        </div>
                        <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap w-full sm:w-auto justify-end">
                            <button type="button" wire:click="openBatchEditModal" class="flex-1 sm:flex-initial px-3 py-1.5 rounded-xl bg-up-primary hover:bg-up-primary/90 text-white font-bold text-xs flex items-center justify-center gap-1.5 transition active:scale-95 cursor-pointer shadow-sm min-h-[36px]">
                                <span>✏️ Edit ({{ count($selectedTipeHpIds) }})</span>
                            </button>
                            <div class="inline-flex rounded-xl bg-white/5 border border-white/10 p-0.5">
                                <button type="button" wire:click="batchSetStatus(true)" class="px-2.5 py-1 rounded-lg text-xs font-semibold text-up-mint hover:bg-up-mint/15 transition cursor-pointer min-h-[32px] flex items-center">
                                    Set Aktif
                                </button>
                                <button type="button" wire:click="batchSetStatus(false)" class="px-2.5 py-1 rounded-lg text-xs font-semibold text-ink-300 hover:bg-white/10 transition cursor-pointer min-h-[32px] flex items-center">
                                    Set Nonaktif
                                </button>
                            </div>
                            <button type="button" wire:click="batchHapus" wire:confirm="Yakin ingin menghapus / menonaktifkan {{ count($selectedTipeHpIds) }} tipe HP terpilih?" class="px-3 py-1.5 rounded-xl bg-up-red/15 hover:bg-up-red/25 text-up-red border border-up-red/30 font-bold text-xs flex items-center justify-center gap-1.5 transition active:scale-95 cursor-pointer min-h-[36px]">
                                <span>🗑️ Hapus</span>
                            </button>
                            <button type="button" wire:click="clearSelection" class="px-2.5 py-1.5 rounded-xl bg-white/5 hover:bg-white/10 text-ink-300 text-xs font-semibold transition cursor-pointer min-h-[36px] flex items-center">
                                ✕ Batal
                            </button>
                        </div>
                    </div>
                @endif
                <x-prism.glass-card title="Master Tipe HP / Perangkat Kompatibel" subtitle="Database tipe perangkat untuk pemetaan kompatibilitas sparepart">
                    <!-- Filter Merek Dropdown -->
                    <div class="mb-4 flex items-center justify-between gap-3 flex-wrap">
                        <div class="flex items-center gap-2">
                            <span class="text-xs text-ink-400 font-semibold">Filter Merek:</span>
                            <select wire:model.live="filterTipeHpMerk" class="px-3 py-1.5 rounded-xl glass-input text-xs font-medium text-white bg-white/5 border border-white/10 cursor-pointer">
                                <option value="" class="bg-ink-900">Semua Merek ({{ count($merkHpList) }})</option>
                                @foreach($merkHpList as $m)
                                    <option value="{{ $m->merk }}" class="bg-ink-900">{{ $m->merk }} ({{ $m->total_model }})</option>
                                @endforeach
                            </select>
                            @if($filterTipeHpMerk)
                                <button type="button" wire:click="$set('filterTipeHpMerk', '')" class="text-xs text-up-red hover:underline cursor-pointer">✕ Reset Filter</button>
                            @endif
                        </div>
                        <span class="text-xs text-ink-400 font-mono">{{ count($tipeHpList) }} model ditampilkan</span>
                    </div>
                    <!-- Mobile Card View (< md) -->
                    <div class="block md:hidden space-y-2.5">
                        <div class="flex items-center justify-between px-1 py-1 text-xs text-ink-400">
                            <label class="flex items-center gap-2 cursor-pointer select-none">
                                <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg hover:bg-white/5">
                                    <input type="checkbox"
                                           wire:click="toggleSelectAll('tipe_hp', @js($tipeHpList->pluck('id')->all()))"
                                           @checked(count($selectedTipeHpIds) > 0 && count($selectedTipeHpIds) === count($tipeHpList))
                                           class="w-4.5 h-4.5 rounded border border-white/20 bg-ink-900 text-up-primary accent-up-primary focus:ring-up-primary/40 cursor-pointer inline-block align-middle transition-transform active:scale-90">
                                </span>
                                <span class="font-semibold text-white">Pilih Semua ({{ count($tipeHpList) }})</span>
                            </label>
                            <span class="text-[11px] font-mono tabular-nums text-ink-400">{{ count($selectedTipeHpIds) }} dipilih</span>
                        </div>

                        @forelse($tipeHpList as $t)
                            @php $isTipeHpSelected = in_array($t->id, $selectedTipeHpIds, true); @endphp
                            <div class="p-3.5 rounded-2xl border transition-all {{ $isTipeHpSelected ? 'bg-up-primary/10 border-up-primary/40 shadow-sm shadow-up-primary/10' : 'bg-white/[0.02] border-white/5 hover:border-white/10' }}">
                                <div class="flex items-start gap-3">
                                    <label class="inline-flex items-center justify-center w-9 h-9 -m-1 rounded-xl hover:bg-white/5 cursor-pointer flex-shrink-0">
                                        <input type="checkbox"
                                               wire:model.live="selectedTipeHpIds"
                                               value="{{ $t->id }}"
                                               class="w-4.5 h-4.5 rounded border border-white/20 bg-ink-900 text-up-primary accent-up-primary focus:ring-up-primary/40 cursor-pointer inline-block align-middle transition-transform active:scale-90">
                                    </label>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-1.5 truncate">
                                                <span class="text-sm">📱</span>
                                                <span class="font-bold text-white text-xs truncate">{{ $t->nama }}</span>
                                            </div>
                                            <button wire:click="toggleTipeHpStatus({{ $t->id }})" class="cursor-pointer flex-shrink-0">
                                                <x-prism.status-pill :status="$t->is_active ? 'active' : 'inactive'" :label="$t->is_active ? 'Aktif' : 'Nonaktif'" size="xs" />
                                            </button>
                                        </div>

                                        <div class="flex flex-wrap items-center gap-1.5 mt-1.5">
                                            <span class="px-2 py-0.5 rounded bg-up-primary/15 text-[10px] text-up-primary font-semibold">{{ $t->merk }}</span>
                                            <span class="font-mono text-[10px] text-ink-300">{{ $t->model }}</span>
                                            @if(!empty($t->kode_produk))
                                                <span class="px-1.5 py-0.5 rounded text-[10px] font-mono bg-up-mint/15 text-up-mint border border-up-mint/20">{{ $t->kode_produk }}</span>
                                            @endif
                                            @if($t->is_default || ($t->merk === 'Universal' && $t->model === 'Semua Tipe HP'))
                                                <span class="px-1.5 py-0.5 rounded text-[9px] font-semibold bg-emerald-500/15 text-emerald-400 border border-emerald-500/20">Default</span>
                                            @endif
                                        </div>

                                        <div class="flex items-center justify-between pt-2.5 mt-2.5 border-t border-white/5">
                                            <span class="text-[11px] text-ink-400 font-medium">
                                                Part Terkait: <span class="font-bold tabular-nums {{ $t->produk_count > 0 ? 'text-up-mint' : 'text-ink-500' }}">{{ $t->produk_count }}</span>
                                            </span>
                                            <div class="flex items-center gap-3">
                                                <button wire:click="openTipeHpModal({{ $t->id }})" class="text-up-primary hover:underline font-semibold text-xs cursor-pointer">✏️ Edit</button>
                                                @if($t->is_default || ($t->merk === 'Universal' && $t->model === 'Semua Tipe HP'))
                                                    <span class="text-ink-500 text-xs cursor-not-allowed" title="Tipe HP default sistem dilindungi">🔒 Default</span>
                                                @else
                                                    <button wire:click="hapusTipeHp({{ $t->id }})" wire:confirm="Hapus tipe HP ini? Semua produk terkait otomatis dialihkan ke tipe HP default Universal." class="text-up-red hover:underline text-xs cursor-pointer">🗑️ Hapus</button>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="py-8 text-center text-ink-500 text-xs">Belum ada data tipe HP.</div>
                        @endforelse
                    </div>

                    <!-- Desktop Dual-Scroll Table (>= md) -->
                    <div class="hidden md:block">
                        <x-prism.dual-scroll>
                            <table class="w-full text-left text-xs text-ink-200 min-w-[760px] whitespace-nowrap">
                                <thead class="text-ink-400 border-b border-white/10 uppercase text-[10px]">
                                    <tr>
                                        <th class="py-2.5 px-3 w-10 text-center">
                                            <label class="inline-flex items-center justify-center w-8 h-8 rounded hover:bg-white/5 cursor-pointer">
                                                <input type="checkbox"
                                                       wire:click="toggleSelectAll('tipe_hp', @js($tipeHpList->pluck('id')->all()))"
                                                       @checked(count($selectedTipeHpIds) > 0 && count($selectedTipeHpIds) === count($tipeHpList))
                                                       class="w-4.5 h-4.5 rounded border border-white/20 bg-ink-900 text-up-primary accent-up-primary focus:ring-up-primary/40 cursor-pointer inline-block align-middle transition-transform active:scale-90">
                                            </label>
                                        </th>
                                        <th class="py-2.5 px-3">Merek Perangkat</th>
                                        <th class="py-2.5 px-3">Model</th>
                                        <th class="py-2.5 px-3">Kode Produk</th>
                                        <th class="py-2.5 px-3">Nama Lengkap</th>
                                        <th class="py-2.5 px-3 text-center">Jml Part Terkait</th>
                                        <th class="py-2.5 px-3 text-center">Status</th>
                                        <th class="py-2.5 px-3 text-right">
                                            @if(count($selectedTipeHpIds) > 0)
                                                <div class="inline-flex items-center gap-1.5">
                                                    <button type="button" wire:click="openBatchEditModal" class="text-up-primary font-bold hover:underline" title="Batch Edit">✏️ Edit ({{ count($selectedTipeHpIds) }})</button>
                                                    <span class="text-ink-600">|</span>
                                                    <button type="button" wire:click="batchHapus" wire:confirm="Hapus {{ count($selectedTipeHpIds) }} tipe HP terpilih?" class="text-up-red font-bold hover:underline" title="Batch Hapus">🗑️ Hapus</button>
                                                </div>
                                            @else
                                                Aksi
                                            @endif
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-white/5">
                                    @forelse($tipeHpList as $t)
                                        <tr class="hover:bg-white/[0.02] transition-colors {{ in_array($t->id, $selectedTipeHpIds, true) ? 'bg-up-primary/10' : '' }}">
                                            <td class="py-2.5 px-3 text-center">
                                                <label class="inline-flex items-center justify-center w-8 h-8 rounded hover:bg-white/5 cursor-pointer">
                                                    <input type="checkbox"
                                                           wire:model.live="selectedTipeHpIds"
                                                           value="{{ $t->id }}"
                                                           class="w-4.5 h-4.5 rounded border border-white/20 bg-ink-900 text-up-primary accent-up-primary focus:ring-up-primary/40 cursor-pointer inline-block align-middle transition-transform active:scale-90">
                                                </label>
                                            </td>
                                            <td class="py-2.5 px-3 font-semibold text-white">
                                                {{ $t->merk }}
                                                @if($t->is_default || ($t->merk === 'Universal' && $t->model === 'Semua Tipe HP'))
                                                    <span class="ml-1.5 px-1.5 py-0.5 rounded text-[9px] font-semibold bg-emerald-500/15 text-emerald-400 border border-emerald-500/20">Default</span>
                                                @endif
                                            </td>
                                            <td class="py-2.5 px-3 font-mono text-ink-300">{{ $t->model }}</td>
                                            <td class="py-2.5 px-3 font-mono text-ink-300">
                                                @if(!empty($t->kode_produk))
                                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-mono bg-up-mint/15 text-up-mint border border-up-mint/20">{{ $t->kode_produk }}</span>
                                                @else
                                                    <span class="text-ink-600">—</span>
                                                @endif
                                            </td>
                                            <td class="py-2.5 px-3 text-white">{{ $t->nama }}</td>
                                            <td class="py-2.5 px-3 text-center font-bold tabular-nums {{ $t->produk_count > 0 ? 'text-up-mint' : 'text-ink-500' }}">
                                                {{ $t->produk_count }}
                                            </td>
                                            <td class="py-2.5 px-3 text-center">
                                                <button wire:click="toggleTipeHpStatus({{ $t->id }})" class="cursor-pointer">
                                                    <x-prism.status-pill :status="$t->is_active ? 'active' : 'inactive'" :label="$t->is_active ? 'Aktif' : 'Nonaktif'" />
                                                </button>
                                            </td>
                                            <td class="py-2.5 px-3 text-right space-x-2">
                                                <button wire:click="openTipeHpModal({{ $t->id }})" class="text-up-primary hover:underline font-semibold text-xs cursor-pointer">Edit</button>
                                                @if($t->is_default || ($t->merk === 'Universal' && $t->model === 'Semua Tipe HP'))
                                                    <span class="text-ink-500 text-xs cursor-not-allowed" title="Tipe HP default sistem dilindungi">🔒 Default</span>
                                                @else
                                                    <button wire:click="hapusTipeHp({{ $t->id }})" wire:confirm="Hapus tipe HP ini? Semua produk terkait otomatis dialihkan ke tipe HP default Universal." class="text-up-red hover:underline text-xs cursor-pointer">Hapus</button>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="8" class="py-6 text-center text-ink-500">Belum ada data tipe HP.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </x-prism.dual-scroll>
                    </div>
                </x-prism.glass-card>
            @endif
        </div>
    @endif

    <!-- TAB: EXPORT & IMPORT MASTER DATA -->
    @if($activeTab === 'export_import')
        <div class="space-y-6">
            @if($atributStep === 'upload')
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- Card 1: Ekspor & Unduh Template Atribut -->
                    <div class="glass-panel p-6 rounded-2xl border border-black/10 dark:border-white/10 space-y-5">
                        <div class="space-y-1">
                            <h3 class="text-sm font-bold text-ink-900 dark:text-white flex items-center gap-2">
                                <span>🏷️</span>
                                <span>Export &amp; Import Master Data</span>
                            </h3>
                            <p class="text-xs text-ink-400 dark:text-ink-300 leading-relaxed">
                                Unduh daftar master atribut terpisah (Kategori, Brand, Kualitas/Grade, Satuan, Rak, dan Tipe HP) untuk menyiapkan referensi sebelum mengimpor katalog produk.
                            </p>
                        </div>

                        <div class="space-y-3">
                            <div>
                                <label class="block text-[11px] font-bold text-ink-700 dark:text-ink-300 mb-1.5">Pilih Target Master Atribut:</label>
                                <select wire:model.live="atributTarget"
                                        class="w-full text-xs font-semibold px-3 py-2.5 rounded-xl border border-black/15 dark:border-white/10 bg-white dark:bg-[#0B1120] text-ink-900 dark:text-white focus:outline-none focus:border-up-primary">
                                    <option value="all">Semua Atribut (Multi-Sheet Workbook .xlsx)</option>
                                    <option value="kategori">Kategori &amp; Sub-Kategori</option>
                                    <option value="brand">Brand / Merk</option>
                                    <option value="kualitas">Kualitas / Grade Produk</option>
                                    <option value="satuan">Satuan Unit</option>
                                    <option value="rak">Rak Penyimpanan</option>
                                    <option value="tipe_hp">Tipe HP (Merk &amp; Model)</option>
                                </select>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-1">
                                <button type="button"
                                        wire:click="downloadTemplateAtribut"
                                        class="w-full py-2.5 px-3.5 rounded-xl bg-up-primary/10 hover:bg-up-primary/20 border border-up-primary/30 text-up-primary font-bold text-xs transition flex items-center justify-between cursor-pointer">
                                    <span class="flex items-center gap-1.5">
                                        <span>📥</span>
                                        <span>Template .xlsx</span>
                                    </span>
                                    <span>Unduh ↓</span>
                                </button>

                                <button type="button"
                                        wire:click="exportAtribut('xlsx')"
                                        class="w-full py-2.5 px-3.5 rounded-xl bg-up-primary hover:bg-up-primary/90 text-white font-bold text-xs transition flex items-center justify-between cursor-pointer shadow-md shadow-up-primary/20">
                                    <span class="flex items-center gap-1.5">
                                        <span>📊</span>
                                        <span>Data .xlsx</span>
                                    </span>
                                    <span>Unduh ↓</span>
                                </button>
                            </div>

                            <button type="button"
                                    wire:click="exportAtribut('csv')"
                                    class="w-full py-2.5 px-3.5 rounded-xl bg-black/5 dark:bg-white/5 hover:bg-black/10 dark:hover:bg-white/10 border border-black/10 dark:border-white/10 text-ink-700 dark:text-ink-200 font-bold text-xs transition flex items-center justify-between cursor-pointer">
                                <span class="flex items-center gap-1.5">
                                    <span>📄</span>
                                    <span>Ekspor Format .CSV (Sheet Terpilih)</span>
                                </span>
                                <span>Unduh ↓</span>
                            </button>
                        </div>

                        <!-- Panduan Kolom Atribut -->
                        <div class="p-4 rounded-xl bg-black/5 dark:bg-white/5 border border-black/10 dark:border-white/10 space-y-2 text-[11px] text-ink-500 dark:text-ink-400">
                            <div class="font-bold text-ink-900 dark:text-white flex items-center gap-1.5">
                                <span>💡</span>
                                <span>Struktur Kolom per Atribut:</span>
                            </div>
                            <ul class="space-y-1 font-mono text-[10px] text-ink-600 dark:text-ink-300">
                                <li>• <strong class="text-up-mint">Kategori:</strong> kategori_utama, sub_kategori, kode_slug, urutan, is_active</li>
                                <li>• <strong class="text-up-mint">Brand:</strong> nama, keterangan, is_active</li>
                                <li>• <strong class="text-up-mint">Kualitas:</strong> nama, brand, keterangan, is_active</li>
                                <li>• <strong class="text-up-mint">Satuan:</strong> kode, nama, is_active</li>
                                <li>• <strong class="text-up-mint">Rak:</strong> gudang, kode, nama, zona, is_active</li>
                                <li>• <strong class="text-up-mint">Tipe HP:</strong> merk, model, kode_produk (opsional), nama, is_active</li>
                            </ul>
                        </div>
                    </div>

                    <!-- Card 2: Import File Atribut -->
                    <div class="glass-panel p-6 rounded-2xl border border-black/10 dark:border-white/10 space-y-5">
                        <div class="space-y-1">
                            <h3 class="text-sm font-bold text-ink-900 dark:text-white flex items-center gap-2">
                                <span>📥</span>
                                <span>Import File Master Atribut</span>
                            </h3>
                            <p class="text-xs text-ink-400 dark:text-ink-300 leading-relaxed">
                                Unggah berkas Excel (.xlsx) atau CSV untuk mendaftarkan atau memperbarui atribut massal. Sistem otomatis memeriksa data baru vs data yang sudah terdaftar.
                            </p>
                        </div>

                        <div class="space-y-4">
                            <!-- Dropzone File Input -->
                            <div class="relative overflow-hidden p-6 rounded-2xl border-2 border-dashed {{ $atributFile ? 'border-up-mint bg-up-mint/[0.03]' : 'border-black/15 dark:border-white/15 bg-black/5 dark:bg-white/[0.01]' }} hover:border-up-primary transition text-center space-y-2 cursor-pointer group">
                                <input type="file"
                                       wire:model="atributFile"
                                       accept=".xlsx,.xls,.csv"
                                       class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10">

                                @if($atributFile)
                                    <div class="text-3xl text-up-mint">✓</div>
                                    <div class="font-bold text-xs text-ink-900 dark:text-white">
                                        {{ $atributFile->getClientOriginalName() }}
                                    </div>
                                    <div class="text-[11px] text-ink-400">
                                        {{ number_format($atributFile->getSize() / 1024, 1) }} KB — Siap dipratinjau
                                    </div>
                                    <span class="inline-block px-3 py-1 rounded-full text-[10px] font-bold bg-up-mint/20 text-up-mint">
                                        Klik untuk ganti file
                                    </span>
                                @else
                                    <div class="text-3xl group-hover:scale-110 transition-transform">📂</div>
                                    <div class="font-bold text-xs text-ink-900 dark:text-white">
                                        Pilih atau Seret Berkas ke Sini
                                    </div>
                                    <p class="text-[11px] text-ink-400">
                                        Mendukung format .xlsx (multi-sheet) dan .csv (maks 5 MB)
                                    </p>
                                    <span class="inline-block px-3 py-1 rounded-full text-[10px] font-bold bg-up-primary/10 text-up-primary">
                                        Pilih Berkas...
                                    </span>
                                @endif
                            </div>

                            @error('atributFile')
                                <p class="text-xs text-up-red font-semibold">{{ $message }}</p>
                            @enderror

                            <!-- Tombol Pratinjau -->
                            <button type="button"
                                    wire:click="previewImportAtribut"
                                    wire:loading.attr="disabled"
                                    class="w-full py-3 px-4 rounded-xl bg-up-primary hover:bg-up-primary/90 text-white font-bold text-xs transition flex items-center justify-center gap-2 cursor-pointer shadow-md shadow-up-primary/20 disabled:opacity-50">
                                <span wire:loading.remove wire:target="previewImportAtribut">Pratinjau Data Atribut →</span>
                                <span wire:loading wire:target="previewImportAtribut" class="flex items-center gap-2">
                                    <span class="animate-spin">⏳</span>
                                    <span>Membaca &amp; Memvalidasi Berkas...</span>
                                </span>
                            </button>
                        </div>

                        <div class="p-4 rounded-xl bg-up-primary/5 border border-up-primary/20 text-[11px] text-ink-400 leading-relaxed">
                            <strong class="text-up-primary">💡 Catatan Alur Kerja:</strong>
                            Setelah mengimpor seluruh kategori, brand, tipe HP, satuan, dan rak di tab ini, Anda dapat beralih ke tab <strong>Katalog &amp; Master Produk</strong> untuk mengelola produk dengan referensi lengkap.
                        </div>
                    </div>
                </div>

            @elseif($atributStep === 'preview')
                <!-- Step 2: Preview Hasil Parsing Atribut -->
                <div class="space-y-6">
                    <!-- Summary Metrics Bar -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                        <div class="p-4 rounded-2xl glass-panel border border-black/10 dark:border-white/10 space-y-1">
                            <div class="text-[10px] uppercase font-bold text-ink-400">Total Baris Terbaca</div>
                            <div class="text-2xl font-black text-ink-950 dark:text-white tabular-nums">{{ $atributPreview['total_baris'] ?? 0 }}</div>
                            <div class="text-[11px] text-ink-400">Dari seluruh sheet atribut</div>
                        </div>
                        <div class="p-4 rounded-2xl bg-up-mint/10 border border-up-mint/30 space-y-1">
                            <div class="text-[10px] uppercase font-bold text-up-mint">Data Baru</div>
                            <div class="text-2xl font-black text-up-mint tabular-nums">
                                {{ collect($atributPreview['summary'] ?? [])->sum('baru') }}
                            </div>
                            <div class="text-[11px] text-up-mint/80">Akan ditambahkan ke database</div>
                        </div>
                        <div class="p-4 rounded-2xl bg-up-primary/10 border border-up-primary/30 space-y-1">
                            <div class="text-[10px] uppercase font-bold text-up-primary">Data Sudah Ada</div>
                            <div class="text-2xl font-black text-up-primary tabular-nums">
                                {{ collect($atributPreview['summary'] ?? [])->sum('update') }}
                            </div>
                            <div class="text-[11px] text-up-primary/80">Akan disinkronkan / diperbarui</div>
                        </div>
                        <div class="p-4 rounded-2xl bg-up-red/10 border border-up-red/30 space-y-1">
                            <div class="text-[10px] uppercase font-bold text-up-red">Baris Error</div>
                            <div class="text-2xl font-black text-up-red tabular-nums">{{ $atributPreview['total_error'] ?? 0 }}</div>
                            <div class="text-[11px] text-up-red/80">Kolom wajib kosong / tidak valid</div>
                        </div>
                    </div>

                    <!-- Sub-tab Selector per Atribut Type -->
                    <div class="flex items-center gap-2 overflow-x-auto pb-1 border-b border-black/10 dark:border-white/10 scrollbar-none scroll-smooth touch-pan-x flex-nowrap w-full min-w-0 -mx-1 px-1 sm:mx-0 sm:px-0">
                        @php
                            $tabLabels = [
                                'kategori' => 'Kategori & Sub',
                                'brand' => 'Brand / Merk',
                                'kualitas' => 'Kualitas / Grade',
                                'satuan' => 'Satuan Unit',
                                'rak' => 'Rak Gudang',
                                'tipe_hp' => 'Tipe HP',
                            ];
                        @endphp
                        @foreach($tabLabels as $key => $label)
                            @php
                                $sum = $atributPreview['summary'][$key] ?? ['total' => 0, 'baru' => 0, 'update' => 0, 'error' => 0];
                                $isActive = ($atributActivePreviewTab ?? 'kategori') === $key;
                            @endphp
                            <button type="button"
                                    wire:click="setAtributActivePreviewTab('{{ $key }}')"
                                    class="flex-shrink-0 px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2 cursor-pointer whitespace-nowrap {{ $isActive ? 'bg-up-primary text-white shadow' : 'bg-black/5 dark:bg-white/5 text-ink-400 hover:text-white' }}">
                                <span>{{ $label }}</span>
                                <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $isActive ? 'bg-white/20 text-white' : 'bg-black/20 text-ink-300' }}">
                                    {{ $sum['total'] }}
                                </span>
                            </button>
                        @endforeach
                    </div>

                    <!-- Data Table Preview -->
                    <div class="p-5 rounded-2xl glass-panel border border-black/10 dark:border-white/10 space-y-4">
                        @php
                            $activeItems = $atributPreview['items'][$atributActivePreviewTab ?? 'kategori'] ?? [];
                        @endphp

                        @if(empty($activeItems))
                            <div class="py-12 text-center text-xs text-ink-400">
                                Tidak ada baris data untuk jenis atribut <strong>{{ $tabLabels[$atributActivePreviewTab ?? 'kategori'] ?? ($atributActivePreviewTab ?? 'kategori') }}</strong> di dalam file ini.
                            </div>
                        @else
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-xs">
                                    <thead>
                                        <tr class="border-b border-black/10 dark:border-white/10 text-ink-400 text-[10px] uppercase font-bold">
                                            <th class="py-2.5 px-3">No</th>
                                            <th class="py-2.5 px-3">Baris</th>
                                            @if(($atributActivePreviewTab ?? 'kategori') === 'kategori')
                                                <th class="py-2.5 px-3">Kategori Utama</th>
                                                <th class="py-2.5 px-3">Sub Kategori</th>
                                                <th class="py-2.5 px-3">Slug</th>
                                                <th class="py-2.5 px-3">Urutan</th>
                                            @elseif(($atributActivePreviewTab ?? 'kategori') === 'brand')
                                                <th class="py-2.5 px-3">Nama Brand</th>
                                                <th class="py-2.5 px-3">Keterangan</th>
                                            @elseif(($atributActivePreviewTab ?? 'kategori') === 'kualitas')
                                                <th class="py-2.5 px-3">Nama Kualitas / Grade</th>
                                                <th class="py-2.5 px-3">Brand Terkait</th>
                                                <th class="py-2.5 px-3">Keterangan</th>
                                            @elseif(($atributActivePreviewTab ?? 'kategori') === 'satuan')
                                                <th class="py-2.5 px-3">Kode Satuan</th>
                                                <th class="py-2.5 px-3">Nama Satuan</th>
                                            @elseif(($atributActivePreviewTab ?? 'kategori') === 'rak')
                                                <th class="py-2.5 px-3">Gudang</th>
                                                <th class="py-2.5 px-3">Kode Rak</th>
                                                <th class="py-2.5 px-3">Nama Rak</th>
                                                <th class="py-2.5 px-3">Zona</th>
                                            @elseif(($atributActivePreviewTab ?? 'kategori') === 'tipe_hp')
                                                <th class="py-2.5 px-3">Merk</th>
                                                <th class="py-2.5 px-3">Model</th>
                                                <th class="py-2.5 px-3">Kode Produk</th>
                                                <th class="py-2.5 px-3">Nama Lengkap</th>
                                            @endif
                                            <th class="py-2.5 px-3 text-right">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-black/5 dark:divide-white/5">
                                        @foreach(array_slice($activeItems, 0, 100) as $idx => $row)
                                            <tr class="hover:bg-white/[0.02] transition">
                                                <td class="py-2.5 px-3 text-ink-400 font-mono">{{ $idx + 1 }}</td>
                                                <td class="py-2.5 px-3 text-ink-400 font-mono">#{{ $row['_baris'] ?? '-' }}</td>
                                                @if(($atributActivePreviewTab ?? 'kategori') === 'kategori')
                                                    <td class="py-2.5 px-3 font-bold text-ink-900 dark:text-white">{{ $row['kategori_utama'] ?? '-' }}</td>
                                                    <td class="py-2.5 px-3 text-ink-300">{{ $row['sub_kategori'] ?: '-' }}</td>
                                                    <td class="py-2.5 px-3 font-mono text-[11px] text-ink-400">{{ $row['kode_slug'] ?? '-' }}</td>
                                                    <td class="py-2.5 px-3 tabular-nums text-ink-400">{{ $row['urutan'] ?? 0 }}</td>
                                                @elseif(($atributActivePreviewTab ?? 'kategori') === 'brand')
                                                    <td class="py-2.5 px-3 font-bold text-ink-900 dark:text-white">{{ $row['nama'] ?? '-' }}</td>
                                                    <td class="py-2.5 px-3 text-ink-400">{{ $row['keterangan'] ?: '-' }}</td>
                                                @elseif(($atributActivePreviewTab ?? 'kategori') === 'kualitas')
                                                    <td class="py-2.5 px-3 font-bold text-ink-900 dark:text-white">{{ $row['nama'] ?? '-' }}</td>
                                                    <td class="py-2.5 px-3 text-ink-300">{{ $row['brand'] ?: 'Universal (Semua Brand)' }}</td>
                                                    <td class="py-2.5 px-3 text-ink-400">{{ $row['keterangan'] ?: '-' }}</td>
                                                @elseif(($atributActivePreviewTab ?? 'kategori') === 'satuan')
                                                    <td class="py-2.5 px-3 font-mono font-bold text-up-mint uppercase">{{ $row['kode'] ?? '-' }}</td>
                                                    <td class="py-2.5 px-3 text-ink-900 dark:text-white">{{ $row['nama'] ?? '-' }}</td>
                                                @elseif(($atributActivePreviewTab ?? 'kategori') === 'rak')
                                                    <td class="py-2.5 px-3 text-ink-300">{{ $row['gudang'] ?: 'Gudang Utama (Default)' }}</td>
                                                    <td class="py-2.5 px-3 font-mono font-bold text-up-mint">{{ $row['kode'] ?? '-' }}</td>
                                                    <td class="py-2.5 px-3 text-ink-900 dark:text-white">{{ $row['nama'] ?? '-' }}</td>
                                                    <td class="py-2.5 px-3 text-ink-400">{{ $row['zona'] ?: '-' }}</td>
                                                @elseif(($atributActivePreviewTab ?? 'kategori') === 'tipe_hp')
                                                    <td class="py-2.5 px-3 font-bold text-up-primary">{{ $row['merk'] ?? '-' }}</td>
                                                    <td class="py-2.5 px-3 font-semibold text-ink-900 dark:text-white">{{ $row['model'] ?? '-' }}</td>
                                                    <td class="py-2.5 px-3 font-mono text-ink-300">{{ $row['kode_produk'] ?? '-' }}</td>
                                                    <td class="py-2.5 px-3 text-ink-400">{{ $row['nama'] ?: '-' }}</td>
                                                @endif
                                                <td class="py-2.5 px-3 text-right">
                                                    @if(($row['status'] ?? '') === 'baru')
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-up-mint/20 text-up-mint">
                                                            + Baru
                                                        </span>
                                                    @elseif(($row['status'] ?? '') === 'update')
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-up-primary/20 text-up-primary">
                                                            ⟳ Perbarui
                                                        </span>
                                                    @else
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-up-red/20 text-up-red" title="{{ $row['error_msg'] ?? '' }}">
                                                            ⚠ {{ $row['error_msg'] ?? 'Error' }}
                                                        </span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            @if(count($activeItems) > 100)
                                <div class="text-center text-[11px] text-ink-400 pt-2">
                                    Menampilkan 100 dari {{ count($activeItems) }} baris data. Seluruh baris valid akan diproses saat konfirmasi.
                                </div>
                            @endif
                        @endif
                    </div>

                    <!-- Action Controls -->
                    <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-2">
                        <button type="button"
                                wire:click="cancelImportAtribut"
                                class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-black/5 dark:bg-white/5 border border-black/10 dark:border-white/10 text-ink-300 font-bold text-xs hover:bg-black/10 transition cursor-pointer">
                            ← Batalkan &amp; Ganti Berkas
                        </button>

                        <button type="button"
                                wire:click="commitImportAtribut"
                                wire:loading.attr="disabled"
                                class="w-full sm:w-auto px-6 py-2.5 rounded-xl bg-up-primary hover:bg-up-primary/90 text-white font-bold text-xs shadow-md shadow-up-primary/20 transition cursor-pointer disabled:opacity-50 flex items-center justify-center gap-2">
                            <span wire:loading.remove wire:target="commitImportAtribut">Konfirmasi &amp; Proses Import Atribut ✓</span>
                            <span wire:loading wire:target="commitImportAtribut" class="flex items-center gap-2">
                                <span class="animate-spin">⏳</span>
                                <span>Menyimpan ke Database...</span>
                            </span>
                        </button>
                    </div>
                </div>

            @elseif($atributStep === 'selesai')
                <!-- Step 3: Ringkasan Selesai Import Atribut -->
                <div class="max-w-xl mx-auto p-6 sm:p-8 rounded-2xl glass-panel border border-black/10 dark:border-white/10 space-y-6 text-center">
                    <div class="w-16 h-16 rounded-full bg-up-mint/10 border border-up-mint/20 text-up-mint text-3xl flex items-center justify-center mx-auto shadow-lg shadow-up-mint/10">
                        ✓
                    </div>

                    <div class="space-y-1.5">
                        <h2 class="text-xl sm:text-2xl font-black text-ink-950 dark:text-white">
                            Import Atribut Produk Berhasil!
                        </h2>
                        <p class="text-xs text-ink-400">
                            Seluruh master atribut telah berhasil disimpan dan disinkronkan ke database. Master produk kini siap diimpor dengan referensi lengkap.
                        </p>
                    </div>

                    <!-- Breakdown Metrics -->
                    <div class="p-4 rounded-xl bg-black/40 border border-white/5 text-left text-xs space-y-2">
                        <div class="font-bold text-ink-300 pb-1 border-b border-white/10 flex items-center justify-between">
                            <span>Rincian Data Tersimpan</span>
                            <span class="text-up-mint font-mono font-bold">{{ $atributImportResult['total_berhasil'] ?? 0 }} Data Berhasil</span>
                        </div>

                        <div class="grid grid-cols-2 gap-2 text-[11px] pt-1">
                            @foreach(['kategori' => 'Kategori', 'brand' => 'Brand', 'kualitas' => 'Kualitas', 'satuan' => 'Satuan', 'rak' => 'Rak', 'tipe_hp' => 'Tipe HP'] as $k => $l)
                                @php
                                    $r = $atributImportResult[$k] ?? ['sukses' => 0, 'update' => 0];
                                    $tot = ($r['sukses'] ?? 0) + ($r['update'] ?? 0);
                                @endphp
                                <div class="flex items-center justify-between p-2 rounded-lg bg-white/[0.02] border border-white/5">
                                    <span class="text-ink-400">{{ $l }}</span>
                                    <span class="font-bold font-mono text-ink-200">
                                        {{ $tot }} <span class="text-[9px] text-ink-500">({{ $r['sukses'] ?? 0 }} baru, {{ $r['update'] ?? 0 }} update)</span>
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- Bottom Next Step CTA -->
                    <div class="flex flex-col sm:flex-row items-center justify-center gap-3 pt-2">
                        <button type="button"
                                wire:click="cancelImportAtribut"
                                class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-black/5 dark:bg-white/5 border border-black/10 dark:border-white/10 text-ink-300 font-bold text-xs hover:bg-black/10 transition cursor-pointer">
                            Import Atribut Lainnya
                        </button>
                    </div>
                </div>
            @endif
        </div>
    @endif
    @if($activeTab === 'master')
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <x-prism.glass-card title="Jenis Servis & Garansi" subtitle="Kategori & durasi garansi editable (T-16)">
                <div class="space-y-2">
                    @foreach($jenisServis as $j)
                        <div class="flex justify-between items-center py-2 border-b border-white/5 last:border-0">
                            <div>
                                <div class="flex items-center gap-2">
                                    <p class="text-xs font-bold text-white">{{ $j->nama }}</p>
                                    @if($j->is_default || $j->kode === 'SVC-UMUM')
                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-semibold bg-emerald-500/15 text-emerald-400 border border-emerald-500/20">Default</span>
                                    @endif
                                </div>
                                <p class="text-[10px] text-ink-400 font-mono">
                                    {{ $j->kode }} · {{ $j->kategori }} · est. {{ $j->estimasi_durasi }} mnt · Rp {{ number_format($j->biaya_jasa ?? 0, 0, ',', '.') }}
                                </p>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-semibold {{ $j->is_part_original ? 'text-up-accent' : 'text-up-mint' }} tabular-nums">
                                    {{ $j->durasi_garansi_hari }} hari
                                </span>
                                @if($j->butuh_part)
                                    <span class="text-[9px] text-up-primary bg-up-primary/10 px-1.5 py-0.5 rounded">part</span>
                                @endif
                                <button wire:click="openJenisServisModal({{ $j->id }})" class="text-[11px] text-up-primary hover:text-indigo-400 font-semibold cursor-pointer">Edit</button>
                                @if($j->is_default || $j->kode === 'SVC-UMUM')
                                    <span class="text-ink-500 text-[11px] cursor-not-allowed" title="Jenis servis default sistem dilindungi">🔒 Default</span>
                                @else
                                    <button wire:click="hapusJenisServis({{ $j->id }})" wire:confirm="Hapus jenis servis ini? Tiket atau estimasi terkait otomatis dialihkan ke jenis servis default SVC-UMUM." class="text-up-red hover:underline text-[11px] cursor-pointer">Hapus</button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="mt-3">
                    <button wire:click="openJenisServisModal()" class="px-3 py-2 rounded-lg bg-up-mint hover:opacity-90 text-ink-950 font-bold text-[11px] cursor-pointer">+ Jenis Servis Baru</button>
                </div>
            </x-prism.glass-card>

            <x-prism.glass-card title="Chart of Account (COA)" subtitle="Standar retail + servis (PRD §4.6)">
                <div class="max-h-96 overflow-y-auto space-y-1 pr-1">
                    @foreach($coaList as $akun)
                        <div class="flex justify-between py-1.5 border-b border-white/5 last:border-0 text-xs">
                            <span class="font-mono text-up-primary">{{ $akun->kode }}</span>
                            <span class="text-ink-200 flex-1 ml-2">{{ $akun->nama }}</span>
                            <span class="text-[9px] uppercase text-ink-400">{{ $akun->tipe }}</span>
                        </div>
                    @endforeach
                </div>
                <p class="text-[10px] text-ink-500 mt-3">Kelola di Modul Akunting → COA (editable terbatas super-admin/finance).</p>
            </x-prism.glass-card>
        </div>
    @endif

    @if($activeTab === 'integrasi')
        <div class="space-y-6">
                @php $isub = $integrasiSub; @endphp
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Main Form (Col Span 2) -->
                <div class="lg:col-span-2 space-y-6">
                    @if($isub === '' || $isub === 'wa')
                    @php $waShowAll = ($isub === ''); @endphp
                    <!-- ===== Halaman WA: 3 langkah jelas ===== -->
                    <div class="p-3 sm:p-4 rounded-2xl glass-panel border border-white/10 space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="min-w-0">
                                <h2 class="text-sm sm:text-base font-bold text-white">WhatsApp Gateway</h2>
                                <p class="text-[11px] text-ink-400 mt-0.5">Urutan kerja: pilih server aktif → atur isi pesan → pantau & kirim ulang yang gagal.</p>
                            </div>
                            <div class="flex flex-wrap gap-1.5 text-[10px] font-bold shrink-0">
                                <span class="px-2 py-1 rounded-lg bg-white/5 border border-white/10 text-ink-300">{{ $waRingkasan['server'] }} server</span>
                                <span class="px-2 py-1 rounded-lg bg-up-mint/15 border border-up-mint/25 text-up-mint">{{ $waRingkasan['aktif'] }} aktif</span>
                                <span class="px-2 py-1 rounded-lg bg-up-primary/15 border border-up-primary/25 text-up-primary">{{ $waRingkasan['sehat'] }} sehat</span>
                                @if($waRingkasan['gagal'] > 0)
                                    <span class="px-2 py-1 rounded-lg bg-up-red/15 border border-up-red/25 text-up-red">{{ $waRingkasan['gagal'] }} gagal</span>
                                @endif
                            </div>
                        </div>
                        @if(! $waShowAll)
                        <div class="flex flex-wrap gap-2" role="tablist" aria-label="Bagian pengaturan WhatsApp">
                            @foreach([
                                'server' => ['🖥️', '1. Server & Uji Kirim', 'Centang server aktif, cek koneksi, kirim WA uji'],
                                'template' => ['✉️', '2. Template Pesan', 'Nyalakan/matikan & edit isi pesan otomatis'],
                                'log' => ['📋', '3. Log & Kirim Ulang', 'Lihat yang gagal, nama & nomor penerima, resend'],
                            ] as $tabKey => $tabInfo)
                                <button type="button" wire:click="setWaTab('{{ $tabKey }}')" role="tab"
                                        aria-selected="{{ $waTab === $tabKey ? 'true' : 'false' }}"
                                        class="px-3 py-2 rounded-xl border text-left cursor-pointer transition min-h-[44px] {{ $waTab === $tabKey ? 'bg-up-primary/15 border-up-primary/40' : 'bg-white/5 border-white/10 hover:border-white/25' }}">
                                    <span class="block text-xs font-bold {{ $waTab === $tabKey ? 'text-up-primary' : 'text-white' }}">{{ $tabInfo[0] }} {{ $tabInfo[1] }}</span>
                                    <span class="block text-[10px] text-ink-400 mt-0.5">{{ $tabInfo[2] }}</span>
                                </button>
                            @endforeach
                        </div>
                        @else
                        <p class="text-[10px] text-ink-400">Tampilan «Semua Integrasi» — ketiga bagian (Server, Template, Log) ditampilkan berurutan. Buka <code class="font-mono text-up-primary">sub=wa</code> untuk tampilan bertab yang lebih ringkas.</p>
                        @endif
                    </div>

                    @if($waShowAll || $waTab === 'server')
                    <!-- Nomor uji dipakai semua tombol "Uji Kirim" di bawah -->
                    <div class="p-3 sm:p-4 rounded-2xl bg-up-amber/[0.06] border border-up-amber/25">
                        <p class="text-xs font-bold text-white mb-2">📲 Nomor untuk uji kirim</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[10px] font-semibold text-ink-300 mb-1">Nama penerima (opsional)</label>
                                <input type="text" wire:model="integrasiForm.wa_test_name" placeholder="Mis. Pak Budi / Kasir Toko" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs" />
                                <p class="text-[10px] text-ink-400 mt-1">Nama ini muncul di pesan uji & log.</p>
                            </div>
                            <div>
                                <label class="block text-[10px] font-semibold text-ink-300 mb-1">Nomor WhatsApp tujuan uji *</label>
                                <input type="text" wire:model="integrasiForm.wa_test_number" placeholder="08xxxxxxxxxx atau 628xxxxxxxxxx" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-mono" />
                                <p class="text-[10px] text-ink-400 mt-1">Dipakai tombol <strong class="text-white">Uji Kirim</strong> pada tiap server di bawah.</p>
                            </div>
                        </div>
                    </div>

                    <!-- Multi Gateway WhatsApp -->
                    <x-prism.glass-card title="Multi Gateway WhatsApp (Multi VPS)" subtitle="Beberapa server OpenWA di VPS berbeda, masing-masing bisa punya banyak sesi. Pilih mana yang dipakai.">
                        <div class="space-y-3">
                            <div>
                                <p class="text-xs font-semibold text-ink-300 mb-1.5">Aturan Pemilihan Target</p>
                                <div class="flex flex-wrap gap-2">
                                    @foreach([
                                        'primary' => 'Primary (urutan pertama sehat)',
                                        'round_robin' => 'Round-robin (giliran per pesan)',
                                        'failover' => 'Failover (coba semua sampai sukses)',
                                    ] as $modeKey => $modeLabel)
                                        <label class="px-3 py-1.5 rounded-xl border text-[11px] font-bold cursor-pointer transition {{ $waMode === $modeKey ? 'bg-up-primary/15 border-up-primary/40 text-up-primary' : 'bg-white/5 border-white/10 text-ink-300 hover:bg-white/10' }}">
                                            <input type="radio" wire:model.live="waMode" value="{{ $modeKey }}" class="sr-only" />
                                            {{ $modeLabel }}
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            @forelse($waServers as $i => $server)
                                @php
                                    $serverAktif = (bool) ($server['enabled'] ?? false);
                                    $serverSehat = isset($waServerStatus[$server['id'] ?? '']) ? (bool) ($waServerStatus[$server['id']]['ok'] ?? false) : null;
                                @endphp
                                <div class="p-3 rounded-xl border space-y-3 {{ $serverAktif ? 'bg-up-mint/[0.04] border-up-mint/25' : 'bg-white/[0.02] border-white/10' }}">
                                    <!-- Baris 1: status aktif + nama server -->
                                    <div class="flex flex-col sm:flex-row sm:items-center gap-2 justify-between">
                                        <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                            <button type="button" wire:click="toggleWaServer({{ $i }})" role="switch" aria-checked="{{ $serverAktif ? 'true' : 'false' }}" title="Klik untuk menyalakan / mematikan server ini" class="inline-flex items-center gap-2 cursor-pointer shrink-0 group">
                                                <span class="w-5 h-5 rounded-md border-2 flex items-center justify-center text-[11px] font-black leading-none transition {{ $serverAktif ? 'bg-up-mint border-up-mint text-ink-950' : 'bg-white/5 border-white/25 text-transparent group-hover:border-white/50' }}">✓</span>
                                                <span class="text-[11px] font-bold {{ $serverAktif ? 'text-up-mint' : 'text-ink-400' }}">{{ $serverAktif ? 'AKTIF' : 'NONAKTIF' }}</span>
                                            </button>
                                            <input type="text" wire:model="waServers.{{ $i }}.label" placeholder="Nama server (mis. VPS Jakarta)" class="flex-1 min-w-0 px-2.5 py-1.5 rounded-lg glass-input text-xs font-bold" />
                                            @if($serverSehat !== null)
                                                <span class="shrink-0 px-2 py-0.5 rounded-full text-[9px] font-bold border {{ $serverSehat ? 'bg-up-mint/15 text-up-mint border-up-mint/25' : 'bg-up-red/15 text-up-red border-up-red/25' }}">
                                                    {{ $serverSehat ? '● SEHAT' : '● GAGAL' }}
                                                </span>
                                            @else
                                                <span class="shrink-0 px-2 py-0.5 rounded-full text-[9px] font-bold border bg-white/5 text-ink-400 border-white/10">BELUM DICEK</span>
                                            @endif
                                        </div>
                                        <div class="flex flex-wrap gap-1.5">
                                            <button type="button" wire:click="ujiWaServer({{ $i }})" wire:loading.attr="disabled" class="px-3 py-1.5 rounded-lg bg-up-amber/15 hover:bg-up-amber/25 border border-up-amber/40 text-[10px] font-bold text-up-amber cursor-pointer disabled:opacity-50">📲 Uji Kirim</button>
                                            <button type="button" wire:click="cekWaServer({{ $i }})" class="px-2.5 py-1.5 rounded-lg bg-white/5 hover:bg-white/10 border border-white/10 text-[10px] font-bold text-ink-200 cursor-pointer">🔎 Cek Koneksi</button>
                                            <button type="button" wire:click="muatSesiWaServer({{ $i }})" wire:loading.attr="disabled" class="px-2.5 py-1.5 rounded-lg bg-up-primary/15 hover:bg-up-primary/25 border border-up-primary/25 text-[10px] font-bold text-up-primary cursor-pointer">🔄 Muat Sesi</button>
                                            <button type="button" wire:click="simpanWaServer({{ $i }})" wire:loading.attr="disabled" class="px-2.5 py-1.5 rounded-lg bg-up-mint/15 hover:bg-up-mint/25 border border-up-mint/25 text-[10px] font-bold text-up-mint cursor-pointer">💾 Simpan</button>
                                            <button type="button" wire:click="hapusWaServer({{ $i }})" wire:confirm="Hapus server ini dari daftar?" class="px-2.5 py-1.5 rounded-lg bg-up-red/10 hover:bg-up-red/20 border border-up-red/25 text-[10px] font-bold text-up-red cursor-pointer">🗑 Hapus</button>
                                        </div>
                                    </div>
                                    <p class="text-[10px] text-ink-400">Tombol <strong class="text-up-amber">📲 Uji Kirim</strong> mengirim ke nomor pada kartu <strong class="text-white">Nomor untuk uji kirim</strong> di atas. Centang sesi yang dipakai sebelum uji.</p>

                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-2">
                                        <div class="md:col-span-2">
                                            <label class="block text-[10px] font-semibold text-ink-400 mb-1">API Base URL OpenWA</label>
                                            <input type="url" wire:model="waServers.{{ $i }}.url" class="w-full px-2.5 py-1.5 rounded-lg glass-input text-xs font-mono" placeholder="http://10.0.0.5:2785/api" />
                                            @error('waServerUrl.'.$i) <p class="mt-1 text-[10px] text-up-red">{{ $message }}</p> @enderror
                                        </div>
                                        <div>
                                            <label class="block text-[10px] font-semibold text-ink-400 mb-1">Prioritas</label>
                                            <input type="number" min="1" wire:model="waServers.{{ $i }}.priority" class="w-full px-2.5 py-1.5 rounded-lg glass-input text-xs" />
                                        </div>
                                    </div>

                                    <div>
                                        <div class="flex items-center justify-between gap-2 mb-1">
                                            <label class="block text-[10px] font-semibold text-ink-400">API Key Operator (per VPS)</label>
                                            @if(($server['token_tersimpan'] ?? false) && $waServerRevealIndex !== $i)
                                                <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-up-mint/15 text-up-mint border border-up-mint/25">● Tersimpan Terenkripsi</span>
                                            @endif
                                        </div>
                                        <input
                                            @if($waServerRevealIndex === $i) type="text" @else type="password" @endif
                                            wire:model="waServers.{{ $i }}.token"
                                            autocomplete="new-password"
                                            class="w-full px-2.5 py-1.5 rounded-lg glass-input text-xs font-mono"
                                            placeholder="{{ ($server['token_tersimpan'] ?? false) ? 'Kosongkan jika tidak mengganti' : 'API key operator server ini' }}"
                                        />
                                        @error('waServerToken.'.$i) <p class="mt-1 text-[10px] text-up-red">{{ $message }}</p> @enderror
                                        @if(($server['token_tersimpan'] ?? false) && $waServerRevealIndex !== $i)
                                            <div class="mt-1.5 flex flex-col sm:flex-row gap-2">
                                                <input type="password" wire:model="waServerRevealPassword" placeholder="Password akun untuk melihat API key" class="flex-1 px-2.5 py-1.5 rounded-lg glass-input text-xs" />
                                                <button type="button" wire:click="revealWaServerKey({{ $i }})" class="px-2.5 py-1.5 rounded-lg bg-white/10 hover:bg-white/15 text-[10px] font-bold text-white cursor-pointer">Lihat Key</button>
                                            </div>
                                            @error('waServerRevealPassword') <p class="mt-1 text-[10px] text-up-red">{{ $message }}</p> @enderror
                                        @elseif($waServerRevealIndex === $i)
                                            <button type="button" wire:click="hideWaServerKey" class="mt-1.5 px-2.5 py-1 rounded-lg bg-up-amber/15 text-up-amber text-[10px] font-bold cursor-pointer">Sembunyikan Key</button>
                                        @endif
                                    </div>

                                    @if(! empty($server['sessions']))
                                        <div class="space-y-1">
                                            <p class="text-[10px] font-bold text-ink-400 uppercase tracking-wider">Sesi dipakai</p>
                                            @foreach($server['sessions'] as $j => $session)
                                                <div class="flex items-center gap-2 p-2 rounded-lg bg-black/20 border border-white/5 text-[11px]">
                                                    <input type="checkbox" wire:model="waServers.{{ $i }}.sessions.{{ $j }}.enabled" class="accent-up-primary" />
                                                    <span class="font-mono text-ink-200 truncate">{{ $session['id'] }}</span>
                                                    <span class="text-ink-400 truncate">{{ $session['label'] ?? '' }}</span>
                                                    @if(! empty($session['phone'])) <span class="text-ink-400">+{{ $session['phone'] }}</span> @endif
                                                    @if(! empty($session['status']))
                                                        <span class="ml-auto px-1.5 py-0.5 rounded text-[9px] font-bold border {{ \App\Modules\Notifikasi\Services\OpenWaManagerService::isReadyStatus($session['status'] ?? null) ? 'bg-up-mint/15 text-up-mint border-up-mint/25' : 'bg-up-amber/15 text-up-amber border-up-amber/25' }}">
                                                            {{ strtoupper($session['status']) }}
                                                        </span>
                                                    @endif
                                                    <input type="number" min="1" wire:model="waServers.{{ $i }}.sessions.{{ $j }}.priority" class="w-14 px-1.5 py-0.5 rounded glass-input text-[10px]" title="Prioritas" />
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <p class="text-[10px] text-ink-400">Belum ada sesi. Klik <span class="font-bold">Muat Sesi</span> untuk mendeteksi sesi di VPS ini.</p>
                                    @endif
                                </div>
                            @empty
                                <p class="text-[11px] text-ink-400">Belum ada server gateway. Tambahkan server OpenWA (boleh dari VPS berbeda).</p>
                            @endforelse

                            <button type="button" wire:click="tambahWaServer" class="px-3 py-1.5 rounded-lg bg-up-primary/15 hover:bg-up-primary/25 border border-up-primary/25 text-[11px] font-bold text-up-primary cursor-pointer">+ Tambah Server</button>

                            @if($waGatewayMessage !== '')
                                <div class="p-2.5 rounded-lg bg-white/5 border border-white/10 text-[10px] text-ink-200">{{ $waGatewayMessage }}</div>
                            @endif

                            <p class="text-[10px] text-ink-400">Klik <span class="font-bold">Simpan Server</span> pada tiap kartu — cukup itu, tidak perlu menekan Simpan Pengaturan global. Token disimpan terenkripsi dan langsung dipakai pengiriman.</p>
                        </div>
                    </x-prism.glass-card>

                    @if(! $waShowAll)
                    <!-- Setup lanjutan: disembunyikan agar halaman utama tetap sederhana -->
                    <button type="button" wire:click="toggleWaAdvanced" class="w-full flex items-center justify-between gap-3 px-4 py-3 rounded-2xl border border-white/10 bg-white/[0.02] hover:bg-white/[0.05] cursor-pointer transition text-left">
                        <span>
                            <span class="block text-xs font-bold text-white">⚙️ Setup lanjutan (jarang diubah)</span>
                            <span class="block text-[10px] text-ink-400 mt-0.5">Kredensial gateway lama (Fonnte/Wablas), Setup Otomatis OpenWA, QR / kode pairing, dan uji gateway lama.</span>
                        </span>
                        <span class="shrink-0 px-3 py-1.5 rounded-lg bg-white/5 border border-white/10 text-[10px] font-bold text-up-primary">{{ $waAdvancedOpen ? 'Tutup ▲' : 'Buka ▼' }}</span>
                    </button>
                    @endif

                    @if($waShowAll || $waAdvancedOpen)
                    <!-- WhatsApp Gateway Card -->
                    <x-prism.glass-card title="WhatsApp Gateway & Notifikasi Otomatis" subtitle="Koneksi gateway pesan keluar via WhatsApp (Fonnte, Wablas, OpenWA self-hosted, atau Custom)">
                        <div class="space-y-4">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-ink-300 mb-1.5">Provider Gateway *</label>
                                    <select wire:model.live="integrasiForm.wa_provider" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium">
                                        <option value="fonnte" class="bg-ink-900">Fonnte (Rekomendasi)</option>
                                        <option value="wablas" class="bg-ink-900">Wablas</option>
                                        <option value="openwa" class="bg-ink-900">OpenWA (Self-Hosted Gateway)</option>
                                        <option value="custom" class="bg-ink-900">Custom Webhook / HTTP Gateway</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-ink-300 mb-1.5">API Endpoint URL *</label>
                                    <input
                                        type="url"
                                        wire:model="integrasiForm.wa_url"
                                        class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium font-mono"
                                        placeholder="{{ ($integrasiForm['wa_provider'] ?? '') === 'openwa' ? 'http://127.0.0.1:2785/api' : 'https://api.fonnte.com/send' }}"
                                    />
                                    @error('integrasiForm.wa_url') <p class="text-up-red text-[10px] mt-1">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <div class="flex items-center justify-between gap-2 mb-1.5">
                                        <label class="block text-xs font-semibold text-ink-300">
                                            {{ ($integrasiForm['wa_provider'] ?? '') === 'openwa' ? 'Operator API Key *' : 'Token / API Key *' }}
                                        </label>
                                        @if($waTokenConfigured)
                                            <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-up-mint/15 text-up-mint border border-up-mint/25">
                                                ● Tersimpan Terenkripsi
                                            </span>
                                        @endif
                                    </div>
                                    <input
                                        @if($waTokenRevealed) type="text" @else type="password" @endif
                                        wire:model="integrasiForm.wa_token"
                                        autocomplete="new-password"
                                        autocapitalize="off"
                                        autocorrect="off"
                                        spellcheck="false"
                                        class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium font-mono"
                                        placeholder="{{ $waTokenConfigured ? 'Kosongkan jika tidak ingin mengganti token tersimpan' : (($integrasiForm['wa_provider'] ?? '') === 'openwa' ? 'Kosongkan dulu — terisi otomatis saat Setup Otomatis di bawah' : 'Masukkan token / API key gateway WA') }}"
                                    />
                                    @if($waTokenConfigured && ! $waTokenRevealed)
                                        <div class="mt-2 flex flex-col sm:flex-row gap-2">
                                            <input
                                                type="password"
                                                wire:model="waRevealPassword"
                                                autocomplete="current-password"
                                                placeholder="Password akun untuk melihat API key"
                                                class="flex-1 px-3 py-2 rounded-lg glass-input text-xs"
                                            />
                                            <button
                                                type="button"
                                                wire:click="revealWaToken"
                                                wire:loading.attr="disabled"
                                                class="px-3 py-2 rounded-lg bg-white/10 hover:bg-white/15 text-[11px] font-bold text-white transition cursor-pointer disabled:opacity-50"
                                            >
                                                <span wire:loading.remove wire:target="revealWaToken">Lihat API Key</span>
                                                <span wire:loading wire:target="revealWaToken">...</span>
                                            </button>
                                        </div>
                                        @error('waRevealPassword')
                                            <p class="mt-1 text-[10px] text-up-red">{{ $message }}</p>
                                        @enderror
                                    @elseif($waTokenRevealed)
                                        <button
                                            type="button"
                                            wire:click="hideWaToken"
                                            class="mt-2 px-3 py-1.5 rounded-lg bg-up-amber/15 text-up-amber text-[10px] font-bold hover:bg-up-amber/25 transition cursor-pointer"
                                        >
                                            Sembunyikan API Key
                                        </button>
                                    @endif
                                    <p class="text-[10px] text-ink-400 mt-1">
                                        {{ ($integrasiForm['wa_provider'] ?? '') === 'openwa'
                                            ? 'Kosongkan saat pertama kali setup — tombol ⚡ Setup Otomatis di bawah akan mencetak dan menyimpan Operator Key ini.'
                                            : 'Dapatkan dari dashboard penyedia WA gateway Anda.' }}
                                    </p>
                                </div>
                                @if(($integrasiForm['wa_provider'] ?? '') === 'openwa')
                                    <div>
                                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">ID Sesi OpenWA (UUID) *</label>
                                        <input type="text" wire:model="integrasiForm.wa_session" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium font-mono" placeholder="Kosongkan dulu — terisi otomatis UUID saat Setup Otomatis" />
                                        <p class="text-[10px] text-ink-400 mt-1">Berisi <span class="font-mono">UUID</span> sesi OpenWA. Biarkan kosong saat setup awal, nanti terisi otomatis oleh panel di bawah.</p>
                                        @error('integrasiForm.wa_session') <p class="text-up-red text-[10px] mt-1">{{ $message }}</p> @enderror
                                    </div>
                                @else
                                    <div>
                                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Device ID (Opsional)</label>
                                        <input type="text" wire:model="integrasiForm.wa_device_id" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium font-mono" placeholder="Kosongkan bila single-device" />
                                    </div>
                                @endif
                            </div>

                            @if(($integrasiForm['wa_provider'] ?? '') === 'openwa')
                                @php
                                    $sessionStatusRaw = strtolower((string) ($openwaSessionStatus['status'] ?? ''));
                                    $sessionIsReady = \App\Modules\Notifikasi\Services\OpenWaManagerService::isReadyStatus($sessionStatusRaw);
                                    $sessionNeedPoll = ! $sessionIsReady && ($openwaQrData !== '' || in_array($sessionStatusRaw, ['created', 'initializing', 'qr_ready', 'authenticating'], true));
                                    $statusLabel = match ($sessionStatusRaw) {
                                        'ready', 'connected', 'working' => ['Terhubung & Siap', 'bg-up-mint/15 text-up-mint border-up-mint/30'],
                                        'qr_ready' => ['Menunggu Scan QR', 'bg-up-amber/15 text-up-amber border-up-amber/30'],
                                        'initializing', 'authenticating' => ['Menyambungkan Engine...', 'bg-up-primary/15 text-up-primary border-up-primary/30'],
                                        'created', 'disconnected', 'stopped' => ['Belum Aktif ('.$sessionStatusRaw.')', 'bg-white/10 text-ink-300 border-white/15'],
                                        default => $sessionStatusRaw !== '' ? [$sessionStatusRaw, 'bg-white/10 text-ink-300 border-white/15'] : null,
                                    };
                                @endphp
                                <div class="p-4 rounded-2xl bg-up-primary/[0.06] border border-up-primary/25 space-y-4" @if($sessionNeedPoll) wire:poll.4s="refreshOpenWaSessionStatus" @endif>
                                    <!-- Bar Kesehatan & Status Sesi -->
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="text-xs font-bold text-white">Manajemen Gateway OpenWA</span>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $openwaHealth === 'online' ? 'bg-up-mint/15 text-up-mint border-up-mint/30' : ($openwaHealth === 'offline' ? 'bg-up-red/15 text-up-red border-up-red/30' : 'bg-white/5 text-ink-400 border-white/10') }}">
                                                {{ $openwaHealth === 'online' ? '● Service Online' : ($openwaHealth === 'offline' ? '○ Offline / Tak Terjangkau' : '○ Belum Dicek') }}
                                            </span>
                                            @if($statusLabel)
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $statusLabel[1] }}">
                                                    {{ $statusLabel[0] }}
                                                </span>
                                            @endif
                                            @if(!empty($openwaSessionStatus['phone']))
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-mono bg-white/5 text-ink-200 border border-white/10">
                                                    +{{ $openwaSessionStatus['phone'] }}
                                                </span>
                                            @endif
                                        </div>
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <button type="button" wire:click="cekHealthOpenWa" wire:loading.attr="disabled" class="px-2.5 py-1.5 rounded-lg bg-white/5 hover:bg-white/10 border border-white/10 text-[11px] font-semibold text-ink-200 cursor-pointer disabled:opacity-50">
                                                <span wire:loading.remove wire:target="cekHealthOpenWa">Cek Health</span>
                                                <span wire:loading wire:target="cekHealthOpenWa">Mengecek...</span>
                                            </button>
                                            @if(filled($integrasiForm['wa_session'] ?? ''))
                                                <button type="button" wire:click="refreshOpenWaSessionStatus" wire:loading.attr="disabled" class="px-2.5 py-1.5 rounded-lg bg-white/5 hover:bg-white/10 border border-white/10 text-[11px] font-semibold text-ink-200 cursor-pointer disabled:opacity-50">
                                                    Refresh Status
                                                </button>
                                                @if(! $sessionIsReady)
                                                    <button type="button" wire:click="startSesiOpenWa" wire:loading.attr="disabled" class="px-2.5 py-1.5 rounded-lg bg-up-primary/20 hover:bg-up-primary/30 border border-up-primary/30 text-[11px] font-semibold text-up-primary cursor-pointer disabled:opacity-50">
                                                        Start Sesi
                                                    </button>
                                                @endif
                                            @endif
                                        </div>
                                    </div>

                                    @if($waKeyCheckMessage !== '')
                                        <div class="p-2.5 rounded-xl bg-up-red/10 border border-up-red/25 text-[10px] text-up-red">
                                            ⚠ {{ $waKeyCheckMessage }}
                                            <span class="block mt-0.5 text-ink-400">Gunakan tombol “Lihat API Key” (verifikasi password) lalu perbarui kunci operator jika perlu.</span>
                                        </div>
                                    @endif

                                    <!-- Setup Wizard 1-Klik -->
                                    <div class="p-3.5 rounded-xl bg-black/25 border border-white/10 space-y-3">
                                        <div>
                                            <p class="text-[11px] font-bold text-white">Setup Otomatis 1-Klik (Admin Key Dipakai Sekali)</p>
                                            <p class="text-[10px] text-ink-400 mt-0.5">
                                                Kosongkan 2 kolom di atas, lalu tempel Master Admin Key dari VPS (<code class="font-mono text-ink-200 select-all">docker exec openwa-api cat /app/data/.api-key; echo ""</code>). ERP otomatis membuat UUID sesi, menyalakan engine, mengisi Operator API Key terenkripsi, lalu menghapus Admin Key.
                                            </p>
                                        </div>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            <div>
                                                <label class="block text-[10px] font-semibold text-ink-300 mb-1">Nama Label Sesi</label>
                                                <input type="text" wire:model="openwaSessionName" class="w-full px-3 py-2 rounded-xl glass-input text-xs font-mono" placeholder="uteparts-erp" />
                                            </div>
                                            <div x-data="{ showAdminKey: false }">
                                                <label class="block text-[10px] font-semibold text-ink-300 mb-1">Master Admin Key OpenWA</label>
                                                <div class="relative flex items-center">
                                                    <input
                                                        :type="showAdminKey ? 'text' : 'password'"
                                                        wire:model="openwaAdminKey"
                                                        autocomplete="new-password"
                                                        autocapitalize="off"
                                                        autocorrect="off"
                                                        spellcheck="false"
                                                        class="w-full pl-3 pr-16 py-2 rounded-xl glass-input text-xs font-mono"
                                                        placeholder="owa_k1_... (opsional setelah setup)"
                                                    />
                                                    <button
                                                        type="button"
                                                        @click="showAdminKey = !showAdminKey"
                                                        class="absolute right-2 px-2 py-1 rounded-md text-[10px] font-semibold text-ink-300 hover:text-white bg-white/5 hover:bg-white/10 cursor-pointer"
                                                        x-text="showAdminKey ? 'Tutup' : 'Lihat'"
                                                    ></button>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <button type="button" wire:click="setupOpenWaOtomatis" wire:loading.attr="disabled" class="px-3.5 py-2 rounded-xl bg-up-primary hover:opacity-95 text-white text-xs font-bold cursor-pointer disabled:opacity-50">
                                                <span wire:loading.remove wire:target="setupOpenWaOtomatis">⚡ Hubungkan &amp; Buat Sesi Otomatis</span>
                                                <span wire:loading wire:target="setupOpenWaOtomatis">Menyiapkan OpenWA...</span>
                                            </button>
                                            <button type="button" wire:click="muatSesiOpenWa" wire:loading.attr="disabled" class="px-3 py-2 rounded-xl bg-white/5 hover:bg-white/10 border border-white/10 text-ink-200 text-xs font-semibold cursor-pointer disabled:opacity-50">
                                                📋 Muat Daftar Sesi
                                            </button>
                                        </div>

                                        @if(!empty($openwaSessions))
                                            <div class="pt-2 border-t border-white/10 space-y-1.5">
                                                <p class="text-[10px] font-semibold text-ink-300">Pilih Sesi Tersedia:</p>
                                                <div class="flex flex-wrap gap-1.5">
                                                    @foreach($openwaSessions as $sess)
                                                        <button
                                                            type="button"
                                                            wire:click="pilihSesiOpenWa('{{ $sess['id'] }}')"
                                                            class="px-2.5 py-1.5 rounded-lg text-[10px] font-mono border cursor-pointer transition {{ ($integrasiForm['wa_session'] ?? '') === ($sess['id'] ?? '') ? 'bg-up-primary/20 border-up-primary text-white' : 'bg-white/5 border-white/10 text-ink-300 hover:bg-white/10' }}"
                                                        >
                                                            {{ $sess['name'] }} ({{ $sess['status'] }})
                                                        </button>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif
                                    </div>

                                    <!-- QR Code & Pairing Code -->
                                    @if(filled($integrasiForm['wa_session'] ?? '') && ! $sessionIsReady)
                                        <div class="p-3.5 rounded-xl bg-black/25 border border-white/10 space-y-3">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <div>
                                                    <p class="text-[11px] font-bold text-white">Tautkan Nomor WhatsApp Khusus</p>
                                                    <p class="text-[10px] text-ink-400">Scan QR lewat WhatsApp HP → Perangkat Tertaut, atau gunakan Kode Pairing nomor HP.</p>
                                                </div>
                                                <button type="button" wire:click="getQrOpenWa" wire:loading.attr="disabled" class="px-3 py-1.5 rounded-xl bg-up-mint/15 hover:bg-up-mint/25 border border-up-mint/30 text-up-mint text-xs font-bold cursor-pointer disabled:opacity-50">
                                                    <span wire:loading.remove wire:target="getQrOpenWa">📷 Tampilkan / Muat QR</span>
                                                    <span wire:loading wire:target="getQrOpenWa">Memuat QR...</span>
                                                </button>
                                            </div>

                                            @if($openwaQrData !== '' && str_starts_with($openwaQrData, 'data:image/'))
                                                <div class="flex flex-col sm:flex-row items-center gap-4 p-3 rounded-xl bg-white/[0.03] border border-white/10">
                                                    <div class="p-2.5 rounded-xl bg-white shrink-0 shadow">
                                                        <img src="{{ $openwaQrData }}" alt="QR Code Tautkan WhatsApp OpenWA" class="w-44 h-44 object-contain" />
                                                    </div>
                                                    <div class="text-[11px] text-ink-300 space-y-1.5">
                                                        <p class="font-bold text-white">Cara Scan:</p>
                                                        <ol class="list-decimal list-inside space-y-1 text-ink-400">
                                                            <li>Buka WhatsApp pada nomor khusus toko/gateway.</li>
                                                            <li>Ketuk menu <span class="text-ink-200">Perangkat Tertaut → Tautkan Perangkat</span>.</li>
                                                            <li>Arahkan kamera ke QR ini; status akan otomatis berubah ke <span class="text-up-mint font-semibold">Terhubung &amp; Siap</span>.</li>
                                                        </ol>
                                                    </div>
                                                </div>
                                            @endif

                                            <div class="pt-2 border-t border-white/10 space-y-2">
                                                <p class="text-[10px] font-semibold text-ink-300">Alternatif Tanpa Kamera (Kode Pairing 8 Karakter):</p>
                                                <div class="flex flex-col sm:flex-row gap-2">
                                                    <input type="text" wire:model="openwaPairingPhone" class="flex-1 px-3 py-2 rounded-xl glass-input text-xs font-mono" placeholder="Nomor WA gateway, mis. 081234567890" />
                                                    <button type="button" wire:click="getPairingCodeOpenWa" wire:loading.attr="disabled" class="px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/15 border border-white/10 text-white text-xs font-bold cursor-pointer disabled:opacity-50 shrink-0">
                                                        🔑 Minta Kode Pairing
                                                    </button>
                                                </div>
                                                @if($openwaPairingCode !== '')
                                                    <div class="p-2.5 rounded-xl bg-up-mint/10 border border-up-mint/30 flex items-center justify-between gap-2">
                                                        <span class="text-[11px] text-ink-200">Masukkan kode ini di WhatsApp HP:</span>
                                                        <span class="px-3 py-1 rounded-lg bg-black/40 font-mono text-sm font-bold tracking-widest text-up-mint select-all">{{ $openwaPairingCode }}</span>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    @endif

                                    <p class="text-[10px] text-up-amber/90 leading-relaxed">
                                        ⚠️ OpenWA bukan API resmi Meta. Gunakan nomor WA khusus operasional toko (hangatkan bertahap), jangan logout sesi yang sudah berjalan lancar, dan pastikan kontainer <span class="font-mono">openwa-api</span> aktif di loopback VPS.
                                    </p>
                                </div>
                            @endif

                            <div class="p-3.5 rounded-xl bg-white/[0.02] border border-white/5 space-y-1.5">
                                <h4 class="text-xs font-bold text-white">Pemicu Otomatis (Automation Triggers)</h4>
                                <p class="text-[11px] text-ink-400 leading-relaxed">
                                    Atur pemicu per event, including transaksi & servis, lewat kartu <span class="text-up-primary font-semibold">Template WA</span> di bawah.
                                    Master, grup, dan event dapat di-on/off tanpa mengubah kredensial gateway.
                                </p>
                            </div>
                        </div>
                    </x-prism.glass-card>

                    <div class="p-3 sm:p-4 rounded-2xl bg-white/[0.02] border border-white/10 flex flex-col sm:flex-row sm:items-center gap-3 justify-between">
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-white">Uji gateway lama (bukan server OpenWA)</p>
                            <p class="text-[10px] text-ink-400 mt-0.5">Khusus provider Fonnte / Wablas / Custom. Memakai nomor uji di atas dan kredensial pada kartu Setup lanjutan.</p>
                        </div>
                        <button type="button" wire:click="testKirimWa" wire:loading.attr="disabled" class="shrink-0 px-4 py-2.5 rounded-xl bg-up-primary hover:opacity-95 text-white font-bold text-xs disabled:opacity-50 cursor-pointer">📲 Kirim Pesan Uji</button>
                    </div>
                    @endif
                    @endif

                    @if($waShowAll || $waTab === 'template')
                    <div class="p-3 sm:p-4 rounded-2xl bg-up-primary/[0.06] border border-up-primary/25">
                        <p class="text-xs font-bold text-white mb-1">✉️ Template Pesan</p>
                        <p class="text-[11px] text-ink-300 leading-relaxed">Di sini Anda menyalakan/mematikan notifikasi otomatis dan mengedit isi pesannya. Perubahan kredensial server <strong class="text-white">tidak</strong> ada di sini — ada di tab <strong class="text-white">1. Server &amp; Uji Kirim</strong>. Tombol <strong class="text-white">Kirim Uji Template Ini</strong> memakai nomor uji yang sama.</p>
                    </div>

                    @php
                        $waTpl = app(\App\Modules\Notifikasi\Services\WaTemplateService::class);
                        $waSummary = $waTpl->summary();
                        $waSelected = $waTemplatePreviewEvent ? $waTpl->event($waTemplatePreviewEvent) : null;
                    @endphp

                    <!-- Template WA Card -->
                    <x-prism.glass-card title="Template WA" subtitle="Template referensi dapat disesuaikan toko. Berlaku global untuk seluruh cabang.">
                        <div class="space-y-4">
                            <div class="rounded-xl border border-up-primary/20 bg-up-primary/5 p-3 text-[11px] text-ink-200 space-y-1.5">
                                <p class="font-bold text-white">Panduan cepat Template WA</p>
                                <ul class="list-disc pl-4 space-y-0.5">
                                    <li><b>Master switch</b>: menyalakan/mematikan semua notifikasi WA sekaligus.</li>
                                    <li><b>Grup</b>: menyalakan/mematikan kategori pesan (Transaksi, Servis, CRM, Member, dll).</li>
                                    <li><b>Event</b>: menyalakan/mematikan notifikasi spesifik (klik event untuk edit).</li>
                                    <li><b>On/Off</b>: centang = aktif, kosong = mati. Template tetap tersimpan.</li>
                                    <li><b>Simpan Template WA</b>: wajib diklik setelah edit pesan/On-Off agar perubahan tersimpan.</li>
                                    <li><b>Placeholder</b>: tulis seperti <span class="font-mono text-up-primary">{nama}</span>, <span class="font-mono text-up-primary">{no_tiket}</span>, <span class="font-mono text-up-primary">{nama_toko}</span>. Jangan ubah nama placeholder.</li>
                                    <li><b>Reset ke Referensi</b>: mengembalikan pesan default jika template kustom bermasalah.</li>
                                </ul>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2 py-1 rounded-lg text-[10px] font-bold bg-white/5 border border-white/10 text-ink-300">
                                    {{ $waSummary['total'] }} event
                                </span>
                                <span class="px-2 py-1 rounded-lg text-[10px] font-bold bg-up-mint/15 border border-up-mint/25 text-up-mint">
                                    {{ $waSummary['aktif'] }} aktif
                                </span>
                                <span class="px-2 py-1 rounded-lg text-[10px] font-bold bg-up-amber/15 border border-up-amber/25 text-up-amber">
                                    {{ $waSummary['nonaktif'] }} nonaktif
                                </span>
                                <span class="px-2 py-1 rounded-lg text-[10px] font-bold bg-up-primary/15 border border-up-primary/25 text-up-primary">
                                    {{ $waSummary['kustom'] }} disesuaikan
                                </span>
                            </div>

                            <label class="flex items-center justify-between gap-3 p-3 rounded-xl bg-white/[0.02] border border-white/5 cursor-pointer">
                                <span>
                                    <span class="block text-xs font-bold text-white">Aktifkan seluruh notifikasi WA</span>
                                    <span class="block text-[10px] text-ink-400 mt-0.5">Master switch. Mematikan ini menonaktifkan semua event tanpa menghapus template.</span>
                                </span>
                                <input type="checkbox" wire:model.live="waTemplateForm.master_enabled" class="accent-up-mint w-4 h-4 rounded shrink-0" />
                            </label>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                @foreach($waTpl->groups() as $groupKey => $group)
                                    <div class="p-3 rounded-xl bg-white/[0.02] border border-white/5 space-y-2">
                                        <label class="flex items-center justify-between gap-2 cursor-pointer">
                                            <span>
                                                <span class="block text-xs font-bold text-white">{{ $group['label'] }}</span>
                                                <span class="block text-[10px] text-ink-400 leading-snug">{{ $group['deskripsi'] }}</span>
                                            </span>
                                            <input type="checkbox" wire:model.live="waTemplateForm.groups.{{ $groupKey }}.enabled" class="accent-up-mint w-4 h-4 rounded shrink-0" />
                                        </label>
                                        <div class="space-y-1 pt-1 border-t border-white/5">
                                            @foreach($waTpl->events() as $eventKey => $event)
                                                @continue($event['group'] !== $groupKey)
                                                @php
                                                    $eventAktif = $waTpl->isEnabled($eventKey);
                                                    $eventKustom = $waTpl->isCustomized($eventKey);
                                                @endphp
                                                <div class="flex items-center gap-2">
                                                    <input type="checkbox" wire:model.live="waTemplateForm.events.{{ $eventKey }}.enabled" class="accent-up-mint w-4 h-4 rounded shrink-0" title="On/Off event ini" />
                                                    <button
                                                        type="button"
                                                        wire:click="previewWaTemplate('{{ $eventKey }}')"
                                                        class="flex-1 flex items-center justify-between gap-2 px-2 py-1.5 rounded-lg text-left transition-colors {{ $waTemplatePreviewEvent === $eventKey ? 'bg-up-primary/15 border border-up-primary/30' : 'hover:bg-white/5 border border-transparent' }}"
                                                    >
                                                    <span class="flex items-center gap-2 min-w-0">
                                                        <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $eventAktif ? 'bg-up-mint' : 'bg-up-red/70' }}"></span>
                                                        <span class="text-[11px] text-ink-200 truncate">{{ $event['label'] }}</span>
                                                    </span>
                                                    <span class="flex items-center gap-1 shrink-0">
                                                        @if($eventKustom)
                                                            <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-up-primary/15 text-up-primary">KUSTOM</span>
                                                        @endif
                                                        <span class="text-[9px] font-bold px-1.5 py-0.5 rounded {{ $eventAktif ? 'bg-up-mint/15 text-up-mint' : 'bg-up-red/15 text-up-red' }}">
                                                            {{ $eventAktif ? 'AKTIF' : 'MATI' }}
                                                        </span>
                                                    </span>
                                                </button>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            @if($waSelected)
                                @php $selectedKey = (string) $waTemplatePreviewEvent; @endphp
                                <div class="pt-4 border-t border-white/10 space-y-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div>
                                            <p class="text-xs font-bold text-white">{{ $waSelected['label'] }}</p>
                                            <p class="text-[10px] text-ink-400">Penerima: {{ $waSelected['audience'] }} · Grup: {{ $waTpl->groups()[$waSelected['group']]['label'] }}</p>
                                        </div>
                                        <label class="flex items-center gap-2 text-[11px] text-ink-300 cursor-pointer">
                                            <input type="checkbox" wire:model.live="waTemplateForm.events.{{ $selectedKey }}.enabled" class="accent-up-mint w-4 h-4 rounded" />
                                            Aktifkan event ini
                                        </label>
                                    </div>

                                    <div>
                                        <label class="block text-[11px] font-semibold text-ink-300 mb-1">Isi pesan</label>
                                        <textarea
                                            wire:model.defer="waTemplateForm.events.{{ $selectedKey }}.template"
                                            rows="7"
                                            class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-mono leading-relaxed"
                                            placeholder="Tulis template WhatsApp…"
                                        ></textarea>
                                        @error('waTemplateForm.events.'.$selectedKey.'.template') <p class="text-up-red text-[10px] mt-1">{{ $message }}</p> @enderror
                                        @if(! empty($waTemplateErrors[$selectedKey]))
                                            <p class="text-up-red text-[10px] mt-1">⚠ {{ $waTemplateErrors[$selectedKey] }}</p>
                                        @endif
                                        <p class="text-[10px] text-ink-400 mt-1">Maks. 2000 karakter. Placeholder ditulis seperti <span class="font-mono text-up-primary">&#123;nama&#125;</span>.</p>
                                    </div>

                                    <div>
                                        <p class="text-[10px] font-semibold text-ink-300 mb-1.5">Placeholder tersedia (klik untuk menyalin manual):</p>
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach($waTpl->placeholderTokens($selectedKey) as $token)
                                                <span class="px-2 py-1 rounded-lg bg-white/5 border border-white/10 font-mono text-[10px] text-ink-300">&#123;{{ $token }}&#125;</span>
                                            @endforeach
                                        </div>
                                    </div>

                                    @if($selectedKey === 'servis_status')
                                        <div class="p-3 rounded-xl bg-white/[0.02] border border-white/5 space-y-2">
                                            <div class="flex items-center justify-between gap-2">
                                                <p class="text-[11px] font-bold text-white">Override per status servis</p>
                                                <p class="text-[10px] text-ink-400">Kosongkan = pakai template umum di atas.</p>
                                            </div>
                                            @foreach($waTemplateErrors as $errKey => $errMessage)
                                                @if(str_starts_with((string) $errKey, 'servis_status.'))
                                                    <p class="text-[10px] text-up-red">⚠ {{ $errMessage }}</p>
                                                @endif
                                            @endforeach
                                            <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                                                @foreach($waTpl->statusServis() as $statusKey => $statusLabel)
                                                    <div class="p-2 rounded-lg bg-ink-950/30 border border-white/5 space-y-1.5">
                                                        <div class="flex items-center justify-between gap-2">
                                                            <span class="text-[10px] font-bold text-ink-200">{{ $statusLabel }}</span>
                                                            <button
                                                                type="button"
                                                                wire:click="resetWaStatusOverride('{{ $statusKey }}')"
                                                                class="text-[9px] font-bold text-up-primary hover:underline cursor-pointer"
                                                            >
                                                                Reset
                                                            </button>
                                                        </div>
                                                        <textarea
                                                            wire:model.defer="waTemplateForm.events.servis_status.overrides.{{ $statusKey }}"
                                                            rows="2"
                                                            class="w-full px-2 py-1.5 rounded-lg glass-input text-[10px] font-mono leading-snug"
                                                            placeholder="Pakai template umum…"
                                                        ></textarea>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif

                                    <div class="p-3 rounded-xl bg-ink-950/40 border border-white/5">
                                        <p class="text-[10px] font-bold text-ink-300 mb-2">PRATINJAU DENGAN DATA CONTOH</p>
                                        <pre class="whitespace-pre-wrap font-sans text-[11px] text-ink-200 leading-relaxed">{{ $waTemplatePreview }}</pre>
                                    </div>

                                    <div class="flex flex-wrap gap-2">
                                        <button
                                            type="button"
                                            wire:click="simpanWaTemplate"
                                            wire:loading.attr="disabled"
                                            class="px-4 py-2 rounded-xl bg-up-primary hover:opacity-95 text-white font-bold text-xs transition-opacity disabled:opacity-50 cursor-pointer"
                                        >
                                            Simpan Template WA
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="resetWaTemplate('{{ $selectedKey }}')"
                                            wire:loading.attr="disabled"
                                            class="px-4 py-2 rounded-xl bg-white/5 hover:bg-white/10 text-ink-200 font-bold text-xs border border-white/10 transition-colors disabled:opacity-50 cursor-pointer"
                                        >
                                            Reset ke Referensi
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="testKirimWaTemplate('{{ $selectedKey }}')"
                                            wire:loading.attr="disabled"
                                            class="px-4 py-2 rounded-xl bg-up-mint/15 hover:bg-up-mint/25 text-up-mint font-bold text-xs border border-up-mint/25 transition-colors disabled:opacity-50 cursor-pointer"
                                        >
                                            Kirim Uji Template Ini
                                        </button>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </x-prism.glass-card>
                    @endif

                    @if($waShowAll || $waTab === 'template')
                    <x-prism.glass-card title="Penerima Broadcast Masuk Barang" subtitle="Centang user dan/atau role yang akan menerima notifikasi. Kirim tetap lewat antrean WA + in-app.">
                        <div class="space-y-4">
                            @foreach([
                                'barang_baru' => 'Barang Baru',
                                'stok_masuk' => 'Penambahan Stok',
                            ] as $eventKey => $eventLabel)
                                <div class="p-3 rounded-xl bg-white/[0.02] border border-white/10 space-y-3">
                                    <div class="text-xs font-bold text-white">{{ $eventLabel }}</div>
                                    <div>
                                        <p class="text-[10px] font-bold uppercase tracking-wider text-ink-400 mb-1.5">Role</p>
                                        <div class="flex flex-wrap gap-x-4 gap-y-1.5">
                                            @foreach($broadcastRoleOptions as $roleOpt)
                                                <label class="flex items-center gap-1.5 text-[11px] text-ink-300 cursor-pointer">
                                                    <input type="checkbox" value="{{ $roleOpt['value'] }}" wire:model.live="broadcastPenerimaForm.{{ $eventKey }}.roles" class="rounded border-white/20 text-up-primary focus:ring-0">
                                                    <span>{{ $roleOpt['label'] }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                    <div>
                                        <p class="text-[10px] font-bold uppercase tracking-wider text-ink-400 mb-1.5">User</p>
                                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-x-4 gap-y-1.5 max-h-40 overflow-y-auto pr-1">
                                            @foreach($broadcastUserOptions as $userOpt)
                                                <label class="flex items-center gap-1.5 text-[11px] text-ink-300 cursor-pointer">
                                                    <input type="checkbox" value="{{ $userOpt['value'] }}" wire:model.live="broadcastPenerimaForm.{{ $eventKey }}.user_ids" class="rounded border-white/20 text-up-primary focus:ring-0">
                                                    <span class="truncate">{{ $userOpt['label'] }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                            <button
                                type="button"
                                wire:click="simpanBroadcastMasukBarang"
                                wire:loading.attr="disabled"
                                class="px-4 py-2 rounded-xl bg-up-primary hover:opacity-95 text-white font-bold text-xs cursor-pointer disabled:opacity-50"
                            >
                                Simpan Penerima
                            </button>
                        </div>
                    </x-prism.glass-card>
                    @endif

                    @if($waShowAll || $waTab === 'log')
                    <x-prism.glass-card title="Log Pengiriman WA" subtitle="40 pesan terakhir. Nama & nomor penerima ditampilkan lengkap. Yang gagal / tertahan bisa dikirim ulang.">
                        <div class="space-y-3">
                            <div class="flex flex-wrap items-center gap-1.5">
                                @foreach([
                                    'semua' => 'Semua',
                                    'gagal' => '❌ Gagal'.($waRingkasan['gagal'] > 0 ? ' ('.$waRingkasan['gagal'].')' : ''),
                                    'antrean' => '⏳ Antrean'.($waRingkasan['antrean'] > 0 ? ' ('.$waRingkasan['antrean'].')' : ''),
                                    'terkirim' => '✅ Terkirim',
                                    'dimatikan' => '⏭ Dimatikan',
                                ] as $filterKey => $filterLabel)
                                    <button type="button" wire:click="setWaLogFilter('{{ $filterKey }}')" class="px-3 py-1.5 rounded-xl border text-[10px] font-bold cursor-pointer transition {{ $waLogFilter === $filterKey ? 'bg-up-primary/15 border-up-primary/40 text-up-primary' : 'bg-white/5 border-white/10 text-ink-300 hover:bg-white/10' }}">{{ $filterLabel }}</button>
                                @endforeach
                                <button type="button" wire:click="refreshWaRecentLogs" class="ml-auto px-3 py-1.5 rounded-xl bg-white/5 hover:bg-white/10 border border-white/10 text-[10px] font-bold text-ink-200 cursor-pointer">🔄 Refresh</button>
                            </div>

                            @if($waResendMessage !== '')
                                <div class="p-2.5 rounded-xl bg-up-mint/10 border border-up-mint/25 text-[11px] text-up-mint">{{ $waResendMessage }}</div>
                            @endif

                            @forelse($waRecentLogs as $log)
                                @php
                                    $statusInfo = match($log['status']) {
                                        'terkirim' => ['Terkirim', 'bg-up-mint/15 text-up-mint border-up-mint/25'],
                                        'gagal' => ['Gagal', 'bg-up-red/15 text-up-red border-up-red/25'],
                                        'pending' => ['Antrean', 'bg-up-amber/15 text-up-amber border-up-amber/25'],
                                        'terlewat' => ['Dimatikan', 'bg-white/5 text-ink-400 border-white/10'],
                                        default => [$log['status'], 'bg-white/5 text-ink-400 border-white/10'],
                                    };
                                    $nomorWa = preg_replace('/\D/', '', (string) $log['tujuan']) ?: '';
                                @endphp
                                <div class="p-3 rounded-xl border space-y-2 {{ $log['status'] === 'gagal' ? 'bg-up-red/[0.04] border-up-red/25' : 'bg-white/[0.02] border-white/10' }}">
                                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="text-[11px] font-bold text-white">{{ $log['label'] }}</span>
                                                <span class="shrink-0 px-2 py-0.5 rounded-full text-[9px] font-bold border {{ $statusInfo[1] }}">{{ $statusInfo[0] }}</span>
                                                <span class="text-[10px] text-ink-400">#{{ $log['id'] }} · {{ $log['waktu'] }}</span>
                                            </div>
                                            <div class="mt-1.5 flex flex-wrap items-baseline gap-x-3 gap-y-0.5">
                                                <span class="text-[10px] text-ink-400">Penerima</span>
                                                <span class="text-xs font-bold text-white">{{ $log['nama'] }}</span>
                                                @if($nomorWa !== '')
                                                    <a href="https://wa.me/{{ $nomorWa }}" target="_blank" rel="noopener" class="text-xs font-mono text-up-primary hover:underline select-all">+{{ $nomorWa }}</a>
                                                @else
                                                    <span class="text-xs font-mono text-ink-400">-</span>
                                                @endif
                                            </div>
                                        </div>
                                        @if($log['bisa_resend'])
                                            <button type="button" wire:click="resendWaLog({{ $log['id'] }})" wire:loading.attr="disabled" class="shrink-0 px-3 py-2 rounded-xl bg-up-amber/15 hover:bg-up-amber/25 border border-up-amber/30 text-[10px] font-bold text-up-amber cursor-pointer disabled:opacity-50">↻ Kirim Ulang</button>
                                        @endif
                                    </div>
                                    @if($log['error'] !== '')
                                        <p class="text-[10px] text-up-red leading-snug break-words">⚠ {{ $log['error'] }}</p>
                                    @endif
                                    @if($log['status'] === 'terlewat')
                                        <p class="text-[10px] text-ink-400">Sengaja tidak dikirim karena template dimatikan. Aktifkan event-nya di tab <strong class="text-white">2. Template Pesan</strong> agar pesan baru tidak tertahan lagi.</p>
                                    @endif
                                    @if($log['konten'] !== '')
                                        <details>
                                            <summary class="text-[10px] text-ink-400 cursor-pointer hover:text-white select-none">Lihat isi pesan</summary>
                                            <pre class="mt-2 whitespace-pre-wrap font-sans text-[11px] text-ink-200 leading-relaxed bg-black/20 border border-white/5 rounded-lg p-2.5">{{ $log['konten'] }}</pre>
                                        </details>
                                    @endif
                                </div>
                            @empty
                                <div class="p-6 rounded-xl border border-white/10 bg-white/[0.02] text-center">
                                    <p class="text-xs font-bold text-white">Tidak ada log untuk filter ini</p>
                                    <p class="text-[10px] text-ink-400 mt-1">Coba filter lain atau klik Refresh.</p>
                                </div>
                            @endforelse
                        </div>
                    </x-prism.glass-card>
                    @endif
                    @endif

                    @if($isub === '' || $isub === 'duitku')
                    <!-- Duitku Payment Gateway Card -->
                    <x-prism.glass-card title="Payment Gateway Duitku" subtitle="Integrasi pembayaran online (QRIS, VA Bank, E-Wallet, Kartu Kredit)">
                        <div class="space-y-4">
                            @php
                                $duitkuAktif = (bool) ($integrasiForm['payment_mp_duitku_enabled'] ?? false);
                            @endphp
                            <!-- Toggle Aktivasi Langsung + Status Lingkungan -->
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 rounded-xl border transition-colors {{ $duitkuAktif ? 'bg-up-primary/10 border-up-primary/30' : 'bg-white/[0.02] border-white/10' }}">
                                <div class="space-y-0.5">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="text-xs font-bold text-white">Aktifkan Pembayaran Online Duitku</span>
                                        <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded-full {{ $duitkuAktif ? 'bg-up-mint/20 text-up-mint border border-up-mint/30' : 'bg-white/10 text-ink-400 border border-white/10' }}">
                                            {{ $duitkuAktif ? '● Aktif' : '○ Nonaktif' }}
                                        </span>
                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ ($integrasiForm['duitku_mode'] ?? 'sandbox') === 'production' ? 'bg-up-accent/20 text-up-accent' : 'bg-up-amber/20 text-up-amber' }}">
                                            {{ ($integrasiForm['duitku_mode'] ?? 'sandbox') === 'production' ? 'Production' : 'Sandbox' }}
                                        </span>
                                    </div>
                                    <p class="text-[11px] text-ink-400">Menentukan apakah metode pembayaran Duitku tampil di laman bayar konsumen.</p>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                    <input type="checkbox" wire:model.live="integrasiForm.payment_mp_duitku_enabled" class="sr-only peer" aria-label="Aktifkan Gateway Duitku">
                                    <div class="w-11 h-6 bg-white/15 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-up-primary"></div>
                                </label>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-ink-300 mb-1.5">Mode Lingkungan (Environment) *</label>
                                    <select wire:model="integrasiForm.duitku_mode" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium">
                                        <option value="sandbox" class="bg-ink-900">🧪 Sandbox (Mode Percobaan)</option>
                                        <option value="production" class="bg-ink-900">🚀 Production (Transaksi Nyata)</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-ink-300 mb-1.5">Masa Berlaku Invoice (Menit) *</label>
                                    <input type="number" min="15" max="10080" wire:model="integrasiForm.duitku_expiry_period" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium tabular-nums" />
                                    <p class="text-[10px] text-ink-400 mt-1">Default 1440 menit (24 jam).</p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-ink-300 mb-1.5">Merchant Code</label>
                                    <input type="text" wire:model="integrasiForm.duitku_merchant_code" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium font-mono" placeholder="DXXXX" />
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-ink-300 mb-1.5">API Key</label>
                                    <input type="password" wire:model="integrasiForm.duitku_api_key" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium font-mono" placeholder="API Key Duitku" />
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-ink-300 mb-1.5">Merchant Key (Passport)</label>
                                    <input type="password" wire:model="integrasiForm.duitku_merchant_key" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium font-mono" placeholder="Samakan dengan API Key" />
                                </div>
                            </div>

                            {{-- Logo custom yang tampil di halaman pembayaran konsumen --}}
                            <div class="p-3.5 rounded-xl bg-white/[0.02] border border-white/5 space-y-3">
                                <div class="flex items-center justify-between gap-3">
                                    <div>
                                        <span class="text-xs font-semibold text-white">Logo di Halaman Pembayaran</span>
                                        <p class="text-[10px] text-ink-400 mt-0.5">Opsional. Tampil di panel bayar konsumen agar sesuai identitas toko Anda.</p>
                                    </div>
                                    <div class="w-12 h-12 flex-shrink-0 rounded-xl bg-ink-950/70 border border-white/10 flex items-center justify-center overflow-hidden">
                                        @if(!empty($integrasiForm['duitku_logo']))
                                            <img src="{{ asset('storage/'.$integrasiForm['duitku_logo']) }}" alt="Logo pembayaran" class="w-full h-full object-contain" />
                                        @else
                                            <span class="text-lg">🏬</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <label class="inline-flex items-center gap-2 px-3 py-2 rounded-xl border border-white/10 bg-white/5 text-[11px] text-ink-200 font-bold cursor-pointer hover:bg-white/10 transition">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                                        Pilih Logo
                                        <input type="file" wire:model="duitkuLogoFile" accept=".jpg,.jpeg,.png,.svg,.webp" class="hidden" />
                                    </label>
                                    <label class="inline-flex items-center gap-1.5 text-[11px] text-ink-300 cursor-pointer">
                                        <input type="checkbox" wire:model="hapusDuitkuLogo" class="accent-up-red w-3.5 h-3.5 rounded" />
                                        Hapus logo
                                    </label>
                                    @if($duitkuLogoFile)
                                        <span class="text-[10px] text-up-mint font-semibold">{{ $duitkuLogoFile->getClientOriginalName() }}</span>
                                    @endif
                                </div>
                                @error('duitkuLogoFile') <p class="text-[10px] text-up-red">{{ $message }}</p> @enderror
                                <p class="text-[10px] text-ink-400">Format JPG, PNG, SVG, atau WebP. Maksimal 2 MB. Kosongkan untuk memakai logo toko bawaan.</p>
                            </div>

                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 rounded-xl bg-white/[0.02] border border-white/5">
                                <div class="min-w-0">
                                    <span class="text-xs font-semibold text-white">Callback URL Webhook Duitku</span>
                                    <p class="text-[11px] text-ink-400 mt-0.5">Pasang URL ini di dashboard Merchant Duitku → Proyek → Callback URL:</p>
                                </div>
                                <code class="px-3 py-1.5 rounded-lg bg-black/40 border border-white/10 text-up-mint font-mono text-[11px] select-all truncate">
                                    {{ url('/webhook/duitku') }}
                                </code>
                            </div>

                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
                                <div class="min-w-0 flex-1">
                                    @if($duitkuTestMessage !== '')
                                        <p class="text-xs font-semibold {{ $duitkuTestStatus === 'success' ? 'text-up-mint' : 'text-up-red' }}">
                                            {{ $duitkuTestMessage }}
                                        </p>
                                    @else
                                        <p class="text-[11px] text-ink-400">Uji kredensial &amp; signature langsung ke server Duitku ({{ ($integrasiForm['duitku_mode'] ?? 'sandbox') === 'production' ? 'Production' : 'Sandbox' }}).</p>
                                    @endif
                                </div>
                                <button
                                    type="button"
                                    wire:click="testKoneksiDuitku"
                                    wire:loading.attr="disabled"
                                    class="px-4 py-2 rounded-xl bg-up-primary/20 hover:bg-up-primary/30 text-up-primary border border-up-primary/30 font-bold text-xs transition disabled:opacity-50 cursor-pointer shrink-0"
                                >
                                    <span wire:loading.remove wire:target="testKoneksiDuitku">🔌 Uji Koneksi Duitku</span>
                                    <span wire:loading wire:target="testKoneksiDuitku">Menguji koneksi...</span>
                                </button>
                            </div>
                        </div>
                    </x-prism.glass-card>

                    <!-- Saluran Pembayaran Marketplace (MP Toko) -->
                    <x-prism.glass-card title="Saluran Pembayaran Marketplace (Web Konsumen)" subtitle="Aktivasi gateway Duitku dan QRIS Dinamis Toko untuk pesanan storefront">
                        <div class="space-y-4">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="p-4 rounded-xl bg-white/[0.02] border border-white/10 flex items-start justify-between gap-3">
                                    <div class="space-y-0.5 min-w-0">
                                        <div class="text-xs font-bold text-white flex items-center gap-1.5 flex-wrap">
                                            <span>💳 Gateway Duitku</span>
                                            @if($integrasiForm['payment_mp_duitku_enabled'] ?? false)
                                                <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-up-primary/20 text-up-primary">AKTIF</span>
                                            @else
                                                <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-white/10 text-ink-400">NONAKTIF</span>
                                            @endif
                                        </div>
                                        <p class="text-[11px] text-ink-400 leading-relaxed">Aktifkan channel VA Bank, E-Wallet, dan Retail di checkout konsumen.</p>
                                    </div>
                                    <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                        <input type="checkbox" wire:model.live="integrasiForm.payment_mp_duitku_enabled" class="sr-only peer">
                                        <div class="w-11 h-6 bg-white/10 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-up-primary"></div>
                                    </label>
                                </div>

                                <div class="p-4 rounded-xl bg-white/[0.02] border border-white/10 flex items-start justify-between gap-3">
                                    <div class="space-y-0.5 min-w-0">
                                        <div class="text-xs font-bold text-white flex items-center gap-1.5 flex-wrap">
                                            <span>⚡ QRIS Dinamis Toko</span>
                                            @if($integrasiForm['payment_mp_qris_toko_enabled'] ?? false)
                                                <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-up-mint/20 text-up-mint">AKTIF</span>
                                            @else
                                                <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-white/10 text-ink-400">NONAKTIF</span>
                                            @endif
                                        </div>
                                        <p class="text-[11px] text-ink-400 leading-relaxed">Bebas fee gateway (0%). Gantikan QRIS Duitku otomatis jika keduanya aktif.</p>
                                    </div>
                                    <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                        <input type="checkbox" wire:model.live="integrasiForm.payment_mp_qris_toko_enabled" class="sr-only peer">
                                        <div class="w-11 h-6 bg-white/10 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-up-mint"></div>
                                    </label>
                                </div>
                            </div>

                            <div class="p-3 rounded-xl bg-white/[0.02] border border-white/5 text-[11px] text-ink-400 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <span>💡 Aturan Hibrida: Jika Duitku dan QRIS Toko sama-sama aktif, opsi QRIS dari Duitku digantikan QRIS Toko.</span>
                                <a href="/app/pengaturan/web-konsumen/pembayaran" class="text-up-primary hover:underline font-semibold shrink-0">Kelola di CMS Pembayaran ↗</a>
                            </div>
                        </div>
                    </x-prism.glass-card>
                    @endif

                    @if($isub === '' || $isub === 'biteship')
                    <!-- Biteship Logistics Card -->
                    <x-prism.glass-card title="Logistik & Ekspedisi Biteship" subtitle="Perhitungan ongkos kirim real-time dan booking kurir multi-ekspedisi">
                        <div class="space-y-4">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-ink-300 mb-1.5">Biteship API Key</label>
                                    <input type="password" wire:model="integrasiForm.biteship_api_key" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium font-mono" placeholder="biteship_test.xxx..." />
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-ink-300 mb-1.5">Kebijakan Titik Asal Pengiriman (Origin)</label>
                                    <select wire:model="integrasiForm.biteship_origin_type" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium">
                                        <option value="closest_branch" class="bg-ink-900">🏬 Cabang Terdekat dengan Stok Lengkap</option>
                                        <option value="head_office" class="bg-ink-900">🏢 Kantor Pusat / Gudang Utama Saja</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </x-prism.glass-card>
                    @endif

                    @if($isub === '' || $isub === 'hybrid')
                    <!-- Asymmetric Hybrid Sync Card -->
                    <x-prism.glass-card title="Asymmetric Hybrid Sync (Lokal <-> Cloud VPS)" subtitle="Sinkronisasi offline-first otomatis antara Server Toko Fisik dan Toko Online VPS">
                        <div class="mb-3 p-3 rounded-xl bg-white/[0.03] border border-white/5 space-y-2 text-[11px]">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2 py-0.5 rounded-full font-bold {{ config('sync.enabled') ? 'bg-up-mint/15 text-up-mint border border-up-mint/30' : 'bg-white/5 text-ink-400 border border-white/10' }}">
                                    {{ config('sync.enabled') ? 'Sync AKTIF' : 'Sync NONAKTIF' }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full font-bold {{ ($syncStatus['connected'] ?? false) ? 'bg-up-mint/15 text-up-mint border border-up-mint/30' : 'bg-up-red/10 text-up-red border border-up-red/30' }}">
                                    {{ ($syncStatus['connected'] ?? false) ? '● TERSAMBUNG' : '○ TERPUTUS' }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full bg-up-primary/10 text-up-primary border border-up-primary/30 font-mono font-bold">
                                    {{ config('sync.node_role') }}
                                </span>
                                <span class="text-ink-400 font-mono">NODE: {{ config('sync.node_id') }}</span>
                                <span class="text-ink-400">Remote: {{ config('sync.remote_url') ?: '-' }}</span>
                                <button
                                    type="button"
                                    wire:click="refreshSyncStatus"
                                    wire:loading.attr="disabled"
                                    class="ml-auto px-2 py-0.5 rounded-lg bg-white/5 hover:bg-white/10 border border-white/10 text-ink-300 font-semibold cursor-pointer disabled:opacity-50"
                                >
                                    <span wire:loading.remove wire:target="refreshSyncStatus">⟳ Cek Ulang</span>
                                    <span wire:loading wire:target="refreshSyncStatus">Mengecek...</span>
                                </button>
                            </div>

                            <div class="text-ink-300">
                                Status: <span class="font-semibold text-white">{{ $syncStatus['message'] ?? '-' }}</span>
                                <span class="text-ink-500">· dicek {{ $syncStatus['checked_at'] ?? '-' }}</span>
                            </div>

                            <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
                                <div class="px-2 py-1.5 rounded-lg bg-white/[0.03] border border-white/5">
                                    <div class="text-[10px] text-ink-500">Outbox pending</div>
                                    <div class="font-mono font-bold text-white">{{ $syncStatus['local_pending'] ?? 0 }}</div>
                                </div>
                                <div class="px-2 py-1.5 rounded-lg bg-white/[0.03] border border-white/5">
                                    <div class="text-[10px] text-ink-500">Outbox gagal</div>
                                    <div class="font-mono font-bold {{ ($syncStatus['local_failed'] ?? 0) > 0 ? 'text-up-red' : 'text-white' }}">{{ $syncStatus['local_failed'] ?? 0 }}</div>
                                </div>
                                <div class="px-2 py-1.5 rounded-lg bg-white/[0.03] border border-white/5">
                                    <div class="text-[10px] text-ink-500">Event tersinkron</div>
                                    <div class="font-mono font-bold text-up-mint">{{ $syncStatus['local_synced'] ?? 0 }}</div>
                                </div>
                                <div class="px-2 py-1.5 rounded-lg bg-white/[0.03] border border-white/5">
                                    <div class="text-[10px] text-ink-500">Sinkron terakhir</div>
                                    <div class="font-mono font-bold text-white">{{ $syncStatus['last_synced_at'] ?? '-' }}</div>
                                </div>
                            </div>

                            @if(!empty($syncStatus['remote']))
                                <div class="pt-2 border-t border-white/5 text-ink-400">
                                    Remote: role <span class="font-mono text-white">{{ $syncStatus['remote']['node_role'] ?? '-' }}</span>,
                                    pending <span class="font-mono text-white">{{ $syncStatus['remote']['pending_count'] ?? 0 }}</span>,
                                    server time <span class="font-mono text-white">{{ $syncStatus['remote']['server_time'] ?? '-' }}</span>
                                </div>
                            @endif
                        </div>

                        <div class="mb-3 p-3 rounded-xl bg-white/[0.03] border border-white/5 space-y-2">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <p class="text-xs font-bold text-white">Tabel Master Dua Arah</p>
                                    <p class="text-[11px] text-ink-400 mt-0.5">Daftar mencakup tabel master cloud dan backoffice lokal. Arah <span class="text-up-mint">Cloud → Lokal</span> selalu aktif. Centang untuk mengaktifkan <span class="text-up-accent">Lokal → Cloud</span>; tidak dicentang = hanya cloud yang mengubah.</p>
                                </div>
                                <div class="flex gap-2 shrink-0">
                                    <button type="button" wire:click="pilihSemuaTabelSinkron" class="px-2.5 py-1.5 rounded-lg bg-up-primary/15 border border-up-primary/30 text-up-primary text-[10px] font-bold cursor-pointer">Pilih Semua</button>
                                    <button type="button" wire:click="kosongkanTabelSinkron" class="px-2.5 py-1.5 rounded-lg bg-white/5 border border-white/10 text-ink-300 text-[10px] cursor-pointer">Tidak Pilih Semua</button>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 md:grid-cols-3 gap-x-4 gap-y-1.5 max-h-52 overflow-y-auto pr-1">
                                @foreach($syncMasterTables as $table => $label)
                                    <label class="flex items-center gap-2 min-h-[32px] text-[11px] text-ink-300 cursor-pointer">
                                        <input type="checkbox" value="{{ $table }}" wire:model.live="integrasiForm.sync_bidirectional_tables" class="rounded border-white/20 text-up-primary focus:ring-0">
                                        <span class="truncate font-mono">{{ $label }}</span>
                                        <span class="text-[10px] text-ink-500 truncate">/ {{ $table }}</span>
                                        <span class="ml-auto text-[9px] px-1.5 py-0.5 rounded bg-white/5 text-ink-400 shrink-0">{{ $syncTableOrigins[$table] ?? '-' }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <p class="text-[10px] text-ink-500">Konflik dijaga oleh timestamp LWW ketat dan antrean keluar yang masih tertunda. Simpan pengaturan setelah mengubah centangan.</p>
                        </div>

                        <div class="space-y-4">
                            <div class="flex items-center justify-between p-3 rounded-xl bg-white/[0.02] border border-white/5">
                                <div>
                                    <p class="text-xs font-bold text-white">Status Sinkronisasi Hibrida</p>
                                    <p class="text-[11px] text-ink-400">Aktifkan background sync via queue dan event observer</p>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" wire:model="integrasiForm.sync_enabled" class="sr-only peer">
                                    <div class="w-11 h-6 bg-white/10 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-up-mint"></div>
                                </label>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-ink-300 mb-1.5">Peran Node Mesin Ini (Node Role) *</label>
                                    <select wire:model="integrasiForm.sync_node_role" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium">
                                        <option value="primary_store" class="bg-ink-900">🏪 Toko Lokal (Primary Store - POS, Servis, WMS)</option>
                                        <option value="cloud_storefront" class="bg-ink-900">☁️ VPS Publik (Cloud Storefront - Marketplace &amp; PG)</option>
                                    </select>
                                    <p class="text-[10px] text-ink-400 mt-1">Gunakan 'primary_store' untuk komputer kasir toko, 'cloud_storefront' untuk server web publik.</p>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-ink-300 mb-1.5">Node ID Identifier *</label>
                                    <input type="text" wire:model="integrasiForm.sync_node_id" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium font-mono" placeholder="STORE-01" />
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-ink-300 mb-1.5">Remote Node Base URL</label>
                                    <input type="url" wire:model="integrasiForm.sync_remote_url" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium font-mono" placeholder="https://uteparts.id" />
                                    <p class="text-[10px] text-ink-400 mt-1">Alamat server cloud VPS tujuan pengiriman outbox.</p>
                                </div>
                                <div>
                                    <div class="flex items-center justify-between gap-2 mb-1.5">
                                        <label class="block text-xs font-semibold text-ink-300">Shared Secret Key (HMAC-SHA256) *</label>
                                        @if($syncSecretConfigured)
                                            <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-up-mint/15 text-up-mint border border-up-mint/25">
                                                ● Tersimpan Terenkripsi
                                            </span>
                                        @endif
                                    </div>
                                    <div
                                        class="relative"
                                        x-data
                                        @sync-secret-generated.window="
                                            if (navigator.clipboard && window.isSecureContext && $event.detail && $event.detail.secret) {
                                                navigator.clipboard.writeText($event.detail.secret).catch(() => {});
                                            }
                                        "
                                    >
                                        <input
                                            @if($syncSecretRevealed) type="text" @else type="password" @endif
                                            wire:model="integrasiForm.sync_api_secret"
                                            autocomplete="new-password"
                                            autocapitalize="off"
                                            autocorrect="off"
                                            spellcheck="false"
                                            class="w-full px-3 py-2.5 pr-24 rounded-xl glass-input text-xs font-medium font-mono"
                                            placeholder="{{ $syncSecretConfigured ? 'Kosongkan jika tidak ingin mengganti secret tersimpan' : 'Masukkan atau klik Generate kunci rahasia' }}"
                                        />
                                        <button
                                            type="button"
                                            wire:click="generateSyncSecret"
                                            wire:loading.attr="disabled"
                                            class="absolute right-1.5 top-1/2 -translate-y-1/2 px-2.5 py-1.5 rounded-lg bg-up-primary/20 text-up-primary text-[10px] font-bold hover:bg-up-primary/30 transition cursor-pointer disabled:opacity-50"
                                        >
                                            <span wire:loading.remove wire:target="generateSyncSecret">Generate</span>
                                            <span wire:loading wire:target="generateSyncSecret">...</span>
                                        </button>
                                    </div>

                                    @if($syncSecretConfigured && ! $syncSecretRevealed)
                                        <div class="mt-2 flex flex-col sm:flex-row gap-2">
                                            <input
                                                type="password"
                                                wire:model="syncRevealPassword"
                                                autocomplete="current-password"
                                                placeholder="Password akun untuk melihat secret"
                                                class="flex-1 px-3 py-2 rounded-lg glass-input text-xs"
                                            />
                                            <button
                                                type="button"
                                                wire:click="revealSyncSecret"
                                                wire:loading.attr="disabled"
                                                class="px-3 py-2 rounded-lg bg-white/10 hover:bg-white/15 text-[11px] font-bold text-white transition cursor-pointer disabled:opacity-50"
                                            >
                                                <span wire:loading.remove wire:target="revealSyncSecret">Lihat Secret</span>
                                                <span wire:loading wire:target="revealSyncSecret">...</span>
                                            </button>
                                        </div>
                                        @error('syncRevealPassword')
                                            <p class="mt-1 text-[10px] text-up-red">{{ $message }}</p>
                                        @enderror
                                    @elseif($syncSecretRevealed)
                                        <button
                                            type="button"
                                            wire:click="hideSyncSecret"
                                            class="mt-2 px-3 py-1.5 rounded-lg bg-up-amber/15 text-up-amber text-[10px] font-bold hover:bg-up-amber/25 transition cursor-pointer"
                                        >
                                            Sembunyikan Secret
                                        </button>
                                    @endif

                                    <p class="text-[10px] text-ink-400 mt-1">Wajib sama persis antara server lokal dan cloud VPS. Disimpan terenkripsi di database.</p>
                                </div>
                            </div>

                            <div class="p-3 rounded-xl bg-white/[0.02] border border-white/5 space-y-2">
                                <div class="flex items-center justify-between">
                                    <p class="text-xs font-bold text-white">Status Sinkronisasi</p>
                                    <button type="button" wire:click="testSyncConnection" wire:loading.attr="disabled" class="px-3 py-1.5 rounded-lg bg-up-primary/20 text-up-primary text-[11px] font-bold hover:bg-up-primary/30 transition disabled:opacity-50">
                                        <span wire:loading.remove wire:target="testSyncConnection">Cek Status Sync</span>
                                        <span wire:loading wire:target="testSyncConnection">Mengecek...</span>
                                    </button>
                                </div>
                                @if($syncStatusMessage)
                                    <p class="text-[11px] {{ $syncTestStatus === 'success' ? 'text-up-mint' : 'text-red-400' }}">{{ $syncStatusMessage }}</p>
                                @endif
                                @if(!empty($syncStatusData))
                                    <div class="grid grid-cols-2 gap-2 text-[10px] text-ink-400">
                                        <div>Lokal: {{ $syncStatusData['local_enabled'] ? 'AKTIF' : 'NONAKTIF' }} ({{ $syncStatusData['local_role'] }})</div>
                                        <div>Node: {{ $syncStatusData['local_node'] }}</div>
                                        <div>Outbox pending: {{ $syncStatusData['outbox_pending'] }}</div>
                                        <div>Outbox failed: {{ $syncStatusData['outbox_failed'] }}</div>
                                        <div>Outbox synced: {{ $syncStatusData['outbox_synced'] }}</div>
                                        <div>Cloud: {{ $syncStatusData['cloud_connected'] ? 'TERHUBUNG' : 'TIDAK TERHUBUNG' }}</div>
                                        <div>Cloud node: {{ $syncStatusData['cloud_node'] }} ({{ $syncStatusData['cloud_role'] }})</div>
                                        <div>Cloud pending: {{ $syncStatusData['cloud_pending'] ?? '-' }}</div>
                                    </div>
                                    <p class="text-[10px] text-ink-400">Cloud message: {{ $syncStatusData['cloud_message'] }}</p>
                                @endif
                            </div>

                            <div class="pt-3 border-t border-white/5 space-y-3">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <p class="text-xs font-bold text-white">Host Gambar Produk (img.uteparts.id)</p>
                                        <p class="text-[10px] text-ink-400">Foto disimpan di server gambar, bukan di aplikasi. Nama file mengikuti SKU.</p>
                                    </div>
                                    <label class="relative inline-flex items-center cursor-pointer">
                                        <input type="checkbox" wire:model="integrasiForm.image_host_enabled" class="sr-only peer">
                                        <div class="w-11 h-6 bg-white/10 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-up-mint"></div>
                                    </label>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Base URL Host Gambar</label>
                                        <input type="url" wire:model="integrasiForm.image_host_url" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium font-mono" placeholder="https://img.uteparts.id" />
                                    </div>
                                    <div>
                                        <div class="flex items-center justify-between gap-2 mb-1.5">
                                            <label class="block text-xs font-semibold text-ink-300">Token Mesin</label>
                                            @if($imageHostTokenConfigured)
                                                <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-up-mint/15 text-up-mint border border-up-mint/25">● Tersimpan</span>
                                            @endif
                                        </div>
                                        <input type="password" wire:model="integrasiForm.image_host_token" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium font-mono" placeholder="••••••••" autocomplete="new-password" />
                                        <p class="text-[10px] text-ink-400 mt-1">Kosongkan untuk mempertahankan token lama.</p>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-end">
                                    <div>
                                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Jeda Scanner (menit)</label>
                                        <input type="number" min="1" max="1440" wire:model="integrasiForm.image_scan_interval_minutes" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium font-mono" />
                                        <p class="text-[10px] text-ink-400 mt-1">Default 20 menit. File manual masuk DB setelah scanner jalan.</p>
                                    </div>
                                    <button type="button" wire:click="syncImageHostNow" wire:loading.attr="disabled" class="px-3 py-2.5 rounded-xl bg-up-primary/20 text-up-primary text-[11px] font-bold hover:bg-up-primary/30 transition disabled:opacity-50">
                                        <span wire:loading.remove wire:target="syncImageHostNow">Sync Sekarang</span>
                                        <span wire:loading wire:target="syncImageHostNow">Memindai...</span>
                                    </button>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-end pt-2 border-t border-white/5">
                                    <div>
                                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Lihat Token (verifikasi password)</label>
                                        <div class="flex gap-2">
                                            <input type="password" wire:model="imageTokenVerifyPassword" placeholder="Password akun Anda" class="flex-1 px-3 py-2 rounded-xl glass-input text-xs font-mono" />
                                            <button type="button" wire:click="revealImageHostToken($imageTokenVerifyPassword)" class="px-3 py-2 rounded-xl bg-white/5 text-[11px] font-bold hover:bg-white/10">Lihat</button>
                                        </div>
                                        @if($imageTokenCheckMessage)
                                            <p class="text-[10px] mt-1 {{ $imageTokenRevealed ? 'text-up-mint' : 'text-red-400' }}">{{ $imageTokenCheckMessage }}</p>
                                        @endif
                                        @if($imageTokenRevealed && $imageTokenPlain)
                                            <code class="block mt-1 text-[10px] break-all bg-black/30 p-2 rounded">{{ $imageTokenPlain }}</code>
                                        @endif
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Backfill foto lama ke host</label>
                                        <button type="button" wire:click="backfillImageHost" wire:loading.attr="disabled" class="w-full px-3 py-2.5 rounded-xl bg-up-amber/15 text-up-amber text-[11px] font-bold hover:bg-up-amber/25 transition disabled:opacity-50">
                                            <span wire:loading.remove wire:target="backfillImageHost">Backfill Ke Host</span>
                                            <span wire:loading wire:target="backfillImageHost">Mengupload...</span>
                                        </button>
                                        <p class="text-[10px] text-ink-400 mt-1">Untuk server img yang sedang down: upload lokal dulu, lalu tombol ini saat host sudah aktif.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </x-prism.glass-card>
                    @endif
                </div>

                <!-- Sidebar Test & Status (Col Span 1) -->
                <div class="space-y-6">
                    @if($isub === '' || $isub === 'wa')
                    <x-prism.glass-card title="Ringkasan Cepat" subtitle="Kondisi gateway WhatsApp saat ini">
                        <div class="space-y-2.5">
                            <div class="grid grid-cols-2 gap-2 text-center">
                                <div class="p-2.5 rounded-xl bg-up-mint/10 border border-up-mint/20">
                                    <p class="text-lg font-bold text-up-mint">{{ $waRingkasan['aktif'] }}/{{ $waRingkasan['server'] }}</p>
                                    <p class="text-[10px] text-ink-400">Server aktif</p>
                                </div>
                                <div class="p-2.5 rounded-xl border {{ $waRingkasan['gagal'] > 0 ? 'bg-up-red/10 border-up-red/20' : 'bg-white/5 border-white/10' }}">
                                    <p class="text-lg font-bold {{ $waRingkasan['gagal'] > 0 ? 'text-up-red' : 'text-white' }}">{{ $waRingkasan['gagal'] }}</p>
                                    <p class="text-[10px] text-ink-400">Pesan gagal</p>
                                </div>
                            </div>
                            <div class="space-y-1.5 text-[11px]">
                                <p class="flex items-start gap-2 text-ink-300"><span class="text-up-primary font-bold">1</span> Centang server yang boleh mengirim, lalu <strong class="text-white">Cek Koneksi</strong>.</p>
                                <p class="flex items-start gap-2 text-ink-300"><span class="text-up-primary font-bold">2</span> Isi <strong class="text-white">nomor uji</strong>, klik <strong class="text-white">Uji Kirim</strong> pada server.</p>
                                <p class="flex items-start gap-2 text-ink-300"><span class="text-up-primary font-bold">3</span> Ada yang gagal? Buka tab <strong class="text-white">Log</strong> → <strong class="text-white">Kirim Ulang</strong>.</p>
                            </div>
                            <button type="button" wire:click="setWaTab('log')" class="w-full py-2 rounded-xl bg-up-primary/15 hover:bg-up-primary/25 border border-up-primary/30 text-[11px] font-bold text-up-primary cursor-pointer">📋 Lihat Log &amp; Kirim Ulang</button>
                        </div>
                    </x-prism.glass-card>
                    @endif

                    <div class="p-4 rounded-2xl glass-panel border border-white/10 space-y-3">
                        <div class="flex items-center gap-2">
                            <span class="text-lg">🛡️</span>
                            <h4 class="text-xs font-bold text-white">Keamanan Kredensial</h4>
                        </div>
                        <p class="text-[11px] text-ink-300 leading-relaxed">
                            Semua token dan kunci API disimpan terenkripsi di database sistem dan hanya dapat diubah oleh pengguna yang memiliki kewenangan <span class="text-up-primary font-semibold">pengaturan.manage</span>.
                        </p>
                        <p class="text-[10px] text-ink-400">Gunakan tombol <strong class="text-up-primary">Simpan Konfigurasi Integrasi</strong> di bagian atas untuk menyimpan perubahan.</p>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if($activeTab === 'database' && isSuperAdminOrOwner())
        @livewire(\App\Modules\Rbac\Livewire\DatabaseManagement::class)
    @endif

    @if($activeTab === 'wilayah' && isSuperAdminOrOwner())
        <div class="glass-panel p-5 sm:p-6 rounded-2xl sm:rounded-3xl space-y-4">
            <div class="flex items-start gap-3">
                <span class="text-2xl p-2.5 rounded-2xl bg-up-primary/10 text-up-primary border border-up-primary/20">🗺️</span>
                <div>
                    <h3 class="text-sm sm:text-base font-bold text-white">Data Wilayah Indonesia &amp; Kode Pos</h3>
                    <p class="text-xs text-ink-400 mt-0.5">Dataset dipakai dropdown alamat pelanggan dan pengisian otomatis dari lokasi / kode pos.</p>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                <div class="p-3 rounded-xl bg-white/[0.03] border border-white/10">
                    <div class="text-[10px] uppercase tracking-wide text-ink-400">Provinsi</div>
                    <div class="text-lg font-bold text-white tabular-nums">{{ $wilayahStatus['provinces'] ?? 0 }}</div>
                </div>
                <div class="p-3 rounded-xl bg-white/[0.03] border border-white/10">
                    <div class="text-[10px] uppercase tracking-wide text-ink-400">Kecamatan</div>
                    <div class="text-lg font-bold text-white tabular-nums">{{ $wilayahStatus['districts'] ?? 0 }}</div>
                </div>
                <div class="p-3 rounded-xl bg-white/[0.03] border border-white/10">
                    <div class="text-[10px] uppercase tracking-wide text-ink-400">Kode Pos</div>
                    <div class="text-lg font-bold text-white tabular-nums">{{ $wilayahStatus['zip_codes'] ?? 0 }}</div>
                </div>
                <div class="p-3 rounded-xl bg-white/[0.03] border border-white/10">
                    <div class="text-[10px] uppercase tracking-wide text-ink-400">Status</div>
                    <div class="text-xs font-bold {{ ($wilayahStatus['is_runtime'] ?? false) ? 'text-up-mint' : 'text-up-amber' }} mt-1">
                        {{ ($wilayahStatus['is_runtime'] ?? false) ? 'Sudah diperbarui' : 'Dataset bawaan' }}
                    </div>
                </div>
            </div>

            <div class="text-[11px] text-ink-400 space-y-1">
                <p>Sumber: <span class="text-ink-300">{{ $wilayahStatus['source'] ?? '-' }}</span></p>
                <p>Diperbarui: <span class="text-ink-300">{{ $wilayahStatus['refreshed_at'] ?? 'Dataset bawaan aplikasi' }}</span></p>
                @if(!empty($wilayahStatus['source_commit']))
                    <p>Versi sumber: <span class="font-mono text-ink-300">{{ $wilayahStatus['source_commit'] }}</span></p>
                @endif
                @if(!empty($wilayahStatus['checksums']))
                    <p>Checksum: <span class="font-mono text-ink-300">{{ substr(implode(' · ', $wilayahStatus['checksums']), 0, 72) }}</span></p>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-2 border-t border-white/10">
                <button type="button" wire:click="updateDataWilayah" wire:confirm="Perbarui dataset wilayah dari sumber terbaru?"
                        class="px-4 py-2.5 rounded-xl bg-up-primary hover:bg-up-primary/90 text-white text-xs font-bold cursor-pointer">
                    🔄 Perbarui Data Wilayah
                </button>
                <span class="text-[11px] text-ink-500">Perlu internet. Data lama dipakai bila update gagal.</span>
            </div>

            <p class="text-[11px] text-ink-500 leading-relaxed">
                Update hanya mengganti daftar dropdown dan kode pos. Alamat pelanggan yang sudah tersimpan tidak diubah.
                Jalankan tombol ini di cloud dan di client lokal masing-masing.
            </p>
        </div>
    @endif

    @if($activeTab === 'audit')
        @can('lihat-audit-log')
            <div class="glass-panel p-4 sm:p-6 rounded-3xl">
                @livewire(\App\Modules\Rbac\Livewire\RiwayatAktivitas::class, key('settings-riwayat-aktivitas'))
            </div>
        @else
            <div class="glass-panel p-6 rounded-3xl text-center text-xs text-up-amber font-semibold">
                Anda tidak memiliki hak akses melihat audit log aktivitas sistem.
            </div>
        @endcan
    @endif

    @if($activeTab === 'tema')
    <div class="space-y-6" x-data="themeManager()">
        <!-- Header Section -->
        <div class="glass-panel p-5 rounded-2xl sm:rounded-3xl border border-black/10 dark:border-white/10 space-y-1">
            <div class="flex items-center gap-3">
                <span class="text-2xl p-2.5 rounded-2xl bg-up-primary/10 text-up-primary border border-up-primary/20">🎨</span>
                <div>
                    <h2 class="text-sm sm:text-base font-bold text-ink-900 dark:text-white">Tema Tampilan &amp; Sistem Palet Desain</h2>
                    <p class="text-xs text-ink-500 dark:text-ink-400 mt-0.5">Pilih gaya visual ERP favoritmu. Perubahan langsung diaplikasikan secara instan dan tersimpan ke akunmu.</p>
                </div>
            </div>
        </div>

        <!-- Mode Gelap / Terang / Otomatis -->
        <div class="glass-panel p-5 rounded-2xl sm:rounded-3xl border border-black/10 dark:border-white/10 space-y-4">
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-ink-400">Mode Pencahayaan</h3>
                <p class="text-xs text-ink-600 dark:text-ink-400 mt-0.5">Pilih tampilan kontras gelap untuk bengkel/ruang kerja redup, atau mode terang untuk kasir siang hari.</p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <button type="button" @click="setPreference('dark')"
                        class="p-4 rounded-2xl border text-left flex items-center justify-between transition cursor-pointer"
                        :class="preference === 'dark' ? 'border-up-primary bg-up-primary/10 text-ink-900 dark:text-white ring-2 ring-up-primary/30' : 'border-black/10 dark:border-white/10 hover:bg-black/5 dark:hover:bg-white/5 text-ink-700 dark:text-ink-300'">
                    <div class="flex items-center gap-3">
                        <span class="text-xl">🌙</span>
                        <div>
                            <div class="text-xs font-bold">Mode Gelap (Dark)</div>
                            <div class="text-[11px] text-ink-500 dark:text-ink-400">Kontras tinggi & nyaman di mata</div>
                        </div>
                    </div>
                    <span x-show="preference === 'dark'" class="w-2.5 h-2.5 rounded-full bg-up-primary"></span>
                </button>
                <button type="button" @click="setPreference('light')"
                        class="p-4 rounded-2xl border text-left flex items-center justify-between transition cursor-pointer"
                        :class="preference === 'light' ? 'border-up-primary bg-up-primary/10 text-ink-900 dark:text-white ring-2 ring-up-primary/30' : 'border-black/10 dark:border-white/10 hover:bg-black/5 dark:hover:bg-white/5 text-ink-700 dark:text-ink-300'">
                    <div class="flex items-center gap-3">
                        <span class="text-xl">☀️</span>
                        <div>
                            <div class="text-xs font-bold">Mode Terang (Light)</div>
                            <div class="text-[11px] text-ink-500 dark:text-ink-400">Jelas & bersih untuk siang hari</div>
                        </div>
                    </div>
                    <span x-show="preference === 'light'" class="w-2.5 h-2.5 rounded-full bg-up-primary"></span>
                </button>
                <button type="button" @click="setPreference('auto')"
                        class="p-4 rounded-2xl border text-left flex items-center justify-between transition cursor-pointer"
                        :class="preference === 'auto' ? 'border-up-primary bg-up-primary/10 text-ink-900 dark:text-white ring-2 ring-up-primary/30' : 'border-black/10 dark:border-white/10 hover:bg-black/5 dark:hover:bg-white/5 text-ink-700 dark:text-ink-300'">
                    <div class="flex items-center gap-3">
                        <span class="text-xl">💻</span>
                        <div>
                            <div class="text-xs font-bold">Otomatis (Sistem OS)</div>
                            <div class="text-[11px] text-ink-500 dark:text-ink-400">Ikuti jadwal perangkat Anda</div>
                        </div>
                    </div>
                    <span x-show="preference === 'auto'" class="w-2.5 h-2.5 rounded-full bg-up-primary"></span>
                </button>
            </div>
        </div>

        <!-- 10 Taste Design Palettes Grid -->
        <div class="glass-panel p-5 rounded-2xl sm:rounded-3xl border border-black/10 dark:border-white/10 space-y-4">
            <div class="flex items-center justify-between flex-wrap gap-2">
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-ink-400">10 Palet Desain Taste-Skill</h3>
                    <p class="text-xs text-ink-600 dark:text-ink-400 mt-0.5">Setiap palet mengubah nuansa warna aksen, warna tombol cockpit, background kartu, dan highlight tabular.</p>
                </div>
                <div class="text-xs font-bold px-3 py-1 rounded-full bg-up-primary/15 text-up-primary border border-up-primary/25">
                    Palet Aktif: <span class="capitalize" x-text="palettes.find(p => p.id === palette)?.name || palette"></span>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3.5">
                <template x-for="item in palettes" :key="item.id">
                    <div class="p-3.5 rounded-2xl border transition-[border-color,background-color,transform] flex flex-col justify-between gap-3 group relative cursor-pointer"
                         :class="palette === item.id ? 'border-up-primary bg-up-primary/[0.08] ring-2 ring-up-primary/30 shadow-md' : 'border-black/10 dark:border-white/10 bg-black/[0.02] dark:bg-white/[0.02] hover:border-black/20 dark:hover:border-white/20'"
                         @click="setPalette(item.id)">
                        
                        <!-- Top details -->
                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-ink-900 dark:text-white" x-text="item.name"></span>
                                <span x-show="palette === item.id" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-up-primary text-white">Aktif</span>
                            </div>
                            <p class="text-[11px] text-ink-500 dark:text-ink-400 line-clamp-1" x-text="item.desc"></p>
                        </div>

                        <!-- Swatches row -->
                        <div class="flex items-center gap-1.5 p-2 rounded-xl bg-black/5 dark:bg-black/30 border border-black/5 dark:border-white/5">
                            <span class="w-5 h-5 rounded-lg border border-white/20 shadow-xs flex-shrink-0" :style="'background: ' + item.primary" title="Primary Accent"></span>
                            <span class="w-5 h-5 rounded-lg border border-white/20 shadow-xs flex-shrink-0" :style="'background: ' + item.accent" title="Accent Warm"></span>
                            <span class="w-5 h-5 rounded-lg border border-white/20 shadow-xs flex-shrink-0" :style="'background: ' + item.bgDark" title="Dark Canvas"></span>
                            <span class="w-5 h-5 rounded-lg border border-black/10 shadow-xs flex-shrink-0" :style="'background: ' + item.bgLight" title="Light Canvas"></span>
                            <span class="ml-auto text-[10px] font-mono text-ink-400 font-bold" x-text="item.primary"></span>
                        </div>

                        <!-- Mini cockpit preview strip -->
                        <div class="pt-2 border-t border-black/5 dark:border-white/5 flex items-center justify-between">
                            <span class="text-[10px] font-mono font-bold text-ink-600 dark:text-ink-300">#SRV-042 • 285k</span>
                            <button type="button" class="text-[11px] font-bold px-2.5 py-1 rounded-lg transition"
                                    :class="palette === item.id ? 'bg-up-primary text-white shadow-xs' : 'bg-black/5 dark:bg-white/10 text-ink-700 dark:text-ink-300 hover:bg-up-primary hover:text-white'">
                                <span x-text="palette === item.id ? 'Dipakai' : 'Pilih'"></span>
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <!-- Cockpit Live Interactive Preview Box -->
        <div class="glass-panel p-5 sm:p-6 rounded-2xl sm:rounded-3xl border border-black/10 dark:border-white/10 space-y-4">
            <div class="flex items-center justify-between flex-wrap gap-2">
                <div class="space-y-0.5">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-ink-400">Pratinjau Langsung (Live Cockpit Design Standard)</h3>
                    <p class="text-xs text-ink-600 dark:text-ink-400">Bagaimana token warna, tombol 3-tier, font monospace tabular, dan badge status tampil pada palet yang dipilih.</p>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-[11px] font-mono font-bold px-2 py-0.5 rounded-md bg-up-primary/10 text-up-primary border border-up-primary/20">
                        data-palette="<span x-text="palette"></span>"
                    </span>
                </div>
            </div>

            <!-- Preview Card Matrix -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <!-- 1. Tombol 3-Tier Cockpit -->
                <div class="p-4 rounded-2xl border border-black/10 dark:border-white/10 bg-black/[0.02] dark:bg-white/[0.02] space-y-3">
                    <div class="text-xs font-bold text-ink-900 dark:text-white">Sistem Tombol 3-Tier</div>
                    <div class="flex flex-col gap-2">
                        <button type="button" class="btn-primary-cockpit w-full py-2 px-3 text-xs justify-center">
                            <span>Primary Cockpit (F2)</span>
                        </button>
                        <button type="button" class="btn-tactile w-full py-2 px-3 text-xs justify-center">
                            <span>Secondary Tactile (F3)</span>
                        </button>
                        <button type="button" class="btn-erp-ghost w-full py-2 px-3 text-xs justify-center">
                            <span>Ghost Action (Esc)</span>
                        </button>
                    </div>
                </div>

                <!-- 2. Typography & Tabular Numbers -->
                <div class="p-4 rounded-2xl border border-black/10 dark:border-white/10 bg-black/[0.02] dark:bg-white/[0.02] space-y-3">
                    <div class="text-xs font-bold text-ink-900 dark:text-white">Workshop &amp; POS Monospace</div>
                    <div class="space-y-2">
                        <div class="flex items-center justify-between text-xs pb-1.5 border-b border-black/5 dark:border-white/5">
                            <span class="text-ink-500">Nomor Servis:</span>
                            <span class="font-mono font-bold text-up-primary">#SRV-2026-089</span>
                        </div>
                        <div class="flex items-center justify-between text-xs pb-1.5 border-b border-black/5 dark:border-white/5">
                            <span class="text-ink-500">Total Tagihan POS:</span>
                            <span class="font-mono font-extrabold text-sm tabular-nums text-ink-900 dark:text-white">Rp 1.450.000</span>
                        </div>
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-ink-500">Margin Profit:</span>
                            <span class="font-mono font-bold text-up-mint tabular-nums">+34.8%</span>
                        </div>
                    </div>
                </div>

                <!-- 3. Status Badges & High-Visibility Pills -->
                <div class="p-4 rounded-2xl border border-black/10 dark:border-white/10 bg-black/[0.02] dark:bg-white/[0.02] space-y-3">
                    <div class="text-xs font-bold text-ink-900 dark:text-white">Status Badges &amp; WMS</div>
                    <div class="flex flex-wrap gap-2">
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-up-primary/15 text-up-primary border border-up-primary/30">
                            Proses Servis
                        </span>
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-up-mint/15 text-up-mint border border-up-mint/30">
                            Selesai & Lunas
                        </span>
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-up-amber/15 text-up-amber border border-up-amber/30">
                            Menunggu Sparepart
                        </span>
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-up-red/15 text-up-red border border-up-red/30">
                            Stok Kritis: 1 Pcs
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    @if($activeTab === 'keamanan')
    <div class="space-y-6">
        <!-- Header Section -->
        <div class="glass-panel p-5 rounded-2xl sm:rounded-3xl border border-black/10 dark:border-white/10 space-y-1">
            <div class="flex items-center gap-3">
                <span class="text-2xl p-2.5 rounded-2xl bg-up-primary/10 text-up-primary border border-up-primary/20">🛡️</span>
                <div>
                    <h2 class="text-sm sm:text-base font-bold text-ink-900 dark:text-white">Pusat Keamanan Akun &amp; Sesi Perangkat</h2>
                    <p class="text-xs text-ink-500 dark:text-ink-400 mt-0.5">Kelola proteksi autentikasi dua faktor (2FA) dan kontrol akses perangkat login aktif.</p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <!-- Card 1: 2FA TOTP -->
            <div class="glass-panel p-5 rounded-2xl sm:rounded-3xl border border-black/10 dark:border-white/10 flex flex-col justify-between space-y-4">
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="w-10 h-10 rounded-2xl bg-up-primary/10 text-up-primary flex items-center justify-center text-lg font-bold border border-up-primary/20">🔐</span>
                        @if(auth()->user()?->hasEnabledTwoFactor())
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-up-mint/15 text-up-mint border border-up-mint/30 flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-up-mint"></span>
                                2FA Aktif
                            </span>
                        @else
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-up-amber/15 text-up-amber border border-up-amber/30 flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-up-amber"></span>
                                Belum Aktif
                            </span>
                        @endif
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-ink-900 dark:text-white">Verifikasi Dua Faktor (2FA)</h3>
                        <p class="text-xs text-ink-500 dark:text-ink-400 mt-1 leading-relaxed">
                            Amankan akun dari akses yang tidak sah menggunakan kode dinamis 6-digit dari aplikasi Google Authenticator atau Authy saat login.
                        </p>
                    </div>
                </div>

                <div class="pt-3 border-t border-black/5 dark:border-white/5 flex items-center justify-between gap-3">
                    <span class="text-[11px] text-ink-400">Status perlindungan akun Anda</span>
                    <a href="{{ route('two-factor.setup') }}" wire:navigate class="px-4 py-2 rounded-xl bg-up-primary hover:opacity-90 text-white font-bold text-xs shadow-md shadow-up-primary/20 transition-[transform,opacity] active:scale-[0.97] min-h-[38px] flex items-center gap-1.5 cursor-pointer">
                        <span>Konfigurasi 2FA</span>
                        <span>&rarr;</span>
                    </a>
                </div>
            </div>

            <!-- Card 2: Sesi Perangkat -->
            <div class="glass-panel p-5 rounded-2xl sm:rounded-3xl border border-black/10 dark:border-white/10 flex flex-col justify-between space-y-4">
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="w-10 h-10 rounded-2xl bg-sky-500/10 text-sky-500 flex items-center justify-center text-lg font-bold border border-sky-500/20">💻</span>
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-black/5 dark:bg-white/10 text-ink-600 dark:text-ink-300">
                            Monitoring Sesi
                        </span>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-ink-900 dark:text-white">Sesi Perangkat &amp; Browser</h3>
                        <p class="text-xs text-ink-500 dark:text-ink-400 mt-1 leading-relaxed">
                            Pantau riwayat perangkat, browser, lokasi IP yang sedang aktif, dan cabut izin (revoke) sesi perangkat lain dari jarak jauh.
                        </p>
                    </div>
                </div>

                <div class="pt-3 border-t border-black/5 dark:border-white/5 flex items-center justify-between gap-3">
                    <span class="text-[11px] text-ink-400">Kontrol sesi aktif pengguna</span>
                    @can('kelola-sesi')
                    <a href="{{ route('keamanan.sesi') }}" wire:navigate class="px-4 py-2 rounded-xl bg-black/5 dark:bg-white/10 hover:bg-black/10 dark:hover:bg-white/15 text-ink-900 dark:text-white font-bold text-xs transition-[transform,background-color] active:scale-[0.97] min-h-[38px] flex items-center gap-1.5 cursor-pointer">
                        <span>Kelola Sesi</span>
                        <span>&rarr;</span>
                    </a>
                    @else
                    <span class="text-xs text-ink-400 italic">Memerlukan hak akses kelola-sesi</span>
                    @endcan
                </div>
            </div>
        </div>
    </div>
    @endif

    @if($activeTab === 'jaringan' && isSuperAdminOrOwner())
    <div class="space-y-6">
        <!-- Header Section -->
        <div class="glass-panel p-5 rounded-2xl sm:rounded-3xl border border-black/10 dark:border-white/10 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <span class="text-2xl p-2.5 rounded-2xl bg-up-primary/10 text-up-primary border border-up-primary/20">🌐</span>
                <div>
                    <h2 class="text-sm sm:text-base font-bold text-ink-900 dark:text-white">Akses Jaringan &amp; Domain Online</h2>
                    <p class="text-xs text-ink-500 dark:text-ink-400 mt-0.5">Atur apakah server lokal beroperasi hanya di LAN (offline) atau online dapat diakses dari mana saja.</p>
                </div>
            </div>
            <button
                type="button"
                wire:click="refreshNetworkStatus"
                class="px-3.5 py-2 rounded-xl bg-black/5 dark:bg-white/5 hover:bg-black/10 dark:hover:bg-white/10 text-xs font-bold text-ink-700 dark:text-ink-200 transition flex items-center gap-1.5 cursor-pointer"
            >
                <span wire:loading.remove wire:target="refreshNetworkStatus">🔄 Refresh Status</span>
                <span wire:loading wire:target="refreshNetworkStatus" class="animate-spin">🌀 Memeriksa...</span>
            </button>
        </div>

        @if($networkFeedback)
        <div class="p-4 rounded-2xl border text-xs font-medium flex items-center justify-between gap-3 {{ $networkFeedbackType === 'success' ? 'bg-emerald-500/10 border-emerald-500/30 text-emerald-300' : 'bg-red-500/10 border-red-500/30 text-red-300' }}">
            <div class="flex items-center gap-2">
                <span>{{ $networkFeedbackType === 'success' ? '✔' : '⚠️' }}</span>
                <span>{{ $networkFeedback }}</span>
            </div>
            <button type="button" wire:click="$set('networkFeedback', null)" class="text-ink-400 hover:text-white cursor-pointer">✕</button>
        </div>
        @endif

        <!-- Status Ringkasan Jaringan -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Card 1: Mode Aktif -->
            <div class="glass-panel p-4.5 rounded-2xl border border-black/10 dark:border-white/10 space-y-2">
                <div class="text-[11px] font-bold uppercase tracking-wider text-ink-400">Mode Operasional</div>
                <div class="flex items-center gap-2">
                    @if(!empty($networkStatus['is_online']))
                        <span class="w-3 h-3 rounded-full bg-emerald-400 animate-pulse"></span>
                        <span class="text-sm font-bold text-emerald-400">Full Online</span>
                    @else
                        <span class="w-3 h-3 rounded-full bg-amber-400"></span>
                        <span class="text-sm font-bold text-amber-400">Hanya LAN (Lokal)</span>
                    @endif
                </div>
                <div class="text-[11px] text-ink-500 dark:text-ink-400">
                    {{ !empty($networkStatus['is_online']) ? 'Dapat diakses lewat internet' : 'Hanya perangkat di Wi-Fi / kabel toko' }}
                </div>
            </div>

            <!-- Card 2: URL Akses -->
            <div class="glass-panel p-4.5 rounded-2xl border border-black/10 dark:border-white/10 space-y-2">
                <div class="text-[11px] font-bold uppercase tracking-wider text-ink-400">URL Aplikasi Aktif</div>
                <div class="text-xs font-mono font-bold text-ink-900 dark:text-white truncate">
                    <a href="{{ $networkStatus['app_url'] ?? '#' }}" target="_blank" class="hover:text-up-primary underline">
                        {{ $networkStatus['app_url'] ?? 'http://localhost:1741' }}
                    </a>
                </div>
                <div class="text-[11px] text-ink-500 dark:text-ink-400 truncate">
                    Domain: <span class="font-mono text-ink-300">{{ $networkStatus['current_domain'] ?? 'localhost' }}</span>
                </div>
            </div>

            <!-- Card 3: IP Lokal LAN -->
            <div class="glass-panel p-4.5 rounded-2xl border border-black/10 dark:border-white/10 space-y-2">
                <div class="text-[11px] font-bold uppercase tracking-wider text-ink-400">IP Jaringan Lokal (LAN)</div>
                <div class="text-xs font-mono font-bold text-ink-900 dark:text-white">
                    {{ $networkStatus['lan_ip'] ?? '127.0.0.1' }}:{{ $networkStatus['server_port'] ?? 1741 }}
                </div>
                <div class="text-[11px] text-ink-500 dark:text-ink-400">
                    Alamat host perangkat server di router toko
                </div>
            </div>

            <!-- Card 4: Cloudflare Daemon -->
            <div class="glass-panel p-4.5 rounded-2xl border border-black/10 dark:border-white/10 space-y-2">
                <div class="text-[11px] font-bold uppercase tracking-wider text-ink-400">Cloudflare Tunnel Agent</div>
                <div class="flex items-center gap-1.5 text-xs font-bold">
                    @if(!empty($networkStatus['cloudflared_installed']))
                        <span class="text-emerald-400 font-mono text-[11px]">✓ Terpasang</span>
                        @if(!empty($networkStatus['cloudflared_running']))
                            <span class="px-1.5 py-0.5 rounded bg-emerald-500/20 text-emerald-300 text-[10px]">Aktif</span>
                        @endif
                    @else
                        <span class="text-ink-400 font-mono text-[11px]">Belum Ada</span>
                    @endif
                </div>
                <div class="text-[10px] text-ink-500 dark:text-ink-400 truncate font-mono">
                    {{ !empty($networkStatus['cloudflared_version']) ? $networkStatus['cloudflared_version'] : 'Binary: cloudflared' }}
                </div>
            </div>
        </div>

        <!-- Section: Form Upgrade ke Online -->
        <div class="glass-panel p-6 rounded-3xl border border-black/10 dark:border-white/10 space-y-5">
            <div class="border-b border-black/5 dark:border-white/5 pb-3">
                <h3 class="text-sm font-bold text-ink-900 dark:text-white flex items-center gap-2">
                    <span>🚀</span>
                    <span>Upgrade Server Lokal Menjadi Full Online</span>
                </h3>
                <p class="text-xs text-ink-500 dark:text-ink-400 mt-0.5">
                    Hubungkan instalasi lokal Anda ke domain sendiri agar kasir, teknisi, atau owner dapat mengakses sistem dari luar toko.
                </p>
            </div>

            <form wire:submit.prevent="simpanUpgradeOnline" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Input Domain -->
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-xs font-bold text-ink-700 dark:text-ink-200">
                                Domain / Subdomain Milik Anda <span class="text-up-red">*</span>
                            </label>
                            <button
                                type="button"
                                wire:click="periksaDns"
                                wire:loading.attr="disabled"
                                class="text-[11px] font-bold text-up-primary hover:text-up-primary-dark dark:text-indigo-400 hover:underline flex items-center gap-1 cursor-pointer"
                            >
                                <span wire:loading.remove wire:target="periksaDns">🔍 Periksa Pointing DNS</span>
                                <span wire:loading wire:target="periksaDns" class="animate-spin text-up-accent">🌀 Mengecek DNS...</span>
                            </button>
                        </div>
                        <div class="relative">
                            <input
                                type="text"
                                wire:model.live.debounce.600ms="networkConfig.domain"
                                placeholder="Contoh: pos.tokoberkah.com atau erp.namatoko.id"
                                class="w-full px-3.5 py-2.5 rounded-xl glass-input text-xs font-mono"
                            />
                        </div>
                        <p class="text-[11px] text-ink-400 mt-1">Masukkan tanpa http:// atau https:// (otomatis menggunakan HTTPS).</p>
                        @error('networkConfig.domain')
                            <p class="text-[11px] text-up-red mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Metode Koneksi -->
                    <div>
                        <label class="block text-xs font-bold text-ink-700 dark:text-ink-200 mb-1">
                            Metode Akses Online <span class="text-up-red">*</span>
                        </label>
                        <div class="grid grid-cols-2 gap-2">
                            <label class="flex items-center gap-2 p-2.5 rounded-xl border cursor-pointer text-xs transition {{ ($networkConfig['method'] ?? 'cloudflare') === 'cloudflare' ? 'border-indigo-500 bg-indigo-500/10 text-white font-bold' : 'border-white/10 text-ink-400' }}">
                                <input type="radio" wire:model.live="networkConfig.method" value="cloudflare" class="text-indigo-600 focus:ring-0">
                                <span>Cloudflare Tunnel</span>
                            </label>
                            <label class="flex items-center gap-2 p-2.5 rounded-xl border cursor-pointer text-xs transition {{ ($networkConfig['method'] ?? '') === 'direct' ? 'border-indigo-500 bg-indigo-500/10 text-white font-bold' : 'border-white/10 text-ink-400' }}">
                                <input type="radio" wire:model.live="networkConfig.method" value="direct" class="text-indigo-600 focus:ring-0">
                                <span>Direct IP / Nginx</span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Asisten Pointing DNS Otomatis -->
                @if(!empty($dnsCheckResult))
                <div class="p-4 sm:p-5 rounded-2xl bg-black/5 dark:bg-white/[0.03] border border-black/10 dark:border-white/10 space-y-3.5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-black/5 dark:border-white/5 pb-3">
                        <div class="flex items-center gap-2">
                            <span class="text-base">🎯</span>
                            <div>
                                <h4 class="text-xs font-bold text-ink-900 dark:text-white">
                                    Asisten Pointing DNS: <span class="font-mono text-up-primary dark:text-indigo-400">{{ $dnsCheckResult['domain'] }}</span>
                                </h4>
                                <p class="text-[11px] text-ink-500 dark:text-ink-400 mt-0.5">{{ $dnsCheckResult['message'] }}</p>
                            </div>
                        </div>
                        <div>
                            @if(($dnsCheckResult['status'] ?? '') === 'tunnel_ready')
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    {{ $dnsCheckResult['status_badge'] }}
                                </span>
                            @elseif(($dnsCheckResult['status'] ?? '') === 'pointed')
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-sky-500/15 text-sky-400 border border-sky-500/30">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    {{ $dnsCheckResult['status_badge'] }}
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-500/15 text-amber-400 border border-amber-500/30">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    {{ $dnsCheckResult['status_badge'] }}
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- Tabel Panduan 1-Baris Record DNS -->
                    <div class="space-y-1.5" x-data="{ copiedHost: false, copiedTarget: false }">
                        <div class="text-[11px] font-semibold text-ink-600 dark:text-ink-300">
                            Salin dan masukkan baris record DNS berikut ke DNS Management domain Anda (Cloudflare / Niagahoster / Rumahweb / dll):
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs font-mono border-collapse bg-white/50 dark:bg-black/30 rounded-xl overflow-hidden border border-black/5 dark:border-white/10">
                                <thead>
                                    <tr class="bg-black/5 dark:bg-white/5 text-[10px] text-ink-500 uppercase tracking-wider">
                                        <th class="py-2 px-3">Tipe</th>
                                        <th class="py-2 px-3">Nama / Host</th>
                                        <th class="py-2 px-3">Target / Value</th>
                                        <th class="py-2 px-3">TTL</th>
                                        <th class="py-2 px-3">Proxy Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr class="border-t border-black/5 dark:border-white/5">
                                        <td class="py-2.5 px-3 font-bold text-up-primary dark:text-indigo-400">{{ $dnsCheckResult['instructions']['type'] }}</td>
                                        <td class="py-2.5 px-3">
                                            <div class="flex items-center gap-2">
                                                <span class="font-bold select-all">{{ $dnsCheckResult['instructions']['name'] }}</span>
                                                <button
                                                    type="button"
                                                    @click="navigator.clipboard.writeText('{{ $dnsCheckResult['instructions']['name'] }}'); copiedHost = true; setTimeout(() => copiedHost = false, 2000)"
                                                    class="p-1 rounded bg-black/5 dark:bg-white/10 hover:bg-black/10 dark:hover:bg-white/20 text-[10px] text-ink-600 dark:text-ink-300 transition"
                                                    title="Salin Host"
                                                >
                                                    <span x-text="copiedHost ? '✓' : 'Salin'"></span>
                                                </button>
                                            </div>
                                        </td>
                                        <td class="py-2.5 px-3">
                                            <div class="flex items-center gap-2">
                                                <span class="font-bold select-all truncate max-w-[220px] sm:max-w-xs">{{ $dnsCheckResult['instructions']['target'] }}</span>
                                                <button
                                                    type="button"
                                                    @click="navigator.clipboard.writeText('{{ $dnsCheckResult['instructions']['target'] }}'); copiedTarget = true; setTimeout(() => copiedTarget = false, 2000)"
                                                    class="p-1 rounded bg-black/5 dark:bg-white/10 hover:bg-black/10 dark:hover:bg-white/20 text-[10px] text-ink-600 dark:text-ink-300 transition shrink-0"
                                                    title="Salin Target"
                                                >
                                                    <span x-text="copiedTarget ? '✓' : 'Salin'"></span>
                                                </button>
                                            </div>
                                        </td>
                                        <td class="py-2.5 px-3 text-ink-400">{{ $dnsCheckResult['instructions']['ttl'] }}</td>
                                        <td class="py-2.5 px-3 text-up-accent font-sans font-medium text-[11px]">{{ $dnsCheckResult['instructions']['proxy_status'] }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        @if(!empty($dnsCheckResult['cname_records']) || !empty($dnsCheckResult['a_records']))
                            <div class="text-[10px] text-ink-400 pt-1 font-mono">
                                <span>DNS Terdeteksi: </span>
                                @if(!empty($dnsCheckResult['cname_records']))
                                    <span>CNAME &rarr; {{ implode(', ', $dnsCheckResult['cname_records']) }}; </span>
                                @endif
                                @if(!empty($dnsCheckResult['a_records']))
                                    <span>A-Record IP &rarr; {{ implode(', ', $dnsCheckResult['a_records']) }}</span>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
                @endif

                @if(($networkConfig['method'] ?? 'cloudflare') === 'cloudflare')
                <!-- Box Cloudflare Tunnel -->
                <div class="p-4 rounded-2xl bg-indigo-500/5 border border-indigo-500/20 space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="font-bold text-xs text-indigo-300 flex items-center gap-1.5">
                                <span>🛡️</span>
                                <span>Keamanan Maksimal: Port Database Tetap 100% Terkunci</span>
                            </div>
                            <div class="text-[11px] text-ink-400 mt-1 leading-relaxed">
                                Cloudflare Tunnel (Zero Trust) menghubungkan server lokal ke internet secara terenkripsi <strong>tanpa membuka port modem/router</strong>, bebas dari risiko ransomware &amp; serangan scan port database MySQL.
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300 text-[10px] font-bold shrink-0">Gratis &amp; Aman</span>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-ink-200 mb-1">
                            Token Cloudflare Tunnel (Opsional jika sudah setup manual di terminal)
                        </label>
                        <input
                            type="password"
                            wire:model="networkConfig.tunnel_token"
                            placeholder="eyJhIjoi..."
                            class="w-full px-3.5 py-2 rounded-xl glass-input text-xs font-mono"
                        />
                        <p class="text-[10px] text-ink-400 mt-1">
                            Didapatkan dari Cloudflare Dashboard &gt; Zero Trust &gt; Networks &gt; Tunnels.
                        </p>
                    </div>
                </div>
                @else
                <!-- Box Direct IP -->
                <div class="p-4 rounded-2xl bg-amber-500/5 border border-amber-500/20 space-y-2">
                    <div class="font-bold text-xs text-amber-300 flex items-center gap-1.5">
                        <span>ℹ️</span>
                        <span>Konfigurasi DNS A-Record Manual</span>
                    </div>
                    <p class="text-[11px] text-ink-400 leading-relaxed">
                        Pastikan DNS A-Record domain Anda telah diarahkan ke IP Publik server ini, dan web server (Nginx/Apache) telah dikonfigurasi dengan reverse proxy ke port aplikasi lokal.
                    </p>
                </div>
                @endif

                <div class="flex items-center justify-between pt-2">
                    <div class="text-[11px] text-ink-400">
                        File panduan lengkap tersedia di <code class="text-indigo-400 font-mono">PANDUAN-DOMAIN-LOKAL-KE-INTERNET.md</code>
                    </div>
                    <button
                        type="submit"
                        class="px-5 py-2.5 rounded-xl bg-up-primary hover:bg-up-primary/90 text-white font-bold text-xs shadow-md shadow-up-primary/20 transition flex items-center gap-2 cursor-pointer"
                    >
                        <span wire:loading.remove wire:target="simpanUpgradeOnline">Aktifkan Mode Online</span>
                        <span wire:loading wire:target="simpanUpgradeOnline" class="animate-spin">🌀 Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Section: Panduan 4 Langkah Cloudflare Tunnel -->
        <div class="glass-panel p-6 rounded-3xl border border-black/10 dark:border-white/10 space-y-4">
            <h3 class="text-sm font-bold text-ink-900 dark:text-white flex items-center gap-2">
                <span>📖</span>
                <span>Panduan 4 Menit: Setup Cloudflare Tunnel untuk Domain Sendiri</span>
            </h3>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-3 text-xs">
                <div class="p-3.5 rounded-xl bg-black/5 dark:bg-white/[0.02] border border-black/5 dark:border-white/5 space-y-1.5">
                    <div class="font-bold text-indigo-400">1. Daftar Cloudflare</div>
                    <p class="text-[11px] text-ink-400 leading-relaxed">
                        Daftar gratis di <a href="https://dash.cloudflare.com" target="_blank" class="text-indigo-300 underline">dash.cloudflare.com</a> dan arahkan Nameserver domain Anda ke Cloudflare.
                    </p>
                </div>

                <div class="p-3.5 rounded-xl bg-black/5 dark:bg-white/[0.02] border border-black/5 dark:border-white/5 space-y-1.5">
                    <div class="font-bold text-indigo-400">2. Buat Tunnel</div>
                    <p class="text-[11px] text-ink-400 leading-relaxed">
                        Masuk menu <strong>Zero Trust &gt; Networks &gt; Tunnels</strong>, klik <em>Create a Tunnel</em> &gt; pilih <em>Cloudflared</em>.
                    </p>
                </div>

                <div class="p-3.5 rounded-xl bg-black/5 dark:bg-white/[0.02] border border-black/5 dark:border-white/5 space-y-1.5">
                    <div class="font-bold text-indigo-400">3. Hubungkan Hostname</div>
                    <p class="text-[11px] text-ink-400 leading-relaxed">
                        Di tab <strong>Public Hostname</strong>: isi Subdomain (misal <code class="text-white">pos</code>), Service: <code class="text-white">HTTP</code>, URL: <code class="text-white">localhost:1741</code>.
                    </p>
                </div>

                <div class="p-3.5 rounded-xl bg-black/5 dark:bg-white/[0.02] border border-black/5 dark:border-white/5 space-y-1.5">
                    <div class="font-bold text-indigo-400">4. Tempel Token</div>
                    <p class="text-[11px] text-ink-400 leading-relaxed">
                        Salin Token Tunnel dari Cloudflare, masukkan ke formulir di atas, lalu klik <strong>Aktifkan Mode Online</strong>.
                    </p>
                </div>
            </div>
        </div>

        @if(!empty($networkStatus['is_online']))
        <!-- Section: Downgrade / Kembalikan ke Mode LAN -->
        <div class="p-5 rounded-2xl bg-amber-500/5 border border-amber-500/20 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="font-bold text-xs text-amber-300 flex items-center gap-1.5">
                    <span>⚠️</span>
                    <span>Kembalikan Server ke Mode Jaringan Lokal (LAN Offline)</span>
                </div>
                <p class="text-[11px] text-ink-400 leading-relaxed">
                    Jika Anda ingin menonaktifkan akses internet dan mengembalikan sistem hanya untuk kasir di toko lokal.
                </p>
            </div>
            <button
                type="button"
                wire:click="kembalikanKeLan"
                wire:confirm="Apakah Anda yakin ingin mengembalikan server ke Mode Offline / LAN Lokal?"
                class="px-4 py-2 rounded-xl bg-amber-500/10 hover:bg-amber-500/20 text-amber-300 font-bold text-xs border border-amber-500/30 transition shrink-0 cursor-pointer"
            >
                Kembalikan ke Mode LAN Saja
            </button>
        </div>
        @endif
    </div>
    @endif

    <!-- MODAL: USER -->
    @if($showUserModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 backdrop-blur-sm p-4">
            <div class="w-full max-w-md glass-panel p-6 rounded-3xl relative max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between pb-4 mb-4 border-b border-white/10">
                    <h3 class="text-lg font-bold text-white">{{ $userForm['id'] ? 'Edit User' : 'User Baru' }}</h3>
                    <button wire:click="$set('showUserModal', false)" class="text-ink-400 hover:text-white">✕</button>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Nama *</label>
                        <input type="text" wire:model="userForm.name" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium" />
                        @error('userForm.name')
                            <p class="text-xs text-up-red font-medium mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Email *</label>
                        <input type="email" wire:model="userForm.email" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium" />
                        @error('userForm.email')
                            <p class="text-xs text-up-red font-medium mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Telepon</label>
                        <input type="text" wire:model="userForm.phone" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium" />
                        @error('userForm.phone')
                            <p class="text-xs text-up-red font-medium mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">{{ $userForm['id'] ? 'Password (kosongkan = tidak diubah)' : 'Password *' }}</label>
                        <input type="password" wire:model="userForm.password" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium" placeholder="Min 6 karakter" />
                        @error('userForm.password')
                            <p class="text-xs text-up-red font-medium mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Role *</label>
                        <select wire:model="userForm.role" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium">
                            @foreach($roles as $r)
                                <option value="{{ $r->name }}" class="bg-ink-900">{{ $r->name }}</option>
                            @endforeach
                        </select>
                        @error('userForm.role')
                            <p class="text-xs text-up-red font-medium mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="p-3 rounded-xl bg-white/[0.02] border border-white/5 space-y-2.5">
                        <label class="flex items-center gap-2 text-xs text-ink-200 font-semibold cursor-pointer">
                            <input type="checkbox" wire:model.live="userForm.buat_karyawan" class="accent-up-mint w-4 h-4 rounded" />
                            Hubungkan / Buat Profil Karyawan HR
                        </label>
                        @if(!empty($userForm['buat_karyawan']))
                            <div>
                                <label class="block text-[11px] font-semibold text-ink-400 mb-1">NIK Karyawan (opsional, auto-generate jika kosong)</label>
                                <input type="text" wire:model="userForm.nik_karyawan" placeholder="EMP-0001" class="w-full px-3 py-2 rounded-xl glass-input text-xs font-medium" />
                                @error('userForm.nik_karyawan')
                                    <p class="text-xs text-up-red font-medium mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        @endif
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Akses Cabang &amp; Cabang Utama</label>
                        <div class="space-y-2">
                            @foreach($cabangs as $c)
                                <div class="flex items-center justify-between p-2 rounded-xl bg-white/[0.02] border border-white/5">
                                    <label class="flex items-center gap-2 text-xs text-ink-200 cursor-pointer">
                                        <input type="checkbox" wire:model.live="userForm.cabang_ids" value="{{ $c->id }}" class="accent-up-mint w-4 h-4" />
                                        {{ $c->nama }}
                                    </label>
                                    @if(in_array($c->id, array_map('intval', $userForm['cabang_ids'] ?? [])))
                                        <label class="flex items-center gap-1.5 text-[11px] text-ink-400 cursor-pointer">
                                            <input type="radio" wire:model="userForm.cabang_default_id" value="{{ $c->id }}" name="user_default_cabang" class="accent-up-primary w-3.5 h-3.5" />
                                            Utama (Default)
                                        </label>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <label class="flex items-center gap-2 text-xs text-ink-300 cursor-pointer">
                        <input type="checkbox" wire:model="userForm.is_active" class="accent-up-mint w-4 h-4" />
                        Akun Aktif
                    </label>
                </div>

                <div class="flex gap-3 pt-4 border-t border-white/5 mt-5">
                    <button wire:click="$set('showUserModal', false)" class="flex-1 py-3 rounded-xl bg-white/5 text-ink-300 font-semibold text-xs cursor-pointer min-h-[44px]">Batal</button>
                    <button wire:click="saveUser" class="flex-1 py-3 rounded-xl bg-up-primary text-white font-bold text-xs cursor-pointer min-h-[44px]">Simpan User</button>
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL: CABANG -->
    @if($showCabangModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 backdrop-blur-sm p-4">
            <div class="w-full max-w-md glass-panel p-6 rounded-3xl relative">
                <div class="flex items-center justify-between pb-4 mb-4 border-b border-white/10">
                    <h3 class="text-lg font-bold text-white">{{ $cabangForm['id'] ? 'Edit Cabang' : 'Cabang Baru' }}</h3>
                    <button wire:click="$set('showCabangModal', false)" class="text-ink-400 hover:text-white">✕</button>
                </div>
                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Nama *</label>
                        <input type="text" wire:model="cabangForm.nama" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Kode *</label>
                        <input type="text" wire:model="cabangForm.kode" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-mono" placeholder="CBG-03" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Alamat</label>
                        <textarea wire:model="cabangForm.alamat" rows="2" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs"></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Telepon</label>
                        <input type="text" wire:model="cabangForm.telepon" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs" />
                    </div>
                    <div x-data="{
                            lat: @js($cabangForm['latitude'] ?? null),
                            lng: @js($cabangForm['longitude'] ?? null),
                            initMap() {
                                const el = this.$refs.cabangMap;
                                if (!el || !window.BremspaceMap) return;
                                window.BremspaceMap.pick(el, { lat: this.lat, lng: this.lng }, (lat, lng) => {
                                    this.lat = lat;
                                    this.lng = lng;
                                    $wire.set('cabangForm.latitude', lat.toFixed(7));
                                    $wire.set('cabangForm.longitude', lng.toFixed(7));
                                });
                            }
                         }"
                         x-init="$nextTick(() => initMap())">
                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Lokasi di Peta <span class="text-ink-400 font-normal">(klik peta untuk menentukan titik)</span></label>
                        <div x-ref="cabangMap" wire:ignore class="h-44 w-full rounded-xl overflow-hidden border border-white/10 bg-ink-900"></div>
                        <div class="grid grid-cols-2 gap-2 mt-2">
                            <div>
                                <input type="number" step="any" min="-90" max="90" wire:model="cabangForm.latitude" placeholder="Latitude"
                                       class="w-full px-3 py-2 rounded-xl glass-input text-xs font-mono" />
                            </div>
                            <div>
                                <input type="number" step="any" min="-180" max="180" wire:model="cabangForm.longitude" placeholder="Longitude"
                                       class="w-full px-3 py-2 rounded-xl glass-input text-xs font-mono" />
                            </div>
                        </div>
                        @error('cabangForm.latitude') <p class="text-[10px] text-up-red mt-1">{{ $message }}</p> @enderror
                        <p class="text-[10px] text-ink-400 mt-1">Kosongkan dua-duanya bila lokasi belum diketahui. Peta memakai OpenStreetMap.</p>
                    </div>
                </div>
                <div class="flex gap-3 pt-4 border-t border-white/5 mt-5">
                    <button wire:click="$set('showCabangModal', false)" class="flex-1 py-3 rounded-xl bg-white/5 text-ink-300 font-semibold text-xs cursor-pointer min-h-[44px]">Batal</button>
                    <button wire:click="saveCabang" class="flex-1 py-3 rounded-xl bg-up-primary text-white font-bold text-xs cursor-pointer min-h-[44px]">Simpan</button>
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL: GUDANG -->
    @if($showGudangModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 backdrop-blur-sm p-4">
            <div class="w-full max-w-md glass-panel p-6 rounded-3xl relative">
                <div class="flex items-center justify-between pb-4 mb-4 border-b border-white/10">
                    <h3 class="text-lg font-bold text-white">{{ $gudangForm['id'] ? 'Edit Gudang' : 'Gudang Baru' }}</h3>
                    <button wire:click="$set('showGudangModal', false)" class="text-ink-400 hover:text-white">✕</button>
                </div>
                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Cabang *</label>
                        <select wire:model="gudangForm.cabang_id" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium">
                            <option value="" class="bg-ink-900">Pilih Cabang...</option>
                            @foreach($cabangs as $c)
                                <option value="{{ $c->id }}" class="bg-ink-900">{{ $c->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Nama *</label>
                        <input type="text" wire:model="gudangForm.nama" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Kode *</label>
                        <input type="text" wire:model="gudangForm.kode" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-mono" placeholder="GDG-04" />
                    </div>
                    <div class="pt-2 border-t border-white/5 space-y-2">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" wire:model="gudangForm.is_default" class="rounded bg-white/5 border-white/10 text-up-primary focus:ring-0" />
                            <span class="text-xs text-ink-200">Gudang Default Cabang (Penampung Stok Fallback)</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" wire:model="gudangForm.is_active" class="rounded bg-white/5 border-white/10 text-up-primary focus:ring-0" />
                            <span class="text-xs text-ink-200">Status Aktif</span>
                        </label>
                    </div>
                </div>
                <div class="flex gap-3 pt-4 border-t border-white/5 mt-5">
                    <button wire:click="$set('showGudangModal', false)" class="flex-1 py-3 rounded-xl bg-white/5 text-ink-300 font-semibold text-xs cursor-pointer min-h-[44px]">Batal</button>
                    <button wire:click="saveGudang" class="flex-1 py-3 rounded-xl bg-up-primary text-white font-bold text-xs cursor-pointer min-h-[44px]">Simpan</button>
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL: RAK -->
    @if($showRakModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 backdrop-blur-sm p-4">
            <div class="w-full max-w-md glass-panel p-6 rounded-3xl relative">
                <div class="flex items-center justify-between pb-4 mb-4 border-b border-white/10">
                    <h3 class="text-lg font-bold text-white">{{ $rakForm['id'] ? 'Edit Rak' : 'Rak Baru' }}</h3>
                    <button wire:click="$set('showRakModal', false)" class="text-ink-400 hover:text-white">✕</button>
                </div>
                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Gudang *</label>
                        <select wire:model="rakForm.gudang_id" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium">
                            <option value="" class="bg-ink-900">Pilih Gudang...</option>
                            @foreach($gudangs as $g)
                                <option value="{{ $g->id }}" class="bg-ink-900">{{ $g->nama }} ({{ $g->cabang?->nama ?? 'Cabang -' }})</option>
                            @endforeach
                        </select>
                        @error('rakForm.gudang_id') <span class="text-[10px] text-up-red">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Nama Rak *</label>
                        <input type="text" wire:model="rakForm.nama" placeholder="misal: Rak Sparepart LCD A1" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium" />
                        @error('rakForm.nama') <span class="text-[10px] text-up-red">{{ $message }}</span> @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-ink-300 mb-1.5">Kode Rak *</label>
                            <input type="text" wire:model="rakForm.kode" placeholder="misal: RAK-A1" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-mono uppercase" />
                            @error('rakForm.kode') <span class="text-[10px] text-up-red">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-300 mb-1.5">Zona / Baris</label>
                            <input type="text" wire:model="rakForm.zona" placeholder="misal: Zona A" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium" />
                            @error('rakForm.zona') <span class="text-[10px] text-up-red">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>
                <div class="flex gap-3 pt-4 border-t border-white/5 mt-5">
                    <button wire:click="$set('showRakModal', false)" class="flex-1 py-3 rounded-xl bg-white/5 text-ink-300 font-semibold text-xs cursor-pointer min-h-[44px]">Batal</button>
                    <button wire:click="saveRak" class="flex-1 py-3 rounded-xl bg-up-primary text-white font-bold text-xs cursor-pointer min-h-[44px]">Simpan</button>
                </div>
            </div>
        </div>
    @endif

    <!-- [T-16] MODAL: JENIS SERVIS -->
    @if($showJenisServisModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 backdrop-blur-sm p-4">
            <div class="w-full max-w-md glass-panel p-6 rounded-3xl relative">
                <div class="flex items-center justify-between pb-4 mb-4 border-b border-white/10">
                    <h3 class="text-lg font-bold text-white">{{ $jenisServisForm['id'] ? 'Edit Jenis Servis' : 'Jenis Servis Baru' }}</h3>
                    <button wire:click="$set('showJenisServisModal', false)" class="text-ink-400 hover:text-white">✕</button>
                </div>

                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Nama *</label>
                        <input type="text" wire:model="jenisServisForm.nama" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium" />
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-ink-300 mb-1.5">Kode *</label>
                            <input type="text" wire:model="jenisServisForm.kode" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-mono" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-300 mb-1.5">Kategori</label>
                            <select wire:model="jenisServisForm.kategori" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs">
                                <option value="hardware" class="bg-ink-900">Hardware</option>
                                <option value="software" class="bg-ink-900">Software</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-ink-300 mb-1.5">Estimasi Durasi (menit)</label>
                            <input type="number" wire:model="jenisServisForm.estimasi_durasi" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-300 mb-1.5">Durasi Garansi (hari)</label>
                            <input type="number" wire:model="jenisServisForm.durasi_garansi_hari" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs" />
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Tarif Biaya Jasa Standar (Rp)</label>
                        <input type="text" inputmode="numeric" x-format-number wire:model="jenisServisForm.biaya_jasa" placeholder="0" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-bold tabular-nums" />
                        <p class="text-[10px] text-ink-400 mt-1">Tarif acuan otomatis saat memilih jasa ini pada estimasi servis.</p>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <label class="flex items-center gap-2 text-xs text-ink-300 cursor-pointer">
                            <input type="checkbox" wire:model="jenisServisForm.butuh_part" class="accent-up-mint w-4 h-4" /> Butuh part
                        </label>
                        <label class="flex items-center gap-2 text-xs text-ink-300 cursor-pointer">
                            <input type="checkbox" wire:model="jenisServisForm.is_part_original" class="accent-up-accent w-4 h-4" /> Part original
                        </label>
                    </div>
                </div>

                <div class="flex gap-3 pt-4 border-t border-white/5 mt-5">
                    <button wire:click="$set('showJenisServisModal', false)" class="flex-1 py-3 rounded-xl bg-white/5 text-ink-300 font-semibold text-xs cursor-pointer min-h-[44px]">Batal</button>
                    <button wire:click="simpanJenisServis" class="flex-1 py-3 rounded-xl bg-up-primary text-white font-bold text-xs cursor-pointer min-h-[44px]">Simpan</button>
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL: KATEGORI PRODUK -->
    @if($showKategoriModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 backdrop-blur-sm p-4">
            <div class="w-full max-w-md glass-panel p-6 rounded-3xl relative">
                <div class="flex items-center justify-between pb-4 mb-4 border-b border-white/10">
                    <h3 class="text-base font-bold text-white">{{ $kategoriForm['id'] ? 'Edit Kategori Produk' : 'Kategori Produk Baru' }}</h3>
                    <button wire:click="$set('showKategoriModal', false)" class="text-ink-400 hover:text-white">✕</button>
                </div>
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Nama Kategori *</label>
                        <input type="text" wire:model="kategoriForm.nama" placeholder="cth: Layar & LCD, Baterai..." class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium" />
                        @error('kategoriForm.nama') <span class="text-up-red text-[10px] mt-1">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Kategori Induk (Parent)</label>
                        <select wire:model="kategoriForm.parent_id" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium">
                            <option value="" class="bg-ink-900">— Jadikan Kategori Utama (Tanpa Induk) —</option>
                            @foreach($kategoriParentOptions as $p)
                                @if(!$kategoriForm['id'] || $p->id != $kategoriForm['id'])
                                    @php $pDepth = $p->tree_depth ?? $p->depth ?? 0; @endphp
                                    <option value="{{ $p->id }}" class="bg-ink-900 {{ $pDepth === 0 ? 'font-bold text-white' : 'text-ink-200' }}">
                                        @if($pDepth === 1)
                                            &nbsp;&nbsp;↳ {{ $p->nama }} (Sub dari {{ $p->parent?->nama }})
                                        @else
                                            📁 {{ $p->nama }}
                                        @endif
                                    </option>
                                @endif
                            @endforeach
                        </select>
                        <p class="text-[10px] text-ink-500 mt-1">Pilih kategori induk untuk membuat Sub Kategori atau Sub-sub Kategori (maksimal 3 tahap).</p>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-ink-300 mb-1.5">Icon / Emoji</label>
                            <input type="text" wire:model="kategoriForm.icon" placeholder="📱 / 🔋 / 🔌" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-300 mb-1.5">Urutan Tampil</label>
                            <input type="number" wire:model="kategoriForm.urutan" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs tabular-nums" />
                        </div>
                    </div>
                    <div>
                        <label class="flex items-center gap-2 text-xs text-ink-300 cursor-pointer pt-1">
                            <input type="checkbox" wire:model="kategoriForm.is_active" class="accent-up-mint w-4 h-4" /> Kategori Aktif
                        </label>
                    </div>
                </div>
                <div class="flex gap-3 pt-4 border-t border-white/5 mt-5">
                    <button wire:click="$set('showKategoriModal', false)" class="flex-1 py-3 rounded-xl bg-white/5 text-ink-300 font-semibold text-xs cursor-pointer">Batal</button>
                    <button wire:click="simpanKategori" class="flex-1 py-3 rounded-xl bg-up-primary text-white font-bold text-xs cursor-pointer">Simpan Kategori</button>
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL: BRAND PART -->
    @if($showBrandModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 backdrop-blur-sm p-4">
            <div class="w-full max-w-md glass-panel p-6 rounded-3xl relative">
                <div class="flex items-center justify-between pb-4 mb-4 border-b border-white/10">
                    <h3 class="text-base font-bold text-white">{{ $brandForm['id'] ? 'Edit Brand Part' : 'Brand Part Baru' }}</h3>
                    <button wire:click="$set('showBrandModal', false)" class="text-ink-400 hover:text-white">✕</button>
                </div>
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Nama Brand Part *</label>
                        <input type="text" wire:model="brandForm.nama" placeholder="cth: Olike, Hippo, Vizz, Shinetsu, Original Equipment..." class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium" />
                        @error('brandForm.nama') <span class="text-up-red text-[10px] mt-1">{{ $message }}</span> @enderror
                        <p class="text-[10px] text-ink-400 mt-1">Merek pabrikan suku cadang/sparepart. Untuk merek HP (Apple, Samsung, dll) dikelola di tab Tipe HP.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Keterangan (Opsional)</label>
                        <textarea wire:model="brandForm.keterangan" rows="2" placeholder="cth: Distributor resmi baterai & kabel garansi 6 bulan" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs"></textarea>
                    </div>
                    <div>
                        <label class="flex items-center gap-2 text-xs text-ink-300 cursor-pointer pt-1">
                            <input type="checkbox" wire:model="brandForm.is_active" class="accent-up-mint w-4 h-4" /> Brand Part Aktif
                        </label>
                    </div>
                </div>
                <div class="flex gap-3 pt-4 border-t border-white/5 mt-5">
                    <button wire:click="$set('showBrandModal', false)" class="flex-1 py-3 rounded-xl bg-white/5 text-ink-300 font-semibold text-xs cursor-pointer">Batal</button>
                    <button wire:click="simpanBrand" class="flex-1 py-3 rounded-xl bg-up-primary text-white font-bold text-xs cursor-pointer">Simpan Brand Part</button>
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL: KUALITAS PRODUK -->
    @if($showKualitasModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 backdrop-blur-sm p-4">
            <div class="w-full max-w-md glass-panel p-6 rounded-3xl relative">
                <div class="flex items-center justify-between pb-4 mb-4 border-b border-white/10">
                    <h3 class="text-base font-bold text-white">{{ $kualitasForm['id'] ? 'Edit Tingkat Kualitas' : 'Tingkat Kualitas Baru' }}</h3>
                    <button wire:click="$set('showKualitasModal', false)" class="text-ink-400 hover:text-white">✕</button>
                </div>
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Nama Tingkat Kualitas *</label>
                        <input type="text" wire:model="kualitasForm.nama" placeholder="cth: Original Pabrik, Grade A+, Disassembled..." class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium" />
                        @error('kualitasForm.nama') <span class="text-up-red text-[10px] mt-1">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Brand Part Induk (Opsional / Universal)</label>
                        <select wire:model="kualitasForm.brand_id" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium bg-ink-900 text-white">
                            <option value="">— Universal (Dapat Digunakan Semua Brand Part) —</option>
                            @foreach($brandList as $b)
                                <option value="{{ $b->id }}">{{ $b->nama }} (Eksklusif {{ $b->nama }})</option>
                            @endforeach
                        </select>
                        <p class="text-[10px] text-ink-500 mt-1">Pilih brand jika grade ini eksklusif milik brand tertentu (cth: Crown Diamond, OG Pro). Kosongkan jika kualitas berlaku universal.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Keterangan / Standar Mutu</label>
                        <textarea wire:model="kualitasForm.keterangan" rows="2" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs"></textarea>
                    </div>
                    <div>
                        <label class="flex items-center gap-2 text-xs text-ink-300 cursor-pointer pt-1">
                            <input type="checkbox" wire:model="kualitasForm.is_active" class="accent-up-mint w-4 h-4" /> Kualitas Aktif
                        </label>
                    </div>
                </div>
                <div class="flex gap-3 pt-4 border-t border-white/5 mt-5">
                    <button wire:click="$set('showKualitasModal', false)" class="flex-1 py-3 rounded-xl bg-white/5 text-ink-300 font-semibold text-xs cursor-pointer">Batal</button>
                    <button wire:click="simpanKualitas" class="flex-1 py-3 rounded-xl bg-up-primary text-white font-bold text-xs cursor-pointer">Simpan Kualitas</button>
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL: SATUAN UNIT -->
    @if($showSatuanModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 backdrop-blur-sm p-4">
            <div class="w-full max-w-md glass-panel p-6 rounded-3xl relative">
                <div class="flex items-center justify-between pb-4 mb-4 border-b border-white/10">
                    <h3 class="text-base font-bold text-white">{{ $satuanForm['id'] ? 'Edit Satuan Unit' : 'Satuan Unit Baru' }}</h3>
                    <button wire:click="$set('showSatuanModal', false)" class="text-ink-400 hover:text-white">✕</button>
                </div>
                <div class="space-y-3">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-ink-300 mb-1.5">Kode Satuan *</label>
                            <input type="text" wire:model="satuanForm.kode" placeholder="pcs, roll, set, box" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-mono font-bold" />
                            @error('satuanForm.kode') <span class="text-up-red text-[10px] mt-1">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink-300 mb-1.5">Nama Satuan *</label>
                            <input type="text" wire:model="satuanForm.nama" placeholder="Pieces, Roll, Set, Box" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium" />
                            @error('satuanForm.nama') <span class="text-up-red text-[10px] mt-1">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    <div>
                        <label class="flex items-center gap-2 text-xs text-ink-300 cursor-pointer pt-1">
                            <input type="checkbox" wire:model="satuanForm.is_active" class="accent-up-mint w-4 h-4" /> Satuan Aktif
                        </label>
                    </div>
                </div>
                <div class="flex gap-3 pt-4 border-t border-white/5 mt-5">
                    <button wire:click="$set('showSatuanModal', false)" class="flex-1 py-3 rounded-xl bg-white/5 text-ink-300 font-semibold text-xs cursor-pointer">Batal</button>
                    <button wire:click="simpanSatuan" class="flex-1 py-3 rounded-xl bg-up-primary text-white font-bold text-xs cursor-pointer">Simpan Satuan</button>
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL: KONDISI PRODUK -->
    @if($showKondisiModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 backdrop-blur-sm p-4">
            <div class="w-full max-w-md glass-panel p-6 rounded-3xl relative">
                <div class="flex items-center justify-between pb-4 mb-4 border-b border-white/10">
                    <h3 class="text-base font-bold text-white">{{ $kondisiForm['is_edit'] ? 'Edit Kondisi Produk' : 'Kondisi Produk Baru (Gaya SID Retail Pro)' }}</h3>
                    <button wire:click="$set('showKondisiModal', false)" class="text-ink-400 hover:text-white">✕</button>
                </div>
                <div class="space-y-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Nama Label Kondisi *</label>
                        <input type="text" wire:model="kondisiForm.nama" placeholder="cth: Baru, OEM, Copotan Original, Rusak Kanibal..." class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium" />
                        @error('kondisiForm.nama') <span class="text-up-red text-[10px] mt-1">{{ $message }}</span> @enderror
                    </div>

                    <!-- Indikator Warna Visual Gaya SID Retail Pro -->
                    <div class="p-3 rounded-2xl bg-white/[0.03] border border-white/10 space-y-2">
                        <label class="block text-xs font-semibold text-white">Warna Indikator Visual (SID Retail Pro)</label>
                        <div class="grid grid-cols-4 gap-2">
                            @foreach([
                                'emerald' => ['nama' => 'Hijau', 'hex' => '#10b981'],
                                'blue' => ['nama' => 'Biru', 'hex' => '#3b82f6'],
                                'cyan' => ['nama' => 'Cyan', 'hex' => '#06b6d4'],
                                'amber' => ['nama' => 'Amber', 'hex' => '#f59e0b'],
                                'rose' => ['nama' => 'Merah', 'hex' => '#ef4444'],
                                'purple' => ['nama' => 'Ungu', 'hex' => '#a855f7'],
                                'slate' => ['nama' => 'Abu-abu', 'hex' => '#64748b'],
                            ] as $wKey => $wVal)
                                <button
                                    type="button"
                                    wire:click="$set('kondisiForm.warna', '{{ $wKey }}')"
                                    class="p-1.5 rounded-xl border flex flex-col items-center gap-1 transition cursor-pointer {{ ($kondisiForm['warna'] ?? 'emerald') === $wKey ? 'bg-white/15 border-white ring-2 ring-white/30' : 'bg-white/5 border-white/10 hover:bg-white/10' }}"
                                >
                                    <span class="w-4 h-4 rounded-full shadow-sm" style="background-color: {{ $wVal['hex'] }}"></span>
                                    <span class="text-[10px] font-medium text-ink-300">{{ $wVal['nama'] }}</span>
                                </button>
                            @endforeach
                        </div>

                        <!-- Live Preview Badge -->
                        <div class="pt-2 border-t border-white/5 flex items-center justify-between">
                            <span class="text-[11px] text-ink-400">Preview Tampilan Badge:</span>
                            @php
                                $prevWarna = $kondisiForm['warna'] ?? 'emerald';
                                $prevHex = match($prevWarna) {
                                    'emerald' => '#10b981',
                                    'blue' => '#3b82f6',
                                    'cyan' => '#06b6d4',
                                    'amber' => '#f59e0b',
                                    'rose' => '#ef4444',
                                    'purple' => '#a855f7',
                                    default => '#64748b',
                                };
                                $prevClasses = match($prevWarna) {
                                    'emerald' => 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',
                                    'blue' => 'bg-blue-500/15 text-blue-300 border-blue-500/30',
                                    'cyan' => 'bg-cyan-500/15 text-cyan-300 border-cyan-500/30',
                                    'amber' => 'bg-amber-500/15 text-amber-300 border-amber-500/30',
                                    'rose' => 'bg-rose-500/15 text-rose-300 border-rose-500/30',
                                    'purple' => 'bg-purple-500/15 text-purple-300 border-purple-500/30',
                                    default => 'bg-slate-500/15 text-slate-300 border-slate-500/30',
                                };
                            @endphp
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $prevClasses }}">
                                <span class="w-2 h-2 rounded-full inline-block shadow-sm" style="background-color: {{ $prevHex }}"></span>
                                <span>{{ $kondisiForm['nama'] ?: 'Label Kondisi' }}</span>
                            </span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Deskripsi / Keterangan Kondisi</label>
                        <input type="text" wire:model="kondisiForm.keterangan" placeholder="cth: Segel Pabrik / Fresh Stock, Part Pihak Ketiga Berkualitas..." class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium" />
                    </div>

                    @if(!$kondisiForm['is_edit'])
                        <div>
                            <label class="block text-xs font-semibold text-ink-300 mb-1.5">Kode Internal (Opsional, auto slug)</label>
                            <input type="text" wire:model="kondisiForm.kode" placeholder="cth: bekas_grade_a" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-mono" />
                        </div>
                    @else
                        <div>
                            <label class="block text-xs font-semibold text-ink-300 mb-1.5">Kode Internal</label>
                            <input type="text" value="{{ $kondisiForm['kode'] }}" disabled class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-mono opacity-50 cursor-not-allowed" />
                        </div>
                    @endif

                    <div>
                        <label class="flex items-center gap-2 text-xs text-ink-300 cursor-pointer pt-1">
                            <input type="checkbox" wire:model="kondisiForm.is_active" class="accent-up-mint w-4 h-4" /> Kondisi Aktif
                        </label>
                    </div>
                </div>
                <div class="flex gap-3 pt-4 border-t border-white/5 mt-5">
                    <button wire:click="$set('showKondisiModal', false)" class="flex-1 py-3 rounded-xl bg-white/5 text-ink-300 font-semibold text-xs cursor-pointer">Batal</button>
                    <button wire:click="simpanKondisi" class="flex-1 py-3 rounded-xl bg-up-primary text-white font-bold text-xs cursor-pointer">Simpan Kondisi</button>
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL: TIPE HP -->
    @if($showTipeHpModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 backdrop-blur-sm p-4">
            <div class="w-full max-w-md glass-panel p-6 rounded-3xl relative">
                <div class="flex items-center justify-between pb-4 mb-4 border-b border-white/10">
                    <h3 class="text-base font-bold text-white flex items-center gap-2">
                        <span>📱</span>
                        <span>{{ $tipeHpForm['id'] ? 'Edit Tipe HP' : 'Tipe HP Baru' }}</span>
                    </h3>
                    <button wire:click="$set('showTipeHpModal', false)" class="text-ink-400 hover:text-white">✕</button>
                </div>
                <div class="space-y-3.5">
                    <!-- 1. Merek Smartphone: Dropdown list yang ada + input baru jika belum ada -->
                    <div class="p-3.5 rounded-2xl bg-white/[0.03] border border-white/10 space-y-2">
                        <div class="flex items-center justify-between">
                            <label class="block text-xs font-semibold text-white">1. Merek Smartphone *</label>
                            <span class="text-[10px] text-ink-400">Pilih dari list atau ketik baru</span>
                        </div>
                        <div>
                            <select wire:model.live="tipeHpSelectedMerk" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium">
                                <option value="" class="bg-ink-900">— Pilih Merek yang Sudah Ada ({{ count($merekHpOptions) }} merek) —</option>
                                @foreach($merekHpOptions as $m)
                                    <option value="{{ $m }}" class="bg-ink-900">{{ $m }}</option>
                                @endforeach
                                <option value="__custom__" class="bg-ink-900 text-up-mint font-semibold">+ Merek Baru Lainnya (Ketik Baru)...</option>
                            </select>
                        </div>

                        <!-- Kolom Ketik Merek Baru jika belum ada -->
                        @if($tipeHpSelectedMerk === '__custom__' || empty($tipeHpSelectedMerk))
                            <div class="mt-1.5 pt-2 border-t border-white/5 space-y-1">
                                <label class="block text-[11px] text-ink-300">
                                    {{ empty($tipeHpSelectedMerk) ? 'Atau ketik Merek HP baru jika belum ada di atas:' : 'Ketik Merek HP Baru *:' }}
                                </label>
                                <input
                                    type="text"
                                    wire:model="tipeHpForm.merk"
                                    placeholder="cth: Infinix, Tecno, Google Pixel..."
                                    class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium"
                                />
                            </div>
                        @else
                            <div class="flex items-center justify-between text-[11px] text-ink-300 px-1 pt-0.5">
                                <span>Merek aktif: <strong class="text-white">{{ $tipeHpForm['merk'] }}</strong></span>
                                <button type="button" wire:click="$set('tipeHpSelectedMerk', '__custom__')" class="text-up-mint hover:underline text-[10px] cursor-pointer">+ Ketik Merek Baru</button>
                            </div>
                        @endif
                        @error('tipeHpForm.merk') <span class="text-up-red text-[10px] block mt-1">{{ $message }}</span> @enderror
                    </div>

                    <!-- 2. Tipe / Model HP: Dropdown list yang ada + input baru jika belum ada -->
                    <div class="p-3.5 rounded-2xl bg-white/[0.03] border border-white/10 space-y-2">
                        <div class="flex items-center justify-between">
                            <label class="block text-xs font-semibold text-white">2. Model / Seri HP *</label>
                            @if(!empty($existingModelsForSelectedMerk))
                                <span class="text-[10px] text-ink-400">{{ count($existingModelsForSelectedMerk) }} model terdaftar</span>
                            @endif
                        </div>

                        <!-- Dropdown Model yang Sudah Ada untuk Merek ini -->
                        @if(!empty($existingModelsForSelectedMerk))
                            <div>
                                <select wire:model.live="tipeHpSelectedModel" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium">
                                    <option value="" class="bg-ink-900">— Pilih Model {{ $tipeHpForm['merk'] ?? '' }} yang Sudah Ada —</option>
                                    @foreach($existingModelsForSelectedMerk as $mod)
                                        <option value="{{ $mod }}" class="bg-ink-900">{{ $mod }}</option>
                                    @endforeach
                                    <option value="__custom__" class="bg-ink-900 text-up-mint font-semibold">+ Model Baru Lainnya (Ketik Baru)...</option>
                                </select>
                            </div>
                        @endif

                        <!-- Kolom Ketik Model Baru jika belum ada di list -->
                        @if(empty($existingModelsForSelectedMerk) || $tipeHpSelectedModel === '__custom__' || empty($tipeHpSelectedModel))
                            <div class="{{ !empty($existingModelsForSelectedMerk) ? 'mt-1.5 pt-2 border-t border-white/5 space-y-1' : 'space-y-1' }}">
                                @if(!empty($existingModelsForSelectedMerk))
                                    <label class="block text-[11px] text-ink-300">
                                        {{ empty($tipeHpSelectedModel) ? 'Atau ketik Model HP baru jika belum ada di atas:' : 'Ketik Model / Seri HP Baru *:' }}
                                    </label>
                                @else
                                    <label class="block text-[11px] text-ink-300">Ketik Model / Seri HP Baru *:</label>
                                @endif
                                <input
                                    type="text"
                                    wire:model="tipeHpForm.model"
                                    placeholder="cth: iPhone 13 Pro, Redmi Note 11, A15s..."
                                    class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium"
                                />
                            </div>
                        @else
                            <div class="flex items-center justify-between text-[11px] text-ink-300 px-1 pt-0.5">
                                <span>Model aktif: <strong class="text-white">{{ $tipeHpForm['model'] }}</strong></span>
                                <button type="button" wire:click="$set('tipeHpSelectedModel', '__custom__')" class="text-up-mint hover:underline text-[10px] cursor-pointer">+ Ketik Model Baru</button>
                            </div>
                        @endif
                        @error('tipeHpForm.model') <span class="text-up-red text-[10px] block mt-1">{{ $message }}</span> @enderror
                    </div>

                    <!-- 3. Kode Produk (Opsional, cth: A3287, A2221) -->
                    <div>
                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">
                            Kode Produk / Part No. HP (Opsional)
                        </label>
                        <input
                            type="text"
                            wire:model="tipeHpForm.kode_produk"
                            placeholder="cth: A3287, A2221, SM-G998B (jika tipe sama tapi beda varian regional/kode)"
                            class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium font-mono"
                        />
                        <p class="text-[10px] text-ink-500 mt-1">Gunakan bila tipe HP memiliki varian kode fisik berbeda (cth: iPhone 16 dengan kode A3287).</p>
                        @error('tipeHpForm.kode_produk') <span class="text-up-red text-[10px] block mt-1">{{ $message }}</span> @enderror
                    </div>

                    <!-- 4. Nama Lengkap (Opsional) -->
                    <div>
                        <label class="block text-xs font-semibold text-ink-300 mb-1.5">Nama Lengkap Tampilan (Opsional)</label>
                        <input type="text" wire:model="tipeHpForm.nama" placeholder="Otomatis diisi: [Merk] [Model] ([Kode Produk]) jika kosong" class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium" />
                        <p class="text-[10px] text-ink-500 mt-1">Otomatis gabungan: "{{ trim(($tipeHpForm['merk'] ?? '') . ' ' . ($tipeHpForm['model'] ?? '') . (!empty($tipeHpForm['kode_produk']) ? ' (' . $tipeHpForm['kode_produk'] . ')' : '')) }}" jika dikosongkan.</p>
                    </div>

                    <div>
                        <label class="flex items-center gap-2 text-xs text-ink-300 cursor-pointer pt-1">
                            <input type="checkbox" wire:model="tipeHpForm.is_active" class="accent-up-mint w-4 h-4" /> Tipe HP Aktif
                        </label>
                    </div>
                </div>
                <div class="flex gap-3 pt-4 border-t border-white/5 mt-5">
                    <button wire:click="$set('showTipeHpModal', false)" class="flex-1 py-3 rounded-xl bg-white/5 text-ink-300 font-semibold text-xs cursor-pointer">Batal</button>
                    <button wire:click="simpanTipeHp" class="flex-1 py-3 rounded-xl bg-up-primary text-white font-bold text-xs cursor-pointer">Simpan Tipe HP</button>
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL: MASTER MERK HP -->
    @if($showMerkHpModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 backdrop-blur-sm p-4">
            <div class="w-full max-w-sm glass-panel p-6 rounded-3xl relative">
                <div class="flex items-center justify-between pb-4 mb-4 border-b border-white/10">
                    <h3 class="text-base font-bold text-white flex items-center gap-2">
                        <span>📱</span>
                        <span>{{ !empty($merkHpForm['old_merk']) ? 'Ubah Nama Merk HP' : 'Tambah Merk HP Baru' }}</span>
                    </h3>
                    <button wire:click="$set('showMerkHpModal', false)" class="text-ink-400 hover:text-white cursor-pointer">✕</button>
                </div>
                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-white mb-1.5">Nama Merk HP / Brand Smartphone *</label>
                        <input
                            type="text"
                            wire:model="merkHpForm.merk"
                            placeholder="cth: Apple, Samsung, Xiaomi, Infinix..."
                            class="w-full px-3 py-2.5 rounded-xl glass-input text-xs font-medium text-white"
                            autofocus
                        />
                        @error('merkHpForm.merk') <span class="text-up-red text-[10px] block mt-1">{{ $message }}</span> @enderror
                        @if(!empty($merkHpForm['old_merk']))
                            <p class="text-[10px] text-ink-400 mt-1.5">Mengubah nama merk akan otomatis memperbarui seluruh tipe/model HP terkait merk "{{ $merkHpForm['old_merk'] }}".</p>
                        @endif
                    </div>
                </div>
                <div class="flex gap-3 pt-4 border-t border-white/5 mt-5">
                    <button wire:click="$set('showMerkHpModal', false)" class="flex-1 py-2.5 rounded-xl bg-white/5 text-ink-300 font-semibold text-xs cursor-pointer">Batal</button>
                    <button wire:click="simpanMerkHp" class="flex-1 py-2.5 rounded-xl bg-up-primary text-white font-bold text-xs cursor-pointer">Simpan Merk</button>
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL: BATCH EDIT MASTER ATRIBUT -->
    @if($showBatchEditModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 backdrop-blur-sm p-3 sm:p-4">
            <div class="w-full max-w-md max-h-[90vh] flex flex-col glass-panel p-4 sm:p-6 rounded-3xl relative overflow-hidden">
                <div class="flex items-center justify-between pb-3 mb-3 sm:pb-4 sm:mb-4 border-b border-white/10 flex-shrink-0">
                    <h3 class="text-sm sm:text-base font-bold text-white flex items-center gap-2">
                        <span>✏️</span>
                        <span>Batch Edit Master Atribut ({{ strtoupper($masterProdukSubTab) }})</span>
                    </h3>
                    <button wire:click="$set('showBatchEditModal', false)" class="w-8 h-8 flex items-center justify-center rounded-xl bg-white/5 hover:bg-white/10 text-ink-400 hover:text-white cursor-pointer transition">✕</button>
                </div>

                <div class="space-y-4 overflow-y-auto pr-1 flex-1">
                    <p class="text-xs text-ink-300">
                        Pilih opsi perubahan yang ingin diterapkan ke semua item terpilih secara massal:
                    </p>

                    <!-- 1. Ubah Status Aktif/Nonaktif -->
                    <div class="p-3.5 rounded-2xl bg-white/[0.03] border border-white/10 space-y-2.5">
                        <label class="flex items-center gap-2 text-xs font-semibold text-white cursor-pointer select-none">
                            <input type="checkbox" wire:model.live="batchEditForm.ubah_status" class="w-4.5 h-4.5 rounded border border-white/20 bg-ink-900 text-up-primary accent-up-primary focus:ring-up-primary/40 cursor-pointer inline-block align-middle transition-transform active:scale-90" />
                            <span>Ubah Status Aktif / Nonaktif</span>
                        </label>
                        @if($batchEditForm['ubah_status'])
                            <div class="pl-6 pt-1 flex items-center gap-4">
                                <label class="flex items-center gap-2 text-xs text-ink-200 cursor-pointer select-none">
                                    <input type="radio" wire:model="batchEditForm.status" value="1" class="w-4 h-4 accent-up-mint cursor-pointer" />
                                    <span class="text-up-mint font-semibold">Aktif</span>
                                </label>
                                <label class="flex items-center gap-2 text-xs text-ink-200 cursor-pointer select-none">
                                    <input type="radio" wire:model="batchEditForm.status" value="0" class="w-4 h-4 accent-up-red cursor-pointer" />
                                    <span class="text-ink-400 font-semibold">Nonaktif</span>
                                </label>
                            </div>
                        @endif
                    </div>

                    <!-- 2. Kategori: Ubah Kategori Induk -->
                    @if($masterProdukSubTab === 'kategori')
                        <div class="p-3.5 rounded-2xl bg-white/[0.03] border border-white/10 space-y-2.5">
                            <label class="flex items-center gap-2 text-xs font-semibold text-white cursor-pointer select-none">
                                <input type="checkbox" wire:model.live="batchEditForm.ubah_parent" class="w-4.5 h-4.5 rounded border border-white/20 bg-ink-900 text-up-primary accent-up-primary focus:ring-up-primary/40 cursor-pointer inline-block align-middle transition-transform active:scale-90" />
                                <span>Pindahkan Kategori Induk</span>
                            </label>
                            @if($batchEditForm['ubah_parent'])
                                <div class="pl-6 pt-1">
                                    <select wire:model="batchEditForm.parent_id" class="w-full px-3 py-2 rounded-xl glass-input text-xs font-medium">
                                        <option value="" class="bg-ink-900">— Jadikan Kategori Utama (Tanpa Induk) —</option>
                                        @foreach($kategoriList as $kp)
                                            @if(!$kp->parent_id)
                                                <option value="{{ $kp->id }}" class="bg-ink-900">{{ $kp->nama }}</option>
                                            @endif
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                        </div>
                    @endif

                    <!-- 3. Kualitas: Ubah Brand Part Induk -->
                    @if($masterProdukSubTab === 'kualitas')
                        <div class="p-3.5 rounded-2xl bg-white/[0.03] border border-white/10 space-y-2.5">
                            <label class="flex items-center gap-2 text-xs font-semibold text-white cursor-pointer select-none">
                                <input type="checkbox" wire:model.live="batchEditForm.ubah_brand" class="w-4.5 h-4.5 rounded border border-white/20 bg-ink-900 text-up-primary accent-up-primary focus:ring-up-primary/40 cursor-pointer inline-block align-middle transition-transform active:scale-90" />
                                <span>Ubah Brand Part Induk</span>
                            </label>
                            @if($batchEditForm['ubah_brand'])
                                <div class="pl-6 pt-1">
                                    <select wire:model="batchEditForm.brand_id" class="w-full px-3 py-2 rounded-xl glass-input text-xs font-medium">
                                        <option value="" class="bg-ink-900">— Universal (Semua Brand) —</option>
                                        @foreach($brandList as $bp)
                                            <option value="{{ $bp->id }}" class="bg-ink-900">{{ $bp->nama }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                        </div>
                    @endif

                    <!-- 4. Tipe HP: Ubah Merek HP -->
                    @if($masterProdukSubTab === 'tipe_hp')
                        <div class="p-3.5 rounded-2xl bg-white/[0.03] border border-white/10 space-y-2.5">
                            <label class="flex items-center gap-2 text-xs font-semibold text-white cursor-pointer select-none">
                                <input type="checkbox" wire:model.live="batchEditForm.ubah_merk" class="w-4.5 h-4.5 rounded border border-white/20 bg-ink-900 text-up-primary accent-up-primary focus:ring-up-primary/40 cursor-pointer inline-block align-middle transition-transform active:scale-90" />
                                <span>Ubah Merek Perangkat Smartphone</span>
                            </label>
                            @if($batchEditForm['ubah_merk'])
                                <div class="pl-6 pt-1 space-y-2">
                                    <select wire:model="batchEditForm.merk" class="w-full px-3 py-2 rounded-xl glass-input text-xs font-medium">
                                        <option value="" class="bg-ink-900">— Pilih Merek —</option>
                                        @foreach($merekHpOptions as $m)
                                            <option value="{{ $m }}" class="bg-ink-900">{{ $m }}</option>
                                        @endforeach
                                    </select>
                                    <input type="text" wire:model="batchEditForm.merk" placeholder="Atau ketik merek baru..." class="w-full px-3 py-2 rounded-xl glass-input text-xs font-medium" />
                                </div>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="flex gap-2.5 sm:gap-3 pt-3 sm:pt-4 border-t border-white/5 mt-4 sm:mt-5 flex-shrink-0">
                    <button wire:click="$set('showBatchEditModal', false)" class="flex-1 py-2.5 sm:py-3 rounded-xl bg-white/5 hover:bg-white/10 text-ink-300 font-semibold text-xs cursor-pointer transition active:scale-95">Batal</button>
                    <button wire:click="simpanBatchEdit" class="flex-1 py-2.5 sm:py-3 rounded-xl bg-up-primary hover:bg-up-primary/90 text-white font-bold text-xs cursor-pointer transition active:scale-95 shadow-md shadow-up-primary/20">Terapkan Perubahan</button>
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL POPUP: IMPORT ATRIBUT PER TARGET SUB-TAB -->
    @if($showAtributImportModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 backdrop-blur-sm p-4 overflow-y-auto">
            <div class="w-full max-w-2xl glass-panel p-6 rounded-3xl relative max-h-[92vh] flex flex-col my-auto border border-white/10 shadow-2xl">
                <!-- Modal Header -->
                <div class="flex items-center justify-between pb-4 mb-4 border-b border-white/10 flex-shrink-0">
                    <div>
                        <h3 class="text-base font-bold text-white flex items-center gap-2">
                            <span>📥</span>
                            <span>Import Master Atribut: <span class="text-up-mint uppercase">{{ $atributTarget }}</span></span>
                        </h3>
                        <p class="text-[11px] text-ink-400">Unggah berkas Excel (.xlsx) atau CSV untuk sub-tab {{ $atributTarget }}.</p>
                    </div>
                    <button type="button" wire:click="closeAtributImportModal" class="p-1.5 rounded-xl hover:bg-white/10 text-ink-400 hover:text-white transition cursor-pointer">✕</button>
                </div>

                <!-- Modal Body -->
                <div class="space-y-4 overflow-y-auto flex-1 pr-1">
                    @if($atributStep === 'upload')
                        <div class="flex items-center justify-between p-3 rounded-2xl bg-white/[0.03] border border-white/10">
                            <div>
                                <span class="text-xs font-semibold text-white block">Gunakan Template Standar</span>
                                <span class="text-[10px] text-ink-400">Gunakan kolom header yang sesuai agar data tervalidasi otomatis.</span>
                            </div>
                            <button type="button" wire:click="downloadTemplateAtributTarget('{{ $atributTarget }}')" class="px-3 py-1.5 rounded-xl bg-up-primary/20 hover:bg-up-primary/30 text-up-primary font-bold text-xs border border-up-primary/30 flex items-center gap-1.5 cursor-pointer transition active:scale-95">
                                <span>📥</span>
                                <span>Unduh Template .xlsx</span>
                            </button>
                        </div>

                        <!-- Dropzone File Upload -->
                        <div class="relative overflow-hidden p-6 rounded-2xl border-2 border-dashed {{ $atributFile ? 'border-up-mint bg-up-mint/[0.03]' : 'border-white/15 bg-white/[0.01]' }} hover:border-up-primary transition text-center space-y-2 cursor-pointer group">
                            <input type="file" wire:model="atributFile" accept=".xlsx,.xls,.csv" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10" />

                            @if($atributFile)
                                <div class="text-3xl text-up-mint">✓</div>
                                <div class="font-bold text-xs text-white">{{ $atributFile->getClientOriginalName() }}</div>
                                <div class="text-[11px] text-ink-400">{{ number_format($atributFile->getSize() / 1024, 1) }} KB — Siap dipratinjau</div>
                                <span class="inline-block px-3 py-1 rounded-full text-[10px] font-bold bg-up-mint/20 text-up-mint">Klik untuk ganti file</span>
                            @else
                                <div class="text-3xl group-hover:scale-110 transition-transform">📂</div>
                                <div class="font-bold text-xs text-white">Pilih atau Seret Berkas ke Sini</div>
                                <p class="text-[11px] text-ink-400">Mendukung file .xlsx dan .csv (maks 5 MB)</p>
                                <span class="inline-block px-3 py-1 rounded-full text-[10px] font-bold bg-up-primary/10 text-up-primary">Pilih Berkas...</span>
                            @endif
                        </div>

                        @error('atributFile')
                            <p class="text-xs text-up-red font-semibold">{{ $message }}</p>
                        @enderror

                        <button type="button" wire:click="previewImportAtribut" wire:loading.attr="disabled" class="w-full py-3 px-4 rounded-xl bg-up-primary hover:bg-up-primary/90 text-white font-bold text-xs transition flex items-center justify-center gap-2 cursor-pointer shadow-md shadow-up-primary/20 disabled:opacity-50">
                            <span wire:loading.remove wire:target="previewImportAtribut">Pratinjau Data {{ ucfirst($atributTarget) }} →</span>
                            <span wire:loading wire:target="previewImportAtribut" class="flex items-center gap-2">
                                <span class="animate-spin">⏳</span>
                                <span>Membaca &amp; Memvalidasi...</span>
                            </span>
                        </button>
                    @elseif($atributStep === 'preview')
                        <!-- Metrics -->
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            <div class="p-3 rounded-xl bg-white/[0.03] border border-white/10 space-y-0.5">
                                <div class="text-[10px] uppercase font-bold text-ink-400">Total Baris</div>
                                <div class="text-xl font-black text-white tabular-nums">{{ $atributPreview['total_baris'] ?? 0 }}</div>
                            </div>
                            <div class="p-3 rounded-xl bg-up-mint/10 border border-up-mint/30 space-y-0.5">
                                <div class="text-[10px] uppercase font-bold text-up-mint">Data Baru</div>
                                <div class="text-xl font-black text-up-mint tabular-nums">{{ collect($atributPreview['summary'] ?? [])->sum('baru') }}</div>
                            </div>
                            <div class="p-3 rounded-xl bg-up-primary/10 border border-up-primary/30 space-y-0.5">
                                <div class="text-[10px] uppercase font-bold text-up-primary">Update</div>
                                <div class="text-xl font-black text-up-primary tabular-nums">{{ collect($atributPreview['summary'] ?? [])->sum('update') }}</div>
                            </div>
                            <div class="p-3 rounded-xl bg-up-red/10 border border-up-red/30 space-y-0.5">
                                <div class="text-[10px] uppercase font-bold text-up-red">Error</div>
                                <div class="text-xl font-black text-up-red tabular-nums">{{ $atributPreview['total_error'] ?? 0 }}</div>
                            </div>
                        </div>

                        <!-- Preview Table -->
                        <div class="rounded-2xl border border-white/10 overflow-hidden max-h-60 overflow-y-auto">
                            <table class="w-full text-left text-xs text-ink-200 whitespace-nowrap">
                                <thead class="text-ink-400 bg-ink-950 uppercase text-[10px] sticky top-0 border-b border-white/10">
                                    <tr>
                                        <th class="py-2 px-3">Status</th>
                                        <th class="py-2 px-3">Nama / Kode</th>
                                        <th class="py-2 px-3">Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-white/5">
                                    @php
                                        $items = [];
                                        if (!empty($atributTarget) && isset($atributPreview['items'][$atributTarget])) {
                                            $items = $atributPreview['items'][$atributTarget];
                                        } else {
                                            foreach ($atributPreview['items'] ?? [] as $tItems) {
                                                if (!empty($tItems)) { $items = array_merge($items, $tItems); }
                                            }
                                        }
                                    @endphp
                                    @forelse($items as $row)
                                        <tr class="hover:bg-white/[0.02]">
                                            <td class="py-2 px-3">
                                                @if(($row['status'] ?? '') === 'baru')
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-up-mint/20 text-up-mint">Baru</span>
                                                @elseif(($row['status'] ?? '') === 'update')
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-up-primary/20 text-up-primary">Update</span>
                                                @else
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-up-red/20 text-up-red">Error</span>
                                                @endif
                                            </td>
                                            <td class="py-2 px-3 font-semibold text-white">
                                                {{ $row['nama'] ?? $row['kode'] ?? $row['sub_kategori'] ?? $row['kategori_utama'] ?? '-' }}
                                            </td>
                                            <td class="py-2 px-3 text-[11px] text-ink-400">
                                                {{ $row['pesan'] ?? ($row['keterangan'] ?? '-') }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="py-6 text-center text-ink-500 text-xs">Tidak ada data untuk dipratinjau.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <!-- Buttons -->
                        <div class="flex items-center gap-3 pt-3 border-t border-white/10">
                            <button type="button" wire:click="cancelImportAtribut" class="flex-1 py-2.5 rounded-xl bg-white/5 hover:bg-white/10 text-ink-300 font-semibold text-xs cursor-pointer transition">
                                ← Pilih File Lain
                            </button>
                            <button type="button" wire:click="commitImportAtribut" class="flex-1 py-2.5 rounded-xl bg-up-mint hover:bg-up-mint/90 text-ink-950 font-bold text-xs cursor-pointer shadow-md shadow-up-mint/20 transition active:scale-95">
                                Simpan &amp; Terapkan Data ({{ $atributPreview['total_valid'] ?? 0 }})
                            </button>
                        </div>
                    @elseif($atributStep === 'selesai')
                        <div class="py-8 text-center space-y-3">
                            <div class="text-4xl text-up-mint">🎉</div>
                            <h4 class="text-base font-bold text-white">Import Berhasil Diselesaikan!</h4>
                            <p class="text-xs text-ink-400 max-w-md mx-auto">
                                Seluruh data master atribut {{ $atributTarget }} telah disimpan dan disinkronkan ke database sistem.
                            </p>
                            <button type="button" wire:click="closeAtributImportModal" class="px-6 py-2.5 rounded-xl bg-up-primary text-white font-bold text-xs cursor-pointer transition hover:bg-up-primary/90">
                                Tutup
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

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
