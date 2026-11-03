<?php
$page_title = 'Manage Contact Messages';
include 'partials/header.php';
require_once '../config/contact_messages.php';
require_once '../config/mail_helper.php';

ensure_contact_messages_table($pdo);

$reply_error = '';
$reply_open_id = 0;
$reply_form_values = [
    'subject' => '',
    'message' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    if (isset($_POST['mark_read'])) {
        $pdo->prepare('UPDATE contact_messages SET is_read = 1 WHERE id = ?')->execute([(int) $_POST['mark_read']]);
        admin_redirect('manage_contact_messages.php?status=updated');
    }

    if (isset($_POST['delete'])) {
        $pdo->prepare('DELETE FROM contact_messages WHERE id = ?')->execute([(int) $_POST['delete']]);
        admin_redirect('manage_contact_messages.php?status=deleted');
    }

    if (isset($_POST['send_reply'])) {
        $reply_open_id = (int) $_POST['send_reply'];
        $reply_form_values['subject'] = trim((string) ($_POST['reply_subject'] ?? ''));
        $reply_form_values['message'] = trim((string) ($_POST['reply_message'] ?? ''));

        $stmt = $pdo->prepare('SELECT * FROM contact_messages WHERE id = ? LIMIT 1');
        $stmt->execute([$reply_open_id]);
        $contact_message = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$contact_message) {
            $reply_error = 'The selected contact message could not be found.';
        } elseif (empty($contact_message['email']) || !filter_var($contact_message['email'], FILTER_VALIDATE_EMAIL)) {
            $reply_error = 'This contact message does not have a valid student email address.';
        } elseif ($reply_form_values['subject'] === '') {
            $reply_error = 'Reply subject is required.';
        } elseif ($reply_form_values['message'] === '') {
            $reply_error = 'Reply message is required.';
        } elseif (!mail_is_configured()) {
            $reply_error = 'Mail service is not configured on this server yet.';
        } else {
            $student_name = trim((string) ($contact_message['name'] ?? 'Student'));
            $original_subject = trim((string) ($contact_message['subject'] ?? 'Contact message'));
            $original_message = trim((string) ($contact_message['message'] ?? ''));
            $library_contact = get_mail_config()['contact_to'] ?? 'library@mgu.ac.in';

            $plain_body = "Hello {$student_name},\n\n"
                . $reply_form_values['message'] . "\n\n"
                . "Original subject: {$original_subject}\n"
                . "Original message:\n{$original_message}\n\n"
                . "For further help, you may reply to this email or contact {$library_contact}.\n\n"
                . "MGU Library";

            $html_body = '<p>Hello ' . htmlspecialchars($student_name) . ',</p>'
                . nl2br(htmlspecialchars($reply_form_values['message']))
                . '<hr>'
                . '<p><strong>Original subject:</strong> ' . htmlspecialchars($original_subject) . '</p>'
                . '<p><strong>Original message:</strong><br>' . nl2br(htmlspecialchars($original_message)) . '</p>'
                . '<p>For further help, you may reply to this email or contact '
                . htmlspecialchars($library_contact)
                . '.</p><p>MGU Library</p>';

            $mail_error = '';
            $reply_sent = send_site_mail(
                $contact_message['email'],
                $reply_form_values['subject'],
                $html_body,
                $plain_body,
                $mail_error
            );

            if ($reply_sent) {
                $pdo->prepare(
                    'UPDATE contact_messages
                     SET is_read = 1, reply_subject = ?, reply_message = ?, replied_at = NOW()
                     WHERE id = ?'
                )->execute([
                    $reply_form_values['subject'],
                    $reply_form_values['message'],
                    $reply_open_id,
                ]);
                admin_redirect('manage_contact_messages.php?status=replied');
            }

            $reply_error = 'Reply email could not be sent. ' . $mail_error;
        }
    }
}

$messages = $pdo->query('SELECT * FROM contact_messages ORDER BY created_at DESC, id DESC')->fetchAll(PDO::FETCH_ASSOC);
$unread_count = (int) $pdo->query('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0')->fetchColumn();
?>

<h1 class="mt-4">Manage Contact Messages</h1>
<p class="text-muted">Review messages submitted from the Contact page and mark them as read after follow-up.</p>
<hr>

<?php if (isset($_GET['status'])): ?>
    <div class="alert alert-success">
        <?php
        $status_messages = [
            'updated' => 'Message marked as read.',
            'deleted' => 'Message deleted successfully.',
            'replied' => 'Reply sent successfully to the student email, and the message has been marked as read.',
        ];
        echo htmlspecialchars($status_messages[$_GET['status']] ?? 'Changes saved successfully.');
        ?>
    </div>
<?php endif; ?>

<?php if ($reply_error !== ''): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($reply_error); ?></div>
<?php endif; ?>

<?php if (!mail_is_configured()): ?>
    <div class="alert alert-warning">
        Outgoing mail is not configured on this server. You can still review messages here, but reply emails cannot be sent until mail settings are added.
    </div>
<?php endif; ?>

<div class="row mb-4">
    <div class="col-md-4 mb-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h5 class="card-title mb-2">Total Messages</h5>
                <p class="display-4 mb-0"><?php echo count($messages); ?></p>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h5 class="card-title mb-2">Unread Messages</h5>
                <p class="display-4 mb-0"><?php echo $unread_count; ?></p>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h5 class="card-title mb-2">Public Form</h5>
                <a href="../contact.php" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm mt-2">Open Contact Page</a>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($messages)): ?>
    <div class="table-responsive">
        <table class="table table-bordered table-striped">
            <thead class="thead-dark">
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Subject</th>
                    <th>Department</th>
                    <th>Received</th>
                    <th>Status</th>
                    <th>Message</th>
                    <th>Reply</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($messages as $item): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item['name']); ?></td>
                        <td><a href="mailto:<?php echo htmlspecialchars($item['email']); ?>"><?php echo htmlspecialchars($item['email']); ?></a></td>
                        <td><?php echo htmlspecialchars($item['subject']); ?></td>
                        <td><?php echo htmlspecialchars($item['department'] ?: '-'); ?></td>
                        <td><?php echo htmlspecialchars(date('M j, Y g:i A', strtotime($item['created_at']))); ?></td>
                        <td>
                            <span class="badge badge-<?php echo !empty($item['replied_at']) ? 'success' : (!empty($item['is_read']) ? 'secondary' : 'warning'); ?>">
                                <?php echo !empty($item['replied_at']) ? 'Replied' : (!empty($item['is_read']) ? 'Read' : 'Unread'); ?>
                            </span>
                            <?php if (!empty($item['replied_at'])): ?>
                                <div class="small text-muted mt-1">
                                    <?php echo htmlspecialchars(date('M j, Y g:i A', strtotime($item['replied_at']))); ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td style="max-width: 320px; white-space: pre-line;"><?php echo htmlspecialchars($item['message']); ?></td>
                        <td style="max-width: 320px; white-space: pre-line;">
                            <?php if (!empty($item['reply_message'])): ?>
                                <?php if (!empty($item['reply_subject'])): ?>
                                    <div class="font-weight-bold mb-1"><?php echo htmlspecialchars($item['reply_subject']); ?></div>
                                <?php endif; ?>
                                <?php echo htmlspecialchars($item['reply_message']); ?>
                            <?php else: ?>
                                <span class="text-muted">No reply sent yet.</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="d-flex flex-wrap" style="gap: 8px;">
                                <?php if (empty($item['is_read'])): ?>
                                    <form method="post" class="d-inline">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                        <button type="submit" name="mark_read" value="<?php echo (int) $item['id']; ?>" class="btn btn-sm btn-outline-primary">Mark Read</button>
                                    </form>
                                <?php endif; ?>
                                <form method="post" class="d-inline" onsubmit="return confirm('Delete this contact message?');">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                        <button type="submit" name="delete" value="<?php echo (int) $item['id']; ?>" class="btn btn-sm btn-outline-danger">Delete</button>
                                    </form>
                            </div>
                            <details class="mt-3" <?php echo $reply_open_id === (int) $item['id'] ? 'open' : ''; ?>>
                                <summary class="btn btn-sm btn-outline-secondary"><?php echo !empty($item['replied_at']) ? 'View / Send Reply Again' : 'Reply to Student'; ?></summary>
                                <form method="post" class="mt-3">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                    <div class="form-group mb-2">
                                        <label class="small font-weight-bold">To</label>
                                        <input type="text" class="form-control form-control-sm" value="<?php echo htmlspecialchars($item['email']); ?>" readonly>
                                    </div>
                                    <div class="form-group mb-2">
                                        <label class="small font-weight-bold" for="reply_subject_<?php echo (int) $item['id']; ?>">Subject</label>
                                        <input
                                            type="text"
                                            id="reply_subject_<?php echo (int) $item['id']; ?>"
                                            name="reply_subject"
                                            class="form-control form-control-sm"
                                            value="<?php echo htmlspecialchars($reply_open_id === (int) $item['id'] && $reply_form_values['subject'] !== '' ? $reply_form_values['subject'] : (!empty($item['reply_subject']) ? $item['reply_subject'] : 'Re: ' . $item['subject'])); ?>"
                                            required
                                        >
                                    </div>
                                    <div class="form-group mb-2">
                                        <label class="small font-weight-bold" for="reply_message_<?php echo (int) $item['id']; ?>">Reply Message</label>
                                        <textarea
                                            id="reply_message_<?php echo (int) $item['id']; ?>"
                                            name="reply_message"
                                            class="form-control form-control-sm"
                                            rows="6"
                                            required
                                        ><?php echo htmlspecialchars($reply_open_id === (int) $item['id'] ? $reply_form_values['message'] : ($item['reply_message'] ?? '')); ?></textarea>
                                    </div>
                                    <button type="submit" name="send_reply" value="<?php echo (int) $item['id']; ?>" class="btn btn-sm btn-primary">
                                        Send Reply
                                    </button>
                                </form>
                            </details>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <div class="alert alert-info">No contact messages have been submitted yet.</div>
<?php endif; ?>

<?php include 'partials/footer.php'; ?>
