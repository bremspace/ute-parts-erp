<?php

namespace App\Modules\Wms\Livewire;

use App\Modules\Akunting\Jobs\ExportLaporanJob;
use App\Modules\Pos\Models\ReturnPenjualanItem;
use App\Modules\Akunting\Services\ExportLaporanService;
use App\Modules\Rbac\Traits\PunyaRiwayatAktivitas;
use App\Modules\Wms\Models\Gudang;
use App\Modules\Wms\Models\Produk;
use App\Modules\Wms\Models\Rak;
use App\Modules\Wms\Models\SkuVariant;
use App\Modules\Wms\Models\StokItem;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * [F1-8 / S-01] Tab "Inventori & Stok" — dipecah dari WmsDashboard (paritas perilaku).
 */
class StokTab extends Component
{
    use PunyaRiwayatAktivitas;
    use WithPagination;

    // Stok Tab filters
    public string $search = '';

    public string $kategori = '';

    public ?int $filterGudangId = null;

    public ?int $filterRakId = null;

    // [T-12] Rak management
    public bool $showRakModal = false;

    public ?int $editRakId = null;

    public array $rakForm = ['gudang_id' => null, 'nama' => '', 'kode' => '', 'zona' => ''];

    // Ubah Lokasi Rak per Stok Item
    public bool $showUbahRakModal = false;

    public ?int $ubahRakStokId = null;

    public ?int $selectedRakId = null;

    public string $ubahRakProdukNama = '';

    public string $ubahRakGudangNama = '';

    public array $ubahRakPilihan = [];

    public function mount()
    {
        $cabangId = session('cabang_id');
        if ($cabangId) {
            $this->filterGudangId = Gudang::where('cabang_id', $cabangId)->value('id');
        }
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    /** [B-03/P1-6] Gudang filter wajib milik cabang aktif (payload klien bisa lintas cabang). */
    public function updatedFilterGudangId(): void
    {
        if (! $this->filterGudangId) {
            return;
        }

        $cabangId = session('cabang_id');
        $sah = Gudang::where('id', $this->filterGudangId)
            ->when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId))
            ->exists();

        if (! $sah) {
            $this->filterGudangId = null;
            $this->dispatch('alert', [
                'type' => 'warning',
                'message' => 'Gudang tidak sesuai cabang aktif — filter stok direset',
            ]);
        }
    }

    // Quick action header "Atur Rak" (dari shell WmsDashboard via $dispatch)
    #[On('wms-rak-modal')]
    public function openRakModal(): void
    {
        $this->editRakId = null;
        $this->rakForm = ['gudang_id' => $this->filterGudangId, 'nama' => '', 'kode' => '', 'zona' => ''];
        $this->showRakModal = true;
    }

    public function editRak(int $id): void
    {
        $user = auth()->user();
        if (! isSuperAdminOrOwner($user) && ! ($user && ($user->hasRole('staff-gudang') || $user->can('wms.create')))) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Hanya Super Admin, Owner, atau Staff Gudang yang berhak mengedit rak.']);

            return;
        }

        $rak = Rak::findOrFail($id);
        $this->editRakId = $rak->id;
        $this->rakForm = [
            'gudang_id' => $rak->gudang_id,
            'nama' => $rak->nama,
            'kode' => $rak->kode,
            'zona' => $rak->zona ?? '',
        ];
        $this->showRakModal = true;
    }

    public function simpanRak()
    {
        $user = auth()->user();
        if (! isSuperAdminOrOwner($user) && ! ($user && ($user->hasRole('staff-gudang') || $user->can('wms.create')))) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Hanya Super Admin, Owner, atau Staff Gudang yang berhak menyimpan rak.']);

            return;
        }

        $this->validate([
            'rakForm.gudang_id' => 'required|exists:gudang,id',
            'rakForm.nama' => 'required|string|max:255',
            'rakForm.kode' => 'required|string|max:20|unique:rak,kode,'.($this->editRakId ?: 'NULL'),
            'rakForm.zona' => 'nullable|string|max:50',
        ]);

        $gudang = Gudang::find($this->rakForm['gudang_id']);
        if (! isSuperAdminOrOwner($user)) {
            $cabangId = session('cabang_id') ?? $user?->cabang_id;
            if ($cabangId && $gudang && (int) $gudang->cabang_id !== (int) $cabangId) {
                $this->dispatch('alert', ['type' => 'error', 'message' => 'Anda hanya dapat mengelola rak di gudang cabang Anda.']);

                return;
            }
        }

        if ($this->editRakId) {
            $rak = Rak::findOrFail($this->editRakId);
            $rak->update($this->rakForm);
            $this->dispatch('alert', ['type' => 'success', 'message' => 'Rak berhasil diperbarui']);
        } else {
            Rak::create($this->rakForm);
            $this->dispatch('alert', ['type' => 'success', 'message' => 'Rak berhasil ditambahkan']);
        }

        $this->showRakModal = false;
        $this->editRakId = null;
        $this->rakForm = ['gudang_id' => null, 'nama' => '', 'kode' => '', 'zona' => ''];
    }

    public function bukaUbahRak(int $stokId): void
    {
        $stok = StokItem::with(['produk', 'gudang', 'rak'])->findOrFail($stokId);
        $this->ubahRakStokId = $stok->id;
        $this->selectedRakId = $stok->rak_id;
        $this->ubahRakProdukNama = $stok->produk?->nama ?? '-';
        $this->ubahRakGudangNama = $stok->gudang?->nama ?? '-';
        $this->ubahRakPilihan = Rak::where('gudang_id', $stok->gudang_id)
            ->where('is_active', true)
            ->orderBy('nama')
            ->get(['id', 'nama', 'kode'])
            ->toArray();
        $this->showUbahRakModal = true;
    }

    public function simpanUbahRak(): void
    {
        if (! $this->ubahRakStokId) {
            return;
        }

        $stok = StokItem::findOrFail($this->ubahRakStokId);
        $stok->update(['rak_id' => $this->selectedRakId ?: null]);
        $this->showUbahRakModal = false;
        $this->ubahRakStokId = null;
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Lokasi rak berhasil diperbarui']);
    }

    public function hapusRak(int $id): void
    {
        $user = auth()->user();
        if (! isSuperAdminOrOwner($user) && ! ($user && ($user->hasRole('staff-gudang') || $user->can('wms.create')))) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Hanya Super Admin, Owner, atau Staff Gudang yang berhak menghapus rak.']);

            return;
        }

        $rak = Rak::find($id);
        if (! $rak) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Rak tidak ditemukan.']);

            return;
        }

        if (! isSuperAdminOrOwner($user)) {
            $cabangId = session('cabang_id') ?? $user?->cabang_id;
            if ($cabangId && $rak->gudang && (int) $rak->gudang->cabang_id !== (int) $cabangId) {
                $this->dispatch('alert', ['type' => 'error', 'message' => 'Anda hanya dapat menghapus rak di gudang cabang Anda.']);

                return;
            }
        }

        if (StokItem::where('rak_id', $id)->where('jumlah', '>', 0)->exists()) {
            $this->dispatch('alert', ['type' => 'error', 'message' => "Rak '{$rak->nama}' masih berisi stok aktif (jumlah > 0). Pindahkan stok ke rak lain terlebih dahulu."]);

            return;
        }

        $nama = $rak->nama;
        $rak->delete();
        $this->dispatch('alert', ['type' => 'success', 'message' => "Rak '{$nama}' berhasil dihapus."]);
    }

    /** [F2-5] Export laporan stok via queue (async — jangan sinkron di request). */
    public function exportLaporan(string $format = 'xlsx')
    {
        if (! auth()->user()?->can('laporan.cabang')) {
            $this->dispatch('alert', ['type' => 'error', 'message' => 'Anda tidak punya izin export laporan']);

            return null;
        }

        $cabangId = session('cabang_id');
        $userId = auth()->id();
        $fmt = $format === 'csv' ? 'csv' : 'xlsx';

        $path = app(ExportLaporanService::class)->export(
            'stok', null, null, $cabangId, null, $fmt, $userId
        );

        dispatch(new ExportLaporanJob(
            jenis: 'stok',
            periodeDari: null,
            periodeSampai: null,
            cabangId: $cabangId,
            akunId: null,
            userId: $userId,
            format: $fmt,
            existingPath: $path,
        ));

        $this->dispatch('alert', [
            'type' => 'success',
            'message' => 'Export stok selesai — berkas mulai diunduh.',
        ]);

        $fullPath = Storage::disk('local')->path($path);

        return response()->download($fullPath, 'laporan-stok-'.now()->format('Ymd-His').'.'.$fmt);
    }

    public function render()
    {
        $cabangId = session('cabang_id');

        // [B-03/P1-6] Dropdown gudang scoped ke cabang aktif — jangan tampilkan
        // (apalagi pakai) gudang cabang lain.
        $gudangs = Gudang::where('is_active', true)
            ->when($cabangId, fn ($q) => $q->where('cabang_id', $cabangId))
            ->orderBy('nama')
            ->get();

        // Filter gudang wajib milik cabang aktif (prop publik bisa di-tamper)
        $filterGudangId = $this->filterGudangId && $gudangs->contains('id', $this->filterGudangId)
            ? $this->filterGudangId
            : null;

        // Stok Query
        $stokQuery = StokItem::with(['produk', 'skuVariant', 'gudang.cabang', 'rak']);
        if ($filterGudangId) {
            $stokQuery->where('gudang_id', $filterGudangId);
        } elseif ($cabangId) {
            // [B-03/P1-6] Fallback scoping: tanpa gudang terpilih → tetap batasi
            // stok ke gudang-gudang cabang aktif (jangan bocor lintas cabang)
            $stokQuery->whereHas('gudang', fn ($q) => $q->where('cabang_id', $cabangId));
        }

        if ($this->filterRakId) {
            $stokQuery->where('rak_id', $this->filterRakId);
        }
        if (! empty($this->search)) {
            $s = $this->search;
            $stokQuery->where(function ($sq) use ($s) {
                $sq->whereIn('produk_id', Produk::cariPintar($s)->select('id'))
                    ->orWhereIn('sku_variant_id', SkuVariant::where('sku', 'like', "%{$s}%")->orWhere('barcode', $s)->select('id'));
            });
        }
        $stokItems = $stokQuery->paginate(15);

        // Barang cacat tidak masuk stok siap jual. Tampilkan sebagai penanda
        // karantina di tabel stok + daftar fisik saat gudang retur dipilih.
        $karantinaBase = ReturnPenjualanItem::with(['produk', 'supplier', 'returnPenjualan'])
            ->where('status_karantina', 'karantina')
            ->whereNull('return_pembelian_id')
            ->whereHas('returnPenjualan', fn ($q) => $q->when($cabangId, fn ($sq) => $sq->where('cabang_id', $cabangId)));
        if (! empty($this->search)) {
            $s = $this->search;
            $karantinaBase->whereIn('produk_id', Produk::cariPintar($s)->select('id'));
        }
        // Badge karantina tetap tampil walau filter gudang aktif ke gudang lain.
        $karantinaCounts = (clone $karantinaBase)->get()->groupBy('produk_id')->map->count()->all();
        $karantinaItems = (clone $karantinaBase)
            ->when($filterGudangId, fn ($q) => $q->where('gudang_id', $filterGudangId))
            ->latest()->get();

        return view('modules.wms.livewire.stok-tab', [
            'gudangs' => $gudangs,
            'stokItems' => $stokItems,
            'karantinaItems' => $karantinaItems,
            'karantinaCounts' => $karantinaCounts,
            'raks' => Rak::with('gudang')
                ->when($cabangId, fn ($q) => $q->whereHas('gudang', fn ($g) => $g->where('cabang_id', $cabangId)))
                ->get(),
        ]);
    }
}
