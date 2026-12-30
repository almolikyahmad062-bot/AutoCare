<?php
declare(strict_types=1);
function handle_vehicles_action(string $action): void
{
    require_role(['admin','receptionist']); $pdo=db();
    if ($action === 'vehicles.save') {
        $id=(int)($_POST['id']??0); $customer=valid_id('customer_id');
        $check=$pdo->prepare('SELECT id FROM customers WHERE id=?'); $check->execute([$customer]); if (!$check->fetch()) throw new InvalidArgumentException('اختر عميلاً موجوداً.');
        $plate=input('plate_number',30); $type=input('vehicle_type',100); $make=input('make',100); $model=input('model',100); $year=(int)($_POST['year']??0); $color=input('color',50); $vin=input('vin',80);
        if ($plate===''||$make===''||$model==='') throw new InvalidArgumentException('رقم اللوحة والشركة والموديل مطلوبة.');
        if ($year<1950||$year>(int)date('Y')+1) throw new InvalidArgumentException('سنة الصنع غير صالحة.');
        if($id){$s=$pdo->prepare('UPDATE vehicles SET customer_id=?,plate_number=?,vehicle_type=?,make=?,model=?,year=?,color=?,vin=? WHERE id=?');$s->execute([$customer,$plate,$type,$make,$model,$year,$color,$vin?:null,$id]);}
        else{$s=$pdo->prepare('INSERT INTO vehicles(customer_id,plate_number,vehicle_type,make,model,year,color,vin) VALUES(?,?,?,?,?,?,?,?)');$s->execute([$customer,$plate,$type,$make,$model,$year,$color,$vin?:null]);}
        return;
    }
    if($action==='vehicles.delete'){ $s=$pdo->prepare('DELETE FROM vehicles WHERE id=?');$s->execute([valid_id('id')]);if(!$s->rowCount())throw new DomainException('السيارة غير موجودة.');return; }
    throw new InvalidArgumentException('عملية السيارات غير معروفة.');
}
