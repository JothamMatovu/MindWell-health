<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();
$pageTitle = 'Manage Users';
$activeNav = 'users';
$db = getDB();

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    $userId = (int)($_POST['user_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($userId && in_array($action, ['suspend','activate','delete'])) {
        $targetUser = $db->prepare("SELECT * FROM users WHERE id=? AND role='user'");
        $targetUser->execute([$userId]);
        $targetUser = $targetUser->fetch();

        if ($targetUser) {
            switch ($action) {
                case 'suspend':
                    $db->prepare("UPDATE users SET is_active=0 WHERE id=?")->execute([$userId]);
                    setFlash('warning', "User '{$targetUser['name']}' has been suspended.");
                    break;
                case 'activate':
                    $db->prepare("UPDATE users SET is_active=1 WHERE id=?")->execute([$userId]);
                    setFlash('success', "User '{$targetUser['name']}' has been reactivated.");
                    break;
                case 'delete':
                    $db->prepare("DELETE FROM users WHERE id=? AND role='user'")->execute([$userId]);
                    setFlash('danger', "User '{$targetUser['name']}' and all their data have been deleted.");
                    break;
            }
        }
    }
    header('Location: ' . APP_URL . '/admin/users.php');
    exit;
}

// Filters
$search = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';
$page   = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;
$offset  = ($page - 1) * $perPage;

$where = "WHERE role='user'";
$params = [];
if ($search) { $where .= " AND (name LIKE ? OR email LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($status === 'active')    { $where .= " AND is_active=1"; }
if ($status === 'suspended') { $where .= " AND is_active=0"; }

$totalStmt = $db->prepare("SELECT COUNT(*) FROM users $where");
$totalStmt->execute($params);
$total = (int)$totalStmt->fetchColumn();
$totalPages = max(1, ceil($total / $perPage));

$stmt = $db->prepare("SELECT u.*, 
    (SELECT COUNT(*) FROM moods WHERE user_id=u.id) as mood_count,
    (SELECT COUNT(*) FROM journals WHERE user_id=u.id) as journal_count,
    (SELECT COUNT(*) FROM messages WHERE user_id=u.id) as msg_count
    FROM users u $where ORDER BY u.created_at DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$users = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<!-- Filters -->
<div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:20px;align-items:center">
  <form style="display:flex;gap:10px;flex:1;min-width:250px">
    <input type="text" name="q" class="form-control" placeholder="🔍 Search by name or email..." value="<?= sanitize($search) ?>" style="flex:1">
    <select name="status" class="form-select" style="width:150px">
      <option value="">All Status</option>
      <option value="active" <?= $status==='active'?'selected':'' ?>>Active</option>
      <option value="suspended" <?= $status==='suspended'?'selected':'' ?>>Suspended</option>
    </select>
    <button type="submit" class="btn btn-primary">Filter</button>
  </form>
  <span class="badge badge-info"><?= $total ?> users</span>
</div>

<div class="card">
  <div class="card-body" style="padding:0">
    <?php if (empty($users)): ?>
    <div class="empty-state"><div class="empty-icon">👥</div><h4>No users found</h4></div>
    <?php else: ?>
    <div class="table-wrapper">
      <table class="data-table">
        <thead>
          <tr>
            <th>User</th>
            <th>Email</th>
            <th>Status</th>
            <th>Joined</th>
            <th>Last Login</th>
            <th>Activity</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u): ?>
          <tr>
            <td>
              <div style="display:flex;align-items:center;gap:10px">
                <div style="width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,var(--sage),var(--sky));display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:13px;flex-shrink:0">
                  <?= strtoupper(substr($u['name'],0,1)) ?>
                </div>
                <div>
                  <div style="font-weight:600;font-size:14px"><?= sanitize($u['name']) ?></div>
                  <div style="font-size:11px;color:var(--text-muted)">ID: <?= $u['id'] ?></div>
                </div>
              </div>
            </td>
            <td style="font-size:13px"><?= sanitize($u['email']) ?></td>
            <td>
              <span class="badge badge-<?= $u['is_active'] ? 'success' : 'danger' ?>">
                <?= $u['is_active'] ? '✓ Active' : '✗ Suspended' ?>
              </span>
            </td>
            <td style="font-size:12px;color:var(--text-muted)"><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
            <td style="font-size:12px;color:var(--text-muted)"><?= $u['last_login'] ? timeAgo($u['last_login']) : 'Never' ?></td>
            <td>
              <div style="font-size:11px;color:var(--text-muted);display:flex;flex-direction:column;gap:2px">
                <span>💚 <?= $u['mood_count'] ?> moods</span>
                <span>📓 <?= $u['journal_count'] ?> journals</span>
                <span>✉️ <?= $u['msg_count'] ?> msgs</span>
              </div>
            </td>
            <td>
              <div style="display:flex;gap:6px;flex-wrap:wrap">
                <a href="<?= APP_URL ?>/admin/user-detail.php?id=<?= $u['id'] ?>" class="btn btn-secondary btn-sm" title="View Details">👁️</a>
                <form method="POST" style="display:inline">
                  <?= csrfField() ?>
                  <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                  <input type="hidden" name="action" value="<?= $u['is_active'] ? 'suspend' : 'activate' ?>">
                  <button type="submit" class="btn btn-sm <?= $u['is_active'] ? 'btn-warning' : 'btn-primary' ?>"
                          style="<?= !$u['is_active'] ? 'background:var(--sage)' : 'background:var(--warning);color:#fff' ?>"
                          data-confirm="<?= $u['is_active'] ? 'Suspend this user?' : 'Reactivate this user?' ?>">
                    <?= $u['is_active'] ? '⏸' : '▶' ?>
                  </button>
                </form>
                <form method="POST" style="display:inline">
                  <?= csrfField() ?>
                  <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                  <input type="hidden" name="action" value="delete">
                  <button type="submit" class="btn btn-danger btn-sm"
                          data-confirm="Permanently delete '<?= sanitize($u['name']) ?>' and all their data? This CANNOT be undone.">
                    🗑️
                  </button>
                </form>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div style="padding:16px;display:flex;gap:6px;justify-content:center;flex-wrap:wrap">
      <?php for ($p = 1; $p <= $totalPages; $p++): ?>
      <a href="?page=<?= $p ?><?= $search ? '&q='.urlencode($search) : '' ?><?= $status ? '&status='.$status : '' ?>"
         class="btn <?= $p === $page ? 'btn-primary' : 'btn-secondary' ?> btn-sm"><?= $p ?></a>
      <?php endfor; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
