<?php
header('Location: forgot_password_secure.php', true, 302);
exit;

require_once '../config/session_helper.php';

mgu_require_session();
header('X-Robots-Tag: noindex, nofollow, noarchive', true);

require_once '../config/database.php';
require_once '../config/mail_helper.php';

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

if (!function_exists('admin_build_absolute_url')) {
    function admin_build_absolute_url($path)
    {
        $is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? '') === '443');
        $scheme = $is_https ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $base_dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/admin')), '/');

        return $scheme . '://' . $host . $base_dir . '/' . ltrim($path, '/');
    }
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_require_csrf();

    $email = trim((string) ($_POST['email'] ?? ''));

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (!mail_is_configured()) {
        $error = 'Password reset email is not configured on this server yet.';
    } else {
        $stmt = $pdo->prepare('SELECT id, email FROM admins WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($admin) {
            $token = bin2hex(random_bytes(32));
            $request_time = date('d M Y, h:i:s A');
            $reset_link = admin_build_absolute_url('reset_password.php?token=' . urlencode($token));

            $stmt = $pdo->prepare('UPDATE admins SET reset_token = ?, token_expiry = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE id = ?');
            $stmt->execute([$token, $admin['id']]);

            $plain_body = "Hello,\n\n"
                . "You requested a password reset for your MGU Library admin account.\n"
                . "This link is valid for 1 hour.\n"
                . "Request time: {$request_time}\n\n"
                . "Reset link:\n{$reset_link}\n\n"
                . "If you did not request this, please ignore this email.";

            $html_body = "Hello,<br><br>"
                . "You requested a password reset for your MGU Library admin account.<br>"
                . "This link is valid for 1 hour.<br>"
                . "Request time: " . htmlspecialchars($request_time) . "<br><br>"
                . "<a href=\"" . htmlspecialchars($reset_link) . "\">Reset Password</a><br><br>"
                . "If you did not request this, please ignore this email.";

            $mail_error = '';
            $subject = 'Admin Password Reset Request - MGU Library - ' . $request_time;

            if (send_site_mail($admin['email'], $subject, $html_body, $plain_body, $mail_error)) {
                $message = 'A password reset link has been sent to your email address.';
            } else {
                $pdo->prepare('UPDATE admins SET reset_token = NULL, token_expiry = NULL WHERE id = ?')->execute([$admin['id']]);
                $error = 'Message could not be sent. ' . $mail_error;
            }
        } else {
            $message = 'If an account with that email exists, a password reset link has been sent.';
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
    <title>Forgot Password - MGU Library</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <style>
        body, html { height: 100%; margin: 0; font-family: 'Poppins', sans-serif; background: #f4f7f6; }
        .container { display: flex; height: 100%; width: 100%; align-items: center; justify-content: center; }
        .wrapper { width: 450px; max-width: 90%; background: #fff; border-radius: 20px; box-shadow: 0 15px 40px rgba(0,0,0,0.1); padding: 40px; text-align: center; }
        .wrapper img { width: 80px; margin-bottom: 20px; }
        .wrapper h2 { font-weight: 700; color: #333; margin-bottom: 15px; }
        .wrapper p { color: #666; font-size: 0.95rem; margin-bottom: 25px; }
        .form-group { position: relative; margin-bottom: 25px; }
        .form-group .form-control { width: 100%; padding: 12px 12px 12px 45px; border: 1px solid #ddd; border-radius: 8px; font-size: 1rem; box-sizing: border-box; }
        .form-group i { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: #aaa; }
        .btn-submit { width: 100%; padding: 15px; border: none; border-radius: 8px; background: #f8b600; color: #fff; font-size: 1.1rem; font-weight: 600; cursor: pointer; }
        .message { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; padding: 10px; border-radius: 8px; margin-bottom: 20px; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; padding: 10px; border-radius: 8px; margin-bottom: 20px; }
        .back-to-login { margin-top: 20px; }
        .back-to-login a { color: #f8b600; text-decoration: none; font-size: 0.9rem; }
    </style>
</head>
<body>
    <div class="container">
        <div class="wrapper">
            <img src="../img/logo.png" alt="MGU Library Logo">
            <h2>Forgot Password?</h2>
            <p>Enter your registered admin email address below and we will send you a password reset link.</p>

            <?php if ($message): ?>
                <div class="message"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form action="forgot_password.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <div class="form-group">
                    <i class="fas fa-envelope"></i>
                    <input type="email" name="email" class="form-control" placeholder="Email Address" required>
                </div>
                <button type="submit" class="btn-submit">Send Reset Link</button>
            </form>
            <div class="back-to-login">
                <a href="login.php"><i class="fas fa-arrow-left"></i> Back to Login</a>
            </div>
        </div>
    </div>
</body>
</html>
