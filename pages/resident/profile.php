<?php
require_once __DIR__.'/../../includes/layout.php';
require_once __DIR__.'/../../api/v1/config/database.php';
require_once __DIR__.'/../../api/v1/utils/auth.php';
start_api_session(); if(empty($_SESSION['user'])||!in_array($_SESSION['user']['role'],['resident','admin'],true)){header('Location:/projects/ecokampala/pages/login.php');exit;}
page_start('Profile',['role'=>'resident','active'=>'profile','heading'=>'Profile & settings','sub'=>'Your account and waste activity summary.','top_action'=>'<a class="btn" href="/projects/ecokampala/pages/resident/settings.php">'.ek_icon('edit').' Edit</a>']);
?>
<div id="alert" class="alert error" hidden></div>

<div class="card card-pad">
  <div style="display:flex;gap:.9rem;align-items:center">
    <img id="photo" class="avatar" src="" alt="Profile photo" width="56" height="56">
    <div style="min-width:0">
      <h2 id="name" style="margin:0;font-size:1.15rem">-</h2>
      <div class="muted" id="mobile">-</div>
      <div class="muted" id="email">-</div>
    </div>
  </div>
  <hr class="divider">
  <div class="kpi-strip">
    <div class="kpi"><div class="muted">Kg recycled</div><strong id="kg">-</strong></div>
    <div class="kpi"><div class="muted">E-pickups</div><strong id="pickups">-</strong></div>
    <div class="kpi"><div class="muted">EcoPoints</div><strong id="points">-</strong></div>
    <div class="kpi"><div class="muted">Level</div><strong id="level">-</strong></div>
  </div>
  <hr class="divider">
  <p class="muted" style="margin:.2rem 0"><strong>Zone:</strong> <span id="zone">-</span></p>
  <p class="muted" style="margin:.2rem 0"><strong>Division:</strong> <span id="division">-</span></p>
  <p class="muted" style="margin:.2rem 0"><strong>Household:</strong> <span id="household">-</span></p>
</div>

<div class="card card-pad" style="margin-top:1rem">
  <div class="section-title"><?php echo ek_icon('settings'); ?> Preferences &amp; support</div>
  <div class="list">
    <a class="list-item" href="/projects/ecokampala/pages/resident/reports.php"><div><strong>My reports</strong><div class="help">Track submitted issues</div></div><?php echo ek_icon('arrow'); ?></a>
    <a class="list-item" href="/projects/ecokampala/pages/resident/calls.php"><div><strong>Direct calls</strong><div class="help">Community &amp; council contacts</div></div><?php echo ek_icon('arrow'); ?></a>
    <a class="list-item" href="/projects/ecokampala/pages/resident/notifications.php"><div><strong>Notifications</strong><div class="help">Your EcoKampala updates</div></div><?php echo ek_icon('arrow'); ?></a>
    <a class="list-item" href="/projects/ecokampala/pages/resident/settings.php"><div><strong>Notification preferences</strong><div class="help">SMS / voice / in-app alerts</div></div><?php echo ek_icon('arrow'); ?></a>
    <a class="list-item" href="/projects/ecokampala/pages/resident/settings.php"><div><strong>Language / Olulimi</strong><div class="help">English or Luganda</div></div><?php echo ek_icon('arrow'); ?></a>
    <a class="list-item" href="/projects/ecokampala/pages/resident/help.php"><div><strong>Local council &amp; KCCA hotline</strong><div class="help">LC1 desk &amp; waste dispatch</div></div><?php echo ek_icon('arrow'); ?></a>
    <a class="list-item" href="/projects/ecokampala/pages/logout.php"><div><strong style="color:var(--danger)">Sign out of account</strong></div><?php echo ek_icon('arrow'); ?></a>
  </div>
</div>

<script>
(async()=>{ try{ const d=await App.api('/me'); const r=d.item; document.getElementById('name').textContent=r.full_name; document.getElementById('mobile').textContent=r.mobile; document.getElementById('email').textContent=r.email||'No email set'; document.getElementById('zone').textContent=r.zone_name||'Not set'; document.getElementById('division').textContent=r.division_name||'Not set'; document.getElementById('household').textContent=(r.household_type||'Not set') + (r.household_size?` (${r.household_size})`:''); document.getElementById('level').textContent=r.resident_level||'-'; document.getElementById('points').textContent=r.points_balance??0; document.getElementById('kg').textContent=r.kilograms_recycled||0; document.getElementById('pickups').textContent=r.pickups_count||0; document.getElementById('photo').src=r.profile_photo_path?('/projects/ecokampala'+r.profile_photo_path):'data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="88" height="88"><rect width="100%" height="100%" fill="%23F2F3FF"/><text x="50%" y="54%" dominant-baseline="middle" text-anchor="middle" font-size="28" fill="%23005C55" font-family="Plus Jakarta Sans, sans-serif" font-weight="700">EK</text></svg>'; }catch(e){ App.setAlert(document.getElementById('alert'),'error',e.message||'Failed to load profile.'); }})();
</script>
<?php page_end(['role'=>'resident']); ?>
