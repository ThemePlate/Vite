# Upgrade guide

## From 2.x to 3.0

> Draft: this section is incomplete until v3.0.0 is tagged.

### Requirements

- PHP 8.2 or later.
- WordPress 6.5 or later.
- `themeplate/enqueue` `^3` and `themeplate/resource` `^3`.
- For maintainers only (require-dev): `themeplate/tester` `^3`.
- The Vite plugin, the npm package `vite-plugin-themeplate`, is versioned separately from
  `themeplate/vite`.

### Behaviour changes

#### `script()` enqueues the CSS its chunks import

- Affects: production builds whose script chunks import CSS, in 2.0 to 2.3.
- If not migrated: nothing fails. In 2.0 to 2.3, `script()` registered the CSS files listed
  for the script's own chunk under an empty handle (the handle prefix alone, if one is set),
  did not enqueue them, and skipped the CSS of the chunks it imports. Now every CSS file
  reached through the script's chunk and the chunks it imports is registered under its own
  handle, derived from the file's path (so it differs between a public base URL and none),
  and enqueued when the script is an entry. CSS that is
  the output of another entry is left to that entry.
- Migrate: if your theme loads that CSS by another route, such as its own
  `wp_enqueue_style()` call, remove that route so the file is not loaded a second time.
- Also in: v2.4.0

#### Production asset URLs follow the public base and `outDir`

- Affects: production builds whose Vite `base` is not `/` followed by `outDir`, such as
  `base: '/wp-content/themes/my-theme/dist/'` with `outDir: 'dist'`, in two cases:
  - 2.3.0, with a public base URL as the second argument of `Project`;
  - 2.0 to 2.2, with `''` or `'/'` as the second argument of `Project`.
- If not migrated: nothing fails, but the URLs change.
  - With a public base URL, asset URLs are that URL, then `outDir`, then the file. In 2.3.0
    they were that URL, then Vite's `base`, then the file, so a `base` that holds the theme
    path, as below, repeated it.
  - With `''` or `'/'`, asset URLs are Vite's `base` as a root-relative path, then the
    file. In 2.0 to 2.2 they were `/`, then `outDir`, then the file.

  ```php
  // base: '/wp-content/themes/theme/dist/', outDir: 'dist'
  ( new Project( $dir, 'https://example.com/wp-content/themes/theme' ) )->path( 'src/app.js' );
  // 2.3.0: https://example.com/wp-content/themes/theme/wp-content/themes/theme/dist/assets/app-[hash].js
  // 3.0:   https://example.com/wp-content/themes/theme/dist/assets/app-[hash].js

  ( new Project( $dir, '' ) )->path( 'src/app.js' );
  // 2.0 to 2.2: /dist/assets/app-[hash].js
  // 3.0:        /wp-content/themes/theme/dist/assets/app-[hash].js
  ```

- Migrate: pass the public URL of the directory given as the first argument, and remove
  any workaround for the repeated path. Without a public base, set Vite's `base` to the URL
  path where `outDir` is deployed. The README's "Public base URL" section describes both.
- Also in: v2.4.0
