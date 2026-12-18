import fullConfig from './vite.config';

export default {
	...fullConfig,
	root: 'https',
	base: 'https://cdn.example.com/x/',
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
