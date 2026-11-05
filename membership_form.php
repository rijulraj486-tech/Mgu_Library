<?php
$body_class = 'page-membership page-membership-form';
// Membership form behavior changes frequently; prevent stale cached JavaScript/form markup.
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
include 'header.php';
require_once __DIR__ . '/admin/membership_admin_helper.php';
require_once __DIR__ . '/config/security.php';
require_once __DIR__ . '/config/upload_helper.php';
membership_ensure_membership_type_schema($pdo);

/* ===== VARIABLES ===== */

$message="";
$show_success_popup = false;
$success_popup_title = "";
$success_popup_message = "";
$submitted_application_id = ctype_digit((string) ($_GET['application_id'] ?? '')) ? (int) $_GET['application_id'] : 0;

// Show success message from URL parameter if exists
if (isset($_GET['success'])) {
    $show_success_popup = true;

    if ($_GET['success'] == 'temp') {
        $success_popup_title = "Application Submitted Successfully!";
        $success_popup_message = "Your temporary membership application has been submitted successfully to the Mahatma Gandhi University Library. Your application will be reviewed by the library authorities.";
    } else {
        $success_popup_title = "Application Submitted Successfully!";
        $success_popup_message = "Your permanent membership application has been submitted successfully.";
    }

    if ($submitted_application_id > 0) {
        $success_popup_message .= " Your application ID is #" . $submitted_application_id . ". Keep it to check your status.";
    }
}

$nameErr=$dobErr=$phoneErr=$emailErr=$categoryErr=$transactionErr="";
$genderErr=$courseErr=$institutionErr=$addressErr=$purposeErr=$membershipTypeErr=$departmentErr="";
$photoErr=$signatureErr=$duplicateErr=$documentErr=$guardianPhoneErr=$declarationErr="";
$formValidationErr = "";
$membership_type = "";
$allowed_membership_types = [
    'Temporary',
    'Student Membership',
    'Faculty Membership',
    'Research Scholar Membership',
    'Non-Teaching Staff Membership',
    'Graduate Membership',
    'DASP Membership',
    'Institutional Membership',
];
$country_dial_codes = [
    '+91' => '+91 — India', '+1' => '+1 — United States / Canada', '+44' => '+44 — United Kingdom',
    '+61' => '+61 — Australia', '+971' => '+971 — United Arab Emirates', '+966' => '+966 — Saudi Arabia',
    '+974' => '+974 — Qatar', '+968' => '+968 — Oman', '+973' => '+973 — Bahrain', '+965' => '+965 — Kuwait',
    '+880' => '+880 — Bangladesh', '+94' => '+94 — Sri Lanka', '+977' => '+977 — Nepal', '+92' => '+92 — Pakistan',
    '+93' => '+93 — Afghanistan', '+86' => '+86 — China', '+81' => '+81 — Japan', '+82' => '+82 — South Korea',
    '+65' => '+65 — Singapore', '+60' => '+60 — Malaysia', '+66' => '+66 — Thailand', '+62' => '+62 — Indonesia',
    '+49' => '+49 — Germany', '+33' => '+33 — France', '+39' => '+39 — Italy', '+34' => '+34 — Spain',
    '+31' => '+31 — Netherlands', '+41' => '+41 — Switzerland', '+46' => '+46 — Sweden', '+47' => '+47 — Norway',
    '+45' => '+45 — Denmark', '+353' => '+353 — Ireland', '+7' => '+7 — Russia / Kazakhstan', '+55' => '+55 — Brazil',
    '+52' => '+52 — Mexico', '+27' => '+27 — South Africa', '+234' => '+234 — Nigeria', '+254' => '+254 — Kenya',
    '+64' => '+64 — New Zealand'
];

// Membership detail modals link here with the matching type selected.
// Keep this allow-list so arbitrary query-string values cannot alter the form.
$requested_membership_type = trim((string) ($_GET['type'] ?? ''));
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && in_array($requested_membership_type, $allowed_membership_types, true)) {
    $membership_type = $requested_membership_type;
}

/* ===== FORM SUBMIT ===== */

if($_SERVER["REQUEST_METHOD"]=="POST"){
    mgu_require_form_csrf();
    $membership_type = trim($_POST['membership_type'] ?? "");
    $date_applied = date('Y-m-d');

    if ($membership_type === "Temporary") {
        $upper = static function (string $value): string {
            $value = trim($value);
            return function_exists('mb_strtoupper') ? mb_strtoupper($value, 'UTF-8') : strtoupper($value);
        };
        $name = $upper((string) ($_POST['temp_name'] ?? ""));
        $dob_input = trim($_POST['temp_dob'] ?? "");
        $dob = null;
        $category = trim($_POST['temp_category'] ?? "");
        $gender = trim($_POST['temp_gender'] ?? "");
        $course = $upper((string) ($_POST['temp_course'] ?? ""));
        $institution = $upper((string) ($_POST['temp_institution'] ?? ""));
        $temp_country_code = trim($_POST['temp_country_code'] ?? "+91");
        $phone_local = preg_replace('/\D+/', '', (string) ($_POST['temp_phone'] ?? ""));
        $phone = $temp_country_code . $phone_local;
        $email = trim($_POST['temp_email'] ?? "");
        $permanent_address = $upper((string) ($_POST['temp_address'] ?? ""));
        $purpose_of_membership = trim($_POST['temp_purpose'] ?? "");
        $transaction_id = trim($_POST['temp_transaction_id'] ?? "");

        if (empty($name)) { $nameErr = "Name is required"; }
        elseif (!preg_match("/^[\\p{L}][\\p{L} .'-]{1,149}$/u", $name)) { $nameErr = "Enter a valid name using letters and name characters only"; }
        if (empty($dob_input)) {
            $dobErr = "Date of birth is required";
        } else {
            $dob_date = DateTime::createFromFormat('Y-m-d', $dob_input);
            if (!$dob_date || $dob_date->format('Y-m-d') !== $dob_input) {
                $dobErr = "Enter a valid date of birth";
            } elseif ($dob_date > new DateTime('today')) {
                $dobErr = "Date of birth cannot be in the future";
            } else {
                $dob = $dob_date->format('Y-m-d');
            }
        }
        if (!in_array($category, ['Student', 'Research Scholar', 'Teacher', 'Others'], true)) { $categoryErr = "Please select a category"; }
        if (!in_array($gender, ['Male', 'Female', 'Other'], true)) { $genderErr = "Please select a gender"; }
        if (empty($course)) { $courseErr = "Course is required"; }
        if (empty($institution)) { $institutionErr = "Institution is required"; }
        if (!preg_match('/^\+[1-9][0-9]{0,3}$/', $temp_country_code)) {
            $phoneErr = "Select a valid country code";
        } elseif (empty($phone_local)) {
            $phoneErr = "Phone number required";
        } elseif ($temp_country_code === '+91' && !preg_match('/^[6-9][0-9]{9}$/', $phone_local)) {
            $phoneErr = "Please enter a valid 10-digit Indian mobile number";
        } elseif ($temp_country_code !== '+91' && !preg_match('/^[0-9]{6,15}$/', $phone_local)) {
            $phoneErr = "Phone number must contain 6 to 15 digits";
        }
        if (empty($email)) {
            $emailErr = "Email is required";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $emailErr = "Please enter a valid email address";
        }
        if (empty($permanent_address)) { $addressErr = "Residential address is required"; }
        elseif ((function_exists('mb_strlen') ? mb_strlen($permanent_address, 'UTF-8') : strlen($permanent_address)) < 10) { $addressErr = "Residential address must be at least 10 characters"; }
        if (empty($purpose_of_membership)) { $purposeErr = "Purpose of membership is required"; }
        if (empty($transaction_id)) { $transactionErr = "Transaction ID is required"; }
        elseif (!preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{5,99}$/', $transaction_id)) { $transactionErr = "Enter a valid transaction ID (6–100 letters, numbers, . _ or -)"; }
        if (!isset($_POST['declaration'])) { $declarationErr = "You must accept the declaration"; }

        // Check for duplicate application
        if (empty($phoneErr) && empty($emailErr)) {
            $checkSql = "SELECT id, status FROM library_membership WHERE status != 'Closed' AND (
                (phone = :phone AND name = :name AND dob = :dob)";
            $params = [':phone' => $phone, ':name' => $name, ':dob' => $dob];
           
            if (!empty($email)) {
                $checkSql .= " OR (email = :email AND name = :name AND dob = :dob)";
                $params[':email'] = $email;
            }
           
            $checkSql .= ")";
           
            $checkStmt = $pdo->prepare($checkSql);
            $checkStmt->execute($params);
           
            if ($checkStmt->rowCount() > 0) {
                $result = $checkStmt->fetch(PDO::FETCH_ASSOC);
                if ($result['status'] === 'Approved') {
                    $duplicateErr = "Your membership is already approved. You cannot apply again with the same details. Please contact the library staff if you need to update your information.";
                } else {
                    $duplicateErr = "An application with your details has already been submitted and is pending approval. Please wait for the admin to review your application or contact the library staff.";
                }
            }
        }

        if ($transactionErr === '') {
            $transactionCheck = $pdo->prepare('SELECT id FROM library_membership WHERE transaction_id = ? LIMIT 1');
            $transactionCheck->execute([$transaction_id]);
            if ($transactionCheck->fetchColumn()) {
                $transactionErr = 'This transaction reference has already been submitted. It will be checked manually by library staff.';
            }
        }

        if ($nameErr=="" && $dobErr=="" && $categoryErr=="" && $genderErr=="" && $courseErr=="" && $institutionErr=="" && $phoneErr=="" && $emailErr=="" && $addressErr=="" && $purposeErr=="" && $transactionErr=="" && $declarationErr=="" && $duplicateErr=="") {
            if (!mgu_membership_submission_allowed()) {
                $formValidationErr = 'Too many submissions. Please wait 15 minutes and try again.';
            } else {
            try {
            $pdo->beginTransaction();
            $sql = "INSERT INTO library_membership
                (membership_type, category, name, dob, gender, course, institution, phone, email, permanent_address, purpose_of_membership, transaction_id, photo, signature, date_applied)
                VALUES
                (:membership_type, :category, :name, :dob, :gender, :course, :institution, :phone, :email, :permanent_address, :purpose_of_membership, :transaction_id, :photo, :signature, :date_applied)";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':membership_type' => $membership_type,
                ':category' => $category,
                ':name' => $name,
                ':dob' => $dob,
                ':gender' => $gender,
                ':course' => $course,
                ':institution' => $institution,
                ':phone' => $phone,
                ':email' => $email,
                ':permanent_address' => $permanent_address,
                ':purpose_of_membership' => $purpose_of_membership,
                ':transaction_id' => $transaction_id,
                ':photo' => '',
                ':signature' => '',
                ':date_applied' => $date_applied
            ]);

            $pdo->commit();

            $message = "<div class='alert alert-success mt-3'><i class='fa fa-check-circle mr-2'></i>Temporary Membership Application Submitted Successfully</div>";
            $application_id = (int) $pdo->lastInsertId();
            $mail_error = '';
            $mail_sent = send_membership_submission_email($email, $name, $membership_type, $application_id, $mail_error);
            membership_record_mail_delivery($pdo, $application_id, 'submission', $mail_sent, $mail_error);
            header("Location: membership_form.php?success=temp&application_id=" . $application_id);
            exit();
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
                error_log('Temporary membership submission failed: ' . $exception->getMessage());
                $formValidationErr = 'We could not submit your application. Please try again later.';
            }
            }
        } elseif (!empty($duplicateErr)) {
            $message = "<div class='alert alert-danger mt-3'><i class='fa fa-exclamation-circle mr-2'></i>" . $duplicateErr . "</div>";
        }
    } elseif (in_array($membership_type, $allowed_membership_types, true)) {
        $upper = static function (string $value): string {
            $value = trim($value);
            return function_exists('mb_strtoupper') ? mb_strtoupper($value, 'UTF-8') : strtoupper($value);
        };
        $name = $upper((string) ($_POST['name'] ?? ""));
        $dob_input = trim($_POST['dob'] ?? "");
        $dob = null;
        // The selected membership is the authoritative category. Do not rely
        // on the hidden browser field, which can be changed before submission.
        $category = $membership_type;
        $gender = trim($_POST['gender'] ?? "");
        $qualification = $upper((string) ($_POST['qualification'] ?? ""));
        $course = $upper((string) ($_POST['course'] ?? ""));
        $department = trim($_POST['department'] ?? "");
        $other_department = trim($_POST['other_department'] ?? "");
        $university = trim($_POST['university'] ?? "");
        $institution = $category === 'Institutional Membership'
            ? $name
            : ($department === "others" ? $upper($other_department) : ($category === "Graduate Membership" ? $upper($university) : $upper($department)));
        $institutional_address = $upper((string) ($_POST['institutional_address'] ?? ""));
        $communication_address = $upper((string) ($_POST['communication_address'] ?? ""));
        $permanent_house_name = $upper((string) ($_POST['permanent_house_name'] ?? ""));
        $permanent_place = $upper((string) ($_POST['permanent_place'] ?? ""));
        $permanent_district = $upper((string) ($_POST['permanent_district'] ?? ""));
        $permanent_pincode = trim($_POST['permanent_pincode'] ?? "");
        $guardian_country_code = trim($_POST['guardian_country_code'] ?? "+91");
        $guardian_phone_local = preg_replace('/\D+/', '', (string) ($_POST['guardian_phone'] ?? ""));
        $guardian_phone = $guardian_country_code . $guardian_phone_local;
        $purpose_of_membership = trim($_POST['purpose_of_membership'] ?? "");
        $country_code = trim($_POST['country_code'] ?? "+91");
        $phone_local = preg_replace('/\D+/', '', (string) ($_POST['phone'] ?? ""));
        $phone = $country_code . $phone_local;
        $email = trim($_POST['email'] ?? "");
        $guardian = $upper((string) ($_POST['guardian'] ?? ""));
        $blood_group = trim($_POST['blood_group'] ?? "");
        $transaction_id = trim($_POST['transaction_id'] ?? "");
        $transaction_date = trim($_POST['transaction_date'] ?? "");
        $place = $upper((string) ($_POST['place'] ?? ""));
        $faculty_status = trim($_POST['faculty_status'] ?? "");
        $duration = trim($_POST['duration'] ?? "");
        $declaration = isset($_POST['declaration']);

        $is_institutional = $category === 'Institutional Membership';
        if (empty($name)) { $nameErr = $is_institutional ? "Institution name is required" : "Name is required"; }
        elseif (!$is_institutional && !preg_match("/^[\\p{L}][\\p{L} .'-]{1,149}$/u", $name)) { $nameErr = "Enter a valid name using letters and name characters only"; }
        elseif ($is_institutional && (function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : strlen($name)) < 2) { $nameErr = "Institution name must be at least 2 characters"; }
        if (!$is_institutional && empty($dob_input)) {
            $dobErr = "Date of birth is required";
        } elseif (!$is_institutional) {
            $dob_date = DateTime::createFromFormat('Y-m-d', $dob_input);
            if (!$dob_date || $dob_date->format('Y-m-d') !== $dob_input) {
                $dobErr = "Enter a valid date of birth";
            } else {
                $dob = $dob_date->format('Y-m-d');
            }
        }
        if (empty($category)) { $categoryErr = "Category is required"; }
        if (!$is_institutional && empty($gender)) { $genderErr = "Gender is required"; }
        if (!$is_institutional && empty($qualification)) { $courseErr = "Educational qualification is required"; }
        if (!$is_institutional && empty($course)) { $courseErr = "Course / programme is required"; }
        if (!$is_institutional && $category === "Graduate Membership") {
            if (empty($university)) { $departmentErr = "University is required"; }
        } elseif (!$is_institutional && empty($department)) {
            $departmentErr = "Department is required";
        } elseif (!$is_institutional && $department === "others" && empty($other_department)) {
            $departmentErr = "Please specify department";
        }
        if (!preg_match('/^\+[1-9][0-9]{0,3}$/', $country_code)) {
            $phoneErr = "Select a valid country code";
        } elseif (empty($phone_local)) {
            $phoneErr = "Phone number required";
        } elseif (!preg_match('/^[0-9]{6,15}$/', $phone_local)) {
            $phoneErr = "Phone number must contain 6 to 15 digits";
        }
        if (empty($email)) {
            $emailErr = "Email is required";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $emailErr = "Invalid email format";
        }
        if ($is_institutional && (empty($institutional_address) || empty($permanent_place) || empty($permanent_district) || empty($permanent_pincode))) {
            $addressErr = "Institution address is required";
        } elseif (!$is_institutional && (empty($permanent_house_name) || empty($permanent_place) || empty($permanent_district) || empty($permanent_pincode))) {
            $addressErr = "Complete permanent address is required";
        } elseif (!$is_institutional && !preg_match("/^[0-9]{6}$/", $permanent_pincode)) {
            $addressErr = "PIN code must be 6 digits";
        }
        if (!$is_institutional && !preg_match('/^\+[1-9][0-9]{0,3}$/', $guardian_country_code)) {
            $guardianPhoneErr = "Select a valid guardian country code";
        } elseif (!$is_institutional && empty($guardian_phone_local)) {
            $guardianPhoneErr = "Guardian phone number is required";
        } elseif (!$is_institutional && !preg_match('/^[0-9]{6,15}$/', $guardian_phone_local)) {
            $guardianPhoneErr = "Guardian phone must contain 6 to 15 digits";
        }
        if (!$is_institutional && (empty($purpose_of_membership) || empty($guardian) || empty($blood_group) || empty($place))) {
            $formValidationErr = "Please complete every required application field.";
        }
        if (!$is_institutional && $category !== "Graduate Membership" && (empty($institutional_address) || empty($communication_address))) {
            $addressErr = "Institution and communication addresses are required";
        }
        if (empty($transaction_id)) { $transactionErr = "Transaction ID required"; }
        elseif (!preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{5,99}$/', $transaction_id)) { $transactionErr = "Enter a valid transaction ID"; }
        if (empty($transaction_date)) {
            $transactionErr = "Transaction date is required";
        } else {
            $payment_date = DateTime::createFromFormat('Y-m-d', $transaction_date);
            if (!$payment_date || $payment_date->format('Y-m-d') !== $transaction_date || $payment_date > new DateTime('today')) {
                $transactionErr = "Enter a valid transaction date";
            }
        }
        if (!$declaration) { $declarationErr = "You must accept the declaration"; }
        if (empty($duration) && $category === "DASP Membership") { $courseErr = "Duration of course is required"; }
        if ($category === "Faculty Membership" && empty($faculty_status)) { $categoryErr = "Select staff type"; }
        if (!$is_institutional && (empty($_FILES['photo']['name']) || $_FILES['photo']['error'] !== 0)) {
            $photoErr = "Photo is required";
        }
        if (!$is_institutional && (empty($_FILES['signature']['name']) || $_FILES['signature']['error'] !== 0)) {
            $signatureErr = "Signature is required";
        }
        if (empty($_FILES['payment_receipt']['name']) || $_FILES['payment_receipt']['error'] !== 0) {
            $documentErr = "Payment receipt is required";
        }
        if (empty($_FILES['recommendation']['name']) || $_FILES['recommendation']['error'] !== 0) {
            $documentErr = $is_institutional ? "Recommendation letter from the Principal is required" : "Recommendation letter from HoD is required";
        }
        if ($category === "Faculty Membership" && $faculty_status === "Contract Staff" &&
            (empty($_FILES['appointment_order']['name']) || $_FILES['appointment_order']['error'] !== 0)) {
            $documentErr = "Appointment order copy is required for contract staff";
        }
        if ($category === "Graduate Membership" &&
            (empty($_FILES['graduate_recommendation']['name']) || $_FILES['graduate_recommendation']['error'] !== 0)) {
            $documentErr = "Gazetted officer or university staff recommendation is required";
        }
        if ($category === "Research Scholar Membership") {
            if (empty($_FILES['principal_recommendation']['name']) || $_FILES['principal_recommendation']['error'] !== 0 ||
                empty($_FILES['guide_recommendation']['name']) || $_FILES['guide_recommendation']['error'] !== 0) {
                $documentErr = "Principal and guide recommendation letters are required";
            }
        }
        if ($category === "Non-Teaching Staff Membership" &&
            (empty($_FILES['dr_ar_recommendation']['name']) || $_FILES['dr_ar_recommendation']['error'] !== 0)) {
            $documentErr = "DR/AR recommendation letter is required";
        }
        if ($category === "DASP Membership" &&
            (empty($_FILES['dasp_recommendation']['name']) || $_FILES['dasp_recommendation']['error'] !== 0)) {
            $documentErr = "DASP recommendation letter is required";
        }

        // Browser accept attributes are advisory only. Validate every public
        // upload on the server before moving any file into the web directory.
        $membership_image_types = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
        $membership_document_types = $membership_image_types + ['application/pdf' => 'pdf'];
        if ($photoErr === '' && !mgu_uploaded_file_is_allowed($_FILES['photo'], $membership_image_types)) {
            $photoErr = 'Use a JPG or PNG photo no larger than 5 MB.';
        }
        if ($signatureErr === '' && !mgu_uploaded_file_is_allowed($_FILES['signature'], $membership_image_types)) {
            $signatureErr = 'Use a JPG or PNG signature no larger than 5 MB.';
        }
        foreach (['recommendation', 'payment_receipt', 'appointment_order', 'graduate_recommendation', 'principal_recommendation', 'guide_recommendation', 'dr_ar_recommendation', 'dasp_recommendation'] as $upload_field) {
            if (!empty($_FILES[$upload_field]['name']) && !mgu_uploaded_file_is_allowed($_FILES[$upload_field], $membership_document_types)) {
                $documentErr = 'Supporting documents must be PDF, JPG, or PNG files no larger than 5 MB.';
                break;
            }
        }

        // Check for duplicate application
        if (empty($phoneErr) && empty($emailErr)) {
            $checkSql = "SELECT id, status FROM library_membership WHERE status != 'Closed' AND (
                (phone = :phone AND name = :name AND dob = :dob)";
            $params = [':phone' => $phone, ':name' => $name, ':dob' => $dob];
           
            if (!empty($email)) {
                $checkSql .= " OR (email = :email AND name = :name AND dob = :dob)";
                $params[':email'] = $email;
            }
           
            $checkSql .= ")";
           
            $checkStmt = $pdo->prepare($checkSql);
            $checkStmt->execute($params);
           
            if ($checkStmt->rowCount() > 0) {
                $result = $checkStmt->fetch(PDO::FETCH_ASSOC);
                if ($result['status'] === 'Approved') {
                    $duplicateErr = "Your membership is already approved. You cannot apply again with the same details. Please contact the library staff if you need to update your information.";
                } else {
                    $duplicateErr = "An application with your details has already been submitted and is pending approval. Please wait for the admin to review your application or contact the library staff.";
                }
            }
        }

        if ($nameErr=="" && $dobErr=="" && $categoryErr=="" && $genderErr=="" && $courseErr=="" && $departmentErr=="" && $phoneErr=="" && $emailErr=="" && $addressErr=="" && $guardianPhoneErr=="" && $transactionErr=="" && $photoErr=="" && $signatureErr=="" && $documentErr=="" && $declarationErr=="" && $formValidationErr=="" && $duplicateErr=="") {
            $uploadDir = mgu_private_upload_directory('memberships');
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0750, true);
            }

            $imageTypes = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
            $documentTypes = $imageTypes + ['application/pdf' => 'pdf'];

            $photoName = "";
            $signatureName = "";
            $recommendationName = "";
            $paymentReceiptName = "";
            $additionalRecommendationName = "";

            if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
                $photoName = mgu_upload_private_file($_FILES['photo'], $uploadDir, $imageTypes);
                if ($photoName !== false && $photoName !== '') {
                    $photoName = 'memberships/' . $photoName;
                }
            }

            if (isset($_FILES['signature']) && $_FILES['signature']['error'] == 0) {
                $signatureName = mgu_upload_private_file($_FILES['signature'], $uploadDir, $imageTypes);
                if ($signatureName !== false && $signatureName !== '') {
                    $signatureName = 'memberships/' . $signatureName;
                }
            }

            if (!empty($_FILES['recommendation']['name']) && $_FILES['recommendation']['error'] == 0) {
                $recommendationName = mgu_upload_private_file($_FILES['recommendation'], $uploadDir, $documentTypes);
                if ($recommendationName !== false && $recommendationName !== '') {
                    $recommendationName = 'memberships/' . $recommendationName;
                }
            }
            $fileMap = [
                'payment_receipt' => 'paymentReceiptName',
                'appointment_order' => 'recommendationName',
                'graduate_recommendation' => 'recommendationName',
                'principal_recommendation' => 'recommendationName',
                'guide_recommendation' => 'additionalRecommendationName',
                'dr_ar_recommendation' => 'recommendationName',
                'dasp_recommendation' => 'recommendationName'
            ];
            foreach ($fileMap as $field => $variable) {
                if (!empty($_FILES[$field]['name']) && $_FILES[$field]['error'] === 0) {
                    ${$variable} = mgu_upload_private_file($_FILES[$field], $uploadDir, $documentTypes);
                    if (${$variable} !== false && ${$variable} !== '') {
                        ${$variable} = 'memberships/' . ${$variable};
                    }
                }
            }

            if ($photoName === false || $signatureName === false) {
                $photoErr = 'Photo and signature must be JPG or PNG files no larger than 5 MB.';
                $signatureName = $signatureName === false ? '' : $signatureName;
                $photoName = $photoName === false ? '' : $photoName;
            }
            if ($recommendationName === false || $paymentReceiptName === false || $additionalRecommendationName === false) {
                $documentErr = 'Supporting documents must be PDF, JPG, or PNG files no larger than 5 MB.';
                $recommendationName = $recommendationName === false ? '' : $recommendationName;
                $paymentReceiptName = $paymentReceiptName === false ? '' : $paymentReceiptName;
                $additionalRecommendationName = $additionalRecommendationName === false ? '' : $additionalRecommendationName;
            }

            if ($photoErr !== '' || $documentErr !== '') {
                $message = '<div class="alert alert-danger">One or more uploaded files could not be accepted.</div>';
            } else {

            $permanent_address = $permanent_house_name . ", " . $permanent_place . ", " . $permanent_district . " - " . $permanent_pincode;
            foreach ([
                "guardian_phone VARCHAR(20) DEFAULT NULL AFTER guardian",
                "transaction_date DATE DEFAULT NULL AFTER transaction_id",
                "additional_recommendation VARCHAR(255) DEFAULT NULL AFTER recommendation",
                "payment_receipt VARCHAR(255) DEFAULT NULL AFTER additional_recommendation",
                "faculty_status VARCHAR(80) DEFAULT NULL AFTER membership_type"
            ] as $columnDefinition) {
                try {
                    $pdo->exec("ALTER TABLE library_membership ADD COLUMN " . $columnDefinition);
                } catch (PDOException $e) {
                    // The column may already exist on an upgraded installation.
                }
            }
            $sql = "INSERT INTO library_membership
                (membership_type, category, name, dob, gender, qualification, course, institution, institutional_address,
                communication_address, purpose_of_membership, phone, email, permanent_address, guardian, guardian_phone, blood_group,
                transaction_id, transaction_date, recommendation, additional_recommendation, payment_receipt, photo, signature, place, faculty_status, date_applied)
                VALUES
                (:membership_type, :category, :name, :dob, :gender, :qualification, :course, :institution, :institutional_address,
                :communication_address, :purpose_of_membership, :phone, :email, :permanent_address, :guardian, :guardian_phone, :blood_group,
                :transaction_id, :transaction_date, :recommendation, :additional_recommendation, :payment_receipt, :photo, :signature, :place, :faculty_status, :date_applied)";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':membership_type' => $membership_type,
                ':category' => $category,
                ':name' => $name,
                ':dob' => $dob,
                ':gender' => $gender,
                ':qualification' => $qualification,
                ':course' => $course,
                ':institution' => $institution,
                ':institutional_address' => $institutional_address,
                ':communication_address' => $communication_address,
                ':purpose_of_membership' => ($duration !== "" ? "Duration: " . $duration . "; " : "") . $purpose_of_membership,
                ':phone' => $phone,
                ':email' => $email,
                ':permanent_address' => $permanent_address,
                ':guardian' => $guardian,
                ':guardian_phone' => $guardian_phone,
                ':blood_group' => $blood_group,
                ':transaction_id' => $transaction_id,
                ':transaction_date' => $transaction_date,
                ':recommendation' => $recommendationName,
                ':additional_recommendation' => $additionalRecommendationName,
                ':payment_receipt' => $paymentReceiptName,
                ':photo' => $photoName,
                ':signature' => $signatureName,
                ':place' => $place,
                ':faculty_status' => $faculty_status,
                ':date_applied' => $date_applied
            ]);

            $message = "<div class='alert alert-success mt-3'><i class='fa fa-check-circle mr-2'></i>Permanent Membership Application Submitted Successfully</div>";
            $application_id = (int) $pdo->lastInsertId();
            $mail_error = '';
            $mail_sent = send_membership_submission_email($email, $name, $membership_type, $application_id, $mail_error);
            membership_record_mail_delivery($pdo, $application_id, 'submission', $mail_sent, $mail_error);
            header("Location: membership_form.php?success=perm&application_id=" . $application_id);
            exit();
            }
        } elseif (!empty($duplicateErr)) {
            $message = "<div class='alert alert-danger mt-3'><i class='fa fa-exclamation-circle mr-2'></i>" . $duplicateErr . "</div>";
        }
    } else {
        $membershipTypeErr = "Please select a membership type.";
        $message = "<div class='alert alert-danger mt-3'>{$membershipTypeErr}</div>";
    }
}
?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/intl-tel-input@18.1.1/build/css/intlTelInput.css">
<script src="https://cdn.jsdelivr.net/npm/intl-tel-input@18.1.1/build/js/intlTelInput.min.js"></script>

<style>
    .theme-yellow { color: #f8b600 !important; }
    .bg-theme-yellow { background-color: #f8b600 !important; color: #fff !important; }
    .btn-theme-yellow {
        background-color: #f8b600;
        color: #fff;
        border: none;
        transition: all 0.3s ease;
        box-shadow: 0 4px 6px rgba(248, 182, 0, 0.3);
    }
    .btn-theme-yellow:hover {
        background-color: #e5a800;
        color: #fff;
        transform: translateY(-2px);
        box-shadow: 0 6px 12px rgba(248, 182, 0, 0.4);
    }
    .modern-card {
        border: none;
        border-radius: 12px;
        box-shadow: 0 8px 25px rgba(0,0,0,0.06);
        background: #fff;
        overflow: hidden;
    }
    .modern-card-header {
        background: linear-gradient(135deg, #fff9e6 0%, #fff3d6 100%);
        border-bottom: 2px solid #f8b600;
        padding: 30px;
        text-align: center;
    }
    .application-instructions {
        border: 1px solid #b8d9f2;
        border-top: 5px solid #1261a0;
        border-radius: 12px;
        background: linear-gradient(145deg, #f4faff 0%, #fff 72%);
        box-shadow: 0 8px 24px rgba(18, 97, 160, 0.12);
        color: #243b53;
        padding: 24px;
    }
    .application-instructions h3 {
        color: #124b78;
        font-weight: 800;
    }
    .application-instructions .instruction-stages {
        padding-left: 1.5rem;
        margin-bottom: 1.25rem;
    }
    .application-instructions .instruction-stages > li {
        padding: 0.35rem 0 0.35rem 0.25rem;
    }
    .application-instructions .instruction-bullets {
        padding-left: 1.25rem;
        margin: 0.5rem 0 0.25rem;
    }
    .application-instructions .required-documents {
        background: #eaf4ff;
        border-left: 4px solid #075a9c;
        border-radius: 6px;
        color: #064b8e;
        list-style: disc !important;
        margin-top: 0.75rem;
        padding: 12px 16px 12px 2.5rem;
    }
    .application-instructions .required-documents li {
        color: #064b8e;
        font-size: 1rem;
        font-weight: 700;
        line-height: 1.55;
        padding: 0.25rem 0;
    }
    .application-instructions .required-documents li::marker {
        color: #075a9c;
        font-size: 1.1em;
        font-weight: 800;
    }
    .application-instructions a {
        color: #075a9c;
        font-weight: 700;
        text-decoration: underline;
    }
    .application-instructions .submission-warning {
        background: #fff0f0;
        border-left: 5px solid #c62828;
        border-radius: 6px;
        color: #a11919;
        font-size: 1.05rem;
        padding: 14px 16px;
    }
    .application-instructions .no-dues-notice {
        background: #fff7df;
        border-left: 5px solid #e0a000;
        border-radius: 6px;
        padding: 16px;
    }
    .application-instructions .no-dues-notice h4 {
        color: #785500;
        font-weight: 800;
    }
    .form-control:focus, .custom-select:focus {
        border-color: #f8b600;
        box-shadow: 0 0 0 0.2rem rgba(248, 182, 0, 0.25);
    }
    .required-indicator { color: #dc3545; margin-left: 3px; }
    .form-group label { font-weight: 600; color: #444; }
    .error { color: #dc3545; font-size: 0.875rem; margin-top: 5px; display: block; }
    .declaration-box {
        background: #f8f9fa;
        border-left: 4px solid #f8b600;
        padding: 20px;
        border-radius: 4px;
    }
    .animated {
        animation-duration: 0.5s;
        animation-fill-mode: both;
    }
    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    .fadeIn {
        animation-name: fadeIn;
    }
   
    /* Success Popup Modal Styles */
    .success-popup-overlay {
        position: fixed;
        top: 18px;
        right: 18px;
        width: 340px;
        max-width: calc(100% - 24px);
        background: transparent;
        display: none;
        justify-content: flex-end;
        align-items: flex-start;
        z-index: 10050;
        animation: fadeInOverlay 0.3s ease-in-out;
        pointer-events: none;
    }
   
    .success-popup-overlay.show {
        display: flex;
    }
   
    @keyframes fadeInOverlay {
        from { opacity: 0; }
        to { opacity: 1; }
    }
   
    .success-popup-modal {
        background: linear-gradient(145deg, #ffffff 0%, #fffaf0 100%);
        border-radius: 20px;
        box-shadow: 0 18px 45px rgba(0, 0, 0, 0.18);
        padding: 22px 20px 18px;
        text-align: left;
        max-width: 340px;
        width: 100%;
        position: relative;
        overflow: hidden;
        border: 1px solid rgba(248, 182, 0, 0.24);
        animation: popupBounce 0.45s ease-out;
        pointer-events: auto;
    }

    .success-popup-modal::before,
    .success-popup-modal::after {
        content: "";
        position: absolute;
        border-radius: 50%;
        background: rgba(248, 182, 0, 0.12);
        z-index: 0;
    }

    .success-popup-modal::before {
        width: 110px;
        height: 110px;
        top: -45px;
        right: -30px;
    }

    .success-popup-modal::after {
        width: 80px;
        height: 80px;
        bottom: -30px;
        left: -18px;
    }

    .success-popup-content {
        position: relative;
        z-index: 1;
    }
   
    @keyframes popupBounce {
        0% {
            opacity: 0;
            transform: scale(0.3) translateY(-50px);
        }
        50% {
            opacity: 1;
        }
        100% {
            opacity: 1;
            transform: scale(1) translateY(0);
        }
    }
   
    .success-popup-icon {
        width: 56px;
        height: 56px;
        background: linear-gradient(135deg, #f8b600 0%, #ffcf4d 100%);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 0 14px;
        animation: iconPulse 0.6s ease-in-out 0.3s both;
        box-shadow: 0 10px 24px rgba(248, 182, 0, 0.26);
        position: relative;
    }

    .success-popup-icon::after {
        content: "";
        position: absolute;
        inset: -10px;
        border-radius: 50%;
        border: 2px solid rgba(248, 182, 0, 0.28);
        animation: rippleGlow 1.8s ease-out infinite;
    }
   
    @keyframes iconPulse {
        0% {
            transform: scale(0);
        }
        50% {
            transform: scale(1.1);
        }
        100% {
            transform: scale(1);
        }
    }
   
    .success-popup-icon i {
        font-size: 28px;
        color: white;
    }

    @keyframes rippleGlow {
        0% {
            transform: scale(0.92);
            opacity: 0.9;
        }
        100% {
            transform: scale(1.12);
            opacity: 0;
        }
    }

    .success-popup-title {
        font-size: 20px;
        font-weight: 700;
        color: #333;
        margin-bottom: 8px;
        letter-spacing: 0.02em;
        animation: slideDown 0.5s ease-out 0.4s both;
    }
   
    @keyframes slideDown {
        from {
            opacity: 0;
            transform: translateY(-20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
   
    .success-popup-message {
        font-size: 14px;
        color: #5f6472;
        line-height: 1.55;
        margin-bottom: 10px;
        animation: slideDown 0.5s ease-out 0.5s both;
    }

    .success-popup-subtext {
        font-size: 12px;
        color: #8b909c;
        margin-bottom: 14px;
        animation: slideDown 0.5s ease-out 0.55s both;
    }
   
    .success-popup-checkmark {
        display: inline-block;
        width: 70px;
        height: 70px;
        position: relative;
    }
   
    .checkmark-circle {
        width: 70px;
        height: 70px;
        background-color: #f8b600;
        border-radius: 50%;
        position: relative;
        animation: scaleCircle 0.4s ease-in-out;
    }
   
    @keyframes scaleCircle {
        0% { transform: scale(0); }
        50% { transform: scale(1.1); }
        100% { transform: scale(1); }
    }
   
    .checkmark {
        content: '';
        position: absolute;
        width: 18px;
        height: 35px;
        border: solid white;
        border-width: 0 3px 3px 0;
        transform: rotate(45deg);
        top: 18px;
        left: 22px;
        animation: drawCheckmark 0.6s ease-in-out 0.2s both;
    }
   
    @keyframes drawCheckmark {
        0% {
            width: 0;
            height: 0;
            border-width: 0 0 0 0;
            transform: translate(0, 0) rotate(45deg);
        }
        50% {
            width: 0;
            height: 35px;
            border-width: 0 3px 3px 0;
        }
        100% {
            width: 18px;
            height: 35px;
            border-width: 0 3px 3px 0;
            transform: translate(0, 0) rotate(45deg);
        }
    }
   
    .success-popup-progress {
        width: 100%;
        height: 4px;
        background: #f1f3f5;
        border-radius: 999px;
        margin-top: 0;
        overflow: hidden;
    }

    .success-popup-progress-bar {
        height: 100%;
        background: linear-gradient(90deg, #f8b600, #e5a800);
        border-radius: 999px;
        animation: progressBar 4.2s linear forwards;
    }
   
    @keyframes progressBar {
        from { width: 0%; }
        to { width: 100%; }
    }

    @media (max-width: 576px) {
        .success-popup-overlay {
            top: 12px;
            right: 12px;
            width: calc(100% - 24px);
        }

        .success-popup-modal {
            padding: 18px 16px 16px;
        }

        .success-popup-title {
            font-size: 18px;
        }
    }

    /* Membership application refresh: a clear, section-led form that keeps the
       existing fields and works comfortably on small screens. */
    .membership-application-section {
        background: radial-gradient(circle at 0 0, rgba(248, 182, 0, .14), transparent 32rem), #f5f7fb !important;
    }
    .membership-application-shell { max-width: 1080px; }
    .modern-card {
        border: 1px solid #e4e9f0;
        border-radius: 22px;
        box-shadow: 0 20px 55px rgba(20, 45, 78, .12);
    }
    .modern-card-header {
        position: relative;
        padding: 38px 42px 34px;
        text-align: left;
        background: linear-gradient(125deg, #102b4c, #1a5687);
        border: 0;
        color: #fff;
    }
    .modern-card-header::after {
        position: absolute;
        width: 210px;
        height: 210px;
        right: -72px;
        bottom: -130px;
        content: '';
        border: 34px solid rgba(248, 182, 0, .78);
        border-radius: 50%;
    }
    .modern-card-header h2 { position: relative; z-index: 1; color: #fff !important; font-size: clamp(1.55rem, 3vw, 2.1rem); }
    .modern-card-header .text-muted { position: relative; z-index: 1; color: #d8e7f3 !important; }
    .application-instructions { border-top-width: 4px; border-radius: 14px; }
    #membershipApplicationForm { color: #223247; }
    .membership-type-panel {
        padding: 22px;
        border: 1px solid #dce5ee;
        border-radius: 14px;
        background: #f8fbfe;
    }
    #membershipApplicationForm .form-group { margin-bottom: 1.45rem; }
    #membershipApplicationForm label { margin-bottom: .5rem; color: #203a56; font-size: .93rem; font-weight: 700; }
    #membershipApplicationForm .form-control,
    #membershipApplicationForm .custom-select,
    #membershipApplicationForm .custom-file-label {
        min-height: 46px;
        border: 1px solid #ccd8e5;
        border-radius: 9px;
        color: #1f2d3d;
        box-shadow: none;
    }
    #membershipApplicationForm textarea.form-control { min-height: 104px; }
    #membershipApplicationForm .form-control:focus,
    #membershipApplicationForm .custom-select:focus {
        border-color: #1871aa;
        box-shadow: 0 0 0 .2rem rgba(24, 113, 170, .14);
    }
    #temporaryForm, #permanentForm {
        margin-top: 26px;
        padding: 30px;
        border: 1px solid #e1e9f0;
        border-radius: 16px;
        background: #fff;
    }
    #temporaryForm > h4, #permanentForm > h4,
    #permanentForm > h5 {
        margin: 6px 0 25px !important;
        padding-bottom: 13px !important;
        border-bottom: 1px solid #dce6ee !important;
        color: #143b60;
        font-weight: 800;
    }
    #membershipApplicationForm .card.bg-light {
        border: 1px solid #d9e6f0 !important;
        border-radius: 14px;
        background: linear-gradient(135deg, #f2f8fc, #fffdf8) !important;
    }
    #membershipApplicationForm .custom-file-label { display: flex; align-items: center; }
    #membershipApplicationForm .custom-file-label::after { height: 44px; padding-top: .72rem; border-radius: 0 8px 8px 0; background: #e8f0f7; color: #193b5d; }
    .declaration-box { border: 1px solid #f4d27a; border-left: 5px solid #f8b600; border-radius: 12px; background: #fffcf3; }
    .phone-control { width: 100%; }
    .phone-control .iti { display: block; width: 100%; }
    .phone-control .form-control { width: 100%; }
    .form-control.is-invalid, .custom-select.is-invalid, .phone-control.is-invalid { border-color: #dc3545 !important; }
    .form-control.is-valid, .custom-select.is-valid { border-color: #28a745 !important; }
    .field-error { display: none; margin-top: .38rem; color: #bd2633; font-size: .82rem; font-weight: 600; }
    .field-error:not(:empty) { display: block; }
    .file-selection-meta { display: flex; align-items: center; gap: .65rem; margin-top: .45rem; color: #536579; font-size: .82rem; }
    .file-selection-meta button { padding: .08rem .45rem; }
    .field-validation-message { display: none; margin-top: .35rem; color: #bd2633; font-size: .82rem; font-weight: 600; }
    .was-validated .form-control:invalid ~ .field-validation-message,
    .was-validated .custom-select:invalid ~ .field-validation-message { display: block; }
    @media (max-width: 767px) {
        .modern-card-header { padding: 30px 24px; }
        .card-body.p-4.p-md-5 { padding: 24px !important; }
        #temporaryForm, #permanentForm { padding: 22px 16px; }
        .membership-type-panel { padding: 17px; }
    }

</style>

<!-- start banner Area -->
<section class="banner-area relative" id="home">
    <div class="overlay overlay-bg"></div>
    <div class="container">
        <div class="row d-flex align-items-center justify-content-center">
            <div class="about-content col-lg-12">
                <h1 class="text-white">
                     Membership Form
                </h1>
                <p class="text-white link-nav"><a href="index.php">Home </a> <span class="lnr lnr-arrow-right"></span> <a href="membership.php"> Membership</a></p>
            </div>
        </div>
    </div>
</section>

<section class="section-gap membership-application-section">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10 membership-application-shell">
                <div class="modern-card">
                    <div class="modern-card-header">
                        <h2 class="mb-2" style="font-weight: 700; color: #333;">Library Membership Application</h2>
                        <p class="text-muted mb-0">Join the MGU Library community by filling out the form below.</p>
                        <?php echo $message; ?>
                        <?php if ($formValidationErr): ?><div class="alert alert-danger mt-3 mb-0"><?php echo htmlspecialchars($formValidationErr); ?></div><?php endif; ?>
                    </div>
                   
                    <div class="card-body p-4 p-md-5">
                        <div class="application-instructions mb-4" role="note" aria-labelledby="applicationInstructionsHeading">
                            <h3 id="applicationInstructionsHeading" class="h5 mb-3"><i class="fa fa-info-circle mr-2" aria-hidden="true"></i>Membership Application: Important Instructions</h3>
                            <p class="mb-2">Follow these stages carefully to complete your application:</p>
                            <ol class="instruction-stages">
                                <li>Select the appropriate membership type and fill in all application details accurately.</li>
                                <li>Prepare the required files:
                                    <ul class="required-documents">
                                        <li><strong>Photograph, signature, and supporting documents:</strong> Use JPG, PNG, or PDF files of 5 MB or less</li>
                                        <li><strong>Recommendation letter:</strong> Download the required letter from the <a href="downloads.php">Downloads page</a> and upload it with your application</li>
                                        <li><strong>Research Scholars:</strong> Attach a copy of your Registration Order</li>
                                        <li><strong>Foreign Students:</strong> Attach a copy of the first page of your Passport</li>
                                        <li><strong>Other supporting documents:</strong> Upload any additional documents required for your membership type</li>
                                        <li><strong>Online Payments Only</strong></li>
                                    </ul>
                                </li>
                                <li>Pay using the QR scanner provided in the form, then enter the transaction ID accurately. Check it carefully for errors</li>
                                <li>Review all details and uploaded documents, accept the declaration, and submit the completed application</li>
                            </ol>
                            <p class="submission-warning font-weight-bold mb-4"><i class="fa fa-exclamation-triangle mr-2" aria-hidden="true"></i>INCOMPLETE APPLICATIONS WILL NOT BE PROCESSED</p>
                            <div class="no-dues-notice">
                                <h4 class="h6 mb-2"><i class="fa fa-book mr-2" aria-hidden="true"></i>No Dues Certificate Requirement</h4>
                                <p class="mb-2">All Library members should collect a No Dues Certificate from the University Library before the applicable event or process below:</p>
                                <ul class="instruction-bullets mb-0">
                                    <li>Getting a hall ticket for the final University Examination / Viva-Voce</li>
                                    <li>TC / Submission of Thesis / Leaving the Institution</li>
                                    <li>Retirement</li>
                                </ul>
                            </div>
                        </div>
                        <form method="post" enctype="multipart/form-data" id="membershipApplicationForm" novalidate>
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(mgu_form_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                            <?php if ($formValidationErr): ?><div class="alert alert-danger membership-form-alert" role="alert"><i class="fa fa-exclamation-circle mr-2" aria-hidden="true"></i><?php echo htmlspecialchars($formValidationErr); ?></div><?php endif; ?>
                           
                            <div class="form-group mb-5 membership-type-panel">
                                <label for="membershipType" style="font-size: 1.1rem;"><i class="fa fa-id-card theme-yellow mr-2"></i>Select Membership Type</label>
                                <select name="membership_type" id="membershipType" class="form-control form-control-lg custom-select" onchange="showSelectedMembershipForm(this.value)" required>
                                    <option value="">-- Choose Type --</option>
                                    <option value="Student Membership" <?php echo $membership_type === 'Student Membership' ? 'selected' : ''; ?>>Student Membership</option>
                                    <option value="Research Scholar Membership" <?php echo $membership_type === 'Research Scholar Membership' ? 'selected' : ''; ?>>Research Scholar Membership</option>
                                    <option value="Faculty Membership" <?php echo $membership_type === 'Faculty Membership' ? 'selected' : ''; ?>>Faculty Membership</option>
                                    <option value="Non-Teaching Staff Membership" <?php echo $membership_type === 'Non-Teaching Staff Membership' ? 'selected' : ''; ?>>Non-Teaching Staff Membership</option>
                                    <option value="Graduate Membership" <?php echo $membership_type === 'Graduate Membership' ? 'selected' : ''; ?>>Graduate Membership</option>
                                    <option value="DASP Membership" <?php echo $membership_type === 'DASP Membership' ? 'selected' : ''; ?>>DASP Membership</option>
                                    <option value="Institutional Membership" <?php echo $membership_type === 'Institutional Membership' ? 'selected' : ''; ?>>Institutional Membership</option>
                                    <option value="Temporary" <?php echo $membership_type === 'Temporary' ? 'selected' : ''; ?>>Temporary Membership</option>
                                </select>
                                <?php if($membershipTypeErr): ?><span class="error"><?php echo $membershipTypeErr; ?></span><?php endif; ?>
                            </div>

                            <!-- Temporary Form -->
                            <div id="temporaryForm" style="display:none;" class="animated fadeIn">
                                <h4 class="mb-4 pb-2" style="border-bottom: 2px solid #eee;"><i class="fa fa-clock-o theme-yellow mr-2"></i>Temporary Membership Details</h4>
                               
                                <div class="row">
                                    <div class="col-md-6 form-group">
                                        <label for="temp_name">Name of Applicant</label>
                                        <input type="text" id="temp_name" name="temp_name" class="form-control text-uppercase" value="<?php echo htmlspecialchars($_POST['temp_name'] ?? ''); ?>" aria-describedby="temp_name_error" required>
                                        <span id="temp_name_error" class="field-error" role="alert"><?php echo htmlspecialchars($nameErr); ?></span>
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label for="temp_dob">Date of Birth</label>
                                        <input type="date" id="temp_dob" name="temp_dob" class="form-control" value="<?php echo htmlspecialchars($_POST['temp_dob'] ?? ''); ?>" aria-describedby="temp_dob_error" required>
                                        <span id="temp_dob_error" class="field-error" role="alert"><?php echo htmlspecialchars($dobErr); ?></span>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 form-group">
                                        <label for="temp_gender">Gender</label>
                                        <select id="temp_gender" name="temp_gender" class="form-control custom-select" aria-describedby="temp_gender_error" required>
                                            <option value="">Select</option>
                                            <option <?php echo (($_POST['temp_gender'] ?? '') == 'Male') ? 'selected' : ''; ?>>Male</option>
                                            <option <?php echo (($_POST['temp_gender'] ?? '') == 'Female') ? 'selected' : ''; ?>>Female</option>
                                            <option <?php echo (($_POST['temp_gender'] ?? '') == 'Other') ? 'selected' : ''; ?>>Other</option>
                                        </select>
                                        <span id="temp_gender_error" class="field-error" role="alert"><?php echo htmlspecialchars($genderErr); ?></span>
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label for="temp_category">Category</label>
                                        <select id="temp_category" name="temp_category" class="form-control custom-select" aria-describedby="temp_category_error" required>
                                            <option value="">Select</option>
                                            <option <?php echo (($_POST['temp_category'] ?? '') == 'Student') ? 'selected' : ''; ?>>Student</option>
                                            <option <?php echo (($_POST['temp_category'] ?? '') == 'Research Scholar') ? 'selected' : ''; ?>>Research Scholar</option>
                                            <option <?php echo (($_POST['temp_category'] ?? '') == 'Teacher') ? 'selected' : ''; ?>>Teacher</option>
                                            <option <?php echo (($_POST['temp_category'] ?? '') == 'Others') ? 'selected' : ''; ?>>Others</option>
                                        </select>
                                        <span id="temp_category_error" class="field-error" role="alert"><?php echo htmlspecialchars($categoryErr); ?></span>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 form-group">
                                        <label for="temp_course">Designation / Course</label>
                                        <input type="text" id="temp_course" name="temp_course" class="form-control text-uppercase" value="<?php echo htmlspecialchars($_POST['temp_course'] ?? ''); ?>" aria-describedby="temp_course_error" required>
                                        <span id="temp_course_error" class="field-error" role="alert"><?php echo htmlspecialchars($courseErr); ?></span>
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label for="temp_institution">Institution</label>
                                        <input type="text" id="temp_institution" name="temp_institution" class="form-control text-uppercase" value="<?php echo htmlspecialchars($_POST['temp_institution'] ?? ''); ?>" aria-describedby="temp_institution_error" required>
                                        <span id="temp_institution_error" class="field-error" role="alert"><?php echo htmlspecialchars($institutionErr); ?></span>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 form-group">
                                        <label for="temp_phone">Telephone Number</label>
                                        <div class="phone-control">
                                            <input type="tel" id="temp_phone" name="temp_phone" class="form-control" inputmode="numeric" maxlength="15" minlength="6" pattern="[0-9]{6,15}" placeholder="Mobile number" value="<?php echo htmlspecialchars($_POST['temp_phone'] ?? ''); ?>" required>
                                            <input type="hidden" name="temp_country_code" id="temp_country_code" value="<?php echo htmlspecialchars($_POST['temp_country_code'] ?? '+91'); ?>">
                                        </div>
                                        <span class="field-validation-message">For India, enter a 10-digit mobile number beginning with 6–9.</span>
                                        <span id="temp_phone_error" class="field-error" role="alert"><?php echo htmlspecialchars($phoneErr); ?></span>
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label for="temp_email">Email</label>
                                        <input type="email" id="temp_email" name="temp_email" class="form-control" value="<?php echo htmlspecialchars($_POST['temp_email'] ?? ''); ?>" aria-describedby="temp_email_error" required>
                                        <span id="temp_email_error" class="field-error" role="alert"><?php echo htmlspecialchars($emailErr); ?></span>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="temp_address">Residential Address</label>
                                    <textarea id="temp_address" name="temp_address" class="form-control text-uppercase" rows="3" aria-describedby="temp_address_error" required><?php echo htmlspecialchars($_POST['temp_address'] ?? ''); ?></textarea>
                                    <span id="temp_address_error" class="field-error" role="alert"><?php echo htmlspecialchars($addressErr); ?></span>
                                </div>

                                <div class="form-group mb-5">
                                    <label for="temp_purpose">Purpose of Membership</label>
                                    <textarea id="temp_purpose" name="temp_purpose" class="form-control" rows="2" aria-describedby="temp_purpose_error" required><?php echo htmlspecialchars($_POST['temp_purpose'] ?? ''); ?></textarea>
                                    <span id="temp_purpose_error" class="field-error" role="alert"><?php echo htmlspecialchars($purposeErr); ?></span>
                                </div>

                                <div class="card bg-light border-0 mb-4">
                                    <div class="card-body text-center p-4">
                                        <h5 class="mb-3"><i class="fa fa-qrcode theme-yellow mr-2"></i>MGU Library UPI Payment</h5>
                                        <img src="img/upi.jpeg" alt="UPI QR Code" class="img-fluid rounded shadow-sm mb-3" style="max-width:200px;">
                                        <p class="text-muted mb-4">Scan the QR code and complete the payment.</p>
                                       
                                        <div class="form-group text-left mb-0">
                                            <label for="temp_transaction_id">Enter Transaction ID</label>
                                            <input type="text" id="temp_transaction_id" name="temp_transaction_id" class="form-control form-control-lg text-center" value="<?php echo htmlspecialchars($_POST['temp_transaction_id'] ?? ''); ?>" aria-describedby="temp_transaction_id_error temp_payment_note" required>
                                            <small id="temp_payment_note" class="form-text text-muted">This reference is submitted for manual payment verification; entering it does not verify payment.</small>
                                            <span id="temp_transaction_id_error" class="field-error text-center" role="alert"><?php echo htmlspecialchars($transactionErr); ?></span>
                                        </div>
                                    </div>
                                </div>

                                <div class="declaration-box mb-4">
                                    <h5 class="mb-3"><i class="fa fa-file-text-o theme-yellow mr-2"></i>Declaration</h5>
                                    <p class="text-muted mb-3" style="font-size: 0.95rem; line-height: 1.6;">
                                        I hereby apply for membership of the Mahatma Gandhi University Library.
                                        I declare that the information furnished above is true and correct to the
                                        best of my knowledge. I agree to abide by all the rules and regulations of
                                        the University Library and undertake to follow the instructions issued by
                                        the library authorities from time to time.
                                    </p>
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input" id="temp_declaration" name="declaration" <?php echo !empty($_POST['declaration']) ? 'checked' : ''; ?> required>
                                        <label class="custom-control-label font-weight-bold" for="temp_declaration">I accept the declaration</label>
                                        <span id="temp_declaration_error" class="field-error" role="alert"><?php echo htmlspecialchars($declarationErr); ?></span>
                                    </div>
                                </div>

                                <div class="text-center mt-5">
                                    <button type="submit" class="btn btn-theme-yellow btn-lg px-5 py-3 rounded-pill font-weight-bold shadow-sm" data-submit-button>
                                        <i class="fa fa-paper-plane mr-2"></i><span class="submit-label">Submit Application</span>
                                    </button>
                                </div>
                            </div>
                            <!-- /Temporary Form -->

                            <!-- Permanent Form -->
                            <div id="permanentForm" style="display:none;" class="animated fadeIn">
                                <h4 class="mb-4 pb-2" style="border-bottom: 2px solid #eee;"><i class="fa fa-certificate theme-yellow mr-2"></i><span id="membershipDetailsTitle">Membership Details</span></h4>

                                <div class="row">
                                    <div class="col-md-6 form-group">
                                        <label>Membership Category</label>
                                        <input type="text" id="membershipCategoryDisplay" class="form-control" value="<?php echo htmlspecialchars($membership_type !== 'Temporary' ? $membership_type : ''); ?>" readonly>
                                        <input type="hidden" name="category" value="<?php echo htmlspecialchars($membership_type !== 'Temporary' ? $membership_type : ''); ?>">
                                        <?php if($categoryErr): ?><span class="error"><?php echo $categoryErr; ?></span><?php endif; ?>
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label>Name (in Capital Letters)</label>
                                        <input type="text" name="name" class="form-control text-uppercase" oninput="this.value=this.value.toUpperCase()" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" required>
                                        <?php if($nameErr): ?><span class="error"><?php echo $nameErr; ?></span><?php endif; ?>
                                    </div>
                                </div>

                                <div class="row" id="personalIdentityRow">
                                    <div class="col-md-6 form-group">
                                        <label>Date of Birth</label>
                                        <input type="date" name="dob" class="form-control" value="<?php echo htmlspecialchars($_POST['dob'] ?? ''); ?>" required>
                                        <?php if($dobErr): ?><span class="error"><?php echo $dobErr; ?></span><?php endif; ?>
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label>Gender</label>
                                        <select name="gender" class="form-control custom-select" required>
                                            <option value="">Select</option>
                                            <option <?php echo (($_POST['gender'] ?? '') == 'Male') ? 'selected' : ''; ?>>Male</option>
                                            <option <?php echo (($_POST['gender'] ?? '') == 'Female') ? 'selected' : ''; ?>>Female</option>
                                            <option <?php echo (($_POST['gender'] ?? '') == 'Other') ? 'selected' : ''; ?>>Other</option>
                                        </select>
                                        <?php if($genderErr): ?><span class="error"><?php echo $genderErr; ?></span><?php endif; ?>
                                    </div>
                                </div>

                                <div class="row" id="academicFieldsRow">
                                    <div class="col-md-6 form-group">
                                        <label>Educational Qualification</label>
                                        <input type="text" name="qualification" class="form-control" placeholder="eg: BSc/MSc/BA/Staff" value="<?php echo htmlspecialchars($_POST['qualification'] ?? ''); ?>" required>
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label>Course / Programme</label>
                                        <input type="text" name="course" class="form-control" value="<?php echo htmlspecialchars($_POST['course'] ?? ''); ?>" required>
                                        <?php if($courseErr): ?><span class="error"><?php echo $courseErr; ?></span><?php endif; ?>
                                    </div>
                                </div>

                                <div class="form-group" id="departmentGroup">
                                    <label for="department">Select Department / School</label>
                                    <select name="department" id="department" class="form-control custom-select" onchange="toggleOtherDepartment()" required>
                                        <option value="">-- Select Department --</option>
                                        <?php
                                        $departments = [
                                            "School of Behavioural Sciences", "School of Biosciences", "School of Chemical Sciences",
                                            "School of Computer Sciences", "School of Distance Education", "School of Environmental Sciences",
                                            "School of Gandhian Thought and Development Studies", "School of International Relations and Politics",
                                            "School of Indian Legal Thought", "School of Letters", "School of Management and Business Studies",
                                            "School of Pure and Applied Physics", "School of Pedagogical Sciences", "School of Social Sciences",
                                            "School of Tourism Studies", "School of Physical Education and Sports Sciences",
                                            "Department of Lifelong Learning and Extension", "Department of Printing and Publishing",
                                            "School of Mathematics and Statistics", "School of Artificial Intelligence and Robotics",
                                            "School of Nanoscience and Nanotechnology", "School of Energy Materials", "School of Food Science and Technology",
                                            "School of Data Analytics", "School of Gender Studies", "School of Polymer Science and Technology",
                                            "Department of Geology", "K. N. Raj School of Economics", "Institute for Integrated Programmes and Research in Basic Sciences",
                                            "Institute for Multidisciplinary Programmes in Social Sciences", "others"
                                        ];
                                        foreach($departments as $dept) {
                                            $selected = (($_POST['department'] ?? '') == $dept) ? 'selected' : '';
                                            echo "<option value=\"$dept\" $selected>$dept</option>";
                                        }
                                        ?>
                                    </select>
                                    <?php if($departmentErr): ?><span class="error"><?php echo $departmentErr; ?></span><?php endif; ?>
                                </div>
                                <div class="form-group" id="otherDepartmentBox" style="display:none;">
                                    <label>Please Specify Department</label>
                                    <input type="text" name="other_department" class="form-control" placeholder="Enter Department Name" value="<?php echo htmlspecialchars($_POST['other_department'] ?? ''); ?>">
                                </div>

                                <div class="form-group" id="universityGroup" style="display:none;">
                                    <label>University</label>
                                    <input type="text" name="university" class="form-control" value="<?php echo htmlspecialchars($_POST['university'] ?? ''); ?>">
                                </div>

                                <div class="row" id="institutionalAddressGroup">
                                    <div class="col-md-6 form-group">
                                        <label id="institutionAddressLabel">Institution Address</label>
                                        <textarea name="institutional_address" class="form-control" rows="3" required><?php echo htmlspecialchars($_POST['institutional_address'] ?? ''); ?></textarea>
                                    </div>
                                    <div class="col-md-6 form-group" id="communicationAddressGroup">
                                        <label>Communication Address</label>
                                        <textarea name="communication_address" class="form-control" rows="3" required><?php echo htmlspecialchars($_POST['communication_address'] ?? ''); ?></textarea>
                                    </div>
                                </div>

                                <div class="form-group" id="permanentAddressGroup">
                                    <label>Permanent Address</label>
                                    <div class="row">
                                        <div class="col-md-3" id="permanentHouseGroup"><input type="text" name="permanent_house_name" class="form-control mb-2" placeholder="House name" value="<?php echo htmlspecialchars($_POST['permanent_house_name'] ?? ''); ?>" required></div>
                                        <div class="col-md-3"><input type="text" name="permanent_place" class="form-control mb-2" placeholder="Place" value="<?php echo htmlspecialchars($_POST['permanent_place'] ?? ''); ?>" required></div>
                                        <div class="col-md-3"><input type="text" name="permanent_district" class="form-control mb-2" placeholder="District" value="<?php echo htmlspecialchars($_POST['permanent_district'] ?? ''); ?>" required></div>
                                        <div class="col-md-3"><input type="text" name="permanent_pincode" class="form-control mb-2" placeholder="PIN code" value="<?php echo htmlspecialchars($_POST['permanent_pincode'] ?? ''); ?>" maxlength="6" pattern="[0-9]{6}" required></div>
                                    </div>
                                    <?php if($addressErr): ?><span class="error"><?php echo $addressErr; ?></span><?php endif; ?>
                                </div>

                                <div class="form-group mb-4" id="durationGroup" style="display:none;">
                                    <label>Duration of Course</label>
                                    <input type="text" name="duration" class="form-control" value="<?php echo htmlspecialchars($_POST['duration'] ?? ''); ?>">
                                </div>
                                <div class="form-group mb-4" id="purposeGroup">
                                    <label>Purpose of Membership</label>
                                    <textarea name="purpose_of_membership" class="form-control" rows="2" required><?php echo htmlspecialchars($_POST['purpose_of_membership'] ?? ''); ?></textarea>
                                </div>

                                <div class="row" id="contactDetailsRow">
                                    <div class="col-md-6 form-group">
                                        <label for="phone">Phone</label>
                                        <div class="phone-control">
                                            <input type="tel" id="phone" name="phone" class="form-control" inputmode="numeric" maxlength="15" minlength="6" pattern="[0-9]{6,15}" placeholder="Mobile number" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" required>
                                            <input type="hidden" name="country_code" id="country_code" value="<?php echo htmlspecialchars($_POST['country_code'] ?? '+91'); ?>">
                                        </div>
                                        <span class="field-validation-message">Enter 6 to 15 digits after the selected country code.</span>
                                        <?php if($phoneErr): ?><span class="error"><?php echo $phoneErr; ?></span><?php endif; ?>
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label>Email</label>
                                        <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                                        <?php if($emailErr): ?><span class="error"><?php echo $emailErr; ?></span><?php endif; ?>
                                    </div>
                                </div>

                                <div class="row" id="personalDetailsRow">
                                    <div class="col-md-3 form-group">
                                        <label>Place</label>
                                        <input type="text" name="place" class="form-control" value="<?php echo htmlspecialchars($_POST['place'] ?? ''); ?>" required>
                                    </div>
                                    <div class="col-md-3 form-group">
                                        <label>Blood Group</label>
                                        <select name="blood_group" class="form-control custom-select" required>
                                            <option value="">Select</option>
                                            <?php
                                            $bloods = ["A+", "A-", "B+", "B-", "AB+", "AB-", "O+", "O-"];
                                            foreach($bloods as $b) {
                                                $selected = (($_POST['blood_group'] ?? '') == $b) ? 'selected' : '';
                                                echo "<option value=\"$b\" $selected>$b</option>";
                                            }
                                            ?>
                                        </select>
                                    </div>
                                    <div class="col-md-3 form-group">
                                        <label>Guardian Name</label>
                                        <input type="text" name="guardian" class="form-control" value="<?php echo htmlspecialchars($_POST['guardian'] ?? ''); ?>" required>
                                    </div>
                                    <div class="col-md-3 form-group">
                                        <label for="guardian_phone">Guardian Phone</label>
                                        <div class="phone-control">
                                            <input type="tel" id="guardian_phone" name="guardian_phone" class="form-control" inputmode="numeric" maxlength="15" minlength="6" pattern="[0-9]{6,15}" placeholder="Guardian mobile number" value="<?php echo htmlspecialchars($_POST['guardian_phone'] ?? ''); ?>" required>
                                            <input type="hidden" name="guardian_country_code" id="guardian_country_code" value="<?php echo htmlspecialchars($_POST['guardian_country_code'] ?? '+91'); ?>">
                                        </div>
                                        <span class="field-validation-message">Enter 6 to 15 digits after the selected country code.</span>
                                        <?php if($guardianPhoneErr): ?><span class="error"><?php echo $guardianPhoneErr; ?></span><?php endif; ?>
                                    </div>
                                </div>

                                <div class="card bg-light border-0 mb-4 mt-3">
                                    <div class="card-body text-center p-4">
                                        <h5 class="mb-3"><i class="fa fa-qrcode theme-yellow mr-2"></i>MGU Library UPI Payment</h5>
                                        <img src="img/upi.jpeg" alt="UPI QR Code" class="img-fluid rounded shadow-sm mb-3" style="max-width:200px;">
                                        <p class="text-muted mb-4">Scan the QR code and complete the payment.</p>
                                       
                                        <div class="form-group text-left mb-0">
                                            <label>Enter Transaction ID</label>
                                            <input type="text" name="transaction_id" class="form-control form-control-lg text-center" value="<?php echo htmlspecialchars($_POST['transaction_id'] ?? ''); ?>" required>
                                            <?php if($transactionErr): ?><span class="error text-center"><?php echo $transactionErr; ?></span><?php endif; ?>
                                        </div>
                                        <div class="form-group text-left mt-3">
                                            <label>Transaction Date</label>
                                            <input type="date" name="transaction_date" class="form-control" value="<?php echo htmlspecialchars($_POST['transaction_date'] ?? ''); ?>" required>
                                        </div>
                                        <div class="form-group text-left mt-3">
                                            <label>Upload Payment Receipt</label>
                                            <input type="file" name="payment_receipt" class="form-control-file" accept="application/pdf,image/jpeg,image/png" required>
                                            <?php if($documentErr): ?><span class="error"><?php echo $documentErr; ?></span><?php endif; ?>
                                        </div>
                                    </div>
                                </div>

                                <h5 class="mb-4 pb-2" style="border-bottom: 2px solid #eee;"><i class="fa fa-upload theme-yellow mr-2"></i>Upload Documents</h5>
                                <div class="form-group mb-4" id="generalRecommendationGroup">
                                    <label id="generalRecommendationLabel">Recommendation Letter From HoD</label>
                                    <div class="custom-file">
                                        <input type="file" class="custom-file-input" name="recommendation" id="recFile" accept="application/pdf,image/jpeg,image/png">
                                        <label class="custom-file-label" for="recFile">Choose file...</label>
                                    </div>
                                </div>
                                <div id="facultyOptions" class="form-group" style="display:none;">
                                    <label>Staff Type</label>
                                    <select name="faculty_status" class="form-control">
                                        <option value="">Select</option>
                                        <option value="Permanent Staff" <?php echo (($_POST['faculty_status'] ?? '') === 'Permanent Staff') ? 'selected' : ''; ?>>Permanent Staff</option>
                                        <option value="Contract Staff" <?php echo (($_POST['faculty_status'] ?? '') === 'Contract Staff') ? 'selected' : ''; ?>>Contract Staff</option>
                                    </select>
                                </div>
                                <div id="specialDocuments" class="mb-4" style="display:none;">
                                    <div id="appointmentDocument" class="form-group">
                                        <label>Appointment Order Copy (Contract Staff)</label>
                                        <input type="file" name="appointment_order" class="form-control-file" accept="application/pdf,image/jpeg,image/png">
                                    </div>
                                    <div id="graduateDocument" class="form-group">
                                        <label>Gazetted Officer / University Staff Recommendation</label>
                                        <input type="file" name="graduate_recommendation" class="form-control-file" accept="application/pdf,image/jpeg,image/png">
                                    </div>
                                    <div id="researchDocuments" class="form-group">
                                        <label>Principal Recommendation Letter</label>
                                        <input type="file" name="principal_recommendation" class="form-control-file" accept="application/pdf,image/jpeg,image/png">
                                        <label class="mt-3">Guide Recommendation Letter</label>
                                        <input type="file" name="guide_recommendation" class="form-control-file" accept="application/pdf,image/jpeg,image/png">
                                    </div>
                                    <div id="nonTeachingDocument" class="form-group">
                                        <label>DR/AR Recommendation Letter</label>
                                        <input type="file" name="dr_ar_recommendation" class="form-control-file" accept="application/pdf,image/jpeg,image/png">
                                    </div>
                                    <div id="daspDocument" class="form-group">
                                        <label>DASP Recommendation Letter</label>
                                        <input type="file" name="dasp_recommendation" class="form-control-file" accept="application/pdf,image/jpeg,image/png">
                                    </div>
                                </div>

                                <div class="row mb-4" id="personalDocumentsRow">
                                    <div class="col-md-6 form-group">
                                        <label>Passport Size Photo (jpeg/png)</label>
                                        <div class="custom-file">
                                            <input type="file" class="custom-file-input" name="photo" id="photoFile" accept="image/jpeg, image/png" required>
                                            <label class="custom-file-label" for="photoFile">Choose photo...</label>
                                        </div>
                                        <?php if($photoErr): ?><span class="error"><?php echo $photoErr; ?></span><?php endif; ?>
                                    </div>

                                    <div class="col-md-6 form-group">
                                        <label>Signature</label>
                                        <div class="custom-file">
                                            <input type="file" class="custom-file-input" name="signature" id="sigFile" accept="image/jpeg,image/png" required>
                                            <label class="custom-file-label" for="sigFile">Choose signature...</label>
                                        </div>
                                        <?php if($signatureErr): ?><span class="error"><?php echo $signatureErr; ?></span><?php endif; ?>
                                    </div>
                                </div>

                                <div class="declaration-box mb-4">
                                    <h5 class="mb-3"><i class="fa fa-file-text-o theme-yellow mr-2"></i>Declaration</h5>
                                    <p class="text-muted mb-3" style="font-size: 0.95rem; line-height: 1.6;">
                                        I hereby apply for membership of the Mahatma Gandhi University Library.
                                        I declare that the information furnished above is true and correct to the
                                        best of my knowledge. I agree to abide by all the rules and regulations of
                                        the University Library and undertake to follow the instructions issued by
                                        the library authorities from time to time.
                                    </p>
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input" id="perm_declaration" name="declaration" <?php echo !empty($_POST['declaration']) ? 'checked' : ''; ?> required>
                                        <label class="custom-control-label font-weight-bold" for="perm_declaration">I accept the declaration</label>
                                        <?php if($declarationErr): ?><span class="error"><?php echo $declarationErr; ?></span><?php endif; ?>
                                    </div>
                                </div>

                                <div class="text-center mt-5">
                                    <button type="submit" class="btn btn-theme-yellow btn-lg px-5 py-3 rounded-pill font-weight-bold shadow-sm">
                                        <i class="fa fa-paper-plane mr-2"></i>Submit Application
                                    </button>
                                </div>
                            </div>
                            <!-- /Permanent Form -->

                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="success-popup-overlay" id="successPopup" role="dialog" aria-modal="true" aria-labelledby="successPopupTitle" aria-hidden="true">
    <div class="success-popup-modal" tabindex="-1">
        <div class="success-popup-content">
            <div class="success-popup-icon">
                <i class="fa fa-check"></i>
            </div>
            <h3 class="success-popup-title" id="successPopupTitle"><?php echo htmlspecialchars($success_popup_title); ?></h3>
            <p class="success-popup-message"><?php echo htmlspecialchars($success_popup_message); ?></p>
            <?php if ($submitted_application_id > 0): ?>
                <a href="membership_status.php?membership_reference=<?php echo $submitted_application_id; ?>" class="btn btn-theme-yellow btn-sm mb-2">Check Application Status</a>
            <?php endif; ?>
            <p class="success-popup-subtext">Keep the application ID and use it with your date of birth to check status.</p>
            <button type="button" class="btn btn-theme-yellow btn-sm" id="successPopupClose">OK</button>
        </div>
    </div>
</div>

<script>
var shouldShowSuccessPopup = <?php echo $show_success_popup ? 'true' : 'false'; ?>;

function toggleMembershipForm() {
    var type = document.getElementById("membershipType").value;
    var tempForm = document.getElementById("temporaryForm");
    var permForm = document.getElementById("permanentForm");

    if (type === "Temporary") {
        tempForm.style.display = "block";
        permForm.style.display = "none";
       
        toggleRequired(permForm, false);
        toggleRequired(tempForm, true);
       
    } else if (type !== "") {
        tempForm.style.display = "none";
        permForm.style.display = "block";
       
        toggleRequired(tempForm, false);
        toggleRequired(permForm, true);
        updateMembershipFields(type);
    } else {
        tempForm.style.display = "none";
        permForm.style.display = "none";
    }

}

function showSelectedMembershipForm(type) {
    var tempForm = document.getElementById("temporaryForm");
    var permanentForm = document.getElementById("permanentForm");

    if (!tempForm || !permanentForm) {
        return;
    }

    var showTemporary = type === "Temporary";
    var showPermanent = type !== "" && !showTemporary;

    function setSectionEnabled(section, enabled) {
        section.querySelectorAll('input, select, textarea').forEach(function(input) {
            input.disabled = !enabled;
        });
    }

    tempForm.style.display = showTemporary ? "block" : "none";
    permanentForm.style.display = showPermanent ? "block" : "none";
    tempForm.hidden = !showTemporary;
    permanentForm.hidden = !showPermanent;
    setSectionEnabled(tempForm, showTemporary);
    setSectionEnabled(permanentForm, showPermanent);

    toggleRequired(tempForm, showTemporary);
    toggleRequired(permanentForm, showPermanent);

    if (showPermanent) {
        updateMembershipFields(type);
    }
}

function updateMembershipFields(type) {
    var graduate = type === "Graduate Membership";
    var institutional = type === "Institutional Membership";
    var departmentGroup = document.getElementById("departmentGroup");
    var universityGroup = document.getElementById("universityGroup");
    var institutionalGroup = document.getElementById("institutionalAddressGroup");
    var specialDocuments = document.getElementById("specialDocuments");
    var facultyOptions = document.getElementById("facultyOptions");
    var durationGroup = document.getElementById("durationGroup");
    var category = type;
    var categoryDisplay = document.getElementById("membershipCategoryDisplay");
    var detailsTitle = document.getElementById("membershipDetailsTitle");
    var personalGroups = ["personalIdentityRow", "academicFieldsRow", "personalDetailsRow", "purposeGroup", "personalDocumentsRow"];

    if (categoryDisplay) categoryDisplay.value = type;
    if (detailsTitle) detailsTitle.textContent = type ? type + " Details" : "Membership Details";

    if (departmentGroup) departmentGroup.style.display = graduate || institutional ? "none" : "block";
    var otherDepartmentBox = document.getElementById("otherDepartmentBox");
    if (otherDepartmentBox) {
        otherDepartmentBox.style.display = institutional ? "none" : (document.getElementById("department") && document.getElementById("department").value === "others" ? "block" : "none");
        otherDepartmentBox.querySelectorAll("input").forEach(function(input) { input.disabled = institutional || !document.getElementById("department") || document.getElementById("department").value !== "others"; });
    }
    if (universityGroup) universityGroup.style.display = graduate ? "block" : "none";
    if (institutionalGroup) institutionalGroup.style.display = institutional ? "flex" : (graduate ? "none" : "flex");
    var communicationGroup = document.getElementById("communicationAddressGroup");
    if (communicationGroup) communicationGroup.style.display = institutional || graduate ? "none" : "block";
    if (facultyOptions) facultyOptions.style.display = category === "Faculty Membership" ? "block" : "none";
    if (durationGroup) durationGroup.style.display = category === "DASP Membership" ? "block" : "none";
    if (specialDocuments) specialDocuments.style.display = "block";
    if (departmentGroup) departmentGroup.querySelectorAll('input, select, textarea').forEach(function(input) { input.disabled = graduate || institutional; });
    if (universityGroup) universityGroup.querySelectorAll('input, select, textarea').forEach(function(input) { input.disabled = !graduate; });
    if (institutionalGroup) institutionalGroup.querySelectorAll('input, select, textarea').forEach(function(input) { input.disabled = graduate; });
    if (facultyOptions) facultyOptions.querySelectorAll('input, select, textarea').forEach(function(input) { input.disabled = category !== "Faculty Membership"; });
    if (durationGroup) durationGroup.querySelectorAll('input, select, textarea').forEach(function(input) { input.disabled = category !== "DASP Membership"; });
    personalGroups.forEach(function (id) {
        var group = document.getElementById(id);
        if (!group) return;
        group.style.display = institutional ? "none" : "";
        group.querySelectorAll("input, select, textarea").forEach(function (input) {
            input.disabled = institutional;
        });
    });
    if (!institutional) toggleRequired(document.getElementById("permanentForm"), true);
    document.querySelectorAll("#specialDocuments input").forEach(function(input) {
        input.removeAttribute("required");
        input.disabled = true;
    });
    document.querySelectorAll("#institutionalAddressGroup input, #institutionalAddressGroup textarea").forEach(function(input) {
        input.removeAttribute("required");
    });
    var universityInput = document.querySelector("input[name='university']");
    if (universityInput) universityInput.required = graduate;
    var durationInput = document.querySelector("input[name='duration']");
    if (durationInput) durationInput.required = category === "DASP Membership";
    var facultyStatus = document.querySelector("select[name='faculty_status']");
    if (facultyStatus) facultyStatus.required = category === "Faculty Membership";
    if (!graduate && !institutional) {
        document.querySelectorAll("#institutionalAddressGroup textarea").forEach(function(input) {
            input.required = true;
        });
    }
    if (institutional) {
        var institutionAddress = document.querySelector("#institutionalAddressGroup textarea[name='institutional_address']");
        if (institutionAddress) institutionAddress.required = true;
    }
    var generalRecommendation = document.querySelector("input[name='recommendation']");
    if (generalRecommendation) generalRecommendation.required = true;
    if (institutional) {
        personalGroups.forEach(function (id) {
            var group = document.getElementById(id);
            if (!group) return;
            group.querySelectorAll("input, select, textarea").forEach(function (input) {
                input.removeAttribute("required");
            });
        });
    }
    var houseGroup = document.getElementById("permanentHouseGroup");
    if (houseGroup) {
        houseGroup.style.display = institutional ? "none" : "block";
        houseGroup.querySelectorAll("input").forEach(function (input) {
            input.disabled = institutional;
            input.required = !institutional;
        });
    }
    var recommendationLabel = document.getElementById("generalRecommendationLabel");
    if (recommendationLabel) recommendationLabel.textContent = institutional ? "Recommendation Letter From Principal" : "Recommendation Letter From HoD";
    var nameInput = document.querySelector("input[name='name']");
    if (nameInput && nameInput.previousElementSibling) nameInput.previousElementSibling.textContent = institutional ? "Name of Institution" : "Name (in Capital Letters)";

    ["appointmentDocument", "graduateDocument", "researchDocuments", "nonTeachingDocument", "daspDocument"].forEach(function(id) {
        var element = document.getElementById(id);
        if (element) element.style.display = "none";
    });
    var documentMap = {
        "Faculty Membership": "appointmentDocument",
        "Graduate Membership": "graduateDocument",
        "Research Scholar Membership": "researchDocuments",
        "Non-Teaching Staff Membership": "nonTeachingDocument",
        "DASP Membership": "daspDocument"
    };
    if (documentMap[category]) {
        var activeDocument = document.getElementById(documentMap[category]);
        activeDocument.style.display = "block";
        activeDocument.querySelectorAll("input").forEach(function(input) {
            input.disabled = false;
            input.required = category !== "Faculty Membership";
        });
        if (category === "Faculty Membership") {
            var appointment = activeDocument.querySelector("input[name='appointment_order']");
            if (appointment) appointment.required = document.querySelector("select[name='faculty_status']").value === "Contract Staff";
        }
    }
}

function toggleRequired(container, isRequired) {
    var inputs = container.querySelectorAll('input, select, textarea');
    inputs.forEach(function(input) {
        if (input.type !== 'hidden' && input.name !== 'other_department' && input.name !== 'temp_institution') {
            if(isRequired && !input.classList.contains('not-required')){
                 input.setAttribute('required', 'required');
            } else {
                 input.removeAttribute('required');
            }
        }
    });
}

function toggleOtherDepartment() {
    var dept = document.getElementById("department").value;
    var otherBox = document.getElementById("otherDepartmentBox");
    var otherInput = document.querySelector("input[name='other_department']");
    var type = document.getElementById("membershipType").value;
    if (dept === "others" && type !== "Institutional Membership" && type !== "Graduate Membership") {
        otherBox.style.display = "block";
        otherInput.setAttribute('required', 'required');
        otherInput.disabled = false;
    } else {
        otherBox.style.display = "none";
        otherInput.removeAttribute('required');
        otherInput.disabled = true;
        otherInput.value = '';
    }
}

function showSuccessPopupAndRefresh() {
    var successPopup = document.getElementById('successPopup');

    if (!shouldShowSuccessPopup || !successPopup) {
        return;
    }

    successPopup.classList.add('show');
    successPopup.setAttribute('aria-hidden', 'false');
    var modal = successPopup.querySelector('.success-popup-modal');
    if (modal) modal.focus();
}

document.addEventListener('DOMContentLoaded', function () {
    var fileInputs = document.querySelectorAll('.custom-file-input');
    fileInputs.forEach(function(input) {
        input.addEventListener('change', function(e) {
            var fileName = e.target.files[0] ? e.target.files[0].name : 'Choose file...';
            var label = e.target.nextElementSibling;
            if(label) label.innerText = fileName;
        });
    });

    showSelectedMembershipForm(document.getElementById("membershipType").value);
    var facultyStatus = document.querySelector("select[name='faculty_status']");
    if (facultyStatus) {
        facultyStatus.addEventListener("change", function() {
            var appointment = document.querySelector("input[name='appointment_order']");
            if (appointment) appointment.required = this.value === "Contract Staff";
        });
    }
    if(document.getElementById("department") && document.getElementById("department").value) {
        toggleOtherDepartment();
    }

    showSuccessPopupAndRefresh();

    var successClose = document.getElementById('successPopupClose');
    if (successClose) {
        successClose.addEventListener('click', function () {
            var popup = document.getElementById('successPopup');
            popup.classList.remove('show');
            popup.setAttribute('aria-hidden', 'true');
            history.replaceState({}, document.title, 'membership_form.php');
        });
    }

    var requiredFields = document.querySelectorAll('form [required]');
    requiredFields.forEach(function (field) {
        var label = null;
        var fieldId = field.getAttribute('id');
        if (fieldId) {
            label = document.querySelector('label[for="' + fieldId + '"]');
        }
        if (!label) {
            label = field.closest('label');
        }
        if (!label) {
            var previous = field.previousElementSibling;
            if (previous && previous.tagName && previous.tagName.toLowerCase() === 'label') {
                label = previous;
            }
        }
        if (label && !label.querySelector('.required-indicator') && !label.classList.contains('custom-control-label')) {
            var mark = document.createElement('span');
            mark.className = 'required-indicator';
            mark.textContent = ' *';
            mark.style.color = '#dc3545';
            mark.setAttribute('aria-hidden', 'true');
            label.appendChild(mark);
        }
    });

    var phoneConfigurations = [
        { input: document.getElementById('temp_phone'), country: document.getElementById('temp_country_code') },
        { input: document.getElementById('phone'), country: document.getElementById('country_code') },
        { input: document.getElementById('guardian_phone'), country: document.getElementById('guardian_country_code') }
    ];
    var phoneInstances = [];
    phoneConfigurations.forEach(function (config) {
        if (!config.input || !window.intlTelInput) return;
        var instance = window.intlTelInput(config.input, {
            initialCountry: 'in',
            separateDialCode: true,
            preferredCountries: ['in', 'us', 'gb', 'ae'],
            utilsScript: 'https://cdn.jsdelivr.net/npm/intl-tel-input@18.1.1/build/js/utils.js'
        });
        phoneInstances.push({ config: config, instance: instance });
        config.country.value = '+' + instance.getSelectedCountryData().dialCode;
        config.input.addEventListener('countrychange', function () {
            config.country.value = '+' + instance.getSelectedCountryData().dialCode;
            config.input.setCustomValidity('');
        });
    });

    function validateLocalPhone(input) {
        var digitsOnly = input.value.replace(/\D/g, '').slice(0, 15);
        input.value = digitsOnly;
        if (digitsOnly.length && (digitsOnly.length < 6 || digitsOnly.length > 15)) {
            input.setCustomValidity('Please enter 6 to 15 digits after the country code.');
        } else {
            input.setCustomValidity('');
        }
    }

    function initialisePhoneInput(config) {
        if (!config.input || !config.country) return;

        config.input.addEventListener('input', function () { validateLocalPhone(config.input); });
        config.country.addEventListener('change', function () { config.input.setCustomValidity(''); });
        validateLocalPhone(config.input);
    }

    phoneConfigurations.forEach(initialisePhoneInput);

    var membershipForm = document.getElementById('membershipApplicationForm');
    if (membershipForm) {
        var temporaryForm = document.getElementById('temporaryForm');
        var tempRules = {
            temp_name: function (value) {
                if (!value.trim()) return 'Name is required';
                return /^[\p{L}][\p{L} .'-]{1,149}$/u.test(value.trim()) ? '' : 'Enter a valid name using letters and name characters only';
            },
            temp_dob: function (value) {
                if (!value) return 'Date of birth is required';
                var date = new Date(value + 'T00:00:00');
                var today = new Date(); today.setHours(0, 0, 0, 0);
                return isNaN(date.getTime()) || date > today ? 'Date of birth cannot be in the future' : '';
            },
            temp_gender: function (value) { return value ? '' : 'Please select a gender'; },
            temp_category: function (value) { return value ? '' : 'Please select a category'; },
            temp_course: function (value) { return value.trim() ? '' : 'Designation / course is required'; },
            temp_institution: function (value) { return value.trim() ? '' : 'Institution is required'; },
            temp_phone: function (value) {
                var digits = value.replace(/\D/g, '');
                var code = document.getElementById('temp_country_code').value;
                if (!digits) return 'Telephone number is required';
                if (code === '+91') return /^[6-9]\d{9}$/.test(digits) ? '' : 'Please enter a valid 10-digit Indian mobile number';
                return /^\d{6,15}$/.test(digits) ? '' : 'Phone number must contain 6 to 15 digits';
            },
            temp_email: function (value) { return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(value.trim()) ? '' : 'Please enter a valid email address'; },
            temp_address: function (value) { return value.trim().length >= 10 ? '' : (value.trim() ? 'Residential address must be at least 10 characters' : 'Residential address is required'); },
            temp_purpose: function (value) { return value.trim() ? '' : 'Purpose of membership is required'; },
            temp_transaction_id: function (value) { return /^[A-Za-z0-9][A-Za-z0-9._-]{5,99}$/.test(value.trim()) ? '' : (value.trim() ? 'Enter a valid transaction ID (6–100 letters, numbers, . _ or -)' : 'Transaction ID is required'); },
            temp_declaration: function (_, field) { return field.checked ? '' : 'You must accept the declaration'; }
        };
        var uppercaseTempFields = ['temp_name', 'temp_course', 'temp_institution', 'temp_address'];

        function setTemporaryFieldState(field, message, showFeedback) {
            var error = document.getElementById(field.id + '_error');
            field.setCustomValidity(message);
            field.setAttribute('aria-invalid', message ? 'true' : 'false');
            field.classList.toggle('is-invalid', !!message && showFeedback);
            field.classList.toggle('is-valid', !message && showFeedback && field.type !== 'checkbox');
            if (error) error.textContent = showFeedback ? message : '';
            if (field.id === 'temp_phone') {
                var control = field.closest('.phone-control');
                if (control) control.classList.toggle('is-invalid', !!message && showFeedback);
            }
            return !message;
        }

        function validateTemporaryField(field, showFeedback) {
            if (!field || field.disabled || !tempRules[field.id]) return true;
            if (uppercaseTempFields.indexOf(field.id) !== -1) field.value = field.value.toUpperCase();
            if (field.id === 'temp_phone') field.value = field.value.replace(/\D/g, '').slice(0, 15);
            return setTemporaryFieldState(field, tempRules[field.id](field.value, field), showFeedback);
        }

        function validateTemporaryForm(force) {
            var valid = true;
            Object.keys(tempRules).forEach(function (id) {
                var field = document.getElementById(id);
                if (field && !validateTemporaryField(field, force || field.dataset.touched === 'true')) valid = false;
            });
            return valid;
        }

        var uppercasePermanentFields = ['name', 'qualification', 'course', 'department', 'other_department',
            'university', 'institutional_address', 'communication_address', 'permanent_house_name',
            'permanent_place', 'permanent_district', 'place', 'guardian'];
        uppercasePermanentFields.forEach(function (name) {
            var input = membershipForm.querySelector("[name='" + name + "']");
            if (!input) return;
            input.addEventListener('input', function () {
                var start = input.selectionStart;
                input.value = input.value.toUpperCase();
                if (typeof start === 'number') input.setSelectionRange(start, start);
                if (input.dataset.touched === 'true') validatePermanentField(input, true);
            });
        });

        function permanentErrorElement(field) {
            var error = field.parentNode.querySelector('.client-field-error');
            if (!error) {
                error = document.createElement('span');
                error.className = 'field-error client-field-error';
                error.setAttribute('role', 'alert');
                field.parentNode.appendChild(error);
            }
            return error;
        }

        function validatePermanentField(field, showFeedback) {
            if (!field || field.disabled) return true;
            var type = document.getElementById('membershipType').value;
            var institutional = type === 'Institutional Membership';
            var value = (field.value || '').trim();
            var message = '';
            if (field.required && !value && field.type !== 'file' && field.type !== 'checkbox') message = 'This field is required.';
            if (!message && field.type === 'checkbox' && field.required && !field.checked) message = 'Please accept the declaration before submitting your application.';
            if (!message && field.type === 'file' && field.required && (!field.files || !field.files.length)) message = 'Please upload the required document.';
            if (!message && field.name === 'name') {
                message = institutional
                    ? (value.length < 2 ? 'Institution name must be at least 2 characters.' : '')
                    : (/^[\p{L}][\p{L} .'-]{1,149}$/u.test(value) ? '' : 'Enter a valid name using letters and name characters only.');
            }
            if (!message && field.name === 'dob' && value) {
                var dob = new Date(value + 'T00:00:00');
                var today = new Date(); today.setHours(0, 0, 0, 0);
                if (isNaN(dob.getTime()) || dob > today) message = 'Date of birth cannot be in the future.';
            }
            if (!message && field.name === 'permanent_pincode' && value && !/^\d{6}$/.test(value)) message = 'PIN code must be 6 digits.';
            if (!message && (field.name === 'phone' || field.name === 'guardian_phone') && value) {
                var phoneDigits = value.replace(/\D/g, '');
                var phoneCode = document.getElementById(field.name === 'phone' ? 'country_code' : 'guardian_country_code').value;
                message = phoneCode === '+91'
                    ? (/^[6-9]\d{9}$/.test(phoneDigits) ? '' : 'Enter a valid 10-digit Indian mobile number.')
                    : (/^\d{6,15}$/.test(phoneDigits) ? '' : 'Phone number must contain 6 to 15 digits.');
            }
            if (!message && field.name === 'email' && value && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(value)) message = 'Please enter a valid email address.';
            if (!message && field.name === 'transaction_id' && value && !/^[A-Za-z0-9][A-Za-z0-9._-]{5,99}$/.test(value)) message = 'Enter a valid transaction ID.';
            if (!message && field.name === 'transaction_date' && value) {
                var paymentDate = new Date(value + 'T00:00:00');
                var paymentToday = new Date(); paymentToday.setHours(0, 0, 0, 0);
                if (isNaN(paymentDate.getTime()) || paymentDate > paymentToday) message = 'Transaction date cannot be in the future.';
            }
            field.setCustomValidity(message);
            field.setAttribute('aria-invalid', message ? 'true' : 'false');
            field.classList.toggle('is-invalid', !!message && showFeedback);
            var error = permanentErrorElement(field);
            error.textContent = showFeedback ? message : '';
            return !message;
        }

        function validatePermanentForm(force) {
            var valid = true;
            membershipForm.querySelectorAll('#permanentForm input, #permanentForm select, #permanentForm textarea').forEach(function (field) {
                if (!field.disabled && (force || field.dataset.touched === 'true') && !validatePermanentField(field, true)) valid = false;
            });
            return valid;
        }

        Object.keys(tempRules).forEach(function (id) {
            var field = document.getElementById(id);
            if (!field) return;
            field.addEventListener('blur', function () { field.dataset.touched = 'true'; validateTemporaryField(field, true); });
            field.addEventListener(field.type === 'checkbox' || field.tagName === 'SELECT' ? 'change' : 'input', function () {
                if (field.type === 'checkbox' || field.tagName === 'SELECT') field.dataset.touched = 'true';
                if (field.dataset.touched === 'true') validateTemporaryField(field, true);
            });

            membershipForm.querySelectorAll('#permanentForm input, #permanentForm select, #permanentForm textarea').forEach(function (field) {
                field.addEventListener('blur', function () {
                    field.dataset.touched = 'true';
                    validatePermanentField(field, true);
                });
                field.addEventListener(field.type === 'checkbox' || field.tagName === 'SELECT' || field.type === 'file' ? 'change' : 'input', function () {
                    if (field.type === 'checkbox' || field.tagName === 'SELECT' || field.type === 'file') field.dataset.touched = 'true';
                    if (field.dataset.touched === 'true') validatePermanentField(field, true);
                });
            });
            var existingError = document.getElementById(id + '_error');
            if (existingError && existingError.textContent.trim()) {
                field.dataset.touched = 'true';
                field.classList.add('is-invalid');
                field.setAttribute('aria-invalid', 'true');
            }
        });

        function showSubmissionError() {
            var notice = membershipForm.querySelector('.membership-form-alert');
            if (!notice) {
                notice = document.createElement('div');
                notice.className = 'alert alert-danger membership-form-alert';
                notice.setAttribute('role', 'alert');
                membershipForm.insertBefore(notice, membershipForm.firstChild.nextSibling);
            }
            notice.textContent = 'Please correct the highlighted fields before submitting your application.';
        }

        document.querySelectorAll('input[type="file"]').forEach(function (input) {
            input.addEventListener('change', function () {
                var file = input.files && input.files[0];
                var label = input.nextElementSibling && input.nextElementSibling.classList.contains('custom-file-label') ? input.nextElementSibling : null;
                var meta = input.parentNode.querySelector('.file-selection-meta');
                if (!meta) {
                    meta = document.createElement('div');
                    meta.className = 'file-selection-meta';
                    input.parentNode.appendChild(meta);
                }
                if (!file) { meta.textContent = ''; if (label) label.textContent = 'Choose file...'; input.setCustomValidity(''); return; }
                var validType = ['image/jpeg', 'image/png', 'application/pdf'].indexOf(file.type) !== -1;
                var validSize = file.size <= 5 * 1024 * 1024;
                if (!validType || !validSize) {
                    input.setCustomValidity(!validType ? 'Use a PDF, JPG, or PNG file.' : 'The file must not exceed 5 MB.');
                    meta.textContent = input.validationMessage;
                    input.classList.add('is-invalid');
                    return;
                }
                input.setCustomValidity(''); input.classList.remove('is-invalid');
                if (label) label.textContent = file.name;
                meta.textContent = file.name + ' (' + (file.size / 1024 / 1024).toFixed(2) + ' MB) ';
                var remove = document.createElement('button');
                remove.type = 'button'; remove.className = 'btn btn-link btn-sm'; remove.textContent = 'Remove';
                remove.addEventListener('click', function () { input.value = ''; input.dispatchEvent(new Event('change')); });
                meta.appendChild(remove);
            });
        });

        membershipForm.addEventListener('submit', function (event) {
            phoneConfigurations.forEach(function (config) {
                if (config.input && !config.input.disabled) validateLocalPhone(config.input);
            });

            membershipForm.classList.add('was-validated');
            var isTemporary = temporaryForm && !temporaryForm.hidden;
            var valid = isTemporary ? validateTemporaryForm(true) : validatePermanentForm(true);
            if (!valid || !membershipForm.checkValidity()) {
                event.preventDefault();
                showSubmissionError();
                var firstInvalid = membershipForm.querySelector(':invalid');
                if (firstInvalid) { firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' }); firstInvalid.focus(); }
                return;
            }
            var button = membershipForm.querySelector('[data-submit-button]');
            if (button) { button.disabled = true; button.setAttribute('aria-busy', 'true'); button.querySelector('.submit-label').textContent = 'Submitting…'; }
        });
    }

});
</script>
<?php include 'footer.php'; ?>
