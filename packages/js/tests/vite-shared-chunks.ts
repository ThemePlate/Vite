import fullConfig from './vite.config';

export default {
	...fullConfig,
	root: 'shared',
	build: {
		...fullConfig.build,
		emptyOutDir: true,
		rollupOptions: {
			input: {
				one: 'src/imports/one.js',
				two: 'src/imports/two.js',
			},
			output: {
				manualChunks: ( id: string ) => {
					if ( id.endsWith( '/imports/base.js' ) ) {
						return 'base';
					}

					if ( id.endsWith( '/imports/common.js' ) ) {
						return 'common';
					}
				},
			},
		},
	},
};
