<?php
declare(strict_types=1);

/*
 * CSRF tokens are derived from the login cookie (or a guest cookie before login),
 * so no PHP session file is needed. PHP session files on shared hosting get
 * cleaned up early, which used to log people out.
 */
const AUTH_COOKIE  = 'mpos_auth';
const GUEST_COOKIE = 'mpos_guest';

function csrf_token(): string
{
    static $cached = null;
    if ($cached !== null) return $cached;

    $auth = $_COOKIE[AUTH_COOKIE] ?? '';
    if (is_string($auth) && preg_match('/^[a-f0-9]{64}$/', $auth)) {
        return $cached = hash_hmac('sha256', 'csrf', $auth);
    }
    $guest = $_COOKIE[GUEST_COOKIE] ?? '';
    if (!is_string($guest) || !preg_match('/^[a-f0-9]{32}$/', $guest)) {
        $guest = bin2hex(random_bytes(16));
        if (!headers_sent()) set_app_cookie(GUEST_COOKIE, $guest, 0);
        $_COOKIE[GUEST_COOKIE] = $guest;
    }
    return $cached = hash_hmac('sha256', 'guest', $guest);
}

function csrf_verify(?string $token): void
{
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        throw new AppError('ဖောင်သက်တမ်း ကုန်ဆုံးသွားပါပြီ။ စာမျက်နှာကို ပြန်ဖွင့်ပြီး ထပ်မံကြိုးစားပါ။', 419);
    }
}
