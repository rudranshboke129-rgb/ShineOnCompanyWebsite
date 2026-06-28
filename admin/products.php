<?php
declare(strict_types=1);
require_once __DIR__ . '/../backend/helpers/functions.php';
require_admin_page();
$message='';$error='';
try{
 $pdo=db();
 if($_SERVER['REQUEST_METHOD']==='POST'){
  enforce_same_origin();verify_csrf($_POST['csrf_token']??null);
  $action=$_POST['action']??'';
  if($action==='create'){
   $name=clean_string($_POST['name']??'',180);$slug=clean_string($_POST['slug']??'',180);$category=(int)($_POST['category_id']??0);
   if($name===''||$slug===''||$category<1)throw new RuntimeException('Name, slug and category are required.');
   $sizes=array_values(array_filter(array_map('trim',explode(',',(string)($_POST['sizes']??'')))));
   $stmt=$pdo->prepare('INSERT INTO products (category_id,name,slug,sku,short_description,description,price,image,sizes,features,benefits,`usage`,specifications,stock,featured,is_active,sort_order) VALUES (?,?,?,?,?,?,?,?,?,"[]","[]","[]","{}",?,?,1,999)');
   $stmt->execute([$category,$name,$slug,clean_string($_POST['sku']??'',80),clean_multiline($_POST['short_description']??'',1000),clean_multiline($_POST['description']??'',5000),$_POST['price']===''?null:(float)$_POST['price'],clean_string($_POST['image']??'',500),json_encode($sizes),max(0,(int)($_POST['stock']??0)),!empty($_POST['featured'])?1:0]);
   $message='Product created.';
  }
  if($action==='quick_update'){
   $stmt=$pdo->prepare('UPDATE products SET price=?,stock=?,featured=?,is_active=? WHERE id=?');
   $stmt->execute([$_POST['price']===''?null:(float)$_POST['price'],max(0,(int)$_POST['stock']),!empty($_POST['featured'])?1:0,!empty($_POST['is_active'])?1:0,(int)$_POST['id']]);
   $message='Product updated.';
  }
  if($action==='archive'){
   $pdo->prepare('UPDATE products SET is_active=0 WHERE id=?')->execute([(int)$_POST['id']]);$message='Product archived.';
  }
 }
 $categories=$pdo->query('SELECT id,name FROM categories WHERE is_active=1 ORDER BY name')->fetchAll();
 $products=$pdo->query('SELECT p.id,p.name,p.slug,p.sku,p.price,p.stock,p.featured,p.is_active,c.name category FROM products p JOIN categories c ON c.id=p.category_id ORDER BY p.id DESC')->fetchAll();
}catch(Throwable $e){$error=$e->getMessage();$categories=[];$products=[];}
$pageTitle='Product Management';$activePage='products';include __DIR__.'/includes/header.php';
?>
<?php if($message):?><div class="alert alert-success"><?=e($message)?></div><?php endif;?><?php if($error):?><div class="alert alert-danger"><?=e($error)?></div><?php endif;?>
<div class="admin-card mb-4" id="add-product"><div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h5 fw-bold mb-0">Add product</h2><button class="btn btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#productForm">Open form</button></div><div class="collapse" id="productForm"><form method="post" class="row g-3"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="create">
 <div class="col-md-6"><label class="form-label">Name</label><input class="form-control" name="name" required></div>
 <div class="col-md-6"><label class="form-label">Slug</label><input class="form-control" name="slug" required placeholder="product-name"></div>
 <div class="col-md-4"><label class="form-label">Category</label><select class="form-select" name="category_id" required><option value="">Select</option><?php foreach($categories as $c):?><option value="<?=$c['id']?>"><?=e($c['name'])?></option><?php endforeach;?></select></div>
 <div class="col-md-4"><label class="form-label">SKU</label><input class="form-control" name="sku"></div>
 <div class="col-md-2"><label class="form-label">Price</label><input class="form-control" type="number" step=".01" name="price"></div>
 <div class="col-md-2"><label class="form-label">Stock</label><input class="form-control" type="number" name="stock" value="100"></div>
 <div class="col-md-8"><label class="form-label">Image path</label><input class="form-control" name="image" value="assets/images/products/spray-bottle.webp"></div>
 <div class="col-md-4"><label class="form-label">Sizes (comma separated)</label><input class="form-control" name="sizes" placeholder="2 L, 5 L"></div>
 <div class="col-12"><label class="form-label">Short description</label><textarea class="form-control" name="short_description" rows="2"></textarea></div>
 <div class="col-12"><label class="form-label">Full description</label><textarea class="form-control" name="description" rows="3"></textarea></div>
 <div class="col-12 form-check ms-2"><input class="form-check-input" type="checkbox" name="featured" id="featuredNew"><label class="form-check-label" for="featuredNew">Featured product</label></div>
 <div class="col-12"><button class="btn btn-primary">Create Product</button></div>
</form></div></div>
<div class="admin-card"><div class="d-flex justify-content-between mb-3"><h2 class="h5 fw-bold">All products</h2><span class="status"><?=count($products)?> records</span></div><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Flags</th><th>Action</th></tr></thead><tbody>
<?php foreach($products as $p):?><tr><td><strong><?=e($p['name'])?></strong><small class="d-block text-muted"><?=e($p['sku'])?> · <?=e($p['slug'])?></small></td><td><?=e($p['category'])?></td><td colspan="4"><form method="post" class="row g-2 align-items-center"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="quick_update"><input type="hidden" name="id" value="<?=$p['id']?>">
 <div class="col"><input class="form-control form-control-sm" type="number" step=".01" name="price" value="<?=e($p['price'])?>"></div>
 <div class="col"><input class="form-control form-control-sm" type="number" name="stock" value="<?=e($p['stock'])?>"></div>
 <div class="col-auto"><label class="small"><input type="checkbox" name="featured" <?=$p['featured']?'checked':''?>> Featured</label><br><label class="small"><input type="checkbox" name="is_active" <?=$p['is_active']?'checked':''?>> Active</label></div>
 <div class="col-auto"><button class="btn btn-sm btn-primary">Save</button></div>
 </form></td></tr><?php endforeach;?><?php if(!$products):?><tr><td colspan="6" class="text-center text-muted">No products available.</td></tr><?php endif;?>
</tbody></table></div></div>
<?php include __DIR__.'/includes/footer.php'; ?>
