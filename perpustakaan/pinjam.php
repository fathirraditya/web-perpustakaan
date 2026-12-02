<?php
session_start();
require 'koneksi.php';

$db = $db ?? $koneksi ?? null;

if (!$db) {
    die("Koneksi database tidak ditemukan. Periksa koneksi.php.");
}

// =====================================
// IDENTITAS DAN HAK AKSES
// =====================================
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

$idAnggotaLogin = (int)(
    $_SESSION['id_anggota']
    ?? (is_array($_SESSION['anggota'] ?? null)
        ? ($_SESSION['anggota']['id_anggota'] ?? 0)
        : 0)
);

if ($role === 'anggota' && $idAnggotaLogin <= 0) {
    die("ID anggota tidak ditemukan. Silakan login kembali.");
}

if ($role === 'anggota') {
    $namaPengguna = $_SESSION['nama']
        ?? (is_array($_SESSION['anggota'] ?? null)
            ? ($_SESSION['anggota']['nama'] ?? 'Anggota')
            : 'Anggota');
} else {
    $namaPengguna = $_SESSION['username']
        ?? (is_array($_SESSION['admin'] ?? null)
            ? ($_SESSION['admin']['username'] ?? 'Pengguna')
            : ($_SESSION['admin'] ?? 'Pengguna'));
}

$bolehKelola = in_array($role, ['super_admin', 'admin', 'petugas']);

$pesan = '';
$jenisPesan = '';
$anggotaDipilih = 0;
$bukuDipilih = [];

// =====================================
// PROSES PEMINJAMAN BANYAK BUKU
// =====================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['proses_pinjam'])) {

    if ($role === 'anggota') {
        $anggotaDipilih = $idAnggotaLogin;
    } else {
        $anggotaDipilih = (int)($_POST['id_anggota'] ?? 0);
    }

    $bukuDipilih = $_POST['id_buku'] ?? [];

    if (!is_array($bukuDipilih)) {
        $bukuDipilih = [];
    }

    $bukuDipilih = array_values(array_unique(array_filter(
        array_map('intval', $bukuDipilih),
        fn($id) => $id > 0
    )));

    if ($anggotaDipilih <= 0 || empty($bukuDipilih)) {
        $pesan = 'Pilih anggota dan minimal satu buku.';
        $jenisPesan = 'error';
    } else {
        try {
            $db->begin_transaction();

            // Pastikan anggota terdaftar
            $stmt = $db->prepare(
                "SELECT id_anggota FROM anggota WHERE id_anggota = ?"
            );
            $stmt->bind_param("i", $anggotaDipilih);
            $stmt->execute();

            $validAnggota = $stmt->get_result()->num_rows > 0;
            $stmt->close();

            if (!$validAnggota) {
                throw new Exception("Anggota tidak ditemukan.");
            }

            // Periksa dan kunci stok setiap buku
            $stmtBuku = $db->prepare(
                "SELECT id_buku, judul, stok
                 FROM buku
                 WHERE id_buku = ?
                 FOR UPDATE"
            );

            foreach ($bukuDipilih as $idBuku) {
                $stmtBuku->bind_param("i", $idBuku);
                $stmtBuku->execute();

                $dataBuku = $stmtBuku->get_result()->fetch_assoc();

                if (!$dataBuku) {
                    throw new Exception(
                        "Buku dengan ID $idBuku tidak ditemukan."
                    );
                }

                if ((int)$dataBuku['stok'] < 1) {
                    throw new Exception(
                        'Stok buku "' . $dataBuku['judul'] . '" habis.'
                    );
                }
            }

            $stmtBuku->close();

            // Buat satu transaksi utama
            $stmtPinjam = $db->prepare(
                "INSERT INTO peminjaman
                 (id_anggota, tanggal_pinjam, status)
                 VALUES (?, CURDATE(), 'Dipinjam')"
            );

            $stmtPinjam->bind_param("i", $anggotaDipilih);
            $stmtPinjam->execute();

            $idPinjam = $db->insert_id;
            $stmtPinjam->close();

            // Masukkan setiap buku ke detail transaksi
            $stmtDetail = $db->prepare(
                "INSERT INTO detail_peminjaman
                 (id_pinjam, id_buku, jumlah, status_detail)
                 VALUES (?, ?, 1, 'Dipinjam')"
            );

            // Kurangi stok
            $stmtStok = $db->prepare(
                "UPDATE buku
                 SET stok = stok - 1
                 WHERE id_buku = ? AND stok > 0"
            );

            foreach ($bukuDipilih as $idBuku) {

                $stmtDetail->bind_param("ii", $idPinjam, $idBuku);
                $stmtDetail->execute();

                $stmtStok->bind_param("i", $idBuku);
                $stmtStok->execute();

                if ($stmtStok->affected_rows !== 1) {
                    throw new Exception("Gagal memperbarui stok buku.");
                }
            }

            $stmtDetail->close();
            $stmtStok->close();

            $db->commit();

            $pesan = 'Berhasil meminjam ' . count($bukuDipilih) .
                ' buku. Nomor transaksi: #' . $idPinjam;
            $jenisPesan = 'success';

            $anggotaDipilih = 0;
            $bukuDipilih = [];

        } catch (Throwable $e) {
            $db->rollback();

            $pesan = 'Peminjaman gagal: ' . $e->getMessage();
            $jenisPesan = 'error';
        }
    }
}

// =====================================
// DATA ANGGOTA
// =====================================
$anggota = null;

if ($bolehKelola) {
    $anggota = $db->query(
        "SELECT id_anggota, nama, kelas
         FROM anggota
         ORDER BY nama"
    );
}

// =====================================
// DATA BUKU
// =====================================
$buku = $db->query(
    "SELECT id_buku, judul, penulis, stok
     FROM buku
     ORDER BY judul"
);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Peminjaman - Perpustakaan Digital</title>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f3f6fc;
    color: #243047;
}

.sidebar {
    width: 250px;
    height: 100vh;
    background: linear-gradient(180deg, #101d45, #243b78);
    color: white;
    position: fixed;
    top: 0;
    left: 0;
    padding: 25px 16px;
    overflow-y: auto;
}

.logo {
    text-align: center;
    padding-bottom: 25px;
    border-bottom: 1px solid #ffffff30;
}

.logo .icon {
    font-size: 36px;
}

.logo h2 {
    font-size: 19px;
    margin-top: 8px;
}

.logo p {
    font-size: 12px;
    margin-top: 6px;
    color: #d7e1ff;
}

.menu {
    margin-top: 25px;
}

.menu a {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 13px 15px;
    margin-bottom: 8px;
    color: #e7ecff;
    text-decoration: none;
    border-radius: 9px;
    transition: .2s;
}

.menu a:hover,
.menu a.active {
    background: #ffffff24;
    color: white;
}

.menu a i {
    width: 20px;
    text-align: center;
}

.main {
    margin-left: 250px;
    padding: 28px;
}

.topbar {
    background: white;
    padding: 20px 24px;
    border-radius: 14px;
    box-shadow: 0 4px 18px #14244a0b;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 25px;
}

.topbar h1 {
    font-size: 24px;
    color: #172957;
}

.topbar p {
    margin-top: 6px;
    font-size: 13px;
    color: #78839a;
}

.user {
    background: #edf2ff;
    padding: 10px 15px;
    border-radius: 10px;
    color: #243b78;
    font-size: 13px;
}

.panel {
    background: white;
    padding: 24px;
    border-radius: 14px;
    box-shadow: 0 4px 18px #14244a0b;
    border: 1px solid #e9edf5;
    margin-bottom: 25px;
}

.panel h2 {
    color: #172957;
    font-size: 19px;
    margin-bottom: 10px;
}

.deskripsi {
    color: #78839a;
    font-size: 13px;
    margin-bottom: 22px;
    line-height: 1.6;
}

label.judul {
    display: block;
    font-weight: bold;
    font-size: 14px;
    margin-bottom: 9px;
}

select,
input[type="search"] {
    width: 100%;
    padding: 12px;
    border: 1px solid #d8deeb;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: 14px;
    background: white;
}

.pilih-semua {
    display: flex;
    align-items: center;
    gap: 9px;
    margin: 15px 0;
    font-size: 13px;
}

.list-buku {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
    margin: 15px 0 22px;
}

.item-buku {
    display: flex;
    gap: 12px;
    align-items: flex-start;
    padding: 16px;
    border: 1px solid #e0e6f2;
    border-radius: 10px;
    cursor: pointer;
    transition: .2s;
}

.item-buku:hover {
    border-color: #3658a5;
}

.item-buku:has(input:checked) {
    background: #f0f4ff;
    border-color: #3658a5;
}

.item-buku input {
    margin-top: 4px;
    accent-color: #243b78;
}

.item-buku strong {
    display: block;
    margin-bottom: 7px;
    color: #172957;
}

.info {
    display: block;
    font-size: 13px;
    color: #78839a;
    line-height: 1.7;
}

.id-buku {
    color: #243b78;
    font-weight: bold;
}

.habis {
    opacity: .55;
    cursor: not-allowed;
}

.pesan {
    padding: 14px;
    border-radius: 9px;
    margin-bottom: 20px;
    font-size: 14px;
}

.success {
    background: #e1f8e9;
    color: #17683e;
}

.error {
    background: #ffebeb;
    color: #9e2828;
}

.jumlah {
    color: #243b78;
    font-weight: bold;
    font-size: 14px;
    margin-bottom: 18px;
}

button {
    padding: 13px 20px;
    border: none;
    border-radius: 8px;
    background: #243b78;
    color: white;
    font-weight: bold;
    cursor: pointer;
}

button:hover {
    background: #172957;
}

.tombol-kembali {
    display: inline-block;
    margin-left: 10px;
    padding: 13px 16px;
    color: #243b78;
    text-decoration: none;
    font-size: 14px;
}

@media (max-width: 1050px) {
    .list-buku {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 700px) {
    .sidebar {
        width: 100%;
        height: auto;
        position: relative;
    }

    .menu {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
        margin-top: 15px;
    }

    .menu a {
        padding: 10px;
        margin: 0;
        font-size: 12px;
    }

    .main {
        margin-left: 0;
        padding: 15px;
    }

    .topbar {
        flex-direction: column;
        align-items: flex-start;
    }

    .topbar h1 {
        font-size: 21px;
    }

    .panel {
        padding: 17px;
    }
}
</style>
</head>

<body>

<aside class="sidebar">

    <div class="logo">
        <div class="icon">📚</div>
        <h2>Perpustakaan Digital</h2>
        <p>SMKN 1 Depok</p>
    </div>

    <nav class="menu">

        <?php if ($bolehKelola): ?>

            <a href="dashboard.php">
                <i class="fas fa-home"></i>
                Dashboard
            </a>

            <a href="buku.php">
                <i class="fas fa-book"></i>
                Data Buku
            </a>


            <a href="pinjam.php" class="active">
                <i class="fas fa-book-reader"></i>
                Peminjaman
            </a>

            <a href="kembali.php">
                <i class="fas fa-undo"></i>
                Pengembalian
            </a>

            <a href="detail_peminjaman.php">
                <i class="fas fa-list-alt"></i>
                Detail Peminjaman
            </a>

        <?php else: ?>

            <a href="buku.php">
                <i class="fas fa-book"></i>
                Data Buku
            </a>

            <a href="pinjam.php" class="active">
                <i class="fas fa-book-reader"></i>
                Pinjam Buku
            </a>

            <a href="riwayat.php">
                <i class="fas fa-history"></i>
                Riwayat Peminjaman
            </a>

        <?php endif; ?>

        <a href="logout.php"
           onclick="return confirm('Yakin ingin keluar?')">
            <i class="fas fa-sign-out-alt"></i>
            Logout
        </a>

    </nav>

</aside>

<main class="main">

    <header class="topbar">

        <div>
            <h1>Peminjaman Buku 🌸</h1>
            <p>Perpustakaan Digital SMKN 1 Depok</p>
        </div>

        <div class="user">
            <i class="fas fa-user-circle"></i>
            <?= htmlspecialchars($namaPengguna) ?>
            <br>
            <small>
                <?= htmlspecialchars(ucwords(str_replace('_', ' ', $role))) ?>
            </small>
        </div>

    </header>

    <section class="panel">

        <h2><i class="fas fa-book-reader"></i> Form Peminjaman</h2>

        <p class="deskripsi">
            Pilih anggota yang meminjam, kemudian centang satu atau beberapa
            buku. Buku yang stoknya habis tidak dapat dipilih.
        </p>

        <?php if ($pesan !== ''): ?>
            <div class="pesan <?= htmlspecialchars($jenisPesan) ?>">
                <?= htmlspecialchars($pesan) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="pinjam.php">

            <?php if ($bolehKelola): ?>

                <label class="judul" for="id_anggota">
                    Pilih Anggota
                </label>

                <select name="id_anggota" id="id_anggota" required>
                    <option value="">-- Pilih Anggota --</option>

                    <?php if ($anggota): ?>
                        <?php while ($a = $anggota->fetch_assoc()): ?>
                            <option
                                value="<?= (int)$a['id_anggota'] ?>"
                                <?= $anggotaDipilih == $a['id_anggota']
                                    ? 'selected' : '' ?>>

                                <?= htmlspecialchars($a['nama']) ?>
                                (<?= htmlspecialchars($a['kelas']) ?>)

                            </option>
                        <?php endwhile; ?>
                    <?php endif; ?>

                </select>

            <?php else: ?>

                <label class="judul">Anggota yang Meminjam</label>

                <p style="background:#edf2ff;padding:13px;border-radius:8px;margin-bottom:20px;">
                    <i class="fas fa-user"></i>
                    <?= htmlspecialchars($namaPengguna) ?>
                </p>

            <?php endif; ?>

            <label class="judul" for="cari">
                Cari Buku
            </label>

            <input
                type="search"
                id="cari"
                placeholder="Cari judul atau penulis buku...">

            <div class="pilih-semua">
                <input type="checkbox" id="pilihSemua">
                <label for="pilihSemua">
                    Pilih semua buku yang tersedia
                </label>
            </div>

            <div class="list-buku" id="listBuku">

                <?php if ($buku && $buku->num_rows > 0): ?>

                    <?php while ($b = $buku->fetch_assoc()): ?>

                        <?php $stok = (int)$b['stok']; ?>

                        <label
                            class="item-buku <?= $stok < 1 ? 'habis' : '' ?>"
                            data-cari="<?= htmlspecialchars(
                                strtolower($b['judul'] . ' ' . $b['penulis']),
                                ENT_QUOTES
                            ) ?>">

                            <input
                                type="checkbox"
                                name="id_buku[]"
                                value="<?= (int)$b['id_buku'] ?>"
                                <?= $stok < 1 ? 'disabled' : '' ?>
                                <?= in_array(
                                    (int)$b['id_buku'],
                                    $bukuDipilih,
                                    true
                                ) ? 'checked' : '' ?>>

                            <span>

                                <strong>
                                    <i class="fas fa-book"></i>
                                    <?= htmlspecialchars($b['judul']) ?>
                                </strong>

                                <span class="info">
                                    <span class="id-buku">
                                        ID Buku: <?= (int)$b['id_buku'] ?>
                                    </span>

                                    <br>

                                    Penulis:
                                    <?= htmlspecialchars($b['penulis']) ?>

                                    <br>

                                    Stok tersedia: <?= $stok ?>

                                    <?= $stok < 1 ? '(Habis)' : '' ?>
                                </span>

                            </span>

                        </label>

                    <?php endwhile; ?>

                <?php else: ?>

                    <p class="info">
                        Belum ada buku. Tambahkan buku terlebih dahulu.
                    </p>

                <?php endif; ?>

            </div>

            <p class="jumlah" id="jumlahDipilih">
                0 buku dipilih
            </p>

            <button type="submit" name="proses_pinjam" value="1">
                <i class="fas fa-save"></i>
                Pinjam Buku yang Dipilih
            </button>

            <a href="<?= $bolehKelola ? 'dashboard.php' : 'buku.php' ?>"
               class="tombol-kembali">
                Kembali
            </a>

        </form>

    </section>

</main>

<script>
const cari = document.getElementById('cari');
const listBuku = document.getElementById('listBuku');
const pilihSemua = document.getElementById('pilihSemua');
const jumlahDipilih = document.getElementById('jumlahDipilih');

function hitungBuku() {
    const semua = [
        ...listBuku.querySelectorAll(
            'input[name="id_buku[]"]:not(:disabled)'
        )
    ];

    const dipilih = semua.filter(input => input.checked).length;

    jumlahDipilih.textContent = dipilih + ' buku dipilih';

    const terlihat = semua.filter(input =>
        input.closest('.item-buku').style.display !== 'none'
    );

    pilihSemua.checked =
        terlihat.length > 0 &&
        terlihat.every(input => input.checked);
}

cari.addEventListener('input', function () {
    const kata = this.value.toLowerCase();

    listBuku.querySelectorAll('.item-buku').forEach(item => {
        item.style.display =
            item.dataset.cari.includes(kata) ? 'flex' : 'none';
    });

    hitungBuku();
});

pilihSemua.addEventListener('change', function () {
    listBuku.querySelectorAll(
        'input[name="id_buku[]"]:not(:disabled)'
    ).forEach(input => {
        if (input.closest('.item-buku').style.display !== 'none') {
            input.checked = pilihSemua.checked;
        }
    });

    hitungBuku();
});

listBuku.addEventListener('change', hitungBuku);

hitungBuku();
</script>

</body>
</html>