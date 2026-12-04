<?php

namespace App\Modules\Marketplace\Livewire;

use App\Modules\Crm\Models\Pelanggan;
use App\Modules\Crm\Models\TierMembership;
use App\Modules\Crm\Models\VoucherCampaign;
use App\Modules\Crm\Models\VoucherCode;
use App\Modules\Crm\Services\PelangganService;
use App\Modules\Crm\Services\VoucherService;
use App\Modules\Marketplace\Models\PelangganDeviceSession;
use App\Modules\Marketplace\Services\PaymentBrandService;
use App\Modules\Marketplace\Support\HargaTampilan;
use App\Modules\Notifikasi\Models\NotifikasiKeluar;
use App\Modules\Notifikasi\Services\WhatsAppGatewayService;
use App\Modules\Pos\Models\Transaksi;
use App\Modules\Rbac\Services\SessionManagementService;
use App\Modules\Servis\Models\TiketServis;
use App\Modules\Wms\Services\QrCodeService;
use App\Support\NomorTeleponIndonesia;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Dashboard pelanggan marketplace (ACCOUNT-01..05):
 * riwayat order, tracking servis, komisi reseller, status membership, poin loyalty,
 * serta manajemen profil konsumen (ganti username, profil picture, & password).
 *
 * @property-read Collection<int, PelangganDeviceSession> $perangkat
 * @property-read Transaksi|null $selectedOrder
 * @property-read array<int, array<string, mixed>> $orderHargaTampilan
 * @property-read mixed $orders
 * @property-read mixed $notifikasi
 * @property-read mixed $servis
 * @property-read mixed $komisi
 * @property-read mixed $downlines
 * @property-read mixed $tiers
 * @property-read array<string, mixed> $membershipInfo
 * @property-read Collection<int, array<string, mixed>> $vouchers
 */
class CustomerAccount extends Component
{
    use WithFileUploads;

    public const VALID_TABS = ['orders', 'servis', 'notifikasi', 'komisi', 'membership', 'profil', 'sesi'];

    public string $activeTab = 'orders'; // orders, servis, notifikasi, komisi, membership, profil

    // Profil Form State
    public string $nama = '';

    public string $username = '';

    public string $email = '';

    public string $telepon = '';

    public string $tanggalLahir = '';

    public string $alamat = '';

    public float|string|null $latitude = null;

    public float|string|null $longitude = null;

    // Wajib diisi bila nomor HP / email diubah (re-authentikasi, ISO 27001 A.9.4.2)
    public string $identitasPassword = '';

    // OTP wajib bila nomor HP diganti
    public string $otpPerubahan = '';

    public bool $otpPerubahanTerkirim = false;

    public $avatarUpload = null;

    // Ganti Password Form State
    public string $currentPassword = '';

    public string $newPassword = '';

    public string $newPassword_confirmation = '';

    // Order Detail Modal State
    public ?int $selectedOrderId = null;

    public bool $showOrderDetailModal = false;

    public bool $showVoucherQrModal = false;

    public string $selectedVoucherKode = '';

    public string $selectedVoucherQrSvg = '';

    public function mount(?string $tab = null): void
    {
        $tabParam = $tab ?: request()->query('tab');
        if ($tabParam && in_array($tabParam, self::VALID_TABS, true)) {
            $this->activeTab = $tabParam;
        }

        $customer = auth('customer')->user();
        if ($customer) {
            $this->nama = $customer->nama ?? '';
            $this->username = $customer->username ?? '';
            $this->email = $customer->email ?? '';
            $this->telepon = $customer->telepon ?? '';
            $this->tanggalLahir = $customer->tanggal_lahir?->format('Y-m-d') ?? '';
            $this->alamat = $customer->alamat ?? '';
            $this->latitude = $customer->latitude;
            $this->longitude = $customer->longitude;
        }
    }

    public function switchTab(string $tab): void
    {
        if (! in_array($tab, self::VALID_TABS, true)) {
            return;
        }

        $this->activeTab = $tab;
        $this->dispatch('tab-changed', tab: $tab, url: url('/account/'.$tab));
    }

    public function bukaDetailOrder(int $orderId): void
    {
        $customer = auth('customer')->user();
        if (! $customer) {
            return;
        }

        $order = Transaksi::where('pelanggan_id', $customer->id)->find($orderId);
        if ($order) {
            $this->selectedOrderId = $order->id;
            $this->showOrderDetailModal = true;
        }
    }

    public function tutupDetailOrder(): void
    {
        $this->showOrderDetailModal = false;
        $this->selectedOrderId = null;
    }

    public function getSelectedOrderProperty(): ?Transaksi
    {
        if (! $this->selectedOrderId) {
            return null;
        }

        $customer = auth('customer')->user();
        if (! $customer) {
            return null;
        }

        return Transaksi::with(['items.produk', 'items.skuVariant', 'cabang', 'pengiriman'])
            ->where('pelanggan_id', $customer->id)
            ->find($this->selectedOrderId);
    }

    public function getOrdersProperty()
    {
        $customer = auth('customer')->user();
        if (! $customer) {
            return collect();
        }

        return Transaksi::with(['items.produk', 'cabang', 'pengiriman'])
            ->where('pelanggan_id', $customer->id)
            ->latest()
            ->limit(20)
            ->get();
    }

    public function getNotifikasiProperty()
    {
        $customer = auth('customer')->user();
        if (! $customer) {
            return collect();
        }

        // Auto-resolve notifikasi menunggu pembayaran untuk pesanan yang sudah lunas/selesai
        if ($this->activeTab === 'notifikasi') {
            $unreadOrdersNotif = NotifikasiKeluar::forPelanggan($customer->id)
                ->whereNull('read_at')
                ->whereNotNull('payload->transaksi_id')
                ->get();

            foreach ($unreadOrdersNotif as $notif) {
                $transaksiId = $notif->payload['transaksi_id'] ?? null;
                if ($transaksiId) {
                    $transaksi = Transaksi::find($transaksiId);
                    if ($transaksi && in_array($transaksi->status, ['lunas', 'diproses', 'dikirim', 'siap_diambil', 'selesai', 'batal'], true)) {
                        $judul = strtolower($notif->judul ?? '');
                        $konten = strtolower($notif->konten ?? '');
                        if (str_contains($judul, 'pesanan berhasil didaftarkan') || str_contains($konten, 'selesaikan pembayaran')) {
                            $notif->update(['read_at' => now()]);
                        }
                    }
                }
            }
        }

        return NotifikasiKeluar::forPelanggan($customer->id)
            ->latest()
            ->limit(20)
            ->get();
    }

    public function markNotifikasiRead(int $id): void
    {
        $notif = NotifikasiKeluar::find($id);
        if ($notif && $notif->pelanggan_id === auth('customer')->id()) {
            $notif->update(['read_at' => now()]);
        }
    }

    /**
     * [T-05] Metode `bayarPesanan()` simulasi (status lunas + stok + jurnal
     * langsung dari frontend) DIHAPUS — pembayaran kini alur nyata Duitku:
     *   1. UI (Alpine) ambil daftar metode  → GET  /api/payment/methods?amount=...
     *   2. Konfirmasi metode                 → POST /api/payment/create
     *   3. Redirect browser ke `payment_url` (halaman checkout Duitku).
     * Konfirmasi lunas, potong stok, jurnal, komisi & notifikasi semuanya
     * diproses oleh webhook PAY-02 (`PaymentController::webhook`) — tidak ada
     * lagi penulisan status dari sisi frontend.
     */

    /**
     * Batalkan pesanan oleh konsumen jika belum dibayar.
     */
    public function batalkanPesanan(int $id): void
    {
        $customer = auth('customer')->user();
        if (! $customer) {
            return;
        }

        $transaksi = Transaksi::where('pelanggan_id', $customer->id)
            ->where('id', $id)
            ->where('status', 'menunggu_pembayaran')
            ->firstOrFail();

        $transaksi->update([
            'status' => 'batal',
            'catatan' => trim(($transaksi->catatan ?? '').' [Dibatalkan oleh konsumen]'),
        ]);

        $this->dispatch('alert', ['type' => 'info', 'message' => "Pesanan {$transaksi->no_transaksi} telah dibatalkan."]);
    }

    public function getServisProperty()
    {
        $customer = auth('customer')->user();
        if (! $customer) {
            return collect();
        }

        // [B-15c] Select eksplisit — `foto_unit` (base64, ratusan KB per tiket) tidak
        // pernah dirender di halaman pelanggan (hanya status/keluhan/garansi/link
        // tracking), tapi ikut ter-fetch karena `select *`.
        //
        // CATATAN: baris TIDAK dipotong dengan limit — kartu statistik di header
        // memakai `$servis->count()` dari koleksi yang sama, jadi limit akan
        // diam-diam mengubah angka. Scope per pelanggan (where pelanggan_id) tetap.
        return TiketServis::with('garansi', 'jenisServis')
            ->where('pelanggan_id', $customer->id)
            ->select([
                'id', 'no_tiket', 'pelanggan_id', 'cabang_id', 'jenis_servis_id', 'teknisi_id',
                'jenis_hp', 'keluhan', 'status', 'token_approval', 'estimasi_biaya', 'status_pembayaran',
                'tanggal_terima', 'tanggal_selesai', 'tanggal_diambil', 'created_at',
            ])
            ->latest()
            ->get();
    }

    public function getKomisiProperty()
    {
        $customer = auth('customer')->user();
        if (! $customer || ! $customer->is_reseller) {
            return collect();
        }

        // [B-15c] Select eksplisit (angka di header = sum koleksi ini → tidak boleh
        // dipotong; hanya kolom yang tidak dirender yang dibuang).
        return $customer->komisi()
            ->select(['id', 'no_komisi', 'status', 'keterangan', 'nominal_komisi', 'created_at'])
            ->latest()
            ->get();
    }

    public function getDownlinesProperty()
    {
        $customer = auth('customer')->user();
        if (! $customer || empty($customer->kode_agen)) {
            return collect();
        }

        return Pelanggan::where('referral_kode', $customer->kode_agen)
            ->where('id', '!=', $customer->id)
            ->select(['id', 'nama', 'telepon', 'tipe_konsumen', 'total_belanja_12bulan', 'created_at'])
            ->latest()
            ->get();
    }

    // ===== MANAJEMEN SESI PERANGKAT (ISO 27001 A.9.4.2) =====

    /**
     * @return Collection<int, PelangganDeviceSession>
     */
    public function getPerangkatProperty(): Collection
    {
        $customer = auth('customer')->user();
        if (! $customer) {
            return collect();
        }

        return app(SessionManagementService::class)->getPelangganDeviceList($customer->id);
    }

    public function akhiriSesi(string $deviceToken): void
    {
        $customer = auth('customer')->user();
        if (! $customer) {
            return;
        }

        if ($deviceToken === (string) session('customer_device_token', '')) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Tidak dapat mengakhiri sesi yang sedang digunakan. Silakan keluar dari akun ini.']);

            return;
        }

        if (app(SessionManagementService::class)->forceLogoutPelangganDevice($deviceToken, $customer->id)) {
            $this->dispatch('alert', ['type' => 'success', 'message' => 'Sesi perangkat berhasil diakhiri.']);
        } else {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Sesi perangkat tidak ditemukan atau sudah tidak aktif.']);
        }
    }

    public function akhiriSemuaSesiLain(): void
    {
        $customer = auth('customer')->user();
        if (! $customer) {
            return;
        }

        $count = app(SessionManagementService::class)->forceLogoutAllPelanggan(
            $customer->id,
            (string) session('customer_device_token', '')
        );

        $this->dispatch('alert', ['type' => 'success', 'message' => "{$count} sesi perangkat lain telah diakhiri."]);
    }

    public function getTiersProperty()
    {
        return TierMembership::where('is_active', true)
            ->orderBy('min_belanja_12bulan', 'asc')
            ->get();
    }

    public function getMembershipInfoProperty(): array
    {
        $customer = auth('customer')->user();
        if (! $customer) {
            return [];
        }

        $customer->loadMissing('tierMembership');
        $currentTier = $customer->tierMembership;
        $totalBelanja = (float) ($customer->total_belanja_12bulan ?? 0);
        $tiers = $this->tiers;

        $nextTier = $tiers->first(fn ($t) => (float) $t->min_belanja_12bulan > $totalBelanja);

        $progress = 100;
        $kekurangan = 0.0;
        if ($nextTier) {
            $minCurrent = $currentTier ? (float) $currentTier->min_belanja_12bulan : 0.0;
            $minNext = (float) $nextTier->min_belanja_12bulan;
            $range = max(1.0, $minNext - $minCurrent);
            $progress = (int) min(100, max(0, round((($totalBelanja - $minCurrent) / $range) * 100)));
            $kekurangan = max(0.0, $minNext - $totalBelanja);
        }

        return [
            'currentTier' => $currentTier,
            'tierName' => $currentTier?->nama ?? ($customer->is_reseller ? 'Reseller' : 'Retail / Standar'),
            'diskonPersen' => (float) ($currentTier?->diskon_persen ?? 0),
            'poinMultiplier' => (float) ($currentTier?->poin_multiplier ?? 1.0),
            'totalBelanja' => $totalBelanja,
            'poinLoyalty' => (int) ($customer->poin_loyalty ?? 0),
            'nextTier' => $nextTier,
            'kekurangan' => $kekurangan,
            'progress' => $progress,
            'allTiers' => $tiers,
        ];
    }

    public function kirimOtpPerubahan(): void
    {
        $customer = auth('customer')->user();
        $teleponBaru = NomorTeleponIndonesia::standar($this->telepon ?: '');

        if (! NomorTeleponIndonesia::validIndonesia($teleponBaru) || strlen($teleponBaru) > 15) {
            throw ValidationException::withMessages(['telepon' => 'Nomor WhatsApp baru tidak valid.']);
        }

        if (Pelanggan::where('telepon', $teleponBaru)->where('id', '!=', $customer->id)->exists()) {
            throw ValidationException::withMessages(['telepon' => 'Nomor HP tersebut sudah digunakan member lain.']);
        }

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        session(['customer_phone_change_otp' => [
            'telepon' => $teleponBaru,
            'hash' => Hash::make($otp),
            'expires_at' => now()->addMinutes(5)->timestamp,
            'attempts' => 0,
        ]]);

        app(WhatsAppGatewayService::class)->kirim(
            $teleponBaru,
            'Kode OTP perubahan nomor Anda: '.$otp.'. Berlaku 5 menit. Jangan bagikan kode ini.'
        );

        $this->otpPerubahanTerkirim = true;
        $this->dispatch('alert', ['type' => 'success', 'message' => 'OTP dikirim ke nomor baru. Masukkan 6 digit kode sebelum menyimpan.']);
    }

    public function simpanProfil(): void
    {
        $customer = auth('customer')->user();
        if (! $customer) {
            return;
        }

        $teleponBaru = ! empty($this->telepon)
            ? app(PelangganService::class)->normalizePhone($this->telepon)
            : $customer->telepon;

        // Simpan dalam format kanonik sebelum validasi unik, dan anggap nomor
        // lama 08… dengan input 62… sebagai nomor yang sama (bukan perubahan identitas).
        if (! empty($this->telepon) && $teleponBaru !== '') {
            $this->telepon = $teleponBaru;
        }
        $teleponLamaStandar = NomorTeleponIndonesia::standar($customer->telepon);

        $identitasBerubah =
            ($teleponBaru !== '' && $teleponBaru !== $teleponLamaStandar)
            || trim((string) $this->email) !== (string) ($customer->email ?? '');

        $this->validate([
            'nama' => 'required|string|max:255',
            'username' => 'nullable|string|min:3|max:40|regex:/^[a-zA-Z0-9._-]+$/|unique:pelanggan,username,'.$customer->id,
            'email' => 'nullable|email|max:255|unique:pelanggan,email,'.$customer->id,
            'telepon' => 'nullable|string|min:9|max:20|unique:pelanggan,telepon,'.$customer->id,
            'tanggalLahir' => 'nullable|date',
            'alamat' => 'nullable|string|max:500',
            'latitude' => 'nullable|numeric|min:-90|max:90',
            'longitude' => 'nullable|numeric|min:-180|max:180',
            'avatarUpload' => 'nullable|image|max:2048',
            'identitasPassword' => 'nullable|string',
        ], [
            'username.regex' => 'Username hanya boleh huruf, angka, titik, dash, dan garis bawah.',
            'username.unique' => 'Username tersebut sudah digunakan pelanggan lain.',
            'telepon.min' => 'Nomor HP tidak valid (minimal 9 digit).',
            'telepon.unique' => 'Nomor HP tersebut sudah digunakan member lain.',
            'tanggalLahir.date' => 'Format tanggal lahir tidak valid.',
            'avatarUpload.max' => 'Ukuran foto profil maksimal 2MB.',
        ]);

        // [ISO 27001 A.9.4.1/A.9.4.2] Mengubah identitas yang dipakai login
        // (nomor HP / email) wajib re-authentikasi dengan kata sandi saat ini,
        // supaya sesi yang bocor tidak bisa mengunci pemilik akun.
        if ($identitasBerubah) {
            if (empty($this->identitasPassword)) {
                throw ValidationException::withMessages([
                    'identitasPassword' => 'Kata sandi saat ini wajib diisi untuk mengubah nomor HP / email.',
                ]);
            }

            if (! Hash::check($this->identitasPassword, (string) $customer->password)) {
                throw ValidationException::withMessages([
                    'identitasPassword' => 'Kata sandi saat ini tidak cocok.',
                ]);
            }
        }

        // Nomor baru menjadi identitas login & tujuan WA hanya setelah OTP cocok.
        $nomorBerubah = $teleponBaru !== '' && $teleponBaru !== $teleponLamaStandar;
        if ($nomorBerubah) {
            $otpSession = session('customer_phone_change_otp');
            if (! is_array($otpSession)
                || ($otpSession['telepon'] ?? '') !== $teleponBaru
                || now()->timestamp > (int) ($otpSession['expires_at'] ?? 0)
                || (int) ($otpSession['attempts'] ?? 0) >= 5
                || ! Hash::check(trim($this->otpPerubahan), (string) ($otpSession['hash'] ?? ''))) {
                $attempts = is_array($otpSession) ? (int) ($otpSession['attempts'] ?? 0) + 1 : 1;
                session(['customer_phone_change_otp' => array_merge(is_array($otpSession) ? $otpSession : [], ['attempts' => $attempts])]);

                throw ValidationException::withMessages([
                    'otpPerubahan' => $attempts >= 5
                        ? 'Terlalu banyak percobaan OTP. Kirim ulang OTP.'
                        : 'Kode OTP tidak valid atau sudah kedaluwarsa.',
                ]);
            }
        }

        $latitude = ($this->latitude === '' || $this->latitude === null) ? null : (float) $this->latitude;
        $longitude = ($this->longitude === '' || $this->longitude === null) ? null : (float) $this->longitude;
        if (($latitude === null) !== ($longitude === null)) {
            throw ValidationException::withMessages([
                'latitude' => 'Latitude dan longitude harus diisi berdua, atau keduanya dikosongkan.',
            ]);
        }

        $updateData = [
            'nama' => trim($this->nama),
            'username' => ! empty($this->username) ? trim($this->username) : null,
            'email' => ! empty($this->email) ? trim($this->email) : null,
            'telepon' => $teleponBaru,
            'tanggal_lahir' => ! empty($this->tanggalLahir) ? $this->tanggalLahir : null,
            'alamat' => ! empty($this->alamat) ? trim($this->alamat) : null,
        ];

        if (Schema::hasColumns('pelanggan', ['latitude', 'longitude'])) {
            $updateData['latitude'] = $latitude;
            $updateData['longitude'] = $longitude;
        }

        if ($nomorBerubah) {
            $updateData['telepon_terverifikasi_pada'] = now();
            session()->forget('customer_phone_change_otp');
            $this->otpPerubahan = '';
            $this->otpPerubahanTerkirim = false;
        }

        if ($this->avatarUpload) {
            $path = $this->avatarUpload->store('avatars/customers', 'public');
            $updateData['avatar'] = '/storage/'.$path;
            $this->avatarUpload = null;
        }

        $customer->update($updateData);

        $this->identitasPassword = '';

        $this->dispatch('alert', ['type' => 'success', 'message' => 'Profil akun Anda berhasil diperbarui.']);
    }

    public function hapusAvatar(): void
    {
        $customer = auth('customer')->user();
        if (! $customer) {
            return;
        }

        $customer->update(['avatar' => null]);
        $this->avatarUpload = null;

        $this->dispatch('alert', ['type' => 'info', 'message' => 'Foto profil telah dihapus.']);
    }

    public function updatePassword(): void
    {
        $customer = auth('customer')->user();
        if (! $customer) {
            return;
        }

        $this->validate([
            'currentPassword' => 'required|string',
            'newPassword' => 'required|string|min:6|confirmed',
        ], [
            'currentPassword.required' => 'Kata sandi saat ini wajib diisi.',
            'newPassword.required' => 'Kata sandi baru wajib diisi.',
            'newPassword.min' => 'Kata sandi baru minimal 6 karakter.',
            'newPassword.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        if (! Hash::check($this->currentPassword, $customer->password)) {
            throw ValidationException::withMessages([
                'currentPassword' => 'Kata sandi saat ini tidak cocok.',
            ]);
        }

        $customer->update([
            'password' => Hash::make($this->newPassword),
        ]);

        // [ISO 27001 A.9.4.2] Ganti kata sandi mengakhiri semua sesi perangkat lain.
        app(SessionManagementService::class)->forceLogoutAllPelanggan(
            $customer->id,
            (string) session('customer_device_token', '')
        );

        $this->reset(['currentPassword', 'newPassword', 'newPassword_confirmation']);

        $this->dispatch('alert', ['type' => 'success', 'message' => 'Kata sandi akun Anda berhasil diperbarui.']);
    }

    public function bukaQrVoucher(string $kode): void
    {
        $this->selectedVoucherKode = $kode;
        $this->selectedVoucherQrSvg = app(QrCodeService::class)->generateSvg(
            app(VoucherService::class)->qrPayload($kode),
            200,
            4
        );
        $this->showVoucherQrModal = true;
    }

    public function getVouchersProperty(): Collection
    {
        $customer = auth('customer')->user();
        if (! $customer || ! Schema::hasTable('voucher_codes') || ! Schema::hasTable('voucher_campaigns')) {
            return collect();
        }

        $personal = VoucherCode::with('campaign')
            ->where('assigned_pelanggan_id', $customer->id)
            ->where('status', 'aktif')
            ->whereHas('campaign', fn ($q) => $q->where('status', 'aktif')->where('berakhir_at', '>=', now()))
            ->get();

        $publik = VoucherCampaign::where('status', 'aktif')
            ->where('mode_kode', 'single_public')
            ->where('berakhir_at', '>=', now())
            ->whereIn('target_audiens', ['semua', 'member_only'])
            ->limit(6)
            ->get();

        return $personal->map(fn ($vc) => [
            'kode' => $vc->kode,
            'nama' => $vc->campaign?->nama ?? 'Voucher Spesial',
            'potongan' => $vc->campaign?->tipe_potongan === 'persen'
                ? rtrim(rtrim(number_format((float) $vc->campaign->nilai_potongan, 2, '.', ''), '0'), '.').'%'
                : 'Rp '.number_format((float) ($vc->campaign?->nilai_potongan ?? 0), 0, ',', '.'),
            'berakhir' => $vc->campaign?->berakhir_at?->format('d M Y') ?? '-',
            'personal' => true,
        ])->concat($publik->map(fn ($c) => [
            'kode' => (string) $c->kode_utama,
            'nama' => $c->nama,
            'potongan' => $c->tipe_potongan === 'persen'
                ? rtrim(rtrim(number_format((float) $c->nilai_potongan, 2, '.', ''), '0'), '.').'%'
                : 'Rp '.number_format((float) $c->nilai_potongan, 0, ',', '.'),
            'berakhir' => $c->berakhir_at?->format('d M Y') ?? '-',
            'personal' => false,
        ]))->values();
    }

    /**
     * Data coret/potongan item pada rincian pesanan.
     */
    public function getOrderHargaTampilanProperty(): array
    {
        if (! $this->selectedOrder) {
            return [];
        }

        $rows = [];
        foreach ($this->selectedOrder->items as $item) {
            $rows[$item->id] = HargaTampilan::dariOrderItem($item);
        }

        return $rows;
    }

    public function render()
    {
        // [B-15c] Computed property WAJIB di-pass eksplisit ke view — blade memakai
        // `$orders` / `$servis` / `$komisi` (bukan `$this->...`), sedangkan variabel
        // computed tidak otomatis tersedia di view (pola wajib project, AGENTS.md).
        return view('modules.marketplace.livewire.customer-account', [
            'customer' => auth('customer')->user(),
            'orders' => $this->orders,
            'selectedOrder' => $this->selectedOrder,
            'orderHargaTampilan' => $this->orderHargaTampilan,
            'servis' => $this->servis,
            'notifikasi' => $this->notifikasi,
            'komisi' => $this->komisi,
            'downlines' => $this->downlines,
            'perangkat' => $this->activeTab === 'sesi' ? $this->perangkat : collect(),
            'membershipInfo' => $this->activeTab === 'membership' ? $this->membershipInfo : [],
            'vouchers' => $this->activeTab === 'membership' ? $this->vouchers : collect(),
            'paymentBrand' => app(PaymentBrandService::class)->info(),
        ])->layout('layouts.marketplace', ['title' => 'Akun Saya']);
    }
}
