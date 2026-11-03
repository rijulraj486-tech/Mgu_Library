<?php
$page_title = 'Staff Recommendations';
include 'partials/header.php';
require_once dirname(__DIR__) . '/config/staff_module.php';
require_once __DIR__ . '/membership_admin_helper.php';

membership_ensure_card_schema($pdo);

$notice = $_GET['notice'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $application_id = (int) ($_POST['application_id'] ?? 0);
    $review_id = (int) ($_POST['review_id'] ?? 0);
    $action = $_POST['admin_action'] ?? '';
    $member = staff_fetch_application($pdo, $application_id);
    $review_stmt = $pdo->prepare('SELECT * FROM application_review WHERE review_id = ?');
    $review_stmt->execute([$review_id]);
    $review = $review_stmt->fetch(PDO::FETCH_ASSOC);

    if ($member && $review) {
        if ($action === 'approve') {
            $card_number = substr(trim((string) ($_POST['membership_card_number'] ?? ($member['membership_card_number'] ?? ''))), 0, 80);
            if ($card_number === '') {
                admin_redirect('staff_recommendations.php?notice=card_missing');
            }

            membership_ensure_koha_schema($pdo);
            $pdo->prepare('UPDATE library_membership SET status = ?, membership_card_number = ?, koha_cardnumber = ?, membership_confirmed_at = COALESCE(membership_confirmed_at, ?) WHERE id = ?')
                ->execute(['Approved', $card_number, $card_number, date('Y-m-d H:i:s'), $application_id]);
            $mail_error = '';
            $mail_sent = send_membership_status_email($member['email'] ?? '', $member['name'] ?? '', 'Approved', membership_member_type_label($member), $application_id, $card_number, $mail_error);
            membership_record_mail_delivery($pdo, $application_id, 'approval', $mail_sent, $mail_error);
            staff_log_action($pdo, $review['staff_id'], $application_id, 'Admin Approved Membership', 'Final approval completed by admin.');
        } elseif ($action === 'reject') {
            $pdo->prepare('UPDATE library_membership SET status = ? WHERE id = ?')->execute(['Rejected', $application_id]);
            $mail_error = '';
            $mail_sent = send_membership_status_email($member['email'] ?? '', $member['name'] ?? '', 'Rejected', membership_member_type_label($member), $application_id, '', $mail_error);
            membership_record_mail_delivery($pdo, $application_id, 'status', $mail_sent, $mail_error);
            staff_log_action($pdo, $review['staff_id'], $application_id, 'Admin Rejected Membership', 'Final rejection completed by admin.');
        } elseif ($action === 'return') {
            $remarks = trim((string) ($_POST['admin_remarks'] ?? 'Returned for re-review.'));
            $pdo->prepare('UPDATE library_membership SET status = ? WHERE id = ?')->execute(['Under Review', $application_id]);
            $pdo->prepare('INSERT INTO messages (sender_type, sender_id, receiver_type, receiver_id, subject, message) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute(['admin', (int) ($_SESSION['admin_id'] ?? 1), 'staff', (int) $review['staff_id'], 'Returned for re-review', $remarks]);
            staff_log_action($pdo, $review['staff_id'], $application_id, 'Returned For Re-review', $remarks);
        }
    }
    admin_redirect('staff_recommendations.php?notice=updated');
}

$rows = $pdo->query("SELECT ar.*, lm.name AS applicant_name, lm.membership_type, lm.status, lm.membership_card_number, s.name AS staff_name
    FROM application_review ar
    JOIN library_membership lm ON lm.id = ar.application_id
    JOIN staff s ON s.staff_id = ar.staff_id
    INNER JOIN (
        SELECT application_id, MAX(review_id) AS latest_review_id
        FROM application_review
        GROUP BY application_id
    ) latest ON latest.latest_review_id = ar.review_id
    ORDER BY ar.review_date DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="admin-workflow-shell">
    <?php if ($notice === 'updated'): ?><div class="alert alert-success mb-0">Recommendation action completed.</div><?php endif; ?>
    <?php if ($notice === 'card_missing'): ?><div class="alert alert-danger mb-0">Enter the membership card number before approving. The approval mail will include that card number.</div><?php endif; ?>
    <section class="admin-workflow-hero">
        <h1>Staff Recommendation Review</h1>
        <p>Review staff recommendations and make the final admin approval, rejection, or re-review decision.</p>
    </section>
    <section class="admin-workflow-panel">
        <div class="table-responsive">
            <table class="table table-bordered mb-0">
                <thead class="thead-dark"><tr><th>Application</th><th>Assigned Staff</th><th>Recommendation</th><th>Staff Remarks</th><th>Date</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php if (!$rows): ?><tr><td colspan="7" class="text-center text-muted">No staff recommendations submitted yet.</td></tr><?php endif; ?>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td>#<?php echo (int) $row['application_id']; ?> - <?php echo staff_h($row['applicant_name']); ?><div class="small text-muted"><?php echo staff_h($row['membership_type']); ?></div></td>
                            <td><?php echo staff_h($row['staff_name']); ?></td>
                            <td><?php echo staff_h($row['recommendation']); ?></td>
                            <td><?php echo staff_h($row['remarks']); ?></td>
                            <td><?php echo staff_h($row['review_date']); ?></td>
                            <td><?php echo staff_h($row['status']); ?></td>
                            <td>
                                <form method="post" class="mb-2">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                    <input type="hidden" name="application_id" value="<?php echo (int) $row['application_id']; ?>">
                                    <input type="hidden" name="review_id" value="<?php echo (int) $row['review_id']; ?>">
                                    <input type="text" name="membership_card_number" class="form-control form-control-sm mb-2" value="<?php echo staff_h($row['membership_card_number'] ?? ''); ?>" placeholder="Card number for approval">
                                    <button name="admin_action" value="approve" class="btn btn-sm btn-success">Approve Membership</button>
                                    <button name="admin_action" value="reject" class="btn btn-sm btn-danger">Reject Membership</button>
                                </form>
                                <form method="post">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                    <input type="hidden" name="application_id" value="<?php echo (int) $row['application_id']; ?>">
                                    <input type="hidden" name="review_id" value="<?php echo (int) $row['review_id']; ?>">
                                    <input type="text" name="admin_remarks" class="form-control form-control-sm mb-2" placeholder="Re-review note">
                                    <button name="admin_action" value="return" class="btn btn-sm btn-outline-secondary">Return For Re-review</button>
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
