CREATE TABLE IF NOT EXISTS `#__jtforum_topics` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `catid` int NOT NULL,
    `user_id` int unsigned NOT NULL,
    `title` varchar(180) NOT NULL,
    `alias` varchar(191) NULL,
    `body` text NOT NULL,
    `support_details` text NULL,
    `body_format` tinyint NOT NULL DEFAULT 0,
    `created` datetime NOT NULL,
    `state` tinyint NOT NULL DEFAULT 1,
    `locked` tinyint NOT NULL DEFAULT 0,
    `pinned` tinyint NOT NULL DEFAULT 0,
    `accepted_post_id` int unsigned NOT NULL DEFAULT 0,
    `view_count` bigint NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    UNIQUE KEY `#__jtforum_topic_alias` (`catid`, `alias`),
    KEY `idx_category_state_id` (`catid`, `state`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__jtforum_posts` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `topic_id` int unsigned NOT NULL,
    `user_id` int unsigned NOT NULL,
    `body` text NOT NULL,
    `body_format` tinyint NOT NULL DEFAULT 0,
    `created` datetime NOT NULL,
    `state` tinyint NOT NULL DEFAULT 1,
    PRIMARY KEY (`id`),
    KEY `idx_topic_state_id` (`topic_id`, `state`, `id`),
    FOREIGN KEY (`topic_id`) REFERENCES `#__jtforum_topics` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__jtforum_likes` (
    `topic_id` int unsigned NOT NULL,
    `post_id` int unsigned NOT NULL DEFAULT 0,
    `user_id` int unsigned NOT NULL,
    PRIMARY KEY (`topic_id`, `post_id`, `user_id`),
    KEY `idx_user_id` (`user_id`),
    FOREIGN KEY (`topic_id`) REFERENCES `#__jtforum_topics` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__jtforum_subscriptions` (
    `user_id` int unsigned NOT NULL,
    `target_type` varchar(8) NOT NULL,
    `target_id` int unsigned NOT NULL,
    `notify` tinyint NOT NULL DEFAULT 0,
    PRIMARY KEY (`user_id`, `target_type`, `target_id`),
    KEY `idx_jtforum_notify` (`target_type`, `target_id`, `notify`, `user_id`)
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

CREATE TABLE IF NOT EXISTS `#__jtforum_topic_tags` (
    `topic_id` int unsigned NOT NULL,
    `tag_id` int unsigned NOT NULL,
    PRIMARY KEY (`topic_id`, `tag_id`),
    KEY `idx_tag_id` (`tag_id`),
    FOREIGN KEY (`topic_id`) REFERENCES `#__jtforum_topics` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__jtforum_attachments` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `topic_id` int unsigned NOT NULL,
    `post_id` int unsigned NOT NULL DEFAULT 0,
    `name` varchar(180) NOT NULL,
    `mime` varchar(64) NOT NULL,
    `size_bytes` int unsigned NOT NULL,
    `digest` varchar(64) NOT NULL,
    `storage_key` varchar(64) NOT NULL DEFAULT '',
    `payload` mediumtext NOT NULL,
    `created` datetime NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_message` (`topic_id`, `post_id`),
    FOREIGN KEY (`topic_id`) REFERENCES `#__jtforum_topics` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
ALTER TABLE #__jtforum_topics ADD FOREIGN KEY (catid) REFERENCES #__categories (id) ON DELETE RESTRICT;

CREATE TABLE IF NOT EXISTS #__jtforum_audit (
    id int unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY,
    topic_id int unsigned NOT NULL,
    target_id int unsigned NOT NULL,
    user_id int unsigned NOT NULL,
    operation varchar(32) NOT NULL,
    created datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS #__jtforum_queue (
    id int unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY,
    topic_id int unsigned NOT NULL,
    post_id int unsigned NOT NULL,
    user_id int unsigned NOT NULL,
    attempts integer NOT NULL DEFAULT 0,
    next_try datetime NOT NULL,
    UNIQUE (topic_id, post_id, user_id),
    FOREIGN KEY (topic_id) REFERENCES #__jtforum_topics (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX idx_jtforum_due ON #__jtforum_queue (next_try, id);

CREATE TABLE IF NOT EXISTS #__jtforum_cleanup (
    storage_key varchar(64) PRIMARY KEY
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS #__jtforum_limits (
    user_id int unsigned PRIMARY KEY,
    window_start bigint NOT NULL,
    actions integer NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO #__jtforum_limits (user_id, window_start, actions) VALUES (0, 0, 0);
INSERT INTO #__mail_templates (template_id, extension, language, subject, body, htmlbody, attachments, params)
SELECT 'com_jtforum.notification', 'com_jtforum', '', 'COM_JTFORUM_MAIL_SUBJECT', 'COM_JTFORUM_MAIL_BODY', '', '', '{"tags":[]}'
WHERE NOT EXISTS (SELECT 1 FROM #__mail_templates WHERE template_id = 'com_jtforum.notification' AND language = '');
INSERT INTO #__content_types (type_title, type_alias, `table`, rules, field_mappings, router, content_history_options)
SELECT 'JT Forum', 'com_jtforum.forum', '{}', '', '{"common":{"core_content_item_id":"id","core_title":"title","core_state":"state"}}', '', ''
WHERE NOT EXISTS (SELECT 1 FROM #__content_types WHERE type_alias = 'com_jtforum.forum');
