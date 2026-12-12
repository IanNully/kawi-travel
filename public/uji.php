<?php
/**
 * Halaman uji Fase 1 (SEMENTARA, hapus setelah selesai).
 * Buka: http://localhost/kawi-travel-lite/public/uji.php
 */
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';

$app = require __DIR__ . '/../config/app.php';
date_default_timezone_set($app['zona_waktu']);

$pdo = require __DIR__ . '/../config/database.php';

// Daftar tabel inti yang harus ada.
$tabelHarus = ['pengguna', 'rute', 'mobil', 'perjalanan', 'kursi_perjalanan', 'penumpang', 'pengaturan'];
$tabelAda   = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);

// Contoh nomor HP untuk menguji normalisasiHp().
$contohHp = ['0812-3456-789', '+62 812 3456 789', '812345678', '081', 'abc'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Uji Fase 1</title>
    <style>
        body { font-family: sans-serif; max-width: 640px; margin: 1.5rem auto; padding: 0 1rem; }
        .ok { color: #15803d; } .gagal { color: #b91c1c; }
        table { border-collapse: collapse; width: 100%; }
        td, th { border: 1px solid #ccc; padding: 4px 8px; text-align: left; }
    </style>
</head>
<body>
    <h1>Uji Fase 1: Fondasi</h1>
    <p>Koneksi database: <strong class="ok">berhasil</strong></p>

    <h2>Tabel</h2>
    <ul>
    <?php foreach ($tabelHarus as $t): ?>
        <?php $ada = in_array($t, $tabelAda, true); ?>
        <li class="<?= $ada ? 'ok' : 'gagal' ?>"><?= e($t) ?>: <?= $ada ? 'ada' : 'TIDAK ADA' ?></li>
    <?php endforeach; ?>
    </ul>

    <h2>Helper</h2>
    <table>
        <tr><th>Masukan</th><th>normalisasiHp()</th><th>hpValid()</th></tr>
        <?php foreach ($contohHp as $hp): ?>
            <?php $n = normalisasiHp($hp); ?>
            <tr><td><?= e($hp) ?></td><td><?= e($n) ?></td><td><?= hpValid($n) ? 'ya' : 'tidak' ?></td></tr>
        <?php endforeach; ?>
    </table>
    <p>rupiah(350000) = <strong><?= e(rupiah(350000)) ?></strong></p>
    <p>Contoh &lt;script&gt; lewat e(): <?= e('<script>alert(1)</script>') ?></p>

    <h2>CSRF</h2>
    <p>Token sesi (dipotong): <code><?= e(substr(tokenCsrf(), 0, 12)) ?>...</code></p>
    <p>Kolom input: <code><?= e(inputCsrf()) ?></code></p>
</body>
</html>
