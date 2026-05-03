<?php
// Set response content type to JSON with UTF-8 encoding
header('Content-Type: application/json; charset=utf-8');

// Include database connection and helper functions
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Get and trim the search query
$q = trim($_GET['q'] ?? '');
$results = [];

// Only search if the query is at least 2 characters long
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

// Output JSON response
echo json_encode(['results' => $results], JSON_UNESCAPED_UNICODE);
