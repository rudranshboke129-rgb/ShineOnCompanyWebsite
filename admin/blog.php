<?php
declare(strict_types=1);
require_once __DIR__ . '/../backend/helpers/functions.php';require_admin_page();
$message='';$error='';
try{
 $pdo=db();
 if($_SERVER['REQUEST_METHOD']==='POST'){
  enforce_same_origin();verify_csrf($_POST['csrf_token']??null);$action=$_POST['action']??'';
  if($action==='create'){
   $title=clean_string($_POST['title']??'',220);$slug=clean_string($_POST['slug']??'',180);$content=clean_multiline($_POST['content']??'',30000);
   if($title===''||$slug===''||$content==='')throw new RuntimeException('Title, slug and content are required.');
   $stmt=$pdo->prepare('INSERT INTO blogs (title,slug,category,image,excerpt,content,status,published_at) VALUES (?,?,?,?,?,?,?,?)');
   $status=$_POST['status']==='published'?'published':'draft';
   $stmt->execute([$title,$slug,clean_string($_POST['category']??'',120),clean_string($_POST['image']??'',500),clean_multiline($_POST['excerpt']??'',1000),$content,$status,$status==='published'?date('Y-m-d H:i:s'):null]);
   $message='Blog post created.';
  }elseif($action==='toggle'){
   $pdo->prepare("UPDATE blogs SET status=IF(status='published','draft','published'),published_at=IF(status='published',published_at,NOW()) WHERE id=?")->execute([(int)$_POST['id']]);$message='Post status updated.';
  }
 }
 $rows=$pdo->query('SELECT * FROM blogs ORDER BY created_at DESC')->fetchAll();
}catch(Throwable $e){$error=$e->getMessage();$rows=[];}
$pageTitle='Blog Management';$activePage='blog';include __DIR__.'/includes/header.php';
?>
<?php if($message):?><div class="alert alert-success"><?=e($message)?></div><?php endif;?><?php if($error):?><div class="alert alert-danger"><?=e($error)?></div><?php endif;?>
<div class="admin-card mb-4" id="add-post"><h2 class="h5 fw-bold">Create blog post</h2><form method="post" class="row g-3"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="create">
<div class="col-md-6"><label class="form-label">Title</label><input class="form-control" name="title" required></div>
<div class="col-md-6"><label class="form-label">Slug</label><input class="form-control" name="slug" required></div>
<div class="col-md-4"><label class="form-label">Category</label><input class="form-control" name="category" value="Cleaning Tips"></div>
<div class="col-md-6"><label class="form-label">Image path</label><input class="form-control" name="image" value="assets/images/products/disinfectant-floor-cleaner.webp"></div>
<div class="col-md-2"><label class="form-label">Status</label><select class="form-select" name="status"><option>draft</option><option>published</option></select></div>
<div class="col-12"><label class="form-label">Excerpt</label><textarea class="form-control" name="excerpt" rows="2"></textarea></div>
<div class="col-12"><label class="form-label">Content</label><textarea class="form-control" name="content" rows="7" required></textarea></div>
<div class="col-12"><button class="btn btn-primary">Save Post</button></div>
</form></div>
<div class="admin-card"><h2 class="h5 fw-bold">Posts</h2><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Title</th><th>Category</th><th>Status</th><th>Published</th><th></th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><strong><?=e($r['title'])?></strong><small class="d-block text-muted"><?=e($r['slug'])?></small></td><td><?=e($r['category'])?></td><td><span class="status status-<?=e($r['status'])?>"><?=e($r['status'])?></span></td><td><?=e($r['published_at'])?></td><td><form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?=$r['id']?>"><button class="btn btn-sm btn-outline-primary">Toggle status</button></form></td></tr><?php endforeach;?></tbody></table></div></div>
<?php include __DIR__.'/includes/footer.php';?>
