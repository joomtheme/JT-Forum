CREATE TABLE IF NOT EXISTS "#__jtforum_topics" (
    "id" serial PRIMARY KEY,
    "catid" integer NOT NULL,
    "user_id" integer NOT NULL,
    "title" varchar(180) NOT NULL,
    "body" text NOT NULL,
    "created" timestamp without time zone NOT NULL,
    "state" smallint NOT NULL DEFAULT 1,
    "locked" smallint NOT NULL DEFAULT 0
);
CREATE INDEX "#__jtforum_topics_cat_state_id" ON "#__jtforum_topics" ("catid", "state", "id");

CREATE TABLE IF NOT EXISTS "#__jtforum_posts" (
    "id" serial PRIMARY KEY,
    "topic_id" integer NOT NULL REFERENCES "#__jtforum_topics" ("id") ON DELETE CASCADE,
    "user_id" integer NOT NULL,
    "body" text NOT NULL,
    "created" timestamp without time zone NOT NULL,
    "state" smallint NOT NULL DEFAULT 1
);
CREATE INDEX "#__jtforum_posts_topic_state_id" ON "#__jtforum_posts" ("topic_id", "state", "id");
