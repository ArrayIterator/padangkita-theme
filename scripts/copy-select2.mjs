import { copyFile, mkdir } from 'node:fs/promises';
import { dirname, resolve } from 'node:path';

const source = resolve('node_modules/select2/dist/js/select2.full.min.js');
const license = resolve('node_modules/select2/LICENSE.md');
const destination = resolve('dist/vendor/select2.full.min.js');

await mkdir(dirname(destination), { recursive: true });
await copyFile(source, destination);
await copyFile(license, resolve('dist/vendor/LICENSE.select2.md'));
