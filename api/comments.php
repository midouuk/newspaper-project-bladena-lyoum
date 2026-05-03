<?php
// Set response content type to JSON with UTF-8 encoding
header('Content-Type: application/json; charset=utf-8');

// Include database connection and helper functions
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Start session (needed for potential future CSRF checks)
if (session_status() === PHP_SESSION_NONE) session_start();

// Initialize default response
$response = ['success' => false, 'message' => ''];

// Only process POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Parse the JSON request body
    $data = json_decode(file_get_contents('php://input'), true);
    
    // Extract and sanitize form fields
    $article_id = (int)($data['article_id'] ?? 0);
    $name       = clean($data['name'] ?? '');
    $email      = clean($data['email'] ?? '');
    $comment    = clean($data['comment'] ?? '');
    $rating     = (int)($data['rating'] ?? 0);

    // Validate rating range (must be 1-5, otherwise set to NULL)
    if ($rating < 1 || $rating > 5) $rating = null;

    // Validate required fields and insert the comment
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

// Output the JSON response (with Arabic Unicode preserved)
echo json_encode($response, JSON_UNESCAPED_UNICODE);
