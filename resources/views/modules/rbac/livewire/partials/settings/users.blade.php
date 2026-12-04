{{-- Tab: Users --}}
<div class="space-y-4">
    <x-ui.data-table :headers="['Nama', 'Email', 'Role', 'Profil HR', 'Cabang', 'Status', 'Aksi']">
        @forelse($users as $u)
            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors text-xs">
                <td class="py-3.5 px-4 font-semibold text-slate-900 dark:text-white">
                    {{ $u->name }}
                    @if($u->phone)<span class="block text-xs text-slate-500 dark:text-slate-400 font-normal">{{ $u->phone }}</span>@endif
                </td>
                <td class="py-3.5 px-4 text-slate-600 dark:text-slate-300 font-mono">{{ $u->email }}</td>
                <td class="py-3.5 px-4">
                    <x-ui.badge variant="info">{{ $u->roles->first()?->name ?? '-' }}</x-ui.badge>
                </td>
                <td class="py-3.5 px-4">
                    @if($u->karyawan)
                        <div class="flex items-center gap-1.5" title="Tersinkronisasi ke HR & Payroll">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0"></span>
                            <span class="font-mono text-xs text-emerald-600 dark:text-emerald-400 font-semibold">{{ $u->karyawan->nik }}</span>
                            <span class="text-xs text-slate-500 dark:text-slate-400 font-normal">({{ $u->karyawan->jabatan }})</span>
                        </div>
                    @else
                        <span class="text-xs text-slate-400 italic">Belum terhubung</span>
                    @endif
                </td>
                <td class="py-3.5 px-4 text-slate-600 dark:text-slate-300">{{ $u->cabangs->pluck('nama')->join(', ') ?: '-' }}</td>
                <td class="py-3.5 px-4">
                    <button wire:click="toggleUserActive({{ $u->id }})" class="cursor-pointer" title="Klik untuk ubah status user & karyawan">
                        <x-ui.badge :variant="$u->is_active ? 'success' : 'danger'">
                            {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                        </x-ui.badge>
                    </button>
                </td>
                <td class="py-3.5 px-4">
                    <div class="flex items-center gap-2">
                        <x-ui.button wire:click="openUserModal({{ $u->id }})" variant="secondary" size="sm">Edit</x-ui.button>
                        @can('user.delete')
                            <x-ui.button wire:click="hapusUser({{ $u->id }})"
                                         wire:confirm="Hapus permanen user '{{ $u->name }}'? Tindakan ini tidak bisa dibatalkan."
                                         variant="danger" size="sm">Hapus</x-ui.button>
                        @endcan
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="py-12">
                    <x-ui.empty-state
                        size="sm"
                        icon="users"
                        title="Belum Ada User"
                        description="Belum ada user staf yang terdaftar."
                    />
                </td>
            </tr>
        @endforelse

        <x-slot:pagination>{{ $users->links() }}</x-slot:pagination>
    </x-ui.data-table>

    {{-- Role matrix viewer (read-only summary) --}}
    <x-ui.card title="Matriks Role &amp; Permission (rekomendasi default PRD §3)">
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
            @foreach($roles as $r)
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700">
                    <p class="text-xs font-bold text-indigo-600 dark:text-indigo-400">{{ $r->name }}</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ $r->permissions->count() }} permission</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 line-clamp-2">{{ $r->permissions->pluck('name')->take(6)->join(', ') }}</p>
                </div>
            @endforeach
        </div>
        <p class="text-xs text-slate-500 dark:text-slate-400 mt-3">
            Ubah akses per role di tab "<strong class="text-indigo-600 dark:text-indigo-400">Role &amp; Permission</strong>".
        </p>
    </x-ui.card>
</div>
