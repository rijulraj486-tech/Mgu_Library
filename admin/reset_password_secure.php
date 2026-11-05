<?php
require_once __DIR__ . '/password_reset_common.php';

password_reset_csrf_token();
try {
    ensure_admin_password_reset_tokens_table($pdo);
} catch (PDOException $exception) {
    error_log('Admin password reset schema check failed: ' . $exception->getMessage());
}
prune_admin_password_reset_tokens($pdo);

$error = '';
$message = '';
$selector = trim((string) ($_GET['selector'] ?? ($_POST['selector'] ?? '')));
$validator = trim((string) ($_GET['validator'] ?? ($_POST['validator'] ?? '')));
$token_valid = false;
$admin = null;
$reset_token_row = null;

if ($selector === '' || $validator === '') {
    $error = 'No valid reset token was provided.';
} elseif (!ctype_xdigit($selector) || !ctype_xdigit($validator) || strlen($selector) !== 16 || strlen($validator) !== 64) {
    $error = 'The password reset link is invalid or expired.';
} else {
    $stmt = $pdo->prepare(
        'SELECT * FROM admin_password_reset_tokens
         WHERE selector = ?
           AND expires_at > NOW()
           AND used_at IS NULL
         LIMIT 1'
    );
    $stmt->execute([$selector]);
    $reset_token_row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($reset_token_row && hash_equals($reset_token_row['token_hash'], hash('sha256', $validator))) {
        $stmt = $pdo->prepare('SELECT id, username, email FROM admins WHERE id = ? LIMIT 1');
        $stmt->execute([$reset_token_row['admin_id']]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);
        $token_valid = (bool) $admin;
    }

    if (!$token_valid) {
        $error = 'The password reset link is invalid or expired.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $token_valid) {
    password_reset_require_csrf();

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
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare('UPDATE admins SET password = ?, reset_token = NULL, token_expiry = NULL WHERE id = ?');
            $stmt->execute([$hashed_password, $admin['id']]);

            $stmt = $pdo->prepare('UPDATE admin_password_reset_tokens SET used_at = NOW() WHERE admin_id = ? AND used_at IS NULL');
            $stmt->execute([$admin['id']]);

            $pdo->commit();

            $message = 'Your password has been reset successfully. You can now log in with your new password.';
            $token_valid = false;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'An error occurred while resetting the password. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure Reset Password - MGU Library</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <style>
        body, html { height: 100%; margin: 0; font-family: 'Poppins', sans-serif; background: #f4f7f6; }
        .container { display: flex; height: 100%; width: 100%; align-items: center; justify-content: center; }
        .wrapper { width: 460px; max-width: 92%; background: #fff; border-radius: 20px; box-shadow: 0 15px 40px rgba(0,0,0,0.1); padding: 40px; text-align: center; }
        .wrapper h2 { font-weight: 700; color: #333; margin-bottom: 25px; }
        .wrapper p { color: #666; font-size: 0.95rem; margin-bottom: 25px; line-height: 1.6; }
        .form-group { position: relative; margin-bottom: 25px; }
        .form-group .form-control { width: 100%; padding: 12px 12px 12px 45px; border: 1px solid #ddd; border-radius: 8px; font-size: 1rem; box-sizing: border-box; }
        .form-group i { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: #aaa; }
        .btn-submit { width: 100%; padding: 15px; border: none; border-radius: 8px; background: #f8b600; color: #fff; font-size: 1.1rem; font-weight: 600; cursor: pointer; }
        .message { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; padding: 12px; border-radius: 8px; margin-bottom: 20px; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; padding: 12px; border-radius: 8px; margin-bottom: 20px; }
        .login-link a { color: #f8b600; text-decoration: none; font-size: 0.9rem; }
    </style>
</head>
<body>
    <div class="container">
        <div class="wrapper">
            <h2>Secure Password Reset</h2>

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
                <p>Resetting password for admin account: <strong><?php echo htmlspecialchars($admin['email']); ?></strong></p>
                <form action="<?php echo htmlspecialchars(basename($_SERVER['PHP_SELF'])); ?>" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(password_reset_csrf_token()); ?>">
                    <input type="hidden" name="selector" value="<?php echo htmlspecialchars($selector); ?>">
                    <input type="hidden" name="validator" value="<?php echo htmlspecialchars($validator); ?>">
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
            <?php elseif (!$message): ?>
                <div class="login-link">
                    <a href="forgot_password_secure.php"><i class="fas fa-envelope"></i> Request a New Secure Reset Link</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
