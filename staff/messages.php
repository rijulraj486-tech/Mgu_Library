<?php
$page_title = 'Messages';
include 'partials/header.php';
require_once dirname(__DIR__) . '/admin/membership_admin_helper.php';

$staff_id = staff_current_id();
$notice = $_GET['notice'] ?? '';
$search = trim((string) ($_GET['q'] ?? ''));
$search_query = $search !== '' ? 'q=' . urlencode($search) : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_read'])) {
    staff_require_csrf();
    $read_id = (int) $_POST['mark_read'];
    $stmt = $pdo->prepare("UPDATE messages SET status = 'Read' WHERE message_id = ? AND receiver_type = 'staff' AND receiver_id = ?");
    $stmt->execute([$read_id, $staff_id]);
    staff_redirect('messages.php' . ($search_query !== '' ? '?' . $search_query : ''));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    staff_require_csrf();
    if (isset($_POST['mark_read'])) {
        staff_redirect('messages.php' . ($search_query !== '' ? '?' . $search_query : ''));
    }
    $receiver_type = ($_POST['receiver_type'] ?? '') === 'admin' ? 'admin' : 'user';
    $receiver_id = (int) ($_POST['receiver_id'] ?? 0);
    $subject = trim((string) ($_POST['subject'] ?? ''));
    $message = trim((string) ($_POST['message'] ?? ''));
    if ($receiver_type === 'admin') {
        $receiver_id = 1;
    }
    $delivery_status = 'sent';
    if ($receiver_id > 0 && $subject !== '' && $message !== '') {
        if ($receiver_type === 'user') {
            $recipient_stmt = $pdo->prepare('SELECT id, name, email, membership_type FROM library_membership WHERE id = ? LIMIT 1');
            $recipient_stmt->execute([$receiver_id]);
            $recipient = $recipient_stmt->fetch(PDO::FETCH_ASSOC);
            if (!$recipient || !send_membership_message_email(
                $recipient['email'] ?? '',
                $recipient['name'] ?? '',
                $recipient['membership_type'] ?? '',
                $subject,
                $message,
                staff_current_name()
            )) {
                $delivery_status = 'email_failed';
            }
        }

        if ($delivery_status === 'sent') {
            $pdo->prepare('INSERT INTO messages (sender_type, sender_id, receiver_type, receiver_id, subject, message) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute(['staff', $staff_id, $receiver_type, $receiver_id, $subject, $message]);
            staff_log_action($pdo, $staff_id, $receiver_type === 'user' ? $receiver_id : null, 'Sent Message', 'Sent message to ' . ucfirst($receiver_type) . ': ' . $subject);
        }
    }
    staff_redirect('messages.php?notice=' . $delivery_status);
}

function staff_message_search_clause(array &$params, $search)
{
    $search = trim((string) $search);
    if ($search === '') {
        return '';
    }

    $like = '%' . $search . '%';
    for ($i = 0; $i < 21; $i++) {
        $params[] = $like;
    }

    return " AND (
        m.subject LIKE ?
        OR m.message LIKE ?
        OR m.status LIKE ?
        OR m.sender_type LIKE ?
        OR m.receiver_type LIKE ?
        OR CAST(m.message_id AS CHAR) LIKE ?
        OR CAST(m.sender_id AS CHAR) LIKE ?
        OR CAST(m.receiver_id AS CHAR) LIKE ?
        OR CAST(m.created_at AS CHAR) LIKE ?
        OR sender_user.name LIKE ?
        OR sender_user.email LIKE ?
        OR receiver_user.name LIKE ?
        OR receiver_user.email LIKE ?
        OR sender_staff.name LIKE ?
        OR sender_staff.email LIKE ?
        OR receiver_staff.name LIKE ?
        OR receiver_staff.email LIKE ?
        OR sender_admin.username LIKE ?
        OR sender_admin.email LIKE ?
        OR receiver_admin.username LIKE ?
        OR receiver_admin.email LIKE ?
    )";
}

$inbox_params = ['staff', $staff_id];
$inbox_sql = "SELECT m.*,
        sender_user.name AS sender_user_name,
        sender_user.email AS sender_user_email,
        sender_staff.name AS sender_staff_name,
        sender_staff.email AS sender_staff_email,
        sender_admin.username AS sender_admin_username,
        sender_admin.email AS sender_admin_email
    FROM messages m
    LEFT JOIN library_membership sender_user ON sender_user.id = m.sender_id AND m.sender_type = 'user'
    LEFT JOIN staff sender_staff ON sender_staff.staff_id = m.sender_id AND m.sender_type = 'staff'
    LEFT JOIN admins sender_admin ON sender_admin.id = m.sender_id AND m.sender_type = 'admin'
    LEFT JOIN library_membership receiver_user ON receiver_user.id = m.receiver_id AND m.receiver_type = 'user'
    LEFT JOIN staff receiver_staff ON receiver_staff.staff_id = m.receiver_id AND m.receiver_type = 'staff'
    LEFT JOIN admins receiver_admin ON receiver_admin.id = m.receiver_id AND m.receiver_type = 'admin'
    WHERE m.receiver_type = ? AND m.receiver_id = ?";
$inbox_sql .= staff_message_search_clause($inbox_params, $search);
$inbox_sql .= ' ORDER BY m.created_at DESC LIMIT 100';
$inbox_stmt = $pdo->prepare($inbox_sql);
$inbox_stmt->execute($inbox_params);
$inbox = $inbox_stmt->fetchAll(PDO::FETCH_ASSOC);

$sent_params = ['staff', $staff_id];
$sent_sql = "SELECT m.*,
        receiver_user.name AS receiver_user_name,
        receiver_user.email AS receiver_user_email,
        receiver_staff.name AS receiver_staff_name,
        receiver_staff.email AS receiver_staff_email,
        receiver_admin.username AS receiver_admin_username,
        receiver_admin.email AS receiver_admin_email,
        sender_staff.name AS sender_staff_name,
        sender_staff.email AS sender_staff_email,
        sender_admin.username AS sender_admin_username,
        sender_admin.email AS sender_admin_email
    FROM messages m
    LEFT JOIN library_membership sender_user ON sender_user.id = m.sender_id AND m.sender_type = 'user'
    LEFT JOIN staff sender_staff ON sender_staff.staff_id = m.sender_id AND m.sender_type = 'staff'
    LEFT JOIN admins sender_admin ON sender_admin.id = m.sender_id AND m.sender_type = 'admin'
    LEFT JOIN library_membership receiver_user ON receiver_user.id = m.receiver_id AND m.receiver_type = 'user'
    LEFT JOIN staff receiver_staff ON receiver_staff.staff_id = m.receiver_id AND m.receiver_type = 'staff'
    LEFT JOIN admins receiver_admin ON receiver_admin.id = m.receiver_id AND m.receiver_type = 'admin'
    WHERE m.sender_type = ? AND m.sender_id = ?";
$sent_sql .= staff_message_search_clause($sent_params, $search);
$sent_sql .= ' ORDER BY m.created_at DESC LIMIT 100';
$sent_stmt = $pdo->prepare($sent_sql);
$sent_stmt->execute($sent_params);
$sent = $sent_stmt->fetchAll(PDO::FETCH_ASSOC);
$applications = $pdo->query('SELECT id, name, email FROM library_membership ORDER BY id DESC LIMIT 200')->fetchAll(PDO::FETCH_ASSOC);

function staff_message_person_label(array $message, $prefix)
{
    $type = (string) ($message[$prefix . '_type'] ?? '');
    $id = (int) ($message[$prefix . '_id'] ?? 0);

    if ($type === 'user') {
        $name = (string) ($message[$prefix . '_user_name'] ?? '');
        $email = (string) ($message[$prefix . '_user_email'] ?? '');
        return trim(($name !== '' ? $name : 'User') . ' #' . $id . ($email !== '' ? ' | ' . $email : ''));
    }

    if ($type === 'staff') {
        $name = (string) ($message[$prefix . '_staff_name'] ?? '');
        $email = (string) ($message[$prefix . '_staff_email'] ?? '');
        return trim(($name !== '' ? $name : 'Staff') . ' #' . $id . ($email !== '' ? ' | ' . $email : ''));
    }

    if ($type === 'admin') {
        $name = (string) ($message[$prefix . '_admin_username'] ?? '');
        $email = (string) ($message[$prefix . '_admin_email'] ?? '');
        return trim(($name !== '' ? $name : 'Admin') . ' #' . $id . ($email !== '' ? ' | ' . $email : ''));
    }

    return ucfirst($type ?: 'Unknown') . ' #' . $id;
}
?>
<div class="staff-shell">
    <?php if ($notice === 'sent'): ?><div class="alert alert-success mb-0">Message sent successfully.</div><?php endif; ?>
    <?php if ($notice === 'email_failed'): ?><div class="alert alert-danger mb-0">The member message was not sent. Check the recipient email and mail service configuration.</div><?php endif; ?>
    <section class="staff-hero">
        <div>
            <span class="staff-kicker">Communication</span>
            <h1>Messages</h1>
            <p>Use inbox, sent messages, and conversation history to coordinate with users and admin.</p>
        </div>
    </section>

    <section class="staff-grid-two">
        <form method="post" class="staff-panel">
            <input type="hidden" name="csrf_token" value="<?php echo staff_h($_SESSION['csrf_token']); ?>">
            <div class="staff-panel-head"><h2>Send Message</h2></div>
            <div class="form-row">
                <div class="col-md-4 mb-3">
                    <label>Receiver</label>
                    <select name="receiver_type" class="form-control">
                        <option value="admin">Admin</option>
                        <option value="user">User</option>
                    </select>
                </div>
                <div class="col-md-8 mb-3">
                    <label>User Application</label>
                    <select name="receiver_id" class="form-control">
                        <option value="1">Admin / Not applicable</option>
                        <?php foreach ($applications as $app): ?>
                            <option value="<?php echo (int) $app['id']; ?>">#<?php echo (int) $app['id']; ?> - <?php echo staff_h($app['name'] ?: $app['email']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Subject</label>
                <input type="text" name="subject" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Message</label>
                <textarea name="message" class="form-control" rows="4" required></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Send Message</button>
        </form>

        <div class="staff-panel">
            <div class="staff-panel-head">
                <div>
                    <h2>Inbox</h2>
                    <p><?php echo $search !== '' ? count($inbox) . ' matching inbox message(s).' : 'Latest inbox messages.'; ?></p>
                </div>
            </div>
            <form method="get" class="form-row align-items-end mb-3">
                <div class="col-md-9 mb-2">
                    <label>Search All Message Elements</label>
                    <input type="search" name="q" class="form-control" value="<?php echo staff_h($search); ?>" placeholder="Search subject, message, status, date, ID, sender, receiver, name, or email">
                </div>
                <div class="col-md-3 mb-2">
                    <button class="btn btn-outline-primary btn-block"><i class="fas fa-search mr-2"></i>Search</button>
                </div>
                <?php if ($search !== ''): ?>
                    <div class="col-12">
                        <a href="messages.php" class="btn btn-sm btn-light border">Clear Search</a>
                    </div>
                <?php endif; ?>
            </form>
            <div class="activity-list">
                <?php if (!$inbox): ?><div class="alert alert-light border mb-0"><?php echo $search !== '' ? 'No inbox messages match your search.' : 'No inbox messages.'; ?></div><?php endif; ?>
                <?php foreach ($inbox as $message): ?>
                    <div class="activity-item">
                        <strong><?php echo staff_h($message['subject']); ?></strong>
                        <span class="status-badge <?php echo $message['status'] === 'Unread' ? 'pending' : 'closed'; ?>"><?php echo staff_h($message['status']); ?></span>
                        <div class="small text-muted">From <?php echo staff_h(staff_message_person_label($message, 'sender')); ?> | <?php echo staff_h($message['created_at']); ?></div>
                        <div><?php echo nl2br(staff_h($message['message'])); ?></div>
                        <?php if ($message['status'] === 'Unread'): ?>
                            <form method="post" class="d-inline mt-2">
                                <input type="hidden" name="csrf_token" value="<?php echo staff_h($_SESSION['csrf_token']); ?>">
                                <button class="btn btn-sm btn-outline-secondary" name="mark_read" value="<?php echo (int) $message['message_id']; ?>">Mark Read</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="staff-panel">
        <div class="staff-panel-head">
            <div>
                <h2>Sent Messages</h2>
                <p><?php echo $search !== '' ? count($sent) . ' matching sent message(s).' : 'Latest sent messages.'; ?></p>
            </div>
        </div>
        <div class="activity-list">
            <?php if (!$sent): ?><div class="alert alert-light border mb-0"><?php echo $search !== '' ? 'No sent messages match your search.' : 'No sent messages yet.'; ?></div><?php endif; ?>
            <?php foreach ($sent as $message): ?>
                <div class="activity-item">
                    <strong><?php echo staff_h($message['subject']); ?></strong>
                    <div class="small text-muted">To <?php echo staff_h(staff_message_person_label($message, 'receiver')); ?> | <?php echo staff_h($message['created_at']); ?></div>
                    <div><?php echo nl2br(staff_h($message['message'])); ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</div>
<?php include 'partials/footer.php'; ?>
