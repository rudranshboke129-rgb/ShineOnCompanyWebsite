<?php
declare(strict_types=1);
require_once __DIR__ . '/../../helpers/functions.php';
require_method('POST'); enforce_same_origin(); rate_limit('contact', 12, 3600);
$input=json_input();
$name=clean_string($input['name']??'',120); $phone=clean_string($input['phone']??'',30);
$email=clean_string($input['email']??'',190); $subject=clean_string($input['subject']??'General inquiry',160);
$message=clean_multiline($input['message']??'',5000);
if($name===''||$phone===''||$message==='') json_response(['success'=>false,'message'=>'Name, phone and message are required.'],422);
if($email!==''&&!filter_var($email,FILTER_VALIDATE_EMAIL)) json_response(['success'=>false,'message'=>'Enter a valid email address.'],422);
try {
 $stmt=db()->prepare('INSERT INTO contact_messages (name,email,phone,subject,message,status,created_at) VALUES (?,?,?,?,?,"new",NOW())');
 $stmt->execute([$name,$email?:null,$phone,$subject,$message]);
 notify_business('New ShineOn contact inquiry', "Name: $name\nPhone: $phone\nEmail: $email\nSubject: $subject\n\n$message");
 json_response(['success'=>true,'message'=>'Your inquiry has been submitted.']);
} catch(Throwable $e){json_response(['success'=>false,'message'=>APP_ENV==='development'?$e->getMessage():'Unable to save the inquiry.'],500);}
