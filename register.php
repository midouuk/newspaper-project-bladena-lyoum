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

$error = '';   // Holds validation error message
$success = ''; // Holds success message after registration

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Collect and trim form inputs
    $full_name = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validate that all fields are filled
    if (empty($full_name) || empty($username) || empty($email) || empty($password)) {
        $error = 'جميع الحقول مطلوبة.';
    } else {
                // preg_match with @[A-Z]@ is a shorthand regex: @ is used as delimiter instead of /
        $uppercase = preg_match('@[A-Z]@', $password);
        $lowercase = preg_match('@[a-z]@', $password);
        $number = preg_match('@[0-9]@', $password);
        $special = preg_match('@[^\w]@', $password);

        if (strlen($password) < 8 || !$uppercase || !$lowercase || !$number || !$special) {
            $error = 'كلمة المرور يجب أن تحتوي على 8 أحرف على الأقل، وحرف كبير، وحرف صغير، ورقم، ورمز خاص.';
        } else {
                        $stmt_check = $conn->prepare("SELECT id FROM admins WHERE username = ? OR email = ?");
            $stmt_check->bind_param('ss', $username, $email);
            $stmt_check->execute();
            if ($stmt_check->get_result()->num_rows > 0) {
                $error = 'اسم المستخدم أو البريد الإلكتروني مستخدم بالفعل.';
            } else {
                                // PASSWORD_DEFAULT uses bcrypt; automatically salts and produces a 60-char hash
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO admins (username, full_name, password, email, role, status) VALUES (?, ?, ?, ?, 'writer', 'pending')");
                $stmt->bind_param('ssss', $username, $full_name, $hashed, $email);
                if ($stmt->execute()) {
                    $success = 'تم تقديم طلبك بنجاح! يرجى انتظار موافقة الإدارة.';
                } else {
                    $error = 'حدث خطأ أثناء التسجيل. يرجى المحاولة لاحقاً.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل ككاتب | بلادنا اليوم</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="/newspaper/assets/css/style.css?v=23">
</head>

<body class="login-page">
    <div class="login-container">
        <div class="login-box">
            <!-- Registration header with writer icon -->
            <div class="login-header">
                <div class="login-logo"><i class="fa-solid fa-pen-nib"></i></div>
                <h1>بلادنا اليوم</h1>
                <p>طلب الانضمام ككاتب</p>
            </div>

            <!-- Display validation error -->
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <?= $error ?>
                </div>
            <?php endif; ?>

            <!-- Show success message OR the registration form -->
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <?= $success ?>
                </div>
            <?php else: ?>
                <!-- Registration form -->
                <form method="POST" class="login-form">
                    <!-- Full name field -->
                    <div class="form-group">
                        <label for="full_name">الاسم الكامل</label>
                        <div class="input-icon">
                            <span><i class="fa-solid fa-address-card"></i></span>
                            <input type="text" name="full_name" id="full_name" placeholder="أدخل اسمك الكامل" required
                                autofocus>
                        </div>
                    </div>
                    <!-- Username field (used for login) -->
                    <div class="form-group">
                        <label for="username">اسم المستخدم</label>
                        <div class="input-icon">
                            <span><i class="fa-regular fa-user"></i></span>
                            <input type="text" name="username" id="username" placeholder="أدخل اسم المستخدم (للدخول)"
                                required>
                        </div>
                    </div>
                    <!-- Email field -->
                    <div class="form-group">
                        <label for="email">البريد الإلكتروني</label>
                        <div class="input-icon">
                            <span><i class="fa-regular fa-envelope"></i></span>
                            <input type="email" name="email" id="email" placeholder="أدخل بريدك الإلكتروني" required>
                        </div>
                    </div>
                    <!-- Password field with strength requirements hint -->
                    <div class="form-group">
                        <label for="password">كلمة المرور</label>
                        <div class="input-icon">
                            <span><i class="fa-solid fa-lock"></i></span>
                            <input type="password" name="password" id="password" required placeholder="أدخل كلمة مرور قوية">
                        </div>
                        <small style="color:#888; font-size:0.8rem; display:block; margin-top:6px;">
                            يجب أن تتكون من 8 أحرف على الأقل وتحتوي على حرف كبير، وحرف صغير، ورقم، ورمز خاص.
                        </small>
                    </div>
                    <!-- Submit button -->
                    <button type="submit" class="btn-login">تقديم الطلب</button>
                </form>
            <?php endif; ?>

            <!-- Footer links: login (if already have account), back to website -->
            <div class="login-footer">
                <a href="login.php">هل لديك حساب؟ سجل الدخول</a>
                <a href="/newspaper/">العودة للموقع ←</a>
            </div>
        </div>
    </div>
</body>

</html>
