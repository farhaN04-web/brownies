<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$conn = getDBConnection();

$orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($orderId <= 0) {
    header('Location: orders.php');
    exit;
}

$stmt = $conn->prepare("SELECT o.*, u.email AS user_email FROM orders o LEFT JOIN users u ON u.id = o.user_id WHERE o.id = ?");
$stmt->bind_param('i', $orderId);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    header('Location: orders.php');
    exit;
}

// Ensure shipping_status column exists
$checkCol = $conn->query("SELECT COUNT(*) AS cnt FROM information_schema.COLUMNS 
    WHERE TABLE_SCHEMA='" . $conn->real_escape_string(DB_NAME) . "' 
    AND TABLE_NAME='orders' 
    AND COLUMN_NAME='shipping_status'");
if ($checkCol && ($row = $checkCol->fetch_assoc()) && (int)$row['cnt'] === 0) {
    $conn->query("ALTER TABLE orders ADD COLUMN shipping_status VARCHAR(50) DEFAULT 'menunggu' AFTER status");
    // Reload order data
    $stmt = $conn->prepare("SELECT o.*, u.email AS user_email FROM orders o LEFT JOIN users u ON u.id = o.user_id WHERE o.id = ?");
    $stmt->bind_param('i', $orderId);
    $stmt->execute();
    $order = $stmt->get_result()->fetch_assoc();
}

$items = $conn->query("SELECT product_name, price, qty, subtotal FROM order_items WHERE order_id = " . (int)$orderId);
$shippingStatus = $order['shipping_status'] ?? 'menunggu';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pesanan #<?php echo (int)$orderId; ?> - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <header>
        <div class="header-container">
            <div class="logo">🍫 Admin Panel</div>
            <nav>
                <ul>
                    <li><a href="index.php">Produk</a></li>
                    <li><a href="orders.php">Pesanan</a></li>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main>
        <div class="admin-container">
            <div class="admin-header">
                <h1 style="color: var(--dark-brown);">Detail Pesanan #<?php echo (int)$orderId; ?></h1>
            </div>

            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($_GET['success']); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-error">
                    <?php echo htmlspecialchars($_GET['error']); ?>
                </div>
            <?php endif; ?>

            <div style="margin-bottom:1rem;">
                <p><strong>Pemesan:</strong> <?php echo htmlspecialchars($order['customer_name']); ?> (<?php echo htmlspecialchars($order['phone']); ?>)</p>
                <p><strong>Email User:</strong> <?php echo htmlspecialchars($order['user_email'] ?? '-'); ?></p>
                <p><strong>Alamat:</strong> <?php echo nl2br(htmlspecialchars($order['address'])); ?></p>
                <p><strong>Metode Pembayaran:</strong> <?php echo htmlspecialchars($order['payment_method']); ?></p>
                <p><strong>Status Pesanan:</strong> 
                    <span class="badge <?php 
                        echo $order['status'] === 'baru' ? 'badge-success' : 
                            ($order['status'] === 'diproses' ? 'badge-warning' : 
                            ($order['status'] === 'selesai' ? 'badge-primary' : 'badge-danger')); 
                    ?>">
                        <?php echo htmlspecialchars(ucfirst($order['status'])); ?>
                    </span>
                </p>
                <p><strong>Status Pengiriman:</strong> 
                    <span class="badge <?php 
                        echo $shippingStatus === 'menunggu' ? 'badge-secondary' : 
                            ($shippingStatus === 'dikemas' ? 'badge-warning' : 
                            ($shippingStatus === 'dikirim' ? 'badge-primary' : 
                            ($shippingStatus === 'sampai' ? 'badge-success' : 'badge-danger'))); 
                    ?>">
                        <?php echo htmlspecialchars(ucfirst($shippingStatus)); ?>
                    </span>
                </p>
                <p><strong>Tanggal:</strong> <?php echo htmlspecialchars($order['created_at']); ?></p>
            </div>

            <!-- Form Update Status -->
            <div style="background: #f9f9f9; padding: 1.5rem; border-radius: 8px; margin-bottom: 2rem;">
                <h3 style="color: var(--dark-brown); margin-bottom: 1rem;">Update Status</h3>
                <form action="update_status.php" method="POST">
                    <input type="hidden" name="order_id" value="<?php echo (int)$orderId; ?>">
                    
                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label for="status"><strong>Status Pesanan</strong></label>
                        <select id="status" name="status" class="form-control" required>
                            <option value="baru" <?php echo $order['status'] === 'baru' ? 'selected' : ''; ?>>Baru</option>
                            <option value="diproses" <?php echo $order['status'] === 'diproses' ? 'selected' : ''; ?>>Diproses</option>
                            <option value="selesai" <?php echo $order['status'] === 'selesai' ? 'selected' : ''; ?>>Selesai</option>
                            <option value="dibatalkan" <?php echo $order['status'] === 'dibatalkan' ? 'selected' : ''; ?>>Dibatalkan</option>
                        </select>
                    </div>

                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label for="shipping_status"><strong>Status Pengiriman</strong></label>
                        <select id="shipping_status" name="shipping_status" class="form-control" required>
                            <option value="menunggu" <?php echo $shippingStatus === 'menunggu' ? 'selected' : ''; ?>>Menunggu</option>
                            <option value="dikemas" <?php echo $shippingStatus === 'dikemas' ? 'selected' : ''; ?>>Dikemas</option>
                            <option value="dikirim" <?php echo $shippingStatus === 'dikirim' ? 'selected' : ''; ?>>Dikirim</option>
                            <option value="sampai" <?php echo $shippingStatus === 'sampai' ? 'selected' : ''; ?>>Sampai</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary">Update Status</button>
                </form>
            </div>

            <div class="admin-table">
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
                            <tr><td colspan="4" style="text-align:center; padding:1rem;">Tidak ada item.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div style="margin-top: 1rem;">
                <strong>Total: Rp <?php echo number_format($order['total'], 0, ',', '.'); ?></strong>
            </div>
        </div>
    </main>

    <footer>
        <p>&copy; <?php echo date('Y'); ?> Brownies Premium. All rights reserved.</p>
    </footer>
</body>
</html>
<?php $conn->close(); ?>




