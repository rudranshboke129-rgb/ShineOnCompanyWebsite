<?php
declare(strict_types=1);
require_once __DIR__ . '/../backend/helpers/functions.php';require_admin_page();
$message='';$error='';
$keys=['company_name','tagline','phone','whatsapp','email','address','working_hours','gst_rate','shipping_flat','free_shipping_minimum'];
try{
 $pdo=db();
 if($_SERVER['REQUEST_METHOD']==='POST'){
  enforce_same_origin();verify_csrf($_POST['csrf_token']??null);
  $stmt=$pdo->prepare('INSERT INTO settings (setting_key,setting_value,setting_group) VALUES (?,?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
  foreach($keys as $key){$group=in_array($key,['phone','whatsapp','email','address','working_hours'],true)?'contact':(str_contains($key,'shipping')||$key==='gst_rate'?'commerce':'general');$stmt->execute([$key,clean_multiline($_POST[$key]??'',2000),$group]);}
  $message='Settings saved. Front-end static text must be synchronized manually or extended to load settings through an API.';
 }
 $rows=$pdo->query('SELECT setting_key,setting_value FROM settings')->fetchAll();$settings=[];foreach($rows as $r)$settings[$r['setting_key']]=$r['setting_value'];
}catch(Throwable $e){$error=$e->getMessage();$settings=[];}
$pageTitle='Settings';$activePage='settings';include __DIR__.'/includes/header.php';
$labels=['company_name'=>'Company name','tagline'=>'Tagline','phone'=>'Phone','whatsapp'=>'WhatsApp number','email'=>'Business email','address'=>'Office address','working_hours'=>'Working hours','gst_rate'=>'GST rate (%)','shipping_flat'=>'Flat shipping charge','free_shipping_minimum'=>'Free shipping minimum'];
?>
<?php if($message):?><div class="alert alert-success"><?=e($message)?></div><?php endif;?><?php if($error):?><div class="alert alert-danger"><?=e($error)?></div><?php endif;?>
<div class="admin-card"><h2 class="h5 fw-bold">Company and commerce settings</h2><p class="text-muted">Replace the placeholder email and address with verified company information before launch.</p><form method="post" class="row g-3"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><?php foreach($keys as $key):?><div class="<?=in_array($key,['address'],true)?'col-12':'col-md-6'?>"><label class="form-label"><?=e($labels[$key])?></label><?php if($key==='address'):?><textarea class="form-control" name="<?=e($key)?>" rows="3"><?=e($settings[$key]??'')?></textarea><?php else:?><input class="form-control" name="<?=e($key)?>" value="<?=e($settings[$key]??'')?>"><?php endif;?></div><?php endforeach;?><div class="col-12"><button class="btn btn-primary">Save Settings</button></div></form></div>
<?php include __DIR__.'/includes/footer.php';?>
