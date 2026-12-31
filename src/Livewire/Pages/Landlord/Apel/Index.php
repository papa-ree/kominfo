<?php

namespace Bale\Kominfo\Livewire\Pages\Landlord\Apel;

use Bale\Kominfo\Enums\PeranApel;
use Bale\Kominfo\KominfoPermissions;
use Bale\Kominfo\Models\Apel;
use Bale\Kominfo\Models\Bidang;
use Bale\Kominfo\Models\Pegawai;
use Bale\Kominfo\Services\PengabarApel;
use Bale\Kominfo\Services\PenyusunApel;
use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('rakaca::layouts.app')]
#[Title('Petugas Apel')]
class Index extends Component
{
    use AuthorizesRequests;

    /** Tanggal dipakai sebagai kunci karena id berubah setiap jadwal disusun ulang. */
    public string $tanggal = '';

    public string $aksi = '';

    public string $peran = '';

    public string $pegawai_id = '';

    public string $bidang_id = '';

    public string $alasan = '';

    public function mount(): void
    {
        $this->authorize(KominfoPermissions::APEL_READ);
    }

    /** @return Collection<int, Apel> */
    #[Computed]
    public function apels(): Collection
    {
        return Apel::query()
            ->with(['bidang', 'bidangDitunda', 'petugas.pegawai.bidang'])
            ->where('tanggal', '>=', now()->toDateString())
            ->orderBy('tanggal')
            ->get();
    }

    /** @return array<int, array{id: string, label: string}> */
    public function pilihanPegawai(Apel $apel): array
    {
        $peran = PeranApel::tryFrom($this->peran);

        return $peran === null ? [] : app(PenyusunApel::class)->pilihan($apel, $peran)
            ->map(fn (Pegawai $p) => ['id' => $p->id, 'label' => $p->nama])
            ->all();
    }

    /** @return array<int, array{id: string, label: string}> */
    public function pilihanBidang(Apel $apel): array
    {
        return Bidang::query()->where('is_active', true)->whereKeyNot($apel->bidang_id)
            ->orderBy('urutan')->orderBy('nama')->get()
            ->map(fn (Bidang $b) => ['id' => $b->id, 'label' => $b->nama])
            ->all();
    }

    public function susun(PenyusunApel $penyusun): void
    {
        $this->authorize(KominfoPermissions::APEL_UPDATE);

        if ($this->coba(fn () => $penyusun->susun())) {
            $this->tutup();
            $this->dispatch('toast', message: __('Jadwal apel disusun ulang.'), type: 'success');
        }
    }

    public function kirim(string $tanggal, PengabarApel $pengabar): void
    {
        $this->authorize(KominfoPermissions::APEL_UPDATE);
        $jumlah = 0;

        if ($this->coba(function () use ($pengabar, $tanggal, &$jumlah) {
            $jumlah = $pengabar->kabariManual($this->apel($tanggal));
        })) {
            $this->dispatch('toast', message: __('Notifikasi untuk :jumlah tujuan masuk antrean.', ['jumlah' => $jumlah]), type: 'success');
        }
    }

    public function bukaGanti(string $tanggal, string $peran): void
    {
        $this->authorize(KominfoPermissions::APEL_UPDATE);
        $this->tutup();
        $this->fill(['aksi' => 'ganti', 'tanggal' => $tanggal, 'peran' => $peran]);
    }

    public function bukaTunda(string $tanggal): void
    {
        $this->authorize(KominfoPermissions::APEL_UPDATE);
        $this->tutup();

        $apel = $this->apel($tanggal);
        $berikutnya = $this->apels->first(fn (Apel $a) => $a->tanggal > $tanggal && $a->bidang_id !== $apel->bidang_id);

        $this->fill(['aksi' => 'tunda', 'tanggal' => $tanggal, 'bidang_id' => $berikutnya->bidang_id ?? '']);
    }

    public function tutup(): void
    {
        $this->reset('aksi', 'tanggal', 'peran', 'pegawai_id', 'bidang_id', 'alasan');
        $this->resetValidation();
    }

    public function ganti(PenyusunApel $penyusun): void
    {
        $this->authorize(KominfoPermissions::APEL_UPDATE);
        $this->validate([
            'peran' => ['required', Rule::enum(PeranApel::class)],
            'pegawai_id' => 'required|uuid|exists:kominfo_pegawais,id',
        ]);

        $this->ubah(
            fn (Apel $apel) => $penyusun->gantiPetugas($apel, PeranApel::from($this->peran), Pegawai::findOrFail($this->pegawai_id)),
            'pegawai_id',
            __('Petugas diganti.'),
        );
    }

    public function tunda(PenyusunApel $penyusun): void
    {
        $this->authorize(KominfoPermissions::APEL_UPDATE);
        $this->validate([
            'bidang_id' => 'required|uuid|exists:kominfo_bidangs,id',
            'alasan' => 'required|string|max:255',
        ]);

        $this->ubah(
            fn (Apel $apel) => $penyusun->tunda($apel, Bidang::findOrFail($this->bidang_id), $this->alasan),
            'bidang_id',
            __('Jadwal bidang ditunda.'),
        );
    }

    private function ubah(Closure $kerja, string $kolom, string $pesan): void
    {
        $apel = $this->apel($this->tanggal);
        $petugasLama = $apel->petugas->pluck('pegawai_id')->filter()->all();

        if (! $this->coba(fn () => $kerja($apel), $kolom)) {
            return;
        }

        app(PengabarApel::class)->kabariPerubahan($apel, $petugasLama);
        $this->tutup();
        $this->dispatch('toast', message: $pesan, type: 'success');
    }

    private function coba(Closure $kerja, ?string $kolom = null): bool
    {
        try {
            $kerja();
        } catch (InvalidArgumentException|LockTimeoutException $e) {
            $pesan = $e instanceof LockTimeoutException ? __('Jadwal sedang disusun. Coba lagi sebentar.') : $e->getMessage();
            $kolom ? $this->addError($kolom, $pesan) : $this->dispatch('toast', message: $pesan, type: 'error');

            return false;
        } finally {
            unset($this->apels);
        }

        return true;
    }

    private function apel(string $tanggal): Apel
    {
        return Apel::query()->with('petugas')->where('tanggal', $tanggal)->firstOrFail();
    }

    public function render()
    {
        return view('kominfo::livewire.pages.landlord.apel.index');
    }
}
