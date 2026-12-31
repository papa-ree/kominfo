<?php

namespace Bale\Kominfo\Livewire\Pages\Landlord\Pegawai;

use Bale\Kominfo\KominfoPermissions;
use Bale\Kominfo\Models\Pegawai;
use Bale\Kominfo\Services\PenyusunApel;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('rakaca::layouts.app')]
#[Title('Pegawai Kominfo')]
class Index extends Component
{
    use AuthorizesRequests;

    public function mount(): void
    {
        $this->authorize(KominfoPermissions::PEGAWAI_READ);
    }

    /** Event sendiri, supaya jadwal apel ikut disusun ulang setelah pegawai dihapus. */
    #[On('deletePegawaiKominfo')]
    public function hapus(string $id, PenyusunApel $penyusun): void
    {
        $this->authorize(KominfoPermissions::PEGAWAI_DELETE);

        Pegawai::findOrFail($id)->delete();
        $penyusun->susun();

        $this->dispatch('toast', message: __('Pegawai dihapus.'), type: 'success');
    }

    public function render()
    {
        return view('kominfo::livewire.pages.landlord.pegawai.index');
    }
}
