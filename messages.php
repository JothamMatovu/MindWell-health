<?php
require_once __DIR__.'/../includes/config.php'; requireLogin();
$user=currentUser(); $db=getDB(); $uid=$user['id'];
$pageTitle='Messages'; $activeNav='messages';
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['send_message']) && verifyCsrfToken($_POST['csrf_token']??'')) {
    $subj=trim($_POST['subject']??'Support Request'); $msg=trim($_POST['message']??'');
    if($msg){
        $db->prepare("INSERT INTO messages (user_id,subject,message) VALUES (?,?,?)")->execute([$uid,$subj?:'Support Request',$msg]);
        $admins=$db->query("SELECT id FROM users WHERE role='admin'")->fetchAll();
        foreach($admins as $a) $db->prepare("INSERT INTO notifications (user_id,title,message,type) VALUES (?,?,?,'message')")->execute([$a['id'],'New message from '.sanitize($user['name']),substr($msg,0,80)]);
        setFlash('success','Message sent! Our team will respond soon.');
        header('Location: '.APP_URL.'/user/messages.php'); exit;
    }
}
$messages=$db->prepare("SELECT * FROM messages WHERE user_id=? ORDER BY created_at DESC"); $messages->execute([$uid]); $messages=$messages->fetchAll();
include __DIR__.'/../includes/header.php';
?>
<div style="display:grid;grid-template-columns:1fr 340px;gap:24px" class="msg-layout">
<div>
  <div class="card">
    <div class="card-header"><h3>✉️ My Messages</h3><button class="btn btn-primary btn-sm" onclick="document.getElementById('newMsgForm').scrollIntoView({behavior:'smooth'})">✏️ New Message</button></div>
    <div class="card-body" style="padding:0">
      <?php if(empty($messages)): ?><div class="empty-state"><div class="empty-icon">✉️</div><h4>No messages yet</h4></div>
      <?php else: ?>
      <?php foreach($messages as $m): ?>
      <div style="padding:18px 22px;border-bottom:1px solid var(--border)">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:8px">
          <div><div style="font-weight:600;font-size:15px"><?php echo sanitize($m['subject']); ?></div><div style="font-size:11px;color:var(--text-muted)"><?php echo timeAgo($m['created_at']); ?></div></div>
          <span class="badge badge-<?php echo $m['status']==='replied'?'success':($m['status']==='closed'?'muted':'warning'); ?>"><?php echo ucfirst($m['status']); ?></span>
        </div>
        <div style="font-size:14px;color:var(--text-body);padding:12px;background:var(--bg-light);border-radius:var(--r-sm);margin-bottom:8px"><?php echo nl2br(sanitize($m['message'])); ?></div>
        <?php if($m['reply']): ?>
        <div style="display:flex;gap:10px;align-items:flex-start">
          <div style="width:32px;height:32px;background:var(--sage);border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-size:12px;font-weight:700;flex-shrink:0">A</div>
          <div style="flex:1"><div style="font-size:11px;color:var(--text-muted);margin-bottom:4px">Admin replied <?php echo $m['replied_at']?timeAgo($m['replied_at']):''; ?></div><div style="font-size:14px;color:var(--text-body);padding:12px;background:rgba(90,143,106,.08);border-radius:var(--r-sm);border-left:3px solid var(--sage)"><?php echo nl2br(sanitize($m['reply'])); ?></div></div>
        </div>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>
<div>
  <div class="card" id="newMsgForm">
    <div class="card-header"><h3>✏️ Contact Support</h3></div>
    <div class="card-body">
      <p style="font-size:13px;color:var(--text-muted);margin-bottom:18px">Our support team typically responds within 24 hours.</p>
      <form method="POST">
        <?php echo csrfField(); ?>
        <div class="form-group"><label class="form-label">Subject</label><select name="subject" class="form-select"><option>Support Request</option><option>Crisis Support</option><option>Technical Issue</option><option>General Question</option><option>Feedback</option></select></div>
        <div class="form-group"><label class="form-label">Your Message</label><textarea name="message" class="form-control auto-resize" rows="6" required placeholder="Tell us how we can help..." maxlength="2000"></textarea></div>
        <button type="submit" name="send_message" class="btn btn-primary btn-block">Send Message ✉️</button>
      </form>
    </div>
  </div>
  <div class="card mt-4" style="border-left:4px solid var(--danger)"><div class="card-body"><div style="font-weight:700;margin-bottom:8px">🆘 Need Immediate Help?</div><p style="font-size:13px;color:var(--text-muted)">If you're in crisis, don't wait for a response.</p><button class="emergency-btn mt-2" onclick="triggerEmergency()">🆘 Emergency Resources</button></div></div>
</div>
</div>
<style>@media(max-width:900px){.msg-layout{grid-template-columns:1fr !important}}</style>
<?php include __DIR__.'/../includes/footer.php'; ?>
