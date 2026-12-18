#!/bin/bash

set -euo pipefail

cd $( dirname ${BASH_SOURCE[0]:-$0} )

BANNER=true ../node_modules/.bin/vite build --emptyOutDir
../node_modules/.bin/vite build --emptyOutDir

# The plugin must reject a config with no input; a dev server that starts instead is stopped by the timeout.
if output=$( timeout 60 ../node_modules/.bin/vite --config vite-no-input.config.ts 2>&1 ); then
	echo >&2 'vite-no-input.config.ts: the dev server started without an input'
	exit 1
fi

if ! grep -q 'You must supply options.input to rollup' <<< "$output"; then
	echo >&2 "$output"
	echo >&2 'vite-no-input.config.ts: expected the missing input error'
	exit 1
fi

../node_modules/.bin/vite build --config vite-unnamed-entries.ts
../node_modules/.bin/vite build --config vite-custom-outdir.ts
../node_modules/.bin/vite build --config vite-imported-css.ts
../node_modules/.bin/vite build --config vite-shared-chunks.ts
../node_modules/.bin/vite build --config vite-based-outdir.ts
../node_modules/.bin/vite build --config vite-numeric-names.ts
../node_modules/.bin/vite build --config vite-zero-names.ts
../node_modules/.bin/vite build --config vite-https-base.ts
../node_modules/.bin/vite build --config vite-protocol-base.ts
../node_modules/.bin/vite build --config vite-relative-base.ts
# ../node_modules/.bin/vite dev &
