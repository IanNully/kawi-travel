<?php

function e($teks): string
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

/**
 * Ubah nomor HP ke format 628xx (tanpa spasi, tanda hubung, atau +).
 *   '0812-3456-789'   -> '628123456789'
 *   '+62 812 3456 789' -> '628123456789'
 *   '812345678'       -> '62812345678'
 * Fungsi ini hanya merapikan format; kelayakan nomor dicek oleh hpValid().
 */
function normalisasiHp(string $hp): string
{
    // Buang semua karakter selain angka.
    $hp = preg_replace('/\D+/', '', $hp);

    // Samakan awalannya menjadi 62.
    if (str_starts_with($hp, '0')) {
        $hp = '62' . substr($hp, 1);
    } elseif (str_starts_with($hp, '8')) {
        $hp = '62' . $hp;
    }
    return $hp;
}

/**
 * Cek nomor HP (setelah dinormalisasi) layak dipakai:
 * diawali 628, total 11-15 digit (kolom no_hp di database = 15).
 */
function hpValid(string $hpNormalize): bool
{
    return (bool) preg_match('/^628\d{8,12}$/', $hpNormalize);
}

// Format angka jadi rupiah: 350000 -> 'Rp 350.000'
function rupiah($angka): string
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

/**
 * Ubah isian uang dari form menjadi angka, atau null bila tidak valid.
 * Diterima: '350000', '350000.5'. Ditolak: '', '-5', '12abc', '1.000.000'.
 * Batas 8 digit sesuai kolom DECIMAL(10,2).
 */
function parseUang(string $teks): ?float
{
    $teks = trim($teks);
    if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $teks)) {
        return NULL;
    }
    return (float) $teks;
}

/**
 * Tanggal dalam Bahasa Indonesia: '2026-12-17' -> 'Kamis, 17 Desember 2026'
 * (denganHari = false -> '17 Desember 2026').
 * Ditulis manual karena format bawaan PHP memakai nama Inggris.
 */
function tanggalIndonesia(string $ymd, bool $denganHari = true): string
{
    $hari  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
              'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    $d = DateTime::createFromFormat('Y-m-d', $ymd);
    if (!$d) {
        return $ymd;
    }
    $teks = $d->format('j') . ' ' . $bulan[(int) $d->format('n')] . ' ' . $d->format('Y');
    return $denganHari ? $hari[(int) $d->format('w')] . ', ' . $teks : $teks;
}

/**
 * Mulai sesi dengan pengaturan aman. Aman dipanggil berkali-kali.
 *  - nama sesi khusus: tidak bentrok dengan project PHP lain di localhost
 *  - httponly: cookie tidak bisa dibaca JavaScript
 *  - samesite Lax: cookie tidak ikut terkirim pada permintaan lintas situs
 */
function pastikanSesi(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name('kawi_travel_sid');
        session_set_cookie_params([
            'path'      => '/',
            'httponly'  => true,
            'samesite'  => 'Lax',
            'secure'    => !empty($_SERVER['HTTPS']),
        ]);
        session_start();
    }
}

/**
 * Alamat dasar project, dideteksi otomatis dari lokasi folder terhadap
 * document root. Contoh: '/kawi-travel-lite' (folder di htdocs/www).
 * Bila deteksi salah (jarang, mis. alias Apache), isi 'url_dasar' di config/app.php.
 */
function urlDasar(): string
{
    static $dasar = null;
    if ($dasar !== null) {
        return $dasar;
    }

    $app = require __DIR__ . '/../config/app.php';
    if (!empty($app['url_dasar'])) {
        return $dasar = rtrim($app['url_dasar'], '/');
    }

    $root = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
    $root = rtrim(str_replace('\\', '/', $root), '/');
    $proj = str_replace('\\', '/', realpath(__DIR__ . '/..'));

    if ($root !== '' && stripos($proj, $root) === 0) {
        $dasar = substr($proj, strlen($root));
    } else {
        $dasar = '/' . $app['nama_folder'];
    }
    return $dasar;
}

// Buat alamat dari path relatif sistem: url('admin/login.php')
function url(string $path = ''): string
{
    return urlDasar() . '/' . ltrim($path, '/');
}

// Pindah halaman lalu hentikan skrip. Misal: alihkan('admin/rute/index.php');
function alihkan(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

// Pesan kilat: disimpan di sesi, tampil SEKALI di halaman berikutnya.
// Tipe : 'suskses, 'galat', 'info'.
function setFlash(string $tipe, string $pesan): void
{
    pastikanSesi();
    $_SESSION['flash'][] = ['tipe' => $tipe, 'pesan' => $pesan];
}

function ambilFlash(): array
{
    pastikanSesi();
    $flash = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Simpan isian form yang gagal divalidasi, supaya form terisi lagi
 * dan pengguna tidak mengetik ulang. Dibaca form dengan ambilInputLama().
 */
function simpanInputLama(array $data): void
{
    pastikanSesi();
    $_SESSION['input_lama'] = $data;
}

function ambilInputLama(): array
{
    pastikanSesi();
    $data = $_SESSION['input_lama'] ?? [];
    unset($_SESSION['input_lama']);
    return $data;
}