{{-- Banner Create/Edit Modal --}}
@if ($bannerModalOpen)
    <div
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70"
        role="dialog"
        aria-modal="true"
        x-transition:enter="transition-opacity ease-out duration-150"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
    >
        <div
            class="w-full max-w-lg rounded-2xl bg-up-bg-surface border border-up-border p-4 sm:p-6 space-y-4 shadow-2xl max-h-[90vh] overflow-y-auto overscroll-contain"
            @click.away="$wire.set('bannerModalOpen', false)"
        >
            <div class="flex items-center justify-between pb-3 border-b border-up-border">
                <h3 class="text-sm font-semibold text-up-text">
                    {{ $bannerForm['id'] ? 'Edit Banner Promosi' : 'Tambah Banner Baru' }}
                </h3>
                <button
                    type="button"
                    wire:click="$set('bannerModalOpen', false)"
                    class="w-11 h-11 flex items-center justify-center rounded-xl text-up-text-muted hover:text-up-text hover:bg-up-bg-hover transition-colors cursor-pointer"
                    aria-label="Tutup"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="space-y-3 text-xs">
                <div>
                    <label class="block font-semibold text-up-text-secondary uppercase tracking-wider mb-1">Judul Banner</label>
                    <input
                        type="text"
                        wire:model="bannerForm.judul"
                        placeholder="Promo Spesial Teknisi"
                        class="w-full px-3.5 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs focus:outline-none focus:border-up-primary"
                    >
                    @error('bannerForm.judul') <span class="text-up-red text-[11px]">{{ $message }}</span> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-semibold text-up-text-secondary uppercase tracking-wider mb-1">Badge Tag</label>
                        <input
                            type="text"
                            wire:model="bannerForm.badge_label"
                            placeholder="HOT DEAL"
                            class="w-full px-3 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs focus:outline-none focus:border-up-primary"
                        >
                    </div>
                    <div>
                        <label class="block font-semibold text-up-text-secondary uppercase tracking-wider mb-1">Tipe Media</label>
                        <select wire:model.live="bannerForm.tipe_media" class="w-full px-3 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs focus:outline-none focus:border-up-primary">
                            <option value="image">Gambar Statis (JPG, PNG, WebP)</option>
                            <option value="gif">GIF Animasi</option>
                            <option value="video">Video Pendek Loop (MP4, WebM)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-up-text-secondary uppercase tracking-wider mb-1">Posisi Tampil</label>
                        <select wire:model="bannerForm.posisi" class="w-full px-3 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs focus:outline-none focus:border-up-primary">
                            <option value="hero_slider">Hero Slider</option>
                            <option value="hero_side">Hero Sisi Kanan</option>
                            <option value="mid_catalog">Tengah Katalog</option>
                            <option value="popup_modal">Pop-up Modal</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-up-text-secondary uppercase tracking-wider mb-1">Target Link URL</label>
                    <input
                        type="text"
                        wire:model="bannerForm.target_url"
                        placeholder="/shop atau https://..."
                        class="w-full px-3.5 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs focus:outline-none focus:border-up-primary"
                    >
                </div>

                <div>
                    <label class="block font-semibold text-up-text-secondary uppercase tracking-wider mb-1">
                        {{ $bannerForm['tipe_media'] === 'gif' ? 'Upload File GIF Desktop' : ($bannerForm['tipe_media'] === 'video' ? 'Upload Poster Gambar Fallback Desktop' : 'Upload Gambar Desktop') }}
                    </label>
                    <input
                        type="file"
                        wire:model="uploadBannerDesktop"
                        accept="{{ $bannerForm['tipe_media'] === 'gif' ? 'image/gif,image/*' : 'image/*' }}"
                        class="w-full text-up-text-secondary file:mr-2 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-up-primary/10 file:text-up-primary file:text-[11px] file:font-semibold min-h-[44px]"
                    >
                    @error('uploadBannerDesktop') <span class="text-up-red text-[11px]">{{ $message }}</span> @enderror
                </div>

                @if ($bannerForm['tipe_media'] === 'video')
                    <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border space-y-3">
                        <div class="flex items-center gap-2 text-xs font-semibold text-up-mint">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                            <span>Pengaturan Video Pendek (Autoplay, Loop, Muted)</span>
                        </div>
                        <div>
                            <label class="block font-semibold text-up-text-secondary uppercase tracking-wider mb-1">Upload File Video Desktop (MP4 / WebM maks 15MB)</label>
                            <input
                                type="file"
                                wire:model="uploadBannerVideoDesktop"
                                accept="video/mp4,video/webm,video/ogg"
                                class="w-full text-up-text-secondary file:mr-2 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-up-primary/10 file:text-up-primary file:text-[11px] min-h-[44px]"
                            >
                            @if ($bannerForm['video_desktop'])
                                <p class="text-[11px] text-up-text-muted font-mono mt-1 truncate">Current: {{ $bannerForm['video_desktop'] }}</p>
                            @endif
                            @error('uploadBannerVideoDesktop') <span class="text-up-red text-[11px]">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block font-semibold text-up-text-secondary uppercase tracking-wider mb-1">Upload Video Mobile (Opsional / Rasio Vertikal)</label>
                            <input
                                type="file"
                                wire:model="uploadBannerVideoMobile"
                                accept="video/mp4,video/webm,video/ogg"
                                class="w-full text-up-text-secondary file:mr-2 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-up-primary/10 file:text-up-primary file:text-[11px] min-h-[44px]"
                            >
                            @if ($bannerForm['video_mobile'])
                                <p class="text-[11px] text-up-text-muted font-mono mt-1 truncate">Current: {{ $bannerForm['video_mobile'] }}</p>
                            @endif
                            @error('uploadBannerVideoMobile') <span class="text-up-red text-[11px]">{{ $message }}</span> @enderror
                        </div>
                    </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-up-text-secondary uppercase tracking-wider mb-1">Urutan</label>
                        <input
                            type="number"
                            wire:model="bannerForm.urutan"
                            class="w-full px-3 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs font-mono tabular-nums focus:outline-none focus:border-up-primary"
                        >
                    </div>
                    <div class="flex items-center sm:pt-5">
                        <label class="flex items-center gap-2 min-h-[44px] cursor-pointer text-up-text">
                            <input type="checkbox" wire:model="bannerForm.is_active" class="rounded border-up-border text-up-primary focus:ring-0">
                            <span>Status Aktif</span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-up-border flex flex-col-reverse sm:flex-row justify-end gap-2">
                <button
                    type="button"
                    wire:click="$set('bannerModalOpen', false)"
                    class="px-4 py-2.5 rounded-xl text-xs text-up-text-secondary hover:text-up-text bg-up-bg-muted active:scale-[0.97] transition-[background-color,color,transform] duration-150 min-h-[44px] cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="button"
                    wire:click="saveBanner"
                    class="px-5 py-2.5 rounded-xl text-xs font-semibold text-white bg-up-primary hover:bg-up-primary-dark active:scale-[0.97] transition-[background-color,transform] duration-150 min-h-[44px] cursor-pointer"
                >
                    Simpan Banner
                </button>
            </div>
        </div>
    </div>
@endif

{{-- Article Create/Edit Modal --}}
@if ($articleModalOpen)
    <div
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70"
        role="dialog"
        aria-modal="true"
        x-transition:enter="transition-opacity ease-out duration-150"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
    >
        <div
            class="w-full max-w-2xl rounded-2xl bg-up-bg-surface border border-up-border p-4 sm:p-6 space-y-4 shadow-2xl max-h-[90vh] overflow-y-auto overscroll-contain"
            @click.away="$wire.set('articleModalOpen', false)"
        >
            <div class="flex items-center justify-between pb-3 border-b border-up-border">
                <h3 class="text-sm font-semibold text-up-text">
                    {{ $articleForm['id'] ? 'Edit Artikel Panduan' : 'Tulis Panduan Baru' }}
                </h3>
                <button
                    type="button"
                    wire:click="$set('articleModalOpen', false)"
                    class="w-11 h-11 flex items-center justify-center rounded-xl text-up-text-muted hover:text-up-text hover:bg-up-bg-hover transition-colors cursor-pointer"
                    aria-label="Tutup"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="space-y-3.5 text-xs">
                <div>
                    <label class="block font-semibold text-up-text-secondary uppercase tracking-wider mb-1">Judul Panduan Teknis <span class="text-up-red">*</span></label>
                    <input
                        type="text"
                        wire:model="articleForm.judul"
                        placeholder="Cara Bedakan LCD Original vs Incell pada iPhone..."
                        class="w-full px-3.5 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs focus:outline-none focus:border-up-primary"
                    >
                    @error('articleForm.judul') <span class="text-up-red text-[11px]">{{ $message }}</span> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-up-text-secondary uppercase tracking-wider mb-1">Kategori Panduan (Pilih / Ketik Kustom)</label>
                        <input
                            type="text"
                            wire:model="articleForm.kategori"
                            list="kategori-list-options"
                            placeholder="Contoh: panduan_servis, edukasi_part, unboxing..."
                            class="w-full px-3.5 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs focus:outline-none focus:border-up-primary"
                        >
                        <datalist id="kategori-list-options">
                            @foreach($allCategories as $cOpt)
                                <option value="{{ $cOpt }}">{{ ucwords(str_replace('_', ' ', $cOpt)) }}</option>
                            @endforeach
                        </datalist>
                    </div>
                    <div>
                        <label class="block font-semibold text-up-text-secondary uppercase tracking-wider mb-1">Custom Slug (Opsional)</label>
                        <input
                            type="text"
                            wire:model="articleForm.slug"
                            placeholder="otomatis-dari-judul"
                            class="w-full px-3.5 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs focus:outline-none focus:border-up-primary"
                        >
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-up-text-secondary uppercase tracking-wider mb-1">Ringkasan Singkat (Lead paragraph, maks 300 char) <span class="text-up-red">*</span></label>
                    <textarea
                        wire:model="articleForm.ringkasan"
                        rows="2"
                        maxlength="300"
                        placeholder="Ringkasan penjelasan untuk ditampilkan di kartu panduan..."
                        class="w-full px-3.5 py-2.5 rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs focus:outline-none focus:border-up-primary"
                    ></textarea>
                    @error('articleForm.ringkasan') <span class="text-up-red text-[11px]">{{ $message }}</span> @enderror
                </div>

                {{-- Rich Media Cover & YouTube --}}
                <div class="p-3.5 rounded-xl bg-up-bg-muted border border-up-border space-y-3">
                    <div class="text-xs font-semibold text-up-text flex items-center gap-2">
                        <svg class="w-4 h-4 text-up-primary shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                        <span>Media Visual Cover &amp; Video Tutorial</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-up-text-secondary uppercase tracking-wider mb-1">Tipe Media Cover</label>
                            <select wire:model.live="articleForm.tipe_media_cover" class="w-full px-3 py-2.5 min-h-[44px] rounded-xl bg-up-bg-surface border border-up-border text-up-text text-base sm:text-xs focus:outline-none focus:border-up-primary">
                                <option value="image">Gambar Standar (JPG, PNG, WebP)</option>
                                <option value="gif">GIF Animasi</option>
                                <option value="video">Video Pendek Loop (MP4, WebM)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-up-text-secondary uppercase tracking-wider mb-1">Link Video YouTube</label>
                            <input
                                type="text"
                                wire:model.live.debounce.400ms="articleForm.youtube_url"
                                placeholder="https://www.youtube.com/watch?v=..."
                                class="w-full px-3 py-2.5 min-h-[44px] rounded-xl bg-up-bg-surface border border-up-border text-up-text text-base sm:text-xs focus:outline-none focus:border-up-primary"
                            >
                        </div>
                    </div>

                    @php
                        $ytId = \App\Modules\Marketplace\Models\WebArticle::extractYouTubeId($articleForm['youtube_url'] ?? null);
                    @endphp
                    @if ($ytId)
                        <div class="p-2.5 rounded-lg bg-red-600/10 border border-red-500/20 flex items-center gap-3">
                            <img src="https://img.youtube.com/vi/{{ $ytId }}/hqdefault.jpg" alt="YouTube preview" class="w-16 h-10 object-cover rounded">
                            <div class="min-w-0 flex-1">
                                <span class="text-[11px] font-bold text-up-red">YouTube Video Terdeteksi</span>
                                <p class="text-[11px] text-up-text-muted font-mono truncate">ID: {{ $ytId }}</p>
                            </div>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-up-text-secondary uppercase tracking-wider mb-1">Upload Cover Gambar / GIF</label>
                            <input
                                type="file"
                                wire:model="uploadArticleCover"
                                accept="image/*"
                                class="w-full text-up-text-secondary file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-up-primary/10 file:text-up-primary file:text-[11px] min-h-[44px]"
                            >
                            @if ($articleForm['cover_image'])
                                <p class="text-[11px] text-up-text-muted font-mono mt-1 truncate">Current: {{ $articleForm['cover_image'] }}</p>
                            @endif
                        </div>
                        @if ($articleForm['tipe_media_cover'] === 'video')
                            <div>
                                <label class="block font-semibold text-up-text-secondary uppercase tracking-wider mb-1">Upload Video Cover (MP4 maks 15MB)</label>
                                <input
                                    type="file"
                                    wire:model="uploadArticleVideo"
                                    accept="video/mp4,video/webm"
                                    class="w-full text-up-text-secondary file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-up-primary/10 file:text-up-primary file:text-[11px] min-h-[44px]"
                                >
                                @if ($articleForm['cover_video'])
                                    <p class="text-[11px] text-up-text-muted font-mono mt-1 truncate">Current: {{ $articleForm['cover_video'] }}</p>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-up-text-secondary uppercase tracking-wider mb-1">Konten Lengkap Panduan <span class="text-up-red">*</span></label>
                    <textarea
                        wire:model="articleForm.konten_lengkap"
                        rows="6"
                        placeholder="Tulis langkah-langkah, analisa kerusakan, dan tips perbaikan secara mendalam..."
                        class="w-full px-3.5 py-2.5 rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs focus:outline-none focus:border-up-primary font-sans"
                    ></textarea>
                    @error('articleForm.konten_lengkap') <span class="text-up-red text-[11px]">{{ $message }}</span> @enderror
                </div>

                {{-- Content-to-Commerce --}}
                <div class="p-3.5 rounded-xl bg-up-bg-muted border border-up-border space-y-4">
                    <div class="text-xs font-semibold text-up-text flex items-center justify-between flex-wrap gap-2">
                        <span class="inline-flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-up-primary shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                            <span>Integrasi Belanja &amp; Servis (Content-to-Commerce)</span>
                        </span>
                        <span class="text-[11px] text-up-text-muted">Smart Search Engine Terpadu</span>
                    </div>

                    <div class="space-y-2">
                        <label class="block font-semibold text-up-text-secondary uppercase tracking-wider text-[11px]">Rekomendasi Layanan Servis Terkait</label>
                        <div class="space-y-2">
                            <input
                                type="text"
                                wire:model.live.debounce.300ms="servisSearchQuery"
                                placeholder="Cari jenis servis (misal: ganti lcd, baterai, bypass)..."
                                class="w-full px-3.5 py-2.5 min-h-[44px] rounded-xl bg-up-bg-surface border border-up-border text-up-text text-base sm:text-xs focus:outline-none focus:border-up-primary"
                            >

                            <select wire:model="articleForm.rekomendasi_servis_id" class="w-full px-3.5 py-2.5 min-h-[44px] rounded-xl bg-up-bg-surface border border-up-border text-up-text text-base sm:text-xs focus:outline-none focus:border-up-primary">
                                <option value="">-- Tanpa Tautan Layanan Servis --</option>
                                @foreach ($jenisServisList as $js)
                                    <option value="{{ $js->id }}">{{ $js->nama }} (Mulai Rp {{ number_format($js->biaya_jasa, 0, ',', '.') }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="space-y-2 pt-2 border-t border-up-border">
                        <div class="flex items-center justify-between">
                            <label class="block font-semibold text-up-text-secondary uppercase tracking-wider text-[11px]">Sematkan Suku Cadang Terkait</label>
                            <span class="text-[11px] font-bold text-up-mint tabular-nums">
                                {{ count($articleForm['produk_terkait_ids'] ?? []) }} Part Disematkan
                            </span>
                        </div>

                        <div class="relative">
                            <input
                                type="text"
                                wire:model.live.debounce.300ms="partSearchQuery"
                                placeholder="Ketik nama part, kode SKU, tipe hp (sinonim 'ip11', 'batre', 'lcd')..."
                                class="w-full px-3.5 py-2.5 min-h-[44px] rounded-xl bg-up-bg-surface border border-up-border text-up-text text-base sm:text-xs focus:outline-none focus:border-up-primary"
                            >
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-52 overflow-y-auto pr-1">
                            @forelse ($produkList as $pr)
                                @php
                                    $isAttached = in_array($pr->id, (array) ($articleForm['produk_terkait_ids'] ?? []), true);
                                @endphp
                                <button
                                    type="button"
                                    wire:click="toggleProdukTerkait({{ $pr->id }})"
                                    class="p-2.5 min-h-[44px] rounded-xl border flex items-center justify-between gap-2.5 cursor-pointer transition-colors text-left {{ $isAttached ? 'bg-up-primary/15 border-up-primary text-up-text' : 'bg-up-bg-surface border-up-border hover:border-up-border-strong text-up-text-secondary' }}"
                                >
                                    <div class="w-8 h-8 rounded-lg bg-up-bg-muted border border-up-border overflow-hidden shrink-0 flex items-center justify-center">
                                        @if($pr->foto_utama)
                                            <img src="{{ $pr->foto_utama }}" alt="{{ $pr->nama }}" class="w-full h-full object-cover">
                                        @else
                                            <span class="text-[11px] font-bold text-up-text-muted">PART</span>
                                        @endif
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="text-[11px] font-bold truncate text-up-text">{{ $pr->nama }}</div>
                                        <div class="text-[11px] text-up-text-muted font-mono tabular-nums">Rp {{ number_format($pr->harga_jual_retail, 0, ',', '.') }}</div>
                                    </div>
                                    <span class="shrink-0 {{ $isAttached ? 'text-up-mint' : 'text-up-text-muted' }}">
                                        @if($isAttached)
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                        @else
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                                        @endif
                                    </span>
                                </button>
                            @empty
                                <div class="col-span-full py-4 text-center text-[11px] text-up-text-muted">
                                    Tidak ada produk yang cocok dengan pencarian smart search.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <div class="pt-2 border-t border-up-border">
                        <label class="flex items-center gap-2 min-h-[44px] cursor-pointer text-up-text text-xs">
                            <input type="checkbox" wire:model="articleForm.is_published" class="rounded border-up-border text-up-primary focus:ring-0">
                            <span>Publikasikan Langsung ke Web Konsumen</span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-up-border flex flex-col-reverse sm:flex-row justify-end gap-2">
                <button
                    type="button"
                    wire:click="$set('articleModalOpen', false)"
                    class="px-4 py-2.5 rounded-xl text-xs text-up-text-secondary hover:text-up-text bg-up-bg-muted active:scale-[0.97] transition-[background-color,color,transform] duration-150 min-h-[44px] cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="button"
                    wire:click="saveArticle"
                    class="px-5 py-2.5 rounded-xl text-xs font-semibold text-white bg-up-primary hover:bg-up-primary-dark active:scale-[0.97] transition-[background-color,transform] duration-150 min-h-[44px] cursor-pointer"
                >
                    Simpan Panduan
                </button>
            </div>
        </div>
    </div>
@endif

{{-- Tanggapan Review Modal --}}
@if ($tanggapanModalOpen)
    <div
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70"
        role="dialog"
        aria-modal="true"
        x-transition:enter="transition-opacity ease-out duration-150"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
    >
        <div
            class="w-full max-w-md rounded-2xl bg-up-bg-surface border border-up-border p-5 space-y-4 shadow-2xl"
            @click.away="$wire.set('tanggapanModalOpen', false)"
        >
            <div class="flex items-center justify-between pb-3 border-b border-up-border">
                <h3 class="text-sm font-semibold text-up-text">Tanggapan Resmi Toko / Teknisi</h3>
                <button
                    type="button"
                    wire:click="$set('tanggapanModalOpen', false)"
                    class="w-11 h-11 flex items-center justify-center rounded-xl text-up-text-muted hover:text-up-text hover:bg-up-bg-hover cursor-pointer transition-colors"
                    aria-label="Tutup"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="space-y-2 text-xs">
                <label class="block font-semibold text-up-text-secondary">Respon Terhadap Ulasan Pelanggan:</label>
                <textarea
                    wire:model="adminTanggapanText"
                    rows="4"
                    placeholder="Terima kasih atas kepercayaannya terhadap layanan kami..."
                    class="w-full px-3.5 py-2.5 rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs focus:outline-none focus:border-up-primary"
                ></textarea>
            </div>

            <div class="pt-3 border-t border-up-border flex justify-end gap-2">
                <button
                    type="button"
                    wire:click="$set('tanggapanModalOpen', false)"
                    class="px-4 py-2.5 min-h-[44px] rounded-xl text-xs text-up-text-secondary hover:text-up-text bg-up-bg-muted cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="button"
                    wire:click="saveTanggapanReview"
                    class="px-4 py-2.5 min-h-[44px] rounded-xl text-xs font-semibold text-white bg-up-primary hover:bg-up-primary-dark cursor-pointer"
                >
                    Simpan Respon
                </button>
            </div>
        </div>
    </div>
@endif

{{-- FAQ Create/Edit Modal --}}
@if ($faqModalOpen)
    <div
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70"
        role="dialog"
        aria-modal="true"
        x-transition:enter="transition-opacity ease-out duration-150"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
    >
        <div
            class="w-full max-w-lg rounded-2xl bg-up-bg-surface border border-up-border p-5 space-y-4 shadow-2xl"
            @click.away="$wire.set('faqModalOpen', false)"
        >
            <div class="flex items-center justify-between pb-3 border-b border-up-border">
                <h3 class="text-sm font-semibold text-up-text">
                    {{ $faqForm['id'] ? 'Edit Pertanyaan & Jawaban' : 'Tambah FAQ Baru' }}
                </h3>
                <button
                    type="button"
                    wire:click="$set('faqModalOpen', false)"
                    class="w-11 h-11 flex items-center justify-center rounded-xl text-up-text-muted hover:text-up-text hover:bg-up-bg-hover cursor-pointer transition-colors"
                    aria-label="Tutup"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="space-y-3 text-xs">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-up-text-secondary uppercase tracking-wider mb-1">Kategori</label>
                        <select wire:model="faqForm.kategori" class="w-full px-3 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs focus:outline-none focus:border-up-primary">
                            <option value="garansi">Ketentuan Garansi</option>
                            <option value="servis">Prosedur Servis</option>
                            <option value="pengiriman">Pengiriman &amp; Packing</option>
                            <option value="part_original">Keaslian Suku Cadang</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-up-text-secondary uppercase tracking-wider mb-1">Urutan</label>
                        <input
                            type="number"
                            wire:model="faqForm.urutan"
                            class="w-full px-3 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs font-mono tabular-nums focus:outline-none focus:border-up-primary"
                        >
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-up-text-secondary uppercase tracking-wider mb-1">Pertanyaan</label>
                    <input
                        type="text"
                        wire:model="faqForm.pertanyaan"
                        placeholder="Apakah LCD baru bergaransi jika sudah dipasang lem?"
                        class="w-full px-3.5 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs focus:outline-none focus:border-up-primary"
                    >
                    @error('faqForm.pertanyaan') <span class="text-up-red text-[11px]">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block font-semibold text-up-text-secondary uppercase tracking-wider mb-1">Jawaban</label>
                    <textarea
                        wire:model="faqForm.jawaban"
                        rows="4"
                        placeholder="Jelaskan secara jelas dan transparan kepada konsumen..."
                        class="w-full px-3.5 py-2.5 rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-xs focus:outline-none focus:border-up-primary"
                    ></textarea>
                    @error('faqForm.jawaban') <span class="text-up-red text-[11px]">{{ $message }}</span> @enderror
                </div>

                <div class="pt-1">
                    <label class="flex items-center gap-2 min-h-[44px] cursor-pointer text-up-text">
                        <input type="checkbox" wire:model="faqForm.is_active" class="rounded border-up-border text-up-primary focus:ring-0">
                        <span>Status Aktif Tampil</span>
                    </label>
                </div>
            </div>

            <div class="pt-3 border-t border-up-border flex justify-end gap-2">
                <button
                    type="button"
                    wire:click="$set('faqModalOpen', false)"
                    class="px-4 py-2.5 min-h-[44px] rounded-xl text-xs text-up-text-secondary hover:text-up-text bg-up-bg-muted cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="button"
                    wire:click="saveFaq"
                    class="px-4 py-2.5 min-h-[44px] rounded-xl text-xs font-semibold text-white bg-up-primary hover:bg-up-primary-dark cursor-pointer"
                >
                    Simpan FAQ
                </button>
            </div>
        </div>
    </div>
@endif
