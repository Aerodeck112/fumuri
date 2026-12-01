// FUMURI - build frontend. Rezultatul (src/assets) este static: pe hosting NU ruleaza Node.js.
//   npm run build   |   npm run watch
import { build, context } from 'esbuild';
import { createHash } from 'node:crypto';
import { cpSync, mkdirSync, rmSync, readFileSync, readdirSync, statSync, writeFileSync, existsSync } from 'node:fs';
import { dirname, join, relative } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = dirname(fileURLToPath(import.meta.url));
const out = join(root, '..', 'src', 'assets');
const watch = process.argv.includes('--watch');

rmSync(join(out, 'chunks'), { recursive: true, force: true });
mkdirSync(join(out, 'fonts'), { recursive: true });
mkdirSync(join(out, 'img'), { recursive: true });

// Fonturi gazduite local (fara cereri catre terti): doar subseturile latin + latin-ext.
const fonts = [
  ['@fontsource-variable/jost/files/jost-latin-wght-normal.woff2'],
  ['@fontsource-variable/jost/files/jost-latin-ext-wght-normal.woff2'],
  ['@fontsource-variable/big-shoulders-display/files/big-shoulders-display-latin-wght-normal.woff2'],
  ['@fontsource-variable/big-shoulders-display/files/big-shoulders-display-latin-ext-wght-normal.woff2'],
];
for (const [f] of fonts) {
  cpSync(join(root, 'node_modules', f), join(out, 'fonts', f.split('/').pop()));
}
cpSync(join(root, 'static', 'img'), join(out, 'img'), { recursive: true });

const common = {
  bundle: true,
  minify: true,
  sourcemap: false,
  target: ['es2020', 'chrome90', 'firefox90', 'safari14'],
  logLevel: 'info',
  legalComments: 'none',
};
const jobs = [
  { ...common, entryPoints: [join(root, 'js', 'app.js')], outdir: out, format: 'esm', splitting: true, entryNames: '[name]', chunkNames: 'chunks/[name]-[hash]' },
  { ...common, entryPoints: [join(root, 'js', 'admin.js')], outfile: join(out, 'admin.js'), format: 'esm' },
  { ...common, entryPoints: [join(root, 'css', 'app.css')], outfile: join(out, 'app.css'), external: ['*.woff2', '*.svg', '*.png'] },
  { ...common, entryPoints: [join(root, 'css', 'admin.css')], outfile: join(out, 'admin.css'), external: ['*.woff2', '*.svg', '*.png'] },
].filter((j) => existsSync(j.entryPoints[0]));

function manifest() {
  const m = {};
  const walk = (dir) => {
    for (const f of readdirSync(dir)) {
      const p = join(dir, f);
      if (statSync(p).isDirectory()) walk(p);
      else if (f !== 'manifest.json') m[relative(out, p).replace(/\\/g, '/')] = createHash('sha1').update(readFileSync(p)).digest('hex').slice(0, 10);
    }
  };
  walk(out);
  writeFileSync(join(out, 'manifest.json'), JSON.stringify(m, null, 1));
}

if (watch) {
  for (const j of jobs) {
    const ctx = await context({ ...j, minify: false, plugins: [{ name: 'manifest', setup(b) { b.onEnd(manifest); } }] });
    await ctx.watch();
  }
  console.log('watching…');
} else {
  await Promise.all(jobs.map((j) => build(j)));
  manifest();
  console.log('assets built →', out);
}
