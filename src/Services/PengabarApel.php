<?php

namespace Bale\Kominfo\Services;

use Bale\Kominfo\Enums\JenisPesan;
use Bale\Kominfo\Models\Apel;
use Bale\Kominfo\Models\ApelPetugas;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;

class PengabarApel
{
    public function __construct(private PengirimWa $wa) {}

    /** Kamis 14.00 ke petugas dan grup, Minggu 16.00 ke petugas saja. */
    public function kabariTerjadwal(): int
    {
        $kini = CarbonImmutable::now();
        $tahap = match (true) {
            $kini->isThursday() && $kini->hour >= 14 && $kini->hour < 17 => 'kamis',
            $kini->isSunday() && $kini->hour >= 16 && $kini->hour < 20 => 'minggu',
            default => null,
        };

        if ($tahap === null || ! $this->wa->siap()) {
            return 0;
        }

        $apel = Apel::query()
            ->with(['bidang', 'petugas.pegawai'])
            ->where('tanggal', $kini->next(CarbonImmutable::MONDAY)->toDateString())
            ->first();

        if ($apel === null || ! $this->wa->klaim("apel:{$apel->tanggal}:{$tahap}")) {
            return 0;
        }

        $apel->update(['dikabarkan_at' => $apel->dikabarkan_at ?? now()]);

        return $this->wa->kirim(
            ($tahap === 'kamis' ? $this->wa->keGrup($this->pesanGrup($apel, JenisPesan::ApelGrup)) : [])
                + $this->pesanPribadi($apel, $apel->petugas),
            $this->batas($apel),
        );
    }

    /** Kiriman dari tombol admin, di luar jadwal Kamis dan Minggu. */
    public function kabariManual(Apel $apel): int
    {
        $apel->load(['bidang', 'petugas.pegawai']);

        if (! $this->wa->siap()) {
            throw new InvalidArgumentException(__('Pengiriman WhatsApp belum siap. Cek halaman Pengingat.'));
        }

        if (now()->gte($this->batas($apel))) {
            throw new InvalidArgumentException(__('Waktu apel sudah lewat.'));
        }

        $pesan = $this->wa->keGrup($this->pesanGrup($apel, JenisPesan::ApelGrup)) + $this->pesanPribadi($apel, $apel->petugas);

        if ($pesan === []) {
            throw new InvalidArgumentException(__('Belum ada grup aktif atau petugas yang punya nomor.'));
        }

        // Klik ganda atau dua admin sekaligus tidak boleh mengirim dua kali.
        if (! Cache::add("kominfo:apel-manual:{$apel->tanggal}", true, now()->addMinutes(5))) {
            throw new InvalidArgumentException(__('Notifikasi baru saja dikirim. Coba lagi dalam 5 menit.'));
        }

        $apel->update(['dikabarkan_at' => $apel->dikabarkan_at ?? now()]);

        return $this->wa->kirim($pesan, $this->batas($apel));
    }

    /**
     * Hanya bila jadwalnya sudah pernah dikabarkan.
     *
     * @param  array<int, string>  $petugasLama  id pegawai yang sudah menerima kabar
     */
    public function kabariPerubahan(Apel $apel, array $petugasLama): int
    {
        $apel = $apel->fresh(['bidang', 'petugas.pegawai']);

        if ($apel?->dikabarkan_at === null || ! $this->wa->siap()) {
            return 0;
        }

        return $this->wa->kirim(
            $this->wa->keGrup($this->pesanGrup($apel, JenisPesan::ApelPerubahan))
                + $this->pesanPribadi($apel, $apel->petugas->whereNotIn('pegawai_id', $petugasLama)),
            $this->batas($apel),
        );
    }

    private function batas(Apel $apel): CarbonImmutable
    {
        return $apel->hari()->setTime(7, 0);
    }

    private function tanggal(Apel $apel): string
    {
        return $apel->hari()->locale('id')->translatedFormat('l, j F Y');
    }

    private function pesanGrup(Apel $apel, JenisPesan $jenis): string
    {
        $baris = array_map(
            fn (ApelPetugas $p) => $p->peran->label().': '.($p->pegawai?->nama ?? 'belum ada'),
            $apel->susunan(),
        );

        return $jenis->susun([
            'tanggal' => $this->tanggal($apel),
            'bidang' => $apel->bidang->nama,
            'petugas' => implode("\n", $baris),
        ]);
    }

    /**
     * @param  Collection<int, ApelPetugas>  $petugas
     * @return array<string|int, string>
     */
    private function pesanPribadi(Apel $apel, Collection $petugas): array
    {
        return $petugas
            ->filter(fn (ApelPetugas $p) => $p->pegawai?->is_active && $p->pegawai->nomor)
            ->mapWithKeys(fn (ApelPetugas $p) => [
                $p->pegawai->nomor => JenisPesan::ApelPribadi->susun([
                    'nama' => $p->pegawai->nama,
                    'peran' => $p->peran->label(),
                    'tanggal' => $this->tanggal($apel),
                    'bidang' => $apel->bidang->nama,
                ]),
            ])
            ->all();
    }
}
