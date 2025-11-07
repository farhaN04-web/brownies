<?php
session_start();
require_once 'config/database.php';

$conn = getDBConnection();
$query = "SELECT * FROM produk WHERE status = 'aktif' ORDER BY created_at DESC";
$result = $conn->query($query);

function getCartCount() {
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        return 0;
    }
    $total = 0;
    foreach ($_SESSION['cart'] as $item) {
        $total += (int)$item['qty'];
    }
    return $total;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Brownies Premium - Toko Brownies Terbaik</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header>
        <div class="header-container">
            <div class="logo">🍫 Brownies Premium</div>
            <nav>
                <ul>
                    <li><a href="index.php">Beranda</a></li>
                    <li><a href="#produk">Produk</a></li>
                    <li><a href="cart.php">Keranjang (<?php echo getCartCount(); ?>)</a></li>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li><a href="order_history.php">Riwayat Pesanan</a></li>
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
            <?php if (isset($_GET['message'])): ?>
                <div class="alert alert-success" style="margin: 1rem 0;">
                    <?php echo htmlspecialchars($_GET['message']); ?>
                </div>
            <?php endif; ?>
            
            <section class="hero">
                <h1>Selamat Datang di Brownies Premium</h1>
                <p>Nikmati berbagai varian brownies berkualitas tinggi dengan cita rasa yang menggoda</p>
            </section>

            <section id="produk">
                <h2 style="text-align: center; margin: 3rem 0 2rem; color: var(--dark-brown); font-size: 2.5rem;">Katalog Produk</h2>
                <div class="products-grid">
                    <?php if ($result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <div class="product-card">
                                <div class="product-image">
                                    <?php if ($row['gambar']): ?>
                                        <img src="<?php echo htmlspecialchars($row['gambar']); ?>" alt="<?php echo htmlspecialchars($row['nama']); ?>" style="width: 100%; height: 100%; object-fit: cover;">
                                    <?php else: ?>
                                        <span>🍫</span>
                                    <?php endif; ?>
                                </div>
                                <div class="product-info">
                                    <h3 class="product-name"><?php echo htmlspecialchars($row['nama']); ?></h3>
                                    <p class="product-description"><?php echo htmlspecialchars($row['deskripsi']); ?></p>
                                    <div class="product-footer">
                                        <div class="product-price">Rp <?php echo number_format($row['harga'], 0, ',', '.'); ?></div>
                                        <div class="product-stock">Stok: <?php echo $row['stok']; ?></div>
                                    </div>
                                    <?php if ($row['kategori']): ?>
                                        <div style="margin-top: 0.5rem;">
                                            <span class="badge badge-success"><?php echo htmlspecialchars($row['kategori']); ?></span>
                                        </div>
                                    <?php endif; ?>
                                    <form action="cart.php" method="POST" style="margin-top: 0.75rem; display: flex; gap: 0.5rem; align-items: center;">
                                        <input type="hidden" name="action" value="add">
                                        <input type="hidden" name="product_id" value="<?php echo (int)$row['id']; ?>">
                                        <label for="qty_<?php echo (int)$row['id']; ?>" style="font-size: 0.9rem; color: #555;">Qty</label>
                                        <input id="qty_<?php echo (int)$row['id']; ?>" type="number" name="qty" min="1" max="<?php echo (int)$row['stok']; ?>" value="1" style="width: 70px; padding: 0.4rem;">
                                        <button type="submit" class="btn btn-primary" style="padding: 0.5rem 0.9rem;">Tambah ke Keranjang</button>
                                    </form>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div style="grid-column: 1 / -1; text-align: center; padding: 3rem;">
                            <p style="font-size: 1.2rem; color: #666;">Belum ada produk tersedia saat ini.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </main>

    <footer>
        <p>&copy; <?php echo date('Y'); ?> Brownies Premium. All rights reserved.</p>
    </footer>

    <script src="assets/js/main.js"></script>
</body>
</html>
<?php $conn->close(); ?>

