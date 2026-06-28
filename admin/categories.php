<?php
declare(strict_types=1);
require_once __DIR__ . '/../backend/helpers/functions.php';
require_admin_page();
$message='';$error='';
try{
 $pdo=db();
 if($_SERVER['REQUEST_METHOD']==='POST'){
  enforce_same_origin();verify_csrf($_POST['csrf_token']??null);$action=$_POST['action']??'';
  if($action==='create'){
   $name=clean_string($_POST['name']??'',180);$slug=clean_string($_POST['slug']??'',160);
   if($name===''||$slug==='')throw new RuntimeException('Name and slug are required.');
   $pdo->prepare('INSERT INTO categories (name,slug,icon,description,sort_order,is_active) VALUES (?,?,?,?,?,1)')->execute([$name,$slug,clean_string($_POST['icon']??'fa-box',100),clean_multiline($_POST['description']??'',1000),(int)($_POST['sort_order']??0)]);
   $message='Category created.';
  }elseif($action==='toggle'){
   $pdo->prepare('UPDATE categories SET is_active=IF(is_active=1,0,1) WHERE id=?')->execute([(int)$_POST['id']]);$message='Category status updated.';
  }
 }
 $rows=$pdo->query('SELECT c.*,COUNT(p.id) product_count FROM categories c LEFT JOIN products p ON p.category_id=c.id GROUP BY c.id ORDER BY c.sort_order,c.name')->fetchAll();
}catch(Throwable $e){$error=$e->getMessage();$rows=[];}
$pageTitle='Category Management';$activePage='categories';include __DIR__.'/includes/header.php';
?>
<?php if($message):?><div class="alert alert-success"><?=e($message)?></div><?php endif;?><?php if($error):?><div class="alert alert-danger"><?=e($error)?></div><?php endif;?>
<div class="row g-4"><div class="col-lg-4"><div class="admin-card"><h2 class="h5 fw-bold">Add category</h2><form method="post" class="row g-3"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="create"><div class="col-12"><label class="form-label">Name</label><input class="form-control" name="name" required></div><div class="col-12"><label class="form-label">Slug</label><input class="form-control" name="slug" required></div><div class="col-8"><label class="form-label">Font Awesome icon</label><input class="form-control" name="icon" value="fa-box"></div><div class="col-4"><label class="form-label">Order</label><input class="form-control" type="number" name="sort_order" value="0"></div><div class="col-12"><label class="form-label">Description</label><textarea class="form-control" name="description"></textarea></div><div class="col-12"><button class="btn btn-primary">Create</button></div></form></div></div>
<div class="col-lg-8"><div class="admin-card"><h2 class="h5 fw-bold">Categories</h2><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Name</th><th>Products</th><th>Status</th><th></th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><i class="fa-solid <?=e($r['icon'])?> text-primary me-2"></i><strong><?=e($r['name'])?></strong><small class="d-block text-muted"><?=e($r['slug'])?></small></td><td><?=e($r['product_count'])?></td><td><span class="status <?=$r['is_active']?'status-active':'status-inactive'?>"><?=$r['is_active']?'Active':'Inactive'?></span></td><td><form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?=$r['id']?>"><button class="btn btn-sm btn-outline-primary">Toggle</button></form></td></tr><?php endforeach;?></tbody></table></div></div></div></div>
<?php include __DIR__.'/includes/footer.php'; ?>
