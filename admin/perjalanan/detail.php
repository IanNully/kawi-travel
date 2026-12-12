<?php
/**
 * Detail perjalanan (FR-15): info, peta kursi, daftar penumpang, tombol status.
 * Penumpang ditambah/diubah mulai Fase 6; bagian itu sudah membaca data sungguhan.
 */
require_once __DIR__ . '/../../includes/init.php';
wajibLogin();

$id = (int) ($_GET['id'] ?? 0);

$st = $pdo->prepare(
    'SELECT p.*, r.asal, r.tujuan, r.tarif_kursi, r.biaya_kursi_depan,
            m.nama_mobil, m.jenis, m.plat_nomor, m.lokasi_mobil
       FROM perjalanan p
       JOIN rute r  ON r.id_rute  = p.id_rute
       JOIN mobil m ON m.id_mobil = p.id_mobil
      WHERE p.id_perjalanan = ?'
);
$st->execute([$id]);
$p = $st->fetch();
if (!$p) {
    setFlash('galat', 'Perjalanan tidak ditemukan.');
    alihkan('admin/perjalanan/index.php');
}

$kursiPerZona = ambilKursiPerZona($pdo, $id);
$terisi = $total = 0;
foreach ($kursiPerZona as $baris) {
    foreach ($baris as $k) {
        $total++;
        if ($k['status_kursi'] === 'terisi') {
            $terisi++;
        }
    }
}

$st = $pdo->prepare('SELECT * FROM penumpang WHERE id_perjalanan = ? ORDER BY dibuat_pada');
$st->execute([$id]);
$penumpang = $st->fetchAll();

$statusSekarang = daftarStatusPerjalanan()[$p['status_perjalanan']];
$daftarStatus   = daftarStatusPerjalanan();

$judulHalaman = $p['asal'] . ' → ' . $p['tujuan'];
$menuAktif    = 'perjalanan';
require __DIR__ . '/../partials/header.php';
?>
<div class="bar-atas">
    <a href="<?= e(url('admin/perjalanan/index.php')) ?>">&larr; Daftar perjalanan</a>
    <a class="tombol tombol-abu tombol-kecil" href="<?= e(url('admin/perjalanan/form.php?id=' . $id)) ?>">Ubah data</a>
</div>

<div class="kartu">
    <dl class="rincian">
        <dt>Berangkat</dt><dd><?= e(date('d-m-Y', strtotime($p['tanggal']))) ?>, pukul <?= e(substr($p['jam'], 0, 5)) ?></dd>
        <dt>Status</dt><dd><?= lencanaStatusPerjalanan($p['status_perjalanan']) ?></dd>
        <dt>Mobil</dt><dd><?= e($p['nama_mobil']) ?> (<?= e($p['jenis']) ?>), <?= e($p['plat_nomor']) ?></dd>
        <dt>Tarif</dt>
        <dd><?= e(rupiah($p['tarif_kursi'])) ?> per kursi
            <?php if ((float) $p['biaya_kursi_depan'] > 0): ?>(+ <?= e(rupiah($p['biaya_kursi_depan'])) ?> kursi depan)<?php endif; ?></dd>
        <dt>Kursi</dt><dd><?= $terisi ?> terisi dari <?= $total ?></dd>
        <?php if (!empty($p['catatan'])): ?><dt>Catatan</dt><dd><?= e($p['catatan']) ?></dd><?php endif; ?>
    </dl>

    <?php if ($statusSekarang['tujuan']): ?>
        <h2>Ubah status perjalanan</h2>
        <div class="aksi">
            <?php foreach ($statusSekarang['tujuan'] as $tujuan): ?>
                <form method="post" action="<?= e(url('admin/perjalanan/status.php')) ?>"
                      onsubmit="return confirm('<?= e($daftarStatus[$tujuan]['aksi']) ?>?');">
                    <?= inputCsrf() ?>
                    <input type="hidden" name="id_perjalanan" value="<?= $id ?>">
                    <input type="hidden" name="status_baru" value="<?= e($tujuan) ?>">
                    <button type="submit"
                            class="tombol tombol-kecil <?= $tujuan === 'dibatalkan' ? 'tombol-bahaya' : ($tujuan === 'terjadwal' ? 'tombol-abu' : '') ?>">
                        <?= e($daftarStatus[$tujuan]['aksi']) ?></button>
                </form>
            <?php endforeach; ?>
        </div>
        <?php if (in_array('selesai', $statusSekarang['tujuan'], true)): ?>
            <p class="bantuan">Saat ditandai Selesai, lokasi mobil otomatis berubah ke <?= e($p['tujuan']) ?>.</p>
        <?php endif; ?>
    <?php else: ?>
        <p class="bantuan">Status ini bersifat akhir dan tidak bisa diubah lagi.</p>
    <?php endif; ?>
</div>

<h2>Peta kursi</h2>
<div class="kartu">
    <div class="peta-kursi">
        <div class="peta-depan">Depan</div>
        <?php foreach ($kursiPerZona as $zona => $daftarKursi): ?>
            <div class="peta-baris">
                <?php foreach ($daftarKursi as $k): ?>
                    <?php $isi = $k['status_kursi'] === 'terisi'; ?>
                    <div class="kursi <?= $isi ? 'kursi-terisi' : 'kursi-tersedia' ?>"
                         title="<?= e($zona) ?>: <?= $isi ? 'terisi' : 'tersedia' ?>">
                        <strong><?= e($k['nomor_kursi']) ?></strong>
                        <small><?= $isi ? e($k['nama_penumpang'] ?? 'Terisi') : 'Kosong' ?></small>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<h2>Penumpang</h2>
<div class="bungkus-tabel">
    <table>
        <thead><tr><th>Nama</th><th>No. HP</th><th>Titik jemput</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($penumpang as $x): ?>
            <tr>
                <td><?= e($x['nama']) ?></td>
                <td><?= e($x['no_hp']) ?></td>
                <td><?= e($x['titik_jemput']) ?></td>
                <td><?= e($x['status_penumpang']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$penumpang): ?>
            <tr><td colspan="4" class="kosong">Belum ada penumpang. Fitur tambah penumpang hadir di Fase 6.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../partials/footer.php'; ?>
