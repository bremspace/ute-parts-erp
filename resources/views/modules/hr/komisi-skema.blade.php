<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-up-text">Rule Komisi Multi-Aktor</h1>
            <p class="mt-1 text-sm text-up-text-secondary">Komisi karyawan / reseller / agen dari penjualan, lead won, tiket servis, dan target KPI</p>
        </div>
    </div>

    <div class="px-4 py-3 rounded-xl bg-up-primary/10 border border-up-primary/25 text-xs text-up-text-secondary flex items-start gap-2.5">
        <svg class="w-4 h-4 shrink-0 mt-0.5 text-up-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <span>
            <strong class="text-up-text">Komisi teknisi gaji</strong> diatur di sini: Aktor = <em>Karyawan</em>, Trigger = <em>Tiket Servis</em>.
            Dasar hitungan = <strong class="text-up-text">total jasa aktual tiket</strong> (bukan estimasi; part/sparepart tidak dihitung).
            Teknisi non-gaji (bagi hasil) otomatis dikecualikan dari engine ini.
        </span>
    </div>

    @if($pesan)
        <div class="px-4 py-3 rounded-xl bg-emerald-500/12 border border-emerald-500/25 text-sm text-emerald-700 dark:text-emerald-400 font-medium flex items-center gap-2">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
            </svg>
            <span>{{ $pesan }}</span>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Form rule --}}
        <div class="lg:col-span-1">
            <x-ui.card :title="$editId ? 'Ubah Skema' : 'Tambah Skema'">
                <form wire:submit="simpan" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-up-text-secondary mb-1">Nama Skema</label>
                        <input type="text" wire:model="nama" placeholder="mis. Reseller umum 3%"
                            class="block w-full rounded-xl border border-up-border bg-up-bg-surface text-up-text placeholder:text-up-text-muted focus:border-up-primary focus:outline-none text-base sm:text-sm min-h-[44px] px-3 py-2">
                        @error('nama') <span class="text-xs text-red-600 dark:text-red-400 font-medium mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-up-text-secondary mb-1">Tipe Aktor</label>
                            <select wire:model="aktorTipe" class="block w-full rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-sm min-h-[44px] px-3 py-2">
                                <option value="karyawan">Karyawan</option>
                                <option value="reseller">Reseller</option>
                                <option value="agen">Agen</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-up-text-secondary mb-1">Trigger</label>
                            <select wire:model="triggerTipe" class="block w-full rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-sm min-h-[44px] px-3 py-2">
                                <option value="penjualan">Penjualan</option>
                                <option value="lead_won">Lead Won</option>
                                <option value="tiket_servis">Tiket Servis</option>
                                <option value="target_kpi">Target KPI</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-up-text-secondary mb-1">
                            Aktor ID <span class="text-up-text-muted font-normal">(opsional &mdash; kosong = semua)</span>
                        </label>
                        <input type="number" wire:model="aktorId" placeholder="mis. 3"
                            class="block w-full rounded-xl border border-up-border bg-up-bg-surface text-up-text placeholder:text-up-text-muted focus:border-up-primary focus:outline-none text-base sm:text-sm min-h-[44px] px-3 py-2 font-mono tabular-nums">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-up-text-secondary mb-1">Tipe Nilai</label>
                            <select wire:model="tipe" class="block w-full rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-sm min-h-[44px] px-3 py-2">
                                <option value="persen">Persen (%)</option>
                                <option value="nominal">Nominal (Rp)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-up-text-secondary mb-1">Nilai</label>
                            <input type="text" inputmode="numeric" x-format-number wire:model="nilai" placeholder="mis. 5"
                                class="block w-full rounded-xl border border-up-border bg-up-bg-surface text-up-text placeholder:text-up-text-muted focus:border-up-primary focus:outline-none text-base sm:text-sm min-h-[44px] px-3 py-2 tabular-nums font-mono">
                            @error('nilai') <span class="text-xs text-red-600 dark:text-red-400 font-medium mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-up-text-secondary mb-1">Min. Amount (Rp)</label>
                            <input type="text" inputmode="numeric" x-format-number wire:model="minAmount" placeholder="0 = tanpa ambang"
                                class="block w-full rounded-xl border border-up-border bg-up-bg-surface text-up-text placeholder:text-up-text-muted focus:border-up-primary focus:outline-none text-base sm:text-sm min-h-[44px] px-3 py-2 tabular-nums font-mono">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-up-text-secondary mb-1">Kategori <span class="text-up-text-muted font-normal">(opsional)</span></label>
                            <input type="text" wire:model="kategori" placeholder="mis. LCD"
                                class="block w-full rounded-xl border border-up-border bg-up-bg-surface text-up-text placeholder:text-up-text-muted focus:border-up-primary focus:outline-none text-base sm:text-sm min-h-[44px] px-3 py-2">
                        </div>
                    </div>

                    <label class="flex items-center gap-2 text-sm text-up-text-secondary cursor-pointer">
                        <input type="checkbox" wire:model="isAktif" class="rounded border-up-border bg-up-bg-surface text-up-primary focus:ring-up-primary">
                        <span>Aktif</span>
                    </label>

                    <div class="flex items-center gap-2 pt-2">
                        <button type="submit"
                            class="inline-flex justify-center items-center px-4 py-2.5 text-sm font-bold rounded-xl shadow-xs text-white bg-up-primary hover:opacity-90 min-h-[44px] active:scale-[0.98] transition-opacity flex-1 cursor-pointer">
                            {{ $editId ? 'Perbarui Skema' : 'Simpan Skema' }}
                        </button>
                        @if($editId)
                            <button type="button" wire:click="resetForm"
                                class="inline-flex justify-center items-center px-4 py-2.5 text-sm font-semibold rounded-xl border border-up-border text-up-text-secondary hover:bg-up-bg-hover min-h-[44px] active:scale-[0.98] transition-colors cursor-pointer">
                                Batal
                            </button>
                        @endif
                    </div>
                </form>
            </x-ui.card>
        </div>

        {{-- Daftar rule --}}
        <div class="lg:col-span-2">
            <x-ui.card>
                <div class="flex items-center gap-2 mb-4 overflow-x-auto no-scrollbar py-1 -my-1 flex-nowrap sm:flex-wrap">
                    <select wire:model.live="filterAktor" aria-label="Filter Aktor"
                        class="rounded-xl border border-up-border bg-up-bg-surface text-up-text text-base sm:text-sm focus:border-up-primary focus:outline-none min-h-[44px] px-3 py-2">
                        <option value="semua">Semua Aktor</option>
                        <option value="karyawan">Karyawan</option>
                        <option value="reseller">Reseller</option>
                        <option value="agen">Agen</option>
                    </select>
                    <select wire:model.live="filterTrigger" aria-label="Filter Trigger"
                        class="rounded-xl border border-up-border bg-up-bg-surface text-up-text text-base sm:text-sm focus:border-up-primary focus:outline-none min-h-[44px] px-3 py-2">
                        <option value="semua">Semua Trigger</option>
                        <option value="penjualan">Penjualan</option>
                        <option value="lead_won">Lead Won</option>
                        <option value="tiket_servis">Tiket Servis</option>
                        <option value="target_kpi">Target KPI</option>
                    </select>
                </div>

                <x-ui.dual-scroll>
                    <table class="min-w-full divide-y divide-up-border-subtle text-sm">
                        <thead class="bg-up-bg-muted/60">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-up-text-muted uppercase tracking-wider">Nama</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-up-text-muted uppercase tracking-wider">Aktor</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-up-text-muted uppercase tracking-wider">Trigger</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-up-text-muted uppercase tracking-wider">Nilai</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-up-text-muted uppercase tracking-wider">Min</th>
                                <th class="px-4 py-3 text-center text-xs font-semibold text-up-text-muted uppercase tracking-wider">Aktif</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-up-text-muted uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-up-border-subtle">
                            @forelse($skemas as $skema)
                                <tr class="hover:bg-up-bg-hover/60 transition-colors">
                                    <td class="px-4 py-3 text-sm font-medium text-up-text">{{ $skema->nama }}</td>
                                    <td class="px-4 py-3 text-sm text-up-text-secondary capitalize">
                                        {{ $skema->aktor_tipe }}
                                        @if($skema->aktor_id) <span class="text-xs text-up-text-muted font-mono">#{{ $skema->aktor_id }}</span> @endif
                                    </td>
                                    <td class="px-4 py-3 text-sm text-up-text-secondary capitalize">{{ str_replace('_', ' ', $skema->trigger_tipe) }}</td>
                                    <td class="px-4 py-3 text-sm tabular-nums font-mono text-up-text font-medium">
                                        {{ $skema->tipe === 'persen' ? number_format((float) $skema->nilai, 1) . '%' : 'Rp ' . number_format((float) $skema->nilai, 0, ',', '.') }}
                                        @if($skema->kategori) <span class="text-xs font-sans text-up-text-muted">({{ $skema->kategori }})</span> @endif
                                    </td>
                                    <td class="px-4 py-3 text-sm tabular-nums font-mono text-up-text-secondary">{{ $skema->min_amount > 0 ? 'Rp ' . number_format((float) $skema->min_amount, 0, ',', '.') : '-' }}</td>
                                    <td class="px-4 py-3 text-center">
                                        <button type="button" wire:click="toggle({{ $skema->id }})" class="cursor-pointer active:scale-95 transition-transform"
                                            title="{{ $skema->is_aktif ? 'Nonaktifkan' : 'Aktifkan' }}">
                                            <x-ui.badge :status="$skema->is_aktif ? 'aktif' : 'nonaktif'" size="sm" />
                                        </button>
                                    </td>
                                    <td class="px-4 py-3 text-right text-sm space-x-2 whitespace-nowrap">
                                        <button type="button" wire:click="edit({{ $skema->id }})" class="text-up-primary hover:underline cursor-pointer font-medium">Ubah</button>
                                        <button type="button" wire:click="hapus({{ $skema->id }})" wire:confirm="Hapus skema ini?"
                                            class="text-red-600 dark:text-red-400 hover:underline cursor-pointer font-medium">Hapus</button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-8">
                                        <x-ui.empty-state
                                            size="sm"
                                            icon="document"
                                            title="Belum Ada Skema Komisi"
                                            description="Tambahkan aturan komisi pada form di samping."
                                        />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </x-ui.dual-scroll>
            </x-ui.card>
        </div>
    </div>
</div>
