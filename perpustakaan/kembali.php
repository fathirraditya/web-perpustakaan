<?php
session_start();
require 'koneksi.php';

$db = $db ?? $koneksi ?? null;

if (!$db) {
    die("Koneksi database tidak ditemukan. Periksa file koneksi.php.");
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

$bolehKelola = in_array(
    $role,
    ['super_admin', 'admin', 'petugas'],
    true
);

if (!$bolehKelola) {
    header("Location: login.php");
    exit;
}

$pesan = "";
$jenisPesan = "success";

// ===============================
// PROSES PENGEMBALIAN SEMUA BUKU
// DALAM SATU TRANSAKSI
// ===============================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kembalikan'])) {

    $id_pinjam = (int) ($_POST['id_pinjam'] ?? 0);

    if ($id_pinjam <= 0) {
        $pesan = "ID peminjaman tidak valid.";
        $jenisPesan = "error";
    } else {
        $db->begin_transaction();

        try {
            // Pastikan transaksi masih berstatus Dipinjam
            $stmt = $db->prepare("
                SELECT id_pinjam
                FROM peminjaman
                WHERE id_pinjam = ?
                  AND status = 'Dipinjam'
                FOR UPDATE
            ");

            if (!$stmt) {
                throw new Exception("Gagal memeriksa transaksi: " . $db->error);
            }

            $stmt->bind_param("i", $id_pinjam);
            $stmt->execute();

            $transaksi = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$transaksi) {
                throw new Exception(
                    "Transaksi tidak ditemukan atau sudah dikembalikan."
                );
            }

            // Ambil semua detail buku yang masih dipinjam
            $stmt = $db->prepare("
                SELECT id_buku, jumlah
                FROM detail_peminjaman
                WHERE id_pinjam = ?
                  AND status_detail = 'Dipinjam'
                FOR UPDATE
            ");

            if (!$stmt) {
                throw new Exception("Gagal mengambil detail buku: " . $db->error);
            }

            $stmt->bind_param("i", $id_pinjam);
            $stmt->execute();

            $result = $stmt->get_result();
            $daftarBuku = [];

            while ($row = $result->fetch_assoc()) {
                $daftarBuku[] = $row;
            }

            $stmt->close();

            if (count($daftarBuku) === 0) {
                throw new Exception("Tidak ada buku yang masih dipinjam.");
            }

            // Tambahkan kembali stok setiap buku
            $stmtStok = $db->prepare("
                UPDATE buku
                SET stok = stok + ?
                WHERE id_buku = ?
            ");

            if (!$stmtStok) {
                throw new Exception("Gagal menyiapkan pembaruan stok.");
            }

            foreach ($daftarBuku as $buku) {
                $jumlah = (int) $buku['jumlah'];
                $id_buku = (int) $buku['id_buku'];

                $stmtStok->bind_param("ii", $jumlah, $id_buku);
                $stmtStok->execute();

                if ($stmtStok->affected_rows < 1) {
                    throw new Exception(
                        "Gagal memperbarui stok buku ID " . $id_buku
                    );
                }
            }

            $stmtStok->close();

            // Ubah status semua detail buku
            $stmt = $db->prepare("
                UPDATE detail_peminjaman
                SET status_detail = 'Dikembalikan'
                WHERE id_pinjam = ?
                  AND status_detail = 'Dipinjam'
            ");

            if (!$stmt) {
                throw new Exception("Gagal memperbarui status detail buku.");
            }

            $stmt->bind_param("i", $id_pinjam);
            $stmt->execute();
            $stmt->close();

            // Ubah status transaksi utama
            $stmt = $db->prepare("
                UPDATE peminjaman
                SET status = 'Dikembalikan',
                    tanggal_kembali = CURDATE()
                WHERE id_pinjam = ?
                  AND status = 'Dipinjam'
            ");

            if (!$stmt) {
                throw new Exception("Gagal memperbarui status peminjaman.");
            }

            $stmt->bind_param("i", $id_pinjam);
            $stmt->execute();

            if ($stmt->affected_rows < 1) {
                throw new Exception("Status transaksi gagal diperbarui.");
            }

            $stmt->close();

            // Simpan seluruh perubahan
            $db->commit();

            $pesan = "Semua buku dalam transaksi berhasil dikembalikan.";
            $jenisPesan = "success";

        } catch (Exception $e) {
            $db->rollback();

            $pesan = "Pengembalian gagal: " . $e->getMessage();
            $jenisPesan = "error";
        }
    }
}

// ===============================
// DATA TRANSAKSI YANG MASIH DIPINJAM
// ===============================
$dataDipinjam = $db->query("
    SELECT
        p.id_pinjam,
        a.nama,
        a.kelas,
        p.tanggal_pinjam,
        COUNT(dp.id_buku) AS jumlah_buku,
        SUM(dp.jumlah) AS total_buku,
        GROUP_CONCAT(
            CONCAT(
                b.id_buku,
                ' - ',
                b.judul,
                ' (',
                dp.jumlah,
                ' buku)'
            )
            ORDER BY b.judul
            SEPARATOR ', '
        ) AS daftar_buku
    FROM peminjaman p
    JOIN anggota a
        ON p.id_anggota = a.id_anggota
    JOIN detail_peminjaman dp
        ON p.id_pinjam = dp.id_pinjam
    JOIN buku b
        ON dp.id_buku = b.id_buku
    WHERE p.status = 'Dipinjam'
      AND dp.status_detail = 'Dipinjam'
    GROUP BY
        p.id_pinjam,
        a.nama,
        a.kelas,
        p.tanggal_pinjam
    ORDER BY p.id_pinjam DESC
");

// ===============================
// RIWAYAT PENGEMBALIAN
// ===============================
$riwayat = $db->query("
    SELECT
        p.id_pinjam,
        a.nama,
        a.kelas,
        p.tanggal_pinjam,
        p.tanggal_kembali,
        COUNT(dp.id_buku) AS jumlah_buku,
        SUM(dp.jumlah) AS total_buku,
        GROUP_CONCAT(
            CONCAT(
                b.id_buku,
                ' - ',
                b.judul,
                ' (',
                dp.jumlah,
                ' buku)'
            )
            ORDER BY b.judul
            SEPARATOR ', '
        ) AS daftar_buku
    FROM peminjaman p
    JOIN anggota a
        ON p.id_anggota = a.id_anggota
    JOIN detail_peminjaman dp
        ON p.id_pinjam = dp.id_pinjam
    JOIN buku b
        ON dp.id_buku = b.id_buku
    WHERE p.status = 'Dikembalikan'
      AND dp.status_detail = 'Dikembalikan'
    GROUP BY
        p.id_pinjam,
        a.nama,
        a.kelas,
        p.tanggal_pinjam,
        p.tanggal_kembali
    ORDER BY p.id_pinjam DESC
");

if (!$dataDipinjam || !$riwayat) {
    die("Gagal mengambil data: " . $db->error);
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
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #f2f5fc;
    color: #26334d;
}

.sidebar {
    width: 250px;
    height: 100vh;
    position: fixed;
    left: 0;
    top: 0;
    background: linear-gradient(180deg, #101d45, #243b78);
    color: white;
    padding: 25px 18px;
    overflow-y: auto;
}

.logo {
    text-align: center;
    margin-bottom: 35px;
}

.logo h2 {
    font-size: 20px;
    margin-bottom: 8px;
}

.logo p {
    font-size: 12px;
    color: #d6def5;
}

.menu a {
    display: block;
    color: white;
    text-decoration: none;
    padding: 13px 15px;
    margin-bottom: 8px;
    border-radius: 8px;
    transition: 0.3s;
}

.menu a:hover,
.menu a.active {
    background: #405a9e;
}

.main {
    margin-left: 250px;
    padding: 30px;
}

.header {
    margin-bottom: 25px;
}

.header h1 {
    color: #172957;
    font-size: 26px;
    margin-bottom: 7px;
}

.header p {
    color: #71809e;
}

.section {
    background: white;
    padding: 22px;
    border-radius: 12px;
    margin-bottom: 25px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.05);
    overflow-x: auto;
}

.section h2 {
    color: #1d3470;
    margin-bottom: 18px;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 850px;
}

th, td {
    padding: 13px;
    text-align: left;
    border-bottom: 1px solid #e6eaf2;
    font-size: 14px;
    vertical-align: top;
}

th {
    background: #edf1fa;
    color: #1d3470;
}

button {
    background: #243b78;
    color: white;
    border: none;
    padding: 9px 14px;
    border-radius: 6px;
    cursor: pointer;
}

button:hover {
    background: #405a9e;
}

.status {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
    white-space: nowrap;
}

.dipinjam {
    background: #fff0ce;
    color: #a66a00;
}

.dikembalikan {
    background: #d9f5e4;
    color: #16834a;
}

.pesan {
    padding: 13px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.pesan.success {
    background: #d9f5e4;
    color: #16834a;
}

.pesan.error {
    background: #ffe0e0;
    color: #b42318;
}

.daftar-buku {
    line-height: 1.7;
    min-width: 220px;
}

@media (max-width: 800px) {
    .sidebar {
        width: 190px;
    }

    .main {
        margin-left: 190px;
        padding: 18px;
    }
}

@media (max-width: 600px) {
    .sidebar {
        width: 100%;
        height: auto;
        position: relative;
    }

    .main {
        margin-left: 0;
        padding: 15px;
    }
}
</style>
</head>

<body>

<div class="sidebar">
    <div class="logo">
        <h2>📚 Perpustakaan Digital</h2>
        <p>SMKN 1 Depok</p>
    </div>

    <div class="menu">
        <a href="dashboard.php">🏠 Dashboard</a>
        <a href="buku.php">📖 Data Buku</a>
        <a href="pinjam.php">📚 Peminjaman</a>
        <a href="kembali.php" class="active">↩️ Pengembalian</a>
        <a href="detail_peminjaman.php">📋 Detail Peminjaman</a>
        <a href="logout.php">🚪 Logout</a>
    </div>
</div>

<div class="main">

    <div class="header">
        <h1>Pengembalian Buku</h1>
        <p>Perpustakaan Digital SMKN 1 Depok</p>
    </div>

    <?php if ($pesan !== ''): ?>
        <div class="pesan <?= htmlspecialchars($jenisPesan) ?>">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <!-- DAFTAR BUKU YANG MASIH DIPINJAM -->
    <div class="section">
        <h2>📚 Daftar Transaksi yang Sedang Dipinjam</h2>

        <table>
            <thead>
                <tr>
                    <th>ID Pinjam</th>
                    <th>Nama Anggota</th>
                    <th>Kelas</th>
                    <th>Daftar Buku</th>
                    <th>Jumlah Buku</th>
                    <th>Tanggal Pinjam</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
            <?php if ($dataDipinjam->num_rows > 0): ?>

                <?php while ($data = $dataDipinjam->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($data['id_pinjam']) ?></td>

                    <td><?= htmlspecialchars($data['nama']) ?></td>

                    <td><?= htmlspecialchars($data['kelas']) ?></td>

                    <td class="daftar-buku">
                        <?= htmlspecialchars($data['daftar_buku'] ?? '-') ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($data['total_buku'] ?? 0) ?> Buku
                    </td>

                    <td>
                        <?= htmlspecialchars($data['tanggal_pinjam']) ?>
                    </td>

                    <td>
                        <span class="status dipinjam">Dipinjam</span>
                    </td>

                    <td>
                        <form method="POST"
                              onsubmit="return confirm('Kembalikan semua buku dalam transaksi ini?');">

                            <input
                                type="hidden"
                                name="id_pinjam"
                                value="<?= htmlspecialchars($data['id_pinjam']) ?>"
                            >

                            <button type="submit" name="kembalikan">
                                Kembalikan Semua
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>

            <?php else: ?>
                <tr>
                    <td colspan="8" style="text-align:center;">
                        Tidak ada transaksi yang sedang dipinjam.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- RIWAYAT PENGEMBALIAN -->
    <div class="section">
        <h2>✅ Riwayat Pengembalian</h2>

        <table>
            <thead>
                <tr>
                    <th>ID Pinjam</th>
                    <th>Nama Anggota</th>
                    <th>Kelas</th>
                    <th>Daftar Buku</th>
                    <th>Jumlah Buku</th>
                    <th>Tanggal Pinjam</th>
                    <th>Tanggal Kembali</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>
            <?php if ($riwayat->num_rows > 0): ?>

                <?php while ($data = $riwayat->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($data['id_pinjam']) ?></td>

                    <td><?= htmlspecialchars($data['nama']) ?></td>

                    <td><?= htmlspecialchars($data['kelas']) ?></td>

                    <td class="daftar-buku">
                        <?= htmlspecialchars($data['daftar_buku'] ?? '-') ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($data['total_buku'] ?? 0) ?> Buku
                    </td>

                    <td>
                        <?= htmlspecialchars($data['tanggal_pinjam']) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($data['tanggal_kembali'] ?? '-') ?>
                    </td>

                    <td>
                        <span class="status dikembalikan">
                            Dikembalikan
                        </span>
                    </td>
                </tr>
                <?php endwhile; ?>

            <?php else: ?>
                <tr>
                    <td colspan="8" style="text-align:center;">
                        Belum ada riwayat pengembalian.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

</body>
</html>