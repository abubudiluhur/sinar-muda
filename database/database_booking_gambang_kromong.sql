-- =====================================================
-- Implementasi LRS ke Database (MySQL / MariaDB)
-- Sistem Pemesanan Jasa Musik Gambang Kromong
-- =====================================================

CREATE DATABASE IF NOT EXISTS db_gambang_kromong
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE db_gambang_kromong;

-- =====================================================
-- 1. TABEL MASTER (tanpa foreign key)
-- =====================================================

CREATE TABLE personel (
    id_personel     VARCHAR(10)  NOT NULL,
    nama            VARCHAR(100) NOT NULL,
    peran_instrumen VARCHAR(50)  NOT NULL,
    no_tlp          VARCHAR(15),
    status_aktif    ENUM('Aktif','Tidak Aktif') NOT NULL DEFAULT 'Aktif',
    PRIMARY KEY (id_personel)
) ENGINE=InnoDB;

CREATE TABLE pelanggan (
    id_plg  VARCHAR(10)  NOT NULL,
    nama    VARCHAR(100) NOT NULL,
    alamat  TEXT,
    no_tlp  VARCHAR(15),
    username VARCHAR(50)  NOT NULL,   -- REVISI: login pelanggan
    password VARCHAR(255) NOT NULL,   -- REVISI: simpan hasil hash
    PRIMARY KEY (id_plg),
    UNIQUE KEY uq_pelanggan_username (username)
) ENGINE=InnoDB;

CREATE TABLE alat_musik (
    kd_alat      VARCHAR(10)  NOT NULL,
    nama_alat    VARCHAR(100) NOT NULL,
    jenis_alat   VARCHAR(50),
    jumlah_stok  INT          NOT NULL DEFAULT 0,
    kondisi      VARCHAR(50),
    harga_sewa   DECIMAL(12,2) NOT NULL DEFAULT 0,
    PRIMARY KEY (kd_alat)
) ENGINE=InnoDB;

CREATE TABLE paket (
    kd_paket           VARCHAR(10)  NOT NULL,
    nama_paket         VARCHAR(100) NOT NULL,
    harga              DECIMAL(12,2) NOT NULL DEFAULT 0,
    durasi_jam         INT          NOT NULL,
    jumlah_personel    INT          NOT NULL,
    biaya_transportasi DECIMAL(12,2) NOT NULL DEFAULT 0,
    PRIMARY KEY (kd_paket)
) ENGINE=InnoDB;

CREATE TABLE admin (
    id_admin  VARCHAR(10)  NOT NULL,
    nama      VARCHAR(100) NOT NULL,
    username  VARCHAR(50)  NOT NULL,
    password  VARCHAR(255) NOT NULL,  -- simpan hasil hash, bukan teks asli
    no_tlp    VARCHAR(15),
    PRIMARY KEY (id_admin),
    UNIQUE KEY uq_admin_username (username)
) ENGINE=InnoDB;

-- =====================================================
-- 2. TABEL TRANSAKSI (memiliki foreign key)
-- =====================================================

-- Relasi: buat (Pelanggan 1 : M Pesanan)
--         pilih (Paket 1 : M Pesanan)
--         kerjakan (Personel 1 : M Pesanan)
CREATE TABLE pesanan (
    no_pesanan     VARCHAR(15)  NOT NULL,
    tgl_pesanan    DATE         NOT NULL,
    tgl_acara      DATE         NOT NULL,
    jam_acara      TIME         NOT NULL,
    jenis_acara    VARCHAR(100),
    lokasi_acara   TEXT,
    total          DECIMAL(12,2) NOT NULL DEFAULT 0,
    status_pesanan ENUM('Menunggu','Dikonfirmasi','Selesai','Dibatalkan')
                   NOT NULL DEFAULT 'Menunggu',
    id_plg         VARCHAR(10)  NOT NULL,
    kd_paket       VARCHAR(10)  NULL,  -- REVISI: kosong untuk pesanan alat terpisah
    id_personel    VARCHAR(10)  NULL,  -- boleh kosong sampai admin menugaskan personel
    pakai_personel TINYINT(1)   NOT NULL DEFAULT 0,  -- REVISI: 1 = dengan personel, 0 = tanpa
    biaya_transportasi DECIMAL(12,2) NOT NULL DEFAULT 0,  -- REVISI: diisi admin untuk pesanan terpisah
    PRIMARY KEY (no_pesanan),
    CONSTRAINT fk_pesanan_pelanggan
        FOREIGN KEY (id_plg) REFERENCES pelanggan(id_plg)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_pesanan_paket
        FOREIGN KEY (kd_paket) REFERENCES paket(kd_paket)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_pesanan_personel
        FOREIGN KEY (id_personel) REFERENCES personel(id_personel)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- Relasi: lakukan (Pesanan 1 : 1 Pembayaran)
--         terima  (Admin 1 : M Pembayaran)
CREATE TABLE pembayaran (
    no_pembayaran     VARCHAR(15)  NOT NULL,
    jum_bayar         DECIMAL(12,2) NOT NULL,
    tgl_bayar         DATE         NOT NULL,
    metode_bayar      VARCHAR(50),
    bukti_bayar       VARCHAR(255),  -- path/nama file bukti transfer
    status_verifikasi ENUM('Menunggu','Terverifikasi','Ditolak')
                      NOT NULL DEFAULT 'Menunggu',
    tgl_verifikasi    DATE NULL,
    no_pesanan        VARCHAR(15)  NOT NULL,
    id_admin          VARCHAR(10)  NULL,  -- terisi saat admin memverifikasi
    PRIMARY KEY (no_pembayaran),
    UNIQUE KEY uq_pembayaran_pesanan (no_pesanan),  -- menjamin relasi 1:1
    CONSTRAINT fk_pembayaran_pesanan
        FOREIGN KEY (no_pesanan) REFERENCES pesanan(no_pesanan)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_pembayaran_admin
        FOREIGN KEY (id_admin) REFERENCES admin(id_admin)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- REVISI: Pesanan M : M Alat_Musik (alat yang dipilih terpisah, tanpa paket)
-- Nama tabel dan kolom ini usulan baru, bukan dari LRS awal
CREATE TABLE detail_pesanan (
    no_pesanan VARCHAR(15)   NOT NULL,
    kd_alat    VARCHAR(10)   NOT NULL,
    jumlah     INT           NOT NULL,
    harga_sewa DECIMAL(12,2) NOT NULL,  -- harga saat dipesan
    PRIMARY KEY (no_pesanan, kd_alat),
    CONSTRAINT fk_detail_pesanan
        FOREIGN KEY (no_pesanan) REFERENCES pesanan(no_pesanan)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_detail_alat
        FOREIGN KEY (kd_alat) REFERENCES alat_musik(kd_alat)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Relasi: lihat (Pelanggan M : M Alat_Musik)
-- Relasi M:M harus dipecah menjadi tabel penghubung
CREATE TABLE lihat (
    id_plg  VARCHAR(10) NOT NULL,
    kd_alat VARCHAR(10) NOT NULL,
    PRIMARY KEY (id_plg, kd_alat),
    CONSTRAINT fk_lihat_pelanggan
        FOREIGN KEY (id_plg) REFERENCES pelanggan(id_plg)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_lihat_alat
        FOREIGN KEY (kd_alat) REFERENCES alat_musik(kd_alat)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- 3. DATA CONTOH (untuk pengujian)
-- Akun demo:  admin / admin123   |   budi / budi123   |   siti / siti123
-- =====================================================

INSERT INTO admin (id_admin, nama, username, password, no_tlp) VALUES
('ADM01', 'Admin Sanggar', 'admin', '$2y$10$O04tn.lngT8y8SO/ufr5RuslZC76xE.e5XD0irWN7xfkVvk5yP.ay', '081200000001');

INSERT INTO personel (id_personel, nama, peran_instrumen, no_tlp, status_aktif) VALUES
('PRS01', 'Bang Jali',   'Gambang', '081200000002', 'Aktif'),
('PRS02', 'Bang Ujang',  'Kendang', '081200000003', 'Aktif'),
('PRS03', 'Mpok Ratna',  'Sinden',  '081200000005', 'Tidak Aktif');

INSERT INTO pelanggan (id_plg, nama, alamat, no_tlp, username, password) VALUES
('PLG01', 'Budi Santoso', 'Jl. Mawar No. 5, Jakarta', '081200000004', 'budi', '$2y$10$YwnbSK.t/9xJVzSjLmeA8eXpFARtkewAWq5uHfyz4m9gIAjFTpWCK'),
('PLG02', 'Siti Aminah',  'Jl. Melati No. 9, Bekasi', '081200000006', 'siti', '$2y$10$66SKRzEKJ127Zw.SFnknGuyPojsoL4vDapUNnx3vX5S9Oj6vpwAPO');

INSERT INTO alat_musik (kd_alat, nama_alat, jenis_alat, jumlah_stok, kondisi, harga_sewa) VALUES
('ALT01', 'Gambang', 'Perkusi', 2, 'Baik',   150000),
('ALT02', 'Kromong', 'Perkusi', 3, 'Baik',   100000),
('ALT03', 'Kendang', 'Perkusi', 4, 'Baik',    80000),
('ALT04', 'Gong',    'Perkusi', 1, 'Cukup',  120000),
('ALT05', 'Kecrek',  'Perkusi', 0, 'Baik',    40000);

INSERT INTO paket (kd_paket, nama_paket, harga, durasi_jam, jumlah_personel, biaya_transportasi) VALUES
('PKT01', 'Paket Hemat',   2500000, 3,  8, 300000),
('PKT02', 'Paket Lengkap', 4500000, 5, 12, 500000),
('PKT03', 'Paket Ringkas', 1500000, 2,  5, 200000);

INSERT INTO pesanan (no_pesanan, tgl_pesanan, tgl_acara, jam_acara, jenis_acara, lokasi_acara, total, status_pesanan, id_plg, kd_paket, id_personel, pakai_personel, biaya_transportasi) VALUES
('PSN001', '2026-10-20', '2026-11-20', '19:00:00', 'Pernikahan', 'Gedung Serbaguna, Jakarta Selatan', 2500000, 'Dikonfirmasi', 'PLG01', 'PKT01', 'PRS01', 1, 0),
('PSN002', '2026-10-28', '2026-11-25', '14:00:00', 'Syukuran',   'Jakarta Timur',                     400000, 'Menunggu',     'PLG01', NULL,    NULL,    0, 0),
('PSN003', '2026-10-29', '2026-12-05', '10:00:00', 'Khitanan',   'Bekasi',                           1500000, 'Menunggu',     'PLG02', 'PKT03', NULL,    1, 0);

INSERT INTO detail_pesanan (no_pesanan, kd_alat, jumlah, harga_sewa) VALUES
('PSN002', 'ALT01', 2, 150000),
('PSN002', 'ALT02', 1, 100000);

INSERT INTO pembayaran (no_pembayaran, jum_bayar, tgl_bayar, metode_bayar, bukti_bayar, status_verifikasi, tgl_verifikasi, no_pesanan, id_admin) VALUES
('BYR001', 2500000, '2026-10-21', 'Transfer Bank', 'bukti_byr001.jpg', 'Menunggu', NULL, 'PSN001', NULL);

INSERT INTO lihat (id_plg, kd_alat) VALUES ('PLG01', 'ALT01'), ('PLG01', 'ALT02');
