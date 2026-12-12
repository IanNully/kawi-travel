<?php

return [
    'nama_folder' => 'kawi-travel',
    'url_dasar' => NULL,
    'zona_waktu' => 'Asia/Makassar',
    'sesi_timeout' => 1800,
    'tata_letak_kursi' => [
        'depan'     => ['awalan' => 'D', 'jumlah' => 1],
        'tengah'    => ['awalan' => 'T', 'jumlah' => 3],
        'belakang'  => ['awalan' => 'B', 'jumlah' => 2],
    ],

    'unggah' => [
        'folder'        => __DIR__.'/../uploads/mobil/',
        'maks_byte'     =>2 * 1024 *1024,
        'tipe_diizinkan'=> [
            'image/jpeg'    =>'jpg',
            'image/png'    =>'png',
            'image/webp'    =>'webp',
        ],
    ],

];