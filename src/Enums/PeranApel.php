<?php

namespace Bale\Kominfo\Enums;

enum PeranApel: string
{
    case Pembina = 'pembina';
    case Pemimpin = 'pemimpin';
    case Ajudan = 'ajudan';
    case Mc = 'mc';
    case Uud = 'uud';
    case Panca = 'panca';

    public function label(): string
    {
        return match ($this) {
            self::Pembina => 'Pembina apel',
            self::Pemimpin => 'Pemimpin upacara',
            self::Ajudan => 'Ajudan',
            self::Mc => 'MC',
            self::Uud => 'Pembaca UUD 45',
            self::Panca => 'Pembaca Panca Prasetya Korpri',
        };
    }

    /**
     * Peran yang dirotasi. Pembina selalu kepala bidang, jadi tidak termasuk.
     *
     * @return array<int, self>
     */
    public static function petugas(): array
    {
        return [self::Pemimpin, self::Ajudan, self::Mc, self::Uud, self::Panca];
    }
}
