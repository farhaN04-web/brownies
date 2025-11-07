<?php
session_start();
require_once 'config/database.php';

$conn = getDBConnection();

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

function findProductById($conn, $productId) {
    $stmt = $conn->prepare("SELECT id, nama, harga, stok, gambar FROM produk WHERE id = ? AND status = 'aktif'");
    $stmt->bind_param('i', $productId);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

function addToCart($conn, $productId, $qty) {
    $product = findProductById($conn, $productId);
    if (!$product) {
        return 'Produk tidak ditemukan atau tidak aktif';
    }
    if ($qty < 1) {
        $qty = 1;
    }
    if ($qty > (int)$product['stok']) {
        $qty = (int)$product['stok'];
    }
    $key = (string)$product['id'];
    if (!isset($_SESSION['cart'][$key])) {
        $_SESSION['cart'][$key] = [
            'product_id' => (int)$product['id'],
            'name' => $product['nama'],
            'price' => (float)$product['harga'],
            'qty' => 0,
            'image' => $product['gambar'] ?? null,
        ];
    }
    $newQty = (int)$_SESSION['cart'][$key]['qty'] + (int)$qty;
    if ($newQty > (int)$product['stok']) {
        $newQty = (int)$product['stok'];
    }
    $_SESSION['cart'][$key]['qty'] = $newQty;
    return null;
}

function updateCartItem($conn, $productId, $qty) {
    $product = findProductById($conn, $productId);
    if (!$product) {
        return 'Produk tidak ditemukan';
    }
    $key = (string)$productId;
    if (!isset($_SESSION['cart'][$key])) {
        return 'Item tidak ada di keranjang';
    }
    if ($qty < 1) {
        unset($_SESSION['cart'][$key]);
        return null;
    }
    if ($qty > (int)$product['stok']) {
        $qty = (int)$product['stok'];
    }
    $_SESSION['cart'][$key]['qty'] = (int)$qty;
    return null;
}

function removeCartItem($productId) {
    $key = (string)$productId;
    if (isset($_SESSION['cart'][$key])) {
        unset($_SESSION['cart'][$key]);
    }
}

$message = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $productId = (int)($_POST['product_id'] ?? 0);
        $qty = (int)($_POST['qty'] ?? 1);
        $message = addToCart($conn, $productId, $qty);
        header('Location: cart.php' . ($message ? ('?error=' . urlencode($message)) : '?success=Ditambahkan ke keranjang'));
        exit;
    }
    if ($action === 'update') {
        foreach (($_POST['items'] ?? []) as $pid => $qty) {
            updateCartItem($conn, (int)$pid, (int)$qty);
        }
        header('Location: cart.php?success=Keranjang diperbarui');
        exit;
    }
    if ($action === 'remove') {
        $productId = (int)($_POST['product_id'] ?? 0);
        removeCartItem($productId);
        header('Location: cart.php?success=Item dihapus');
        exit;
    }
}

function cartTotals() {
    $subtotal = 0.0;
    foreach ($_SESSION['cart'] as $item) {
        $subtotal += ((float)$item['price']) * ((int)$item['qty']);
    }
    return [
        'subtotal' => $subtotal,
    ];
}

[$subtotal] = [cartTotals()['subtotal']];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Belanja - Brownies Premium</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .cart-table table { width: 100%; border-collapse: collapse; }
        .cart-table th, .cart-table td { padding: 0.75rem; border-bottom: 1px solid #eee; text-align: left; }
        .cart-actions { display: flex; gap: 0.75rem; justify-content: flex-end; margin-top: 1rem; }
    </style>
    </head>
<body>
    <header>
        <div class="header-container">
            <div class="logo">🍫 Brownies Premium</div>
            <nav>
                <ul>
                    <li><a href="index.php">Beranda</a></li>
                    <li><a href="cart.php">Keranjang (<?php echo array_sum(array_map(function($i){return (int)$i['qty'];}, $_SESSION['cart'])); ?>)</a></li>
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
            <h2 style="margin: 2rem 0; color: var(--dark-brown);">Keranjang Belanja</h2>

            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($_GET['success']); ?></div>
            <?php endif; ?>
            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($_GET['error']); ?></div>
            <?php endif; ?>

            <?php if (empty($_SESSION['cart'])): ?>
                <p>Keranjang Anda kosong. <a href="index.php">Belanja sekarang</a>.</p>
            <?php else: ?>
                <form action="cart.php" method="POST">
                    <input type="hidden" name="action" value="update">
                    <div class="cart-table">
                        <table>
                            <thead>
                                <tr>
                                    <th>Produk</th>
                                    <th>Harga</th>
                                    <th>Qty</th>
                                    <th>Subtotal</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($_SESSION['cart'] as $item): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($item['name']); ?></strong>
                                        </td>
                                        <td>Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></td>
                                        <td>
                                            <input type="number" name="items[<?php echo (int)$item['product_id']; ?>]" min="1" value="<?php echo (int)$item['qty']; ?>" style="width: 80px; padding: 0.3rem;">
                                        </td>
                                        <td>Rp <?php echo number_format($item['price'] * $item['qty'], 0, ',', '.'); ?></td>
                                        <td>
                                            <form action="cart.php" method="POST" style="display:inline;">
                                                <input type="hidden" name="action" value="remove">
                                                <input type="hidden" name="product_id" value="<?php echo (int)$item['product_id']; ?>">
                                                <button type="submit" class="btn btn-danger" style="padding: 0.35rem 0.6rem;">Hapus</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div style="margin-top: 1rem; display:flex; justify-content: space-between; align-items: center;">
                        <div>
                            <strong>Total: Rp <?php echo number_format($subtotal, 0, ',', '.'); ?></strong>
                        </div>
                        <div class="cart-actions">
                            <a href="index.php" class="btn btn-secondary">Lanjut Belanja</a>
                            <button type="submit" class="btn btn-primary">Perbarui Keranjang</button>
                            <a class="btn btn-success" href="checkout.php">Checkout</a>
                        </div>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </main>

    <footer>
        <p>&copy; <?php echo date('Y'); ?> Brownies Premium. All rights reserved.</p>
    </footer>
</body>
</html>
<?php $conn->close(); ?>


