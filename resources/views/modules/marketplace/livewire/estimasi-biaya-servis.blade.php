<div class="max-w-6xl mx-auto px-4 sm:px-6 py-6 sm:py-10 space-y-8 sm:space-y-12">
    {{-- Header --}}
    <div class="rounded-3xl bg-slate-900 border border-slate-800 p-6 sm:p-10 text-white shadow-xl">
        <div class="max-w-2xl space-y-3">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-up-primary/90 text-white">
                <span class="w-1.5 h-1.5 rounded-full bg-up-mint"></span>
                <span>Kalkulator Transparan Teknisi</span>
            </span>
            <h1 class="text-2xl sm:text-4xl font-black tracking-tight leading-tight">
                Estimasi Biaya <span class="text-up-mint">Servis &amp; Suku Cadang</span>
            </h1>
            <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                Hitung simulasi total ongkos servis HP Anda sebelum datang ke toko. Jasa pengerjaan teknisi profesional + harga part transparan tanpa biaya tersembunyi.
            </p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        {{-- Left: Selection Form --}}
        <div class="lg:col-span-7 space-y-6">
            {{-- Step 1: Service Category --}}
            <div class="p-5 sm:p-6 rounded-3xl bg-up-bg-surface border border-up-border shadow-sm space-y-4">
                <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-up-primary">
                    <span class="w-6 h-6 rounded-full bg-up-primary/10 flex items-center justify-center">1</span>
                    <span>Pilih Kategori Kerusakan / Tindakan Servis</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    @foreach($listJenis as $jenis)
                        <button
                            type="button"
                            wire:click="selectJenis({{ $jenis->id }})"
                            class="p-3.5 min-h-[56px] rounded-2xl border text-left transition-[border-color,background-color,transform] duration-150 active:scale-[0.98] cursor-pointer flex flex-col justify-between space-y-2 {{ $selectedJenisServisId === $jenis->id ? 'bg-up-primary/10 border-up-primary text-up-text shadow-sm' : 'bg-up-bg-muted border-up-border hover:border-up-primary/40 text-up-text' }}"
                        >
                            <div class="font-bold text-xs sm:text-sm line-clamp-1">{{ $jenis->nama }}</div>
                            <div class="flex items-center justify-between text-[11px]">
                                <span class="text-up-text-muted">Jasa Teknisi:</span>
                                <span class="font-bold text-up-primary tabular-nums">Rp {{ number_format($jenis->biaya_jasa, 0, ',', '.') }}</span>
                            </div>
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Step 2: Gadget Model & Sparepart --}}
            <div class="p-5 sm:p-6 rounded-3xl bg-up-bg-surface border border-up-border shadow-sm space-y-4">
                <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-up-primary">
                    <span class="w-6 h-6 rounded-full bg-up-primary/10 flex items-center justify-center">2</span>
                    <span>Tipe Smartphone &amp; Suku Cadang Pengganti</span>
                </div>

                <div class="space-y-2">
                    <label for="gadget_model" class="block text-xs font-semibold text-up-text-secondary">
                        Ketik Model HP Anda (Contoh: iPhone 11, Samsung A52, Redmi Note 10):
                    </label>
                    <input
                        id="gadget_model"
                        type="text"
                        wire:model.live.debounce.300ms="gadgetModel"
                        placeholder="Ketik tipe atau seri gadget..."
                        class="w-full px-4 py-3 min-h-[44px] rounded-2xl bg-up-bg-muted border border-up-border text-base sm:text-sm text-up-text placeholder:text-up-text-muted focus:outline-none focus:border-up-primary focus:ring-2 focus:ring-up-primary/15"
                    >
                </div>

                @if($partCandidates->isNotEmpty())
                    <div class="space-y-2 pt-2">
                        <label class="block text-[11px] font-bold text-up-text-muted uppercase tracking-wider">Pilih Suku Cadang yang Cocok:</label>
                        <div class="space-y-2 max-h-60 overflow-y-auto pr-1">
                            @foreach($partCandidates as $cand)
                                <button
                                    type="button"
                                    wire:click="$set('selectedPartId', {{ $cand->id }})"
                                    class="w-full text-left p-3 min-h-[52px] rounded-xl border flex items-center justify-between gap-3 transition-colors cursor-pointer {{ $selectedPartId === $cand->id ? 'bg-up-mint/10 border-up-mint' : 'bg-up-bg-muted border-up-border hover:border-up-primary/40' }}"
                                >
                                    <div class="min-w-0 flex-1">
                                        <div class="text-xs font-bold text-up-text truncate">{{ $cand->nama }}</div>
                                        <div class="text-[11px] text-up-text-muted font-mono">SKU: {{ $cand->kode_produk }}</div>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <div class="text-xs font-black text-up-primary tabular-nums">Rp {{ number_format($cand->harga_jual_retail, 0, ',', '.') }}</div>
                                        <span class="inline-flex items-center gap-1 text-[11px] font-semibold {{ $selectedPartId === $cand->id ? 'text-up-mint' : 'text-up-text-muted' }}">
                                            @if($selectedPartId === $cand->id)
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                                <span>Terpilih</span>
                                            @else
                                                <span>+ Pasang Part</span>
                                            @endif
                                        </span>
                                    </div>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>

        {{-- Right: Sticky Quote Summary --}}
        <div class="lg:col-span-5 space-y-6 lg:sticky lg:top-24">
            <div class="p-6 rounded-3xl bg-up-bg-surface border border-up-border shadow-lg space-y-5">
                <div class="border-b border-up-border pb-4">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-up-text-muted">Ringkasan Estimasi Biaya</span>
                    <h2 class="text-xl font-black text-up-text mt-1">{{ $webConfig['store_name'] ?? config('app.name', 'Store') }} Service Quote</h2>
                </div>

                <div class="space-y-3 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-up-text-secondary">Tindakan / Layanan:</span>
                        <span class="font-bold text-up-text text-right max-w-[200px] truncate">
                            {{ $activeJenis?->nama ?: '(Belum Memilih)' }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between">
                        <span class="text-up-text-secondary">Ongkos Jasa Teknisi:</span>
                        <span class="font-bold text-up-text tabular-nums">
                            Rp {{ number_format($biayaJasa, 0, ',', '.') }}
                        </span>
                    </div>

                    <div class="flex items-start justify-between gap-2">
                        <span class="text-up-text-secondary">Komponen Part:</span>
                        <div class="text-right">
                            <span class="font-bold text-up-text block tabular-nums">
                                {{ $selectedPart ? 'Rp ' . number_format($biayaPart, 0, ',', '.') : 'Belum Memilih' }}
                            </span>
                            @if($selectedPart)
                                <span class="text-[11px] text-up-text-muted truncate block max-w-[180px]">{{ $selectedPart->nama }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-up-mint">
                        <span>Garansi Toko Resmi:</span>
                        <span class="font-bold tabular-nums">{{ $activeJenis?->durasi_garansi_hari ?? 7 }} Hari Garansi</span>
                    </div>
                </div>

                <div class="pt-4 border-t border-up-border flex items-center justify-between">
                    <div>
                        <span class="text-[11px] text-up-text-muted block">Total Perkiraan Biaya:</span>
                        <div class="text-2xl font-black text-up-primary tabular-nums">
                            Rp {{ number_format($totalEstimasi, 0, ',', '.') }}
                        </div>
                    </div>
                </div>

                <div class="space-y-2 pt-2">
                    @php
                        $storeName = $webConfig['store_name'] ?? config('app.name', 'Toko');
                        $msgWa = "Halo {$storeName}, saya menghitung estimasi servis di website:\n- Layanan: " . ($activeJenis?->nama ?? '-') . "\n- Gadget: " . ($gadgetModel ?: '-') . "\n- Part: " . ($selectedPart?->nama ?? 'Tanpa Part') . "\n- Total Estimasi: Rp " . number_format($totalEstimasi, 0, ',', '.') . "\nMohon konfirmasi ketersediaan teknisi dan jadwal servis.";
                        $waPhone = preg_replace('/[^0-9]/', '', $webConfig['store_phone'] ?? '628123456789');
                    @endphp
                    <a
                        href="https://wa.me/{{ $waPhone }}?text={{ urlencode($msgWa) }}"
                        target="_blank"
                        class="w-full py-3.5 px-4 rounded-2xl bg-up-primary hover:bg-up-primary-dark text-white font-bold text-xs sm:text-sm text-center shadow-sm shadow-up-primary/25 transition-[background-color,transform] duration-150 active:scale-[0.98] flex items-center justify-center gap-2 min-h-[48px] cursor-pointer"
                    >
                        <span>Konsultasi &amp; Booking Jadwal</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </a>

                    <a
                        href="{{ route('servis.booking') }}"
                        class="w-full py-2.5 min-h-[44px] text-center text-xs text-up-text-secondary hover:text-up-primary font-semibold inline-flex items-center justify-center gap-1 transition-colors"
                    >
                        <span>Isi Form Booking Servis Online</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
