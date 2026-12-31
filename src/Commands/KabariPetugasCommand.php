<?php

namespace Bale\Kominfo\Commands;

use Bale\Kominfo\Services\PengabarApel;
use Illuminate\Console\Command;

class KabariPetugasCommand extends Command
{
    protected $signature = 'kominfo:kabari-petugas';

    protected $description = 'Kabari petugas apel pada Kamis dan Minggu sore';

    public function handle(PengabarApel $pengabar): int
    {
        $this->info($pengabar->kabariTerjadwal().' pesan masuk antrean.');

        return self::SUCCESS;
    }
}
