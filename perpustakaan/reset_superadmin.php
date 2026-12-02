<?php
require_once 'koneksi.php';

$db = $conn ?? $koneksi ?? null;

if (!$db instanceof mysqli) {
    die("Koneksi database gagal.");
}

$username = "superadmin";
$passwordBaru = "SuperAdmin123!";
$hash = password_hash($passwordBaru, PASSWORD_DEFAULT);

$stmt = $db->prepare("
    UPDATE admin
    SET password = ?
    WHERE username = ?
");

$stmt->bind_param("ss", $hash, $username);
$stmt->execute();

if ($stmt->affected_rows > 0) {
    echo "Password Super Admin berhasil diperbarui.";
} else {
    echo "Tidak ada perubahan. Periksa apakah username superadmin tersedia.";
}

$stmt->close();
?>