<?php

require_once __DIR__ . '/membership_admin_helper.php';

if (!isset($membership_type_filter)) {
    $membership_type_filter = '';
}

$normalized_type = normalize_membership_type($membership_type_filter);
if ($normalized_type === '') {
    $page_title = 'Manage Memberships';
    include 'partials/header.php';
    echo "<div class='alert alert-danger'>Invalid membership type.</div>";
    include 'partials/footer.php';
    exit;
}

$page_title = $normalized_type . ' Membership Applications';
include 'partials/header.php';
membership_ensure_card_schema($pdo);
membership_ensure_koha_schema($pdo);
membership_ensure_membership_type_schema($pdo);

$redirect_page = membership_admin_page_for_type($normalized_type);
$feedback = [
    'type' => $_GET['notice'] ?? '',
    'mail' => $_GET['mail'] ?? '',
    'count' => (int) ($_GET['count'] ?? 0),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    if (isset($_POST['delete_single'])) {
        $member = fetch_membership_by_id($pdo, $_POST['delete_single']);
        if ($member && membership_application_type($member) === $normalized_type) {
            $pdo->prepare('DELETE FROM library_membership WHERE id = ?')->execute([(int) $_POST['delete_single']]);
            admin_redirect($redirect_page . '?notice=deleted');
        }
        admin_redirect($redirect_page . '?notice=invalid');
    }

    if (isset($_POST['bulk_delete_selected'])) {
        $selected_members = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['selected_members'] ?? [])))));

        if (!$selected_members) {
            admin_redirect($redirect_page . '?notice=selection_missing');
        }

        $placeholders = implode(',', array_fill(0, count($selected_members), '?'));
        [$type_where, $params] = membership_type_where_clause($normalized_type);
        $params = array_merge($params, $selected_members);
        $delete_stmt = $pdo->prepare("DELETE FROM library_membership WHERE {$type_where} AND id IN ({$placeholders})");
        $delete_stmt->execute($params);
        $deleted_count = $delete_stmt->rowCount();

        if ($deleted_count > 0) {
            admin_redirect($redirect_page . '?notice=bulk_deleted&count=' . $deleted_count);
        }

        admin_redirect($redirect_page . '?notice=invalid');
    }

    if (isset($_POST['send_member_message'])) {
        $selection_mode = $_POST['selection_mode'] ?? 'selected';
        $selection_mode = $selection_mode === 'all' ? 'all' : 'selected';
        $selected_members = $_POST['selected_members'] ?? [];
        $mail_subject = trim((string) ($_POST['mail_subject'] ?? ''));
        $mail_message = trim((string) ($_POST['mail_message'] ?? ''));

        if ($mail_subject === '' || $mail_message === '') {
            admin_redirect($redirect_page . '?notice=mail_missing');
        }

        $recipients = resolve_membership_message_recipients($pdo, $normalized_type, $selection_mode === 'all' ? 'all' : 'single', (array) $selected_members);

        if ($selection_mode === 'selected') {
            $selected_ids = array_values(array_unique(array_filter(array_map('intval', (array) $selected_members))));
            if (!$selected_ids) {
                admin_redirect($redirect_page . '?notice=selection_missing');
            }

            $placeholders = implode(',', array_fill(0, count($selected_ids), '?'));
            [$type_where, $params] = membership_type_where_clause($normalized_type);
            $params = array_merge($params, $selected_ids);
            $recipient_stmt = $pdo->prepare("SELECT id, name, email, membership_type, category FROM library_membership WHERE {$type_where} AND id IN ({$placeholders}) AND email <> '' ORDER BY id DESC");
            $recipient_stmt->execute($params);
            $recipients = $recipient_stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        if (!$recipients) {
            admin_redirect($redirect_page . '?notice=mail_none');
        }

        $sender_name = $_SESSION['admin_username'] ?? 'MGU Library Admin';
        $sent_count = 0;

        foreach ($recipients as $recipient) {
            $mail_error = '';
            $mail_sent = send_membership_message_email(
                $recipient['email'] ?? '',
                $recipient['name'] ?? '',
                membership_member_type_label($recipient),
                $mail_subject,
                $mail_message,
                $sender_name,
                $mail_error
            );
            membership_record_mail_delivery($pdo, (int) ($recipient['id'] ?? 0), 'message', $mail_sent, $mail_error);
            if ($mail_sent) {
                $sent_count++;
            }
        }

        if ($sent_count > 0) {
            admin_redirect($redirect_page . '?notice=mail_sent&count=' . $sent_count);
        }

        admin_redirect($redirect_page . '?notice=mail_failed');
    }
}

$memberships = fetch_memberships_by_type($pdo, $normalized_type);
$membership_detail_map = [];

foreach ($memberships as $member) {
    $membership_detail_map[(int) $member['id']] = membership_member_detail_payload($member);
}

$backlog_count = count(array_filter($memberships, static function ($member) {
    return strtolower((string) ($member['status'] ?? 'pending')) === 'pending';
}));
$valid_email_count = count(array_filter($memberships, static function ($member) {
    return !empty($member['email']) && filter_var($member['email'], FILTER_VALIDATE_EMAIL);
}));

function membership_notice_message($feedback, $type_label)
{
    switch ($feedback['type']) {
        case 'deleted':
            return ['success', 'Membership record deleted successfully.'];
        case 'bulk_deleted':
            $count = max(1, (int) ($feedback['count'] ?? 0));
            return ['success', "{$count} {$type_label} membership record(s) deleted successfully."];
        case 'mail_sent':
            $count = max(1, (int) ($feedback['count'] ?? 0));
            return ['success', "Mail shared with {$count} {$type_label} member(s)."];
        case 'mail_missing':
            return ['danger', 'Subject and comment/enquiry message are required before sending mail.'];
        case 'selection_missing':
            return ['danger', 'Please select one or more members before using the selected-members action.'];
        case 'mail_none':
            return ['danger', 'No eligible member email address was found for this membership page.'];
        case 'mail_failed':
            return ['danger', 'Mail could not be sent. Please verify the member email addresses and mail configuration.'];
        case 'koha_export_empty':
            return ['danger', 'No members were available for the Koha CSV export. Select members or change the export scope.'];
        case 'koha_import_missing':
            return ['danger', 'Please choose the returned Koha CSV file before importing card numbers.'];
        case 'koha_import_failed':
            return ['danger', 'The Koha CSV file could not be read. Please check the file format.'];
        case 'koha_import_none':
            return ['danger', 'No matching application ID and card number pair was found in the Koha CSV.'];
        case 'koha_imported':
            $count = max(1, (int) ($feedback['count'] ?? 0));
            $mail = (int) ($feedback['mail'] ?? 0);
            return ['success', "Imported Koha card numbers for {$count} {$type_label} member(s). Approval mail sent to {$mail} member(s)."];
        case 'bulk_receipt_missing':
            return ['danger', 'Amount, first receipt number, date, office, station, and account details are required for bulk receipt mail.'];
        case 'bulk_receipt_none':
            return ['danger', 'No approved member with a card number and valid email was found for the selected receipt scope.'];
        case 'bulk_receipt_failed':
            return ['danger', 'Bulk receipt mail could not be sent. Please verify mail configuration and member email addresses.'];
        case 'bulk_receipt_sent':
            $count = max(1, (int) ($feedback['count'] ?? 0));
            return ['success', "Receipt PDF mailed to {$count} {$type_label} member(s)."];
        case 'invalid':
            return ['danger', 'The requested membership action could not be completed.'];
        default:
            return ['', ''];
    }
}

[$notice_class, $notice_message] = membership_notice_message($feedback, strtolower($normalized_type));
?>
<style>
.membership-shell {
    display: flex;
    flex-direction: column;
    gap: 26px;
}

.membership-hero,
.membership-panel {
    background: #fff;
    border: 1px solid #e6ebf2;
    border-radius: 22px;
    box-shadow: 0 20px 42px -34px rgba(15, 23, 42, 0.28);
}

.membership-hero {
    display: grid;
    grid-template-columns: minmax(0, 1.45fr) minmax(280px, 0.95fr);
    gap: 24px;
    padding: 30px;
    align-items: start;
}

.membership-hero-copy {
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.membership-eyebrow {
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

.membership-hero h1 {
    margin: 0;
    color: #102743;
    font-size: 2.1rem;
    font-weight: 700;
}

.membership-hero p {
    margin: 0;
    color: #526173;
    line-height: 1.7;
}

.membership-badges {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
}

.membership-badge {
    display: flex;
    flex-direction: column;
    gap: 4px;
    min-height: 104px;
    padding: 18px;
    border-radius: 18px;
    background: linear-gradient(180deg, #f8fbff 0%, #f3f7fc 100%);
    border: 1px solid #d9e2ef;
    color: #223247;
}

.membership-badge strong {
    font-size: 1.85rem;
    line-height: 1;
}

.membership-badge span {
    color: #5a6a7d;
    font-weight: 600;
}

.membership-panel {
    padding: 26px;
}

.membership-panel-head {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 14px;
    margin-bottom: 18px;
}

.membership-panel-head h2,
.membership-panel-head h3 {
    margin: 0;
    color: #102743;
    font-size: 1.35rem;
    font-weight: 700;
}

.membership-panel-head p {
    margin: 6px 0 0;
    color: #5b6777;
}

.membership-bulk-form {
    display: contents;
}

.selection-hint {
    display: inline-flex;
    align-items: center;
    padding: 8px 12px;
    border-radius: 999px;
    background: #eef5ff;
    color: #1f4f93;
    font-weight: 600;
}

.bulk-toolbar {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 14px;
    align-items: center;
    margin-bottom: 18px;
    padding: 16px 18px;
    border: 1px solid #dbe5f0;
    border-radius: 18px;
    background: #f8fbff;
}

.bulk-toolbar-copy {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.bulk-toolbar-copy strong {
    color: #102743;
}

.bulk-toolbar-copy span {
    color: #627285;
    font-size: 0.92rem;
}

.bulk-toolbar-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;
}

.selection-pill {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 14px;
    border-radius: 999px;
    border: 1px solid #d7e3f1;
    background: #fff;
    color: #29435e;
    font-weight: 600;
}

.selector-cell,
.selector-head {
    text-align: center;
    width: 58px;
}

.row-selector,
.select-all-toggle {
    width: 18px;
    height: 18px;
}

.membership-table {
    margin: 0;
    table-layout: fixed;
}

.membership-table thead th {
    background: #102743;
    color: #fff;
    border-color: #102743;
    vertical-align: middle;
}

.membership-table tbody tr:hover {
    background: #f8fbff;
}

.membership-table td {
    vertical-align: middle;
}

.membership-name {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.membership-name strong,
.membership-name-trigger {
    color: #102743;
    font-weight: 700;
}

.membership-name-trigger {
    display: inline-block;
    padding: 0;
    border: 0;
    background: transparent;
    text-align: left;
    cursor: pointer;
    text-decoration: underline;
    text-decoration-color: rgba(16, 39, 67, 0.35);
}

.membership-name-trigger:hover,
.membership-name-trigger:focus {
    color: #1f4f93;
    outline: none;
    text-decoration-color: #1f4f93;
}

.member-detail-modal-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px 18px;
}

.member-detail-modal-item {
    padding: 12px 14px;
    border: 1px solid #e6ebf2;
    border-radius: 14px;
    background: #f8fbff;
}

.member-detail-modal-item.full-width {
    grid-column: 1 / -1;
}

.member-detail-modal-label {
    display: block;
    margin-bottom: 4px;
    color: #627285;
    font-size: 0.82rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.03em;
}

.member-detail-modal-value {
    color: #102743;
    line-height: 1.55;
    word-break: break-word;
}

.member-detail-modal-value em {
    color: #94a3b8;
    font-style: italic;
}

.member-detail-modal-assets {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
    margin-top: 18px;
}

.member-detail-modal-asset {
    padding: 12px;
    border: 1px solid #e6ebf2;
    border-radius: 14px;
    background: #fff;
}

.member-detail-modal-asset strong {
    display: block;
    margin-bottom: 8px;
    color: #102743;
}

.member-detail-modal-asset img {
    width: 100%;
    max-height: 180px;
    object-fit: cover;
    border-radius: 10px;
    border: 1px solid #d8e0ea;
}

.member-detail-modal-head {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 12px;
    align-items: center;
    margin-bottom: 16px;
}

.member-detail-modal-head h5 {
    margin: 0;
    color: #102743;
    font-weight: 700;
}

.membership-name span {
    color: #627285;
    font-size: 0.88rem;
}

.membership-contact {
    display: flex;
    flex-direction: column;
    gap: 4px;
    word-break: break-word;
}

.membership-contact span:first-child {
    color: #102743;
    font-weight: 600;
}

.membership-contact span:last-child {
    color: #627285;
    font-size: 0.88rem;
}

.member-thumb {
    width: 64px;
    height: 74px;
    border-radius: 10px;
    object-fit: cover;
    border: 1px solid #d8e0ea;
}

.status-chip {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 8px 12px;
    border-radius: 999px;
    font-size: 0.85rem;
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

.member-actions {
    display: flex;
    align-items: center;
    justify-content: center;
}

.member-action-link,
.member-action-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 38px;
    height: 38px;
    border-radius: 10px;
    border: 1px solid #d8e0ea;
    background: #fff;
    color: #183153;
    text-decoration: none;
    transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
}

.member-action-button {
    cursor: pointer;
}

.member-action-link:hover,
.member-action-button:hover {
    transform: translateY(-1px);
    box-shadow: 0 10px 24px -18px rgba(15, 23, 42, 0.45);
    border-color: #9fb3cd;
    color: #102743;
}

.member-manage-link {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 14px;
    border-radius: 12px;
    border: 1px solid #d8e0ea;
    background: #fff;
    color: #183153;
    text-decoration: none;
    font-weight: 600;
    transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
}

.member-manage-link:hover {
    transform: translateY(-1px);
    box-shadow: 0 10px 24px -18px rgba(15, 23, 42, 0.45);
    border-color: #9fb3cd;
    color: #102743;
    text-decoration: none;
}

.mail-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
}

.mail-grid .full-width {
    grid-column: 1 / -1;
}

.mail-scope {
    display: flex;
    flex-wrap: wrap;
    gap: 14px;
}

.mail-scope-option {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 12px 14px;
    border-radius: 16px;
    border: 1px solid #d7e3f1;
    background: #f8fbff;
    color: #29435e;
    font-weight: 600;
}

.mail-coverage-box {
    display: flex;
    align-items: center;
    min-height: 100%;
    padding: 14px 16px;
    border-radius: 14px;
    border: 1px solid #d7e3f1;
    background: #f8fbff;
    color: #304860;
    line-height: 1.6;
}

.mail-help {
    color: #5b6777;
    margin: 0;
}

.integration-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
}

.integration-box {
    padding: 18px;
    border: 1px solid #dbe5f0;
    border-radius: 18px;
    background: #f8fbff;
}

.integration-box h4 {
    margin: 0 0 8px;
    color: #102743;
    font-size: 1.05rem;
    font-weight: 700;
}

.integration-box p {
    margin: 0 0 14px;
    color: #5b6777;
    line-height: 1.6;
}

.integration-actions,
.receipt-bulk-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;
}

.integration-note {
    display: block;
    margin-top: 10px;
    color: #64748b;
    font-size: 0.9rem;
}

.receipt-bulk-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
}

.receipt-bulk-grid .full-width {
    grid-column: 1 / -1;
}

.empty-state {
    padding: 24px;
    border-radius: 18px;
    background: #f8fafc;
    border: 1px dashed #c6d2e1;
    color: #5b6777;
}

@media (max-width: 991px) {
    .membership-hero {
        grid-template-columns: 1fr;
    }

    .mail-grid {
        grid-template-columns: 1fr;
    }

    .integration-grid,
    .receipt-bulk-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 767px) {
    .membership-badges {
        grid-template-columns: 1fr;
    }

    .member-detail-modal-grid,
    .member-detail-modal-assets {
        grid-template-columns: 1fr;
    }
}
.membership-search-box {
    margin-bottom: 18px;
}

.membership-search-box input {
    height: 48px;
    border-radius: 14px;
    border: 1px solid #d7e3f1;
    padding: 0 16px;
    font-size: 0.95rem;
    box-shadow: none;
}

.membership-search-box input:focus {
    border-color: #1f4f93;
    box-shadow: 0 0 0 0.12rem rgba(31, 79, 147, 0.15);
}
</style>

<div class="membership-shell">
    <section class="membership-hero">
        <div class="membership-hero-copy">
            <span class="membership-eyebrow"><?php echo htmlspecialchars($normalized_type); ?> Membership Desk</span>
            <h1><?php echo htmlspecialchars($normalized_type); ?> Memberships</h1>
            <p>Review <?php echo strtolower(htmlspecialchars($normalized_type)); ?> membership applications, export selected applicants to Koha by CSV, import Koha-issued card numbers, and mail membership receipts in batches.</p>
        </div>
        <div class="membership-badges">
            <div class="membership-badge"><strong><?php echo count($memberships); ?></strong><span>Total Applications</span></div>
            <div class="membership-badge"><strong><?php echo $backlog_count; ?></strong><span>Pending Review</span></div>
            <div class="membership-badge"><strong><?php echo $valid_email_count; ?></strong><span>Mailable Members</span></div>
            <div class="membership-badge"><strong>1</strong><span>Common Mail Section</span></div>
        </div>
    </section>

    <?php if ($notice_message !== ''): ?>
        <div class="alert alert-<?php echo htmlspecialchars($notice_class); ?> mb-0"><?php echo htmlspecialchars($notice_message); ?></div>
    <?php endif; ?>

    <form method="post" id="membership-bulk-form" class="membership-bulk-form" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
        <input type="hidden" name="membership_type" value="<?php echo htmlspecialchars($normalized_type); ?>">

        <section class="membership-panel">
            <div class="membership-panel-head">
                <div>
                    <h2><?php echo htmlspecialchars($normalized_type); ?> Application List</h2>
                    <p>Status is visible here, while full details, edit fields, staff actions, and single-record controls are handled inside the common manage page.</p>
                </div>
                <div class="selection-hint">Select members for bulk actions or open one common manage page</div>
            </div>

            <?php if (!$memberships): ?>
                <div class="empty-state">No <?php echo strtolower(htmlspecialchars($normalized_type)); ?> membership applications are available yet.</div>
            <?php else: ?>
                <div class="bulk-toolbar">
                    <div class="bulk-toolbar-copy">
                        <strong>Bulk Selection Controls</strong>
                        <span>Use the checkboxes below to select individual members or the full list for mail and delete actions. Open `Manage Member` for the combined details, edit, staff, and single-record controls.</span>
                    </div>
                    <div class="bulk-toolbar-actions">
                        <span class="selection-pill"><span id="selected-count">0</span> selected</span>
                        <button type="submit" formaction="membership_koha_export.php" formmethod="post" name="export_koha_csv" value="1" class="btn btn-outline-primary" formnovalidate>
                            <i class="fas fa-file-csv"></i> Export Koha CSV
                        </button>
                        <button type="submit" name="bulk_delete_selected" value="1" class="btn btn-outline-danger" formnovalidate onclick="return confirmSelectedDelete();">Delete Selected Members</button>
                    </div>
                </div>

                <div class="membership-search-box">
                    <input
                        type="text"
                        id="membershipSearch"
                        class="form-control"
                        placeholder="Search by ID, Name, Email, Phone, Category, Transaction ID or Status..."
                    >
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered membership-table">
                        <thead>
                            <tr>
                                <th class="selector-head"><input type="checkbox" id="select-all-members" class="select-all-toggle" aria-label="Select all members"></th>
                                <th style="width: 72px;">ID</th>
                                <th style="width: 96px;">Photo</th>
                                <th>Name</th>
                                <th>Category</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Transaction</th>
                                <th>Status</th>
                                <th>Card No.</th>
                                <th style="width: 190px;">Manage</th>
                            </tr>
                        </thead>
                        <tbody id="membershipTableBody">
                            <?php foreach ($memberships as $member): ?>
                                <tr>
                                    <td class="selector-cell align-middle">
                                        <input type="checkbox" class="row-selector" name="selected_members[]" value="<?php echo (int) $member['id']; ?>" aria-label="Select member <?php echo (int) $member['id']; ?>">
                                    </td>
                                    <td class="align-middle"><?php echo (int) $member['id']; ?></td>
                                    <td class="align-middle">
                                        <?php if (!empty($member['photo'])): ?>
                                            <img src="../document_download.php?source=membership&amp;id=<?php echo (int) $member['id']; ?>&amp;field=photo" alt="Photo" class="member-thumb">
                                        <?php else: ?>
                                            <span class="text-muted">No photo</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="align-middle">
                                        <div class="membership-name">
                                            <button type="button" class="membership-name-trigger" data-member-id="<?php echo (int) $member['id']; ?>" title="View member details">
                                                <?php echo htmlspecialchars($member['name'] ?? ''); ?>
                                            </button>
                                            <span><?php echo htmlspecialchars($member['membership_type'] ?? ''); ?> Membership</span>
                                        </div>
                                    </td>
                                    <td class="align-middle"><?php echo htmlspecialchars($member['category'] ?? ''); ?></td>
                                    <td class="align-middle">
                                        <div class="membership-contact">
                                            <span><?php echo htmlspecialchars($member['email'] ?? ''); ?></span>
                                            <span>Email Contact</span>
                                        </div>
                                    </td>
                                    <td class="align-middle">
                                        <div class="membership-contact">
                                            <span><?php echo htmlspecialchars($member['phone'] ?? ''); ?></span>
                                            <span>Phone Contact</span>
                                        </div>
                                    </td>
                                    <td class="align-middle"><?php echo htmlspecialchars($member['transaction_id'] ?? ''); ?></td>
                                    <td class="align-middle">
                                        <?php $status = ucfirst(strtolower((string) ($member['status'] ?? 'Pending'))); ?>
                                        <span class="status-chip <?php echo htmlspecialchars(membership_status_badge_class($status)); ?>"><?php echo htmlspecialchars($status); ?></span>
                                    </td>
                                    <td class="align-middle"><?php echo htmlspecialchars($member['membership_card_number'] ?? ''); ?></td>
                                    <td class="align-middle">
                                        <div class="member-actions">
                                            <a href="edit_membership.php?id=<?php echo (int) $member['id']; ?>" class="member-manage-link" title="Manage membership">
                                                <i class="fas fa-edit"></i>
                                                <span>Manage Member</span>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <section class="membership-panel">
            <div class="membership-panel-head">
                <div>
                    <h3>Koha CSV Integration</h3>
                    <p>Use this section for the website-to-Koha handoff. Export applications from this website, import them into Koha, then upload Koha's returned card-number CSV here to confirm memberships.</p>
                </div>
            </div>

            <div class="integration-grid">
                <div class="integration-box">
                    <h4>1. Export Applications To Koha</h4>
                    <p>The export uses the Koha starter-CSV header and column order. It stores the website application ID in <code>sort1</code> and a stable userid like <code>MGUAPP-123</code>, so Koha results can be matched back.</p>
                    <label class="mail-scope-option mb-3">
                        <input type="checkbox" name="only_without_card" value="1" checked>
                        <span>Only members without card number</span>
                    </label>
                    <div class="integration-actions">
                        <button type="submit" formaction="membership_koha_export.php" formmethod="post" name="export_koha_csv" value="1" class="btn btn-primary" formnovalidate>
                            <i class="fas fa-download"></i> Download Koha CSV
                        </button>
                    </div>
                    <span class="integration-note">Scope uses the selected-members/all-members option below.</span>
                </div>

                <div class="integration-box">
                    <h4>2. Import Koha Card Numbers</h4>
                    <p>Upload a CSV from Koha containing cardnumber plus application_id, sort1, or userid. Matching members are approved and their Koha card number is saved on the website.</p>
                    <input type="file" name="koha_card_csv" class="form-control-file mb-3" accept=".csv,text/csv">
                    <label class="mail-scope-option mb-3">
                        <input type="checkbox" name="send_approval_mail" value="1" checked>
                        <span>Mail approval with card number</span>
                    </label>
                    <div class="integration-actions">
                        <button type="submit" formaction="membership_koha_import.php" formmethod="post" name="import_koha_cards" value="1" class="btn btn-outline-success" formnovalidate>
                            <i class="fas fa-upload"></i> Import Returned CSV
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <section class="membership-panel">
            <div class="membership-panel-head">
                <div>
                    <h3>Bulk Receipt Mail</h3>
                    <p>After Koha card numbers are imported and memberships are approved, send individual receipt PDFs to selected approved members or to all approved members in this <?php echo strtolower(htmlspecialchars($normalized_type)); ?> list.</p>
                </div>
            </div>

            <div class="receipt-bulk-grid">
                <div>
                    <label for="bulk_receipt_no_start">First Receipt No.</label>
                    <input type="text" id="bulk_receipt_no_start" name="bulk_receipt_no_start" class="form-control" placeholder="Example: 1001">
                </div>
                <div>
                    <label for="bulk_receipt_amount">Amount (Rs.)</label>
                    <input type="text" id="bulk_receipt_amount" name="bulk_receipt_amount" class="form-control" placeholder="Example: 500.00">
                </div>
                <div>
                    <label for="bulk_receipt_date">Receipt Date</label>
                    <input type="date" id="bulk_receipt_date" name="bulk_receipt_date" class="form-control" value="<?php echo htmlspecialchars(date('Y-m-d')); ?>">
                </div>
                <div>
                    <label for="bulk_receipt_office_of">Office Of</label>
                    <input type="text" id="bulk_receipt_office_of" name="bulk_receipt_office_of" class="form-control" value="Mahatma Gandhi University Library">
                </div>
                <div>
                    <label for="bulk_receipt_station">Station</label>
                    <input type="text" id="bulk_receipt_station" name="bulk_receipt_station" class="form-control" value="Athirampuzha">
                </div>
                <div>
                    <label for="bulk_receipt_cashier">Cashier / Accountant</label>
                    <input type="text" id="bulk_receipt_cashier" name="bulk_receipt_cashier" class="form-control">
                </div>
                <div class="full-width">
                    <label for="bulk_receipt_account_of">On Account Of</label>
                    <input type="text" id="bulk_receipt_account_of" name="bulk_receipt_account_of" class="form-control" value="Library <?php echo htmlspecialchars(membership_type_label($normalized_type)); ?> Membership Fee">
                </div>
                <div>
                    <label for="bulk_receipt_head">Head Of Office</label>
                    <input type="text" id="bulk_receipt_head" name="bulk_receipt_head" class="form-control" value="Head of Office">
                </div>
                <div class="full-width receipt-bulk-actions">
                    <button type="submit" formaction="membership_bulk_receipts.php" formmethod="post" name="send_bulk_receipts" value="1" class="btn btn-outline-success" formnovalidate onclick="return confirmBulkReceiptMail();">
                        <i class="fas fa-file-pdf"></i> Mail Receipt PDFs
                    </button>
                    <span class="mail-help">Receipt numbers continue from the first receipt number for each member in ID order.</span>
                </div>
            </div>
        </section>

        <section class="membership-panel">
            <div class="membership-panel-head">
                <div>
                    <h3>Comments And Enquiries</h3>
                    <p>Send the same library message either to the selected members on this page or to the full <?php echo strtolower(htmlspecialchars($normalized_type)); ?> membership list.</p>
                </div>
            </div>

            <input type="hidden" name="send_member_message" value="1">
            <div class="mail-grid">
                <div class="full-width">
                    <label class="d-block">Mail Scope</label>
                    <div class="mail-scope">
                        <label class="mail-scope-option">
                            <input type="radio" name="selection_mode" value="selected" checked>
                            <span>Selected Members</span>
                        </label>
                        <label class="mail-scope-option">
                            <input type="radio" name="selection_mode" value="all">
                            <span>All Members</span>
                        </label>
                    </div>
                </div>
                <div>
                    <label for="mail_subject">Mail Subject</label>
                    <input type="text" class="form-control" id="mail_subject" name="mail_subject" placeholder="Example: Please verify your membership details" required>
                </div>
                <div>
                    <label for="mail_preview">Mail Coverage</label>
                    <div id="mail_preview" class="mail-coverage-box">This message will be sent to the currently selected <?php echo strtolower(htmlspecialchars($normalized_type)); ?> members with valid email addresses from the Mahatma Gandhi University Library.</div>
                </div>
                <div class="full-width">
                    <label for="mail_message">Comment / Enquiry Message</label>
                    <textarea class="form-control" id="mail_message" name="mail_message" rows="6" placeholder="Share correction requests, missing-detail notes, or office enquiries here." required></textarea>
                    <p class="mail-help mt-2">Each message is delivered individually to protect member privacy.</p>
                </div>
                <div class="full-width">
                    <button type="submit" class="btn btn-primary px-4">Send Mail</button>
                    <a href="manage_memberships.php" class="btn btn-outline-secondary ml-2">Back To Membership Hub</a>
                </div>
            </div>
        </section>
    </form>
</div>

<div class="modal fade" id="memberDetailModal" tabindex="-1" role="dialog" aria-labelledby="memberDetailModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="memberDetailModalTitle">Member Details</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="memberDetailModalBody"></div>
            <div class="modal-footer">
                <a href="#" id="memberDetailModalEdit" class="btn btn-primary">Manage Member</a>
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
window.membershipMemberDetails = <?php echo json_encode($membership_detail_map, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE); ?>;
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    var form = document.getElementById('membership-bulk-form');

    if (!form) {
        return;
    }

    var selectAll = document.getElementById('select-all-members');

    var rowSelectors = Array.prototype.slice.call(
        form.querySelectorAll('.row-selector')
    );

    var selectedCount = document.getElementById('selected-count');

    var mailPreview = document.getElementById('mail_preview');

    var scopeInputs = Array.prototype.slice.call(
        form.querySelectorAll('input[name="selection_mode"]')
    );

    /* SEARCH INPUT */

    var membershipSearch = document.getElementById('membershipSearch');

    function checkedSelectors() {

        return rowSelectors.filter(function (input) {
            return input.checked;
        });

    }

    function currentScope() {

        var checked = form.querySelector(
            'input[name="selection_mode"]:checked'
        );

        return checked ? checked.value : 'selected';
    }

    function syncSelectionState() {

        var checked = checkedSelectors().length;

        if (selectedCount) {
            selectedCount.textContent = String(checked);
        }

        if (selectAll) {

            selectAll.checked =
                rowSelectors.length > 0 &&
                checked === rowSelectors.length;

            selectAll.indeterminate =
                checked > 0 &&
                checked < rowSelectors.length;
        }

        if (mailPreview) {

            if (currentScope() === 'all') {

                mailPreview.textContent =
                    'This message will be sent to all <?php echo strtolower(addslashes($normalized_type)); ?> members with valid email addresses from the Mahatma Gandhi University Library.';

            } else if (checked === 0) {

                mailPreview.textContent =
                    'Select one or more <?php echo strtolower(addslashes($normalized_type)); ?> members to send a targeted library message.';

            } else {

                mailPreview.textContent =
                    'This message will be sent to ' +
                    checked +
                    ' selected <?php echo strtolower(addslashes($normalized_type)); ?> member(s) with valid email addresses from the Mahatma Gandhi University Library.';
            }
        }
    }

    /* SELECT ALL */

    if (selectAll) {

        selectAll.addEventListener('change', function () {

            rowSelectors.forEach(function (selector) {
                selector.checked = selectAll.checked;
            });

            syncSelectionState();

        });

    }

    /* SINGLE ROW CHECKBOX */

    rowSelectors.forEach(function (selector) {

        selector.addEventListener('change', syncSelectionState);

    });

    /* MAIL SCOPE */

    scopeInputs.forEach(function (input) {

        input.addEventListener('change', syncSelectionState);

    });

    /* DELETE CONFIRMATION */

    window.confirmSelectedDelete = function () {

        var checked = checkedSelectors().length;

        if (checked === 0) {

            alert('Select one or more members before deleting.');

            return false;
        }

        return confirm(
            'Delete ' +
            checked +
            ' selected membership record(s)?'
        );

    };

    window.confirmBulkReceiptMail = function () {

        var scope = currentScope();
        var checked = checkedSelectors().length;

        if (scope !== 'all' && checked === 0) {
            alert('Select one or more approved members before sending receipt PDFs, or choose All Members in the mail scope section.');
            return false;
        }

        return confirm(
            scope === 'all'
                ? 'Send receipt PDFs to all approved members with card numbers and valid email addresses?'
                : 'Send receipt PDFs to ' + checked + ' selected approved member(s) with card numbers and valid email addresses?'
        );

    };

    /* SEARCH FUNCTION */

    if (membershipSearch) {
        

    membershipSearch.addEventListener('keydown', function (event) {

        if (event.key === 'Enter') {
            event.preventDefault();
        }

    });


        membershipSearch.addEventListener('keyup', function () {

            var value =
                membershipSearch.value.toLowerCase().trim();

            var rows =
                document.querySelectorAll('#membershipTableBody tr');

            rows.forEach(function (row) {

                var rowText =
                    row.textContent.toLowerCase();

                if (rowText.indexOf(value) > -1) {

                    row.style.display = '';

                } else {

                    row.style.display = 'none';
                }

            });

        });

    }

    

    syncSelectionState();

    var memberDetails = window.membershipMemberDetails || {};
    var memberDetailModal = $('#memberDetailModal');
    var memberDetailModalTitle = document.getElementById('memberDetailModalTitle');
    var memberDetailModalBody = document.getElementById('memberDetailModalBody');
    var memberDetailModalEdit = document.getElementById('memberDetailModalEdit');

    function escapeHtml(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function displayValue(value) {
        var text = String(value || '').trim();
        if (!text) {
            return '<em>Not provided</em>';
        }
        return escapeHtml(text);
    }

    function renderMemberDetailModal(memberId) {
        var member = memberDetails[String(memberId)] || memberDetails[memberId];

        if (!member || !memberDetailModalBody || !memberDetailModalTitle || !memberDetailModalEdit) {
            return;
        }

        var fieldsHtml = '';
        (member.fields || []).forEach(function (field) {
            var itemClass = 'member-detail-modal-item';
            if (field.label.indexOf('Address') !== -1 || field.label === 'Purpose of Membership') {
                itemClass += ' full-width';
            }

            fieldsHtml +=
                '<div class="' + itemClass + '">' +
                    '<span class="member-detail-modal-label">' + escapeHtml(field.label) + '</span>' +
                    '<div class="member-detail-modal-value">' + displayValue(field.value) + '</div>' +
                '</div>';
        });

        var photoHtml = '<em>Not provided</em>';
        if (member.photo) {
            photoHtml = '<img src="../document_download.php?source=membership&amp;id=' + encodeURIComponent(member.id) + '&amp;field=photo" alt="Member photo">';
        }

        var signatureHtml = '<em>Not provided</em>';
        if (member.signature) {
            signatureHtml = '<img src="../document_download.php?source=membership&amp;id=' + encodeURIComponent(member.id) + '&amp;field=signature" alt="Member signature">';
        }

        var recommendationHtml = '<em>Not provided</em>';
        if (member.recommendation) {
            recommendationHtml = '<a href="../document_download.php?source=membership&amp;id=' + encodeURIComponent(member.id) + '&amp;field=recommendation" target="_blank" rel="noopener">View uploaded file</a>';
        }

        memberDetailModalTitle.textContent = (member.name || 'Member') + ' - Details';
        memberDetailModalEdit.href = member.edit_url || '#';
        memberDetailModalBody.innerHTML =
            '<div class="member-detail-modal-head">' +
                '<h5>Application #' + escapeHtml(member.id) + '</h5>' +
                '<span class="status-chip ' + escapeHtml(member.status_class || 'pending') + '">' + escapeHtml(member.status || 'Pending') + '</span>' +
            '</div>' +
            '<div class="member-detail-modal-grid">' + fieldsHtml + '</div>' +
            '<div class="member-detail-modal-assets">' +
                '<div class="member-detail-modal-asset"><strong>Photo</strong>' + photoHtml + '</div>' +
                '<div class="member-detail-modal-asset"><strong>Signature</strong>' + signatureHtml + '</div>' +
                '<div class="member-detail-modal-asset"><strong>Recommendation</strong>' + recommendationHtml + '</div>' +
            '</div>';

        memberDetailModal.modal('show');
    }

    document.querySelectorAll('.membership-name-trigger').forEach(function (trigger) {
        trigger.addEventListener('click', function () {
            renderMemberDetailModal(trigger.getAttribute('data-member-id'));
        });
    });

});
</script>
<?php include 'partials/footer.php'; ?>
