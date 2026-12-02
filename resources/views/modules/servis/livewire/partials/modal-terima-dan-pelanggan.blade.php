{{-- Modal: Terima Unit Servis --}}
@if($showTerimaModal)
    @teleport('body')
        <div class="ui-v2 fixed inset-0 z-50 flex items-center justify-center bg-slate-950/75 p-4" role="dialog" aria-modal="true" aria-label="Terima Unit Servis">
            <div class="w-full max-w-2xl bg-up-bg-surface p-6 rounded-3xl border border-up-border shadow-2xl relative max-h-[90vh] flex flex-col text-up-text">
                <div class="flex items-center justify-between gap-3 pb-4 mb-4 border-b border-up-border flex-shrink-0">
                    <h3 class="text-lg font-bold text-up-text">Terima Unit Servis</h3>
                    <button type="button" wire:click="$set('showTerimaModal', false)" class="min-w-[44px] min-h-[44px] sm:min-w-[32px] sm:min-h-[32px] text-up-text-muted hover:text-up-text cursor-pointer p-1 rounded-lg hover:bg-up-bg-hover flex items-center justify-center transition-colors" aria-label="Tutup dialog">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="overflow-y-auto pr-1 space-y-4 flex-1">
                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Pelanggan <span class="text-up-text-muted font-normal">(cari / isi data guest)</span></label>
                        <x-ui.customer-picker
                            wireModel="pelangganSearch"
                            selectAction="setPelangganServis"
                            addAction="openPelangganBaruServis"
                            :results="$pelangganCariServis"
                        />
                        @if($terimaForm['pelanggan_id'])
                            <button type="button" wire:click="setPelangganServis(null)" class="mt-1.5 inline-flex items-center gap-1 text-xs text-rose-600 dark:text-rose-400 hover:underline cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                <span>Lepaskan pelanggan terpilih</span>
                            </button>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Nama Pelanggan <span class="text-rose-500">*</span></label>
                            <input type="text" wire:model="terimaForm.nama_pelanggan" placeholder="Nama pemilik unit" class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-medium text-up-text min-h-[44px]" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">No. Telepon</label>
                            <input type="text" wire:model="terimaForm.telepon_pelanggan" placeholder="08xx-xxxx-xxxx" class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-medium text-up-text min-h-[44px]" />
                        </div>
                    </div>

                    <label class="flex items-center gap-2 text-xs text-up-text-secondary cursor-pointer select-none">
                        <input type="checkbox" wire:model="terimaForm.tambah_pelanggan_baru" class="rounded border-up-border text-up-primary focus:ring-up-primary" />
                        <span>Tambah data pelanggan baru ke Data Pelanggan (retail / non-tier) jika belum terdaftar</span>
                    </label>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Jenis Servis <span class="text-up-text-muted font-normal">(opsional)</span></label>
                            <input
                                type="text"
                                list="jenisServisList"
                                wire:model="terimaForm.jenis_servis_nama"
                                placeholder="Pilih dari daftar atau ketik manual (Ex: Ganti LCD)"
                                class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-medium text-up-text min-h-[44px]"
                            />
                            <datalist id="jenisServisList">
                                @foreach(($jenisServisList ?? []) as $j)
                                    <option value="{{ $j->nama }}"></option>
                                @endforeach
                            </datalist>
                            <p class="mt-1 text-xs text-up-text-muted">Opsional. Bisa pilih dari daftar atau ketik manual.</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Jenis HP <span class="text-rose-500">*</span></label>
                            <input
                                type="text"
                                list="tipeHpKompatibelList"
                                wire:model="terimaForm.jenis_hp"
                                placeholder="Pilih dari daftar atau ketik manual (Ex: iPhone 13)"
                                class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-medium text-up-text min-h-[44px]"
                            />
                            <datalist id="tipeHpKompatibelList">
                                @foreach(($tipeHpList ?? []) as $tipeHp)
                                    <option value="{{ $tipeHp->nama_tampilan }}"></option>
                                @endforeach
                            </datalist>
                            <p class="mt-1 text-xs text-up-text-muted">Bisa pilih dari daftar Tipe HP Kompatibel atau ketik manual.</p>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Seri / IMEI</label>
                        <input type="text" wire:model="terimaForm.seri_hp" placeholder="Nomor seri / IMEI (opsional)" class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-medium text-up-text min-h-[44px]" />
                    </div>

                    {{-- Kunci Gadget --}}
                    <div class="p-3.5 rounded-2xl bg-up-bg-muted border border-up-border space-y-2">
                        <label class="block text-xs font-semibold text-up-text-secondary">Kunci Gadget <span class="text-up-text-muted font-normal">(opsional, terenkripsi)</span></label>
                        <select wire:model.live="terimaForm.tipe_kunci" class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-medium text-up-text min-h-[44px]">
                            <option value="">&mdash; Tidak ada / default &mdash;</option>
                            <option value="pola">Pola (Swipe / Geser Pola)</option>
                            <option value="pin">PIN (4-6 digit)</option>
                            <option value="password">Password</option>
                            <option value="tidak_ada">Tidak ada</option>
                        </select>

                        @if(($terimaForm['tipe_kunci'] ?? '') === 'pola')
                            <div class="pt-2">
                                <x-ui.pattern-lock wire-model="terimaForm.kunci_terenkripsi" :dark="true" />
                            </div>
                        @elseif(($terimaForm['tipe_kunci'] ?? '') === 'pin' || ($terimaForm['tipe_kunci'] ?? '') === 'password')
                            <div class="relative pt-1" x-data="{ showPassword: false }">
                                <input
                                    :type="showPassword ? 'text' : 'password'"
                                    wire:model="terimaForm.kunci_terenkripsi"
                                    placeholder="Masukkan PIN / password — aman terenkripsi"
                                    class="ui-input-native w-full pl-3.5 pr-11 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-medium text-up-text min-h-[44px]"
                                />
                                <button
                                    type="button"
                                    @click="showPassword = !showPassword"
                                    class="absolute right-2 top-1/2 -translate-y-1/2 min-w-[36px] min-h-[36px] flex items-center justify-center text-up-text-muted hover:text-up-text cursor-pointer"
                                    :title="showPassword ? 'Sembunyikan' : 'Lihat karakter'"
                                    aria-label="Toggle visibilitas sandi"
                                >
                                    <svg x-show="!showPassword" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    <svg x-show="showPassword" style="display: none;" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                                </button>
                            </div>
                        @endif
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Keluhan <span class="text-rose-500">*</span></label>
                        <textarea wire:model="terimaForm.keluhan" rows="2" placeholder="Deskripsi keluhan unit..." class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-medium text-up-text"></textarea>
                    </div>

                    {{-- Checklist Kondisi Fisik --}}
                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Kondisi Fisik Unit <span class="text-up-text-muted font-normal">(opsional)</span></label>
                        <div class="flex flex-wrap gap-2">
                            @php $fisikChecks = ['Layar', 'Body', 'Baterai', 'Kamera', 'Speaker', 'Watermark']; @endphp
                            @foreach($fisikChecks as $check)
                                <button
                                    type="button"
                                    @class([
                                        'px-3 py-1.5 rounded-lg text-xs font-semibold border transition-colors cursor-pointer active:scale-95',
                                        'bg-up-primary text-up-primary-fg border-up-primary' => in_array($check, $terimaForm['kondisi_fisik'] ?? [], true),
                                        'bg-up-bg-muted text-up-text-secondary border-up-border hover:bg-up-bg-hover' => !in_array($check, $terimaForm['kondisi_fisik'] ?? [], true),
                                    ])
                                    wire:click="toggleKondisiFisik('{{ $check }}')"
                                >{{ $check }}</button>
                            @endforeach
                        </div>
                        <p class="text-xs text-up-text-muted mt-1.5">Langkah 1 dari 2 &mdash; centang bagian yang bermasalah/bercacat.</p>
                    </div>

                    {{-- Foto Unit --}}
                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">
                            Foto Unit <span class="text-up-text-muted font-normal">(opsional &mdash; depan, belakang, layar)</span>
                        </label>
                        <div class="grid grid-cols-3 gap-2" x-init="photoIndex = 0">
                            @foreach($photoInputs as $idx => $foto)
                                <div class="relative aspect-square rounded-xl border border-dashed border-up-border bg-up-bg-muted overflow-hidden flex items-center justify-center">
                                    @if($foto)
                                        <img src="{{ $foto }}" alt="Foto {{ $idx + 1 }}" class="w-full h-full object-cover">
                                        <button
                                            type="button"
                                            wire:click="removeFoto({{ $idx }})"
                                            class="absolute top-1.5 right-1.5 w-7 h-7 rounded-full bg-slate-950/80 text-white hover:bg-rose-600 flex items-center justify-center cursor-pointer"
                                            aria-label="Hapus foto {{ $idx + 1 }}"
                                        >
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>
                                        <span class="absolute bottom-1.5 left-1.5 text-xs font-bold text-white bg-slate-950/75 px-1.5 py-0.5 rounded">
                                            Foto {{ $idx + 1 }}
                                        </span>
                                    @else
                                        <div class="absolute inset-0 flex flex-col">
                                            <label class="flex-1 flex flex-col items-center justify-center gap-1 cursor-pointer">
                                                <input
                                                    type="file"
                                                    accept="image/*"
                                                    capture="environment"
                                                    class="absolute inset-0 opacity-0 cursor-pointer"
                                                    @change="
                                                        const file = $event.target.files[0];
                                                        if (file) {
                                                            const reader = new FileReader();
                                                            reader.onload = (e) => { $wire.handleFotoUpload({{ $idx }}, e.target.result); };
                                                            reader.readAsDataURL(file);
                                                        }
                                                    "
                                                />
                                                <svg class="w-7 h-7 text-up-text-muted pointer-events-none" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                                                </svg>
                                                <span class="text-xs text-up-text-muted">Kamera</span>
                                            </label>
                                            <label class="w-full py-1.5 text-center bg-up-bg-surface hover:bg-up-bg-hover border-t border-up-border text-xs font-semibold text-up-text-secondary cursor-pointer">
                                                <input
                                                    type="file"
                                                    accept="image/*"
                                                    class="absolute inset-0 opacity-0 cursor-pointer"
                                                    @change="
                                                        const file = $event.target.files[0];
                                                        if (file) {
                                                            const reader = new FileReader();
                                                            reader.onload = (e) => { $wire.handleFotoUpload({{ $idx }}, e.target.result); };
                                                            reader.readAsDataURL(file);
                                                        }
                                                    "
                                                />
                                                Galeri
                                            </label>
                                        </div>
                                        <span class="absolute top-1.5 left-1.5 text-xs text-up-text-muted">Foto {{ $idx + 1 }}</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                        <p class="text-xs mt-1.5 {{ $fotoCount > 0 ? 'text-emerald-600 dark:text-emerald-400 font-semibold' : 'text-up-text-muted' }}">
                            {{ $fotoCount }}/3 foto terisi &mdash; Langkah 2 dari 2; boleh dikosongkan.
                        </p>
                    </div>

                    {{-- Estimasi Biaya Langsung di Penerimaan --}}
                    <div class="pt-3 border-t border-up-border space-y-3">
                        <div class="flex items-center justify-between p-3 rounded-2xl bg-up-bg-muted border border-up-border gap-3">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="w-8 h-8 rounded-xl bg-up-primary/15 text-up-primary flex items-center justify-center font-bold text-xs shrink-0">Rp</span>
                                <div class="min-w-0">
                                    <div class="text-xs font-bold text-up-text flex items-center gap-1.5 flex-wrap">
                                        <span>Sertakan Estimasi Biaya Langsung</span>
                                        <span class="text-xs px-1.5 py-0.5 rounded bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 font-semibold">Cepat</span>
                                    </div>
                                    <div class="text-xs text-up-text-muted">Rincikan jasa/part di awal agar konsumen bisa langsung menyetujui biaya.</div>
                                </div>
                            </div>
                            <button
                                type="button"
                                wire:click="toggleTerimaEstimasi"
                                aria-label="Toggle estimasi biaya langsung"
                                class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors cursor-pointer {{ $terimaSertakanEstimasi ? 'bg-up-primary' : 'bg-slate-300 dark:bg-white/15' }}"
                            >
                                <span class="inline-block h-4 w-4 transform rounded-full bg-white transition-transform {{ $terimaSertakanEstimasi ? 'translate-x-6' : 'translate-x-1' }}"></span>
                            </button>
                        </div>

                        @if($terimaSertakanEstimasi)
                            <div class="p-3.5 rounded-2xl bg-up-bg-muted border border-up-border space-y-3">
                                <div class="flex items-center justify-between gap-2 flex-wrap">
                                    <span class="text-xs font-bold text-up-text uppercase tracking-wider">Item Estimasi Awal</span>
                                    <div class="flex gap-2">
                                        <button type="button" wire:click="addTerimaEstimasiRow('jasa')" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-emerald-500/12 hover:bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 text-xs font-semibold border border-emerald-500/30 cursor-pointer">+ Jasa</button>
                                        <button type="button" wire:click="addTerimaEstimasiRow('part')" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-up-primary/12 hover:bg-up-primary/20 text-up-primary text-xs font-semibold border border-up-primary/30 cursor-pointer">+ Part</button>
                                    </div>
                                </div>

                                <div class="space-y-2.5">
                                    @forelse($terimaEstimasiItems as $idx => $row)
                                        <div class="p-2.5 rounded-xl bg-up-bg-surface border border-up-border space-y-2">
                                            <div class="grid grid-cols-12 gap-2 items-center">
                                                <div class="col-span-3 sm:col-span-2">
                                                    <span @class([
                                                        'inline-block w-full text-center py-1 text-xs font-bold rounded-lg border uppercase',
                                                        'bg-emerald-500/12 text-emerald-700 dark:text-emerald-300 border-emerald-500/30' => ($row['tipe'] ?? '') === 'jasa',
                                                        'bg-up-primary/12 text-up-primary border-up-primary/30' => ($row['tipe'] ?? '') === 'part',
                                                    ])>
                                                        {{ $row['tipe'] ?? 'jasa' }}
                                                    </span>
                                                </div>

                                                <div class="col-span-9 sm:col-span-4">
                                                    @if(($row['tipe'] ?? '') === 'part')
                                                        <div class="relative">
                                                            <input type="text"
                                                                   wire:model="terimaEstimasiItems.{{ $idx }}.produk_nama"
                                                                   wire:click="bukaPencarianProduk({{ $idx }}, 'servis_terima_estimasi')"
                                                                   class="ui-input-native w-full px-2.5 py-1.5 pr-8 rounded-lg bg-up-bg-input border border-up-border text-base sm:text-xs font-medium text-up-text cursor-pointer"
                                                                   placeholder="Cari part..."
                                                                   readonly>
                                                            @if($row['produk_id'])
                                                                <button type="button" wire:click="resetTerimaEstimasiPartRow({{ $idx }})" class="absolute right-2 top-1/2 -translate-y-1/2 text-up-text-muted hover:text-up-text cursor-pointer" title="Hapus part">
                                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                                                </button>
                                                            @else
                                                                <button type="button" wire:click="bukaPencarianProduk({{ $idx }}, 'servis_terima_estimasi')" class="absolute right-2 top-1/2 -translate-y-1/2 text-up-text-muted hover:text-up-text cursor-pointer" title="Cari Part">
                                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                                                </button>
                                                            @endif
                                                        </div>
                                                    @else
                                                        <select wire:model.live="terimaEstimasiItems.{{ $idx }}.jenis_servis_id" class="ui-input-native w-full px-2 py-1.5 rounded-lg bg-up-bg-input border border-up-border text-base sm:text-xs font-medium text-up-text">
                                                            <option value="">&mdash; Template Jasa &mdash;</option>
                                                            @foreach($jenisServisList as $j)
                                                                <option value="{{ $j->id }}">{{ $j->nama }} (Rp {{ number_format($j->biaya_jasa ?? 0, 0, ',', '.') }})</option>
                                                            @endforeach
                                                        </select>
                                                    @endif
                                                </div>

                                                <div class="col-span-10 sm:col-span-5">
                                                    <input type="text" wire:model="terimaEstimasiItems.{{ $idx }}.nama_item" placeholder="Deskripsi item..." class="ui-input-native w-full px-2.5 py-1.5 rounded-lg bg-up-bg-input border border-up-border text-base sm:text-xs font-medium text-up-text" />
                                                </div>

                                                <div class="col-span-2 sm:col-span-1 text-right">
                                                    <button type="button" wire:click="removeTerimaEstimasiRow({{ $idx }})" class="text-rose-500 hover:text-rose-700 cursor-pointer p-1" title="Hapus baris" aria-label="Hapus baris">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                                    </button>
                                                </div>
                                            </div>

                                            <div class="grid grid-cols-12 gap-2 items-center border-t border-up-border-subtle pt-1.5 text-xs">
                                                <div class="col-span-4 sm:col-span-3 flex items-center gap-1.5">
                                                    <span class="text-xs text-up-text-muted">Qty:</span>
                                                    <input type="number" min="1" wire:model.live.debounce.300ms="terimaEstimasiItems.{{ $idx }}.qty" class="ui-input-native w-16 px-2 py-1 rounded-lg bg-up-bg-input border border-up-border text-base sm:text-xs font-bold font-mono tabular-nums text-center text-up-text" />
                                                </div>
                                                <div class="col-span-8 sm:col-span-4 flex items-center gap-1.5">
                                                    <span class="text-xs text-up-text-muted">Harga:</span>
                                                    <input
                                                        type="text"
                                                        inputmode="numeric"
                                                        x-format-number
                                                        wire:model.live.debounce.350ms="terimaEstimasiItems.{{ $idx }}.harga"
                                                        placeholder="0"
                                                        @if(($row['tipe'] ?? '') === 'part' && ! $canEditHargaPart) readonly @endif
                                                        class="ui-input-native w-full px-2 py-1 rounded-lg bg-up-bg-input border border-up-border text-base sm:text-xs font-bold font-mono tabular-nums text-up-text {{ (($row['tipe'] ?? '') === 'part' && ! $canEditHargaPart) ? 'opacity-75 cursor-not-allowed' : '' }}"
                                                    />
                                                </div>
                                                <div class="col-span-12 sm:col-span-5 text-right font-bold font-mono tabular-nums text-up-text">
                                                    <span class="text-xs text-up-text-muted font-sans font-normal mr-1">Subtotal:</span>
                                                    Rp {{ number_format($row['subtotal'] ?? 0, 0, ',', '.') }}
                                                </div>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="text-center py-3 text-xs text-up-text-muted">
                                            Belum ada baris item estimasi. Klik "+ Jasa" atau "+ Part" di atas.
                                        </div>
                                    @endforelse
                                </div>

                                <div class="flex items-center justify-between pt-3 border-t border-up-border">
                                    <span class="text-xs font-bold text-up-text-secondary">Total Estimasi Awal</span>
                                    <span class="text-base font-bold font-mono tabular-nums text-emerald-600 dark:text-emerald-400">
                                        Rp {{ number_format($terimaEstimasiBiaya, 0, ',', '.') }}
                                    </span>
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-up-text-secondary mb-1">Catatan Estimasi <span class="text-up-text-muted font-normal">(opsional)</span></label>
                                    <input type="text" wire:model="terimaEstimasiAlasan" placeholder="Catatan estimasi untuk konsumen (misal: pengerjaan 1 hari)..." class="ui-input-native w-full px-3 py-2 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-medium text-up-text" />
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    <div>
                                        <label class="block text-xs font-semibold text-up-text-muted mb-1">SLA Batas Waktu (Menit):</label>
                                        <input type="number" min="15" step="15" wire:model="terimaEstimasiBatasWaktu" placeholder="120" class="ui-input-native w-full px-2.5 py-1.5 rounded-lg bg-up-bg-input border border-up-border text-base sm:text-xs font-bold font-mono tabular-nums text-up-text" />
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-up-text-muted mb-1">Opsi Overdue:</label>
                                        <select wire:model="terimaEstimasiAutoCancel" class="ui-input-native w-full px-2.5 py-1.5 rounded-lg bg-up-bg-input border border-up-border text-base sm:text-xs font-medium text-up-text">
                                            <option value="0">Peringatan Manual</option>
                                            <option value="1">Auto-Cancel Sistem</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="space-y-1.5">
                                    <label class="block text-xs font-semibold text-up-text-secondary">Status Persetujuan Awal Konsumen:</label>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                        <label class="flex items-center gap-2 p-2.5 rounded-xl border cursor-pointer text-xs transition-colors {{ $terimaEstimasiMode === 'menunggu_approval' ? 'bg-amber-500/12 border-amber-500/40 text-amber-700 dark:text-amber-300 font-semibold' : 'bg-up-bg-surface border-up-border text-up-text-secondary' }}">
                                            <input type="radio" value="menunggu_approval" wire:model.live="terimaEstimasiMode" class="sr-only" />
                                            <span>Menunggu Approval (Kirim Link)</span>
                                        </label>
                                        <label class="flex items-center gap-2 p-2.5 rounded-xl border cursor-pointer text-xs transition-colors {{ $terimaEstimasiMode === 'disetujui' ? 'bg-emerald-500/12 border-emerald-500/40 text-emerald-700 dark:text-emerald-300 font-semibold' : 'bg-up-bg-surface border-up-border text-up-text-secondary' }}">
                                            <input type="radio" value="disetujui" wire:model.live="terimaEstimasiMode" class="sr-only" />
                                            <span>Langsung Disetujui di Konter</span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="flex gap-3 pt-4 border-t border-up-border mt-4 flex-shrink-0">
                    <button type="button" wire:click="$set('showTerimaModal', false)" class="flex-1 py-2.5 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text-secondary font-semibold text-xs cursor-pointer min-h-[44px]">Batal</button>
                    <button type="button" wire:click="simpanTerima" class="flex-1 py-2.5 rounded-xl bg-up-primary hover:bg-up-primary-dark text-up-primary-fg font-bold text-xs shadow-sm cursor-pointer min-h-[44px]">Simpan &amp; Terima Unit</button>
                </div>
            </div>
        </div>
    @endteleport
@endif

{{-- Modal: Quick-Add Pelanggan Baru --}}
@if($showPelangganBaruModal)
    @teleport('body')
        <div class="ui-v2 fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/75 p-4 overflow-y-auto" role="dialog" aria-modal="true" aria-label="Tambah Pelanggan Baru Servis">
            <div class="w-full max-w-lg bg-up-bg-surface p-6 rounded-3xl border border-up-border shadow-2xl relative my-auto text-up-text">
                <div class="flex items-center justify-between gap-3 pb-4 mb-4 border-b border-up-border">
                    <h3 class="text-lg font-bold text-up-text">+ Pelanggan Baru Servis</h3>
                    <button type="button" wire:click="$set('showPelangganBaruModal', false)" class="min-w-[44px] min-h-[44px] sm:min-w-[32px] sm:min-h-[32px] text-up-text-muted hover:text-up-text cursor-pointer flex items-center justify-center p-1 rounded-lg hover:bg-up-bg-hover" aria-label="Tutup">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="space-y-3.5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Nama <span class="text-rose-500">*</span></label>
                            <input type="text" wire:model="pelangganBaruForm.nama" placeholder="Nama pelanggan" class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-medium text-up-text min-h-[44px]" />
                            @error('pelangganBaruForm.nama') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Telepon <span class="text-rose-500">*</span></label>
                            <input type="text" wire:model="pelangganBaruForm.telepon" placeholder="08xx / +62xx" class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-medium text-up-text min-h-[44px]" />
                            @error('pelangganBaruForm.telepon') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Email (opsional)</label>
                            <input type="email" wire:model="pelangganBaruForm.email" placeholder="email@contoh.com" class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-medium text-up-text min-h-[44px]" />
                            @error('pelangganBaruForm.email') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Tipe Konsumen</label>
                            <select wire:model.live="pelangganBaruForm.tipe_konsumen" class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs text-up-text min-h-[44px]">
                                <option value="retail">Retail / Konsumen Akhir</option>
                                <option value="reseller">Reseller</option>
                                <option value="agen">Mitra Agen B2B</option>
                            </select>
                        </div>
                    </div>

                    @if(($pelangganBaruForm['tipe_konsumen'] ?? '') === 'agen')
                        <div>
                            <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Kode Agen (Opsional)</label>
                            <input type="text" wire:model="pelangganBaruForm.kode_agen" placeholder="Otomatis AGN-XXXX jika kosong" class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-medium uppercase text-up-text min-h-[44px]" />
                        </div>
                    @endif

                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Kode Referral (opsional)</label>
                        <input type="text" wire:model="pelangganBaruForm.referral_kode" placeholder="Kode referral pengajak" class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-medium uppercase text-up-text min-h-[44px]" />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Alamat</label>
                        <textarea wire:model="pelangganBaruForm.alamat" rows="2" placeholder="Alamat (opsional)" class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-medium text-up-text"></textarea>
                    </div>

                    <p class="text-xs text-up-text-muted">Disimpan via <strong class="text-up-primary">PelangganService</strong> &mdash; tersinkronisasi otomatis dengan CRM &amp; POS.</p>
                </div>

                <div class="flex gap-3 pt-4 border-t border-up-border mt-5">
                    <button type="button" wire:click="$set('showPelangganBaruModal', false)" class="flex-1 py-2.5 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text-secondary font-semibold text-xs cursor-pointer min-h-[44px]">Batal</button>
                    <button type="button" wire:click="simpanPelangganBaruServis" class="flex-1 py-2.5 rounded-xl bg-up-primary hover:bg-up-primary-dark text-up-primary-fg font-bold text-xs shadow-sm cursor-pointer min-h-[44px]">Simpan Pelanggan</button>
                </div>
            </div>
        </div>
    @endteleport
@endif

{{-- Modal: Intake & Pemeriksaan Fisik Booking Online --}}
@if($showIntakeBookingModal)
    @teleport('body')
        <div class="ui-v2 fixed inset-0 z-50 flex items-center justify-center bg-slate-950/75 p-4" role="dialog" aria-modal="true" aria-label="Pemeriksaan Fisik dan Penerimaan Unit">
            <div class="w-full max-w-2xl bg-up-bg-surface p-6 rounded-3xl border border-up-border shadow-2xl relative max-h-[90vh] flex flex-col text-up-text">
                <div class="flex items-center justify-between gap-3 pb-4 mb-4 border-b border-up-border flex-shrink-0">
                    <div>
                        <h3 class="text-base font-bold text-up-text">Pemeriksaan Fisik &amp; Penerimaan Unit</h3>
                        <p class="text-xs text-up-text-muted mt-0.5">Verifikasi fisik unit saat diserahkan langsung oleh konsumen di gerai (Tiket: {{ $intakeForm['no_tiket'] }})</p>
                    </div>
                    <button type="button" wire:click="$set('showIntakeBookingModal', false)" class="min-w-[44px] min-h-[44px] sm:min-w-[32px] sm:min-h-[32px] text-up-text-muted hover:text-up-text cursor-pointer flex items-center justify-center p-1 rounded-lg hover:bg-up-bg-hover" aria-label="Tutup">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="overflow-y-auto pr-1 flex-1 space-y-4">
                    <div class="p-3.5 rounded-2xl bg-up-bg-muted border border-up-border grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        <div>
                            <span class="text-xs text-up-text-muted uppercase font-semibold">Pemilik / Pengaju</span>
                            <p class="font-bold text-up-text mt-0.5">{{ $intakeForm['nama_pelanggan'] ?: 'Pelanggan Umum' }}</p>
                            <p class="text-up-text-secondary font-mono mt-0.5">{{ $intakeForm['telepon_pelanggan'] ?: '-' }}</p>
                        </div>
                        <div>
                            <span class="text-xs text-up-text-muted uppercase font-semibold">Keluhan Diajukan Online</span>
                            <p class="text-up-text-secondary mt-0.5">{{ $intakeForm['keluhan'] }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-up-text-secondary mb-1">Merek &amp; Model Aktual <span class="text-rose-500">*</span></label>
                            <input
                                type="text"
                                list="tipeHpKompatibelListIntake"
                                wire:model="intakeForm.jenis_hp"
                                class="ui-input-native w-full px-3 py-2 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs text-up-text min-h-[44px]"
                                placeholder="Pilih dari daftar atau ketik manual"
                            />
                            <datalist id="tipeHpKompatibelListIntake">
                                @foreach(($tipeHpList ?? []) as $tipeHp)
                                    <option value="{{ $tipeHp->nama_tampilan }}"></option>
                                @endforeach
                            </datalist>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-up-text-secondary mb-1">Seri / Warna / No. IMEI</label>
                            <input
                                type="text"
                                wire:model="intakeForm.seri_hp"
                                class="ui-input-native w-full px-3 py-2 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs text-up-text min-h-[44px]"
                                placeholder="Contoh: Sierra Blue / IMEI"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-up-text-secondary mb-1">Kategori Layanan Servis</label>
                            <select wire:model="intakeForm.jenis_servis_id" class="ui-input-native w-full px-3 py-2 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs text-up-text min-h-[44px]">
                                <option value="">-- Pilih Kategori --</option>
                                @foreach($jenisServisList as $js)
                                    <option value="{{ $js->id }}">{{ $js->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-up-text-secondary mb-1">Teknisi Penerima / Ditugaskan</label>
                            <select wire:model="intakeForm.teknisi_id" class="ui-input-native w-full px-3 py-2 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs text-up-text min-h-[44px]">
                                <option value="">-- Pilih Teknisi --</option>
                                @foreach($teknisiList as $tek)
                                    <option value="{{ $tek->id }}">{{ $tek->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-up-bg-muted border border-up-border space-y-2">
                        <label class="block text-xs font-semibold text-up-text-secondary">Kunci Layar Gadget</label>
                        <select wire:model.live="intakeForm.tipe_kunci" class="ui-input-native w-full px-3 py-2 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs text-up-text min-h-[44px]">
                            <option value="">&mdash; Tidak ada / default &mdash;</option>
                            <option value="pola">Pola (Swipe / Geser Titik)</option>
                            <option value="pin">PIN Angka</option>
                            <option value="password">Password</option>
                            <option value="tidak_ada">Tidak Ada Kunci</option>
                        </select>

                        @if(($intakeForm['tipe_kunci'] ?? '') === 'pola')
                            <div class="pt-2">
                                <x-ui.pattern-lock wire-model="intakeForm.kunci_terenkripsi" :dark="true" />
                            </div>
                        @elseif(in_array($intakeForm['tipe_kunci'] ?? '', ['pin', 'password'], true))
                            <div class="pt-1">
                                <input
                                    type="text"
                                    wire:model="intakeForm.kunci_terenkripsi"
                                    placeholder="Masukkan nilai {{ strtoupper($intakeForm['tipe_kunci']) }}"
                                    class="ui-input-native w-full px-3 py-2 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs text-up-text min-h-[44px]"
                                />
                            </div>
                        @endif
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Checklist Kondisi Fisik Aktual (Saat Diterima Teknisi)</label>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                            @foreach([
                                'Layar lecet / gores',
                                'Layar retak / pecah',
                                'LCD garis / tompel',
                                'Touchscreen sebagian error',
                                'Bodi / casing dent baret',
                                'Backdoor retak / renggang',
                                'Tombol power/vol macet',
                                'Port charger longgar/kotor',
                                'Kamera buram / retak',
                                'Indikasi bekas air / lembap',
                                'Kondisi mati total saat terima',
                            ] as $itemFisik)
                                <label class="flex items-center gap-2 p-2 rounded-xl border cursor-pointer text-xs transition-colors {{ in_array($itemFisik, $intakeForm['kondisi_fisik'] ?? []) ? 'bg-amber-500/12 border-amber-500/40 text-amber-700 dark:text-amber-300 font-semibold' : 'bg-up-bg-muted border-up-border text-up-text-secondary' }}">
                                    <input
                                        type="checkbox"
                                        wire:click="toggleIntakeKondisiFisik('{{ $itemFisik }}')"
                                        {{ in_array($itemFisik, $intakeForm['kondisi_fisik'] ?? []) ? 'checked' : '' }}
                                        class="rounded border-up-border text-up-primary focus:ring-up-primary"
                                    />
                                    <span>{{ $itemFisik }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Kelengkapan Unit yang Diterima di Konter</label>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                            @foreach([
                                'Unit Batangan Saja',
                                'Kabel / Charger',
                                'Dus / Box Asli',
                                'SIM Tray / SIM Card',
                                'Softcase / Casing',
                            ] as $kel)
                                <label class="flex items-center gap-2 p-2 rounded-xl border cursor-pointer text-xs transition-colors {{ in_array($kel, $intakeForm['kelengkapan'] ?? []) ? 'bg-emerald-500/12 border-emerald-500/40 text-emerald-700 dark:text-emerald-300 font-semibold' : 'bg-up-bg-muted border-up-border text-up-text-secondary' }}">
                                    <input
                                        type="checkbox"
                                        wire:click="toggleIntakeKelengkapan('{{ $kel }}')"
                                        {{ in_array($kel, $intakeForm['kelengkapan'] ?? []) ? 'checked' : '' }}
                                        class="rounded border-up-border text-up-mint focus:ring-up-mint"
                                    />
                                    <span>{{ $kel }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1">Catatan Khusus Teknisi Saat Penerimaan</label>
                        <textarea
                            wire:model="intakeForm.catatan_intake"
                            rows="2"
                            placeholder="Misal: Diterima dalam keadaan baterai 0%, ada baret dalam di pojok kanan atas..."
                            class="ui-input-native w-full px-3 py-2 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs text-up-text"
                        ></textarea>
                    </div>
                </div>

                <div class="pt-4 mt-4 border-t border-up-border flex justify-end gap-2 flex-shrink-0">
                    <button
                        type="button"
                        wire:click="$set('showIntakeBookingModal', false)"
                        class="min-h-[44px] sm:min-h-[38px] px-4 py-2 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text-secondary font-semibold text-xs transition-colors cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        wire:click="simpanIntakeBooking"
                        class="min-h-[44px] sm:min-h-[38px] px-5 py-2 rounded-xl bg-up-primary hover:bg-up-primary-dark text-up-primary-fg font-bold text-xs transition-colors shadow-sm cursor-pointer flex items-center gap-1.5"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                        <span>Simpan &amp; Terima Fisik Unit</span>
                    </button>
                </div>
            </div>
        </div>
    @endteleport
@endif
