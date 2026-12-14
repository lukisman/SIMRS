<?php
require_once '../config/database.php';
$judulHalaman = 'Riwayat Pembayaran';
$pesan = "";

// Hapus data pembayaran jika diperlukan admin
if (isset($_GET['hapus'])) {
    $idHapus = mysqli_real_escape_string($conn, $_GET['hapus']);
    mysqli_query($conn, "DELETE FROM pembayaran WHERE idBayar='$idHapus'");
    $pesan = "Data pembayaran berhasil dihapus.";
}

$dataBayar = mysqli_query($conn, "SELECT pb.*, p.namaPsn FROM pembayaran pb JOIN pasien p ON pb.idPasien=p.idPasien ORDER BY pb.tglBayar DESC, pb.idBayar DESC");

include '../includes/admin_header.php';
?>

<?php if ($pesan != ""): ?><div class="alert"><?= aman($pesan) ?></div><?php endif; ?>

<div class="card">
  <div class="card-header">
    <div class="card-title">Riwayat Pembayaran Pasien</div>
    <a href="../index.php?tab=bayar" class="btn btn-primary btn-sm">Buka Form Pembayaran Pasien &rarr;</a>
  </div>
  <div class="info-note">Sesuai ERD (Pasien melakukan Pembayaran), transaksi pembayaran diinput langsung oleh pasien melalui halaman depan. Admin memantau riwayat pembayaran di sini.</div>
  <table>
    <thead><tr><th>ID Bayar</th><th>Pasien</th><th>Tgl Bayar</th><th>Metode</th><th>Total</th><th>Aksi</th></tr></thead>
    <tbody>
      <?php while ($r = mysqli_fetch_assoc($dataBayar)): ?>
      <tr>
        <td><span class="badge"><?= aman($r['idBayar']) ?></span></td>
        <td><?= aman($r['namaPsn']) ?></td>
        <td><?= aman($r['tglBayar']) ?></td>
        <td><?= aman($r['metode']) ?></td>
        <td>Rp <?= number_format($r['total'], 0, ',', '.') ?></td>
        <td><a href="?hapus=<?= aman($r['idBayar']) ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus?')">Hapus</a></td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<?php include '../includes/admin_footer.php'; ?>
