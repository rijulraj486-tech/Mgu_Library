<?php
$page_title = 'Document Verification';
include 'partials/header.php';

$id = (int) ($_GET['id'] ?? 0);
$staff_id = staff_current_id();
$member = $id > 0 ? staff_fetch_application($pdo, $id) : null;
$notice = $_GET['notice'] ?? '';

if ($member && $_SERVER['REQUEST_METHOD'] === 'POST') {
    staff_require_csrf();
    foreach (staff_document_types() as $key => $label) {
        $status = trim((string) ($_POST['doc_status'][$key] ?? 'Pending'));
        $remarks = trim((string) ($_POST['doc_remarks'][$key] ?? ''));
        if (!in_array($status, staff_document_statuses(), true)) {
            $status = 'Pending';
        }
        $stmt = $pdo->prepare("INSERT INTO document_verification
            (application_id, staff_id, document_type, verification_status, remarks, verified_at)
            VALUES (?, ?, ?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE staff_id = VALUES(staff_id), verification_status = VALUES(verification_status), remarks = VALUES(remarks), verified_at = NOW()");
        $stmt->execute([$id, $staff_id, $key, $status, $remarks]);
    }
    staff_log_action($pdo, $staff_id, $id, 'Verified Documents', 'Updated uploaded document verification statuses.');
    staff_redirect('document_verification.php?id=' . $id . '&notice=saved');
}

if (!$member) {
    $queue = $pdo->query("SELECT id, name, membership_type, status, created_at FROM library_membership WHERE status IN ('Pending', 'Under Review', 'Need Correction') OR status IS NULL OR status = '' ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="staff-shell">
    <section class="staff-hero">
        <div>
            <span class="staff-kicker">Document Queue</span>
            <h1>Document Verification</h1>
            <p>Choose an application to view uploaded files and mark document verification statuses.</p>
        </div>
    </section>
    <section class="staff-panel">
        <div class="table-responsive">
            <table class="table table-bordered staff-table mb-0">
                <thead><tr><th>ID</th><th>Applicant</th><th>Type</th><th>Status</th><th>Open</th></tr></thead>
                <tbody>
                    <?php if (!$queue): ?><tr><td colspan="5" class="text-center text-muted">No applications are waiting for document verification.</td></tr><?php endif; ?>
                    <?php foreach ($queue as $row): ?>
                        <tr>
                            <td>#<?php echo (int) $row['id']; ?></td>
                            <td><?php echo staff_h($row['name']); ?></td>
                            <td><?php echo staff_h($row['membership_type']); ?></td>
                            <td><span class="status-badge <?php echo staff_h(staff_status_class($row['status'] ?: 'Pending')); ?>"><?php echo staff_h($row['status'] ?: 'Pending'); ?></span></td>
                            <td><a href="document_verification.php?id=<?php echo (int) $row['id']; ?>" class="btn btn-sm btn-outline-primary">Verify</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?php
    include 'partials/footer.php';
    exit;
}

$verifications = staff_fetch_document_verifications($pdo, $id);
?>
<div class="staff-shell">
    <?php if ($notice === 'saved'): ?><div class="alert alert-success mb-0">Document verification saved.</div><?php endif; ?>
    <section class="staff-hero">
        <div>
            <span class="staff-kicker">Document Verification</span>
            <h1><?php echo staff_h($member['name']); ?></h1>
            <p>Application #<?php echo (int) $id; ?> | Mark each uploaded document as verified, invalid, missing, or needing correction.</p>
        </div>
        <div>
            <a href="application_detail.php?id=<?php echo (int) $id; ?>" class="btn btn-outline-primary">Back To Profile</a>
        </div>
    </section>

    <form method="post" class="staff-panel">
        <input type="hidden" name="csrf_token" value="<?php echo staff_h($_SESSION['csrf_token']); ?>">
        <div class="row">
            <?php foreach (staff_document_types() as $key => $label): ?>
                <?php $existing = $verifications[$key] ?? []; ?>
                <div class="col-lg-4 mb-3">
                    <div class="doc-card">
                        <h3><?php echo staff_h($label); ?></h3>
                        <div class="doc-preview">
                            <?php if (!empty($member[$key])): ?>
                                <?php $file = '../document_download.php?source=membership&id=' . (int) $id . '&field=' . rawurlencode($key); $ext = strtolower(pathinfo($member[$key], PATHINFO_EXTENSION)); ?>
                                <?php if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)): ?>
                                    <a href="<?php echo staff_h($file); ?>" target="_blank" rel="noopener"><img src="<?php echo staff_h($file); ?>" alt="<?php echo staff_h($label); ?>"></a>
                                <?php else: ?>
                                    <a href="<?php echo staff_h($file); ?>" target="_blank" rel="noopener" class="btn btn-light border"><i class="fas fa-file mr-2"></i>Open File</a>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-muted">No file uploaded.</span>
                            <?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label>Status</label>
                            <select name="doc_status[<?php echo staff_h($key); ?>]" class="form-control">
                                <?php foreach (staff_document_statuses() as $status): ?>
                                    <option value="<?php echo staff_h($status); ?>" <?php echo (($existing['verification_status'] ?? 'Pending') === $status) ? 'selected' : ''; ?>><?php echo staff_h($status); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group mb-0">
                            <label>Remarks</label>
                            <textarea name="doc_remarks[<?php echo staff_h($key); ?>]" class="form-control" rows="3" placeholder="Example: University ID verified."><?php echo staff_h($existing['remarks'] ?? ''); ?></textarea>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <button type="submit" class="btn btn-success"><i class="fas fa-check-circle mr-2"></i>Save Verification</button>
    </form>
</div>
<?php include 'partials/footer.php'; ?>
