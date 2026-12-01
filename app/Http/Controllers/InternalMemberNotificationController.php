<?php

namespace App\Http\Controllers;

use App\Modules\Crm\Models\Pelanggan;
use App\Modules\Crm\Services\PelangganService;
use App\Modules\Notifikasi\Services\NotificationService;
use App\Support\NomorTeleponIndonesia;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Terima notifikasi konsumen dari node toko lalu kirim dari cloud.
 * Dilindungi middleware verify.sync (HMAC) — sama seperti endpoint OTP.
 */
class InternalMemberNotificationController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tujuan' => 'nullable|string|max:30',
            'judul' => 'required|string|max:255',
            'konten' => 'nullable|string|max:5000',
            'payload' => 'required|array',
            'payload.wa_template' => 'nullable|string|max:100',
            'payload.wa_judul' => 'nullable|string|max:255',
            'payload.wa_vars' => 'nullable|array',
            'payload.kategori' => 'nullable|string|max:50',
            'payload.pelanggan_sync_uuid' => 'nullable|string|max:100',
            'kampanye_broadcast_id' => 'nullable|integer',
        ]);

        $payload = $data['payload'];
        $pelanggan = null;

        if (! empty($payload['pelanggan_sync_uuid'])) {
            $pelanggan = Pelanggan::where('sync_uuid', $payload['pelanggan_sync_uuid'])->first();
        }

        if (! $pelanggan && ! empty($data['tujuan'])) {
            foreach (NomorTeleponIndonesia::kandidat($data['tujuan']) as $kandidat) {
                $pelanggan = Pelanggan::where('telepon', $kandidat)->first();
                if ($pelanggan) {
                    break;
                }
            }
        }

        if (! $pelanggan) {
            return response()->json([
                'success' => false,
                'data' => null,
                'message' => 'Pelanggan tidak ditemukan di cloud.',
            ], 422);
        }

        $payload['audience'] = 'pelanggan';
        $payload['_dari_cloud'] = true; // cegah delegasi ulang ke dirinya sendiri
        $payload['pelanggan_id'] = $pelanggan->id;
        unset($payload['pelanggan_sync_uuid']);

        $log = app(NotificationService::class)->kirim(
            'wa',
            $pelanggan->telepon,
            $data['judul'],
            $data['konten'] ?? '',
            $payload,
            $data['kampanye_broadcast_id'] ?? null
        );

        return response()->json([
            'success' => true,
            'data' => ['notifikasi_id' => $log?->id],
            'message' => 'Notifikasi dikirim dari cloud.',
        ]);
    }

    /** Bangkitkan kode aktivasi di cloud supaya link & WA-nya langsung valid. */
    public function activationCode(Request $request): JsonResponse
    {
        $data = $request->validate([
            'telepon' => 'nullable|string|max:30',
            'pelanggan_sync_uuid' => 'nullable|string|max:100',
        ]);

        $pelanggan = null;
        if (! empty($data['pelanggan_sync_uuid'])) {
            $pelanggan = Pelanggan::where('sync_uuid', $data['pelanggan_sync_uuid'])->first();
        }
        if (! $pelanggan && ! empty($data['telepon'])) {
            foreach (NomorTeleponIndonesia::kandidat($data['telepon']) as $kandidat) {
                $pelanggan = Pelanggan::where('telepon', $kandidat)->first();
                if ($pelanggan) {
                    break;
                }
            }
        }
        if (! $pelanggan) {
            return response()->json([
                'success' => false,
                'data' => null,
                'message' => 'Pelanggan tidak ditemukan di cloud.',
            ], 422);
        }

        // Di cloud, buatKodeAktivasi kirim WA memakai URL publik cloud.
        $kode = app(PelangganService::class)->buatKodeAktivasi($pelanggan);

        return response()->json([
            'success' => true,
            'data' => ['kode' => $kode],
            'message' => 'Kode aktivasi dibuat di cloud.',
        ]);
    }
}
