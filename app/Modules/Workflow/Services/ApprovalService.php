<?php

namespace App\Modules\Workflow\Services;

use App\Models\User;
use App\Modules\Akunting\Models\JurnalHeader;
use App\Modules\Crm\Models\Pelanggan;
use App\Modules\Crm\Models\VoucherCampaign;
use App\Modules\Crm\Services\PelangganService;
use App\Modules\Notifikasi\Services\NotificationService;
use App\Modules\Notifikasi\Services\WaTemplateService;
use App\Modules\Pos\Models\ReturnPenjualan;
use App\Modules\Pos\Services\KasSesiState;
use App\Modules\Pos\Services\ReturnPenjualanService;
use App\Modules\Wms\Models\Grn;
use App\Modules\Wms\Models\PurchaseOrder;
use App\Modules\Wms\Models\ReturnPembelian;
use App\Modules\Wms\Services\CycleCountService;
use App\Modules\Wms\Services\GrnService;
use App\Modules\Wms\Services\ReturnPembelianService;
use App\Modules\Workflow\Models\ApprovalRequest;
use App\Modules\Workflow\Models\ApprovalRule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class ApprovalService
{
    /**
     * [F1-1] Normalisasi action → status PRD: pending / disetujui / ditolak.
     * Alias lama 'approved'/'rejected' tetap diterima (konsumen API lama).
     */
    public static function normalisasiStatus(string $action): string
    {
        return in_array($action, ['approved', 'disetujui', 'setuju', 'setujui'], true)
            ? 'disetujui'
            : 'ditolak';
    }

    /**
     * Resolver user pemohon untuk auto-fire observer (tanpa konteks request HTTP).
     */
    public static function pemohon(?int $fallback = null): ?int
    {
        if ($id = auth()->id()) {
            return $id;
        }

        if ($fallback) {
            return $fallback;
        }

        return User::whereHas('roles', fn ($q) => $q->where('name', 'super-admin'))->orderBy('id')->value('id')
            ?? User::orderBy('id')->value('id');
    }

    public function ajukan(string $entityType, int $entityId, int|string|null $cabangId, array $payload, int $requestedBy): ?ApprovalRequest
    {
        $amount = isset($payload['amount']) ? (float) $payload['amount'] : null;

        // Level terendah yang cocok (multi-level: L1 diajukan dulu)
        $rule = $this->cariRule($entityType, $cabangId, $amount, 1);

        if (! $rule) {
            return null; // tidak perlu approval
        }

        // Idempoten: satu request per (entity, rule). Untuk member, request
        // lama yang ditolak/disetujui dibuka lagi di bawah — kalau tidak,
        // akun baru jadi pending selamanya tanpa antrean approval aktif.
        $existing = ApprovalRequest::where('entity_type', $entityType)
            ->where('entity_id', $entityId)
            ->where('approval_rule_id', $rule->id)
            ->first();

        if ($existing) {
            // Pendaftaran ulang: buka lagi request lama yang sudah ditolak/disetujui.
            // DB punya unique (entity_type, entity_id, rule) — tidak boleh insert baris baru.
            if ($entityType === 'member' && $existing->status !== 'pending') {
                $existing->update([
                    'status' => 'pending',
                    'payload_json' => $payload,
                    'requested_by' => $requestedBy,
                    'actioned_by' => null,
                    'actioned_at' => null,
                    'catatan' => null,
                ]);

                $this->notifikasiRole(
                    $rule->approver_role,
                    "Permintaan approval {$entityType} #{$entityId} diajukan ulang",
                    'Amount Rp '.number_format((float) ($payload['amount'] ?? 0), 0, ',', '.')
                        ." menunggu persetujuan Anda (level {$rule->level}).",
                    [
                        'approval_request_id' => $existing->id,
                        'entity_type' => $entityType,
                        'entity_id' => $entityId,
                        'amount' => $amount,
                        'requested_by' => $requestedBy,
                    ]
                );
            }

            return $existing;
        }

        return DB::transaction(function () use ($rule, $entityType, $entityId, $cabangId, $payload, $requestedBy, $amount) {
            $request = ApprovalRequest::create([
                'approval_rule_id' => $rule->id,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'cabang_id' => $cabangId !== null && $cabangId !== '' ? (int) $cabangId : null,
                'payload_json' => $payload,
                'status' => 'pending',
                'requested_by' => $requestedBy,
                'approver_role' => $rule->approver_role,
            ]);

            // Notifikasi approver via queue (PRD §5.2 — dilarang sync)
            $this->notifikasiRole(
                $rule->approver_role,
                "Permintaan approval {$entityType} #{$entityId}",
                'Amount Rp '.number_format((float) ($payload['amount'] ?? 0), 0, ',', '.')
                    ." menunggu persetujuan Anda (level {$rule->level}).",
                [
                    'approval_request_id' => $request->id,
                    'entity_type' => $entityType,
                    'entity_id' => $entityId,
                    'amount' => $amount,
                    'requested_by' => $requestedBy,
                ]
            );

            return $request;
        });
    }

    public function proses(int $requestId, string $action, int $actionedBy, ?string $catatan = null, array $options = []): ApprovalRequest
    {
        $request = ApprovalRequest::with('rule')->findOrFail($requestId);

        if ($request->status !== 'pending') {
            throw ValidationException::withMessages(['msg' => 'Request sudah diproses']);
        }

        // [KAS-LACI] Validasi hak approval:
        // 1. Memiliki approver_role snapshot
        // 2. ATAU permission approve-workflow
        // 3. ATAU role super-admin / owner (bisa approve semua request)
        // 4. ATAU bila entity_type == 'selisih_kas' dan rule mengizinkan admin-toko
        $user = User::find($actionedBy);
        $hasRole = $user && ! empty($request->approver_role) && $user->hasRole($request->approver_role);
        $hasPermission = $user && $user->hasPermissionTo('approve-workflow');
        $isSuperOrOwner = $user && ($user->hasRole('super-admin') || $user->hasRole('owner'));
        $isKasApprover = $user && $request->entity_type === 'selisih_kas' && (
            $user->hasRole('admin-toko') || $user->hasRole('super-admin') || $user->hasRole('owner')
        );

        if (! ($hasRole || $hasPermission || $isSuperOrOwner || $isKasApprover)) {
            throw ValidationException::withMessages(['msg' => 'Anda tidak memiliki hak untuk menyetujui permintaan ini']);
        }

        // [FOUR-EYES PRINCIPLE] Pemohon workflow tidak boleh approve pengajuannya sendiri kecuali Super Admin / Owner
        if ($request->requested_by && $request->requested_by === $actionedBy && ! $isSuperOrOwner) {
            throw ValidationException::withMessages(['msg' => 'Prinsip 4-Mata (Four-Eyes Principle): Pemohon tidak boleh menyetujui pengajuannya sendiri.']);
        }

        $status = self::normalisasiStatus($action);

        return DB::transaction(function () use ($request, $status, $actionedBy, $catatan, $options) {
            $request->update([
                'status' => $status,
                'actioned_by' => $actionedBy,
                'actioned_at' => now(),
                'catatan' => $catatan,
            ]);

            // Multi-level: disetujui → buka request level berikutnya bila ada rule cocok
            $lanjut = false;
            if ($status === 'disetujui') {
                $lanjut = $this->lanjutLevelBerikut($request->fresh());
            }

            // Rantai selesai (semua level disetujui / ditolak) → efek entitas + kabari pemohon via queue
            if (! $lanjut) {
                $this->selesaikanEntity($request, $status, $actionedBy, $catatan, $options);

                $approver = User::find($actionedBy);
                $approverName = $approver?->name ?? 'Pemilik Otoritas';

                if ($request->entity_type === 'grn') {
                    $grn = Grn::with('purchaseOrder')->find($request->entity_id);
                    $noPo = $grn?->purchaseOrder?->no_po ?? ($request->payload_json['no_po'] ?? '-');
                    $noGrn = $grn?->no_grn ?? ($request->payload_json['no_grn'] ?? ('#'.$request->entity_id));
                    $pesan = $status === 'disetujui'
                        ? "Penerimaan barang GRN {$noGrn} (PO {$noPo}) telah DISETUJUI & DISELESAIKAN oleh {$approverName}. Pembayaran kas dan persediaan telah tercatat."
                        : "Penerimaan barang GRN {$noGrn} (PO {$noPo}) DITOLAK oleh {$approverName}".($catatan ? ': '.$catatan : '.');

                    $this->notifikasiUser(
                        $request->requested_by,
                        "GRN {$noGrn} ".($status === 'disetujui' ? 'Selesai & Disetujui' : 'Ditolak'),
                        $pesan,
                        ['approval_request_id' => $request->id, 'entity_type' => 'grn', 'entity_id' => $request->entity_id]
                    );
                } else {
                    $this->notifikasiUser(
                        $request->requested_by,
                        "Approval {$request->entity_type} #{$request->entity_id} ".($status === 'disetujui' ? 'disetujui' : 'ditolak'),
                        $status === 'disetujui'
                            ? 'Permintaan approval Anda telah DISETUJUI.'
                            : 'Permintaan approval Anda DITOLAK'.($catatan ? ': '.$catatan : '.'),
                        ['approval_request_id' => $request->id]
                    );
                }
            }

            // Otomatis selesaikan notifikasi menunggu approval untuk approver
            app(NotificationService::class)->sinkronkanStatusApproval($request);

            return $request->fresh();
        });
    }

    /**
     * Terapkan reset kata sandi pelanggan + aktifkan akun pending.
     * Dipakai baik oleh approval yang disetujui maupun oleh jalur tanpa approval rule.
     */
    public function terapkanResetPasswordPelanggan(
        Pelanggan $pelanggan,
        string $newPassword,
        int $actionedBy,
        ?string $catatan = null
    ): void {
        $update = ['password' => Hash::make($newPassword)];

        // Akun pending tidak bisa login walau kata sandinya sudah direset.
        $statusLama = (string) ($pelanggan->status ?? 'aktif');
        if (in_array($statusLama, ['pending', 'approved'], true)) {
            $update['status'] = 'aktif';
            $update['approved_at'] = now();
            $update['approved_by'] = $actionedBy;
            $update['catatan_approval'] = $catatan ?: 'Akun diaktifkan saat reset kata sandi disetujui';

            ApprovalRequest::where('entity_type', 'member')
                ->where('entity_id', $pelanggan->id)
                ->where('status', 'pending')
                ->update([
                    'status' => 'disetujui',
                    'actioned_by' => $actionedBy,
                    'actioned_at' => now(),
                    'catatan' => 'Aktivasi otomatis via reset kata sandi',
                ]);
        }

        $pelanggan->update($update);

        // Jangan pernah mengirim kata sandi baru lewat WA — hanya informasikan.
        if (! empty($pelanggan->telepon)) {
            app(NotificationService::class)->kirim(
                'wa',
                $pelanggan->telepon,
                'Kata Sandi Akun Diperbarui',
                '',
                [
                    'pelanggan_id' => $pelanggan->id,
                    'audience' => 'pelanggan',
                    'kategori' => 'membership',
                    'wa_template' => 'member_reset_password_berhasil',
                    'wa_judul' => 'Kata Sandi Akun Diperbarui',
                    'wa_vars' => [
                        'nama' => $pelanggan->nama,
                        'alasan' => $catatan ? ' Catatan: '.$catatan : '',
                        'nama_approver' => User::find($actionedBy)?->name ?? 'CS/toko',
                        'url_login' => url('/login-pelanggan'),
                    ],
                ]
            );
        }
    }

    /**
     * [F2-2] Efek samping rantai final pada entitas — hook khusus GRN & Cycle Count.
     * GRN: disetujui → GrnService finalisasi (jurnal AP + stok masuk); ditolak → status ditolak.
     * [F3-7] Cycle Count MAJOR: disetujui → CycleCountService koreksi stok; ditolak → task ditolak.
     * Idempoten di sisi service (hanya transisi dari status draft / menunggu_approval).
     */
    protected function selesaikanEntity(ApprovalRequest $request, string $status, int $actionedBy, ?string $catatan, array $options = []): void
    {
        // [Phase 2 / T-07] Delegate to dynamic registry handler first if registered
        if (app(ApprovalHandlerRegistry::class)->handle($request, $status, $actionedBy, $catatan, $options)) {
            return;
        }

        if ($request->entity_type === 'grn') {
            $grnService = app(GrnService::class);

            if ($status === 'disetujui') {
                $grnService->setujuiGrn($request->entity_id, $actionedBy, $options);
            } else {
                $grnService->tolakGrn($request->entity_id, $actionedBy, (string) $catatan);
            }

            return;
        }

        if ($request->entity_type === 'cycle_count') {
            $cycleCountService = app(CycleCountService::class);

            if ($status === 'disetujui') {
                $cycleCountService->terapkanKoreksi((int) $request->entity_id, $actionedBy);
            } else {
                $cycleCountService->tolakTask((int) $request->entity_id, $actionedBy, (string) $catatan);
            }

            return;
        }

        if ($request->entity_type === 'retur') {
            $returPenjualan = ReturnPenjualan::find($request->entity_id);
            if ($returPenjualan) {
                $service = app(ReturnPenjualanService::class);
                if ($status === 'disetujui') {
                    $service->eksekusiRetur($returPenjualan, null, $actionedBy);
                } else {
                    $service->tolakRetur($returPenjualan, $catatan);
                }
            }

            return;
        }

        if ($request->entity_type === 'retur_pembelian') {
            $returPembelian = ReturnPembelian::find($request->entity_id);
            if ($returPembelian) {
                $service = app(ReturnPembelianService::class);
                if ($status === 'disetujui') {
                    $service->eksekusiRetur($returPembelian, $actionedBy);
                } else {
                    $service->tolakRetur($returPembelian, $catatan);
                }
            }

            return;
        }

        // [KAS-LACI] Selisih kas: disetujui → finalisasi tutup kas; ditolak → reopen
        if ($request->entity_type === 'selisih_kas') {
            $kasSesiState = app(KasSesiState::class);

            if ($status === 'disetujui') {
                $kasSesiState->finalizeTutupKasApproved((int) $request->entity_id);
            } else {
                $kasSesiState->reopenKasRejected((int) $request->entity_id, $catatan);
            }

            return;
        }

        // [MEMBER APPROVAL] Pendaftaran member: disetujui → aktif (dengan penetapan kategori/tier); ditolak → status ditolak
        if ($request->entity_type === 'member') {
            $pelanggan = Pelanggan::find($request->entity_id);
            if ($pelanggan) {
                if ($status === 'disetujui') {
                    $tipeKonsumen = $options['tipe_konsumen'] ?? ($pelanggan->tipe_konsumen ?: 'retail');
                    if (! in_array($tipeKonsumen, ['retail', 'reseller', 'agen'], true)) {
                        $tipeKonsumen = 'retail';
                    }
                    $isReseller = in_array($tipeKonsumen, ['reseller', 'agen'], true);

                    $tierId = array_key_exists('tier_membership_id', $options)
                        ? (! empty($options['tier_membership_id']) ? (int) $options['tier_membership_id'] : null)
                        : $pelanggan->tier_membership_id;

                    $kodeAgen = ! empty($options['kode_agen']) ? strtoupper(trim($options['kode_agen'])) : null;
                    if ($tipeKonsumen === 'agen') {
                        if (empty($kodeAgen)) {
                            $kodeAgen = $pelanggan->kode_agen ?: app(PelangganService::class)->generateUniqueKodeAgen();
                        }
                    } else {
                        $kodeAgen = null;
                    }

                    $referralKode = ! empty($options['referral_kode'])
                        ? strtoupper(trim($options['referral_kode']))
                        : $pelanggan->referral_kode;

                    $pelanggan->update([
                        'status' => 'aktif',
                        'cabang_id' => $pelanggan->cabang_id ?? $request->cabang_id,
                        'tipe_konsumen' => $tipeKonsumen,
                        'is_reseller' => $isReseller,
                        'tier_membership_id' => $tierId,
                        'kode_agen' => $kodeAgen,
                        'referral_kode' => $referralKode,
                        'catatan_approval' => $catatan,
                        'approved_at' => now(),
                        'approved_by' => $actionedBy,
                    ]);

                    // Kabari member: akun sudah bisa dipakai login.
                    $label = match ($tipeKonsumen) {
                        'agen' => 'Agen / Mitra B2B',
                        'reseller' => 'Reseller',
                        default => 'Member Retail',
                    };

                    $pesanApproval = empty($pelanggan->password)
                        ? "Pendaftaran akun member Anda telah DISETUJUI sebagai {$label}. Akun Anda belum memiliki kata sandi—ambil kode aktivasi di CS toko lalu buat kata sandi di /aktivasi-akun."
                        : "Pendaftaran akun member Anda telah DISETUJUI sebagai {$label}. Silakan masuk dengan nomor HP dan kata sandi Anda.";

                    app(NotificationService::class)->kirim(
                        'inapp',
                        $pelanggan->telepon,
                        'Pendaftaran Akun Member Disetujui',
                        $pesanApproval,
                        [
                            'pelanggan_id' => $pelanggan->id,
                            'kategori' => 'membership',
                            'action_url' => '/login-pelanggan',
                            'cabang_id' => $request->cabang_id,
                        ]
                    );

                    if (! empty($pelanggan->telepon)) {
                        app(NotificationService::class)->kirim(
                            'wa',
                            $pelanggan->telepon,
                            'Pendaftaran Akun Member Disetujui',
                            '',
                            [
                                'pelanggan_id' => $pelanggan->id,
                                'audience' => 'pelanggan',
                                'kategori' => 'membership',
                                'cabang_id' => $request->cabang_id,
                                'wa_template' => 'member_registrasi_disetujui',
                                'wa_judul' => 'Pendaftaran Akun Member Disetujui',
                                'wa_vars' => [
                                    'nama' => $pelanggan->nama,
                                    'label' => $label,
                                    'instruksi' => empty($pelanggan->password)
                                        ? 'Akun Anda belum memiliki kata sandi. Ambil kode aktivasi di CS toko lalu buat kata sandi di halaman aktivasi akun.'
                                        : 'Silakan masuk dengan nomor HP dan kata sandi Anda.',
                                    'url_aktivasi' => url('/aktivasi-akun'),
                                    'url_login' => url('/login-pelanggan'),
                                ],
                            ]
                        );
                    }
                } else {
                    $pelanggan->update([
                        'status' => 'ditolak',
                        'catatan_approval' => $catatan,
                        'approved_at' => now(),
                        'approved_by' => $actionedBy,
                    ]);

                    app(NotificationService::class)->kirim(
                        'inapp',
                        $pelanggan->telepon,
                        'Pendaftaran Akun Member Ditolak',
                        'Pendaftaran akun member Anda DITOLAK.'.($catatan ? ' Alasan: '.$catatan : ' Silakan hubungi toko untuk informasi lebih lanjut.'),
                        [
                            'pelanggan_id' => $pelanggan->id,
                            'kategori' => 'membership',
                            'action_url' => '/login-pelanggan',
                            'cabang_id' => $request->cabang_id,
                        ]
                    );

                    if (! empty($pelanggan->telepon)) {
                        app(NotificationService::class)->kirim(
                            'wa',
                            $pelanggan->telepon,
                            'Pendaftaran Akun Member Ditolak',
                            '',
                            [
                                'pelanggan_id' => $pelanggan->id,
                                'audience' => 'pelanggan',
                                'kategori' => 'membership',
                                'cabang_id' => $request->cabang_id,
                                'wa_template' => 'member_registrasi_ditolak',
                                'wa_judul' => 'Pendaftaran Akun Member Ditolak',
                                'wa_vars' => [
                                    'nama' => $pelanggan->nama,
                                    'alasan' => $catatan ? ' Alasan: '.$catatan : '',
                                    'url' => url('/daftar-pelanggan'),
                                ],
                            ]
                        );
                    }
                }
            }

            return;
        }

        // [RESET PASSWORD PELANGGAN] Permohonan reset password konsumen toko/online
        if ($request->entity_type === 'reset_password_pelanggan') {
            $pelanggan = Pelanggan::find($request->entity_id);
            if ($pelanggan && $status === 'disetujui') {
                $newPassword = $options['new_password'] ?? ($request->payload_json['new_password'] ?? null);
                if (! empty($newPassword)) {
                    $this->terapkanResetPasswordPelanggan(
                        $pelanggan,
                        (string) $newPassword,
                        $actionedBy,
                        $catatan
                    );
                }
            }

            return;
        }

        // [ISO 9001 / ISO 27001 Maker-Checker] Jurnal Manual
        if ($request->entity_type === 'jurnal_manual') {
            $header = JurnalHeader::find($request->entity_id);
            if ($header) {
                if ($status === 'disetujui') {
                    $header->update([
                        'status_approval' => 'disetujui',
                        'approved_by_user_id' => $actionedBy,
                        'approved_at' => now(),
                        'catatan_approval' => $catatan,
                    ]);
                } else {
                    $header->update([
                        'status_approval' => 'ditolak',
                        'approved_by_user_id' => $actionedBy,
                        'approved_at' => now(),
                        'catatan_approval' => $catatan,
                    ]);
                }
            }

            return;
        }

        // [T-23] Eksekusi Approval Purchase Order di Workflow
        if ($request->entity_type === 'po') {
            $po = PurchaseOrder::find($request->entity_id);
            if ($po) {
                $userName = User::find($actionedBy)?->name ?? "User #{$actionedBy}";
                $catatanLama = $po->catatan ? $po->catatan.' | ' : '';
                if ($status === 'disetujui') {
                    $po->update([
                        'status' => 'disetujui',
                        'catatan' => $catatanLama."[Disetujui oleh {$userName}".($catatan ? ': '.$catatan : '').']',
                    ]);
                } else {
                    $po->update([
                        'status' => 'ditolak',
                        'catatan' => $catatanLama."[Ditolak oleh {$userName}".($catatan ? ': '.$catatan : '').']',
                    ]);
                }
            }

            return;
        }

        if ($request->entity_type === 'voucher_campaign') {
            $campaign = VoucherCampaign::find($request->entity_id);
            if ($campaign) {
                $campaign->update([
                    'status' => $status === 'disetujui' ? 'aktif' : 'ditolak',
                    'approved_by' => $actionedBy,
                    'approved_at' => now(),
                    'catatan_approval' => $catatan,
                ]);
            }

            return;
        }
    }

    /**
     * [F1-1 multi-level] Setelah level N disetujui, buat request level berikutnya bila ada rule cocok.
     *
     * @return bool true bila rantai masih berlanjut (ada level berikutnya)
     */
    protected function lanjutLevelBerikut(ApprovalRequest $selesai): bool
    {
        $rule = $selesai->rule;

        if (! $rule) {
            return false;
        }

        $amount = isset($selesai->payload_json['amount']) ? (float) $selesai->payload_json['amount'] : null;
        $next = $this->cariRule($selesai->entity_type, $selesai->cabang_id, $amount, $rule->level + 1);

        if (! $next) {
            return false; // tidak ada level berikutnya → rantai selesai
        }

        $exists = ApprovalRequest::where('entity_type', $selesai->entity_type)
            ->where('entity_id', $selesai->entity_id)
            ->where('approval_rule_id', $next->id)
            ->first();

        if ($exists) {
            return $exists->status === 'pending' ? true : $this->lanjutLevelBerikut($exists);
        }

        $nextRequest = ApprovalRequest::create([
            'approval_rule_id' => $next->id,
            'entity_type' => $selesai->entity_type,
            'entity_id' => $selesai->entity_id,
            'cabang_id' => $selesai->cabang_id,
            'payload_json' => $selesai->payload_json,
            'status' => 'pending',
            'requested_by' => $selesai->requested_by,
            'approver_role' => $next->approver_role,
        ]);

        $this->notifikasiRole(
            $next->approver_role,
            "Permintaan approval {$selesai->entity_type} #{$selesai->entity_id}",
            'Amount Rp '.number_format((float) ($selesai->payload_json['amount'] ?? 0), 0, ',', '.')
                ." menunggu persetujuan Anda (level {$next->level}).",
            [
                'approval_request_id' => $nextRequest->id,
                'entity_type' => $selesai->entity_type,
                'entity_id' => $selesai->entity_id,
                'amount' => (float) ($selesai->payload_json['amount'] ?? 0),
                'requested_by' => (int) $selesai->requested_by,
            ]
        );

        return true;
    }

    public function butuhApproval(string $entityType, int|string|null $cabangId, ?float $amount): bool
    {
        return $this->cariRule($entityType, $cabangId, $amount, 1) !== null;
    }

    public function adaPending(string $entityType, int $entityId): bool
    {
        return ApprovalRequest::where('entity_type', $entityType)
            ->where('entity_id', $entityId)
            ->where('status', 'pending')
            ->exists();
    }

    /**
     * Cari rule aktif paling sesuai:
     * - range amount cocok (min_amount ≤ amount ≤ max_amount, null = tanpa batas)
     * - rule cabang spesifik menang atas rule global; tanpa cabang → hanya rule global
     * - level terendah ≥ $minLevel (untuk multi-level chain)
     */
    protected function cariRule(string $entityType, int|string|null $cabangId, ?float $amount, int $minLevel): ?ApprovalRule
    {
        $cabangKey = $cabangId !== null && $cabangId !== '' ? (int) $cabangId : null;

        return ApprovalRule::where('entity_type', $entityType)
            ->where('is_aktif', true)
            ->where('level', '>=', $minLevel)
            ->when(
                $cabangKey !== null,
                fn ($q) => $q->where(fn ($sub) => $sub->where('cabang_id', $cabangKey)->orWhereNull('cabang_id')),
                fn ($q) => $q->whereNull('cabang_id')
            )
            ->when($amount !== null, fn ($q) => $q->where(function ($sub) use ($amount) {
                $sub->where(fn ($w) => $w->whereNull('min_amount')->orWhere('min_amount', '<=', $amount))
                    ->where(fn ($w) => $w->whereNull('max_amount')->orWhere('max_amount', '>=', $amount));
            }))
            ->orderBy('level')
            ->orderByRaw('(cabang_id IS NULL)') // rule cabang spesifik dulu per level
            ->first();
    }

    /**
     * Notifikasi in-app ke semua pemegang role approver — via NotificationService (queue).
     */
    protected function notifikasiRole(string $role, string $judul, string $konten, array $payload = []): void
    {
        if (! Role::where('name', $role)->exists()) {
            return;
        }

        foreach (User::role($role)->get() as $user) {
            $this->kirimInapp($user, $judul, $konten, $payload);
        }

        // Approver butuh aksi cepat — kirim WA bila punya nomor. Dedupe nomor
        // done by nomorPenerimaPeran(); satu approval_request = satu WA per nomor.
        if (! empty($payload['approval_request_id'])) {
            $request = ApprovalRequest::find($payload['approval_request_id']);
            $pembuat = User::find((int) ($payload['requested_by'] ?? 0))?->name
                ?? $request?->requestedBy?->name
                ?? '-';
            $nominal = isset($payload['amount'])
                ? 'Rp '.number_format((float) $payload['amount'], 0, ',', '.')
                : '-';

            app(WaTemplateService::class)->kirimKePeran(
                [$role],
                'approval_baru',
                'Permintaan Approval Baru',
                [
                    'judul' => $judul,
                    'jenis' => (string) ($payload['entity_type'] ?? '-'),
                    'pembuat' => $pembuat,
                    'nominal' => $nominal,
                    'url' => url('/app/approvals'),
                    'deadline' => optional($request?->created_at)->addHours(12)->format('d M Y H:i') ?: '-',
                ],
                'approval'
            );
        }
    }

    /**
     * Notifikasi in-app ke satu user (pemohon) — via NotificationService (queue).
     */
    protected function notifikasiUser(?int $userId, string $judul, string $konten, array $payload = []): void
    {
        if (! $userId) {
            return;
        }

        $user = User::find($userId);

        if ($user) {
            $this->kirimInapp($user, $judul, $konten, $payload);
        }
    }

    protected function kirimInapp(User $user, string $judul, string $konten, array $payload = []): void
    {
        // Queue (database driver + Supervisor) — PRD §5.2, dilarang dispatch sync
        app(NotificationService::class)->kirim(
            'inapp',
            $user->email,
            $judul,
            $konten,
            $payload + ['user_id' => $user->id]
        );
    }
}
