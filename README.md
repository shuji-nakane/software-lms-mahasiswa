# Sistem Informasi Absensi Mahasiswa

Aplikasi web berbasis PHP dan MySQL untuk mengelola data mahasiswa, jadwal perkuliahan, dan pencatatan kehadiran (absensi) secara digital.

## Fitur Utama
- *Manajemen Pengguna (Admin & Dosen):* Autentikasi login berdasarkan hak akses (role).
- *Data Master Mahasiswa:* Pengelolaan data NIM, nama, jurusan, dan angkatan.
- *Jadwal Kelas:* Pengaturan mata kuliah, dosen pengampu, hari, jam, dan ruangan.
- *Pencatatan Absensi:* Rekap status kehadiran (Hadir, Izin, Sakit, Alpha) beserta keterangan.

## Teknologi yang Digunakan
- *Backend:* PHP Native (XAMPP)
- *Database:* MySQL / MariaDB
- *Frontend:* HTML, CSS, JavaScript

## Cara Menjalankan Proyek di Komputer Lokal

### 1. Clone Repositori
Buka terminal / Git Bash di dalam folder C:\xampp\htdocs\, lalu jalankan:
bash
git clone https://github.com/shuji-nakane/software-lms-mahasiswa.git
cd software-lms-mahasiswa


### 2. Konfigurasi Database
1. Buka **XAMPP** Control Panel, lalu klik **Start** pada *Apache* dan *MySQL*.
2. Buka browser dan akses http://localhost/phpmyadmin.
3. Klik **New** di panel kiri, buat database baru dengan nama **db_absensi**.
4. Klik tab **Import**, pilih file database/db_absensi.sql **(sesuaikan dengan lokasi file .sql di folder proyek)**, lalu klik **Import / Go**.

### 3. Pengaturan Koneksi Database
Pastikan konfigurasi koneksi database pada file koneksi PHP (koneksi.php) sesuai dengan pengaturan XAMPP lokal:

php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "db_absensi";


### 4. Jalankan Aplikasi
Buka browser dan akses alamat:
http://localhost/software-lms-mahasiswa

## Alur Kolaborasi Git (Untuk Tim)
- *Sebelum mulai ngoding:* Jalankan git pull origin main untuk mengambil pembaruan terbaru.
- *Setelah selesai ngoding:* Jalankan perintah berikut secara berurutan:


```bash

git add .

git commit -m "Deskripsi singkat perubahan"

git push origin main
  
```



- **Jika mengubah struktur tabel database:** Wajib melakukan *Export* ulang ke file db_absensi.sql sebelum melakukan git push.
