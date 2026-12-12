<?php
/**
 * Form perjalanan (tambah dan ubah). Status TIDAK diubah di sini; ada tombol
 * khusus di halaman detail, supaya aturan transisinya terkumpul di satu tempat.
 */
require_once __DIR__ . '/../../includes/init.php';
wajibLogin();

$id        = (int) ($_GET['id'] ?? 0);
$perjalanan = null;
$jumlahPenumpang = 0;

if ($id > 0) {
    $st = $pdo->prepare('SELECT * FROM perjalanan WHERE id_perjalanan = ?');
    $st->execute([$id]);
    $perjalanan = $st->fetch();
    if (!$perjalanan) {
        setFlash('galat', 'Perjalanan tidak ditemukan.');
        alihkan('admin/perjalanan/index.php');
    }
    $jumlahPenumpang = hitungPenumpangPerjalanan($pdo, $id);
}

$nilai = array_merge(
    ['id_rute' => '', 'id_mobil' => '', 'tanggal' => '', 'jam' => '', 'catatan' => ''],
    $perjalanan ?? [],
    ambilInputLama()
);
$nilai['jam'] = substr((string) $nilai['jam'], 0, 5);   // '08:00:00' -> '08:00'

// Pilihan rute.
$daftarRute = $pdo->query('SELECT id_rute, asal, tujuan, tarif_kursi FROM rute ORDER BY asal, tujuan')->fetchAll();

// Pilihan mobil: yang maintenance tidak ditampilkan. Pada form ubah, mobil yang
// sedang dipakai perjalanan ini tetap ditampilkan agar pilihannya tidak "hilang".
$st = $pdo->prepare(
    "SELECT id_mobil, nama_mobil, plat_nomor, lokasi_mobil, status_mobil FROM mobil
      WHERE status_mobil <> 'maintenance' OR id_mobil = ?
      ORDER BY nama_mobil"
);
$st->execute([(int) ($perjalanan['id_mobil'] ?? 0)]);
$daftarMobil = $st->fetchAll();

$judulHalaman = $id > 0 ? 'Ubah Perjalanan' : 'Tambah Perjalanan';
$menuAktif    = 'perjalanan';
require __DIR__ . '/../partials/header.php';
?>
<?php if (!$daftarRute || !$daftarMobil): ?>
    <div class="pesan pesan-info">
        Perjalanan butuh minimal satu <a href="<?= e(url('admin/rute/index.php')) ?>">rute</a> dan satu
        <a href="<?= e(url('admin/mobil/index.php')) ?>">mobil</a> (yang tidak sedang Maintenance/Libur).
    </div>
<?php else: ?>
<div class="kartu">
    <form method="post" action="<?= e(url('admin/perjalanan/simpan.php')) ?>">
        <?= inputCsrf() ?>
        <input type="hidden" name="id_perjalanan" value="<?= $id ?>">

        <label for="id_rute">Rute</label>
        <select id="id_rute" name="id_rute" required>
            <option value="">- pilih rute -</option>
            <?php foreach ($daftarRute as $r): ?>
                <option value="<?= (int) $r['id_rute'] ?>"<?= (string) $nilai['id_rute'] === (string) $r['id_rute'] ? ' selected' : '' ?>>
                    <?= e($r['asal']) ?> &rarr; <?= e($r['tujuan']) ?> (<?= e(rupiah($r['tarif_kursi'])) ?>/kursi)
                </option>
            <?php endforeach; ?>
        </select>

        <label for="id_mobil">Mobil</label>
        <select id="id_mobil" name="id_mobil" required<?= $jumlahPenumpang > 0 ? ' disabled' : '' ?>>
            <option value="">- pilih mobil -</option>
            <?php foreach ($daftarMobil as $m): ?>
                <option value="<?= (int) $m['id_mobil'] ?>"<?= (string) $nilai['id_mobil'] === (string) $m['id_mobil'] ? ' selected' : '' ?>>
                    <?= e($m['nama_mobil']) ?> (<?= e($m['plat_nomor']) ?>) &middot; di <?= e($m['lokasi_mobil']) ?>
                    <?= $m['status_mobil'] === 'maintenance' ? ' [Maintenance]' : '' ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if ($jumlahPenumpang > 0): ?>
            <!-- Field disabled tidak ikut terkirim; kirim lewat hidden agar server tetap tahu mobilnya. -->
            <input type="hidden" name="id_mobil" value="<?= (int) $perjalanan['id_mobil'] ?>">
            <p class="bantuan">Mobil tidak bisa diganti karena perjalanan ini sudah punya <?= $jumlahPenumpang ?> penumpang.</p>
        <?php endif; ?>

        <div class="baris-dua">
            <div>
                <label for="tanggal">Tanggal berangkat</label>
                <input type="date" id="tanggal" name="tanggal" required value="<?= e($nilai['tanggal']) ?>">
            </div>
            <div>
                <label for="jam">Jam berangkat</label>
                <input type="time" id="jam" name="jam" required value="<?= e($nilai['jam']) ?>">
            </div>
        </div>

        <label for="catatan">Catatan (opsional)</label>
        <input type="text" id="catatan" name="catatan" maxlength="255" value="<?= e($nilai['catatan'] ?? '') ?>">

        <?php if ($id === 0): ?>
            <p class="bantuan">Setelah disimpan, enam kursi (D1, T1, T2, T3, B1, B2) dibuat otomatis dan status mobil ikut diperbarui.</p>
        <?php endif; ?>

        <div class="bar-tombol">
            <button type="submit" class="tombol">Simpan</button>
            <a class="tombol tombol-abu" href="<?= e(url('admin/perjalanan/index.php')) ?>">Batal</a>
        </div>
    </form>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../partials/footer.php'; ?>
