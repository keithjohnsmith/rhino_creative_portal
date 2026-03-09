<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/notifications.php';

startSecureSession();
requireLogin();

$pageTitle = 'Notifications';
$pageSubtitle = 'Stay updated on credit alerts and system notifications';

$userId = getCurrentUserId();
$notifications = getAllNotifications($userId);
$unreadCount = getUnreadNotificationCount($userId);

// Mark as read if requested
if (isset($_GET['mark_read']) && isset($_GET['id'])) {
    markNotificationAsRead($_GET['id'], $userId);
    header('Location: ' . BASE_PATH . 'notifications');
    exit;
}

// Mark all as read
if (isset($_GET['mark_all_read'])) {
    markAllNotificationsAsRead($userId);
    header('Location: ' . BASE_PATH . 'notifications');
    exit;
}

require_once __DIR__ . '/../includes/layout/header.php';
?>

<div class="flex">
    <?php require_once __DIR__ . '/../includes/layout/sidebar.php'; ?>
    
    <!-- Main Content -->
    <main class="flex-1 ml-64">
        <?php require_once __DIR__ . '/../includes/layout/topnav.php'; ?>
        
        <div class="p-8 space-y-6">
            
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-slate-900">Notifications</h1>
                    <p class="text-slate-500 mt-1">
                        <?php if ($unreadCount > 0): ?>
                            You have <?= $unreadCount ?> unread notification<?= $unreadCount > 1 ? 's' : '' ?>
                        <?php else: ?>
                            You're all caught up!
                        <?php endif; ?>
                    </p>
                </div>
                
                <?php if ($unreadCount > 0): ?>
                <a href="<?= BASE_PATH ?>notifications?mark_all_read=1" 
                   class="px-4 py-2 bg-slate-900 text-white rounded-xl text-sm font-semibold hover:bg-slate-800 transition-colors">
                    Mark All as Read
                </a>
                <?php endif; ?>
            </div>
            
            <!-- Notifications List -->
            <div class="space-y-3">
                <?php if (empty($notifications)): ?>
                    <div class="glass border border-white shadow-lg rounded-2xl p-12 text-center">
                        <i class="ph-bold ph-bell-slash text-6xl text-slate-300 mb-4"></i>
                        <h3 class="text-xl font-bold text-slate-900 mb-2">No Notifications</h3>
                        <p class="text-slate-500">You don't have any notifications yet.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($notifications as $notification): ?>
                        <div class="glass border border-white shadow-lg rounded-2xl p-6 <?= $notification['is_read'] ? 'opacity-60' : '' ?> hover:shadow-xl transition-all">
                            <div class="flex items-start justify-between">
                                <div class="flex items-start space-x-4 flex-1">
                                    <!-- Icon -->
                                    <div class="w-12 h-12 rounded-xl flex items-center justify-center flex-shrink-0
                                        <?php
                                        switch ($notification['severity']) {
                                            case 'critical':
                                                echo 'bg-red-100';
                                                break;
                                            case 'warning':
                                                echo 'bg-orange-100';
                                                break;
                                            default:
                                                echo 'bg-blue-100';
                                        }
                                        ?>">
                                        <i class="ph-bold 
                                            <?php
                                            switch ($notification['type']) {
                                                case 'credit_critical':
                                                case 'credit_low':
                                                    echo 'ph-warning';
                                                    break;
                                                case 'credit_expired':
                                                    echo 'ph-clock';
                                                    break;
                                                case 'service_completed':
                                                    echo 'ph-check-circle';
                                                    break;
                                                default:
                                                    echo 'ph-bell';
                                            }
                                            ?> text-2xl
                                            <?php
                                            switch ($notification['severity']) {
                                                case 'critical':
                                                    echo 'text-red-600';
                                                    break;
                                                case 'warning':
                                                    echo 'text-orange-600';
                                                    break;
                                                default:
                                                    echo 'text-blue-600';
                                            }
                                            ?>"></i>
                                    </div>
                                    
                                    <!-- Content -->
                                    <div class="flex-1">
                                        <div class="flex items-center space-x-2 mb-1">
                                            <h3 class="text-lg font-bold text-slate-900">
                                                <?= e($notification['title']) ?>
                                            </h3>
                                            <?php if (!$notification['is_read']): ?>
                                                <span class="w-2 h-2 bg-blue-600 rounded-full"></span>
                                            <?php endif; ?>
                                        </div>
                                        <p class="text-slate-600 mb-2"><?= e($notification['message']) ?></p>
                                        <div class="flex items-center space-x-4 text-xs text-slate-400">
                                            <span>
                                                <i class="ph-bold ph-user"></i>
                                                <?= e($notification['client_name']) ?>
                                            </span>
                                            <span>
                                                <i class="ph-bold ph-clock"></i>
                                                <?= timeAgo($notification['created_at']) ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Actions -->
                                <div class="flex items-center space-x-2 ml-4">
                                    <?php if (!$notification['is_read']): ?>
                                        <a href="<?= BASE_PATH ?>notifications?mark_read=1&id=<?= $notification['id'] ?>" 
                                           class="px-3 py-1.5 bg-slate-900 text-white rounded-lg text-xs font-semibold hover:bg-slate-800 transition-colors">
                                            Mark as Read
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/layout/footer.php'; ?>
