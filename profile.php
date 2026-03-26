<?php
require_once __DIR__ . '/../includes/config.php';
requireLogin();
$user = currentUser();
$db   = getDB();
$uid  = $user['id'];
$pageTitle = 'My Profile';
$activeNav = 'profile';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    if (verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $name      = trim($_POST['name'] ?? '');
        $bio       = trim($_POST['bio'] ?? '');
        $emContact = trim($_POST['emergency_contact'] ?? '');
        $emPhone   = trim($_POST['emergency_phone'] ?? '');
        $darkMode  = isset($_POST['dark_mode']) ? 1 : 0;

        $errors = [];
        if (strlen($name) < 2) $errors[] = 'Name must be at least 2 characters.';

        // Avatar upload
        $avatarPath = $user['avatar'];
        if (!empty($_FILES['avatar']['name'])) {
            $uploaded = uploadFile($_FILES['avatar'], 'avatars');
            if ($uploaded) {
                $avatarPath = $uploaded;
            } else {
                $errors[] = 'Avatar upload failed. Use JPG/PNG/GIF under 10MB.';
            }
        }

        if (empty($errors)) {
            $db->prepare("UPDATE users SET name=?,bio=?,emergency_contact=?,emergency_phone=?,dark_mode=?,avatar=?,updated_at=NOW() WHERE id=?")
               ->execute([$name, $bio, $emContact, $emPhone, $darkMode, $avatarPath, $uid]);
            $_SESSION['user_name'] = $name;
            setFlash('success', 'Profile updated successfully!');
            header('Location: ' . APP_URL . '/user/profile.php');
            exit;
        }
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    if (verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        $errors  = [];

        if (!password_verify($current, $user['password'])) $errors[] = 'Current password is incorrect.';
        if (strlen($new) < 8) $errors[] = 'New password must be at least 8 characters.';
        if (!preg_match('/[A-Z]/', $new)) $errors[] = 'Password must include an uppercase letter.';
        if (!preg_match('/[0-9]/', $new)) $errors[] = 'Password must include a number.';
        if ($new !== $confirm) $errors[] = 'Passwords do not match.';

        if (empty($errors)) {
            $hash = password_hash($new, PASSWORD_BCRYPT, ['cost' => 12]);
            $db->prepare("UPDATE users SET password=? WHERE id=?")->execute([$hash, $uid]);
            setFlash('success', 'Password changed successfully!');
            header('Location: ' . APP_URL . '/user/profile.php');
            exit;
        } else {
            setFlash('danger', implode(' ', $errors));
        }
    }
}

// Refresh user data
$stmt = $db->prepare("SELECT * FROM users WHERE id=?");
$stmt->execute([$uid]);
$user = $stmt->fetch();

// Stats
$moodCount   = (int)$db->prepare("SELECT COUNT(*) FROM moods WHERE user_id=?")->execute([$uid]) ? 0 : 0;
$s = $db->prepare("SELECT COUNT(*) FROM moods WHERE user_id=?"); $s->execute([$uid]); $moodCount = (int)$s->fetchColumn();
$s = $db->prepare("SELECT COUNT(*) FROM journals WHERE user_id=?"); $s->execute([$uid]); $journalCount = (int)$s->fetchColumn();
$s = $db->prepare("SELECT COUNT(*) FROM messages WHERE user_id=?"); $s->execute([$uid]); $msgCount = (int)$s->fetchColumn();

// Streak
$streak = 0;
$d = new DateTime();
while (true) {
    $s2 = $db->prepare("SELECT id FROM moods WHERE user_id=? AND date=?");
    $s2->execute([$uid, $d->format('Y-m-d')]);
    if (!$s2->fetch()) break;
    $streak++;
    $d->modify('-1 day');
}

include __DIR__ . '/../includes/header.php';

$profileErrors = $errors ?? [];
?>

<div class="grid-2" style="gap:24px;grid-template-columns:300px 1fr" class="profile-grid">

<!-- Left: Avatar & Stats -->
<div>
  <div class="card mb-4" style="text-align:center">
    <div class="card-body">
      <div style="width:90px;height:90px;border-radius:50%;margin:0 auto 16px;overflow:hidden;background:linear-gradient(135deg,var(--sage),var(--sky));display:flex;align-items:center;justify-content:center;font-size:32px;font-weight:700;color:#fff;box-shadow:var(--shadow-md)">
        <?php if (!empty($user['avatar'])): ?>
          <img src="<?= UPLOAD_URL . sanitize($user['avatar']) ?>" alt="avatar" style="width:100%;height:100%;object-fit:cover">
        <?php else: ?>
          <?= strtoupper(substr($user['name'], 0, 1)) ?>
        <?php endif; ?>
      </div>
      <h3 style="font-size:20px;margin-bottom:4px"><?= sanitize($user['name']) ?></h3>
      <div style="font-size:12px;color:var(--text-muted);margin-bottom:4px"><?= sanitize($user['email']) ?></div>
      <span class="badge badge-success"><?= ucfirst($user['role']) ?></span>
      <?php if ($user['bio']): ?>
      <p style="font-size:13px;color:var(--text-muted);margin-top:14px;font-style:italic">"<?= sanitize($user['bio']) ?>"</p>
      <?php endif; ?>
      <div style="margin-top:16px;padding-top:16px;border-top:1px solid var(--border)">
        <div style="font-size:11px;color:var(--text-muted)">Member since</div>
        <div style="font-size:14px;font-weight:600"><?= date('F Y', strtotime($user['created_at'])) ?></div>
      </div>
    </div>
  </div>

  <!-- Stats -->
  <div class="card">
    <div class="card-header"><h3>📊 My Stats</h3></div>
    <div class="card-body" style="display:flex;flex-direction:column;gap:14px">
      <?php
      $stats = [
        ['🔥', 'Day Streak',      $streak,       'var(--peach)'],
        ['💚', 'Mood Logs',       $moodCount,    'var(--sage)'],
        ['📓', 'Journal Entries', $journalCount, 'var(--sky)'],
        ['✉️', 'Messages Sent',   $msgCount,     'var(--lavender)'],
      ];
      foreach ($stats as [$icon, $label, $val, $color]): ?>
      <div style="display:flex;align-items:center;justify-content:space-between;padding:10px;background:var(--bg-light);border-radius:var(--r-sm)">
        <div style="display:flex;align-items:center;gap:10px">
          <span style="font-size:20px"><?= $icon ?></span>
          <span style="font-size:14px;color:var(--text-muted)"><?= $label ?></span>
        </div>
        <span style="font-size:18px;font-weight:700;color:<?= $color ?>"><?= $val ?></span>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- Right: Edit Forms -->
<div>
  <!-- Profile Form -->
  <div class="card mb-4">
    <div class="card-header"><h3>✏️ Edit Profile</h3></div>
    <div class="card-body">
      <?php if (!empty($profileErrors)): ?>
      <div class="alert alert-danger">
        <?php foreach ($profileErrors as $e): ?><div><?= sanitize($e) ?></div><?php endforeach; ?>
      </div>
      <?php endif; ?>
      <form method="POST" enctype="multipart/form-data">
        <?= csrfField() ?>
        <div class="grid-2">
          <div class="form-group">
            <label class="form-label">Full Name *</label>
            <input type="text" name="name" class="form-control" value="<?= sanitize($user['name']) ?>" required maxlength="100">
          </div>
          <div class="form-group">
            <label class="form-label">Profile Picture</label>
            <input type="file" name="avatar" class="form-control" accept="image/*" onchange="previewImage(this,'avatarPreview')">
            <img id="avatarPreview" src="" style="display:none;width:50px;height:50px;border-radius:50%;margin-top:8px;object-fit:cover">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Short Bio</label>
          <textarea name="bio" class="form-control auto-resize" rows="2" placeholder="A short description about yourself..." maxlength="500"><?= sanitize($user['bio'] ?? '') ?></textarea>
        </div>
        <div class="grid-2">
          <div class="form-group">
            <label class="form-label">Emergency Contact Name</label>
            <input type="text" name="emergency_contact" class="form-control" value="<?= sanitize($user['emergency_contact'] ?? '') ?>" placeholder="Contact person name" maxlength="100">
          </div>
          <div class="form-group">
            <label class="form-label">Emergency Phone</label>
            <input type="tel" name="emergency_phone" class="form-control" value="<?= sanitize($user['emergency_phone'] ?? '') ?>" placeholder="+1 555 000 0000" maxlength="30">
          </div>
        </div>
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:20px">
          <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:14px">
            <input type="checkbox" name="dark_mode" style="width:16px;height:16px" <?= $user['dark_mode'] ? 'checked' : '' ?>>
            🌙 Enable dark mode by default
          </label>
        </div>
        <button type="submit" name="update_profile" class="btn btn-primary">Save Changes</button>
      </form>
    </div>
  </div>

  <!-- Change Password -->
  <div class="card">
    <div class="card-header"><h3>🔒 Change Password</h3></div>
    <div class="card-body">
      <form method="POST">
        <?= csrfField() ?>
        <div class="form-group">
          <label class="form-label">Current Password</label>
          <input type="password" name="current_password" class="form-control" required placeholder="Your current password">
        </div>
        <div class="grid-2">
          <div class="form-group">
            <label class="form-label">New Password</label>
            <input type="password" name="new_password" class="form-control" required placeholder="Min 8 chars, 1 uppercase, 1 number">
          </div>
          <div class="form-group">
            <label class="form-label">Confirm New Password</label>
            <input type="password" name="confirm_password" class="form-control" required placeholder="Repeat new password">
          </div>
        </div>
        <button type="submit" name="change_password" class="btn btn-primary">Change Password 🔒</button>
      </form>
    </div>
  </div>
</div>
</div>

<style>@media(max-width:900px){.profile-grid{grid-template-columns:1fr !important}}</style>
<?php include __DIR__ . '/../includes/footer.php'; ?>
