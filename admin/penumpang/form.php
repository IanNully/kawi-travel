<?php
/**
 * Form penumpang (tambah dan ubah).
 *   form.php?id_perjalanan=5  -> tambah penumpang pada perjalanan 5
 *   form.php?id=12            -> ubah penumpang nomor 12
 */
require_once __DIR__ . '/../../includes/init.php';
wajibLogin();

$idPenumpang  = (int) ($_GET['id'] ?? 0);
$idPerjalanan = (int) ($_GET['id_perjalanan'] ?? 0);
$pn = null;

if ($idPenumpang > 0) {
    $pn = ambilPenumpang($pdo, $idPenumpang);
    if (!$pn) {
        setFlash('galat', 'Penumpang tidak ditemukan.');
        alihkan('admin/perjalanan/index.php');
    }
    $idPerjalanan = (int) $pn['id_perjalanan'];
    if (statusPenumpangAkhir($pn['status_penumpang'])) {
        setFlash('galat', 'Penumpang berstatus akhir (' . daftarStatusPenumpang()[$pn['status_penumpang']]['label'] . ') tidak bisa diubah.');
        alihkan('admin/perjalanan/detail.php?id=' . $idPerjalanan);
    }
}

// Data perjalanan (rute, mobil, tarif) untuk judul dan petunjuk harga.
$st = $pdo->prepare(
    'SELECT p.*, r.asal, r.tujuan, r.tarif_kursi, r.biaya_kursi_depan, m.nama_mobil
       FROM perjalanan p
       JOIN rute r  ON r.id_rute  = p.id_rute
       JOIN mobil m ON m.id_mobil = p.id_mobil
      WHERE p.id_perjalanan = ?'
);
$st->execute([$idPerjalanan]);
$p = $st->fetch();
if (!$p) {
    setFlash('galat', 'Perjalanan tidak ditemukan.');
    alihkan('admin/perjalanan/index.php');
}
if (!$pn && !in_array($p['status_perjalanan'], ['terjadwal', 'berangkat'], true)) {
    setFlash('galat', 'Penumpang baru hanya bisa ditambahkan pada perjalanan Terjadwal atau Berangkat.');
    alihkan('admin/perjalanan/detail.php?id=' . $idPerjalanan);
}

$lama = ambilInputLama();
$nilai = array_merge(
    ['nama' => '', 'no_hp' => '', 'titik_jemput' => ''],
    $pn ?? [],
    $lama
);

// Kursi yang tercentang: dari input lama (bila validasi gagal), atau kursi milik penumpang ini.
if (isset($lama['kursi']) && is_array($lama['kursi'])) {
    $dipilih = array_map('intval', $lama['kursi']);
} elseif ($pn) {
    $s = $pdo->prepare('SELECT id_kursi FROM kursi_perjalanan WHERE id_penumpang = ?');
    $s->execute([$idPenumpang]);
    $dipilih = array_map('intval', $s->fetchAll(PDO::FETCH_COLUMN));
} else {
    $dipilih = [];
}

$kursiPerZona = ambilKursiPerZona($pdo, $idPerjalanan);

$judulHalaman = $pn ? 'Ubah Penumpang' : 'Tambah Penumpang';
$menuAktif    = 'perjalanan';
require __DIR__ . '/../partials/header.php';
?>
<p><a href="<?= e(url('admin/perjalanan/detail.php?id=' . $idPerjalanan)) ?>">&larr; Kembali ke perjalanan</a></p>

<div class="kartu">
    <p>
        <strong><?= e($p['asal']) ?> &rarr; <?= e($p['tujuan']) ?></strong><br>
        <?= e(tanggalIndonesia($p['tanggal'])) ?>, <?= e(substr($p['jam'], 0, 5)) ?> &middot; <?= e($p['nama_mobil']) ?><br>
        <span class="teks-redup">Tarif <?= e(rupiah($p['tarif_kursi'])) ?>/kursi<?php if ((float) $p['biaya_kursi_depan'] > 0): ?>
            (+ <?= e(rupiah($p['biaya_kursi_depan'])) ?> bila memilih kursi depan)<?php endif; ?></span>
    </p>
</div>

<div class="kartu">
    <form method="post" action="<?= e(url('admin/penumpang/simpan.php')) ?>">
        <?= inputCsrf() ?>
        <input type="hidden" name="id_penumpang" value="<?= $idPenumpang ?>">
        <input type="hidden" name="id_perjalanan" value="<?= $idPerjalanan ?>">

        <label for="nama">Nama penumpang</label>
        <input type="text" id="nama" name="nama" maxlength="100" required value="<?= e($nilai['nama']) ?>">

        <label for="no_hp">No. HP / WhatsApp</label>
        <input type="text" id="no_hp" name="no_hp" maxlength="20" required inputmode="tel"
               placeholder="mis. 0812-3456-7890" value="<?= e($nilai['no_hp']) ?>">
        <p class="bantuan">Disimpan dalam format 62812... (otomatis dirapikan).</p>

        <label for="titik_jemput">Titik jemput</label>
        <input type="text" id="titik_jemput" name="titik_jemput" maxlength="255" required
               placeholder="mis. Jl. A. Yani Km 5, depan Indomaret" value="<?= e($nilai['titik_jemput']) ?>">

        <label>Kursi (pilih minimal satu)</label>
        <div class="pilih-kursi">
            <?php foreach ($kursiPerZona as $zona => $daftarKursi): ?>
                <?php foreach ($daftarKursi as $k): ?>
                    <?php
                    $milikSendiri = $pn && (int) $k['id_penumpang'] === $idPenumpang;
                    $terisiLain   = $k['status_kursi'] === 'terisi' && !$milikSendiri;
                    $centang      = in_array((int) $k['id_kursi'], $dipilih, true) && !$terisiLain;
                    ?>
                    <label class="opsi-kursi<?= $terisiLain ? ' terisi' : '' ?>">
                        <input type="checkbox" name="kursi[]" value="<?= (int) $k['id_kursi'] ?>"
                               <?= $centang ? 'checked' : '' ?> <?= $terisiLain ? 'disabled' : '' ?>>
                        <strong><?= e($k['nomor_kursi']) ?></strong>
                        <small>
                            <?php if ($terisiLain): ?>
                                <?= e($k['nama_penumpang'] ?? 'Terisi') ?>
                            <?php else: ?>
                                <?= e(ucfirst($zona)) ?>
                            <?php endif; ?>
                        </small>
                    </label>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </div>
        <p class="bantuan">Estimasi biaya dihitung otomatis oleh server saat disimpan. Kursi yang sudah terisi tidak bisa dipilih.</p>

        <div class="bar-tombol">
            <button type="submit" class="tombol">Simpan</button>
            <a class="tombol tombol-abu" href="<?= e(url('admin/perjalanan/detail.php?id=' . $idPerjalanan)) ?>">Batal</a>
        </div>
    </form>
</div>
<?php require __DIR__ . '/../partials/footer.php'; ?>
