<?php

namespace Bale\Kominfo\Services;

use Bale\Kominfo\Enums\PeranApel;
use Bale\Kominfo\Models\Apel;
use Bale\Kominfo\Models\ApelPetugas;
use Bale\Kominfo\Models\Bidang;
use Bale\Kominfo\Models\Libur;
use Bale\Kominfo\Models\Pegawai;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PenyusunApel
{
    private const JUMLAH_SENIN = 4;

    /** Susun ulang Senin mendatang. Jadwal terkunci atau yang sudah dikabarkan tetap, kecuali tanggalnya libur. */
    public function susun(): void
    {
        $this->sendirian(fn () => $this->susunUlang());
    }

    /** Ganti bidang pada satu Senin. Bidang yang ditunda otomatis mendapat giliran terdekat. */
    public function tunda(Apel $apel, Bidang $pengganti, string $alasan): void
    {
        $this->sendirian(function () use ($apel, $pengganti, $alasan) {
            $apel = $this->segarkan($apel);

            if (! $pengganti->is_active || $pengganti->is($apel->bidang)) {
                throw new InvalidArgumentException('Bidang pengganti harus aktif dan berbeda dari bidang yang ditunda.');
            }

            $ditunda = $apel->bidang_id;
            $apel->petugas()->delete();
            $apel->update([
                'bidang_id' => $pengganti->id,
                'bidang_ditunda_id' => $ditunda,
                'alasan_tunda' => $alasan,
                'is_terkunci' => true,
            ]);

            $this->isiPetugas($apel->load('bidang'));
            $this->susunUlang();
        });
    }

    public function gantiPetugas(Apel $apel, PeranApel $peran, Pegawai $pegawai): void
    {
        $this->sendirian(function () use ($apel, $peran, $pegawai) {
            $apel = $this->segarkan($apel);

            if (! $this->pilihan($apel, $peran)->contains($pegawai)) {
                throw new InvalidArgumentException('Pegawai ini tidak bisa mengisi peran tersebut.');
            }

            $apel->petugas()->updateOrCreate(['peran' => $peran], ['pegawai_id' => $pegawai->id]);
            $apel->update(['is_terkunci' => true]);
            $this->susunUlang();
        });
    }

    /** @return Collection<int, Pegawai> staf bidang bertugas yang boleh mengisi peran itu dan belum bertugas di apel yang sama */
    public function pilihan(Apel $apel, PeranApel $peran): Collection
    {
        $terpakai = $apel->petugas
            ->filter(fn (ApelPetugas $p) => $p->peran !== $peran)
            ->pluck('pegawai_id')
            ->filter();

        return $apel->bidang->pegawais()->where('is_active', true)->orderBy('nama')->get()
            ->filter(fn (Pegawai $p) => ! $terpakai->contains($p->id)
                && ($peran === PeranApel::Pembina || $p->bolehPeran($peran)))
            ->values();
    }

    private function segarkan(Apel $apel): Apel
    {
        $apel = Apel::query()->with(['bidang', 'petugas'])->findOrFail($apel->id);

        if ($apel->tanggal < now()->toDateString()) {
            throw new InvalidArgumentException('Apel yang sudah lewat tidak bisa diubah.');
        }

        return $apel;
    }

    private function sendirian(Closure $kerja): void
    {
        Cache::lock('kominfo:susun-apel', 60)->block(10, fn () => DB::transaction($kerja));
    }

    private function susunUlang(): void
    {
        $hariIni = now()->toDateString();

        Apel::query()->where('tanggal', '>', $hariIni)
            ->where(fn ($q) => $q
                ->where(fn ($q) => $q->where('is_terkunci', false)->whereNull('dikabarkan_at'))
                ->orWhereIn('tanggal', Libur::query()->where('is_libur', true)->select('tanggal')))
            ->delete();

        foreach ($this->seninMendatang() as $tanggal) {
            if (Apel::query()->where('tanggal', $tanggal)->exists()) {
                continue;
            }

            $bidang = $this->bidangBerikutnya();

            if ($bidang === null) {
                return;
            }

            $this->isiPetugas(Apel::create(['tanggal' => $tanggal, 'bidang_id' => $bidang->id])->setRelation('bidang', $bidang));
        }
    }

    /** @return array<int, string> */
    private function seninMendatang(): array
    {
        $senin = CarbonImmutable::today()->next(CarbonInterface::MONDAY);
        $hasil = [];

        // Dibatasi setahun supaya daftar libur yang salah isi tidak membuat perulangan tanpa akhir.
        for ($i = 0; $i < 52 && count($hasil) < self::JUMLAH_SENIN; $i++) {
            if (! Libur::pada($senin)) {
                $hasil[] = $senin->toDateString();
            }

            $senin = $senin->addWeek();
        }

        return $hasil;
    }

    private function bidangBerikutnya(): ?Bidang
    {
        return Bidang::query()
            ->where('is_active', true)
            ->withMax('apels', 'tanggal')
            ->get()
            ->sortBy(fn (Bidang $b) => [$b->apels_max_tanggal ?? '', $b->urutan, $b->nama])
            ->first();
    }

    private function isiPetugas(Apel $apel): void
    {
        $kepala = $apel->bidang->pegawais()->where('is_kepala', true)->where('is_active', true)->first();
        $petugas = [PeranApel::Pembina->value => $kepala?->id] + $this->pilihPetugas($apel->bidang);

        foreach ($petugas as $peran => $pegawaiId) {
            $apel->petugas()->create(['peran' => $peran, 'pegawai_id' => $pegawaiId]);
        }
    }

    /**
     * Susunan termurah untuk lima peran. Urutan biaya: jumlah tugas, giliran
     * terakhir, lalu seberapa sering memegang peran itu.
     *
     * @return array<string, string|null> peran => id pegawai
     */
    private function pilihPetugas(Bidang $bidang): array
    {
        $peran = PeranApel::petugas();

        $calon = $bidang->pegawais()
            ->where('is_active', true)
            ->where('is_kepala', false)
            ->with(['tugas' => fn ($q) => $q->where('peran', '!=', PeranApel::Pembina->value)->with('apel')])
            ->get()
            ->sortBy(fn (Pegawai $p) => [$p->tugas->max('apel.tanggal') ?? '', $p->nama, $p->id])
            ->values();

        // Kunci array adalah bitmask peran yang sudah terisi.
        $terbaik = [0 => ['biaya' => 0, 'isi' => []]];

        foreach ($calon as $giliran => $pegawai) {
            $berikut = [];
            $pernah = $pegawai->tugas->countBy(fn (ApelPetugas $t) => $t->peran->value);
            $biayaDasar = $pegawai->tugas->count() * 10 ** 9 + $giliran * 10 ** 4;
            $biayaPeran = [];

            foreach ($peran as $i => $p) {
                if ($pegawai->bolehPeran($p)) {
                    $biayaPeran[$i] = $biayaDasar + ($pernah[$p->value] ?? 0);
                }
            }

            foreach ($terbaik as $mask => $susunan) {
                foreach ($biayaPeran as $i => $biayaSatu) {
                    if ($mask & (1 << $i)) {
                        continue;
                    }

                    $baru = $mask | (1 << $i);
                    $biaya = $susunan['biaya'] + $biayaSatu;

                    if (! isset($berikut[$baru]) || $biaya < $berikut[$baru]['biaya']) {
                        $berikut[$baru] = ['biaya' => $biaya, 'isi' => $susunan['isi'] + [$peran[$i]->value => $pegawai->id]];
                    }
                }
            }

            foreach ($berikut as $mask => $susunan) {
                if (! isset($terbaik[$mask]) || $susunan['biaya'] < $terbaik[$mask]['biaya']) {
                    $terbaik[$mask] = $susunan;
                }
            }
        }

        // Peran terisi terbanyak menang, baru biaya termurah.
        uksort($terbaik, fn (int $a, int $b) => [substr_count(decbin($b), '1'), $terbaik[$a]['biaya']]
            <=> [substr_count(decbin($a), '1'), $terbaik[$b]['biaya']]);

        $isi = reset($terbaik)['isi'];

        return collect($peran)->mapWithKeys(fn (PeranApel $p) => [$p->value => $isi[$p->value] ?? null])->all();
    }
}
