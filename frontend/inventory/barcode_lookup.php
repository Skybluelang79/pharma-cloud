<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_auth();
require_module_access('inventory');

header('Content-Type: application/json; charset=utf-8');

$barcode = trim($_GET['barcode'] ?? '');
if ($barcode === '') {
    http_response_code(400);
    echo json_encode(['detail' => 'Barcode is required.']);
    exit;
}

$resp = api_request('GET', '/inventory/products/by-barcode/?barcode=' . rawurlencode($barcode));
if (!$resp['ok']) {
    $status = $resp['status'] >= 400 && $resp['status'] < 600 ? $resp['status'] : 502;
    http_response_code($status);
    echo json_encode(['detail' => $resp['error'] ?: 'Lookup failed.']);
    exit;
}

echo json_encode($resp['data']);
