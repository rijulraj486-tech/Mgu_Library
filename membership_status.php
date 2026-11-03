<?php
$body_class = 'page-membership-status';
$page_meta_title = 'Membership Status - MGU Library';
include 'header.php';
require_once __DIR__ . '/admin/membership_admin_helper.php';

membership_ensure_card_schema($pdo);
membership_ensure_koha_schema($pdo);
membership_ensure_membership_type_schema($pdo);

$membership_reference = trim((string) ($_POST['membership_reference'] ?? $_POST['card_number'] ?? $_GET['membership_reference'] ?? $_GET['card_number'] ?? ''));
$dob = trim((string) ($_POST['dob'] ?? $_GET['dob'] ?? ''));
$member = null;
$lookup_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($membership_reference === '' || $dob === '') {
        $lookup_error = 'Enter your application ID or card number and date of birth to check your membership status.';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob)) {
        $lookup_error = 'Enter a valid date of birth.';
    } else {
        $application_id = ctype_digit($membership_reference) ? (int) $membership_reference : 0;
        $stmt = $pdo->prepare("SELECT * FROM library_membership WHERE dob = ? AND (id = ? OR membership_card_number = ? OR koha_cardnumber = ?) LIMIT 1");
        $stmt->execute([$dob, $application_id, $membership_reference, $membership_reference]);
        $member = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

        if (!$member) {
            $lookup_error = 'No membership application matched the reference and date of birth provided.';
        }
    }
}

function membership_status_value($value)
{
    $value = trim((string) $value);
    return $value !== '' ? htmlspecialchars($value, ENT_QUOTES, 'UTF-8') : '<em>Not provided</em>';
}
?>

<style>
.membership-status-page {
    background: #f7fafc;
    padding: 60px 0;
}

.status-shell {
    display: grid;
    grid-template-columns: minmax(280px, 0.8fr) minmax(0, 1.2fr);
    gap: 28px;
    align-items: start;
}

.status-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    box-shadow: 0 18px 38px -32px rgba(15, 23, 42, 0.35);
    padding: 26px;
}

.status-card h2,
.status-card h3 {
    color: #102743;
    font-weight: 700;
}

.status-card p {
    color: #5b6777;
    line-height: 1.7;
}

.member-status-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 9px 13px;
    border-radius: 999px;
    font-weight: 700;
}

.member-status-badge.approved { background: #d4edda; color: #1e7e34; }
.member-status-badge.pending { background: #fff3cd; color: #7a5b00; }
.member-status-badge.under-review { background: #dbeafe; color: #1d4ed8; }
.member-status-badge.need-correction { background: #ffe6cc; color: #9a3412; }
.member-status-badge.declined,
.member-status-badge.closed { background: #f8d7da; color: #a71d2a; }

.detail-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
}

.detail-item {
    padding: 14px;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    background: #f8fbff;
}

.detail-item.full {
    grid-column: 1 / -1;
}

.detail-label {
    display: block;
    color: #64748b;
    font-size: 0.8rem;
    font-weight: 700;
    text-transform: uppercase;
    margin-bottom: 5px;
}

.detail-value {
    color: #102743;
    line-height: 1.55;
    word-break: break-word;
}

@media (max-width: 991px) {
    .status-shell,
    .detail-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<section class="banner-area relative" id="home">
    <div class="overlay overlay-bg"></div>
    <div class="container">
        <div class="row d-flex align-items-center justify-content-center">
            <div class="about-content col-lg-12">
                <h1 class="text-white">Membership Status</h1>
                <p class="text-white link-nav"><a href="index.php">Home </a> <span class="lnr lnr-arrow-right"></span> <a href="membership.php"> Membership</a></p>
            </div>
        </div>
    </div>
</section>

<section class="membership-status-page">
    <div class="container">
        <div class="status-shell">
            <div class="status-card">
                <h2>Check Membership Status</h2>
                <p>Enter your application ID or the Koha/library card number, together with the member date of birth.</p>

                <?php if ($lookup_error !== ''): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($lookup_error); ?></div>
                <?php endif; ?>

                <form method="post">
                    <div class="form-group">
                        <label for="membership_reference">Application ID or Card Number</label>
                        <input type="text" id="membership_reference" name="membership_reference" class="form-control" value="<?php echo htmlspecialchars($membership_reference); ?>" autocomplete="off" required>
                    </div>
                    <div class="form-group">
                        <label for="dob">Date Of Birth</label>
                        <input type="date" id="dob" name="dob" class="form-control" value="<?php echo htmlspecialchars($dob); ?>" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Check Status</button>
                    <a href="membership_form.php" class="btn btn-outline-secondary ml-2">Apply Online</a>
                </form>
            </div>

            <div class="status-card">
                <?php if ($member): ?>
                    <?php
                    $status = ucfirst(strtolower((string) ($member['status'] ?? 'Pending')));
                    $status_class = membership_status_badge_class($status);
                    $membership_type = membership_application_type($member) ?: ($member['membership_type'] ?? 'Membership');
                    $is_approved = strcasecmp($status, 'Approved') === 0;
                    ?>
                    <div class="d-flex flex-wrap justify-content-between align-items-start mb-3" style="gap: 14px;">
                        <div>
                            <h3 class="mb-1"><?php echo htmlspecialchars($member['name'] ?? 'Member'); ?></h3>
                            <p class="mb-0"><?php echo htmlspecialchars($membership_type); ?></p>
                        </div>
                        <span class="member-status-badge <?php echo htmlspecialchars($status_class); ?>"><i class="fa fa-info-circle"></i> <?php echo htmlspecialchars($status); ?></span>
                    </div>

                    <div class="detail-grid">
                        <div class="detail-item">
                            <span class="detail-label">Application ID</span>
                            <div class="detail-value">#<?php echo (int) ($member['id'] ?? 0); ?></div>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Date Applied</span>
                            <div class="detail-value"><?php echo membership_status_value($member['date_applied'] ?? ''); ?></div>
                        </div>
                        <?php if ($is_approved): ?>
                        <div class="detail-item">
                            <span class="detail-label">Card Number</span>
                            <div class="detail-value"><?php echo membership_status_value($member['membership_card_number'] ?? $member['koha_cardnumber'] ?? ''); ?></div>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Koha Card Number</span>
                            <div class="detail-value"><?php echo membership_status_value($member['koha_cardnumber'] ?? ''); ?></div>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Category</span>
                            <div class="detail-value"><?php echo membership_status_value($member['category'] ?? ''); ?></div>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Phone</span>
                            <div class="detail-value"><?php echo membership_status_value($member['phone'] ?? ''); ?></div>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Email</span>
                            <div class="detail-value"><?php echo membership_status_value($member['email'] ?? ''); ?></div>
                        </div>
                        <div class="detail-item full">
                            <span class="detail-label">Institution / Course</span>
                            <div class="detail-value"><?php echo membership_status_value(trim((string) ($member['institution'] ?? '') . ' ' . (string) ($member['course'] ?? ''))); ?></div>
                        </div>
                        <div class="detail-item full">
                            <span class="detail-label">Address</span>
                            <div class="detail-value"><?php echo membership_status_value(($member['communication_address'] ?? '') ?: ($member['permanent_address'] ?? '') ?: ($member['institutional_address'] ?? '')); ?></div>
                        </div>
                        <div class="detail-item full">
                            <span class="detail-label">Borrowing / Library Use</span>
                            <div class="detail-value"><?php echo htmlspecialchars(membership_borrowing_privileges($member)); ?></div>
                        </div>
                        <div class="detail-item full">
                            <span class="detail-label">Confirmed At</span>
                            <div class="detail-value"><?php echo membership_status_value($member['membership_confirmed_at'] ?? ''); ?></div>
                        </div>
                        <?php else: ?>
                            <div class="detail-item full">
                                <span class="detail-label">Next Step</span>
                                <div class="detail-value">Your application is with the library. A card number and full membership details become available here after approval.</div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <h3>Membership status will appear here.</h3>
                    <p class="mb-0">Use the application ID provided after submission to follow your application. Once approved and issued a card number in Koha, the same page also shows the member details and borrowing eligibility.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php include 'footer.php'; ?>
