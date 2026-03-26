<?php
if (!defined('APP_NAME')) require_once __DIR__ . '/config.php';
$user = currentUser();
$dark = ($user['dark_mode'] ?? 0) ? 'dark' : 'light';
$flash = getFlash();
$db = getDB();
$notifs = [];
$notifCount = 0;
if ($user) {
    $s = $db->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 8");
    $s->execute([$user['id']]);
    $notifs = $s->fetchAll();
    $notifCount = array_reduce($notifs, fn($c,$n) => $c + (int)!$n['is_read'], 0);
}
$isAdmin = ($user['role'] ?? '') === 'admin';
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= $dark ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= sanitize($pageTitle ?? 'Dashboard') ?> — <?= APP_NAME ?></title>
<link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
var APP_URL = '<?= APP_URL ?>';
(function(){var t=localStorage.getItem('mw_theme')||'<?= $dark ?>';document.documentElement.setAttribute('data-theme',t);})();
</script>
</head>
<body>
<div class="layout">
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo">
    <div class="logo-icon">🌿</div>
    <div>
      <div class="logo-text"><?= APP_NAME ?></div>
      <span class="logo-sub">Mental Health</span>
    </div>
  </div>
  <nav class="sidebar-nav">
    <?php if ($isAdmin): ?>
    <div class="nav-section">
      <div class="nav-section-title">Overview</div>
      <a href="<?= APP_URL ?>/admin/dashboard.php" class="nav-item <?= ($activeNav??'')==='dashboard'?'active':'' ?>"><span class="nav-icon">📊</span> Dashboard</a>
    </div>
    <div class="nav-section">
      <div class="nav-section-title">Management</div>
      <a href="<?= APP_URL ?>/admin/users.php" class="nav-item <?= ($activeNav??'')==='users'?'active':'' ?>"><span class="nav-icon">👥</span> Users</a>
      <a href="<?= APP_URL ?>/admin/content.php" class="nav-item <?= ($activeNav??'')==='content'?'active':'' ?>"><span class="nav-icon">📚</span> Content</a>
      <a href="<?= APP_URL ?>/admin/messages.php" class="nav-item <?= ($activeNav??'')==='messages'?'active':'' ?>">
        <span class="nav-icon">💬</span> Messages
        <?php $mUnread=(int)$db->query("SELECT COUNT(*) FROM messages WHERE status='open'")->fetchColumn(); if($mUnread>0): ?><span class="nav-badge"><?= $mUnread ?></span><?php endif; ?>
      </a>
      <a href="<?= APP_URL ?>/admin/mood-reports.php" class="nav-item <?= ($activeNav??'')==='moods'?'active':'' ?>"><span class="nav-icon">📈</span> Mood Analytics</a>
    </div>
    <?php else: ?>
    <div class="nav-section">
      <div class="nav-section-title">My Space</div>
      <a href="<?= APP_URL ?>/user/dashboard.php" class="nav-item <?= ($activeNav??'')==='dashboard'?'active':'' ?>"><span class="nav-icon">🏠</span> Dashboard</a>
      <a href="<?= APP_URL ?>/user/mood.php" class="nav-item <?= ($activeNav??'')==='mood'?'active':'' ?>"><span class="nav-icon">💚</span> Mood Tracker</a>
      <a href="<?= APP_URL ?>/user/journal.php" class="nav-item <?= ($activeNav??'')==='journal'?'active':'' ?>"><span class="nav-icon">📓</span> Journal</a>
    </div>
    <div class="nav-section">
      <div class="nav-section-title">Resources</div>
      <a href="<?= APP_URL ?>/user/articles.php" class="nav-item <?= ($activeNav??'')==='articles'?'active':'' ?>"><span class="nav-icon">📰</span> Articles</a>
      <a href="<?= APP_URL ?>/user/videos.php" class="nav-item <?= ($activeNav??'')==='videos'?'active':'' ?>"><span class="nav-icon">🎥</span> Videos</a>
      <a href="<?= APP_URL ?>/user/gallery.php" class="nav-item <?= ($activeNav??'')==='gallery'?'active':'' ?>"><span class="nav-icon">🖼️</span> Gallery</a>
      <a href="<?= APP_URL ?>/user/tools.php" class="nav-item <?= ($activeNav??'')==='tools'?'active':'' ?>"><span class="nav-icon">🛠️</span> Self-Help Tools</a>
    </div>
    <div class="nav-section">
      <div class="nav-section-title">Support</div>
      <a href="<?= APP_URL ?>/user/messages.php" class="nav-item <?= ($activeNav??'')==='messages'?'active':'' ?>"><span class="nav-icon">✉️</span> Messages</a>
    </div>
    <?php endif; ?>
    <div class="nav-section">
      <div class="nav-section-title">Account</div>
      <a href="<?= APP_URL ?>/user/profile.php" class="nav-item <?= ($activeNav??'')==='profile'?'active':'' ?>"><span class="nav-icon">⚙️</span> Profile</a>
      <a href="<?= APP_URL ?>/logout.php" class="nav-item" style="color:rgba(239,68,68,.75)"><span class="nav-icon" style="background:rgba(239,68,68,.12)">🚪</span> Logout</a>
    </div>
  </nav>
  <div class="sidebar-user">
    <div class="avatar">
      <?php if(!empty($user['avatar'])): ?><img src="<?= UPLOAD_URL.sanitize($user['avatar']) ?>" alt="avatar" style="width:100%;height:100%;object-fit:cover"><?php else: ?><?= strtoupper(substr($user['name']??'U',0,1)) ?><?php endif; ?>
    </div>
    <div class="user-info">
      <div class="user-name"><?= sanitize($user['name']??'') ?></div>
      <div class="user-role"><?= sanitize($user['role']??'') ?></div>
    </div>
  </div>
</aside>
<div class="main-content">
  <header class="topbar">
    <div class="topbar-left">
      <button class="menu-toggle" id="menuToggle" aria-label="Menu"><span></span><span></span><span></span></button>
      <div>
        <div class="topbar-title"><?= sanitize($pageTitle??'Dashboard') ?></div>
        <div class="topbar-subtitle"><?= date('l, F j, Y') ?></div>
      </div>
    </div>
    <div class="topbar-right">
      <button class="dark-toggle" id="darkToggle" title="Toggle dark mode" aria-label="Dark mode"></button>
      <div style="position:relative">
        <button class="btn-icon" id="notifBtn" aria-label="Notifications">🔔<?php if($notifCount>0): ?><span class="notif-dot"></span><?php endif; ?></button>
        <div class="notif-panel" id="notifPanel">
          <div style="padding:14px 18px;border-bottom:1px solid var(--border);font-weight:700;font-size:14px;display:flex;justify-content:space-between;align-items:center">
            Notifications <?php if($notifCount>0): ?><span class="badge badge-danger"><?= $notifCount ?></span><?php endif; ?>
          </div>
          <?php if(empty($notifs)): ?>
          <div class="empty-state" style="padding:30px 20px"><div class="empty-icon">🔔</div><p>No notifications yet</p></div>
          <?php else: ?>
          <?php foreach($notifs as $n): ?>
          <div class="notif-item <?= $n['is_read']?'':'unread' ?>">
            <div class="notif-icon"><?= $n['type']==='message'?'✉️':($n['type']==='reminder'?'⏰':'💡') ?></div>
            <div class="notif-text">
              <div class="notif-title"><?= sanitize($n['title']) ?></div>
              <div class="notif-msg"><?= sanitize(substr($n['message'],0,60)) ?>...</div>
              <div class="notif-time"><?= timeAgo($n['created_at']) ?></div>
            </div>
          </div>
          <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
      <?php if(!$isAdmin): ?><button class="btn btn-danger btn-sm" onclick="triggerEmergency()" title="Emergency Help">🆘</button><?php endif; ?>
    </div>
  </header>
  <?php if($flash): ?>
  <div id="flash" style="padding:0 28px;margin-top:12px">
    <div class="alert alert-<?= sanitize($flash['type']) ?>"><?= sanitize($flash['msg']) ?></div>
  </div>
  <?php endif; ?>
  <div class="page-content">
