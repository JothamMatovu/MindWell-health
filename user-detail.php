<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();
$db = getDB();

$uid = (int)($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT * FROM users WHERE id=? AND role='user'");
$stmt->execute([$uid]);
$user = $stmt->fetch();

if (!$user) {
    setFlash('danger', 'User not found.');
    header('Location: ' . APP_URL . '/admin/users.php');
    exit;
}

$pageTitle = 'User: ' . $user['name'];
$activeNav = 'users';

// User stats
$s = $db->prepare("SELECT COUNT(*) FROM moods WHERE user_id=?"); $s->execute([$uid]); $moodCount = (int)$s->fetchColumn();
$s = $db->prepare("SELECT COUNT(*) FROM journals WHERE user_id=?"); $s->execute([$uid]); $jCount = (int)$s->fetchColumn();
$s = $db->prepare("SELECT COUNT(*) FROM messages WHERE user_id=?"); $s->execute([$uid]); $msgCount = (int)$s->fetchColumn();

// Recent moods
$recentMoods = $db->prepare("SELECT * FROM moods WHERE user_id=? ORDER BY date DESC LIMIT 7");
$recentMoods->execute([$uid]);
$recentMoods = $recentMoods->fetchAll();

// Mood distribution
$moodDist = $db->prepare("SELECT mood, COUNT(*) as cnt FROM moods WHERE user_id=? GROUP BY mood");
$moodDist->execute([$uid]);
$moodDist = $moodDist->fetchAll(PDO::FETCH_KEY_PAIR);
$totalM = array_sum($moodDist);

// Messages
$messages = $db->prepare("SELECT * FROM messages WHERE user_id=? ORDER BY created_at DESC LIMIT 5");
$messages->execute([$uid]);
$messages = $messages->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div style="margin-bottom:16px">
  <a href="<?= APP_URL ?>/admin/users.php" style="font-size:13px;color:var(--text-muted)">← Back to Users</a>
</div>

<div style="display:grid;grid-template-columns:280px 1fr;gap:20px;align-items:start" class="detail-grid">

<!-- Left column -->
<div>
  <div class="card mb-4" style="text-align:center">
    <div class="card-body">
      <div style="width:80px;height:80px;border-radius:50%;margin:0 auto 14px;background:linear-gradient(135deg,var(--sage),var(--sky));display:flex;align-items:center;justify-content:center;font-size:28px;font-weight:700;color:#fff">
        <?= strtoupper(substr($user['name'],0,1)) ?>
      </div>
      <h3 style="font-size:18px;margin-bottom:4px"><?= sanitize($user['name']) ?></h3>
      <div style="font-size:12px;color:var(--text-muted)"><?= sanitize($user['email']) ?></div>
      <div style="margin-top:10px">
        <span class="badge badge-<?= $user['is_active'] ? 'success' : 'danger' ?>"><?= $user['is_active'] ? 'Active' : 'Suspended' ?></span>
      </div>
      <?php if ($user['bio']): ?>
      <p style="font-size:13px;color:var(--text-muted);margin-top:12px;font-style:italic">"<?= sanitize($user['bio']) ?>"</p>
      <?php endif; ?>
      <div style="margin-top:14px;padding-top:14px;border-top:1px solid var(--border);font-size:12px;color:var(--text-muted)">
        <div>Joined: <?= date('M j, Y', strtotime($user['created_at'])) ?></div>
        <div>Last login: <?= $user['last_login'] ? timeAgo($user['last_login']) : 'Never' ?></div>
      </div>
    </div>
  </div>

  <!-- Stats -->
  <div class="card mb-4">
    <div class="card-body" style="display:flex;flex-direction:column;gap:12px">
      <?php
      foreach ([['💚','Mood Entries',$moodCount],['📓','Journal Entries',$jCount],['✉️','Messages Sent',$msgCount]] as [$icon,$label,$val]):
      ?>
      <div style="display:flex;justify-content:space-between;padding:10px;background:var(--bg-light);border-radius:var(--r-sm)">
        <span><?= $icon ?> <?= $label ?></span>
        <strong><?= $val ?></strong>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <?php if ($user['emergency_contact']): ?>
  <div class="card" style="border-left:4px solid var(--danger)">
    <div class="card-body">
      <div style="font-weight:600;margin-bottom:6px">🆘 Emergency Contact</div>
      <div style="font-size:13px"><?= sanitize($user['emergency_contact']) ?></div>
      <?php if ($user['emergency_phone']): ?>
      <div style="font-size:13px;color:var(--text-muted)"><?= sanitize($user['emergency_phone']) ?></div>
      <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>
</div>

<!-- Right column -->
<div>
  <!-- Mood Overview -->
  <div class="card mb-4">
    <div class="card-header"><h3>💚 Mood Overview</h3></div>
    <div class="card-body">
      <?php if ($totalM === 0): ?>
      <div class="empty-state"><div class="empty-icon">💚</div><p>No mood data</p></div>
      <?php else: ?>
      <div style="display:grid;grid-template-columns:200px 1fr;gap:24px;align-items:center" class="mood-overview">
        <canvas id="moodPie" width="200" height="200"></canvas>
        <div>
          <?php foreach (['great','good','okay','bad','terrible'] as $m):
            $cnt = $moodDist[$m] ?? 0;
            $pct = $totalM > 0 ? round($cnt/$totalM*100) : 0;
          ?>
          <div style="margin-bottom:10px">
            <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:3px">
              <span><?= moodEmoji($m) ?> <?= ucfirst($m) ?></span>
              <span style="font-weight:600"><?= $cnt ?> (<?= $pct ?>%)</span>
            </div>
            <div class="progress"><div class="progress-fill" style="width:<?= $pct ?>%;background:<?= moodColor($m) ?>"></div></div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <div style="margin-top:20px">
        <div style="font-weight:600;margin-bottom:10px;font-size:14px">Recent Entries</div>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
          <?php foreach ($recentMoods as $mood): ?>
          <div style="text-align:center;padding:10px;background:var(--bg-light);border-radius:var(--r-sm);min-width:60px">
            <div style="font-size:22px"><?= moodEmoji($mood['mood']) ?></div>
            <div style="font-size:10px;color:var(--text-muted);margin-top:4px"><?= date('M j', strtotime($mood['date'])) ?></div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Recent Messages -->
  <div class="card mb-4">
    <div class="card-header">
      <h3>✉️ Messages</h3>
      <a href="<?= APP_URL ?>/admin/messages.php" class="btn btn-secondary btn-sm">View All</a>
    </div>
    <div class="card-body" style="padding:0">
      <?php if (empty($messages)): ?>
      <div class="empty-state" style="padding:20px"><div class="empty-icon">✉️</div><p>No messages</p></div>
      <?php else: ?>
      <?php foreach ($messages as $m): ?>
      <div style="padding:12px 18px;border-bottom:1px solid var(--border)">
        <div style="display:flex;justify-content:space-between;margin-bottom:4px">
          <div style="font-weight:600;font-size:13px"><?= sanitize($m['subject']) ?></div>
          <span class="badge badge-<?= $m['status']==='open'?'warning':($m['status']==='replied'?'success':'muted') ?>"><?= ucfirst($m['status']) ?></span>
        </div>
        <div style="font-size:12px;color:var(--text-muted)"><?= sanitize(substr($m['message'],0,80)) ?>...</div>
        <div style="font-size:10px;color:var(--text-muted);margin-top:4px"><?= timeAgo($m['created_at']) ?></div>
      </div>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

  <!-- Admin actions -->
  <div class="card">
    <div class="card-header"><h3>⚙️ Admin Actions</h3></div>
    <div class="card-body" style="display:flex;gap:10px;flex-wrap:wrap">
      <form method="POST" action="<?= APP_URL ?>/admin/users.php">
        <?= csrfField() ?>
        <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
        <input type="hidden" name="action" value="<?= $user['is_active'] ? 'suspend' : 'activate' ?>">
        <button type="submit" class="btn <?= $user['is_active'] ? '' : 'btn-primary' ?>"
                style="<?= $user['is_active'] ? 'background:var(--warning);color:#fff' : '' ?>"
                data-confirm="<?= $user['is_active'] ? 'Suspend this user?' : 'Reactivate this user?' ?>">
          <?= $user['is_active'] ? '⏸ Suspend User' : '▶ Reactivate User' ?>
        </button>
      </form>
      <form method="POST" action="<?= APP_URL ?>/admin/users.php">
        <?= csrfField() ?>
        <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
        <input type="hidden" name="action" value="delete">
        <button type="submit" class="btn btn-danger" data-confirm="Permanently delete this user and all their data? This CANNOT be undone.">🗑️ Delete User</button>
      </form>
    </div>
  </div>
</div>
</div>

<?php if ($totalM > 0): ?>
<script>
new Chart(document.getElementById('moodPie'), {
  type: 'doughnut',
  data: {
    labels: ['Great','Good','Okay','Bad','Terrible'],
    datasets: [{
      data: [<?= implode(',', [$moodDist['great']??0,$moodDist['good']??0,$moodDist['okay']??0,$moodDist['bad']??0,$moodDist['terrible']??0]) ?>],
      backgroundColor: ['#22c55e','#84cc16','#f59e0b','#f97316','#ef4444'],
      borderWidth: 0,
    }]
  },
  options: { responsive:false, plugins:{ legend:{display:false} }, cutout:'60%' }
});
</script>
<?php endif; ?>

<style>
@media(max-width:900px){
  .detail-grid{grid-template-columns:1fr !important}
  .mood-overview{grid-template-columns:1fr !important}
}
</style>
<?php include __DIR__ . '/../includes/footer.php'; ?>
