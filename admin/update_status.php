<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$conn = getDBConnection();

// Ensure shipping_status column exists
$checkCol = $conn->query("SELECT COUNT(*) AS cnt FROM information_schema.COLUMNS 
    WHERE TABLE_SCHEMA='" . $conn->real_escape_string(DB_NAME) . "' 
    AND TABLE_NAME='orders' 
    AND COLUMN_NAME='shipping_status'");
if ($checkCol && ($row = $checkCol->fetch_assoc()) && (int)$row['cnt'] === 0) {
    $conn->query("ALTER TABLE orders ADD COLUMN shipping_status VARCHAR(50) DEFAULT 'menunggu' AFTER status");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderId = isset($_POST['order_id']) ? (int)$_POST['order_id'] : 0;
    $status = trim($_POST['status'] ?? '');
    $shippingStatus = trim($_POST['shipping_status'] ?? '');

    if ($orderId > 0 && $status !== '') {
        if ($shippingStatus !== '') {
            $stmt = $conn->prepare("UPDATE orders SET status = ?, shipping_status = ? WHERE id = ?");
            $stmt->bind_param('ssi', $status, $shippingStatus, $orderId);
        } else {
            $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
            $stmt->bind_param('si', $status, $orderId);
        }
        
        if ($stmt->execute()) {
            header('Location: order_detail.php?id=' . $orderId . '&success=Status berhasil diperbarui');
        } else {
            header('Location: order_detail.php?id=' . $orderId . '&error=Gagal memperbarui status');
        }
        exit;
    } else {
        header('Location: orders.php?error=Data tidak valid');
        exit;
    }
} else {
    header('Location: orders.php');
    exit;
}

$conn->close();
?>

