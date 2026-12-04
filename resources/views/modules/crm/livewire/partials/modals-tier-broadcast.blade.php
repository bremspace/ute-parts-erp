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
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-3 sm:p-4"
            role="dialog"
            aria-modal="true"
            aria-label="Broadcast Promo dan Pengumuman"
        >
            <x-ui.card title="Broadcast Promo &amp; Pengumuman" class="w-full max-w-md shadow-xl">
                <x-slot:action>
                    <x-ui.button wire:click="$set('showBroadcastModal', false)" variant="ghost" size="sm" class="min-h-11 min-w-11" aria-label="Tutup">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </x-ui.button>
                </x-slot:action>

                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Judul Pesan *</label>
                        <input type="text" wire:model="broadcastJudul" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Promo Spesial Gajian Diskon Sparepart" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Isi Pesan *</label>
                        <textarea wire:model="broadcastPesan" rows="3" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Dapatkan diskon sparepart 10% khusus member minggu ini..."></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Saluran / Channel *</label>
                        <select wire:model="broadcastChannel" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <option value="inapp">In-App Notifikasi</option>
                            <option value="wa">WhatsApp Gateway</option>
                            <option value="email">Email Broadcast</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Segmentasi Target Pelanggan</label>
                        <select wire:model.live="broadcastSegmentType" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <option value="semua">Semua Pelanggan</option>
                            <option value="tier">Berdasarkan Tier Membership</option>
                            <option value="reseller">Khusus Mitra Reseller / Agen</option>
                            <option value="belum_belanja">Pelanggan Tidak Belanja &gt; X Hari</option>
                            <option value="birthday">Pelanggan Ulang Tahun Bulan Ini</option>
                        </select>
                    </div>

                    @if($broadcastSegmentType === 'tier')
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Pilih Tier Pelanggan</label>
                            <select wire:model="broadcastTierId" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                <option value="">Pilih Tier</option>
                                @foreach($tiers as $t)
                                    <option value="{{ $t->id }}">{{ $t->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    @if($broadcastSegmentType === 'belum_belanja')
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Berapa Hari Belum Belanja?</label>
                            <input type="number" wire:model="broadcastHariBelanja" min="1" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="30" />
                        </div>
                    @endif

                    @if($broadcastSegmentType === 'birthday')
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Bulan Ulang Tahun</label>
                            <select wire:model="broadcastBulanLahir" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                @for($m = 1; $m <= 12; $m++)
                                    <option value="{{ $m }}">{{ \Carbon\Carbon::create(2026, $m, 1)->translatedFormat('F') }}</option>
                                @endfor
                            </select>
                        </div>
                    @endif

                    <div class="p-3 rounded-xl bg-indigo-500/10 border border-indigo-500/20 text-xs text-slate-700 dark:text-slate-300">
                        Pesan otomatis didistribusikan secara asinkron <strong>melalui sistem antrian (database queue)</strong> agar performa server tetap cepat dan stabil.
                    </div>
                </div>

                <div class="flex gap-3 pt-4 border-t border-slate-200 dark:border-slate-700 mt-5">
                    <x-ui.button wire:click="$set('showBroadcastModal', false)" variant="ghost" class="flex-1 min-h-11">Batal</x-ui.button>
                    <x-ui.button wire:click="kirimBroadcast" variant="primary" class="flex-1 min-h-11">Kirim Broadcast</x-ui.button>
                </div>
            </x-ui.card>
        </div>
    @endteleport
@endif
