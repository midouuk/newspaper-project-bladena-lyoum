<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/functions.php';

if (isset($_SESSION['admin_id'])) {
    header('Location: ' . baseUrl('admin/'));
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare("SELECT * FROM admins WHERE username = ? OR email = ?");
    $stmt->bind_param('ss', $username, $username);
    $stmt->execute();
    $admin = $stmt->get_result()->fetch_assoc();

    if ($admin && password_verify($password, $admin['password'])) {
        if ($admin['status'] === 'pending') {
            $error = 'حسابك لا يزال قيد المراجعة من قبل الإدارة.';
        } elseif ($admin['status'] === 'rejected') {
            $error = 'عذراً، تم رفض طلب انضمامك.';
        } else {
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_name'] = $admin['username'];
            $_SESSION['admin_full_name'] = $admin['full_name'];
            $_SESSION['admin_role'] = $admin['role'];
            session_regenerate_id(true);

            if ($admin['role'] === 'admin') {
                header('Location: ' . baseUrl('admin/'));
            } else {
                header('Location: ' . baseUrl('admin/articles.php'));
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
    <title>تسجيل الدخول | <?= SITE_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@300;400;500;600;700&family=Noto+Kufi+Arabic:wght@600;700;800&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?= baseUrl('assets/css/style.css?v=30') ?>">
    <script>if (localStorage.getItem('theme') === 'dark') document.documentElement.setAttribute('data-theme', 'dark');</script>
</head>

<body class="login-page">
    <div class="login-container">
        <div class="login-box">
            <div class="login-header">
                <div class="login-logo"><i class="fa-solid fa-gamepad"></i></div>
                <h1 dir="ltr">LPOOZA <span>GAMES</span></h1>
                <p>تسجيل دخول لوحة الإدارة والكتّاب</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-error"><i class="fa-solid fa-circle-xmark"></i> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" class="login-form">
                <div class="form-group">
                    <label for="username">اسم المستخدم أو البريد الإلكتروني</label>
                    <div class="input-icon">
                        <span><i class="fa-regular fa-user"></i></span>
                        <input type="text" name="username" id="username" placeholder="أدخل اسم المستخدم أو البريد الإلكتروني" required autofocus>
                    </div>
                </div>
                <div class="form-group">
                    <label for="password">كلمة المرور</label>
                    <div class="input-icon">
                        <span><i class="fa-solid fa-lock"></i></span>
                        <input type="password" name="password" id="password" placeholder="أدخل كلمة المرور" required>
                    </div>
                </div>
                <button type="submit" class="btn-login">دخول</button>
            </form>

            <div class="login-footer">
                <a href="<?= baseUrl('register.php') ?>">انضم كمحرر ألعاب</a>
                <a href="<?= baseUrl() ?>">العودة للموقع ←</a>
            </div>
        </div>
    </div>
</body>

</html>
