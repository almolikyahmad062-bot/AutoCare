<?php
declare(strict_types=1);
function handle_technicians_action(string $action): void
{
    require_role(['admin']);$pdo=db();
    if($action==='technicians.save'){$id=(int)($_POST['id']??0);$name=input('full_name',150);$phone=input('phone',30);$specialty=input('specialty',100);$address=input('address',500);$status=input('employment_status',20);if($name===''||$phone==='')throw new InvalidArgumentException('اسم الفني ورقم الهاتف مطلوبان.');if(!in_array($status,['active','inactive'],true))throw new InvalidArgumentException('حالة الفني غير صحيحة.');if($id){$s=$pdo->prepare('UPDATE technicians SET full_name=?,phone=?,specialty=?,address=?,employment_status=? WHERE id=?');$s->execute([$name,$phone,$specialty,$address,$status,$id]);}else{$s=$pdo->prepare('INSERT INTO technicians(full_name,phone,specialty,address,employment_status,hired_at) VALUES(?,?,?,?,?,CURDATE())');$s->execute([$name,$phone,$specialty,$address,$status]);}return;}
    if($action==='technicians.delete'){$s=$pdo->prepare('DELETE FROM technicians WHERE id=?');$s->execute([valid_id('id')]);if(!$s->rowCount())throw new DomainException('الفني غير موجود.');return;}
    throw new InvalidArgumentException('عملية الفنيين غير معروفة.');
}
