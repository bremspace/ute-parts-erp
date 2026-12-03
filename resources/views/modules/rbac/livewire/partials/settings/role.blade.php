{{-- Tab: Role & Permission [T-25] --}}
<div class="space-y-4">
    @if($editRoleId)
        @php $roleEdit = $rolesFull->firstWhere('id', $editRoleId); @endphp
        <x-ui.card>
            <div class="flex items-center justify-between mb-4">
                <h4 class="text-sm font-bold text-slate-900 dark:text-white">
                    Edit Permission — <span class="text-indigo-600 dark:text-indigo-400">{{ $roleEdit?->name }}</span>
                </h4>
                <x-ui.button wire:click="$set('editRoleId', null)" variant="ghost" size="sm">Tutup</x-ui.button>
            </div>
            <div class="space-y-4 max-h-[30rem] overflow-y-auto pr-1">
                @foreach($groupedPermissions as $modul => $items)
                    <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700">
                        <div class="flex items-center justify-between mb-2.5 pb-2 border-b border-slate-200 dark:border-slate-700">
                            <span class="text-xs font-bold text-indigo-600 dark:text-indigo-400 flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span>
                                {{ $modul }}
                            </span>
                            <span class="text-xs text-slate-500 dark:text-slate-400">{{ count($items) }} hak akses</span>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                            @foreach($items as $item)
                                <label class="flex items-start gap-2.5 text-xs text-slate-700 dark:text-slate-200 cursor-pointer p-2.5 rounded-xl hover:bg-white dark:hover:bg-slate-800 border border-slate-200 dark:border-slate-700 transition-colors">
                                    <input type="checkbox" wire:model="editRolePermissions" value="{{ $item['name'] }}" class="accent-emerald-600 w-4 h-4 mt-0.5 rounded cursor-pointer shrink-0" />
                                    <div class="flex-1 min-w-0">
                                        <div class="font-semibold text-slate-900 dark:text-white leading-snug">{{ $item['label'] }}</div>
                                        <div class="text-xs text-slate-500 dark:text-slate-400 mt-1 leading-snug">{{ $item['deskripsi'] }}</div>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="mt-4 flex gap-2">
                <x-ui.button wire:click="$set('editRoleId', null)" variant="ghost">Batal</x-ui.button>
                <x-ui.button wire:click="saveEditRolePermissions" variant="success">Simpan Permission</x-ui.button>
            </div>
            @if($roleEdit?->name === 'super-admin')
                <p class="text-xs text-amber-600 dark:text-amber-400 mt-2">Perhatian: super-admin wajib minimal 1 permission (anti lockout).</p>
            @endif
        </x-ui.card>
    @endif

    <x-ui.data-table :headers="['Role', 'Permission', 'Aksi']">
        @forelse($rolesFull as $r)
            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors text-xs">
                <td class="py-3.5 px-4 font-bold text-slate-900 dark:text-white">
                    <span>{{ $r->name }}</span>
                    @if(in_array($r->name, ['super-admin', 'owner'], true))
                        <x-ui.badge variant="warning" class="ml-1">guardrail</x-ui.badge>
                    @elseif(in_array($r->name, ['admin-toko', 'kasir', 'teknisi', 'staff-gudang', 'finance', 'marketing', 'kelola-hr', 'karyawan'], true))
                        <x-ui.badge variant="default" class="ml-1">sistem</x-ui.badge>
                    @else
                        <x-ui.badge variant="success" class="ml-1">custom</x-ui.badge>
                    @endif
                </td>
                <td class="py-3.5 px-4 text-slate-600 dark:text-slate-300 tabular-nums font-mono">{{ $r->permissions->count() }} permission</td>
                <td class="py-3.5 px-4">
                    <div class="flex items-center gap-2">
                        <x-ui.button wire:click="openEditRole({{ $r->id }})" variant="secondary" size="sm">Edit</x-ui.button>
                        @if(!in_array($r->name, ['super-admin', 'owner', 'admin-toko', 'kasir', 'teknisi', 'staff-gudang', 'finance', 'marketing', 'kelola-hr', 'karyawan'], true))
                            <x-ui.button
                                wire:click="hapusRole({{ $r->id }})"
                                wire:confirm="Yakin ingin menghapus role '{{ $r->name }}'?"
                                variant="danger"
                                size="sm"
                            >
                                Hapus
                            </x-ui.button>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="3" class="py-12">
                    <x-ui.empty-state
                        size="sm"
                        icon="check"
                        title="Belum Ada Role"
                        description="Belum ada peran kustom yang dibuat."
                    />
                </td>
            </tr>
        @endforelse
    </x-ui.data-table>

    {{-- Modal: Role Baru --}}
    @if($showRoleModal)
        @teleport('body')
            <div
                class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4"
                role="dialog"
                aria-modal="true"
                aria-label="Role Baru"
            >
                <x-ui.card title="Role Baru" class="w-full max-w-3xl max-h-[90vh] overflow-y-auto shadow-xl">
                    <x-slot:action>
                        <x-ui.button wire:click="$set('showRoleModal', false)" variant="ghost" size="sm" class="min-h-11 min-w-11" aria-label="Tutup">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </x-ui.button>
                    </x-slot:action>

                    <div class="mb-4">
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nama Role *</label>
                        <input
                            type="text"
                            wire:model="roleBaruNama"
                            class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2.5 text-xs font-medium text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
                            placeholder="Contoh: koordinator-servis, audit-stok"
                        />
                        @error('roleBaruNama')
                            <p class="text-xs text-rose-600 dark:text-rose-400 font-medium mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>
                    <p class="text-xs font-bold text-slate-800 dark:text-slate-200 mb-2.5">Pilih Hak Akses (Permission)</p>
                    <div class="space-y-4 max-h-96 overflow-y-auto pr-1">
                        @foreach($groupedPermissions as $modul => $items)
                            <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700">
                                <div class="flex items-center justify-between mb-2.5 pb-2 border-b border-slate-200 dark:border-slate-700">
                                    <span class="text-xs font-bold text-indigo-600 dark:text-indigo-400 flex items-center gap-1.5">
                                        <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span>
                                        {{ $modul }}
                                    </span>
                                    <span class="text-xs text-slate-500 dark:text-slate-400">{{ count($items) }} hak akses</span>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    @foreach($items as $item)
                                        <label class="flex items-start gap-2.5 text-xs text-slate-700 dark:text-slate-200 cursor-pointer p-2.5 rounded-xl hover:bg-white dark:hover:bg-slate-800 border border-slate-200 dark:border-slate-700 transition-colors">
                                            <input type="checkbox" wire:model="roleBaruPermissions" value="{{ $item['name'] }}" class="accent-emerald-600 w-4 h-4 mt-0.5 rounded cursor-pointer shrink-0" />
                                            <div class="flex-1 min-w-0">
                                                <div class="font-semibold text-slate-900 dark:text-white leading-snug">{{ $item['label'] }}</div>
                                                <div class="text-xs text-slate-500 dark:text-slate-400 mt-1 leading-snug">{{ $item['deskripsi'] }}</div>
                                            </div>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="flex gap-3 pt-4 border-t border-slate-200 dark:border-slate-700 mt-4">
                        <x-ui.button wire:click="$set('showRoleModal', false)" variant="ghost" class="flex-1 min-h-11">Batal</x-ui.button>
                        <x-ui.button wire:click="saveRoleBaru" variant="primary" class="flex-1 min-h-11">Simpan Role</x-ui.button>
                    </div>
                </x-ui.card>
            </div>
        @endteleport
    @endif
</div>
