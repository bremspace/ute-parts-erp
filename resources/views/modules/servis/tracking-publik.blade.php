<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover, interactive-widget=resizes-content">
    <title>Tracking Servis — {{ config('app.name', 'UTEParts') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ app(\App\Modules\Crm\Services\KonfigurasiService::class)->getAppFavicon() ?: asset('icons/icon.svg') }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:600,700,800|instrument-sans:400,500,600,700|jetbrains-mono:400,500,600&display=swap" rel="stylesheet" />

    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
        (function () {
            var pref = null;
            try { pref = localStorage.getItem('ute-theme-marketplace'); } catch (e) {}
            if (!pref) pref = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            var dark = pref === 'dark';
            var root = document.documentElement;
            root.dataset.theme = dark ? 'dark' : 'light';
            root.classList.toggle('dark', dark);
        })();
    </script>

    @livewireStyles
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="ui-v2 bg-up-bg-root text-up-text text-sm font-sans antialiased min-h-screen flex flex-col items-center justify-start p-4 md:p-8 relative selection:bg-up-primary selection:text-white">
    <a href="#tracking-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:px-4 focus:py-2 focus:bg-up-primary focus:text-white focus:rounded-xl focus:shadow-lg focus:outline-none">
        Lewati ke konten tracking
    </a>

    <div class="absolute top-4 right-4 z-40">
        <button
            type="button"
            x-data="themeManager()"
            @click="cycleTheme()"
            title="Ganti tema tampilan"
            aria-label="Ganti tema tampilan"
            class="min-h-[44px] min-w-[44px] p-2 rounded-full bg-up-bg-surface border border-up-border text-up-text-secondary hover:text-up-text shadow-sm transition-colors active:scale-[0.96] cursor-pointer flex items-center justify-center"
        >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" x-show="theme === 'dark'" x-cloak>
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
            </svg>
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" x-show="theme === 'light'" x-cloak>
                <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
            </svg>
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" x-show="theme === 'auto'" x-cloak>
                <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
            </svg>
        </button>
    </div>

    <div id="tracking-content" x-data="{ showRejectModal: false }" class="w-full max-w-2xl relative z-10 my-auto pt-6 sm:pt-2 pb-24 sm:pb-8 outline-none" tabindex="-1">
        <div class="text-center mb-6 flex justify-center">
            <x-ui.logo size="lg" layout="vertical" mode="auto" title="Status Servis & Perbaikan" subtitle="Pantau perkembangan perbaikan gadget Anda secara transparan" :href="route('shop')" />
        </div>

        @if(session('success'))
            <div class="mb-4 p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/25 text-emerald-700 dark:text-emerald-300 flex items-start gap-3">
                <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
                <div class="text-sm font-medium">{{ session('success') }}</div>
            </div>
        @endif

        @if(session('info'))
            <div class="mb-4 p-4 rounded-2xl bg-amber-500/10 border border-amber-500/25 text-amber-800 dark:text-amber-300 flex items-start gap-3">
                <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div class="text-sm font-medium">{{ session('info') }}</div>
            </div>
        @endif

        @if(session('error'))
            <div class="mb-4 p-4 rounded-2xl bg-rose-500/10 border border-rose-500/25 text-rose-700 dark:text-rose-300 flex items-start gap-3">
                <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
                <div class="text-sm font-medium">{{ session('error') }}</div>
            </div>
        @endif

        @if($perluVerifikasi ?? false)
            <div class="bg-up-bg-surface rounded-3xl border border-up-border shadow-sm p-6 md:p-8 text-center max-w-md mx-auto">
                <div class="w-14 h-14 rounded-2xl bg-up-primary/10 text-up-primary mx-auto flex items-center justify-center mb-4">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                </div>

                <h1 class="font-display font-bold text-up-text text-2xl tracking-tight">Verifikasi Keamanan Tracking</h1>
                <p class="text-sm text-up-text-secondary mt-1.5 mb-5 leading-relaxed">
                    Masukkan <strong class="text-up-text">5 digit terakhir nomor HP</strong> yang didaftarkan saat servis unit ini.
                </p>

                @if(!empty($tiketSummary))
                    <div class="border-y border-up-border py-3.5 mb-5 text-left text-xs space-y-2">
                        <div class="flex justify-between items-center gap-2">
                            <span class="text-up-text-muted">Nomor Tiket</span>
                            <span class="font-mono font-bold text-up-primary">{{ $tiketSummary['no_tiket'] }}</span>
                        </div>
                        <div class="flex justify-between items-center gap-2">
                            <span class="text-up-text-muted">Unit</span>
                            <span class="font-semibold text-up-text">{{ $tiketSummary['jenis_hp'] }} {{ $tiketSummary['seri_hp'] ?? '' }}</span>
                        </div>
                        @if(!empty($tiketSummary['cabang']))
                            <div class="flex justify-between items-center gap-2">
                                <span class="text-up-text-muted">Cabang</span>
                                <span class="text-up-text-secondary">{{ $tiketSummary['cabang'] }}</span>
                            </div>
                        @endif
                    </div>
                @endif

                <form action="{{ route('servis.tracking.verify', $token) }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label for="no_hp" class="block text-xs font-semibold text-up-text-secondary text-left mb-1.5">
                            5 Digit Terakhir No. HP
                        </label>
                        <input
                            type="text"
                            id="no_hp"
                            name="no_hp"
                            inputmode="numeric"
                            pattern="\d*"
                            maxlength="5"
                            placeholder="Contoh: 56789"
                            required
                            autofocus
                            class="ui-input-native w-full text-center tracking-[0.3em] font-mono text-lg font-bold px-4 py-3 rounded-xl border border-up-border bg-up-bg-input text-up-text focus:outline-none focus:ring-2 focus:ring-up-primary"
                        />
                    </div>

                    <button type="submit" class="w-full min-h-[48px] py-3 rounded-xl bg-up-primary hover:bg-up-primary-dark text-up-primary-fg font-bold text-sm shadow-sm transition-colors cursor-pointer active:scale-[0.98]">
                        Verifikasi &amp; Lihat Tracking
                    </button>
                </form>

                <div class="mt-5 pt-4 border-t border-up-border-subtle text-xs text-up-text-secondary">
                    Memiliki akun terdaftar?
                    <a href="{{ route('customer.login') }}" class="font-semibold text-up-primary hover:underline">
                        Login ke akun web
                    </a>
                </div>
            </div>
        @elseif($tiket)
            <div class="bg-up-bg-surface rounded-3xl border border-up-border shadow-sm p-5 sm:p-8 divide-y divide-up-border">
                {{-- Header Info --}}
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 pb-5">
                    <div class="space-y-1.5 min-w-0">
                        <div class="flex items-center flex-wrap gap-2">
                            <span class="font-mono text-up-primary font-bold text-xs bg-up-primary/10 px-2.5 py-1 rounded-lg border border-up-primary/20">
                                {{ $tiket['no_tiket'] }}
                            </span>
                            @if(($tiket['status_pembayaran'] ?? '') === 'lunas')
                                <span class="text-xs font-bold text-emerald-700 dark:text-emerald-300 bg-emerald-500/12 px-2.5 py-0.5 rounded-full">
                                    LUNAS
                                </span>
                            @else
                                <span class="text-xs font-semibold text-amber-800 dark:text-amber-300 bg-amber-500/12 px-2.5 py-0.5 rounded-full">
                                    Belum Bayar
                                </span>
                            @endif
                        </div>
                        <h1 class="font-display font-bold text-up-text text-2xl leading-tight tracking-tight">
                            {{ $tiket['jenis_hp'] }}
                            @if(!empty($tiket['seri_hp']))
                                <span class="text-up-text-secondary font-medium text-base">({{ $tiket['seri_hp'] }})</span>
                            @endif
                        </h1>
                        @if($tiket['keluhan'])
                            <p class="text-xs text-up-text-secondary leading-relaxed">Keluhan: "{{ $tiket['keluhan'] }}"</p>
                        @endif
                    </div>

                    @if(!empty($tiket['cabang']))
                        <div class="sm:text-right text-xs text-up-text-secondary shrink-0">
                            <p class="font-bold text-up-text">{{ $tiket['cabang']['nama'] ?? $tiket['cabang'] }}</p>
                            @if(is_array($tiket['cabang']) && !empty($tiket['cabang']['telepon']))
                                <p class="mt-0.5 font-mono">Telp: {{ $tiket['cabang']['telepon'] }}</p>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- Status Ditolak --}}
                @if($tiket['status'] === 'ditolak')
                    <div class="py-5 space-y-2 text-rose-700 dark:text-rose-300">
                        <div class="flex items-center gap-2 font-bold text-sm">
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            <span>Estimasi Ditolak</span>
                        </div>
                        <p class="text-xs leading-relaxed">
                            Pengerjaan perbaikan dihentikan karena estimasi biaya ditolak oleh Anda.
                        </p>
                        @if(!empty($tiket['alasan_ditolak']))
                            <p class="text-xs font-medium bg-rose-500/10 px-3 py-2 rounded-xl">
                                <span class="font-bold">Alasan Penolakan:</span> "{{ $tiket['alasan_ditolak'] }}"
                            </p>
                        @endif
                        <p class="text-xs text-up-text-secondary">
                            Silakan datang ke gerai untuk mengambil kembali unit gadget Anda atau hubungi admin cabang untuk opsi perbaikan alternatif.
                        </p>
                    </div>
                @endif

                {{-- Stepper Progres --}}
                <div class="py-5">
                    <h2 class="text-xs font-bold text-up-text-muted uppercase tracking-wider mb-4">Progres Pengerjaan</h2>
                    @php
                        $flow = ['diajukan_online', 'diterima', 'diagnosa', 'menunggu_approval', 'disetujui', 'dikerjakan', 'qc', 'selesai', 'diambil'];
                        $labels = [
                            'diajukan_online' => 'Diajukan',
                            'diterima' => 'Diterima',
                            'diagnosa' => 'Diagnosa',
                            'menunggu_approval' => 'Estimasi',
                            'disetujui' => 'Disetujui',
                            'dikerjakan' => 'Dikerjakan',
                            'qc' => 'QC',
                            'selesai' => 'Selesai',
                            'diambil' => 'Diambil',
                        ];

                        $currentIdx = array_search($tiket['status'], $flow, true);
                        $currentIdx = $currentIdx === false ? -1 : $currentIdx;
                    @endphp

                    <div class="grid grid-cols-3 sm:grid-cols-5 md:grid-cols-9 gap-2.5">
                        @foreach($flow as $i => $step)
                            @php
                                $isCompleted = $currentIdx >= 0 && $i < $currentIdx;
                                $isCurrent = $i === $currentIdx;
                            @endphp
                            <div class="flex flex-col items-center text-center">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold transition-colors
                                    {{ $isCurrent ? 'bg-up-primary text-up-primary-fg ring-4 ring-up-primary/20' :
                                       ($isCompleted ? 'bg-up-mint text-ink-950 font-bold' : 'bg-up-bg-muted text-up-text-muted border border-up-border') }}">
                                    @if($isCompleted)
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                    @else
                                        {{ $i + 1 }}
                                    @endif
                                </div>
                                <span class="text-xs mt-1.5 font-medium {{ $isCurrent ? 'text-up-primary font-bold' : ($isCompleted ? 'text-up-text' : 'text-up-text-muted') }}">
                                    {{ $labels[$step] }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Perubahan Lingkup Servis --}}
                @php
                    $perluApprovalUlang = !empty($tiket['perlu_persetujuan_ulang']);
                    $perubahanLingkup = $tiket['perubahan_lingkup'] ?? ['tambah' => [], 'ubah' => [], 'berkurang' => []];
                    $adaPerubahan = !empty($perubahanLingkup['tambah']) || !empty($perubahanLingkup['ubah']) || !empty($perubahanLingkup['berkurang']);
                @endphp

                @if($perluApprovalUlang)
                    <div class="py-5 space-y-4">
                        <div class="space-y-1">
                            <span class="inline-block text-xs font-bold text-amber-700 dark:text-amber-300 uppercase tracking-wider bg-amber-500/12 px-2.5 py-0.5 rounded-full">
                                Memerlukan Persetujuan Anda
                            </span>
                            <h2 class="text-lg font-bold text-up-text pt-1">Perubahan Lingkup Servis</h2>
                            <p class="text-xs text-up-text-secondary">
                                Terjadi perubahan di luar estimasi yang Anda setujui (part / jasa). Tinjau sebelum perbaikan diselesaikan &amp; ditagih.
                            </p>
                        </div>

                        <div class="overflow-x-auto border-y border-up-border">
                            <table class="w-full text-left text-xs">
                                <thead class="text-up-text-muted uppercase font-semibold tracking-wider border-b border-up-border">
                                    <tr>
                                        <th class="py-2.5 pr-3">Jenis</th>
                                        <th class="py-2.5 pr-3">Item</th>
                                        <th class="py-2.5 px-2 text-center">Qty</th>
                                        <th class="py-2.5 px-2 text-right">Harga</th>
                                        <th class="py-2.5 pl-2 text-right">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-up-border-subtle text-up-text-secondary">
                                    @foreach(($perubahanLingkup['tambah'] ?? []) as $c)
                                        <tr>
                                            <td class="py-2.5 pr-3"><span class="px-2 py-0.5 rounded-full text-xs font-bold bg-emerald-500/12 text-emerald-700 dark:text-emerald-300">TAMBAH</span></td>
                                            <td class="py-2.5 pr-3 font-medium text-up-text">{{ $c['nama'] }}</td>
                                            <td class="py-2.5 px-2 text-center font-mono tabular-nums">{{ $c['qty'] }}</td>
                                            <td class="py-2.5 px-2 text-right font-mono tabular-nums">Rp {{ number_format((float) $c['harga'], 0, ',', '.') }}</td>
                                            <td class="py-2.5 pl-2 text-right font-bold font-mono tabular-nums text-up-text">Rp {{ number_format((float) $c['subtotal'], 0, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                    @foreach(($perubahanLingkup['ubah'] ?? []) as $c)
                                        <tr>
                                            <td class="py-2.5 pr-3"><span class="px-2 py-0.5 rounded-full text-xs font-bold bg-amber-500/12 text-amber-700 dark:text-amber-300">UBAH</span></td>
                                            <td class="py-2.5 pr-3 font-medium text-up-text">{{ $c['nama'] }}</td>
                                            <td class="py-2.5 px-2 text-right font-mono tabular-nums" colspan="2">
                                                Rp {{ number_format((float) $c['estimasi'], 0, ',', '.') }} &rarr; Rp {{ number_format((float) $c['aktual'], 0, ',', '.') }}
                                            </td>
                                            <td class="py-2.5 pl-2 text-right font-bold font-mono tabular-nums text-up-text">Rp {{ number_format((float) $c['aktual'], 0, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                    @foreach(($perubahanLingkup['berkurang'] ?? []) as $c)
                                        <tr>
                                            <td class="py-2.5 pr-3"><span class="px-2 py-0.5 rounded-full text-xs font-bold bg-rose-500/12 text-rose-700 dark:text-rose-300">BERKURANG</span></td>
                                            <td class="py-2.5 pr-3 font-medium text-up-text">{{ $c['nama'] }}</td>
                                            <td class="py-2.5 pl-2 text-right font-mono tabular-nums" colspan="3">
                                                Rp {{ number_format((float) $c['estimasi'], 0, ',', '.') }} &rarr; tidak dikerjakan
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <form action="{{ route('servis.tracking.revisi.approve', $tiket['token_approval']) }}" method="POST" class="pt-1">
                            @csrf
                            <input type="hidden" name="alasan" value="Disetujui perubahan lingkup oleh pelanggan via web tracking">
                            <button type="submit" class="w-full inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-xl bg-up-mint hover:bg-teal-600 text-ink-950 font-bold text-sm shadow-sm transition-colors active:scale-[0.98] min-h-[48px] cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                                <span>Setujui Perubahan Lingkup</span>
                            </button>
                        </form>
                    </div>
                @elseif($adaPerubahan)
                    <div class="py-4 text-xs text-emerald-700 dark:text-emerald-300 font-medium">
                        Perubahan lingkup servis telah disetujui{{ !empty($tiket['revisi_lingkup_disetujui_at']) ? ' pada '.$tiket['revisi_lingkup_disetujui_at'] : '' }}.
                    </div>
                @endif

                {{-- Persetujuan Estimasi Biaya --}}
                @if($tiket['status'] === 'menunggu_approval')
                    <div class="py-5 space-y-4">
                        <div class="flex items-start sm:items-center justify-between flex-wrap gap-3">
                            <div>
                                <span class="inline-block text-xs font-bold text-up-primary uppercase tracking-wider bg-up-primary/12 px-2.5 py-0.5 rounded-full">
                                    Memerlukan Persetujuan Anda
                                </span>
                                <h2 class="text-lg font-bold text-up-text mt-1.5">Persetujuan Estimasi Biaya</h2>
                            </div>
                            <div class="sm:text-right">
                                <span class="text-xs text-up-text-muted block">Total Estimasi</span>
                                <span class="text-2xl font-extrabold font-mono text-up-primary tabular-nums">
                                    Rp {{ number_format((float) ($tiket['estimasi_biaya'] ?? 0), 0, ',', '.') }}
                                </span>
                            </div>
                        </div>

                        @if(!empty($tiket['estimasi_items']))
                            <div class="overflow-x-auto border-y border-up-border">
                                <table class="w-full text-left text-xs">
                                    <thead class="text-up-text-muted uppercase font-semibold tracking-wider border-b border-up-border">
                                        <tr>
                                            <th class="py-2.5 pr-3">Item / Layanan</th>
                                            <th class="py-2.5 px-2 text-center">Tipe</th>
                                            <th class="py-2.5 px-2 text-center">Qty</th>
                                            <th class="py-2.5 px-2 text-right">Harga</th>
                                            <th class="py-2.5 pl-2 text-right">Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-up-border-subtle text-up-text-secondary">
                                        @foreach($tiket['estimasi_items'] as $item)
                                            <tr>
                                                <td class="py-2.5 pr-3 font-medium text-up-text">{{ $item['nama_item'] }}</td>
                                                <td class="py-2.5 px-2 text-center">
                                                    <span class="px-2 py-0.5 rounded-full text-xs font-bold {{ $item['tipe'] === 'part' ? 'bg-amber-500/12 text-amber-700 dark:text-amber-300' : 'bg-indigo-500/12 text-indigo-700 dark:text-indigo-300' }}">
                                                        {{ strtoupper($item['tipe']) }}
                                                    </span>
                                                </td>
                                                <td class="py-2.5 px-2 text-center font-mono tabular-nums">{{ $item['qty'] }}</td>
                                                <td class="py-2.5 px-2 text-right font-mono tabular-nums">Rp {{ number_format((float)$item['harga'], 0, ',', '.') }}</td>
                                                <td class="py-2.5 pl-2 text-right font-bold font-mono tabular-nums text-up-text">Rp {{ number_format((float)$item['subtotal'], 0, ',', '.') }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif

                        <div class="pt-1">
                            <div class="flex flex-col sm:flex-row gap-3">
                                <form action="{{ route('servis.tracking.approve', $tiket['token_approval']) }}" method="POST" class="flex-1">
                                    @csrf
                                    <input type="hidden" name="alasan" value="Disetujui oleh pelanggan via web tracking">
                                    <button type="submit" class="w-full inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-xl bg-up-mint hover:bg-teal-600 text-ink-950 font-bold text-sm shadow-sm transition-colors active:scale-[0.98] min-h-[48px] cursor-pointer">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                        <span>Setujui Estimasi & Lanjutkan Perbaikan</span>
                                    </button>
                                </form>

                                <button type="button" @click="showRejectModal = true" class="sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-3.5 rounded-xl bg-up-bg-surface hover:bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/30 font-semibold text-sm transition-colors active:scale-[0.98] min-h-[48px] cursor-pointer">
                                    Tolak Estimasi
                                </button>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- Batas Waktu Pengerjaan Teknisi --}}
                @if(in_array($tiket['status'], ['dikerjakan', 'qc']) && !empty($tiket['pengerjaan']['pengerjaan_mulai_at']))
                    <div class="py-5">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 {{ $tiket['pengerjaan']['is_overdue'] ? 'bg-rose-500 text-white' : 'bg-up-primary text-up-primary-fg' }}">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </div>
                                <div>
                                    <div class="flex items-center flex-wrap gap-2">
                                        <h3 class="text-xs font-bold uppercase tracking-wider {{ $tiket['pengerjaan']['is_overdue'] ? 'text-rose-600 dark:text-rose-300' : 'text-up-text' }}">
                                            {{ $tiket['pengerjaan']['is_overdue'] ? 'Pengerjaan Melewati Batas Waktu (Overdue)' : 'Sedang Dalam Pengerjaan Teknisi' }}
                                        </h3>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold font-mono {{ $tiket['pengerjaan']['is_overdue'] ? 'bg-rose-500/12 text-rose-700 dark:text-rose-300' : 'bg-up-primary/12 text-up-primary' }}">
                                            SLA: {{ $tiket['pengerjaan']['batas_waktu_menit'] }} Menit
                                        </span>
                                    </div>
                                    <p class="text-xs text-up-text-secondary mt-0.5">
                                        Mulai: <span class="font-medium text-up-text">{{ $tiket['pengerjaan']['pengerjaan_mulai_at'] }}</span>
                                        @if(!empty($tiket['pengerjaan']['pengerjaan_deadline_at']))
                                            • Target Selesai: <span class="font-medium text-up-text">{{ $tiket['pengerjaan']['pengerjaan_deadline_at'] }}</span>
                                        @endif
                                    </p>
                                </div>
                            </div>
                            <div class="sm:text-right shrink-0">
                                @if($tiket['pengerjaan']['is_overdue'])
                                    <span class="text-xs font-bold text-rose-600 dark:text-rose-300 bg-rose-500/12 px-2.5 py-1 rounded-lg">Waktu Habis</span>
                                @else
                                    <span class="text-xs font-bold text-up-primary bg-up-primary/10 px-2.5 py-1 rounded-lg font-mono tabular-nums">
                                        Sisa Waktu: ~{{ $tiket['pengerjaan']['sisa_menit'] }} Menit
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

                {{-- Progres Pengerjaan Unit Real-Time --}}
                @if(!empty($tiket['progress']))
                    <div class="py-5 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-xs font-bold text-up-text-muted uppercase tracking-wider">Progres Pengerjaan Unit</h2>
                            <span class="text-xs font-bold text-emerald-700 dark:text-emerald-300 bg-emerald-500/12 px-2.5 py-0.5 rounded-full font-mono tabular-nums">
                                {{ $tiket['progress'][0]['persentase'] }}% Selesai
                            </span>
                        </div>

                        <div class="w-full bg-up-bg-muted rounded-full h-2 overflow-hidden">
                            <div class="bg-up-mint h-2 rounded-full transition-[width] duration-250 ease-out" style="width: {{ $tiket['progress'][0]['persentase'] }}%"></div>
                        </div>

                        <div class="divide-y divide-up-border-subtle">
                            @foreach($tiket['progress'] as $p)
                                <div class="py-3 first:pt-1 last:pb-0 space-y-1.5">
                                    <div class="flex items-center justify-between gap-2 text-xs">
                                        <div class="flex items-center gap-2 min-w-0">
                                            <span class="px-2 py-0.5 rounded-md text-xs font-bold bg-up-primary/10 text-up-primary font-mono tabular-nums shrink-0">
                                                {{ $p['persentase'] }}%
                                            </span>
                                            <span class="font-bold text-up-text truncate">{{ $p['judul'] }}</span>
                                        </div>
                                        <span class="text-up-text-muted text-xs font-mono tabular-nums shrink-0">{{ $p['waktu'] }}</span>
                                    </div>

                                    @if($p['deskripsi'])
                                        <p class="text-xs text-up-text-secondary leading-relaxed">{{ $p['deskripsi'] }}</p>
                                    @endif

                                    @if(!empty($p['foto']))
                                        <div class="flex flex-wrap gap-2 pt-1">
                                            @foreach($p['foto'] as $fotoItem)
                                                <a href="{{ $fotoItem }}" target="_blank" class="block w-20 h-20 rounded-lg overflow-hidden border border-up-border hover:opacity-90 transition-opacity">
                                                    <img src="{{ $fotoItem }}" alt="Foto Progress" class="w-full h-full object-cover">
                                                </a>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Rincian Komponen & Jasa Terpasang --}}
                @if(in_array($tiket['status'], ['disetujui', 'dikerjakan', 'qc', 'selesai', 'diambil']) && !empty($tiket['items']))
                    <div class="py-5 space-y-3">
                        <h2 class="text-xs font-bold text-up-text-muted uppercase tracking-wider">Rincian Komponen &amp; Jasa Terpasang</h2>
                        <div class="overflow-x-auto border-y border-up-border">
                            <table class="w-full text-left text-xs">
                                <thead class="text-up-text-muted uppercase font-semibold tracking-wider border-b border-up-border">
                                    <tr>
                                        <th class="py-2.5 pr-3">Nama Pekerjaan / Part</th>
                                        <th class="py-2.5 px-2 text-center">Tipe</th>
                                        <th class="py-2.5 px-2 text-center">Qty</th>
                                        <th class="py-2.5 px-2 text-right">Harga</th>
                                        <th class="py-2.5 pl-2 text-right">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-up-border-subtle text-up-text-secondary">
                                    @foreach($tiket['items'] as $item)
                                        <tr>
                                            <td class="py-2.5 pr-3 font-medium text-up-text">{{ $item['nama_item'] }}</td>
                                            <td class="py-2.5 px-2 text-center">
                                                <span class="px-2 py-0.5 rounded-full text-xs font-bold {{ $item['tipe'] === 'part' ? 'bg-amber-500/12 text-amber-700 dark:text-amber-300' : 'bg-indigo-500/12 text-indigo-700 dark:text-indigo-300' }}">
                                                    {{ strtoupper($item['tipe']) }}
                                                </span>
                                            </td>
                                            <td class="py-2.5 px-2 text-center font-mono tabular-nums">{{ $item['qty'] }}</td>
                                            <td class="py-2.5 px-2 text-right font-mono tabular-nums">Rp {{ number_format((float)$item['harga'], 0, ',', '.') }}</td>
                                            <td class="py-2.5 pl-2 text-right font-bold font-mono tabular-nums text-up-text">Rp {{ number_format((float)$item['subtotal'], 0, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                {{-- Garansi Info --}}
                @if($tiket['garansi'])
                    <div class="py-5 flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 {{ $tiket['garansi']['aktif'] ? 'bg-up-mint text-ink-950 font-bold' : 'bg-up-bg-muted text-up-text-muted' }}">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-sm font-bold {{ $tiket['garansi']['aktif'] ? 'text-emerald-600 dark:text-emerald-400' : 'text-up-text' }}">
                                {{ $tiket['garansi']['aktif'] ? 'Unit dalam Masa Garansi Resmi' : 'Garansi Servis Telah Berakhir' }}
                            </p>
                            <p class="text-xs text-up-text-secondary font-mono tabular-nums mt-0.5">
                                Periode: {{ $tiket['garansi']['mulai'] }} s.d. {{ $tiket['garansi']['berakhir'] }}
                            </p>
                        </div>
                    </div>
                @endif

                {{-- Komplain Pasca-Servis --}}
                @if(!empty($tiket['komplain']))
                    <div class="py-5 space-y-2">
                        <div class="flex items-center gap-2">
                            <svg class="w-4 h-4 shrink-0 {{ ($tiket['komplain']['garansi_berlaku'] ?? false) ? 'text-amber-500' : 'text-up-text-muted' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                            </svg>
                            <p class="text-sm font-bold {{ ($tiket['komplain']['garansi_berlaku'] ?? false) ? 'text-amber-600 dark:text-amber-400' : 'text-up-text' }}">
                                Komplain Pasca-Servis
                            </p>
                        </div>
                        <div class="space-y-1 text-xs text-up-text-secondary">
                            @if(!empty($tiket['komplain']['tiket_asal']))
                                <p>Tiket servis asal: <span class="font-mono font-semibold text-up-text">{{ $tiket['komplain']['tiket_asal'] }}</span></p>
                            @endif
                            <p>Status: {{ ($tiket['komplain']['garansi_berlaku'] ?? false) ? 'Dalam masa garansi' : 'Di luar garansi (estimasi berlaku)' }}</p>
                            @if($tiket['komplain']['perbaikan_gratis'] ?? false)
                                <p>Perbaikan gratis: {{ ($tiket['komplain']['gratis_disetujui'] ?? false) ? 'disetujui regulator' : 'menunggu persetujuan regulator' }}</p>
                            @endif
                        </div>
                    </div>
                @endif

                {{-- Timeline Riwayat Status --}}
                @if(!empty($tiket['timeline']))
                    <div class="py-5 space-y-3">
                        <h2 class="text-xs font-bold text-up-text-muted uppercase tracking-wider">Riwayat Status Perbaikan</h2>
                        <div class="relative pl-6 space-y-4 before:content-[''] before:absolute before:left-2 before:top-2 before:bottom-2 before:w-0.5 before:bg-up-border">
                            @foreach($tiket['timeline'] as $log)
                                <div class="relative">
                                    <div class="absolute -left-6 top-1 w-2.5 h-2.5 rounded-full bg-up-primary ring-4 ring-up-bg-surface"></div>
                                    <div class="flex items-center justify-between gap-2 text-xs">
                                        <span class="font-bold text-up-text capitalize">
                                            {{ str_replace('_', ' ', $log['status_ke']) }}
                                        </span>
                                        <span class="text-up-text-muted font-mono tabular-nums shrink-0">{{ $log['created_at'] }}</span>
                                    </div>
                                    @if(!empty($log['catatan']))
                                        <p class="text-xs text-up-text-secondary mt-0.5">{{ $log['catatan'] }}</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @php
                    $cabangTelp = $tiket['cabang']['telepon'] ?? null;
                    $cabangNama = is_array($tiket['cabang'] ?? null) ? ($tiket['cabang']['nama'] ?? '') : ($tiket['cabang'] ?? '');
                    $pesanTanyaAdmin = "Halo Admin {$cabangNama}, saya ingin menanyakan perkembangan servis saya dengan nomor tiket #{$tiket['no_tiket']} ({$tiket['jenis_hp']}).";
                    $waLinkAdmin = \App\Support\WhatsAppHelper::buatLink($cabangTelp, $pesanTanyaAdmin);
                @endphp
                @if($waLinkAdmin)
                    <div class="pt-5 flex justify-center">
                        <a
                            href="{{ $waLinkAdmin }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-2 min-h-[44px] px-5 py-2.5 rounded-xl bg-[#25D366] hover:bg-[#20ba59] text-white font-bold text-xs shadow-sm transition-colors active:scale-[0.98] cursor-pointer no-underline"
                            title="Chat WhatsApp Cabang untuk konsultasi atau tanya info servis"
                        >
                            <svg class="w-4 h-4 fill-current shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M12.032 2c-5.514 0-9.998 4.486-10 10.002 0 1.762.46 3.481 1.335 4.997L2 22l5.126-1.344A9.96 9.96 0 0012.032 22h.004c5.514 0 9.998-4.486 10-10.002A9.93 9.93 0 0019.106 4.93 9.934 9.934 0 0012.032 2zm5.828 14.212c-.245.69-1.425 1.318-1.976 1.402-.503.076-1.139.108-1.838-.116-.424-.135-.968-.315-1.664-.615-2.927-1.264-4.839-4.212-4.985-4.407-.146-.195-1.19-1.584-1.19-3.021 0-1.438.753-2.144 1.02-2.437.268-.292.584-.365.778-.365.195 0 .389.002.56.01.18.009.421-.068.659.503.245.588.831 2.025.904 2.172.073.146.122.317.024.512-.097.195-.146.317-.292.487-.146.17-.307.381-.438.512-.146.146-.299.305-.128.598.17.292.758 1.251 1.628 2.026 1.118.997 2.061 1.306 2.353 1.452.292.146.462.122.633-.073.17-.195.73-.852.925-1.144.195-.292.39-.244.657-.146.268.097 1.703.803 1.995.95.292.146.487.219.56.341.073.121.073.706-.172 1.396z"/>
                            </svg>
                            <span>Tanya Admin Cabang via WhatsApp</span>
                        </a>
                    </div>
                @endif
            </div>
        @else
            <div class="bg-up-bg-surface rounded-3xl border border-up-border shadow-sm p-6 md:p-8 text-center max-w-lg mx-auto">
                <div class="w-14 h-14 rounded-2xl bg-up-primary/10 text-up-primary mx-auto flex items-center justify-center mb-3">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
                <h1 class="font-display font-bold text-up-text text-2xl tracking-tight">Lacak Status Servis Gadget</h1>
                <p class="text-xs sm:text-sm text-up-text-secondary mt-1.5 max-w-sm mx-auto mb-6 leading-relaxed">
                    Masukkan nomor tiket servis dan 5 digit terakhir nomor HP yang didaftarkan untuk memantau perbaikan.
                </p>

                <form action="{{ route('servis.tracking.search') }}" method="POST" class="space-y-4 text-left">
                    @csrf
                    <div>
                        <label for="search_q" class="block text-xs font-semibold text-up-text mb-1.5">
                            Nomor Tiket atau Token Servis <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="text"
                            id="search_q"
                            name="q"
                            value="{{ old('q', request('q')) }}"
                            placeholder="Contoh: SRV-2026-0001 atau token"
                            required
                            autofocus
                            class="ui-input-native w-full px-4 py-2.5 rounded-xl border border-up-border bg-up-bg-input text-up-text text-base sm:text-sm min-h-[44px] focus:outline-none focus:ring-2 focus:ring-up-primary"
                        />
                    </div>

                    <div>
                        <div class="flex items-center justify-between gap-2 mb-1.5">
                            <label for="search_no_hp" class="block text-xs font-semibold text-up-text">
                                5 Digit Terakhir No. HP Terdaftar
                            </label>
                            @if(auth('customer')->check() || auth('web')->check())
                                <span class="text-xs text-emerald-600 dark:text-emerald-400 font-semibold">Akun login terdeteksi</span>
                            @endif
                        </div>
                        <input
                            type="text"
                            id="search_no_hp"
                            name="no_hp"
                            inputmode="numeric"
                            pattern="\d*"
                            maxlength="5"
                            value="{{ old('no_hp') }}"
                            placeholder="Contoh: 56789 (opsional jika sudah login)"
                            class="ui-input-native w-full px-4 py-2.5 rounded-xl border border-up-border bg-up-bg-input text-up-text text-base sm:text-sm min-h-[44px] focus:outline-none focus:ring-2 focus:ring-up-primary"
                        />
                    </div>

                    <button type="submit" class="w-full min-h-[48px] py-3 rounded-xl bg-up-primary hover:bg-up-primary-dark text-up-primary-fg font-bold text-sm shadow-sm transition-colors cursor-pointer active:scale-[0.98]">
                        Lacak Status Servis
                    </button>
                </form>

                @if(!auth('customer')->check() && !auth('web')->check())
                    <div class="mt-5 pt-4 border-t border-up-border-subtle text-xs text-up-text-secondary">
                        Punya akun terdaftar di web?
                        <a href="{{ route('customer.login') }}" class="font-semibold text-up-primary hover:underline">
                            Login di sini
                        </a>
                        untuk tracking otomatis.
                    </div>
                @endif
            </div>
        @endif

        <p class="text-center text-xs text-up-text-muted mt-6">
            <a href="{{ route('shop') }}" class="hover:text-up-primary transition-colors">&larr; Kembali ke Halaman Utama</a>
        </p>

        @if(!empty($tiket) && ($tiket['status'] ?? '') === 'menunggu_approval' && !empty($tiket['token_approval']))
            {{-- Modal Penolakan Estimasi (sibling luar kartu agar tidak nested-cards) --}}
            <div x-show="showRejectModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" style="display: none;">
                <div class="fixed inset-0 bg-slate-950/70" @click="showRejectModal = false"></div>
                <div class="flex min-h-full items-center justify-center p-4">
                    <div class="relative bg-up-bg-surface rounded-2xl max-w-md w-full p-6 shadow-2xl border border-up-border space-y-4 text-left">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="font-bold text-up-text text-base flex items-center gap-2">
                                <svg class="w-5 h-5 text-rose-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                </svg>
                                <span>Tolak Estimasi Biaya</span>
                            </h2>
                            <button type="button" @click="showRejectModal = false" aria-label="Tutup dialog" class="min-w-[44px] min-h-[44px] sm:min-w-[32px] sm:min-h-[32px] text-up-text-muted hover:text-up-text flex items-center justify-center p-1 rounded-lg hover:bg-up-bg-hover transition-colors cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        <p class="text-xs text-up-text-secondary leading-relaxed">
                            Jika Anda menolak estimasi ini, pengerjaan servis tidak dilanjutkan. Berikan alasan penolakan agar teknisi kami dapat mengevaluasi atau memproses pengembalian unit.
                        </p>

                        <form action="{{ route('servis.tracking.reject', $tiket['token_approval']) }}" method="POST" class="space-y-4" x-data="{ alasanPilihan: '', alasanCustom: '' }">
                            @csrf
                            <div class="space-y-2">
                                <label class="block text-xs font-semibold text-up-text">Pilih Alasan Penolakan</label>
                                <div class="space-y-1.5">
                                    @foreach([
                                        'Biaya perbaikan melebihi anggaran / budget',
                                        'Ingin mempertimbangkan atau membandingkan dulu',
                                        'Waktu pengerjaan terlalu lama',
                                        'Unit berencana diganti baru',
                                        'Lainnya (tulis alasan kustom di bawah)'
                                    ] as $opsi)
                                        <label class="flex items-center gap-2.5 p-2.5 rounded-xl border border-up-border hover:bg-up-bg-hover cursor-pointer text-xs transition-colors">
                                            <input
                                                type="radio"
                                                name="opsi_radio"
                                                value="{{ $opsi }}"
                                                x-model="alasanPilihan"
                                                @change="if (alasanPilihan !== 'Lainnya (tulis alasan kustom di bawah)') { alasanCustom = alasanPilihan; }"
                                                class="text-rose-600 focus:ring-rose-500"
                                            />
                                            <span class="text-up-text font-medium">{{ $opsi }}</span>
                                        </label>
                                    @endforeach
                                </div>

                                <label class="block text-xs font-semibold text-up-text pt-1">Rincian / Catatan Alasan</label>
                                <textarea
                                    name="alasan"
                                    rows="2"
                                    required
                                    x-model="alasanCustom"
                                    placeholder="Tuliskan catatan alasan penolakan..."
                                    class="ui-input-native w-full text-base sm:text-xs rounded-xl border border-up-border bg-up-bg-input text-up-text p-2.5 focus:border-rose-500 focus:ring-1 focus:ring-rose-500 outline-none"
                                ></textarea>
                            </div>

                            <div class="flex justify-end gap-2 pt-2">
                                <button type="button" @click="showRejectModal = false" class="min-h-[44px] sm:min-h-[38px] px-4 py-2 text-xs font-semibold text-up-text-secondary hover:bg-up-bg-hover rounded-xl cursor-pointer">
                                    Batal
                                </button>
                                <button type="submit" class="min-h-[44px] sm:min-h-[38px] px-4 py-2 text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 rounded-xl shadow-sm cursor-pointer">
                                    Konfirmasi Tolak
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    </div>

    @livewireScripts
</body>
</html>
