<?php
// Mengambil nama file halaman yang sedang dibuka (contoh: pasien.php)
// Digunakan untuk memberi class 'active' pada menu sidebar
$halamanAktif = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin SIMRS Lukman</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=3">
</head>
<body>
<div class="admin-layout">
  <aside class="sidebar">
    <div class="brand">SIMRS <span>Admin</span></div>

    <div class="nav-label">Umum</div>
    <a class="nav-link" href="../index.php">&larr; Pendaftaran Umum</a>

    <div class="nav-label">Dashboard</div>
    <a class="nav-link <?= $halamanAktif == 'index.php' ? 'active' : '' ?>" href="index.php">Dashboard Admin</a>

    <div class="nav-label">Pelayanan Medis</div>
    <a class="nav-link <?= $halamanAktif == 'pasien.php' ? 'active' : '' ?>" href="pasien.php">Data Pasien</a>
    <a class="nav-link <?= $halamanAktif == 'pendaftaran.php' ? 'active' : '' ?>" href="pendaftaran.php">Pendaftaran</a>
    <a class="nav-link <?= $halamanAktif == 'pemeriksaan.php' ? 'active' : '' ?>" href="pemeriksaan.php">Pemeriksaan</a>
    <a class="nav-link <?= $halamanAktif == 'rekam_medis.php' ? 'active' : '' ?>" href="rekam_medis.php">Rekam Medis</a>

    <div class="nav-label">Farmasi &amp; Rawat Inap</div>
    <a class="nav-link <?= $halamanAktif == 'resep.php' ? 'active' : '' ?>" href="resep.php">Resep Obat</a>
    <a class="nav-link <?= $halamanAktif == 'obat.php' ? 'active' : '' ?>" href="obat.php">Data Obat</a>
    <a class="nav-link <?= $halamanAktif == 'kamar.php' ? 'active' : '' ?>" href="kamar.php">Kamar &amp; Rawat Inap</a>

    <div class="nav-label">SDM &amp; Keuangan</div>
    <a class="nav-link <?= $halamanAktif == 'dokter.php' ? 'active' : '' ?>" href="dokter.php">Dokter, Poli &amp; Perawat</a>
    <a class="nav-link <?= $halamanAktif == 'pembayaran.php' ? 'active' : '' ?>" href="pembayaran.php">Pembayaran</a>
  </aside>

  <div class="main">
    <header class="topbar">
      <h1><?= isset($judulHalaman) ? aman($judulHalaman) : 'Panel Admin Rumah Sakit' ?></h1>
      <div class="user-pill">POV Admin (Tanpa Login)</div>
    </header>
    <main class="content">
