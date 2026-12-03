<?php
session_start();
require '../koneksi.php';
/** @var mysqli $conn */

// --- CEK APAKAH MODE UBAH (ADA PARAMETER ?nim= DI URL) ---
$is_edit = false;
$data = [
    'nim' => '',
    'nama' => '',
    'no_hp' => '',
    'prodi' => 'IF',
    'status' => 'Hadir',
    'dosen' => '',
    'mata_kuliah' => '',
    'tanggal' => date('Y-m-d'),
    'waktu_masuk' => '',
    'keterangan' => ''
];

if (isset($_GET['nim'])) {
    $is_edit = true;
    $nim_edit = mysqli_real_escape_string($conn, $_GET['nim']);
    $q_edit = mysqli_query($conn, "SELECT m.nim, m.nama, m.no_hp, m.prodi, 
                                          a.status, a.dosen, a.mata_kuliah, a.tanggal, a.waktu_masuk, a.keterangan
                                   FROM mahasiswa m
                                   LEFT JOIN absensi a ON m.nim = a.nim
                                   WHERE m.nim = '$nim_edit'");
    if ($row = mysqli_fetch_assoc($q_edit)) {
        $data = array_merge($data, array_filter($row, fn($v) => $v !== null));
    }
}

// --- PROSES SIMPAN DATA (TAMBAH ATAU UBAH) ---
if (isset($_POST['simpan'])) {
    $nim         = mysqli_real_escape_string($conn, $_POST['nim']);
    $nama        = mysqli_real_escape_string($conn, $_POST['nama']);
    $no_hp       = mysqli_real_escape_string($conn, $_POST['no_hp']);
    $prodi       = mysqli_real_escape_string($conn, $_POST['prodi']);
    $tanggal     = mysqli_real_escape_string($conn, $_POST['tanggal']);
    $waktu_masuk = mysqli_real_escape_string($conn, $_POST['waktu_masuk']);
    $status      = mysqli_real_escape_string($conn, $_POST['status']);
    $dosen       = mysqli_real_escape_string($conn, $_POST['dosen']);
    $mata_kuliah = mysqli_real_escape_string($conn, $_POST['mata_kuliah']);
    $keterangan  = mysqli_real_escape_string($conn, $_POST['keterangan']);

    // 1. Cek apakah NIM sudah ada di tabel mahasiswa
    $cek_mhs = mysqli_query($conn, "SELECT nim FROM mahasiswa WHERE nim = '$nim'");
    if (mysqli_num_rows($cek_mhs) > 0) {
        mysqli_query($conn, "UPDATE mahasiswa SET nama='$nama', no_hp='$no_hp', prodi='$prodi' WHERE nim='$nim'");
    } else {
        mysqli_query($conn, "INSERT INTO mahasiswa (nim, nama, no_hp, prodi) VALUES ('$nim', '$nama', '$no_hp', '$prodi')");
    }

    // 2. Cek apakah data absensi mahasiswa ini sudah ada
    $cek_absen = mysqli_query($conn, "SELECT id FROM absensi WHERE nim = '$nim'");
    $waktu_sql = empty($waktu_masuk) ? "NULL" : "'$waktu_masuk'";

    if (mysqli_num_rows($cek_absen) > 0) {
        mysqli_query($conn, "UPDATE absensi SET 
            status='$status', dosen='$dosen', mata_kuliah='$mata_kuliah', 
            tanggal='$tanggal', waktu_masuk=$waktu_sql, keterangan='$keterangan' 
            WHERE nim='$nim'");
    } else {
        mysqli_query($conn, "INSERT INTO absensi (nim, status, dosen, mata_kuliah, tanggal, waktu_masuk, keterangan) 
            VALUES ('$nim', '$status', '$dosen', '$mata_kuliah', '$tanggal', $waktu_sql, '$keterangan')");
    }

    echo "<script>alert('Data berhasil disimpan!'); window.location='halaman_admin.php';</script>";
    exit;
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login_admin.php");
    exit;
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $is_edit ? 'Ubah Data Mahasiswa' : 'Tambah Data Mahasiswa'; ?></title>
</head>
<body>

  <a href="halaman_admin.php">Kembali</a>
  <br><br>

  <form action="" method="post">
    <fieldset>
      <legend><?= $is_edit ? 'Ubah Data' : 'Tambah Data'; ?></legend>

      <label for="nama">Nama:</label><br>
      <input type="text" id="nama" name="nama" placeholder="Nama lengkap" value="<?= htmlspecialchars($data['nama']); ?>" required><br><br>

      <label for="nim">NIM:</label><br>
      <input type="text" id="nim" name="nim" placeholder="Nomor Induk Mahasiswa" value="<?= htmlspecialchars($data['nim']); ?>" <?= $is_edit ? 'readonly' : 'required'; ?>><br><br>

      <label for="no_hp">Nomer HP:</label><br>
      <input type="text" id="no_hp" name="no_hp" placeholder="Nomer HP" value="<?= htmlspecialchars($data['no_hp']); ?>"><br><br>

      <label for="prodi">Program Studi:</label><br>
      <select id="prodi" name="prodi">
        <option value="IF" <?= ($data['prodi'] == 'IF') ? 'selected' : ''; ?>>IF (Informatika)</option>
        <option value="TI" <?= ($data['prodi'] == 'TI') ? 'selected' : ''; ?>>TI (Teknik Industri / Teknologi Informasi)</option>
        <option value="SI" <?= ($data['prodi'] == 'SI') ? 'selected' : ''; ?>>SI (Sistem Informasi)</option>
      </select><br><br>

      <label for="dosen">Dosen:</label><br>
      <input type="text" id="dosen" name="dosen" placeholder="Nama Dosen" value="<?= htmlspecialchars($data['dosen']); ?>"><br><br>

      <label for="mata_kuliah">Mata Kuliah:</label><br>
      <input type="text" id="mata_kuliah" name="mata_kuliah" placeholder="Nama Mata Kuliah" value="<?= htmlspecialchars($data['mata_kuliah']); ?>"><br><br>

      <label for="tanggal">Tanggal:</label>
      <input type="date" id="tanggal" name="tanggal" value="<?= htmlspecialchars($data['tanggal']); ?>" required><br><br>

      <label for="waktu">Waktu:</label>
      <input type="time" id="waktu" name="waktu_masuk" value="<?= htmlspecialchars($data['waktu_masuk']); ?>"><br><br>

      <label>Status Kehadiran:</label><br>
      <input type="radio" id="hadir" name="status" value="Hadir" <?= ($data['status'] == 'Hadir') ? 'checked' : ''; ?>>
      <label for="hadir">Hadir</label><br>

      <input type="radio" id="sakit" name="status" value="Sakit" <?= ($data['status'] == 'Sakit') ? 'checked' : ''; ?>>
      <label for="sakit">Sakit</label><br>

      <input type="radio" id="izin" name="status" value="Izin" <?= ($data['status'] == 'Izin') ? 'checked' : ''; ?>>
      <label for="izin">Izin</label><br>

      <input type="radio" id="terlambat" name="status" value="Terlambat" <?= ($data['status'] == 'Terlambat') ? 'checked' : ''; ?>>
      <label for="terlambat">Terlambat</label><br>

      <input type="radio" id="alpha" name="status" value="Alpha" <?= ($data['status'] == 'Alpha') ? 'checked' : ''; ?>>
      <label for="alpha">Alpha</label><br><br>

      <label for="keterangan">Keterangan:</label><br>
      <textarea id="keterangan" name="keterangan" rows="4" cols="35" placeholder="Opsional"><?= htmlspecialchars($data['keterangan']); ?></textarea><br><br>

      <button type="submit" name="simpan">Simpan</button>
    </fieldset>
  </form>

</body>
</html>
