import path from 'node:path';
import { defineConfig } from 'vitest/config';

export default defineConfig({
	resolve: {
		alias: {
			'@': path.resolve(import.meta.dirname, 'src-ui'),
		},
	},
	test: {
		environment: 'jsdom',
		globals: true,
		setupFiles: [ './src-ui/test/setup.ts' ],
		include: [ 'src-ui/**/*.{test,spec}.{ts,tsx}' ],
		css: false,
	},
});
