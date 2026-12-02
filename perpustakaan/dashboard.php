<?php
session_start();
require_once 'koneksi.php';

/* ===============================
   KONEKSI DATABASE
================================ */

$db = $conn ?? $koneksi ?? $db ?? null;

if (!$db || !($db instanceof mysqli)) {
    die("Koneksi database gagal. Periksa koneksi.php.");
}

/* ===============================
   CEK LOGIN DAN ROLE
================================ */

$role = $_SESSION['role'] ?? '';

if ($role === '' && isset($_SESSION['admin'])) {
    $role = is_array($_SESSION['admin'])
        ? ($_SESSION['admin']['role'] ?? 'admin')
        : 'admin';
}

$roleDiizinkan = [
    'super_admin',
    'admin',
    'petugas',
    'anggota'
];

if (!in_array($role, $roleDiizinkan, true)) {
    header("Location: login.php");
    exit;
}

// Pemeriksaan login admin dan petugas
if (in_array($role, ['super_admin', 'admin', 'petugas'], true)) {
    if (!isset($_SESSION['id_admin']) && !isset($_SESSION['admin'])) {
        header("Location: login.php");
        exit;
    }
}

// Pemeriksaan login anggota
if ($role === 'anggota') {
    $dataAnggota = $_SESSION['anggota'] ?? null;

    $idAnggota = $_SESSION['id_anggota'] ?? (
        is_array($dataAnggota)
            ? ($dataAnggota['id_anggota'] ?? 0)
            : 0
    );

    if ((int)$idAnggota <= 0) {
        header("Location: login.php");
        exit;
    }
}

/* ===============================
   NAMA PENGGUNA
================================ */

$nama = $_SESSION['nama'] ?? $_SESSION['username'] ?? 'Pengguna';

if ($nama === 'Pengguna' && isset($_SESSION['admin'])) {
    $nama = is_array($_SESSION['admin'])
        ? ($_SESSION['admin']['username'] ?? 'Admin')
        : $_SESSION['admin'];
}

function aman($nilai) {
    return htmlspecialchars(
        (string)($nilai ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

/* ===============================
   HITUNG DATA
================================ */

function jumlahData($db, $tabel) {
    $izin = ['buku', 'anggota', 'peminjaman'];

    if (!in_array($tabel, $izin, true)) {
        return 0;
    }

    try {
        $hasil = $db->query("
            SELECT COUNT(*) AS total
            FROM `$tabel`
        ");

        return (int)($hasil->fetch_assoc()['total'] ?? 0);

    } catch (Throwable $e) {
        return 0;
    }
}

$totalBuku = jumlahData($db, 'buku');
$totalAnggota = jumlahData($db, 'anggota');
$totalPeminjaman = jumlahData($db, 'peminjaman');

/* ===============================
   DATA BUKU TERBARU
================================ */

$bukuTerbaru = [];

try {
    $hasilBuku = $db->query("
        SELECT id_buku, judul, penulis, stok
        FROM buku
        ORDER BY id_buku DESC
        LIMIT 10
    ");

    while ($baris = $hasilBuku->fetch_assoc()) {
        $bukuTerbaru[] = $baris;
    }

} catch (Throwable $e) {
    $bukuTerbaru = [];
}

/* ===============================
   DETAIL TRANSAKSI TERBARU
================================ */

$transaksiTerbaru = [];
$errorTransaksi = '';

if ($role !== 'anggota') {
    try {
        $hasilTransaksi = $db->query("
            SELECT
                p.id_pinjam,
                a.nama,
                p.tanggal_pinjam,
                p.tanggal_kembali,
                p.status,

                GROUP_CONCAT(
                    CONCAT(
                        b.judul,
                        ' (',
                        dp.jumlah,
                        ' buku)'
                    )
                    ORDER BY b.judul
                    SEPARATOR ', '
                ) AS daftar_buku,

                COALESCE(SUM(dp.jumlah), 0) AS jumlah_buku

            FROM peminjaman p

            JOIN anggota a
                ON p.id_anggota = a.id_anggota

            LEFT JOIN detail_peminjaman dp
                ON p.id_pinjam = dp.id_pinjam

            LEFT JOIN buku b
                ON dp.id_buku = b.id_buku

            GROUP BY
                p.id_pinjam,
                a.nama,
                p.tanggal_pinjam,
                p.tanggal_kembali,
                p.status

            ORDER BY p.id_pinjam DESC
            LIMIT 20
        ");

        while ($baris = $hasilTransaksi->fetch_assoc()) {
            $transaksiTerbaru[] = $baris;
        }

    } catch (Throwable $e) {
        $errorTransaksi =
            "Data transaksi tidak dapat ditampilkan. Periksa struktur tabel database.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Dashboard Perpustakaan Digital</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #eef1f6;
    color: #26334d;
}

/* ===============================
   SIDEBAR
================================ */

.sidebar {
    position: fixed;
    top: 0;
    left: 0;
    width: 250px;
    height: 100vh;
    background: linear-gradient(180deg, #101d45, #243b78);
    color: white;
    padding: 20px 15px;
    z-index: 999;
    overflow-y: auto;
}

.logo {
    text-align: center;
    padding: 10px 5px 25px;
    border-bottom: 1px solid rgba(255,255,255,.2);
}

.logo-icon {
    font-size: 36px;
    margin-bottom: 8px;
}

.logo h2 {
    font-size: 18px;
    margin-bottom: 5px;
    line-height: 1.4;
}

.logo p {
    font-size: 12px;
    color: #d4def7;
}

/* ===============================
   NAVIGASI
================================ */

.menu {
    display: block;
    margin-top: 22px;
}

.menu a {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 12px 13px;
    margin-bottom: 7px;
    color: white;
    text-decoration: none;
    border-radius: 9px;
    font-size: 14px;
    font-weight: 600;
    transition: .25s;
}

.menu a:hover,
.menu a.active {
    background: #2698dc;
    box-shadow: 0 3px 8px rgba(0,0,0,.12);
}

.menu-icon {
    width: 20px;
    text-align: center;
    font-size: 16px;
}

/* ===============================
   KONTEN UTAMA
================================ */

.main {
    margin-left: 250px;
    padding: 25px 30px;
    min-height: 100vh;
}

/* ===============================
   HEADER
================================ */

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 22px;
}

.judul-halaman {
    display: flex;
    align-items: center;
    gap: 10px;
    color: #172b5c;
}

.judul-halaman .ikon {
    font-size: 25px;
}

.judul-halaman h2 {
    font-size: 23px;
}

.role {
    display: inline-block;
    padding: 9px 14px;
    background: #e4e8ef;
    color: #26334d;
    border-radius: 8px;
    font-size: 12px;
    font-weight: bold;
}

/* ===============================
   BANNER DASHBOARD
================================ */

.banner {
    background: linear-gradient(110deg, #1760cf, #0874d5);
    color: white;
    padding: 23px;
    border-radius: 12px;
    margin-bottom: 25px;
    box-shadow: 0 4px 10px rgba(23,96,207,.18);
}

.banner h2 {
    font-size: 20px;
    margin-bottom: 8px;
}

.banner p {
    font-size: 13px;
    line-height: 1.6;
}

/* ===============================
   STATISTIK
================================ */

.stats {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 18px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    border-radius: 10px;
    padding: 22px;
    border: 1px solid #e6eaf1;
    box-shadow: 0 3px 10px rgba(0,0,0,.04);
}

.stat-card h3 {
    color: #68758d;
    font-size: 14px;
    font-weight: normal;
    margin-bottom: 13px;
}

.angka {
    color: #1b3472;
    font-size: 30px;
    font-weight: bold;
}

/* ===============================
   SECTION DAN TABEL
================================ */

.section {
    background: white;
    padding: 22px;
    border-radius: 10px;
    margin-bottom: 25px;
    border: 1px solid #e6eaf1;
    box-shadow: 0 3px 10px rgba(0,0,0,.04);
}

.section h3 {
    color: #172b5c;
    margin-bottom: 18px;
    font-size: 17px;
}

.table-wrap {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
}

th, td {
    padding: 13px 12px;
    border-bottom: 1px solid #e8edf5;
    text-align: left;
    font-size: 13px;
    vertical-align: top;
}

th {
    background: #203c79;
    color: white;
    white-space: nowrap;
}

td {
    color: #47536b;
}

tbody tr:hover td {
    background: #f5f8ff;
}

/* ===============================
   STATUS
================================ */

.status {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 12px;
    white-space: nowrap;
}

.status-dipinjam {
    background: #fff0cc;
    color: #9a6500;
}

.status-dikembalikan {
    background: #d9f5e4;
    color: #167342;
}

.status-lainnya {
    background: #e8efff;
    color: #243b78;
}

.kosong {
    text-align: center;
    color: #8993a7;
    padding: 25px;
}

.pesan-error {
    color: #9b3434;
    background: #fff0f0;
    padding: 12px;
    border-radius: 8px;
    margin-bottom: 15px;
}

/* ===============================
   RESPONSIVE
================================ */

@media(max-width: 900px) {
    .sidebar {
        width: 220px;
    }

    .main {
        margin-left: 220px;
        padding: 20px;
    }

    .stats {
        grid-template-columns: 1fr;
    }
}

@media(max-width: 600px) {
    .sidebar {
        width: 100%;
        height: auto;
        position: relative;
    }

    .menu {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
    }

    .menu a {
        margin-bottom: 3px;
        padding: 10px;
        font-size: 12px;
    }

    .main {
        margin-left: 0;
        padding: 15px;
    }

    .judul-halaman h2 {
        font-size: 20px;
    }

    .banner {
        padding: 18px;
    }

    .topbar {
        align-items: flex-start;
    }
}
</style>
</head>

<body>

<!-- ===============================
     SIDEBAR / NAVIGASI
================================ -->

<aside class="sidebar">

    <div class="logo">
        <div class="logo-icon">📖</div>
        <h2>Perpustakaan Digital</h2>
        <p>SMKN 1 Depok</p>
    </div>

    <nav class="menu">

        <a href="dashboard.php" class="active">
            <span class="menu-icon">🏠</span>
            <span>Dashboard</span>
        </a>

        <a href="buku.php">
            <span class="menu-icon">📚</span>
            <span>Data Buku</span>
        </a>

        <?php if ($role === 'anggota'): ?>

            <a href="pinjam.php">
                <span class="menu-icon">📖</span>
                <span>Pinjam Buku</span>
            </a>

        <?php else: ?>

            <a href="pinjam.php">
                <span class="menu-icon">📖</span>
                <span>Peminjaman</span>
            </a>

            <a href="kembali.php">
                <span class="menu-icon">↩️</span>
                <span>Pengembalian</span>
            </a>

            <a href="detail_peminjaman.php">
                <span class="menu-icon">▤</span>
                <span>Detail Peminjaman</span>
            </a>

        <?php endif; ?>

        <a href="logout.php"
           onclick="return confirm('Yakin ingin keluar?')">
            <span class="menu-icon">🚪</span>
            <span>Logout</span>
        </a>

    </nav>

</aside>

<!-- ===============================
     KONTEN UTAMA
================================ -->

<main class="main">

    <!-- HEADER -->

    <div class="topbar">

        <div class="judul-halaman">
            <span class="ikon">▣</span>
            <h2>Dashboard</h2>
        </div>

        <span class="role">
            ● <?= aman(ucwords(str_replace('_', ' ', $role))); ?>
            | <?= aman($nama); ?>
        </span>

    </div>

    <!-- BANNER -->

    <section class="banner">

        <h2>Dashboard Perpustakaan Digital</h2>

        <p>
            Selamat datang di Perpustakaan Digital SMKN 1 Depok.
            Kelola dan lihat informasi koleksi buku serta transaksi
            peminjaman perpustakaan.
        </p>

    </section>

    <!-- STATISTIK -->

    <?php if ($role !== 'anggota'): ?>

    <div class="stats">

        <div class="stat-card">
            <h3>📚 Total Buku</h3>
            <div class="angka"><?= $totalBuku; ?></div>
        </div>

        <div class="stat-card">
            <h3>👥 Total Anggota</h3>
            <div class="angka"><?= $totalAnggota; ?></div>
        </div>

        <div class="stat-card">
            <h3>📖 Total Peminjaman</h3>
            <div class="angka"><?= $totalPeminjaman; ?></div>
        </div>

    </div>

    <?php endif; ?>

    <!-- DATA BUKU TERBARU -->

    <section class="section">

        <h3>▦ Data Buku Terbaru</h3>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>No</th>
                        <th>ID Buku</th>
                        <th>Judul Buku</th>
                        <th>Penulis</th>
                        <th>Stok</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (!empty($bukuTerbaru)): ?>

                    <?php $no = 1; ?>

                    <?php foreach ($bukuTerbaru as $buku): ?>

                    <tr>
                        <td><?= $no++; ?></td>
                        <td><?= aman($buku['id_buku']); ?></td>
                        <td><?= aman($buku['judul']); ?></td>
                        <td><?= aman($buku['penulis']); ?></td>
                        <td><?= aman($buku['stok']); ?></td>
                    </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5" class="kosong">
                            Belum ada data buku.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <!-- DETAIL TRANSAKSI -->

    <?php if ($role !== 'anggota'): ?>

    <section class="section">

        <h3>▤ Detail Transaksi Peminjaman</h3>

        <?php if ($errorTransaksi !== ''): ?>

            <div class="pesan-error">
                <?= aman($errorTransaksi); ?>
            </div>

        <?php endif; ?>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>No</th>
                        <th>ID Peminjaman</th>
                        <th>Nama Anggota</th>
                        <th>Daftar Buku</th>
                        <th>Jumlah Buku</th>
                        <th>Tanggal Pinjam</th>
                        <th>Tanggal Kembali</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (!empty($transaksiTerbaru)): ?>

                    <?php $no = 1; ?>

                    <?php foreach ($transaksiTerbaru as $transaksi): ?>

                        <?php
                        $status = $transaksi['status'] ?? '';

                        $classStatus = 'status-lainnya';

                        if ($status === 'Dipinjam') {
                            $classStatus = 'status-dipinjam';
                        } elseif ($status === 'Dikembalikan') {
                            $classStatus = 'status-dikembalikan';
                        }
                        ?>

                    <tr>

                        <td><?= $no++; ?></td>

                        <td>
                            <?= aman($transaksi['id_pinjam']); ?>
                        </td>

                        <td>
                            <?= aman($transaksi['nama']); ?>
                        </td>

                        <td>
                            <?= aman($transaksi['daftar_buku'] ?? '-'); ?>
                        </td>

                        <td>
                            <?= (int)$transaksi['jumlah_buku']; ?> Buku
                        </td>

                        <td>
                            <?= aman($transaksi['tanggal_pinjam']); ?>
                        </td>

                        <td>
                            <?= aman($transaksi['tanggal_kembali'] ?: '-'); ?>
                        </td>

                        <td>
                            <span class="status <?= $classStatus ?>">
                                <?= aman($status ?: 'Tidak diketahui'); ?>
                            </span>
                        </td>

                    </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8" class="kosong">
                            Belum ada data transaksi.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <?php endif; ?>

</main>

</body>
</html>