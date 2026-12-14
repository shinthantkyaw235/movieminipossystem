<?php
declare(strict_types=1);

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

function set_app_cookie(string $name, string $value, int $expires): void
{
    setcookie($name, $value, [
        'expires'  => $expires,
        'path'     => BASE_URL . '/',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function session_expiry(): string { return date('Y-m-d H:i:s', time() + SESSION_DAYS * 86400); }

function auth_token(): ?string
{
    $t = $_COOKIE[AUTH_COOKIE] ?? null;
    return (is_string($t) && preg_match('/^[a-f0-9]{64}$/', $t)) ? $t : null;
}

function clear_auth_cookie(): void
{
    if (!headers_sent()) set_app_cookie(AUTH_COOKIE, '', time() - 3600);
    unset($_COOKIE[AUTH_COOKIE]);
}

/**
 * The logged-in, active user, re-checked against the database on every request.
 * The login is a long-lived cookie (SESSION_DAYS) that is renewed while the app is used,
 * so closing the browser or switching apps does not sign anyone out.
 */
function current_user(): ?array
{
    $token = auth_token();
    if ($token === null) return null;
    $row = q('SELECT u.ID, u.DriverName, u.Username, u.Role, u.IsActive, u.CreatedAt, s.ID AS SessionID, s.ExpiresAt
              FROM sessions s JOIN users u ON u.ID = s.UserID
              WHERE s.SessionTokenHash = ? AND s.RevokedAt IS NULL AND s.ExpiresAt > ? AND u.IsActive = 1',
        [hash('sha256', $token), now()])->fetch();
    if (!$row) { clear_auth_cookie(); return null; }
    // Sliding expiry: renew the database row and the cookie at most every 6 hours
    if (strtotime($row['ExpiresAt']) - time() < SESSION_DAYS * 86400 - 6 * 3600) {
        q('UPDATE sessions SET ExpiresAt = ? WHERE ID = ?', [session_expiry(), (int) $row['SessionID']]);
        if (!headers_sent()) set_app_cookie(AUTH_COOKIE, $token, time() + SESSION_DAYS * 86400);
    }
    $row['ID'] = (int) $row['ID'];
    $row['SessionID'] = (int) $row['SessionID'];
    return $row;
}

function home_for(string $role): string { return $role === 'Admin' ? 'admin/dashboard.php' : 'driver/dashboard.php'; }

/** Page guard. */
function require_role(string $role): array
{
    send_security_headers();
    $u = current_user();
    if ($u === null) redirect($role === 'Admin' ? 'admin/login.php' : 'login.php');
    if ($u['Role'] !== $role) {
        http_response_code(403);
        exit('<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<p>403 - ဤစာမျက်နှာကို ဝင်ရောက်ခွင့် မရှိပါ။</p><p><a href="' . e(url(home_for($u['Role']))) . '">မိမိ၏ အကျဉ်းချုပ်စာမျက်နှာသို့ ပြန်သွားရန်</a></p>');
    }
    return $u;
}

function attempt_login(string $username, string $password, string $ip): array
{
    $username = mb_substr(strtolower(trim($username)), 0, 50);
    if ($username === '' || $password === '') throw new AppError('အသုံးပြုသူအမည်နှင့် စကားဝှက်ကို ဖြည့်သွင်းပါ။');

    $since = date('Y-m-d H:i:s', time() - LOGIN_WINDOW * 60);
    $byUser = (int) q('SELECT COUNT(*) FROM loginattempts WHERE Username = ? AND IpAddress = ? AND AttemptedAt > ?', [$username, $ip, $since])->fetchColumn();
    $byIp   = (int) q('SELECT COUNT(*) FROM loginattempts WHERE IpAddress = ? AND AttemptedAt > ?', [$ip, $since])->fetchColumn();
    if ($byUser >= LOGIN_MAX_TRIES || $byIp >= LOGIN_MAX_TRIES * 6) {
        throw new AppError('အကြိမ်များစွာ မှားယွင်းနေပါသည်။ ' . LOGIN_WINDOW . ' မိနစ်စောင့်ပြီး ထပ်မံကြိုးစားပါ။', 429);
    }

    $u = q('SELECT * FROM users WHERE Username = ?', [$username])->fetch();
    // Unknown users still cost one hash, so response time does not reveal them
    $valid = $u ? password_verify($password, $u['PasswordHash']) : (password_hash($password, PASSWORD_DEFAULT) === '');
    if (!$valid) {
        q('INSERT INTO loginattempts (Username, IpAddress, AttemptedAt) VALUES (?,?,?)', [$username, $ip, now()]);
        throw new AppError('အသုံးပြုသူအမည် သို့မဟုတ် စကားဝှက် မှားယွင်းနေပါသည်။', 401);
    }
    if ((int) $u['IsActive'] !== 1) throw new AppError('ဤအကောင့်ကို ပိတ်ထားပါသည်။ စီမံခန့်ခွဲသူထံ ဆက်သွယ်ပါ။', 403);

    q('DELETE FROM loginattempts WHERE (Username = ? AND IpAddress = ?) OR AttemptedAt < ?', [$username, $ip, date('Y-m-d H:i:s', time() - 86400)]);
    if (password_needs_rehash($u['PasswordHash'], PASSWORD_DEFAULT)) {
        q('UPDATE users SET PasswordHash = ? WHERE ID = ?', [password_hash($password, PASSWORD_DEFAULT), (int) $u['ID']]);
    }

    $token = bin2hex(random_bytes(32));
    q('DELETE FROM sessions WHERE ExpiresAt < ?', [now()]);
    q('INSERT INTO sessions (UserID, SessionTokenHash, ExpiresAt) VALUES (?,?,?)', [(int) $u['ID'], hash('sha256', $token), session_expiry()]);
    set_app_cookie(AUTH_COOKIE, $token, time() + SESSION_DAYS * 86400);
    $_COOKIE[AUTH_COOKIE] = $token;
    return $u;
}

function revoke_sessions(int $userId, int $exceptSessionId = 0): void
{
    q('UPDATE sessions SET RevokedAt = ? WHERE UserID = ? AND ID <> ? AND RevokedAt IS NULL', [now(), $userId, $exceptSessionId]);
}

function logout(): void
{
    $token = auth_token();
    if ($token !== null) {
        q('UPDATE sessions SET RevokedAt = ? WHERE SessionTokenHash = ?', [now(), hash('sha256', $token)]);
    }
    clear_auth_cookie();
}

function change_password(array $user, array $in): void
{
    $current = (string) ($in['current_password'] ?? '');
    $new = v_password($in, 'new_password');
    $hash = q('SELECT PasswordHash FROM users WHERE ID = ?', [$user['ID']])->fetchColumn();
    if (!password_verify($current, (string) $hash)) throw new AppError('လက်ရှိ စကားဝှက် မှားယွင်းနေပါသည်။');
    transaction(function () use ($user, $new) {
        q('UPDATE users SET PasswordHash = ? WHERE ID = ?', [password_hash($new, PASSWORD_DEFAULT), $user['ID']]);
        revoke_sessions($user['ID'], $user['SessionID']);
    });
}
