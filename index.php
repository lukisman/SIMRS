<?php
// Memanggil file koneksi database dan fungsi buatKode()
require_once 'config/database.php';

// Menentukan tab aktif dari URL (?tab=home, baru, lama, atau bayar)
// Default-nya adalah 'home' agar pengunjung melihat beranda terlebih dahulu
$tab = isset($_GET['tab']) ? $_GET['tab'] : 'home';

// Variabel untuk menyimpan bukti pendaftaran atau kuitansi pembayaran
$bukti = NULL;
$buktiBayar = NULL;

// =========================================================================
// PROSES PHP 1: JIKA PASIEN BARU MENGIRIM FORM PENDAFTARAN
// =========================================================================
if (isset($_POST['daftar_baru'])) {
    $idPasien      = buatKode($conn, "pasien", "idPasien", "PSN");
    $idPendaftaran = buatKode($conn, "pendaftaran", "idPendaftaran", "PDF");

    $namaPsn      = mysqli_real_escape_string($conn, $_POST['namaPsn']);
    $tglLahir     = mysqli_real_escape_string($conn, $_POST['tglLahir']);
    $jenisKelamin = mysqli_real_escape_string($conn, $_POST['jenisKelamin']);
    $golDarah     = mysqli_real_escape_string($conn, $_POST['golDarah']);
    $noTelp       = mysqli_real_escape_string($conn, $_POST['noTelp']);
    $alamat       = mysqli_real_escape_string($conn, $_POST['alamat']);
    $idDokter     = mysqli_real_escape_string($conn, $_POST['idDokter']);
    $jadwalDokter = mysqli_real_escape_string($conn, $_POST['jadwalDokter']);
    $keluhan      = mysqli_real_escape_string($conn, $_POST['keluhan']);

    $sqlPasien = "INSERT INTO pasien (idPasien, namaPsn, tglLahir, jenisKelamin, alamat, noTelp, golDarah)
                  VALUES ('$idPasien', '$namaPsn', '$tglLahir', '$jenisKelamin', '$alamat', '$noTelp', '$golDarah')";
    mysqli_query($conn, $sqlPasien);

    $sqlDaftar = "INSERT INTO pendaftaran (idPendaftaran, idPasien, idDokter, jadwalDokter, keluhan)
                  VALUES ('$idPendaftaran', '$idPasien', '$idDokter', '$jadwalDokter', '$keluhan')";
    mysqli_query($conn, $sqlDaftar);

    $bukti = array(
        'idPendaftaran' => $idPendaftaran,
        'idPasien'      => $idPasien,
        'namaPsn'       => $namaPsn,
        'jadwalDokter'  => $jadwalDokter,
        'keluhan'       => $keluhan
    );
    $tab = 'baru';
}

// =========================================================================
// PROSES PHP 2: JIKA PASIEN LAMA MENGIRIM FORM PENDAFTARAN
// =========================================================================
if (isset($_POST['daftar_lama'])) {
    $idPendaftaran = buatKode($conn, "pendaftaran", "idPendaftaran", "PDF");

    $idPasien     = mysqli_real_escape_string($conn, $_POST['idPasien']);
    $idDokter     = mysqli_real_escape_string($conn, $_POST['idDokter']);
    $jadwalDokter = mysqli_real_escape_string($conn, $_POST['jadwalDokter']);
    $keluhan      = mysqli_real_escape_string($conn, $_POST['keluhan']);

    $sqlDaftar = "INSERT INTO pendaftaran (idPendaftaran, idPasien, idDokter, jadwalDokter, keluhan)
                  VALUES ('$idPendaftaran', '$idPasien', '$idDokter', '$jadwalDokter', '$keluhan')";
    mysqli_query($conn, $sqlDaftar);

    $qNama = mysqli_query($conn, "SELECT namaPsn FROM pasien WHERE idPasien = '$idPasien'");
    $dNama = mysqli_fetch_assoc($qNama);

    $bukti = array(
        'idPendaftaran' => $idPendaftaran,
        'idPasien'      => $idPasien,
        'namaPsn'       => $dNama['namaPsn'],
        'jadwalDokter'  => $jadwalDokter,
        'keluhan'       => $keluhan
    );
    $tab = 'lama';
}

// =========================================================================
// PROSES PHP 3: JIKA PASIEN MELAKUKAN PEMBAYARAN (SESUAI ERD)
// =========================================================================
if (isset($_POST['bayar_pasien'])) {
    $idBayar  = buatKode($conn, "pembayaran", "idBayar", "BYR");
    $idPasien = mysqli_real_escape_string($conn, $_POST['idPasien']);
    $tglBayar = mysqli_real_escape_string($conn, $_POST['tglBayar']);
    $metode   = mysqli_real_escape_string($conn, $_POST['metode']);
    $total    = (float) $_POST['total'];

    mysqli_query($conn, "INSERT INTO pembayaran (idBayar, idPasien, tglBayar, metode, total)
                         VALUES ('$idBayar', '$idPasien', '$tglBayar', '$metode', $total)");

    $qNama = mysqli_query($conn, "SELECT namaPsn FROM pasien WHERE idPasien = '$idPasien'");
    $dNama = mysqli_fetch_assoc($qNama);

    $buktiBayar = array(
        'idBayar'  => $idBayar,
        'namaPsn'  => $dNama['namaPsn'],
        'tglBayar' => $tglBayar,
        'metode'   => $metode,
        'total'    => $total
    );
    $tab = 'bayar';
}

// Mengambil daftar dokter lengkap dengan jadwal & poliklinik
$qDokter = mysqli_query($conn, "
    SELECT d.idDokter, d.namaDokter, d.spesialisasi, d.jadwalDokter, p.namaPoli, p.noRuangan
    FROM dokter d
    JOIN poliklinik p ON d.idPoli = p.idPoli
    ORDER BY d.idDokter ASC
");
$listDokter = array();
while ($row = mysqli_fetch_assoc($qDokter)) {
    $listDokter[] = $row;
}

// Statistik ringkas untuk halaman Home
$jmlDokter = count($listDokter);
$jmlPoli   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS jml FROM poliklinik"))['jml'];
$jmlPasien = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS jml FROM pasien"))['jml'];

// Mengambil daftar pasien untuk dropdown pasien lama & pembayaran
$qPasien = mysqli_query($conn, "SELECT idPasien, namaPsn FROM pasien ORDER BY namaPsn ASC");
$listPasien = array();
while ($row = mysqli_fetch_assoc($qPasien)) {
    $listPasien[] = $row;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>SIMRS Lukman - Layanan Pasien</title>
  <link rel="stylesheet" href="assets/css/style.css?v=2">
</head>
<body>

  <nav class="public-nav">
    <div class="brand">SIMRS <span>Lukman</span></div>
    <div style="display: flex; gap: 10px; align-items: center;">
      <a href="index.php?tab=home" style="color: #e2e8f0; text-decoration: none; font-size: 13.5px; font-weight: <?= $tab == 'home' ? '700' : '400' ?>;">Beranda</a>
      <a href="index.php?tab=baru" style="color: #e2e8f0; text-decoration: none; font-size: 13.5px; font-weight: <?= ($tab == 'baru' || $tab == 'lama') ? '700' : '400' ?>;">Pendaftaran</a>
      <a href="index.php?tab=bayar" style="color: #e2e8f0; text-decoration: none; font-size: 13.5px; font-weight: <?= $tab == 'bayar' ? '700' : '400' ?>;">Pembayaran</a>
      <a href="admin/index.php" class="btn btn-primary btn-sm">Masuk Halaman Admin &rarr;</a>
    </div>
  </nav>

  <div class="public-wrap">
    <div class="hero-box">
      <h1>Selamat Datang di SIMRS Lukman</h1>
      <p>Portal layanan pasien untuk melihat jadwal praktek dokter, melakukan pendaftaran berobat, dan menyelesaikan pembayaran secara online tanpa login.</p>
    </div>

    <?php if ($bukti != NULL): ?>
      <div class="ticket-box">
        <h3>Pendaftaran Berhasil!</h3>
        <p>No. Pendaftaran (Otomatis): <strong><?= aman($bukti['idPendaftaran']) ?></strong></p>
        <p>ID Pasien (Otomatis): <strong><?= aman($bukti['idPasien']) ?></strong></p>
        <p>Nama Pasien: <strong><?= aman($bukti['namaPsn']) ?></strong></p>
        <p>Jadwal Dokter: <strong><?= aman($bukti['jadwalDokter']) ?></strong></p>
        <p>Keluhan: <strong><?= aman($bukti['keluhan']) ?></strong></p>
      </div>
    <?php endif; ?>

    <?php if ($buktiBayar != NULL): ?>
      <div class="ticket-box">
        <h3>Pembayaran Berhasil!</h3>
        <p>ID Pembayaran (Otomatis): <strong><?= aman($buktiBayar['idBayar']) ?></strong></p>
        <p>Nama Pasien: <strong><?= aman($buktiBayar['namaPsn']) ?></strong></p>
        <p>Tanggal Bayar: <strong><?= aman($buktiBayar['tglBayar']) ?></strong></p>
        <p>Metode: <strong><?= aman($buktiBayar['metode']) ?></strong></p>
        <p>Total Dibayar: <strong>Rp <?= number_format($buktiBayar['total'], 0, ',', '.') ?></strong></p>
      </div>
    <?php endif; ?>

    <!-- Pilihan Tab Navigasi Halaman Depan -->
    <div class="tabs">
      <a href="index.php?tab=home" class="tab-btn <?= $tab == 'home' ? 'active' : '' ?>">Home</a>
      <a href="index.php?tab=baru" class="tab-btn <?= $tab == 'baru' ? 'active' : '' ?>">Pasien Baru</a>
      <a href="index.php?tab=lama" class="tab-btn <?= $tab == 'lama' ? 'active' : '' ?>">Pasien Lama</a>
      <a href="index.php?tab=bayar" class="tab-btn <?= $tab == 'bayar' ? 'active' : '' ?>">Pembayaran Pasien</a>
    </div>

    <?php if ($tab == 'home'): ?>
      <!-- TAMPILAN HOME / BERANDA -->
      <div class="form-grid" style="margin-bottom: 18px;">
        <div class="kpi-card">
          <div class="kpi-title">Dokter Praktek</div>
          <div class="kpi-value"><?= $jmlDokter ?></div>
          <div class="kpi-sub">Jadwal tersedia tiap minggu</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-title">Poliklinik Aktif</div>
          <div class="kpi-value"><?= $jmlPoli ?></div>
          <div class="kpi-sub">Siap melayani pasien</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-title">Pasien Terdaftar</div>
          <div class="kpi-value"><?= $jmlPasien ?></div>
          <div class="kpi-sub">Data terkelola terpusat</div>
        </div>
      </div>

      <div class="card">
        <div class="card-header">
          <div class="card-title">Layanan Cepat Pasien</div>
        </div>
        <div class="form-grid-2">
          <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px;">
            <div style="font-weight: 700; margin-bottom: 4px; color: #0f172a;">Pendaftaran Berobat</div>
            <p style="font-size: 13px; color: #475569; margin-bottom: 10px;">Daftar sebagai pasien baru atau pasien lama dan pilih dokter sesuai jadwal praktek.</p>
            <a href="index.php?tab=baru" class="btn btn-primary btn-sm">Daftar Pasien Baru</a>
            <a href="index.php?tab=lama" class="btn btn-secondary btn-sm">Pasien Lama</a>
          </div>
          <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px;">
            <div style="font-weight: 700; margin-bottom: 4px; color: #0f172a;">Pembayaran Pasien</div>
            <p style="font-size: 13px; color: #475569; margin-bottom: 10px;">Lakukan pembayaran layanan melalui Tunai, QRIS, Transfer Bank, atau BPJS.</p>
            <a href="index.php?tab=bayar" class="btn btn-success btn-sm">Bayar Sekarang</a>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><div class="card-title">Jadwal Praktek Dokter</div></div>
        <table>
          <thead><tr><th>Dokter</th><th>Spesialisasi</th><th>Poliklinik</th><th>Ruangan</th><th>Jadwal Praktek</th></tr></thead>
          <tbody>
            <?php foreach ($listDokter as $d): ?>
            <tr>
              <td><?= aman($d['namaDokter']) ?></td>
              <td><?= aman($d['spesialisasi']) ?></td>
              <td><?= aman($d['namaPoli']) ?></td>
              <td><?= aman($d['noRuangan']) ?></td>
              <td><span class="badge"><?= aman($d['jadwalDokter']) ?></span></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

    <?php elseif ($tab == 'baru'): ?>
      <div class="card">
        <div class="card-header"><div class="card-title">Form Pendaftaran Pasien Baru</div></div>
        <div class="info-note">ID Pasien dan ID Pendaftaran dibuat otomatis oleh sistem PHP. Memilih dokter akan mengisi jadwal praktek secara otomatis.</div>
        <form method="POST">
          <div class="form-grid">
            <div class="form-group">
              <label>Nama Lengkap</label>
              <input type="text" name="namaPsn" required placeholder="Contoh: Raka Pratama">
            </div>
            <div class="form-group">
              <label>Tanggal Lahir</label>
              <input type="date" name="tglLahir" required>
            </div>
            <div class="form-group">
              <label>Jenis Kelamin</label>
              <select name="jenisKelamin" required>
                <option value="Laki-laki">Laki-laki</option>
                <option value="Perempuan">Perempuan</option>
              </select>
            </div>
            <div class="form-group">
              <label>Golongan Darah</label>
              <select name="golDarah" required>
                <option value="A">A</option>
                <option value="B">B</option>
                <option value="AB">AB</option>
                <option value="O">O</option>
              </select>
            </div>
            <div class="form-group">
              <label>No. Telepon</label>
              <input type="text" name="noTelp" required placeholder="08xxxxxxxxxx">
            </div>
            <div class="form-group">
              <label>Pilih Dokter</label>
              <select name="idDokter" id="dokterBaru" required onchange="isiJadwal('dokterBaru', 'jadwalBaru')">
                <?php foreach ($listDokter as $d): ?>
                  <option value="<?= aman($d['idDokter']) ?>" data-jadwal="<?= aman($d['jadwalDokter']) ?>">
                    <?= aman($d['namaDokter']) ?> (<?= aman($d['spesialisasi']) ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label>Jadwal Dokter</label>
              <input type="text" name="jadwalDokter" id="jadwalBaru" required value="<?= aman($listDokter[0]['jadwalDokter'] ?? '') ?>">
            </div>
            <div class="form-group" style="grid-column: span 2;">
              <label>Alamat Lengkap</label>
              <input type="text" name="alamat" required placeholder="Jl. ...">
            </div>
            <div class="form-group" style="grid-column: span 3;">
              <label>Keluhan Awal</label>
              <input type="text" name="keluhan" required placeholder="Tuliskan keluhan Anda...">
            </div>
          </div>
          <div style="margin-top: 14px;">
            <button type="submit" name="daftar_baru" class="btn btn-success">Daftar Sekarang</button>
          </div>
        </form>
      </div>

    <?php elseif ($tab == 'lama'): ?>
      <div class="card">
        <div class="card-header"><div class="card-title">Form Pendaftaran Pasien Lama</div></div>
        <div class="info-note">Pilih nama Anda dari daftar pasien. Nomor Pendaftaran dibuat otomatis dan jadwal mengikuti dokter yang dipilih.</div>
        <form method="POST">
          <div class="form-grid-2">
            <div class="form-group">
              <label>Pilih Nama Pasien</label>
              <select name="idPasien" required>
                <?php foreach ($listPasien as $p): ?>
                  <option value="<?= aman($p['idPasien']) ?>">
                    <?= aman($p['idPasien']) ?> - <?= aman($p['namaPsn']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label>Pilih Dokter</label>
              <select name="idDokter" id="dokterLama" required onchange="isiJadwal('dokterLama', 'jadwalLama')">
                <?php foreach ($listDokter as $d): ?>
                  <option value="<?= aman($d['idDokter']) ?>" data-jadwal="<?= aman($d['jadwalDokter']) ?>">
                    <?= aman($d['namaDokter']) ?> (<?= aman($d['spesialisasi']) ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label>Jadwal Dokter</label>
              <input type="text" name="jadwalDokter" id="jadwalLama" required value="<?= aman($listDokter[0]['jadwalDokter'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label>Keluhan Awal</label>
              <input type="text" name="keluhan" required placeholder="Tuliskan keluhan Anda...">
            </div>
          </div>
          <div style="margin-top: 14px;">
            <button type="submit" name="daftar_lama" class="btn btn-success">Kirim Pendaftaran</button>
          </div>
        </form>
      </div>

    <?php elseif ($tab == 'bayar'): ?>
      <div class="card">
        <div class="card-header"><div class="card-title">Form Pembayaran Pasien</div></div>
        <div class="info-note">ID Pembayaran dibuat otomatis oleh sistem (awalan BYR). Pilih nama pasien, metode pembayaran, dan nominal yang dibayarkan.</div>
        <form method="POST">
          <div class="form-grid-2">
            <div class="form-group">
              <label>Pilih Nama Pasien</label>
              <select name="idPasien" required>
                <?php foreach ($listPasien as $p): ?>
                  <option value="<?= aman($p['idPasien']) ?>">
                    <?= aman($p['idPasien']) ?> - <?= aman($p['namaPsn']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label>Tanggal Bayar</label>
              <input type="date" name="tglBayar" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="form-group">
              <label>Metode Pembayaran</label>
              <select name="metode" required>
                <option value="Tunai">Tunai</option>
                <option value="QRIS">QRIS</option>
                <option value="Transfer Bank">Transfer Bank</option>
                <option value="BPJS">BPJS</option>
              </select>
            </div>
            <div class="form-group">
              <label>Total Bayar (Rp)</label>
              <input type="number" name="total" required placeholder="Contoh: 150000" min="1">
            </div>
          </div>
          <div style="margin-top: 14px;">
            <button type="submit" name="bayar_pasien" class="btn btn-success">Konfirmasi Pembayaran</button>
          </div>
        </form>
      </div>
    <?php endif; ?>
  </div>

  <script>
  function isiJadwal(selectId, inputId) {
    var sel = document.getElementById(selectId);
    var opt = sel.options[sel.selectedIndex];
    if (opt && opt.dataset.jadwal) {
      document.getElementById(inputId).value = opt.dataset.jadwal;
    }
  }
  </script>
</body>
</html>
