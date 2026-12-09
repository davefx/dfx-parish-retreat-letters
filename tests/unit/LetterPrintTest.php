<?php
/**
 * Tests for printing letters whose content is a single attached file.
 *
 * @package DFXPRL
 * @subpackage Tests
 */

require_once dirname( __DIR__, 2 ) . '/includes/class-letter-print.php';

/**
 * Word documents and text files are printed with a From/To header, like PDFs,
 * and every downloaded ZIP carries a text file saying who the letter is from and for.
 */
class LetterPrintTest extends \PHPUnit\Framework\TestCase {

	protected function setUp(): void {
		parent::setUp();
		\Brain\Monkey\setUp();
		\Brain\Monkey\Functions\stubTranslationFunctions();
	}

	protected function tearDown(): void {
		\Brain\Monkey\tearDown();
		parent::tearDown();
	}

	private function get_source( $file ) {
		return file_get_contents( dirname( __DIR__, 2 ) . '/' . $file );
	}

	private function get_method_source( $file, $method ) {
		$source = $this->get_source( $file );
		$start  = strpos( $source, 'function ' . $method . '(' );
		$this->assertNotFalse( $start, "Method $method should exist in $file" );
		$end = strpos( $source, "\n\t/**", $start );
		return substr( $source, $start, false === $end ? null : $end - $start );
	}

	/* ---------------------------------------------------------------------
	 * Which way each kind of file is printed
	 * ------------------------------------------------------------------- */

	public function test_print_mode_for_each_kind_of_file() {
		$this->assertSame( 'pdf', DFXPRL_LetterPrint::print_mode_for_single_file( 'application/pdf' ) );
		$this->assertSame( 'docx', DFXPRL_LetterPrint::print_mode_for_single_file( 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' ) );
		$this->assertSame( 'text', DFXPRL_LetterPrint::print_mode_for_single_file( 'text/plain' ) );
		$this->assertSame( 'download', DFXPRL_LetterPrint::print_mode_for_single_file( 'application/msword' ) );
		$this->assertSame( 'image', DFXPRL_LetterPrint::print_mode_for_single_file( 'image/jpeg' ) );
		$this->assertSame( 'image', DFXPRL_LetterPrint::print_mode_for_single_file( 'image/png' ) );
		$this->assertSame( 'image', DFXPRL_LetterPrint::print_mode_for_single_file( 'image/gif' ) );
		$this->assertSame( 'image', DFXPRL_LetterPrint::print_mode_for_single_file( 'IMAGE/JPEG' ) );
		// Kinds of picture that every browser cannot draw are still served as they are
		$this->assertSame( 'direct', DFXPRL_LetterPrint::print_mode_for_single_file( 'image/heic' ) );
		$this->assertSame( 'download', DFXPRL_LetterPrint::print_mode_for_single_file( 'application/octet-stream' ) );
		$this->assertSame( 'download', DFXPRL_LetterPrint::print_mode_for_single_file( '' ) );
	}

	/* ---------------------------------------------------------------------
	 * Reading text files written with different encodings
	 * ------------------------------------------------------------------- */

	public function test_decode_text_keeps_utf8() {
		$this->assertSame( "Querido Juan:\nUn abrazo, año 2026 ñ ü €", DFXPRL_LetterPrint::decode_text( "Querido Juan:\nUn abrazo, año 2026 ñ ü €" ) );
	}

	public function test_decode_text_removes_utf8_bom() {
		$this->assertSame( 'Hola', DFXPRL_LetterPrint::decode_text( "\xEF\xBB\xBFHola" ) );
	}

	public function test_decode_text_reads_windows_1252() {
		// "Querido José, feliz año. 5€" as saved by old Windows Notepad
		$this->assertSame( 'Querido José, feliz año. 5€', DFXPRL_LetterPrint::decode_text( "Querido Jos\xE9, feliz a\xF1o. 5\x80" ) );
	}

	public function test_decode_text_reads_utf16_with_bom() {
		$this->assertSame( 'Año', DFXPRL_LetterPrint::decode_text( "\xFF\xFE" . mb_convert_encoding( 'Año', 'UTF-16LE', 'UTF-8' ) ) );
		$this->assertSame( 'Año', DFXPRL_LetterPrint::decode_text( "\xFE\xFF" . mb_convert_encoding( 'Año', 'UTF-16BE', 'UTF-8' ) ) );
	}

	public function test_decode_text_normalises_line_endings() {
		$this->assertSame( "uno\ndos\ntres", DFXPRL_LetterPrint::decode_text( "uno\r\ndos\rtres" ) );
	}

	/* ---------------------------------------------------------------------
	 * The From/To note inside downloaded ZIP files
	 * ------------------------------------------------------------------- */

	public function test_from_to_note_says_who_the_letter_is_from_and_for() {
		$note = DFXPRL_LetterPrint::build_from_to_note( 'Juan Pérez García', 'María', 'Retiro de Emaús', '2026-11-20 18:30:00', array( 'carta.docx' ) );

		$this->assertStringContainsString( "To: Juan Pérez García\r\n", $note );
		$this->assertStringContainsString( "From: María\r\n", $note );
		$this->assertStringContainsString( "Retreat: Retiro de Emaús\r\n", $note );
		$this->assertStringContainsString( 'Received: 2026-11-20 18:30', $note );
		$this->assertStringContainsString( "- carta.docx\r\n", $note );
		// Windows Notepad needs CRLF; the note must never have bare LF line endings
		$this->assertDoesNotMatchRegularExpression( "/[^\r]\n/", $note );
		// UTF-8 BOM so Notepad shows the accents properly
		$this->assertStringStartsWith( "\xEF\xBB\xBF", $note );
	}

	public function test_from_to_note_when_the_sender_gave_no_name() {
		$note = DFXPRL_LetterPrint::build_from_to_note( 'Juan', '', '', '', array( 'a.txt', 'b.pdf' ) );
		$this->assertStringContainsString( "From: (not given)\r\n", $note );
		$this->assertStringNotContainsString( 'Retreat:', $note );
		$this->assertStringNotContainsString( 'Received:', $note );
		$this->assertStringContainsString( "- a.txt\r\n- b.pdf\r\n", $note );
	}

	public function test_from_to_note_file_name_sorts_first() {
		$this->assertStringStartsWith( '00 - ', DFXPRL_LetterPrint::note_filename() );
		$this->assertStringEndsWith( '.txt', DFXPRL_LetterPrint::note_filename() );
	}

	/* ---------------------------------------------------------------------
	 * The name of the downloaded ZIP file
	 * ------------------------------------------------------------------- */

	public function test_zip_name_has_who_the_letter_is_for_and_from() {
		$this->assertSame( 'Letter for Juan Pérez from María.zip', DFXPRL_LetterPrint::build_zip_filename( 'Juan Pérez', 'María' ) );
		$this->assertSame( 'Letter for Juan Pérez.zip', DFXPRL_LetterPrint::build_zip_filename( 'Juan Pérez', '' ) );
		$this->assertSame( 'Letter.zip', DFXPRL_LetterPrint::build_zip_filename( '', '' ) );
	}

	public function test_zip_name_drops_characters_not_allowed_in_file_names() {
		$name = DFXPRL_LetterPrint::build_zip_filename( 'Ana/Luis', 'Tus "amigos": <3 *?|\\' );
		$this->assertSame( 0, preg_match( '#[/\\\\:*?"<>|]#', $name ), $name );
		$this->assertStringStartsWith( 'Letter for Ana Luis from Tus amigos 3', $name );
		$this->assertStringEndsWith( '.zip', $name );
	}

	public function test_zip_name_is_not_too_long() {
		$name = DFXPRL_LetterPrint::build_zip_filename( str_repeat( 'Á', 300 ), str_repeat( 'b', 300 ) );
		$this->assertLessThanOrEqual( 150, mb_strlen( $name ) );
		$this->assertStringEndsWith( '.zip', $name );
		$this->assertTrue( mb_check_encoding( $name, 'UTF-8' ) );
	}

	public function test_content_disposition_works_with_accents() {
		$header = DFXPRL_LetterPrint::content_disposition( 'Letter for Juan Pérez.zip' );
		$this->assertStringStartsWith( 'attachment; filename="', $header );
		// ASCII fallback for old browsers, UTF-8 name for the rest
		$this->assertMatchesRegularExpression( '/filename="[\x20-\x7E]+"/', $header );
		$this->assertStringContainsString( "filename*=UTF-8''Letter%20for%20Juan%20P%C3%A9rez.zip", $header );
	}

	/* ---------------------------------------------------------------------
	 * Wiring in the print request
	 * ------------------------------------------------------------------- */

	public function test_print_request_chooses_the_way_by_file_kind() {
		$handler = $this->get_method_source( 'includes/class-dfx-parish-retreat-letters.php', 'handle_print_request' );
		$this->assertStringContainsString( 'DFXPRL_LetterPrint::print_mode_for_single_file( $files[0]->file_type )', $handler );
		$this->assertStringContainsString( '$this->serve_docx_printable( $files[0], $file_model, $message );', $handler );
		$this->assertStringContainsString( '$this->serve_text_printable( $files[0], $file_model, $message );', $handler );
		$this->assertStringContainsString( '$this->serve_image_printable( $files[0], $file_model, $message );', $handler );
		// The original can always be downloaded as a ZIP with the From/To note
		$this->assertStringContainsString( "'download' === \$fallback_mode", $handler );
		$this->assertStringContainsString( '$this->serve_files_as_zip( $files, $file_model, $message );', $handler );
	}

	public function test_zip_carries_the_from_to_note_and_a_meaningful_name() {
		$zip = $this->get_method_source( 'includes/class-dfx-parish-retreat-letters.php', 'serve_files_as_zip' );
		$this->assertStringContainsString( 'DFXPRL_LetterPrint::note_filename()', $zip );
		$this->assertStringContainsString( 'DFXPRL_LetterPrint::build_from_to_note(', $zip );
		$this->assertStringContainsString( 'DFXPRL_LetterPrint::build_zip_filename(', $zip );
		$this->assertStringContainsString( 'DFXPRL_LetterPrint::content_disposition(', $zip );
	}

	public function test_zip_loads_the_wordpress_file_functions_before_using_them() {
		// wp_tempnam() lives in wp-admin/includes/file.php, which is not loaded on the /print/ pages.
		$zip      = $this->get_method_source( 'includes/class-dfx-parish-retreat-letters.php', 'serve_files_as_zip' );
		$require  = strpos( $zip, "require_once ABSPATH . 'wp-admin/includes/file.php';" );
		$tempnam  = strpos( $zip, '= wp_tempnam(' );
		$this->assertNotFalse( $require );
		$this->assertNotFalse( $tempnam );
		$this->assertLessThan( $tempnam, $require );
	}

	public function test_docx_page_renders_in_the_browser_and_offers_the_original() {
		$page = $this->get_method_source( 'includes/class-dfx-parish-retreat-letters.php', 'serve_docx_printable' );
		$this->assertStringContainsString( 'assets/vendor/ooxml/docx.js', $page );
		$this->assertStringContainsString( 'assets/js/docx-print.js', $page );
		$this->assertStringContainsString( 'assets/js/pdf-header.js', $page );
		$this->assertStringContainsString( 'assets/vendor/pdf-lib.min.js', $page );
		$this->assertStringContainsString( "?fallback=download'", $page );
		$this->assertStringContainsString( 'is_pdf_header_enabled()', $page );
	}

	public function test_picture_page_prints_like_pdf_letters_and_offers_the_original_only_on_failure() {
		$page = $this->get_method_source( 'includes/class-dfx-parish-retreat-letters.php', 'serve_image_printable' );
		$this->assertStringContainsString( 'assets/js/image-print.js', $page );
		$this->assertStringContainsString( 'assets/js/pdf-header.js', $page );
		$this->assertStringContainsString( 'assets/vendor/pdf-lib.min.js', $page );
		$this->assertStringContainsString( "?fallback=download'", $page );
		$this->assertStringContainsString( 'is_pdf_header_enabled()', $page );
		$this->assertStringContainsString( "'imageType'", $page );
		$this->assertStringContainsString( 'is_internet_explorer()', $page );
		$this->assertFileExists( dirname( __DIR__, 2 ) . '/assets/js/image-print.js' );
	}

	public function test_text_page_uses_a_monospaced_box_under_the_header() {
		$page = $this->get_method_source( 'includes/class-dfx-parish-retreat-letters.php', 'serve_text_printable' );
		$this->assertStringContainsString( 'DFXPRL_LetterPrint::decode_text(', $page );
		$this->assertStringContainsString( 'monospace', $page );
		$this->assertStringContainsString( 'esc_html( $text )', $page );
	}

	public function test_html_print_pages_leave_no_room_for_the_browser_title_address_and_date() {
		// Browsers print the tab title, the address and the date in the page margins
		// (Firefox always, Chrome by default). The shared sheet removes the page margins
		// and makes them with the body instead, so every HTML print page must print it.
		$file = 'includes/class-dfx-parish-retreat-letters.php';
		foreach ( array( 'serve_text_printable', 'render_print_page', 'render_print_header_only' ) as $method ) {
			$page = $this->get_method_source( $file, $method );
			$this->assertMatchesRegularExpression( "/wp_print_styles\\( array\\([^)]*'dfxprl-print-sheet'/", $page, $method );
			$this->assertDoesNotMatchRegularExpression( '/@page\s*\{\s*margin:\s*[1-9]/', $page, $method );
		}
		$assets = $this->get_method_source( $file, 'enqueue_print_page_assets' );
		$this->assertStringContainsString( "'dfxprl-print-sheet'", $assets );
		$this->assertStringContainsString( "assets/css/print-sheet.css'", $assets );

		$sheet = file_get_contents( dirname( __DIR__, 2 ) . '/assets/css/print-sheet.css' );
		$this->assertMatchesRegularExpression( '/@page\s*\{\s*margin:\s*0;/', $sheet );
		$this->assertStringContainsString( 'box-decoration-break: clone;', $sheet );
	}

	public function test_vendored_viewer_and_fonts_are_shipped() {
		$root = dirname( __DIR__, 2 );
		$this->assertFileExists( $root . '/assets/vendor/ooxml/docx.js' );
		$this->assertFileExists( $root . '/assets/vendor/ooxml/docx_parser_bg.wasm' );
		$this->assertFileExists( $root . '/assets/vendor/ooxml/LICENSE' );
		$this->assertFileExists( $root . '/assets/fonts/Carlito-Regular.woff2' );
		$this->assertFileExists( $root . '/assets/fonts/OFL.txt' );
	}
}
