<?php

/**
 * @package ThemePlate
 */

declare(strict_types=1);

namespace Tests;

use ThemePlate\Vite\Config;

class ConfigTest extends AbstractTester {
	protected Config $config;

	protected function setUp(): void {
		parent::setUp();

		$this->config = new Config( $this->rootDir() );
	}

	/** @return array<string, array{0: string, 1: bool}> */
	public static function for_test_entry_name(): array {
		// phpcs:disable WordPress.Arrays.MultipleStatementAlignment.DoubleArrowNotAligned
		return array(
			'with known name' => array(
				'sub',
				true,
			),
			'with unknown name' => array(
				'shared',
				false,
			),
			'with bad name' => array(
				'',
				false,
			),
		);
		// phpcs:enable WordPress.Arrays.MultipleStatementAlignment.DoubleArrowNotAligned
	}

	protected function do_assert_entry_name( string $name, bool $is_known ): void {
		if ( $is_known ) {
			$this->assertNotEmpty( $this->config->entry( $name ) );
		} else {
			$this->assertEmpty( $this->config->entry( $name ) );
		}
	}

	/**
	 * @dataProvider for_test_entry_name
	 */
	public function test_build_entry_name( string $name, bool $is_known ): void {
		$this->do_assert_entry_name( $name, $is_known );
	}

	/**
	 * @dataProvider for_test_entry_name
	 */
	public function test_dev_entry_name( string $name, bool $is_known ): void {
		$this->do_assert_entry_name( $name, $is_known );
	}

	/**
	 * @dataProvider for_test_entry_name
	 */
	public function test_unnamed_entry_name( string $name ): void {
		$this->do_assert_entry_name( $name, false );
	}

	/** @return array<string, array{0: string, 1: bool}> */
	public static function for_test_name_entry(): array {
		// phpcs:disable WordPress.Arrays.MultipleStatementAlignment.DoubleArrowNotAligned
		return array(
			'with known asset' => array(
				'../src/main.css',
				true,
			),
			'with bad asset' => array(
				'../src/bad.css',
				false,
			),
			'with unknown asset' => array(
				'../src/test.css',
				false,
			),
		);
		// phpcs:enable WordPress.Arrays.MultipleStatementAlignment.DoubleArrowNotAligned
	}

	protected function do_assert_name_entry( string $asset, bool $is_known ): void {
		if ( $is_known ) {
			$this->assertNotEmpty( $this->config->name( $asset ) );
		} else {
			$this->assertEmpty( $this->config->name( $asset ) );
		}
	}

	/**
	 * @dataProvider for_test_name_entry
	 */
	public function test_build_name_entry( string $asset, bool $is_known ): void {
		$this->do_assert_name_entry( $asset, $is_known );
	}

	/**
	 * @dataProvider for_test_name_entry
	 */
	public function test_dev_name_entry( string $asset, bool $is_known ): void {
		$this->do_assert_name_entry( $asset, $is_known );
	}

	/**
	 * @dataProvider for_test_name_entry
	 */
	public function test_unnamed_name_entry( string $asset ): void {
		$this->do_assert_name_entry( $asset, false );
	}

	protected function do_assert_handle( string $asset, bool $is_known ): void {
		if ( $is_known ) {
			$this->assertNotEmpty( $this->config->handle( $asset ) );
		} else {
			$this->assertEmpty( $this->config->handle( $asset ) );
		}
	}

	/**
	 * @dataProvider for_test_entry_name
	 * @dataProvider for_test_name_entry
	 */
	public function test_build_handle( string $asset, bool $is_known ): void {
		$this->do_assert_handle( $asset, $is_known );
	}

	/**
	 * @dataProvider for_test_entry_name
	 * @dataProvider for_test_name_entry
	 */
	public function test_dev_handle( string $asset, bool $is_known ): void {
		$this->do_assert_handle( $asset, $is_known );
	}

	/**
	 * @dataProvider for_test_entry_name
	 */
	public function test_unnamed_handle_random_strings( string $asset ): void {
		$this->do_assert_handle( $asset, false );
	}

	/**
	 * @dataProvider for_test_name_entry
	 */
	public function test_unnamed_handle_by_entry( string $asset, bool $is_known ): void {
		$this->do_assert_handle( $asset, $is_known );
	}

	public function test_numeric_entry_name_is_a_string(): void {
		$this->assertSame( '404', $this->config->name( '../src/main.js' ) );
		$this->assertSame( '404', $this->config->handle( '../src/main.js' ) );
	}

	public function test_zero_entry_name_is_a_string(): void {
		$this->assertSame( '0', $this->config->name( '../src/main.js' ) );
	}

	public function test_zero_entry_name_is_the_handle_of_its_source(): void {
		$this->assertSame( '0', $this->config->handle( '../src/main.js' ) );
	}

	public function test_zero_entry_name_is_its_own_handle(): void {
		$this->assertSame( '0', $this->config->handle( '0' ) );
	}

	public function test_zero_other_entry_name_is_unchanged(): void {
		$this->assertSame( '00', $this->config->name( '../src/sub.js' ) );
		$this->assertSame( '00', $this->config->handle( '../src/sub.js' ) );
		$this->assertSame( '00', $this->config->handle( '00' ) );
	}
}
