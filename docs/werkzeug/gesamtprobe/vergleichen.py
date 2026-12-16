# compares two runs of every fixture (lauf.sh / alle.sh) service by service and writes a markdown report: whether the
# shop started, the pages of the monitoring, the visible text of the start pages and the legal pages, the row counts of
# the tables, the flows, the labels of the order positions and the routes
# usage: python3 -I vergleichen.py <label before> <label after> <report.md>   (ONLY_BOTH=1: services of both runs only)
import difflib
import json
import os
import sys

here = os.path.dirname(os.path.abspath(__file__))
before_label, after_label, report = sys.argv[1], sys.argv[2], sys.argv[3]

# tables whose counts follow the time of the run, the cache or the queue, not the seed script
VOLATILE = {
    'cart', 'log_entry', 'messenger_messages', 'message_queue_stats', 'increment', 'scheduled_task', 'dead_message',
    'version', 'version_commit', 'version_commit_data', 'sales_channel_api_context', 'app_config', 'notification',
    'product_keyword_dictionary', 'product_search_keyword', 'seo_url', 'customer_recovery', 'webhook_event_log',
    'refresh_token', 'state_machine_history', 'user_recovery', 'system_config', 'media_thumbnail', 'theme_media',
    'messenger_stats',
}


def load(label, service):
    path = os.path.join(here, label, service, 'summary.json')
    return json.load(open(path, encoding='utf-8')) if os.path.exists(path) else None


def text(label, service, page):
    path = os.path.join(here, label, service, page + '.txt')
    return open(path, encoding='utf-8').read().splitlines() if os.path.exists(path) else []


services = sorted(set(os.listdir(os.path.join(here, before_label))) | set(os.listdir(os.path.join(here, after_label))))
services = [s for s in services if os.path.isdir(os.path.join(here, before_label, s)) or os.path.isdir(os.path.join(here, after_label, s))]
# with ONLY_BOTH=1 only the services both runs have, for a second run of a few services
if os.environ.get('ONLY_BOTH') == '1':
    services = [s for s in services if os.path.isdir(os.path.join(here, before_label, s)) and os.path.isdir(os.path.join(here, after_label, s))]
rows = []
details = []
for service in services:
    a, b = load(before_label, service), load(after_label, service)
    if a is None or b is None:
        rows.append((service, 'fehlt ' + (before_label if a is None else after_label), '', '', '', ''))
        continue
    notes = []
    status = ('läuft' if a['status'] == 'running' else a['status']) + ' / ' + ('läuft' if b['status'] == 'running' else b['status'])
    pages = [p for p in sorted(set(a['pages']) | set(b['pages'])) if not p.startswith('/dvsn/demoshop-foundation/')]
    page_changes = [p + ' ' + a['pages'].get(p, '-') + '→' + b['pages'].get(p, '-') for p in pages if a['pages'].get(p) != b['pages'].get(p)]
    texts = [p for p in ('start', 'en') if a['text_' + p] != b['text_' + p]]
    legal = [p for p in ('impressum', 'datenschutz', 'imprint', 'privacy-policy', 'en_imprint', 'en_privacy-policy') if a.get('text_' + p) != b.get('text_' + p)]
    counts = []
    for table in sorted(set(a['counts']) | set(b['counts'])):
        if table in VOLATILE:
            continue
        x, y = a['counts'].get(table, 0), b['counts'].get(table, 0)
        if x != y:
            counts.append(f'{table} {x}→{y}')
    routes_a = set(a['routes'])
    routes_b = set(b['routes'])
    route_changes = sorted(routes_a ^ routes_b)
    if a.get('core_routes') != b.get('core_routes'):
        route_changes.append(f"Routen von Shopware {a.get('core_routes', {}).get('count')} → {b.get('core_routes', {}).get('count')}, Prüfsumme anders")
    flows = f"{a['flows']['active']}/{a['flows']['total']} → {b['flows']['active']}/{b['flows']['total']}"
    rows.append((service, status, ', '.join(page_changes) or 'gleich', ', '.join(texts + legal) or 'gleich', str(len(counts)), flows))
    if texts or counts or page_changes or route_changes or legal or a['line_items'][:3] != b['line_items'][:3] or a['status'] != b['status']:
        block = [f'### {service}', '']
        if a['status'] != b['status']:
            block.append(f"- Start: {a['status']} → {b['status']}")
            block.extend('  - ' + line for line in b.get('fatal', []))
        if page_changes:
            block.append('- Seiten: ' + ', '.join(page_changes))
        if counts:
            block.append('- Zeilen: ' + ', '.join(counts[:25]) + (' …' if len(counts) > 25 else ''))
        if route_changes:
            block.append('- Routen: ' + ', '.join(route_changes[:10]))
        if a['line_items'][:3] != b['line_items'][:3]:
            block.append('- Bestellpositionen vorher: ' + ' | '.join(a['line_items'][:3]))
            block.append('- Bestellpositionen nachher: ' + ' | '.join(b['line_items'][:3]))
        for page in texts:
            diff = list(difflib.unified_diff(text(before_label, service, page), text(after_label, service, page), 'vorher', 'nachher', lineterm='', n=0))
            block.append(f'- Text der Startseite `{page}`:')
            block.append('')
            block.append('```diff')
            block.extend(diff[2:40])
            block.append('```')
        details.append('\n'.join(block))

out = [f'# Vergleich der Fixture-Läufe {before_label} und {after_label}', '']
out.append(f'{len(services)} Dienste. Ausgelassen bei den Zeilen: {", ".join(sorted(VOLATILE))}.')
out.append('')
out.append('| Dienst | Start vorher / nachher | Seiten der Überwachung | Texte (Start, Rechtsseiten) | Tabellen mit anderer Zeilenzahl | Abläufe aktiv/alle |')
out.append('|---|---|---|---|---|---|')
for row in rows:
    out.append('| ' + ' | '.join(row) + ' |')
out.append('')
out.append('## Einzelheiten')
out.append('')
out.extend(details or ['keine'])
open(report, 'w', encoding='utf-8').write('\n'.join(out) + '\n')
print(f'{len(services)} services, {len(details)} with differences -> {report}')
