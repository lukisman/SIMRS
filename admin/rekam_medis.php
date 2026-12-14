<?php
require_once '../config/database.php';
$judulHalaman = 'Rekam Medis (1:1 dari Pemeriksaan)';
$pesan = "";

// Daftar pilihan tindakan medis yang ditampilkan di dropdown form
$daftarTindakan = array(
    "Pemeriksaan fisik & konsultasi dokter",
    "Pemberian obat & edukasi pola makan",
    "Pemeriksaan laboratorium / cek darah",
    "Pemeriksaan EKG & observasi",
    "Nebulisasi / terapi uap",
    "Perawatan luka & ganti perban",
    "Pembersihan kavitas & tambal sementara",
    "Observasi lanjutan & rujukan rawat inap"
);

// Proses simpan data rekam medis ketika tombol Simpan diklik
if (isset($_POST['simpan'])) {
    // Membuat kode rekam medis baru secara otomatis (RKM06, dst)
    $idRekam       = buatKode($conn, "rekam_medis", "idRekam", "RKM");

    // Mengambil data yang dikirim dari form HTML menggunakan $_POST
    $idPemeriksaan = mysqli_real_escape_string($conn, $_POST['idPemeriksaan']);
    $diagnosa      = mysqli_real_escape_string($conn, $_POST['diagnosa']);
    $tindakan      = mysqli_real_escape_string($conn, $_POST['tindakan']);

    // Jika pemeriksaan ini sudah punya rekam medis, data lama otomatis diperbarui
    // (ON DUPLICATE KEY UPDATE dipakai karena relasi Pemeriksaan -> Rekam_Medis adalah 1:1)
    $sql = "INSERT INTO rekam_medis (idRekam, idPemeriksaan, diagnosa, tindakan)
            VALUES ('$idRekam', '$idPemeriksaan', '$diagnosa', '$tindakan')
            ON DUPLICATE KEY UPDATE diagnosa='$diagnosa', tindakan='$tindakan'";
    mysqli_query($conn, $sql);
    $pesan = "Rekam medis untuk pemeriksaan $idPemeriksaan berhasil disimpan.";
}

// Proses hapus data rekam medis berdasarkan idRekam dari URL (?hapus=RKM01)
if (isset($_GET['hapus'])) {
    $idHapus = mysqli_real_escape_string($conn, $_GET['hapus']);
    mysqli_query($conn, "DELETE FROM rekam_medis WHERE idRekam='$idHapus'");
    $pesan = "Rekam medis berhasil dihapus.";
}

// Mengambil daftar pemeriksaan untuk dropdown pilihan
$listPeriksa = mysqli_query($conn, "SELECT pm.idPemeriksaan, p.namaPsn, pm.tanggal
                                    FROM pemeriksaan pm
                                    JOIN pasien p ON pm.idPasien = p.idPasien
                                    ORDER BY pm.tanggal DESC");

// Mengambil seluruh data rekam medis untuk ditampilkan di tabel
$dataRekam = mysqli_query($conn, "SELECT rm.*, pm.tanggal, p.namaPsn
                                  FROM rekam_medis rm
                                  JOIN pemeriksaan pm ON rm.idPemeriksaan = pm.idPemeriksaan
                                  JOIN pasien p ON pm.idPasien = p.idPasien
                                  ORDER BY rm.idRekam DESC");

include '../includes/admin_header.php';
?>

<?php if ($pesan != ""): ?><div class="alert"><?= aman($pesan) ?></div><?php endif; ?>

<div class="card">
  <div class="card-header"><div class="card-title">Input Rekam Medis</div></div>
  <form method="POST">
    <div class="form-grid-2">
      <div class="form-group">
        <label>Pilih Pemeriksaan</label>
        <select name="idPemeriksaan" required>
          <?php while ($pm = mysqli_fetch_assoc($listPeriksa)): ?>
            <option value="<?= aman($pm['idPemeriksaan']) ?>"><?= aman($pm['idPemeriksaan'].' - '.$pm['namaPsn'].' ('.$pm['tanggal'].')') ?></option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Diagnosa</label>
        <input type="text" name="diagnosa" required placeholder="Contoh: ISPA ringan">
      </div>
      <div class="form-group" style="grid-column: span 2;">
        <label>Tindakan Medis</label>
        <select name="tindakan" required>
          <option value="">-- Pilih Tindakan Medis --</option>
          <?php
          // Menampilkan setiap item dari array $daftarTindakan menjadi opsi dropdown
          foreach ($daftarTindakan as $item):
          ?>
            <option value="<?= aman($item) ?>"><?= aman($item) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div style="margin-top: 12px;"><button type="submit" name="simpan" class="btn btn-primary">Simpan Rekam Medis</button></div>
  </form>
</div>

<div class="card">
  <div class="card-header"><div class="card-title">Daftar Rekam Medis</div></div>
  <table>
    <thead><tr><th>ID Rekam</th><th>ID Pemeriksaan</th><th>Pasien</th><th>Diagnosa</th><th>Tindakan</th><th>Aksi</th></tr></thead>
    <tbody>
      <?php while ($r = mysqli_fetch_assoc($dataRekam)): ?>
      <tr>
        <td><span class="badge"><?= aman($r['idRekam']) ?></span></td>
        <td><?= aman($r['idPemeriksaan']) ?></td>
        <td><?= aman($r['namaPsn']) ?></td>
        <td><?= aman($r['diagnosa']) ?></td>
        <td><?= aman($r['tindakan']) ?></td>
        <td><a href="?hapus=<?= aman($r['idRekam']) ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus?')">Hapus</a></td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<?php include '../includes/admin_footer.php'; ?>
