<?php
declare(strict_types=1);
require_once __DIR__ . '/helpers/functions.php';

$orderNumber = clean_string($_GET['order'] ?? '', 80);
if ($orderNumber === '') {
    http_response_code(400);
    exit('Order number is required.');
}

try {
    $pdo = db();
    $stmt = $pdo->prepare('SELECT * FROM orders WHERE order_number=? LIMIT 1');
    $stmt->execute([$orderNumber]);
    $order = $stmt->fetch();
    if (!$order) {
        http_response_code(404);
        exit('Order not found.');
    }
    if (!is_admin() && (!$order['user_id'] || current_user_id() !== (int) $order['user_id'])) {
        http_response_code(403);
        exit('You are not authorised to view this invoice.');
    }
    $items = $pdo->prepare('SELECT * FROM order_items WHERE order_id=?');
    $items->execute([$order['id']]);
    $items = $items->fetchAll();
} catch (Throwable $error) {
    http_response_code(500);
    exit(APP_ENV === 'development' ? e($error->getMessage()) : 'Unable to generate invoice.');
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Invoice <?= e($order['order_number']) ?> | ShineOn</title>
<style>
body{font-family:Arial,sans-serif;color:#15304d;margin:0;background:#eef4f8}.invoice{max-width:900px;margin:30px auto;background:#fff;padding:40px;border-radius:18px}.top{display:flex;justify-content:space-between;gap:30px}.brand{font-size:32px;font-weight:900;color:#0874c9}.tag{color:#698096}.meta{text-align:right}.box{background:#f3f8fc;padding:16px;border-radius:12px;margin:25px 0}.row{display:flex;justify-content:space-between;gap:20px}table{width:100%;border-collapse:collapse}th,td{padding:12px;border-bottom:1px solid #dce8f1;text-align:left}th{background:#05284f;color:#fff}.totals{margin-left:auto;width:340px}.totals div{display:flex;justify-content:space-between;padding:8px}.total{font-size:20px;font-weight:800;border-top:2px solid #05284f}@media print{body{background:#fff}.invoice{margin:0;max-width:none;border-radius:0}.no-print{display:none}}
</style>
</head>
<body>
<div class="invoice">
  <div class="top"><div><div class="brand">ShineOn</div><div class="tag">Cleaner. Brighter. Better</div><p>Phone: +91 92446 10069<br>Email: hello@shineonclean.in</p></div><div class="meta"><h1>INVOICE</h1><strong><?= e($order['order_number']) ?></strong><br><?= e(date('d M Y', strtotime($order['created_at']))) ?></div></div>
  <div class="box row"><div><strong>Bill To</strong><br><?= e($order['customer_name']) ?><br><?= nl2br(e($order['billing_address'])) ?><br><?= e($order['city']) ?>, <?= e($order['state']) ?> <?= e($order['pincode']) ?><br><?= e($order['phone']) ?></div><div><strong>Payment</strong><br><?= e($order['payment_method']) ?><br>Status: <?= e($order['payment_status']) ?><br>Order: <?= e($order['status']) ?></div></div>
  <table><thead><tr><th>Product</th><th>Size</th><th>Price</th><th>Qty</th><th>Total</th></tr></thead><tbody>
  <?php foreach ($items as $item): ?><tr><td><?= e($item['product_name']) ?></td><td><?= e($item['size']) ?></td><td>₹<?= number_format((float)$item['price'],2) ?></td><td><?= e($item['quantity']) ?></td><td>₹<?= number_format((float)$item['line_total'],2) ?></td></tr><?php endforeach; ?>
  </tbody></table>
  <div class="totals"><div><span>Subtotal</span><span>₹<?= number_format((float)$order['subtotal'],2) ?></span></div><div><span>Discount</span><span>− ₹<?= number_format((float)$order['discount'],2) ?></span></div><div><span>GST</span><span>₹<?= number_format((float)$order['gst'],2) ?></span></div><div><span>Shipping</span><span>₹<?= number_format((float)$order['shipping'],2) ?></span></div><div class="total"><span>Grand Total</span><span>₹<?= number_format((float)$order['total'],2) ?></span></div></div>
  <p class="tag">This invoice template uses placeholder company email/address details. Replace them with verified legal and GST information before production use.</p>
  <button class="no-print" onclick="window.print()">Print / Save PDF</button>
</div>
</body></html>
