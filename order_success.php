<?php
require_once 'config/database.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pemesanan Berhasil - Brownies Premium</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header>
        <div class="header-container">
            <div class="logo">🍫 Brownies Premium</div>
            <nav>
                <ul>
                    <li><a href="index.php">Beranda</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main>
        <div class="container" style="text-align: center; padding: 3rem 1rem;">
            <h2 style="color: var(--dark-brown);">Terima kasih! Pesanan Anda berhasil dibuat.</h2>
            <?php if (isset($_GET['id'])): ?>
                <p>Kode pesanan Anda: <strong>#<?php echo (int)$_GET['id']; ?></strong></p>
            <?php endif; ?>
            <p>Kami akan segera memproses pesanan Anda.</p>
            <div style="margin-top: 1.5rem;">
                <a href="index.php" class="btn btn-primary">Kembali ke Beranda</a>
            </div>
        </div>
    </main>

    <footer>
        <p>&copy; <?php echo date('Y'); ?> Brownies Premium. All rights reserved.</p>
    </footer>
</body>
</html>




