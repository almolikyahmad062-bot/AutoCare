<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_login();
verify_csrf();
$action = (string)($_POST['action'] ?? '');
$group = explode('.', $action, 2)[0];
$handlers = ['customers'=>'customers.php','vehicles'=>'vehicles.php','parts'=>'parts.php','technicians'=>'technicians.php','maintenance'=>'maintenance.php','invoices'=>'invoices.php','settings'=>'settings.php','users'=>'users.php'];
if (!isset($handlers[$group])) { http_response_code(400); exit('طلب غير معروف.'); }
require_once __DIR__ . '/' . $handlers[$group];
try {
    $function = 'handle_' . $group . '_action';
    $function($action);
    flash('success', 'تم تنفيذ العملية بنجاح.');
} catch (InvalidArgumentException|DomainException $e) {
    flash('danger', $e->getMessage());
} catch (PDOException $e) {
    error_log('AutoCare action DB error: ' . $e->getMessage());
    flash('danger', 'تعذر حفظ العملية. تحقق من البيانات أو من وجود سجلات مرتبطة.');
} catch (Throwable $e) {
    error_log('AutoCare action error: ' . $e->getMessage());
    flash('danger', 'حدث خطأ غير متوقع؛ لم تُعرض تفاصيل النظام.');
}
$target = (string)($_POST['return_to'] ?? 'index.php');
if (!preg_match('/^index\.php(?:\?page=[a-z_]+(?:&id=\d+)?)?$/', $target)) $target = 'index.php';
redirect($target);
