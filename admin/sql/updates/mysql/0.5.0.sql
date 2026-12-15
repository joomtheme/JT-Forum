ALTER TABLE `#__jtforum_topics` ADD COLUMN `pinned` tinyint NOT NULL DEFAULT 0;
ALTER TABLE `#__jtforum_topics` ADD COLUMN `accepted_post_id` int unsigned NOT NULL DEFAULT 0;
