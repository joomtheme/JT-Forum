CREATE TABLE IF NOT EXISTS `#__jtforum_likes` (
    `topic_id` int unsigned NOT NULL,
    `post_id` int unsigned NOT NULL DEFAULT 0,
    `user_id` int unsigned NOT NULL,
    PRIMARY KEY (`topic_id`, `post_id`, `user_id`),
    KEY `idx_user_id` (`user_id`),
    FOREIGN KEY (`topic_id`) REFERENCES `#__jtforum_topics` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
