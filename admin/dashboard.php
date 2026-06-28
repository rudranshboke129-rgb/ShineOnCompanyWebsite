<?php
declare(strict_types=1);
require_once __DIR__ . '/../backend/helpers/functions.php';
require_admin_page();
$pageTitle='Dashboard';$activePage='dashboard';
$stats=['products'=>0,'orders'=>0,'customers'=>0,'inquiries'=>0,'revenue'=>0];
$recentOrders=[];$recentMessages=[];$dbError='';
try{
 $pdo=db();
 $stats['products']=(int)$pdo->query('SELECT COUNT(*) FROM products WHERE is_active=1')->fetchColumn();
 $stats['orders']=(int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
 $stats['customers']=(int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
 $stats['inquiries']=(int)$pdo->query("SELECT (SELECT COUNT(*) FROM contact_messages WHERE status='new')+(SELECT COUNT(*) FROM support_tickets WHERE status='open')")->fetchColumn();
 $stats['revenue']=(float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status<>'Cancelled'")->fetchColumn();
 $recentOrders=$pdo->query('SELECT order_number,customer_name,status,total,created_at FROM orders ORDER BY created_at DESC LIMIT 6')->fetchAll();
 $recentMessages=$pdo->query('SELECT name,subject,status,created_at FROM contact_messages ORDER BY created_at DESC LIMIT 6')->fetchAll();
}catch(Throwable $e){$dbError=$e->getMessage();}
include __DIR__.'/includes/header.php';
?>
<?php if($dbError): ?><div class="alert alert-warning">Database is not connected. Import <code>database/database.sql</code> and update environment variables. <?= e($dbError) ?></div><?php endif; ?>
<div class="row g-4 mb-4">
 <?php
 $cards=[
  ['Products',$stats['products'],'fa-boxes-stacked','products.php'],
  ['Orders',$stats['orders'],'fa-cart-shopping','orders.php'],
  ['Customers',$stats['customers'],'fa-users','customers.php'],
  ['Open Requests',$stats['inquiries'],'fa-inbox','inquiries.php']
 ];
 foreach($cards as $card): ?>
 <div class="col-sm-6 col-xl-3"><a class="admin-card stat-card d-flex text-decoration-none text-dark" href="<?=e($card[3])?>"><span class="stat-icon"><i class="fa-solid <?=e($card[2])?>"></i></span><div><small class="text-muted"><?=e($card[0])?></small><div class="h3 fw-bold mb-0"><?=number_format((float)$card[1])?></div></div></a></div>
 <?php endforeach; ?>
</div>
<div class="row g-4 mb-4">
 <div class="col-lg-4"><div class="admin-card"><small class="text-muted">Recorded order value</small><div class="display-6 fw-bold text-primary">₹<?=number_format($stats['revenue'],0)?></div><p class="small text-muted mb-0">This is the sum of non-cancelled orders stored in the database.</p></div></div>
 <div class="col-lg-8"><div class="admin-card"><h2 class="h5 fw-bold">Quick actions</h2><div class="d-flex flex-wrap gap-2"><a class="btn btn-primary" href="products.php#add-product"><i class="fa-solid fa-plus"></i> Add Product</a><a class="btn btn-outline-primary" href="orders.php">Manage Orders</a><a class="btn btn-outline-primary" href="blog.php#add-post">Create Post</a><a class="btn btn-outline-primary" href="settings.php">Company Settings</a></div></div></div>
</div>
<div class="row g-4">
 <div class="col-xl-7"><div class="admin-card"><div class="d-flex justify-content-between mb-3"><h2 class="h5 fw-bold">Recent orders</h2><a href="orders.php">View all</a></div><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Order</th><th>Customer</th><th>Status</th><th>Total</th></tr></thead><tbody><?php foreach($recentOrders as $o): ?><tr><td><?=e($o['order_number'])?></td><td><?=e($o['customer_name'])?></td><td><span class="status"><?=e($o['status'])?></span></td><td>₹<?=number_format((float)$o['total'],0)?></td></tr><?php endforeach; ?><?php if(!$recentOrders):?><tr><td colspan="4" class="text-center text-muted">No orders yet.</td></tr><?php endif;?></tbody></table></div></div></div>
 <div class="col-xl-5"><div class="admin-card"><div class="d-flex justify-content-between mb-3"><h2 class="h5 fw-bold">Recent inquiries</h2><a href="inquiries.php">View all</a></div><?php foreach($recentMessages as $m): ?><div class="border-bottom py-2"><strong><?=e($m['name'])?></strong><small class="d-block text-muted"><?=e($m['subject'])?> · <?=e($m['created_at'])?></small></div><?php endforeach; ?><?php if(!$recentMessages):?><p class="text-muted">No inquiries yet.</p><?php endif;?></div></div>
</div>
<?php include __DIR__.'/includes/footer.php'; ?>
