<?php
session_start();
require 'koneksi.php';

$db = $db ?? $koneksi ?? null;

if (!$db) {
    die("Koneksi database tidak ditemukan. Periksa koneksi.php.");
}

// ===============================
// CEK LOGIN DAN ROLE
// ===============================
$role = $_SESSION['role'] ?? '';

if ($role === '' && isset($_SESSION['admin'])) {
    $role = is_array($_SESSION['admin'])
        ? ($_SESSION['admin']['role'] ?? 'admin')
        : 'admin';
}

$loginAdmin = isset($_SESSION['id_admin']) || isset($_SESSION['admin']);
$loginAnggota = isset($_SESSION['id_anggota']) || isset($_SESSION['anggota']);

if (
    ($role === 'anggota' && !$loginAnggota) ||
    (in_array($role, ['super_admin', 'admin', 'petugas']) && !$loginAdmin) ||
    !in_array($role, ['super_admin', 'admin', 'petugas', 'anggota'])
) {
    header("Location: login.php");
    exit;
}

$namaPengguna = $_SESSION['username'] ?? '';

if ($namaPengguna === '' && isset($_SESSION['admin'])) {
    $namaPengguna = is_array($_SESSION['admin'])
        ? ($_SESSION['admin']['username'] ?? 'Pengguna')
        : $_SESSION['admin'];
}

if ($namaPengguna === '' && isset($_SESSION['anggota'])) {
    $namaPengguna = is_array($_SESSION['anggota'])
        ? ($_SESSION['anggota']['nama'] ?? 'Anggota')
        : $_SESSION['anggota'];
}

if ($namaPengguna === '') {
    $namaPengguna = $_SESSION['nama'] ?? 'Pengguna';
}

$bolehKelola = in_array($role, ['super_admin', 'admin', 'petugas']);

// ===============================
// HAPUS DATA BUKU
// ===============================
if (isset($_GET['hapus']) && $bolehKelola) {
    $id = (int) $_GET['hapus'];

    $stmt = mysqli_prepare($db, "DELETE FROM buku WHERE id_buku = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    header("Location: buku.php");
    exit;
}

// ===============================
// TAMBAH DATA BUKU
// ===============================
$pesan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_buku']) && $bolehKelola) {
    $judul = trim($_POST['judul'] ?? '');
    $penulis = trim($_POST['penulis'] ?? '');
    $stok = (int) ($_POST['stok'] ?? 0);

    if ($judul === '' || $penulis === '' || $stok < 0) {
        $pesan = "Mohon isi data buku dengan benar.";
    } else {
        $stmt = mysqli_prepare(
            $db,
            "INSERT INTO buku (judul, penulis, stok) VALUES (?, ?, ?)"
        );

        mysqli_stmt_bind_param($stmt, "ssi", $judul, $penulis, $stok);

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            header("Location: buku.php?berhasil=1");
            exit;
        } else {
            $pesan = "Gagal menambahkan buku: " . mysqli_error($db);
        }

        mysqli_stmt_close($stmt);
    }
}

if (isset($_GET['berhasil'])) {
    $pesan = "Data buku berhasil ditambahkan.";
}

// ===============================
// AMBIL DATA BUKU
// ===============================
$cari = trim($_GET['cari'] ?? '');

if ($cari !== '') {
    $kata = "%{$cari}%";
    $stmt = mysqli_prepare(
        $db,
        "SELECT * FROM buku WHERE judul LIKE ? OR penulis LIKE ? ORDER BY id_buku DESC"
    );
    mysqli_stmt_bind_param($stmt, "ss", $kata, $kata);
    mysqli_stmt_execute($stmt);
    $hasil = mysqli_stmt_get_result($stmt);
} else {
    $hasil = mysqli_query($db, "SELECT * FROM buku ORDER BY id_buku DESC");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Data Buku - Perpustakaan Digital</title>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #f1f5f9;
    color: #1e293b;
}

.layout {
    display: flex;
    min-height: 100vh;
}

/* SIDEBAR */
.sidebar {
    width: 250px;
    background: linear-gradient(180deg, #101d45, #243b78);
    color: white;
    padding: 25px 15px;
    flex-shrink: 0;
}

.logo {
    text-align: center;
    padding: 10px 5px 30px;
}

.logo i {
    font-size: 35px;
    margin-bottom: 10px;
}

.logo h2 {
    font-size: 19px;
}

.logo p {
    font-size: 11px;
    margin-top: 5px;
    color: #cbd5e1;
}

.menu-item {
    display: flex;
    align-items: center;
    gap: 13px;
    color: #e2e8f0;
    text-decoration: none;
    padding: 14px 15px;
    margin-bottom: 7px;
    border-radius: 9px;
    transition: .2s;
}

.menu-item i {
    width: 20px;
    text-align: center;
}

.menu-item:hover,
.menu-item.active {
    background: #3b82f6;
    color: white;
}

/* KONTEN */
.main {
    flex: 1;
    padding: 30px;
    min-width: 0;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 25px;
}

.header h1 {
    color: #172554;
    font-size: 27px;
}

.user-info {
    background: white;
    padding: 12px 18px;
    border-radius: 10px;
    box-shadow: 0 2px 8px #0000000d;
    font-size: 13px;
}

.banner {
    background: linear-gradient(120deg, #1e40af, #3b82f6);
    color: white;
    padding: 25px;
    border-radius: 15px;
    margin-bottom: 25px;
}

.banner h2 {
    margin-bottom: 8px;
}

.panel {
    background: white;
    border-radius: 14px;
    padding: 22px;
    margin-bottom: 25px;
    box-shadow: 0 3px 12px #0000000b;
}

.panel h3 {
    color: #172554;
    margin-bottom: 18px;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 15px;
}

input {
    width: 100%;
    padding: 12px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    outline: none;
}

input:focus {
    border-color: #2563eb;
}

.btn {
    border: none;
    padding: 12px 17px;
    border-radius: 8px;
    cursor: pointer;
    color: white;
    background: #2563eb;
    text-decoration: none;
    display: inline-block;
}

.btn:hover {
    opacity: .9;
}

.btn-hapus {
    background: #dc2626;
    padding: 8px 11px;
    font-size: 12px;
}

.search {
    display: flex;
    gap: 10px;
    margin-bottom: 18px;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 550px;
}

th {
    background: #172554;
    color: white;
    padding: 14px;
    text-align: left;
}

td {
    padding: 13px;
    border-bottom: 1px solid #e2e8f0;
}

tr:hover td {
    background: #f8fafc;
}

.alert {
    padding: 13px;
    border-radius: 8px;
    background: #dcfce7;
    color: #166534;
    margin-bottom: 15px;
}

@media(max-width: 800px) {
    .sidebar {
        width: 190px;
    }

    .main {
        padding: 18px;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }
}

@media(max-width: 550px) {
    .layout {
        flex-direction: column;
    }

    .sidebar {
        width: 100%;
    }

    .main {
        padding: 15px;
    }
}
</style>
</head>

<body>

<div class="layout">

<!-- ================= SIDEBAR ================= -->
<aside class="sidebar">

    <div class="logo">
        <i class="fas fa-book-open"></i>
        <h2>Perpustakaan Digital</h2>
        <p>SMKN 1 Depok</p>
    </div>

    <?php if ($bolehKelola): ?>

        <a href="dashboard.php" class="menu-item">
            <i class="fas fa-home"></i>
            <span>Dashboard</span>
        </a>

        <a href="buku.php" class="menu-item active">
            <i class="fas fa-book"></i>
            <span>Data Buku</span>
        </a>


        <a href="pinjam.php" class="menu-item">
            <i class="fas fa-book-reader"></i>
            <span>Peminjaman</span>
        </a>

        <a href="kembali.php" class="menu-item">
            <i class="fas fa-undo"></i>
            <span>Pengembalian</span>
        </a>

        <a href="detail_peminjaman.php" class="menu-item">
            <i class="fas fa-list-alt"></i>
            <span>Detail Peminjaman</span>
        </a>

    <?php else: ?>

        <a href="buku.php" class="menu-item active">
            <i class="fas fa-book"></i>
            <span>Data Buku</span>
        </a>

        <a href="pinjam.php" class="menu-item">
            <i class="fas fa-book-reader"></i>
            <span>Pinjam Buku</span>
        </a>

        <a href="riwayat.php" class="menu-item">
            <i class="fas fa-history"></i>
            <span>Riwayat Peminjaman</span>
        </a>

    <?php endif; ?>

    <a href="logout.php" class="menu-item">
        <i class="fas fa-sign-out-alt"></i>
        <span>Logout</span>
    </a>

</aside>

<!-- ================= KONTEN UTAMA ================= -->
<main class="main">

    <div class="header">
        <h1><i class="fas fa-book"></i> Data Buku</h1>

        <div class="user-info">
            <i class="fas fa-user-circle"></i>
            <?= htmlspecialchars($namaPengguna) ?>
            |
            <?= htmlspecialchars(ucwords(str_replace('_', ' ', $role))) ?>
        </div>
    </div>

    <div class="banner">
        <h2>Data Buku Perpustakaan</h2>
        <p>Kelola dan lihat koleksi buku Perpustakaan Digital SMKN 1 Depok.</p>
    </div>

    <?php if ($pesan !== ''): ?>
        <div class="alert">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <!-- FORM TAMBAH BUKU -->
    <?php if ($bolehKelola): ?>
    <section class="panel">
        <h3><i class="fas fa-plus-circle"></i> Tambah Data Buku</h3>

        <form method="POST">
            <div class="form-grid">

                <input type="text"
                       name="judul"
                       placeholder="Masukkan Judul Buku"
                       required>

                <input type="text"
                       name="penulis"
                       placeholder="Masukkan Nama Penulis"
                       required>

                <input type="number"
                       name="stok"
                       placeholder="Masukkan Stok Buku"
                       min="0"
                       required>

            </div>

            <br>

            <button type="submit" name="tambah_buku" class="btn">
                <i class="fas fa-save"></i> Simpan Buku
            </button>
        </form>
    </section>
    <?php endif; ?>

    <!-- TABEL DATA BUKU -->
    <section class="panel">

        <h3><i class="fas fa-table"></i> Daftar Koleksi Buku</h3>

        <form method="GET" class="search">
            <input type="text"
                   name="cari"
                   placeholder="Cari judul atau penulis buku..."
                   value="<?= htmlspecialchars($cari) ?>">

            <button type="submit" class="btn">
                <i class="fas fa-search"></i> Cari
            </button>

            <a href="buku.php" class="btn">
                Reset
            </a>
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>ID Buku</th>
                        <th>Judul Buku</th>
                        <th>Penulis</th>
                        <th>Stok</th>

                        <?php if ($bolehKelola): ?>
                            <th>Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>

                <tbody>

                <?php if ($hasil && mysqli_num_rows($hasil) > 0): ?>

                    <?php $no = 1; ?>

                    <?php while ($buku = mysqli_fetch_assoc($hasil)): ?>
                        <tr>
                            <td><?= $no++ ?></td>

                            <td>
                                <?= htmlspecialchars($buku['id_buku']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($buku['judul']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($buku['penulis']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($buku['stok']) ?>
                            </td>

                            <?php if ($bolehKelola): ?>
                                <td>
                                    <a
                                        href="buku.php?hapus=<?= (int)$buku['id_buku'] ?>"
                                        class="btn btn-hapus"
                                        onclick="return confirm('Yakin ingin menghapus buku ini?')">

                                        <i class="fas fa-trash"></i>
                                        Hapus
                                    </a>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="<?= $bolehKelola ? 6 : 5 ?>"
                            style="text-align:center">
                            Belum ada data buku.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>
        </div>

    </section>

</main>
</div>

</body>
</html>

<?php
if (isset($stmt) && $stmt instanceof mysqli_stmt) {
    mysqli_stmt_close($stmt);
}
?>