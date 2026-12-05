<?php

namespace App\Modules\Wms\Livewire;

use App\Models\CatatBarang;
use App\Models\CatatBarangHeader;
use App\Modules\Marketplace\Services\WebKonsumenService;
use App\Modules\Wms\Exports\CatatBarangExport;
use App\Modules\Wms\Exports\CatatBarangPerSupplierExport;
use App\Modules\Wms\Models\StokItem;
use App\Modules\Wms\Services\ScanResolverService;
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
        'subtotal' => 'Subtotal',
        'supplier' => 'Supplier',
        'rak' => 'No Rak',
        'tujuan' => 'Tujuan',
        'catatan' => 'Catatan',
        'operator' => 'Operator',
    ];

    public ?int $activeHeaderId = null;

    public string $keterangan = '';

    public string $barcode = '';

    public float|string $jumlah = 1;

    public bool $gabungkan = true;

    public bool $autoEnter = false;

    public string $catatanBarang = '';

    public string $tujuan = '';

    public array $hasil = ['found' => false];

    public string $namaTerdeteksi = '';

    public string $statusPesan = '';

    public ?string $kandidatBarcode = null;

    public bool $showExportModal = false;

    public ?int $exportHeaderId = null;

    public array $exportColumns = [];

    public bool $exportPisahSupplier = false;

    public bool $exportKop = false;

    public function mount(): void
    {
        $this->exportColumns = $this->defaultExportColumns();
    }

    public function updatedBarcode(): void
    {
        $this->kandidatBarcode = null;
        if (strlen(trim($this->barcode)) < 3) {
            return;
        }

        $resolver = app(ScanResolverService::class);
        $this->hasil = $resolver->resolveProduct($this->barcode);
        if (! ($this->hasil['found'] ?? false)) {
            $tanpaNol = ltrim(trim($this->barcode), '0');
            if ($tanpaNol !== '' && $tanpaNol !== trim($this->barcode)) {
                $kandidat = $resolver->resolveProduct($tanpaNol);
                if ($kandidat['found'] ?? false) {
                    $this->hasil = $kandidat;
                    $this->kandidatBarcode = $tanpaNol;
                    $this->namaTerdeteksi = $kandidat['produk']?->nama ?: '';
                    $this->statusPesan = 'Barcode '.$this->barcode.' tidak ditemukan. Mungkin maksudnya '.$tanpaNol.' ('.$this->namaTerdeteksi.')? Setujui bila benar.';

                    return;
                }
            }
        }

        $this->namaTerdeteksi = ($this->hasil['found'] ?? false) ? ($this->hasil['produk']?->nama ?: '') : '';
        $this->statusPesan = ($this->hasil['found'] ?? false)
            ? 'Barang dikenali: '.$this->namaTerdeteksi
            : 'Barcode belum terdaftar. Isi tujuan & catatan manual.';

        if ($this->autoEnter && ($this->hasil['found'] ?? false) && $this->header() && $this->header()->status !== 'selesai') {
            $this->tambahBarang();
        }
    }

    public function terimaScan(string $code): void
    {
        $this->barcode = trim($code);
        $this->updatedBarcode();
    }

    public function setujuiKoreksi(): void
    {
        if (! $this->kandidatBarcode) {
            return;
        }
        $this->barcode = $this->kandidatBarcode;
        $this->kandidatBarcode = null;
        $this->statusPesan = 'Barcode diperbaiki menjadi '.$this->barcode.'.';
        $this->tambahBarang();
    }

    public function tolakKoreksi(): void
    {
        $this->kandidatBarcode = null;
        $this->hasil = ['found' => false];
        $this->namaTerdeteksi = '';
        $this->statusPesan = 'Koreksi dibatalkan.';
    }

    public function updatedGabungkan(): void
    {
        if ($this->gabungkan) {
            return;
        }
        $header = $this->header();
        if (! $header || $header->status === 'selesai') {
            return;
        }
        foreach ($header->details()->where('jumlah', '>', 1)->get() as $detail) {
            $this->pecahBaris($detail);
        }
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Barang berjumlah lebih dari satu dipecah per satuan.']);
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
            'kolom_export' => array_keys(self::KOLOM),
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

        $header->update(['keterangan' => trim($this->keterangan)]);
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Catatan disimpan.']);
    }

    public function bukaHeader(int $id): void
    {
        $header = CatatBarangHeader::when(session('cabang_id'), fn ($q) => $q->where('cabang_id', session('cabang_id')))->findOrFail($id);
        $this->activeHeaderId = $header->id;
        $this->keterangan = $header->keterangan;
        $this->resetScan();
    }

    public function kembali(): void
    {
        $this->activeHeaderId = null;
        $this->keterangan = '';
        $this->showExportModal = false;
        $this->exportHeaderId = null;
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
            'tujuan' => 'nullable|string|max:100',
            'catatanBarang' => 'nullable|string|max:500',
        ], [
            'barcode.required' => 'Barcode / kode barang wajib diisi.',
            'jumlah.min' => 'Jumlah minimal 0,01.',
        ]);

        if ($this->kandidatBarcode) {
            $this->dispatch('alert', ['type' => 'warning', 'message' => 'Setujui koreksi barcode terlebih dahulu.']);

            return;
        }

        $barcode = trim($this->barcode);
        $resolver = app(ScanResolverService::class);
        $this->hasil = $resolver->resolveProduct($barcode);
        if (! ($this->hasil['found'] ?? false)) {
            $tanpaNol = ltrim($barcode, '0');
            if ($tanpaNol !== '' && $tanpaNol !== $barcode) {
                $kandidat = $resolver->resolveProduct($tanpaNol);
                if ($kandidat['found'] ?? false) {
                    $this->hasil = $kandidat;
                    $this->kandidatBarcode = $tanpaNol;
                    $this->namaTerdeteksi = $kandidat['produk']?->nama ?: '';
                    $this->statusPesan = 'Mungkin maksudnya '.$tanpaNol.' ('.$this->namaTerdeteksi.')? Setujui bila benar.';

                    return;
                }
            }
        }
        $produk = ($this->hasil['found'] ?? false) ? $this->hasil['produk'] : null;
        $this->namaTerdeteksi = $produk?->nama ?: '';

        $atribut = [
            'catat_barang_header_id' => $header->id,
            'cabang_id' => $header->cabang_id,
            'user_id' => auth()->id(),
            'produk_id' => $produk?->id,
            'supplier_id' => $produk?->supplier_id ? (int) $produk->supplier_id : null,
            'rak_id' => $produk ? StokItem::where('produk_id', $produk->id)->whereNotNull('rak_id')->value('rak_id') : null,
            'tujuan' => trim($this->tujuan) ?: null,
            'barcode' => $barcode,
            'nama_barang' => $produk?->nama ?: $barcode,
            'harga_beli' => (float) ($produk?->harga_beli ?? 0),
        ];
        $catatan = trim($this->catatanBarang) ?: null;

        if ($this->gabungkan) {
            $existing = CatatBarang::where('catat_barang_header_id', $header->id)
                ->where('barcode', $barcode)
                ->whereRaw('supplier_id <=> ?', [$atribut['supplier_id']])
                ->whereRaw('rak_id <=> ?', [$atribut['rak_id']])
                ->whereRaw('tujuan <=> ?', [$atribut['tujuan']])
                ->first();
            if ($existing) {
                $existing->increment('jumlah', (float) $this->jumlah);
                $this->resetScan();
                $this->dispatch('alert', ['type' => 'success', 'message' => 'Jumlah barang digabung.']);

                return;
            }
        }

        $bagianList = $this->gabungkan
            ? [(float) $this->jumlah]
            : $this->pecahanJumlah((float) $this->jumlah);
        foreach ($bagianList as $bagian) {
            CatatBarang::create(array_merge($atribut, ['jumlah' => $bagian, 'catatan' => $this->gabungkan ? null : $catatan]));
        }

        $this->resetScan();
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Barang tercatat.']);
    }

    public function updateCatatan(int $id, string $nilai): void
    {
        $header = $this->header();
        if (! $header || $header->status === 'selesai') {
            return;
        }
        $nilai = trim($nilai);
        if (strlen($nilai) > 500) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Catatan maksimal 500 karakter.']);

            return;
        }
        $header->details()->where('id', $id)->update(['catatan' => $nilai !== '' ? $nilai : null]);
    }

    public function hapusDetail(int $id): void
    {
        $header = $this->header();
        if (! $header || $header->status === 'selesai') {
            return;
        }
        $header->details()->where('id', $id)->delete();
    }

    public function hapusHeader(int $id): void
    {
        if (! function_exists('isSuperAdminOrOwner') || ! isSuperAdminOrOwner()) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Hanya Super Admin / Owner yang bisa menghapus catatan.']);

            return;
        }
        $header = CatatBarangHeader::when(session('cabang_id'), fn ($q) => $q->where('cabang_id', session('cabang_id')))->findOrFail($id);
        $header->details()->delete();
        $header->delete();
        if ($this->activeHeaderId === $id) {
            $this->kembali();
        }
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Catatan dihapus.']);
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

    public function bukaExport(int $id): void
    {
        $header = CatatBarangHeader::when(session('cabang_id'), fn ($q) => $q->where('cabang_id', session('cabang_id')))->findOrFail($id);
        $this->exportHeaderId = $id;
        $saved = $header->kolom_export ?? [];
        foreach ($this->exportColumns as &$col) {
            $col['aktif'] = $saved === [] ? true : in_array($col['key'], $saved, true);
        }
        unset($col);
        $this->showExportModal = true;
    }

    public function tutupExport(): void
    {
        $this->showExportModal = false;
        $this->exportHeaderId = null;
    }

    public function reorderKolomExport(array $order): void
    {
        if ($order === []) {
            return;
        }
        $peta = collect($this->exportColumns)->keyBy('key');
        $sorted = [];
        foreach ($order as $key) {
            if ($peta->has($key)) {
                $sorted[] = $peta->get($key);
            }
        }
        foreach ($this->exportColumns as $col) {
            if (! in_array($col['key'], $order, true)) {
                $sorted[] = $col;
            }
        }
        $this->exportColumns = $sorted;
    }

    public function bukaPdf()
    {
        $header = $this->exportHeader();
        if (! $header) {
            return null;
        }
        $kolom = array_column(array_filter($this->exportColumns, fn ($c) => (bool) $c['aktif']), 'key');

        return $this->redirect(route('catat-barang.cetak', [
            'id' => $header->id,
            'kolom' => implode(',', $kolom),
            'kop' => $this->exportKop ? 1 : 0,
            'pisah' => $this->exportPisahSupplier ? 1 : 0,
        ]));
    }

    public function pindahKolom(string $key, string $arah): void
    {
        $index = collect($this->exportColumns)->search(fn ($c) => $c['key'] === $key);
        if ($index === false) {
            return;
        }
        $target = $arah === 'atas' ? (int) $index - 1 : (int) $index + 1;
        if ($target < 0 || $target >= count($this->exportColumns)) {
            return;
        }
        $cols = $this->exportColumns;
        [$cols[$index], $cols[$target]] = [$cols[$target], $cols[$index]];
        $this->exportColumns = array_values($cols);
    }

    public function exportExcel()
    {
        $header = $this->exportHeader();
        if (! $header) {
            return null;
        }

        $aktif = array_values(array_filter($this->exportColumns, fn ($c) => (bool) $c['aktif']));
        $headings = array_map(fn ($c) => $c['label'], $aktif);
        $identitas = $this->identitasToko();
        $semua = $header->details()->with(['supplier', 'rak', 'user'])->get()->map(fn ($d) => self::exportRow($d));

        $terfilter = $semua->map(function ($nilai) use ($aktif) {
            $out = [];
            foreach ($aktif as $c) {
                $out[$c['key']] = $nilai[$c['key']] ?? '-';
            }

            return $out;
        });

        $header->update(['kolom_export' => array_column($aktif, 'key')]);
        $namaFile = 'catat-barang-'.$header->id.'-'.now()->format('Ymd-His');

        if ($this->exportPisahSupplier) {
            $grup = $semua->groupBy(fn ($r) => $r['supplier'] ?: 'Tanpa supplier')
                ->map(fn ($rows) => $rows->map(function ($nilai) use ($aktif) {
                    $out = [];
                    foreach ($aktif as $c) {
                        $out[$c['key']] = $nilai[$c['key']] ?? '-';
                    }

                    return $out;
                }));

            return Excel::download(
                new CatatBarangPerSupplierExport($grup, $headings, $identitas, $this->exportKop),
                $namaFile.'-per-supplier.xlsx'
            );
        }

        return Excel::download(
            new CatatBarangExport($terfilter, $headings, $identitas, $this->exportKop),
            $namaFile.'.xlsx'
        );
    }

    private function identitasToko(): array
    {
        $cfg = app(WebKonsumenService::class)->getAll();

        return [
            'nama' => config('app.name', 'UTEParts'),
            'alamat' => (string) ($cfg['store_address'] ?? ''),
            'telepon' => (string) ($cfg['store_phone'] ?? ''),
        ];
    }

    private function exportHeader(): ?CatatBarangHeader
    {
        if (! $this->exportHeaderId) {
            return null;
        }

        return CatatBarangHeader::when(session('cabang_id'), fn ($q) => $q->where('cabang_id', session('cabang_id')))->find($this->exportHeaderId);
    }

    public static function exportRow(CatatBarang $d): array
    {
        return [
            'tanggal' => optional($d->created_at)->format('d M Y H:i'),
            'barcode' => $d->barcode,
            'nama_barang' => $d->nama_barang,
            'jumlah' => self::formatAngka($d->jumlah),
            'harga_beli' => self::formatAngka($d->harga_beli),
            'subtotal' => self::formatAngka((float) $d->jumlah * (float) $d->harga_beli),
            'supplier' => $d->supplier?->nama ?: '-',
            'rak' => $d->rak?->nama ?: '-',
            'tujuan' => $d->tujuan ?: '-',
            'catatan' => $d->catatan ?: '-',
            'operator' => $d->user?->name ?: '-',
        ];
    }

    private function defaultExportColumns(): array
    {
        $out = [];
        foreach (self::KOLOM as $key => $label) {
            $out[] = ['key' => $key, 'label' => $label, 'aktif' => true];
        }

        return $out;
    }

    private function header(): ?CatatBarangHeader
    {
        if (! $this->activeHeaderId) {
            return null;
        }

        return CatatBarangHeader::when(session('cabang_id'), fn ($q) => $q->where('cabang_id', session('cabang_id')))
            ->find($this->activeHeaderId);
    }

    private function pecahanJumlah(float $jumlah): array
    {
        $bagian = [];
        $bulat = (int) floor($jumlah);
        for ($i = 0; $i < $bulat; $i++) {
            $bagian[] = 1.0;
        }
        $sisa = $jumlah - $bulat;
        if ($sisa > 0.004) {
            $bagian[] = $sisa;
        }

        return $bagian === [] ? [1.0] : $bagian;
    }

    private function pecahBaris(CatatBarang $detail): void
    {
        $bagian = $this->pecahanJumlah((float) $detail->jumlah);
        if (count($bagian) <= 1) {
            return;
        }
        $atribut = $detail->only([
            'catat_barang_header_id', 'cabang_id', 'user_id', 'produk_id', 'supplier_id', 'rak_id',
            'tujuan', 'barcode', 'nama_barang', 'harga_beli', 'catatan',
        ]);
        $detail->delete();
        foreach ($bagian as $jumlah) {
            CatatBarang::create(array_merge($atribut, ['jumlah' => $jumlah]));
        }
    }

    public static function formatAngka(mixed $value): string
    {
        $nominal = (float) $value;
        if (abs($nominal - round($nominal)) < 0.005) {
            return number_format(round($nominal), 0, ',', '.');
        }

        return rtrim(rtrim(number_format($nominal, 2, ',', '.'), '0'), ',');
    }

    private function resetScan(): void
    {
        $this->reset(['barcode', 'jumlah', 'hasil', 'namaTerdeteksi', 'statusPesan', 'catatanBarang', 'kandidatBarcode']);
        $this->jumlah = 1;
    }

    public function render()
    {
        $headers = CatatBarangHeader::with(['user', 'cabang'])
            ->withCount('details')
            ->when(session('cabang_id'), fn ($q) => $q->where('cabang_id', session('cabang_id')))
            ->latest()->limit(100)->get();
        $header = $this->header();
        $details = $header ? $header->details()->with(['supplier', 'rak', 'user'])->latest()->orderByDesc('id')->get() : collect();
        $exportHeader = $this->exportHeader();
        $preview = $exportHeader
            ? $exportHeader->details()->with(['supplier', 'rak', 'user'])->latest()->orderByDesc('id')->get()
                ->map(fn ($d) => self::exportRow($d))
            : collect();
        $previewGroups = $this->exportPisahSupplier
            ? $preview->groupBy(fn ($r) => $r['supplier'] ?: 'Tanpa supplier')
            : collect();

        return view('modules.wms.livewire.catat-barang', [
            'headers' => $headers,
            'header' => $header,
            'details' => $details,
            'totalItem' => $details->count(),
            'totalJumlah' => self::formatAngka($details->sum('jumlah')),
            'totalNilai' => self::formatAngka($details->sum(fn ($d) => (float) $d->jumlah * (float) $d->harga_beli)),
            'exportHeader' => $exportHeader,
            'preview' => $preview,
            'previewGroups' => $previewGroups,
            'identitasToko' => $this->identitasToko(),
        ])->layout('layouts.backoffice', ['header' => 'Catat Barang']);
    }
}
