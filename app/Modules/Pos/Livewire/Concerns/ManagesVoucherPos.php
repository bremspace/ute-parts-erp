<?php

namespace App\Modules\Pos\Livewire\Concerns;

use App\Modules\Crm\Services\VoucherService;
use App\Modules\Wms\Models\Produk;

trait ManagesVoucherPos
{
    public string $voucherKodeInput = '';

    public string $voucherKodeAktif = '';

    public ?int $voucherCampaignId = null;

    public ?int $voucherCodeId = null;

    public float $diskonVoucher = 0.0;

    public string $voucherKlaimNama = '';

    public string $voucherKlaimTelepon = '';

    public bool $showVoucherIdentitasModal = false;

    public function terapkanVoucher(?string $kode = null): void
    {
        $targetKode = trim((string) ($kode ?? $this->voucherKodeInput));
        if ($targetKode === '') {
            $this->dispatch('alert', ['type' => 'warning', 'message' => 'Masukkan atau scan kode voucher terlebih dahulu.']);

            return;
        }

        if (empty($this->cart)) {
            $this->dispatch('alert', ['type' => 'warning', 'message' => 'Tambahkan produk ke keranjang sebelum memakai voucher.']);

            return;
        }

        $res = app(VoucherService::class)->validateAndCalculate($targetKode, $this->buildVoucherContext());

        if (! $res['valid']) {
            if ($res['butuh_identitas_non_member']) {
                $this->voucherKodeInput = app(VoucherService::class)->normalisasiKode($targetKode);
                $this->showVoucherIdentitasModal = true;

                return;
            }

            $this->dispatch('alert', ['type' => 'error', 'message' => $res['message']]);

            return;
        }

        $this->voucherKodeAktif = $res['code']->kode;
        $this->voucherKodeInput = $res['code']->kode;
        $this->voucherCampaignId = $res['campaign']->id;
        $this->voucherCodeId = $res['code']->id;
        $this->diskonVoucher = (float) $res['nilai_diskon'];
        $this->showVoucherIdentitasModal = false;

        $this->resetComputedTotals();
        $this->recalcPajak();

        $this->dispatch('alert', ['type' => 'success', 'message' => $res['message']]);
    }

    public function konfirmasiIdentitasVoucher(): void
    {
        if (trim($this->voucherKlaimNama) === '' || trim($this->voucherKlaimTelepon) === '') {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Nama dan Nomor HP/WA wajib diisi untuk klaim voucher non-member.']);

            return;
        }

        $this->terapkanVoucher($this->voucherKodeInput);
    }

    public function hapusVoucher(): void
    {
        $this->resetVoucherState();
        $this->resetComputedTotals();
        $this->recalcPajak();
        $this->dispatch('alert', ['type' => 'info', 'message' => 'Voucher dihapus dari transaksi.']);
    }

    protected function resetVoucherState(): void
    {
        $this->voucherKodeInput = '';
        $this->voucherKodeAktif = '';
        $this->voucherCampaignId = null;
        $this->voucherCodeId = null;
        $this->diskonVoucher = 0.0;
        $this->voucherKlaimNama = '';
        $this->voucherKlaimTelepon = '';
        $this->showVoucherIdentitasModal = false;
    }

    protected function revalidasiVoucherAktif(): void
    {
        if ($this->voucherKodeAktif === '') {
            return;
        }

        if (empty($this->cart)) {
            $this->resetVoucherState();

            return;
        }

        $res = app(VoucherService::class)->validateAndCalculate($this->voucherKodeAktif, $this->buildVoucherContext());
        if (! $res['valid']) {
            $msg = $res['message'];
            $this->resetVoucherState();
            $this->dispatch('alert', ['type' => 'warning', 'message' => "Voucher dilepas: {$msg}"]);

            return;
        }

        $this->diskonVoucher = (float) $res['nilai_diskon'];
    }

    /** @return array<string, mixed> */
    protected function buildVoucherContext(): array
    {
        $produkIds = array_values(array_unique(array_filter(array_column($this->cart, 'produk_id'))));
        $kategoriMap = $produkIds !== []
            ? Produk::whereIn('id', $produkIds)->pluck('kategori_id', 'id')->all()
            : [];

        $items = [];
        foreach ($this->cart as $it) {
            $pid = (int) ($it['produk_id'] ?? 0);
            $items[] = [
                'produk_id' => $pid,
                'kategori_id' => $kategoriMap[$pid] ?? null,
                'subtotal' => (float) ($it['subtotal'] ?? 0),
            ];
        }

        return [
            'kanal' => 'pos',
            'cabang_id' => session('cabang_id'),
            'pelanggan_id' => $this->selectedCustomerId,
            'klaim_nama' => $this->voucherKlaimNama,
            'klaim_telepon' => $this->voucherKlaimTelepon,
            'items' => $items,
            'subtotal' => (float) $this->getSubtotalProperty(),
            'has_tier_discount' => $this->getDiskonTierTotalProperty() > 0,
            'has_partai_discount' => $this->diskonPartai > 0,
            'has_poin_discount' => $this->diskonPoin > 0,
        ];
    }
}
