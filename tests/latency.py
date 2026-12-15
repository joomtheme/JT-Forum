"""Sequential loopback HTTP timings against the scale.sql fixture with SEF off."""
from time import perf_counter
from statistics import median
from urllib.request import urlopen
from urllib.parse import urlsplit

for case, params in [('home', ''), ('category', '&catid=91'), ('directory', '&filter=categories'),
                     ('popular', '&filter=popular'), ('latest', '&filter=latest'), ('solved', '&filter=solved'),
                     ('first', '&topicid=1'), ('solution', '&topicid=1&start=9950')]:
    values = []
    for i in range(6):
        start = perf_counter()
        with urlopen('http://127.0.0.1:9110/index.php?option=com_jtforum' + params, timeout=60) as response:
            assert urlsplit(response.url).hostname == '127.0.0.1'
            html = response.read()
            assert b'jtforum-frontend' in html
            if case == 'solution':
                assert b'jtforum-post-9999' in html
        if i:
            values.append((perf_counter() - start) * 1000)
    print(case, round(median(values), 1), flush=True)
