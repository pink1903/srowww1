<?php
/**
 * API thực hiện luyện hóa: tiêu thụ N item tại N slot, tạo 1 item đầu ra vào StorageChest.
 * POST: char_id, slots (mảng slot 13-108), input_count (2-10). Hoặc legacy: slot1, slot2.
 */
header('Content-Type: application/json; charset=utf-8');
session_start();
require_once __DIR__ . '/../includes/auth_helper.php';
if (!isLoggedIn()) {
	http_response_code(401);
	echo json_encode(['success' => false, 'error' => 'Vui lòng đăng nhập.'], JSON_UNESCAPED_UNICODE);
	exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	echo json_encode(['success' => false, 'error' => 'Method not allowed.'], JSON_UNESCAPED_UNICODE);
	exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$charId = (int)($input['char_id'] ?? 0);
$slots = isset($input['slots']) ? (array)$input['slots'] : null;
$inputCount = (int)($input['input_count'] ?? 0);
if ($slots === null && isset($input['slot1'], $input['slot2'])) {
	$slots = [(int)$input['slot1'], (int)$input['slot2']];
	$inputCount = 2;
}
$slots = array_map('intval', $slots ?: []);
$slots = array_values(array_unique(array_filter($slots, function ($s) { return $s >= 13 && $s <= 108; })));

if ($charId <= 0 || $inputCount < 2 || $inputCount > 10 || count($slots) !== $inputCount) {
	echo json_encode(['success' => false, 'error' => 'Chọn đúng ' . $inputCount . ' slot khác nhau trong túi đồ (13–108).'], JSON_UNESCAPED_UNICODE);
	exit;
}

require_once __DIR__ . '/../connection_manager.php';
require_once __DIR__ . '/../includes/ensure_refine_schema.php';

try {
	$shard = ConnectionManager::getShardDB();
	$filter = ConnectionManager::getFilterDB();
	$userJid = (int)$_SESSION['user_id'];

	$stmt = $shard->prepare("SELECT c.CharID, RTRIM(c.CharName16) AS CharName16 FROM _Char c INNER JOIN _User u ON c.CharID = u.CharID WHERE u.UserJID = ? AND c.CharID = ?");
	$stmt->execute([$userJid, $charId]);
	$char = $stmt->fetch(PDO::FETCH_ASSOC);
	if (!$char) {
		echo json_encode(['success' => false, 'error' => 'Nhân vật không thuộc tài khoản của bạn.'], JSON_UNESCAPED_UNICODE);
		exit;
	}
	$charname = $char['CharName16'];

	$placeholders = implode(',', array_fill(0, count($slots), '?'));
	$stmt = $shard->prepare("
		SELECT inv.Slot, inv.ItemID, i.ID64, i.RefItemID, i.OptLevel, r.CodeName128
		FROM _Inventory inv
		INNER JOIN _Items i ON i.ID64 = inv.ItemID
		INNER JOIN _RefObjCommon r ON r.ID = i.RefItemID
		WHERE inv.CharID = ? AND inv.Slot IN ($placeholders)
	");
	$stmt->execute(array_merge([$charId], $slots));
	$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
	if (count($rows) !== $inputCount) {
		echo json_encode(['success' => false, 'error' => 'Các slot phải chứa đủ ' . $inputCount . ' item hợp lệ.'], JSON_UNESCAPED_UNICODE);
		exit;
	}

	$userItems = [];
	foreach ($rows as $row) {
		$userItems[] = [
			'codename' => trim($row['CodeName128'] ?? ''),
			'opt' => (int)($row['OptLevel'] ?? 0),
			'slot' => (int)($row['Slot'] ?? 0),
		];
	}

	$hasInputTable = false;
	try {
		$filter->query("SELECT 1 FROM RefineRecipeInput WHERE 1=0");
		$hasInputTable = true;
	} catch (Exception $e) { }

	$allRecipes = $filter->query("SELECT Id, Input1CodeName, Input2CodeName, RequireOptLevel, OutputCodeName, ISNULL(SuccessRate, 100) AS SuccessRate FROM RefineRecipe")->fetchAll(PDO::FETCH_ASSOC);
	// Lấy Id recipe không phụ thuộc chữ hoa/thường (PDO SQL Server có thể trả về Id/ID)
	$getRecipeId = function ($r) {
		if (isset($r['Id']) && $r['Id'] !== '' && $r['Id'] !== null) return (int)$r['Id'];
		if (isset($r['id']) && $r['id'] !== '' && $r['id'] !== null) return (int)$r['id'];
		$rLower = array_change_key_case((array)$r, CASE_LOWER);
		return (int)($rLower['id'] ?? 0);
	};
	$matched = null;
	$matchedReqInputs = [];
	$matchedInputIndex = [];
	// Hàm lấy Quantity từ row (PDO SQL Server có thể trả về Quantity/quantity/QUANTITY)
	$getRowQuantity = function ($row) {
		if (isset($row['Quantity']) && $row['Quantity'] !== '' && $row['Quantity'] !== null) return max(1, (int)$row['Quantity']);
		if (isset($row['quantity']) && $row['quantity'] !== '' && $row['quantity'] !== null) return max(1, (int)$row['quantity']);
		$rowLower = array_change_key_case((array)$row, CASE_LOWER);
		if (isset($rowLower['quantity'])) return max(1, (int)$rowLower['quantity']);
		foreach ($row as $k => $v) {
			if (strcasecmp($k, 'Quantity') === 0 && $v !== '' && $v !== null) return max(1, (int)$v);
		}
		return 1;
	};
	foreach ($allRecipes as $r) {
		$reqInputs = [];
		if ($hasInputTable) {
			$recipeId = $getRecipeId($r);
			if ($recipeId > 0) {
				$st2 = $filter->prepare("SELECT CodeName, Quantity, RequireOptLevel FROM RefineRecipeInput WHERE RecipeId = ? ORDER BY SlotIndex");
				$st2->execute([$recipeId]);
				while ($row = $st2->fetch(PDO::FETCH_ASSOC)) {
					$qty = $getRowQuantity($row);
					$reqInputs[] = [
						'codename' => trim($row['CodeName'] ?? $row['codename'] ?? ''),
						'quantity' => $qty,
						'require_opt' => (int)($row['RequireOptLevel'] ?? $row['requireoptlevel'] ?? 0),
					];
				}
			}
		}
		if (count($reqInputs) === 0 && trim($r['Input1CodeName'] ?? '') !== '' && trim($r['Input2CodeName'] ?? '') !== '') {
			$reqInputs = [
				['codename' => trim($r['Input1CodeName']), 'quantity' => 1, 'require_opt' => (int)($r['RequireOptLevel'] ?? 0)],
				['codename' => trim($r['Input2CodeName']), 'quantity' => 1, 'require_opt' => 0],
			];
		}
		if (count($reqInputs) !== $inputCount) continue;
		$required = [];
		foreach ($reqInputs as $inp) {
			$required[] = ['codename' => $inp['codename'], 'require_opt' => $inp['require_opt']];
		}
		if (count($required) !== count($userItems)) continue;
		$used = array_fill(0, count($userItems), false);
		$inputToUserIndex = [];
		$ok = true;
		foreach ($required as $j => $req) {
			$found = false;
			foreach ($userItems as $i => $u) {
				if ($used[$i]) continue;
				if ($u['codename'] === $req['codename'] && $u['opt'] >= $req['require_opt']) {
					$used[$i] = true;
					$inputToUserIndex[$j] = $i;
					$found = true;
					break;
				}
			}
			if (!$found) { $ok = false; break; }
		}
		if ($ok) {
			$matched = $r;
			$matchedReqInputs = $reqInputs;
			$matchedInputIndex = $inputToUserIndex;
			break;
		}
	}

	if (!$matched) {
		echo json_encode(['success' => false, 'error' => 'Các item này không khớp công thức luyện hóa hoặc chưa đủ điều kiện cường hóa.'], JSON_UNESCAPED_UNICODE);
		exit;
	}

	$successRate = min(100, max(0, (int)($matched['SuccessRate'] ?? 100)));
	$roll = mt_rand(1, 100);
	$refinedSuccess = ($roll <= $successRate);

	$outputCode = trim($matched['OutputCodeName'] ?? '');
	$outputRefId = 0;
	if ($refinedSuccess) {
		$stmt = $shard->prepare("SELECT ID FROM _RefObjCommon WITH (NOLOCK) WHERE RTRIM(CodeName128) = ?");
		$stmt->execute([$outputCode]);
		$refRow = $stmt->fetch(PDO::FETCH_ASSOC);
		if (!$refRow) {
			echo json_encode(['success' => false, 'error' => 'Item đầu ra không tồn tại trong game: ' . $outputCode], JSON_UNESCAPED_UNICODE);
			exit;
		}
		$outputRefId = (int)$refRow['ID'];
	}

	require_once __DIR__ . '/../database.php';
	$filterDb = DatabaseConfig::DB_FILTER;
	// Luôn tiêu thụ item (ghi _InstantItemDeleteDelivery) – Count theo Quantity từ RefineRecipeInput (cài đặt admin)
	// Tải lại RefineRecipeInput cho đúng recipe đã match, đọc Quantity theo vị trí cột (không phụ thuộc tên cột)
	$slotToQuantity = [];
	$inputQuantitiesFromDb = [];
	$matchedRecipeId = $getRecipeId($matched);
	if ($hasInputTable && $matchedRecipeId > 0) {
		$stInput = $filter->prepare("SELECT CodeName, Quantity, RequireOptLevel FROM RefineRecipeInput WHERE RecipeId = ? ORDER BY SlotIndex");
		$stInput->execute([$matchedRecipeId]);
		$inputQuantitiesByIndex = [];
		while ($row = $stInput->fetch(PDO::FETCH_NUM)) {
			$q = max(1, (int)($row[1] ?? 1));
			$inputQuantitiesByIndex[] = $q;
			$inputQuantitiesFromDb[] = $q;
		}
		if (count($inputQuantitiesByIndex) === count($matchedInputIndex)) {
			foreach ($matchedInputIndex as $inputIdx => $userIdx) {
				$slot = (int)($rows[$userIdx]['Slot'] ?? 0);
				$qty = (int)($inputQuantitiesByIndex[$inputIdx] ?? 1);
				$slotToQuantity[$slot] = max(1, $qty);
			}
		}
	}
	if (empty($slotToQuantity)) {
		foreach ($matchedInputIndex as $inputIdx => $userIdx) {
			$slot = (int)($rows[$userIdx]['Slot'] ?? 0);
			$qty = (int)($matchedReqInputs[$inputIdx]['quantity'] ?? 1);
			$slotToQuantity[$slot] = max(1, $qty);
		}
	}
	$debugInserts = [];
	$debugRows = [];
	foreach ($rows as $idx => $row) {
		$slot = (int)($row['Slot'] ?? 0);
		$codeName = trim($row['CodeName128'] ?? '');
		$count = isset($slotToQuantity[$slot]) ? max(1, (int)$slotToQuantity[$slot]) : 1;
		$debugRows[] = ['Slot' => $slot, 'CodeName128' => $codeName, 'ItemID' => $row['ItemID'] ?? null, 'ID64' => $row['ID64'] ?? null];
		if ($slot >= 0 && $codeName !== '') {
			$sql = "INSERT INTO $filterDb.dbo._InstantItemDeleteDelivery (CharID, CodeName128, [Count], [Slot]) VALUES ($charId, " . $filter->quote($codeName) . ", " . (int)$count . ", $slot)";
			$filter->exec($sql);
			$debugInserts[] = [
				'CharID' => $charId,
				'CodeName128' => $codeName,
				'Count' => $count,
				'Slot' => $slot,
				'sql' => $sql,
			];
		}
	}

	if ($refinedSuccess) {
		$charnameShort = mb_substr($charname, 0, 30);
		$stmt = $filter->prepare("INSERT INTO StorageChest (Charname, ItemID, [From], [Count], [Date]) VALUES (?, ?, 'Refine', 1, GETDATE())");
		$stmt->execute([$charnameShort, $outputRefId]);
	}

	$out = [
		'success' => $refinedSuccess,
		'message' => $refinedSuccess
			? 'Luyện hóa thành công! Nhận ' . $outputCode . ' trong thùng đồ (Storage) khi vào game.'
			: 'Luyện hóa thất bại. Vật phẩm đã tiêu hao.',
		'output_codename' => $refinedSuccess ? $outputCode : null,
		'success_rate' => $successRate,
		'roll' => $roll,
		'debug' => [
			'char_id' => $charId,
			'char_name' => $charname,
			'slots_requested' => $slots,
			'rows_from_inventory' => $debugRows,
			'inserts_sent' => $debugInserts,
			'matched_recipe_id' => $matchedRecipeId,
			'input_quantities_from_db' => $inputQuantitiesFromDb,
			'slot_to_quantity' => $slotToQuantity,
			'matched_req_quantities' => array_map(function ($inp) { return (int)($inp['quantity'] ?? 1); }, $matchedReqInputs),
		],
	];
	echo json_encode($out, JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
	http_response_code(500);
	echo json_encode(['success' => false, 'error' => 'Lỗi: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
