<?php
require 'koneksi.php';

// Sesuaikan $db dengan variabel koneksi di koneksi.php
$akun = [
    ['admin', 'admin123', 'admin'],
    ['petugas', 'petugas123', 'petugas']
];

foreach ($akun as $data) {
    [$username, $password, $role] = $data;
    $hash = password_hash($password, PASSWORD_DEFAULT);

      $stmt = $db->prepare(
    "INSERT INTO admin (username, password, role)
    VALUES (?, ?, ?)
    ON DUPLICATE KEY UPDATE
    password = VALUES(password),
    role = VALUES(role)"
);
        
    $stmt->bind_param("sss", $username, $hash, $role);
    $stmt->execute();
    $stmt->close();
}

echo "Akun Admin dan Petugas berhasil dibuat.";
?>