#!/usr/bin/env node
/**
 * release-theme.js
 *
 * Build & package the theme into a production-ready zip.
 * No external dependencies - uses the system `zip` command.
 *
 * Usage:
 *   node release-theme.js
 *
 * Output:
 *   releases/padangkita-{version}.zip
 */
import { execSync } from 'node:child_process';
import { readFileSync, mkdirSync, existsSync, rmSync, statSync, cpSync } from 'node:fs';
import { relative, sep, join } from 'node:path';
import { tmpdir } from 'node:os';
import { resolve } from 'node:path';

// Config

const THEME_DIR  = resolve(import.meta.dirname);
const THEME_SLUG = 'padangkita';

const pkg     = JSON.parse(readFileSync(resolve(THEME_DIR, 'package.json'), 'utf8'));
const VERSION = pkg.version;

const RELEASES_DIR = resolve(THEME_DIR, 'releases');
const ZIP_NAME     = `${THEME_SLUG}-${VERSION}.zip`;
const ZIP_PATH     = resolve(RELEASES_DIR, ZIP_NAME);

/**
 * Patterns to EXCLUDE from the zip (passed to `zip -x`).
 * Everything here is dev-only and must NOT ship to production.
 */
const EXCLUDE = [
  // Dev marker
  '.development.php',

  // Git / CI
  '.git/*',
  '.github/*',

  // Editor / IDE
  '.vscode/*',
  '.idea/*',

  // Temp / cache
  '.tmp/*',
  '.temp/*',

  // Node
  'node_modules/*',
  'package.json',
  'package-lock.json',
  'pnpm-lock.yaml',
  'yarn.lock',

  // TypeScript / Vite
  'tsconfig.json',
  'tsconfig.*.json',
  'vite.config.*',

  // Source (pre-compiled)
  'src/*',
  'scripts/*',

  // Composer dev files
  'composer.json',
  'composer.lock',

  // QA & docs
  'phpcs.xml.dist',
  'phpcs.xml',
  '.phpcs.xml.dist',
  'README.md',
  'CHANGELOG.md',

  // Vite internal manifest
  // 'dist/.vite/*', includes

  // Release output
  'releases/*',
  'tests/*',
  'release-theme.js',

  // Misc
  '.gitignore',
  '.DS_Store',
  'Thumbs.db',
  '*.log',
];

// Helpers

function run(cmd, label) {
  console.log(`\n${label}...`);
  console.log(`   $ ${cmd}`);
  execSync(cmd, { cwd: THEME_DIR, stdio: 'inherit' });
  console.log(`   ${label} done.`);
}

function formatSize(bytes) {
  if (bytes < 1024) return `${bytes} B`;
  const kb = bytes / 1024;
  if (kb < 1024) return `${kb.toFixed(1)} KB`;
  return `${(kb / 1024).toFixed(2)} MB`;
}

// Steps

console.log('');
console.log('==========================================');
console.log(`  Releasing ${THEME_SLUG} v${VERSION}`);
console.log('==========================================');

// Needed for the build: icons, vite, etc.
run('npm ci', 'Install npm dependencies');

// Prebuild triggers icons:generate, then vite build + copy-select2
run('npm run build', 'Build production assets');

run(
  'composer install --prefer-dist --no-progress --no-interaction --no-dev --optimize-autoloader',
  'Install Composer dependencies (production)',
);

mkdirSync(RELEASES_DIR, { recursive: true });

if (existsSync(ZIP_PATH)) {
  rmSync(ZIP_PATH);
  console.log(`\nRemoved existing ${ZIP_NAME}`);
}

// Stage under the theme slug so the zip root is `padangkita/` whatever
// the checkout directory is called.
console.log(`\nCreating ${ZIP_NAME}...`);

const stageDir = join(tmpdir(), 'padangkita-release-stage');
const stagedTheme = resolve(stageDir, THEME_SLUG);
rmSync(stageDir, { recursive: true, force: true });
mkdirSync(stagedTheme, { recursive: true });

const excluded = (rel) => EXCLUDE.some((pattern) => {
  if (pattern.endsWith('/*')) {
    const dir = pattern.slice(0, -2);
    return rel === dir || rel.startsWith(dir + '/');
  }
  if (pattern.startsWith('*.')) {
    return rel.endsWith(pattern.slice(1));
  }
  return rel === pattern;
});

cpSync(THEME_DIR, stagedTheme, {
  recursive: true,
  filter: (src) => {
    const rel = relative(THEME_DIR, src).split(sep).join('/');
    return rel === '' || !excluded(rel);
  },
});

execSync(`zip -r "${ZIP_PATH}" "${THEME_SLUG}/"`, { cwd: stageDir, stdio: 'inherit' });
rmSync(stageDir, { recursive: true, force: true });

const zipSize = formatSize(statSync(ZIP_PATH).size);

console.log('');
console.log(`   Created ${ZIP_NAME} (${zipSize})`);
console.log(`   ${ZIP_PATH}`);
console.log('');
console.log('==========================================');
console.log('  Release complete!');
console.log('==========================================');
console.log('');
