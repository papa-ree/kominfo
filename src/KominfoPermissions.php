<?php

namespace Bale\Kominfo;

final class KominfoPermissions
{
    public const PENGINGAT_READ = 'kominfo.pengingat.read';

    public const PENGINGAT_UPDATE = 'kominfo.pengingat.update';

    public const APEL_READ = 'kominfo.apel.read';

    public const APEL_UPDATE = 'kominfo.apel.update';

    public const PEGAWAI_READ = 'kominfo.pegawai.read';

    public const PEGAWAI_CREATE = 'kominfo.pegawai.create';

    public const PEGAWAI_UPDATE = 'kominfo.pegawai.update';

    public const PEGAWAI_DELETE = 'kominfo.pegawai.delete';

    public const ALL = [
        self::PENGINGAT_READ,
        self::PENGINGAT_UPDATE,
        self::APEL_READ,
        self::APEL_UPDATE,
        self::PEGAWAI_READ,
        self::PEGAWAI_CREATE,
        self::PEGAWAI_UPDATE,
        self::PEGAWAI_DELETE,
    ];
}
