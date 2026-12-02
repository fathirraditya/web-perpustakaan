<?php
session_start();

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

require 'koneksi.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idAnggota = (int) ($_POST['id_anggota'] ?? 0);
    $idBuku = (int) ($_POST['id_buku'] ?? 0);
    $tanggal = $_POST['tanggal_pinjam'] ?? date('Y-m-d');

    mysqli_begin_transaction($koneksi);

    try {
        $stmt = mysqli_prepare(
            $koneksi,
            "SELECT stok FROM buku WHERE id_buku=? FOR UPDATE"
        );
        mysqli_stmt_bind_param($stmt, "i", $idBuku);
        mysqli_stmt_execute($stmt);
        $hasil = mysqli_stmt_get_result($stmt);
        $bukuDipilih = mysqli_fetch_assoc($hasil);

        $stmt = mysqli_prepare(
            $koneksi,
            "SELECT id_anggota FROM anggota WHERE id_anggota=?"
        );
        mysqli_stmt_bind_param($stmt, "i", $idAnggota);
        mysqli_stmt_execute($stmt);
        $anggotaAda = mysqli_stmt_get_result($stmt)->num_rows > 0;

        if (
            !$bukuDipilih ||
            !$anggotaAda ||
            (int) $bukuDipilih['stok'] < 1
        ) {
            throw new Exception(
                "Anggota atau buku tidak valid, atau stok habis."
            );
        }

        $stmt = mysqli_prepare(
            $koneksi,
            "INSERT INTO peminjaman
             (id_anggota, id_buku, tanggal_pinjam, status)
             VALUES (?, ?, ?, 'Dipinjam')"
        );
        mysqli_stmt_bind_param(
            $stmt,
            "iis",
            $idAnggota,
            $idBuku,
            $tanggal
        );
        mysqli_stmt_execute($stmt);

        $stmt = mysqli_prepare(
            $koneksi,
            "UPDATE buku SET stok=stok-1 WHERE id_buku=?"
        );
        mysqli_stmt_bind_param($stmt, "i", $idBuku);
        mysqli_stmt_execute($stmt);

        mysqli_commit($koneksi);
        header("Location: pinjam.php");
        exit;

    } catch (Throwable $e) {
        mysqli_rollback($koneksi);
        $error = $e->getMessage();
    }
}

$anggota = mysqli_query(
    $koneksi,
    "SELECT * FROM anggota ORDER BY nama"
);

$buku = mysqli_query(
    $koneksi,
    "SELECT * FROM buku WHERE stok > 0 ORDER BY judul"
);

$data = mysqli_query(
    $koneksi,
    "SELECT p.*, a.nama, b.judul
     FROM peminjaman p
     LEFT JOIN anggota a ON p.id_anggota=a.id_anggota
     LEFT JOIN buku b ON p.id_buku=b.id_buku
     ORDER BY p.id_pinjam DESC"
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Peminjaman Buku - Perpustakaan</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f0f5fb;
    color: #24364b;
}

.layout {
    display: flex;
    min-height: 100vh;
}

/* Sidebar */
.sidebar {
    width: 235px;
    flex-shrink: 0;
    background: #073b66;
    color: white;
    padding: 25px 15px;
}

.sidebar h3 {
    font-size: 20px;
    line-height: 1.5;
    margin-bottom: 30px;
    padding: 0 10px 20px;
    border-bottom: 1px solid #315b7c;
}

.sidebar small {
    color: #c8e3fa;
    font-size: 13px;
    font-weight: normal;
}

.sidebar a {
    display: block;
    padding: 13px 15px;
    margin-bottom: 8px;
    color: #eaf4ff;
    text-decoration: none;
    border-radius: 8px;
    transition: 0.2s;
}

.sidebar a:hover,
.sidebar a.active {
    background: #0879d9;
    color: white;
}

/* Konten utama */
.main {
    flex: 1;
    min-width: 0;
    padding: 25px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    background: white;
    padding: 18px 22px;
    margin-bottom: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 12px #17365d12;
}

.topbar strong {
    color: #073b66;
    font-size: 17px;
}

/* Banner */
.banner {
    background: linear-gradient(120deg, #d9efff, #ffffff);
    padding: 28px;
    border-radius: 15px;
    margin-bottom: 25px;
    border: 1px solid #dcecfb;
}

.banner h1 {
    color: #064477;
    font-size: 27px;
    margin-bottom: 10px;
}

.banner p {
    color: #526a80;
    line-height: 1.7;
}

/* Form */
.form-card {
    background: white;
    padding: 25px;
    border-radius: 13px;
    border: 1px solid #e1eaf4;
    box-shadow: 0 3px 12px #17365d12;
    margin-bottom: 25px;
    max-width: 800px;
}

.form-card h3 {
    color: #073b66;
    margin-bottom: 20px;
    font-size: 20px;
}

.form-card label {
    display: block;
    margin: 16px 0 8px;
    color: #34516e;
    font-size: 14px;
    font-weight: bold;
}

.form-card input,
.form-card select {
    width: 100%;
    padding: 12px;
    border: 1px solid #cbd9e8;
    border-radius: 8px;
    background: white;
    font-size: 15px;
    color: #24364b;
    outline: none;
}

.form-card input:focus,
.form-card select:focus {
    border-color: #0879d9;
    box-shadow: 0 0 0 3px #0879d920;
}

.form-card button {
    margin-top: 22px;
    padding: 12px 20px;
    background: #0879d9;
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 15px;
    cursor: pointer;
}

.form-card button:hover {
    background: #065ca8;
}

/* Pesan error */
.error {
    color: #b42318;
    background: #fff0ef;
    border: 1px solid #ffd0cc;
    border-radius: 8px;
    padding: 13px;
    margin-bottom: 18px;
}

/* Tabel */
.table-wrap {
    background: white;
    padding: 22px;
    border-radius: 13px;
    border: 1px solid #e1eaf4;
    box-shadow: 0 3px 12px #17365d12;
    overflow-x: auto;
}

.table-wrap h3 {
    color: #073b66;
    margin-bottom: 18px;
    font-size: 20px;
}

table {
    width: 100%;
    min-width: 550px;
    border-collapse: collapse;
    font-size: 14px;
}

th, td {
    padding: 14px 12px;
    text-align: left;
    border-bottom: 1px solid #e7eef6;
}

th {
    background: #edf6ff;
    color: #064477;
    white-space: nowrap;
}

tbody tr:hover {
    background: #f5faff;
}

/* Label status */
.status {
    display: inline-block;
    background: #dcfce7;
    color: #166534;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}

/* Tablet */
@media (max-width: 1000px) {
    .sidebar {
        width: 200px;
    }
}

/* HP */
@media (max-width: 600px) {
    .layout {
        flex-direction: column;
    }

    .sidebar {
        width: 100%;
        padding: 18px;
    }

    .sidebar h3 {
        margin-bottom: 15px;
    }

    .main {
        padding: 14px;
    }

    .topbar {
        align-items: flex-start;
        flex-direction: column;
    }

    .banner {
        padding: 22px;
    }

    .form-card {
        padding: 18px;
    }
}
</style>
</head>

<body>
<div class="layout">

    <aside class="sidebar">
        <h3>📚 Perpustakaan<br>
            <small>SMKN 1 Depok</small>
        </h3>

        <a href="dashboard.php">⌂ Dashboard</a>
        <a href="buku.php">📘 Buku</a>
        <a class="active" href="pinjam.php">📅 Peminjaman</a>
        <a href="anggota.php">👥 Anggota</a>
        <a href="kembali.php">📋 Pengembalian</a>
        <a href="logout.php">⇥ Logout</a>
    </aside>

    <main class="main">

        <div class="topbar">
            <strong>🔎 Sistem Informasi Perpustakaan</strong>
            <span>👤 Admin</span>
        </div>

        <section class="banner">
            <h1>📅 Peminjaman Buku</h1>
            <p>
                Kelola peminjaman buku di Perpustakaan SMKN 1 Depok.<br>
                📚 Membaca hari ini, meraih masa depan. 🌸
            </p>
        </section>

        <?php if ($error): ?>
            <p class="error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form method="post" class="form-card">
            <h3>➕ Form Peminjaman Buku</h3>

            <label>Anggota</label>
            <select name="id_anggota" required>
                <option value="">Pilih anggota</option>

                <?php while ($a = mysqli_fetch_assoc($anggota)): ?>
                <option value="<?= (int) $a['id_anggota'] ?>">
                    <?= htmlspecialchars($a['nama']) ?>
                </option>
                <?php endwhile; ?>
            </select>

            <label>Buku</label>
            <select name="id_buku" required>
                <option value="">Pilih buku</option>

                <?php while ($b = mysqli_fetch_assoc($buku)): ?>
                <option value="<?= (int) $b['id_buku'] ?>">
                    <?= htmlspecialchars($b['judul']) ?>
                    (Stok <?= (int) $b['stok'] ?>)
                </option>
                <?php endwhile; ?>
            </select>

            <label>Tanggal Pinjam</label>
            <input
                type="date"
                name="tanggal_pinjam"
                value="<?= date('Y-m-d') ?>"
                required
            >

            <button type="submit">💾 Simpan Peminjaman</button>
        </form>

        <div class="table-wrap">
            <h3>📋 Daftar Peminjaman</h3>

            <table>
                <thead>
                    <tr>
                        <th>Anggota</th>
                        <th>Judul Buku</th>
                        <th>Tanggal Pinjam</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                    <?php while ($p = mysqli_fetch_assoc($data)): ?>
                    <tr>
                        <td><?= htmlspecialchars($p['nama'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($p['judul'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($p['tanggal_pinjam']) ?></td>
                        <td>
                            <span class="status">
                                <?= htmlspecialchars($p['status']) ?>
                            </span>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

    </main>
</div>
</body>
</html>