<?php
$folder_path = 'asset/img/';  // Pastikan ini sesuai dengan lokasi folder Anda

// Verifikasi apakah folder ada
if (!file_exists($folder_path)) {
    echo "Folder tidak ditemukan!";
} else {
    // Verifikasi apakah folder dapat ditulis
    if (is_writable($folder_path)) {
        echo "Folder dapat ditulis.";
    } else {
        echo "Folder tidak dapat ditulis. Mengubah izin folder...";
        // Coba ubah izin folder
        chmod($folder_path, 0777);  // Memberikan izin tulis
        if (is_writable($folder_path)) {
            echo "Izin berhasil diubah!";
        } else {
            echo "Gagal mengubah izin folder.";
        }
    }
}
?>
