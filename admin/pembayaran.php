<?php
require_once '../config/database.php';
$judulHalaman = 'Riwayat & Status Pembayaran';
$pesan = "";

// Ubah status pembayaran (Belum Lunas / Menunggu Verifikasi / Lunas)
if (isset($_GET['set_status'], $_GET['id'])) {
    $idBayar = mysqli_real_escape_string($conn, $_GET['id']);
    $allowed = array('Belum Lunas', 'Menunggu Verifikasi', 'Lunas');
    $statusBaru = $_GET['set_status'];
    if (in_array($statusBaru, $allowed)) {
        $statusAman = mysqli_real_escape_string($conn, $statusBaru);
        mysqli_query($conn, "UPDATE pembayaran SET status='$statusAman' WHERE idBayar='$idBayar'");
        $pesan = "Status pembayaran $idBayar diubah menjadi: $statusBaru.";
    }
}

// Hapus data pembayaran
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
  <div class="info-note">Transaksi pembayaran diinput langsung oleh pasien melalui halaman depan. Admin memverifikasi status pembayaran (Belum Lunas / Menunggu Verifikasi / Lunas) di sini.</div>
  <table>
    <thead><tr><th>ID Bayar</th><th>Pasien</th><th>Tgl Bayar</th><th>Metode</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
      <?php while ($r = mysqli_fetch_assoc($dataBayar)):
        $cls = 'badge-belum';
        if ($r['status'] == 'Lunas') $cls = 'badge-lunas';
        elseif ($r['status'] == 'Menunggu Verifikasi') $cls = 'badge-verif';
      ?>
      <tr>
        <td><span class="badge"><?= aman($r['idBayar']) ?></span></td>
        <td><?= aman($r['namaPsn']) ?></td>
        <td><?= aman($r['tglBayar']) ?></td>
        <td><?= aman($r['metode']) ?></td>
        <td>Rp <?= number_format($r['total'], 0, ',', '.') ?></td>
        <td><span class="badge <?= $cls ?>"><?= aman($r['status']) ?></span></td>
        <td style="white-space: nowrap;">
          <?php if ($r['status'] != 'Lunas'): ?>
            <a href="?id=<?= aman($r['idBayar']) ?>&set_status=Lunas" class="btn btn-success btn-sm">Lunas</a>
          <?php endif; ?>
          <?php if ($r['status'] != 'Menunggu Verifikasi'): ?>
            <a href="?id=<?= aman($r['idBayar']) ?>&set_status=Menunggu+Verifikasi" class="btn btn-warning btn-sm">Verifikasi</a>
          <?php endif; ?>
          <a href="?hapus=<?= aman($r['idBayar']) ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus?')">Hapus</a>
        </td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<?php include '../includes/admin_footer.php'; ?>
