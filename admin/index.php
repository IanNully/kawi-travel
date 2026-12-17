<?php
require_once __DIR__ . '/../includes/init.php';
wajibLogin();

// Ringkasan angka. Nama tabel di bawah tetap (bukan dari input pengguna), aman.
$hitung = [];
foreach (['rute', 'mobil'] as $tabel) {
    $hitung[$tabel] = (int) $pdo->query("SELECT COUNT(*) FROM $tabel")->fetchColumn();
}
$hitung['tanpa_trip']  = (int) $pdo->query("SELECT COUNT(*) FROM mobil WHERE status_mobil = 'tanpa_trip'")->fetchColumn();
$hitung['maintenance'] = (int) $pdo->query("SELECT COUNT(*) FROM mobil WHERE status_mobil = 'maintenance'")->fetchColumn();
$hitung['trip_aktif']  = (int) $pdo->query("SELECT COUNT(*) FROM perjalanan WHERE status_perjalanan IN ('terjadwal','berangkat')")->fetchColumn();

// 5 perjalanan aktif terdekat.
$terdekat = $pdo->query(
    "SELECT p.id_perjalanan, p.tanggal, p.jam, p.status_perjalanan, r.asal, r.tujuan, m.nama_mobil
       FROM perjalanan p
       JOIN rute r  ON r.id_rute  = p.id_rute
       JOIN mobil m ON m.id_mobil = p.id_mobil
      WHERE p.status_perjalanan IN ('terjadwal','berangkat')
      ORDER BY p.tanggal, p.jam
      LIMIT 5"
)->fetchAll();

$perjalananperrute = $pdo->query(
    "SELECT p.id_rute, r.asal, r.tujuan, r.tarif_kursi,
     COUNT(r.id_rute) AS jumlah
     FROM rute r 
     LEFT JOIN perjalanan p ON p.id_rute = r.id_rute
     GROUP BY r.id_rute"
)->fetchAll();

$judulHalaman = 'Dashboard';
$menuAktif    = 'dashboard';
require __DIR__ . '/partials/header.php';
?>
<p>Selamat datang, <strong><?= e($_SESSION['nama_lengkap']) ?></strong>.</p>

<div class="kotak-ringkas">
    <a class="kotak" href="<?= e(url('admin/rute/index.php')) ?>">
        <span class="angka"><?= $hitung['rute'] ?></span><span>Rute</span>
    </a>
    <a class="kotak" href="<?= e(url('admin/mobil/index.php')) ?>">
        <span class="angka"><?= $hitung['mobil'] ?></span><span>Mobil</span>
    </a>
    <a class="kotak" href="<?= e(url('admin/perjalanan/index.php?status=terjadwal')) ?>">
        <span class="angka"><?= $hitung['trip_aktif'] ?></span><span>Perjalanan aktif</span>
    </a>
    <div class="kotak">
        <span class="angka"><?= $hitung['tanpa_trip'] ?></span><span>Mobil tanpa trip</span>
    </div>
    <div class="kotak">
        <span class="angka"><?= $hitung['maintenance'] ?></span><span>Mobil maintenance</span>
    </div>
</div>

<h2>Perjalanan aktif terdekat</h2>
<div class="bungkus-tabel">
    <table>
        <thead><tr><th>Tanggal</th><th>Jam</th><th>Rute</th><th>Mobil</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($terdekat as $t): ?>
            <tr>
                <td><?= e(date('d-m-Y', strtotime($t['tanggal']))) ?></td>
                <td><?= e(substr($t['jam'], 0, 5)) ?></td>
                <td><?= e($t['asal']) ?> &rarr; <?= e($t['tujuan']) ?></td>
                <td><?= e($t['nama_mobil']) ?></td>
                <td><?= lencanaStatusPerjalanan($t['status_perjalanan']) ?></td>
                <td><a class="tombol tombol-kecil" href="<?= e(url('admin/perjalanan/detail.php?id=' . (int) $t['id_perjalanan'])) ?>">Detail</a></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$terdekat): ?>
            <tr><td colspan="6" class="kosong">Belum ada perjalanan aktif.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<h2>Perjalanan Per Rute</h2>
<div class="bungkus-tabel">
    <table>
        <thead><tr><th>ID</th><th>Perjalanan</th><th>Tarif Kursi</th><th>Jumlah</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($perjalananperrute as $pr): ?>
            <tr>
                <td><?= e($pr['id_rute']) ?></td>
                <td><?= e($pr['asal']) ?> &rarr; <?= e($pr['tujuan']) ?></td>
                <td><?= e(rupiah($pr['tarif_kursi'])) ?></td>
                <td><?= e($pr['jumlah']) ?></td>
                <td><a class="tombol tombol-kecil" href="<?= e(url('admin/perjalanan/index.php?' . http_build_query(['id_rute' => $pr['id_rute']]))) ?>">Lihat jadwal</a></td> 
            </tr>
        <?php endforeach; ?>
        <?php if (!$terdekat): ?>
            <tr><td colspan="6" class="kosong">Belum ada perjalanan aktif.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
