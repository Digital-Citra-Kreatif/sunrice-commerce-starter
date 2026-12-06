// After `npm run build:furnishop`: give each font URL in public/furnishop.css its file's content hash
// (`fonts/inter-latin.woff2?v=…`), the same version the layout's preload computes (md5, first 10 hex
// characters), so the preload is reused and a regenerated font never comes from a month-old cache.
import { createHash } from 'node:crypto';
import { readFileSync, writeFileSync } from 'node:fs';

const pub = new URL('../public/', import.meta.url);
const cssFile = new URL('furnishop.css', pub);
const css = readFileSync(cssFile, 'utf8');
const stamped = css.replace(/(?<=url\(['"]?)fonts\/([\w.-]+\.woff2)(\?v=[\w]*)?/g, (match, file) => {
    const hash = createHash('md5').update(readFileSync(new URL(`fonts/${file}`, pub))).digest('hex').slice(0, 10);
    return `fonts/${file}?v=${hash}`;
});
if (stamped !== css) writeFileSync(cssFile, stamped);
