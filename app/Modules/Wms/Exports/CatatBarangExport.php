<?php

namespace App\Modules\Wms\Exports;

use App\Models\CatatBarang;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

class CatatBarangExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping, WithTitle
{
    use Exportable;

    public function __construct(protected Collection $rows) {}

    public function collection(): Collection
    {
        return $this->rows;
    }

    public function title(): string
    {
        return 'Catat Barang';
    }

    public function headings(): array
    {
        return [
            'No',
            'Waktu Dicatat',
            'Barcode',
            'Nama Barang',
            'Jumlah',
            'Supplier',
            'Rak / Lokasi Asal',
            'Tujuan',
            'Catatan',
            'Dicatat Oleh',
        ];
    }

    public function map($row): array
    {
        static $no = 0;
        $no++;

        return [
            $no,
            optional($row->created_at)->format('d M Y H:i'),
            $row->barcode,
            $row->nama_barang,
            (float) $row->jumlah,
            $row->supplier?->nama ?: '-',
            $row->rak?->nama ?: '-',
            $row->tujuan === 'retur' ? 'Retur Supplier' : 'Catat Biasa',
            $row->catatan ?: '-',
            $row->user?->name ?: '-',
        ];
    }
}
