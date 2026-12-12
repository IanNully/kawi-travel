<?php
/**
 * Baca dan simpan parameter dari tabel `pengaturan` (kunci -> nilai).
 *
 *   $wa = ambilPengaturan($pdo, 'wa_admin');
 *   simpanPengaturan($pdo, 'batas_hari_tampil', '60');
 *
 * Menambah parameter baru cukup INSERT satu baris di tabel, tanpa mengubah kode ini.
 */

/** Ambil satu nilai. Mengembalikan $default bila kuncinya tidak ada. */
function ambilPengaturan(PDO $pdo, string $kunci, ?string $default = null): ?string
{
    $st = $pdo->prepare('SELECT nilai_pengaturan FROM pengaturan WHERE kunci_pengaturan = ?');
    $st->execute([$kunci]);
    $nilai = $st->fetchColumn();
    return $nilai === false ? $default : (string) $nilai;
}

/** Ambil semua parameter sebagai array ['kunci' => 'nilai'], urut abjad kunci. */
function semuaPengaturan(PDO $pdo): array
{
    $hasil = [];
    $st = $pdo->query('SELECT kunci_pengaturan, nilai_pengaturan FROM pengaturan ORDER BY kunci_pengaturan');
    foreach ($st as $baris) {
        $hasil[$baris['kunci_pengaturan']] = $baris['nilai_pengaturan'];
    }
    return $hasil;
}

/**
 * Simpan satu nilai. Kunci baru dibuat, kunci lama diperbarui (upsert).
 * ON DUPLICATE KEY UPDATE jalan karena kunci_pengaturan adalah PRIMARY KEY.
 */
function simpanPengaturan(PDO $pdo, string $kunci, string $nilai): void
{
    $st = $pdo->prepare(
        'INSERT INTO pengaturan (kunci_pengaturan, nilai_pengaturan)
         VALUES (?, ?)
         ON DUPLICATE KEY UPDATE nilai_pengaturan = ?'
    );
    $st->execute([$kunci, $nilai, $nilai]);
}
