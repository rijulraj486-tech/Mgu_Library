<?php

require_once __DIR__ . '/membership_admin_helper.php';

membership_admin_auth_bootstrap();
require_once __DIR__ . '/../config/database.php';
membership_require_post_csrf();
membership_ensure_card_schema($pdo);
membership_ensure_koha_schema($pdo);
membership_ensure_membership_type_schema($pdo);

$type = normalize_membership_type($_POST['membership_type'] ?? '');
$redirect_page = membership_admin_page_for_type($type);

if ($type === '') {
    membership_redirect('manage_memberships.php?notice=invalid');
}

$scope = membership_bulk_scope($_POST);
$selected_ids = membership_selected_ids($_POST);
$members = fetch_memberships_for_bulk_action($pdo, $type, $scope, $selected_ids, false, true);

if (!$members) {
    membership_redirect($redirect_page . '?notice=bulk_receipt_none');
}

$amount = trim((string) ($_POST['bulk_receipt_amount'] ?? ''));
$receipt_start = trim((string) ($_POST['bulk_receipt_no_start'] ?? ''));
$receipt_date = trim((string) ($_POST['bulk_receipt_date'] ?? date('Y-m-d')));
$office_of = trim((string) ($_POST['bulk_receipt_office_of'] ?? 'Mahatma Gandhi University Library'));
$station = trim((string) ($_POST['bulk_receipt_station'] ?? 'Athirampuzha'));
$on_account_of = trim((string) ($_POST['bulk_receipt_account_of'] ?? 'Library ' . membership_type_label($type) . ' Membership Fee'));
$cashier = trim((string) ($_POST['bulk_receipt_cashier'] ?? ''));
$head = trim((string) ($_POST['bulk_receipt_head'] ?? 'Head of Office'));

if ($amount === '' || $receipt_start === '' || $receipt_date === '' || $office_of === '' || $station === '' || $on_account_of === '') {
    membership_redirect($redirect_page . '?notice=bulk_receipt_missing');
}

$sent_count = 0;
$now = date('Y-m-d H:i:s');

foreach ($members as $index => $member) {
    $defaults = membership_receipt_defaults($member);
    $receipt = membership_receipt_normalize([
        'book_no' => $defaults['book_no'],
        'receipt_no' => membership_receipt_no_for_index($receipt_start, $index),
        'office_of' => $office_of,
        'station' => $station,
        'receipt_date' => $receipt_date,
        'received_from' => (string) ($member['name'] ?? ''),
        'amount' => $amount,
        'on_account_of' => $on_account_of,
        'cash_book_page_no' => '',
        'item_no' => '',
        'receipt_on' => $receipt_date,
        'cashier_or_accountant' => $cashier,
        'head_of_office' => $head,
    ], $member);

    if (membership_receipt_required_errors($receipt)) {
        continue;
    }

    $mail_error = '';
    $mail_sent = send_membership_receipt_email($member['email'] ?? '', $member['name'] ?? '', $receipt, $member, $mail_error);
    if ($mail_sent) {
        $sent_count++;
    }
    membership_record_mail_delivery($pdo, (int) ($member['id'] ?? 0), 'receipt', $mail_sent, $mail_error);
}

if ($sent_count === 0) {
    membership_redirect($redirect_page . '?notice=bulk_receipt_failed');
}

membership_redirect($redirect_page . '?notice=bulk_receipt_sent&count=' . $sent_count);
