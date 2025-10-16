<?php
session_start();
include 'koneksi.php';

$message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];

    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        $user_id = $user['id'];
        $token = bin2hex(random_bytes(32)); // Generate a random token
        $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour')); // Token valid for 1 hour

        // Store token in database
        $stmt_insert = $conn->prepare("INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, ?)");
        $stmt_insert->bind_param("iss", $user_id, $token, $expires_at);
        $stmt_insert->execute();
        $stmt_insert->close();

        // --- SIMULASI PENGIRIMAN EMAIL --- //
        // In a real application, you would send an email to the user with a link like:
        // $reset_link = "http://localhost/tokoonline/reset_password.php?token=" . $token;
        // mail($email, "Reset Password Anda", "Klik link ini untuk reset password: " . $reset_link);
        // For now, we'll just display the link.
        $reset_link = "http://localhost/tokoonline/reset_password.php?token=" . $token;
        $message = '<div class="alert alert-success">Jika email Anda terdaftar, link reset password telah dikirimkan ke email Anda.</div>';

    } else {
        $message = '<div class="alert alert-danger">Email tidak terdaftar.</div>';
    }
    $stmt->close();
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - Wiragunan Store</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="Asset/css/custom.css">
    <style>
        body {
            background-color: var(--secondary-bg);
        }
        .forgot-password-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .forgot-password-card {
            width: 100%;
            max-width: 450px;
            border: none;
            border-radius: 1rem;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <div class="forgot-password-container">
        <div class="card forgot-password-card">
            <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                    <a class="navbar-brand fs-2" href="index.php">Wiragunan Store</a>
                </div>
                <h3 class="text-center mb-1">Lupa Password Anda?</h3>
                <p class="text-center text-muted mb-4">Masukkan email Anda untuk mereset password.</p>
                
                <?php echo $message; ?>

                <form action="forgot_password.php" method="post">
                    <div class="mb-3">
                        <label for="email" class="form-label">Alamat Email</label>
                        <input type="email" class="form-control form-control-lg" id="email" name="email" required>
                    </div>
                    <div class="d-grid mt-4">
                        <button type="submit" class="btn btn-dark btn-lg">Kirim Link Reset</button>
                    </div>
                </form>
                <div class="text-center mt-4">
                    <p class="text-muted">Ingat password Anda? <a href="login.php">Login di sini</a></p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>