ALTER TABLE #__jtforum_topics MODIFY catid int NOT NULL;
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
