<?php
// admin/view_membership.php
$page_title = 'View Membership Application';
include 'partials/header.php';
require_once __DIR__ . '/membership_admin_helper.php';

membership_ensure_card_schema($pdo);
membership_ensure_koha_schema($pdo);

if (!isset($_GET['id']) || empty($_GET['id'])) {
    admin_redirect('manage_memberships.php');
}

$id = (int) $_GET['id'];
$member = fetch_membership_by_id($pdo, $id);

if (!$member) {
    echo "<div class='alert alert-danger'>Membership record not found.</div>";
    include 'partials/footer.php';
    exit;
}

$membership_type = membership_application_type($member);
$back_url = membership_admin_page_for_type($membership_type);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    if (isset($_POST['verify_koha_no_due'])) {
        $card_number = trim((string) ($_POST['koha_cardnumber'] ?? $_POST['membership_card_number'] ?? ($member['koha_cardnumber'] ?? $member['membership_card_number'] ?? '')));
        $result = membership_verify_koha_no_due($pdo, $id, $card_number);
        admin_redirect('view_membership.php?id=' . $id . '&notice=koha_' . urlencode($result['status']));
    }

    $status_action = $_POST['status_action'] ?? '';
    $allowed_actions = [
        'approve' => 'Approved',
        'decline' => 'Declined',
        'close' => 'Closed',
    ];

    if (isset($allowed_actions[$status_action])) {
        $new_status = $allowed_actions[$status_action];
        $card_number = substr(trim((string) ($_POST['membership_card_number'] ?? ($member['membership_card_number'] ?? ''))), 0, 80);

        if ($status_action === 'approve' && $card_number === '') {
            admin_redirect('view_membership.php?id=' . $id . '&notice=card_missing');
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
        admin_redirect('view_membership.php?id=' . $id . '&notice=status_updated&mail=' . $mail_flag);
    }
}

$member = fetch_membership_by_id($pdo, $id);
$status = ucfirst(strtolower((string) ($member['status'] ?? 'Pending')));
$koha_payload = membership_koha_payload($member);

function view_field($label, $value)
{
    $display = $value === null || $value === '' ? '<em>Not provided</em>' : htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    echo "<div class='col-xl-4 col-md-6 mb-4'><div class='detail-item'><span class='detail-label'>{$label}</span><div class='detail-value'>{$display}</div></div></div>";
}
?>

<style>
.membership-detail-shell {
    display: flex;
    flex-direction: column;
    gap: 26px;
}

.detail-card,
.staff-card {
    background: #fff;
    border: 1px solid #e6ebf2;
    border-radius: 22px;
    box-shadow: 0 20px 42px -34px rgba(15, 23, 42, 0.28);
}

.detail-card {
    padding: 30px;
}

.detail-hero {
    display: grid;
    grid-template-columns: minmax(0, 1.5fr) minmax(220px, 0.8fr);
    gap: 24px;
    margin-bottom: 26px;
    align-items: start;
}

.detail-eyebrow {
    display: inline-flex;
    align-items: center;
    margin-bottom: 12px;
    padding: 7px 12px;
    border-radius: 999px;
    background: #eef5ff;
    color: #1e4f93;
    font-size: 0.8rem;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
}

.detail-hero h1 {
    margin: 0 0 8px;
    color: #102743;
    font-size: 1.95rem;
    font-weight: 700;
}

.detail-hero p {
    margin: 0;
    max-width: 760px;
    color: #5b6777;
    line-height: 1.7;
}

.detail-hero-side {
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.detail-summary-card {
    padding: 18px;
    border-radius: 18px;
    border: 1px solid #dbe5f0;
    background: linear-gradient(180deg, #f8fbff 0%, #f3f7fc 100%);
}

.detail-summary-card strong {
    display: block;
    margin-top: 6px;
    color: #102743;
    font-size: 1.15rem;
}

.detail-label {
    display: block;
    margin-bottom: 6px;
    color: #5f6f82;
    font-size: 0.85rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
}

.detail-item {
    height: 100%;
    padding: 18px;
    border: 1px solid #e2e8f0;
    border-radius: 18px;
    background: #f8fafc;
}

.detail-value {
    color: #102743;
    font-weight: 500;
    word-break: break-word;
    line-height: 1.6;
}

.status-chip {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 10px 14px;
    border-radius: 999px;
    font-size: 0.9rem;
    font-weight: 700;
}

.status-chip.pending {
    background: #fff3cd;
    color: #7a5b00;
}

.status-chip.approved {
    background: #d4edda;
    color: #1e7e34;
}

.status-chip.declined {
    background: #e2e3e5;
    color: #4b5563;
}

.status-chip.closed {
    background: #f8d7da;
    color: #a71d2a;
}

.asset-card {
    height: 100%;
    padding: 18px;
    border: 1px solid #e2e8f0;
    border-radius: 18px;
    background: #f8fafc;
}

.asset-card strong {
    display: block;
    margin-bottom: 12px;
    color: #102743;
}

.asset-card a {
    color: #0b4f99;
    font-weight: 600;
}

.asset-card img {
    max-width: 100%;
    border-radius: 10px;
    border: 1px solid #d8e0ea;
}

.detail-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 26px;
}

.staff-card {
    padding: 26px 30px;
}

.staff-card h2 {
    margin: 0 0 8px;
    color: #102743;
    font-size: 1.35rem;
    font-weight: 700;
}

.staff-card p {
    margin: 0 0 18px;
    color: #5b6777;
}

.staff-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}

.staff-action-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    border-radius: 999px;
    padding: 10px 18px;
    font-weight: 600;
}

@media (max-width: 991px) {
    .detail-hero {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="membership-detail-shell">
    <?php if (isset($_GET['notice']) && $_GET['notice'] === 'status_updated'): ?>
        <div class="alert alert-success mb-0">
            Membership status updated successfully.
            <?php if (($_GET['mail'] ?? '') === 'sent'): ?>
                <span class="ml-2">Notification mail sent to the member.</span>
            <?php elseif (($_GET['mail'] ?? '') === 'skipped'): ?>
                <span class="ml-2">Notification mail was skipped because no valid email was available.</span>
            <?php elseif (($_GET['mail'] ?? '') === 'failed'): ?>
                <span class="ml-2">The status was updated, but the notification email could not be delivered.</span>
            <?php endif; ?>
        </div>
    <?php elseif (isset($_GET['notice']) && $_GET['notice'] === 'details_updated'): ?>
        <div class="alert alert-success mb-0">Membership details updated successfully.</div>
    <?php elseif (isset($_GET['notice']) && $_GET['notice'] === 'card_missing'): ?>
        <div class="alert alert-danger mb-0">Enter the membership card number before approving this member. The approval mail will include that card number.</div>
    <?php elseif (isset($_GET['notice']) && strpos((string) $_GET['notice'], 'koha_') === 0): ?>
        <div class="alert alert-<?php echo htmlspecialchars(membership_koha_status_class($member['koha_no_due_status'] ?? 'error')); ?> mb-0">
            <?php echo htmlspecialchars(membership_koha_status_label($member['koha_no_due_status'] ?? 'error')); ?>.
            <?php if (!empty($koha_payload['message'])): ?>
                <span class="ml-2"><?php echo htmlspecialchars($koha_payload['message']); ?></span>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <section class="detail-card">
        <div class="detail-hero">
            <div>
                <span class="detail-eyebrow"><?php echo htmlspecialchars(membership_type_label($membership_type)); ?> Membership Record</span>
                <h1>Membership Application Details</h1>
                <p>Review the full member record here. Status actions for office staff and admins are placed at the bottom of this page so the entire application can be checked before any decision is made.</p>
            </div>
            <div class="detail-hero-side">
                <div class="detail-summary-card">
                    <span class="detail-label">Current Status</span>
                    <span class="status-chip <?php echo htmlspecialchars(membership_status_badge_class($status)); ?>"><?php echo htmlspecialchars($status); ?></span>
                </div>
                <div class="detail-summary-card">
                    <span class="detail-label">Member</span>
                    <strong><?php echo htmlspecialchars($member['name'] ?? 'Not provided'); ?></strong>
                </div>
            </div>
        </div>

        <div class="row">
            <?php
            view_field('Membership Type', $member['membership_type'] ?? '');
            view_field('Category', $member['category'] ?? '');
            view_field('Name', $member['name'] ?? '');
            view_field('DOB', $member['dob'] ?? '');
            view_field('Gender', $member['gender'] ?? '');
            view_field('Qualification', $member['qualification'] ?? '');
            view_field('Course', $member['course'] ?? '');
            view_field('Institution', $member['institution'] ?? '');
            view_field('Institutional Address', $member['institutional_address'] ?? '');
            view_field('Communication Address', $member['communication_address'] ?? '');
            view_field('Permanent Address', $member['permanent_address'] ?? '');
            view_field('Purpose of Membership', $member['purpose_of_membership'] ?? '');
            view_field('Phone', $member['phone'] ?? '');
            view_field('Email', $member['email'] ?? '');
            view_field('Guardian', $member['guardian'] ?? '');
            view_field('Blood Group', $member['blood_group'] ?? '');
            view_field('Transaction ID', $member['transaction_id'] ?? '');
            view_field('Membership Card Number', $member['membership_card_number'] ?? '');
            view_field('Koha Card Number', $member['koha_cardnumber'] ?? '');
            view_field('Koha Verification', membership_koha_status_label($member['koha_no_due_status'] ?? ''));
            view_field('Koha Verified At', $member['koha_verified_at'] ?? '');
            view_field('Place', $member['place'] ?? '');
            view_field('Date Applied', $member['date_applied'] ?? '');
            view_field('Created At', $member['created_at'] ?? '');
            ?>
        </div>

        <div class="row mt-2">
            <div class="col-md-4 mb-3">
                <div class="asset-card">
                    <strong>Photo</strong>
                    <?php if (!empty($member['photo'])): ?>
                        <img src="../document_download.php?source=membership&amp;id=<?php echo (int) $member['id']; ?>&amp;field=photo" alt="Photo">
                    <?php else: ?>
                        <em>Not provided</em>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="asset-card">
                    <strong>Signature</strong>
                    <?php if (!empty($member['signature'])): ?>
                        <img src="../document_download.php?source=membership&amp;id=<?php echo (int) $member['id']; ?>&amp;field=signature" alt="Signature">
                    <?php else: ?>
                        <em>Not provided</em>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="asset-card">
                    <strong>Recommendation</strong>
                    <?php if (!empty($member['recommendation'])): ?>
                        <a href="../document_download.php?source=membership&amp;id=<?php echo (int) $member['id']; ?>&amp;field=recommendation" target="_blank" rel="noopener">View uploaded file</a>
                    <?php else: ?>
                        <em>Not provided</em>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="detail-actions">
            <a href="edit_membership.php?id=<?php echo (int) $member['id']; ?>" class="btn btn-primary">Edit Membership</a>
            <a href="<?php echo htmlspecialchars($back_url); ?>" class="btn btn-outline-secondary">Back To <?php echo htmlspecialchars(membership_type_label($membership_type)); ?> List</a>
            <a href="manage_memberships.php" class="btn btn-light border">Membership Hub</a>
        </div>
    </section>

    <section class="staff-card">
        <h2>Koha Verification For Final No-Due Procedure</h2>
        <p>Use this inside the existing membership workflow. The website application stays here; Koha is checked only for live membership, active borrowed books, and outstanding dues.</p>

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

        <form method="post" class="staff-actions">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
            <input type="hidden" name="verify_koha_no_due" value="1">
            <div class="w-100 mb-3">
                <label for="koha_cardnumber">Koha Card Number</label>
                <input type="text" id="koha_cardnumber" name="koha_cardnumber" class="form-control" value="<?php echo htmlspecialchars($member['koha_cardnumber'] ?? $member['membership_card_number'] ?? ''); ?>" placeholder="Enter Koha card number">
                <small class="text-muted">This checks the matching patron in Koha and saves the verification result on this website application.</small>
            </div>
            <button type="submit" class="btn btn-primary staff-action-btn"><i class="fas fa-sync-alt"></i><span>Verify In Koha</span></button>
        </form>
    </section>

    <section class="staff-card">
        <h2>Staff / Admin Review Section</h2>
        <p>This section is for staff-only membership decisions. Choose the next status after reviewing the complete application details above.</p>

        <form method="post" class="staff-actions">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
            <div class="w-100 mb-3">
                <label for="view_approval_card_number">Membership Card Number</label>
                <input type="text" id="view_approval_card_number" name="membership_card_number" class="form-control" value="<?php echo htmlspecialchars($member['membership_card_number'] ?? ''); ?>" placeholder="Enter card number before clicking Approve">
                <small class="text-muted">Required only for approval. This number is saved and included in the default approval mail.</small>
            </div>
            <button type="submit" name="status_action" value="approve" class="btn btn-success staff-action-btn"><i class="fas fa-check-circle"></i><span>Approve</span></button>
            <button type="submit" name="status_action" value="decline" class="btn btn-dark staff-action-btn"><i class="fas fa-times-circle"></i><span>Decline</span></button>
            <button type="submit" name="status_action" value="close" class="btn btn-secondary staff-action-btn"><i class="fas fa-folder-minus"></i><span>Close</span></button>
        </form>
    </section>
</div>

<?php include 'partials/footer.php'; ?>
