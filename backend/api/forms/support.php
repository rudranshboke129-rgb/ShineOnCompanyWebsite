<?php
declare(strict_types=1);
require_once __DIR__ . '/../../helpers/functions.php';
require_method('POST'); enforce_same_origin(); rate_limit('support', 12, 3600);
$i=json_input();
$name=clean_string($i['name']??'',120);$phone=clean_string($i['phone']??'',30);$issue=clean_string($i['issue_type']??'',120);$message=clean_multiline($i['message']??'',5000);
if($name===''||$phone===''||$issue===''||$message==='')json_response(['success'=>false,'message'=>'Name, phone, issue type and message are required.'],422);
$ticket=random_reference('TKT');
try{
 $stmt=db()->prepare('INSERT INTO support_tickets (ticket_number,user_id,order_number,name,email,phone,issue_type,priority,message,status,created_at) VALUES (?,?,?,?,?,?,?,?,?,"open",NOW())');
 $stmt->execute([$ticket,current_user_id(),clean_string($i['order_number']??'',60),$name,clean_string($i['email']??'',190),$phone,$issue,clean_string($i['priority']??'Normal',30),$message]);
 json_response(['success'=>true,'message'=>"Support ticket $ticket has been created.",'ticket_number'=>$ticket]);
}catch(Throwable $e){json_response(['success'=>false,'message'=>APP_ENV==='development'?$e->getMessage():'Unable to create support ticket.'],500);}
