<?php
/**
 * API: Xóa vật phẩm vòng quay (Admin only)
 * Soft delete - set IsActive = 0
 * Item will not be displayed in admin or user interface
 * Rewards are preserved in LuckyWheelRewards table, so users can still claim from their own rewards
 */

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

session_start();

require_once __DIR__ . '/../../../includes/auth_helper.php';

if (!isAdmin()) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'error' => 'Forbidden. Admin access required.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'error' => 'Method not allowed. Use POST.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    require_once __DIR__ . '/../../../connection_manager.php';
    
    $input = json_decode(file_get_contents('php://input'), true);
    $itemId = intval($input['id'] ?? $_POST['id'] ?? 0);
    
    if ($itemId <= 0) {
        throw new Exception('ID vật phẩm không hợp lệ');
    }
    
    $accountDb = ConnectionManager::getAccountDB();
    
    // Check if item exists
    $checkStmt = $accountDb->prepare("SELECT Id FROM LuckyWheelItems WHERE Id = ?");
    $checkStmt->execute([$itemId]);
    if (!$checkStmt->fetch()) {
        throw new Exception('Vật phẩm không tồn tại');
    }
    
    // Check if item is used in any pending rewards
    $checkUsedStmt = $accountDb->prepare("SELECT COUNT(*) as cnt FROM LuckyWheelRewards WHERE ItemId = ? AND Status = 'pending'");
    $checkUsedStmt->execute([$itemId]);
    $usedCount = $checkUsedStmt->fetch()['cnt'];
    
    $adminJID = $_SESSION['user_id'] ?? null;
    
    // Soft delete - set IsActive = 0
    // Item will not be displayed in admin or user interface (filtered by IsActive = 1)
    // Rewards are preserved in LuckyWheelRewards table, so users can still claim from their own rewards
    $updateStmt = $accountDb->prepare("
        UPDATE LuckyWheelItems 
        SET IsActive = 0, 
            UpdatedDate = GETDATE(),
            UpdatedBy = ?
        WHERE Id = ?
    ");
    $updateStmt->execute([$adminJID, $itemId]);
    
    $message = 'Đã xóa vật phẩm vòng quay (không hiển thị ở admin và user)';
    if ($usedCount > 0) {
        $message .= ' (có ' . $usedCount . ' phần thưởng đang chờ nhận - người dùng vẫn có thể nhận từ log riêng)';
    }
    
    echo json_encode([
        'success' => true,
        'message' => $message,
        'soft_delete' => true,
        'pending_rewards_count' => $usedCount
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>
