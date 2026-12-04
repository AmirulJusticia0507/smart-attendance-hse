import { cpSync, mkdirSync, rmSync } from 'node:fs';
import { resolve } from 'node:path';

const publicDirectory = resolve('public');
const outputDirectory = resolve('.vercel-static');
const publicFiles = [
    'build',
    'icons',
    'favicon.ico',
    'manifest.webmanifest',
    'robots.txt',
    'sw.js',
];

rmSync(outputDirectory, { recursive: true, force: true });
mkdirSync(outputDirectory, { recursive: true });

for (const file of publicFiles) {
    cpSync(resolve(publicDirectory, file), resolve(outputDirectory, file), {
        recursive: true,
    });
}
