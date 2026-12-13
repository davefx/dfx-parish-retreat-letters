<?php
/**
 * Tests for the user manual published on davefx.com (docs/manual/).
 *
 * @package DFXPRL
 * @subpackage Tests
 */

use PHPUnit\Framework\TestCase;

/**
 * The davefx.com session turns en.md and es.md into pages with a script that expects the
 * layout described in docs/manual/README.md. These tests keep the manual within it.
 */
class WebsiteManualTest extends TestCase {

	private function dir() {
		return dirname( __DIR__, 2 ) . '/docs/manual/';
	}

	public function languages() {
		return array( 'en' => array( 'en' ), 'es' => array( 'es' ) );
	}

	private function manual( $lang ) {
		return file_get_contents( $this->dir() . $lang . '.md' );
	}

	/** Lines outside fenced code blocks. */
	private function prose_lines( $lang ) {
		$lines = array();
		$code  = false;
		foreach ( explode( "\n", $this->manual( $lang ) ) as $line ) {
			if ( 0 === strpos( $line, '```' ) ) {
				$code = ! $code;
				continue;
			}
			if ( ! $code ) {
				$lines[] = $line;
			}
		}
		return $lines;
	}

	public function test_the_manual_is_not_shipped_with_the_plugin() {
		$ignored = file( dirname( __DIR__, 2 ) . '/.distignore', FILE_IGNORE_NEW_LINES );
		$this->assertContains( '/docs', $ignored );
	}

	/**
	 * @dataProvider languages
	 */
	public function test_every_screenshot_exists_has_alt_text_and_is_at_most_1600_px_wide( $lang ) {
		preg_match_all( '/!\[([^\]]*)\]\(([^)]+)\)/', $this->manual( $lang ), $images, PREG_SET_ORDER );
		$this->assertNotEmpty( $images );
		foreach ( $images as $image ) {
			$this->assertStringStartsWith( "images/$lang/", $image[2], 'screenshots in the language of the manual' );
			$this->assertGreaterThan( 20, strlen( $image[1] ), "descriptive alt text for {$image[2]}" );
			$file = $this->dir() . $image[2];
			$this->assertFileExists( $file );
			$this->assertLessThanOrEqual( 1600, getimagesize( $file )[0], $image[2] );
		}
	}

	public function test_both_languages_have_the_same_screenshots() {
		$names = array();
		foreach ( array( 'en', 'es' ) as $lang ) {
			preg_match_all( '/\(images\/' . $lang . '\/([^)]+)\)/', $this->manual( $lang ), $m );
			$names[ $lang ] = $m[1];
		}
		$this->assertSame( $names['en'], $names['es'] );
	}

	/**
	 * @dataProvider languages
	 */
	public function test_layout_rules_of_davefx_com( $lang ) {
		$lines = $this->prose_lines( $lang );
		$h1    = array_filter( $lines, function ( $l ) {
			return 0 === strpos( $l, '# ' );
		} );
		$this->assertCount( 1, $h1, 'only the title is an H1' );

		$text = implode( "\n", $lines );
		$this->assertStringNotContainsString( '—', $text, 'no em dashes' );
		$this->assertMatchesRegularExpression( '/^plugin_version: \d+\.\d+\.\d+(\.\d+)?$/m', $this->manual( $lang ) );

		// Every table has a header row followed by its separator.
		foreach ( $lines as $i => $line ) {
			if ( 0 === strpos( $line, '|' ) && ( ! isset( $lines[ $i - 1 ] ) || 0 !== strpos( $lines[ $i - 1 ], '|' ) ) ) {
				$this->assertMatchesRegularExpression( '/^\|(---\|)+$/', $lines[ $i + 1 ], "table header at line $i" );
			}
		}

		// Each screenshot comes right after the paragraph that explains it.
		foreach ( $lines as $i => $line ) {
			if ( 0 === strpos( $line, '![' ) ) {
				$this->assertSame( '', $lines[ $i - 1 ] );
				$this->assertNotSame( '', trim( $lines[ $i - 2 ] ) );
				$this->assertDoesNotMatchRegularExpression( '/^(#|\||!\[)/', $lines[ $i - 2 ], "a paragraph before the image at line $i" );
			}
		}
	}

	public function test_spanish_manual_uses_angle_quotes() {
		$this->assertDoesNotMatchRegularExpression( '/"[^"\n]{2,}"/', implode( "\n", array_filter( $this->prose_lines( 'es' ), function ( $l ) {
			return ! preg_match( '/^(title|plugin_version|language|translation):/', $l );
		} ) ) );
	}
}
