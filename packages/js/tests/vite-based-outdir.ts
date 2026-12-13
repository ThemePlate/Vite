import fullConfig from './vite.config';

export default {
	...fullConfig,
	root: 'based',
	base: '/wp-content/themes/theme/dist/',
	build: {
		...fullConfig.build,
		outDir: 'dist',
		emptyOutDir: true,
		rollupOptions: {
			input: {
				app: 'src/imports/app.js',
			},
		},
	},
};
