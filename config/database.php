<?php
// =========================================================================
// FILE KONFIGURASI DATABASE & FUNGSI BANTU PHP
// =========================================================================

// 1. Pengaturan koneksi ke MySQL (default XAMPP / Laragon)
$host = "localhost";              // Alamat server database
$user = "root";                   // Username bawaan phpMyAdmin
$pass = "";                       // Password bawaan kosong
$db   = "db_rumahsakit_lukman";   // Nama database yang dipakai

// 2. Membuka koneksi dari PHP ke MySQL
$conn = mysqli_connect($host, $user, $pass, $db);

// 3. Mengecek apakah koneksi gagal. Jika gagal, hentikan program dan tampilkan pesan error
if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// 4. Fungsi untuk mengamankan teks sebelum ditampilkan di layar (mencegah XSS)
function aman($teks) {
    return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8');
}

// 5. Fungsi untuk membuat Primary Key (PK) secara OTOMATIS oleh sistem PHP
//    Contoh pemakaian: buatKode($conn, "pasien", "idPasien", "PSN") -> hasil: "PSN06"
function buatKode($conn, $tabel, $kolomPK, $awalan) {
    // Langkah A: Cari kode paling besar yang sudah ada di tabel
    $sql   = "SELECT MAX($kolomPK) AS kode_terbesar FROM $tabel";
    $hasil = mysqli_query($conn, $sql);
    $data  = mysqli_fetch_assoc($hasil);
    $kodeTerakhir = $data['kode_terbesar'];

    // Langkah B: Jika tabel masih kosong, mulai dari nomor 01
    if ($kodeTerakhir == NULL) {
        return $awalan . "01";
    }

    // Langkah C: Ambil bagian angkanya saja setelah huruf awalan
    // Contoh: dari "PSN05", awalan "PSN" panjangnya 3, jadi substr mengambil "05" -> diubah ke angka 5
    $panjangAwalan = strlen($awalan);
    $angka = (int) substr($kodeTerakhir, $panjangAwalan);

    // Langkah D: Tambahkan 1 agar menjadi urutan berikutnya (misal 5 + 1 = 6)
    $angkaBaru = $angka + 1;

    // Langkah E: Ubah angka jadi 2 digit (misal 6 menjadi "06"), lalu gabungkan dengan awalan ("PSN06")
    $kodeBaru = $awalan . str_pad($angkaBaru, 2, "0", STR_PAD_LEFT);
    return $kodeBaru;
}
?>
