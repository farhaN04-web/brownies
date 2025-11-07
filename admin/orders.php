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

$query = "SELECT o.id, o.customer_name, o.phone, o.total, o.status, o.shipping_status, o.created_at, u.email AS user_email
          FROM orders o
          LEFT JOIN users u ON u.id = o.user_id
          ORDER BY o.created_at DESC";
$result = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan - Admin Panel</title>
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
                <h1 style="color: var(--dark-brown);">Daftar Pesanan</h1>
            </div>

            <div class="admin-table">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Tanggal</th>
                            <th>Pemesan</th>
                            <th>Kontak</th>
                            <th>Email User</th>
                            <th>Total</th>
                            <th>Status Pesanan</th>
                            <th>Status Pengiriman</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result && $result->num_rows > 0): ?>
                            <?php while ($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td>#<?php echo (int)$row['id']; ?></td>
                                    <td><?php echo htmlspecialchars($row['created_at']); ?></td>
                                    <td><?php echo htmlspecialchars($row['customer_name']); ?></td>
                                    <td><?php echo htmlspecialchars($row['phone']); ?></td>
                                    <td><?php echo htmlspecialchars($row['user_email'] ?? '-'); ?></td>
                                    <td>Rp <?php echo number_format($row['total'], 0, ',', '.'); ?></td>
                                    <td>
                                        <span class="badge <?php 
                                            echo $row['status'] === 'baru' ? 'badge-success' : 
                                                ($row['status'] === 'diproses' ? 'badge-warning' : 
                                                ($row['status'] === 'selesai' ? 'badge-primary' : 'badge-danger')); 
                                        ?>">
                                            <?php echo htmlspecialchars(ucfirst($row['status'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php 
                                        $shipStatus = $row['shipping_status'] ?? 'menunggu';
                                        ?>
                                        <span class="badge <?php 
                                            echo $shipStatus === 'menunggu' ? 'badge-secondary' : 
                                                ($shipStatus === 'dikemas' ? 'badge-warning' : 
                                                ($shipStatus === 'dikirim' ? 'badge-primary' : 
                                                ($shipStatus === 'sampai' ? 'badge-success' : 'badge-danger'))); 
                                        ?>">
                                            <?php echo htmlspecialchars(ucfirst($shipStatus)); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a class="btn btn-secondary" href="order_detail.php?id=<?php echo (int)$row['id']; ?>">Detail</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" style="text-align:center; padding:2rem;">Belum ada pesanan.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <footer>
        <p>&copy; <?php echo date('Y'); ?> Brownies Premium. All rights reserved.</p>
    </footer>
</body>
</html>
<?php $conn->close(); ?>




