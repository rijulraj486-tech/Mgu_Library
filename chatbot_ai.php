<?php
// Server-side AI endpoint for the MGU Library chatbot.

declare(strict_types=1);

require_once __DIR__ . '/config/session_helper.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Only POST requests are allowed.']);
    exit;
}

mgu_require_session();

$now = time();
$_SESSION['mgu_chatbot_hits'] = array_values(array_filter(
    $_SESSION['mgu_chatbot_hits'] ?? [],
    static fn ($timestamp) => is_int($timestamp) && $timestamp > $now - 60
));

if (count($_SESSION['mgu_chatbot_hits']) >= 30) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'error' => 'Please wait a moment before sending another message.']);
    exit;
}

$_SESSION['mgu_chatbot_hits'][] = $now;

$raw_body = file_get_contents('php://input');
$payload = json_decode((string) $raw_body, true);

if (!is_array($payload)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid JSON request.']);
    exit;
}

$message = trim((string) ($payload['message'] ?? ''));
$history = $payload['history'] ?? [];

if ($message === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Message is required.']);
    exit;
}

if (mb_strlen($message) > 1000) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Please keep your question under 1000 characters.']);
    exit;
}

$ai_config = require __DIR__ . '/config/ai.php';
$knowledge = require __DIR__ . '/config/chatbot_knowledge.php';
$api_key = trim((string) ($ai_config['api_key'] ?? ''));

/**
 * Find the most relevant public destination. This gives visitors a dependable
 * link even when the AI service is unavailable or chooses not to include one.
 */
function mgu_chatbot_best_page(string $message, array $pages): ?array
{
    $input = mb_strtolower(trim($message));
    $best = null;
    $best_score = 0;

    foreach ($pages as $page) {
        $score = 0;
        foreach (($page['keywords'] ?? []) as $keyword) {
            $keyword = mb_strtolower(trim((string) $keyword));
            if ($keyword === '') {
                continue;
            }
            if ($input === $keyword) {
                $score += 100;
            } elseif (mb_strpos($input, $keyword) !== false) {
                $score += 20 + mb_strlen($keyword);
            }
        }

        if ($score > 0) {
            $score += (int) ($page['priority'] ?? 0);
        }
        if ($score > $best_score) {
            $best = $page;
            $best_score = $score;
        }
    }

    return $best;
}

function mgu_chatbot_local_answer(string $message, ?array $page): string
{
    $input = mb_strtolower($message);

    if (mb_strpos($input, 'membership') !== false || mb_strpos($input, 'member') !== false) {
        return "MGU Library has membership for students, faculty, research scholars, non-teaching staff, graduates, DASP participants, and eligible institutions.\n\n"
            . "The Membership page has the eligibility, fees/deposits, required documents, access and borrowing details for every category. You can apply online or check an existing application there.";
    }

    if ($page !== null) {
        return $page['description'] ?? 'This page has the relevant library information and next steps.';
    }

    return 'I can help with MGU Library membership, services, e-resources, research support, rules, forms, hours, contact details, news, and events. Please rephrase your question or use the website search.';
}

$page_directory = [];
foreach (($knowledge['pages'] ?? []) as $page) {
    $page_directory[] = sprintf(
        '- %s | %s | %s | keywords: %s',
        $page['title'] ?? 'Page',
        $page['url'] ?? '',
        $page['description'] ?? '',
        implode(', ', $page['keywords'] ?? [])
    );
}
$navigation_page = mgu_chatbot_best_page($message, $knowledge['pages'] ?? []);

if ($api_key === '') {
    $answer = mgu_chatbot_local_answer($message, $navigation_page);
    if ($navigation_page !== null) {
        $answer .= "\n\nDirect link: [" . $navigation_page['title'] . "](" . $navigation_page['url'] . ')';
    }
    echo json_encode(['ok' => true, 'answer' => $answer]);
    exit;
}

$clean_history = [];
if (is_array($history)) {
    foreach (array_slice($history, -8) as $item) {
        if (!is_array($item)) {
            continue;
        }
        $role = (string) ($item['role'] ?? '');
        $content = trim((string) ($item['content'] ?? ''));
        if (!in_array($role, ['user', 'assistant'], true) || $content === '') {
            continue;
        }
        $clean_history[] = [
            'role' => $role,
            'content' => mb_substr($content, 0, 900),
        ];
    }
}

$site_context = <<<TEXT
You are the MGU Library Assistant for Mahatma Gandhi University Library, Priyadarsini Hills, Kottayam, Kerala 686560.
Answer clearly and helpfully using the verified facts and page directory below. The visitor wants both the answer and the exact page to continue. Whenever the question is about a website topic, end with one Markdown link in the form [Open the relevant page](relative-page.php). Use only URLs from this context. Do not claim live availability, current news, or a fee not explicitly supplied here.

Special membership rule: if the visitor asks "Membership" or asks about becoming a member, give a concise overview of the categories, direct them to the detailed membership page, and mention the separate apply and status pages when useful. Do not make up category requirements; the Membership page is authoritative.

Verified facts:
TEXT;

$site_context .= "\n" . implode("\n", $knowledge['facts'] ?? []);
$site_context .= "\n\nWebsite page directory:\n" . implode("\n", $page_directory);
$site_context .= "\n\nKeep answers concise, friendly, and practical. Use Markdown links only for the supplied URLs. Do not invent university policies, fees, dates, phone numbers, email addresses, or URLs.";

$conversation = [];
foreach ($clean_history as $item) {
    $conversation[] = ucfirst($item['role']) . ': ' . $item['content'];
}
$conversation[] = 'User: ' . $message;

$request_body = [
    'model' => (string) ($ai_config['model'] ?? 'gpt-5-mini'),
    'instructions' => $site_context,
    'input' => implode("\n", $conversation),
    'max_output_tokens' => (int) ($ai_config['max_output_tokens'] ?? 450),
];

$ch = curl_init('https://api.openai.com/v1/responses');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        'Authorization: Bearer ' . $api_key,
        'Content-Type: application/json',
    ],
    CURLOPT_POSTFIELDS => json_encode($request_body),
    CURLOPT_TIMEOUT => (int) ($ai_config['timeout'] ?? 25),
]);

$response_body = curl_exec($ch);
$curl_error = curl_error($ch);
$http_code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($response_body === false || $curl_error !== '') {
    http_response_code(502);
    echo json_encode(['ok' => false, 'error' => 'AI service connection failed.']);
    exit;
}

$response = json_decode((string) $response_body, true);

if ($http_code < 200 || $http_code >= 300 || !is_array($response)) {
    $api_error = is_array($response) ? (string) ($response['error']['message'] ?? 'AI service returned an error.') : 'AI service returned an invalid response.';
    http_response_code(502);
    echo json_encode(['ok' => false, 'error' => $api_error]);
    exit;
}

$answer = trim((string) ($response['output_text'] ?? ''));

if ($answer === '' && isset($response['output']) && is_array($response['output'])) {
    foreach ($response['output'] as $output_item) {
        if (!isset($output_item['content']) || !is_array($output_item['content'])) {
            continue;
        }
        foreach ($output_item['content'] as $content_item) {
            if (($content_item['type'] ?? '') === 'output_text' && isset($content_item['text'])) {
                $answer .= (string) $content_item['text'];
            }
        }
    }
    $answer = trim($answer);
}

if ($answer === '') {
    http_response_code(502);
    echo json_encode(['ok' => false, 'error' => 'AI service did not return an answer.']);
    exit;
}

// Always attach the best matching public page when the model did not include
// it. This makes navigation reliable for short requests such as “Membership”.
if ($navigation_page !== null) {
    $destination = (string) ($navigation_page['url'] ?? '');
    if ($destination !== '' && stripos($answer, $destination) === false) {
        $answer .= "\n\nDirect link: [" . $navigation_page['title'] . "](" . $destination . ')';
    }
}

echo json_encode([
    'ok' => true,
    'answer' => $answer,
]);
