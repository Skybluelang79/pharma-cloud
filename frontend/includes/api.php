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
    if (!is_string($host)) {
        return false;
    }
    $host = strtolower(trim($host, '[]'));
    return in_array($host, ['localhost', '127.0.0.1', '::1'], true);
}

function api_url_is_secure(string $url): bool
{
    $scheme = parse_url($url, PHP_URL_SCHEME);
    if (!is_string($scheme)) {
        return false;
    }
    $scheme = strtolower($scheme);
    if ($scheme === 'https') {
        return true;
    }
    if ($scheme !== 'http') {
        return false;
    }
    if (api_is_loopback($url)) {
        return true;
    }
    $config = app_config();
    return !empty($config['allow_insecure_api']);
}

function api_clean_token($value): ?string
{
    if (!is_string($value) || $value === '' || preg_match('/[\r\n]/', $value)) {
        return null;
    }
    return $value;
}

function api_safe_header_value(string $value): string
{
    return str_replace(["\r", "\n"], '', $value);
}

function api_verify_write_csrf(string $method, ?array $data = null): bool
{
    if (!in_array(strtoupper($method), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
        return true;
    }
    if (session_status() !== PHP_SESSION_ACTIVE) {
        start_app_session();
    }
    $token = $_POST['csrf_token'] ?? $data['csrf_token'] ?? null;
    return verify_csrf_token($token);
}

function api_error_detail($decoded, int $status): string
{
    if (is_array($decoded)) {
        $detail = $decoded['detail'] ?? $decoded['error'] ?? null;
        if (is_string($detail) && $detail !== '') {
            return $detail;
        }
        return (string) json_encode($decoded);
    }
    return 'HTTP ' . $status;
}

function api_log_upstream_error(int $status, string $detail): void
{
    $config = app_config();
    if (!empty($config['debug'])) {
        error_log('Pharma Cloud API error ' . $status . ': ' . $detail);
    } else {
        error_log('Pharma Cloud API error ' . $status);
    }
}

function api_request(string $method, string $path, ?array $data = null, ?string $token = null, bool $allowRefresh = true, bool $withErrorData = false): array
{
    $config = app_config();
    $base = rtrim((string) $config['api_base_url'], '/');
    $url = $base . '/' . ltrim($path, '/');
    $method = strtoupper($method);

    if (!api_verify_write_csrf($method, $data)) {
        return ['ok' => false, 'status' => 403, 'error' => 'Invalid or missing CSRF token.', 'data' => null];
    }

    if (!api_url_is_secure($url)) {
        return ['ok' => false, 'status' => 0, 'error' => 'Refusing to send credentials over an insecure connection.', 'data' => null];
    }

    if ($token === null) {
        start_app_session();
        $token = api_clean_token($_SESSION['access_token'] ?? null);
    } else {
        $token = api_clean_token($token);
    }

    $resp = api_send_request($url, $method, $data, $token);
    if (!$resp['ok'] && $withErrorData && is_array($resp['data'])) {
        $resp['error_data'] = $resp['data'];
    }

    if ($allowRefresh && $resp['status'] === 401 && $token) {
        start_app_session();
        $refresh = api_clean_token($_SESSION['refresh_token'] ?? null);
        if ($refresh) {
            $refreshed = api_send_request($base . '/accounts/token/refresh/', 'POST', ['refresh' => $refresh], null);
            $newAccess = $refreshed['ok'] ? api_clean_token($refreshed['data']['access'] ?? null) : null;
            if ($newAccess !== null) {
                $_SESSION['access_token'] = $newAccess;
                $newRefresh = api_clean_token($refreshed['data']['refresh'] ?? null);
                if ($newRefresh !== null) {
                    $_SESSION['refresh_token'] = $newRefresh;
                }
                return api_request($method, $path, $data, $newAccess, false, $withErrorData);
            }
            unset($_SESSION['access_token'], $_SESSION['refresh_token']);
        }
    }

    return $resp;
}

function api_send_request(string $url, string $method, ?array $data, ?string $token): array
{
    if (!api_url_is_secure($url)) {
        return ['ok' => false, 'status' => 0, 'error' => 'Refusing to send credentials over an insecure connection.', 'data' => null];
    }

    if (!function_exists('curl_init')) {
        error_log('Pharma Cloud: PHP cURL extension is not enabled.');
        return ['ok' => false, 'status' => 0, 'error' => 'PHP cURL extension is required.', 'data' => null];
    }

    $ch = curl_init($url);
    $headers = ['Accept: application/json', 'Content-Type: application/json'];
    if ($token !== null) {
        $headers[] = 'Authorization: Bearer ' . api_safe_header_value($token);
    }

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 20,
    ]);

    if ($data !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, (string) json_encode($data));
    }

    $body = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($body === false) {
        $config = app_config();
        error_log(!empty($config['debug']) ? 'Pharma Cloud API request failed: ' . $error : 'Pharma Cloud API request failed.');
        return ['ok' => false, 'status' => 0, 'error' => 'API request failed.', 'data' => null];
    }

    $decoded = json_decode($body, true);
    $ok = $status >= 200 && $status < 300;
    $err = null;
    if (!$ok) {
        $detail = api_error_detail($decoded, $status);
        api_log_upstream_error($status, $detail);
        $config = app_config();
        $err = $config['debug'] ? $detail : 'Request failed (HTTP ' . $status . ').';
    }

    return ['ok' => $ok, 'status' => $status, 'error' => $err, 'data' => $decoded];
}

function api_upload_send_request(string $url, array $fields, ?string $token): array
{
    if (!api_url_is_secure($url)) {
        return ['ok' => false, 'status' => 0, 'error' => 'Refusing to send credentials over an insecure connection.', 'data' => null];
    }

    if (!function_exists('curl_init')) {
        error_log('Pharma Cloud: PHP cURL extension is not enabled.');
        return ['ok' => false, 'status' => 0, 'error' => 'PHP cURL extension is required.', 'data' => null];
    }

    $ch = curl_init($url);
    $headers = ['Accept: application/json'];
    if ($token !== null) {
        $headers[] = 'Authorization: Bearer ' . api_safe_header_value($token);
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
        $config = app_config();
        error_log(!empty($config['debug']) ? 'Pharma Cloud API request failed: ' . $error : 'Pharma Cloud API request failed.');
        return ['ok' => false, 'status' => 0, 'error' => 'API request failed.', 'data' => null];
    }

    $decoded = json_decode($body, true);
    $ok = $status >= 200 && $status < 300;
    $err = null;
    if (!$ok) {
        $detail = api_error_detail($decoded, $status);
        api_log_upstream_error($status, $detail);
        $config = app_config();
        $err = $config['debug'] ? $detail : 'Request failed (HTTP ' . $status . ').';
    }

    return ['ok' => $ok, 'status' => $status, 'error' => $err, 'data' => $decoded];
}

function api_upload(string $path, string $fileKey, array $extra = []): array
{
    $config = app_config();
    $base = rtrim((string) $config['api_base_url'], '/');
    $url = $base . '/' . ltrim($path, '/');

    if (!api_verify_write_csrf('POST', $extra)) {
        return ['ok' => false, 'status' => 403, 'error' => 'Invalid or missing CSRF token.', 'data' => null];
    }

    if (!api_url_is_secure($url)) {
        return ['ok' => false, 'status' => 0, 'error' => 'Refusing to send credentials over an insecure connection.', 'data' => null];
    }

    start_app_session();
    $token = api_clean_token($_SESSION['access_token'] ?? null);

    $upload = $_FILES[$fileKey] ?? null;
    if (!is_array($upload) || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string)($upload['tmp_name'] ?? ''))) {
        return ['ok' => false, 'status' => 400, 'error' => 'No file was uploaded.', 'data' => null];
    }

    $size = (int) ($upload['size'] ?? 0);
    if ($size <= 0 || $size > 20 * 1024 * 1024) {
        return ['ok' => false, 'status' => 400, 'error' => 'File must be 20MB or smaller.', 'data' => null];
    }

    $originalName = is_string($upload['name'] ?? null) ? (string) $upload['name'] : 'upload';
    $safeName = basename(str_replace('\\', '/', $originalName));
    $safeName = preg_replace('/[^\w.\-]/', '_', $safeName) ?: 'upload';
    if ($safeName === '' || $safeName === '.' || $safeName === '..') {
        $safeName = 'upload';
    }

    $extension = strtolower((string) pathinfo($safeName, PATHINFO_EXTENSION));
    $mime = strtolower(is_string($upload['type'] ?? null) ? (string) $upload['type'] : '');
    $allowed = [
        'pdf' => ['application/pdf'],
        'doc' => ['application/msword'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
        'xls' => ['application/vnd.ms-excel', 'application/excel'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        'png' => ['image/png'],
        'jpg' => ['image/jpeg', 'image/jpg'],
    ];
    if (!isset($allowed[$extension]) || !in_array($mime, $allowed[$extension], true)) {
        return ['ok' => false, 'status' => 400, 'error' => 'Unsupported file type.', 'data' => null];
    }

    $fields = $extra;
    $fields[$fileKey] = new CURLFile((string) $upload['tmp_name'], $mime, $safeName);

    $resp = api_upload_send_request($url, $fields, $token);

    if ($resp['status'] === 401 && $token) {
        $refresh = api_clean_token($_SESSION['refresh_token'] ?? null);
        if ($refresh) {
            $refreshed = api_send_request($base . '/accounts/token/refresh/', 'POST', ['refresh' => $refresh], null);
            $newAccess = $refreshed['ok'] ? api_clean_token($refreshed['data']['access'] ?? null) : null;
            if ($newAccess !== null) {
                $_SESSION['access_token'] = $newAccess;
                $newRefresh = api_clean_token($refreshed['data']['refresh'] ?? null);
                if ($newRefresh !== null) {
                    $_SESSION['refresh_token'] = $newRefresh;
                }
                return api_upload_send_request($url, $fields, $newAccess);
            }
            unset($_SESSION['access_token'], $_SESSION['refresh_token']);
        }
    }

    return $resp;
}

function api_download_send_request(string $url, ?string $token): array
{
    if (!api_url_is_secure($url)) {
        return ['ok' => false, 'status' => 0, 'error' => 'Refusing to send credentials over an insecure connection.', 'data' => null, 'content_type' => 'application/octet-stream', 'content_disposition' => 'attachment'];
    }

    if (!function_exists('curl_init')) {
        error_log('Pharma Cloud: PHP cURL extension is not enabled.');
        return ['ok' => false, 'status' => 0, 'error' => 'PHP cURL extension is required.', 'data' => null, 'content_type' => 'application/octet-stream', 'content_disposition' => 'attachment'];
    }

    $ch = curl_init($url);
    $headers = ['Accept: application/octet-stream'];
    if ($token !== null) {
        $headers[] = 'Authorization: Bearer ' . api_safe_header_value($token);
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
        $config = app_config();
        error_log(!empty($config['debug']) ? 'Pharma Cloud API request failed: ' . $error : 'Pharma Cloud API request failed.');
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
    $contentType = str_replace(["\r", "\n"], '', $contentType);
    $disposition = str_replace(["\r", "\n"], '', $disposition);

    $ok = $status >= 200 && $status < 300;
    $err = null;
    if (!$ok) {
        $decoded = json_decode($body, true);
        $detail = api_error_detail($decoded, $status);
        api_log_upstream_error($status, $detail);
        $config = app_config();
        $err = $config['debug'] ? $detail : 'Request failed (HTTP ' . $status . ').';
    }

    return ['ok' => $ok, 'status' => $status, 'error' => $err, 'data' => $body, 'content_type' => $contentType, 'content_disposition' => $disposition];
}

function api_download(string $path): array
{
    $config = app_config();
    $base = rtrim((string) $config['api_base_url'], '/');
    $url = $base . '/' . ltrim($path, '/');

    if (!api_url_is_secure($url)) {
        return ['ok' => false, 'status' => 0, 'error' => 'Refusing to send credentials over an insecure connection.', 'data' => null, 'content_type' => 'application/octet-stream', 'content_disposition' => 'attachment'];
    }

    start_app_session();
    $token = api_clean_token($_SESSION['access_token'] ?? null);

    $resp = api_download_send_request($url, $token);

    if ($resp['status'] === 401 && $token) {
        $refresh = api_clean_token($_SESSION['refresh_token'] ?? null);
        if ($refresh) {
            $refreshed = api_send_request($base . '/accounts/token/refresh/', 'POST', ['refresh' => $refresh], null);
            $newAccess = $refreshed['ok'] ? api_clean_token($refreshed['data']['access'] ?? null) : null;
            if ($newAccess !== null) {
                $_SESSION['access_token'] = $newAccess;
                $newRefresh = api_clean_token($refreshed['data']['refresh'] ?? null);
                if ($newRefresh !== null) {
                    $_SESSION['refresh_token'] = $newRefresh;
                }
                return api_download_send_request($url, $newAccess);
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
