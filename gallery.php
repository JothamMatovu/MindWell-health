<?php
require_once __DIR__.'/../includes/config.php'; requireLogin();
$pageTitle='Gallery'; $activeNav='gallery'; $db=getDB();
$images=$db->query("SELECT * FROM content WHERE type='image' AND is_published=1 ORDER BY created_at DESC")->fetchAll();
include __DIR__.'/../includes/header.php';
?>
<p style="color:var(--text-muted);font-size:14px;margin-bottom:20px">A collection of motivational and calming images to uplift your spirit.</p>
<?php if(empty($images)): ?><div class="empty-state"><div class="empty-icon">🖼️</div><h4>Gallery coming soon</h4><p>Images will be added by our team.</p></div>
<?php else: ?>
<div class="gallery-grid" style="grid-template-columns:repeat(auto-fill,minmax(200px,1fr))">
  <?php foreach($images as $img): ?>
  <div class="gallery-item" onclick="viewImg('<?php echo UPLOAD_URL.sanitize($img['file_path']); ?>','<?php echo sanitize($img['title']); ?>')">
    <img src="<?php echo UPLOAD_URL.sanitize($img['file_path']); ?>" alt="<?php echo sanitize($img['title']); ?>" loading="lazy">
    <div class="overlay">🔍</div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<div class="modal-backdrop" id="lightbox">
  <div style="max-width:90vw;max-height:90vh;position:relative">
    <button onclick="closeModal('lightbox')" style="position:absolute;top:-40px;right:0;background:rgba(255,255,255,.2);border:none;color:#fff;font-size:20px;cursor:pointer;padding:5px 10px;border-radius:8px">✕</button>
    <img id="lbImg" src="" alt="" style="max-width:90vw;max-height:80vh;object-fit:contain;border-radius:var(--r-md)">
    <div id="lbTitle" style="text-align:center;color:#fff;margin-top:12px;font-weight:600"></div>
  </div>
</div>
<script>function viewImg(src,title){document.getElementById('lbImg').src=src;document.getElementById('lbTitle').textContent=title;openModal('lightbox');}</script>
<?php include __DIR__.'/../includes/footer.php'; ?>
