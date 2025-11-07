<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: user_login.php');
    exit;
}

$conn = getDBConnection();
$userId = (int)$_SESSION['user_id'];
$orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($orderId <= 0) {
    header('Location: order_history.php');
    exit;
}

// Ensure shipping_status column exists
$checkCol = $conn->query("SELECT COUNT(*) AS cnt FROM information_schema.COLUMNS 
    WHERE TABLE_SCHEMA='" . $conn->real_escape_string(DB_NAME) . "' 
    AND TABLE_NAME='orders' 
    AND COLUMN_NAME='shipping_status'");
if ($checkCol && ($row = $checkCol->fetch_assoc()) && (int)$row['cnt'] === 0) {
    $conn->query("ALTER TABLE orders ADD COLUMN shipping_status VARCHAR(50) DEFAULT 'menunggu' AFTER status");
}

$stmt = $conn->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
$stmt->bind_param('ii', $orderId, $userId);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    header('Location: order_history.php');
    exit;
}

$items = $conn->query("SELECT product_name, price, qty, subtotal FROM order_items WHERE order_id = " . (int)$orderId);
$shippingStatus = $order['shipping_status'] ?? 'menunggu';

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
    <title>Detail Pesanan #<?php echo (int)$orderId; ?> - Brownies Premium</title>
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
            <h2 style="margin: 2rem 0; color: var(--dark-brown);">Detail Pesanan #<?php echo (int)$orderId; ?></h2>

            <div style="background: #f9f9f9; padding: 1.5rem; border-radius: 8px; margin-bottom: 2rem;">
                <h3 style="color: var(--dark-brown); margin-bottom: 1rem;">Informasi Pesanan</h3>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div>
                        <p><strong>Pemesan:</strong> <?php echo htmlspecialchars($order['customer_name']); ?></p>
                        <p><strong>Kontak:</strong> <?php echo htmlspecialchars($order['phone']); ?></p>
                        <p><strong>Alamat:</strong><br><?php echo nl2br(htmlspecialchars($order['address'])); ?></p>
                    </div>
                    <div>
                        <p><strong>Metode Pembayaran:</strong> <?php echo htmlspecialchars($order['payment_method']); ?></p>
                        <p><strong>Tanggal:</strong> <?php echo htmlspecialchars($order['created_at']); ?></p>
                        <p><strong>Status Pesanan:</strong> 
                            <span class="badge <?php echo getStatusBadgeClass($order['status']); ?>">
                                <?php echo htmlspecialchars(ucfirst($order['status'])); ?>
                            </span>
                        </p>
                        <p><strong>Status Pengiriman:</strong> 
                            <span class="badge <?php echo getShippingBadgeClass($shippingStatus); ?>">
                                <?php echo htmlspecialchars(ucfirst($shippingStatus)); ?>
                            </span>
                        </p>
                    </div>
                </div>
            </div>

            <div class="admin-table">
                <h3 style="color: var(--dark-brown); margin-bottom: 1rem;">Item Pesanan</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th>Qty</th>
                            <th>Harga</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($items && $items->num_rows > 0): ?>
                            <?php while ($it = $items->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($it['product_name']); ?></td>
                                    <td><?php echo (int)$it['qty']; ?></td>
                                    <td>Rp <?php echo number_format($it['price'], 0, ',', '.'); ?></td>
                                    <td>Rp <?php echo number_format($it['subtotal'], 0, ',', '.'); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" style="text-align:center; padding:1rem;">Tidak ada item.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div style="margin-top: 1rem; text-align: right;">
                <h3 style="color: var(--dark-brown);">Total: Rp <?php echo number_format($order['total'], 0, ',', '.'); ?></h3>
            </div>

            <div style="margin-top: 2rem;">
                <a href="order_history.php" class="btn btn-secondary">Kembali ke Riwayat</a>
            </div>
        </div>
    </main>

    <footer>
        <p>&copy; <?php echo date('Y'); ?> Brownies Premium. All rights reserved.</p>
    </footer>
</body>
</html>
<?php $conn->close(); ?>

