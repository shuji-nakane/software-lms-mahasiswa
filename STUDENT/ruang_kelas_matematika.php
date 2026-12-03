<?php
session_start();
require '../koneksi.php';
/** @var mysqli $conn */

// Penjaga sesi: pastikan hanya mahasiswa yang sudah login yang bisa mengakses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: login_student.php");
    exit;
}

$nim      = $_SESSION['nim'];
$nama_mhs = $_SESSION['nama'];

// Pemetaan mata kuliah ke dosen pengampu dan waktu kuliah
$info_matkul = [
    'Pemrograman Berorientasi Objek' => [
        'dosen' => 'DHIKA RIZKI ANBIYA S.Kom., M.T',
        'waktu' => '08:00 - 10:30',
        'zoom'  => 'https://zoom.us/j/111222333'
    ],
    'Aljabar Linear' => [
        'dosen' => 'TB SOFWAN HADI',
        'waktu' => '10:30 - 13:00',
        'zoom'  => 'https://zoom.us/j/111222333'
    ],
    'Matematika Diskrit' => [
        'dosen' => 'TB SOFWAN HADI',
        'waktu' => '13:00 - 15:30',
        'zoom'  => 'https://zoom.us/j/111222333'
    ],
    'Struktur Data' => [
        'dosen' => 'IBNU MAS`UD S.Kom., M.Kom',
        'waktu' => '08:00 - 10:30',
        'zoom'  => 'https://zoom.us/j/111222333'
    ],
    'Algoritma Pemrograman' => [
        'dosen' => 'MOHAMAD HILMY ZHAFRANI S.Kom., M.T.I.',
        'waktu' => '10:30 - 13:00',
        'zoom'  => 'https://zoom.us/j/111222333'
    ],
    'Arsitektur dan Organisasi Komputer' => [
        'dosen' => 'DEDE SODIKIN',
        'waktu' => '13:00 - 15:30',
        'zoom'  => 'https://zoom.us/j/111222333'
    ],
    'Rekayasa Perangkat Lunak' => [
        'dosen' => 'ANAS NASRULLOH S.Kom., M.Kom',
        'waktu' => '15:30 - 18:00',
        'zoom'  => 'https://zoom.us/j/111222333'
    ]
];

// Ambil mata kuliah yang dipilih dari URL (?matkul=...), default ke Matematika Diskrit
$matkul_aktif = isset($_GET['matkul']) && isset($info_matkul[$_GET['matkul']])
    ? $_GET['matkul']
    : 'Matematika Diskrit';

$dosen_aktif = $info_matkul[$matkul_aktif]['dosen'];
$waktu_aktif = $info_matkul[$matkul_aktif]['waktu'];
$zoom_aktif  = $info_matkul[$matkul_aktif]['zoom'];

// --- PROSES KIRIM TUGAS DARI RUANG KELAS ---
if (isset($_POST['kirim_tugas'])) {
    $nim_esc    = mysqli_real_escape_string($conn, $nim);
    $mk_esc     = mysqli_real_escape_string($conn, $matkul_aktif);
    $dosen_esc  = mysqli_real_escape_string($conn, $dosen_aktif);
    $tugas_esc  = mysqli_real_escape_string($conn, trim($_POST['link_tugas']));
    $tanggal    = date('Y-m-d');
    $waktu      = date('H:i:s');

    $cek_absen = mysqli_query($conn, "SELECT id FROM absensi WHERE nim = '$nim_esc' LIMIT 1");
    if (mysqli_num_rows($cek_absen) > 0) {
        mysqli_query($conn, "UPDATE absensi SET tugas = '$tugas_esc' WHERE nim = '$nim_esc'");
    } else {
        mysqli_query($conn, "INSERT INTO absensi (nim, status, dosen, mata_kuliah, tanggal, waktu_masuk, tugas, nilai)
            VALUES ('$nim_esc', 'Hadir', '$dosen_esc', '$mk_esc', '$tanggal', '$waktu', '$tugas_esc', '')");
    }

    $redirect_url = "ruang_kelas_matematika.php?matkul=" . urlencode($matkul_aktif);
    echo "<script>alert('Tugas berhasil dikirim!'); window.location='$redirect_url';</script>";
    exit;
}

// --- AMBIL DATA ABSENSI MILIK MAHASISWA DARI DATABASE ---
$nim_esc    = mysqli_real_escape_string($conn, $nim);
$rekap      = ['Hadir' => 0, 'Sakit' => 0, 'Izin' => 0, 'Terlambat' => 0, 'Alpha' => 0];
$rec_terbaru = null;

$q_absen = mysqli_query($conn, "SELECT * FROM absensi WHERE nim = '$nim_esc'");
while ($row = mysqli_fetch_assoc($q_absen)) {
    $st = ucfirst(strtolower($row['status'] ?? ''));
    if (isset($rekap[$st])) {
        $rekap[$st]++;
    }
    $rec_terbaru = $row;
}

// --- SUSUN 12 PERTEMUAN PERKULIAHAN ---
$tanggal_awal = strtotime('2026-09-04');
$daftar_pertemuan = [];

for ($i = 1; $i <= 12; $i++) {
    $tgl_pert = date('Y-m-d', strtotime("+" . ($i - 1) . " weeks", $tanggal_awal));

    // Pertemuan 1 menampilkan status & nilai terbaru dari database jika sudah diisi dosen
    if ($i === 1 && $rec_terbaru !== null) {
        $tgl_pert    = $rec_terbaru['tanggal'] ?: $tgl_pert;
        $waktu_masuk = $rec_terbaru['waktu_masuk'] ?: '-';
        $status_pert = !empty($rec_terbaru['status']) ? ucfirst(strtolower($rec_terbaru['status'])) : 'Hadir';
        $tugas_pert  = $rec_terbaru['tugas'] ?? '';
        $nilai_pert  = !empty($rec_terbaru['nilai']) ? $rec_terbaru['nilai'] : '-';
    } else {
        $waktu_masuk = '-';
        $status_pert = ($i === 1) ? 'Hadir' : '-';
        $tugas_pert  = '';
        $nilai_pert  = '-';
    }

    $ket_hadir = '-';
    if ($status_pert === 'Hadir') $ket_hadir = 'Masuk tepat waktu';
    elseif ($status_pert === 'Terlambat') $ket_hadir = 'Masuk terlambat';
    elseif ($status_pert === 'Sakit') $ket_hadir = 'Surat keterangan sakit';
    elseif ($status_pert === 'Izin') $ket_hadir = 'Izin disetujui';
    elseif ($status_pert === 'Alpha') $ket_hadir = 'Tidak masuk';

    $daftar_pertemuan[] = [
        'pertemuan'   => (string)$i,
        'tanggal'     => $tgl_pert,
        'waktu'       => $waktu_aktif,
        'waktu_masuk' => $waktu_masuk,
        'zoom'        => $zoom_aktif,
        'status'      => $status_pert,
        'ket_hadir'   => $ket_hadir,
        'modul'       => "Modul $i - Materi $matkul_aktif",
        'tugas'       => $tugas_pert,
        'nilai'       => $nilai_pert,
        'ket_pert'    => "Pertemuan ke-$i"
    ];
}

// --- FILTER PENCARIAN PERTEMUAN, TANGGAL, & STATUS ---
$cari    = isset($_GET['cari']) ? trim($_GET['cari']) : '';
$tanggal = isset($_GET['tanggal']) ? trim($_GET['tanggal']) : '';
$filter  = isset($_GET['filter']) ? strtolower(trim($_GET['filter'])) : '';

$hasil_pertemuan = array_filter($daftar_pertemuan, function ($item) use ($cari, $tanggal, $filter) {
    $cocok_cari   = ($cari === '') || ($item['pertemuan'] === $cari) || (stripos($item['modul'], $cari) !== false);
    $cocok_tgl    = ($tanggal === '') || ($item['tanggal'] === $tanggal);
    $cocok_status = ($filter === '') || (strtolower($item['status']) === $filter);
    return $cocok_cari && $cocok_tgl && $cocok_status;
});
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ruang Kelas - <?= htmlspecialchars($matkul_aktif); ?></title>
</head>
<body>

    <p>
        <a href="ruang_kelas.php">Kembali</a> |
        <a href="halaman_student.php">Halaman Utama</a> |
        <a href="logout.php">Logout</a>
    </p>

    <h1><?= htmlspecialchars($matkul_aktif); ?></h1>
    <p><b><?= htmlspecialchars($dosen_aktif); ?></b></p>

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

    <form action="" method="get">
        <input type="hidden" name="matkul" value="<?= htmlspecialchars($matkul_aktif); ?>">

        <label for="cari">Cari Pertemuan:</label>
        <input type="search" id="cari" name="cari" placeholder="Ketik pertemuan" value="<?= htmlspecialchars($cari); ?>">

        <label for="tanggal">Tanggal:</label>
        <input type="date" id="tanggal" name="tanggal" value="<?= htmlspecialchars($tanggal); ?>">

        <label for="filter">Status:</label>
        <select id="filter" name="filter">
            <option value="" <?= ($filter === '') ? 'selected' : ''; ?>>Semua</option>
            <option value="hadir" <?= ($filter === 'hadir') ? 'selected' : ''; ?>>Hadir</option>
            <option value="sakit" <?= ($filter === 'sakit') ? 'selected' : ''; ?>>Sakit</option>
            <option value="izin" <?= ($filter === 'izin') ? 'selected' : ''; ?>>Izin</option>
            <option value="terlambat" <?= ($filter === 'terlambat') ? 'selected' : ''; ?>>Terlambat</option>
            <option value="alpha" <?= ($filter === 'alpha') ? 'selected' : ''; ?>>Alpha</option>
        </select>

        <button type="submit">Cari</button>
        <a href="ruang_kelas_matematika.php?matkul=<?= urlencode($matkul_aktif); ?>">Reset</a>
    </form>

    <br><br>

    <table border="1" cellpadding="6" cellspacing="0">
        <thead>
            <tr>
                <th>Pertemuan</th>
                <th>Tanggal</th>
                <th>Waktu Pelajaran</th>
                <th>Waktu Masuk</th>
                <th>Login Zoom</th>
                <th>Status</th>
                <th>Keterangan Kehadiran</th>
                <th>Tugas/Modul</th>
                <th>Kirim Tugas</th>
                <th>Nilai</th>
                <th>Keterangan Pertemuan</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($hasil_pertemuan) > 0) : ?>
                <?php foreach ($hasil_pertemuan as $p) : ?>
                    <tr>
                        <td><?= htmlspecialchars($p['pertemuan']); ?></td>
                        <td><?= htmlspecialchars($p['tanggal']); ?></td>
                        <td><?= htmlspecialchars($p['waktu']); ?></td>
                        <td><?= htmlspecialchars($p['waktu_masuk']); ?></td>
                        <td><a href="<?= htmlspecialchars($p['zoom']); ?>" target="_blank">Masuk Zoom</a></td>
                        <td><b><?= htmlspecialchars($p['status']); ?></b></td>
                        <td><?= htmlspecialchars($p['ket_hadir']); ?></td>
                        <td><?= htmlspecialchars($p['modul']); ?></td>
                        <td>
                            <?php if ($p['pertemuan'] === '1') : ?>
                                <form action="" method="post">
                                    <input type="text" name="link_tugas" placeholder="Link / jawaban" value="<?= htmlspecialchars($p['tugas']); ?>">
                                    <button type="submit" name="kirim_tugas">Kirim</button>
                                </form>
                            <?php else : ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td><b><?= htmlspecialchars($p['nilai']); ?></b></td>
                        <td><?= htmlspecialchars($p['ket_pert']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else : ?>
                <tr>
                    <td colspan="11" align="center">Data pertemuan tidak ditemukan.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

</body>
</html>
