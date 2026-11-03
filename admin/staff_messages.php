<?php
$page_title = 'Staff Messages';
include 'partials/header.php';
require_once dirname(__DIR__) . '/config/staff_module.php';

$notice = $_GET['notice'] ?? '';
$admin_id = (int) ($_SESSION['admin_id'] ?? 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_read'])) {
    require_csrf();
    $message_id = (int) $_POST['mark_read'];
    $pdo->prepare("UPDATE messages SET status = 'Read' WHERE message_id = ? AND receiver_type = 'admin'")->execute([$message_id]);
    admin_redirect('staff_messages.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if (isset($_POST['mark_read'])) {
        admin_redirect('staff_messages.php');
    }
    $staff_id = (int) ($_POST['staff_id'] ?? 0);
    $subject = trim((string) ($_POST['subject'] ?? ''));
    $message = trim((string) ($_POST['message'] ?? ''));

    if ($staff_id > 0 && $subject !== '' && $message !== '') {
        $pdo->prepare('INSERT INTO messages (sender_type, sender_id, receiver_type, receiver_id, subject, message) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute(['admin', $admin_id, 'staff', $staff_id, $subject, $message]);
        staff_log_action($pdo, $staff_id, null, 'Admin Sent Message', 'Admin message: ' . $subject);
    }

    admin_redirect('staff_messages.php?notice=sent');
}

$messages = $pdo->query("SELECT m.*, s.name AS staff_name
    FROM messages m
    LEFT JOIN staff s ON s.staff_id = m.sender_id AND m.sender_type = 'staff'
    WHERE m.receiver_type = 'admin'
    ORDER BY m.created_at DESC
    LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);
$staff_rows = $pdo->query("SELECT staff_id, name FROM staff WHERE status = 'Active' ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="admin-workflow-shell">
    <?php if ($notice === 'sent'): ?><div class="alert alert-success mb-0">Message sent to staff.</div><?php endif; ?>
    <section class="admin-workflow-hero">
        <h1>Staff Messages</h1>
        <p>Read messages sent by staff and reply to active staff members.</p>
    </section>

    <section class="admin-workflow-panel">
        <h2>Reply To Staff</h2>
        <form method="post" class="mt-3">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
            <div class="form-row">
                <div class="col-md-4 mb-3">
                    <label>Staff Member</label>
                    <select name="staff_id" class="form-control" required>
                        <?php foreach ($staff_rows as $staff): ?>
                            <option value="<?php echo (int) $staff['staff_id']; ?>"><?php echo staff_h($staff['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-8 mb-3">
                    <label>Subject</label>
                    <input type="text" name="subject" class="form-control" required>
                </div>
            </div>
            <div class="form-group">
                <label>Message</label>
                <textarea name="message" class="form-control" rows="3" required></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Send Reply</button>
        </form>
    </section>

    <section class="admin-workflow-panel">
        <h2>Admin Inbox</h2>
        <div class="table-responsive mt-3">
            <table class="table table-bordered mb-0">
                <thead class="thead-dark"><tr><th>Date</th><th>From</th><th>Subject</th><th>Message</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                    <?php if (!$messages): ?><tr><td colspan="6" class="text-center text-muted">No staff messages received.</td></tr><?php endif; ?>
                    <?php foreach ($messages as $message): ?>
                        <tr>
                            <td><?php echo staff_h($message['created_at']); ?></td>
                            <td><?php echo staff_h($message['staff_name'] ?: $message['sender_type'] . ' #' . $message['sender_id']); ?></td>
                            <td><?php echo staff_h($message['subject']); ?></td>
                            <td><?php echo nl2br(staff_h($message['message'])); ?></td>
                            <td><?php echo staff_h($message['status']); ?></td>
                            <td>
                                <?php if ($message['status'] === 'Unread'): ?>
                                <form method="post" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                    <button class="btn btn-sm btn-outline-secondary" name="mark_read" value="<?php echo (int) $message['message_id']; ?>">Mark Read</button>
                                </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?php include 'partials/footer.php'; ?>
