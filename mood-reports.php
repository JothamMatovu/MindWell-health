<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();
$pageTitle = 'Mood Analytics';
$activeNav = 'moods';
$db = getDB();

// Overall mood distribution (all time)
$allDist = $db->query("SELECT mood, COUNT(*) as cnt FROM moods GROUP BY mood")->fetchAll(PDO::FETCH_KEY_PAIR);
$totalMoods = array_sum($allDist);

// Monthly trend
$monthlyTrend = $db->query("
  SELECT DATE_FORMAT(date,'%Y-%m') as month, mood, COUNT(*) as cnt
  FROM moods
  WHERE date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
  GROUP BY month, mood
  ORDER BY month
")->fetchAll();

// Daily trend (last 30 days)
$dailyTrend = $db->query("
  SELECT date, COUNT(*) as logs,
    AVG(CASE mood WHEN 'great' THEN 5 WHEN 'good' THEN 4 WHEN 'okay' THEN 3 WHEN 'bad' THEN 2 WHEN 'terrible' THEN 1 END) as avg_score
  FROM moods
  WHERE date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
  GROUP BY date ORDER BY date
")->fetchAll();

// Users with most mood logs
$topTrackers = $db->query("
  SELECT u.name, u.email, COUNT(m.id) as mood_count, MAX(m.date) as last_log
  FROM moods m JOIN users u ON u.id=m.user_id
  GROUP BY m.user_id ORDER BY mood_count DESC LIMIT 10
")->fetchAll();

// Users who haven't logged in 7 days
$inactive = $db->query("
  SELECT u.name, u.email, MAX(m.date) as last_mood
  FROM users u LEFT JOIN moods m ON m.user_id = u.id
  WHERE u.role='user' AND u.is_active=1
  GROUP BY u.id
  HAVING last_mood IS NULL OR last_mood < DATE_SUB(CURDATE(), INTERVAL 7 DAY)
  ORDER BY last_mood ASC LIMIT 10
")->fetchAll();

// Mood by category/weekday
$weekdayMoods = $db->query("
  SELECT DAYNAME(date) as day, AVG(CASE mood WHEN 'great' THEN 5 WHEN 'good' THEN 4 WHEN 'okay' THEN 3 WHEN 'bad' THEN 2 WHEN 'terrible' THEN 1 END) as avg_score, COUNT(*) as cnt
  FROM moods GROUP BY DAYOFWEEK(date), DAYNAME(date) ORDER BY DAYOFWEEK(date)
")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<!-- Summary Stats -->
<div class="grid-4 mb-5">
  <?php
  $moods = ['great'=>['😄','#22c55e'],'good'=>['🙂','#84cc16'],'okay'=>['😐','#f59e0b'],'bad'=>['😔','#f97316'],'terrible'=>['😢','#ef4444']];
  foreach ($moods as $m => [$emoji,$color]):
    $cnt = $allDist[$m] ?? 0;
    $pct = $totalMoods > 0 ? round($cnt/$totalMoods*100) : 0;
  ?>
  <div class="stat-card" style="--card-accent:<?= $color ?>">
    <div class="stat-icon" style="background:<?= $color ?>22;font-size:24px"><?= $emoji ?></div>
    <div class="stat-info">
      <div class="stat-value"><?= $cnt ?></div>
      <div class="stat-label"><?= ucfirst($m) ?> (<?= $pct ?>%)</div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<!-- Charts Row -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:24px" class="chart-row">
  <div class="card">
    <div class="card-header"><h3>🍩 Overall Mood Distribution</h3></div>
    <div class="card-body">
      <?php if ($totalMoods > 0): ?>
      <canvas id="overallChart" height="200"></canvas>
      <?php else: ?>
      <div class="empty-state"><div class="empty-icon">📊</div><p>No data yet</p></div>
      <?php endif; ?>
    </div>
  </div>
  <div class="card">
    <div class="card-header"><h3>📈 30-Day Avg Mood Score</h3></div>
    <div class="card-body">
      <?php if (!empty($dailyTrend)): ?>
      <canvas id="dailyChart" height="200"></canvas>
      <?php else: ?>
      <div class="empty-state"><div class="empty-icon">📈</div><p>No data yet</p></div>
      <?php endif; ?>
    </div>
  </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:24px" class="chart-row-2">
  <!-- Weekday pattern -->
  <div class="card">
    <div class="card-header"><h3>📅 Mood by Day of Week</h3></div>
    <div class="card-body">
      <?php if (!empty($weekdayMoods)): ?>
      <canvas id="weekdayChart" height="200"></canvas>
      <?php else: ?>
      <div class="empty-state"><div class="empty-icon">📅</div><p>No data yet</p></div>
      <?php endif; ?>
    </div>
  </div>
  <!-- Top trackers -->
  <div class="card">
    <div class="card-header"><h3>🏆 Most Active Trackers</h3></div>
    <div class="card-body" style="padding:0">
      <?php if (empty($topTrackers)): ?>
      <div class="empty-state" style="padding:30px"><div class="empty-icon">🏆</div><p>No data</p></div>
      <?php else: ?>
      <?php foreach ($topTrackers as $i => $t): ?>
      <div style="padding:12px 18px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:12px">
        <div style="font-size:18px;font-weight:700;color:var(--text-muted);width:24px"><?= $i+1 ?></div>
        <div style="flex:1;min-width:0">
          <div style="font-weight:600;font-size:14px"><?= sanitize($t['name']) ?></div>
          <div style="font-size:11px;color:var(--text-muted)"><?= sanitize($t['email']) ?></div>
        </div>
        <div style="text-align:right">
          <div style="font-weight:700;color:var(--sage)"><?= $t['mood_count'] ?> logs</div>
          <div style="font-size:10px;color:var(--text-muted)">Last: <?= $t['last_log'] ? date('M j', strtotime($t['last_log'])) : 'Never' ?></div>
        </div>
      </div>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Inactive users -->
<div class="card">
  <div class="card-header">
    <h3>⚠️ Users With No Recent Mood Log (7+ days)</h3>
    <span class="badge badge-warning"><?= count($inactive) ?> users</span>
  </div>
  <div class="card-body" style="padding:0">
    <?php if (empty($inactive)): ?>
    <div class="empty-state" style="padding:30px"><div class="empty-icon">✅</div><h4>All users are tracking!</h4></div>
    <?php else: ?>
    <div class="table-wrapper">
      <table class="data-table">
        <thead>
          <tr><th>Name</th><th>Email</th><th>Last Mood Log</th><th>Action</th></tr>
        </thead>
        <tbody>
          <?php foreach ($inactive as $u): ?>
          <tr>
            <td><strong><?= sanitize($u['name']) ?></strong></td>
            <td style="font-size:13px;color:var(--text-muted)"><?= sanitize($u['email']) ?></td>
            <td>
              <?php if ($u['last_mood']): ?>
              <span style="color:var(--warning)"><?= date('M j, Y', strtotime($u['last_mood'])) ?></span>
              <?php else: ?>
              <span style="color:var(--danger)">Never logged</span>
              <?php endif; ?>
            </td>
            <td>
              <a href="<?= APP_URL ?>/admin/messages.php" class="btn btn-secondary btn-sm">Send Reminder</a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>

<script>
<?php if ($totalMoods > 0): ?>
new Chart(document.getElementById('overallChart'), {
  type: 'doughnut',
  data: {
    labels: ['Great','Good','Okay','Bad','Terrible'],
    datasets: [{
      data: [<?= implode(',', [$allDist['great']??0, $allDist['good']??0, $allDist['okay']??0, $allDist['bad']??0, $allDist['terrible']??0]) ?>],
      backgroundColor: ['#22c55e','#84cc16','#f59e0b','#f97316','#ef4444'],
      borderWidth: 0,
      hoverOffset: 8,
    }]
  },
  options: { responsive:true, plugins:{ legend:{ position:'bottom', labels:{ padding:16 } } }, cutout:'65%' }
});
<?php endif; ?>

<?php if (!empty($dailyTrend)): ?>
new Chart(document.getElementById('dailyChart'), {
  type: 'line',
  data: {
    labels: <?= json_encode(array_map(fn($d) => date('M j', strtotime($d['date'])), $dailyTrend)) ?>,
    datasets: [{
      label: 'Avg Mood Score',
      data: <?= json_encode(array_map(fn($d) => round((float)$d['avg_score'],2), $dailyTrend)) ?>,
      borderColor: '#5a8f6a',
      backgroundColor: 'rgba(90,143,106,.1)',
      tension: 0.4,
      fill: true,
      pointRadius: 3,
    }]
  },
  options: {
    responsive:true,
    plugins:{ legend:{display:false} },
    scales:{
      y:{ min:1,max:5, ticks:{ callback:v=>(['','😢','😔','😐','🙂','😄'][Math.round(v)]||v) }, grid:{display:false} },
      x:{ grid:{display:false}, ticks:{maxRotation:45} }
    }
  }
});
<?php endif; ?>

<?php if (!empty($weekdayMoods)): ?>
new Chart(document.getElementById('weekdayChart'), {
  type: 'bar',
  data: {
    labels: <?= json_encode(array_column($weekdayMoods, 'day')) ?>,
    datasets: [{
      label: 'Avg Mood',
      data: <?= json_encode(array_map(fn($d) => round((float)$d['avg_score'],2), $weekdayMoods)) ?>,
      backgroundColor: 'rgba(74,134,184,.7)',
      borderRadius: 6,
      borderSkipped: false,
    }]
  },
  options: {
    responsive:true,
    plugins:{ legend:{display:false} },
    scales:{
      y:{ min:1,max:5, ticks:{ callback:v=>(['','😢','😔','😐','🙂','😄'][Math.round(v)]||v) }, grid:{display:false} },
      x:{ grid:{display:false} }
    }
  }
});
<?php endif; ?>
</script>

<style>
@media(max-width:900px){
  .chart-row,.chart-row-2{grid-template-columns:1fr !important}
  .grid-4{grid-template-columns:repeat(2,1fr) !important}
}
</style>
<?php include __DIR__ . '/../includes/footer.php'; ?>
