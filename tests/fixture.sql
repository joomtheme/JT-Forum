\set ON_ERROR_STOP on
BEGIN;
DO $$ BEGIN
 IF current_database() NOT LIKE 'jtqa%' OR EXISTS(SELECT 1 FROM jt_jtforum_topics)
 THEN RAISE EXCEPTION 'Expected empty jtqa database'; END IF;
END $$;
INSERT INTO jt_categories (id,parent_id,lft,rgt,level,path,extension,title,alias,published,access,language,created_time,modified_time,params,metadata,description)
VALUES (90,1,100,105,1,'joomla','com_jtforum','Joomla','joomla',1,1,'*',now(),now(),'{}','{}',''),
(91,90,101,102,2,'joomla/news','com_jtforum','Announcements','news',1,1,'*',now(),now(),'{}','{}',''),
(92,90,103,104,2,'joomla/support','com_jtforum','Support','support',1,1,'*',now(),now(),'{}','{}','');
UPDATE jt_assets SET rules='{"core.manage":{"5":1,"7":1}}' WHERE name='com_jtforum';
UPDATE jt_assets SET rgt=rgt+6 WHERE name IN ('com_jtforum','root.1');
INSERT INTO jt_assets (parent_id,lft,rgt,level,name,title,rules)
SELECT id,lft+1,lft+6,2,'com_jtforum.category.90','Joomla','{"forum.topic.create":{"2":1},"forum.reply.create":{"2":1},"forum.moderate":{"5":1,"7":1},"forum.react":{"2":1},"forum.subscribe":{"2":1},"forum.report":{"2":1},"core.edit.own":{"2":1},"forum.attachment.upload":{"2":1},"forum.attachment.download":{"2":1}}'
FROM jt_assets WHERE name='com_jtforum';
INSERT INTO jt_assets (parent_id,lft,rgt,level,name,title,rules)
SELECT id,lft+1,lft+2,3,'com_jtforum.category.91','Announcements','{"forum.topic.create":{"2":0},"forum.reply.create":{"2":0}}' FROM jt_assets WHERE name='com_jtforum.category.90';
INSERT INTO jt_assets (parent_id,lft,rgt,level,name,title,rules)
SELECT id,lft+3,lft+4,3,'com_jtforum.category.92','Support','{}' FROM jt_assets WHERE name='com_jtforum.category.90';
UPDATE jt_categories SET asset_id=(SELECT id FROM jt_assets WHERE name='com_jtforum.category.'||jt_categories.id) WHERE id IN (90,91,92);
INSERT INTO jt_users (id,name,username,email,"registerDate",block,params)
SELECT 9000+i,'Test '||i,'qa'||i,'qa'||i||'@example.invalid',now(),(i=6)::int,'{}' FROM generate_series(1,8) i;
INSERT INTO jt_user_usergroup_map SELECT 9000+i,CASE i WHEN 4 THEN 5 WHEN 5 THEN 7 ELSE 2 END FROM generate_series(1,8) i;
INSERT INTO jt_user_usergroup_map VALUES (9005,2);
INSERT INTO jt_jtforum_topics (catid,user_id,title,body,created)
VALUES (90,9001,'Joomla 6 ile çok dilli bir site nasıl kurulur?','Dil seçeneklerini menüye nasıl ekleyebilirim?',now()),(91,9002,'News','Read only',now());
INSERT INTO jt_jtforum_posts (topic_id,user_id,body,created) SELECT 1,9002,'Yanıt '||i,now() FROM generate_series(1,53) i;
UPDATE jt_jtforum_topics SET accepted_post_id=52 WHERE id=1;
UPDATE jt_extensions SET params='{"actions_per_minute":600,"mail_notifications":1,"appearance":"light"}' WHERE element='com_jtforum';
UPDATE jt_extensions SET params='{"allowUserRegistration":1,"new_usertype":2}' WHERE element='com_users';
UPDATE jt_extensions SET enabled=0 WHERE element='compat6';
-- Search must reach indexed Joomla articles as well as published forum titles.
INSERT INTO jt_content (title,alias,introtext,fulltext,state,catid,created,modified,images,urls,attribs,metadesc,metadata,access,language)
VALUES ('Joomla article fixture','joomla-article-fixture','Test','',1,2,now(),now(),'{}','{}','{}','','{}',1,'*');
COMMIT;
UPDATE jt_modules SET published=0 WHERE module='mod_login' AND client_id=0;
UPDATE jt_extensions SET params=(params::jsonb || '{"attachments_enabled":1}'::jsonb)::text WHERE element='com_jtforum';
INSERT INTO jt_scheduler_tasks(title,type,execution_rules,cron_rules,state,next_execution,params,created,created_by)
SELECT 'JT Test','jtforum.maintenance',execution_rules,cron_rules,1,now(),'{}',now(),created_by FROM jt_scheduler_tasks WHERE type='session.gc' LIMIT 1;
