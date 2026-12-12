<?php
/**
 * Satu form untuk TAMBAH dan UBAH.
 *   form.php        -> tambah (kosong)
 *   form.php?id=3   -> ubah rute nomor 3 (terisi data)
 */
require_once __DIR__ . '/../../includes/init.php';
wajibLogin();

$id   = (int) ($_GET['id'] ?? 0);
$rute = null;

if ($id > 0) {
    $st = $pdo->prepare('SELECT * FROM rute WHERE id_rute = ?');
    $st->execute([$id]);
    $rute = $st->fetch();
    if (!$rute) {
        setFlash('galat', 'Rute tidak ditemukan.');
        alihkan('admin/rute/index.php');
    }
}

// Urutan prioritas isian: input lama (form gagal divalidasi) > data database > kosong.
$nilai = array_merge(
    ['asal' => '', 'tujuan' => '', 'tarif_kursi' => '', 'biaya_kursi_depan' => '0', 'estimasi_durasi' => ''],
    $rute ?? [],
    ambilInputLama()
);

$judulHalaman = $id > 0 ? 'Ubah Rute' : 'Tambah Rute';
$menuAktif    = 'rute';
require __DIR__ . '/../partials/header.php';
?>
<div class="kartu">
    <form method="post" action="<?= e(url('admin/rute/simpan.php')) ?>">
        <?= inputCsrf() ?>
        <input type="hidden" name="id_rute" value="<?= $id ?>">

        <div class="baris-dua">
            <div>
                <label for="asal">Kota asal</label>
                <input type="text" id="asal" name="asal" maxlength="50" required value="<?= e($nilai['asal']) ?>">
            </div>
            <div>
                <label for="tujuan">Kota tujuan</label>
                <input type="text" id="tujuan" name="tujuan" maxlength="50" required value="<?= e($nilai['tujuan']) ?>">
            </div>
        </div>

        <div class="baris-dua">
            <div>
                <label for="tarif_kursi">Tarif per kursi (Rp)</label>
                <input type="number" id="tarif_kursi" name="tarif_kursi" min="0" step="1000" required
                       value="<?= e($nilai['tarif_kursi']) ?>">
            </div>
            <div>
                <label for="biaya_kursi_depan">Biaya tambahan kursi depan (Rp)</label>
                <input type="number" id="biaya_kursi_depan" name="biaya_kursi_depan" min="0" step="1000" required
                       value="<?= e($nilai['biaya_kursi_depan']) ?>">
                <p class="bantuan">Ditambahkan sekali bila penumpang memilih kursi depan.</p>
            </div>
        </div>

        <label for="estimasi_durasi">Estimasi durasi (opsional)</label>
        <input type="text" id="estimasi_durasi" name="estimasi_durasi" maxlength="30"
               placeholder="mis. sekitar 12 jam" value="<?= e($nilai['estimasi_durasi'] ?? '') ?>">

        <div class="bar-tombol">
            <button type="submit" class="tombol">Simpan</button>
            <a class="tombol tombol-abu" href="<?= e(url('admin/rute/index.php')) ?>">Batal</a>
        </div>
    </form>
</div>
<?php require __DIR__ . '/../partials/footer.php'; ?>
