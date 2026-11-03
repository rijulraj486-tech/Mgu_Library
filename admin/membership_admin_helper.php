<?php

require_once __DIR__ . '/../config/mail_helper.php';
require_once __DIR__ . '/../config/koha_client.php';

if (!function_exists('normalize_membership_type')) {
    function membership_types()
    {
        return [
            'Temporary',
            'Student Membership',
            'Faculty Membership',
            'Research Scholar Membership',
            'Non-Teaching Staff Membership',
            'Graduate Membership',
            'DASP Membership',
            'Institutional Membership',
        ];
    }

    function normalize_membership_type($type)
    {
        $type = trim((string) $type);
        foreach (membership_types() as $membership_type) {
            if (strcasecmp($type, $membership_type) === 0) {
                return $membership_type;
            }
        }

        return '';
    }
}

if (!function_exists('membership_application_type')) {
    /*
     * Older submissions saved every non-temporary application as "Permanent"
     * and kept the real membership type in category.  Keep those records in
     * the right desk without altering historic application data.
     */
    function membership_application_type(array $member)
    {
        $type = normalize_membership_type($member['membership_type'] ?? '');
        if ($type !== '') {
            return $type;
        }

        if (strcasecmp(trim((string) ($member['membership_type'] ?? '')), 'Permanent') === 0) {
            return normalize_membership_type($member['category'] ?? '');
        }

        return '';
    }
}

if (!function_exists('membership_type_where_clause')) {
    function membership_type_where_clause($type, $type_column = 'membership_type', $category_column = 'category')
    {
        $normalized = normalize_membership_type($type);
        if ($normalized === '') {
            return ['', []];
        }

        return [
            "({$type_column} = ? OR ({$type_column} = 'Permanent' AND {$category_column} = ?))",
            [$normalized, $normalized],
        ];
    }
}

if (!function_exists('membership_admin_page_for_type')) {
    function membership_admin_page_for_type($type)
    {
        $normalized = normalize_membership_type($type);

        $pages = [
            'Temporary' => 'manage_temporary_memberships.php',
            'Student Membership' => 'manage_student_memberships.php',
            'Faculty Membership' => 'manage_faculty_memberships.php',
            'Research Scholar Membership' => 'manage_research_scholar_memberships.php',
            'Non-Teaching Staff Membership' => 'manage_non_teaching_staff_memberships.php',
            'Graduate Membership' => 'manage_graduate_memberships.php',
            'DASP Membership' => 'manage_dasp_memberships.php',
            'Institutional Membership' => 'manage_institutional_memberships.php',
        ];

        return $pages[$normalized] ?? 'manage_memberships.php';
    }
}

if (!function_exists('membership_type_label')) {
    function membership_type_label($type)
    {
        $normalized = normalize_membership_type($type);
        return $normalized !== '' ? $normalized : 'Membership';
    }
}

if (!function_exists('membership_member_type_label')) {
    /**
     * Resolves the real type for both current rows and older applications that
     * saved "Permanent" in membership_type and the type in category.
     */
    function membership_member_type_label(array $member)
    {
        $type = membership_application_type($member);
        return $type !== '' ? $type : membership_type_label($member['membership_type'] ?? '');
    }
}

if (!function_exists('membership_status_badge_class')) {
    function membership_status_badge_class($status)
    {
        $status = strtolower(trim((string) $status));

        if ($status === 'approved') {
            return 'approved';
        }

        if ($status === 'declined' || $status === 'rejected' || $status === 'recommended rejection') {
            return 'declined';
        }

        if ($status === 'closed') {
            return 'closed';
        }

        if ($status === 'recommended approval') {
            return 'approved';
        }

        if ($status === 'under review') {
            return 'under-review';
        }

        if ($status === 'need correction') {
            return 'need-correction';
        }

        return 'pending';
    }
}

if (!function_exists('membership_ensure_card_schema')) {
    function membership_ensure_card_schema(PDO $pdo)
    {
        try {
            $pdo->exec("ALTER TABLE library_membership ADD COLUMN membership_card_number VARCHAR(80) DEFAULT NULL AFTER status");
        } catch (PDOException $e) {
            // Column already exists or the database user cannot alter from the web process.
        }
    }
}

if (!function_exists('membership_ensure_membership_type_schema')) {
    function membership_ensure_membership_type_schema(PDO $pdo)
    {
        try {
            // The original VARCHAR(20) cannot hold several of the eight types.
            $pdo->exec('ALTER TABLE library_membership MODIFY COLUMN membership_type VARCHAR(100) NOT NULL');
        } catch (PDOException $e) {
            // Leave installations without ALTER privileges usable; their DBA can run the SQL migration.
        }
    }
}

if (!function_exists('membership_ensure_koha_schema')) {
    function membership_ensure_koha_schema(PDO $pdo)
    {
        $columns = [
            "ALTER TABLE library_membership ADD COLUMN koha_cardnumber VARCHAR(80) DEFAULT NULL AFTER membership_card_number",
            "ALTER TABLE library_membership ADD COLUMN koha_patron_id INT DEFAULT NULL AFTER koha_cardnumber",
            "ALTER TABLE library_membership ADD COLUMN koha_no_due_status VARCHAR(30) DEFAULT NULL AFTER koha_patron_id",
            "ALTER TABLE library_membership ADD COLUMN koha_due_amount DECIMAL(10,2) DEFAULT NULL AFTER koha_no_due_status",
            "ALTER TABLE library_membership ADD COLUMN koha_active_checkouts INT DEFAULT NULL AFTER koha_due_amount",
            "ALTER TABLE library_membership ADD COLUMN koha_verified_at DATETIME DEFAULT NULL AFTER koha_active_checkouts",
            "ALTER TABLE library_membership ADD COLUMN koha_verification_json LONGTEXT DEFAULT NULL AFTER koha_verified_at",
            "ALTER TABLE library_membership ADD COLUMN koha_csv_exported_at DATETIME DEFAULT NULL AFTER koha_verification_json",
            "ALTER TABLE library_membership ADD COLUMN membership_confirmed_at DATETIME DEFAULT NULL AFTER koha_csv_exported_at",
            "ALTER TABLE library_membership ADD COLUMN receipt_mailed_at DATETIME DEFAULT NULL AFTER membership_confirmed_at",
            "ALTER TABLE library_membership ADD COLUMN submission_mailed_at DATETIME DEFAULT NULL AFTER receipt_mailed_at",
            "ALTER TABLE library_membership ADD COLUMN approval_mailed_at DATETIME DEFAULT NULL AFTER submission_mailed_at",
            "ALTER TABLE library_membership ADD COLUMN last_mail_type VARCHAR(40) DEFAULT NULL AFTER approval_mailed_at",
            "ALTER TABLE library_membership ADD COLUMN last_mail_error VARCHAR(500) DEFAULT NULL AFTER last_mail_type",
        ];

        foreach ($columns as $sql) {
            try {
                $pdo->exec($sql);
            } catch (PDOException $e) {
                // Column already exists or web DB user cannot alter; keep the page usable.
            }
        }
    }
}

if (!function_exists('membership_record_mail_delivery')) {
    /** Keep delivery state without exposing SMTP errors in the browser. */
    function membership_record_mail_delivery(PDO $pdo, $application_id, $mail_type, $sent, $error_message = '')
    {
        membership_ensure_koha_schema($pdo);

        $mail_type = substr(trim((string) $mail_type), 0, 40);
        $error_message = substr(trim(preg_replace('/\s+/', ' ', (string) $error_message)), 0, 500);
        $now = date('Y-m-d H:i:s');
        $column = $mail_type === 'submission' ? 'submission_mailed_at'
            : ($mail_type === 'approval' ? 'approval_mailed_at'
            : ($mail_type === 'receipt' ? 'receipt_mailed_at' : null));

        try {
            if ($sent && $column !== null) {
                $pdo->prepare("UPDATE library_membership SET {$column} = ?, last_mail_type = ?, last_mail_error = NULL WHERE id = ?")
                    ->execute([$now, $mail_type, (int) $application_id]);
                return;
            }

            $pdo->prepare('UPDATE library_membership SET last_mail_type = ?, last_mail_error = ? WHERE id = ?')
                ->execute([$mail_type, $error_message !== '' ? $error_message : 'Mail was not sent.', (int) $application_id]);
        } catch (PDOException $e) {
            // Installations without ALTER permission remain able to send mail.
        }
    }
}

if (!function_exists('membership_admin_auth_bootstrap')) {
    function membership_admin_auth_bootstrap()
    {
        require_once dirname(__DIR__) . '/config/session_helper.php';

        if (session_status() === PHP_SESSION_NONE) {
            mgu_require_session();
        }

        if (empty($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
            header('Location: login.php');
            exit;
        }

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }
}

if (!function_exists('membership_require_post_csrf')) {
    function membership_require_post_csrf()
    {
        $token = $_POST['csrf_token'] ?? '';
        if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
            http_response_code(403);
            exit('Invalid CSRF token.');
        }
    }
}

if (!function_exists('membership_redirect')) {
    function membership_redirect($url)
    {
        header('Location: ' . $url);
        exit;
    }
}

if (!function_exists('membership_selected_ids')) {
    function membership_selected_ids(array $source)
    {
        return array_values(array_unique(array_filter(array_map('intval', (array) ($source['selected_members'] ?? [])))));
    }
}

if (!function_exists('membership_bulk_scope')) {
    function membership_bulk_scope(array $source)
    {
        return ($source['selection_mode'] ?? '') === 'all' ? 'all' : 'selected';
    }
}

if (!function_exists('fetch_memberships_for_bulk_action')) {
    function fetch_memberships_for_bulk_action(PDO $pdo, $type, $scope, array $selected_ids, $only_without_card = false, $only_approved = false)
    {
        $normalized = normalize_membership_type($type);
        if ($normalized === '') {
            return [];
        }

        [$type_where, $params] = membership_type_where_clause($normalized);
        $where = [$type_where];

        if ($scope !== 'all') {
            if (!$selected_ids) {
                return [];
            }
            $where[] = 'id IN (' . implode(',', array_fill(0, count($selected_ids), '?')) . ')';
            $params = array_merge($params, $selected_ids);
        }

        if ($only_without_card) {
            $where[] = "(membership_card_number IS NULL OR membership_card_number = '')";
        }

        if ($only_approved) {
            $where[] = "status = 'Approved'";
            $where[] = "membership_card_number IS NOT NULL";
            $where[] = "membership_card_number <> ''";
            $where[] = "email IS NOT NULL";
            $where[] = "email <> ''";
        }

        $stmt = $pdo->prepare('SELECT * FROM library_membership WHERE ' . implode(' AND ', $where) . ' ORDER BY id ASC');
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

if (!function_exists('membership_koha_categorycode')) {
    function membership_koha_categorycode(array $member)
    {
        $category = strtolower(trim((string) ($member['category'] ?? '')));
        $type = strtolower(membership_application_type($member));

        if ($type === 'temporary') {
            return 'TMP';
        }
        if ($type === 'institutional membership') {
            return 'INST';
        }
        if ($type === 'dasp membership') {
            return 'DASP';
        }
        if (strpos($category, 'teacher') !== false || strpos($category, 'faculty') !== false) {
            return 'FAC';
        }
        if (strpos($category, 'research') !== false || strpos($category, 'ph.d') !== false || strpos($category, 'phd') !== false) {
            return 'RS';
        }
        if (strpos($category, 'graduate') !== false) {
            return 'GM';
        }
        if (strpos($category, 'non-teaching') !== false || strpos($category, 'staff') !== false) {
            return 'STAFF';
        }

        return 'ST';
    }
}

if (!function_exists('membership_koha_sex')) {
    function membership_koha_sex($gender)
    {
        $gender = strtolower(trim((string) $gender));
        if ($gender === 'male' || $gender === 'm') {
            return 'M';
        }
        if ($gender === 'female' || $gender === 'f') {
            return 'F';
        }
        return '';
    }
}

if (!function_exists('membership_split_name')) {
    function membership_split_name($name)
    {
        $name = trim(preg_replace('/\s+/', ' ', (string) $name));
        if ($name === '') {
            return ['Applicant', ''];
        }

        $parts = explode(' ', $name);
        if (count($parts) === 1) {
            return [$parts[0], ''];
        }

        $surname = array_pop($parts);
        return [$surname, implode(' ', $parts)];
    }
}

if (!function_exists('membership_koha_export_headers')) {
    function membership_koha_export_headers()
    {
        // This order matches the Koha "Download a Starter CSV" file used by
        // this library's patron importer. Keep the exact names and order so
        // either a category export or the all-memberships export can be
        // uploaded to Koha without changing its header row.
        return [
            'cardnumber',
            'surname',
            'firstname',
            'middle_name',
            'title',
            'othernames',
            'initials',
            'pronouns',
            'streetnumber',
            'streettype',
            'address',
            'address2',
            'city',
            'state',
            'zipcode',
            'country',
            'email',
            'phone',
            'mobile',
            'fax',
            'emailpro',
            'phonepro',
            'B_streetnumber',
            'B_streettype',
            'B_address',
            'B_address2',
            'B_city',
            'B_state',
            'B_zipcode',
            'B_country',
            'B_email',
            'B_phone',
            'dateofbirth',
            'branchcode',
            'categorycode',
            'dateenrolled',
            'dateexpiry',
            'password_expiration_date',
            'date_renewed',
            'gonenoaddress',
            'lost',
            'debarred',
            'debarredcomment',
            'contactname',
            'contactfirstname',
            'contacttitle',
            'borrowernotes',
            'relationship',
            'sex',
            'password',
            'secret',
            'auth_method',
            'flags',
            'userid',
            'opacnote',
            'contactnote',
            'sort1',
            'sort2',
            'altcontactfirstname',
            'altcontactsurname',
            'altcontactaddress1',
            'altcontactaddress2',
            'altcontactaddress3',
            'altcontactstate',
            'altcontactzipcode',
            'altcontactcountry',
            'altcontactphone',
            'smsalertnumber',
            'sms_provider_id',
            'privacy',
            'privacy_guarantor_fines',
            'privacy_guarantor_checkouts',
            'checkprevcheckout',
            'updated_on',
            'lastseen',
            'lang',
            'login_attempts',
            'overdrive_auth_token',
            'anonymized',
            'autorenew_checkouts',
            'primary_contact_method',
            'protected',
            'patron_attributes',
            'guarantor_relationship',
            'guarantor_id',
        ];
    }
}

if (!function_exists('membership_koha_export_row')) {
    function membership_koha_export_row(array $member)
    {
        [$surname, $firstname] = membership_split_name($member['name'] ?? '');
        $config = function_exists('koha_config') ? koha_config() : [];
        $id = (int) ($member['id'] ?? 0);
        $address = trim((string) (($member['communication_address'] ?? '') ?: ($member['permanent_address'] ?? '') ?: ($member['institutional_address'] ?? '')));
        $type = membership_member_type_label($member);
        $notes = [
            'Website membership application #' . $id,
            'Membership type: ' . $type,
            'Category: ' . (string) ($member['category'] ?? ''),
            'Qualification: ' . (string) ($member['qualification'] ?? ''),
            'Course: ' . (string) ($member['course'] ?? ''),
            'Institution: ' . (string) ($member['institution'] ?? ''),
            'Institutional address: ' . (string) ($member['institutional_address'] ?? ''),
            'Communication address: ' . (string) ($member['communication_address'] ?? ''),
            'Permanent address: ' . (string) ($member['permanent_address'] ?? ''),
            'Guardian: ' . (string) ($member['guardian'] ?? ''),
            'Guardian phone: ' . (string) ($member['guardian_phone'] ?? ''),
            'Blood group: ' . (string) ($member['blood_group'] ?? ''),
            'Purpose: ' . (string) ($member['purpose_of_membership'] ?? ''),
            'Transaction: ' . (string) ($member['transaction_id'] ?? ''),
            'Payment date: ' . (string) ($member['transaction_date'] ?? ''),
            'Application date: ' . (string) ($member['date_applied'] ?? ''),
            'Faculty status: ' . (string) ($member['faculty_status'] ?? ''),
            'Place: ' . (string) ($member['place'] ?? ''),
            'Application status: ' . (string) ($member['status'] ?? ''),
        ];
        $notes = implode('; ', array_filter($notes, static function ($note) {
            return !preg_match('/:\s*$/', $note);
        }));

        return [
            'cardnumber' => '',
            'surname' => $surname,
            'firstname' => $firstname,
            'middle_name' => '',
            'title' => '',
            'othernames' => '',
            'initials' => '',
            'pronouns' => '',
            'streetnumber' => '',
            'streettype' => '',
            'address' => $address,
            'address2' => (string) ($member['institutional_address'] ?? ''),
            'city' => '',
            'state' => '',
            'zipcode' => '',
            'country' => '',
            'email' => (string) ($member['email'] ?? ''),
            'phone' => (string) ($member['phone'] ?? ''),
            'mobile' => (string) ($member['phone'] ?? ''),
            'fax' => '',
            'emailpro' => '',
            'phonepro' => '',
            'B_streetnumber' => '',
            'B_streettype' => '',
            'B_address' => (string) ($member['permanent_address'] ?? ''),
            'B_address2' => '',
            'B_city' => '',
            'B_state' => '',
            'B_zipcode' => '',
            'B_country' => '',
            'B_email' => '',
            'B_phone' => (string) ($member['guardian_phone'] ?? ''),
            'dateofbirth' => (string) ($member['dob'] ?? ''),
            'branchcode' => (string) ($config['library_id'] ?? ''),
            'categorycode' => membership_koha_categorycode($member),
            'dateenrolled' => (string) (($member['date_applied'] ?? '') ?: date('Y-m-d')),
            'dateexpiry' => '',
            'password_expiration_date' => '',
            'date_renewed' => '',
            'gonenoaddress' => '',
            'lost' => '',
            'debarred' => '',
            'debarredcomment' => '',
            'contactname' => (string) ($member['guardian'] ?? ''),
            'contactfirstname' => '',
            'contacttitle' => '',
            'borrowernotes' => $notes,
            'relationship' => '',
            'sex' => membership_koha_sex($member['gender'] ?? ''),
            'password' => '',
            'secret' => '',
            'auth_method' => '',
            'flags' => '',
            'userid' => 'MGUAPP-' . $id,
            'opacnote' => '',
            'contactnote' => '',
            'sort1' => (string) $id,
            'sort2' => $type,
            'altcontactfirstname' => '',
            'altcontactsurname' => '',
            'altcontactaddress1' => '',
            'altcontactaddress2' => '',
            'altcontactaddress3' => '',
            'altcontactstate' => '',
            'altcontactzipcode' => '',
            'altcontactcountry' => '',
            'altcontactphone' => (string) ($member['guardian_phone'] ?? ''),
            'smsalertnumber' => (string) ($member['phone'] ?? ''),
            'sms_provider_id' => '',
            'privacy' => '',
            'privacy_guarantor_fines' => '',
            'privacy_guarantor_checkouts' => '',
            'checkprevcheckout' => '',
            'updated_on' => '',
            'lastseen' => '',
            'lang' => '',
            'login_attempts' => '',
            'overdrive_auth_token' => '',
            'anonymized' => '',
            'autorenew_checkouts' => '',
            'primary_contact_method' => 'phone',
            'protected' => '',
            'patron_attributes' => '',
            'guarantor_relationship' => '',
            'guarantor_id' => '',
        ];
    }
}

if (!function_exists('membership_csv_header_index')) {
    function membership_csv_header_index(array $headers)
    {
        $index = [];
        foreach ($headers as $position => $header) {
            $key = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header);
            $key = strtolower(trim($key));
            $key = str_replace([' ', '-', '.'], '_', $key);
            if ($key !== '') {
                $index[$key] = $position;
            }
        }
        return $index;
    }
}

if (!function_exists('membership_csv_value')) {
    function membership_csv_value(array $row, array $index, array $keys)
    {
        foreach ($keys as $key) {
            if (isset($index[$key]) && isset($row[$index[$key]])) {
                return trim((string) $row[$index[$key]]);
            }
        }
        return '';
    }
}

if (!function_exists('membership_application_id_from_import_row')) {
    function membership_application_id_from_import_row(array $row, array $index)
    {
        $id = membership_csv_value($row, $index, ['application_id', 'website_application_id', 'sort1']);
        if ($id !== '' && ctype_digit($id)) {
            return (int) $id;
        }

        $userid = membership_csv_value($row, $index, ['userid', 'user_id']);
        if (preg_match('/MGUAPP-(\d+)/i', $userid, $matches)) {
            return (int) $matches[1];
        }

        return 0;
    }
}

if (!function_exists('membership_receipt_no_for_index')) {
    function membership_receipt_no_for_index($start, $index)
    {
        $start = trim((string) $start);
        $index = (int) $index;
        if ($start === '') {
            return '';
        }

        if (preg_match('/^(.*?)(\d+)$/', $start, $matches)) {
            $prefix = $matches[1];
            $number = $matches[2];
            return $prefix . str_pad((string) ((int) $number + $index), strlen($number), '0', STR_PAD_LEFT);
        }

        return $start . '-' . ($index + 1);
    }
}

if (!function_exists('membership_borrowing_privileges')) {
    function membership_borrowing_privileges(array $member)
    {
        $type = strtolower(membership_application_type($member));
        $category = strtolower(trim((string) ($member['category'] ?? '')));

        if ($type === 'temporary') {
            return 'Temporary membership: reading/reference access only; book lending is not available.';
        }
        if (strpos($category, 'institution') !== false) {
            return 'Institutional membership: up to 10 books, subject to library rules.';
        }
        if (strpos($category, 'teacher') !== false || strpos($category, 'faculty') !== false || strpos($category, 'research') !== false || strpos($category, 'ph.d') !== false || strpos($category, 'phd') !== false) {
            return 'Borrowing privilege: up to 6 books, subject to library rules.';
        }

        return 'Borrowing privilege: up to 4 books, subject to library rules.';
    }
}

if (!function_exists('membership_koha_status_label')) {
    function membership_koha_status_label($status)
    {
        $status = strtolower(trim((string) $status));
        if ($status === 'clear') {
            return 'No dues in Koha';
        }
        if ($status === 'not_clear') {
            return 'Dues pending in Koha';
        }
        if ($status === 'not_found') {
            return 'Koha patron not found';
        }
        if ($status === 'error') {
            return 'Koha verification failed';
        }
        return 'Not verified';
    }
}

if (!function_exists('membership_koha_status_class')) {
    function membership_koha_status_class($status)
    {
        $status = strtolower(trim((string) $status));
        if ($status === 'clear') {
            return 'success';
        }
        if ($status === 'not_clear') {
            return 'warning';
        }
        if ($status === 'not_found' || $status === 'error') {
            return 'danger';
        }
        return 'secondary';
    }
}

if (!function_exists('membership_verify_koha_no_due')) {
    function membership_verify_koha_no_due(PDO $pdo, $application_id, $cardnumber)
    {
        membership_ensure_koha_schema($pdo);

        $cardnumber = substr(trim((string) $cardnumber), 0, 80);
        $now = date('Y-m-d H:i:s');

        if ($cardnumber === '') {
            return ['status' => 'error', 'message' => 'Enter a Koha card number before verification.'];
        }

        if (!koha_is_configured()) {
            return ['status' => 'error', 'message' => 'Koha API is not configured yet.'];
        }

        try {
            $summary = koha_no_due_summary_by_cardnumber($cardnumber);
            if (!empty($summary['not_found'])) {
                $payload = [
                    'status' => 'not_found',
                    'message' => 'No Koha patron found for card number ' . $cardnumber,
                    'cardnumber' => $cardnumber,
                    'verified_at' => $now,
                ];
                $pdo->prepare('UPDATE library_membership SET koha_cardnumber = ?, koha_patron_id = NULL, koha_no_due_status = ?, koha_due_amount = NULL, koha_active_checkouts = NULL, koha_verified_at = ?, koha_verification_json = ? WHERE id = ?')
                    ->execute([$cardnumber, 'not_found', $now, json_encode($payload), (int) $application_id]);
                return $payload;
            }

            $patron = $summary['patron'] ?? [];
            $checkouts = $summary['checkouts'] ?? [];
            $balance = (float) ($summary['balance'] ?? 0);
            $checkout_count = count($checkouts);
            $status = !empty($summary['eligible']) ? 'clear' : 'not_clear';
            $payload = [
                'status' => $status,
                'message' => $status === 'clear' ? 'No active Koha checkouts or outstanding dues found.' : 'Koha shows pending checkouts or outstanding dues.',
                'cardnumber' => $cardnumber,
                'patron_id' => (int) ($patron['patron_id'] ?? 0),
                'patron_name' => trim((string) (($patron['firstname'] ?? '') . ' ' . ($patron['surname'] ?? ''))),
                'checkouts_count' => $checkout_count,
                'due_amount' => $balance,
                'verified_at' => $now,
                'checkouts' => array_map(function ($checkout) {
                    return [
                        'title' => koha_checkout_title($checkout),
                        'due_date' => (string) ($checkout['due_date'] ?? ''),
                        'item_id' => (string) ($checkout['item_id'] ?? ''),
                    ];
                }, $checkouts),
            ];

            $pdo->prepare('UPDATE library_membership SET koha_cardnumber = ?, koha_patron_id = ?, koha_no_due_status = ?, koha_due_amount = ?, koha_active_checkouts = ?, koha_verified_at = ?, koha_verification_json = ? WHERE id = ?')
                ->execute([
                    $cardnumber,
                    $payload['patron_id'] ?: null,
                    $status,
                    number_format($balance, 2, '.', ''),
                    $checkout_count,
                    $now,
                    json_encode($payload),
                    (int) $application_id,
                ]);

            return $payload;
        } catch (Throwable $e) {
            $payload = [
                'status' => 'error',
                'message' => 'Unable to verify with Koha: ' . $e->getMessage(),
                'cardnumber' => $cardnumber,
                'verified_at' => $now,
            ];
            $pdo->prepare('UPDATE library_membership SET koha_cardnumber = ?, koha_no_due_status = ?, koha_verified_at = ?, koha_verification_json = ? WHERE id = ?')
                ->execute([$cardnumber, 'error', $now, json_encode($payload), (int) $application_id]);
            return $payload;
        }
    }
}

if (!function_exists('membership_koha_payload')) {
    function membership_koha_payload(array $member)
    {
        $json = trim((string) ($member['koha_verification_json'] ?? ''));
        if ($json === '') {
            return [];
        }
        $payload = json_decode($json, true);
        return is_array($payload) ? $payload : [];
    }
}

if (!function_exists('send_membership_status_email')) {
    function send_membership_submission_email($to, $name, $type, $application_id, &$error_message = null)
    {
        if (empty($to) || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $error_message = 'Invalid recipient email address.';
            return false;
        }

        $member_name = trim((string) $name) ?: 'Applicant';
        $membership_type = membership_type_label($type);
        $application_id = (int) $application_id;
        $subject = 'MGU Library Membership Application Received';
        $plain_body = "Hello {$member_name},\n\n"
            . "Your {$membership_type} application has been received by Mahatma Gandhi University Library.\n"
            . "Application ID: {$application_id}\n"
            . "Its current status is Pending review. We will contact you if any further information is required.\n\n"
            . "MGU Library";
        $html_body = '<p>Hello ' . htmlspecialchars($member_name, ENT_QUOTES, 'UTF-8') . ',</p>'
            . '<p>Your <strong>' . htmlspecialchars($membership_type, ENT_QUOTES, 'UTF-8') . '</strong> application has been received by Mahatma Gandhi University Library.</p>'
            . '<p><strong>Application ID:</strong> ' . (int) $application_id . '<br>'
            . 'Its current status is <strong>Pending review</strong>. We will contact you if any further information is required.</p>'
            . '<p>MGU Library</p>';
        $error_message = '';
        return send_site_mail($to, $subject, $html_body, $plain_body, $error_message);
    }

    function send_membership_status_email($to, $name, $status, $type, $application_id, $card_number = '', &$error_message = null)
    {
        if (empty($to) || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $error_message = 'Invalid recipient email address.';
            return false;
        }

        $member_name = trim((string) $name) ?: 'Applicant';
        $membership_type = membership_type_label($type);
        $application_id = (int) $application_id;
        $card_number = trim((string) $card_number);

        $subject = $status === 'Approved'
            ? 'MGU Library Membership Application Approved'
            : 'MGU Library Membership Application Update';

        if ($status === 'Approved') {
            $title_line = 'Your membership application has been approved.';
            $details_line = $card_number !== ''
                ? 'Your library card number is ' . $card_number . '. Please keep this number for library membership services.'
                : 'Please visit the library with your ID proof and payment receipt to complete the remaining formalities.';
        } elseif ($status === 'Closed') {
            $title_line = 'Your membership application has been closed.';
            $details_line = 'If you still need membership services, please contact the library for guidance or submit a new application.';
        } else {
            $title_line = 'We are unable to approve your membership application at this time.';
            $details_line = 'If you believe this was a mistake or you want to reapply, please contact the library for guidance.';
        }

        $plain_body = "Hello {$member_name},\n\n"
            . "This mail is shared from Mahatma Gandhi University Library.\n\n"
            . "{$title_line}\n"
            . "Application ID: {$application_id}\n"
            . "Membership Type: {$membership_type}\n"
            . ($card_number !== '' ? "Library Card Number: {$card_number}\n" : '')
            . "\n"
            . "{$details_line}\n\n"
            . "Mahatma Gandhi University Library";

        $html_body = 'Hello ' . htmlspecialchars($member_name, ENT_QUOTES, 'UTF-8') . ',<br><br>'
            . "This mail is shared from <strong>Mahatma Gandhi University Library</strong>.<br><br>"
            . "{$title_line}<br>"
            . "<strong>Application ID:</strong> {$application_id}<br>"
            . '<strong>Membership Type:</strong> ' . htmlspecialchars($membership_type, ENT_QUOTES, 'UTF-8') . '<br>'
            . ($card_number !== '' ? "<strong>Library Card Number:</strong> " . htmlspecialchars($card_number, ENT_QUOTES, 'UTF-8') . "<br>" : '')
            . "<br>"
            . htmlspecialchars($details_line, ENT_QUOTES, 'UTF-8') . "<br><br>"
            . "Mahatma Gandhi University Library";

        $error_message = '';
        return send_site_mail($to, $subject, $html_body, $plain_body, $error_message);
    }
}

if (!function_exists('send_membership_message_email')) {
    function send_membership_message_email($to, $name, $type, $subject, $message, $sender_name = 'MGU Library Admin', &$error_message = null)
    {
        if (empty($to) || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $error_message = 'Invalid recipient email address.';
            return false;
        }

        $member_name = $name ?: 'Member';
        $membership_type = membership_type_label($type);
        $safe_subject = trim((string) $subject) !== '' ? trim((string) $subject) : 'MGU Library Membership Enquiry';
        $message = trim((string) $message);

        $plain_body = "Hello {$member_name},\n\n"
            . "This mail is shared from Mahatma Gandhi University Library regarding your {$membership_type} membership record.\n\n"
            . "{$message}\n\n"
            . "Mahatma Gandhi University Library";

        $html_body = "Hello {$member_name},<br><br>"
            . "This mail is shared from <strong>Mahatma Gandhi University Library</strong> regarding your <strong>" . htmlspecialchars($membership_type, ENT_QUOTES, 'UTF-8') . "</strong> membership record.<br><br>"
            . nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8'))
            . "<br><br>Mahatma Gandhi University Library";

        $error_message = '';
        return send_site_mail($to, $safe_subject, $html_body, $plain_body, $error_message);
    }
}

if (!function_exists('membership_receipt_defaults')) {
    function membership_receipt_defaults(array $member)
    {
        $membership_type = membership_member_type_label($member);
        $today = date('Y-m-d');

        return [
            'book_no' => '',
            'receipt_no' => '',
            'office_of' => 'Mahatma Gandhi University Library',
            'station' => 'Athirampuzha',
            'receipt_date' => $today,
            'received_from' => (string) ($member['name'] ?? ''),
            'amount' => '',
            'on_account_of' => trim('Library ' . $membership_type . ' Membership Fee'),
            'cash_book_page_no' => '',
            'item_no' => '',
            'receipt_on' => $today,
            'cashier_or_accountant' => '',
            'head_of_office' => 'Head of Office',
        ];
    }
}

if (!function_exists('membership_receipt_normalize')) {
    function membership_receipt_normalize(array $source, array $member)
    {
        $defaults = membership_receipt_defaults($member);
        $receipt = [];

        foreach ($defaults as $key => $default) {
            $receipt[$key] = trim((string) ($source[$key] ?? $default));
        }

        if ($receipt['receipt_date'] === '') {
            $receipt['receipt_date'] = $defaults['receipt_date'];
        }

        if ($receipt['receipt_on'] === '') {
            $receipt['receipt_on'] = $receipt['receipt_date'];
        }

        $amount = preg_replace('/[^0-9.]/', '', $receipt['amount']);
        $receipt['amount'] = $amount === '' ? '' : number_format((float) $amount, 2, '.', '');
        $receipt['amount_words'] = $receipt['amount'] === '' ? '' : membership_amount_to_words((float) $receipt['amount']);

        return $receipt;
    }
}

if (!function_exists('membership_receipt_required_errors')) {
    function membership_receipt_required_errors(array $receipt)
    {
        $required_map = [
            'receipt_no' => 'Receipt number',
            'office_of' => 'Office of',
            'station' => 'Station',
            'receipt_date' => 'Date',
            'received_from' => 'Received from',
            'amount' => 'Amount',
            'on_account_of' => 'On account of',
            'receipt_on' => 'Receipt on date',
        ];

        $errors = [];
        foreach ($required_map as $key => $label) {
            if (trim((string) ($receipt[$key] ?? '')) === '') {
                $errors[] = $label;
            }
        }

        return $errors;
    }
}

if (!function_exists('membership_amount_to_words')) {
    function membership_amount_to_words($amount)
    {
        $amount = round((float) $amount, 2);
        $rupees = (int) floor($amount);
        $paise = (int) round(($amount - $rupees) * 100);

        $words = membership_number_to_words($rupees) . ' rupees';
        if ($paise > 0) {
            $words .= ' and ' . membership_number_to_words($paise) . ' paise';
        }

        return ucfirst($words) . ' only';
    }
}

if (!function_exists('membership_number_to_words')) {
    function membership_number_to_words($number)
    {
        $number = (int) $number;
        if ($number === 0) {
            return 'zero';
        }

        $ones = [
            '', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine',
            'ten', 'eleven', 'twelve', 'thirteen', 'fourteen', 'fifteen', 'sixteen',
            'seventeen', 'eighteen', 'nineteen',
        ];
        $tens = ['', '', 'twenty', 'thirty', 'forty', 'fifty', 'sixty', 'seventy', 'eighty', 'ninety'];

        $parts = [];
        $groups = [
            10000000 => 'crore',
            100000 => 'lakh',
            1000 => 'thousand',
            100 => 'hundred',
        ];

        foreach ($groups as $value => $label) {
            if ($number >= $value) {
                $count = (int) floor($number / $value);
                $number %= $value;
                if ($value === 100) {
                    $parts[] = membership_number_to_words($count) . ' ' . $label;
                } else {
                    $parts[] = membership_number_to_words($count) . ' ' . $label;
                }
            }
        }

        if ($number > 0) {
            if ($number < 20) {
                $parts[] = $ones[$number];
            } else {
                $parts[] = $tens[(int) floor($number / 10)] . (($number % 10) ? ' ' . $ones[$number % 10] : '');
            }
        }

        return trim(implode(' ', $parts));
    }
}

if (!function_exists('membership_receipt_filename')) {
    function membership_receipt_filename(array $receipt, array $member)
    {
        $member_name = preg_replace('/[^A-Za-z0-9]+/', '-', strtolower((string) ($member['name'] ?? 'member')));
        $member_name = trim($member_name, '-');
        if ($member_name === '') {
            $member_name = 'member';
        }

        $receipt_no = preg_replace('/[^A-Za-z0-9-]+/', '-', (string) ($receipt['receipt_no'] ?? 'receipt'));
        $receipt_no = trim($receipt_no, '-');
        if ($receipt_no === '') {
            $receipt_no = 'receipt';
        }

        return 'membership-receipt-' . $member_name . '-' . $receipt_no . '.pdf';
    }
}

if (!function_exists('membership_pdf_text')) {
    function membership_pdf_text($text)
    {
        $text = str_replace(["\r\n", "\r", "\n"], ' ', (string) $text);
        $encoded = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
        if ($encoded === false) {
            $encoded = $text;
        }
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $encoded);
    }
}

if (!function_exists('membership_pdf_multiline')) {
    function membership_pdf_multiline($text, $line_length = 64)
    {
        $text = trim((string) $text);
        if ($text === '') {
            return [''];
        }

        $wrapped = wordwrap($text, $line_length, "\n", true);
        return explode("\n", $wrapped);
    }
}

if (!function_exists('generate_membership_receipt_pdf')) {
    function generate_membership_receipt_pdf(array $receipt, array $member)
    {
        $page_width = 612;
        $page_height = 360;
        $content = [];

        $content[] = '0.7 w';

        $draw_text = static function (&$buffer, $x, $top, $text, $font = 'F1', $size = 12) use ($page_height) {
            $y = $page_height - $top;
            $buffer[] = sprintf('BT /%s %s Tf 1 0 0 1 %.2f %.2f Tm (%s) Tj ET', $font, $size, $x, $y, membership_pdf_text($text));
        };

        $draw_line = static function (&$buffer, $x1, $top1, $x2, $top2) use ($page_height) {
            $y1 = $page_height - $top1;
            $y2 = $page_height - $top2;
            $buffer[] = sprintf('%.2f %.2f m %.2f %.2f l S', $x1, $y1, $x2, $y2);
        };

        $draw_rect = static function (&$buffer, $x, $top, $width, $height) use ($page_height) {
            $y = $page_height - ($top + $height);
            $buffer[] = sprintf('%.2f %.2f %.2f %.2f re S', $x, $y, $width, $height);
        };

        $draw_centered = static function (&$buffer, $left, $right, $top, $text, $font = 'F1', $size = 12) use ($draw_text) {
            $approx_width = strlen((string) $text) * ($size * 0.45);
            $x = max($left, (($left + $right) / 2) - ($approx_width / 2));
            $draw_text($buffer, $x, $top, $text, $font, $size);
        };

        $draw_field = static function (&$buffer, $label, $label_x, $top, $line_start, $line_end, $value, $value_font = 'F1', $value_size = 11) use ($draw_text, $draw_line) {
            $draw_text($buffer, $label_x, $top, $label, 'F1', 9.5);
            $draw_line($buffer, $line_start, $top + 4, $line_end, $top + 4);
            if (trim((string) $value) !== '') {
                $draw_text($buffer, $line_start + 4, $top, $value, $value_font, $value_size);
            }
        };

        $outer_left = 18;
        $outer_top = 14;
        $outer_width = 576;
        $outer_height = 332;
        $inner_left = $outer_left + 14;
        $inner_right = $outer_left + $outer_width - 14;

        $draw_rect($content, $outer_left, $outer_top, $outer_width, $outer_height);
        $draw_rect($content, 160, 72, 292, 18);

        $draw_centered($content, $inner_left, $inner_right, 36, 'MAHATMA GANDHI UNIVERSITY', 'F2', 18);
        $draw_centered($content, $inner_left, $inner_right, 54, 'FORM 5', 'F2', 12);
        $draw_centered($content, $inner_left, $inner_right, 67, 'Form T.R. 5', 'F1', 9);
        $draw_centered($content, $inner_left, $inner_right, 79, '[See Rule 90(a)]', 'F1', 8.5);
        $draw_centered($content, 160, 452, 85, 'ACKNOWLEDGEMENT FOR RECEIPT OF MONEY', 'F2', 10.5);

        $left_x = 34;
        $right_x = 326;
        $row_top = 114;
        $row_gap = 24;

        $draw_field($content, 'Book No.', $left_x, $row_top, 82, 254, $receipt['book_no'] ?? '', 'F1', 9.5);
        $draw_field($content, 'Office of', $right_x, $row_top, 384, 578, $receipt['office_of'] ?? '', 'F1', 9);

        $row_top += $row_gap;
        $draw_field($content, 'Receipt No.', $left_x, $row_top, 95, 254, $receipt['receipt_no'] ?? '', 'F2', 10);
        $draw_field($content, 'Station', $right_x, $row_top, 374, 578, $receipt['station'] ?? '', 'F1', 9);

        $row_top += $row_gap;
        $draw_field($content, 'Date', $right_x, $row_top, 355, 578, $receipt['receipt_date'] ?? '', 'F1', 9);

        $row_top += 32;
        $draw_field($content, 'Received from', $left_x, $row_top, 118, 478, $receipt['received_from'] ?? '', 'F1', 9.5);
        $draw_text($content, 490, $row_top, 'Rs.', 'F2', 10.5);
        $draw_line($content, 512, $row_top + 4, 578, $row_top + 4);
        $draw_text($content, 516, $row_top, $receipt['amount'] ?? '', 'F2', 10);

        $row_top += 26;
        $amount_lines = membership_pdf_multiline($receipt['amount_words'] ?? '', 62);
        $draw_text($content, $left_x, $row_top, '(Rupees', 'F1', 9.5);
        foreach ($amount_lines as $index => $line) {
            $line_top = $row_top + ($index * 14);
            $draw_line($content, 92, $line_top + 4, 545, $line_top + 4);
            $draw_text($content, 96, $line_top, $line, 'F1', 8.8);
        }
        $closing_top = $row_top + ((count($amount_lines) - 1) * 14);
        $draw_text($content, 549, $closing_top, ') only', 'F1', 9.5);

        $row_top += (count($amount_lines) * 14) + 18;
        $account_lines = membership_pdf_multiline($receipt['on_account_of'] ?? '', 66);
        $draw_text($content, $left_x, $row_top, 'on account of', 'F1', 9.5);
        foreach ($account_lines as $index => $line) {
            $line_top = $row_top + ($index * 14);
            $draw_line($content, 118, $line_top + 4, 578, $line_top + 4);
            $draw_text($content, 122, $line_top, $line, 'F1', 8.8);
        }

        $row_top += (count($account_lines) * 14) + 18;
        $draw_field($content, 'and credited to cash book page No.', $left_x, $row_top, 218, 370, $receipt['cash_book_page_no'] ?? '', 'F1', 8.8);
        $draw_field($content, 'Item No.', 384, $row_top, 438, 578, $receipt['item_no'] ?? '', 'F1', 8.8);

        $row_top += 24;
        $draw_field($content, 'on', $left_x, $row_top, 58, 240, $receipt['receipt_on'] ?? '', 'F1', 8.8);

        $sign_top = 296;
        $draw_line($content, 42, $sign_top, 220, $sign_top);
        $draw_line($content, 392, $sign_top, 570, $sign_top);
        $draw_text($content, 46, $sign_top - 14, $receipt['cashier_or_accountant'] ?? '', 'F1', 8.8);
        $draw_text($content, 396, $sign_top - 14, $receipt['head_of_office'] ?? '', 'F1', 8.8);
        $draw_centered($content, 38, 224, $sign_top + 16, 'Cashier or Accountant', 'F1', 9.5);
        $draw_centered($content, 388, 574, $sign_top + 16, 'Head of Office', 'F1', 9.5);

        $stream = implode("\n", $content) . "\n";

        $objects = [];
        $objects[] = "<< /Type /Catalog /Pages 2 0 R >>";
        $objects[] = "<< /Type /Pages /Count 1 /Kids [3 0 R] >>";
        $objects[] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 " . $page_width . " " . $page_height . "] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>";
        $objects[] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>";
        $objects[] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>";
        $objects[] = "<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "endstream";

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1) . " 0 obj\n" . $object . "\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF";
        return $pdf;
    }
}

if (!function_exists('send_membership_receipt_email')) {
    function send_membership_receipt_email($to, $name, array $receipt, array $member, &$error_message = null)
    {
        if (empty($to) || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $error_message = 'Invalid recipient email address.';
            return false;
        }

        $member_name = $name ?: 'Member';
        $subject = 'Mahatma Gandhi University Library Fee Receipt';
        $pdf_string = generate_membership_receipt_pdf($receipt, $member);
        $filename = membership_receipt_filename($receipt, $member);

        $plain_body = "Hello {$member_name},\n\n"
            . "This mail is shared from Mahatma Gandhi University Library.\n\n"
            . "Your fee receipt is attached as a PDF.\n"
            . "Receipt No: " . ($receipt['receipt_no'] ?? '') . "\n"
            . "Amount: Rs. " . ($receipt['amount'] ?? '') . "\n\n"
            . "Mahatma Gandhi University Library";

        $html_body = "Hello {$member_name},<br><br>"
            . "This mail is shared from <strong>Mahatma Gandhi University Library</strong>.<br><br>"
            . "Your fee receipt is attached as a PDF.<br>"
            . "<strong>Receipt No:</strong> " . htmlspecialchars((string) ($receipt['receipt_no'] ?? ''), ENT_QUOTES, 'UTF-8') . "<br>"
            . "<strong>Amount:</strong> Rs. " . htmlspecialchars((string) ($receipt['amount'] ?? ''), ENT_QUOTES, 'UTF-8') . "<br><br>"
            . "Mahatma Gandhi University Library";

        $error_message = '';
        return send_site_mail(
            $to,
            $subject,
            $html_body,
            $plain_body,
            $error_message,
            null,
            '',
            [[
                'string' => $pdf_string,
                'filename' => $filename,
                'mime' => 'application/pdf',
            ]]
        );
    }
}

if (!function_exists('fetch_membership_counts')) {
    function fetch_membership_counts(PDO $pdo)
    {
        $counts = array_fill_keys(membership_types(), 0) + [
            'Pending' => 0,
            'Approved' => 0,
        ];

        $type_stmt = $pdo->query("SELECT membership_type, category, COUNT(*) AS total FROM library_membership GROUP BY membership_type, category");
        foreach ($type_stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $type = membership_application_type($row);
            if ($type !== '') {
                $counts[$type] = (int) ($row['total'] ?? 0);
            }
        }

        $status_stmt = $pdo->query("SELECT status, COUNT(*) AS total FROM library_membership GROUP BY status");
        foreach ($status_stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $status = ucfirst(strtolower(trim((string) ($row['status'] ?? ''))));
            if (array_key_exists($status, $counts)) {
                $counts[$status] = (int) ($row['total'] ?? 0);
            }
        }

        return $counts;
    }
}

if (!function_exists('fetch_memberships_by_type')) {
    function fetch_memberships_by_type(PDO $pdo, $type)
    {
        $normalized = normalize_membership_type($type);
        if ($normalized === '') {
            return [];
        }

        [$where, $params] = membership_type_where_clause($normalized);
        $stmt = $pdo->prepare('SELECT * FROM library_membership WHERE ' . $where . ' ORDER BY id DESC');
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

if (!function_exists('fetch_membership_by_id')) {
    function fetch_membership_by_id(PDO $pdo, $id)
    {
        $stmt = $pdo->prepare('SELECT * FROM library_membership WHERE id = ?');
        $stmt->execute([(int) $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}

if (!function_exists('resolve_membership_message_recipients')) {
    function resolve_membership_message_recipients(PDO $pdo, $type, $selection_mode, array $selected_ids)
    {
        $normalized = normalize_membership_type($type);
        if ($normalized === '') {
            return [];
        }

        if ($selection_mode === 'all') {
            [$where, $params] = membership_type_where_clause($normalized);
            $stmt = $pdo->prepare("SELECT id, name, email, membership_type, category FROM library_membership WHERE {$where} AND email <> '' ORDER BY id DESC");
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        $selected_ids = array_values(array_unique(array_filter(array_map('intval', $selected_ids))));
        if (!$selected_ids) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($selected_ids), '?'));
        [$where, $params] = membership_type_where_clause($normalized);
        $params = array_merge($params, $selected_ids);
        $stmt = $pdo->prepare("SELECT id, name, email, membership_type, category FROM library_membership WHERE {$where} AND id IN ({$placeholders}) AND email <> '' ORDER BY id DESC");
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

if (!function_exists('membership_member_detail_payload')) {
    function membership_member_detail_payload(array $member)
    {
        $id = (int) ($member['id'] ?? 0);
        $status = ucfirst(strtolower((string) ($member['status'] ?? 'Pending')));

        return [
            'id' => $id,
            'name' => (string) ($member['name'] ?? ''),
            'status' => $status,
            'status_class' => membership_status_badge_class($status),
            'fields' => [
                ['label' => 'Membership Type', 'value' => (string) ($member['membership_type'] ?? '')],
                ['label' => 'Category', 'value' => (string) ($member['category'] ?? '')],
                ['label' => 'Name', 'value' => (string) ($member['name'] ?? '')],
                ['label' => 'DOB', 'value' => (string) ($member['dob'] ?? '')],
                ['label' => 'Gender', 'value' => (string) ($member['gender'] ?? '')],
                ['label' => 'Qualification', 'value' => (string) ($member['qualification'] ?? '')],
                ['label' => 'Course', 'value' => (string) ($member['course'] ?? '')],
                ['label' => 'Institution', 'value' => (string) ($member['institution'] ?? '')],
                ['label' => 'Institutional Address', 'value' => (string) ($member['institutional_address'] ?? '')],
                ['label' => 'Communication Address', 'value' => (string) ($member['communication_address'] ?? '')],
                ['label' => 'Permanent Address', 'value' => (string) ($member['permanent_address'] ?? '')],
                ['label' => 'Purpose of Membership', 'value' => (string) ($member['purpose_of_membership'] ?? '')],
                ['label' => 'Phone', 'value' => (string) ($member['phone'] ?? '')],
                ['label' => 'Email', 'value' => (string) ($member['email'] ?? '')],
                ['label' => 'Guardian', 'value' => (string) ($member['guardian'] ?? '')],
                ['label' => 'Blood Group', 'value' => (string) ($member['blood_group'] ?? '')],
                ['label' => 'Transaction ID', 'value' => (string) ($member['transaction_id'] ?? '')],
                ['label' => 'Membership Card Number', 'value' => (string) ($member['membership_card_number'] ?? '')],
                ['label' => 'Koha Card Number', 'value' => (string) ($member['koha_cardnumber'] ?? '')],
                ['label' => 'Koha CSV Exported At', 'value' => (string) ($member['koha_csv_exported_at'] ?? '')],
                ['label' => 'Membership Confirmed At', 'value' => (string) ($member['membership_confirmed_at'] ?? '')],
                ['label' => 'Receipt Mailed At', 'value' => (string) ($member['receipt_mailed_at'] ?? '')],
                ['label' => 'Place', 'value' => (string) ($member['place'] ?? '')],
                ['label' => 'Date Applied', 'value' => (string) ($member['date_applied'] ?? '')],
                ['label' => 'Created At', 'value' => (string) ($member['created_at'] ?? '')],
            ],
            'photo' => (string) ($member['photo'] ?? ''),
            'signature' => (string) ($member['signature'] ?? ''),
            'recommendation' => (string) ($member['recommendation'] ?? ''),
            'edit_url' => 'edit_membership.php?id=' . $id,
        ];
    }
}
