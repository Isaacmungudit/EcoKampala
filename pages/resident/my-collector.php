<?php
require_once __DIR__.'/../../includes/layout.php';
require_once __DIR__.'/../../api/v1/config/database.php';
require_once __DIR__.'/../../api/v1/utils/auth.php';
start_api_session(); if(empty($_SESSION['user'])||!in_array($_SESSION['user']['role'],['resident','admin'],true)){header('Location:/projects/ecokampala/pages/login.php');exit;}
page_start('My Collector',['role'=>'resident','active'=>'collector','heading'=>'My collector','sub'=>'Your assigned collection crew, rating and optional tip.']);
?>
<div id="alert" class="alert error" hidden></div><div id="ok" class="alert success" hidden></div>

<div class="card card-pad" style="margin-bottom:1rem"><div class="section-title">Your collection crew</div><div id="crew" class="muted">Loading...</div></div>

<div class="card card-pad">
  <div class="section-title">How was your collection?</div>
  <form id="rateForm">
    <div class="field"><label>Rating (1–5)</label><select id="rating"><option value="5">5 — Excellent</option><option value="4">4 — Good</option><option value="3">3 — Okay</option><option value="2">2 — Poor</option><option value="1">1 — Bad</option></select></div>
    <div class="field"><label>Tell us more (optional)</label><textarea id="comment" maxlength="255" placeholder="Share your experience with the crew"></textarea></div>
    <div class="field"><label>Add a thank-you tip (UGX)</label>
      <div class="pill-row" style="margin-bottom:.5rem">
        <button type="button" class="pill" data-tip="0">No tip</button>
        <button type="button" class="pill" data-tip="1000">1,000</button>
        <button type="button" class="pill" data-tip="2000">2,000</button>
        <button type="button" class="pill" data-tip="5000">5,000</button>
      </div>
      <input id="tip_amount" type="number" min="0" step="100" placeholder="Other amount">
    </div>
    <button class="btn btn-primary btn-block" type="submit">Submit rating</button>
  </form>
  <p class="help" style="margin-top:.6rem">Tip is recorded only. No mobile money payment is processed unless a confirmed integration exists.</p>
</div>
<script>
let crewId=null;
document.querySelectorAll('[data-tip]').forEach(b=>b.addEventListener('click',()=>{ document.getElementById('tip_amount').value=b.dataset.tip; document.querySelectorAll('[data-tip]').forEach(x=>x.classList.remove('active')); b.classList.add('active'); }));
(async()=>{ try{ const d=await App.api('/collector'); const c=d.item; const el=document.getElementById('crew'); if(!c){ el.textContent='No collector assigned yet.'; return; } crewId=c.id; el.innerHTML=`<div style="display:flex;gap:.75rem;align-items:center"><div class="brand-mark" style="width:46px;height:46px">${App.esc((c.name||'EK').slice(0,2).toUpperCase())}</div><div><strong style="font-size:1.05rem">${App.esc(c.name)}</strong><div class="muted">Truck ${App.esc(c.truck_number||'-')} • ${App.esc(c.driver_name||'-')}</div><div class="badge chip-accent">${App.esc(c.rating_avg||0)} ★ (${c.rating_count||0})</div></div></div><a class="btn btn-secondary" style="margin-top:.75rem" href="tel:${encodeURIComponent(c.contact_phone||'')}">Call crew</a>`; }catch(e){ App.setAlert(alert,'error',e.message); }})();
document.getElementById('rateForm').addEventListener('submit', async e=>{ e.preventDefault(); if(!crewId){ App.setAlert(alert,'error','No collector assigned.'); return; } try{ await App.api('/ratings',{method:'POST',body:{crew_id:crewId,rating:Number(rating.value),comment:comment.value,tip_amount:tip_amount.value}}); App.setAlert(ok,'success','Rating submitted.'); e.target.reset(); }catch(err){ App.setAlert(alert,'error',err.message); }});
const alert=document.getElementById('alert'), ok=document.getElementById('ok');
</script>
<?php page_end(['role'=>'resident']); ?>
