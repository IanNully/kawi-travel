<?php
require_once __DIR__ . '/../includes/init.php';

// Sudah login? Langsung ke dashboard.
if (sudahLogin()) {
    alihkan('admin/index.php');
}

$galat = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajibCsrf();

    $namaPengguna = trim($_POST['nama_pengguna'] ?? '');
    $kataSandi    = $_POST['kata_sandi'] ?? '';   // jangan di-trim: spasi bisa bagian dari sandi

    if (prosesLogin($pdo, $namaPengguna, $kataSandi)) {
        alihkan('admin/index.php');
    }
    // Pesan sengaja umum: tidak membocorkan mana yang salah (nama atau sandi).
    $galat = 'Nama pengguna atau kata sandi salah.';
}

if (($_GET['alasan'] ?? '') === 'timeout' && $galat === '') {
    $galat = 'Sesi berakhir karena lama tidak aktif. Silakan masuk lagi.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk | Admin Kawi Travel </title>
    <link rel="stylesheet" href="<?= e(url('assets/css/admin.css')) ?>">
</head>
<body class="halaman-login">
<main class="kartu-login">
    <h1>Kawi Travel <span></span></h1>
    <p class="teks-redup">Masuk ke panel admin</p>

    <?php if ($galat !== ''): ?>
        <div class="pesan pesan-galat" role="alert"><?= e($galat) ?></div>
    <?php endif; ?>

    <form method="post" autocomplete="off">
        <?= inputCsrf() ?>
        <label for="nama_pengguna">Nama pengguna</label>
        <input type="text" id="nama_pengguna" name="nama_pengguna" required autofocus
               value="<?= e($_POST['nama_pengguna'] ?? '') ?>">

        <label for="kata_sandi">Kata sandi</label>
        <input type="password" id="kata_sandi" name="kata_sandi" required>

        <button type="submit" class="tombol tombol-lebar">Masuk</button>
    </form>
</main>
</body>
</html>
