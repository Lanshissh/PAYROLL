UPDATE `attendance_approvals`
SET
  `status` = CASE
    WHEN `status` = 'operator_approved' THEN 'bu_head_approved'
    ELSE `status`
  END
WHERE `status` IN ('operator_approved', 'draft', 'agency_submitted');

ALTER TABLE `attendance_approvals`
  DROP FOREIGN KEY `fk_aa_operator_by`;

ALTER TABLE `attendance_approvals`
  MODIFY `status` enum('draft','agency_submitted','bu_head_approved') NOT NULL DEFAULT 'draft',
  CHANGE `operator_approved_by` `bu_head_approved_by` int(11) DEFAULT NULL,
  CHANGE `operator_approved_at` `bu_head_approved_at` datetime DEFAULT NULL;

ALTER TABLE `attendance_approvals`
  DROP INDEX `fk_aa_operator_by`,
  ADD INDEX `fk_aa_bu_head_by` (`bu_head_approved_by`);

ALTER TABLE `attendance_approvals`
  ADD CONSTRAINT `fk_aa_bu_head_by`
    FOREIGN KEY (`bu_head_approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
