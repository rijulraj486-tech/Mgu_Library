<?php
$page_title = 'Manage Grammarly Applications';
include 'partials/header.php';
require_once '../config/grammarly_applications.php';
require_once '../config/mail_helper.php';

$schema_error = '';
try {
    ensure_grammarly_applications_table($pdo);
} catch (PDOException $exception) {
    $schema_error = 'The Grammarly applications table is not available. Ask the database administrator to run the application schema migration.';
    error_log('Grammarly admin schema check failed: ' . $exception->getMessage());
}

function send_grammarly_status_email(array $application, string $status): bool
{
    $to = trim((string) ($application['email'] ?? ''));
    if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $name = trim((string) ($application['name'] ?? 'Applicant'));
    $department = trim((string) ($application['department'] ?? ''));
    $institution = trim((string) ($application['institution'] ?? ''));
    $programme = trim((string) ($application['programme'] ?? ''));
    $membership = trim((string) ($application['membership'] ?? ''));
    $application_id = (int) ($application['id'] ?? 0);

    $subject = 'MGU Library Grammarly Premium Application Update';
    if ($status === 'Approved') {
        $title_line = 'Your Grammarly Premium application has been approved.';
        $details_line = 'The library has approved your request. Please follow any further instructions shared by the library team for activation.';
    } elseif ($status === 'Closed') {
        $title_line = 'Your Grammarly Premium application has been closed.';
        $details_line = 'If you still need access, please contact the library or submit a fresh application if advised.';
    } else {
        $title_line = 'Your Grammarly Premium application has been declined.';
        $details_line = 'If you need clarification or want to reapply, please contact the library for guidance.';
    }

    $plain_body = "Hello {$name},\n\n"
        . "{$title_line}\n\n"
        . "Application Details\n"
        . "Application ID: {$application_id}\n"
        . "Name: {$name}\n"
        . ($department !== '' ? "Department: {$department}\n" : '')
        . ($institution !== '' ? "Institution: {$institution}\n" : '')
        . ($programme !== '' ? "Programme: {$programme}\n" : '')
        . ($membership !== '' ? "Membership Number: {$membership}\n" : '')
        . "Status: {$status}\n\n"
        . "{$details_line}\n\n"
        . "For help, contact the MGU Library team.\n\n"
        . "MGU Library";

    $html_body = "Hello " . htmlspecialchars($name) . ",<br><br>"
        . htmlspecialchars($title_line) . "<br><br>"
        . "<strong>Application Details</strong><br>"
        . "<strong>Application ID:</strong> " . htmlspecialchars((string) $application_id) . "<br>"
        . "<strong>Name:</strong> " . htmlspecialchars($name) . "<br>"
        . ($department !== '' ? "<strong>Department:</strong> " . htmlspecialchars($department) . "<br>" : '')
        . ($institution !== '' ? "<strong>Institution:</strong> " . htmlspecialchars($institution) . "<br>" : '')
        . ($programme !== '' ? "<strong>Programme:</strong> " . htmlspecialchars($programme) . "<br>" : '')
        . ($membership !== '' ? "<strong>Membership Number:</strong> " . htmlspecialchars($membership) . "<br>" : '')
        . "<strong>Status:</strong> " . htmlspecialchars($status) . "<br><br>"
        . htmlspecialchars($details_line) . "<br><br>"
        . "For help, contact the MGU Library team.<br><br>"
        . "MGU Library";

    $error_message = '';
    return send_site_mail($to, $subject, $html_body, $plain_body, $error_message);
}

function update_grammarly_status(PDO $pdo, int $id, string $status): string
{
    $pdo->prepare('UPDATE grammarly_applications SET status = ? WHERE id = ?')->execute([$status, $id]);
    $stmt = $pdo->prepare('SELECT * FROM grammarly_applications WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $application = $stmt->fetch(PDO::FETCH_ASSOC);
    $mail_sent = $application ? send_grammarly_status_email($application, $status) : false;
    return $mail_sent ? 'sent' : 'skipped';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    if (isset($_POST['delete'])) {
        $pdo->prepare('DELETE FROM grammarly_applications WHERE id = ?')->execute([(int) $_POST['delete']]);
        admin_redirect('manage_grammarly.php?status=deleted');
    }

    if (isset($_POST['approve'])) {
        $mail_flag = update_grammarly_status($pdo, (int) $_POST['approve'], 'Approved');
        admin_redirect("manage_grammarly.php?status=updated&mail={$mail_flag}");
    }

    if (isset($_POST['decline'])) {
        $mail_flag = update_grammarly_status($pdo, (int) $_POST['decline'], 'Declined');
        admin_redirect("manage_grammarly.php?status=updated&mail={$mail_flag}");
    }

    if (isset($_POST['close'])) {
        $mail_flag = update_grammarly_status($pdo, (int) $_POST['close'], 'Closed');
        admin_redirect("manage_grammarly.php?status=updated&mail={$mail_flag}");
    }
}

$applications = [];
$total_count = $pending_count = $approved_count = $declined_count = $closed_count = 0;
if ($schema_error === '') {
    try {
        $applications = $pdo->query('SELECT * FROM grammarly_applications ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
        $total_count = count($applications);
        $pending_count = (int) $pdo->query("SELECT COUNT(*) FROM grammarly_applications WHERE status = 'Pending' OR status IS NULL OR status = ''")->fetchColumn();
        $approved_count = (int) $pdo->query("SELECT COUNT(*) FROM grammarly_applications WHERE status = 'Approved'")->fetchColumn();
        $declined_count = (int) $pdo->query("SELECT COUNT(*) FROM grammarly_applications WHERE status = 'Declined'")->fetchColumn();
        $closed_count = (int) $pdo->query("SELECT COUNT(*) FROM grammarly_applications WHERE status = 'Closed'")->fetchColumn();
    } catch (PDOException $exception) {
        $schema_error = 'The Grammarly applications table is not available. Ask the database administrator to run the application schema migration.';
        error_log('Grammarly admin query failed: ' . $exception->getMessage());
    }
}

function grammarly_file_button(int $application_id, string $field, string $filename, string $label): string
{
    $filename = trim($filename);
    if ($filename === '') {
        return '<span class="text-muted">Not uploaded</span>';
    }

    $href = '../document_download.php?source=grammarly&id=' . $application_id . '&field=' . rawurlencode($field);
    // Stored files are encrypted and deliberately use a .enc extension. The
    // field, not the storage filename, determines how the preview is shown.
    $extension = $field === 'signature' ? 'image' : 'document';

    return '<button type="button" class="btn btn-sm btn-outline-primary mb-2 grammarly-file-trigger" data-toggle="modal" data-target="#grammarlyFileModal" data-file-href="' . htmlspecialchars($href) . '" data-file-title="' . htmlspecialchars($label) . '" data-file-ext="' . htmlspecialchars($extension) . '">' . htmlspecialchars($label) . '</button>';
}
?>

<style>
.grammarly-admin-card {
    background: #fff;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
}

.grammarly-stat-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 16px;
    margin-bottom: 24px;
}

.grammarly-stat-card {
    padding: 18px;
    border-radius: 14px;
    background: #f8fafc;
    border: 1px solid #e5ebf3;
}

.grammarly-stat-card strong {
    display: block;
    font-size: 1.9rem;
    line-height: 1;
    color: #0b3d91;
    margin-bottom: 8px;
}

.grammarly-status-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
}

.grammarly-status-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 6px 12px;
    border-radius: 999px;
    font-size: 0.82rem;
    font-weight: 600;
}

.grammarly-status-pending {
    background: #fff3cd;
    color: #7a5b00;
}

.grammarly-status-approved {
    background: #d4edda;
    color: #1e7e34;
}

.grammarly-status-declined {
    background: #e2e3e5;
    color: #495057;
}

.grammarly-status-closed {
    background: #f8d7da;
    color: #842029;
}

.grammarly-file-stack {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
}

.grammarly-file-preview-frame {
    width: 100%;
    min-height: 70vh;
    border: 0;
    border-radius: 8px;
    background: #f8fafc;
}

.grammarly-file-preview-image {
    max-width: 100%;
    max-height: 70vh;
    display: block;
    margin: 0 auto;
    border-radius: 8px;
}
</style>

<div class="grammarly-admin-card">
    <h2 class="page-title mb-3"><i class="fas fa-spell-check"></i> Manage Grammarly Applications</h2>
    <?php if ($schema_error !== ''): ?><div class="alert alert-warning"><?php echo htmlspecialchars($schema_error); ?></div><?php endif; ?>
    <p class="text-muted">Review, update, or remove Grammarly Premium application submissions from the website.</p>
    <hr>

    <?php if (isset($_GET['status'])): ?>
        <div class="alert alert-success">
            <?php
            $status_messages = [
                'updated' => 'Application status updated successfully.',
                'deleted' => 'Application deleted successfully.',
            ];
            echo htmlspecialchars($status_messages[$_GET['status']] ?? 'Changes saved successfully.');
            ?>
            <?php if (isset($_GET['mail']) && $_GET['mail'] === 'sent'): ?>
                <span class="ml-2">Email notification sent.</span>
            <?php elseif (isset($_GET['mail']) && $_GET['mail'] === 'skipped'): ?>
                <span class="ml-2">Email not sent because the address is missing, invalid, or mail is not configured.</span>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="grammarly-stat-grid">
        <div class="grammarly-stat-card"><strong><?php echo $total_count; ?></strong><span>Total applications</span></div>
        <div class="grammarly-stat-card"><strong><?php echo $pending_count; ?></strong><span>Pending</span></div>
        <div class="grammarly-stat-card"><strong><?php echo $approved_count; ?></strong><span>Approved</span></div>
        <div class="grammarly-stat-card"><strong><?php echo $declined_count; ?></strong><span>Declined</span></div>
        <div class="grammarly-stat-card"><strong><?php echo $closed_count; ?></strong><span>Closed</span></div>
    </div>

    <div class="mb-4">
        <a href="../grammarly_premium.php" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm">Open Grammarly Page</a>
        <a href="../grammarly_form.php" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm">Open Public Form</a>
    </div>

    <?php if (!empty($applications)): ?>
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead class="thead-dark">
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Department</th>
                        <th>Institution</th>
                        <th>Programme</th>
                        <th>Mobile</th>
                        <th>Email</th>
                        <th>Membership No.</th>
                        <th>Files</th>
                        <th>Submitted</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($applications as $item): ?>
                        <?php $status = trim((string) ($item['status'] ?? 'Pending')) ?: 'Pending'; ?>
                        <?php $status_class = 'grammarly-status-pending'; ?>
                        <?php if ($status === 'Approved') { $status_class = 'grammarly-status-approved'; } ?>
                        <?php if ($status === 'Declined') { $status_class = 'grammarly-status-declined'; } ?>
                        <?php if ($status === 'Closed') { $status_class = 'grammarly-status-closed'; } ?>
                        <tr>
                            <td><?php echo (int) $item['id']; ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($item['name']); ?></strong>
                                <div class="small text-muted mt-1" style="white-space: pre-line;"><?php echo htmlspecialchars($item['address']); ?></div>
                            </td>
                            <td><?php echo htmlspecialchars($item['department']); ?></td>
                            <td><?php echo htmlspecialchars($item['institution']); ?></td>
                            <td><?php echo htmlspecialchars($item['programme']); ?></td>
                            <td><?php echo htmlspecialchars($item['mobile']); ?></td>
                            <td><?php echo htmlspecialchars($item['email'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($item['membership']); ?></td>
                            <td>
                                <div class="grammarly-file-stack">
                                    <?php echo grammarly_file_button((int) $item['id'], 'signature', (string) ($item['signature'] ?? ''), 'Signature'); ?>
                                    <?php echo grammarly_file_button((int) $item['id'], 'recommendation', (string) ($item['recommendation'] ?? ''), 'Recommendation'); ?>
                                </div>
                            </td>
                            <td><?php echo !empty($item['created_at']) ? htmlspecialchars(date('M j, Y g:i A', strtotime($item['created_at']))) : '-'; ?></td>
                            <td><span class="grammarly-status-badge <?php echo htmlspecialchars($status_class); ?>"><?php echo htmlspecialchars($status); ?></span></td>
                            <td>
                                <div class="grammarly-status-actions mb-2">
                                    <?php if ($status !== 'Approved'): ?>
                                        <form method="post" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                            <button type="submit" name="approve" value="<?php echo (int) $item['id']; ?>" class="btn btn-sm btn-outline-success">Approve</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($status !== 'Closed'): ?>
                                        <form method="post" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                            <button type="submit" name="close" value="<?php echo (int) $item['id']; ?>" class="btn btn-sm btn-outline-secondary">Close</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($status !== 'Declined'): ?>
                                        <form method="post" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                            <button type="submit" name="decline" value="<?php echo (int) $item['id']; ?>" class="btn btn-sm btn-outline-dark">Decline</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                                <form method="post" class="d-inline" onsubmit="return confirm('Delete this Grammarly application?');">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                    <button type="submit" name="delete" value="<?php echo (int) $item['id']; ?>" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="alert alert-info">No Grammarly applications have been submitted yet.</div>
    <?php endif; ?>
</div>

<div class="modal fade" id="grammarlyFileModal" tabindex="-1" role="dialog" aria-labelledby="grammarlyFileModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="grammarlyFileModalLabel">File Preview</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <img id="grammarlyFilePreviewImage" class="grammarly-file-preview-image" alt="Preview" style="display:none;">
                <iframe id="grammarlyFilePreviewFrame" class="grammarly-file-preview-frame" title="File preview" style="display:none;"></iframe>
                <div id="grammarlyFilePreviewFallback" class="alert alert-info mb-0" style="display:none;">
                    Preview is not available for this file type in the popup.
                    <a id="grammarlyFilePreviewFallbackLink" href="#" target="_blank" rel="noopener">Open file in a new tab</a>.
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var modal = document.getElementById('grammarlyFileModal');
    if (!modal) {
        return;
    }

    var title = document.getElementById('grammarlyFileModalLabel');
    var image = document.getElementById('grammarlyFilePreviewImage');
    var frame = document.getElementById('grammarlyFilePreviewFrame');
    var fallback = document.getElementById('grammarlyFilePreviewFallback');
    var fallbackLink = document.getElementById('grammarlyFilePreviewFallbackLink');

    document.addEventListener('click', function (event) {
        var trigger = event.target.closest('.grammarly-file-trigger');
        if (!trigger) {
            return;
        }

        var href = trigger.getAttribute('data-file-href') || '';
        var fileTitle = trigger.getAttribute('data-file-title') || 'File Preview';
        var extension = (trigger.getAttribute('data-file-ext') || '').toLowerCase();

        title.textContent = fileTitle;
        image.style.display = 'none';
        image.removeAttribute('src');
        frame.style.display = 'none';
        frame.removeAttribute('src');
        fallback.style.display = 'none';
        fallbackLink.setAttribute('href', href);

        if (extension === 'image') {
            image.src = href;
            image.style.display = 'block';
            return;
        }

        if (extension === 'document') {
            frame.src = href;
            frame.style.display = 'block';
            return;
        }

        fallback.style.display = 'block';
    });

    $('#grammarlyFileModal').on('hidden.bs.modal', function () {
        image.removeAttribute('src');
        frame.removeAttribute('src');
        image.style.display = 'none';
        frame.style.display = 'none';
        fallback.style.display = 'none';
    });
})();
</script>

<?php include 'partials/footer.php'; ?>
