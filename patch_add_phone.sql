-- ============================================================
-- Cafeteria patch: add phone column to users
-- Run this ONCE on an existing `cafeteria` database.
-- Fresh imports of cafeteria.sql / cafeteria (final).sql already include it.
-- ============================================================
USE `cafeteria`;

SET @col_exists = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'users'
      AND COLUMN_NAME = 'phone'
);

SET @sql = IF(@col_exists = 0,
    'ALTER TABLE `users` ADD COLUMN `phone` varchar(20) DEFAULT NULL AFTER `department`',
    'SELECT ''phone column already exists, nothing to do'' AS message'
);

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
