import { cp } from 'node:fs/promises';
import { basename, resolve } from 'node:path';
import { defineConfig, mergeConfig } from 'vite';
import baseConfig from './vite.config.js';

const themeAssets = resolve(import.meta.dirname, 'wordpress/theme/emyuzian/assets');
const publicAssets = resolve(import.meta.dirname, 'public');

export default mergeConfig(baseConfig, defineConfig({
  base: './',
  build: {
    outDir: themeAssets,
    assetsDir: 'build',
    manifest: 'build/manifest.json',
    copyPublicDir: false,
    rolldownOptions: { input: 'src/wordpress.js' },
  },
  experimental: {
    renderBuiltUrl(filename, { hostType, type }) {
      if (hostType === 'css' && type === 'public') {
        return `../static/${filename}`;
      }
      return { relative: true };
    },
  },
  plugins: [{
    name: 'wordpress-static-assets',
    async writeBundle() {
      await cp(publicAssets, resolve(themeAssets, 'static'), {
        recursive: true,
        filter: (path) => basename(path) !== '.DS_Store',
      });
    },
  }],
}));
