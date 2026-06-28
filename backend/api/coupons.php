<?php
declare(strict_types=1);
require_once __DIR__ . '/../helpers/functions.php';
require_method('POST');enforce_same_origin();$i=json_input();$code=strtoupper(clean_string($i['code']??'',60));$subtotal=max(0,(float)($i['subtotal']??0));
try{
 $stmt=db()->prepare('SELECT * FROM coupons WHERE code=? AND is_active=1 AND (starts_at IS NULL OR starts_at<=NOW()) AND (expires_at IS NULL OR expires_at>=NOW()) LIMIT 1');$stmt->execute([$code]);$coupon=$stmt->fetch();
 if(!$coupon||$subtotal<(float)$coupon['minimum_order'])json_response(['success'=>false,'message'=>'Coupon is invalid or not applicable.'],422);
 $discount=$coupon['type']==='percent'?$subtotal*((float)$coupon['value']/100):min($subtotal,(float)$coupon['value']);
 json_response(['success'=>true,'code'=>$code,'discount'=>$discount,'message'=>'Coupon applied.']);
}catch(Throwable $e){json_response(['success'=>false,'message'=>APP_ENV==='development'?$e->getMessage():'Unable to validate coupon.'],500);}
