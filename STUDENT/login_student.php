<?php
session_start();
require '../koneksi.php';
/** @var mysqli $conn */

if (isset($_SESSION['role']) && $_SESSION['role'] === 'student') {
    header("Location: halaman_student.php");
    exit;
}

$error = '';

if (isset($_POST['login'])) {
    $nim      = mysqli_real_escape_string($conn, trim($_POST['nim']));
    $password = mysqli_real_escape_string($conn, trim($_POST['password']));

    $query = mysqli_query($conn, "SELECT * FROM mahasiswa WHERE nim = '$nim' AND password = '$password' LIMIT 1");

    if (mysqli_num_rows($query) === 1) {
        $data = mysqli_fetch_assoc($query);
        $_SESSION['role']  = 'student';
        $_SESSION['nim']   = $data['nim'];
        $_SESSION['nama']  = $data['nama'];
        $_SESSION['prodi'] = $data['prodi'];

        header("Location: halaman_student.php");
        exit;
    } else {
        $error = "NIM atau Password Mahasiswa salah!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Mahasiswa - ITTS</title>
</head>
<body>

    <h1 align="center">Institut Teknologi Tangerang Selatan</h1>
    <h3 align="center">Login Mahasiswa (Student)</h3>

    <?php if ($error !== '') : ?>
        <p align="center" style="color: red;"><b><?= htmlspecialchars($error); ?></b></p>
    <?php endif; ?>

    <form action="" method="post">
        <p align="center">
            NIM <input type="text" name="nim" placeholder="Contoh: 1002260023" required>
        </p>
        <br>
        <p align="center">
            Password <input type="password" name="password" placeholder="Masukkan password (12345)" required>
        </p>
        <br>
        <p align="center">
            <input type="submit" name="login" value="Login">
        </p>
    </form>

    <br>
    <p align="center"><a href="../ADMIN/login_admin.php">Login Admin</a></p>
    <p align="center"><a href="../DOSEN/login_dosen.php">Login Dosen</a></p>

</body>
</html>
