\set ON_ERROR_STOP on
DO $$ BEGIN
 IF current_database() NOT LIKE 'jtqa%' THEN RAISE EXCEPTION 'Disposable database required'; END IF;
END $$;
INSERT INTO jt_languages (lang_code,title,title_native,sef,image,description,metakey,metadesc,published,access)
VALUES ('tr-TR','Turkish','Türkçe','tr','tr','','','',1,1);
INSERT INTO jt_extensions (name,type,element,folder,client_id,enabled,manifest_cache,params,custom_data)
SELECT 'Turkish fixture','language','tr-TR','',0,1,manifest_cache,'{}','' FROM jt_extensions
WHERE type='language' AND element='en-GB' AND client_id=0;
UPDATE jt_menu SET language='tr-TR' WHERE alias='topluluk' AND client_id=0;
INSERT INTO jt_menu (menutype,title,alias,path,link,type,published,parent_id,level,component_id,access,params,lft,rgt,language,client_id)
SELECT 'mainmenu','Community','community','community',link,type,1,1,1,component_id,1,'{}',902,903,'en-GB',0
FROM jt_menu WHERE alias='topluluk' AND client_id=0;
INSERT INTO jt_menu (menutype,title,alias,path,link,type,published,parent_id,level,component_id,access,params,lft,rgt,language,client_id,home)
SELECT 'mainmenu',title,lang,lang,link,type,1,1,1,component_id,1,'{}',pos,pos+1,lang,0,1
FROM jt_menu CROSS JOIN (VALUES ('tr-TR',904),('en-GB',906)) AS languages(lang,pos)
WHERE id=101;
UPDATE jt_categories SET language='tr-TR' WHERE id=92;
UPDATE jt_extensions SET enabled=1,params='{"remove_default_prefix":0}' WHERE element='languagefilter' AND folder='system';
