<?php
require_once 'auth-check.php';
require_once '../includes/db.php';

$id = (int)($_GET['id'] ?? 0);
if ($id > 0) {
    $stmt = $conn->prepare("DELETE FROM articles WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
}
header('Location: articles.php?msg=deleted');
exit;
