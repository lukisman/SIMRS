-- ============================================================================
-- Database: db_rumahsakit_lukman
-- Tema    : Sistem Informasi Rumah Sakit (Versi Revisi)
-- Author  : Lukman (Mahasiswa Semester 3)
-- Format  : MySQL / MariaDB (phpMyAdmin Quick Export Compatible)
-- Catatan : Semua Primary Key di-generate otomatis oleh sistem PHP
--           menggunakan fungsi buatKodeOtomatis() di config/database.php
-- ============================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+07:00";

CREATE DATABASE IF NOT EXISTS `db_rumahsakit_lukman`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE `db_rumahsakit_lukman`;

DROP TABLE IF EXISTS `rawat_inap`;
DROP TABLE IF EXISTS `resep_obat`;
DROP TABLE IF EXISTS `pembayaran`;
DROP TABLE IF EXISTS `resep`;
DROP TABLE IF EXISTS `rekam_medis`;
DROP TABLE IF EXISTS `pemeriksaan`;
DROP TABLE IF EXISTS `pendaftaran`;
DROP TABLE IF EXISTS `perawat`;
DROP TABLE IF EXISTS `dokter`;
DROP TABLE IF EXISTS `kamar`;
DROP TABLE IF EXISTS `obat`;
DROP TABLE IF EXISTS `pasien`;
DROP TABLE IF EXISTS `poliklinik`;

-- 1. Tabel poliklinik
CREATE TABLE `poliklinik` (
  `idPoli` VARCHAR(10) NOT NULL,
  `namaPoli` VARCHAR(100) NOT NULL,
  `noRuangan` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`idPoli`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `poliklinik` (`idPoli`, `namaPoli`, `noRuangan`) VALUES
('POL01', 'Poli Umum', 'R-101'),
('POL02', 'Poli Anak', 'R-102'),
('POL03', 'Poli Penyakit Dalam', 'R-201'),
('POL04', 'Poli Gigi & Mulut', 'R-103'),
('POL05', 'Poli Jantung', 'R-202');

-- 2. Tabel perawat
CREATE TABLE `perawat` (
  `idPerawat` VARCHAR(10) NOT NULL,
  `namaPrw` VARCHAR(100) NOT NULL,
  `noTelp` VARCHAR(100) NOT NULL,
  `idPoli` VARCHAR(10) NOT NULL,
  PRIMARY KEY (`idPerawat`),
  KEY `fk_perawat_poli` (`idPoli`),
  CONSTRAINT `fk_perawat_poli` FOREIGN KEY (`idPoli`) REFERENCES `poliklinik` (`idPoli`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `perawat` (`idPerawat`, `namaPrw`, `noTelp`, `idPoli`) VALUES
('PRW01', 'Ns. Siti Rahmawati', '081234560001, 085712340001', 'POL01'),
('PRW02', 'Ns. Dewi Lestari', '081234560002', 'POL02'),
('PRW03', 'Ns. Budi Santoso', '081234560003', 'POL03'),
('PRW04', 'Ns. Rina Marlina', '081234560004', 'POL04'),
('PRW05', 'Ns. Hendra Wijaya', '081234560005', 'POL05');

-- 3. Tabel dokter
CREATE TABLE `dokter` (
  `idDokter` VARCHAR(10) NOT NULL,
  `namaDokter` VARCHAR(100) NOT NULL,
  `spesialisasi` VARCHAR(80) NOT NULL,
  `jadwalDokter` VARCHAR(100) NOT NULL,
  `noTelp` VARCHAR(100) NOT NULL,
  `idPoli` VARCHAR(10) NOT NULL,
  PRIMARY KEY (`idDokter`),
  KEY `fk_dokter_poli` (`idPoli`),
  CONSTRAINT `fk_dokter_poli` FOREIGN KEY (`idPoli`) REFERENCES `poliklinik` (`idPoli`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `dokter` (`idDokter`, `namaDokter`, `spesialisasi`, `jadwalDokter`, `noTelp`, `idPoli`) VALUES
('DOK01', 'dr. Ahmad Fauzi', 'Dokter Umum', 'Senin 08:00 - 12:00', '081398760001', 'POL01'),
('DOK02', 'dr. Maya Putri, Sp.A', 'Spesialis Anak', 'Kamis 08:00 - 12:00', '081398760002, 081198760002', 'POL02'),
('DOK03', 'dr. Ridwan Kamil, Sp.PD', 'Penyakit Dalam', 'Selasa 09:00 - 13:00', '081398760003', 'POL03'),
('DOK04', 'drg. Nisa Permata', 'Dokter Gigi', 'Jumat 10:00 - 14:00', '081398760004', 'POL04'),
('DOK05', 'dr. Hendro Kusumo, Sp.JP', 'Spesialis Jantung', 'Rabu 13:00 - 16:00', '081398760005', 'POL05');

-- 4. Tabel pasien (atribut umur dihitung otomatis dari tglLahir)
CREATE TABLE `pasien` (
  `idPasien` VARCHAR(10) NOT NULL,
  `namaPsn` VARCHAR(100) NOT NULL,
  `tglLahir` DATE NOT NULL,
  `jenisKelamin` ENUM('Laki-laki','Perempuan') NOT NULL,
  `alamat` TEXT NOT NULL,
  `noTelp` VARCHAR(100) NOT NULL,
  `golDarah` ENUM('A','B','AB','O') NOT NULL,
  PRIMARY KEY (`idPasien`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `pasien` (`idPasien`, `namaPsn`, `tglLahir`, `jenisKelamin`, `alamat`, `noTelp`, `golDarah`) VALUES
('PSN01', 'Andi Pratama', '1998-05-14', 'Laki-laki', 'Jl. Soekarno Hatta No. 12, Bandung', '081223344551', 'O'),
('PSN02', 'Siti Nurhaliza', '2001-11-22', 'Perempuan', 'Jl. Buah Batu No. 45, Bandung', '081223344552, 085623344552', 'A'),
('PSN03', 'Bambang Pamungkas', '1985-03-09', 'Laki-laki', 'Jl. Dago Atas No. 88, Bandung', '081223344553', 'B'),
('PSN04', 'Rani Anggraini', '2016-08-17', 'Perempuan', 'Jl. Cihampelas No. 21, Bandung', '081223344554', 'AB'),
('PSN05', 'Dedi Mulyadi', '1979-12-01', 'Laki-laki', 'Jl. Pasteur No. 7, Bandung', '081223344555', 'O'),
('PSN06', 'Rizky Hidayat', '1995-02-18', 'Laki-laki', 'Jl. Setiabudi No. 34, Bandung', '081223344556', 'A'),
('PSN07', 'Nabila Putri', '2003-07-25', 'Perempuan', 'Jl. Surapati No. 19, Bandung', '081223344557', 'B'),
('PSN08', 'Fajar Nugroho', '1991-10-03', 'Laki-laki', 'Jl. Antapani No. 56, Bandung', '081223344558', 'O'),
('PSN09', 'Ayu Wulandari', '1999-04-12', 'Perempuan', 'Jl. Arcamanik No. 11, Bandung', '081223344559', 'AB'),
('PSN10', 'Hendra Gunawan', '1982-06-29', 'Laki-laki', 'Jl. Kopo No. 102, Bandung', '081223344560', 'A'),
('PSN11', 'Mega Sari', '2000-09-14', 'Perempuan', 'Jl. Cibaduyut No. 77, Bandung', '081223344561', 'B'),
('PSN12', 'Yusuf Maulana', '1988-01-21', 'Laki-laki', 'Jl. Dipatiukur No. 40, Bandung', '081223344562', 'O'),
('PSN13', 'Intan Permata', '2004-12-05', 'Perempuan', 'Jl. Tubagus Ismail No. 15, Bandung', '081223344563', 'AB');

-- 5. Tabel pendaftaran (dipakai untuk halaman pendaftaran umum tanpa login)
CREATE TABLE `pendaftaran` (
  `idPendaftaran` VARCHAR(12) NOT NULL,
  `idPasien` VARCHAR(10) NOT NULL,
  `idDokter` VARCHAR(10) NOT NULL,
  `jadwalDokter` VARCHAR(60) NOT NULL,
  `keluhan` TEXT NOT NULL,
  PRIMARY KEY (`idPendaftaran`),
  KEY `fk_pendaftaran_pasien` (`idPasien`),
  KEY `fk_pendaftaran_dokter` (`idDokter`),
  CONSTRAINT `fk_pendaftaran_pasien` FOREIGN KEY (`idPasien`) REFERENCES `pasien` (`idPasien`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_pendaftaran_dokter` FOREIGN KEY (`idDokter`) REFERENCES `dokter` (`idDokter`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `pendaftaran` (`idPendaftaran`, `idPasien`, `idDokter`, `jadwalDokter`, `keluhan`) VALUES
('PDF01', 'PSN01', 'DOK01', 'Senin 08:00 - 12:00', 'Demam tinggi dan pusing sejak 2 hari'),
('PDF02', 'PSN02', 'DOK03', 'Selasa 09:00 - 13:00', 'Nyeri lambung dan mual'),
('PDF03', 'PSN03', 'DOK05', 'Rabu 13:00 - 16:00', 'Nyeri dada sebelah kiri saat beraktivitas'),
('PDF04', 'PSN04', 'DOK02', 'Kamis 08:00 - 12:00', 'Batuk berdahak dan pilek'),
('PDF05', 'PSN05', 'DOK04', 'Jumat 10:00 - 14:00', 'Sakit gigi geraham kanan');

-- 6. Tabel pemeriksaan (Associative Entity pengganti Kunjungan)
CREATE TABLE `pemeriksaan` (
  `idPemeriksaan` VARCHAR(12) NOT NULL,
  `idPasien` VARCHAR(10) NOT NULL,
  `idDokter` VARCHAR(10) NOT NULL,
  `tanggal` DATE NOT NULL,
  `diagnosa` TEXT NOT NULL,
  PRIMARY KEY (`idPemeriksaan`),
  KEY `fk_pemeriksaan_pasien` (`idPasien`),
  KEY `fk_pemeriksaan_dokter` (`idDokter`),
  CONSTRAINT `fk_pemeriksaan_pasien` FOREIGN KEY (`idPasien`) REFERENCES `pasien` (`idPasien`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_pemeriksaan_dokter` FOREIGN KEY (`idDokter`) REFERENCES `dokter` (`idDokter`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `pemeriksaan` (`idPemeriksaan`, `idPasien`, `idDokter`, `tanggal`, `diagnosa`) VALUES
('PMR01', 'PSN01', 'DOK01', '2026-12-08', 'Infeksi saluran pernapasan akut (ISPA)'),
('PMR02', 'PSN02', 'DOK03', '2026-12-08', 'Gastritis akut (Maag)'),
('PMR03', 'PSN03', 'DOK05', '2026-12-09', 'Angina pektoris stabil, perlu observasi'),
('PMR04', 'PSN04', 'DOK02', '2026-12-09', 'Common cold / Rhinofaringitis'),
('PMR05', 'PSN05', 'DOK04', '2026-12-10', 'Karies profunda pada gigi molar');

-- 7. Tabel rekam_medis (1:1 dari pemeriksaan)
CREATE TABLE `rekam_medis` (
  `idRekam` VARCHAR(12) NOT NULL,
  `idPemeriksaan` VARCHAR(12) NOT NULL,
  `diagnosa` TEXT NOT NULL,
  `tindakan` TEXT NOT NULL,
  PRIMARY KEY (`idRekam`),
  UNIQUE KEY `uk_rekam_pemeriksaan` (`idPemeriksaan`),
  CONSTRAINT `fk_rekam_pemeriksaan` FOREIGN KEY (`idPemeriksaan`) REFERENCES `pemeriksaan` (`idPemeriksaan`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `rekam_medis` (`idRekam`, `idPemeriksaan`, `diagnosa`, `tindakan`) VALUES
('RKM01', 'PMR01', 'ISPA ringan', 'Pemeriksaan fisik, pemberian antipiretik & antibiotik'),
('RKM02', 'PMR02', 'Gastritis akut', 'Pemberian antasida dan edukasi pola makan'),
('RKM03', 'PMR03', 'Angina pektoris stabil', 'Pemeriksaan EKG dan observasi rawat inap'),
('RKM04', 'PMR04', 'Rhinofaringitis', 'Nebulisasi dan pemberian sirup batuk'),
('RKM05', 'PMR05', 'Karies profunda', 'Pembersihan kavitas dan penambalan sementara');

-- 8. Tabel resep (langsung dihasilkan dari pemeriksaan 1:N)
CREATE TABLE `resep` (
  `idResep` VARCHAR(12) NOT NULL,
  `idPemeriksaan` VARCHAR(12) NOT NULL,
  `tglResep` DATE NOT NULL,
  `dosis` VARCHAR(80) NOT NULL,
  `jumlah` INT NOT NULL,
  PRIMARY KEY (`idResep`),
  KEY `fk_resep_pemeriksaan` (`idPemeriksaan`),
  CONSTRAINT `fk_resep_pemeriksaan` FOREIGN KEY (`idPemeriksaan`) REFERENCES `pemeriksaan` (`idPemeriksaan`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `resep` (`idResep`, `idPemeriksaan`, `tglResep`, `dosis`, `jumlah`) VALUES
('RSP01', 'PMR01', '2026-12-08', '3 x 1 tablet sesudah makan', 10),
('RSP02', 'PMR02', '2026-12-08', '3 x 1 tablet sebelum makan', 15),
('RSP03', 'PMR03', '2026-12-09', '1 x 1 tablet malam hari', 10),
('RSP04', 'PMR04', '2026-12-09', '3 x 1 sendok takar (5ml)', 1),
('RSP05', 'PMR05', '2026-12-10', '3 x 1 kapsul bila nyeri', 6);

-- 9. Tabel obat
CREATE TABLE `obat` (
  `idObat` VARCHAR(10) NOT NULL,
  `namaObat` VARCHAR(100) NOT NULL,
  `jenis` VARCHAR(40) NOT NULL,
  `harga` DECIMAL(12,2) NOT NULL,
  `stok` INT NOT NULL,
  PRIMARY KEY (`idObat`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `obat` (`idObat`, `namaObat`, `jenis`, `harga`, `stok`) VALUES
('OBT01', 'Paracetamol 500mg', 'Tablet', 5000.00, 150),
('OBT02', 'Antasida Doen', 'Tablet Kunyah', 7500.00, 120),
('OBT03', 'Atorvastatin 20mg', 'Tablet', 25000.00, 60),
('OBT04', 'OBH Combi Anak', 'Sirup', 22000.00, 45),
('OBT05', 'Asam Mefenamat 500mg', 'Kaplet', 10000.00, 90);

-- 10. Tabel resep_obat (M:N antara resep dan obat)
CREATE TABLE `resep_obat` (
  `idResep` VARCHAR(12) NOT NULL,
  `idObat` VARCHAR(10) NOT NULL,
  `qty` INT NOT NULL DEFAULT 1,
  PRIMARY KEY (`idResep`, `idObat`),
  KEY `fk_ro_obat` (`idObat`),
  CONSTRAINT `fk_ro_resep` FOREIGN KEY (`idResep`) REFERENCES `resep` (`idResep`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ro_obat` FOREIGN KEY (`idObat`) REFERENCES `obat` (`idObat`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `resep_obat` (`idResep`, `idObat`, `qty`) VALUES
('RSP01', 'OBT01', 10),
('RSP02', 'OBT02', 15),
('RSP03', 'OBT03', 10),
('RSP04', 'OBT04', 1),
('RSP05', 'OBT05', 6);

-- 11. Tabel kamar
CREATE TABLE `kamar` (
  `idKamar` VARCHAR(10) NOT NULL,
  `namaKamar` VARCHAR(60) NOT NULL,
  `kelas` ENUM('VIP','Kelas 1','Kelas 2','Kelas 3') NOT NULL,
  `tarif` DECIMAL(12,2) NOT NULL,
  PRIMARY KEY (`idKamar`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `kamar` (`idKamar`, `namaKamar`, `kelas`, `tarif`) VALUES
('KMR01', 'Mawar 101', 'VIP', 850000.00),
('KMR02', 'Melati 201', 'Kelas 1', 500000.00),
('KMR03', 'Anggrek 301', 'Kelas 2', 300000.00),
('KMR04', 'Kenanga 401', 'Kelas 3', 150000.00);

-- 12. Tabel rawat_inap (M:N antara pemeriksaan dan kamar)
CREATE TABLE `rawat_inap` (
  `idPemeriksaan` VARCHAR(12) NOT NULL,
  `idKamar` VARCHAR(10) NOT NULL,
  `tglMasuk` DATE NOT NULL,
  `tglKeluar` DATE DEFAULT NULL,
  PRIMARY KEY (`idPemeriksaan`, `idKamar`, `tglMasuk`),
  KEY `fk_ri_kamar` (`idKamar`),
  CONSTRAINT `fk_ri_pemeriksaan` FOREIGN KEY (`idPemeriksaan`) REFERENCES `pemeriksaan` (`idPemeriksaan`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ri_kamar` FOREIGN KEY (`idKamar`) REFERENCES `kamar` (`idKamar`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `rawat_inap` (`idPemeriksaan`, `idKamar`, `tglMasuk`, `tglKeluar`) VALUES
('PMR03', 'KMR01', '2026-12-09', '2026-12-10');

-- 13. Tabel pembayaran
CREATE TABLE `pembayaran` (
  `idBayar` VARCHAR(12) NOT NULL,
  `idPasien` VARCHAR(10) NOT NULL,
  `tglBayar` DATE NOT NULL,
  `metode` ENUM('Tunai','Transfer Bank','QRIS','BPJS') NOT NULL,
  `total` DECIMAL(12,2) NOT NULL,
  `status` ENUM('Belum Lunas','Menunggu Verifikasi','Lunas') NOT NULL DEFAULT 'Belum Lunas',
  PRIMARY KEY (`idBayar`),
  KEY `fk_pembayaran_pasien` (`idPasien`),
  CONSTRAINT `fk_pembayaran_pasien` FOREIGN KEY (`idPasien`) REFERENCES `pasien` (`idPasien`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `pembayaran` (`idBayar`, `idPasien`, `tglBayar`, `metode`, `total`, `status`) VALUES
('BYR01', 'PSN01', '2026-12-08', 'QRIS', 150000.00, 'Lunas'),
('BYR02', 'PSN02', '2026-12-08', 'Transfer Bank', 212500.00, 'Lunas'),
('BYR03', 'PSN03', '2026-12-10', 'BPJS', 1250000.00, 'Lunas'),
('BYR04', 'PSN04', '2026-12-09', 'Tunai', 172000.00, 'Menunggu Verifikasi'),
('BYR05', 'PSN05', '2026-12-10', 'QRIS', 260000.00, 'Belum Lunas');

COMMIT;