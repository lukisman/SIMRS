<?php
require_once '../config/database.php';
$judulHalaman = 'Daftar Pendaftaran Masuk';
$pesan = "";

// Update data pendaftaran jika admin menekan tombol Edit -> Update
if (isset($_POST['update'])) {
    $idPendaftaran = mysqli_real_escape_string($conn, $_POST['id_edit']);
    $idPasien      = mysqli_real_escape_string($conn, $_POST['idPasien']);
    $idDokter      = mysqli_real_escape_string($conn, $_POST['idDokter']);
    $jadwalDokter  = mysqli_real_escape_string($conn, $_POST['jadwalDokter']);
    $keluhan       = mysqli_real_escape_string($conn, $_POST['keluhan']);

    $sql = "UPDATE pendaftaran SET
            idPasien='$idPasien', idDokter='$idDokter', jadwalDokter='$jadwalDokter', keluhan='$keluhan'
            WHERE idPendaftaran='$idPendaftaran'";
    mysqli_query($conn, $sql);
    $pesan = "Pendaftaran $idPendaftaran berhasil diperbarui.";
}

// Hapus data pendaftaran
if (isset($_GET['hapus'])) {
    $idHapus = mysqli_real_escape_string($conn, $_GET['hapus']);
    mysqli_query($conn, "DELETE FROM pendaftaran WHERE idPendaftaran='$idHapus'");
    $pesan = "Pendaftaran $idHapus berhasil dihapus.";
}

// Ambil data jika klik tombol Edit
$dataEdit = NULL;
if (isset($_GET['edit'])) {
    $idEdit = mysqli_real_escape_string($conn, $_GET['edit']);
    $dataEdit = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM pendaftaran WHERE idPendaftaran='$idEdit'"));
}

// Data untuk dropdown edit dan tabel pendaftaran
$listPasien = mysqli_query($conn, "SELECT idPasien, namaPsn FROM pasien ORDER BY namaPsn");
$listDokter = mysqli_query($conn, "SELECT idDokter, namaDokter, jadwalDokter FROM dokter ORDER BY namaDokter");
$dataDaftar = mysqli_query($conn, "
    SELECT pd.*, p.namaPsn, d.namaDokter
    FROM pendaftaran pd
    JOIN pasien p ON pd.idPasien = p.idPasien
    JOIN dokter d ON pd.idDokter = d.idDokter
    ORDER BY pd.idPendaftaran DESC
");

include '../includes/admin_header.php';
?>

<?php if ($pesan != ""): ?><div class="alert"><?= aman($pesan) ?></div><?php endif; ?>

<?php if ($dataEdit): ?>
<div class="card">
  <div class="card-header">
    <div class="card-title">Edit Pendaftaran (<?= aman($dataEdit['idPendaftaran']) ?>)</div>
  </div>
  <form method="POST">
    <input type="hidden" name="id_edit" value="<?= aman($dataEdit['idPendaftaran']) ?>">
    <div class="form-grid-2">
      <div class="form-group">
        <label>Pasien</label>
        <select name="idPasien" required>
          <?php while ($p = mysqli_fetch_assoc($listPasien)): ?>
            <option value="<?= aman($p['idPasien']) ?>" <?= $dataEdit['idPasien'] == $p['idPasien'] ? 'selected' : '' ?>>
              <?= aman($p['idPasien']) ?> - <?= aman($p['namaPsn']) ?>
            </option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Dokter Tujuan</label>
        <select name="idDokter" id="editDokter" required onchange="isiJadwalEdit()">
          <?php while ($d = mysqli_fetch_assoc($listDokter)): ?>
            <option value="<?= aman($d['idDokter']) ?>" data-jadwal="<?= aman($d['jadwalDokter']) ?>" <?= $dataEdit['idDokter'] == $d['idDokter'] ? 'selected' : '' ?>>
              <?= aman($d['idDokter']) ?> - <?= aman($d['namaDokter']) ?> (<?= aman($d['jadwalDokter']) ?>)
            </option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Jadwal Dokter</label>
        <input type="text" name="jadwalDokter" id="editJadwal" value="<?= aman($dataEdit['jadwalDokter']) ?>" required>
      </div>
      <div class="form-group">
        <label>Keluhan Awal</label>
        <input type="text" name="keluhan" value="<?= aman($dataEdit['keluhan']) ?>" required>
      </div>
    </div>
    <div style="margin-top: 12px;">
      <button type="submit" name="update" class="btn btn-primary">Update Pendaftaran</button>
      <a href="pendaftaran.php" class="btn btn-secondary">Batal</a>
    </div>
  </form>
</div>
<script>
function isiJadwalEdit() {
  var sel = document.getElementById('editDokter');
  var opt = sel.options[sel.selectedIndex];
  if (opt && opt.dataset.jadwal) {
    document.getElementById('editJadwal').value = opt.dataset.jadwal;
  }
}
</script>
<?php endif; ?>

<div class="card">
  <div class="card-header">
    <div class="card-title">Daftar Semua Pendaftaran Masuk</div>
    <a href="../index.php?tab=baru" class="btn btn-primary btn-sm">Buka Form Pendaftaran Depan &rarr;</a>
  </div>
  <div class="info-note">Pendaftaran dilakukan langsung oleh calon pasien di halaman depan. Admin di sini memantau, memperbarui, atau menghapus antrean yang masuk.</div>
  <table>
    <thead><tr><th>ID</th><th>Pasien</th><th>Dokter</th><th>Jadwal</th><th>Keluhan</th><th>Aksi</th></tr></thead>
    <tbody>
      <?php while ($r = mysqli_fetch_assoc($dataDaftar)): ?>
      <tr>
        <td><span class="badge"><?= aman($r['idPendaftaran']) ?></span></td>
        <td><?= aman($r['namaPsn']) ?></td>
        <td><?= aman($r['namaDokter']) ?></td>
        <td><?= aman($r['jadwalDokter']) ?></td>
        <td><?= aman($r['keluhan']) ?></td>
        <td>
          <a href="?edit=<?= aman($r['idPendaftaran']) ?>" class="btn btn-warning btn-sm">Edit</a>
          <a href="?hapus=<?= aman($r['idPendaftaran']) ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus?')">Hapus</a>
        </td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<?php include '../includes/admin_footer.php'; ?>
