<?php
require_once '../config/database.php';
$judulHalaman = 'Kamar & Rawat Inap (Menempati)';
$pesan = "";

if (isset($_POST['simpan_inap'])) {
    $idPemeriksaan = mysqli_real_escape_string($conn, $_POST['idPemeriksaan']);
    $idKamar       = mysqli_real_escape_string($conn, $_POST['idKamar']);
    $tglMasuk      = mysqli_real_escape_string($conn, $_POST['tglMasuk']);
    // Jika tglKeluar kosong, simpan nilai SQL NULL (artinya pasien masih dirawat)
    $tglKeluar     = !empty($_POST['tglKeluar']) ? "'" . mysqli_real_escape_string($conn, $_POST['tglKeluar']) . "'" : "NULL";

    mysqli_query($conn, "INSERT INTO rawat_inap (idPemeriksaan, idKamar, tglMasuk, tglKeluar)
                         VALUES ('$idPemeriksaan', '$idKamar', '$tglMasuk', $tglKeluar)");
    $pesan = "Penempatan kamar rawat inap berhasil dicatat.";
}

$dataKamar   = mysqli_query($conn, "SELECT * FROM kamar ORDER BY idKamar");
$listPeriksa = mysqli_query($conn, "SELECT pm.idPemeriksaan, p.namaPsn FROM pemeriksaan pm JOIN pasien p ON pm.idPasien=p.idPasien");
$listKamar   = mysqli_query($conn, "SELECT idKamar, namaKamar, kelas FROM kamar");
$dataInap    = mysqli_query($conn, "
    SELECT ri.*, p.namaPsn, k.namaKamar, k.kelas
    FROM rawat_inap ri
    JOIN pemeriksaan pm ON ri.idPemeriksaan = pm.idPemeriksaan
    JOIN pasien p ON pm.idPasien = p.idPasien
    JOIN kamar k ON ri.idKamar = k.idKamar
");

include '../includes/admin_header.php';
?>

<?php if ($pesan != ""): ?><div class="alert"><?= aman($pesan) ?></div><?php endif; ?>

<div class="card">
  <div class="card-header"><div class="card-title">Daftar Kamar</div></div>
  <table>
    <thead><tr><th>ID Kamar</th><th>Nama Kamar</th><th>Kelas</th><th>Tarif / Malam</th></tr></thead>
    <tbody>
      <?php while ($k = mysqli_fetch_assoc($dataKamar)): ?>
      <tr>
        <td><span class="badge"><?= aman($k['idKamar']) ?></span></td>
        <td><?= aman($k['namaKamar']) ?></td>
        <td><?= aman($k['kelas']) ?></td>
        <td>Rp <?= number_format($k['tarif'], 0, ',', '.') ?></td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<div class="card">
  <div class="card-header"><div class="card-title">Penempatan Pasien Rawat Inap</div></div>
  <form method="POST" style="margin-bottom: 16px;">
    <div class="form-grid-2">
      <div class="form-group">
        <label>Pemeriksaan</label>
        <select name="idPemeriksaan" required>
          <?php while ($pm = mysqli_fetch_assoc($listPeriksa)): ?>
            <option value="<?= aman($pm['idPemeriksaan']) ?>"><?= aman($pm['idPemeriksaan'].' - '.$pm['namaPsn']) ?></option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Kamar</label>
        <select name="idKamar" required>
          <?php while ($ks = mysqli_fetch_assoc($listKamar)): ?>
            <option value="<?= aman($ks['idKamar']) ?>"><?= aman($ks['namaKamar'].' ('.$ks['kelas'].')') ?></option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="form-group"><label>Tgl Masuk</label><input type="date" name="tglMasuk" value="<?= date('Y-m-d') ?>" required></div>
      <div class="form-group"><label>Tgl Keluar (Opsional)</label><input type="date" name="tglKeluar"></div>
    </div>
    <div style="margin-top: 12px;"><button type="submit" name="simpan_inap" class="btn btn-primary">Catat Rawat Inap</button></div>
  </form>
  <table>
    <thead><tr><th>ID Pemeriksaan</th><th>Pasien</th><th>Kamar</th><th>Kelas</th><th>Tgl Masuk</th><th>Tgl Keluar</th></tr></thead>
    <tbody>
      <?php while ($r = mysqli_fetch_assoc($dataInap)): ?>
      <tr>
        <td><?= aman($r['idPemeriksaan']) ?></td>
        <td><?= aman($r['namaPsn']) ?></td>
        <td><?= aman($r['namaKamar']) ?></td>
        <td><?= aman($r['kelas']) ?></td>
        <td><?= aman($r['tglMasuk']) ?></td>
        <td><?= aman($r['tglKeluar'] ?? 'Masih dirawat') ?></td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<?php include '../includes/admin_footer.php'; ?>
