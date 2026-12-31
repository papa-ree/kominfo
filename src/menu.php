<?php

use Bale\Kominfo\KominfoPermissions;

return [
    'type' => 'landlord',

    'groups' => [
        [
            'key' => 'kominfo',
            'label' => 'Kominfo',
            'icon' => 'building-2',
            'items' => [
                [
                    'label' => 'Petugas Apel',
                    'url' => 'kominfo/apel',
                    'icon' => 'flag',
                    'permission' => KominfoPermissions::APEL_READ,
                ],
                [
                    'label' => 'Pengingat',
                    'url' => 'kominfo/pengingat',
                    'icon' => 'alarm-clock',
                    'permission' => KominfoPermissions::PENGINGAT_READ,
                ],
                [
                    'label' => 'Pesan',
                    'url' => 'kominfo/pesan',
                    'icon' => 'message-square',
                    'permission' => KominfoPermissions::PENGINGAT_READ,
                ],
                [
                    'label' => 'Pegawai',
                    'url' => 'kominfo/pegawai',
                    'icon' => 'users',
                    'permission' => KominfoPermissions::PEGAWAI_READ,
                ],
                [
                    'label' => 'Bidang',
                    'url' => 'kominfo/bidang',
                    'icon' => 'network',
                    'permission' => KominfoPermissions::PEGAWAI_READ,
                ],
            ],
        ],
    ],
];
