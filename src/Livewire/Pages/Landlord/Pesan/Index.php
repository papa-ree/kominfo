<?php

namespace Bale\Kominfo\Livewire\Pages\Landlord\Pesan;

use Bale\Kominfo\Enums\JenisPesan;
use Bale\Kominfo\KominfoPermissions;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('rakaca::layouts.app')]
#[Title('Pesan WhatsApp')]
class Index extends Component
{
    use AuthorizesRequests;

    /** @var array<string, string> */
    public array $isi = [];

    public function mount(): void
    {
        $this->authorize(KominfoPermissions::PENGINGAT_READ);

        foreach (JenisPesan::cases() as $jenis) {
            $this->isi[$jenis->value] = $jenis->isi();
        }
    }

    public function bawaan(string $jenis): void
    {
        $this->authorize(KominfoPermissions::PENGINGAT_UPDATE);
        $this->isi[$jenis] = JenisPesan::from($jenis)->bawaan();
        $this->resetValidation("isi.{$jenis}");
    }

    public function simpan(): void
    {
        $this->authorize(KominfoPermissions::PENGINGAT_UPDATE);

        $aturan = [];

        foreach (JenisPesan::cases() as $jenis) {
            $this->isi[$jenis->value] = trim(str_replace("\r\n", "\n", (string) ($this->isi[$jenis->value] ?? '')));
            $aturan["isi.{$jenis->value}"] = ['required', 'string', 'max:1000', function (string $kolom, string $teks, $gagal) use ($jenis) {
                preg_match_all('/\{([^{}]*)\}/', $teks, $cocok);

                if ($asing = array_diff($cocok[1], array_keys($jenis->contoh()))) {
                    $gagal(__('Isian :isian tidak dikenal untuk pesan ini.', ['isian' => '{'.reset($asing).'}']));
                }
            }];
        }

        $this->validate($aturan, attributes: ['isi.*' => __('isi pesan')]);

        foreach (JenisPesan::cases() as $jenis) {
            $jenis->simpan($this->isi[$jenis->value]);
        }

        $this->dispatch('toast', message: __('Pesan disimpan.'), type: 'success');
    }

    public function render()
    {
        return view('kominfo::livewire.pages.landlord.pesan.index', ['daftar' => JenisPesan::cases()]);
    }
}
