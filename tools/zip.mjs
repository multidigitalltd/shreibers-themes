/**
 * Package the theme as one installable zip in dist/. Run `npm run build` first.
 */
import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';

const root = path.resolve(path.dirname(new URL(import.meta.url).pathname), '..');
const slug = 'shreiber-theme';
const version = fs.readFileSync(path.join(root, 'theme', slug, 'style.css'), 'utf8').match(/Version:\s*([\d.]+)/)[1];
const out = path.join(root, 'dist', `${slug}-${version}.zip`);

fs.mkdirSync(path.dirname(out), { recursive: true });
fs.rmSync(out, { force: true });
execFileSync('zip', ['-rq', out, slug, '-x', `${slug}/assets/src/*`, '-x', '*.DS_Store'], {
  cwd: path.join(root, 'theme'),
  stdio: 'inherit',
});
console.log(`${path.relative(root, out)}  ${(fs.statSync(out).size / 1024).toFixed(1)} KB`);
