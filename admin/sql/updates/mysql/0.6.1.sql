CREATE TABLE IF NOT EXISTS `#__jtforum_subscriptions` (
    `user_id` int unsigned NOT NULL,
    `target_type` varchar(8) NOT NULL,
    `target_id` int unsigned NOT NULL,
    PRIMARY KEY (`user_id`, `target_type`, `target_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__jtforum_reports` (
    `topic_id` int unsigned NOT NULL,
    `post_id` int unsigned NOT NULL DEFAULT 0,
    `user_id` int unsigned NOT NULL,
    `reason` varchar(16) NOT NULL,
    `created` datetime NOT NULL,
    `state` tinyint NOT NULL DEFAULT 0,
    PRIMARY KEY (`topic_id`, `post_id`, `user_id`),
    FOREIGN KEY (`topic_id`) REFERENCES `#__jtforum_topics` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
