<?php
session_start();
include 'koneksi.php';

$total_cart_items = 0;
if (isset($_SESSION['keranjang']) && is_array($_SESSION['keranjang'])) {
    foreach ($_SESSION['keranjang'] as $item_id => $quantity) {
        $total_cart_items += $quantity;
    }
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';

// Fetch current user's hashed password for verification
$stmt_fetch_pass = $conn->prepare("SELECT password FROM users WHERE id = ?");
$stmt_fetch_pass->bind_param("i", $user_id);
$stmt_fetch_pass->execute();
$result_fetch_pass = $stmt_fetch_pass->get_result();
$user_data = $result_fetch_pass->fetch_assoc();
$current_hashed_password = $user_data['password'];
$stmt_fetch_pass->close();

// Handle password update
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $current_password_input = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_new_password = $_POST['confirm_new_password'];

    // Verify current password
    if (!password_verify($current_password_input, $current_hashed_password)) {
        $message = '<div class="alert alert-danger">Password lama salah.</div>';
    } elseif ($new_password !== $confirm_new_password) {
        $message = '<div class="alert alert-danger">Password baru dan konfirmasi password tidak cocok.</div>';
    } elseif (strlen($new_password) < 6) { // Example: minimum password length
        $message = '<div class="alert alert-danger">Password baru minimal 6 karakter.</div>';
    } else {
        $hashed_new_password = password_hash($new_password, PASSWORD_DEFAULT);

        $stmt_update = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt_update->bind_param("si", $hashed_new_password, $user_id);

        if ($stmt_update->execute()) {
            $message = '<div class="alert alert-success">Password berhasil diperbarui!</div>';
        } else {
            $message = '<div class="alert alert-danger">Gagal memperbarui password: ' . $conn->error . '</div>';
        }
        $stmt_update->close();
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ubah Sandi - Wiragunan Store</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="Asset/css/custom.css">
</head>
<body>

    <!-- Header (assuming a common header structure or include) -->
    <header class="header-section">
        <nav class="navbar navbar-expand-lg">
            <div class="container">
                <a class="navbar-brand" href="index.php">Wiragunan Store</a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarNav">
                    <div class="mx-auto">
                        <form class="d-flex search-form" action="index.php" method="GET">
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-search"></i></span>
                                <input class="form-control" type="search" name="search" placeholder="Cari sepatu..." aria-label="Search">
                            </div>
                        </form>
                    </div>
                    <ul class="navbar-nav align-items-center">
                        <li class="nav-item">
                            <a class="nav-link position-relative" href="keranjang.php">
                                <i class="bi bi-cart fs-5"></i>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                    <?php echo $total_cart_items; ?>
                                    <span class="visually-hidden">items in cart</span>
                                </span>
                            </a>
                        </li>
                        <?php if (isset($_SESSION['user_id'])) { ?>
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="bi bi-person-circle fs-5 me-2"></i>
                                    <span class="d-none d-lg-inline"><?php echo htmlspecialchars($_SESSION['user_nama'] ?? 'Pengguna'); ?></span>
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                                    <li><a class="dropdown-item" href="riwayat.php">Riwayat Pesanan</a></li>
                                    <li><a class="dropdown-item" href="ubah_alamat.php">Ubah Alamat</a></li>
                                    <li><a class="dropdown-item" href="profile.php">Profil Saya</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                                </ul>
                            </li>
                        <?php } else { ?>
                            <li class="nav-item">
                                <a class="nav-link" href="login.php"><i class="bi bi-box-arrow-in-right fs-5"></i> <span class="d-none d-lg-inline">Login</span></a>
                            </li>
                        <?php } ?>
                    </ul>
                </div>
            </div>
        </nav>
    </header>

    <main class="py-5">
        <div class="container">
            <h2 class="mb-4">Ubah Sandi</h2>
            <?php echo $message; ?>
            <div class="card">
                <div class="card-body">
                    <form action="change_password.php" method="post">
                        <div class="mb-3">
                            <label for="current_password" class="form-label">Password Lama</label>
                            <input type="password" class="form-control" id="current_password" name="current_password" required>
                        </div>
                        <div class="mb-3">
                            <label for="new_password" class="form-label">Password Baru</label>
                            <input type="password" class="form-control" id="new_password" name="new_password" required>
                        </div>
                        <div class="mb-3">
                            <label for="confirm_new_password" class="form-label">Konfirmasi Password Baru</label>
                            <input type="password" class="form-control" id="confirm_new_password" name="confirm_new_password" required>
                        </div>
                        <button type="submit" class="btn btn-dark">Ubah Sandi</button>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer (assuming a common footer structure or include) -->
    <footer class="footer-section mt-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4">
                    <h5 class="footer-title">Wiragunan Store</h5>
                    <p>Toko sepatu online terpercaya dengan koleksi terlengkap dan kualitas terbaik.</p>
                </div>
                <div class="col-lg-2 col-md-4 col-6">
                    <h5 class="footer-subtitle">Kategori</h5>
                    <ul class="list-unstyled footer-links">
                        <li><a href="#">Casual</a></li>
                        <li><a href="#">Formal</a></li>
                        <li><a href="#">Olahraga</a></li>
                        <li><a href="#">Sneakers</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 col-md-4 col-6">
                    <h5 class="footer-subtitle">Customer Service</h5>
                    <ul class="list-unstyled footer-links">
                        <li><a href="#">Bantuan</a></li>
                        <li><a href="#">Kebijakan Return</a></li>
                        <li><a href="#">Panduan Ukuran</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 col-md-4">
                    <h5 class="footer-subtitle">Kontak</h5>
                    <ul class="list-unstyled footer-links">
                        <li>Email: info@wiragunan.com</li>
                        <li>Telepon: (021) 123-4567</li>
                        <li>WhatsApp: +62 812-3456-7890</li>
                    </ul>
                </div>
            </div>
            <hr class="footer-divider">
            <div class="text-center">
                <p class="mb-0">&copy; <?php echo date("Y"); ?> Wiragunan Store. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>