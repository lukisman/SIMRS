# SIMRS Lukman - Sistem Informasi Rumah Sakit (Revisi)

Aplikasi web berbasis **PHP Native Prosedural + MySQLi** untuk Tugas Besar Semester 3.

## Fitur Utama Revisi
- **Pendaftaran Umum (Tanpa Login)**: Pasien baru maupun lama langsung mendaftar di `index.php`.
- **POV Admin (Tanpa Login)**: Langsung akses dashboard admin di `admin/index.php`.
- **Primary Key Otomatis**: Semua kode (`PSN`, `PDF`, `PMR`, `RKM`, `RSP`, `OBT`, `BYR`) dibuat otomatis oleh fungsi PHP `buatKode()` di `config/database.php`. User tidak perlu mengetik PK.
- **Kode Sederhana & Berkomentar**: Menggunakan `mysqli_query()` sederhana dengan komentar Bahasa Indonesia di bagian PHP agar mudah dibaca dan dipresentasikan.

## Cara Menjalankan
1. Ekstrak folder `sc_rumahsakit_lukman` ke `C:\xampp\htdocs\` atau `C:\laragon\www\`.
2. Nyalakan **Apache** dan **MySQL**.
3. Buka `http://localhost/phpmyadmin`, lalu impor `database/DB_RumahSakit_Lukman.sql`.
4. Akses `http://localhost/sc_rumahsakit_lukman/` (Halaman Pendaftaran Umum).
5. Klik tombol **Masuk Halaman Admin** untuk langsung membuka POV Admin (`admin/index.php`).
