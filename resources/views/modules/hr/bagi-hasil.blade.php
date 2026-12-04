<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-up-text">Bagi Hasil Jasa Teknisi</h1>
            <p class="mt-1 text-sm text-up-text-secondary">Teknisi non-gaji mendapat porsi persentase dari jasa tiket servis yang selesai &mdash; terintegrasi penuh dengan akunting</p>
        </div>
        <a href="/app/hr/karyawan" class="min-h-[40px] inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold rounded-xl border border-up-border bg-up-bg-surface text-up-text-secondary hover:text-up-text hover:bg-up-bg-hover transition-colors shrink-0">
            <span>Tandai Teknisi Bagi Hasil</span>
        </a>
    </div>

    @if($pesan)
        <div class="px-4 py-3 rounded-xl bg-emerald-500/12 border border-emerald-500/25 text-sm text-emerald-700 dark:text-emerald-400 font-medium flex items-center gap-2">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            <span>{{ $pesan }}</span>
        </div>
    @endif

    {{-- Tab nav --}}
    <div class="flex items-center gap-1.5 p-1 rounded-2xl bg-up-bg-muted border border-up-border w-fit overflow-x-auto no-scrollbar">
        @foreach(['rule' => 'Aturan', 'transaksi' => 'Transaksi', 'payout' => 'Payout'] as $tabKey => $tabLabel)
            <button type="button" wire:click="setTab('{{ $tabKey }}')"
                class="px-4 py-2 rounded-xl text-xs font-semibold transition-colors min-h-[40px] cursor-pointer whitespace-nowrap {{ $activeTab === $tabKey ? 'bg-up-primary text-white shadow-xs' : 'text-up-text-secondary hover:text-up-text' }}">
                {{ $tabLabel }}
            </button>
        @endforeach
    </div>

    {{-- TAB: RULE --}}
    @if($activeTab === 'rule')
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-1">
                <x-ui.card :title="$editId ? 'Ubah Aturan' : 'Tambah Aturan'" subtitle="Prioritas: per teknisi > per cabang > global.">
                    <form wire:submit="simpanRule" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-up-text-secondary mb-1">Nama Aturan</label>
                            <input type="text" wire:model="nama" placeholder="mis. Teknisi senior 60%"
                                class="block w-full rounded-xl border border-up-border bg-up-bg-surface text-up-text placeholder:text-up-text-muted focus:border-up-primary focus:outline-none text-base sm:text-sm min-h-[44px] px-3 py-2">
                            @error('nama') <span class="text-xs text-red-600 dark:text-red-400 font-medium mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-sm font-medium text-up-text-secondary mb-1">Cabang <span class="text-up-text-muted font-normal">(opsional)</span></label>
                                <select wire:model="ruleCabangId" class="block w-full rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-sm min-h-[44px] px-3 py-2">
                                    <option value="">Semua Cabang</option>
                                    @foreach($cabangList as $cb)
                                        <option value="{{ $cb->id }}">{{ $cb->nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-up-text-secondary mb-1">Teknisi <span class="text-up-text-muted font-normal">(opsional)</span></label>
                                <select wire:model="ruleKaryawanId" class="block w-full rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-sm min-h-[44px] px-3 py-2">
                                    <option value="">Semua Teknisi</option>
                                    @foreach($karyawans as $k)
                                        <option value="{{ $k->id }}">{{ $k->nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-sm font-medium text-up-text-secondary mb-1">Persen Jasa (%)</label>
                                <input type="text" inputmode="numeric" x-format-number wire:model="persen" placeholder="mis. 50"
                                    class="block w-full rounded-xl border border-up-border bg-up-bg-surface text-up-text placeholder:text-up-text-muted focus:border-up-primary focus:outline-none text-base sm:text-sm min-h-[44px] px-3 py-2 tabular-nums font-mono">
                                @error('persen') <span class="text-xs text-red-600 dark:text-red-400 font-medium mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-up-text-secondary mb-1">Min. Jasa (Rp)</label>
                                <input type="text" inputmode="numeric" x-format-number wire:model="minJasa" placeholder="0 = tanpa ambang"
                                    class="block w-full rounded-xl border border-up-border bg-up-bg-surface text-up-text placeholder:text-up-text-muted focus:border-up-primary focus:outline-none text-base sm:text-sm min-h-[44px] px-3 py-2 tabular-nums font-mono">
                            </div>
                        </div>

                        <label class="flex items-center gap-2 text-sm text-up-text-secondary cursor-pointer">
                            <input type="checkbox" wire:model="isAktif" class="rounded border-up-border bg-up-bg-surface text-up-primary focus:ring-up-primary">
                            <span>Aktif</span>
                        </label>

                        <div class="flex items-center gap-2 pt-2">
                            <button type="submit"
                                class="inline-flex justify-center items-center px-4 py-2.5 text-sm font-bold rounded-xl shadow-xs text-white bg-up-primary hover:opacity-90 min-h-[44px] active:scale-[0.98] transition-opacity flex-1 cursor-pointer">
                                {{ $editId ? 'Perbarui Aturan' : 'Simpan Aturan' }}
                            </button>
                            @if($editId)
                                <button type="button" wire:click="resetRuleForm"
                                    class="inline-flex justify-center items-center px-4 py-2.5 text-sm font-semibold rounded-xl border border-up-border text-up-text-secondary hover:bg-up-bg-hover min-h-[44px] active:scale-[0.98] transition-colors cursor-pointer">
                                    Batal
                                </button>
                            @endif
                        </div>
                    </form>
                </x-ui.card>
            </div>

            <div class="lg:col-span-2">
                <x-ui.card>
                    <div class="flex items-center gap-2 mb-4">
                        <select wire:model.live="filterRule" aria-label="Filter Aturan"
                            class="rounded-xl border border-up-border bg-up-bg-surface text-up-text text-base sm:text-sm focus:border-up-primary focus:outline-none min-h-[44px] px-3 py-2">
                            <option value="semua">Semua Aturan</option>
                            <option value="teknisi">Per Teknisi</option>
                            <option value="cabang">Per Cabang</option>
                            <option value="global">Global</option>
                        </select>
                    </div>

                    <x-ui.dual-scroll>
                        <table class="min-w-full divide-y divide-up-border-subtle text-sm">
                            <thead class="bg-up-bg-muted/60">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-up-text-muted uppercase tracking-wider">Nama</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-up-text-muted uppercase tracking-wider">Cakupan</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-up-text-muted uppercase tracking-wider">Persen</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-up-text-muted uppercase tracking-wider">Min. Jasa</th>
                                    <th class="px-4 py-3 text-center text-xs font-semibold text-up-text-muted uppercase tracking-wider">Aktif</th>
                                    <th class="px-4 py-3 text-right text-xs font-semibold text-up-text-muted uppercase tracking-wider">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-up-border-subtle">
                                @forelse($rules as $rule)
                                    <tr class="hover:bg-up-bg-hover/60 transition-colors">
                                        <td class="px-4 py-3 text-sm font-medium text-up-text">{{ $rule->nama }}</td>
                                        <td class="px-4 py-3 text-sm text-up-text-secondary">
                                            @if($rule->karyawan)
                                                <span class="font-medium text-up-text">{{ $rule->karyawan->nama }}</span>
                                                <span class="text-xs text-up-text-muted block">Teknisi</span>
                                            @elseif($rule->cabang)
                                                <span class="font-medium text-up-text">{{ $rule->cabang->nama }}</span>
                                                <span class="text-xs text-up-text-muted block">Cabang</span>
                                            @else
                                                <span class="text-up-text-muted">Semua teknisi &amp; cabang</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-sm tabular-nums font-mono text-up-text font-semibold">{{ number_format((float) $rule->persen, 2, ',', '.') }}%</td>
                                        <td class="px-4 py-3 text-sm tabular-nums font-mono text-up-text-secondary">{{ $rule->min_jasa > 0 ? 'Rp '.number_format((float) $rule->min_jasa, 0, ',', '.') : '-' }}</td>
                                        <td class="px-4 py-3 text-center">
                                            <button type="button" wire:click="toggleRule({{ $rule->id }})" class="cursor-pointer active:scale-95 transition-transform"
                                                title="{{ $rule->is_aktif ? 'Nonaktifkan' : 'Aktifkan' }}">
                                                <x-ui.badge :status="$rule->is_aktif ? 'aktif' : 'nonaktif'" size="sm" />
                                            </button>
                                        </td>
                                        <td class="px-4 py-3 text-right text-sm space-x-2 whitespace-nowrap">
                                            <button type="button" wire:click="editRule({{ $rule->id }})" class="text-up-primary hover:underline cursor-pointer font-medium">Ubah</button>
                                            <button type="button" wire:click="hapusRule({{ $rule->id }})" wire:confirm="Hapus aturan ini?"
                                                class="text-red-600 dark:text-red-400 hover:underline cursor-pointer font-medium">Hapus</button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-4 py-8">
                                            <x-ui.empty-state size="sm" icon="document" title="Belum Ada Aturan Bagi Hasil" description="Tambahkan aturan pada form di sebelah kiri." />
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </x-ui.dual-scroll>
                </x-ui.card>
            </div>
        </div>
    @endif

    {{-- TAB: TRANSAKSI --}}
    @if($activeTab === 'transaksi')
        <x-ui.card>
            <div class="space-y-4">
                <div class="flex flex-wrap items-center gap-2">
                    <input type="month" wire:model.live="filterPeriode" aria-label="Filter Periode"
                        class="rounded-xl border border-up-border bg-up-bg-surface text-up-text text-base sm:text-sm focus:border-up-primary focus:outline-none min-h-[44px] px-3 py-2">
                    <select wire:model.live="filterTeknisi" aria-label="Filter Teknisi"
                        class="rounded-xl border border-up-border bg-up-bg-surface text-up-text text-base sm:text-sm focus:border-up-primary focus:outline-none min-h-[44px] px-3 py-2">
                        <option value="semua">Semua Teknisi</option>
                        @foreach($karyawans as $k)
                            <option value="{{ $k->id }}">{{ $k->nama }}</option>
                        @endforeach
                    </select>
                    <select wire:model.live="filterStatus" aria-label="Filter Status"
                        class="rounded-xl border border-up-border bg-up-bg-surface text-up-text text-base sm:text-sm focus:border-up-primary focus:outline-none min-h-[44px] px-3 py-2">
                        <option value="semua">Semua Status</option>
                        <option value="pending">Pending</option>
                        <option value="disetujui">Disetujui</option>
                        <option value="cair">Cair</option>
                        <option value="dibatalkan">Dibatalkan</option>
                    </select>
                    <div class="ml-auto text-xs text-up-text-secondary">
                        Total: <strong class="text-up-text tabular-nums font-mono">Rp {{ number_format($transaksis->sum('nominal'), 0, ',', '.') }}</strong>
                        ({{ $transaksis->count() }} tiket)
                    </div>
                </div>

                <x-ui.dual-scroll>
                    <table class="min-w-full divide-y divide-up-border-subtle text-sm">
                        <thead class="bg-up-bg-muted/60">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-up-text-muted uppercase tracking-wider">No Bagi Hasil</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-up-text-muted uppercase tracking-wider">Tiket</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-up-text-muted uppercase tracking-wider">Teknisi</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-up-text-muted uppercase tracking-wider">Periode</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-up-text-muted uppercase tracking-wider">Total Jasa</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-up-text-muted uppercase tracking-wider">Persen</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-up-text-muted uppercase tracking-wider">Nominal</th>
                                <th class="px-4 py-3 text-center text-xs font-semibold text-up-text-muted uppercase tracking-wider">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-up-border-subtle">
                            @forelse($transaksis as $t)
                                <tr class="hover:bg-up-bg-hover/60 transition-colors">
                                    <td class="px-4 py-3 text-sm font-mono text-up-text">{{ $t['no_bagi_hasil'] }}</td>
                                    <td class="px-4 py-3 text-sm text-up-text-secondary font-mono">{{ $t['no_tiket'] }}</td>
                                    <td class="px-4 py-3 text-sm text-up-text-secondary">{{ $t['karyawan_nama'] }}</td>
                                    <td class="px-4 py-3 text-sm tabular-nums font-mono text-up-text-secondary">{{ $t['periode'] }}</td>
                                    <td class="px-4 py-3 text-sm tabular-nums font-mono text-up-text-secondary text-right">Rp {{ number_format($t['total_jasa'], 0, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-sm tabular-nums font-mono text-up-text-secondary text-right">{{ number_format($t['persen'], 2, ',', '.') }}%</td>
                                    <td class="px-4 py-3 text-sm tabular-nums font-mono text-up-text font-semibold text-right">Rp {{ number_format($t['nominal'], 0, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-center">
                                        @php
                                            $vTrx = match($t['status']) {
                                                'pending' => 'amber',
                                                'disetujui' => 'primary',
                                                'cair' => 'mint',
                                                default => 'neutral',
                                            };
                                        @endphp
                                        <x-ui.badge :variant="$vTrx" size="sm">{{ ucfirst($t['status']) }}</x-ui.badge>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-4 py-8">
                                        <x-ui.empty-state size="sm" icon="document" title="Belum Ada Transaksi Bagi Hasil" description="Belum ada transaksi bagi hasil pada filter ini." />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </x-ui.dual-scroll>
            </div>
        </x-ui.card>
    @endif

    {{-- TAB: PAYOUT --}}
    @if($activeTab === 'payout')
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-1 space-y-6">
                <x-ui.card title="Periode Payout">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-up-text-secondary mb-1">Periode</label>
                            <select wire:model.live="periode" class="block w-full rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-sm min-h-[44px] px-3 py-2">
                                <option value="">Pilih periode</option>
                                @if($periode && ! in_array($periode, $periodeList))
                                    <option value="{{ $periode }}">{{ $periode }}</option>
                                @endif
                                @foreach($periodeList as $id => $p)
                                    <option value="{{ $p }}">{{ $p }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-up-text-secondary mb-1">Buat Periode Baru</label>
                            <div class="flex gap-2">
                                <input type="month" wire:model="inputPeriodeBaru" class="flex-1 rounded-xl border border-up-border bg-up-bg-surface text-up-text text-base sm:text-sm min-h-[44px] px-3 py-2">
                                <button type="button" wire:click="buatPeriode" class="px-4 py-2 rounded-xl text-sm font-bold bg-up-text text-up-bg-surface min-h-[44px] active:scale-[0.98] transition-opacity hover:opacity-90 cursor-pointer">Buat</button>
                            </div>
                            @error('inputPeriodeBaru') <span class="text-xs text-red-600 dark:text-red-400 font-medium mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="pt-3 border-t border-up-border-subtle">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-sm font-semibold text-up-text-secondary">Status Periode</span>
                                @if($periodeRecord)
                                    @php
                                        $vPer = match($periodeRecord['status']) {
                                            'draft' => 'amber',
                                            'selesai' => 'primary',
                                            default => 'mint',
                                        };
                                    @endphp
                                    <x-ui.badge :variant="$vPer" size="sm">{{ ucfirst($periodeRecord['status']) }}</x-ui.badge>
                                @else
                                    <span class="text-xs text-up-text-muted">Belum dibuat</span>
                                @endif
                            </div>
                            @if($periodeRecord)
                                <div class="text-xs text-up-text-secondary space-y-1">
                                    <div>Total: <strong class="text-up-text tabular-nums font-mono">Rp {{ number_format($periodeRecord['total'], 0, ',', '.') }}</strong> ({{ $periodeRecord['jumlah_tiket'] }} tiket)</div>
                                    @if($periodeRecord['no_jurnal_accrue']) <div>Jurnal accrual: <span class="font-mono text-up-text">{{ $periodeRecord['no_jurnal_accrue'] }}</span></div> @endif
                                    @if($periodeRecord['no_jurnal_bayar']) <div>Jurnal bayar: <span class="font-mono text-up-text">{{ $periodeRecord['no_jurnal_bayar'] }}</span></div> @endif
                                </div>
                            @endif
                        </div>
                    </div>
                </x-ui.card>

                <x-ui.card title="Aksi">
                    <div class="space-y-3">
                        <button type="button" wire:click="hitung" class="w-full px-4 py-2.5 rounded-xl text-sm font-bold border border-up-border text-up-text hover:bg-up-bg-hover min-h-[44px] active:scale-[0.98] transition-colors cursor-pointer">
                            1. Hitung Ulang
                        </button>
                        <button type="button" wire:click="ajukanProses" class="w-full px-4 py-2.5 rounded-xl text-sm font-bold text-white bg-up-primary hover:opacity-90 min-h-[44px] active:scale-[0.98] transition-opacity cursor-pointer">
                            2. Ajukan &amp; Proses (Jurnal Accrual)
                        </button>
                        <button type="button" wire:click="bukaBayarModal" class="w-full px-4 py-2.5 rounded-xl text-sm font-bold text-white bg-emerald-600 hover:bg-emerald-700 min-h-[44px] active:scale-[0.98] transition-colors cursor-pointer">
                            3. Bayar (Jurnal Kas)
                        </button>
                        <p class="text-xs text-up-text-muted leading-relaxed">
                            Accrual: debit Beban Bagi Hasil (520-11) / kredit Utang Bagi Hasil Teknisi (210-06). Di atas Rp 10.000.000 wajib persetujuan finance via Approval Engine.
                        </p>
                    </div>
                </x-ui.card>
            </div>

            <div class="lg:col-span-2">
                <x-ui.card title="Rekap per Teknisi — {{ $periode ?: 'pilih periode' }}">
                    <x-slot:action>
                        <div class="text-xs text-up-text-secondary">
                            Total: <strong class="text-up-text tabular-nums font-mono">Rp {{ number_format($totalRekap, 0, ',', '.') }}</strong>
                        </div>
                    </x-slot:action>

                    <x-ui.dual-scroll>
                        <table class="min-w-full divide-y divide-up-border-subtle text-sm">
                            <thead class="bg-up-bg-muted/60">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-up-text-muted uppercase tracking-wider">Teknisi</th>
                                    <th class="px-4 py-3 text-right text-xs font-semibold text-up-text-muted uppercase tracking-wider">Tiket</th>
                                    <th class="px-4 py-3 text-right text-xs font-semibold text-up-text-muted uppercase tracking-wider">Total Jasa</th>
                                    <th class="px-4 py-3 text-right text-xs font-semibold text-up-text-muted uppercase tracking-wider">Bagi Hasil</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-up-border-subtle">
                                @forelse($rekap as $r)
                                    <tr class="hover:bg-up-bg-hover/60 transition-colors">
                                        <td class="px-4 py-3 text-sm font-medium text-up-text">{{ $r['nama'] }}</td>
                                        <td class="px-4 py-3 text-sm tabular-nums font-mono text-up-text-secondary text-right">{{ $r['jumlah_tiket'] }}</td>
                                        <td class="px-4 py-3 text-sm tabular-nums font-mono text-up-text-secondary text-right">Rp {{ number_format($r['total_jasa'], 0, ',', '.') }}</td>
                                        <td class="px-4 py-3 text-sm tabular-nums font-mono text-up-text font-semibold text-right">Rp {{ number_format($r['total_nominal'], 0, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-4 py-8">
                                            <x-ui.empty-state size="sm" icon="document" title="Tidak Ada Bagi Hasil Pending" description="Tidak ada bagi hasil pending pada periode ini." />
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </x-ui.dual-scroll>
                </x-ui.card>
            </div>
        </div>
    @endif

    {{-- MODAL BAYAR --}}
    @if($showBayarModal)
        @teleport('body')
        <div class="ui-v2 fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60"
             role="dialog"
             aria-modal="true"
             aria-labelledby="modal-bayar-bh-title"
             wire:click.self="tutupBayarModal"
             wire:keydown.escape="tutupBayarModal">
            <div class="w-full max-w-md p-6 space-y-4 bg-up-bg-surface border border-up-border rounded-2xl shadow-2xl">
                <h3 id="modal-bayar-bh-title" class="text-lg font-bold text-up-text">Bayar Bagi Hasil &mdash; {{ $periode }}</h3>
                <div class="text-sm text-up-text-secondary">
                    Total: <strong class="tabular-nums font-mono text-up-text">Rp {{ number_format($periodeRecord['total'] ?? 0, 0, ',', '.') }}</strong>
                </div>
                <div>
                    <label class="block text-sm font-medium text-up-text-secondary mb-1">Dari Akun Kas / Bank</label>
                    <select wire:model="akunBayarKode" class="block w-full rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-sm min-h-[44px] px-3 py-2">
                        @foreach($akunKasBankList as $akun)
                            <option value="{{ $akun->kode }}">{{ $akun->kode }} &mdash; {{ $akun->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2 pt-2">
                    <button type="button" wire:click="bayar" class="flex-1 px-4 py-2.5 rounded-xl text-sm font-bold text-white bg-emerald-600 hover:bg-emerald-700 min-h-[44px] active:scale-[0.98] transition-colors cursor-pointer">
                        Konfirmasi Pembayaran
                    </button>
                    <button type="button" wire:click="tutupBayarModal" class="px-4 py-2.5 rounded-xl text-sm font-semibold border border-up-border text-up-text-secondary hover:bg-up-bg-hover min-h-[44px] active:scale-[0.98] transition-colors cursor-pointer">
                        Batal
                    </button>
                </div>
            </div>
        </div>
        @endteleport
    @endif
</div>
