<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/app/bootstrap.php';
$user=Auth::requireLogin();Auth::requirePermission('bookings.manage');
$id=(int)($_GET['id']??0);
$sql="SELECT b.passport_image_path,t.company_id FROM bookings b JOIN trips t ON t.id=b.trip_id WHERE b.id=? LIMIT 1";
$q=Database::connection()->prepare($sql);$q->execute([$id]);$row=$q->fetch();
if(!$row || empty($row['passport_image_path'])){http_response_code(404);exit('صورة الجواز غير موجودة.');}
if(($user['role']??'')==='company_manager' && (int)$row['company_id']!==(int)($user['company_id']??0)){http_response_code(403);exit('غير مصرح.');}
$base=realpath(BASE_PATH.'/storage/private/passports');$file=realpath(BASE_PATH.'/'.$row['passport_image_path']);
if(!$base||!$file||!str_starts_with($file,$base.DIRECTORY_SEPARATOR)||!is_file($file)){http_response_code(404);exit('الملف غير موجود.');}
$mime=(new finfo(FILEINFO_MIME_TYPE))->file($file);if(!in_array($mime,['image/jpeg','image/png','image/webp'],true)){http_response_code(415);exit('نوع الملف غير مدعوم.');}
header('Content-Type: '.$mime);header('Content-Length: '.(string)filesize($file));header('Content-Disposition: inline; filename="passport-'.$id.'"');header('Cache-Control: private, no-store, max-age=0');header('X-Content-Type-Options: nosniff');readfile($file);