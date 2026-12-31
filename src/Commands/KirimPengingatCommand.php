<?php

namespace Bale\Kominfo\Commands;

use Bale\Kominfo\Models\Jadwal;
use Bale\Kominfo\Models\Libur;
use Bale\Kominfo\Models\Pegawai;
use Bale\Kominfo\Services\PengirimWa;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class KirimPengingatCommand extends Command
{
    protected $signature = 'kominfo:kirim-pengingat';

    protected $description = 'Kirim pengingat presensi dan aktivitas yang sudah waktunya';

    public function handle(PengirimWa $wa): int
    {
        $kini = CarbonImmutable::now();

        if ($kini->isWeekend() || ! $wa->siap() || Libur::pada($kini)) {
            return self::SUCCESS;
        }

        foreach (Jadwal::query()->where('is_active', true)->get() as $jadwal) {
            $batas = $jadwal->batas($kini->startOfDay());

            if (! in_array($kini->dayOfWeekIso, $jadwal->hari, true) || $kini->gte($batas)) {
                continue;
            }

            // Kiriman yang terlewat bersamaan cukup satu pesan, tetapi semuanya ditandai.
            $baru = false;

            foreach ($jadwal->waktuKirim($kini->startOfDay()) as $urutan => $waktu) {
                if ($kini->gte($waktu)) {
                    $baru = $wa->klaim("pengingat:{$kini->toDateString()}:{$jadwal->id}:{$urutan}") || $baru;
                }
            }

            if ($baru) {
                $jumlah = $wa->kirim($wa->keGrup($jadwal->pesan()) + $this->pribadi($jadwal->pesan()), $batas);
                $this->info("{$jadwal->jenis->label()} {$jadwal->mulai}: {$jumlah} tujuan.");
            }
        }

        return self::SUCCESS;
    }

    /** @return array<string|int, string> */
    private function pribadi(string $pesan): array
    {
        return Pegawai::query()
            ->where('is_active', true)
            ->where('ikut_pengingat', true)
            ->whereNotNull('nomor')
            ->get()
            ->mapWithKeys(fn (Pegawai $p) => [$p->nomor => $pesan])
            ->all();
    }
}
