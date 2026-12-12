import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { DatabaseSync } from 'node:sqlite';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const ROOT = path.resolve(__dirname, '..');
const PUBLIC = path.join(ROOT, 'public');
const OUT = path.join(ROOT, 'dist-pages');
const BASE_PATH = '/Sigiriya-Heaven-s-Villa';

fs.rmSync(OUT, { recursive: true, force: true });
fs.mkdirSync(OUT, { recursive: true });

function copyDir(src, dst, skipDirs = new Set()) {
  fs.mkdirSync(dst, { recursive: true });
  for (const entry of fs.readdirSync(src, { withFileTypes: true })) {
    if (entry.isDirectory()) {
      if (skipDirs.has(entry.name)) continue;
      copyDir(path.join(src, entry.name), path.join(dst, entry.name), skipDirs);
    } else {
      fs.copyFileSync(path.join(src, entry.name), path.join(dst, entry.name));
    }
  }
}

copyDir(PUBLIC, OUT, new Set(['admin']));
// Remove unused Wikimedia stand-ins from Pages bundle so only real property assets ship
const imgsDir = path.join(OUT, 'images');
for (const entry of fs.readdirSync(imgsDir, { withFileTypes: true })) {
  if (entry.isFile() && !['brand-logo.png'].includes(entry.name)) {
    fs.unlinkSync(path.join(imgsDir, entry.name));
  }
}

// Export live SQLite bootstrap JSON for static GitHub Pages preview
const db = new DatabaseSync(path.join(ROOT, 'data', 'sigiriya.db'));
const settingsRows = db.prepare('SELECT key, value FROM site_settings').all();
const settings = Object.fromEntries(settingsRows.map((r) => [r.key, r.value]));
const villas = db.prepare('SELECT * FROM villas WHERE is_active = 1 ORDER BY sort_order ASC, id ASC').all();
for (const v of villas) {
  v.facilities = JSON.parse(v.facilities_json || '[]');
  v.images = db.prepare('SELECT * FROM villa_images WHERE villa_id = ? ORDER BY is_primary DESC, sort_order ASC').all(v.id);
}
const services = db.prepare('SELECT * FROM services WHERE is_enabled = 1 ORDER BY sort_order ASC, id ASC').all();
const restaurants = db.prepare('SELECT * FROM restaurants WHERE is_enabled = 1 ORDER BY sort_order ASC, id ASC').all();
const attractions = db.prepare('SELECT * FROM attractions ORDER BY sort_order ASC, id ASC').all();
const reviews = db.prepare('SELECT * FROM reviews WHERE is_enabled = 1 ORDER BY display_order ASC, id ASC').all();
const gallery = db.prepare('SELECT * FROM gallery_images WHERE is_visible = 1 ORDER BY sort_order ASC, id ASC').all();

const bootstrapJson = JSON.stringify({ settings, villas, services, restaurants, attractions, reviews, gallery }, null, 2)
  .replace(/"\/images\//g, `"${BASE_PATH}/images/`);
fs.mkdirSync(path.join(OUT, 'data'), { recursive: true });
fs.writeFileSync(
  path.join(OUT, 'data', 'bootstrap.json'),
  bootstrapJson
);

// Prefix root-relative asset and page paths for GitHub Pages project subpath
function rewritePaths(content) {
  return content
    .replace(/(href|src|action|poster)="\/(?!\/)/g, `$1="${BASE_PATH}/`)
    .replace(/import\s+'\/js\/site\.js'/g, `import '${BASE_PATH}/js/site.js'`)
    .replace(/from\s+'\/js\/site\.js'/g, `from '${BASE_PATH}/js/site.js'`)
    .replace(/\/images\/property\//g, `${BASE_PATH}/images/property/`);
}

function walkHtml(dir) {
  for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
    const full = path.join(dir, entry.name);
    if (entry.isDirectory()) {
      walkHtml(full);
    } else if (entry.name.endsWith('.html')) {
      const updated = rewritePaths(fs.readFileSync(full, 'utf8'));
      fs.writeFileSync(full, updated, 'utf8');
    }
  }
}

walkHtml(OUT);

// Update site.js in dist-pages to read static bootstrap.json
const siteJsPath = path.join(OUT, 'js', 'site.js');
let siteJs = fs.readFileSync(siteJsPath, 'utf8');
siteJs = siteJs.replace('/api/public/bootstrap', `${BASE_PATH}/data/bootstrap.json`);
fs.writeFileSync(siteJsPath, siteJs, 'utf8');

// Add .nojekyll so GitHub Pages serves everything cleanly
fs.writeFileSync(path.join(OUT, '.nojekyll'), '');
console.log('Built static GitHub Pages bundle in dist-pages/');
