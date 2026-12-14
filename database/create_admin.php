<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../config/app.php';

function ask(string $label): string {
    echo $label . ': ';
    return trim((string) fgets(STDIN));
}
try {
    $id = create_admin(ask('Full name'), ask('Username'), ask('Password (min 8 characters, input is visible)'));
    echo "Admin created (ID $id).\n";
} catch (AppError $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
