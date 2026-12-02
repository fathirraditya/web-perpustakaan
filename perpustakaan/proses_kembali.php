<?php
session_start();

if (!isset($_SESSION['admin'])) {
    header("Location: index.php");
    exit;
}

require 'koneksi.php';

$db = $db ?? $koneksi;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: kembali.php");
    exit;
}

$id_pinjam = (int)($_POST['id_pinjam'] ?? 0);
$id_buku = (int)($_POST['id_buku'] ?? 0);

if ($id_pinjam <= 0 || $id_buku <= 0) {
    die("Data pengembalian tidak valid.");
}

mysqli_begin_transaction($db);

try {
    // Periksa apakah buku masih berstatus dipinjam
    $stmt = $db->prepare("
        SELECT d.jumlah
        FROM peminjaman p
        JOIN detail_peminjaman d
            ON p.id_pinjam = d.id_pinjam
        WHERE p.id_pinjam = ?
          AND d.id_buku = ?
          AND p.status = 'Dipinjam'
        FOR UPDATE
    ");

    $stmt->bind_param("ii", $id_pinjam, $id_buku);
    $stmt->execute();

    $result = $stmt->get_result();
    $detail = $result->fetch_assoc();
    $stmt->close();

    if (!$detail) {
        throw new Exception("Buku tidak ditemukan atau sudah dikembalikan.");
    }

    $jumlah = (int)$detail['jumlah'];

    // Tambahkan stok buku
    $stmt = $db->prepare("
        UPDATE buku
        SET stok = stok + ?
        WHERE id_buku = ?
    ");

    $stmt->bind_param("ii", $jumlah, $id_buku);
    $stmt->execute();

    if ($stmt->affected_rows < 1) {
        throw new Exception("Gagal memperbarui stok buku.");
    }

    $stmt->close();

    // Hapus detail buku yang sudah dikembalikan
    $stmt = $db->prepare("
        DELETE FROM detail_peminjaman
        WHERE id_pinjam = ? AND id_buku = ?
    ");

    $stmt->bind_param("ii", $id_pinjam, $id_buku);
    $stmt->execute();
    $stmt->close();

    // Periksa apakah masih ada buku lain dalam transaksi
    $stmt = $db->prepare("
        SELECT COUNT(*) AS total
        FROM detail_peminjaman
        WHERE id_pinjam = ?
    ");

    $stmt->bind_param("i", $id_pinjam);
    $stmt->execute();

    $sisa = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    // Jika semua buku sudah dikembalikan, ubah status transaksi
    if ((int)$sisa['total'] === 0) {
        $stmt = $db->prepare("
            UPDATE peminjaman
            SET status = 'Dikembalikan',
                tanggal_kembali = CURDATE()
            WHERE id_pinjam = ?
        ");

        $stmt->bind_param("i", $id_pinjam);
        $stmt->execute();
        $stmt->close();
    }

    mysqli_commit($db);

    header("Location: kembali.php?pesan=berhasil");
    exit;

} catch (Throwable $e) {
    mysqli_rollback($db);
    die("Pengembalian gagal: " . htmlspecialchars($e->getMessage()));
}
?>