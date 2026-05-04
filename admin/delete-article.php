<?php
// Verify the user is logged in
require_once 'auth-check.php';
require_once '../includes/db.php';

// Get and validate the article ID from the URL
$id = (int) ($_GET['id'] ?? 0);

if ($id > 0) {
    // Delete the article using a prepared statement
    $stmt = $conn->prepare("DELETE FROM articles WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
}

// Redirect back to the articles list with a success message
header('Location: articles.php?msg=deleted');
exit;
