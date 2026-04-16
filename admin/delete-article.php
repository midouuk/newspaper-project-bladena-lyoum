<?php
require_once 'auth-check.php';
require_once '../includes/db.php';

$id = (int)($_GET['id'] ?? 0);
if ($id > 0) {
    $conn->query("DELETE FROM articles WHERE id = $id");
}
header('Location: articles.php?msg=deleted');
exit;
