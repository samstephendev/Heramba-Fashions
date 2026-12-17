<?php
/**
 * Heramba Fashion — Mobile number (OTP) login endpoint
 * =====================================================
 * JSON only. POST with _csrf and a `step`:
 *
 *   step=send      mobile=9876543210
 *       → {ok, masked}                     code sent by SMS
 *   step=verify    code=123456
 *       → {ok, logged_in:true}             existing customer signed in
 *       → {ok, needs_profile:true}         new number: ask for name + email
 *   step=register  full_name=…  email=…
 *       → {ok, logged_in:true}             account created and signed in
 *
 * Errors: {ok:false, error, use_email?:true}
 *
 * Security:
 *   - CSRF checked on every step; the number is pinned in the session at "send",
 *     so a code can only be checked against the number this browser asked for.
 *   - Codes are rate limited and hashed (see OtpModel).
 *   - Admin accounts never sign in by OTP; they must use email + password.
 */
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/config/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function otp_json(array $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    otp_json(['ok' => false, 'error' => 'Method not allowed.'], 405);
}
if (!hash_equals(CSRF::token(), (string) ($_POST['_csrf'] ?? ''))) {
    otp_json(['ok' => false, 'error' => 'Your session has expired. Please refresh the page and try again.'], 403);
}
if (Session::isLoggedIn()) {
    otp_json(['ok' => true, 'logged_in' => true]);
}
if (!sms_otp_enabled()) {
    otp_json(['ok' => false, 'use_email' => true, 'error' => 'Mobile login is not available right now. Please use Email login.']);
}

const OTP_VERIFIED_TTL = 900; // a verified number may finish sign-up within 15 minutes

$step = (string) ($_POST['step'] ?? '');
$ip   = client_ip();

/** Sign a user in exactly as login.php does (fresh session id, guest cart merged). */
function otp_sign_in(array $user, string $ip): void
{
    (new UserModel())->touchLogin((int) $user['id'], $ip);
    Session::login($user);
    $guestCart = $_SESSION['cart'] ?? [];
    if (!empty($guestCart)) {
        (new CartModel())->mergeGuestCart((int) $user['id'], $guestCart);
        $_SESSION['cart'] = [];
    }
    audit_log('USER_LOGIN', ['via' => 'mobile_otp'], (int) $user['id']);
}

try {
    switch ($step) {

        // ── 1. Send a code ─────────────────────────────────────────────────
        case 'send':
            $mobile = preg_replace('/\D/', '', (string) ($_POST['mobile'] ?? ''));
            if (strlen($mobile) === 12 && str_starts_with($mobile, '91')) {
                $mobile = substr($mobile, 2);
            }
            if (!preg_match('/^[6-9]\d{9}$/', $mobile)) {
                otp_json(['ok' => false, 'error' => 'Please enter a valid 10-digit mobile number.']);
            }

            $otp    = new OtpModel();
            $issued = $otp->issue($mobile, $ip);
            if (!$issued['ok']) {
                otp_json(['ok' => false, 'error' => $issued['error'], 'retry_after' => $issued['retry_after'] ?? null]);
            }
            if (!send_sms_otp($mobile, $issued['code'])) {
                $otp->cancelLatest($mobile);
                otp_json(['ok' => false, 'error' => 'We could not send the SMS just now. Please try again, or use Email login.']);
            }

            $_SESSION['otp_mobile'] = $mobile;
            unset($_SESSION['otp_verified_mobile'], $_SESSION['otp_verified_at']);
            otp_json([
                'ok'          => true,
                'masked'      => '+91 ' . str_repeat('•', 6) . substr($mobile, -4),
                'resend_in'   => OtpModel::RESEND_AFTER_SECONDS,
                'dev_hint'    => SMS_PROVIDER === 'log' ? 'Local mode: the code is in logs/sms.log' : null,
            ]);

        // ── 2. Check the code ──────────────────────────────────────────────
        case 'verify':
            $mobile = (string) ($_SESSION['otp_mobile'] ?? '');
            $code   = preg_replace('/\D/', '', (string) ($_POST['code'] ?? ''));
            if ($mobile === '') {
                otp_json(['ok' => false, 'error' => 'Please enter your mobile number first.']);
            }
            if (strlen($code) !== 6) {
                otp_json(['ok' => false, 'error' => 'Please enter the 6-digit code.']);
            }

            $check = (new OtpModel())->verify($mobile, $code);
            if (!$check['ok']) {
                otp_json(['ok' => false, 'error' => $check['error']]);
            }
            unset($_SESSION['otp_mobile']);

            $matches = (new UserModel())->findAllByMobile($mobile);
            foreach ($matches as $m) {
                if ($m['role'] === 'admin') {
                    otp_json(['ok' => false, 'use_email' => true, 'error' => 'This number belongs to a staff account. Please use Email login.']);
                }
            }
            if (count($matches) > 1) {
                otp_json(['ok' => false, 'use_email' => true, 'error' => 'More than one account uses this number. Please use Email login.']);
            }
            if (count($matches) === 1) {
                $user = $matches[0];
                if ((int) $user['is_blocked'] === 1) {
                    otp_json(['ok' => false, 'error' => 'Your account has been suspended. Please contact support.']);
                }
                otp_sign_in($user, $ip);
                otp_json(['ok' => true, 'logged_in' => true]);
            }

            // New customer: remember the verified number briefly and ask for details
            $_SESSION['otp_verified_mobile'] = $mobile;
            $_SESSION['otp_verified_at']     = time();
            otp_json(['ok' => true, 'needs_profile' => true]);

        // ── 3. New customer finishes sign-up ───────────────────────────────
        case 'register':
            $mobile = (string) ($_SESSION['otp_verified_mobile'] ?? '');
            $at     = (int) ($_SESSION['otp_verified_at'] ?? 0);
            if ($mobile === '' || time() - $at > OTP_VERIFIED_TTL) {
                unset($_SESSION['otp_verified_mobile'], $_SESSION['otp_verified_at']);
                otp_json(['ok' => false, 'restart' => true, 'error' => 'That took a little long. Please verify your number again.']);
            }

            $name  = Sanitize::string($_POST['full_name'] ?? '', 120);
            $email = Sanitize::email($_POST['email'] ?? '');
            if (mb_strlen($name) < 2) {
                otp_json(['ok' => false, 'error' => 'Please enter your name.']);
            }
            if ($email === null) {
                otp_json(['ok' => false, 'error' => 'Please enter a valid email address.']);
            }

            $users  = new UserModel();
            $result = $users->registerWithMobile($name, $email, $mobile);
            if (!$result['ok']) {
                otp_json(['ok' => false, 'error' => $result['error']]);
            }
            unset($_SESSION['otp_verified_mobile'], $_SESSION['otp_verified_at']);

            $user = $users->findById((int) $result['user_id']);
            otp_sign_in($user, $ip);
            otp_json(['ok' => true, 'logged_in' => true]);

        default:
            otp_json(['ok' => false, 'error' => 'Unknown request.'], 400);
    }
} catch (Throwable $e) {
    error_log('[otp-login] ' . $e->getMessage());
    otp_json(['ok' => false, 'error' => 'Something went wrong. Please try again, or use Email login.'], 500);
}
