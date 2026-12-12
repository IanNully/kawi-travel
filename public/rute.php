<?php
/**
 * Halaman Rute & Tarif (FR-06). Hanya baca, menampilkan semua rute.
 */
require_once __DIR__ . '/../includes/init.php';

$daftar = $pdo->query('SELECT * FROM rute ORDER BY asal, tujuan')->fetchAll();

$judulHalaman = 'Rute & Tarif';
$menuAktif    = 'rute';
require __DIR__ . '/partials/header.php';
?>
<h1>Rute &amp; Tarif</h1>
<p class="teks-redup">Tarif per kursi. Kursi depan memiliki biaya tambahan.</p>

<?php if (!$daftar): ?>
    <div class="kosong"><p>Belum ada rute yang tersedia.</p></div>
<?php endif; ?>

<div class="daftar-rute">
<?php foreach ($daftar as $r): ?>
    <article class="kartu-rute">
        <h2><?= e($r['asal']) ?> &rarr; <?= e($r['tujuan']) ?></h2>
        <dl class="rincian">
            <dt>Tarif</dt><dd><strong><?= e(rupiah($r['tarif_kursi'])) ?></strong> / kursi</dd>
            <?php if ((float) $r['biaya_kursi_depan'] > 0): ?>
                <dt>Kursi depan</dt><dd>+ <?= e(rupiah($r['biaya_kursi_depan'])) ?></dd>
            <?php endif; ?>
            <?php if (!empty($r['estimasi_durasi'])): ?>
                <dt>Durasi</dt><dd><?= e($r['estimasi_durasi']) ?></dd>
            <?php endif; ?>
        </dl>
        <a class="tombol tombol-abu"
           href="<?= e(url('public/index.php?' . http_build_query(['asal' => $r['asal'], 'tujuan' => $r['tujuan']]))) ?>">Lihat jadwal</a>
    </article>
<?php endforeach; ?>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
