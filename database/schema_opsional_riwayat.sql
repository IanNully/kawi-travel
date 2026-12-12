-- ============================================================
-- OPSIONAL (FR-22): Riwayat perubahan status penumpang
-- Jalankan HANYA bila fitur riwayat dikerjakan.
-- Tabel lain tidak bergantung pada tabel ini.
-- ============================================================

USE kawi_travel;

DROP TABLE IF EXISTS riwayat_status_penumpang;

CREATE TABLE riwayat_status_penumpang (
    id_riwayat    INT(11)      NOT NULL AUTO_INCREMENT,
    id_penumpang  INT(11)      NOT NULL,
    status_lama   VARCHAR(20)  NULL,
    status_baru   VARCHAR(20)  NOT NULL,
    id_pengguna   INT(11)      NOT NULL,
    alasan        VARCHAR(255) NULL,
    waktu         DATETIME     NOT NULL,
    PRIMARY KEY (id_riwayat),
    CONSTRAINT fk_riwayat_penumpang
        FOREIGN KEY (id_penumpang) REFERENCES penumpang (id_penumpang)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_riwayat_pengguna
        FOREIGN KEY (id_pengguna)  REFERENCES pengguna (id_pengguna)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;
