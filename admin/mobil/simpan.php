<?php
/**
 * Memproses form mobil: validasi -> unggah foto -> simpan -> alihkan.
 * Pola sama dengan admin/rute/simpan.php, ditambah foto dan status.
 */
require_once __DIR__ . '/../../includes/init.php';
wajibLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    alihkan('admin/mobil/index.php');
}
wajibCsrf();

$id   = (int) ($_POST['id_mobil'] ?? 0);
$data = [
    'nama_mobil'     => trim($_POST['nama_mobil'] ?? ''),
    'jenis'          => trim($_POST['jenis'] ?? ''),
    // Plat dibuat huruf besar dan spasi dirapikan: 'da  1234 ab' -> 'DA 1234 AB'
    'plat_nomor'     => strtoupper(preg_replace('/\s+/', ' ', trim($_POST['plat_nomor'] ?? ''))),
    'lokasi_mobil'   => trim($_POST['lokasi_mobil'] ?? ''),
    'biaya_carter'   => trim($_POST['biaya_carter'] ?? ''),
    'pilihan_status' => $_POST['pilihan_status'] ?? 'normal',
];

// ---------- Ambil data lama bila ubah ----------
$lama = null;
if ($id > 0) {
    $st = $pdo->prepare('SELECT * FROM mobil WHERE id_mobil = ?');
    $st->execute([$id]);
    $lama = $st->fetch();
    if (!$lama) {
        setFlash('galat', 'Mobil tidak ditemukan.');
        alihkan('admin/mobil/index.php');
    }
}

// ---------- Validasi isian ----------
$galat = [];

if ($data['nama_mobil'] === '' || mb_strlen($data['nama_mobil']) > 50) {
    $galat[] = 'Nama mobil wajib diisi (maksimal 50 karakter).';
}
if ($data['jenis'] === '' || mb_strlen($data['jenis']) > 30) {
    $galat[] = 'Jenis mobil wajib diisi (maksimal 30 karakter).';
}
if ($data['plat_nomor'] === '' || mb_strlen($data['plat_nomor']) > 15) {
    $galat[] = 'Plat nomor wajib diisi (maksimal 15 karakter).';
}
if ($data['lokasi_mobil'] === '' || mb_strlen($data['lokasi_mobil']) > 50) {
    $galat[] = 'Lokasi mobil wajib diisi (maksimal 50 karakter).';
}
$biaya = parseUang($data['biaya_carter']);
if ($biaya === null) {
    $galat[] = 'Biaya carter harus berupa angka (isi 0 bila belum ada).';
}
if (!in_array($data['pilihan_status'], ['normal', 'maintenance'], true)) {
    $galat[] = 'Pilihan status tidak valid.';
}

// Aturan: mobil yang masih punya perjalanan aktif tidak boleh di-maintenance.
if ($id > 0 && $data['pilihan_status'] === 'maintenance') {
    $aktif = hitungPerjalananAktif($pdo, $id);
    if ($aktif > 0) {
        $galat[] = "Mobil ini masih punya $aktif perjalanan aktif. Selesaikan, pindahkan, atau batalkan "
                 . 'perjalanannya dulu sebelum diatur Maintenance/Libur.';
    }
}

// ---------- Foto ----------
$adaFoto  = isset($_FILES['foto']) && ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
$fotoBaru = null;

// Foto baru hanya diproses bila isian lain sudah benar, supaya tidak ada
// berkas yatim (terunggah tapi datanya tidak tersimpan).
if (!$galat && $adaFoto) {
    $hasil = simpanFotoMobil($_FILES['foto']);
    if ($hasil['ok']) {
        $fotoBaru = $hasil['nama'];
    } else {
        $galat[] = $hasil['galat'];
    }
} elseif ($galat && $adaFoto) {
    $galat[] = 'Setelah memperbaiki isian di atas, pilih ulang berkas fotonya (browser tidak menyimpannya).';
}

if ($galat) {
    foreach ($galat as $g) {
        setFlash('galat', $g);
    }
    simpanInputLama($data);
    alihkan('admin/mobil/form.php' . ($id > 0 ? '?id=' . $id : ''));
}

// ---------- Simpan ----------
$statusAwal = $data['pilihan_status'] === 'maintenance' ? 'maintenance' : 'tanpa_trip';

try {
    $pdo->beginTransaction();

    if ($id === 0) {
        $st = $pdo->prepare(
            'INSERT INTO mobil (nama_mobil, jenis, plat_nomor, foto, status_mobil, lokasi_mobil, biaya_carter)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $st->execute([
            $data['nama_mobil'], $data['jenis'], $data['plat_nomor'], $fotoBaru,
            $statusAwal, $data['lokasi_mobil'], $biaya,
        ]);
    } else {
        // Foto: baru > hapus > tetap.
        $foto = $lama['foto'];
        if ($fotoBaru !== null) {
            $foto = $fotoBaru;
        } elseif (!empty($_POST['hapus_foto'])) {
            $foto = null;
        }

        $st = $pdo->prepare(
            'UPDATE mobil SET nama_mobil = ?, jenis = ?, plat_nomor = ?, foto = ?,
                    status_mobil = ?, lokasi_mobil = ?, biaya_carter = ?
              WHERE id_mobil = ?'
        );
        $st->execute([
            $data['nama_mobil'], $data['jenis'], $data['plat_nomor'], $foto,
            $statusAwal, $data['lokasi_mobil'], $biaya, $id,
        ]);

        // Bila memilih Normal, hitung ulang: jadi 'dipakai_trip' bila ada
        // perjalanan aktif, selain itu tetap 'tanpa_trip'.
        // (Pada Maintenance fungsi ini otomatis tidak mengubah apa-apa.)
        perbaruiStatusMobil($pdo, $id);
    }

    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    hapusFotoMobil($fotoBaru);   // simpan gagal -> foto yang baru terunggah dibuang

    // Kode 1062 = nilai kembar pada kolom UNIQUE (plat_nomor).
    if (($e->errorInfo[1] ?? 0) === 1062) {
        setFlash('galat', 'Plat nomor ' . $data['plat_nomor'] . ' sudah dipakai mobil lain.');
    } else {
        setFlash('galat', 'Terjadi kesalahan database saat menyimpan mobil.');
    }
    simpanInputLama($data);
    alihkan('admin/mobil/form.php' . ($id > 0 ? '?id=' . $id : ''));
}

// Data sudah tersimpan -> baru aman menghapus berkas foto lama.
if ($lama && !empty($lama['foto']) && ($fotoBaru !== null || !empty($_POST['hapus_foto']))) {
    hapusFotoMobil($lama['foto']);
}

setFlash('sukses', $id > 0 ? 'Mobil berhasil diperbarui.' : 'Mobil berhasil ditambahkan.');
alihkan('admin/mobil/index.php');
