"""Time one scheduler batch on a local jtbench database with scale.sql."""
from aiosmtpd.controller import Controller
from pathlib import Path
import os
import subprocess
import sys

root = Path(sys.argv[1]).resolve()
assert os.environ['PGDATABASE'].startswith('jtbench')
config = (root / 'configuration.php').read_text()
assert "public $db = '" + os.environ['PGDATABASE'] + "';" in config
for key, value in [('mailer', 'smtp'), ('smtphost', '127.0.0.1'), ('smtpport', '1026')]:
    assert f"public ${key} = '{value}';" in config
subprocess.run(['psql', '-X', '-v', 'ON_ERROR_STOP=1'], input="""
UPDATE jt_assets SET rules='{"forum.subscribe":{"2":1}}' WHERE name='com_jtforum';
UPDATE jt_extensions SET params='{"mail_notifications":1}' WHERE element='com_jtforum';
""", text=True, check=True)


class Sink:
    accepted = 0

    async def handle_DATA(self, server, session, envelope):
        assert len(envelope.rcpt_tos) == 1 and envelope.rcpt_tos[0].endswith('@example.invalid')
        self.accepted += 1
        return '250 Accepted'


sink = Sink()
server = Controller(sink, hostname='127.0.0.1', port=1026)
server.start()
try:
    subprocess.run(['php', 'tests/batch.php', str(root)], check=True)
    print('Captured', sink.accepted)
    assert sink.accepted == 50
finally:
    server.stop()
