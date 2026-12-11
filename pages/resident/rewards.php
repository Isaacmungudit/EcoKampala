<?php
require_once __DIR__.'/../../includes/layout.php';
require_once __DIR__.'/../../api/v1/config/database.php';
require_once __DIR__.'/../../api/v1/utils/auth.php';
start_api_session(); if(empty($_SESSION['user'])||!in_array($_SESSION['user']['role'],['resident','admin'],true)){header('Location:/projects/ecokampala/pages/login.php');exit;}
page_start('Rewards',['role'=>'resident','active'=>'rewards','heading'=>'Rewards & EcoPoints','sub'=>'Points are awarded only by server-side verified actions.']);
?>
<div id="alert" class="alert error" hidden></div><div id="ok" class="alert success" hidden></div>

<div class="hero">
  <div class="eyebrow">EcoPoints &amp; rewards</div>
  <div style="font-size:2.1rem;font-weight:800;margin:.2rem 0 0" id="balance">-</div>
  <div style="color:rgba(255,255,255,.85);margin-bottom:.6rem">points available</div>
  <div style="display:flex;gap:1rem;flex-wrap:wrap">
    <div><div class="eyebrow" style="color:var(--mint)">Goal</div><strong id="goal">-</strong></div>
    <div><div class="eyebrow" style="color:var(--mint)">Level</div><strong id="level">-</strong></div>
    <div><div class="eyebrow" style="color:var(--mint)">Zone</div><strong id="zone">-</strong></div>
  </div>
</div>

<div class="card card-pad" style="margin-top:1rem"><div class="section-title"><?php echo ek_icon('gift'); ?> Available rewards</div><div id="catalog" class="list"></div></div>
<div class="card card-pad" style="margin-top:1rem"><div class="section-title">Ways to earn points</div><div id="ways" class="list"></div></div>
<div class="card card-pad" style="margin-top:1rem"><div class="section-title"><?php echo ek_icon('check'); ?> Redemption history</div><div id="redemptions" class="list"></div></div>
<div class="card card-pad" style="margin-top:1rem"><div class="section-title"><?php echo ek_icon('list'); ?> Points transactions</div><div id="tx" class="list"></div></div>
<div class="card card-pad" style="margin-top:1rem"><div class="section-title">Division standings</div><div class="table-wrap"><table><thead><tr><th>Resident</th><th>Zone</th><th>Balance</th></tr></thead><tbody id="standings"></tbody></table></div></div>

<script>
async function load(){
  try{
    const [sum,cat,ways,red,tx,st] = await Promise.all([App.api('/rewards/summary'),App.api('/rewards/catalog'),App.api('/points/ways-to-earn'),App.api('/redemptions'),App.api('/points/transactions'),App.api('/standings')]);
    document.getElementById('balance').textContent=sum.balance; document.getElementById('goal').textContent=`${sum.goal_progress}% of ${sum.goal}`; document.getElementById('level').textContent=sum.level||'-'; document.getElementById('zone').textContent=sum.zone||'Not set';
    const c=document.getElementById('catalog'); c.innerHTML=''; cat.items.forEach(r=>{ const d=document.createElement('div'); d.className='list-item'; d.innerHTML=`<div><strong>${App.esc(r.name)}</strong><div class="muted">${App.esc(r.description||'')}</div><div class="help">${r.points_cost} pts • ${App.esc(r.fulfillment_method)}</div></div><button class="btn btn-primary" data-redeem="${r.id}">Claim</button>`; c.appendChild(d); });
    c.querySelectorAll('[data-redeem]').forEach(b=>b.addEventListener('click',()=>redeem(b.dataset.redeem)));
    const w=document.getElementById('ways'); w.innerHTML=''; ways.items.forEach(i=>{ const d=document.createElement('div'); d.className='list-item'; d.innerHTML=`<div><strong>${App.esc(i.action)}</strong><div class="muted">${App.esc(i.points)}</div></div>`; w.appendChild(d); });
    document.getElementById('ways').insertAdjacentHTML('beforeend', `<div class="help">${App.esc(ways.note||'')}</div>`);
    renderList('redemptions', red.items, r=>`<div><strong>${App.esc(r.reward_name)}</strong><div class="muted">${App.esc(r.reference_code)} • ${App.fmtDateTime(r.created_at)}</div></div><span class="badge">${r.points_spent} pts</span>`, 'No redemptions yet.');
    renderList('tx', tx.items, t=>`<div><strong>${App.esc(t.description)}</strong><div class="muted">${App.fmtDateTime(t.created_at)}</div></div><span class="badge ${t.points<0?'warn':''}">${t.points>0?'+':''}${t.points}</span>`, 'No transactions yet.');
    const stBody=document.getElementById('standings'); stBody.innerHTML=''; st.items.forEach(r=>{ const tr=document.createElement('tr'); tr.innerHTML=`<td>${App.esc(r.full_name)}</td><td>${App.esc(r.zone_name||'-')}</td><td>${r.balance}</td>`; stBody.appendChild(tr); });
  }catch(e){ App.setAlert(document.getElementById('alert'),'error',e.message||'Failed to load rewards.'); }
}
function renderList(id, items, tpl, empty){ const el=document.getElementById(id); el.innerHTML=''; if(!items.length){ el.innerHTML=`<div class="empty">${empty}</div>`; return; } items.forEach(i=>{ const d=document.createElement('div'); d.className='list-item'; d.innerHTML=tpl(i); el.appendChild(d); }); }
async function redeem(id){
  if(!confirm('Redeem this reward? Points will be deducted server-side if balance is sufficient.')) return;
  try{ const r=await App.api('/redemptions',{method:'POST',body:{reward_id:Number(id)}}); App.setAlert(document.getElementById('ok'),'success','Redeemed. Reference: '+r.reference); load(); }
  catch(e){ App.setAlert(document.getElementById('alert'),'error',e.message||'Redeem failed.'); }
}
load();
</script>
<?php page_end(['role'=>'resident']); ?>
