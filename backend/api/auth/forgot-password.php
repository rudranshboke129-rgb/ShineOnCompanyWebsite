<?php
declare(strict_types=1);
require_once __DIR__ . '/../../helpers/functions.php';
require_method('POST'); enforce_same_origin(); rate_limit('forgot', 5, 3600);
$i=json_input();$email=filter_var(clean_string($i['email']??'',190),FILTER_VALIDATE_EMAIL);
if(!$email)json_response(['success'=>false,'message'=>'Enter a valid email address.'],422);
try{
 $pdo=db();$stmt=$pdo->prepare('SELECT id FROM users WHERE email=? LIMIT 1');$stmt->execute([$email]);$user=$stmt->fetch();
 if($user){
  $token=bin2hex(random_bytes(32));$hash=hash('sha256',$token);
  $pdo->prepare('DELETE FROM password_resets WHERE user_id=?')->execute([$user['id']]);
  $pdo->prepare('INSERT INTO password_resets (user_id,token_hash,expires_at,created_at) VALUES (?,?,DATE_ADD(NOW(),INTERVAL 60 MINUTE),NOW())')->execute([$user['id'],$hash]);
  notify_business('ShineOn password reset requested',"Reset URL: ".APP_URL."/reset-password.html?token=$token");
 }
 json_response(['success'=>true,'message'=>'If the email is registered, password reset instructions will be sent.']);
}catch(Throwable $e){json_response(['success'=>false,'message'=>APP_ENV==='development'?$e->getMessage():'Unable to process reset request.'],500);}
