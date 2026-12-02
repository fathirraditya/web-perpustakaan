<?php
session_start();

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

require 'koneksi.php';

$pesan = "";
$error = "";

// Proses pengembalian buku
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['kembalikan'])) {
    $id_pinjam = (int) $_POST['id_pinjam'];

    try {
        $koneksi->begin_transaction();

        // Periksa data peminjaman
        $stmt = $koneksi->prepare(
            "SELECT id_buku, status FROM peminjaman
             WHERE id_pinjam = ? FOR UPDATE"
        );
        $stmt->bind_param("i", $id_pinjam);
        $stmt->execute();
        $hasil = $stmt->get_result();
        $pinjam = $hasil->fetch_assoc();
        $stmt->close();

        if (!$pinjam) {
            throw new Exception("Data peminjaman tidak ditemukan.");
        }

        if ($pinjam['status'] !== 'Dipinjam') {
            throw new Exception("Buku ini sudah dikembalikan.");
        }

        // Ubah status peminjaman
        $stmt = $koneksi->prepare(
            "UPDATE peminjaman
             SET status = 'Dikembalikan',
                 tanggal_kembali = CURDATE()
             WHERE id_pinjam = ?"
        );
        $stmt->bind_param("i", $id_pinjam);
        $stmt->execute();
        $stmt->close();

        // Tambahkan stok buku kembali
        $id_buku = (int) $pinjam['id_buku'];

        $stmt = $koneksi->prepare(
            "UPDATE buku SET stok = stok + 1 WHERE id_buku = ?"
        );
        $stmt->bind_param("i", $id_buku);
        $stmt->execute();
        $stmt->close();

        $koneksi->commit();

        header("Location: kembali.php?berhasil=1");
        exit;

    } catch (Throwable $e) {
        $koneksi->rollback();
        $error = $e->getMessage();
    }
}

if (isset($_GET['berhasil'])) {
    $pesan = "Buku berhasil dikembalikan!";
}

// Ambil daftar peminjaman
$sql = "SELECT p.id_pinjam, p.tanggal_pinjam,
               p.tanggal_kembali, p.status,
               a.nama, b.judul
        FROM peminjaman p
        JOIN anggota a ON p.id_anggota = a.id_anggota
        JOIN buku b ON p.id_buku = b.id_buku
        ORDER BY p.id_pinjam DESC";

$data = $koneksi->query($sql);

if (!$data) {
    die("Gagal mengambil data: " . $koneksi->error);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pengembalian Buku</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f3f6fc;
    color: #24324a;
}

.layout {
    display: flex;
    min-height: 100vh;
}

.sidebar {
    width: 240px;
    min-height: 100vh;
    background: #172554;
    color: white;
    padding: 25px 18px;
    flex-shrink: 0;
}

.sidebar h2 {
    margin: 0 0 30px;
    font-size: 22px;
}

.sidebar a {
    display: block;
    color: #dbeafe;
    text-decoration: none;
    padding: 13px 15px;
    margin-bottom: 8px;
    border-radius: 10px;
}

.sidebar a:hover,
.sidebar a.active {
    background: #2563eb;
    color: white;
}

.main {
    flex: 1;
    min-width: 0;
    padding: 25px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
}

.topbar h2 {
    margin: 0;
    font-size: 24px;
}

.banner {
    padding: 28px;
    margin-bottom: 25px;
    border-radius: 18px;
    background: linear-gradient(135deg, #dbeafe, #eff6ff);
}

.banner h1 {
    margin: 0 0 10px;
    color: #1e3a8a;
    font-size: 28px;
}

.banner p {
    margin: 0;
    color: #475569;
    line-height: 1.6;
}

.panel {
    background: white;
    padding: 24px;
    border-radius: 16px;
    box-shadow: 0 4px 18px rgba(30, 58, 138, 0.08);
    margin-bottom: 25px;
}

.panel h3 {
    margin-top: 0;
    color: #1e3a8a;
}

.table-wrap {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 750px;
}

th {
    background: #eff6ff;
    color: #1e3a8a;
    text-align: left;
    padding: 14px;
}

td {
    padding: 14px;
    border-bottom: 1px solid #e5e7eb;
}

tr:hover td {
    background: #f8fafc;
}

button {
    border: none;
    border-radius: 9px;
    background: #2563eb;
    color: white;
    padding: 10px 14px;
    cursor: pointer;
    font-size: 14px;
}

button:hover {
    background: #1d4ed8;
}

button:disabled {
    background: #94a3b8;
    cursor: not-allowed;
}

.status {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}

.status.pinjam {
    background: #fef3c7;
    color: #92400e;
}

.status.kembali {
    background: #dcfce7;
    color: #166534;
}

.alert {
    padding: 13px;
    border-radius: 9px;
    margin-bottom: 18px;
}

.sukses {
    background: #dcfce7;
    color: #166534;
}

.gagal {
    background: #fee2e2;
    color: #991b1b;
}

@media (max-width: 768px) {
    .layout {
        display: block;
    }

    .sidebar {
        width: 100%;
        min-height: auto;
    }

    .main {
        padding: 16px;
    }

    .banner h1 {
        font-size: 23px;
    }

    .panel {
        padding: 16px;
    }
}
</style>
</head>

<body>

<div class="layout">

    <aside class="sidebar">
        <h2>📚 Perpustakaan</h2>

        <a href="dashboard.php">🏠 Dashboard</a>
        <a href="buku.php">📚 Data Buku</a>
        <a href="pinjam.php">📖 Peminjaman</a>
        <a href="anggota.php">👥 Anggota</a>
        <a href="kembali.php" class="active">↩️ Pengembalian</a>
        <a href="logout.php">🚪 Logout</a>
    </aside>

    <main class="main">

        <div class="topbar">
            <h2>Pengembalian Buku</h2>
        </div>

        <section class="banner">
            <h1>Pengembalian Buku 📚</h1>
            <p>
                Kelola pengembalian buku yang sudah dipinjam
                oleh anggota perpustakaan.
            </p>
        </section>

        <?php if ($pesan !== ""): ?>
            <div class="alert sukses">
                <?= htmlspecialchars($pesan) ?>
            </div>
        <?php endif; ?>

        <?php if ($error !== ""): ?>
            <div class="alert gagal">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <section class="panel">
            <h3>Daftar Peminjaman</h3>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Nama Anggota</th>
                            <th>Judul Buku</th>
                            <th>Tanggal Pinjam</th>
                            <th>Tanggal Kembali</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php if ($data->num_rows > 0): ?>
                        <?php $no = 1; ?>
                        <?php while ($row = $data->fetch_assoc()): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td>
                                    <?= htmlspecialchars($row['nama']) ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars($row['judul']) ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars($row['tanggal_pinjam']) ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars(
                                        $row['tanggal_kembali'] ?? '-'
                                    ) ?>
                                </td>
                                <td>
                                    <?php if ($row['status'] === 'Dipinjam'): ?>
                                        <span class="status pinjam">
                                            Dipinjam
                                        </span>
                                    <?php else: ?>
                                        <span class="status kembali">
                                            Dikembalikan
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($row['status'] === 'Dipinjam'): ?>
                                        <form method="POST"
                                              onsubmit="return confirm('Yakin ingin mengembalikan buku ini?');">
                                            <input type="hidden"
                                                   name="id_pinjam"
                                                   value="<?= (int) $row['id_pinjam'] ?>">

                                            <button type="submit"
                                                    name="kembalikan">
                                                Kembalikan
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <button disabled>
                                            Selesai
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align:center;">
                                Belum ada data peminjaman.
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