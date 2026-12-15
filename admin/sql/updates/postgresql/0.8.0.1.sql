INSERT INTO #__mail_templates (template_id, extension, language, subject, body, htmlbody, attachments, params)
SELECT 'com_jtforum.notification', 'com_jtforum', '', 'COM_JTFORUM_MAIL_SUBJECT', 'COM_JTFORUM_MAIL_BODY', '', '', '{"tags":[]}'
WHERE NOT EXISTS (SELECT 1 FROM #__mail_templates WHERE template_id = 'com_jtforum.notification' AND language = '');
