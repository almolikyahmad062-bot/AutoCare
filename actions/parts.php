<?php
declare(strict_types=1);
function handle_parts_action(string $action): void
{
    require_role(['admin']); $pdo=db();
    if($action==='parts.save'){
        $id=(int)($_POST['id']??0);$name=input('name',150);$description=input('description',1000);$qty=filter_var($_POST['quantity']??null,FILTER_VALIDATE_INT);$buy=(float)($_POST['purchase_price']??-1);$sell=(float)($_POST['selling_price']??-1);$min=filter_var($_POST['minimum_stock']??0,FILTER_VALIDATE_INT);
        if($name===''||$qty===false||$qty<0||$buy<0||$sell<0||$min===false||$min<0)throw new InvalidArgumentException('تحقق من اسم القطعة والكميات والأسعار.');
        if($id){$s=$pdo->prepare('UPDATE spare_parts SET name=?,description=?,quantity=?,purchase_price=?,selling_price=?,minimum_stock=? WHERE id=?');$s->execute([$name,$description,$qty,$buy,$sell,$min,$id]);}
        else{$s=$pdo->prepare('INSERT INTO spare_parts(name,description,quantity,purchase_price,selling_price,minimum_stock) VALUES(?,?,?,?,?,?)');$s->execute([$name,$description,$qty,$buy,$sell,$min]);}
        return;
    }
    if($action==='parts.delete'){$s=$pdo->prepare('DELETE FROM spare_parts WHERE id=?');$s->execute([valid_id('id')]);if(!$s->rowCount())throw new DomainException('القطعة غير موجودة.');return;}
    throw new InvalidArgumentException('عملية المخزون غير معروفة.');
}
