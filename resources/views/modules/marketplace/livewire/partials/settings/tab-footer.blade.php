        $footerCols = (int) ($webConfig['footer_columns'] ?? 4);
        $footerGridClass = match ($footerCols) {
            2 => 'sm:grid-cols-2',
            3 => 'sm:grid-cols-3',
            default => 'sm:grid-cols-2 lg:grid-cols-4',
        };
        $footerTagline = trim((string) ($webConfig['footer_tagline'] ?? ''))
            ?: 'Komponen layar, baterai, kamera, dan IC terlengkap dengan kalibrasi uji kualitas untuk teknisi & pengguna.';
        $footerCopyright = trim((string) ($webConfig['footer_copyright'] ?? ''))
            ?: '© '.date('Y').' UTEParts. All rights reserved.';
        $showTrust = (bool) ($webConfig['footer_show_trust'] ?? true);
        $showLinks = (bool) ($webConfig['footer_show_links'] ?? true);
        $showSuppliers = (bool) ($webConfig['footer_show_suppliers'] ?? true);
        $showContact = (bool) ($webConfig['footer_show_contact'] ?? true);
        $showSocial = (bool) ($webConfig['footer_show_social'] ?? true);
        $footerLinks = is_array($webConfig['footer_links'] ?? null) ? $webConfig['footer_links'] : [];
        if ($footerLinks === []) {
            $footerLinks = [
                ['label' => 'Katalog Sparepart', 'url' => url('/')],
                ['label' => 'Panduan Lab', 'url' => route('panduan.index')],
                ['label' => 'Booking Servis', 'url' => route('servis.booking')],
                ['label' => 'Lacak Servis', 'url' => url('/tracking')],
                ['label' => 'Akun & Membership', 'url' => route('customer.account')],
            ];
        }
        $footerSuppliers = is_array($webConfig['supplier_logos'] ?? null) ? $webConfig['supplier_logos'] : [];
        $trustItems = [
            ['title' => 'Garansi Toko Nyata', 'text' => 'Ganti baru untuk LCD & baterai dengan QC ketat.', 'class' => 'bg-up-primary/10 text-up-primary'],
            ['title' => 'Jaringan Multi-Cabang', 'text' => 'Ambil langsung di cabang terdekat tanpa ongkir.', 'class' => 'bg-up-mint/10 text-up-mint'],
            ['title' => 'Pengiriman Cepat', 'text' => 'Packing anti-statis dengan proteksi busa.', 'class' => 'bg-up-accent/10 text-up-accent'],
            ['title' => 'Teknisi Bersertifikat', 'text' => 'Peralatan presisi standar industri.', 'class' => 'bg-indigo-500/10 text-indigo-500'],
        ];
    @endphp

    <!-- Footer: disembunyikan di alur keranjang pada mobile/tablet agar fokus ke checkout -->
    <footer class="mt-auto border-t border-ink-200/60 dark:border-white/[0.08] bg-white dark:bg-ink-950 {{ $isCartFlow ? 'hidden' : '' }}">
        @if ($showTrust)
            <div class="border-b border-ink-100 dark:border-white/[0.05]">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-7">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                        @foreach ($trustItems as $item)
                            <div class="flex items-start gap-3 min-w-0">
                                <span class="w-9 h-9 shrink-0 rounded-xl {{ $item['class'] }} flex items-center justify-center">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.6-4A10 10 0 0012 3a10 10 0 00-8.6 3A10 10 0 003 12c0 5 3.4 9.3 9 10 5.6-.7 9-5 9-10a10 10 0 00-3.4-7z" />
                                    </svg>
                                </span>
                                <div class="min-w-0">
                                    <h4 class="text-xs font-bold text-ink-900 dark:text-white tracking-tight">{{ $item['title'] }}</h4>
                                    <p class="text-[11px] text-ink-500 dark:text-ink-400 mt-0.5 leading-relaxed">{{ $item['text'] }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
            <div class="grid gap-8 {{ $footerGridClass }}">
                <div class="min-w-0">
                    <x-prism.logo size="sm" :with-text="true" mode="auto" :href="url('/')" />
                    <p class="text-xs text-ink-500 dark:text-ink-400 leading-relaxed mt-3">{{ $footerTagline }}</p>
                    @if ($showSocial && !empty($webConfig['social_links']) && is_array($webConfig['social_links']))
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 mt-4 text-[11px]">
                            @foreach (['instagram' => 'Instagram', 'tiktok' => 'TikTok', 'shopee' => 'Shopee', 'tokopedia' => 'Tokopedia'] as $key => $label)
                                @if (!empty($webConfig['social_links'][$key]))
                                    <a href="{{ $webConfig['social_links'][$key] }}" target="_blank" rel="noopener noreferrer" class="text-ink-500 dark:text-ink-400 hover:text-up-primary transition-colors">{{ $label }}</a>
                                @endif
                            @endforeach
                        </div>
                    @endif
                </div>

                @if ($showLinks)
                    <div class="min-w-0">
                        <h3 class="text-[10px] font-bold uppercase tracking-[0.14em] text-ink-400 mb-3">Navigasi</h3>
                        <ul class="space-y-2">
                            @foreach ($footerLinks as $link)
                                <li>
                                    <a href="{{ $link['url'] ?? '#' }}" class="text-xs text-ink-600 dark:text-ink-300 hover:text-up-primary transition-colors">{{ $link['label'] ?? '' }}</a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($showContact)
                    <div class="min-w-0 space-y-3">
                        <h3 class="text-[10px] font-bold uppercase tracking-[0.14em] text-ink-400">Kontak</h3>
                        @if ($storeAddress)
                            <p class="text-xs text-ink-600 dark:text-ink-300 leading-relaxed">{{ $storeAddress }}</p>
                        @endif
                        @if ($storePhone)
                            <a href="{{ $waLink }}" target="_blank" rel="noopener noreferrer" class="inline-block text-xs font-semibold text-ink-800 dark:text-white hover:text-up-primary transition-colors">{{ $storePhone }}</a>
                        @endif
                        @if (!empty($webConfig['operating_hours']))
                            <p class="text-[11px] text-ink-500 dark:text-ink-400">{{ $webConfig['operating_hours'] }}</p>
                        @endif
                    </div>
                @endif

                @if ($showSuppliers && $footerSuppliers !== [])
                    <div class="min-w-0">
                        <h3 class="text-[10px] font-bold uppercase tracking-[0.14em] text-ink-400 mb-3">Mitra & Supplier</h3>
                        <div class="grid grid-cols-2 gap-3">
                            @foreach ($footerSuppliers as $sp)
                                <div class="flex items-center gap-2 min-w-0" title="{{ $sp['nama'] ?? '' }}">
                                    @if (!empty($sp['logo']))
                                        <img src="{{ $sp['logo'] }}" alt="Logo {{ $sp['nama'] ?? 'supplier' }}" class="w-8 h-8 object-contain shrink-0" loading="lazy" />
                                    @endif
                                    <span class="text-[11px] font-semibold text-ink-600 dark:text-ink-300 truncate">{{ $sp['nama'] ?? '' }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <div class="mt-10 pt-5 border-t border-ink-100 dark:border-white/[0.06] flex flex-col sm:flex-row items-center justify-between gap-2">
                <p class="text-[11px] text-ink-400 dark:text-ink-500">{{ $footerCopyright }}</p>
                <p class="text-[10px] uppercase tracking-[0.12em] text-ink-400">UTEParts Prism - Precision Parts & Repair</p>
            </div>
        </div>
    </footer>

    <!-- Floating WhatsApp Action (@emil-design-eng tactile) -->
