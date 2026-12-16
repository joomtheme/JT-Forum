CREATE TABLE IF NOT EXISTS "#__jtforum_topics" (
    "id" serial PRIMARY KEY,
    "catid" integer NOT NULL,
    "user_id" integer NOT NULL,
    "title" varchar(180) NOT NULL,
    "alias" varchar(191) NULL,
    "body" text NOT NULL,
    "support_details" text NULL,
    "body_format" smallint NOT NULL DEFAULT 0,
    "created" timestamp without time zone NOT NULL,
    "state" smallint NOT NULL DEFAULT 1,
    "locked" smallint NOT NULL DEFAULT 0,
    "pinned" smallint NOT NULL DEFAULT 0,
    "accepted_post_id" integer NOT NULL DEFAULT 0,
    "view_count" bigint NOT NULL DEFAULT 0
);
CREATE UNIQUE INDEX IF NOT EXISTS "#__jtforum_topic_alias" ON "#__jtforum_topics" ("catid", "alias");
CREATE INDEX IF NOT EXISTS "#__jtforum_topics_cat_state_id" ON "#__jtforum_topics" ("catid", "state", "id");

CREATE TABLE IF NOT EXISTS "#__jtforum_posts" (
    "id" serial PRIMARY KEY,
    "topic_id" integer NOT NULL REFERENCES "#__jtforum_topics" ("id") ON DELETE CASCADE,
    "user_id" integer NOT NULL,
    "body" text NOT NULL,
    "body_format" smallint NOT NULL DEFAULT 0,
    "created" timestamp without time zone NOT NULL,
    "state" smallint NOT NULL DEFAULT 1
);
CREATE INDEX IF NOT EXISTS "#__jtforum_posts_topic_state_id" ON "#__jtforum_posts" ("topic_id", "state", "id");

CREATE TABLE IF NOT EXISTS "#__jtforum_likes" (
    "topic_id" integer NOT NULL REFERENCES "#__jtforum_topics" ("id") ON DELETE CASCADE,
    "post_id" integer NOT NULL DEFAULT 0,
    "user_id" integer NOT NULL,
    PRIMARY KEY ("topic_id", "post_id", "user_id")
);
CREATE INDEX IF NOT EXISTS "#__jtforum_likes_user_id" ON "#__jtforum_likes" ("user_id");

CREATE TABLE IF NOT EXISTS "#__jtforum_subscriptions" (
    "user_id" integer NOT NULL,
    "target_type" varchar(8) NOT NULL,
    "target_id" integer NOT NULL,
    "notify" smallint NOT NULL DEFAULT 0,
    PRIMARY KEY ("user_id", "target_type", "target_id")
);

CREATE INDEX IF NOT EXISTS "#__jtforum_notify" ON "#__jtforum_subscriptions" ("target_type", "target_id", "notify", "user_id");

CREATE TABLE IF NOT EXISTS "#__jtforum_reports" (
    "topic_id" integer NOT NULL,
    "post_id" integer NOT NULL DEFAULT 0,
    "user_id" integer NOT NULL,
    "reason" varchar(16) NOT NULL,
    "created" timestamp without time zone NOT NULL,
    "state" smallint NOT NULL DEFAULT 0,
    PRIMARY KEY ("topic_id", "post_id", "user_id"),
    FOREIGN KEY ("topic_id") REFERENCES "#__jtforum_topics" ("id") ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS "#__jtforum_topic_tags" (
    "topic_id" integer NOT NULL,
    "tag_id" integer NOT NULL,
    PRIMARY KEY ("topic_id", "tag_id"),
    FOREIGN KEY ("topic_id") REFERENCES "#__jtforum_topics" ("id") ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS "#__jtforum_topic_tags_tag_id" ON "#__jtforum_topic_tags" ("tag_id");

CREATE TABLE IF NOT EXISTS "#__jtforum_attachments" (
    "id" serial NOT NULL,
    "topic_id" integer NOT NULL,
    "post_id" integer NOT NULL DEFAULT 0,
    "name" varchar(180) NOT NULL,
    "mime" varchar(64) NOT NULL,
    "size_bytes" integer NOT NULL,
    "digest" varchar(64) NOT NULL,
    "storage_key" varchar(64) NOT NULL DEFAULT '',
    "payload" text NOT NULL,
    "created" timestamp without time zone NOT NULL,
    PRIMARY KEY ("id"),
    FOREIGN KEY ("topic_id") REFERENCES "#__jtforum_topics" ("id") ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS "#__jtforum_attachments_message" ON "#__jtforum_attachments" ("topic_id", "post_id");
ALTER TABLE #__jtforum_topics ADD FOREIGN KEY (catid) REFERENCES #__categories (id) ON DELETE RESTRICT;

CREATE TABLE IF NOT EXISTS #__jtforum_audit (
    id serial PRIMARY KEY,
    topic_id integer NOT NULL,
    target_id integer NOT NULL,
    user_id integer NOT NULL,
    operation varchar(32) NOT NULL,
    created timestamp without time zone NOT NULL
);

CREATE TABLE IF NOT EXISTS #__jtforum_queue (
    id serial PRIMARY KEY,
    topic_id integer NOT NULL,
    post_id integer NOT NULL,
    user_id integer NOT NULL,
    attempts integer NOT NULL DEFAULT 0,
    next_try timestamp without time zone NOT NULL,
    UNIQUE (topic_id, post_id, user_id),
    FOREIGN KEY (topic_id) REFERENCES #__jtforum_topics (id) ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS "#__jtforum_due" ON #__jtforum_queue (next_try, id);

CREATE TABLE IF NOT EXISTS #__jtforum_cleanup (
    storage_key varchar(64) PRIMARY KEY
);

CREATE TABLE IF NOT EXISTS #__jtforum_limits (
    user_id integer PRIMARY KEY,
    window_start bigint NOT NULL,
    actions integer NOT NULL
);
INSERT INTO #__jtforum_limits (user_id, window_start, actions) VALUES (0, 0, 0);
INSERT INTO #__mail_templates (template_id, extension, language, subject, body, htmlbody, attachments, params)
SELECT 'com_jtforum.notification', 'com_jtforum', '', 'COM_JTFORUM_MAIL_SUBJECT', 'COM_JTFORUM_MAIL_BODY', '', '', '{"tags":[]}'
WHERE NOT EXISTS (SELECT 1 FROM #__mail_templates WHERE template_id = 'com_jtforum.notification' AND language = '');
INSERT INTO #__content_types (type_title, type_alias, "table", rules, field_mappings, router, content_history_options)
SELECT 'JT Forum', 'com_jtforum.forum', '{}', '', '{"common":{"core_content_item_id":"id","core_title":"title","core_state":"state"}}', '', ''
WHERE NOT EXISTS (SELECT 1 FROM #__content_types WHERE type_alias = 'com_jtforum.forum');
