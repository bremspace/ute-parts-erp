<?php

namespace App\Http\Controllers;

use App\Models\CustomerPasswordReset;
use App\Modules\Crm\Models\Pelanggan;
use App\Modules\Crm\Services\PelangganService;
use App\Modules\Notifikasi\Services\NotificationService;
use App\Modules\Notifikasi\Services\WhatsAppGatewayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** Reset kata sandi mandiri member: OTP WhatsApp → link unik sekali pakai. */
class CustomerPasswordResetController extends Controller
{
    public function showRequest()
    {
        return view('auth.customer-forgot-password');
    }

    public function sendOtp(Request $request)
    {
        $service = app(PelangganService::class);
        $teleponRule = implode('|', array_filter(
            explode('|', (string) $service->rules()['telepon']),
            static fn (string $rule): bool => ! str_starts_with($rule, 'unique:')
        ));

        try {
            $validated = Validator::make($request->only(['telepon']), ['telepon' => $teleponRule], $service->messages())->validate();
        } catch (ValidationException $e) {
            return back()->withInput($request->only('telepon'))->withErrors($e->validator);
        }

        $telepon = $service->normalizePhone($validated['telepon']);
        if ($telepon === '' || strlen($telepon) > 15) {
            return back()->withInput($request->only('telepon'))->withErrors(['telepon' => 'Nomor WhatsApp tidak valid.']);
        }

        $pelanggan = $service->cariUntukLogin($telepon);
        if (! $pelanggan) {
            return back()->withInput($request->only('telepon'))->withErrors([
                'telepon' => 'Nomor tidak terdaftar sebagai member. Silakan daftar terlebih dahulu.',
            ]);
        }

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        session(['customer_reset_pending' => [
            'telepon' => $telepon,
            'otp_hash' => Hash::make($otp),
            'verified' => false,
            'expires_at' => now()->addMinutes(5)->toDateTimeString(),
            'attempts' => 0,
        ]]);

        $kirim = app(WhatsAppGatewayService::class)->kirim(
            $telepon,
            'Kode OTP atur ulang kata sandi Anda: '.$otp.'. Berlaku 5 menit.'
        );
        if (! ($kirim['ok'] ?? false)) {
            session()->forget('customer_reset_pending');

            return back()->withInput($request->only('telepon'))->withErrors([
                'telepon' => 'Gagal mengirim OTP: '.($kirim['error'] ?? 'gateway WA tidak tersedia.'),
            ]);
        }

        return redirect()->route('customer.password.request')->with('info', 'Kode OTP dikirim ke WhatsApp Anda. Masukkan 6 digit kode di bawah.');
    }

    public function verifyOtp(Request $request)
    {
        $pending = session('customer_reset_pending');
        if (! is_array($pending) || empty($pending['expires_at']) || now()->gt($pending['expires_at'])) {
            session()->forget('customer_reset_pending');

            return redirect()->route('customer.password.request')->withErrors(['otp' => 'Sesi verifikasi habis. Silakan minta kode baru.']);
        }
        if (($pending['attempts'] ?? 0) >= 5) {
            session()->forget('customer_reset_pending');

            return redirect()->route('customer.password.request')->withErrors(['otp' => 'Terlalu banyak percobaan. Silakan minta kode baru.']);
        }

        $otp = trim((string) $request->input('otp'));
        if (! Hash::check($otp, (string) ($pending['otp_hash'] ?? ''))) {
            $pending['attempts'] = ($pending['attempts'] ?? 0) + 1;
            session(['customer_reset_pending' => $pending]);

            return back()->withErrors(['otp' => 'Kode OTP salah.']);
        }

        $pelanggan = app(PelangganService::class)->cariUntukLogin($pending['telepon']);
        if (! $pelanggan) {
            session()->forget('customer_reset_pending');

            return redirect()->route('customer.password.request')->withErrors(['telepon' => 'Member tidak ditemukan.']);
        }

        session()->forget('customer_reset_pending');
        $this->kirimLink($pelanggan);

        return redirect()->route('customer.password.request')->with('info', 'Nomor terverifikasi. Link unik untuk membuat kata sandi baru telah dikirim ke WhatsApp Anda.');
    }

    public function resendOtp(Request $request)
    {
        $pending = session('customer_reset_pending');
        if (! is_array($pending) || empty($pending['expires_at']) || now()->gt($pending['expires_at'])) {
            session()->forget('customer_reset_pending');

            return redirect()->route('customer.password.request')->withErrors(['telepon' => 'Sesi habis. Silakan mulai lagi.']);
        }

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $pending['otp_hash'] = Hash::make($otp);
        $pending['attempts'] = 0;
        $pending['expires_at'] = now()->addMinutes(5)->toDateTimeString();
        session(['customer_reset_pending' => $pending]);

        $kirim = app(WhatsAppGatewayService::class)->kirim(
            (string) $pending['telepon'],
            'Kode OTP baru: '.$otp.'. Berlaku 5 menit.'
        );
        if (! ($kirim['ok'] ?? false)) {
            return back()->withErrors(['otp' => 'Gagal mengirim ulang OTP.']);
        }

        return back()->with('info', 'Kode OTP baru telah dikirim.');
    }

    public function showResetForm(Request $request, ?string $token = null)
    {
        return view('auth.customer-reset-password', ['token' => $token ?: (string) $request->query('token', '')]);
    }

    public function resetPassword(Request $request)
    {
        $data = $request->validate([
            'token' => 'required|string|size:64',
            'password' => 'required|string|min:8|confirmed',
        ], [
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $hash = hash('sha256', $data['token']);
        $reset = CustomerPasswordReset::where('token_hash', $hash)->first();
        if (! $reset || $reset->used_at !== null || now()->gt($reset->expires_at)) {
            return back()->withInput($request->except(['password', 'password_confirmation']))->withErrors([
                'token' => 'Link tidak valid atau sudah kedaluwarsa. Silakan minta link baru.',
            ]);
        }

        $pelanggan = $reset->pelanggan;
        if (! $pelanggan) {
            return back()->withErrors(['token' => 'Akun member tidak ditemukan.']);
        }

        $pelanggan->update(['password' => Hash::make($data['password'])]);
        $reset->update(['used_at' => now()]);

        return Redirect::route('customer.login')->with('info', 'Kata sandi berhasil dibuat. Silakan masuk dengan kata sandi baru Anda.');
    }

    private function kirimLink(Pelanggan $pelanggan): void
    {
        $token = bin2hex(random_bytes(32));
        $expires = now()->addMinutes(30);
        CustomerPasswordReset::create([
            'pelanggan_id' => $pelanggan->id,
            'token_hash' => hash('sha256', $token),
            'expires_at' => $expires,
        ]);

        app(NotificationService::class)->kirim(
            'wa',
            $pelanggan->telepon,
            'Link Atur Ulang Kata Sandi',
            '',
            [
                'pelanggan_id' => $pelanggan->id,
                'audience' => 'pelanggan',
                'kategori' => 'membership',
                'wa_template' => 'member_reset_password_link',
                'wa_judul' => 'Link Atur Ulang Kata Sandi',
                'wa_vars' => [
                    'nama' => $pelanggan->nama,
                    'url_reset' => route('customer.password.reset', ['token' => $token], true),
                    'berlaku_sampai' => $expires->format('d M Y H:i'),
                    'nama_toko' => config('app.name', 'UTEParts'),
                ],
            ]
        );
    }
}
