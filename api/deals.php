<?php
header('Content-Type: application/json; charset=utf-8');
require_once '../includes/db.php';
require_once '../includes/functions.php';

$type = clean($_GET['type'] ?? 'all');
$store = clean($_GET['store'] ?? 'all');
$limit = isset($_GET['limit']) ? max(1, min(60, (int) $_GET['limit'])) : 40;

$validTypes = ['deal', 'free', 'release'];
$validStores = ['steam', 'epic', 'gog', 'playstation', 'xbox', 'nintendo', 'itch'];

$conditions = [];
$params = [];
$types = '';

if (in_array($type, $validTypes, true)) {
    $conditions[] = 'item_type = ?';
    $params[] = $type;
    $types .= 's';
}
if (in_array($store, $validStores, true)) {
    $conditions[] = 'store_slug = ?';
    $params[] = $store;
    $types .= 's';
}

$where = empty($conditions) ? '1=1' : implode(' AND ', $conditions);
$sql = "
    SELECT id, title, platform, store_slug, item_type, discount_pct, price_now, price_old, release_date, summary_ar, url, is_featured
    FROM game_deals
    WHERE $where
    ORDER BY is_featured DESC,
             FIELD(item_type, 'free', 'deal', 'release'),
             COALESCE(release_date, '2099-12-31') ASC,
             id DESC
    LIMIT ?
";

$params[] = $limit;
$types .= 'i';

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Sanitize URLs before outputting
$cleanItems = [];
foreach ($items as $item) {
    $href = safeUrl($item['url']);
    if (!$href) continue;
    $item['url'] = $href;
    $item['discount_pct'] = (int) $item['discount_pct'];
    $item['is_featured'] = (int) $item['is_featured'];
    $cleanItems[] = $item;
}

echo json_encode([
    'items' => $cleanItems,
    'stores' => getOfficialStores(),
], JSON_UNESCAPED_UNICODE);
