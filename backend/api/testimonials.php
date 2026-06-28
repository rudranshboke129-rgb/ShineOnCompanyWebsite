<?php
declare(strict_types=1);
require_once __DIR__ . '/../helpers/functions.php';

try {
    $rows = db()->query("SELECT name, role, text, rating FROM testimonials WHERE is_active=1 ORDER BY sort_order, id DESC")->fetchAll();
    foreach ($rows as &$row) {
        if (isset($row['rating'])) $row['rating'] = (int) $row['rating'];
    }
    json_response(['success' => true, 'data' => $rows]);
} catch (Throwable) {
    json_response(['success' => true, 'data' => static_json('testimonials.json'), 'source' => 'static']);
}
