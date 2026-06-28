<?php
declare(strict_types=1);
require_once __DIR__ . '/../backend/helpers/functions.php';require_admin_page();
$message='';$error='';
try{
 $pdo=db();
 if($_SERVER['REQUEST_METHOD']==='POST'){
  enforce_same_origin();verify_csrf($_POST['csrf_token']??null);$action=$_POST['action']??'';
  if($action==='create'){
   $title=clean_string($_POST['title']??'',180);$image=clean_string($_POST['image']??'',500);
   if($title===''||$image==='')throw new RuntimeException('Title and image path are required.');
   $pdo->prepare('INSERT INTO gallery (type,title,image,video_url,is_active,sort_order) VALUES (?,?,?,?,1,?)')->execute([clean_string($_POST['type']??'Products',100),$title,$image,clean_string($_POST['video_url']??'',500),(int)($_POST['sort_order']??0)]);
   $message='Gallery item created.';
  }elseif($action==='delete'){
   $pdo->prepare('DELETE FROM gallery WHERE id=?')->execute([(int)$_POST['id']]);$message='Gallery item removed.';
  }
 }
 $rows=$pdo->query('SELECT * FROM gallery ORDER BY sort_order,id DESC')->fetchAll();
}catch(Throwable $e){$error=$e->getMessage();$rows=[];}
$pageTitle='Gallery Management';$activePage='gallery';include __DIR__.'/includes/header.php';
?>
<?php if($message):?><div class="alert alert-success"><?=e($message)?></div><?php endif;?><?php if($error):?><div class="alert alert-danger"><?=e($error)?></div><?php endif;?>
<div class="row g-4"><div class="col-lg-4"><div class="admin-card"><h2 class="h5 fw-bold">Add gallery item</h2><form method="post" class="row g-3"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="create"><div class="col-12"><label class="form-label">Type</label><select class="form-select" name="type"><option>Products</option><option>Factory</option><option>Certificates</option><option>Videos</option><option>Brochure</option><option>Catalog</option></select></div><div class="col-12"><label class="form-label">Title</label><input class="form-control" name="title" required></div><div class="col-12"><label class="form-label">Image path</label><input class="form-control" name="image" required></div><div class="col-12"><label class="form-label">Video URL (optional)</label><input class="form-control" name="video_url"></div><div class="col-12"><label class="form-label">Sort order</label><input class="form-control" type="number" name="sort_order" value="0"></div><div class="col-12"><button class="btn btn-primary">Add Item</button></div></form></div></div>
<div class="col-lg-8"><div class="row g-3"><?php foreach($rows as $r):?><div class="col-sm-6 col-xl-4"><div class="admin-card h-100 p-2"><img src="../<?=e($r['image'])?>" class="w-100 rounded-3 mb-2" style="height:180px;object-fit:cover" alt=""><strong><?=e($r['title'])?></strong><small class="d-block text-muted"><?=e($r['type'])?></small><form method="post" class="mt-2"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=$r['id']?>"><button class="btn btn-sm btn-outline-danger" data-confirm="Remove this gallery item?">Delete</button></form></div></div><?php endforeach;?></div></div></div>
<?php include __DIR__.'/includes/footer.php';?>
