<?php
require_once __DIR__.'/../includes/config.php'; requireLogin();
$user=currentUser(); $db=getDB(); $uid=$user['id'];
$pageTitle='My Journal'; $activeNav='journal';
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['save_journal']) && verifyCsrfToken($_POST['csrf_token']??'')) {
    $title=trim($_POST['title']??''); $content=trim($_POST['content']??''); $priv=isset($_POST['is_private'])?1:0; $eid=(int)($_POST['edit_id']??0);
    if($title&&$content){
        if($eid>0) $db->prepare("UPDATE journals SET title=?,content=?,is_private=? WHERE id=? AND user_id=?")->execute([$title,$content,$priv,$eid,$uid]);
        else $db->prepare("INSERT INTO journals (user_id,title,content,is_private) VALUES (?,?,?,?)")->execute([$uid,$title,$content,$priv]);
        setFlash('success',$eid?'Entry updated!':'Journal entry saved! 📓'); header('Location: '.APP_URL.'/user/journal.php'); exit;
    }
}
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['delete_id']) && verifyCsrfToken($_POST['csrf_token']??'')) {
    $db->prepare("DELETE FROM journals WHERE id=? AND user_id=?")->execute([$_POST['delete_id'],$uid]);
    setFlash('success','Entry deleted.'); header('Location: '.APP_URL.'/user/journal.php'); exit;
}
$editing=null;
if(isset($_GET['edit'])){$s=$db->prepare("SELECT * FROM journals WHERE id=? AND user_id=?");$s->execute([(int)$_GET['edit'],$uid]);$editing=$s->fetch();}
$viewing=null;
if(isset($_GET['view'])){$s=$db->prepare("SELECT * FROM journals WHERE id=? AND user_id=?");$s->execute([(int)$_GET['view'],$uid]);$viewing=$s->fetch();}
$entries=$db->prepare("SELECT * FROM journals WHERE user_id=? ORDER BY created_at DESC"); $entries->execute([$uid]); $entries=$entries->fetchAll();
$showNew=isset($_GET['new']); $prefill=urldecode($_GET['content']??'');
include __DIR__.'/../includes/header.php';
$prompts=['What am I grateful for today?','What challenged me recently, and what did I learn?','What do I need more of in my life right now?','Describe a moment today when I felt at peace.','What small win can I celebrate today?','What would I tell my past self from 5 years ago?'];
?>
<div style="display:grid;grid-template-columns:1fr 300px;gap:20px" class="jrnl-grid">
<div>
  <?php if($showNew||$editing): ?>
  <div class="card mb-4">
    <div class="card-header"><h3><?php echo $editing?'✏️ Edit Entry':'📓 New Entry'; ?></h3><?php if($editing): ?><a href="<?php echo APP_URL; ?>/user/journal.php" class="btn btn-secondary btn-sm">Cancel</a><?php endif; ?></div>
    <div class="card-body">
      <form method="POST">
        <?php echo csrfField(); ?>
        <?php if($editing): ?><input type="hidden" name="edit_id" value="<?php echo $editing['id']; ?>"><?php endif; ?>
        <div class="form-group"><label class="form-label">Title</label><input type="text" name="title" class="form-control" required maxlength="255" placeholder="What's this entry about?" value="<?php echo $editing?sanitize($editing['title']):''; ?>"></div>
        <div class="form-group"><label class="form-label">Your Thoughts</label><textarea name="content" class="form-control auto-resize" rows="8" required placeholder="Write freely here. This is your safe space..."><?php echo $editing?sanitize($editing['content']):sanitize($prefill); ?></textarea></div>
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px">
          <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:14px"><input type="checkbox" name="is_private" style="width:16px;height:16px" <?php echo(!$editing||$editing['is_private'])?'checked':''; ?>> 🔒 Private entry</label>
          <button type="submit" name="save_journal" class="btn btn-primary"><?php echo $editing?'Update Entry':'Save Entry 📓'; ?></button>
        </div>
      </form>
    </div>
  </div>
  <?php elseif(!$viewing): ?>
  <div style="text-align:right;margin-bottom:16px"><a href="?new=1" class="btn btn-primary">✏️ New Entry</a></div>
  <?php endif; ?>

  <?php if($viewing): ?>
  <div class="card mb-4">
    <div class="card-header"><h3><?php echo sanitize($viewing['title']); ?></h3><div style="display:flex;gap:8px"><a href="?edit=<?php echo $viewing['id']; ?>" class="btn btn-secondary btn-sm">✏️</a><a href="<?php echo APP_URL; ?>/user/journal.php" class="btn btn-secondary btn-sm">← Back</a></div></div>
    <div class="card-body"><div style="font-size:12px;color:var(--text-muted);margin-bottom:16px"><?php echo date('l, F j, Y — g:i A',strtotime($viewing['created_at'])); ?><?php if($viewing['is_private']): ?><span class="badge badge-muted" style="margin-left:8px">🔒 Private</span><?php endif; ?></div><div style="font-size:15px;line-height:1.8;white-space:pre-wrap"><?php echo sanitize($viewing['content']); ?></div></div>
  </div>
  <?php endif; ?>

  <?php if(!$viewing&&!$showNew&&!$editing): ?>
  <?php if(empty($entries)): ?><div class="empty-state"><div class="empty-icon">📓</div><h4>No journal entries yet</h4><p>Your journal is private and secure.</p><a href="?new=1" class="btn btn-primary mt-3">✏️ Write First Entry</a></div>
  <?php else: ?><div style="display:flex;flex-direction:column;gap:12px">
    <?php foreach($entries as $e): ?>
    <div class="journal-entry">
      <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px">
        <div style="flex:1;min-width:0;cursor:pointer" onclick="location.href='?view=<?php echo $e['id']; ?>'">
          <div class="journal-date"><?php echo date('M j, Y — g:i A',strtotime($e['created_at'])); ?><?php if($e['is_private']): ?><span class="badge badge-muted" style="margin-left:6px">🔒</span><?php endif; ?></div>
          <div style="font-size:16px;font-weight:600;color:var(--text-head);margin-bottom:4px"><?php echo sanitize($e['title']); ?></div>
          <div style="font-size:13px;color:var(--text-muted)"><?php echo sanitize(substr(strip_tags($e['content']),0,120)); ?>...</div>
        </div>
        <div style="display:flex;gap:6px;flex-shrink:0">
          <a href="?edit=<?php echo $e['id']; ?>" class="btn btn-secondary btn-sm">✏️</a>
          <form method="POST" style="display:inline"><?php echo csrfField(); ?><input type="hidden" name="delete_id" value="<?php echo $e['id']; ?>"><button type="submit" class="btn btn-danger btn-sm" data-confirm="Delete this entry?">🗑️</button></form>
        </div>
      </div>
    </div>
    <?php endforeach; ?></div>
  <?php endif; ?>
  <?php endif; ?>
</div>
<div>
  <div class="card mb-4" style="border-left:4px solid var(--sage)"><div class="card-body"><div style="font-weight:700;margin-bottom:10px">📓 About Journaling</div><p style="font-size:13px;color:var(--text-muted)">Research shows expressive writing reduces stress, improves mood, and helps process difficult emotions. Try to write for at least 5 minutes daily.</p></div></div>
  <div class="card mb-4">
    <div class="card-header"><h3>💡 Journal Prompts</h3></div>
    <div class="card-body">
      <?php foreach($prompts as $p): ?><div style="padding:10px;border-bottom:1px solid var(--border);cursor:pointer;font-size:13px;transition:background var(--t)" onclick="location.href='<?php echo APP_URL; ?>/user/journal.php?new=1&content='+encodeURIComponent('<?php echo addslashes($p); ?>')" onmouseover="this.style.background='var(--bg-light)'" onmouseout="this.style.background=''">💭 <?php echo sanitize($p); ?></div><?php endforeach; ?>
    </div>
  </div>
  <div class="card"><div class="card-body"><div style="font-size:22px;font-weight:700;color:var(--text-head)"><?php echo count($entries); ?></div><div style="font-size:12px;color:var(--text-muted)">Journal entries written</div></div></div>
</div>
</div>
<style>@media(max-width:900px){.jrnl-grid{grid-template-columns:1fr !important}}</style>
<?php include __DIR__.'/../includes/footer.php'; ?>
