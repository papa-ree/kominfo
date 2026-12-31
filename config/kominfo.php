<?php

return [
    'notify' => [
        'enabled' => (bool) env('KOMINFO_WA_NOTIFY', false),
        'client_name' => env('KOMINFO_WA_CLIENT_NAME', 'Kominfo (Package)'),
        'purpose' => env('KOMINFO_WA_PURPOSE', 'kominfo'),
    ],

    'libur' => [
        'url' => env('KOMINFO_LIBUR_URL', 'https://app.opica.id/api-libur/api'),
    ],
];
