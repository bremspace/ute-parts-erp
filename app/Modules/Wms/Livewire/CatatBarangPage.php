<?php

namespace App\Modules\Wms\Livewire;

use App\Models\CatatBarang;
use App\Models\CatatBarangHeader;
use App\Modules\Wms\Exports\CatatBarangExport;
use App\Modules\Wms\Models\StokItem;
use App\Modules\Wms\Services\ScanResolverService;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;

/** Catat barang model header–detail: header keterangan/operator, detail hasil scan. */
class CatatBarangPage extends Component
{
    public const KOLOM = [
        'tanggal' => 'Waktu',
        'barcode' => 'Barcode',
        'nama_barang' => 'Nama Barang',
        'jumlah' => 'Jumlah',
        'harga_beli' => 'Harga Beli',
        'supplier' => 'Supplier',
        'rak' => 'No Rak',
        'tujuan' => 'Tujuan',
    ];

    public ?int $activeHeaderId = null;

    public string $keterangan = '';

    public array $kolomExport = [];

    public string $barcode = '';

    public float|string $jumlah = 1;

    public bool $gabungkan = true;

    public string $tujuan = 'catat';

    public array $hasil = ['found' => false];

    public string $namaTerdeteksi = '';

    public string $statusPesan = '';

    public function mount(): void
    {
        $this->kolomExport = $this->defaultKolom();
    }

    public function buatHeader(): void
    {
        $this->validate(['keterangan' => 'required|string|max:1000'], [
            'keterangan.required' => 'Keterangan wajib diisi.',
        ]);

        $header = CatatBarangHeader::create([
            'cabang_id' => session('cabang_id'),
            'user_id' => auth()->id(),
            'keterangan' => trim($this->keterangan),
            'tanggal' => now(),
            'status' => 'draft',
            'kolom_export' => array_keys($this->defaultKolom()),
        ]);

        $this->activeHeaderId = $header->id;
        $this->resetScan();
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Catatan baru dibuat. Silakan scan barang.']);
    }

    public function simpanHeader(): void
    {
        $header = $this->header();
        if (! $header || $header->status === 'selesai') {
            return;
        }

        $this->validate(['keterangan' => 'required|string|max:1000'], [
            'keterangan.required' => 'Keterangan wajib diisi.',
        ]);

        $header->update([
            'keterangan' => trim($this->keterangan),
            'kolom_export' => $this->selectedColumns(),
        ]);
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Catatan & kolom export disimpan.']);
    }

    public function bukaHeader(int $id): void
    {
        $header = CatatBarangHeader::when(session('cabang_id'), fn ($q) => $q->where('cabang_id', session('cabang_id')))->findOrFail($id);
        $this->activeHeaderId = $header->id;
        $this->keterangan = $header->keterangan;
        $this->kolomExport = $this->normalizeKolom($header->kolom_export ?? []);
        $this->resetScan();
    }

    public function kembali(): void
    {
        $this->activeHeaderId = null;
        $this->keterangan = '';
        $this->kolomExport = $this->defaultKolom();
        $this->resetScan();
    }

    public function tambahBarang(): void
    {
        $header = $this->header();
        if (! $header || $header->status === 'selesai') {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Catatan tidak aktif atau sudah selesai.']);

            return;
        }

        $this->validate([
            'barcode' => 'required|string|max:100',
            'jumlah' => 'required|numeric|min:0.01',
            'tujuan' => 'required|in:catat,retur',
        ], [
            'barcode.required' => 'Barcode / kode barang wajib diisi.',
            'jumlah.min' => 'Jumlah minimal 0,01.',
        ]);

        $barcode = trim($this->barcode);
        $resolver = app(ScanResolverService::class);
        $this->hasil = $resolver->resolveProduct($barcode);
        $produk = $this->hasil['found'] ?? false ? $this->hasil['produk'] : null;

        $this->namaTerdeteksi = $produk?->nama ?: '';
        $hargaBeli = (float) ($produk?->harga_beli ?? 0);
        $supplierId = $produk?->supplier_id ? (int) $produk->supplier_id : null;
        $rakId = $produk
            ? StokItem::where('produk_id', $produk->id)->whereNotNull('rak_id')->value('rak_id')
            : null;
        $nama = $produk?->nama ?: $barcode;

        if ($this->gabungkan) {
            $existing = CatatBarang::where('catat_barang_header_id', $header->id)
                ->where('barcode', $barcode)
                ->whereRaw('supplier_id <=> ?', [$supplierId])
                ->whereRaw('rak_id <=> ?', [$rakId])
                ->where('tujuan', $this->tujuan)
                ->first();
            if ($existing) {
                $existing->increment('jumlah', (float) $this->jumlah);
                $this->resetScan();
                $this->dispatch('alert', ['type' => 'success', 'message' => 'Jumlah barang digabung.']);

                return;
            }
        }

        CatatBarang::create([
            'catat_barang_header_id' => $header->id,
            'cabang_id' => $header->cabang_id,
            'user_id' => auth()->id(),
            'produk_id' => $produk?->id,
            'supplier_id' => $supplierId,
            'rak_id' => $rakId,
            'tujuan' => $this->tujuan,
            'barcode' => $barcode,
            'nama_barang' => $nama,
            'jumlah' => (float) $this->jumlah,
            'harga_beli' => $hargaBeli,
        ]);

        $this->resetScan();
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Barang tercatat.']);
    }

    public function hapusDetail(int $id): void
    {
        $header = $this->header();
        if (! $header || $header->status === 'selesai') {
            return;
        }
        $header->details()->where('id', $id)->delete();
    }

    public function selesaikan(): void
    {
        $header = $this->header();
        if (! $header || $header->status === 'selesai') {
            return;
        }
        $this->simpanHeader();
        $header->update(['status' => 'selesai', 'selesai_at' => now()]);
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Catatan selesai.']);
    }

    public function exportExcel()
    {
        $header = $this->header();
        if (! $header) {
            return null;
        }

        $kolom = $this->selectedColumns();
        $headings = [];
        foreach ($kolom as $key) {
            $headings[] = self::KOLOM[$key] ?? $key;
        }
        $rows = $header->details()->with(['supplier', 'rak'])->get()->map(function ($d) use ($kolom) {
            $values = [
                'tanggal' => optional($d->created_at)->format('d M Y H:i'),
                'barcode' => $d->barcode,
                'nama_barang' => $d->nama_barang,
                'jumlah' => (float) $d->jumlah,
                'harga_beli' => (float) $d->harga_beli,
                'supplier' => $d->supplier?->nama ?: '-',
                'rak' => $d->rak?->nama ?: '-',
                'tujuan' => $d->tujuan === 'retur' ? 'Retur Supplier' : 'Catat Biasa',
            ];
            $out = [];
            foreach ($kolom as $key) {
                $out[$key] = $values[$key] ?? '-';
            }

            return $out;
        });

        return Excel::download(
            new CatatBarangExport($rows, $headings),
            'catat-barang-'.$header->id.'-'.now()->format('Ymd-His').'.xlsx'
        );
    }

    private function header(): ?CatatBarangHeader
    {
        if (! $this->activeHeaderId) {
            return null;
        }

        return CatatBarangHeader::when(session('cabang_id'), fn ($q) => $q->where('cabang_id', session('cabang_id')))
            ->find($this->activeHeaderId);
    }

    private function defaultKolom(): array
    {
        $out = [];
        foreach (array_keys(self::KOLOM) as $key) {
            $out[$key] = true;
        }

        return $out;
    }

    private function normalizeKolom(array $kolom): array
    {
        $out = $this->defaultKolom();
        if ($kolom !== [] && array_is_list($kolom)) {
            foreach ($out as $key => $v) {
                $out[$key] = in_array($key, $kolom, true);
            }

            return $out;
        }

        return array_merge($out, $kolom);
    }

    private function selectedColumns(): array
    {
        return array_values(array_filter($this->kolomExport, fn ($v) => (bool) $v));
    }

    private function resetScan(): void
    {
        $this->reset(['barcode', 'jumlah', 'hasil', 'namaTerdeteksi', 'statusPesan']);
        $this->jumlah = 1;
    }

    public function render()
    {
        $headers = CatatBarangHeader::with(['user', 'cabang'])
            ->withCount('details')
            ->when(session('cabang_id'), fn ($q) => $q->where('cabang_id', session('cabang_id')))
            ->latest()->limit(100)->get();
        $header = $this->header();
        $details = $header
            ? $header->details()->with(['supplier', 'rak'])->latest()->get()
            : collect();

        return view('modules.wms.livewire.catat-barang', [
            'headers' => $headers,
            'header' => $header,
            'details' => $details,
            'totalJumlah' => $details->sum('jumlah'),
            'totalNilai' => $details->sum(fn ($d) => (float) $d->jumlah * (float) $d->harga_beli),
            'kolomTersedia' => self::KOLOM,
        ])->layout('layouts.backoffice', ['header' => 'Catat Barang']);
    }
}
