<?php
declare(strict_types=1);
require_once __DIR__ . '/../backend/helpers/functions.php';
unset($_SESSION['admin_id'], $_SESSION['admin_name']);
session_regenerate_id(true);
header('Location: index.php');
exit;
