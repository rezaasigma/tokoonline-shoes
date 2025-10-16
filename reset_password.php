<?php
session_start();
include 'koneksi.php';

$message = '';
$token_valid = false;
$user_id = null;

if (isset($_GET['token'])) {
    $token = $_GET['token'];

    $stmt = $conn->prepare("SELECT user_id, expires_at FROM password_resets WHERE token = ?");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $reset_data = $result->fetch_assoc();
        if (new DateTime() < new DateTime($reset_data['expires_at'])) {
            $token_valid = true;
            $user_id = $reset_data['user_id'];
        } else {
            $message = '<div class="alert alert-danger">Token reset password telah kadaluarsa.</div>';
        }
    } else {
        $message = '<div class="alert alert-danger">Token reset password tidak valid.</div>';
    }
    $stmt->close();
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && $token_valid) {
    $new_password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if ($new_password === $confirm_password) {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

        // Update user password
        $stmt_update = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt_update->bind_param("si", $hashed_password, $user_id);
        $stmt_update->execute();
        $stmt_update->close();

        // Invalidate token
        $stmt_delete = $conn->prepare("DELETE FROM password_resets WHERE token = ?");
        $stmt_delete->bind_param("s", $token);
        $stmt_delete->execute();
        $stmt_delete->close();

        $message = '<div class="alert alert-success">Password Anda berhasil direset. Silakan <a href="login.php">Login</a>.</div>';
        $token_valid = false; // Prevent showing the form again

    } else {
        $message = '<div class="alert alert-danger">Password baru dan konfirmasi password tidak cocok.</div>';
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Wiragunan Store</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="Asset/css/custom.css">
    <style>
        body {
            background-color: var(--secondary-bg);
        }
        .reset-password-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .reset-password-card {
            width: 100%;
            max-width: 450px;
            border: none;
            border-radius: 1rem;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <div class="reset-password-container">
        <div class="card reset-password-card">
            <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                    <a class="navbar-brand fs-2" href="index.php">Wiragunan Store</a>
                </div>
                <h3 class="text-center mb-1">Reset Password</h3>
                <p class="text-center text-muted mb-4">Masukkan password baru Anda.</p>
                
                <?php echo $message; ?>

                <?php if ($token_valid): ?>
                    <form action="reset_password.php?token=<?php echo htmlspecialchars($token); ?>" method="post">
                        <div class="mb-3">
                            <label for="password" class="form-label">Password Baru</label>
                            <input type="password" class="form-control form-control-lg" id="password" name="password" required>
                        </div>
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">Konfirmasi Password Baru</label>
                            <input type="password" class="form-control form-control-lg" id="confirm_password" name="confirm_password" required>
                        </div>
                        <div class="d-grid mt-4">
                            <button type="submit" class="btn btn-dark btn-lg">Reset Password</button>
                        </div>
                    </form>
                <?php endif; ?>
                <div class="text-center mt-4">
                    <p class="text-muted">Ingat password Anda? <a href="login.php">Login di sini</a></p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>