ALTER TABLE "#__jtforum_topics" ADD COLUMN "pinned" smallint NOT NULL DEFAULT 0;
ALTER TABLE "#__jtforum_topics" ADD COLUMN "accepted_post_id" integer NOT NULL DEFAULT 0;
