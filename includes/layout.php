<?php
declare(strict_types=1);
require_once __DIR__ . '/../api/v1/config/database.php';
require_once __DIR__ . '/../api/v1/utils/auth.php';
require_once __DIR__ . '/i18n.php';
function e(string $v): string { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }

function ek_icon(string $name, string $class = ''): string {
  $icons = [
    'home'       => 'home',
    'calendar'   => 'calendar_month',
    'report'     => 'report',
    'gift'       => 'card_giftcard',
    'user'       => 'person',
    'list'       => 'format_list_bulleted',
    'check'      => 'check_circle',
    'clock'      => 'schedule',
    'truck'      => 'local_shipping',
    'pin'        => 'location_on',
    'recycling'  => 'recycling',
    'settings'   => 'settings',
    'notifications' => 'notifications',
    'help'       => 'support_agent',
    'phone'      => 'call',
    'arrow'      => 'chevron_right',
    'edit'       => 'edit',
    'add'        => 'add',
    'logout'     => 'logout',
    'leaf'       => 'eco',
    'map'        => 'map',
  ];
  $ligature = $icons[$name] ?? $icons['home'];
  $classes = trim('material-symbols-rounded ' . $class);
  return '<span class="' . e($classes) . '" aria-hidden="true">' . $ligature . '</span>';
}

function ek_drawer_nav(string $role): array {
  if ($role === 'admin') {
    return [
      ['dashboard','Overview','/pages/admin/dashboard.php'],
      ['users','People','/pages/admin/users.php'],
      ['reports','Reports','/pages/admin/reports.php'],
      ['operations','Operations','/pages/admin/operations.php'],
      ['depots','Depots','/pages/admin/depots.php'],
    ];
  }
  if ($role === 'authority') {
    return [
      ['dashboard','Overview','/pages/authority/dashboard.php'],
      ['reports','Reports','/pages/authority/reports.php'],
      ['operations','Operations','/pages/authority/operations.php'],
      ['depots','Depots','/pages/authority/depots.php'],
    ];
  }
  if ($role === 'depot_operator') {
    return [
      ['dashboard','Overview','/pages/depot/dashboard.php'],
      ['verify','Verify Drop-off','/pages/depot/verify.php'],
      ['history','Verification History','/pages/depot/history.php'],
    ];
  }
  if ($role === 'collector') {
    return [
      ['route',"Today's Route",'/pages/collector/route.php'],
      ['reports','Assigned Reports','/pages/collector/reports.php'],
      ['verify','Verify Drop-off','/pages/collector/verify-dropoff.php'],
      ['delay','Post Delay','/pages/collector/delay.php'],
      ['profile','Profile','/pages/collector/profile.php'],
    ];
  }
  return [
    ['home','Home','/pages/resident/home.php'],
    ['schedule','Schedule','/pages/resident/schedule.php'],
    ['reports','My Reports','/pages/resident/reports.php'],
    ['report-new','Report Issue','/pages/resident/report-new.php'],
    ['depots','Disposal Map','/pages/resident/depots.php'],
    ['guides','Sorting Guides','/pages/resident/guides.php'],
    ['rewards','Rewards','/pages/resident/rewards.php'],
    ['collector','My Collector','/pages/resident/my-collector.php'],
    ['calls','Direct Calls','/pages/resident/calls.php'],
    ['notifications','Notifications','/pages/resident/notifications.php'],
    ['profile','Profile','/pages/resident/profile.php'],
    ['settings','Settings','/pages/resident/settings.php'],
    ['help','Help','/pages/resident/help.php'],
  ];
}

function ek_bottom_nav(string $role): array {
  if ($role === 'admin') {
    return [
      ['dashboard','Overview','/pages/admin/dashboard.php','home'],
      ['users','People','/pages/admin/users.php','user'],
      ['reports','Reports','/pages/admin/reports.php','list'],
      ['operations','Ops','/pages/admin/operations.php','calendar'],
      ['depots','Depots','/pages/admin/depots.php','pin'],
    ];
  }
  if ($role === 'authority') {
    return [
      ['dashboard','Overview','/pages/authority/dashboard.php','home'],
      ['reports','Reports','/pages/authority/reports.php','report'],
      ['operations','Ops','/pages/authority/operations.php','calendar'],
      ['depots','Depots','/pages/authority/depots.php','pin'],
    ];
  }
  if ($role === 'depot_operator') {
    return [
      ['dashboard','Overview','/pages/depot/dashboard.php','home'],
      ['verify','Verify','/pages/depot/verify.php','check'],
      ['history','History','/pages/depot/history.php','list'],
    ];
  }
  if ($role === 'collector') {
    return [
      ['route','Home','/pages/collector/route.php','home'],
      ['reports','Reports','/pages/collector/reports.php','list'],
      ['verify','Verify','/pages/collector/verify-dropoff.php','check'],
      ['delay','Delay','/pages/collector/delay.php','clock'],
      ['profile','Profile','/pages/collector/profile.php','user'],
    ];
  }
  return [
    ['home','Home','/pages/resident/home.php','home'],
    ['schedule','Schedule','/pages/resident/schedule.php','calendar'],
    ['report-new','Report','/pages/resident/report-new.php','report'],
    ['rewards','Rewards','/pages/resident/rewards.php','gift'],
    ['profile','Profile','/pages/resident/profile.php','user'],
  ];
}

function page_start(string $title, array $opts = []): void {
  if (function_exists('start_api_session')) start_api_session();
  $role = $opts['role'] ?? 'public';
  $active = $opts['active'] ?? '';
  $GLOBALS['ek_active'] = $active;
  $bodyClass = $opts['body_class'] ?? '';
  $wide = ($role === 'authority');
  $base = '/projects/ecokampala';
  ?><!doctype html>
<html lang="<?php echo e(ek_locale() === 'lug' ? 'lg' : 'en'); ?>" data-locale="<?php echo e(ek_locale()); ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#005C55">
  <meta name="csrf-token" content="<?php echo e(function_exists('csrf_token') ? csrf_token() : ''); ?>">
  <title><?php echo e(t($title)); ?><?php echo $title === 'EcoKampala' ? '' : ' - EcoKampala'; ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@20..48,400,0..1,0" rel="stylesheet">
  <link rel="stylesheet" href="<?php echo $base; ?>/assets/css/app.css">
  <script src="<?php echo $base; ?>/assets/js/app.js"></script>
  <script>window.EK_I18N=<?php echo json_encode(ek_i18n_for_js(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;</script>
  <script src="<?php echo $base; ?>/assets/js/i18n.js" defer></script>
</head>
<?php if ($role === 'public'): ?>
<body class="<?php echo e(trim('auth-page ' . $bodyClass)); ?>">
<?php else: ?>
<body class="<?php echo e($bodyClass); ?>">
  <div class="app-shell<?php echo $wide ? ' admin-shell' : ''; ?>">
  <header class="topbar">
    <div class="page-title">
      <h1><?php echo e(t($opts['heading'] ?? $title)); ?></h1>
      <?php if(!empty($opts['sub'])): ?><p><?php echo e(t($opts['sub'])); ?></p><?php endif; ?>
    </div>
    <div class="actions">
      <?php if (!empty($opts['top_action'])) echo $opts['top_action']; ?>
      <form method="post" action="<?php echo $base; ?>/pages/logout.php" style="display:inline">
        <input type="hidden" name="csrf_token" value="<?php echo e(function_exists('csrf_token') ? csrf_token() : ''); ?>">
        <button class="btn" type="submit"><?php echo e(t('Sign out')); ?></button>
      </form>
    </div>
  </header>
  <main class="main">
<?php endif; ?>
<?php
}

function page_end(array $opts = []): void {
  $base = '/projects/ecokampala';
  $role = $opts['role'] ?? 'public';
  $wide = ($role === 'authority');
  $active = $GLOBALS['ek_active'] ?? '';
  if ($role !== 'public') {
    echo '</main>';
    echo $wide ? '<nav class="bottom-nav admin-bottom-nav">' : '<nav class="bottom-nav">';
    foreach (ek_bottom_nav($role) as $item) {
      [$key,$label,$href,$icon] = $item;
      echo '<a href="'.$base.$href.'" class="'.($active===$key?'active':'').'">'.ek_icon($icon).'<span>'.e(t($label)).'</span></a>';
    }
    echo '</nav>';
    echo '</div>';
  }
  if (!empty($opts['scripts'])) foreach ((array)$opts['scripts'] as $s) echo '<script src="'.$base.$s.'"></script>';
  echo '</body></html>';
}
