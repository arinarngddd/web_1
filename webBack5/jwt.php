<?php
// jwt.php — Чистая реализация JWT (HS256) без сторонних библиотек

define('JWT_SECRET', 'YOUR_SUPER_SECRET_KEY_CHANGE_ME_32CHARS');
define('JWT_TTL', 300); // 5 минут

function base64url_encode(string $data): string {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function base64url_decode(string $data): string {
    $pad = strlen($data) % 4;
    if ($pad) $data .= str_repeat('=', 4 - $pad);
    return base64_decode(strtr($data, '-_', '+/'));
}

function jwt_create(array $payload): string {
    $header = base64url_encode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
    $payload['iat'] = time();
    $payload['exp'] = time() + JWT_TTL;
    $body = base64url_encode(json_encode($payload));
    $sig = base64url_encode(hash_hmac('sha256', "$header.$body", JWT_SECRET, true));
    return "$header.$body.$sig";
}

function jwt_verify(string $token): ?array {
    $parts = explode('.', $token);
    if (count($parts) !== 3) return null;

    [$header, $body, $sig] = $parts;

    $expected = base64url_encode(hash_hmac('sha256', "$header.$body", JWT_SECRET, true));
    // Сравнение без тайминг-атак
    if (!hash_equals($expected, $sig)) return null;

    $payload = json_decode(base64url_decode($body), true);
    if (!is_array($payload)) return null;
    if (!isset($payload['exp']) || $payload['exp'] < time()) return null;

    return $payload;
}

function jwt_from_cookie(): ?array {
    if (!isset($_COOKIE['auth_token'])) return null;
    return jwt_verify($_COOKIE['auth_token']);
}

function jwt_set_cookie(string $token): void {
    setcookie('auth_token', $token, [
        'expires' => time() + JWT_TTL,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function jwt_clear_cookie(): void {
    setcookie('auth_token', '', [
        'expires' => time() - 3600,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}
