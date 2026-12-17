<?php
require_once __DIR__ . '/../../includes/init.php';
wajibLogin();

// ---------- Filter (form method GET: nilainya ikut di alamat, jadi bisa di-bookmark) ----------
$fTanggal = trim($_GET['tanggal'] ?? '');
$fStatus  = trim($_GET['status'] ?? '');
$fId  = trim($_GET['id_rute'] ?? '');
$daftarStatus = daftarStatusPerjalanan();

// Query dibangun dari potongan kondisi; nilainya SELALU lewat placeholder (?), tidak disambung ke SQL.
$kondisi = [];
$param   = [];
if ($fTanggal !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fTanggal)) {
    $kondisi[] = 'p.tanggal = ?';
    $param[]   = $fTanggal;
} else {
    $fTanggal = '';
}
if ($fStatus !== '' && isset($daftarStatus[$fStatus])) {
    $kondisi[] = 'p.status_perjalanan = ?';
    $param[]   = $fStatus;
} else {
    $fStatus = '';
}    
if ($fId !== '' && $fId) {
    $kondisi[] = 'p.id_rute = ?';
    $param[]   = $fId;
} else {
    $fId = '';
}
$where = $kondisi ? 'WHERE ' . implode(' AND ', $kondisi) : '';

// Jumlah kursi dihitung dengan subquery, bukan GROUP BY, supaya aman di semua setelan MySQL.
$sql = "SELECT p.*, r.asal, r.tujuan, m.nama_mobil, m.plat_nomor,
               (SELECT COUNT(*) FROM kursi_perjalanan k
                 WHERE k.id_perjalanan = p.id_perjalanan AND k.status_kursi = 'terisi') AS kursi_terisi,
               (SELECT COUNT(*) FROM kursi_perjalanan k
                 WHERE k.id_perjalanan = p.id_perjalanan) AS kursi_total
          FROM perjalanan p
          JOIN rute r  ON r.id_rute  = p.id_rute
          JOIN mobil m ON m.id_mobil = p.id_mobil
          $where
         ORDER BY p.tanggal DESC, p.jam DESC";
$st = $pdo->prepare($sql);
$st->execute($param);
$daftar = $st->fetchAll();

$judulHalaman = 'Daftar Perjalanan';
$menuAktif    = 'perjalanan';
require __DIR__ . '/../partials/header.php';
?>
<div class="bar-atas">
    <span class="teks-redup"><?= count($daftar) ?> perjalanan</span>
    <a class="tombol" href="<?= e(url('admin/perjalanan/form.php')) ?>">+ Tambah Perjalanan</a>
</div>

<form method="get" class="kartu baris-filter">
    <!-- <div>
        <label for="id_rute">Id Rute</label>
        <input type="number" id="id_rute" name="id_rute" value="<?= e($fId) ?>">
    </div> -->
    <div>
        <label for="tanggal">Tanggal</label>
        <input type="date" id="tanggal" name="tanggal" value="<?= e($fTanggal) ?>">
    </div>
    <div>
        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="">Semua</option>
            <?php foreach ($daftarStatus as $kunci => $info): ?>
                <option value="<?= e($kunci) ?>"<?= $fStatus === $kunci ? ' selected' : '' ?>><?= e($info['label']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="aksi">
        <button type="submit" class="tombol">Terapkan</button>
        <a class="tombol tombol-abu" href="<?= e(url('/admin/perjalanan/index.php')) ?>">Reset</a>
    </div>
</form>

<div class="bungkus-tabel">
    <table>
        <thead>
            <tr>
                <th>Tanggal</th><th>Jam</th><th>Rute</th><th>Mobil</th>
                <th>Kursi terisi</th><th>Status</th><th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($daftar as $p): ?>
            <tr>
                <td><?= e(date('d-m-Y', strtotime($p['tanggal']))) ?></td>
                <td><?= e(substr($p['jam'], 0, 5)) ?></td>
                <td><?= e($p['asal']) ?> &rarr; <?= e($p['tujuan']) ?></td>
                <td><?= e($p['nama_mobil']) ?><br><span class="teks-redup"><?= e($p['plat_nomor']) ?></span></td>
                <td><?= (int) $p['kursi_terisi'] ?> / <?= (int) $p['kursi_total'] ?></td>
                <td><?= lencanaStatusPerjalanan($p['status_perjalanan']) ?></td>
                <td>
                    <div class="aksi">
                        <a class="tombol tombol-kecil"
                           href="<?= e(url('admin/perjalanan/detail.php?id=' . (int) $p['id_perjalanan'])) ?>">Detail</a>
                        <a class="tombol tombol-kecil tombol-abu"
                           href="<?= e(url('admin/perjalanan/form.php?id=' . (int) $p['id_perjalanan'])) ?>">Ubah</a>
                        <form method="post" action="<?= e(url('admin/perjalanan/hapus.php')) ?>"
                              onsubmit="return confirm('Hapus perjalanan ini beserta kursinya?');">
                            <?= inputCsrf() ?>
                            <input type="hidden" name="id_perjalanan" value="<?= (int) $p['id_perjalanan'] ?>">
                            <button type="submit" class="tombol tombol-kecil tombol-bahaya">Hapus</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$daftar): ?>
            <tr><td colspan="7" class="kosong">Tidak ada perjalanan<?= $where ? ' untuk filter ini' : '. Klik "Tambah Perjalanan"' ?>.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../partials/footer.php'; ?>
