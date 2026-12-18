import fullConfig from './vite.config';

export default {
	...fullConfig,
	root: 'relative',
	base: './',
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
