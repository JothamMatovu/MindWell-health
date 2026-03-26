<?php
require_once __DIR__.'/../includes/config.php'; requireLogin();
$pageTitle='Videos'; $activeNav='videos'; $db=getDB();
$cat=$_GET['cat']??''; $where="WHERE type='video' AND is_published=1"; $params=[];
if($cat){$where.=" AND category=?";$params[]=$cat;}
$stmt=$db->prepare("SELECT * FROM content $where ORDER BY created_at DESC"); $stmt->execute($params); $videos=$stmt->fetchAll();
include __DIR__.'/../includes/header.php';
?>
<div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:20px;align-items:center">
  <a href="<?php echo APP_URL; ?>/user/videos.php" class="category-badge cat-general" style="padding:6px 14px;cursor:pointer">All</a>
  <?php foreach(['anxiety','depression','stress','mindfulness','sleep','general'] as $c): ?><a href="?cat=<?php echo $c; ?>" class="category-badge cat-<?php echo $c; ?>" style="padding:6px 14px;cursor:pointer<?php echo $cat===$c?';outline:2px solid currentColor':''; ?>"><?php echo ucfirst($c); ?></a><?php endforeach; ?>
</div>
<?php if(empty($videos)): ?><div class="empty-state"><div class="empty-icon">🎥</div><h4>No videos yet</h4></div>
<?php else: ?>
<div class="grid-3">
  <?php foreach($videos as $v): $embed=getYoutubeEmbed($v['youtube_url']??''); preg_match('/embed\/([A-Za-z0-9_-]{11})/',$embed,$m); $tid=$m[1]??''; ?>
  <div class="content-card" onclick="openVM('<?php echo htmlspecialchars($embed,ENT_QUOTES); ?>','<?php echo sanitize($v['title']); ?>')" style="cursor:pointer">
    <div class="card-img video-thumb" style="height:180px;padding:0;overflow:hidden;background:#000">
      <?php if($tid): ?><img src="https://img.youtube.com/vi/<?php echo $tid; ?>/mqdefault.jpg" alt="" style="width:100%;height:100%;object-fit:cover"><?php else: ?><div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:50px;background:linear-gradient(135deg,var(--sage-dark),var(--sky-dark))">🎥</div><?php endif; ?>
      <div class="play-btn">▶</div>
    </div>
    <div class="card-body"><span class="category-badge cat-<?php echo $v['category']; ?>"><?php echo ucfirst($v['category']); ?></span><h4><?php echo sanitize($v['title']); ?></h4><p><?php echo sanitize($v['description']??''); ?></p></div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<div class="modal-backdrop" id="vModal">
  <div class="modal" style="max-width:820px">
    <div class="modal-header"><h3 id="vTit">Video</h3><button class="modal-close" onclick="document.getElementById('vFrm').src='';closeModal('vModal')">✕</button></div>
    <div class="modal-body"><div class="video-embed-wrapper"><iframe id="vFrm" src="" allowfullscreen title="Video"></iframe></div></div>
  </div>
</div>
<script>function openVM(url,title){document.getElementById('vFrm').src=url+'?autoplay=1';document.getElementById('vTit').textContent=title;openModal('vModal');}</script>
<?php include __DIR__.'/../includes/footer.php'; ?>
