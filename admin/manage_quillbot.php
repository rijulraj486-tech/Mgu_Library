<?php
$page_title = 'Manage QuillBot Applications';
require_once __DIR__ . '/partials/header.php';
require_once __DIR__ . '/../config/quillbot_applications.php';
require_once __DIR__ . '/../config/mail_helper.php';

$schema_error = '';
try {
    ensure_quillbot_applications_table($pdo);
} catch (PDOException $exception) {
    $schema_error = 'The QuillBot applications table is not available. Ask the database administrator to run the application schema migration.';
    error_log('QuillBot admin schema check failed: ' . $exception->getMessage());
}

function quillbot_status_email(array $application, string $status): bool
{
    $email = trim((string) ($application['email'] ?? ''));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $name = trim((string) ($application['name'] ?? 'Applicant')) ?: 'Applicant';
    $message = $status === 'Approved'
        ? 'Your QuillBot Premium application has been approved. The library will share activation guidance separately if required.'
        : ($status === 'Closed'
            ? 'Your QuillBot Premium application has been closed. Please contact the library if you require assistance.'
            : 'Your QuillBot Premium application could not be approved at this time. Please contact the library if you need clarification.');
    $subject = 'MGU Library QuillBot Premium Application Update';
    $plain = "Hello {$name},\n\n{$message}\n\nApplication ID: " . (int) ($application['id'] ?? 0) . "\nStatus: {$status}\n\nMGU Library";
    $html = '<p>Hello ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . ',</p><p>'
        . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p><p><strong>Application ID:</strong> '
        . (int) ($application['id'] ?? 0) . '<br><strong>Status:</strong> '
        . htmlspecialchars($status, ENT_QUOTES, 'UTF-8') . '</p><p>MGU Library</p>';
    $error = '';
    return send_site_mail($email, $subject, $html, $plain, $error);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $id = (int) ($_POST['application_id'] ?? 0);

    if (isset($_POST['delete'])) {
        $pdo->prepare('DELETE FROM quillbot_applications WHERE id = ?')->execute([$id]);
        admin_redirect('manage_quillbot.php?status=deleted');
    }

    $status = (string) ($_POST['status_action'] ?? '');
    if ($id > 0 && in_array($status, ['Approved', 'Declined', 'Closed'], true)) {
        $stmt = $pdo->prepare('SELECT * FROM quillbot_applications WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $application = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$application) {
            admin_redirect('manage_quillbot.php?status=missing');
        }
        $pdo->prepare('UPDATE quillbot_applications SET status = ? WHERE id = ?')->execute([$status, $id]);
        $mail = quillbot_status_email($application, $status) ? 'sent' : 'failed';
        admin_redirect('manage_quillbot.php?status=updated&mail=' . $mail);
    }
}

$applications = [];
if ($schema_error === '') {
    try {
        $applications = $pdo->query('SELECT * FROM quillbot_applications ORDER BY created_at DESC, id DESC')->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $exception) {
        $schema_error = 'The QuillBot applications table is not available. Ask the database administrator to run the application schema migration.';
        error_log('QuillBot admin query failed: ' . $exception->getMessage());
    }
}
?>
<h1 class="mt-4">QuillBot Applications</h1>
<p class="text-muted">Review applications and notify applicants of the final decision.</p>
<?php if ($schema_error !== ''): ?><div class="alert alert-warning"><?php echo htmlspecialchars($schema_error); ?></div><?php endif; ?>

<?php if (isset($_GET['status'])): ?>
    <div class="alert alert-<?php echo ($_GET['status'] ?? '') === 'deleted' ? 'success' : 'info'; ?>">
        <?php if ($_GET['status'] === 'updated'): ?>Application updated. Email: <?php echo ($_GET['mail'] ?? '') === 'sent' ? 'sent.' : 'not sent; check mail configuration and email address.'; ?>
        <?php elseif ($_GET['status'] === 'deleted'): ?>Application deleted.
        <?php else: ?>Application was not found.
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="table-responsive">
    <table class="table table-bordered table-striped">
        <thead class="thead-dark"><tr><th>Received</th><th>Applicant</th><th>Department / Institution</th><th>Contact</th><th>Membership</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php if (!$applications): ?><tr><td colspan="7" class="text-center text-muted">No QuillBot applications received.</td></tr><?php endif; ?>
        <?php foreach ($applications as $application): ?>
            <tr>
                <td><?php echo htmlspecialchars((string) $application['created_at']); ?></td>
                <td><strong><?php echo htmlspecialchars((string) $application['name']); ?></strong><br><small><?php echo htmlspecialchars((string) $application['research_centre']); ?></small></td>
                <td><?php echo htmlspecialchars((string) $application['department']); ?><br><small><?php echo htmlspecialchars((string) $application['institution']); ?></small></td>
                <td><a href="mailto:<?php echo htmlspecialchars((string) $application['email']); ?>"><?php echo htmlspecialchars((string) $application['email']); ?></a><br><?php echo htmlspecialchars((string) $application['mobile']); ?></td>
                <td><?php echo htmlspecialchars((string) $application['membership']); ?></td>
                <td><?php echo htmlspecialchars((string) $application['status']); ?></td>
                <td>
                    <?php foreach (['Approved', 'Declined', 'Closed'] as $action): ?>
                        <form method="post" class="d-inline">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                            <input type="hidden" name="application_id" value="<?php echo (int) $application['id']; ?>">
                            <button class="btn btn-sm btn-outline-primary mb-1" name="status_action" value="<?php echo $action; ?>"><?php echo $action; ?></button>
                        </form>
                    <?php endforeach; ?>
                    <form method="post" class="d-inline" onsubmit="return confirm('Delete this application?');">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <input type="hidden" name="application_id" value="<?php echo (int) $application['id']; ?>">
                        <button class="btn btn-sm btn-outline-danger mb-1" name="delete" value="1">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
