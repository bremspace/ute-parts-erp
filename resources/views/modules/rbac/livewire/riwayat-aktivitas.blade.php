<div
    x-data="{
        openRows: {},
        allOpen: false,
        toggle(id) {
            this.openRows[id] = !(this.openRows[id] !== undefined ? this.openRows[id] : this.allOpen);
        },
        isOpen(id) {
            return this.openRows[id] !== undefined ? this.openRows[id] : this.allOpen;
        },
        toggleAll() {
            this.allOpen = !this.allOpen;
            this.openRows = {};
        }
    }"
    class="ui-v2 space-y-4"
>
    {{-- [F1-4] Header entitas --}}
    @if($judul !== '')
        <div class="flex items-center justify-between gap-2 flex-wrap">
            <div>
                <p class="text-xs text-emerald-600 dark:text-emerald-400 uppercase font-bold tracking-wider">{{ $labelTipe }} · Riwayat Aktivitas</p>
                <p class="text-sm font-bold text-slate-900 dark:text-white">{{ $judul }}</p>
            </div>
            <span class="text-xs text-slate-500 dark:text-slate-400 tabular-nums font-mono">{{ $aktivitas->total() }} aktivitas</span>
        </div>
    @endif

    @if(! $izin)
        <div class="p-4 rounded-xl bg-amber-500/10 border border-amber-500/30 text-xs text-amber-700 dark:text-amber-300 font-semibold">
            Anda tidak memiliki izin <span class="font-mono">lihat-audit-log</span> untuk melihat riwayat aktivitas.
        </div>
    @elseif($akses === 'cabang-lain')
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-xs text-rose-700 dark:text-rose-300 font-semibold">
            Anda tidak memiliki akses ke data cabang lain. Hanya riwayat entitas cabang aktif yang dapat dilihat.
        </div>
    @elseif($akses === 'tidak-dikenal')
        <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 text-xs text-slate-500 dark:text-slate-400">
            Entitas tidak ditemukan.
        </div>
    @else
        {{-- Toolbar & Pencarian Kontekstual --}}
        <div class="space-y-2.5">
            <div class="flex flex-col md:flex-row items-stretch md:items-center justify-between gap-2.5">
                <div class="relative flex-1">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    <input
                        type="text"
                        wire:model.live.debounce.400ms="filterCari"
                        placeholder="Pencarian audit: no. transaksi, tiket, PO, GRN, retur, nama produk, pelanggan, user, catatan..."
                        class="w-full pl-9 pr-8 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 min-h-[44px]"
                    />
                    @if($filterCari !== '')
                        <button type="button" wire:click="$set('filterCari', '')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-700 dark:hover:text-white cursor-pointer" aria-label="Hapus pencarian">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    @endif
                </div>

                <div class="flex items-center gap-2 flex-wrap sm:flex-nowrap">
                    <x-ui.button @click="toggleAll()" variant="secondary" size="sm" class="min-h-[44px]">
                        <svg class="w-3.5 h-3.5 mr-1.5 transition-transform duration-200" :class="allOpen ? 'rotate-180 text-emerald-500' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                        <span x-text="allOpen ? 'Tutup Semua Rincian' : 'Buka Semua Rincian'"></span>
                    </x-ui.button>

                    <x-ui.button
                        wire:click="exportExcel"
                        wire:loading.attr="disabled"
                        variant="success"
                        size="sm"
                        class="min-h-[44px]"
                    >
                        <span wire:loading.remove wire:target="exportExcel">Export Excel</span>
                        <span wire:loading wire:target="exportExcel">Menyiapkan File...</span>
                    </x-ui.button>
                </div>
            </div>

            {{-- Filter Parameter Spesifik --}}
            <div class="flex items-end gap-2 overflow-x-auto scrollbar-none py-1 -my-1 flex-nowrap md:flex-wrap">
                @if(empty($entityId))
                    <div class="shrink-0">
                        <label class="block text-xs text-slate-500 dark:text-slate-400 font-semibold mb-1">Modul / Entitas</label>
                        <select wire:model.live="tipe" class="px-2.5 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs font-medium min-h-[44px] focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            @foreach($opsiTipe as $kode => $label)
                                <option value="{{ $kode }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="shrink-0">
                        <label class="block text-xs text-slate-500 dark:text-slate-400 font-semibold mb-1">Alur Transaksi</label>
                        <select wire:model.live="filterKategoriTransaksi" class="px-2.5 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs font-medium min-h-[44px] focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            @foreach($opsiKategoriTransaksi as $kode => $label)
                                <option value="{{ $kode }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="shrink-0">
                        <label class="block text-xs text-slate-500 dark:text-slate-400 font-semibold mb-1">Cari Produk / SKU</label>
                        <input type="text" wire:model.live.debounce.400ms="filterProduk" placeholder="Nama / SKU / ID"
                            class="px-2.5 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs font-medium w-40 min-h-[44px] focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                    </div>
                @endif
                <div class="shrink-0">
                    <label class="block text-xs text-slate-500 dark:text-slate-400 font-semibold mb-1">Pengguna</label>
                    <input type="text" wire:model.live.debounce.400ms="filterUser" placeholder="Nama / ID / sistem"
                        class="px-2.5 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs font-medium w-36 min-h-[44px] focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                </div>
                <div class="shrink-0">
                    <label class="block text-xs text-slate-500 dark:text-slate-400 font-semibold mb-1">Aksi</label>
                    <select wire:model.live="filterAksi" class="px-2.5 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs font-medium min-h-[44px] focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <option value="">Semua aksi</option>
                        @foreach($opsiAksi as $kode => $label)
                            <option value="{{ $kode }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="shrink-0">
                    <label class="block text-xs text-slate-500 dark:text-slate-400 font-semibold mb-1">Dari</label>
                    <input type="date" wire:model.live="filterDari" class="px-2.5 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs font-medium min-h-[44px] focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                </div>
                <div class="shrink-0">
                    <label class="block text-xs text-slate-500 dark:text-slate-400 font-semibold mb-1">Sampai</label>
                    <input type="date" wire:model.live="filterSampai" class="px-2.5 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs font-medium min-h-[44px] focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                </div>
                <div class="shrink-0">
                    <x-ui.button wire:click="resetFilter" variant="ghost" size="sm" class="min-h-[44px]">
                        Reset Filter
                    </x-ui.button>
                </div>
            </div>
        </div>

        {{-- Tabel riwayat --}}
        <x-ui.data-table :headers="empty($tipe) ? ['Waktu & Cabang', 'Entitas / Dokumen', 'Aksi / Alur', 'Pelaku', 'Ringkasan & Rincian Perubahan'] : ['Waktu', 'Aksi / Alur', 'Pelaku', 'Ringkasan & Rincian Perubahan']">
            @forelse($aktivitas as $baris)
                @php
                    $isTrx = $baris->is_transaksi;
                    $itemsList = $baris->items_list;
                    $itemsTukarList = $baris->items_tukar_list;
                    $daftarMutasi = $baris->daftar_mutasi;
                    $ringkasan = $baris->ringkasan;
                    $props = $baris->normalized_properties;
                    $hasDetails = !empty($daftarMutasi) || !empty($itemsList) || !empty($itemsTukarList);
                    $totalDetailCount = count($daftarMutasi) + count($itemsList) + count($itemsTukarList);
                    $badgeVariant = match($baris->event) {
                        'penjualan', 'grn', 'grn_diterima', 'created' => 'success',
                        'void', 'deleted' => 'danger',
                        'retur_penjualan', 'return_penjualan', 'retur_pembelian', 'return_pembelian', 'stok_opname' => 'warning',
                        default => 'info',
                    };
                @endphp
                <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors text-xs align-top">
                    {{-- 1. Waktu & Cabang --}}
                    <td class="py-3.5 px-4 tabular-nums text-slate-600 dark:text-slate-300 whitespace-nowrap">
                        <span class="block font-semibold text-slate-900 dark:text-white">{{ $baris->created_at?->format('d/m/Y') }}</span>
                        <span class="text-xs text-slate-500 dark:text-slate-400 font-mono">{{ $baris->created_at?->format('H:i:s') }} WIB</span>
                        @if(empty($tipe) && $baris->cabang_id)
                            <div class="mt-1">
                                <x-ui.badge variant="default">{{ $baris->cabang_nama ?: 'Cabang #' . $baris->cabang_id }}</x-ui.badge>
                            </div>
                        @endif
                    </td>

                    {{-- 2. Entitas / Dokumen --}}
                    @if(empty($tipe))
                        <td class="py-3.5 px-4 font-medium text-slate-800 dark:text-slate-200">
                            @if($isTrx && $baris->no_referensi)
                                <span class="text-indigo-600 dark:text-indigo-400 font-bold block">{{ $baris->tipe_transaksi_label }}</span>
                                <span class="text-emerald-600 dark:text-emerald-400 text-xs font-mono font-bold">{{ $baris->no_referensi }}</span>
                            @else
                                @php
                                    $namaSubjek = null;
                                    if ($baris->subject_type && $baris->subject_id) {
                                        $baseSubj = class_basename($baris->subject_type);
                                        $keyMap = match($baseSubj) {
                                            'Produk' => 'produk_id',
                                            'SkuVariant' => 'sku_variant_id',
                                            'Pelanggan' => 'pelanggan_id',
                                            'Supplier' => 'supplier_id',
                                            'Cabang' => 'cabang_id',
                                            'Gudang' => 'gudang_id',
                                            'User' => 'user_id',
                                            'Karyawan' => 'karyawan_id',
                                            'Brand' => 'brand_id',
                                            'KategoriProduk' => 'kategori_id',
                                            'KualitasProduk' => 'kualitas_id',
                                            'SatuanUnit' => 'satuan_id',
                                            'TipeHp' => 'tipe_hp_id',
                                            default => null,
                                        };
                                        if ($keyMap) {
                                            $namaSubjek = \App\Modules\Rbac\Livewire\RiwayatAktivitas::resolveNamaEntitas($keyMap, $baris->subject_id);
                                        }
                                    }
                                @endphp
                                <span class="text-indigo-600 dark:text-indigo-400 font-semibold block">{{ \App\Modules\Rbac\Livewire\RiwayatAktivitas::labelEntitas($baris->subject_type ?? null) }}</span>
                                @if($namaSubjek)
                                    <span class="text-slate-900 dark:text-white text-xs font-medium block truncate max-w-[200px]" title="{{ $namaSubjek }}">{{ $namaSubjek }}</span>
                                @else
                                    <span class="text-slate-500 dark:text-slate-400 text-xs font-mono">ID: #{{ $baris->subject_id }}</span>
                                @endif
                            @endif
                        </td>
                    @endif

                    {{-- 3. Aksi / Alur --}}
                    <td class="py-3.5 px-4">
                        <x-ui.badge :variant="$badgeVariant">{{ $baris->aksi_label }}</x-ui.badge>
                        @if($isTrx && !empty($tipe) && $baris->no_referensi)
                            <span class="block text-xs font-mono text-slate-500 dark:text-slate-400 mt-1">{{ $baris->no_referensi }}</span>
                        @endif
                    </td>

                    {{-- 4. Pelaku --}}
                    <td class="py-3.5 px-4 text-slate-800 dark:text-slate-200 font-medium whitespace-nowrap">
                        <div class="flex items-center gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span>
                            <span class="font-semibold">{{ $baris->causer_nama }}</span>
                        </div>
                        @if($baris->ip)
                            <div class="mt-1 flex items-center gap-1 text-xs text-slate-500 dark:text-slate-400 font-mono" title="{{ $baris->user_agent }}">
                                <span>IP:</span>
                                <span>{{ $baris->ip }}</span>
                            </div>
                        @endif
                    </td>

                    {{-- 5. Ringkasan & Rincian Mutasi --}}
                    <td class="py-3.5 px-4 min-w-[320px]">
                        <div class="space-y-2.5">
                            @if(!empty($ringkasan))
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 space-y-1.5">
                                    <p class="text-xs text-slate-800 dark:text-slate-100 font-medium leading-relaxed">
                                        {{ $ringkasan }}
                                    </p>
                                    <div class="flex flex-wrap gap-1.5 mt-2">
                                        @if(!empty($props['metode_bayar']) && $props['metode_bayar'] === 'split' && !empty($props['split_detail']))
                                            @php
                                                $split = is_array($props['split_detail']) ? $props['split_detail'] : (json_decode($props['split_detail'], true) ?: []);
                                                $tunaiNom = (float)($split['tunai'] ?? 0);
                                                $nonTunaiNom = (float)($split['non_tunai'] ?? 0);
                                                $metodeNonText = strtoupper(str_replace('_', ' ', (string)($split['metode_non_tunai'] ?? 'NON-TUNAI')));
                                            @endphp
                                            <x-ui.badge variant="info">
                                                Split: Tunai Rp {{ number_format($tunaiNom, 0, ',', '.') }} + {{ $metodeNonText }} Rp {{ number_format($nonTunaiNom, 0, ',', '.') }}
                                            </x-ui.badge>
                                        @elseif(!empty($props['metode_bayar']))
                                            <x-ui.badge variant="default">
                                                Metode: {{ strtoupper(str_replace('_', ' ', (string) $props['metode_bayar'])) }}
                                            </x-ui.badge>
                                        @endif
                                        @if(!empty($props['metode_bayar_selisih']))
                                            <x-ui.badge variant="default">
                                                Metode Selisih: {{ strtoupper(str_replace('_', ' ', (string) $props['metode_bayar_selisih'])) }}
                                            </x-ui.badge>
                                        @endif
                                        @if(!empty($props['tipe_penyelesaian']))
                                            <x-ui.badge variant="success">
                                                Penyelesaian: {{ $props['tipe_penyelesaian'] === 'tukar_produk' ? 'Tukar Produk' : 'Refund Dana' }}
                                            </x-ui.badge>
                                        @endif
                                        @if(!empty($props['gudang_asal']) && !empty($props['gudang_tujuan']))
                                            <x-ui.badge variant="default">
                                                Alur Gudang: {{ $props['gudang_asal'] }} &rarr; {{ $props['gudang_tujuan'] }}
                                            </x-ui.badge>
                                        @endif
                                        @if(!empty($props['alasan']))
                                            <x-ui.badge variant="danger">
                                                Alasan: {{ $props['alasan'] }}
                                            </x-ui.badge>
                                        @endif
                                        @if(!empty($props['selisih_nominal']) && (float)$props['selisih_nominal'] > 0)
                                            <x-ui.badge variant="success">
                                                Selisih Bayar: Rp {{ number_format((float)$props['selisih_nominal'], 0, ',', '.') }}
                                            </x-ui.badge>
                                        @endif
                                    </div>
                                </div>
                            @endif

                            @if($hasDetails)
                                <div class="pt-0.5">
                                    <button
                                        type="button"
                                        @click="toggle({{ $baris->id }})"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-700 dark:text-slate-200 transition-colors cursor-pointer"
                                    >
                                        <svg class="w-3 h-3 text-slate-500 transition-transform duration-200" :class="isOpen({{ $baris->id }}) ? 'rotate-180 text-emerald-500' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                        </svg>
                                        <span x-text="isOpen({{ $baris->id }}) ? 'Sembunyikan Rincian' : 'Lihat Rincian ({{ $totalDetailCount }} data)'"></span>
                                    </button>
                                </div>

                                <div x-show="isOpen({{ $baris->id }})" x-collapse class="space-y-3 pt-2">
                                    @if(!empty($daftarMutasi))
                                        <div class="rounded-xl border border-slate-200 dark:border-slate-700 overflow-hidden bg-slate-50 dark:bg-slate-900">
                                            <div class="px-3 py-1.5 bg-slate-100 dark:bg-slate-800 border-b border-slate-200 dark:border-slate-700">
                                                <span class="text-xs font-bold text-slate-800 dark:text-slate-200">
                                                    Rincian Perubahan Nilai ({{ count($daftarMutasi) }} Kolom)
                                                </span>
                                            </div>
                                            <div class="overflow-x-auto">
                                                <table class="w-full text-left text-xs">
                                                    <thead class="bg-slate-50 dark:bg-slate-800/50 text-xs uppercase font-semibold text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-700">
                                                        <tr>
                                                            <th class="py-2 px-3 w-1/3">Kolom / Informasi</th>
                                                            @if($baris->event === 'created')
                                                                <th class="py-2 px-3">Nilai Diinput</th>
                                                            @elseif($baris->event === 'deleted')
                                                                <th class="py-2 px-3">Nilai Sebelum Dihapus</th>
                                                            @else
                                                                <th class="py-2 px-3 w-1/3">Nilai Semula (Sebelum)</th>
                                                                <th class="py-2 px-3 w-1/3">Nilai Baru (Sesudah)</th>
                                                            @endif
                                                        </tr>
                                                    </thead>
                                                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                                        @foreach($daftarMutasi as $m)
                                                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                                                                <td class="py-2 px-3">
                                                                    <span class="font-semibold text-slate-900 dark:text-white block">{{ $m['label'] }}</span>
                                                                    <span class="text-xs text-slate-500 dark:text-slate-400 font-mono">{{ $m['kunci'] }}</span>
                                                                </td>
                                                                @if($m['tipe'] === 'tambah')
                                                                    <td class="py-2 px-3 text-emerald-600 dark:text-emerald-400 font-semibold tabular-nums">
                                                                        <div class="inline-block p-1.5 rounded-lg bg-emerald-500/10 border border-emerald-500/20">
                                                                            {{ $m['sesudah'] }}
                                                                        </div>
                                                                    </td>
                                                                @elseif($m['tipe'] === 'hapus')
                                                                    <td class="py-2 px-3 text-rose-600 dark:text-rose-400 font-medium tabular-nums">
                                                                        <div class="inline-block p-1.5 rounded-lg bg-rose-500/10 border border-rose-500/20 line-through">
                                                                            {{ $m['sebelum'] }}
                                                                        </div>
                                                                    </td>
                                                                @else
                                                                    <td class="py-2 px-3 tabular-nums">
                                                                        <div class="p-1.5 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300">
                                                                            <span class="text-xs text-slate-400 block uppercase font-bold">Semula</span>
                                                                            <span class="font-medium">{{ $m['sebelum'] }}</span>
                                                                        </div>
                                                                    </td>
                                                                    <td class="py-2 px-3 tabular-nums">
                                                                        <div class="p-1.5 rounded-lg bg-emerald-500/10 border border-emerald-500/20 text-emerald-700 dark:text-emerald-300">
                                                                            <span class="text-xs uppercase font-bold block">Menjadi</span>
                                                                            <span class="font-semibold">&rarr; {{ $m['sesudah'] }}</span>
                                                                        </div>
                                                                    </td>
                                                                @endif
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    @endif

                                    @if(!empty($itemsList))
                                        <div class="rounded-xl border border-slate-200 dark:border-slate-700 overflow-hidden bg-slate-50 dark:bg-slate-900">
                                            <div class="px-3 py-1.5 bg-slate-100 dark:bg-slate-800 border-b border-slate-200 dark:border-slate-700">
                                                <span class="text-xs font-bold text-slate-800 dark:text-slate-200">
                                                    Rincian Barang Terlibat ({{ count($itemsList) }} Jenis Barang)
                                                </span>
                                            </div>
                                            <div class="overflow-x-auto">
                                                <table class="w-full text-left text-xs">
                                                    <thead class="bg-slate-50 dark:bg-slate-800/50 text-xs uppercase font-semibold text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-700">
                                                        <tr>
                                                            <th class="py-2 px-3">No</th>
                                                            <th class="py-2 px-3">Produk / Part</th>
                                                            <th class="py-2 px-3 text-center">Qty</th>
                                                            @if(isset($itemsList[0]['stok_sistem']))
                                                                <th class="py-2 px-3 text-center">Stok Sistem</th>
                                                                <th class="py-2 px-3 text-center">Stok Fisik</th>
                                                                <th class="py-2 px-3 text-center">Selisih</th>
                                                            @endif
                                                            @if(isset($itemsList[0]['harga_satuan']))
                                                                <th class="py-2 px-3 text-right">Harga Satuan</th>
                                                                <th class="py-2 px-3 text-right">Subtotal</th>
                                                            @endif
                                                            @if(isset($itemsList[0]['kondisi']) || isset($itemsList[0]['alasan']))
                                                                <th class="py-2 px-3 text-right">Kondisi &amp; Alasan</th>
                                                            @endif
                                                        </tr>
                                                    </thead>
                                                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                                        @foreach($itemsList as $idx => $it)
                                                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                                                                <td class="py-2 px-3 text-slate-500 tabular-nums font-mono">{{ $idx + 1 }}</td>
                                                                <td class="py-2 px-3 font-medium text-slate-900 dark:text-white">
                                                                    {{ $it['nama_produk'] ?? 'Produk' }}
                                                                    @if(!empty($it['sku']))
                                                                        <span class="text-xs text-slate-500 dark:text-slate-400 font-mono block">{{ $it['sku'] }}</span>
                                                                    @endif
                                                                </td>
                                                                <td class="py-2 px-3 text-center tabular-nums font-mono text-emerald-600 dark:text-emerald-400 font-bold">
                                                                    {{ $it['qty'] ?? ($it['jumlah'] ?? 1) }} unit
                                                                </td>
                                                                @if(isset($it['stok_sistem']))
                                                                    <td class="py-2 px-3 text-center tabular-nums font-mono text-slate-600 dark:text-slate-300">{{ $it['stok_sistem'] }}</td>
                                                                    <td class="py-2 px-3 text-center tabular-nums font-mono text-slate-900 dark:text-white font-semibold">{{ $it['stok_fisik'] }}</td>
                                                                    <td class="py-2 px-3 text-center tabular-nums font-mono font-bold {{ (int)($it['selisih'] ?? 0) === 0 ? 'text-slate-500' : ((int)($it['selisih'] ?? 0) > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400') }}">
                                                                        {{ (int)($it['selisih'] ?? 0) > 0 ? '+'.$it['selisih'] : $it['selisih'] }}
                                                                    </td>
                                                                @endif
                                                                @if(isset($it['harga_satuan']))
                                                                    <td class="py-2 px-3 text-right tabular-nums font-mono text-slate-600 dark:text-slate-300">
                                                                        Rp {{ number_format((float) $it['harga_satuan'], 0, ',', '.') }}
                                                                    </td>
                                                                    <td class="py-2 px-3 text-right tabular-nums font-mono text-slate-900 dark:text-white font-semibold">
                                                                        Rp {{ number_format((float) ($it['subtotal'] ?? (($it['qty'] ?? 1) * $it['harga_satuan'])), 0, ',', '.') }}
                                                                    </td>
                                                                @endif
                                                                @if(isset($it['kondisi']) || isset($it['alasan']))
                                                                    <td class="py-2 px-3 text-right text-xs text-slate-600 dark:text-slate-300">
                                                                        <x-ui.badge variant="default">{{ ucfirst($it['kondisi'] ?? 'normal') }}</x-ui.badge>
                                                                        @if(!empty($it['alasan']))
                                                                            <span class="text-xs text-slate-500 dark:text-slate-400 block mt-0.5">{{ $it['alasan'] }}</span>
                                                                        @endif
                                                                    </td>
                                                                @endif
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    @endif

                                    @if(!empty($itemsTukarList))
                                        <div class="rounded-xl border border-emerald-500/20 overflow-hidden bg-emerald-500/5">
                                            <div class="px-3 py-1.5 bg-emerald-500/10 border-b border-emerald-500/20">
                                                <span class="text-xs font-bold text-emerald-700 dark:text-emerald-300">
                                                    Barang Pengganti / Tukar Produk ({{ count($itemsTukarList) }} Item)
                                                </span>
                                            </div>
                                            <div class="overflow-x-auto">
                                                <table class="w-full text-left text-xs">
                                                    <thead class="bg-slate-50 dark:bg-slate-800/50 text-xs uppercase font-semibold text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-700">
                                                        <tr>
                                                            <th class="py-2 px-3">No</th>
                                                            <th class="py-2 px-3">Produk Pengganti</th>
                                                            <th class="py-2 px-3 text-center">Qty</th>
                                                            <th class="py-2 px-3 text-right">Harga Satuan</th>
                                                            <th class="py-2 px-3 text-right">Subtotal</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                                        @foreach($itemsTukarList as $idx => $tIt)
                                                            <tr>
                                                                <td class="py-2 px-3 text-slate-500 tabular-nums font-mono">{{ $idx + 1 }}</td>
                                                                <td class="py-2 px-3 font-medium text-slate-900 dark:text-white">
                                                                    {{ $tIt['nama_produk'] ?? 'Produk' }}
                                                                    @if(!empty($tIt['sku']))
                                                                        <span class="text-xs text-slate-500 dark:text-slate-400 font-mono block">{{ $tIt['sku'] }}</span>
                                                                    @endif
                                                                </td>
                                                                <td class="py-2 px-3 text-center tabular-nums font-mono text-emerald-600 dark:text-emerald-400 font-bold">
                                                                    {{ $tIt['qty'] ?? 1 }} unit
                                                                </td>
                                                                <td class="py-2 px-3 text-right tabular-nums font-mono text-slate-600 dark:text-slate-300">
                                                                    Rp {{ number_format((float) ($tIt['harga_satuan'] ?? 0), 0, ',', '.') }}
                                                                </td>
                                                                <td class="py-2 px-3 text-right tabular-nums font-mono text-emerald-600 dark:text-emerald-400 font-semibold">
                                                                    Rp {{ number_format((float) ($tIt['subtotal'] ?? 0), 0, ',', '.') }}
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endif

                            @if(empty($daftarMutasi) && empty($itemsList) && empty($itemsTukarList) && empty($ringkasan))
                                <span class="text-slate-400 text-xs italic">Aktivitas tercatat oleh sistem tanpa perubahan nilai.</span>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="py-10">
                        <x-ui.empty-state
                            size="sm"
                            icon="search"
                            title="Tidak Ada Aktivitas"
                            description="Tidak ada aktivitas tercatat untuk filter ini."
                        />
                    </td>
                </tr>
            @endforelse
        </x-ui.data-table>

        @if($aktivitas->total() > $aktivitas->count())
            <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                <span class="tabular-nums font-mono">Halaman {{ $aktivitas->currentPage() }} / {{ max(1, $aktivitas->lastPage()) }} (Total {{ $aktivitas->total() }} aktivitas)</span>
                <div class="flex gap-2">
                    <x-ui.button wire:click="halamanSebelumnya" wire:loading.attr="disabled" :disabled="$aktivitas->onFirstPage()" variant="secondary" size="sm">
                        ← Sebelumnya
                    </x-ui.button>
                    <x-ui.button wire:click="halamanBerikutnya" wire:loading.attr="disabled" :disabled="! $aktivitas->hasMorePages()" variant="secondary" size="sm">
                        Berikutnya →
                    </x-ui.button>
                </div>
            </div>
        @endif
    @endif
</div>
