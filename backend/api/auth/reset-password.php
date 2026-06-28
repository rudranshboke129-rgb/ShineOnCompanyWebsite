<?php
declare(strict_types=1);
require_once __DIR__ . '/../../helpers/functions.php';
require_method('POST'); enforce_same_origin(); rate_limit('reset', 8, 3600);
$i=json_input();$token=clean_string($i['token']??'',128);$password=(string)($i['password']??'');$confirmation=(string)($i['password_confirmation']??'');
if($token===''||strlen($password)<8||!hash_equals($password,$confirmation))json_response(['success'=>false,'message'=>'Valid token and matching 8-character passwords are required.'],422);
try{
 $pdo=db();$hash=hash('sha256',$token);
 $stmt=$pdo->prepare('SELECT id,user_id FROM password_resets WHERE token_hash=? AND expires_at>NOW() LIMIT 1');$stmt->execute([$hash]);$reset=$stmt->fetch();
 if(!$reset)json_response(['success'=>false,'message'=>'Reset link is invalid or expired.'],422);
 $pdo->beginTransaction();
 $pdo->prepare('UPDATE users SET password_hash=?,updated_at=NOW() WHERE id=?')->execute([password_hash($password,PASSWORD_DEFAULT),$reset['user_id']]);
 $pdo->prepare('DELETE FROM password_resets WHERE user_id=?')->execute([$reset['user_id']]);
 $pdo->commit();
 json_response(['success'=>true,'message'=>'Password updated successfully.']);
}catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();json_response(['success'=>false,'message'=>APP_ENV==='development'?$e->getMessage():'Unable to reset password.'],500);}
