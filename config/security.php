<?php

require_once __DIR__ . '/session_helper.php';

if (!function_exists('mgu_form_csrf_token')) {
    function mgu_form_csrf_token(): string
    {
        mgu_require_session();

        if (empty($_SESSION['mgu_form_csrf_token'])) {
            $_SESSION['mgu_form_csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['mgu_form_csrf_token'];
    }
}

if (!function_exists('mgu_require_form_csrf')) {
    function mgu_require_form_csrf(): void
    {
        $token = (string) ($_POST['csrf_token'] ?? '');
        if (empty($_SESSION['mgu_form_csrf_token']) || !hash_equals($_SESSION['mgu_form_csrf_token'], $token)) {
            http_response_code(403);
            exit('Invalid form request. Please refresh the page and try again.');
        }
    }
}

if (!function_exists('mgu_membership_submission_allowed')) {
    /** Lightweight per-session rate limit for public membership submissions. */
    function mgu_membership_submission_allowed(): bool
    {
        mgu_require_session();
        $now = time();
        $window = 15 * 60;
        $attempts = array_values(array_filter(
            $_SESSION['mgu_membership_submission_attempts'] ?? [],
            static fn ($time): bool => is_int($time) && $time > $now - $window
        ));
        if (count($attempts) >= 5) {
            $_SESSION['mgu_membership_submission_attempts'] = $attempts;
            return false;
        }
        $attempts[] = $now;
        $_SESSION['mgu_membership_submission_attempts'] = $attempts;
        return true;
    }
}

if (!function_exists('mgu_sanitize_rich_html')) {
    /**
     * The CMS stores formatted HTML. Keep a deliberately small allow-list so
     * administrator content cannot introduce executable browser code.
     */
    function mgu_sanitize_rich_html(string $html): string
    {
        if ($html === '' || !class_exists('DOMDocument')) {
            return $html;
        }

        $allowed_tags = array_flip(['a', 'abbr', 'article', 'b', 'blockquote', 'br', 'caption', 'code', 'col', 'colgroup', 'div', 'em', 'figcaption', 'figure', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'hr', 'i', 'img', 'li', 'ol', 'p', 'pre', 's', 'small', 'span', 'strong', 'sub', 'sup', 'table', 'tbody', 'td', 'tfoot', 'th', 'thead', 'tr', 'u', 'ul']);
        $dangerous_tags = array_flip(['script', 'style', 'iframe', 'object', 'embed', 'base', 'form', 'input', 'button', 'textarea', 'select', 'option', 'svg', 'math', 'link', 'meta']);
        $global_attributes = ['class', 'id', 'title'];
        $tag_attributes = [
            'a' => ['href', 'target', 'rel'],
            'img' => ['src', 'alt', 'width', 'height', 'loading'],
            'td' => ['colspan', 'rowspan'],
            'th' => ['colspan', 'rowspan'],
            'col' => ['span'],
        ];

        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<div id="mgu-sanitized-content">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $root = $document->getElementById('mgu-sanitized-content');
        if (!$root) {
            return '';
        }

        $sanitize_node = static function (DOMNode $node) use (&$sanitize_node, $allowed_tags, $dangerous_tags, $global_attributes, $tag_attributes): void {
            for ($child = $node->firstChild; $child !== null;) {
                $next = $child->nextSibling;
                if ($child instanceof DOMElement) {
                    $tag = strtolower($child->tagName);
                    if (isset($dangerous_tags[$tag])) {
                        $child->parentNode->removeChild($child);
                        $child = $next;
                        continue;
                    }
                    if (!isset($allowed_tags[$tag])) {
                        while ($child->firstChild) {
                            $child->parentNode->insertBefore($child->firstChild, $child);
                        }
                        $child->parentNode->removeChild($child);
                        $child = $next;
                        continue;
                    }

                    $allowed_attributes = array_merge($global_attributes, $tag_attributes[$tag] ?? []);
                    for ($i = $child->attributes->length - 1; $i >= 0; $i--) {
                        $attribute = $child->attributes->item($i);
                        $name = strtolower($attribute->name);
                        $value = trim($attribute->value);
                        $is_data_attribute = strncmp($name, 'data-', 5) === 0;
                        if (!in_array($name, $allowed_attributes, true) && !$is_data_attribute) {
                            $child->removeAttributeNode($attribute);
                            continue;
                        }
                        if (($name === 'href' || $name === 'src') && !preg_match('#^(?:https?://|mailto:|/|\./|\.\./|\#)#i', $value)) {
                            $child->removeAttributeNode($attribute);
                            continue;
                        }
                        if ($name === 'target' && !in_array($value, ['_blank', '_self'], true)) {
                            $child->removeAttributeNode($attribute);
                        }
                        if (in_array($name, ['width', 'height', 'colspan', 'rowspan', 'span'], true) && !ctype_digit($value)) {
                            $child->removeAttributeNode($attribute);
                        }
                    }
                    if ($tag === 'a' && $child->getAttribute('target') === '_blank') {
                        $child->setAttribute('rel', 'noopener noreferrer');
                    }
                    $sanitize_node($child);
                }
                $child = $next;
            }
        };
        $sanitize_node($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $document->saveHTML($child);
        }
        return $output;
    }
}

if (!function_exists('mgu_absolute_url')) {
    function mgu_absolute_url(string $path): string
    {
        $configured_url = rtrim((string) getenv('APP_URL'), '/');
        if ($configured_url !== '' && filter_var($configured_url, FILTER_VALIDATE_URL)) {
            return $configured_url . '/' . ltrim($path, '/');
        }

        $is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? '') === '443');
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        // Never reflect invalid host-header characters into emailed links.
        if (!preg_match('/^[A-Za-z0-9.-]+(?::[0-9]{1,5})?$/', $host)) {
            $host = 'localhost';
        }

        return ($is_https ? 'https' : 'http') . '://' . $host . '/' . ltrim($path, '/');
    }
}
