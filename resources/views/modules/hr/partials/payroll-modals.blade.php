{{-- MODAL 1: BUAT PERIODE BARU --}}
@if($showBuatPeriodeModal)
    @teleport('body')
    <div class="ui-v2 fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-950/60"
         role="dialog" aria-modal="true" aria-labelledby="modal-buat-periode-title"
         wire:keydown.escape="tutupBuatPeriode">
        <div class="max-w-md w-full p-6 space-y-4 bg-up-bg-surface border border-up-border rounded-2xl shadow-2xl">
            <div class="flex items-center justify-between border-b border-up-border-subtle pb-3">
                <h3 id="modal-buat-periode-title" class="text-lg font-bold text-up-text">Buat Periode Payroll Baru</h3>
                <button type="button" wire:click="tutupBuatPeriode" aria-label="Tutup" class="min-h-[36px] min-w-[36px] rounded-xl text-up-text-muted hover:text-up-text hover:bg-up-bg-hover flex items-center justify-center cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>
            <div class="space-y-3">
                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary uppercase mb-1">Format Periode (YYYY-MM)</label>
                    <input type="text" wire:model="inputPeriodeBaru" placeholder="Contoh: 2026-04"
                        class="block w-full rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-sm min-h-[44px] px-3 py-2 font-mono">
                    @error('inputPeriodeBaru') <span class="text-xs text-red-600 dark:text-red-400 mt-1 block">{{ $message }}</span> @enderror
                </div>
                <p class="text-xs text-up-text-secondary">Periode akan mengunci tanggal awal bulan sampai tanggal akhir bulan untuk seluruh kalkulasi slip dan komisi servis.</p>
            </div>
            <div class="flex items-center justify-end gap-2 pt-3 border-t border-up-border-subtle">
                <button type="button" wire:click="tutupBuatPeriode"
                    class="px-4 py-2 text-xs font-semibold rounded-xl border border-up-border text-up-text-secondary hover:bg-up-bg-hover transition-colors min-h-[44px] inline-flex items-center justify-center cursor-pointer">
                    Batal
                </button>
                <button type="button" wire:click="buatPeriode"
                    class="px-4 py-2 text-xs font-bold rounded-xl text-white bg-up-primary hover:opacity-90 transition-opacity shadow-xs min-h-[44px] inline-flex items-center justify-center cursor-pointer">
                    Simpan &amp; Buka Periode
                </button>
            </div>
        </div>
    </div>
    @endteleport
@endif

{{-- MODAL 2: DETAIL SLIP GAJI --}}
@if($showDetailSlipModal && $detailSlip)
    @teleport('body')
    <div class="ui-v2 fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-950/60"
         role="dialog" aria-modal="true" aria-labelledby="modal-detail-slip-title"
         wire:keydown.escape="tutupDetailSlip">
        <div class="max-w-lg w-full p-6 space-y-5 bg-up-bg-surface border border-up-border rounded-2xl shadow-2xl">
            <div class="flex items-center justify-between border-b border-up-border-subtle pb-3 gap-3">
                <div class="min-w-0">
                    <h3 id="modal-detail-slip-title" class="text-lg font-bold text-up-text">Rincian Slip Gaji Karyawan</h3>
                    <p class="text-xs text-up-text-muted font-mono">Periode: {{ $detailSlip['periode'] }}</p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <a href="{{ route('hr.slip.print', $detailSlip['id']) }}" target="_blank"
                        class="min-h-[36px] px-3 py-1.5 rounded-xl bg-up-primary hover:opacity-90 text-white font-bold text-xs inline-flex items-center gap-1.5 transition-opacity cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                        <span>Cetak</span>
                    </a>
                    <button type="button" wire:click="tutupDetailSlip" aria-label="Tutup" class="min-h-[36px] min-w-[36px] rounded-xl text-up-text-muted hover:text-up-text hover:bg-up-bg-hover flex items-center justify-center cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs bg-up-bg-muted/60 border border-up-border-subtle p-3.5 rounded-xl">
                <div>
                    <span class="text-up-text-muted">Nama:</span>
                    <p class="font-semibold text-up-text mt-0.5">{{ $detailSlip['karyawan_nama'] }}</p>
                </div>
                <div>
                    <span class="text-up-text-muted">NIK:</span>
                    <p class="font-semibold text-up-text font-mono mt-0.5">{{ $detailSlip['karyawan_nik'] }}</p>
                </div>
                <div>
                    <span class="text-up-text-muted">Jabatan &amp; Cabang:</span>
                    <p class="font-semibold text-up-text capitalize mt-0.5">{{ $detailSlip['karyawan_jabatan'] }} ({{ $detailSlip['karyawan_cabang'] }})</p>
                </div>
                <div>
                    <span class="text-up-text-muted">Rekening Bank:</span>
                    <p class="font-semibold text-up-text font-mono mt-0.5">{{ $detailSlip['rekening_bank'] }}</p>
                </div>
            </div>

            <div class="space-y-2 text-xs">
                <div class="flex justify-between py-1.5 border-b border-up-border-subtle">
                    <span class="text-up-text-secondary">Gaji Pokok:</span>
                    <span class="font-semibold tabular-nums font-mono text-up-text">Rp {{ number_format($detailSlip['gaji_pokok'], 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between py-1.5 border-b border-up-border-subtle">
                    <span class="text-emerald-600 dark:text-emerald-400">Tunjangan &amp; Insentif Tetap:</span>
                    <span class="font-semibold tabular-nums font-mono text-emerald-600 dark:text-emerald-400">+Rp {{ number_format($detailSlip['total_tunjangan'], 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between py-1.5 border-b border-up-border-subtle">
                    <span class="text-amber-600 dark:text-amber-400">Komisi Teknisi (Tiket Selesai):</span>
                    <span class="font-semibold tabular-nums font-mono text-amber-600 dark:text-amber-400">+Rp {{ number_format($detailSlip['komisi_teknisi'], 0, ',', '.') }}</span>
                </div>
                @if($detailSlip['komisi_internal'] > 0)
                    <div class="flex justify-between py-1.5 border-b border-up-border-subtle">
                        <span class="text-amber-600 dark:text-amber-400">Komisi Multi-Aktor / Penjualan:</span>
                        <span class="font-semibold tabular-nums font-mono text-amber-600 dark:text-amber-400">+Rp {{ number_format($detailSlip['komisi_internal'], 0, ',', '.') }}</span>
                    </div>
                @endif
                <div class="flex justify-between py-1.5 border-b border-up-border-subtle">
                    <span class="text-red-600 dark:text-red-400">Total Potongan (Disiplin &amp; Komponen):</span>
                    <span class="font-semibold tabular-nums font-mono text-red-600 dark:text-red-400">-Rp {{ number_format($detailSlip['total_potongan'], 0, ',', '.') }}</span>
                </div>
                @if($detailSlip['potongan_absen'] > 0)
                    <div class="flex justify-between py-1 pl-4 text-up-text-muted">
                        <span>Porsi Potongan Absensi Tanpa Izin:</span>
                        <span class="tabular-nums font-mono">-Rp {{ number_format($detailSlip['potongan_absen'], 0, ',', '.') }}</span>
                    </div>
                @endif
                <div class="flex justify-between py-2.5 mt-2 bg-up-primary/10 border border-up-primary/25 p-3 rounded-xl text-sm font-bold text-up-primary">
                    <span>Total Take Home Pay (Net):</span>
                    <span class="tabular-nums font-mono">Rp {{ number_format($detailSlip['total_gaji'], 0, ',', '.') }}</span>
                </div>

                @if(!empty($detailSlip['komisi_details']))
                    <div class="pt-2 border-t border-up-border-subtle space-y-1.5">
                        <span class="text-xs font-bold uppercase text-up-text-muted">Rincian Komisi Terkait ({{ count($detailSlip['komisi_details']) }} item):</span>
                        <div class="max-h-28 overflow-y-auto divide-y divide-up-border-subtle text-xs">
                            @foreach($detailSlip['komisi_details'] as $kd)
                                <div class="flex justify-between py-1.5 text-up-text-secondary">
                                    <span class="font-mono">{{ $kd['no_tiket'] !== '-' ? 'Tiket '.$kd['no_tiket'] : 'Komisi' }} ({{ $kd['jenis'] }})</span>
                                    <span class="tabular-nums font-mono font-medium text-amber-600 dark:text-amber-400">+Rp {{ number_format($kd['nominal'], 0, ',', '.') }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <div class="flex items-center justify-between text-xs text-up-text-muted pt-3 border-t border-up-border-subtle">
                <div class="flex items-center gap-2">
                    <span>Status Slip: <span class="font-semibold uppercase text-up-text">{{ $detailSlip['status'] }}</span></span>
                    @if($detailSlip['jurnal_id'])
                        <span class="font-mono text-emerald-600 dark:text-emerald-400 font-semibold">Jurnal #{{ $detailSlip['jurnal_id'] }}</span>
                    @endif
                </div>
                <button type="button" wire:click="tutupDetailSlip"
                    class="px-4 py-2 text-xs font-semibold rounded-xl border border-up-border text-up-text-secondary hover:bg-up-bg-hover transition-colors min-h-[40px] cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>
    </div>
    @endteleport
@endif

{{-- MODAL 3: KELOLA KOMPENSASI KARYAWAN --}}
@if($showKompensasiModal && $selectedKaryawan)
    @teleport('body')
    <div class="ui-v2 fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-950/60"
         role="dialog" aria-modal="true" aria-labelledby="modal-kompensasi-title"
         wire:keydown.escape="tutupKompensasi">
        <div class="max-w-2xl w-full p-6 space-y-6 bg-up-bg-surface border border-up-border rounded-2xl shadow-2xl">
            <div class="flex items-center justify-between border-b border-up-border-subtle pb-3 gap-3">
                <div class="min-w-0">
                    <h3 id="modal-kompensasi-title" class="text-lg font-bold text-up-text">Pengaturan Kompensasi &amp; Gaji Karyawan</h3>
                    <p class="text-xs text-up-text-muted truncate">{{ $selectedKaryawan['nama'] }} ({{ $selectedKaryawan['nik'] }}) &bull; {{ ucfirst($selectedKaryawan['jabatan']) }} - {{ $selectedKaryawan['cabang'] }}</p>
                </div>
                <button type="button" wire:click="tutupKompensasi" aria-label="Tutup" class="min-h-[36px] min-w-[36px] rounded-xl text-up-text-muted hover:text-up-text hover:bg-up-bg-hover flex items-center justify-center cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <div class="p-4 rounded-xl border border-up-border bg-up-bg-muted/50 space-y-2">
                <label class="block text-xs font-semibold uppercase tracking-wider text-up-text-secondary">Gaji Pokok Bulanan (IDR)</label>
                <div class="flex flex-col sm:flex-row gap-2">
                    <div class="relative flex-1">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-sm font-semibold text-up-text-muted">Rp</span>
                        <input type="text" wire:model="inputGajiPokok"
                            class="block w-full pl-10 pr-3 py-2 text-base sm:text-sm font-semibold font-mono tabular-nums min-h-[44px] rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none">
                    </div>
                    <button type="button" wire:click="simpanGajiPokok"
                        class="px-4 py-2 text-xs font-bold rounded-xl text-white bg-up-primary hover:opacity-90 transition-opacity shadow-xs active:scale-[0.98] min-h-[44px] inline-flex items-center justify-center cursor-pointer">
                        Simpan Pokok
                    </button>
                </div>
            </div>

            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <h4 class="text-sm font-semibold text-up-text">Komponen Tambahan (Tunjangan, Potongan, Bonus)</h4>
                    <span class="text-xs text-up-text-muted font-mono">{{ count($komponenList) }} komponen</span>
                </div>

                <div class="divide-y divide-up-border-subtle border border-up-border rounded-xl overflow-hidden max-h-56 overflow-y-auto">
                    @forelse($komponenList as $item)
                        <div class="p-3 flex items-center justify-between hover:bg-up-bg-hover/60 transition-colors gap-3">
                            <div class="flex items-center gap-2.5 min-w-0">
                                @php
                                    $vKomp = match($item['tipe']) {
                                        'tunjangan' => 'mint',
                                        'bonus' => 'amber',
                                        'potongan' => 'danger',
                                        default => 'neutral'
                                    };
                                @endphp
                                <x-ui.badge :variant="$vKomp" size="sm" class="uppercase">{{ $item['tipe'] }}</x-ui.badge>
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-up-text truncate">{{ $item['nama'] }}</p>
                                    <p class="text-xs tabular-nums font-mono text-up-text-muted">
                                        {{ $item['tipe'] === 'potongan' ? '-' : '+' }}Rp {{ number_format($item['nominal_bulanan'], 0, ',', '.') }} / bulan
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <button type="button" wire:click="toggleKomponen({{ $item['id'] }})" class="cursor-pointer">
                                    <x-ui.badge :status="$item['is_aktif'] ? 'aktif' : 'nonaktif'" size="sm" />
                                </button>
                                <button type="button" wire:click="hapusKomponen({{ $item['id'] }})"
                                    class="min-h-[36px] min-w-[36px] rounded-lg flex items-center justify-center text-up-text-muted hover:text-red-600 dark:hover:text-red-400 transition-colors cursor-pointer" title="Hapus" aria-label="Hapus komponen">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                </button>
                            </div>
                        </div>
                    @empty
                        <div class="p-6 text-center text-xs text-up-text-muted">
                            Belum ada komponen tunjangan / potongan tambahan untuk karyawan ini.
                        </div>
                    @endforelse
                </div>

                <div class="p-4 rounded-xl border border-dashed border-up-border space-y-3 bg-up-bg-muted/30">
                    <h5 class="text-xs font-semibold text-up-text-secondary uppercase">Tambah Komponen Gaji Baru</h5>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <select wire:model="newKomponenTipe" aria-label="Tipe komponen"
                            class="block w-full text-base sm:text-xs min-h-[44px] rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none px-3 py-2">
                            <option value="tunjangan">Tunjangan (+)</option>
                            <option value="bonus">Bonus / Insentif (+)</option>
                            <option value="potongan">Potongan (-)</option>
                        </select>
                        <input type="text" wire:model="newKomponenNama" placeholder="Nama (e.g. Uang Makan, BPJS)"
                            class="block w-full text-base sm:text-xs min-h-[44px] rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none px-3 py-2">
                        <input type="text" wire:model="newKomponenNominal" placeholder="Nominal Rp"
                            class="block w-full text-base sm:text-xs min-h-[44px] rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none px-3 py-2 font-mono tabular-nums">
                    </div>
                    <div class="flex justify-end">
                        <button type="button" wire:click="tambahKomponen"
                            class="inline-flex items-center justify-center gap-1.5 px-4 py-2 text-xs font-semibold rounded-xl text-white bg-emerald-600 hover:bg-emerald-700 min-h-[44px] transition-colors shadow-xs active:scale-[0.98] cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                            <span>Tambah Komponen</span>
                        </button>
                    </div>
                </div>
            </div>

            <div class="flex justify-end pt-3 border-t border-up-border-subtle">
                <button type="button" wire:click="tutupKompensasi"
                    class="px-4 py-2 text-xs font-semibold rounded-xl border border-up-border text-up-text-secondary hover:bg-up-bg-hover min-h-[44px] inline-flex items-center justify-center transition-colors cursor-pointer">
                    Selesai
                </button>
            </div>
        </div>
    </div>
    @endteleport
@endif

{{-- MODAL 4: APPROVAL / FINALISASI PAYROLL --}}
@if($showApproveModal)
    @teleport('body')
    <div class="ui-v2 fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-950/60"
         role="dialog" aria-modal="true" aria-labelledby="modal-approve-payroll-title"
         wire:keydown.escape="tutupApproveModal">
        <div class="max-w-md w-full p-6 space-y-4 bg-up-bg-surface border border-up-border rounded-2xl shadow-2xl">
            <div class="flex items-center justify-between border-b border-up-border-subtle pb-3">
                <h3 id="modal-approve-payroll-title" class="text-lg font-bold text-up-text">Approval &amp; Finalisasi Payroll</h3>
                <button type="button" wire:click="tutupApproveModal" aria-label="Tutup" class="min-h-[36px] min-w-[36px] rounded-xl text-up-text-muted hover:text-up-text hover:bg-up-bg-hover flex items-center justify-center cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>
            <div class="space-y-3 text-xs text-up-text-secondary">
                <p>Periode: <strong class="text-up-text font-mono">{{ $periode }}</strong></p>
                <p>Total Beban Payroll: <strong class="text-lg tabular-nums font-mono text-up-primary block mt-0.5">Rp {{ number_format($totalGaji, 0, ',', '.') }}</strong></p>

                @if($totalGaji > \App\Modules\Hr\Services\PayrollService::THRESHOLD_APPROVAL)
                    <div class="p-3 rounded-xl bg-amber-500/10 border border-amber-500/25 text-amber-800 dark:text-amber-200 space-y-1">
                        <p class="font-bold">Perhatian Approval F1-1:</p>
                        <p>Total payroll melebihi ambang batas (Rp {{ number_format(\App\Modules\Hr\Services\PayrollService::THRESHOLD_APPROVAL, 0, ',', '.') }}). Sistem memerlukan persetujuan dari Finance / Super Admin.</p>
                        @if($approvalRequest)
                            <p class="mt-1">Status Request: <strong class="uppercase font-bold">{{ $approvalRequest->status }}</strong></p>
                        @endif
                    </div>
                @endif

                <div class="p-3 rounded-xl bg-up-bg-muted/60 border border-up-border-subtle space-y-1 font-mono text-xs">
                    <p class="font-sans font-bold text-up-text">Pratinjau Jurnal Akuntansi:</p>
                    <p>&bull; D Beban Gaji (520-01) &amp; Komisi (520-09)</p>
                    <p>&bull; K Utang Gaji Karyawan (210-02)</p>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-up-border-subtle">
                <button type="button" wire:click="tutupApproveModal"
                    class="px-4 py-2 text-xs font-semibold rounded-xl border border-up-border text-up-text-secondary hover:bg-up-bg-hover transition-colors min-h-[40px] cursor-pointer">
                    Batal
                </button>
                @if($approvalRequest && $approvalRequest->status === 'disetujui' || $totalGaji <= \App\Modules\Hr\Services\PayrollService::THRESHOLD_APPROVAL)
                    <button type="button" wire:click="finalisasiDisetujui"
                        class="px-4 py-2 text-xs font-bold rounded-xl text-white bg-emerald-600 hover:bg-emerald-700 transition-colors shadow-xs min-h-[40px] cursor-pointer">
                        Finalisasi &amp; Posting Jurnal
                    </button>
                @else
                    <button type="button" wire:click="ajukanApproval"
                        class="px-4 py-2 text-xs font-bold rounded-xl text-white bg-sky-600 hover:bg-sky-700 transition-colors shadow-xs min-h-[40px] cursor-pointer">
                        Kirim Pengajuan Approval
                    </button>
                @endif
            </div>
        </div>
    </div>
    @endteleport
@endif

{{-- MODAL 5: PEMBAYARAN PAYROLL --}}
@if($showBayarModal)
    @teleport('body')
    <div class="ui-v2 fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-950/60"
         role="dialog" aria-modal="true" aria-labelledby="modal-bayar-payroll-title"
         wire:keydown.escape="tutupBayarModal">
        <div class="max-w-md w-full p-6 space-y-4 bg-up-bg-surface border border-up-border rounded-2xl shadow-2xl">
            <div class="flex items-center justify-between border-b border-up-border-subtle pb-3">
                <h3 id="modal-bayar-payroll-title" class="text-lg font-bold text-up-text">Eksekusi Pembayaran Payroll</h3>
                <button type="button" wire:click="tutupBayarModal" aria-label="Tutup" class="min-h-[36px] min-w-[36px] rounded-xl text-up-text-muted hover:text-up-text hover:bg-up-bg-hover flex items-center justify-center cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <div class="space-y-3 text-xs">
                <div>
                    <span class="text-up-text-muted">Periode:</span>
                    <p class="font-bold text-up-text text-sm font-mono">{{ $periode }}</p>
                </div>
                <div>
                    <span class="text-up-text-muted">Total Nominal Dibayar:</span>
                    <p class="text-xl font-bold tabular-nums font-mono text-up-primary">Rp {{ number_format($totalGaji, 0, ',', '.') }}</p>
                </div>

                <div>
                    <label class="block font-semibold uppercase tracking-wider text-up-text-secondary mb-1">Pilih Akun Sumber Dana (Kas / Bank)</label>
                    <select wire:model="akunBayarKode"
                        class="block w-full text-base sm:text-sm min-h-[44px] rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none px-3 py-2">
                        @foreach($akunKasBankList as $akun)
                            <option value="{{ $akun->kode }}">{{ $akun->kode }} - {{ $akun->nama }} ({{ ucfirst($akun->kelompok) }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="p-3 rounded-xl bg-up-primary/8 border border-up-primary/25 text-up-text space-y-1">
                    <p class="font-bold">Efek Pembayaran Akuntansi:</p>
                    <p class="font-mono text-xs">&bull; D Utang Gaji (210-02) Rp {{ number_format($totalGaji, 0, ',', '.') }}</p>
                    <p class="font-mono text-xs">&bull; K {{ $akunBayarKode }} Rp {{ number_format($totalGaji, 0, ',', '.') }}</p>
                    <p class="text-xs text-up-text-secondary mt-1">Status periode akan beralih ke <strong>DIBAYAR</strong>.</p>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-up-border-subtle">
                <button type="button" wire:click="tutupBayarModal"
                    class="px-4 py-2 text-xs font-semibold rounded-xl border border-up-border text-up-text-secondary hover:bg-up-bg-hover min-h-[44px] inline-flex items-center justify-center transition-colors cursor-pointer">
                    Batal
                </button>
                <button type="button" wire:click="bayarPayroll"
                    class="px-5 py-2 text-xs font-bold rounded-xl text-white bg-up-primary hover:opacity-90 transition-opacity shadow-xs active:scale-[0.98] min-h-[44px] inline-flex items-center justify-center cursor-pointer">
                    Konfirmasi Pembayaran
                </button>
            </div>
        </div>
    </div>
    @endteleport
@endif

{{-- MODAL 6: MASTER KARYAWAN (TAMBAH / EDIT) --}}
@if($showTambahKaryawanModal)
    @teleport('body')
    <div class="ui-v2 fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-950/60"
         role="dialog" aria-modal="true" aria-labelledby="modal-master-karyawan-title"
         wire:keydown.escape="tutupTambahKaryawan">
        <div class="max-w-xl w-full p-6 space-y-5 bg-up-bg-surface border border-up-border rounded-2xl shadow-2xl">
            <div class="flex items-center justify-between border-b border-up-border-subtle pb-3">
                <h3 id="modal-master-karyawan-title" class="text-lg font-bold text-up-text">
                    {{ $karyawanEditId ? 'Edit Data Karyawan' : 'Tambah Karyawan Baru' }}
                </h3>
                <button type="button" wire:click="tutupTambahKaryawan" aria-label="Tutup" class="min-h-[36px] min-w-[36px] rounded-xl text-up-text-muted hover:text-up-text hover:bg-up-bg-hover flex items-center justify-center cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                <div>
                    <label class="block font-semibold uppercase text-up-text-secondary mb-1">Nama Lengkap *</label>
                    <input type="text" wire:model="inputNama" placeholder="Nama Karyawan"
                        class="block w-full text-base sm:text-sm min-h-[44px] rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none px-3 py-2">
                    @error('inputNama') <span class="text-red-600 dark:text-red-400 text-xs mt-0.5 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block font-semibold uppercase text-up-text-secondary mb-1">NIK *</label>
                    <input type="text" wire:model="inputNik" placeholder="EMP-0001"
                        class="block w-full text-base sm:text-sm min-h-[44px] rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none px-3 py-2 font-mono">
                    @error('inputNik') <span class="text-red-600 dark:text-red-400 text-xs mt-0.5 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block font-semibold uppercase text-up-text-secondary mb-1">Jabatan *</label>
                    <select wire:model="inputJabatan"
                        class="block w-full text-base sm:text-sm min-h-[44px] rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none px-3 py-2">
                        <option value="teknisi">Teknisi Servis</option>
                        <option value="kasir">Kasir POS</option>
                        <option value="admin">Admin Toko / Gudang</option>
                        <option value="marketing">Marketing / Sales</option>
                        <option value="manager">Manager / Supervisor</option>
                        <option value="staff">Staff Umum</option>
                    </select>
                    @error('inputJabatan') <span class="text-red-600 dark:text-red-400 text-xs mt-0.5 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block font-semibold uppercase text-up-text-secondary mb-1">Cabang Penempatan</label>
                    <select wire:model="inputCabangId"
                        class="block w-full text-base sm:text-sm min-h-[44px] rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none px-3 py-2">
                        <option value="">Kantor Pusat</option>
                        @foreach($cabangList as $cab)
                            <option value="{{ $cab->id }}">{{ $cab->nama }}</option>
                        @endforeach
                    </select>
                </div>

                @if(!$inputBuatUserBaru)
                <div>
                    <label class="block font-semibold uppercase text-up-text-secondary mb-1">Hubungkan Akun User Login</label>
                    <select wire:model="inputUserId"
                        class="block w-full text-base sm:text-sm min-h-[44px] rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none px-3 py-2">
                        <option value="">-- Tidak Terhubung Akun --</option>
                        @foreach($userList as $u)
                            <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>
                        @endforeach
                    </select>
                    <p class="text-xs text-up-text-muted mt-1">Dihubungkan agar karyawan dapat presensi &amp; lihat slip di menu HR Saya.</p>
                </div>
                @endif

                @if(!$karyawanEditId)
                <div class="sm:col-span-2 p-3.5 rounded-xl bg-up-bg-muted/50 border border-up-border-subtle space-y-3">
                    <label class="flex items-center gap-2 text-xs font-bold text-up-text cursor-pointer">
                        <input type="checkbox" wire:model.live="inputBuatUserBaru" class="rounded accent-up-primary w-4 h-4" />
                        <span>Buat Akun Login User Baru untuk Karyawan Ini</span>
                    </label>

                    @if($inputBuatUserBaru)
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1">
                            <div>
                                <label class="block font-semibold uppercase text-up-text-secondary mb-1 text-xs">Email Login *</label>
                                <input type="email" wire:model="inputEmailLogin" placeholder="email@bremspace.id"
                                    class="block w-full text-base sm:text-sm min-h-[40px] rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none px-3 py-1.5">
                                @error('inputEmailLogin') <span class="text-red-600 dark:text-red-400 text-xs mt-0.5 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block font-semibold uppercase text-up-text-secondary mb-1 text-xs">Password Login *</label>
                                <input type="password" wire:model="inputPasswordLogin" placeholder="Min 6 karakter"
                                    class="block w-full text-base sm:text-sm min-h-[40px] rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none px-3 py-1.5">
                                @error('inputPasswordLogin') <span class="text-red-600 dark:text-red-400 text-xs mt-0.5 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block font-semibold uppercase text-up-text-secondary mb-1 text-xs">Role Akun *</label>
                                <select wire:model="inputRoleLogin"
                                    class="block w-full text-base sm:text-sm min-h-[40px] rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none px-3 py-1.5">
                                    @foreach($roleList as $role)
                                        <option value="{{ $role->name }}">{{ $role->name }}</option>
                                    @endforeach
                                </select>
                                @error('inputRoleLogin') <span class="text-red-600 dark:text-red-400 text-xs mt-0.5 block">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    @endif
                </div>
                @endif

                <div>
                    <label class="block font-semibold uppercase text-up-text-secondary mb-1">Tanggal Mulai Masuk *</label>
                    <input type="date" wire:model="inputTglMasuk"
                        class="block w-full text-base sm:text-sm min-h-[44px] rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none px-3 py-2">
                    @error('inputTglMasuk') <span class="text-red-600 dark:text-red-400 text-xs mt-0.5 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block font-semibold uppercase text-up-text-secondary mb-1">Gaji Pokok Default (IDR)</label>
                    <input type="text" wire:model="inputKaryawanGajiPokok" placeholder="Contoh: 3500000"
                        class="block w-full text-base sm:text-sm min-h-[44px] rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none px-3 py-2 font-mono tabular-nums">
                </div>

                <div>
                    <label class="block font-semibold uppercase text-up-text-secondary mb-1">Nomor Rekening Bank</label>
                    <input type="text" wire:model="inputRekeningBank" placeholder="BCA 1234567890 a/n..."
                        class="block w-full text-base sm:text-sm min-h-[44px] rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none px-3 py-2 font-mono">
                </div>

                <div class="sm:col-span-2 flex items-center gap-2 pt-2">
                    <input type="checkbox" wire:model="inputStatusAktif" id="inputStatusAktif"
                        class="rounded border-up-border text-up-primary focus:ring-up-primary w-4 h-4">
                    <label for="inputStatusAktif" class="text-xs text-up-text font-medium cursor-pointer">
                        Karyawan Aktif (diikutsertakan dalam payroll &amp; absensi)
                    </label>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-up-border-subtle">
                <button type="button" wire:click="tutupTambahKaryawan"
                    class="px-4 py-2 text-xs font-semibold rounded-xl border border-up-border text-up-text-secondary hover:bg-up-bg-hover min-h-[44px] inline-flex items-center justify-center transition-colors cursor-pointer">
                    Batal
                </button>
                <button type="button" wire:click="simpanKaryawan"
                    class="px-5 py-2 text-xs font-bold rounded-xl text-white bg-up-primary hover:opacity-90 transition-opacity shadow-xs active:scale-[0.98] min-h-[44px] inline-flex items-center justify-center cursor-pointer">
                    Simpan Karyawan
                </button>
            </div>
        </div>
    </div>
    @endteleport
@endif
