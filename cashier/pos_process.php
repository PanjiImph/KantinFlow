<?php
/**
 * Proses Checkout POS (AJAX JSON Endpoint - Kasir Only)
 * Menerapkan Database Transaction, Row Locking (FOR UPDATE), Validasi Stok & Anti-Manipulasi Harga
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
requireRole('kasir');

if (!isPost()) {
    jsonResponse(['success' => false, 'message' => 'Metode request tidak diizinkan.'], 405);
}

// Verifikasi CSRF dari header atau POST body
$rawBody = file_get_contents('php://input');
$payload = json_decode($rawBody ?: '', true);
if (!is_array($payload)) {
    $payload = $_POST;
}

$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($payload['csrf_token'] ?? null);
if (!verifyCsrfToken(is_string($csrfToken) ? $csrfToken : null)) {
    jsonResponse(['success' => false, 'message' => 'Token keamanan (CSRF) tidak valid. Muat ulang halaman.'], 403);
}

$rawItems = $payload['items'] ?? [];
$rawPaid  = $payload['paid_amount'] ?? null;

if ($rawPaid === null || !is_numeric($rawPaid)) {
    jsonResponse(['success' => false, 'message' => 'Nominal pembayaran tidak valid.'], 422);
}

$paidAmount = (float)$rawPaid;
if (!is_finite($paidAmount) || $paidAmount < 0) {
    jsonResponse(['success' => false, 'message' => 'Nominal pembayaran tidak valid.'], 422);
}

if (!is_array($rawItems) || empty($rawItems)) {
    jsonResponse(['success' => false, 'message' => 'Keranjang belanja masih kosong.'], 422);
}

// Normalisasi & gabungkan kuantitas untuk product_id yang sama
$normalizedItems = [];
foreach ($rawItems as $item) {
    $pid = (int)($item['product_id'] ?? 0);
    $qty = (int)($item['quantity'] ?? 0);
    if ($pid <= 0 || $qty <= 0) {
        jsonResponse(['success' => false, 'message' => 'Data produk atau jumlah pada keranjang tidak valid.'], 422);
    }
    $normalizedItems[$pid] = ($normalizedItems[$pid] ?? 0) + $qty;
}

// Urutkan berdasarkan product_id ASC untuk mencegah deadlock saat row locking bersamaan
ksort($normalizedItems);

$pdo = getDB();

try {
    $pdo->beginTransaction();

    $lockStmt = $pdo->prepare("
        SELECT id, product_code, product_name, selling_price, stock, unit, status
        FROM products
        WHERE id = :id
        FOR UPDATE
    ");

    $verifiedLines = [];
    $totalAmount   = 0.0;

    foreach ($normalizedItems as $pid => $qty) {
        $lockStmt->execute([':id' => $pid]);
        $prod = $lockStmt->fetch();

        if (!$prod) {
            throw new RuntimeException('Salah satu produk tidak ditemukan di database.');
        }
        if ($prod['status'] !== 'active') {
            throw new RuntimeException("Produk \"{$prod['product_name']}\" sedang nonaktif dan tidak dapat dijual.");
        }

        $availableStock = (int)$prod['stock'];
        if ($availableStock < $qty) {
            throw new RuntimeException("Stok \"{$prod['product_name']}\" tidak mencukupi (tersedia: {$availableStock} {$prod['unit']}).");
        }

        // Gunakan harga jual resmi dari database (mencegah manipulasi harga dari frontend)
        $unitPrice = (float)$prod['selling_price'];
        $subtotal  = round($unitPrice * $qty, 2);
        $totalAmount += $subtotal;

        $verifiedLines[] = [
            'product_id'   => (int)$prod['id'],
            'product_name' => $prod['product_name'],
            'quantity'     => $qty,
            'unit_price'   => $unitPrice,
            'subtotal'     => $subtotal,
            'stock_before' => $availableStock,
            'stock_after'  => $availableStock - $qty,
        ];
    }

    $totalAmount = round($totalAmount, 2);
    if ($totalAmount <= 0) {
        throw new RuntimeException('Total transaksi tidak valid.');
    }
    if ($paidAmount < $totalAmount) {
        throw new RuntimeException('Nominal pembayaran kurang dari total belanja (' . formatRupiah($totalAmount) . ').');
    }

    $changeAmount = round($paidAmount - $totalAmount, 2);
    $saleCode     = generateTransactionCode($pdo, 'sales', 'sale_code', 'TRX');
    $userId       = currentUserId();

    // 1. Simpan header transaksi penjualan
    $insSale = $pdo->prepare("
        INSERT INTO sales (sale_code, user_id, sale_date, total_amount, paid_amount, change_amount)
        VALUES (:code, :uid, NOW(), :total, :paid, :chg)
    ");
    $insSale->execute([
        ':code'  => $saleCode,
        ':uid'   => $userId,
        ':total' => $totalAmount,
        ':paid'  => round($paidAmount, 2),
        ':chg'   => $changeAmount,
    ]);
    $saleId = (int)$pdo->lastInsertId();

    // 2. Simpan detail, kurangi stok, dan catat pergerakan stok
    $insDetail = $pdo->prepare("
        INSERT INTO sale_details (sale_id, product_id, quantity, unit_price, subtotal)
        VALUES (:sid, :pid, :qty, :price, :sub)
    ");
    $updStock = $pdo->prepare("UPDATE products SET stock = :new_stock WHERE id = :pid");
    $insMove  = $pdo->prepare("
        INSERT INTO stock_movements (product_id, user_id, movement_type, quantity, stock_before, stock_after, reference_type, reference_id, notes)
        VALUES (:pid, :uid, 'SALE', :qty, :before, :after, 'SALE', :ref_id, :notes)
    ");

    foreach ($verifiedLines as $line) {
        $insDetail->execute([
            ':sid'   => $saleId,
            ':pid'   => $line['product_id'],
            ':qty'   => $line['quantity'],
            ':price' => $line['unit_price'],
            ':sub'   => $line['subtotal'],
        ]);

        $updStock->execute([
            ':new_stock' => $line['stock_after'],
            ':pid'       => $line['product_id'],
        ]);

        $insMove->execute([
            ':pid'    => $line['product_id'],
            ':uid'    => $userId,
            ':qty'    => -$line['quantity'],
            ':before' => $line['stock_before'],
            ':after'  => $line['stock_after'],
            ':ref_id' => $saleId,
            ':notes'  => 'Penjualan ' . $saleCode,
        ]);
    }

    $pdo->commit();

    jsonResponse([
        'success'       => true,
        'message'       => "Transaksi {$saleCode} berhasil disimpan.",
        'sale_id'       => $saleId,
        'sale_code'     => $saleCode,
        'total_amount'  => $totalAmount,
        'paid_amount'   => round($paidAmount, 2),
        'change_amount' => $changeAmount,
        'receipt_url'   => url('/cashier/receipt.php?id=' . $saleId),
    ]);
} catch (RuntimeException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(['success' => false, 'message' => $e->getMessage()], 422);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[POS Checkout Error] ' . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Terjadi kesalahan saat memproses transaksi. Semua perubahan dibatalkan.'], 500);
}
