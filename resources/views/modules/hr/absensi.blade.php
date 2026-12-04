<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
    {{-- Header & Action Button --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-up-text">Absensi, Shift &amp; KPI</h1>
            <p class="mt-1 text-sm text-up-text-secondary">Roster shift, log absensi presensi toko, dan integrasi otomatis KPI karyawan</p>
        </div>
        <div class="flex items-center gap-3 shrink-0">
            <button
                type="button"
                wire:click="bukaQrModal"
                class="min-h-[44px] inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-up-primary hover:opacity-90 text-white font-bold text-sm shadow-xs active:scale-[0.98] transition-opacity cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                </svg>
                <span>Buka Mesin Absensi QR Toko</span>
            </button>
        </div>
    </div>

    {{-- Tabs & Period Picker --}}
    <div class="ui-v2 bg-up-bg-surface border border-up-border rounded-2xl p-2 sm:p-2.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar py-1 -my-1 flex-nowrap">
            @foreach(['absensi' => 'Presensi Hari Ini & Log', 'shift' => 'Shift Kerja', 'roster' => 'Roster Jadwal', 'kpi' => 'KPI Karyawan'] as $key => $label)
                <a
                    href="{{ url('/app/hr/absensi/'.$key) }}"
                    wire:click.prevent="pilihTab('{{ $key }}')"
                    class="px-4 py-2 text-xs sm:text-sm font-semibold rounded-xl transition-colors active:scale-[0.98] min-h-[40px] whitespace-nowrap cursor-pointer flex items-center justify-center shrink-0
                    {{ $tab === $key ? 'bg-up-primary text-white shadow-xs' : 'text-up-text-secondary hover:bg-up-bg-hover hover:text-up-text' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
        @if($tab !== 'shift')
            <div class="flex items-center gap-2 px-1 shrink-0">
                <label for="absensi-periode" class="text-xs font-semibold text-up-text-muted uppercase tracking-wider whitespace-nowrap">Periode:</label>
                <input id="absensi-periode" type="month" wire:model.live="kpiPeriode"
                    class="rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-sm min-h-[40px] px-3 py-1.5">
            </div>
        @endif
    </div>

    {{-- MODAL MESIN ABSENSI DYNAMIC ROLLING QR --}}
    @if($showQrModal)
        @teleport('body')
        <div
            wire:poll.2s="pollQrStatus"
            role="dialog"
            aria-modal="true"
            aria-labelledby="qr-kiosk-title"
            wire:keydown.escape="tutupQrModal"
            x-data="{
                timeStr: '',
                dateStr: '',
                init() {
                    const updateTime = () => {
                        const now = new Date();
                        this.timeStr = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
                        this.dateStr = now.toLocaleDateString('id-ID', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
                    };
                    updateTime();
                    setInterval(updateTime, 1000);
                    $wire.on('kiosk-beep', () => { this.playBeep(); });
                },
                playBeep() {
                    try {
                        const ctx = new (window.AudioContext || window.webkitAudioContext)();
                        const osc = ctx.createOscillator();
                        const gain = ctx.createGain();
                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.frequency.setValueAtTime(880, ctx.currentTime);
                        osc.frequency.setValueAtTime(1320, ctx.currentTime + 0.1);
                        gain.gain.setValueAtTime(0.2, ctx.currentTime);
                        gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.3);
                        osc.start(ctx.currentTime);
                        osc.stop(ctx.currentTime + 0.3);
                    } catch(e) {}
                }
            }"
            class="ui-v2 fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/75 overflow-y-auto">

            <div class="relative w-full max-w-lg bg-slate-900 border border-slate-700 rounded-3xl p-6 sm:p-8 text-center text-white shadow-2xl space-y-5 my-auto">
                <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                    <div class="flex items-center gap-2">
                        <span class="inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500" aria-hidden="true"></span>
                        <span id="qr-kiosk-title" class="font-bold text-sm tracking-wide text-white uppercase">Mesin Absensi QR Toko</span>
                    </div>
                    <button
                        type="button"
                        wire:click="tutupQrModal"
                        class="min-h-[40px] min-w-[40px] rounded-xl text-slate-400 hover:text-white hover:bg-slate-800 flex items-center justify-center transition-colors cursor-pointer"
                        aria-label="Tutup Mesin QR"
                        title="Tutup (Esc)">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div>
                    <div class="font-mono text-3xl sm:text-4xl font-bold text-emerald-400 tracking-tight tabular-nums" x-text="timeStr">--:--:--</div>
                    <div class="text-xs text-slate-400 font-medium mt-1" x-text="dateStr">--</div>
                </div>

                @if($latestScannedEmployee)
                    <div class="p-4 rounded-2xl bg-emerald-950/80 border border-emerald-500/60 text-emerald-100 text-left flex items-start gap-3">
                        <div class="w-8 h-8 rounded-full bg-emerald-500 flex items-center justify-center text-slate-950 shrink-0 mt-0.5" aria-hidden="true">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <span class="text-xs font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-emerald-500 text-slate-950">
                                {{ strtoupper($latestScannedEmployee['action'] ?? 'ABSEN') }} SUKSES
                            </span>
                            <h4 class="text-base font-bold text-white mt-1 truncate">
                                {{ $latestScannedEmployee['karyawan']['nama'] ?? 'Karyawan' }}
                            </h4>
                            <p class="text-xs text-emerald-300 font-mono mt-0.5 tabular-nums">
                                Jam: {{ ($latestScannedEmployee['action'] ?? '') === 'checkin' ? ($latestScannedEmployee['jam_masuk'] ?? now()->format('H:i:s')) : ($latestScannedEmployee['jam_keluar'] ?? now()->format('H:i:s')) }}
                                &bull; Status: {{ ucfirst($latestScannedEmployee['status'] ?? 'Hadir') }}
                            </p>
                        </div>
                    </div>
                @endif

                <div class="relative mx-auto inline-block p-4 bg-white rounded-3xl shadow-xl border-4 border-up-primary/40">
                    @if(!empty($qrSvg))
                        <div class="w-56 h-56 sm:w-64 sm:h-64 flex items-center justify-center">
                            {!! $qrSvg !!}
                        </div>
                    @else
                        <div class="w-56 h-56 flex items-center justify-center text-slate-500 text-sm font-medium">
                            Memuat QR Code...
                        </div>
                    @endif
                    <div class="absolute -bottom-3 left-1/2 -translate-x-1/2 px-3 py-1 bg-up-primary rounded-full text-xs font-bold text-white shadow-md tracking-wider flex items-center gap-1.5 whitespace-nowrap">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span>Dynamic Rolling Token</span>
                    </div>
                </div>

                <div class="space-y-2 pt-2">
                    <p class="text-sm font-semibold text-white">
                        Karyawan: Buka kamera HP &amp; scan QR Code di atas
                    </p>
                    <p class="text-xs text-slate-400 max-w-sm mx-auto leading-relaxed">
                        Anti-Fraud: Kode ini otomatis berganti tiap 30 detik atau seketika setelah 1 karyawan selesai absen. Foto QR tidak bisa dibagikan untuk titip absen.
                    </p>
                </div>

                <div class="pt-2 flex items-center justify-center gap-3">
                    <button
                        type="button"
                        wire:click="generateNextQr"
                        class="min-h-[40px] px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-semibold text-white transition-colors flex items-center gap-1.5 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span>Ganti QR Manual</span>
                    </button>
                    <button
                        type="button"
                        wire:click="tutupQrModal"
                        class="min-h-[40px] px-4 py-2 rounded-xl bg-rose-500/20 hover:bg-rose-500/30 border border-rose-500/30 text-rose-300 text-xs font-semibold transition-colors cursor-pointer">
                        Tutup Mesin
                    </button>
                </div>
            </div>
        </div>
        @endteleport
    @endif

    {{-- TAB 1: ABSENSI (PRESENSI HARI INI & RIWAYAT) --}}
    @if($tab === 'absensi' || $tab === 'kiosk')
    <div class="space-y-6">
        <div class="ui-v2 bg-up-bg-surface border border-up-primary/25 rounded-2xl p-5 flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-2xl bg-up-primary/12 text-up-primary flex items-center justify-center shrink-0 border border-up-primary/25" aria-hidden="true">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-base sm:text-lg font-bold text-up-text">Mesin Dynamic QR Absensi Toko</h3>
                    <p class="text-xs text-up-text-secondary mt-0.5">
                        Buka layar modal QR di monitor PC toko / kasir. Karyawan cukup scan QR dengan kamera HP saat masuk &amp; pulang kerja.
                    </p>
                </div>
            </div>
            <button
                type="button"
                wire:click="bukaQrModal"
                class="w-full md:w-auto min-h-[44px] px-5 py-2.5 rounded-xl bg-up-primary hover:opacity-90 text-white font-bold text-sm shadow-xs active:scale-[0.98] transition-opacity shrink-0 cursor-pointer">
                Tampilkan QR Absensi di Layar Ini
            </button>
        </div>

        <x-ui.card>
            <x-slot:header>
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 shrink-0" aria-hidden="true"></span>
                    <h3 class="text-base sm:text-lg font-bold text-up-text">Log Kehadiran Hari Ini ({{ now()->translatedFormat('d F Y') }})</h3>
                </div>
            </x-slot:header>
            <x-slot:action>
                <span class="text-xs font-semibold text-up-text-muted font-mono">Total: {{ count($todayLogs) }} Karyawan</span>
            </x-slot:action>

            <x-ui.dual-scroll>
                <table class="w-full text-left text-sm min-w-[640px]">
                    <thead>
                        <tr class="border-b border-up-border-subtle text-xs font-bold text-up-text-muted uppercase tracking-wider">
                            <th class="py-3 px-4">Karyawan</th>
                            <th class="py-3 px-4">Shift</th>
                            <th class="py-3 px-4 text-center">Jam Masuk</th>
                            <th class="py-3 px-4 text-center">Jam Pulang</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-right">Metode</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-up-border-subtle font-medium">
                        @forelse($todayLogs as $tl)
                            <tr class="hover:bg-up-bg-hover/60 transition-colors">
                                <td class="py-3 px-4">
                                    <div class="font-bold text-up-text">{{ $tl->karyawan?->nama ?? '-' }}</div>
                                    <div class="text-xs text-up-text-muted font-mono">{{ $tl->karyawan?->nik ?? ('EMP-'.$tl->karyawan_id) }} &bull; {{ ucfirst($tl->karyawan?->jabatan ?? '') }}</div>
                                </td>
                                <td class="py-3 px-4 text-xs text-up-text-secondary">
                                    {{ $tl->shift?->nama ?? 'Reguler' }}
                                </td>
                                <td class="py-3 px-4 text-center font-mono font-bold text-emerald-600 dark:text-emerald-400 tabular-nums">
                                    {{ $tl->jam_masuk ?? '-' }}
                                </td>
                                <td class="py-3 px-4 text-center font-mono font-bold text-sky-600 dark:text-sky-400 tabular-nums">
                                    {{ $tl->jam_keluar ?? '-' }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @php
                                        $vLogToday = match($tl->status) {
                                            'hadir' => 'mint',
                                            'terlambat' => 'amber',
                                            'izin', 'cuti' => 'blue',
                                            default => 'danger',
                                        };
                                    @endphp
                                    <x-ui.badge :variant="$vLogToday" size="sm">{{ ucfirst($tl->status) }}</x-ui.badge>
                                </td>
                                <td class="py-3 px-4 text-right text-xs text-up-text-muted">
                                    {{ $tl->lokasi_masuk ?? 'QR Kiosk' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8">
                                    <x-ui.empty-state
                                        size="sm"
                                        icon="clock"
                                        title="Belum Ada Absensi Hari Ini"
                                        description="Belum ada presensi tercatat hari ini. Gunakan mesin scanner QR toko atau presensi mandiri."
                                    />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </x-ui.dual-scroll>
        </x-ui.card>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-1">
                <x-ui.card title="Tandai Status Manual / Koreksi">
                    <form wire:submit="tandaiStatusAbsensi" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-up-text-secondary mb-1">Karyawan</label>
                            <select wire:model="absensiKaryawanId"
                                class="block w-full rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-sm min-h-[44px] px-3 py-2">
                                <option value="">-- Pilih Karyawan --</option>
                                @foreach($karyawans as $k)
                                    <option value="{{ $k->id }}">{{ $k->nama }} ({{ $k->jabatan }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-up-text-secondary mb-1">Tanggal</label>
                            <input type="date" wire:model="absensiTanggal"
                                class="block w-full rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-sm min-h-[44px] px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-up-text-secondary mb-1">Status</label>
                            <select wire:model="absensiStatus"
                                class="block w-full rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-sm min-h-[44px] px-3 py-2">
                                <option value="izin">Izin</option>
                                <option value="cuti">Cuti</option>
                                <option value="absen">Absen</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-up-text-secondary mb-1">Catatan</label>
                            <textarea wire:model="absensiCatatan" rows="2"
                                class="block w-full rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-sm px-3 py-2"></textarea>
                        </div>
                        <button type="submit"
                            class="w-full inline-flex justify-center items-center px-4 py-2.5 text-sm font-bold rounded-xl shadow-xs text-white bg-up-primary hover:opacity-90 active:scale-[0.98] transition-opacity min-h-[44px] cursor-pointer">
                            Simpan Status
                        </button>
                        <button type="button" wire:click="autoAbsen"
                            class="w-full inline-flex justify-center items-center px-4 py-2.5 border border-up-border text-sm font-semibold rounded-xl text-up-text bg-up-bg-surface hover:bg-up-bg-hover active:scale-[0.98] transition-colors min-h-[44px] cursor-pointer">
                            Auto Absen Bulan Ini
                        </button>
                    </form>
                </x-ui.card>
            </div>

            <div class="lg:col-span-2">
                <x-ui.card title="Log Absensi {{ $kpiPeriode }}">
                    <x-slot:action>
                        <select wire:model.live="absensiFilter" aria-label="Filter status absensi"
                            class="rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-sm min-h-[40px] px-3 py-1.5">
                            <option value="semua">Semua Status</option>
                            <option value="hadir">Hadir</option>
                            <option value="terlambat">Terlambat</option>
                            <option value="absen">Absen</option>
                            <option value="izin">Izin</option>
                            <option value="cuti">Cuti</option>
                        </select>
                    </x-slot:action>

                    <x-ui.dual-scroll>
                        <table class="min-w-full divide-y divide-up-border-subtle text-sm">
                            <thead class="bg-up-bg-muted/60">
                                <tr>
                                    <th class="px-3 py-2.5 text-left text-xs font-semibold text-up-text-muted uppercase">Tanggal</th>
                                    <th class="px-3 py-2.5 text-left text-xs font-semibold text-up-text-muted uppercase">Karyawan</th>
                                    <th class="px-3 py-2.5 text-left text-xs font-semibold text-up-text-muted uppercase">Masuk</th>
                                    <th class="px-3 py-2.5 text-left text-xs font-semibold text-up-text-muted uppercase">Keluar</th>
                                    <th class="px-3 py-2.5 text-left text-xs font-semibold text-up-text-muted uppercase">Shift</th>
                                    <th class="px-3 py-2.5 text-left text-xs font-semibold text-up-text-muted uppercase">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-up-border-subtle">
                                @forelse($absensi as $a)
                                    <tr class="hover:bg-up-bg-hover/60 transition-colors">
                                        <td class="px-3 py-2.5 text-up-text-secondary whitespace-nowrap">{{ \Carbon\Carbon::parse($a->tanggal)->format('d M Y') }}</td>
                                        <td class="px-3 py-2.5 font-medium text-up-text">{{ $a->karyawan?->nama ?? '-' }}</td>
                                        <td class="px-3 py-2.5 text-up-text-secondary tabular-nums font-mono">{{ $a->jam_masuk ? substr($a->jam_masuk, 0, 5) : '-' }}</td>
                                        <td class="px-3 py-2.5 text-up-text-secondary tabular-nums font-mono">{{ $a->jam_keluar ? substr($a->jam_keluar, 0, 5) : '-' }}</td>
                                        <td class="px-3 py-2.5 text-up-text-secondary">{{ $a->shift?->nama ?? '-' }}</td>
                                        <td class="px-3 py-2.5">
                                            @php
                                                $vLogBul = match($a->status) {
                                                    'terlambat' => 'amber',
                                                    'absen' => 'danger',
                                                    'izin' => 'blue',
                                                    'cuti' => 'primary',
                                                    default => 'mint',
                                                };
                                            @endphp
                                            <x-ui.badge :variant="$vLogBul" size="sm">{{ ucfirst($a->status) }}</x-ui.badge>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="py-8">
                                            <x-ui.empty-state
                                                size="sm"
                                                icon="calendar"
                                                title="Tidak Ada Log Absensi"
                                                description="Belum ada riwayat absensi pada filter dan periode ini."
                                            />
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </x-ui.dual-scroll>
                </x-ui.card>
            </div>
        </div>
    </div>
    @endif

    {{-- TAB 2: SHIFT --}}
    @if($tab === 'shift')
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-1">
            <x-ui.card title="Tambah / Ubah Shift">
                <form wire:submit="simpanShift" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-up-text-secondary mb-1">Nama Shift</label>
                        <input type="text" wire:model="shiftNama" placeholder="mis. Pagi"
                            class="block w-full rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-sm min-h-[44px] px-3 py-2">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-up-text-secondary mb-1">Jam Mulai</label>
                            <input type="time" wire:model="shiftMulai"
                                class="block w-full rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-sm min-h-[44px] px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-up-text-secondary mb-1">Jam Selesai</label>
                            <input type="time" wire:model="shiftSelesai"
                                class="block w-full rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-sm min-h-[44px] px-3 py-2">
                        </div>
                    </div>
                    <label class="flex items-center gap-2 text-sm text-up-text-secondary cursor-pointer">
                        <input type="checkbox" wire:model="shiftAktif" class="rounded border-up-border bg-up-bg-surface text-up-primary focus:ring-up-primary">
                        <span>Aktif</span>
                    </label>
                    <button type="submit"
                        class="w-full inline-flex justify-center items-center px-4 py-2.5 text-sm font-bold rounded-xl shadow-xs text-white bg-up-primary hover:opacity-90 active:scale-[0.98] transition-opacity min-h-[44px] cursor-pointer">
                        Simpan Shift
                    </button>
                </form>
                <p class="mt-3 text-xs text-up-text-muted">Jam selesai &lt; jam mulai = shift lintas hari (overnight).</p>
            </x-ui.card>
        </div>

        <div class="lg:col-span-2">
            <x-ui.card title="Daftar Shift">
                <x-ui.dual-scroll>
                    <table class="min-w-full divide-y divide-up-border-subtle text-sm">
                        <thead class="bg-up-bg-muted/60">
                            <tr>
                                <th class="px-3 py-2.5 text-left text-xs font-semibold text-up-text-muted uppercase">Nama</th>
                                <th class="px-3 py-2.5 text-left text-xs font-semibold text-up-text-muted uppercase">Jam</th>
                                <th class="px-3 py-2.5 text-left text-xs font-semibold text-up-text-muted uppercase">Tipe</th>
                                <th class="px-3 py-2.5 text-left text-xs font-semibold text-up-text-muted uppercase">Status</th>
                                <th class="px-3 py-2.5"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-up-border-subtle">
                            @forelse($shifts as $s)
                                <tr class="hover:bg-up-bg-hover/60 transition-colors">
                                    <td class="px-3 py-2.5 font-medium text-up-text">{{ $s->nama }}</td>
                                    <td class="px-3 py-2.5 text-up-text-secondary tabular-nums font-mono">{{ substr($s->jam_mulai, 0, 5) }} - {{ substr($s->jam_selesai, 0, 5) }}</td>
                                    <td class="px-3 py-2.5">
                                        <x-ui.badge :variant="$s->apakahOvernight() ? 'amber' : 'mint'" size="sm">
                                            {{ $s->apakahOvernight() ? 'Overnight' : 'Reguler' }}
                                        </x-ui.badge>
                                    </td>
                                    <td class="px-3 py-2.5">
                                        <button type="button" wire:click="toggleShift({{ $s->id }})" class="cursor-pointer active:scale-95 transition-transform">
                                            <x-ui.badge :status="$s->is_aktif ? 'aktif' : 'nonaktif'" size="sm" />
                                        </button>
                                    </td>
                                    <td class="px-3 py-2.5 text-right text-xs text-up-text-muted font-mono">#{{ $s->id }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-8">
                                        <x-ui.empty-state
                                            size="sm"
                                            icon="clock"
                                            title="Belum Ada Shift"
                                            description="Belum ada data shift kerja. Tambahkan shift baru melalui form di samping."
                                        />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </x-ui.dual-scroll>
            </x-ui.card>
        </div>
    </div>
    @endif

    {{-- TAB 3: ROSTER --}}
    @if($tab === 'roster')
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-1">
            <x-ui.card title="Assign Shift">
                <form wire:submit="simpanRoster" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-up-text-secondary mb-1">Karyawan</label>
                        <select wire:model="rosterKaryawanId"
                            class="block w-full rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-sm min-h-[44px] px-3 py-2">
                            <option value="">-- Pilih Karyawan --</option>
                            @foreach($karyawans as $k)
                                <option value="{{ $k->id }}">{{ $k->nama }} ({{ $k->jabatan }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-up-text-secondary mb-1">Tanggal</label>
                        <input type="date" wire:model="rosterTanggal"
                            class="block w-full rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-sm min-h-[44px] px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-up-text-secondary mb-1">Shift</label>
                        <select wire:model="rosterShiftId"
                            class="block w-full rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-sm min-h-[44px] px-3 py-2">
                            <option value="">-- Pilih Shift --</option>
                            @foreach($shifts->where('is_aktif', true) as $s)
                                <option value="{{ $s->id }}">{{ $s->nama }} ({{ substr($s->jam_mulai, 0, 5) }}-{{ substr($s->jam_selesai, 0, 5) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit"
                        class="w-full inline-flex justify-center items-center px-4 py-2.5 text-sm font-bold rounded-xl shadow-xs text-white bg-up-primary hover:opacity-90 active:scale-[0.98] transition-opacity min-h-[44px] cursor-pointer">
                        Simpan Jadwal
                    </button>
                </form>
            </x-ui.card>
        </div>

        <div class="lg:col-span-2">
            <x-ui.card title="Jadwal Bulan {{ $kpiPeriode }}">
                <x-ui.dual-scroll>
                    <table class="min-w-full divide-y divide-up-border-subtle text-sm">
                        <thead class="bg-up-bg-muted/60">
                            <tr>
                                <th class="px-3 py-2.5 text-left text-xs font-semibold text-up-text-muted uppercase">Tanggal</th>
                                <th class="px-3 py-2.5 text-left text-xs font-semibold text-up-text-muted uppercase">Karyawan</th>
                                <th class="px-3 py-2.5 text-left text-xs font-semibold text-up-text-muted uppercase">Shift</th>
                                <th class="px-3 py-2.5"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-up-border-subtle">
                            @forelse($roster as $r)
                                <tr class="hover:bg-up-bg-hover/60 transition-colors">
                                    <td class="px-3 py-2.5 text-up-text-secondary whitespace-nowrap">{{ \Carbon\Carbon::parse($r->tanggal)->format('d M Y') }}</td>
                                    <td class="px-3 py-2.5 font-medium text-up-text">{{ $r->karyawan?->nama ?? '-' }}</td>
                                    <td class="px-3 py-2.5 text-up-text-secondary">{{ $r->shift?->nama ?? '-' }}</td>
                                    <td class="px-3 py-2.5 text-right">
                                        <button type="button" wire:click="hapusRoster({{ $r->id }})" class="text-xs font-semibold text-red-600 dark:text-red-400 hover:underline cursor-pointer">Hapus</button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-8">
                                        <x-ui.empty-state size="sm" icon="calendar" title="Belum Ada Jadwal" description="Belum ada jadwal pada bulan ini." />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </x-ui.dual-scroll>
            </x-ui.card>
        </div>
    </div>
    @endif

    {{-- TAB 4: KPI --}}
    @if($tab === 'kpi')
    <x-ui.card>
        <div class="flex flex-col sm:flex-row gap-4 items-stretch sm:items-end">
            <div>
                <label class="block text-sm font-medium text-up-text-secondary mb-1">Periode (YYYY-MM)</label>
                <input type="month" wire:model.live="kpiPeriode"
                    class="block w-full sm:w-44 rounded-xl border border-up-border bg-up-bg-surface text-up-text focus:border-up-primary focus:outline-none text-base sm:text-sm min-h-[44px] px-3 py-2">
            </div>
            <button type="button" wire:click="hitungKpi"
                class="inline-flex items-center justify-center px-4 py-2.5 text-sm font-bold rounded-xl shadow-xs text-white bg-up-primary hover:opacity-90 active:scale-[0.98] transition-opacity min-h-[44px] cursor-pointer">
                Hitung KPI
            </button>
        </div>
        <p class="mt-2.5 text-xs text-up-text-muted">KPI dihitung dari data real (tiket servis, transaksi, selisih kas, lead won) &mdash; bukan input manual. Rumus whitelist, tanpa eval bebas.</p>
    </x-ui.card>

    <x-ui.card title="Hasil KPI {{ $kpiPeriode }}">
        <x-ui.dual-scroll>
            <table class="min-w-full divide-y divide-up-border-subtle text-sm">
                <thead class="bg-up-bg-muted/60">
                    <tr>
                        <th class="px-3 py-2.5 text-left text-xs font-semibold text-up-text-muted uppercase">Karyawan</th>
                        <th class="px-3 py-2.5 text-left text-xs font-semibold text-up-text-muted uppercase">Metric</th>
                        <th class="px-3 py-2.5 text-left text-xs font-semibold text-up-text-muted uppercase">Nilai Aktual</th>
                        <th class="px-3 py-2.5 text-left text-xs font-semibold text-up-text-muted uppercase">Target</th>
                        <th class="px-3 py-2.5 text-left text-xs font-semibold text-up-text-muted uppercase">Capaian</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-up-border-subtle">
                    @forelse($kpiHasil as $h)
                        <tr class="hover:bg-up-bg-hover/60 transition-colors">
                            <td class="px-3 py-2.5 font-medium text-up-text">{{ $h->karyawan?->nama ?? '-' }}</td>
                            <td class="px-3 py-2.5 text-up-text-secondary">{{ $h->metric?->nama ?? $h->metric_id }}</td>
                            <td class="px-3 py-2.5 text-up-text-secondary tabular-nums font-mono">{{ number_format((float) $h->nilai_aktual, 0, ',', '.') }} {{ $h->metric?->satuan }}</td>
                            <td class="px-3 py-2.5 text-up-text-secondary tabular-nums font-mono">{{ number_format((float) ($h->metric?->target ?? 0), 0, ',', '.') }}</td>
                            <td class="px-3 py-2.5">
                                @php
                                    $persen = (float) $h->persen_capaian;
                                    $vKpi = $persen >= 100 ? 'mint' : ($persen >= 70 ? 'amber' : 'danger');
                                @endphp
                                <x-ui.badge :variant="$vKpi" size="sm" class="tabular-nums font-mono">{{ number_format($persen, 1, ',', '.') }}%</x-ui.badge>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8">
                                <x-ui.empty-state
                                    size="sm"
                                    icon="chart"
                                    title="Belum Ada Hasil KPI"
                                    description="Belum ada kalkulasi KPI pada periode ini. Klik 'Hitung KPI' untuk memproses."
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </x-ui.dual-scroll>
    </x-ui.card>
    @endif

    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
        document.addEventListener('livewire:initialized', () => {
            Livewire.on('tab-changed', (event) => {
                if (event.url && window.location.href !== event.url) {
                    window.history.pushState(null, '', event.url);
                }
            });

            window.addEventListener('popstate', () => {
                const parts = window.location.pathname.split('/');
                const last = parts[parts.length - 1];
                if (last && @this) {
                    @this.call('pilihTab', last);
                }
            });
        });
    </script>
</div>
