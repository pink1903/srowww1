<?php
/**
 * API quản lý công thức luyện hóa (RefineRecipe + RefineRecipeInput). GET: danh sách. POST: action=add|delete.
 */
header('Content-Type: application/json; charset=utf-8');
session_start();
require_once __DIR__ . '/../../includes/auth_helper.php';
if (!isLoggedIn() || !isAdmin()) {
	http_response_code(403);
	echo json_encode(['success' => false, 'data' => [], 'error' => 'Yêu cầu đăng nhập admin.'], JSON_UNESCAPED_UNICODE);
	exit;
}
require_once __DIR__ . '/../../connection_manager.php';
require_once __DIR__ . '/../../includes/ensure_refine_schema.php';

try {
	$db = ConnectionManager::getFilterDB();
} catch (Exception $e) {
	echo json_encode(['success' => false, 'data' => [], 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
	exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
	try {
		$stmt = $db->query("SELECT Id, Name, Input1CodeName, Input2CodeName, RequireOptLevel, OutputCodeName, CreatedAt, ISNULL(SuccessRate, 100) AS SuccessRate FROM RefineRecipe ORDER BY Id ASC");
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
		echo json_encode(['success' => true, 'data' => $list], JSON_UNESCAPED_UNICODE);
	} catch (Exception $e) {
		if (strpos($e->getMessage(), 'Invalid object name') !== false) {
			echo json_encode(['success' => true, 'data' => []], JSON_UNESCAPED_UNICODE);
		} else {
			echo json_encode(['success' => false, 'data' => [], 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
		}
	}
	exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
	$action = $input['action'] ?? '';
	try {
		if ($action === 'add') {
			$name = trim($input['name'] ?? '');
			$output = trim($input['output_codename'] ?? '');
			$inputs = isset($input['inputs']) && is_array($input['inputs']) ? $input['inputs'] : [];
			if ($output === '') {
				echo json_encode(['success' => false, 'error' => 'Vui lòng nhập Item đầu ra (CodeName).'], JSON_UNESCAPED_UNICODE);
				exit;
			}
			$n = count($inputs);
			if ($n < 2 || $n > 10) {
				echo json_encode(['success' => false, 'error' => 'Số lượng item đầu vào phải từ 2 đến 10.'], JSON_UNESCAPED_UNICODE);
				exit;
			}
			$validInputs = [];
			foreach ($inputs as $i => $in) {
				$codename = trim($in['codename'] ?? $in['code_name'] ?? '');
				if ($codename === '') continue;
				$validInputs[] = [
					'codename' => $codename,
					'quantity' => max(1, min(99, (int)($in['quantity'] ?? 1))),
					'require_opt_level' => min(255, max(0, (int)($in['require_opt_level'] ?? 0))),
				];
			}
			if (count($validInputs) < 2) {
				echo json_encode(['success' => false, 'error' => 'Vui lòng nhập ít nhất 2 item đầu vào (CodeName).'], JSON_UNESCAPED_UNICODE);
				exit;
			}
			$successRate = min(100, max(0, (int)($input['success_rate'] ?? 100)));
			$db->beginTransaction();
			try {
				$stRecipe = $db->prepare("INSERT INTO RefineRecipe (Name, OutputCodeName, Input1CodeName, Input2CodeName, RequireOptLevel, SuccessRate) OUTPUT INSERTED.Id VALUES (?, ?, '', '', 0, ?)");
				$stRecipe->execute([$name === '' ? null : $name, $output, $successRate]);
				$row = $stRecipe->fetch(PDO::FETCH_ASSOC);
				$recipeId = (int)($row['Id'] ?? 0);
				$stInput = $db->prepare("INSERT INTO RefineRecipeInput (RecipeId, SlotIndex, CodeName, Quantity, RequireOptLevel) VALUES (?, ?, ?, ?, ?)");
				foreach ($validInputs as $idx => $in) {
					$stInput->execute([$recipeId, $idx + 1, $in['codename'], $in['quantity'], $in['require_opt_level']]);
				}
				$db->commit();
			} catch (Exception $e) {
				$db->rollBack();
				throw $e;
			}
			echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
		} elseif ($action === 'delete') {
			$id = (int)($input['id'] ?? 0);
			if ($id > 0) {
				try { $db->prepare("DELETE FROM RefineRecipeInput WHERE RecipeId = ?")->execute([$id]); } catch (Exception $e) { }
				$db->prepare("DELETE FROM RefineRecipe WHERE Id = ?")->execute([$id]);
			}
			echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
		} else {
			echo json_encode(['success' => false, 'error' => 'action không hợp lệ'], JSON_UNESCAPED_UNICODE);
		}
	} catch (Exception $e) {
		echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
	}
	exit;
}

echo json_encode(['success' => false, 'error' => 'Method not allowed'], JSON_UNESCAPED_UNICODE);
