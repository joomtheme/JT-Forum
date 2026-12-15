CREATE TABLE IF NOT EXISTS `#__jtforum_topics` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `catid` int unsigned NOT NULL,
    `user_id` int unsigned NOT NULL,
    `title` varchar(180) NOT NULL,
    `body` text NOT NULL,
    `created` datetime NOT NULL,
    `state` tinyint NOT NULL DEFAULT 1,
    `locked` tinyint NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `idx_category_state_id` (`catid`, `state`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__jtforum_posts` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `topic_id` int unsigned NOT NULL,
    `user_id` int unsigned NOT NULL,
    `body` text NOT NULL,
    `created` datetime NOT NULL,
    `state` tinyint NOT NULL DEFAULT 1,
    PRIMARY KEY (`id`),
    KEY `idx_topic_state_id` (`topic_id`, `state`, `id`),
    FOREIGN KEY (`topic_id`) REFERENCES `#__jtforum_topics` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
