// one sheet per click run (klicken.mjs): all pictures of the run in a grid with the step above each, red where the step
// has a finding; written as blatt.jpg next to result.json
// usage: node blatt.mjs <folder of a click run> [...]
import { readFileSync, existsSync } from 'node:fs';
import { homedir } from 'node:os';
import { chromium } from '../../../tests/E2E/node_modules/playwright-core/index.mjs';

const executable = process.env.CHROME_FOR_TESTING
    ?? homedir() + '/ddev/claude/chrome-for-testing/159.0.8154.59/chrome-mac-arm64/Google Chrome for Testing.app/Contents/MacOS/Google Chrome for Testing';
const browser = await chromium.launch({ headless: true, executablePath: executable });
const page = await browser.newPage({ viewport: { width: 1960, height: 800 } });
const esc = (text) => String(text).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);

for (const folder of process.argv.slice(2)) {
    if (!existsSync(folder + '/result.json')) {
        continue;
    }
    const result = JSON.parse(readFileSync(folder + '/result.json', 'utf8'));
    const tiles = result.steps.map((s) => {
        const flagged = s.note || s.bad || s.errors.length || s.notices.length;
        const image = existsSync(folder + '/' + s.file)
            ? '<img src="data:image/jpeg;base64,' + readFileSync(folder + '/' + s.file).toString('base64') + '">'
            : '<p>kein Bild</p>';
        const detail = [s.note, s.bad, ...s.notices, ...s.errors].filter(Boolean).join(' | ');

        return `<figure class="${flagged ? 'flag' : ''}"><figcaption>${esc(s.file + ' ' + s.area + ': ' + s.name)}${detail ? '<br>' + esc(detail.slice(0, 220)) : ''}</figcaption>${image}</figure>`;
    }).join('');
    await page.setContent(`<!DOCTYPE html><html><head><style>
        body{margin:0;padding:8px;background:#ccc;font:14px Arial,sans-serif}
        main{display:grid;grid-template-columns:repeat(3,640px);gap:8px}
        figure{margin:0;background:#fff}figcaption{padding:4px;min-height:20px}
        .flag figcaption{color:#b00;font-weight:bold}img{width:640px;display:block}
        </style></head><body><main>${tiles}</main></body></html>`);
    await page.screenshot({ path: folder + '/blatt.jpg', type: 'jpeg', quality: 75, fullPage: true });
    console.log(folder + '/blatt.jpg');
}
await browser.close();
