<?php
/**
 * Perlindungan CSRF.
 *
 * Alur:
 *   1. Saat membuat form, sisipkan  <?= inputCsrf() ?>   di dalam <form method="post">.
 *   2. Di file yang memproses POST, panggil  wajibCsrf();   di baris awal.
 *
 * Token acak disimpan di sesi dan juga dikirim lewat form. Situs lain tidak
 * bisa menebak token itu, jadi permintaan palsu dari luar akan ditolak.
 *
 * (Fungsi pastikanSesi() sekarang ada di helpers.php.)
 */

require_once __DIR__ . '/helpers.php';

/** Ambil token sesi ini (dibuat bila belum ada). */
function tokenCsrf(): string
{
    pastikanSesi();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Cetak <input hidden> berisi token, taruh di dalam setiap form POST. */
function inputCsrf(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(tokenCsrf()) . '">';
}

/** Cocokkan token kiriman form dengan token sesi. */
function csrfValid(?string $tokenKiriman): bool
{
    pastikanSesi();
    $tokenSesi = $_SESSION['csrf_token'] ?? '';
    // hash_equals: perbandingan aman dari serangan waktu (timing attack).
    return $tokenSesi !== '' && is_string($tokenKiriman) && hash_equals($tokenSesi, $tokenKiriman);
}

/** Panggil di awal file pemroses POST. Token salah -> hentikan dengan 403. */
function wajibCsrf(): void
{
    if (!csrfValid($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Permintaan ditolak: token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}
