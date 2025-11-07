<?php
session_start();
require_once 'config/database.php';

$conn = getDBConnection();

// Ensure users table exists
$conn->query("CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    phone VARCHAR(50) DEFAULT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$error = null;
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mode = $_POST['mode'] ?? 'login';
    if ($mode === 'register') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        if ($name === '' || $email === '' || $password === '') {
            $error = 'Nama, email, dan password wajib diisi';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $conn->prepare('INSERT INTO users (name, email, phone, password) VALUES (?,?,?,?)');
            if (!$stmt) {
                $error = 'Terjadi kesalahan server';
            } else {
                $stmt->bind_param('ssss', $name, $email, $phone, $hash);
                try {
                    $stmt->execute();
                    $success = 'Registrasi berhasil. Silakan masuk.';
                } catch (Throwable $e) {
                    if (strpos($e->getMessage(), 'Duplicate') !== false) {
                        $error = 'Email sudah terdaftar';
                    } else {
                        $error = 'Gagal registrasi';
                    }
                }
            }
        }
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        if ($email === '' || $password === '') {
            $error = 'Email dan password wajib diisi';
        } else {
            $stmt = $conn->prepare('SELECT id, name, email, password, phone FROM users WHERE email = ?');
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $res = $stmt->get_result();
            $user = $res->fetch_assoc();
            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = (int)$user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_phone'] = $user['phone'];
                header('Location: index.php');
                exit;
            } else {
                $error = 'Email atau password salah';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk / Daftar - Brownies Premium</title>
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
        <div class="container">
            <h2 style="margin: 2rem 0; color: var(--dark-brown);">Masuk / Daftar</h2>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:2rem;">
                <div>
                    <h3>Masuk</h3>
                    <form action="user_login.php" method="POST">
                        <input type="hidden" name="mode" value="login">
                        <div class="form-group">
                            <label for="login_email">Email</label>
                            <input id="login_email" name="email" type="email" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label for="login_password">Password</label>
                            <input id="login_password" name="password" type="password" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Masuk</button>
                    </form>
                </div>
                <div>
                    <h3>Daftar</h3>
                    <form action="user_login.php" method="POST">
                        <input type="hidden" name="mode" value="register">
                        <div class="form-group">
                            <label for="reg_name">Nama Lengkap</label>
                            <input id="reg_name" name="name" type="text" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label for="reg_email">Email</label>
                            <input id="reg_email" name="email" type="email" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label for="reg_phone">No. HP/WA (opsional)</label>
                            <input id="reg_phone" name="phone" type="text" class="form-control">
                        </div>
                        <div class="form-group">
                            <label for="reg_password">Password</label>
                            <input id="reg_password" name="password" type="password" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-success">Daftar</button>
                    </form>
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




