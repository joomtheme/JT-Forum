CREATE TABLE IF NOT EXISTS "#__jtforum_likes" (
    "topic_id" integer NOT NULL REFERENCES "#__jtforum_topics" ("id") ON DELETE CASCADE,
    "post_id" integer NOT NULL DEFAULT 0,
    "user_id" integer NOT NULL,
    PRIMARY KEY ("topic_id", "post_id", "user_id")
);
CREATE INDEX "#__jtforum_likes_user_id" ON "#__jtforum_likes" ("user_id");
