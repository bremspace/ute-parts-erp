{{-- Modal: Tier (Tambah / Edit) --}}
@if($showTierModal)
    @teleport('body')
        <div
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-3 sm:p-4"
            role="dialog"
            aria-modal="true"
            aria-label="{{ $tierForm['id'] ? 'Edit Tier Membership' : 'Tambah Tier Baru' }}"
        >
            <x-ui.card :title="$tierForm['id'] ? 'Edit Tier Membership' : 'Tambah Tier Baru'" class="w-full max-w-md max-h-[90vh] overflow-y-auto shadow-xl">
                <x-slot:action>
                    <x-ui.button wire:click="$set('showTierModal', false)" variant="ghost" size="sm" class="min-h-11 min-w-11" aria-label="Tutup">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </x-ui.button>
                </x-slot:action>

                <div class="space-y-4">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nama Tier *</label>
                            <input type="text" wire:model="tierForm.nama" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Gold" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Kode *</label>
                            <input type="text" wire:model="tierForm.kode" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-medium font-mono text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="gold" />
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Min. Belanja 12 Bulan (Rp) *</label>
                        <input type="text" inputmode="numeric" x-format-number wire:model="tierForm.min_belanja_12bulan" min="0" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-bold tabular-nums font-mono text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Diskon Kasir POS (%)</label>
                            <input type="number" wire:model="tierForm.diskon_persen" step="0.5" min="0" max="100" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-bold tabular-nums font-mono text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Pengali Poin Loyalty</label>
                            <input type="number" wire:model="tierForm.poin_multiplier" step="0.1" min="0" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-bold tabular-nums font-mono text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nilai Tukar 1 Poin (Rp) - Kustom Tier</label>
                        <input type="text" inputmode="numeric" x-format-number wire:model="tierForm.poin_redeem_rupiah" min="0" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-bold tabular-nums font-mono text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Kosongkan untuk pakai default sistem (Rp {{ number_format($poinRedeemRupiahGlobal, 0, ',', '.') }})" />
                        <span class="text-xs text-slate-500 dark:text-slate-400 mt-1 block">Bila kosong/0, kasir POS otomatis memakai nilai default global (saat ini Rp {{ number_format($poinRedeemRupiahGlobal, 0, ',', '.') }}/pt).</span>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Urutan Level</label>
                            <input type="number" wire:model="tierForm.urutan" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                        </div>
                        <div class="flex items-end pb-2">
                            <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300 cursor-pointer select-none">
                                <input type="checkbox" wire:model="tierForm.is_active" class="accent-emerald-600 w-4 h-4 rounded cursor-pointer" />
                                <span>Status Aktif</span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-between gap-3 pt-4 border-t border-slate-200 dark:border-slate-700 mt-5">
                    @if(!empty($tierForm['id']) && (isSuperAdminOrOwner() || auth()->user()?->can('tier.manage')))
                        <x-ui.button
                            wire:click="hapusTier({{ $tierForm['id'] }})"
                            wire:confirm="Yakin ingin menghapus tier '{{ $tierForm['nama'] }}'?"
                            variant="danger"
                            class="min-h-11"
                        >
                            Hapus Tier
                        </x-ui.button>
                    @endif
                    <div class="flex-1 flex gap-2 justify-end">
                        <x-ui.button wire:click="$set('showTierModal', false)" variant="ghost" class="min-h-11">Batal</x-ui.button>
                        <x-ui.button wire:click="simpanTier" variant="primary" class="min-h-11">Simpan Tier</x-ui.button>
                    </div>
                </div>
            </x-ui.card>
        </div>
    @endteleport
@endif

{{-- Modal: Broadcast Promo Massal --}}
@if($showBroadcastModal)
    @teleport('body')
        <div
            class="ui-v2 fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-950/65 sm:p-4"
            role="dialog"
            aria-modal="true"
            aria-label="Broadcast Promo dan Pengumuman"
            @keydown.escape.window="$wire.set('showBroadcastModal', false)"
        >
            <x-ui.card title="Broadcast Promo &amp; Voucher" class="w-full sm:max-w-lg max-h-[92dvh] overflow-y-auto shadow-2xl rounded-t-2xl sm:rounded-2xl">
                <x-slot:action>
                    <x-ui.button wire:click="$set('showBroadcastModal', false)" variant="ghost" size="sm" class="min-h-11 min-w-11" aria-label="Tutup">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </x-ui.button>
                </x-slot:action>

                <div class="space-y-4 text-xs">
                    <div>
                        <label class="block font-semibold text-up-text-secondary mb-1.5">Judul Pesan *</label>
                        <input type="text" wire:model="broadcastJudul" class="w-full rounded-xl border border-up-border bg-up-bg-elevated px-3 py-2 text-sm sm:text-xs font-medium text-up-text min-h-[42px] focus:outline-none focus:ring-2 focus:ring-up-primary" placeholder="Promo Spesial Gajian Diskon Sparepart" />
                    </div>
                    <div>
                        <label class="block font-semibold text-up-text-secondary mb-1.5">Sertakan Voucher Promo (Opsional)</label>
                        <select wire:model.live="broadcastVoucherCampaignId" class="w-full rounded-xl border border-up-border bg-up-bg-elevated px-3 py-2 text-sm sm:text-xs font-medium text-up-text min-h-[42px] focus:outline-none focus:ring-2 focus:ring-up-primary">
                            <option value="">-- Tanpa Lampiran Voucher --</option>
                            @foreach($activeVouchers ?? [] as $av)
                                <option value="{{ $av->id }}">
                                    {{ $av->nama }} ({{ $av->kode_utama ?: $av->kode_prefix.' BATCH' }} • Sisa: {{ $av->sisaKuota() ?? '∞' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div x-data="{ insertVar(v) { const el = $refs.pesanBox; if (!el) return; const s = el.selectionStart ?? el.value.length; const e = el.selectionEnd ?? el.value.length; const val = el.value.slice(0, s) + v + el.value.slice(e); $wire.set('broadcastPesan', val); } }">
                        <div class="flex items-center justify-between mb-1">
                            <label class="block font-semibold text-up-text-secondary">Isi Pesan *</label>
                        </div>
                        <div class="flex flex-wrap gap-1.5 mb-2">
                            @foreach(['{nama}', '{tier}', '{kode_voucher}', '{nilai_voucher}', '{expired_voucher}', '{link_voucher}'] as $ph)
                                <button type="button" @click="insertVar('{{ $ph }}')" class="px-2 py-1 rounded-lg bg-up-primary/12 hover:bg-up-primary/25 text-up-primary font-mono text-[10px] font-semibold cursor-pointer active:scale-[0.97]">
                                    + {{ $ph }}
                                </button>
                            @endforeach
                        </div>
                        <textarea x-ref="pesanBox" wire:model="broadcastPesan" rows="3" class="w-full rounded-xl border border-up-border bg-up-bg-elevated px-3 py-2 text-sm sm:text-xs font-medium text-up-text focus:outline-none focus:ring-2 focus:ring-up-primary" placeholder="Halo {nama}, gunakan kode {kode_voucher} untuk diskon {nilai_voucher}..."></textarea>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-up-text-secondary mb-1.5">Saluran / Channel *</label>
                            <select wire:model.live="broadcastChannel" class="w-full rounded-xl border border-up-border bg-up-bg-elevated px-3 py-2 text-sm sm:text-xs font-medium text-up-text min-h-[42px] focus:outline-none focus:ring-2 focus:ring-up-primary">
                                <option value="inapp">In-App Notifikasi</option>
                                <option value="wa">WhatsApp Gateway</option>
                                <option value="email">Email Broadcast</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-up-text-secondary mb-1.5">Jadwalkan (Kosong = Sekarang)</label>
                            <input type="datetime-local" wire:model="broadcastJadwalAt" class="w-full rounded-xl border border-up-border bg-up-bg-elevated px-3 py-2 text-sm sm:text-xs text-up-text min-h-[42px]" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-up-text-secondary mb-1.5">Segmentasi Target Pelanggan</label>
                            <select wire:model.live="broadcastSegmentType" class="w-full rounded-xl border border-up-border bg-up-bg-elevated px-3 py-2 text-sm sm:text-xs font-medium text-up-text min-h-[42px] focus:outline-none focus:ring-2 focus:ring-up-primary">
                                <option value="semua">Semua Pelanggan</option>
                                <option value="tier">Berdasarkan Tier Membership</option>
                                <option value="reseller">Khusus Mitra Reseller / Agen</option>
                                <option value="belum_belanja">Pelanggan Tidak Belanja &gt; X Hari</option>
                                <option value="belum_pernah_belanja">Member Baru (Belum Pernah Belanja)</option>
                                <option value="birthday">Pelanggan Ulang Tahun Bulan Ini</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-up-text-secondary mb-1.5">Filter Cabang (Opsional)</label>
                            <select wire:model.live="broadcastCabangId" class="w-full rounded-xl border border-up-border bg-up-bg-elevated px-3 py-2 text-sm sm:text-xs font-medium text-up-text min-h-[42px]">
                                <option value="">Semua Cabang</option>
                                @foreach($cabangsList ?? [] as $cb)
                                    <option value="{{ $cb->id }}">{{ $cb->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    @if($broadcastSegmentType === 'tier')
                        <div>
                            <label class="block font-semibold text-up-text-secondary mb-1.5">Pilih Tier Pelanggan</label>
                            <select wire:model.live="broadcastTierId" class="w-full rounded-xl border border-up-border bg-up-bg-elevated px-3 py-2 text-sm sm:text-xs font-medium text-up-text min-h-[42px]">
                                <option value="">Pilih Tier</option>
                                @foreach($tiers as $t)
                                    <option value="{{ $t->id }}">{{ $t->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    @if($broadcastSegmentType === 'belum_belanja')
                        <div>
                            <label class="block font-semibold text-up-text-secondary mb-1.5">Berapa Hari Belum Belanja?</label>
                            <input type="number" wire:model.live.debounce.300ms="broadcastHariBelanja" min="1" class="w-full rounded-xl border border-up-border bg-up-bg-elevated px-3 py-2 text-sm sm:text-xs font-medium text-up-text min-h-[42px]" placeholder="30" />
                        </div>
                    @endif

                    @if($broadcastSegmentType === 'birthday')
                        <div>
                            <label class="block font-semibold text-up-text-secondary mb-1.5">Bulan Ulang Tahun</label>
                            <select wire:model.live="broadcastBulanLahir" class="w-full rounded-xl border border-up-border bg-up-bg-elevated px-3 py-2 text-sm sm:text-xs font-medium text-up-text min-h-[42px]">
                                @for($m = 1; $m <= 12; $m++)
                                    <option value="{{ $m }}">{{ \Carbon\Carbon::create(2026, $m, 1)->translatedFormat('F') }}</option>
                                @endfor
                            </select>
                        </div>
                    @endif

                    @php
                        $selectedVoucherObj = $broadcastVoucherCampaignId ? ($activeVouchers ?? collect())->firstWhere('id', (int) $broadcastVoucherCampaignId) : null;
                        $sisaKuotaPreview = $selectedVoucherObj?->sisaKuota();
                    @endphp
                    <div class="p-3 rounded-xl bg-up-primary/10 border border-up-primary/25 text-xs text-up-text-secondary space-y-1">
                        <p>Estimasi Target Penerima: <strong class="tabular-nums font-mono text-up-text">{{ number_format($broadcastTargetCount ?? 0) }} pelanggan</strong> (via queue asinkron).</p>
                        @if($selectedVoucherObj && $sisaKuotaPreview !== null && $sisaKuotaPreview < ($broadcastTargetCount ?? 0))
                            <p class="text-up-amber font-semibold">
                                Perhatian: Sisa kuota voucher ({{ $sisaKuotaPreview }}) lebih kecil daripada target penerima ({{ $broadcastTargetCount }}).
                            </p>
                        @endif
                    </div>
                </div>

                <div class="flex gap-3 pt-4 border-t border-up-border-subtle mt-5">
                    <x-ui.button wire:click="$set('showBroadcastModal', false)" variant="ghost" class="flex-1 min-h-11">Batal</x-ui.button>
                    <x-ui.button wire:click="kirimBroadcast" wire:loading.attr="disabled" variant="primary" class="flex-1 min-h-11 active:scale-[0.97]">
                        {{ $broadcastJadwalAt !== '' ? 'Jadwalkan Broadcast' : 'Kirim Broadcast' }}
                    </x-ui.button>
                </div>
            </x-ui.card>
        </div>
    @endteleport
@endif

{{-- Modal: Log Penerima Broadcast --}}
@if($showBroadcastLogModal)
    @teleport('body')
        <div class="ui-v2 fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-950/65 sm:p-4" role="dialog" aria-modal="true" @keydown.escape.window="$wire.set('showBroadcastLogModal', false)">
            <x-ui.card title="Log Pengiriman Broadcast" class="w-full sm:max-w-xl max-h-[85dvh] overflow-y-auto shadow-2xl rounded-t-2xl sm:rounded-2xl">
                <x-slot:action>
                    <x-ui.button wire:click="$set('showBroadcastLogModal', false)" variant="ghost" size="sm" class="min-h-11 min-w-11" aria-label="Tutup">✕</x-ui.button>
                </x-slot:action>
                <div class="overflow-x-auto text-xs rounded-xl border border-up-border">
                    <table class="w-full text-left">
                        <thead class="bg-up-bg-elevated text-up-text-muted">
                            <tr><th class="p-2.5">Tujuan</th><th class="p-2.5">Status</th><th class="p-2.5">Waktu</th></tr>
                        </thead>
                        <tbody class="divide-y divide-up-border-subtle text-up-text">
                            @forelse($selectedBroadcastLogs ?? [] as $log)
                                <tr>
                                    <td class="p-2.5 font-mono">{{ $log->tujuan ?: 'In-App' }}</td>
                                    <td class="p-2.5">{{ $log->status }}</td>
                                    <td class="p-2.5 font-mono">{{ $log->created_at?->format('d/m H:i') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="p-6 text-center text-up-text-muted">Belum ada log pengiriman.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-ui.card>
        </div>
    @endteleport
@endif
