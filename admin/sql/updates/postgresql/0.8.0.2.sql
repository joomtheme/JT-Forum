INSERT INTO #__content_types (type_title, type_alias, "table", rules, field_mappings, router, content_history_options)
SELECT 'JT Forum', 'com_jtforum.forum', '{}', '', '{"common":{"core_content_item_id":"id","core_title":"title","core_state":"state"}}', '', ''
WHERE NOT EXISTS (SELECT 1 FROM #__content_types WHERE type_alias = 'com_jtforum.forum');
