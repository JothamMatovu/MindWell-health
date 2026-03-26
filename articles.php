<?php
require_once __DIR__.'/../includes/config.php'; requireLogin();
$pageTitle='Articles'; $activeNav='articles'; $db=getDB();
$cat=$_GET['cat']??''; $search=trim($_GET['q']??'');
$page=max(1,(int)($_GET['page']??1)); $perPage=9; $offset=($page-1)*$perPage;
$where="WHERE type='article' AND is_published=1"; $params=[];
if($cat){$where.=" AND category=?";$params[]=$cat;}
if($search){$where.=" AND (title LIKE ? OR description LIKE ?)";$params[]="%$search%";$params[]="%$search%";}
$ts=$db->prepare("SELECT COUNT(*) FROM content $where"); $ts->execute($params); $total=(int)$ts->fetchColumn(); $totalPages=max(1,ceil($total/$perPage));
$stmt=$db->prepare("SELECT * FROM content $where ORDER BY created_at DESC LIMIT $perPage OFFSET $offset"); $stmt->execute($params); $articles=$stmt->fetchAll();
include __DIR__.'/../includes/header.php';
?>
<div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:20px">
  <form style="flex:1;min-width:200px"><input type="text" name="q" class="form-control" placeholder="🔍 Search articles..." value="<?php echo sanitize($search); ?>"><?php if($cat): ?><input type="hidden" name="cat" value="<?php echo sanitize($cat); ?>"><?php endif; ?></form>
  <div style="display:flex;gap:6px;flex-wrap:wrap">
    <?php foreach(['anxiety','depression','stress','mindfulness','sleep','general'] as $c): ?>
    <a href="?cat=<?php echo $c; ?><?php echo $search?'&q='.urlencode($search):''; ?>" class="category-badge cat-<?php echo $c; ?>" style="padding:5px 12px;cursor:pointer<?php echo $cat===$c?';outline:2px solid currentColor':''; ?>"><?php echo ucfirst($c); ?></a>
    <?php endforeach; ?>
    <?php if($cat||$search): ?><a href="<?php echo APP_URL; ?>/user/articles.php" class="btn btn-secondary btn-sm">✕ Clear</a><?php endif; ?>
  </div>
</div>
<?php if(empty($articles)): ?><div class="empty-state"><div class="empty-icon">📰</div><h4>No articles found</h4></div>
<?php else: ?>
<div class="grid-3">
  <?php foreach($articles as $art): ?>
  <a href="<?php echo APP_URL; ?>/user/article.php?id=<?php echo $art['id']; ?>" style="text-decoration:none;display:block">
    <div class="content-card"><div class="card-img">📰</div><div class="card-body"><span class="category-badge cat-<?php echo $art['category']; ?>"><?php echo ucfirst($art['category']); ?></span><h4><?php echo sanitize($art['title']); ?></h4><p><?php echo sanitize($art['description']??''); ?></p><div style="font-size:11px;color:var(--text-muted);margin-top:12px">📅 <?php echo date('M j, Y',strtotime($art['created_at'])); ?></div></div></div>
  </a>
  <?php endforeach; ?>
</div>
<?php if($totalPages>1): ?><div style="display:flex;gap:6px;justify-content:center;margin-top:24px"><?php for($p=1;$p<=$totalPages;$p++): ?><a href="?page=<?php echo $p; ?><?php echo $cat?'&cat='.$cat:''; ?><?php echo $search?'&q='.urlencode($search):''; ?>" class="btn <?php echo $p===$page?'btn-primary':'btn-secondary'; ?> btn-sm"><?php echo $p; ?></a><?php endfor; ?></div><?php endif; ?>
<?php endif; ?>
<?php include __DIR__.'/../includes/footer.php'; ?>
