@props(['slip' => null, 'rincian' => []])

<x-ui.card class="max-w-xl mx-auto">
    <div class="space-y-4">
        <div class="flex items-center justify-between border-b border-up-border-subtle pb-3 gap-3">
            <div class="min-w-0">
                <h2 class="text-lg font-bold text-up-primary truncate">Slip Gaji Karyawan</h2>
                <p class="text-xs text-up-text-muted font-mono">Periode: {{ $slip?->periode?->periode ?? '-' }}</p>
            </div>
            <x-ui.badge :status="$slip?->status ?? 'draft'" size="sm" />
        </div>

        @if($slip)
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs bg-up-bg-muted/60 border border-up-border-subtle p-3.5 rounded-xl">
                <div>
                    <span class="text-up-text-muted">Nama:</span>
                    <p class="font-semibold text-up-text mt-0.5">{{ $slip->karyawan?->nama ?? '-' }}</p>
                </div>
                <div>
                    <span class="text-up-text-muted">NIK:</span>
                    <p class="font-semibold text-up-text font-mono mt-0.5">{{ $slip->karyawan?->nik ?? '-' }}</p>
                </div>
                <div>
                    <span class="text-up-text-muted">Jabatan &amp; Cabang:</span>
                    <p class="font-semibold text-up-text capitalize mt-0.5">{{ $slip->karyawan?->jabatan ?? '-' }} ({{ $slip->karyawan?->cabang?->nama ?? 'Pusat' }})</p>
                </div>
                <div>
                    <span class="text-up-text-muted">Rekening:</span>
                    <p class="font-semibold text-up-text font-mono mt-0.5">{{ $slip->karyawan?->rekening_bank ?? '-' }}</p>
                </div>
            </div>

            <div class="space-y-2 text-xs">
                <div class="flex justify-between py-1.5 border-b border-up-border-subtle">
                    <span class="text-up-text-secondary">Gaji Pokok:</span>
                    <span class="font-semibold tabular-nums font-mono text-up-text">Rp {{ number_format($slip->gaji_pokok, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between py-1.5 border-b border-up-border-subtle">
                    <span class="text-emerald-600 dark:text-emerald-400">Tunjangan &amp; Insentif:</span>
                    <span class="font-semibold tabular-nums font-mono text-emerald-600 dark:text-emerald-400">+Rp {{ number_format($slip->total_tunjangan, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between py-1.5 border-b border-up-border-subtle">
                    <span class="text-amber-600 dark:text-amber-400">Komisi:</span>
                    <span class="font-semibold tabular-nums font-mono text-amber-600 dark:text-amber-400">+Rp {{ number_format($slip->total_komisi, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between py-1.5 border-b border-up-border-subtle">
                    <span class="text-red-600 dark:text-red-400">Potongan (Absen / Kasbon):</span>
                    <span class="font-semibold tabular-nums font-mono text-red-600 dark:text-red-400">-Rp {{ number_format($slip->total_potongan, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between py-2.5 bg-up-primary/10 border border-up-primary/25 p-3 rounded-xl text-sm font-bold text-up-primary">
                    <span>Total Net Pay:</span>
                    <span class="tabular-nums font-mono">Rp {{ number_format($slip->total_gaji, 0, ',', '.') }}</span>
                </div>
            </div>
        @endif
    </div>
</x-ui.card>
