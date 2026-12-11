<?php
declare(strict_types=1);
require_once __DIR__ . '/../utils/validate.php';
require_once __DIR__ . '/../utils/sms.php';

class AuthController {
    private static function requireOtpDelivery(): void {
        if ((getenv('APP_ENV') ?: 'production') === 'production' && !sms_configured()) {
            json_error('integration_unavailable','SMS delivery is not configured. Contact the administrator before using OTP flows.',503);
        }
    }

    public static function register(): void {
        self::requireOtpDelivery();
        $d = read_json_body();
        require_fields($d, ['full_name','mobile','password']);
        $name = trim($d['full_name']);
        $mobile = normalize_mobile((string)$d['mobile']);
        $password = (string)$d['password'];
        if (strlen($name) < 2) json_error('validation_error','Full name is required.',422);
        if (!valid_mobile($mobile)) json_error('validation_error','Mobile must be in format +2567XXXXXXXX.',422);
        if (strlen($password) < 8) json_error('validation_error','Password must be at least 8 characters.',422);
        if (empty($d['terms'])) json_error('validation_error','Terms acceptance is required.',422);

        $pdo = db();
        $stmt = $pdo->prepare('SELECT id FROM users WHERE mobile = ? LIMIT 1');
        $stmt->execute([$mobile]);
        if ($stmt->fetch()) json_error('conflict','Mobile number already registered.',422);

        $pdo->beginTransaction();
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO users (role,full_name,mobile,password_hash,status) VALUES (?,?,?,?,?)');
            $stmt->execute(['resident',$name,$mobile,$hash,'pending']);
            $userId = (int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO residents (user_id) VALUES (?)')->execute([$userId]);
            $pdo->prepare('INSERT INTO notification_preferences (resident_id) SELECT id FROM residents WHERE user_id=?')->execute([$userId]);
            self::issueOtp($pdo, $mobile, $userId, 'verify_mobile');
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            json_error('server_error','Unable to register account.',500);
        }
        json_response(['ok'=>true,'message'=>'Account created. Use the local development code shown on the verification screen.'], 201);
    }

    private static function issueOtp(PDO $pdo, string $mobile, ?int $userId, string $purpose): string {
        $code = (string)random_int(100000,999999);
        $hash = password_hash($code, PASSWORD_DEFAULT);
        $expires = (new DateTime('+10 minutes'))->format('Y-m-d H:i:s');
        $pdo->prepare('INSERT INTO otp_codes (mobile,user_id,purpose,code_hash,expires_at) VALUES (?,?,?,?,?)')
            ->execute([$mobile,$userId,$purpose,$hash,$expires]);
        if (sms_configured()) sms_send($mobile, "Your EcoKampala verification code is {$code}. It expires in 10 minutes.");
        if ((getenv('APP_ENV') ?: 'production') !== 'production') $_SESSION['dev_last_otp'][$purpose][$mobile] = $code;
        return $code;
    }

    public static function verifyOtp(): void {
        $d = read_json_body(); require_fields($d,['mobile','otp']);
        $mobile = normalize_mobile((string)$d['mobile']); $otp = trim((string)$d['otp']);
        if (!valid_mobile($mobile) || !preg_match('/^\d{6}$/',$otp)) json_error('validation_error','Invalid mobile or OTP.',422);
        $pdo=db();
        $stmt=$pdo->prepare("SELECT * FROM otp_codes WHERE mobile=? AND purpose='verify_mobile' AND consumed_at IS NULL ORDER BY id DESC LIMIT 1");
        $stmt->execute([$mobile]); $row=$stmt->fetch();
        if (!$row) json_error('invalid_otp','OTP not found.',400);
        if (strtotime($row['expires_at']) < time()) json_error('expired_otp','OTP expired.',400);
        if ((int)$row['attempts'] >= 5) json_error('rate_limited','Too many attempts.',429);
        if (!password_verify($otp,$row['code_hash'])) {
            $pdo->prepare('UPDATE otp_codes SET attempts=attempts+1 WHERE id=?')->execute([$row['id']]);
            json_error('invalid_otp','Invalid OTP.',400);
        }
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE otp_codes SET consumed_at=NOW() WHERE id=?')->execute([$row['id']]);
            $pdo->prepare("UPDATE users SET mobile_verified_at=NOW(), status='active' WHERE mobile=?")->execute([$mobile]);
            $pdo->commit();
        } catch(Throwable $e){ $pdo->rollBack(); json_error('server_error','Unable to verify OTP.',500); }
        json_response(['ok'=>true]);
    }

    public static function resendOtp(): void {
        self::requireOtpDelivery();
        $d=read_json_body(); require_fields($d,['mobile']);
        $mobile=normalize_mobile((string)$d['mobile']);
        if(!valid_mobile($mobile)) json_error('validation_error','Invalid mobile.',422);
        $pdo=db();
        $stmt=$pdo->prepare('SELECT id FROM users WHERE mobile=? LIMIT 1'); $stmt->execute([$mobile]); $u=$stmt->fetch();
        if(!$u) json_response(['ok'=>true]); // avoid account enumeration
        $recent=$pdo->prepare("SELECT COUNT(*) c FROM otp_codes WHERE mobile=? AND purpose='verify_mobile' AND created_at > DATE_SUB(NOW(), INTERVAL 10 MINUTE)");
        $recent->execute([$mobile]); if(((int)$recent->fetch()['c'])>=3) json_error('rate_limited','Too many OTP requests. Try later.',429);
        self::issueOtp($pdo,$mobile,(int)$u['id'],'verify_mobile');
        json_response(['ok'=>true]);
    }

    public static function login(): void {
        $d=read_json_body(); require_fields($d,['mobile','password']);
        $mobile=normalize_mobile((string)$d['mobile']); $password=(string)$d['password'];
        if(!valid_mobile($mobile)) json_error('validation_error','Invalid mobile format.',422);
        $pdo=db(); $stmt=$pdo->prepare('SELECT id,role,full_name,mobile,email,password_hash,status,mobile_verified_at FROM users WHERE mobile=? LIMIT 1');
        $stmt->execute([$mobile]); $u=$stmt->fetch();
        if(!$u || !password_verify($password,$u['password_hash'])) json_error('invalid_credentials','Invalid mobile number or password.',401);
        if($u['status']!=='active') json_error('forbidden','Account not active. Verify mobile number.',403);
        $portals = [
            'resident' => '/projects/ecokampala/pages/resident/home.php',
            'collector' => '/projects/ecokampala/pages/collector/route.php',
            'depot_operator' => '/projects/ecokampala/pages/depot/dashboard.php',
            'authority' => '/projects/ecokampala/pages/authority/dashboard.php',
            'admin' => '/projects/ecokampala/pages/admin/dashboard.php',
        ];
        if(!isset($portals[$u['role']])) json_error('role_unavailable','This account role does not yet have a sign-in portal.',403);
        session_regenerate_id(true);
        unset($_SESSION['locale']);
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['user']=['id'=>(int)$u['id'],'role'=>$u['role'],'name'=>$u['full_name'],'mobile'=>$u['mobile']];
        $redirect = $portals[$u['role']];
        json_response(['ok'=>true,'redirect'=>$redirect,'user'=>$_SESSION['user']]);
    }

    public static function forgotPassword(): void {
        self::requireOtpDelivery();
        $d=read_json_body(); require_fields($d,['mobile']);
        $mobile=normalize_mobile((string)$d['mobile']); if(!valid_mobile($mobile)) json_error('validation_error','Invalid mobile.',422);
        $pdo=db(); $stmt=$pdo->prepare('SELECT id FROM users WHERE mobile=? LIMIT 1'); $stmt->execute([$mobile]); $u=$stmt->fetch();
        $devCode=null;
        if($u){
            $recent=$pdo->prepare("SELECT COUNT(*) c FROM otp_codes WHERE mobile=? AND purpose='password_reset' AND created_at > DATE_SUB(NOW(), INTERVAL 10 MINUTE)");
            $recent->execute([$mobile]); if(((int)$recent->fetch()['c'])>=3) json_error('rate_limited','Too many requests. Try later.',429);
            $devCode=self::issueOtp($pdo,$mobile,(int)$u['id'],'password_reset');
        }
        $response=['ok'=>true,'message'=>'If the number exists, a reset request was recorded.'];
        if($devCode!==null && (getenv('APP_ENV')?:'production')!=='production') $response['dev_otp']=$devCode;
        json_response($response);
    }

    public static function resetPassword(): void {
        self::requireOtpDelivery();
        $d=read_json_body(); require_fields($d,['mobile','otp','new_password']);
        $mobile=normalize_mobile((string)$d['mobile']); $otp=trim((string)$d['otp']); $new=(string)$d['new_password'];
        if(!valid_mobile($mobile)||!preg_match('/^\d{6}$/',$otp)) json_error('validation_error','Invalid mobile or OTP.',422);
        if(strlen($new)<8) json_error('validation_error','Password must be at least 8 characters.',422);
        $pdo=db(); $pdo->beginTransaction();
        try {
            $stmt=$pdo->prepare("SELECT * FROM otp_codes WHERE mobile=? AND purpose='password_reset' AND consumed_at IS NULL ORDER BY id DESC LIMIT 1 FOR UPDATE");
            $stmt->execute([$mobile]); $row=$stmt->fetch();
            if(!$row) { $pdo->rollBack(); json_error('invalid_otp','Invalid or expired OTP.',400); }
            if(strtotime($row['expires_at'])<time()) { $pdo->rollBack(); json_error('invalid_otp','Invalid or expired OTP.',400); }
            if((int)$row['attempts']>=5) { $pdo->rollBack(); json_error('rate_limited','Too many attempts. Request a new code.',429); }
            if(!password_verify($otp,$row['code_hash'])) {
                $pdo->prepare('UPDATE otp_codes SET attempts=attempts+1 WHERE id=?')->execute([$row['id']]);
                $pdo->commit();
                json_error('invalid_otp','Invalid or expired OTP.',400);
            }
            $pdo->prepare('UPDATE otp_codes SET consumed_at=NOW() WHERE id=?')->execute([$row['id']]);
            $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($new,PASSWORD_DEFAULT),(int)$row['user_id']]);
            $pdo->commit();
        } catch(Throwable $e){ $pdo->rollBack(); json_error('server_error','Unable to reset password.',500); }
        json_response(['ok'=>true]);
    }

    public static function logout(): void { start_api_session(); $_SESSION=[]; session_destroy(); json_response(['ok'=>true]); }
}
