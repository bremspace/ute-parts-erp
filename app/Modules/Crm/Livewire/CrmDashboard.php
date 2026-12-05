<?php

namespace App\Modules\Crm\Livewire;

use App\Models\Kontak;
use App\Modules\Crm\Jobs\DispatchBroadcastKampanyeJob;
use App\Modules\Crm\Models\KampanyeBroadcast;
use App\Modules\Crm\Models\Pelanggan;
use App\Modules\Crm\Models\TierMembership;
use App\Modules\Crm\Models\VoucherCampaign;
use App\Modules\Crm\Services\BroadcastService;
use App\Modules\Crm\Services\IndonesiaRegionService;
use App\Modules\Crm\Services\KonfigurasiService;
use App\Modules\Crm\Services\MemberPhotoService;
use App\Modules\Crm\Services\PelangganService;
use App\Modules\Crm\Services\TierService;
use App\Modules\Notifikasi\Services\CloudWaService;
use App\Modules\Notifikasi\Services\WaTemplateService;
use App\Modules\Pos\Models\Transaksi;
use App\Modules\Rbac\Models\Cabang;
use App\Modules\Rbac\Services\AuditService;
use App\Modules\Rbac\Traits\PunyaRiwayatAktivitas;
use App\Modules\Servis\Models\TiketServis;
use App\Modules\Workflow\Models\ApprovalRequest;
use App\Modules\Workflow\Services\ApprovalService;
use App\Traits\ParsesNominal;
use Carbon\Carbon;
use Database\Seeders\TierMembershipSeeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\WithFileUploads;
use Livewire\WithPagination;

class CrmDashboard extends Component
{
    use ParsesNominal;
    use PunyaRiwayatAktivitas;
    use WithPagination;
    use WithFileUploads;

    public string $search = '';

    public ?int $filterTierId = null;

    public bool $filterReseller = false;

    public string $filterTipeKonsumen = ''; // '', 'retail', 'reseller', 'agen'

    public const VALID_TABS = ['pelanggan', 'tier', 'broadcast', 'voucher'];

    public string $activeTab = 'pelanggan'; // 'pelanggan' | 'tier' | 'broadcast' | 'voucher'

    protected $queryString = [
        'search' => ['except' => ''],
        'filterTierId' => ['except' => null],
        'filterReseller' => ['except' => false],
        'filterTipeKonsumen' => ['except' => ''],
        'activeTab' => ['except' => 'pelanggan'],
    ];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterTierId(): void
    {
        $this->resetPage();
    }

    public function updatingFilterTipeKonsumen(): void
    {
        $this->resetPage();
    }

    public function updatingFilterReseller(): void
    {
        $this->resetPage();
    }

    public function switchTab(string $tab): void
    {
        $this->activeTab = in_array($tab, self::VALID_TABS, true) ? $tab : 'pelanggan';
        $this->dispatch('tab-changed', tab: $this->activeTab, url: url('/app/crm/'.$this->activeTab));
    }

    public function resetFilter(): void
    {
        $this->search = '';
        $this->filterTierId = null;
        $this->filterReseller = false;
        $this->filterTipeKonsumen = '';
        $this->resetPage();
    }

    // Detail customer modal
    public ?int $selectedCustomerId = null;

    // Tier modal
    public bool $showTierModal = false;

    public array $tierForm = [
        'id' => null, 'nama' => '', 'kode' => '', 'min_belanja_12bulan' => 0,
        'diskon_persen' => 0, 'poin_multiplier' => 1.0, 'poin_redeem_rupiah' => null, 'urutan' => 0, 'is_active' => true,
    ];

    // Konfigurasi Global Loyalty & Partai
    public float $poinEarnPersenGlobal = 10.0;

    public float $poinRedeemRupiahGlobal = 100.0;

    public bool $hargaPartaiAktif = true;

    public string $hargaPartaiBerlakuUntuk = 'semua';

    public bool $hargaPartaiOpsiQty = true;

    public ?int $hargaPartaiMinQty = 5;

    public ?float $hargaPartaiQtyDiskon = 3.0;

    public bool $hargaPartaiOpsiNominal = true;

    public ?float $hargaPartaiMinNominal = 1000000.0;

    public ?float $hargaPartaiNominalDiskon = 2.0;

    // Multi-tier / Multi-level Diskon Partai
    public array $hargaPartaiTiersQty = [];

    public array $hargaPartaiTiersNominal = [];

    // Skema Default Mitra (Reseller & Agen) & Proteksi Poin
    public float $resellerDefaultPersen = 5.0;

    public float $agenDefaultPersen = 10.0;

    public bool $mitraDapatPoin = false;

    // Komponen Potongan & Buffer Biaya Margin Guard (SSOT)
    public float $marginGuardBufferPersen = 5.0;

    public float $paymentGatewayFeePersen = 0.0;

    public float $poinMaksPotonganPersen = 50.0;

    public float $komisiAgenDefaultPersen = 5.0;

    public function mount(?string $tab = null): void
    {
        $tabParam = $tab ?: request('tab');
        if ($tabParam && in_array($tabParam, self::VALID_TABS, true)) {
            $this->activeTab = $tabParam;
        }

        $config = app(KonfigurasiService::class);
        $this->memberAutoApprove = (bool) $config->get('member_auto_approve', true);
        $this->poinEarnPersenGlobal = (float) ($config->get('poin_earn_persen') ?? $config->defaults()['poin_earn_persen'] ?? 10.0);
        $this->poinRedeemRupiahGlobal = $config->poinRedeemRupiah();
        $this->hargaPartaiAktif = $config->hargaPartaiAktif();
        $this->hargaPartaiBerlakuUntuk = $config->hargaPartaiBerlakuUntuk();
        $this->resellerDefaultPersen = $config->resellerDefaultPersen();
        $this->agenDefaultPersen = $config->agenDefaultPersen();
        $this->mitraDapatPoin = $config->mitraDapatPoin();

        $this->marginGuardBufferPersen = $config->marginGuardBufferPersen();
        $this->paymentGatewayFeePersen = $config->paymentGatewayFeePersen();
        $this->poinMaksPotonganPersen = $config->poinMaksPotonganPersen();
        $this->komisiAgenDefaultPersen = $config->komisiAgenDefaultPersen();

        $minQty = $config->hargaPartaiMinQty();
        $qtyDiskon = $config->hargaPartaiQtyDiskonPersen();
        $minNominal = $config->hargaPartaiMinNominal();
        $nominalDiskon = $config->hargaPartaiNominalDiskonPersen();

        $this->hargaPartaiOpsiQty = ($minQty > 0 && $qtyDiskon > 0);
        $this->hargaPartaiMinQty = $minQty > 0 ? $minQty : 5;
        $this->hargaPartaiQtyDiskon = $qtyDiskon > 0 ? $qtyDiskon : 3.0;

        $this->hargaPartaiOpsiNominal = ($minNominal > 0 && $nominalDiskon > 0);
        $this->hargaPartaiMinNominal = $minNominal > 0 ? $minNominal : 1000000.0;
        $this->hargaPartaiNominalDiskon = $nominalDiskon > 0 ? $nominalDiskon : 2.0;

        $this->hargaPartaiTiersQty = $config->hargaPartaiTiersQty();
        if (empty($this->hargaPartaiTiersQty) && $this->hargaPartaiMinQty > 0) {
            $this->hargaPartaiTiersQty = [['min_qty' => $this->hargaPartaiMinQty, 'diskon_persen' => $this->hargaPartaiQtyDiskon]];
        }

        $this->hargaPartaiTiersNominal = $config->hargaPartaiTiersNominal();
        if (empty($this->hargaPartaiTiersNominal)) {
            $this->hargaPartaiTiersNominal = [['min_nominal' => $this->hargaPartaiMinNominal, 'diskon_persen' => $this->hargaPartaiNominalDiskon]];
        }
    }

    // Broadcast modal
    public bool $showBroadcastModal = false;

    public string $broadcastJudul = '';

    public string $broadcastPesan = '';

    /** @var list<string> inapp, wa, email — bisa beberapa sekaligus */
    public array $broadcastChannels = ['inapp'];

    /** @var list<string> member, kontak, mitra — bisa beberapa sekaligus */
    public array $broadcastGroups = ['member'];

    public string $broadcastSegmentType = 'semua'; // filter lanjutan: semua, tier, reseller, belum_belanja, birthday

    /** @var array<int, int> */
    public array $broadcastKontakIds = [];

    public string $broadcastKontakSearch = '';

    public ?int $broadcastTierId = null;

    /** @var list<int> Pilih banyak tier sekaligus */
    public array $broadcastTierIds = [];

    /** @var list<string> Nama grup dari buku kontak */
    public array $broadcastGrupKontak = [];

    public bool $broadcastReseller = false;

    public int $broadcastHariBelanja = 30;

    public int $broadcastBulanLahir = 1;

    public ?int $broadcastVoucherCampaignId = null;

    public string $broadcastJadwalAt = '';

    public ?int $broadcastCabangId = null;

    public string $broadcastSearch = '';

    public bool $showBroadcastLogModal = false;

    public ?int $selectedBroadcastLogId = null;

    // Pengaturan registrasi mandiri (CRM)
    public bool $memberAutoApprove = false;

    // Kirim data member via WA dengan template + password opsional
    public bool $showKirimWaModal = false;
    public ?int $kirimWaPelangganId = null;
    public array $kirimWaForm = ['password' => '', 'catatan' => ''];

    // [T-04] Tambah pelanggan dari CRM (CRM-06)
    public bool $showPelangganBaruModal = false;

    public array $pelangganBaruForm = [
        'nama' => '', 'nama_toko' => '', 'kode_member' => '', 'telepon' => '', 'email' => '',
        'alamat' => '', 'provinsi' => '', 'kota' => '', 'kecamatan' => '', 'kode_pos' => '',
        'provinsi_id' => '', 'kota_id' => '', 'kecamatan_id' => '',
        'latitude' => '', 'longitude' => '',
        'tempat_lahir' => '', 'tanggal_lahir' => '', 'jenis_kelamin' => '',
        'no_identitas' => '', 'jenis_identitas' => 'ktp',
        'is_reseller' => false, 'tipe_konsumen' => 'retail',
        'kode_agen' => '', 'referral_kode' => '',
    ];

    public $fotoKtpBaru;
    public $fotoSelfieBaru;

    public bool $showEditPelangganModal = false;

    public ?int $editPelangganId = null;

    public array $editPelangganForm = [
        'nama' => '', 'nama_toko' => '', 'kode_member' => '', 'telepon' => '', 'email' => '',
        'alamat' => '', 'provinsi' => '', 'kota' => '', 'kecamatan' => '', 'kode_pos' => '',
        'provinsi_id' => '', 'kota_id' => '', 'kecamatan_id' => '',
        'latitude' => '', 'longitude' => '',
        'tempat_lahir' => '', 'tanggal_lahir' => '', 'jenis_kelamin' => '',
        'no_identitas' => '', 'jenis_identitas' => 'ktp',
        'tier_membership_id' => null, 'status' => 'aktif', 'is_reseller' => false,
        'tipe_konsumen' => 'retail', 'kode_agen' => '', 'referral_kode' => '', 'password' => '',
    ];

    public $fotoKtpEdit;
    public $fotoSelfieEdit;

    // Aktivasi akun member tanpa kata sandi (kode 6 digit untuk disampaikan ke member)
    public bool $showAktivasiModal = false;

    public ?int $aktivasiPelangganId = null;

    public array $aktivasiForm = [
        'nama' => '',
        'telepon' => '',
        'kode' => '',
    ];

    // Reset Password Konsumen Modal
    public bool $showResetPasswordModal = false;

    public ?int $resetPasswordPelangganId = null;

    public array $resetPasswordForm = [
        'nama' => '',
        'telepon' => '',
        'username' => '',
        'new_password' => '',
        'alasan' => '',
    ];

    public function simpanPelangganBaruCrm()
    {
        if (! $this->boleh('crm.create', 'Anda tidak memiliki izin menambah pelanggan.')) {
            return;
        }

        try {
            $this->applyRegionNames('pelangganBaruForm');
            $this->validate(array_merge($this->requiredProfileRules('pelangganBaruForm'), [
                'fotoKtpBaru' => 'nullable|image|max:10240',
                'fotoSelfieBaru' => 'nullable|image|max:10240',
            ]), $this->requiredProfileMessages('pelangganBaruForm'));

            $fotoService = app(MemberPhotoService::class);
            if ($this->fotoKtpBaru) {
                $this->pelangganBaruForm['foto_identitas'] = $fotoService->upload($this->fotoKtpBaru, 'member-ktp');
            }
            if ($this->fotoSelfieBaru) {
                $this->pelangganBaruForm['foto_selfie'] = $fotoService->upload($this->fotoSelfieBaru, 'member-selfie');
            }

            $pelanggan = app(PelangganService::class)->create(
                $this->pelangganBaruForm,
                session('cabang_id'),
                auth()->id()
            );

            $this->showPelangganBaruModal = false;
            $this->pelangganBaruForm = [
                'nama' => '', 'nama_toko' => '', 'kode_member' => '', 'telepon' => '', 'email' => '',
                'alamat' => '', 'provinsi' => '', 'kota' => '', 'kecamatan' => '', 'kode_pos' => '',
        'provinsi_id' => '', 'kota_id' => '', 'kecamatan_id' => '',
                'latitude' => '', 'longitude' => '',
                'tempat_lahir' => '', 'tanggal_lahir' => '', 'jenis_kelamin' => '',
                'no_identitas' => '', 'jenis_identitas' => 'ktp',
                'is_reseller' => false, 'tipe_konsumen' => 'retail',
                'kode_agen' => '', 'referral_kode' => '',
            ];
            $this->fotoKtpBaru = null;
            $this->fotoSelfieBaru = null;

            $pesan = $pelanggan->status === 'pending'
                ? 'Pelanggan baru disimpan dan diajukan ke approval owner (status: pending)'
                : 'Pelanggan baru disimpan (tersedia di POS & Servis)';

            // Akun yang dibuat staf biasanya belum punya kata sandi. Beri kode aktivasi
            // sekali tampil agar langsung bisa disampaikan ke member.
            if (empty($pelanggan->password)) {
                $kodeAktivasi = app(PelangganService::class)->buatKodeAktivasi($pelanggan);
                $pesan .= ' Member belum memiliki kata sandi. Kode aktivasi: '.$kodeAktivasi
                    .'. Sampaikan ke member untuk membuat kata sandi di halaman aktivasi akun.';
            }

            $this->dispatch('alert', ['type' => 'success', 'message' => $pesan]);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->getMessageBag());
        } catch (\Exception $e) {
            $this->dispatch('alert', ['type' => 'error', 'message' => $e->getMessage()]);
        }
    }

    public function openEditPelangganModal(int $id): void
    {
        $user = auth()->user();
        if (! isSuperAdminOrOwner($user) && ! ($user && ($user->hasRole('admin-toko') || $user->hasRole('marketing') || $user->can('crm.edit') || $user->can('crm.create')))) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Hanya Super Admin, Owner, Admin Toko, atau staf berwenang yang berhak mengedit data pelanggan.']);

            return;
        }

        $p = Pelanggan::findOrFail($id);
        $this->editPelangganId = $p->id;
        $this->editPelangganForm = [
            'nama' => $p->nama,
            'nama_toko' => $p->nama_toko ?? '',
            'kode_member' => $p->kode_member ?? '',
            'telepon' => $p->telepon,
            'email' => $p->email ?? '',
            'alamat' => $p->alamat ?? '',
            'provinsi' => $p->provinsi ?? '',
            'kota' => $p->kota ?? '',
            'kecamatan' => $p->kecamatan ?? '',
            'kode_pos' => $p->kode_pos ?? '',
            'provinsi_id' => app(IndonesiaRegionService::class)->idByName($p->provinsi, 1),
            'kota_id' => app(IndonesiaRegionService::class)->idByName($p->kota, 2),
            'kecamatan_id' => app(IndonesiaRegionService::class)->idByName($p->kecamatan, 3),
            'latitude' => $p->latitude ?? '',
            'longitude' => $p->longitude ?? '',
            'tempat_lahir' => $p->tempat_lahir ?? '',
            'tanggal_lahir' => $p->tanggal_lahir?->format('Y-m-d') ?? '',
            'jenis_kelamin' => $p->jenis_kelamin ?? '',
            'no_identitas' => $p->no_identitas ?? '',
            'jenis_identitas' => $p->jenis_identitas ?? 'ktp',
            'tier_membership_id' => $p->tier_membership_id,
            'status' => $p->status ?? 'aktif',
            'is_reseller' => (bool) $p->is_reseller,
            'tipe_konsumen' => $p->tipe_konsumen ?? ($p->is_reseller ? 'reseller' : 'retail'),
            'kode_agen' => $p->kode_agen ?? '',
            'referral_kode' => $p->referral_kode ?? '',
            'password' => '',
        ];
        $this->fotoKtpEdit = null;
        $this->fotoSelfieEdit = null;
        $this->showEditPelangganModal = true;
    }

    public function regionChanged(string $form, string $level): void
    {
        $key = $form === 'edit' ? 'editPelangganForm' : 'pelangganBaruForm';
        if ($level === 'provinsi') {
            $this->{$key}['kota_id'] = '';
            $this->{$key}['kecamatan_id'] = '';
            $this->{$key}['kota'] = '';
            $this->{$key}['kecamatan'] = '';
        } elseif ($level === 'kota') {
            $this->{$key}['kecamatan_id'] = '';
            $this->{$key}['kecamatan'] = '';
        }
    }

    /**
     * Field wajib untuk data member. Dipakai form CRM; service tetap nullable
     * agar POS quick-add, servis, dan registrasi lama tidak berubah.
     */
    private function requiredProfileRules(string $key): array
    {
        return [
            $key.'.nama' => 'required|string|max:255',
            $key.'.telepon' => 'required|string|max:20',
            $key.'.alamat' => 'required|string',
            $key.'.tempat_lahir' => 'required|string|max:100',
            $key.'.tanggal_lahir' => 'required|date',
        ];
    }

    private function requiredProfileMessages(string $key): array
    {
        return [
            $key.'.nama.required' => 'Nama wajib diisi.',
            $key.'.telepon.required' => 'Nomor HP / WhatsApp wajib diisi.',
            $key.'.alamat.required' => 'Alamat lengkap wajib diisi.',
            $key.'.tempat_lahir.required' => 'Tempat lahir wajib diisi.',
            $key.'.tanggal_lahir.required' => 'Tanggal lahir wajib diisi.',
        ];
    }

    private function applyRegionNames(string $key): void
    {
        $service = app(IndonesiaRegionService::class);
        $this->{$key}['provinsi'] = $service->name($this->{$key}['provinsi_id'] ?? null) ?: '';
        $this->{$key}['kota'] = $service->name($this->{$key}['kota_id'] ?? null) ?: '';
        $this->{$key}['kecamatan'] = $service->name($this->{$key}['kecamatan_id'] ?? null) ?: '';
    }

    private function formKey(string $form): string
    {
        return $form === 'edit' ? 'editPelangganForm' : 'pelangganBaruForm';
    }

    /** Isi dropdown wilayah otomatis dari titik koordinat yang dideteksi browser. */
    public function deteksiWilayah(string $form, float $lat, float $lon): void
    {
        $key = $this->formKey($form);
        $service = app(IndonesiaRegionService::class);
        $wilayah = $service->nearest($lat, $lon);
        if ($wilayah === null) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Wilayah tidak ditemukan. Silakan isi alamat manual.']);

            return;
        }
        $this->{$key}['latitude'] = (string) $lat;
        $this->{$key}['longitude'] = (string) $lon;
        $this->applyWilayah($key, $wilayah);
        $this->dispatch('alert', [
            'type' => 'success',
            'message' => 'Wilayah terisi: '.($this->{$key}['kecamatan'] ?: '-').', '.($this->{$key}['kota'] ?: '-').', '.($this->{$key}['provinsi'] ?: '-'),
        ]);
    }

    /** Isi dropdown wilayah otomatis dari kode pos. */
    public function isiDariKodePos(string $form): void
    {
        $key = $this->formKey($form);
        $kodePos = (string) ($this->{$key}['kode_pos'] ?? '');
        $wilayah = app(IndonesiaRegionService::class)->byPostalCode($kodePos);
        if ($wilayah === null) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Kode pos tidak ditemukan. Silakan pilih wilayah manual.']);

            return;
        }
        $this->applyWilayah($key, $wilayah);
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Alamat terisi dari kode pos '.$kodePos.'.']);
    }

    private function applyWilayah(string $key, array $wilayah): void
    {
        foreach (['provinsi_id', 'kota_id', 'kecamatan_id', 'kode_pos'] as $field) {
            if (! empty($wilayah[$field])) {
                $this->{$key}[$field] = (string) $wilayah[$field];
            }
        }
        $this->applyRegionNames($key);
        if (empty(trim((string) ($this->{$key}['alamat'] ?? ''))) && ! empty($wilayah['kelurahan'])) {
            $this->{$key}['alamat'] = 'Kel. '.$wilayah['kelurahan'].', Kec. '.$this->{$key}['kecamatan'];
        }
    }

    public function updatedEditPelangganFormTipeKonsumen($value): void
    {
        $this->editPelangganForm['is_reseller'] = in_array($value, ['reseller', 'agen'], true);
        if ($value !== 'agen') {
            $this->editPelangganForm['kode_agen'] = '';
        }
    }

    /** Simpan pengaturan approval registrasi mandiri. */
    public function simpanPengaturanRegistrasi(): void
    {
        if (! $this->boleh('crm.approval-settings', 'Anda tidak memiliki izin mengatur approval registrasi member.')) {
            return;
        }

        app(KonfigurasiService::class)->set(
            'member_auto_approve',
            $this->memberAutoApprove,
            'Setujui otomatis registrasi member retail'
        );

        $this->dispatch('alert', [
            'type' => 'success',
            'message' => $this->memberAutoApprove
                ? 'Registrasi mandiri akan disetujui otomatis dengan tier retail dasar.'
                : 'Registrasi mandiri kembali memerlukan approval admin.',
        ]);
    }

    /** Buka modal kirim data member (bisa isi password untuk dikirim). */
    public function bukaKirimWaModal(int $id): void
    {
        if (! $this->boleh('crm.view', 'Anda tidak memiliki izin melihat data pelanggan.')) {
            return;
        }

        $pelanggan = Pelanggan::find($id);
        if (! $pelanggan || empty($pelanggan->telepon)) {
            $this->dispatch('alert', ['type' => 'warning', 'message' => 'Nomor WhatsApp pelanggan belum tersedia.']);

            return;
        }

        $this->kirimWaPelangganId = $id;
        $this->kirimWaForm = ['password' => '', 'catatan' => ''];
        $this->showKirimWaModal = true;
    }

    /** Kirim ringkasan data member ke WA lewat template yang bisa dikustomisasi. */
    public function kirimDataWa(): void
    {
        if (! $this->boleh('crm.view', 'Anda tidak memiliki izin mengirim data pelanggan.')) {
            return;
        }

        $pelanggan = Pelanggan::with('tierMembership')->find($this->kirimWaPelangganId);
        if (! $pelanggan || empty($pelanggan->telepon)) {
            $this->dispatch('alert', ['type' => 'warning', 'message' => 'Nomor WhatsApp pelanggan belum tersedia.']);

            return;
        }

        $vars = [
            'nama' => $pelanggan->nama,
            'telepon' => $pelanggan->telepon,
            'email' => $pelanggan->email ?: '-',
            'kode_member' => $pelanggan->kode_member ?: '-',
            'nama_toko' => $pelanggan->nama_toko ?: config('app.name', 'UTEParts'),
            'no_identitas' => $pelanggan->no_identitas ?: '-',
            'jenis_identitas' => strtoupper((string) ($pelanggan->jenis_identitas ?: '-')),
            'tempat_lahir' => $pelanggan->tempat_lahir ?: '-',
            'tanggal_lahir' => optional($pelanggan->tanggal_lahir)->format('d M Y') ?: '-',
            'jenis_kelamin' => $pelanggan->jenis_kelamin ?: '-',
            'provinsi' => $pelanggan->provinsi ?: '-',
            'kota' => $pelanggan->kota ?: '-',
            'kecamatan' => $pelanggan->kecamatan ?: '-',
            'kode_pos' => $pelanggan->kode_pos ?: '-',
            'alamat' => $pelanggan->alamat ?: '-',
            'tipe_konsumen' => ucfirst((string) ($pelanggan->tipe_konsumen ?: 'retail')),
            'tier' => $pelanggan->tierMembership?->nama ?: 'Retail',
            'status' => ucfirst((string) ($pelanggan->status ?: 'aktif')),
            'poin_loyalty' => number_format((float) ($pelanggan->poin_loyalty ?? 0), 0, ',', '.'),
            'total_belanja' => 'Rp '.number_format((float) ($pelanggan->total_belanja_12bulan ?? 0), 0, ',', '.'),
            'password' => (string) ($this->kirimWaForm['password'] ?? '') ?: '-',
            'catatan' => (string) ($this->kirimWaForm['catatan'] ?? '') ?: '-',
            'url_login' => url('/login-pelanggan'),
        ];

        $konten = app(WaTemplateService::class)->render('member_data_kirim', $vars);

        $berhasil = app(CloudWaService::class)->kirim(
            (string) $pelanggan->telepon,
            'Data Member '.$pelanggan->nama,
            $konten,
            [
                'audience' => 'pelanggan',
                'kategori' => 'member',
                'wa_template' => 'member_data_kirim',
                'wa_vars' => $vars,
                'pelanggan_sync_uuid' => $pelanggan->sync_uuid,
                'sumber' => 'crm',
            ]
        );

        if ($berhasil) {
            $this->showKirimWaModal = false;
            $this->kirimWaPelangganId = null;
            $this->kirimWaForm = ['password' => '', 'catatan' => ''];
        }

        $this->dispatch('alert', $berhasil
            ? ['type' => 'success', 'message' => 'Data member dikirim via WA (cloud).']
            : ['type' => 'error', 'message' => 'Gagal mengirim WA. Coba lagi beberapa saat.']);
    }

    public function simpanEditPelanggan(): void
    {
        $user = auth()->user();
        if (! isSuperAdminOrOwner($user) && ! ($user && ($user->hasRole('admin-toko') || $user->hasRole('marketing') || $user->can('crm.edit') || $user->can('crm.create')))) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Hanya Super Admin, Owner, Admin Toko, atau staf berwenang yang berhak mengedit data pelanggan.']);

            return;
        }

        if ($this->editPelangganForm['tipe_konsumen'] === 'retail') {
            $this->editPelangganForm['is_reseller'] = false;
            $this->editPelangganForm['kode_agen'] = null;
        } elseif ($this->editPelangganForm['tipe_konsumen'] === 'reseller') {
            $this->editPelangganForm['is_reseller'] = true;
            $this->editPelangganForm['kode_agen'] = null;
        } elseif ($this->editPelangganForm['tipe_konsumen'] === 'agen') {
            $this->editPelangganForm['is_reseller'] = true;
        }

        if (empty($this->editPelangganForm['email'])) {
            $this->editPelangganForm['email'] = null;
        }
        if (empty($this->editPelangganForm['kode_agen'])) {
            $this->editPelangganForm['kode_agen'] = null;
        }
        if (empty($this->editPelangganForm['referral_kode'])) {
            $this->editPelangganForm['referral_kode'] = null;
        }
        if (empty($this->editPelangganForm['tanggal_lahir'])) {
            $this->editPelangganForm['tanggal_lahir'] = null;
        }
        if (empty($this->editPelangganForm['alamat'])) {
            $this->editPelangganForm['alamat'] = null;
        }
        if (empty($this->editPelangganForm['tier_membership_id'])) {
            $this->editPelangganForm['tier_membership_id'] = null;
        }
        if (empty($this->editPelangganForm['status'])) {
            $this->editPelangganForm['status'] = 'aktif';
        }

        $this->applyRegionNames('editPelangganForm');
        $this->validate(array_merge($this->requiredProfileRules('editPelangganForm'), [
            'editPelangganForm.nama' => 'required|string|max:255',
            'editPelangganForm.telepon' => 'required|string|max:20|unique:pelanggan,telepon,'.$this->editPelangganId,
            'editPelangganForm.email' => 'nullable|email|unique:pelanggan,email,'.$this->editPelangganId,
            'editPelangganForm.tier_membership_id' => 'nullable|exists:tier_memberships,id',
            'editPelangganForm.status' => 'required|in:aktif,pending,nonaktif,ditolak',
            'editPelangganForm.kode_agen' => 'nullable|string|max:40|unique:pelanggan,kode_agen,'.$this->editPelangganId,
            'editPelangganForm.referral_kode' => 'nullable|string|max:40',
            'editPelangganForm.password' => 'nullable|string|min:6',
            'fotoKtpEdit' => 'nullable|image|max:10240',
            'fotoSelfieEdit' => 'nullable|image|max:10240',
        ]), $this->requiredProfileMessages('editPelangganForm'));

        try {
            $fotoService = app(MemberPhotoService::class);
            if ($this->fotoKtpEdit) {
                $this->editPelangganForm['foto_identitas'] = $fotoService->upload($this->fotoKtpEdit, 'member-ktp');
            }
            if ($this->fotoSelfieEdit) {
                $this->editPelangganForm['foto_selfie'] = $fotoService->upload($this->fotoSelfieEdit, 'member-selfie');
            }

            $pelanggan = Pelanggan::findOrFail($this->editPelangganId);
            $wasPending = $pelanggan->status === 'pending';
            app(PelangganService::class)->update($pelanggan, $this->editPelangganForm);

            // Jika status pelanggan diubah dari pending menjadi aktif, sinkronkan approval request bila ada
            if ($wasPending && $this->editPelangganForm['status'] === 'aktif') {
                $approvalReq = ApprovalRequest::where('entity_type', 'member')
                    ->where('entity_id', $pelanggan->id)
                    ->where('status', 'pending')
                    ->first();
                if ($approvalReq) {
                    app(ApprovalService::class)->proses(
                        $approvalReq->id,
                        'disetujui',
                        auth()->id(),
                        'Disetujui via menu CRM',
                        [
                            'tipe_konsumen' => $this->editPelangganForm['tipe_konsumen'],
                            'tier_membership_id' => $this->editPelangganForm['tier_membership_id'],
                            'kode_agen' => $this->editPelangganForm['kode_agen'] ?? null,
                            'referral_kode' => $this->editPelangganForm['referral_kode'] ?? null,
                        ]
                    );
                }
            }

            $this->showEditPelangganModal = false;
            $this->editPelangganId = null;
            $this->fotoKtpEdit = null;
            $this->fotoSelfieEdit = null;
            $this->dispatch('alert', ['type' => 'success', 'message' => 'Data pelanggan berhasil diperbarui']);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->getMessageBag());
        } catch (\Throwable $e) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Gagal memperbarui pelanggan: '.$e->getMessage()]);
        }
    }

    public function hapusPelanggan(int $id): void
    {
        $user = auth()->user();
        if (! isSuperAdminOrOwner($user)) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Hanya Super Admin / Owner yang berhak menghapus data pelanggan.']);

            return;
        }

        $pelanggan = Pelanggan::find($id);
        if (! $pelanggan) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Pelanggan tidak ditemukan.']);

            return;
        }

        $nama = $pelanggan->nama;

        try {
            app(PelangganService::class)->delete($pelanggan);
        } catch (\DomainException $e) {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => $e->getMessage(),
            ]);

            return;
        }

        if ($this->selectedCustomerId === $id) {
            $this->selectedCustomerId = null;
        }
        $this->dispatch('alert', ['type' => 'success', 'message' => "Pelanggan '{$nama}' berhasil dihapus."]);
    }

    public function openResetPasswordModal(int $pelangganId): void
    {
        $pelanggan = Pelanggan::findOrFail($pelangganId);
        $this->resetPasswordPelangganId = $pelanggan->id;
        $this->resetPasswordForm = [
            'nama' => $pelanggan->nama,
            'telepon' => $pelanggan->telepon ?? '-',
            'username' => $pelanggan->username ?? '',
            'new_password' => Str::random(8),
            'alasan' => 'Konsumen menghubungi CS via WhatsApp / datang langsung ke toko.',
        ];
        $this->showResetPasswordModal = true;
    }

    public function closeResetPasswordModal(): void
    {
        $this->showResetPasswordModal = false;
        $this->resetPasswordPelangganId = null;
        $this->reset(['resetPasswordForm']);
    }

    // ================= AKTIVASI AKUN (akun belum punya password) =================

    /**
     * Bangkitkan kode aktivasi 6 digit untuk member yang belum memiliki kata sandi.
     * Kode ditampilkan SEKALI ke staff, lalu staff menyampaikannya ke member.
     */
    public function openAktivasiModal(int $pelangganId): void
    {
        $pelanggan = Pelanggan::findOrFail($pelangganId);
        $this->aktivasiPelangganId = $pelanggan->id;
        $this->aktivasiForm = [
            'nama' => $pelanggan->nama,
            'telepon' => $pelanggan->telepon ?? '-',
            'kode' => app(PelangganService::class)->buatKodeAktivasi($pelanggan),
        ];
        $this->showAktivasiModal = true;
    }

    public function closeAktivasiModal(): void
    {
        $this->showAktivasiModal = false;
        $this->aktivasiPelangganId = null;
        $this->reset(['aktivasiForm']);
    }

    public function ajukanResetPassword(ApprovalService $approvalService): void
    {
        $user = auth()->user();
        if (! $user) {
            return;
        }

        $this->validate([
            'resetPasswordForm.new_password' => 'required|string|min:6',
            'resetPasswordForm.alasan' => 'required|string|max:255',
        ], [
            'resetPasswordForm.new_password.required' => 'Kata sandi baru wajib diisi.',
            'resetPasswordForm.new_password.min' => 'Kata sandi baru minimal 6 karakter.',
            'resetPasswordForm.alasan.required' => 'Alasan reset kata sandi wajib diisi.',
        ]);

        $pelanggan = Pelanggan::findOrFail($this->resetPasswordPelangganId);

        // Cegah permohonan ganda bila sudah ada approval pending
        if ($approvalService->adaPending('reset_password_pelanggan', $pelanggan->id)) {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => "Permohonan reset password untuk {$pelanggan->nama} sedang dalam antrean approval.",
            ]);
            $this->closeResetPasswordModal();

            return;
        }

        $cabangId = session('cabang_id');

        $payload = [
            'nama' => $pelanggan->nama,
            'telepon' => $pelanggan->telepon,
            'username' => $pelanggan->username,
            'new_password' => $this->resetPasswordForm['new_password'],
            'alasan' => $this->resetPasswordForm['alasan'],
            'requested_by_name' => $user->name,
            'amount' => 0,
        ];

        $approvalRequest = $approvalService->ajukan(
            'reset_password_pelanggan',
            $pelanggan->id,
            $cabangId,
            $payload,
            $user->id
        );

        Cache::forget('backoffice-approval-badge-'.($cabangId ?? 'all'));
        Cache::forget('backoffice-approval-badge-all');

        // Tanpa approval rule aktif (atau request lama sudah selesai), ajukan()
        // tidak membuat antrean. Terapkan langsung agar reset tidak hanya jadi
        // pesan sukses tanpa perubahan kata sandi.
        if (! $approvalRequest || $approvalRequest->status !== 'pending') {
            $approvalService->terapkanResetPasswordPelanggan(
                $pelanggan,
                $payload['new_password'],
                $user->id,
                'Reset kata sandi langsung (tanpa approval rule aktif)'
            );

            $this->dispatch('alert', [
                'type' => 'success',
                'message' => "Kata sandi pelanggan '{$pelanggan->nama}' berhasil diperbarui langsung (tidak memerlukan approval).",
            ]);
            $this->closeResetPasswordModal();

            return;
        }

        $this->dispatch('alert', [
            'type' => 'success',
            'message' => "Permohonan reset kata sandi untuk '{$pelanggan->nama}' berhasil diajukan ke Approval Inbox.",
        ]);

        $this->closeResetPasswordModal();
    }

    public function getTiersProperty()
    {
        return TierMembership::withCount('pelanggan')->orderBy('urutan')->get();
    }

    public function getCustomersProperty()
    {
        $query = Pelanggan::with('tierMembership')->latest();
        if ($this->search) {
            $query->where(function ($q) {
                $q->where('nama', 'like', "%{$this->search}%")
                    ->orWhere('telepon', 'like', "%{$this->search}%")
                    ->orWhere('email', 'like', "%{$this->search}%")
                    ->orWhere('kode_agen', 'like', "%{$this->search}%")
                    ->orWhere('referral_kode', 'like', "%{$this->search}%");
            });
        }
        if ($this->filterTierId) {
            $query->where('tier_membership_id', $this->filterTierId);
        }
        if ($this->filterTipeKonsumen) {
            $query->where('tipe_konsumen', $this->filterTipeKonsumen);
        } elseif ($this->filterReseller) {
            $query->where('is_reseller', true);
        }

        return $query->paginate(15);
    }

    // ===== DETAIL 360 =====
    public function getSelectedCustomerProperty(): ?array
    {
        if (! $this->selectedCustomerId) {
            return null;
        }

        $pelanggan = Pelanggan::with('tierMembership')->find($this->selectedCustomerId);
        if (! $pelanggan) {
            return null;
        }

        $transaksi = Transaksi::with('items.produk')
            ->where('pelanggan_id', $pelanggan->id)
            ->latest()->take(8)->get();

        $servis = TiketServis::with('garansi')
            ->select(['id', 'no_tiket', 'cabang_id', 'pelanggan_id', 'jenis_hp', 'seri_hp', 'status', 'created_at'])
            ->where('pelanggan_id', $pelanggan->id)
            ->latest()->take(8)->get();

        $komisi = $pelanggan->is_reseller
            ? $pelanggan->komisi()->selectRaw('status, sum(nominal_komisi) as total')->groupBy('status')->pluck('total', 'status')
            : collect();

        // Progress tier
        $belanja = (float) $pelanggan->total_belanja_12bulan;
        $tiers = TierMembership::where('is_active', true)->orderBy('min_belanja_12bulan')->get();
        $next = $tiers->first(fn ($t) => (float) $t->min_belanja_12bulan > $belanja);
        $progress = 100;
        $sisa = 0;
        if ($next) {
            $prev = (float) ($pelanggan->tierMembership->min_belanja_12bulan ?? 0);
            $range = max(1, (float) $next->min_belanja_12bulan - $prev);
            $progress = round((($belanja - $prev) / $range) * 100, 1);
            $sisa = max(0, (float) $next->min_belanja_12bulan - $belanja);
        }

        // Data Jaringan Downline & Upline jika Agen atau memakai Referral
        $downlines = collect();
        $downlineCount = 0;
        $downlineOmzet = 0.0;
        if ($pelanggan->kode_agen) {
            $downlineQuery = Pelanggan::where('referral_kode', $pelanggan->kode_agen);
            $downlineCount = $downlineQuery->count();
            $downlineOmzet = (float) $downlineQuery->sum('total_belanja_12bulan');
            $downlines = $downlineQuery->take(5)->get();
        }

        $uplineAgen = null;
        if ($pelanggan->referral_kode) {
            $uplineAgen = Pelanggan::where('kode_agen', $pelanggan->referral_kode)->first();
        }

        $poinLogs = $pelanggan->poinLogs()->take(10)->get();

        return [
            'pelanggan' => $pelanggan,
            'transaksi' => $transaksi,
            'servis' => $servis,
            'komisi' => $komisi,
            'tier_berikutnya' => $next?->nama,
            'progress_tier' => min(100, max(0, $progress)),
            'sisa_belanja' => $sisa,
            'downlines' => $downlines,
            'downline_count' => $downlineCount,
            'downline_omzet' => $downlineOmzet,
            'upline_agen' => $uplineAgen,
            'poin_logs' => $poinLogs,
        ];
    }

    // ===== TIER CRUD =====
    public function openTierModal(?int $id = null)
    {
        if (! $this->boleh('tier.manage', 'Anda tidak memiliki izin mengelola tier.')) {
            return;
        }

        if ($id) {
            $tier = TierMembership::findOrFail($id);
            $this->tierForm = $tier->toArray();
        } else {
            $this->tierForm = [
                'id' => null, 'nama' => '', 'kode' => '', 'min_belanja_12bulan' => 0,
                'diskon_persen' => 0, 'poin_multiplier' => 1.0, 'poin_redeem_rupiah' => null, 'urutan' => 0, 'is_active' => true,
            ];
        }
        $this->showTierModal = true;
    }

    /** Cek konsistensi urutan vs minimum belanja antar tier aktif. */
    private function tierOrderIssues(array $override = []): array
    {
        $tiers = TierMembership::query()
            ->get(['id', 'nama', 'urutan', 'min_belanja_12bulan', 'is_active'])
            ->keyBy('id')
            ->toArray();

        if ($override !== []) {
            $key = ! empty($override['id']) ? (int) $override['id'] : 0;
            $tiers[$key] = array_merge($tiers[$key] ?? [], $override);
        }

        $active = array_values(array_filter(
            $tiers,
            static fn (array $t): bool => (bool) ($t['is_active'] ?? false)
        ));
        usort($active, static fn (array $a, array $b): int => (int) $a['urutan'] <=> (int) $b['urutan']);

        $issues = [];
        for ($i = 1; $i < count($active); $i++) {
            $atas = $active[$i - 1];
            $bawah = $active[$i];
            $minAtas = (float) $atas['min_belanja_12bulan'];
            $minBawah = (float) $bawah['min_belanja_12bulan'];
            if ($minAtas > $minBawah) {
                $issues[] = sprintf(
                    '%s (urutan %d, min Rp %s) lebih rendah dari %s (urutan %d, min Rp %s).',
                    $bawah['nama'], (int) $bawah['urutan'], number_format($minBawah, 0, ',', '.'),
                    $atas['nama'], (int) $atas['urutan'], number_format($minAtas, 0, ',', '.')
                );
            }
        }

        return $issues;
    }

    public function simpanTier()
    {
        if (! $this->boleh('tier.manage', 'Anda tidak memiliki izin mengelola tier.')) {
            return;
        }

        $this->tierForm['min_belanja_12bulan'] = $this->parseNominal($this->tierForm['min_belanja_12bulan'] ?? 0);
        $this->tierForm['poin_redeem_rupiah'] = (! empty($this->tierForm['poin_redeem_rupiah']) && $this->tierForm['poin_redeem_rupiah'] > 0)
            ? (float) $this->parseNominal($this->tierForm['poin_redeem_rupiah'])
            : null;

        $tierId = $this->tierForm['id'] ?? null;

        $this->validate([
            'tierForm.nama' => [
                'required',
                'string',
                'max:255',
                Rule::unique('tier_memberships', 'nama')->ignore($tierId),
            ],
            'tierForm.kode' => [
                'required',
                'string',
                'max:50',
                Rule::unique('tier_memberships', 'kode')->ignore($tierId),
            ],
            'tierForm.min_belanja_12bulan' => 'required|numeric|min:0',
            'tierForm.diskon_persen' => 'required|numeric|min:0|max:100',
            'tierForm.poin_multiplier' => 'required|numeric|min:0',
            'tierForm.poin_redeem_rupiah' => 'nullable|numeric|min:0',
        ]);

        $issues = $this->tierOrderIssues($this->tierForm);
        if ($issues !== []) {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => 'Urutan tier tidak konsisten: '.implode(' | ', $issues),
            ]);

            return;
        }

        if ($this->tierForm['id']) {
            $tier = TierMembership::findOrFail($this->tierForm['id']);
            $tier->update($this->tierForm);
            $kode = strtolower($tier->kode);
            app(KonfigurasiService::class)->set("diskon_{$kode}", (float) $tier->diskon_persen, "Diskon tier {$tier->nama}");
            $this->dispatch('alert', ['type' => 'success', 'message' => 'Tier diperbarui']);
        } else {
            $tier = TierMembership::create($this->tierForm);
            $kode = strtolower($tier->kode);
            app(KonfigurasiService::class)->set("diskon_{$kode}", (float) $tier->diskon_persen, "Diskon tier {$tier->nama}");
            $this->dispatch('alert', ['type' => 'success', 'message' => 'Tier baru dibuat']);
        }

        $this->showTierModal = false;
    }

    public function tambahTierQty(): void
    {
        $lastQty = count($this->hargaPartaiTiersQty) > 0 ? (int) end($this->hargaPartaiTiersQty)['min_qty'] : 5;
        $lastDiskon = count($this->hargaPartaiTiersQty) > 0 ? (float) end($this->hargaPartaiTiersQty)['diskon_persen'] : 3.0;
        $this->hargaPartaiTiersQty[] = [
            'min_qty' => $lastQty + 5,
            'diskon_persen' => $lastDiskon + 2.0,
        ];
    }

    public function hapusTierQty(int $index): void
    {
        unset($this->hargaPartaiTiersQty[$index]);
        $this->hargaPartaiTiersQty = array_values($this->hargaPartaiTiersQty);
    }

    public function tambahTierNominal(): void
    {
        $lastNominal = count($this->hargaPartaiTiersNominal) > 0 ? (float) end($this->hargaPartaiTiersNominal)['min_nominal'] : 1000000.0;
        $lastDiskon = count($this->hargaPartaiTiersNominal) > 0 ? (float) end($this->hargaPartaiTiersNominal)['diskon_persen'] : 2.0;
        $this->hargaPartaiTiersNominal[] = [
            'min_nominal' => $lastNominal + 1000000.0,
            'diskon_persen' => $lastDiskon + 1.0,
        ];
    }

    public function hapusTierNominal(int $index): void
    {
        unset($this->hargaPartaiTiersNominal[$index]);
        $this->hargaPartaiTiersNominal = array_values($this->hargaPartaiTiersNominal);
    }

    public function simpanPengaturanLoyaltyGlobal(): void
    {
        if (! $this->boleh('tier.manage', 'Anda tidak memiliki izin mengelola konfigurasi loyalty.')) {
            return;
        }

        $rules = [
            'poinEarnPersenGlobal' => 'required|numeric|min:0|max:100',
            'poinRedeemRupiahGlobal' => 'required|numeric|min:0',
            'resellerDefaultPersen' => 'required|numeric|min:0|max:100',
            'agenDefaultPersen' => 'required|numeric|min:0|max:100',
            'mitraDapatPoin' => 'boolean',
            'marginGuardBufferPersen' => 'required|numeric|min:0|max:50',
            'paymentGatewayFeePersen' => 'required|numeric|min:0|max:20',
            'poinMaksPotonganPersen' => 'required|numeric|min:1|max:100',
            'komisiAgenDefaultPersen' => 'required|numeric|min:0|max:50',
        ];

        if ($this->hargaPartaiAktif) {
            $rules['hargaPartaiBerlakuUntuk'] = 'required|in:semua,member,umum';

            if (! $this->hargaPartaiOpsiQty && ! $this->hargaPartaiOpsiNominal) {
                $this->dispatch('alert', [
                    'type' => 'error',
                    'message' => 'Pilih setidaknya salah satu metode harga partai (Qty atau Nominal) saat status diaktifkan.',
                ]);

                return;
            }

            if ($this->hargaPartaiOpsiQty) {
                $rules['hargaPartaiMinQty'] = 'required|integer|min:1';
                $rules['hargaPartaiQtyDiskon'] = 'required|numeric|gt:0|max:100';
            }

            if ($this->hargaPartaiOpsiNominal) {
                $rules['hargaPartaiMinNominal'] = 'required|numeric|gt:0';
                $rules['hargaPartaiNominalDiskon'] = 'required|numeric|gt:0|max:100';
            }
        }

        $this->validate($rules);

        $config = app(KonfigurasiService::class);
        $config->set('poin_earn_persen', (float) $this->poinEarnPersenGlobal, 'Rasio earn poin dari nominal transaksi (%)');
        $config->set('poin_redeem_rupiah', (float) $this->poinRedeemRupiahGlobal, 'Nilai tukar 1 poin loyalitas menjadi rupiah (diskon)');
        $config->set('reseller_default_persen', (float) $this->resellerDefaultPersen, 'Default diskon % harga reseller jika master produk kosong');
        $config->set('agen_default_persen', (float) $this->agenDefaultPersen, 'Default diskon % harga agen jika master produk kosong');
        $config->set('mitra_dapat_poin', (bool) $this->mitraDapatPoin, 'Apakah reseller & agen berhak mendapatkan poin loyalty konsumen');
        $config->set('harga_partai_aktif', (bool) $this->hargaPartaiAktif, 'Status aktif diskon harga partai member');
        $config->set('harga_partai_berlaku_untuk', $this->hargaPartaiBerlakuUntuk, 'Cakupan pembeli harga partai (semua / member)');

        $finalMinQty = ($this->hargaPartaiAktif && $this->hargaPartaiOpsiQty) ? max(1, (int) $this->hargaPartaiMinQty) : 0;
        $finalQtyDiskon = ($this->hargaPartaiAktif && $this->hargaPartaiOpsiQty) ? (float) $this->hargaPartaiQtyDiskon : 0.0;

        $finalMinNominal = ($this->hargaPartaiAktif && $this->hargaPartaiOpsiNominal) ? max(0.0, (float) $this->hargaPartaiMinNominal) : 0.0;
        $finalNominalDiskon = ($this->hargaPartaiAktif && $this->hargaPartaiOpsiNominal) ? (float) $this->hargaPartaiNominalDiskon : 0.0;

        // Sinkronkan tier pertama dengan form utama jika tier tunggal
        if (count($this->hargaPartaiTiersQty) <= 1 && $finalMinQty > 0 && $finalQtyDiskon > 0) {
            $this->hargaPartaiTiersQty = [['min_qty' => $finalMinQty, 'diskon_persen' => $finalQtyDiskon]];
        }
        if (count($this->hargaPartaiTiersNominal) <= 1 && $finalMinNominal > 0 && $finalNominalDiskon > 0) {
            $this->hargaPartaiTiersNominal = [['min_nominal' => $finalMinNominal, 'diskon_persen' => $finalNominalDiskon]];
        }

        // Bersihkan dan susun array multi-tier
        $cleanedTiersQty = [];
        if ($this->hargaPartaiAktif && $this->hargaPartaiOpsiQty) {
            foreach ($this->hargaPartaiTiersQty as $t) {
                $q = (int) ($t['min_qty'] ?? 0);
                $d = (float) ($t['diskon_persen'] ?? 0);
                if ($q > 0 && $d > 0) {
                    $cleanedTiersQty[] = ['min_qty' => $q, 'diskon_persen' => min(50.0, $d)];
                }
            }
            if (empty($cleanedTiersQty) && $finalMinQty > 0 && $finalQtyDiskon > 0) {
                $cleanedTiersQty[] = ['min_qty' => $finalMinQty, 'diskon_persen' => $finalQtyDiskon];
            }
            if (! empty($cleanedTiersQty)) {
                $finalMinQty = $cleanedTiersQty[0]['min_qty'];
                $finalQtyDiskon = $cleanedTiersQty[0]['diskon_persen'];
            }
        }

        $cleanedTiersNominal = [];
        if ($this->hargaPartaiAktif && $this->hargaPartaiOpsiNominal) {
            foreach ($this->hargaPartaiTiersNominal as $t) {
                $nom = (float) ($t['min_nominal'] ?? 0);
                $d = (float) ($t['diskon_persen'] ?? 0);
                if ($nom > 0 && $d > 0) {
                    $cleanedTiersNominal[] = ['min_nominal' => $nom, 'diskon_persen' => min(50.0, $d)];
                }
            }
            if (empty($cleanedTiersNominal) && $finalMinNominal > 0 && $finalNominalDiskon > 0) {
                $cleanedTiersNominal[] = ['min_nominal' => $finalMinNominal, 'diskon_persen' => $finalNominalDiskon];
            }
            if (! empty($cleanedTiersNominal)) {
                $finalMinNominal = $cleanedTiersNominal[0]['min_nominal'];
                $finalNominalDiskon = $cleanedTiersNominal[0]['diskon_persen'];
            }
        }

        $config->set('harga_partai_tiers_qty', json_encode($cleanedTiersQty), 'Daftar multi-tier diskon kuantitas partai');
        $config->set('harga_partai_tiers_nominal', json_encode($cleanedTiersNominal), 'Daftar multi-tier diskon nominal partai');

        $config->set('harga_partai_min_qty', $finalMinQty, 'Minimal kuantitas barang untuk mendapatkan harga partai');
        $config->set('harga_partai_qty_diskon_persen', $finalQtyDiskon, 'Persentase diskon harga partai berbasis qty');
        $config->set('harga_partai_min_nominal', $finalMinNominal, 'Minimal belanja untuk mendapatkan diskon partai nominal');
        $config->set('harga_partai_nominal_diskon_persen', $finalNominalDiskon, 'Persentase diskon harga partai berbasis nominal');

        // Parameter Potongan SSOT Margin Guard
        $config->set('margin_guard_buffer_persen', (float) $this->marginGuardBufferPersen, 'Buffer margin error, packaging, & operasional (%)');
        $config->set('payment_gateway_fee_persen', (float) $this->paymentGatewayFeePersen, 'Biaya transaksi / MDR payment gateway toko (%)');
        $config->set('poin_maks_potongan_persen', (float) $this->poinMaksPotonganPersen, 'Batas maksimal subtotal yang boleh dipotong poin per transaksi (%)');
        $config->set('komisi_agen_default_persen', (float) $this->komisiAgenDefaultPersen, 'Estimasi default komisi penjualan agen (%)');

        $this->dispatch('alert', [
            'type' => 'success',
            'message' => 'Pengaturan SSOT potongan, loyalty, dan proteksi margin berhasil disimpan',
        ]);
    }

    public function hapusTier(int $id): void
    {
        $user = auth()->user();
        if (! isSuperAdminOrOwner($user) && ! ($user && $user->can('tier.manage'))) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Hanya Super Admin / Owner yang berhak menghapus tier membership.']);

            return;
        }

        $tier = TierMembership::find($id);
        if (! $tier) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Tier tidak ditemukan.']);

            return;
        }

        $countPelanggan = Pelanggan::where('tier_membership_id', $id)->count();
        if ($countPelanggan > 0) {
            $this->dispatch('alert', [
                'type' => 'error',
                'message' => "Tier '{$tier->nama}' sedang digunakan oleh {$countPelanggan} pelanggan. Pindahkan pelanggan ke tier lain terlebih dahulu.",
            ]);

            return;
        }

        $nama = $tier->nama;
        $tier->delete();
        $this->showTierModal = false;
        $this->dispatch('alert', ['type' => 'success', 'message' => "Tier '{$nama}' berhasil dihapus."]);
    }

    public function recalcTier()
    {
        if (! $this->boleh('tier.manage', 'Anda tidak memiliki izin rekalkulasi tier.')) {
            return;
        }

        $updated = app(TierService::class)->recalcSemua();
        $this->dispatch('alert', ['type' => 'success', 'message' => "Rekalkulasi tier: {$updated} pelanggan diperbarui"]);
    }

    public function resetTierKeDefault()
    {
        if (! $this->boleh('tier.manage', 'Anda tidak memiliki izin mereset tier membership.')) {
            return;
        }

        (new TierMembershipSeeder)->run();
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Setelan tier membership berhasil dikembalikan ke standar default sistem (Silver, Gold, Platinum)']);
    }

    #[On('crm:buka-broadcast-voucher')]
    public function bukaBroadcastDenganVoucher(int $voucherCampaignId): void
    {
        $voucher = VoucherCampaign::find($voucherCampaignId);
        if (! $voucher) {
            return;
        }
        $this->switchTab('broadcast');
        $this->broadcastVoucherCampaignId = $voucher->id;
        $this->broadcastJudul = "Promo Spesial: {$voucher->nama}";
        $this->broadcastPesan = 'Halo {nama}! Dapatkan potongan {nilai_voucher} dengan kode {kode_voucher} (berlaku s/d {expired_voucher}). Klaim & cek QR di: {link_voucher}';
        $this->showBroadcastModal = true;
    }

    public function bukaLogBroadcast(int $kampanyeId): void
    {
        $this->selectedBroadcastLogId = $kampanyeId;
        $this->showBroadcastLogModal = true;
    }

    public function updatedBroadcastGroups(): void
    {
        // Tabel `kontak` tidak menyimpan email.
        if ($this->broadcastGroups === ['kontak']) {
            $this->broadcastChannels = array_values(array_filter($this->broadcastChannels, fn ($c) => $c !== 'email'));
            if ($this->broadcastChannels === []) {
                $this->broadcastChannels = ['wa'];
            }
        }
    }

    public function pilihSemuaGrupBroadcast(): void
    {
        $this->broadcastGroups = ['member', 'kontak', 'mitra'];
        $this->updatedBroadcastGroups();
    }

    public function pilihSemuaChannelBroadcast(): void
    {
        $this->broadcastChannels = ['inapp', 'wa', 'email'];
        $this->updatedBroadcastGroups();
    }

    public function pilihSemuaTierBroadcast(): void
    {
        $this->broadcastTierIds = \App\Modules\Crm\Models\TierMembership::where('is_active', true)
            ->pluck('id')->map('intval')->all();
    }

    public function pilihSemuaGrupKontakBroadcast(): void
    {
        $this->broadcastGrupKontak = \App\Models\KontakGrup::query()->pluck('nama')->all();
    }

    private function buildBroadcastSegment(): array
    {
        $segment = [];
        $groups = array_values(array_filter($this->broadcastGroups, static fn ($g) => in_array($g, ['member', 'kontak', 'mitra'], true)));
        if ($groups === []) {
            $groups = ['member'];
        }

        $grupPelanggan = array_values(array_intersect($groups, ['member', 'mitra']));
        if ($grupPelanggan !== []) {
            // "member" mencakup mitra, jadi tidak perlu segment ganda.
            $segment[] = ['tipe' => 'grup', 'nilai' => in_array('member', $grupPelanggan, true) ? 'member' : 'mitra'];

            if ($this->broadcastTierIds !== []) {
                $segment[] = ['tipe' => 'tier', 'nilai' => array_values(array_map('intval', $this->broadcastTierIds))];
            } elseif ($this->broadcastSegmentType === 'tier' && $this->broadcastTierId) {
                $segment[] = ['tipe' => 'tier', 'nilai' => $this->broadcastTierId];
            } elseif ($this->broadcastSegmentType === 'reseller') {
                $segment[] = ['tipe' => 'reseller', 'nilai' => true];
            } elseif ($this->broadcastSegmentType === 'belum_belanja') {
                $segment[] = ['tipe' => 'belum_belanja_hari', 'nilai' => max(1, (int) $this->broadcastHariBelanja)];
            } elseif ($this->broadcastSegmentType === 'birthday') {
                $segment[] = ['tipe' => 'birthday_month', 'nilai' => max(1, min(12, (int) $this->broadcastBulanLahir))];
            } elseif ($this->broadcastSegmentType === 'belum_pernah_belanja') {
                $segment[] = ['tipe' => 'belum_pernah_belanja', 'nilai' => true];
            }

            if ($this->broadcastCabangId) {
                $segment[] = ['tipe' => 'cabang_id', 'nilai' => $this->broadcastCabangId];
            }
        }

        if (in_array('kontak', $groups, true)) {
            if ($this->broadcastKontakIds !== []) {
                $segment[] = [
                    'tipe' => 'kontak_ids',
                    'nilai' => array_values(array_map('intval', $this->broadcastKontakIds)),
                ];
            }
            if ($this->broadcastGrupKontak !== []) {
                $segment[] = [
                    'tipe' => 'kontak_grup',
                    'nilai' => array_values(array_filter($this->broadcastGrupKontak, static fn ($g) => is_string($g) && $g !== '')),
                ];
            }
            if ($this->broadcastKontakIds === [] && $this->broadcastGrupKontak === []) {
                $segment[] = ['tipe' => 'kontak_semua'];
            }

            if ($this->broadcastCabangId) {
                $segment[] = ['tipe' => 'cabang_id', 'nilai' => $this->broadcastCabangId];
            }
        }

        return $segment;
    }

    // ===== BROADCAST =====
    public function kirimBroadcast()
    {
        abort_unless(auth()->user()?->can('crm.broadcast'), 403, 'Anda tidak memiliki izin untuk broadcast.');

        $this->validate([
            'broadcastJudul' => 'required|string|max:255',
            'broadcastPesan' => 'required|string',
            'broadcastGroups' => 'required|array|min:1',
            'broadcastGroups.*' => 'in:member,kontak,mitra',
            'broadcastChannels' => 'required|array|min:1',
            'broadcastChannels.*' => 'in:inapp,wa,email',
            'broadcastJadwalAt' => 'nullable|date|after:now',
        ]);

        $groups = array_values(array_unique(array_filter($this->broadcastGroups)));
        $channels = array_values(array_unique(array_filter($this->broadcastChannels)));
        if ($groups === ['kontak'] && in_array('email', $channels, true)) {
            $this->addError('broadcastChannels', 'Kontak hanya bisa menerima WA atau In-App Notifikasi.');

            return;
        }

        $segment = $this->buildBroadcastSegment();
        $dijadwalkan = $this->broadcastJadwalAt !== '' ? Carbon::parse($this->broadcastJadwalAt) : null;
        $broadcastService = app(BroadcastService::class);
        $totalSemua = 0;
        $namaChannel = ['inapp' => 'In-App', 'wa' => 'WA', 'email' => 'Email'];

        // Satu kampanye per kanal agar tiap penerima mendapat satu notifikasi
        // per saluran yang dicentang, tanpa mengubah skema kolom `channel`.
        foreach ($channels as $channel) {
            $judul = count($channels) > 1
                ? $this->broadcastJudul.' · '.($namaChannel[$channel] ?? $channel)
                : $this->broadcastJudul;

            $kampanye = KampanyeBroadcast::create([
                'judul' => $judul,
                'pesan' => $this->broadcastPesan,
                'channel' => $channel,
                'segment' => $segment,
                'voucher_campaign_id' => $this->broadcastVoucherCampaignId ?: null,
                'status' => $dijadwalkan ? 'dijadwalkan' : 'antrean',
                'dijadwalkan_at' => $dijadwalkan,
                'user_id' => auth()->id(),
            ]);

            $targetCount = $broadcastService->hitungTarget($kampanye);
            $totalSemua += $targetCount;

            if ($dijadwalkan) {
                $kampanye->update(['total_target' => $targetCount]);
            } elseif ($targetCount > 25 || $kampanye->voucherCampaign?->mode_kode === 'unique_batch') {
                $kampanye->update(['total_target' => $targetCount]);
                DispatchBroadcastKampanyeJob::dispatch($kampanye->id);
            } else {
                $broadcastService->kirimSekarang($kampanye);
            }
        }

        $label = $dijadwalkan
            ? 'dijadwalkan untuk '.$totalSemua.' penerima pada '.$dijadwalkan->format('d/m/Y H:i')
            : 'diproses untuk '.$totalSemua.' penerima ('.count($channels).' kanal)';

        $this->showBroadcastModal = false;
        $this->broadcastJudul = '';
        $this->broadcastPesan = '';
        $this->broadcastVoucherCampaignId = null;
        $this->broadcastJadwalAt = '';
        $this->broadcastKontakIds = [];
        $this->broadcastGroups = ['member'];
        $this->broadcastChannels = ['inapp'];
        $this->broadcastTierIds = [];
        $this->broadcastGrupKontak = [];
        $this->dispatch('alert', [
            'type' => 'success',
            'message' => 'Broadcast '.$label.'.',
        ]);
    }

    public function prosesApprovalPelanggan(int $id, string $status): void
    {
        if (! in_array($status, ['aktif', 'ditolak'], true)) {
            return;
        }

        if (! $this->boleh('crm.edit', 'Anda tidak memiliki izin memproses approval pelanggan.')) {
            return;
        }

        $pelanggan = Pelanggan::findOrFail($id);
        if ($pelanggan->status !== 'pending') {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Pelanggan ini tidak sedang menunggu approval.']);

            return;
        }

        $nama = $pelanggan->nama;
        $pelanggan->update(['status' => $status]);

        // Request lama bisa sudah ikut terhapus saat reset. Proses bila masih ada.
        $approval = ApprovalRequest::where('entity_type', 'member')
            ->where('entity_id', $id)
            ->where('status', 'pending')
            ->first();

        if ($approval) {
            app(ApprovalService::class)->proses(
                $approval->id,
                $status === 'aktif' ? 'disetujui' : 'ditolak',
                auth()->id(),
                'Diproses langsung dari menu CRM'
            );
        }

        app(AuditService::class)->catat(
            'Pelanggan',
            'approval',
            $id,
            "Pelanggan {$nama} {$status} via CRM".($approval ? ' (approval request diproses)' : ' (approval request tidak ditemukan — reset)')
        );

        $this->dispatch('alert', [
            'type' => 'success',
            'message' => "Pelanggan {$nama} berhasil ".($status === 'aktif' ? 'disetujui' : 'ditolak').'.',
        ]);
    }

    protected function boleh(string $permission, string $pesan = 'Anda tidak memiliki hak akses untuk tindakan ini.'): bool
    {
        $user = auth()->user();
        if (isSuperAdminOrOwner($user) || $user?->can($permission)) {
            return true;
        }

        $this->dispatch('alert', ['type' => 'error', 'message' => $pesan]);

        return false;
    }

    public function render()
    {
        $broadcastTargetCount = 0;
        if ($this->showBroadcastModal) {
            $previewKampanye = new KampanyeBroadcast([
                'channel' => $this->broadcastChannels[0] ?? 'inapp',
                'segment' => $this->buildBroadcastSegment(),
            ]);
            $broadcastTargetCount = app(BroadcastService::class)->hitungTarget($previewKampanye);
        }

        $selectedBroadcastLogs = ($this->showBroadcastLogModal && $this->selectedBroadcastLogId)
            ? app(BroadcastService::class)->logPengiriman($this->selectedBroadcastLogId)
            : null;

        $hasVoucherTable = Schema::hasTable('voucher_campaigns');

        $region = app(IndonesiaRegionService::class);

        return view('modules.crm.livewire.crm-dashboard', [
            'regionProvinces' => $region->provinces(),
            'regionRegenciesBaru' => $region->regencies($this->pelangganBaruForm['provinsi_id'] ?? null),
            'regionDistrictsBaru' => $region->districts($this->pelangganBaruForm['kota_id'] ?? null),
            'regionRegenciesEdit' => $region->regencies($this->editPelangganForm['provinsi_id'] ?? null),
            'regionDistrictsEdit' => $region->districts($this->editPelangganForm['kota_id'] ?? null),
            'tiers' => $this->tiers,
            'tierIssues' => $this->tierOrderIssues(),
            'customers' => $this->customers,
            'selectedCustomer' => $this->selectedCustomer,
            'totalPelanggan' => Pelanggan::count(),
            'riwayatKampanye' => KampanyeBroadcast::with($hasVoucherTable ? ['user', 'voucherCampaign'] : ['user'])
                ->when($this->broadcastSearch !== '', fn ($q) => $q->where('judul', 'like', '%'.$this->broadcastSearch.'%'))
                ->latest()
                ->take(25)
                ->get(),
            'activeVouchers' => ($this->showBroadcastModal && $hasVoucherTable)
                ? VoucherCampaign::where('status', 'aktif')->orderBy('nama')->get()
                : collect(),
            'cabangsList' => $this->showBroadcastModal
                ? Cabang::where('is_active', true)->orderBy('nama')->get()
                : collect(),
            'broadcastTargetCount' => $broadcastTargetCount,
            'broadcastKontakGrupList' => $this->showBroadcastModal
                ? \App\Models\KontakGrup::query()->orderBy('nama')->pluck('nama')->all()
                : [],
            'broadcastKontakList' => ($this->showBroadcastModal && in_array('kontak', $this->broadcastGroups, true))
                ? Kontak::query()
                    ->when(session('cabang_id'), fn ($q) => $q->where('cabang_id', session('cabang_id')))
                    ->when($this->broadcastKontakSearch !== '', function ($q) {
                        $cari = '%'.$this->broadcastKontakSearch.'%';
                        $q->where(fn ($qq) => $qq->where('nama', 'like', $cari)->orWhere('telepon', 'like', $cari));
                    })
                    ->orderBy('nama')
                    ->limit(200)
                    ->get()
                : collect(),
            'selectedBroadcastLogs' => $selectedBroadcastLogs,
            'activeTab' => $this->activeTab,
            'ringkasanPotongan' => app(KonfigurasiService::class)->getRingkasanPotonganSistem(),
        ])->layout('layouts.backoffice', ['header' => 'CRM & Membership']);
    }
}
