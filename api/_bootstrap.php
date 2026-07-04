<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';

if (!defined('API_TOKEN_SECRET')) {
    define('API_TOKEN_SECRET', (string) env('API_TOKEN_SECRET', 'medi-connect-local-dev-secret-change-me'));
}

function api_set_headers(): void
{
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '*';
    $allowedRaw = (string) env('APP_ALLOWED_ORIGINS', 'http://localhost,http://127.0.0.1');
    $allowed = array_map('trim', explode(',', $allowedRaw));

    $allow_origin = '*';
    foreach ($allowed as $prefix) {
        if ($prefix !== '' && str_starts_with($origin, $prefix)) {
            $allow_origin = $origin;
            break;
        }
    }

    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: ' . $allow_origin);
    header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Auth-Token');
    header('Vary: Origin');
}

api_set_headers();

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function api_json_input(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }

    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function api_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function api_error(string $message, int $status = 400): void
{
    api_response([
        'success' => false,
        'message' => $message,
    ], $status);
}

function api_base64url_encode(string $value): string
{
    return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
}

function api_base64url_decode(string $value): string|false
{
    $padding = strlen($value) % 4;
    if ($padding > 0) {
        $value .= str_repeat('=', 4 - $padding);
    }

    return base64_decode(strtr($value, '-_', '+/'), true);
}

function api_create_token(array $user, int $ttl_seconds = 86400): string
{
    $payload = [
        'user_id' => (int) $user['user_id'],
        'name' => trim(($user['f_name'] ?? '') . ' ' . ($user['l_name'] ?? '')),
        'email' => $user['email'] ?? '',
        'role' => $user['role'] ?? '',
        'facility_id' => isset($user['facility_id']) ? (int) $user['facility_id'] : null,
        'exp' => time() + $ttl_seconds,
    ];

    $encoded_payload = api_base64url_encode(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    $signature = hash_hmac('sha256', $encoded_payload, API_TOKEN_SECRET);

    return $encoded_payload . '.' . $signature;
}

function api_decode_token(string $token): ?array
{
    $parts = explode('.', $token);
    if (count($parts) !== 2) {
        return null;
    }

    [$encoded_payload, $signature] = $parts;
    $expected = hash_hmac('sha256', $encoded_payload, API_TOKEN_SECRET);
    if (!hash_equals($expected, $signature)) {
        return null;
    }

    $decoded = api_base64url_decode($encoded_payload);
    if ($decoded === false) {
        return null;
    }

    $payload = json_decode($decoded, true);
    if (!is_array($payload) || !isset($payload['exp']) || (int) $payload['exp'] < time()) {
        return null;
    }

    return $payload;
}

function api_bearer_token(): ?string
{
    $header = $_SERVER['HTTP_AUTHORIZATION']
        ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
        ?? null;

    if (!$header && function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        $header = $headers['Authorization'] ?? $headers['authorization'] ?? null;
    }

    if ($header && preg_match('/Bearer\s+(.+)/i', $header, $matches)) {
        return trim($matches[1]);
    }

    $xAuth = $_SERVER['HTTP_X_AUTH_TOKEN'] ?? null;
    if (!$xAuth && function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        $xAuth = $headers['X-Auth-Token'] ?? $headers['x-auth-token'] ?? null;
    }

    if (is_string($xAuth) && trim($xAuth) !== '') {
        return trim($xAuth);
    }

    return null;
}

function api_current_user(): ?array
{
    $token = api_bearer_token();
    return $token ? api_decode_token($token) : null;
}

function api_require_user(array $roles = []): array
{
    $user = api_current_user();
    if (!$user) {
        api_error('Authentication required', 401);
    }

    if ($roles && !in_array($user['role'] ?? '', $roles, true)) {
        api_error('You are not allowed to access this resource', 403);
    }

    return $user;
}

function api_curl_apply_ssl_options($ch): void
{
    $caCandidates = array_filter([
        ini_get('curl.cainfo') ?: null,
        ini_get('openssl.cafile') ?: null,
        __DIR__ . '/../includes/cacert.pem',
    ]);

    foreach ($caCandidates as $caFile) {
        if (is_string($caFile) && $caFile !== '' && is_file($caFile)) {
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
            curl_setopt($ch, CURLOPT_CAINFO, $caFile);
            return;
        }
    }

    // Fallback for local WAMP installs without CA bundle configuration.
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
}
?>
