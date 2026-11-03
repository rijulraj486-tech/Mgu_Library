<?php
$page_title = 'Application Profile';
include 'partials/header.php';
require_once dirname(__DIR__) . '/admin/membership_admin_helper.php';

$id = (int) ($_GET['id'] ?? 0);
$member = staff_fetch_application($pdo, $id);
if (!$member) {
    echo '<div class="alert alert-danger">Membership application not found.</div>';
    include 'partials/footer.php';
    exit;
}

$notice = $_GET['notice'] ?? '';
$staff_id = staff_current_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    staff_require_csrf();

    if (isset($_POST['save_application'])) {
        $fields = [
            'name', 'email', 'phone', 'category', 'qualification', 'course', 'institution',
            'institutional_address', 'communication_address', 'permanent_address',
            'purpose_of_membership', 'guardian', 'blood_group', 'transaction_id', 'place',
        ];
        $values = [];
        foreach ($fields as $field) {
            $values[$field] = trim((string) ($_POST[$field] ?? ''));
        }
        $stmt = $pdo->prepare("UPDATE library_membership SET
            name = ?, email = ?, phone = ?, category = ?, qualification = ?, course = ?, institution = ?,
            institutional_address = ?, communication_address = ?, permanent_address = ?,
            purpose_of_membership = ?, guardian = ?, blood_group = ?, transaction_id = ?, place = ?
            WHERE id = ?");
        $stmt->execute([
            $values['name'], $values['email'], $values['phone'], $values['category'], $values['qualification'],
            $values['course'], $values['institution'], $values['institutional_address'], $values['communication_address'],
            $values['permanent_address'], $values['purpose_of_membership'], $values['guardian'], $values['blood_group'],
            $values['transaction_id'], $values['place'], $id,
        ]);
        staff_log_action($pdo, $staff_id, $id, 'Edited Application', 'Updated application information.');
        staff_redirect('application_detail.php?id=' . $id . '&notice=saved');
    }

    if (isset($_POST['update_status'])) {
        $new_status = trim((string) ($_POST['review_status'] ?? ''));
        $remarks = trim((string) ($_POST['status_remarks'] ?? ''));
        if (in_array($new_status, staff_review_statuses(), true)) {
            $pdo->prepare('UPDATE library_membership SET status = ? WHERE id = ?')->execute([$new_status, $id]);
            staff_log_action($pdo, $staff_id, $id, 'Updated Review Status', $new_status . ($remarks !== '' ? ': ' . $remarks : ''));
        }
        staff_redirect('application_detail.php?id=' . $id . '&notice=status');
    }

    if (isset($_POST['submit_recommendation'])) {
        $recommendation = trim((string) ($_POST['recommendation'] ?? ''));
        $remarks = trim((string) ($_POST['recommendation_remarks'] ?? ''));
        if (in_array($recommendation, staff_recommendations(), true)) {
            $status_map = [
                'Recommend Approval' => 'Recommended Approval',
                'Recommend Rejection' => 'Recommended Rejection',
                'Need Correction' => 'Need Correction',
            ];
            $pdo->prepare('INSERT INTO application_review (application_id, staff_id, recommendation, remarks) VALUES (?, ?, ?, ?)')->execute([$id, $staff_id, $recommendation, $remarks]);
            $pdo->prepare('UPDATE library_membership SET status = ? WHERE id = ?')->execute([$status_map[$recommendation], $id]);
            staff_log_action($pdo, $staff_id, $id, $recommendation, $remarks);
        }
        staff_redirect('application_detail.php?id=' . $id . '&notice=recommended');
    }

    if (isset($_POST['send_message'])) {
        $receiver_type = $_POST['receiver_type'] === 'admin' ? 'admin' : 'user';
        $receiver_id = $receiver_type === 'admin' ? 1 : $id;
        $subject = trim((string) ($_POST['subject'] ?? ''));
        $message = trim((string) ($_POST['message'] ?? ''));
        if ($subject !== '' && $message !== '') {
            $sent = true;
            if ($receiver_type === 'user') {
                $sent = send_membership_message_email($member['email'] ?? '', $member['name'] ?? '', $member['membership_type'] ?? '', $subject, $message, staff_current_name());
            }
            if ($sent) {
                $pdo->prepare('INSERT INTO messages (sender_type, sender_id, receiver_type, receiver_id, subject, message) VALUES (?, ?, ?, ?, ?, ?)')
                    ->execute(['staff', $staff_id, $receiver_type, $receiver_id, $subject, $message]);
                staff_log_action($pdo, $staff_id, $id, 'Sent Message', 'Sent message to ' . ucfirst($receiver_type) . ': ' . $subject);
            } else {
                staff_redirect('application_detail.php?id=' . $id . '&notice=email_failed');
            }
        }
        staff_redirect('application_detail.php?id=' . $id . '&notice=message');
    }
}

$member = staff_fetch_application($pdo, $id);
$latest_review = staff_latest_review($pdo, $id);
staff_log_action($pdo, $staff_id, $id, 'Viewed Application', 'Opened application profile.');
?>
<div class="staff-shell">
    <?php if ($notice === 'email_failed'): ?>
        <div class="alert alert-danger mb-0">The member email could not be sent. Check the email address and mail configuration.</div>
    <?php elseif ($notice): ?>
        <div class="alert alert-success mb-0">Application workflow updated successfully.</div>
    <?php endif; ?>

    <section class="staff-hero">
        <div>
            <span class="staff-kicker">Application Profile</span>
            <h1><?php echo staff_h($member['name'] ?: 'Applicant #' . $id); ?></h1>
            <p>Application #<?php echo (int) $id; ?> | <?php echo staff_h($member['membership_type']); ?> membership</p>
        </div>
        <div>
            <span class="status-badge <?php echo staff_h(staff_status_class($member['status'] ?: 'Pending')); ?>"><?php echo staff_h($member['status'] ?: 'Pending'); ?></span>
            <a href="document_verification.php?id=<?php echo (int) $id; ?>" class="btn btn-outline-primary ml-2">Verify Documents</a>
        </div>
    </section>

    <section class="staff-grid-two">
        <form method="post" class="staff-panel">
            <input type="hidden" name="csrf_token" value="<?php echo staff_h($_SESSION['csrf_token']); ?>">
            <input type="hidden" name="save_application" value="1">
            <div class="staff-panel-head"><h2>Application Information</h2></div>
            <div class="form-row">
                <?php
                $input_fields = [
                    'name' => 'Name', 'email' => 'Email', 'phone' => 'Phone', 'category' => 'Category',
                    'qualification' => 'Qualification', 'course' => 'Course', 'institution' => 'Institution',
                    'guardian' => 'Guardian', 'blood_group' => 'Blood Group', 'transaction_id' => 'Transaction ID', 'place' => 'Place',
                ];
                foreach ($input_fields as $field => $label):
                ?>
                    <div class="col-md-6 mb-3">
                        <label><?php echo staff_h($label); ?></label>
                        <input type="text" name="<?php echo staff_h($field); ?>" class="form-control" value="<?php echo staff_h($member[$field] ?? ''); ?>">
                    </div>
                <?php endforeach; ?>
                <?php foreach (['institutional_address' => 'Institutional Address', 'communication_address' => 'Communication Address', 'permanent_address' => 'Permanent Address', 'purpose_of_membership' => 'Purpose Of Membership'] as $field => $label): ?>
                    <div class="col-12 mb-3">
                        <label><?php echo staff_h($label); ?></label>
                        <textarea name="<?php echo staff_h($field); ?>" class="form-control" rows="2"><?php echo staff_h($member[$field] ?? ''); ?></textarea>
                    </div>
                <?php endforeach; ?>
            </div>
            <button type="submit" class="btn btn-success"><i class="fas fa-save mr-2"></i>Save Information</button>
        </form>

        <div class="staff-panel">
            <div class="staff-panel-head"><h2>Review Actions</h2></div>
            <form method="post" class="mb-4">
                <input type="hidden" name="csrf_token" value="<?php echo staff_h($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="update_status" value="1">
                <div class="form-group">
                    <label>Review Status</label>
                    <select name="review_status" class="form-control" required>
                        <?php foreach (staff_review_statuses() as $option): ?>
                            <option value="<?php echo staff_h($option); ?>" <?php echo ($member['status'] ?: 'Pending') === $option ? 'selected' : ''; ?>><?php echo staff_h($option); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Verification Remarks</label>
                    <textarea name="status_remarks" class="form-control" rows="3" placeholder="Example: University ID verified."></textarea>
                </div>
                <button type="submit" class="btn btn-outline-primary">Update Review Status</button>
            </form>

            <form method="post" class="mb-4">
                <input type="hidden" name="csrf_token" value="<?php echo staff_h($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="submit_recommendation" value="1">
                <div class="form-group">
                    <label>Recommendation</label>
                    <select name="recommendation" class="form-control" required>
                        <?php foreach (staff_recommendations() as $option): ?>
                            <option value="<?php echo staff_h($option); ?>"><?php echo staff_h($option); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Recommendation Remarks</label>
                    <textarea name="recommendation_remarks" class="form-control" rows="3" required></textarea>
                </div>
                <button type="submit" class="btn btn-warning">Submit Recommendation</button>
            </form>

            <?php if ($latest_review): ?>
                <div class="alert alert-light border">
                    <strong>Latest Recommendation:</strong> <?php echo staff_h($latest_review['recommendation']); ?><br>
                    <span class="text-muted"><?php echo staff_h($latest_review['staff_name']); ?> | <?php echo staff_h($latest_review['review_date']); ?></span>
                    <div><?php echo staff_h($latest_review['remarks']); ?></div>
                </div>
            <?php endif; ?>

            <form method="post">
                <input type="hidden" name="csrf_token" value="<?php echo staff_h($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="send_message" value="1">
                <div class="form-row">
                    <div class="col-md-4 mb-3">
                        <label>Send To</label>
                        <select name="receiver_type" class="form-control">
                            <option value="user">User</option>
                            <option value="admin">Admin</option>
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
                <button type="submit" class="btn btn-outline-secondary"><i class="fas fa-envelope mr-2"></i>Send Message</button>
            </form>
        </div>
    </section>
</div>
<?php include 'partials/footer.php'; ?>
