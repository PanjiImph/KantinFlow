<?php
/**
 * Helper Pengambilan Data Laporan (Digunakan bersama oleh Halaman Laporan & Export CSV)
 */

declare(strict_types=1);

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === '_report_data.php') {
    http_response_code(403);
    exit('Akses langsung tidak diizinkan.');
}

function fetchReportData(PDO $pdo, string $type, array $filters): array
{
    $startDate  = $filters['start_date'];
    $endDate    = $filters['end_date'];
    $categoryId = (int)$filters['category_id'];
    $productId  = (int)$filters['product_id'];

    $result = [
        'title'   => '',
        'columns' => [],
        'rows'    => [],
        'summary' => [],
    ];

    switch ($type) {
        case 'daily':
            $result['title'] = 'Laporan Penjualan Harian (' . formatTanggalLengkap($startDate) . ')';
            $summaryRows = callProcedure($pdo, 'CALL sp_sales_summary(:s, :e)', [
                ':s' => $startDate,
                ':e' => $startDate,
            ]);
            $sum = $summaryRows[0] ?? ['total_transactions' => 0, 'total_revenue' => 0, 'total_items_sold' => 0, 'average_transaction' => 0];

            $stmt = $pdo->prepare("SELECT * FROM v_sales_report WHERE sale_day = :d ORDER BY sale_date DESC");
            $stmt->execute([':d' => $startDate]);
            $rows = $stmt->fetchAll();

            $result['summary'] = [
                'Total Transaksi'      => number_format((int)$sum['total_transactions']) . ' transaksi',
                'Total Item Terjual'   => number_format((int)$sum['total_items_sold']) . ' unit',
                'Rata-rata Transaksi'  => formatRupiah($sum['average_transaction']),
                'Total Pendapatan'     => formatRupiah($sum['total_revenue']),
            ];
            $result['columns'] = ['No. Transaksi', 'Waktu', 'Kasir', 'Jumlah Item', 'Total', 'Dibayar', 'Kembalian'];
            foreach ($rows as $r) {
                $result['rows'][] = [
                    $r['sale_code'],
                    formatTanggal($r['sale_date'], true),
                    $r['cashier_name'],
                    (int)$r['total_qty'] . ' unit',
                    (float)$r['total_amount'],
                    (float)$r['paid_amount'],
                    (float)$r['change_amount'],
                ];
            }
            $result['moneyCols'] = [4, 5, 6];
            break;

        case 'period':
            $result['title'] = 'Laporan Penjualan Periode ' . formatTanggal($startDate) . ' s/d ' . formatTanggal($endDate);
            $summaryRows = callProcedure($pdo, 'CALL sp_sales_summary(:s, :e)', [
                ':s' => $startDate,
                ':e' => $endDate,
            ]);
            $sum = $summaryRows[0] ?? ['total_transactions' => 0, 'total_revenue' => 0, 'total_items_sold' => 0, 'average_transaction' => 0];

            $stmt = $pdo->prepare("
                SELECT * FROM v_sales_report
                WHERE sale_day BETWEEN :s AND :e
                ORDER BY sale_date DESC
            ");
            $stmt->execute([':s' => $startDate, ':e' => $endDate]);
            $rows = $stmt->fetchAll();

            $result['summary'] = [
                'Total Transaksi'      => number_format((int)$sum['total_transactions']) . ' transaksi',
                'Total Item Terjual'   => number_format((int)$sum['total_items_sold']) . ' unit',
                'Rata-rata Transaksi'  => formatRupiah($sum['average_transaction']),
                'Total Pendapatan'     => formatRupiah($sum['total_revenue']),
            ];
            $result['columns'] = ['No. Transaksi', 'Tanggal', 'Kasir', 'Total Item', 'Total Belanja', 'Dibayar', 'Kembalian'];
            foreach ($rows as $r) {
                $result['rows'][] = [
                    $r['sale_code'],
                    formatTanggal($r['sale_date'], true),
                    $r['cashier_name'],
                    (int)$r['total_qty'] . ' unit',
                    (float)$r['total_amount'],
                    (float)$r['paid_amount'],
                    (float)$r['change_amount'],
                ];
            }
            $result['moneyCols'] = [4, 5, 6];
            break;

        case 'best_sellers':
            $result['title'] = 'Laporan Produk Terlaris (' . formatTanggal($startDate) . ' s/d ' . formatTanggal($endDate) . ')';
            $rows = callProcedure($pdo, 'CALL sp_product_sales_report(:s, :e, :cat)', [
                ':s'   => $startDate,
                ':e'   => $endDate,
                ':cat' => $categoryId,
            ]);
            $totalQty = 0;
            $totalRev = 0.0;
            $totalProfit = 0.0;

            $result['columns'] = ['Kode', 'Nama Produk', 'Kategori', 'Terjual', 'Stok Sisa', 'Total Pendapatan', 'Estimasi Laba'];
            foreach ($rows as $r) {
                $totalQty += (int)$r['total_qty'];
                $totalRev += (float)$r['total_revenue'];
                $totalProfit += (float)$r['estimated_profit'];
                $result['rows'][] = [
                    $r['product_code'],
                    $r['product_name'],
                    $r['category_name'],
                    (int)$r['total_qty'] . ' ' . $r['unit'],
                    (int)$r['current_stock'] . ' ' . $r['unit'],
                    (float)$r['total_revenue'],
                    (float)$r['estimated_profit'],
                ];
            }
            $result['summary'] = [
                'Produk Terjual (SKU)' => count($rows) . ' produk',
                'Total Kuantitas'      => number_format($totalQty) . ' unit',
                'Total Penjualan'      => formatRupiah($totalRev),
                'Estimasi Laba Kotor'  => formatRupiah($totalProfit),
            ];
            $result['moneyCols'] = [5, 6];
            break;

        case 'stock':
            $result['title'] = 'Laporan Stok Produk Saat Ini';
            $sql = "SELECT * FROM v_product_stock WHERE 1=1";
            $params = [];
            if ($categoryId > 0) {
                $sql .= " AND category_id = :cat";
                $params[':cat'] = $categoryId;
            }
            if ($productId > 0) {
                $sql .= " AND id = :pid";
                $params[':pid'] = $productId;
            }
            $sql .= " ORDER BY category_name ASC, product_name ASC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll();

            $totalAsset = 0.0;
            $totalPot = 0.0;
            $totalQty = 0;
            $result['columns'] = ['Kode', 'Nama Produk', 'Kategori', 'Stok', 'Min. Stok', 'Kondisi', 'Nilai Modal', 'Potensi Jual'];
            foreach ($rows as $r) {
                $totalQty += (int)$r['stock'];
                $totalAsset += (float)$r['stock_asset_value'];
                $totalPot += (float)$r['potential_sales_value'];
                $result['rows'][] = [
                    $r['product_code'],
                    $r['product_name'],
                    $r['category_name'],
                    (int)$r['stock'] . ' ' . $r['unit'],
                    (int)$r['minimum_stock'] . ' ' . $r['unit'],
                    $r['stock_status'],
                    (float)$r['stock_asset_value'],
                    (float)$r['potential_sales_value'],
                ];
            }
            $result['summary'] = [
                'Total SKU'          => count($rows) . ' produk',
                'Total Unit Stok'    => number_format($totalQty) . ' unit',
                'Total Nilai Modal'  => formatRupiah($totalAsset),
                'Potensi Nilai Jual' => formatRupiah($totalPot),
            ];
            $result['moneyCols'] = [6, 7];
            break;

        case 'low_stock':
            $result['title'] = 'Laporan Produk Stok Menipis & Habis';
            $sql = "SELECT * FROM v_low_stock_products WHERE 1=1";
            $params = [];
            if ($categoryId > 0) {
                $sql .= " AND category_id = :cat";
                $params[':cat'] = $categoryId;
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll();

            $emptyCount = 0;
            $lowCount = 0;
            $result['columns'] = ['Kode', 'Nama Produk', 'Kategori', 'Stok Sisa', 'Batas Min.', 'Status', 'Harga Beli'];
            foreach ($rows as $r) {
                if ((int)$r['stock'] <= 0) {
                    $emptyCount++;
                } else {
                    $lowCount++;
                }
                $result['rows'][] = [
                    $r['product_code'],
                    $r['product_name'],
                    $r['category_name'],
                    (int)$r['stock'] . ' ' . $r['unit'],
                    (int)$r['minimum_stock'] . ' ' . $r['unit'],
                    $r['stock_status'],
                    (float)$r['purchase_price'],
                ];
            }
            $result['summary'] = [
                'Total Perlu Restock' => count($rows) . ' produk',
                'Stok Habis'          => $emptyCount . ' produk',
                'Stok Menipis'        => $lowCount . ' produk',
            ];
            $result['moneyCols'] = [6];
            break;

        case 'stock_in':
            $result['title'] = 'Laporan Stok Masuk (' . formatTanggal($startDate) . ' s/d ' . formatTanggal($endDate) . ')';
            $sql = "
                SELECT sm.*, p.product_code, p.product_name, p.unit, u.name AS user_name
                FROM stock_movements sm
                INNER JOIN products p ON p.id = sm.product_id
                INNER JOIN users u ON u.id = sm.user_id
                WHERE sm.quantity > 0
                  AND DATE(sm.created_at) BETWEEN :s AND :e
            ";
            $params = [':s' => $startDate, ':e' => $endDate];
            if ($productId > 0) {
                $sql .= " AND sm.product_id = :pid";
                $params[':pid'] = $productId;
            }
            $sql .= " ORDER BY sm.created_at DESC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll();

            $totalIn = 0;
            $result['columns'] = ['Tanggal', 'Kode Produk', 'Nama Produk', 'Sumber', 'Qty Masuk', 'Stok Akhir', 'Petugas', 'Catatan'];
            foreach ($rows as $r) {
                $totalIn += (int)$r['quantity'];
                $result['rows'][] = [
                    formatTanggal($r['created_at'], true),
                    $r['product_code'],
                    $r['product_name'],
                    $r['movement_type'],
                    '+' . (int)$r['quantity'] . ' ' . $r['unit'],
                    (int)$r['stock_after'] . ' ' . $r['unit'],
                    $r['user_name'],
                    $r['notes'] ?: '-',
                ];
            }
            $result['summary'] = [
                'Jumlah Catatan'  => count($rows) . ' aktivitas',
                'Total Unit Masuk' => number_format($totalIn) . ' unit',
            ];
            $result['moneyCols'] = [];
            break;

        case 'purchases':
            $result['title'] = 'Laporan Pembelian Barang (' . formatTanggal($startDate) . ' s/d ' . formatTanggal($endDate) . ')';
            $stmt = $pdo->prepare("
                SELECT p.*, s.supplier_name, u.name AS admin_name,
                       (SELECT COALESCE(SUM(pd.quantity), 0) FROM purchase_details pd WHERE pd.purchase_id = p.id) AS total_qty
                FROM purchases p
                INNER JOIN suppliers s ON s.id = p.supplier_id
                INNER JOIN users u ON u.id = p.user_id
                WHERE p.purchase_date BETWEEN :s AND :e
                ORDER BY p.purchase_date DESC, p.id DESC
            ");
            $stmt->execute([':s' => $startDate, ':e' => $endDate]);
            $rows = $stmt->fetchAll();

            $totalSpend = 0.0;
            $totalQty = 0;
            $result['columns'] = ['Kode PO', 'Tanggal', 'Pemasok', 'Petugas', 'Total Unit', 'Total Pembelian', 'Catatan'];
            foreach ($rows as $r) {
                $totalSpend += (float)$r['total_amount'];
                $totalQty += (int)$r['total_qty'];
                $result['rows'][] = [
                    $r['purchase_code'],
                    formatTanggal($r['purchase_date']),
                    $r['supplier_name'],
                    $r['admin_name'],
                    (int)$r['total_qty'] . ' unit',
                    (float)$r['total_amount'],
                    $r['notes'] ?: '-',
                ];
            }
            $result['summary'] = [
                'Total Transaksi PO' => count($rows) . ' PO',
                'Total Unit Dibeli'  => number_format($totalQty) . ' unit',
                'Total Belanja Stok' => formatRupiah($totalSpend),
            ];
            $result['moneyCols'] = [5];
            break;

        case 'revenue_summary':
        default:
            $result['title'] = 'Ringkasan Pendapatan & Arus Operasional (' . formatTanggal($startDate) . ' s/d ' . formatTanggal($endDate) . ')';
            $summaryRows = callProcedure($pdo, 'CALL sp_sales_summary(:s, :e)', [
                ':s' => $startDate,
                ':e' => $endDate,
            ]);
            $sum = $summaryRows[0] ?? ['total_transactions' => 0, 'total_revenue' => 0, 'total_items_sold' => 0, 'average_transaction' => 0];

            $poStmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) FROM purchases WHERE purchase_date BETWEEN :s AND :e");
            $poStmt->execute([':s' => $startDate, ':e' => $endDate]);
            $totalPurchase = (float)$poStmt->fetchColumn();

            $cogsStmt = $pdo->prepare("
                SELECT COALESCE(SUM(sd.quantity * p.purchase_price), 0)
                FROM sale_details sd
                INNER JOIN sales s ON s.id = sd.sale_id
                INNER JOIN products p ON p.id = sd.product_id
                WHERE DATE(s.sale_date) BETWEEN :s AND :e
            ");
            $cogsStmt->execute([':s' => $startDate, ':e' => $endDate]);
            $estimatedCogs = (float)$cogsStmt->fetchColumn();
            $grossProfit = (float)$sum['total_revenue'] - $estimatedCogs;

            $dailyStmt = $pdo->prepare("
                SELECT DATE(s.sale_date) AS sale_day,
                       COUNT(DISTINCT s.id) AS trx_count,
                       COALESCE(SUM(s.total_amount), 0) AS revenue
                FROM sales s
                WHERE DATE(s.sale_date) BETWEEN :s AND :e
                GROUP BY DATE(s.sale_date)
                ORDER BY sale_day DESC
            ");
            $dailyStmt->execute([':s' => $startDate, ':e' => $endDate]);
            $rows = $dailyStmt->fetchAll();

            $result['summary'] = [
                'Total Pendapatan Kotor' => formatRupiah($sum['total_revenue']),
                'Estimasi HPP (Modal)'   => formatRupiah($estimatedCogs),
                'Estimasi Laba Kotor'    => formatRupiah($grossProfit),
                'Total Belanja Pembelian' => formatRupiah($totalPurchase),
            ];
            $result['columns'] = ['Tanggal', 'Jumlah Transaksi', 'Total Pendapatan'];
            foreach ($rows as $r) {
                $result['rows'][] = [
                    formatTanggalLengkap($r['sale_day']),
                    (int)$r['trx_count'] . ' transaksi',
                    (float)$r['revenue'],
                ];
            }
            $result['moneyCols'] = [2];
            break;
    }

    return $result;
}
