<?php
declare(strict_types=1);

/** XAMPP: root بلا كلمة مرور افتراضياً. يمكن ضبط AUTOCARE_DB_* في بيئات الاختبار. */
define('DB_HOST', getenv('AUTOCARE_DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('AUTOCARE_DB_NAME') ?: 'autocare_db');
define('DB_USER', getenv('AUTOCARE_DB_USER') ?: 'root');
define('DB_PASS', getenv('AUTOCARE_DB_PASS') ?: '');

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES=>false]);
    } catch (PDOException $e) {
        error_log('AutoCare database connection failed: '.$e->getMessage());
        http_response_code(500);
        exit('تعذر الاتصال بقاعدة البيانات. تأكد من تشغيل MySQL واستيراد ملف database/autocare_db.sql.');
    }
    return $pdo;
}
