<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();
$pageTitle = 'Manage Content';
$activeNav = 'content';
$db = getDB();
$adminId = currentUser()['id'];

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_content']) && verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    $cid = (int)($_POST['content_id'] ?? 0);
    // Get file path to delete
    $c = $db->prepare("SELECT file_path FROM content WHERE id=?");
    $c->execute([$cid]);
    $c = $c->fetch();
    if ($c && $c['file_path']) {
        $filePath = UPLOAD_DIR . $c['file_path'];
        if (file_exists($filePath)) @unlink($filePath);
    }
    $db->prepare("DELETE FROM content WHERE id=?")->execute([$cid]);
    setFlash('success', 'Content deleted.');
    header('Location: ' . APP_URL . '/admin/content.php');
    exit;
}

// Handle toggle publish
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_publish']) && verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    $cid = (int)($_POST['content_id'] ?? 0);
    $db->prepare("UPDATE content SET is_published = NOT is_published WHERE id=?")->execute([$cid]);
    header('Location: ' . APP_URL . '/admin/content.php');
    exit;
}

// Handle save (create/edit)
$saveErrors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_content']) && verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    $editId      = (int)($_POST['edit_id'] ?? 0);
    $title       = trim($_POST['title'] ?? '');
    $type        = $_POST['type'] ?? 'article';
    $body        = $_POST['body'] ?? '';
    $ytUrl       = trim($_POST['youtube_url'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category    = $_POST['category'] ?? 'general';
    $published   = isset($_POST['is_published']) ? 1 : 0;

    $validTypes    = ['article','video','image'];
    $validCategories = ['anxiety','depression','stress','mindfulness','sleep','general'];

    if (!$title)                               $saveErrors[] = 'Title is required.';
    if (!in_array($type, $validTypes))         $saveErrors[] = 'Invalid content type.';
    if (!in_array($category, $validCategories))$saveErrors[] = 'Invalid category.';

    $filePath = null;
    if ($type === 'image' || ($type === 'video' && empty($ytUrl))) {
        if (!empty($_FILES['file']['name'])) {
            $subDir = $type === 'image' ? 'images' : 'videos';
            $uploaded = uploadFile($_FILES['file'], $subDir);
            if ($uploaded) {
                $filePath = $uploaded;
            } else {
                $saveErrors[] = 'File upload failed. Check type and size (max 10MB).';
            }
        } elseif ($type === 'image' && !$editId) {
            $saveErrors[] = 'An image file is required.';
        }
    }

    if (empty($saveErrors)) {
        if ($editId) {
            $sql = "UPDATE content SET title=?,type=?,body=?,youtube_url=?,description=?,category=?,is_published=?,updated_at=NOW()";
            $params = [$title, $type, $body ?: null, $ytUrl ?: null, $description ?: null, $category, $published];
            if ($filePath) { $sql .= ",file_path=?"; $params[] = $filePath; }
            $sql .= " WHERE id=?";
            $params[] = $editId;
            $db->prepare($sql)->execute($params);
            setFlash('success', 'Content updated successfully!');
        } else {
            $db->prepare("INSERT INTO content (title,type,body,youtube_url,file_path,description,category,is_published,created_by) VALUES (?,?,?,?,?,?,?,?,?)")
               ->execute([$title, $type, $body ?: null, $ytUrl ?: null, $filePath, $description ?: null, $category, $published, $adminId]);
            setFlash('success', 'Content published successfully!');
        }
        header('Location: ' . APP_URL . '/admin/content.php');
        exit;
    }
}

// Edit fetch
$editing = null;
if (isset($_GET['edit'])) {
    $s = $db->prepare("SELECT * FROM content WHERE id=?");
    $s->execute([(int)$_GET['edit']]);
    $editing = $s->fetch();
}

// Filter
$typeFilter = $_GET['type'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;
$offset = ($page - 1) * $perPage;

$where = "WHERE 1=1";
$params = [];
if ($typeFilter) { $where .= " AND type=?"; $params[] = $typeFilter; }

$totalStmt = $db->prepare("SELECT COUNT(*) FROM content $where");
$totalStmt->execute($params);
$total = (int)$totalStmt->fetchColumn();
$totalPages = max(1, ceil($total / $perPage));

$stmt = $db->prepare("SELECT c.*,u.name as author FROM content c LEFT JOIN users u ON u.id=c.created_by $where ORDER BY c.created_at DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$contents = $stmt->fetchAll();

$showNew = isset($_GET['new']) || $editing;
include __DIR__ . '/../includes/header.php';
?>

<div style="display:grid;grid-template-columns:<?= $showNew ? '1fr 420px' : '1fr' ?>;gap:24px;align-items:start" class="content-layout">

<!-- Content List -->
<div>
  <div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:20px;align-items:center">
    <div style="display:flex;gap:6px">
      <a href="<?= APP_URL ?>/admin/content.php" class="btn <?= !$typeFilter ? 'btn-primary' : 'btn-secondary' ?> btn-sm">All</a>
      <a href="?type=article" class="btn <?= $typeFilter==='article' ? 'btn-primary' : 'btn-secondary' ?> btn-sm">📰 Articles</a>
      <a href="?type=video"   class="btn <?= $typeFilter==='video'   ? 'btn-primary' : 'btn-secondary' ?> btn-sm">🎥 Videos</a>
      <a href="?type=image"   class="btn <?= $typeFilter==='image'   ? 'btn-primary' : 'btn-secondary' ?> btn-sm">🖼️ Images</a>
    </div>
    <span class="badge badge-info"><?= $total ?> items</span>
    <a href="?new=1" class="btn btn-primary btn-sm" style="margin-left:auto">+ Add Content</a>
  </div>

  <div class="card">
    <div class="card-body" style="padding:0">
      <?php if (empty($contents)): ?>
      <div class="empty-state"><div class="empty-icon">📚</div><h4>No content yet</h4><a href="?new=1" class="btn btn-primary mt-3">Add First Item</a></div>
      <?php else: ?>
      <div class="table-wrapper">
        <table class="data-table">
          <thead>
            <tr><th>Title</th><th>Type</th><th>Category</th><th>Status</th><th>Views</th><th>Date</th><th>Actions</th></tr>
          </thead>
          <tbody>
            <?php foreach ($contents as $c): ?>
            <tr>
              <td>
                <div style="font-weight:600;font-size:14px;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= sanitize($c['title']) ?></div>
                <?php if ($c['description']): ?>
                <div style="font-size:11px;color:var(--text-muted);max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= sanitize($c['description']) ?></div>
                <?php endif; ?>
              </td>
              <td>
                <span style="font-size:16px"><?= $c['type']==='article'?'📰':($c['type']==='video'?'🎥':'🖼️') ?></span>
                <span style="font-size:12px;color:var(--text-muted)"><?= ucfirst($c['type']) ?></span>
              </td>
              <td><span class="category-badge cat-<?= $c['category'] ?>"><?= ucfirst($c['category']) ?></span></td>
              <td>
                <form method="POST" style="display:inline">
                  <?= csrfField() ?>
                  <input type="hidden" name="content_id" value="<?= $c['id'] ?>">
                  <button type="submit" name="toggle_publish" class="badge badge-<?= $c['is_published'] ? 'success' : 'muted' ?>" style="border:none;cursor:pointer">
                    <?= $c['is_published'] ? '✓ Published' : '○ Draft' ?>
                  </button>
                </form>
              </td>
              <td style="font-size:13px">👁️ <?= $c['views'] ?></td>
              <td style="font-size:12px;color:var(--text-muted);white-space:nowrap"><?= date('M j, Y', strtotime($c['created_at'])) ?></td>
              <td>
                <div style="display:flex;gap:6px">
                  <a href="?edit=<?= $c['id'] ?>" class="btn btn-secondary btn-sm">✏️</a>
                  <form method="POST" style="display:inline">
                    <?= csrfField() ?>
                    <input type="hidden" name="content_id" value="<?= $c['id'] ?>">
                    <button type="submit" name="delete_content" class="btn btn-danger btn-sm"
                            data-confirm="Delete '<?= sanitize($c['title']) ?>'?">🗑️</button>
                  </form>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php if ($totalPages > 1): ?>
      <div style="padding:16px;display:flex;gap:6px;justify-content:center">
        <?php for ($p=1; $p<=$totalPages; $p++): ?>
        <a href="?page=<?= $p ?><?= $typeFilter ? '&type='.$typeFilter : '' ?>" class="btn <?= $p===$page?'btn-primary':'btn-secondary' ?> btn-sm"><?= $p ?></a>
        <?php endfor; ?>
      </div>
      <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Add/Edit Form -->
<?php if ($showNew): ?>
<div>
  <div class="card" style="position:sticky;top:80px">
    <div class="card-header">
      <h3><?= $editing ? '✏️ Edit Content' : '+ New Content' ?></h3>
      <?php if ($editing): ?><a href="<?= APP_URL ?>/admin/content.php" class="btn btn-secondary btn-sm">Cancel</a><?php endif; ?>
    </div>
    <div class="card-body">
      <?php if (!empty($saveErrors)): ?>
      <div class="alert alert-danger">
        <?php foreach ($saveErrors as $e): ?><div><?= sanitize($e) ?></div><?php endforeach; ?>
      </div>
      <?php endif; ?>
      <form method="POST" enctype="multipart/form-data">
        <?= csrfField() ?>
        <?php if ($editing): ?><input type="hidden" name="edit_id" value="<?= $editing['id'] ?>"><?php endif; ?>

        <div class="form-group">
          <label class="form-label">Content Type *</label>
          <select name="type" class="form-select" id="typeSelect" onchange="updateTypeUI()">
            <option value="article" <?= ($editing['type']??'')=='article'?'selected':'' ?>>📰 Article</option>
            <option value="video"   <?= ($editing['type']??'')=='video'?'selected':'' ?>>🎥 Video</option>
            <option value="image"   <?= ($editing['type']??'')=='image'?'selected':'' ?>>🖼️ Image</option>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label">Title *</label>
          <input type="text" name="title" class="form-control" required maxlength="255"
                 value="<?= $editing ? sanitize($editing['title']) : '' ?>" placeholder="Content title">
        </div>

        <div class="form-group">
          <label class="form-label">Category *</label>
          <select name="category" class="form-select">
            <?php foreach (['anxiety','depression','stress','mindfulness','sleep','general'] as $cat): ?>
            <option value="<?= $cat ?>" <?= ($editing['category']??'general')===$cat?'selected':'' ?>><?= ucfirst($cat) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label">Short Description</label>
          <textarea name="description" class="form-control" rows="2" maxlength="500" placeholder="Brief description..."><?= $editing ? sanitize($editing['description']??'') : '' ?></textarea>
        </div>

        <!-- Article body -->
        <div class="form-group" id="bodyGroup">
          <label class="form-label">Article Body (HTML allowed)</label>
          <textarea name="body" class="form-control" rows="10" id="bodyEditor" placeholder="Write article content..."><?= $editing ? htmlspecialchars($editing['body']??'') : '' ?></textarea>
        </div>

        <!-- YouTube URL -->
        <div class="form-group" id="ytGroup" style="display:none">
          <label class="form-label">YouTube URL</label>
          <input type="url" name="youtube_url" class="form-control" placeholder="https://www.youtube.com/watch?v=..."
                 value="<?= $editing ? sanitize($editing['youtube_url']??'') : '' ?>">
        </div>

        <!-- File upload -->
        <div class="form-group" id="fileGroup" style="display:none">
          <label class="form-label">Upload File <?= $editing ? '(leave empty to keep current)' : '*' ?></label>
          <input type="file" name="file" class="form-control" id="fileInput" onchange="previewUpload(this)" accept="image/*,video/*">
          <img id="imgPreview" src="<?= ($editing && $editing['file_path']) ? UPLOAD_URL.sanitize($editing['file_path']) : '' ?>"
               style="max-width:100%;max-height:160px;object-fit:cover;border-radius:var(--r-sm);margin-top:8px;<?= ($editing && $editing['file_path']) ? '' : 'display:none' ?>">
        </div>

        <div style="display:flex;align-items:center;gap:10px;margin-bottom:20px">
          <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:14px">
            <input type="checkbox" name="is_published" style="width:16px;height:16px" <?= ($editing['is_published']??1)?'checked':'' ?>>
            Publish immediately
          </label>
        </div>

        <button type="submit" name="save_content" class="btn btn-primary btn-block">
          <?= $editing ? 'Update Content' : 'Publish Content' ?>
        </button>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>
</div>

<script>
function updateTypeUI() {
  const t = document.getElementById('typeSelect').value;
  document.getElementById('bodyGroup').style.display = t === 'article' ? 'block' : 'none';
  document.getElementById('ytGroup').style.display   = t === 'video'   ? 'block' : 'none';
  document.getElementById('fileGroup').style.display = (t === 'image' || t === 'video') ? 'block' : 'none';
}

function previewUpload(input) {
  const preview = document.getElementById('imgPreview');
  if (!input.files || !input.files[0]) return;
  const reader = new FileReader();
  reader.onload = e => { preview.src = e.target.result; preview.style.display = 'block'; };
  reader.readAsDataURL(input.files[0]);
}

// Init on load
updateTypeUI();
</script>

<style>@media(max-width:1100px){.content-layout{grid-template-columns:1fr !important}}</style>
<?php include __DIR__ . '/../includes/footer.php'; ?>
