CREATE TABLE IF NOT EXISTS "#__jtforum_attachments" (
    "id" serial NOT NULL,
    "topic_id" integer NOT NULL,
    "post_id" integer NOT NULL DEFAULT 0,
    "name" varchar(180) NOT NULL,
    "mime" varchar(64) NOT NULL,
    "size_bytes" integer NOT NULL,
    "digest" varchar(64) NOT NULL,
    "payload" text NOT NULL,
    "created" timestamp without time zone NOT NULL,
    PRIMARY KEY ("id"),
    FOREIGN KEY ("topic_id") REFERENCES "#__jtforum_topics" ("id") ON DELETE CASCADE
);
CREATE INDEX "#__jtforum_attachments_message" ON "#__jtforum_attachments" ("topic_id", "post_id");
