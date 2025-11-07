<?php
session_start();
require_once '../config/database.php';

// Check login
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$id = $_GET['id'] ?? 0;

if ($id > 0) {
    $conn = getDBConnection();
    $stmt = $conn->prepare("DELETE FROM produk WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        header('Location: index.php?success=Produk berhasil dihapus!');
        exit;
    } else {
        header('Location: index.php?error=Gagal menghapus produk!');
        exit;
    }
    
    $stmt->close();
    $conn->close();
} else {
    header('Location: index.php?error=ID tidak valid!');
    exit;
}
?>

