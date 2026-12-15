-- psql -v n=100000 on a disposable, empty jt_ installation.
\set ON_ERROR_STOP on
BEGIN;
DO $$ BEGIN
 IF current_database() NOT LIKE 'jtbench%' OR EXISTS(SELECT 1 FROM jt_jtforum_topics)
 THEN RAISE EXCEPTION 'Expected empty jtbench database'; END IF;
END $$;
INSERT INTO jt_categories (id,parent_id,lft,rgt,level,path,extension,title,alias,published,access,language,created_time,modified_time,params,metadata,description)
SELECT 90+i,1,100+2*i,101+2*i,1,'test'||i,'com_jtforum','Deneme '||i,'test'||i,1,1,'*',CURRENT_TIMESTAMP,CURRENT_TIMESTAMP,'{}','{}','QA' FROM generate_series(0,9) i;
INSERT INTO jt_users (id,name,username,email,"registerDate",params)
SELECT 100000+i,'Test '||i,'qa'||i,'qa'||i||'@example.invalid',now(),'{}' FROM generate_series(1,:n) i;
INSERT INTO jt_user_usergroup_map SELECT 100000+i,2 FROM generate_series(1,:n) i;
INSERT INTO jt_jtforum_topics (catid,user_id,title,body,created)
SELECT 90+i%10,100000+i,'Joomla Türkiye '||i,'Deneme',now()-interval '1 second'*i FROM generate_series(1,:n) i;
INSERT INTO jt_jtforum_posts (topic_id,user_id,body,created)
SELECT CASE WHEN i<=10000 THEN 1 ELSE 2+(i-10001)%(:n-1) END,100001+i%:n,'Yanıt '||i,now()+interval '1 second'*i FROM generate_series(1,10*:n) i;
UPDATE jt_jtforum_topics SET accepted_post_id=9999 WHERE id=1;
INSERT INTO jt_jtforum_subscriptions (user_id,target_type,target_id,notify)
SELECT 100000+i,'topic',1,1 FROM generate_series(1,:n) i;
INSERT INTO jt_jtforum_queue (topic_id,post_id,user_id,next_try)
SELECT 1,1,100000+i,now() FROM generate_series(1,:n) i;
COMMIT;
ANALYZE;
