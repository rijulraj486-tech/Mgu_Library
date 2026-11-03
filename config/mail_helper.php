<?php
// config/mail_helper.php

require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;

if (!function_exists('get_mail_config')) {
    function get_mail_config()
    {
        static $config = null;
        if ($config === null) {
            $config = require __DIR__ . '/mail.php';
        }
        return $config;
    }
}

if (!function_exists('mail_is_configured')) {
    function mail_is_configured()
    {
        $config = get_mail_config();
        return !empty($config['host'])
            && !empty($config['port'])
            && !empty($config['username'])
            && !empty($config['password'])
            && !empty($config['from_address']);
    }
}

if (!function_exists('send_site_mail')) {
    function send_site_mail($to, $subject, $html_body, $plain_body, &$error_message = null, $reply_to = null, $reply_to_name = '', array $attachments = [])
    {
        if (empty($to) || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $error_message = 'Invalid recipient email address.';
            return false;
        }

        if (!mail_is_configured()) {
            $error_message = 'Mail service is not configured.';
            return false;
        }

        $config = get_mail_config();
        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host = $config['host'];
            $mail->SMTPAuth = true;
            $mail->Username = $config['username'];
            $mail->Password = $config['password'];
            $mail->Port = (int) $config['port'];
            $mail->CharSet = 'UTF-8';

            $encryption = strtolower(trim((string) ($config['encryption'] ?? 'tls')));
            if ($encryption === 'ssl' || $encryption === 'smtps') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            } elseif ($encryption === 'tls' || $encryption === 'starttls') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            } else {
                // Some internal SMTP relays do not use TLS. Do not silently
                // force STARTTLS for an explicitly configured plain relay.
                $mail->SMTPSecure = false;
                $mail->SMTPAutoTLS = false;
            }

            $mail->setFrom($config['from_address'], !empty($config['from_name']) ? $config['from_name'] : 'MGU Library Admin');
            if (!empty($reply_to) && filter_var($reply_to, FILTER_VALIDATE_EMAIL)) {
                $mail->addReplyTo($reply_to, $reply_to_name ?: '');
            }
            $mail->addAddress($to);

            foreach ($attachments as $attachment) {
                if (!is_array($attachment)) {
                    continue;
                }

                if (!empty($attachment['string']) && !empty($attachment['filename'])) {
                    $mail->addStringAttachment(
                        $attachment['string'],
                        $attachment['filename'],
                        'base64',
                        $attachment['mime'] ?? 'application/octet-stream'
                    );
                    continue;
                }

                if (!empty($attachment['path']) && is_string($attachment['path']) && file_exists($attachment['path'])) {
                    $mail->addAttachment(
                        $attachment['path'],
                        $attachment['filename'] ?? '',
                        PHPMailer::ENCODING_BASE64,
                        $attachment['mime'] ?? 'application/octet-stream'
                    );
                }
            }

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $html_body;
            $mail->AltBody = $plain_body;
            $mail->send();

            return true;
        } catch (Throwable $e) {
            $error_message = $e->getMessage();
            return false;
        }
    }
}
