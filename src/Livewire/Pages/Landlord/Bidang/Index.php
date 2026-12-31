<?php

namespace Bale\Kominfo\Livewire\Pages\Landlord\Bidang;

use Bale\Kominfo\KominfoPermissions;
use Bale\Kominfo\Models\Bidang;
use Bale\Kominfo\Services\PenyusunApel;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('rakaca::layouts.app')]
#[Title('Bidang')]
class Index extends Component
{
    use AuthorizesRequests;

    #[Locked]
    public ?string $bidangId = null;

    public string $nama = '';

    public int $urutan = 0;

    public bool $is_active = true;

    public function mount(): void
    {
        $this->authorize(KominfoPermissions::PEGAWAI_READ);
    }

    public function ubah(string $id): void
    {
        $this->authorize(KominfoPermissions::PEGAWAI_UPDATE);

        $bidang = Bidang::findOrFail($id);
        $this->resetValidation();
        $this->bidangId = $bidang->id;
        $this->fill($bidang->only('nama', 'urutan', 'is_active'));
    }

    public function batal(): void
    {
        $this->reset();
        $this->resetValidation();
    }

    public function simpan(PenyusunApel $penyusun): void
    {
        $this->authorize($this->bidangId ? KominfoPermissions::PEGAWAI_UPDATE : KominfoPermissions::PEGAWAI_CREATE);

        $data = $this->validate([
            'nama' => ['required', 'string', 'max:255', Rule::unique('kominfo_bidangs', 'nama')->ignore($this->bidangId)],
            'urutan' => 'required|integer|between:0,999',
            'is_active' => 'boolean',
        ]);

        Bidang::query()->findOrNew($this->bidangId)->fill($data)->save();
        $penyusun->susun();

        $this->batal();
        $this->dispatch('toast', message: __('Bidang disimpan.'), type: 'success');
    }

    public function hapus(string $id, PenyusunApel $penyusun): void
    {
        $this->authorize(KominfoPermissions::PEGAWAI_DELETE);

        $bidang = Bidang::findOrFail($id);

        if ($bidang->pegawais()->exists() || $bidang->apels()->exists()) {
            $this->dispatch('toast', message: __('Bidang masih punya pegawai atau jadwal apel. Nonaktifkan saja.'), type: 'error');

            return;
        }

        $bidang->delete();
        $penyusun->susun();
        $this->batal();
        $this->dispatch('toast', message: __('Bidang dihapus.'), type: 'success');
    }

    public function render()
    {
        return view('kominfo::livewire.pages.landlord.bidang.index', [
            'bidangs' => Bidang::query()
                ->withCount(['pegawais' => fn ($q) => $q->where('is_active', true)])
                ->with(['pegawais' => fn ($q) => $q->where('is_kepala', true)->where('is_active', true)])
                ->withMax('apels', 'tanggal')
                ->orderBy('urutan')->orderBy('nama')->get(),
        ]);
    }
}
