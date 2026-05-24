<?php
/**
 * API lấy 3 túi đồ của nhân vật để luyện hóa. GET: char_id=<CharID>
 */
header('Content-Type: application/json; charset=utf-8');
session_start();
require_once __DIR__ . '/../includes/auth_helper.php';
if (!isLoggedIn()) {
	http_response_code(401);
	echo json_encode(['success' => false, 'error' => 'Vui lòng đăng nhập.'], JSON_UNESCAPED_UNICODE);
	exit;
}
$charId = isset($_GET['char_id']) ? (int)$_GET['char_id'] : 0;
if ($charId <= 0) {
	echo json_encode(['success' => false, 'error' => 'Chọn nhân vật.'], JSON_UNESCAPED_UNICODE);
	exit;
}
require_once __DIR__ . '/../connection_manager.php';
require_once __DIR__ . '/../includes/textdata_names_helper.php';
require_once __DIR__ . '/../includes/icon_path_helper.php';

$baseItemPath = 'images/equipment/item/';
$defaultIcon = 'images/equipment/icon_default.PNG';
$physicalItemBase = __DIR__ . '/../images/equipment/item';

function itemToInfoRefine($row, $slot, $baseItemPath, $defaultIcon, $logDb, $physicalBase = null) {
	$codeName = isset($row['CodeName128']) ? trim($row['CodeName128']) : '';
	$iconFile = isset($row['AssocFileIcon128']) ? trim($row['AssocFileIcon128']) : '';
	$iconPath = resolveItemIconPath($iconFile, $baseItemPath, $defaultIcon, $physicalBase);
	$name = getTextdataItemName($codeName);
	if (($name === '' || $name === $codeName) && $logDb && $codeName !== '') {
		try {
			$st = $logDb->prepare("SELECT TOP 1 Name FROM Itemname WHERE RTRIM(ItemcodeName) = ?");
			$st->execute([$codeName]);
			$n = $st->fetch(PDO::FETCH_ASSOC);
			if ($n && isset($n['Name']) && trim($n['Name']) !== '') $name = trim($n['Name']);
		} catch (Exception $e) { }
	}
	if ($name === '' || $name === $codeName) $name = $codeName;
	return [
		'slot' => (int)$slot,
		'itemId' => isset($row['ID64']) ? (string)$row['ID64'] : '',
		'refItemId' => isset($row['RefItemID']) ? (int)$row['RefItemID'] : 0,
		'codeName' => $codeName,
		'name' => $name,
		'icon' => $iconPath,
		'optLevel' => isset($row['OptLevel']) ? (int)$row['OptLevel'] : 0,
	];
}

try {
	$shard = ConnectionManager::getShardDB();
	$userJid = (int)$_SESSION['user_id'];
	$stmt = $shard->prepare("SELECT c.CharID, RTRIM(c.CharName16) AS CharName16 FROM _Char c INNER JOIN _User u ON c.CharID = u.CharID WHERE u.UserJID = ? AND c.CharID = ?");
	$stmt->execute([$userJid, $charId]);
	$char = $stmt->fetch(PDO::FETCH_ASSOC);
	if (!$char) {
		echo json_encode(['success' => false, 'error' => 'Nhân vật không thuộc tài khoản của bạn.'], JSON_UNESCAPED_UNICODE);
		exit;
	}
	$logDb = null;
	try { $logDb = ConnectionManager::getLogDB(); } catch (Exception $e) { }

	$bag1 = []; $bag2 = []; $bag3 = [];
	foreach ([['bag1', 13, 44], ['bag2', 45, 76], ['bag3', 77, 108]] as $bagDef) {
		$bagName = $bagDef[0]; $low = $bagDef[1]; $high = $bagDef[2];
		$q = "SELECT inv.Slot, inv.ItemID, i.ID64, i.RefItemID, i.Data, i.OptLevel, r.CodeName128, r.AssocFileIcon128
			FROM _Inventory inv
			LEFT JOIN _Items i ON i.ID64 = inv.ItemID AND inv.ItemID != 0
			LEFT JOIN _RefObjCommon r ON r.ID = i.RefItemID
			WHERE inv.CharID = ? AND inv.Slot BETWEEN $low AND $high AND inv.ItemID != 0 ORDER BY inv.Slot";
		$stmt = $shard->prepare($q);
		$stmt->execute([$charId]);
		$out = [];
		while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
			if (!empty($row['ID64']) && !empty($row['CodeName128'])) {
				$out[] = itemToInfoRefine($row, (int)$row['Slot'], $baseItemPath, $defaultIcon, $logDb, $physicalItemBase);
			}
		}
		if ($bagName === 'bag1') $bag1 = $out; elseif ($bagName === 'bag2') $bag2 = $out; else $bag3 = $out;
	}
	echo json_encode(['success' => true, 'char_name' => $char['CharName16'], 'bag1' => $bag1, 'bag2' => $bag2, 'bag3' => $bag3], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
	http_response_code(500);
	echo json_encode(['success' => false, 'error' => 'Lỗi: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
