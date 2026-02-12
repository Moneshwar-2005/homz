-- Create estimate_activity_log table
CREATE TABLE IF NOT EXISTS `estimate_activity_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `estimate_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action_type` varchar(50) NOT NULL COMMENT 'created, updated, status_changed, sent_to_qc, qc_approved, qc_rejected, downloaded, etc.',
  `action_description` text DEFAULT NULL,
  `old_value` text DEFAULT NULL COMMENT 'JSON of old values for updates',
  `new_value` text DEFAULT NULL COMMENT 'JSON of new values for updates',
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_estimate_id` (`estimate_id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_action_type` (`action_type`),
  KEY `idx_created_at` (`created_at`),
  CONSTRAINT `fk_estimate_log_estimate` FOREIGN KEY (`estimate_id`) REFERENCES `customer_estimates` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_estimate_log_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add indexes for better performance
CREATE INDEX `idx_estimate_user` ON `estimate_activity_log` (`estimate_id`, `user_id`);
CREATE INDEX `idx_estimate_action` ON `estimate_activity_log` (`estimate_id`, `action_type`);
