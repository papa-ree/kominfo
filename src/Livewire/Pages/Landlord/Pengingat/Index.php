<?php

namespace Bale\Kominfo\Livewire\Pages\Landlord\Pengingat;

use Bale\Kominfo\KominfoPermissions;
use Bale\Kominfo\Models\Grup;
use Bale\Kominfo\Models\Jadwal;
use Bale\Kominfo\Models\Libur;
use Bale\Kominfo\Models\Pegawai;
use Bale\Kominfo\Services\PengirimWa;
use Bale\Kominfo\Services\PenyusunApel;
use Bale\Kominfo\Services\SinkronLibur;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('rakaca::layouts.app')]
#[Title('Pengingat Presensi')]
class Index extends Component
{
    use AuthorizesRequests;

    /** @var array<string, array{mulai: string, selesai: string, is_active: bool}> */
    public array $jam = [];

    public string $label = '';

    public string $jid = '';

    public string $tanggal = '';

    public string $keterangan = '';

    public function mount(): void
    {
        $this->authorize(KominfoPermissions::PENGINGAT_READ);

        $this->jam = Jadwal::all()
            ->mapWithKeys(fn (Jadwal $j) => [$j->id => $j->only('mulai', 'selesai', 'is_active')])
            ->all();
    }

    public function simpanJam(): void
    {
        $this->bolehUbah();
        $this->validate([
            'jam.*.mulai' => 'required|date_format:H:i',
            'jam.*.selesai' => 'required|date_format:H:i',
            'jam.*.is_active' => 'boolean',
        ], attributes: ['jam.*.mulai' => __('jam mulai'), 'jam.*.selesai' => __('jam selesai')]);

        foreach ($this->jam as $id => $isi) {
            if (Carbon::parse($isi['mulai'])->diffInMinutes(Carbon::parse($isi['selesai']), false) < Jadwal::MENIT_MINIMAL) {
                $this->addError("jam.{$id}.selesai", __('Rentang minimal :menit menit.', ['menit' => Jadwal::MENIT_MINIMAL]));
            }
        }

        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        foreach (Jadwal::query()->findMany(array_keys($this->jam)) as $jadwal) {
            $isi = $this->jam[$jadwal->id];
            $jadwal->update(['mulai' => $isi['mulai'], 'selesai' => $isi['selesai'], 'is_active' => $isi['is_active']]);
        }

        $this->kabar(__('Jam pengingat disimpan.'));
    }

    public function tambahGrup(): void
    {
        $this->bolehUbah();
        $this->jid = trim($this->jid);

        $data = $this->validate([
            'label' => 'required|string|max:255',
            'jid' => ['required', 'string', 'max:255', 'regex:/^[\d-]+@g\.us$/', 'unique:kominfo_grups,jid'],
        ], ['jid.regex' => __('JID grup harus berupa angka dan berakhir dengan @g.us.')]);

        Grup::create($data);
        $this->reset('label', 'jid');
        $this->kabar(__('Grup ditambahkan.'));
    }

    public function alihGrup(string $id): void
    {
        $this->bolehUbah();
        $grup = Grup::findOrFail($id);
        $grup->update(['is_active' => ! $grup->is_active]);
    }

    public function hapusGrup(string $id): void
    {
        $this->bolehUbah();
        Grup::findOrFail($id)->delete();
        $this->kabar(__('Grup dihapus.'));
    }

    /** Boleh walau pengiriman belum dinyalakan, supaya jalurnya bisa dicoba lebih dulu. */
    public function ujiGrup(string $id, PengirimWa $wa): void
    {
        $this->bolehUbah();
        $grup = Grup::findOrFail($id);

        if (! PengirimWa::adaRute()) {
            $this->kabar(__('Belum bisa kirim: rute Wara untuk Kominfo belum dibuat.'), 'error');

            return;
        }

        $wa->kirim([$grup->jid => __('Pesan uji coba pengingat Kominfo.')], CarbonImmutable::now()->addMinutes(10));
        $this->kabar(__('Pesan uji coba masuk antrean. Hasilnya ada di Wara, menu Log Pesan.'));
    }

    public function tambahLibur(PenyusunApel $penyusun): void
    {
        $this->bolehUbah();
        $data = $this->validate([
            'tanggal' => 'required|date_format:Y-m-d|after_or_equal:today|unique:kominfo_liburs,tanggal',
            'keterangan' => 'required|string|max:255',
        ], ['tanggal.unique' => __('Tanggal ini sudah ada di daftar.')]);

        Libur::create($data + ['sumber' => Libur::SUMBER_MANUAL]);
        $penyusun->susun();
        $this->reset('tanggal', 'keterangan');
        $this->kabar(__('Hari libur ditambahkan.'));
    }

    public function alihLibur(string $id, PenyusunApel $penyusun): void
    {
        $this->bolehUbah();
        $libur = Libur::findOrFail($id);
        $libur->update(['is_libur' => ! $libur->is_libur]);
        $penyusun->susun();
    }

    public function hapusLibur(string $id, PenyusunApel $penyusun): void
    {
        $this->bolehUbah();
        Libur::query()->where('sumber', Libur::SUMBER_MANUAL)->findOrFail($id)->delete();
        $penyusun->susun();
        $this->kabar(__('Hari libur dihapus.'));
    }

    public function sinkronLibur(SinkronLibur $sinkron, PenyusunApel $penyusun): void
    {
        $this->bolehUbah();

        $jumlah = $sinkron->sinkron(now()->year);
        $sinkron->sinkron(now()->year + 1);
        $penyusun->susun();

        $jumlah === null
            ? $this->kabar(__('Data libur tidak bisa diambil. Data lama tetap dipakai.'), 'error')
            : $this->kabar(__('Data libur diperbarui.'));
    }

    private function bolehUbah(): void
    {
        $this->authorize(KominfoPermissions::PENGINGAT_UPDATE);
    }

    private function kabar(string $pesan, string $jenis = 'success'): void
    {
        $this->dispatch('toast', message: $pesan, type: $jenis);
    }

    public function render()
    {
        $tahun = now()->year;

        return view('kominfo::livewire.pages.landlord.pengingat.index', [
            'jadwals' => Jadwal::query()->orderBy('mulai')->get()->groupBy(fn (Jadwal $j) => implode(',', $j->hari))->sortKeys(),
            'grups' => Grup::query()->orderBy('label')->get(),
            'liburs' => Libur::query()->where('tanggal', '>=', now()->toDateString())->orderBy('tanggal')->get(),
            'adaDataTahunIni' => Libur::query()->where('sumber', Libur::SUMBER_API)
                ->whereBetween('tanggal', ["{$tahun}-01-01", "{$tahun}-12-31"])->exists(),
            'disinkron' => Libur::query()->max('disinkron_at'),
            'jumlahPribadi' => Pegawai::query()->where('is_active', true)->where('ikut_pengingat', true)->whereNotNull('nomor')->count(),
            'menyala' => (bool) config('kominfo.notify.enabled'),
            'adaRute' => PengirimWa::adaRute(),
        ]);
    }
}
