<?php
declare(strict_types=1);
require __DIR__ . '/../../includes/api.php';
require ROOT_PATH . '/includes/admin.php';
if (($_GET['format'] ?? '') === 'csv') {
    require_role('Admin');
    $type = str_input($_GET, 'type');
    $r = build_report($type, $_GET);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="report-' . preg_replace('/[^a-z]/', '', $type) . '-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    // Prefix cells that spreadsheet programs would treat as formulas
    $safe = fn($v) => (is_string($v) && !is_numeric($v) && preg_match('/^[=+\-@\t\r]/', $v)) ? "'" . $v : $v;
    fputcsv($out, array_column(array_values($r['columns']), 0), ',', '"', '');
    foreach ($r['rows'] as $row) fputcsv($out, array_map(fn($k) => $safe($row[$k] ?? ''), array_keys($r['columns'])), ',', '"', '');
    exit;
}
api('Admin', ['GET' => fn(array $in) => build_report(str_input($in, 'type'), $in)]);
