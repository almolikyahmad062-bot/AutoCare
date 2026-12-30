<?php
declare(strict_types=1);

function e(mixed $value): string { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function redirect(string $url = 'index.php'): never
{
    $script=str_replace('\\','/',(string)($_SERVER['SCRIPT_NAME']??'/'));
    $base=dirname($script);
    if($base==='.'||$base==='/'||$base==='\\')$base='';
    foreach(['/actions','/pages','/includes'] as $suffix){if(str_ends_with($base,$suffix)){$base=substr($base,0,-strlen($suffix));break;}}
    $target=rtrim($base,'/').'/'.ltrim($url,'/');
    header('Location: '.$target);exit;
}
function flash(string $type,string $message):void{$_SESSION['flash']=['type'=>$type,'message'=>$message];}
function take_flash():?array{$message=$_SESSION['flash']??null;unset($_SESSION['flash']);return $message;}
function money(mixed $amount):string{return number_format((float)$amount,2).' ر.س';}
function input(string $key,int $max=5000):string{return mb_substr(trim((string)($_POST[$key]??'')),0,$max,'UTF-8');}
function valid_id(string $key):int{$value=filter_var($_POST[$key]??null,FILTER_VALIDATE_INT);if(!$value||$value<1)throw new InvalidArgumentException('البيانات المحددة غير صحيحة.');return $value;}
function status_label(string $status):string{return match($status){'pending'=>'قيد الانتظار','in_progress'=>'قيد الصيانة','completed'=>'مكتملة','delivered'=>'تم التسليم','paid'=>'مدفوعة','partial'=>'مدفوعة جزئياً','unpaid'=>'غير مدفوعة',default=>$status};}
function status_class(string $status):string{return match($status){'pending','unpaid'=>'warning','in_progress','partial'=>'info','completed','paid','active'=>'success','delivered'=>'primary',default=>'secondary'};}
