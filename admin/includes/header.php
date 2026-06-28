<?php
declare(strict_types=1);
require_once __DIR__ . '/../../backend/helpers/functions.php';
require_admin_page();
$pageTitle = $pageTitle ?? 'Dashboard';
$activePage = $activePage ?? 'dashboard';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= e($pageTitle) ?> | ShineOn Admin</title>
  <link rel="icon" href="../assets/icons/favicon.png">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
  <link href="assets/admin.css" rel="stylesheet">
</head>
<body>
<div class="admin-shell">
  <aside class="admin-sidebar" id="adminSidebar">
    <a class="admin-brand" href="dashboard.php"><img src="../assets/images/ui/shineon-logo-panel.webp" alt=""><span>ShineOn Admin</span></a>
    <nav class="admin-nav">
      <?php
      $links = [
        'dashboard'=>['dashboard.php','fa-gauge','Dashboard'],
        'products'=>['products.php','fa-boxes-stacked','Products'],
        'categories'=>['categories.php','fa-layer-group','Categories'],
        'orders'=>['orders.php','fa-cart-shopping','Orders'],
        'customers'=>['customers.php','fa-users','Customers'],
        'inquiries'=>['inquiries.php','fa-inbox','Inquiries & Support'],
        'dealers'=>['dealers.php','fa-handshake','Dealer Requests'],
        'blog'=>['blog.php','fa-newspaper','Blog'],
        'gallery'=>['gallery.php','fa-images','Gallery'],
        'reports'=>['reports.php','fa-chart-line','Reports'],
        'settings'=>['settings.php','fa-gear','Settings'],
      ];
      foreach ($links as $key=>$link):
      ?>
        <a class="<?= $activePage === $key ? 'active' : '' ?>" href="<?= e($link[0]) ?>"><i class="fa-solid <?= e($link[1]) ?>"></i><?= e($link[2]) ?></a>
      <?php endforeach; ?>
      <hr class="border-light opacity-25">
      <a href="../index.html" target="_blank"><i class="fa-solid fa-arrow-up-right-from-square"></i>View Website</a>
      <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i>Logout</a>
    </nav>
  </aside>
  <div class="admin-content">
    <header class="admin-topbar">
      <div class="d-flex align-items-center gap-3">
        <button class="btn btn-light d-lg-none" id="sidebarToggle"><i class="fa-solid fa-bars"></i></button>
        <div><h1 class="h4 fw-bold mb-0"><?= e($pageTitle) ?></h1><small class="text-muted">ShineOn management console</small></div>
      </div>
      <div class="d-flex align-items-center gap-2"><span class="status status-active">Admin</span><strong><?= e($_SESSION['admin_name'] ?? 'Administrator') ?></strong></div>
    </header>
    <main class="admin-main">
