<?php
require_once __DIR__.'/../../includes/layout.php';
require_once __DIR__.'/../../api/v1/config/database.php';
require_once __DIR__.'/../../api/v1/utils/auth.php';
start_api_session(); if(empty($_SESSION['user'])||!in_array($_SESSION['user']['role'],['collector','admin'])){header('Location:/projects/ecokampala/pages/login.php');exit;}
page_start('Post Delay',['role'=>'collector','active'=>'delay','heading'=>'Post a delay','sub'=>'Record the delay and notify residents when SMS integration is configured.']);
?>
<div id="alert" class="alert error" hidden></div><div id="ok" class="alert success" hidden></div>

<div class="card card-pad">
  <form id="form">
    <div class="section-title">Reason for delay</div>
    <div class="pill-row" style="margin-bottom:1rem">
      <label class="pill"><input type="radio" name="reason" value="Traffic congestion" checked> Traffic congestion</label>
      <label class="pill"><input type="radio" name="reason" value="Vehicle breakdown"> Vehicle breakdown</label>
      <label class="pill"><input type="radio" name="reason" value="Weather conditions"> Weather conditions</label>
      <label class="pill"><input type="radio" name="reason" value="Access issue"> Access issue</label>
      <label class="pill"><input type="radio" name="reason" value="Other"> Other</label>
    </div>
    <div class="section-title">Estimated delay</div>
    <div class="pill-row" style="margin-bottom:1rem">
      <label class="pill"><input type="radio" name="delay_minutes" value="15"> 15 min</label>
      <label class="pill"><input type="radio" name="delay_minutes" value="30" checked> 30 min</label>
      <label class="pill"><input type="radio" name="delay_minutes" value="45"> 45 min</label>
      <label class="pill"><input type="radio" name="delay_minutes" value="60"> 60 min</label>
    </div>
    <button class="btn btn-primary btn-block" type="submit">Post delay</button>
  </form>
  <p class="help" style="margin-top:.7rem">SMS dispatch is only marked true when an SMS provider confirms delivery; this demo records the delay only.</p>
</div>
<script>
document.querySelectorAll('.pill input[type=radio]').forEach(r=>r.addEventListener('change',()=>{ document.querySelectorAll(`input[name="${r.name}"]`).forEach(x=>x.closest('.pill').classList.remove('active')); r.closest('.pill').classList.add('active'); }));
document.querySelectorAll('.pill input[type=radio]:checked').forEach(r=>r.closest('.pill').classList.add('active'));
document.getElementById('form').addEventListener('submit', async e=>{ e.preventDefault(); const fd=new FormData(e.target); try{ const r=await App.api('/collector/delay',{method:'POST',body:{reason:fd.get('reason'),delay_minutes:Number(fd.get('delay_minutes'))}}); App.setAlert(ok,'success',r.message||'Delay posted.'); }catch(err){ App.setAlert(alert,'error',err.message); } });
const alert=document.getElementById('alert'), ok=document.getElementById('ok');
</script>
<?php page_end(['role'=>'collector']); ?>
