<?php
/**
 * Konfigurasi aplikasi Buku Tamu.
 *
 * Ganti 'password_hash' dengan hash baru bila ingin mengganti password admin:
 *   php -r "echo password_hash('password-baru', PASSWORD_DEFAULT);"
 */
return [
    'nama_aplikasi' => 'Buku Tamu',
    'nama_instansi' => 'Kantor Kami',
    'admin' => [
        'username'      => 'admin',
        'password_hash' => '$2y$10$ypVVhEZUhEoJdx/1F2.1wO0Uzw/QFSVUOTjo51GAdB8MhULm/tCTG', // admin123
    ],
    'database' => __DIR__ . '/data/buku-tamu.sqlite',
];
