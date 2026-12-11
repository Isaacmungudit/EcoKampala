<?php
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../api/v1/config/database.php';
require_once __DIR__ . '/../api/v1/utils/auth.php';
start_api_session();
load_env(__DIR__ . '/../.env');
$devOtps = [];
if ((getenv('APP_ENV') ?: 'production') !== 'production') {
  $devOtps = $_SESSION['dev_last_otp']['verify_mobile'] ?? [];
}
$devOtp = $devOtps ? (string)end($devOtps) : '';
page_start('Verify OTP', ['role'=>'public','body_class'=>'auth-page']);
?>
<div class="auth-wrap"><div class="card card-pad auth-card">
  <div class="auth-header">
    <div class="brand" style="justify-content:center"><div class="brand-mark"><?php echo ek_icon('recycling'); ?></div><div>EcoKampala</div></div>
    <div class="auth-tagline">A cleaner Kampala, together</div>
    <h1>Check your SMS</h1>
    <p>Enter the 6-digit verification code. SMS delivery must be configured before production use.</p>
  </div>
  <?php if ($devOtp !== ''): ?>
  <div class="alert success" style="margin-bottom:1rem">Dev mode: your verification code is <strong style="font-size:1.15em"><?php echo e($devOtp); ?></strong></div>
  <?php endif; ?>
  <div id="alert" class="alert error" hidden></div>
  <div id="ok" class="alert success" hidden></div>
  <form id="otpForm" novalidate>
    <div class="field"><label for="otp">6-digit verification code</label><input id="otp" inputmode="numeric" maxlength="6" pattern="\d{6}" placeholder="123456" required><div class="help">In local development, use the test code shown above.</div><div class="error" data-error="otp"></div></div>
    <button class="btn btn-primary btn-block" type="submit">Verify &amp; sign in</button>
  </form>
  <div style="display:flex;justify-content:space-between;align-items:center;gap:1rem;margin-top:1rem">
    <button id="resendBtn" class="btn btn-secondary" type="button">Resend SMS code</button>
    <span class="muted" id="countdown" style="font-size:.8rem"></span>
  </div>
  <p class="help" style="text-align:center;margin-top:.75rem">Keep your code private. EcoKampala support will never ask you to share it.</p>
  <div class="auth-links"><a href="/projects/ecokampala/pages/login.php">Back to sign in</a></div>
</div></div>
<script>
let seconds = 60; const cd = document.getElementById('countdown'); const resendBtn = document.getElementById('resendBtn');
function tick(){ cd.textContent = seconds>0 ? `Resend in ${seconds}s` : ''; resendBtn.disabled = seconds>0; if(seconds>0){seconds--; setTimeout(tick,1000);} }
tick();
document.getElementById('resendBtn').addEventListener('click', async () => {
  const mobile = sessionStorage.getItem('pendingVerifyMobile') || '';
  try { await App.api('/auth/otp/resend', {method:'POST', body:{mobile}}); seconds=60; tick(); App.setAlert(document.getElementById('ok'),'success','A new local development code was created. SMS delivery requires a provider.'); }
  catch(err){ App.setAlert(document.getElementById('alert'),'error',err.message||'Unable to resend.'); }
});
document.getElementById('otpForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  App.setAlert(document.getElementById('alert'),'error',''); App.setAlert(document.getElementById('ok'),'success','');
  const otp = document.getElementById('otp').value.trim();
  if (!/^\d{6}$/.test(otp)) { document.querySelector('[data-error="otp"]').textContent='Enter a valid 6-digit code.'; return; }
  const mobile = sessionStorage.getItem('pendingVerifyMobile') || '';
  const btn = e.target.querySelector('button[type=submit]'); btn.disabled=true; btn.textContent='Verifying...';
  try {
    await App.api('/auth/verify-otp', {method:'POST', body:{mobile, otp}});
    App.setAlert(document.getElementById('ok'),'success','Mobile number verified. Redirecting to login...');
    setTimeout(()=>location.href='/projects/ecokampala/pages/login.php', 900);
  } catch(err){ App.setAlert(document.getElementById('alert'),'error',err.message||'Verification failed.'); }
  finally { btn.disabled=false; btn.textContent='Verify'; }
});
</script>
<?php page_end(['role'=>'public']); ?>
