# `#__ra_profiles` and `#__ra_profiles_audit` are owned by com_ra_tools.
# 13/07/26 CB organisation/email_header -> varchar(255)
# 02/12/26 CB move ra_organisation to com_ra_tools
# ------------------------------------------------------------------------------
# Shared import report table used by RA Members and RA MailMan.
CREATE TABLE IF NOT EXISTS `#__ra_import_reports` (
  `id` integer UNSIGNED NOT NULL AUTO_INCREMENT,
  `date_phase1` datetime NOT NULL,
  `date_completed` datetime DEFAULT NULL,
  `method_id` integer NOT NULL DEFAULT 3,
  `list_id` integer NOT NULL DEFAULT 0,
  `user_id` integer NOT NULL DEFAULT 0,
  `num_records` integer NOT NULL DEFAULT 0,
  `num_errors` integer NOT NULL DEFAULT 0,
  `num_users` integer NOT NULL DEFAULT 0,
  `num_subs` integer NOT NULL DEFAULT 0,
  `num_lapsed` integer  NOT NULL DEFAULT 0,
  `ip_address` varchar(255) DEFAULT '',
  `error_report` mediumtext DEFAULT NULL,
  `new_users` mediumtext DEFAULT NULL,
  `new_subs` mediumtext DEFAULT NULL,
  `lapsed_members` mediumtext DEFAULT NULL,
  `input_file` varchar(255) NOT NULL,
  `created` datetime NOT NULL DEFAULT current_timestamp(),
  `created_by` integer DEFAULT 0,
  `modified` datetime DEFAULT NULL,
  `modified_by` integer DEFAULT 0,
  `checked_out_time` datetime DEFAULT NULL,
  `checked_out` integer DEFAULT NULL,
  `state` tinyint DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
# ------------------------------------------------------------------------------
DROP TABLE IF EXISTS `#__ra_roles`;
CREATE TABLE  `#__ra_roles` (
  `id` integer UNSIGNED NOT NULL AUTO_INCREMENT,
  `role` varchar(100) DEFAULT '',
  `allow_multiple` tinyint DEFAULT 0,
  `state` tinyint DEFAULT 1,
  `seq` integer NOT NULL DEFAULT 1,
  `created` datetime NOT NULL DEFAULT current_timestamp(),
  `created_by` integer DEFAULT 1,
  `modified` datetime DEFAULT NULL,
  `modified_by` integer DEFAULT 0,
PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO `#__ra_roles` ( `role`, `seq`) VALUES ( 'Walk leader', 1);
INSERT INTO `#__ra_roles` ( `role`, `seq`) VALUES ( 'Wellbeing Walk leader', 2);
INSERT INTO `#__ra_roles` ( `role`, `seq`) VALUES ( 'Chair', 3);
INSERT INTO `#__ra_roles` ( `role`, `seq`) VALUES ( 'Membership Secretary', 4);
INSERT INTO `#__ra_roles` ( `role`, `seq`) VALUES ( 'Treasurer', 5);
INSERT INTO `#__ra_roles` ( `role`, `seq`) VALUES ( 'Webmaster', 6);
INSERT INTO `#__ra_roles` ( `role`, `seq`) VALUES ( 'Secretary', 7);
INSERT INTO `#__ra_roles` ( `role`, `seq`) VALUES ( 'Other', 8);
UPDATE `#__ra_roles` SET `allow_multiple` = 1 WHERE `role` IN ('Walk leader', 'Wellbeing Walk leader', 'Other');
# ------------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `#__ra_member_roles` (
  `id` integer UNSIGNED NOT NULL AUTO_INCREMENT,
  `member_id` integer NOT NULL DEFAULT 0,
  `role_id` integer NOT NULL DEFAULT 0,
  `organisation_code` varchar(4) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `role_start_date` date DEFAULT NULL,
  `display_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `walk_leader_status` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `wellbeing_walks_role` tinyint DEFAULT NULL,
  `source`  VARCHAR(50)  DEFAULT "M",
  `state` tinyint DEFAULT 1,
  `created` datetime NOT NULL DEFAULT current_timestamp(),
  `created_by` integer DEFAULT 0,
  `modified` datetime DEFAULT NULL,
  `modified_by` integer DEFAULT 0,
PRIMARY KEY (`id`),
KEY `idx_ra_roles_member_team` (`member_id`, `organisation_code`),
KEY `idx_ra_member_roles_role` (`role_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
# ------------------------------------------------------------------------------
