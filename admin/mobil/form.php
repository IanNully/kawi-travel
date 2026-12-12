<?php
/**
 * Form mobil (tambah dan ubah) dengan unggah foto.
 * Perhatikan enctype="multipart/form-data": tanpa ini berkas tidak terkirim.
 */
require_once __DIR__ . '/../../includes/init.php';
wajibLogin();

$id    = (int) ($_GET['id'] ?? 0);
$mobil = null;

if ($id > 0) {
    $st = $pdo->prepare('SELECT * FROM mobil WHERE id_mobil = ?');
    $st->execute([$id]);
    $mobil = $st->fetch();
    if (!$mobil) {
        setFlash('galat', 'Mobil tidak ditemukan.');
        alihkan('admin/mobil/index.php');
    }
}

// Form hanya mengenal dua pilihan. 'dipakai_trip' dan 'tanpa_trip' dihitung sistem.
$pilihanSekarang = ($mobil['status_mobil'] ?? '') === 'maintenance' ? 'maintenance' : 'normal';

$nilai = array_merge(
    [
        'nama_mobil' => '', 'jenis' => '', 'plat_nomor' => '',
        'lokasi_mobil' => '', 'biaya_carter' => '', 'pilihan_status' => $pilihanSekarang,
    ],
    $mobil ?? [],
    ambilInputLama()
);

$judulHalaman = $id > 0 ? 'Ubah Mobil' : 'Tambah Mobil';
$menuAktif    = 'mobil';
require __DIR__ . '/../partials/header.php';
?>
<div class="kartu">
    <form method="post" action="<?= e(url('admin/mobil/simpan.php')) ?>" enctype="multipart/form-data">
        <?= inputCsrf() ?>
        <input type="hidden" name="id_mobil" value="<?= $id ?>">

        <div class="baris-dua">
            <div>
                <label for="nama_mobil">Nama mobil</label>
                <input type="text" id="nama_mobil" name="nama_mobil" maxlength="50" required
                       placeholder="mis. Toyota Innova Reborn" value="<?= e($nilai['nama_mobil']) ?>">
            </div>
            <div>
                <label for="jenis">Jenis</label>
                <input type="text" id="jenis" name="jenis" maxlength="30" required
                       placeholder="mis. MPV, Minibus" value="<?= e($nilai['jenis']) ?>">
            </div>
        </div>

        <div class="baris-dua">
            <div>
                <label for="plat_nomor">Plat nomor</label>
                <input type="text" id="plat_nomor" name="plat_nomor" maxlength="15" required
                       placeholder="mis. DA 1234 AB" value="<?= e($nilai['plat_nomor']) ?>">
            </div>
            <div>
                <label for="lokasi_mobil">Lokasi mobil (kota)</label>
                <input type="text" id="lokasi_mobil" name="lokasi_mobil" maxlength="50" required
                       value="<?= e($nilai['lokasi_mobil']) ?>">
                <p class="bantuan">Dipakai filter halaman Travel Carter. Otomatis berubah saat perjalanan selesai (Fase 3).</p>
            </div>
        </div>

        <label for="biaya_carter">Biaya carter dasar per hari (Rp)</label>
        <input type="number" id="biaya_carter" name="biaya_carter" min="0" step="1000" required
               value="<?= e($nilai['biaya_carter']) ?>">

        <label for="pilihan_status">Status</label>
        <select id="pilihan_status" name="pilihan_status">
            <option value="normal"<?= $nilai['pilihan_status'] === 'normal' ? ' selected' : '' ?>>Normal (otomatis)</option>
            <option value="maintenance"<?= $nilai['pilihan_status'] === 'maintenance' ? ' selected' : '' ?>>Maintenance/Libur</option>
        </select>
        <p class="bantuan">
            "Normal" = sistem menentukan sendiri: <em>Dipakai Trip</em> bila punya perjalanan aktif, selain itu <em>Tanpa Trip</em>.
            <?php if ($mobil): ?>Status saat ini: <?= lencanaStatusMobil($mobil['status_mobil']) ?><?php endif; ?>
        </p>

        <label for="foto">Foto mobil (JPG/PNG/WebP, maks. 2 MB)</label>
        <?php if ($mobil && !empty($mobil['foto'])): ?>
            <img class="foto-sedang" src="<?= e(url('uploads/mobil/' . $mobil['foto'])) ?>" alt="Foto saat ini">
            <div class="baris-cek">
                <input type="checkbox" id="hapus_foto" name="hapus_foto" value="1">
                <label for="hapus_foto">Hapus foto ini (bila tidak mengunggah foto baru)</label>
            </div>
            <p class="bantuan">Pilih berkas di bawah hanya bila ingin mengganti foto.</p>
        <?php endif; ?>
        <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp">

        <div class="bar-tombol">
            <button type="submit" class="tombol">Simpan</button>
            <a class="tombol tombol-abu" href="<?= e(url('admin/mobil/index.php')) ?>">Batal</a>
        </div>
    </form>
</div>
<?php require __DIR__ . '/../partials/footer.php'; ?>
