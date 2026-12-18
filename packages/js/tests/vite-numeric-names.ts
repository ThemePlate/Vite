import fullConfig from './vite.config';

export default {
	...fullConfig,
	root: 'numeric',
	build: {
		...fullConfig.build,
		emptyOutDir: true,
		rollupOptions: {
			input: {
				404: 'src/main.js',
			},
		},
	},
};
