<?php
session_start();

// Hapus session user
unset($_SESSION['user_id']);
unset($_SESSION['user_name']);
unset($_SESSION['user_email']);
unset($_SESSION['user_phone']);

// Optional: Hapus cart juga saat logout (uncomment jika diperlukan)
// unset($_SESSION['cart']);

header('Location: index.php?message=Anda telah berhasil keluar');
exit;

