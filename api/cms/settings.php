<?php
/**
 * API CMS: Cài đặt panel (đặt lại thời gian chơi). GET: lấy cài đặt. POST action=set_panel: lưu (admin).
 */
header('Content-Type: application/json; charset=utf-8');
session_start();
require_once __DIR__ . '/../../includes/auth_helper.php';
require_once __DIR__ . '/../../connection_manager.php';

$db = ConnectionManager::getAccountDB();

// Đảm bảo bảng TB_PanelSetting tồn tại và có key mặc định
try {
    $db->exec("IF OBJECT_ID('TB_PanelSetting','U') IS NULL CREATE TABLE TB_PanelSetting (SettingKey NVARCHAR(100) PRIMARY KEY, SettingValue NVARCHAR(500) NULL)");
    foreach (['reset_playtime_enabled' => '1', 'reset_playtime_silk' => '500', 'reset_playtime_limit_per_day' => '1'] as $k => $v) {
        $db->exec("IF NOT EXISTS (SELECT 1 FROM TB_PanelSetting WHERE SettingKey = N'$k') INSERT INTO TB_PanelSetting (SettingKey, SettingValue) VALUES (N'$k', N'$v')");
    }
} catch (Exception $e) { }

function getPanelSettings($db) {
    $out = ['reset_playtime_enabled' => 1, 'reset_playtime_silk' => 500, 'reset_playtime_limit_per_day' => 1];
    try {
        $stmt = $db->query("SELECT SettingKey, SettingValue FROM TB_PanelSetting WHERE SettingKey IN ('reset_playtime_enabled','reset_playtime_silk','reset_playtime_limit_per_day')");
        while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $k = trim($r['SettingKey'] ?? '');
            $v = trim($r['SettingValue'] ?? '');
            if ($k === 'reset_playtime_enabled') $out['reset_playtime_enabled'] = (int)$v;
            if ($k === 'reset_playtime_silk') $out['reset_playtime_silk'] = max(0, (int)$v);
            if ($k === 'reset_playtime_limit_per_day') $out['reset_playtime_limit_per_day'] = max(0, (int)$v);
        }
    } catch (Exception $e) { }
    return $out;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' || (isset($_REQUEST['action']) && $_REQUEST['action'] === 'get')) {
    $panel = getPanelSettings($db);
    echo json_encode([
        'success' => true,
        'reset_playtime_enabled' => $panel['reset_playtime_enabled'],
        'reset_playtime_silk' => $panel['reset_playtime_silk'],
        'reset_playtime_limit_per_day' => $panel['reset_playtime_limit_per_day']
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $action = $input['action'] ?? $_REQUEST['action'] ?? '';
    if ($action === 'set_panel') {
        if (!isLoggedIn() || !isAdmin()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Yêu cầu đăng nhập admin.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $enabled = isset($input['reset_playtime_enabled']) ? (int)$input['reset_playtime_enabled'] : null;
        $silk = isset($input['reset_playtime_silk']) ? (int)$input['reset_playtime_silk'] : null;
        $limit = isset($input['reset_playtime_limit_per_day']) ? (int)$input['reset_playtime_limit_per_day'] : null;
        try {
            if ($enabled !== null) {
                $st = $db->prepare("UPDATE TB_PanelSetting SET SettingValue = ? WHERE SettingKey = N'reset_playtime_enabled'");
                $st->execute([$enabled ? '1' : '0']);
                if ($st->rowCount() === 0) $db->prepare("INSERT INTO TB_PanelSetting (SettingKey, SettingValue) VALUES (N'reset_playtime_enabled', ?)")->execute([$enabled ? '1' : '0']);
            }
            if ($silk !== null && $silk >= 0) {
                $st = $db->prepare("UPDATE TB_PanelSetting SET SettingValue = ? WHERE SettingKey = N'reset_playtime_silk'");
                $st->execute([(string)$silk]);
                if ($st->rowCount() === 0) $db->prepare("INSERT INTO TB_PanelSetting (SettingKey, SettingValue) VALUES (N'reset_playtime_silk', ?)")->execute([(string)$silk]);
            }
            if ($limit !== null && $limit >= 0) {
                $st = $db->prepare("UPDATE TB_PanelSetting SET SettingValue = ? WHERE SettingKey = N'reset_playtime_limit_per_day'");
                $st->execute([(string)$limit]);
                if ($st->rowCount() === 0) $db->prepare("INSERT INTO TB_PanelSetting (SettingKey, SettingValue) VALUES (N'reset_playtime_limit_per_day', ?)")->execute([(string)$limit]);
            }
            echo json_encode(['success' => true, 'panel' => getPanelSettings($db)], JSON_UNESCAPED_UNICODE);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }
}

echo json_encode(['success' => false, 'error' => 'Invalid action'], JSON_UNESCAPED_UNICODE);
