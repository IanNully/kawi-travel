<?php
/**
 * Logika penumpang (FR-17 s/d FR-20). Dipanggil oleh halaman di admin/penumpang/.
 *
 * Prinsip:
 *  - Aturan status ada di includes/status.php, BUKAN di sini atau di tombol.
 *  - Semua perubahan penumpang + kursi dibungkus transaksi: status dan kursi
 *    selalu sejalan, tidak pernah setengah tersimpan.
 *  - Estimasi biaya dihitung SERVER dari data database, tidak dari angka kiriman browser.
 *
 * Fungsi yang bisa gagal mengembalikan ['ok' => bool, 'pesan' => string].
 */

/** Waktu sekarang menurut zona waktu aplikasi (WITA), format DATETIME MySQL. */
function waktuSekarang(): string
{
    return date('Y-m-d H:i:s');
}

/** Satu penumpang beserta data perjalanan, rute, dan mobilnya; null bila tidak ada. */
function ambilPenumpang(PDO $pdo, int $idPenumpang): ?array
{
    $st = $pdo->prepare(
        'SELECT pn.*, p.tanggal, p.jam, p.status_perjalanan,
                r.asal, r.tujuan, r.tarif_kursi, r.biaya_kursi_depan,
                m.nama_mobil, m.jenis
           FROM penumpang pn
           JOIN perjalanan p ON p.id_perjalanan = pn.id_perjalanan
           JOIN rute r       ON r.id_rute       = p.id_rute
           JOIN mobil m      ON m.id_mobil      = p.id_mobil
          WHERE pn.id_penumpang = ?'
    );
    $st->execute([$idPenumpang]);
    return $st->fetch() ?: null;
}

/** Kode kursi milik penumpang, urut sesuai peta: ['T1', 'T2']. */
function kodeKursiPenumpang(PDO $pdo, int $idPenumpang): array
{
    $st = $pdo->prepare('SELECT nomor_kursi FROM kursi_perjalanan WHERE id_penumpang = ? ORDER BY id_kursi');
    $st->execute([$idPenumpang]);
    return $st->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * Estimasi biaya = jumlah kursi x tarif_kursi, ditambah biaya_kursi_depan SEKALI
 * bila ada kursi zona 'depan'. Dihitung dari kursi yang benar-benar dipegang penumpang.
 */
function hitungEstimasiPenumpang(PDO $pdo, int $idPenumpang): float
{
    $st = $pdo->prepare(
        'SELECT r.tarif_kursi, r.biaya_kursi_depan
           FROM penumpang pn
           JOIN perjalanan p ON p.id_perjalanan = pn.id_perjalanan
           JOIN rute r       ON r.id_rute       = p.id_rute
          WHERE pn.id_penumpang = ?'
    );
    $st->execute([$idPenumpang]);
    $rute = $st->fetch();
    if (!$rute) {
        return 0.0;
    }

    $st = $pdo->prepare(
        "SELECT COUNT(*) AS jumlah, COALESCE(SUM(zona = 'depan'), 0) AS depan
           FROM kursi_perjalanan WHERE id_penumpang = ?"
    );
    $st->execute([$idPenumpang]);
    $kursi = $st->fetch();

    $jumlah = (int) $kursi['jumlah'];
    if ($jumlah === 0) {
        return 0.0;
    }
    return $jumlah * (float) $rute['tarif_kursi'] + ((int) $kursi['depan'] > 0 ? (float) $rute['biaya_kursi_depan'] : 0.0);
}

/**
 * Tambah (idPenumpang = null) atau ubah penumpang beserta kursinya (FR-17, FR-18).
 *
 * $data    : nama, no_hp (sudah dinormalisasi), titik_jemput
 * $idKursi : daftar id_kursi yang dipilih
 *
 * Pemeriksaan kursi (NFR-04) memakai UPDATE bersyarat:
 *     UPDATE kursi_perjalanan SET status_kursi='terisi', id_penumpang=?
 *      WHERE id_kursi=? AND id_perjalanan=? AND status_kursi='tersedia'
 * Bila barisnya tidak terpengaruh (rowCount != 1), berarti kursi itu bukan milik
 * perjalanan ini atau sudah terisi -> seluruh transaksi dibatalkan. Karena
 * pemeriksaan dan pengisian terjadi dalam SATU perintah, dua admin yang menekan
 * simpan bersamaan tidak bisa mendapat kursi yang sama.
 *
 * Saat mengubah, kursi lama dilepas dulu, baru kursi baru diambil (dalam transaksi
 * yang sama, jadi kalau gagal kursi lama tetap utuh).
 */
function simpanPenumpang(PDO $pdo, int $idPerjalanan, ?int $idPenumpang, array $data, array $idKursi): array
{
    $sekarang = waktuSekarang();

    try {
        $pdo->beginTransaction();

        if ($idPenumpang === null) {
            $st = $pdo->prepare(
                "INSERT INTO penumpang
                    (id_perjalanan, nama, no_hp, titik_jemput, estimasi_biaya,
                     status_penumpang, dibuat_pada, diupdate_pada)
                 VALUES (?, ?, ?, ?, 0, 'belum_siap', ?, ?)"
            );
            $st->execute([$idPerjalanan, $data['nama'], $data['no_hp'], $data['titik_jemput'], $sekarang, $sekarang]);
            $idPenumpang = (int) $pdo->lastInsertId();
        } else {
            $st = $pdo->prepare(
                'UPDATE penumpang SET nama = ?, no_hp = ?, titik_jemput = ?, diupdate_pada = ?
                  WHERE id_penumpang = ?'
            );
            $st->execute([$data['nama'], $data['no_hp'], $data['titik_jemput'], $sekarang, $idPenumpang]);

            // Lepas kursi lama (yang baru diambil sesudah ini).
            $lepas = $pdo->prepare(
                "UPDATE kursi_perjalanan SET status_kursi = 'tersedia', id_penumpang = NULL WHERE id_penumpang = ?"
            );
            $lepas->execute([$idPenumpang]);
        }

        $ambil = $pdo->prepare(
            "UPDATE kursi_perjalanan SET status_kursi = 'terisi', id_penumpang = ?
              WHERE id_kursi = ? AND id_perjalanan = ? AND status_kursi = 'tersedia'"
        );
        foreach ($idKursi as $idKursiSatu) {
            $ambil->execute([$idPenumpang, $idKursiSatu, $idPerjalanan]);
            if ($ambil->rowCount() !== 1) {
                $pdo->rollBack();   // kursi sudah terisi / bukan milik perjalanan ini -> batalkan semuanya
                return ['ok' => false, 'pesan' => 'Salah satu kursi yang dipilih sudah terisi atau tidak valid. '
                        . 'Tidak ada yang disimpan; pilih kursi lain.'];
            }
        }

        // Estimasi dihitung dari kursi yang kini benar-benar dipegang.
        $est = $pdo->prepare('UPDATE penumpang SET estimasi_biaya = ? WHERE id_penumpang = ?');
        $est->execute([hitungEstimasiPenumpang($pdo, $idPenumpang), $idPenumpang]);

        $pdo->commit();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'pesan' => 'Terjadi kesalahan database saat menyimpan penumpang.'];
    }

    return ['ok' => true, 'pesan' => 'Penumpang berhasil disimpan.', 'id' => $idPenumpang];
}

/**
 * Ubah status penumpang (FR-19). SATU-SATUNYA jalan mengubah status; semua tombol
 * memanggil fungsi ini sehingga aturannya tidak tersebar (NFR-03).
 *
 *  1. Transisi diperiksa terhadap daftarStatusPenumpang() (di server).
 *  2. Pindah ke Dibatalkan wajib beralasan.
 *  3. Status + alasan + waktu diperbarui; bila status baru memetakan kursi 'tersedia'
 *     (Dibatalkan), kursi penumpang dilepas. Semuanya satu transaksi.
 *
 * (Fase 8, FR-22 opsional: INSERT ke riwayat_status_penumpang ditambahkan di titik
 *  bertanda "RIWAYAT" di bawah, dalam transaksi yang sama.)
 */
function ubahStatusPenumpang(PDO $pdo, int $idPenumpang, string $statusBaru, string $alasan = ''): array
{
    $daftar = daftarStatusPenumpang();
    if (!isset($daftar[$statusBaru])) {
        return ['ok' => false, 'pesan' => 'Status tujuan tidak dikenal.'];
    }

    $st = $pdo->prepare('SELECT id_penumpang, nama, status_penumpang FROM penumpang WHERE id_penumpang = ?');
    $st->execute([$idPenumpang]);
    $p = $st->fetch();
    if (!$p) {
        return ['ok' => false, 'pesan' => 'Penumpang tidak ditemukan.'];
    }

    $lama = $p['status_penumpang'];
    if (!in_array($statusBaru, $daftar[$lama]['tujuan'] ?? [], true)) {
        return ['ok' => false, 'pesan' => 'Perubahan status dari ' . ($daftar[$lama]['label'] ?? $lama)
                . ' ke ' . $daftar[$statusBaru]['label'] . ' tidak diizinkan.'];
    }

    $alasan = trim($alasan);
    if (!empty($daftar[$statusBaru]['wajib_alasan'])) {
        if ($alasan === '') {
            return ['ok' => false, 'pesan' => 'Alasan pembatalan wajib diisi.'];
        }
        if (mb_strlen($alasan) > 255) {
            return ['ok' => false, 'pesan' => 'Alasan maksimal 255 karakter.'];
        }
    } else {
        $alasan = '';   // alasan hanya relevan untuk status yang mewajibkannya
    }

    try {
        $pdo->beginTransaction();

        $up = $pdo->prepare(
            'UPDATE penumpang SET status_penumpang = ?, alasan = ?, diupdate_pada = ? WHERE id_penumpang = ?'
        );
        $up->execute([$statusBaru, $alasan === '' ? null : $alasan, waktuSekarang(), $idPenumpang]);

        // Pemetaan kursi dari larik status: 'tersedia' = lepaskan kursinya.
        if ($daftar[$statusBaru]['kursi'] === 'tersedia') {
            $lepas = $pdo->prepare(
                "UPDATE kursi_perjalanan SET status_kursi = 'tersedia', id_penumpang = NULL WHERE id_penumpang = ?"
            );
            $lepas->execute([$idPenumpang]);
        }

        // RIWAYAT (Fase 8, opsional): INSERT INTO riwayat_status_penumpang di sini.

        $pdo->commit();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'pesan' => 'Terjadi kesalahan database saat mengubah status penumpang.'];
    }

    return ['ok' => true, 'pesan' => $p['nama'] . ': status menjadi ' . $daftar[$statusBaru]['label'] . '.'];
}

/** Hapus penumpang; kursinya dilepas dulu (FR-18). */
function hapusPenumpang(PDO $pdo, int $idPenumpang): array
{
    try {
        $pdo->beginTransaction();

        // Dilepas EKSPLISIT. FK hanya akan mengosongkan id_penumpang (SET NULL) tanpa
        // mengubah status_kursi, sehingga kursi bisa tertinggal 'terisi' tanpa pemilik.
        $lepas = $pdo->prepare(
            "UPDATE kursi_perjalanan SET status_kursi = 'tersedia', id_penumpang = NULL WHERE id_penumpang = ?"
        );
        $lepas->execute([$idPenumpang]);

        $hapus = $pdo->prepare('DELETE FROM penumpang WHERE id_penumpang = ?');
        $hapus->execute([$idPenumpang]);
        $ada = $hapus->rowCount() === 1;

        $pdo->commit();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'pesan' => 'Terjadi kesalahan database saat menghapus penumpang.'];
    }

    return $ada
        ? ['ok' => true, 'pesan' => 'Penumpang dihapus dan kursinya dilepas.']
        : ['ok' => false, 'pesan' => 'Penumpang tidak ditemukan atau sudah dihapus.'];
}

/**
 * Data untuk mengisi template T2 (admin -> penumpang). Semua placeholder
 * yang dikenal untuk pesan konfirmasi ada di sini; menambah placeholder baru
 * cukup menambah satu pasangan.
 */
function dataTemplatePenumpang(PDO $pdo, array $pn): array
{
    $kursi = kodeKursiPenumpang($pdo, (int) $pn['id_penumpang']);
    return [
        'nama_perusahaan' => ambilPengaturan($pdo, 'nama_perusahaan', 'Kawi Travel'),
        'nama'            => $pn['nama'],
        'asal'            => $pn['asal'],
        'tujuan'          => $pn['tujuan'],
        'tanggal'         => tanggalIndonesia($pn['tanggal']),
        'jam'             => substr($pn['jam'], 0, 5),
        'mobil'           => $pn['nama_mobil'],
        'jenis'           => $pn['jenis'],
        'kursi'           => $kursi ? implode(', ', $kursi) : '-',
        'jumlah_kursi'    => (string) count($kursi),
        'titik_jemput'    => $pn['titik_jemput'],
        'estimasi_biaya'  => rupiah($pn['estimasi_biaya']),
    ];
}
