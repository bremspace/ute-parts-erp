@php
    $kategoriLabel = $kategoriOptions;
    $kategoriVariant = [
        'gedung' => 'mint',
        'kendaraan' => 'accent',
        'it' => 'primary',
        'peralatan' => 'amber',
        'furnitur' => 'primary',
        'lainnya' => 'neutral',
    ];
    $persenSusut = $rekap['harga'] > 0 ? min(100, round(($rekap['akumulasi'] / $rekap['harga']) * 100, 1)) : 0.0;
    $tanpaCabang = ! session('cabang_id');
@endphp

<div class="space-y-6 w-full min-w-0 max-w-full overflow-hidden">
    {{-- HEADER: judul, filter, aksi utama --}}
    <div class="flex flex-col xl:flex-row items-stretch xl:items-center justify-between gap-4 border-b border-up-border-subtle pb-4">
        <div class="min-w-0">
            <div class="flex items-center gap-2">
                <h2 class="text-lg font-semibold text-up-text tracking-tight">Aset Tetap &amp; Depresiasi</h2>
                <x-ui.badge variant="neutral" size="sm" class="font-mono">F3-3</x-ui.badge>
            </div>
            <p class="text-xs text-up-text-secondary mt-0.5">
                Penyusutan garis lurus per bulan &mdash; jurnal beban <span class="font-mono">530-01</span> / akumulasi <span class="font-mono">130-02</span> diposting otomatis tiap awal bulan oleh job terjadwal.
            </p>
        </div>

        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar py-1 -my-1 flex-nowrap xl:flex-wrap -mx-1 px-1 xl:mx-0 xl:px-0">
            <div class="flex items-center gap-2 shrink-0">
                <label for="aset-filter-status" class="text-xs text-up-text-muted font-medium whitespace-nowrap">Status</label>
                <select id="aset-filter-status" wire:model.live="filterStatus"
                    class="px-2.5 py-2 rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-xs font-medium min-h-11">
                    @foreach($filterStatusOptions as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            @can('akunting.approve')
                <div class="flex items-center gap-2 shrink-0">
                    <label for="aset-periode-depresiasi" class="text-xs text-up-text-muted font-medium whitespace-nowrap">Periode</label>
                    <input id="aset-periode-depresiasi" type="month" wire:model.live="periodeDepresiasi"
                        @class(['rounded-xl border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none px-2.5 py-2 text-base sm:text-xs font-medium min-h-11 tabular-nums', 'border-red-500/60' => $errors->has('periodeDepresiasi'), 'border-up-border' => ! $errors->has('periodeDepresiasi')]) />
                    <x-ui.button wire:click="jalankanDepresiasi" variant="mint" size="sm" class="min-h-11 whitespace-nowrap" wire:loading.attr="disabled" wire:target="jalankanDepresiasi">
                        <span wire:loading.remove wire:target="jalankanDepresiasi">Jalankan Depresiasi</span>
                        <span wire:loading wire:target="jalankanDepresiasi">Memproses...</span>
                    </x-ui.button>
                </div>
            @endcan

            @can('akunting.create')
                <x-ui.button wire:click="toggleForm" size="sm" class="min-h-11 whitespace-nowrap shrink-0" wire:loading.attr="disabled" wire:target="toggleForm"
                    :aria-expanded="$showForm ? 'true' : 'false'" aria-controls="aset-form-tambah">
                    {{ $showForm ? 'Tutup Formulir' : '+ Tambah Aset' }}
                </x-ui.button>
            @endcan
        </div>
    </div>

    @if($tanpaCabang)
        <div class="rounded-2xl border border-amber-500/30 bg-amber-500/10 p-4 flex flex-col sm:flex-row sm:items-center gap-3" role="alert">
            <span class="w-2.5 h-2.5 rounded-full bg-amber-500 shrink-0" aria-hidden="true"></span>
            <div class="min-w-0">
                <p class="text-sm font-bold text-amber-700 dark:text-amber-400">Cabang aktif belum dipilih</p>
                <p class="text-xs text-up-text-secondary mt-0.5">
                    Tanpa cabang aktif, register aset tidak boleh menampilkan data cabang mana pun.
                    Pilih cabang lewat tombol <span class="font-semibold text-up-text">Ganti</span> di sidebar atas.
                </p>
            </div>
        </div>
    @endif

    @can('akunting.approve')
        @if($errors->has('periodeDepresiasi'))
            <p class="text-xs font-medium text-red-600 dark:text-red-400" role="alert">{{ $errors->first('periodeDepresiasi') }}</p>
        @endif
    @endcan

    {{-- REKAP --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <x-ui.card title="Nilai Buku Tercatat" subtitle="Harga perolehan − akumulasi depresiasi" padding="p-5" class="xl:col-span-2">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <p class="text-3xl font-bold tabular-nums font-mono text-up-text leading-none">
                    Rp {{ number_format($rekap['sisa'], 0, ',', '.') }}
                </p>
                <x-ui.badge :variant="$persenSusut > 0 ? 'blue' : 'amber'" size="md" class="font-mono">
                    {{ number_format($persenSusut, 1, ',', '.') }}% tersusut
                </x-ui.badge>
            </div>

            <div class="mt-4">
                <div class="h-2 w-full rounded-full bg-up-bg-muted overflow-hidden border border-up-border-subtle"
                    role="progressbar" aria-label="Proporsi akumulasi depresiasi terhadap harga perolehan"
                    aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $persenSusut }}">
                    <div class="h-full rounded-full bg-up-primary transition-[width] duration-250"
                        style="width: {{ max($persenSusut, $rekap['harga'] > 0 ? 1.5 : 0) }}%"></div>
                </div>
                <div class="mt-2 flex justify-between text-xs text-up-text-muted tabular-nums font-mono">
                    <span>Akumulasi Rp {{ number_format($rekap['akumulasi'], 0, ',', '.') }}</span>
                    <span>Perolehan Rp {{ number_format($rekap['harga'], 0, ',', '.') }}</span>
                </div>
            </div>
        </x-ui.card>

        <x-ui.card title="Jumlah Aset" subtitle="Cabang aktif" padding="p-5">
            <p class="text-3xl font-bold tabular-nums font-mono text-up-primary leading-none">{{ number_format($rekap['jumlah'], 0, ',', '.') }}</p>
            <p class="text-xs text-up-text-muted mt-2">
                @if($asetRows->count() !== $rekap['jumlah'])
                    {{ number_format($asetRows->count(), 0, ',', '.') }} ditampilkan berfilter
                @else
                    unit aset &amp; alat
                @endif
            </p>
        </x-ui.card>

        <x-ui.card title="Belum Terdisposisi" subtitle="Aset aktif yang masih disusut" padding="p-5">
            @php $jumlahAktif = $asetRows->where('status', 'aktif')->count(); @endphp
            <p class="text-3xl font-bold tabular-nums font-mono text-amber-600 dark:text-amber-400 leading-none">{{ number_format($jumlahAktif, 0, ',', '.') }}</p>
            <p class="text-xs text-up-text-muted mt-2">
                @if($jumlahAktif > 0)
                    Otomatis ikut depresiasi tiap periode
                @else
                    Tidak ada aset aktif saat ini
                @endif
            </p>
        </x-ui.card>
    </div>

    {{-- TABEL REGISTER --}}
    <x-ui.card title="Register Aset Tetap" subtitle="Urut: aset aktif dulu, lalu habis umur, lalu disposal" padding="p-4">
        <x-ui.data-table :headers="['Aset', 'Perolehan', 'Harga Perolehan', 'Susut/Bulan', 'Akumulasi', 'Sisa Buku', 'Terakhir Diproses', 'Status', '']">
            @forelse($asetRows as $aset)
                @php
                    $harga = (float) $aset->harga_perolehan;
                    $sisaBuku = $aset->sisa_buku;
                    $akumulasi = (float) $aset->akumulasi_depresiasi;
                    $persenAset = $harga > 0 ? min(100, round(($akumulasi / $harga) * 100, 1)) : 0.0;
                    $bolehDisposal = $aset->status !== 'disposal';
                @endphp
                <tr wire:key="aset-{{ $aset->id }}" class="hover:bg-up-bg-hover/60 transition-colors text-xs">
                    <td class="py-3 px-4 align-top">
                        <p class="font-semibold text-up-text leading-tight">{{ $aset->nama }}</p>
                        <div class="mt-1">
                            <x-ui.badge :variant="$kategoriVariant[$aset->kategori] ?? 'neutral'" size="sm" class="uppercase">
                                {{ $kategoriLabel[$aset->kategori] ?? $aset->kategori }}
                            </x-ui.badge>
                        </div>
                        @if($aset->catatan)
                            <p class="text-xs text-up-text-muted mt-1 max-w-[22ch] truncate" title="{{ $aset->catatan }}">{{ $aset->catatan }}</p>
                        @endif
                    </td>
                    <td class="py-3 px-4 align-top text-up-text-secondary whitespace-nowrap font-mono">
                        {{ $aset->tanggal_perolehan?->format('d/m/Y') ?? '-' }}
                        <span class="block text-xs text-up-text-muted tabular-nums">{{ number_format($aset->umur_bulan, 0, ',', '.') }} bulan</span>
                    </td>
                    <td class="py-3 px-4 align-top text-right tabular-nums font-mono text-up-text font-semibold whitespace-nowrap">
                        {{ number_format($harga, 0, ',', '.') }}
                    </td>
                    <td class="py-3 px-4 align-top text-right tabular-nums font-mono text-up-text-secondary whitespace-nowrap">
                        {{ number_format($aset->depresiasi_bulanan, 0, ',', '.') }}
                    </td>
                    <td class="py-3 px-4 align-top text-right whitespace-nowrap">
                        <span class="tabular-nums font-mono text-amber-600 dark:text-amber-400 font-semibold">{{ number_format($akumulasi, 0, ',', '.') }}</span>
                        <span class="mt-1 block h-1 w-16 ml-auto rounded-full bg-up-bg-muted overflow-hidden" aria-hidden="true">
                            <span class="block h-full rounded-full bg-up-accent" style="width: {{ max($persenAset, 2) }}%"></span>
                        </span>
                    </td>
                    <td class="py-3 px-4 align-top text-right tabular-nums font-mono font-bold whitespace-nowrap {{ $sisaBuku > 0 ? 'text-up-text' : 'text-up-text-muted' }}">
                        {{ number_format($sisaBuku, 0, ',', '.') }}
                    </td>
                    <td class="py-3 px-4 align-top text-up-text-muted tabular-nums font-mono whitespace-nowrap">
                        {{ $aset->depresiasi_terakhir_bulan ?: '—' }}
                    </td>
                    <td class="py-3 px-4 align-top whitespace-nowrap">
                        @if($aset->status === 'aktif')
                            <x-ui.badge variant="mint" size="sm">Aktif</x-ui.badge>
                        @elseif($aset->status === 'fully_dep')
                            <x-ui.badge variant="amber" size="sm">Habis Umur</x-ui.badge>
                        @else
                            <x-ui.badge variant="danger" size="sm">Disposal</x-ui.badge>
                        @endif
                    </td>
                    <td class="py-3 px-4 align-top text-right whitespace-nowrap">
                        @if($bolehDisposal)
                            @can('akunting.approve')
                                <x-ui.button wire:click="konfirmasiDisposal({{ $aset->id }})" variant="ghost" size="sm"
                                    class="!px-2.5 !py-1 text-red-600 dark:text-red-400 hover:!bg-red-500/12"
                                    wire:loading.attr="disabled" wire:target="konfirmasiDisposal({{ $aset->id }})">
                                    Disposal
                                </x-ui.button>
                            @endcan
                        @else
                            <span class="text-xs text-up-text-muted">Selesai</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="py-12 px-4">
                        @if($rekap['jumlah'] > 0)
                            <div class="flex flex-col items-center gap-2 text-center">
                                <p class="text-sm font-semibold text-up-text">Tidak ada aset berstatus "{{ $filterStatusOptions[$filterStatus] ?? $filterStatus }}"</p>
                                <p class="text-xs text-up-text-secondary max-w-md">
                                    Cabang ini punya {{ number_format($rekap['jumlah'], 0, ',', '.') }} aset, tapi tidak ada yang cocok dengan filter ini.
                                </p>
                                <x-ui.button wire:click="$set('filterStatus', 'semua')" variant="ghost" size="sm" class="mt-1 min-h-11">
                                    Tampilkan Semua Status
                                </x-ui.button>
                            </div>
                        @else
                            <div class="flex flex-col items-center gap-2 text-center">
                                <p class="text-sm font-semibold text-up-text">Belum ada aset tetap di cabang ini</p>
                                <p class="text-xs text-up-text-secondary max-w-md">
                                    Daftarkan aset (mis. laptop, lift, rak gudang) supaya penyusutan per bulan mulai dihitung
                                    dan jurnal beban depresiasi ikut terbentuk. Depresiasi berjalan otomatis tiap awal bulan.
                                </p>
                                @can('akunting.create')
                                    @unless($tanpaCabang)
                                        <x-ui.button wire:click="toggleForm" size="sm" class="mt-1 min-h-11">
                                            + Tambah Aset Pertama
                                        </x-ui.button>
                                    @endunless
                                @else
                                    <p class="text-xs text-up-text-muted mt-1">
                                        Anda punya izin melihat, tapi belum berizin menambah aset (butuh <span class="font-mono">akunting.create</span>) &mdash; hubungi admin toko.
                                    </p>
                                @endcan
                            </div>
                        @endif
                    </td>
                </tr>
            @endforelse

            @slot('mobileCards')
                @forelse($asetRows as $aset)
                    @php
                        $harga = (float) $aset->harga_perolehan;
                        $sisaBuku = $aset->sisa_buku;
                    @endphp
                    <div wire:key="aset-mobile-{{ $aset->id }}" class="p-3.5 rounded-xl bg-up-bg-muted/60 border border-up-border-subtle space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-xs font-semibold text-up-text truncate">{{ $aset->nama }}</p>
                                <p class="text-xs text-up-text-muted mt-0.5 font-mono">
                                    {{ $kategoriLabel[$aset->kategori] ?? $aset->kategori }} &middot;
                                    {{ $aset->tanggal_perolehan?->format('d/m/Y') ?? '-' }} &middot;
                                    {{ number_format($aset->umur_bulan, 0, ',', '.') }} bln
                                </p>
                            </div>
                            @if($aset->status === 'aktif')
                                <x-ui.badge variant="mint" size="sm">Aktif</x-ui.badge>
                            @elseif($aset->status === 'fully_dep')
                                <x-ui.badge variant="amber" size="sm">Habis Umur</x-ui.badge>
                            @else
                                <x-ui.badge variant="danger" size="sm">Disposal</x-ui.badge>
                            @endif
                        </div>

                        <div class="grid grid-cols-2 gap-x-3 gap-y-1.5 text-xs">
                            <div>
                                <p class="text-up-text-muted">Harga perolehan</p>
                                <p class="tabular-nums font-mono text-up-text font-semibold">Rp {{ number_format($harga, 0, ',', '.') }}</p>
                            </div>
                            <div>
                                <p class="text-up-text-muted">Susut / bulan</p>
                                <p class="tabular-nums font-mono text-up-text-secondary">Rp {{ number_format($aset->depresiasi_bulanan, 0, ',', '.') }}</p>
                            </div>
                            <div>
                                <p class="text-up-text-muted">Akumulasi</p>
                                <p class="tabular-nums font-mono text-amber-600 dark:text-amber-400">Rp {{ number_format($aset->akumulasi_depresiasi, 0, ',', '.') }}</p>
                            </div>
                            <div>
                                <p class="text-up-text-muted">Sisa buku</p>
                                <p class="tabular-nums font-mono text-up-text font-bold">Rp {{ number_format($sisaBuku, 0, ',', '.') }}</p>
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-2 pt-2 border-t border-up-border-subtle">
                            <span class="text-xs text-up-text-muted tabular-nums font-mono">
                                Terakhir: {{ $aset->depresiasi_terakhir_bulan ?: 'belum pernah' }}
                            </span>
                            @if($aset->status !== 'disposal')
                                @can('akunting.approve')
                                    <x-ui.button wire:click="konfirmasiDisposal({{ $aset->id }})" variant="ghost" size="sm"
                                        class="!px-2.5 !py-1 min-h-9 text-red-600 dark:text-red-400"
                                        wire:loading.attr="disabled" wire:target="konfirmasiDisposal({{ $aset->id }})">
                                        Disposal
                                    </x-ui.button>
                                @endcan
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="py-6">
                        <x-ui.empty-state size="sm" icon="document"
                            :title="$rekap['jumlah'] > 0 ? 'Aset Tidak Ditemukan' : 'Belum Ada Aset'"
                            :description="$rekap['jumlah'] > 0 ? 'Tidak ada aset yang cocok dengan filter ini.' : 'Belum ada aset tetap yang tercatat di cabang ini.'" />
                    </div>
                @endforelse
            @endslot
        </x-ui.data-table>
    </x-ui.card>

    {{-- MODAL: FORMULIR TAMBAH ASET --}}
    @if($showForm)
        @teleport('body')
        <div id="aset-form-tambah"
             class="ui-v2 fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-3 sm:p-4 overflow-y-auto"
             role="dialog" aria-modal="true" aria-labelledby="modal-tambah-aset-title"
             wire:keydown.escape="toggleForm">
            <x-ui.card title="Daftarkan Aset Tetap" subtitle="Penyusutan dihitung garis lurus: harga perolehan ÷ umur ekonomis." class="w-full max-w-2xl shadow-2xl my-auto">
                <x-slot:action>
                    <button type="button" wire:click="toggleForm" aria-label="Tutup formulir tambah aset" title="Tutup"
                        class="min-h-[36px] min-w-[36px] rounded-xl text-up-text-muted hover:text-up-text hover:bg-up-bg-hover flex items-center justify-center cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </x-slot:action>

                @if($errors->any())
                    <div class="mb-4 rounded-xl border border-red-500/30 bg-red-500/10 p-3" role="alert" aria-live="polite">
                        <p class="text-xs font-bold uppercase tracking-wider text-red-600 dark:text-red-400">Formulir belum lengkap</p>
                        <ul class="mt-2 space-y-1 text-xs text-red-600 dark:text-red-400">
                            @foreach($errors->all() as $pesan)
                                <li class="flex gap-2"><span aria-hidden="true">&bull;</span><span>{{ $pesan }}</span></li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="space-y-4">
                    <div>
                        <label for="aset-nama" class="block text-xs font-semibold text-up-text-secondary mb-1.5">Nama Aset *</label>
                        <input id="aset-nama" type="text" x-ref="namaAset" x-init="$nextTick(() => $refs.namaAset?.focus())"
                            wire:model="form.nama" placeholder="Contoh: Laptop Kasir 01" autocomplete="off"
                            @class(['w-full rounded-xl border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none px-3 py-2.5 text-base sm:text-xs font-medium min-h-[44px]', 'border-red-500/60' => $errors->has('form.nama'), 'border-up-border' => ! $errors->has('form.nama')]) />
                        @error('form.nama') <p class="mt-1.5 text-xs font-medium text-red-600 dark:text-red-400" role="alert">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="aset-kategori" class="block text-xs font-semibold text-up-text-secondary mb-1.5">Kategori *</label>
                            <select id="aset-kategori" wire:model="form.kategori"
                                @class(['w-full rounded-xl border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none px-3 py-2.5 text-base sm:text-xs font-medium min-h-[44px]', 'border-red-500/60' => $errors->has('form.kategori'), 'border-up-border' => ! $errors->has('form.kategori')])>
                                @foreach($kategoriOptions as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <p class="mt-1.5 text-xs text-up-text-muted">Dipakai untuk pengelompokan di laporan aset.</p>
                            @error('form.kategori') <p class="mt-1.5 text-xs font-medium text-red-600 dark:text-red-400" role="alert">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="aset-harga" class="block text-xs font-semibold text-up-text-secondary mb-1.5">Harga Perolehan (Rp) *</label>
                            <input id="aset-harga" type="text" inputmode="numeric" x-format-number wire:model="form.harga_perolehan" placeholder="0"
                                @class(['w-full rounded-xl border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none px-3 py-2.5 text-base sm:text-sm font-bold tabular-nums font-mono min-h-[44px]', 'border-red-500/60' => $errors->has('form.harga_perolehan'), 'border-up-border' => ! $errors->has('form.harga_perolehan')]) />
                            @error('form.harga_perolehan') <p class="mt-1.5 text-xs font-medium text-red-600 dark:text-red-400" role="alert">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="aset-tanggal" class="block text-xs font-semibold text-up-text-secondary mb-1.5">Tanggal Perolehan *</label>
                            <input id="aset-tanggal" type="date" wire:model="form.tanggal_perolehan"
                                @class(['w-full rounded-xl border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none px-3 py-2.5 text-base sm:text-xs font-medium tabular-nums min-h-[44px]', 'border-red-500/60' => $errors->has('form.tanggal_perolehan'), 'border-up-border' => ! $errors->has('form.tanggal_perolehan')]) />
                            @error('form.tanggal_perolehan') <p class="mt-1.5 text-xs font-medium text-red-600 dark:text-red-400" role="alert">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="aset-umur" class="block text-xs font-semibold text-up-text-secondary mb-1.5">Umur Ekonomis (bulan) *</label>
                            <input id="aset-umur" type="number" min="1" max="600" step="1" wire:model="form.umur_bulan" placeholder="36"
                                @class(['w-full rounded-xl border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none px-3 py-2.5 text-base sm:text-xs font-medium tabular-nums font-mono min-h-[44px]', 'border-red-500/60' => $errors->has('form.umur_bulan'), 'border-up-border' => ! $errors->has('form.umur_bulan')]) />
                            @php $sisaTahun = ((int) ($form['umur_bulan'] ?? 0)) > 0 ? round((int) $form['umur_bulan'] / 12, 1) : 0; @endphp
                            <p class="mt-1.5 text-xs text-up-text-muted">
                                Maks 600 bulan (50 tahun).@if($sisaTahun > 0) Setara &plusmn; {{ number_format($sisaTahun, 1, ',', '.') }} tahun.@endif
                            </p>
                            @error('form.umur_bulan') <p class="mt-1.5 text-xs font-medium text-red-600 dark:text-red-400" role="alert">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="aset-catatan" class="block text-xs font-semibold text-up-text-secondary mb-1.5">Catatan <span class="text-up-text-muted font-normal">(opsional)</span></label>
                        <textarea id="aset-catatan" rows="2" wire:model="form.catatan" placeholder="mis. Nomor seri, kondisi, lokasi penyimpanan"
                            @class(['w-full rounded-xl border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none px-3 py-2.5 text-base sm:text-xs font-medium resize-y', 'border-red-500/60' => $errors->has('form.catatan'), 'border-up-border' => ! $errors->has('form.catatan')])></textarea>
                        @error('form.catatan') <p class="mt-1.5 text-xs font-medium text-red-600 dark:text-red-400" role="alert">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="mt-6 flex flex-col-reverse gap-3 border-t border-up-border-subtle pt-4 sm:flex-row">
                    <x-ui.button wire:click="toggleForm" variant="ghost" size="lg" class="sm:flex-1">Batal</x-ui.button>
                    <x-ui.button wire:click="simpan" size="lg" class="sm:flex-[2]" wire:loading.attr="disabled" wire:target="simpan">
                        <span wire:loading.remove wire:target="simpan">Simpan Aset Tetap</span>
                        <span wire:loading wire:target="simpan">Menyimpan...</span>
                    </x-ui.button>
                </div>
            </x-ui.card>
        </div>
        @endteleport
    @endif

    {{-- CONFIRMDIALOG: DISPOSAL --}}
    @if($showDisposalConfirm)
        @teleport('body')
        <div class="ui-v2 fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/60 p-4"
             role="dialog" aria-modal="true" aria-labelledby="modal-disposal-title"
             wire:keydown.escape="batalDisposal">
            <x-ui.card title="Konfirmasi Disposal Aset" subtitle="Aset dikeluarkan dari buku dan jurnal write-off langsung diposting." class="w-full max-w-lg shadow-2xl">
                <div class="rounded-2xl border border-red-500/25 bg-red-500/10 p-4">
                    <p class="text-xs font-bold uppercase tracking-wider text-red-600 dark:text-red-400 mb-1">Aset</p>
                    <p class="text-sm font-bold text-up-text leading-tight">{{ $disposalNama }}</p>
                </div>

                <dl class="mt-4 space-y-2 text-xs">
                    <div class="flex items-center justify-between gap-3 border-b border-up-border-subtle pb-2">
                        <dt class="text-up-text-secondary">Harga perolehan <span class="text-up-text-muted">(dikredit)</span></dt>
                        <dd class="tabular-nums font-mono text-up-text font-semibold">Rp {{ number_format($disposalHarga, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 border-b border-up-border-subtle pb-2">
                        <dt class="text-up-text-secondary">Akumulasi depresiasi <span class="text-up-text-muted">(didebit)</span></dt>
                        <dd class="tabular-nums font-mono text-amber-600 dark:text-amber-400 font-semibold">Rp {{ number_format($disposalAkumulasi, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-up-text-secondary">Sisa buku <span class="text-up-text-muted">(didebit, jadi kerugian)</span></dt>
                        <dd class="tabular-nums font-mono text-red-600 dark:text-red-400 font-bold">Rp {{ number_format($disposalSisaBuku, 0, ',', '.') }}</dd>
                    </div>
                </dl>

                <p class="mt-4 text-xs leading-relaxed text-up-text-secondary">
                    Aset berhenti disusut, statusnya jadi <span class="font-semibold text-up-text">disposal</span>, dan jurnal write-off tidak dapat diubah dari halaman ini.
                    @if($disposalSisaBuku > 0)
                        Kerugian sebesar <span class="font-mono font-semibold text-up-text">Rp {{ number_format($disposalSisaBuku, 0, ',', '.') }}</span> akan membebani laporan laba rugi bulan berjalan.
                    @endif
                </p>

                <div class="mt-5 flex flex-col-reverse gap-3 sm:flex-row">
                    <x-ui.button wire:click="batalDisposal" variant="ghost" size="lg" class="sm:flex-1">Batal, Periksa Lagi</x-ui.button>
                    <x-ui.button wire:click="eksekusiDisposal" variant="danger" size="lg" class="sm:flex-[2]" wire:loading.attr="disabled" wire:target="eksekusiDisposal">
                        <span wire:loading.remove wire:target="eksekusiDisposal">Ya, Buang Aset Ini</span>
                        <span wire:loading wire:target="eksekusiDisposal">Memosting...</span>
                    </x-ui.button>
                </div>
            </x-ui.card>
        </div>
        @endteleport
    @endif
</div>
