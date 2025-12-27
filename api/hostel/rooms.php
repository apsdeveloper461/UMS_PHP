<?php
/**
 * UMS - Get Hostel Rooms API
 * Returns available rooms for allocation
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/Auth.php';

header('Content-Type: application/json');

$auth = new Auth();
$auth->requireAuth();

$db = Database::getInstance();

try {
    $buildingId = $_GET['building_id'] ?? null;
    $availableOnly = isset($_GET['available']) && $_GET['available'] === 'true';
    
    $where = [];
    $params = [];
    
    if ($buildingId) {
        $where[] = "r.building_id = ?";
        $params[] = $buildingId;
    }
    
    $whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";
    
    $stmt = $db->prepare("
        SELECT r.*, hb.name as building_name,
               (SELECT COUNT(*) FROM hostel_allocations ha 
                WHERE ha.room_id = r.id AND ha.status = 'active') as current_occupancy
        FROM hostel_rooms r
        LEFT JOIN hostel_buildings hb ON r.building_id = hb.id
        $whereClause
        ORDER BY hb.name, r.room_number
    ");
    $stmt->execute($params);
    $rooms = $stmt->fetchAll();
    
    // Filter available rooms if requested
    if ($availableOnly) {
        $rooms = array_filter($rooms, function($room) {
            return $room['current_occupancy'] < $room['capacity'];
        });
        $rooms = array_values($rooms);
    }
    
    echo json_encode([
        'success' => true,
        'data' => $rooms
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to fetch rooms'
    ]);
}
