<?php
require_once __DIR__ . '/includes/config.php';
if (isLoggedIn()) { header('Location: '.APP_URL.'/user/dashboard.php'); exit; }
$errors=[]; $name=$email='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!verifyCsrfToken($_POST['csrf_token']??'')) { $errors[]='Invalid request.'; }
    else {
        $name=trim($_POST['name']??''); $email=trim($_POST['email']??'');
        $password=$_POST['password']??''; $confirm=$_POST['confirm_password']??'';
        if (strlen($name)<2) $errors[]='Name must be at least 2 characters.';
        if (!filter_var($email,FILTER_VALIDATE_EMAIL)) $errors[]='Please enter a valid email address.';
        if (strlen($password)<8) $errors[]='Password must be at least 8 characters.';
        if (!preg_match('/[A-Z]/',$password)) $errors[]='Password must include at least one uppercase letter.';
        if (!preg_match('/[0-9]/',$password)) $errors[]='Password must include at least one number.';
        if ($password!==$confirm) $errors[]='Passwords do not match.';
        if (empty($errors)) {
            $db=getDB();
            $chk=$db->prepare("SELECT id FROM users WHERE email=?"); $chk->execute([$email]);
            if ($chk->fetch()) { $errors[]='An account with this email already exists.'; }
            else {
                $hash=password_hash($password,PASSWORD_BCRYPT,['cost'=>12]);
                $db->prepare("INSERT INTO users (name,email,password,role) VALUES (?,?,?,'user')")->execute([$name,$email,$hash]);
                $newId=$db->lastInsertId();
                $db->prepare("INSERT INTO notifications (user_id,title,message,type) VALUES (?,'Welcome to MindWell! 🌿','Thank you for joining. Start by logging your mood today!','system')")->execute([$newId]);
                header('Location: '.APP_URL.'/index.php?msg=registered'); exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Register — <?= APP_NAME ?></title>
<link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>
<div class="auth-page">
  <div class="auth-card" style="max-width:500px">
    <div class="auth-logo">
      <div class="logo-icon">🌿</div>
      <h1><?= APP_NAME ?></h1>
      <p>Begin your wellness journey today</p>
    </div>
    <?php if(!empty($errors)): ?><div class="alert alert-danger"><span>⚠️</span><div><?php foreach($errors as $e): ?><div><?= sanitize($e) ?></div><?php endforeach; ?></div></div><?php endif; ?>
    <form method="POST" novalidate>
      <?= csrfField() ?>
      <div class="form-group">
        <label class="form-label">Full Name</label>
        <input type="text" name="name" class="form-control" placeholder="Your full name" value="<?= sanitize($name) ?>" required maxlength="100">
      </div>
      <div class="form-group">
        <label class="form-label">Email Address</label>
        <input type="email" name="email" class="form-control" placeholder="you@example.com" value="<?= sanitize($email) ?>" required>
      </div>
      <div class="grid-2">
        <div class="form-group">
          <label class="form-label">Password</label>
          <input type="password" name="password" class="form-control" placeholder="Min 8 chars" required oninput="checkStr(this.value)">
          <div style="height:4px;border-radius:2px;margin-top:6px;background:var(--border)"><div id="strFill" style="height:100%;border-radius:2px;width:0;transition:all .3s"></div></div>
        </div>
        <div class="form-group">
          <label class="form-label">Confirm Password</label>
          <input type="password" name="confirm_password" class="form-control" placeholder="Repeat password" required>
        </div>
      </div>
      <div style="font-size:12px;color:var(--text-muted);margin:-8px 0 16px;background:var(--bg-light);padding:10px 14px;border-radius:var(--r-sm)">Password: ≥8 chars, 1 uppercase, 1 number.</div>
      <button type="submit" class="btn btn-primary btn-block btn-lg">Create My Account 🌿</button>
    </form>
    <div style="text-align:center;margin-top:24px;font-size:14px;color:var(--text-muted)">
      Already have an account? <a href="<?= APP_URL ?>/index.php" style="font-weight:600;color:var(--sage)">Sign in →</a>
    </div>
  </div>
</div>
<script>
function checkStr(pw){
  let s=0;if(pw.length>=8)s++;if(/[A-Z]/.test(pw))s++;if(/[0-9]/.test(pw))s++;if(/[^A-Za-z0-9]/.test(pw))s++;
  const f=document.getElementById('strFill');
  f.style.width=(s*25)+'%';f.style.background=['','#ef4444','#f97316','#f59e0b','#22c55e'][s]||'#ef4444';
}
</script>
</body>
</html>
