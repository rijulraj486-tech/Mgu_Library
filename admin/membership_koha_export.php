<?php

require_once __DIR__ . '/membership_admin_helper.php';

membership_admin_auth_bootstrap();
require_once __DIR__ . '/../config/database.php';
membership_require_post_csrf();
membership_ensure_card_schema($pdo);
membership_ensure_koha_schema($pdo);
membership_ensure_membership_type_schema($pdo);

$type = normalize_membership_type($_POST['membership_type'] ?? '');
$export_all_memberships = !empty($_POST['export_all_memberships']);
$redirect_page = $export_all_memberships ? 'manage_memberships.php' : membership_admin_page_for_type($type);
$scope = membership_bulk_scope($_POST);
$selected_ids = membership_selected_ids($_POST);
$only_without_card = !empty($_POST['only_without_card']);

if (!$export_all_memberships && $type === '') {
    membership_redirect('manage_memberships.php?notice=invalid');
}

if ($export_all_memberships) {
    // The membership hub export is intentionally not restricted by category,
    // selection, status, or an existing card number.  It is the complete
    // website membership list for one bulk Koha import.
    $members = $pdo->query('SELECT * FROM library_membership ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC);
} else {
    $members = fetch_memberships_for_bulk_action($pdo, $type, $scope, $selected_ids, $only_without_card, false);
}

if (!$members) {
    membership_redirect($redirect_page . '?notice=koha_export_empty');
}

$ids = array_map(static function ($member) {
    return (int) ($member['id'] ?? 0);
}, $members);
$ids = array_values(array_filter($ids));

if ($ids) {
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $pdo->prepare("UPDATE library_membership SET koha_csv_exported_at = ? WHERE id IN ({$placeholders})")
        ->execute(array_merge([date('Y-m-d H:i:s')], $ids));
}

$filename = $export_all_memberships
    ? 'koha-patron-import-all-memberships-' . date('Ymd-His') . '.csv'
    : 'koha-patron-import-' . strtolower($type) . '-' . date('Ymd-His') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$out = fopen('php://output', 'w');
$headers = membership_koha_export_headers();
fputcsv($out, $headers);

foreach ($members as $member) {
    $row = membership_koha_export_row($member);
    fputcsv($out, array_map(static function ($key) use ($row) {
        return $row[$key] ?? '';
    }, $headers));
}

fclose($out);
exit;
