<?php
require_once 'config/database.php';

$tab = isset($_GET['tab']) ? $_GET['tab'] : 'home';
$bukti = NULL;
$buktiBayar = NULL;

// Fungsi sederhana menghitung rincian tagihan pasien dari database
function hitungTagihanPasien($conn, $idPasien) {
    $idAman = mysqli_real_escape_string($conn, $idPasien);

    // 1. Jasa pemeriksaan dokter (Rp 100.000 per pemeriksaan)
    $qPeriksa = mysqli_query($conn, "SELECT COUNT(*) AS jml FROM pemeriksaan WHERE idPasien = '$idAman'");
    $jmlPeriksa = (int) mysqli_fetch_assoc($qPeriksa)['jml'];
    $biayaPeriksa = $jmlPeriksa * 100000;

    // 2. Biaya obat dari resep_obat -> obat
    $qObat = mysqli_query($conn, "
        SELECT COALESCE(SUM(ro.qty * o.harga), 0) AS total_obat
        FROM pemeriksaan pm
        JOIN resep r ON r.idPemeriksaan = pm.idPemeriksaan
        JOIN resep_obat ro ON ro.idResep = r.idResep
        JOIN obat o ON o.idObat = ro.idObat
        WHERE pm.idPasien = '$idAman'
    ");
    $biayaObat = (float) mysqli_fetch_assoc($qObat)['total_obat'];

    // 3. Biaya kamar rawat inap (minimal 1 malam)
    $qKamar = mysqli_query($conn, "
        SELECT COALESCE(SUM(GREATEST(1, DATEDIFF(COALESCE(ri.tglKeluar, CURDATE()), ri.tglMasuk)) * k.tarif), 0) AS total_kamar
        FROM pemeriksaan pm
        JOIN rawat_inap ri ON ri.idPemeriksaan = pm.idPemeriksaan
        JOIN kamar k ON k.idKamar = ri.idKamar
        WHERE pm.idPasien = '$idAman'
    ");
    $biayaKamar = (float) mysqli_fetch_assoc($qKamar)['total_kamar'];

    // Jika pasien belum punya transaksi pemeriksaan/obat/kamar, cek total terakhir di tabel pembayaran
    $total = $biayaPeriksa + $biayaObat + $biayaKamar;
    $sumber = 'otomatis';
    if ($total <= 0) {
        $qPrev = mysqli_query($conn, "SELECT total FROM pembayaran WHERE idPasien='$idAman' ORDER BY tglBayar DESC LIMIT 1");
        if ($rowPrev = mysqli_fetch_assoc($qPrev)) {
            $total = (float) $rowPrev['total'];
            $sumber = 'riwayat';
        }
    }

    return array(
        'periksa' => $biayaPeriksa,
        'obat'    => $biayaObat,
        'kamar'   => $biayaKamar,
        'total'   => $total,
        'sumber'  => $sumber
    );
}

// PROSES 1: Pendaftaran Pasien Baru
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

    mysqli_query($conn, "INSERT INTO pasien (idPasien, namaPsn, tglLahir, jenisKelamin, alamat, noTelp, golDarah)
                         VALUES ('$idPasien', '$namaPsn', '$tglLahir', '$jenisKelamin', '$alamat', '$noTelp', '$golDarah')");
    mysqli_query($conn, "INSERT INTO pendaftaran (idPendaftaran, idPasien, idDokter, jadwalDokter, keluhan)
                         VALUES ('$idPendaftaran', '$idPasien', '$idDokter', '$jadwalDokter', '$keluhan')");

    $bukti = array(
        'idPendaftaran' => $idPendaftaran,
        'idPasien'      => $idPasien,
        'namaPsn'       => $namaPsn,
        'jadwalDokter'  => $jadwalDokter,
        'keluhan'       => $keluhan
    );
    $tab = 'baru';
}

// PROSES 2: Pendaftaran Pasien Lama
if (isset($_POST['daftar_lama'])) {
    $idPendaftaran = buatKode($conn, "pendaftaran", "idPendaftaran", "PDF");
    $idPasien      = mysqli_real_escape_string($conn, $_POST['idPasien']);
    $idDokter      = mysqli_real_escape_string($conn, $_POST['idDokter']);
    $jadwalDokter  = mysqli_real_escape_string($conn, $_POST['jadwalDokter']);
    $keluhan       = mysqli_real_escape_string($conn, $_POST['keluhan']);

    mysqli_query($conn, "INSERT INTO pendaftaran (idPendaftaran, idPasien, idDokter, jadwalDokter, keluhan)
                         VALUES ('$idPendaftaran', '$idPasien', '$idDokter', '$jadwalDokter', '$keluhan')");

    $dNama = mysqli_fetch_assoc(mysqli_query($conn, "SELECT namaPsn FROM pasien WHERE idPasien = '$idPasien'"));
    $bukti = array(
        'idPendaftaran' => $idPendaftaran,
        'idPasien'      => $idPasien,
        'namaPsn'       => $dNama['namaPsn'],
        'jadwalDokter'  => $jadwalDokter,
        'keluhan'       => $keluhan
    );
    $tab = 'lama';
}

// PROSES 3: Pembayaran Pasien (Total dihitung otomatis dari DB + Status otomatis)
if (isset($_POST['bayar_pasien'])) {
    $idBayar  = buatKode($conn, "pembayaran", "idBayar", "BYR");
    $idPasien = mysqli_real_escape_string($conn, $_POST['idPasien']);
    $tglBayar = mysqli_real_escape_string($conn, $_POST['tglBayar']);
    $metode   = mysqli_real_escape_string($conn, $_POST['metode']);

    $tagihan  = hitungTagihanPasien($conn, $idPasien);
    $total    = $tagihan['total'] > 0 ? $tagihan['total'] : (float) $_POST['total'];

    // QRIS dan Transfer Bank menunggu verifikasi admin; Tunai/BPJS langsung Lunas
    $status = ($metode == 'QRIS' || $metode == 'Transfer Bank') ? 'Menunggu Verifikasi' : 'Lunas';

    mysqli_query($conn, "INSERT INTO pembayaran (idBayar, idPasien, tglBayar, metode, total, status)
                         VALUES ('$idBayar', '$idPasien', '$tglBayar', '$metode', $total, '$status')");

    $dNama = mysqli_fetch_assoc(mysqli_query($conn, "SELECT namaPsn FROM pasien WHERE idPasien = '$idPasien'"));
    $buktiBayar = array(
        'idBayar'  => $idBayar,
        'namaPsn'  => $dNama['namaPsn'],
        'tglBayar' => $tglBayar,
        'metode'   => $metode,
        'total'    => $total,
        'status'   => $status
    );
    $tab = 'bayar';
}

// Daftar dokter + jadwal + poliklinik
$qDokter = mysqli_query($conn, "
    SELECT d.idDokter, d.namaDokter, d.spesialisasi, d.jadwalDokter, p.namaPoli, p.noRuangan
    FROM dokter d JOIN poliklinik p ON d.idPoli = p.idPoli ORDER BY d.idDokter ASC
");
$listDokter = array();
while ($row = mysqli_fetch_assoc($qDokter)) $listDokter[] = $row;

$jmlDokter = count($listDokter);
$jmlPoli   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS jml FROM poliklinik"))['jml'];
$jmlPasien = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS jml FROM pasien"))['jml'];

// Daftar pasien & peta tagihan otomatis untuk halaman pembayaran
$qPasien = mysqli_query($conn, "SELECT idPasien, namaPsn FROM pasien ORDER BY idPasien ASC");
$listPasien = array();
$petaTagihan = array();
while ($row = mysqli_fetch_assoc($qPasien)) {
    $listPasien[] = $row;
    $petaTagihan[$row['idPasien']] = hitungTagihanPasien($conn, $row['idPasien']);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>SIMRS Lukman - Layanan Pasien</title>
  <link rel="stylesheet" href="assets/css/style.css?v=3">
</head>
<body>

  <nav class="public-nav">
    <div class="brand">SIMRS <span>Lukman</span></div>
    <div style="display: flex; flex-wrap: wrap; gap: 12px; align-items: center;">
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
        <h3>Pembayaran Berhasil Dicatat!</h3>
        <p>ID Pembayaran (Otomatis): <strong><?= aman($buktiBayar['idBayar']) ?></strong></p>
        <p>Nama Pasien: <strong><?= aman($buktiBayar['namaPsn']) ?></strong></p>
        <p>Tanggal Bayar: <strong><?= aman($buktiBayar['tglBayar']) ?></strong></p>
        <p>Metode: <strong><?= aman($buktiBayar['metode']) ?></strong></p>
        <p>Total: <strong>Rp <?= number_format($buktiBayar['total'], 0, ',', '.') ?></strong></p>
        <p>Status: <strong><?= aman($buktiBayar['status']) ?></strong></p>
      </div>
    <?php endif; ?>

    <div class="tabs" style="flex-wrap: wrap;">
      <a href="index.php?tab=home" class="tab-btn <?= $tab == 'home' ? 'active' : '' ?>">Home</a>
      <a href="index.php?tab=baru" class="tab-btn <?= $tab == 'baru' ? 'active' : '' ?>">Pasien Baru</a>
      <a href="index.php?tab=lama" class="tab-btn <?= $tab == 'lama' ? 'active' : '' ?>">Pasien Lama</a>
      <a href="index.php?tab=bayar" class="tab-btn <?= $tab == 'bayar' ? 'active' : '' ?>">Pembayaran Pasien</a>
    </div>

    <?php if ($tab == 'home'): ?>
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
        <div class="card-header"><div class="card-title">Layanan Cepat Pasien</div></div>
        <div class="form-grid-2">
          <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px;">
            <div style="font-weight: 700; margin-bottom: 4px; color: #0f172a;">Pendaftaran Berobat</div>
            <p style="font-size: 13px; color: #475569; margin-bottom: 10px;">Daftar sebagai pasien baru atau pasien lama dan pilih dokter sesuai jadwal praktek.</p>
            <a href="index.php?tab=baru" class="btn btn-primary btn-sm">Daftar Pasien Baru</a>
            <a href="index.php?tab=lama" class="btn btn-secondary btn-sm">Pasien Lama</a>
          </div>
          <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px;">
            <div style="font-weight: 700; margin-bottom: 4px; color: #0f172a;">Pembayaran Pasien</div>
            <p style="font-size: 13px; color: #475569; margin-bottom: 10px;">Cek tagihan otomatis dan bayar via Tunai, QRIS, Transfer Bank BJB, atau BPJS.</p>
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
            <div class="form-group"><label>Nama Lengkap</label><input type="text" name="namaPsn" required placeholder="Contoh: Raka Pratama"></div>
            <div class="form-group"><label>Tanggal Lahir</label><input type="date" name="tglLahir" required></div>
            <div class="form-group">
              <label>Jenis Kelamin</label>
              <select name="jenisKelamin" required><option value="Laki-laki">Laki-laki</option><option value="Perempuan">Perempuan</option></select>
            </div>
            <div class="form-group">
              <label>Golongan Darah</label>
              <select name="golDarah" required><option value="A">A</option><option value="B">B</option><option value="AB">AB</option><option value="O">O</option></select>
            </div>
            <div class="form-group"><label>No. Telepon</label><input type="text" name="noTelp" required placeholder="08xxxxxxxxxx"></div>
            <div class="form-group">
              <label>Pilih Dokter</label>
              <select name="idDokter" id="dokterBaru" required onchange="isiJadwal('dokterBaru', 'jadwalBaru')">
                <?php foreach ($listDokter as $d): ?>
                  <option value="<?= aman($d['idDokter']) ?>" data-jadwal="<?= aman($d['jadwalDokter']) ?>"><?= aman($d['namaDokter']) ?> (<?= aman($d['spesialisasi']) ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group"><label>Jadwal Dokter</label><input type="text" name="jadwalDokter" id="jadwalBaru" required value="<?= aman($listDokter[0]['jadwalDokter'] ?? '') ?>"></div>
            <div class="form-group" style="grid-column: span 2;"><label>Alamat Lengkap</label><input type="text" name="alamat" required placeholder="Jl. ..."></div>
            <div class="form-group" style="grid-column: span 3;"><label>Keluhan Awal</label><input type="text" name="keluhan" required placeholder="Tuliskan keluhan Anda..."></div>
          </div>
          <div style="margin-top: 14px;"><button type="submit" name="daftar_baru" class="btn btn-success">Daftar Sekarang</button></div>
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
                  <option value="<?= aman($p['idPasien']) ?>"><?= aman($p['idPasien']) ?> - <?= aman($p['namaPsn']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label>Pilih Dokter</label>
              <select name="idDokter" id="dokterLama" required onchange="isiJadwal('dokterLama', 'jadwalLama')">
                <?php foreach ($listDokter as $d): ?>
                  <option value="<?= aman($d['idDokter']) ?>" data-jadwal="<?= aman($d['jadwalDokter']) ?>"><?= aman($d['namaDokter']) ?> (<?= aman($d['spesialisasi']) ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group"><label>Jadwal Dokter</label><input type="text" name="jadwalDokter" id="jadwalLama" required value="<?= aman($listDokter[0]['jadwalDokter'] ?? '') ?>"></div>
            <div class="form-group"><label>Keluhan Awal</label><input type="text" name="keluhan" required placeholder="Tuliskan keluhan Anda..."></div>
          </div>
          <div style="margin-top: 14px;"><button type="submit" name="daftar_lama" class="btn btn-success">Kirim Pendaftaran</button></div>
        </form>
      </div>

    <?php elseif ($tab == 'bayar'): ?>
      <div class="card">
        <div class="card-header"><div class="card-title">Form Pembayaran Pasien</div></div>
        <div class="info-note">Total tagihan diambil otomatis dari database (jasa pemeriksaan, resep obat, dan kamar rawat inap). ID Bayar dibuat otomatis (awalan BYR).</div>
        <form method="POST">
          <div class="bill-summary" id="rincianTagihan">
            <strong>Rincian Tagihan Otomatis:</strong>
            <div style="margin-top: 4px;" id="isiRincian">Pilih pasien untuk melihat rincian biaya.</div>
          </div>
          <div class="form-grid-2">
            <div class="form-group">
              <label>Pilih Nama Pasien</label>
              <select name="idPasien" id="pilihPasienBayar" required onchange="updateTagihan()">
                <?php foreach ($listPasien as $p): ?>
                  <option value="<?= aman($p['idPasien']) ?>"><?= aman($p['idPasien']) ?> - <?= aman($p['namaPsn']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group"><label>Tanggal Bayar</label><input type="date" name="tglBayar" value="<?= date('Y-m-d') ?>" required></div>
            <div class="form-group">
              <label>Metode Pembayaran</label>
              <select name="metode" id="metodeBayar" required onchange="updateInstruksiBayar()">
                <option value="Tunai">Tunai</option>
                <option value="QRIS">QRIS</option>
                <option value="Transfer Bank">Transfer Bank (BJB)</option>
                <option value="BPJS">BPJS</option>
              </select>
            </div>
            <div class="form-group">
              <label>Total Bayar (Rp) — Otomatis</label>
              <input type="number" name="total" id="totalBayarInput" readonly required style="background: #f1f5f9; font-weight: 700;">
            </div>
          </div>

          <div class="pay-detail-box" id="infoTunai">
            <strong>Pembayaran Tunai:</strong> Silakan lakukan pembayaran langsung di loket kasir rumah sakit dengan menunjukkan ID Pembayaran. Status otomatis: <strong>Lunas</strong> setelah diterima.
          </div>

          <div class="pay-detail-box" id="infoQRIS" style="display: none; text-align: center;">
            <strong style="display: block; margin-bottom: 8px;">Scan QRIS Pembayaran RS Lukman</strong>
            <img src="assets/img/qris_lukman.png" alt="QRIS 085774428474" style="max-width: 220px; border-radius: 10px; border: 1px solid #cbd5e1;">
            <p style="margin-top: 8px; color: #334155;">Nomor tujuan: <strong>085774428474</strong> (DANA / QRIS). Status awal: <strong>Menunggu Verifikasi</strong>.</p>
          </div>

          <div class="pay-detail-box" id="infoTransfer" style="display: none;">
            <strong>Transfer Bank BJB:</strong><br>
            No. Rekening: <strong>0123-4567-8910-1</strong><br>
            Atas Nama: <strong>RS SIMRS Lukman</strong><br>
            <span style="color: #475569;">Setelah transfer, tekan Konfirmasi Pembayaran. Status awal: <strong>Menunggu Verifikasi</strong> oleh admin.</span>
          </div>

          <div class="pay-detail-box" id="infoBPJS" style="display: none;">
            <strong>Pembayaran BPJS Kesehatan:</strong><br>
            Biaya layanan ditanggung oleh BPJS Kesehatan (cukup tunjukkan kartu BPJS di loket jika diperlukan).
            <div class="form-group" style="margin-top: 8px; max-width: 300px;">
              <label>No. Kartu BPJS (Opsional)</label>
              <input type="text" placeholder="Contoh: 0001234567890">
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
  const petaTagihan = <?= json_encode($petaTagihan) ?>;

  function rupiah(n) {
    return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
  }

  function isiJadwal(selectId, inputId) {
    var sel = document.getElementById(selectId);
    var opt = sel.options[sel.selectedIndex];
    if (opt && opt.dataset.jadwal) {
      document.getElementById(inputId).value = opt.dataset.jadwal;
    }
  }

  function updateTagihan() {
    var sel = document.getElementById('pilihPasienBayar');
    if (!sel) return;
    var data = petaTagihan[sel.value] || { periksa: 0, obat: 0, kamar: 0, total: 0 };
    var inp = document.getElementById('totalBayarInput');
    var isi = document.getElementById('isiRincian');
    inp.value = data.total;
    if (data.total > 0) {
      inp.readOnly = true;
      isi.innerHTML = 'Jasa Pemeriksaan: <strong>' + rupiah(data.periksa) + '</strong> &nbsp;|&nbsp; ' +
                      'Obat/Resep: <strong>' + rupiah(data.obat) + '</strong> &nbsp;|&nbsp; ' +
                      'Rawat Inap: <strong>' + rupiah(data.kamar) + '</strong> &nbsp;|&nbsp; ' +
                      'Total: <strong>' + rupiah(data.total) + '</strong>';
    } else {
      inp.readOnly = false;
      inp.style.background = '#ffffff';
      isi.innerHTML = 'Belum ada pemeriksaan/resep/rawat inap tercatat untuk pasien ini (nominal bisa diisi manual).';
    }
  }

  function updateInstruksiBayar() {
    var m = document.getElementById('metodeBayar');
    if (!m) return;
    document.getElementById('infoTunai').style.display    = (m.value === 'Tunai') ? 'block' : 'none';
    document.getElementById('infoQRIS').style.display     = (m.value === 'QRIS') ? 'block' : 'none';
    document.getElementById('infoTransfer').style.display = (m.value === 'Transfer Bank') ? 'block' : 'none';
    document.getElementById('infoBPJS').style.display     = (m.value === 'BPJS') ? 'block' : 'none';
  }

  updateTagihan();
  updateInstruksiBayar();
  </script>
</body>
</html>
