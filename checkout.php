<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    header('Location: cart.php?error=Keranjang kosong');
    exit;
}

$conn = getDBConnection();

// Ensure orders tables exist
$conn->query("CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    customer_name VARCHAR(255) NOT NULL,
    phone VARCHAR(50) NOT NULL,
    address TEXT NOT NULL,
    payment_method VARCHAR(50) NOT NULL,
    total DECIMAL(12,2) NOT NULL,
    status VARCHAR(50) DEFAULT 'baru',
    shipping_status VARCHAR(50) DEFAULT 'menunggu',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// Ensure user_id column exists if table was created earlier without it
$checkCol = $conn->query("SELECT COUNT(*) AS cnt FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='" . $conn->real_escape_string(DB_NAME) . "' AND TABLE_NAME='orders' AND COLUMN_NAME='user_id'");
if ($checkCol && ($row = $checkCol->fetch_assoc()) && (int)$row['cnt'] === 0) {
    $conn->query('ALTER TABLE orders ADD COLUMN user_id INT NULL AFTER id');
}

// Ensure shipping_status column exists
$checkShipCol = $conn->query("SELECT COUNT(*) AS cnt FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='" . $conn->real_escape_string(DB_NAME) . "' AND TABLE_NAME='orders' AND COLUMN_NAME='shipping_status'");
if ($checkShipCol && ($row = $checkShipCol->fetch_assoc()) && (int)$row['cnt'] === 0) {
    $conn->query("ALTER TABLE orders ADD COLUMN shipping_status VARCHAR(50) DEFAULT 'menunggu' AFTER status");
}

$conn->query("CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    product_name VARCHAR(255) NOT NULL,
    price DECIMAL(12,2) NOT NULL,
    qty INT NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

function recalcTotal($items) {
    $sum = 0.0;
    foreach ($items as $i) { $sum += ((float)$i['price']) * ((int)$i['qty']); }
    return $sum;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['customer_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $payment = trim($_POST['payment_method'] ?? 'COD');

    if ($name === '' || $phone === '' || $address === '') {
        $error = 'Harap lengkapi semua data';
    } else {
        $conn->begin_transaction();
        try {
            // Validate stock before placing order
            foreach ($_SESSION['cart'] as $key => $item) {
                $pid = (int)$item['product_id'];
                $qty = (int)$item['qty'];
                $stmt = $conn->prepare('SELECT stok, nama, harga FROM produk WHERE id = ? FOR UPDATE');
                $stmt->bind_param('i', $pid);
                $stmt->execute();
                $res = $stmt->get_result();
                $prod = $res->fetch_assoc();
                if (!$prod) { throw new Exception('Produk tidak ditemukan'); }
                if ($qty > (int)$prod['stok']) { throw new Exception('Stok tidak mencukupi untuk ' . $prod['nama']); }
                // Update price to latest
                $_SESSION['cart'][$key]['price'] = (float)$prod['harga'];
            }

            $total = recalcTotal($_SESSION['cart']);

            $stmt = $conn->prepare('INSERT INTO orders (user_id, customer_name, phone, address, payment_method, total, status, shipping_status) VALUES (?,?,?,?,?,?,?,?)');
            $uid = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
            $defaultStatus = 'baru';
            $defaultShippingStatus = 'menunggu';
            // bind as null-safe by using i for int and letting null convert
            $stmt->bind_param('issssdss', $uid, $name, $phone, $address, $payment, $total, $defaultStatus, $defaultShippingStatus);
            $stmt->execute();
            $orderId = $stmt->insert_id;

            $itemStmt = $conn->prepare('INSERT INTO order_items (order_id, product_id, product_name, price, qty, subtotal) VALUES (?,?,?,?,?,?)');
            $stockStmt = $conn->prepare('UPDATE produk SET stok = stok - ? WHERE id = ?');

            foreach ($_SESSION['cart'] as $item) {
                $pid = (int)$item['product_id'];
                $qty = (int)$item['qty'];
                $price = (float)$item['price'];
                $nameProd = $item['name'];
                $subtotal = $price * $qty;
                $itemStmt->bind_param('iisdid', $orderId, $pid, $nameProd, $price, $qty, $subtotal);
                $itemStmt->execute();
                $stockStmt->bind_param('ii', $qty, $pid);
                $stockStmt->execute();
            }

            $conn->commit();
            $_SESSION['cart'] = [];
            header('Location: order_success.php?id=' . $orderId);
            exit;
        } catch (Exception $e) {
            $conn->rollback();
            $error = $e->getMessage();
        }
    }
}

$totalNow = recalcTotal($_SESSION['cart']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Brownies Premium</title>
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
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li><a href="#">Halo, <?php echo htmlspecialchars($_SESSION['user_name']); ?></a></li>
                        <li><a href="user_logout.php">Keluar</a></li>
                    <?php else: ?>
                        <li><a href="user_login.php">Masuk</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>

    <main>
        <div class="container">
            <h2 style="margin: 2rem 0; color: var(--dark-brown);">Checkout</h2>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
                <div>
                    <h3>Data Pemesan</h3>
                    <form action="checkout.php" method="POST">
                        <div class="form-group">
                            <label for="customer_name">Nama Lengkap</label>
                            <input id="customer_name" class="form-control" type="text" name="customer_name" value="<?php echo isset($_SESSION['user_name']) ? htmlspecialchars($_SESSION['user_name']) : ''; ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="phone">No. HP/WA</label>
                            <input id="phone" class="form-control" type="text" name="phone" value="<?php echo isset($_SESSION['user_phone']) ? htmlspecialchars($_SESSION['user_phone']) : ''; ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="address">Alamat</label>
                            <textarea id="address" class="form-control" name="address" rows="4" required></textarea>
                        </div>
                        <div class="form-group">
                            <label for="payment_method">Metode Pembayaran</label>
                            <select id="payment_method" class="form-control" name="payment_method">
                                <option value="COD">COD</option>
                                <option value="Transfer">Transfer Bank</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-success">Buat Pesanan</button>
                    </form>
                </div>
                <div>
                    <h3>Ringkasan Pesanan</h3>
                    <div class="admin-table">
                        <table>
                            <thead>
                                <tr>
                                    <th>Produk</th>
                                    <th>Qty</th>
                                    <th>Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($_SESSION['cart'] as $item): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($item['name']); ?></td>
                                        <td><?php echo (int)$item['qty']; ?></td>
                                        <td>Rp <?php echo number_format($item['price'] * $item['qty'], 0, ',', '.'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div style="margin-top: 1rem;">
                        <strong>Total: Rp <?php echo number_format($totalNow, 0, ',', '.'); ?></strong>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer>
        <p>&copy; <?php echo date('Y'); ?> Brownies Premium. All rights reserved.</p>
    </footer>
</body>
</html>
<?php $conn->close(); ?>


