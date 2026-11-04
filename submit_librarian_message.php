<?php
/**
 * Homepage "Ask a Librarian" form endpoint.
 *
 * This script deliberately emits no page markup. It follows the
 * Post/Redirect/Get pattern so a refresh can never submit the same message
 * again or leave the visitor on a partially-rendered contact page.
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/security.php';
require_once __DIR__ . '/config/contact_messages.php';
require_once __DIR__ . '/config/mail_helper.php';

function librarian_message_redirect(string $status): void
{
    header('Location: index.php?librarian_message=' . rawurlencode($status) . '#ask-a-librarian', true, 303);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    librarian_message_redirect('invalid_request');
}

mgu_require_form_csrf();
$retry_after = mgu_rate_limit_retry_after('ask-a-librarian', 8, 900);
if ($retry_after > 0) {
    librarian_message_redirect('rate_limited');
}

$name = mb_substr(trim(strip_tags((string) ($_POST['name'] ?? ''))), 0, 150);
$email = trim((string) ($_POST['email'] ?? ''));
$subject = mb_substr(trim(strip_tags((string) ($_POST['subject'] ?? ''))), 0, 255);
$message = mb_substr(trim((string) ($_POST['message'] ?? '')), 0, 5000);

if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $subject === '' || $message === '') {
    librarian_message_redirect('invalid');
}

try {
    $stored = store_contact_message($pdo, [
        'name' => mb_substr($name, 0, 150),
        'email' => mb_substr($email, 0, 190),
        'department' => '',
        'library_number' => '',
        'subject' => mb_substr($subject, 0, 255),
        'message' => $message,
    ]);
    if (!$stored) {
        librarian_message_redirect('failed');
    }
    mgu_rate_limit_record_attempt('ask-a-librarian', 900);
} catch (Throwable $exception) {
    error_log('Ask a Librarian message could not be stored: ' . $exception->getMessage());
    librarian_message_redirect('failed');
}

// Database storage is the source of truth. An SMTP failure must never hide a
// successfully submitted message from the admin inbox.
if (mail_is_configured()) {
    try {
        $config = get_mail_config();
        $plain_body = "New Ask a Librarian message\n\n"
            . "Name: {$name}\nEmail: {$email}\nSubject: {$subject}\n\n{$message}";
        $html_body = nl2br(htmlspecialchars($plain_body, ENT_QUOTES, 'UTF-8'));
        $mail_error = '';
        send_site_mail(
            $config['contact_to'],
            'Ask a Librarian - ' . mb_substr($subject, 0, 180),
            $html_body,
            $plain_body,
            $mail_error,
            $email,
            $name
        );
    } catch (Throwable $exception) {
        error_log('Ask a Librarian notification email failed: ' . $exception->getMessage());
    }
}

librarian_message_redirect('sent');
