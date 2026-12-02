<?php
require_once 'koneksi.php';

$db = $conn ?? $koneksi ?? $db ?? null;

$stmt = $db->prepare("
    SELECT username, password, role
    FROM admin
    WHERE username = ?
    LIMIT 1
");

$username = "superadmin";
$stmt->bind_param("s", $username);
$stmt->execute();

$data = $stmt->get_result()->fetch_assoc();

if (!$data) {
    die("Akun Super Admin tidak ditemukan.");
}

echo "Username: " . htmlspecialchars($data['username']) . "<br>";
echo "Role: " . htmlspecialchars($data['role']) . "<br>";

if (password_verify("SuperAdmin123!", $data['password'])) {
    echo "TES PASSWORD: BERHASIL";
} else {
    echo "TES PASSWORD: GAGAL";
}
?>