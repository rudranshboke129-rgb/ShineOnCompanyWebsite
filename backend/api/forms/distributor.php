<?php
declare(strict_types=1);
require_once __DIR__ . '/../../helpers/functions.php';
require_method('POST'); enforce_same_origin(); rate_limit('distributor', 5, 3600);
$i=json_input();
foreach(['name','company_name','phone','email','state','territory'] as $f){if(clean_string($i[$f]??'')==='')json_response(['success'=>false,'message'=>ucwords(str_replace('_',' ',$f)).' is required.'],422);}
$email=filter_var(clean_string($i['email'],190),FILTER_VALIDATE_EMAIL);
if(!$email)json_response(['success'=>false,'message'=>'Enter a valid email address.'],422);
try{
 $stmt=db()->prepare('INSERT INTO distributor_inquiries (name,company_name,phone,email,state,territory,experience_years,warehouse_area,investment_capacity,sales_team_size,experience_notes,status,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,"new",NOW())');
 $stmt->execute([
  clean_string($i['name'],120),clean_string($i['company_name'],180),clean_string($i['phone'],30),$email,
  clean_string($i['state'],120),clean_string($i['territory'],180),(int)($i['experience_years']??0),(int)($i['warehouse_area']??0),
  clean_string($i['investment_capacity']??'',120),(int)($i['sales_team_size']??0),clean_multiline($i['experience_notes']??'',5000)
 ]);
 json_response(['success'=>true,'message'=>'Distributor registration submitted successfully.']);
}catch(Throwable $e){json_response(['success'=>false,'message'=>APP_ENV==='development'?$e->getMessage():'Unable to submit registration.'],500);}
