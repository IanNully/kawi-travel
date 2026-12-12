<?php
/**
 * Unggah foto mobil (NFR-05).
 *
 * Hasil simpanFotoMobil() selalu berupa array:
 *     ['ok' => true,  'nama' => 'a1b2c3d4e5f60718.jpg']
 *     ['ok' => false, 'galat' => 'Pesan untuk admin']
 *
 * Yang disimpan di database hanya NAMA berkas, bukan path lengkap.
 */

/**
 * @param array $berkas isi $_FILES['foto']
 */
function simpanFotoMobil(array $berkas): array
{
    $konf = (require __DIR__ . '/../config/app.php')['unggah'];

    // 1. Pastikan unggahan tunggal dan tanpa galat dari PHP.
    if (!isset($berkas['error']) || is_array($berkas['error'])) {
        return ['ok' => false, 'galat' => 'Unggahan foto tidak valid.'];
    }
    if ($berkas['error'] === UPLOAD_ERR_INI_SIZE || $berkas['error'] === UPLOAD_ERR_FORM_SIZE) {
        return ['ok' => false, 'galat' => 'Ukuran foto melebihi batas ' . ($konf['maks_byte'] / 1024 / 1024) . ' MB.'];
    }
    if ($berkas['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'galat' => 'Foto gagal diunggah (kode galat ' . (int) $berkas['error'] . ').'];
    }

    // 2. Pastikan berkas ini benar-benar hasil unggahan HTTP.
    $tmp = $berkas['tmp_name'];
    if (!is_uploaded_file($tmp)) {
        return ['ok' => false, 'galat' => 'Berkas unggahan tidak valid.'];
    }

    // 3. Ukuran maksimal.
    if (filesize($tmp) > $konf['maks_byte']) {
        return ['ok' => false, 'galat' => 'Ukuran foto melebihi batas ' . ($konf['maks_byte'] / 1024 / 1024) . ' MB.'];
    }

    // 4. Tipe dicek dari ISI berkas (bukan ekstensi atau tipe kiriman browser,
    //    keduanya bisa dipalsukan). Berkas .php yang diganti nama jadi .jpg
    //    akan terbaca sebagai text/x-php dan ditolak di sini.
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($tmp);
    if (!isset($konf['tipe_diizinkan'][$mime])) {
        return ['ok' => false, 'galat' => 'Foto harus berformat JPG, PNG, atau WebP.'];
    }

    // 5. Lapis kedua: isi berkas harus bisa dibaca sebagai gambar.
    if (@getimagesize($tmp) === false) {
        return ['ok' => false, 'galat' => 'Berkas bukan gambar yang valid.'];
    }

    // 6. Nama acak + ekstensi dari tipe terdeteksi: tidak bisa ditebak dan
    //    tidak menimpa berkas lain.
    $nama   = bin2hex(random_bytes(8)) . '.' . $konf['tipe_diizinkan'][$mime];
    $folder = rtrim($konf['folder'], '/\\') . DIRECTORY_SEPARATOR;
    if (!is_dir($folder) && !mkdir($folder, 0755, true)) {
        return ['ok' => false, 'galat' => 'Folder unggahan tidak bisa dibuat.'];
    }
    if (!move_uploaded_file($tmp, $folder . $nama)) {
        return ['ok' => false, 'galat' => 'Foto gagal disimpan ke folder unggahan.'];
    }

    return ['ok' => true, 'nama' => $nama];
}

/**
 * Hapus berkas foto lama. Aman dipanggil dengan null/kosong.
 * Nama dicek polanya dulu agar nilai aneh di database
 * (mis. '../../config/app.php') tidak bisa menghapus berkas lain.
 */
function hapusFotoMobil(?string $nama): void
{
    if ($nama === null || $nama === '' || !preg_match('/^[a-f0-9]{16}\.(jpg|png|webp)$/', $nama)) {
        return;
    }
    $konf = (require __DIR__ . '/../config/app.php')['unggah'];
    $path = rtrim($konf['folder'], '/\\') . DIRECTORY_SEPARATOR . $nama;
    if (is_file($path)) {
        @unlink($path);
    }
}
