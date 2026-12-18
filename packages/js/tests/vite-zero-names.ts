import fullConfig from './vite.config';

export default {
	...fullConfig,
	root: 'zero',
	build: {
		...fullConfig.build,
		emptyOutDir: true,
		rollupOptions: {
			input: {
				0: 'src/main.js',
				'00': 'src/sub.js',
			},
		},
	},
};
