<?php
/**
 * register.php — New account sign-up
 *
 * Customers sign up with their mobile number, name and a 4-digit PIN (no
 * email). This page shows the same login card as the site-wide popup: entering
 * a new number leads straight to the sign-up step.
 *
 * Heramba Fashion · Kidswear E-Commerce
 */

require_once dirname(__DIR__) . '/app/config/bootstrap.php';

// ── Redirect already-logged-in users ────────────────────────────────────────
if (Session::isLoggedIn()) {
    header('Location: ' . url('/account.php'));
    exit;
}

$pageTitle = 'Create Account';

$hfLoginCardOnPage = true;           // header/footer load the login card CSS + JS
$loginCardMode     = 'page';
$loginStartPanel   = 'phone';
$loginFlash        = [
    'success' => Session::getFlash('success'),
    'error'   => Session::getFlash('error'),
];

require_once APP_ROOT . '/includes/header.php';
require APP_ROOT . '/includes/login-modal.php';
require_once APP_ROOT . '/includes/footer.php';
