<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Modules\Crm\Models\Pelanggan;
use App\Modules\Notifikasi\Services\NotificationService;
use App\Support\NomorTeleponIndonesia;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Kirim WA dari node toko lewat gateway cloud yang sudah terkonfigurasi.
 * Dilindungi verify.sync — hanya node hybrid terpercaya yang bisa memanggil.
 */
class InternalWaController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tujuan' => 'required|string|max:30',
            'judul' => 'required|string|max:255',
            'konten' => 'nullable|string|max:5000',
            'payload' => 'required|array',
            'payload.wa_template' => 'nullable|string|max:100',
            'payload.wa_judul' => 'nullable|string|max:255',
            'payload.wa_vars' => 'nullable|array',
            'payload.kategori' => 'nullable|string|max:50',
            'payload.audience' => 'nullable|in:pelanggan,staf',
            'payload.pelanggan_sync_uuid' => 'nullable|string|max:100',
            'payload.izinkan_pelanggan_baru' => 'nullable|boolean',
        ]);

        $payload = $data['payload'];
        $audience = $payload['audience'] ?? 'pelanggan';
        $telepon = NomorTeleponIndonesia::standar($data['tujuan']);
        if ($telepon === '') {
            return response()->json([
                'success' => false, 'data' => null, 'message' => 'Nomor tujuan tidak valid.',
            ], 422);
        }

        if ($audience === 'pelanggan') {
            $pelanggan = null;
            if (! empty($payload['pelanggan_sync_uuid'])) {
                $pelanggan = Pelanggan::where('sync_uuid', $payload['pelanggan_sync_uuid'])->first();
            }
            if (! $pelanggan) {
                foreach (NomorTeleponIndonesia::kandidat($telepon) as $kandidat) {
                    $pelanggan = Pelanggan::where('telepon', $kandidat)->first();
                    if ($pelanggan) {
                        break;
                    }
                }
            }
            if (! $pelanggan) {
                // Tiket walk-in sering punya nama/telepon tanpa master pelanggan.
                // Node terpercaya boleh mengirim notifikasi tanpa pelanggan_id.
                if (! ($payload['izinkan_pelanggan_baru'] ?? false)) {
                    return response()->json([
                        'success' => false, 'data' => null, 'message' => 'Pelanggan tujuan tidak ditemukan di cloud.',
                    ], 422);
                }
            } else {
                $payload['pelanggan_id'] = $pelanggan->id;
            }
            unset($payload['pelanggan_sync_uuid']);
        } else {
            $staf = false;
            foreach (NomorTeleponIndonesia::kandidat($telepon) as $kandidat) {
                if (User::where('phone', $kandidat)->exists()) {
                    $staf = true;
                    break;
                }
            }
            if (! $staf) {
                return response()->json([
                    'success' => false, 'data' => null, 'message' => 'Nomor staf tidak terdaftar di cloud.',
                ], 422);
            }
        }

        $payload['audience'] = $audience;
        $payload['_dari_cloud'] = true;

        $log = app(NotificationService::class)->kirim(
            'wa',
            $telepon,
            $data['judul'],
            $data['konten'] ?? '',
            $payload
        );

        return response()->json([
            'success' => true,
            'data' => ['notifikasi_id' => $log?->id],
            'message' => 'WA dikirim dari cloud.',
        ]);
    }
}
