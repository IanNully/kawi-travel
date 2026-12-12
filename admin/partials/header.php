<?php
/**
 * Kepala halaman admin. Dipakai begini di setiap halaman:
 *
 *     $judulHalaman = 'Daftar Rute';
 *     $menuAktif    = 'rute';
 *     require __DIR__ . '/../partials/header.php';
 *     ... isi halaman ...
 *     require __DIR__ . '/../partials/footer.php';
 *
 * Prasyarat: init.php sudah dimuat dan wajibLogin() sudah dipanggil.
 */
$judulHalaman = $judulHalaman ?? 'Admin';
$menuAktif    = $menuAktif ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judulHalaman) ?> | Admin Kawi Travel</title>
    <link rel="stylesheet" href="<?= e(url('assets/css/admin.css')) ?>">
</head>
<body>
<header class="topbar">
    <div class="topbar-isi">
        <a class="merek" href="<?= e(url('admin/index.php')) ?>">Kawi Travel <span></span></a>
        <form class="form-keluar" method="post" action="<?= e(url('admin/logout.php')) ?>">
            <?= inputCsrf() ?>
            <span class="nama-pengguna"><?= e($_SESSION['nama_lengkap'] ?? '') ?></span>
            <button type="submit" class="tombol tombol-kecil tombol-garis">Keluar</button>
        </form>
    </div>
    <?php require __DIR__ . '/menu.php'; ?>
</header>

<main class="isi">
    <h1><?= e($judulHalaman) ?></h1>

    <?php foreach (ambilFlash() as $pesan): ?>
        <div class="pesan pesan-<?= e($pesan['tipe']) ?>" role="alert"><?= e($pesan['pesan']) ?></div>
    <?php endforeach; ?>
