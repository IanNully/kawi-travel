<?php
/**
 * Kepala halaman publik. Pemakaian di setiap halaman publik:
 *
 *     require_once __DIR__ . '/../includes/init.php';
 *     $judulHalaman = 'Jadwal Travel';
 *     $menuAktif    = 'jadwal';
 *     require __DIR__ . '/partials/header.php';
 *     ... isi ...
 *     require __DIR__ . '/partials/footer.php';
 *
 * Halaman publik TIDAK memanggil wajibLogin() (pelanggan tanpa akun, hanya baca).
 */
$judulHalaman   = $judulHalaman ?? 'Kawi Travel';
$menuAktif      = $menuAktif ?? '';
$deskripsi      = $deskripsi ?? 'Jadwal, tarif, dan peta kursi travel reguler. Pesan lewat WhatsApp.';
$namaPerusahaan = ambilPengaturan($pdo, 'nama_perusahaan', 'Kawi Travel');
$waAdmin        = ambilPengaturan($pdo, 'wa_admin', '');

// Menambah halaman publik = tambah satu baris. (Fase 5 menambahkan 'carter'.)
$menuPublik = [
    'jadwal' => ['Travel Reguler', 'public/index.php'],
    'carter' => ['Travel Carter',  'public/carter.php'],
    'rute'   => ['Rute & Tarif',   'public/rute.php'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= e($deskripsi) ?>">
    <title><?= e($judulHalaman) ?> | <?= e($namaPerusahaan) ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/css/publik.css')) ?>">
</head>
<body>
<header class="kepala">
    <div class="kepala-isi">
        <a class="logo" href="<?= e(url('public/index.php')) ?>"><?= e($namaPerusahaan) ?></a>
        <nav class="menu-publik" aria-label="Menu utama">
            <?php foreach ($menuPublik as $kunci => [$label, $path]): ?>
                <a href="<?= e(url($path)) ?>"<?= $menuAktif === $kunci ? ' class="aktif" aria-current="page"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
    </div>
</header>
<main class="konten">
