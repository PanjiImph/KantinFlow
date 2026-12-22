-- ============================================================================
-- KantinFlow - Data Demo (Seed Data)
-- Akun Demo:
--   Admin  : admin  / admin123
--   Kasir  : Panji  / Kasir123
--   Kasir 1: kasir1 / kasir123
--   Kasir 2: kasir2 / kasir123
-- ============================================================================

USE `kantinflow_db`;

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE `audit_logs`;
TRUNCATE TABLE `stock_movements`;
TRUNCATE TABLE `sale_details`;
TRUNCATE TABLE `sales`;
TRUNCATE TABLE `purchase_details`;
TRUNCATE TABLE `purchases`;
TRUNCATE TABLE `products`;
TRUNCATE TABLE `suppliers`;
TRUNCATE TABLE `categories`;
TRUNCATE TABLE `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. Users (Password di-hash menggunakan bcrypt / password_hash PHP 8.2)
-- ----------------------------------------------------------------------------
INSERT INTO `users` (`id`, `name`, `username`, `password`, `role`, `status`) VALUES
(1, 'Administrator Kantin', 'admin', '$2y$10$KFNSfvCmEV0RG/i1vmmUXeAH2AgutB4u29nwD1Bj2sF8Bgic502ay', 'admin', 'active'),
(2, 'Rina Putri', 'kasir1', '$2y$10$f2E/.AabPVFfkoHUb7KDM.L2EYLtRrRZyDEDurQbDndTstTr4LtY.', 'kasir', 'active'),
(3, 'Budi Santoso', 'kasir2', '$2y$10$f2E/.AabPVFfkoHUb7KDM.L2EYLtRrRZyDEDurQbDndTstTr4LtY.', 'kasir', 'active'),
(4, 'Panji', 'Panji', '$2y$10$zq2.P.AQqPJRcZto3xVkNeBN9CFPlz7P36u41Zmz4q.hQgCrla4SK', 'kasir', 'active');

-- ----------------------------------------------------------------------------
-- 2. Categories (5 Kategori)
-- ----------------------------------------------------------------------------
INSERT INTO `categories` (`id`, `category_name`, `description`) VALUES
(1, 'Makanan Berat', 'Menu makanan utama dan paket nasi kantin kampus'),
(2, 'Minuman', 'Air mineral, minuman dingin, kopi, dan susu kemasan'),
(3, 'Snack & Roti', 'Roti, gorengan, kue basah, dan makanan ringan'),
(4, 'Mie & Instan', 'Aneka mie instan siap saji dan cup noodle'),
(5, 'Perlengkapan', 'Alat tulis dan kebutuhan harian mahasiswa');

-- ----------------------------------------------------------------------------
-- 3. Suppliers (4 Pemasok)
-- ----------------------------------------------------------------------------
INSERT INTO `suppliers` (`id`, `supplier_name`, `contact_name`, `phone`, `address`, `notes`) VALUES
(1, 'PT Segar Jaya Distribusi', 'Hendra Wijaya', '081234567801', 'Jl. Raya Industri No. 45, Depok', 'Pemasok utama air mineral, teh, kopi, dan susu kemasan'),
(2, 'CV Sumber Pangan Kampus', 'Siti Aminah', '081234567802', 'Jl. Margonda Raya No. 112, Depok', 'Pemasok bahan makanan pokok, lauk, dan mie instan'),
(3, 'Toko Grosir Makmur', 'Agus Pratama', '081234567803', 'Jl. Nusantara No. 18, Depok', 'Pemasok snack, roti kemasan, dan kue basah harian'),
(4, 'UD Stationery Ceria', 'Dewi Lestari', '081234567804', 'Jl. Kukusan Raya No. 7, Depok', 'Pemasok alat tulis dan tisu kebutuhan mahasiswa');

-- ----------------------------------------------------------------------------
-- 4. Products (22 Produk Realistis Kantin Kampus)
-- ----------------------------------------------------------------------------
INSERT INTO `products` (`id`, `category_id`, `product_code`, `product_name`, `purchase_price`, `selling_price`, `stock`, `minimum_stock`, `unit`, `status`) VALUES
(1,  1, 'MKN-001', 'Nasi Goreng Spesial',        11000.00, 15000.00, 16,  5, 'porsi',   'active'),
(2,  1, 'MKN-002', 'Ayam Geprek Sambal Matah',  13000.00, 18000.00, 13,  5, 'porsi',   'active'),
(3,  1, 'MKN-003', 'Soto Ayam Kampus',          10000.00, 14000.00, 10,  5, 'porsi',   'active'),
(4,  1, 'MKN-004', 'Nasi Rames Komplit',        12000.00, 16000.00,  4,  5, 'porsi',   'active'),
(5,  2, 'MNM-001', 'Air Mineral 600ml',          2200.00,  4000.00, 37, 12, 'botol',   'active'),
(6,  2, 'MNM-002', 'Teh Botol Kemasan 350ml',    3200.00,  5000.00, 26, 10, 'botol',   'active'),
(7,  2, 'MNM-003', 'Es Teh Manis Jumbo',         1500.00,  4000.00, 29, 10, 'gelas',   'active'),
(8,  2, 'MNM-004', 'Kopi Susu Gula Aren',        6500.00, 10000.00, 19,  8, 'cup',     'active'),
(9,  2, 'MNM-005', 'Kopi Hitam Panas',           2500.00,  5000.00, 18,  8, 'cup',     'active'),
(10, 2, 'MNM-006', 'Susu UHT Cokelat 250ml',     4500.00,  7000.00,  8, 10, 'kotak',   'active'),
(11, 2, 'MNM-007', 'Jus Jeruk Kemasan 300ml',    5000.00,  8000.00,  0,  8, 'botol',   'active'),
(12, 3, 'SNK-001', 'Roti Cokelat Keju',          4000.00,  6500.00, 15,  6, 'pcs',     'active'),
(13, 3, 'SNK-002', 'Sandwich Telur Mayo',        6000.00,  9000.00, 12,  5, 'pcs',     'active'),
(14, 3, 'SNK-003', 'Risoles Mayo',               2000.00,  3500.00, 22,  8, 'pcs',     'active'),
(15, 3, 'SNK-004', 'Lemper Ayam',                2000.00,  3500.00,  5,  8, 'pcs',     'active'),
(16, 3, 'SNK-005', 'Keripik Singkong Balado',    3500.00,  6000.00, 20,  6, 'bungkus', 'active'),
(17, 3, 'SNK-006', 'Biskuit Wafer Cokelat',      2500.00,  4500.00,  0,  6, 'bungkus', 'active'),
(18, 4, 'MIE-001', 'Mie Goreng Instan + Telur',  5000.00,  8500.00, 25, 10, 'porsi',   'active'),
(19, 4, 'MIE-002', 'Mie Kuah Soto + Telur',      5000.00,  8500.00, 22, 10, 'porsi',   'active'),
(20, 4, 'MIE-003', 'Pop Mie Ayam Bawang',        4500.00,  7000.00, 21,  8, 'cup',     'active'),
(21, 5, 'PLK-001', 'Pulpen Gel Hitam 0.5mm',     2000.00,  3500.00, 22,  5, 'pcs',     'active'),
(22, 5, 'PLK-002', 'Tisu Saku 50 Lembar',        1500.00,  3000.00, 28,  8, 'pack',    'active');

-- ----------------------------------------------------------------------------
-- 5. Purchases (4 Transaksi Pembelian Stok Masuk)
-- ----------------------------------------------------------------------------
INSERT INTO `purchases` (`id`, `purchase_code`, `supplier_id`, `user_id`, `purchase_date`, `total_amount`, `notes`) VALUES
(1, 'PO-20261201-0001', 2, 1, DATE_SUB(CURDATE(), INTERVAL 5 DAY), 1188000.00, 'Belanja stok makanan berat dan mie instan mingguan'),
(2, 'PO-20261201-0002', 1, 1, DATE_SUB(CURDATE(), INTERVAL 4 DAY),  590800.00, 'Restock minuman botol, kopi, dan susu UHT'),
(3, 'PO-20261201-0003', 3, 1, DATE_SUB(CURDATE(), INTERVAL 3 DAY),  369000.00, 'Restock roti, gorengan, dan snack kemasan'),
(4, 'PO-20261201-0004', 4, 1, DATE_SUB(CURDATE(), INTERVAL 2 DAY),   93000.00, 'Belanja perlengkapan alat tulis dan tisu');

INSERT INTO `purchase_details` (`purchase_id`, `product_id`, `quantity`, `purchase_price`, `subtotal`) VALUES
-- PO 1
(1,  1, 25, 11000.00, 275000.00),
(1,  2, 20, 13000.00, 260000.00),
(1,  3, 15, 10000.00, 150000.00),
(1,  4, 10, 12000.00, 120000.00),
(1, 18, 30,  5000.00, 150000.00),
(1, 19, 25,  5000.00, 125000.00),
(1, 20, 24,  4500.00, 108000.00),
-- PO 2
(2,  5, 48,  2200.00, 105600.00),
(2,  6, 36,  3200.00, 115200.00),
(2,  7, 40,  1500.00,  60000.00),
(2,  8, 24,  6500.00, 156000.00),
(2,  9, 20,  2500.00,  50000.00),
(2, 10, 12,  4500.00,  54000.00),
(2, 11, 10,  5000.00,  50000.00),
-- PO 3
(3, 12, 20,  4000.00,  80000.00),
(3, 13, 15,  6000.00,  90000.00),
(3, 14, 30,  2000.00,  60000.00),
(3, 15, 15,  2000.00,  30000.00),
(3, 16, 24,  3500.00,  84000.00),
(3, 17, 10,  2500.00,  25000.00),
-- PO 4
(4, 21, 24,  2000.00,  48000.00),
(4, 22, 30,  1500.00,  45000.00);

-- ----------------------------------------------------------------------------
-- 6. Sales (8 Transaksi Penjualan: 5 hari-hari sebelumnya + 3 hari ini)
-- ----------------------------------------------------------------------------
INSERT INTO `sales` (`id`, `sale_code`, `user_id`, `sale_date`, `total_amount`, `paid_amount`, `change_amount`) VALUES
(1, 'TRX-DEMO-0001', 2, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 3 DAY), '10:15:00'),  89000.00, 100000.00, 11000.00),
(2, 'TRX-DEMO-0002', 3, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '11:30:00'), 102000.00, 110000.00,  8000.00),
(3, 'TRX-DEMO-0003', 2, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '13:45:00'), 127000.00, 150000.00, 23000.00),
(4, 'TRX-DEMO-0004', 3, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '09:20:00'), 166500.00, 170000.00,  3500.00),
(5, 'TRX-DEMO-0005', 2, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '12:10:00'), 158000.00, 160000.00,  2000.00),
(6, 'TRX-DEMO-0006', 2, TIMESTAMP(CURDATE(), '08:15:00'),                           166000.00, 200000.00, 34000.00),
(7, 'TRX-DEMO-0007', 3, TIMESTAMP(CURDATE(), '09:30:00'),                           119500.00, 120000.00,   500.00),
(8, 'TRX-DEMO-0008', 2, TIMESTAMP(CURDATE(), '10:15:00'),                            98500.00, 100000.00,  1500.00);

INSERT INTO `sale_details` (`sale_id`, `product_id`, `quantity`, `unit_price`, `subtotal`) VALUES
-- Sale 1
(1,  1, 3, 15000.00, 45000.00),
(1,  5, 4,  4000.00, 16000.00),
(1,  7, 2,  4000.00,  8000.00),
(1, 12, 2,  6500.00, 13000.00),
(1, 21, 2,  3500.00,  7000.00),
-- Sale 2
(2,  2, 2, 18000.00, 36000.00),
(2,  6, 3,  5000.00, 15000.00),
(2,  8, 2, 10000.00, 20000.00),
(2, 14, 4,  3500.00, 14000.00),
(2, 18, 2,  8500.00, 17000.00),
-- Sale 3
(3,  3, 3, 14000.00, 42000.00),
(3,  5, 2,  4000.00,  8000.00),
(3,  9, 2,  5000.00, 10000.00),
(3, 11, 5,  8000.00, 40000.00),
(3, 17, 6,  4500.00, 27000.00),
-- Sale 4
(4,  1, 2, 15000.00, 30000.00),
(4,  4, 4, 16000.00, 64000.00),
(4,  7, 5,  4000.00, 20000.00),
(4, 13, 3,  9000.00, 27000.00),
(4, 19, 3,  8500.00, 25500.00),
-- Sale 5
(5,  2, 3, 18000.00, 54000.00),
(5,  6, 4,  5000.00, 20000.00),
(5, 10, 4,  7000.00, 28000.00),
(5, 15,10,  3500.00, 35000.00),
(5, 20, 3,  7000.00, 21000.00),
-- Sale 6 (Hari Ini)
(6,  1, 4, 15000.00, 60000.00),
(6,  4, 2, 16000.00, 32000.00),
(6,  5, 5,  4000.00, 20000.00),
(6,  8, 3, 10000.00, 30000.00),
(6, 16, 4,  6000.00, 24000.00),
-- Sale 7 (Hari Ini)
(7,  2, 2, 18000.00, 36000.00),
(7,  3, 2, 14000.00, 28000.00),
(7,  7, 4,  4000.00, 16000.00),
(7, 14, 4,  3500.00, 14000.00),
(7, 18, 3,  8500.00, 25500.00),
-- Sale 8 (Hari Ini)
(8,  6, 3,  5000.00, 15000.00),
(8, 11, 5,  8000.00, 40000.00),
(8, 12, 3,  6500.00, 19500.00),
(8, 17, 4,  4500.00, 18000.00),
(8, 22, 2,  3000.00,  6000.00);

-- ----------------------------------------------------------------------------
-- 7. Stock Movements (Audit Trail Selaras dengan Purchases & Sales)
-- ----------------------------------------------------------------------------
INSERT INTO `stock_movements` (`product_id`, `user_id`, `movement_type`, `quantity`, `stock_before`, `stock_after`, `reference_type`, `reference_id`, `notes`, `created_at`) VALUES
-- Pembelian PO-1
( 1, 1, 'PURCHASE', 25,  0, 25, 'PURCHASE', 1, 'Pembelian PO-20261201-0001', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 5 DAY), '08:00:00')),
( 2, 1, 'PURCHASE', 20,  0, 20, 'PURCHASE', 1, 'Pembelian PO-20261201-0001', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 5 DAY), '08:00:00')),
( 3, 1, 'PURCHASE', 15,  0, 15, 'PURCHASE', 1, 'Pembelian PO-20261201-0001', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 5 DAY), '08:00:00')),
( 4, 1, 'PURCHASE', 10,  0, 10, 'PURCHASE', 1, 'Pembelian PO-20261201-0001', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 5 DAY), '08:00:00')),
(18, 1, 'PURCHASE', 30,  0, 30, 'PURCHASE', 1, 'Pembelian PO-20261201-0001', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 5 DAY), '08:00:00')),
(19, 1, 'PURCHASE', 25,  0, 25, 'PURCHASE', 1, 'Pembelian PO-20261201-0001', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 5 DAY), '08:00:00')),
(20, 1, 'PURCHASE', 24,  0, 24, 'PURCHASE', 1, 'Pembelian PO-20261201-0001', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 5 DAY), '08:00:00')),
-- Pembelian PO-2
( 5, 1, 'PURCHASE', 48,  0, 48, 'PURCHASE', 2, 'Pembelian PO-20261201-0002', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 4 DAY), '08:30:00')),
( 6, 1, 'PURCHASE', 36,  0, 36, 'PURCHASE', 2, 'Pembelian PO-20261201-0002', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 4 DAY), '08:30:00')),
( 7, 1, 'PURCHASE', 40,  0, 40, 'PURCHASE', 2, 'Pembelian PO-20261201-0002', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 4 DAY), '08:30:00')),
( 8, 1, 'PURCHASE', 24,  0, 24, 'PURCHASE', 2, 'Pembelian PO-20261201-0002', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 4 DAY), '08:30:00')),
( 9, 1, 'PURCHASE', 20,  0, 20, 'PURCHASE', 2, 'Pembelian PO-20261201-0002', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 4 DAY), '08:30:00')),
(10, 1, 'PURCHASE', 12,  0, 12, 'PURCHASE', 2, 'Pembelian PO-20261201-0002', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 4 DAY), '08:30:00')),
(11, 1, 'PURCHASE', 10,  0, 10, 'PURCHASE', 2, 'Pembelian PO-20261201-0002', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 4 DAY), '08:30:00')),
-- Pembelian PO-3
(12, 1, 'PURCHASE', 20,  0, 20, 'PURCHASE', 3, 'Pembelian PO-20261201-0003', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 3 DAY), '07:45:00')),
(13, 1, 'PURCHASE', 15,  0, 15, 'PURCHASE', 3, 'Pembelian PO-20261201-0003', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 3 DAY), '07:45:00')),
(14, 1, 'PURCHASE', 30,  0, 30, 'PURCHASE', 3, 'Pembelian PO-20261201-0003', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 3 DAY), '07:45:00')),
(15, 1, 'PURCHASE', 15,  0, 15, 'PURCHASE', 3, 'Pembelian PO-20261201-0003', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 3 DAY), '07:45:00')),
(16, 1, 'PURCHASE', 24,  0, 24, 'PURCHASE', 3, 'Pembelian PO-20261201-0003', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 3 DAY), '07:45:00')),
(17, 1, 'PURCHASE', 10,  0, 10, 'PURCHASE', 3, 'Pembelian PO-20261201-0003', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 3 DAY), '07:45:00')),
-- Pembelian PO-4
(21, 1, 'PURCHASE', 24,  0, 24, 'PURCHASE', 4, 'Pembelian PO-20261201-0004', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '08:15:00')),
(22, 1, 'PURCHASE', 30,  0, 30, 'PURCHASE', 4, 'Pembelian PO-20261201-0004', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '08:15:00')),
-- Penjualan Sale 1
( 1, 2, 'SALE', -3, 25, 22, 'SALE', 1, 'Penjualan TRX-DEMO-0001', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 3 DAY), '10:15:00')),
( 5, 2, 'SALE', -4, 48, 44, 'SALE', 1, 'Penjualan TRX-DEMO-0001', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 3 DAY), '10:15:00')),
( 7, 2, 'SALE', -2, 40, 38, 'SALE', 1, 'Penjualan TRX-DEMO-0001', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 3 DAY), '10:15:00')),
(12, 2, 'SALE', -2, 20, 18, 'SALE', 1, 'Penjualan TRX-DEMO-0001', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 3 DAY), '10:15:00')),
(21, 2, 'SALE', -2, 24, 22, 'SALE', 1, 'Penjualan TRX-DEMO-0001', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 3 DAY), '10:15:00')),
-- Penjualan Sale 2
( 2, 3, 'SALE', -2, 20, 18, 'SALE', 2, 'Penjualan TRX-DEMO-0002', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '11:30:00')),
( 6, 3, 'SALE', -3, 36, 33, 'SALE', 2, 'Penjualan TRX-DEMO-0002', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '11:30:00')),
( 8, 3, 'SALE', -2, 24, 22, 'SALE', 2, 'Penjualan TRX-DEMO-0002', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '11:30:00')),
(14, 3, 'SALE', -4, 30, 26, 'SALE', 2, 'Penjualan TRX-DEMO-0002', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '11:30:00')),
(18, 3, 'SALE', -2, 30, 28, 'SALE', 2, 'Penjualan TRX-DEMO-0002', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '11:30:00')),
-- Penjualan Sale 3
( 3, 2, 'SALE', -3, 15, 12, 'SALE', 3, 'Penjualan TRX-DEMO-0003', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '13:45:00')),
( 5, 2, 'SALE', -2, 44, 42, 'SALE', 3, 'Penjualan TRX-DEMO-0003', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '13:45:00')),
( 9, 2, 'SALE', -2, 20, 18, 'SALE', 3, 'Penjualan TRX-DEMO-0003', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '13:45:00')),
(11, 2, 'SALE', -5, 10,  5, 'SALE', 3, 'Penjualan TRX-DEMO-0003', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '13:45:00')),
(17, 2, 'SALE', -6, 10,  4, 'SALE', 3, 'Penjualan TRX-DEMO-0003', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '13:45:00')),
-- Penjualan Sale 4
( 1, 3, 'SALE', -2, 22, 20, 'SALE', 4, 'Penjualan TRX-DEMO-0004', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '09:20:00')),
( 4, 3, 'SALE', -4, 10,  6, 'SALE', 4, 'Penjualan TRX-DEMO-0004', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '09:20:00')),
( 7, 3, 'SALE', -5, 38, 33, 'SALE', 4, 'Penjualan TRX-DEMO-0004', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '09:20:00')),
(13, 3, 'SALE', -3, 15, 12, 'SALE', 4, 'Penjualan TRX-DEMO-0004', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '09:20:00')),
(19, 3, 'SALE', -3, 25, 22, 'SALE', 4, 'Penjualan TRX-DEMO-0004', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '09:20:00')),
-- Penjualan Sale 5
( 2, 2, 'SALE', -3, 18, 15, 'SALE', 5, 'Penjualan TRX-DEMO-0005', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '12:10:00')),
( 6, 2, 'SALE', -4, 33, 29, 'SALE', 5, 'Penjualan TRX-DEMO-0005', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '12:10:00')),
(10, 2, 'SALE', -4, 12,  8, 'SALE', 5, 'Penjualan TRX-DEMO-0005', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '12:10:00')),
(15, 2, 'SALE',-10, 15,  5, 'SALE', 5, 'Penjualan TRX-DEMO-0005', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '12:10:00')),
(20, 2, 'SALE', -3, 24, 21, 'SALE', 5, 'Penjualan TRX-DEMO-0005', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '12:10:00')),
-- Penjualan Sale 6 (Hari Ini)
( 1, 2, 'SALE', -4, 20, 16, 'SALE', 6, 'Penjualan TRX-DEMO-0006', TIMESTAMP(CURDATE(), '08:15:00')),
( 4, 2, 'SALE', -2,  6,  4, 'SALE', 6, 'Penjualan TRX-DEMO-0006', TIMESTAMP(CURDATE(), '08:15:00')),
( 5, 2, 'SALE', -5, 42, 37, 'SALE', 6, 'Penjualan TRX-DEMO-0006', TIMESTAMP(CURDATE(), '08:15:00')),
( 8, 2, 'SALE', -3, 22, 19, 'SALE', 6, 'Penjualan TRX-DEMO-0006', TIMESTAMP(CURDATE(), '08:15:00')),
(16, 2, 'SALE', -4, 24, 20, 'SALE', 6, 'Penjualan TRX-DEMO-0006', TIMESTAMP(CURDATE(), '08:15:00')),
-- Penjualan Sale 7 (Hari Ini)
( 2, 3, 'SALE', -2, 15, 13, 'SALE', 7, 'Penjualan TRX-DEMO-0007', TIMESTAMP(CURDATE(), '09:30:00')),
( 3, 3, 'SALE', -2, 12, 10, 'SALE', 7, 'Penjualan TRX-DEMO-0007', TIMESTAMP(CURDATE(), '09:30:00')),
( 7, 3, 'SALE', -4, 33, 29, 'SALE', 7, 'Penjualan TRX-DEMO-0007', TIMESTAMP(CURDATE(), '09:30:00')),
(14, 3, 'SALE', -4, 26, 22, 'SALE', 7, 'Penjualan TRX-DEMO-0007', TIMESTAMP(CURDATE(), '09:30:00')),
(18, 3, 'SALE', -3, 28, 25, 'SALE', 7, 'Penjualan TRX-DEMO-0007', TIMESTAMP(CURDATE(), '09:30:00')),
-- Penjualan Sale 8 (Hari Ini)
( 6, 2, 'SALE', -3, 29, 26, 'SALE', 8, 'Penjualan TRX-DEMO-0008', TIMESTAMP(CURDATE(), '10:15:00')),
(11, 2, 'SALE', -5,  5,  0, 'SALE', 8, 'Penjualan TRX-DEMO-0008', TIMESTAMP(CURDATE(), '10:15:00')),
(12, 2, 'SALE', -3, 18, 15, 'SALE', 8, 'Penjualan TRX-DEMO-0008', TIMESTAMP(CURDATE(), '10:15:00')),
(17, 2, 'SALE', -4,  4,  0, 'SALE', 8, 'Penjualan TRX-DEMO-0008', TIMESTAMP(CURDATE(), '10:15:00')),
(22, 2, 'SALE', -2, 30, 28, 'SALE', 8, 'Penjualan TRX-DEMO-0008', TIMESTAMP(CURDATE(), '10:15:00'));
