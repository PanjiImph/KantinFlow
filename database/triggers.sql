-- ============================================================================
-- KantinFlow - Database Triggers
-- CATATAN PENTING:
-- Mekanisme penambahan/pengurangan stok produk dilakukan secara eksklusif oleh
-- backend PHP di dalam database transaction (COMMIT/ROLLBACK + FOR UPDATE).
-- Trigger di bawah ini TIDAK mengubah stok untuk menghindari perubahan ganda,
-- melainkan berfungsi sebagai validasi integritas data & pencatatan audit.
-- ============================================================================

USE `kantinflow_db`;

DROP TRIGGER IF EXISTS `trg_products_before_update_validate`;
DROP TRIGGER IF EXISTS `trg_products_after_update_audit`;
DROP TRIGGER IF EXISTS `trg_sale_details_before_insert_validate`;
DROP TRIGGER IF EXISTS `trg_purchase_details_before_insert_validate`;

DELIMITER $$

-- 1. Validasi data produk sebelum update (stok & harga tidak boleh negatif)
CREATE TRIGGER `trg_products_before_update_validate`
BEFORE UPDATE ON `products`
FOR EACH ROW
BEGIN
  IF NEW.stock < 0 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Validasi gagal: stok produk tidak boleh bernilai negatif.';
  END IF;

  IF NEW.purchase_price < 0 OR NEW.selling_price < 0 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Validasi gagal: harga beli dan harga jual tidak boleh negatif.';
  END IF;

  IF NEW.minimum_stock < 0 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Validasi gagal: batas stok minimum tidak boleh negatif.';
  END IF;
END$$

-- 2. Audit log otomatis ketika harga atau status produk berubah
CREATE TRIGGER `trg_products_after_update_audit`
AFTER UPDATE ON `products`
FOR EACH ROW
BEGIN
  IF OLD.purchase_price <> NEW.purchase_price OR OLD.selling_price <> NEW.selling_price THEN
    INSERT INTO `audit_logs` (`table_name`, `record_id`, `action_type`, `old_value`, `new_value`, `description`)
    VALUES (
      'products',
      NEW.id,
      'PRICE_CHANGE',
      CONCAT('beli=', OLD.purchase_price, ';jual=', OLD.selling_price),
      CONCAT('beli=', NEW.purchase_price, ';jual=', NEW.selling_price),
      CONCAT('Perubahan harga produk ', NEW.product_code, ' (', NEW.product_name, ')')
    );
  END IF;

  IF OLD.status <> NEW.status THEN
    INSERT INTO `audit_logs` (`table_name`, `record_id`, `action_type`, `old_value`, `new_value`, `description`)
    VALUES (
      'products',
      NEW.id,
      'STATUS_CHANGE',
      OLD.status,
      NEW.status,
      CONCAT('Perubahan status produk ', NEW.product_code, ' menjadi ', NEW.status)
    );
  END IF;
END$$

-- 3. Validasi detail penjualan sebelum insert
CREATE TRIGGER `trg_sale_details_before_insert_validate`
BEFORE INSERT ON `sale_details`
FOR EACH ROW
BEGIN
  IF NEW.quantity <= 0 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Validasi gagal: kuantitas penjualan harus lebih dari 0.';
  END IF;

  IF NEW.unit_price < 0 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Validasi gagal: harga satuan penjualan tidak valid.';
  END IF;

  SET NEW.subtotal = NEW.quantity * NEW.unit_price;
END$$

-- 4. Validasi detail pembelian sebelum insert
CREATE TRIGGER `trg_purchase_details_before_insert_validate`
BEFORE INSERT ON `purchase_details`
FOR EACH ROW
BEGIN
  IF NEW.quantity <= 0 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Validasi gagal: kuantitas pembelian harus lebih dari 0.';
  END IF;

  IF NEW.purchase_price < 0 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Validasi gagal: harga beli tidak boleh negatif.';
  END IF;

  SET NEW.subtotal = NEW.quantity * NEW.purchase_price;
END$$

DELIMITER ;
