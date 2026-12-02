<?php
session_start();

// Ambil role pengguna
$role = strtolower(trim($_SESSION['role'] ?? ''));

// Daftar role yang diizinkan
$roleDiizinkan = [
    'super_admin',
    'admin',
    'petugas',
    'anggota'
];

// Jika sudah login dan role valid
if (in_array($role, $roleDiizinkan, true)) {
    header("Location: dashboard.php");
    exit;
}

// Jika session tidak valid, hapus session login
if ($role !== '') {
    session_unset();
    session_destroy();
    session_start();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Perpustakaan Digital SMKN 1 Depok</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: linear-gradient(135deg, #101d45, #243b78);
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 20px;
}

.container {
    width: 100%;
    max-width: 850px;
    background: white;
    border-radius: 18px;
    padding: 50px 30px;
    text-align: center;
    box-shadow: 0 12px 35px rgba(0,0,0,.25);
}

.logo {
    font-size: 65px;
    margin-bottom: 15px;
}

h1 {
    color: #172957;
    margin-bottom: 12px;
    font-size: 30px;
}

h2 {
    color: #243b78;
    font-size: 19px;
    margin-bottom: 20px;
}

p {
    color: #666;
    line-height: 1.7;
    font-size: 15px;
}

.btn {
    display: inline-block;
    margin-top: 25px;
    padding: 14px 35px;
    background: #172957;
    color: white;
    text-decoration: none;
    border-radius: 8px;
    font-weight: bold;
    transition: .3s;
}

.btn:hover {
    background: #304d91;
    transform: translateY(-2px);
}

.footer {
    margin-top: 35px;
    color: #999;
    font-size: 12px;
}

@media (max-width: 600px) {
    .container {
        padding: 35px 20px;
    }

    h1 {
        font-size: 24px;
    }

    h2 {
        font-size: 16px;
    }
}
</style>
</head>

<body>

<div class="container">

    <div class="logo">📚</div>

    <h1>Perpustakaan Digital</h1>

    <h2>SMK Negeri 1 Depok</h2>

    <p>
        Selamat datang di website Perpustakaan Digital SMKN 1 Depok.
        Website ini digunakan untuk membantu pengelolaan data buku,
        anggota, peminjaman, pengembalian, dan transaksi perpustakaan.
    </p>

    <p>
        Silakan masuk menggunakan akun yang telah terdaftar.
    </p>

    <a href="login.php" class="btn">
        MASUK SEKARANG
    </a>

    <div class="footer">
        © 2026 Perpustakaan Digital SMKN 1 Depok
    </div>

</div>

</body>
</html>