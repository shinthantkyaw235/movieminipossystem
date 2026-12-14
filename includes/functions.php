<?php
declare(strict_types=1);

/** An error whose message is safe to show to the user. */
class AppError extends RuntimeException
{
    public function __construct(string $message, public int $status = 422) { parent::__construct($message); }
}

function e(mixed $v): string { return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $path): string { return BASE_URL . '/' . ltrim($path, '/'); }
function redirect(string $path): never { header('Location: ' . url($path)); exit; }
function now(): string { return date('Y-m-d H:i:s'); }

function send_security_headers(): void
{
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    if ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')) header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    header('Referrer-Policy: same-origin');
    header('Cache-Control: no-store');
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    foreach (array_values($params) as $i => $v) {
        $st->bindValue($i + 1, $v, is_int($v) ? PDO::PARAM_INT : ($v === null ? PDO::PARAM_NULL : PDO::PARAM_STR));
    }
    $st->execute();
    return $st;
}

function transaction(callable $fn): mixed
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $result = $fn();
        $pdo->commit();
        return $result;
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $ex;
    }
}

/* ---------- Input validation ---------- */

function str_input(array $in, string $key): string
{
    $v = $in[$key] ?? '';
    return is_scalar($v) ? trim((string) $v) : '';
}

function v_text(array $in, string $key, string $label, int $max): string
{
    $v = str_input($in, $key);
    if ($v === '') throw new AppError("$label ဖြည့်သွင်းရန် လိုအပ်ပါသည်။");
    if (!mb_check_encoding($v, 'UTF-8') || mb_strlen($v) > $max) throw new AppError("$label သည် အများဆုံး $max လုံးအထိ ဖြစ်ရပါမည်။");
    return $v;
}

function valid_date(string $v): bool
{
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $v);
    return $d !== false && $d->format('Y-m-d') === $v && $v >= '2000-01-01' && $v <= '2100-12-31';
}

function v_date(array $in, string $key, string $label): string
{
    $v = str_input($in, $key);
    if (!valid_date($v)) throw new AppError("$label ရက်စွဲ မှန်ကန်မှု မရှိပါ။");
    return $v;
}

function v_amount(array $in, string $key, string $label): string
{
    $v = str_replace(',', '', str_input($in, $key));
    if (!preg_match('/^\d{1,12}(\.\d{1,2})?$/', $v)) {
        throw new AppError("$label သည် 0 နှင့်အထက် ဂဏန်းဖြစ်ရပါမည် (ဒဿမ 2 လုံးအထိ)။");
    }
    return $v;
}

function v_id(array $in, string $key = 'id'): int
{
    $v = str_input($in, $key);
    if (!ctype_digit($v) || (int) $v < 1) throw new AppError('မှတ်တမ်းအမှတ် မမှန်ကန်ပါ။');
    return (int) $v;
}

function v_username(array $in): string
{
    $v = strtolower(str_input($in, 'username'));
    if (!preg_match('/^[a-z0-9._-]{3,50}$/', $v)) {
        throw new AppError('အသုံးပြုသူအမည်သည် အင်္ဂလိပ်အက္ခရာ၊ ဂဏန်း၊ အစက် (.)၊ တုံးတို (-) သို့မဟုတ် underscore (_) ပါဝင်သော 3 မှ 50 လုံး ဖြစ်ရပါမည်။');
    }
    return $v;
}

function v_password(array $in, string $key = 'password', string $confirm = 'confirm_password'): string
{
    $v = (string) ($in[$key] ?? '');
    if (strlen($v) < 8 || strlen($v) > 72) throw new AppError('စကားဝှက်သည် 8 လုံးမှ 72 လုံးအထိ ဖြစ်ရပါမည်။');
    if ($v !== (string) ($in[$confirm] ?? '')) throw new AppError('စကားဝှက်နှစ်ခု ကိုက်ညီမှု မရှိပါ။');
    return $v;
}

function request_key(array $in): ?string
{
    $v = str_input($in, 'request_key');
    return preg_match('/^[a-f0-9]{16,40}$/', $v) ? $v : null;
}

/** Escapes LIKE wildcards; use with: LIKE ? ESCAPE '!' */
function like(string $v): string { return '%' . strtr($v, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%'; }

/* ---------- users and audit ---------- */

function audit(int $userId, string $action, string $table, int $recordId, ?array $old = null, ?array $new = null): void
{
    $json = fn(?array $a) => $a === null ? null : json_encode($a, JSON_UNESCAPED_UNICODE);
    q('INSERT INTO auditlog (UserID, Action, TableName, RecordID, OldValue, NewValue) VALUES (?,?,?,?,?,?)',
        [$userId, $action, $table, $recordId, $json($old), $json($new)]);
}

function insert_user(string $name, string $username, string $password, string $role): int
{
    if (q('SELECT ID FROM users WHERE Username = ?', [$username])->fetch()) {
        throw new AppError('ဤအသုံးပြုသူအမည်ကို အသုံးပြုပြီးဖြစ်ပါသည်။', 409);
    }
    try {
        q('INSERT INTO users (DriverName, Username, PasswordHash, Role, IsActive) VALUES (?,?,?,?,1)',
            [$name, $username, password_hash($password, PASSWORD_DEFAULT), $role]);
    } catch (PDOException $ex) {
        if ($ex->getCode() === '23000') throw new AppError('ဤအသုံးပြုသူအမည်ကို အသုံးပြုပြီးဖြစ်ပါသည်။', 409);
        throw $ex;
    }
    return (int) db()->lastInsertId();
}

function create_admin(string $name, string $username, string $password): int
{
    $in = ['name' => $name, 'username' => $username, 'password' => $password, 'confirm_password' => $password];
    return insert_user(v_text($in, 'name', 'Full name', 100), v_username($in), v_password($in), 'Admin');
}
