<?php

namespace Bale\Kominfo\Livewire\Pages\Landlord\Pegawai;

use Bale\Core\Models\UserProfile;
use Bale\Kominfo\Enums\PeranApel;
use Bale\Kominfo\KominfoPermissions;
use Bale\Kominfo\Models\Bidang;
use Bale\Kominfo\Models\Pegawai;
use Bale\Kominfo\Services\CariAsn;
use Bale\Kominfo\Services\PenyusunApel;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use RuntimeException;

#[Layout('rakaca::layouts.app')]
#[Title('Pegawai Kominfo')]
class Form extends Component
{
    use AuthorizesRequests;

    #[Locked]
    public ?string $pegawaiId = null;

    public string $cari = '';

    /** Kata yang sedang ditampilkan, supaya ganti halaman tidak ikut ketikan yang belum dicari. */
    #[Locked]
    public string $kata = '';

    /** @var array{data?: array<int, array{nama: string, nip: ?string, aktif: bool}>, total?: int, halaman?: int, akhir?: int} */
    #[Locked]
    public array $hasil = [];

    public string $nama = '';

    public string $nip = '';

    public string $bidang_id = '';

    public string $nomor = '';

    public bool $is_kepala = false;

    /** @var array<int, string> */
    public array $peran = [];

    public bool $ikut_pengingat = false;

    public bool $is_active = true;

    public function mount(?string $pegawai = null): void
    {
        $this->authorize($pegawai ? KominfoPermissions::PEGAWAI_UPDATE : KominfoPermissions::PEGAWAI_CREATE);

        if ($pegawai === null) {
            $this->peran = array_column(PeranApel::petugas(), 'value');

            return;
        }

        $data = Pegawai::findOrFail($pegawai);
        $this->pegawaiId = $data->id;
        $this->fill($data->only('nama', 'bidang_id', 'is_kepala', 'peran', 'ikut_pengingat', 'is_active'));
        $this->nip = (string) $data->nip;
        $this->nomor = (string) $data->nomor;
    }

    public function cariAsn(): void
    {
        $this->bolehSimpan();
        $this->cari = trim($this->cari);
        $this->validate(['cari' => 'required|string|min:3|max:100'], attributes: ['cari' => __('nama atau NIP')]);
        $this->kata = $this->cari;
        $this->halaman(1);
    }

    public function halaman(int $halaman): void
    {
        $this->bolehSimpan();
        $this->resetValidation('cari');

        if ($this->kata === '') {
            return;
        }

        try {
            $this->hasil = app(CariAsn::class)->cari($this->kata, max(1, $halaman));
        } catch (RuntimeException $e) {
            $this->hasil = [];
            $this->addError('cari', $e->getMessage());
        }
    }

    public function pilih(int $urutan): void
    {
        $this->bolehSimpan();

        if ($orang = $this->hasil['data'][$urutan] ?? null) {
            $this->nama = $orang['nama'];
            $this->nip = (string) $orang['nip'];
            $this->reset('cari', 'kata', 'hasil');
            $this->resetValidation();
        }
    }

    private function bolehSimpan(): void
    {
        $this->authorize($this->pegawaiId ? KominfoPermissions::PEGAWAI_UPDATE : KominfoPermissions::PEGAWAI_CREATE);
    }

    public function simpan(PenyusunApel $penyusun): void
    {
        $this->bolehSimpan();
        $this->nip = trim($this->nip);

        $data = $this->validate([
            'nama' => 'required|string|max:255',
            'nip' => ['nullable', 'string', 'max:30', Rule::unique('kominfo_pegawais', 'nip')->ignore($this->pegawaiId)],
            'bidang_id' => 'required|uuid|exists:kominfo_bidangs,id',
            'nomor' => [
                Rule::requiredIf($this->ikut_pengingat), 'nullable', 'string', 'max:30',
                fn (string $kolom, mixed $nilai, $gagal) => preg_match('/^62\d{8,13}$/', (string) UserProfile::normalize($nilai))
                    ? null
                    : $gagal(__('Nomor WhatsApp tidak valid. Contoh: 081234567890.')),
            ],
            'is_kepala' => 'boolean',
            'peran' => 'array',
            'peran.*' => ['distinct', Rule::in(array_column(PeranApel::petugas(), 'value'))],
            'ikut_pengingat' => 'boolean',
            'is_active' => 'boolean',
        ], ['nip.unique' => __('NIP ini sudah terdaftar sebagai pegawai.')]);
        $data['nip'] = $this->nip ?: null;

        $kepalaLain = $this->is_kepala && $this->is_active
            ? Pegawai::query()->where('bidang_id', $this->bidang_id)->where('is_kepala', true)->where('is_active', true)
                ->when($this->pegawaiId, fn ($q, $id) => $q->whereKeyNot($id))->first()
            : null;

        if ($kepalaLain !== null) {
            $this->addError('is_kepala', __('Bidang ini sudah punya kepala: :nama.', ['nama' => $kepalaLain->nama]));

            return;
        }

        if ($this->is_kepala) {
            $data['peran'] = [];
        }

        Pegawai::query()->findOrNew($this->pegawaiId)->fill($data)->save();
        $penyusun->susun();

        session()->flash('success', __('Pegawai disimpan.'));
        $this->redirectRoute('kominfo.pegawai.index', navigate: true);
    }

    public function render()
    {
        return view('kominfo::livewire.pages.landlord.pegawai.form', [
            'bidangs' => Bidang::query()->orderBy('urutan')->orderBy('nama')->get(),
            'daftarPeran' => PeranApel::petugas(),
            'nipTerdaftar' => $this->hasil === [] ? [] : Pegawai::query()
                ->whereIn('nip', array_filter(array_column($this->hasil['data'], 'nip')))->pluck('nip')->all(),
        ]);
    }
}
