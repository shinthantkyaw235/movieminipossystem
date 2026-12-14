<?php
declare(strict_types=1);
require __DIR__ . '/../config/app.php';

function json_out(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

set_exception_handler(function (Throwable $ex): void {
    if ($ex instanceof AppError) json_out(['ok' => false, 'error' => $ex->getMessage()], $ex->status);
    error_log((string) $ex);
    json_out(['ok' => false, 'error' => 'ဆာဗာတွင် ပြဿနာတစ်ခု ဖြစ်ပွားနေပါသည်။ ထပ်မံကြိုးစားပါ။'], 500);
});

/**
 * Runs an API request: checks method, authentication, role and CSRF, then calls the handler.
 * $role: 'Admin', 'Driver', 'Any' (logged in) or null (public).
 */
function api(?string $role, array $handlers): never
{
    send_security_headers();
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (!isset($handlers[$method])) json_out(['ok' => false, 'error' => 'ဤလုပ်ဆောင်ချက်ကို ခွင့်မပြုပါ။'], 405);

    $user = null;
    if ($role !== null) {
        $user = current_user();
        if ($user === null) json_out(['ok' => false, 'error' => 'အကောင့်ပြန်ဝင်ပါ။', 'login' => url('login.php')], 401);
        if ($role !== 'Any' && $user['Role'] !== $role) json_out(['ok' => false, 'error' => 'ဤလုပ်ဆောင်ချက်ကို လုပ်ဆောင်ခွင့် မရှိပါ။'], 403);
    }

    if ($method === 'GET') {
        $input = $_GET;
    } else {
        csrf_verify($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
        $input = json_decode((string) file_get_contents('php://input'), true);
        if (!is_array($input)) throw new AppError('တောင်းဆိုမှု မမှန်ကန်ပါ။', 400);
    }
    json_out(['ok' => true] + ($handlers[$method]($input, $user) ?? []));
}
