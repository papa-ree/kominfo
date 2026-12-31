<?php

namespace Bale\Kominfo\Models;

use Bale\Core\Traits\LogsActivity;
use Bale\Kominfo\Enums\JenisJadwal;
use Bale\Kominfo\Enums\JenisPesan;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Jadwal extends Model
{
    use HasUuids, LogsActivity;

    /** Rentang minimal, supaya dua kiriman acak selalu berjarak 5 menit atau lebih. */
    public const MENIT_MINIMAL = 15;

    protected $table = 'kominfo_jadwals';

    protected $fillable = ['jenis', 'hari', 'mulai', 'selesai', 'is_active'];

    protected $casts = [
        'jenis' => JenisJadwal::class,
        'hari' => 'array',
        'is_active' => 'boolean',
    ];

    public function batas(CarbonImmutable $tanggal): CarbonImmutable
    {
        return $tanggal->setTimeFromTimeString($this->selesai);
    }

    /**
     * Dua waktu kirim pada tanggal itu. Menit acaknya dihitung dari hash, jadi
     * hasilnya sama setiap kali scheduler bertanya.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function waktuKirim(CarbonImmutable $tanggal): array
    {
        $mulai = $tanggal->setTimeFromTimeString($this->mulai);
        $selesai = $this->batas($tanggal);

        if ($this->jenis !== JenisJadwal::Aktivitas) {
            return [$mulai, $selesai->subMinutes(10)];
        }

        $menit = (int) $mulai->diffInMinutes($selesai);
        $tengah = intdiv($menit, 2);
        $acak = fn (int $urutan, int $dari, int $sampai): int => $dari
            + crc32("{$tanggal->toDateString()}|{$this->id}|{$urutan}") % ($sampai - $dari + 1);

        return [
            $mulai->addMinutes($acak(1, 0, $tengah - 3)),
            $mulai->addMinutes($acak(2, $tengah + 2, $menit - 1)),
        ];
    }

    public function pesan(): string
    {
        return JenisPesan::from($this->jenis->value)->susun([
            'mulai' => str_replace(':', '.', $this->mulai),
            'selesai' => str_replace(':', '.', $this->selesai),
        ]);
    }
}
