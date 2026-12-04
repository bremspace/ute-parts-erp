<?php

namespace App\Modules\Crm\Services;

use App\Models\User;
use App\Modules\Crm\Models\Pelanggan;
use App\Modules\Crm\Models\VoucherCampaign;
use App\Modules\Crm\Models\VoucherCode;
use App\Modules\Crm\Models\VoucherRedemption;
use App\Modules\Pos\Models\Transaksi;
use App\Modules\Servis\Models\Voucher as GoodwillVoucher;
use App\Modules\Workflow\Models\ApprovalRule;
use App\Modules\Workflow\Services\ApprovalService;
use App\Support\NomorTeleponIndonesia;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VoucherService
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct(
        protected KonfigurasiService $konfigurasiService,
        protected ApprovalService $approvalService,
    ) {}

    public function normalisasiKode(string $raw): string
    {
        $clean = strtoupper(trim($raw));
        // Jika URL (/v/{kode}), ambil segmen terakhir
        if (str_starts_with($clean, 'HTTP://') || str_starts_with($clean, 'HTTPS://')) {
            $path = parse_url($raw, PHP_URL_PATH);
            if (is_string($path) && $path !== '') {
                $segments = array_values(array_filter(explode('/', trim($path, '/'))));
                if ($segments !== []) {
                    $clean = strtoupper(trim(urldecode((string) end($segments))));
                }
            }
        }

        return (string) preg_replace('/[^A-Z0-9_-]/', '', $clean);
    }

    public function qrPayload(string $kode): string
    {
        return url('/v/'.$this->normalisasiKode($kode));
    }

    public function generateKodeAcak(?string $prefix = null, int $randomLength = 6): string
    {
        $prefixClean = $prefix !== null ? (string) preg_replace('/[^A-Z0-9]/', '', strtoupper(trim($prefix))) : '';
        $alphabetLen = strlen(self::ALPHABET);

        for ($attempt = 0; $attempt < 25; $attempt++) {
            $rand = '';
            for ($i = 0; $i < $randomLength; $i++) {
                $rand .= self::ALPHABET[random_int(0, $alphabetLen - 1)];
            }
            $candidate = $prefixClean !== '' ? "{$prefixClean}-{$rand}" : "BREM-{$rand}";

            if (! $this->kodeSudahDipakai($candidate)) {
                return $candidate;
            }
        }

        return ($prefixClean !== '' ? $prefixClean : 'BREM').'-'.strtoupper(bin2hex(random_bytes(4)));
    }

    public function kodeSudahDipakai(string $kode): bool
    {
        return VoucherCode::where('kode', $kode)->exists()
            || VoucherCampaign::where('kode_utama', $kode)->exists()
            || GoodwillVoucher::where('kode', $kode)->exists();
    }

    /**
     * Evaluasi apakah kampanye voucher memicu Margin Guard atau melampaui plafon auto-approve.
     *
     * @return array{butuh_approval: bool, melewati_margin_guard: bool, alasan: ?string}
     */
    public function evaluasiGuardrail(string $tipePotongan, float $nilaiPotongan, ?float $maxDiskonNominal = null): array
    {
        $maxAutoPersen = (float) ($this->konfigurasiService->get('voucher_auto_approve_max_persen') ?? 15.0);
        $maxAutoNominal = (float) ($this->konfigurasiService->get('voucher_auto_approve_max_nominal') ?? 100000.0);
        $wajibMarginApproval = filter_var(
            $this->konfigurasiService->get('voucher_wajib_approval_jika_margin_warning') ?? true,
            FILTER_VALIDATE_BOOLEAN
        );

        $ringkasan = $this->konfigurasiService->getRingkasanPotonganSistem();
        $totalPotonganEksisting = (float) ($ringkasan['total_potongan_persen'] ?? 0.0);

        $melewatiMargin = false;
        $alasan = [];

        if ($tipePotongan === 'persen') {
            if ($nilaiPotongan > $maxAutoPersen) {
                $alasan[] = "Potongan {$nilaiPotongan}% melebihi batas auto-approve ({$maxAutoPersen}%)";
            }
            if (($totalPotonganEksisting + $nilaiPotongan) > 50.0) {
                $melewatiMargin = true;
                $alasan[] = 'Akumulasi potongan dengan sistem berisiko menembus Margin Guard (>50%)';
            }
        } else {
            if ($nilaiPotongan > $maxAutoNominal) {
                $alasan[] = 'Potongan Rp '.number_format($nilaiPotongan, 0, ',', '.').' melebihi batas auto-approve (Rp '.number_format($maxAutoNominal, 0, ',', '.').')';
            }
        }

        $butuhApproval = count($alasan) > 0 && ($wajibMarginApproval || ! $melewatiMargin);

        return [
            'butuh_approval' => $butuhApproval,
            'melewati_margin_guard' => $melewatiMargin,
            'alasan' => $alasan !== [] ? implode('; ', $alasan) : null,
        ];
    }

    /**
     * Buat kampanye voucher beserta kode awal (single_public atau unique_batch).
     *
     * @param  array<string, mixed>  $data
     */
    public function buatKampanye(array $data, User $pembuat): VoucherCampaign
    {
        $modeKode = (string) ($data['mode_kode'] ?? 'single_public');
        $tipePotongan = (string) ($data['tipe_potongan'] ?? 'nominal');
        $nilaiPotongan = (float) ($data['nilai_potongan'] ?? 0);

        if (! in_array($modeKode, ['single_public', 'unique_batch'], true)) {
            throw ValidationException::withMessages(['mode_kode' => 'Mode kode voucher tidak valid.']);
        }
        if (! in_array($tipePotongan, ['nominal', 'persen'], true)) {
            throw ValidationException::withMessages(['tipe_potongan' => 'Tipe potongan harus nominal atau persen.']);
        }
        if ($nilaiPotongan <= 0 || ($tipePotongan === 'persen' && $nilaiPotongan > 100)) {
            throw ValidationException::withMessages(['nilai_potongan' => 'Nilai potongan tidak valid.']);
        }

        $kodeUtama = null;
        if ($modeKode === 'single_public') {
            $rawKode = (string) ($data['kode_utama'] ?? '');
            $kodeUtama = $rawKode !== '' ? $this->normalisasiKode($rawKode) : $this->generateKodeAcak($data['kode_prefix'] ?? null);
            if (strlen($kodeUtama) < 4 || strlen($kodeUtama) > 35) {
                throw ValidationException::withMessages(['kode_utama' => 'Kode voucher harus 4–35 karakter alfanumerik.']);
            }
            if ($this->kodeSudahDipakai($kodeUtama)) {
                throw ValidationException::withMessages(['kode_utama' => "Kode voucher '{$kodeUtama}' sudah digunakan."]);
            }
        }

        $jumlahBatch = $modeKode === 'unique_batch' ? max(1, min(5000, (int) ($data['jumlah_kode'] ?? 1))) : null;
        $kuotaTotal = $modeKode === 'unique_batch'
            ? $jumlahBatch
            : (isset($data['kuota_total']) && $data['kuota_total'] !== '' ? max(1, (int) $data['kuota_total']) : null);

        // Scoping cabang untuk admin-toko (manager cabang)
        $isOwnerOrMarketing = $pembuat->hasRole(['super-admin', 'owner', 'marketing']);
        $cabangPembuatId = isset($data['cabang_pembuat_id']) ? (int) $data['cabang_pembuat_id'] : null;
        $cabangIds = $data['cabang_ids'] ?? null;
        if (! $isOwnerOrMarketing) {
            if ($cabangPembuatId) {
                $cabangIds = [$cabangPembuatId];
            } else {
                $userCabangIds = $pembuat->cabangs()->pluck('cabang_id')->map(fn ($id) => (int) $id)->all();
                if ($userCabangIds !== []) {
                    $cabangIds = $userCabangIds;
                    $cabangPembuatId = $userCabangIds[0];
                }
            }
        }

        $mulaiAt = isset($data['mulai_at']) ? Carbon::parse($data['mulai_at']) : now();
        $berakhirAt = isset($data['berakhir_at']) ? Carbon::parse($data['berakhir_at']) : now()->addDays(30);
        if ($berakhirAt->lessThanOrEqualTo($mulaiAt)) {
            throw ValidationException::withMessages(['berakhir_at' => 'Tanggal berakhir harus lebih besar dari tanggal mulai.']);
        }

        $maxDiskon = isset($data['max_diskon_nominal']) && $data['max_diskon_nominal'] !== ''
            ? (float) $data['max_diskon_nominal']
            : null;

        $guardrail = $this->evaluasiGuardrail($tipePotongan, $nilaiPotongan, $maxDiskon);
        $canAutoApprove = $pembuat->hasRole(['super-admin', 'owner']) || $pembuat->can('voucher.approve');

        $statusAwal = (string) ($data['status'] ?? 'aktif');
        if ($statusAwal !== 'draft') {
            $statusAwal = ($guardrail['butuh_approval'] && ! $canAutoApprove) ? 'menunggu_approval' : 'aktif';
        }

        return DB::transaction(function () use (
            $data,
            $pembuat,
            $modeKode,
            $kodeUtama,
            $tipePotongan,
            $nilaiPotongan,
            $maxDiskon,
            $kuotaTotal,
            $jumlahBatch,
            $cabangIds,
            $cabangPembuatId,
            $mulaiAt,
            $berakhirAt,
            $guardrail,
            $canAutoApprove,
            $statusAwal
        ) {
            $campaign = VoucherCampaign::create([
                'kode_prefix' => $data['kode_prefix'] ?? null,
                'kode_utama' => $kodeUtama,
                'nama' => (string) $data['nama'],
                'deskripsi' => $data['deskripsi'] ?? null,
                'mode_kode' => $modeKode,
                'tipe_potongan' => $tipePotongan,
                'nilai_potongan' => $nilaiPotongan,
                'max_diskon_nominal' => $maxDiskon,
                'min_belanja' => (float) ($data['min_belanja'] ?? 0),
                'kuota_total' => $kuotaTotal,
                'kuota_terpakai' => 0,
                'batas_per_pelanggan' => max(1, (int) ($data['batas_per_pelanggan'] ?? 1)),
                'target_audiens' => (string) ($data['target_audiens'] ?? 'semua'),
                'target_tier_ids' => $data['target_tier_ids'] ?? null,
                'izinkan_reseller_agen' => (bool) ($data['izinkan_reseller_agen'] ?? false),
                'bisa_digabung_tier' => (bool) ($data['bisa_digabung_tier'] ?? false),
                'bisa_digabung_partai' => (bool) ($data['bisa_digabung_partai'] ?? false),
                'bisa_digabung_poin' => (bool) ($data['bisa_digabung_poin'] ?? false),
                'kanal_berlaku' => $data['kanal_berlaku'] ?? ['pos', 'marketplace', 'servis'],
                'cabang_ids' => $cabangIds,
                'kategori_ids' => $data['kategori_ids'] ?? null,
                'produk_ids' => $data['produk_ids'] ?? null,
                'exclude_produk_ids' => $data['exclude_produk_ids'] ?? null,
                'khusus_pelanggan_baru' => (bool) ($data['khusus_pelanggan_baru'] ?? false),
                'sumber_kampanye' => $data['sumber_kampanye'] ?? null,
                'mulai_at' => $mulaiAt,
                'berakhir_at' => $berakhirAt,
                'hari_berlaku' => $data['hari_berlaku'] ?? null,
                'jam_mulai' => $data['jam_mulai'] ?? null,
                'jam_selesai' => $data['jam_selesai'] ?? null,
                'status' => $statusAwal,
                'melewati_margin_guard' => $guardrail['melewati_margin_guard'],
                'created_by' => $pembuat->id,
                'cabang_pembuat_id' => $cabangPembuatId,
                'approved_by' => ($statusAwal === 'aktif' && $canAutoApprove) ? $pembuat->id : null,
                'approved_at' => ($statusAwal === 'aktif' && $canAutoApprove) ? now() : null,
            ]);

            if ($modeKode === 'single_public') {
                VoucherCode::create([
                    'voucher_campaign_id' => $campaign->id,
                    'kode' => (string) $kodeUtama,
                    'max_pakai' => $kuotaTotal,
                    'terpakai_count' => 0,
                    'status' => 'aktif',
                ]);
            } else {
                $this->generateBatchCodes($campaign, (int) $jumlahBatch);
            }

            if ($statusAwal === 'menunggu_approval') {
                ApprovalRule::firstOrCreate(
                    ['entity_type' => 'voucher_campaign', 'cabang_id' => null, 'level' => 1],
                    ['approver_role' => 'owner', 'min_amount' => 0, 'max_amount' => null, 'is_aktif' => true]
                );

                $this->approvalService->ajukan(
                    'voucher_campaign',
                    $campaign->id,
                    $cabangPembuatId,
                    [
                        'nama' => $campaign->nama,
                        'amount' => $tipePotongan === 'nominal' ? $nilaiPotongan : ($maxDiskon ?? 0),
                        'tipe_potongan' => $tipePotongan,
                        'nilai_potongan' => $nilaiPotongan,
                        'alasan' => $guardrail['alasan'] ?? 'Melewati batas auto-approve voucher',
                    ],
                    $pembuat->id
                );
            }

            return $campaign->fresh(['codes']);
        });
    }

    public function generateBatchCodes(VoucherCampaign $campaign, int $jumlah): int
    {
        $jumlah = max(1, min(5000, $jumlah));
        $now = now();
        $rows = [];
        $generatedSet = [];

        for ($i = 0; $i < $jumlah; $i++) {
            $kode = $this->generateKodeAcak($campaign->kode_prefix);
            while (isset($generatedSet[$kode])) {
                $kode = $this->generateKodeAcak($campaign->kode_prefix);
            }
            $generatedSet[$kode] = true;
            $rows[] = [
                'voucher_campaign_id' => $campaign->id,
                'kode' => $kode,
                'max_pakai' => 1,
                'terpakai_count' => 0,
                'status' => 'aktif',
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            VoucherCode::insert($chunk);
        }

        if ($campaign->mode_kode === 'unique_batch') {
            $totalKode = VoucherCode::where('voucher_campaign_id', $campaign->id)->count();
            $campaign->update(['kuota_total' => $totalKode]);
        }

        return $jumlah;
    }

    /**
     * Validasi komprehensif & hitung potongan voucher (Single Source of Truth seluruh kanal).
     *
     * @param  array{
     *     kanal?: string,
     *     cabang_id?: int|null,
     *     pelanggan_id?: int|null,
     *     klaim_nama?: string|null,
     *     klaim_telepon?: string|null,
     *     items?: array<int, array{produk_id?: int, kategori_id?: int|null, subtotal?: float}>,
     *     subtotal?: float,
     *     has_tier_discount?: bool,
     *     has_partai_discount?: bool,
     *     has_poin_discount?: bool,
     * }  $context
     * @return array{
     *     valid: bool,
     *     message: string,
     *     campaign: ?VoucherCampaign,
     *     code: ?VoucherCode,
     *     eligible_subtotal: float,
     *     nilai_diskon: float,
     *     butuh_identitas_non_member: bool,
     *     is_goodwill_servis: bool,
     * }
     */
    public function validateAndCalculate(string $rawKode, array $context = []): array
    {
        $fail = fn (string $msg, bool $butuhIdentitas = false, bool $isGoodwill = false): array => [
            'valid' => false,
            'message' => $msg,
            'campaign' => null,
            'code' => null,
            'eligible_subtotal' => 0.0,
            'nilai_diskon' => 0.0,
            'butuh_identitas_non_member' => $butuhIdentitas,
            'is_goodwill_servis' => $isGoodwill,
        ];

        $kode = $this->normalisasiKode($rawKode);
        if ($kode === '') {
            return $fail('Kode voucher wajib diisi.');
        }

        $voucherCode = VoucherCode::with('campaign')->where('kode', $kode)->first();
        if (! $voucherCode || ! $voucherCode->campaign) {
            if (GoodwillVoucher::where('kode', $kode)->exists()) {
                return $fail(
                    "Kode '{$kode}' adalah Voucher Goodwill Servis yang berlaku pada pembayaran tiket servis.",
                    false,
                    true
                );
            }

            return $fail("Kode voucher '{$kode}' tidak ditemukan.");
        }

        $campaign = $voucherCode->campaign;

        if ($campaign->status !== 'aktif' || $voucherCode->status !== 'aktif') {
            return $fail("Voucher '{$kode}' belum aktif, dijeda, atau sudah tidak berlaku.");
        }

        $now = now();
        if ($campaign->mulai_at && $now->lessThan($campaign->mulai_at)) {
            return $fail("Voucher '{$kode}' baru berlaku mulai ".$campaign->mulai_at->format('d/m/Y H:i').'.');
        }
        if ($campaign->berakhir_at && $now->greaterThan($campaign->berakhir_at)) {
            return $fail("Voucher '{$kode}' sudah kedaluwarsa.");
        }
        if (! empty($campaign->hari_berlaku) && ! in_array($now->dayOfWeekIso, array_map('intval', $campaign->hari_berlaku), true)) {
            return $fail("Voucher '{$kode}' tidak berlaku pada hari ini.");
        }
        if ($campaign->jam_mulai && $campaign->jam_selesai) {
            $jamSekarang = $now->format('H:i:s');
            $jamMulai = strlen((string) $campaign->jam_mulai) === 5 ? $campaign->jam_mulai.':00' : (string) $campaign->jam_mulai;
            $jamSelesai = strlen((string) $campaign->jam_selesai) === 5 ? $campaign->jam_selesai.':59' : (string) $campaign->jam_selesai;
            if ($jamSekarang < $jamMulai || $jamSekarang > $jamSelesai) {
                return $fail("Voucher '{$kode}' hanya berlaku pukul {$campaign->jam_mulai}–{$campaign->jam_selesai}.");
            }
        }

        $kanal = (string) ($context['kanal'] ?? 'pos');
        $kanalBerlaku = $campaign->kanal_berlaku ?? [];
        if (! in_array($kanal, $kanalBerlaku, true)) {
            return $fail("Voucher '{$kode}' tidak berlaku untuk kanal {$kanal}.");
        }

        $cabangId = isset($context['cabang_id']) ? (int) $context['cabang_id'] : null;
        if (! empty($campaign->cabang_ids) && $cabangId !== null) {
            $allowedCabang = array_map('intval', $campaign->cabang_ids);
            if (! in_array($cabangId, $allowedCabang, true)) {
                return $fail("Voucher '{$kode}' tidak berlaku di cabang ini.");
            }
        }

        if ($campaign->kuota_total !== null && (int) $campaign->kuota_terpakai >= (int) $campaign->kuota_total) {
            return $fail("Kuota voucher '{$kode}' sudah habis.");
        }
        if ($voucherCode->max_pakai !== null && (int) $voucherCode->terpakai_count >= (int) $voucherCode->max_pakai) {
            return $fail("Kode voucher '{$kode}' sudah mencapai batas pemakaian.");
        }

        $pelangganId = isset($context['pelanggan_id']) && $context['pelanggan_id'] ? (int) $context['pelanggan_id'] : null;
        $pelanggan = $pelangganId ? Pelanggan::with('tierMembership')->find($pelangganId) : null;

        if ($voucherCode->assigned_pelanggan_id !== null && (int) $voucherCode->assigned_pelanggan_id !== (int) $pelangganId) {
            return $fail("Voucher '{$kode}' khusus untuk pelanggan tertentu.");
        }

        if ($campaign->target_audiens === 'member_only' && ! $pelanggan) {
            return $fail("Voucher '{$kode}' khusus untuk member terdaftar.");
        }
        if ($campaign->target_audiens === 'non_member_only' && $pelanggan) {
            return $fail("Voucher '{$kode}' hanya berlaku untuk pelanggan baru / non-member.");
        }
        if ($campaign->target_audiens === 'tier_tertentu') {
            $allowedTiers = array_map('intval', $campaign->target_tier_ids ?? []);
            if (! $pelanggan || ! in_array((int) $pelanggan->tier_membership_id, $allowedTiers, true)) {
                return $fail("Voucher '{$kode}' hanya berlaku untuk tier membership tertentu.");
            }
        }

        if ($pelanggan && ! $campaign->izinkan_reseller_agen) {
            $isMitra = $pelanggan->is_reseller || in_array($pelanggan->tipe_konsumen, ['reseller', 'agen'], true);
            if ($isMitra) {
                return $fail("Voucher '{$kode}' tidak berlaku untuk akun Reseller/Agen.");
            }
        }

        $klaimTelepon = NomorTeleponIndonesia::standar((string) ($context['klaim_telepon'] ?? ($pelanggan?->telepon ?? '')));
        if (! $pelanggan && $klaimTelepon === '') {
            return $fail(
                'Masukkan Nama dan Nomor HP/WA pengunjung untuk mengklaim voucher non-member.',
                true
            );
        }

        if ($campaign->khusus_pelanggan_baru) {
            $pernahBelanja = false;
            if ($pelanggan) {
                $pernahBelanja = Transaksi::where('pelanggan_id', $pelanggan->id)
                    ->whereIn('status', ['selesai', 'lunas'])
                    ->exists();
            } elseif ($klaimTelepon !== '') {
                $existingIds = Pelanggan::where('telepon', $klaimTelepon)->pluck('id');
                if ($existingIds->isNotEmpty()) {
                    $pernahBelanja = Transaksi::whereIn('pelanggan_id', $existingIds)
                        ->whereIn('status', ['selesai', 'lunas'])
                        ->exists();
                }
            }
            if ($pernahBelanja) {
                return $fail("Voucher '{$kode}' hanya berlaku untuk transaksi pertama pelanggan baru.");
            }
        }

        $batasPerPelanggan = max(1, (int) $campaign->batas_per_pelanggan);
        $jumlahPakaiPelanggan = VoucherRedemption::where('voucher_campaign_id', $campaign->id)
            ->whereIn('status', ['reserved', 'claimed'])
            ->where(function ($q) use ($pelanggan, $klaimTelepon) {
                if ($pelanggan) {
                    $q->where('pelanggan_id', $pelanggan->id);
                    if ($klaimTelepon !== '') {
                        $q->orWhere('klaim_telepon', $klaimTelepon);
                    }
                } elseif ($klaimTelepon !== '') {
                    $q->where('klaim_telepon', $klaimTelepon);
                }
            })
            ->count();

        if ($jumlahPakaiPelanggan >= $batasPerPelanggan) {
            return $fail("Pelanggan/nomor HP ini sudah mencapai batas pemakaian voucher '{$kode}'.");
        }

        // Stacking checks
        if (! $campaign->bisa_digabung_tier && ! empty($context['has_tier_discount'])) {
            return $fail("Voucher '{$kode}' tidak dapat digabung dengan diskon harga tier member.");
        }
        if (! $campaign->bisa_digabung_partai && ! empty($context['has_partai_discount'])) {
            return $fail("Voucher '{$kode}' tidak dapat digabung dengan diskon harga partai.");
        }
        if (! $campaign->bisa_digabung_poin && ! empty($context['has_poin_discount'])) {
            return $fail("Voucher '{$kode}' tidak dapat digabung dengan tukar poin loyalty.");
        }

        // Eligible items & subtotal
        $eligibleSubtotal = $this->hitungEligibleSubtotal($campaign, $context);
        if ($eligibleSubtotal <= 0) {
            return $fail("Tidak ada item di keranjang yang memenuhi syarat voucher '{$kode}'.");
        }

        $minBelanja = (float) $campaign->min_belanja;
        if ($eligibleSubtotal < $minBelanja) {
            $kurang = $minBelanja - $eligibleSubtotal;

            return $fail(
                "Minimal belanja untuk voucher '{$kode}' adalah Rp ".number_format($minBelanja, 0, ',', '.')
                .' (kurang Rp '.number_format($kurang, 0, ',', '.').').'
            );
        }

        $nilaiDiskon = $this->hitungNominalPotongan($campaign, $eligibleSubtotal);

        return [
            'valid' => true,
            'message' => "Voucher '{$kode}' berhasil diterapkan (-Rp ".number_format($nilaiDiskon, 0, ',', '.').').',
            'campaign' => $campaign,
            'code' => $voucherCode,
            'eligible_subtotal' => $eligibleSubtotal,
            'nilai_diskon' => $nilaiDiskon,
            'butuh_identitas_non_member' => false,
            'is_goodwill_servis' => false,
        ];
    }

    /**
     * Klaim atomik untuk POS atau Servis (status langsung claimed).
     *
     * @param  array<string, mixed>  $context
     */
    public function claimImmediate(string $rawKode, array $context): VoucherRedemption
    {
        return DB::transaction(function () use ($rawKode, $context) {
            $kode = $this->normalisasiKode($rawKode);
            $codeLocked = VoucherCode::where('kode', $kode)->lockForUpdate()->first();
            if (! $codeLocked) {
                throw ValidationException::withMessages(['voucher_kode' => "Kode voucher '{$kode}' tidak ditemukan."]);
            }

            $campaignLocked = VoucherCampaign::where('id', $codeLocked->voucher_campaign_id)
                ->lockForUpdate()
                ->firstOrFail();

            $hasil = $this->validateAndCalculate($kode, $context);
            if (! $hasil['valid']) {
                throw ValidationException::withMessages(['voucher_kode' => $hasil['message']]);
            }

            $pelangganId = isset($context['pelanggan_id']) && $context['pelanggan_id'] ? (int) $context['pelanggan_id'] : null;
            $klaimNama = isset($context['klaim_nama']) ? trim((string) $context['klaim_nama']) : null;
            $klaimTelepon = NomorTeleponIndonesia::standar((string) ($context['klaim_telepon'] ?? ''));

            if (! $pelangganId && $klaimTelepon !== '') {
                $pelangganId = $this->leadCaptureNonMember($klaimNama ?: 'Pengunjung Voucher', $klaimTelepon, $kode, $context['cabang_id'] ?? null);
            }

            $campaignLocked->increment('kuota_terpakai');
            $codeLocked->increment('terpakai_count');

            $codeUpdate = ['diklaim_at' => $codeLocked->diklaim_at ?? now()];
            if ($codeLocked->max_pakai !== null && ((int) $codeLocked->terpakai_count) >= (int) $codeLocked->max_pakai) {
                $codeUpdate['status'] = 'terpakai';
            }
            $codeLocked->update($codeUpdate);

            return VoucherRedemption::create([
                'voucher_campaign_id' => $campaignLocked->id,
                'voucher_code_id' => $codeLocked->id,
                'kode_dipakai' => $kode,
                'kanal' => (string) ($context['kanal'] ?? 'pos'),
                'transaksi_id' => $context['transaksi_id'] ?? null,
                'tiket_servis_id' => $context['tiket_servis_id'] ?? null,
                'cabang_id' => $context['cabang_id'] ?? null,
                'pelanggan_id' => $pelangganId,
                'klaim_nama' => $klaimNama,
                'klaim_telepon' => $klaimTelepon !== '' ? $klaimTelepon : null,
                'subtotal_sebelum_voucher' => $hasil['eligible_subtotal'],
                'nilai_diskon' => $hasil['nilai_diskon'],
                'status' => 'claimed',
                'kasir_id' => $context['kasir_id'] ?? auth()->id(),
                'claimed_at' => now(),
            ]);
        });
    }

    /**
     * Hold/Reserve kuota voucher saat order Marketplace dibuat (status menunggu_pembayaran).
     *
     * @param  array<string, mixed>  $context
     */
    public function reserveForOrder(string $rawKode, array $context): VoucherRedemption
    {
        return DB::transaction(function () use ($rawKode, $context) {
            $kode = $this->normalisasiKode($rawKode);
            $codeLocked = VoucherCode::where('kode', $kode)->lockForUpdate()->first();
            if (! $codeLocked) {
                throw ValidationException::withMessages(['voucher_kode' => "Kode voucher '{$kode}' tidak ditemukan."]);
            }

            $campaignLocked = VoucherCampaign::where('id', $codeLocked->voucher_campaign_id)
                ->lockForUpdate()
                ->firstOrFail();

            $hasil = $this->validateAndCalculate($kode, $context);
            if (! $hasil['valid']) {
                throw ValidationException::withMessages(['voucher_kode' => $hasil['message']]);
            }

            $campaignLocked->increment('kuota_terpakai');
            $codeLocked->increment('terpakai_count');

            if ($codeLocked->max_pakai !== null && ((int) $codeLocked->terpakai_count) >= (int) $codeLocked->max_pakai) {
                $codeLocked->update(['status' => 'terpakai']);
            }

            return VoucherRedemption::create([
                'voucher_campaign_id' => $campaignLocked->id,
                'voucher_code_id' => $codeLocked->id,
                'kode_dipakai' => $kode,
                'kanal' => 'marketplace',
                'transaksi_id' => $context['transaksi_id'] ?? null,
                'cabang_id' => $context['cabang_id'] ?? null,
                'pelanggan_id' => $context['pelanggan_id'] ?? null,
                'klaim_nama' => $context['klaim_nama'] ?? null,
                'klaim_telepon' => NomorTeleponIndonesia::standar((string) ($context['klaim_telepon'] ?? '')) ?: null,
                'subtotal_sebelum_voucher' => $hasil['eligible_subtotal'],
                'nilai_diskon' => $hasil['nilai_diskon'],
                'status' => 'reserved',
                'reserved_until' => $context['reserved_until'] ?? now()->addMinutes(60),
            ]);
        });
    }

    public function confirmRedemptionByTransaksi(int $transaksiId): void
    {
        DB::transaction(function () use ($transaksiId) {
            $redemption = VoucherRedemption::where('transaksi_id', $transaksiId)
                ->where('status', 'reserved')
                ->lockForUpdate()
                ->first();

            if (! $redemption) {
                return;
            }

            $redemption->update([
                'status' => 'claimed',
                'claimed_at' => now(),
            ]);

            VoucherCode::where('id', $redemption->voucher_code_id)
                ->whereNull('diklaim_at')
                ->update(['diklaim_at' => now()]);
        });
    }

    public function releaseByTransaksi(int $transaksiId, string $targetStatus = 'released'): void
    {
        DB::transaction(function () use ($transaksiId, $targetStatus) {
            $redemptions = VoucherRedemption::where('transaksi_id', $transaksiId)
                ->whereIn('status', ['reserved', 'claimed'])
                ->lockForUpdate()
                ->get();

            foreach ($redemptions as $redemption) {
                $campaign = VoucherCampaign::where('id', $redemption->voucher_campaign_id)->lockForUpdate()->first();
                $code = VoucherCode::where('id', $redemption->voucher_code_id)->lockForUpdate()->first();

                if ($campaign && (int) $campaign->kuota_terpakai > 0) {
                    $campaign->decrement('kuota_terpakai');
                }
                if ($code) {
                    $newCount = max(0, (int) $code->terpakai_count - 1);
                    $codeUpdate = ['terpakai_count' => $newCount];
                    if ($code->status === 'terpakai' && ($code->max_pakai === null || $newCount < (int) $code->max_pakai)) {
                        $codeUpdate['status'] = 'aktif';
                    }
                    $code->update($codeUpdate);
                }

                $redemption->update(['status' => $targetStatus]);
            }
        });
    }

    /**
     * Hitung subtotal item yang memenuhi filter kategori/produk/exclude.
     *
     * @param  array<string, mixed>  $context
     */
    private function hitungEligibleSubtotal(VoucherCampaign $campaign, array $context): float
    {
        $items = $context['items'] ?? null;
        if (! is_array($items) || $items === []) {
            return max(0.0, (float) ($context['subtotal'] ?? 0.0));
        }

        $allowProduk = ! empty($campaign->produk_ids) ? array_map('intval', $campaign->produk_ids) : null;
        $allowKategori = ! empty($campaign->kategori_ids) ? array_map('intval', $campaign->kategori_ids) : null;
        $excludeProduk = ! empty($campaign->exclude_produk_ids) ? array_map('intval', $campaign->exclude_produk_ids) : [];

        $eligible = 0.0;
        foreach ($items as $item) {
            $produkId = isset($item['produk_id']) ? (int) $item['produk_id'] : 0;
            $kategoriId = isset($item['kategori_id']) ? (int) $item['kategori_id'] : 0;
            $itemSubtotal = max(0.0, (float) ($item['subtotal'] ?? 0.0));

            if ($produkId > 0 && in_array($produkId, $excludeProduk, true)) {
                continue;
            }
            if ($allowProduk !== null && ! in_array($produkId, $allowProduk, true)) {
                continue;
            }
            if ($allowKategori !== null && ! in_array($kategoriId, $allowKategori, true)) {
                continue;
            }

            $eligible += $itemSubtotal;
        }

        return round($eligible, 2);
    }

    private function hitungNominalPotongan(VoucherCampaign $campaign, float $eligibleSubtotal): float
    {
        $nilai = (float) $campaign->nilai_potongan;

        if ($campaign->tipe_potongan === 'persen') {
            $potongan = round($eligibleSubtotal * ($nilai / 100), 2);
            if ($campaign->max_diskon_nominal !== null && (float) $campaign->max_diskon_nominal > 0) {
                $potongan = min($potongan, (float) $campaign->max_diskon_nominal);
            }

            return min($eligibleSubtotal, $potongan);
        }

        return min($eligibleSubtotal, $nilai);
    }

    private function leadCaptureNonMember(string $nama, string $telepon, string $kodeVoucher, ?int $cabangId = null): int
    {
        $existing = Pelanggan::where('telepon', $telepon)->first();
        if ($existing) {
            return $existing->id;
        }

        $pelanggan = Pelanggan::create([
            'cabang_id' => $cabangId,
            'nama' => $nama,
            'telepon' => $telepon,
            'tipe_konsumen' => 'retail',
            'status' => 'aktif',
            'catatan_approval' => "Lead otomatis klaim voucher {$kodeVoucher}",
        ]);

        return $pelanggan->id;
    }
}
