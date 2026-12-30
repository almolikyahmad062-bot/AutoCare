<?php
declare(strict_types=1);
function handle_customers_action(string $action): void
{
    require_role(['admin','receptionist']);
    $pdo = db();
    if ($action === 'customers.save') {
        $id = (int)($_POST['id'] ?? 0);
        $name = input('full_name', 150); $phone = input('phone', 30); $email = input('email', 150); $address = input('address', 500);
        if ($name === '' || $phone === '') throw new InvalidArgumentException('الاسم ورقم الهاتف حقول مطلوبة.');
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('صيغة البريد الإلكتروني غير صحيحة.');
        if ($id) { $s=$pdo->prepare('UPDATE customers SET full_name=?,phone=?,email=?,address=? WHERE id=?'); $s->execute([$name,$phone,$email?:null,$address,$id]); }
        else { $s=$pdo->prepare('INSERT INTO customers(full_name,phone,email,address) VALUES(?,?,?,?)'); $s->execute([$name,$phone,$email?:null,$address]); }
        return;
    }
    if ($action === 'customers.delete') {
        $s=$pdo->prepare('DELETE FROM customers WHERE id=?'); $s->execute([valid_id('id')]);
        if (!$s->rowCount()) throw new DomainException('لم يتم العثور على العميل.');
        return;
    }
    throw new InvalidArgumentException('عملية العملاء غير معروفة.');
}
