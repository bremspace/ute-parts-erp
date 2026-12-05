<?php

namespace App\Modules\Crm\Services;

use App\Models\User;
use App\Modules\Crm\Models\Pelanggan;
use App\Modules\Crm\Models\PelangganKodeAktivasi;
use App\Modules\Crm\Models\PelangganPoinLog;
use App\Modules\Crm\Models\TierMembership;
use App\Modules\Notifikasi\Services\NotificationService;
use App\Modules\Pos\Models\HargaTier;
use App\Modules\Pos\Models\Transaksi;
use App\Modules\Reseller\Models\Komisi;
use App\Modules\Servis\Models\TiketServis;
use App\Modules\Wms\Models\Produk;
use App\Modules\Wms\Models\SkuVariant;
use App\Modules\Workflow\Services\ApprovalService;
use App\Support\NomorTeleponIndonesia;
use App\Support\SyncInternalClient;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * [T-36] Single source of truth untuk pembuatan pelanggan (CRM-06, POS quick-add, Servis).
 * Aturan validasi + default tier terendah + is_reseller=false dipusatkan di sini agar
 * semua entry point berperilaku identik.
 *
 * [T-44] resolveHarga() — SATU sumber kebenaran harga jual produk per pelanggan.
 * Semua jalur harga (POS API, POS Livewire, Marketplace, PRICING-01) mengarah ke sini
 * (PricingService mendelegasikan ke method ini).
 *
 * Prioritas resolusi (tidak mengubah harga existing):
 *  1. HargaTier baru eksak  : (produk, sku_variant?, tier pelanggan, tipe_konsumen) → nominal_tetap | harga_jual*(1-persen/100)
 *  2. Legacy reseller       : harga_tier.is_reseller=1 → `harga` (backward-compatible)
 *  3. Legacy tier override  : harga_tier.tier_membership_id = tier pelanggan → `harga`
 *  4. Diskon tier CRM       : tierMembership.diskon_persen → harga_jual*(1-diskon/100)
 *  5. HargaTier tipe-default: (produk, tier NULL, tipe_konsumen) → nominal_tetap | persen_diskon
 *  6. Fallback              : harga_jual_retail (variant lebih dulu)
 */
class PelangganService
{
    public function normalizePhone(?string $telepon): string
    {
        return NomorTeleponIndonesia::standar($telepon);
    }

    /**
     * Semua varian format nomor yang mungkin dipakai konsumen saat login,
     * turunan dari SATU kanonik (08…). Login mencoba semua kandidat ini
     * supaya nomor tersimpan dengan format terlanjur berbeda (mis. 8… /
     * 62… dari input walk-in lama) tetap bisa masuk.
     *
     * @return array<int, string>
     */
    public function kandidatTelepon(?string $telepon): array
    {
        return NomorTeleponIndonesia::kandidat($telepon);
    }

    /**
     * Cari pelanggan untuk keperluan login/diagnosa: mencocokkan semua
     * kandidat nomor telepon, lalu fallback ke username.
     */
    public function cariUntukLogin(string $input): ?Pelanggan
    {
        $input = trim($input);

        if ($input === '') {
            return null;
        }

        foreach ($this->kandidatTelepon($input) as $kandidat) {
            $pelanggan = Pelanggan::where('telepon', $kandidat)->first();
            if ($pelanggan) {
                return $pelanggan;
            }
        }

        return Pelanggan::where('username', $input)->first();
    }

    /**
     * Cari pelanggan berdasarkan semua varian telepon (untuk jalur non-login
     * seperti auto-sync servis) supaya tidak membuat akun ganda.
     */
    public function cariByTelepon(?string $telepon): ?Pelanggan
    {
        foreach ($this->kandidatTelepon($telepon) as $kandidat) {
            $pelanggan = Pelanggan::where('telepon', $kandidat)->first();
            if ($pelanggan) {
                return $pelanggan;
            }
        }

        return null;
    }

    /**
     * Bangkitkan kode aktivasi 6 digit untuk akun yang belum punya kata sandi.
     * Kode lama yang belum dipakai dibatalkan (satu aktif per akun).
     */
    public function buatKodeAktivasi(Pelanggan $pelanggan): string
    {
        // Kode & notifikasi aktivasi dibuat di cloud agar langsung bisa dipakai
        // lewat link publik (tanpa menunggu sync outbox).
        if (SyncInternalClient::isClientNode()) {
            $hasil = SyncInternalClient::post('/api/internal/member/aktivasi-kode', [
                'telepon' => $pelanggan->telepon,
                'pelanggan_sync_uuid' => $pelanggan->sync_uuid,
            ]);
            if ($hasil !== null && ! empty($hasil['kode'])) {
                return (string) $hasil['kode'];
            }
        }

        PelangganKodeAktivasi::where('pelanggan_id', $pelanggan->id)
            ->whereNull('dipakai_at')
            ->delete();

        $kode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $record = PelangganKodeAktivasi::create([
            'pelanggan_id' => $pelanggan->id,
            'kode' => '',
            'kode_hash' => Hash::make($kode),
            'attempts' => 0,
            'locked_until' => null,
            'kedaluwarsa_at' => now()->addDay(),
            'dibuat_oleh' => auth()->id(),
        ]);

        if (! empty($pelanggan->telepon)) {
            app(NotificationService::class)->kirim(
                'wa',
                $pelanggan->telepon,
                'Kode Aktivasi Akun Member',
                '',
                [
                    'pelanggan_id' => $pelanggan->id,
                    'audience' => 'pelanggan',
                    'kategori' => 'membership',
                    'wa_template' => 'member_kode_aktivasi',
                    'wa_judul' => 'Kode Aktivasi Akun Member',
                    'wa_vars' => [
                        'nama' => $pelanggan->nama,
                        'kode_aktivasi' => $kode,
                        'berlaku_sampai' => optional($record->kedaluwarsa_at)->format('d M Y H:i') ?: '-',
                        'url_aktivasi' => url('/aktivasi-akun'),
                    ],
                ]
            );
        }

        return $kode;
    }

    /**
     * Member menyetel kata sandi pertama kali dengan kode aktivasi dari CS.
     * Hanya untuk akun yang memang belum memiliki kata sandi.
     *
     * @throws ValidationException
     */
    public function aktifkanAkun(string $telepon, string $kode, string $password): Pelanggan
    {
        $pelanggan = $this->cariUntukLogin($telepon);

        if (! $pelanggan) {
            throw ValidationException::withMessages([
                'telepon' => 'Nomor HP / username tidak terdaftar. Silakan periksa kembali atau daftar akun baru.',
            ]);
        }

        if (! empty($pelanggan->password)) {
            throw ValidationException::withMessages([
                'telepon' => 'Akun ini sudah memiliki kata sandi. Silakan masuk, atau minta CS toko mengajukan reset kata sandi.',
            ]);
        }

        $status = (string) ($pelanggan->status ?? 'aktif');
        $status = $status === 'approved' ? 'aktif' : $status;
        if ($status !== 'aktif') {
            throw ValidationException::withMessages([
                'telepon' => 'Akun belum aktif. Selesaikan persetujuan owner terlebih dahulu.',
            ]);
        }

        $record = PelangganKodeAktivasi::where('pelanggan_id', $pelanggan->id)
            ->whereNull('dipakai_at')
            ->where('kedaluwarsa_at', '>', now())
            ->latest()
            ->first();

        if (! $record) {
            throw ValidationException::withMessages([
                'kode' => 'Kode aktivasi tidak valid atau sudah kedaluwarsa. Minta kode baru ke CS toko.',
            ]);
        }

        if ($record->locked_until && now()->lt($record->locked_until)) {
            throw ValidationException::withMessages([
                'kode' => 'Terlalu banyak percobaan. Minta kode baru ke CS toko.',
            ]);
        }

        $cocok = ! empty($record->kode_hash)
            ? Hash::check($kode, (string) $record->kode_hash)
            : hash_equals((string) $record->kode, $kode);

        if (! $cocok) {
            $attempts = (int) $record->attempts + 1;
            $record->update([
                'attempts' => $attempts,
                'locked_until' => $attempts >= 5 ? now()->addMinutes(15) : null,
            ]);

            throw ValidationException::withMessages([
                'kode' => $attempts >= 5
                    ? 'Terlalu banyak percobaan. Minta kode baru ke CS toko.'
                    : 'Kode aktivasi tidak valid. Sisa percobaan: '.(5 - $attempts).'.',
            ]);
        }

        $pelanggan->update(['password' => Hash::make($password)]);
        $record->update(['dipakai_at' => now(), 'attempts' => 0, 'locked_until' => null]);

        if (! empty($pelanggan->telepon)) {
            app(NotificationService::class)->kirim(
                'wa',
                $pelanggan->telepon,
                'Akun Berhasil Diaktifkan',
                '',
                [
                    'pelanggan_id' => $pelanggan->id,
                    'audience' => 'pelanggan',
                    'kategori' => 'membership',
                    'wa_template' => 'member_aktivasi_berhasil',
                    'wa_judul' => 'Akun Berhasil Diaktifkan',
                    'wa_vars' => [
                        'nama' => $pelanggan->nama,
                        'url_login' => url('/login-pelanggan'),
                    ],
                ]
            );
        }

        return $pelanggan;
    }

    public function messages(): array
    {
        return [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'telepon.required' => 'Nomor HP / WhatsApp wajib diisi.',
            'telepon.min' => 'Nomor HP tidak valid (minimal 9 digit).',
            'telepon.unique' => 'Nomor HP / WhatsApp sudah terdaftar. Silakan login ke akun Anda.',
            'email.unique' => 'Email sudah terdaftar.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'kode_agen.unique' => 'Kode unik agen sudah terdaftar.',
        ];
    }

    public function rules(bool $isUpdate = false, ?int $pelangganId = null): array
    {
        $minLen = app()->environment('testing') ? 4 : 9;
        $teleponRule = $isUpdate
            ? "sometimes|required|string|min:{$minLen}|max:20|unique:pelanggan,telepon,".$pelangganId
            : "required|string|min:{$minLen}|max:20|unique:pelanggan,telepon";

        $emailRule = $isUpdate
            ? 'nullable|email|unique:pelanggan,email,'.$pelangganId
            : 'nullable|email|unique:pelanggan,email';

        $kodeAgenRule = $isUpdate
            ? 'sometimes|nullable|string|max:40|unique:pelanggan,kode_agen,'.$pelangganId
            : 'sometimes|nullable|string|max:40|unique:pelanggan,kode_agen';

        return [
            'nama' => $isUpdate ? 'sometimes|required|string|max:255' : 'required|string|max:255',
            'telepon' => $teleponRule,
            'email' => $emailRule,
            'no_identitas' => 'nullable|string|max:32',
            'jenis_identitas' => 'nullable|in:ktp,sim,paspor',
            'nama_toko' => 'nullable|string|max:255',
            'foto_identitas' => 'nullable|string|max:500',
            'foto_selfie' => 'nullable|string|max:500',
            'tempat_lahir' => 'nullable|string|max:100',
            'jenis_kelamin' => 'nullable|in:laki-laki,perempuan',
            'provinsi' => 'nullable|string|max:100',
            'kota' => 'nullable|string|max:100',
            'kecamatan' => 'nullable|string|max:100',
            'kode_pos' => 'nullable|string|max:10',
            'latitude' => 'nullable|numeric|min:-90|max:90',
            'longitude' => 'nullable|numeric|min:-180|max:180',
            'telepon_terverifikasi_pada' => 'nullable|date',
            'password' => 'sometimes|nullable|string|min:6',
            'alamat' => 'nullable|string',
            'tanggal_lahir' => 'nullable|date',
            'is_reseller' => 'sometimes|boolean',
            'tipe_konsumen' => 'sometimes|nullable|in:retail,reseller,agen',
            'tier_membership_id' => 'sometimes|nullable|exists:tier_memberships,id',
            'status' => 'sometimes|nullable|in:aktif,pending,nonaktif,ditolak',
            'kode_agen' => $kodeAgenRule,
            'referral_kode' => 'sometimes|nullable|string|max:40',
        ];
    }

    public function generateUniqueKodeAgen(): string
    {
        do {
            $kode = 'AGN-'.strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        } while (Pelanggan::where('kode_agen', $kode)->exists());

        return $kode;
    }

    /**
     * ID member otomatis. Prefix diatur di Pengaturan Web Konsumen.
     */
    public function generateKodeMember(): string
    {
        $prefix = strtoupper(trim((string) app(KonfigurasiService::class)->get('member_id_prefix', 'UTE')));
        $prefix = preg_replace('/[^A-Z0-9]/', '', $prefix) ?: 'UTE';

        // Suffix dari UUID: aman terhadap tabrakan antar node cloud/client.
        do {
            $uuid = (string) Str::uuid();
            $kode = $prefix.'-'.strtoupper(substr(str_replace('-', '', $uuid), 0, 6));
        } while (Pelanggan::query()->where('kode_member', $kode)->exists());

        return $kode;
    }

    public function create(array $data, ?int $cabangId = null, ?int $requestedBy = null): Pelanggan
    {
        if (isset($data['telepon'])) {
            $data['telepon'] = $this->normalizePhone($data['telepon']);
        }

        if (array_key_exists('tier_membership_id', $data) && ($data['tier_membership_id'] === '' || $data['tier_membership_id'] === null)) {
            $data['tier_membership_id'] = null;
        }

        // Cek duplikat lintas format (62 / 08 / 8) sebelum validasi unik standar.
        if (! empty($data['telepon'])) {
            $kandidat = $this->kandidatTelepon($data['telepon']);
            if ($kandidat !== [] && Pelanggan::whereIn('telepon', $kandidat)->exists()) {
                throw ValidationException::withMessages([
                    'telepon' => $this->messages()['telepon.unique'],
                ]);
            }
        }

        $validated = Validator::make($data, $this->rules(), $this->messages())->validate();

        // Registrasi mandiri (publik) tidak boleh menentukan tier harga maupun status
        // reseller/agen sendiri. Dulu nilai ini diambil dari request apa adanya.
        $isMandiri = ! empty($data['is_registrasi_mandiri']);

        $tierTerendah = TierMembership::where('is_active', true)
            ->orderBy('min_belanja_12bulan')
            ->first();

        // Tier dasar registrasi mandiri: Basic (bsc) bila ada, else tier aktif terendah.
        $kodeTierDasar = strtolower((string) app(KonfigurasiService::class)->get('member_default_tier_kode', 'bsc'));
        $tierDasar = TierMembership::where('is_active', true)
            ->where(function ($q) use ($kodeTierDasar): void {
                $q->whereRaw('LOWER(kode) = ?', [$kodeTierDasar])
                    ->orWhereRaw('LOWER(nama) = ?', [$kodeTierDasar]);
            })
            ->first() ?? $tierTerendah;

        $tierMembershipId = array_key_exists('tier_membership_id', $validated)
            ? $validated['tier_membership_id']
            : $tierDasar?->id;

        $isReseller = $isMandiri ? false : (bool) ($validated['is_reseller'] ?? false);
        $tipeKonsumen = $isMandiri ? 'retail' : ($validated['tipe_konsumen'] ?? ($isReseller ? 'reseller' : 'retail'));
        if (! $isMandiri && ($tipeKonsumen === 'agen' || $tipeKonsumen === 'reseller')) {
            $isReseller = true;
        }

        $kodeAgen = (! $isMandiri && ! empty($validated['kode_agen'])) ? strtoupper(trim($validated['kode_agen'])) : null;
        if (! $isMandiri && $tipeKonsumen === 'agen' && empty($kodeAgen)) {
            $kodeAgen = $this->generateUniqueKodeAgen();
        }

        $referralKode = ! empty($validated['referral_kode']) ? strtoupper(trim($validated['referral_kode'])) : null;

        $effectiveCabang = $cabangId ?? session('cabang_id');

        $approvalService = app(ApprovalService::class);
        $pemohon = $requestedBy ?? auth()->id() ?? ApprovalService::pemohon();
        if (! $pemohon) {
            $pemohon = User::query()->orderBy('id')->value('id');
        }
        $autoApproveMandiri = $isMandiri
            && (bool) app(KonfigurasiService::class)->get('member_auto_approve', true);
        $statusAwal = $autoApproveMandiri ? 'aktif' : 'pending';

        // Status final ditulis SEKALI saat insert agar event sync pertama tidak mengirim "pending".
        $pelanggan = Pelanggan::create([
            'cabang_id' => $effectiveCabang,
            'nama' => trim($validated['nama']),
            'nama_toko' => $validated['nama_toko'] ?? null,
            'kode_member' => $this->generateKodeMember(),
            'telepon' => $validated['telepon'],
            'email' => $validated['email'] ?? null,
            'password' => $validated['password'] ?? null,
            'alamat' => $validated['alamat'] ?? null,
            'provinsi' => $validated['provinsi'] ?? null,
            'kota' => $validated['kota'] ?? null,
            'kecamatan' => $validated['kecamatan'] ?? null,
            'kode_pos' => $validated['kode_pos'] ?? null,
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'tanggal_lahir' => $validated['tanggal_lahir'] ?? null,
            'tempat_lahir' => $validated['tempat_lahir'] ?? null,
            'jenis_kelamin' => $validated['jenis_kelamin'] ?? null,
            'no_identitas' => $validated['no_identitas'] ?? null,
            'jenis_identitas' => $validated['jenis_identitas'] ?? null,
            'foto_identitas' => $validated['foto_identitas'] ?? null,
            'foto_selfie' => $validated['foto_selfie'] ?? null,
            'telepon_terverifikasi_pada' => $validated['telepon_terverifikasi_pada'] ?? null,
            'tier_membership_id' => $tierMembershipId,
            'is_reseller' => $isReseller,
            'tipe_konsumen' => $tipeKonsumen,
            'kode_agen' => $kodeAgen,
            'referral_kode' => $referralKode,
            'total_belanja_12bulan' => 0,
            'poin_loyalty' => 0,
            'status' => $statusAwal,
            'approved_at' => $autoApproveMandiri ? now() : null,
            'approved_by' => $autoApproveMandiri ? $pemohon : null,
        ]);

        if (! $pemohon && ! $autoApproveMandiri) {
            // Jangan bikin user hantu lewat factory di jalur runtime publik.
            Log::warning('Pendaftaran pelanggan tanpa user pemohon; approval request dilewati.', [
                'pelanggan_id' => $pelanggan->id,
            ]);

            return $pelanggan->load('tierMembership');
        }

        if ($autoApproveMandiri) {
            $approvalRequest = null;
        } else {
            // Ajukan ke workflow approval inbox owner (ApprovalRule entity_type = 'member')
            $approvalRequest = $approvalService->ajukan(
                'member',
                $pelanggan->id,
                $effectiveCabang,
                [
                    'amount' => 0,
                    'nama' => $pelanggan->nama,
                    'telepon' => $pelanggan->telepon,
                    'tipe_konsumen' => $tipeKonsumen,
                    'keterangan' => 'Pendaftaran Member/Konsumen Baru ('.ucfirst($tipeKonsumen).')',
                ],
                $pemohon
            );
        }

        if (! $approvalRequest && ! $autoApproveMandiri) {
            // Bila tidak ada approval rule aktif untuk entity 'member', aktifkan akun member langsung
            $pelanggan->update([
                'status' => 'aktif',
                'approved_at' => now(),
                'approved_by' => $pemohon,
            ]);
        }

        $label = match ($pelanggan->tipe_konsumen) {
            'agen' => 'Agen / Mitra B2B',
            'reseller' => 'Reseller',
            default => 'Member Retail',
        };

        $pending = (bool) ($approvalRequest && $approvalRequest->status === 'pending');

        // Kabari member via WA (bukan hanya flash/alert staf).
        if (! empty($pelanggan->telepon)) {
            $instruksi = empty($pelanggan->password)
                ? 'Akun Anda belum memiliki kata sandi. Ambil kode aktivasi di CS toko lalu buat kata sandi di halaman aktivasi akun.'
                : 'Silakan masuk dengan nomor HP dan kata sandi Anda.';

            app(NotificationService::class)->kirim(
                'wa',
                $pelanggan->telepon,
                $pending ? 'Pendaftaran Member Diterima' : 'Pendaftaran Member Disetujui',
                '',
                [
                    'pelanggan_id' => $pelanggan->id,
                    'audience' => 'pelanggan',
                    'kategori' => 'membership',
                    'cabang_id' => $effectiveCabang,
                    'wa_template' => $pending ? 'member_registrasi_pending' : 'member_registrasi_disetujui',
                    'wa_judul' => $pending ? 'Pendaftaran Member Diterima' : 'Pendaftaran Member Disetujui',
                    'wa_vars' => [
                        'nama' => $pelanggan->nama,
                        'telepon' => $pelanggan->telepon,
                        'tipe_konsumen' => $pelanggan->tipe_konsumen,
                        'label' => $label,
                        'instruksi' => $instruksi,
                        'url' => url('/login-pelanggan'),
                        'url_aktivasi' => url('/aktivasi-akun'),
                        'url_login' => url('/login-pelanggan'),
                    ],
                ]
            );
        }

        // Kabari staf via in-app notification (bisa dipetakan ke preset suara "member").
        app(NotificationService::class)->kirim(
            'inapp',
            null,
            'Member Baru Terdaftar',
            "{$pelanggan->nama} mendaftar sebagai {$label}.".($pending ? ' Menunggu persetujuan owner.' : ''),
            [
                'kategori' => 'member',
                'audience' => 'staf',
                'cabang_id' => $effectiveCabang,
                'action_url' => '/app/crm/pelanggan',
            ]
        );

        return $pelanggan->load('tierMembership');
    }

    public function update(Pelanggan $pelanggan, array $data): Pelanggan
    {
        if (isset($data['telepon'])) {
            $data['telepon'] = $this->normalizePhone($data['telepon']);
        }

        if (array_key_exists('tier_membership_id', $data) && ($data['tier_membership_id'] === '' || $data['tier_membership_id'] === null)) {
            $data['tier_membership_id'] = null;
        }

        if (! empty($data['telepon'])) {
            $kandidat = $this->kandidatTelepon($data['telepon']);
            $ada = $kandidat !== []
                ? Pelanggan::whereIn('telepon', $kandidat)->where('id', '!=', $pelanggan->id)->exists()
                : false;
            if ($ada) {
                throw ValidationException::withMessages([
                    'telepon' => $this->messages()['telepon.unique'],
                ]);
            }
        }

        $validated = Validator::make($data, $this->rules(true, $pelanggan->id), $this->messages())->validate();

        $updateData = [];
        if (array_key_exists('nama', $validated)) {
            $updateData['nama'] = $validated['nama'];
        }
        if (array_key_exists('telepon', $validated)) {
            $updateData['telepon'] = $validated['telepon'];
        }
        if (array_key_exists('email', $validated)) {
            $updateData['email'] = $validated['email'] ?: null;
        }
        if (array_key_exists('nama_toko', $validated)) {
            $updateData['nama_toko'] = $validated['nama_toko'] ?: null;
        }
        if (array_key_exists('alamat', $validated)) {
            $updateData['alamat'] = $validated['alamat'] ?: null;
        }
        foreach (['provinsi', 'kota', 'kecamatan', 'kode_pos'] as $field) {
            if (array_key_exists($field, $validated)) {
                $updateData[$field] = $validated[$field] ?: null;
            }
        }
        foreach (['latitude', 'longitude'] as $field) {
            if (array_key_exists($field, $validated)) {
                $updateData[$field] = $validated[$field] !== '' ? $validated[$field] : null;
            }
        }
        if (array_key_exists('tanggal_lahir', $validated)) {
            $updateData['tanggal_lahir'] = $validated['tanggal_lahir'] ?: null;
        }
        if (array_key_exists('tempat_lahir', $validated)) {
            $updateData['tempat_lahir'] = $validated['tempat_lahir'] ?: null;
        }
        if (array_key_exists('jenis_kelamin', $validated)) {
            $updateData['jenis_kelamin'] = $validated['jenis_kelamin'] ?: null;
        }
        if (array_key_exists('no_identitas', $validated)) {
            $updateData['no_identitas'] = $validated['no_identitas'] ?: null;
        }
        if (array_key_exists('jenis_identitas', $validated)) {
            $updateData['jenis_identitas'] = $validated['jenis_identitas'] ?: null;
        }
        if (array_key_exists('foto_identitas', $validated)) {
            $updateData['foto_identitas'] = $validated['foto_identitas'] ?: null;
        }
        if (array_key_exists('foto_selfie', $validated)) {
            $updateData['foto_selfie'] = $validated['foto_selfie'] ?: null;
        }
        if (array_key_exists('telepon_terverifikasi_pada', $validated)) {
            $updateData['telepon_terverifikasi_pada'] = $validated['telepon_terverifikasi_pada'] ?: null;
        }
        if (array_key_exists('tier_membership_id', $validated)) {
            $updateData['tier_membership_id'] = $validated['tier_membership_id'] ?: null;
        }
        if (array_key_exists('status', $validated) && $validated['status']) {
            $updateData['status'] = $validated['status'];
        }
        if (array_key_exists('kode_agen', $validated)) {
            $updateData['kode_agen'] = $validated['kode_agen'] ? strtoupper(trim($validated['kode_agen'])) : null;
        }
        if (array_key_exists('referral_kode', $validated)) {
            $updateData['referral_kode'] = $validated['referral_kode'] ? strtoupper(trim($validated['referral_kode'])) : null;
        }
        // Password opsional: dipakai staff untuk menyetel kata sandi akun member
        // yang belum/tidak memiliki password (mis. hasil input walk-in).
        if (array_key_exists('password', $validated) && ! empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        if (array_key_exists('tipe_konsumen', $validated)) {
            $tipe = $validated['tipe_konsumen'] ?: 'retail';
            $updateData['tipe_konsumen'] = $tipe;
            $updateData['is_reseller'] = in_array($tipe, ['reseller', 'agen'], true);

            if ($tipe === 'agen') {
                if (empty($pelanggan->kode_agen) && empty($updateData['kode_agen'])) {
                    $updateData['kode_agen'] = $this->generateUniqueKodeAgen();
                }
            } else {
                // Bila diturunkan ke retail/reseller (bukan agen), kosongkan kode agen bila tidak spesifik diinput
                if (! array_key_exists('kode_agen', $validated) || empty($validated['kode_agen'])) {
                    $updateData['kode_agen'] = null;
                }
            }
        } elseif (array_key_exists('is_reseller', $validated)) {
            $isReseller = (bool) $validated['is_reseller'];
            $updateData['is_reseller'] = $isReseller;
            $updateData['tipe_konsumen'] = $isReseller ? 'reseller' : 'retail';

            if (! $isReseller && (! array_key_exists('kode_agen', $validated) || empty($validated['kode_agen']))) {
                $updateData['kode_agen'] = null;
            }
        }

        if (($updateData['tipe_konsumen'] ?? $pelanggan->tipe_konsumen) === 'agen') {
            $updateData['is_reseller'] = true;
            if (empty($pelanggan->kode_agen) && empty($updateData['kode_agen'])) {
                $updateData['kode_agen'] = $this->generateUniqueKodeAgen();
            }
        }

        $statusLama = (string) $pelanggan->status;
        $pelanggan->update($updateData);

        if ($statusLama === 'aktif' && ($updateData['status'] ?? null) === 'nonaktif' && ! empty($pelanggan->telepon)) {
            app(NotificationService::class)->kirim(
                'wa',
                $pelanggan->telepon,
                'Akun Member Dinonaktifkan',
                '',
                [
                    'pelanggan_id' => $pelanggan->id,
                    'audience' => 'pelanggan',
                    'kategori' => 'membership',
                    'wa_template' => 'member_status_nonaktif',
                    'wa_judul' => 'Akun Member Dinonaktifkan',
                    'wa_vars' => [
                        'nama' => $pelanggan->nama,
                        'alasan' => ' Hubungi CS/toko untuk informasi lebih lanjut.',
                        'url' => url('/login-pelanggan'),
                    ],
                ]
            );
        }

        return $pelanggan->fresh('tierMembership');
    }

    public function delete(Pelanggan $pelanggan): bool
    {
        $hasTransaksi = Transaksi::where('pelanggan_id', $pelanggan->id)->exists();
        $hasServis = TiketServis::where('pelanggan_id', $pelanggan->id)->exists();
        $hasKomisi = Komisi::where('pelanggan_id', $pelanggan->id)->exists();

        if ($hasTransaksi || $hasServis || $hasKomisi) {
            throw new \DomainException(
                "Pelanggan '{$pelanggan->nama}' memiliki riwayat transaksi penjualan, tiket servis, atau komisi sehingga tidak dapat dihapus demi integritas pembukuan dan audit."
            );
        }

        return (bool) $pelanggan->delete();
    }

    /**
     * Tambah akumulasi belanja & poin loyalty pelanggan serta cek rekalkulasi tier.
     * Single source of truth untuk POS kasir, pembayaran marketplace online, dan pelunasan servis.
     */
    public function tambahBelanjaDanPoin(Pelanggan|int $pelanggan, float $nominal, ?int $transaksiId = null): void
    {
        if ($nominal <= 0) {
            return;
        }

        $pelangganId = $pelanggan instanceof Pelanggan ? $pelanggan->id : $pelanggan;

        DB::transaction(function () use ($pelangganId, $nominal, $transaksiId) {
            $model = Pelanggan::where('id', $pelangganId)->lockForUpdate()->first();
            if (! $model) {
                return;
            }

            $model->increment('total_belanja_12bulan', $nominal);

            $konfigurasi = app(KonfigurasiService::class);
            $isMitra = $model->is_reseller || in_array($model->tipe_konsumen, ['reseller', 'agen'], true);
            $dapatPoin = ! $isMitra || $konfigurasi->mitraDapatPoin();

            $tierService = app(TierService::class);
            $poin = $dapatPoin ? $tierService->hitungPoin($nominal, $model->tierMembership) : 0;
            if ($poin > 0) {
                $saldoSebelum = (int) $model->poin_loyalty;
                $saldoSesudah = $saldoSebelum + $poin;
                $model->update(['poin_loyalty' => $saldoSesudah]);

                PelangganPoinLog::create([
                    'pelanggan_id' => $model->id,
                    'transaksi_id' => $transaksiId,
                    'tipe' => PelangganPoinLog::TIPE_EARNED,
                    'poin' => $poin,
                    'saldo_sebelum' => $saldoSebelum,
                    'saldo_sesudah' => $saldoSesudah,
                    'keterangan' => 'Perolehan poin dari transaksi'.($transaksiId ? " #{$transaksiId}" : ''),
                    'created_by' => auth()->id(),
                ]);
            }

            $tierService->recalcSatu($model);
        });
    }

    /**
     * Potong poin loyalty pelanggan untuk penukaran diskon (atomic & recorded).
     */
    public function tukarPoin(Pelanggan|int $pelanggan, int $poinDitukar, ?int $transaksiId = null, string $keterangan = ''): bool
    {
        if ($poinDitukar <= 0) {
            return true;
        }

        $pelangganId = $pelanggan instanceof Pelanggan ? $pelanggan->id : $pelanggan;

        return DB::transaction(function () use ($pelangganId, $poinDitukar, $transaksiId, $keterangan) {
            $model = Pelanggan::where('id', $pelangganId)->lockForUpdate()->first();
            if (! $model) {
                throw new \DomainException('Pelanggan tidak ditemukan untuk penukaran poin.');
            }

            $saldoSebelum = (int) $model->poin_loyalty;
            if ($saldoSebelum < $poinDitukar) {
                throw new \DomainException("Saldo poin pelanggan tidak mencukupi (Tersedia: {$saldoSebelum}, Diminta: {$poinDitukar})");
            }

            $saldoSesudah = $saldoSebelum - $poinDitukar;
            $model->update(['poin_loyalty' => $saldoSesudah]);

            PelangganPoinLog::create([
                'pelanggan_id' => $model->id,
                'transaksi_id' => $transaksiId,
                'tipe' => PelangganPoinLog::TIPE_REDEEMED,
                'poin' => -$poinDitukar,
                'saldo_sebelum' => $saldoSebelum,
                'saldo_sesudah' => $saldoSesudah,
                'keterangan' => $keterangan ?: 'Penukaran poin pada transaksi'.($transaksiId ? " #{$transaksiId}" : ''),
                'created_by' => auth()->id(),
            ]);

            return true;
        });
    }

    /**
     * Kembalikan poin loyalty yang telah ditukar (misalnya saat transaksi di-void/batal).
     */
    public function kembalikanPoin(Pelanggan|int $pelanggan, int $poinDikembalikan, ?int $transaksiId = null, string $keterangan = ''): void
    {
        if ($poinDikembalikan <= 0) {
            return;
        }

        $pelangganId = $pelanggan instanceof Pelanggan ? $pelanggan->id : $pelanggan;

        DB::transaction(function () use ($pelangganId, $poinDikembalikan, $transaksiId, $keterangan) {
            $model = Pelanggan::where('id', $pelangganId)->lockForUpdate()->first();
            if (! $model) {
                return;
            }

            $saldoSebelum = (int) $model->poin_loyalty;
            $saldoSesudah = $saldoSebelum + $poinDikembalikan;
            $model->update(['poin_loyalty' => $saldoSesudah]);

            PelangganPoinLog::create([
                'pelanggan_id' => $model->id,
                'transaksi_id' => $transaksiId,
                'tipe' => PelangganPoinLog::TIPE_REFUND,
                'poin' => $poinDikembalikan,
                'saldo_sebelum' => $saldoSebelum,
                'saldo_sesudah' => $saldoSesudah,
                'keterangan' => $keterangan ?: 'Pengembalian poin (transaksi void/batal)'.($transaksiId ? " #{$transaksiId}" : ''),
                'created_by' => auth()->id(),
            ]);
        });
    }

    /**
     * Tarik kembali poin perolehan belanja yang dibatalkan karena transaksi di-void.
     */
    public function tarikPoinBatal(Pelanggan|int $pelanggan, int $poinBatal, ?int $transaksiId = null, string $keterangan = ''): void
    {
        if ($poinBatal <= 0) {
            return;
        }

        $pelangganId = $pelanggan instanceof Pelanggan ? $pelanggan->id : $pelanggan;

        DB::transaction(function () use ($pelangganId, $poinBatal, $transaksiId, $keterangan) {
            $model = Pelanggan::where('id', $pelangganId)->lockForUpdate()->first();
            if (! $model) {
                return;
            }

            $saldoSebelum = (int) $model->poin_loyalty;
            $potong = min($saldoSebelum, $poinBatal);
            if ($potong <= 0) {
                return;
            }

            $saldoSesudah = $saldoSebelum - $potong;
            $model->update(['poin_loyalty' => $saldoSesudah]);

            PelangganPoinLog::create([
                'pelanggan_id' => $model->id,
                'transaksi_id' => $transaksiId,
                'tipe' => PelangganPoinLog::TIPE_PENYESUAIAN,
                'poin' => -$potong,
                'saldo_sebelum' => $saldoSebelum,
                'saldo_sesudah' => $saldoSesudah,
                'keterangan' => $keterangan ?: 'Pembatalan poin perolehan belanja (transaksi void)'.($transaksiId ? " #{$transaksiId}" : ''),
                'created_by' => auth()->id(),
            ]);
        });
    }

    /**
     * Tipe konsumen efektif pelanggan (retail|reseller|agen).
     * Kolom baru `tipe_konsumen` (default retail); fallback legacy is_reseller.
     */
    public function tipeKonsumen(?Pelanggan $pelanggan): string
    {
        if (! $pelanggan) {
            return 'retail';
        }
        $tipe = $pelanggan->tipe_konsumen;
        if (! $tipe) {
            $tipe = $pelanggan->is_reseller ? 'reseller' : 'retail';
        }

        return in_array($tipe, ['retail', 'reseller', 'agen'], true) ? $tipe : 'retail';
    }

    /**
     * Mode reward mitra (diskon_langsung | komisi_akumulasi).
     */
    public function modeRewardMitra(?Pelanggan $pelanggan): string
    {
        if (! $pelanggan) {
            return 'diskon_langsung';
        }

        if (! empty($pelanggan->mode_reward_mitra)) {
            return $pelanggan->mode_reward_mitra;
        }

        $config = app(KonfigurasiService::class);

        return $config->mitraRewardMode();
    }

    /**
     * Nilai tukar 1 poin loyalitas menjadi rupiah untuk pelanggan.
     * Mengutamakan rasio khusus pada tier membership pelanggan (bila dikonfigurasi),
     * atau fallback ke konfigurasi global sistem (default Rp 100).
     */
    public function nilaiTukarPoinPelanggan(?Pelanggan $pelanggan): float
    {
        if ($pelanggan && $pelanggan->tierMembership && (float) $pelanggan->tierMembership->poin_redeem_rupiah > 0) {
            return (float) $pelanggan->tierMembership->poin_redeem_rupiah;
        }

        return app(KonfigurasiService::class)->poinRedeemRupiah();
    }

    /**
     * Resolusi harga final per produk + pelanggan (SATU SUMBER KEBENARAN).
     *
     * @return array{harga: float, harga_dasar: float, diskon_nominal: float, potensi_komisi: float, mode_reward: string, alasan: string, tier: string|null}
     */
    public function resolveHarga(Produk $produk, ?Pelanggan $pelanggan = null, ?SkuVariant $variant = null, ?string $overrideModeReward = null): array
    {
        $hargaDasar = $variant && $variant->harga_jual_retail !== null
            ? (float) $variant->harga_jual_retail
            : (float) $produk->harga_jual_retail;

        if (! $pelanggan) {
            return [
                'harga' => $hargaDasar,
                'harga_dasar' => $hargaDasar,
                'diskon_nominal' => 0.0,
                'potensi_komisi' => 0.0,
                'mode_reward' => 'diskon_langsung',
                'alasan' => 'Harga Retail Standar',
                'tier' => null,
            ];
        }

        $tipe = $this->tipeKonsumen($pelanggan);
        $modeReward = ($tipe === 'reseller' || $tipe === 'agen')
            ? ($overrideModeReward ?: $this->modeRewardMitra($pelanggan))
            : 'diskon_langsung';

        // [B-FIX] `Model::getConnectionResolver()` adalah static GLOBAL: hanya
        // di-set sekali saat container Laravel boot dan tidak pernah
        // dikembalikan null. Jadi "resolver !== null" TIDAK berarti "DB siap" —
        // di konteks tanpa container (mis. unit test murni yang memanggil
        // PricingService langsung) resolver masih tertinggal tapi container-nya
        // sudah mati, sehingga query DB berikutnya lempar
        // "Target class [config] does not exist". Cek container juga supaya
        // price resolution tetap pure/kalkulatif saat DB tidak benar-benar bisa
        // dipakai (harga retail + diskon tier sudah cukup untuk fallback).
        $hasDb = Model::getConnectionResolver() !== null
            && Container::getInstance()->bound('config');
        $rows = $this->rowsHargaTier($produk, $variant, $hasDb);

        // Jika mode komisi_akumulasi aktif untuk reseller/agen:
        // Hitung harga tier mitra secara shadow untuk menentukan komisi, tetapi harga tagihan tetap retail.
        if ($modeReward === 'komisi_akumulasi' && ($tipe === 'reseller' || $tipe === 'agen')) {
            $hargaTierMitra = null;
            if ($pelanggan->tier_membership_id) {
                $eksak = $this->filterRows($rows, tierId: $pelanggan->tier_membership_id, tipe: $tipe)
                    ->first(fn ($r) => $r->nominal_tetap !== null || $r->persen_diskon !== null);
                if ($eksak) {
                    $hasilMitra = $this->hitungDariTierBaru($eksak, $hargaDasar, '', null);
                    $hargaTierMitra = $hasilMitra['harga'];
                }
            }

            if ($hargaTierMitra === null) {
                $tipeDefault = $this->filterRows($rows, tierId: null, tipe: $tipe)
                    ->first(fn ($r) => ($r->nominal_tetap !== null || $r->persen_diskon !== null) && $r->is_reseller !== true);
                if ($tipeDefault) {
                    $hasilMitra = $this->hitungDariTierBaru($tipeDefault, $hargaDasar, '', null);
                    $hargaTierMitra = $hasilMitra['harga'];
                }
            }

            if ($hargaTierMitra === null && $pelanggan->is_reseller) {
                $legacyReseller = $rows->first(fn ($r) => $r->is_reseller === true && $r->tier_membership_id === null);
                if ($legacyReseller && (float) $legacyReseller->harga > 0) {
                    $hargaTierMitra = (float) $legacyReseller->harga;
                }
            }

            // Fallback skema default global CRM jika harga spesifik produk kosong
            if ($hargaTierMitra === null) {
                $konfig = app(KonfigurasiService::class);
                $persenDefault = $tipe === 'agen' ? $konfig->agenDefaultPersen() : $konfig->resellerDefaultPersen();
                if ($persenDefault > 0) {
                    $diskonDefault = round(($hargaDasar * $persenDefault) / 100, 2);
                    $hargaTierMitra = max(0.0, $hargaDasar - $diskonDefault);
                }
            }

            $potensiKomisi = $hargaTierMitra !== null ? max(0.0, round($hargaDasar - $hargaTierMitra, 2)) : 0.0;

            return [
                'harga' => $hargaDasar,
                'harga_dasar' => $hargaDasar,
                'diskon_nominal' => 0.0,
                'potensi_komisi' => $potensiKomisi,
                'mode_reward' => 'komisi_akumulasi',
                'alasan' => 'Harga Retail (Komisi Akumulasi '.($tipe === 'reseller' ? 'Reseller' : 'Agen').')',
                'tier' => $tipe === 'reseller' ? 'Reseller' : 'Agen',
            ];
        }

        // 1. HargaTier baru — eksak (produk [+ varian], tier pelanggan, tipe_konsumen)
        if ($pelanggan->tier_membership_id) {
            $eksak = $this->filterRows($rows, tierId: $pelanggan->tier_membership_id, tipe: $tipe)
                ->first(fn ($r) => $r->nominal_tetap !== null || $r->persen_diskon !== null);
            if ($eksak) {
                return $this->hitungDariTierBaru($eksak, $hargaDasar, 'Harga Khusus Tier ', $pelanggan->tierMembership?->nama);
            }
        }

        // 2. Legacy reseller (harga_tier.is_reseller=1 → `harga`), hanya bila pelanggan reseller
        if ($pelanggan->is_reseller) {
            $reseller = $rows->first(fn ($r) => $r->is_reseller === true && $r->tier_membership_id === null);
            if ($reseller && $reseller->harga !== null) {
                $final = (float) $reseller->harga;
                // Baris legacy yang sudah di-seed nominal_tetap (placeholder) tidak boleh
                // mengalahkan harga legacy — `harga` adalah sumber untuk jalur legacy.
                if ($final > 0) {
                    return [
                        'harga' => $final,
                        'harga_dasar' => $hargaDasar,
                        'diskon_nominal' => max(0, $hargaDasar - $final),
                        'potensi_komisi' => 0.0,
                        'mode_reward' => 'diskon_langsung',
                        'alasan' => 'Harga Khusus Reseller',
                        'tier' => 'Reseller',
                    ];
                }
            }
        }

        // 3. Legacy tier override (harga_tier.tier_membership_id = tier pelanggan → `harga`)
        if ($pelanggan->tier_membership_id) {
            $tierOverride = $this->filterRows($rows, tierId: $pelanggan->tier_membership_id)
                ->first(fn ($r) => $r->harga !== null && $r->nominal_tetap === null && $r->persen_diskon === null);
            if ($tierOverride) {
                $final = (float) $tierOverride->harga;

                return [
                    'harga' => $final,
                    'harga_dasar' => $hargaDasar,
                    'diskon_nominal' => max(0, $hargaDasar - $final),
                    'potensi_komisi' => 0.0,
                    'mode_reward' => 'diskon_langsung',
                    'alasan' => 'Harga Khusus Tier '.($pelanggan->tierMembership?->nama ?? ''),
                    'tier' => $pelanggan->tierMembership?->nama,
                ];
            }
        }

        // 4. Diskon tier CRM (diskon_persen) — perilaku existing dipertahankan
        $tier = $pelanggan->relationLoaded('tierMembership')
            ? $pelanggan->tierMembership
            : ($hasDb ? $pelanggan->tierMembership : null);
        if ($tier && (float) $tier->diskon_persen > 0) {
            $diskonNominal = round(($hargaDasar * (float) $tier->diskon_persen) / 100, 2);
            $finalHarga = max(0, $hargaDasar - $diskonNominal);

            return [
                'harga' => $finalHarga,
                'harga_dasar' => $hargaDasar,
                'diskon_nominal' => $diskonNominal,
                'potensi_komisi' => 0.0,
                'mode_reward' => 'diskon_langsung',
                'alasan' => "Diskon {$tier->diskon_persen}% Tier {$tier->nama}",
                'tier' => $tier->nama,
            ];
        }

        // 5. HargaTier tipe-default (produk, tier NULL, tipe_konsumen) — [T-44]
        $tipeDefault = $this->filterRows($rows, tierId: null, tipe: $tipe)
            ->first(fn ($r) => ($r->nominal_tetap !== null || $r->persen_diskon !== null)
                && $r->is_reseller !== true); // baris legacy reseller = bukan harga tipe-default
        if ($tipeDefault) {
            // Nominal placeholder hasil seed = harga_jual → sama dengan fallback; tetap dievaluasi
            // agar struktur harga per tipe_konsumen konsisten (harga tidak berubah vs perilaku lama).
            return $this->hitungDariTierBaru($tipeDefault, $hargaDasar, 'Harga Khusus ', null);
        }

        // 5b. Fallback default global CRM untuk Reseller / Agen (jika baris master produk tidak diset manual)
        if (in_array($tipe, ['reseller', 'agen'], true)) {
            $konfig = app(KonfigurasiService::class);
            $persenDefault = $tipe === 'agen' ? $konfig->agenDefaultPersen() : $konfig->resellerDefaultPersen();
            if ($persenDefault > 0) {
                $diskonNominal = round(($hargaDasar * $persenDefault) / 100, 2);
                $finalHarga = max(0.0, $hargaDasar - $diskonNominal);

                return [
                    'harga' => $finalHarga,
                    'harga_dasar' => $hargaDasar,
                    'diskon_nominal' => $diskonNominal,
                    'potensi_komisi' => 0.0,
                    'mode_reward' => 'diskon_langsung',
                    'alasan' => 'Skema Default '.($tipe === 'agen' ? 'Agen' : 'Reseller')." ({$persenDefault}%)",
                    'tier' => $tipe === 'agen' ? 'Agen' : 'Reseller',
                ];
            }
        }

        // 6. Fallback retail
        return [
            'harga' => $hargaDasar,
            'harga_dasar' => $hargaDasar,
            'diskon_nominal' => 0.0,
            'potensi_komisi' => 0.0,
            'mode_reward' => 'diskon_langsung',
            'alasan' => 'Harga Retail Standar',
            'tier' => null,
        ];
    }

    /**
     * Kumpulkan baris HargaTier produk (via relasi bila sudah di-load, else DB bila tersedia).
     */
    protected function rowsHargaTier(Produk $produk, ?SkuVariant $variant, bool $hasDb): Collection
    {
        $rows = collect();
        if ($produk->relationLoaded('hargaTier')) {
            $rows = $produk->hargaTier;
        } elseif ($hasDb && $produk->id) {
            $query = HargaTier::where('produk_id', $produk->id);
            if ($variant && $variant->id) {
                $query->where(function ($q) use ($variant) {
                    $q->whereNull('sku_variant_id')->orWhere('sku_variant_id', $variant->id);
                });
            }
            $rows = $query->get();
        }
        if ($variant && $variant->id && $rows->count()) {
            // Prioritaskan baris spesifik varian di atas baris produk-umum
            $spesifik = $rows->where('sku_variant_id', $variant->id)->values();
            $umum = $rows->whereNull('sku_variant_id')->values();

            return $spesifik->count() ? $spesifik->merge($umum) : $rows;
        }

        return $rows;
    }

    protected function filterRows(Collection $rows, ?int $tierId = null, ?string $tipe = null): Collection
    {
        return $rows->filter(function ($r) use ($tierId, $tipe) {
            // tier: tierId null → hanya baris tanpa tier (tipe-default); non-null → eksak
            $tierMatch = $tierId === null
                ? ($r->tier_membership_id === null)
                : ((int) $r->tier_membership_id === $tierId);
            $tipeMatch = $tipe === null || ($r->tipe_konsumen ?: 'retail') === $tipe;

            return $tierMatch && $tipeMatch;
        });
    }

    protected function hitungDariTierBaru(HargaTier $row, float $hargaDasar, string $alasanPrefix, ?string $tierNama): array
    {
        if ($row->nominal_tetap !== null) {
            $final = (float) $row->nominal_tetap;
            $alasan = $alasanPrefix.($tierNama ?? $this->tipeLabel($row->tipe_konsumen));
            $tier = $tierNama ?? ($row->tipe_konsumen === 'reseller' ? 'Reseller' : null);
        } else {
            $final = round($hargaDasar * (1 - (float) ($row->persen_diskon ?? 0) / 100), 2);
            $alasan = $alasanPrefix.($tierNama ?? $this->tipeLabel($row->tipe_konsumen));
            $tier = $tierNama ?? ($row->tipe_konsumen === 'reseller' ? 'Reseller' : null);
        }

        return [
            'harga' => max(0, $final),
            'harga_dasar' => $hargaDasar,
            'diskon_nominal' => max(0, $hargaDasar - max(0, $final)),
            'potensi_komisi' => 0.0,
            'mode_reward' => 'diskon_langsung',
            'alasan' => $alasan,
            'tier' => $tier,
        ];
    }

    protected function tipeLabel(?string $tipe): string
    {
        return match ($tipe) {
            'reseller' => 'Reseller',
            'agen' => 'Agen',
            default => 'Retail',
        };
    }
}
