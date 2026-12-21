<?php
/**
 * Newsletter Subscribe API Endpoint
 * ==================================
 * Footer "Stay in the Loop" signup: takes a mobile number (phone=9876543210).
 */
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/config/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);
    exit;
}

csrf_verify();

$phone = post('phone');
$contactModel = new ContactModel();
$res = $contactModel->subscribe($phone);

echo json_encode($res);
