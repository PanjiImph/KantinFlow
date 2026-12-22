-- ============================================================================
-- KantinFlow - Stored Procedures
-- ============================================================================

USE `kantinflow_db`;

DROP PROCEDURE IF EXISTS `sp_sales_summary`;
DROP PROCEDURE IF EXISTS `sp_product_sales_report`;
DROP PROCEDURE IF EXISTS `sp_daily_sales_chart`;

DELIMITER $$

-- 1. Ringkasan penjualan berdasarkan rentang tanggal
CREATE PROCEDURE `sp_sales_summary`(
  IN p_start_date DATE,
  IN p_end_date DATE
)
BEGIN
  SELECT
    COUNT(DISTINCT s.id) AS total_transactions,
    COALESCE(SUM(s.total_amount), 0.00) AS total_revenue,
    COALESCE((
      SELECT SUM(sd.quantity)
      FROM sale_details sd
      INNER JOIN sales s2 ON s2.id = sd.sale_id
      WHERE DATE(s2.sale_date) BETWEEN p_start_date AND p_end_date
    ), 0) AS total_items_sold,
    COALESCE(AVG(s.total_amount), 0.00) AS average_transaction
  FROM sales s
  WHERE DATE(s.sale_date) BETWEEN p_start_date AND p_end_date;
END$$

-- 2. Laporan produk terlaris berdasarkan rentang tanggal dan filter kategori opsional
CREATE PROCEDURE `sp_product_sales_report`(
  IN p_start_date DATE,
  IN p_end_date DATE,
  IN p_category_id INT
)
BEGIN
  SELECT
    p.id AS product_id,
    p.product_code,
    p.product_name,
    c.category_name,
    p.unit,
    p.stock AS current_stock,
    SUM(sd.quantity) AS total_qty,
    SUM(sd.subtotal) AS total_revenue,
    SUM(sd.quantity * p.purchase_price) AS estimated_cost,
    SUM(sd.subtotal - (sd.quantity * p.purchase_price)) AS estimated_profit
  FROM sale_details sd
  INNER JOIN sales s ON s.id = sd.sale_id
  INNER JOIN products p ON p.id = sd.product_id
  INNER JOIN categories c ON c.id = p.category_id
  WHERE DATE(s.sale_date) BETWEEN p_start_date AND p_end_date
    AND (p_category_id IS NULL OR p_category_id = 0 OR p.category_id = p_category_id)
  GROUP BY p.id, p.product_code, p.product_name, c.category_name, p.unit, p.stock
  ORDER BY total_qty DESC, total_revenue DESC;
END$$

-- 3. Data grafik penjualan harian N hari terakhir
CREATE PROCEDURE `sp_daily_sales_chart`(
  IN p_days INT
)
BEGIN
  SELECT
    DATE(s.sale_date) AS sale_day,
    COUNT(s.id) AS total_transactions,
    COALESCE(SUM(s.total_amount), 0.00) AS total_revenue
  FROM sales s
  WHERE DATE(s.sale_date) >= DATE_SUB(CURDATE(), INTERVAL (p_days - 1) DAY)
    AND DATE(s.sale_date) <= CURDATE()
  GROUP BY DATE(s.sale_date)
  ORDER BY sale_day ASC;
END$$

DELIMITER ;
