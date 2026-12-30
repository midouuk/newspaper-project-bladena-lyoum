<?php
require_once 'auth-check.php';
require_once '../includes/db.php';

$id = (int) ($_GET['id'] ?? 0);

if ($id > 0) {
    $can_delete = true;
    if (!$is_admin) {
        $chk = $conn->prepare("SELECT admin_id FROM articles WHERE id = ?");
        $chk->bind_param('i', $id);
        $chk->execute();
        $row = $chk->get_result()->fetch_assoc();
        if (!$row || (int) $row['admin_id'] !== (int) $_SESSION['admin_id']) {
            $can_delete = false;
        }
    }

    if ($can_delete) {
        $stmt = $conn->prepare("DELETE FROM articles WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        header('Location: articles.php?msg=deleted');
        exit;
    }

    header('Location: articles.php?msg=denied');
    exit;
}

header('Location: articles.php');
exit;
