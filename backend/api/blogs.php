<?php
declare(strict_types=1);
require_once __DIR__ . '/../helpers/functions.php';

try {
    $rows = db()->query("SELECT id, slug, title, category, published_at AS date, image, excerpt, content FROM blogs WHERE status='published' ORDER BY published_at DESC")->fetchAll();
    foreach ($rows as &$row) {
        if (isset($row['rating'])) $row['rating'] = (int) $row['rating'];
    }
    json_response(['success' => true, 'data' => $rows]);
} catch (Throwable) {
    json_response(['success' => true, 'data' => static_json('blogs.json'), 'source' => 'static']);
}
