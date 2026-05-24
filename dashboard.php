<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

require_once 'includes/auth_helper.php';

$username = $_SESSION['username'] ?? 'Player';
$email = $_SESSION['email'] ?? '';
$user_id = $_SESSION['user_id'] ?? 0;
$user_role = getUserRole();

// Get user stats
require_once 'connection_manager.php';

// Handle password change
$passwordChangeError = '';
$passwordChangeSuccess = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $oldPassword = $_POST['old_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    if (empty($oldPassword) || empty($newPassword) || empty($confirmPassword)) {
        $passwordChangeError = 'Vui lòng điền đầy đủ thông tin!';
    } elseif (strlen($newPassword) < 6) {
        $passwordChangeError = 'Mật khẩu mới phải có ít nhất 6 ký tự!';
    } elseif ($newPassword !== $confirmPassword) {
        $passwordChangeError = 'Mật khẩu xác nhận không khớp!';
    } else {
        try {
            $db = ConnectionManager::getAccountDB();
            
            // Verify old password
            $hashedOldPassword = md5($oldPassword);
            $stmt = $db->prepare("SELECT JID FROM TB_User WHERE JID = ? AND password = ?");
            $stmt->execute([$user_id, $hashedOldPassword]);
            $user = $stmt->fetch();
            
            if (!$user) {
                $passwordChangeError = 'Mật khẩu cũ không chính xác!';
            } else {
                // Update password
                $hashedNewPassword = md5($newPassword);
                $stmt = $db->prepare("UPDATE TB_User SET password = ? WHERE JID = ?");
                $stmt->execute([$hashedNewPassword, $user_id]);
                
                if ($stmt->rowCount() > 0) {
                    $passwordChangeSuccess = 'Đổi mật khẩu thành công!';
                    
                    // Log password change
                    try {
                        $logDb = ConnectionManager::getLogDB();
                        $logStmt = $logDb->prepare("
                            INSERT INTO _LogEventUser (UserJID, EventID, EventData, RegDate)
                            VALUES (?, 3, ?, GETDATE())
                        ");
                        $logStmt->execute([$user_id, "Password changed from IP: " . $_SERVER['REMOTE_ADDR']]);
                    } catch (Exception $e) {
                        // Log error but don't affect password change
                    }
                } else {
                    $passwordChangeError = 'Không thể cập nhật mật khẩu. Vui lòng thử lại!';
                }
            }
        } catch (Exception $e) {
            $passwordChangeError = 'Lỗi hệ thống: ' . $e->getMessage();
        }
    }
}

$userStats = [
    'level' => 1,
    'silk' => 0,
    'characters' => 0,
    'playtime' => 0
];

$characterList = [];

try {
    // Lấy số Silk (từ web_tet)
    $dbAccount = ConnectionManager::getAccountDB();
    $stmtSilk = $dbAccount->prepare("SELECT silk_own FROM SK_Silk WHERE JID = ?");
    $stmtSilk->execute([$user_id]);
    $silkResult = $stmtSilk->fetch();
    $userStats['silk'] = $silkResult['silk_own'] ?? 0;
    
    // Lấy danh sách nhân vật (từ web_tet)
    $dbShard = ConnectionManager::getShardDB();
    
    // Đếm số nhân vật
    $stmtCount = $dbShard->prepare("
        SELECT COUNT(*) as count 
        FROM _Char c
        INNER JOIN _User u ON c.CharID = u.CharID
        WHERE u.UserJID = ?
    ");
    $stmtCount->execute([$user_id]);
    $countResult = $stmtCount->fetch();
    $userStats['characters'] = $countResult['count'] ?? 0;
    
    // Lấy thông tin chi tiết nhân vật
    if ($userStats['characters'] > 0) {
        $stmtChars = $dbShard->prepare("
            SELECT 
                c.CharID,
                c.CharName16,
                c.CurLevel,
                c.RefObjID,
                c.RemainGold,
                c.ExpOffset
            FROM _Char c
            INNER JOIN _User u ON c.CharID = u.CharID
            WHERE u.UserJID = ?
            ORDER BY c.CurLevel DESC, c.ExpOffset DESC
        ");
        $stmtChars->execute([$user_id]);
        $characterList = $stmtChars->fetchAll();
        
        // Lấy level cao nhất
        if (!empty($characterList)) {
            $userStats['level'] = $characterList[0]['CurLevel'] ?? 1;
        }
    }
} catch (Exception $e) {
    // Use default values if error
    error_log("Dashboard error: " . $e->getMessage());
}

// Cài đặt đặt lại thời gian chơi (từ TB_PanelSetting)
$reset_playtime_enabled = 1;
$reset_playtime_silk = 500;
$reset_playtime_limit_per_day = 1;
try {
    $dbPanel = ConnectionManager::getAccountDB();
    $stmtPanel = $dbPanel->query("SELECT SettingKey, SettingValue FROM TB_PanelSetting WHERE SettingKey IN ('reset_playtime_enabled','reset_playtime_silk','reset_playtime_limit_per_day')");
    if ($stmtPanel) {
        while ($r = $stmtPanel->fetch(PDO::FETCH_ASSOC)) {
            $k = trim($r['SettingKey'] ?? '');
            $v = trim($r['SettingValue'] ?? '');
            if ($k === 'reset_playtime_enabled') $reset_playtime_enabled = (int)$v;
            if ($k === 'reset_playtime_silk') $reset_playtime_silk = max(0, (int)$v);
            if ($k === 'reset_playtime_limit_per_day') $reset_playtime_limit_per_day = max(0, (int)$v);
        }
    }
} catch (Exception $e) { }

// Function để lấy tên class từ RefObjID
function getClassName($refObjID) {
    // Silkroad class mapping (simplified)
    $classes = [
        1907 => 'Chiến Binh (CH)',
        1908 => 'Chiến Binh (EU)',
        14875 => 'Pháp Sư (CH)',
        14876 => 'Pháp Sư (EU)',
        14877 => 'Thầy Phù (CH)',
        14878 => 'Thánh Sư (EU)',
        14879 => 'Cung Thủ (CH)',
        14880 => 'Cung Thủ (EU)',
        14881 => 'Kiếm Sĩ (CH)',
        14882 => 'Kiếm Sĩ (EU)',
    ];
    
    // Get base class
    if (isset($classes[$refObjID])) {
        return $classes[$refObjID];
    }
    
    // Default based on ID range
    if ($refObjID >= 1907 && $refObjID <= 1932) {
        return ($refObjID % 2 == 1) ? 'Chiến Binh (CH)' : 'Chiến Binh (EU)';
    } elseif ($refObjID >= 14875 && $refObjID <= 14900) {
        $type = ($refObjID - 14875) % 8;
        $region = ($refObjID % 2 == 1) ? 'CH' : 'EU';
        $classNames = ['Pháp Sư', 'Thầy Phù/Thánh Sư', 'Cung Thủ', 'Kiếm Sĩ'];
        return ($classNames[floor($type/2)] ?? 'Nhân Vật') . " ($region)";
    }
    
    return 'Nhân Vật';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trang Cá Nhân - Song Long Tranh Bá Mobile</title>
    
    <!-- Favicon -->
    <link rel="icon" href="images/favicon.ico"/>
    
    <!-- CSS - Sử dụng giống trang chính -->
    <link rel="stylesheet" href="assets/css/swiper-bundle.min.css" />
    <link rel="stylesheet" href="assets/css/vendor.css" />
    <link rel="stylesheet" href="assets/css/main1bce.css?v=6" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/font-override.css" />
    <link rel="stylesheet" href="css/auth-enhanced.css" />
    
    <style>
        /* Fix scroll - allow scrolling when content is longer */
        html, body {
            margin: 0;
            padding: 0;
            height: 100%;
        }
        
        body.home-page {
            overflow: hidden;
        }
        
        /* Dashboard layout with sidebar */
        .dashboard-wrapper {
            display: flex;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.9);
            backdrop-filter: blur(15px);
            z-index: 9999;
            overflow-y: auto;
            overflow-x: hidden;
            -webkit-overflow-scrolling: touch;
        }
        
        /* Sidebar */
        .dashboard-sidebar {
            width: 260px;
            background: rgba(22, 33, 62, 0.95);
            padding: 20px 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            overflow-x: hidden;
            border-right: 2px solid #1e90ff;
            z-index: 10000;
            -webkit-overflow-scrolling: touch;
        }
        
        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid rgba(30, 144, 255, 0.3);
            margin-bottom: 20px;
        }
        
        .sidebar-header h1 {
            font-size: 1.5rem;
            color: #ffd700;
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .sidebar-header p {
            font-size: 0.85rem;
            color: #87ceeb;
        }
        
        .nav-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .nav-menu li {
            margin: 5px 0;
        }
        
        .nav-menu a {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: #87ceeb;
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }
        
        .nav-menu a:hover,
        .nav-menu a.active {
            background: rgba(30, 144, 255, 0.1);
            border-left-color: #1e90ff;
            color: #ffd700;
        }
        
        .nav-menu a i {
            margin-right: 10px;
            width: 20px;
            font-size: 18px;
        }
        
        /* Mobile menu toggle */
        .menu-toggle {
            display: none;
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 10001;
            background: rgba(30, 144, 255, 0.2);
            border: 1px solid #1e90ff;
            color: #87ceeb;
            padding: 10px 15px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 20px;
        }
        
        .menu-toggle:hover {
            background: rgba(30, 144, 255, 0.3);
        }
        
        /* Main content */
        .dashboard-container {
            flex: 1;
            margin-left: 260px;
            width: calc(100% - 260px);
            max-width: calc(100% - 260px);
            background: rgba(10, 20, 40, 0.95);
            backdrop-filter: blur(20px);
            padding: 40px;
            position: relative;
            overflow-x: hidden;
            overflow-y: visible;
            min-height: 100vh;
            box-sizing: border-box;
        }
        
        /* Blue glow effect */
        .dashboard-container::before {
            content: '';
            position: absolute;
            top: -2px;
            left: -2px;
            right: -2px;
            bottom: -2px;
            border-radius: 20px;
            z-index: -1;
            animation: glow 2s ease-in-out infinite alternate;
        }
        
        @keyframes glow {
            from { opacity: 0.5; }
            to { opacity: 0.8; }
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #1e90ff !important; /* Viền xanh nước biển */
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-avatar {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #ffd700 0%, #ffed4e 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            color: #000;
            font-weight: bold;
        }
        
        .user-details h2 {
            font-size: 24px;
            color: #ffd700;
            margin: 0 0 5px 0;
        }
        
        .user-details p {
            font-size: 14px;
            color: #888;
            margin: 0;
        }
        
        .logout-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            background: rgba(220, 53, 69, 0.2);
            border: 1px solid rgba(220, 53, 69, 0.4);
            color: #ff6b6b;
            text-decoration: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .logout-btn:hover {
            background: rgba(220, 53, 69, 0.3);
            transform: translateY(-2px);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: rgba(20, 30, 50, 0.8) !important; /* Nền xanh tối */
            border: 2px solid #4682b4 !important; /* Viền xanh steel blue */
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            transition: all 0.3s;
        }
        
        .stat-card:hover {
            background: rgba(30, 144, 255, 0.1) !important; /* Hover xanh */
            border-color: #1e90ff !important; /* Viền xanh nước biển khi hover */
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(30, 144, 255, 0.3);
        }
        
        .stat-card i {
            font-size: 32px;
            color: #1e90ff !important; /* Icon xanh nước biển */
            margin-bottom: 10px;
        }
        
        .stat-card .value {
            display: block;
            font-size: 28px;
            font-weight: bold;
            color: #87ceeb !important; /* Text xanh nhạt */
            margin-bottom: 5px;
        }
        
        .stat-card .label {
            display: block;
            font-size: 13px;
            color: #87ceeb !important; /* Label xanh nhạt */
            text-transform: uppercase;
        }
        
        .section-title {
            font-size: 20px;
            color: #1e90ff !important; /* Text xanh nước biển */
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #1e90ff !important; /* Viền xanh nước biển */
        }
        
        .section-title i {
            font-size: 22px;
        }
        
        /* Character List */
        .character-section {
            margin-bottom: 30px;
        }
        
        .character-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 15px;
        }
        
        .character-card {
            background: rgba(20, 30, 50, 0.8) !important; /* Nền xanh tối */
            border: 2px solid #4682b4 !important; /* Viền xanh steel blue */
            border-radius: 12px;
            padding: 20px;
            transition: all 0.3s;
            color: #87ceeb !important; /* Text xanh nhạt */
        }
        
        .character-card:hover {
            background: rgba(30, 144, 255, 0.1) !important; /* Hover xanh */
            border-color: #1e90ff !important; /* Viền xanh nước biển khi hover */
            color: #ffffff !important;
            transform: translateX(5px);
            box-shadow: 0 5px 15px rgba(30, 144, 255, 0.3);
        }
        
        .character-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .character-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, rgba(255, 215, 0, 0.2) 0%, rgba(255, 237, 78, 0.2) 100%);
            border: 2px solid rgba(255, 215, 0, 0.4);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: #ffd700;
        }
        
        .character-info h3 {
            font-size: 16px;
            color: #fff;
            margin: 0 0 5px 0;
        }
        
        .character-info .class-name {
            font-size: 12px;
            color: #888;
        }
        
        .character-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
        }
        
        .char-stat {
            background: rgba(255, 255, 255, 0.03);
            padding: 10px;
            border-radius: 8px;
        }
        
        .char-stat .label {
            display: block;
            font-size: 11px;
            color: #888;
            margin-bottom: 3px;
            text-transform: uppercase;
        }
        
        .char-stat .value {
            display: block;
            font-size: 15px;
            color: #fff;
            font-weight: 600;
        }
        
        .no-characters {
            text-align: center;
            padding: 40px 20px;
            color: #888;
        }
        
        .no-characters i {
            font-size: 48px;
            color: #444;
            margin-bottom: 15px;
        }
        
        .no-characters p {
            font-size: 16px;
            margin-bottom: 20px;
        }
        
        .create-char-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 25px;
            background: linear-gradient(135deg, #ffd700 0%, #ffed4e 100%);
            color: #000;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .create-char-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(255, 215, 0, 0.4);
        }
        
        /* Luyện hóa */
        .refine-desc { font-size: 0.9rem; color: #87ceeb; margin-bottom: 14px; }
        .refine-head { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; margin-bottom: 14px; }
        .refine-head select { background: rgba(0,0,0,0.3); color: #e6edf3; border: 1px solid rgba(30,144,255,0.4); border-radius: 6px; padding: 8px 12px; font-size: 0.9rem; min-width: 180px; }
        .btn-refine-outline, .btn-refine-primary { padding: 8px 14px; border-radius: 6px; cursor: pointer; border: 1px solid rgba(30,144,255,0.5); background: rgba(30,144,255,0.15); color: #87ceeb; }
        .btn-refine-primary { background: linear-gradient(135deg, #1e90ff 0%, #00bfff 100%); color: #fff; border-color: #1e90ff; }
        .btn-refine-primary:disabled { opacity: 0.5; cursor: not-allowed; }
        .refine-bags { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; }
        .refine-bag { background: rgba(0,0,0,0.2); border: 1px solid rgba(255,255,255,0.08); border-radius: 8px; padding: 10px; min-height: 120px; }
        .refine-bag h4 { font-size: 0.8rem; color: #8b949e; margin: 0 0 8px 0; padding-bottom: 6px; border-bottom: 1px solid rgba(255,255,255,0.06); }
        .refine-slots { display: flex; flex-wrap: wrap; gap: 6px; }
        .refine-slot { width: 44px; height: 44px; border: 1px solid rgba(30,144,255,0.35); border-radius: 6px; background: rgba(15,15,26,0.8); cursor: pointer; display: flex; align-items: center; justify-content: center; overflow: hidden; box-sizing: border-box; transition: all 0.2s; }
        .refine-slot:hover { border-color: rgba(30,144,255,0.6); }
        .refine-slot.selected { border-color: #1e90ff; box-shadow: 0 0 0 2px rgba(30,144,255,0.5); }
        .refine-slot img { max-width: 100%; max-height: 100%; object-fit: contain; }
        .refine-actions { margin-top: 14px; display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
        .refine-msg { font-size: 0.85rem; color: #8b949e; }
        .refine-msg.success { color: #68d391; }
        .refine-msg.error { color: #fc8181; }
        .refine-requirements { margin-top: 12px; margin-bottom: 14px; }
        .refine-recipe-cards { display: flex; flex-direction: column; gap: 14px; margin-top: 10px; }
        .refine-recipe-card { background: rgba(0,0,0,0.25); border: 1px solid rgba(255,255,255,0.08); border-radius: 8px; padding: 12px; }
        .refine-recipe-card .refine-recipe-title { font-size: 0.95rem; color: #e8c088; margin: 0 0 10px 0; font-weight: 600; }
        .refine-req-items { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
        .refine-req-item { display: flex; align-items: center; gap: 6px; background: rgba(15,15,26,0.8); border: 1px solid rgba(30,144,255,0.35); border-radius: 6px; padding: 4px 8px; font-size: 0.8rem; color: #b1bac4; }
        .refine-req-item img { width: 36px; height: 36px; object-fit: contain; flex-shrink: 0; }
        .refine-req-output { display: flex; align-items: center; gap: 6px; margin-left: 4px; }
        .refine-req-output img { width: 36px; height: 36px; object-fit: contain; }
        .refine-req-output .ql-req-text { font-size: 0.8rem; color: #68d391; }
        
        /* Quick Actions */
        .quick-actions {
            margin-bottom: 30px;
        }
        
        .action-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
        }
        
        .action-card {
            background: rgba(20, 30, 50, 0.8) !important; /* Nền xanh tối */
            border: 2px solid #4682b4 !important; /* Viền xanh steel blue */
            border-radius: 12px;
            padding: 20px;
            text-decoration: none;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 15px;
            color: #87ceeb !important; /* Text xanh nhạt */
        }
        
        .action-card:hover {
            background: rgba(30, 144, 255, 0.1) !important; /* Hover xanh */
            border-color: #1e90ff !important; /* Viền xanh nước biển khi hover */
            color: #ffffff !important;
            transform: translateX(5px);
            box-shadow: 0 5px 15px rgba(30, 144, 255, 0.3);
        }
        
        .action-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #1e90ff 0%, #00bfff 100%) !important; /* Gradient xanh */
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: #ffffff !important; /* Text trắng */
        }
        
        .action-text h3 {
            font-size: 16px;
            color: #fff;
            margin: 0 0 5px 0;
        }
        
        .action-text p {
            font-size: 13px;
            color: #888;
            margin: 0;
        }
        
        .back-home {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .back-home a {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #888;
            text-decoration: none;
            font-size: 14px;
            transition: color 0.3s;
        }
        
        .back-home a:hover {
            color: #ffd700;
        }
        
        @media (max-width: 768px) {
            .menu-toggle {
                display: block;
            }
            
            .dashboard-wrapper {
                overflow-y: auto;
                overflow-x: hidden;
                -webkit-overflow-scrolling: touch;
                position: fixed;
                width: 100%;
                height: 100%;
            }
            
            .dashboard-sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s ease;
            }
            
            .dashboard-sidebar.open {
                transform: translateX(0);
            }
            
            .dashboard-container {
                margin-left: 0;
                max-width: 100%;
                padding: 60px 20px 30px;
                overflow-x: hidden;
                overflow-y: visible;
                min-height: auto;
            }
            
            .dashboard-header {
                flex-direction: column;
                text-align: center;
                gap: 15px;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .character-list {
                grid-template-columns: 1fr;
            }
            
            .action-grid {
                grid-template-columns: 1fr;
            }
        }
        
        .change-password-btn:hover {
            background: rgba(30, 144, 255, 0.3) !important;
            transform: translateY(-2px);
        }
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(10px);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10000;
            padding: 20px;
        }
        .modal-container {
            background: rgba(10, 20, 40, 0.95);
            border: 2px solid #1e90ff;
            border-radius: 20px;
            padding: 30px;
            max-width: 500px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 20px 60px rgba(30, 144, 255, 0.3);
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px solid #1e90ff;
        }
        .modal-header h3 {
            font-size: 22px;
            color: #1e90ff;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .modal-close {
            background: transparent;
            border: none;
            color: #87ceeb;
            font-size: 32px;
            cursor: pointer;
            padding: 0;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: color 0.3s;
        }
        .modal-close:hover {
            color: #ff6b6b;
        }
        .password-form .form-group {
            margin-bottom: 20px;
        }
        .password-form label {
            display: block;
            color: #87ceeb;
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 8px;
        }
        .password-form label i {
            color: #1e90ff;
            margin-right: 5px;
        }
        .password-form input {
            width: 100%;
            padding: 12px 15px;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 8px;
            color: #fff;
            font-size: 14px;
            box-sizing: border-box;
            transition: all 0.3s;
        }
        .password-form input:focus {
            outline: none;
            border-color: #1e90ff;
            background: rgba(255, 255, 255, 0.12);
            box-shadow: 0 0 0 3px rgba(30, 144, 255, 0.1);
        }
        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 25px;
        }
        .btn-cancel,
        .btn-submit {
            flex: 1;
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .btn-cancel {
            background: rgba(255, 255, 255, 0.1);
            color: #87ceeb;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        .btn-cancel:hover {
            background: rgba(255, 255, 255, 0.15);
        }
        .btn-submit {
            background: linear-gradient(135deg, #1e90ff 0%, #00bfff 100%);
            color: #fff;
        }
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(30, 144, 255, 0.4);
        }
        .alert-success {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13px;
            padding: 15px;
            border-radius: 8px;
        }
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .toast-notification {
            position: fixed;
            top: 20px;
            right: 20px;
            background: rgba(40, 167, 69, 0.95);
            color: #fff;
            padding: 15px 20px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.4);
            display: flex;
            align-items: center;
            gap: 10px;
            z-index: 10001;
            animation: slideInRight 0.3s ease-out;
            min-width: 300px;
        }
        .toast-notification i {
            font-size: 20px;
        }
        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(100%);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
    </style>
    
    <!-- jQuery -->
    <script type="text/javascript" src="assets/js/jquery-1.11.2.min.js"></script>
</head>
<body class="home-page">
    <!-- Dashboard Wrapper -->
    <div class="dashboard-wrapper">
        <!-- Menu Toggle for Mobile -->
        <button class="menu-toggle" onclick="toggleSidebar()">
            <i class="fas fa-bars"></i>
        </button>
        
        <!-- Sidebar -->
        <aside class="dashboard-sidebar" id="dashboardSidebar">
            <div class="sidebar-header">
                <h1><i class="fas fa-user-circle"></i> Dashboard</h1>
                <p><?php echo htmlspecialchars($username); ?></p>
            </div>
            <ul class="nav-menu">
                <li><a href="dashboard.php" class="<?php echo getNavActiveClass('dashboard.php'); ?>"><i class="fas fa-home"></i> Trang Chủ</a></li>
                <li><a href="transaction_history.php" class="<?php echo getNavActiveClass('transaction_history.php'); ?>"><i class="fas fa-history"></i> Lịch Sử Giao Dịch</a></li>
                <li><a href="payment.php" class="<?php echo getNavActiveClass('payment.php'); ?>"><i class="fas fa-credit-card"></i> Nạp Tiền</a></li>
                <li><a href="tichnap.php" class="<?php echo getNavActiveClass('tichnap.php'); ?>"><i class="fas fa-gift"></i> Nạp Tích Lũy</a></li>
                <li><a href="lucky_wheel.php" class="<?php echo getNavActiveClass('lucky_wheel.php'); ?>"><i class="fas fa-dharmachakra"></i> Vòng Quay May Mắn</a></li>
                <li><a href="item_history.php" class="<?php echo getNavActiveClass('item_history.php'); ?>"><i class="fas fa-box-open"></i> Lịch Sử Nhận Vật Phẩm</a></li>
                <li><a href="download.php" class="<?php echo getNavActiveClass('download.php'); ?>"><i class="fas fa-download"></i> Tải Game</a></li>
                <li><a href="ranking.php" class="<?php echo getNavActiveClass('ranking.php'); ?>"><i class="fas fa-trophy"></i> Xếp Hạng</a></li>
                <?php if (isAdmin()): ?>
                <li><a href="admin/cms/index.php" class="<?php echo getNavActiveClass('admin/cms/index.php'); ?>"><i class="fas fa-cog"></i> CMS Admin</a></li>
                <?php endif; ?>
                <li><a href="index.php"><i class="fas fa-globe"></i> Trang Chủ Website</a></li>
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Đăng Xuất</a></li>
            </ul>
        </aside>
        
        <!-- Main Content -->
        <div class="dashboard-container">
            <!-- Header -->
            <div class="dashboard-header">
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($username, 0, 1)); ?>
                    </div>
                    <div class="user-details">
                        <h2><?php echo htmlspecialchars($username); ?></h2>
                        <p><?php echo htmlspecialchars($email); ?></p>
                    </div>
                </div>
                <div style="display: flex; gap: 10px; align-items: center;">
                    <button onclick="document.getElementById('changePasswordModal').style.display='flex'" class="change-password-btn" style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px; background: rgba(30, 144, 255, 0.2); border: 1px solid rgba(30, 144, 255, 0.4); color: #87ceeb; text-decoration: none; border-radius: 8px; font-size: 14px; font-weight: 600; transition: all 0.3s; cursor: pointer;">
                        <i class="fas fa-key"></i> Đổi Mật Khẩu
                    </button>
                    <a href="logout.php" class="logout-btn">
                        <i class="fas fa-sign-out-alt"></i> Đăng Xuất
                    </a>
                </div>
            </div>

            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <i class="fas fa-user"></i>
                    <span class="value"><?php echo $userStats['characters']; ?></span>
                    <span class="label">Nhân Vật</span>
                </div>
                <div class="stat-card">
                    <i class="fas fa-level-up-alt"></i>
                    <span class="value"><?php echo $userStats['level']; ?></span>
                    <span class="label">Cấp Cao Nhất</span>
                </div>
                <div class="stat-card">
                    <i class="fas fa-gem"></i>
                    <span class="value"><?php echo number_format($userStats['silk']); ?></span>
                    <span class="label">Silk</span>
                </div>
                <div class="stat-card">
                    <i class="fas fa-clock"></i>
                    <span class="value"><?php echo $userStats['playtime']; ?>h</span>
                    <span class="label">Thời Gian Chơi</span>
                </div>
            </div>

            <!-- Character List -->
            <div class="character-section">
                <h3 class="section-title">
                    <i class="fas fa-users"></i> Nhân Vật Của Bạn
                </h3>
                
                <?php if (!empty($characterList)): ?>
                    <div class="character-list">
                        <?php foreach ($characterList as $char): ?>
                            <div class="character-card">
                                <div class="character-header">
                                    <div class="character-icon">
                                        <i class="fas fa-user-ninja"></i>
                                    </div>
                                    <div class="character-info">
                                        <h3><?php echo htmlspecialchars($char['CharName16']); ?></h3>
                                        <span class="class-name"><?php echo htmlspecialchars(getClassName($char['RefObjID'])); ?></span>
                                    </div>
                                </div>
                                <div class="character-stats">
                                    <div class="char-stat">
                                        <span class="label">Cấp Độ</span>
                                        <span class="value"><?php echo htmlspecialchars($char['CurLevel']); ?></span>
                                    </div>
                                    <div class="char-stat">
                                        <span class="label">Vàng</span>
                                        <span class="value"><?php echo number_format($char['RemainGold']); ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="no-characters">
                        <i class="fas fa-user-slash"></i>
                        <p>Bạn chưa có nhân vật nào</p>
                        <a href="download.php" class="create-char-btn">
                            <i class="fas fa-download"></i> Tải Game Để Tạo Nhân Vật
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (!empty($characterList)): ?>
            <!-- Luyện hóa dung hợp -->
            <div class="character-section refine-section">
                <h3 class="section-title"><i class="fas fa-gem"></i> Luyện hóa dung hợp trang bị</h3>
                <p class="refine-desc">Chọn loại công thức → xem yêu cầu → tải túi đồ → chọn đủ vật phẩm → Luyện hóa. Kết quả nhận tại Thùng đồ (Storage) trong game.</p>
                <div class="refine-head">
                    <select id="refineCharSelect">
                        <option value="">-- Chọn nhân vật --</option>
                        <?php foreach ($characterList as $c): ?>
                            <option value="<?php echo (int)($c['CharID'] ?? 0); ?>"><?php echo htmlspecialchars(trim($c['CharName16'] ?? '')); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select id="refineTypeSelect">
                        <option value="">-- Loại công thức --</option>
                    </select>
                    <button type="button" id="refineLoadBags" class="btn-refine-outline" disabled><i class="fas fa-sync-alt"></i> Tải túi đồ</button>
                </div>
                <div id="refineRequirements" class="refine-requirements" style="display:none;">
                    <strong>Yêu cầu công thức:</strong>
                    <div id="refineRequirementsList" class="refine-recipe-cards"></div>
                </div>
                <div id="refineBagsContainer" style="display:none;">
                    <div class="refine-bags">
                        <div class="refine-bag"><h4>Túi 1</h4><div class="refine-slots" id="refineBag1"></div></div>
                        <div class="refine-bag"><h4>Túi 2</h4><div class="refine-slots" id="refineBag2"></div></div>
                        <div class="refine-bag"><h4>Túi 3</h4><div class="refine-slots" id="refineBag3"></div></div>
                    </div>
                    <div class="refine-actions">
                        <button type="button" id="refineDoBtn" class="btn-refine-primary" disabled><i class="fas fa-gem"></i> Luyện hóa</button>
                        <span class="refine-msg" id="refineChosen">Chọn item từ túi đồ theo đúng số lượng yêu cầu.</span>
                        <span id="refineResult"></span>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <h3 class="section-title">
                    <i class="fas fa-bolt"></i> Thao Tác Nhanh
                </h3>
                <div class="action-grid">
                    <?php if (isAdmin()): ?>
                    <a href="admin/cms/index.php" class="action-card">
                        <div class="action-icon">
                            <i class="fas fa-cog"></i>
                        </div>
                        <div class="action-text">
                            <h3>CMS Admin</h3>
                            <p>Quản lý nội dung hệ thống</p>
                        </div>
                    </a>
                    <?php endif; ?>
                    
                    <a href="download.php" class="action-card">
                        <div class="action-icon">
                            <i class="fas fa-download"></i>
                        </div>
                        <div class="action-text">
                            <h3>Tải Game</h3>
                            <p>Tải client và công cụ hỗ trợ</p>
                        </div>
                    </a>
                    
                    <a href="payment.php" class="action-card">
                        <div class="action-icon">
                            <i class="fas fa-credit-card"></i>
                        </div>
                        <div class="action-text">
                            <h3>Nạp Tiền</h3>
                            <p>Nạp Silk trực tuyến</p>
                        </div>
                    </a>
                    
                    <a href="transaction_history.php" class="action-card">
                        <div class="action-icon">
                            <i class="fas fa-history"></i>
                        </div>
                        <div class="action-text">
                            <h3>Lịch Sử Giao Dịch</h3>
                            <p>Xem lịch sử nạp Silk</p>
                        </div>
                    </a>
                    
                    <!-- <a href="recharge.php" class="action-card">
                        <div class="action-icon">
                            <i class="fas fa-university"></i>
                        </div>
                        <div class="action-text">
                            <h3>Chuyển Khoản</h3>
                            <p>Nạp Silk qua ngân hàng</p>
                        </div>
                    </a> -->
                    
                    <a href="ranking.php" class="action-card">
                        <div class="action-icon">
                            <i class="fas fa-trophy"></i>
                        </div>
                        <div class="action-text">
                            <h3>Xếp Hạng</h3>
                            <p>Xem bảng xếp hạng server</p>
                        </div>
                    </a>
                    
                    <?php if (!empty($reset_playtime_enabled)): ?>
                    <a href="#" class="action-card" id="resetPlayTimeBtn" title="Phí: <?php echo (int)$reset_playtime_silk; ?> Silk. Tối đa <?php echo (int)$reset_playtime_limit_per_day; ?> lần/ngày. Nhân vật phải offline." data-silk="<?php echo (int)$reset_playtime_silk; ?>" data-limit="<?php echo (int)$reset_playtime_limit_per_day; ?>">
                        <div class="action-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="action-text">
                            <h3>Đặt Lại Thời Gian Chơi</h3>
                            <p>Reset AccPlayTime (<?php echo (int)$reset_playtime_silk; ?> Silk, <?php echo (int)$reset_playtime_limit_per_day; ?> lần/ngày)</p>
                        </div>
                    </a>
                    <?php endif; ?>
                    
                    <a href="#" class="action-card" onclick="alert('Tính năng đang phát triển!'); return false;">
                        <div class="action-icon">
                            <i class="fas fa-headset"></i>
                        </div>
                        <div class="action-text">
                            <h3>Hỗ Trợ</h3>
                            <p>Liên hệ hỗ trợ khách hàng</p>
                        </div>
                    </a>
                </div>
            </div>

        </div>
    </div>

    <!-- Change Password Modal -->
    <div id="changePasswordModal" class="modal-overlay" style="display: none;">
        <div class="modal-container">
            <div class="modal-header">
                <h3><i class="fas fa-key"></i> Đổi Mật Khẩu</h3>
                <button onclick="closePasswordModal()" class="modal-close">&times;</button>
            </div>
            
            <?php if ($passwordChangeError): ?>
                <div class="alert alert-error" style="margin: 15px;">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?php echo htmlspecialchars($passwordChangeError); ?></span>
                </div>
            <?php endif; ?>
            
            <?php if ($passwordChangeSuccess): ?>
                <div class="alert alert-success" style="margin: 15px; background: rgba(40, 167, 69, 0.15); border: 1px solid rgba(40, 167, 69, 0.3); color: #51cf66; animation: slideDown 0.3s ease-out;">
                    <i class="fas fa-check-circle"></i>
                    <span><?php echo htmlspecialchars($passwordChangeSuccess); ?></span>
                </div>
            <?php endif; ?>
            
            <form method="POST" class="password-form">
                <input type="hidden" name="change_password" value="1">
                
                <div class="form-group">
                    <label for="old_password">
                        <i class="fas fa-lock"></i> Mật khẩu cũ
                    </label>
                    <input 
                        type="password" 
                        id="old_password" 
                        name="old_password" 
                        placeholder="Nhập mật khẩu hiện tại"
                        required
                        autocomplete="current-password"
                    >
                </div>
                
                <div class="form-group">
                    <label for="new_password">
                        <i class="fas fa-key"></i> Mật khẩu mới
                    </label>
                    <input 
                        type="password" 
                        id="new_password" 
                        name="new_password" 
                        placeholder="Nhập mật khẩu mới (tối thiểu 6 ký tự)"
                        required
                        minlength="6"
                        autocomplete="new-password"
                    >
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">
                        <i class="fas fa-check"></i> Xác nhận mật khẩu mới
                    </label>
                    <input 
                        type="password" 
                        id="confirm_password" 
                        name="confirm_password" 
                        placeholder="Nhập lại mật khẩu mới"
                        required
                        minlength="6"
                        autocomplete="new-password"
                    >
                </div>
                
                <div class="form-actions">
                    <button type="button" onclick="closePasswordModal()" class="btn-cancel">
                        Hủy
                    </button>
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-save"></i> Đổi Mật Khẩu
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Toast Notification -->
    <?php if ($passwordChangeSuccess): ?>
    <div id="successToast" class="toast-notification">
        <i class="fas fa-check-circle"></i>
        <span><?php echo htmlspecialchars($passwordChangeSuccess); ?></span>
    </div>
    <?php endif; ?>

    <?php
    $dashboard_script_dir = str_replace("\\", "/", dirname(isset($_SERVER["SCRIPT_NAME"]) ? $_SERVER["SCRIPT_NAME"] : ""));
    $dashboard_script_dir = rtrim($dashboard_script_dir, "/");
    $dashboard_api_base = ($dashboard_script_dir === "" || $dashboard_script_dir === ".") ? "" : ($dashboard_script_dir . "/");
    $dashboard_config = array(
        "api_base" => $dashboard_api_base,
        "show_password_modal" => !empty($passwordChangeError) || !empty($passwordChangeSuccess)
    );
    ?>
    <script>window.DASHBOARD_CONFIG = <?php echo json_encode($dashboard_config); ?>;</script>
    <script src="<?php echo htmlspecialchars($dashboard_api_base, ENT_QUOTES, "UTF-8"); ?>assets/js/dashboard.js"></script>
</body>
</html>
