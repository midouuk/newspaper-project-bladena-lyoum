<?php
header('Content-Type: application/json; charset=utf-8');
require_once '../includes/db.php';
require_once '../includes/functions.php';

$q = trim($_GET['q'] ?? '');
$results = [];

if (mb_strlen($q) >= 2) {
    $stmt = $conn->prepare("
        SELECT a.title, a.slug, a.summary, c.name AS category_name
        FROM articles a JOIN categories c ON a.category_id = c.id
        WHERE (a.title LIKE ? OR a.summary LIKE ?)
        AND a.status = 'published'
        ORDER BY a.published_at DESC LIMIT 10
    ");
    $like = "%$q%";
    $stmt->bind_param('ss', $like, $like);
    $stmt->execute();
    $results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

echo json_encode(['results' => $results], JSON_UNESCAPED_UNICODE);
