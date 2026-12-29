// node tools/social/spam-clip/render.mjs <dir with mix.wav and timeline.json> <out.mp4>      the whole clip
// node tools/social/spam-clip/render.mjs <dir> --stills 0.5,3,10                              single frames as <dir>/still-<t>.jpg
import { createServer } from 'node:http';
import { spawn } from 'node:child_process';
import { existsSync, mkdirSync, readFileSync, statSync, writeFileSync } from 'node:fs';
import { dirname, extname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '../../..');
const [dir, target, list] = process.argv.slice(2);
const tl = JSON.parse(readFileSync(join(dir, 'timeline.json')));
const { chromium } = await import(process.env.PLAYWRIGHT_MODULE || 'playwright');
const types = { '.html': 'text/html', '.js': 'text/javascript', '.json': 'application/json', '.woff2': 'font/woff2' };
const server = createServer((req, res) => {
    const path = decodeURIComponent(new URL(req.url, 'http://x').pathname), file = path === '/__timeline.json' ? join(dir, 'timeline.json') : join(root, path);
    try { if (path !== '/__timeline.json' && !file.startsWith(root)) throw 0; statSync(file); res.writeHead(200, { 'content-type': types[extname(file)] || 'application/octet-stream' }); res.end(readFileSync(file)); } catch { res.writeHead(404); res.end(); }
}).listen(0, '127.0.0.1');
const browser = await chromium.launch({ args: ['--use-gl=angle', '--use-angle=swiftshader', '--enable-unsafe-swiftshader', '--ignore-gpu-blocklist'] });
async function open() {
    const page = await browser.newPage();
    page.on('pageerror', (e) => console.error('page error', e.message)); page.on('console', (m) => m.type() === 'error' && console.error(m.text()));
    await page.goto(`http://127.0.0.1:${server.address().port}/tools/social/${tl.clip ? 'shorts/index' : 'spam-clip/scene'}.html`); await page.waitForFunction('window.ready === true', null, { timeout: 60000 });
    return page;
}
const shot = async (page, n) => Buffer.from((await page.evaluate((k) => window.shot(k), n)).split(',')[1], 'base64');
if (target === '--stills') {
    const page = await open();
    for (const t of list.split(',')) writeFileSync(join(dir, `still-${t}.jpg`), await shot(page, Math.round(t * tl.fps)));
} else {
    const frames = join(dir, 'frames'); mkdirSync(frames, { recursive: true });
    let next = 0; const name = (n) => join(frames, `${String(n).padStart(4, '0')}.jpg`);
    await Promise.all([0, 1, 2, 3].map(async () => { const page = await open(); while (next < tl.frames) { const n = next++; if (!existsSync(name(n))) writeFileSync(name(n), await shot(page, n)); } }));
    await new Promise((ok, no) => spawn('ffmpeg', ['-v', 'error', '-y', '-framerate', String(tl.fps), '-i', join(frames, '%04d.jpg'), '-i', join(dir, 'mix.wav'), '-c:v', 'libx264', '-crf', '17', '-preset', 'slow', '-pix_fmt', 'yuv420p', '-c:a', 'aac', '-b:a', '192k', '-shortest', '-movflags', '+faststart', target], { stdio: 'inherit' }).on('exit', (c) => (c ? no(new Error('ffmpeg')) : ok())));
}
await browser.close(); server.close();
