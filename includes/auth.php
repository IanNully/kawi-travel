<?php
/**
 * Autentikasi admin: login, logout, dan penjaga halaman.
 *
 * Cara memakai di setiap halaman admin (baris pertama setelah init):
 *     require_once __DIR__ . '/../includes/init.php';
 *     wajibLogin();
 *
 * Yang disimpan di sesi setelah login:
 *     $_SESSION['id_pengguna'], $_SESSION['nama_lengkap'], $_SESSION['aktivitas_terakhir']
 */

require_once __DIR__ . '/helpers.php';

/** Sudah login atau belum (tanpa memeriksa waktu tidak aktif). */
function sudahLogin(): bool
{
    pastikanSesi();
    return !empty($_SESSION['id_pengguna']);
}

/**
 * PENJAGA HALAMAN (NFR-01). Panggil di awal setiap halaman admin.
 *  - Belum login            -> dialihkan ke halaman login.
 *  - Tidak aktif > batas    -> sesi dihapus, dialihkan ke login dengan pesan.
 *  - Lolos                  -> waktu aktivitas terakhir diperbarui.
 */
function wajibLogin(): void
{
    if (!sudahLogin()) {
        alihkan('admin/login.php');
    }

    $app   = require __DIR__ . '/../config/app.php';
    $batas = (int) ($app['sesi_timeout'] ?? 1800);

    if (time() - (int) ($_SESSION['aktivitas_terakhir'] ?? 0) > $batas) {
        keluarkanSesi();
        alihkan('admin/login.php?alasan=timeout');
    }

    $_SESSION['aktivitas_terakhir'] = time();
}

/**
 * Cek nama pengguna + kata sandi. Mengembalikan true bila berhasil
 * (dan langsung membuat sesi login), false bila salah.
 */
function prosesLogin(PDO $pdo, string $namaPengguna, string $kataSandi): bool
{
    $st = $pdo->prepare(
        'SELECT id_pengguna, nama_lengkap, kata_sandi_hash
           FROM pengguna WHERE nama_pengguna = ?'
    );
    $st->execute([$namaPengguna]);
    $pengguna = $st->fetch();

    // Bila pengguna tidak ada, tetap jalankan password_hash/verify agar waktu
    // responsnya mirip. Penyerang jadi tidak bisa menebak nama pengguna mana
    // yang terdaftar dari cepat-lambatnya jawaban.
    $hash = $pengguna['kata_sandi_hash'] ?? password_hash('tidak-dipakai', PASSWORD_DEFAULT);

    if (!password_verify($kataSandi, $hash) || !$pengguna) {
        return false;
    }

    // Ganti ID sesi saat login: mencegah session fixation.
    session_regenerate_id(true);
    $_SESSION['id_pengguna']        = (int) $pengguna['id_pengguna'];
    $_SESSION['nama_lengkap']       = $pengguna['nama_lengkap'];
    $_SESSION['aktivitas_terakhir'] = time();
    return true;
}

/** Hapus seluruh sesi (logout atau kedaluwarsa). */
function keluarkanSesi(): void
{
    pastikanSesi();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
