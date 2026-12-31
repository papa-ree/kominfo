<?php

namespace Bale\Kominfo\Commands;

use Bale\Kominfo\Services\PenyusunApel;
use Bale\Kominfo\Services\SinkronLibur;
use Illuminate\Console\Command;

class SinkronLiburCommand extends Command
{
    protected $signature = 'kominfo:sinkron-libur';

    protected $description = 'Ambil hari libur nasional dan cuti bersama tahun ini dan tahun depan';

    public function handle(SinkronLibur $sinkron, PenyusunApel $penyusun): int
    {
        $tahunIni = now()->year;
        $hasil = [];

        foreach ([$tahunIni, $tahunIni + 1] as $tahun) {
            $hasil[$tahun] = $sinkron->sinkron($tahun);
            $this->line($hasil[$tahun] === null
                ? "{$tahun}: tidak ada data yang bisa dipakai, data lama dipertahankan."
                : "{$tahun}: {$hasil[$tahun]} tanggal.");
        }

        $penyusun->susun();

        // Tahun depan wajar kosong sebelum SKB terbit.
        return $hasil[$tahunIni] === null ? self::FAILURE : self::SUCCESS;
    }
}
