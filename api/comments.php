<?php
header('Content-Type: application/json; charset=utf-8');
require_once '../includes/db.php';
require_once '../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) session_start();

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $article_id = (int)($data['article_id'] ?? 0);
    $name       = clean($data['name'] ?? '');
    $email      = clean($data['email'] ?? '');
    $comment    = clean($data['comment'] ?? '');
    $rating     = (int)($data['rating'] ?? 0);
    if ($rating < 1 || $rating > 5) $rating = null;

    if ($article_id && $name && $comment) {
        $stmt = $conn->prepare("INSERT INTO comments (article_id, name, email, comment, rating) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param('isssi', $article_id, $name, $email, $comment, $rating);
        
        if ($stmt->execute()) {
            $response = ['success' => true, 'message' => 'تم إرسال تعليقك بنجاح وسيُنشر بعد المراجعة'];
        } else {
            $response = ['success' => false, 'message' => 'حدث خطأ، يرجى المحاولة لاحقاً'];
        }
    } else {
        $response = ['success' => false, 'message' => 'يرجى ملء جميع الحقول المطلوبة'];
    }
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
