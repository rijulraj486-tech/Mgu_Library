<?php
header('Location: forgot_password_secure.php', true, 302);
exit;

require_once '../config/session_helper.php';

mgu_require_session();
header('X-Robots-Tag: noindex, nofollow, noarchive', true);

require_once '../config/database.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (!function_exists('admin_require_csrf')) {
    function admin_require_csrf()
    {
        $token = $_POST['csrf_token'] ?? '';
        if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
            http_response_code(403);
            exit('Invalid CSRF token.');
        }
    }
}

$error = '';
$message = '';
$token_valid = false;
$token = trim((string) ($_GET['token'] ?? ''));
$admin = null;

if ($token !== '') {
    if (!ctype_xdigit($token) || strlen($token) !== 64) {
        $error = 'The password reset link is invalid or expired.';
    } else {
        $stmt = $pdo->prepare('SELECT id, email FROM admins WHERE reset_token = ? AND token_expiry > NOW() LIMIT 1');
        $stmt->execute([$token]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($admin) {
            $token_valid = true;
        } else {
            $error = 'The password reset link is invalid or expired.';
        }
    }
} else {
    $error = 'No reset token provided.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $token_valid) {
    admin_require_csrf();

    $password = (string) ($_POST['password'] ?? '');
    $password_confirm = (string) ($_POST['password_confirm'] ?? '');

    if ($password === '' || $password_confirm === '') {
        $error = 'Please enter and confirm your new password.';
    } elseif ($password !== $password_confirm) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('UPDATE admins SET password = ?, reset_token = NULL, token_expiry = NULL WHERE id = ?');

        if ($stmt->execute([$hashed_password, $admin['id']])) {
            $message = 'Your password has been reset successfully. You can now log in with your new password.';
            $token_valid = false;
        } else {
            $error = 'An error occurred. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title>Reset Password - MGU Library</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <style>
        body, html { height: 100%; margin: 0; font-family: 'Poppins', sans-serif; background: #f4f7f6; }
        .container { display: flex; height: 100%; width: 100%; align-items: center; justify-content: center; }
        .wrapper { width: 450px; max-width: 90%; background: #fff; border-radius: 20px; box-shadow: 0 15px 40px rgba(0,0,0,0.1); padding: 40px; text-align: center; }
        .wrapper h2 { font-weight: 700; color: #333; margin-bottom: 25px; }
        .form-group { position: relative; margin-bottom: 25px; }
        .form-group .form-control { width: 100%; padding: 12px 12px 12px 45px; border: 1px solid #ddd; border-radius: 8px; font-size: 1rem; box-sizing: border-box; }
        .form-group i { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: #aaa; }
        .btn-submit { width: 100%; padding: 15px; border: none; border-radius: 8px; background: #f8b600; color: #fff; font-size: 1.1rem; font-weight: 600; cursor: pointer; }
        .message { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; padding: 10px; border-radius: 8px; margin-bottom: 20px; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; padding: 10px; border-radius: 8px; margin-bottom: 20px; }
        .login-link a { color: #f8b600; text-decoration: none; font-size: 0.9rem; }
    </style>
</head>
<body>
    <div class="container">
        <div class="wrapper">
            <h2>Set a New Password</h2>

            <?php if ($message): ?>
                <div class="message"><?php echo htmlspecialchars($message); ?></div>
                <div class="login-link">
                    <a href="login.php">Proceed to Login <i class="fas fa-arrow-right"></i></a>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if ($token_valid): ?>
                <form action="reset_password.php?token=<?php echo htmlspecialchars($token); ?>" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    <div class="form-group">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="password" class="form-control" placeholder="New Password" required>
                    </div>
                    <div class="form-group">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="password_confirm" class="form-control" placeholder="Confirm New Password" required>
                    </div>
                    <button type="submit" class="btn-submit">Reset Password</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
