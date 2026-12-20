import { copyFile, mkdir, readFile, readdir, writeFile } from 'node:fs/promises';

const entry = await readFile('api/public/index.php', 'utf8');
const localPath = '$apiDirectory = dirname(__DIR__);';
if (!entry.includes(localPath)) throw new Error('Check the API directory in api/public/index.php before deploying.');

await mkdir('soul500-api/src', { recursive: true });
for (const file of await readdir('api/src')) {
  if (file.endsWith('.php')) await copyFile('api/src/' + file, 'soul500-api/src/' + file);
}

await mkdir('dist/api', { recursive: true });
await copyFile('api/public/.htaccess', 'dist/api/.htaccess');
await writeFile('dist/api/index.php', entry.replace(localPath,
  "$apiDirectory = dirname(__DIR__, 2) . '/soul500-api';"));
