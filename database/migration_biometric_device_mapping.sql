CREATE TABLE `employee_biometrics` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `device_id` int(11) NOT NULL,
  `biometrics_uid` varchar(30) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `employee_biometrics`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_employee_biometrics_device_uid` (`device_id`,`biometrics_uid`),
  ADD UNIQUE KEY `uniq_employee_biometrics_employee_device` (`employee_id`,`device_id`),
  ADD KEY `idx_employee_biometrics_employee` (`employee_id`),
  ADD KEY `idx_employee_biometrics_device` (`device_id`),
  ADD KEY `idx_employee_biometrics_active` (`is_active`);

ALTER TABLE `employee_biometrics`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `employee_biometrics`
  ADD CONSTRAINT `fk_employee_biometrics_device` FOREIGN KEY (`device_id`) REFERENCES `biometrics_devices` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_employee_biometrics_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE;

ALTER TABLE `attendance_logs`
  ADD COLUMN `device_id` int(11) DEFAULT NULL AFTER `device_ip`,
  ADD COLUMN `employee_id` int(11) DEFAULT NULL AFTER `device_id`;

ALTER TABLE `attendance_logs`
  DROP INDEX `uniq_log`,
  ADD UNIQUE KEY `uniq_log` (`device_ip`,`biometrics_uid`,`log_time`),
  ADD KEY `idx_attendance_logs_device` (`device_id`),
  ADD KEY `idx_attendance_logs_employee_time` (`employee_id`,`log_time`);

ALTER TABLE `attendance_logs`
  ADD CONSTRAINT `fk_attendance_logs_device` FOREIGN KEY (`device_id`) REFERENCES `biometrics_devices` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_attendance_logs_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL;

INSERT IGNORE INTO `employee_biometrics` (
  `employee_id`,
  `device_id`,
  `biometrics_uid`,
  `is_active`,
  `created_at`,
  `updated_at`
)
SELECT
  e.`id`,
  bd.`id`,
  e.`biometrics_uid`,
  1,
  NOW(),
  NOW()
FROM `employees` e
JOIN `agencies` a ON a.`id` = e.`agency_id`
JOIN `biometrics_devices` bd ON bd.`building_id` = a.`building_id`
WHERE e.`status` = 'active'
  AND e.`biometrics_uid` IS NOT NULL
  AND e.`biometrics_uid` <> ''
  AND bd.`is_active` = 1;

UPDATE `attendance_logs` al
LEFT JOIN `biometrics_devices` bd
  ON bd.`ip_address` = al.`device_ip`
LEFT JOIN `employee_biometrics` eb
  ON eb.`device_id` = bd.`id`
 AND eb.`biometrics_uid` = al.`biometrics_uid`
 AND eb.`is_active` = 1
SET
  al.`device_id` = COALESCE(al.`device_id`, bd.`id`),
  al.`employee_id` = COALESCE(al.`employee_id`, eb.`employee_id`)
WHERE al.`device_id` IS NULL
   OR al.`employee_id` IS NULL;
