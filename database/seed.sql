-- ============================================================
-- Kawi Travel Lite - Data Awal (seed)
-- Jalankan SETELAH schema.sql.
-- Login admin awal -> nama pengguna: admin | kata sandi: admin123
-- ============================================================

USE kawi_travel;

-- 1 akun admin. Hash dibuat dengan password_hash('admin123', PASSWORD_DEFAULT).
INSERT INTO pengguna (nama_lengkap, nama_pengguna, kata_sandi_hash) VALUES
('Administrator', 'admin', '$2y$10$rcCqdgOwHUKj53Lm4IJZju5zCXhM2dL/RwnK0pT4X/pKVSpPUfmIi');

-- Beberapa rute contoh (tarif dan biaya kursi depan hanya contoh)
INSERT INTO rute (asal, tujuan, tarif_kursi, biaya_kursi_depan, estimasi_durasi) VALUES
('Banjarmasin', 'Balikpapan', 350000, 50000, 'sekitar 12 jam'),
('Balikpapan', 'Banjarmasin', 350000, 50000, 'sekitar 12 jam'),
('Banjarmasin', 'Batulicin', 150000, 25000, 'sekitar 6 jam'),
('Batulicin', 'Banjarmasin', 150000, 25000, 'sekitar 6 jam'),
('Banjarmasin', 'Samarinda', 300000, 50000, 'sekitar 10 jam');

-- 2 mobil contoh. Foto NULL dulu (diunggah lewat form admin di Fase 2).
-- Lokasi dan biaya carter (per hari) terisi untuk halaman Travel Carter.
INSERT INTO mobil (nama_mobil, jenis, plat_nomor, foto, status_mobil, lokasi_mobil, biaya_carter) VALUES
('Innova Reborn', 'MPV', 'DA 1234 AB', NULL, 'tanpa_trip', 'Banjarmasin', 1300000),
('Innova Zenix', 'MPV', 'DA 5678 CD', NULL, 'tanpa_trip', 'Balikpapan', 1500000);

-- Pengaturan awal (kunci -> nilai)
INSERT INTO pengaturan (kunci_pengaturan, nilai_pengaturan) VALUES
('wa_admin', '6281549011968'),
('nama_perusahaan', 'CV. Kawi Borneo Mandiri'),
('batas_hari_tampil', '60');

-- Template T1: pelanggan -> admin (reguler)
INSERT INTO pengaturan (kunci_pengaturan, nilai_pengaturan) VALUES
('template_t1', 'Halo admin {nama_perusahaan}, saya ingin menanyakan perjalanan berikut:
Rute: {asal} - {tujuan}
Berangkat: {tanggal}, pukul {jam}
Mobil: {mobil}
Kursi pilihan: {kursi} ({jumlah_kursi} kursi)
Estimasi biaya: {estimasi_biaya}
Mohon info ketersediaannya. Nama saya: ...
Titik jemput: ...');

-- Template T2: admin -> penumpang (konfirmasi)
INSERT INTO pengaturan (kunci_pengaturan, nilai_pengaturan) VALUES
('template_t2', 'Halo {nama}, berikut data perjalanan Anda di {nama_perusahaan}:
Rute: {asal} - {tujuan}
Berangkat: {tanggal}, pukul {jam}
Mobil: {mobil}
Kursi: {kursi}
Jemput di: {titik_jemput}
Estimasi biaya: {estimasi_biaya}
Apakah Anda siap berangkat? Balas SIAP atau BATAL.');

-- Template T3: pelanggan -> admin (carter)
INSERT INTO pengaturan (kunci_pengaturan, nilai_pengaturan) VALUES
('template_t3', 'Halo admin {nama_perusahaan}, saya ingin menanyakan carter mobil:
Mobil: {mobil} ({jenis})
Lokasi mobil: {lokasi_mobil}
Biaya carter: {biaya_carter}
Tanggal pakai: ...
Tujuan: ...
Mohon info ketersediaan dan biaya akhirnya. Nama saya: ...');
