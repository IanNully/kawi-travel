<?php
require_once __DIR__ . '/../../includes/init.php';
wajibLogin();

$daftar = $pdo->query('SELECT * FROM mobil ORDER BY nama_mobil')->fetchAll();

$judulHalaman = 'Daftar Mobil';
$menuAktif    = 'mobil';
require __DIR__ . '/../partials/header.php';
?>
<div class="bar-atas">
    <span class="teks-redup"><?= count($daftar) ?> mobil</span>
    <a class="tombol" href="<?= e(url('admin/mobil/form.php')) ?>">+ Tambah Mobil</a>
</div>

<div class="bungkus-tabel">
    <table>
        <thead>
            <tr>
                <th>Foto</th><th>Mobil</th><th>Plat</th><th>Status</th>
                <th>Lokasi</th><th>Biaya carter</th><th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($daftar as $m): ?>
            <tr>
                <td>
                    <?php if (!empty($m['foto'])): ?>
                        <img class="foto-mini" src="<?= e(url('uploads/mobil/' . $m['foto'])) ?>"
                             alt="Foto <?= e($m['nama_mobil']) ?>">
                    <?php else: ?>
                        <div class="foto-kosong">Tanpa foto</div>
                    <?php endif; ?>
                </td>
                <td><strong><?= e($m['nama_mobil']) ?></strong><br><span class="teks-redup"><?= e($m['jenis']) ?></span></td>
                <td><?= e($m['plat_nomor']) ?></td>
                <td><?= lencanaStatusMobil($m['status_mobil']) ?></td>
                <td><?= e($m['lokasi_mobil']) ?></td>
                <td><?= e(rupiah($m['biaya_carter'])) ?></td>
                <td>
                    <div class="aksi">
                        <a class="tombol tombol-kecil tombol-abu"
                           href="<?= e(url('admin/mobil/form.php?id=' . (int) $m['id_mobil'])) ?>">Ubah</a>
                        <form method="post" action="<?= e(url('admin/mobil/hapus.php')) ?>"
                              onsubmit="return confirm('Hapus mobil ini? Foto ikut terhapus.');">
                            <?= inputCsrf() ?>
                            <input type="hidden" name="id_mobil" value="<?= (int) $m['id_mobil'] ?>">
                            <button type="submit" class="tombol tombol-kecil tombol-bahaya">Hapus</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$daftar): ?>
            <tr><td colspan="7" class="kosong">Belum ada mobil. Klik "Tambah Mobil".</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<p class="bantuan">Mobil yang sudah pernah dipakai perjalanan tidak bisa dihapus. Pakai status <em>Maintenance/Libur</em> pada form ubah.</p>
<?php require __DIR__ . '/../partials/footer.php'; ?>
