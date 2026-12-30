<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../actions/customers.php';
require_once __DIR__.'/../actions/vehicles.php';
require_once __DIR__.'/../actions/maintenance.php';
require_once __DIR__.'/../actions/invoices.php';

function check(bool $condition,string $message):void{if(!$condition)throw new RuntimeException('FAIL: '.$message);echo "PASS: {$message}\n";}
function expect_exception(callable $operation,string $message):void{try{$operation();}catch(Throwable $e){check(true,$message);return;}throw new RuntimeException('FAIL: expected exception: '.$message);}
$pdo=db();$_SESSION['user']=['id'=>1,'username'=>'test-admin','name'=>'Test Admin','role'=>'admin','technician_id'=>null];
$tag=bin2hex(random_bytes(4));$phone='TEST'.$tag;$customerId=0;$otherCustomerId=0;$vehicleId=0;$partId=0;$maintenanceId=0;$invoiceId=0;
try{
    check(password_verify('password','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),'demo account hash verifies');
    $_POST=['full_name'=>'اختبار '.$tag,'phone'=>$phone,'email'=>'','address'=>'','id'=>0];handle_customers_action('customers.save');$q=$pdo->prepare('SELECT id FROM customers WHERE phone=?');$q->execute([$phone]);$customerId=(int)$q->fetchColumn();check($customerId>0,'real customer handler persists a customer');
    $_POST=['full_name'=>'مالك ثان '.$tag,'phone'=>$phone.'X','email'=>'','address'=>'','id'=>0];handle_customers_action('customers.save');$q=$pdo->prepare('SELECT id FROM customers WHERE phone=?');$q->execute([$phone.'X']);$otherCustomerId=(int)$q->fetchColumn();
    $_POST=['customer_id'=>$customerId,'plate_number'=>'T'.$tag,'vehicle_type'=>'اختبار','make'=>'Toyota','model'=>'Test','year'=>2022,'color'=>'أبيض','vin'=>'VIN'.$tag,'id'=>0];handle_vehicles_action('vehicles.save');$q=$pdo->prepare('SELECT id FROM vehicles WHERE plate_number=?');$q->execute(['T'.$tag]);$vehicleId=(int)$q->fetchColumn();check($vehicleId>0,'vehicle handler saves a car under the selected customer');
    $_POST=['customer_id'=>$otherCustomerId,'vehicle_id'=>$vehicleId,'technician_id'=>1,'maintenance_type'=>'اختبار','problem_description'=>'اختبار ربط السيارة','labor_cost'=>100,'received_at'=>date('Y-m-d'),'parts'=>[]];expect_exception(fn()=>handle_maintenance_action('maintenance.create'),'maintenance rejects a vehicle belonging to another customer');
    $pdo->prepare("INSERT INTO spare_parts(name,description,quantity,purchase_price,selling_price,minimum_stock) VALUES(?, ?, 5, 10, 40, 1)")->execute(['قطعة اختبار '.$tag,'test fixture']);$partId=(int)$pdo->lastInsertId();
    $_POST=['customer_id'=>$customerId,'vehicle_id'=>$vehicleId,'technician_id'=>1,'maintenance_type'=>'صيانة اختبارية','problem_description'=>'اختبار صرف قطع ومحاسبة','labor_cost'=>100,'received_at'=>date('Y-m-d'),'parts'=>[$partId=>2]];handle_maintenance_action('maintenance.create');$q=$pdo->prepare('SELECT id,request_code FROM maintenance_requests WHERE customer_id=? AND vehicle_id=? ORDER BY id DESC LIMIT 1');$q->execute([$customerId,$vehicleId]);$m=$q->fetch();$maintenanceId=(int)$m['id'];check($maintenanceId>0&&$m['request_code']!=='','maintenance request is persisted and gets a unique public code');$q=$pdo->prepare('SELECT quantity FROM spare_parts WHERE id=?');$q->execute([$partId]);check((int)$q->fetchColumn()===3,'used parts are deducted from stock');
    $_POST=['customer_id'=>$customerId,'vehicle_id'=>$vehicleId,'technician_id'=>1,'maintenance_type'=>'عملية مرفوضة','problem_description'=>'يجب التراجع عن الطلب','labor_cost'=>50,'received_at'=>date('Y-m-d'),'parts'=>[$partId=>4]];expect_exception(fn()=>handle_maintenance_action('maintenance.create'),'insufficient stock rejects maintenance issuance');$q=$pdo->prepare('SELECT quantity FROM spare_parts WHERE id=?');$q->execute([$partId]);check((int)$q->fetchColumn()===3,'failed stock issue leaves inventory unchanged');
    $_POST=['id'=>$maintenanceId,'status'=>'completed','technician_notes'=>'تم الاختبار'];handle_maintenance_action('maintenance.update');$_POST=['maintenance_id'=>$maintenanceId];handle_invoices_action('invoices.create');$q=$pdo->prepare('SELECT id,total,balance,parts_cost FROM invoices WHERE maintenance_id=?');$q->execute([$maintenanceId]);$inv=$q->fetch();$invoiceId=(int)$inv['id'];check($invoiceId>0&&(float)$inv['total']===180.0&&(float)$inv['parts_cost']===80.0,'completed maintenance creates one correctly-calculated invoice');
    $_POST=['invoice_id'=>$invoiceId,'amount'=>50,'payment_method'=>'cash','notes'=>'test'];handle_invoices_action('invoices.payment');$q=$pdo->prepare('SELECT amount_paid,balance,payment_status FROM invoices WHERE id=?');$q->execute([$invoiceId]);$inv=$q->fetch();check((float)$inv['amount_paid']===50.0&&(float)$inv['balance']===130.0&&$inv['payment_status']==='partial','payment transaction updates paid, balance and status');
    $_POST=['invoice_id'=>$invoiceId,'amount'=>131,'payment_method'=>'cash','notes'=>'invalid'];expect_exception(fn()=>handle_invoices_action('invoices.payment'),'payment greater than remaining balance is rejected');
    $_POST=['invoice_id'=>$invoiceId,'amount'=>130,'payment_method'=>'bank_transfer','notes'=>'final'];handle_invoices_action('invoices.payment');$q=$pdo->prepare('SELECT balance,payment_status FROM invoices WHERE id=?');$q->execute([$invoiceId]);$inv=$q->fetch();check((float)$inv['balance']===0.0&&$inv['payment_status']==='paid','final payment closes invoice with zero balance');
    $_POST=['maintenance_id'=>$maintenanceId];expect_exception(fn()=>handle_invoices_action('invoices.create'),'duplicate invoice for one maintenance request is rejected');
    echo "\nAll integration assertions passed. Temporary rows will now be removed.\n";
}finally{
    if($invoiceId){$pdo->prepare('DELETE FROM payments WHERE invoice_id=?')->execute([$invoiceId]);$pdo->prepare('DELETE FROM invoices WHERE id=?')->execute([$invoiceId]);}
    if($maintenanceId){$pdo->prepare('DELETE FROM maintenance_parts WHERE maintenance_id=?')->execute([$maintenanceId]);$pdo->prepare('DELETE FROM maintenance_requests WHERE id=?')->execute([$maintenanceId]);}
    if($partId)$pdo->prepare('DELETE FROM spare_parts WHERE id=?')->execute([$partId]);
    if($vehicleId)$pdo->prepare('DELETE FROM vehicles WHERE id=?')->execute([$vehicleId]);
    if($customerId)$pdo->prepare('DELETE FROM customers WHERE id=?')->execute([$customerId]);
    if($otherCustomerId)$pdo->prepare('DELETE FROM customers WHERE id=?')->execute([$otherCustomerId]);
}
