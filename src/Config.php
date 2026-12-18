<?php

/**
 * @package ThemePlate
 * @since   0.1.0
 */

declare(strict_types=1);

namespace ThemePlate\Vite;

/**
 * @phpstan-type DataArray array{
 *     baseUrl: string,
 *     outDir: string,
 *     isBuild: bool,
 *     urls: array{
 *         local: string[],
 *         network: string[],
 *     },
 *     entries: string[],
 *     entryNames: array<string, string>,
 * }
 */
readonly class Config {

	/** @use Parseable<DataArray> */
	use Parseable;

	/** @var non-empty-string */
	public string $root;

	/** @var DataArray */
	public array $data;

	public const FILE = 'vite.themeplate.json';

	// phpcs:disable WordPress.Arrays.MultipleStatementAlignment.DoubleArrowNotAligned
	public const DEFAULTS = array(
		'baseUrl' => '/',
		'outDir'  => 'dist',
		'isBuild' => true,
		'urls'    => array(
			'local'   => array(),
			'network' => array(),
		),
		'entries' => array(),
		'entryNames' => array(),
	);
	// phpcs:enable WordPress.Arrays.MultipleStatementAlignment.DoubleArrowNotAligned


	public function __construct( string $root ) {

		$this->root = trailingslashit( $root );
		$this->data = (array) Data::create( $this->parse( $this->root . static::FILE ) ?? static::DEFAULTS );

	}


	public function entry( string $name ): string {

		if ( array() === $this->data['entryNames'] || ! isset( $this->data['entryNames'][ $name ] ) ) {
			return '';
		}

		return $this->data['entryNames'][ $name ];

	}


	public function name( string $entry ): string {

		if ( array() === $this->data['entryNames'] ) {
			return '';
		}

		// PHP turns an integer-like entry name, such as `404`, into an int array key.
		// phpcs:ignore Universal.Operators.DisallowShortTernary
		return (string) ( array_search( $entry, $this->data['entryNames'], true ) ?: '' );

	}


	public function handle( string $value ): string {

		if ( '' !== $this->entry( $value ) ) {
			return $value;
		}

		$name = $this->name( $value );

		if ( '' !== $name ) {
			return $name;
		}

		return in_array( $value, $this->data['entries'], true ) ? md5( $value ) : '';

	}


	public function prefix( ?string $handle = null ): string {

		static $value = '';

		if ( null !== $handle ) {
			$value = $handle;
		}

		return $value;

	}

}
