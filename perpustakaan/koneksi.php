<?php
$koneksi = new mysqli(
    "localhost",
    "root",
    "",
    "db_perpustakaan"
);

if ($koneksi->connect_error) {
    die("Koneksi gagal: " . $koneksi->connect_error);
}

$koneksi->set_charset("utf8mb4");
?>