{{-- Partial Modals: Organisasi & Master Operasional (User, Cabang, Gudang, Rak, Jenis Servis) --}}

{{-- MODAL: USER --}}
@if($showUserModal)
@teleport('body')
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4" role="dialog" aria-modal="true" aria-labelledby="modal-user-title">
        <x-ui.card class="w-full max-w-md p-6 relative max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-200 dark:border-slate-800">
                <h3 id="modal-user-title" class="text-base font-bold text-slate-900 dark:text-white">{{ $userForm['id'] ? 'Edit User' : 'User Baru' }}</h3>
                <button type="button" wire:click="$set('showUserModal', false)" class="text-slate-400 hover:text-slate-900 dark:hover:text-white cursor-pointer" aria-label="Tutup">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nama *</label>
                    <input type="text" wire:model="userForm.name" class="ui-input w-full text-xs font-medium" />
                    @error('userForm.name')
                        <p class="text-xs text-rose-500 font-medium mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Email *</label>
                    <input type="email" wire:model="userForm.email" class="ui-input w-full text-xs font-medium" />
                    @error('userForm.email')
                        <p class="text-xs text-rose-500 font-medium mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Telepon</label>
                    <input type="text" wire:model="userForm.phone" class="ui-input w-full text-xs font-medium" />
                    @error('userForm.phone')
                        <p class="text-xs text-rose-500 font-medium mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">{{ $userForm['id'] ? 'Password (kosongkan = tidak diubah)' : 'Password *' }}</label>
                    <input type="password" wire:model="userForm.password" class="ui-input w-full text-xs font-medium" placeholder="Min 6 karakter" />
                    @error('userForm.password')
                        <p class="text-xs text-rose-500 font-medium mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Role *</label>
                    <select wire:model="userForm.role" class="ui-input w-full text-xs font-medium">
                        @foreach($roles as $r)
                            <option value="{{ $r->name }}">{{ $r->name }}</option>
                        @endforeach
                    </select>
                    @error('userForm.role')
                        <p class="text-xs text-rose-500 font-medium mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700/60 space-y-2.5">
                    <label class="flex items-center gap-2 text-xs text-slate-800 dark:text-slate-200 font-semibold cursor-pointer">
                        <input type="checkbox" wire:model.live="userForm.buat_karyawan" class="accent-emerald-500 w-4 h-4 rounded" />
                        Hubungkan / Buat Profil Karyawan HR
                    </label>
                    @if(!empty($userForm['buat_karyawan']))
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">NIK Karyawan (opsional, auto-generate jika kosong)</label>
                            <input type="text" wire:model="userForm.nik_karyawan" placeholder="EMP-0001" class="ui-input w-full text-xs font-medium" />
                            @error('userForm.nik_karyawan')
                                <p class="text-xs text-rose-500 font-medium mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Akses Cabang &amp; Cabang Utama</label>
                    <div class="space-y-2">
                        @foreach($cabangs as $c)
                            <div class="flex items-center justify-between p-2 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/60">
                                <label class="flex items-center gap-2 text-xs text-slate-800 dark:text-slate-200 cursor-pointer">
                                    <input type="checkbox" wire:model.live="userForm.cabang_ids" value="{{ $c->id }}" class="accent-emerald-500 w-4 h-4" />
                                    {{ $c->nama }}
                                </label>
                                @if(in_array($c->id, array_map('intval', $userForm['cabang_ids'] ?? [])))
                                    <label class="flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400 cursor-pointer">
                                        <input type="radio" wire:model="userForm.cabang_default_id" value="{{ $c->id }}" name="user_default_cabang" class="accent-up-primary w-3.5 h-3.5" />
                                        Utama (Default)
                                    </label>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
                <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                    <input type="checkbox" wire:model="userForm.is_active" class="accent-emerald-500 w-4 h-4" />
                    Akun Aktif
                </label>
            </div>

            <div class="flex gap-3 pt-4 border-t border-slate-200 dark:border-slate-800 mt-5">
                <x-ui.button type="button" variant="secondary" wire:click="$set('showUserModal', false)" class="flex-1 justify-center">Batal</x-ui.button>
                <x-ui.button type="button" variant="primary" wire:click="saveUser" class="flex-1 justify-center">Simpan User</x-ui.button>
            </div>
        </x-ui.card>
    </div>
@endteleport
@endif

{{-- MODAL: CABANG --}}
@if($showCabangModal)
@teleport('body')
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4" role="dialog" aria-modal="true" aria-labelledby="modal-cabang-title">
        <x-ui.card class="w-full max-w-md p-6 relative max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-200 dark:border-slate-800">
                <h3 id="modal-cabang-title" class="text-base font-bold text-slate-900 dark:text-white">{{ $cabangForm['id'] ? 'Edit Cabang' : 'Cabang Baru' }}</h3>
                <button type="button" wire:click="$set('showCabangModal', false)" class="text-slate-400 hover:text-slate-900 dark:hover:text-white cursor-pointer" aria-label="Tutup">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nama *</label>
                    <input type="text" wire:model="cabangForm.nama" class="ui-input w-full text-xs font-medium" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Kode *</label>
                    <input type="text" wire:model="cabangForm.kode" class="ui-input w-full text-xs font-mono" placeholder="CBG-03" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Alamat</label>
                    <textarea wire:model="cabangForm.alamat" rows="2" class="ui-input w-full text-xs"></textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Telepon</label>
                    <input type="text" wire:model="cabangForm.telepon" class="ui-input w-full text-xs" />
                </div>
                <div x-data="{
                        lat: @js($cabangForm['latitude'] ?? null),
                        lng: @js($cabangForm['longitude'] ?? null),
                        initMap() {
                            const el = this.$refs.cabangMap;
                            if (!el || !window.BremspaceMap) return;
                            window.BremspaceMap.pick(el, { lat: this.lat, lng: this.lng }, (lat, lng) => {
                                this.lat = lat;
                                this.lng = lng;
                                $wire.set('cabangForm.latitude', lat.toFixed(7));
                                $wire.set('cabangForm.longitude', lng.toFixed(7));
                            });
                        }
                     }"
                     x-init="$nextTick(() => initMap())">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Lokasi di Peta <span class="text-slate-400 font-normal">(klik peta untuk menentukan titik)</span></label>
                    <div x-ref="cabangMap" wire:ignore class="h-44 w-full rounded-xl overflow-hidden border border-slate-200 dark:border-slate-800 bg-slate-900"></div>
                    <div class="grid grid-cols-2 gap-2 mt-2">
                        <input type="number" step="any" min="-90" max="90" wire:model="cabangForm.latitude" placeholder="Latitude" class="ui-input w-full text-xs font-mono" />
                        <input type="number" step="any" min="-180" max="180" wire:model="cabangForm.longitude" placeholder="Longitude" class="ui-input w-full text-xs font-mono" />
                    </div>
                    @error('cabangForm.latitude') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Kosongkan dua-duanya bila lokasi belum diketahui. Peta memakai OpenStreetMap.</p>
                </div>
            </div>
            <div class="flex gap-3 pt-4 border-t border-slate-200 dark:border-slate-800 mt-5">
                <x-ui.button type="button" variant="secondary" wire:click="$set('showCabangModal', false)" class="flex-1 justify-center">Batal</x-ui.button>
                <x-ui.button type="button" variant="primary" wire:click="saveCabang" class="flex-1 justify-center">Simpan</x-ui.button>
            </div>
        </x-ui.card>
    </div>
@endteleport
@endif

{{-- MODAL: GUDANG --}}
@if($showGudangModal)
@teleport('body')
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4" role="dialog" aria-modal="true" aria-labelledby="modal-gudang-title">
        <x-ui.card class="w-full max-w-md p-6 relative">
            <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-200 dark:border-slate-800">
                <h3 id="modal-gudang-title" class="text-base font-bold text-slate-900 dark:text-white">{{ $gudangForm['id'] ? 'Edit Gudang' : 'Gudang Baru' }}</h3>
                <button type="button" wire:click="$set('showGudangModal', false)" class="text-slate-400 hover:text-slate-900 dark:hover:text-white cursor-pointer" aria-label="Tutup">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Cabang *</label>
                    <select wire:model="gudangForm.cabang_id" class="ui-input w-full text-xs font-medium">
                        <option value="">Pilih Cabang...</option>
                        @foreach($cabangs as $c)
                            <option value="{{ $c->id }}">{{ $c->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nama *</label>
                    <input type="text" wire:model="gudangForm.nama" class="ui-input w-full text-xs font-medium" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Kode *</label>
                    <input type="text" wire:model="gudangForm.kode" class="ui-input w-full text-xs font-mono" placeholder="GDG-04" />
                </div>
                <div class="pt-2 border-t border-slate-200 dark:border-slate-800 space-y-2">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" wire:model="gudangForm.is_default" class="rounded border-slate-300 dark:border-slate-700 text-up-primary focus:ring-0" />
                        <span class="text-xs text-slate-700 dark:text-slate-200">Gudang Default Cabang (Penampung Stok Fallback)</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" wire:model="gudangForm.is_active" class="rounded border-slate-300 dark:border-slate-700 text-up-primary focus:ring-0" />
                        <span class="text-xs text-slate-700 dark:text-slate-200">Status Aktif</span>
                    </label>
                </div>
            </div>
            <div class="flex gap-3 pt-4 border-t border-slate-200 dark:border-slate-800 mt-5">
                <x-ui.button type="button" variant="secondary" wire:click="$set('showGudangModal', false)" class="flex-1 justify-center">Batal</x-ui.button>
                <x-ui.button type="button" variant="primary" wire:click="saveGudang" class="flex-1 justify-center">Simpan</x-ui.button>
            </div>
        </x-ui.card>
    </div>
@endteleport
@endif

{{-- MODAL: RAK --}}
@if($showRakModal)
@teleport('body')
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4" role="dialog" aria-modal="true" aria-labelledby="modal-rak-title">
        <x-ui.card class="w-full max-w-md p-6 relative">
            <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-200 dark:border-slate-800">
                <h3 id="modal-rak-title" class="text-base font-bold text-slate-900 dark:text-white">{{ $rakForm['id'] ? 'Edit Rak' : 'Rak Baru' }}</h3>
                <button type="button" wire:click="$set('showRakModal', false)" class="text-slate-400 hover:text-slate-900 dark:hover:text-white cursor-pointer" aria-label="Tutup">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Gudang *</label>
                    <select wire:model="rakForm.gudang_id" class="ui-input w-full text-xs font-medium">
                        <option value="">Pilih Gudang...</option>
                        @foreach($gudangs as $g)
                            <option value="{{ $g->id }}">{{ $g->nama }} ({{ $g->cabang?->nama ?? 'Cabang -' }})</option>
                        @endforeach
                    </select>
                    @error('rakForm.gudang_id') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nama Rak *</label>
                    <input type="text" wire:model="rakForm.nama" placeholder="misal: Rak Sparepart LCD A1" class="ui-input w-full text-xs font-medium" />
                    @error('rakForm.nama') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Kode Rak *</label>
                        <input type="text" wire:model="rakForm.kode" placeholder="misal: RAK-A1" class="ui-input w-full text-xs font-mono uppercase" />
                        @error('rakForm.kode') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Zona / Baris</label>
                        <input type="text" wire:model="rakForm.zona" placeholder="misal: Zona A" class="ui-input w-full text-xs font-medium" />
                        @error('rakForm.zona') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>
            <div class="flex gap-3 pt-4 border-t border-slate-200 dark:border-slate-800 mt-5">
                <x-ui.button type="button" variant="secondary" wire:click="$set('showRakModal', false)" class="flex-1 justify-center">Batal</x-ui.button>
                <x-ui.button type="button" variant="primary" wire:click="saveRak" class="flex-1 justify-center">Simpan</x-ui.button>
            </div>
        </x-ui.card>
    </div>
@endteleport
@endif

{{-- MODAL: JENIS SERVIS --}}
@if($showJenisServisModal)
@teleport('body')
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4" role="dialog" aria-modal="true" aria-labelledby="modal-jenis-servis-title">
        <x-ui.card class="w-full max-w-md p-6 relative">
            <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-200 dark:border-slate-800">
                <h3 id="modal-jenis-servis-title" class="text-base font-bold text-slate-900 dark:text-white">{{ $jenisServisForm['id'] ? 'Edit Jenis Servis' : 'Jenis Servis Baru' }}</h3>
                <button type="button" wire:click="$set('showJenisServisModal', false)" class="text-slate-400 hover:text-slate-900 dark:hover:text-white cursor-pointer" aria-label="Tutup">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="space-y-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nama *</label>
                    <input type="text" wire:model="jenisServisForm.nama" class="ui-input w-full text-xs font-medium" />
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Kode *</label>
                        <input type="text" wire:model="jenisServisForm.kode" class="ui-input w-full text-xs font-mono" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Kategori</label>
                        <select wire:model="jenisServisForm.kategori" class="ui-input w-full text-xs">
                            <option value="hardware">Hardware</option>
                            <option value="software">Software</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Estimasi Durasi (menit)</label>
                        <input type="number" wire:model="jenisServisForm.estimasi_durasi" class="ui-input w-full text-xs" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Durasi Garansi (hari)</label>
                        <input type="number" wire:model="jenisServisForm.durasi_garansi_hari" class="ui-input w-full text-xs" />
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Tarif Biaya Jasa Standar (Rp)</label>
                    <input type="text" inputmode="numeric" x-format-number wire:model="jenisServisForm.biaya_jasa" placeholder="0" class="ui-input w-full text-xs font-bold tabular-nums" />
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Tarif acuan otomatis saat memilih jasa ini pada estimasi servis.</p>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                        <input type="checkbox" wire:model="jenisServisForm.butuh_part" class="accent-emerald-500 w-4 h-4" /> Butuh part
                    </label>
                    <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                        <input type="checkbox" wire:model="jenisServisForm.is_part_original" class="accent-amber-500 w-4 h-4" /> Part original
                    </label>
                </div>
            </div>

            <div class="flex gap-3 pt-4 border-t border-slate-200 dark:border-slate-800 mt-5">
                <x-ui.button type="button" variant="secondary" wire:click="$set('showJenisServisModal', false)" class="flex-1 justify-center">Batal</x-ui.button>
                <x-ui.button type="button" variant="primary" wire:click="simpanJenisServis" class="flex-1 justify-center">Simpan</x-ui.button>
            </div>
        </x-ui.card>
    </div>
@endteleport
@endif
