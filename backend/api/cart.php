<?php
declare(strict_types=1);
require_once __DIR__ . '/../helpers/functions.php';
if(!current_user_id())json_response(['success'=>false,'message'=>'Login required.'],401);
$pdo=db();$method=strtoupper($_SERVER['REQUEST_METHOD']??'GET');
function user_cart(PDO $pdo,int $userId):int{
 $stmt=$pdo->prepare('SELECT id FROM carts WHERE user_id=? LIMIT 1');$stmt->execute([$userId]);$id=$stmt->fetchColumn();
 if($id)return (int)$id;
 $pdo->prepare('INSERT INTO carts (user_id) VALUES (?)')->execute([$userId]);return (int)$pdo->lastInsertId();
}
$cartId=user_cart($pdo,current_user_id());
if($method==='GET'){
 $stmt=$pdo->prepare('SELECT ci.id,ci.product_id,ci.size,ci.quantity,p.name,p.slug,p.price,p.image FROM cart_items ci JOIN products p ON p.id=ci.product_id WHERE ci.cart_id=?');
 $stmt->execute([$cartId]);json_response(['success'=>true,'data'=>$stmt->fetchAll()]);
}
enforce_same_origin();$i=json_input();
if($method==='POST'){
 $productId=(int)($i['product_id']??0);$qty=max(1,(int)($i['quantity']??1));$size=clean_string($i['size']??'Standard',80);
 $stmt=$pdo->prepare('INSERT INTO cart_items (cart_id,product_id,size,quantity) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE quantity=quantity+VALUES(quantity)');
 $stmt->execute([$cartId,$productId,$size,$qty]);json_response(['success'=>true,'message'=>'Cart updated.']);
}
if($method==='PUT'){
 $stmt=$pdo->prepare('UPDATE cart_items SET quantity=? WHERE id=? AND cart_id=?');$stmt->execute([max(1,(int)($i['quantity']??1)),(int)($i['id']??0),$cartId]);json_response(['success'=>true,'message'=>'Quantity updated.']);
}
if($method==='DELETE'){
 $pdo->prepare('DELETE FROM cart_items WHERE id=? AND cart_id=?')->execute([(int)($i['id']??0),$cartId]);json_response(['success'=>true,'message'=>'Item removed.']);
}
json_response(['success'=>false,'message'=>'Method not allowed.'],405);
