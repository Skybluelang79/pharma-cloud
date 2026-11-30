<?php
declare(strict_types=1);

$apiBaseUrl = getenv('API_BASE_URL') ?: 'http://localhost:8000/api';
$apiParts = parse_url($apiBaseUrl);
$apiScheme = is_array($apiParts) ? strtolower((string)($apiParts['scheme'] ?? '')) : '';
$apiHost = is_array($apiParts) ? strtolower(trim((string)($apiParts['host'] ?? ''), '[]')) : '';
$apiLoopback = in_array($apiHost, ['localhost', '127.0.0.1', '::1'], true);
$allowInsecureApi = filter_var(getenv('API_ALLOW_INSECURE') ?: 'false', FILTER_VALIDATE_BOOL);

if (
    !is_array($apiParts)
    || !in_array($apiScheme, ['http', 'https'], true)
    || $apiHost === ''
    || preg_match('/[\r\n]/', $apiBaseUrl)
    || ($apiScheme === 'http' && !$apiLoopback && !$allowInsecureApi)
) {
    throw new RuntimeException('api_base_url must use https unless the host is loopback or API_ALLOW_INSECURE is enabled.');
}

return [
    'app_name' => 'Pharma Cloud',
    'api_base_url' => $apiBaseUrl,
    'allow_insecure_api' => $allowInsecureApi,
    'session_name' => 'pharma_cloud_session',
    'debug' => filter_var(getenv('APP_DEBUG') ?: 'false', FILTER_VALIDATE_BOOL),
];
