<?php
/**
 * login.php — Sign-in page: customers use mobile number + PIN,
 *             staff use email + password (?method=email)
 *
 * Heramba Fashion · Kidswear E-Commerce
 */

require_once dirname(__DIR__) . '/app/config/bootstrap.php';

// ── Instantiate models ───────────────────────────────────────────────────────
$userModel = new UserModel();
$cartModel = new CartModel();

// ── Capture the ?next= redirect target (preserved across GET/POST) ───────────
$nextRaw = $_GET['next'] ?? $_POST['next'] ?? '';

/**
 * Validate a post-login redirect target.
 * Accepts only paths that start with '/' but NOT '//' (prevents open redirect).
 */
function isValidNext(string $next): bool
{
    return $next !== ''
        && str_starts_with($next, '/')
        && !str_starts_with($next, '//')
        && !str_starts_with($next, '/\\')
        && !preg_match('/[\r\n\0]/', $next);
}

$safeNext = isValidNext($nextRaw) ? $nextRaw : '';

// ── Handle already-logged-in users ───────────────────────────────────────────
if (Session::isLoggedIn()) {
    if (Session::role() === 'admin') {
        $dest = ($safeNext !== '') ? url($safeNext) : url('/admin/index.php');
        header('Location: ' . $dest);
        exit;
    }

    // Customer wanting to access admin area: let them switch to admin account
    if ($safeNext !== '' && str_contains(strtolower($safeNext), 'admin')) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Session::flash('error', 'You are signed in as a customer (' . ($_SESSION['user_name'] ?? '') . '). Please sign in with a staff account to access the admin portal.');
        }
    } else {
        $dest = ($safeNext !== '') ? url($safeNext) : url('/account.php');
        header('Location: ' . $dest);
        exit;
    }
}

// ── Repopulate email on failed attempt ──────────────────────────────────────
$emailValue = '';

// ════════════════════════════════════════════════════════════════════════════
// POST HANDLER
// ════════════════════════════════════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1. CSRF check
    csrf_verify();

    // 2. Collect inputs
    $email    = Sanitize::email($_POST['email']    ?? '') ?? '';
    $password = (is_string($_POST['password'] ?? null) ? $_POST['password'] : '');

    $emailValue = $email; // repopulate

    // 3. Basic presence validation
    if ($email === '' || $password === '') {
        Session::flash('error', 'Email and password are required.');
    } else {
        // 4. Delegate to model (handles hashing, rate-limiting, lock check)
        $result = $userModel->login($email, $password, client_ip());

        if ($result['ok']) {
            $user = $result['user'];

            // Start the session
            Session::login($user);

            // Merge guest cart
            $guestCart = $_SESSION['cart'] ?? [];
            if (!empty($guestCart)) {
                $cartModel->mergeGuestCart($user['id'], $guestCart);
                $_SESSION['cart'] = [];
            }

            // Determine redirect destination
            if ($safeNext !== '') {
                $redirectTo = url($safeNext);
            } elseif ($user['role'] === 'admin') {
                $redirectTo = url('/admin/index.php');
            } else {
                $redirectTo = url('/account.php');
            }

            header('Location: ' . $redirectTo);
            exit;

        } else {
            // Login failed
            if (isset($result['locked_until'])) {
                // Show how many minutes remain on the lock
                $lockedUntil    = strtotime($result['locked_until']);
                $minutesRemaining = max(1, (int) ceil(($lockedUntil - time()) / 60));
                Session::flash('error', 'Your account is temporarily locked. Please try again in ' . $minutesRemaining . ' minute(s).');
            } else {
                Session::flash('error', 'Invalid email or password. Please try again.');
            }
        }
    }
}

// ════════════════════════════════════════════════════════════════════════════
// PAGE SETUP — the same login card as the site-wide popup, shown inline
// ════════════════════════════════════════════════════════════════════════════
$pageTitle = 'Login';

$hfLoginCardOnPage = true;           // header/footer load the login card CSS + JS
$loginCardMode     = 'page';
$loginNext         = $safeNext;
$loginEmailValue   = $emailValue;
$loginFlash        = [
    'success' => Session::getFlash('success'),
    'error'   => Session::getFlash('error'),
];
// Customers log in with mobile number + PIN. The email + password form is the
// staff login: shown after a failed staff login, for admin pages, or when asked.
$loginStartPanel = (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    || ($_GET['method'] ?? '') === 'email'
    || str_contains(strtolower($safeNext), 'admin')
    || Session::isLoggedIn()
) ? 'staff' : 'phone';

require_once APP_ROOT . '/includes/header.php';
require APP_ROOT . '/includes/login-modal.php';
require_once APP_ROOT . '/includes/footer.php';
