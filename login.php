<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
if (current_user()) redirect('index.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = input('username', 100);
    $password = (string)($_POST['password'] ?? '');
    $stmt = db()->prepare('SELECT id, username, full_name, password, role, technician_id, active FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if ($user && (int)$user['active'] === 1 && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int)$user['id'], 'username' => $user['username'], 'name' => $user['full_name'], 'role' => $user['role'], 'technician_id' => $user['technician_id'] ? (int)$user['technician_id'] : null];
        redirect('index.php');
    }
    $error = 'اسم المستخدم أو كلمة المرور غير صحيحة.';
}
?><!doctype html>
<html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>تسجيل الدخول | AutoCare</title><link rel="stylesheet" href="assets/vendor/bootstrap/bootstrap.min.css"><link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css"><link rel="stylesheet" href="assets/css/app.css"></head>
<body class="login-body"><main class="login-card"><div class="brand-mark"><i class="fa-solid fa-screwdriver-wrench"></i></div><div class="brand-name">Auto<span>Care</span></div><p class="text-muted mb-4">نظام إدارة مراكز صيانة السيارات</p><h1 class="h4 mb-4">تسجيل الدخول</h1>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<?php if ($notice = take_flash()): ?><div class="alert alert-<?= e($notice['type']) ?>"><?= e($notice['message']) ?></div><?php endif; ?>
<form method="post" autocomplete="on"><?= csrf_field() ?><div class="mb-3"><label class="form-label" for="username">اسم المستخدم</label><input class="form-control" id="username" name="username" required autofocus autocomplete="username"></div><div class="mb-4"><label class="form-label" for="password">كلمة المرور</label><input class="form-control" id="password" type="password" name="password" required autocomplete="current-password"></div><button class="btn btn-primary w-100 btn-lg" type="submit">دخول <i class="fa-solid fa-arrow-left me-1"></i></button></form><div class="small text-muted mt-4">للتجربة: admin / password</div></main></body></html>
