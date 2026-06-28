<?php
declare(strict_types=1);
require_once __DIR__ . '/../backend/helpers/functions.php';require_admin_page();
$error='';$monthly=[];$top=[];$status=[];
try{
 $pdo=db();
 $monthly=$pdo->query("SELECT DATE_FORMAT(created_at,'%Y-%m') month,COUNT(*) orders,COALESCE(SUM(total),0) revenue FROM orders GROUP BY DATE_FORMAT(created_at,'%Y-%m') ORDER BY month DESC LIMIT 12")->fetchAll();
 $top=$pdo->query('SELECT oi.product_name,SUM(oi.quantity) quantity,SUM(oi.line_total) value_total FROM order_items oi GROUP BY oi.product_name ORDER BY quantity DESC LIMIT 10')->fetchAll();
 $status=$pdo->query('SELECT status,COUNT(*) count,COALESCE(SUM(total),0) value_total FROM orders GROUP BY status ORDER BY count DESC')->fetchAll();
}catch(Throwable $e){$error=$e->getMessage();}
$pageTitle='Reports';$activePage='reports';include __DIR__.'/includes/header.php';
?>
<?php if($error):?><div class="alert alert-danger"><?=e($error)?></div><?php endif;?>
<div class="row g-4"><div class="col-xl-6"><div class="admin-card"><h2 class="h5 fw-bold">Monthly sales</h2><div class="table-responsive"><table class="table"><thead><tr><th>Month</th><th>Orders</th><th>Revenue</th></tr></thead><tbody><?php foreach($monthly as $r):?><tr><td><?=e($r['month'])?></td><td><?=e($r['orders'])?></td><td>₹<?=number_format((float)$r['revenue'],0)?></td></tr><?php endforeach;?></tbody></table></div></div></div><div class="col-xl-6"><div class="admin-card"><h2 class="h5 fw-bold">Order status</h2><div class="table-responsive"><table class="table"><thead><tr><th>Status</th><th>Count</th><th>Value</th></tr></thead><tbody><?php foreach($status as $r):?><tr><td><?=e($r['status'])?></td><td><?=e($r['count'])?></td><td>₹<?=number_format((float)$r['value_total'],0)?></td></tr><?php endforeach;?></tbody></table></div></div></div><div class="col-12"><div class="admin-card"><h2 class="h5 fw-bold">Top products</h2><div class="table-responsive"><table class="table"><thead><tr><th>Product</th><th>Units</th><th>Order value</th></tr></thead><tbody><?php foreach($top as $r):?><tr><td><?=e($r['product_name'])?></td><td><?=e($r['quantity'])?></td><td>₹<?=number_format((float)$r['value_total'],0)?></td></tr><?php endforeach;?></tbody></table></div></div></div></div>
<?php include __DIR__.'/includes/footer.php';?>
