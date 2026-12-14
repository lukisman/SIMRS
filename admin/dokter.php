<?php
require_once '../config/database.php';
$judulHalaman = 'Data Dokter, Poliklinik & Perawat';

// JOIN dokter dengan poliklinik agar nama poli dan ruangan ikut tampil
$dataDokter  = mysqli_query($conn, "SELECT d.*, p.namaPoli, p.noRuangan FROM dokter d JOIN poliklinik p ON d.idPoli=p.idPoli ORDER BY d.idDokter");
$dataPerawat = mysqli_query($conn, "SELECT pr.*, p.namaPoli FROM perawat pr JOIN poliklinik p ON pr.idPoli=p.idPoli ORDER BY pr.idPerawat");

include '../includes/admin_header.php';
?>
<div class="card">
  <div class="card-header"><div class="card-title">Daftar Dokter, Jadwal Praktek &amp; Poliklinik</div></div>
  <table>
    <thead><tr><th>ID Dokter</th><th>Nama Dokter</th><th>Spesialisasi</th><th>Jadwal Praktek</th><th>Poliklinik</th><th>Ruangan</th><th>No. Telp</th></tr></thead>
    <tbody>
      <?php while ($d = mysqli_fetch_assoc($dataDokter)): ?>
      <tr>
        <td><span class="badge"><?= aman($d['idDokter']) ?></span></td>
        <td><?= aman($d['namaDokter']) ?></td>
        <td><?= aman($d['spesialisasi']) ?></td>
        <td><?= aman($d['jadwalDokter']) ?></td>
        <td><?= aman($d['namaPoli']) ?></td>
        <td><?= aman($d['noRuangan']) ?></td>
        <td><?= aman($d['noTelp']) ?></td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<div class="card">
  <div class="card-header"><div class="card-title">Daftar Perawat Poliklinik</div></div>
  <table>
    <thead><tr><th>ID Perawat</th><th>Nama Perawat</th><th>Poliklinik</th><th>No. Telp</th></tr></thead>
    <tbody>
      <?php while ($pr = mysqli_fetch_assoc($dataPerawat)): ?>
      <tr>
        <td><span class="badge"><?= aman($pr['idPerawat']) ?></span></td>
        <td><?= aman($pr['namaPrw']) ?></td>
        <td><?= aman($pr['namaPoli']) ?></td>
        <td><?= aman($pr['noTelp']) ?></td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<?php include '../includes/admin_footer.php'; ?>
