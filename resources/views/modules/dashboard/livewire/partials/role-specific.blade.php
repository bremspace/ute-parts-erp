{{-- 6. Widgets Khusus Role (Kasir, Finance, Super-Admin, Marketing, Staff Gudang) --}}
<div wire:key="widget-role-specific"
     class="space-y-6 transition-[opacity,transform] duration-200"
     x-show="layoutConfig?.role_specific?.visible !== false"
     style="order: 6"
     :style="'order: ' + (widgetOrder.indexOf('role_specific') + 1)"
     data-widget-key="role_specific">

    @role('kasir')
        @if(!empty($omzetShiftKasir))
            <x-ui.card title="Omzet Shift Anda (Kasir)" subtitle="Status sesi: {{ $omzetShiftKasir['status_sesi'] ?? '-' }}">
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full {{ ($omzetShiftKasir['status_sesi'] ?? '') === 'buka' ? 'bg-emerald-500' : 'bg-up-text-muted' }}" aria-hidden="true"></span>
                            <span class="text-xs uppercase font-bold tracking-wider text-up-text-secondary">Sesi Kasir Aktif</span>
                        </div>
                        <h3 class="text-lg font-bold text-up-text mt-1">
                            Shift Anda: <span class="text-emerald-600 dark:text-emerald-400 tabular-nums font-mono">Rp {{ number_format($omzetShiftKasir['omzet'] ?? 0, 0, ',', '.') }}</span>
                        </h3>
                        <p class="text-xs text-up-text-secondary">Total {{ $omzetShiftKasir['jumlah_transaksi'] ?? 0 }} transaksi berhasil pada shift ini.</p>
                    </div>
                    @canany(['pos.view', 'pos.view-own', 'pos.create'])
                        <a href="/app/pos" class="min-h-[40px] inline-flex items-center px-4 py-2 rounded-xl bg-up-primary hover:opacity-90 text-white font-semibold text-xs shadow-xs transition-opacity">
                            Lanjutkan Transaksi Kasir &rarr;
                        </a>
                    @endcanany
                </div>
            </x-ui.card>
        @endif
    @endrole

    @role('finance')
        <x-ui.card title="Ringkasan Keuangan Bulan Ini" subtitle="Laba/rugi + Piutang">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="p-3.5 rounded-xl bg-up-bg-muted/60 border border-up-border-subtle">
                    <p class="text-xs uppercase tracking-wider text-up-text-muted font-bold">Laba Bersih</p>
                    <p class="text-xl font-bold {{ ($ringkasanKeuangan['laba_bulan_ini'] ?? 0) >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }} tabular-nums font-mono mt-1">
                        Rp {{ number_format(abs($ringkasanKeuangan['laba_bulan_ini'] ?? 0), 0, ',', '.') }}
                    </p>
                </div>
                <div class="p-3.5 rounded-xl bg-up-bg-muted/60 border border-up-border-subtle">
                    <p class="text-xs uppercase tracking-wider text-up-text-muted font-bold">Total Piutang</p>
                    <p class="text-xl font-bold text-amber-600 dark:text-amber-400 tabular-nums font-mono mt-1">
                        Rp {{ number_format($ringkasanKeuangan['total_piutang'] ?? 0, 0, ',', '.') }}
                    </p>
                </div>
                <div class="p-3.5 rounded-xl bg-up-bg-muted/60 border border-up-border-subtle">
                    <p class="text-xs uppercase tracking-wider text-up-text-muted font-bold">Piutang Lewat Tempo</p>
                    <p class="text-xl font-bold text-red-600 dark:text-red-400 tabular-nums font-mono mt-1">{{ $ringkasanKeuangan['piutang_lewat'] ?? 0 }}</p>
                </div>
            </div>
        </x-ui.card>

        <x-ui.card title="Proyeksi Arus Kas 30 Hari" subtitle="Kas + Piutang 30d &minus; Utang 30d">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="p-3.5 rounded-xl bg-emerald-500/8 border border-emerald-500/20">
                    <p class="text-xs uppercase tracking-wider text-up-text-muted font-bold">Saldo Kas Sekarang</p>
                    <p class="text-xl font-bold text-emerald-600 dark:text-emerald-400 tabular-nums font-mono mt-1">Rp {{ number_format($treasuryProjection['saldo_kas'] ?? 0, 0, ',', '.') }}</p>
                </div>
                <div class="p-3.5 rounded-xl bg-up-primary/8 border border-up-primary/20">
                    <p class="text-xs uppercase tracking-wider text-up-text-muted font-bold">Piutang Jatuh Tempo 30d</p>
                    <p class="text-xl font-bold text-up-primary tabular-nums font-mono mt-1">Rp {{ number_format($treasuryProjection['piutang_30d'] ?? 0, 0, ',', '.') }}</p>
                </div>
                <div class="p-3.5 rounded-xl bg-red-500/8 border border-red-500/20">
                    <p class="text-xs uppercase tracking-wider text-up-text-muted font-bold">Utang Jatuh Tempo 30d</p>
                    <p class="text-xl font-bold text-red-600 dark:text-red-400 tabular-nums font-mono mt-1">Rp {{ number_format($treasuryProjection['utang_30d'] ?? 0, 0, ',', '.') }}</p>
                </div>
                <div class="p-3.5 rounded-xl bg-up-accent/8 border border-up-accent/20">
                    <p class="text-xs uppercase tracking-wider text-up-text-muted font-bold">Proyeksi 30 Hari</p>
                    <p class="text-xl font-bold {{ ($treasuryProjection['proyeksi_30d'] ?? 0) >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }} tabular-nums font-mono mt-1">Rp {{ number_format(abs($treasuryProjection['proyeksi_30d'] ?? 0), 0, ',', '.') }}</p>
                </div>
            </div>
            <div class="flex gap-4 mt-4 flex-wrap">
                @can('laporan.cabang')
                    <a href="{{ $treasuryProjection['drill_piutang'] ?? route('akunting', ['tab' => 'piutang']) }}" class="text-xs text-up-primary hover:underline font-semibold">Drill-down Piutang &rarr;</a>
                    <a href="{{ $treasuryProjection['drill_utang'] ?? route('akunting', ['tab' => 'utang']) }}" class="text-xs text-amber-600 dark:text-amber-400 hover:underline font-semibold">Drill-down Utang &rarr;</a>
                @endcan
            </div>
        </x-ui.card>
    @endrole

    @role('super-admin')
        <x-ui.card title="Proyeksi Arus Kas 30 Hari" subtitle="Kas + Piutang 30d &minus; Utang 30d">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="p-3.5 rounded-xl bg-emerald-500/8 border border-emerald-500/20">
                    <p class="text-xs uppercase tracking-wider text-up-text-muted font-bold">Saldo Kas Sekarang</p>
                    <p class="text-xl font-bold text-emerald-600 dark:text-emerald-400 tabular-nums font-mono mt-1">Rp {{ number_format($treasuryProjection['saldo_kas'] ?? 0, 0, ',', '.') }}</p>
                </div>
                <div class="p-3.5 rounded-xl bg-up-primary/8 border border-up-primary/20">
                    <p class="text-xs uppercase tracking-wider text-up-text-muted font-bold">Piutang Jatuh Tempo 30d</p>
                    <p class="text-xl font-bold text-up-primary tabular-nums font-mono mt-1">Rp {{ number_format($treasuryProjection['piutang_30d'] ?? 0, 0, ',', '.') }}</p>
                </div>
                <div class="p-3.5 rounded-xl bg-red-500/8 border border-red-500/20">
                    <p class="text-xs uppercase tracking-wider text-up-text-muted font-bold">Utang Jatuh Tempo 30d</p>
                    <p class="text-xl font-bold text-red-600 dark:text-red-400 tabular-nums font-mono mt-1">Rp {{ number_format($treasuryProjection['utang_30d'] ?? 0, 0, ',', '.') }}</p>
                </div>
                <div class="p-3.5 rounded-xl bg-up-accent/8 border border-up-accent/20">
                    <p class="text-xs uppercase tracking-wider text-up-text-muted font-bold">Proyeksi 30 Hari</p>
                    <p class="text-xl font-bold {{ ($treasuryProjection['proyeksi_30d'] ?? 0) >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }} tabular-nums font-mono mt-1">Rp {{ number_format(abs($treasuryProjection['proyeksi_30d'] ?? 0), 0, ',', '.') }}</p>
                </div>
            </div>
            <div class="flex gap-4 mt-4 flex-wrap">
                @can('laporan.cabang')
                    <a href="{{ $treasuryProjection['drill_piutang'] ?? route('akunting', ['tab' => 'piutang']) }}" class="text-xs text-up-primary hover:underline font-semibold">Drill-down Piutang &rarr;</a>
                    <a href="{{ $treasuryProjection['drill_utang'] ?? route('akunting', ['tab' => 'utang']) }}" class="text-xs text-amber-600 dark:text-amber-400 hover:underline font-semibold">Drill-down Utang &rarr;</a>
                @endcan
            </div>
        </x-ui.card>
    @endrole

    @role('marketing')
        <x-ui.card title="Komposisi Tier Pelanggan" subtitle="Total: {{ $marketInsight['total_pelanggan'] ?? 0 }} pelanggan">
            <div class="space-y-2">
                @foreach($marketInsight['tier'] as $t)
                    <div class="flex items-center gap-2 text-xs">
                        <span class="w-24 truncate text-up-text-secondary">{{ $t['nama'] }}</span>
                        <div class="flex-1 h-2.5 rounded-full bg-up-bg-muted overflow-hidden">
                            <div class="h-full rounded-full" style="width: {{ $t['persen'] }}%; background-color: {{ $palette[$loop->index % count($palette)] }}"></div>
                        </div>
                        <span class="tabular-nums font-mono text-up-text font-semibold">{{ $t['persen'] }}%</span>
                        <span class="text-up-text-muted font-mono">({{ $t['jumlah'] }})</span>
                    </div>
                @endforeach
            </div>
        </x-ui.card>

        <x-ui.card title="Performa Broadcast" subtitle="{{ $marketInsight['broadcast']['total_kampanye'] ?? 0 }} kampanye &middot; status lifecycle">
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 text-center">
                <div class="p-2.5 rounded-xl bg-up-bg-muted/60">
                    <p class="text-xl font-bold text-up-text-secondary tabular-nums font-mono">{{ $marketInsight['broadcast']['draft'] ?? 0 }}</p>
                    <p class="text-xs text-up-text-muted">Draft</p>
                </div>
                <div class="p-2.5 rounded-xl bg-up-bg-muted/60">
                    <p class="text-xl font-bold text-amber-600 dark:text-amber-400 tabular-nums font-mono">{{ $marketInsight['broadcast']['terjadwal'] ?? 0 }}</p>
                    <p class="text-xs text-up-text-muted">Terjadwal</p>
                </div>
                <div class="p-2.5 rounded-xl bg-up-bg-muted/60">
                    <p class="text-xl font-bold text-emerald-600 dark:text-emerald-400 tabular-nums font-mono">{{ $marketInsight['broadcast']['terkirim'] ?? 0 }}</p>
                    <p class="text-xs text-up-text-muted">Terkirim</p>
                </div>
                <div class="p-2.5 rounded-xl bg-up-bg-muted/60">
                    <p class="text-xl font-bold text-up-accent tabular-nums font-mono">{{ $marketInsight['broadcast']['terkirim_sebagian'] ?? 0 }}</p>
                    <p class="text-xs text-up-text-muted">Sebagian</p>
                </div>
                <div class="p-2.5 rounded-xl bg-up-bg-muted/60">
                    <p class="text-xl font-bold text-red-600 dark:text-red-400 tabular-nums font-mono">{{ $marketInsight['broadcast']['gagal'] ?? 0 }}</p>
                    <p class="text-xs text-up-text-muted">Gagal</p>
                </div>
            </div>
        </x-ui.card>
    @endrole

    @role('staff-gudang')
        <x-ui.card title="PO Pending (Usulan/Draft/Dikirim)" subtitle="Total nilai: Rp {{ number_format($poPending['total_nilai'] ?? 0, 0, ',', '.') }} ({{ $poPending['total'] ?? 0 }} PO)">
            <div class="space-y-2 max-h-48 overflow-y-auto">
                @forelse($poPending['items'] as $po)
                    <div class="flex justify-between items-center py-2 border-b border-up-border-subtle last:border-0 gap-3">
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-semibold text-up-text font-mono">{{ $po->no_po }}</p>
                            <p class="text-xs text-up-text-muted truncate">{{ $po->supplier?->nama }}</p>
                        </div>
                        <div class="text-right shrink-0 space-y-1">
                            <p class="text-xs font-bold text-amber-600 dark:text-amber-400 tabular-nums font-mono">Rp {{ number_format($po->total, 0, ',', '.') }}</p>
                            <x-ui.badge :status="$po->status" size="sm" />
                        </div>
                    </div>
                @empty
                    <div class="py-4">
                        <x-ui.empty-state
                            size="sm"
                            icon="check"
                            title="Tidak Ada PO Pending"
                            description="Semua purchase order telah diproses."
                        />
                    </div>
                @endforelse
            </div>
        </x-ui.card>
    @endrole
</div>
