<?php
/**
 * contact.php — JSON API endpoint for contact form submissions
 * Rate limit: 5 messages per hour per IP (session-based)
 */

declare(strict_types=1);

// Block PATH_INFO attacks
if (!empty($_SERVER['PATH_INFO']) || strpos($_SERVER['REQUEST_URI'] ?? '', '.php/') !== false) {
    http_response_code(404);
    include __DIR__ . '/404.php';
    exit;
}


session_start();

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/config.php';

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

// ── Rate Limiting ────────────────────────────────────────────
$ip  = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$key = 'rate_limit_' . md5($ip);

if (!isset($_SESSION[$key])) {
    $_SESSION[$key] = ['count' => 0, 'reset_at' => time() + 3600];
}

if (time() > $_SESSION[$key]['reset_at']) {
    $_SESSION[$key] = ['count' => 0, 'reset_at' => time() + 3600];
}

if ($_SESSION[$key]['count'] >= 5) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Too many requests. Please try again later.']);
    exit;
}

// ── Parse JSON or form data ───────────────────────────────────
$raw = file_get_contents('php://input');
if ($raw) {
    $data = json_decode($raw, true);
} else {
    $data = $_POST;
}

// ── Validation ───────────────────────────────────────────────
$name    = trim($data['name']    ?? '');
$email   = trim($data['email']   ?? '');
$phone   = trim($data['phone']   ?? '');
$subject = trim($data['subject'] ?? '');
$budget  = trim($data['budget']  ?? '');
$message = trim($data['message'] ?? '');

$errors = [];

if (mb_strlen($name) < 2) {
    $errors[] = 'Name must be at least 2 characters.';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please enter a valid email address.';
}
if (mb_strlen($message) < 10) {
    $errors[] = 'Message must be at least 10 characters.';
}

if ($errors) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => implode(' ', $errors)]);
    exit;
}

// Allowed budget values
$allowedBudgets = [
    '', 'Under $1,000', '$1,000 – $5,000', '$5,000 – $10,000',
    '$10,000 – $25,000', '$25,000+', 'Let\'s discuss'
];
if (!in_array($budget, $allowedBudgets, true)) {
    $budget = '';
}

// ── Save ─────────────────────────────────────────────────────
try {
    createMessage([
        'name'    => sanitize($name),
        'email'   => sanitize($email),
        'phone'   => sanitize($phone),
        'subject' => sanitize($subject),
        'budget'  => sanitize($budget),
        'message' => sanitize($message),
    ]);

    $_SESSION[$key]['count']++;

    // Send email notification to admin
    $settings = getSettings();
    $adminEmail = $settings['email'] ?? '';
    if ($adminEmail && function_exists('mail')) {
        $subject = 'New Contact Message: ' . ($data['subject'] ?? '(no subject)');
        $body    = "Name: {$data['name']}\nEmail: {$data['email']}\n";
        $body   .= "Phone: {$data['phone']}\nBudget: {$data['budget']}\n\n";
        $body   .= "Message:\n{$data['message']}";
        $headers = "From: noreply@{$_SERVER['HTTP_HOST']}\r\nReply-To: {$data['email']}";
        @mail($adminEmail, $subject, $body, $headers);
    }

    echo json_encode(['success' => true, 'message' => 'Thank you! Your message has been sent.']);
} catch (Throwable $e) {
    error_log('Contact form error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error. Please try again.']);
}
