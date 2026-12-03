{{-- MODAL REKRUT / EDIT KARYAWAN --}}
@if($showKaryawanModal)
    @teleport('body')
    <div class="ui-v2 fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 overflow-y-auto"
         role="dialog" aria-modal="true" aria-labelledby="modal-karyawan-form-title"
         wire:keydown.escape="$set('showKaryawanModal', false)">
        <x-ui.card
            :title="$isEditMode ? 'Edit Data Karyawan' : 'Onboarding / Rekrut Karyawan Baru'"
            :subtitle="$isEditMode ? 'Perbarui informasi identitas, penugasan cabang, dan gaji' : 'Masukkan informasi karyawan dan konfigurasi akun login aplikasi'"
            class="w-full max-w-2xl my-auto shadow-2xl"
        >
            <x-slot:action>
                <button type="button" wire:click="$set('showKaryawanModal', false)" aria-label="Tutup modal"
                    class="min-h-[36px] min-w-[36px] rounded-xl text-up-text-muted hover:text-up-text hover:bg-up-bg-hover flex items-center justify-center cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </x-slot:action>

            <form wire:submit.prevent="saveKaryawan" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Nomor Induk Karyawan (NIK) *</label>
                        <input type="text" wire:model="karyawanForm.nik" placeholder="EMP-0001"
                            class="w-full min-h-[44px] px-3 py-2 rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-xs font-mono font-medium" />
                        @error('karyawanForm.nik') <p class="text-xs text-red-600 dark:text-red-400 font-medium mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Nama Lengkap *</label>
                        <input type="text" wire:model="karyawanForm.nama" placeholder="Contoh: Budi Santoso"
                            class="w-full min-h-[44px] px-3 py-2 rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-xs font-medium" />
                        @error('karyawanForm.nama') <p class="text-xs text-red-600 dark:text-red-400 font-medium mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Email Karyawan</label>
                        <input type="email" wire:model="karyawanForm.email" placeholder="budi@bremspace.id"
                            class="w-full min-h-[44px] px-3 py-2 rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-xs font-medium" />
                        @error('karyawanForm.email') <p class="text-xs text-red-600 dark:text-red-400 font-medium mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Nomor Telepon / WhatsApp</label>
                        <input type="text" wire:model="karyawanForm.telepon" placeholder="08123456789"
                            class="w-full min-h-[44px] px-3 py-2 rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-xs font-medium font-mono" />
                        @error('karyawanForm.telepon') <p class="text-xs text-red-600 dark:text-red-400 font-medium mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Jabatan / Posisi *</label>
                        <select wire:model="karyawanForm.jabatan" class="w-full min-h-[44px] px-3 py-2 rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-xs font-medium">
                            <option value="teknisi">Teknisi (Perbaikan &amp; Servis)</option>
                            <option value="kasir">Kasir (POS &amp; Toko)</option>
                            <option value="admin">Admin / Staff Gudang</option>
                            <option value="marketing">Marketing / Sales</option>
                            <option value="manager">Manager / Kepala Cabang</option>
                            <option value="staff">Staff Umum</option>
                            <option value="other">Lainnya</option>
                        </select>
                        @error('karyawanForm.jabatan') <p class="text-xs text-red-600 dark:text-red-400 font-medium mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Metode Penghasilan *</label>
                        <select wire:model="karyawanForm.metode_penghasilan" class="w-full min-h-[44px] px-3 py-2 rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-xs font-medium">
                            <option value="gaji">Gaji (payroll bulanan)</option>
                            <option value="bagi_hasil">Bagi Hasil Jasa (teknisi non-gaji)</option>
                        </select>
                        <p class="text-xs text-up-text-muted mt-1">Bagi hasil: penghasilan dihitung dari jasa tiket servis, dibayar lewat modul Bagi Hasil Teknisi.</p>
                        @error('karyawanForm.metode_penghasilan') <p class="text-xs text-red-600 dark:text-red-400 font-medium mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Cabang Penempatan *</label>
                        <select wire:model="karyawanForm.cabang_id" class="w-full min-h-[44px] px-3 py-2 rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-xs font-medium">
                            @foreach($daftarCabang as $cb)
                                <option value="{{ $cb->id }}">{{ $cb->nama }}</option>
                            @endforeach
                        </select>
                        @error('karyawanForm.cabang_id') <p class="text-xs text-red-600 dark:text-red-400 font-medium mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Tanggal Mulai Bekerja *</label>
                        <input type="date" wire:model="karyawanForm.tgl_masuk"
                            class="w-full min-h-[44px] px-3 py-2 rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-xs font-medium" />
                        @error('karyawanForm.tgl_masuk') <p class="text-xs text-red-600 dark:text-red-400 font-medium mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Gaji Pokok Bulanan (Rp)</label>
                        <input type="number" min="0" wire:model="karyawanForm.gaji_pokok" placeholder="0"
                            class="w-full min-h-[44px] px-3 py-2 rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-xs font-mono tabular-nums font-medium" />
                        @error('karyawanForm.gaji_pokok') <p class="text-xs text-red-600 dark:text-red-400 font-medium mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Informasi Rekening Bank (Payroll Transfer)</label>
                        <input type="text" wire:model="karyawanForm.rekening_bank" placeholder="Contoh: BCA - 1234567890 a/n Budi Santoso"
                            class="w-full min-h-[44px] px-3 py-2 rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-xs font-mono font-medium" />
                    </div>
                </div>

                @if(! $isEditMode)
                    <div class="pt-3 border-t border-up-border-subtle space-y-3">
                        <label for="toggleBuatUser" class="flex items-center gap-2 text-xs font-bold text-up-text cursor-pointer">
                            <input type="checkbox" id="toggleBuatUser" wire:model.live="karyawanForm.buat_user"
                                class="w-4 h-4 rounded border-up-border text-up-primary focus:ring-up-primary cursor-pointer" />
                            <span>Buatkan Akun Login Pengguna untuk Karyawan Ini Sekarang</span>
                        </label>

                        @if($karyawanForm['buat_user'])
                            <div class="p-3.5 rounded-xl border border-up-primary/25 bg-up-primary/8 grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-up-text-secondary mb-1">Password Akun Login *</label>
                                    <input type="password" wire:model="karyawanForm.user_password" placeholder="Minimal 6 karakter"
                                        class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-xs font-medium" />
                                    @error('karyawanForm.user_password') <p class="text-xs text-red-600 dark:text-red-400 font-medium mt-1">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-up-text-secondary mb-1">Role / Hak Akses Sistem *</label>
                                    <select wire:model="karyawanForm.user_role" class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-xs font-medium">
                                        @foreach($roles as $role)
                                            <option value="{{ $role }}">{{ ucfirst($role) }}</option>
                                        @endforeach
                                    </select>
                                    @error('karyawanForm.user_role') <p class="text-xs text-red-600 dark:text-red-400 font-medium mt-1">{{ $message }}</p> @enderror
                                </div>
                                <p class="sm:col-span-2 text-xs text-up-text-muted">
                                    Email login akan menggunakan alamat email yang diinput pada data kontak di atas. Akun otomatis memiliki akses ke cabang penempatan.
                                </p>
                            </div>
                        @endif
                    </div>
                @endif

                <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-up-border-subtle">
                    <button type="button" wire:click="$set('showKaryawanModal', false)"
                        class="px-4 py-2.5 rounded-xl border border-up-border text-up-text-secondary hover:bg-up-bg-hover font-bold text-xs cursor-pointer transition-colors min-h-[44px]">
                        Batal
                    </button>
                    <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-up-primary hover:opacity-90 text-white font-bold text-xs shadow-xs cursor-pointer transition-opacity min-h-[44px]">
                        {{ $isEditMode ? 'Simpan Perubahan' : 'Selesaikan Rekrutmen' }}
                    </button>
                </div>
            </form>
        </x-ui.card>
    </div>
    @endteleport
@endif

{{-- MODAL PEMUTUSAN HUBUNGAN KERJA (OFFBOARDING) --}}
@if($showTerminationModal && $karyawanToTerminate)
    @teleport('body')
    <div class="ui-v2 fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 overflow-y-auto"
         role="dialog" aria-modal="true" aria-labelledby="modal-termination-title"
         wire:keydown.escape="$set('showTerminationModal', false)">
        <x-ui.card
            title="Pemutusan Hubungan Kerja (Offboarding)"
            subtitle="Penonaktifan karyawan dan pencabutan hak akses sistem"
            class="w-full max-w-lg border-red-500/30 shadow-2xl"
        >
            <form wire:submit.prevent="executeTermination" class="space-y-4">
                <div class="p-3.5 rounded-xl border border-red-500/25 bg-red-500/10 space-y-2">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-red-500" aria-hidden="true"></span>
                        <span class="text-xs font-bold text-red-700 dark:text-red-400">Perhatian Keamanan &amp; Integritas Akses:</span>
                    </div>
                    <ul class="text-xs text-up-text-secondary list-disc list-inside space-y-1">
                        <li>Karyawan <strong class="text-up-text">{{ $karyawanToTerminate->nama }}</strong> ({{ $karyawanToTerminate->nik }}) akan dinonaktifkan dari absensi &amp; payroll.</li>
                        @if($karyawanToTerminate->user)
                            <li>Akun login <strong class="text-up-text">{{ $karyawanToTerminate->user->email }}</strong> otomatis dinonaktifkan (<code>is_active = false</code>).</li>
                            <li>Seluruh token API Sanctum dan sesi login aktif akan <strong class="text-up-text">seketika dicabut (force logout)</strong> untuk mencegah akses tidak sah.</li>
                        @endif
                        <li>Histori slip gaji, log absensi, dan riwayat komisi masa lalu tetap tersimpan utuh sebagai arsip audit.</li>
                    </ul>
                </div>

                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Tanggal Efektif Berhenti / Keluar *</label>
                        <input type="date" wire:model="terminationForm.tgl_keluar"
                            class="w-full min-h-[44px] px-3 py-2 rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-xs font-medium" />
                        @error('terminationForm.tgl_keluar') <p class="text-xs text-red-600 dark:text-red-400 font-medium mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Alasan Pemutusan *</label>
                        <select wire:model="terminationForm.alasan_keluar" class="w-full min-h-[44px] px-3 py-2 rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-xs font-medium">
                            <option value="resign">Pengunduran Diri (Resign)</option>
                            <option value="phk">Pemutusan Hubungan Kerja (PHK)</option>
                            <option value="habis_kontrak">Habis Masa Kontrak Kerja</option>
                            <option value="mutasi">Mutasi / Rotasi Eksternal</option>
                            <option value="pensiun">Pensiun</option>
                            <option value="pelanggaran">Pelanggaran Disiplin / SOP</option>
                            <option value="lainnya">Lainnya</option>
                        </select>
                        @error('terminationForm.alasan_keluar') <p class="text-xs text-red-600 dark:text-red-400 font-medium mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Catatan / Berita Acara Pemutusan</label>
                        <textarea wire:model="terminationForm.catatan_keluar" rows="3"
                            class="w-full px-3 py-2 rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-xs font-medium"
                            placeholder="Tuliskan keterangan serah terima aset, inventaris toko, atau catatan offboarding..."></textarea>
                        @error('terminationForm.catatan_keluar') <p class="text-xs text-red-600 dark:text-red-400 font-medium mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-up-border-subtle">
                    <button type="button" wire:click="$set('showTerminationModal', false)"
                        class="px-4 py-2.5 rounded-xl border border-up-border text-up-text-secondary hover:bg-up-bg-hover font-bold text-xs cursor-pointer transition-colors min-h-[44px]">
                        Batal
                    </button>
                    <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white font-bold text-xs shadow-xs cursor-pointer transition-colors min-h-[44px]">
                        Konfirmasi Pemutusan Karyawan
                    </button>
                </div>
            </form>
        </x-ui.card>
    </div>
    @endteleport
@endif

{{-- MODAL TAUTKAN AKUN USER EXISTING --}}
@if($showLinkUserModal)
    @teleport('body')
    <div class="ui-v2 fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4"
         role="dialog" aria-modal="true" aria-labelledby="modal-link-user-title"
         wire:keydown.escape="$set('showLinkUserModal', false)">
        <x-ui.card
            title="Tautkan Akun Login Pengguna"
            subtitle="Hubungkan profil karyawan ke akun pengguna sistem yang sudah ada"
            class="w-full max-w-md shadow-2xl"
        >
            <form wire:submit.prevent="saveLinkUser" class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-up-text-secondary mb-1.5">Pilih Akun Pengguna *</label>
                    <select wire:model="linkUserId" class="w-full min-h-[44px] px-3 py-2.5 rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-xs font-medium">
                        <option value="">-- Pilih Akun User --</option>
                        @foreach($unlinkedUsers as $u)
                            <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>
                        @endforeach
                    </select>
                    @error('linkUserId') <p class="text-xs text-red-600 dark:text-red-400 font-medium mt-1">{{ $message }}</p> @enderror
                </div>

                <p class="text-xs text-up-text-muted">
                    Hanya akun pengguna yang belum terhubung dengan karyawan lain yang ditampilkan.
                </p>

                <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-up-border-subtle">
                    <button type="button" wire:click="$set('showLinkUserModal', false)"
                        class="px-4 py-2 rounded-xl border border-up-border text-up-text-secondary hover:bg-up-bg-hover font-bold text-xs cursor-pointer transition-colors min-h-[40px]">
                        Batal
                    </button>
                    <button type="submit"
                        class="px-4 py-2 rounded-xl bg-up-primary hover:opacity-90 text-white font-bold text-xs shadow-xs cursor-pointer transition-opacity min-h-[40px]">
                        Tautkan Akun
                    </button>
                </div>
            </form>
        </x-ui.card>
    </div>
    @endteleport
@endif

{{-- MODAL RIWAYAT / TIMELINE KARYAWAN --}}
@if($showHistoryModal && $historyKaryawan)
    @teleport('body')
    <div class="ui-v2 fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 overflow-y-auto"
         role="dialog" aria-modal="true" aria-labelledby="modal-history-title"
         wire:keydown.escape="$set('showHistoryModal', false)">
        <div class="w-full max-w-3xl my-auto p-5 sm:p-6 rounded-2xl border border-up-border bg-up-bg-surface shadow-2xl space-y-5 max-h-[90dvh] overflow-y-auto">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-up-border-subtle pb-4">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h2 id="modal-history-title" class="text-lg font-bold text-up-text">Riwayat Karir &amp; Peristiwa Karyawan</h2>
                        <x-ui.badge variant="primary" size="sm" class="font-mono">{{ $historyKaryawan->nik ?: 'Tanpa NIK' }}</x-ui.badge>
                    </div>
                    <p class="text-xs text-up-text-secondary mt-1">
                        <strong class="text-up-text">{{ $historyKaryawan->nama }}</strong> &bull;
                        <span class="capitalize">{{ $historyKaryawan->jabatan }}</span> &bull;
                        <span>{{ $historyKaryawan->cabang?->nama ?? 'Semua Cabang' }}</span> &bull;
                        <span class="font-semibold {{ $historyKaryawan->status_aktif ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">
                            {{ $historyKaryawan->status_aktif ? 'Aktif Bekerja' : 'Nonaktif' }}
                        </span>
                    </p>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    @if(! $showAddHistoryForm)
                        <button type="button" wire:click="showCreateHistory"
                            class="px-3 py-1.5 rounded-xl bg-up-primary hover:opacity-90 text-white font-bold text-xs flex items-center gap-1.5 shadow-xs cursor-pointer transition-opacity min-h-[36px]">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                            <span>+ Catat Riwayat</span>
                        </button>
                    @else
                        <button type="button" wire:click="$set('showAddHistoryForm', false)"
                            class="px-3 py-1.5 rounded-xl border border-up-border text-up-text-secondary hover:bg-up-bg-hover font-bold text-xs cursor-pointer transition-colors min-h-[36px]">
                            Tutup Form
                        </button>
                    @endif

                    <button type="button" wire:click="$set('showHistoryModal', false)" aria-label="Tutup Modal"
                        class="min-h-[36px] min-w-[36px] rounded-xl text-up-text-muted hover:text-up-text hover:bg-up-bg-hover flex items-center justify-center cursor-pointer transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>
            </div>

            @if($showAddHistoryForm)
                <div class="p-4 sm:p-5 rounded-2xl border border-up-primary/25 bg-up-primary/5 space-y-4">
                    <div class="flex items-center justify-between border-b border-up-primary/15 pb-2">
                        <h3 class="text-xs font-bold text-up-primary uppercase tracking-wider">
                            {{ $editingHistoryId ? 'Edit Catatan Riwayat' : 'Tambah Peristiwa / Catatan Riwayat Baru' }}
                        </h3>
                        <span class="text-xs text-up-text-muted">* Wajib diisi</span>
                    </div>

                    <form wire:submit.prevent="saveHistory" class="space-y-3.5">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-up-text-secondary mb-1">Jenis Peristiwa / Event *</label>
                                <select wire:model.live="historyForm.tipe_event" class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-xs font-medium">
                                    <option value="catatan">Catatan Umum / Review</option>
                                    <option value="promosi">Promosi / Kenaikan Jabatan</option>
                                    <option value="mutasi">Mutasi / Rotasi Cabang</option>
                                    <option value="perubahan_gaji">Penyesuaian Gaji Pokok</option>
                                    <option value="peringatan">Surat Peringatan (SP) / Disiplin</option>
                                    <option value="penghargaan">Penghargaan / Prestasi</option>
                                    <option value="rekrut">Perekrutan Awal</option>
                                    <option value="terminasi">Pemutusan / Resign</option>
                                    <option value="rehire">Re-hire (Aktif Kembali)</option>
                                </select>
                                @error('historyForm.tipe_event') <p class="text-xs text-red-600 dark:text-red-400 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-up-text-secondary mb-1">Tanggal Efektif Peristiwa *</label>
                                <input type="date" wire:model="historyForm.tanggal_efektif"
                                    class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-xs font-medium" />
                                @error('historyForm.tanggal_efektif') <p class="text-xs text-red-600 dark:text-red-400 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-up-text-secondary mb-1">Judul Ringkasan *</label>
                                <input type="text" wire:model="historyForm.judul"
                                    class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-xs font-medium"
                                    placeholder="Contoh: Kenaikan Jabatan Senior Teknisi / SP 1 Keterlambatan" />
                                @error('historyForm.judul') <p class="text-xs text-red-600 dark:text-red-400 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-up-text-secondary mb-1">Nomor Dokumen / SK / Surat Tugas</label>
                                <input type="text" wire:model="historyForm.dokumen_referensi"
                                    class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-xs font-mono font-medium"
                                    placeholder="Contoh: SK-DIR/2026/X/012 atau SP-01/HR/2026" />
                            </div>

                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-up-text-secondary mb-1">Deskripsi Lengkap &amp; Catatan Evaluasi</label>
                                <textarea wire:model="historyForm.deskripsi" rows="3"
                                    class="w-full px-3 py-2 rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-xs font-medium"
                                    placeholder="Tuliskan alasan, catatan penilaian kinerja, detail sanksi, atau instruksi mutasi..."></textarea>
                            </div>

                            @if(in_array($historyForm['tipe_event'], ['promosi', 'mutasi']))
                                <div>
                                    <label class="block text-xs font-semibold text-up-text-secondary mb-1">Jabatan Baru (Opsional)</label>
                                    <select wire:model="historyForm.jabatan_baru" class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-xs font-medium">
                                        <option value="">-- Tetap / Tidak Berubah --</option>
                                        <option value="teknisi">Teknisi</option>
                                        <option value="kasir">Kasir</option>
                                        <option value="admin">Admin</option>
                                        <option value="marketing">Marketing</option>
                                        <option value="manager">Manager</option>
                                        <option value="staff">Staff</option>
                                        <option value="other">Lainnya</option>
                                    </select>
                                </div>
                            @endif

                            @if($historyForm['tipe_event'] === 'mutasi')
                                <div>
                                    <label class="block text-xs font-semibold text-up-text-secondary mb-1">Cabang Tujuan Baru (Opsional)</label>
                                    <select wire:model="historyForm.cabang_baru_id" class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-xs font-medium">
                                        <option value="">-- Tetap / Tidak Berubah --</option>
                                        @foreach($daftarCabang as $cb)
                                            <option value="{{ $cb->id }}">{{ $cb->nama }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif

                            @if(in_array($historyForm['tipe_event'], ['perubahan_gaji', 'promosi']))
                                <div>
                                    <label class="block text-xs font-semibold text-up-text-secondary mb-1">Nominal Gaji Pokok Baru (Rp)</label>
                                    <input type="number" min="0" wire:model="historyForm.gaji_baru"
                                        class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-xs font-mono tabular-nums font-medium"
                                        placeholder="Contoh: 5000000" />
                                </div>
                            @endif
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-3 border-t border-up-primary/15">
                            <button type="button" wire:click="$set('showAddHistoryForm', false)"
                                class="px-3.5 py-1.5 rounded-xl border border-up-border text-up-text-secondary hover:bg-up-bg-hover font-bold text-xs cursor-pointer transition-colors min-h-[40px]">
                                Batal
                            </button>
                            <button type="submit"
                                class="px-4 py-1.5 rounded-xl bg-up-primary hover:opacity-90 text-white font-bold text-xs shadow-xs cursor-pointer transition-opacity min-h-[40px]">
                                {{ $editingHistoryId ? 'Perbarui Riwayat' : 'Simpan Riwayat' }}
                            </button>
                        </div>
                    </form>
                </div>
            @endif

            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-up-text-secondary uppercase tracking-wider">
                        Timeline Perjalanan Karyawan ({{ $historyKaryawan->riwayats->count() }} Peristiwa)
                    </span>
                    <span class="text-xs text-up-text-muted">Terurut dari yang terbaru</span>
                </div>

                @if($historyKaryawan->riwayats->isEmpty())
                    <x-ui.empty-state size="sm" icon="clock" title="Belum Ada Riwayat Karir" description="Belum ada catatan riwayat atau peristiwa karir untuk karyawan ini." />
                @else
                    <div class="relative pl-6 sm:pl-8 space-y-5 before:content-[''] before:absolute before:left-3 sm:before:left-4 before:top-2 before:bottom-2 before:w-0.5 before:bg-up-border-subtle">
                        @foreach($historyKaryawan->riwayats as $item)
                            @php
                                $themeMap = match($item->tipe_event) {
                                    'rekrut' => ['dot' => 'bg-emerald-500', 'variant' => 'mint', 'label' => 'Perekrutan'],
                                    'promosi' => ['dot' => 'bg-up-primary', 'variant' => 'primary', 'label' => 'Promosi'],
                                    'mutasi' => ['dot' => 'bg-amber-500', 'variant' => 'amber', 'label' => 'Mutasi'],
                                    'perubahan_gaji' => ['dot' => 'bg-sky-500', 'variant' => 'blue', 'label' => 'Gaji Pokok'],
                                    'peringatan' => ['dot' => 'bg-red-500', 'variant' => 'danger', 'label' => 'Peringatan / SP'],
                                    'penghargaan' => ['dot' => 'bg-amber-400', 'variant' => 'amber', 'label' => 'Penghargaan'],
                                    'terminasi' => ['dot' => 'bg-red-500', 'variant' => 'danger', 'label' => 'Pemutusan'],
                                    'rehire' => ['dot' => 'bg-emerald-500', 'variant' => 'mint', 'label' => 'Re-hire'],
                                    default => ['dot' => 'bg-up-text-muted', 'variant' => 'neutral', 'label' => 'Catatan']
                                };
                            @endphp

                            <div class="relative group">
                                <span class="absolute -left-6 sm:-left-8 top-1.5 w-3 h-3 rounded-full {{ $themeMap['dot'] }} ring-4 ring-up-bg-surface" aria-hidden="true"></span>

                                <div class="p-4 rounded-xl border border-up-border-subtle bg-up-bg-muted/40 space-y-2.5">
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <x-ui.badge :variant="$themeMap['variant']" size="sm">{{ $themeMap['label'] }}</x-ui.badge>
                                            <h4 class="text-xs font-bold text-up-text">{{ $item->judul }}</h4>
                                            @if($item->dokumen_referensi)
                                                <span class="text-xs font-mono text-up-text-muted bg-up-bg-surface border border-up-border-subtle px-2 py-0.5 rounded-md">
                                                    Doc: {{ $item->dokumen_referensi }}
                                                </span>
                                            @endif
                                        </div>

                                        <div class="flex items-center gap-2 self-end sm:self-center">
                                            <span class="text-xs font-mono text-up-text-muted font-medium">
                                                {{ $item->tanggal_efektif ? $item->tanggal_efektif->format('d/m/Y') : '-' }}
                                            </span>
                                            <div class="flex items-center gap-1">
                                                <button type="button" wire:click="editHistory({{ $item->id }})"
                                                    class="px-2 py-0.5 rounded text-xs font-bold bg-up-bg-surface border border-up-border hover:bg-up-bg-hover text-up-text-secondary cursor-pointer">
                                                    Edit
                                                </button>
                                                <button type="button" wire:click="deleteHistory({{ $item->id }})"
                                                    wire:confirm="Hapus catatan peristiwa '{{ $item->judul }}' dari timeline karyawan ini?"
                                                    class="px-2 py-0.5 rounded text-xs font-bold bg-red-500/12 border border-red-500/25 hover:bg-red-500/20 text-red-600 dark:text-red-400 cursor-pointer">
                                                    Hapus
                                                </button>
                                            </div>
                                        </div>
                                    </div>

                                    @if($item->deskripsi)
                                        <p class="text-xs text-up-text-secondary leading-relaxed whitespace-pre-line">
                                            {{ $item->deskripsi }}
                                        </p>
                                    @endif

                                    @if($item->jabatan_lama || $item->jabatan_baru || $item->cabang_lama_id || $item->cabang_baru_id || $item->gaji_lama || $item->gaji_baru)
                                        <div class="pt-2 border-t border-up-border-subtle flex items-center gap-3 flex-wrap text-xs">
                                            @if($item->jabatan_lama || $item->jabatan_baru)
                                                <div class="flex items-center gap-1 text-up-text-secondary">
                                                    <span class="font-semibold text-up-text-muted">Jabatan:</span>
                                                    <span class="capitalize">{{ $item->jabatan_lama ?: '-' }}</span>
                                                    <span>&rarr;</span>
                                                    <strong class="capitalize text-up-text">{{ $item->jabatan_baru ?: '-' }}</strong>
                                                </div>
                                            @endif
                                            @if($item->cabang_lama_id || $item->cabang_baru_id)
                                                <div class="flex items-center gap-1 text-up-text-secondary">
                                                    <span class="font-semibold text-up-text-muted">Cabang:</span>
                                                    <span>{{ $item->cabangLama?->nama ?: '-' }}</span>
                                                    <span>&rarr;</span>
                                                    <strong class="text-up-text">{{ $item->cabangBaru?->nama ?: '-' }}</strong>
                                                </div>
                                            @endif
                                            @if($item->gaji_lama || $item->gaji_baru)
                                                <div class="flex items-center gap-1 text-up-text-secondary font-mono tabular-nums">
                                                    <span class="font-semibold text-up-text-muted font-sans">Gaji Pokok:</span>
                                                    <span>Rp {{ number_format((float) $item->gaji_lama, 0, ',', '.') }}</span>
                                                    <span>&rarr;</span>
                                                    <strong class="text-up-text">Rp {{ number_format((float) $item->gaji_baru, 0, ',', '.') }}</strong>
                                                </div>
                                            @endif
                                        </div>
                                    @endif

                                    <div class="text-xs text-up-text-muted flex items-center justify-between">
                                        <span>Dicatat oleh: <strong class="text-up-text-secondary">{{ $item->author?->name ?? 'Sistem' }}</strong></span>
                                        <span>{{ $item->created_at ? $item->created_at->diffForHumans() : '' }}</span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="flex items-center justify-end pt-4 border-t border-up-border-subtle">
                <button type="button" wire:click="$set('showHistoryModal', false)"
                    class="px-5 py-2.5 rounded-xl border border-up-border text-up-text-secondary hover:bg-up-bg-hover font-bold text-xs cursor-pointer transition-colors min-h-[40px]">
                    Tutup
                </button>
            </div>
        </div>
    </div>
    @endteleport
@endif
