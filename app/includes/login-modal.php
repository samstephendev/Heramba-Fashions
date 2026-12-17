<?php
/**
 * Heramba Fashion — Login card (popup and /login.php)
 * ====================================================
 * One login card, used two ways:
 *   - 'modal': included by footer.php for signed-out visitors. login-modal.js
 *              opens it on the first page of each visit and when a "Log In"
 *              link is clicked.
 *   - 'page' : rendered inline by login.php (fallback without JavaScript,
 *              ?next= redirects, failed email logins, admin sign-in).
 *
 * Panels: mobile number → 4-digit PIN (returning customers) or
 * name + email + new PIN (new numbers), and Email login (email + password,
 * posted to login.php as before).
 *
 * Optional variables set by the includer:
 *   $loginCardMode   'modal' | 'page'      (default 'modal')
 *   $loginNext       safe "/path" to return to after login
 *   $loginEmailValue email to pre-fill after a failed attempt
 *   $loginStartPanel 'phone' | 'email'     (default 'phone')
 *   $loginFlash      ['success' => [...], 'error' => [...]] for page mode
 */

$loginCardMode   = ($loginCardMode ?? 'modal') === 'page' ? 'page' : 'modal';
$loginNext       = (string) ($loginNext ?? '');
$loginEmailValue = (string) ($loginEmailValue ?? '');
$loginStartPanel = ($loginStartPanel ?? 'phone') === 'email' ? 'email' : 'phone';
$loginFlash      = $loginFlash ?? ['success' => [], 'error' => []];
$loginId         = $loginCardMode === 'modal' ? 'hf-login-modal' : 'hf-login-page';
$loginEmailAction = url('/login.php') . ($loginNext !== '' ? '?next=' . urlencode($loginNext) : '');
?>
<?php if ($loginCardMode === 'modal'): ?>
<div class="hf-login-overlay" id="<?= e($loginId) ?>" hidden
     data-auto-open="1"
     data-login-url="<?= e(url('/login.php')) ?>">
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

        <h2 class="hf-login-title" id="<?= e($loginId) ?>-title" data-hf-title>Login</h2>
        <div class="hf-login-divider" aria-hidden="true"><span></span><i></i><span></span></div>

        <div class="hf-login-msg" data-hf-msg role="alert" aria-live="polite">
            <?php foreach ($loginFlash['success'] ?? [] as $msg): ?>
                <p class="hf-login-msg__ok"><?= e($msg) ?></p>
            <?php endforeach; ?>
            <?php foreach ($loginFlash['error'] ?? [] as $msg): ?>
                <p class="hf-login-msg__err"><?= e($msg) ?></p>
            <?php endforeach; ?>
        </div>

        <!-- ── Panel 1: mobile number ─────────────────────────────────── -->
        <form class="hf-login-panel" data-panel="phone" novalidate <?= $loginStartPanel === 'phone' ? '' : 'hidden' ?>>
            <div class="hf-phone-row">
                <span class="hf-cc" aria-hidden="true">+91</span>
                <label class="hf-sr" for="<?= e($loginId) ?>-mobile">Mobile number (India, +91)</label>
                <input class="hf-input" id="<?= e($loginId) ?>-mobile" name="mobile" type="tel"
                       inputmode="numeric" autocomplete="tel-national" maxlength="16"
                       pattern="[6-9][0-9]{9}" placeholder="Mobile number" required>
            </div>
            <button type="submit" class="hf-login-btn">Continue</button>
            <p class="hf-login-alt">
                <a href="<?= e(url('/login.php?method=email')) ?>" data-go="email">Email login</a>
            </p>
        </form>

        <!-- ── Panel 2: PIN (returning customer) ─────────────────────────── -->
        <form class="hf-login-panel" data-panel="pin" novalidate hidden>
            <p class="hf-login-note">Welcome back! Enter the PIN for <strong data-hf-masked></strong></p>
            <label class="hf-sr" for="<?= e($loginId) ?>-pin">4-digit PIN</label>
            <input class="hf-input hf-input--code" id="<?= e($loginId) ?>-pin" name="pin" type="password"
                   inputmode="numeric" autocomplete="current-password" maxlength="4"
                   pattern="[0-9]{4}" placeholder="••••" required>
            <button type="submit" class="hf-login-btn">Login</button>
            <p class="hf-login-alt hf-login-alt--split">
                <button type="button" class="hf-link" data-go="phone">Change number</button>
                <a class="hf-link" href="<?= e(url('/forgot-password.php')) ?>" data-go="forgot">Forgot PIN?</a>
            </p>
        </form>

        <!-- ── Panel 3: new customer (name, email, new PIN) ─────────────── -->
        <form class="hf-login-panel" data-panel="profile" novalidate hidden>
            <p class="hf-login-note">New here? Create your account for <strong data-hf-masked></strong></p>
            <label class="hf-label" for="<?= e($loginId) ?>-name">Your name</label>
            <input class="hf-input" id="<?= e($loginId) ?>-name" name="full_name" type="text"
                   autocomplete="name" maxlength="120" required>
            <label class="hf-label" for="<?= e($loginId) ?>-pemail">Email address</label>
            <input class="hf-input" id="<?= e($loginId) ?>-pemail" name="email" type="email"
                   autocomplete="email" placeholder="For order updates and invoices" required>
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

        <!-- ── Email login (posts to login.php as before) ─────────────────── -->
        <form class="hf-login-panel" data-panel="email" method="POST"
              action="<?= e($loginEmailAction) ?>" novalidate <?= $loginStartPanel === 'email' ? '' : 'hidden' ?>>
            <?= csrf_field() ?>
            <?php if ($loginNext !== ''): ?>
                <input type="hidden" name="next" value="<?= e($loginNext) ?>">
            <?php endif; ?>
            <label class="hf-label" for="<?= e($loginId) ?>-email">Email address</label>
            <input class="hf-input" id="<?= e($loginId) ?>-email" name="email" type="email"
                   value="<?= e($loginEmailValue) ?>" placeholder="you@example.com"
                   autocomplete="email" required>
            <label class="hf-label" for="<?= e($loginId) ?>-password">Password</label>
            <input class="hf-input" id="<?= e($loginId) ?>-password" name="password" type="password"
                   placeholder="Your password" autocomplete="current-password" required>
            <p class="hf-login-forgot"><a href="<?= e(url('/forgot-password.php')) ?>">Forgot password?</a></p>
            <button type="submit" class="hf-login-btn">Sign In</button>
            <p class="hf-login-alt">
                <a href="<?= e(url('/login.php')) ?>" data-go="phone">Login with mobile number</a>
            </p>
        </form>

        <p class="hf-login-foot">
            New to Heramba? <a href="<?= e(url('/register.php')) ?>">Create an account</a>
        </p>
    </div>
<?= $loginCardMode === 'page' ? '</main>' : '</div>' ?>
