<?php
/**
 * API: Đặt lại thời gian chơi (Reset Play Time)
 *
 * Điều kiện:
 * - Silk >= 500 (trừ 500 silk/lần)
 * - Tất cả nhân vật của tài khoản phải offline (EventID = 6 = logout)
 * - Tối đa 1 lần mỗi ngày
 *
 * Thực hiện: UPDATE TB_User SET AccPlayTime = 0, LatestUpdateTime_ToPlayTime = 0
 */

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

session_start();

require_once __DIR__ . '/../includes/auth_helper.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Vui lòng đăng nhập.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed. Use POST.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$userJID = (int)($_SESSION['user_id'] ?? 0);

try {
    require_once __DIR__ . '/../connection_manager.php';

    $accountDb = ConnectionManager::getAccountDB();
    $logDb = ConnectionManager::getLogDB();
    $shardDb = ConnectionManager::getShardDB();

    // 0. Đọc cài đặt từ TB_PanelSetting
    $resetEnabled = 1;
    $RESET_PLAYTIME_SILK_COST = 500;
    $limitPerDay = 1;
    try {
        $stmtSet = $accountDb->query("SELECT SettingKey, SettingValue FROM TB_PanelSetting WHERE SettingKey IN ('reset_playtime_enabled','reset_playtime_silk','reset_playtime_limit_per_day')");
        if ($stmtSet) {
            while ($r = $stmtSet->fetch(PDO::FETCH_ASSOC)) {
                $k = trim($r['SettingKey'] ?? '');
                $v = trim($r['SettingValue'] ?? '');
                if ($k === 'reset_playtime_enabled') $resetEnabled = (int)$v;
                if ($k === 'reset_playtime_silk') $RESET_PLAYTIME_SILK_COST = max(0, (int)$v);
                if ($k === 'reset_playtime_limit_per_day') $limitPerDay = max(0, (int)$v);
            }
        }
    } catch (Exception $e) { }
    if ($resetEnabled !== 1) {
        echo json_encode(['success' => false, 'message' => 'Chức năng đặt lại thời gian chơi tạm thời đã tắt.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 1. Lấy StrUserID (username) từ TB_User
    $stmtUser = $accountDb->prepare("SELECT StrUserID FROM TB_User WHERE JID = ?");
    $stmtUser->execute([$userJID]);
    $user = $stmtUser->fetch();
    if (!$user || empty($user['StrUserID'])) {
        echo json_encode(['success' => false, 'message' => 'Không tìm thấy tài khoản.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $strUserID = $user['StrUserID'];

    // 2. Kiểm tra Silk đủ theo cài đặt
    $stmtSilk = $accountDb->prepare("SELECT silk_own FROM SK_Silk WHERE JID = ?");
    $stmtSilk->execute([$userJID]);
    $silkRow = $stmtSilk->fetch();
    $currentSilk = $silkRow ? (int)($silkRow['silk_own'] ?? 0) : 0;
    if ($currentSilk < $RESET_PLAYTIME_SILK_COST) {
        echo json_encode([
            'success' => false,
            'message' => 'Không đủ Silk. Cần ' . number_format($RESET_PLAYTIME_SILK_COST) . ' Silk để đặt lại thời gian chơi. Silk hiện tại: ' . number_format($currentSilk) . '.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 3. Lấy danh sách CharID của user từ Shard
    $stmtChars = $shardDb->prepare("
        SELECT c.CharID, c.CharName16
        FROM _Char c
        INNER JOIN _User u ON c.CharID = u.CharID
        WHERE u.UserJID = ?
    ");
    $stmtChars->execute([$userJID]);
    $characters = $stmtChars->fetchAll(PDO::FETCH_ASSOC);

    // 4. Kiểm tra từng nhân vật có đang online không (EventID != 6 nghĩa là đang online)
    // _LogEventChar: EventID 4=login?, 5=?, 6=logout. Chỉ khi EventID = 6 (logout) mới cho phép reset.
    foreach ($characters as $char) {
        $charID = (int)($char['CharID'] ?? 0);
        if ($charID <= 0) continue;

        $checkOnlineStmt = $logDb->prepare("
            SELECT TOP 1 EventID
            FROM _LogEventChar
            WHERE CharID = ? AND EventID > 3 AND EventID < 7
            ORDER BY EventTime DESC
        ");
        $checkOnlineStmt->execute([$charID]);
        $result = $checkOnlineStmt->fetch();
        if ($result && (int)($result['EventID'] ?? 0) !== 6) {
            echo json_encode([
                'success' => false,
                'message' => 'Nhân vật đang online không thể thực hiện chức năng này. Vui lòng thoát game trước.'
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    // 5. Kiểm tra đã dùng 1 lần trong ngày chưa (bảng LogResetPlayTime)
    $tableCheck = $accountDb->query("
        SELECT COUNT(*) as cnt FROM sys.tables WHERE name = 'LogResetPlayTime'
    ");
    if ($tableCheck && (int)$tableCheck->fetch()['cnt'] === 0) {
        $accountDb->exec("
            CREATE TABLE [dbo].[LogResetPlayTime] (
                [UserJID] INT NOT NULL,
                [ResetDate] DATE NOT NULL,
                PRIMARY KEY ([UserJID], [ResetDate])
            )
        ");
    }

    $stmtUsed = $accountDb->prepare("
        SELECT COUNT(*) AS cnt FROM LogResetPlayTime
        WHERE UserJID = ? AND ResetDate = CAST(GETDATE() AS DATE)
    ");
    $stmtUsed->execute([$userJID]);
    $usedCount = (int)($stmtUsed->fetch()['cnt'] ?? 0);
    if ($limitPerDay > 0 && $usedCount >= $limitPerDay) {
        echo json_encode([
            'success' => false,
            'message' => 'Bạn đã sử dụng chức năng đặt lại thời gian chơi đủ ' . $limitPerDay . ' lần trong ngày. Chỉ được tối đa ' . $limitPerDay . ' lần/ngày.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 6. Trừ Silk theo cài đặt
    $stmtDeduct = $accountDb->prepare("
        UPDATE SK_Silk SET silk_own = silk_own - ? WHERE JID = ? AND silk_own >= ?
    ");
    $stmtDeduct->execute([$RESET_PLAYTIME_SILK_COST, $userJID, $RESET_PLAYTIME_SILK_COST]);
    if ($stmtDeduct->rowCount() === 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Không thể trừ Silk. Vui lòng thử lại.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 7. Đặt lại thời gian chơi: AccPlayTime = 0, LatestUpdateTime_ToPlayTime = 0
    $stmtReset = $accountDb->prepare("
        UPDATE TB_User
        SET AccPlayTime = 0, LatestUpdateTime_ToPlayTime = 0
        WHERE StrUserID = ?
    ");
    $stmtReset->execute([$strUserID]);
    if ($stmtReset->rowCount() === 0) {
        // Hoàn silk nếu update thất bại (optional)
        $accountDb->prepare("UPDATE SK_Silk SET silk_own = silk_own + ? WHERE JID = ?")
            ->execute([$RESET_PLAYTIME_SILK_COST, $userJID]);
        echo json_encode([
            'success' => false,
            'message' => 'Không thể cập nhật thời gian chơi. Vui lòng thử lại.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 8. Ghi log đã dùng (1 lần/ngày)
    $stmtLog = $accountDb->prepare("
        INSERT INTO LogResetPlayTime (UserJID, ResetDate) VALUES (?, CAST(GETDATE() AS DATE))
    ");
    $stmtLog->execute([$userJID]);

    echo json_encode([
        'success' => true,
        'message' => 'Đặt lại thời gian chơi thành công! Đã trừ ' . number_format($RESET_PLAYTIME_SILK_COST) . ' Silk.',
        'silk_remaining' => $currentSilk - $RESET_PLAYTIME_SILK_COST
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    error_log("reset_playtime API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi hệ thống: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
