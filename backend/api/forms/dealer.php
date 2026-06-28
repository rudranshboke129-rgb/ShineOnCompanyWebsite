<?php
declare(strict_types=1);
require_once __DIR__ . '/../../helpers/functions.php';
require_method('POST'); enforce_same_origin(); rate_limit('dealer', 6, 3600);
$i=json_input();
$fields=['name','business_name','phone','email','city'];
foreach($fields as $f){if(clean_string($i[$f]??'')==='')json_response(['success'=>false,'message'=>ucwords(str_replace('_',' ',$f)).' is required.'],422);}
$email=filter_var(clean_string($i['email'],190),FILTER_VALIDATE_EMAIL);
if(!$email)json_response(['success'=>false,'message'=>'Enter a valid email address.'],422);
try{
 $stmt=db()->prepare('INSERT INTO dealer_inquiries (name,business_name,phone,email,city,business_type,monthly_requirement,gst_number,message,status,created_at) VALUES (?,?,?,?,?,?,?,?,?,"new",NOW())');
 $stmt->execute([
  clean_string($i['name'],120),clean_string($i['business_name'],180),clean_string($i['phone'],30),$email,
  clean_string($i['city'],120),clean_string($i['business_type']??'',120),clean_string($i['monthly_requirement']??'',120),
  clean_string($i['gst_number']??'',40),clean_multiline($i['message']??'',5000)
 ]);
 notify_business('New ShineOn dealer inquiry',"Dealer: ".clean_string($i['business_name'],180)."\nPhone: ".clean_string($i['phone'],30));
 json_response(['success'=>true,'message'=>'Dealer inquiry submitted successfully.']);
}catch(Throwable $e){json_response(['success'=>false,'message'=>APP_ENV==='development'?$e->getMessage():'Unable to submit dealer inquiry.'],500);}
