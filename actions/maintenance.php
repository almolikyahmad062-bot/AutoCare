<?php
declare(strict_types=1);
function handle_maintenance_action(string $action): void
{
    $pdo=db();
    if($action==='maintenance.create'){
        require_role(['admin','receptionist']);$customer=valid_id('customer_id');$vehicle=valid_id('vehicle_id');$technician=(int)($_POST['technician_id']??0);$type=input('maintenance_type',150);$problem=input('problem_description',5000);$labor=filter_var($_POST['labor_cost']??0,FILTER_VALIDATE_FLOAT);$received=input('received_at',10)?:date('Y-m-d');
        if($type===''||$problem===''||$labor===false||$labor<0)throw new InvalidArgumentException('أدخل نوع الصيانة ووصف العطل وتكلفة صحيحة.');
        $check=$pdo->prepare('SELECT id FROM vehicles WHERE id=? AND customer_id=?');$check->execute([$vehicle,$customer]);if(!$check->fetch())throw new InvalidArgumentException('السيارة ليست مسجلة لهذا العميل. اختر سيارة تابعة للعميل المحدد.');
        if($technician){$t=$pdo->prepare("SELECT id FROM technicians WHERE id=? AND employment_status='active'");$t->execute([$technician]);if(!$t->fetch())throw new InvalidArgumentException('الفني المحدد غير نشط أو غير موجود.');}
        $parts=$_POST['parts']??[];if(!is_array($parts))$parts=[];
        $pdo->beginTransaction();
        try{$s=$pdo->prepare("INSERT INTO maintenance_requests(request_code,customer_id,vehicle_id,technician_id,maintenance_type,problem_description,labor_cost,status,received_at) VALUES('',?,?,?,?,?,?,'pending',?)");$s->execute([$customer,$vehicle,$technician?:null,$type,$problem,$labor,$received]);$id=(int)$pdo->lastInsertId();$code='SR-'.str_pad((string)$id,6,'0',STR_PAD_LEFT);$pdo->prepare('UPDATE maintenance_requests SET request_code=? WHERE id=?')->execute([$code,$id]);
            foreach($parts as $partId=>$rawQty){$qty=filter_var($rawQty,FILTER_VALIDATE_INT);if($qty===false||$qty<1)continue;$partId=(int)$partId;if($partId<1)throw new InvalidArgumentException('قطعة الغيار المحددة غير صحيحة.');$lock=$pdo->prepare('SELECT id,name,quantity,selling_price FROM spare_parts WHERE id=? FOR UPDATE');$lock->execute([$partId]);$part=$lock->fetch();if(!$part)throw new InvalidArgumentException('قطعة الغيار غير موجودة.');if((int)$part['quantity']<$qty)throw new DomainException('الكمية المطلوبة من «'.$part['name'].'» تتجاوز المخزون المتاح ('.$part['quantity'].').');$pdo->prepare('UPDATE spare_parts SET quantity=quantity-? WHERE id=?')->execute([$qty,$partId]);$pdo->prepare('INSERT INTO maintenance_parts(maintenance_id,spare_part_id,quantity,unit_price) VALUES(?,?,?,?)')->execute([$id,$partId,$qty,$part['selling_price']]);}
            $pdo->commit();
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
        return;
    }
    if($action==='maintenance.update'){
        require_role(['admin','receptionist','technician']);$id=valid_id('id');$status=input('status',30);$notes=input('technician_notes',5000);if(!in_array($status,['pending','in_progress','completed','delivered'],true))throw new InvalidArgumentException('حالة الطلب غير صحيحة.');$s=$pdo->prepare('SELECT technician_id,status FROM maintenance_requests WHERE id=?');$s->execute([$id]);$row=$s->fetch();if(!$row)throw new DomainException('طلب الصيانة غير موجود.');if(current_user()['role']==='technician'&&(int)$row['technician_id']!==(int)current_user()['technician_id'])throw new DomainException('لا يمكنك تعديل طلب غير مسند إليك.');if(current_user()['role']==='technician'&&$status==='delivered')throw new DomainException('تحديث حالة التسليم متاح للاستقبال أو المدير.');$completed=in_array($status,['completed','delivered'],true)?date('Y-m-d H:i:s'):null;$u=$pdo->prepare('UPDATE maintenance_requests SET status=?,technician_notes=?,completed_at=? WHERE id=?');$u->execute([$status,$notes,$completed,$id]);return;
    }
    throw new InvalidArgumentException('عملية الصيانة غير معروفة.');
}
