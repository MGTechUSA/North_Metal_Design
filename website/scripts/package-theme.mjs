// Builds an installable theme zip: release/northmetal-<version>.zip
// Usage: npm run build && npm run zip
import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const themeDir = path.join(root, 'theme');
const css = fs.readFileSync(path.join(themeDir, 'northmetal/style.css'), 'utf8');
const version = (css.match(/^\s*Version:\s*(.+)$/m) || [, 'dev'])[1].trim();

if (!fs.existsSync(path.join(themeDir, 'northmetal/assets/dist/.vite/manifest.json'))) {
  console.error('Missing build. Run "npm run build" first.');
  process.exit(1);
}

const outDir = path.join(root, 'release');
fs.mkdirSync(outDir, { recursive: true });
const out = path.join(outDir, `northmetal-${version}.zip`);
if (fs.existsSync(out)) fs.unlinkSync(out);

execFileSync('zip', ['-r', '-q', '-X', out, 'northmetal',
  '-x', '*.DS_Store', '-x', '*/.git*', '-x', '*.map', '-x', '*/node_modules/*'], { cwd: themeDir, stdio: 'inherit' });

const kb = Math.round(fs.statSync(out).size / 1024);
console.log(`Theme package: ${path.relative(root, out)} (${kb} KB)`);
