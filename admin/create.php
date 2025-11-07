<?php
session_start();
require_once '../config/database.php';

// Check login
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = $_POST['nama'] ?? '';
    $deskripsi = $_POST['deskripsi'] ?? '';
    $harga = $_POST['harga'] ?? 0;
    $stok = $_POST['stok'] ?? 0;
    $kategori = $_POST['kategori'] ?? '';
    $status = $_POST['status'] ?? 'aktif';
    
    if ($nama && $deskripsi && $harga > 0) {
        $conn = getDBConnection();
        $stmt = $conn->prepare("INSERT INTO produk (nama, deskripsi, harga, stok, kategori, status) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssdiss", $nama, $deskripsi, $harga, $stok, $kategori, $status);
        
        if ($stmt->execute()) {
            header('Location: index.php?success=Produk berhasil ditambahkan!');
            exit;
        } else {
            header('Location: index.php?error=Gagal menambahkan produk!');
            exit;
        }
        
        $stmt->close();
        $conn->close();
    } else {
        header('Location: index.php?error=Data tidak lengkap!');
        exit;
    }
} else {
    header('Location: index.php');
    exit;
}
?>

