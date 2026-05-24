<?php
/**
 * Resolve icon path cho thùng đồ / công thức: hỗ trợ cả file .ddj và .png.
 * Nếu có thư mục vật lý ($physicalBase), ưu tiên file tồn tại (.ddj hoặc .png).
 *
 * @param string $assocFileIcon128 Giá trị AssocFileIcon128 từ _RefObjCommon
 * @param string $baseItemPath     URL prefix (vd: 'images/equipment/item/')
 * @param string $defaultIcon      URL icon mặc định khi không có file
 * @param string|null $physicalBase Đường dẫn vật lý tới thư mục item (vd: __DIR__.'/../images/equipment/item/'). Null = không kiểm tra file, dùng .png thay .ddj
 * @return string URL icon (baseItemPath + file)
 */
function resolveItemIconPath($assocFileIcon128, $baseItemPath, $defaultIcon, $physicalBase = null) {
	$iconFile = trim($assocFileIcon128 ?? '');
	if ($iconFile === '') return $defaultIcon;

	$iconRel = str_replace('\\', '/', $iconFile);
	if (preg_match('#^item/?#i', $iconRel)) $iconRel = preg_replace('#^item/?#i', '', $iconRel);

	$ext = strtolower(substr($iconRel, -4));
	if ($ext === '.ddj') {
		if ($physicalBase !== null && $physicalBase !== '') {
			$base = rtrim(str_replace('\\', '/', $physicalBase), '/');
			$pathDdj = $base . '/' . $iconRel;
			$pathPng = $base . '/' . substr($iconRel, 0, -4) . '.png';
			if (is_file($pathDdj) && is_readable($pathDdj)) return $baseItemPath . $iconRel;
			if (is_file($pathPng) && is_readable($pathPng)) return $baseItemPath . substr($iconRel, 0, -4) . '.png';
		}
		return $baseItemPath . $iconRel;
	}

	if (strpos($iconRel, '.') === false) $iconRel .= '.png';
	return $baseItemPath . $iconRel;
}
