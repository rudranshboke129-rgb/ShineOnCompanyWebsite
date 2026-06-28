<?php
declare(strict_types=1);
require_once __DIR__ . '/../backend/helpers/functions.php';
require_admin_page();
$message='';$error='';
try{
 $pdo=db();
 if($_SERVER['REQUEST_METHOD']==='POST'){enforce_same_origin();verify_csrf($_POST['csrf_token']??null);$pdo->prepare('UPDATE orders SET status=?,payment_status=?,updated_at=NOW() WHERE id=?')->execute([clean_string($_POST['status']??'',60),clean_string($_POST['payment_status']??'',30),(int)$_POST['id']]);$message='Order updated.';}
 $rows=$pdo->query('SELECT * FROM orders ORDER BY created_at DESC LIMIT 500')->fetchAll();
}catch(Throwable $e){$error=$e->getMessage();$rows=[];}
$pageTitle='Order Management';$activePage='orders';include __DIR__.'/includes/header.php';
?>
<?php if($message):?><div class="alert alert-success"><?=e($message)?></div><?php endif;?><?php if($error):?><div class="alert alert-danger"><?=e($error)?></div><?php endif;?>
<div class="admin-card"><div class="d-flex justify-content-between mb-3"><h2 class="h5 fw-bold">Orders</h2><span class="status"><?=count($rows)?> records</span></div><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Order</th><th>Customer</th><th>Payment</th><th>Total</th><th>Status update</th><th>Date</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><strong><?=e($r['order_number'])?></strong><small class="d-block text-muted"><?=e($r['phone'])?></small></td><td><?=e($r['customer_name'])?><small class="d-block text-muted"><?=e($r['email'])?></small></td><td><?=e($r['payment_method'])?></td><td>₹<?=number_format((float)$r['total'],0)?></td><td><form method="post" class="d-flex gap-2"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="id" value="<?=$r['id']?>"><select class="form-select form-select-sm" name="status"><?php foreach(['Order Received','Processing','Packed','Shipped','Delivered','Cancelled'] as $s):?><option <?=$r['status']===$s?'selected':''?>><?=e($s)?></option><?php endforeach;?></select><select class="form-select form-select-sm" name="payment_status"><?php foreach(['pending','paid','failed','refunded'] as $s):?><option <?=$r['payment_status']===$s?'selected':''?>><?=e($s)?></option><?php endforeach;?></select><button class="btn btn-sm btn-primary">Save</button></form></td><td><?=e($r['created_at'])?></td></tr><?php endforeach;?><?php if(!$rows):?><tr><td colspan="6" class="text-center text-muted">No orders yet.</td></tr><?php endif;?></tbody></table></div></div>
<?php include __DIR__.'/includes/footer.php'; ?>
