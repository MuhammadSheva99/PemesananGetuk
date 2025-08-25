<?php
$host = 'localhost';      // Nama host, biasanya 'localhost'
$username = 'root';       // Username MySQL, misalnya 'root'
$password = '';           // Password MySQL, sesuaikan dengan password yang digunakan
$dbname = 'getukmbaht';        // Nama database yang digunakan

// Membuat koneksi ke database
$conn = mysqli_connect($host, $username, $password, $dbname);

// Cek apakah koneksi berhasil
if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

// Set character set untuk menghindari masalah encoding
mysqli_set_charset($conn, 'utf8');

// Jika koneksi berhasil, lanjutkan eksekusi kode lainnya
?>
