<?php
require_once __DIR__.'/../../includes/layout.php';
require_once __DIR__.'/../../api/v1/config/database.php';
require_once __DIR__.'/../../api/v1/utils/auth.php';
start_api_session(); if(empty($_SESSION['user'])||!in_array($_SESSION['user']['role'],['collector','admin'])){header('Location:/projects/ecokampala/pages/login.php');exit;}
page_start('Profile',['role'=>'collector','active'=>'profile','heading'=>'Profile','sub'=>'Your collector account, crew and rating.']);
?>
<div id="alert" class="alert error" hidden></div>
<div class="card card-pad" id="profile"><div class="empty">Loading...</div></div>
<script>
(async()=>{ try{ const d=await App.api('/collector/profile'); const c=d.item; document.getElementById('profile').innerHTML=`<div style="display:flex;gap:.9rem;align-items:center"><div class="brand-mark" style="width:56px;height:56px">${App.esc((c.full_name||'EK').slice(0,2).toUpperCase())}</div><div><h2 style="margin:0;font-size:1.15rem">${App.esc(c.full_name||'-')}</h2><div class="muted">${App.esc(c.mobile||'-')}</div><div class="badge chip-accent" style="margin-top:.3rem">${App.esc(c.rating_avg||0)} ★ (${c.rating_count||0})</div></div></div><hr class="divider"><div class="kpi-strip"><div class="kpi"><div class="muted">Crew</div><strong>${App.esc(c.crew_name||'-')}</strong></div><div class="kpi"><div class="muted">Truck</div><strong>${App.esc(c.truck_number||'-')}</strong></div><div class="kpi"><div class="muted">Language</div><strong>${App.esc(c.preferred_language||'en')}</strong></div></div><hr class="divider"><div class="list"><a class="list-item" href="/projects/ecokampala/pages/collector/route.php"><div><strong>Today's route</strong><div class="help">Stops and progress</div></div><span class="material-symbols-rounded" style="color:var(--muted)">chevron_right</span></a><a class="list-item" href="/projects/ecokampala/pages/logout.php"><div><strong style="color:var(--danger)">Sign out of account</strong></div><span class="material-symbols-rounded" style="color:var(--muted)">chevron_right</span></a></div>`; }catch(e){ App.setAlert(document.getElementById('alert'),'error',e.message); }})();
</script>
<?php page_end(['role'=>'collector']); ?>
