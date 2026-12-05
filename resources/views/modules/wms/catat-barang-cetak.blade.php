<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Catat Barang #{{ $header->id }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #111; margin: 0; padding: 16px; background: #fff; }
        h1 { font-size: 15px; margin: 0 0 4px; }
        h2 { font-size: 12px; margin: 16px 0 6px; }
        .meta { color: #444; margin-bottom: 10px; }
        .kop { text-align: center; border-bottom: 2px solid #111; padding-bottom: 8px; margin-bottom: 12px; }
        .kop strong { font-size: 15px; }
        .kop div { color: #444; font-size: 10px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        th, td { border: 1px solid #999; padding: 5px 6px; text-align: left; vertical-align: top; }
        th { background: #eee; font-size: 10px; white-space: nowrap; }
        tfoot td { font-weight: bold; background: #fafafa; }
        .num { text-align: right; white-space: nowrap; }
        .ringkasan { margin-top: 14px; }
        .no-print { padding: 8px 0; }
        button { padding: 8px 14px; cursor: pointer; }
        @page { size: A4 landscape; margin: 12mm; }
        @media print { .no-print { display: none !important; } body { padding: 0; } }
    </style>
</head>
<body onload="window.print()">
    <div class="no-print">
        <button type="button" onclick="window.print()">Cetak / Simpan sebagai PDF</button>
    </div>

    @if($kop)
        <div class="kop">
            <strong>{{ $identitas['nama'] }}</strong>
            @if($identitas['alamat'])<div>{{ $identitas['alamat'] }}</div>@endif
            @if($identitas['telepon'])<div>Telp: {{ $identitas['telepon'] }}</div>@endif
        </div>
    @endif

    <h1>Catat Barang #{{ $header->id }}</h1>
    <div class="meta">
        {{ $header->keterangan ?: '-' }} &nbsp;·&nbsp;
        {{ optional($header->created_at)->format('d M Y H:i') }} &nbsp;·&nbsp;
        Operator: {{ $header->user?->name ?: '-' }}
    </div>

    @foreach($grup as $namaSupplier => $rows)
        @if($namaSupplier !== '')
            <h2>Supplier: {{ $namaSupplier }} — {{ $rows->count() }} item</h2>
        @endif
        <table>
            <thead>
                <tr>
                    @foreach($kolom as $key)<th>{{ $labels[$key] ?? $key }}</th>@endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    <tr>
                        @foreach($kolom as $key)
                            <td @if(in_array($key, ['jumlah', 'harga_beli', 'subtotal'], true)) class="num" @endif>{{ $row[$key] ?? '-' }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($kolom) }}">Tidak ada barang.</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="{{ count($kolom) }}">
                        Total item: {{ $rows->count() }}
                        &nbsp;·&nbsp; Total kuantitas: {{ App\Modules\Wms\Livewire\CatatBarangPage::formatAngka($rows->sum(fn ($r) => (float) str_replace(['.', ','], ['', '.'], (string) $r['jumlah']))) }}
                        &nbsp;·&nbsp; Total nilai: Rp {{ App\Modules\Wms\Livewire\CatatBarangPage::formatAngka($rows->sum(fn ($r) => (float) str_replace(['.', ','], ['', '.'], (string) $r['subtotal']))) }}
                    </td>
                </tr>
            </tfoot>
        </table>
    @endforeach
</body>
</html>
