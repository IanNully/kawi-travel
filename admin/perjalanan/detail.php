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

// Penumpang beserta kode kursinya (subquery: kursi yang dipegang penumpang itu).
$st = $pdo->prepare(
    "SELECT pn.*,
            (SELECT GROUP_CONCAT(k.nomor_kursi ORDER BY k.id_kursi SEPARATOR ', ')
               FROM kursi_perjalanan k WHERE k.id_penumpang = pn.id_penumpang) AS kursi
       FROM penumpang pn
      WHERE pn.id_perjalanan = ?
      ORDER BY pn.dibuat_pada, pn.id_penumpang"
);
$st->execute([$id]);
$penumpang = $st->fetchAll();

$statusSekarang   = daftarStatusPerjalanan()[$p['status_perjalanan']];
$daftarStatus     = daftarStatusPerjalanan();
$daftarStatusPnp  = daftarStatusPenumpang();
$perjalananAktif  = in_array($p['status_perjalanan'], ['terjadwal', 'berangkat'], true);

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

<div class="bar-atas">
    <h2 class="tanpa-margin">Penumpang (<?= count($penumpang) ?>)</h2>
    <?php if ($perjalananAktif && $terisi < $total): ?>
        <a class="tombol tombol-kecil" href="<?= e(url('admin/penumpang/form.php?id_perjalanan=' . $id)) ?>">+ Tambah Penumpang</a>
    <?php elseif (!$perjalananAktif): ?>
        <span class="teks-redup">Penumpang baru tidak bisa ditambah pada perjalanan <?= e(strtolower($statusSekarang['label'])) ?>.</span>
    <?php else: ?>
        <span class="teks-redup">Semua kursi sudah terisi.</span>
    <?php endif; ?>
</div>

<div class="bungkus-tabel">
    <table>
        <thead>
            <tr><th>Nama</th><th>Titik jemput</th><th>Kursi</th><th>Estimasi</th><th>Status</th><th>Konfirmasi</th><th>Aksi</th></tr>
        </thead>
        <tbody>
        <?php foreach ($penumpang as $x): ?>
            <?php
            $info  = $daftarStatusPnp[$x['status_penumpang']] ?? null;
            $akhir = $info === null || $info['tujuan'] === [];
            $maju  = $info['maju'] ?? null;
            // Tujuan selain maju dan batal = koreksi (mundur satu langkah).
            $koreksi = $info ? array_values(array_filter($info['tujuan'], fn ($t) => $t !== $maju && $t !== 'dibatalkan')) : [];
            $bisaBatal = $info && in_array('dibatalkan', $info['tujuan'], true);
            ?>
            <tr>
                <td><strong><?= e($x['nama']) ?></strong><br><span class="teks-redup"><?= e($x['no_hp']) ?></span></td>
                <td><?= e($x['titik_jemput']) ?></td>
                <td><?= $x['kursi'] !== null && $x['kursi'] !== '' ? e($x['kursi']) : '-' ?></td>
                <td><?= e(rupiah($x['estimasi_biaya'])) ?></td>
                <td>
                    <?= lencanaStatusPenumpang($x['status_penumpang']) ?>
                    <?php if ($x['status_penumpang'] === 'dibatalkan' && !empty($x['alasan'])): ?>
                        <br><small class="teks-redup">Alasan: <?= e($x['alasan']) ?></small>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if (!empty($x['konfirmasi_dikirim_pada'])): ?>
                        <small>Dikirim<br><?= e(date('d-m H:i', strtotime($x['konfirmasi_dikirim_pada']))) ?></small>
                    <?php else: ?>
                        <small class="teks-redup">Belum dikirim</small>
                    <?php endif; ?>
                </td>
                <td>
                    <div class="aksi">
                        <?php if ($maju): ?>
                            <form method="post" action="<?= e(url('admin/penumpang/status.php')) ?>">
                                <?= inputCsrf() ?>
                                <input type="hidden" name="id_penumpang" value="<?= (int) $x['id_penumpang'] ?>">
                                <input type="hidden" name="status_baru" value="<?= e($maju) ?>">
                                <button type="submit" class="tombol tombol-kecil"><?= e($daftarStatusPnp[$maju]['aksi']) ?></button>
                            </form>
                        <?php endif; ?>

                        <?php if (!$akhir): ?>
                            <!-- Membuka WhatsApp di tab baru; halaman ini dimuat ulang agar waktu kirim tampil. -->
                            <form method="post" action="<?= e(url('admin/penumpang/konfirmasi.php')) ?>" target="_blank"
                                  onsubmit="setTimeout(function () { location.reload(); }, 1500);">
                                <?= inputCsrf() ?>
                                <input type="hidden" name="id_penumpang" value="<?= (int) $x['id_penumpang'] ?>">
                                <button type="submit" class="tombol tombol-kecil tombol-wa">Kirim Konfirmasi</button>
                            </form>
                            <a class="tombol tombol-kecil tombol-abu"
                               href="<?= e(url('admin/penumpang/form.php?id=' . (int) $x['id_penumpang'])) ?>">Ubah</a>
                        <?php endif; ?>

                        <form method="post" action="<?= e(url('admin/penumpang/hapus.php')) ?>"
                              onsubmit="return confirm('Hapus penumpang ini? Kursinya akan dilepas.');">
                            <?= inputCsrf() ?>
                            <input type="hidden" name="id_penumpang" value="<?= (int) $x['id_penumpang'] ?>">
                            <button type="submit" class="tombol tombol-kecil tombol-bahaya">Hapus</button>
                        </form>
                    </div>

                    <?php if ($koreksi || $bisaBatal): ?>
                        <details class="lainnya">
                            <summary>Lainnya</summary>
                            <?php foreach ($koreksi as $tj): ?>
                                <form method="post" action="<?= e(url('admin/penumpang/status.php')) ?>"
                                      onsubmit="return confirm('Koreksi status? (mundur satu langkah)');">
                                    <?= inputCsrf() ?>
                                    <input type="hidden" name="id_penumpang" value="<?= (int) $x['id_penumpang'] ?>">
                                    <input type="hidden" name="status_baru" value="<?= e($tj) ?>">
                                    <button type="submit" class="tombol tombol-kecil tombol-abu">Koreksi: kembali ke <?= e($daftarStatusPnp[$tj]['label']) ?></button>
                                </form>
                            <?php endforeach; ?>
                            <?php if ($bisaBatal): ?>
                                <form method="post" action="<?= e(url('admin/penumpang/status.php')) ?>" class="form-batal">
                                    <?= inputCsrf() ?>
                                    <input type="hidden" name="id_penumpang" value="<?= (int) $x['id_penumpang'] ?>">
                                    <input type="hidden" name="status_baru" value="dibatalkan">
                                    <input type="text" name="alasan" maxlength="255" required placeholder="Alasan pembatalan (wajib)"
                                           aria-label="Alasan pembatalan">
                                    <button type="submit" class="tombol tombol-kecil tombol-bahaya">Batalkan penumpang</button>
                                </form>
                            <?php endif; ?>
                        </details>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$penumpang): ?>
            <tr><td colspan="7" class="kosong">Belum ada penumpang pada perjalanan ini.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../partials/footer.php'; ?>
