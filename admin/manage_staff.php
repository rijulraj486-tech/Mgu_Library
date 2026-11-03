<?php
$page_title = 'Staff Management';
include 'partials/header.php';
require_once dirname(__DIR__) . '/config/staff_module.php';

$notice = $_GET['notice'] ?? '';
$edit_id = (int) ($_GET['edit'] ?? 0);
$editing = null;
$errors = [];

if ($edit_id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM staff WHERE staff_id = ?');
    $stmt->execute([$edit_id]);
    $editing = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    if (isset($_POST['toggle_staff'])) {
        $staff_id = (int) ($_POST['staff_id'] ?? 0);
        $status = $_POST['status'] === 'Active' ? 'Active' : 'Inactive';
        $pdo->prepare('UPDATE staff SET status = ? WHERE staff_id = ?')->execute([$status, $staff_id]);
        admin_redirect('manage_staff.php?notice=status');
    }

    $staff_id = (int) ($_POST['staff_id'] ?? 0);
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $username = trim((string) ($_POST['username'] ?? ''));
    $role = trim((string) ($_POST['role'] ?? 'Staff'));
    $status = $_POST['status'] === 'Inactive' ? 'Inactive' : 'Active';
    $password = trim((string) ($_POST['password'] ?? ''));

    if ($name === '') {
        $errors[] = 'Name is required.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid email is required.';
    }
    if ($username === '') {
        $errors[] = 'Username is required.';
    }
    if ($staff_id === 0 && $password === '') {
        $errors[] = 'Password is required for new staff.';
    }

    if (!$errors) {
        try {
            if ($staff_id > 0) {
                if ($password !== '') {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare('UPDATE staff SET name = ?, email = ?, phone = ?, username = ?, password = ?, role = ?, status = ? WHERE staff_id = ?');
                    $stmt->execute([$name, $email, $phone, $username, $hash, $role, $status, $staff_id]);
                } else {
                    $stmt = $pdo->prepare('UPDATE staff SET name = ?, email = ?, phone = ?, username = ?, role = ?, status = ? WHERE staff_id = ?');
                    $stmt->execute([$name, $email, $phone, $username, $role, $status, $staff_id]);
                }
                admin_redirect('manage_staff.php?notice=updated');
            }

            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO staff (name, email, phone, username, password, role, status) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$name, $email, $phone, $username, $hash, $role, $status]);
            admin_redirect('manage_staff.php?notice=created');
        } catch (PDOException $e) {
            $errors[] = 'Username or email already exists.';
        }
    }
}

$staff_rows = $pdo->query('SELECT staff_id, name, email, phone, username, role, status, created_at FROM staff ORDER BY staff_id DESC')->fetchAll(PDO::FETCH_ASSOC);
?>
<style>
.admin-workflow-shell { display: flex; flex-direction: column; gap: 24px; }
.admin-workflow-hero, .admin-workflow-panel { background: #fff; border: 1px solid #e6ebf2; border-radius: 8px; padding: 24px; box-shadow: 0 18px 36px -32px rgba(15,23,42,.35); }
.admin-workflow-hero h1, .admin-workflow-panel h2 { margin: 0 0 8px; color: #102743; font-weight: 700; }
.admin-workflow-hero p { margin: 0; color: #607084; }
.status-badge { display: inline-flex; padding: 7px 11px; border-radius: 999px; font-size: .82rem; font-weight: 700; }
.status-badge.active { background: #d4edda; color: #1e7e34; }
.status-badge.inactive { background: #f8d7da; color: #a71d2a; }
</style>
<div class="admin-workflow-shell">
    <?php if ($notice): ?><div class="alert alert-success mb-0">Staff management updated successfully.</div><?php endif; ?>
    <?php foreach ($errors as $error): ?><div class="alert alert-danger mb-0"><?php echo staff_h($error); ?></div><?php endforeach; ?>

    <section class="admin-workflow-hero">
        <h1>Staff Management</h1>
        <p>Add, edit, activate, and deactivate staff accounts for operational membership review.</p>
    </section>

    <section class="admin-workflow-panel">
        <h2><?php echo $editing ? 'Edit Staff' : 'Add Staff'; ?></h2>
        <form method="post" class="mt-3">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
            <input type="hidden" name="staff_id" value="<?php echo (int) ($editing['staff_id'] ?? 0); ?>">
            <div class="form-row">
                <div class="col-md-4 mb-3"><label>Name</label><input type="text" name="name" class="form-control" value="<?php echo staff_h($editing['name'] ?? ''); ?>" required></div>
                <div class="col-md-4 mb-3"><label>Email</label><input type="email" name="email" class="form-control" value="<?php echo staff_h($editing['email'] ?? ''); ?>" required></div>
                <div class="col-md-4 mb-3"><label>Phone</label><input type="text" name="phone" class="form-control" value="<?php echo staff_h($editing['phone'] ?? ''); ?>"></div>
                <div class="col-md-3 mb-3"><label>Username</label><input type="text" name="username" class="form-control" value="<?php echo staff_h($editing['username'] ?? ''); ?>" required></div>
                <div class="col-md-3 mb-3"><label>Password</label><input type="password" name="password" class="form-control" placeholder="<?php echo $editing ? 'Leave blank to keep' : 'Required'; ?>"></div>
                <div class="col-md-3 mb-3"><label>Role</label><input type="text" name="role" class="form-control" value="<?php echo staff_h($editing['role'] ?? 'Staff'); ?>"></div>
                <div class="col-md-3 mb-3"><label>Status</label><select name="status" class="form-control"><option value="Active" <?php echo (($editing['status'] ?? 'Active') === 'Active') ? 'selected' : ''; ?>>Active</option><option value="Inactive" <?php echo (($editing['status'] ?? '') === 'Inactive') ? 'selected' : ''; ?>>Inactive</option></select></div>
            </div>
            <button type="submit" class="btn btn-success"><?php echo $editing ? 'Update Staff' : 'Add Staff'; ?></button>
            <?php if ($editing): ?><a href="manage_staff.php" class="btn btn-light border">Cancel Edit</a><?php endif; ?>
        </form>
    </section>

    <section class="admin-workflow-panel">
        <h2>Staff Accounts</h2>
        <div class="table-responsive mt-3">
            <table class="table table-bordered mb-0">
                <thead class="thead-dark"><tr><th>Name</th><th>Contact</th><th>Username</th><th>Role</th><th>Status</th><th>Created</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php if (!$staff_rows): ?><tr><td colspan="7" class="text-center text-muted">No staff accounts created yet.</td></tr><?php endif; ?>
                    <?php foreach ($staff_rows as $staff): ?>
                        <tr>
                            <td><?php echo staff_h($staff['name']); ?></td>
                            <td><?php echo staff_h($staff['email']); ?><div class="small text-muted"><?php echo staff_h($staff['phone']); ?></div></td>
                            <td><?php echo staff_h($staff['username']); ?></td>
                            <td><?php echo staff_h($staff['role']); ?></td>
                            <td><span class="status-badge <?php echo strtolower(staff_h($staff['status'])); ?>"><?php echo staff_h($staff['status']); ?></span></td>
                            <td><?php echo staff_h($staff['created_at']); ?></td>
                            <td>
                                <a href="manage_staff.php?edit=<?php echo (int) $staff['staff_id']; ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                <form method="post" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                    <input type="hidden" name="toggle_staff" value="1">
                                    <input type="hidden" name="staff_id" value="<?php echo (int) $staff['staff_id']; ?>">
                                    <input type="hidden" name="status" value="<?php echo $staff['status'] === 'Active' ? 'Inactive' : 'Active'; ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-secondary"><?php echo $staff['status'] === 'Active' ? 'Deactivate' : 'Activate'; ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?php include 'partials/footer.php'; ?>
