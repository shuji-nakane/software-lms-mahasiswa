<?php
session_start();
require '../koneksi.php';
/** @var mysqli $conn */

// Penjaga sesi: hanya dosen yang sudah login yang bisa mengakses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'dosen') {
    header("Location: login_dosen.php");
    exit;
}

$prodi      = 'IF';
$nama_dosen = $_SESSION['username'];
$mata_kuliah = 'Matematika Diskrit';

// --- SEED DATA AWAL 26 MAHASISWA IF (JIKA BELUM ADA DI TABEL MAHASISWA) ---
$cek_if = mysqli_query($conn, "SELECT COUNT(*) AS total FROM mahasiswa WHERE prodi = 'IF'");
$row_cek = mysqli_fetch_assoc($cek_if);
if ((int)$row_cek['total'] === 0) {
    $daftar_awal_if = [
        ['1003260001', 'Zulfikar Gilang'],
        ['1003260034', 'Rifky Eka Kusuma Dirk'],
        ['1003260033', 'Mukhlissatul Yusuf'],
        ['1003260052', 'Alfarizki Febriansyah'],
        ['1001360040', 'Yuliana Kondo'],
        ['1003260041', 'Herlina Tamo Ina'],
        ['1003260036', 'Rizky Gautama Putra'],
        ['1003260031', 'Eka Widiya Restu'],
        ['1003260015', 'Mohamad Risthon Nawawi'],
        ['1003260055', 'Yoggi Dwi Saputra'],
        ['1003260049', 'Finna Hanaina Latifah'],
        ['1003260047', 'Muhammad Farouq Alfiansyah'],
        ['1003260045', 'Najip Hizham Ramadhan'],
        ['1003260013', 'Arla Berlianty'],
        ['1003260002', 'May Hendra Prastio'],
        ['1003260037', 'Ridwan Rasyid'],
        ['1003260057', 'Kafkariela Prima Rasendriya'],
        ['1003260016', 'Muhammad Zainuddin Basyar'],
        ['1003260046', 'Daffa Farras Ramadhan'],
        ['1003260048', 'Majid Tahta'],
        ['1003260053', 'Arthur Steavent'],
        ['1003260018', 'Fachrurrozi'],
        ['1003260054', 'Muhammad Rizqi Ramadhan'],
        ['1003260051', 'Adi Mardiansyah'],
        ['1003260025', "Abiyyu Ahmad Fa'iq"],
        ['1003260059', 'Siska Damayanty']
    ];
    foreach ($daftar_awal_if as $mhs) {
        $nim_esc  = mysqli_real_escape_string($conn, $mhs[0]);
        $nama_esc = mysqli_real_escape_string($conn, $mhs[1]);
        mysqli_query($conn, "INSERT IGNORE INTO mahasiswa (nim, nama, prodi) VALUES ('$nim_esc', '$nama_esc', 'IF')");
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

    echo "<script>alert('Data absensi Prodi IF berhasil disimpan!'); window.location='halaman_dosen_absensi_if.php';</script>";
    exit;
}

// --- HITUNG REKAP STATUS KEHADIRAN PRODI IF ---
$rekap = ['Hadir' => 0, 'Sakit' => 0, 'Izin' => 0, 'Terlambat' => 0, 'Alpha' => 0];
$q_rekap = mysqli_query($conn, "SELECT a.status, COUNT(*) AS jumlah 
                                FROM absensi a 
                                JOIN mahasiswa m ON a.nim = m.nim 
                                WHERE m.prodi = 'IF' 
                                GROUP BY a.status");
while ($r = mysqli_fetch_assoc($q_rekap)) {
    $st = ucfirst(strtolower($r['status']));
    if (isset($rekap[$st])) {
        $rekap[$st] = (int)$r['jumlah'];
    }
}

// --- AMBIL DAFTAR MAHASISWA PRODI IF BESERTA STATUS ABSENSINYA ---
$q_mhs = mysqli_query($conn, "SELECT m.nim, m.nama, a.status, a.tugas, a.nilai 
                              FROM mahasiswa m 
                              LEFT JOIN absensi a ON m.nim = a.nim 
                              WHERE m.prodi = 'IF' 
                              ORDER BY m.nama ASC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Absensi Mahasiswa IF</title>
</head>
<body>

    <p><a href="halaman_utama_dosen.php">Kembali</a></p>

    <h2>Prodi IF</h2>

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
