<?php
declare(strict_types=1);
function handle_settings_action(string $action): void
{
    $pdo=db();
    if($action==='settings.center'){
        require_role(['admin']);$name=input('center_name',150);$phone=input('phone',30);$address=input('address',500);$email=input('email',150);if($name==='')throw new InvalidArgumentException('اسم المركز مطلوب.');if($email!==''&&!filter_var($email,FILTER_VALIDATE_EMAIL))throw new InvalidArgumentException('صيغة البريد الإلكتروني غير صحيحة.');
        $newPath=null;$absolutePath=null;
        if(isset($_FILES['logo'])&&($_FILES['logo']['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE){$file=$_FILES['logo'];if($file['error']!==UPLOAD_ERR_OK||$file['size']>2*1024*1024)throw new InvalidArgumentException('تعذر رفع الشعار أو تجاوز الحجم 2MB.');$image=@getimagesize($file['tmp_name']);$mime=$image['mime']??'';$extensions=['image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp'];if(!isset($extensions[$mime]))throw new InvalidArgumentException('صيغة الشعار يجب أن تكون PNG أو JPG أو WebP.');$folder=__DIR__.'/../assets/uploads';if(!is_dir($folder)&&!mkdir($folder,0755,true))throw new RuntimeException('تعذر تجهيز مجلد الشعار.');$filename='logo-'.bin2hex(random_bytes(6)).'.'.$extensions[$mime];$absolutePath=$folder.'/'.$filename;if(!move_uploaded_file($file['tmp_name'],$absolutePath))throw new RuntimeException('تعذر حفظ ملف الشعار.');$newPath='assets/uploads/'.$filename;}
        $pdo->beginTransaction();try{if($newPath!==null)$pdo->prepare('UPDATE settings SET center_name=?,phone=?,address=?,email=?,logo_path=? WHERE id=1')->execute([$name,$phone,$address,$email,$newPath]);else $pdo->prepare('UPDATE settings SET center_name=?,phone=?,address=?,email=? WHERE id=1')->execute([$name,$phone,$address,$email]);$pdo->commit();}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();if($absolutePath&&is_file($absolutePath))@unlink($absolutePath);throw $e;}return;
    }
    if($action==='settings.profile'){$name=input('full_name',150);if($name==='')throw new InvalidArgumentException('الاسم الكامل مطلوب.');$pdo->prepare('UPDATE users SET full_name=? WHERE id=?')->execute([$name,(int)current_user()['id']]);$_SESSION['user']['name']=$name;return;}
    if($action==='settings.password'){$id=(int)current_user()['id'];$current=(string)($_POST['current_password']??'');$new=(string)($_POST['new_password']??'');if(strlen($new)<8)throw new InvalidArgumentException('يجب أن تتكون كلمة المرور الجديدة من 8 أحرف على الأقل.');$s=$pdo->prepare('SELECT password FROM users WHERE id=?');$s->execute([$id]);$hash=$s->fetchColumn();if(!$hash||!password_verify($current,$hash))throw new DomainException('كلمة المرور الحالية غير صحيحة.');$pdo->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($new,PASSWORD_DEFAULT),$id]);return;}
    throw new InvalidArgumentException('عملية الإعدادات غير معروفة.');
}
