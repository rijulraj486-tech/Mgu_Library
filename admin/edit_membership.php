<?php
// admin/edit_membership.php
$page_title = 'Manage Membership Application';
include 'partials/header.php';
require_once __DIR__ . '/membership_admin_helper.php';
require_once __DIR__ . '/../config/upload_helper.php';

membership_ensure_card_schema($pdo);
membership_ensure_koha_schema($pdo);

if (!isset($_GET['id']) || empty($_GET['id'])) {
    admin_redirect('manage_memberships.php');
}

$id = (int) $_GET['id'];
$stmt = $pdo->prepare('SELECT * FROM library_membership WHERE id = ?');
$stmt->execute([$id]);
$member = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$member) {
    echo "<div class='alert alert-danger'>Membership record not found.</div>";
    include 'partials/footer.php';
    exit;
}

$back_url = membership_admin_page_for_type(membership_application_type($member));
$notice = $_GET['notice'] ?? '';
$mail_flag = $_GET['mail'] ?? '';
$receipt_defaults = membership_receipt_defaults($member);

function upload_file($field, $existing) {
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] !== 0) {
        return $existing;
    }
    $uploads_root = __DIR__ . '/../uploads/';
    $upload_dir = $uploads_root . 'private/memberships/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0750, true);
    }
    $image_types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $allowed_types = in_array($field, ['photo', 'signature'], true)
        ? $image_types
        : $image_types + ['application/pdf' => 'pdf'];
    $file_name = mgu_upload_private_file($_FILES[$field], $upload_dir, $allowed_types);
    if ($file_name !== false && $file_name !== '') {
        $private_root = realpath($upload_dir);
        $existing_path = $private_root ? realpath($uploads_root . ltrim((string) $existing, '/\\')) : false;
        if ($private_root && $existing_path && strpos($existing_path, $private_root . DIRECTORY_SEPARATOR) === 0 && is_file($existing_path)) {
            unlink($existing_path);
        }
        return 'private/memberships/' . $file_name;
    }
    return $existing;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    if (isset($_POST['verify_koha_no_due'])) {
        $card_number = trim((string) ($_POST['koha_cardnumber'] ?? $_POST['membership_card_number'] ?? ($member['koha_cardnumber'] ?? $member['membership_card_number'] ?? '')));
        $result = membership_verify_koha_no_due($pdo, $id, $card_number);
        admin_redirect('edit_membership.php?id=' . $id . '&notice=koha_' . urlencode($result['status']));
    }

    if (isset($_POST['delete_current'])) {
        $pdo->prepare('DELETE FROM library_membership WHERE id = ?')->execute([$id]);
        admin_redirect($back_url . '?notice=deleted');
    }

    if (isset($_POST['status_action'])) {
        $status_action = $_POST['status_action'] ?? '';
        $allowed_actions = [
            'approve' => 'Approved',
            'decline' => 'Declined',
            'close' => 'Closed',
        ];

        if (isset($allowed_actions[$status_action])) {
            $new_status = $allowed_actions[$status_action];
            $card_number = trim((string) ($_POST['membership_card_number'] ?? ($member['membership_card_number'] ?? '')));
            $card_number = substr($card_number, 0, 80);

            if ($status_action === 'approve' && $card_number === '') {
                admin_redirect('edit_membership.php?id=' . $id . '&notice=card_missing');
            }

            if ($status_action === 'approve') {
                $pdo->prepare('UPDATE library_membership SET status = ?, membership_card_number = ?, koha_cardnumber = ?, membership_confirmed_at = COALESCE(membership_confirmed_at, ?) WHERE id = ?')
                    ->execute([$new_status, $card_number, $card_number, date('Y-m-d H:i:s'), $id]);
            } else {
                $pdo->prepare('UPDATE library_membership SET status = ? WHERE id = ?')->execute([$new_status, $id]);
            }

            $mail_sent = false;
            $mail_error = '';
            if (!empty($member['email'])) {
                $mail_sent = send_membership_status_email(
                    $member['email'],
                    $member['name'] ?? '',
                    $new_status,
                    membership_member_type_label($member),
                    $member['id'],
                    $status_action === 'approve' ? $card_number : '',
                    $mail_error
                );
            }

            membership_record_mail_delivery($pdo, $id, $status_action === 'approve' ? 'approval' : 'status', $mail_sent, $mail_error);

            $mail_flag = $mail_sent ? 'sent' : (empty($member['email']) ? 'skipped' : 'failed');
            admin_redirect('edit_membership.php?id=' . $id . '&notice=status_updated&mail=' . $mail_flag);
        }
    }

    if (isset($_POST['send_member_message'])) {
        $mail_subject = trim((string) ($_POST['mail_subject'] ?? ''));
        $mail_message = trim((string) ($_POST['mail_message'] ?? ''));

        if ($mail_subject === '' || $mail_message === '') {
            admin_redirect('edit_membership.php?id=' . $id . '&notice=mail_missing');
        }

        $mail_sent = false;
        $mail_error = '';
        if (!empty($member['email'])) {
            $mail_sent = send_membership_message_email(
                $member['email'],
                $member['name'] ?? '',
                $member['membership_type'] ?? '',
                $mail_subject,
                $mail_message,
                $_SESSION['admin_username'] ?? 'MGU Library Admin',
                $mail_error
            );
        }

        membership_record_mail_delivery($pdo, $id, 'message', $mail_sent, $mail_error);

        $mail_flag = $mail_sent ? 'sent' : 'failed';
        admin_redirect('edit_membership.php?id=' . $id . '&notice=message_sent&mail=' . $mail_flag);
    }

    if (isset($_POST['send_receipt_mail'])) {
        $receipt = membership_receipt_normalize($_POST, $member);
        $receipt_errors = membership_receipt_required_errors($receipt);

        if ($receipt_errors) {
            admin_redirect('edit_membership.php?id=' . $id . '&notice=receipt_missing');
        }

        $mail_sent = false;
        $mail_error = '';
        if (!empty($member['email'])) {
            $mail_sent = send_membership_receipt_email(
                $member['email'],
                $member['name'] ?? '',
                $receipt,
                $member,
                $mail_error
            );
        }

        membership_record_mail_delivery($pdo, $id, 'receipt', $mail_sent, $mail_error);

        $mail_flag = $mail_sent ? 'sent' : 'failed';
        admin_redirect('edit_membership.php?id=' . $id . '&notice=receipt_sent&mail=' . $mail_flag);
    }

    if (!isset($_POST['save_membership'])) {
        admin_redirect('edit_membership.php?id=' . $id);
    }

    $membership_type = $_POST['membership_type'] ?? '';
    $category = $_POST['category'] ?? '';
    $name = $_POST['name'] ?? '';
    $dob = $_POST['dob'] ?? null;
    $gender = $_POST['gender'] ?? '';
    $qualification = $_POST['qualification'] ?? '';
    $course = $_POST['course'] ?? '';
    $institution = $_POST['institution'] ?? '';
    $institutional_address = $_POST['institutional_address'] ?? '';
    $communication_address = $_POST['communication_address'] ?? '';
    $purpose_of_membership = $_POST['purpose_of_membership'] ?? '';
    $permanent_address = $_POST['permanent_address'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $email = $_POST['email'] ?? '';
    $guardian = $_POST['guardian'] ?? '';
    $blood_group = $_POST['blood_group'] ?? '';
    $transaction_id = $_POST['transaction_id'] ?? '';
    $membership_card_number = substr(trim((string) ($_POST['membership_card_number'] ?? ($member['membership_card_number'] ?? ''))), 0, 80);
    $place = $_POST['place'] ?? '';
    $date_applied = $_POST['date_applied'] ?? null;
    $status = $member['status'] ?? 'Pending';

    $photo = upload_file('photo', $member['photo'] ?? '');
    $signature = upload_file('signature', $member['signature'] ?? '');
    $recommendation = upload_file('recommendation', $member['recommendation'] ?? '');

    $update = $pdo->prepare("UPDATE library_membership SET
        membership_type = ?,
        category = ?,
        name = ?,
        dob = ?,
        gender = ?,
        qualification = ?,
        course = ?,
        institution = ?,
        institutional_address = ?,
        communication_address = ?,
        purpose_of_membership = ?,
        permanent_address = ?,
        phone = ?,
        email = ?,
        guardian = ?,
        blood_group = ?,
        transaction_id = ?,
        membership_card_number = ?,
        recommendation = ?,
        photo = ?,
        signature = ?,
        place = ?,
        date_applied = ?,
        status = ?
        WHERE id = ?");

    $update->execute([
        $membership_type,
        $category,
        $name,
        $dob ?: null,
        $gender,
        $qualification,
        $course,
        $institution,
        $institutional_address,
        $communication_address,
        $purpose_of_membership,
        $permanent_address,
        $phone,
        $email,
        $guardian,
        $blood_group,
        $transaction_id,
        $membership_card_number,
        $recommendation,
        $photo,
        $signature,
        $place,
        $date_applied ?: null,
        $status,
        $id
    ]);

    admin_redirect('edit_membership.php?id=' . $id . '&notice=details_updated');
}

$member = fetch_membership_by_id($pdo, $id);
$back_url = membership_admin_page_for_type($member['membership_type'] ?? '');
$receipt_defaults = membership_receipt_defaults($member);
$koha_payload = membership_koha_payload($member);
?>

<style>
.membership-edit-shell {
    display: flex;
    flex-direction: column;
    gap: 26px;
}

.membership-edit-hero,
.membership-edit-card,
.membership-staff-card {
    background: #fff;
    border: 1px solid #e6ebf2;
    border-radius: 22px;
    box-shadow: 0 20px 42px -34px rgba(15, 23, 42, 0.28);
}

.membership-edit-hero {
    display: grid;
    grid-template-columns: minmax(0, 1.5fr) minmax(250px, 0.9fr);
    gap: 24px;
    padding: 30px;
    align-items: start;
}

.membership-edit-card {
    padding: 28px;
}

.membership-staff-card {
    padding: 28px;
}

.membership-edit-copy {
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.membership-edit-eyebrow {
    display: inline-flex;
    align-items: center;
    width: fit-content;
    padding: 7px 12px;
    border-radius: 999px;
    background: #eef5ff;
    color: #1e4f93;
    font-size: 0.8rem;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
}

.membership-edit-hero h1 {
    margin: 0;
    color: #102743;
    font-size: 2rem;
    font-weight: 700;
}

.membership-edit-hero p {
    margin: 0;
    color: #5b6777;
    line-height: 1.7;
}

.membership-edit-summary {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
}

.summary-item {
    padding: 18px;
    border-radius: 18px;
    border: 1px solid #dbe5f0;
    background: linear-gradient(180deg, #f8fbff 0%, #f3f7fc 100%);
}

.summary-item strong {
    display: block;
    margin-top: 6px;
    color: #102743;
    font-size: 1.05rem;
}

.summary-label {
    color: #607084;
    font-size: 0.8rem;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
}

.form-section + .form-section {
    margin-top: 28px;
    padding-top: 24px;
    border-top: 1px solid #e6ebf2;
}

.form-section-title {
    margin: 0 0 18px;
    color: #102743;
    font-size: 1.2rem;
    font-weight: 700;
}

.field-note {
    display: block;
    margin-top: 6px;
    color: #6b7b8d;
    font-size: 0.88rem;
}

.membership-staff-card h2 {
    margin: 0 0 8px;
    color: #102743;
    font-size: 1.35rem;
    font-weight: 700;
}

.membership-staff-card p {
    margin: 0 0 18px;
    color: #5b6777;
}

.status-action-row,
.edit-page-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}

.status-icon-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    border-radius: 999px;
    padding: 10px 18px;
    font-weight: 600;
}

.status-icon-btn i {
    font-size: 0.95rem;
}

.staff-mail-box {
    border-top: 1px solid #e6ebf2;
    margin-top: 24px;
    padding-top: 24px;
}

.upload-card {
    height: 100%;
    padding: 18px;
    border: 1px solid #e2e8f0;
    border-radius: 18px;
    background: #f8fafc;
}

.upload-card label {
    display: block;
}

.upload-preview {
    min-height: 110px;
    margin-bottom: 12px;
    display: flex;
    align-items: center;
}

.upload-preview img {
    max-width: 100%;
    border-radius: 10px;
    border: 1px solid #d8e0ea;
}

.staff-layout {
    display: grid;
    grid-template-columns: minmax(260px, 0.9fr) minmax(0, 1.25fr);
    gap: 24px;
    align-items: start;
}

.staff-action-panel,
.staff-mail-panel,
.receipt-panel {
    height: 100%;
    padding: 20px;
    border: 1px solid #e2e8f0;
    border-radius: 18px;
    background: #f8fafc;
}

.staff-action-panel h3,
.staff-mail-panel h3,
.receipt-panel h3 {
    margin: 0 0 8px;
    color: #102743;
    font-size: 1.1rem;
    font-weight: 700;
}

.staff-action-panel p,
.staff-mail-panel p,
.receipt-panel p {
    margin: 0 0 16px;
}

.staff-action-stack {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.receipt-panel {
    margin-top: 24px;
}

.receipt-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px 18px;
}

.receipt-grid .full-width {
    grid-column: 1 / -1;
}

.receipt-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 18px;
}

.receipt-help {
    margin-top: 10px;
    color: #6b7b8d;
    font-size: 0.9rem;
}

@media (max-width: 991px) {
    .membership-edit-hero,
    .staff-layout {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 767px) {
    .membership-edit-summary {
        grid-template-columns: 1fr;
    }

    .receipt-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="membership-edit-shell">
    <?php if ($notice === 'status_updated'): ?>
        <div class="alert alert-success mb-0">
            Membership status updated successfully.
            <?php if ($mail_flag === 'sent'): ?>
                <span class="ml-2">Status mail sent to the member.</span>
            <?php elseif ($mail_flag === 'skipped'): ?>
                <span class="ml-2">Status mail skipped because no valid member email was available.</span>
            <?php elseif ($mail_flag === 'failed'): ?>
                <span class="ml-2">The status was updated, but the notification email could not be delivered. Check the Mail Delivery status below.</span>
            <?php endif; ?>
        </div>
    <?php elseif ($notice === 'message_sent'): ?>
        <div class="alert alert-<?php echo $mail_flag === 'sent' ? 'success' : 'danger'; ?> mb-0">
            <?php if ($mail_flag === 'sent'): ?>
                Comment or enquiry mail sent to the member successfully.
            <?php else: ?>
                Comment or enquiry mail could not be sent. Please verify the member email and mail configuration.
            <?php endif; ?>
        </div>
    <?php elseif ($notice === 'receipt_sent'): ?>
        <div class="alert alert-<?php echo $mail_flag === 'sent' ? 'success' : 'danger'; ?> mb-0">
            <?php if ($mail_flag === 'sent'): ?>
                Receipt PDF mailed to the member successfully.
            <?php else: ?>
                Receipt PDF could not be mailed. Please verify the member email, receipt details, and mail configuration.
            <?php endif; ?>
        </div>
    <?php elseif ($notice === 'details_updated'): ?>
        <div class="alert alert-success mb-0">Membership details updated successfully.</div>
    <?php elseif ($notice === 'mail_missing'): ?>
        <div class="alert alert-danger mb-0">Mail subject and comment/enquiry message are required.</div>
    <?php elseif ($notice === 'receipt_missing'): ?>
        <div class="alert alert-danger mb-0">Complete the required receipt details before printing or mailing the fee receipt.</div>
    <?php elseif ($notice === 'card_missing'): ?>
        <div class="alert alert-danger mb-0">Enter the membership card number before approving this member. The approval mail will include that card number.</div>
    <?php elseif (strpos((string) $notice, 'koha_') === 0): ?>
        <div class="alert alert-<?php echo htmlspecialchars(membership_koha_status_class($member['koha_no_due_status'] ?? 'error')); ?> mb-0">
            <?php echo htmlspecialchars(membership_koha_status_label($member['koha_no_due_status'] ?? 'error')); ?>.
            <?php if (!empty($koha_payload['message'])): ?>
                <span class="ml-2"><?php echo htmlspecialchars($koha_payload['message']); ?></span>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <section class="membership-edit-hero">
        <div class="membership-edit-copy">
            <span class="membership-edit-eyebrow">Membership Edit Desk</span>
            <h1>Manage Membership Application</h1>
            <p>This common page keeps the full member record, editable details, staff actions, office mail tools, and single-record controls together without splitting the workflow across multiple screens.</p>
        </div>
        <div class="membership-edit-summary">
            <div class="summary-item">
                <span class="summary-label">Member</span>
                <strong><?php echo htmlspecialchars($member['name'] ?? 'Not provided'); ?></strong>
            </div>
            <div class="summary-item">
                <span class="summary-label">Status</span>
                <strong><?php echo htmlspecialchars($member['status'] ?? 'Pending'); ?></strong>
            </div>
            <div class="summary-item">
                <span class="summary-label">Membership Type</span>
                <strong><?php echo htmlspecialchars(membership_member_type_label($member)); ?></strong>
            </div>
            <div class="summary-item">
                <span class="summary-label">Application ID</span>
                <strong>#<?php echo (int) $member['id']; ?></strong>
            </div>
            <div class="summary-item">
                <span class="summary-label">Card Number</span>
                <strong><?php echo htmlspecialchars($member['membership_card_number'] ?? 'Not issued'); ?></strong>
            </div>
            <div class="summary-item">
                <span class="summary-label">Koha Status</span>
                <strong><?php echo htmlspecialchars(membership_koha_status_label($member['koha_no_due_status'] ?? '')); ?></strong>
            </div>
            <div class="summary-item">
                <span class="summary-label">Approval Mail</span>
                <strong><?php echo htmlspecialchars(($member['approval_mailed_at'] ?? '') ?: 'Not sent'); ?></strong>
            </div>
            <div class="summary-item">
                <span class="summary-label">Receipt Mail</span>
                <strong><?php echo htmlspecialchars(($member['receipt_mailed_at'] ?? '') ?: 'Not sent'); ?></strong>
            </div>
            <?php if (!empty($member['last_mail_error'])): ?>
                <div class="summary-item">
                    <span class="summary-label">Last Mail Issue</span>
                    <strong><?php echo htmlspecialchars($member['last_mail_error']); ?></strong>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <form method="post" enctype="multipart/form-data" class="membership-edit-card">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
        <input type="hidden" name="save_membership" value="1">

        <div class="form-section">
            <h2 class="form-section-title">Membership And Personal Details</h2>
            <div class="row">
                <div class="col-lg-6 mb-3">
                    <label>Membership Type</label>
                    <input type="text" name="membership_type" class="form-control" value="<?php echo htmlspecialchars($member['membership_type']); ?>">
                </div>
                <div class="col-lg-6 mb-3">
                    <label>Category</label>
                    <input type="text" name="category" class="form-control" value="<?php echo htmlspecialchars($member['category']); ?>">
                </div>
                <div class="col-lg-6 mb-3">
                    <label>Name</label>
                    <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($member['name']); ?>">
                </div>
                <div class="col-lg-6 mb-3">
                    <label>DOB</label>
                    <input type="date" name="dob" class="form-control" value="<?php echo htmlspecialchars($member['dob']); ?>">
                </div>
                <div class="col-lg-6 mb-3">
                    <label>Gender</label>
                    <input type="text" name="gender" class="form-control" value="<?php echo htmlspecialchars($member['gender']); ?>">
                </div>
                <div class="col-lg-6 mb-3">
                    <label>Qualification</label>
                    <input type="text" name="qualification" class="form-control" value="<?php echo htmlspecialchars($member['qualification']); ?>">
                </div>
                <div class="col-lg-6 mb-3">
                    <label>Course</label>
                    <input type="text" name="course" class="form-control" value="<?php echo htmlspecialchars($member['course']); ?>">
                </div>
                <div class="col-lg-6 mb-3">
                    <label>Institution</label>
                    <input type="text" name="institution" class="form-control" value="<?php echo htmlspecialchars($member['institution']); ?>">
                </div>
                <div class="col-lg-6 mb-3">
                    <label>Phone</label>
                    <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($member['phone']); ?>">
                </div>
                <div class="col-lg-6 mb-3">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($member['email']); ?>">
                </div>
                <div class="col-lg-6 mb-3">
                    <label>Guardian</label>
                    <input type="text" name="guardian" class="form-control" value="<?php echo htmlspecialchars($member['guardian']); ?>">
                </div>
                <div class="col-lg-6 mb-3">
                    <label>Blood Group</label>
                    <input type="text" name="blood_group" class="form-control" value="<?php echo htmlspecialchars($member['blood_group']); ?>">
                </div>
            </div>
        </div>

        <div class="form-section">
            <h2 class="form-section-title">Address And Application Information</h2>
            <div class="row">
                <div class="col-12 mb-3">
                    <label>Institutional Address</label>
                    <textarea name="institutional_address" class="form-control" rows="2"><?php echo htmlspecialchars($member['institutional_address']); ?></textarea>
                </div>
                <div class="col-12 mb-3">
                    <label>Communication Address</label>
                    <textarea name="communication_address" class="form-control" rows="2"><?php echo htmlspecialchars($member['communication_address']); ?></textarea>
                </div>
                <div class="col-12 mb-3">
                    <label>Permanent Address</label>
                    <textarea name="permanent_address" class="form-control" rows="2"><?php echo htmlspecialchars($member['permanent_address']); ?></textarea>
                </div>
                <div class="col-12 mb-3">
                    <label>Purpose of Membership</label>
                    <textarea name="purpose_of_membership" class="form-control" rows="2"><?php echo htmlspecialchars($member['purpose_of_membership']); ?></textarea>
                </div>
                <div class="col-lg-6 mb-3">
                    <label>Transaction ID</label>
                    <input type="text" name="transaction_id" class="form-control" value="<?php echo htmlspecialchars($member['transaction_id']); ?>">
                </div>
                <div class="col-lg-6 mb-3">
                    <label>Place</label>
                    <input type="text" name="place" class="form-control" value="<?php echo htmlspecialchars($member['place']); ?>">
                </div>
                <div class="col-lg-6 mb-3">
                    <label>Date Applied</label>
                    <input type="date" name="date_applied" class="form-control" value="<?php echo htmlspecialchars($member['date_applied']); ?>">
                </div>
                <div class="col-lg-6 mb-3">
                    <label>Current Status</label>
                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($member['status'] ?? 'Pending'); ?>" readonly>
                    <span class="field-note">You can change the status from the staff/admin section at the bottom of this page.</span>
                </div>
                <div class="col-lg-6 mb-3">
                    <label>Membership Card Number</label>
                    <input type="text" name="membership_card_number" class="form-control" value="<?php echo htmlspecialchars($member['membership_card_number'] ?? ''); ?>" placeholder="Enter card number before approval">
                </div>
                <div class="col-lg-6 mb-3">
                    <label>Koha Card Number</label>
                    <input type="text" name="koha_cardnumber_display" class="form-control" value="<?php echo htmlspecialchars($member['koha_cardnumber'] ?? ''); ?>" readonly>
                    <span class="field-note">Koha verification is handled from the staff/admin actions section below.</span>
                </div>
            </div>
        </div>

        <div class="form-section">
            <h2 class="form-section-title">Uploads And Supporting Files</h2>
            <div class="row">
                <div class="col-lg-4 mb-3">
                    <div class="upload-card">
                        <label>Photo</label>
                        <div class="upload-preview">
                            <?php if (!empty($member['photo'])): ?>
                                <img src="../document_download.php?source=membership&amp;id=<?php echo (int) $member['id']; ?>&amp;field=photo" alt="Photo preview">
                            <?php else: ?>
                                <span class="text-muted">No photo uploaded</span>
                            <?php endif; ?>
                        </div>
                        <input type="file" name="photo" class="form-control-file">
                    </div>
                </div>
                <div class="col-lg-4 mb-3">
                    <div class="upload-card">
                        <label>Signature</label>
                        <div class="upload-preview">
                            <?php if (!empty($member['signature'])): ?>
                                <img src="../document_download.php?source=membership&amp;id=<?php echo (int) $member['id']; ?>&amp;field=signature" alt="Signature preview">
                            <?php else: ?>
                                <span class="text-muted">No signature uploaded</span>
                            <?php endif; ?>
                        </div>
                        <input type="file" name="signature" class="form-control-file">
                    </div>
                </div>
                <div class="col-lg-4 mb-3">
                    <div class="upload-card">
                        <label>Recommendation (File)</label>
                        <div class="upload-preview">
                            <?php if (!empty($member['recommendation'])): ?>
                                <a href="../document_download.php?source=membership&amp;id=<?php echo (int) $member['id']; ?>&amp;field=recommendation" target="_blank" rel="noopener">View Current File</a>
                            <?php else: ?>
                                <span class="text-muted">No recommendation file uploaded</span>
                            <?php endif; ?>
                        </div>
                        <input type="file" name="recommendation" class="form-control-file">
                    </div>
                </div>
            </div>
        </div>

        <div class="edit-page-actions mt-3">
            <button type="submit" class="btn btn-success">Save Changes</button>
            <a href="<?php echo htmlspecialchars($back_url); ?>" class="btn btn-secondary">Back To List</a>
            <a href="manage_memberships.php" class="btn btn-light border">Membership Hub</a>
        </div>
    </form>

    <section class="membership-staff-card">
        <h2>Staff / Admin Actions</h2>
        <p>Use this bottom section for status decisions and for sending comments or enquiries to the member about errors, corrections, or office follow-up.</p>

        <div class="staff-action-panel mb-4">
            <h3>Koha Verification For Final No-Due Procedure</h3>
            <p>Website application details remain in this system. Use Koha here only to verify live membership, borrowed books, and outstanding dues before the final no-due decision.</p>
            <?php $koha_status = $member['koha_no_due_status'] ?? ''; ?>
            <div class="alert alert-<?php echo htmlspecialchars(membership_koha_status_class($koha_status)); ?>">
                <strong><?php echo htmlspecialchars(membership_koha_status_label($koha_status)); ?></strong>
                <?php if (!empty($member['koha_verified_at'])): ?>
                    <span class="ml-2">Last checked: <?php echo htmlspecialchars($member['koha_verified_at']); ?></span>
                <?php endif; ?>
                <?php if (isset($member['koha_active_checkouts']) && $member['koha_active_checkouts'] !== null): ?>
                    <div>Active checkouts: <?php echo (int) $member['koha_active_checkouts']; ?> | Outstanding amount: <?php echo htmlspecialchars(number_format((float) ($member['koha_due_amount'] ?? 0), 2)); ?></div>
                <?php endif; ?>
            </div>
            <?php if (!empty($koha_payload['checkouts'])): ?>
                <div class="table-responsive mb-3">
                    <table class="table table-bordered table-sm bg-white">
                        <thead><tr><th>Borrowed Item</th><th>Due Date</th><th>Item ID</th></tr></thead>
                        <tbody>
                            <?php foreach ($koha_payload['checkouts'] as $checkout): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($checkout['title'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($checkout['due_date'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($checkout['item_id'] ?? ''); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            <form method="post" class="status-action-row">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="verify_koha_no_due" value="1">
                <div class="w-100 mb-3">
                    <label for="edit_koha_cardnumber">Koha Card Number</label>
                    <input type="text" id="edit_koha_cardnumber" name="koha_cardnumber" class="form-control" value="<?php echo htmlspecialchars($member['koha_cardnumber'] ?? $member['membership_card_number'] ?? ''); ?>" placeholder="Enter Koha card number">
                </div>
                <button type="submit" class="btn btn-primary status-icon-btn"><i class="fas fa-sync-alt"></i><span>Verify In Koha</span></button>
            </form>
        </div>

        <div class="staff-layout">
            <div class="staff-action-panel">
                <h3>Membership Status Controls</h3>
                <p>Choose the correct membership status after reviewing the member details above. Single-record delete is also kept here so this page handles the full workflow.</p>
                <div class="staff-action-stack">
                    <form method="post" class="status-action-row">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <div class="w-100 mb-3">
                            <label for="approval_card_number">Membership Card Number</label>
                            <input type="text" id="approval_card_number" name="membership_card_number" class="form-control" value="<?php echo htmlspecialchars($member['membership_card_number'] ?? ''); ?>" placeholder="Enter card number before clicking Approve">
                            <span class="field-note">Required only for approval. This number is saved and included in the default approval mail.</span>
                        </div>
                        <button type="submit" name="status_action" value="approve" class="btn btn-success status-icon-btn">
                            <i class="fas fa-check-circle"></i>
                            <span>Approve</span>
                        </button>
                        <button type="submit" name="status_action" value="decline" class="btn btn-dark status-icon-btn">
                            <i class="fas fa-times-circle"></i>
                            <span>Decline</span>
                        </button>
                        <button type="submit" name="status_action" value="close" class="btn btn-secondary status-icon-btn">
                            <i class="fas fa-folder-minus"></i>
                            <span>Close</span>
                        </button>
                    </form>
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <button type="submit" name="delete_current" value="1" class="btn btn-outline-danger" formnovalidate onclick="return confirm('Delete this membership record?');">
                            <i class="fas fa-trash"></i>
                            <span class="ml-1">Delete This Member</span>
                        </button>
                    </form>
                </div>
            </div>

            <div class="staff-mail-panel">
                <h3>Comments / Enquiry To Member</h3>
                <p>This sends a direct library mail to the current member for corrections, missing details, or office follow-up.</p>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    <input type="hidden" name="send_member_message" value="1">
                    <div class="form-row">
                        <div class="col-md-6 mb-3">
                            <label for="mail_subject">Mail Subject</label>
                            <input type="text" id="mail_subject" name="mail_subject" class="form-control" placeholder="Example: Please correct your membership details" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Member Email</label>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($member['email'] ?? ''); ?>" readonly>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="mail_message">Comment / Enquiry Message</label>
                        <textarea id="mail_message" name="mail_message" class="form-control" placeholder="Write the library comment, missing detail note, or enquiry message here." required></textarea>
                    </div>
                    <button type="submit" class="btn btn-outline-primary">
                        <i class="fas fa-envelope"></i>
                        <span class="ml-1">Send Mail To Member</span>
                    </button>
                </form>
            </div>
        </div>

        <div class="receipt-panel">
            <h3>Fee Receipt Issue Section</h3>
            <p>Fill the office-only receipt details here to print the fee receipt and to send the receipt to the member by email as a PDF attachment.</p>

            <form method="post" action="edit_membership.php?id=<?php echo (int) $member['id']; ?>">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <div class="receipt-grid">
                    <div>
                        <label for="receipt_book_no">Book No.</label>
                        <input type="text" id="receipt_book_no" name="book_no" class="form-control" value="<?php echo htmlspecialchars($receipt_defaults['book_no']); ?>">
                    </div>
                    <div>
                        <label for="receipt_no">Receipt No.</label>
                        <input type="text" id="receipt_no" name="receipt_no" class="form-control" required>
                    </div>
                    <div>
                        <label for="receipt_office_of">Office of</label>
                        <input type="text" id="receipt_office_of" name="office_of" class="form-control" value="<?php echo htmlspecialchars($receipt_defaults['office_of']); ?>" required>
                    </div>
                    <div>
                        <label for="receipt_station">Station</label>
                        <input type="text" id="receipt_station" name="station" class="form-control" value="<?php echo htmlspecialchars($receipt_defaults['station']); ?>" required>
                    </div>
                    <div>
                        <label for="receipt_date">Date</label>
                        <input type="date" id="receipt_date" name="receipt_date" class="form-control" value="<?php echo htmlspecialchars($receipt_defaults['receipt_date']); ?>" required>
                    </div>
                    <div>
                        <label for="receipt_received_from">Received From</label>
                        <input type="text" id="receipt_received_from" name="received_from" class="form-control" value="<?php echo htmlspecialchars($receipt_defaults['received_from']); ?>" required>
                    </div>
                    <div>
                        <label for="receipt_amount">Amount (Rs.)</label>
                        <input type="text" id="receipt_amount" name="amount" class="form-control" placeholder="Example: 500.00" required>
                    </div>
                    <div>
                        <label for="receipt_on">Receipt On</label>
                        <input type="date" id="receipt_on" name="receipt_on" class="form-control" value="<?php echo htmlspecialchars($receipt_defaults['receipt_on']); ?>" required>
                    </div>
                    <div class="full-width">
                        <label for="receipt_account_of">On Account Of</label>
                        <input type="text" id="receipt_account_of" name="on_account_of" class="form-control" value="<?php echo htmlspecialchars($receipt_defaults['on_account_of']); ?>" required>
                    </div>
                    <div>
                        <label for="receipt_cash_book_page_no">Cash Book Page No.</label>
                        <input type="text" id="receipt_cash_book_page_no" name="cash_book_page_no" class="form-control">
                    </div>
                    <div>
                        <label for="receipt_item_no">Item No.</label>
                        <input type="text" id="receipt_item_no" name="item_no" class="form-control">
                    </div>
                    <div>
                        <label for="receipt_cashier">Cashier / Accountant</label>
                        <input type="text" id="receipt_cashier" name="cashier_or_accountant" class="form-control">
                    </div>
                    <div>
                        <label for="receipt_head">Head Of Office</label>
                        <input type="text" id="receipt_head" name="head_of_office" class="form-control" value="<?php echo htmlspecialchars($receipt_defaults['head_of_office']); ?>">
                    </div>
                </div>
                <p class="receipt-help">The printable receipt follows the university receipt style and the mailed copy is attached as a PDF from Mahatma Gandhi University Library.</p>
                <div class="receipt-actions">
                    <button type="submit" class="btn btn-primary" formaction="membership_receipt_print.php?id=<?php echo (int) $member['id']; ?>" formtarget="_blank">
                        <i class="fas fa-print"></i>
                        <span class="ml-1">Print Receipt</span>
                    </button>
                    <button type="submit" name="send_receipt_mail" value="1" class="btn btn-outline-success">
                        <i class="fas fa-file-pdf"></i>
                        <span class="ml-1">Mail Receipt PDF</span>
                    </button>
                </div>
            </form>
        </div>
    </section>
</div>

<?php include 'partials/footer.php'; ?>
