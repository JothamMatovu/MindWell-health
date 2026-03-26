<?php
require_once __DIR__ . '/../includes/config.php';
requireLogin();
$user=currentUser(); $db=getDB(); $uid=$user['id'];
$pageTitle='Mood Tracker'; $activeNav='mood';

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['mood'])) {
    if (verifyCsrfToken($_POST['csrf_token']??'')) {
        $mv=$_POST['mood']; $note=trim($_POST['note']??''); $md=$_POST['mood_date']??date('Y-m-d');
        if (in_array($mv,['great','good','okay','bad','terrible']) && strtotime($md)<=time()) {
            $db->prepare("INSERT INTO moods (user_id,mood,note,date) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE mood=VALUES(mood),note=VALUES(note)")->execute([$uid,$mv,$note?:null,$md]);
            setFlash('success','Mood saved! '.moodEmoji($mv)); header('Location: '.APP_URL.'/user/mood.php'); exit;
        }
    }
}
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['delete_id'])) {
    if (verifyCsrfToken($_POST['csrf_token']??'')) {
        $db->prepare("DELETE FROM moods WHERE id=? AND user_id=?")->execute([$_POST['delete_id'],$uid]);
        setFlash('success','Entry deleted.'); header('Location: '.APP_URL.'/user/mood.php'); exit;
    }
}

$page=max(1,(int)($_GET['page']??1)); $perPage=14; $offset=($page-1)*$perPage;
$ts=$db->prepare("SELECT COUNT(*) FROM moods WHERE user_id=?"); $ts->execute([$uid]); $total=(int)$ts->fetchColumn();
$totalPages=max(1,ceil($total/$perPage));
$stmt=$db->prepare("SELECT * FROM moods WHERE user_id=? ORDER BY date DESC LIMIT $perPage OFFSET $offset");
$stmt->execute([$uid]); $moods=$stmt->fetchAll();

$tm=$db->prepare("SELECT * FROM moods WHERE user_id=? AND date=CURDATE()"); $tm->execute([$uid]); $todayMood=$tm->fetch();

$s30=$db->prepare("SELECT mood,COUNT(*) as cnt FROM moods WHERE user_id=? AND date>=DATE_SUB(CURDATE(),INTERVAL 30 DAY) GROUP BY mood");
$s30->execute([$uid]); $stats30=$s30->fetchAll(PDO::FETCH_KEY_PAIR);

$chartStmt=$db->prepare("SELECT date,mood FROM moods WHERE user_id=? AND date>=DATE_SUB(CURDATE(),INTERVAL 30 DAY) ORDER BY date");
$chartStmt->execute([$uid]); $chartData=$chartStmt->fetchAll();

$suggestions=['great'=>['Keep journaling your positive experiences!','Share your energy with someone.','A great day to set new goals.'],'good'=>['Nice! Maintain your routine today.','Consider a short walk outside.','A gratitude list can reinforce this.'],'okay'=>['Try 5 minutes of deep breathing.','Reach out to a friend today.','A short walk can shift your mood.'],'bad'=>['Be gentle with yourself today.','Try the breathing exercise in Self-Help Tools.','Writing in your journal can help.'],'terrible'=>['You are not alone. Contact our support team.','Please reach out to someone you trust.','Use the Emergency button if you need immediate help.']];
include __DIR__.'/../includes/header.php';
?>
<div style="display:grid;grid-template-columns:1fr 300px;gap:20px" class="mood-layout">
<div>
  <div class="card mb-4">
    <div class="card-header"><h3>💚 Log Your Mood</h3><?php if($todayMood): ?><span class="badge badge-success">Today logged <?php echo moodEmoji($todayMood['mood']); ?></span><?php endif; ?></div>
    <div class="card-body">
      <form method="POST">
        <?php echo csrfField(); ?>
        <div class="mood-picker mb-4">
          <?php foreach(['great'=>'😄','good'=>'🙂','okay'=>'😐','bad'=>'😔','terrible'=>'😢'] as $val=>$emoji): ?>
          <input type="radio" name="mood" id="m_<?php echo $val; ?>" value="<?php echo $val; ?>" class="mood-option" <?php echo($todayMood&&$todayMood['mood']===$val?'checked':''); ?>>
          <label for="m_<?php echo $val; ?>" class="mood-label"><span class="emoji"><?php echo $emoji; ?></span><span class="label"><?php echo ucfirst($val); ?></span></label>
          <?php endforeach; ?>
        </div>
        <div class="grid-2">
          <div class="form-group"><label class="form-label">Date</label><input type="date" name="mood_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" max="<?php echo date('Y-m-d'); ?>"></div>
          <div class="form-group"><label class="form-label">Note (optional)</label><input type="text" name="note" class="form-control" placeholder="How are you feeling?" value="<?php echo $todayMood?sanitize($todayMood['note']??''):''; ?>" maxlength="255"></div>
        </div>
        <button type="submit" class="btn btn-primary">Save Entry 💚</button>
      </form>
    </div>
  </div>

  <?php if(!empty($chartData)): ?>
  <div class="card mb-4">
    <div class="card-header"><h3>📈 30-Day Mood Trend</h3></div>
    <div class="card-body"><canvas id="moodTrend" height="100"></canvas></div>
  </div>
  <?php endif; ?>

  <div class="card">
    <div class="card-header"><h3>📅 Mood History</h3><span class="badge badge-info"><?php echo $total; ?> entries</span></div>
    <div class="card-body" style="padding:0">
      <?php if(empty($moods)): ?><div class="empty-state"><div class="empty-icon">💚</div><h4>No entries yet</h4><p>Start tracking your mood daily!</p></div>
      <?php else: ?>
      <div class="table-wrapper">
        <table class="data-table">
          <thead><tr><th>Date</th><th>Mood</th><th>Note</th><th>Action</th></tr></thead>
          <tbody>
            <?php foreach($moods as $m): ?>
            <tr>
              <td><strong><?php echo date('M j, Y',strtotime($m['date'])); ?></strong><?php if($m['date']===date('Y-m-d')): ?><span class="badge badge-success" style="margin-left:6px">Today</span><?php endif; ?></td>
              <td><span style="font-size:20px"><?php echo moodEmoji($m['mood']); ?></span><span style="color:<?php echo moodColor($m['mood']); ?>;font-weight:600;margin-left:6px"><?php echo ucfirst($m['mood']); ?></span></td>
              <td style="color:var(--text-muted);font-size:13px"><?php echo $m['note']?sanitize($m['note']):'—'; ?></td>
              <td><form method="POST" style="display:inline"><?php echo csrfField(); ?><input type="hidden" name="delete_id" value="<?php echo $m['id']; ?>"><button type="submit" class="btn btn-danger btn-sm" data-confirm="Delete this entry?">🗑️</button></form></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php if($totalPages>1): ?><div style="padding:16px;display:flex;gap:6px;justify-content:center"><?php for($p=1;$p<=$totalPages;$p++): ?><a href="?page=<?php echo $p; ?>" class="btn <?php echo $p===$page?'btn-primary':'btn-secondary'; ?> btn-sm"><?php echo $p; ?></a><?php endfor; ?></div><?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<div>
  <?php if($todayMood&&isset($suggestions[$todayMood['mood']])): ?>
  <div class="card mb-4" style="border-left:4px solid <?php echo moodColor($todayMood['mood']); ?>">
    <div class="card-body">
      <div style="font-size:13px;font-weight:700;margin-bottom:10px"><?php echo moodEmoji($todayMood['mood']); ?> Based on your mood:</div>
      <?php foreach($suggestions[$todayMood['mood']] as $s): ?><div style="font-size:13px;color:var(--text-muted);padding:8px 0;border-bottom:1px solid var(--border)">💡 <?php echo sanitize($s); ?></div><?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <div class="card mb-4">
    <div class="card-header"><h3>📊 30-Day Stats</h3></div>
    <div class="card-body">
      <?php $t30=array_sum($stats30); foreach(['great','good','okay','bad','terrible'] as $m): $cnt=$stats30[$m]??0; $pct=$t30>0?round($cnt/$t30*100):0; ?>
      <div style="margin-bottom:12px">
        <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:4px"><span><?php echo moodEmoji($m).' '.ucfirst($m); ?></span><span style="font-weight:600"><?php echo "$cnt ($pct%)"; ?></span></div>
        <div class="progress"><div class="progress-fill" style="width:<?php echo $pct; ?>%;background:<?php echo moodColor($m); ?>"></div></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="card">
    <div class="card-body" style="display:flex;flex-direction:column;gap:10px">
      <a href="<?php echo APP_URL; ?>/user/tools.php" class="btn btn-secondary btn-block">🛠️ Breathing Exercise</a>
      <a href="<?php echo APP_URL; ?>/user/journal.php" class="btn btn-secondary btn-block">📓 Write in Journal</a>
    </div>
  </div>
</div>
</div>

<?php if(!empty($chartData)): ?>
<script>
const cd=<?php echo json_encode($chartData); ?>;
const mn={great:5,good:4,okay:3,bad:2,terrible:1};
const mc={great:'#22c55e',good:'#84cc16',okay:'#f59e0b',bad:'#f97316',terrible:'#ef4444'};
new Chart(document.getElementById('moodTrend'),{type:'line',data:{labels:cd.map(d=>new Date(d.date).toLocaleDateString('en',{month:'short',day:'numeric'})),datasets:[{data:cd.map(d=>mn[d.mood]||3),borderColor:'#5a8f6a',backgroundColor:'rgba(90,143,106,.1)',pointBackgroundColor:cd.map(d=>mc[d.mood]||'#94a3b8'),pointRadius:5,tension:.4,fill:true}]},options:{responsive:true,plugins:{legend:{display:false},tooltip:{callbacks:{label:c=>['','Terrible','Bad','Okay','Good','Great'][c.raw]||''}}},scales:{y:{min:0,max:6,ticks:{stepSize:1,callback:v=>['','😢','😔','😐','🙂','😄',''][v]||''},grid:{display:false}},x:{grid:{display:false},ticks:{maxRotation:45}}}}});
</script>
<?php endif; ?>
<style>@media(max-width:900px){.mood-layout{grid-template-columns:1fr !important}}</style>
<?php include __DIR__.'/../includes/footer.php'; ?>
