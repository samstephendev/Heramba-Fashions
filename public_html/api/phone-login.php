<?php
/**
 * Heramba Fashion — Phone number + PIN login endpoint
 * ====================================================
 * JSON only. POST with _csrf and a `step`:
 *
 *   step=check     mobile=9876543210
 *       → {ok, status:'pin'}        existing customer: ask for their PIN
 *       → {ok, status:'new'}        new number: ask name + new PIN
 *       → {ok, status:'claim'}      older account without a PIN: ask the
 *                                   account password once + new PIN
 *       → {ok:false, error}         staff number / number shared by accounts
 *   step=login     pin=1234
 *       → {ok, logged_in:true}
 *   step=register  full_name, pin, pin_confirm
 *       → {ok, logged_in:true}
 *   step=claim     password, pin, pin_confirm
 *       → {ok, logged_in:true}
 *
 * Security:
 *   - CSRF on every step; the number from "check" is pinned in the session, so
 *     "login" and "register" only act on the number this browser entered.
 *   - Wrong PINs use the same per-account lockout and per-IP throttle as
 *     email login (LOGIN_MAX_ATTEMPTS / LOGIN_LOCKOUT_SECONDS).
 *   - PINs are stored with password_hash (Argon2id), never in plain text.
 *   - Number look-ups are capped per session to slow down number scraping.
 *   - Admin accounts never sign in here; staff use email + password on the
 *     staff login page (login.php?method=email).
 */
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/config/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function pl_json(array $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    pl_json(['ok' => false, 'error' => 'Method not allowed.'], 405);
}
if (!hash_equals(CSRF::token(), (string) ($_POST['_csrf'] ?? ''))) {
    pl_json(['ok' => false, 'error' => 'Your session has expired. Please refresh the page and try again.'], 403);
}
if (Session::isLoggedIn()) {
    pl_json(['ok' => true, 'logged_in' => true]);
}

const PL_MAX_CHECKS_PER_HOUR = 20;

$step  = (string) ($_POST['step'] ?? '');
$ip    = client_ip();
$users = new UserModel();

/** Sign a user in exactly as login.php does (fresh session id, guest cart merged). */
function pl_sign_in(array $user): void
{
    Session::login($user);
    $guestCart = $_SESSION['cart'] ?? [];
    if (!empty($guestCart)) {
        (new CartModel())->mergeGuestCart((int) $user['id'], $guestCart);
        $_SESSION['cart'] = [];
    }
    unset($_SESSION['pl_mobile'], $_SESSION['pl_status']);
}

try {
    switch ($step) {

        // ── 1. Which step comes next for this number? ──────────────────────
        case 'check':
            $mobile = preg_replace('/\D/', '', (string) ($_POST['mobile'] ?? ''));
            if (strlen($mobile) === 12 && str_starts_with($mobile, '91')) {
                $mobile = substr($mobile, 2);
            }
            if (!preg_match('/^[6-9]\d{9}$/', $mobile)) {
                pl_json(['ok' => false, 'error' => 'Please enter a valid 10-digit mobile number.']);
            }

            $window = array_filter((array) ($_SESSION['pl_checks'] ?? []), fn($t) => $t > time() - 3600);
            if (count($window) >= PL_MAX_CHECKS_PER_HOUR) {
                pl_json(['ok' => false, 'error' => 'Too many tries. Please wait a while, or use Email login.']);
            }
            $window[] = time();
            $_SESSION['pl_checks'] = array_values($window);

            $status = $users->mobileLoginStatus($mobile);
            if ($status === 'staff') {
                pl_json(['ok' => false, 'error' => 'This is a staff number. Please use the staff login.', 'staff_url' => url('/login.php?method=email')]);
            }
            if ($status === 'shared') {
                pl_json(['ok' => false, 'error' => 'More than one account uses this number. Please contact us on WhatsApp and we will sort it out.', 'whatsapp' => true]);
            }

            $_SESSION['pl_mobile'] = $mobile;
            $_SESSION['pl_status'] = $status;
            pl_json(['ok' => true, 'status' => $status, 'masked' => '+91 ' . substr($mobile, 0, 2) . '••••' . substr($mobile, -4)]);

        // ── 2. Existing customer enters their PIN ──────────────────────────
        case 'login':
            $mobile = (string) ($_SESSION['pl_mobile'] ?? '');
            if ($mobile === '' || ($_SESSION['pl_status'] ?? '') !== 'pin') {
                pl_json(['ok' => false, 'restart' => true, 'error' => 'Please enter your mobile number first.']);
            }
            $pin = (string) ($_POST['pin'] ?? '');
            if (!preg_match('/^\d{4}$/', $pin)) {
                pl_json(['ok' => false, 'error' => 'Please enter your 4-digit PIN.']);
            }

            $result = $users->loginWithPin($mobile, $pin, $ip);
            if (!$result['ok']) {
                pl_json(['ok' => false, 'error' => $result['error'], 'restart' => $result['restart'] ?? false]);
            }
            pl_sign_in($result['user']);
            pl_json(['ok' => true, 'logged_in' => true]);

        // ── 3. New customer creates an account (name + PIN, no email) ──────
        case 'register':
            $mobile = (string) ($_SESSION['pl_mobile'] ?? '');
            if ($mobile === '' || ($_SESSION['pl_status'] ?? '') !== 'new') {
                pl_json(['ok' => false, 'restart' => true, 'error' => 'Please enter your mobile number first.']);
            }
            $name = Sanitize::string($_POST['full_name'] ?? '', 120);
            $pin  = (string) ($_POST['pin'] ?? '');
            $pin2 = (string) ($_POST['pin_confirm'] ?? '');

            if (mb_strlen($name) < 2) {
                pl_json(['ok' => false, 'error' => 'Please enter your name.']);
            }
            if (($pinError = Sanitize::pinError($pin)) !== null) {
                pl_json(['ok' => false, 'error' => $pinError]);
            }
            if (!hash_equals($pin, $pin2)) {
                pl_json(['ok' => false, 'error' => 'The two PINs do not match.']);
            }

            $result = $users->registerWithMobile($name, $mobile, $pin);
            if (!$result['ok']) {
                pl_json(['ok' => false, 'error' => $result['error']]);
            }
            $users->touchLogin((int) $result['user_id'], $ip);
            pl_sign_in($users->findById((int) $result['user_id']));
            pl_json(['ok' => true, 'logged_in' => true]);

        // ── 4. Older account: password once, then a new PIN ────────────────
        case 'claim':
            $mobile = (string) ($_SESSION['pl_mobile'] ?? '');
            if ($mobile === '' || ($_SESSION['pl_status'] ?? '') !== 'claim') {
                pl_json(['ok' => false, 'restart' => true, 'error' => 'Please enter your mobile number first.']);
            }
            $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
            $pin      = (string) ($_POST['pin'] ?? '');
            $pin2     = (string) ($_POST['pin_confirm'] ?? '');
            if ($password === '') {
                pl_json(['ok' => false, 'error' => 'Please enter your current account password.']);
            }
            if (($pinError = Sanitize::pinError($pin)) !== null) {
                pl_json(['ok' => false, 'error' => $pinError]);
            }
            if (!hash_equals($pin, $pin2)) {
                pl_json(['ok' => false, 'error' => 'The two PINs do not match.']);
            }

            $result = $users->claimWithPassword($mobile, $password, $pin, $ip);
            if (!$result['ok']) {
                pl_json(['ok' => false, 'error' => $result['error'], 'restart' => $result['restart'] ?? false]);
            }
            pl_sign_in($result['user']);
            pl_json(['ok' => true, 'logged_in' => true]);

        default:
            pl_json(['ok' => false, 'error' => 'Unknown request.'], 400);
    }
} catch (Throwable $e) {
    error_log('[phone-login] ' . $e->getMessage());
    pl_json(['ok' => false, 'error' => 'Something went wrong. Please try again, or use Email login.'], 500);
}
