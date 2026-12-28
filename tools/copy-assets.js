// Copies the few third-party files the page needs into public/build.
const fs = require('fs');
const path = require('path');

const root = path.join(__dirname, '..');
const files = {
  'requirejs/require.js': 'require.js',
  '@fontsource-variable/grenze-gotisch/files/grenze-gotisch-latin-wght-normal.woff2': 'fonts/grenze-gotisch.woff2',
  '@fontsource/grenze/files/grenze-latin-400-normal.woff2': 'fonts/grenze-400.woff2',
  '@fontsource/grenze/files/grenze-latin-600-normal.woff2': 'fonts/grenze-600.woff2',
};

fs.mkdirSync(path.join(root, 'public/build/fonts'), { recursive: true });
for (const [from, to] of Object.entries(files)) {
  fs.copyFileSync(path.join(root, 'node_modules', from), path.join(root, 'public/build', to));
}
