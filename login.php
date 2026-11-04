<?php
require_once __DIR__ . '/config/staff_module.php';

mgu_require_session();
header('X-Robots-Tag: noindex, nofollow, noarchive', true);

if (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true && !empty($_SESSION['admin_id'])) {
    header('Location: admin/index.php');
    exit;
}

if (!empty($_SESSION['staff_logged_in']) && !empty($_SESSION['staff_id'])) {
    header('Location: staff/index.php');
    exit;
}

$selected_role = ($_GET['role'] ?? 'admin') === 'staff' ? 'staff' : 'admin';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    staff_require_csrf();

    $retry_after = mgu_rate_limit_retry_after('login');
    if ($retry_after > 0) {
        http_response_code(429);
        header('Retry-After: ' . $retry_after);
        $error = 'Too many unsuccessful sign-in attempts. Please try again in ' . (int) ceil($retry_after / 60) . ' minute(s).';
    } else {

        $selected_role = ($_POST['account_type'] ?? 'admin') === 'staff' ? 'staff' : 'admin';
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } elseif ($selected_role === 'admin') {
        $stmt = $pdo->prepare('SELECT * FROM admins WHERE username = ?');
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            mgu_rate_limit_clear('login');
            unset($_SESSION['staff_logged_in'], $_SESSION['staff_id'], $_SESSION['staff_username'], $_SESSION['staff_name']);
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_username'] = $user['username'];
            $_SESSION['admin_id'] = $user['id'];
            $_SESSION['admin_login_ip'] = staff_client_ip();
            $_SESSION['admin_login_user_agent'] = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
            $_SESSION['admin_login_at'] = date('Y-m-d H:i:s');
            mgu_mark_authenticated_session();
            if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
                $pdo->prepare('UPDATE admins SET password = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), (int) $user['id']]);
            }
            header('Location: admin/index.php');
            exit;
        }

        mgu_rate_limit_record_failure('login');
        $error = 'Invalid admin username or password.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM staff WHERE username = ? AND status = 'Active'");
        $stmt->execute([$username]);
        $staff = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($staff && password_verify($password, $staff['password'])) {
            session_regenerate_id(true);
            mgu_rate_limit_clear('login');
            unset($_SESSION['admin_logged_in'], $_SESSION['admin_id'], $_SESSION['admin_username']);
            $_SESSION['staff_logged_in'] = true;
            $_SESSION['staff_id'] = (int) $staff['staff_id'];
            $_SESSION['staff_username'] = $staff['username'];
            $_SESSION['staff_name'] = $staff['name'];
            $_SESSION['staff_login_ip'] = staff_client_ip();
            $_SESSION['staff_login_user_agent'] = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
            $_SESSION['staff_login_at'] = date('Y-m-d H:i:s');
            mgu_mark_authenticated_session();
            if (password_needs_rehash($staff['password'], PASSWORD_DEFAULT)) {
                $pdo->prepare('UPDATE staff SET password = ? WHERE staff_id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), (int) $staff['staff_id']]);
            }
            staff_log_action($pdo, (int) $staff['staff_id'], null, 'Staff Login', 'Staff signed in successfully.');
            header('Location: staff/index.php');
            exit;
        }

        mgu_rate_limit_record_failure('login');
        $error = 'Invalid staff username, password, or inactive staff account.';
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
    <title>Login - MGU Library</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <style>
        body, html {
            min-height: 100%;
            margin: 0;
            font-family: 'Poppins', sans-serif;
            background: #f4f7fb;
        }

        .login-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        .login-wrapper {
            display: grid;
            grid-template-columns: minmax(280px, 0.9fr) minmax(320px, 1fr);
            width: 920px;
            max-width: 100%;
            min-height: 520px;
            background: #fff;
            border: 1px solid #e5ebf4;
            border-radius: 8px;
            box-shadow: 0 24px 50px -38px rgba(15, 23, 42, 0.5);
            overflow: hidden;
        }

        .login-banner {
            background: #10243f;
            color: #fff;
            padding: 42px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
        }

        .login-banner img {
            width: 106px;
            margin-bottom: 22px;
        }

        .login-banner h1 {
            margin: 0 0 10px;
            font-size: 2rem;
            font-weight: 700;
        }

        .login-banner p {
            margin: 0;
            color: rgba(255, 255, 255, 0.82);
            line-height: 1.7;
        }

        .login-form {
            padding: 42px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .login-form h2 {
            margin: 0 0 22px;
            color: #172033;
            font-size: 1.65rem;
            font-weight: 700;
            text-align: center;
        }

        .role-switch {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
            margin-bottom: 24px;
        }

        .role-switch input {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }

        .role-switch label {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 46px;
            margin: 0;
            border: 1px solid #d9e2ee;
            border-radius: 8px;
            background: #f8fafc;
            color: #344256;
            font-weight: 700;
            cursor: pointer;
        }

        .role-switch input:checked + label {
            border-color: #f8b600;
            background: #fff4d6;
            color: #7a4d00;
        }

        .form-group {
            position: relative;
            margin-bottom: 20px;
        }

        .form-group .form-control {
            box-sizing: border-box;
            width: 100%;
            padding: 13px 13px 13px 45px;
            border: 1px solid #d9e2ee;
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .form-group .form-control:focus {
            outline: none;
            border-color: #f8b600;
            box-shadow: 0 0 0 3px rgba(248, 182, 0, 0.16);
        }

        .form-group i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
        }

        .btn-login {
            width: 100%;
            padding: 14px;
            border: 0;
            border-radius: 8px;
            background: #f8b600;
            color: #fff;
            font-size: 1.05rem;
            font-weight: 700;
            cursor: pointer;
        }

        .btn-login:hover {
            background: #df9f00;
        }

        .error-message {
            margin-bottom: 18px;
            padding: 11px 13px;
            border-radius: 8px;
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
            text-align: center;
        }

        .forgot-password {
            text-align: right;
            margin: -8px 0 18px;
        }

        .forgot-password a {
            color: #9a6110;
            font-size: 0.9rem;
            text-decoration: none;
        }

        @media (max-width: 768px) {
            .login-wrapper {
                grid-template-columns: 1fr;
            }

            .login-banner,
            .login-form {
                padding: 30px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-wrapper">
            <div class="login-banner">
                <img src="img/logo.png" alt="MGU Library Logo">
                <h1>MGU Library</h1>
                <p>Single sign-in for admin management and staff membership review.</p>
            </div>
            <div class="login-form">
                <h2>Login</h2>
                <?php if ($error): ?>
                    <div class="error-message"><?php echo staff_h($error); ?></div>
                <?php endif; ?>
                <form action="login.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo staff_h($_SESSION['csrf_token']); ?>">
                    <div class="role-switch" aria-label="Account type">
                        <input type="radio" id="role_admin" name="account_type" value="admin" <?php echo $selected_role === 'admin' ? 'checked' : ''; ?>>
                        <label for="role_admin"><i class="fas fa-user-shield"></i>Admin</label>
                        <input type="radio" id="role_staff" name="account_type" value="staff" <?php echo $selected_role === 'staff' ? 'checked' : ''; ?>>
                        <label for="role_staff"><i class="fas fa-user-check"></i>Staff</label>
                    </div>
                    <div class="form-group">
                        <i class="fas fa-user"></i>
                        <input type="text" name="username" class="form-control" placeholder="Username" required autofocus>
                    </div>
                    <div class="form-group">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="password" class="form-control" placeholder="Password" required>
                    </div>
                    <div class="forgot-password">
                        <a href="admin/forgot_password_secure.php">Forgot admin password?</a>
                    </div>
                    <button type="submit" class="btn-login">Login</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
