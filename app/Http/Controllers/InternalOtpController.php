<?php

namespace App\Http\Controllers;

use App\Modules\Crm\Services\PelangganService;
use App\Modules\Notifikasi\Jobs\KirimOtpWaJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class InternalOtpController extends Controller
{
    public function send(Request $request): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'min:9', 'max:20'],
            'purpose' => ['nullable', 'string', 'max:30'],
        ]);

        $phone = app(PelangganService::class)->normalizePhone($data['phone']);
        if ($phone === '') {
            return response()->json([
                'success' => false,
                'message' => 'Nomor telepon tidak valid.',
            ], 422);
        }
        $purpose = $data['purpose'] ?? 'register';

        $rateKey = 'otp:send:'.$phone;
        if (RateLimiter::tooManyAttempts($rateKey, 3)) {
            return response()->json([
                'success' => false,
                'message' => 'Terlalu banyak permintaan OTP. Coba lagi nanti.',
            ], 429);
        }
        RateLimiter::hit($rateKey, 300);

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $key = 'otp:'.$purpose.':'.$phone;

        Cache::put($key, [
            'hash' => Hash::make($otp),
            'attempts' => 0,
        ], now()->addMinutes(5));

        // [AUDIT] Kirim WA lewat queue — request tidak boleh blokir 15 detik
        // menunggu gateway. Error gateway tidak dibalikkan ke caller (bocor URL/host).
        KirimOtpWaJob::dispatch($phone, $otp, $purpose);

        return response()->json([
            'success' => true,
            'message' => 'Kode OTP sedang dikirim.',
            'expires_in' => 300,
        ]);
    }

    public function verify(Request $request): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'min:9', 'max:20'],
            'code' => ['required', 'string', 'size:6'],
            'purpose' => ['nullable', 'string', 'max:30'],
        ]);

        $phone = app(PelangganService::class)->normalizePhone($data['phone']);
        $purpose = $data['purpose'] ?? 'register';
        $key = 'otp:'.$purpose.':'.$phone;

        $cached = Cache::get($key);
        if (! is_array($cached)) {
            return response()->json([
                'success' => false,
                'message' => 'OTP kadaluarsa atau belum diminta.',
            ], 422);
        }

        if (($cached['attempts'] ?? 0) >= 5) {
            Cache::forget($key);

            return response()->json([
                'success' => false,
                'message' => 'Terlalu banyak percobaan. Minta OTP baru.',
            ], 429);
        }

        if (! Hash::check(trim((string) $data['code']), (string) ($cached['hash'] ?? ''))) {
            $cached['attempts'] = ($cached['attempts'] ?? 0) + 1;
            Cache::put($key, $cached, now()->addMinutes(5));

            return response()->json([
                'success' => false,
                'message' => 'Kode OTP salah.',
            ], 422);
        }

        Cache::forget($key);

        return response()->json([
            'success' => true,
            'message' => 'OTP valid.',
        ]);
    }
}
