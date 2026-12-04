{{-- Tab 2: Konfigurasi Tier Loyalty & Benefit --}}
<div class="space-y-4">
    {{-- Header Info & Actions Tier --}}
    <x-ui.card>
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                    Tingkatan Membership &amp; Skema Loyalty Reward
                </h3>
                <p class="text-xs text-slate-600 dark:text-slate-300 mt-1 max-w-2xl leading-relaxed">
                    Sistem secara otomatis mengevaluasi dan menaikkan tier membership pelanggan berdasarkan akumulasi total belanja 12 bulan terakhir. Setiap tier menentukan persentase potongan harga di kasir POS serta pengali perolehan poin loyalitas belanja.
                </p>
            </div>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 w-full md:w-auto md:justify-end shrink-0 pt-2 md:pt-0 border-t md:border-t-0 border-slate-200 dark:border-slate-800">
                @can('tier.manage')
                    <x-ui.button wire:click="openTierModal()" variant="primary" class="flex-1 sm:flex-initial min-h-[44px] whitespace-nowrap">
                        + Tambah Tier
                    </x-ui.button>

                    <x-ui.button
                        wire:click="recalcTier"
                        wire:confirm="Jalankan rekalkulasi tier untuk semua pelanggan berdasarkan total belanja 12 bulan terakhir?"
                        variant="secondary"
                        class="flex-1 sm:flex-initial min-h-[44px] whitespace-nowrap"
                        title="Hitung ulang status tier seluruh pelanggan sekarang"
                    >
                        Rekalkulasi Tier
                    </x-ui.button>

                    <x-ui.button
                        wire:click="resetTierKeDefault"
                        wire:confirm="Kembalikan konfigurasi tier membership bawaan sistem (Silver, Gold, Platinum) ke standar default?"
                        variant="ghost"
                        class="flex-1 sm:flex-initial min-h-[44px] whitespace-nowrap"
                        title="Pulihkan standar setting bawaan Silver, Gold, Platinum"
                    >
                        Reset Tier Default
                    </x-ui.button>
                @endcan
            </div>
        </div>
    </x-ui.card>

    {{-- Panel Konfigurasi Loyalty Global & Diskon Partai --}}
    @can('tier.manage')
        <x-ui.card
            title="Konfigurasi Global Poin Loyalty &amp; Harga Partai Member"
            subtitle="Berlaku sebagai nilai default bagi seluruh pelanggan retail/member yang tidak memiliki rasio kustom khusus di tier masing-masing."
        >
            <x-slot:action>
                <x-ui.button wire:click="simpanPengaturanLoyaltyGlobal" variant="primary" size="sm" class="min-h-[40px]">
                    Simpan Pengaturan Global
                </x-ui.button>
            </x-slot:action>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3 text-xs">
                {{-- 1. Rasio Earn Poin Global --}}
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 space-y-1.5">
                    <label class="block font-semibold text-slate-700 dark:text-slate-300 text-xs">Rasio Earn Poin (%)</label>
                    <div class="flex items-center gap-1.5">
                        <input
                            type="number"
                            wire:model="poinEarnPersenGlobal"
                            min="0"
                            step="0.01"
                            class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-bold tabular-nums font-mono text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
                        />
                        <span class="text-slate-500 dark:text-slate-400 font-bold">%</span>
                    </div>
                    <span class="text-xs text-slate-500 dark:text-slate-400 block">% transaksi dikonversi jadi reward poin belanja</span>
                </div>

                {{-- 2. Nilai Tukar Poin Global --}}
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 space-y-1.5">
                    <label class="block font-semibold text-slate-700 dark:text-slate-300 text-xs">Nilai Tukar Poin Default (Rp)</label>
                    <div class="flex items-center gap-1.5">
                        <span class="text-slate-500 dark:text-slate-400 font-bold whitespace-nowrap">1 pt = Rp</span>
                        <input
                            type="number"
                            wire:model="poinRedeemRupiahGlobal"
                            min="0"
                            step="10"
                            class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-bold tabular-nums font-mono text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
                        />
                    </div>
                    <div class="pt-1 border-t border-slate-200 dark:border-slate-700">
                        <span class="text-xs text-slate-500 dark:text-slate-400 block">Maks Potongan Belanja:</span>
                        <div class="flex items-center gap-1 mt-1">
                            <input
                                type="number"
                                wire:model="poinMaksPotonganPersen"
                                min="1"
                                max="100"
                                class="w-full px-2 py-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-bold tabular-nums font-mono text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
                            />
                            <span class="text-slate-500 dark:text-slate-400 text-xs font-bold">%</span>
                        </div>
                    </div>
                </div>

                {{-- 2b. Skema Default Mitra & Proteksi Poin --}}
                <div class="p-3 rounded-xl bg-indigo-500/5 border border-indigo-500/20 space-y-1.5">
                    <label class="block font-semibold text-indigo-600 dark:text-indigo-400 text-xs">Skema Default Mitra (Global)</label>
                    <div class="grid grid-cols-2 gap-1.5">
                        <div>
                            <span class="text-xs text-slate-500 dark:text-slate-400 block">Diskon Reseller</span>
                            <div class="flex items-center gap-1 mt-0.5">
                                <input
                                    type="number"
                                    wire:model="resellerDefaultPersen"
                                    min="0"
                                    max="100"
                                    step="0.5"
                                    class="w-full px-2 py-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-bold tabular-nums font-mono text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                />
                                <span class="text-slate-500 dark:text-slate-400 text-xs font-bold">%</span>
                            </div>
                        </div>
                        <div>
                            <span class="text-xs text-slate-500 dark:text-slate-400 block">Diskon Agen</span>
                            <div class="flex items-center gap-1 mt-0.5">
                                <input
                                    type="number"
                                    wire:model="agenDefaultPersen"
                                    min="0"
                                    max="100"
                                    step="0.5"
                                    class="w-full px-2 py-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-bold tabular-nums font-mono text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                />
                                <span class="text-slate-500 dark:text-slate-400 text-xs font-bold">%</span>
                            </div>
                        </div>
                    </div>
                    <label class="flex items-center gap-1.5 pt-1 border-t border-slate-200 dark:border-slate-700 cursor-pointer select-none">
                        <input
                            type="checkbox"
                            wire:model="mitraDapatPoin"
                            class="accent-indigo-600 w-4 h-4 rounded cursor-pointer"
                        />
                        <span class="text-xs {{ $mitraDapatPoin ? 'text-emerald-600 dark:text-emerald-400 font-bold' : 'text-slate-500 dark:text-slate-400' }}">
                            Mitra Dapat Poin Loyalty
                        </span>
                    </label>
                    <span class="text-xs text-slate-500 dark:text-slate-400 block">Jika nonaktif, reseller/agen tidak diganjar poin (cegah dobel benefit).</span>
                </div>

                {{-- 3. Status Diskon Partai --}}
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 space-y-1.5">
                    <label class="block font-semibold text-slate-700 dark:text-slate-300 text-xs">Harga Pembelian Partai</label>
                    <label class="flex items-center gap-2 mt-1 cursor-pointer select-none">
                        <input
                            type="checkbox"
                            wire:model.live="hargaPartaiAktif"
                            class="accent-emerald-600 w-4 h-4 rounded cursor-pointer"
                        />
                        <span class="font-bold {{ $hargaPartaiAktif ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400' }}">
                            {{ $hargaPartaiAktif ? 'Aktif Otomatis' : 'Nonaktif' }}
                        </span>
                    </label>
                    @if($hargaPartaiAktif)
                        <div class="pt-1.5 border-t border-slate-200 dark:border-slate-700 space-y-1">
                            <span class="text-xs text-slate-500 dark:text-slate-400 block font-medium">Sasaran Pembeli:</span>
                            <select
                                wire:model.live="hargaPartaiBerlakuUntuk"
                                class="w-full px-2.5 py-1.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                            >
                                <option value="semua">Keduanya (Umum &amp; Member)</option>
                                <option value="member">Khusus Member Saja</option>
                                <option value="umum">Khusus Umum Saja</option>
                            </select>
                        </div>
                    @endif
                    <span class="text-xs text-slate-500 dark:text-slate-400 block">Pilih metode Qty, Nominal, atau keduanya di samping</span>
                </div>

                {{-- 3. Aturan Partai Berbasis Qty (Multi-Tier) --}}
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 space-y-2 transition-opacity {{ (!$hargaPartaiAktif || !$hargaPartaiOpsiQty) ? 'opacity-60' : '' }}">
                    <div class="flex items-center justify-between gap-2">
                        <label class="flex items-center gap-1.5 cursor-pointer select-none font-semibold text-slate-800 dark:text-slate-200 text-xs">
                            <input
                                type="checkbox"
                                wire:model.live="hargaPartaiOpsiQty"
                                @disabled(!$hargaPartaiAktif)
                                class="accent-emerald-600 w-4 h-4 rounded cursor-pointer"
                            />
                            <span>Metode Qty (Multi-Tier)</span>
                        </label>
                        <div class="flex items-center gap-1.5">
                            @if($hargaPartaiAktif && $hargaPartaiOpsiQty)
                                <button
                                    type="button"
                                    wire:click="tambahTierQty"
                                    class="px-2 py-0.5 rounded text-xs font-bold bg-indigo-500/15 text-indigo-600 dark:text-indigo-400 hover:bg-indigo-500/25 border border-indigo-500/30 cursor-pointer"
                                    title="Tambah level kuantitas"
                                >
                                    + Level
                                </button>
                            @endif
                            <x-ui.badge :variant="$hargaPartaiOpsiQty && $hargaPartaiAktif ? 'success' : 'default'">
                                {{ $hargaPartaiOpsiQty && $hargaPartaiAktif ? 'Aktif' : 'Off' }}
                            </x-ui.badge>
                        </div>
                    </div>

                    <div class="space-y-1.5 pt-1">
                        @foreach($hargaPartaiTiersQty as $idx => $tierQty)
                            <div class="flex flex-col sm:flex-row sm:items-end gap-2 bg-white dark:bg-slate-900 p-2 rounded-lg border border-slate-200 dark:border-slate-700" wire:key="tier-qty-{{ $idx }}">
                                <span class="text-xs font-bold text-slate-400 w-5">#{{ $idx + 1 }}</span>
                                <div class="flex-1">
                                    <span class="text-xs text-slate-500 dark:text-slate-400 block">Min Qty</span>
                                    <input
                                        type="number"
                                        wire:model="hargaPartaiTiersQty.{{ $idx }}.min_qty"
                                        min="1"
                                        @disabled(!$hargaPartaiAktif || !$hargaPartaiOpsiQty)
                                        class="w-full px-2 py-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-xs font-bold tabular-nums font-mono text-slate-900 dark:text-white disabled:opacity-40"
                                        placeholder="5"
                                    />
                                </div>
                                <div class="flex-1">
                                    <span class="text-xs text-slate-500 dark:text-slate-400 block">Diskon %</span>
                                    <input
                                        type="number"
                                        wire:model="hargaPartaiTiersQty.{{ $idx }}.diskon_persen"
                                        min="0.1"
                                        max="50"
                                        step="0.5"
                                        @disabled(!$hargaPartaiAktif || !$hargaPartaiOpsiQty)
                                        class="w-full px-2 py-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-xs font-bold tabular-nums font-mono text-emerald-600 dark:text-emerald-400 disabled:opacity-40"
                                        placeholder="3"
                                    />
                                </div>
                                @if(count($hargaPartaiTiersQty) > 1 && $hargaPartaiAktif && $hargaPartaiOpsiQty)
                                    <button
                                        type="button"
                                        wire:click="hapusTierQty({{ $idx }})"
                                        class="mt-3.5 text-rose-600 dark:text-rose-400 hover:underline text-xs font-semibold px-1 cursor-pointer"
                                        title="Hapus tingkat ini"
                                    >
                                        Hapus
                                    </button>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- 4. Aturan Partai Berbasis Nominal (Multi-Tier) --}}
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 space-y-2 transition-opacity {{ (!$hargaPartaiAktif || !$hargaPartaiOpsiNominal) ? 'opacity-60' : '' }}">
                    <div class="flex items-center justify-between gap-2">
                        <label class="flex items-center gap-1.5 cursor-pointer select-none font-semibold text-slate-800 dark:text-slate-200 text-xs">
                            <input
                                type="checkbox"
                                wire:model.live="hargaPartaiOpsiNominal"
                                @disabled(!$hargaPartaiAktif)
                                class="accent-emerald-600 w-4 h-4 rounded cursor-pointer"
                            />
                            <span>Metode Nominal (Multi-Tier)</span>
                        </label>
                        <div class="flex items-center gap-1.5">
                            @if($hargaPartaiAktif && $hargaPartaiOpsiNominal)
                                <button
                                    type="button"
                                    wire:click="tambahTierNominal"
                                    class="px-2 py-0.5 rounded text-xs font-bold bg-indigo-500/15 text-indigo-600 dark:text-indigo-400 hover:bg-indigo-500/25 border border-indigo-500/30 cursor-pointer"
                                    title="Tambah level belanja nominal"
                                >
                                    + Level
                                </button>
                            @endif
                            <x-ui.badge :variant="$hargaPartaiOpsiNominal && $hargaPartaiAktif ? 'success' : 'default'">
                                {{ $hargaPartaiOpsiNominal && $hargaPartaiAktif ? 'Aktif' : 'Off' }}
                            </x-ui.badge>
                        </div>
                    </div>

                    <div class="space-y-1.5 pt-1">
                        @foreach($hargaPartaiTiersNominal as $idx => $tierNom)
                            <div class="flex flex-col sm:flex-row sm:items-end gap-2 bg-white dark:bg-slate-900 p-2 rounded-lg border border-slate-200 dark:border-slate-700" wire:key="tier-nom-{{ $idx }}">
                                <span class="text-xs font-bold text-slate-400 w-5">#{{ $idx + 1 }}</span>
                                <div class="flex-1">
                                    <span class="text-xs text-slate-500 dark:text-slate-400 block">Min Belanja Rp</span>
                                    <input
                                        type="number"
                                        wire:model="hargaPartaiTiersNominal.{{ $idx }}.min_nominal"
                                        min="10000"
                                        step="50000"
                                        @disabled(!$hargaPartaiAktif || !$hargaPartaiOpsiNominal)
                                        class="w-full px-2 py-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-xs font-bold tabular-nums font-mono text-slate-900 dark:text-white disabled:opacity-40"
                                        placeholder="1000000"
                                    />
                                </div>
                                <div class="flex-1">
                                    <span class="text-xs text-slate-500 dark:text-slate-400 block">Diskon %</span>
                                    <input
                                        type="number"
                                        wire:model="hargaPartaiTiersNominal.{{ $idx }}.diskon_persen"
                                        min="0.1"
                                        max="50"
                                        step="0.5"
                                        @disabled(!$hargaPartaiAktif || !$hargaPartaiOpsiNominal)
                                        class="w-full px-2 py-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-xs font-bold tabular-nums font-mono text-emerald-600 dark:text-emerald-400 disabled:opacity-40"
                                        placeholder="2"
                                    />
                                </div>
                                @if(count($hargaPartaiTiersNominal) > 1 && $hargaPartaiAktif && $hargaPartaiOpsiNominal)
                                    <button
                                        type="button"
                                        wire:click="hapusTierNominal({{ $idx }})"
                                        class="mt-3.5 text-rose-600 dark:text-rose-400 hover:underline text-xs font-semibold px-1 cursor-pointer"
                                        title="Hapus tingkat ini"
                                    >
                                        Hapus
                                    </button>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- 5. Buffer Operasional & Packing --}}
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 space-y-1.5">
                    <label class="block font-semibold text-slate-700 dark:text-slate-300 text-xs">Buffer Biaya &amp; Error (%)</label>
                    <div class="flex items-center gap-1.5">
                        <input
                            type="number"
                            wire:model="marginGuardBufferPersen"
                            min="0"
                            max="50"
                            step="0.5"
                            class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-bold tabular-nums font-mono text-amber-600 dark:text-amber-400 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                        />
                        <span class="text-slate-500 dark:text-slate-400 font-bold">%</span>
                    </div>
                    <span class="text-xs text-slate-500 dark:text-slate-400 block">Biaya packing, bubble wrap, pembulatan kasir, toleransi error</span>
                </div>

                {{-- 6. Payment Gateway Fee / MDR Toko --}}
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 space-y-1.5">
                    <label class="block font-semibold text-slate-700 dark:text-slate-300 text-xs">MDR Payment Gateway (%)</label>
                    <div class="flex items-center gap-1.5">
                        <input
                            type="number"
                            wire:model="paymentGatewayFeePersen"
                            min="0"
                            max="20"
                            step="0.1"
                            class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-bold tabular-nums font-mono text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
                        />
                        <span class="text-slate-500 dark:text-slate-400 font-bold">%</span>
                    </div>
                    <span class="text-xs text-slate-500 dark:text-slate-400 block">Biaya MDR QRIS / VA jika toko menanggung biaya transaksi</span>
                </div>

                {{-- 7. Estimasi Komisi Penjualan Default --}}
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 space-y-1.5">
                    <label class="block font-semibold text-slate-700 dark:text-slate-300 text-xs">Komisi Penjualan Default (%)</label>
                    <div class="flex items-center gap-1.5">
                        <input
                            type="number"
                            wire:model="komisiAgenDefaultPersen"
                            min="0"
                            max="50"
                            step="0.5"
                            class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-bold tabular-nums font-mono text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
                        />
                        <span class="text-slate-500 dark:text-slate-400 font-bold">%</span>
                    </div>
                    <span class="text-xs text-slate-500 dark:text-slate-400 block">Komisi penjualan agen jika kategori belum punya skema khusus</span>
                </div>

                {{-- 8. Widget Ringkasan SSOT Proteksi Margin --}}
                <div class="p-3.5 rounded-xl bg-indigo-500/5 border border-indigo-500/20 space-y-2 sm:col-span-2 lg:col-span-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-bold text-slate-900 dark:text-white text-xs">
                            SSOT Beban Potongan &amp; Proteksi Margin Toko
                        </span>
                        <x-ui.badge variant="info">Sinkron Otomatis WMS &amp; POS</x-ui.badge>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs">
                        <div class="p-2.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                            <span class="text-slate-500 dark:text-slate-400 block">Diskon Member Max:</span>
                            <strong class="text-indigo-600 dark:text-indigo-400 text-sm font-mono font-bold tabular-nums">{{ $ringkasanPotongan['max_mitra_diskon'] }}%</strong>
                        </div>
                        <div class="p-2.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                            <span class="text-slate-500 dark:text-slate-400 block">Komisi Penjualan:</span>
                            <strong class="text-amber-600 dark:text-amber-400 text-sm font-mono font-bold tabular-nums">{{ $ringkasanPotongan['komisi_persen'] }}%</strong>
                        </div>
                        <div class="p-2.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                            <span class="text-slate-500 dark:text-slate-400 block">Buffer &amp; Fee Gateway:</span>
                            <strong class="text-emerald-600 dark:text-emerald-400 text-sm font-mono font-bold tabular-nums">{{ $ringkasanPotongan['buffer_biaya_persen'] + $ringkasanPotongan['gateway_fee_persen'] }}%</strong>
                        </div>
                        <div class="p-2.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                            <span class="text-slate-500 dark:text-slate-400 block">Total Potongan Wajib:</span>
                            <strong class="text-rose-600 dark:text-rose-400 text-sm font-mono font-bold tabular-nums">{{ $ringkasanPotongan['total_potongan_persen'] }}%</strong>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs pt-1 border-t border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300">
                        <span>Rekomendasi Markup Minimal Retail: <strong class="text-emerald-600 dark:text-emerald-400 font-mono tabular-nums">+{{ $ringkasanPotongan['min_markup_persen'] }}% dari HPP</strong></span>
                        <a href="/app/wms?tab=monitoring_harga" class="text-indigo-600 dark:text-indigo-400 hover:underline font-bold flex items-center gap-1">
                            <span>Buka Audit WMS &rarr;</span>
                        </a>
                    </div>
                </div>
            </div>
        </x-ui.card>
    @endcan

    {{-- Grid Cards Tier Membership --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse($tiers as $t)
            <x-ui.card class="flex flex-col justify-between relative overflow-hidden">
                <div class="space-y-4">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span class="text-xs uppercase tracking-wider font-bold text-slate-500 dark:text-slate-400">Level {{ $t->urutan ?? 1 }}</span>
                            <h4 class="text-base font-bold text-slate-900 dark:text-white mt-0.5">{{ $t->nama }}</h4>
                            <span class="text-xs font-mono text-slate-500 dark:text-slate-400">Kode: {{ $t->kode }}</span>
                        </div>
                        <x-ui.badge :variant="$t->is_active ? 'success' : 'default'">
                            {{ $t->is_active ? 'Aktif' : 'Nonaktif' }}
                        </x-ui.badge>
                    </div>

                    <div class="pt-4 border-t border-slate-200 dark:border-slate-800 space-y-2.5 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500 dark:text-slate-400">Min. Belanja 12 Bln:</span>
                            <span class="font-bold text-slate-900 dark:text-white tabular-nums font-mono">Rp {{ number_format($t->min_belanja_12bulan, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500 dark:text-slate-400">Diskon POS Kasir:</span>
                            <span class="font-bold text-emerald-600 dark:text-emerald-400 tabular-nums font-mono">{{ number_format($t->diskon_persen, 1) }}%</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500 dark:text-slate-400">Pengali Poin Loyalty:</span>
                            <span class="font-bold text-indigo-600 dark:text-indigo-400 tabular-nums font-mono">{{ number_format($t->poin_multiplier, 1) }}x</span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-slate-500 dark:text-slate-400">Nilai Tukar Poin:</span>
                            @if((float) ($t->poin_redeem_rupiah ?? 0) > 0)
                                <span class="font-bold text-amber-600 dark:text-amber-400 tabular-nums font-mono inline-flex items-center gap-1">
                                    Rp {{ number_format($t->poin_redeem_rupiah, 0, ',', '.') }}/pt
                                    <x-ui.badge variant="warning">Kustom</x-ui.badge>
                                </span>
                            @else
                                <span class="font-bold text-slate-700 dark:text-slate-300 tabular-nums font-mono inline-flex items-center gap-1">
                                    Rp {{ number_format($poinRedeemRupiahGlobal, 0, ',', '.') }}/pt
                                    <x-ui.badge variant="default">Default</x-ui.badge>
                                </span>
                            @endif
                        </div>
                        <div class="flex items-center justify-between pt-1">
                            <span class="text-slate-500 dark:text-slate-400">Member Terdaftar:</span>
                            <span class="font-bold text-slate-900 dark:text-white tabular-nums font-mono bg-slate-100 dark:bg-slate-800 px-2 py-0.5 rounded-lg border border-slate-200 dark:border-slate-700">
                                {{ number_format($t->pelanggan_count ?? 0) }} orang
                            </span>
                        </div>
                    </div>
                </div>

                @can('tier.manage')
                    <div class="pt-3 mt-4 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-2">
                        <x-ui.button wire:click="openTierModal({{ $t->id }})" variant="secondary" size="sm">
                            Edit Tier
                        </x-ui.button>

                        @if(($t->pelanggan_count ?? 0) === 0 && (isSuperAdminOrOwner() || auth()->user()?->can('tier.manage')))
                            <x-ui.button
                                wire:click="hapusTier({{ $t->id }})"
                                wire:confirm="Yakin ingin menghapus tier '{{ $t->nama }}'?"
                                variant="danger"
                                size="sm"
                                title="Hapus Tier"
                            >
                                Hapus
                            </x-ui.button>
                        @endif
                    </div>
                @endcan
            </x-ui.card>
        @empty
            <div class="col-span-full py-12">
                <x-ui.empty-state
                    size="sm"
                    icon="check"
                    title="Belum Ada Tier"
                    description="Belum ada tier membership yang dikonfigurasi."
                />
            </div>
        @endforelse
    </div>
</div>
