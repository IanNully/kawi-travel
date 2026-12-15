-- ============================================================
-- Kawi Travel - Skema Database (7 tabel inti)
-- Engine: InnoDB
-- Gunakan db_kawi_travel.sql Untuk mengimport database dengan data dummy
-- ============================================================

CREATE DATABASE IF NOT EXISTS kawi_travel
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE kawi_travel;

DROP TABLE IF EXISTS kursi_perjalanan;
DROP TABLE IF EXISTS penumpang;
DROP TABLE IF EXISTS perjalanan;
DROP TABLE IF EXISTS mobil;
DROP TABLE IF EXISTS rute;
DROP TABLE IF EXISTS pengguna;
DROP TABLE IF EXISTS pengaturan;

-- ------------------------------------------------------------
-- 1. pengguna: akun admin (dibuat lewat seed.sql)
-- ------------------------------------------------------------
CREATE TABLE pengguna (
    id_pengguna      INT(11)      NOT NULL AUTO_INCREMENT,
    nama_lengkap     VARCHAR(100) NOT NULL,
    nama_pengguna    VARCHAR(50)  NOT NULL,
    kata_sandi_hash  VARCHAR(255) NOT NULL,
    PRIMARY KEY (id_pengguna),
    UNIQUE KEY uq_nama_pengguna (nama_pengguna)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 2. rute: rute dan tarif
-- ------------------------------------------------------------
CREATE TABLE rute (
    id_rute            INT(11)       NOT NULL AUTO_INCREMENT,
    asal               VARCHAR(50)   NOT NULL,
    tujuan             VARCHAR(50)   NOT NULL,
    tarif_kursi        DECIMAL(10,2) NOT NULL DEFAULT 0,
    biaya_kursi_depan  DECIMAL(10,2) NOT NULL DEFAULT 0,
    estimasi_durasi    VARCHAR(60)   NULL,
    PRIMARY KEY (id_rute)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 3. mobil: armada (dipakai reguler dan carter)
--    status_mobil: dipakai_trip | tanpa_trip | maintenance
-- ------------------------------------------------------------
CREATE TABLE mobil (
    id_mobil      INT(11)       NOT NULL AUTO_INCREMENT,
    nama_mobil    VARCHAR(50)   NOT NULL,
    jenis         VARCHAR(30)   NOT NULL,
    plat_nomor    VARCHAR(15)   NOT NULL,
    foto          VARCHAR(100)  NULL,
    status_mobil  VARCHAR(20)   NOT NULL DEFAULT 'tanpa_trip',
    lokasi_mobil  VARCHAR(50)   NOT NULL,
    biaya_carter  DECIMAL(10,2) NOT NULL DEFAULT 0,
    PRIMARY KEY (id_mobil),
    UNIQUE KEY uq_plat_nomor (plat_nomor)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 4. perjalanan: jadwal keberangkatan (rute + mobil)
--    status_perjalanan: terjadwal | berangkat | selesai | dibatalkan
--    RESTRICT = rute/mobil yang masih dipakai perjalanan tidak bisa dihapus
-- ------------------------------------------------------------
CREATE TABLE perjalanan (
    id_perjalanan      INT(11)      NOT NULL AUTO_INCREMENT,
    id_rute            INT(11)      NOT NULL,
    id_mobil           INT(11)      NOT NULL,
    tanggal            DATE         NOT NULL,
    jam                TIME         NOT NULL,
    status_perjalanan  VARCHAR(20)  NOT NULL DEFAULT 'terjadwal',
    catatan            VARCHAR(255) NULL,
    PRIMARY KEY (id_perjalanan),
    KEY idx_perjalanan_tanggal (tanggal),
    CONSTRAINT fk_perjalanan_rute
        FOREIGN KEY (id_rute)  REFERENCES rute (id_rute)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_perjalanan_mobil
        FOREIGN KEY (id_mobil) REFERENCES mobil (id_mobil)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 5. penumpang: dicatat admin
--    status_penumpang: belum_siap | siap_berangkat | sudah_dijemput |
--                      dalam_perjalanan | sampai_tujuan | dibatalkan
--    Dibuat SEBELUM kursi_perjalanan karena kursi mengacu ke tabel ini.
-- ------------------------------------------------------------
CREATE TABLE penumpang (
    id_penumpang             INT(11)       NOT NULL AUTO_INCREMENT,
    id_perjalanan            INT(11)       NOT NULL,
    nama                     VARCHAR(100)  NOT NULL,
    no_hp                    VARCHAR(15)   NOT NULL,
    titik_jemput             VARCHAR(255)  NOT NULL,
    estimasi_biaya           DECIMAL(10,2) NOT NULL DEFAULT 0,
    status_penumpang         VARCHAR(20)   NOT NULL DEFAULT 'belum_siap',
    alasan                   VARCHAR(255)  NULL,
    konfirmasi_dikirim_pada  DATETIME      NULL,
    dibuat_pada              DATETIME      NOT NULL,
    diupdate_pada            DATETIME      NOT NULL,
    PRIMARY KEY (id_penumpang),
    KEY idx_penumpang_perjalanan (id_perjalanan),
    CONSTRAINT fk_penumpang_perjalanan
        FOREIGN KEY (id_perjalanan) REFERENCES perjalanan (id_perjalanan)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 6. kursi_perjalanan: 6 kursi per perjalanan (dibuat otomatis)
--    status_kursi: tersedia | terisi
--    UNIQUE (id_perjalanan, nomor_kursi) = tidak ada kursi kembar
--    CASCADE  : kursi ikut terhapus bila perjalanannya dihapus
--    SET NULL : penumpang dihapus -> kursi jadi tanpa pemilik
-- ------------------------------------------------------------
CREATE TABLE kursi_perjalanan (
    id_kursi       INT(11)     NOT NULL AUTO_INCREMENT,
    id_perjalanan  INT(11)     NOT NULL,
    nomor_kursi    VARCHAR(5)  NOT NULL,
    zona           VARCHAR(10) NOT NULL,
    status_kursi   VARCHAR(10) NOT NULL DEFAULT 'tersedia',
    id_penumpang   INT(11)     NULL,
    PRIMARY KEY (id_kursi),
    UNIQUE KEY uq_kursi_per_perjalanan (id_perjalanan, nomor_kursi),
    KEY idx_kursi_penumpang (id_penumpang),
    CONSTRAINT fk_kursi_perjalanan
        FOREIGN KEY (id_perjalanan) REFERENCES perjalanan (id_perjalanan)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_kursi_penumpang
        FOREIGN KEY (id_penumpang)  REFERENCES penumpang (id_penumpang)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 7. pengaturan: parameter sistem (kunci -> nilai)
--    Tambah parameter baru cukup INSERT satu baris, tanpa ALTER TABLE.
-- ------------------------------------------------------------
CREATE TABLE pengaturan (
    kunci_pengaturan  VARCHAR(50) NOT NULL,
    nilai_pengaturan  TEXT        NOT NULL,
    PRIMARY KEY (kunci_pengaturan)
) ENGINE=InnoDB;
