<?php

namespace Bale\Kominfo\Commands;

use Bale\Kominfo\Services\PenyusunApel;
use Illuminate\Console\Command;

class SusunApelCommand extends Command
{
    protected $signature = 'kominfo:susun-apel';

    protected $description = 'Susun petugas apel untuk empat Senin ke depan';

    public function handle(PenyusunApel $penyusun): int
    {
        $penyusun->susun();
        $this->info('Jadwal apel tersusun.');

        return self::SUCCESS;
    }
}
