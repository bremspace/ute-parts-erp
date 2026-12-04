<?php

namespace App\Modules\Crm\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Crm\Models\VoucherCampaign;
use App\Modules\Crm\Models\VoucherCode;
use App\Modules\Crm\Services\VoucherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VoucherController extends Controller
{
    public function __construct(
        protected VoucherService $voucherService
    ) {}

    private function success(mixed $data = null, string $message = '', int $code = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $data,
            'message' => $message,
        ], $code);
    }

    private function error(string $message = '', int $code = 400, mixed $data = null): JsonResponse
    {
        return response()->json([
            'success' => false,
            'data' => $data,
            'message' => $message,
        ], $code);
    }

    // [API: VOUCHER-01]
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $isGlobal = $user && $user->hasRole(['super-admin', 'owner', 'marketing', 'finance']);
        $cabangId = session('cabang_id');

        $rows = VoucherCampaign::withCount('codes')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->when(! $isGlobal && $cabangId, fn ($q) => $q->where('cabang_pembuat_id', (int) $cabangId))
            ->latest()
            ->paginate(20);

        return $this->success($rows, 'Daftar kampanye voucher berhasil dimuat.');
    }

    // [API: VOUCHER-02]
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:150',
            'mode_kode' => 'required|in:single_public,unique_batch',
            'kode_utama' => 'nullable|string|max:40',
            'kode_prefix' => 'nullable|string|max:30',
            'jumlah_kode' => 'nullable|integer|min:1|max:5000',
            'tipe_potongan' => 'required|in:nominal,persen',
            'nilai_potongan' => 'required|numeric|min:1',
            'max_diskon_nominal' => 'nullable|numeric|min:0',
            'min_belanja' => 'nullable|numeric|min:0',
            'kuota_total' => 'nullable|integer|min:1',
            'batas_per_pelanggan' => 'nullable|integer|min:1',
            'kanal_berlaku' => 'nullable|array',
            'mulai_at' => 'nullable|date',
            'berakhir_at' => 'nullable|date',
        ]);

        $campaign = $this->voucherService->buatKampanye(
            array_merge($validated, ['cabang_pembuat_id' => session('cabang_id')]),
            $request->user()
        );

        return $this->success($campaign, 'Kampanye voucher berhasil dibuat.', 201);
    }

    // [API: VOUCHER-03]
    public function show(int $id): JsonResponse
    {
        $campaign = VoucherCampaign::with(['codes' => fn ($q) => $q->limit(100), 'redemptions' => fn ($q) => $q->latest()->limit(50)])
            ->findOrFail($id);

        return $this->success($campaign, 'Detail kampanye voucher berhasil dimuat.');
    }

    // [API: VOUCHER-04]
    public function update(Request $request, int $id): JsonResponse
    {
        $campaign = VoucherCampaign::findOrFail($id);
        $validated = $request->validate([
            'status' => 'sometimes|in:aktif,dijeda',
            'kuota_total' => 'sometimes|nullable|integer|min:1',
            'berakhir_at' => 'sometimes|date',
        ]);

        $campaign->update($validated);

        return $this->success($campaign->fresh(), 'Kampanye voucher berhasil diperbarui.');
    }

    // [API: VOUCHER-05]
    public function destroy(int $id): JsonResponse
    {
        $campaign = VoucherCampaign::findOrFail($id);
        if ($campaign->redemptions()->whereIn('status', ['reserved', 'claimed'])->exists()) {
            $campaign->update(['status' => 'dijeda']);

            return $this->success($campaign, 'Kampanye sudah dipakai sehingga dijeda (tidak dihapus).');
        }

        $campaign->delete();

        return $this->success(null, 'Kampanye voucher berhasil dihapus.');
    }

    // [API: VOUCHER-06]
    public function generateCodes(Request $request, int $id): JsonResponse
    {
        $campaign = VoucherCampaign::findOrFail($id);
        $jumlah = (int) $request->input('jumlah', 10);
        $created = $this->voucherService->generateBatchCodes($campaign, $jumlah);

        return $this->success(['generated' => $created], "{$created} kode unik berhasil ditambahkan.");
    }

    // [API: VOUCHER-07]
    public function export(int $id): StreamedResponse
    {
        $campaign = VoucherCampaign::findOrFail($id);

        return response()->streamDownload(function () use ($campaign): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fputcsv($out, ['Kode', 'Status', 'Terpakai', 'Max Pakai', 'URL QR']);
            VoucherCode::where('voucher_campaign_id', $campaign->id)
                ->orderBy('id')
                ->chunk(200, function ($rows) use ($out): void {
                    foreach ($rows as $row) {
                        fputcsv($out, [
                            $row->kode,
                            $row->status,
                            $row->terpakai_count,
                            $row->max_pakai ?? 'Tak Terbatas',
                            $this->voucherService->qrPayload($row->kode),
                        ]);
                    }
                });
            fclose($out);
        }, 'voucher-'.$campaign->id.'.csv', ['Content-Type' => 'text/csv']);
    }

    // [API: VOUCHER-08]
    public function validateCode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kode' => 'required|string|max:255',
            'kanal' => 'nullable|in:pos,marketplace,servis',
            'cabang_id' => 'nullable|integer',
            'pelanggan_id' => 'nullable|integer',
            'klaim_telepon' => 'nullable|string|max:30',
            'subtotal' => 'required|numeric|min:0',
            'items' => 'nullable|array',
        ]);

        $res = $this->voucherService->validateAndCalculate($validated['kode'], $validated);
        if (! $res['valid']) {
            return $this->error($res['message'], 422);
        }

        return $this->success([
            'kode' => $res['code']?->kode,
            'campaign_id' => $res['campaign']?->id,
            'nilai_diskon' => $res['nilai_diskon'],
            'eligible_subtotal' => $res['eligible_subtotal'],
        ], $res['message']);
    }

    // [API: VOUCHER-09]
    public function accountVouchers(Request $request): JsonResponse
    {
        $customer = auth('customer')->user();
        if (! $customer) {
            return $this->error('Unauthorized', 401);
        }

        $personal = VoucherCode::with('campaign')
            ->where('assigned_pelanggan_id', $customer->id)
            ->where('status', 'aktif')
            ->get();

        return $this->success($personal, 'Daftar voucher member berhasil dimuat.');
    }
}
