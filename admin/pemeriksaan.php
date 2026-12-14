<?php
require_once '../config/database.php';
$judulHalaman = 'Data Pemeriksaan (Associative Entity)';
$pesan = "";

// Tambah atau Update Pemeriksaan
if (isset($_POST['simpan'])) {
    $idPasien = mysqli_real_escape_string($conn, $_POST['idPasien']);
    $idDokter = mysqli_real_escape_string($conn, $_POST['idDokter']);
    $tanggal  = mysqli_real_escape_string($conn, $_POST['tanggal']);
    $diagnosa = mysqli_real_escape_string($conn, $_POST['diagnosa']);

    if (!empty($_POST['id_edit'])) {
        $idPemeriksaan = mysqli_real_escape_string($conn, $_POST['id_edit']);
        $sql = "UPDATE pemeriksaan SET
                idPasien='$idPasien', idDokter='$idDokter', tanggal='$tanggal', diagnosa='$diagnosa'
                WHERE idPemeriksaan='$idPemeriksaan'";
        mysqli_query($conn, $sql);
        $pesan = "Pemeriksaan $idPemeriksaan berhasil diperbarui.";
    } else {
        // Generate PK otomatis dengan awalan PMR
        $idPemeriksaan = buatKode($conn, "pemeriksaan", "idPemeriksaan", "PMR");
        $sql = "INSERT INTO pemeriksaan (idPemeriksaan, idPasien, idDokter, tanggal, diagnosa)
                VALUES ('$idPemeriksaan', '$idPasien', '$idDokter', '$tanggal', '$diagnosa')";
        mysqli_query($conn, $sql);
        $pesan = "Pemeriksaan baru tersimpan dengan ID otomatis: $idPemeriksaan.";
    }
}

// Hapus Pemeriksaan
if (isset($_GET['hapus'])) {
    $idHapus = mysqli_real_escape_string($conn, $_GET['hapus']);
    mysqli_query($conn, "DELETE FROM pemeriksaan WHERE idPemeriksaan='$idHapus'");
    $pesan = "Pemeriksaan $idHapus berhasil dihapus.";
}

// Ambil data untuk mode Edit
$dataEdit = NULL;
if (isset($_GET['edit'])) {
    $idEdit = mysqli_real_escape_string($conn, $_GET['edit']);
    $dataEdit = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM pemeriksaan WHERE idPemeriksaan='$idEdit'"));
}

$listPasien = mysqli_query($conn, "SELECT idPasien, namaPsn FROM pasien ORDER BY namaPsn");
$listDokter = mysqli_query($conn, "SELECT idDokter, namaDokter FROM dokter ORDER BY namaDokter");
$dataPeriksa = mysqli_query($conn, "
    SELECT pm.*, p.namaPsn, d.namaDokter
    FROM pemeriksaan pm
    JOIN pasien p ON pm.idPasien = p.idPasien
    JOIN dokter d ON pm.idDokter = d.idDokter
    ORDER BY pm.tanggal DESC, pm.idPemeriksaan DESC
");

include '../includes/admin_header.php';
?>

<?php if ($pesan != ""): ?><div class="alert"><?= aman($pesan) ?></div><?php endif; ?>

<div class="card">
  <div class="card-header">
    <div class="card-title"><?= $dataEdit ? "Edit Pemeriksaan ({$dataEdit['idPemeriksaan']})" : "Catat Pemeriksaan Baru" ?></div>
  </div>
  <div class="info-note">ID Pemeriksaan dibuat otomatis oleh sistem PHP (awalan PMR).</div>
  <form method="POST">
    <input type="hidden" name="id_edit" value="<?= aman($dataEdit['idPemeriksaan'] ?? '') ?>">
    <div class="form-grid-2">
      <div class="form-group">
        <label>Pasien</label>
        <select name="idPasien" required>
          <?php while ($p = mysqli_fetch_assoc($listPasien)): ?>
            <option value="<?= aman($p['idPasien']) ?>" <?= ($dataEdit['idPasien'] ?? '') == $p['idPasien'] ? 'selected' : '' ?>>
              <?= aman($p['namaPsn']) ?>
            </option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Dokter Pemeriksa</label>
        <select name="idDokter" required>
          <?php while ($d = mysqli_fetch_assoc($listDokter)): ?>
            <option value="<?= aman($d['idDokter']) ?>" <?= ($dataEdit['idDokter'] ?? '') == $d['idDokter'] ? 'selected' : '' ?>>
              <?= aman($d['namaDokter']) ?>
            </option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Tanggal Pemeriksaan</label>
        <input type="date" name="tanggal" value="<?= aman($dataEdit['tanggal'] ?? date('Y-m-d')) ?>" required>
      </div>
      <div class="form-group">
        <label>Diagnosa</label>
        <input type="text" name="diagnosa" value="<?= aman($dataEdit['diagnosa'] ?? '') ?>" required>
      </div>
    </div>
    <div style="margin-top: 12px;">
      <button type="submit" name="simpan" class="btn btn-primary"><?= $dataEdit ? "Update" : "Simpan Pemeriksaan" ?></button>
      <?php if ($dataEdit): ?><a href="pemeriksaan.php" class="btn btn-secondary">Batal</a><?php endif; ?>
    </div>
  </form>
</div>

<div class="card">
  <div class="card-header"><div class="card-title">Riwayat Pemeriksaan</div></div>
  <table>
    <thead><tr><th>ID</th><th>Tanggal</th><th>Pasien</th><th>Dokter</th><th>Diagnosa</th><th>Aksi</th></tr></thead>
    <tbody>
      <?php while ($r = mysqli_fetch_assoc($dataPeriksa)): ?>
      <tr>
        <td><span class="badge"><?= aman($r['idPemeriksaan']) ?></span></td>
        <td><?= aman($r['tanggal']) ?></td>
        <td><?= aman($r['namaPsn']) ?></td>
        <td><?= aman($r['namaDokter']) ?></td>
        <td><?= aman($r['diagnosa']) ?></td>
        <td>
          <a href="?edit=<?= aman($r['idPemeriksaan']) ?>" class="btn btn-warning btn-sm">Edit</a>
          <a href="?hapus=<?= aman($r['idPemeriksaan']) ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus?')">Hapus</a>
        </td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<?php include '../includes/admin_footer.php'; ?>
