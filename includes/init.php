<?php
/**
 * Pemuat awal: satu baris untuk menyiapkan semuanya.
 *
 *     require_once __DIR__ . '/../../includes/init.php';
 *
 * Setelah ini tersedia:
 *   - semua fungsi bantu (helpers, csrf, auth, pengaturan, status, mobil, unggah)
 *   - $app : Array dari config/app.php
 *   - $pdo : koneksi database
 *   - zona waktu WITA
 *
 *  panggil wajibLogin(); di halaman admin.
 */

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/pengaturan.php';
require_once __DIR__ . '/status.php';
require_once __DIR__ . '/mobil.php';
require_once __DIR__ . '/kursi.php';
require_once __DIR__ . '/perjalanan.php';
require_once __DIR__ . '/penumpang.php';
require_once __DIR__ . '/wa.php';
require_once __DIR__ . '/publik.php';
require_once __DIR__ . '/unggah.php';

$app = require __DIR__ . '/../config/app.php';
date_default_timezone_set($app['zona_waktu']);

$pdo = require __DIR__ . '/../config/database.php';
