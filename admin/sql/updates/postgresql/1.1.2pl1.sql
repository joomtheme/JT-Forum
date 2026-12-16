ALTER TABLE "#__jtforum_topics" ADD COLUMN "alias" varchar(191) NULL;
CREATE UNIQUE INDEX "#__jtforum_topic_alias" ON "#__jtforum_topics" ("catid", "alias");
