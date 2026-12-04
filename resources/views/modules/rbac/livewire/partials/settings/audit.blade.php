{{-- Tab: Audit Log --}}
@can('lihat-audit-log')
    <x-ui.card>
        @livewire(\App\Modules\Rbac\Livewire\RiwayatAktivitas::class, key('settings-riwayat-aktivitas'))
    </x-ui.card>
@else
    <x-ui.card class="text-center text-xs text-amber-600 dark:text-amber-400 font-semibold">
        Anda tidak memiliki hak akses melihat audit log aktivitas sistem.
    </x-ui.card>
@endcan
