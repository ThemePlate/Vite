<?php

/**
 * @package ThemePlate
 */

declare(strict_types=1);

namespace Tests;

use PHPUnit\Framework\TestCase;
use ThemePlate\Vite\Config;
use ThemePlate\Vite\Data;

class DataTest extends TestCase {

	/** @return array<string, array{0: array<mixed>, 1: array<mixed>}> */
	public static function for_test_create(): array {
		// phpcs:disable WordPress.Arrays.MultipleStatementAlignment.DoubleArrowNotAligned
		return array(
			'with empty value' => array(
				array(),
				Config::DEFAULTS,
			),
			'with missing keys' => array(
				array(
					'outDir' => 'dist',
					'isBuild' => true,
					'entries' => array(),
				),
				Config::DEFAULTS,
			),
			'with bad keys' => array(
				array(
					'unknown' => true,
					'fail' => false,
					'errors' => array(),
				),
				Config::DEFAULTS,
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
		$data = Data::create( $data );

		$this->assertEquals( $expected, (array) $data );
	}

	/** @return array<string, array{0: string, 1: mixed, 2: string}> */
	public static function for_test_create_with_wrong_type(): array {
		return array(
			'int baseUrl'    => array( 'baseUrl', 5, '#1 ($baseUrl) must be of type string, int given' ),
			'int outDir'     => array( 'outDir', 1, '#2 ($outDir) must be of type string, int given' ),
			'int isBuild'    => array( 'isBuild', 1, '#3 ($isBuild) must be of type bool, int given' ),
			'string isBuild' => array( 'isBuild', 'false', '#3 ($isBuild) must be of type bool, string given' ),
		);
	}

	/** @dataProvider for_test_create_with_wrong_type */
	public function test_create_with_wrong_type( string $key, mixed $value, string $message ): void {
		$this->expectException( \TypeError::class );
		$this->expectExceptionMessage( $message );

		Data::create( array( $key => $value ) );
	}
}
