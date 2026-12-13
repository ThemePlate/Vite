import fullConfig from './vite.config';

export default {
	...fullConfig,
	root: 'imported',
	build: {
		...fullConfig.build,
		emptyOutDir: true,
		rollupOptions: {
			input: {
				app: 'src/imports/app.js',
			},
		},
	},
};
