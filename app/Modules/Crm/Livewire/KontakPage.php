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
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Grup ditambahkan.']);
    }

    public function hapusGrup(int $id): void
    {
        $grup = $this->grupQuery()->findOrFail($id);
        if ($this->filterGrup === $grup->nama) {
            $this->filterGrup = '';
        }
        $grup->delete();
        $this->dispatch('alert', ['type' => 'success', 'message' => 'Grup dihapus.']);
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
            'form.nama' => ['required', 'string', 'max:255'],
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
            'form.nama.required' => 'Nama wajib diisi.',
            'form.telepon.required' => 'Nomor HP / WhatsApp wajib diisi.',
            'form.telepon.unique' => 'Nomor ini sudah ada di buku kontak.',
        ]);

        $this->form['telepon'] = app(PelangganService::class)->normalizePhone($this->form['telepon']);
        $payload = array_map(static fn ($v) => trim((string) $v) ?: null, $this->form);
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
            ->when($this->filterGrup !== '', fn ($q) => $q->where('grup', $this->filterGrup))
            ->latest();

        return view('modules.crm.livewire.kontak', [
            'kontaks' => (clone $query)->limit(200)->get(),
            'grupList' => $this->grupQuery()->orderByDesc('id')->get(),
        ])->layout('layouts.backoffice', ['header' => 'Buku Kontak']);
    }
}
