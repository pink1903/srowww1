<?php
/**
 * API lấy icon + tên theo CodeName (Shard _RefObjCommon).
 * GET: codenames=CODE1,CODE2,... (hoặc codename=CODE) – trả về map CodeName -> { icon, name }.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../connection_manager.php';
require_once __DIR__ . '/../includes/textdata_names_helper.php';
require_once __DIR__ . '/../includes/icon_path_helper.php';

$codenames = [];
if (!empty($_GET['codenames'])) {
	$codenames = array_map('trim', explode(',', (string)$_GET['codenames']));
}
if (!empty($_GET['codename'])) {
	$codenames[] = trim((string)$_GET['codename']);
}
$codenames = array_values(array_unique(array_filter($codenames)));
if (empty($codenames)) {
	echo json_encode(['success' => true, 'icons' => (object)[]], JSON_UNESCAPED_UNICODE);
	exit;
}

$baseItemPath = 'images/equipment/item/';
$defaultIcon = 'images/equipment/icon_default.PNG';
$physicalItemBase = __DIR__ . '/../images/equipment/item';
$result = [];

try {
	$shard = ConnectionManager::getShardDB();
	foreach ($codenames as $code) {
		$code = trim($code);
		if ($code === '') continue;
		$entry = ['icon' => $defaultIcon, 'name' => $code];
		try {
			$stmt = $shard->prepare("SELECT RTRIM(CodeName128) AS CodeName128, AssocFileIcon128 FROM _RefObjCommon WITH (NOLOCK) WHERE RTRIM(CodeName128) = ?");
			$stmt->execute([$code]);
			$row = $stmt->fetch(PDO::FETCH_ASSOC);
			if ($row) {
				$iconFile = trim($row['AssocFileIcon128'] ?? '');
				if ($iconFile !== '') $entry['icon'] = resolveItemIconPath($iconFile, $baseItemPath, $defaultIcon, $physicalItemBase);
				$entry['name'] = trim($row['CodeName128'] ?? $code);
			}
		} catch (Exception $e) { }
		$textName = getTextdataItemName($code);
		if ($textName !== '' && $textName !== $code) $entry['name'] = $textName;
		else {
			try {
				$logDb = ConnectionManager::getLogDB();
				$st2 = $logDb->prepare("SELECT TOP 1 Name FROM Itemname WITH (NOLOCK) WHERE RTRIM(ItemcodeName) = ?");
				$st2->execute([$code]);
				$n = $st2->fetch(PDO::FETCH_ASSOC);
				if ($n && isset($n['Name']) && trim($n['Name']) !== '') $entry['name'] = trim($n['Name']);
			} catch (Exception $e) { }
		}
		$result[$code] = $entry;
	}
	$missing = [];
	foreach ($result as $k => $e) { if ($e['icon'] === $defaultIcon) $missing[] = $k; }
	if (!empty($missing)) {
		$placeholders = implode(',', array_fill(0, count($missing), '?'));
		$stmt = $shard->prepare("SELECT RTRIM(CodeName128) AS CodeName128, AssocFileIcon128 FROM _RefObjCommon WITH (NOLOCK) WHERE LOWER(RTRIM(CodeName128)) IN ($placeholders)");
		$stmt->execute(array_map('strtolower', $missing));
		while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
			$code = trim($row['CodeName128'] ?? '');
			$key = null;
			foreach ($missing as $m) {
				if (strtolower($m) === strtolower($code)) { $key = $m; break; }
			}
			if ($key !== null) {
				$iconFile = trim($row['AssocFileIcon128'] ?? '');
				if ($iconFile !== '') {
					$result[$key]['icon'] = resolveItemIconPath($iconFile, $baseItemPath, $defaultIcon, $physicalItemBase);
					$tn = getTextdataItemName($key);
					$result[$key]['name'] = ($tn !== '' && $tn !== $key) ? $tn : $code;
				}
			}
		}
	}
	echo json_encode(['success' => true, 'icons' => $result], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
	echo json_encode(['success' => false, 'icons' => (object)[], 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
