<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params(['httponly'=>true,'secure'=>$https,'samesite'=>$https?'None':'Lax']);
    session_start();
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf_token" value="'.e(csrf_token()).'">'; }
function verify_csrf(): void
{
    $sent=(string)($_POST['csrf_token']??'');
    if($sent===''||!hash_equals(csrf_token(),$sent)){http_response_code(419);exit('انتهت صلاحية النموذج. حدّث الصفحة ثم أعد المحاولة.');}
}
function current_user(): ?array { return $_SESSION['user']??null; }
function require_login(): void
{
    $user=current_user();
    if(!$user){flash('warning','يرجى تسجيل الدخول أولاً.');redirect('login.php');}
    $stmt=db()->prepare('SELECT full_name,role,technician_id,active FROM users WHERE id=?');$stmt->execute([(int)$user['id']]);$fresh=$stmt->fetch();
    if(!$fresh||(int)$fresh['active']!==1){unset($_SESSION['user']);flash('warning','هذا الحساب غير نشط. تواصل مع مدير النظام.');redirect('login.php');}
    $_SESSION['user']['name']=$fresh['full_name'];$_SESSION['user']['role']=$fresh['role'];$_SESSION['user']['technician_id']=$fresh['technician_id']?(int)$fresh['technician_id']:null;
}
function require_role(array $roles): void
{
    require_login();
    if(!in_array(current_user()['role']??'', $roles, true)){http_response_code(403);exit('ليس لديك صلاحية لتنفيذ هذا الإجراء.');}
}
function can(string $permission): bool
{
    $role=current_user()['role']??'';$map=['customers'=>['admin','receptionist'],'vehicles'=>['admin','receptionist'],'maintenance'=>['admin','receptionist','technician'],'parts'=>['admin'],'technicians'=>['admin'],'invoices'=>['admin','accountant'],'settings'=>['admin'],'users'=>['admin']];
    return in_array($role,$map[$permission]??[],true);
}
