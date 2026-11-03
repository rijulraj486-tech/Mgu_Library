<?php
/**
 * Homepage "Ask a Librarian" form endpoint.
 *
 * This script deliberately emits no page markup. It follows the
 * Post/Redirect/Get pattern so a refresh can never submit the same message
 * again or leave the visitor on a partially-rendered contact page.
 */
require_once __DIR__ . '/config/database.php';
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

$name = trim(strip_tags((string) ($_POST['name'] ?? '')));
$email = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_SANITIZE_EMAIL);
$subject = trim(strip_tags((string) ($_POST['subject'] ?? '')));
$message = trim((string) ($_POST['message'] ?? ''));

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
