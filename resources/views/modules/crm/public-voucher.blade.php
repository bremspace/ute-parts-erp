<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $campaign ? $campaign->nama.' — ' : '' }}{{ $header['nama_toko'] ?? 'BREMSPACE' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased flex items-center justify-center p-4">
    <div class="w-full max-w-md space-y-4">
        <div class="text-center">
            <p class="text-xs font-bold uppercase tracking-widest text-indigo-600">{{ $header['nama_toko'] ?? 'BREMSPACE' }}</p>
            <p class="text-[11px] text-slate-500">{{ $header['slogan'] ?? '' }}</p>
        </div>

        @if(session('success'))
            <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium">
                {{ session('error') }}
            </div>
        @endif

        @if(! $voucherCode || ! $campaign)
            <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center shadow-sm space-y-2">
                <h1 class="text-lg font-bold text-slate-900">Voucher Tidak Ditemukan</h1>
                <p class="text-xs text-slate-500">Kode <span class="font-mono font-bold">{{ $kode }}</span> tidak terdaftar atau sudah dihapus.</p>
                <a href="/shop" class="inline-flex items-center justify-center mt-4 px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold min-h-[44px] active:scale-[0.97] transition-transform duration-150">
                    Belanja di Katalog
                </a>
            </div>
        @else
            @php
                $aktif = $campaign->isSedangBerlaku() && $voucherCode->status === 'aktif';
                $sisa = $campaign->sisaKuota();
                $potongan = $campaign->tipe_potongan === 'persen'
                    ? rtrim(rtrim(number_format((float) $campaign->nilai_potongan, 2, '.', ''), '0'), '.').'%'
                    : 'Rp '.number_format((float) $campaign->nilai_potongan, 0, ',', '.');
            @endphp
            <div class="bg-white rounded-3xl border border-slate-200 shadow-xl overflow-hidden" x-data="{ copied: false }">
                <div class="bg-gradient-to-br from-indigo-600 via-indigo-700 to-slate-900 text-white p-6 text-center space-y-1.5">
                    <span class="inline-block px-3 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wide {{ $aktif ? 'bg-emerald-500/25 text-emerald-200' : 'bg-rose-500/25 text-rose-200' }}">
                        {{ $aktif ? 'Voucher Aktif' : 'Tidak Aktif / Berakhir' }}
                    </span>
                    <p class="text-4xl font-extrabold text-amber-400 pt-1 tabular-nums tracking-tight">{{ $potongan }}</p>
                    <h1 class="text-base font-bold text-white">{{ $campaign->nama }}</h1>
                    @if($campaign->max_diskon_nominal)
                        <p class="text-[11px] text-indigo-100/80">Maksimal potongan Rp {{ number_format((float) $campaign->max_diskon_nominal, 0, ',', '.') }}</p>
                    @endif
                </div>

                {{-- Ticket perforation divider --}}
                <div class="relative flex items-center px-4">
                    <div class="w-4 h-4 -ml-6 rounded-full bg-slate-100 border-r border-slate-200"></div>
                    <div class="flex-1 border-t-2 border-dashed border-slate-200"></div>
                    <div class="w-4 h-4 -mr-6 rounded-full bg-slate-100 border-l border-slate-200"></div>
                </div>

                <div class="p-6 text-center space-y-4">
                    <div class="inline-block p-3.5 rounded-2xl bg-white border border-slate-200 shadow-inner">
                        {!! $qrSvg !!}
                    </div>
                    <div>
                        <p class="text-[11px] text-slate-500 uppercase tracking-wider font-semibold">Kode Voucher</p>
                        <button type="button" @click="navigator.clipboard.writeText(@js($kode)); copied=true; setTimeout(()=>copied=false,1500)" class="mt-1 inline-flex items-center gap-2 px-4 py-1.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 cursor-pointer active:scale-[0.97] transition-transform duration-150">
                            <span class="font-mono text-2xl font-extrabold tracking-widest text-indigo-600">{{ $kode }}</span>
                            <span class="text-[11px] font-semibold text-indigo-500" x-show="!copied">Salin</span>
                            <span class="text-[11px] font-semibold text-emerald-600" x-show="copied" x-cloak>Tersalin!</span>
                        </button>
                    </div>

                    <div class="grid grid-cols-2 gap-2 text-left text-[11px] bg-slate-50 p-3.5 rounded-2xl border border-slate-200">
                        <div>
                            <span class="text-slate-500 block">Min. Belanja</span>
                            <strong class="tabular-nums text-slate-900">{{ $campaign->min_belanja > 0 ? 'Rp '.number_format((float) $campaign->min_belanja, 0, ',', '.') : 'Tanpa minimal' }}</strong>
                        </div>
                        <div>
                            <span class="text-slate-500 block">Sisa Kuota</span>
                            <strong class="tabular-nums text-slate-900">{{ $sisa !== null ? number_format($sisa).' klaim' : 'Tersedia' }}</strong>
                        </div>
                        <div class="col-span-2">
                            <span class="text-slate-500 block">Berlaku s/d</span>
                            <strong class="text-slate-900">{{ $campaign->berakhir_at?->format('d M Y H:i') ?? '-' }}</strong>
                        </div>
                        @if($cabangs->isNotEmpty())
                            <div class="col-span-2">
                                <span class="text-slate-500 block">Cabang Berlaku</span>
                                <strong class="text-slate-900">{{ $cabangs->pluck('nama')->implode(', ') }}</strong>
                            </div>
                        @endif
                    </div>

                    @if($campaign->deskripsi)
                        <p class="text-[11px] text-slate-600 text-left leading-relaxed">{{ $campaign->deskripsi }}</p>
                    @endif

                    @if($aktif)
                        <form method="POST" action="{{ route('voucher.claim-lead', ['kode' => $kode]) }}" class="space-y-2.5 text-left pt-3 border-t border-slate-200">
                            @csrf
                            <p class="text-xs font-bold text-slate-800">Simpan ke WhatsApp (Untuk Klaim di Kasir)</p>
                            <input type="text" name="nama" required placeholder="Nama lengkap Anda" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm sm:text-xs min-h-[44px] focus:outline-none focus:ring-2 focus:ring-emerald-500" />
                            <input type="tel" name="telepon" required placeholder="Nomor WhatsApp (0812...)" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm sm:text-xs min-h-[44px] focus:outline-none focus:ring-2 focus:ring-emerald-500" />
                            <button type="submit" class="w-full rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs min-h-[44px] cursor-pointer active:scale-[0.97] transition-transform duration-150">
                                Simpan &amp; Kirim ke WhatsApp
                            </button>
                        </form>
                    @endif

                    @if(in_array('marketplace', $campaign->kanal_berlaku ?? [], true))
                        <a href="/cart?voucher={{ $kode }}" class="flex items-center justify-center w-full rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs py-3 min-h-[44px] active:scale-[0.97] transition-transform duration-150">
                            Gunakan di Web Marketplace
                        </a>
                    @endif
                </div>
            </div>
        @endif
    </div>
</body>
</html>
