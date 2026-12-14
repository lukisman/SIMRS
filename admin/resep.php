<?php
require_once '../config/database.php';
$judulHalaman = 'Resep Obat (Langsung dari Pemeriksaan)';
$pesan = "";

if (isset($_POST['simpan'])) {
    // 1. Sistem membuat ID Resep secara otomatis (awalan RSP)
    $idResep       = buatKode($conn, "resep", "idResep", "RSP");
    $idPemeriksaan = mysqli_real_escape_string($conn, $_POST['idPemeriksaan']);
    $idObat        = mysqli_real_escape_string($conn, $_POST['idObat']);
    $tglResep      = mysqli_real_escape_string($conn, $_POST['tglResep']);
    $dosis         = mysqli_real_escape_string($conn, $_POST['dosis']);
    $jumlah        = (int) $_POST['jumlah']; // Diubah ke bilangan bulat (integer)

    // 2. Simpan resep yang langsung terhubung ke tabel pemeriksaan
    mysqli_query($conn, "INSERT INTO resep (idResep, idPemeriksaan, tglResep, dosis, jumlah)
                         VALUES ('$idResep', '$idPemeriksaan', '$tglResep', '$dosis', $jumlah)");

    // 3. Simpan relasi obat yang dipilih ke tabel penghubung 'resep_obat'
    mysqli_query($conn, "INSERT INTO resep_obat (idResep, idObat, qty)
                         VALUES ('$idResep', '$idObat', $jumlah)");

    // 4. Kurangi stok obat secara otomatis (GREATEST mencegah stok jadi minus)
    mysqli_query($conn, "UPDATE obat SET stok = GREATEST(0, stok - $jumlah) WHERE idObat='$idObat'");

    $pesan = "Resep $idResep berhasil dibuat otomatis dari Pemeriksaan $idPemeriksaan.";
}

if (isset($_GET['hapus'])) {
    $idHapus = mysqli_real_escape_string($conn, $_GET['hapus']);
    mysqli_query($conn, "DELETE FROM resep WHERE idResep='$idHapus'");
    $pesan = "Resep berhasil dihapus.";
}

$listPeriksa = mysqli_query($conn, "SELECT pm.idPemeriksaan, p.namaPsn FROM pemeriksaan pm JOIN pasien p ON pm.idPasien=p.idPasien");
$listObat    = mysqli_query($conn, "SELECT idObat, namaObat, stok FROM obat");
$dataResep   = mysqli_query($conn, "
    SELECT r.*, p.namaPsn, o.namaObat
    FROM resep r
    JOIN pemeriksaan pm ON r.idPemeriksaan = pm.idPemeriksaan
    JOIN pasien p ON pm.idPasien = p.idPasien
    LEFT JOIN resep_obat ro ON r.idResep = ro.idResep
    LEFT JOIN obat o ON ro.idObat = o.idObat
    ORDER BY r.tglResep DESC, r.idResep DESC
");

include '../includes/admin_header.php';
?>

<?php if ($pesan != ""): ?><div class="alert"><?= aman($pesan) ?></div><?php endif; ?>

<div class="card">
  <div class="card-header"><div class="card-title">Terbitkan Resep dari Pemeriksaan</div></div>
  <div class="info-note">ID Resep dibuat otomatis (awalan RSP) dan stok obat berkurang otomatis saat disimpan.</div>
  <form method="POST">
    <div class="form-grid">
      <div class="form-group">
        <label>Pemeriksaan</label>
        <select name="idPemeriksaan" required>
          <?php while ($pm = mysqli_fetch_assoc($listPeriksa)): ?>
            <option value="<?= aman($pm['idPemeriksaan']) ?>"><?= aman($pm['idPemeriksaan'].' - '.$pm['namaPsn']) ?></option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Pilih Obat</label>
        <select name="idObat" required>
          <?php while ($o = mysqli_fetch_assoc($listObat)): ?>
            <option value="<?= aman($o['idObat']) ?>"><?= aman($o['namaObat'].' (Stok: '.$o['stok'].')') ?></option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="form-group"><label>Tanggal Resep</label><input type="date" name="tglResep" value="<?= date('Y-m-d') ?>" required></div>
      <div class="form-group" style="grid-column: span 2;"><label>Dosis / Aturan Pakai</label><input type="text" name="dosis" required placeholder="3 x 1 tablet sesudah makan"></div>
      <div class="form-group"><label>Jumlah</label><input type="number" name="jumlah" min="1" value="10" required></div>
    </div>
    <div style="margin-top: 12px;"><button type="submit" name="simpan" class="btn btn-primary">Terbitkan Resep</button></div>
  </form>
</div>

<div class="card">
  <div class="card-header"><div class="card-title">Daftar Resep</div></div>
  <table>
    <thead><tr><th>ID Resep</th><th>Pemeriksaan</th><th>Pasien</th><th>Obat</th><th>Dosis</th><th>Jumlah</th><th>Tgl Resep</th><th>Aksi</th></tr></thead>
    <tbody>
      <?php while ($r = mysqli_fetch_assoc($dataResep)): ?>
      <tr>
        <td><span class="badge"><?= aman($r['idResep']) ?></span></td>
        <td><?= aman($r['idPemeriksaan']) ?></td>
        <td><?= aman($r['namaPsn']) ?></td>
        <td><?= aman($r['namaObat'] ?? '-') ?></td>
        <td><?= aman($r['dosis']) ?></td>
        <td><?= aman($r['jumlah']) ?></td>
        <td><?= aman($r['tglResep']) ?></td>
        <td><a href="?hapus=<?= aman($r['idResep']) ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus?')">Hapus</a></td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<?php include '../includes/admin_footer.php'; ?>
