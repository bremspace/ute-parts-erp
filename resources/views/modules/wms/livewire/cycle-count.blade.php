<div class="ui-v2 space-y-6">
    {{-- Navigasi Kembali ke WMS --}}
    <div class="flex items-center justify-between gap-3">
        <a
            href="{{ route('wms', ['tab' => 'opname']) }}"
            wire:navigate
            class="inline-flex items-center gap-2 min-h-[44px] sm:min-h-[38px] px-3.5 py-2 rounded-xl bg-up-bg-surface hover:bg-up-bg-hover text-up-text border border-up-border text-xs font-bold cursor-pointer"
        >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            <span>Kembali ke WMS (Opname)</span>
        </a>
    </div>

    {{-- Card: Jadwal Cycle Count Otomatis --}}
    <section class="rounded-2xl bg-up-bg-surface border border-up-border p-4 sm:p-5 space-y-4">
        <div class="flex flex-wrap justify-between items-center gap-3 pb-3 border-b border-up-border">
            <div>
                <h2 class="text-base sm:text-lg font-bold text-up-text">Cycle Count Otomatis</h2>
                <p class="text-xs text-up-text-secondary">Jadwal dan tugas hitung stok berkala</p>
            </div>
            @can('wms.approve-opname')
                <button
                    type="button"
                    wire:click="bukaFormSchedule"
                    class="min-h-[44px] sm:min-h-[38px] px-4 py-2 bg-up-mint text-ink-950 rounded-xl text-xs font-bold cursor-pointer"
                >
                    + Jadwal Baru
                </button>
            @endcan
        </div>

        {{-- Form Tambah Jadwal --}}
        @if($showScheduleForm)
            <div class="p-4 sm:p-5 rounded-2xl bg-up-bg-muted border border-up-border space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-up-border">
                    <div>
                        <h3 class="text-sm font-bold text-up-text">Buat Jadwal Cycle Count Baru</h3>
                        <p class="text-xs text-up-text-muted">Konfigurasi jadwal audit stok acak berkala secara otomatis</p>
                    </div>
                    <button type="button" wire:click="batalSchedule" class="text-xs text-up-text-muted hover:text-up-text cursor-pointer font-semibold">
                        Batal
                    </button>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary mb-1">
                        Nama Jadwal <span class="text-up-red">*</span>
                    </label>
                    <input
                        type="text"
                        wire:model="scheduleNama"
                        placeholder="Contoh: Audit Mingguan Rak Fast Moving"
                        class="w-full px-3 py-2.5 bg-up-bg-surface border border-up-border rounded-xl text-up-text text-base sm:text-xs min-h-[44px]"
                    >
                    @error('scheduleNama') <span class="text-[11px] text-up-red font-semibold block mt-1">{{ $message }}</span> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 p-3.5 rounded-xl bg-up-bg-surface border border-up-border">
                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1">Tipe Target Sampling *</label>
                        <select wire:model.live="tipeTarget" class="w-full px-3 py-2 bg-up-bg-muted border border-up-border rounded-xl text-up-text text-base sm:text-xs min-h-[44px]">
                            <option value="rak">Per Rak (Lokasi Bin)</option>
                            <option value="kategori">Per Kategori Produk</option>
                            <option value="brand">Per Brand Produk</option>
                            <option value="semua">Semua Stok di Cabang Ini</option>
                        </select>
                    </div>

                    @if($tipeTarget === 'rak')
                        <div>
                            <label class="block text-xs font-semibold text-up-text-secondary mb-1">Pilih Rak Sasaran</label>
                            <select wire:model="targetId" class="w-full px-3 py-2 bg-up-bg-muted border border-up-border rounded-xl text-up-text text-base sm:text-xs min-h-[44px]">
                                <option value="0">Semua Rak di Cabang Ini</option>
                                @foreach($raks as $rk)
                                    <option value="{{ $rk->id }}">{{ $rk->kode }} - {{ $rk->nama }} ({{ $rk->gudang?->nama ?? '-' }})</option>
                                @endforeach
                            </select>
                        </div>
                    @elseif($tipeTarget === 'kategori')
                        <div>
                            <label class="block text-xs font-semibold text-up-text-secondary mb-1">Pilih Kategori Sasaran</label>
                            <select wire:model="targetKategori" class="w-full px-3 py-2 bg-up-bg-muted border border-up-border rounded-xl text-up-text text-base sm:text-xs min-h-[44px]">
                                <option value="">Semua Kategori Produk</option>
                                @foreach($kategoris as $kat)
                                    <option value="{{ $kat }}">{{ $kat }}</option>
                                @endforeach
                            </select>
                        </div>
                    @elseif($tipeTarget === 'brand')
                        <div>
                            <label class="block text-xs font-semibold text-up-text-secondary mb-1">Pilih Brand Sasaran</label>
                            <select wire:model="targetBrandId" class="w-full px-3 py-2 bg-up-bg-muted border border-up-border rounded-xl text-up-text text-base sm:text-xs min-h-[44px]">
                                <option value="">Semua Brand</option>
                                @foreach($brands as $b)
                                    <option value="{{ $b->id }}">{{ $b->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                    @else
                        <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border text-xs text-up-text-secondary">
                            <strong class="text-up-text block mb-0.5">Semua Barang</strong>
                            Seluruh sparepart aktif pada gudang cabang ini akan masuk undian sampel acak.
                        </div>
                    @endif
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 p-3.5 rounded-xl bg-up-bg-surface border border-up-border">
                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1">Frekuensi *</label>
                        <select wire:model.live="frekuensi" class="w-full px-3 py-2 bg-up-bg-muted border border-up-border rounded-xl text-up-text text-base sm:text-xs min-h-[44px]">
                            <option value="mingguan">Mingguan (1x seminggu)</option>
                            <option value="bulanan">Bulanan (1x sebulan)</option>
                        </select>
                    </div>

                    @if($frekuensi === 'mingguan')
                        <div>
                            <label class="block text-xs font-semibold text-up-text-secondary mb-1">Hari *</label>
                            <select wire:model="hari" class="w-full px-3 py-2 bg-up-bg-muted border border-up-border rounded-xl text-up-text text-base sm:text-xs min-h-[44px]">
                                <option value="1">Senin</option>
                                <option value="2">Selasa</option>
                                <option value="3">Rabu</option>
                                <option value="4">Kamis</option>
                                <option value="5">Jumat</option>
                                <option value="6">Sabtu</option>
                                <option value="7">Minggu</option>
                            </select>
                        </div>
                    @else
                        <div>
                            <label class="block text-xs font-semibold text-up-text-secondary mb-1">Tanggal (1 - 31) *</label>
                            <input type="number" wire:model="hari" min="1" max="31" class="w-full px-3 py-2 bg-up-bg-muted border border-up-border rounded-xl text-up-text text-base sm:text-xs min-h-[44px] tabular-nums">
                        </div>
                    @endif

                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1">Jam Eksekusi (WIB) *</label>
                        <input type="time" wire:model="jam" class="w-full px-3 py-2 bg-up-bg-muted border border-up-border rounded-xl text-up-text text-base sm:text-xs min-h-[44px] tabular-nums">
                        @error('jam') <span class="text-[11px] text-up-red font-semibold block mt-1">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 p-3.5 rounded-xl bg-up-bg-surface border border-up-border">
                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1">Jumlah Sampel Produk *</label>
                        <input type="number" wire:model="sampleSize" min="1" max="100" placeholder="10" class="w-full px-3 py-2 bg-up-bg-muted border border-up-border rounded-xl text-up-text text-base sm:text-xs min-h-[44px] tabular-nums">
                        @error('sampleSize') <span class="text-[11px] text-up-red font-semibold block mt-1">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1">Toleransi Unit *</label>
                        <input type="number" wire:model="thresholdUnit" min="0" placeholder="0" class="w-full px-3 py-2 bg-up-bg-muted border border-up-border rounded-xl text-up-text text-base sm:text-xs min-h-[44px] tabular-nums">
                        @error('thresholdUnit') <span class="text-[11px] text-up-red font-semibold block mt-1">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1">Toleransi Persen (%) *</label>
                        <input type="number" wire:model="thresholdPersen" min="0" max="100" placeholder="0" class="w-full px-3 py-2 bg-up-bg-muted border border-up-border rounded-xl text-up-text text-base sm:text-xs min-h-[44px] tabular-nums">
                        @error('thresholdPersen') <span class="text-[11px] text-up-red font-semibold block mt-1">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="flex items-center gap-3 pt-1">
                    <button type="button" wire:click="simpanSchedule" class="min-h-[44px] px-5 py-2.5 bg-up-mint text-ink-950 rounded-xl text-xs font-bold cursor-pointer">
                        Simpan Jadwal Cycle Count
                    </button>
                    <button type="button" wire:click="batalSchedule" class="min-h-[44px] px-5 py-2.5 bg-up-bg-surface border border-up-border text-up-text-secondary rounded-xl text-xs font-semibold cursor-pointer">
                        Batal
                    </button>
                </div>
            </div>
        @endif

        <div class="space-y-2.5">
            @forelse($schedules as $schedule)
                <div wire:key="schedule-row-{{ $schedule->id }}" class="flex flex-col sm:flex-row sm:items-center justify-between p-3.5 rounded-xl bg-up-bg-muted border border-up-border gap-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-bold text-up-text text-sm">{{ $schedule->nama }}</span>
                            <x-ui.badge variant="mint" size="xs">{{ $schedule->target_label }}</x-ui.badge>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 mt-1 text-xs text-up-text-secondary">
                            <span>
                                {{ ucfirst($schedule->frekuensi) }}
                                ({{ $schedule->frekuensi === 'mingguan' ? (['1' => 'Senin', '2' => 'Selasa', '3' => 'Rabu', '4' => 'Kamis', '5' => 'Jumat', '6' => 'Sabtu', '7' => 'Minggu'][(string) $schedule->hari] ?? 'Hari ' . $schedule->hari) : 'Tgl ' . $schedule->hari }})
                                pk {{ $schedule->jam }} WIB
                            </span>
                            <span>·</span>
                            <span>Sampel: <strong class="text-up-text tabular-nums">{{ $schedule->sample_size }}</strong> produk</span>
                            <span>·</span>
                            <span>Toleransi: <strong class="text-up-text tabular-nums">&le; {{ $schedule->threshold_unit }} unit / {{ $schedule->threshold_persen }}%</strong></span>
                        </div>
                    </div>
                    @can('wms.approve-opname')
                        <button type="button" wire:click="jalankanSchedule({{ $schedule->id }})" class="min-h-[40px] px-4 py-1.5 bg-up-primary hover:bg-up-primary-dark text-white rounded-xl text-xs font-bold cursor-pointer self-start sm:self-auto">
                            Jalankan Sekarang
                        </button>
                    @endcan
                </div>
            @empty
                <x-ui.empty-state title="Belum Ada Jadwal Cycle Count" description="Klik '+ Jadwal Baru' di atas untuk mengonfigurasi audit stok berkala." />
            @endforelse
        </div>
    </section>

    {{-- Card: Tugas Cycle Count --}}
    <section class="rounded-2xl bg-up-bg-surface border border-up-border p-4 sm:p-5 space-y-4">
        <div>
            <h2 class="text-base sm:text-lg font-bold text-up-text">Tugas Cycle Count</h2>
            <p class="text-xs text-up-text-secondary">Hasil count dan status persetujuan</p>
        </div>

        <div class="flex flex-col sm:flex-row gap-2.5">
            <input type="text" wire:model="search" placeholder="Cari tugas..." class="flex-1 px-3 py-2 bg-up-bg-muted border border-up-border rounded-xl text-up-text text-base sm:text-sm min-h-[44px]">
            <select wire:model="filterStatus" class="px-3 py-2 bg-up-bg-muted border border-up-border rounded-xl text-up-text text-base sm:text-sm min-h-[44px]">
                <option value="semua">Semua Status</option>
                <option value="menunggu_count">Menunggu Count</option>
                <option value="menunggu_approval">Menunggu Approval</option>
                <option value="selesai">Selesai</option>
                <option value="ditolak">Ditolak</option>
            </select>
        </div>

        <div class="space-y-2.5">
            @forelse($tasks as $task)
                <div wire:key="task-card-{{ $task->id }}" class="p-3.5 rounded-xl bg-up-bg-muted border border-up-border space-y-2.5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <button type="button" wire:click="bukaDetail({{ $task->id }})" class="font-mono text-sm text-up-text font-bold hover:text-up-primary hover:underline text-left cursor-pointer">
                                    {{ $task->no_task }}
                                </button>
                                <x-ui.badge :status="$task->status" />
                                @if($task->target_label)
                                    <span class="text-xs text-up-text-secondary font-medium">({{ $task->target_label }})</span>
                                @endif
                            </div>
                            <div class="flex items-center gap-2 text-[11px] text-up-text-muted flex-wrap">
                                <span>{{ $task->tanggal ? $task->tanggal->format('d/m/Y') : '-' }}</span>
                                <span>·</span>
                                @if($task->user || $task->pembuat)
                                    <span class="text-up-mint font-medium">Pelaksana: {{ $task->user?->name ?? $task->pembuat?->name }}</span>
                                @else
                                    <span>Pelaksana: Belum ada</span>
                                @endif
                            </div>
                        </div>

                        <div class="flex items-center gap-2 flex-wrap">
                            <button type="button" wire:click="bukaDetail({{ $task->id }})" class="min-h-[40px] px-3.5 py-1.5 bg-up-bg-surface hover:bg-up-bg-hover border border-up-border text-up-text rounded-xl text-xs font-semibold cursor-pointer">
                                Detail
                            </button>
                            @if($task->status === 'menunggu_count')
                                <button type="button" wire:click="mulaiCount({{ $task->id }})" class="min-h-[40px] px-3.5 py-1.5 bg-up-mint text-ink-950 rounded-xl text-xs font-bold cursor-pointer">
                                    Input Count
                                </button>
                            @elseif($task->status === 'menunggu_approval')
                                @can('wms.approve-opname')
                                    <button type="button" wire:click="approveTask({{ $task->id }})" class="min-h-[40px] px-3.5 py-1.5 bg-up-mint text-ink-950 font-bold text-xs rounded-xl cursor-pointer">
                                        Approve
                                    </button>
                                    <button type="button" wire:click="tolakTask({{ $task->id }})" class="min-h-[40px] px-3.5 py-1.5 bg-up-red/15 hover:bg-up-red/25 text-up-red border border-up-red/30 font-bold text-xs rounded-xl cursor-pointer">
                                        Tolak
                                    </button>
                                @endcan
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <x-ui.empty-state title="Belum Ada Tugas Cycle Count" description="Belum ada tugas hitung stok acak berkala yang dibuat atau terjadwal." />
            @endforelse
        </div>

        {{-- Form Hitung Blind Count --}}
        @if($selectedTaskId)
            @php
                $countTask = $activeTask ?? $tasks->firstWhere('id', $selectedTaskId);
                $sampleItems = $countTask->sample_items ?? [];
            @endphp
            <div class="p-4 sm:p-5 rounded-2xl bg-up-bg-muted border border-up-primary/30 space-y-4">
                <div class="flex items-start justify-between gap-3 pb-3 border-b border-up-border">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="font-bold text-up-text text-sm">Input Hitungan Fisik Sampel</h3>
                            <x-ui.badge variant="mint" size="xs">Blind Count</x-ui.badge>
                        </div>
                        <p class="text-xs text-up-text-secondary mt-0.5">Angka stok sistem disembunyikan agar hitungan fisik aktual tetap objektif.</p>
                    </div>
                    <button type="button" wire:click="batalCount" class="text-xs text-up-text-muted hover:text-up-text cursor-pointer font-semibold">Batal</button>
                </div>

                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 p-3 rounded-xl bg-up-bg-surface border border-up-border">
                    <input
                        type="text"
                        wire:model="countScanInput"
                        wire:keydown.enter.prevent="scanBarcodeDirect(countScanInput)"
                        placeholder="Scan barcode atau ketik SKU barang sampel (Enter untuk +1)..."
                        class="flex-1 px-3 py-2 rounded-xl bg-up-bg-muted border border-up-border text-base sm:text-xs text-up-text min-h-[44px]"
                    />
                    <button type="button" wire:click="scanBarcodeDirect(countScanInput)" class="min-h-[44px] px-4 rounded-xl bg-up-primary text-white text-xs font-bold cursor-pointer shrink-0">
                        + Hitung Scan
                    </button>
                    <button
                        type="button"
                        @click="window.uteBarcode?.openCameraScanner && window.uteBarcode.openCameraScanner({ title: 'Scan Barcode Cycle Count', continuous: true, onScan: (code) => { $wire.scanBarcodeDirect(code); } })"
                        class="min-h-[44px] px-3.5 rounded-xl bg-up-bg-muted border border-up-border text-up-primary text-xs font-bold cursor-pointer shrink-0"
                    >
                        Kamera
                    </button>
                </div>

                <div class="space-y-2.5">
                    @forelse($sampleItems as $item)
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 rounded-xl bg-up-bg-surface border border-up-border">
                            <div class="min-w-0 flex-1">
                                <span class="text-xs sm:text-sm text-up-text font-bold block truncate">
                                    {{ !empty($item['nama']) ? $item['nama'] : ('Produk #' . ($item['produk_id'] ?? $item['stok_item_id'])) }}
                                </span>
                                <div class="flex flex-wrap items-center gap-2 text-[11px] text-up-text-muted mt-1">
                                    @if(!empty($item['rak_nama']))
                                        <span>Rak: {{ $item['rak_nama'] }}</span>
                                    @elseif(!empty($item['rak_id']))
                                        <span>Rak ID: #{{ $item['rak_id'] }}</span>
                                    @endif
                                    <span class="font-mono">Item #{{ $item['stok_item_id'] }}</span>
                                </div>
                            </div>

                            <div class="flex items-center justify-between sm:justify-end gap-2 pt-2 sm:pt-0 border-t sm:border-t-0 border-up-border">
                                <span class="text-xs text-up-text-secondary font-medium">Hitungan:</span>
                                <div class="inline-flex items-center gap-1 bg-up-bg-muted border border-up-border rounded-xl p-0.5">
                                    <button type="button" wire:click="kurangHitungan({{ $item['stok_item_id'] }})" class="w-10 h-10 sm:w-8 sm:h-8 rounded-lg hover:bg-up-bg-hover text-up-text font-bold text-sm cursor-pointer">-</button>
                                    <input type="number" min="0" wire:model="fisikPerItem.{{ $item['stok_item_id'] }}" placeholder="0" class="w-16 px-2 py-1 bg-transparent text-up-text text-base sm:text-xs font-bold text-center tabular-nums focus:outline-none">
                                    <button type="button" wire:click="tambahHitungan({{ $item['stok_item_id'] }})" class="w-10 h-10 sm:w-8 sm:h-8 rounded-lg hover:bg-up-bg-hover text-up-text font-bold text-sm cursor-pointer">+</button>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="p-4 text-center text-xs text-up-text-muted">Tidak ada item sampel pada tugas ini.</div>
                    @endforelse
                </div>

                <div class="flex items-center gap-3 pt-1">
                    <button type="button" wire:click="submitCount" class="min-h-[44px] px-5 py-2.5 bg-up-mint text-ink-950 rounded-xl text-xs font-bold cursor-pointer">
                        Kirim Hasil Hitung
                    </button>
                    <button type="button" wire:click="batalCount" class="min-h-[44px] px-5 py-2.5 bg-up-bg-surface border border-up-border text-up-text-secondary rounded-xl text-xs font-semibold cursor-pointer">
                        Batal
                    </button>
                </div>
            </div>
        @endif
    </section>

    {{-- MODAL: DETAIL TUGAS CYCLE COUNT --}}
    @if($showDetailModal && $detailTask)
        <x-ui.modal wire:model.live="showDetailModal" title="{{ $detailTask->no_task }}" maxWidth="3xl">
            <div class="space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <x-ui.badge :status="$detailTask->status" />
                    <span class="text-xs text-up-text-muted">Threshold: {{ $detailTask->threshold_unit }} unit / {{ $detailTask->threshold_persen }}%</span>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                    <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border">
                        <span class="text-up-text-muted block text-[11px]">Jadwal / Target</span>
                        <strong class="text-up-text">{{ $detailTask->schedule?->nama ?? $detailTask->target_label ?? 'Manual' }}</strong>
                    </div>
                    <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border">
                        <span class="text-up-text-muted block text-[11px]">Tanggal Tugas</span>
                        <strong class="text-up-text">{{ $detailTask->tanggal ? $detailTask->tanggal->format('d/m/Y') : '-' }}</strong>
                    </div>
                    <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border">
                        <span class="text-up-text-muted block text-[11px]">Petugas Count</span>
                        <strong class="text-up-text">{{ $detailTask->pembuat?->name ?? '-' }}</strong>
                    </div>
                    <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border">
                        <span class="text-up-text-muted block text-[11px]">Approval</span>
                        <strong class="text-up-text">{{ $detailTask->approver?->name ?? '-' }}</strong>
                    </div>
                </div>

                @if(!empty($detailTask->hasil))
                    <div class="space-y-2">
                        <h4 class="text-xs font-bold text-up-text uppercase tracking-wider">Hasil Perhitungan Fisik &amp; Klasifikasi</h4>
                        <div class="rounded-xl border border-up-border overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead class="bg-up-bg-muted text-up-text-muted text-[11px] font-semibold border-b border-up-border">
                                <tr>
                                    <th class="p-3">Produk</th>
                                    <th class="p-3 text-center">Sistem</th>
                                    <th class="p-3 text-center">Fisik</th>
                                    <th class="p-3 text-center">Selisih</th>
                                    <th class="p-3 text-center">Klasifikasi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-up-border">
                                @foreach($detailTask->hasil as $h)
                                    <tr>
                                        <td class="p-3 font-medium text-up-text">{{ !empty($h['nama']) ? $h['nama'] : ('Item #' . ($h['stok_item_id'] ?? '-')) }}</td>
                                        <td class="p-3 text-center tabular-nums text-up-text-secondary">{{ $h['stok_sistem'] ?? '-' }}</td>
                                        <td class="p-3 text-center tabular-nums font-bold text-up-text">{{ $h['stok_fisik'] ?? '-' }}</td>
                                        <td class="p-3 text-center tabular-nums font-bold {{ ($h['selisih'] ?? 0) < 0 ? 'text-up-red' : (($h['selisih'] ?? 0) > 0 ? 'text-up-mint' : 'text-up-text-muted') }}">
                                            {{ ($h['selisih'] ?? 0) > 0 ? "+{$h['selisih']}" : ($h['selisih'] ?? 0) }}
                                        </td>
                                        <td class="p-3 text-center">
                                            @php $klas = $h['klasifikasi'] ?? 'cocok'; @endphp
                                            <x-ui.badge variant="{{ $klas === 'cocok' ? 'mint' : ($klas === 'minor' ? 'amber' : 'danger') }}" size="xs">
                                                {{ strtoupper($klas) }}
                                            </x-ui.badge>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        </div>
                    </div>
                @endif

                @if($mutasiLogs->isNotEmpty())
                    <div class="space-y-2">
                        <h4 class="text-xs font-bold text-up-text uppercase tracking-wider">Audit Mutasi Stok (StokLog)</h4>
                        <div class="rounded-xl border border-up-border overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead class="bg-up-bg-muted text-up-text-muted text-[11px] font-semibold border-b border-up-border">
                                <tr>
                                    <th class="p-3">Waktu</th>
                                    <th class="p-3">Produk</th>
                                    <th class="p-3 text-center">Sebelum</th>
                                    <th class="p-3 text-center">Perubahan</th>
                                    <th class="p-3 text-center">Setelah</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-up-border">
                                @foreach($mutasiLogs as $log)
                                    <tr>
                                        <td class="p-3 text-up-text-muted whitespace-nowrap">{{ $log->created_at->format('d/m/Y H:i') }}</td>
                                        <td class="p-3 text-up-text font-medium">{{ $log->produk?->nama ?? '-' }}</td>
                                        <td class="p-3 text-center tabular-nums text-up-text-secondary">{{ $log->jumlah_sebelum }}</td>
                                        <td class="p-3 text-center tabular-nums font-bold {{ $log->perubahan > 0 ? 'text-up-mint' : 'text-up-red' }}">
                                            {{ $log->perubahan > 0 ? "+{$log->perubahan}" : $log->perubahan }}
                                        </td>
                                        <td class="p-3 text-center tabular-nums font-bold text-up-text">{{ $log->jumlah_setelah }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        </div>
                    </div>
                @endif
            </div>

            <x-slot:footer>
                <div class="flex flex-wrap items-center justify-between gap-2 w-full">
                    @if($detailTask->status === 'menunggu_approval')
                        @can('wms.approve-opname')
                            <div class="flex items-center gap-2">
                                <button type="button" wire:click="approveTask({{ $detailTask->id }}); tutupDetail();" class="min-h-[44px] px-4 py-2 rounded-xl bg-up-mint text-ink-950 font-bold text-xs cursor-pointer">
                                    Approve &amp; Sesuaikan Stok
                                </button>
                                <button type="button" wire:click="tolakTask({{ $detailTask->id }}); tutupDetail();" class="min-h-[44px] px-4 py-2 rounded-xl bg-up-red/15 text-up-red font-bold text-xs cursor-pointer">
                                    Tolak Tugas
                                </button>
                            </div>
                        @endcan
                    @endif
                    <button type="button" wire:click="tutupDetail" class="ml-auto min-h-[44px] px-5 py-2 rounded-xl bg-up-bg-muted border border-up-border text-up-text font-semibold text-xs cursor-pointer">
                        Tutup
                    </button>
                </div>
            </x-slot:footer>
        </x-ui.modal>
    @endif
</div>
