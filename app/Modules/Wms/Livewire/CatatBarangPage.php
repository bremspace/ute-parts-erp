<?php

namespace App\Modules\Wms\Livewire;

use App\Models\CatatBarang;
use App\Modules\Wms\Models\Supplier;
use App\Modules\Wms\Services\ScanResolverService;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

/** Catat cepat barang: scan/ketik barcode, jumlah, supplier. */
class CatatBarangPage extends Component
{
    public string $barcode = '';

    public string $namaBarang = '';

    public float|string $jumlah = 1;

    public ?int $supplierId = null;

    public string $catatan = '';

    public array $hasil = ['found' => false];

    public string $statusPesan = '';

    public function updatedBarcode(): void
    {
        if (strlen(trim($this->barcode)) >= 3) {
            $this->resolveBarcode();
        }
    }

    public function resolveBarcode(): void
    {
        $this->hasil = app(ScanResolverService::class)->resolveProduct($this->barcode);
        if ($this->hasil['found'] ?? false) {
            $produk = $this->hasil['produk'];
            $this->namaBarang = $produk?->nama ?: $this->namaBarang;
            if (! empty($produk?->supplier_id)) {
                $this->supplierId = (int) $produk->supplier_id;
            }
            $this->statusPesan = 'Barang dikenali: '.$this->namaBarang;
        } else {
            $this->statusPesan = 'Barcode belum terdaftar. Isi nama barang manual.';
        }
    }

    public function tambah(): void
    {
        $this->validate([
            'barcode' => 'required|string|max:100',
            'namaBarang' => 'required|string|max:255',
            'jumlah' => 'required|numeric|min:0.01',
            'supplierId' => 'nullable|exists:supplier,id',
            'catatan' => 'nullable|string|max:500',
        ], [
            'barcode.required' => 'Barcode / kode barang wajib diisi.',
            'namaBarang.required' => 'Nama barang wajib diisi.',
            'jumlah.min' => 'Jumlah minimal 0,01.',
        ]);

        CatatBarang::create([
            'cabang_id' => session('cabang_id'),
            'user_id' => auth()->id(),
            'produk_id' => $this->hasil['produk']?->id ?? null,
            'supplier_id' => $this->supplierId,
            'barcode' => trim($this->barcode),
            'nama_barang' => trim($this->namaBarang),
            'jumlah' => (float) $this->jumlah,
            'catatan' => trim($this->catatan) ?: null,
        ]);

        $this->reset(['barcode', 'namaBarang', 'jumlah', 'catatan', 'hasil', 'statusPesan']);
        $this->jumlah = 1;
        $this->supplierId = null;
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Barang tercatat.']);
    }

    public function hapus(int $id): void
    {
        CatatBarang::where('id', $id)
            ->when(session('cabang_id'), fn ($q) => $q->where('cabang_id', session('cabang_id')))
            ->delete();
    }

    public function bersihkanSemua(): void
    {
        CatatBarang::when(session('cabang_id'), fn ($q) => $q->where('cabang_id', session('cabang_id')))->delete();
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Daftar catatan barang dikosongkan.']);
    }

    public function render()
    {
        $query = CatatBarang::with(['produk', 'supplier', 'user'])
            ->when(session('cabang_id'), fn ($q) => $q->where('cabang_id', session('cabang_id')))
            ->latest();

        return view('modules.wms.livewire.catat-barang', [
            'entries' => (clone $query)->limit(100)->get(),
            'totalJumlah' => (clone $query)->sum('jumlah'),
            'suppliers' => Supplier::where('is_active', true)->orderBy('nama')->get(),
        ])->layout('layouts.backoffice', ['header' => 'Catat Barang']);
    }
}
