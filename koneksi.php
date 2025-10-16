<?php
// GANTI DENGAN INFORMASI DATABASE DARI HOSTING ANDA
// Anda bisa menemukan informasi ini di control panel hosting (misal: cPanel, VistaPanel)
$servername = "localhost"; // Contoh: sql123.byethost.com
$username = "root";      // Contoh: b12_12345678
$password = "";      // Password database Anda
$database = "tokoonline";      // Contoh: b12_12345678_tokoonline

// Membuat koneksi
$conn = new mysqli($servername, $username, $password, $database);

// Cek koneksi
if ($conn->connect_error) {
  die("Koneksi gagal: " . $conn->connect_error);
}
?>