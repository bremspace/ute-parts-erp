<?php

namespace App\Modules\Notifikasi\Services;

use App\Models\User;
use App\Modules\Crm\Services\KonfigurasiService;
use Spatie\Permission\Models\Role;

/**
 * Broadcast masuk barang ke penerima yang dicentang di SettingsRbac → Template WA.
 * Penerima = kumpulan user + role; tetap lewat NotificationService (queue).
 */
class BroadcastMasukBarangService
{
    public const CONFIG_KEY = 'broadcast_masuk_barang_penerima';

    public function __construct(
        private readonly NotificationService $notifikasi,
        private readonly WaTemplateService $template,
        private readonly KonfigurasiService $konfigurasi,
    ) {}

    /** @return array{roles: array<int, string>, user_ids: array<int, int>} */
    public function penerima(string $event): array
    {
        $cfg = $this->konfigurasi->get(self::CONFIG_KEY, []);
        $eventCfg = is_array($cfg[$event] ?? null) ? $cfg[$event] : [];

        return [
            'roles' => array_values(array_filter(array_map('strval', (array) ($eventCfg['roles'] ?? [])))),
            'user_ids' => array_values(array_filter(array_map('intval', (array) ($eventCfg['user_ids'] ?? [])))),
        ];
    }

    public function simpanPenerima(string $event, array $roles, array $userIds): void
    {
        $cfg = $this->konfigurasi->get(self::CONFIG_KEY, []);
        if (! is_array($cfg)) {
            $cfg = [];
        }

        $cfg[$event] = [
            'roles' => array_values(array_unique(array_filter(array_map('strval', $roles)))),
            'user_ids' => array_values(array_unique(array_filter(array_map('intval', $userIds)))),
        ];

        $this->konfigurasi->set(self::CONFIG_KEY, $cfg, 'Penerima broadcast masuk barang');
    }

    /** @param array<string, mixed> $vars */
    public function kirim(string $event, array $vars, ?int $cabangId = null): void
    {
        if (! in_array($event, ['barang_baru', 'stok_masuk'], true)
            || ! $this->template->isEnabled($event)) {
            return;
        }

        $penerima = $this->penerima($event);
        if ($penerima['roles'] === [] && $penerima['user_ids'] === []) {
            return;
        }

        $users = collect();
        if ($penerima['roles'] !== []) {
            $roles = Role::query()->whereIn('name', $penerima['roles'])->pluck('name')->all();
            if ($roles !== []) {
                $users = $users->merge(User::role($roles)->where('is_active', true)->get());
            }
        }
        if ($penerima['user_ids'] !== []) {
            $users = $users->merge(User::whereIn('id', $penerima['user_ids'])->where('is_active', true)->get());
        }
        $users = $users->unique('id')->values();

        if ($users->isEmpty()) {
            return;
        }

        $meta = $this->template->event($event);
        $judul = ($meta['label'] ?? 'Masuk barang').': '.($vars['nama_produk'] ?? '');
        $isi = $this->template->render($event, $vars);
        $nomorTerkirim = [];

        foreach ($users as $user) {
            $this->notifikasi->kirim('inapp', null, $judul, $isi, [
                'audience' => 'staf',
                'user_id' => $user->id,
                'cabang_id' => $cabangId,
                'kategori' => 'stok',
            ]);

            $nomor = WhatsAppGatewayService::nomorInternasional($user->phone);
            if (! $nomor || isset($nomorTerkirim[$nomor])) {
                continue;
            }
            $nomorTerkirim[$nomor] = true;

            $this->notifikasi->kirim('wa', $nomor, $judul, '', [
                'audience' => 'staf',
                'user_id' => $user->id,
                'cabang_id' => $cabangId,
                'kategori' => 'stok',
                'wa_template' => $event,
                'wa_vars' => $vars,
            ]);
        }
    }

    /** Ringkasan untuk import Excel: satu pesan, bukan satu per SKU. */
    public function kirimRingkasan(string $event, int $jumlahProduk, int $totalQty, ?int $cabangId = null): void
    {
        if (! in_array($event, ['barang_baru', 'stok_masuk'], true)
            || ! $this->template->isEnabled($event)) {
            return;
        }

        $qtyLabel = $totalQty > 0 ? $totalQty.' pcs' : '-';

        $this->kirim($event, [
            'nama_produk' => $jumlahProduk.' produk',
            'sku' => '-',
            'kategori' => '-',
            'stok_awal' => $qtyLabel,
            'selisih' => $qtyLabel,
            'stok_sebelum' => '-',
            'stok_sesudah' => '-',
            'sumber' => $event === 'barang_baru' ? 'Import Excel / Produk baru' : 'Penyesuaian stok',
            'nama_cabang' => '-',
        ], $cabangId);
    }
}
