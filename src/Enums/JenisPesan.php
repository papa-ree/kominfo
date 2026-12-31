<?php

namespace Bale\Kominfo\Enums;

use Paparee\Rakaca\Models\Setting;

enum JenisPesan: string
{
    case Masuk = 'masuk';
    case Aktivitas = 'aktivitas';
    case Pulang = 'pulang';
    case ApelGrup = 'apel_grup';
    case ApelPerubahan = 'apel_perubahan';
    case ApelPribadi = 'apel_pribadi';

    public function label(): string
    {
        return match ($this) {
            self::Masuk, self::Aktivitas, self::Pulang => JenisJadwal::from($this->value)->label(),
            self::ApelGrup => 'Petugas apel ke grup',
            self::ApelPerubahan => 'Perubahan petugas ke grup',
            self::ApelPribadi => 'Tugas apel ke petugas',
        };
    }

    public function keterangan(): string
    {
        return match ($this) {
            self::Masuk, self::Pulang => 'Dikirim saat presensi dibuka dan 10 menit sebelum ditutup.',
            self::Aktivitas => 'Dikirim dua kali pada menit acak di dalam rentang.',
            self::ApelGrup => 'Dikirim Kamis pukul 14.00.',
            self::ApelPerubahan => 'Dikirim saat petugas diganti atau bidang ditunda setelah jadwal dikabarkan.',
            self::ApelPribadi => 'Dikirim ke nomor petugas pada Kamis 14.00, Minggu 16.00, dan saat ada perubahan.',
        };
    }

    public function bawaan(): string
    {
        return match ($this) {
            self::Masuk => "*Pengingat presensi masuk*\nPresensi dibuka pukul {mulai} sampai {selesai}. Jangan lupa presensi sebelum pukul {selesai}.",
            self::Aktivitas => "*Pengingat aktivitas*\nSilakan isi aktivitas kegiatan Anda pukul {mulai} sampai {selesai}.",
            self::Pulang => "*Pengingat presensi pulang*\nPresensi dibuka pukul {mulai} sampai {selesai}. Jangan lupa presensi sebelum pukul {selesai}.",
            self::ApelGrup => "*Petugas apel*\n{tanggal}\nBidang: {bidang}\n\n{petugas}",
            self::ApelPerubahan => "*Perubahan petugas apel*\n{tanggal}\nBidang: {bidang}\n\n{petugas}",
            self::ApelPribadi => "*Tugas apel*\n{nama}, Anda bertugas sebagai {peran} pada apel {tanggal}.",
        };
    }

    /**
     * Isian yang boleh dipakai beserta contohnya untuk pratinjau.
     *
     * @return array<string, string>
     */
    public function contoh(): array
    {
        return match ($this) {
            self::Masuk => ['mulai' => '07.00', 'selesai' => '07.30'],
            self::Aktivitas => ['mulai' => '09.00', 'selesai' => '09.30'],
            self::Pulang => ['mulai' => '15.45', 'selesai' => '16.15'],
            self::ApelGrup, self::ApelPerubahan => [
                'tanggal' => 'Senin, 4 Januari 2027',
                'bidang' => 'Nama bidang',
                'petugas' => implode("\n", array_map(fn (PeranApel $p) => $p->label().': Nama petugas', PeranApel::cases())),
            ],
            self::ApelPribadi => [
                'nama' => 'Nama petugas',
                'peran' => PeranApel::Ajudan->label(),
                'tanggal' => 'Senin, 4 Januari 2027',
                'bidang' => 'Nama bidang',
            ],
        };
    }

    public function isi(): string
    {
        return Setting::get($this->kunci()) ?? $this->bawaan();
    }

    /** Teks yang sama dengan bawaan tidak disimpan, supaya ikut kalau bawaannya diperbarui. */
    public function simpan(string $isi): void
    {
        Setting::put($this->kunci(), $isi === $this->bawaan() ? null : $isi);
    }

    /** @param  array<string, string>  $nilai */
    public function susun(array $nilai, ?string $isi = null): string
    {
        return strtr($isi ?? $this->isi(), collect($nilai)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => $v])->all());
    }

    private function kunci(): string
    {
        return 'kominfo.pesan.'.$this->value;
    }
}
