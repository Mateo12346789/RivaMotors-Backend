<?php
// Downloads the sales list as a CSV file that opens in Excel.
require __DIR__ . '/includes/bootstrap.php';
require_permission('manage_cars');

$saleModel = new SaleModel();
$sales = is_admin() ? $saleModel->all() : $saleModel->all('salesman_id', $_SESSION['user_id']);
$status = in_array($_GET['status'] ?? '', ['pending', 'completed', 'cancelled'], true) ? $_GET['status'] : '';
if ($status) {
    $sales = array_filter($sales, function ($sale) use ($status) { return $sale['status'] === $status; });
}

log_event('info', 'sale.export', 'Downloaded ' . count($sales) . ' sale(s) as CSV');

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="sales-' . date('Y-m-d') . '.csv"');
$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // tells Excel the file is UTF-8 (so č, ć, š show correctly)
fputcsv($out, ['Sale', 'Requested (UTC)', 'Completed (UTC)', 'Car', 'Buyer', 'Buyer email', 'Car price', 'Total', 'Status', 'Payment', 'Payment reference']);
foreach ($sales as $sale) {
    $row = [$sale['id'], $sale['requested_at'], $sale['completed_at'], $sale['brand'] . ' ' . $sale['model'],
            $sale['buyer_first_name'] . ' ' . $sale['buyer_last_name'], $sale['buyer_email'], $sale['base_car_price'],
            $sale['total_price'], $sale['status'], $sale['payment_status'], $sale['payment_reference']];
    // a cell starting with = + - @ could run as a formula in Excel, so prefix it with '
    $row = array_map(function ($cell) { return preg_match('/^[=+\-@]/', (string) $cell) ? "'" . $cell : $cell; }, $row);
    fputcsv($out, $row);
}
fclose($out);
