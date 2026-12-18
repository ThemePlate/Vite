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

### Breaking changes

#### `Asset::create()`, `Data::create()` and the build files take exact types

- Affects: code that calls `ThemePlate\Vite\Asset::create()` or `ThemePlate\Vite\Data::create()`,
  and sites whose `vite.themeplate.json` or `.vite/manifest.json` holds a value of another
  type than Vite and `vite-plugin-themeplate` write, for example from a hand edit or another
  tool.
- If not migrated: a `TypeError` where 2.x converted the value, for example `1` to `'1'`, or
  `1` or `'1'` to `true`. It applies to a scalar of another type, and in `create()` also to an
  object with `__toString()` given for a string field:
  - `Asset::create()` and each manifest entry: `file`, `name` and `src` must be strings
    (`src` may be `null`), and `isEntry` and `isDynamicEntry` booleans. In the manifest, each
    item of `imports` and `css` must be a string.
  - `Data::create()` and `vite.themeplate.json`: `baseUrl` and `outDir` must be strings, and
    `isBuild` a boolean. In the file, each item of `entries` and each value of `entryNames`
    must be a string.

  A wrong scalar field throws from `create()`, or from `new Project()` when it is read from a
  file. A wrong item in `entries`, `imports` or `css` throws from `script()` in a production
  build, and a wrong `entryNames` value from `Config::entry()` and from `script()` given that
  entry name. A field above that is missing or `null` keeps its default, as in 2.x. Files that
  Vite and `vite-plugin-themeplate` write are unaffected.
- Migrate: pass values of these types, and let Vite and the plugin write the build files
  instead of editing them:

  ```php
  // 2.x
  Asset::create( array( 'file' => $file, 'isEntry' => 1 ) );
  // 3.0
  Asset::create( array( 'file' => (string) $file, 'isEntry' => true ) );
  ```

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
  - With `''` or `'/'` and a Vite `base` that is a path, asset URLs are that `base` as a
    root-relative path, then the file. In 2.0 to 2.2 they were `/`, then `outDir`, then the
    file. For a `base` that is a URL, see the next entry.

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

#### Production asset URLs use a URL `base` as it is

- Affects: production builds whose Vite `base` starts with `http://`, `https://` or `//`,
  such as a CDN URL, with `''` or `'/'` as the second argument of `Project`. A `base` with
  another scheme, such as `ftp://`, keeps the 2.4.0 form.
- If not migrated: nothing fails, but the URLs change with no code change. Entry URLs from
  `path()`, and the URLs of the CSS that `script()` registers for an entry's imports, are
  that `base`, then the file, which WordPress does not prefix. Before, they were paths that
  WordPress prefixed with the site URL:
  - 2.4.0 gave `/`, then the `base` without its leading slashes, then the file, for the
    script and the CSS;
  - 2.3.0 gave that for the script, and `/`, then `outDir`, then the file for the CSS;
  - 2.0 to 2.2 gave `/`, then `outDir`, then the file.

  ```php
  // base: 'https://cdn.example.com/x/', outDir: 'dist'
  ( new Project( $dir ) )->path( 'src/app.js' );
  // 2.4.0: /https://cdn.example.com/x/assets/app-[hash].js
  // 3.0:   https://cdn.example.com/x/assets/app-[hash].js

  // base: '//cdn.example.com/x/', outDir: 'dist'
  ( new Project( $dir ) )->path( 'src/app.js' );
  // 2.4.0: /cdn.example.com/x/assets/app-[hash].js
  // 3.0:   //cdn.example.com/x/assets/app-[hash].js
  ```

  With a `//` base, the handle of each CSS file that `script()` registers for an entry's
  imports also differs from 2.4.0's, since it is derived from that URL. With an `http://` or
  `https://` base it is the same as in 2.4.0. For handles before 2.4.0, see "`script()`
  enqueues the CSS its chunks import" above. A subclass of `Project` that overrides `style()`
  is no longer called for these CSS files.
- Migrate: with a `//` base, change code that refers to the handle of such a CSS file to
  the new handle. A subclass that overrides `style()` to change how styles are registered
  needs to handle these CSS files another way.

#### An entry named `0` has the handle `'0'` when given by its source path

- Affects: builds with a Vite input named `0`, such as `input: { 0: 'src/main.js' }`, whose
  entry is registered by its source path with `script()` or `style()`.
- If not migrated: nothing fails, but that entry's handle changes from the md5 of its source
  path to `'0'`, after any prefix set with `Config::prefix()`. Every 2.x release gave
  `script()` the md5 handle. Code that refers to the old handle, such as a dependency list,
  `wp_add_inline_script()` or a `script_loader_tag` filter, stops matching. Registering the
  entry by its name, `'0'`, gave `'0'` before and still does.
- Migrate: refer to the entry as `'0'`, with the prefix in front if one is set.
