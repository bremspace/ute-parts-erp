{{-- Tab: Konfigurasi Pajak & PPN --}}
<div class="space-y-6">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <x-ui.card title="Pengaturan Pajak Aplikasi" subtitle="Pilih apakah aplikasi memungut pajak (PPN/lainnya) atau beroperasi tanpa pajak">
                <form wire:submit.prevent="simpanPajak" class="space-y-5">
                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 space-y-2">
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Target Penerapan Konfigurasi</label>
                        <select wire:model.live="pajakForm.target" class="w-full px-3 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <option value="global">Global (Berlaku untuk Semua Cabang)</option>
                            @foreach($cabangs as $c)
                                <option value="{{ $c->id }}">Cabang: {{ $c->nama }} ({{ $c->kode }})</option>
                            @endforeach
                        </select>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Pilih cabang tertentu bila ada cabang PKP (Pengusaha Kena Pajak) dan cabang non-PKP.</p>
                    </div>

                    <div class="p-4 rounded-xl {{ $pajakForm['enabled'] ? 'bg-indigo-500/10 border-indigo-500/30' : 'bg-slate-50 dark:bg-slate-800/50 border-slate-200 dark:border-slate-700' }} border transition-colors">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <div class="text-sm font-bold text-slate-900 dark:text-white flex items-center gap-2 flex-wrap">
                                    <span>Status Pajak:</span>
                                    <x-ui.badge :variant="$pajakForm['enabled'] ? 'success' : 'default'">
                                        {{ $pajakForm['enabled'] ? 'AKTIF (DENGAN PAJAK)' : 'NONAKTIF (TANPA PAJAK)' }}
                                    </x-ui.badge>
                                </div>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                                    {{ $pajakForm['enabled'] ? 'Aplikasi akan menghitung pajak secara otomatis pada POS Kasir & Transaksi Marketplace.' : 'Aplikasi berjalan murni tanpa pungutan pajak. Subtotal = Total bayar tanpa potongan/beban pajak.' }}
                                </p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                <input type="checkbox" wire:model.live="pajakForm.enabled" class="sr-only peer">
                                <div class="w-11 h-6 bg-slate-300 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-transform peer-checked:bg-emerald-500"></div>
                            </label>
                        </div>
                    </div>

                    @if($pajakForm['enabled'])
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nama / Label Pajak *</label>
                                <input type="text" wire:model="pajakForm.nama" placeholder="Contoh: PPN, PB1, Pajak Resto" class="w-full px-3 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Nama ini dicetak di struk belanja kasir dan faktur penjualan.</p>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Tarif Pajak (%) *</label>
                                <div class="relative">
                                    <input type="number" step="0.1" min="0" max="100" wire:model="pajakForm.percent" class="w-full px-3 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium tabular-nums font-mono pr-8 text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                                    <span class="absolute right-3 top-2.5 text-xs text-slate-400 font-bold">%</span>
                                </div>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Standar Indonesia: 11% (atau 12% sesuai regulasi UU HPP).</p>
                            </div>

                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Sistem Perhitungan Pajak</label>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <label class="p-3.5 rounded-xl border cursor-pointer transition-colors {{ $pajakForm['mode'] === 'exclusive' ? 'border-indigo-500 bg-indigo-500/10' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900' }}">
                                        <input type="radio" wire:model="pajakForm.mode" value="exclusive" class="sr-only">
                                        <p class="text-xs font-bold text-slate-900 dark:text-white">Tax-Exclusive (Tambahan)</p>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Harga katalog adalah DPP murni. Pajak ditambahkan di akhir kasir (Total = Harga + Pajak).</p>
                                    </label>

                                    <label class="p-3.5 rounded-xl border cursor-pointer transition-colors {{ $pajakForm['mode'] === 'inclusive' ? 'border-indigo-500 bg-indigo-500/10' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900' }}">
                                        <input type="radio" wire:model="pajakForm.mode" value="inclusive" class="sr-only">
                                        <p class="text-xs font-bold text-slate-900 dark:text-white">Tax-Inclusive (Sudah Termasuk)</p>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Harga katalog sudah termasuk pajak. Pajak dihitung mundur dari nilai bayar konsumen.</p>
                                    </label>
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="pt-4 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between gap-2 flex-wrap">
                        <x-ui.button type="submit" variant="success">Simpan Pengaturan Pajak</x-ui.button>
                        <span class="text-xs text-slate-500 dark:text-slate-400">Target: <strong class="text-slate-900 dark:text-white">{{ $pajakForm['target'] === 'global' ? 'Global (Semua Cabang)' : 'Cabang Tertentu' }}</strong></span>
                    </div>
                </form>
            </x-ui.card>
        </div>

        <div class="space-y-6">
            <x-ui.card title="Simulasi Perhitungan" subtitle="Contoh transaksi nominal Rp 100.000">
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
                    <div class="flex justify-between py-1.5 border-b border-slate-200 dark:border-slate-800">
                        <span class="text-slate-500 dark:text-slate-400">Status Pajak</span>
                        <span class="font-bold {{ $isAktif ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-600 dark:text-slate-300' }}">
                            {{ $isAktif ? 'Aktif (' . ($pajakForm['nama'] ?? 'PPN') . ' ' . $tarifSimulasi . '%)' : 'Nonaktif (Tanpa Pajak)' }}
                        </span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-slate-200 dark:border-slate-800">
                        <span class="text-slate-500 dark:text-slate-400">Dasar Pengenaan Pajak (DPP)</span>
                        <span class="font-bold text-slate-900 dark:text-white font-mono tabular-nums">Rp {{ number_format($dppSim, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-slate-200 dark:border-slate-800">
                        <span class="text-slate-500 dark:text-slate-400">Nilai {{ $pajakForm['nama'] ?? 'Pajak' }}</span>
                        <span class="font-bold {{ $pajakSim > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400' }} font-mono tabular-nums">Rp {{ number_format($pajakSim, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between py-2 border-t border-slate-200 dark:border-slate-700 font-bold text-sm">
                        <span class="text-slate-900 dark:text-white">Total Akhir Ditagih</span>
                        <span class="text-indigo-600 dark:text-indigo-400 font-mono tabular-nums">Rp {{ number_format($totalSim, 0, ',', '.') }}</span>
                    </div>
                </div>

                <div class="mt-5 p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 text-xs space-y-1.5 text-slate-600 dark:text-slate-300">
                    <p class="font-bold text-slate-900 dark:text-white">Pembukuan Akuntansi:</p>
                    <p>• Pendapatan Penjualan: diakui sebesar <strong class="text-slate-900 dark:text-white">DPP</strong> (akun 410-01).</p>
                    <p>• Utang Pajak Keluaran: dialokasikan ke akun <strong class="text-emerald-600 dark:text-emerald-400">220-01</strong>.</p>
                    <p>• Jika nonaktif: 100% total transaksi dibukukan ke pendapatan tanpa pos utang pajak.</p>
                </div>
            </x-ui.card>

            <x-ui.card title="Kepatuhan &amp; Laporan" subtitle="Konektivitas dengan modul Akunting">
                <p class="text-xs text-slate-600 dark:text-slate-300">
                    Seluruh rekonsiliasi PPN Keluaran &amp; PPN Masukan dapat dipantau dan diekspor ke format e-Faktur di menu:
                </p>
                <a href="{{ route('laporan.pajak') }}" class="mt-3 inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-indigo-600 dark:text-indigo-400 font-bold text-xs transition-colors">
                    <span>Buka Laporan Pajak Bulanan &rarr;</span>
                </a>
            </x-ui.card>
        </div>
    </div>
</div>
