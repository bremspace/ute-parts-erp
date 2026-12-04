<?php

namespace App\Modules\Crm\Livewire;

use App\Modules\Crm\Models\TierMembership;
use App\Modules\Crm\Models\VoucherCampaign;
use App\Modules\Crm\Models\VoucherCode;
use App\Modules\Crm\Models\VoucherRedemption;
use App\Modules\Crm\Services\KonfigurasiService;
use App\Modules\Crm\Services\VoucherService;
use App\Modules\Pos\Models\Transaksi;
use App\Modules\Rbac\Models\Cabang;
use App\Modules\Wms\Services\QrCodeService;
use App\Traits\ParsesNominal;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VoucherManager extends Component
{
    use ParsesNominal;
    use WithPagination;

    public string $search = '';

    public string $filterStatus = '';

    public string $filterSumber = '';

    // Modal Buat Voucher
    public bool $showFormModal = false;

    public string $nama = '';

    public string $deskripsi = '';

    public string $modeKode = 'single_public'; // single_public | unique_batch

    public string $kodeUtama = '';

    public string $kodePrefix = 'BREM';

    public int $jumlahKode = 25;

    public string $tipePotongan = 'nominal'; // nominal | persen

    public string $nilaiPotongan = '20000';

    public string $maxDiskonNominal = '';

    public string $minBelanja = '0';

    public string $kuotaTotal = '100';

    public int $batasPerPelanggan = 1;

    public string $targetAudiens = 'semua'; // semua | member_only | non_member_only | tier_tertentu

    /** @var array<int, int|string> */
    public array $targetTierIds = [];

    public bool $izinkanResellerAgen = false;

    public bool $bisaDigabungTier = false;

    public bool $bisaDigabungPartai = false;

    public bool $bisaDigabungPoin = false;

    /** @var array<int, string> */
    public array $kanalBerlaku = ['pos', 'marketplace', 'servis'];

    /** @var array<int, int|string> */
    public array $cabangIds = [];

    public bool $khususPelangganBaru = false;

    public string $sumberKampanye = 'instagram';

    public string $mulaiAt = '';

    public string $berakhirAt = '';

    public string $jamMulai = '';

    public string $jamSelesai = '';

    // Modal QR & Poster
    public bool $showQrModal = false;

    public ?int $qrCampaignId = null;

    public string $qrKode = '';

    public string $qrUrl = '';

    public string $qrSvg = '';

    public string $qrJudul = '';

    public string $qrPotonganLabel = '';

    public string $qrMasaBerlaku = '';

    public string $qrDeskripsi = '';

    public string $qrNamaToko = 'BREMSPACE';

    // Modal Detail & ROI
    public bool $showDetailModal = false;

    public ?int $detailCampaignId = null;

    public function mount(): void
    {
        $this->mulaiAt = now()->format('Y-m-d\TH:i');
        $this->berakhirAt = now()->addDays(30)->format('Y-m-d\TH:i');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterStatus(): void
    {
        $this->resetPage();
    }

    public function updatingFilterSumber(): void
    {
        $this->resetPage();
    }

    public function bukaModalBuat(): void
    {
        abort_unless($this->boleh('voucher.create'), 403, 'Anda tidak memiliki izin membuat voucher.');

        $this->reset([
            'nama', 'deskripsi', 'kodeUtama', 'maxDiskonNominal',
            'targetTierIds', 'izinkanResellerAgen', 'bisaDigabungTier',
            'bisaDigabungPartai', 'bisaDigabungPoin', 'cabangIds',
            'khususPelangganBaru', 'jamMulai', 'jamSelesai',
        ]);
        $this->modeKode = 'single_public';
        $this->kodePrefix = 'BREM';
        $this->jumlahKode = 25;
        $this->tipePotongan = 'nominal';
        $this->nilaiPotongan = '20000';
        $this->minBelanja = '0';
        $this->kuotaTotal = '100';
        $this->batasPerPelanggan = 1;
        $this->targetAudiens = 'semua';
        $this->kanalBerlaku = ['pos', 'marketplace', 'servis'];
        $this->sumberKampanye = 'instagram';
        $this->mulaiAt = now()->format('Y-m-d\TH:i');
        $this->berakhirAt = now()->addDays(30)->format('Y-m-d\TH:i');
        $this->kodeUtama = app(VoucherService::class)->generateKodeAcak('BREM', 5);
        $this->showFormModal = true;
    }

    public function generateKodePreview(): void
    {
        $this->kodeUtama = app(VoucherService::class)->generateKodeAcak($this->kodePrefix ?: 'BREM', 5);
    }

    public function simpanVoucher(): void
    {
        abort_unless($this->boleh('voucher.create'), 403, 'Anda tidak memiliki izin membuat voucher.');

        $this->validate([
            'nama' => 'required|string|max:150',
            'modeKode' => 'required|in:single_public,unique_batch',
            'tipePotongan' => 'required|in:nominal,persen',
            'kanalBerlaku' => 'required|array|min:1',
            'mulaiAt' => 'required|date',
            'berakhirAt' => 'required|date|after:mulaiAt',
        ], [
            'nama.required' => 'Nama kampanye voucher wajib diisi.',
            'kanalBerlaku.required' => 'Pilih minimal 1 kanal berlaku.',
            'berakhirAt.after' => 'Tanggal berakhir harus lebih besar dari tanggal mulai.',
        ]);

        $nilai = (float) $this->parseNominal($this->nilaiPotongan);
        $maxDiskon = $this->maxDiskonNominal !== '' ? (float) $this->parseNominal($this->maxDiskonNominal) : null;
        $minBelanja = (float) $this->parseNominal($this->minBelanja);
        $kuota = $this->kuotaTotal !== '' ? (int) $this->parseNominal($this->kuotaTotal) : null;

        try {
            $user = auth()->user();
            $campaign = app(VoucherService::class)->buatKampanye([
                'nama' => $this->nama,
                'deskripsi' => $this->deskripsi ?: null,
                'mode_kode' => $this->modeKode,
                'kode_utama' => $this->modeKode === 'single_public' ? $this->kodeUtama : null,
                'kode_prefix' => $this->kodePrefix ?: null,
                'jumlah_kode' => $this->jumlahKode,
                'tipe_potongan' => $this->tipePotongan,
                'nilai_potongan' => $nilai,
                'max_diskon_nominal' => $maxDiskon,
                'min_belanja' => $minBelanja,
                'kuota_total' => $kuota,
                'batas_per_pelanggan' => $this->batasPerPelanggan,
                'target_audiens' => $this->targetAudiens,
                'target_tier_ids' => $this->targetAudiens === 'tier_tertentu' ? array_map('intval', $this->targetTierIds) : null,
                'izinkan_reseller_agen' => $this->izinkanResellerAgen,
                'bisa_digabung_tier' => $this->bisaDigabungTier,
                'bisa_digabung_partai' => $this->bisaDigabungPartai,
                'bisa_digabung_poin' => $this->bisaDigabungPoin,
                'kanal_berlaku' => $this->kanalBerlaku,
                'cabang_ids' => $this->cabangIds !== [] ? array_map('intval', $this->cabangIds) : null,
                'cabang_pembuat_id' => session('cabang_id'),
                'khusus_pelanggan_baru' => $this->khususPelangganBaru,
                'sumber_kampanye' => $this->sumberKampanye ?: null,
                'mulai_at' => $this->mulaiAt,
                'berakhir_at' => $this->berakhirAt,
                'jam_mulai' => $this->jamMulai ?: null,
                'jam_selesai' => $this->jamSelesai ?: null,
            ], $user);

            $this->showFormModal = false;
            $pesan = $campaign->status === 'menunggu_approval'
                ? "Voucher '{$campaign->nama}' disimpan & menunggu persetujuan Owner (melewati plafon/Margin Guard)."
                : "Voucher '{$campaign->nama}' berhasil dibuat dan aktif.";

            $this->dispatch('alert', ['type' => 'success', 'message' => $pesan]);

            if ($campaign->mode_kode === 'single_public' && $campaign->status === 'aktif') {
                $this->bukaQrModal($campaign->id);
            }
        } catch (ValidationException $e) {
            $firstMsg = collect($e->errors())->flatten()->first() ?? 'Validasi gagal.';
            $this->dispatch('alert', ['type' => 'error', 'message' => (string) $firstMsg]);
        }
    }

    public function bukaQrModal(int $campaignId): void
    {
        $campaign = VoucherCampaign::with('codes')->findOrFail($campaignId);
        $kode = $campaign->kode_utama ?: ($campaign->codes->first()?->kode ?? '-');
        $url = app(VoucherService::class)->qrPayload($kode);

        $this->qrCampaignId = $campaign->id;
        $this->qrKode = $kode;
        $this->qrUrl = $url;
        $this->qrSvg = app(QrCodeService::class)->generateSvg($url, 220, 4);
        $this->qrJudul = $campaign->nama;
        $this->qrPotonganLabel = $campaign->tipe_potongan === 'persen'
            ? 'DISKON '.rtrim(rtrim(number_format((float) $campaign->nilai_potongan, 2, '.', ''), '0'), '.').'%'
            : 'POTONGAN Rp '.number_format((float) $campaign->nilai_potongan, 0, ',', '.');
        $this->qrMasaBerlaku = 'Berlaku s/d '.($campaign->berakhir_at?->format('d M Y') ?? '-');
        $this->qrDeskripsi = $campaign->deskripsi ?: ($campaign->min_belanja > 0 ? 'Min. belanja Rp '.number_format((float) $campaign->min_belanja, 0, ',', '.') : 'Tanpa minimal belanja');
        $this->qrNamaToko = app(KonfigurasiService::class)->getBrandName();
        $this->showQrModal = true;
    }

    public function bukaDetailModal(int $campaignId): void
    {
        $this->detailCampaignId = $campaignId;
        $this->showDetailModal = true;
    }

    public function togglePause(int $campaignId): void
    {
        abort_unless($this->boleh('voucher.edit'), 403, 'Anda tidak memiliki izin mengubah status voucher.');

        $campaign = VoucherCampaign::findOrFail($campaignId);
        $this->pastikanAksesCabang($campaign);

        if (! in_array($campaign->status, ['aktif', 'dijeda'], true)) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Hanya voucher berstatus aktif atau dijeda yang dapat diubah.']);

            return;
        }

        $baru = $campaign->status === 'aktif' ? 'dijeda' : 'aktif';
        $campaign->update(['status' => $baru]);

        $this->dispatch('alert', [
            'type' => 'success',
            'message' => "Voucher '{$campaign->nama}' sekarang berstatus {$baru}.",
        ]);
    }

    public function hapusCampaign(int $campaignId): void
    {
        abort_unless($this->boleh('voucher.delete'), 403, 'Anda tidak memiliki izin menghapus voucher.');

        $campaign = VoucherCampaign::findOrFail($campaignId);
        $this->pastikanAksesCabang($campaign);

        if ($campaign->redemptions()->whereIn('status', ['reserved', 'claimed'])->exists()) {
            $campaign->update(['status' => 'dijeda']);
            $this->dispatch('alert', ['type' => 'info', 'message' => 'Voucher sudah pernah dipakai sehingga dinonaktifkan (tidak dihapus demi audit).']);

            return;
        }

        $campaign->delete();
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Kampanye voucher berhasil dihapus.']);
    }

    public function exportCsv(int $campaignId): StreamedResponse
    {
        abort_unless($this->boleh('voucher.view'), 403);

        $campaign = VoucherCampaign::findOrFail($campaignId);
        $this->pastikanAksesCabang($campaign);

        $voucherService = app(VoucherService::class);
        $filename = 'voucher-codes-'.$campaign->id.'-'.now()->format('YmdHis').'.csv';

        return response()->streamDownload(function () use ($campaign, $voucherService): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fputcsv($out, ['Kode', 'Status', 'Terpakai', 'Max Pakai', 'URL QR']);
            VoucherCode::where('voucher_campaign_id', $campaign->id)
                ->orderBy('id')
                ->chunk(200, function ($rows) use ($out, $voucherService): void {
                    foreach ($rows as $row) {
                        fputcsv($out, [
                            $row->kode,
                            $row->status,
                            $row->terpakai_count,
                            $row->max_pakai ?? 'Tak Terbatas',
                            $voucherService->qrPayload($row->kode),
                        ]);
                    }
                });
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function sebarkanKeBroadcast(int $campaignId): void
    {
        $this->dispatch('crm:buka-broadcast-voucher', voucherCampaignId: $campaignId);
    }

    protected function boleh(string $permission): bool
    {
        $user = auth()->user();

        return $user && (isSuperAdminOrOwner($user) || $user->can($permission));
    }

    protected function pastikanAksesCabang(VoucherCampaign $campaign): void
    {
        $user = auth()->user();
        if (! $user || $user->hasRole(['super-admin', 'owner', 'marketing'])) {
            return;
        }
        $cabangId = session('cabang_id');
        if ($cabangId && ! empty($campaign->cabang_ids) && ! in_array((int) $cabangId, array_map('intval', $campaign->cabang_ids), true)) {
            abort(403, 'Voucher ini milik cabang lain.');
        }
    }

    public function render(): View
    {
        $user = auth()->user();
        $isGlobalRole = $user && $user->hasRole(['super-admin', 'owner', 'marketing', 'finance']);
        $activeCabangId = session('cabang_id');

        $query = VoucherCampaign::with(['creator', 'cabangPembuat'])
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($sub) => $sub->where('nama', 'like', $term)->orWhere('kode_utama', 'like', $term)->orWhere('kode_prefix', 'like', $term));
            })
            ->when($this->filterStatus !== '', fn ($q) => $q->where('status', $this->filterStatus))
            ->when($this->filterSumber !== '', fn ($q) => $q->where('sumber_kampanye', $this->filterSumber))
            ->when(! $isGlobalRole && $activeCabangId, function ($q) use ($activeCabangId) {
                $q->where(fn ($sub) => $sub->where('cabang_pembuat_id', (int) $activeCabangId)->orWhereJsonContains('cabang_ids', (int) $activeCabangId));
            })
            ->latest();

        $campaigns = $query->paginate(12);

        $bulanIni = now()->startOfMonth();
        $kpi = [
            'aktif' => VoucherCampaign::where('status', 'aktif')->count(),
            'klaim_bulan_ini' => VoucherRedemption::where('status', 'claimed')->where('claimed_at', '>=', $bulanIni)->count(),
            'total_diskon' => (float) VoucherRedemption::where('status', 'claimed')->where('claimed_at', '>=', $bulanIni)->sum('nilai_diskon'),
            'omzet_voucher' => (float) Transaksi::whereNotNull('voucher_campaign_id')->whereIn('status', ['selesai', 'lunas'])->where('created_at', '>=', $bulanIni)->sum('total_akhir'),
        ];

        $nilaiNum = (float) $this->parseNominal($this->nilaiPotongan);
        $maxNum = $this->maxDiskonNominal !== '' ? (float) $this->parseNominal($this->maxDiskonNominal) : null;
        $guardrailPreview = $this->showFormModal && $nilaiNum > 0
            ? app(VoucherService::class)->evaluasiGuardrail($this->tipePotongan, $nilaiNum, $maxNum)
            : ['butuh_approval' => false, 'melewati_margin_guard' => false, 'alasan' => null];

        $detailCampaign = null;
        $detailCodes = collect();
        $detailRedemptions = collect();
        $detailStats = ['omzet' => 0.0, 'diskon' => 0.0, 'roi_persen' => 0.0];

        if ($this->showDetailModal && $this->detailCampaignId) {
            $detailCampaign = VoucherCampaign::with(['creator', 'approver'])->find($this->detailCampaignId);
            if ($detailCampaign) {
                $detailCodes = VoucherCode::where('voucher_campaign_id', $detailCampaign->id)->limit(50)->get();
                $detailRedemptions = VoucherRedemption::with(['pelanggan', 'cabang'])
                    ->where('voucher_campaign_id', $detailCampaign->id)
                    ->latest()
                    ->limit(30)
                    ->get();
                $omzet = (float) Transaksi::where('voucher_campaign_id', $detailCampaign->id)->whereIn('status', ['selesai', 'lunas'])->sum('total_akhir');
                $diskon = (float) VoucherRedemption::where('voucher_campaign_id', $detailCampaign->id)->where('status', 'claimed')->sum('nilai_diskon');
                $detailStats = [
                    'omzet' => $omzet,
                    'diskon' => $diskon,
                    'biaya_rasio' => $omzet > 0 ? round(($diskon / $omzet) * 100, 1) : 0.0,
                ];
            }
        }

        return view('modules.crm.livewire.voucher-manager', [
            'campaigns' => $campaigns,
            'kpi' => $kpi,
            'tiers' => TierMembership::where('is_active', true)->orderBy('urutan')->get(),
            'cabangs' => Cabang::where('is_active', true)->orderBy('nama')->get(),
            'guardrailPreview' => $guardrailPreview,
            'isGlobalRole' => $isGlobalRole,
            'detailCampaign' => $detailCampaign,
            'detailCodes' => $detailCodes,
            'detailRedemptions' => $detailRedemptions,
            'detailStats' => $detailStats,
            'ruleOf100Hint' => $this->tipePotongan === 'persen'
                ? 'Rule of 100: Persentase (%) paling efektif untuk item/belanja di bawah Rp 100.000.'
                : 'Rule of 100: Nominal (Rp) terasa lebih besar untuk keranjang bernilai di atas Rp 100.000.',
        ]);
    }
}
