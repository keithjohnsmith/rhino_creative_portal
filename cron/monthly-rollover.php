<?php
/**
 * Monthly Credit Rollover Cron Job
 * This script should be run automatically on the 1st of every month
 * 
 * Setup Instructions:
 * 
 * WINDOWS (Task Scheduler):
 * 1. Open Task Scheduler
 * 2. Create Basic Task
 * 3. Name: "Rhino Portal Monthly Rollover"
 * 4. Trigger: Monthly, 1st day, 00:01 AM
 * 5. Action: Start a program
 * 6. Program: C:\xampp\php\php.exe
 * 7. Arguments: C:\xampp\htdocs\rhino_creative_portal\cron\monthly-rollover.php
 * 
 * LINUX (Crontab):
 * Add this line to crontab (crontab -e):
 * 1 0 1 * * /usr/bin/php /path/to/rhino_creative_portal/cron/monthly-rollover.php
 * 
 * MANUAL RUN:
 * php C:\xampp\htdocs\rhino_creative_portal\cron\monthly-rollover.php
 */

// Prevent web access
if (php_sapi_name() !== 'cli' && !isset($_GET['manual_run'])) {
    die('This script can only be run from command line or with manual_run parameter');
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/credit-rollover.php';
require_once __DIR__ . '/../includes/notifications.php';

echo "=================================================================\n";
echo "RHINO CREATIVE PORTAL - MONTHLY CREDIT ROLLOVER\n";
echo "=================================================================\n";
echo "Started: " . date('Y-m-d H:i:s') . "\n\n";

try {
    // Check if rollover has already been run this month
    $db = Database::getInstance()->getConnection();
    
    $stmt = $db->query("
        SELECT MAX(created_at) as last_rollover
        FROM transactions
        WHERE type = 'credit'
        AND description LIKE 'Monthly credit allocation%'
    ");
    $result = $stmt->fetch();
    
    $lastRollover = $result['last_rollover'];
    $currentMonth = date('Y-m');
    
    if ($lastRollover && date('Y-m', strtotime($lastRollover)) === $currentMonth) {
        echo "⚠️  Rollover already processed this month (" . date('F Y') . ")\n";
        echo "Last rollover: " . date('Y-m-d H:i:s', strtotime($lastRollover)) . "\n";
        echo "\nSkipping to prevent duplicate processing.\n";
        exit(0);
    }
    
    echo "Processing monthly rollover for all clients...\n\n";
    
    // Process all monthly rollovers
    $results = processAllMonthlyRollovers();
    
    echo "-----------------------------------------------------------------\n";
    echo "ROLLOVER RESULTS:\n";
    echo "-----------------------------------------------------------------\n\n";
    
    $successCount = 0;
    $errorCount = 0;
    
    foreach ($results as $result) {
        if ($result['status'] === 'success') {
            $successCount++;
            echo "✅ {$result['client_name']}\n";
            echo "   New Allocation: " . number_format($result['data']['new_allocation'], 2) . " credits\n";
            if ($result['data']['overdraft_deducted'] > 0) {
                echo "   Overdraft Deducted: " . number_format($result['data']['overdraft_deducted'], 2) . " credits\n";
            }
            if ($result['data']['rollover_credits'] > 0) {
                echo "   Rolled Over: " . number_format($result['data']['rollover_credits'], 2) . " credits\n";
            }
            if ($result['data']['expired_credits'] > 0) {
                echo "   Expired: " . number_format($result['data']['expired_credits'], 2) . " credits\n";
            }
            echo "   Final Balance: " . number_format($result['data']['final_balance'], 2) . " credits\n\n";
        } else {
            $errorCount++;
            echo "❌ {$result['client_name']}\n";
            echo "   Error: {$result['error']}\n\n";
        }
    }
    
    echo "-----------------------------------------------------------------\n";
    echo "SUMMARY:\n";
    echo "-----------------------------------------------------------------\n";
    echo "Total Clients: " . count($results) . "\n";
    echo "Successful: $successCount\n";
    echo "Failed: $errorCount\n";
    echo "\nCompleted: " . date('Y-m-d H:i:s') . "\n";
    echo "=================================================================\n";
    
    // Log to file
    $logFile = __DIR__ . '/../logs/rollover-' . date('Y-m') . '.log';
    $logDir = dirname($logFile);
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $logContent = ob_get_contents();
    file_put_contents($logFile, $logContent, FILE_APPEND);
    
    exit($errorCount > 0 ? 1 : 0);
    
} catch (Exception $e) {
    echo "\n❌ FATAL ERROR:\n";
    echo $e->getMessage() . "\n\n";
    echo "Stack trace:\n";
    echo $e->getTraceAsString() . "\n";
    
    echo "\n=================================================================\n";
    
    exit(1);
}
