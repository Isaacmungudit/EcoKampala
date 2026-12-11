<?php
require_once __DIR__ . '/../includes/layout.php';
page_start('Forgot Password', ['role'=>'public','body_class'=>'auth-page']);
?>
<div class="auth-wrap"><div class="card auth-card">
  <div class="auth-header">
    <div class="brand" style="justify-content:center"><div class="brand-mark"><?php echo ek_icon('recycling'); ?></div><div>EcoKampala</div></div>
    <div class="auth-tagline">A cleaner Kampala, together</div>
    <h1>Forgot your password?</h1>
    <p>Enter the mobile number linked to your account. SMS delivery must be configured before production password resets can be used.</p>
  </div>
  <div id="alert" class="alert error" hidden></div><div id="ok" class="alert success" hidden></div>
  <form id="forgotForm" novalidate>
    <div class="field"><label for="mobile">Mobile number</label><input id="mobile" placeholder="+256 7XX XXX XXX" required><div class="help">Use the mobile number you registered with EcoKampala.</div><div class="error" data-error="mobile"></div></div>
    <button class="btn btn-primary btn-block" type="submit">Send reset code</button>
  </form>
  <form id="resetForm" novalidate style="margin-top:1rem;display:none">
    <div class="field"><label for="otp">6-digit verification code</label><input id="otp" maxlength="6" inputmode="numeric" placeholder="123456"><div class="error" data-error="otp"></div></div>
    <div class="field"><label for="new_password">New password</label><input id="new_password" type="password" minlength="8" placeholder="At least 8 characters"><div class="error" data-error="new_password"></div></div>
    <div class="field"><label for="confirm_password">Confirm password</label><input id="confirm_password" type="password" minlength="8" placeholder="Re-enter password"><div class="error" data-error="confirm_password"></div></div>
    <button class="btn btn-primary btn-block" type="submit">Reset password</button>
  </form>
  <div class="auth-links"><a href="/projects/ecokampala/pages/login.php">Back to sign in</a></div>
  <p class="help" style="text-align:center;margin-top:.6rem">Your collections and EcoPoints stay safe while you reset your password.</p>
</div></div>
<script>
document.getElementById('forgotForm').addEventListener('submit', async (e)=>{
  e.preventDefault(); App.setAlert(document.getElementById('alert'),'error',''); App.setAlert(document.getElementById('ok'),'success','');
  const mobile=document.getElementById('mobile').value.trim();
  if(!/^\+?2567\d{8}$/.test(mobile.replace(/\s+/g,''))){document.querySelector('[data-error="mobile"]').textContent='Use format +2567XXXXXXXX.';return;}
  const btn=e.target.querySelector('button'); btn.disabled=true; btn.textContent='Requesting...';
  try{ const r=await App.api('/auth/password/forgot',{method:'POST',body:{mobile}}); App.setAlert(document.getElementById('ok'),'success',r.dev_otp?`Local development reset code: ${r.dev_otp}`:r.message); document.getElementById('resetForm').style.display='block'; sessionStorage.setItem('resetMobile',mobile); }
  catch(err){ App.setAlert(document.getElementById('alert'),'error',err.message||'Request failed.'); }
  finally{ btn.disabled=false; btn.textContent='Send reset code'; }
});
document.getElementById('resetForm').addEventListener('submit', async (e)=>{
  e.preventDefault(); App.setAlert(document.getElementById('alert'),'error',''); document.querySelectorAll('#resetForm [data-error]').forEach(el=>el.textContent='');
  const mobile=sessionStorage.getItem('resetMobile')||document.getElementById('mobile').value.trim();
  const otp=document.getElementById('otp').value.trim(); const np=document.getElementById('new_password').value; const cp=document.getElementById('confirm_password').value;
  let ok=true; if(!/^\d{6}$/.test(otp)){document.querySelector('[data-error="otp"]').textContent='Enter 6-digit code.';ok=false;} if(np.length<8){document.querySelector('[data-error="new_password"]').textContent='Minimum 8 characters.';ok=false;} if(np!==cp){document.querySelector('[data-error="confirm_password"]').textContent='Passwords do not match.';ok=false;} if(!ok) return;
  const btn=e.target.querySelector('button'); btn.disabled=true; btn.textContent='Resetting...';
  try{ await App.api('/auth/password/reset',{method:'POST',body:{mobile,otp,new_password:np}}); App.setAlert(document.getElementById('ok'),'success','Password reset successful. You can now sign in.'); setTimeout(()=>location.href='/projects/ecokampala/pages/login.php',900); }
  catch(err){ App.setAlert(document.getElementById('alert'),'error',err.message||'Reset failed.'); }
  finally{ btn.disabled=false; btn.textContent='Reset password'; }
});
</script>
<?php page_end(['role'=>'public']); ?>
