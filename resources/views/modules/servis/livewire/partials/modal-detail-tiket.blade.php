{{-- Modal: Detail Tiket Servis --}}
@if($selectedTiketId && $selectedTiket)
    @teleport('body')
        <div class="ui-v2 fixed inset-0 z-50 flex items-center justify-center bg-slate-950/75 p-4" role="dialog" aria-modal="true" aria-label="Detail Tiket {{ $selectedTiket->no_tiket }}">
            <div class="w-full max-w-3xl bg-up-bg-surface p-5 sm:p-6 rounded-3xl border border-up-border shadow-2xl relative max-h-[90vh] flex flex-col text-up-text">
                <div class="flex items-center justify-between gap-3 pb-4 mb-4 border-b border-up-border flex-shrink-0 flex-wrap">
                    <div class="flex items-center gap-2.5 flex-wrap min-w-0">
                        <h3 class="text-lg font-bold font-mono text-up-text">{{ $selectedTiket->no_tiket }}</h3>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold capitalize bg-up-primary/12 text-up-primary border border-up-primary/25">
                            {{ str_replace('_', ' ', $selectedTiket->status) }}
                        </span>
                        @if($selectedTiket->garansi)
                            <span class="text-xs font-bold {{ $selectedTiket->garansi->active ? 'text-emerald-700 dark:text-emerald-300 bg-emerald-500/12 border-emerald-500/30' : 'text-up-text-muted bg-up-bg-muted border-up-border' }} border px-2.5 py-0.5 rounded-full">
                                {{ $selectedTiket->garansi->active ? 'Dalam Garansi' : 'Garansi Habis' }}
                            </span>
                        @endif
                        @can('lihat-audit-log')
                            <button
                                type="button"
                                wire:click="bukaRiwayat('servis', {{ $selectedTiket->id }})"
                                class="text-xs font-bold text-up-primary bg-up-primary/10 border border-up-primary/25 hover:bg-up-primary/20 px-2.5 py-1 rounded-full cursor-pointer inline-flex items-center gap-1"
                                title="Lihat Riwayat & Log Mutasi Lengkap"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>Audit Log</span>
                            </button>
                        @endcan
                        @if(in_array($selectedTiket->status, ['dikerjakan', 'qc']))
                            <button
                                type="button"
                                wire:click="openProgressModal({{ $selectedTiket->id }})"
                                class="text-xs font-bold text-up-primary-fg bg-up-primary hover:bg-up-primary-dark px-3 py-1 rounded-full cursor-pointer inline-flex items-center gap-1 shadow-sm active:scale-95 transition-colors"
                                title="Catat catatan / foto progres pengerjaan untuk konsumen"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                                <span>+ Update Progres</span>
                            </button>
                        @endif
                    </div>
                    <button type="button" wire:click="$set('selectedTiketId', null)" class="min-w-[44px] min-h-[44px] sm:min-w-[32px] sm:min-h-[32px] text-up-text-muted hover:text-up-text cursor-pointer p-1 rounded-lg hover:bg-up-bg-hover flex items-center justify-center transition-colors" aria-label="Tutup Detail Tiket">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="overflow-y-auto pr-1 flex-1 space-y-5">
                    {{-- Banner & Workflow Estimasi Ditolak --}}
                    @if($selectedTiket->status === 'ditolak')
                        <div class="p-4 rounded-2xl bg-rose-500/10 border border-rose-500/30 space-y-3">
                            <div>
                                <h4 class="text-sm font-bold text-rose-600 dark:text-rose-400">Estimasi Servis Ditolak oleh Pelanggan</h4>
                                <p class="text-xs text-up-text-secondary mt-1">
                                    Alasan: <span class="font-semibold text-up-text">{{ $selectedTiket->alasan_ditolak ?? 'Pelanggan belum menyetujui biaya / rincian estimasi' }}</span>
                                </p>
                                <p class="text-xs text-up-text-muted mt-0.5">
                                    Pilih tindak lanjut: Ajukan revisi estimasi alternatif (kembali ke diagnosa), atau batalkan servis dan serahkan unit kembali ke pemilik.
                                </p>
                            </div>
                            <div class="flex items-center gap-2 pt-2 border-t border-rose-500/20 flex-wrap">
                                <button
                                    type="button"
                                    wire:click="revisiEstimasiDitolak({{ $selectedTiket->id }})"
                                    class="min-h-[38px] px-3.5 py-1.5 rounded-xl bg-up-primary hover:bg-up-primary-dark text-up-primary-fg text-xs font-bold flex items-center gap-1.5 cursor-pointer shadow-sm transition-colors active:scale-95"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    <span>Revisi Estimasi (Diagnosa Ulang)</span>
                                </button>
                                <button
                                    type="button"
                                    wire:click="openBatalReturModal({{ $selectedTiket->id }})"
                                    class="min-h-[38px] px-3.5 py-1.5 rounded-xl bg-rose-500/15 hover:bg-rose-500/25 text-rose-700 dark:text-rose-300 border border-rose-500/30 text-xs font-bold flex items-center gap-1.5 cursor-pointer transition-colors active:scale-95"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 15v-1a4 4 0 00-4-4H8m0 0l3 3m-3-3l3-3m9 14V5a2 2 0 00-2-2H6a2 2 0 00-2 2v16l4-2 4 2 4-2 4 2z"/></svg>
                                    <span>Batalkan Servis &amp; Kembalikan Unit</span>
                                </button>
                            </div>
                        </div>
                    @endif

                    {{-- Foto Galeri --}}
                    @if(count($selectedTiket->foto_unit ?? []) > 0)
                        <div class="flex gap-2 flex-wrap">
                            @foreach($selectedTiket->foto_unit as $f)
                                <img src="{{ $f }}" alt="Foto unit" class="w-24 h-24 object-cover rounded-xl border border-up-border">
                            @endforeach
                        </div>
                    @endif

                    {{-- Info Utama --}}
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                        <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border">
                            <p class="text-xs text-up-text-muted uppercase font-semibold">Jenis HP</p>
                            <p class="text-sm font-bold text-up-text mt-0.5">{{ $selectedTiket->jenis_hp }}</p>
                        </div>
                        <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border">
                            <p class="text-xs text-up-text-muted uppercase font-semibold">Pelanggan</p>
                            <p class="text-sm font-bold text-up-text mt-0.5">{{ $selectedTiket->nama_pelanggan ?? $selectedTiket->pelanggan?->nama ?? 'Guest' }}</p>
                            @php
                                $telpPelanggan = $selectedTiket->telepon_pelanggan ?? $selectedTiket->pelanggan?->telepon;
                            @endphp
                            @if($telpPelanggan)
                                <div class="flex items-center gap-1.5 mt-0.5 flex-wrap">
                                    <span class="text-xs text-up-text-secondary font-mono">{{ $telpPelanggan }}</span>
                                    <a
                                        href="https://wa.me/{{ \App\Support\WhatsAppHelper::formatNomor($telpPelanggan) }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="text-[#16A34A] dark:text-[#25D366] hover:underline text-xs font-bold inline-flex items-center gap-0.5"
                                        title="Buka Chat WhatsApp"
                                    >
                                        <span>WA</span>
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                    </a>
                                </div>
                            @else
                                <p class="text-xs text-up-text-muted">-</p>
                            @endif
                        </div>
                        <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-xs text-up-text-muted uppercase font-semibold">Estimasi</p>
                                @if(in_array($selectedTiket->status, ['diagnosa', 'menunggu_approval', 'ditolak'], true))
                                    <button
                                        type="button"
                                        wire:click="openEstimasiModal({{ $selectedTiket->id }})"
                                        class="text-xs font-bold text-up-primary hover:underline cursor-pointer"
                                    >{{ $selectedTiket->estimasi_biaya ? 'Ubah' : '+ Input' }}</button>
                                @endif
                            </div>
                            <p class="text-sm font-bold font-mono tabular-nums mt-0.5 {{ $selectedTiket->estimasi_biaya ? 'text-emerald-600 dark:text-emerald-400' : 'text-up-text-muted' }}">
                                {{ $selectedTiket->estimasi_biaya ? 'Rp ' . number_format($selectedTiket->estimasi_biaya, 0, ',', '.') : 'Belum ada' }}
                            </p>
                        </div>
                        <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border">
                            <p class="text-xs text-up-text-muted uppercase font-semibold">Jenis Servis</p>
                            <p class="text-sm font-bold text-up-text mt-0.5">{{ $selectedTiket->jenisServis?->nama ?? '-' }}</p>
                        </div>
                        <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border">
                            <p class="text-xs text-up-text-muted uppercase font-semibold">Teknisi</p>
                            <p class="text-sm font-bold text-up-text mt-0.5">{{ $selectedTiket->teknisi?->name ?? 'Belum ditugaskan' }}</p>
                        </div>
                        <div class="p-3 rounded-xl bg-up-bg-muted border border-up-border">
                            <p class="text-xs text-up-text-muted uppercase font-semibold">Diterima</p>
                            <p class="text-sm font-bold font-mono tabular-nums text-up-text mt-0.5">{{ $selectedTiket->tanggal_terima?->format('d/m/Y H:i') ?? '-' }}</p>
                        </div>
                    </div>

                    {{-- Status Pembayaran & Aksi Cepat --}}
                    <div class="p-3.5 rounded-2xl bg-up-bg-muted border border-up-border flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <p class="text-xs text-up-text-muted uppercase font-semibold mb-1">Status Pembayaran</p>
                            <div class="flex items-center gap-2 flex-wrap">
                                @if($selectedTiket->status_pembayaran === 'lunas')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-500/12 text-emerald-700 dark:text-emerald-300 border border-emerald-500/30">
                                        LUNAS
                                    </span>
                                    <span class="text-xs text-up-text-secondary">
                                        {{ $selectedTiket->tanggal_bayar?->format('d/m/Y H:i') }} &bull; {{ strtoupper($selectedTiket->metode_pembayaran ?? '-') }}
                                        @if($selectedTiket->no_jurnal_bayar)
                                            <span class="font-mono text-up-text-muted">({{ $selectedTiket->no_jurnal_bayar }})</span>
                                        @endif
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-500/12 text-rose-700 dark:text-rose-300 border border-rose-500/30">
                                        BELUM BAYAR
                                    </span>
                                @endif
                            </div>
                        </div>
                        <div class="flex items-center gap-2 flex-wrap">
                            @php
                                $telpTiket = $selectedTiket->telepon_pelanggan ?? $selectedTiket->pelanggan?->telepon;
                                $namaTiket = $selectedTiket->nama_pelanggan ?? $selectedTiket->pelanggan?->nama ?? 'Pelanggan';
                                $waTiketLink = null;
                                if ($telpTiket) {
                                    $tokenTiket = $selectedTiket->token_approval ?? '';
                                    if ($selectedTiket->status === 'menunggu_approval' && $selectedTiket->estimasi_biaya) {
                                        $draftWa = \App\Support\WhatsAppHelper::draftEstimasiServis(
                                            $namaTiket,
                                            $selectedTiket->no_tiket,
                                            $selectedTiket->jenis_hp,
                                            (float) $selectedTiket->estimasi_biaya,
                                            $selectedTiket->alasan_estimasi ?? 'Pengerjaan modul',
                                            $tokenTiket
                                        );
                                        $waTiketLink = \App\Support\WhatsAppHelper::buatLink($telpTiket, $draftWa);
                                        $waLabel = 'Kirim Approval WA';
                                    } elseif (in_array($selectedTiket->status, ['selesai', 'diambil'], true)) {
                                        $draftWa = \App\Support\WhatsAppHelper::draftServisSelesai(
                                            $namaTiket,
                                            $selectedTiket->no_tiket,
                                            $selectedTiket->jenis_hp,
                                            (float) ($selectedTiket->biaya_total ?? $selectedTiket->estimasi_biaya ?? 0),
                                            $tokenTiket
                                        );
                                        $waTiketLink = \App\Support\WhatsAppHelper::buatLink($telpTiket, $draftWa);
                                        $waLabel = 'Kirim Kabar Selesai WA';
                                    } elseif ($tokenTiket) {
                                        $draftWa = \App\Support\WhatsAppHelper::draftTerimaServis(
                                            $namaTiket,
                                            $selectedTiket->no_tiket,
                                            $selectedTiket->jenis_hp,
                                            $tokenTiket
                                        );
                                        $waTiketLink = \App\Support\WhatsAppHelper::buatLink($telpTiket, $draftWa);
                                        $waLabel = 'Kirim Nota WA';
                                    }
                                }
                            @endphp

                            @if($waTiketLink)
                                <a
                                    href="{{ $waTiketLink }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="min-h-[38px] px-3.5 py-2 rounded-xl bg-[#25D366] hover:bg-[#20ba59] text-white font-bold text-xs transition-colors active:scale-[0.98] cursor-pointer inline-flex items-center gap-1.5 shadow-sm no-underline"
                                    title="Kirim notifikasi via WhatsApp langsung"
                                >
                                    <svg class="w-3.5 h-3.5 fill-current shrink-0" viewBox="0 0 24 24" aria-hidden="true"><path d="M12.032 2c-5.514 0-9.998 4.486-10 10.002 0 1.762.46 3.481 1.335 4.997L2 22l5.126-1.344A9.96 9.96 0 0012.032 22h.004c5.514 0 9.998-4.486 10-10.002A9.93 9.93 0 0019.106 4.93 9.934 9.934 0 0012.032 2zm5.828 14.212c-.245.69-1.425 1.318-1.976 1.402-.503.076-1.139.108-1.838-.116-.424-.135-.968-.315-1.664-.615-2.927-1.264-4.839-4.212-4.985-4.407-.146-.195-1.19-1.584-1.19-3.021 0-1.438.753-2.144 1.02-2.437.268-.292.584-.365.778-.365.195 0 .389.002.56.01.18.009.421-.068.659.503.245.588.831 2.025.904 2.172.073.146.122.317.024.512-.097.195-.146.317-.292.487-.146.17-.307.381-.438.512-.146.146-.299.305-.128.598.17.292.758 1.251 1.628 2.026 1.118.997 2.061 1.306 2.353 1.452.292.146.462.122.633-.073.17-.195.73-.852.925-1.144.195-.292.39-.244.657-.146.268.097 1.703.803 1.995.95.292.146.487.219.56.341.073.121.073.706-.172 1.396z"/></svg>
                                    <span>{{ $waLabel ?? 'Kirim WA' }}</span>
                                </a>
                            @endif

                            <button
                                type="button"
                                wire:click="bukaStrukServis({{ $selectedTiket->id }})"
                                class="min-h-[38px] px-3.5 py-2 rounded-xl {{ $selectedTiket->status_pembayaran === 'lunas' ? 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-300 border-emerald-500/30 hover:bg-emerald-500/20' : 'bg-up-bg-surface text-up-text border-up-border hover:bg-up-bg-hover' }} border font-bold text-xs transition-colors active:scale-[0.98] cursor-pointer inline-flex items-center gap-1.5"
                                title="{{ $selectedTiket->status_pembayaran === 'lunas' ? 'Cetak Kwitansi Pelunasan Servis' : 'Cetak SPK / Tanda Terima Estimasi' }}"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                <span>{{ $selectedTiket->status_pembayaran === 'lunas' ? 'Cetak Kwitansi' : 'Cetak SPK' }}</span>
                            </button>

                            @if($selectedTiket->status_pembayaran !== 'lunas' && in_array($selectedTiket->status, ['selesai', 'diambil'], true))
                                @canany(['pos.view', 'pos.view-own', 'pos.create'])
                                    <a
                                        href="/app/pos?bayar_servis_id={{ $selectedTiket->id }}"
                                        class="min-h-[38px] px-4 py-2 rounded-xl bg-up-primary hover:bg-up-primary-dark text-up-primary-fg font-bold text-xs transition-colors active:scale-[0.98] cursor-pointer inline-flex items-center gap-1.5 shadow-sm no-underline"
                                    >
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                        <span>Bayar di Kasir POS</span>
                                    </a>
                                @endcanany
                                @if($selectedTiket->sumber === 'online')
                                    <button
                                        type="button"
                                        wire:click="openBayarModal({{ $selectedTiket->id }})"
                                        class="min-h-[38px] px-3 py-2 rounded-xl bg-up-bg-surface hover:bg-up-bg-hover text-up-text-secondary font-semibold text-xs border border-up-border cursor-pointer"
                                        title="Konfirmasi Pembayaran Online (Non-Tunai / Marketplace)"
                                    >
                                        Bayar Online
                                    </button>
                                @endif
                            @endif
                        </div>
                    </div>

                    {{-- Kunci Gadget --}}
                    <div class="p-3.5 rounded-2xl bg-up-bg-muted border border-up-border">
                        <div class="flex items-center justify-between gap-2 mb-1.5">
                            <p class="text-xs text-up-text-muted uppercase font-semibold">Kunci Gadget</p>
                            @if($selectedTiket->kunci_terenkripsi)
                                <button
                                    type="button"
                                    wire:click="toggleKunciGadget"
                                    class="text-xs font-bold {{ $bukaKunciGadget ? 'text-rose-600 dark:text-rose-400' : 'text-up-primary' }} hover:underline cursor-pointer"
                                >{{ $bukaKunciGadget ? 'Sembunyikan' : 'Tampilkan' }}</button>
                            @endif
                        </div>
                        @php
                            $labelTipeKunci = match ($selectedTiket->tipe_kunci) {
                                'pola' => 'Pola',
                                'pin' => 'PIN (4-6 digit)',
                                'password' => 'Password',
                                'tidak_ada' => 'Tidak ada / default',
                                default => null,
                            };
                        @endphp
                        @if($labelTipeKunci)
                            <p class="text-sm font-bold text-up-text">{{ $labelTipeKunci }}</p>
                        @endif
                        @if($selectedTiket->kunci_terenkripsi)
                            <p class="text-sm font-mono {{ $bukaKunciGadget ? 'text-amber-600 dark:text-amber-400 font-bold' : 'text-up-text-muted tracking-[0.3em]' }}">
                                {{ $bukaKunciGadget ? $selectedTiket->kunci_terenkripsi : '••••••••' }}
                            </p>

                            @if($bukaKunciGadget && $selectedTiket->tipe_kunci === 'pola')
                                @php
                                    $terjemahan = $selectedTiket->terjemahan_pola;
                                    $polaRaw = explode('-', str_replace(' ', '', (string) $selectedTiket->kunci_terenkripsi));
                                    $polaOrder = [];
                                    foreach ($polaRaw as $urutan => $titik) {
                                        $t = (int) $titik;
                                        if ($t >= 1 && $t <= 9 && !isset($polaOrder[$t])) {
                                            $polaOrder[$t] = $urutan + 1;
                                        }
                                    }
                                    $coords = [
                                        1 => [50, 50],   2 => [150, 50],  3 => [250, 50],
                                        4 => [50, 150],  5 => [150, 150], 6 => [250, 150],
                                        7 => [50, 250],  8 => [150, 250], 9 => [250, 250],
                                    ];
                                    $polylinePts = [];
                                    foreach ($polaRaw as $titik) {
                                        $t = (int) $titik;
                                        if (isset($coords[$t])) {
                                            $polylinePts[] = $coords[$t][0] . ',' . $coords[$t][1];
                                        }
                                    }
                                    $polyString = implode(' ', $polylinePts);
                                @endphp
                                <div class="mt-3 p-3.5 rounded-2xl bg-up-bg-surface border border-up-border space-y-3">
                                    <p class="text-xs text-up-text-muted font-bold uppercase tracking-wider">Visual Pola (Urutan Sentuh):</p>

                                    <div class="flex flex-col sm:flex-row gap-4 items-center">
                                        <div class="w-48 h-48 rounded-2xl bg-slate-950 border-2 border-up-primary/40 shadow-md p-2 flex-shrink-0">
                                            <svg viewBox="0 0 300 300" class="w-full h-full">
                                                <line x1="50" y1="50" x2="250" y2="50" stroke="rgba(255, 255, 255, 0.15)" stroke-dasharray="4,4" />
                                                <line x1="50" y1="150" x2="250" y2="150" stroke="rgba(255, 255, 255, 0.15)" stroke-dasharray="4,4" />
                                                <line x1="50" y1="250" x2="250" y2="250" stroke="rgba(255, 255, 255, 0.15)" stroke-dasharray="4,4" />
                                                <line x1="50" y1="50" x2="50" y2="250" stroke="rgba(255, 255, 255, 0.15)" stroke-dasharray="4,4" />
                                                <line x1="150" y1="50" x2="150" y2="250" stroke="rgba(255, 255, 255, 0.15)" stroke-dasharray="4,4" />
                                                <line x1="250" y1="50" x2="250" y2="250" stroke="rgba(255, 255, 255, 0.15)" stroke-dasharray="4,4" />

                                                @if(!empty($polyString))
                                                    <polyline
                                                        points="{{ $polyString }}"
                                                        fill="none"
                                                        stroke="#6366F1"
                                                        stroke-width="7"
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                    />
                                                @endif
                                                @for($i = 1; $i <= 9; $i++)
                                                    @php
                                                        $cx = $coords[$i][0];
                                                        $cy = $coords[$i][1];
                                                        $order = $polaOrder[$i] ?? null;
                                                    @endphp
                                                    <g transform="translate({{ $cx }}, {{ $cy }})">
                                                        <circle
                                                            r="24"
                                                            fill="{{ $order !== null ? 'rgba(99, 102, 241, 0.30)' : 'rgba(255, 255, 255, 0.08)' }}"
                                                            stroke="{{ $order !== null ? '#6366F1' : 'rgba(255, 255, 255, 0.3)' }}"
                                                            stroke-width="2.5"
                                                        />
                                                        <circle
                                                            r="10"
                                                            fill="{{ $order !== null ? '#FFFFFF' : 'rgba(255, 255, 255, 0.7)' }}"
                                                            stroke="{{ $order !== null ? '#4F46E5' : 'none' }}"
                                                            stroke-width="2"
                                                        />
                                                        @if($order !== null)
                                                            <g transform="translate(14, -14)">
                                                                <circle r="11" fill="#EA580C" stroke="#FFFFFF" stroke-width="1.5" />
                                                                <text text-anchor="middle" dy="4" fill="#FFFFFF" font-size="11" font-weight="bold">{{ $order }}</text>
                                                            </g>
                                                        @else
                                                            <text text-anchor="middle" dy="4" fill="rgba(255, 255, 255, 0.5)" font-size="11" font-weight="bold">{{ $i }}</text>
                                                        @endif
                                                    </g>
                                                @endfor
                                            </svg>
                                        </div>

                                        <div class="flex-1 w-full divide-y divide-up-border-subtle">
                                            <div class="py-2 first:pt-0">
                                                <span class="text-xs font-bold text-up-text-muted uppercase tracking-wider">Urutan Nomor Titik</span>
                                                <p class="text-xs font-mono font-bold text-up-primary mt-0.5">{{ $terjemahan['urutan'] ?? $selectedTiket->kunci_terenkripsi }}</p>
                                            </div>
                                            <div class="py-2">
                                                <span class="text-xs font-bold text-up-text-muted uppercase tracking-wider">Alur Posisi</span>
                                                <p class="text-xs font-medium text-up-text mt-0.5 leading-snug">{{ $terjemahan['posisi'] ?? '-' }}</p>
                                            </div>
                                            <div class="py-2 last:pb-0">
                                                <span class="text-xs font-bold text-up-text-muted uppercase tracking-wider">Arah Gerak</span>
                                                <p class="text-xs font-semibold text-emerald-600 dark:text-emerald-400 mt-0.5 leading-snug">{{ $terjemahan['arah'] ?? '-' }}</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        @elseif($labelTipeKunci)
                            <p class="text-sm text-up-text-muted">Tidak ada nilai kunci yang tersimpan</p>
                        @endif
                        <p class="text-xs text-up-text-muted mt-1.5">Data sensitif &mdash; hanya untuk keperluan servis di konter, jangan dibagikan ke pelanggan.</p>
                    </div>

                    {{-- Keluhan --}}
                    <div class="p-3.5 rounded-2xl bg-up-bg-muted border border-up-border">
                        <p class="text-xs text-up-text-muted uppercase font-semibold mb-1">Keluhan</p>
                        <p class="text-sm text-up-text">{{ $selectedTiket->keluhan }}</p>
                        @if($selectedTiket->alasan_estimasi)
                            <p class="text-xs text-amber-700 dark:text-amber-300 mt-2 pt-2 border-t border-up-border-subtle">Rincian estimasi: {{ $selectedTiket->alasan_estimasi }}</p>
                        @endif
                    </div>

                    {{-- Kondisi Fisik --}}
                    <div class="p-3.5 rounded-2xl bg-up-bg-muted border border-up-border">
                        <p class="text-xs text-up-text-muted uppercase font-semibold mb-1.5">Kondisi Fisik (catatan saat terima unit)</p>
                        @if(count($selectedTiket->kondisi_fisik ?? []) > 0)
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($selectedTiket->kondisi_fisik as $k)
                                    <span class="text-xs font-semibold text-amber-700 dark:text-amber-300 bg-amber-500/12 border border-amber-500/30 px-2.5 py-0.5 rounded-full">{{ $k }}</span>
                                @endforeach
                            </div>
                            <p class="text-xs text-up-text-muted mt-1.5">Chip = bagian yang bermasalah saat unit diterima.</p>
                        @else
                            <p class="text-xs text-up-text-muted">Belum ada catatan kondisi fisik.</p>
                        @endif
                    </div>

                    {{-- Sparepart Terpakai --}}
                    @if($selectedTiket->spareparts->count() > 0)
                        <div class="p-3.5 rounded-2xl bg-up-bg-muted border border-up-border">
                            <p class="text-xs text-up-text-muted uppercase font-semibold mb-2">Sparepart Terpakai</p>
                            <div class="divide-y divide-up-border-subtle">
                                @foreach($selectedTiket->spareparts as $sp)
                                    <div class="flex justify-between py-1.5 text-xs gap-2">
                                        <span class="text-up-text">{{ $sp->produk?->nama }} &times; {{ $sp->jumlah }}</span>
                                        <span class="font-bold font-mono tabular-nums text-up-text shrink-0">Rp {{ number_format($sp->harga_satuan * $sp->jumlah, 0, ',', '.') }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Rincian Estimasi Biaya Konsumen --}}
                    @if($selectedTiket->estimasiItems && $selectedTiket->estimasiItems->count() > 0)
                        <div class="p-3.5 rounded-2xl bg-up-bg-muted border border-up-border">
                            <div class="flex items-center justify-between mb-2">
                                <p class="text-xs text-up-text-muted uppercase font-semibold">Rincian Estimasi Biaya ({{ $selectedTiket->estimasiItems->count() }} item)</p>
                                @if(in_array($selectedTiket->status, ['diagnosa', 'menunggu_approval', 'ditolak'], true))
                                    <button type="button" wire:click="openEstimasiModal({{ $selectedTiket->id }})" class="text-xs font-bold text-up-primary hover:underline cursor-pointer">Edit Rincian</button>
                                @endif
                            </div>
                            <div class="divide-y divide-up-border-subtle">
                                @foreach($selectedTiket->estimasiItems as $it)
                                    <div class="flex justify-between py-1.5 text-xs gap-2">
                                        <span class="text-up-text">
                                            <span class="text-xs font-bold {{ $it->tipe === 'part' ? 'text-amber-700 dark:text-amber-300 bg-amber-500/12' : 'text-emerald-700 dark:text-emerald-300 bg-emerald-500/12' }} px-2 py-0.5 rounded-full mr-1.5">
                                                {{ strtoupper($it->tipe) }}
                                            </span>
                                            {{ $it->nama_item }} &times; {{ $it->qty }}
                                        </span>
                                        <span class="font-bold font-mono tabular-nums text-up-text shrink-0">Rp {{ number_format($it->subtotal ?: ($it->harga * $it->qty), 0, ',', '.') }}</span>
                                    </div>
                                @endforeach
                            </div>
                            <div class="pt-2 mt-2 border-t border-up-border flex justify-between text-xs font-bold">
                                <span class="text-up-text-secondary">Total Estimasi:</span>
                                <span class="font-mono tabular-nums text-emerald-600 dark:text-emerald-400">Rp {{ number_format($selectedTiket->estimasi_biaya ?? 0, 0, ',', '.') }}</span>
                            </div>
                        </div>
                    @endif

                    {{-- Perubahan Lingkup --}}
                    @php
                        $perluApprovalUlang = (bool) $selectedTiket->revisi_lingkup_pending;
                        $itemDiluarEstimasi = $selectedTiket->getItemDiluarEstimasi();
                    @endphp
                    @if($perluApprovalUlang || $itemDiluarEstimasi !== [])
                        <div class="p-3.5 rounded-2xl {{ $perluApprovalUlang ? 'bg-amber-500/10 border border-amber-500/30' : 'bg-emerald-500/10 border border-emerald-500/30' }}">
                            <div class="flex items-center justify-between gap-2 mb-2 flex-wrap">
                                <p class="text-xs uppercase font-bold {{ $perluApprovalUlang ? 'text-amber-700 dark:text-amber-300' : 'text-emerald-700 dark:text-emerald-300' }}">
                                    Perubahan lingkup &mdash; {{ $perluApprovalUlang ? 'menunggu persetujuan pelanggan' : 'sudah disetujui' }}
                                </p>
                                @if($perluApprovalUlang && $selectedTiket->token_approval)
                                    <a href="{{ url('/tracking/'.$selectedTiket->token_approval) }}" target="_blank" class="text-xs font-bold text-up-primary hover:underline">
                                        Buka link persetujuan
                                    </a>
                                @endif
                            </div>
                            <div class="space-y-1.5">
                                @foreach($itemDiluarEstimasi as $pl)
                                    <div class="flex justify-between text-xs gap-2">
                                        <span class="text-up-text">
                                            {{ $pl['nama'] }}
                                            <span class="text-xs font-bold {{ $pl['jenis'] === 'berkurang' ? 'text-rose-600 dark:text-rose-400' : ($pl['jenis'] === 'ubah' ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400') }}">
                                                {{ strtoupper($pl['jenis']) }}
                                            </span>
                                        </span>
                                        <span class="font-bold font-mono tabular-nums {{ $perluApprovalUlang ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                                            {{ $pl['jenis'] === 'berkurang' ? '-' : '+' }}Rp {{ number_format($pl['subtotal'], 0, ',', '.') }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                            @if($perluApprovalUlang)
                                <p class="text-xs text-up-text-secondary mt-2">Tiket tidak dapat diselesaikan/ditagih sebelum pelanggan menyetujui.</p>
                            @endif
                        </div>
                    @endif

                    @if($selectedTiket->stok_estimasi_catatan)
                        <div class="p-3.5 rounded-2xl bg-rose-500/10 border border-rose-500/30">
                            <p class="text-xs text-rose-600 dark:text-rose-400 uppercase font-semibold mb-1">Penyesuaian stok perlu ditindaklanjuti</p>
                            <p class="text-xs text-up-text">{{ $selectedTiket->stok_estimasi_catatan }}</p>
                        </div>
                    @endif

                    {{-- Komplain pasca-servis & garansi --}}
                    @if($selectedTiket->sumber === 'komplain')
                        <div class="p-3.5 rounded-2xl bg-amber-500/10 border border-amber-500/30 space-y-2">
                            <p class="text-xs uppercase font-bold text-amber-700 dark:text-amber-300">
                                Komplain pasca-servis &mdash; {{ $selectedTiket->garansi_berlaku ? 'garansi berlaku' : 'di luar garansi' }}
                            </p>

                            @if($selectedTiket->tiketLama)
                                <p class="text-xs text-up-text-secondary">Tiket asal: <span class="font-mono font-semibold text-up-text">{{ $selectedTiket->tiketLama->no_tiket }}</span></p>
                            @endif

                            @if($selectedTiket->komplain_gratis)
                                <p class="text-xs text-up-text-secondary">
                                    Perbaikan gratis: {{ $selectedTiket->komplain_gratis_approved_at ? 'DISETUJUI regulator' : 'menunggu persetujuan regulator' }}
                                </p>

                                @if(! $selectedTiket->komplain_gratis_approved_at)
                                    <div class="flex flex-wrap gap-2">
                                        @can('servis.create')
                                            <button type="button" wire:click="ajukanGratis" class="px-3 py-1.5 rounded-lg bg-up-primary text-up-primary-fg font-bold text-xs cursor-pointer">Ajukan Gratis</button>
                                        @endcan
                                        @can('servis.override-status')
                                            <button type="button" wire:click="setujuiGratis" class="px-3 py-1.5 rounded-lg bg-up-mint text-ink-950 font-bold text-xs cursor-pointer">Setujui (Regulator)</button>
                                        @endcan
                                    </div>
                                @endif
                            @endif

                            @if($selectedTiket->batas_waktu_menit)
                                <p class="text-xs text-up-text-secondary">SLA komplain: <span class="font-mono font-semibold">{{ $selectedTiket->batas_waktu_menit }} menit</span></p>
                            @endif

                            @if(! $selectedTiket->komplain_gratis)
                                @if($selectedTiket->goodwill_approved_at)
                                    <p class="text-xs text-emerald-600 dark:text-emerald-400 font-semibold font-mono tabular-nums">Goodwill disetujui: Rp {{ number_format((float) $selectedTiket->goodwill_amount, 0, ',', '.') }}</p>
                                @elseif($selectedTiket->goodwill_proposed_at)
                                    <p class="text-xs text-amber-700 dark:text-amber-300 font-mono tabular-nums">Goodwill diusulkan: Rp {{ number_format((float) $selectedTiket->goodwill_amount, 0, ',', '.') }} &mdash; menunggu regulator</p>
                                @endif

                                <div class="flex flex-wrap gap-2">
                                    @can('servis.create')
                                        <button type="button" wire:click="openGoodwillModal({{ $selectedTiket->id }})" class="px-3 py-1.5 rounded-lg bg-up-primary text-up-primary-fg font-bold text-xs cursor-pointer">Ajukan Goodwill</button>
                                    @endcan
                                    @can('servis.override-status')
                                        @if($selectedTiket->goodwill_proposed_at && ! $selectedTiket->goodwill_approved_at)
                                            <button type="button" wire:click="setujuiGoodwill" class="px-3 py-1.5 rounded-lg bg-up-mint text-ink-950 font-bold text-xs cursor-pointer">Setujui Goodwill</button>
                                        @endif
                                    @endcan
                                </div>
                            @endif
                        </div>
                    @endif

                    {{-- Status SLA & Batas Waktu Pengerjaan Teknisi --}}
                    @if($selectedTiket->batas_waktu_menit || $selectedTiket->pengerjaan_mulai_at)
                        @php $isTiketOverdue = $selectedTiket->pengerjaan_deadline_at && now()->greaterThan($selectedTiket->pengerjaan_deadline_at) && in_array($selectedTiket->status, ['dikerjakan', 'qc']); @endphp
                        <div class="p-3.5 rounded-2xl {{ $isTiketOverdue ? 'bg-rose-500/10 border border-rose-500/30' : 'bg-up-primary/10 border border-up-primary/25' }}">
                            <div class="flex items-center justify-between gap-2 mb-2 flex-wrap">
                                <span class="text-xs font-bold uppercase tracking-wider {{ $isTiketOverdue ? 'text-rose-600 dark:text-rose-400' : 'text-up-primary' }}">
                                    KPI &amp; Batas Waktu Pengerjaan Teknisi (SLA)
                                </span>
                                @if(in_array($selectedTiket->status, ['dikerjakan', 'qc']))
                                    <button
                                        type="button"
                                        wire:click="openProgressModal({{ $selectedTiket->id }})"
                                        class="px-3 py-1 rounded-lg bg-up-primary hover:bg-up-primary-dark text-up-primary-fg font-bold text-xs shadow-sm cursor-pointer transition-colors"
                                    >
                                        + Unggah Progress &amp; Foto
                                    </button>
                                @endif
                            </div>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs">
                                <div>
                                    <span class="text-xs text-up-text-muted block">SLA Maksimal:</span>
                                    <span class="font-bold font-mono text-up-text">{{ $selectedTiket->batas_waktu_menit ?? '-' }} Menit</span>
                                </div>
                                <div>
                                    <span class="text-xs text-up-text-muted block">Mulai Pengerjaan:</span>
                                    <span class="font-medium font-mono text-up-text-secondary">{{ $selectedTiket->pengerjaan_mulai_at?->format('d/m/Y H:i') ?? '-' }}</span>
                                </div>
                                <div>
                                    <span class="text-xs text-up-text-muted block">Target Deadline:</span>
                                    <span class="font-medium font-mono {{ $isTiketOverdue ? 'text-rose-600 dark:text-rose-400 font-bold' : 'text-up-text-secondary' }}">
                                        {{ $selectedTiket->pengerjaan_deadline_at?->format('d/m/Y H:i') ?? '-' }}
                                    </span>
                                </div>
                                <div>
                                    <span class="text-xs text-up-text-muted block">SLA KPI Status:</span>
                                    <span class="font-bold {{ $selectedTiket->status_sla_kpi === 'on_time' ? 'text-emerald-600 dark:text-emerald-400' : ($selectedTiket->status_sla_kpi === 'overdue' ? 'text-rose-600 dark:text-rose-400' : 'text-up-text-secondary') }}">
                                        {{ match($selectedTiket->status_sla_kpi) {
                                            'on_time' => 'Tepat Waktu (On-Time)',
                                            'overdue' => 'Terlambat (Overdue)',
                                            'cancelled_overdue' => 'Auto-Cancelled Overdue',
                                            default => (in_array($selectedTiket->status, ['dikerjakan', 'qc']) ? 'Sedang Berjalan' : '-')
                                        } }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    @endif

                    {{-- Progres Pengerjaan Teknisi --}}
                    @php
                        $kanbanPct = match ($selectedTiket->status) {
                            'diajukan_online' => 5,
                            'diterima' => 15,
                            'diagnosa' => 30,
                            'menunggu_approval', 'ditolak' => 40,
                            'disetujui' => 50,
                            'dikerjakan' => 70,
                            'qc' => 85,
                            'selesai' => 95,
                            'diambil', 'batal' => 100,
                            default => 10,
                        };
                        $logPct = (int) ($selectedTiket->progressList->first()?->persentase ?? 0);
                        $currentProgressPct = max($kanbanPct, $logPct);
                        $tahapanTeks = match ($selectedTiket->status) {
                            'diajukan_online' => 'Booking Online Masuk',
                            'diterima' => 'Unit Diterima di Gerai',
                            'diagnosa' => 'Pemeriksaan / Diagnosa Unit',
                            'menunggu_approval' => 'Menunggu Persetujuan Estimasi',
                            'ditolak' => 'Estimasi Ditolak',
                            'disetujui' => 'Estimasi Disetujui',
                            'dikerjakan' => 'Sedang Dikerjakan Teknisi',
                            'qc' => 'Tahap Quality Control (QC)',
                            'selesai' => 'Perbaikan Selesai',
                            'diambil' => 'Unit Telah Diambil',
                            'batal' => 'Dibatalkan',
                            default => ucfirst($selectedTiket->status),
                        };
                    @endphp
                    <div class="p-3.5 rounded-2xl bg-up-bg-muted border border-up-border space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <span class="text-xs text-up-text-muted uppercase font-bold tracking-wider block">Progres Alur Pengerjaan Servis</span>
                                <span class="text-xs font-semibold text-up-text mt-0.5 block">{{ $tahapanTeks }}</span>
                            </div>
                            <span class="text-xs font-bold font-mono tabular-nums text-emerald-600 dark:text-emerald-400">
                                {{ $currentProgressPct }}% Selesai
                            </span>
                        </div>
                        <div class="w-full bg-up-bg-surface rounded-full h-2 overflow-hidden border border-up-border">
                            <div class="bg-up-primary h-2 rounded-full transition-[width] duration-300" style="width: {{ $currentProgressPct }}%"></div>
                        </div>

                        <div class="grid grid-cols-4 sm:grid-cols-7 gap-1 pt-1 text-xs text-center font-medium">
                            <div class="p-1 rounded {{ $currentProgressPct >= 15 ? 'bg-up-primary/15 text-up-primary font-bold' : 'text-up-text-muted' }}">1. Terima</div>
                            <div class="p-1 rounded {{ $currentProgressPct >= 30 ? 'bg-up-primary/15 text-up-primary font-bold' : 'text-up-text-muted' }}">2. Diagnosa</div>
                            <div class="p-1 rounded {{ $currentProgressPct >= 50 ? 'bg-up-primary/15 text-up-primary font-bold' : 'text-up-text-muted' }}">3. Setuju</div>
                            <div class="p-1 rounded {{ $currentProgressPct >= 70 ? 'bg-up-primary/15 text-up-primary font-bold' : 'text-up-text-muted' }}">4. Kerja</div>
                            <div class="p-1 rounded {{ $currentProgressPct >= 85 ? 'bg-up-primary/15 text-up-primary font-bold' : 'text-up-text-muted' }}">5. QC</div>
                            <div class="p-1 rounded {{ $currentProgressPct >= 95 ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 font-bold' : 'text-up-text-muted' }}">6. Selesai</div>
                            <div class="p-1 rounded {{ $currentProgressPct >= 100 ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 font-bold' : 'text-up-text-muted' }}">7. Diambil</div>
                        </div>

                        @if($selectedTiket->progressList->count() > 0)
                            <div class="pt-2 border-t border-up-border space-y-2 mt-2 max-h-48 overflow-y-auto pr-1">
                                <span class="text-xs text-up-text-muted font-bold uppercase">Catatan &amp; Dokumentasi Foto Teknisi</span>
                                @foreach($selectedTiket->progressList as $pr)
                                    <div class="p-2.5 rounded-xl bg-up-bg-surface border border-up-border space-y-1.5 text-xs">
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-2 min-w-0">
                                                <span class="px-2 py-0.5 rounded text-xs font-bold font-mono bg-up-primary/15 text-up-primary shrink-0">
                                                    {{ $pr->persentase }}%
                                                </span>
                                                <strong class="text-up-text truncate">{{ $pr->judul }}</strong>
                                                @if($pr->tampilkan_ke_konsumen)
                                                    <span class="text-xs text-emerald-600 dark:text-emerald-400 bg-emerald-500/12 px-1.5 py-0.5 rounded shrink-0">Publik</span>
                                                @endif
                                            </div>
                                            <span class="text-xs text-up-text-muted font-mono tabular-nums shrink-0">{{ $pr->created_at->format('d/m H:i') }}</span>
                                        </div>
                                        @if($pr->deskripsi)
                                            <p class="text-xs text-up-text-secondary">{{ $pr->deskripsi }}</p>
                                        @endif
                                        @if(!empty($pr->foto))
                                            <div class="flex flex-wrap gap-1.5 pt-1">
                                                @foreach($pr->getFotoUrls() as $ft)
                                                    <a href="{{ $ft }}" target="_blank" class="w-14 h-14 rounded-lg overflow-hidden border border-up-border block hover:opacity-80">
                                                        <img src="{{ $ft }}" alt="Foto Progress" class="w-full h-full object-cover">
                                                    </a>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    {{-- Item Pekerjaan Teknisi (part/jasa) --}}
                    @php
                        $activeItems = $selectedTiket->items->whereNull('dibatalkan_at');
                        $canceledItems = $selectedTiket->items->whereNotNull('dibatalkan_at');
                        $totalBiayaPekerjaan = $activeItems->sum(fn ($i) => (float) $i->harga * (int) $i->qty);
                    @endphp
                    @if($selectedTiket->items->count() > 0)
                        <div class="p-3.5 rounded-2xl bg-up-bg-muted border border-up-border space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-xs text-up-text-muted font-bold uppercase tracking-wider">Item Pekerjaan &amp; Suku Cadang Terpasang ({{ $activeItems->count() }})</p>
                                <span class="text-xs font-bold font-mono tabular-nums text-emerald-600 dark:text-emerald-400">Total: Rp {{ number_format($totalBiayaPekerjaan, 0, ',', '.') }}</span>
                            </div>
                            <div class="space-y-1.5">
                                @foreach($activeItems as $it)
                                    <div class="flex items-center justify-between gap-2 text-xs p-2.5 rounded-xl bg-up-bg-surface border border-up-border">
                                        <div class="flex items-center gap-2 min-w-0">
                                            <span class="text-xs font-bold {{ $it->tipe === 'part' ? 'text-amber-700 dark:text-amber-300 bg-amber-500/12' : 'text-emerald-700 dark:text-emerald-300 bg-emerald-500/12' }} px-2 py-0.5 rounded-full flex-shrink-0">
                                                {{ strtoupper($it->tipe) }}
                                            </span>
                                            <span class="text-up-text truncate font-medium">{{ $it->nama_item }}</span>
                                            <span class="text-up-text-muted font-mono text-xs tabular-nums shrink-0">
                                                ({{ $it->qty }} &times; Rp {{ number_format($it->harga, 0, ',', '.') }})
                                            </span>
                                        </div>
                                        <div class="flex items-center gap-3 flex-shrink-0">
                                            <span class="font-bold font-mono text-up-text tabular-nums">Rp {{ number_format($it->harga * $it->qty, 0, ',', '.') }}</span>
                                            @if(in_array($selectedTiket->status, ['disetujui', 'dikerjakan', 'qc'], true))
                                                <button
                                                    type="button"
                                                    wire:click="bukaModalBatalItem({{ $it->id }})"
                                                    class="text-rose-600 dark:text-rose-400 text-xs px-2.5 py-1 rounded-lg hover:bg-rose-500/10 border border-rose-500/25 font-semibold cursor-pointer transition-colors"
                                                    title="Batalkan item pekerjaan ini"
                                                >
                                                    Batalkan
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach

                                @if($canceledItems->isNotEmpty())
                                    <div class="pt-2 border-t border-up-border space-y-1">
                                        <p class="text-xs text-up-text-muted uppercase font-semibold">Item Dibatalkan ({{ $canceledItems->count() }})</p>
                                        @foreach($canceledItems as $c)
                                            <div class="flex items-center justify-between text-xs text-up-text-muted line-through">
                                                <span>[{{ strtoupper($c->tipe) }}] {{ $c->nama_item }} &times; {{ $c->qty }}</span>
                                                <span class="font-mono tabular-nums">Rp {{ number_format($c->harga * $c->qty, 0, ',', '.') }}</span>
                                            </div>
                                            @if($c->alasan_batal)
                                                <p class="text-xs text-rose-500 -mt-0.5 ml-2">Alasan: {{ $c->alasan_batal }}</p>
                                            @endif
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif

                    {{-- Form input pekerjaan teknisi --}}
                    @if(in_array($selectedTiket->status, ['disetujui', 'dikerjakan', 'qc'], true))
                        <div class="p-3.5 rounded-2xl bg-up-bg-muted border border-up-border space-y-3">
                            <div class="flex items-center justify-between gap-2 flex-wrap">
                                <div>
                                    <h4 class="text-xs font-bold text-up-text">Input Tambahan Jasa / Suku Cadang</h4>
                                    <p class="text-xs text-up-text-muted">Tambahkan jasa perbaikan atau part pengganti selama proses pengerjaan</p>
                                </div>
                                @if($selectedTiket->estimasiItems->count() > 0)
                                    <button
                                        type="button"
                                        wire:click="importEstimasiKePekerjaan"
                                        class="px-3 py-1.5 rounded-xl bg-up-bg-surface hover:bg-up-bg-hover text-up-primary border border-up-primary/30 text-xs font-bold cursor-pointer transition-colors"
                                        title="Muat rincian dari estimasi yang disetujui"
                                    >
                                        Impor dari Estimasi
                                    </button>
                                @endif
                            </div>

                            @foreach($pekerjaanItems as $idx => $row)
                                <div class="p-2.5 rounded-xl bg-up-bg-surface border border-up-border space-y-2">
                                    <div class="grid grid-cols-12 gap-2 items-center">
                                        <div class="col-span-3 sm:col-span-2">
                                            <select wire:model.live="pekerjaanItems.{{ $idx }}.tipe" class="ui-input-native w-full px-2 py-1.5 rounded-lg bg-up-bg-input border border-up-border text-base sm:text-xs font-semibold text-up-text">
                                                <option value="jasa">Jasa</option>
                                                <option value="part">Part</option>
                                            </select>
                                        </div>

                                        @if(($row['tipe'] ?? 'jasa') === 'jasa')
                                            <div class="col-span-9 sm:col-span-5 flex gap-1.5">
                                                @if($jenisServisList->isNotEmpty())
                                                    <select
                                                        wire:change="pilihJenisServisPekerjaan({{ $idx }}, $event.target.value)"
                                                        class="ui-input-native w-1/3 px-2 py-1.5 rounded-lg bg-up-bg-input border border-up-border text-base sm:text-xs text-up-text"
                                                    >
                                                        <option value="">Template...</option>
                                                        @foreach($jenisServisList as $js)
                                                            <option value="{{ $js->id }}">{{ $js->nama }}</option>
                                                        @endforeach
                                                    </select>
                                                @endif
                                                <input
                                                    type="text"
                                                    wire:model="pekerjaanItems.{{ $idx }}.nama_item"
                                                    placeholder="Nama pekerjaan / jasa"
                                                    class="ui-input-native flex-1 px-2.5 py-1.5 rounded-lg bg-up-bg-input border border-up-border text-base sm:text-xs font-medium text-up-text"
                                                />
                                            </div>
                                        @else
                                            <div class="col-span-9 sm:col-span-5 flex gap-1.5">
                                                <div class="flex-1 relative">
                                                    <input
                                                        type="text"
                                                        wire:model="pekerjaanItems.{{ $idx }}.produk_nama"
                                                        wire:click="bukaPencarianProduk({{ $idx }}, 'servis_pekerjaan')"
                                                        class="ui-input-native w-full px-2.5 py-1.5 pr-8 rounded-lg bg-up-bg-input border border-up-border text-base sm:text-xs font-medium text-up-text cursor-pointer"
                                                        placeholder="Pilih part / produk..."
                                                        readonly
                                                    />
                                                    @if($row['produk_id'])
                                                        <button type="button" wire:click="resetPekerjaanPartRow({{ $idx }})" class="absolute right-2 top-1/2 -translate-y-1/2 text-up-text-muted hover:text-up-text cursor-pointer" title="Hapus pilihan part" aria-label="Hapus pilihan part">
                                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                                        </button>
                                                    @else
                                                        <button type="button" wire:click="bukaPencarianProduk({{ $idx }}, 'servis_pekerjaan')" class="absolute right-2 top-1/2 -translate-y-1/2 text-up-text-muted hover:text-up-text cursor-pointer" title="Cari part" aria-label="Cari part">
                                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                                        </button>
                                                    @endif
                                                </div>
                                                @if(count($gudangList ?? []) > 1)
                                                    <select wire:model="pekerjaanItems.{{ $idx }}.gudang_id" class="ui-input-native w-28 px-1.5 py-1.5 rounded-lg bg-up-bg-input border border-up-border text-base sm:text-xs font-medium text-up-text">
                                                        @foreach($gudangList as $g)
                                                            <option value="{{ $g->id }}">{{ $g->nama }}</option>
                                                        @endforeach
                                                    </select>
                                                @endif
                                            </div>
                                        @endif

                                        <div class="col-span-3 sm:col-span-1">
                                            <input type="number" wire:model="pekerjaanItems.{{ $idx }}.qty" min="1" placeholder="Qty" class="ui-input-native w-full px-2 py-1.5 rounded-lg bg-up-bg-input border border-up-border text-base sm:text-xs font-mono tabular-nums font-medium text-center text-up-text" />
                                        </div>

                                        <div class="col-span-7 sm:col-span-3">
                                            <input
                                                type="text"
                                                inputmode="numeric"
                                                x-format-number
                                                wire:model="pekerjaanItems.{{ $idx }}.harga"
                                                placeholder="Tarif (Rp)"
                                                @if(($row['tipe'] ?? '') === 'part' && ! $canEditHargaPart) readonly @endif
                                                class="ui-input-native w-full px-2.5 py-1.5 rounded-lg bg-up-bg-input border border-up-border text-base sm:text-xs font-mono font-medium tabular-nums text-up-text {{ (($row['tipe'] ?? '') === 'part' && ! $canEditHargaPart) ? 'opacity-75 cursor-not-allowed' : '' }}"
                                            />
                                        </div>

                                        <div class="col-span-2 sm:col-span-1 text-right">
                                            <button type="button" wire:click="removePekerjaanRow({{ $idx }})" class="text-rose-500 hover:text-rose-700 p-1.5 rounded hover:bg-rose-500/10 cursor-pointer inline-flex items-center justify-center" title="Hapus baris ini" aria-label="Hapus baris">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                            </button>
                                        </div>
                                    </div>

                                    @if(($row['tipe'] ?? 'jasa') === 'part')
                                        <div>
                                            <input
                                                type="text"
                                                wire:model="pekerjaanItems.{{ $idx }}.sn"
                                                placeholder="Nomor Seri (SN) jika produk memiliki serial number (pisahkan dengan koma atau baris baru)"
                                                class="ui-input-native w-full px-2.5 py-1.5 rounded-lg bg-up-bg-input border border-up-border text-base sm:text-xs font-mono text-up-text-secondary"
                                            />
                                        </div>
                                    @endif
                                </div>
                            @endforeach

                            <div class="flex items-center justify-between pt-1 gap-2 flex-wrap">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <button type="button" wire:click="addPekerjaanRow('jasa')" class="min-h-[36px] px-3 py-1.5 rounded-xl bg-up-bg-surface hover:bg-up-bg-hover text-emerald-700 dark:text-emerald-300 text-xs font-semibold border border-emerald-500/30 cursor-pointer transition-colors" title="Tambah baris pekerjaan jasa servis">
                                        + Tambah Jasa
                                    </button>
                                    <button type="button" wire:click="addPekerjaanRow('part')" class="min-h-[36px] px-3 py-1.5 rounded-xl bg-up-bg-surface hover:bg-up-bg-hover text-amber-700 dark:text-amber-300 text-xs font-semibold border border-amber-500/30 cursor-pointer transition-colors" title="Tambah baris penggantian suku cadang / sparepart">
                                        + Tambah Sparepart
                                    </button>
                                </div>
                                <button
                                    type="button"
                                    wire:click="simpanPekerjaan"
                                    wire:loading.attr="disabled"
                                    class="min-h-[40px] px-4 py-2 rounded-xl bg-up-primary hover:bg-up-primary-dark text-up-primary-fg text-xs font-bold cursor-pointer shadow-sm inline-flex items-center gap-1.5 active:scale-95 transition-colors"
                                >
                                    <span wire:loading.remove wire:target="simpanPekerjaan">Simpan Item Pekerjaan</span>
                                    <span wire:loading wire:target="simpanPekerjaan">Menyimpan...</span>
                                </button>
                            </div>
                            <p class="text-xs text-up-text-muted">
                                Part langsung memotong stok 1x di gudang cabang aktif. Jasa dicatat sebagai tagihan &amp; laporan pendapatan.
                            </p>
                        </div>
                    @endif

                    {{-- Garansi --}}
                    @if($selectedTiket->garansi)
                        <div class="p-3.5 rounded-2xl bg-emerald-500/10 border border-emerald-500/25">
                            <p class="text-xs text-emerald-700 dark:text-emerald-300 uppercase font-bold mb-1">Garansi Servis</p>
                            <p class="text-xs text-up-text font-mono tabular-nums">
                                Berlaku {{ $selectedTiket->garansi->tanggal_mulai->format('d/m/Y') }} &mdash; {{ $selectedTiket->garansi->tanggal_berakhir->format('d/m/Y') }}
                                ({{ $selectedTiket->garansi->durasi_hari }} hari)
                            </p>
                        </div>
                    @endif

                    {{-- Status Timeline --}}
                    <div class="p-3.5 rounded-2xl bg-up-bg-muted border border-up-border">
                        <p class="text-xs text-up-text-muted uppercase font-semibold mb-3">Riwayat Status</p>
                        <div class="space-y-2.5">
                            @foreach($selectedTiket->statusLogs as $log)
                                <div class="flex gap-3 items-start">
                                    <div class="w-2 h-2 rounded-full mt-1.5 {{ $log->aksi === 'override' ? 'bg-rose-500' : 'bg-up-primary' }} flex-shrink-0"></div>
                                    <div class="min-w-0">
                                        <p class="text-xs text-up-text">
                                            <strong class="font-mono text-xs">
                                                {{ $log->status_dari ? $log->status_dari . ' → ' : '' }}{{ $log->status_ke }}
                                            </strong>
                                            @if($log->aksi === 'override')
                                                <span class="ml-1.5 text-xs font-bold text-rose-600 dark:text-rose-400 bg-rose-500/12 px-1.5 py-0.5 rounded">OVERRIDE</span>
                                            @endif
                                        </p>
                                        @if($log->alasan)
                                            <p class="text-xs text-up-text-secondary">{{ $log->alasan }}</p>
                                        @endif
                                        <p class="text-xs text-up-text-muted mt-0.5 font-mono">
                                            {{ $log->created_at->format('d/m/Y H:i') }} &mdash; {{ $log->user?->name ?? 'Publik' }}
                                        </p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endteleport
@endif
