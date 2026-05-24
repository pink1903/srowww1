<?php
/**
 * API danh sách công thức luyện hóa (cho dashboard). GET: trả về recipes có input_count, inputs, name, icon.
 */
header('Content-Type: application/json; charset=utf-8');
// Luôn trả về JSON; bắt mọi lỗi để không in warning/notice ra response
$sendJson = function($success, $data, $error = '') {
	echo json_encode(['success' => (bool)$success, 'data' => $data ?: [], 'error' => $error], JSON_UNESCAPED_UNICODE);
	exit;
};
try {
	require_once __DIR__ . '/../connection_manager.php';
	require_once __DIR__ . '/../includes/textdata_names_helper.php';
	require_once __DIR__ . '/../includes/icon_path_helper.php';
} catch (Throwable $e) {
	$sendJson(true, [], '');
}
try {
	require_once __DIR__ . '/../includes/ensure_refine_schema.php';
	$db = ConnectionManager::getFilterDB();
} catch (Throwable $e) {
	$sendJson(true, [], '');
}
try {
	$cols = ['Id', 'Input1CodeName', 'Input2CodeName', 'RequireOptLevel', 'OutputCodeName'];
	try {
		$chk = $db->query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME = 'RefineRecipe' AND COLUMN_NAME = 'Name'");
		if ($chk && $chk->rowCount() > 0) $cols[] = 'Name';
		$chk2 = $db->query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME = 'RefineRecipe' AND COLUMN_NAME = 'SuccessRate'");
		if ($chk2 && $chk2->rowCount() > 0) $cols[] = 'ISNULL(SuccessRate, 100) AS SuccessRate';
	} catch (Exception $e) { }
	$stmt = $db->query("SELECT " . implode(', ', $cols) . " FROM RefineRecipe ORDER BY Id ASC");
	$list = $stmt->fetchAll(PDO::FETCH_ASSOC);
	$hasInputTable = false;
	try {
		$db->query("SELECT 1 FROM RefineRecipeInput WHERE 1=0");
		$hasInputTable = true;
	} catch (Exception $e) { }
	foreach ($list as &$it) {
		$rid = (int)($it['Id'] ?? 0);
		$it['inputs'] = [];
		$it['input_count'] = 0;
		if ($hasInputTable && $rid > 0) {
			$st2 = $db->prepare("SELECT SlotIndex, CodeName, Quantity, RequireOptLevel FROM RefineRecipeInput WHERE RecipeId = ? ORDER BY SlotIndex");
			$st2->execute([$rid]);
			while ($row = $st2->fetch(PDO::FETCH_ASSOC)) {
				$it['inputs'][] = [
					'slot_index' => (int)$row['SlotIndex'],
					'codename' => trim($row['CodeName'] ?? ''),
					'quantity' => (int)($row['Quantity'] ?? 1),
					'require_opt_level' => (int)($row['RequireOptLevel'] ?? 0),
				];
			}
			$it['input_count'] = count($it['inputs']);
		}
		if ($it['input_count'] === 0 && trim($it['Input1CodeName'] ?? '') !== '' && trim($it['Input2CodeName'] ?? '') !== '') {
			$it['input_count'] = 2;
			$it['inputs'] = [
				['slot_index' => 1, 'codename' => trim($it['Input1CodeName']), 'quantity' => 1, 'require_opt_level' => (int)($it['RequireOptLevel'] ?? 0)],
				['slot_index' => 2, 'codename' => trim($it['Input2CodeName']), 'quantity' => 1, 'require_opt_level' => 0],
			];
		}
	}
	unset($it);

	$baseItemPath = 'images/equipment/item/';
	$defaultIcon = 'images/equipment/icon_default.PNG';
	$physicalItemBase = __DIR__ . '/../images/equipment/item';
	$codenames = [];
	foreach ($list as $rec) {
		foreach ($rec['inputs'] ?? [] as $inp) {
			$c = trim($inp['codename'] ?? '');
			if ($c !== '') $codenames[$c] = true;
		}
		if (!empty($rec['OutputCodeName'])) $codenames[trim($rec['OutputCodeName'])] = true;
	}
	$codenames = array_keys($codenames);
	$iconMap = [];
	$nameMap = [];
	if (!empty($codenames)) {
		try {
			$shard = ConnectionManager::getShardDB();
			$placeholders = implode(',', array_fill(0, count($codenames), '?'));
			$stmt = $shard->prepare("SELECT RTRIM(CodeName128) AS CodeName128, AssocFileIcon128 FROM _RefObjCommon WITH (NOLOCK) WHERE LOWER(RTRIM(CodeName128)) IN ($placeholders)");
			$stmt->execute(array_map('strtolower', $codenames));
			while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
				$code = trim($row['CodeName128'] ?? '');
				$iconFile = trim($row['AssocFileIcon128'] ?? '');
				$iconPath = resolveItemIconPath($iconFile, $baseItemPath, $defaultIcon, $physicalItemBase);
				$iconMap[strtolower($code)] = $iconPath;
			}
			$logDb = null;
			try { $logDb = ConnectionManager::getLogDB(); } catch (Exception $e) { }
			if ($logDb) {
				$st2 = $logDb->prepare("SELECT RTRIM(ItemcodeName) AS ItemcodeName, Name FROM Itemname WITH (NOLOCK) WHERE LOWER(RTRIM(ItemcodeName)) IN ($placeholders)");
				$st2->execute(array_map('strtolower', $codenames));
				while ($row = $st2->fetch(PDO::FETCH_ASSOC)) {
					$nameMap[strtolower(trim($row['ItemcodeName'] ?? ''))] = trim($row['Name'] ?? '');
				}
			}
		} catch (Exception $e) { }
	}
	foreach ($list as &$rec) {
		foreach ($rec['inputs'] ?? [] as &$inp) {
			$c = trim($inp['codename'] ?? '');
			$ck = strtolower($c);
			$inp['icon'] = $iconMap[$ck] ?? $defaultIcon;
			$textName = getTextdataItemName($c);
			$inp['name'] = ($textName !== '' && $textName !== $c) ? $textName : ($nameMap[$ck] ?? $c);
		}
		unset($inp);
		$outCode = trim($rec['OutputCodeName'] ?? '');
		$outKey = strtolower($outCode);
		$rec['output_icon'] = $iconMap[$outKey] ?? $defaultIcon;
		$outTextName = getTextdataItemName($outCode);
		$rec['output_name'] = ($outTextName !== '' && $outTextName !== $outCode) ? $outTextName : ($nameMap[$outKey] ?? $outCode);
	}
	unset($rec);

	echo json_encode(['success' => true, 'data' => $list], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
	$msg = $e->getMessage();
	if (strpos($msg, 'Invalid object name') !== false || strpos($msg, 'refine') !== false) {
		$sendJson(true, [], '');
	}
	$sendJson(false, [], $msg);
}
