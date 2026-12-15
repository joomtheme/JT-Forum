CREATE TABLE IF NOT EXISTS "#__jtforum_subscriptions" (
    "user_id" integer NOT NULL,
    "target_type" varchar(8) NOT NULL,
    "target_id" integer NOT NULL,
    PRIMARY KEY ("user_id", "target_type", "target_id")
);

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
