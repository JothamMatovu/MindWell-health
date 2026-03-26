<?php
require_once __DIR__ . '/../includes/config.php';
requireLogin();
$user=currentUser(); $db=getDB(); $uid=$user['id'];
$pageTitle='My Dashboard'; $activeNav='dashboard';

$todayMood=$db->prepare("SELECT * FROM moods WHERE user_id=? AND date=CURDATE()");
$todayMood->execute([$uid]); $todayMood=$todayMood->fetch();

$streak=0; $sd=new DateTime();
while(true){$s=$db->prepare("SELECT id FROM moods WHERE user_id=? AND date=?");$s->execute([$uid,$sd->format('Y-m-d')]);if(!$s->fetch())break;$streak++;$sd->modify('-1 day');}

$recentMoods=$db->prepare("SELECT * FROM moods WHERE user_id=? ORDER BY date DESC LIMIT 7");
$recentMoods->execute([$uid]); $recentMoods=$recentMoods->fetchAll();

$articles=$db->query("SELECT * FROM content WHERE type='article' AND is_published=1 ORDER BY created_at DESC LIMIT 3")->fetchAll();
$videos=$db->query("SELECT * FROM content WHERE type='video' AND is_published=1 ORDER BY created_at DESC LIMIT 3")->fetchAll();
$tip=$db->query("SELECT * FROM tips WHERE is_active=1 ORDER BY RAND() LIMIT 1")->fetch();

$s=$db->prepare("SELECT COUNT(*) FROM messages WHERE user_id=? AND status='replied'"); $s->execute([$uid]); $unreadMsg=(int)$s->fetchColumn();
$s=$db->prepare("SELECT COUNT(*) FROM journals WHERE user_id=?"); $s->execute([$uid]); $journalCount=(int)$s->fetchColumn();

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['mood'])) {
    if (verifyCsrfToken($_POST['csrf_token']??'')) {
        $mv=$_POST['mood']; $note=trim($_POST['note']??'');
        if (in_array($mv,['great','good','okay','bad','terrible'])) {
            $db->prepare("INSERT INTO moods (user_id,mood,note,date) VALUES (?,?,?,CURDATE()) ON DUPLICATE KEY UPDATE mood=VALUES(mood),note=VALUES(note)")->execute([$uid,$mv,$note?:null]);
            setFlash('success','Mood logged! '.moodEmoji($mv));
            header('Location: '.APP_URL.'/user/dashboard.php'); exit;
        }
    }
}
include __DIR__.'/../includes/header.php';
?>
<div style="background:linear-gradient(135deg,var(--sage-dark),var(--sky-dark));border-radius:var(--r-lg);padding:30px;margin-bottom:24px;color:#fff;position:relative;overflow:hidden">
  <div style="position:absolute;right:-20px;top:-20px;font-size:120px;opacity:.08;line-height:1">🌿</div>
  <div style="font-size:13px;opacity:.8;margin-bottom:4px"><?php echo date('l, F j'); ?></div>
  <h2 style="font-size:26px;color:#fff;margin-bottom:6px">Good <?php echo date('G')<12?'morning':(date('G')<17?'afternoon':'evening'); ?>, <?php echo sanitize(explode(' ',$user['name'])[0]); ?>! 🌿</h2>
  <p style="opacity:.85;margin:0;font-size:14px"><?php if($streak>1): ?>🔥 You're on a <strong><?php echo $streak; ?>-day streak</strong>!<?php else: ?>How are you feeling today? Take a moment to check in.<?php endif; ?></p>
</div>

<div class="grid-4 mb-5">
  <div class="stat-card" style="--card-accent:var(--sage);--icon-bg:rgba(90,143,106,.12)"><div class="stat-icon">🔥</div><div class="stat-info"><div class="stat-value" data-value="<?php echo $streak; ?>"><?php echo $streak; ?></div><div class="stat-label">Day Streak</div></div></div>
  <div class="stat-card" style="--card-accent:var(--sky);--icon-bg:rgba(74,134,184,.12)"><div class="stat-icon">📓</div><div class="stat-info"><div class="stat-value" data-value="<?php echo $journalCount; ?>"><?php echo $journalCount; ?></div><div class="stat-label">Journal Entries</div></div></div>
  <div class="stat-card" style="--card-accent:var(--lavender);--icon-bg:rgba(139,122,184,.12)"><div class="stat-icon">📰</div><div class="stat-info"><div class="stat-value" data-value="<?php echo count($articles); ?>"><?php echo count($articles); ?></div><div class="stat-label">Articles</div></div></div>
  <div class="stat-card" style="--card-accent:var(--peach);--icon-bg:rgba(232,168,124,.12)"><div class="stat-icon">✉️</div><div class="stat-info"><div class="stat-value" data-value="<?php echo $unreadMsg; ?>"><?php echo $unreadMsg; ?></div><div class="stat-label">Replies</div></div></div>
</div>

<div style="display:grid;grid-template-columns:1fr 340px;gap:20px" class="dash-grid">
<div>
  <div class="card mb-4">
    <div class="card-header"><h3>💚 Today's Mood Check-in</h3><?php if($todayMood): ?><span class="badge badge-success">Logged <?php echo moodEmoji($todayMood['mood']); ?></span><?php endif; ?></div>
    <div class="card-body">
      <?php if($todayMood): ?>
      <div style="text-align:center;padding:10px 0">
        <div style="font-size:52px"><?php echo moodEmoji($todayMood['mood']); ?></div>
        <div style="font-size:18px;font-weight:600;margin-top:8px">Feeling <?php echo ucfirst($todayMood['mood']); ?> today</div>
        <?php if($todayMood['note']): ?><div style="font-size:13px;color:var(--text-muted);margin-top:6px;font-style:italic">"<?php echo sanitize($todayMood['note']); ?>"</div><?php endif; ?>
        <a href="<?php echo APP_URL; ?>/user/mood.php" class="btn btn-secondary btn-sm mt-3">View History</a>
      </div>
      <?php else: ?>
      <form method="POST">
        <?php echo csrfField(); ?>
        <p style="font-size:14px;color:var(--text-muted);margin-bottom:18px">Select how you're feeling right now:</p>
        <div class="mood-picker mb-4">
          <?php foreach(['great'=>'😄','good'=>'🙂','okay'=>'😐','bad'=>'😔','terrible'=>'😢'] as $val=>$emoji): ?>
          <input type="radio" name="mood" id="m_<?php echo $val; ?>" value="<?php echo $val; ?>" class="mood-option">
          <label for="m_<?php echo $val; ?>" class="mood-label"><span class="emoji"><?php echo $emoji; ?></span><span class="label"><?php echo ucfirst($val); ?></span></label>
          <?php endforeach; ?>
        </div>
        <div class="form-group">
          <label class="form-label">Add a note (optional)</label>
          <textarea name="note" class="form-control auto-resize" rows="2" placeholder="What's on your mind?..." maxlength="500"></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Log Mood 💚</button>
      </form>
      <?php endif; ?>
    </div>
  </div>

  <?php if(!empty($recentMoods)): ?>
  <div class="card mb-4">
    <div class="card-header"><h3>📈 This Week's Mood</h3><a href="<?php echo APP_URL; ?>/user/mood.php" class="btn btn-secondary btn-sm">Full History</a></div>
    <div class="card-body"><canvas id="moodChart" height="80"></canvas></div>
  </div>
  <?php endif; ?>

  <div class="card mb-4">
    <div class="card-header"><h3>📰 Latest Articles</h3><a href="<?php echo APP_URL; ?>/user/articles.php" class="btn btn-secondary btn-sm">View All</a></div>
    <div class="card-body">
      <?php if(empty($articles)): ?><div class="empty-state"><div class="empty-icon">📰</div><p>No articles yet</p></div>
      <?php else: ?>
      <div class="grid-3">
        <?php foreach($articles as $art): ?>
        <div class="content-card" onclick="location.href='<?php echo APP_URL; ?>/user/article.php?id=<?php echo $art['id']; ?>'" style="cursor:pointer">
          <div class="card-img" style="height:120px">📰</div>
          <div class="card-body"><span class="category-badge cat-<?php echo $art['category']; ?>"><?php echo ucfirst($art['category']); ?></span><h4><?php echo sanitize($art['title']); ?></h4><p><?php echo sanitize($art['description']??''); ?></p></div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<div>
  <?php if($tip): ?>
  <div class="card mb-4" style="border-left:4px solid var(--sage)">
    <div class="card-body">
      <div style="font-size:11px;font-weight:700;letter-spacing:1px;text-transform:uppercase;color:var(--sage);margin-bottom:8px">💡 Daily Tip</div>
      <p style="font-size:14px;color:var(--text-body);margin:0"><?php echo sanitize($tip['tip']); ?></p>
      <div class="category-badge cat-<?php echo $tip['category']; ?> mt-3"><?php echo ucfirst($tip['category']); ?></div>
    </div>
  </div>
  <?php endif; ?>

  <div class="card mb-4">
    <div class="card-header"><h3>⚡ Quick Actions</h3></div>
    <div class="card-body" style="display:flex;flex-direction:column;gap:10px">
      <a href="<?php echo APP_URL; ?>/user/journal.php?new=1" class="btn btn-secondary btn-block">📓 New Journal Entry</a>
      <a href="<?php echo APP_URL; ?>/user/tools.php" class="btn btn-secondary btn-block">🛠️ Breathing Exercise</a>
      <a href="<?php echo APP_URL; ?>/user/messages.php?new=1" class="btn btn-secondary btn-block">✉️ Contact Support</a>
      <button class="emergency-btn" onclick="triggerEmergency()">🆘 Emergency Help</button>
    </div>
  </div>

  <?php if(!empty($videos)): ?>
  <div class="card mb-4">
    <div class="card-header"><h3>🎥 Videos</h3><a href="<?php echo APP_URL; ?>/user/videos.php" class="btn btn-secondary btn-sm">All</a></div>
    <div class="card-body" style="display:flex;flex-direction:column;gap:12px">
      <?php foreach($videos as $v): ?>
      <div style="cursor:pointer" onclick="openVideoModal('<?php echo htmlspecialchars(getYoutubeEmbed($v['youtube_url']??''),ENT_QUOTES); ?>','<?php echo sanitize($v['title']); ?>')">
        <div style="background:linear-gradient(135deg,var(--sage-dark),var(--sky-dark));border-radius:var(--r-sm);height:80px;display:flex;align-items:center;justify-content:center"><span style="font-size:36px">▶️</span></div>
        <div style="margin-top:8px;font-size:13px;font-weight:600"><?php echo sanitize($v['title']); ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>
</div>
</div>

<div class="modal-backdrop" id="videoModal">
  <div class="modal" style="max-width:720px">
    <div class="modal-header"><h3 id="vTitle">Video</h3><button class="modal-close" onclick="document.getElementById('vFrame').src='';closeModal('videoModal')">✕</button></div>
    <div class="modal-body"><div class="video-embed-wrapper"><iframe id="vFrame" src="" allowfullscreen title="Video"></iframe></div></div>
  </div>
</div>

<script>
function openVideoModal(url,title){document.getElementById('vFrame').src=url+'?autoplay=1';document.getElementById('vTitle').textContent=title;openModal('videoModal');}
<?php if(!empty($recentMoods)): ?>
const md=<?php echo json_encode(array_reverse($recentMoods)); ?>;
const mc={great:'#22c55e',good:'#84cc16',okay:'#f59e0b',bad:'#f97316',terrible:'#ef4444'};
new Chart(document.getElementById('moodChart'),{type:'bar',data:{labels:md.map(m=>new Date(m.date).toLocaleDateString('en',{weekday:'short'})),datasets:[{data:md.map(m=>({great:5,good:4,okay:3,bad:2,terrible:1}[m.mood]||3)),backgroundColor:md.map(m=>mc[m.mood]||'#94a3b8'),borderRadius:6,borderSkipped:false}]},options:{responsive:true,plugins:{legend:{display:false},tooltip:{callbacks:{label:c=>['','Terrible','Bad','Okay','Good','Great'][c.raw]||''}}},scales:{y:{min:0,max:6,ticks:{stepSize:1,callback:v=>['','😢','😔','😐','🙂','😄',''][v]||''},grid:{display:false}},x:{grid:{display:false}}}}});
<?php endif; ?>
</script>
<style>@media(max-width:900px){.dash-grid{grid-template-columns:1fr !important}}</style>
<?php include __DIR__.'/../includes/footer.php'; ?>
