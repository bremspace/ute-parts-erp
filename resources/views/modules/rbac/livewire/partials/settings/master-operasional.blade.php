{{-- Tab: Master Operasional (Jenis Servis & COA) --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <x-ui.card title="Jenis Servis &amp; Garansi" subtitle="Kategori & durasi garansi editable (T-16)">
        <div class="space-y-2">
            @foreach($jenisServis as $j)
                <div class="flex justify-between items-center py-2.5 border-b border-slate-200 dark:border-slate-800 last:border-0 gap-2">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <p class="text-xs font-bold text-slate-900 dark:text-white">{{ $j->nama }}</p>
                            @if($j->is_default || $j->kode === 'SVC-UMUM')
                                <x-ui.badge variant="success">Default</x-ui.badge>
                            @endif
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 font-mono truncate">
                            {{ $j->kode }} · {{ $j->kategori }} · est. {{ $j->estimasi_durasi }} mnt · Rp {{ number_format($j->biaya_jasa ?? 0, 0, ',', '.') }}
                        </p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <span class="text-xs font-semibold {{ $j->is_part_original ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400' }} tabular-nums font-mono">
                            {{ $j->durasi_garansi_hari }} hari
                        </span>
                        @if($j->butuh_part)
                            <x-ui.badge variant="info">part</x-ui.badge>
                        @endif
                        <button wire:click="openJenisServisModal({{ $j->id }})" class="text-xs text-indigo-600 dark:text-indigo-400 hover:underline font-semibold cursor-pointer">Edit</button>
                        @if($j->is_default || $j->kode === 'SVC-UMUM')
                            <span class="text-slate-400 text-xs cursor-not-allowed" title="Jenis servis default sistem dilindungi">Default</span>
                        @else
                            <button wire:click="hapusJenisServis({{ $j->id }})" wire:confirm="Hapus jenis servis ini? Tiket atau estimasi terkait otomatis dialihkan ke jenis servis default SVC-UMUM." class="text-rose-600 dark:text-rose-400 hover:underline text-xs font-semibold cursor-pointer">Hapus</button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-4">
            <x-ui.button wire:click="openJenisServisModal()" variant="success" size="sm">+ Jenis Servis Baru</x-ui.button>
        </div>
    </x-ui.card>

    <x-ui.card title="Chart of Account (COA)" subtitle="Standar retail + servis (PRD §4.6)">
        <div class="max-h-96 overflow-y-auto space-y-1 pr-1">
            @foreach($coaList as $akun)
                <div class="flex justify-between py-2 border-b border-slate-200 dark:border-slate-800 last:border-0 text-xs gap-2">
                    <span class="font-mono text-indigo-600 dark:text-indigo-400 font-semibold">{{ $akun->kode }}</span>
                    <span class="text-slate-800 dark:text-slate-200 flex-1 ml-2">{{ $akun->nama }}</span>
                    <span class="text-xs uppercase text-slate-500 dark:text-slate-400 font-mono">{{ $akun->tipe }}</span>
                </div>
            @endforeach
        </div>
        <p class="text-xs text-slate-500 dark:text-slate-400 mt-3">Kelola di Modul Akunting &rarr; COA (editable terbatas super-admin/finance).</p>
    </x-ui.card>
</div>
