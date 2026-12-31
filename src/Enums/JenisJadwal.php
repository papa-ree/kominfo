<?php

namespace Bale\Kominfo\Enums;

enum JenisJadwal: string
{
    case Masuk = 'masuk';
    case Aktivitas = 'aktivitas';
    case Pulang = 'pulang';

    public function label(): string
    {
        return match ($this) {
            self::Masuk => 'Presensi masuk',
            self::Aktivitas => 'Aktivitas',
            self::Pulang => 'Presensi pulang',
        };
    }
}
