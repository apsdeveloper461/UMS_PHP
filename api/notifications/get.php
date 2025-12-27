<?php
/**
 * UMS - Get Notifications API
 * Returns user notifications
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

$auth = new Auth();
$auth->requireAuth();

$db = Database::getInstance();
$user = $_SESSION['user'];

try {
    $limit = min((int)($_GET['limit'] ?? 10), 50);
    $unreadOnly = isset($_GET['unread_only']) && $_GET['unread_only'] === 'true';
    
    $where = "WHERE user_id = ?";
    $params = [$user['id']];
    
    if ($unreadOnly) {
        $where .= " AND is_read = 0";
    }
    
    // Get notifications
    $stmt = $db->prepare("
        SELECT * FROM notifications 
        $where
        ORDER BY created_at DESC
        LIMIT $limit
    ");
    $stmt->execute($params);
    $notifications = $stmt->fetchAll();
    
    // Get unread count
    $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$user['id']]);
    $unreadCount = $stmt->fetchColumn();
    
    echo json_encode([
        'success' => true,
        'data' => $notifications,
        'unread_count' => (int)$unreadCount
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to fetch notifications'
    ]);
}
