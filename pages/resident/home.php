<?php
require_once __DIR__.'/../../includes/layout.php';
require_once __DIR__.'/../../api/v1/config/database.php';
require_once __DIR__.'/../../api/v1/utils/auth.php';
start_api_session(); if(empty($_SESSION['user'])||!in_array($_SESSION['user']['role'],['resident','admin'],true)){header('Location:/projects/ecokampala/pages/login.php');exit;}
$firstName = trim(explode(' ', (string)($_SESSION['user']['name'] ?? 'there'))[0]);
page_start('Home',['role'=>'resident','active'=>'home','heading'=>t('Hello').', '.$firstName.'!','sub'=>'Here is your waste service overview for today.']);
?>
<div id="alert" class="alert error" hidden></div>

<div class="hero">
  <div class="eyebrow">Report in seconds</div>
  <h2 style="margin:.3rem 0 .4rem;font-size:1.2rem">Report missed pickup or dumping</h2>
  <p class="lead" style="margin:0 0 .85rem">Instant dispatch to your Division Waste Officer.</p>
  <a class="btn" style="background:#fff;color:var(--teal-700)" href="/projects/ecokampala/pages/resident/report-new.php"><?php echo ek_icon('report'); ?> Report waste issue</a>
</div>

<div class="grid grid-2" style="margin-top:1rem">
  <div class="card card-pad">
    <div class="stat" style="padding:0">
      <div class="label">EcoPoints balance</div>
      <div class="value" id="statPoints">-</div>
      <div class="meta" id="statGoal">Goal progress -</div>
    </div>
  </div>
  <div class="card card-pad">
    <div class="stat" style="padding:0">
      <div class="label">Unread notifications</div>
      <div class="value" id="statNotif">-</div>
      <div class="meta"><a href="/projects/ecokampala/pages/resident/notifications.php">Open notifications</a></div>
    </div>
  </div>
</div>

<div class="card card-pad" style="margin-top:1rem">
  <div class="section-title"><?php echo ek_icon('clock'); ?> Upcoming pickup</div>
  <div style="display:flex;justify-content:space-between;gap:.75rem;align-items:flex-start">
    <div>
      <div style="font-size:1.05rem;font-weight:800;color:var(--ink)" id="statNext">-</div>
      <div class="muted" id="statNextMeta">-</div>
      <div class="muted" style="margin-top:.3rem">Crew: <span id="statCrew">-</span></div>
    </div>
    <a class="btn btn-secondary" href="/projects/ecokampala/pages/resident/schedule.php">Schedule</a>
  </div>
</div>

<h3 class="section-title" style="margin-top:1.1rem"><?php echo ek_icon('map'); ?> Community essentials</h3>
<div class="grid grid-2">
  <a class="list-card" href="/projects/ecokampala/pages/resident/depots.php">
    <div style="display:flex;gap:.6rem;align-items:center"><div class="icon-tile"><?php echo ek_icon('pin'); ?></div><div><strong>Drop-off points</strong><div class="help">Map &amp; open hours</div></div></div>
  </a>
  <a class="list-card" href="/projects/ecokampala/pages/resident/guides.php">
    <div style="display:flex;gap:.6rem;align-items:center"><div class="icon-tile"><?php echo ek_icon('list'); ?></div><div><strong>Sorting guide</strong><div class="help">Batteries, PCB &amp; glass</div></div></div>
  </a>
  <a class="list-card" href="/projects/ecokampala/pages/resident/my-collector.php">
    <div style="display:flex;gap:.6rem;align-items:center"><div class="icon-tile"><?php echo ek_icon('truck'); ?></div><div><strong>My collector</strong><div class="help">Rate &amp; tip your crew</div></div></div>
  </a>
  <a class="list-card" href="/projects/ecokampala/pages/resident/help.php">
    <div style="display:flex;gap:.6rem;align-items:center"><div class="icon-tile"><?php echo ek_icon('user'); ?></div><div><strong>LC1 &amp; KCCA hotline</strong><div class="help">Local support</div></div></div>
  </a>
</div>

<div class="card card-pad" style="margin-top:1rem">
  <div class="section-title"><?php echo ek_icon('list'); ?> Recent community activity</div>
  <div id="activity" class="list"><div class="empty">Loading...</div></div>
</div>

<div class="kpi-strip" style="margin-top:1rem">
  <div class="kpi"><div class="muted">Zone</div><strong id="zoneName">-</strong></div>
  <div class="kpi"><div class="muted">Level</div><strong id="levelName">-</strong></div>
</div>

<script>
(async()=>{
  try{
    const d = await App.api('/home');
    document.getElementById('statPoints').textContent=d.points.balance;
    document.getElementById('statGoal').textContent=`Goal progress ${d.points.goal_progress}% of ${d.points.goal}`;
    document.getElementById('statNotif').textContent=d.unread_notifications;
    document.getElementById('zoneName').textContent=d.resident.zone||'Not set';
    document.getElementById('levelName').textContent=d.resident.level||'-';
    if(d.next_pickup){ document.getElementById('statNext').textContent=App.fmtDate(d.next_pickup.pickup_date); document.getElementById('statNextMeta').textContent=`${d.next_pickup.time_window} • ${d.next_pickup.waste_type}`; document.getElementById('statCrew').textContent=d.next_pickup.crew_name||'Assigned crew'; }
    else { document.getElementById('statNext').textContent='No upcoming pickup'; document.getElementById('statNextMeta').textContent='Schedule not available'; }
    const act=document.getElementById('activity'); act.innerHTML='';
    if(!d.recent_activity.length){ act.innerHTML='<div class="empty">No recent activity.</div>'; }
    d.recent_activity.forEach(a=>{ const el=document.createElement('div'); el.className='list-item'; el.innerHTML=`<div><strong>${App.esc(a.description)}</strong><div class="muted">${App.fmtDateTime(a.created_at)}</div></div><span class="badge ${a.points<0?'warn':''}">${a.points>0?'+':''}${a.points}</span>`; act.appendChild(el); });
  }catch(e){ App.setAlert(document.getElementById('alert'),'error',e.message||'Failed to load dashboard.'); }
})();
</script>
<?php page_end(['role'=>'resident']); ?>
