<?php
require_once '../config/database.php';
$judulHalaman = 'Data Obat (CRUD)';
$pesan = "";

if (isset($_POST['simpan'])) {
    $namaObat = mysqli_real_escape_string($conn, $_POST['namaObat']);
    $jenis    = mysqli_real_escape_string($conn, $_POST['jenis']);
    $harga    = (float) $_POST['harga'];
    $stok     = (int) $_POST['stok'];

    if (!empty($_POST['id_edit'])) {
        $idObat = mysqli_real_escape_string($conn, $_POST['id_edit']);
        mysqli_query($conn, "UPDATE obat SET namaObat='$namaObat', jenis='$jenis', harga=$harga, stok=$stok WHERE idObat='$idObat'");
        $pesan = "Data obat $idObat berhasil diperbarui.";
    } else {
        // ID Obat dibuat otomatis (awalan OBT)
        $idObat = buatKode($conn, "obat", "idObat", "OBT");
        mysqli_query($conn, "INSERT INTO obat (idObat, namaObat, jenis, harga, stok) VALUES ('$idObat', '$namaObat', '$jenis', $harga, $stok)");
        $pesan = "Obat baru ditambahkan dengan ID otomatis: $idObat.";
    }
}

if (isset($_GET['hapus'])) {
    $idHapus = mysqli_real_escape_string($conn, $_GET['hapus']);
    mysqli_query($conn, "DELETE FROM obat WHERE idObat='$idHapus'");
    $pesan = "Data obat berhasil dihapus.";
}

$dataEdit = NULL;
if (isset($_GET['edit'])) {
    $idEdit = mysqli_real_escape_string($conn, $_GET['edit']);
    $dataEdit = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM obat WHERE idObat='$idEdit'"));
}

$dataObat = mysqli_query($conn, "SELECT * FROM obat ORDER BY idObat ASC");
include '../includes/admin_header.php';
?>

<?php if ($pesan != ""): ?><div class="alert"><?= aman($pesan) ?></div><?php endif; ?>

<div class="card">
  <div class="card-header"><div class="card-title"><?= $dataEdit ? "Edit Obat ({$dataEdit['idObat']})" : "Tambah Obat Baru" ?></div></div>
  <div class="info-note">ID Obat dibuat otomatis oleh sistem (awalan OBT).</div>
  <form method="POST">
    <input type="hidden" name="id_edit" value="<?= aman($dataEdit['idObat'] ?? '') ?>">
    <div class="form-grid-2">
      <div class="form-group"><label>Nama Obat</label><input type="text" name="namaObat" value="<?= aman($dataEdit['namaObat'] ?? '') ?>" required></div>
      <div class="form-group"><label>Jenis</label><input type="text" name="jenis" value="<?= aman($dataEdit['jenis'] ?? '') ?>" required placeholder="Tablet / Sirup / Kaplet"></div>
      <div class="form-group"><label>Harga (Rp)</label><input type="number" name="harga" value="<?= aman($dataEdit['harga'] ?? '') ?>" required></div>
      <div class="form-group"><label>Stok</label><input type="number" name="stok" value="<?= aman($dataEdit['stok'] ?? '') ?>" required></div>
    </div>
    <div style="margin-top: 12px;">
      <button type="submit" name="simpan" class="btn btn-primary"><?= $dataEdit ? "Update" : "Simpan Obat" ?></button>
      <?php if ($dataEdit): ?><a href="obat.php" class="btn btn-secondary">Batal</a><?php endif; ?>
    </div>
  </form>
</div>

<div class="card">
  <div class="card-header"><div class="card-title">Stok Obat</div></div>
  <table>
    <thead><tr><th>ID</th><th>Nama Obat</th><th>Jenis</th><th>Harga</th><th>Stok</th><th>Aksi</th></tr></thead>
    <tbody>
      <?php while ($r = mysqli_fetch_assoc($dataObat)): ?>
      <tr>
        <td><span class="badge"><?= aman($r['idObat']) ?></span></td>
        <td><?= aman($r['namaObat']) ?></td>
        <td><?= aman($r['jenis']) ?></td>
        <td>Rp <?= number_format($r['harga'], 0, ',', '.') ?></td>
        <td><?= aman($r['stok']) ?></td>
        <td>
          <a href="?edit=<?= aman($r['idObat']) ?>" class="btn btn-warning btn-sm">Edit</a>
          <a href="?hapus=<?= aman($r['idObat']) ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus?')">Hapus</a>
        </td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<?php include '../includes/admin_footer.php'; ?>
