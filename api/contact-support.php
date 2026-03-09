<?php
/**
 * Contact Support API
 * Handles support form submissions and sends email to support team
 * Standalone - no authentication or database required
 */

// Enable error reporting for debugging
ini_set('display_errors', 0); // Don't display errors to browser
error_reporting(E_ALL);

header('Content-Type: application/json');

// Load only the email helper
try {
    require_once __DIR__ . '/../includes/email.php';
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to load email system: ' . $e->getMessage()
    ]);
    exit;
}

// Validate request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Get and validate form data
$name = trim($_POST['name'] ?? '');
$company = trim($_POST['company'] ?? '');
$email = trim($_POST['email'] ?? '');
$message = trim($_POST['message'] ?? '');

// Validate required fields
if (empty($name) || empty($company) || empty($email) || empty($message)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit;
}

// Validate email format
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid email address']);
    exit;
}

// Send email using SMTP (no client ID needed for simple contact form)
try {
    $mailSent = sendSupportEmail($name, $company, $email, $message);
} catch (Exception $e) {
    error_log('Support email error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Email system error: ' . $e->getMessage()
    ]);
    exit;
}

if ($mailSent) {
    // Email sent successfully
    echo json_encode([
        'success' => true,
        'message' => 'Your message has been sent successfully!'
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to send email. Please try again or contact us directly.'
    ]);
}
