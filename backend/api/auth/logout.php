<?php
declare(strict_types=1);
require_once __DIR__ . '/../../helpers/functions.php';
require_method('POST'); enforce_same_origin();
unset($_SESSION['user_id']);session_regenerate_id(true);
json_response(['success'=>true,'message'=>'Logged out.']);
