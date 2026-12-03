<?php
session_start();
require '../koneksi.php';
/** @var mysqli $conn */

if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    header("Location: halaman_admin.php");
    exit;
}

$error = '';

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($conn, trim($_POST['username']));
    $password = mysqli_real_escape_string($conn, trim($_POST['password']));

    $query = mysqli_query($conn, "SELECT * FROM users WHERE username = '$username' AND password = '$password' AND role = 'admin' LIMIT 1");

    if (mysqli_num_rows($query) === 1) {
        $data = mysqli_fetch_assoc($query);
        $_SESSION['role']     = 'admin';
        $_SESSION['username'] = $data['username'];

        header("Location: halaman_admin.php");
        exit;
    } else {
        $error = "Username atau Password Admin salah!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - ITTS</title>
</head>
<body>

    <h1 align="center">Institut Teknologi Tangerang Selatan</h1>
    <h3 align="center">Login Admin (Operator Kampus)</h3>

    <?php if ($error !== '') : ?>
        <p align="center" style="color: red;"><b><?= htmlspecialchars($error); ?></b></p>
    <?php endif; ?>

    <form action="" method="post">
        <p align="center">
            Username <input type="text" name="username" placeholder="Masukkan username" required>
        </p>
        <br>
        <p align="center">
            Password <input type="password" name="password" placeholder="Masukkan password" required>
        </p>
        <br>
        <p align="center">
            <input type="submit" name="login" value="Login">
        </p>
    </form>

    <br>
    <p align="center"><a href="../DOSEN/login_dosen.php">Login Dosen</a></p>
    <p align="center"><a href="../STUDENT/login_student.php">Login Mahasiswa</a></p>

</body>
</html>
