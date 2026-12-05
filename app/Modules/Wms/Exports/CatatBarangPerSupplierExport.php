<?php

namespace App\Modules\Wms\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;

/** Export hasil scan dipecah per supplier + satu sheet ringkasan. */
class CatatBarangPerSupplierExport implements Export, WithMultipleSheets
{
    use Exportable;

    public function __construct(
        protected Collection $groups,
        protected array $headings,
        protected array $identitas = [],
        protected bool $kop = false
    ) {}

    public function sheets(): array
    {
        $sheets = [new RingkasanSupplierSheet($this->groups)];
        foreach ($this->groups as $nama => $rows) {
            $sheets[] = new class((string) $nama, $rows, $this->headings, $this->identitas, $this->kop) implements FromCollection, ShouldAutoSize, WithHeadings, WithTitle
            {
                use Exportable;

                public function __construct(
                    protected string $nama,
                    protected Collection $rows,
                    protected array $headings,
                    protected array $identitas,
                    protected bool $kop
                ) {}

                public function title(): string
                {
                    $nama = preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', $this->nama) ?: 'Supplier';

                    return mb_substr(trim($nama) ?: 'Supplier', 0, 28);
                }

                public function headings(): array
                {
                    return $this->headings;
                }

                public function collection(): Collection
                {
                    if (! $this->kop) {
                        return $this->rows;
                    }
                    $out = collect();
                    $out->push([$this->identitas['nama'] ?: 'UTEParts']);
                    if (! empty($this->identitas['alamat'])) {
                        $out->push([$this->identitas['alamat']]);
                    }
                    if (! empty($this->identitas['telepon'])) {
                        $out->push(['Telp: '.$this->identitas['telepon']]);
                    }
                    $out->push([]);

                    return $out->concat($this->rows);
                }
            };
        }

        return $sheets;
    }
}

class RingkasanSupplierSheet implements FromCollection, ShouldAutoSize, WithHeadings, WithTitle
{
    use Exportable;

    public function __construct(protected Collection $groups) {}

    public function title(): string
    {
        return 'Ringkasan';
    }

    public function headings(): array
    {
        return ['Supplier', 'Jumlah Item', 'Total Kuantitas', 'Total Nilai'];
    }

    public function collection(): Collection
    {
        return $this->groups->map(function ($rows, $nama) {
            $qty = $rows->sum(fn ($r) => $this->angka($r['jumlah'] ?? 0));
            $nilai = $rows->sum(fn ($r) => $this->angka($r['subtotal'] ?? 0));

            return [
                $nama ?: 'Tanpa supplier',
                $rows->count(),
                number_format($qty, 0, ',', '.'),
                'Rp '.number_format($nilai, 0, ',', '.'),
            ];
        })->values();
    }

    private function angka(mixed $v): float
    {
        return (float) str_replace(',', '.', preg_replace('/\./', '', (string) $v));
    }
}
