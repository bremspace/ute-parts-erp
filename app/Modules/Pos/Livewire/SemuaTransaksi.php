<?php

namespace App\Modules\Pos\Livewire;

use App\Modules\Pos\Models\Transaksi;
use App\Modules\Rbac\Models\Cabang;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.backoffice')]
class SemuaTransaksi extends Component
{
    use WithPagination;

    public string $search = '';

    public string $filterStatus = '';

    public string $filterCabang = '';

    public string $dari = '';

    public string $sampai = '';

    public function mount(): void
    {
        $this->authorize('laporan.konsolidasi');
        $this->dari = now()->subDays(30)->toDateString();
        $this->sampai = now()->toDateString();
    }

    public function updated(string $propertyName, mixed $value): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $query = Transaksi::query()
            ->with(['cabang', 'kasir'])
            ->when($this->search !== '', function ($q) {
                $term = '%'.trim($this->search).'%';
                $q->where(function ($w) use ($term) {
                    $w->where('no_transaksi', 'like', $term)
                        ->orWhere('metode_bayar', 'like', $term)
                        ->orWhereHas('pelanggan', fn ($p) => $p->where('nama', 'like', $term));
                });
            })
            ->when($this->filterStatus !== '', fn ($q) => $q->where('status', $this->filterStatus))
            ->when($this->filterCabang !== '', fn ($q) => $q->where('cabang_id', (int) $this->filterCabang))
            ->when($this->dari !== '', fn ($q) => $q->whereDate('created_at', '>=', $this->dari))
            ->when($this->sampai !== '', fn ($q) => $q->whereDate('created_at', '<=', $this->sampai))
            ->latest();

        $transaksi = $query->paginate(25);
        $totalNilai = (float) (clone $query)->sum('total_akhir');
        $cabangs = Cabang::query()->orderBy('kode')->get(['id', 'kode', 'nama']);

        return view('modules.pos.livewire.semua-transaksi', [
            'transaksi' => $transaksi,
            'totalNilai' => $totalNilai,
            'cabangs' => $cabangs,
            'filterCabangLabel' => $this->filterCabang !== ''
                ? ($cabangs->firstWhere('id', (int) $this->filterCabang)?->nama ?? 'Cabang #'.$this->filterCabang)
                : 'Semua cabang',
        ]);
    }
}
