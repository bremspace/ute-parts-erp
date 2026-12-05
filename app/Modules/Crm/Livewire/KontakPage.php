<?php

namespace App\Modules\Crm\Livewire;

use App\Models\Kontak;
use App\Models\KontakGrup;
use App\Modules\Crm\Services\PelangganService;
use Illuminate\Validation\Rule;
use Livewire\Component;

/** Buku kontak/no HP untuk prospek & bahan broadcast. */
class KontakPage extends Component
{
    public string $search = '';

    public string $filterGrup = '';

    public string $grupBaru = '';

    public string $grupCari = '';

    public string $grupSort = 'baru';

    public ?int $grupEditId = null;

    public string $grupEditNama = '';

    public bool $tampilGrupForm = false;

    public bool $showForm = false;

    public ?int $editId = null;

    public array $form = [
        'nama' => '',
        'telepon' => '',
        'alamat' => '',
        'grup' => '',
        'catatan' => '',
    ];

    public function tambahGrup(): void
    {
        $this->validate(['grupBaru' => 'required|string|max:100'], [
            'grupBaru.required' => 'Nama grup wajib diisi.',
        ]);
        $nama = trim($this->grupBaru);
        if ($this->grupQuery()->where('nama', $nama)->exists()) {
            $this->dispatch('alert', ['type' => 'warning', 'message' => 'Grup ini sudah ada.']);

            return;
        }
        KontakGrup::create([
            'cabang_id' => session('cabang_id'),
            'user_id' => auth()->id(),
            'nama' => $nama,
        ]);
        $this->grupBaru = '';
        $this->tampilGrupForm = false;
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Grup ditambahkan.']);
    }

    public function editGrup(int $id): void
    {
        $grup = $this->grupQuery()->findOrFail($id);
        $this->grupEditId = $id;
        $this->grupEditNama = $grup->nama;
    }

    public function batalEditGrup(): void
    {
        $this->grupEditId = null;
        $this->grupEditNama = '';
    }

    public function simpanGrup(): void
    {
        $this->validate(['grupEditNama' => 'required|string|max:100'], [
            'grupEditNama.required' => 'Nama grup wajib diisi.',
        ]);
        $grup = $this->grupQuery()->findOrFail($this->grupEditId);
        $nama = trim($this->grupEditNama);
        $cek = $this->grupQuery()->where('nama', $nama)->whereKeyNot($grup->id)->exists();
        if ($cek) {
            $this->dispatch('alert', ['type' => 'warning', 'message' => 'Grup ini sudah ada.']);

            return;
        }
        $lama = $grup->nama;
        $grup->update(['nama' => $nama]);
        if ($this->filterGrup === $lama) {
            $this->filterGrup = $nama;
        }
        $this->query()->where('grup', $lama)->update(['grup' => $nama]);
        $this->batalEditGrup();
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Grup diperbarui.']);
    }

    public function hapusGrup(int $id): void
    {
        $grup = $this->grupQuery()->findOrFail($id);
        if ($this->filterGrup === $grup->nama) {
            $this->filterGrup = '';
        }
        $this->query()->where('grup', $grup->nama)->update(['grup' => null]);
        $grup->delete();
        if ($this->grupEditId === $id) {
            $this->batalEditGrup();
        }
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Grup dihapus. Kontak tidak ikut terhapus.']);
    }

    public function buat(): void
    {
        $this->editId = null;
        $this->form = ['nama' => '', 'telepon' => '', 'alamat' => '', 'grup' => '', 'catatan' => ''];
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $kontak = $this->query()->findOrFail($id);
        $this->editId = $id;
        $this->form = $kontak->only(['nama', 'telepon', 'alamat', 'grup', 'catatan']);
        $this->showForm = true;
    }

    public function simpan(): void
    {
        $rules = [
            'form.nama' => ['nullable', 'string', 'max:255'],
            'form.telepon' => ['required', 'string', 'max:20'],
            'form.alamat' => ['nullable', 'string'],
            'form.grup' => ['nullable', 'string', 'max:100'],
            'form.catatan' => ['nullable', 'string', 'max:500'],
        ];
        if ($this->editId) {
            $rules['form.telepon'][] = Rule::unique('kontak', 'telepon')->ignore($this->editId);
        } else {
            $rules['form.telepon'][] = Rule::unique('kontak', 'telepon');
        }
        $this->validate($rules, [
            'form.telepon.required' => 'Nomor HP / WhatsApp wajib diisi.',
            'form.telepon.unique' => 'Nomor ini sudah ada di buku kontak.',
        ]);

        $this->form['telepon'] = app(PelangganService::class)->normalizePhone($this->form['telepon']);
        $payload = array_map(static fn ($v) => trim((string) $v) ?: null, $this->form);
        if (empty($payload['nama'])) {
            $payload['nama'] = $payload['telepon'];
        }
        $payload['cabang_id'] = session('cabang_id');
        $payload['user_id'] = auth()->id();
        if (! empty($payload['grup']) && ! $this->grupQuery()->where('nama', $payload['grup'])->exists()) {
            KontakGrup::create([
                'cabang_id' => $payload['cabang_id'],
                'user_id' => $payload['user_id'],
                'nama' => $payload['grup'],
            ]);
        }

        if ($this->editId) {
            $this->query()->findOrFail($this->editId)->update($payload);
            $pesan = 'Kontak diperbarui.';
        } else {
            Kontak::create($payload);
            $pesan = 'Kontak ditambahkan.';
        }

        $this->showForm = false;
        $this->editId = null;
        $this->dispatch('alert', ['type' => 'success', 'message' => $pesan]);
    }

    public function hapus(int $id): void
    {
        $this->query()->findOrFail($id)->delete();
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Kontak dihapus.']);
    }

    private function query()
    {
        return Kontak::when(session('cabang_id'), fn ($q) => $q->where('cabang_id', session('cabang_id')));
    }

    private function grupQuery()
    {
        return KontakGrup::when(session('cabang_id'), fn ($q) => $q->where('cabang_id', session('cabang_id')));
    }

    public function render()
    {
        $query = $this->query()
            ->when($this->search !== '', fn ($q) => $q->where(function ($q) {
                $q->where('nama', 'like', '%'.$this->search.'%')
                    ->orWhere('telepon', 'like', '%'.$this->search.'%')
                    ->orWhere('grup', 'like', '%'.$this->search.'%');
            }))
            ->when($this->filterGrup === '__tanpa__', fn ($q) => $q->where(function ($q) {
                $q->whereNull('grup')->orWhere('grup', '');
            }))
            ->when($this->filterGrup !== '' && $this->filterGrup !== '__tanpa__', fn ($q) => $q->where('grup', $this->filterGrup))
            ->latest();

        $grupQuery = $this->grupQuery()->withCount(['kontak' => fn ($q) => $q->when(
            session('cabang_id'),
            fn ($q) => $q->where('cabang_id', session('cabang_id'))
        )]);
        if ($this->grupCari !== '') {
            $grupQuery->where('nama', 'like', '%'.$this->grupCari.'%');
        }
        $grupQuery->when($this->grupSort === 'nama', fn ($q) => $q->orderBy('nama'))
            ->when($this->grupSort === 'jumlah', fn ($q) => $q->orderByDesc('kontak_count')->orderBy('nama'))
            ->when(! in_array($this->grupSort, ['nama', 'jumlah'], true), fn ($q) => $q->orderByDesc('id'));
        $grupList = $grupQuery->get();
        $semuaGrup = $this->grupQuery()->withCount(['kontak' => fn ($q) => $q->when(
            session('cabang_id'),
            fn ($q) => $q->where('cabang_id', session('cabang_id'))
        )])->orderByDesc('id')->get();

        return view('modules.crm.livewire.kontak', [
            'kontaks' => (clone $query)->limit(200)->get(),
            'grupList' => $grupList,
            'grupOptions' => $semuaGrup->map(fn ($g) => ['nama' => $g->nama, 'jumlah' => $g->kontak_count])->values()->all(),
            'grupStats' => [
                'total' => $this->grupQuery()->count(),
                'tanpa' => $this->query()->where(function ($q) {
                    $q->whereNull('grup')->orWhere('grup', '');
                })->count(),
            ],
        ])->layout('layouts.backoffice', ['header' => 'Buku Kontak']);
    }
}
