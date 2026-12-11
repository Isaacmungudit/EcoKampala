<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/utils/response.php';
require_once __DIR__ . '/utils/auth.php';

load_env(dirname(__DIR__, 2) . '/.env');
start_api_session();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$base = '/projects/ecokampala/api/v1';
if (str_starts_with($uri, $base)) $uri = substr($uri, strlen($base));
$uri = rtrim($uri, '/') ?: '/';

function route_match(string $pattern, string $uri, array &$params): bool {
    $regex = '#^' . preg_replace('#\{([a-zA-Z_]+)\}#', '(?P<$1>[^/]+)', $pattern) . '$#';
    if (preg_match($regex, $uri, $m)) {
        foreach ($m as $k => $v) if (is_string($k)) $params[$k] = $v;
        return true;
    }
    return false;
}

require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/ResidentController.php';
require_once __DIR__ . '/controllers/ReportsController.php';
require_once __DIR__ . '/controllers/ContentController.php';
require_once __DIR__ . '/controllers/RewardsController.php';
require_once __DIR__ . '/controllers/AccountController.php';
require_once __DIR__ . '/controllers/CollectorController.php';
require_once __DIR__ . '/controllers/AdminController.php';
require_once __DIR__ . '/controllers/DepotController.php';
require_once __DIR__ . '/controllers/AuthorityController.php';

$routes = [];
$add = function(string $m, string $p, callable $h) use (&$routes) { $routes[] = [$m, $p, $h]; };

$add('GET', '/', fn() => json_response(['status' => 'ok', 'service' => 'EcoKampala API', 'version' => 'v1']));

// Auth
$add('POST','/auth/register',[AuthController::class,'register']);
$add('POST','/auth/verify-otp',[AuthController::class,'verifyOtp']);
$add('POST','/auth/otp/resend',[AuthController::class,'resendOtp']);
$add('POST','/auth/login',[AuthController::class,'login']);
$add('POST','/auth/login/sms',[AuthController::class,'login']); // alias; SMS login can be added later
$add('POST','/auth/password/forgot',[AuthController::class,'forgotPassword']);
$add('POST','/auth/password/reset',[AuthController::class,'resetPassword']);
$add('POST','/auth/logout',[AuthController::class,'logout']);

// Home/notifications
$add('GET','/home',[ResidentController::class,'home']);
$add('GET','/notifications',[ResidentController::class,'notifications']);
$add('PATCH','/notifications/{id}/read',[ResidentController::class,'readNotification']);
$add('POST','/notifications/read-all',[ResidentController::class,'readAllNotifications']);

// Schedule
$add('GET','/schedule',[ResidentController::class,'schedule']);
$add('GET','/schedule/{id}',[ResidentController::class,'scheduleOne']);
$add('POST','/schedule/{id}/alert',[ResidentController::class,'setAlert']);
$add('DELETE','/schedule/{id}/alert',[ResidentController::class,'deleteAlert']);
$add('GET','/sync/schedule',[ResidentController::class,'schedule']);

// Reports
$add('GET','/report-categories',[ReportsController::class,'categories']);
$add('POST','/reports',[ReportsController::class,'create']);
$add('GET','/reports',[ReportsController::class,'index']);
$add('GET','/reports/{id}',[ReportsController::class,'show']);

// Depots/guides
$add('GET','/depots',[ContentController::class,'depots']);
$add('GET','/depots/{id}',[ContentController::class,'depot']);
$add('GET','/guides',[ContentController::class,'guides']);
$add('GET','/guides/{id}',[ContentController::class,'guide']);
$add('GET','/disposal-options',[ContentController::class,'disposalOptions']);

// Rewards
$add('GET','/rewards/summary',[RewardsController::class,'summary']);
$add('GET','/rewards/catalog',[RewardsController::class,'catalog']);
$add('POST','/redemptions',[RewardsController::class,'redeem']);
$add('GET','/redemptions',[RewardsController::class,'redemptions']);
$add('GET','/points/transactions',[RewardsController::class,'transactions']);
$add('GET','/points/ways-to-earn',[RewardsController::class,'waysToEarn']);
$add('GET','/standings',[RewardsController::class,'standings']);

// Collector/resident interactions
$add('GET','/collector',[AccountController::class,'myCollector']);
$add('POST','/ratings',[AccountController::class,'rateCollector']);
$add('GET','/contacts',[AccountController::class,'contacts']);
$add('GET','/calls',[AccountController::class,'calls']);
$add('POST','/calls',[AccountController::class,'logCall']);
$add('GET','/me',[AccountController::class,'me']);
$add('PATCH','/me',[AccountController::class,'updateMe']);
$add('POST','/me/photo',[AccountController::class,'uploadPhoto']);
$add('POST','/me/mobile/change',[AccountController::class,'changeMobile']);
$add('POST','/me/mobile/verify',[AccountController::class,'verifyMobileChange']);
$add('GET','/divisions',[AccountController::class,'divisions']);
$add('GET','/zones',[AccountController::class,'zones']);
$add('PUT','/me/zone',[AccountController::class,'setZone']);
$add('GET','/me/notification-preferences',[AccountController::class,'getPrefs']);
$add('PUT','/me/notification-preferences',[AccountController::class,'savePrefs']);
$add('GET','/help/topics',[AccountController::class,'helpTopics']);
$add('POST','/support-requests',[AccountController::class,'supportRequest']);
$add('GET','/contacts/lc1',[AccountController::class,'lc1Contacts']);
$add('GET','/contacts/kcca',[AccountController::class,'kccaContacts']);

// Collector priority workflows (inferred, documented)
$add('GET','/collector/depot-options',[CollectorController::class,'depotOptions']);
$add('GET','/collector/route',[CollectorController::class,'route']);
$add('POST','/collector/stops/{id}/status',[CollectorController::class,'stopStatus']);
$add('POST','/collector/stops/{id}/problem',[CollectorController::class,'stopProblem']);
$add('GET','/collector/reports',[CollectorController::class,'assignedReports']);
$add('GET','/collector/reports/{id}',[CollectorController::class,'reportDetail']);
$add('POST','/collector/reports/{id}/resolve',[CollectorController::class,'resolveReport']);
$add('POST','/collector/delay',[CollectorController::class,'postDelay']);
$add('POST','/collector/dropoffs/verify',[CollectorController::class,'verifyDropoff']);
$add('GET','/collector/profile',[CollectorController::class,'profile']);

// Administrator portal. Every handler independently checks the active admin role.
$add('GET','/admin/summary',[AdminController::class,'summary']);
$add('GET','/admin/users',[AdminController::class,'users']);
$add('GET','/admin/reports',[AdminController::class,'reports']);
$add('PATCH','/admin/reports/{id}/assignment',[AdminController::class,'assignReport']);
$add('GET','/admin/operations',[AdminController::class,'operations']);
$add('POST','/admin/schedules',[AdminController::class,'createSchedule']);
$add('PATCH','/admin/schedules/{id}/status',[AdminController::class,'setScheduleStatus']);
$add('GET','/admin/depots',[AdminController::class,'depots']);
$add('POST','/admin/users',[AdminController::class,'createUser']);
$add('PATCH','/admin/users/{id}',[AdminController::class,'updateUser']);
$add('POST','/admin/depots/{id}/verifiers',[AdminController::class,'assignVerifier']);
$add('DELETE','/admin/depots/{id}/verifiers/{user_id}',[AdminController::class,'removeVerifier']);

// Depot operator portal
$add('GET','/depot/summary',[DepotController::class,'summary']);
$add('GET','/depot/verifications',[DepotController::class,'verifications']);

// Authority portal (read-only oversight)
$add('GET','/authority/summary',[AuthorityController::class,'summary']);
$add('GET','/authority/reports',[AuthorityController::class,'reports']);
$add('GET','/authority/operations',[AuthorityController::class,'operations']);
$add('GET','/authority/depots',[AuthorityController::class,'depots']);

$params = [];
foreach ($routes as [$rm, $rp, $handler]) {
    if ($method === $rm && route_match($rp, $uri, $params)) {
        if (!in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) require_csrf_token();
        $handler($params);
    }
}
json_error('not_found', 'Endpoint not found.', 404);
