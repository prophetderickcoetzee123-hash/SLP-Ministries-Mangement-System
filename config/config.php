<?php

declare(strict_types=1);

return [
    'app' => [
        'name'     => 'Springs of Life Prophetic Ministries',
        'short'    => 'Springs of Life',
        'tagline'  => 'Where Life Gets Better',
        'location' => 'Otjiwarongo, Namibia',
        'currency' => 'NAD',
        'authority'=> 'Apostolic Overseer — Prophet Derick Coetzee',
        'env'      => 'local', // local | production
        'debug'    => true,
    ],

    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => 'slp_ministries',
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],

    'session' => [
        'name'     => 'SLPSESSID',
        'lifetime' => 60 * 60 * 8, // 8 hours
    ],
];
