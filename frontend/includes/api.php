<?php
declare(strict_types=1);

function app_config(): array
{
    static $config = null;
    if ($config === null) {
        $config = require __DIR__ . '/../config.php';
    }
    return $config;
}

function api_is_loopback(string $url): bool
{
    $host = parse_url($url, PHP_URL_HOST);
    return in_array($host, ['localhost', '127.0.0.1', '::1'], true);
}

function api_send_request(string $url, string $method, ?array $data, ?string $token): array
{
    if (!function_exists('curl_init')) {
        error_log('Pharma Cloud: PHP cURL extension is not enabled.');
        return ['ok' => false, 'status' => 0, 'error' => 'PHP cURL extension is required.', 'data' => null];
    }

    $ch = curl_init($url);
    $headers = ['Accept: application/json', 'Content-Type: application/json'];
    if ($token) {
        $headers[] = 'Authorization: Bearer ' . $token;
    }

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 20,
    ]);

    if ($data !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }

    $body = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($body === false) {
        error_log('Pharma Cloud API request failed: ' . $error);
        return ['ok' => false, 'status' => 0, 'error' => 'API request failed.', 'data' => null];
    }

    $decoded = json_decode($body, true);
    $ok = $status >= 200 && $status < 300;
    $err = null;
    if (!$ok) {
        $detail = null;
        if (is_array($decoded)) {
            $detail = $decoded['detail'] ?? $decoded['error'] ?? json_encode($decoded);
        } else {
            $detail = 'HTTP ' . $status;
        }
        error_log('Pharma Cloud API error ' . $status . ': ' . (is_string($detail) ? $detail : json_encode($detail)));
        $config = app_config();
        $err = $config['debug'] ? (is_string($detail) ? $detail : json_encode($detail)) : 'Request failed (HTTP ' . $status . ').';
    }

    return ['ok' => $ok, 'status' => $status, 'error' => $err, 'data' => $decoded];
}

function api_request(string $method, string $path, ?array $data = null, ?string $token = null, bool $allowRefresh = true): array
{
    $config = app_config();
    $base = rtrim($config['api_base_url'], '/');
    $url = $base . '/' . ltrim($path, '/');
    $method = strtoupper($method);

    if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true) && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
            return ['ok' => false, 'status' => 403, 'error' => 'Invalid or missing CSRF token.', 'data' => null];
        }
    }

    if ($token === null) {
        start_app_session();
        $token = $_SESSION['access_token'] ?? null;
    }

    if ($token && parse_url($url, PHP_URL_SCHEME) === 'http' && !api_is_loopback($url)) {
        return ['ok' => false, 'status' => 0, 'error' => 'Refusing to send credentials over an insecure connection.', 'data' => null];
    }

    $resp = api_send_request($url, $method, $data, $token);

    if ($allowRefresh && $resp['status'] === 401 && $token) {
        start_app_session();
        $refresh = $_SESSION['refresh_token'] ?? null;
        if ($refresh) {
            $refreshed = api_send_request($base . '/accounts/token/refresh/', 'POST', ['refresh' => $refresh], null);
            if ($refreshed['ok'] && !empty($refreshed['data']['access'])) {
                $_SESSION['access_token'] = $refreshed['data']['access'];
                if (!empty($refreshed['data']['refresh'])) {
                    $_SESSION['refresh_token'] = $refreshed['data']['refresh'];
                }
                return api_request($method, $path, $data, $_SESSION['access_token'], false);
            }
            unset($_SESSION['access_token'], $_SESSION['refresh_token']);
        }
    }

    return $resp;
}

function api_upload_send_request(string $url, array $fields, ?string $token): array
{
    if (!function_exists('curl_init')) {
        error_log('Pharma Cloud: PHP cURL extension is not enabled.');
        return ['ok' => false, 'status' => 0, 'error' => 'PHP cURL extension is required.', 'data' => null];
    }

    $ch = curl_init($url);
    $headers = ['Accept: application/json'];
    if ($token) {
        $headers[] = 'Authorization: Bearer ' . $token;
    }
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_POSTFIELDS => $fields,
    ]);

    $body = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($body === false) {
        error_log('Pharma Cloud API request failed: ' . $error);
        return ['ok' => false, 'status' => 0, 'error' => 'API request failed.', 'data' => null];
    }

    $decoded = json_decode($body, true);
    $ok = $status >= 200 && $status < 300;
    $err = null;
    if (!$ok) {
        $detail = null;
        if (is_array($decoded)) {
            $detail = $decoded['detail'] ?? $decoded['error'] ?? json_encode($decoded);
        } else {
            $detail = 'HTTP ' . $status;
        }
        error_log('Pharma Cloud API error ' . $status . ': ' . (is_string($detail) ? $detail : json_encode($detail)));
        $config = app_config();
        $err = $config['debug'] ? (is_string($detail) ? $detail : json_encode($detail)) : 'Request failed (HTTP ' . $status . ').';
    }

    return ['ok' => $ok, 'status' => $status, 'error' => $err, 'data' => $decoded];
}

function api_upload(string $path, string $fileKey, array $extra = []): array
{
    $config = app_config();
    $base = rtrim($config['api_base_url'], '/');
    $url = $base . '/' . ltrim($path, '/');
    $method = 'POST';

    if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true) && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
            return ['ok' => false, 'status' => 403, 'error' => 'Invalid or missing CSRF token.', 'data' => null];
        }
    }

    start_app_session();
    $token = $_SESSION['access_token'] ?? null;

    if ($token && parse_url($url, PHP_URL_SCHEME) === 'http' && !api_is_loopback($url)) {
        return ['ok' => false, 'status' => 0, 'error' => 'Refusing to send credentials over an insecure connection.', 'data' => null];
    }

    $upload = $_FILES[$fileKey] ?? null;
    if (!is_array($upload) || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string)($upload['tmp_name'] ?? ''))) {
        return ['ok' => false, 'status' => 400, 'error' => 'No file was uploaded.', 'data' => null];
    }

    $fields = $extra;
    $fields[$fileKey] = new CURLFile(
        (string) $upload['tmp_name'],
        (string) ($upload['type'] ?? 'application/octet-stream'),
        (string) ($upload['name'] ?? 'upload')
    );

    $resp = api_upload_send_request($url, $fields, $token);

    if ($resp['status'] === 401 && $token) {
        $refresh = $_SESSION['refresh_token'] ?? null;
        if ($refresh) {
            $refreshed = api_send_request($base . '/accounts/token/refresh/', 'POST', ['refresh' => $refresh], null);
            if ($refreshed['ok'] && !empty($refreshed['data']['access'])) {
                $_SESSION['access_token'] = $refreshed['data']['access'];
                if (!empty($refreshed['data']['refresh'])) {
                    $_SESSION['refresh_token'] = $refreshed['data']['refresh'];
                }
                return api_upload_send_request($url, $fields, $_SESSION['access_token']);
            }
            unset($_SESSION['access_token'], $_SESSION['refresh_token']);
        }
    }

    return $resp;
}

function api_download_send_request(string $url, ?string $token): array
{
    if (!function_exists('curl_init')) {
        error_log('Pharma Cloud: PHP cURL extension is not enabled.');
        return ['ok' => false, 'status' => 0, 'error' => 'PHP cURL extension is required.', 'data' => null, 'content_type' => 'application/octet-stream', 'content_disposition' => 'attachment'];
    }

    $ch = curl_init($url);
    $headers = ['Accept: application/octet-stream'];
    if ($token) {
        $headers[] = 'Authorization: Bearer ' . $token;
    }
    $responseHeaders = [];
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => 'GET',
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_HEADERFUNCTION => static function ($curl, string $header) use (&$responseHeaders): int {
            $length = strlen($header);
            if (stripos($header, 'HTTP/') === 0) {
                $responseHeaders = [];
            }
            $responseHeaders[] = $header;
            return $length;
        },
    ]);

    $body = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($body === false) {
        error_log('Pharma Cloud API request failed: ' . $error);
        return ['ok' => false, 'status' => 0, 'error' => 'API request failed.', 'data' => null, 'content_type' => 'application/octet-stream', 'content_disposition' => 'attachment'];
    }

    $contentType = 'application/octet-stream';
    $disposition = 'attachment';
    foreach ($responseHeaders as $header) {
        if (stripos($header, 'Content-Type:') === 0) {
            $contentType = trim(substr($header, strlen('Content-Type:')));
        }
        if (stripos($header, 'Content-Disposition:') === 0) {
            $disposition = trim(substr($header, strlen('Content-Disposition:')));
        }
    }

    $ok = $status >= 200 && $status < 300;
    $err = null;
    if (!$ok) {
        $decoded = json_decode($body, true);
        $detail = is_array($decoded) ? ($decoded['detail'] ?? $decoded['error'] ?? 'HTTP ' . $status) : 'HTTP ' . $status;
        $config = app_config();
        $err = $config['debug'] ? (is_string($detail) ? $detail : json_encode($detail)) : 'Request failed (HTTP ' . $status . ').';
    }

    return ['ok' => $ok, 'status' => $status, 'error' => $err, 'data' => $body, 'content_type' => $contentType, 'content_disposition' => $disposition];
}

function api_download(string $path): array
{
    $config = app_config();
    $base = rtrim($config['api_base_url'], '/');
    $url = $base . '/' . ltrim($path, '/');

    start_app_session();
    $token = $_SESSION['access_token'] ?? null;

    if ($token && parse_url($url, PHP_URL_SCHEME) === 'http' && !api_is_loopback($url)) {
        return ['ok' => false, 'status' => 0, 'error' => 'Refusing to send credentials over an insecure connection.', 'data' => null, 'content_type' => 'application/octet-stream', 'content_disposition' => 'attachment'];
    }

    $resp = api_download_send_request($url, $token);

    if ($resp['status'] === 401 && $token) {
        $refresh = $_SESSION['refresh_token'] ?? null;
        if ($refresh) {
            $refreshed = api_send_request($base . '/accounts/token/refresh/', 'POST', ['refresh' => $refresh], null);
            if ($refreshed['ok'] && !empty($refreshed['data']['access'])) {
                $_SESSION['access_token'] = $refreshed['data']['access'];
                if (!empty($refreshed['data']['refresh'])) {
                    $_SESSION['refresh_token'] = $refreshed['data']['refresh'];
                }
                return api_download_send_request($url, $_SESSION['access_token']);
            }
            unset($_SESSION['access_token'], $_SESSION['refresh_token']);
        }
    }

    return $resp;
}

function api_list(array $resp): array
{
    if (!$resp['ok'] || !is_array($resp['data'])) return [];
    $d = $resp['data'];
    if (isset($d['results']) && is_array($d['results'])) return $d['results'];
    return array_is_list($d) ? $d : [];
}
