<?php
session_start();
require_once 'koneksi.php';

$db = $conn ?? $koneksi ?? null;

if (!$db instanceof mysqli) {
    die("Koneksi database tidak ditemukan. Periksa koneksi.php.");
}

if (isset($_SESSION['role'])) {
    header("Location: dashboard.php");
    exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = strtolower(trim($_POST['role'] ?? ''));

    $roleDiizinkan = [
        'super_admin',
        'admin',
        'petugas',
        'anggota'
    ];

    if ($username === '' || $password === '' || $role === '') {
        $error = "Semua kolom wajib diisi.";

    } elseif (!in_array($role, $roleDiizinkan, true)) {
        $error = "Pilihan role tidak valid.";

    } elseif (in_array($role, ['super_admin', 'admin', 'petugas'], true)) {

        $stmt = $db->prepare("
            SELECT id_admin, username, password, role
            FROM admin
            WHERE username = ?
            LIMIT 1
        ");

        $stmt->bind_param("s", $username);
        $stmt->execute();

        $result = $stmt->get_result();
        $data = $result->fetch_assoc();

        $stmt->close();

        if (!$data) {
            $error = "Username admin tidak ditemukan.";

        } elseif (!password_verify($password, $data['password'])) {
            $error = "Password admin tidak cocok.";

        } elseif (strtolower(trim($data['role'])) !== $role) {
            $error = "Role yang dipilih tidak sesuai.";

        } else {
            session_regenerate_id(true);

            $_SESSION['id_admin'] = $data['id_admin'];
            $_SESSION['username'] = $data['username'];
            $_SESSION['role'] = $role;

            if ($role === 'super_admin') {
                $_SESSION['super_admin'] = $data['username'];
            } elseif ($role === 'admin') {
                $_SESSION['admin'] = $data['username'];
            } else {
                $_SESSION['petugas'] = $data['username'];
            }

            header("Location: dashboard.php");
            exit;
        }

    } elseif ($role === 'anggota') {

        $stmt = $db->prepare("
            SELECT id_anggota, nama, kelas, no_hp,
                   username, password
            FROM anggota
            WHERE username = ?
            LIMIT 1
        ");

        $stmt->bind_param("s", $username);
        $stmt->execute();

        $result = $stmt->get_result();
        $data = $result->fetch_assoc();

        $stmt->close();

        if (!$data) {
            $error = "Username anggota tidak ditemukan.";

        } elseif (!password_verify($password, $data['password'])) {
            $error = "Password anggota tidak cocok.";

        } else {
            session_regenerate_id(true);

            $_SESSION['id_anggota'] = $data['id_anggota'];
            $_SESSION['username'] = $data['username'];
            $_SESSION['nama'] = $data['nama'];
            $_SESSION['kelas'] = $data['kelas'];
            $_SESSION['role'] = 'anggota';
            $_SESSION['anggota'] = true;

            header("Location: dashboard.php");
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Login Perpustakaan Digital</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 20px;
    font-family: Arial, sans-serif;
    background: linear-gradient(135deg, #101d45, #243b78);
}

.container {
    background: white;
    width: 100%;
    max-width: 420px;
    padding: 35px;
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0,0,0,.25);
}

h2 {
    text-align: center;
    color: #172957;
    margin-bottom: 8px;
}

.subtitle {
    text-align: center;
    color: #777;
    margin-bottom: 25px;
}

label {
    display: block;
    margin-top: 15px;
    margin-bottom: 7px;
    color: #172957;
    font-weight: bold;
}

input, select {
    width: 100%;
    padding: 12px;
    border: 1px solid #ccc;
    border-radius: 7px;
    font-size: 14px;
}

button {
    width: 100%;
    padding: 13px;
    margin-top: 25px;
    border: none;
    border-radius: 7px;
    background: #172957;
    color: white;
    font-size: 15px;
    font-weight: bold;
    cursor: pointer;
}

button:hover {
    background: #304d91;
}

.error {
    background: #ffe5e5;
    color: #b00020;
    padding: 11px;
    border-radius: 7px;
    margin-bottom: 15px;
    font-size: 14px;
}

.back {
    display: block;
    text-align: center;
    margin-top: 20px;
    color: #243b78;
    text-decoration: none;
}
</style>
</head>

<body>

<div class="container">

    <h2>📚 Login Perpustakaan</h2>
    <p class="subtitle">SMK Negeri 1 Depok</p>

    <?php if ($error !== ''): ?>
        <div class="error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <label>Username</label>
        <input
            type="text"
            name="username"
            placeholder="Masukkan username"
            required
        >

        <label>Password</label>
        <input
            type="password"
            name="password"
            placeholder="Masukkan password"
            required
        >

        <label>Login Sebagai</label>

        <select name="role" required>
            <option value="">-- Pilih Role --</option>
            <option value="super_admin">Super Admin</option>
            <option value="admin">Admin</option>
            <option value="petugas">Petugas</option>
            <option value="anggota">Anggota</option>
        </select>

        <button type="submit" name="login">LOGIN</button>

    </form>

    <a href="index.php" class="back">
        Kembali ke Halaman Utama
    </a>

</div>

</body>
</html>