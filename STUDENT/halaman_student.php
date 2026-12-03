<?php
session_start();
require '../koneksi.php';
/** @var mysqli $conn */

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: login_student.php");
    exit;
}

date_default_timezone_set('Asia/Jakarta');

$nim   = $_SESSION['nim'];
$nama  = $_SESSION['nama'];
$prodi = $_SESSION['prodi'];
$pesan = '';
$error = '';

// --- PROSES SUBMIT ABSENSI MANDIRI & PENGUMPULAN TUGAS ---
if (isset($_POST['submit_absen'])) {
    $id_jadwal = (int)$_POST['id_jadwal'];
    $status    = mysqli_real_escape_string($conn, $_POST['status']);
    $ket       = mysqli_real_escape_string($conn, trim($_POST['keterangan']));
    $tugas     = mysqli_real_escape_string($conn, trim($_POST['tugas']));
    $waktu_now = date('H:i:s');
    $esc_nim   = mysqli_real_escape_string($conn, $nim);

    // Pastikan sesi masih berstatus 'Dibuka' oleh Dosen
    $cek_sesi  = mysqli_query($conn, "SELECT status_absen FROM jadwal_kelas WHERE id = $id_jadwal LIMIT 1");
    $data_sesi = mysqli_fetch_assoc($cek_sesi);

    if ($data_sesi && $data_sesi['status_absen'] === 'Dibuka') {
        $cek_sudah = mysqli_query($conn, "SELECT id FROM absensi WHERE id_jadwal = $id_jadwal AND nim = '$esc_nim'");
        if (mysqli_num_rows($cek_sudah) > 0) {
            mysqli_query($conn, "UPDATE absensi SET status = '$status', keterangan = '$ket', tugas = '$tugas' WHERE id_jadwal = $id_jadwal AND nim = '$esc_nim'");
            $pesan = "Data absensi dan tugas berhasil diperbarui!";
        } else {
            mysqli_query($conn, "INSERT INTO absensi (id_jadwal, nim, status, keterangan, waktu_masuk, tugas)
                                 VALUES ($id_jadwal, '$esc_nim', '$status', '$ket', '$waktu_now', '$tugas')");
            $pesan = "Absensi berhasil dicatat pada pukul $waktu_now!";
        }
    } else {
        $error = "Gagal: Sesi absensi untuk pertemuan ini sudah ditutup oleh Dosen.";
    }
}

// --- HITUNG 4 KOTAK STATISTIK ATAS ---
$esc_nim      = mysqli_real_escape_string($conn, $nim);
$kelas_dibuka = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM jadwal_kelas WHERE status_absen = 'Dibuka'"))['c'];
$my_hadir     = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM absensi WHERE nim = '$esc_nim' AND status = 'Hadir'"))['c'];
$my_sakitizin = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM absensi WHERE nim = '$esc_nim' AND status IN ('Sakit', 'Izin')"))['c'];
$my_alpha     = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM absensi WHERE nim = '$esc_nim' AND status = 'Alpha'"))['c'];

$menu = $_GET['menu'] ?? 'kelas';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Mahasiswa - ITTS</title>
</head>
<body>

<table border="1" cellpadding="12" cellspacing="0" width="100%">
    <tr>
        <!-- KOLOM KIRI: SIDEBAR NAVIGASI -->
        <td width="20%" valign="top">
            <h3>ITTS ABSENSI</h3>
            <hr>
            <p><a href="?menu=kelas"><b><?= $menu === 'kelas' ? '&raquo; Absensi &amp; Kelas Aktif' : 'Absensi &amp; Kelas Aktif'; ?></b></a></p>
            <p><a href="?menu=riwayat"><b><?= $menu === 'riwayat' ? '&raquo; Riwayat &amp; Nilai Saya' : 'Riwayat &amp; Nilai Saya'; ?></b></a></p>
            <hr>
            <p><a href="logout.php">Logout</a></p>
        </td>

        <!-- KOLOM KANAN: KONTEN UTAMA -->
        <td width="80%" valign="top">
            <!-- HEADER PROFIL MAHASISWA -->
            <p>
                <b><?= htmlspecialchars($nama); ?></b> (NIM: <?= htmlspecialchars($nim); ?>)<br>
                <small>Program Studi: <?= $prodi === 'TI' ? 'Teknik Informatika (TI)' : 'Informatika (IF)'; ?></small>
            </p>
            <hr>

            <!-- 4 KOTAK STATISTIK ATAS -->
            <table border="1" cellpadding="10" cellspacing="0" width="100%">
                <tr>
                    <td width="25%">
                        <small>Sesi Absen Dibuka</small><br>
                        <h2><?= $kelas_dibuka; ?></h2>
                    </td>
                    <td width="25%">
                        <small>Total Hadir Saya</small><br>
                        <h2><?= $my_hadir; ?></h2>
                    </td>
                    <td width="25%">
                        <small>Total Sakit / Izin</small><br>
                        <h2><?= $my_sakitizin; ?></h2>
                    </td>
                    <td width="25%">
                        <small>Total Alpha</small><br>
                        <h2><?= $my_alpha; ?></h2>
                    </td>
                </tr>
            </table>
            <br>

            <?php if ($pesan !== '') : ?>
                <p style="color: green;"><b><?= htmlspecialchars($pesan); ?></b></p>
                <hr>
            <?php endif; ?>

            <?php if ($error !== '') : ?>
                <p style="color: red;"><b><?= htmlspecialchars($error); ?></b></p>
                <hr>
            <?php endif; ?>

            <?php if ($menu === 'kelas') : ?>
                <h3>Daftar Sesi Perkuliahan (Isi Absensi &amp; Tugas)</h3>
                <p><i>Anda hanya dapat mengisi absensi pada sesi yang berstatus <b>Dibuka</b> oleh Dosen pengampu.</i></p>

                <?php
                $q_jadwal = mysqli_query($conn, "
                    SELECT j.*, a.status AS status_saya, a.keterangan AS ket_saya, a.waktu_masuk, a.tugas AS tugas_saya, a.nilai
                    FROM jadwal_kelas j
                    LEFT JOIN absensi a ON j.id = a.id_jadwal AND a.nim = '$esc_nim'
                    ORDER BY j.status_absen ASC, j.tanggal DESC, j.pertemuan DESC, j.id DESC
                ");
                ?>

                <?php if (mysqli_num_rows($q_jadwal) > 0) : ?>
                    <?php while ($j = mysqli_fetch_assoc($q_jadwal)) : ?>
                        <table border="1" cellpadding="8" cellspacing="0" width="100%">
                            <tr>
                                <td width="45%" valign="top">
                                    <b><?= htmlspecialchars($j['mata_kuliah']); ?> — Pertemuan <?= (int)$j['pertemuan']; ?></b><br>
                                    Dosen Pengampu: <?= htmlspecialchars($j['dosen']); ?><br>
                                    Tanggal &amp; Jam: <?= htmlspecialchars($j['tanggal']); ?> (<?= htmlspecialchars($j['waktu']); ?>)<br>
                                    Status Sesi: <b><?= htmlspecialchars($j['status_absen']); ?></b><br><br>
                                    <?php if (!empty($j['link_zoom'])) : ?>
                                        Link Kelas: <a href="<?= htmlspecialchars($j['link_zoom']); ?>" target="_blank">Buka Link Zoom / Kelas</a><br>
                                    <?php endif; ?>
                                    <?php if (!empty($j['file_materi'])) : ?>
                                        Materi PDF: <a href="../uploads/<?= rawurlencode($j['file_materi']); ?>" target="_blank"><b>[Download / Baca Materi PDF]</b></a><br>
                                    <?php endif; ?>
                                    <?php if (!empty($j['modul_tugas'])) : ?>
                                        Instruksi Tugas: <i><?= htmlspecialchars($j['modul_tugas']); ?></i>
                                    <?php endif; ?>
                                </td>
                                <td width="55%" valign="top">
                                    <?php if ($j['status_absen'] === 'Dibuka') : ?>
                                        <form action="" method="post">
                                            <input type="hidden" name="id_jadwal" value="<?= (int)$j['id']; ?>">
                                            Status Kehadiran:
                                            <select name="status" required>
                                                <option value="Hadir" <?= ($j['status_saya'] ?? '') === 'Hadir' ? 'selected' : ''; ?>>Hadir</option>
                                                <option value="Sakit" <?= ($j['status_saya'] ?? '') === 'Sakit' ? 'selected' : ''; ?>>Sakit</option>
                                                <option value="Izin" <?= ($j['status_saya'] ?? '') === 'Izin' ? 'selected' : ''; ?>>Izin</option>
                                            </select>
                                            <br><br>
                                            Alasan / Keterangan (isi jika Sakit/Izin):<br>
                                            <input type="text" name="keterangan" value="<?= htmlspecialchars($j['ket_saya'] ?? ''); ?>" size="45" placeholder="Opsional jika Hadir">
                                            <br><br>
                                            Link / Jawaban Tugas:<br>
                                            <input type="text" name="tugas" value="<?= htmlspecialchars($j['tugas_saya'] ?? ''); ?>" size="45" placeholder="Tempel link Google Drive / GitHub / jawaban">
                                            <br><br>
                                            <button type="submit" name="submit_absen">
                                                <?= !empty($j['status_saya']) ? 'Perbarui Absen &amp; Tugas' : 'Kirim Absen &amp; Tugas Sekarang'; ?>
                                            </button>
                                            <?php if (!empty($j['status_saya'])) : ?>
                                                <br><small>Tercatat: <b><?= htmlspecialchars($j['status_saya']); ?></b> (Pukul <?= htmlspecialchars($j['waktu_masuk']); ?>)</small>
                                            <?php endif; ?>
                                        </form>
                                    <?php else : ?>
                                        <b>Sesi Absensi Sudah Ditutup Dosen</b><br><br>
                                        Status Anda: <b><?= htmlspecialchars($j['status_saya'] ?? 'Alpha'); ?></b><br>
                                        Waktu Masuk: <?= htmlspecialchars($j['waktu_masuk'] ?: '-'); ?><br>
                                        Tugas Dikirim: <?= htmlspecialchars($j['tugas_saya'] ?: '-'); ?><br>
                                        Nilai Dosen: <b><?= htmlspecialchars($j['nilai'] ?: 'Belum dinilai'); ?></b>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        </table>
                        <br>
                    <?php endwhile; ?>
                <?php else : ?>
                    <p>Belum ada sesi perkuliahan yang dibuka oleh Dosen.</p>
                <?php endif; ?>

            <?php elseif ($menu === 'riwayat') : ?>
                <h3>Riwayat Kehadiran &amp; Nilai Saya</h3>
                <?php
                $q_riwayat = mysqli_query($conn, "
                    SELECT j.tanggal, j.mata_kuliah, j.pertemuan, j.dosen,
                           a.status, a.keterangan, a.waktu_masuk, a.tugas, a.nilai
                    FROM absensi a
                    INNER JOIN jadwal_kelas j ON a.id_jadwal = j.id
                    WHERE a.nim = '$esc_nim'
                    ORDER BY j.tanggal DESC, j.pertemuan DESC
                ");
                ?>
                <table border="1" cellpadding="6" cellspacing="0" width="100%">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>Mata Kuliah</th>
                            <th>Pertemuan</th>
                            <th>Dosen</th>
                            <th>Jam Masuk</th>
                            <th>Status</th>
                            <th>Keterangan Tugas</th>
                            <th>Nilai</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($q_riwayat) > 0) : ?>
                            <?php $no = 1; while ($rw = mysqli_fetch_assoc($q_riwayat)) : ?>
                                <tr>
                                    <td><?= $no++; ?></td>
                                    <td><?= htmlspecialchars($rw['tanggal']); ?></td>
                                    <td><?= htmlspecialchars($rw['mata_kuliah']); ?></td>
                                    <td align="center">Pertemuan <?= (int)$rw['pertemuan']; ?></td>
                                    <td><?= htmlspecialchars($rw['dosen']); ?></td>
                                    <td><?= htmlspecialchars($rw['waktu_masuk'] ?: '-'); ?></td>
                                    <td><b><?= htmlspecialchars($rw['status']); ?></b></td>
                                    <td><?= htmlspecialchars($rw['keterangan'] ?: '-'); ?></td>
                                    <td align="center"><b><?= htmlspecialchars($rw['nilai'] ?: '-'); ?></b></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else : ?>
                            <tr><td colspan="9" align="center">Belum ada riwayat absensi.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </td>
    </tr>
</table>

</body>
</html>
