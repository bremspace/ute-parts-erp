{{-- Modal: Input Rincian Estimasi Biaya --}}
@if($showEstimasiModal)
    @teleport('body')
        <div class="ui-v2 fixed inset-0 z-50 flex items-center justify-center bg-slate-950/75 p-4" role="dialog" aria-modal="true" aria-label="Input Rincian Estimasi Biaya">
            <div class="w-full max-w-2xl bg-up-bg-surface p-6 rounded-3xl border border-up-border shadow-2xl relative max-h-[90vh] flex flex-col text-up-text">
                <div class="flex items-center justify-between gap-3 pb-4 mb-4 border-b border-up-border flex-shrink-0">
                    <div>
                        <h3 class="text-lg font-bold text-up-text">Input Rincian Estimasi Biaya</h3>
                        <p class="text-xs text-up-text-muted">Rincian item jasa &amp; sparepart yang diajukan ke konsumen</p>
                    </div>
                    <button type="button" wire:click="$set('showEstimasiModal', false)" class="min-w-[44px] min-h-[44px] sm:min-w-[32px] sm:min-h-[32px] text-up-text-muted hover:text-up-text cursor-pointer flex items-center justify-center p-1 rounded-lg hover:bg-up-bg-hover transition-colors" aria-label="Tutup">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="overflow-y-auto pr-1 flex-1 space-y-4">
                    {{-- Tabel Item Estimasi --}}
                    <div class="p-3.5 rounded-2xl bg-up-bg-muted border border-up-border space-y-3">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <span class="text-xs font-bold text-up-text uppercase tracking-wider">Daftar Item Estimasi</span>
                            <div class="flex gap-2">
                                <button
                                    type="button"
                                    wire:click="addEstimasiRow('jasa')"
                                    class="min-h-[36px] px-3 py-1 rounded-lg bg-emerald-500/12 hover:bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 text-xs font-semibold border border-emerald-500/30 cursor-pointer"
                                >+ Tambah Jasa</button>
                                <button
                                    type="button"
                                    wire:click="addEstimasiRow('part')"
                                    class="min-h-[36px] px-3 py-1 rounded-lg bg-up-primary/12 hover:bg-up-primary/20 text-up-primary text-xs font-semibold border border-up-primary/30 cursor-pointer"
                                >+ Tambah Part</button>
                            </div>
                        </div>

                        <div class="space-y-2.5">
                            @forelse($estimasiItems as $idx => $row)
                                <div class="p-3 rounded-xl bg-up-bg-surface border border-up-border space-y-2">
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
                                                           wire:model="estimasiItems.{{ $idx }}.produk_nama"
                                                           wire:click="bukaPencarianProduk({{ $idx }}, 'servis_estimasi')"
                                                           class="ui-input-native w-full px-2.5 py-1.5 pr-8 rounded-lg bg-up-bg-input border border-up-border text-base sm:text-xs font-medium text-up-text cursor-pointer"
                                                           placeholder="Klik untuk cari produk..."
                                                           readonly>
                                                    @if($row['produk_id'])
                                                        <button type="button"
                                                                wire:click="resetEstimasiPartRow({{ $idx }})"
                                                                class="absolute right-2 top-1/2 -translate-y-1/2 text-up-text-muted hover:text-up-text cursor-pointer"
                                                                title="Hapus pilihan produk">
                                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                                            </svg>
                                                        </button>
                                                    @else
                                                        <button type="button"
                                                                wire:click="bukaPencarianProduk({{ $idx }}, 'servis_estimasi')"
                                                                class="absolute right-2 top-1/2 -translate-y-1/2 text-up-text-muted hover:text-up-text cursor-pointer"
                                                                title="Cari Produk">
                                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                                            </svg>
                                                        </button>
                                                    @endif
                                                </div>
                                            @else
                                                <select
                                                    wire:model.live="estimasiItems.{{ $idx }}.jenis_servis_id"
                                                    class="ui-input-native w-full px-2 py-1.5 rounded-lg bg-up-bg-input border border-up-border text-base sm:text-xs font-medium text-up-text"
                                                >
                                                    <option value="">&mdash; Template Jasa (Opsional) &mdash;</option>
                                                    @foreach($jenisServisList as $j)
                                                        <option value="{{ $j->id }}">
                                                            {{ $j->nama }} (Rp {{ number_format($j->biaya_jasa ?? 0, 0, ',', '.') }})
                                                        </option>
                                                    @endforeach
                                                </select>
                                            @endif
                                        </div>

                                        <div class="col-span-10 sm:col-span-5">
                                            <input
                                                type="text"
                                                wire:model="estimasiItems.{{ $idx }}.nama_item"
                                                placeholder="Deskripsi item..."
                                                class="ui-input-native w-full px-2.5 py-1.5 rounded-lg bg-up-bg-input border border-up-border text-base sm:text-xs font-medium text-up-text"
                                            />
                                        </div>

                                        <div class="col-span-2 sm:col-span-1 text-right">
                                            <button
                                                type="button"
                                                wire:click="removeEstimasiRow({{ $idx }})"
                                                class="text-rose-500 hover:text-rose-700 cursor-pointer p-1.5 rounded-lg hover:bg-rose-500/10 inline-flex items-center justify-center"
                                                title="Hapus baris"
                                                aria-label="Hapus baris"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                            </button>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-12 gap-2 items-center border-t border-up-border-subtle pt-2 text-xs">
                                        <div class="col-span-4 sm:col-span-3 flex items-center gap-1.5">
                                            <span class="text-xs text-up-text-muted">Qty:</span>
                                            <input
                                                type="number"
                                                min="1"
                                                wire:model.live.debounce.300ms="estimasiItems.{{ $idx }}.qty"
                                                class="ui-input-native w-16 px-2 py-1 rounded-lg bg-up-bg-input border border-up-border text-base sm:text-xs font-bold font-mono tabular-nums text-center text-up-text"
                                            />
                                        </div>
                                        <div class="col-span-8 sm:col-span-4 flex items-center gap-1.5">
                                            <span class="text-xs text-up-text-muted">Harga:</span>
                                            <input
                                                type="text"
                                                inputmode="numeric"
                                                x-format-number
                                                wire:model.live.debounce.350ms="estimasiItems.{{ $idx }}.harga"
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
                                <div class="text-center py-4 text-xs text-up-text-muted">
                                    Belum ada baris item estimasi. Silakan tambah Jasa atau Part di atas.
                                </div>
                            @endforelse
                        </div>

                        <div class="flex items-center justify-between pt-3 border-t border-up-border">
                            <span class="text-xs font-bold text-up-text-secondary">Total Estimasi Biaya</span>
                            <span class="text-base font-bold font-mono tabular-nums text-emerald-600 dark:text-emerald-400">
                                Rp {{ number_format($estimasiBiaya, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    {{-- Konfigurasi SLA & Batas Waktu Pengerjaan --}}
                    <div class="p-3.5 rounded-2xl bg-up-bg-muted border border-up-border space-y-3">
                        <span class="text-xs font-bold text-up-text uppercase tracking-wider flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-up-primary" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>SLA &amp; Batas Waktu Pengerjaan Teknisi</span>
                        </span>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-start">
                            <div>
                                <label class="block text-xs font-medium text-up-text-secondary mb-1">Batas Waktu (Menit)</label>
                                <input
                                    type="number"
                                    min="15"
                                    step="15"
                                    wire:model="estimasiBatasWaktuMenit"
                                    placeholder="Contoh: 120"
                                    class="ui-input-native w-full px-3 py-2 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-bold font-mono tabular-nums text-up-text"
                                />
                                <span class="text-xs text-up-text-muted mt-1 block">Diambil dari master jasa atau sesuaikan</span>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-up-text-secondary mb-1">Garansi Custom (Hari)</label>
                                <input
                                    type="number"
                                    min="0"
                                    wire:model="estimasiDurasiGaransiCustom"
                                    placeholder="Default master (cth: 30)"
                                    class="ui-input-native w-full px-3 py-2 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-bold font-mono tabular-nums text-up-text"
                                />
                                <span class="text-xs text-up-text-muted mt-1 block">Kosongkan utk default. Khusus jasa: tanpa garansi.</span>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-up-text-secondary mb-1">Jika Batas Waktu Habis</label>
                                <select wire:model="estimasiAutoCancelOverdue" class="ui-input-native w-full px-3 py-2 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-medium text-up-text">
                                    <option value="0">Peringatan Manual (Tetap Berjalan)</option>
                                    <option value="1">Auto-Cancel &amp; Beritahu Konsumen</option>
                                </select>
                                <span class="text-xs text-up-text-muted mt-1 block">Opsi proteksi kepastian waktu pelanggan</span>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Catatan / Alasan Estimasi <span class="text-up-text-muted font-normal">(opsional)</span></label>
                        <textarea wire:model="estimasiAlasan" rows="2" placeholder="Catatan estimasi untuk konsumen (misal: estimasi pengerjaan 1-2 hari)..." class="ui-input-native w-full px-3 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-medium text-up-text"></textarea>
                        @error('estimasiAlasan')
                            <p class="text-xs text-rose-500 mt-1 font-medium">{{ $message }}</p>
                        @enderror
                        @error('estimasiBiaya')
                            <p class="text-xs text-rose-500 mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="p-3 rounded-xl bg-amber-500/10 border border-amber-500/30 text-xs text-amber-800 dark:text-amber-300 flex items-start gap-2">
                        <svg class="w-4 h-4 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                        </svg>
                        <span>Setelah disimpan, tiket masuk <strong>Menunggu Approval</strong> dan pelanggan dapat approve/reject via link publik tanpa login.</span>
                    </div>
                </div>

                <div class="flex gap-3 pt-4 border-t border-up-border mt-4 flex-shrink-0">
                    <button type="button" wire:click="$set('showEstimasiModal', false)" class="flex-1 py-2.5 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text-secondary font-semibold text-xs cursor-pointer min-h-[44px]">Batal</button>
                    <button
                        type="button"
                        wire:click="simpanEstimasi"
                        wire:loading.attr="disabled"
                        class="flex-1 py-2.5 rounded-xl bg-up-primary hover:bg-up-primary-dark text-up-primary-fg font-bold text-xs shadow-sm cursor-pointer min-h-[44px] flex items-center justify-center gap-2"
                    >
                        <span wire:loading.remove wire:target="simpanEstimasi">Simpan Estimasi</span>
                        <span wire:loading wire:target="simpanEstimasi" class="inline-flex items-center gap-1.5">
                            Menyimpan...
                        </span>
                    </button>
                </div>
            </div>
        </div>
    @endteleport
@endif

{{-- Modal: Input Progress Pengerjaan Teknisi --}}
@if($showProgressModal)
    @teleport('body')
        <div class="ui-v2 fixed inset-0 z-50 flex items-center justify-center bg-slate-950/75 p-4" role="dialog" aria-modal="true" aria-label="Unggah Progres Pengerjaan">
            <div class="w-full max-w-lg bg-up-bg-surface p-6 rounded-3xl border border-up-border shadow-2xl relative text-up-text">
                <div class="flex items-center justify-between gap-3 pb-4 mb-4 border-b border-up-border">
                    <div>
                        <h3 class="text-lg font-bold text-up-text">Unggah Progres Pengerjaan</h3>
                        <p class="text-xs text-up-text-muted">Pembaruan progres kerja teknisi &amp; transparansi ke konsumen</p>
                    </div>
                    <button type="button" wire:click="$set('showProgressModal', false)" class="min-w-[44px] min-h-[44px] sm:min-w-[32px] sm:min-h-[32px] text-up-text-muted hover:text-up-text cursor-pointer p-1 rounded-lg hover:bg-up-bg-hover flex items-center justify-center" aria-label="Tutup">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="space-y-4">
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs font-semibold text-up-text-secondary">Persentase Selesai</label>
                            <span class="text-xs font-bold font-mono tabular-nums text-emerald-600 dark:text-emerald-400">{{ $progressPersentase }}%</span>
                        </div>
                        <input type="range" min="5" max="100" step="5" wire:model.live="progressPersentase" class="w-full accent-up-primary cursor-pointer">
                        <div class="flex flex-wrap gap-1.5 mt-1.5">
                            @foreach([25, 50, 75, 90] as $preset)
                                <button type="button" wire:click="$set('progressPersentase', {{ $preset }})"
                                    class="px-3 py-1 rounded-lg text-xs font-bold font-mono tabular-nums cursor-pointer transition-colors {{ (int) $progressPersentase === $preset ? 'bg-up-primary text-up-primary-fg' : 'bg-up-bg-muted text-up-text-secondary hover:bg-up-bg-hover border border-up-border' }}">{{ $preset }}%</button>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Judul Tahapan / Progres <span class="text-rose-500">*</span></label>
                        <input type="text" wire:model="progressJudul" placeholder="Contoh: Pembongkaran unit & tes modul LCD baru..." class="ui-input-native w-full px-3.5 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-medium text-up-text min-h-[44px]" autofocus />
                        @error('progressJudul') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Deskripsi / Catatan Pengerjaan</label>
                        <textarea wire:model="progressDeskripsi" rows="2" placeholder="Catatan teknis hasil pengecekan..." class="ui-input-native w-full px-3.5 py-2 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-medium text-up-text"></textarea>
                    </div>

                    <div x-data="{
                        pickFile() {
                            this.$refs.fileInput.click();
                        },
                        async fileSelected(e) {
                            const file = e.target.files[0];
                            if (!file) return;
                            e.target.value = '';
                            if (file.size > 10 * 1024 * 1024) {
                                alert('Foto maksimal 10 MB');
                                return;
                            }
                            const dataUrl = await this.compressImage(file, 1280, 0.72);
                            $wire.handleProgressFotoUpload(dataUrl);
                        },
                        compressImage(file, maxDimension, quality) {
                            return new Promise((resolve) => {
                                const reader = new FileReader();
                                reader.onload = (ev) => {
                                    const img = new Image();
                                    img.onload = () => {
                                        const scale = Math.min(1, maxDimension / Math.max(img.width, img.height));
                                        const width = Math.max(1, Math.round(img.width * scale));
                                        const height = Math.max(1, Math.round(img.height * scale));
                                        const canvas = document.createElement('canvas');
                                        canvas.width = width;
                                        canvas.height = height;
                                        canvas.getContext('2d').drawImage(img, 0, 0, width, height);
                                        resolve(canvas.toDataURL('image/jpeg', quality));
                                    };
                                    img.src = ev.target.result;
                                };
                                reader.readAsDataURL(file);
                            });
                        }
                    }">
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Dokumentasi Foto Pengerjaan</label>
                        <input type="file" x-ref="fileInput" accept="image/*" class="hidden" @change="fileSelected">

                        <div class="flex flex-wrap gap-2 items-center">
                            @foreach($progressFoto as $fIdx => $fotoData)
                                <div class="relative w-16 h-16 rounded-xl overflow-hidden border border-up-border group">
                                    <img src="{{ $fotoData }}" class="w-full h-full object-cover" alt="Foto Progress">
                                    <button type="button" wire:click="removeProgressFoto({{ $fIdx }})" class="absolute inset-0 bg-slate-950/70 text-white flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity cursor-pointer" aria-label="Hapus foto">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>
                                </div>
                            @endforeach

                            <button type="button" @click="pickFile" class="w-16 h-16 rounded-xl border border-dashed border-up-border hover:border-up-primary bg-up-bg-muted hover:bg-up-bg-hover flex flex-col items-center justify-center text-up-text-muted hover:text-up-text transition-colors cursor-pointer">
                                <span class="text-base leading-none font-bold">+</span>
                                <span class="text-xs mt-0.5">Foto</span>
                            </button>
                        </div>
                    </div>

                    <div class="pt-1">
                        <label class="flex items-center gap-2 cursor-pointer text-xs text-up-text-secondary">
                            <input type="checkbox" wire:model="progressTampilkanKonsumen" class="rounded border-up-border text-up-primary focus:ring-up-primary">
                            <span>Tampilkan di halaman web tracking publik konsumen</span>
                        </label>
                    </div>
                </div>

                <div class="flex gap-3 pt-4 border-t border-up-border mt-5">
                    <button type="button" wire:click="$set('showProgressModal', false)" class="flex-1 py-2.5 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text-secondary font-semibold text-xs cursor-pointer min-h-[44px]">Batal</button>
                    <button type="button" wire:click="simpanProgress" class="flex-1 py-2.5 rounded-xl bg-up-primary hover:bg-up-primary-dark text-up-primary-fg font-bold text-xs shadow-sm cursor-pointer min-h-[44px]">Simpan Progres</button>
                </div>
            </div>
        </div>
    @endteleport
@endif

{{-- Modal: Approve / Reject Estimasi --}}
@if($showApproveModal)
    @teleport('body')
        <div class="ui-v2 fixed inset-0 z-50 flex items-center justify-center bg-slate-950/75 p-4" role="dialog" aria-modal="true" aria-label="Approve atau Tolak Estimasi">
            <div class="w-full max-w-md bg-up-bg-surface p-6 rounded-3xl border border-up-border shadow-2xl relative text-up-text">
                <div class="flex items-center justify-between gap-3 pb-4 mb-4 border-b border-up-border">
                    <h3 class="text-lg font-bold text-up-text">Approve / Tolak Estimasi</h3>
                    <button type="button" wire:click="$set('showApproveModal', false)" class="min-w-[44px] min-h-[44px] sm:min-w-[32px] sm:min-h-[32px] text-up-text-muted hover:text-up-text cursor-pointer flex items-center justify-center p-1 rounded-lg hover:bg-up-bg-hover transition-colors" aria-label="Tutup">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Pilih Alasan Penolakan Cepat</label>
                        <div class="space-y-1.5 mb-3">
                            @foreach([
                                'Pelanggan menolak harga / biaya melebihi anggaran',
                                'Pelanggan ingin mempertimbangkan / membandingkan dulu',
                                'Estimasi waktu pengerjaan terlalu lama',
                                'Pelanggan memutuskan untuk mengganti unit baru',
                            ] as $opsiReject)
                                <button
                                    type="button"
                                    wire:click="$set('approveAlasan', '{{ $opsiReject }}')"
                                    class="w-full text-left p-2.5 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-xs text-up-text transition-colors cursor-pointer flex items-center justify-between gap-2"
                                >
                                    <span>{{ $opsiReject }}</span>
                                    <span class="text-xs font-semibold text-up-primary shrink-0">Pilih</span>
                                </button>
                            @endforeach
                        </div>

                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Rincian Alasan <span class="text-up-text-muted font-normal">(wajib jika tolak)</span></label>
                        <textarea wire:model="approveAlasan" rows="2" placeholder="Ex: Pelanggan setuju via konfirmasi telepon, atau: pelanggan menolak harga..." class="ui-input-native w-full px-3 py-2.5 rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs font-medium text-up-text"></textarea>
                    </div>
                </div>

                <div class="flex gap-2.5 pt-4 border-t border-up-border mt-5">
                    <button type="button" wire:click="$set('showApproveModal', false)" class="flex-1 py-2.5 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text-secondary font-semibold text-xs cursor-pointer min-h-[44px]">Batal</button>
                    <button type="button" wire:click="prosesApprove('reject')" class="flex-1 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs cursor-pointer min-h-[44px]">Tolak</button>
                    <button type="button" wire:click="prosesApprove('approve')" class="flex-1 py-2.5 rounded-xl bg-up-mint hover:bg-teal-600 text-ink-950 font-bold text-xs cursor-pointer min-h-[44px]">Setujui</button>
                </div>
            </div>
        </div>
    @endteleport
@endif
