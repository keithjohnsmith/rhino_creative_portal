<?php
/**
 * Client Credit Usage Report
 * Generate and display credit usage report
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/report-generator.php';

startSecureSession();
requireLogin();
requireClient();

// Get current user's client ID
$userId = getCurrentUserId();
$user = getCurrentUser();
$clientId = $user['client_id'];

// Get date range from query params
$startDate = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$endDate = $_GET['end_date'] ?? date('Y-m-d');

// Generate report data
$reportData = generateCreditUsageReport($clientId, $startDate, $endDate);

// Generate and output HTML report
echo generateHTMLReport($reportData);
