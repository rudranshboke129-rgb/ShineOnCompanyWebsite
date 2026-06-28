<?php
declare(strict_types=1);
require_once __DIR__ . '/../backend/helpers/functions.php';

if (is_admin()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    enforce_same_origin();
    rate_limit('admin-login', 10, 900);
    $email = filter_var(clean_string($_POST['email'] ?? '', 190), FILTER_VALIDATE_EMAIL);
    $password = (string) ($_POST['password'] ?? '');
    try {
        if (!$email || $password === '') {
            throw new RuntimeException('Enter a valid email and password.');
        }
        $stmt = db()->prepare('SELECT id,name,email,password_hash,status FROM admins WHERE email=? LIMIT 1');
        $stmt->execute([$email]);
        $admin = $stmt->fetch();
        if (!$admin || $admin['status'] !== 'active' || !password_verify($password, $admin['password_hash'])) {
            throw new RuntimeException('Invalid administrator credentials.');
        }
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int) $admin['id'];
        $_SESSION['admin_name'] = $admin['name'];
        db()->prepare('UPDATE admins SET last_login_at=NOW() WHERE id=?')->execute([$admin['id']]);
        header('Location: dashboard.php');
        exit;
    } catch (Throwable $exception) {
        $error = APP_ENV === 'development' ? $exception->getMessage() : 'Unable to sign in.';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Admin Login | ShineOn</title>
  <link rel="icon" href="../assets/icons/favicon.png">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
  <link href="assets/admin.css" rel="stylesheet">
</head>
<body class="login-page">
  <div class="login-card">
    <div class="text-center mb-4"><img src="../assets/icons/favicon.png" width="82" height="82" class="rounded-4 mb-3" alt=""><h1 class="h3 fw-bold">ShineOn Admin</h1><p class="text-muted">Manage products, orders, inquiries and content.</p></div>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
      <div class="mb-3"><label class="form-label fw-bold">Email</label><input class="form-control" type="email" name="email" required autocomplete="username"></div>
      <div class="mb-4"><label class="form-label fw-bold">Password</label><input class="form-control" type="password" name="password" required autocomplete="current-password"></div>
      <button class="btn btn-primary btn-lg w-100">Sign In</button>
    </form>
    <div class="alert alert-info small mt-4 mb-0"><strong>Seeded local login:</strong><br>admin@shineon.local<br>ShineOn@123<br><span class="text-danger">Change this immediately after setup.</span></div>
  </div>
</body>
</html>
