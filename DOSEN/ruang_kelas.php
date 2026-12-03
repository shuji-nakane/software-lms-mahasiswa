<?php
session_start();
require '../koneksi.php';
/** @var mysqli $conn */

// Penjaga sesi: pastikan hanya mahasiswa yang sudah login yang bisa mengakses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: login_student.php");
    exit;
}

$nama_mhs = $_SESSION['nama'];
$nim      = $_SESSION['nim'];

// Daftar Dosen & Mata Kuliah yang diampu
$daftar_ruang_kelas = [
    [
        'dosen'  => 'DHIKA RIZKI ANBIYA S.Kom., M.T',
        'matkul' => ['Pemrograman Berorientasi Objek']
    ],
    [
        'dosen'  => 'TB SOFWAN HADI',
        'matkul' => ['Matematika Diskrit', 'Aljabar Linear']
    ],
    [
        'dosen'  => 'IBNU MAS`UD S.Kom., M.Kom',
        'matkul' => ['Struktur Data']
    ],
    [
        'dosen'  => 'DEDE SODIKIN',
        'matkul' => ['Arsitektur dan Organisasi Komputer']
    ],
    [
        'dosen'  => 'MOHAMAD HILMY ZHAFRANI S.Kom., M.T.I.',
        'matkul' => ['Algoritma Pemrograman']
    ],
    [
        'dosen'  => 'ANAS NASRULLOH S.Kom., M.Kom',
        'matkul' => ['Rekayasa Perangkat Lunak']
    ]
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ruang Kelas - <?= htmlspecialchars($nama_mhs); ?></title>
</head>
<body>

    <p>
        <a href="halaman_student.php">Kembali</a> |
        <a href="halaman_student.php">Halaman Utama</a> |
        <a href="logout.php">Logout</a>
    </p>

    <h2>Daftar Ruang Kelas (<?= htmlspecialchars($nama_mhs); ?> - <?= htmlspecialchars($nim); ?>)</h2>

    <?php foreach ($daftar_ruang_kelas as $item) : ?>
        <table border="1" cellpadding="8" cellspacing="0" width="500">
            <thead>
                <tr>
                    <th width="50%" align="left"><?= htmlspecialchars($item['dosen']); ?></th>
                    <th width="50%" align="left">
                        <?php foreach ($item['matkul'] as $idx => $mk) : ?>
                            <?php if ($idx > 0) echo "<br><br>"; ?>
                            <a href="ruang_kelas_matematika.php?matkul=<?= urlencode($mk); ?>">
                                <?= htmlspecialchars($mk); ?>
                            </a>
                        <?php endforeach; ?>
                    </th>
                </tr>
            </thead>
        </table>
        <br>
    <?php endforeach; ?>

</body>
</html>
