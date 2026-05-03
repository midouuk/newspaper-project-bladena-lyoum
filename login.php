<?php
// Start session and redirect if already logged in
session_start();
if (isset($_SESSION['admin_id'])) {
    header('Location: /newspaper/admin/');
    exit;
}

// Include database connection and helper functions
require_once 'includes/db.php';
require_once 'includes/functions.php';

$error = ''; // Holds error message to display in the form

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Look up user by username OR email (allows login with either)
    $stmt = $conn->prepare("SELECT * FROM admins WHERE username = ? OR email = ?");
    $stmt->bind_param('ss', $username, $username);
    $stmt->execute();
    $admin = $stmt->get_result()->fetch_assoc();

    // Verify the password against the stored bcrypt hash
    // Uses password_verify to check the plaintext password against the securely hashed 
    // version stored in the database. This inherently protects against timing attacks.
    if ($admin && password_verify($password, $admin['password'])) {
        // Check account approval status
        if ($admin['status'] === 'pending') {
            $error = 'حسابك لا يزال قيد المراجعة من قبل الإدارة.';
        } elseif ($admin['status'] === 'rejected') {
            $error = 'عذراً، تم رفض طلب انضمامك.';
        } else {
            // Login successful — set session variables
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_name'] = $admin['username'];
            $_SESSION['admin_full_name'] = $admin['full_name'];
            $_SESSION['admin_role'] = $admin['role'];

            // session_regenerate_id(true) creates a new session ID and deletes the old one,
            // preventing session fixation attacks where an attacker sets a known session ID
            session_regenerate_id(true);

            // Redirect based on role: admins see the full dashboard, writers only see articles
            if ($admin['role'] === 'admin') {
                header('Location: /newspaper/admin/');
            } else {
                header('Location: /newspaper/admin/articles.php');
            }
            exit;
        }
    } else {
        $error = 'اسم المستخدم أو كلمة المرور غير صحيحة';
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول | بلادنا اليوم</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Main Stylesheet -->
    <link rel="stylesheet" href="/newspaper/assets/css/style.css?v=23">
</head>

<body class="login-page">
    <div class="login-container">
        <div class="login-box">
            <!-- Login form header with logo icon and site name -->
            <div class="login-header">
                <div class="login-logo"><i class="fa-regular fa-newspaper"></i></div>
                <h1>بلادنا اليوم</h1>
                <p>تسجيل دخول لوحة الإدارة</p>
            </div>

            <!-- Display error message if login failed -->
            <?php if ($error): ?>
                <div class="alert alert-error"><?= $error ?></div>
            <?php endif; ?>

            <!-- Login form -->
            <form method="POST" class="login-form">
                <!-- Username/Email input -->
                <div class="form-group">
                    <div class="input-icon">
                        <span><i class="fa-regular fa-user"></i></span>
                        <input type="text" name="username" id="username" placeholder="أدخل اسم المستخدم أو البريد الإلكتروني"
                            required autofocus>
                    </div>
                </div>
                <!-- Password input -->
                <div class="form-group">
                    <label for="password">كلمة المرور</label>
                    <div class="input-icon">
                        <span><i class="fa-solid fa-lock"></i></span>
                        <input type="password" name="password" id="password" placeholder="أدخل كلمة المرور" required>
                    </div>
                </div>
                <!-- Submit button -->
                <button type="submit" class="btn-login">دخول</button>
            </form>

            <!-- Footer links: register as writer, return to website -->
            <div class="login-footer">
                <a href="register.php">أصبح كاتباً</a>
                <a href="/newspaper/">العودة للموقع ←</a>
            </div>
        </div>
    </div>
</body>

</html>
