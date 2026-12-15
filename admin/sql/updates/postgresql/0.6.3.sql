CREATE TABLE IF NOT EXISTS "#__jtforum_topic_tags" (
    "topic_id" integer NOT NULL,
    "tag_id" integer NOT NULL,
    PRIMARY KEY ("topic_id", "tag_id"),
    FOREIGN KEY ("topic_id") REFERENCES "#__jtforum_topics" ("id") ON DELETE CASCADE
);
CREATE INDEX "#__jtforum_topic_tags_tag_id" ON "#__jtforum_topic_tags" ("tag_id");
ALTER TABLE "#__jtforum_subscriptions" ADD COLUMN "notify" smallint NOT NULL DEFAULT 0;
