{{-- Modal: Detail Pelanggan 360° --}}
@if($selectedCustomer && $selectedCustomerId)
    @teleport('body')
        <div
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-3 sm:p-4"
            role="dialog"
            aria-modal="true"
            aria-label="Profil Pelanggan 360"
        >
            <x-ui.card title="Profil Pelanggan 360°" class="w-full max-w-2xl max-h-[90vh] flex flex-col shadow-xl">
                <x-slot:action>
                    <div class="flex items-center gap-2 flex-wrap">
                        @if(!empty($selectedCustomer['pelanggan']))
                            <x-ui.button
                                wire:click="openResetPasswordModal({{ $selectedCustomer['pelanggan']->id }})"
                                variant="secondary"
                                size="sm"
                                title="Ajukan reset kata sandi pelanggan"
                            >
                                Reset Password
                            </x-ui.button>
                            <x-ui.button
                                wire:click="openEditPelangganModal({{ $selectedCustomer['pelanggan']->id }})"
                                variant="ghost"
                                size="sm"
                            >
                                Ubah Kategori / Status
                            </x-ui.button>
                        @endif
                        <x-ui.button wire:click="$set('selectedCustomerId', null)" variant="ghost" size="sm" class="min-h-11 min-w-11" aria-label="Tutup">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </x-ui.button>
                    </div>
                </x-slot:action>

                <div class="overflow-y-auto pr-1 flex-1 space-y-4">
                    @php $p = $selectedCustomer['pelanggan']; @endphp

                    {{-- Identitas & Status Member --}}
                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h4 class="font-bold text-slate-900 dark:text-white text-base">{{ $p->nama }}</h4>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 font-mono">{{ $p->telepon ?? '-' }}</p>
                                @if($p->email)<p class="text-xs text-slate-500 dark:text-slate-400 font-mono">{{ $p->email }}</p>@endif
                                @if($p->alamat)<p class="text-xs text-slate-600 dark:text-slate-300 mt-1">{{ $p->alamat }}</p>@endif
                            </div>
                            <x-ui.tier-badge :tier="$p->tierMembership?->nama ?? ($p->is_reseller ? 'Reseller' : 'Retail')" />
                        </div>

                        @if($selectedCustomer['tier_berikutnya'])
                            <div class="mt-4 pt-4 border-t border-slate-200 dark:border-slate-700">
                                <div class="flex justify-between text-xs text-slate-600 dark:text-slate-300 mb-1.5">
                                    <span>Progress ke Tier <strong class="text-indigo-600 dark:text-indigo-400">{{ $selectedCustomer['tier_berikutnya'] }}</strong></span>
                                    <span class="font-bold tabular-nums font-mono">{{ number_format($selectedCustomer['progress_tier'], 1) }}%</span>
                                </div>
                                <div class="h-2.5 rounded-full bg-slate-200 dark:bg-slate-700 overflow-hidden">
                                    <div class="h-full rounded-full bg-indigo-600 transition-[width] duration-500" style="width: {{ $selectedCustomer['progress_tier'] }}%"></div>
                                </div>
                                <p class="text-xs text-amber-600 dark:text-amber-400 mt-1.5">
                                    Sisa belanja menuju tier berikutnya: <strong class="tabular-nums font-mono">Rp {{ number_format($selectedCustomer['sisa_belanja'], 0, ',', '.') }}</strong>
                                </p>
                            </div>
                        @endif

                        <div class="grid grid-cols-3 gap-2 mt-4 text-center">
                            <div class="p-2.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                                <p class="text-sm font-bold text-indigo-600 dark:text-indigo-400 tabular-nums font-mono">{{ number_format($p->poin_loyalty) }}</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400 uppercase">Poin Loyalty</p>
                            </div>
                            <div class="p-2.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                                <p class="text-sm font-bold text-slate-900 dark:text-white tabular-nums font-mono">Rp {{ number_format($p->total_belanja_12bulan, 0, ',', '.') }}</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400 uppercase">Belanja 12 Bln</p>
                            </div>
                            <div class="p-2.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                                <p class="text-sm font-bold {{ $p->tipe_konsumen === 'agen' || $p->kode_agen ? 'text-amber-600 dark:text-amber-400' : ($p->is_reseller ? 'text-indigo-600 dark:text-indigo-400' : 'text-slate-900 dark:text-slate-100') }}">
                                    {{ $p->tipe_konsumen === 'agen' || $p->kode_agen ? 'Agen B2B' : ($p->is_reseller ? 'Reseller' : 'Retail') }}
                                </p>
                                <p class="text-xs text-slate-500 dark:text-slate-400 uppercase">Tipe Member</p>
                            </div>
                        </div>

                        @if(!empty($selectedCustomer['upline_agen']))
                            <div class="mt-3 p-2.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 flex items-center justify-between text-xs">
                                <span class="text-slate-500 dark:text-slate-400">Terdaftar via Agen Referral:</span>
                                <span class="text-amber-600 dark:text-amber-400 font-semibold">{{ $selectedCustomer['upline_agen']->nama }} ({{ $p->referral_kode }})</span>
                            </div>
                        @endif
                    </div>

                    @if($p->kode_agen || $p->tipe_konsumen === 'agen')
                        <div class="p-4 rounded-xl bg-amber-500/5 border border-amber-500/25">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-3">
                                <p class="text-xs text-amber-600 dark:text-amber-400 uppercase font-bold tracking-wider">Jaringan Downline &amp; Komisi Agen</p>
                                <x-ui.badge variant="warning">Kode Agen: {{ $p->kode_agen ?? '-' }}</x-ui.badge>
                            </div>
                            <div class="grid grid-cols-2 gap-2 text-center">
                                <div class="p-2.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                                    <p class="text-base font-bold text-slate-900 dark:text-white tabular-nums font-mono">{{ number_format($selectedCustomer['downline_count'] ?? 0) }}</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 uppercase">Downline Binaan</p>
                                </div>
                                <div class="p-2.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                                    <p class="text-base font-bold text-emerald-600 dark:text-emerald-400 tabular-nums font-mono">Rp {{ number_format($selectedCustomer['downline_omzet'] ?? 0, 0, ',', '.') }}</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 uppercase">Omzet Downline</p>
                                </div>
                            </div>
                            @if(!empty($selectedCustomer['downlines']) && count($selectedCustomer['downlines']) > 0)
                                <div class="mt-3 pt-3 border-t border-amber-500/20 space-y-1.5">
                                    <p class="text-xs text-slate-500 dark:text-slate-400 uppercase font-semibold">Daftar Mitra / Pelanggan Downline:</p>
                                    @foreach($selectedCustomer['downlines'] as $dl)
                                        <div class="flex items-center justify-between text-xs py-1.5 px-2.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 gap-2">
                                            <span class="text-slate-900 dark:text-white font-medium truncate">{{ $dl->nama }} <span class="text-xs text-slate-500 dark:text-slate-400 font-mono">({{ $dl->telepon ?? '-' }})</span></span>
                                            <span class="text-emerald-600 dark:text-emerald-400 font-semibold tabular-nums font-mono shrink-0">Rp {{ number_format($dl->total_belanja_12bulan, 0, ',', '.') }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endif

                    {{-- Riwayat Pembelian POS Terakhir --}}
                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700">
                        <p class="text-xs text-slate-500 dark:text-slate-400 uppercase font-bold mb-2">Riwayat Transaksi POS Terakhir</p>
                        @forelse($selectedCustomer['transaksi'] as $trx)
                            <div class="flex justify-between items-center text-xs py-2 border-b border-slate-200 dark:border-slate-700 last:border-0">
                                <div>
                                    <span class="font-mono text-indigo-600 dark:text-indigo-400 font-semibold">{{ $trx->no_transaksi }}</span>
                                    <span class="text-slate-500 dark:text-slate-400 ml-2 text-xs">{{ $trx->created_at->format('d/m/Y H:i') }}</span>
                                </div>
                                <span class="font-bold text-slate-900 dark:text-white tabular-nums font-mono">Rp {{ number_format($trx->total_akhir ?? $trx->total, 0, ',', '.') }}</span>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400 py-2">Belum ada riwayat transaksi belanja.</p>
                        @endforelse
                    </div>

                    {{-- Riwayat Tiket Servis Terakhir --}}
                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700">
                        <p class="text-xs text-slate-500 dark:text-slate-400 uppercase font-bold mb-2">Riwayat Tiket Servis Perangkat</p>
                        @forelse($selectedCustomer['servis'] as $sv)
                            <div class="flex items-center justify-between text-xs py-2 border-b border-slate-200 dark:border-slate-700 last:border-0 gap-2">
                                <div class="min-w-0">
                                    <span class="font-mono text-indigo-600 dark:text-indigo-400 font-semibold">{{ $sv->no_tiket }}</span>
                                    <span class="text-slate-600 dark:text-slate-300 ml-2">{{ $sv->jenis_hp }}</span>
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <x-ui.badge :variant="$sv->status === 'selesai' || $sv->status === 'diambil' ? 'success' : 'info'">{{ ucfirst((string) $sv->status) }}</x-ui.badge>
                                    @if($sv->garansi)
                                        <x-ui.badge variant="success">Garansi</x-ui.badge>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400 py-2">Belum ada riwayat tiket servis.</p>
                        @endforelse
                    </div>

                    {{-- Mutasi Poin Loyalty Terakhir --}}
                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700">
                        <div class="flex items-center justify-between mb-2">
                            <p class="text-xs text-slate-500 dark:text-slate-400 uppercase font-bold">Mutasi Poin Loyalty Terakhir</p>
                            <span class="text-xs font-mono text-emerald-600 dark:text-emerald-400 font-bold tabular-nums">Total: {{ number_format($p->poin_loyalty) }} Poin</span>
                        </div>
                        @forelse($selectedCustomer['poin_logs'] ?? [] as $plog)
                            <div class="flex items-center justify-between text-xs py-2 border-b border-slate-200 dark:border-slate-700 last:border-0 gap-2">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <x-ui.badge :variant="$plog->poin > 0 ? 'success' : 'danger'">
                                            {{ $plog->poin > 0 ? '+' . $plog->poin : $plog->poin }}
                                        </x-ui.badge>
                                        <span class="text-slate-800 dark:text-slate-200 text-xs truncate">{{ $plog->keterangan ?: ucfirst($plog->tipe) }}</span>
                                    </div>
                                    <span class="text-slate-400 text-xs">{{ $plog->created_at->format('d/m/Y H:i') }}</span>
                                </div>
                                <span class="font-mono text-slate-500 dark:text-slate-400 text-xs tabular-nums">Sisa: {{ number_format($plog->saldo_akhir) }}</span>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400 py-2">Belum ada riwayat mutasi poin loyalty.</p>
                        @endforelse
                    </div>

                    @if($p->is_reseller)
                        <div class="p-4 rounded-xl bg-amber-500/5 border border-amber-500/20">
                            <p class="text-xs text-amber-600 dark:text-amber-400 uppercase font-bold mb-2">Saldo Komisi Mitra Reseller</p>
                            <div class="grid grid-cols-2 gap-2 text-center">
                                <div class="p-2.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                                    <p class="text-sm font-bold text-amber-600 dark:text-amber-400 tabular-nums font-mono">Rp {{ number_format($selectedCustomer['komisi']->get('pending', 0), 0, ',', '.') }}</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 uppercase">Menunggu Klaim</p>
                                </div>
                                <div class="p-2.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                                    <p class="text-sm font-bold text-emerald-600 dark:text-emerald-400 tabular-nums font-mono">Rp {{ number_format($selectedCustomer['komisi']->get('disetujui', 0), 0, ',', '.') }}</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 uppercase">Siap Dicairkan</p>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </x-ui.card>
        </div>
    @endteleport
@endif

{{-- Modal: Tambah Pelanggan Baru --}}
@if($showPelangganBaruModal)
    @teleport('body')
        <div
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-3 sm:p-4"
            role="dialog"
            aria-modal="true"
            aria-label="Tambah Pelanggan Baru"
        >
            <x-ui.card title="Tambah Pelanggan Baru" class="w-full max-w-lg max-h-[90vh] overflow-y-auto shadow-xl">
                <x-slot:action>
                    <x-ui.button wire:click="$set('showPelangganBaruModal', false)" variant="ghost" size="sm" class="min-h-11 min-w-11" aria-label="Tutup">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </x-ui.button>
                </x-slot:action>

                <div class="space-y-3.5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nama Lengkap *</label>
                            <input type="text" wire:model="pelangganBaruForm.nama" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Nama Pelanggan / Toko Mitra" />
                            @error('pelangganBaruForm.nama') <span class="text-rose-600 dark:text-rose-400 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nomor HP / WhatsApp *</label>
                            <input type="text" wire:model="pelangganBaruForm.telepon" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-medium font-mono text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="08xxxxxxxxxx" />
                            @error('pelangganBaruForm.telepon') <span class="text-rose-600 dark:text-rose-400 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Email (opsional)</label>
                            <input type="email" wire:model="pelangganBaruForm.email" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="pelanggan@email.com" />
                            @error('pelangganBaruForm.email') <span class="text-rose-600 dark:text-rose-400 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">ID MEMBER</label>
                            <input type="text" value="Otomatis saat disimpan" readonly class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-500 dark:text-slate-400" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nama Toko / Konter</label>
                            <input type="text" wire:model="pelangganBaruForm.nama_toko" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Nama toko / konter" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Jenis Identitas</label>
                            <select wire:model.live="pelangganBaruForm.jenis_identitas" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                <option value="ktp">KTP</option>
                                <option value="sim">SIM</option>
                                <option value="paspor">Paspor</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">No Identitas</label>
                            <input type="text" wire:model="pelangganBaruForm.no_identitas" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-mono text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Nomor KTP / SIM / Paspor" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Alamat Lengkap</label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <input type="text" wire:model="pelangganBaruForm.provinsi" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Provinsi" />
                            <input type="text" wire:model="pelangganBaruForm.kota" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Kota / Kabupaten" />
                            <input type="text" wire:model="pelangganBaruForm.kecamatan" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Kecamatan" />
                            <input type="text" wire:model="pelangganBaruForm.kode_pos" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-mono text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Kode pos" />
                            <textarea wire:model="pelangganBaruForm.alamat" rows="2" class="sm:col-span-2 w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Detail alamat, nomor rumah, patokan..."></textarea>
                        </div>
                        <div class="flex items-center gap-2 mt-2">
                            <button type="button" @click="$wire.set('pelangganBaruForm.latitude','') || navigator.geolocation.getCurrentPosition(p => { $wire.set('pelangganBaruForm.latitude', p.coords.latitude.toFixed(7)); $wire.set('pelangganBaruForm.longitude', p.coords.longitude.toFixed(7)); })" class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800">Deteksi Titik Koordinat</button>
                            <span class="text-[11px] text-slate-500 dark:text-slate-400 font-mono">{{ $pelangganBaruForm['latitude'] ?: '-' }}, {{ $pelangganBaruForm['longitude'] ?: '-' }}</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Tempat Lahir</label>
                            <input type="text" wire:model="pelangganBaruForm.tempat_lahir" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Kota kelahiran" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Jenis Kelamin</label>
                            <select wire:model="pelangganBaruForm.jenis_kelamin" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                <option value="">Pilih</option>
                                <option value="laki-laki">Laki-laki</option>
                                <option value="perempuan">Perempuan</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Tanggal Lahir (opsional)</label>
                            <input type="date" wire:model="pelangganBaruForm.tanggal_lahir" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Tipe Konsumen</label>
                            <select wire:model.live="pelangganBaruForm.tipe_konsumen" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                <option value="retail">Retail (Umum)</option>
                                <option value="reseller">Reseller</option>
                                <option value="agen">Agen / Mitra B2B</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @if(($pelangganBaruForm['tipe_konsumen'] ?? '') === 'agen')
                            <div>
                                <label class="block text-xs font-semibold text-amber-600 dark:text-amber-400 mb-1.5">Kode Unik Agen</label>
                                <input type="text" wire:model="pelangganBaruForm.kode_agen" placeholder="Otomatis jika kosong" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-mono uppercase text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                                @error('pelangganBaruForm.kode_agen') <span class="text-rose-600 dark:text-rose-400 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        @endif
                        <div class="{{ ($pelangganBaruForm['tipe_konsumen'] ?? '') === 'agen' ? '' : 'sm:col-span-2' }}">
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Kode Referral Upline (Opsional)</label>
                            <input type="text" wire:model="pelangganBaruForm.referral_kode" placeholder="Masukkan Kode Agen Upline jika ada (misal: AGN-XXXXXX)" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-mono uppercase text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                            @error('pelangganBaruForm.referral_kode') <span class="text-rose-600 dark:text-rose-400 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Foto KTP (maks 10MB)</label>
                            <input type="file" wire:model="fotoKtpBaru" accept="image/*" class="w-full text-xs text-slate-600 dark:text-slate-300" />
                            @error('fotoKtpBaru') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Foto Selfie (maks 10MB)</label>
                            <input type="file" wire:model="fotoSelfieBaru" accept="image/*" class="w-full text-xs text-slate-600 dark:text-slate-300" />
                            @error('fotoSelfieBaru') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="pt-2">
                        <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300 cursor-pointer select-none">
                            <input type="checkbox" wire:model="pelangganBaruForm.is_reseller" class="accent-indigo-600 w-4 h-4 rounded cursor-pointer" />
                            <span>Daftarkan Sebagai Mitra Reseller (Akses Komisi &amp; Harga Khusus)</span>
                        </label>
                    </div>

                    <p class="text-xs text-slate-500 dark:text-slate-400 pt-1">
                        Data pelanggan otomatis terintegrasi langsung ke sistem Kasir POS, Tiket Servis, dan Marketing.
                    </p>
                </div>

                <div class="flex gap-3 pt-4 border-t border-slate-200 dark:border-slate-700 mt-5">
                    <x-ui.button wire:click="$set('showPelangganBaruModal', false)" variant="ghost" class="flex-1 min-h-11">Batal</x-ui.button>
                    <x-ui.button wire:click="simpanPelangganBaruCrm" variant="primary" class="flex-1 min-h-11">Simpan Pelanggan</x-ui.button>
                </div>
            </x-ui.card>
        </div>
    @endteleport
@endif

{{-- Modal: Edit Data Pelanggan --}}
@if($showEditPelangganModal)
    @teleport('body')
        <div
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-3 sm:p-4"
            role="dialog"
            aria-modal="true"
            aria-label="Edit Data Pelanggan"
        >
            <x-ui.card title="Edit Data Pelanggan" class="w-full max-w-lg max-h-[90vh] overflow-y-auto shadow-xl">
                <x-slot:action>
                    <x-ui.button wire:click="$set('showEditPelangganModal', false)" variant="ghost" size="sm" class="min-h-11 min-w-11" aria-label="Tutup">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </x-ui.button>
                </x-slot:action>

                <div class="space-y-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nama Lengkap *</label>
                        <input type="text" wire:model="editPelangganForm.nama" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                        @error('editPelangganForm.nama') <span class="text-rose-600 dark:text-rose-400 text-xs mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nomor HP / WhatsApp *</label>
                            <input type="text" wire:model="editPelangganForm.telepon" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-medium font-mono text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                            @error('editPelangganForm.telepon') <span class="text-rose-600 dark:text-rose-400 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Email</label>
                            <input type="email" wire:model="editPelangganForm.email" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                            @error('editPelangganForm.email') <span class="text-rose-600 dark:text-rose-400 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">ID MEMBER</label>
                            <input type="text" wire:model="editPelangganForm.kode_member" readonly class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-mono text-slate-500 dark:text-slate-400" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nama Toko / Konter</label>
                            <input type="text" wire:model="editPelangganForm.nama_toko" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Jenis Identitas</label>
                            <select wire:model.live="editPelangganForm.jenis_identitas" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                <option value="ktp">KTP</option>
                                <option value="sim">SIM</option>
                                <option value="paspor">Paspor</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">No Identitas</label>
                            <input type="text" wire:model="editPelangganForm.no_identitas" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-mono text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Tier Membership</label>
                            <select wire:model.live="editPelangganForm.tier_membership_id" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                <option value="">Tanpa Tier (Retail)</option>
                                @foreach($tiers as $t)
                                    <option value="{{ $t->id }}">{{ $t->nama }}</option>
                                @endforeach
                            </select>
                            @error('editPelangganForm.tier_membership_id') <span class="text-rose-600 dark:text-rose-400 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Tipe Konsumen</label>
                            <select wire:model.live="editPelangganForm.tipe_konsumen" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                <option value="retail">Retail (Umum)</option>
                                <option value="reseller">Reseller</option>
                                <option value="agen">Agen / Mitra B2B</option>
                            </select>
                            @error('editPelangganForm.tipe_konsumen') <span class="text-rose-600 dark:text-rose-400 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Status Akun</label>
                            <select wire:model="editPelangganForm.status" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                <option value="aktif">Aktif</option>
                                <option value="pending">Pending (Menunggu Approval)</option>
                                <option value="nonaktif">Nonaktif</option>
                            </select>
                            @error('editPelangganForm.status') <span class="text-rose-600 dark:text-rose-400 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @if(($editPelangganForm['tipe_konsumen'] ?? '') === 'agen')
                            <div>
                                <label class="block text-xs font-semibold text-amber-600 dark:text-amber-400 mb-1.5">Kode Unik Agen</label>
                                <input type="text" wire:model="editPelangganForm.kode_agen" placeholder="Otomatis jika kosong" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-mono uppercase text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                                @error('editPelangganForm.kode_agen') <span class="text-rose-600 dark:text-rose-400 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        @endif
                        <div class="{{ ($editPelangganForm['tipe_konsumen'] ?? '') === 'agen' ? '' : 'sm:col-span-2' }}">
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Kode Referral Upline (Opsional)</label>
                            <input type="text" wire:model="editPelangganForm.referral_kode" placeholder="Kode Agen Upline (misal: AGN-XXXXXX)" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-mono uppercase text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                            @error('editPelangganForm.referral_kode') <span class="text-rose-600 dark:text-rose-400 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Alamat Lengkap</label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <input type="text" wire:model="editPelangganForm.provinsi" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Provinsi" />
                            <input type="text" wire:model="editPelangganForm.kota" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Kota / Kabupaten" />
                            <input type="text" wire:model="editPelangganForm.kecamatan" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Kecamatan" />
                            <input type="text" wire:model="editPelangganForm.kode_pos" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-mono text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Kode pos" />
                            <textarea wire:model="editPelangganForm.alamat" rows="2" class="sm:col-span-2 w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Detail alamat, nomor rumah, patokan..."></textarea>
                        </div>
                        <div class="flex items-center gap-2 mt-2">
                            <button type="button" @click="navigator.geolocation.getCurrentPosition(p => { $wire.set('editPelangganForm.latitude', p.coords.latitude.toFixed(7)); $wire.set('editPelangganForm.longitude', p.coords.longitude.toFixed(7)); })" class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800">Deteksi Titik Koordinat</button>
                            <span class="text-[11px] text-slate-500 dark:text-slate-400 font-mono">{{ $editPelangganForm['latitude'] ?: '-' }}, {{ $editPelangganForm['longitude'] ?: '-' }}</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Tempat Lahir</label>
                            <input type="text" wire:model="editPelangganForm.tempat_lahir" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Kota kelahiran" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Jenis Kelamin</label>
                            <select wire:model="editPelangganForm.jenis_kelamin" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                <option value="">Pilih</option>
                                <option value="laki-laki">Laki-laki</option>
                                <option value="perempuan">Perempuan</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Foto KTP (maks 10MB)</label>
                            <input type="file" wire:model="fotoKtpEdit" accept="image/*" class="w-full text-xs text-slate-600 dark:text-slate-300" />
                            @error('fotoKtpEdit') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Foto Selfie (maks 10MB)</label>
                            <input type="file" wire:model="fotoSelfieEdit" accept="image/*" class="w-full text-xs text-slate-600 dark:text-slate-300" />
                            @error('fotoSelfieEdit') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Kata Sandi Akun Member</label>
                        <input type="text" wire:model="editPelangganForm.password" placeholder="Kosongkan jika tidak diubah" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Isi untuk menyetel kata sandi (mis. akun walk-in yang belum punya kata sandi). Minimal 6 karakter.</p>
                        @error('editPelangganForm.password') <span class="text-rose-600 dark:text-rose-400 text-xs mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Tanggal Lahir (opsional)</label>
                        <input type="date" wire:model="editPelangganForm.tanggal_lahir" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                    </div>

                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 text-xs">
                        <div class="flex items-center gap-2 mb-1">
                            <span class="text-slate-500 dark:text-slate-400 font-semibold text-xs uppercase">Benefit &amp; Status:</span>
                            @if(($editPelangganForm['tipe_konsumen'] ?? '') === 'agen')
                                <x-ui.badge variant="warning">AGEN B2B</x-ui.badge>
                            @elseif(($editPelangganForm['tipe_konsumen'] ?? '') === 'reseller')
                                <x-ui.badge variant="info">MITRA RESELLER</x-ui.badge>
                            @else
                                <x-ui.badge variant="default">MEMBER BIASA (RETAIL)</x-ui.badge>
                            @endif
                        </div>
                        <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                            @if(($editPelangganForm['tipe_konsumen'] ?? '') === 'agen')
                                Berhak mendapatkan tingkat harga Agen B2B, kepemilikan kode agen unik, serta potensi komisi referral downline.
                            @elseif(($editPelangganForm['tipe_konsumen'] ?? '') === 'reseller')
                                Berhak mendapatkan tingkat harga Reseller pada kasir POS, pesanan online, dan suku cadang servis.
                            @else
                                Konsumen umum. Mengumpulkan poin loyalitas dan berhak atas diskon kasir sesuai Tier Membership yang aktif.
                            @endif
                        </p>
                    </div>
                </div>

                <div class="flex gap-3 pt-4 border-t border-slate-200 dark:border-slate-700 mt-5">
                    <x-ui.button wire:click="$set('showEditPelangganModal', false)" variant="ghost" class="flex-1 min-h-11">Batal</x-ui.button>
                    <x-ui.button wire:click="simpanEditPelanggan" variant="primary" class="flex-1 min-h-11">Simpan Perubahan</x-ui.button>
                </div>
            </x-ui.card>
        </div>
    @endteleport
@endif

{{-- Modal: Ajukan Reset Password Pelanggan --}}
@if($showResetPasswordModal)
    @teleport('body')
        <div
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-3 sm:p-4"
            role="dialog"
            aria-modal="true"
            aria-label="Ajukan Reset Kata Sandi Pelanggan"
        >
            <x-ui.card
                title="Ajukan Reset Kata Sandi Pelanggan"
                subtitle="Alur lupa password CS WhatsApp & Kasir Toko"
                class="w-full max-w-lg max-h-[90vh] flex flex-col shadow-xl"
            >
                <x-slot:action>
                    <x-ui.button wire:click="closeResetPasswordModal" variant="ghost" size="sm" class="min-h-11 min-w-11" aria-label="Tutup">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </x-ui.button>
                </x-slot:action>

                <div class="overflow-y-auto pr-1 flex-1 space-y-4">
                    <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 space-y-2">
                        <div class="grid grid-cols-2 gap-2 text-xs">
                            <div>
                                <span class="text-slate-500 dark:text-slate-400 block text-xs uppercase font-semibold">Nama Konsumen</span>
                                <span class="font-bold text-slate-900 dark:text-white text-sm">{{ $resetPasswordForm['nama'] }}</span>
                            </div>
                            <div>
                                <span class="text-slate-500 dark:text-slate-400 block text-xs uppercase font-semibold">No. HP / WhatsApp</span>
                                <span class="font-bold font-mono text-slate-900 dark:text-white text-sm">{{ $resetPasswordForm['telepon'] }}</span>
                            </div>
                        </div>
                        @if(!empty($resetPasswordForm['username']))
                            <div class="pt-2 border-t border-slate-200 dark:border-slate-700 text-xs">
                                <span class="text-slate-500 dark:text-slate-400 text-xs uppercase font-semibold">Username:</span>
                                <span class="font-mono font-semibold text-indigo-600 dark:text-indigo-400">&#64;{{ $resetPasswordForm['username'] }}</span>
                            </div>
                        @endif
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                                Kata Sandi Baru yang Diajukan *
                            </label>
                            <button
                                type="button"
                                wire:click="$set('resetPasswordForm.new_password', '{{ Str::random(8) }}')"
                                class="text-xs text-indigo-600 dark:text-indigo-400 hover:underline font-mono cursor-pointer"
                            >
                                Acak Password Baru
                            </button>
                        </div>
                        <input
                            type="text"
                            wire:model="resetPasswordForm.new_password"
                            placeholder="Minimal 6 karakter"
                            class="w-full px-3.5 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-white font-mono text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                        />
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                            Setelah di-approve Owner/Admin, konsumen langsung dapat login dengan password ini.
                        </p>
                        @error('resetPasswordForm.new_password') <span class="text-rose-600 dark:text-rose-400 text-xs block mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            Alasan Permohonan / Catatan CS *
                        </label>
                        <textarea
                            wire:model="resetPasswordForm.alasan"
                            rows="2"
                            placeholder="Contoh: Konsumen chat WA lupa sandi, no HP sudah dicocokkan."
                            class="w-full px-3.5 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500"
                        ></textarea>
                        @error('resetPasswordForm.alasan') <span class="text-rose-600 dark:text-rose-400 text-xs block mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="p-3 rounded-xl bg-indigo-500/10 border border-indigo-500/20 text-xs text-slate-700 dark:text-slate-300 space-y-1">
                        <p class="font-bold text-slate-900 dark:text-white">Kontrol Keamanan Approval</p>
                        <p class="text-xs leading-relaxed">
                            Pengajuan akan masuk ke antrean <strong>Approval Inbox</strong> backoffice. Kata sandi akun konsumen hanya akan aktif setelah diverifikasi &amp; disetujui oleh Owner, Super Admin, atau Admin Toko.
                        </p>
                    </div>
                </div>

                <div class="flex gap-3 pt-4 border-t border-slate-200 dark:border-slate-700 mt-4 shrink-0">
                    <x-ui.button wire:click="closeResetPasswordModal" variant="ghost" class="flex-1 min-h-11">Batal</x-ui.button>
                    <x-ui.button wire:click="ajukanResetPassword" variant="primary" class="flex-1 min-h-11">Kirim Pengajuan Reset</x-ui.button>
                </div>
            </x-ui.card>
        </div>
    @endteleport
@endif

{{-- Modal: Kode Aktivasi Akun Member --}}
@if($showAktivasiModal)
    @teleport('body')
        <div
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-3 sm:p-4"
            role="dialog"
            aria-modal="true"
            aria-label="Kode Aktivasi Akun"
        >
            <x-ui.card title="Kode Aktivasi Akun" class="w-full max-w-md shadow-xl">
                <x-slot:action>
                    <x-ui.button wire:click="closeAktivasiModal" variant="ghost" size="sm" class="min-h-11 min-w-11" aria-label="Tutup">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </x-ui.button>
                </x-slot:action>

                <div class="space-y-4">
                    <div class="p-3 rounded-xl bg-amber-500/10 border border-amber-500/20 text-amber-700 dark:text-amber-300 text-xs leading-relaxed">
                        Akun ini <strong>belum memiliki kata sandi</strong>, sehingga member belum bisa login.
                        Sampaikan kode di bawah ke member, lalu member menyetel kata sandinya sendiri di
                        <span class="font-mono font-semibold">/aktivasi-akun</span>.
                    </div>

                    <div class="text-xs space-y-1">
                        <p class="text-slate-500 dark:text-slate-400 text-xs uppercase font-semibold">Nama Member</p>
                        <p class="font-bold text-slate-900 dark:text-white text-sm">{{ $aktivasiForm['nama'] }}</p>
                        <p class="text-slate-500 dark:text-slate-400 text-xs uppercase font-semibold mt-2">Nomor HP</p>
                        <p class="font-bold font-mono text-slate-900 dark:text-white text-sm">{{ $aktivasiForm['telepon'] }}</p>
                    </div>

                    <div class="text-center py-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                        <p class="text-xs uppercase font-semibold text-slate-500 dark:text-slate-400 mb-2">Kode Aktivasi (6 digit)</p>
                        <p class="font-mono font-black text-4xl tracking-[0.4em] text-emerald-600 dark:text-emerald-400 select-all">{{ $aktivasiForm['kode'] }}</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-2">Berlaku 24 jam · Sekali pakai</p>
                    </div>

                    <div class="p-3 rounded-xl bg-indigo-500/10 border border-indigo-500/20 text-xs text-slate-700 dark:text-slate-300 leading-relaxed">
                        <p class="font-bold text-slate-900 dark:text-white mb-1">Langkah untuk member</p>
                        <ol class="list-decimal list-inside space-y-0.5 text-xs">
                            <li>Buka halaman <span class="font-mono">/aktivasi-akun</span></li>
                            <li>Masukkan nomor HP + kode ini</li>
                            <li>Set kata sandi baru, lalu masuk</li>
                        </ol>
                    </div>
                </div>

                <div class="flex gap-3 pt-4 border-t border-slate-200 dark:border-slate-700 mt-4">
                    <x-ui.button wire:click="closeAktivasiModal" variant="ghost" class="flex-1 min-h-11">Tutup</x-ui.button>
                    <x-ui.button onclick="navigator.clipboard.writeText('{{ $aktivasiForm['kode'] }}')" variant="primary" class="flex-1 min-h-11">Salin Kode</x-ui.button>
                </div>
            </x-ui.card>
        </div>
    @endteleport
@endif
