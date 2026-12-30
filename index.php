<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_login();
$page = (string)($_GET['page'] ?? 'dashboard');
$allowed = ['dashboard', 'customers', 'customer', 'vehicles', 'vehicle', 'maintenance', 'parts', 'technicians', 'invoices', 'invoice', 'settings', 'users'];
if (!in_array($page, $allowed, true)) {
    http_response_code(404);
    $page = 'dashboard';
}
require __DIR__ . '/includes/header.php';
require __DIR__ . '/pages/' . $page . '.php';
require __DIR__ . '/includes/footer.php';
