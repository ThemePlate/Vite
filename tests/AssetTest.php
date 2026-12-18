<?php

/**
 * @package ThemePlate
 */

declare(strict_types=1);

namespace Tests;

use PHPUnit\Framework\TestCase;
use ThemePlate\Vite\Asset;

class AssetTest extends TestCase {
	public const DEFAULTS = array(
		'file'           => '',
		'name'           => '',
		'isEntry'        => false,
		'isDynamicEntry' => false,
		'src'            => null,
		'imports'        => null,
		'dynamicImports' => null,
		'css'            => null,
	);

	/** @return array<string, array{0: array<mixed>, 1: array<mixed>}> */
	public static function for_test_create(): array {
		// phpcs:disable WordPress.Arrays.MultipleStatementAlignment.DoubleArrowNotAligned
		return array(
			'with empty value' => array(
				array(),
				self::DEFAULTS,
			),
			'with missing keys' => array(
				array(
					'isEntry' => false,
					'isDynamicEntry' => false,
				),
				self::DEFAULTS,
			),
			'with bad keys' => array(
				array(
					'unknown' => true,
					'fail' => false,
				),
				self::DEFAULTS,
			),
		);
		// phpcs:enable WordPress.Arrays.MultipleStatementAlignment.DoubleArrowNotAligned
	}

	/**
	 * @param array<mixed> $data
	 * @param array<mixed> $expected
	 *
	 * @dataProvider for_test_create
	 */
	public function test_create( array $data, array $expected ): void {
		$data = Asset::create( $data );

		$this->assertEquals( $expected, (array) $data );
	}

	/** @return array<string, array{0: string, 1: mixed, 2: string}> */
	public static function for_test_create_with_wrong_type(): array {
		return array(
			'int file'           => array( 'file', 1, '#1 ($file) must be of type string, int given' ),
			'int name'           => array( 'name', 404, '#2 ($name) must be of type string, int given' ),
			'string isEntry'     => array( 'isEntry', '1', '#3 ($isEntry) must be of type bool, string given' ),
			'int isDynamicEntry' => array( 'isDynamicEntry', 0, '#4 ($isDynamicEntry) must be of type bool, int given' ),
			'float src'          => array( 'src', 1.5, '#5 ($src) must be of type ?string, float given' ),
		);
	}

	/** @dataProvider for_test_create_with_wrong_type */
	public function test_create_with_wrong_type( string $key, mixed $value, string $message ): void {
		$this->expectException( \TypeError::class );
		$this->expectExceptionMessage( $message );

		Asset::create( array( $key => $value ) );
	}
}
