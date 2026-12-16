# condenses the raw output of one fixture run (lauf.sh) into summary.json and the visible text of the start pages
# usage: python3 -I auswerten.py <result folder> <status> <duration>
import hashlib
import html.parser
import json
import os
import re
import sys

out, status, duration = sys.argv[1], sys.argv[2], int(sys.argv[3])
raw = os.path.join(out, 'raw')


class TextOfMain(html.parser.HTMLParser):
    # collects the visible text inside <main>, without scripts and styles
    def __init__(self):
        super().__init__()
        self.depth = 0
        self.skip = 0
        self.parts = []

    def handle_starttag(self, tag, attrs):
        if tag == 'main':
            self.depth += 1
        if tag in ('script', 'style', 'noscript', 'template'):
            self.skip += 1

    def handle_endtag(self, tag):
        if tag == 'main' and self.depth:
            self.depth -= 1
        if tag in ('script', 'style', 'noscript', 'template') and self.skip:
            self.skip -= 1

    def handle_data(self, data):
        if self.depth and not self.skip and data.strip():
            self.parts.append(' '.join(data.split()))


def main_text(path):
    if not os.path.exists(path):
        return ''
    parser = TextOfMain()
    parser.feed(open(path, encoding='utf-8', errors='replace').read())
    text = '\n'.join(parser.parts)
    # ids and timestamps differ from run to run
    text = re.sub(r'\b[0-9a-f]{32}\b', '<id>', text)
    return re.sub(r'\b\d{9,}\b', '<n>', text)


def read(name):
    path = os.path.join(raw, name)
    return open(path, encoding='utf-8', errors='replace').read() if os.path.exists(path) else ''


summary = {'status': status, 'duration': duration}
log = read('container.log')
summary['php_messages'] = len(re.findall(r'PHP (Warning|Notice|Deprecated|Fatal)', log))
summary['fatal'] = [line[:300] for line in log.splitlines() if 'PHP Fatal' in line or 'Uncaught' in line][:5]
summary['pages'] = dict(line.rsplit(' ', 1) for line in read('pages.txt').splitlines() if line.strip())
for page in ('start', 'en'):
    text = main_text(os.path.join(raw, page + '.html'))
    open(os.path.join(out, page + '.txt'), 'w', encoding='utf-8').write(text + '\n')
    summary['text_' + page] = hashlib.sha256(text.encode()).hexdigest()[:16]
for page in ('impressum', 'datenschutz', 'imprint', 'privacy-policy', 'en_imprint', 'en_privacy-policy'):
    summary['text_' + page] = hashlib.sha256(main_text(os.path.join(raw, page + '.html')).encode()).hexdigest()[:16]
summary['counts'] = {t: int(c) for t, c in (line.split('\t') for line in read('counts.tsv').splitlines() if '\t' in line)}
summary['plugins'] = dict(line.split('\t') for line in read('plugins.tsv').splitlines() if '\t' in line)
flows = [line.split('\t') for line in read('flows.tsv').splitlines() if '\t' in line]
summary['flows'] = {'total': len(flows), 'active': sum(1 for _, active in flows if active == '1')}
summary['line_items'] = read('line-items.tsv').splitlines()
try:
    routes = json.loads(read('routes.json') or '{}')
except json.JSONDecodeError:
    routes = {}


def controller(route):
    defaults = route.get('defaults')
    return str(defaults.get('_controller', '')) if isinstance(defaults, dict) else ''


# the routes of shopware are the same in every shop of one image: only their number and a checksum are kept, the routes of
# the extensions in full
lines = {name: name + ' ' + route.get('path', '') for name, route in routes.items()}
core = sorted(line for name, line in lines.items() if controller(routes[name]).startswith('Shopware\\'))
summary['routes'] = sorted(line for name, line in lines.items() if not controller(routes[name]).startswith('Shopware\\'))
summary['core_routes'] = {'count': len(core), 'sha1': hashlib.sha1('\n'.join(core).encode()).hexdigest()}
json.dump(summary, open(os.path.join(out, 'summary.json'), 'w', encoding='utf-8'), indent=1, ensure_ascii=False, sort_keys=True)
