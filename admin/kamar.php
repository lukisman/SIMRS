<?php
require_once '../config/database.php';
$judulHalaman = 'Kamar & Rawat Inap (Menempati)';
$pesan = "";

// Tambah baru atau Update tglKeluar jika kombinasi PK (idPemeriksaan, idKamar, tglMasuk) sudah ada
if (isset($_POST['simpan_inap'])) {
    $idPemeriksaan = mysqli_real_escape_string($conn, $_POST['idPemeriksaan']);
    $idKamar       = mysqli_real_escape_string($conn, $_POST['idKamar']);
    $tglMasuk      = mysqli_real_escape_string($conn, $_POST['tglMasuk']);
    $tglKeluar     = !empty($_POST['tglKeluar']) ? "'" . mysqli_real_escape_string($conn, $_POST['tglKeluar']) . "'" : "NULL";

    $sql = "INSERT INTO rawat_inap (idPemeriksaan, idKamar, tglMasuk, tglKeluar)
            VALUES ('$idPemeriksaan', '$idKamar', '$tglMasuk', $tglKeluar)
            ON DUPLICATE KEY UPDATE tglKeluar = $tglKeluar";
    mysqli_query($conn, $sql);
    $pesan = "Data rawat inap / tanggal keluar berhasil disimpan.";
}

// Ambil data baris jika klik tombol Edit Tgl Keluar
$editInap = NULL;
if (isset($_GET['edit_pmr'], $_GET['edit_kmr'], $_GET['edit_masuk'])) {
    $ep = mysqli_real_escape_string($conn, $_GET['edit_pmr']);
    $ek = mysqli_real_escape_string($conn, $_GET['edit_kmr']);
    $em = mysqli_real_escape_string($conn, $_GET['edit_masuk']);
    $editInap = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM rawat_inap WHERE idPemeriksaan='$ep' AND idKamar='$ek' AND tglMasuk='$em'"));
}

$dataKamar   = mysqli_query($conn, "SELECT * FROM kamar ORDER BY idKamar");
$listPeriksa = mysqli_query($conn, "SELECT pm.idPemeriksaan, p.namaPsn FROM pemeriksaan pm JOIN pasien p ON pm.idPasien=p.idPasien ORDER BY pm.idPemeriksaan DESC");
$listKamar   = mysqli_query($conn, "SELECT idKamar, namaKamar, kelas FROM kamar ORDER BY idKamar");
$dataInap    = mysqli_query($conn, "
    SELECT ri.*, p.namaPsn, k.namaKamar, k.kelas
    FROM rawat_inap ri
    JOIN pemeriksaan pm ON ri.idPemeriksaan = pm.idPemeriksaan
    JOIN pasien p ON pm.idPasien = p.idPasien
    JOIN kamar k ON ri.idKamar = k.idKamar
    ORDER BY ri.tglMasuk DESC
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
  <div class="card-header"><div class="card-title"><?= $editInap ? "Update Tanggal Keluar ({$editInap['idPemeriksaan']})" : "Penempatan Pasien Rawat Inap" ?></div></div>
  <div class="info-note">Jika pemeriksaan, kamar, dan tanggal masuk sudah ada, sistem otomatis memperbarui tanggal keluar (tidak bentrok Duplicate Entry).</div>
  <form method="POST" style="margin-bottom: 16px;">
    <div class="form-grid-2">
      <div class="form-group">
        <label>Pemeriksaan</label>
        <select name="idPemeriksaan" required>
          <?php while ($pm = mysqli_fetch_assoc($listPeriksa)): ?>
            <option value="<?= aman($pm['idPemeriksaan']) ?>" <?= ($editInap['idPemeriksaan'] ?? '') == $pm['idPemeriksaan'] ? 'selected' : '' ?>>
              <?= aman($pm['idPemeriksaan'].' - '.$pm['namaPsn']) ?>
            </option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Kamar</label>
        <select name="idKamar" required>
          <?php while ($ks = mysqli_fetch_assoc($listKamar)): ?>
            <option value="<?= aman($ks['idKamar']) ?>" <?= ($editInap['idKamar'] ?? '') == $ks['idKamar'] ? 'selected' : '' ?>>
              <?= aman($ks['namaKamar'].' ('.$ks['kelas'].')') ?>
            </option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="form-group"><label>Tgl Masuk</label><input type="date" name="tglMasuk" value="<?= aman($editInap['tglMasuk'] ?? date('Y-m-d')) ?>" required></div>
      <div class="form-group"><label>Tgl Keluar (Opsional)</label><input type="date" name="tglKeluar" value="<?= aman($editInap['tglKeluar'] ?? '') ?>"></div>
    </div>
    <div style="margin-top: 12px;">
      <button type="submit" name="simpan_inap" class="btn btn-primary"><?= $editInap ? "Simpan Tgl Keluar" : "Catat Rawat Inap" ?></button>
      <?php if ($editInap): ?><a href="kamar.php" class="btn btn-secondary">Batal</a><?php endif; ?>
    </div>
  </form>
  <table>
    <thead><tr><th>ID Pemeriksaan</th><th>Pasien</th><th>Kamar</th><th>Kelas</th><th>Tgl Masuk</th><th>Tgl Keluar</th><th>Aksi</th></tr></thead>
    <tbody>
      <?php while ($r = mysqli_fetch_assoc($dataInap)): ?>
      <tr>
        <td><?= aman($r['idPemeriksaan']) ?></td>
        <td><?= aman($r['namaPsn']) ?></td>
        <td><?= aman($r['namaKamar']) ?></td>
        <td><?= aman($r['kelas']) ?></td>
        <td><?= aman($r['tglMasuk']) ?></td>
        <td><?= aman($r['tglKeluar'] ?? 'Masih dirawat') ?></td>
        <td>
          <a href="?edit_pmr=<?= aman($r['idPemeriksaan']) ?>&edit_kmr=<?= aman($r['idKamar']) ?>&edit_masuk=<?= aman($r['tglMasuk']) ?>" class="btn btn-warning btn-sm">Edit Tgl Keluar</a>
        </td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<?php include '../includes/admin_footer.php'; ?>
