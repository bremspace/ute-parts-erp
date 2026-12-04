{{-- Trace histori per SN (garansi) --}}
<div class="space-y-5">
    {{-- Toolbar pencarian (scan / ketik SN) --}}
    <div class="rounded-2xl bg-up-bg-surface border border-up-border p-4 shadow-xs">
        <div class="flex items-end gap-3 flex-wrap">
            <div class="flex-1 min-w-[240px]">
                <label class="block text-xs font-bold text-up-text-secondary uppercase mb-1.5">Cari Nomor Seri</label>
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Scan / ketik SN — contoh: SN-IP15-0001"
                    class="w-full px-3.5 py-2.5 min-h-[44px] rounded-xl bg-up-bg-muted border border-up-border text-up-text text-base sm:text-sm font-mono focus:outline-none focus:border-up-primary"
                    autofocus
                />
            </div>
            <div class="text-[11px] text-up-text-muted pb-2.5">
                Histori: GRN &rarr; Penjualan &rarr; Servis &rarr; Garansi · scope cabang aktif
            </div>
        </div>
    </div>

    {{-- Tabel SN + rantai riwayat --}}
    <x-ui.data-table :headers="['Nomor Seri', 'Produk', 'Status', 'Masuk (GRN)', 'Penjualan', 'Tiket Servis', 'Garansi s/d']">
        @forelse($rows as $sn)
            @php($r = $riwayat[$sn->id] ?? [])
            <tr class="hover:bg-up-bg-hover transition-colors text-xs" wire:key="sn-row-{{ $sn->id }}">
                <td class="py-3.5 px-4 font-mono font-bold text-up-text tabular-nums">{{ $sn->nomor_seri }}</td>
                <td class="py-3.5 px-4 text-up-text-secondary">
                    <span class="font-medium text-up-text">{{ $sn->produk?->nama ?? '-' }}</span>
                    <span class="block text-[11px] text-up-text-muted">Cabang #{{ $sn->cabang_id ?? '-' }}</span>
                </td>
                <td class="py-3.5 px-4">
                    <x-ui.badge :status="$sn->status" />
                </td>
                <td class="py-3.5 px-4 text-up-text-secondary">
                    <span class="font-mono text-[11px] text-up-text">{{ $r['grn'] ?? '-' }}</span>
                    <span class="block text-[11px] text-up-text-muted tabular-nums">{{ $r['tanggal_masuk'] ?? '-' }}</span>
                </td>
                <td class="py-3.5 px-4">
                    @if($r['no_transaksi'] ?? null)
                        <span class="font-mono text-[11px] font-bold text-up-mint">{{ $r['no_transaksi'] }}</span>
                        <span class="block text-[11px] text-up-text-muted tabular-nums">{{ $r['tanggal_jual'] }}</span>
                    @else
                        <span class="text-up-text-muted">—</span>
                    @endif
                </td>
                <td class="py-3.5 px-4">
                    @if($r['no_tiket'] ?? null)
                        <span class="font-mono text-[11px] font-bold text-up-primary">{{ $r['no_tiket'] }}</span>
                        <span class="block text-[11px] text-up-text-muted">{{ $r['status_tiket'] }}</span>
                    @else
                        <span class="text-up-text-muted">—</span>
                    @endif
                </td>
                <td class="py-3.5 px-4 tabular-nums {{ ($r['garansi_sampai'] ?? null) ? 'text-up-mint font-bold' : 'text-up-text-muted' }}">
                    {{ $r['garansi_sampai'] ?? '—' }}
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="py-8 text-center text-up-text-muted text-xs">
                    {{ trim($search) !== '' ? 'Nomor seri tidak ditemukan di cabang ini.' : 'Belum ada nomor seri tercatat (masuk lewat GRN).' }}
                </td>
            </tr>
        @endforelse

        <x-slot:mobileCards>
            @foreach($rows as $sn)
                @php($r = $riwayat[$sn->id] ?? [])
                <div class="p-3.5 rounded-xl bg-up-bg-muted border border-up-border space-y-2 text-xs">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="font-mono font-bold text-up-text tabular-nums">{{ $sn->nomor_seri }}</p>
                            <p class="text-[11px] text-up-text-secondary">{{ $sn->produk?->nama ?? '-' }}</p>
                        </div>
                        <x-ui.badge :status="$sn->status" />
                    </div>
                    <div class="grid grid-cols-2 gap-2 pt-2 border-t border-up-border text-[11px]">
                        <div>
                            <span class="text-up-text-muted block">GRN</span>
                            <span class="font-mono text-up-text">{{ $r['grn'] ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-up-text-muted block">Penjualan</span>
                            <span class="font-mono font-semibold text-up-mint">{{ $r['no_transaksi'] ?? '—' }}</span>
                        </div>
                    </div>
                </div>
            @endforeach
        </x-slot:mobileCards>
    </x-ui.data-table>

    <div>{{ $rows->links() }}</div>
</div>
