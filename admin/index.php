<?php
// Memanggil koneksi database dan header tampilan admin
require_once '../config/database.php';
$judulHalaman = 'Dashboard Admin Rumah Sakit';
include '../includes/admin_header.php';

// Menghitung jumlah data dari 4 tabel utama untuk ditampilkan di kartu statistik
$totalPasien      = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS jml FROM pasien"))['jml'];
$totalPendaftaran = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS jml FROM pendaftaran"))['jml'];
$totalPemeriksaan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS jml FROM pemeriksaan"))['jml'];
$totalResep       = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS jml FROM resep"))['jml'];

// Mengambil 5 data pemeriksaan terbaru dengan menggabungkan (JOIN) tabel pasien dan dokter
$sqlTerbaru = "SELECT pm.idPemeriksaan, pm.tanggal, p.namaPsn, d.namaDokter, pm.diagnosa
               FROM pemeriksaan pm
               JOIN pasien p ON pm.idPasien = p.idPasien
               JOIN dokter d ON pm.idDokter = d.idDokter
               ORDER BY pm.tanggal DESC, pm.idPemeriksaan DESC
               LIMIT 5";
$hasilTerbaru = mysqli_query($conn, $sqlTerbaru);
?>

<div class="kpi-grid">
  <div class="kpi-card">
    <div class="kpi-title">Total Pasien</div>
    <div class="kpi-value"><?= $totalPasien ?></div>
    <div class="kpi-sub">Entitas Pasien</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-title">Total Pendaftaran</div>
    <div class="kpi-value"><?= $totalPendaftaran ?></div>
    <div class="kpi-sub">Dari Portal Umum</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-title">Total Pemeriksaan</div>
    <div class="kpi-value"><?= $totalPemeriksaan ?></div>
    <div class="kpi-sub">Associative Entity</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-title">Resep Diterbitkan</div>
    <div class="kpi-value"><?= $totalResep ?></div>
    <div class="kpi-sub">Langsung dari Pemeriksaan</div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <div class="card-title">5 Pemeriksaan Terbaru</div>
    <a href="pemeriksaan.php" class="btn btn-primary btn-sm">Kelola Pemeriksaan</a>
  </div>
  <table>
    <thead>
      <tr>
        <th>ID Pemeriksaan</th>
        <th>Tanggal</th>
        <th>Nama Pasien</th>
        <th>Dokter</th>
        <th>Diagnosa</th>
      </tr>
    </thead>
    <tbody>
      <!-- Perulangan while untuk menampilkan baris demi baris dari database -->
      <?php while ($baris = mysqli_fetch_assoc($hasilTerbaru)): ?>
      <tr>
        <td><span class="badge"><?= aman($baris['idPemeriksaan']) ?></span></td>
        <td><?= aman($baris['tanggal']) ?></td>
        <td><?= aman($baris['namaPsn']) ?></td>
        <td><?= aman($baris['namaDokter']) ?></td>
        <td><?= aman($baris['diagnosa']) ?></td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<?php include '../includes/admin_footer.php'; ?>
