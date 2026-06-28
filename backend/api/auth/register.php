<?php
declare(strict_types=1);
require_once __DIR__ . '/../../helpers/functions.php';
require_method('POST'); enforce_same_origin(); rate_limit('register', 8, 3600);
$i=json_input();
$name=clean_string($i['name']??'',120);
$email=filter_var(clean_string($i['email']??'',190),FILTER_VALIDATE_EMAIL);
$phone=clean_string($i['phone']??'',30);
$password=(string)($i['password']??'');
$confirmation=(string)($i['password_confirmation']??'');
if($name===''||!$email||$phone==='')json_response(['success'=>false,'message'=>'Name, valid email and phone are required.'],422);
if(strlen($password)<8)json_response(['success'=>false,'message'=>'Password must contain at least 8 characters.'],422);
if(!hash_equals($password,$confirmation))json_response(['success'=>false,'message'=>'Passwords do not match.'],422);
try{
 $pdo=db();
 $check=$pdo->prepare('SELECT id FROM users WHERE email=? LIMIT 1');$check->execute([$email]);
 if($check->fetch())json_response(['success'=>false,'message'=>'An account already exists for this email.'],409);
 $stmt=$pdo->prepare('INSERT INTO users (name,email,phone,password_hash,status,email_verified_at,created_at,updated_at) VALUES (?,?,?,?,"active",NULL,NOW(),NOW())');
 $stmt->execute([$name,$email,$phone,password_hash($password,PASSWORD_DEFAULT)]);
 $id=(int)$pdo->lastInsertId();
 session_regenerate_id(true);$_SESSION['user_id']=$id;
 json_response(['success'=>true,'message'=>'Account created successfully.','user'=>['id'=>$id,'name'=>$name,'email'=>$email,'phone'=>$phone]],201);
}catch(Throwable $e){json_response(['success'=>false,'message'=>APP_ENV==='development'?$e->getMessage():'Unable to create account.'],500);}
