<?php
/**
 * Đọc textdata_names.txt (định dạng: CodeName[TAB]Tên hiển thị) trả về map CodeName -> Tên.
 * File nằm tại wwww/textdata_names.txt (hoặc TEXTDATA_NAMES_PATH). Fallback: trang_tinh/textdata_names.txt.
 * Cách dùng giống trang_tinh: ưu tiên tên trong file, sau đó Itemname (Log DB).
 */
function getTextdataNamesMap() {
	static $cache = null;
	if ($cache !== null) return $cache;
	$map = [];
	$byLower = [];
	$paths = [];
	if (defined('TEXTDATA_NAMES_PATH') && TEXTDATA_NAMES_PATH !== '') {
		$paths[] = TEXTDATA_NAMES_PATH;
	}
	$paths[] = __DIR__ . '/../textdata_names.txt';
	$paths[] = __DIR__ . '/../../trang_tinh/textdata_names.txt';
	$path = null;
	foreach ($paths as $p) {
		if (is_file($p) && is_readable($p)) {
			$path = $p;
			break;
		}
	}
	if ($path === null) {
		$cache = ['map' => [], 'by_lower' => []];
		return $cache;
	}
	$lines = @file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
	if (!is_array($lines)) {
		$cache = ['map' => [], 'by_lower' => []];
		return $cache;
	}
	foreach ($lines as $line) {
		$line = trim($line);
		if ($line === '') continue;
		$parts = preg_split('/\t+/', $line, 2);
		$code = trim($parts[0] ?? '');
		$name = isset($parts[1]) ? trim($parts[1]) : '';
		if ($code !== '') {
			$map[$code] = $name;
			$byLower[strtolower($code)] = $name;
		}
	}
	$cache = ['map' => $map, 'by_lower' => $byLower];
	return $cache;
}

/**
 * Lấy tên hiển thị cho một CodeName từ textdata_names.txt.
 * @param string $codename
 * @return string Tên hiển thị hoặc codename nếu không có trong file.
 */
function getTextdataItemName($codename) {
	$codename = trim($codename);
	if ($codename === '') return '';
	$data = getTextdataNamesMap();
	$name = $data['map'][$codename] ?? $data['by_lower'][strtolower($codename)] ?? '';
	return $name !== '' ? $name : $codename;
}
