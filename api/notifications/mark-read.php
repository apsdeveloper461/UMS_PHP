<?php
/**
 * UMS - Mark Notification Read API
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

$auth = new Auth();
$auth->requireAuth();

$db = Database::getInstance();
$user = $_SESSION['user'];

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $notificationId = $input['id'] ?? null;
    $markAll = $input['mark_all'] ?? false;
    
    if ($markAll) {
        $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
        $stmt->execute([$user['id']]);
    } elseif ($notificationId) {
        $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
        $stmt->execute([$notificationId, $user['id']]);
    } else {
        throw new Exception('Invalid request');
    }
    
    echo json_encode([
        'success' => true,
        'message' => $markAll ? 'All notifications marked as read' : 'Notification marked as read'
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
