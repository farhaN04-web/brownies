<?php
session_start();
require_once '../config/database.php';

// Check login
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$id = $_GET['id'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = $_POST['nama'] ?? '';
    $deskripsi = $_POST['deskripsi'] ?? '';
    $harga = $_POST['harga'] ?? 0;
    $stok = $_POST['stok'] ?? 0;
    $kategori = $_POST['kategori'] ?? '';
    $status = $_POST['status'] ?? 'aktif';
    
    if ($nama && $deskripsi && $harga > 0) {
        $conn = getDBConnection();
        $stmt = $conn->prepare("UPDATE produk SET nama = ?, deskripsi = ?, harga = ?, stok = ?, kategori = ?, status = ? WHERE id = ?");
        $stmt->bind_param("ssdissi", $nama, $deskripsi, $harga, $stok, $kategori, $status, $id);
        
        if ($stmt->execute()) {
            header('Location: index.php?success=Produk berhasil diperbarui!');
            exit;
        } else {
            header('Location: index.php?error=Gagal memperbarui produk!');
            exit;
        }
        
        $stmt->close();
        $conn->close();
    } else {
        header('Location: index.php?error=Data tidak lengkap!');
        exit;
    }
}

$conn = getDBConnection();
$stmt = $conn->prepare("SELECT * FROM produk WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$produk = $result->fetch_assoc();
$stmt->close();
$conn->close();

if (!$produk) {
    header('Location: index.php?error=Produk tidak ditemukan!');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Produk - Brownies Premium</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <header>
        <div class="header-container">
            <div class="logo">🍫 Edit Produk</div>
            <nav>
                <ul>
                    <li><a href="index.php">Dashboard</a></li>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main>
        <div class="admin-container">
            <div class="admin-header">
                <h1 style="color: var(--dark-brown);">Edit Produk</h1>
                <a href="index.php" class="btn btn-secondary">Kembali</a>
            </div>

            <div style="background: white; padding: 2rem; border-radius: 15px; box-shadow: 0 5px 15px var(--shadow);">
                <form action="edit.php?id=<?php echo $id; ?>" method="POST">
                    <div class="form-group">
                        <label for="nama">Nama Produk</label>
                        <input type="text" id="nama" name="nama" class="form-control" value="<?php echo htmlspecialchars($produk['nama']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="deskripsi">Deskripsi</label>
                        <textarea id="deskripsi" name="deskripsi" class="form-control" required><?php echo htmlspecialchars($produk['deskripsi']); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="harga">Harga</label>
                        <input type="number" id="harga" name="harga" class="form-control" min="0" step="1000" value="<?php echo $produk['harga']; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="stok">Stok</label>
                        <input type="number" id="stok" name="stok" class="form-control" min="0" value="<?php echo $produk['stok']; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="kategori">Kategori</label>
                        <input type="text" id="kategori" name="kategori" class="form-control" value="<?php echo htmlspecialchars($produk['kategori']); ?>" placeholder="Contoh: Classic, Premium">
                    </div>
                    
                    <div class="form-group">
                        <label for="status">Status</label>
                        <select id="status" name="status" class="form-control" required>
                            <option value="aktif" <?php echo $produk['status'] == 'aktif' ? 'selected' : ''; ?>>Aktif</option>
                            <option value="tidak aktif" <?php echo $produk['status'] == 'tidak aktif' ? 'selected' : ''; ?>>Tidak Aktif</option>
                        </select>
                    </div>
                    
                    <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
                        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                        <a href="index.php" class="btn btn-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <script src="../assets/js/main.js"></script>
</body>
</html>

