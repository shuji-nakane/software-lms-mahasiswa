<?php
session_start();
require '../koneksi.php';
/** @var mysqli $conn */

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login_admin.php");
    exit;
}

date_default_timezone_set('Asia/Jakarta');

// --- AUTO-SEED 67 DATA MAHASISWA ASLI JIKA TABEL MAHASISWA MASIH KOSONG ---
$cek_mhs = mysqli_query($conn, "SELECT COUNT(*) AS total FROM mahasiswa");
if ((int)mysqli_fetch_assoc($cek_mhs)['total'] === 0) {
    $seed_mahasiswa = [
        // 41 Teknik Informatika (TI)
        ['1002260023', 'Fadly Maysail', 'TI'], ['1002260039', 'Dedi Sudiana', 'TI'],
        ['1002260063', 'Muhammad Akira Rizki', 'TI'], ['1002260003', 'Najar Sidik', 'TI'],
        ['1002260026', 'Farel Azhra Afran', 'TI'], ['1002260004', 'Muhammad Rizky', 'TI'],
        ['1002260029', 'Muhammad Yudha Abhista', 'TI'], ['1002260057', 'Fathur Arahman', 'TI'],
        ['1002260060', 'Ervindo Maulana', 'TI'], ['1002260040', 'Muhamad Yamastio Sektiningtyas', 'TI'],
        ['1002260046', 'Ahmad Bayu Arfiyansyah', 'TI'], ['1002260019', 'Roihan Rossamun Azhar', 'TI'],
        ['1002260025', 'I Putu Suputra Adi Jaya', 'TI'], ['1002260054', 'Samsul Hidayah', 'TI'],
        ['1002260014', 'Shefa Heidi Ramadiva', 'TI'], ['1002260050', 'Eko S Purhariyanto', 'TI'],
        ['1002260043', 'Shihabur Romli', 'TI'], ['1002260037', 'Muhammad Jaffier Al Zufri', 'TI'],
        ['1002260042', 'Febrian Mada Putra Pamungkas', 'TI'], ['1002260041', 'Chandra Arya Ferdiyansah', 'TI'],
        ['1002260055', 'Robi Zidni', 'TI'], ['1002260010', 'Nicholas Diaz Sudirman', 'TI'],
        ['1002260065', 'Dimas Agus Kristiawan', 'TI'], ['1002260056', 'Ahmad Habibi', 'TI'],
        ['1002260045', 'Gema Sumantri', 'TI'], ['1002260044', 'Ricky Hendrian', 'TI'],
        ['1002260059', 'Amatul Sharin', 'TI'], ['1002260062', 'Faisal Raffly', 'TI'],
        ['1002260049', 'Abdallah Syamil Azka Fattah', 'TI'], ['1002260052', 'Bimbiem Khoirun Ubaydillah', 'TI'],
        ['1002260018', 'Adib Danish Iwana', 'TI'], ['1002260005', 'Rahmat Faroid', 'TI'],
        ['1002260034', 'Fajar Dwi Putra', 'TI'], ['1002250081', 'Arfhin Jagi', 'TI'],
        ['1002260013', 'Faisal Sulaeman', 'TI'], ['1002260002', 'Nathanael Adriano Singgih', 'TI'],
        ['1002260064', 'Hierro Sava', 'TI'], ['1002260070', 'Muhammad Raihan Ilham', 'TI'],
        ['1002260073', 'Sandy Irawan', 'TI'], ['1002260071', 'Gema Ramadheni', 'TI'],
        ['1002260024', 'Ahmad Fathurrahman', 'TI'],
        // 26 Informatika (IF)
        ['1003260001', 'Zulfikar Gilang', 'IF'], ['1003260034', 'Rifky Eka Kusuma Dirk', 'IF'],
        ['1003260033', 'Mukhlissatul Yusuf', 'IF'], ['1003260052', 'Alfarizki Febriansyah', 'IF'],
        ['1001360040', 'Yuliana Kondo', 'IF'], ['1003260041', 'Herlina Tamo Ina', 'IF'],
        ['1003260036', 'Rizky Gautama Putra', 'IF'], ['1003260031', 'Eka Widiya Restu', 'IF'],
        ['1003260015', 'Mohamad Risthon Nawawi', 'IF'], ['1003260055', 'Yoggi Dwi Saputra', 'IF'],
        ['1003260049', 'Finna Hanaina Latifah', 'IF'], ['1003260047', 'Muhammad Farouq Alfiansyah', 'IF'],
        ['1003260045', 'Najip Hizham Ramadhan', 'IF'], ['1003260013', 'Arla Berlianty', 'IF'],
        ['1003260002', 'May Hendra Prastio', 'IF'], ['1003260037', 'Ridwan Rasyid', 'IF'],
        ['1003260057', 'Kafkariela Prima Rasendriya', 'IF'], ['1003260016', 'Muhammad Zainuddin Basyar', 'IF'],
        ['1003260046', 'Daffa Farras Ramadhan', 'IF'], ['1003260048', 'Majid Tahta', 'IF'],
        ['1003260053', 'Arthur Steavent', 'IF'], ['1003260018', 'Fachrurrozi', 'IF'],
        ['1003260054', 'Muhammad Rizqi Ramadhan', 'IF'], ['1003260051', 'Adi Mardiansyah', 'IF'],
        ['1003260025', "Abiyyu Ahmad Fa'iq", 'IF'], ['1003260059', 'Siska Damayanty', 'IF']
    ];
    foreach ($seed_mahasiswa as $m) {
        $nim_s  = mysqli_real_escape_string($conn, $m[0]);
        $nama_s = mysqli_real_escape_string($conn, $m[1]);
        $prod_s = mysqli_real_escape_string($conn, $m[2]);
        mysqli_query($conn, "INSERT IGNORE INTO mahasiswa (nim, nama, prodi, password) VALUES ('$nim_s', '$nama_s', '$prod_s', '12345')");
    }
}

// --- AKSI CRUD MASTER DATA MAHASISWA ---
if (isset($_POST['tambah_mhs'])) {
    $nim   = mysqli_real_escape_string($conn, trim($_POST['nim']));
    $nama  = mysqli_real_escape_string($conn, trim($_POST['nama']));
    $prodi = mysqli_real_escape_string($conn, $_POST['prodi']);
    $pass  = mysqli_real_escape_string($conn, trim($_POST['password']));
    mysqli_query($conn, "INSERT INTO mahasiswa (nim, nama, prodi, password) VALUES ('$nim', '$nama', '$prodi', '$pass')");
    header("Location: halaman_admin.php?menu=mahasiswa");
    exit;
}
if (isset($_GET['hapus_mhs'])) {
    $nim_del = mysqli_real_escape_string($conn, $_GET['hapus_mhs']);
    mysqli_query($conn, "DELETE FROM mahasiswa WHERE nim = '$nim_del'");
    mysqli_query($conn, "DELETE FROM absensi WHERE nim = '$nim_del'");
    header("Location: halaman_admin.php?menu=mahasiswa");
    exit;
}

// --- AKSI CRUD MASTER DATA DOSEN ---
if (isset($_POST['tambah_dosen'])) {
    $user   = mysqli_real_escape_string($conn, strtoupper(trim($_POST['username'])));
    $pass   = mysqli_real_escape_string($conn, trim($_POST['password']));
    $matkul = mysqli_real_escape_string($conn, trim($_POST['mata_kuliah']));
    mysqli_query($conn, "INSERT INTO users (username, password, role, mata_kuliah) VALUES ('$user', '$pass', 'dosen', '$matkul')");
    header("Location: halaman_admin.php?menu=dosen");
    exit;
}
if (isset($_GET['hapus_dosen'])) {
    $id_del = (int)$_GET['hapus_dosen'];
    mysqli_query($conn, "DELETE FROM users WHERE id = $id_del AND role = 'dosen'");
    header("Location: halaman_admin.php?menu=dosen");
    exit;
}

// --- HITUNG KARTU STATISTIK ATAS ---
$total_mhs   = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM mahasiswa"))['c'];
$total_kelas = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM jadwal_kelas"))['c'];
$hari_ini    = date('Y-m-d');
$hadir_hari  = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM absensi a INNER JOIN jadwal_kelas j ON a.id_jadwal = j.id WHERE j.tanggal = '$hari_ini' AND a.status = 'Hadir'"))['c'];
$izin_hari   = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM absensi a INNER JOIN jadwal_kelas j ON a.id_jadwal = j.id WHERE j.tanggal = '$hari_ini' AND a.status IN ('Sakit','Izin')"))['c'];

$menu = $_GET['menu'] ?? 'utama';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Administrator - ITTS</title>
</head>
<body>

<table border="1" cellpadding="12" cellspacing="0" width="100%">
    <tr>
        <!-- KOLOM KIRI: SIDEBAR NAVIGASI -->
        <td width="20%" valign="top">
            <h3>ITTS ABSENSI</h3>
            <hr>
            <p><a href="?menu=utama"><b><?= $menu === 'utama' ? '&raquo; Halaman Utama' : 'Halaman Utama'; ?></b></a></p>
            <p><a href="?menu=mahasiswa"><b><?= $menu === 'mahasiswa' ? '&raquo; Data Mahasiswa' : 'Data Mahasiswa'; ?></b></a></p>
            <p><a href="?menu=dosen"><b><?= $menu === 'dosen' ? '&raquo; Data Dosen' : 'Data Dosen'; ?></b></a></p>
            <p><a href="?menu=rekap"><b><?= $menu === 'rekap' ? '&raquo; Rekap Absensi' : 'Rekap Absensi'; ?></b></a></p>
            <hr>
            <p><a href="logout.php">Logout</a></p>
        </td>

        <!-- KOLOM KANAN: KONTEN UTAMA -->
        <td width="80%" valign="top">
            <!-- HEADER PROFIL ADMIN -->
            <p>
                <b><?= htmlspecialchars($_SESSION['username']); ?></b><br>
                <small>Administrator Kampus</small>
            </p>
            <hr>

            <!-- 4 KOTAK STATISTIK ATAS -->
            <table border="1" cellpadding="10" cellspacing="0" width="100%">
                <tr>
                    <td width="25%">
                        <small>Total Mahasiswa</small><br>
                        <h2><?= $total_mhs; ?></h2>
                    </td>
                    <td width="25%">
                        <small>Total Sesi Kelas Dosen</small><br>
                        <h2><?= $total_kelas; ?></h2>
                    </td>
                    <td width="25%">
                        <small>Hadir Hari Ini (<?= $hari_ini; ?>)</small><br>
                        <h2><?= $hadir_hari; ?></h2>
                    </td>
                    <td width="25%">
                        <small>Sakit / Izin Hari Ini</small><br>
                        <h2><?= $izin_hari; ?></h2>
                    </td>
                </tr>
            </table>
            <br>

            <?php if ($menu === 'utama') : ?>
                <!-- PANEL 1: MONITORING LIVE JADWAL & SESI PERKULIAHAN DOSEN -->
                <h3>1. Monitoring Sesi Perkuliahan Dosen (Live)</h3>
                <?php
                $q_jadwal_admin = mysqli_query($conn, "
                    SELECT j.*,
                           (SELECT COUNT(*) FROM absensi a WHERE a.id_jadwal = j.id AND a.status = 'Hadir') AS jml_hadir,
                           (SELECT COUNT(*) FROM absensi a WHERE a.id_jadwal = j.id AND a.status IN ('Sakit','Izin')) AS jml_izin,
                           (SELECT COUNT(*) FROM absensi a WHERE a.id_jadwal = j.id AND a.status = 'Alpha') AS jml_alpha
                    FROM jadwal_kelas j
                    ORDER BY j.status_absen ASC, j.tanggal DESC, j.id DESC
                ");
                ?>
                <table border="1" cellpadding="6" cellspacing="0" width="100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal &amp; Jam</th>
                            <th>Mata Kuliah</th>
                            <th>Pertemuan</th>
                            <th>Dosen Pengampu</th>
                            <th>Materi PDF</th>
                            <th>Status Sesi</th>
                            <th>Hadir</th>
                            <th>Sakit/Izin</th>
                            <th>Alpha</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($q_jadwal_admin) > 0) : ?>
                            <?php $no_j = 1; while ($jd = mysqli_fetch_assoc($q_jadwal_admin)) : ?>
                                <tr>
                                    <td><?= $no_j++; ?></td>
                                    <td><?= htmlspecialchars($jd['tanggal']); ?> (<?= htmlspecialchars($jd['waktu']); ?>)</td>
                                    <td><?= htmlspecialchars($jd['mata_kuliah']); ?></td>
                                    <td align="center">Pertemuan <?= (int)$jd['pertemuan']; ?></td>
                                    <td><?= htmlspecialchars($jd['dosen']); ?></td>
                                    <td align="center">
                                        <?php if (!empty($jd['file_materi'])) : ?>
                                            <a href="../uploads/<?= rawurlencode($jd['file_materi']); ?>" target="_blank">Lihat PDF</a>
                                        <?php else : ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td align="center"><b><?= htmlspecialchars($jd['status_absen']); ?></b></td>
                                    <td align="center"><?= (int)$jd['jml_hadir']; ?></td>
                                    <td align="center"><?= (int)$jd['jml_izin']; ?></td>
                                    <td align="center"><?= (int)$jd['jml_alpha']; ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else : ?>
                            <tr><td colspan="10" align="center">Belum ada Dosen yang membuka sesi perkuliahan.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>

                <br><hr><br>

                <!-- PANEL 2: DATA ABSENSI TERBARU MAHASISWA -->
                <h3>2. Data Absensi Terbaru Mahasiswa</h3>
                <?php
                $f_tgl    = $_GET['tanggal'] ?? '';
                $f_cari   = trim($_GET['cari'] ?? '');
                $f_status = $_GET['status'] ?? '';
                $f_matkul = $_GET['matkul'] ?? '';
                ?>

                <form method="get">
                    <input type="hidden" name="menu" value="utama">
                    <input type="date" name="tanggal" value="<?= htmlspecialchars($f_tgl); ?>">
                    <input type="text" name="cari" placeholder="Cari nama atau NIM..." value="<?= htmlspecialchars($f_cari); ?>">
                    <select name="matkul">
                        <option value="">Semua Mata Kuliah</option>
                        <option value="Pemrograman Berorientasi Objek" <?= $f_matkul === 'Pemrograman Berorientasi Objek' ? 'selected' : ''; ?>>Pemrograman Berorientasi Objek</option>
                        <option value="Aljabar Linear" <?= $f_matkul === 'Aljabar Linear' ? 'selected' : ''; ?>>Aljabar Linear</option>
                        <option value="Matematika Diskrit" <?= $f_matkul === 'Matematika Diskrit' ? 'selected' : ''; ?>>Matematika Diskrit</option>
                        <option value="Struktur Data" <?= $f_matkul === 'Struktur Data' ? 'selected' : ''; ?>>Struktur Data</option>
                        <option value="Algoritma Pemrograman" <?= $f_matkul === 'Algoritma Pemrograman' ? 'selected' : ''; ?>>Algoritma Pemrograman</option>
                        <option value="Arsitektur dan Organisasi Komputer" <?= $f_matkul === 'Arsitektur dan Organisasi Komputer' ? 'selected' : ''; ?>>Arsitektur dan Organisasi Komputer</option>
                        <option value="Rekayasa Perangkat Lunak" <?= $f_matkul === 'Rekayasa Perangkat Lunak' ? 'selected' : ''; ?>>Rekayasa Perangkat Lunak</option>
                    </select>
                    <select name="status">
                        <option value="">Semua Status</option>
                        <option value="Hadir" <?= $f_status === 'Hadir' ? 'selected' : ''; ?>>Hadir</option>
                        <option value="Sakit" <?= $f_status === 'Sakit' ? 'selected' : ''; ?>>Sakit</option>
                        <option value="Izin" <?= $f_status === 'Izin' ? 'selected' : ''; ?>>Izin</option>
                        <option value="Terlambat" <?= $f_status === 'Terlambat' ? 'selected' : ''; ?>>Terlambat</option>
                        <option value="Alpha" <?= $f_status === 'Alpha' ? 'selected' : ''; ?>>Alpha</option>
                    </select>
                    <button type="submit">Cari</button>
                    <a href="?menu=utama">Reset</a>
                </form>
                <br>

                <?php
                $conds = [];
                if ($f_tgl !== '')    $conds[] = "j.tanggal = '" . mysqli_real_escape_string($conn, $f_tgl) . "'";
                if ($f_matkul !== '') $conds[] = "j.mata_kuliah = '" . mysqli_real_escape_string($conn, $f_matkul) . "'";
                if ($f_status !== '') $conds[] = "a.status = '" . mysqli_real_escape_string($conn, $f_status) . "'";
                if ($f_cari !== '') {
                    $esc = mysqli_real_escape_string($conn, $f_cari);
                    $conds[] = "(m.nim LIKE '%$esc%' OR m.nama LIKE '%$esc%')";
                }
                $where = count($conds) > 0 ? "WHERE " . implode(" AND ", $conds) : "";

                $q_terbaru = mysqli_query($conn, "
                    SELECT m.nim, m.nama, j.mata_kuliah, j.pertemuan, j.tanggal,
                           a.waktu_masuk, a.status, a.keterangan
                    FROM absensi a
                    INNER JOIN mahasiswa m ON a.nim = m.nim
                    INNER JOIN jadwal_kelas j ON a.id_jadwal = j.id
                    $where
                    ORDER BY j.tanggal DESC, a.id DESC
                ");
                ?>

                <table border="1" cellpadding="8" cellspacing="0" width="100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>NIM</th>
                            <th>Nama Mahasiswa</th>
                            <th>Mata Kuliah</th>
                            <th>Tanggal</th>
                            <th>Jam Masuk</th>
                            <th>Status</th>
                            <th>Alasan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($q_terbaru) > 0) : ?>
                            <?php $no = 1; while ($row = mysqli_fetch_assoc($q_terbaru)) : ?>
                                <tr>
                                    <td><?= $no++; ?></td>
                                    <td><?= htmlspecialchars($row['nim']); ?></td>
                                    <td><?= htmlspecialchars($row['nama']); ?></td>
                                    <td><?= htmlspecialchars($row['mata_kuliah']); ?> (Pert. <?= (int)$row['pertemuan']; ?>)</td>
                                    <td><?= htmlspecialchars($row['tanggal']); ?></td>
                                    <td><?= htmlspecialchars($row['waktu_masuk'] ?: '-'); ?></td>
                                    <td><b><?= htmlspecialchars($row['status']); ?></b></td>
                                    <td><?= htmlspecialchars($row['keterangan'] ?: '-'); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else : ?>
                            <tr><td colspan="8" align="center">Belum ada mahasiswa yang melakukan absensi pada pertemuan di atas.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>

            <?php elseif ($menu === 'mahasiswa') : ?>
                <!-- MENU DATA MAHASISWA -->
                <h3>Data Master Mahasiswa (Total: <?= $total_mhs; ?> Mahasiswa)</h3>
                <form method="post">
                    NIM: <input type="text" name="nim" required>
                    Nama: <input type="text" name="nama" required>
                    Prodi:
                    <select name="prodi">
                        <option value="TI">TI</option>
                        <option value="IF">IF</option>
                    </select>
                    Password: <input type="text" name="password" value="12345" required>
                    <button type="submit" name="tambah_mhs">Tambah Mahasiswa</button>
                </form>
                <br>
                <?php $q_mhs = mysqli_query($conn, "SELECT * FROM mahasiswa ORDER BY prodi DESC, nim ASC"); ?>
                <table border="1" cellpadding="6" cellspacing="0" width="100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>NIM</th>
                            <th>Nama Mahasiswa</th>
                            <th>Prodi</th>
                            <th>Password</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; while ($m = mysqli_fetch_assoc($q_mhs)) : ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><?= htmlspecialchars($m['nim']); ?></td>
                                <td><?= htmlspecialchars($m['nama']); ?></td>
                                <td><?= htmlspecialchars($m['prodi']); ?></td>
                                <td><?= htmlspecialchars($m['password']); ?></td>
                                <td><a href="?menu=mahasiswa&hapus_mhs=<?= urlencode($m['nim']); ?>" onclick="return confirm('Hapus mahasiswa ini?')">Hapus</a></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>

            <?php elseif ($menu === 'dosen') : ?>
                <!-- MENU DATA DOSEN -->
                <h3>Data Master Dosen &amp; Mata Kuliah</h3>
                <form method="post">
                    Nama Dosen: <input type="text" name="username" required>
                    Mata Kuliah: <input type="text" name="mata_kuliah" required>
                    Password: <input type="text" name="password" value="12345" required>
                    <button type="submit" name="tambah_dosen">Tambah Dosen</button>
                </form>
                <br>
                <?php $q_dsn = mysqli_query($conn, "SELECT * FROM users WHERE role = 'dosen' ORDER BY id ASC"); ?>
                <table border="1" cellpadding="6" cellspacing="0" width="100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Dosen</th>
                            <th>Mata Kuliah Diampu</th>
                            <th>Password</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; while ($d = mysqli_fetch_assoc($q_dsn)) : ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><?= htmlspecialchars($d['username']); ?></td>
                                <td><?= htmlspecialchars($d['mata_kuliah']); ?></td>
                                <td><?= htmlspecialchars($d['password']); ?></td>
                                <td><a href="?menu=dosen&hapus_dosen=<?= (int)$d['id']; ?>" onclick="return confirm('Hapus dosen ini?')">Hapus</a></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>

            <?php elseif ($menu === 'rekap') : ?>
                <!-- MENU REKAP ABSENSI PER MATA KULIAH -->
                <h3>Rekapitulasi Kehadiran per Mata Kuliah</h3>
                <?php
                $q_rekap = mysqli_query($conn, "
                    SELECT m.nim, m.nama, m.prodi, j.mata_kuliah,
                           SUM(CASE WHEN a.status = 'Hadir' THEN 1 ELSE 0 END) AS hadir,
                           SUM(CASE WHEN a.status = 'Sakit' THEN 1 ELSE 0 END) AS sakit,
                           SUM(CASE WHEN a.status = 'Izin' THEN 1 ELSE 0 END) AS izin,
                           SUM(CASE WHEN a.status = 'Terlambat' THEN 1 ELSE 0 END) AS terlambat,
                           SUM(CASE WHEN a.status = 'Alpha' THEN 1 ELSE 0 END) AS alpha
                    FROM absensi a
                    INNER JOIN mahasiswa m ON a.nim = m.nim
                    INNER JOIN jadwal_kelas j ON a.id_jadwal = j.id
                    GROUP BY m.nim, m.nama, m.prodi, j.mata_kuliah
                    ORDER BY j.mata_kuliah ASC, m.prodi DESC, m.nim ASC
                ");
                ?>
                <table border="1" cellpadding="6" cellspacing="0" width="100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>NIM</th>
                            <th>Nama Mahasiswa</th>
                            <th>Prodi</th>
                            <th>Mata Kuliah</th>
                            <th>Hadir</th>
                            <th>Sakit</th>
                            <th>Izin</th>
                            <th>Terlambat</th>
                            <th>Alpha</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($q_rekap) > 0) : ?>
                            <?php $no = 1; while ($rk = mysqli_fetch_assoc($q_rekap)) : ?>
                                <tr>
                                    <td><?= $no++; ?></td>
                                    <td><?= htmlspecialchars($rk['nim']); ?></td>
                                    <td><?= htmlspecialchars($rk['nama']); ?></td>
                                    <td><?= htmlspecialchars($rk['prodi']); ?></td>
                                    <td><?= htmlspecialchars($rk['mata_kuliah']); ?></td>
                                    <td align="center"><?= (int)$rk['hadir']; ?></td>
                                    <td align="center"><?= (int)$rk['sakit']; ?></td>
                                    <td align="center"><?= (int)$rk['izin']; ?></td>
                                    <td align="center"><?= (int)$rk['terlambat']; ?></td>
                                    <td align="center"><?= (int)$rk['alpha']; ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else : ?>
                            <tr><td colspan="10" align="center">Belum ada rekapitulasi absensi.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </td>
    </tr>
</table>

</body>
</html>
