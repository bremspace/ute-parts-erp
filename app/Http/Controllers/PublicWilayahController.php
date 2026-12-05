<?php

namespace App\Http\Controllers;

use App\Modules\Crm\Services\IndonesiaRegionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Endpoint publik untuk dropdown wilayah pada form registrasi member. */
class PublicWilayahController extends Controller
{
    public function provinsi(): JsonResponse
    {
        return $this->ok($this->options(app(IndonesiaRegionService::class)->provinces()));
    }

    public function kabupaten(Request $request): JsonResponse
    {
        $data = $request->validate(['provinsi_id' => 'required|string|max:20']);

        return $this->ok($this->options(app(IndonesiaRegionService::class)->regencies($data['provinsi_id'])));
    }

    public function kecamatan(Request $request): JsonResponse
    {
        $data = $request->validate(['kota_id' => 'required|string|max:20']);

        return $this->ok($this->options(app(IndonesiaRegionService::class)->districts($data['kota_id'])));
    }

    public function kodePos(Request $request): JsonResponse
    {
        $data = $request->validate(['kode_pos' => 'required|string|max:10']);
        $wilayah = app(IndonesiaRegionService::class)->byPostalCode($data['kode_pos']);
        if ($wilayah === null) {
            return response()->json(['success' => false, 'data' => null, 'message' => 'Kode pos tidak ditemukan.'], 404);
        }

        return $this->ok($this->withNames($wilayah));
    }

    public function terdekat(Request $request): JsonResponse
    {
        $data = $request->validate([
            'lat' => 'required|numeric|min:-90|max:90',
            'lon' => 'required|numeric|min:-180|max:180',
        ]);
        $wilayah = app(IndonesiaRegionService::class)->nearest((float) $data['lat'], (float) $data['lon']);
        if ($wilayah === null) {
            return response()->json(['success' => false, 'data' => null, 'message' => 'Wilayah tidak ditemukan.'], 404);
        }

        return $this->ok($this->withNames($wilayah));
    }

    private function withNames(array $wilayah): array
    {
        $service = app(IndonesiaRegionService::class);

        return $wilayah + [
            'provinsi' => $service->name($wilayah['provinsi_id'] ?? null),
            'kota' => $service->name($wilayah['kota_id'] ?? null),
            'kecamatan' => $service->name($wilayah['kecamatan_id'] ?? null),
        ];
    }

    private function options(array $options): array
    {
        return array_map(
            static fn (string $id, string $nama): array => ['id' => $id, 'nama' => $nama],
            array_keys($options),
            array_values($options)
        );
    }

    private function ok(array $data): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $data, 'message' => '']);
    }
}
