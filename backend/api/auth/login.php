<?php
declare(strict_types=1);
require_once __DIR__ . '/../../helpers/functions.php';
require_method('POST'); enforce_same_origin(); rate_limit('login', 15, 900);
$i=json_input();
$email=filter_var(clean_string($i['email']??'',190),FILTER_VALIDATE_EMAIL);
$password=(string)($i['password']??'');
if(!$email||$password==='')json_response(['success'=>false,'message'=>'Email and password are required.'],422);
try{
 $stmt=db()->prepare('SELECT id,name,email,phone,password_hash,status FROM users WHERE email=? LIMIT 1');$stmt->execute([$email]);$user=$stmt->fetch();
 if(!$user||$user['status']!=='active'||!password_verify($password,$user['password_hash']))json_response(['success'=>false,'message'=>'Invalid email or password.'],401);
 if(password_needs_rehash($user['password_hash'],PASSWORD_DEFAULT)){
  $rehash=db()->prepare('UPDATE users SET password_hash=? WHERE id=?');$rehash->execute([password_hash($password,PASSWORD_DEFAULT),$user['id']]);
 }
 session_regenerate_id(true);$_SESSION['user_id']=(int)$user['id'];
 unset($user['password_hash'],$user['status']);
 json_response(['success'=>true,'message'=>'Login successful.','user'=>$user]);
}catch(Throwable $e){json_response(['success'=>false,'message'=>APP_ENV==='development'?$e->getMessage():'Unable to login.'],500);}
