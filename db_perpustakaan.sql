-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 02, 2026 at 03:03 AM
-- Server version: 8.0.30
-- PHP Version: 8.1.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_perpustakaan`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `id_admin` int NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','petugas','super_admin') NOT NULL DEFAULT 'admin'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`id_admin`, `username`, `password`, `role`) VALUES
(1, 'radityafathir367@gmail.com', '$2y$10$WtRnMFB9JbtdvX.kz16da.CSbvjmwE3zzqltR1YDN9OYl5tEKTh2O', 'petugas'),
(2, 'fathir', '$2y$10$afzfRbQ5yRz9niM9dqHPruvof5vzUIM6mCTc5qgmWNlA5CW6FD41K', 'admin'),
(4, 'superadmin', '$2y$10$2vOOcahLeWprXwYXEbxhpuVbkUcMsC6u2BBna26EbREoE82ARZ46C', 'super_admin');

-- --------------------------------------------------------

--
-- Table structure for table `anggota`
--

CREATE TABLE `anggota` (
  `id_anggota` int NOT NULL,
  `nama` varchar(100) NOT NULL,
  `kelas` varchar(30) NOT NULL,
  `no_hp` varchar(20) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `anggota`
--

INSERT INTO `anggota` (`id_anggota`, `nama`, `kelas`, `no_hp`, `username`, `password`) VALUES
(1, 'ANDI SAPUTRA', 'XI PPLG 1', '081234567890', 'andi', '12345'),
(2, 'fathir raditya', 'XI PPLG 1', '081234567890', 'fathir', '12345'),
(3, 'Budi Santoso', 'XI PPLG 1', '081234567891', 'budi_santoso', '23456'),
(4, 'Citra Lestari', 'XI PPLG 2', '081234567892', 'citra', '1234567'),
(5, 'Rina Amelia', 'XI PPLG 1', '081234567803', 'rina', '654321'),
(6, 'cristiano ronaldo', 'XI PPLG 2', '081234567804', 'cristiano', '7777777'),
(7, 'ayu Lestari', 'XI PPLG 1', '081234567805', 'ayu', '12345'),
(8, 'Rizky pratama', 'XI PPLG 2', '081234567806', 'rizky', '7654321'),
(9, 'lisa putri', 'XI PPLG 1', '081234567807', 'lisa', '123456'),
(10, 'Dimas Pratama', 'XI PPLG 1', '081234567808', 'dimas', '87654321'),
(11, 'Nadia Putri', 'XI PPLG 2', '081234567809', 'nadia', '123456'),
(12, 'Rafi Akbar', 'XI PPLG 1', '081234567810', 'rafi', '7654321'),
(13, 'Maya Salsabila', 'XI PPLG 2', '081234567811', 'maya', '12345'),
(14, 'Fajar Ramadhan', 'XI PPLG 1', '081234567812', 'fajar', '666666'),
(15, 'Intan Permata', 'XI PPLG 2', '081234567813', 'intan', '12345'),
(16, 'Rizal Maulana', 'XI PPLG 1', '081234567814', 'rizal', '12345678'),
(17, 'Dewi Anggraini', 'XI PPLG 2', '081234567815', 'dewi', '54321'),
(18, 'budi', 'XI PPLG 1', '081234567890', 'budi', '12345'),
(19, 'budi', 'XI PPLG 1', '081234567890', 'budi', '12345');

-- --------------------------------------------------------

--
-- Table structure for table `buku`
--

CREATE TABLE `buku` (
  `id_buku` int NOT NULL,
  `judul` varchar(100) NOT NULL,
  `penulis` varchar(100) NOT NULL,
  `stok` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `buku`
--

INSERT INTO `buku` (`id_buku`, `judul`, `penulis`, `stok`) VALUES
(1, 'PEMROGRAMAN PHP', 'BUDI SANTOSO', 10),
(3, 'dilan 1990', 'pidi baiq', 7),
(4, 'tenggelamnya kapal van der wijck', 'buya hamka', 8),
(5, 'bumi manusia', 'pramoedya ananta toer', 8),
(6, 'pengorbanan masuk sepak bola', 'lionil andreas', 12),
(7, 'perahu kertas', 'dee lestari', 12),
(8, 'jingga dan senja', 'esti kinasih', 13),
(9, 'pendidikan agama islam', 'ahmad basuki', 25),
(10, '5 cm', 'donny dhirgantoro', 11),
(11, 'cantik itu luka', 'eka kurniawan', 25),
(12, '172 days', 'nadzira shafa', 13),
(13, 'ayah', 'andrea hirata', 13),
(14, 'the midnight library', 'matt haig', 15),
(15, 'heartbreak motel', 'ika natassa', 16),
(16, 'negeri 5 menara', 'ahmad fuadi', 17),
(17, 'hujan', 'tere liye', 18),
(18, 'ayat-ayat cinta', 'habiburahman el-shirazy', 19),
(19, 'mariposa', 'luluk hf', 16),
(20, 'sang pemimpi', 'andrea hirata', 18),
(21, 'rembulan tenggelam di wajahmu', 'tere liye', 20),
(22, 'dear nathan', 'erisca febriani', 15),
(23, 'koala kumal', 'raditya dika', 18),
(24, '11:11', 'fiersa besari', 16),
(25, 'kata', 'rintik sedu', 17),
(26, 'sepatu dahlan', 'khrisna pabichara', 16),
(27, 'pulang', 'tere liye', 18),
(28, 'cinta brontosaurus', 'raditya dika', 17),
(29, 'rumah kaca', 'pramoedya ananta toer', 18),
(30, 'keberangkatan', 'nh.dini', 16),
(31, 'siti nurbaya', 'marah rusli', 17),
(32, 'kubah', 'ahmad tohari', 18),
(33, 'lelaki harimau', 'eka kurniawan', 19),
(34, 'negeri senja', 'seno gumira ajidarma', 25),
(35, 'layar terkembang', 'sutan takdir alisjahbana', 26);

-- --------------------------------------------------------

--
-- Table structure for table `detail_peminjaman`
--

CREATE TABLE `detail_peminjaman` (
  `id_detail` int NOT NULL,
  `id_pinjam` int NOT NULL,
  `id_buku` int NOT NULL,
  `jumlah` int NOT NULL DEFAULT '1',
  `status_detail` enum('Dipinjam','Dikembalikan') DEFAULT 'Dipinjam'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `detail_peminjaman`
--

INSERT INTO `detail_peminjaman` (`id_detail`, `id_pinjam`, `id_buku`, `jumlah`, `status_detail`) VALUES
(6, 13, 10, 1, 'Dikembalikan'),
(7, 13, 11, 1, 'Dikembalikan'),
(9, 14, 6, 1, 'Dikembalikan'),
(10, 15, 11, 1, 'Dikembalikan'),
(11, 15, 3, 1, 'Dikembalikan'),
(13, 16, 5, 1, 'Dipinjam'),
(14, 16, 3, 1, 'Dipinjam'),
(15, 16, 6, 1, 'Dipinjam'),
(16, 17, 12, 1, 'Dipinjam'),
(17, 17, 10, 1, 'Dipinjam'),
(19, 18, 5, 1, 'Dipinjam'),
(20, 18, 3, 1, 'Dipinjam'),
(21, 19, 22, 1, 'Dipinjam'),
(22, 19, 3, 1, 'Dipinjam'),
(23, 20, 24, 1, 'Dipinjam'),
(24, 20, 12, 1, 'Dipinjam'),
(25, 20, 5, 1, 'Dipinjam'),
(26, 21, 24, 1, 'Dipinjam'),
(27, 21, 10, 1, 'Dipinjam'),
(28, 21, 13, 1, 'Dipinjam'),
(29, 21, 18, 1, 'Dipinjam'),
(30, 21, 5, 1, 'Dipinjam');

-- --------------------------------------------------------

--
-- Table structure for table `peminjaman`
--

CREATE TABLE `peminjaman` (
  `id_pinjam` int NOT NULL,
  `id_anggota` int NOT NULL,
  `id_buku` int DEFAULT NULL,
  `tanggal_pinjam` date NOT NULL,
  `tanggal_kembali` date DEFAULT NULL,
  `status` varchar(20) NOT NULL,
  `tanggal_pengembalian` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `peminjaman`
--

INSERT INTO `peminjaman` (`id_pinjam`, `id_anggota`, `id_buku`, `tanggal_pinjam`, `tanggal_kembali`, `status`, `tanggal_pengembalian`) VALUES
(1, 2, 3, '2026-10-21', '2026-10-28', 'DIPINJAM', NULL),
(2, 6, 6, '2026-10-26', '2026-10-26', 'Dikembalikan', NULL),
(3, 3, 5, '2026-10-25', '2026-10-28', 'Dikembalikan', NULL),
(4, 3, 1, '2026-10-26', '2026-10-28', 'Dikembalikan', NULL),
(5, 5, 7, '2026-10-27', '2026-10-29', 'Dikembalikan', NULL),
(6, 12, 3, '2026-10-28', '2026-10-29', 'Dikembalikan', NULL),
(7, 6, 6, '2026-10-27', '2026-10-28', 'Dikembalikan', NULL),
(8, 9, 6, '2026-10-29', '2026-10-30', 'Dikembalikan', NULL),
(9, 2, 3, '2026-10-27', '2026-10-29', 'Dikembalikan', NULL),
(10, 1, NULL, '2026-10-30', '2026-10-30', 'Dikembalikan', NULL),
(11, 10, NULL, '2026-10-30', '2026-11-02', 'Dikembalikan', NULL),
(12, 3, NULL, '2026-10-30', '2026-11-06', 'Dikembalikan', NULL),
(13, 7, NULL, '2026-10-30', '2026-11-06', 'Dikembalikan', NULL),
(14, 6, NULL, '2026-10-30', '2026-11-06', 'Dikembalikan', NULL),
(15, 17, NULL, '2026-10-30', '2026-11-06', 'Dikembalikan', NULL),
(16, 18, NULL, '2026-11-02', NULL, 'Dipinjam', NULL),
(17, 1, NULL, '2026-11-02', NULL, 'Dipinjam', NULL),
(18, 10, NULL, '2026-11-06', NULL, 'Dipinjam', NULL),
(19, 2, NULL, '2026-11-06', NULL, 'Dipinjam', NULL),
(20, 13, NULL, '2026-11-06', NULL, 'Dipinjam', NULL),
(21, 4, NULL, '2026-11-06', NULL, 'Dipinjam', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id_admin`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `anggota`
--
ALTER TABLE `anggota`
  ADD PRIMARY KEY (`id_anggota`);

--
-- Indexes for table `buku`
--
ALTER TABLE `buku`
  ADD PRIMARY KEY (`id_buku`);

--
-- Indexes for table `detail_peminjaman`
--
ALTER TABLE `detail_peminjaman`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `id_pinjam` (`id_pinjam`),
  ADD KEY `id_buku` (`id_buku`);

--
-- Indexes for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD PRIMARY KEY (`id_pinjam`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `id_admin` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `anggota`
--
ALTER TABLE `anggota`
  MODIFY `id_anggota` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `buku`
--
ALTER TABLE `buku`
  MODIFY `id_buku` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- AUTO_INCREMENT for table `detail_peminjaman`
--
ALTER TABLE `detail_peminjaman`
  MODIFY `id_detail` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `peminjaman`
--
ALTER TABLE `peminjaman`
  MODIFY `id_pinjam` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `detail_peminjaman`
--
ALTER TABLE `detail_peminjaman`
  ADD CONSTRAINT `detail_peminjaman_ibfk_1` FOREIGN KEY (`id_pinjam`) REFERENCES `peminjaman` (`id_pinjam`) ON DELETE CASCADE,
  ADD CONSTRAINT `detail_peminjaman_ibfk_2` FOREIGN KEY (`id_buku`) REFERENCES `buku` (`id_buku`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
