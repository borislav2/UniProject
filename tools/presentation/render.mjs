// Записва презентацията на Creatium Lab като PDF (български и английски).
//   php artisan serve --port=8123   (в друг терминал, с изградени стилове: npm run build и СЪЩИТЕ променливи на средата като тук)
//   NODE_PATH=$(npm root -g) node tools/presentation/render.mjs [http://127.0.0.1:8123] [папка]
// Сегашните пакети отиват в public/files. Проект за преглед (неодобрен абонаментен модел) НИКОГА не се пише там, а в
// storage/app/presentation-preview (или в подадената папка). Цените идват от каталога на сървъра, който отваряте.
// Иска Playwright (npm i -g playwright) и Chromium (CHROMIUM_PATH, ако не е стандартният).
import { createRequire } from 'node:module';
import { mkdirSync } from 'node:fs';
import { join, resolve, sep } from 'node:path';

const { chromium } = createRequire(import.meta.url)('playwright');
const root = resolve(import.meta.dirname, '../..');
const base = (process.argv[2] || 'http://127.0.0.1:8123').replace(/\/$/, '');
const publicFiles = join(root, 'public/files');

const files = [
    ['/prezentatsiya', 'creatium-lab-prezentatsiya.pdf', 'preview-v4-bg.pdf'],
    ['/en/presentation', 'creatium-lab-presentation.pdf', 'preview-v4-en.pdf'],
];

const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH });
const page = await browser.newPage({ viewport: { width: 1600, height: 900 } });
for (const [path, publicName, previewName] of files) {
    await page.goto(base + path, { waitUntil: 'networkidle' });
    await page.evaluate(() => document.fonts.ready);
    const { catalog, draft } = await page.evaluate(() => ({ catalog: document.body.dataset.catalog || 'legacy', draft: document.body.dataset.draft === '1' }));
    const dir = process.argv[3] ? resolve(process.argv[3]) : (draft ? join(root, 'storage/app/presentation-preview') : publicFiles);
    if (draft && (dir + sep).startsWith(publicFiles + sep)) {
        await browser.close();
        throw new Error('Проект за преглед не се записва в public/files.');
    }
    mkdirSync(dir, { recursive: true });
    const target = join(dir, draft ? previewName : publicName);
    await page.pdf({ path: target, width: '1600px', height: '900px', printBackground: true, preferCSSPageSize: true });
    console.log(`каталог ${catalog}${draft ? ', проект за преглед' : ''}: ${target}`);
}
await browser.close();
