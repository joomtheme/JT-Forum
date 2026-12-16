\set ON_ERROR_STOP on
DO $$ BEGIN
 IF current_database() NOT LIKE 'jtqa%' THEN RAISE EXCEPTION 'Disposable database required'; END IF;
END $$;
INSERT INTO jt_menu (menutype,title,alias,path,link,type,published,parent_id,level,component_id,access,params,lft,rgt,language,client_id)
SELECT 'mainmenu','Community','topluluk','topluluk','index.php?option=com_jtforum&view=forum','component',1,1,1,
       extension_id,1,'{}',900,901,'*',0 FROM jt_extensions WHERE element='com_jtforum';
UPDATE jt_jtforum_topics SET alias='forum-kurallari' WHERE id=1;
UPDATE jt_jtforum_topics SET alias='haberler' WHERE id=2;
UPDATE jt_categories SET params='{}' WHERE id IN (90,92);
INSERT INTO jt_jtforum_topics (catid,user_id,title,alias,body,created)
VALUES (92,9001,'Nested topic','forum-kurallari','Nested message',now()),
       (90,9001,'Unpublished','unpublished','Hidden post',now());
UPDATE jt_jtforum_topics SET state=0 WHERE alias='unpublished';
