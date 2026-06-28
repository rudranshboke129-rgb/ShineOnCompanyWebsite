<?php
declare(strict_types=1);
require_once __DIR__ . '/../../helpers/functions.php';
require_method('POST'); enforce_same_origin(); rate_limit('newsletter', 8, 3600);
$input = json_input();
$email = filter_var(clean_string($input['email'] ?? '', 190), FILTER_VALIDATE_EMAIL);
if (!$email) json_response(['success'=>false,'message'=>'Enter a valid email address.'],422);
try {
    $stmt=db()->prepare('INSERT INTO newsletter (email, status, subscribed_at) VALUES (?, "active", NOW()) ON DUPLICATE KEY UPDATE status="active", subscribed_at=NOW()');
    $stmt->execute([$email]);
    json_response(['success'=>true,'message'=>'Thank you for subscribing.']);
} catch(Throwable $e) {
    json_response(['success'=>false,'message'=>APP_ENV==='development'?$e->getMessage():'Unable to subscribe right now.'],500);
}
