<?php
require_once __DIR__.'/../includes/config.php'; requireLogin(); $db=getDB();
$id=(int)($_GET['id']??0);
$s=$db->prepare("SELECT c.*,u.name as author FROM content c LEFT JOIN users u ON u.id=c.created_by WHERE c.id=? AND c.type='article' AND c.is_published=1");
$s->execute([$id]); $article=$s->fetch();
if(!$article){setFlash('danger','Article not found.');header('Location: '.APP_URL.'/user/articles.php');exit;}
$db->prepare("UPDATE content SET views=views+1 WHERE id=?")->execute([$id]);
$related=$db->prepare("SELECT * FROM content WHERE type='article' AND is_published=1 AND category=? AND id!=? ORDER BY RAND() LIMIT 3");
$related->execute([$article['category'],$id]); $related=$related->fetchAll();
$pageTitle=$article['title']; $activeNav='articles';
include __DIR__.'/../includes/header.php';
?>
<div style="display:grid;grid-template-columns:1fr 280px;gap:24px" class="art-layout">
<div>
  <div class="card">
    <div class="card-body" style="padding:32px">
      <a href="<?php echo APP_URL; ?>/user/articles.php" style="font-size:13px;color:var(--text-muted);display:inline-flex;align-items:center;gap:6px;margin-bottom:20px">← Back to Articles</a>
      <span class="category-badge cat-<?php echo $article['category']; ?>"><?php echo ucfirst($article['category']); ?></span>
      <h1 style="font-size:28px;margin:14px 0 12px;line-height:1.3"><?php echo sanitize($article['title']); ?></h1>
      <div style="display:flex;gap:16px;font-size:12px;color:var(--text-muted);margin-bottom:24px;flex-wrap:wrap">
        <span>📅 <?php echo date('F j, Y',strtotime($article['created_at'])); ?></span>
        <span>✍️ <?php echo sanitize($article['author']??'MindWell Team'); ?></span>
        <span>👁️ <?php echo $article['views']; ?> views</span>
      </div>
      <?php if($article['description']): ?><div style="font-size:16px;color:var(--text-muted);font-style:italic;padding:16px;background:var(--bg-light);border-radius:var(--r-sm);border-left:4px solid var(--sage);margin-bottom:24px"><?php echo sanitize($article['description']); ?></div><?php endif; ?>
      <div style="line-height:1.8;font-size:15px"><?php echo $article['body']; ?></div>
    </div>
  </div>
</div>
<div>
  <?php if(!empty($related)): ?>
  <div class="card mb-4">
    <div class="card-header"><h3>📰 Related</h3></div>
    <div class="card-body" style="padding:0">
      <?php foreach($related as $r): ?><a href="?id=<?php echo $r['id']; ?>" style="display:block;padding:14px 18px;border-bottom:1px solid var(--border);text-decoration:none" onmouseover="this.style.background='var(--bg-light)'" onmouseout="this.style.background=''"><span class="category-badge cat-<?php echo $r['category']; ?>"><?php echo ucfirst($r['category']); ?></span><div style="font-size:14px;font-weight:600;color:var(--text-head);margin-top:6px"><?php echo sanitize($r['title']); ?></div></a><?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>
  <div class="card" style="border-left:4px solid var(--sage)">
    <div class="card-body"><div style="font-weight:700;margin-bottom:8px">💚 Track your mood</div><p style="font-size:13px;color:var(--text-muted)">Monitor your progress over time.</p><a href="<?php echo APP_URL; ?>/user/mood.php" class="btn btn-primary btn-sm mt-3">Log Mood</a></div>
  </div>
</div>
</div>
<style>.art-layout div h2,.art-layout div h3{margin:24px 0 12px} @media(max-width:900px){.art-layout{grid-template-columns:1fr !important}}</style>
<?php include __DIR__.'/../includes/footer.php'; ?>
