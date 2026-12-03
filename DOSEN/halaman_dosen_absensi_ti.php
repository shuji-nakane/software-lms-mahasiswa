<?php
session_start();
require '../koneksi.php';
/** @var mysqli $conn */

// Penjaga sesi: hanya dosen yang sudah login yang bisa mengakses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'dosen') {
    header("Location: login_dosen.php");
    exit;
}

$prodi       = 'TI';
$nama_dosen  = $_SESSION['username'];
$mata_kuliah = 'Matematika Diskrit';

// --- SEED DATA AWAL 41 MAHASISWA TI (JIKA BELUM ADA DI TABEL MAHASISWA) ---
$cek_ti  = mysqli_query($conn, "SELECT COUNT(*) AS total FROM mahasiswa WHERE prodi = 'TI'");
$row_cek = mysqli_fetch_assoc($cek_ti);
if ((int)$row_cek['total'] === 0) {
    $daftar_awal_ti = [
        ['1002260023', 'Fadly Maysail'],
        ['1002260039', 'Dedi Sudiana'],
        ['1002260063', 'Muhammad Akira Rizki'],
        ['1002260003', 'Najar Sidik'],
        ['1002260026', 'Farel Azhra Afran'],
        ['1002260004', 'Muhammad Rizky'],
        ['1002260029', 'Muhammad Yudha Abhista'],
        ['1002260057', 'Fathur Arahman'],
        ['1002260060', 'Ervindo Maulana'],
        ['1002260040', 'Muhamad Yamastio Sektiningtyas'],
        ['1002260046', 'Ahmad Bayu Arfiyansyah'],
        ['1002260019', 'Roihan Rossamun Azhar'],
        ['1002260025', 'I Putu Suputra Adi Jaya'],
        ['1002260054', 'Samsul Hidayah'],
        ['1002260014', 'Shefa Heidi Ramadiva'],
        ['1002260050', 'Eko S Purhariyanto'],
        ['1002260043', 'Shihabur Romli'],
        ['1002260037', 'Muhammad Jaffier Al Zufri'],
        ['1002260042', 'Febrian Mada Putra Pamungkas'],
        ['1002260041', 'Chandra Arya Ferdiyansah'],
        ['1002260055', 'Robi Zidni'],
        ['1002260010', 'Nicholas Diaz Sudirman'],
        ['1002260065', 'Dimas Agus Kristiawan'],
        ['1002260056', 'Ahmad Habibi'],
        ['1002260045', 'Gema Sumantri'],
        ['1002260044', 'Ricky Hendrian'],
        ['1002260059', 'Amatul Sharin'],
        ['1002260062', 'Faisal Raffly'],
        ['1002260049', 'Abdallah Syamil Azka Fattah'],
        ['1002260052', 'Bimbiem Khoirun Ubaydillah'],
        ['1002260018', 'Adib Danish Iwana'],
        ['1002260005', 'Rahmat Faroid'],
        ['1002260034', 'Fajar Dwi Putra'],
        ['1002250081', 'Arfhin Jagi'],
        ['1002260013', 'Faisal Sulaeman'],
        ['1002260002', 'Nathanael Adriano Singgih'],
        ['1002260064', 'Hierro Sava'],
        ['1002260070', 'Muhammad Raihan Ilham'],
        ['1002260073', 'Sandy Irawan'],
        ['1002260071', 'Gema Ramadheni'],
        ['1002260024', 'Ahmad Fathurrahman']
    ];
    foreach ($daftar_awal_ti as $mhs) {
        $nim_esc  = mysqli_real_escape_string($conn, $mhs[0]);
        $nama_esc = mysqli_real_escape_string($conn, $mhs[1]);
        mysqli_query($conn, "INSERT IGNORE INTO mahasiswa (nim, nama, prodi) VALUES ('$nim_esc', '$nama_esc', 'TI')");
    }
}

// --- PROSES SIMPAN ABSENSI & NILAI SAAT TOMBOL SIMPAN DITEKAN ---
if (isset($_POST['simpan_absensi'])) {
    $tanggal = date('Y-m-d');
    $waktu   = date('H:i:s');

    if (isset($_POST['status']) && is_array($_POST['status'])) {
        foreach ($_POST['status'] as $nim => $status_val) {
            $nim_esc    = mysqli_real_escape_string($conn, $nim);
            $status_esc = mysqli_real_escape_string($conn, ucfirst(strtolower($status_val)));
            $tugas_esc  = mysqli_real_escape_string($conn, $_POST['tugas'][$nim] ?? '');
            $nilai_esc  = mysqli_real_escape_string($conn, $_POST['nilai'][$nim] ?? '');
            $dosen_esc  = mysqli_real_escape_string($conn, $nama_dosen);

            $cek_absen = mysqli_query($conn, "SELECT id FROM absensi WHERE nim = '$nim_esc'");
            if (mysqli_num_rows($cek_absen) > 0) {
                mysqli_query($conn, "UPDATE absensi SET 
                    status = '$status_esc',
                    dosen = '$dosen_esc',
                    mata_kuliah = '$mata_kuliah',
                    tanggal = '$tanggal',
                    waktu_masuk = '$waktu',
                    tugas = '$tugas_esc',
                    nilai = '$nilai_esc'
                    WHERE nim = '$nim_esc'");
            } else {
                mysqli_query($conn, "INSERT INTO absensi (nim, status, dosen, mata_kuliah, tanggal, waktu_masuk, tugas, nilai)
                    VALUES ('$nim_esc', '$status_esc', '$dosen_esc', '$mata_kuliah', '$tanggal', '$waktu', '$tugas_esc', '$nilai_esc')");
            }
        }
    }

    echo "<script>alert('Data absensi Prodi TI berhasil disimpan!'); window.location='halaman_dosen_absensi_ti.php';</script>";
    exit;
}

// --- HITUNG REKAP STATUS KEHADIRAN PRODI TI ---
$rekap   = ['Hadir' => 0, 'Sakit' => 0, 'Izin' => 0, 'Terlambat' => 0, 'Alpha' => 0];
$q_rekap = mysqli_query($conn, "SELECT a.status, COUNT(*) AS jumlah 
                                FROM absensi a 
                                JOIN mahasiswa m ON a.nim = m.nim 
                                WHERE m.prodi = 'TI' 
                                GROUP BY a.status");
while ($r = mysqli_fetch_assoc($q_rekap)) {
    $st = ucfirst(strtolower($r['status']));
    if (isset($rekap[$st])) {
        $rekap[$st] = (int)$r['jumlah'];
    }
}

// --- AMBIL DAFTAR MAHASISWA PRODI TI BESERTA STATUS ABSENSINYA ---
$q_mhs = mysqli_query($conn, "SELECT m.nim, m.nama, a.status, a.tugas, a.nilai 
                              FROM mahasiswa m 
                              LEFT JOIN absensi a ON m.nim = a.nim 
                              WHERE m.prodi = 'TI' 
                              ORDER BY m.nama ASC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Absensi Mahasiswa TI</title>
</head>
<body>

    <p><a href="halaman_utama_dosen.php">Kembali</a></p>

    <h2>Prodi TI</h2>

    <table border="1" cellpadding="6" cellspacing="0">
        <thead>
            <tr>
                <th>Hadir</th>
                <th>Sakit</th>
                <th>Izin</th>
                <th>Terlambat</th>
                <th>Alpha</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><?= $rekap['Hadir']; ?></td>
                <td><?= $rekap['Sakit']; ?></td>
                <td><?= $rekap['Izin']; ?></td>
                <td><?= $rekap['Terlambat']; ?></td>
                <td><?= $rekap['Alpha']; ?></td>
            </tr>
        </tbody>
    </table>

    <br><br>

    <form action="" method="post">
        <button type="submit" name="simpan_absensi">Simpan</button>
        <br><br>

        <table border="1" cellpadding="6" cellspacing="0">
            <thead>
                <tr>
                    <th>No</th>
                    <th>NIM</th>
                    <th>Nama Mahasiswa</th>
                    <th>Status</th>
                    <th>Tugas Mahasiswa</th>
                    <th>Nilai</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $no = 1;
                while ($mhs = mysqli_fetch_assoc($q_mhs)) :
                    $nim    = $mhs['nim'];
                    $status = !empty($mhs['status']) ? ucfirst(strtolower($mhs['status'])) : 'Hadir';
                ?>
                    <tr>
                        <td><?= $no; ?></td>
                        <td><?= htmlspecialchars($nim); ?></td>
                        <td><?= htmlspecialchars($mhs['nama']); ?></td>
                        <td>
                            <input type="radio" id="hadir-<?= $no; ?>" name="status[<?= $nim; ?>]" value="Hadir" <?= ($status === 'Hadir') ? 'checked' : ''; ?>>
                            <label for="hadir-<?= $no; ?>">Hadir</label>

                            <input type="radio" id="sakit-<?= $no; ?>" name="status[<?= $nim; ?>]" value="Sakit" <?= ($status === 'Sakit') ? 'checked' : ''; ?>>
                            <label for="sakit-<?= $no; ?>">Sakit</label>

                            <input type="radio" id="izin-<?= $no; ?>" name="status[<?= $nim; ?>]" value="Izin" <?= ($status === 'Izin') ? 'checked' : ''; ?>>
                            <label for="izin-<?= $no; ?>">Izin</label>

                            <input type="radio" id="terlambat-<?= $no; ?>" name="status[<?= $nim; ?>]" value="Terlambat" <?= ($status === 'Terlambat') ? 'checked' : ''; ?>>
                            <label for="terlambat-<?= $no; ?>">Terlambat</label>

                            <input type="radio" id="alpha-<?= $no; ?>" name="status[<?= $nim; ?>]" value="Alpha" <?= ($status === 'Alpha') ? 'checked' : ''; ?>>
                            <label for="alpha-<?= $no; ?>">Alpha</label>
                        </td>
                        <td>
                            <input type="text" name="tugas[<?= $nim; ?>]" placeholder="Link / catatan tugas" value="<?= htmlspecialchars($mhs['tugas'] ?? ''); ?>">
                        </td>
                        <td>
                            <input type="text" name="nilai[<?= $nim; ?>]" size="5" placeholder="0-100" value="<?= htmlspecialchars($mhs['nilai'] ?? ''); ?>">
                        </td>
                    </tr>
                <?php
                    $no++;
                endwhile;
                ?>
            </tbody>
        </table>
    </form>

</body>
</html>
