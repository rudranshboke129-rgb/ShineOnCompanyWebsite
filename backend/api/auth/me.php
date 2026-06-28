<?php
declare(strict_types=1);
require_once __DIR__ . '/../../helpers/functions.php';
if(!current_user_id())json_response(['success'=>false,'message'=>'Not authenticated.'],401);
try{
 $stmt=db()->prepare('SELECT id,name,email,phone,status,created_at FROM users WHERE id=? LIMIT 1');$stmt->execute([current_user_id()]);$user=$stmt->fetch();
 json_response(['success'=>true,'user'=>$user]);
}catch(Throwable $e){json_response(['success'=>false,'message'=>'Unable to load profile.'],500);}
