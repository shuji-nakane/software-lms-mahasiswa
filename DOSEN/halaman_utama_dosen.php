<?php
session_start();
require '../koneksi.php';
/** @var mysqli $conn */

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'dosen') {
    header("Location: login_dosen.php");
    exit;
}

date_default_timezone_set('Asia/Jakarta');

$nama_dosen = $_SESSION['username'];
$pesan_err  = '';

// Ambil mata_kuliah dari session atau langsung dari database jika belum tersimpan di session
if (!isset($_SESSION['mata_kuliah']) || $_SESSION['mata_kuliah'] === '') {
    $esc_dosen = mysqli_real_escape_string($conn, $nama_dosen);
    $q_user = mysqli_query($conn, "SELECT mata_kuliah FROM users WHERE username = '$esc_dosen' AND role = 'dosen' LIMIT 1");
    $d_user = mysqli_fetch_assoc($q_user);
    $_SESSION['mata_kuliah'] = $d_user['mata_kuliah'] ?? '';
}

$mata_kuliah_str = $_SESSION['mata_kuliah'];
$matkul_list     = $mata_kuliah_str !== '' ? array_map('trim', explode(',', $mata_kuliah_str)) : [];

// --- 1. BUAT / BUKA SESI PERKULIAHAN BARU + UPLOAD MATERI PDF ---
if (isset($_POST['buat_sesi'])) {
    $mk        = mysqli_real_escape_string($conn, $_POST['mata_kuliah']);
    $pertemuan = (int)$_POST['pertemuan'];
    $tanggal   = mysqli_real_escape_string($conn, $_POST['tanggal']);
    $waktu     = mysqli_real_escape_string($conn, trim($_POST['waktu']));
    $zoom      = mysqli_real_escape_string($conn, trim($_POST['link_zoom']));
    $modul     = mysqli_real_escape_string($conn, trim($_POST['modul_tugas']));
    $esc_dsn   = mysqli_real_escape_string($conn, $nama_dosen);
    $nama_file = '';

    // Proses jika Dosen mengunggah file PDF
    if (isset($_FILES['file_materi']) && $_FILES['file_materi']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['file_materi']['name'], PATHINFO_EXTENSION));
        if ($ext === 'pdf') {
            if (!is_dir('../uploads')) {
                mkdir('../uploads', 0777, true);
            }
            $nama_file = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $_FILES['file_materi']['name']);
            move_uploaded_file($_FILES['file_materi']['tmp_name'], '../uploads/' . $nama_file);
        } else {
            $pesan_err = "Format file ditolak! Materi yang diunggah harus berformat PDF (.pdf).";
        }
    }

    if ($pesan_err === '') {
        $esc_file   = mysqli_real_escape_string($conn, $nama_file);
        $sql_insert = "INSERT INTO jadwal_kelas (mata_kuliah, dosen, pertemuan, tanggal, waktu, link_zoom, modul_tugas, file_materi, status_absen)
                       VALUES ('$mk', '$esc_dsn', $pertemuan, '$tanggal', '$waktu', '$zoom', '$modul', '$esc_file', 'Dibuka')";

        if (mysqli_query($conn, $sql_insert)) {
            $id_baru = mysqli_insert_id($conn);
            header("Location: halaman_utama_dosen.php?menu=kelola&id_jadwal=$id_baru");
            exit;
        } else {
            $pesan_err = "Gagal menyimpan sesi ke database: " . mysqli_error($conn);
        }
    }
}

// --- 2. BUKA / TUTUP SESI ABSENSI (OTOMATIS ALPHA JIKA DITUTUP) ---
if (isset($_GET['toggle_sesi'])) {
    $id_j    = (int)$_GET['toggle_sesi'];
    $status  = $_GET['set'] === 'Ditutup' ? 'Ditutup' : 'Dibuka';
    $esc_dsn = mysqli_real_escape_string($conn, $nama_dosen);

    mysqli_query($conn, "UPDATE jadwal_kelas SET status_absen = '$status' WHERE id = $id_j AND dosen = '$esc_dsn'");

    if ($status === 'Ditutup') {
        $q_belum = mysqli_query($conn, "
            SELECT nim FROM mahasiswa
            WHERE nim NOT IN (SELECT nim FROM absensi WHERE id_jadwal = $id_j)
        ");
        while ($b = mysqli_fetch_assoc($q_belum)) {
            $nim_b = mysqli_real_escape_string($conn, $b['nim']);
            mysqli_query($conn, "INSERT IGNORE INTO absensi (id_jadwal, nim, status, keterangan) VALUES ($id_j, '$nim_b', 'Alpha', 'Tidak mengisi absen hingga sesi ditutup')");
        }
    }
    header("Location: halaman_utama_dosen.php?menu=kelola&id_jadwal=$id_j");
    exit;
}

// --- 3. VALIDASI STATUS & INPUT NILAI OLEH DOSEN ---
if (isset($_POST['simpan_validasi'])) {
    $id_j   = (int)$_POST['id_jadwal'];
    $nim    = mysqli_real_escape_string($conn, $_POST['nim']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    $ket    = mysqli_real_escape_string($conn, trim($_POST['keterangan']));
    $nilai  = mysqli_real_escape_string($conn, trim($_POST['nilai']));

    $cek = mysqli_query($conn, "SELECT id FROM absensi WHERE id_jadwal = $id_j AND nim = '$nim'");
    if (mysqli_num_rows($cek) > 0) {
        mysqli_query($conn, "UPDATE absensi SET status = '$status', keterangan = '$ket', nilai = '$nilai' WHERE id_jadwal = $id_j AND nim = '$nim'");
    } else {
        mysqli_query($conn, "INSERT INTO absensi (id_jadwal, nim, status, keterangan, nilai) VALUES ($id_j, '$nim', '$status', '$ket', '$nilai')");
    }
    header("Location: halaman_utama_dosen.php?menu=kelola&id_jadwal=$id_j");
    exit;
}

// --- STATISTIK ATAS KHUSUS KELAS DOSEN INI ---
$esc_dsn    = mysqli_real_escape_string($conn, $nama_dosen);
$total_mhs  = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM mahasiswa"))['c'];
$total_sesi = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM jadwal_kelas WHERE dosen = '$esc_dsn'"))['c'];
$sesi_aktif = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM jadwal_kelas WHERE dosen = '$esc_dsn' AND status_absen = 'Dibuka'"))['c'];
$hadir_dsn  = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM absensi a INNER JOIN jadwal_kelas j ON a.id_jadwal = j.id WHERE j.dosen = '$esc_dsn' AND a.status = 'Hadir'"))['c'];

$menu = $_GET['menu'] ?? 'sesi';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Dosen - ITTS</title>
</head>
<body>

<table border="1" cellpadding="12" cellspacing="0" width="100%">
    <tr>
        <!-- KOLOM KIRI: SIDEBAR NAVIGASI -->
        <td width="20%" valign="top">
            <h3>ITTS ABSENSI</h3>
            <hr>
            <p><a href="?menu=sesi"><b><?= $menu === 'sesi' ? '&raquo; Sesi Perkuliahan' : 'Sesi Perkuliahan'; ?></b></a></p>
            <p><a href="?menu=kelola"><b><?= $menu === 'kelola' ? '&raquo; Validasi & Nilai' : 'Validasi & Nilai'; ?></b></a></p>
            <hr>
            <p><a href="logout.php">Logout</a></p>
        </td>

        <!-- KOLOM KANAN: KONTEN UTAMA -->
        <td width="80%" valign="top">
            <p>
                <b><?= htmlspecialchars($nama_dosen); ?></b><br>
                <small>Dosen Pengampu: <?= htmlspecialchars($mata_kuliah_str); ?></small>
            </p>
            <hr>

            <?php if ($pesan_err !== '') : ?>
                <p style="color: red;"><b><?= htmlspecialchars($pesan_err); ?></b></p>
                <hr>
            <?php endif; ?>

            <!-- 4 KOTAK STATISTIK ATAS -->
            <table border="1" cellpadding="10" cellspacing="0" width="100%">
                <tr>
                    <td width="25%">
                        <small>Total Mahasiswa Kelas</small><br>
                        <h2><?= $total_mhs; ?></h2>
                    </td>
                    <td width="25%">
                        <small>Total Pertemuan Dibuat</small><br>
                        <h2><?= $total_sesi; ?></h2>
                    </td>
                    <td width="25%">
                        <small>Sesi Absen Sedang Dibuka</small><br>
                        <h2><?= $sesi_aktif; ?></h2>
                    </td>
                    <td width="25%">
                        <small>Total Kehadiran (Hadir)</small><br>
                        <h2><?= $hadir_dsn; ?></h2>
                    </td>
                </tr>
            </table>
            <br>

            <?php if ($menu === 'sesi') : ?>
                <h3>Buka Sesi Perkuliahan &amp; Absensi Baru</h3>
                <form action="" method="post" enctype="multipart/form-data">
                    <table border="1" cellpadding="6" cellspacing="0" width="100%">
                        <tr>
                            <td width="25%">Mata Kuliah</td>
                            <td>
                                <select name="mata_kuliah" required>
                                    <?php foreach ($matkul_list as $mk) : ?>
                                        <option value="<?= htmlspecialchars($mk); ?>"><?= htmlspecialchars($mk); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <td>Pertemuan Ke-</td>
                            <td><input type="number" name="pertemuan" min="1" max="16" value="1" required></td>
                        </tr>
                        <tr>
                            <td>Tanggal Kuliah</td>
                            <td><input type="date" name="tanggal" value="<?= date('Y-m-d'); ?>" required></td>
                        </tr>
                        <tr>
                            <td>Waktu Pelajaran</td>
                            <td><input type="text" name="waktu" placeholder="Contoh: 08:00 - 10:30" required></td>
                        </tr>
                        <tr>
                            <td>Link Zoom / Kelas</td>
                            <td><input type="text" name="link_zoom" placeholder="https://zoom.us/..." size="50"></td>
                        </tr>
                        <tr>
                            <td>Upload Materi (PDF)</td>
                            <td><input type="file" name="file_materi" accept=".pdf"> <small>(Opsional, khusus .pdf)</small></td>
                        </tr>
                        <tr>
                            <td>Modul / Instruksi Tugas</td>
                            <td><input type="text" name="modul_tugas" placeholder="Contoh: Kerjakan latihan bab 1" size="50"></td>
                        </tr>
                        <tr>
                            <td></td>
                            <td><button type="submit" name="buat_sesi">Simpan &amp; Buka Sesi Absensi</button></td>
                        </tr>
                    </table>
                </form>

                <br><hr><br>

                <h3>Daftar Sesi Perkuliahan Anda</h3>
                <?php $q_sesi_all = mysqli_query($conn, "SELECT * FROM jadwal_kelas WHERE dosen = '$esc_dsn' ORDER BY tanggal DESC, pertemuan DESC, id DESC"); ?>
                <table border="1" cellpadding="6" cellspacing="0" width="100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Mata Kuliah</th>
                            <th>Pertemuan</th>
                            <th>Tanggal</th>
                            <th>Waktu</th>
                            <th>Materi PDF</th>
                            <th>Status Absen</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($q_sesi_all) > 0) : ?>
                            <?php $no = 1; while ($s = mysqli_fetch_assoc($q_sesi_all)) : ?>
                                <tr>
                                    <td><?= $no++; ?></td>
                                    <td><?= htmlspecialchars($s['mata_kuliah']); ?></td>
                                    <td align="center">Pertemuan <?= (int)$s['pertemuan']; ?></td>
                                    <td><?= htmlspecialchars($s['tanggal']); ?></td>
                                    <td><?= htmlspecialchars($s['waktu']); ?></td>
                                    <td align="center">
                                        <?php if (!empty($s['file_materi'])) : ?>
                                            <a href="../uploads/<?= rawurlencode($s['file_materi']); ?>" target="_blank">Lihat PDF</a>
                                        <?php else : ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td align="center"><b><?= htmlspecialchars($s['status_absen']); ?></b></td>
                                    <td>
                                        <a href="?menu=kelola&id_jadwal=<?= (int)$s['id']; ?>">Kelola Absen &amp; Nilai</a> |
                                        <?php if ($s['status_absen'] === 'Dibuka') : ?>
                                            <a href="?toggle_sesi=<?= (int)$s['id']; ?>&set=Ditutup" onclick="return confirm('Tutup absensi? Mahasiswa yang belum absen akan otomatis tercatat Alpha.')">Tutup Sesi</a>
                                        <?php else : ?>
                                            <a href="?toggle_sesi=<?= (int)$s['id']; ?>&set=Dibuka">Buka Kembali</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else : ?>
                            <tr><td colspan="8" align="center">Belum ada sesi perkuliahan yang dibuat. Silakan buka sesi baru di atas.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>

            <?php elseif ($menu === 'kelola') : ?>
                <h3>Validasi Kehadiran &amp; Penilaian Tugas Mahasiswa</h3>
                <?php
                $q_pilih = mysqli_query($conn, "SELECT * FROM jadwal_kelas WHERE dosen = '$esc_dsn' ORDER BY tanggal DESC, pertemuan DESC, id DESC");
                $id_jadwal_aktif = isset($_GET['id_jadwal']) ? (int)$_GET['id_jadwal'] : 0;
                if ($id_jadwal_aktif === 0 && mysqli_num_rows($q_pilih) > 0) {
                    $first = mysqli_fetch_assoc($q_pilih);
                    $id_jadwal_aktif = (int)$first['id'];
                    mysqli_data_seek($q_pilih, 0);
                }
                ?>

                <?php if ($id_jadwal_aktif > 0) : ?>
                    <form method="get">
                        <input type="hidden" name="menu" value="kelola">
                        <label>Pilih Sesi Pertemuan:</label>
                        <select name="id_jadwal" onchange="this.form.submit()">
                            <?php while ($opt = mysqli_fetch_assoc($q_pilih)) : ?>
                                <option value="<?= (int)$opt['id']; ?>" <?= (int)$opt['id'] === $id_jadwal_aktif ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($opt['mata_kuliah']); ?> - Pertemuan <?= (int)$opt['pertemuan']; ?> (<?= htmlspecialchars($opt['tanggal']); ?>) [<?= $opt['status_absen']; ?>]
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </form>
                    <br>

                    <?php
                    $detail_sesi = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM jadwal_kelas WHERE id = $id_jadwal_aktif"));
                    $f_prodi_dsn = $_GET['prodi'] ?? '';
                    $where_p     = $f_prodi_dsn !== '' ? "WHERE m.prodi = '" . mysqli_real_escape_string($conn, $f_prodi_dsn) . "'" : "";

                    $q_mhs_absen = mysqli_query($conn, "
                        SELECT m.nim, m.nama, m.prodi,
                               a.status, a.keterangan, a.waktu_masuk, a.tugas, a.nilai
                        FROM mahasiswa m
                        LEFT JOIN absensi a ON m.nim = a.nim AND a.id_jadwal = $id_jadwal_aktif
                        $where_p
                        ORDER BY m.prodi DESC, m.nim ASC
                    ");
                    ?>

                    <p>
                        <b>Status Sesi: <?= htmlspecialchars($detail_sesi['status_absen']); ?></b> |
                        <?php if ($detail_sesi['status_absen'] === 'Dibuka') : ?>
                            <a href="?toggle_sesi=<?= $id_jadwal_aktif; ?>&set=Ditutup" onclick="return confirm('Tutup absensi? Yang belum absen otomatis Alpha.')">[Tutup Sesi Absensi]</a>
                        <?php else : ?>
                            <a href="?toggle_sesi=<?= $id_jadwal_aktif; ?>&set=Dibuka">[Buka Kembali Sesi Absensi]</a>
                        <?php endif; ?>
                        &nbsp;|&nbsp; Filter Prodi:
                        <a href="?menu=kelola&id_jadwal=<?= $id_jadwal_aktif; ?>">Semua (67)</a> |
                        <a href="?menu=kelola&id_jadwal=<?= $id_jadwal_aktif; ?>&prodi=TI">TI (41)</a> |
                        <a href="?menu=kelola&id_jadwal=<?= $id_jadwal_aktif; ?>&prodi=IF">IF (26)</a>
                    </p>

                    <table border="1" cellpadding="6" cellspacing="0" width="100%">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>NIM</th>
                                <th>Nama Mahasiswa</th>
                                <th>Prodi</th>
                                <th>Waktu Masuk</th>
                                <th>Tugas Dikirim</th>
                                <th>Status Kehadiran</th>
                                <th>Keterangan Tugas</th>
                                <th>Nilai</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 1; while ($row = mysqli_fetch_assoc($q_mhs_absen)) : ?>
                                <tr>
                                    <form method="post">
                                        <input type="hidden" name="id_jadwal" value="<?= $id_jadwal_aktif; ?>">
                                        <input type="hidden" name="nim" value="<?= htmlspecialchars($row['nim']); ?>">
                                        <td><?= $no++; ?></td>
                                        <td><?= htmlspecialchars($row['nim']); ?></td>
                                        <td><?= htmlspecialchars($row['nama']); ?></td>
                                        <td><?= htmlspecialchars($row['prodi']); ?></td>
                                        <td><?= htmlspecialchars($row['waktu_masuk'] ?: '-'); ?></td>
                                        <td><?= !empty($row['tugas']) ? htmlspecialchars($row['tugas']) : '-'; ?></td>
                                        <td>
                                            <select name="status">
                                                <option value="Hadir" <?= ($row['status'] ?? '') === 'Hadir' ? 'selected' : ''; ?>>Hadir</option>
                                                <option value="Sakit" <?= ($row['status'] ?? '') === 'Sakit' ? 'selected' : ''; ?>>Sakit</option>
                                                <option value="Izin" <?= ($row['status'] ?? '') === 'Izin' ? 'selected' : ''; ?>>Izin</option>
                                                <option value="Terlambat" <?= ($row['status'] ?? '') === 'Terlambat' ? 'selected' : ''; ?>>Terlambat</option>
                                                <option value="Alpha" <?= ($row['status'] ?? 'Alpha') === 'Alpha' ? 'selected' : ''; ?>>Alpha</option>
                                            </select>
                                        </td>
                                        <td><input type="text" name="keterangan" value="<?= htmlspecialchars($row['keterangan'] ?? ''); ?>" size="15"></td>
                                        <td><input type="text" name="nilai" value="<?= htmlspecialchars($row['nilai'] ?? ''); ?>" size="5" placeholder="0-100"></td>
                                        <td><button type="submit" name="simpan_validasi">Simpan</button></td>
                                    </form>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else : ?>
                    <p>Anda belum memiliki sesi perkuliahan. Silakan buat sesi terlebih dahulu di menu <b>Sesi Perkuliahan</b>.</p>
                <?php endif; ?>
            <?php endif; ?>
        </td>
    </tr>
</table>

</body>
</html>
