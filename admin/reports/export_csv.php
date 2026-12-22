<?php
/**
 * Export Laporan ke CSV (Admin Only)
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');
require_once __DIR__ . '/_report_data.php';

$pdo = getDB();

$allowedTypes = ['daily', 'period', 'best_sellers', 'stock', 'low_stock', 'stock_in', 'purchases', 'revenue_summary'];
$type = (string)($_GET['type'] ?? 'revenue_summary');
if (!in_array($type, $allowedTypes, true)) {
    $type = 'revenue_summary';
}

$startDate  = trim((string)($_GET['start_date'] ?? ($type === 'daily' ? date('Y-m-d') : date('Y-m-01'))));
$endDate    = trim((string)($_GET['end_date'] ?? date('Y-m-d')));
$categoryId = (int)($_GET['category_id'] ?? 0);
$productId  = (int)($_GET['product_id'] ?? 0);

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
    $startDate = date('Y-m-d');
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
    $endDate = date('Y-m-d');
}
if ($type !== 'daily' && $startDate > $endDate) {
    [$startDate, $endDate] = [$endDate, $startDate];
}

function sanitizeCsvCell(mixed $value): string|int|float
{
    if (is_int($value) || is_float($value)) {
        return $value;
    }
    $str = (string)$value;
    if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str)) {
        return "'" . $str;
    }
    return $str;
}

$report = fetchReportData($pdo, $type, [
    'start_date'  => $startDate,
    'end_date'    => $endDate,
    'category_id' => $categoryId,
    'product_id'  => $productId,
]);

$filename = 'kantinflow_laporan_' . $type . '_' . date('Ymd_His') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');
// UTF-8 BOM agar Excel di Windows membaca karakter dengan benar
fwrite($output, "\xEF\xBB\xBF");

fputcsv($output, [sanitizeCsvCell($report['title'])]);
fputcsv($output, array_merge(['No'], array_map('sanitizeCsvCell', $report['columns'])));

foreach ($report['rows'] as $idx => $row) {
    fputcsv($output, array_merge([$idx + 1], array_map('sanitizeCsvCell', $row)));
}

fclose($output);
exit;
