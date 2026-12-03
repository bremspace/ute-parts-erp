<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kebijakan Privasi — {{ config('app.name', 'UTEParts') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('icons/icon.svg') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F8FAFC] text-ink-900 font-sans antialiased min-h-screen">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 py-10 space-y-6">
        <div class="flex items-center justify-between gap-4">
            <x-prism.logo size="sm" :with-text="true" mode="light" :href="route('shop')" />
            <a href="{{ route('shop') }}" class="text-xs font-semibold text-up-primary hover:underline">← Kembali ke katalog</a>
        </div>

        <div class="p-6 rounded-2xl bg-white border border-ink-100 shadow-sm space-y-4 text-sm leading-relaxed">
            <h1 class="text-xl font-bold text-ink-900">Kebijakan Privasi</h1>
            <p class="text-ink-600">Kami mengumpulkan hanya data yang diperlukan untuk layanan akun member, transaksi, loyalitas, dan komunikasi toko.</p>

            <div>
                <h2 class="font-bold text-ink-800 mb-1">Data yang dikumpulkan</h2>
                <ul class="list-disc pl-5 text-ink-600 space-y-1">
                    <li>Nama, nomor WhatsApp, email, alamat, dan tanggal lahir (bila diisi).</li>
                    <li>Nomor identitas dan foto identitas <strong>opsional</strong>, hanya bila Anda berikan.</li>
                    <li>Kode OTP untuk verifikasi nomor, kata sandi dalam bentuk hash, dan token sesi perangkat.</li>
                    <li>Riwayat transaksi, poin loyalitas, dan tier keanggotaan.</li>
                </ul>
            </div>

            <div>
                <h2 class="font-bold text-ink-800 mb-1">Penggunaan data</h2>
                <p class="text-ink-600">Data dipakai untuk membuat dan mengamankan akun, mengirim OTP/notifikasi layanan, mencatat transaksi & poin, serta keperluan administrasi toko. Kami tidak menjual data pribadi Anda.</p>
            </div>

            <div>
                <h2 class="font-bold text-ink-800 mb-1">Penyimpanan & keamanan</h2>
                <p class="text-ink-600">Data disimpan di sistem internal toko dengan pembatasan akses. Kata sandi dan kode aktivasi disimpan dalam bentuk hash. Akses akun dapat dihentikan dari halaman Akun & Membership.</p>
            </div>

            <div>
                <h2 class="font-bold text-ink-800 mb-1">Hubungi kami</h2>
                <p class="text-ink-600">Untuk pertanyaan, koreksi data, atau penghapusan akun, hubungi CS toko melalui nomor yang tercantum di katalog.</p>
            </div>

            <p class="text-[11px] text-ink-400 pt-2 border-t border-ink-100">Terakhir diperbarui: {{ date('Y-m-d') }}</p>
        </div>
    </div>
</body>
</html>
