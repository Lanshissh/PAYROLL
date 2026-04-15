SET @has_deactivated_at := (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'users'
    AND COLUMN_NAME = 'deactivated_at'
);
SET @sql := IF(
  @has_deactivated_at = 0,
  'ALTER TABLE `users` ADD COLUMN `deactivated_at` datetime DEFAULT NULL AFTER `is_active`',
  'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_cleanup_index := (
  SELECT COUNT(*)
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'users'
    AND INDEX_NAME = 'idx_users_inactive_cleanup'
);
SET @sql := IF(
  @has_cleanup_index = 0,
  'ALTER TABLE `users` ADD KEY `idx_users_inactive_cleanup` (`is_active`, `deactivated_at`)',
  'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

UPDATE `users`
SET `deactivated_at` = NOW()
WHERE `is_active` = 0
  AND `deactivated_at` IS NULL;

ALTER TABLE `manpower_schedule_proposals`
  MODIFY `requested_by` int(11) DEFAULT NULL;

ALTER TABLE `manpower_posting_requests`
  MODIFY `submitted_by` int(11) DEFAULT NULL;

ALTER TABLE `payroll_runs`
  MODIFY `created_by` int(11) DEFAULT NULL;

SET @has_fk_msp_requested_by := (
  SELECT COUNT(*)
  FROM information_schema.REFERENTIAL_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE()
    AND CONSTRAINT_NAME = 'fk_msp_requested_by'
);
SET @sql := IF(
  @has_fk_msp_requested_by = 1,
  'ALTER TABLE `manpower_schedule_proposals` DROP FOREIGN KEY `fk_msp_requested_by`',
  'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

ALTER TABLE `manpower_schedule_proposals`
  ADD CONSTRAINT `fk_msp_requested_by`
    FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

SET @has_fk_mpr_submitted_by := (
  SELECT COUNT(*)
  FROM information_schema.REFERENTIAL_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE()
    AND CONSTRAINT_NAME = 'fk_mpr_submitted_by'
);
SET @sql := IF(
  @has_fk_mpr_submitted_by = 1,
  'ALTER TABLE `manpower_posting_requests` DROP FOREIGN KEY `fk_mpr_submitted_by`',
  'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_fk_mpr_submitted_by := (
  SELECT COUNT(*)
  FROM information_schema.REFERENTIAL_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE()
    AND CONSTRAINT_NAME = 'fk_mpr_submitted_by'
);
SET @sql := IF(
  @has_fk_mpr_submitted_by = 0,
  'ALTER TABLE `manpower_posting_requests` ADD CONSTRAINT `fk_mpr_submitted_by` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL',
  'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_fk_pr_user := (
  SELECT COUNT(*)
  FROM information_schema.REFERENTIAL_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE()
    AND CONSTRAINT_NAME = 'fk_pr_user'
);
SET @sql := IF(
  @has_fk_pr_user = 1,
  'ALTER TABLE `payroll_runs` DROP FOREIGN KEY `fk_pr_user`',
  'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

ALTER TABLE `payroll_runs`
  ADD CONSTRAINT `fk_pr_user`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
