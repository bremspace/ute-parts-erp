<?php

namespace App\Modules\Wms\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

class CatatBarangExport implements Export, FromCollection, ShouldAutoSize, WithMapping, WithTitle
{
    use Exportable;

    public function __construct(
        protected Collection $rows,
        protected array $headings,
        protected array $identitas = [],
        protected bool $kop = false
    ) {}

    public function collection(): Collection
    {
        $out = collect();
        if ($this->kop) {
            $out->push([$this->identitas['nama'] ?: 'UTEParts']);
            if (! empty($this->identitas['alamat'])) {
                $out->push([$this->identitas['alamat']]);
            }
            if (! empty($this->identitas['telepon'])) {
                $out->push(['Telp: '.$this->identitas['telepon']]);
            }
            $out->push([]);
        }
        $out->push($this->headings);

        return $out->concat($this->rows);
    }

    public function title(): string
    {
        return 'Catat Barang';
    }

    public function map($row): array
    {
        return array_values($row);
    }
}
