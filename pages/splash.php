<?php
require_once __DIR__.'/../includes/layout.php';
require_once __DIR__.'/../api/v1/config/database.php';
require_once __DIR__.'/../api/v1/utils/auth.php';
start_api_session();
$base='/projects/ecokampala';
if(!empty($_SESSION['user'])){ header('Location: '.$base.'/index.php'); exit; }
page_start('EcoKampala',['role'=>'public','body_class'=>'splash-page']);
?>
<div class="splash-shell">
  <div class="splash" role="status" aria-label="Loading EcoKampala">
    <div class="splash-logo"><?php echo ek_icon('recycling'); ?></div>
    <h1>EcoKampala</h1>
    <div class="tag">A cleaner Kampala, together</div>
    <div class="sub">Smart waste collection &amp; recycling rewards</div>
    <div class="splash-bar"><span></span></div>
    <a class="splash-skip" id="skip" href="<?php echo $base; ?>/pages/login.php">Continue to sign in</a>
  </div>
  <div class="splash-foot">Kampala &bull; Uganda</div>
</div>
<script>
(function(){
  const go=()=>location.replace('<?php echo $base; ?>/pages/login.php');
  document.getElementById('skip').addEventListener('click',e=>{e.preventDefault();go();});
  setTimeout(go,1900);
})();
</script>
<?php page_end(['role'=>'public']); ?>
