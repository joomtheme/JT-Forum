"""Run against a disposable jtqa PostgreSQL fixture with local SMTP only."""
import json
import os
import subprocess
import sys
from concurrent.futures import ThreadPoolExecutor
from email import policy
from email.parser import BytesParser

from aiosmtpd.controller import Controller

assert os.environ['PGDATABASE'].startswith('jtqa')
cms = sys.argv[1]


def sql(query):
    return subprocess.check_output(['psql', '-XAt', '-v', 'ON_ERROR_STOP=1', '-c', query], text=True).strip()


def act(uid, method, *args):
    output = subprocess.check_output(['php', 'tests/action.php', cms, str(uid), method, json.dumps(args)], text=True)

    data = json.loads(output)
    if method in ('deliverNotifications', 'createReply'):
        print(method, data, flush=True)
    return data[0]


def race(*jobs):
    with ThreadPoolExecutor(max_workers=5) as pool:
        return list(pool.map(lambda job: act(*job), jobs))


class Capture:
    reject = True
    messages = []

    async def handle_DATA(self, server, session, envelope):
        if self.reject:
            return '451 Temporary test failure'
        self.messages.append(BytesParser(policy=policy.default).parsebytes(envelope.content))
        return '250 OK'


assert sql('SELECT count(*) FROM jt_jtforum_queue') == '0'
assert act(9006, 'canPost', 90, 'forum.reply.create') is False
assert act(9003, 'createTopic', 91, {'title': 'News', 'body': 'Test'}) == 'denied'
t = act(9001, 'createTopic', 90, {'title': 'İlk konu', 'body': 'Merhaba'})
assert isinstance(t, int)
revision = act(9001, 'revision', t, 0)
alias = sql(f'SELECT alias FROM jt_jtforum_topics WHERE id={t}')
assert alias
assert act(9003, 'editMessage', t, 0, {'title': 'Other', 'alias': 'other', 'body': 'Test', 'revision': revision}) == 'denied'
assert act(9001, 'editMessage', t, 0, {'title': 'Güncel konu', 'body': 'Merhaba dünya', 'revision': revision}) is None
assert act(9001, 'editMessage', t, 0, {'title': 'Lost', 'body': 'Stale', 'revision': revision}) == 'conflict'
assert act(9001, 'editMessage', t, 0, {'title': 'Lost', 'body': 'Missing revision'}) == 'conflict'
assert sql(f'SELECT title FROM jt_jtforum_topics WHERE id={t}') == 'Güncel konu'
assert sql(f'SELECT alias FROM jt_jtforum_topics WHERE id={t}') == alias
assert act(9003, 'editMessage', t, 0, {}) == 'denied'
assert act(9003, 'moderate', t, 0, 'lock') == 'denied'
replies = race(*[(u, 'createReply', t, {'body': f'Yanıt {u}'}) for u in range(9001, 9006)])
p, q = [int(r['id']) for r in replies[1:3]]
assert sorted(r['offset'] for r in replies) == [0]*5
assert sql(f'SELECT count(*) FROM jt_jtforum_posts WHERE topic_id={t}') == '5'
revision = act(9002, 'revision', t, p)
assert act(9002, 'editMessage', t, p, {'body': 'Düzenlendi', 'revision': revision}) is None
assert act(9002, 'editMessage', t, p, {'body': 'Stale', 'revision': revision}) == 'conflict'
assert 'Düzenlendi' in sql(f'SELECT body FROM jt_jtforum_posts WHERE id={p}')
race((9004, 'moderate', t, p, 'accept'), (9005, 'moderate', t, q, 'accept'))
assert int(sql(f'SELECT accepted_post_id FROM jt_jtforum_topics WHERE id={t}')) in [p, q]
for action in ['unsolve', 'pin', 'unpin', 'lock']:
    assert act(9004, 'moderate', t, 0, action) is None
assert act(9002, 'createReply', t, {'body': 'Locked'}) == 'denied'
act(9004, 'moderate', t, 0, 'unlock')
act(9001, 'reportMessage', t, p, 'spam')
act(9004, 'moderate', t, p, 'resolve_reports')
assert sql(f'SELECT state FROM jt_jtforum_reports WHERE topic_id={t}') == '1'
act(9004, 'moderate', t, p, 'hide_reply')
assert sql(f'SELECT state FROM jt_jtforum_posts WHERE id={p}') == '0'
act(9004, 'moderate', t, p, 'show_reply')
race(*[(9003, 'setReaction', t, p, True)]*4)
assert sql(f'SELECT count(*) FROM jt_jtforum_likes WHERE topic_id={t}') == '1'
race(*[(9003, 'setSubscription', 'topic', t, True)]*4)
assert sql(f'SELECT count(*) FROM jt_jtforum_subscriptions WHERE target_id={t}') == '1'
act(9003, 'setSubscription', 'category', 90, True)
act(9003, 'setMailPreference', 'topic', t, True)
act(9003, 'setMailPreference', 'category', 90, True)
act(9002, 'createReply', t, {'body': 'İstanbul'})
assert sql('SELECT count(*) FROM jt_jtforum_queue') == '1'
capture = Capture()
server = Controller(capture, hostname='127.0.0.1', port=1026)
server.start()
try:
    act(9001, 'deliverNotifications')
    assert sql('SELECT attempts FROM jt_jtforum_queue WHERE next_try > CURRENT_TIMESTAMP') == '1'
    capture.reject = False
    sql("UPDATE jt_jtforum_queue SET next_try=CURRENT_TIMESTAMP - INTERVAL '2 seconds'")
    race(*[(9001, 'deliverNotifications')]*2)
    assert len(capture.messages) == 1 and 'qa3@example.invalid' in capture.messages[0]['To']
    assert 'JT Forum' in capture.messages[0]['Subject']
    assert 'COM_JTFORUM' not in capture.messages[0].get_body().get_content()
    sql("""UPDATE jt_users SET params='{"language":"tr-TR"}' WHERE id=9003""")
    act(9002, 'createReply', t, {'body': 'Türkçe'})
    task = sql("SELECT id FROM jt_scheduler_tasks WHERE type='jtforum.maintenance'")
    subprocess.run(['php', cms + '/cli/joomla.php', 'scheduler:run', '--id=' + task], check=True,
                   env=dict(os.environ, JTFORUM_DOCUMENT_ROOT=cms))
    assert len(capture.messages) == 2 and 'giriş' in capture.messages[-1].get_body().get_content()
    act(9002, 'createReply', t, {'body': 'Opt out'})
    act(9003, 'setSubscription', 'topic', t, False)
    act(9003, 'setSubscription', 'category', 90, False)
    act(9001, 'deliverNotifications')
    assert len(capture.messages) == 2 and sql('SELECT count(*) FROM jt_jtforum_queue') == '0'
finally:
    server.stop()
reply = act(9007, 'createReply', t, {'body': 'Erasure'})
assert act(9007, 'export') > 0
act(9007, 'remove')
assert sql(f"SELECT user_id FROM jt_jtforum_posts WHERE id={int(reply['id'])}") == '0'
# Exercise the successful Joomla user-deletion callback without deleting a Joomla account.
reply = act(9008, 'createReply', t, {'body': 'Account removal'})
assert act(9008, 'deleted')
assert sql(f"SELECT user_id FROM jt_jtforum_posts WHERE id={int(reply['id'])}") == '0'
results = race((9004, 'moderate', t, 0, 'lock'), (9002, 'createReply', t, {'body': 'Lock race'}))
assert sql(f"SELECT locked FROM jt_jtforum_topics WHERE id={t}") == '1'
assert sql(f"SELECT count(*) FROM jt_jtforum_posts WHERE topic_id={t} AND body LIKE '%Lock race%'") == ('0' if results[1] == 'denied' else '1')
act(9004, 'moderate', t, 0, 'unlock')
revision = act(9001, 'revision', t, 0)
results = race(*[(9001, 'editMessage', t, 0, {'title': title, 'body': title, 'revision': revision})
                 for title in ['Variant A', 'Variant B']])
assert results.count(None) == results.count('conflict') == 1
title, body = sql(f'SELECT title, body FROM jt_jtforum_topics WHERE id={t}').split('|')
assert title in ('Variant A', 'Variant B') and title in body
print('Concurrent moderation and edit checks passed')
