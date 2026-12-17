<?php
/**
 * Heramba Fashion — Login card (popup, /login.php and /register.php)
 * ===================================================================
 * Customers log in with their mobile number and a 4-digit PIN only — no email.
 *
 *   - 'modal': included by footer.php for signed-out visitors. login-modal.js
 *              opens it on the first page of each visit and when a "Log In"
 *              link is clicked.
 *   - 'page' : rendered inline by login.php / register.php.
 *
 * Customer panels: mobile number → 4-digit PIN (returning customer)
 *                                → name + new PIN (new number)
 *                                → account password once + new PIN (older
 *                                  email-registered account with no PIN yet)
 * Staff panel ('page' mode only): email + password, posted to login.php.
 *
 * Optional variables set by the includer:
 *   $loginCardMode   'modal' | 'page'      (default 'modal')
 *   $loginNext       safe "/path" to return to after login
 *   $loginEmailValue email to pre-fill after a failed staff login
 *   $loginStartPanel 'phone' | 'staff'     (default 'phone'; 'staff' only in page mode)
 *   $loginFlash      ['success' => [...], 'error' => [...]] for page mode
 */

$loginCardMode   = ($loginCardMode ?? 'modal') === 'page' ? 'page' : 'modal';
$loginNext       = (string) ($loginNext ?? '');
$loginEmailValue = (string) ($loginEmailValue ?? '');
$loginStaffOn    = $loginCardMode === 'page';
$loginStartPanel = (($loginStartPanel ?? 'phone') === 'staff' && $loginStaffOn) ? 'staff' : 'phone';
$loginFlash      = $loginFlash ?? ['success' => [], 'error' => []];
$loginId         = $loginCardMode === 'modal' ? 'hf-login-modal' : 'hf-login-page';
$loginStaffAction = url('/login.php') . ($loginNext !== '' ? '?next=' . urlencode($loginNext) : '');

// "Forgot PIN?" opens a WhatsApp chat with the shop
$loginWaNumber = preg_replace('/\D/', '', (string) (new SettingModel())->get(
    'whatsapp_number', defined('WHATSAPP_NUMBER') ? WHATSAPP_NUMBER : ''
));
$loginForgotUrl = $loginWaNumber !== ''
    ? 'https://wa.me/' . $loginWaNumber . '?text=' . rawurlencode('Hi Heramba Fashion, I forgot my login PIN. Please reset it. My mobile number is: ')
    : url('/contact.php');
?>
<?php if ($loginCardMode === 'modal'): ?>
<div class="hf-login-overlay" id="<?= e($loginId) ?>" hidden
     data-auto-open="1"
     data-login-url="<?= e(url('/login.php')) ?>"
     data-register-url="<?= e(url('/register.php')) ?>">
<?php else: ?>
<main class="hf-login-inline" id="<?= e($loginId) ?>">
<?php endif; ?>

    <div class="hf-login-card"
         <?php if ($loginCardMode === 'modal'): ?>role="dialog" aria-modal="true" aria-labelledby="<?= e($loginId) ?>-title"<?php endif; ?>
         data-hf-login
         data-api="<?= e(url('/api/phone-login.php')) ?>"
         data-csrf="<?= e(CSRF::token()) ?>"
         data-start="<?= e($loginStartPanel) ?>"
         data-done="<?= e($loginCardMode === 'page' ? url($loginNext !== '' ? $loginNext : '/account.php') : '') ?>">

        <!-- Decorative shapes (purely visual) -->
        <span class="hf-deco hf-deco--blob-tr" aria-hidden="true"></span>
        <span class="hf-deco hf-deco--blob-l" aria-hidden="true"></span>
        <span class="hf-deco hf-deco--blob-br" aria-hidden="true"></span>
        <span class="hf-deco hf-deco--ring-tl" aria-hidden="true"></span>
        <span class="hf-deco hf-deco--ring-r" aria-hidden="true"></span>
        <span class="hf-deco hf-deco--ring-bl" aria-hidden="true"></span>
        <span class="hf-deco hf-spark hf-spark--1" aria-hidden="true">✦</span>
        <span class="hf-deco hf-spark hf-spark--2" aria-hidden="true">✦</span>
        <span class="hf-deco hf-spark hf-spark--3" aria-hidden="true">✦</span>

        <?php if ($loginCardMode === 'modal'): ?>
        <button type="button" class="hf-login-close" data-hf-close aria-label="Close login">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
        <?php endif; ?>

        <div class="hf-login-logo">
            <picture>
                <source srcset="<?= e(asset('/assets/images/brand/logo-256.webp?v=2')) ?> 1x,
                                <?= e(asset('/assets/images/brand/logo-512.webp?v=2')) ?> 2x" type="image/webp">
                <img src="<?= e(asset('/assets/images/brand/logo-256.png?v=2')) ?>"
                     srcset="<?= e(asset('/assets/images/brand/logo-512.png?v=2')) ?> 2x"
                     alt="Heramba Fashion" width="150" height="150"
                     loading="<?= $loginCardMode === 'page' ? 'eager' : 'lazy' ?>">
            </picture>
        </div>

        <h2 class="hf-login-title" id="<?= e($loginId) ?>-title" data-hf-title><?= $loginStartPanel === 'staff' ? 'Staff Login' : 'Login' ?></h2>
        <div class="hf-login-divider" aria-hidden="true"><span></span><i></i><span></span></div>

        <div class="hf-login-msg" data-hf-msg role="alert" aria-live="polite">
            <?php foreach ($loginFlash['success'] ?? [] as $msg): ?>
                <p class="hf-login-msg__ok"><?= e($msg) ?></p>
            <?php endforeach; ?>
            <?php foreach ($loginFlash['error'] ?? [] as $msg): ?>
                <p class="hf-login-msg__err"><?= e($msg) ?></p>
            <?php endforeach; ?>
        </div>

        <!-- ── 1. Mobile number ─────────────────────────────────────────── -->
        <form class="hf-login-panel" data-panel="phone" novalidate <?= $loginStartPanel === 'phone' ? '' : 'hidden' ?>>
            <div class="hf-phone-row">
                <span class="hf-cc" aria-hidden="true">+91</span>
                <label class="hf-sr" for="<?= e($loginId) ?>-mobile">Mobile number (India, +91)</label>
                <input class="hf-input" id="<?= e($loginId) ?>-mobile" name="mobile" type="tel"
                       inputmode="numeric" autocomplete="tel-national" maxlength="16"
                       pattern="[6-9][0-9]{9}" placeholder="Mobile number" required>
            </div>
            <button type="submit" class="hf-login-btn">Continue</button>
            <p class="hf-login-hint">New here? Enter your number and we'll create your account.</p>
        </form>

        <!-- ── 2. PIN (returning customer) ──────────────────────────────── -->
        <form class="hf-login-panel" data-panel="pin" novalidate hidden>
            <p class="hf-login-note">Welcome back! Enter the PIN for <strong data-hf-masked></strong></p>
            <label class="hf-sr" for="<?= e($loginId) ?>-pin">4-digit PIN</label>
            <input class="hf-input hf-input--code" id="<?= e($loginId) ?>-pin" name="pin" type="password"
                   inputmode="numeric" autocomplete="current-password" maxlength="4"
                   pattern="[0-9]{4}" placeholder="••••" required>
            <button type="submit" class="hf-login-btn">Login</button>
            <p class="hf-login-alt hf-login-alt--split">
                <button type="button" class="hf-link" data-go="phone">Change number</button>
                <a class="hf-link" href="<?= e($loginForgotUrl) ?>" target="_blank" rel="noopener" data-hf-forgot>Forgot PIN?</a>
            </p>
        </form>

        <!-- ── 3. New customer: name + PIN ──────────────────────────────── -->
        <form class="hf-login-panel" data-panel="profile" novalidate hidden>
            <p class="hf-login-note">New here? Create your account for <strong data-hf-masked></strong></p>
            <label class="hf-label" for="<?= e($loginId) ?>-name">Your name</label>
            <input class="hf-input" id="<?= e($loginId) ?>-name" name="full_name" type="text"
                   autocomplete="name" maxlength="120" required>
            <label class="hf-label" for="<?= e($loginId) ?>-newpin">Choose a 4-digit PIN</label>
            <input class="hf-input" id="<?= e($loginId) ?>-newpin" name="pin" type="password"
                   inputmode="numeric" autocomplete="off" maxlength="4" pattern="[0-9]{4}"
                   placeholder="You'll use it to log in" required>
            <label class="hf-label" for="<?= e($loginId) ?>-newpin2">Confirm PIN</label>
            <input class="hf-input" id="<?= e($loginId) ?>-newpin2" name="pin_confirm" type="password"
                   inputmode="numeric" autocomplete="off" maxlength="4" pattern="[0-9]{4}" required>
            <button type="submit" class="hf-login-btn">Create account</button>
            <p class="hf-login-alt">
                <button type="button" class="hf-link" data-go="phone">Change number</button>
            </p>
        </form>

        <!-- ── 4. Older account without a PIN: password once + new PIN ──── -->
        <form class="hf-login-panel" data-panel="claim" novalidate hidden>
            <p class="hf-login-note">We found your account for <strong data-hf-masked></strong>. Enter your current password once, then choose a PIN for future logins.</p>
            <label class="hf-label" for="<?= e($loginId) ?>-oldpw">Current password</label>
            <input class="hf-input" id="<?= e($loginId) ?>-oldpw" name="password" type="password"
                   autocomplete="current-password" required>
            <label class="hf-label" for="<?= e($loginId) ?>-cpin">Choose a 4-digit PIN</label>
            <input class="hf-input" id="<?= e($loginId) ?>-cpin" name="pin" type="password"
                   inputmode="numeric" autocomplete="off" maxlength="4" pattern="[0-9]{4}" required>
            <label class="hf-label" for="<?= e($loginId) ?>-cpin2">Confirm PIN</label>
            <input class="hf-input" id="<?= e($loginId) ?>-cpin2" name="pin_confirm" type="password"
                   inputmode="numeric" autocomplete="off" maxlength="4" pattern="[0-9]{4}" required>
            <button type="submit" class="hf-login-btn">Set PIN &amp; Login</button>
            <p class="hf-login-alt hf-login-alt--split">
                <button type="button" class="hf-link" data-go="phone">Change number</button>
                <a class="hf-link" href="<?= e($loginForgotUrl) ?>" target="_blank" rel="noopener">Need help?</a>
            </p>
        </form>

        <?php if ($loginStaffOn): ?>
        <!-- ── Staff: email + password (posts to login.php) ─────────────── -->
        <form class="hf-login-panel" data-panel="staff" method="POST"
              action="<?= e($loginStaffAction) ?>" novalidate <?= $loginStartPanel === 'staff' ? '' : 'hidden' ?>>
            <?= csrf_field() ?>
            <?php if ($loginNext !== ''): ?>
                <input type="hidden" name="next" value="<?= e($loginNext) ?>">
            <?php endif; ?>
            <label class="hf-label" for="<?= e($loginId) ?>-email">Staff email</label>
            <input class="hf-input" id="<?= e($loginId) ?>-email" name="email" type="email"
                   value="<?= e($loginEmailValue) ?>" autocomplete="username" required>
            <label class="hf-label" for="<?= e($loginId) ?>-password">Password</label>
            <input class="hf-input" id="<?= e($loginId) ?>-password" name="password" type="password"
                   autocomplete="current-password" required>
            <p class="hf-login-forgot"><a href="<?= e(url('/forgot-password.php')) ?>">Forgot password?</a></p>
            <button type="submit" class="hf-login-btn">Sign In</button>
            <p class="hf-login-alt">
                <a href="<?= e(url('/login.php')) ?>" data-go="phone">Customer login with mobile number</a>
            </p>
        </form>

        <p class="hf-login-foot" data-hf-staff-link <?= $loginStartPanel === 'staff' ? 'hidden' : '' ?>>
            <a href="<?= e(url('/login.php?method=email')) ?>" data-go="staff">Staff login</a>
        </p>
        <?php endif; ?>
    </div>
<?= $loginCardMode === 'page' ? '</main>' : '</div>' ?>
