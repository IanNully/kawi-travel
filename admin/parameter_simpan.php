<?php
/**
 * Memproses halaman Parameter. Hanya kunci yang SUDAH ADA di tabel yang
 * diterima (daftar kunci diambil dari database, bukan dari kiriman form),
 * jadi tidak ada yang bisa menyelipkan kunci sembarangan.
 */
require_once __DIR__ . '/../includes/init.php';
wajibLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    alihkan('admin/parameter.php');
}
wajibCsrf();

$kiriman = $_POST['nilai'] ?? [];
if (!is_array($kiriman)) {
    alihkan('admin/parameter.php');
}

$semua    = semuaPengaturan($pdo);
$baru     = [];     // nilai yang lolos validasi
$galat    = [];
$inputLama = [];    // untuk mengisi ulang form bila ada galat

foreach ($semua as $kunci => $nilaiDb) {
    if (!isset($kiriman[$kunci]) || !is_string($kiriman[$kunci])) {
        continue;   // tidak dikirim -> biarkan nilai lama
    }

    // Browser mengirim baris baru sebagai \r\n; samakan menjadi \n.
    $nilai = trim(str_replace("\r\n", "\n", $kiriman[$kunci]));
    $inputLama[$kunci] = $nilai;

    if ($kunci === 'wa_admin') {
        $hp = normalisasiHp($nilai);
        if (!hpValid($hp)) {
            $galat[] = 'Nomor WhatsApp admin tidak valid. Contoh: 08123456789 (11-15 digit, diawali 08 atau 628).';
        } else {
            $baru[$kunci] = $hp;
            $inputLama[$kunci] = $hp;
        }
    } elseif ($kunci === 'batas_hari_tampil') {
        if (!ctype_digit($nilai) || (int) $nilai < 1 || (int) $nilai > 365) {
            $galat[] = 'Batas hari tampil harus angka bulat antara 1 dan 365.';
        } else {
            $baru[$kunci] = (string) (int) $nilai;
        }
    } elseif ($nilai === '') {
        $galat[] = 'Isian "' . $kunci . '" tidak boleh kosong.';
    } elseif (mb_strlen($nilai) > 2000) {
        $galat[] = 'Isian "' . $kunci . '" terlalu panjang (maksimal 2000 karakter).';
    } else {
        $baru[$kunci] = $nilai;
    }
}

if ($galat) {
    foreach ($galat as $g) {
        setFlash('galat', $g);
    }
    simpanInputLama($inputLama);
    alihkan('admin/parameter.php');
}

// Semua valid -> simpan semuanya sekaligus (satu transaksi: semua atau tidak sama sekali).
try {
    $pdo->beginTransaction();
    foreach ($baru as $kunci => $nilai) {
        simpanPengaturan($pdo, $kunci, $nilai);
    }
    $pdo->commit();
    setFlash('sukses', 'Parameter berhasil disimpan.');
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    setFlash('galat', 'Terjadi kesalahan database saat menyimpan parameter.');
}

alihkan('admin/parameter.php');
