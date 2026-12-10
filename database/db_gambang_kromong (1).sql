-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 10, 2026 at 06:40 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_gambang_kromong`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `id_admin` varchar(10) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `no_tlp` varchar(15) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`id_admin`, `nama`, `username`, `password`, `no_tlp`) VALUES
('ADM01', 'Admin Sanggar', 'admin', '$2y$10$O04tn.lngT8y8SO/ufr5RuslZC76xE.e5XD0irWN7xfkVvk5yP.ay', '081200000001'),
('ADM02', 'Admin Abu', 'admin2', '$2y$10$K7icvIMkHWO9exMkdKFQjuP1LcLJ3I787.sOVDJ9NkeG.fsoGktMy', '085959602525');

-- --------------------------------------------------------

--
-- Table structure for table `alat_musik`
--

CREATE TABLE `alat_musik` (
  `kd_alat` varchar(10) NOT NULL,
  `nama_alat` varchar(100) NOT NULL,
  `jenis_alat` varchar(50) DEFAULT NULL,
  `deskripsi` text DEFAULT NULL,
  `jumlah_stok` int(11) NOT NULL DEFAULT 0,
  `kondisi` varchar(50) DEFAULT NULL,
  `harga_sewa` decimal(12,2) NOT NULL DEFAULT 0.00,
  `gambar` varchar(255) DEFAULT NULL,
  `slug` varchar(120) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `alat_musik`
--

INSERT INTO `alat_musik` (`kd_alat`, `nama_alat`, `jenis_alat`, `deskripsi`, `jumlah_stok`, `kondisi`, `harga_sewa`, `gambar`, `slug`) VALUES
('ALT01', 'Gambang', 'Perkusi', NULL, 85, 'Baik', 150000.00, 'assets/img/alat/alat_musik_20261208161955_5b09dc.jpg', 'gambang'),
('ALT02', 'Kromong', 'Perkusi', NULL, 100, 'Baik', 100000.00, 'assets/img/alat/alat_musik_20261208162106_632a42.jpg', 'kromong'),
('ALT03', 'Kendang', 'Perkusi', NULL, 100, 'Baik', 80000.00, 'assets/img/alat/alat_musik_20261208162223_069d76.jpg', 'kendang'),
('ALT04', 'Gong', 'Perkusi', NULL, 100, 'Cukup', 120000.00, 'assets/img/alat/alat_musik_20261208162322_3f9139.jpg', 'gong'),
('ALT05', 'Kecrek', 'Perkusi', NULL, 100, 'Baik', 40000.00, 'assets/img/alat/alat_musik_20261208162444_63fda8.jpg', 'kecrek'),
('ALT06', 'Tehyan', 'Gesek', 'Alat musik gesek berdawai yang menghasilkan suara khas dan melodi.', 91, 'Baik', 3000000.00, 'assets/img/alat/alat_musik_20261210105135_4748ad.jpg', NULL),
('ALT07', 'Kongahyan', 'Gesek', 'Alat musik gesek berdawai dengan ukuran lebih kecil, menghasilkan suara bernada tinggi.', 100, 'Baik', 3000000.00, 'assets/img/alat/alat_musik_20261210105428_b54f48.jpg', NULL),
('ALT08', 'Sukong', 'Gesek', 'Alat musik gesek berdawai dengan ukuran lebih besar dan suara lebih rendah.', 100, 'Baik', 3000000.00, 'assets/img/alat/alat_musik_20261210105549_4be2f5.jpg', NULL),
('ALT09', 'Ningnong', 'Perkusi', NULL, 100, 'Baik', 2000000.00, 'assets/img/alat/alat_musik_20261210105735_1f3ee1.jpg', NULL),
('ALT10', 'Suling', 'Tiup', NULL, 100, 'Baik', 1000000.00, 'assets/img/alat/alat_musik_20261210105855_8aceb8.jpg', NULL),
('ALT11', 'Suona', 'Tiup', NULL, 100, 'Baik', 1000000.00, 'assets/img/alat/alat_musik_20261210110028_263c1a.jpg', NULL),
('ALT12', 'Rebab', 'Gesek', NULL, 100, 'Baik', 4000000.00, 'assets/img/alat/alat_musik_20261210110145_5ef5f8.jpg', NULL),
('ALT13', 'Kempul', 'Perkusi', NULL, 100, 'Baik', 5000000.00, 'assets/img/alat/alat_musik_20261210110615_3a8d92.jpg', NULL),
('ALT14', 'Gong 6', 'Perkusi', NULL, 100, 'Baik', 5000000.00, 'assets/img/alat/alat_musik_20261210110837_a91e43.jpg', NULL),
('ALT15', 'Terompet', 'Tiup', NULL, 100, 'Baik', 3000000.00, 'assets/img/alat/alat_musik_20261210111203_4453f0.jpg', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `artikel`
--

CREATE TABLE `artikel` (
  `id_artikel` int(11) NOT NULL,
  `judul` varchar(180) NOT NULL,
  `slug` varchar(190) NOT NULL,
  `meta_description` varchar(165) DEFAULT NULL,
  `kategori` varchar(60) DEFAULT 'Budaya Betawi',
  `gambar` varchar(255) DEFAULT NULL,
  `ringkasan` text DEFAULT NULL,
  `konten` longtext NOT NULL,
  `status` enum('Terbit','Draf') NOT NULL DEFAULT 'Terbit',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `artikel`
--

INSERT INTO `artikel` (`id_artikel`, `judul`, `slug`, `meta_description`, `kategori`, `gambar`, `ringkasan`, `konten`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Mengenal Kesenian Gambang Kromong Betawi dan Sejarah Akulturasinya', 'mengenal-kesenian-gambang-kromong-betawi', 'Pelajari sejarah akulturasi budaya Tionghoa dan Betawi di balik kesenian musik tradisional Gambang Kromong serta perannya dalam acara adat.', 'Sejarah & Budaya', NULL, 'Gambang Kromong merupakan perpaduan harmonis instrumen perkusi kayu dan logam khas Betawi dengan alat musik gesek bernuansa Tionghoa.', '<h2>Asal-Usul Gambang Kromong</h2><p>Gambang Kromong adalah orkes tradisional masyarakat Betawi yang memadukan unsur musik pribumi Nusantara dengan tradisi musik Tionghoa peranakan sejak abad ke-18 di kawasan Batavia.</p><h2>Karakteristik Musikal</h2><p>Nama kesenian ini diambil dari dua instrumen utama: <strong>gambang</strong> (bilah kayu berjumlah 18 bilah) dan <strong>kromong</strong> (deretan pencon perunggu berjumlah 10 buah). Keduanya dipadukan dengan rebab dua dawai seperti tehyan, kongahyan, dan sukong.</p><h2>Peran dalam Acara Modern</h2><p>Kini, pertunjukan Gambang Kromong tidak hanya hadir pada upacara adat, melainkan menjadi daya tarik utama resepsi pernikahan, khitanan, hingga acara penyambutan tamu kehormatan di Jabodetabek.</p>', 'Terbit', '2026-12-08 14:57:39', NULL),
(2, 'Panduan Memilih Paket Pertunjukan Gambang Kromong untuk Pernikahan', 'panduan-memilih-paket-gambang-kromong-pernikahan', 'Tips menentukan durasi pertunjukan, jumlah personel, dan kebutuhan alat musik Gambang Kromong agar acara pernikahan adat Betawi berjalan meriah.', 'Tips Acara', NULL, 'Menyesuaikan jumlah personel dan durasi tampil Gambang Kromong dengan kapasitas gedung dan susunan acara pernikahan Anda.', '<h2>1. Sesuaikan dengan Susunan Acara</h2><p>Untuk prosesi Palang Pintu dan penyambutan pengantin, durasi 2 hingga 3 jam sudah memadai. Jika mengiringi seluruh sesi resepsi hingga ramah tamah, pilih paket 5 jam dengan formasi lengkap.</p><h2>2. Perhatikan Akustik & Ruang Panggung</h2><p>Formasi 8 sampai 12 personel membutuhkan area panggung minimal 4×3 meter agar penempatan kromong, gong, kendang, dan instrumen gesek tertata nyaman.</p><h2>3. Cek Kelengkapan Transportasi</h2><p>Pastikan paket yang Anda pilih sudah mencakup mobilisasi instrumen berat seperti gong dan kromong agar tidak ada biaya tersembunyi di hari pelaksanaan.</p>', 'Terbit', '2026-12-08 14:57:39', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `detail_pesanan`
--

CREATE TABLE `detail_pesanan` (
  `no_pesanan` varchar(15) NOT NULL,
  `kd_alat` varchar(10) NOT NULL,
  `jumlah` int(11) NOT NULL,
  `harga_sewa` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `detail_pesanan`
--

INSERT INTO `detail_pesanan` (`no_pesanan`, `kd_alat`, `jumlah`, `harga_sewa`) VALUES
('PSN002', 'ALT01', 2, 150000.00),
('PSN002', 'ALT02', 1, 100000.00),
('PSN009', 'ALT12', 1, 4000000.00),
('PSN010', 'ALT01', 1, 150000.00);

-- --------------------------------------------------------

--
-- Table structure for table `galeri`
--

CREATE TABLE `galeri` (
  `id_galeri` int(11) NOT NULL,
  `judul` varchar(120) NOT NULL,
  `kategori` varchar(60) DEFAULT 'Pertunjukan',
  `gambar` varchar(255) NOT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `urutan` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `galeri`
--

INSERT INTO `galeri` (`id_galeri`, `judul`, `kategori`, `gambar`, `keterangan`, `urutan`) VALUES
(1, 'Pertunjukan Gamang Kromong Pernikahan', 'Pertunjukan', 'assets/img/galeri/gal_20261209153107_ed56fd69.jpg', 'acara berjalan dengan sukses', 0);

-- --------------------------------------------------------

--
-- Table structure for table `keranjang`
--

CREATE TABLE `keranjang` (
  `id_keranjang` int(11) NOT NULL,
  `id_plg` varchar(10) NOT NULL,
  `tipe_item` enum('paket','alat') NOT NULL,
  `kode_item` varchar(10) NOT NULL,
  `jumlah` int(11) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `lihat`
--

CREATE TABLE `lihat` (
  `id_plg` varchar(10) NOT NULL,
  `kd_alat` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `lihat`
--

INSERT INTO `lihat` (`id_plg`, `kd_alat`) VALUES
('PLG01', 'ALT01'),
('PLG01', 'ALT02'),
('PLG05', 'ALT01');

-- --------------------------------------------------------

--
-- Table structure for table `paket`
--

CREATE TABLE `paket` (
  `kd_paket` varchar(10) NOT NULL,
  `nama_paket` varchar(100) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `fasilitas` text DEFAULT NULL,
  `harga` decimal(12,2) NOT NULL DEFAULT 0.00,
  `durasi_jam` int(11) NOT NULL,
  `jumlah_personel` int(11) NOT NULL,
  `biaya_transportasi` decimal(12,2) NOT NULL DEFAULT 0.00,
  `gambar` varchar(255) DEFAULT NULL,
  `slug` varchar(120) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `paket`
--

INSERT INTO `paket` (`kd_paket`, `nama_paket`, `deskripsi`, `fasilitas`, `harga`, `durasi_jam`, `jumlah_personel`, `biaya_transportasi`, `gambar`, `slug`) VALUES
('PKT01', 'Paket Hemat', NULL, NULL, 2500000.00, 3, 8, 300000.00, 'assets/img/paket/paket_20261208162706_3ed12a.jpg', 'paket-hemat'),
('PKT02', 'Paket Lengkap', NULL, NULL, 4500000.00, 5, 12, 500000.00, 'assets/img/paket/paket_20261208162836_30723e.jpg', 'paket-lengkap'),
('PKT03', 'Paket Ringkas', NULL, NULL, 1500000.00, 2, 5, 200000.00, 'assets/img/paket/paket_20261208162944_4bb2d7.jpg', 'paket-ringkas');

-- --------------------------------------------------------

--
-- Table structure for table `pelanggan`
--

CREATE TABLE `pelanggan` (
  `id_plg` varchar(10) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `alamat` text DEFAULT NULL,
  `no_tlp` varchar(15) DEFAULT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pelanggan`
--

INSERT INTO `pelanggan` (`id_plg`, `nama`, `alamat`, `no_tlp`, `username`, `password`) VALUES
('PLG01', 'Budi Santoso', 'Jl. Mawar No. 5, Jakarta', '081200000004', 'budi', '$2y$10$YwnbSK.t/9xJVzSjLmeA8eXpFARtkewAWq5uHfyz4m9gIAjFTpWCK'),
('PLG02', 'Siti Aminah', 'Jl. Melati No. 9, Bekasi', '081200000006', 'siti', '$2y$10$66SKRzEKJ127Zw.SFnknGuyPojsoL4vDapUNnx3vX5S9Oj6vpwAPO'),
('PLG05', 'joko anwar', 'budiluhur', '08454236789', 'joko', '$2y$10$aTnvf3p0Kcrc7bRWfcTiCedbodaoN4.hoTxC2HWZchSoBr1jNTD9C'),
('PLG06', 'abu', 'Ulujami', '08453212345', 'abu', '$2y$10$HoBCI1vJ0/AVZwofnWZ4ve8LyEhD9KaCSdrlD0mJs64XKdYAm.Dw2');

-- --------------------------------------------------------

--
-- Table structure for table `pembayaran`
--

CREATE TABLE `pembayaran` (
  `no_pembayaran` varchar(15) NOT NULL,
  `gateway_order_id` varchar(64) DEFAULT NULL,
  `gateway_transaction_id` varchar(100) DEFAULT NULL,
  `gateway_status` varchar(40) DEFAULT NULL,
  `raw_response` text DEFAULT NULL,
  `jum_bayar` decimal(12,2) NOT NULL,
  `tgl_bayar` date NOT NULL,
  `metode_bayar` varchar(50) DEFAULT NULL,
  `bukti_bayar` varchar(255) DEFAULT NULL,
  `status_verifikasi` enum('Menunggu','Terverifikasi','Ditolak') NOT NULL DEFAULT 'Menunggu',
  `tgl_verifikasi` date DEFAULT NULL,
  `no_pesanan` varchar(15) NOT NULL,
  `id_admin` varchar(10) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pembayaran`
--

INSERT INTO `pembayaran` (`no_pembayaran`, `gateway_order_id`, `gateway_transaction_id`, `gateway_status`, `raw_response`, `jum_bayar`, `tgl_bayar`, `metode_bayar`, `bukti_bayar`, `status_verifikasi`, `tgl_verifikasi`, `no_pesanan`, `id_admin`) VALUES
('BYR001', NULL, NULL, NULL, NULL, 2500000.00, '2026-10-21', 'Transfer Bank', 'bukti_byr001.jpg', 'Terverifikasi', '2026-11-02', 'PSN001', 'ADM02'),
('BYR002', NULL, NULL, NULL, NULL, 4500000.00, '2026-11-02', 'Transfer Bank', 'bukti_PSN004_52696aa92ffc.jpg', 'Menunggu', NULL, 'PSN004', NULL),
('BYR003', NULL, NULL, NULL, NULL, 2500000.00, '2026-11-02', 'Transfer Bank', 'bukti_PSN005_c51246cecd78.jpg', 'Menunggu', NULL, 'PSN005', NULL),
('BYR004', NULL, NULL, NULL, NULL, 2500000.00, '2026-11-04', 'Transfer Bank', 'bukti_PSN006_cd1515809056.jpg', 'Terverifikasi', '2026-11-04', 'PSN006', 'ADM02'),
('BYR005', NULL, NULL, NULL, NULL, 1500000.00, '2026-12-07', 'Transfer Bank', 'bukti_PSN007_b7cf5e80b252.jpg', 'Terverifikasi', '2026-12-10', 'PSN007', 'ADM01'),
('BYR006', NULL, NULL, NULL, NULL, 1500000.00, '2026-12-08', 'QRIS', 'bukti_PSN008_f4b37c50bdba.jpg', 'Terverifikasi', '2026-12-08', 'PSN008', 'ADM02');

-- --------------------------------------------------------

--
-- Table structure for table `personel`
--

CREATE TABLE `personel` (
  `id_personel` varchar(10) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `peran_instrumen` varchar(50) NOT NULL,
  `no_tlp` varchar(15) DEFAULT NULL,
  `status_aktif` enum('Aktif','Tidak Aktif') NOT NULL DEFAULT 'Aktif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `personel`
--

INSERT INTO `personel` (`id_personel`, `nama`, `peran_instrumen`, `no_tlp`, `status_aktif`) VALUES
('PRS01', 'Bang Jali', 'Gambang', '081200000002', 'Aktif'),
('PRS02', 'Bang Ujang', 'Kendang', '081200000003', 'Aktif'),
('PRS03', 'Mpok Ratna', 'Sinden', '081200000005', 'Tidak Aktif');

-- --------------------------------------------------------

--
-- Table structure for table `pesanan`
--

CREATE TABLE `pesanan` (
  `no_pesanan` varchar(15) NOT NULL,
  `no_invoice` varchar(30) DEFAULT NULL,
  `tgl_pesanan` date NOT NULL,
  `tgl_acara` date NOT NULL,
  `jam_acara` time NOT NULL,
  `jenis_acara` varchar(100) DEFAULT NULL,
  `lokasi_acara` text DEFAULT NULL,
  `catatan` text DEFAULT NULL,
  `total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status_pesanan` enum('Menunggu','Dikonfirmasi','Selesai','Dibatalkan') NOT NULL DEFAULT 'Menunggu',
  `id_plg` varchar(10) NOT NULL,
  `nama_pemesan` varchar(100) DEFAULT NULL,
  `no_wa_pemesan` varchar(20) DEFAULT NULL,
  `kd_paket` varchar(10) DEFAULT NULL,
  `id_personel` varchar(10) DEFAULT NULL,
  `pakai_personel` tinyint(1) NOT NULL DEFAULT 0,
  `biaya_transportasi` decimal(12,2) NOT NULL DEFAULT 0.00,
  `diskon` decimal(12,2) NOT NULL DEFAULT 0.00,
  `stok_dikurangi` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pesanan`
--

INSERT INTO `pesanan` (`no_pesanan`, `no_invoice`, `tgl_pesanan`, `tgl_acara`, `jam_acara`, `jenis_acara`, `lokasi_acara`, `catatan`, `total`, `status_pesanan`, `id_plg`, `nama_pemesan`, `no_wa_pemesan`, `kd_paket`, `id_personel`, `pakai_personel`, `biaya_transportasi`, `diskon`, `stok_dikurangi`) VALUES
('PSN001', 'INV-20261020-PSN001', '2026-10-20', '2026-11-20', '19:00:00', 'Pernikahan', 'Gedung Serbaguna, Jakarta Selatan', NULL, 2500000.00, 'Dikonfirmasi', 'PLG01', NULL, NULL, 'PKT01', 'PRS01', 1, 0.00, 0.00, 0),
('PSN002', 'INV-20261028-PSN002', '2026-10-28', '2026-11-25', '14:00:00', 'Syukuran', 'Jakarta Timur', NULL, 750000.00, 'Dikonfirmasi', 'PLG01', NULL, NULL, NULL, NULL, 0, 350000.00, 0.00, 0),
('PSN003', 'INV-20261029-PSN003', '2026-10-29', '2026-12-05', '10:00:00', 'Khitanan', 'Bekasi', NULL, 1500000.00, 'Dikonfirmasi', 'PLG02', NULL, NULL, 'PKT03', 'PRS01', 1, 0.00, 0.00, 0),
('PSN004', 'INV-20261102-PSN004', '2026-11-02', '2026-11-28', '14:00:00', 'pernikahan', 'budiluhur', NULL, 4500000.00, 'Menunggu', 'PLG05', NULL, NULL, 'PKT02', NULL, 1, 0.00, 0.00, 0),
('PSN005', 'INV-20261102-PSN005', '2026-11-02', '2026-11-02', '12:00:00', 'festival', 'petukangan', NULL, 2500000.00, 'Menunggu', 'PLG05', NULL, NULL, 'PKT01', NULL, 1, 0.00, 0.00, 0),
('PSN006', 'INV-20261104-PSN006', '2026-11-04', '2026-11-04', '14:00:00', 'festival', 'ulujami', NULL, 2500000.00, 'Dikonfirmasi', 'PLG01', NULL, NULL, 'PKT01', 'PRS02', 1, 0.00, 0.00, 0),
('PSN007', 'INV-20261207-PSN007', '2026-12-07', '2026-12-07', '14:00:00', 'pernikahan', 'budiluhur', NULL, 1500000.00, 'Dikonfirmasi', 'PLG05', NULL, NULL, 'PKT03', NULL, 1, 0.00, 0.00, 0),
('PSN008', NULL, '2026-12-08', '2026-12-08', '12:00:00', 'festival', 'ujung kulon', NULL, 1500000.00, 'Dikonfirmasi', 'PLG05', NULL, NULL, 'PKT03', NULL, 1, 0.00, 0.00, 0),
('PSN009', 'INV-20261210-PSN009', '2026-12-10', '2026-12-10', '10:00:00', 'acara kampus', 'budiluhur', NULL, 4000000.00, 'Menunggu', 'PLG05', 'joko anwar', '08454236789', NULL, NULL, 0, 0.00, 0.00, 0),
('PSN010', NULL, '2026-12-10', '2026-12-26', '09:00:00', 'festival', 'kostrad', NULL, 150000.00, 'Dikonfirmasi', 'PLG05', NULL, NULL, NULL, 'PRS01', 1, 0.00, 0.00, 1),
('PSN011', NULL, '2026-12-10', '2026-12-29', '09:00:00', 'acara kampus', 'blok m', NULL, 4500000.00, 'Menunggu', 'PLG05', NULL, NULL, 'PKT02', NULL, 1, 0.00, 0.00, 0);

-- --------------------------------------------------------

--
-- Table structure for table `pesanan_log`
--

CREATE TABLE `pesanan_log` (
  `id_log` int(11) NOT NULL,
  `no_pesanan` varchar(15) NOT NULL,
  `status_lama` varchar(30) DEFAULT NULL,
  `status_baru` varchar(30) NOT NULL,
  `keterangan` text DEFAULT NULL,
  `aktor` varchar(60) NOT NULL,
  `dibaca_plg` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pesanan_log`
--

INSERT INTO `pesanan_log` (`id_log`, `no_pesanan`, `status_lama`, `status_baru`, `keterangan`, `aktor`, `dibaca_plg`, `created_at`) VALUES
(1, 'PSN008', 'Menunggu', 'Menunggu', 'Pelanggan mengunggah bukti pembayaran (QRIS).', 'joko anwar', 0, '2026-12-08 15:32:26'),
(2, 'PSN008', 'Menunggu', 'Dikonfirmasi', 'siap', 'Admin Abu', 0, '2026-12-08 15:34:50'),
(3, 'PSN008', 'Dikonfirmasi', 'Dikonfirmasi', 'Pembayaran BYR006 telah diverifikasi admin.', 'Admin Abu', 0, '2026-12-08 15:35:18'),
(4, 'PSN009', NULL, 'Menunggu', 'Pesanan dibuat oleh pelanggan melalui checkout.', 'joko anwar', 0, '2026-12-10 11:17:26'),
(5, 'PSN007', 'Menunggu', 'Dikonfirmasi', 'Pembayaran BYR005 telah diverifikasi admin.', 'Admin Sanggar', 0, '2026-12-10 11:19:12'),
(6, 'PSN010', 'Menunggu', 'Dikonfirmasi', 'siap', 'Admin Sanggar', 0, '2026-12-10 11:30:12');

-- --------------------------------------------------------

--
-- Table structure for table `testimoni`
--

CREATE TABLE `testimoni` (
  `id_testimoni` int(11) NOT NULL,
  `nama_klien` varchar(100) NOT NULL,
  `jenis_acara` varchar(80) NOT NULL,
  `isi` text NOT NULL,
  `tampil` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` date NOT NULL DEFAULT curdate()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `testimoni`
--

INSERT INTO `testimoni` (`id_testimoni`, `nama_klien`, `jenis_acara`, `isi`, `tampil`, `created_at`) VALUES
(1, 'joko', 'pernikahan', 'luar biasa', 1, '2026-12-09');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id_admin`),
  ADD UNIQUE KEY `uq_admin_username` (`username`);

--
-- Indexes for table `alat_musik`
--
ALTER TABLE `alat_musik`
  ADD PRIMARY KEY (`kd_alat`);

--
-- Indexes for table `artikel`
--
ALTER TABLE `artikel`
  ADD PRIMARY KEY (`id_artikel`),
  ADD UNIQUE KEY `uq_artikel_slug` (`slug`);

--
-- Indexes for table `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  ADD PRIMARY KEY (`no_pesanan`,`kd_alat`),
  ADD KEY `fk_detail_alat` (`kd_alat`);

--
-- Indexes for table `galeri`
--
ALTER TABLE `galeri`
  ADD PRIMARY KEY (`id_galeri`);

--
-- Indexes for table `keranjang`
--
ALTER TABLE `keranjang`
  ADD PRIMARY KEY (`id_keranjang`),
  ADD UNIQUE KEY `uq_plg_item` (`id_plg`,`tipe_item`,`kode_item`);

--
-- Indexes for table `lihat`
--
ALTER TABLE `lihat`
  ADD PRIMARY KEY (`id_plg`,`kd_alat`),
  ADD KEY `fk_lihat_alat` (`kd_alat`);

--
-- Indexes for table `paket`
--
ALTER TABLE `paket`
  ADD PRIMARY KEY (`kd_paket`);

--
-- Indexes for table `pelanggan`
--
ALTER TABLE `pelanggan`
  ADD PRIMARY KEY (`id_plg`),
  ADD UNIQUE KEY `uq_pelanggan_username` (`username`);

--
-- Indexes for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD PRIMARY KEY (`no_pembayaran`),
  ADD UNIQUE KEY `uq_pembayaran_pesanan` (`no_pesanan`),
  ADD KEY `fk_pembayaran_admin` (`id_admin`);

--
-- Indexes for table `personel`
--
ALTER TABLE `personel`
  ADD PRIMARY KEY (`id_personel`);

--
-- Indexes for table `pesanan`
--
ALTER TABLE `pesanan`
  ADD PRIMARY KEY (`no_pesanan`),
  ADD KEY `fk_pesanan_pelanggan` (`id_plg`),
  ADD KEY `fk_pesanan_paket` (`kd_paket`),
  ADD KEY `fk_pesanan_personel` (`id_personel`);

--
-- Indexes for table `pesanan_log`
--
ALTER TABLE `pesanan_log`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `fk_log_pesanan` (`no_pesanan`);

--
-- Indexes for table `testimoni`
--
ALTER TABLE `testimoni`
  ADD PRIMARY KEY (`id_testimoni`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `artikel`
--
ALTER TABLE `artikel`
  MODIFY `id_artikel` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `galeri`
--
ALTER TABLE `galeri`
  MODIFY `id_galeri` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `keranjang`
--
ALTER TABLE `keranjang`
  MODIFY `id_keranjang` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `pesanan_log`
--
ALTER TABLE `pesanan_log`
  MODIFY `id_log` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `testimoni`
--
ALTER TABLE `testimoni`
  MODIFY `id_testimoni` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  ADD CONSTRAINT `fk_detail_alat` FOREIGN KEY (`kd_alat`) REFERENCES `alat_musik` (`kd_alat`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detail_pesanan` FOREIGN KEY (`no_pesanan`) REFERENCES `pesanan` (`no_pesanan`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `keranjang`
--
ALTER TABLE `keranjang`
  ADD CONSTRAINT `fk_keranjang_plg` FOREIGN KEY (`id_plg`) REFERENCES `pelanggan` (`id_plg`) ON DELETE CASCADE;

--
-- Constraints for table `lihat`
--
ALTER TABLE `lihat`
  ADD CONSTRAINT `fk_lihat_alat` FOREIGN KEY (`kd_alat`) REFERENCES `alat_musik` (`kd_alat`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_lihat_pelanggan` FOREIGN KEY (`id_plg`) REFERENCES `pelanggan` (`id_plg`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD CONSTRAINT `fk_pembayaran_admin` FOREIGN KEY (`id_admin`) REFERENCES `admin` (`id_admin`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pembayaran_pesanan` FOREIGN KEY (`no_pesanan`) REFERENCES `pesanan` (`no_pesanan`) ON UPDATE CASCADE;

--
-- Constraints for table `pesanan`
--
ALTER TABLE `pesanan`
  ADD CONSTRAINT `fk_pesanan_paket` FOREIGN KEY (`kd_paket`) REFERENCES `paket` (`kd_paket`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pesanan_pelanggan` FOREIGN KEY (`id_plg`) REFERENCES `pelanggan` (`id_plg`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pesanan_personel` FOREIGN KEY (`id_personel`) REFERENCES `personel` (`id_personel`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `pesanan_log`
--
ALTER TABLE `pesanan_log`
  ADD CONSTRAINT `fk_log_pesanan` FOREIGN KEY (`no_pesanan`) REFERENCES `pesanan` (`no_pesanan`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
