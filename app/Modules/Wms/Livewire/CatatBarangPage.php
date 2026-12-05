<?php

namespace App\Modules\Wms\Livewire;

use App\Models\CatatBarang;
use App\Modules\Wms\Exports\CatatBarangExport;
use App\Modules\Wms\Models\Rak;
use App\Modules\Wms\Models\Supplier;
use App\Modules\Wms\Services\ScanResolverService;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;

/** Catat cepat barang: scan/ketik barcode, jumlah, supplier, rak asal, tujuan retur. */
class CatatBarangPage extends Component
{
    public string $barcode = '';

    public string $konteks = '';

    public string $namaTerdeteksi = '';

    public float|string $jumlah = 1;

    public ?int $supplierId = null;

    public ?int $rakId = null;

    public string $tujuan = 'catat';

    public string $catatan = '';

    public bool $gabungkan = true;

    public array $hasil = ['found' => false];

    public string $statusPesan = '';

    public string $search = '';

    public ?int $filterSupplier = null;

    public string $filterTujuan = '';

    public ?int $filterRak = null;

    public string $dariTanggal = '';

    public string $sampaiTanggal = '';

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
            $this->namaTerdeteksi = $this->hasil['produk']?->nama ?: '';
            if (! empty($this->hasil['produk']?->supplier_id)) {
                $this->supplierId = (int) $this->hasil['produk']->supplier_id;
            }
            $this->statusPesan = 'Barang dikenali: '.$this->namaTerdeteksi;
        } else {
            $this->namaTerdeteksi = '';
            $this->statusPesan = 'Barcode belum terdaftar. Isi catatan/lokasi barang.';
        }
    }

    public function tambah(): void
    {
        $this->validate([
            'barcode' => 'required|string|max:100',
            'konteks' => 'nullable|string|max:255',
            'jumlah' => 'required|numeric|min:0.01',
            'supplierId' => 'nullable|exists:supplier,id',
            'rakId' => 'nullable|exists:rak,id',
            'tujuan' => 'required|in:catat,retur',
            'catatan' => 'nullable|string|max:500',
        ], [
            'barcode.required' => 'Barcode / kode barang wajib diisi.',
            'jumlah.min' => 'Jumlah minimal 0,01.',
        ]);

        $barcode = trim($this->barcode);
        $this->hasil = app(ScanResolverService::class)->resolveProduct($barcode);
        $nama = $this->hasil['found'] ?? false
            ? ($this->hasil['produk']?->nama ?: $barcode)
            : (trim($this->konteks) ?: $barcode);
        $catatan = trim($this->catatan) ?: (trim($this->konteks) ?: null);

        if ($this->gabungkan) {
            $existing = CatatBarang::query()
                ->when(session('cabang_id'), fn ($q) => $q->where('cabang_id', session('cabang_id')))
                ->where('barcode', $barcode)
                ->whereRaw('supplier_id <=> ?', [$this->supplierId])
                ->whereRaw('rak_id <=> ?', [$this->rakId])
                ->where('tujuan', $this->tujuan)
                ->whereRaw('catatan <=> ?', [$catatan])
                ->first();

            if ($existing) {
                $existing->increment('jumlah', (float) $this->jumlah);
                $existing->update(['nama_barang' => $nama]);
                $this->reset(['barcode', 'konteks', 'catatan', 'hasil', 'statusPesan', 'namaTerdeteksi']);
                $this->jumlah = 1;
                $this->dispatch('alert', ['type' => 'success', 'message' => 'Jumlah barang digabung.']);

                return;
            }
        }

        CatatBarang::create([
            'cabang_id' => session('cabang_id'),
            'user_id' => auth()->id(),
            'produk_id' => $this->hasil['produk']?->id ?? null,
            'supplier_id' => $this->supplierId,
            'rak_id' => $this->rakId,
            'tujuan' => $this->tujuan,
            'barcode' => $barcode,
            'nama_barang' => $nama,
            'jumlah' => (float) $this->jumlah,
            'catatan' => $catatan,
        ]);

        $this->reset(['barcode', 'konteks', 'catatan', 'hasil', 'statusPesan', 'namaTerdeteksi']);
        $this->jumlah = 1;
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Barang tercatat.']);
    }

    public function hapus(int $id): void
    {
        $this->query()->findOrFail($id)->delete();
    }

    public function bersihkanSemua(): void
    {
        $this->query()->delete();
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Daftar catatan barang dikosongkan.']);
    }

    public function exportExcel()
    {
        $rows = $this->filteredQuery()->with(['supplier', 'rak', 'user'])->get();

        return Excel::download(
            new CatatBarangExport($rows),
            'catat-barang-'.now()->format('Ymd-His').'.xlsx'
        );
    }

    private function query()
    {
        return CatatBarang::when(session('cabang_id'), fn ($q) => $q->where('cabang_id', session('cabang_id')));
    }

    private function filteredQuery()
    {
        return $this->query()
            ->with(['supplier', 'rak', 'user'])
            ->when($this->search !== '', fn ($q) => $q->where(function ($q) {
                $q->where('nama_barang', 'like', '%'.$this->search.'%')
                    ->orWhere('barcode', 'like', '%'.$this->search.'%')
                    ->orWhere('catatan', 'like', '%'.$this->search.'%');
            }))
            ->when($this->filterSupplier, fn ($q) => $q->where('supplier_id', $this->filterSupplier))
            ->when($this->filterTujuan !== '', fn ($q) => $q->where('tujuan', $this->filterTujuan))
            ->when($this->filterRak, fn ($q) => $q->where('rak_id', $this->filterRak))
            ->when($this->dariTanggal !== '', fn ($q) => $q->whereDate('created_at', '>=', $this->dariTanggal))
            ->when($this->sampaiTanggal !== '', fn ($q) => $q->whereDate('created_at', '<=', $this->sampaiTanggal))
            ->latest();
    }

    public function render()
    {
        $filtered = $this->filteredQuery();

        return view('modules.wms.livewire.catat-barang', [
            'entries' => (clone $filtered)->limit(200)->get(),
            'totalJumlah' => (clone $filtered)->sum('jumlah'),
            'suppliers' => Supplier::where('is_active', true)->orderBy('nama')->get(),
            'raks' => Rak::where('is_active', true)
                ->whereHas('gudang', fn ($q) => $q->where('cabang_id', session('cabang_id')))
                ->orderBy('nama')->get(),
            'ringkasSupplier' => (clone $filtered)
                ->reorder()
                ->select('supplier_id', DB::raw('SUM(jumlah) as total'))
                ->groupBy('supplier_id')
                ->with('supplier')
                ->get(),
        ])->layout('layouts.backoffice', ['header' => 'Catat Barang']);
    }
}
