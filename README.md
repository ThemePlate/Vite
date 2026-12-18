# ThemePlate Vite

Upgrading from 2.x? See [UPGRADE.md](UPGRADE.md).

## Usage

`composer require themeplate/vite`

### functions.php

```php
use ThemePlate\Vite\Project;

$vite = new Project( get_stylesheet_directory(), get_stylesheet_directory_uri() );

// $vite->config->prefix( 'custom-' );

add_action( 'wp_enqueue_scripts', function() use ( $vite ) {
	$vite->style( 'main-style' );
	$vite->script( 'main-script' );
	$vite->action();
} );

add_action( 'enqueue_block_editor_assets', function() use ( $vite ) {
	$vite->style( 'editor-style' );
	$vite->script( 'editor-script' );
	$vite->action();
} );
```

### Public base URL

The second argument of `Project` is the public URL of the directory passed first. With it, production asset URLs are that URL, then the build's `outDir`, then the file, wherever the build ran: inside the WordPress install or outside it.

Without it, when Vite's resolved `base` is a path, asset URLs are that `base` as root-relative paths, which WordPress prefixes with `site_url()`. That can fail even for a build run inside the install, as in Bedrock, where `site_url()` differs from `home_url()`. It can work for a build run outside the install when Vite's `base` matches where `outDir` is deployed.

When Vite's `base` is a URL starting with `http://`, `https://` or `//`, such as a CDN, asset URLs without the second argument are that `base`, then the file, which WordPress does not prefix. A `'./'` or empty `base` gives asset URLs of `/./` followed by the file, which WordPress prefixes as above. So with such a `base`, pass the second argument, unless `outDir` is served at WordPress's base URL.

Vite's own URLs in the built files, such as CSS `url()` and dynamic-import preloads, always follow Vite's `base`. So for a production build run outside the WordPress install, set `base` in the Vite config to either:

- `'./'`, together with the theme URI as the second argument, as above; or
- the URL path where `outDir` is deployed, such as `/wp-content/themes/my-theme/dist/`.
