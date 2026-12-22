-- ============================================================================
-- KantinFlow - Database Views
-- ============================================================================

USE `kantinflow_db`;

-- ----------------------------------------------------------------------------
-- 1. View Stok Produk Lengkap (v_product_stock)
-- ----------------------------------------------------------------------------
CREATE OR REPLACE VIEW `v_product_stock` AS
SELECT
  p.id,
  p.product_code,
  p.product_name,
  p.category_id,
  c.category_name,
  p.purchase_price,
  p.selling_price,
  p.stock,
  p.minimum_stock,
  p.unit,
  p.status,
  CASE
    WHEN p.stock <= 0 THEN 'HABIS'
    WHEN p.stock <= p.minimum_stock THEN 'MENIPIS'
    ELSE 'AMAN'
  END AS stock_status,
  (p.stock * p.purchase_price) AS stock_asset_value,
  (p.stock * p.selling_price) AS potential_sales_value,
  p.updated_at
FROM products p
INNER JOIN categories c ON c.id = p.category_id;

-- ----------------------------------------------------------------------------
-- 2. View Produk Stok Menipis & Habis (v_low_stock_products)
-- ----------------------------------------------------------------------------
CREATE OR REPLACE VIEW `v_low_stock_products` AS
SELECT
  id,
  product_code,
  product_name,
  category_id,
  category_name,
  purchase_price,
  selling_price,
  stock,
  minimum_stock,
  unit,
  status,
  stock_status,
  updated_at
FROM v_product_stock
WHERE status = 'active'
  AND stock <= minimum_stock
ORDER BY stock ASC, product_name ASC;

-- ----------------------------------------------------------------------------
-- 3. View Laporan Penjualan (v_sales_report)
-- ----------------------------------------------------------------------------
CREATE OR REPLACE VIEW `v_sales_report` AS
SELECT
  s.id AS sale_id,
  s.sale_code,
  s.sale_date,
  DATE(s.sale_date) AS sale_day,
  s.user_id,
  u.name AS cashier_name,
  u.username AS cashier_username,
  COUNT(sd.id) AS total_items,
  COALESCE(SUM(sd.quantity), 0) AS total_qty,
  s.total_amount,
  s.paid_amount,
  s.change_amount,
  s.created_at
FROM sales s
INNER JOIN users u ON u.id = s.user_id
LEFT JOIN sale_details sd ON sd.sale_id = s.id
GROUP BY
  s.id, s.sale_code, s.sale_date, DATE(s.sale_date),
  s.user_id, u.name, u.username,
  s.total_amount, s.paid_amount, s.change_amount, s.created_at;
