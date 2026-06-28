<?php
declare(strict_types=1);
require_once __DIR__ . '/../helpers/functions.php';
$pdo=db();$method=strtoupper($_SERVER['REQUEST_METHOD']??'GET');
if($method==='GET'){
 $productId=(int)($_GET['product_id']??0);$stmt=$pdo->prepare("SELECT id,name,rating,title,review,created_at FROM reviews WHERE product_id=? AND status='approved' ORDER BY created_at DESC");$stmt->execute([$productId]);json_response(['success'=>true,'data'=>$stmt->fetchAll()]);
}
if($method==='POST'){
 if(!current_user_id())json_response(['success'=>false,'message'=>'Login required.'],401);enforce_same_origin();rate_limit('reviews',5,86400);$i=json_input();
 $rating=min(5,max(1,(int)($i['rating']??0)));$productId=(int)($i['product_id']??0);$name=clean_string($i['name']??'',120);$review=clean_multiline($i['review']??'',3000);
 if($productId<1||$name===''||$review==='')json_response(['success'=>false,'message'=>'Product, name and review are required.'],422);
 $pdo->prepare('INSERT INTO reviews (product_id,user_id,name,rating,title,review,status) VALUES (?,?,?,?,?,?,"pending")')->execute([$productId,current_user_id(),$name,$rating,clean_string($i['title']??'',180),$review]);
 json_response(['success'=>true,'message'=>'Review submitted for moderation.'],201);
}
json_response(['success'=>false,'message'=>'Method not allowed.'],405);
