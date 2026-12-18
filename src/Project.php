<?php

/**
 * Straight-forward Vite integration for WordPress
 *
 * @package ThemePlate
 * @since   0.1.0
 */

declare(strict_types=1);

namespace ThemePlate\Vite;

use ThemePlate\Enqueue\CustomData;
use ThemePlate\Resource\Handler;

readonly class Project {

	public Config $config;
	public Manifest $manifest;
	public CustomData $custom_data;
	public Handler $res_handler;
	/** @var non-empty-string */
	public string $public_base;

	public const CLIENT_HANDLE = '@vite/client';


	public function __construct( string $root_directory, string $public_base = '' ) {

		$this->config   = new Config( $root_directory );
		$this->manifest = new Manifest( $this->config );

		$this->custom_data = new CustomData();
		$this->res_handler = new Handler();
		$this->public_base = trailingslashit( $public_base );

	}


	/** @return non-empty-string */
	protected function public_path( string $file ): string {

		if ( ! $this->development() ) {
			return $this->public_base . $file;
		}

		return trailingslashit( $this->config->data['urls']['local'][0] ) . $file;

	}


	public function development(): bool {

		return ! $this->config->data['isBuild'];

	}


	public function action(): void {

		if ( $this->development() ) {
			// phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
			wp_enqueue_script( self::CLIENT_HANDLE, $this->public_path( self::CLIENT_HANDLE ), array(), null, false );
			$this->custom_data->script( self::CLIENT_HANDLE, array( 'type' => 'module' ) );
			$this->res_handler->script( self::CLIENT_HANDLE, 'modulepreload' );
		}

		$this->custom_data->action();
		add_action( 'wp_head', array( $this->res_handler, 'action' ), 2 );

	}


	/** @return non-empty-string */
	public function path( string $name, bool $uri = true ): string {

		if ( ! $this->development() ) {
			$asset = $this->manifest->asset( $name );

			if ( null !== $asset ) {
				if ( $uri && $this->has_url_base() ) {
					return $this->url_on_base( $asset['file'] );
				}

				$name = $this->manifest_path( $asset['file'], $uri );
			}
		}

		return $uri ? $this->public_path( $name ) : ( $this->config->root . $name );

	}


	/**
	 * Path of a manifest output file, relative to the public base when `$uri`.
	 *
	 * A public base URL is the URL of the root directory, so the file is under `outDir`;
	 * the default public base `/` is the site root, so the file is under Vite's `base`,
	 * or is the full URL when that `base` is one.
	 */
	protected function manifest_path( string $file, bool $uri = true ): string {

		if ( $uri && $this->has_url_base() ) {
			return $this->url_on_base( $file );
		}

		return $this->manifest->path( $file, $uri && '/' === $this->public_base );

	}


	/** @return non-empty-string */
	private function url_on_base( string $file ): string {

		return trailingslashit( $this->config->data['baseUrl'] ) . $file;

	}


	/**
	 * Whether production URLs are on Vite's `base`, as a URL that WordPress prints as is.
	 *
	 * The pattern is the one `WP_Scripts` and `WP_Styles` use to leave a src unprefixed.
	 */
	private function has_url_base(): bool {

		return '/' === $this->public_base && 1 === preg_match( '|^(https?:)?//|', $this->config->data['baseUrl'] );

	}


	/** @return array{non-empty-string, non-empty-string, string} */
	protected function handle_path_entry( string $src ): array {

		$handle = $this->config->handle( $src );
		$entry  = $this->config->entry( $src );

		if ( $handle !== $src ) {
			$entry = $src;
		}

		if ( '' === $handle ) {
			$handle = md5( $src );
		}

		$path = $this->path( $entry );

		return array( $this->config->prefix() . $handle, $path, $entry );

	}


	/**
	 * @param string[] $deps
	 * @param array{
	 *     media?: string,
	 *     loader?: array<string, mixed>,
	 *     resource?: array<string, bool|string>,
	 * } $args
	 */
	public function style( string $src, array $deps = array(), array $args = array() ): string {

		return $this->register_style( $src, $deps, $args );

	}


	/**
	 * Registers a style as `style()` does, at `$url` when given instead of the URL of `$src`.
	 *
	 * @param string[] $deps
	 * @param array{
	 *     media?: string,
	 *     loader?: array<string, mixed>,
	 *     resource?: array<string, bool|string>,
	 * } $args
	 */
	private function register_style( string $src, array $deps = array(), array $args = array(), ?string $url = null ): string {

		[ $handle, $path, $entry ] = $this->handle_path_entry( $src );

		$path     = $url ?? $path;
		$media    = $args['media'] ?? 'all';
		$loader   = $args['loader'] ?? array();
		$resource = $args['resource'] ?? array();

		// phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
		wp_register_style( $handle, $path, $deps, null, $media );
		$this->custom_data->style( $handle, $loader );
		$this->res_handler->style( $handle, 'preload', $resource );

		if ( in_array( $entry, $this->config->data['entries'], true ) ) {
			wp_enqueue_style( $handle );
		}

		return $handle;

	}


	/**
	 * @param string[] $deps
	 * @param array{
	 *     in_footer?: bool,
	 *     loader?: array<string, mixed>,
	 *     resource?: array<string, bool|string>,
	 * } $args
	 */
	public function script( string $src, array $deps = array(), array $args = array() ): string {

		if ( $this->development() ) {
			$deps[] = self::CLIENT_HANDLE;
		}

		if ( array() === $args ) {
			$args = array(
				'in_footer' => true,
			);
		}

		$loader   = array( 'type' => 'module' );
		$resource = array();

		if ( isset( $args['loader'] ) ) {
			$loader = array_merge( $args['loader'], $loader );

			unset( $args['loader'] );
		}

		if ( isset( $args['resource'] ) ) {
			$resource = $args['resource'];

			unset( $args['resource'] );
		}

		[ $handle, $path, $entry ] = $this->handle_path_entry( $src );

		// phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
		wp_register_script( $handle, $path, $deps, null, $args );
		$this->custom_data->script( $handle, $loader );
		$this->res_handler->script( $handle, 'modulepreload', $resource );
		$this->chunk( $entry );

		if ( in_array( $entry, $this->config->data['entries'], true ) ) {
			wp_enqueue_script( $handle );
		}

		return $handle;

	}


	protected function chunk( string $src ): void {

		if ( $this->development() ) {
			return;
		}

		$entries = $this->config->data['entries'];
		$enqueue = in_array( $src, $entries, true );
		$visited = array();
		$styles  = array();

		$this->collect_css( $src, $visited, $styles );

		foreach ( $entries as $entry ) {
			unset( $styles[ $this->manifest->asset( $entry )['file'] ?? '' ] );
		}

		foreach ( $styles as $file ) {
			$path   = $this->manifest_path( $file );
			$handle = $this->has_url_base() ? $this->register_style( $path, url: $path ) : $this->style( $path );

			if ( $enqueue ) {
				wp_enqueue_style( $handle );
			}
		}

	}


	/**
	 * @param array<string, true>   $visited
	 * @param array<string, string> $styles
	 */
	private function collect_css( string $name, array &$visited, array &$styles ): void {

		if ( isset( $visited[ $name ] ) ) {
			return;
		}

		$visited[ $name ] = true;
		$asset            = $this->manifest->asset( $name );

		foreach ( $asset['imports'] ?? array() as $import ) {
			$this->collect_css( $import, $visited, $styles );
		}

		foreach ( $asset['css'] ?? array() as $file ) {
			$styles[ $file ] ??= $file;
		}

	}

}
