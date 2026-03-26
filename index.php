<?php
require_once __DIR__ . '/includes/config.php';
if (isLoggedIn()) {
    header('Location: ' . APP_URL . (($_SESSION['user_role']??'')==='admin' ? '/admin/dashboard.php' : '/user/dashboard.php'));
    exit;
}
$errors = []; $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) { $errors[] = 'Invalid request. Please refresh.'; }
    else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
        if (empty($password)) $errors[] = 'Password is required.';
        if (empty($errors)) {
            $s = getDB()->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
            $s->execute([$email]);
            $user = $s->fetch();
            if ($user && password_verify($password, $user['password'])) {
                if (!$user['is_active']) { $errors[] = 'Your account has been suspended. Please contact support.'; }
                else {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['user_role'] = $user['role'];
                    getDB()->prepare("UPDATE users SET last_login=NOW() WHERE id=?")->execute([$user['id']]);
                    header('Location: ' . APP_URL . ($user['role']==='admin' ? '/admin/dashboard.php' : '/user/dashboard.php'));
                    exit;
                }
            } else { $errors[] = 'Invalid email or password.'; }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — <?= APP_NAME ?></title>
<link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>
<div class="auth-page">
  <div class="auth-card">
    <div class="auth-logo">
      <div class="logo-icon">🌿</div>
      <h1><?= APP_NAME ?></h1>
      <p>Your mental wellness companion</p>
    </div>
    <?php if (!empty($errors)): ?><div class="alert alert-danger"><span>⚠️</span><div><?php foreach($errors as $e): ?><div><?= sanitize($e) ?></div><?php endforeach; ?></div></div><?php endif; ?>
    <?php if(isset($_GET['msg'])&&$_GET['msg']==='registered'): ?><div class="alert alert-success"><span>✅</span> Account created! Please log in.</div><?php endif; ?>
    <form method="POST" novalidate>
      <?= csrfField() ?>
      <div class="form-group">
        <label class="form-label">Email Address</label>
        <input type="email" name="email" class="form-control" placeholder="you@example.com" value="<?= sanitize($email) ?>" required autocomplete="email">
      </div>
      <div class="form-group">
        <label class="form-label" style="display:flex;justify-content:space-between">Password</label>
        <div style="position:relative">
          <input type="password" name="password" id="pwInput" class="form-control" placeholder="Enter your password" required autocomplete="current-password" style="padding-right:44px">
          <button type="button" onclick="this.previousElementSibling.type=this.previousElementSibling.type==='password'?'text':'password'" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;font-size:16px;color:var(--text-muted)">👁️</button>
        </div>
      </div>
      <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top:8px">Sign In 🌿</button>
    </form>
    <div style="text-align:center;margin-top:24px;font-size:14px;color:var(--text-muted)">
      Don't have an account? <a href="<?= APP_URL ?>/register.php" style="font-weight:600;color:var(--sage)">Create one →</a>
    </div>
    <div style="margin-top:20px;padding-top:18px;border-top:1px solid var(--border);font-size:12px;text-align:center;color:var(--text-muted)">
  
    </div>
  </div>
</div>
</body>
</html>
