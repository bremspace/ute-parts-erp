<div class="space-y-4">
    <div class="flex justify-end">
        <button type="button" wire:click="openCoaModal" class="min-h-[40px] px-4 py-2 rounded-xl bg-up-primary hover:opacity-90 text-white font-bold text-xs cursor-pointer transition-opacity shadow-xs">+ Tambah Akun</button>
    </div>

    <x-ui.data-table :headers="['Kode', 'Nama Akun', 'Tipe', 'Kelompok', 'Saldo Normal', 'Aksi']">
        @forelse($akunCoaList as $akun)
            <tr class="hover:bg-up-bg-hover/60 transition-colors text-xs">
                <td class="py-3.5 px-4 font-mono font-bold text-up-text">{{ $akun->kode }}</td>
                <td class="py-3.5 px-4 text-up-text font-medium">
                    {{ $akun->nama }}
                    @if(! $akun->is_active)
                        <span class="mt-1 block"><x-ui.badge variant="danger" size="sm">NONAKTIF</x-ui.badge></span>
                    @endif
                </td>
                <td class="py-3.5 px-4">
                    @php
                        $vTipe = match($akun->tipe) {
                            'aset' => 'mint',
                            'beban' => 'danger',
                            default => 'primary',
                        };
                    @endphp
                    <x-ui.badge :variant="$vTipe" size="sm" class="capitalize">{{ $akun->tipe }}</x-ui.badge>
                </td>
                <td class="py-3.5 px-4 text-up-text-secondary">{{ $akun->kelompok }}</td>
                <td class="py-3.5 px-4 text-up-text-secondary uppercase font-mono">{{ $akun->saldo_normal }}</td>
                <td class="py-3.5 px-4">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <button type="button" wire:click="lihatMutasiAkun({{ $akun->id }})" class="min-h-[30px] px-2.5 py-1 rounded-lg bg-up-primary/10 hover:bg-up-primary/20 text-up-primary border border-up-primary/25 font-semibold text-xs cursor-pointer" title="Lihat Mutasi Buku Besar Akun Ini">Mutasi</button>
                        @can('akunting.edit')
                            <button type="button" wire:click="openEditCoaModal({{ $akun->id }})" class="min-h-[30px] px-2.5 py-1 rounded-lg bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-semibold text-xs cursor-pointer" title="Edit Akun COA">Edit</button>
                        @endcan
                        @if(isSuperAdminOrOwner())
                            <button type="button" wire:click="hapusCoa({{ $akun->id }})"
                                wire:confirm="Yakin ingin menghapus akun COA '{{ $akun->kode }} — {{ $akun->nama }}'? Jika akun memiliki riwayat jurnal atau akun anak, status akan dinonaktifkan."
                                class="min-h-[30px] px-2.5 py-1 rounded-lg bg-red-500/10 hover:bg-red-500/20 text-red-600 dark:text-red-400 border border-red-500/25 font-semibold text-xs cursor-pointer whitespace-nowrap"
                                title="Hapus Akun COA">Hapus</button>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="py-12">
                    <x-ui.empty-state size="sm" icon="document" title="Belum Ada Akun COA" description="Belum ada daftar akun bagan akuntansi." />
                </td>
            </tr>
        @endforelse

        <x-slot:pagination>{{ $akunCoaList->links() }}</x-slot:pagination>
    </x-ui.data-table>
</div>
