<?php
// ============================================================
// MindWell Configuration
// ============================================================
define('DB_HOST', 'localhost');
define('DB_NAME', 'mindwell');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');
define('APP_NAME', 'MindWell');
define('APP_URL', 'http://localhost/mindwell');
define('UPLOAD_DIR', __DIR__ . '/../assets/uploads/');
define('UPLOAD_URL', APP_URL . '/assets/uploads/content/');
define('MAX_FILE_SIZE', 10 * 1024 * 1024);

ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_samesite', 'Strict');
if (session_status() === PHP_SESSION_NONE) { session_start(); }

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=".DB_CHARSET;
        $options = [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES=>false];
        try { $pdo = new PDO($dsn, DB_USER, DB_PASS, $options); }
        catch (PDOException $e) { die('<h2>Database connection failed. Check config.php</h2>'); }
    }
    return $pdo;
}

function isLoggedIn(): bool { return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']); }
function requireLogin(): void { if (!isLoggedIn()) { header('Location: '.APP_URL.'/index.php'); exit; } }
function requireAdmin(): void {
    requireLogin();
    if (($_SESSION['user_role'] ?? '') !== 'admin') { header('Location: '.APP_URL.'/user/dashboard.php'); exit; }
}
function currentUser(): ?array {
    if (!isLoggedIn()) return null;
    static $user = null;
    if ($user === null) {
        $s = getDB()->prepare("SELECT * FROM users WHERE id = ? AND is_active = 1");
        $s->execute([$_SESSION['user_id']]);
        $user = $s->fetch() ?: null;
    }
    return $user;
}
function sanitize(string $input): string { return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8'); }
function generateCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}
function verifyCsrfToken(string $token): bool { return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token); }
function csrfField(): string { return '<input type="hidden" name="csrf_token" value="'.generateCsrfToken().'">'; }
function setFlash(string $type, string $msg): void { $_SESSION['flash'] = ['type' => $type, 'msg' => $msg]; }
function getFlash(): ?array {
    if (isset($_SESSION['flash'])) { $f = $_SESSION['flash']; unset($_SESSION['flash']); return $f; }
    return null;
}
function uploadFile(array $file, string $subDir = ''): string|false {
    $allowed = ['image/jpeg','image/png','image/gif','image/webp','video/mp4','video/webm','video/ogg'];
    if (!in_array($file['type'], $allowed) || $file['size'] > MAX_FILE_SIZE) return false;
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('mw_', true).'.'.strtolower($ext);
    $dir = UPLOAD_DIR.($subDir ? $subDir.'/' : '');
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $dest = $dir.$filename;
    if (move_uploaded_file($file['tmp_name'], $dest)) return ($subDir ? $subDir.'/' : '').$filename;
    return false;
}
function getYoutubeEmbed(string $url): string {
    preg_match('/(?:youtube\.com\/(?:watch\?v=|embed\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/', $url, $m);
    return !empty($m[1]) ? 'https://www.youtube.com/embed/'.$m[1] : $url;
}
function moodEmoji(string $mood): string {
    return match($mood) { 'great'=>'😄','good'=>'🙂','okay'=>'😐','bad'=>'😔','terrible'=>'😢', default=>'❓' };
}
function moodColor(string $mood): string {
    return match($mood) { 'great'=>'#22c55e','good'=>'#84cc16','okay'=>'#f59e0b','bad'=>'#f97316','terrible'=>'#ef4444', default=>'#94a3b8' };
}
function timeAgo(string $datetime): string {
    $diff = time() - strtotime($datetime);
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff/60).'m ago';
    if ($diff < 86400) return floor($diff/3600).'h ago';
    if ($diff < 604800) return floor($diff/86400).'d ago';
    return date('M j, Y', strtotime($datetime));
}
