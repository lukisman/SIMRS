<?php
require_once '../config/database.php';
$judulHalaman = 'Data Pasien (CRUD)';
$pesan = "";

// -------------------------------------------------------------------------
// 1. PROSES CREATE (TAMBAH) & UPDATE (EDIT) DATA PASIEN
// -------------------------------------------------------------------------
if (isset($_POST['simpan'])) {
    // Mengambil input dari form HTML
    $namaPsn      = mysqli_real_escape_string($conn, $_POST['namaPsn']);
    $tglLahir     = mysqli_real_escape_string($conn, $_POST['tglLahir']);
    $jenisKelamin = mysqli_real_escape_string($conn, $_POST['jenisKelamin']);
    $alamat       = mysqli_real_escape_string($conn, $_POST['alamat']);
    $noTelp       = mysqli_real_escape_string($conn, $_POST['noTelp']);
    $golDarah     = mysqli_real_escape_string($conn, $_POST['golDarah']);

    // Mengecek apakah form sedang dalam mode EDIT atau TAMBAH BARU
    if (!empty($_POST['id_edit'])) {
        // MODE EDIT: Gunakan ID lama yang dikirim secara tersembunyi (hidden input)
        $idPasien = mysqli_real_escape_string($conn, $_POST['id_edit']);
        $sql = "UPDATE pasien SET
                namaPsn='$namaPsn', tglLahir='$tglLahir', jenisKelamin='$jenisKelamin',
                alamat='$alamat', noTelp='$noTelp', golDarah='$golDarah'
                WHERE idPasien='$idPasien'";
        mysqli_query($conn, $sql);
        $pesan = "Data pasien $idPasien berhasil diperbarui.";
    } else {
        // MODE TAMBAH BARU: Primary Key dibuat OTOMATIS oleh fungsi buatKode()
        $idPasien = buatKode($conn, "pasien", "idPasien", "PSN");
        $sql = "INSERT INTO pasien (idPasien, namaPsn, tglLahir, jenisKelamin, alamat, noTelp, golDarah)
                VALUES ('$idPasien', '$namaPsn', '$tglLahir', '$jenisKelamin', '$alamat', '$noTelp', '$golDarah')";
        mysqli_query($conn, $sql);
        $pesan = "Pasien baru berhasil ditambahkan dengan ID otomatis: $idPasien.";
    }
}

// -------------------------------------------------------------------------
// 2. PROSES DELETE (HAPUS) DATA PASIEN
// -------------------------------------------------------------------------
if (isset($_GET['hapus'])) {
    // Mengambil ID dari parameter URL (?hapus=PSN01)
    $idHapus = mysqli_real_escape_string($conn, $_GET['hapus']);
    mysqli_query($conn, "DELETE FROM pasien WHERE idPasien='$idHapus'");
    $pesan = "Data pasien $idHapus berhasil dihapus.";
}

// -------------------------------------------------------------------------
// 3. MENGAMBIL DATA UNTUK FORM EDIT (jika tombol Edit diklik)
// -------------------------------------------------------------------------
$dataEdit = NULL;
if (isset($_GET['edit'])) {
    $idEdit = mysqli_real_escape_string($conn, $_GET['edit']);
    $hasilEdit = mysqli_query($conn, "SELECT * FROM pasien WHERE idPasien='$idEdit'");
    $dataEdit = mysqli_fetch_assoc($hasilEdit);
}

// -------------------------------------------------------------------------
// 4. PROSES READ (TAMPIL & CARI DATA) + HITUNG UMUR OTOMATIS
// -------------------------------------------------------------------------
$cari = isset($_GET['cari']) ? mysqli_real_escape_string($conn, $_GET['cari']) : "";

// TIMESTAMPDIFF menghitung selisih tahun antara tglLahir dan hari ini (CURDATE)
$sql = "SELECT *, TIMESTAMPDIFF(YEAR, tglLahir, CURDATE()) AS umur FROM pasien";
if ($cari != "") {
    $sql .= " WHERE namaPsn LIKE '%$cari%' OR idPasien LIKE '%$cari%'";
}
$sql .= " ORDER BY idPasien ASC";
$semuaPasien = mysqli_query($conn, $sql);

include '../includes/admin_header.php';
?>

<?php if ($pesan != ""): ?>
  <div class="alert"><?= aman($pesan) ?></div>
<?php endif; ?>

<div class="card">
  <div class="card-header">
    <div class="card-title"><?= $dataEdit ? "Edit Data Pasien ({$dataEdit['idPasien']})" : "Tambah Pasien Baru" ?></div>
  </div>
  <div class="info-note">ID Pasien dibuat otomatis oleh sistem PHP (tanpa input manual).</div>
  <form method="POST">
    <!-- Hidden input hanya terisi jika sedang edit data -->
    <input type="hidden" name="id_edit" value="<?= aman($dataEdit['idPasien'] ?? '') ?>">

    <div class="form-grid">
      <div class="form-group">
        <label>Nama Pasien</label>
        <input type="text" name="namaPsn" value="<?= aman($dataEdit['namaPsn'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label>Tanggal Lahir</label>
        <input type="date" name="tglLahir" value="<?= aman($dataEdit['tglLahir'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label>Jenis Kelamin</label>
        <select name="jenisKelamin" required>
          <option value="Laki-laki" <?= ($dataEdit['jenisKelamin'] ?? '') == 'Laki-laki' ? 'selected' : '' ?>>Laki-laki</option>
          <option value="Perempuan" <?= ($dataEdit['jenisKelamin'] ?? '') == 'Perempuan' ? 'selected' : '' ?>>Perempuan</option>
        </select>
      </div>
      <div class="form-group">
        <label>No. Telepon</label>
        <input type="text" name="noTelp" value="<?= aman($dataEdit['noTelp'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label>Golongan Darah</label>
        <select name="golDarah" required>
          <?php foreach (array('A', 'B', 'AB', 'O') as $gol): ?>
            <option value="<?= $gol ?>" <?= ($dataEdit['golDarah'] ?? '') == $gol ? 'selected' : '' ?>><?= $gol ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Alamat</label>
        <input type="text" name="alamat" value="<?= aman($dataEdit['alamat'] ?? '') ?>" required>
      </div>
    </div>

    <div style="margin-top: 12px;">
      <button type="submit" name="simpan" class="btn btn-primary"><?= $dataEdit ? "Update Data" : "Simpan Pasien" ?></button>
      <?php if ($dataEdit): ?>
        <a href="pasien.php" class="btn btn-secondary">Batal</a>
      <?php endif; ?>
    </div>
  </form>
</div>

<div class="card">
  <div class="card-header">
    <div class="card-title">Daftar Pasien</div>
    <form method="GET" style="display:flex; gap:6px;">
      <input type="text" name="cari" value="<?= aman($cari) ?>" placeholder="Cari nama / ID..." style="padding:6px 10px; border:1px solid #cbd5e1; border-radius:6px;">
      <button type="submit" class="btn btn-primary btn-sm">Cari</button>
    </form>
  </div>
  <table>
    <thead>
      <tr><th>ID</th><th>Nama</th><th>Tgl Lahir</th><th>Umur</th><th>JK</th><th>Gol. Darah</th><th>No. Telp</th><th>Aksi</th></tr>
    </thead>
    <tbody>
      <?php while ($r = mysqli_fetch_assoc($semuaPasien)): ?>
      <tr>
        <td><span class="badge"><?= aman($r['idPasien']) ?></span></td>
        <td><?= aman($r['namaPsn']) ?></td>
        <td><?= aman($r['tglLahir']) ?></td>
        <td><?= aman($r['umur']) ?> th</td>
        <td><?= aman($r['jenisKelamin']) ?></td>
        <td><?= aman($r['golDarah']) ?></td>
        <td><?= aman($r['noTelp']) ?></td>
        <td>
          <a href="?edit=<?= aman($r['idPasien']) ?>" class="btn btn-warning btn-sm">Edit</a>
          <a href="?hapus=<?= aman($r['idPasien']) ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin hapus pasien ini?')">Hapus</a>
        </td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<?php include '../includes/admin_footer.php'; ?>
