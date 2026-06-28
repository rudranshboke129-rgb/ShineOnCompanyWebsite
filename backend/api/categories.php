<?php
declare(strict_types=1);
require_once __DIR__ . '/../helpers/functions.php';

try {
    $rows = db()->query('SELECT id, slug, name, icon, description, sort_order FROM categories WHERE is_active=1 ORDER BY sort_order, name')->fetchAll();
    json_response(['success' => true, 'data' => $rows]);
} catch (Throwable) {
    json_response(['success' => true, 'data' => static_json('categories.json'), 'source' => 'static']);
}
