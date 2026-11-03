<?php
$page_title = 'Staff Profile';
include 'partials/header.php';

$notice = $_GET['notice'] ?? '';
$stmt = $pdo->prepare('SELECT staff_id, name, email, phone, username, role, status, created_at FROM staff WHERE staff_id = ?');
$stmt->execute([staff_current_id()]);
$staff = $stmt->fetch(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    staff_require_csrf();
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $password = trim((string) ($_POST['password'] ?? ''));

    if ($name !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        if ($password !== '') {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $pdo->prepare('UPDATE staff SET name = ?, email = ?, phone = ?, password = ? WHERE staff_id = ?')->execute([$name, $email, $phone, $hash, staff_current_id()]);
        } else {
            $pdo->prepare('UPDATE staff SET name = ?, email = ?, phone = ? WHERE staff_id = ?')->execute([$name, $email, $phone, staff_current_id()]);
        }
        $_SESSION['staff_name'] = $name;
        staff_redirect('profile.php?notice=saved');
    }
}
?>
<div class="staff-shell">
    <?php if ($notice === 'saved'): ?><div class="alert alert-success mb-0">Profile updated successfully.</div><?php endif; ?>
    <section class="staff-hero">
        <div>
            <span class="staff-kicker">Profile</span>
            <h1><?php echo staff_h($staff['name'] ?? staff_current_name()); ?></h1>
            <p>Manage your staff contact information and password.</p>
        </div>
    </section>
    <form method="post" class="staff-panel">
        <input type="hidden" name="csrf_token" value="<?php echo staff_h($_SESSION['csrf_token']); ?>">
        <div class="form-row">
            <div class="col-md-6 mb-3">
                <label>Name</label>
                <input type="text" name="name" class="form-control" value="<?php echo staff_h($staff['name'] ?? ''); ?>" required>
            </div>
            <div class="col-md-6 mb-3">
                <label>Username</label>
                <input type="text" class="form-control" value="<?php echo staff_h($staff['username'] ?? ''); ?>" readonly>
            </div>
            <div class="col-md-6 mb-3">
                <label>Email</label>
                <input type="email" name="email" class="form-control" value="<?php echo staff_h($staff['email'] ?? ''); ?>" required>
            </div>
            <div class="col-md-6 mb-3">
                <label>Phone</label>
                <input type="text" name="phone" class="form-control" value="<?php echo staff_h($staff['phone'] ?? ''); ?>">
            </div>
            <div class="col-md-6 mb-3">
                <label>New Password</label>
                <input type="password" name="password" class="form-control" placeholder="Leave blank to keep current password">
            </div>
            <div class="col-md-6 mb-3">
                <label>Status</label>
                <input type="text" class="form-control" value="<?php echo staff_h(($staff['role'] ?? 'Staff') . ' | ' . ($staff['status'] ?? 'Active')); ?>" readonly>
            </div>
        </div>
        <button type="submit" class="btn btn-success">Update Profile</button>
    </form>
</div>
<?php include 'partials/footer.php'; ?>
