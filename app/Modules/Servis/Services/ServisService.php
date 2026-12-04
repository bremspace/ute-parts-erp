<?php

namespace App\Modules\Servis\Services;

use App\Models\User;
use App\Modules\Akunting\Models\JurnalHeader;
use App\Modules\Akunting\Models\Piutang;
use App\Modules\Akunting\Services\JurnalService;
use App\Modules\Akunting\Services\PajakService;
use App\Modules\Crm\Models\Pelanggan;
use App\Modules\Crm\Services\PelangganService;
use App\Modules\Crm\Services\VoucherService;
use App\Modules\Hr\Services\BagiHasilService;
use App\Modules\Notifikasi\Services\NotificationService;
use App\Modules\Pos\Models\HargaTier;
use App\Modules\Pos\Models\Transaksi;
use App\Modules\Pos\Services\PricingService;
use App\Modules\Rbac\Models\Cabang;
use App\Modules\Rbac\Services\AuditService;
use App\Modules\Rbac\Services\TransactionActivityLogService;
use App\Modules\Reseller\Models\Komisi;
use App\Modules\Reseller\Services\KomisiService;
use App\Modules\Servis\Models\Garansi;
use App\Modules\Servis\Models\JenisServis;
use App\Modules\Servis\Models\ServisSparepart;
use App\Modules\Servis\Models\ServisStatusLog;
use App\Modules\Servis\Models\TiketServis;
use App\Modules\Servis\Models\TiketServisEstimasiItem;
use App\Modules\Servis\Models\TiketServisItem;
use App\Modules\Servis\Models\TiketServisProgress;
use App\Modules\Servis\Models\Voucher;
use App\Modules\Wms\Models\Gudang;
use App\Modules\Wms\Models\NomorSeri;
use App\Modules\Wms\Models\Produk;
use App\Modules\Wms\Models\SkuVariant;
use App\Modules\Wms\Models\StokLog;
use App\Modules\Wms\Services\NomorSeriService;
use App\Modules\Wms\Services\StokDeductionService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ServisService
{
    public function __construct(
        protected NotificationService $notifService
    ) {}

    /**
     * [P1-1/T-01] Nomor tiket race-safe — pola `JurnalService::generateNoJurnal`:
     * transaksi + `lockForUpdate` + `max($suffix) + 1`. LIKE WAJIB menyertakan
     * cabang (SESSION-STATE: counter tanpa cabang berbenturan lintas cabang).
     * Unique index `no_tiket` = jaring pengaman terakhir; pemanggil me-retry
     * duplicate key via `adalahDuplicateKey()`.
     */
    private function buatNoTiket(int $cabangId): string
    {
        $date = now()->format('Ymd');
        $like = sprintf('SRV-C%02d-%s-%%', $cabangId, $date);

        return DB::transaction(function () use ($cabangId, $date, $like) {
            $terpakai = TiketServis::where('no_tiket', 'like', $like)
                ->lockForUpdate()
                ->pluck('no_tiket')
                ->map(fn ($no) => (int) substr((string) $no, strrpos((string) $no, '-') + 1))
                ->all();

            $next = ($terpakai ? max($terpakai) : 0) + 1;

            return sprintf('SRV-C%02d-%s-%04d', $cabangId, $date, $next);
        }, 3);
    }

    /**
     * [P1-1/T-01] Nomor booking online (SRV-ONL-{Ymd}-{seq}) — counter global
     * harian dengan lock yang sama. Cabang booking tidak dipakai dalam nomor
     * (kontrak format tidak diubah).
     */
    private function buatNoTiketOnline(): string
    {
        $date = now()->format('Ymd');
        $like = sprintf('SRV-ONL-%s-%%', $date);

        return DB::transaction(function () use ($date, $like) {
            $terpakai = TiketServis::where('no_tiket', 'like', $like)
                ->lockForUpdate()
                ->pluck('no_tiket')
                ->map(fn ($no) => (int) substr((string) $no, strrpos((string) $no, '-') + 1))
                ->all();

            $next = ($terpakai ? max($terpakai) : 0) + 1;

            return sprintf('SRV-ONL-%s-%04d', $date, $next);
        }, 3);
    }

    /**
     * [P1-1/T-01-AUDIT] Deteksi duplicate-key khusus untuk unique index `no_tiket`.
     *
     * HANYA mendeteksi kode duplicate key spesifik (MySQL 1062, SQLite 19/2067 dengan
     * pelanggaran UNIQUE). SQLSTATE generic 23000 TIDAK dipakai langsung karena juga
     * mencakup foreign key failure (1452) dan NOT NULL (1048) yang tidak boleh di-retry.
     */
    private function adalahDuplicateKey(QueryException $e): bool
    {
        $driverCode = (int) ($e->errorInfo[1] ?? 0);

        // MySQL 1062 = ER_DUP_ENTRY
        if ($driverCode === 1062) {
            return true;
        }

        // SQLite error 19 (SQLITE_CONSTRAINT) atau 2067 (SQLITE_CONSTRAINT_UNIQUE)
        if (in_array($driverCode, [19, 2067], true) && str_contains($e->getMessage(), 'UNIQUE constraint failed')) {
            return true;
        }

        return str_contains($e->getMessage(), 'Duplicate entry')
            || str_contains($e->getMessage(), 'UNIQUE constraint failed');
    }

    /**
     * [SERVICE-01] Terima unit servis baru.
     */
    public function terimaUnit(array $data, User $user): TiketServis
    {
        $cabangId = $data['cabang_id'] ?? session('cabang_id') ?? $user->cabangs()->first()?->id;
        if (! $cabangId) {
            throw new \Exception('Cabang aktif belum dipilih');
        }

        // [P2-3/T-06] `cabang_id` eksplisit dari caller (API request / form)
        // wajib lolos akses cabang user — pola `ServisController::resolveCabangId`
        // (`bisaAksesCabang`: cabang aktif + ditugaskan, kecuali role HQ).
        // Dulu: staff bebas membuat tiket lintas cabang lewat parameter.
        if (isset($data['cabang_id']) && ! $user->bisaAksesCabang((int) $data['cabang_id'])) {
            throw new \Exception('Anda tidak memiliki akses ke cabang ini');
        }

        $pelanggan = ! empty($data['pelanggan_id']) ? Pelanggan::find($data['pelanggan_id']) : null;
        $namaPelanggan = $data['nama_pelanggan'] ?? $pelanggan?->nama;
        $teleponPelanggan = $data['telepon_pelanggan'] ?? $pelanggan?->telepon;

        // [NORMALISASI SATU SUMBER] Pakai PelangganService agar format identik
        // dengan registrasi/login — mencegah akun ganda & login tak cocok.
        $teleponPelanggan = app(PelangganService::class)->normalizePhone($teleponPelanggan);

        // Auto-sync konsumen baru ke database CRM Pelanggan
        if (! $pelanggan && ! empty($namaPelanggan)) {
            $pelanggan = app(PelangganService::class)->cariByTelepon($teleponPelanggan);

            if (! $pelanggan && empty($teleponPelanggan)) {
                $pelanggan = Pelanggan::where('nama', $namaPelanggan)->first();
            }

            if (! $pelanggan) {
                $pelanggan = Pelanggan::create([
                    'nama' => $namaPelanggan,
                    'telepon' => $teleponPelanggan ?: null,
                    'tipe_konsumen' => 'retail',
                ]);
            }
        }

        if ($pelanggan) {
            $data['pelanggan_id'] = $pelanggan->id;
            $namaPelanggan = $pelanggan->nama;
            $teleponPelanggan = $teleponPelanggan ?: $pelanggan->telepon;
        }

        $teleponPelanggan = app(PelangganService::class)->normalizePhone($teleponPelanggan);

        // [P1-1/T-01] Race-safe: generation LIKE-locked + retry duplicate-key
        // (unique index `no_tiket` = jaring pengaman terakhir).
        $tiket = null;
        $attempts = 0;

        while ($tiket === null) {
            try {
                $tiket = TiketServis::create([
                    'no_tiket' => $this->buatNoTiket((int) $cabangId),
                    'cabang_id' => $cabangId,
                    'jenis_servis_id' => $data['jenis_servis_id'] ?? null,
                    'pelanggan_id' => $data['pelanggan_id'] ?? null,
                    'nama_pelanggan' => $namaPelanggan,
                    'telepon_pelanggan' => $teleponPelanggan,
                    'jenis_hp' => $data['jenis_hp'],
                    'seri_hp' => $data['seri_hp'] ?? null,
                    // [T-19] kunci gadget: terenkripsi at-rest (cast encrypted)
                    'tipe_kunci' => $data['tipe_kunci'] ?? null,
                    'kunci_terenkripsi' => $data['kunci_terenkripsi'] ?? null,
                    'keluhan' => $data['keluhan'],
                    'kondisi_fisik' => $data['kondisi_fisik'] ?? null,
                    'foto_unit' => $data['foto_unit'] ?? null,
                    'status' => 'diterima',
                    'sumber' => $data['sumber'] ?? 'walkin',
                    'token_approval' => Str::random(64),
                    'tanggal_terima' => now(),
                ]);
            } catch (QueryException $e) {
                if (! $this->adalahDuplicateKey($e) || $attempts++ >= 2) {
                    throw $e;
                }
            }
        }

        $this->logStatus($tiket, null, 'diterima', $user, 'transisi', 'Unit servis diterima');

        $telepon = $tiket->telepon_pelanggan ?? $tiket->pelanggan?->telepon;
        if (filled($telepon)) {
            $this->notifService->kirim(
                'wa',
                $telepon,
                'Unit Servis Diterima',
                '',
                [
                    'tiket_id' => $tiket->id,
                    'pelanggan_id' => $tiket->pelanggan_id,
                    'audience' => 'pelanggan',
                    'kategori' => 'servis',
                    'cabang_id' => $tiket->cabang_id,
                    'wa_template' => 'servis_unit_diterima',
                    'wa_judul' => 'Unit Servis Diterima',
                    'wa_vars' => [
                        'nama' => $namaPelanggan ?: ($tiket->pelanggan?->nama ?? 'Pelanggan'),
                        'no_tiket' => $tiket->no_tiket,
                        'jenis_hp' => $tiket->jenis_hp,
                        'nama_cabang' => $tiket->cabang?->nama ?: 'Cabang',
                        'url_tracking' => url("/tracking/{$tiket->token_approval}"),
                    ],
                ]
            );
        } else {
            $pelangganId = $tiket->pelanggan_id ?? null;
            if ($pelangganId) {
                $this->notifService->kirim(
                    'inapp',
                    null,
                    'Unit Servis Diterima',
                    "Unit {$tiket->jenis_hp} ({$tiket->no_tiket}) telah diterima di cabang.",
                    [
                        'tiket_id' => $tiket->id,
                        'pelanggan_id' => $pelangganId,
                        'action_url' => '/account',
                        'audience' => 'pelanggan',
                        'kategori' => 'servis',
                    ]
                );
            }
        }

        return $tiket;
    }

    /**
     * [SERVICE-07] Booking servis dari marketplace (public, no auth).
     */
    public function bookingOnline(array $data): TiketServis
    {
        // [P2-4/AUDIT] Cabang penerima booking online WAJIB aktif
        if (! empty($data['cabang_id'])) {
            $cabang = Cabang::where('id', (int) $data['cabang_id'])->where('is_active', true)->first();
            if (! $cabang) {
                throw new \Exception('Cabang yang dipilih tidak aktif atau tidak ditemukan');
            }
            $cabangId = $cabang->id;
        } else {
            $cabangId = Cabang::where('is_active', true)->first()?->id;
            if (! $cabangId) {
                throw new \Exception('Belum ada cabang aktif yang dapat menerima booking servis');
            }
        }

        $pelanggan = ! empty($data['pelanggan_id']) ? Pelanggan::find($data['pelanggan_id']) : null;
        $namaPelanggan = $data['nama'] ?? ($data['nama_pelanggan'] ?? $pelanggan?->nama);
        $teleponPelanggan = $data['telepon'] ?? ($data['telepon_pelanggan'] ?? $pelanggan?->telepon);

        // [NORMALISASI SATU SUMBER] Pakai PelangganService agar format identik
        // dengan registrasi/login — mencegah akun ganda & login tak cocok.
        $teleponPelanggan = app(PelangganService::class)->normalizePhone($teleponPelanggan);

        // Auto-sync booking konsumen online ke database CRM Pelanggan
        if (! $pelanggan && ! empty($namaPelanggan)) {
            $pelanggan = app(PelangganService::class)->cariByTelepon($teleponPelanggan);

            if (! $pelanggan && empty($teleponPelanggan)) {
                $pelanggan = Pelanggan::where('nama', $namaPelanggan)->first();
            }

            if (! $pelanggan) {
                $pelanggan = Pelanggan::create([
                    'nama' => $namaPelanggan,
                    'telepon' => $teleponPelanggan ?: null,
                    'tipe_konsumen' => 'retail',
                ]);
            }
        }

        if ($pelanggan) {
            $data['pelanggan_id'] = $pelanggan->id;
            $namaPelanggan = $pelanggan->nama;
            $teleponPelanggan = $teleponPelanggan ?: $pelanggan->telepon;
        }

        $teleponPelanggan = app(PelangganService::class)->normalizePhone($teleponPelanggan);

        // [P1-1/T-01] Race-safe booking: pola sama dengan terimaUnit().
        $tiket = null;
        $attempts = 0;

        while ($tiket === null) {
            try {
                $tiket = TiketServis::create([
                    'no_tiket' => $this->buatNoTiketOnline(),
                    'cabang_id' => $cabangId,
                    'jenis_servis_id' => $data['jenis_servis_id'] ?? null,
                    'pelanggan_id' => $data['pelanggan_id'] ?? null,
                    'nama_pelanggan' => $namaPelanggan,
                    'telepon_pelanggan' => $teleponPelanggan,
                    'jenis_hp' => $data['jenis_hp'],
                    'seri_hp' => $data['seri_hp'] ?? null,
                    'tipe_kunci' => $data['tipe_kunci'] ?? null,
                    'kunci_terenkripsi' => is_array($data['kunci_terenkripsi'] ?? null)
                        ? implode('-', $data['kunci_terenkripsi'])
                        : ($data['kunci_terenkripsi'] ?? null),
                    'keluhan' => $data['keluhan'],
                    'kondisi_fisik' => $data['kondisi_fisik'] ?? null,
                    'foto_unit' => $data['foto_unit'] ?? null,
                    'catatan_admin' => $data['catatan_booking'] ?? ($data['catatan_admin'] ?? null),
                    'status' => 'diajukan_online',
                    'sumber' => 'online',
                    'token_approval' => Str::random(64),
                ]);
            } catch (QueryException $e) {
                if (! $this->adalahDuplicateKey($e) || $attempts++ >= 2) {
                    throw $e;
                }
            }
        }

        $this->logStatus($tiket, null, 'diajukan_online', null, 'transisi', 'Booking servis online');

        // Notifikasi ke admin cabang (queued)
        $this->notifService->kirim(
            'inapp', null,
            'Servis Online Baru',
            "Booking servis dari {$tiket->nama_pelanggan} untuk {$tiket->jenis_hp} — menunggu konfirmasi diterima",
            ['tiket_id' => $tiket->id, 'audience' => 'staf']
        );

        return $tiket;
    }

    /**
     * [SERVICE-03] Update status tiket (state machine enforced).
     * $user nullable — untuk approval publik via token (tanpa login).
     *
     * [P1-2/T-02] Mode `sumber = 'sistem'`: aksi otomatis dari scheduler SLA.
     * Aktor = SISTEM (user WAJIB null — no masquerade); hanya menarget
     * 'ditolak' dari zona kerja (`dikerjakan|qc`), alasan wajib, log
     * `aksi = 'auto_batal_sistem'`, user_id NULL. Tidak ter-expose HTTP.
     * Selain itu semua jalur identik dengan `manual`.
     *
     * [B-10a / P0-4] Fail-closed: perubahan status + side effect (termasuk
     * jurnal `onSelesai`) dibungkus SATU DB::transaction. Sebelumnya status
     * di-commit duluan lalu jurnal otomatis di-try/catch `Log::warning()` →
     * tiket bisa "selesai" tanpa jurnal sama sekali. Sekarang jurnal gagal =
     * seluruh transaksi rollback, status TIDAK final.
     *
     * [T-09] Status tujuan WAJIB anggota `ServisStateMachine::allStatuses()`
     * SEBELUM apa pun (termasuk sebelum cek transisi/izin override) — tanpa ini
     * `override` admin bisa menulis status ngawur ke DB sehingga tiket hilang
     * dari seluruh alur (Kanban, state machine, jurnal).
     *
     * [P1-1] Baris tiket DIKUNCI (`SELECT ... FOR UPDATE`) di dalam transaksi
     * dan transisi divalidasi ULANG terhadap status yang sudah terkunci.
     * Validasi di luar transaksi membaca snapshot yang bisa basi: dua request
     * paralel bisa dua-duanya lolos validasi lalu dua-duanya menjalankan side
     * effect (jurnal dobel, pembalikan stok dobel). Kunci + validasi ulang
     * membuat request kedua melihat status hasil request pertama.
     *
     * State machine TIDAK berubah: himpunan & aturan transisi tetap sama.
     */
    public function updateStatus(TiketServis $tiket, string $statusBaru, ?User $user = null, string $alasan = '', string $sumber = 'manual'): TiketServis
    {
        $sistemAutoCancel = $sumber === 'sistem';

        // [P1-2/T-02] Kontrak mode sistem — fail-closed, persyaratan eksak:
        if ($sistemAutoCancel) {
            if ($user !== null) {
                throw new \Exception('Mode sistem tidak menerima aktor user — aktor sistem direpresentasikan NULL untuk integritas audit trail');
            }

            if (blank($alasan)) {
                throw new \Exception('Alasan wajib diisi untuk aksi otomatis sistem');
            }

            if ($statusBaru !== 'ditolak') {
                throw new \Exception('Aksi otomatis sistem hanya boleh menargetkan status ditolak');
            }
        }

        // Validasi cepat (fail-early, tanpa transaksi) — pesan ramah untuk UI.
        if (! in_array($statusBaru, ServisStateMachine::allStatuses(), true)) {
            throw new \Exception('Status tidak valid');
        }

        // [ISO 9001 §8.7 / audit] Pembatalan wajib alasan tertulis — untuk
        // semua jalur (staf, override, maupun pelanggan via tracking).
        if ($statusBaru === 'batal' && blank($alasan)) {
            throw new \Exception('Alasan pembatalan servis wajib diisi');
        }

        $statusLama = $tiket->status;
        $difasilitasiSistem = $sistemAutoCancel
            && in_array($statusLama, ['dikerjakan', 'qc'], true)
            && $statusBaru === 'ditolak';

        if (! ServisStateMachine::dapatTransisi($statusLama, $statusBaru)
            && ! $difasilitasiSistem
            && (! $user || ! $user->can('servis.override-status'))) {
            throw new \Exception(
                "Transisi dari '{$statusLama}' ke '{$statusBaru}' tidak valid. Hanya admin dengan override yang diizinkan."
            );
        }

        // [P1-1] `&$tiket` — objek hasil lock di dalam transaksi dipropagasikan
        // ke pemanggil supaya status yang terlihat pemanggil = status terkunci.
        DB::transaction(function () use (&$tiket, $statusBaru, $user, $alasan, $sistemAutoCancel, $difasilitasiSistem) {
            $tiket = TiketServis::whereKey($tiket->id)->lockForUpdate()->firstOrFail();

            // Status otoritatif: yang tertulis di DB saat kunci dipegang.
            $statusLama = $tiket->status;

            $difasilitasiSistem = $difasilitasiSistem
                && $sistemAutoCancel
                && in_array($statusLama, ['dikerjakan', 'qc'], true)
                && $statusBaru === 'ditolak';

            // Validasi transisi diulang terhadap status TERKUNCI. Kalau request
            // paralel sudah mengubah status duluan, baris ini yang menolak —
            // bukan lolos diam-diam lalu menjalankan side effect dua kali.
            if ($difasilitasiSistem) {
                $aksi = 'auto_batal_sistem';
            } elseif (ServisStateMachine::dapatTransisi($statusLama, $statusBaru)) {
                $aksi = 'transisi';
            } elseif ($user && $user->can('servis.override-status')) {
                $aksi = 'override';
            } else {
                throw new \Exception(
                    "Transisi dari '{$statusLama}' ke '{$statusBaru}' tidak valid. Hanya admin dengan override yang diizinkan."
                );
            }

            if ($aksi === 'override' && blank($alasan)) {
                throw new \Exception('Alasan wajib diisi saat melakukan override status');
            }

            // [T-13/P0-AUDIT] Guard transisi diambil (serah terima unit).
            // Aturan tetap: tiket 'selesai' (jurnal onSelesai sudah diposting,
            // piutang diakui) WAJIB lunas sebelum unit keluar.
            //
            // [P0-AUDIT/BUG-1] Perbaikan deadlock pembatalan: transisi
            // 'batal' → 'diambil' dulu memaksa status_pembayaran = 'lunas',
            // padahal bayar() menolak tiket berstatus 'batal' → tiket batal
            // yang BELUM pernah selesai TERKUNCI PERMANEN (unit tidak bisa
            // diserahkan, pelanggan dipaksa "bayar" tanpa tagihan sah).
            // Praktik industri + ISO 9001 (8.7): pekerjaan tidak jadi → tidak
            // ada output konform yang ditagih → serah terima TANPA biaya.
            if ($statusBaru === 'diambil' && $statusLama === 'selesai' && $tiket->status_pembayaran !== 'lunas') {
                throw new \Exception('Unit tidak dapat diserahkan/diambil sebelum pembayaran lunas');
            }

            // [P0-AUDIT/BUG-2] Tutup kebocoran searah sebaliknya: dulu 'ditolak'
            // dikecualikan TOTAL dari guard, jadi tiket yang SUDAH pernah
            // 'selesai' (jurnal + piutang terposting) lalu di-override ke
            // 'ditolak'/'batal' bisa diserahkan DENGAN GRATIS — pendapatan
            // hilang. Kini tiket batal/ditolak yang sudah punya jurnal
            // terposting tetap terkunci tanpa lunas; hanya admin pemegang
            // `servis.override-status` dengan alasan (tercatat di AuditService
            // via logStatus) yang dapat melepas unit.
            if ($statusBaru === 'diambil'
                && in_array($statusLama, ['batal', 'ditolak'], true)
                && $tiket->status_pembayaran !== 'lunas'
                && $tiket->tanggal_selesai !== null) {
                $aktor = $user;
                $bolehAltRelease = $aktor
                    && $aktor->can('servis.override-status')
                    && ! blank($alasan);

                if (! $bolehAltRelease) {
                    throw new \Exception(
                        'Tiket ini sudah memiliki tagihan terposting (jurnal selesai). Lunasi tagihan atau lakukan override dengan alasan sebelum menyerahkan unit.'
                    );
                }
            }

            // [BH/ISO] Kontrol perubahan lingkup: tiket hanya boleh 'selesai' bila
            // semua perubahan (tambah/ubah/kurang part & jasa) di luar estimasi
            // yang disetujui sudah disetujui pelanggan. Regulator dapat override
            // dengan alasan (tercatat di log status).
            if ($statusBaru === 'selesai' && $tiket->perluPersetujuanUlang()) {
                $override = $user && $user->can('servis.override-status');

                if (! $override) {
                    throw new \Exception('Ada perubahan lingkup (part/jasa) di luar estimasi yang belum disetujui pelanggan. Minta pelanggan menyetujui via link tracking.');
                }

                $this->setujuiPerubahanLingkup($tiket, $alasan ?: 'Override regulator', 'regulator');
            }

            // [Komplain garansi] Perbaikan gratis hanya boleh 'selesai' setelah
            // disetujui regulator (four-eyes). Fail-closed.
            if ($statusBaru === 'selesai'
                && $tiket->komplain_gratis
                && ! $tiket->komplain_gratis_approved_at) {
                throw new \Exception('Perbaikan gratis garansi belum disetujui regulator. Minta persetujuan sebelum tiket diselesaikan.');
            }

            $tiket->update(['status' => $statusBaru]);
            $this->logStatus($tiket, $statusLama, $statusBaru, $user, $aksi, $alasan);

            match ($statusBaru) {
                'menunggu_approval' => $this->onMenungguApproval($tiket),
                'diterima' => $this->onDiterima($tiket),
                'dikerjakan' => $this->onDikerjakan($tiket),
                // [T-03] Pengembalian stok part saat tiket ditolak (belum ada
                // jurnal onSelesai) — lihat onDitolak().
                'ditolak' => $this->onDitolak($tiket),
                'batal' => $this->onBatal($tiket, $user, $alasan),
                'selesai' => $this->onSelesai($tiket),
                'diambil' => $this->onDiambil($tiket),
                default => null,
            };

            // [BH] Tiket yang sudah pernah selesai lalu dibatalkan/ditolak →
            // batalkan bagi hasil jasa yang sudah diakui (baris cair tidak disentuh;
            // pengembalian dana setelah cair tanggung jawab finance).
            if (in_array($statusBaru, ['batal', 'ditolak'], true) && $statusLama === 'selesai') {
                app(BagiHasilService::class)->reversal($tiket);
            }

            // [F-09] Tiket yang sudah pernah selesai (jurnal + komisi terposting)
            // lalu dibatalkan/ditolak — termasuk override dari 'diambil' — batalkan
            // baris komisi terkait agar tidak masuk payroll/approval dan dibayar
            // atas jasa yang batal. Baris 'cair' tidak disentuh (uang sudah keluar;
            // pengembalian dana tanggung jawab finance).
            if (in_array($statusBaru, ['batal', 'ditolak'], true) && $tiket->tanggal_selesai !== null) {
                $this->batalkanKomisiTiket($tiket, $alasan);
            }

            // [P1-5] Lepas klaim SN: saat transisi ke 'ditolak' (valid maupun
            // override), atau override mundur melewati 'disetujui' — tanpa ini SN
            // macet status 'servis' selamanya (tidak bisa dijual, tak terlihat di
            // 'tersedia'). lepasServis TIDAK meng-clear tautan riwayat
            // (tiket_servis_id & tiket_servis_item_id tetap utk trace garansi).
            if ($this->perluLepasSn($statusBaru, $aksi)) {
                app(NomorSeriService::class)->lepasServis((int) $tiket->id);
            }
        }, 3);

        // [F1-4] Catat log aktivitas servis berbasis Transaction-Centric + Dual-Indexing di metadata
        app(TransactionActivityLogService::class)->catatServis($tiket, $statusBaru);

        // Notifikasi ke pelanggan — SETELAH commit (jangan kirim bila rollback)
        $labelMap = [
            'diajukan_online' => 'Menunggu Konfirmasi',
            'diterima' => 'Unit Diterima di Cabang',
            'diagnosa' => 'Sedang Didiagnosa Teknisi',
            'menunggu_approval' => 'Menunggu Persetujuan Estimasi Biaya',
            'disetujui' => 'Estimasi Disetujui',
            'dikerjakan' => 'Sedang Diperbaiki',
            'qc' => 'Pemeriksaan Kualitas (QC)',
            'selesai' => 'Perbaikan Selesai (Siap Diambil)',
            'diambil' => 'Unit Telah Diserahkan',
            'ditolak' => 'Estimasi Ditolak',
            'batal' => 'Servis Dibatalkan',
        ];
        $labelStatus = $labelMap[$statusBaru] ?? $statusBaru;
        $trackingUrl = $tiket->token_approval ? url("/tracking/{$tiket->token_approval}") : '';
        $pesanNotif = "Unit {$tiket->jenis_hp} ({$tiket->no_tiket}): {$labelStatus}.";
        if ($trackingUrl) {
            $pesanNotif .= ' Pantau status perbaikan Anda di '.$trackingUrl;
        }

        $telepon = $tiket->telepon_pelanggan ?? $tiket->pelanggan?->telepon;
        if (filled($telepon)) {
            $this->notifService->kirim(
                'wa',
                $telepon,
                'Status Servis Diperbarui',
                '',
                [
                    'tiket_id' => $tiket->id,
                    'status' => $statusBaru,
                    'pelanggan_id' => $tiket->pelanggan_id,
                    'audience' => 'pelanggan',
                    'kategori' => 'servis',
                    'cabang_id' => $tiket->cabang_id,
                    'wa_template' => 'servis_status',
                    'wa_judul' => 'Status Servis Diperbarui',
                    'wa_vars' => [
                        'nama' => $tiket->nama_pelanggan ?: ($tiket->pelanggan?->nama ?? 'Pelanggan'),
                        'no_tiket' => $tiket->no_tiket,
                        'jenis_hp' => $tiket->jenis_hp,
                        'status' => $labelStatus,
                        'status_key' => $statusBaru,
                        'nama_cabang' => $tiket->cabang?->nama ?: 'Cabang',
                        'url_tracking' => $trackingUrl,
                    ],
                ]
            );
        } else {
            $pelangganId = $tiket->pelanggan_id ?? null;
            if ($pelangganId) {
                $this->notifService->kirim(
                    'inapp',
                    null,
                    'Status Servis Diperbarui',
                    $pesanNotif,
                    [
                        'tiket_id' => $tiket->id,
                        'status' => $statusBaru,
                        'pelanggan_id' => $pelangganId,
                        'action_url' => '/account',
                        'audience' => 'pelanggan',
                        'kategori' => 'servis',
                    ]
                );
            }
        }

        return $tiket;
    }

    /**
     * [SERVICE-05] Input estimasi biaya → status menunggu_approval.
     *
     * [T-07] Empat perbaikan (P0-7 + P2 "token di-regenerate"):
     *  1. `$statusLama` ditangkap SEBELUM `update()` — sebelumnya `logStatus()`
     *     menerima `$tiket->status` yang sudah 'menunggu_approval', sehingga
     *     timeline mencatat self-loop `menunggu_approval → menunggu_approval`
     *     dan status ASAL hilang permanen.
     *  2. Status + log + token dibungkus SATU `DB::transaction` dan transisi
     *     divalidasi lewat `ServisStateMachine` (tidak lagi bypass).
     *  3. Token approval TIDAK di-regenerate: hanya dibuat bila masih null
     *     (pola `onMenungguApproval`) supaya link yang sudah dibagikan ke
     *     pelanggan tidak mati saat estimasi diedit ulang.
     *  4. Notifikasi dikirim SETELAH commit (tidak terkirim bila rollback).
     */
    public function setEstimasi(TiketServis $tiket, float $biaya, string $alasan, User $user, array $items = [], ?int $batasWaktuMenit = null, ?bool $autoCancelOverdue = null, ?int $durasiGaransiCustom = null): TiketServis
    {
        $statusLama = $tiket->status;

        $validForEstimate = ['diagnosa', 'menunggu_approval', 'ditolak'];
        if (! in_array($statusLama, $validForEstimate, true)) {
            throw new \Exception("Hanya tiket berstatus 'diagnosa', 'menunggu_approval', atau 'ditolak' yang dapat diestimasi");
        }

        // [T-07] Transisi WAJIB sah menurut state machine (allowlist di atas
        // tetap jadi pesan ramah, bukan sumber kebenaran).
        if (! $this->transisiEstimasiValid($statusLama)) {
            throw new \Exception("Transisi dari '{$statusLama}' ke 'menunggu_approval' tidak valid");
        }

        DB::transaction(function () use ($tiket, $statusLama, &$biaya, $alasan, $user, $items, $batasWaktuMenit, $autoCancelOverdue, $durasiGaransiCustom) {
            if (! empty($items)) {
                TiketServisEstimasiItem::where('tiket_servis_id', $tiket->id)->delete();

                $totalDariItems = 0.0;
                $pricingService = app(PricingService::class);

                foreach ($items as $item) {
                    $tipe = $item['tipe'] ?? 'jasa';
                    $qty = isset($item['qty']) ? max(1, (int) $item['qty']) : 1;
                    $harga = isset($item['harga']) ? (float) $item['harga'] : null;
                    $namaItem = $item['nama_item'] ?? '';
                    $produkId = $item['produk_id'] ?? null;
                    $skuVariantId = $item['sku_variant_id'] ?? null;
                    $jenisServisId = $item['jenis_servis_id'] ?? null;

                    if ($tipe === 'part') {
                        $produk = $produkId ? Produk::find($produkId) : null;
                        $variant = $skuVariantId ? SkuVariant::find($skuVariantId) : null;

                        if (! $namaItem && $produk) {
                            $namaItem = $produk->nama;
                        }

                        if ($harga === null && $produk) {
                            $resolved = $this->resolveHargaPartDefault($produk, $tiket->pelanggan, $variant);
                            $harga = (float) ($resolved['harga'] ?? $produk->harga_jual_retail ?? $produk->harga_jual ?? 0);
                        }
                    } elseif ($tipe === 'jasa') {
                        $jenisServis = $jenisServisId ? JenisServis::find($jenisServisId) : null;

                        if (! $namaItem && $jenisServis) {
                            $namaItem = $jenisServis->nama;
                        }

                        if ($harga === null && $jenisServis) {
                            $harga = (float) ($jenisServis->biaya_jasa ?? 0);
                        }
                    }

                    $hargaFinal = max(0, (float) ($harga ?? 0));
                    $subtotal = $qty * $hargaFinal;
                    $totalDariItems += $subtotal;

                    TiketServisEstimasiItem::create([
                        'tiket_servis_id' => $tiket->id,
                        'tipe' => $tipe,
                        'jenis_servis_id' => $jenisServisId,
                        'produk_id' => $produkId,
                        'sku_variant_id' => $skuVariantId,
                        'nama_item' => $namaItem ?: ($tipe === 'part' ? 'Sparepart' : 'Jasa Servis'),
                        'qty' => $qty,
                        'harga' => $hargaFinal,
                        'subtotal' => $subtotal,
                    ]);
                }

                if ($biaya <= 0) {
                    $biaya = $totalDariItems;
                }
            }

            // Batas waktu pengerjaan: prioritas manual input saat estimasi -> master jenis_servis -> default tiket
            $batasWaktuFinal = $batasWaktuMenit;
            if ($batasWaktuFinal === null) {
                $batasWaktuFinal = $tiket->batas_waktu_menit ?: ($tiket->jenisServis?->batas_waktu_menit ?? 120);
            }

            $autoCancelFinal = $autoCancelOverdue !== null
                ? $autoCancelOverdue
                : ($tiket->auto_cancel_overdue ?: ($tiket->jenisServis?->auto_cancel_jika_overdue ?? false));

            $tiketUpdate = [
                'estimasi_biaya' => $biaya,
                'alasan_estimasi' => $alasan,
                'status' => 'menunggu_approval',
                'batas_waktu_menit' => $batasWaktuFinal,
                'auto_cancel_overdue' => $autoCancelFinal,
            ];

            if ($durasiGaransiCustom !== null) {
                $tiketUpdate['durasi_garansi_custom'] = $durasiGaransiCustom;
            }

            $tiket->update($tiketUpdate);

            // Token hanya bila belum ada — link yang sudah dibagikan tetap hidup.
            if (! $tiket->token_approval) {
                $tiket->update(['token_approval' => Str::random(64)]);
            }

            $aksiLog = $statusLama === 'menunggu_approval' ? 'edit_estimasi' : 'transisi';
            $this->logStatus($tiket, $statusLama, 'menunggu_approval', $user, $aksiLog, "Estimasi biaya: Rp {$biaya}");
        }, 3);

        // Notifikasi + link publik approval (SETELAH commit)
        $token = $tiket->token_approval;
        $linkApprove = url("/tracking/{$token}");
        $telepon = $tiket->telepon_pelanggan ?? $tiket->pelanggan?->telepon;
        $pesanEstimasi = "Estimasi biaya perbaikan unit {$tiket->jenis_hp} Anda adalah Rp ".number_format($biaya, 0, ',', '.').". Buka tautan untuk melihat rincian & menyetujui: {$linkApprove}";

        if (filled($telepon)) {
            $this->notifService->kirim(
                'wa',
                $telepon,
                'Estimasi Servis Perlu Approval',
                '',
                [
                    'tiket_id' => $tiket->id,
                    'token' => $token,
                    'pelanggan_id' => $tiket->pelanggan_id,
                    'audience' => 'pelanggan',
                    'kategori' => 'servis',
                    'cabang_id' => $tiket->cabang_id,
                    'wa_template' => 'servis_estimasi_approval',
                    'wa_judul' => 'Estimasi Servis Perlu Approval',
                    'wa_vars' => [
                        'nama' => $tiket->nama_pelanggan ?: ($tiket->pelanggan?->nama ?? 'Pelanggan'),
                        'no_tiket' => $tiket->no_tiket,
                        'jenis_hp' => $tiket->jenis_hp,
                        'biaya' => 'Rp '.number_format((float) $biaya, 0, ',', '.'),
                        'link_approve' => $linkApprove,
                        'batas_waktu' => $tiket->batas_waktu_menit ? 'Batas waktu persetujuan: '.$tiket->batas_waktu_menit.' menit.' : '',
                    ],
                ]
            );
        } else {
            $pelangganId = $tiket->pelanggan_id ?? null;
            if ($pelangganId) {
                $this->notifService->kirim(
                    'inapp',
                    null,
                    'Estimasi Servis Perlu Approval',
                    $pesanEstimasi,
                    [
                        'tiket_id' => $tiket->id,
                        'token' => $token,
                        'pelanggan_id' => $pelangganId,
                        'action_url' => '/account',
                        'audience' => 'pelanggan',
                        'kategori' => 'servis',
                    ]
                );
            }
        }

        return $tiket;
    }

    /**
     * [T-07] Apakah tiket berstatus ini boleh di-estimasi (menuju
     * 'menunggu_approval') menurut state machine?
     *
     * - 'diagnosa' → 'menunggu_approval': transisi forward langsung (valid).
     * - 'ditolak' → re-estimasi: state machine mewajibkan hop
     *   'ditolak → diagnosa' dulu, jadi kedua hop diperiksa (bukan bypass).
     */
    private function transisiEstimasiValid(string $statusLama): bool
    {
        if ($statusLama === 'menunggu_approval') {
            return true;
        }

        if (ServisStateMachine::dapatTransisi($statusLama, 'menunggu_approval')) {
            return true;
        }

        return $statusLama === 'ditolak'
            && ServisStateMachine::dapatTransisi('ditolak', 'diagnosa')
            && ServisStateMachine::dapatTransisi('diagnosa', 'menunggu_approval');
    }

    /**
     * Resolusi harga default part servis ke harga reseller/agen.
     */
    public function resolveHargaPartDefault(Produk $produk, ?Pelanggan $pelanggan = null, ?SkuVariant $variant = null): array
    {
        // 1. Jika pelanggan ada, gunakan resolusi harga sesuai profil pelanggan (retail / member / reseller / agen)
        if ($pelanggan) {
            return app(PricingService::class)->resolve($produk, $pelanggan, $variant);
        }

        // 2. Default part servis tanpa pelanggan spesifik: utamakan tier reseller (jika dikonfigurasi)
        $hargaDasar = $variant && $variant->harga_jual_retail !== null
            ? (float) $variant->harga_jual_retail
            : (float) ($produk->harga_jual_retail ?? $produk->harga_jual ?? 0);

        $query = HargaTier::where('produk_id', $produk->id);
        if ($variant && $variant->id) {
            $query->where(function ($q) use ($variant) {
                $q->whereNull('sku_variant_id')->orWhere('sku_variant_id', $variant->id);
            });
        }
        $rows = $query->get();

        $resellerTier = $rows->first(fn ($r) => $r->tipe_konsumen === 'reseller' || $r->is_reseller === true);
        if ($resellerTier) {
            if ($resellerTier->nominal_tetap !== null && (float) $resellerTier->nominal_tetap > 0) {
                return [
                    'harga' => (float) $resellerTier->nominal_tetap,
                    'harga_dasar' => $hargaDasar,
                    'diskon_nominal' => max(0, $hargaDasar - (float) $resellerTier->nominal_tetap),
                    'alasan' => 'Harga Default Part Servis (Reseller)',
                    'tier' => 'Reseller',
                ];
            }
            if ($resellerTier->persen_diskon !== null && (float) $resellerTier->persen_diskon > 0) {
                $diskon = round(($hargaDasar * (float) $resellerTier->persen_diskon) / 100, 2);

                return [
                    'harga' => max(0, $hargaDasar - $diskon),
                    'harga_dasar' => $hargaDasar,
                    'diskon_nominal' => $diskon,
                    'alasan' => "Diskon Reseller {$resellerTier->persen_diskon}%",
                    'tier' => 'Reseller',
                ];
            }
            if ($resellerTier->harga !== null && (float) $resellerTier->harga > 0) {
                return [
                    'harga' => (float) $resellerTier->harga,
                    'harga_dasar' => $hargaDasar,
                    'diskon_nominal' => max(0, $hargaDasar - (float) $resellerTier->harga),
                    'alasan' => 'Harga Khusus Reseller',
                    'tier' => 'Reseller',
                ];
            }
        }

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
     * [SERVICE-06] Publik approve/reject (token auth).
     */
    public function approveByToken(string $token, string $action, string $alasan = ''): TiketServis
    {
        $tiket = TiketServis::where('token_approval', $token)->firstOrFail();

        if ($tiket->status !== 'menunggu_approval') {
            throw new \Exception('Tiket tidak dalam status menunggu approval');
        }

        if (! in_array($action, ['approve', 'reject'], true)) {
            throw new \InvalidArgumentException("Action approval tidak valid: '{$action}'. Hanya 'approve' atau 'reject' yang diizinkan.");
        }

        if ($action === 'approve') {
            return $this->updateStatus($tiket, 'disetujui', null, $alasan);
        }

        return $this->updateStatus($tiket, 'ditolak', null, $alasan ?: 'Estimasi ditolak oleh pelanggan');
    }

    /**
     * Input sparepart terpakai → kurangi stok + catat log (jalur LEGACY).
     *
     * [T-08] Guard status dipersempit ke ['disetujui','dikerjakan'] — 'diagnosa'
     * DIHAPUS karena potong stok sebelum pelanggan menyetujui estimasi
     * (P0-8). Jalur form pekerjaan (T-17) tetap menerima 'qc' seperti sedia.
     *
     * [T-08] Produk `sn=true` DITOLAK di jalur ini: jalur legacy tidak pernah
     * klaim SN, jadi unit ber-SN bisa terjual ulang. Pesan mengarahkan teknisi
     * ke form pekerjaan (satu-satunya jalur yang mengklaim SN).
     *
     * [T-05] Anti dobel potong stok dua arah: jalur legacy hanya boleh dipakai
     * bila belum ada item part AKTIF via form pekerjaan (`dibatalkan_at` null).
     *
     * [T-06] `gudang_id` WAJIB-branch: gudang harus milik cabang tiket, bukan
     * sekadar `exists` — kalau tidak, stok cabang B terpotong sementara jurnal
     * masuk cabang A.
     */
    public function inputSparepart(TiketServis $tiket, array $items, int $gudangId, User $user): array
    {
        // [P0-2] Tiket yang SUDAH pernah selesai tidak boleh/item baru. Kalau
        // diizinkan, item masuk tapi jurnal `onSelesai` sudah terlanjur
        // ter-post → pendapatan + HPP hilang (silent unjournaled revenue) dan
        // stok terpotong tanpa jurnal. Dicek sebelum guard status karena
        // override mundur (selesai → dikerjakan) membuat status check lolos.
        if ($tiket->tanggal_selesai !== null) {
            throw new \Exception('Tidak dapat menambah item pada tiket yang sudah pernah diselesaikan');
        }

        if (! in_array($tiket->status, ['disetujui', 'dikerjakan', 'qc'], true)) {
            throw new \Exception('Input sparepart hanya dapat dilakukan saat status disetujui atau dikerjakan (termasuk qc)');
        }

        // [T-17/T-05] Anti dobel potong stok: jalur legacy hanya boleh dipakai bila
        // belum ada item part AKTIF via form pekerjaan (TiketServisItem). Bila
        // sudah — tolak. Baris yang sudah dibatalkan (reversal) tidak dihitung.
        if (TiketServisItem::where('tiket_servis_id', $tiket->id)
            ->where('tipe', 'part')
            ->whereNull('dibatalkan_at')
            ->exists()) {
            throw new \Exception('Item sudah dicatat via form pekerjaan');
        }

        // [T-06] Gudang harus di cabang yang sama dengan tiket
        $this->validasiGudangCabang($gudangId, (int) $tiket->cabang_id);

        $created = [];

        DB::transaction(function () use ($tiket, $items, $gudangId, $user, &$created) {
            foreach ($items as $item) {
                $produk = Produk::findOrFail($item['produk_id']);
                $qty = (int) $item['jumlah'];

                // [T-08] Jalur legacy tidak mengklaim SN — tolak produk ber-SN
                // agar unit tidak pernah terjual dua kali.
                if ($produk->sn) {
                    throw new \Exception('Produk bernomor seri harus diinput lewat form pekerjaan');
                }

                // [B-03/P1-3] Deduksi via StokDeductionService — kriteria resolusi baris
                // stok sama dgn jalur lain (varian eksak / fallback kanonik tanpa varian),
                // dilengkapi lockForUpdate + StokLog + StockMutationLog (sinkron channel).
                try {
                    app(StokDeductionService::class)->kurangi(
                        produkId: $produk->id,
                        skuVariantId: $item['sku_variant_id'] ?? null,
                        gudangId: $gudangId,
                        qty: $qty,
                        jenis: 'servis',
                        referensiTipe: TiketServis::class,
                        referensiId: $tiket->id,
                        userId: $user->id,
                        catatan: "Servis {$tiket->no_tiket} — sparepart terpakai",
                    );
                } catch (\Exception $e) {
                    // Pesan lama dipertahankan (format yg dikenali teknisi/UI)
                    if (preg_match('/tersedia: (\d+)/', $e->getMessage(), $m)) {
                        throw new \Exception("Stok sparepart {$produk->nama} tidak mencukupi (tersedia: {$m[1]})");
                    }

                    throw $e;
                }

                $sparepart = ServisSparepart::create([
                    'tiket_servis_id' => $tiket->id,
                    'produk_id' => $produk->id,
                    'sku_variant_id' => $item['sku_variant_id'] ?? null,
                    'gudang_id' => $gudangId,
                    'jumlah' => $qty,
                    'harga_satuan' => $item['harga_satuan'] ?? (float) $produk->harga_jual_retail,
                    'hpp' => (float) $produk->harga_beli,
                ]);

                $created[] = $sparepart;
            }
        });

        $this->tandaiPerubahanLingkup($tiket->fresh());

        return $created;
    }

    /**
     * [T-17] Input pekerjaan teknisi — split part & jasa via TiketServisItem.
     * Baris tipe=jasa: tidak menyentuh stok. Baris tipe=part: kurangi StokItem 1x + StokLog.
     *
     * @param  array  $items  [['tipe'=>'part|jasa','produk_id'=>?,'sku_variant_id'=>?,'nama_item'=>string,'qty'=>int,'harga'=>float,'gudang_id'=>(wajib utk part)], ...]
     */
    public function inputPekerjaan(TiketServis $tiket, array $items, User $user): array
    {
        // [P0-2] Tiket yang SUDAH pernah selesai tidak boleh/item baru (lihat
        // catatan lengkap di inputSparepart()).
        if ($tiket->tanggal_selesai !== null) {
            throw new \Exception('Tidak dapat menambah item pada tiket yang sudah pernah diselesaikan');
        }

        if (! in_array($tiket->status, ['disetujui', 'dikerjakan', 'qc'], true)) {
            throw new \Exception('Input pekerjaan hanya saat status disetujui / dikerjakan / qc');
        }

        // [T-05/P1-3] Anti dobel potong stok SIMETRIS, tapi hanya berlaku bila
        // payload benar-benar berisi baris tipe 'part':
        //  - payload punya baris 'part' DAN sudah ada sparepart legacy AKTIF → tolak
        //    (kedua jalur bisa memotong stok produk yang sama dua kali).
        //  - payload HANYA baris 'jasa' → IZINKAN. Baris jasa tidak menyentuh
        //    stok, jadi tidak ada risiko potong dobel; menolak payload jasa
        //    membuat teknisi tidak bisa sama sekali mencatat jasa pada tiket
        //    yang kebetulan punya sparepart legacy.
        $payloadAdaPart = collect($items)->contains(
            fn ($item) => ($item['tipe'] ?? 'jasa') === 'part'
        );

        if ($payloadAdaPart && ServisSparepart::where('tiket_servis_id', $tiket->id)
            ->whereNull('dibatalkan_at')
            ->exists()) {
            throw new \Exception('Item part sudah dicatat lewat form sparepart. Untuk menambah jasa, kirim baris tipe jasa saja.');
        }

        $created = [];

        DB::transaction(function () use ($tiket, $items, $user, &$created) {
            foreach ($items as $item) {
                $tipe = $item['tipe'] ?? 'jasa';
                $namaItem = $item['nama_item'];
                $qty = (int) ($item['qty'] ?? 1);
                $harga = (float) ($item['harga'] ?? 0);
                $produk = null;

                if ($tipe === 'part') {
                    $produkId = $item['produk_id'] ?? null;
                    if (! $produkId) {
                        throw new \Exception("Item part '{$namaItem}' wajib pilih produk");
                    }
                    $produk = Produk::findOrFail($produkId);
                    $gudangId = $item['gudang_id'] ?? null;
                    if (! $gudangId) {
                        throw new \Exception("Part '{$namaItem}' wajib pilih gudang");
                    }

                    // [T-06] Gudang wajib di cabang yang sama dengan tiket
                    $this->validasiGudangCabang((int) $gudangId, (int) $tiket->cabang_id);

                    // Deduct stok 1x (fee guard: lockForUpdate di StokDeductionService reklarasi)
                    $this->kurangiStokServis($produk->id, $item['sku_variant_id'] ?? null, (int) $gudangId, $qty, $tiket, $user);
                }

                $tiketItem = TiketServisItem::create([
                    'tiket_servis_id' => $tiket->id,
                    'tipe' => $tipe,
                    'produk_id' => $tipe === 'part' ? ($item['produk_id'] ?? null) : null,
                    'sku_variant_id' => $tipe === 'part' ? ($item['sku_variant_id'] ?? null) : null,
                    'nama_item' => $namaItem,
                    'qty' => $qty,
                    'harga' => $harga,
                    'hpp' => $tipe === 'part' && ($item['produk_id'] ?? null)
                        ? (float) (Produk::find($item['produk_id'])?->harga_beli ?? 0)
                        : 0,
                ]);

                // [F2-3] Produk sn=true → SN wajib: validasi (jumlah == qty, tersedia,
                // cabang aktif) + klaim status 'servis' + tautan tiket & item.
                // Throw → rollback seluruh pekerjaan (stok & item ikut batal).
                if ($tipe === 'part' && $produk?->sn) {
                    app(NomorSeriService::class)->klaimServis(
                        array_values($item['sn'] ?? []),
                        (int) $produk->id,
                        (int) $tiket->cabang_id,
                        $qty,
                        (int) $tiket->id,
                        (int) $tiketItem->id
                    );
                }

                $created[] = $tiketItem;
            }
        });

        $this->tandaiPerubahanLingkup($tiket->fresh());

        return $created;
    }

    /**
     * Membatalkan item pekerjaan (part / jasa) yang sudah dicatat pada tiket aktif.
     * Jika item bertipe part: stok dikembalikan ke gudang asal dan status klaim SN dipulihkan.
     */
    public function batalkanItemPekerjaan(TiketServis $tiket, TiketServisItem $item, User $user, string $alasan = ''): void
    {
        if ($tiket->tanggal_selesai !== null) {
            throw new \Exception('Tidak dapat membatalkan item pada tiket yang sudah diselesaikan');
        }

        if (! in_array($tiket->status, ['disetujui', 'dikerjakan', 'qc'], true)) {
            throw new \Exception('Pembatalan item hanya dapat dilakukan pada status disetujui, dikerjakan, atau qc');
        }

        if ((int) $item->tiket_servis_id !== (int) $tiket->id) {
            throw new \Exception('Item bukan milik tiket servis ini');
        }

        if ($item->dibatalkan_at !== null) {
            throw new \Exception('Item sudah pernah dibatalkan');
        }

        DB::transaction(function () use ($tiket, $item, $user, $alasan) {
            if ($item->tipe === 'part' && $item->produk_id) {
                // Lepas klaim SN jika ada
                NomorSeri::where('tiket_servis_item_id', $item->id)
                    ->update([
                        'status' => NomorSeri::STATUS_TERSEDIA,
                        'tiket_servis_id' => null,
                        'tiket_servis_item_id' => null,
                    ]);

                // Kembalikan stok berdasarkan dediksi StokLog
                foreach ($this->dediksiPartDariStokLog($tiket, $item) as $d) {
                    app(StokDeductionService::class)->kembalikan(
                        produkId: (int) $item->produk_id,
                        skuVariantId: $d['sku_variant_id'],
                        gudangId: (int) $d['gudang_id'],
                        qty: (int) $d['qty'],
                        jenis: 'servis',
                        referensiTipe: TiketServis::class,
                        referensiId: $tiket->id,
                        userId: $user->id,
                        catatan: "Servis {$tiket->no_tiket} — batal item part {$item->nama_item}".($alasan ? " ({$alasan})" : ''),
                    );
                }
            }

            TiketServisItem::where('id', $item->id)->update([
                'dibatalkan_at' => now(),
                'alasan_batal' => $alasan ?: 'Dibatalkan oleh staf',
                'dibatalkan_by' => $user->id,
            ]);

            $this->logStatus(
                $tiket,
                $tiket->status,
                $tiket->status,
                $user,
                'batal_item',
                "Batal item [{$item->tipe}] {$item->nama_item}".($alasan ? " — Alasan: {$alasan}" : '')
            );
        });

        // [BH/ISO] Pembatalan item juga perubahan lingkup — evaluasi ulang.
        $this->tandaiPerubahanLingkup($tiket->fresh());
    }

    /**
     * [BH/ISO] Kontrol perubahan lingkup — catat & notifikasi bila ada
     * tambah/ubah/kurang di luar estimasi yang disetujui.
     */
    private function tandaiPerubahanLingkup(TiketServis $tiket): void
    {
        $hash = $tiket->hashPerubahanLingkup();

        if ($hash === null) {
            if ($tiket->revisi_lingkup_diajukan_hash !== null || $tiket->revisi_lingkup_pending) {
                $tiket->update([
                    'revisi_lingkup_diajukan_hash' => null,
                    'revisi_lingkup_pending' => false,
                ]);
            }

            return;
        }

        if ($hash === $tiket->revisi_lingkup_diajukan_hash) {
            return; // isi yang sama sudah dinotifikasi
        }

        $tiket->update([
            'revisi_lingkup_diajukan_hash' => $hash,
            'revisi_lingkup_diajukan_at' => now(),
            'revisi_lingkup_snapshot' => json_encode($tiket->getPerubahanLingkup()),
            'revisi_lingkup_pending' => true,
        ]);

        $telepon = $tiket->telepon_pelanggan ?? $tiket->pelanggan?->telepon;
        if (filled($telepon) && $tiket->token_approval) {
            $link = url("/tracking/{$tiket->token_approval}");
            $this->notifService->kirim(
                'wa',
                $telepon,
                'Perubahan Lingkup Servis',
                '',
                [
                    'tiket_id' => $tiket->id,
                    'token' => $tiket->token_approval,
                    'pelanggan_id' => $tiket->pelanggan_id,
                    'audience' => 'pelanggan',
                    'kategori' => 'servis',
                    'cabang_id' => $tiket->cabang_id,
                    'wa_template' => 'servis_perubahan_lingkup',
                    'wa_judul' => 'Perubahan Lingkup Servis',
                    'wa_vars' => [
                        'nama' => $tiket->nama_pelanggan ?: ($tiket->pelanggan?->nama ?? 'Pelanggan'),
                        'no_tiket' => $tiket->no_tiket,
                        'jenis_hp' => $tiket->jenis_hp,
                        'link' => $link,
                    ],
                ]
            );
        }
    }

    /**
     * Evaluasi ulang & catat flag perubahan lingkup tiket.
     * Dipakai jalur servis (input/batalkan item), pengujian, dan backfill.
     */
    public function refreshPerubahanLingkup(TiketServis $tiket): void
    {
        $this->tandaiPerubahanLingkup($tiket->fresh());
    }

    /**
     * Tandai perubahan lingkup sebagai disetujui (pelanggan via token, atau
     * override regulator dengan alasan). Hash mengikat persetujuan pada isi.
     */
    public function setujuiPerubahanLingkup(TiketServis $tiket, ?string $alasan = null, string $sumber = 'pelanggan'): void
    {
        $tiket->update([
            'revisi_lingkup_hash' => $tiket->hashPerubahanLingkup(),
            'revisi_lingkup_disetujui_at' => now(),
            'revisi_lingkup_snapshot' => json_encode($tiket->getPerubahanLingkup()),
            'revisi_lingkup_pending' => false,
        ]);

        $this->logStatus(
            $tiket,
            $tiket->status,
            $tiket->status,
            null,
            'perubahan_lingkup',
            'Perubahan lingkup disetujui'.($sumber ? " ({$sumber})" : '').($alasan ? ": {$alasan}" : '')
        );
    }

    /**
     * Kirim ulang link persetujuan perubahan lingkup ke pelanggan (WA).
     * Dipakai regulator/staf untuk tiket yang tertahan menunggu persetujuan.
     */
    public function kirimUlangPersetujuan(TiketServis $tiket): bool
    {
        if (! $tiket->perluPersetujuanUlang()) {
            return false;
        }

        $telepon = $tiket->telepon_pelanggan ?? $tiket->pelanggan?->telepon;
        if (! filled($telepon) || ! $tiket->token_approval) {
            return false;
        }

        $link = url("/tracking/{$tiket->token_approval}");
        $this->notifService->kirim(
            'wa',
            $telepon,
            'Persetujuan Perubahan Lingkup Servis',
            '',
            [
                'tiket_id' => $tiket->id,
                'token' => $tiket->token_approval,
                'pelanggan_id' => $tiket->pelanggan_id,
                'audience' => 'pelanggan',
                'kategori' => 'servis',
                'cabang_id' => $tiket->cabang_id,
                'wa_template' => 'servis_persetujuan_diulang',
                'wa_judul' => 'Persetujuan Perubahan Lingkup Servis',
                'wa_vars' => [
                    'nama' => $tiket->nama_pelanggan ?: ($tiket->pelanggan?->nama ?? 'Pelanggan'),
                    'no_tiket' => $tiket->no_tiket,
                    'link' => $link,
                ],
            ]
        );

        $tiket->update([
            'revisi_lingkup_diajukan_at' => now(),
            'revisi_lingkup_diajukan_hash' => $tiket->hashPerubahanLingkup(),
        ]);

        return true;
    }

    /**
     * Publik: pelanggan menyetujui perubahan lingkup via token tracking.
     */
    public function approvePerubahanLingkupByToken(string $token, string $alasan = ''): TiketServis
    {
        $tiket = TiketServis::where('token_approval', $token)->firstOrFail();

        if (! $tiket->perluPersetujuanUlang()) {
            throw new \Exception('Tidak ada perubahan lingkup yang menunggu persetujuan.');
        }

        $this->setujuiPerubahanLingkup($tiket, $alasan ?: 'Disetujui pelanggan via web tracking');

        return $tiket->fresh();
    }

    /**
     * [BH/ISO] Part estimasi yang dipakai memotong stok dari gudang default
     * cabang. Gagal stok TIDAK memblokir selesai — dicatat & diaudit agar
     * regulator/finance menindaklanjuti penyesuaian.
     */
    private function prosesStokEstimasi(TiketServis $tiket): void
    {
        $items = $tiket->getItemEstimasiPerluStok();

        if ($items === []) {
            if (! $tiket->stok_estimasi_diproses) {
                $tiket->update(['stok_estimasi_diproses' => true, 'stok_estimasi_catatan' => null]);
            }

            return;
        }

        $gudang = Gudang::where('cabang_id', $tiket->cabang_id)
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderByRaw("CASE WHEN LOWER(nama) LIKE '%toko%' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->first();

        $gagal = [];

        foreach ($items as $item) {
            if (! $gudang) {
                $gagal[] = $item['nama'].': gudang tidak ditemukan';

                continue;
            }

            try {
                app(StokDeductionService::class)->kurangi(
                    produkId: (int) $item['produk_id'],
                    skuVariantId: $item['sku_variant_id'] ?: null,
                    gudangId: (int) $gudang->id,
                    qty: (int) $item['qty'],
                    jenis: 'servis',
                    referensiTipe: TiketServis::class,
                    referensiId: $tiket->id,
                    userId: auth()->id(),
                    catatan: "Servis {$tiket->no_tiket} — part estimasi {$item['nama']}",
                );
            } catch (\Throwable $e) {
                $gagal[] = $item['nama'].': '.$e->getMessage();
            }
        }

        $catatan = $gagal ? implode('; ', $gagal) : null;

        $tiket->update([
            'stok_estimasi_diproses' => true,
            'stok_estimasi_catatan' => $catatan,
        ]);

        if ($catatan) {
            Log::warning("Stok part estimasi gagal dipotong untuk tiket {$tiket->no_tiket}: {$catatan}");
            app(AuditService::class)->catat(
                'TiketServis',
                'stok_estimasi_gagal',
                $tiket->id,
                "Pemotongan stok part estimasi gagal: {$catatan}"
            );
        }
    }

    /**
     * [T-06] Validasi gudang WAJIB berada di cabang yang sama dengan tiket.
     *
     * Sebelum T-06 validasi controller hanya `exists:gudang,id`, jadi part bisa
     * dipotong dari gudang cabang lain sementara jurnal servis masuk ke cabang
     * tiket (stok cabang B berkurang, pembukuan cabang A). Pesan Indonesia.
     */
    private function validasiGudangCabang(int $gudangId, int $cabangIdTiket): void
    {
        $gudang = Gudang::find($gudangId);

        if (! $gudang) {
            throw new \Exception('Gudang tidak ditemukan');
        }

        if ((int) $gudang->cabang_id !== (int) $cabangIdTiket) {
            throw new \Exception('Gudang harus berada di cabang yang sama dengan tiket');
        }
    }

    private function kurangiStokServis(int $produkId, ?int $variantId, int $gudangId, int $qty, TiketServis $tiket, User $user): void
    {
        // [B-03/P1-3] Delegasi ke StokDeductionService — lockForUpdate, kriteria
        // resolusi baris stok konsisten dgn praseleksi, StokLog + StockMutationLog.
        try {
            app(StokDeductionService::class)->kurangi(
                produkId: $produkId,
                skuVariantId: $variantId,
                gudangId: $gudangId,
                qty: $qty,
                jenis: 'servis',
                referensiTipe: TiketServis::class,
                referensiId: $tiket->id,
                userId: $user->id,
                catatan: "Servis {$tiket->no_tiket} — item part",
            );
        } catch (\Exception $e) {
            if (preg_match('/tersedia: (\d+)/', $e->getMessage(), $m)) {
                throw new \Exception("Stok sparepart tidak mencukupi di gudang terpilih (tersedia: {$m[1]})");
            }

            throw $e;
        }
    }

    /**
     * [T-12] Pelunasan pembayaran servis.
     */
    public function bayar(TiketServis $tiket, string $metodePembayaran, User $user, ?string $catatan = null, ?array $splitDetail = null, ?int $transaksiId = null, ?float $jumlahBayar = null, ?string $voucherKodePromo = null): TiketServis
    {
        return DB::transaction(function () use ($tiket, $metodePembayaran, $user, $catatan, $splitDetail, $transaksiId, $jumlahBayar, $voucherKodePromo) {
            $tiket = TiketServis::whereKey($tiket->id)->lockForUpdate()->firstOrFail();

            if (! in_array($tiket->status, ['selesai', 'diambil'], true)) {
                throw new \Exception("Pembayaran hanya dapat dilakukan untuk servis berstatus 'selesai' atau 'diambil'");
            }

            if ($tiket->status_pembayaran === 'lunas') {
                throw new \Exception('Tiket servis sudah lunas');
            }

            // [Komplain garansi] Perbaikan gratis: lunas otomatis saat selesai
            // setelah persetujuan regulator — tidak ada tagihan yang bisa dibayar.
            if ($tiket->komplain_gratis) {
                if (! $tiket->komplain_gratis_approved_at) {
                    throw new \Exception('Perbaikan gratis garansi belum disetujui regulator.');
                }

                throw new \Exception('Tiket komplain garansi gratis sudah lunas otomatis (tanpa tagihan).');
            }

            // [Goodwill] Pengajuan yang belum disetujui regulator memblokir
            // penagihan (approval di muka, bukan diskon diam-diam).
            if (($tiket->goodwill_amount ?? 0) > 0 && ! $tiket->goodwill_approved_at) {
                throw new \Exception('Goodwill belum disetujui regulator — tiket tidak dapat ditagih.');
            }

            // [BH/ISO] Perubahan lingkup yang belum disetujui pelanggan memblokir
            // penagihan — fail-closed (pertahanan kedua setelah guard 'selesai').
            if ($tiket->perluPersetujuanUlang()) {
                throw new \Exception('Perubahan lingkup (part/jasa) belum disetujui pelanggan — tiket tidak dapat ditagih.');
            }

            // [penagihan] SATU sumber: rincian item efektif (estimasi + pekerjaan),
            // dikurangi goodwill yang sudah disetujui regulator, ditambah PPN
            // keluaran bila cabang PKP [F-20].
            $totalTagihan = $this->getTotalTagihanBersih($tiket);

            // [B-3] Pelunasan hanya mem-post SISA tagihan: cicilan yang sudah
            // masuk lewat subledger piutang (mis. via modul Akunting) tidak
            // boleh dihitung ulang — GL 120-01 bisa negatif & subledger macet
            // 'sebagian' padahal buku besar sudah nol.
            $piutang = ($tiket->pelanggan_id && Schema::hasTable('piutang')) ? $this->piutangServis($tiket) : null;
            $sudahDibayar = $piutang ? round((float) $piutang->jumlah_dibayar, 2) : 0.0;
            $sisaTagihan = round(max(0.0, $totalTagihan - $sudahDibayar - (float) ($tiket->diskon_voucher_promo ?? 0)), 2);

            if ($voucherKodePromo !== null && trim($voucherKodePromo) !== '' && ! $tiket->promo_voucher_code_id) {
                $redemption = app(VoucherService::class)->claimImmediate($voucherKodePromo, [
                    'kanal' => 'servis',
                    'tiket_servis_id' => $tiket->id,
                    'cabang_id' => $tiket->cabang_id,
                    'pelanggan_id' => $tiket->pelanggan_id,
                    'klaim_nama' => $tiket->nama_pelanggan,
                    'klaim_telepon' => $tiket->telepon_pelanggan,
                    'kasir_id' => $user->id,
                    'subtotal' => $sisaTagihan,
                ]);

                $tiket->update([
                    'promo_voucher_code_id' => $redemption->voucher_code_id,
                    'promo_voucher_kode' => $redemption->kode_dipakai,
                    'diskon_voucher_promo' => $redemption->nilai_diskon,
                ]);

                $sisaTagihan = round(max(0.0, $sisaTagihan - (float) $redemption->nilai_diskon), 2);
            }

            // [fail-closed] Bila pemanggil menyertakan uang yang benar-benar
            // diterima (POS/API), nominal itu WAJIB sama dengan sisa tagihan —
            // mencegah kas bertambah tanpa sesuaian piutang/jurnal.
            if ($jumlahBayar !== null && abs(((float) $jumlahBayar) - $sisaTagihan) > 0.01) {
                throw new \Exception(
                    'Jumlah pembayaran (Rp '.number_format((float) $jumlahBayar, 0, ',', '.').') tidak sesuai sisa tagihan (Rp '.number_format($sisaTagihan, 0, ',', '.').'; sudah dibayar Rp '.number_format($sudahDibayar, 0, ',', '.').').'
                );
            }

            $noJurnal = null;
            if ($sisaTagihan > 0) {
                $jurnalService = app(JurnalService::class);
                $noJurnal = $jurnalService->generateNoJurnal('servis-bayar', $tiket->cabang_id);

                $debitLines = [];
                if ($metodePembayaran === 'tunai') {
                    $debitLines[] = ['akun_kode' => '110-04', 'debit' => $sisaTagihan, 'kredit' => 0]; // Kas Laci
                } elseif ($metodePembayaran === 'split' && $splitDetail) {
                    $nonTunai = (float) ($splitDetail['non_tunai'] ?? 0);
                    $porsiBank = min((float) $sisaTagihan, $nonTunai);
                    $porsiKas = max(0.0, (float) $sisaTagihan - $porsiBank);

                    if ($porsiKas > 0) {
                        $debitLines[] = ['akun_kode' => '110-04', 'debit' => $porsiKas, 'kredit' => 0];
                    }
                    if ($porsiBank > 0) {
                        $debitLines[] = ['akun_kode' => '110-02', 'debit' => $porsiBank, 'kredit' => 0];
                    }
                } else {
                    // transfer, qris, kartu, online
                    $debitLines[] = ['akun_kode' => '110-02', 'debit' => $sisaTagihan, 'kredit' => 0]; // Bank
                }

                $lines = array_merge($debitLines, [
                    ['akun_kode' => '120-01', 'debit' => 0, 'kredit' => $sisaTagihan], // Piutang Usaha turun sebesar sisa
                ]);

                $deskripsiJurnal = "Pelunasan servis {$tiket->no_tiket} ({$metodePembayaran})";
                if ($transaksiId) {
                    $trx = Transaksi::find($transaksiId);
                    if ($trx) {
                        $deskripsiJurnal .= " [{$trx->no_transaksi}]";
                    }
                }

                $jurnalService->post(
                    noJurnal: $noJurnal,
                    tanggal: now(),
                    sumber: 'servis',
                    lines: $lines,
                    deskripsi: $deskripsiJurnal,
                    cabangId: $tiket->cabang_id,
                    userId: $user->id,
                    referensiTipe: TiketServis::class,
                    referensiId: $tiket->id,
                    idempotencyKey: 'servis-bayar:'.$tiket->id,
                );
            }

            // [SUBLEDGER-SYNC/B-3] Sinkronkan piutang untuk status APA PUN yang
            // masih terbuka (belum_lunas maupun sebagian — cicilan via Akunting
            // dulu tidak tersentuh sehingga macet 'sebagian' selamanya). Sisa
            // dilunasi → jumlah_dibayar penuh → lunas. Idempoten bila sudah lunas.
            if ($piutang && in_array($piutang->status, ['belum_lunas', 'sebagian'], true)) {
                $dibayarBaru = round($sudahDibayar + $sisaTagihan, 2);
                $piutang->update([
                    'jumlah_dibayar' => $dibayarBaru,
                    'status' => $dibayarBaru >= (float) $piutang->jumlah - 0.001 ? 'lunas' : 'sebagian',
                    'transaksi_id' => $transaksiId ?? $piutang->transaksi_id,
                ]);
            }

            $tiket->update([
                'status_pembayaran' => 'lunas',
                'tanggal_bayar' => now(),
                'metode_pembayaran' => $metodePembayaran,
                'no_jurnal_bayar' => $noJurnal,
                'transaksi_id' => $transaksiId ?? $tiket->transaksi_id,
            ]);

            if ($metodePembayaran === 'split' && $splitDetail) {
                $tunaiNominal = (float) ($splitDetail['tunai'] ?? 0);
                $nonTunaiNominal = (float) ($splitDetail['non_tunai'] ?? 0);
                $metodeNon = strtoupper(str_replace('_', ' ', (string) ($splitDetail['metode_non_tunai'] ?? 'Non-Tunai')));
                $pesanLog = sprintf(
                    'Pelunasan servis (Split - Tunai: Rp %s, %s: Rp %s): Rp %s',
                    number_format($tunaiNominal, 0, ',', '.'),
                    $metodeNon,
                    number_format($nonTunaiNominal, 0, ',', '.'),
                    number_format($sisaTagihan, 0, ',', '.')
                );
            } else {
                $pesanLog = 'Pelunasan servis ('.strtoupper($metodePembayaran).'): Rp '.number_format($sisaTagihan, 0, ',', '.');
            }
            if ($sudahDibayar > 0) {
                $pesanLog .= ' (sisa setelah pembayaran sebelumnya Rp '.number_format($sudahDibayar, 0, ',', '.').')';
            }
            if ($catatan) {
                $pesanLog .= " - {$catatan}";
            }

            $this->logStatus($tiket, $tiket->status, $tiket->status, $user, 'pembayaran', $pesanLog);

            // Integrasi CRM: catat belanja & poin pelanggan
            if ($tiket->pelanggan_id) {
                app(PelangganService::class)->tambahBelanjaDanPoin($tiket->pelanggan_id, (float) $totalTagihan);
            }

            return $tiket;
        }, 3);
    }

    /**
     * [P1-3/T-03] Subledger AR one-row-per-invoice resolution.
     *
     * Urutan pencarian:
     * 1. Referensi eksak `referensi_tipe + referensi_id` (sumber kebenaran;
     *    dibuat oleh onSelesai sejak migrasi T-03).
     * 2. Fallback `keterangan LIKE` HANYA untuk row legacy yang belum
     *    ter-backfill oleh migrasi — scope cabang tetap dipertahankan.
     */
    private function piutangServis(TiketServis $tiket): ?Piutang
    {
        $exact = Piutang::where('referensi_tipe', TiketServis::class)
            ->where('referensi_id', $tiket->id)
            ->first();

        if ($exact) {
            return $exact;
        }

        return Piutang::where('keterangan', 'like', "%{$tiket->no_tiket}%")
            ->where('cabang_id', $tiket->cabang_id)
            ->first();
    }

    /**
     * Catat progress pengerjaan tiket oleh teknisi (dengan opsi foto & tampilkan ke tracking konsumen).
     */
    public function catatProgress(
        TiketServis $tiket,
        User $user,
        int $persentase,
        string $judul,
        ?string $deskripsi = null,
        array $foto = [],
        bool $tampilkanKeKonsumen = true
    ): TiketServisProgress {
        return DB::transaction(function () use ($tiket, $user, $persentase, $judul, $deskripsi, $foto, $tampilkanKeKonsumen) {
            // Foto disimpan sebagai FILE di disk public (bukan base64 di JSON)
            // agar halaman tracking konsumen & snapshot Livewire ringan.
            $fotoDisimpan = [];
            foreach ($foto as $item) {
                $fotoDisimpan[] = $this->simpanFotoProgress($tiket, (string) $item);
            }

            $progress = TiketServisProgress::create([
                'tiket_servis_id' => $tiket->id,
                'user_id' => $user->id,
                'persentase' => min(100, max(0, $persentase)),
                'judul' => $judul,
                'deskripsi' => $deskripsi,
                'foto' => $fotoDisimpan,
                'tampilkan_ke_konsumen' => $tampilkanKeKonsumen,
            ]);

            $this->logStatus(
                $tiket,
                $tiket->status,
                $tiket->status,
                $user,
                'update_progress',
                "Progress {$persentase}%: {$judul}"
            );

            // Jika ditampilkan ke konsumen & konsumen punya no WA, kirim notifikasi singkat
            $telepon = $tiket->telepon_pelanggan ?? $tiket->pelanggan?->telepon;
            if ($tampilkanKeKonsumen && filled($telepon) && $tiket->token_approval) {
                $trackingUrl = url("/tracking/{$tiket->token_approval}");
                $this->notifService->kirim('wa', $telepon, 'Pembaruan Pengerjaan Servis', '', [
                    'tiket_id' => $tiket->id,
                    'pelanggan_id' => $tiket->pelanggan_id,
                    'audience' => 'pelanggan',
                    'kategori' => 'servis',
                    'cabang_id' => $tiket->cabang_id,
                    'wa_template' => 'servis_progres',
                    'wa_judul' => 'Pembaruan Pengerjaan Servis',
                    'wa_vars' => [
                        'nama' => $tiket->nama_pelanggan ?: ($tiket->pelanggan?->nama ?? 'Pelanggan'),
                        'no_tiket' => $tiket->no_tiket,
                        'jenis_hp' => $tiket->jenis_hp,
                        'persentase' => $persentase,
                        'judul' => $judul,
                        'url_tracking' => $trackingUrl,
                    ],
                ]);
            }

            return $progress;
        });
    }

    /**
     * Simpan foto progress (data URL dari browser) sebagai FILE di disk public.
     * Foto lama berupa data URL tetap dipakai apa adanya (backward-compatible).
     */
    private function simpanFotoProgress(TiketServis $tiket, string $dataUrl): string
    {
        if (! str_starts_with($dataUrl, 'data:image/')) {
            return $dataUrl;
        }

        try {
            $comma = strpos($dataUrl, ',');
            $binary = $comma !== false ? base64_decode(substr($dataUrl, $comma + 1), true) : false;

            if ($binary === false || $binary === '') {
                return $dataUrl;
            }

            $path = 'servis/progress/'.$tiket->id.'/'.Str::uuid()->toString().'.jpg';
            Storage::disk('public')->put($path, $binary);

            return $path;
        } catch (\Throwable $e) {
            Log::warning('Foto progress gagal disimpan sebagai file, pakai data URL: '.$e->getMessage());

            return $dataUrl;
        }
    }

    /**
     * Buat tiket komplain pasca-servis — konsumen kembali ke toko karena
     * keluhan setelah servis selesai (mis. LCD bermasalah beberapa hari
     * kemudian). Tiket ditautkan ke tiket asal + menandai garansi yang masih
     * berlaku. Aturan uang (gratis/berbayar) diserahkan ke estimasi + approval
     * regulator; flag ini yang menjadi dasarnya.
     */
    public function buatTiketKomplain(TiketServis $tiketLama, string $keluhan, User $user, ?string $catatan = null): TiketServis
    {
        if (! in_array($tiketLama->status, ['selesai', 'diambil'], true)) {
            throw new \Exception('Komplain pasca-servis hanya untuk tiket yang sudah selesai');
        }

        $garansi = $tiketLama->garansi;
        $garansiBerlaku = (bool) ($garansi?->active ?? false);

        // Komplain garansi: perbaikan ulang DIUSULKAN gratis (butuh persetujuan
        // regulator terpisah) + SLA komplain 72 jam.
        $tiket = TiketServis::create([
            'no_tiket' => $this->buatNoTiket((int) $tiketLama->cabang_id),
            'cabang_id' => $tiketLama->cabang_id,
            'pelanggan_id' => $tiketLama->pelanggan_id,
            'nama_pelanggan' => $tiketLama->nama_pelanggan,
            'telepon_pelanggan' => $tiketLama->telepon_pelanggan,
            'jenis_hp' => $tiketLama->jenis_hp,
            'tipe_kunci' => $tiketLama->tipe_kunci,
            'keluhan' => $keluhan,
            'kondisi_fisik' => [],
            'foto_unit' => [],
            'status' => 'diterima',
            'sumber' => 'komplain',
            'tiket_servis_lama_id' => $tiketLama->id,
            'garansi_berlaku' => $garansiBerlaku,
            'komplain_catatan' => $catatan,
            'komplain_gratis' => $garansiBerlaku,
            'komplain_gratis_proposed_by' => $garansiBerlaku ? $user->id : null,
            'komplain_gratis_proposed_at' => $garansiBerlaku ? now() : null,
            'batas_waktu_menit' => $tiketLama->batas_waktu_menit ?? 4320,
            'auto_cancel_overdue' => false,
            'token_approval' => Str::random(64),
        ]);

        $this->logStatus(
            $tiket,
            null,
            'diterima',
            $user,
            'komplain_pasca_servis',
            "Komplain pasca-servis dari {$tiketLama->no_tiket}".($garansiBerlaku ? ' (garansi berlaku)' : ' (di luar garansi)')
        );

        $this->kirimNotifikasiKomplain($tiket, $tiketLama, $garansiBerlaku);

        return $tiket;
    }

    /**
     * WA: pelanggan (konfirmasi penerimaan komplain) + regulator cabang
     * (ada komplain masuk). Best-effort — gagal gateway tidak menggagalkan
     * pencatatan komplain.
     */
    private function kirimNotifikasiKomplain(TiketServis $tiket, TiketServis $tiketLama, bool $garansiBerlaku): void
    {
        $telepon = $tiket->telepon_pelanggan ?? $tiket->pelanggan?->telepon;
        if (filled($telepon) && $tiket->token_approval) {
            $link = url("/tracking/{$tiket->token_approval}");
            $status = $garansiBerlaku
                ? 'Komplain Anda dalam masa garansi'
                : 'Komplain di luar garansi — unit akan dicek & estimasi';

            $this->notifService->kirim(
                'wa',
                $telepon,
                'Komplain Pasca-Servis Diterima',
                '',
                [
                    'tiket_id' => $tiket->id,
                    'token' => $tiket->token_approval,
                    'pelanggan_id' => $tiket->pelanggan_id,
                    'audience' => 'pelanggan',
                    'kategori' => 'servis',
                    'cabang_id' => $tiket->cabang_id,
                    'wa_template' => 'servis_komplain_diterima',
                    'wa_judul' => 'Komplain Pasca-Servis Diterima',
                    'wa_vars' => [
                        'nama' => $tiket->nama_pelanggan ?: ($tiket->pelanggan?->nama ?? 'Pelanggan'),
                        'no_tiket' => $tiket->no_tiket,
                        'jenis_hp' => $tiket->jenis_hp,
                        'status_garansi' => $status,
                        'link' => $link,
                    ],
                ]
            );
        }

        $teleponToko = $tiket->cabang?->telepon;
        if (filled($teleponToko)) {
            $this->notifService->kirim(
                'wa',
                $teleponToko,
                'Komplain Pasca-Servis Masuk',
                '',
                [
                    'tiket_id' => $tiket->id,
                    'cabang_id' => $tiket->cabang_id,
                    'audience' => 'staf',
                    'kategori' => 'servis',
                    'wa_template' => 'servis_komplain_masuk',
                    'wa_judul' => 'Komplain Pasca-Servis Masuk',
                    'wa_vars' => [
                        'nama_cabang' => $tiket->cabang?->nama ?: 'Cabang',
                        'no_tiket' => $tiket->no_tiket,
                        'jenis_hp' => $tiket->jenis_hp,
                        'no_tiket_lama' => $tiketLama->no_tiket,
                        'status_garansi' => $garansiBerlaku ? ' — GARANSI berlaku.' : '.',
                    ],
                ]
            );
        }
    }

    /**
     * Usulkan perbaikan gratis garansi (bila belum otomatis saat komplain dibuat).
     */
    public function ajukanGratisGaransi(TiketServis $tiket, User $user): void
    {
        if (! $tiket->garansi_berlaku) {
            throw new \Exception('Tiket bukan komplain dengan garansi berlaku.');
        }

        if ($tiket->komplain_gratis_approved_at) {
            throw new \Exception('Perbaikan gratis garansi sudah disetujui.');
        }

        $tiket->update([
            'komplain_gratis' => true,
            'komplain_gratis_proposed_by' => $user->id,
            'komplain_gratis_proposed_at' => now(),
        ]);

        $this->logStatus($tiket, $tiket->status, $tiket->status, $user, 'komplain_gratis_aju', 'Pengajuan perbaikan gratis garansi');
    }

    /**
     * Regulator menyetujui perbaikan gratis garansi.
     * Four-eyes: approver WAJIB berbeda dengan pengusul.
     */
    public function setujuiGratisGaransi(TiketServis $tiket, User $user): void
    {
        if (! $tiket->komplain_gratis) {
            throw new \Exception('Tidak ada pengajuan perbaikan gratis garansi.');
        }

        if ($tiket->komplain_gratis_approved_at) {
            throw new \Exception('Perbaikan gratis garansi sudah disetujui.');
        }

        if (! $user->can('servis.override-status')) {
            throw new \Exception('Hanya regulator (servis.override-status) yang dapat menyetujui perbaikan gratis garansi.');
        }

        if ($tiket->komplain_gratis_proposed_by && (int) $tiket->komplain_gratis_proposed_by === (int) $user->id) {
            throw new \Exception('Pengajuan dan persetujuan gratis garansi harus berbeda orang (four-eyes).');
        }

        $tiket->update([
            'komplain_gratis_approved_at' => now(),
            'komplain_gratis_approved_by' => $user->id,
        ]);

        $this->logStatus($tiket, $tiket->status, $tiket->status, $user, 'komplain_gratis_setuju', 'Perbaikan gratis garansi disetujui regulator');
    }

    /**
     * Nominal goodwill yang berlaku (hanya bila sudah disetujui regulator).
     */
    public function getGoodwillBerlaku(TiketServis $tiket): float
    {
        // Goodwill yang diputuskan sebagai VOUCHER tidak mengurangi tiket asal.
        if ($tiket->goodwill_voucher || ! $tiket->goodwill_approved_at) {
            return 0.0;
        }

        $total = (float) $tiket->getRincianBiayaLengkap()['total'];

        return min($total, (float) ($tiket->goodwill_amount ?? 0));
    }

    /**
     * Total tagihan setelah goodwill + voucher yang dipakai otomatis.
     */
    public function getTotalTagihanBersih(TiketServis $tiket): float
    {
        return $this->getPajakBersih($tiket)['total_akhir'];
    }

    /**
     * [F-20] Komponen pajak tagihan bersih (setelah goodwill/voucher), pola
     * `PajakService::hitungPenjualan` POS: DPP vs PPN keluaran vs total akhir.
     *
     * - Tiket sudah selesai: nilai tersimpan saat selesai (satu sumber, tidak
     *   retroaktif terhadap perubahan konfigurasi pajak cabang). Tiket legacy
     *   tanpa kolom dpp terisi → dianggap tanpa PPN (total neto apa adanya).
     * - Belum selesai: hitung live atas total item dikurangi diskon berlaku.
     * - Komplain garansi gratis: tanpa tagihan → semua nol.
     *
     * @return array{dpp: float, ppn_nominal: float, ppn_percent: float, enabled: bool, total_akhir: float}
     */
    public function getPajakBersih(TiketServis $tiket): array
    {
        if ($tiket->komplain_gratis) {
            return ['dpp' => 0.0, 'ppn_nominal' => 0.0, 'ppn_percent' => 0.0, 'enabled' => false, 'total_akhir' => 0.0];
        }

        $diskon = $this->getGoodwillBerlaku($tiket) + $this->getDiskonVoucher($tiket);
        $neto = max(0.0, (float) collect($tiket->getItemsPenagihan())->sum(fn ($i) => (float) $i['subtotal']) - $diskon);

        if ($tiket->tanggal_selesai !== null) {
            $dpp = $tiket->dpp !== null ? (float) $tiket->dpp : round($neto, 2);
            $ppn = (float) ($tiket->ppn_nominal ?? 0);
            $persen = (float) ($tiket->ppn_percent ?? 0);

            return [
                'dpp' => $dpp,
                'ppn_nominal' => $ppn,
                'ppn_percent' => $persen,
                'enabled' => $persen > 0,
                'total_akhir' => round($dpp + $ppn, 2),
            ];
        }

        $hitung = app(PajakService::class)->hitungPenjualan($tiket->cabang_id, $neto);

        return [
            'dpp' => (float) $hitung['dpp'],
            'ppn_nominal' => (float) $hitung['ppn_nominal'],
            'ppn_percent' => (float) $hitung['ppn_percent'],
            'enabled' => (bool) $hitung['enabled'],
            'total_akhir' => (float) $hitung['total_akhir'],
        ];
    }

    /**
     * [B-3] Sisa tagihan yang benar-benar harus dibayar saat pelunasan:
     * total tagihan (termasuk PPN) dikurangi yang sudah dibayar lewat
     * subledger piutang (mis. cicilan via modul Akunting). Tanpa subledger
     * (tanpa pelanggan), seluruh tagihan adalah sisa.
     */
    public function getSisaTagihan(TiketServis $tiket): float
    {
        $totalTagihan = $this->getTotalTagihanBersih($tiket);
        $sudahDibayar = 0.0;

        if ($tiket->pelanggan_id && Schema::hasTable('piutang')) {
            $piutang = $this->piutangServis($tiket);
            if ($piutang) {
                $sudahDibayar = round((float) $piutang->jumlah_dibayar, 2);
            }
        }

        return round(max(0.0, $totalTagihan - $sudahDibayar - (float) ($tiket->diskon_voucher_promo ?? 0)), 2);
    }

    /**
     * Voucher goodwill milik pelanggan yang dipakai pada servis ini (otomatis).
     */
    public function getDiskonVoucher(TiketServis $tiket): float
    {
        if ($tiket->komplain_gratis || ! $tiket->pelanggan_id) {
            return 0.0;
        }

        $voucher = Voucher::where('pelanggan_id', $tiket->pelanggan_id)
            ->where('status', 'aktif')
            ->where('sisa', '>', 0)
            ->where(fn ($q) => $q->whereNull('expired_at')->orWhere('expired_at', '>', now()))
            ->where(fn ($q) => $q->whereNull('tiket_servis_id')->orWhere('tiket_servis_id', '!=', $tiket->id))
            ->orderBy('expired_at')
            ->first();

        if (! $voucher) {
            return 0.0;
        }

        return min((float) $tiket->getRincianBiayaLengkap()['total'], (float) $voucher->sisa);
    }

    /**
     * Usulkan goodwill (diskon kompensasi) — butuh persetujuan regulator.
     */
    public function usulkanGoodwill(TiketServis $tiket, float $amount, string $alasan, User $user, bool $sebagaiVoucher = false): void
    {
        if ($tiket->komplain_gratis) {
            throw new \Exception('Perbaikan garansi gratis tidak dapat diberi goodwill tambahan.');
        }

        if ($sebagaiVoucher && ! $tiket->pelanggan_id) {
            throw new \Exception('Voucher goodwill hanya untuk tiket yang terikat pelanggan.');
        }

        if ($amount <= 0) {
            throw new \Exception('Nominal goodwill harus lebih dari 0.');
        }

        if (trim($alasan) === '') {
            throw new \Exception('Alasan goodwill wajib diisi.');
        }

        if ($tiket->goodwill_approved_at) {
            throw new \Exception('Goodwill sudah disetujui regulator.');
        }

        if ($amount > (float) $tiket->getRincianBiayaLengkap()['total']) {
            throw new \Exception('Goodwill melebihi total tagihan.');
        }

        $tiket->update([
            'goodwill_amount' => $amount,
            'goodwill_alasan' => $alasan,
            'goodwill_proposed_by' => $user->id,
            'goodwill_proposed_at' => now(),
            'goodwill_voucher' => $sebagaiVoucher,
        ]);

        $this->logStatus($tiket, $tiket->status, $tiket->status, $user, 'goodwill_aju', 'Pengajuan goodwill Rp '.number_format($amount, 0, ',', '.').': '.$alasan);
    }

    /**
     * Regulator menyetujui goodwill (four-eyes: approver ≠ pengusul).
     */
    public function setujuiGoodwill(TiketServis $tiket, User $user): void
    {
        if (! $tiket->goodwill_proposed_at) {
            throw new \Exception('Tidak ada pengajuan goodwill.');
        }

        if ($tiket->goodwill_approved_at) {
            throw new \Exception('Goodwill sudah disetujui regulator.');
        }

        if (! $user->can('servis.override-status')) {
            throw new \Exception('Hanya regulator (servis.override-status) yang dapat menyetujui goodwill.');
        }

        if ($tiket->goodwill_proposed_by && (int) $tiket->goodwill_proposed_by === (int) $user->id) {
            throw new \Exception('Pengajuan dan persetujuan goodwill harus berbeda orang (four-eyes).');
        }

        $tiket->update([
            'goodwill_approved_at' => now(),
            'goodwill_approved_by' => $user->id,
        ]);

        // Goodwill bentuk VOUCHER: terbitkan voucher untuk servis berikutnya.
        if ($tiket->goodwill_voucher) {
            if (! $tiket->pelanggan_id) {
                throw new \Exception('Voucher goodwill wajib tiket terikat pelanggan.');
            }

            $kode = 'VCR-'.strtoupper(Str::random(10));

            Voucher::create([
                'kode' => $kode,
                'pelanggan_id' => $tiket->pelanggan_id,
                'tiket_servis_id' => $tiket->id,
                'amount' => $tiket->goodwill_amount,
                'sisa' => $tiket->goodwill_amount,
                'status' => 'aktif',
                'expired_at' => now()->addDays(90),
                'catatan' => 'Goodwill servis '.$tiket->no_tiket.($tiket->goodwill_alasan ? ' — '.$tiket->goodwill_alasan : ''),
            ]);
        }

        $this->logStatus($tiket, $tiket->status, $tiket->status, $user, 'goodwill_setuju', 'Goodwill disetujui regulator'.($tiket->goodwill_voucher ? ' (bentuk voucher)' : ''));
    }

    /**
     * Get tiket by token_approval (public tracking).
     */
    public function getByToken(string $token): TiketServis
    {
        return TiketServis::with(['garansi', 'spareparts.produk', 'jenisservis', 'pelanggan'])
            ->where('token_approval', $token)
            ->firstOrFail();
    }

    /**
     * Cek apakah tracking servis diizinkan:
     * 1. Staf backoffice login di web
     * 2. Pelanggan terkait login di web (id atau nomor HP cocok)
     * 3. Tiket tidak memiliki nomor HP terdaftar (< 5 digit)
     * 4. Session telah diverifikasi untuk tiket/token ini
     */
    public function isTrackingAuthorized(TiketServis $tiket): bool
    {
        if (auth('web')->check()) {
            return true;
        }

        $ticketPhone = (string) ($tiket->telepon_pelanggan ?? $tiket->pelanggan?->telepon ?? '');
        $ticketDigits = preg_replace('/\D/', '', $ticketPhone);

        if (strlen($ticketDigits) < 5) {
            return true;
        }

        if (auth('customer')->check()) {
            $customer = auth('customer')->user();
            if ($tiket->pelanggan_id && (int) $tiket->pelanggan_id === (int) $customer->id) {
                return true;
            }

            $custDigits = preg_replace('/\D/', '', (string) $customer->telepon);
            if ($custDigits !== '' && substr($custDigits, -5) === substr($ticketDigits, -5)) {
                return true;
            }
        }

        if (session('tracking_verified_'.$tiket->token_approval) === true) {
            return true;
        }

        return false;
    }

    /**
     * Verifikasi 5 digit terakhir nomor HP tiket servis.
     */
    public function verifyTrackingPhone(TiketServis $tiket, string $input): bool
    {
        $ticketPhone = (string) ($tiket->telepon_pelanggan ?? $tiket->pelanggan?->telepon ?? '');
        $ticketDigits = preg_replace('/\D/', '', $ticketPhone);

        if (strlen($ticketDigits) < 5) {
            return true;
        }

        $inputDigits = preg_replace('/\D/', '', $input);
        if (strlen($inputDigits) < 5) {
            return false;
        }

        return substr($ticketDigits, -5) === substr($inputDigits, -5);
    }

    // --- Private side-effect methods ---

    /**
     * [P1-5] Apakah SN wajib dilepas pada transisi ini?
     * - 'ditolak': selalu (valid dari menunggu_approval / override dari mana pun).
     * - override ke status di luar zona kerja (disetujui/dikerjakan/qc): klaim SN
     *   tidak lagi sah utk tiket ini (mundur melewati disetujui — atau melompat
     *   lewati selesai, krn onSelesai tidak jalan). Idempoten — no-op bila tiket
     *   ini tidak menahan SN status 'servis'.
     */
    private function perluLepasSn(string $statusBaru, string $aksi): bool
    {
        if ($statusBaru === 'ditolak') {
            return true;
        }

        return $aksi === 'override'
            && ! in_array($statusBaru, ['disetujui', 'dikerjakan', 'qc'], true);
    }

    private function onDikerjakan(TiketServis $tiket): void
    {
        $batasMenit = $tiket->batas_waktu_menit ?: ($tiket->jenisServis?->batas_waktu_menit ?? 120);
        $mulai = now();
        $deadline = (clone $mulai)->addMinutes($batasMenit);

        $tiket->update([
            'batas_waktu_menit' => $batasMenit,
            'pengerjaan_mulai_at' => $tiket->pengerjaan_mulai_at ?: $mulai,
            'pengerjaan_deadline_at' => $deadline,
        ]);

        // Notifikasi ke teknisi jika ditugaskan
        if ($tiket->teknisi_id && $tiket->teknisi) {
            if ($tiket->teknisi->phone ?? false) {
                $this->notifService->kirim('wa', $tiket->teknisi->phone, 'Tugas Pengerjaan Servis Dimulai', '', [
                    'tiket_id' => $tiket->id,
                    'user_id' => $tiket->teknisi_id,
                    'audience' => 'staf',
                    'kategori' => 'servis',
                    'cabang_id' => $tiket->cabang_id,
                    'wa_template' => 'servis_tugas_mulai',
                    'wa_judul' => 'Tugas Pengerjaan Servis Dimulai',
                    'wa_vars' => [
                        'nama_teknisi' => $tiket->teknisi->name,
                        'no_tiket' => $tiket->no_tiket,
                        'jenis_hp' => $tiket->jenis_hp,
                        'batas_menit' => $batasMenit,
                        'deadline' => $deadline,
                    ],
                ]);
            }
        }
    }

    private function onMenungguApproval(TiketServis $tiket): void
    {
        if (! $tiket->token_approval) {
            $tiket->update(['token_approval' => Str::random(64)]);
        }
    }

    private function onDiterima(TiketServis $tiket): void
    {
        if (! $tiket->tanggal_terima) {
            $tiket->update(['tanggal_terima' => now()]);
        }
    }

    /**
     * [T-03] Tiket `ditolak` → kembalikan stok semua part yang terpasang.
     *
     * Syarat pembalikan (fail-safe):
     * - `tanggal_selesai` masih null → jurnal `onSelesai` BELUM pernah dipost,
     *   jadi HPP 510-02 / Persediaan 130-01 belum pernah/cmasuk. Bila jurnal
     *   sudah ada (mis. override mundur setelah selesai), pembalikan stok akan
     *   membuat HPP dobel → karena itu dilewati.
     * - hanya baris part AKTIF (`dibatalkan_at` null): reversal kedua tidak
     *   mungkin menggandakan stok.
     *
     * Baris yang dibalik lalu DITANDAI `dibatalkan_at` (bukan dihapus) supaya
     * tetap bisa ditrace dan tidak ikut dihitung ulang saat jurnal `onSelesai`
     * (T-04) maupun guard anti-dobel (T-05).
     */
    private function onDitolak(TiketServis $tiket): void
    {
        // Jurnal onSelesai sudah pernah dipost → HPP sudah tercatat, jangan balik stok.
        if ($tiket->tanggal_selesai) {
            return;
        }

        $this->restoreStokPartDitolak($tiket);
    }

    /**
     * [ISO 9001 §8.7] Pembatalan servis — konsumen/staf saat pengerjaan, atau
     * override regulator setelah selesai.
     *
     * - Reversal jurnal (pendapatan `onSelesai` + pelunasan) bila sudah pernah
     *   diposting. Fail-closed: periode tertutup → batal ditolak (audit).
     * - Stok part dikembalikan hanya bila `tanggal_selesai` masih null (unit
     *   belum selesai & diserahkan tanpa biaya). Setelah selesai, part sudah
     *   terpasang → stok TIDAK dibalik (kerugian ditangani regulator).
     * - Klaim SN dilepas karena unit diserahkan kembali ke pelanggan.
     */
    private function onBatal(TiketServis $tiket, ?User $user, string $alasan): void
    {
        $this->reversalJurnalTiket($tiket, $alasan, $user);

        if ($tiket->tanggal_selesai === null) {
            $this->restoreStokPartDitolak($tiket);
        }

        app(NomorSeriService::class)->lepasServis((int) $tiket->id);

        // Unit diserahkan kembali → garansi servis dibatalkan.
        Garansi::where('tiket_servis_id', $tiket->id)->delete();

        // Piutang servis (bila pernah diakui saat selesai) ditutup agar tidak
        // menggantung di laporan piutang.
        $piutang = $this->piutangServis($tiket);
        if ($piutang) {
            $piutang->update([
                'status' => 'batal',
                'keterangan' => ($piutang->keterangan ?: 'Piutang Servis').' — servis dibatalkan ('.$alasan.')',
            ]);
        }
    }

    /**
     * [F-09] Batalkan baris komisi milik tiket ini (pending/disetujui →
     * dibatalkan) saat servis batal/ditolak setelah selesai. Dua jalur:
     * - Engine multi-aktor: terikat eksplisit `tiket_servis_id`.
     * - Legacy reseller (`hitungKomisiDariItems`): tanpa tiket_servis_id &
     *   transaksi_id, dikenali dari pelanggan + keterangan persis
     *   'Komisi dari servis {no_tiket}'; sekalian diisi tiket_servis_id-nya
     *   untuk audit trail.
     * Payroll hanya mengambil komisi pending/disetujui → komisi yang dibatalkan
     * otomatis tidak dihitung/dibayar. Idempoten: status dibatalkan tidak cocok
     * lagi dengan filter, dan keterangan legacy tidak lagi cocok persis.
     */
    private function batalkanKomisiTiket(TiketServis $tiket, string $alasan): void
    {
        // Satu grup kondisi (tiket ATAU legacy) supaya filter status berlaku
        // untuk KEDUA jalur — tanpa grup, AND status hanya mengikat orWhere.
        $query = Komisi::query()->where(function ($q) use ($tiket) {
            $q->where('tiket_servis_id', $tiket->id);

            if ($tiket->pelanggan_id) {
                $q->orWhere(fn ($legacy) => $legacy
                    ->whereNull('tiket_servis_id')
                    ->whereNull('transaksi_id')
                    ->where('pelanggan_id', $tiket->pelanggan_id)
                    ->where('keterangan', 'Komisi dari servis '.$tiket->no_tiket));
            }
        });

        $rows = $query->whereIn('status', [Komisi::STATUS_PENDING, Komisi::STATUS_DISETUJUI])
            ->lockForUpdate()
            ->get();

        foreach ($rows as $komisi) {
            $komisi->update([
                'status' => Komisi::STATUS_DIBATALKAN,
                'tiket_servis_id' => $tiket->id,
                'keterangan' => trim(($komisi->keterangan ?? '').' — servis dibatalkan ('.$alasan.')'),
            ]);
        }
    }

    /**
     * Balikkan semua jurnal yang pernah diposting untuk tiket ini (pendapatan
     * + pelunasan); jurnal ber-sumber `reversal` diabaikan agar reversal dobel
     * mustahil.
     */
    private function reversalJurnalTiket(TiketServis $tiket, string $alasan, ?User $user): void
    {
        $noJurnals = JurnalHeader::query()
            ->where('referensi_tipe', TiketServis::class)
            ->where('referensi_id', $tiket->id)
            ->where('cabang_key', $tiket->cabang_id)
            ->where('sumber', '!=', 'reversal')
            ->pluck('no_jurnal')
            ->all();

        foreach (array_unique($noJurnals) as $noJurnal) {
            app(JurnalService::class)->reversalJurnal(
                (string) $noJurnal,
                (int) $tiket->cabang_id,
                $user?->id,
                "Servis {$tiket->no_tiket} dibatalkan: {$alasan}"
            );
        }
    }

    /**
     * [T-03] Kembalikan stok part ke gudang ASAL + tandai baris dibatalkan.
     *
     * Sumber qty per baris:
     * - `ServisSparepart` (legacy): `gudang_id` tercatat di baris item.
     * - `TiketServisItem` tipe part (T-17): tabel tidak punya kolom `gudang_id`,
     *   jadi gudang + qty diambil dari `StokLog` dediksi tiket ini
     *   (jenis 'servis', referensi TiketServis) — FAKTA aktual potong stok,
     *   sehingga part yang dibuat tanpa pengurangan (mis. impor/tes) otomatis
     *   tidak mengembalikan apa pun.
     *
     * Pengembalian memakai `StokDeductionService::kembalikan()` (lockForUpdate +
     * StokLog pembalik + StockMutationLog) supaya hasilnya persis ke gudang asal.
     */
    private function restoreStokPartDitolak(TiketServis $tiket): void
    {
        // [P1-1] `lockForUpdate()` — dua request "tolak" paralel untuk tiket yang
        // sama tidak boleh sama-sama membaca baris part yang belum dibatalkan:
        // tanpa lock keduanya akan mengembalikan stok dua kali (stok hantu).
        // Dipanggil dari `onDitolak()` di dalam transaksi `updateStatus()`.
        $itemsPart = TiketServisItem::where('tiket_servis_id', $tiket->id)
            ->where('tipe', 'part')
            ->whereNull('dibatalkan_at')
            ->lockForUpdate()
            ->get();

        $spareparts = ServisSparepart::where('tiket_servis_id', $tiket->id)
            ->whereNull('dibatalkan_at')
            ->lockForUpdate()
            ->get();

        if ($itemsPart->isEmpty() && $spareparts->isEmpty()) {
            return; // no-op aman (mis. ditolak dari menunggu_approval tanpa part)
        }

        // Kunci unik per (produk, gudang, varian) — qty yang SUDAH dikembalikan
        // ikut dikurangi supaya tidak ada produk sama yang balik dua kali walau
        // data lama tercampur (legacy + T-17) atau satu produk diinput 2 baris.
        $dikembalikan = [];
        $target = function (int $produkId, ?int $variantId, int $gudangId, int $qty) use (&$dikembalikan, $tiket): void {
            $key = $produkId.'|'.$gudangId.'|'.($variantId ?? 'null');
            $sudah = $dikembalikan[$key] ?? 0;
            $sisa = $qty - $sudah;

            if ($sisa <= 0) {
                return;
            }

            $dikembalikan[$key] = $sudah + $sisa;

            app(StokDeductionService::class)->kembalikan(
                produkId: $produkId,
                skuVariantId: $variantId,
                gudangId: $gudangId,
                qty: $sisa,
                jenis: 'servis',
                referensiTipe: TiketServis::class,
                referensiId: $tiket->id,
                userId: auth()->id(),
                catatan: "Servis {$tiket->no_tiket} — pembalikan part (ditolak)",
            );
        };

        // 1) Legacy: gudang asal tercatat di baris item.
        foreach ($spareparts as $sp) {
            $target((int) $sp->produk_id, $sp->sku_variant_id, (int) $sp->gudang_id, (int) $sp->jumlah);
        }

        // 2) T-17: gudang + qty dari StokLog dediksi tiket ini.
        foreach ($itemsPart as $item) {
            foreach ($this->dediksiPartDariStokLog($tiket, $item) as $d) {
                $target((int) $item->produk_id, $d['sku_variant_id'], $d['gudang_id'], $d['qty']);
            }
        }

        // Tandai baris dibatalkan (query builder, bukan mass-assignment model:
        // kolom `dibatalkan_at` sengaja tidak ditambahkan ke $fillable).
        TiketServisItem::whereIn('id', $itemsPart->modelKeys())->update(['dibatalkan_at' => now()]);
        ServisSparepart::whereIn('id', $spareparts->modelKeys())->update(['dibatalkan_at' => now()]);
    }

    /**
     * [T-03/P0-1] Rekap NET outflow satu item part dari `StokLog` tiket ini.
     *
     * [P0-1] Rekap memakai saldo NET (outflow + inflow), bukan hanya outflow.
     * Filter `perubahan < 0` membuat siklus `ditolak → re-estimasi → tambah
     * part → ditolak` mengembalikan SELURUH outflow historis sekali lagi: log
     * siklus-1 sudah +2 (pengembalian), tapi filter mengabaikan +2 sehingga
     * outflow siklus-2 (-1)Tetap dihitung penuh → stok hantu. Dengan saldo
     * net, log (-2, +2, -1) = -1 → hanya 1 yang dikembalikan.
     *
     * @return array<int, array{gudang_id:int, sku_variant_id:?int, qty:int}>
     */
    private function dediksiPartDariStokLog(TiketServis $tiket, TiketServisItem $item): array
    {
        if (! $item->produk_id) {
            return [];
        }

        // Sengaja TANPA `where('perubahan', '<', 0)`: baris pengembalian dari
        // siklus ditolak sebelumnya harus ikut terhitung agar saldonya netral.
        $query = StokLog::where('jenis', 'servis')
            ->where('referensi_tipe', TiketServis::class)
            ->where('referensi_id', $tiket->id)
            ->where('produk_id', $item->produk_id);

        if ($item->sku_variant_id !== null) {
            $query->where('sku_variant_id', $item->sku_variant_id);
        }

        return $query->get()
            ->groupBy(fn (StokLog $log) => ((int) $log->gudang_id).'|'.($log->sku_variant_id === null ? 'null' : (int) $log->sku_variant_id))
            ->map(function ($logs) {
                $first = $logs->first();

                // Net outflow = -(total perubahan). Negatif/0 = stok sudah
                // utuh (belum pernah dipotong, atau sudah dikembalikan penuh).
                $netOutflow = -1 * (int) $logs->sum('perubahan');

                return [
                    'gudang_id' => (int) $first->gudang_id,
                    'sku_variant_id' => $first->sku_variant_id === null ? null : (int) $first->sku_variant_id,
                    'qty' => $netOutflow,
                ];
            })
            // [P0-1] Hanya kembalikan bila net outflow benar-benar > 0.
            ->filter(fn (array $d) => $d['qty'] > 0)
            ->values()
            ->all();
    }

    private function onSelesai(TiketServis $tiket): void
    {
        // [T-01] Guard idempotensi. `tanggal_selesai` terisi = jurnal onSelesai
        // pernah dipost. Skenario `selesai → override mundur ke qc → selesai`
        // akan memunculkan onSelesai DUA kali; tanpa guard ini pendapatan & kas
        // ter-post dua kali (unique index no_jurnal tidak menolong karena
        // generateNoJurnal selalu memberi nomor baru).
        $sudahDiposting = $tiket->tanggal_selesai !== null;

        // [P0-2] Fail-closed untuk item yang masuk SETELAH jurnal pernah dipost.
        // Input part/jasa setelah `tanggal_selesai` terisi tidak ikut dalam
        // jurnal mana pun (jurnal onSelesai hanya jalan sekali) dan tidak ada
        // jalur jurnal susulan otomatis → pendapatan hilang tanpa pembukuan.
        // Guard input-side (inputPekerjaan/inputSparepart) menutup jalur ini
        // sebagai jaring pengaman, tapi data lama/import langsung tetap bisa
        // memunculkan state ini, jadi `onSelesai` juga menolak (melempar =
        // rollback transaksi, status tidak final) alih-alih diam-diam meloloskan.
        if ($sudahDiposting) {
            $itemSetelahSelesai = TiketServisItem::where('tiket_servis_id', $tiket->id)
                ->whereNull('dibatalkan_at')
                ->where('created_at', '>', $tiket->tanggal_selesai)
                ->exists();

            if ($itemSetelahSelesai) {
                throw new \RuntimeException(
                    'Tiket sudah pernah diselesaikan. Penambahan item baru setelah selesai memerlukan penyesuaian jurnal manual.'
                );
            }
        }

        if (! $sudahDiposting) {
            $selesaiAt = now();
            $mulaiAt = $tiket->pengerjaan_mulai_at;
            $durasiMenit = $mulaiAt ? (int) $mulaiAt->diffInMinutes($selesaiAt) : null;
            $deadline = $tiket->pengerjaan_deadline_at;

            $statusSla = 'on_time';
            if ($deadline && $selesaiAt->greaterThan($deadline)) {
                $statusSla = 'overdue';
            }

            $tiket->update([
                'tanggal_selesai' => $selesaiAt,
                'pengerjaan_selesai_at' => $selesaiAt,
                'durasi_pengerjaan_menit' => $durasiMenit,
                'status_sla_kpi' => $statusSla,
            ]);
        }

        // [F2-3] SN terkait tiket ini: kembali 'tersedia' — tautan riwayat
        // (tiket_servis_id & tiket_servis_item_id) TETAP disimpan utk trace garansi.
        app(NomorSeriService::class)->lepasServis((int) $tiket->id);

        // [penagihan] Satu sumber item (estimasi + pekerjaan) juga dipakai
        // untuk menentukan ada/tidaknya part (garansi).
        $rincian = $tiket->getRincianBiayaLengkap();
        $hasPart = collect($rincian['items'])->contains(fn ($i) => $i['tipe'] === 'part');

        // Aturan garansi servis: jika pengerjaan HANYA jasa tanpa part/sparepart, tidak ada kartu garansi (durasi 0 / skip garansi)
        // Kecuali jika ada durasi garansi custom eksplisit (> 0)
        $adaGaransiCustom = $tiket->durasi_garansi_custom !== null && (int) $tiket->durasi_garansi_custom > 0;

        if ($hasPart || $adaGaransiCustom) {
            $durasiHari = 30; // default
            if ($tiket->durasi_garansi_custom !== null && (int) $tiket->durasi_garansi_custom >= 0) {
                $durasiHari = (int) $tiket->durasi_garansi_custom;
            } elseif ($tiket->jenisServis) {
                $durasiHari = $tiket->jenisServis->durasi_garansi_hari;
            }

            if ($durasiHari > 0) {
                Garansi::updateOrCreate(
                    ['tiket_servis_id' => $tiket->id],
                    [
                        'durasi_hari' => $durasiHari,
                        'tanggal_mulai' => now()->toDateString(),
                        'tanggal_berakhir' => now()->addDays($durasiHari)->toDateString(),
                        'keterangan' => "Garansi {$durasiHari} hari — Servis {$tiket->no_tiket}",
                    ]
                );
            } else {
                Garansi::where('tiket_servis_id', $tiket->id)->delete();
            }
        } else {
            // Hanya pengerjaan jasa tanpa part & tanpa custom: tidak terbit garansi
            Garansi::where('tiket_servis_id', $tiket->id)->delete();
        }

        // [T-01] Jurnal (dan komisi) sudah pernah dipost untuk tiket ini →
        // jangan post lagi. `tanggal_selesai` TIDAK ditimpa (tetap waktu selesai
        // yang pertama), garansi di atas `updateOrCreate` (idempoten).
        if ($sudahDiposting) {
            return;
        }

        // [BH/ISO] Part estimasi yang dipakai tetap memotong stok — sekali saja
        // (flag `stok_estimasi_diproses` + idempotensi jurnal di bawah).
        $this->prosesStokEstimasi($tiket);

        // Jurnal akuntansi otomatis (PRD §4.6):
        // - Pendapatan Jasa Servis (420-01) kredit = estimasi biaya
        // - HPP sparepart terpakai (510-02) debit, Persediaan (130-01) kredit
        // - Kas (110-01) debit = total tagihan (jasa + sparepart)
        //
        // [B-10a / P0-4] 4 baris jurnal TIDAK diubah. Yang berubah: kegagalan
        // jurnal tidak lagi ditelan `Log::warning()` — exception dilempar lagi
        // supaya transaction `updateStatus()` rollback dan status 'selesai'
        // tidak pernah final tanpa jurnal (fail-closed).
        try {
            $jurnalService = app(JurnalService::class);

            // [penagihan] SATU sumber kebenaran: item penagihan efektif
            // (estimasi yang disetujui + pekerjaan teknisi digabung konsisten).
            // Jurnal, piutang, struk, dan POS semua memakai angka ini.
            $jasaServis = (float) $rincian['total_jasa'];
            $totalJualSparepart = (float) $rincian['total_part'];
            $totalHpp = $tiket->getTotalHppPenagihan();
            $totalTagihan = (float) $rincian['total'];
            // [Komplain garansi] Perbaikan gratis: TANPA pendapatan & piutang;
            // hanya biaya part (HPP) yang dicatat sebagai beban garansi.
            $garansiGratis = (bool) $tiket->komplain_gratis;

            // [Goodwill] Diskon kompensasi (disetujui regulator) dialokasikan
            // proporsional ke jasa & part; piutang = total bersih.
            $diskonGoodwill = $garansiGratis ? $totalTagihan : $this->getGoodwillBerlaku($tiket);
            $diskonVoucher = $garansiGratis ? 0.0 : $this->getDiskonVoucher($tiket);
            $totalDiskon = min($totalTagihan, $diskonGoodwill + $diskonVoucher);

            if ($garansiGratis) {
                $jasaServis = 0.0;
                $totalJualSparepart = 0.0;
                $totalTagihan = 0.0;
            } elseif ($totalDiskon > 0) {
                $bruto = $totalTagihan;
                $jasaServis = round($jasaServis - ($totalDiskon * $jasaServis / $bruto), 2);
                $totalJualSparepart = round($totalJualSparepart - ($totalDiskon * $totalJualSparepart / $bruto), 2);
                $totalTagihan = max(0.0, $totalTagihan - $totalDiskon);
            }

            // [F-20] PPN keluaran (pola PosCheckoutService): total neto setelah
            // diskon dipisah DPP vs PPN via PajakService (menghormati konfigurasi
            // cabang: non-PKP → nol; inclusive → harga sudah termasuk PPN;
            // exclusive → PPN ditambah di atas harga). DPP dipecah proporsional
            // ke jasa & part; part = selisih (plug pembulatan) → jurnal balance.
            $pajak = app(PajakService::class)->hitungPenjualan($tiket->cabang_id, $totalTagihan);
            $ppnNominal = (float) $pajak['ppn_nominal'];
            $dppTotal = (float) $pajak['dpp'];
            $totalAkhir = (float) $pajak['total_akhir'];
            $jasaDpp = $totalTagihan > 0 ? round($dppTotal * $jasaServis / $totalTagihan, 2) : 0.0;
            $partDpp = round($dppTotal - $jasaDpp, 2);

            // Simpan DPP/PPN per tiket (satu kali saat selesai; perubahan
            // konfigurasi pajak setelahnya tidak retroaktif).
            $tiket->update([
                'dpp' => $dppTotal,
                'ppn_nominal' => $ppnNominal,
                'ppn_percent' => (float) $pajak['ppn_percent'],
            ]);

            if ($totalTagihan > 0 || ($garansiGratis && $totalHpp > 0)) {
                $noJurnal = $jurnalService->generateNoJurnal('servis', $tiket->cabang_id);

                $lines = [];

                if (! $garansiGratis) {
                    $lines[] = ['akun_kode' => '120-01', 'debit' => $totalAkhir, 'kredit' => 0]; // Piutang Usaha diakui saat servis selesai (DPP + PPN)
                    $lines[] = ['akun_kode' => '420-01', 'debit' => 0, 'kredit' => $jasaDpp]; // Pendapatan jasa servis = DPP jasa
                }

                if (! $garansiGratis && $partDpp > 0) {
                    $lines[] = ['akun_kode' => '410-01', 'debit' => 0, 'kredit' => $partDpp]; // Pendapatan penjualan sparepart = DPP part
                }

                // [F-20] PPN Keluaran 220-01 — liabilitas pajak diakui saat selesai.
                foreach (app(PajakService::class)->jurnalLines($ppnNominal, $noJurnal, (int) $tiket->cabang_id, (int) (auth()->id() ?? 0)) as $ppnLine) {
                    $lines[] = $ppnLine;
                }
                if ($totalHpp > 0) {
                    $lines[] = ['akun_kode' => '510-02', 'debit' => $totalHpp, 'kredit' => 0]; // HPP sparepart
                    $lines[] = ['akun_kode' => '130-01', 'debit' => 0, 'kredit' => $totalHpp]; // Persediaan turun (biaya perolehan)
                }

                $jurnalService->post(
                    noJurnal: $noJurnal,
                    tanggal: now(),
                    sumber: 'servis',
                    lines: $lines,
                    deskripsi: $garansiGratis
                        ? "Jurnal servis garansi gratis {$tiket->no_tiket}"
                        : "Jurnal servis {$tiket->no_tiket}",
                    cabangId: $tiket->cabang_id,
                    userId: auth()->id(),
                    referensiTipe: TiketServis::class,
                    referensiId: $tiket->id,
                    // [T-01] Kunci idempotensi stabil per tiket: ikat ke unique
                    // index jurnal_header (cabang_key, idempotency_key) sehingga
                    // posting ganda ditegakkan MESIN DB, bukan hanya cek aplikasi.
                    idempotencyKey: 'servis:'.$tiket->id,
                );

                // [SUBLEDGER-SYNC] Catat piutang servis ke subledger piutang agar selaras dengan akun 120-01
                // (perbaikan garansi gratis tidak menghasilkan piutang)
                if (! $garansiGratis && $tiket->pelanggan_id && Schema::hasTable('piutang')) {
                    $existingPiutang = $this->piutangServis($tiket);
                    if (! $existingPiutang) {
                        $countPiutang = Piutang::where('cabang_id', $tiket->cabang_id)
                            ->whereDate('created_at', now()->toDateString())
                            ->count() + 1;
                        Piutang::create([
                            'no_piutang' => sprintf('AR-SRV-%s-%04d', now()->format('Ymd'), $countPiutang),
                            'pelanggan_id' => $tiket->pelanggan_id,
                            'transaksi_id' => $tiket->transaksi_id,
                            'cabang_id' => $tiket->cabang_id,
                            'jumlah' => $totalAkhir,
                            'jumlah_dibayar' => 0,
                            'jatuh_tempo' => now()->addDays(14)->toDateString(),
                            'status' => 'belum_lunas',
                            'keterangan' => "Piutang Servis {$tiket->no_tiket} ({$tiket->jenis_hp})",
                            // [P1-3/T-03] Referensi eksplisit — matching pelunasan
                            // tidak lagi bergantung pada keterangan LIKE.
                            'referensi_tipe' => TiketServis::class,
                            'referensi_id' => $tiket->id,
                        ]);
                    }
                }

                // Komisi reseller: jika servis milik reseller, hitung komisi
                if (! $garansiGratis && $tiket->pelanggan?->is_reseller) {
                    $komisiService = app(KomisiService::class);
                    $komisiService->hitungKomisiDariItems(
                        $tiket->pelanggan,
                        [
                            [
                                'kategori' => 'Servis',
                                'subtotal' => $jasaDpp,
                                'jumlah' => 1,
                            ],
                        ],
                        [
                            'jumlah_transaksi' => $totalAkhir,
                            'keterangan' => 'Komisi dari servis '.$tiket->no_tiket,
                        ]
                    );
                }

                // [F3-8c] Komisi multi-aktor trigger tiket_servis (teknisi via
                // engine baru; reseller servis tetap alur lama di atas — idempotent)
                // [Komplain garansi] Perbaikan gratis: TANPA komisi & bagi hasil.
                if (! $garansiGratis) {
                    app(KomisiService::class)->hitungKomisiMultiAktor('tiket_servis', ['tiket_servis_id' => $tiket->id]);

                    // [BH] Bagi hasil jasa teknisi non-gaji — accru 1 baris per tiket
                    // (idempoten). Teknisi bagi hasil sudah dikecualikan dari komisi
                    // (engine + legacy) supaya satu tiket tidak dibayar dua kali.
                    app(BagiHasilService::class)->accru($tiket);
                }

                // [Voucher goodwill] potong & tandai voucher yang dipakai di
                // servis ini (redeem otomatis, sekali, tercatat).
                if ($diskonVoucher > 0) {
                    $voucher = Voucher::where('pelanggan_id', $tiket->pelanggan_id)
                        ->where('status', 'aktif')
                        ->where('sisa', '>', 0)
                        ->where(fn ($q) => $q->whereNull('expired_at')->orWhere('expired_at', '>', now()))
                        ->where(fn ($q) => $q->whereNull('tiket_servis_id')->orWhere('tiket_servis_id', '!=', $tiket->id))
                        ->orderBy('expired_at')
                        ->first();

                    if ($voucher) {
                        $voucher->sisa = max(0, round((float) $voucher->sisa - $diskonVoucher, 2));
                        $voucher->status = $voucher->sisa <= 0 ? 'terpakai' : 'aktif';
                        $voucher->used_at = now();
                        $voucher->used_tiket_id = $tiket->id;
                        $voucher->save();
                    }
                }
            }
        } catch (\Throwable $e) {
            // [B-10a / P0-4] Fail-closed: catat untuk investigasi, lalu lempar
            // lagi. `updateStatus()` membungkus status + side effect dalam satu
            // DB::transaction sehingga jurnal gagal = status TIDAK berubah.
            Log::error("Jurnal otomatis servis gagal: {$e->getMessage()}", [
                'tiket' => $tiket->no_tiket,
            ]);

            throw new \RuntimeException(
                "Jurnal servis {$tiket->no_tiket} gagal diposting ({$e->getMessage()}). Status tidak diubah.",
                0,
                $e
            );
        }

        // [Komplain garansi] Perbaikan gratis: LUNAS OTOMATIS saat selesai
        // (setelah persetujuan regulator) — tanpa piutang & tanpa tagihan.
        if ($garansiGratis) {
            $tiket->update([
                'status_pembayaran' => 'lunas',
                'tanggal_bayar' => now(),
                'metode_pembayaran' => 'garansi',
            ]);
        }
    }

    private function onDiambil(TiketServis $tiket): void
    {
        $tiket->update(['tanggal_diambil' => now()]);
    }

    private function logStatus(
        TiketServis $tiket,
        ?string $dari,
        string $ke,
        ?User $user,
        string $aksi,
        string $alasan
    ): void {
        ServisStatusLog::create([
            'tiket_servis_id' => $tiket->id,
            'status_dari' => $dari,
            'status_ke' => $ke,
            'user_id' => $user?->id,
            'aksi' => $aksi,
            'alasan' => $alasan,
        ]);

        // Audit: override status wajib tercatat (PRD §6)
        if ($aksi === 'override') {
            app(AuditService::class)->catat(
                'TiketServis', 'override', $tiket->id,
                "Override status {$dari} → {$ke} pada {$tiket->no_tiket}: {$alasan}",
                ['status' => $dari], ['status' => $ke]
            );
        }

        // [P1-2/T-02] Aksi otomatis sistem selalu tercatat eksplisit sebagai
        // aktor SISTEM (bukan dikunci ke user acak) — ISO 9001 §7.5.3.
        if ($aksi === 'auto_batal_sistem') {
            app(AuditService::class)->catat(
                'TiketServis', 'auto_batal_sistem', $tiket->id,
                "Sistem (scheduler SLA) membatalkan otomatis {$tiket->no_tiket}: {$alasan}",
                ['status' => $dari], ['status' => $ke]
            );
        }
    }
}
