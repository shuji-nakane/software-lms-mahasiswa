<?php
session_start();
require '../koneksi.php';
/** @var mysqli $conn */

// Jika dosen sudah login, langsung arahkan ke halaman utama dosen
if (isset($_SESSION['role']) && $_SESSION['role'] === 'dosen') {
    header("Location: halaman_utama_dosen.php");
    exit;
}

$error = "";

// Proses saat tombol Login ditekan
if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($conn, $_POST['nama']);
    $kelas    = mysqli_real_escape_string($conn, $_POST['kelas']);
    $password = $_POST['pass'];

    // Cek akun dosen di tabel users
    $query = mysqli_query($conn, "SELECT * FROM users WHERE username = '$username' AND role = 'dosen'");

    if (mysqli_num_rows($query) === 1) {
        $user = mysqli_fetch_assoc($query);

        // Cek password (mendukung password teks biasa maupun password_hash)
        if ($password === $user['password'] || password_verify($password, $user['password'])) {
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role']     = $user['role'];
            $_SESSION['kelas']    = $kelas;

            header("Location: halaman_utama_dosen.php");
            exit;
        } else {
            $error = "Password salah!";
        }
    } else {
        $error = "Nama dosen tidak ditemukan!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Dosen - Institut Teknologi Tangerang Selatan</title>
</head>
<body>

    <h1 align="center">Institut Teknologi Tangerang Selatan</h1>
    <h3 align="center">Login Dosen</h3>

    <?php if (!empty($error)) : ?>
        <p align="center" style="color: red;"><?= $error; ?></p>
    <?php endif; ?>

    <form action="" method="post">
        <p align="center">
            Nama Dosen <input type="text" name="nama" required>
        </p>
        <br>
        <p align="center">
        <select name="kelas" id="kelas" required>
            <option value="">-- Pilih Kelas --</option>
            <option value="IF-01">IF-01</option>
            <option value="TI-01">TI-01</option>
            <option value="B Eksekutif">B Eksekutif</option>
        </select>
        </p>
        <br>
        <p align="center">
            Password <input type="password" name="pass" required>
        </p>
        <br>
        <p align="center">
            <input type="submit" name="login" value="Login">
        </p>
    </form>

    <br>
    <p align="center"><a href="../STUDENT/login_student.php">Login Mahasiswa</a></p>
    <p align="center"><a href="../ADMIN/login_admin.php">Login Admin</a></p>

</body>
</html>
