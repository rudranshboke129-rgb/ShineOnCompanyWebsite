<?php
declare(strict_types=1);
require_once __DIR__ . '/../helpers/functions.php';
if(!current_user_id())json_response(['success'=>false,'message'=>'Login required.'],401);
$pdo=db();$method=strtoupper($_SERVER['REQUEST_METHOD']??'GET');
if($method==='GET'){
 $stmt=$pdo->prepare('SELECT p.* ,c.name category FROM wishlist w JOIN products p ON p.id=w.product_id JOIN categories c ON c.id=p.category_id WHERE w.user_id=? ORDER BY w.created_at DESC');$stmt->execute([current_user_id()]);
 json_response(['success'=>true,'data'=>array_map('decode_product_row',$stmt->fetchAll())]);
}
enforce_same_origin();$i=json_input();$productId=(int)($i['product_id']??0);
if($method==='POST'){$pdo->prepare('INSERT IGNORE INTO wishlist (user_id,product_id) VALUES (?,?)')->execute([current_user_id(),$productId]);json_response(['success'=>true,'message'=>'Added to wishlist.']);}
if($method==='DELETE'){$pdo->prepare('DELETE FROM wishlist WHERE user_id=? AND product_id=?')->execute([current_user_id(),$productId]);json_response(['success'=>true,'message'=>'Removed from wishlist.']);}
json_response(['success'=>false,'message'=>'Method not allowed.'],405);
