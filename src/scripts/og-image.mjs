#!/usr/bin/env node
// Render the link preview image (og:image, 1200x630) from the favicon source.
// It deliberately contains no names or dates: the repository is public.
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { chromium } from 'playwright';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const icon = fs.readFileSync(path.join(root, 'src/favicon.svg')).toString('base64');

const browser = await chromium.launch();
const page = await browser.newPage({ viewport: { width: 1200, height: 630 } });
// Same background as the icon, so its square edges are invisible.
await page.setContent(`<body style="margin:0;background:#f7f2e9;display:flex;justify-content:center">
<img src="data:image/svg+xml;base64,${icon}" width="630" height="630" alt=""></body>`);
await page.screenshot({ path: path.join(root, 'web/og-image.png') });
await browser.close();
