<?php

namespace App\Modules\Crm\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Crm\Models\Pelanggan;
use App\Modules\Crm\Models\VoucherCode;
use App\Modules\Crm\Services\KonfigurasiService;
use App\Modules\Crm\Services\VoucherService;
use App\Modules\Notifikasi\Services\NotificationService;
use App\Modules\Rbac\Models\Cabang;
use App\Modules\Wms\Services\QrCodeService;
use App\Support\NomorTeleponIndonesia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicVoucherController extends Controller
{
    public function show(
        string $kode,
        VoucherService $voucherService,
        QrCodeService $qrCodeService,
        KonfigurasiService $konfigurasiService
    ): View {
        $clean = $voucherService->normalisasiKode($kode);
        $voucherCode = VoucherCode::with('campaign')->where('kode', $clean)->first();
        $campaign = $voucherCode?->campaign;
        $header = $konfigurasiService->getPrintHeader();

        $cabangs = collect();
        if ($campaign) {
            $cabangs = ! empty($campaign->cabang_ids)
                ? Cabang::whereIn('id', $campaign->cabang_ids)->where('is_active', true)->get()
                : Cabang::where('is_active', true)->get();
        }

        $qrSvg = $voucherCode ? $qrCodeService->generateSvg($voucherService->qrPayload($clean), 200, 4) : '';
        session(['pending_voucher_code' => $clean]);

        return view('modules.crm.public-voucher', [
            'kode' => $clean,
            'voucherCode' => $voucherCode,
            'campaign' => $campaign,
            'header' => $header,
            'cabangs' => $cabangs,
            'qrSvg' => $qrSvg,
        ]);
    }

    public function claimLead(
        Request $request,
        string $kode,
        VoucherService $voucherService,
        NotificationService $notifService,
        KonfigurasiService $konfigurasiService
    ): RedirectResponse {
        $validated = $request->validate([
            'nama' => 'required|string|max:120',
            'telepon' => 'required|string|min:8|max:25',
        ], [
            'nama.required' => 'Nama wajib diisi.',
            'telepon.required' => 'Nomor WhatsApp wajib diisi.',
        ]);

        $clean = $voucherService->normalisasiKode($kode);
        $voucherCode = VoucherCode::with('campaign')->where('kode', $clean)->first();
        $campaign = $voucherCode?->campaign;

        if (! $voucherCode || ! $campaign || ! $campaign->isSedangBerlaku()) {
            return back()->with('error', 'Voucher tidak ditemukan atau sudah tidak berlaku.');
        }

        $telepon = NomorTeleponIndonesia::standar($validated['telepon']);
        if ($telepon === '') {
            return back()->with('error', 'Format nomor WhatsApp tidak valid.');
        }

        $pelanggan = Pelanggan::firstOrCreate(
            ['telepon' => $telepon],
            [
                'nama' => trim($validated['nama']),
                'tipe_konsumen' => 'retail',
                'status' => 'aktif',
                'catatan_approval' => "Lead halaman publik voucher {$clean}",
            ]
        );

        $nilaiText = $campaign->tipe_potongan === 'persen'
            ? rtrim(rtrim(number_format((float) $campaign->nilai_potongan, 2, '.', ''), '0'), '.').'%'
            : 'Rp '.number_format((float) $campaign->nilai_potongan, 0, ',', '.');
        $expiredText = $campaign->berakhir_at?->format('d M Y H:i') ?? '-';
        $brandName = $konfigurasiService->getBrandName();

        $notifService->kirim(
            'wa',
            $telepon,
            "Voucher {$brandName}: {$clean}",
            "Halo {$pelanggan->nama}, kode voucher Anda: {$clean} ({$nilaiText}, s/d {$expiredText}).",
            [
                'pelanggan_id' => $pelanggan->id,
                'audience' => 'pelanggan',
                'kategori' => 'crm',
                'wa_template' => 'voucher_klaim_lead',
                'wa_vars' => [
                    'nama' => $pelanggan->nama,
                    'kode_voucher' => $clean,
                    'nilai_voucher' => $nilaiText,
                    'expired_voucher' => $expiredText,
                    'link_voucher' => url('/v/'.$clean),
                    'nama_toko' => $brandName,
                ],
            ]
        );

        session(['pending_voucher_code' => $clean]);

        return back()->with('success', 'Voucher berhasil disimpan dan dikirim ke WhatsApp Anda! Tunjukkan QR ini ke kasir saat berbelanja.');
    }
}
