<?php
session_start();
require 'koneksi.php';

$db = $db ?? $koneksi ?? null;

if (!$db) {
    die("Koneksi database tidak ditemukan. Periksa koneksi.php.");
}

// =====================================
// CEK LOGIN DAN ROLE
// =====================================
$role = $_SESSION['role'] ?? '';

if ($role === '' && isset($_SESSION['admin'])) {
    $role = is_array($_SESSION['admin'])
        ? ($_SESSION['admin']['role'] ?? 'admin')
        : 'admin';
}

$bolehKelola = in_array(
    $role,
    ['super_admin', 'admin', 'petugas'],
    true
);

if (!$bolehKelola) {
    header("Location: login.php");
    exit;
}

// =====================================
// MENGAMBIL DETAIL PEMINJAMAN
// SATU BARIS UNTUK SATU TRANSAKSI
// =====================================
$query = "
    SELECT
        p.id_pinjam,
        a.nama,
        a.kelas,
        a.no_hp,
        p.tanggal_pinjam,
        p.tanggal_kembali,
        p.status,

        COALESCE(SUM(dp.jumlah), 0) AS total_buku,

        GROUP_CONCAT(
            CONCAT(
                b.id_buku,
                ' - ',
                b.judul,
                ' (',
                dp.jumlah,
                ' buku)'
            )
            ORDER BY b.judul ASC
            SEPARATOR ', '
        ) AS daftar_buku

    FROM peminjaman p

    INNER JOIN anggota a
        ON p.id_anggota = a.id_anggota

    LEFT JOIN detail_peminjaman dp
        ON p.id_pinjam = dp.id_pinjam

    LEFT JOIN buku b
        ON dp.id_buku = b.id_buku

    GROUP BY
        p.id_pinjam,
        a.nama,
        a.kelas,
        a.no_hp,
        p.tanggal_pinjam,
        p.tanggal_kembali,
        p.status

    ORDER BY p.id_pinjam DESC
";

$result = mysqli_query($db, $query);

if (!$result) {
    die("Query gagal: " . mysqli_error($db));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Detail Peminjaman</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f2f5fc;
    color: #26334d;
}

/* SIDEBAR */
.sidebar {
    width: 250px;
    height: 100vh;
    position: fixed;
    top: 0;
    left: 0;
    padding: 25px 18px;
    background: linear-gradient(180deg, #101d45, #243b78);
    color: white;
    overflow-y: auto;
}

.logo {
    text-align: center;
    padding-bottom: 25px;
    border-bottom: 1px solid rgba(255,255,255,.2);
}

.logo h2 {
    font-size: 19px;
    margin-bottom: 5px;
}

.logo p {
    font-size: 12px;
    margin: 0;
    color: #d6def5;
}

.menu {
    margin-top: 25px;
}

.menu a {
    display: block;
    color: white;
    text-decoration: none;
    padding: 13px;
    margin-bottom: 8px;
    border-radius: 8px;
    font-size: 14px;
    transition: .3s;
}

.menu a:hover,
.menu a.active {
    background: #405a9e;
}

/* CONTENT */
.content {
    margin-left: 250px;
    padding: 30px;
}

.header {
    margin-bottom: 25px;
}

.header h1 {
    color: #172957;
    margin-bottom: 8px;
    font-size: 26px;
}

.header p {
    color: #71809e;
    margin: 0;
}

/* CARD */
.card {
    background: white;
    padding: 22px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,.06);
    overflow-x: auto;
}

.card h2 {
    color: #1d3470;
    margin-top: 0;
    margin-bottom: 18px;
    font-size: 20px;
}

/* TABLE */
table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1050px;
}

th {
    background: #172957;
    color: white;
    padding: 14px;
    text-align: left;
    font-size: 13px;
    white-space: nowrap;
}

td {
    padding: 13px;
    border-bottom: 1px solid #e6eaf2;
    font-size: 13px;
    color: #333;
    vertical-align: top;
}

tbody tr:hover {
    background: #f8faff;
}

.daftar-buku {
    min-width: 220px;
    max-width: 350px;
    line-height: 1.7;
}

.kosong {
    text-align: center;
    padding: 25px;
    color: #777;
}

/* STATUS */
.status {
    display: inline-block;
    padding: 6px 11px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
    white-space: nowrap;
}

.dipinjam {
    background: #fff0cc;
    color: #9a6500;
}

.dikembalikan {
    background: #d9f5e4;
    color: #167342;
}

.lainnya {
    background: #e8eaf0;
    color: #555;
}

/* RESPONSIVE */
@media (max-width: 768px) {
    .sidebar {
        width: 100%;
        height: auto;
        position: relative;
    }

    .content {
        margin-left: 0;
        padding: 15px;
    }

    .logo {
        padding-bottom: 15px;
    }

    .menu {
        margin-top: 15px;
    }
}
</style>
</head>

<body>

<!-- SIDEBAR -->
<div class="sidebar">

    <div class="logo">
        <h2>📚 Perpustakaan Digital</h2>
        <p>SMKN 1 Depok</p>
    </div>

    <div class="menu">
        <a href="dashboard.php">🏠 Dashboard</a>

        <a href="buku.php">📚 Data Buku</a>


        <a href="pinjam.php">📖 Peminjaman</a>

        <a href="kembali.php">📥 Pengembalian</a>

        <a href="detail_peminjaman.php" class="active">
            📋 Detail Peminjaman
        </a>

        <a href="logout.php">🚪 Logout</a>
    </div>

</div>

<!-- CONTENT -->
<div class="content">

    <div class="header">
        <h1>Detail Peminjaman</h1>
        <p>
            Informasi anggota dan daftar buku dalam setiap transaksi
            peminjaman Perpustakaan Digital SMKN 1 Depok.
        </p>
    </div>

    <div class="card">

        <h2>📋 Data Detail Transaksi Peminjaman</h2>

        <table>

            <thead>
                <tr>
                    <th>ID Peminjaman</th>
                    <th>Nama Anggota</th>
                    <th>Kelas</th>
                    <th>No. HP</th>
                    <th>Daftar Buku</th>
                    <th>Jumlah Buku</th>
                    <th>Tanggal Pinjam</th>
                    <th>Tanggal Kembali</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>

            <?php if (mysqli_num_rows($result) > 0): ?>

                <?php while ($row = mysqli_fetch_assoc($result)): ?>

                    <?php
                    $status = $row['status'] ?? '';
                    $classStatus = 'lainnya';

                    if ($status === 'Dipinjam') {
                        $classStatus = 'dipinjam';
                    } elseif ($status === 'Dikembalikan') {
                        $classStatus = 'dikembalikan';
                    }
                    ?>

                    <tr>

                        <td>
                            <?= htmlspecialchars($row['id_pinjam']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($row['nama'] ?? '-') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($row['kelas'] ?? '-') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($row['no_hp'] ?? '-') ?>
                        </td>

                        <td class="daftar-buku">
                            <?= htmlspecialchars($row['daftar_buku'] ?? '-') ?>
                        </td>

                        <td>
                            <?= (int) $row['total_buku'] ?> Buku
                        </td>

                        <td>
                            <?= htmlspecialchars($row['tanggal_pinjam'] ?? '-') ?>
                        </td>

                        <td>
                            <?= !empty($row['tanggal_kembali'])
                                ? htmlspecialchars($row['tanggal_kembali'])
                                : '-' ?>
                        </td>

                        <td>
                            <span class="status <?= $classStatus ?>">
                                <?= htmlspecialchars($status ?: 'Tidak diketahui') ?>
                            </span>
                        </td>

                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="9" class="kosong">
                        Belum ada data peminjaman.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

</body>
</html>