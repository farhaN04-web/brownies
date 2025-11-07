<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: user_login.php');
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

$userId = (int)$_SESSION['user_id'];
$query = "SELECT id, customer_name, phone, address, payment_method, total, status, shipping_status, created_at 
          FROM orders 
          WHERE user_id = ? 
          ORDER BY created_at DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param('i', $userId);
$stmt->execute();
$result = $stmt->get_result();

function getStatusBadgeClass($status) {
    switch ($status) {
        case 'baru':
            return 'badge-success';
        case 'diproses':
            return 'badge-warning';
        case 'selesai':
            return 'badge-primary';
        case 'dibatalkan':
            return 'badge-danger';
        default:
            return 'badge-secondary';
    }
}

function getShippingBadgeClass($status) {
    switch ($status) {
        case 'menunggu':
            return 'badge-secondary';
        case 'dikemas':
            return 'badge-warning';
        case 'dikirim':
            return 'badge-primary';
        case 'sampai':
            return 'badge-success';
        default:
            return 'badge-secondary';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Pesanan - Brownies Premium</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header>
        <div class="header-container">
            <div class="logo">🍫 Brownies Premium</div>
            <nav>
                <ul>
                    <li><a href="index.php">Beranda</a></li>
                    <li><a href="cart.php">Keranjang</a></li>
                    <li><a href="order_history.php">Riwayat Pesanan</a></li>
                    <li><a href="#">Halo, <?php echo htmlspecialchars($_SESSION['user_name']); ?></a></li>
                    <li><a href="user_logout.php">Keluar</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main>
        <div class="container">
            <h2 style="margin: 2rem 0; color: var(--dark-brown);">Riwayat Pesanan Saya</h2>

            <?php if ($result && $result->num_rows > 0): ?>
                <div class="admin-table">
                    <table>
                        <thead>
                            <tr>
                                <th>ID Pesanan</th>
                                <th>Tanggal</th>
                                <th>Total</th>
                                <th>Status Pesanan</th>
                                <th>Status Pengiriman</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td>#<?php echo (int)$row['id']; ?></td>
                                    <td><?php echo htmlspecialchars($row['created_at']); ?></td>
                                    <td>Rp <?php echo number_format($row['total'], 0, ',', '.'); ?></td>
                                    <td>
                                        <span class="badge <?php echo getStatusBadgeClass($row['status']); ?>">
                                            <?php echo htmlspecialchars(ucfirst($row['status'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php 
                                        $shipStatus = $row['shipping_status'] ?? 'menunggu';
                                        ?>
                                        <span class="badge <?php echo getShippingBadgeClass($shipStatus); ?>">
                                            <?php echo htmlspecialchars(ucfirst($shipStatus)); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="order_detail_user.php?id=<?php echo (int)$row['id']; ?>" class="btn btn-secondary">Detail</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 3rem;">
                    <p style="font-size: 1.2rem; color: #666;">Belum ada pesanan. <a href="index.php">Mulai belanja sekarang!</a></p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <footer>
        <p>&copy; <?php echo date('Y'); ?> Brownies Premium. All rights reserved.</p>
    </footer>
</body>
</html>
<?php $conn->close(); ?>

