<?php
require_once __DIR__ . '/../../includes/init.php';
wajibLogin();

$daftar = $pdo->query('SELECT * FROM rute ORDER BY asal, tujuan')->fetchAll();

$judulHalaman = 'Daftar Rute';
$menuAktif    = 'rute';
require __DIR__ . '/../partials/header.php';
?>
<div class="bar-atas">
    <span class="teks-redup"><?= count($daftar) ?> rute</span>
    <a class="tombol" href="<?= e(url('admin/rute/form.php')) ?>">+ Tambah Rute</a>
</div>

<div class="bungkus-tabel">
    <table>
        <thead>
            <tr>
                <th>Asal</th><th>Tujuan</th><th>Tarif/kursi</th>
                <th>Biaya kursi depan</th><th>Durasi</th><th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($daftar as $r): ?>
            <tr>
                <td><?= e($r['asal']) ?></td>
                <td><?= e($r['tujuan']) ?></td>
                <td><?= e(rupiah($r['tarif_kursi'])) ?></td>
                <td><?= e(rupiah($r['biaya_kursi_depan'])) ?></td>
                <td><?= e($r['estimasi_durasi'] ?? '-') ?></td>
                <td>
                    <div class="aksi">
                        <a class="tombol tombol-kecil tombol-abu"
                           href="<?= e(url('admin/rute/form.php?id=' . (int) $r['id_rute'])) ?>">Ubah</a>
                        <form method="post" action="<?= e(url('admin/rute/hapus.php')) ?>"
                              onsubmit="return confirm('Hapus rute ini?');">
                            <?= inputCsrf() ?>
                            <input type="hidden" name="id_rute" value="<?= (int) $r['id_rute'] ?>">
                            <button type="submit" class="tombol tombol-kecil tombol-bahaya">Hapus</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$daftar): ?>
            <tr><td colspan="6" class="kosong">Belum ada rute. Klik "Tambah Rute".</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../partials/footer.php'; ?>
