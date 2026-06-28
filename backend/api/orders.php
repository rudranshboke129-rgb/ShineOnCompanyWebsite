<?php
declare(strict_types=1);
require_once __DIR__ . '/../helpers/functions.php';

$method=strtoupper($_SERVER['REQUEST_METHOD']??'GET');

if($method==='POST'){
 enforce_same_origin();rate_limit('orders',10,3600);$i=json_input();
 $customer=$i['customer']??[];$items=$i['items']??[];$totals=$i['totals']??[];
 $name=clean_string($customer['name']??'',120);$phone=clean_string($customer['phone']??'',30);
 $email=filter_var(clean_string($customer['email']??'',190),FILTER_VALIDATE_EMAIL);
 $address=clean_multiline($customer['billing_address']??'',1000);
 if($name===''||$phone===''||!$email||$address===''||!is_array($items)||count($items)<1)json_response(['success'=>false,'message'=>'Complete customer information and at least one item are required.'],422);
 $orderNumber=random_reference('SH');
 try{
  $pdo=db();$pdo->beginTransaction();
  $stmt=$pdo->prepare('INSERT INTO orders (order_number,user_id,customer_name,email,phone,billing_address,shipping_address,city,state,pincode,gst_number,payment_method,payment_status,status,subtotal,discount,gst,shipping,total,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,"pending","Order Received",?,?,?,?,?,NOW(),NOW())');
  $stmt->execute([
   $orderNumber,current_user_id(),$name,$email,$phone,$address,
   clean_multiline($customer['shipping_address']??$address,1000),clean_string($customer['city']??'',120),
   clean_string($customer['state']??'',120),clean_string($customer['pincode']??'',12),clean_string($customer['gst_number']??'',40),
   clean_string($i['payment_method']??'COD',40),
   (float)($totals['subtotal']??0),(float)($totals['discount']??0),(float)($totals['gst']??0),(float)($totals['shipping']??0),(float)($totals['total']??0)
  ]);
  $orderId=(int)$pdo->lastInsertId();
  $itemStmt=$pdo->prepare('INSERT INTO order_items (order_id,product_id,product_name,sku,size,price,quantity,line_total) VALUES (?,?,?,?,?,?,?,?)');
  foreach($items as $item){
   $qty=max(1,(int)($item['quantity']??1));$price=max(0,(float)($item['price']??0));
   $itemStmt->execute([$orderId,(int)($item['id']??0),clean_string($item['name']??'',180),clean_string($item['sku']??'',80),clean_string($item['size']??'Standard',80),$price,$qty,$price*$qty]);
  }
  $pdo->commit();
  notify_business("New ShineOn order $orderNumber","Customer: $name\nPhone: $phone\nTotal: ".($totals['total']??0));
  json_response(['success'=>true,'message'=>'Order placed successfully.','order_number'=>$orderNumber],201);
 }catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();json_response(['success'=>false,'message'=>APP_ENV==='development'?$e->getMessage():'Unable to place order.'],500);}
}

if($method==='GET'){
 $orderNumber=clean_string($_GET['order_number']??'',80);
 try{
  $pdo=db();
  if($orderNumber!==''){
   $stmt=$pdo->prepare('SELECT order_number,status,payment_status,total,created_at,updated_at FROM orders WHERE order_number=? LIMIT 1');$stmt->execute([$orderNumber]);$order=$stmt->fetch();
   if(!$order)json_response(['success'=>false,'message'=>'Order not found.'],404);
   json_response(['success'=>true,'data'=>$order]);
  }
  if(!current_user_id()&&!is_admin())json_response(['success'=>false,'message'=>'Authentication required.'],401);
  if(is_admin()){$rows=$pdo->query('SELECT * FROM orders ORDER BY created_at DESC LIMIT 500')->fetchAll();}
  else{$stmt=$pdo->prepare('SELECT * FROM orders WHERE user_id=? ORDER BY created_at DESC');$stmt->execute([current_user_id()]);$rows=$stmt->fetchAll();}
  json_response(['success'=>true,'data'=>$rows]);
 }catch(Throwable $e){json_response(['success'=>false,'message'=>APP_ENV==='development'?$e->getMessage():'Unable to load orders.'],500);}
}

json_response(['success'=>false,'message'=>'Method not allowed.'],405);
