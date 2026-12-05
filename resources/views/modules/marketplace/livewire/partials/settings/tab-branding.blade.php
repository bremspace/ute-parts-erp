<div class="max-w-3xl space-y-6">
    <x-ui.card class="p-5 sm:p-6 space-y-6">
        <h2 class="text-sm font-semibold text-up-text">Identitas &amp; Logo Toko</h2>

        {{-- Logo Storefront --}}
        <div>
            <label class="block text-xs font-semibold text-up-text-secondary uppercase tracking-wider mb-2">Logo Storefront</label>
            <div class="flex items-center gap-4">
                <div class="w-16 h-16 rounded-2xl bg-up-bg-muted border border-up-border p-2 flex items-center justify-center overflow-hidden shrink-0">
                    @if ($uploadLogo)
                        <img src="{{ $uploadLogo->temporaryUrl() }}" alt="Preview" class="w-full h-full object-contain">
                    @elseif ($brandingForm['store_logo_url'])
                        <img src="{{ $brandingForm['store_logo_url'] }}" alt="Logo" class="w-full h-full object-contain">
                    @else
                        <span class="text-xs text-up-text-muted">No Logo</span>
                    @endif
                </div>
                <div class="space-y-1.5 flex-1 min-w-0">
                    <input
                        type="file"
                        wire:model="uploadLogo"
                        accept="image/*"
                        class="w-full text-xs text-up-text-secondary file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-up-primary/10 file:text-up-primary hover:file:bg-up-primary/20 cursor-pointer min-h-[44px]"
                    >
                    <p class="text-[11px] text-up-text-muted">Format disarankan SVG atau PNG transparan (maks 2MB).</p>
                    @error('uploadLogo')
                        <p class="mt-1 text-[11px] font-semibold text-up-red">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        {{-- Logo Backoffice & Favicon --}}
        <div class="pt-4 border-t border-up-border grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div>
                <label class="block text-xs font-semibold text-up-text-secondary uppercase tracking-wider mb-2">Logo Dashboard / Backoffice</label>
                <div class="flex items-center gap-3">
                    <div class="w-14 h-14 rounded-xl bg-up-bg-muted border border-up-border p-1.5 flex items-center justify-center overflow-hidden flex-shrink-0">
                        @if ($uploadAppLogo)
                            <img src="{{ $uploadAppLogo->temporaryUrl() }}" alt="Preview" class="w-full h-full object-contain">
                        @elseif ($brandingForm['app_logo_url'])
                            <img src="{{ $brandingForm['app_logo_url'] }}" alt="Logo Backoffice" class="w-full h-full object-contain">
                        @else
                            <span class="text-[11px] text-center text-up-text-muted leading-tight">Default<br>Prism</span>
                        @endif
                    </div>
                    <div class="space-y-1.5 min-w-0 flex-1">
                        <input
                            type="file"
                            wire:model="uploadAppLogo"
                            accept="image/png,image/jpeg,image/webp,image/svg+xml"
                            class="w-full text-xs text-up-text-secondary file:mr-2 file:py-1.5 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:font-semibold file:bg-up-primary/10 file:text-up-primary hover:file:bg-up-primary/20 cursor-pointer"
                        >
                        @if ($brandingForm['app_logo_url'])
                            <button type="button" wire:click="removeAppLogo" class="text-[11px] font-semibold text-up-red hover:underline cursor-pointer">Hapus (kembali ke default)</button>
                        @endif
                        <p class="text-[11px] text-up-text-muted">Mengganti logo di sidebar backoffice. Kosongkan untuk memakai emblem Prism bawaan.</p>
                        @error('uploadAppLogo') <p class="text-[11px] font-semibold text-up-red">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-up-text-secondary uppercase tracking-wider mb-2">Favicon Aplikasi</label>
                <div class="flex items-center gap-3">
                    <div class="w-14 h-14 rounded-xl bg-up-bg-muted border border-up-border p-1.5 flex items-center justify-center overflow-hidden flex-shrink-0">
                        @if ($uploadAppFavicon)
                            <img src="{{ $uploadAppFavicon->temporaryUrl() }}" alt="Preview" class="w-full h-full object-contain">
                        @elseif ($brandingForm['app_favicon_url'])
                            <img src="{{ $brandingForm['app_favicon_url'] }}" alt="Favicon" class="w-full h-full object-contain">
                        @else
                            <span class="text-[11px] text-center text-up-text-muted leading-tight">Default<br>icon</span>
                        @endif
                    </div>
                    <div class="space-y-1.5 min-w-0 flex-1">
                        <input
                            type="file"
                            wire:model="uploadAppFavicon"
                            accept="image/png,image/jpeg,image/webp,image/svg+xml"
                            class="w-full text-xs text-up-text-secondary file:mr-2 file:py-1.5 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:font-semibold file:bg-up-primary/10 file:text-up-primary hover:file:bg-up-primary/20 cursor-pointer"
                        >
                        @if ($brandingForm['app_favicon_url'])
                            <button type="button" wire:click="removeAppFavicon" class="text-[11px] font-semibold text-up-red hover:underline cursor-pointer">Hapus (kembali ke default)</button>
                        @endif
                        <p class="text-[11px] text-up-text-muted">Dipakai di tab browser backoffice &amp; toko. Maks 1MB, SVG/PNG disarankan.</p>
                        @error('uploadAppFavicon') <p class="text-[11px] font-semibold text-up-red">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- Store Contact & Topbar --}}
        <div class="pt-4 border-t border-up-border space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary uppercase tracking-wider mb-1.5">No. HP / WhatsApp Toko</label>
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="brandingForm.store_phone"
                        placeholder="Contoh: 0812-3456-7890"
                        class="w-full px-3.5 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs placeholder:text-up-text-muted focus:outline-none focus:border-up-primary font-mono"
                    >
                    <p class="text-[11px] text-up-text-muted mt-1">Ditampilkan sebagai identitas kontak toko di website.</p>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary uppercase tracking-wider mb-1.5">Alamat Toko</label>
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="brandingForm.store_address"
                        placeholder="Contoh: Jl. Nasional No. 12, Sukabumi"
                        class="w-full px-3.5 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs placeholder:text-up-text-muted focus:outline-none focus:border-up-primary"
                    >
                    <p class="text-[11px] text-up-text-muted mt-1">Ditampilkan di area identitas/footer website.</p>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-up-text-secondary uppercase tracking-wider mb-1.5">Prefix ID Member</label>
                <input
                    type="text"
                    wire:model.live.debounce.300ms="brandingForm.member_id_prefix"
                    placeholder="UTE"
                    maxlength="10"
                    class="w-full sm:w-64 px-3.5 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs placeholder:text-up-text-muted focus:outline-none focus:border-up-primary font-mono uppercase"
                >
                <p class="text-[11px] text-up-text-muted mt-1">ID member otomatis: PREFIX-000001, urut berikutnya.</p>
            </div>

            <div>
                <label class="block text-xs font-semibold text-up-text-secondary uppercase tracking-wider mb-1.5">Posisi Tampil Identitas Toko</label>
                <select
                    wire:model.live="brandingForm.store_identity_position"
                    class="w-full px-3.5 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs focus:outline-none focus:border-up-primary"
                >
                    <option value="both">Header &amp; Footer (Rekomendasi)</option>
                    <option value="header">Header saja (atas)</option>
                    <option value="footer">Footer saja (bawah)</option>
                    <option value="hidden">Sembunyikan</option>
                </select>
                <p class="text-[11px] text-up-text-muted mt-1">Atur di mana nomor HP dan alamat toko ditampilkan di website.</p>
            </div>

            <label class="flex items-center justify-between gap-3 py-1 cursor-pointer min-h-[44px]">
                <div>
                    <div class="text-xs font-semibold text-up-text">Announcement / Running Text Baris Teratas</div>
                    <div class="text-[11px] text-up-text-secondary">Pita promosi bergerak di atas navigasi utama</div>
                </div>
                <input type="checkbox" wire:model.live="brandingForm.topbar_active" class="rounded border-up-border text-up-primary focus:ring-0">
            </label>

            @if ($brandingForm['topbar_active'])
                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary uppercase tracking-wider mb-1.5">Teks Pengumuman</label>
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="brandingForm.topbar_text"
                        placeholder="Garansi Resmi Toko & Kirim Cepat se-Indonesia"
                        class="w-full px-3.5 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs placeholder:text-up-text-muted focus:outline-none focus:border-up-primary"
                    >
                </div>

                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary uppercase tracking-wider mb-1.5">Link Tautan Pengumuman (Opsional)</label>
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="brandingForm.topbar_url"
                        placeholder="https://... atau /shop"
                        class="w-full px-3.5 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs placeholder:text-up-text-muted focus:outline-none focus:border-up-primary"
                    >
                </div>
            @endif
        </div>

        {{-- Customer Login Background --}}
        <div class="pt-4 border-t border-up-border space-y-4">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <div class="text-xs font-semibold text-up-text">Background Halaman Login Pelanggan</div>
                    <div class="text-[11px] text-up-text-secondary">Kustomisasi wallpaper dan nuansa visual auth pelanggan</div>
                </div>
                @if ($uploadLoginBg || $brandingForm['customer_login_bg_image'])
                    <button
                        type="button"
                        wire:click="removeLoginBg"
                        class="inline-flex items-center gap-1.5 px-3 py-2 min-h-[44px] rounded-xl text-xs font-semibold text-up-red bg-up-red/10 hover:bg-up-red/20 active:scale-[0.97] transition-[background-color,transform] duration-150 cursor-pointer shrink-0"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                        <span>Hapus Background</span>
                    </button>
                @endif
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-12 gap-4 items-center">
                <div class="sm:col-span-4">
                    <div class="relative w-full h-28 rounded-2xl bg-up-bg-muted border border-up-border overflow-hidden flex items-center justify-center">
                        @if ($uploadLoginBg)
                            <img src="{{ $uploadLoginBg->temporaryUrl() }}" alt="Preview Login Bg" class="w-full h-full object-cover">
                            <span class="absolute bottom-1 right-1 px-1.5 py-0.5 rounded text-[11px] font-bold bg-up-primary text-white">Baru</span>
                        @elseif ($brandingForm['customer_login_bg_image'])
                            <img src="{{ $brandingForm['customer_login_bg_image'] }}" alt="Login Bg" class="w-full h-full object-cover">
                            <span class="absolute bottom-1 right-1 px-1.5 py-0.5 rounded text-[11px] font-bold bg-slate-950/75 text-white">Aktif</span>
                        @else
                            <div class="text-center p-3">
                                <svg class="w-6 h-6 mx-auto text-up-text-muted mb-1" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                <span class="text-[11px] text-up-text-muted">Default Minimalist</span>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="sm:col-span-8 space-y-2">
                    <input
                        type="file"
                        wire:model="uploadLoginBg"
                        accept="image/*"
                        class="w-full text-xs text-up-text-secondary file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-up-primary/10 file:text-up-primary hover:file:bg-up-primary/20 cursor-pointer min-h-[44px]"
                    >
                    <p class="text-[11px] text-up-text-muted">
                        Disarankan format WebP/JPG ukuran 1920×1080px (rasio 16:9). Maksimal 4MB.
                    </p>
                </div>
            </div>

            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-up-text-secondary uppercase tracking-wider">Efek Scrim / Overlay Background Login</label>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    <label class="flex items-center gap-2.5 p-3 min-h-[44px] rounded-xl border cursor-pointer transition-[transform,background-color,border-color] duration-150 active:scale-[0.98] {{ $brandingForm['customer_login_bg_overlay'] === 'scrim_dark' ? 'bg-up-primary/10 border-up-primary text-up-text' : 'bg-up-bg-muted border-up-border text-up-text-secondary hover:border-up-border-strong' }}">
                        <input type="radio" wire:model.live="brandingForm.customer_login_bg_overlay" value="scrim_dark" class="text-up-primary focus:ring-0">
                        <div>
                            <div class="text-xs font-semibold text-up-text">Gradien Gelap Halus</div>
                            <div class="text-[11px] text-up-text-muted">Kontras seimbang &amp; bersih</div>
                        </div>
                    </label>

                    <label class="flex items-center gap-2.5 p-3 min-h-[44px] rounded-xl border cursor-pointer transition-[transform,background-color,border-color] duration-150 active:scale-[0.98] {{ $brandingForm['customer_login_bg_overlay'] === 'scrim_heavy' ? 'bg-up-primary/10 border-up-primary text-up-text' : 'bg-up-bg-muted border-up-border text-up-text-secondary hover:border-up-border-strong' }}">
                        <input type="radio" wire:model.live="brandingForm.customer_login_bg_overlay" value="scrim_heavy" class="text-up-primary focus:ring-0">
                        <div>
                            <div class="text-xs font-semibold text-up-text">Gelap Intens 80%</div>
                            <div class="text-[11px] text-up-text-muted">Fokus utama ke card login</div>
                        </div>
                    </label>

                    <label class="flex items-center gap-2.5 p-3 min-h-[44px] rounded-xl border cursor-pointer transition-[transform,background-color,border-color] duration-150 active:scale-[0.98] {{ $brandingForm['customer_login_bg_overlay'] === 'frosted_glass' ? 'bg-up-primary/10 border-up-primary text-up-text' : 'bg-up-bg-muted border-up-border text-up-text-secondary hover:border-up-border-strong' }}">
                        <input type="radio" wire:model.live="brandingForm.customer_login_bg_overlay" value="frosted_glass" class="text-up-primary focus:ring-0">
                        <div>
                            <div class="text-xs font-semibold text-up-text">Overlay Solid Kontras</div>
                            <div class="text-[11px] text-up-text-muted">Ringan tanpa beban GPU</div>
                        </div>
                    </label>
                </div>
            </div>
        </div>

        {{-- SEO --}}
        <div class="pt-4 border-t border-up-border space-y-3">
            <h3 class="text-sm font-semibold text-up-text">SEO (Homepage)</h3>
            <div>
                <label class="block text-xs font-semibold text-up-text-secondary mb-1">SEO Title</label>
                <input
                    type="text"
                    wire:model.live.debounce.300ms="brandingForm.seo_title"
                    class="w-full px-3.5 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs placeholder:text-up-text-muted focus:outline-none focus:border-up-primary"
                    placeholder="Judul SEO homepage"
                >
            </div>
            <div>
                <label class="block text-xs font-semibold text-up-text-secondary mb-1">SEO Description</label>
                <textarea
                    wire:model.live.debounce.300ms="brandingForm.seo_description"
                    rows="2"
                    class="w-full px-3.5 py-2.5 rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs placeholder:text-up-text-muted focus:outline-none focus:border-up-primary"
                    placeholder="Deskripsi SEO homepage"
                ></textarea>
            </div>
            <div>
                <label class="block text-xs font-semibold text-up-text-secondary mb-1">SEO Keywords</label>
                <input
                    type="text"
                    wire:model.live.debounce.300ms="brandingForm.seo_keywords"
                    class="w-full px-3.5 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs placeholder:text-up-text-muted focus:outline-none focus:border-up-primary"
                    placeholder="keyword1, keyword2"
                >
            </div>
        </div>
    </x-ui.card>
</div>
