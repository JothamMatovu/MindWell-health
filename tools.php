<?php
require_once __DIR__.'/../includes/config.php'; requireLogin();
$pageTitle='Self-Help Tools'; $activeNav='tools'; $db=getDB();
$tips=$db->query("SELECT * FROM tips WHERE is_active=1 ORDER BY RAND() LIMIT 8")->fetchAll();
include __DIR__.'/../includes/header.php';
?>
<div style="background:linear-gradient(135deg,var(--sage-dark),var(--sky-dark));border-radius:var(--r-lg);padding:28px;margin-bottom:24px;color:#fff">
  <h2 style="color:#fff;margin-bottom:6px">🛠️ Self-Help Tools</h2>
  <p style="opacity:.85;margin:0;font-size:14px">Practical techniques to help you manage stress, anxiety, and difficult emotions in real time.</p>
</div>

<div class="grid-2 mb-4">
  <div class="card">
    <div class="card-header"><h3>🌬️ Box Breathing</h3></div>
    <div class="card-body" style="text-align:center">
      <p style="font-size:13px;color:var(--text-muted);margin-bottom:20px">A powerful technique to calm your nervous system. Inhale 4s → Hold 4s → Exhale 4s → Hold 4s.</p>
      <div class="breathing-circle" id="breathingCircle"><span id="breathingText">Click Start</span></div>
      <div style="display:flex;gap:16px;justify-content:center;font-size:12px;color:var(--text-muted);margin:16px 0">
        <span>Inhale 4s</span><span>•</span><span>Hold 4s</span><span>•</span><span>Exhale 4s</span><span>•</span><span>Hold 4s</span>
      </div>
      <button class="btn btn-primary" id="breathingBtn" onclick="startBreathing()">▶ Start</button>
    </div>
  </div>

  <div class="card">
    <div class="card-header"><h3>🌿 5-4-3-2-1 Grounding</h3></div>
    <div class="card-body">
      <p style="font-size:13px;color:var(--text-muted);margin-bottom:16px">Anchor yourself to the present moment when anxiety spikes.</p>
      <div id="gStart"><button class="btn btn-sky btn-block" onclick="startG()">▶ Begin Exercise</button></div>
      <div id="gStep" style="display:none">
        <div style="background:var(--bg-light);border-radius:var(--r-md);padding:20px;text-align:center;margin-bottom:16px">
          <div id="gEmoji" style="font-size:42px;margin-bottom:8px"></div>
          <div id="gTitle" style="font-size:18px;font-weight:700;color:var(--text-head);margin-bottom:6px"></div>
          <div id="gDesc" style="font-size:14px;color:var(--text-muted)"></div>
        </div>
        <div style="text-align:center;margin-bottom:12px"><span id="gProg" style="font-size:12px;color:var(--text-muted)"></span></div>
        <button class="btn btn-primary btn-block" onclick="nextG()">Next →</button>
      </div>
      <div id="gDone" style="display:none;text-align:center"><div style="font-size:42px">✅</div><h4 class="mt-2">Well done!</h4><p style="font-size:13px;color:var(--text-muted)">Grounding complete.</p><button class="btn btn-secondary btn-sm mt-3" onclick="resetG()">Start Again</button></div>
    </div>
  </div>
</div>

<div class="grid-2 mb-4">
  <div class="card">
    <div class="card-header"><h3>💪 Muscle Relaxation (PMR)</h3></div>
    <div class="card-body">
      <p style="font-size:13px;color:var(--text-muted);margin-bottom:16px">Tense and release each muscle group to melt away physical tension.</p>
      <div id="pmrStart"><button class="btn btn-primary btn-block" onclick="startPMR()">▶ Start PMR</button></div>
      <div id="pmrStep" style="display:none">
        <div style="background:var(--bg-light);border-radius:var(--r-md);padding:20px;text-align:center;margin-bottom:16px">
          <div id="pmrEmoji" style="font-size:40px;margin-bottom:8px"></div>
          <div id="pmrTitle" style="font-size:17px;font-weight:700;color:var(--text-head);margin-bottom:6px"></div>
          <div id="pmrInstr" style="font-size:13px;color:var(--text-muted)"></div>
          <div id="pmrTimer" style="font-size:32px;font-weight:700;color:var(--sage);margin-top:12px"></div>
        </div>
        <div class="progress mb-3"><div class="progress-fill" id="pmrProg" style="width:0"></div></div>
        <button class="btn btn-secondary btn-block" onclick="skipPMR()">Skip →</button>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-header"><h3>🙏 Gratitude Practice</h3></div>
    <div class="card-body">
      <p style="font-size:13px;color:var(--text-muted);margin-bottom:16px">Write 3 things you're grateful for today to boost your wellbeing.</p>
      <div style="display:flex;flex-direction:column;gap:10px;margin-bottom:16px">
        <input type="text" class="form-control" placeholder="1. I'm grateful for..." id="g1">
        <input type="text" class="form-control" placeholder="2. I'm grateful for..." id="g2">
        <input type="text" class="form-control" placeholder="3. I'm grateful for..." id="g3">
      </div>
      <button class="btn btn-primary btn-block" onclick="saveGratitude()">Save to Journal 📓</button>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header"><h3>💡 Wellness Tips</h3></div>
  <div class="card-body">
    <div class="grid-2">
      <?php foreach($tips as $tip): ?><div style="background:var(--bg-light);border-radius:var(--r-md);padding:16px;border-left:3px solid var(--sage)"><span class="category-badge cat-<?php echo $tip['category']; ?>"><?php echo ucfirst($tip['category']); ?></span><p style="font-size:14px;color:var(--text-body);margin:10px 0 0"><?php echo sanitize($tip['tip']); ?></p></div><?php endforeach; ?>
    </div>
  </div>
</div>

<script>
const gPhases=[
  {n:5,emoji:'👁️',title:'5 things you can SEE',desc:'Look around and name 5 things you can see right now.'},
  {n:4,emoji:'✋',title:'4 things you can TOUCH',desc:'Touch 4 things near you. Notice their texture.'},
  {n:3,emoji:'👂',title:'3 things you can HEAR',desc:'Listen carefully. Name 3 sounds around you.'},
  {n:2,emoji:'👃',title:'2 things you can SMELL',desc:'Take a deep breath. What 2 smells can you notice?'},
  {n:1,emoji:'👅',title:'1 thing you can TASTE',desc:'Notice the taste in your mouth right now.'},
];
let gi=0;
function startG(){gi=0;document.getElementById('gStart').style.display='none';document.getElementById('gStep').style.display='block';showG();}
function showG(){const p=gPhases[gi];document.getElementById('gEmoji').textContent=p.emoji;document.getElementById('gTitle').textContent=p.title;document.getElementById('gDesc').textContent=p.desc;document.getElementById('gProg').textContent='Step '+(gi+1)+' of 5';}
function nextG(){if(gi<4){gi++;showG();}else{document.getElementById('gStep').style.display='none';document.getElementById('gDone').style.display='block';}}
function resetG(){document.getElementById('gDone').style.display='none';document.getElementById('gStart').style.display='block';}

const pmrSteps=[
  {emoji:'👣',title:'Feet & Toes',instr:'Curl your toes tightly... hold... release.',secs:10},
  {emoji:'🦵',title:'Calves',instr:'Flex your calves... hold... release.',secs:10},
  {emoji:'🤲',title:'Hands',instr:'Make tight fists... hold... release.',secs:10},
  {emoji:'💪',title:'Arms',instr:'Flex your arms... hold... release.',secs:10},
  {emoji:'🏋️',title:'Shoulders',instr:'Shrug shoulders to ears... hold... release.',secs:10},
  {emoji:'😬',title:'Face',instr:'Scrunch all facial muscles... hold... release.',secs:10},
];
let pmrI=0,pmrT=null;
function startPMR(){pmrI=0;document.getElementById('pmrStart').style.display='none';document.getElementById('pmrStep').style.display='block';runPMR();}
function runPMR(){
  if(pmrI>=pmrSteps.length){document.getElementById('pmrStep').innerHTML='<div style="text-align:center;padding:20px"><div style="font-size:48px">✅</div><h4 class="mt-2">PMR Complete!</h4><p style="font-size:13px;color:var(--text-muted)">Notice how relaxed your body feels.</p><button class="btn btn-secondary btn-sm mt-3" onclick="location.reload()">Start Again</button></div>';return;}
  const s=pmrSteps[pmrI];
  document.getElementById('pmrEmoji').textContent=s.emoji;document.getElementById('pmrTitle').textContent=s.title;document.getElementById('pmrInstr').textContent=s.instr;
  document.getElementById('pmrProg').style.width=((pmrI+1)/pmrSteps.length*100)+'%';
  let t=s.secs;document.getElementById('pmrTimer').textContent=t;clearInterval(pmrT);
  pmrT=setInterval(()=>{t--;document.getElementById('pmrTimer').textContent=t;if(t<=0){clearInterval(pmrT);pmrI++;runPMR();}},1000);
}
function skipPMR(){clearInterval(pmrT);pmrI++;runPMR();}
function saveGratitude(){
  const items=[document.getElementById('g1').value,document.getElementById('g2').value,document.getElementById('g3').value].filter(v=>v.trim());
  if(!items.length){showToast('Please fill in at least one item.','warning');return;}
  window.location.href='<?php echo APP_URL; ?>/user/journal.php?new=1&content='+encodeURIComponent('Gratitude List — '+new Date().toLocaleDateString()+'\n\n'+items.map((v,i)=>(i+1)+'. '+v).join('\n'));
}
</script>
<?php include __DIR__.'/../includes/footer.php'; ?>
