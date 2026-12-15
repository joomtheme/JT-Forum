CREATE TABLE IF NOT EXISTS `#__jtforum_topic_tags` (
    `topic_id` int unsigned NOT NULL,
    `tag_id` int unsigned NOT NULL,
    PRIMARY KEY (`topic_id`, `tag_id`),
    KEY `idx_tag_id` (`tag_id`),
    FOREIGN KEY (`topic_id`) REFERENCES `#__jtforum_topics` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
ALTER TABLE `#__jtforum_subscriptions` ADD COLUMN `notify` tinyint NOT NULL DEFAULT 0;
