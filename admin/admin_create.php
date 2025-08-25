<?php
require '../koneksi.php';

$adminEmail = "admin@example.com";
$adminPassword = "admin123"; // Ganti dengan password yang aman
$adminRole = "admin";

// Meng-hash password
$hashedPassword = password_hash($adminPassword, PASSWORD_DEFAULT);

// Menyimpan data admin ke database
$query = "INSERT INTO admin (email, password, role) VALUES (?, ?, ?)";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, 'sss', $adminEmail, $hashedPassword, $adminRole);
mysqli_stmt_execute($stmt);

echo "Admin berhasil ditambahkan!";
mysqli_stmt_close($stmt);
?>
