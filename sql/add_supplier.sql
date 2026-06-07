-- Optional manual migration (auto-applied on first page load via includes/db.php)
ALTER TABLE `products` ADD COLUMN `supplier` VARCHAR(100) DEFAULT NULL AFTER `category_id`;
