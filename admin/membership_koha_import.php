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

if (empty($_FILES['koha_card_csv']['tmp_name']) || !is_uploaded_file($_FILES['koha_card_csv']['tmp_name'])) {
    membership_redirect($redirect_page . '?notice=koha_import_missing');
}

$handle = fopen($_FILES['koha_card_csv']['tmp_name'], 'r');
if (!$handle) {
    membership_redirect($redirect_page . '?notice=koha_import_failed');
}

$headers = fgetcsv($handle);
if (!$headers) {
    fclose($handle);
    membership_redirect($redirect_page . '?notice=koha_import_failed');
}

$index = membership_csv_header_index($headers);
$send_mail = !empty($_POST['send_approval_mail']);
$updated_count = 0;
$mail_count = 0;
$now = date('Y-m-d H:i:s');

while (($row = fgetcsv($handle)) !== false) {
    if (!array_filter($row, static function ($value) {
        return trim((string) $value) !== '';
    })) {
        continue;
    }

    $application_id = membership_application_id_from_import_row($row, $index);
    $cardnumber = membership_csv_value($row, $index, ['cardnumber', 'card_number', 'koha_cardnumber', 'library_card_number', 'membership_card_number']);
    $patron_id = membership_csv_value($row, $index, ['patron_id', 'borrowernumber', 'borrower_number']);

    if ($application_id <= 0 || $cardnumber === '') {
        continue;
    }

    $member = fetch_membership_by_id($pdo, $application_id);
    if (!$member || membership_application_type($member) !== $type) {
        continue;
    }

    $pdo->prepare('UPDATE library_membership SET status = ?, membership_card_number = ?, koha_cardnumber = ?, koha_patron_id = ?, membership_confirmed_at = ? WHERE id = ?')
        ->execute([
            'Approved',
            substr($cardnumber, 0, 80),
            substr($cardnumber, 0, 80),
            $patron_id !== '' && ctype_digit($patron_id) ? (int) $patron_id : null,
            $now,
            $application_id,
        ]);
    $updated_count++;

    if ($send_mail) {
        $mail_error = '';
        $mail_sent = !empty($member['email']) && send_membership_status_email(
            $member['email'],
            $member['name'] ?? '',
            'Approved',
            membership_member_type_label($member),
            $application_id,
            $cardnumber,
            $mail_error
        );
        membership_record_mail_delivery($pdo, $application_id, 'approval', $mail_sent, $mail_error);
        if ($mail_sent) {
            $mail_count++;
        }
    }
}

fclose($handle);

if ($updated_count === 0) {
    membership_redirect($redirect_page . '?notice=koha_import_none');
}

membership_redirect($redirect_page . '?notice=koha_imported&count=' . $updated_count . '&mail=' . $mail_count);
