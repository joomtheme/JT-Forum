CREATE TABLE IF NOT EXISTS `#__jtforum_attachments` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `topic_id` int unsigned NOT NULL,
    `post_id` int unsigned NOT NULL DEFAULT 0,
    `name` varchar(180) NOT NULL,
    `mime` varchar(64) NOT NULL,
    `size_bytes` int unsigned NOT NULL,
    `digest` varchar(64) NOT NULL,
    `payload` mediumtext NOT NULL,
    `created` datetime NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_message` (`topic_id`, `post_id`),
    FOREIGN KEY (`topic_id`) REFERENCES `#__jtforum_topics` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
