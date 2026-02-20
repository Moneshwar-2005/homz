-- Create product_activity_log table
CREATE TABLE IF NOT EXISTS `product_activity_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) DEFAULT NULL,
  `group_no` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action_type` varchar(50) NOT NULL COMMENT 'created, updated, deleted, status_changed, group_duplicated, group_closed, group_added, group_deleted',
  `action_description` text DEFAULT NULL,
  `old_value` text DEFAULT NULL COMMENT 'JSON of old values for updates',
  `new_value` text DEFAULT NULL COMMENT 'JSON of new values for updates',
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_product_id` (`product_id`),
  KEY `idx_group_no` (`group_no`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_action_type` (`action_type`),
  KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
