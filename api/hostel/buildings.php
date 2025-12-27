<?php
/**
 * UMS - Get Hostel Buildings API
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

$auth = new Auth();
$auth->requireAuth();

$db = Database::getInstance();

try {
    $stmt = $db->query("
        SELECT hb.*, 
               (SELECT COUNT(*) FROM hostel_rooms hr WHERE hr.building_id = hb.id) as total_rooms,
               (SELECT SUM(capacity) FROM hostel_rooms hr WHERE hr.building_id = hb.id) as total_capacity,
               (SELECT COUNT(*) FROM hostel_allocations ha 
                JOIN hostel_rooms hr ON ha.room_id = hr.id 
                WHERE hr.building_id = hb.id AND ha.status = 'active') as current_occupancy
        FROM hostel_buildings hb
        WHERE hb.status = 'active'
        ORDER BY hb.name
    ");
    $buildings = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'data' => $buildings
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to fetch buildings'
    ]);
}
