<?php

/**
 * @package ThemePlate
 */

declare(strict_types=1);

namespace Tests;

use ThemePlate\Vite\Project;
use function Brain\Monkey\Functions\expect;
use function Brain\Monkey\Functions\when;

class ProjectTest extends AbstractTester {
	protected Project $vite;
	protected string $root;

	/** @var array<int, array{string, array<int, mixed>}> */
	protected array $calls = array();


	protected function setUp(): void {
		parent::setUp();

		$root = $this->rootDir();
		$base = self::BASE_URL;

		if ( str_ends_with( $root, '-banner' ) ) {
			$base = $root;
		}

		$this->vite = new Project( $root, $base );
	}

	protected function tearDown(): void {
		$this->vite->config->prefix( '' );

		parent::tearDown();
	}

	protected function record_calls(): void {
		$functions = array( 'wp_register_script', 'wp_enqueue_script', 'wp_register_style', 'wp_enqueue_style' );

		foreach ( $functions as $function ) {
			when( $function )->alias(
				function ( ...$args ) use ( $function ): bool {
					$this->calls[] = array( $function, array_values( $args ) );

					return true;
				}
			);
		}
	}

	/** @return array<int, mixed> */
	protected function recorded( string $wp_function, int $index = 0 ): array {
		$calls = array_filter( $this->calls, fn( array $call ): bool => $wp_function === $call[0] );

		return array_values( array_map( fn( array $call ): mixed => $call[1][ $index ] ?? null, $calls ) );
	}

	public function test_build_mode_register_only_non_entry_gets_own_handle(): void {
		$this->record_calls();

		$handle = $this->vite->script( '../src/views/foo.js' );

		$this->assertSame( '07930d0df05f92bc2a64cec9ebd5ea66', $handle );
		$this->assertSame( array( $handle ), $this->recorded( 'wp_register_script' ) );
		$this->assertSame( array(), $this->recorded( 'wp_enqueue_script' ) );
		$this->assertNotSame( $handle, $this->vite->script( '../src/shared.js' ) );
		$this->assertNotSame( $handle, $this->vite->style( '../src/test.css' ) );
	}

	public function test_imported_css_of_entry_is_enqueued_once(): void {
		$this->record_calls();

		$this->assertSame( 'app', $this->vite->script( '../src/imports/app.js' ) );
		$this->assertSame( array( '258f66890d5cadc3862684056567939f' ), $this->recorded( 'wp_register_style' ) );
		$this->assertSame( array( self::BASE_URL . '/assets/app-6knr8Tro.css' ), $this->recorded( 'wp_register_style', 1 ) );
		$this->assertSame( array( '258f66890d5cadc3862684056567939f' ), $this->recorded( 'wp_enqueue_style' ) );
		$this->assertSame( array( 'app' ), $this->recorded( 'wp_enqueue_script' ) );
	}

	public function test_numeric_entry_name_is_the_script_handle(): void {
		$this->record_calls();

		$this->assertSame( '404', $this->vite->script( '../src/main.js' ) );
		$this->assertSame( array( '404' ), $this->recorded( 'wp_register_script' ) );
		$this->assertSame( array( '404' ), $this->recorded( 'wp_enqueue_script' ) );
	}

	public function test_zero_entry_name_is_the_script_handle_of_its_source(): void {
		$this->record_calls();

		$this->assertSame( '0', $this->vite->script( '../src/main.js' ) );
		$this->assertSame( array( '0' ), $this->recorded( 'wp_register_script' ) );
		$this->assertSame( array( '0' ), $this->recorded( 'wp_enqueue_script' ) );
		$this->assertSame( array( '58a5e8396bfe93a3282a000abdecd0e0' ), $this->recorded( 'wp_enqueue_style' ) );
	}

	public function test_zero_entry_name_is_its_own_script_handle(): void {
		$this->record_calls();

		$this->assertSame( '0', $this->vite->script( '0' ) );
		$this->assertSame( array( '0' ), $this->recorded( 'wp_register_script' ) );
		$this->assertSame( array( '0' ), $this->recorded( 'wp_enqueue_script' ) );
		$this->assertSame( array( '58a5e8396bfe93a3282a000abdecd0e0' ), $this->recorded( 'wp_enqueue_style' ) );
	}

	public function test_zero_entry_name_is_the_style_handle_of_its_source(): void {
		$this->record_calls();

		$this->assertSame( '0', $this->vite->style( '../src/main.js' ) );
		$this->assertSame( array( '0' ), $this->recorded( 'wp_register_style' ) );
		$this->assertSame( array( '0' ), $this->recorded( 'wp_enqueue_style' ) );
	}

	public function test_zero_entry_name_is_prefixed(): void {
		$this->record_calls();
		$this->vite->config->prefix( 'custom-' );

		$this->assertSame( 'custom-0', $this->vite->script( '../src/main.js' ) );
		$this->assertSame( array( 'custom-0' ), $this->recorded( 'wp_enqueue_script' ) );
	}

	public function test_shared_chunk_css_is_enqueued_before_entry_css(): void {
		$this->record_calls();

		$this->vite->script( '../src/imports/one.js' );

		$expected = array(
			'787c182ff7ae212f65f1c95bbf07e488',
			'85864d601e01d1e43248dea8b89dc5e8',
			'7c444947d0d15c6801c21831f8214589',
		);

		$this->assertSame( $expected, $this->recorded( 'wp_register_style' ) );
		$this->assertSame(
			array(
				self::BASE_URL . '/assets/base-Y7RBTkwM.css',
				self::BASE_URL . '/assets/common-tJdJZKX5.css',
				self::BASE_URL . '/assets/one-BsSNDuDy.css',
			),
			$this->recorded( 'wp_register_style', 1 )
		);
		$this->assertSame( $expected, $this->recorded( 'wp_enqueue_style' ) );
	}

	public function test_shared_chunk_css_has_one_handle_across_entries(): void {
		$this->record_calls();

		$this->vite->script( '../src/imports/one.js' );

		$one = $this->recorded( 'wp_enqueue_style' );

		$this->calls = array();

		$this->vite->script( '../src/imports/two.js' );

		$expected = array(
			'787c182ff7ae212f65f1c95bbf07e488',
			'85864d601e01d1e43248dea8b89dc5e8',
		);

		$this->assertSame( $expected, array_slice( $one, 0, 2 ) );
		$this->assertSame( $expected, $this->recorded( 'wp_register_style' ) );
		$this->assertSame( $expected, $this->recorded( 'wp_enqueue_style' ) );
		$this->assertSame( array( 'two' ), $this->recorded( 'wp_enqueue_script' ) );
	}

	public function test_shared_register_only_css_is_not_enqueued(): void {
		$this->record_calls();

		$handle = $this->vite->script( '../src/imports/lazy.js' );

		$this->assertSame( '864db58370b7847be8d979a15b496f2f', $handle );
		$this->assertSame( array( '8aaa6839f46f2c67dcc6117fa5721386' ), $this->recorded( 'wp_register_style' ) );
		$this->assertSame( array(), $this->recorded( 'wp_enqueue_style' ) );
		$this->assertSame( array(), $this->recorded( 'wp_enqueue_script' ) );
	}

	public function test_imported_prefixed_handles_are_not_prefix_only(): void {
		$this->record_calls();
		$this->vite->config->prefix( 'custom-' );

		$this->vite->script( '../src/imports/app.js' );

		$this->assertSame( array( 'custom-app' ), $this->recorded( 'wp_register_script' ) );
		$this->assertSame( array( 'custom-258f66890d5cadc3862684056567939f' ), $this->recorded( 'wp_register_style' ) );
		$this->assertSame( array( 'custom-258f66890d5cadc3862684056567939f' ), $this->recorded( 'wp_enqueue_style' ) );
	}

	public function test_build_mode_prefixed_non_entry_handle_is_not_prefix_only(): void {
		$this->record_calls();
		$this->vite->config->prefix( 'custom-' );

		$this->assertSame( 'custom-07930d0df05f92bc2a64cec9ebd5ea66', $this->vite->script( '../src/views/foo.js' ) );
		$this->assertSame( 'custom-2305824bc99559dca0bf81cd06f374d6', $this->vite->style( '../src/test.css' ) );
		$this->assertSame(
			array( 'custom-07930d0df05f92bc2a64cec9ebd5ea66' ),
			$this->recorded( 'wp_register_script' )
		);
		$this->assertSame(
			array( 'custom-2305824bc99559dca0bf81cd06f374d6' ),
			$this->recorded( 'wp_register_style' )
		);
	}

	public function test_dev_mode_script_registers_no_css(): void {
		$this->record_calls();

		$this->assertSame( 'script', $this->vite->script( '../src/main.js' ) );
		$this->assertSame( '07930d0df05f92bc2a64cec9ebd5ea66', $this->vite->script( '../src/views/foo.js' ) );
		$this->assertSame( array( 'script', '07930d0df05f92bc2a64cec9ebd5ea66' ), $this->recorded( 'wp_register_script' ) );
		$this->assertSame( array( array( Project::CLIENT_HANDLE ), array( Project::CLIENT_HANDLE ) ), $this->recorded( 'wp_register_script', 2 ) );
		$this->assertSame( array( 'script' ), $this->recorded( 'wp_enqueue_script' ) );
		$this->assertSame( array(), $this->recorded( 'wp_register_style' ) );
		$this->assertSame( array(), $this->recorded( 'wp_enqueue_style' ) );
	}

	public function test_dev_mode_prefixed_non_entry_handle_is_not_prefix_only(): void {
		$this->record_calls();
		$this->vite->config->prefix( 'custom-' );

		$this->assertSame( 'custom-07930d0df05f92bc2a64cec9ebd5ea66', $this->vite->script( '../src/views/foo.js' ) );
		$this->assertSame( 'custom-2305824bc99559dca0bf81cd06f374d6', $this->vite->style( '../src/test.css' ) );
		$this->assertSame(
			array( 'custom-07930d0df05f92bc2a64cec9ebd5ea66' ),
			$this->recorded( 'wp_register_script' )
		);
		$this->assertSame(
			array( 'custom-2305824bc99559dca0bf81cd06f374d6' ),
			$this->recorded( 'wp_register_style' )
		);
	}

	public function test_dev_mode_action_enqueues_vite_client(): void {
		$this->record_calls();

		$this->vite->action();

		$this->assertSame( array( Project::CLIENT_HANDLE ), $this->recorded( 'wp_enqueue_script' ) );
		$this->assertSame( array( 'http://localhost:5173/@vite/client' ), $this->recorded( 'wp_enqueue_script', 1 ) );
	}

	public function test_based_css_url_with_public_base_is_built_from_out_dir(): void {
		$this->record_calls();

		$this->vite->script( '../src/imports/app.js' );

		$this->assertSame(
			array( self::BASE_URL . '/dist/assets/app-dQmXMnIy.js' ),
			$this->recorded( 'wp_register_script', 1 )
		);
		$this->assertSame(
			array( self::BASE_URL . '/dist/assets/app-6knr8Tro.css' ),
			$this->recorded( 'wp_register_style', 1 )
		);
		$this->assertSame( array( '7c59035101dccb4cdca5e9499ac8d525' ), $this->recorded( 'wp_enqueue_style' ) );
	}

	public function test_based_css_url_with_default_base_is_built_from_base_url(): void {
		$this->record_calls();

		$vite = new Project( $this->rootDir() );

		$vite->script( '../src/imports/app.js' );

		$this->assertSame(
			array( '/wp-content/themes/theme/dist/assets/app-dQmXMnIy.js' ),
			$this->recorded( 'wp_register_script', 1 )
		);
		$this->assertSame(
			array( '/wp-content/themes/theme/dist/assets/app-6knr8Tro.css' ),
			$this->recorded( 'wp_register_style', 1 )
		);
		$this->assertSame( array( '63c86caff69b6cce8548265f97e43744' ), $this->recorded( 'wp_enqueue_style' ) );
	}

	/** @return array<string, array{0: string, 1: string}> */
	public static function for_based_entry_url(): array {
		return array(
			'theme URI'               => array(
				self::BASE_URL . '/wp-content/themes/theme',
				self::BASE_URL . '/wp-content/themes/theme/dist/assets/app-dQmXMnIy.js',
			),
			'extra leading segments'  => array(
				self::BASE_URL . '/wp/wp-content/themes/theme',
				self::BASE_URL . '/wp/wp-content/themes/theme/dist/assets/app-dQmXMnIy.js',
			),
			'default (from base URL)' => array(
				'',
				'/wp-content/themes/theme/dist/assets/app-dQmXMnIy.js',
			),
		);
	}

	/**
	 * @dataProvider for_based_entry_url
	 */
	public function test_based_entry_url( string $public_base, string $expected ): void {
		$vite = new Project( $this->rootDir(), $public_base );

		$this->assertSame( $expected, $vite->path( '../src/imports/app.js' ) );
		$this->assertSame( trailingslashit( $this->rootDir() ) . 'dist/assets/app-dQmXMnIy.js', $vite->path( '../src/imports/app.js', false ) );
	}

	/** @return array<string, array{0: string, 1: string}> */
	public static function for_outdir_entry_url(): array {
		return array(
			'theme URI'                   => array(
				self::BASE_URL . '/wp-content/themes/theme',
				self::BASE_URL . '/wp-content/themes/theme/custom/assets/script-EE9v7gcn.js',
			),
			'last segment equals out dir' => array(
				self::BASE_URL . '/wp-content/themes/custom',
				self::BASE_URL . '/wp-content/themes/custom/custom/assets/script-EE9v7gcn.js',
			),
			'default (from base URL)'     => array(
				'',
				'/custom/assets/script-EE9v7gcn.js',
			),
		);
	}

	/**
	 * @dataProvider for_outdir_entry_url
	 */
	public function test_outdir_entry_url( string $public_base, string $expected ): void {
		$vite = new Project( $this->rootDir(), $public_base );

		$this->assertSame( $expected, $vite->path( '../src/main.js' ) );
		$this->assertSame( trailingslashit( $this->rootDir() ) . 'custom/assets/script-EE9v7gcn.js', $vite->path( '../src/main.js', false ) );
	}

	/** @return array<string, array{0: string, 1: string, 2: string}> */
	public static function for_imported_css_url(): array {
		return array(
			'theme URI'               => array(
				self::BASE_URL . '/wp-content/themes/theme',
				self::BASE_URL . '/wp-content/themes/theme/assets/app-6knr8Tro.css',
				self::BASE_URL . '/wp-content/themes/theme/assets/app-dQmXMnIy.js',
			),
			'default (from base URL)' => array(
				'',
				'/assets/app-6knr8Tro.css',
				'/assets/app-dQmXMnIy.js',
			),
		);
	}

	/**
	 * @dataProvider for_imported_css_url
	 */
	public function test_imported_css_url( string $public_base, string $css, string $script ): void {
		$this->record_calls();

		$vite = new Project( $this->rootDir(), $public_base );

		$vite->script( '../src/imports/app.js' );

		$this->assertSame( array( $script ), $this->recorded( 'wp_register_script', 1 ) );
		$this->assertSame( array( $css ), $this->recorded( 'wp_register_style', 1 ) );
		$this->assertSame( array( '258f66890d5cadc3862684056567939f' ), $this->recorded( 'wp_enqueue_style' ) );
	}

	public function test_based_imported_css_url_with_theme_uri_has_theme_path_once(): void {
		$this->record_calls();

		$vite = new Project( $this->rootDir(), self::BASE_URL . '/wp-content/themes/theme' );

		$vite->script( '../src/imports/app.js' );

		$this->assertSame(
			array( self::BASE_URL . '/wp-content/themes/theme/dist/assets/app-dQmXMnIy.js' ),
			$this->recorded( 'wp_register_script', 1 )
		);
		$this->assertSame(
			array( self::BASE_URL . '/wp-content/themes/theme/dist/assets/app-6knr8Tro.css' ),
			$this->recorded( 'wp_register_style', 1 )
		);
		$this->assertSame( array( '7c59035101dccb4cdca5e9499ac8d525' ), $this->recorded( 'wp_enqueue_style' ) );
	}

	/** @return array<string, array{0: string, 1: string}> */
	public static function for_https_entry_url(): array {
		return array(
			'no public base'    => array( '', 'https://cdn.example.com/x/assets/app-dQmXMnIy.js' ),
			'slash public base' => array( '/', 'https://cdn.example.com/x/assets/app-dQmXMnIy.js' ),
			'theme URI'         => array(
				self::BASE_URL . '/wp-content/themes/theme',
				self::BASE_URL . '/wp-content/themes/theme/dist/assets/app-dQmXMnIy.js',
			),
		);
	}

	/**
	 * @dataProvider for_https_entry_url
	 */
	public function test_https_entry_url( string $public_base, string $expected ): void {
		$vite = new Project( $this->rootDir(), $public_base );

		$this->assertSame( $expected, $vite->path( '../src/imports/app.js' ) );
		$this->assertSame( trailingslashit( $this->rootDir() ) . 'dist/assets/app-dQmXMnIy.js', $vite->path( '../src/imports/app.js', false ) );
	}

	/** @return array<string, array{0: string, 1: string}> */
	public static function for_protocol_entry_url(): array {
		return array(
			'no public base'    => array( '', '//cdn.example.com/x/assets/app-dQmXMnIy.js' ),
			'slash public base' => array( '/', '//cdn.example.com/x/assets/app-dQmXMnIy.js' ),
			'theme URI'         => array(
				self::BASE_URL . '/wp-content/themes/theme',
				self::BASE_URL . '/wp-content/themes/theme/dist/assets/app-dQmXMnIy.js',
			),
		);
	}

	/**
	 * @dataProvider for_protocol_entry_url
	 */
	public function test_protocol_entry_url( string $public_base, string $expected ): void {
		$vite = new Project( $this->rootDir(), $public_base );

		$this->assertSame( $expected, $vite->path( '../src/imports/app.js' ) );
		$this->assertSame( trailingslashit( $this->rootDir() ) . 'dist/assets/app-dQmXMnIy.js', $vite->path( '../src/imports/app.js', false ) );
	}

	/** @return array<string, array{0: string, 1: string, 2: string, 3: string}> */
	public static function for_https_imported_css_url(): array {
		return array(
			'no public base'    => array(
				'',
				'https://cdn.example.com/x/assets/app-6knr8Tro.css',
				'https://cdn.example.com/x/assets/app-dQmXMnIy.js',
				'b4d0b7e9c1bffc6e9399509f41e2744a',
			),
			'slash public base' => array(
				'/',
				'https://cdn.example.com/x/assets/app-6knr8Tro.css',
				'https://cdn.example.com/x/assets/app-dQmXMnIy.js',
				'b4d0b7e9c1bffc6e9399509f41e2744a',
			),
			'theme URI'         => array(
				self::BASE_URL . '/wp-content/themes/theme',
				self::BASE_URL . '/wp-content/themes/theme/dist/assets/app-6knr8Tro.css',
				self::BASE_URL . '/wp-content/themes/theme/dist/assets/app-dQmXMnIy.js',
				'7c59035101dccb4cdca5e9499ac8d525',
			),
		);
	}

	/**
	 * @dataProvider for_https_imported_css_url
	 */
	public function test_https_imported_css_url( string $public_base, string $css, string $script, string $css_handle ): void {
		$this->record_calls();

		$vite = new Project( $this->rootDir(), $public_base );

		$vite->script( '../src/imports/app.js' );

		$this->assertSame( array( $script ), $this->recorded( 'wp_register_script', 1 ) );
		$this->assertSame( array( $css ), $this->recorded( 'wp_register_style', 1 ) );
		$this->assertSame( array( $css_handle ), $this->recorded( 'wp_register_style' ) );
		$this->assertSame( array( $css_handle ), $this->recorded( 'wp_enqueue_style' ) );
	}

	/** @return array<string, array{0: string, 1: string, 2: string, 3: string}> */
	public static function for_protocol_imported_css_url(): array {
		return array(
			'no public base'    => array(
				'',
				'//cdn.example.com/x/assets/app-6knr8Tro.css',
				'//cdn.example.com/x/assets/app-dQmXMnIy.js',
				'945f35b8c34f7554bd7ba7614824a77d',
			),
			'slash public base' => array(
				'/',
				'//cdn.example.com/x/assets/app-6knr8Tro.css',
				'//cdn.example.com/x/assets/app-dQmXMnIy.js',
				'945f35b8c34f7554bd7ba7614824a77d',
			),
			'theme URI'         => array(
				self::BASE_URL . '/wp-content/themes/theme',
				self::BASE_URL . '/wp-content/themes/theme/dist/assets/app-6knr8Tro.css',
				self::BASE_URL . '/wp-content/themes/theme/dist/assets/app-dQmXMnIy.js',
				'7c59035101dccb4cdca5e9499ac8d525',
			),
		);
	}

	/**
	 * @dataProvider for_protocol_imported_css_url
	 */
	public function test_protocol_imported_css_url( string $public_base, string $css, string $script, string $css_handle ): void {
		$this->record_calls();

		$vite = new Project( $this->rootDir(), $public_base );

		$vite->script( '../src/imports/app.js' );

		$this->assertSame( array( $script ), $this->recorded( 'wp_register_script', 1 ) );
		$this->assertSame( array( $css ), $this->recorded( 'wp_register_style', 1 ) );
		$this->assertSame( array( $css_handle ), $this->recorded( 'wp_register_style' ) );
		$this->assertSame( array( $css_handle ), $this->recorded( 'wp_enqueue_style' ) );
	}

	/** @return array<string, array{0: string, 1: string, 2: string}> */
	public static function for_relative_entry_and_css_url(): array {
		return array(
			'no public base'    => array( '', '/./assets/app-dQmXMnIy.js', '/./assets/app-6knr8Tro.css' ),
			'slash public base' => array( '/', '/./assets/app-dQmXMnIy.js', '/./assets/app-6knr8Tro.css' ),
			'theme URI'         => array(
				self::BASE_URL . '/wp-content/themes/theme',
				self::BASE_URL . '/wp-content/themes/theme/dist/assets/app-dQmXMnIy.js',
				self::BASE_URL . '/wp-content/themes/theme/dist/assets/app-6knr8Tro.css',
			),
		);
	}

	/**
	 * @dataProvider for_relative_entry_and_css_url
	 */
	public function test_relative_entry_and_css_url( string $public_base, string $script, string $css ): void {
		$this->record_calls();

		$vite = new Project( $this->rootDir(), $public_base );

		$vite->script( '../src/imports/app.js' );

		$this->assertSame( $script, $vite->path( '../src/imports/app.js' ) );
		$this->assertSame( trailingslashit( $this->rootDir() ) . 'dist/assets/app-dQmXMnIy.js', $vite->path( '../src/imports/app.js', false ) );
		$this->assertSame( array( $script ), $this->recorded( 'wp_register_script', 1 ) );
		$this->assertSame( array( $css ), $this->recorded( 'wp_register_style', 1 ) );
	}

	/** @return array<string, array{0: string, 1: string, 2: string}> */
	public static function for_https_direct_url(): array {
		return array(
			'URL on the Vite base, no public base'    => array( '', 'https://cdn.example.com/x/other.css', '/https://cdn.example.com/x/other.css' ),
			'URL on the Vite base, slash public base' => array( '/', 'https://cdn.example.com/x/other.css', '/https://cdn.example.com/x/other.css' ),
			'other URL, no public base'               => array( '', 'https://fonts.example.com/a.css', '/https://fonts.example.com/a.css' ),
			'protocol-relative URL, no public base'   => array( '', '//fonts.example.com/a.css', '///fonts.example.com/a.css' ),
			'URL on the Vite base, theme URI'         => array(
				self::BASE_URL . '/wp-content/themes/theme',
				'https://cdn.example.com/x/other.css',
				self::BASE_URL . '/wp-content/themes/theme/https://cdn.example.com/x/other.css',
			),
		);
	}

	/**
	 * @dataProvider for_https_direct_url
	 */
	public function test_https_direct_url( string $public_base, string $src, string $expected ): void {
		$this->record_calls();

		$vite = new Project( $this->rootDir(), $public_base );

		$this->assertSame( md5( $src ), $vite->style( $src ) );
		$this->assertSame( $expected, $vite->path( $src ) );
		$this->assertSame( array( $expected ), $this->recorded( 'wp_register_style', 1 ) );
	}

	/** @return array<string, array{0: string, 1: string, 2: string, 3: string}> */
	public static function for_build_scheme_base_url(): array {
		return array(
			'http, no public base'    => array(
				'http://cdn.example.com/x/',
				'',
				'http://cdn.example.com/x/assets/app.js',
				'http://cdn.example.com/x/assets/app.css',
			),
			'http, slash public base' => array(
				'http://cdn.example.com/x/',
				'/',
				'http://cdn.example.com/x/assets/app.js',
				'http://cdn.example.com/x/assets/app.css',
			),
			'http, theme URI'         => array(
				'http://cdn.example.com/x/',
				self::BASE_URL . '/wp-content/themes/theme',
				self::BASE_URL . '/wp-content/themes/theme/dist/assets/app.js',
				self::BASE_URL . '/wp-content/themes/theme/dist/assets/app.css',
			),
			'ftp, no public base'     => array(
				'ftp://cdn.example.com/x/',
				'',
				'/ftp://cdn.example.com/x/assets/app.js',
				'/ftp://cdn.example.com/x/assets/app.css',
			),
			'ftp, slash public base'  => array(
				'ftp://cdn.example.com/x/',
				'/',
				'/ftp://cdn.example.com/x/assets/app.js',
				'/ftp://cdn.example.com/x/assets/app.css',
			),
			'ftp, theme URI'          => array(
				'ftp://cdn.example.com/x/',
				self::BASE_URL . '/wp-content/themes/theme',
				self::BASE_URL . '/wp-content/themes/theme/dist/assets/app.js',
				self::BASE_URL . '/wp-content/themes/theme/dist/assets/app.css',
			),
		);
	}

	/**
	 * @dataProvider for_build_scheme_base_url
	 */
	public function test_build_scheme_base_url( string $base_url, string $public_base, string $script, string $css ): void {
		$root = sys_get_temp_dir() . '/vite-scheme-base-' . uniqid();
		$data = array(
			'baseUrl'    => $base_url,
			'outDir'     => 'dist',
			'isBuild'    => true,
			'entries'    => array( 'src/app.js' ),
			'entryNames' => array( 'app' => 'src/app.js' ),
		);
		$main = array(
			'file'    => 'assets/app.js',
			'isEntry' => true,
			'css'     => array( 'assets/app.css' ),
		);

		// phpcs:disable WordPress.WP.AlternativeFunctions
		mkdir( $root . '/dist/.vite', 0777, true );
		file_put_contents( $root . '/vite.themeplate.json', (string) json_encode( $data ) );
		file_put_contents( $root . '/dist/.vite/manifest.json', (string) json_encode( array( 'src/app.js' => $main ) ) );
		// phpcs:enable WordPress.WP.AlternativeFunctions

		$this->record_calls();

		try {
			$vite = new Project( $root, $public_base );

			$vite->script( 'src/app.js' );

			$this->assertSame( $script, $vite->path( 'src/app.js' ) );
			$this->assertSame( $root . '/dist/assets/app.js', $vite->path( 'src/app.js', false ) );
			$this->assertSame( array( $script ), $this->recorded( 'wp_register_script', 1 ) );
			$this->assertSame( array( $css ), $this->recorded( 'wp_register_style', 1 ) );
		} finally {
			// phpcs:disable WordPress.WP.AlternativeFunctions
			unlink( $root . '/dist/.vite/manifest.json' );
			unlink( $root . '/vite.themeplate.json' );
			rmdir( $root . '/dist/.vite' );
			rmdir( $root . '/dist' );
			rmdir( $root );
			// phpcs:enable WordPress.WP.AlternativeFunctions
		}
	}

	public function test_dev_url_base_uses_the_dev_server(): void {
		$root = sys_get_temp_dir() . '/vite-dev-url-base-' . uniqid();
		$data = array(
			'baseUrl'    => 'https://cdn.example.com/x/',
			'isBuild'    => false,
			'urls'       => array(
				'local'   => array( 'http://localhost:5173/' ),
				'network' => array(),
			),
			'entries'    => array( 'src/app.js' ),
			'entryNames' => array( 'app' => 'src/app.js' ),
		);

		// phpcs:disable WordPress.WP.AlternativeFunctions
		mkdir( $root );
		file_put_contents( $root . '/vite.themeplate.json', (string) json_encode( $data ) );
		// phpcs:enable WordPress.WP.AlternativeFunctions

		$this->record_calls();

		try {
			$vite = new Project( $root );

			$vite->script( 'src/app.js' );

			$this->assertSame( 'http://localhost:5173/src/app.js', $vite->path( 'src/app.js' ) );
			$this->assertSame( array( 'http://localhost:5173/src/app.js' ), $this->recorded( 'wp_register_script', 1 ) );
			$this->assertSame( array(), $this->recorded( 'wp_register_style' ) );
		} finally {
			// phpcs:disable WordPress.WP.AlternativeFunctions
			unlink( $root . '/vite.themeplate.json' );
			rmdir( $root );
			// phpcs:enable WordPress.WP.AlternativeFunctions
		}
	}

	public function test_dev_mode_action_has_wanted_actions(): void {
		expect( 'wp_enqueue_script' )->once();

		$this->vite->action();
		$this->assertTrue( $this->vite->development() );
		$this->assertSame( 2, has_action( 'wp_head', 'ThemePlate\Resource\Handler->action()' ) );
	}

	public function test_build_mode_action_has_wanted_actions(): void {
		expect( 'wp_enqueue_script' )->never();

		$this->vite->action();
		$this->assertFalse( $this->vite->development() );
		$this->assertSame( 2, has_action( 'wp_head', 'ThemePlate\Resource\Handler->action()' ) );
	}

	/** @return array<string, array{0: string, 1: bool}> */
	public static function for_test_asset(): array {
		return array(
			'with known asset'   => array(
				'../src/main.css',
				true,
			),
			'with unknown asset' => array(
				'../src/test.css',
				false,
			),
		);
	}

	/**
	 * @dataProvider for_test_asset
	 */
	public function test_dev_mode_path( string $entry ): void {
		$parse = parse_url( $this->vite->path( $entry ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url

		$this->assertNotFalse( $parse );
		$this->assertArrayHasKey( 'scheme', $parse );
		$this->assertArrayHasKey( 'host', $parse );
		$this->assertNotEmpty( $parse['scheme'] ?? '' );
		$this->assertNotEmpty( $parse['host'] ?? '' );
		$this->assertNotSame( self::BASE_URL, $parse['scheme'] . '://' . $parse['host'] );
	}

	/**
	 * @dataProvider for_test_asset
	 */
	public function test_build_mode_path( string $entry, bool $is_known ): void {
		$path  = $this->vite->path( $entry );
		$parse = parse_url( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url

		$this->assertNotFalse( $parse );
		$this->assertArrayHasKey( 'scheme', $parse );
		$this->assertArrayHasKey( 'host', $parse );
		$this->assertNotEmpty( $parse['scheme'] ?? '' );
		$this->assertNotEmpty( $parse['host'] ?? '' );
		$this->assertSame( self::BASE_URL, $parse['scheme'] . '://' . $parse['host'] );

		$slashed = trailingslashit( self::BASE_URL );

		if ( $is_known ) {
			$this->assertNotSame( $slashed . $entry, $path );
		} else {
			$this->assertSame( $slashed . $entry, $path );
		}
	}

	/**
	 * @dataProvider for_test_asset
	 */
	public function test_dev_non_uri_path( string $entry ): void {
		$path = $this->vite->path( $entry, false );

		$slashed = trailingslashit( $this->vite->config->root );

		$this->assertSame( $slashed . $entry, $path );
	}

	/**
	 * @dataProvider for_test_asset
	 */
	public function test_build_non_uri_path( string $entry, bool $is_known ): void {
		$path = $this->vite->path( $entry, false );

		$slashed = trailingslashit( $this->vite->config->root );

		if ( $is_known ) {
			$this->assertNotSame( $slashed . $entry, $path );
		} else {
			$this->assertSame( $slashed . $entry, $path );
		}
	}

	public function test_dev_mode_enqueue_entry_chunk_with_imports_and_css(): void {
		expect( 'wp_register_script' )->once();
		expect( 'wp_enqueue_script' )->once();
		expect( 'wp_enqueue_style' )->never();

		$this->vite->script( '../src/main.js' );
		$this->expectNotToPerformAssertions();
	}

	/** @return array<string, array{0: bool}> */
	public static function for_script_and_style_order(): array {
		return array(
			'script then style' => array( true ),
			'style then script' => array( false ),
		);
	}

	/**
	 * @dataProvider for_script_and_style_order
	 */
	public function test_build_mode_enqueue_entry_chunk_with_imports_and_css( bool $script_first ): void {
		$this->record_calls();

		if ( $script_first ) {
			$this->vite->script( '../src/main.js' );
		}

		$this->vite->style( '../src/main.css', array( 'theme' ), array( 'media' => 'print' ) );

		if ( ! $script_first ) {
			$this->vite->script( '../src/main.js' );
		}

		$this->assertSame( array( 'script' ), $this->recorded( 'wp_register_script' ) );
		$this->assertSame( array( 'script' ), $this->recorded( 'wp_enqueue_script' ) );
		$this->assertSame( array( 'style' ), $this->recorded( 'wp_register_style' ) );
		$this->assertSame( array( array( 'theme' ) ), $this->recorded( 'wp_register_style', 2 ) );
		$this->assertSame( array( 'print' ), $this->recorded( 'wp_register_style', 4 ) );
		$this->assertSame( array( 'style' ), $this->recorded( 'wp_enqueue_style' ) );
	}

	public function test_dev_mode_register_and_enqueue_chunks(): void {
		expect( 'wp_register_script' )->once();
		expect( 'wp_enqueue_script' )->never();

		$this->vite->script( '../src/views/foo.js' );
		$this->expectNotToPerformAssertions();
	}

	public function test_build_mode_register_only_non_entry_chunk(): void {
		expect( 'wp_register_script' )->once();
		expect( 'wp_enqueue_script' )->never();

		$this->vite->script( '../src/views/foo.js' );
		$this->expectNotToPerformAssertions();
	}

	/** @return array<string, array{0: string, 1: bool}> */
	public static function for_build_banner_possibly(): array {
		return array(
			'with a css entry' => array(
				'../src/main.css',
				true,
			),
			'with a js entry'  => array(
				'../src/sub.js',
				true,
			),
			'with a non entry' => array(
				'../src/shared.js',
				false,
			),
		);
	}

	/**
	 * @dataProvider for_build_banner_possibly
	 */
	public function test_build_maybe_banner( string $entry, bool $has_banner ): void {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$content = file_get_contents( $this->vite->path( $entry ) );

		$this->assertIsString( $content );

		$position = strpos( $content, '/*! ThemePlate Vite' );

		if ( $has_banner ) {
			$this->assertSame( 0, $position );
		} else {
			$this->assertFalse( $position );
		}
	}

	/** @return array<string, array{0: array<string, mixed>, 1: array<string, mixed>, 2: string, 3: string}> */
	public static function for_build_files_with_wrong_type(): array {
		return array(
			'int in entries'       => array(
				array( 'entries' => array( 'src/app.js', 1 ) ),
				array(),
				'src/app.js',
				'Manifest::asset(): Argument #1 ($name) must be of type string, int given',
			),
			'int in imports'       => array(
				array(),
				array( 'imports' => array( 1 ) ),
				'src/app.js',
				'Project::collect_css(): Argument #1 ($name) must be of type string, int given',
			),
			'int in css'           => array(
				array(),
				array( 'css' => array( 1 ) ),
				'src/app.js',
				'Project::manifest_path(): Argument #1 ($file) must be of type string, int given',
			),
			'int entryNames value' => array(
				array( 'entryNames' => array( 'app' => 1 ) ),
				array(),
				'app',
				'Config::entry(): Return value must be of type string, int returned',
			),
		);
	}

	/**
	 * @param array<string, mixed> $config
	 * @param array<string, mixed> $asset
	 *
	 * @dataProvider for_build_files_with_wrong_type
	 */
	public function test_build_files_with_wrong_type( array $config, array $asset, string $src, string $message ): void {
		$root = sys_get_temp_dir() . '/vite-wrong-type-' . uniqid();
		$data = $config + array(
			'isBuild'    => true,
			'outDir'     => '',
			'entries'    => array( 'src/app.js' ),
			'entryNames' => array( 'app' => 'src/app.js' ),
		);
		$main = $asset + array(
			'file'    => 'assets/app.js',
			'isEntry' => true,
		);

		// phpcs:disable WordPress.WP.AlternativeFunctions
		mkdir( $root . '/.vite', 0777, true );
		file_put_contents( $root . '/vite.themeplate.json', (string) json_encode( $data ) );
		file_put_contents( $root . '/.vite/manifest.json', (string) json_encode( array( 'src/app.js' => $main ) ) );
		// phpcs:enable WordPress.WP.AlternativeFunctions

		$this->record_calls();
		$this->expectException( \TypeError::class );
		$this->expectExceptionMessage( $message );

		try {
			( new Project( $root ) )->script( $src );
		} finally {
			// phpcs:disable WordPress.WP.AlternativeFunctions
			unlink( $root . '/.vite/manifest.json' );
			unlink( $root . '/vite.themeplate.json' );
			rmdir( $root . '/.vite' );
			rmdir( $root );
			// phpcs:enable WordPress.WP.AlternativeFunctions
		}
	}
}
