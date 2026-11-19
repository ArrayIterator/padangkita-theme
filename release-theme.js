#!/usr/bin/env node
/**
 * release-theme.js
 *
 * Build & package the theme into a production-ready zip.
 * No external dependencies — uses the system `zip` command.
 *
 * Usage:
 *   node release-theme.js
 *
 * Output:
 *   releases/padangkita-{version}.zip
 */
import { execSync } from 'node:child_process';
import { readFileSync, mkdirSync, existsSync, rmSync, statSync } from 'node:fs';
import { resolve } from 'node:path';

// ---------------------------------------------------------------------------
// Config
// ---------------------------------------------------------------------------

const THEME_DIR  = resolve(import.meta.dirname);
const THEME_SLUG = 'padangkita';

/** Read version from package.json */
const pkg     = JSON.parse(readFileSync(resolve(THEME_DIR, 'package.json'), 'utf8'));
const VERSION = pkg.version;

/** Where the zip ends up */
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
  'release-theme.js',

  // Misc
  '.gitignore',
  '.DS_Store',
  'Thumbs.db',
  '*.log',
];

// ---------------------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------------------

function run(cmd, label) {
  console.log(`\n⏳ ${label}…`);
  console.log(`   $ ${cmd}`);
  execSync(cmd, { cwd: THEME_DIR, stdio: 'inherit' });
  console.log(`   ✅ ${label} done.`);
}

function formatSize(bytes) {
  if (bytes < 1024) return `${bytes} B`;
  const kb = bytes / 1024;
  if (kb < 1024) return `${kb.toFixed(1)} KB`;
  return `${(kb / 1024).toFixed(2)} MB`;
}

// ---------------------------------------------------------------------------
// Steps
// ---------------------------------------------------------------------------

console.log('');
console.log('══════════════════════════════════════════');
console.log(`  📦  Releasing ${THEME_SLUG} v${VERSION}`);
console.log('══════════════════════════════════════════');

// 1. Install npm deps (needed for the build: icons, vite, etc.)
run('npm ci', 'Install npm dependencies');

// 2. Production build (prebuild triggers icons:generate, then vite build + copy-select2)
run('npm run build', 'Build production assets');

// 3. Composer install (production only — no dev deps)
run(
  'composer install --prefer-dist --no-progress --no-interaction --no-dev --optimize-autoloader',
  'Install Composer dependencies (production)',
);

// 4. Create releases/ dir
mkdirSync(RELEASES_DIR, { recursive: true });

// Remove old zip with same name if it exists
if (existsSync(ZIP_PATH)) {
  rmSync(ZIP_PATH);
  console.log(`\n🗑️  Removed existing ${ZIP_NAME}`);
}

// 5. Create the zip
//    We cd into the parent of the theme dir so the zip root is `padangkita/`.
console.log(`\n⏳ Creating ${ZIP_NAME}…`);

const parentDir = resolve(THEME_DIR, '..');
const excludeFlags = EXCLUDE.map((p) => `"${THEME_SLUG}/${p}"`).join(' ');

execSync(
  `zip -r "${ZIP_PATH}" "${THEME_SLUG}/" -x ${excludeFlags}`,
  { cwd: parentDir, stdio: 'inherit' },
);

const zipSize = formatSize(statSync(ZIP_PATH).size);

console.log('');
console.log(`   ✅ Created ${ZIP_NAME} (${zipSize})`);
console.log(`   📂 ${ZIP_PATH}`);
console.log('');
console.log('══════════════════════════════════════════');
console.log('  🎉  Release complete!');
console.log('══════════════════════════════════════════');
console.log('');
