<?php
/**
 * Helpers for printing letters whose content is a single attached file.
 *
 * @package DFXPRL
 * @since   26.12.3
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Decides how each kind of attached file is printed, and builds the
 * From/To note and the file name of the ZIP files offered for download.
 *
 * Kept free of database access so it can be tested on its own.
 *
 * @since 26.12.3
 */
class DFXPRL_LetterPrint {

	/**
	 * MIME type of Word documents (.docx).
	 */
	const DOCX_MIME = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';

	/**
	 * Longest name, in characters, used for each person in the ZIP file name.
	 */
	const MAX_NAME_LENGTH = 60;

	/**
	 * How a letter made of a single file is printed.
	 *
	 * - pdf:      PDF with the From/To header added in the browser.
	 * - docx:     Word document drawn in the browser, then printed like a PDF.
	 * - text:     text file printed in a monospaced box under the From/To header.
	 * - image:    JPEG, PNG or GIF picture put on a page in the browser, then printed like a PDF.
	 * - direct:   other pictures, served as they are.
	 * - download: anything else (old .doc files…) is downloaded as a ZIP with the From/To note.
	 *
	 * @since 26.12.3
	 * @param string $mime_type MIME type of the file.
	 * @return string One of pdf, docx, text, image, direct, download.
	 */
	public static function print_mode_for_single_file( $mime_type ) {
		$mime_type = strtolower( trim( (string) $mime_type ) );

		if ( 'application/pdf' === $mime_type ) {
			return 'pdf';
		}
		if ( self::DOCX_MIME === $mime_type ) {
			return 'docx';
		}
		if ( 'text/plain' === $mime_type ) {
			return 'text';
		}
		if ( in_array( $mime_type, array( 'image/jpeg', 'image/png', 'image/gif' ), true ) ) {
			return 'image';
		}
		if ( 0 === strpos( $mime_type, 'image/' ) ) {
			return 'direct';
		}
		return 'download';
	}

	/**
	 * Turn the bytes of a text file into UTF-8 text with \n line endings.
	 *
	 * Understands UTF-8 (with or without BOM), UTF-16 with BOM and, for
	 * anything that is not valid UTF-8, the Windows-1252 encoding used by
	 * old versions of Windows Notepad.
	 *
	 * @since 26.12.3
	 * @param string $bytes Raw file content.
	 * @return string
	 */
	public static function decode_text( $bytes ) {
		$bytes = (string) $bytes;

		if ( 0 === strncmp( $bytes, "\xEF\xBB\xBF", 3 ) ) {
			$text = substr( $bytes, 3 );
		} elseif ( 0 === strncmp( $bytes, "\xFF\xFE", 2 ) ) {
			$text = mb_convert_encoding( substr( $bytes, 2 ), 'UTF-8', 'UTF-16LE' );
		} elseif ( 0 === strncmp( $bytes, "\xFE\xFF", 2 ) ) {
			$text = mb_convert_encoding( substr( $bytes, 2 ), 'UTF-8', 'UTF-16BE' );
		} elseif ( mb_check_encoding( $bytes, 'UTF-8' ) ) {
			$text = $bytes;
		} else {
			$text = mb_convert_encoding( $bytes, 'UTF-8', 'Windows-1252' );
		}

		return str_replace( array( "\r\n", "\r" ), "\n", $text );
	}

	/**
	 * Name of the From/To note inside downloaded ZIP files.
	 *
	 * Starts with "00 - " so it is listed before the letter files.
	 *
	 * @since 26.12.3
	 * @return string
	 */
	public static function note_filename() {
		/* translators: Name of the text file, inside a downloaded ZIP, that says who a letter is from and for. Keep the "00 - " prefix and the .txt extension. */
		return __( '00 - From and to.txt', 'dfx-parish-retreat-letters' );
	}

	/**
	 * Build the From/To note put inside downloaded ZIP files.
	 *
	 * Uses a UTF-8 BOM and CRLF line endings so it opens well in Windows Notepad.
	 *
	 * @since 26.12.3
	 * @param string   $to           Attendant name and surnames.
	 * @param string   $from         Sender name, as written in the form.
	 * @param string   $retreat_name Retreat name ('' to leave it out).
	 * @param string   $received_at  Date the letter was received, Y-m-d H:i:s ('' to leave it out).
	 * @param string[] $filenames    Names of the files of the letter.
	 * @return string
	 */
	public static function build_from_to_note( $to, $from, $retreat_name, $received_at, $filenames ) {
		$lines   = array();
		$lines[] = __( 'To', 'dfx-parish-retreat-letters' ) . ': ' . self::single_line( $to );
		$from    = self::single_line( $from );
		$lines[] = __( 'From', 'dfx-parish-retreat-letters' ) . ': ' . ( '' !== $from ? $from : __( '(not given)', 'dfx-parish-retreat-letters' ) );

		$retreat_name = self::single_line( $retreat_name );
		if ( '' !== $retreat_name ) {
			$lines[] = __( 'Retreat', 'dfx-parish-retreat-letters' ) . ': ' . $retreat_name;
		}

		$received = self::format_date( $received_at );
		if ( '' !== $received ) {
			$lines[] = __( 'Received', 'dfx-parish-retreat-letters' ) . ': ' . $received;
		}

		$lines[] = '';
		$lines[] = __( 'Files of the letter:', 'dfx-parish-retreat-letters' );
		foreach ( (array) $filenames as $filename ) {
			$lines[] = '- ' . self::single_line( $filename );
		}
		$lines[] = '';
		$lines[] = __( 'This note was added when downloading the letter. It is not part of the letter.', 'dfx-parish-retreat-letters' );

		return "\xEF\xBB\xBF" . implode( "\r\n", $lines ) . "\r\n";
	}

	/**
	 * Build the name of the downloaded ZIP file from who the letter is for and from.
	 *
	 * @since 26.12.3
	 * @param string $to   Attendant name and surnames.
	 * @param string $from Sender name.
	 * @return string
	 */
	public static function build_zip_filename( $to, $from ) {
		$to   = self::clean_filename_part( $to );
		$from = self::clean_filename_part( $from );

		if ( '' !== $to && '' !== $from ) {
			/* translators: Name of a downloaded ZIP file. %1$s: attendant name, %2$s: sender name. */
			$name = sprintf( __( 'Letter for %1$s from %2$s', 'dfx-parish-retreat-letters' ), $to, $from );
		} elseif ( '' !== $to ) {
			/* translators: Name of a downloaded ZIP file. %s: attendant name. */
			$name = sprintf( __( 'Letter for %s', 'dfx-parish-retreat-letters' ), $to );
		} elseif ( '' !== $from ) {
			/* translators: Name of a downloaded ZIP file. %s: sender name. */
			$name = sprintf( __( 'Letter from %s', 'dfx-parish-retreat-letters' ), $from );
		} else {
			/* translators: Name of a downloaded ZIP file when neither the attendant nor the sender is known. */
			$name = __( 'Letter', 'dfx-parish-retreat-letters' );
		}

		return self::clean_filename_part( $name, 145 ) . '.zip';
	}

	/**
	 * Content-Disposition header for a download, safe for names with accents.
	 *
	 * @since 26.12.3
	 * @param string $filename UTF-8 file name.
	 * @return string
	 */
	public static function content_disposition( $filename ) {
		return 'attachment; filename="' . self::ascii_filename( $filename ) . '"; filename*=UTF-8\'\'' . rawurlencode( $filename );
	}

	/**
	 * Collapse a value to a single trimmed line.
	 *
	 * @param string $value Value.
	 * @return string
	 */
	private static function single_line( $value ) {
		return trim( preg_replace( '/\s+/u', ' ', (string) $value ) );
	}

	/**
	 * Format a Y-m-d H:i:s date as Y-m-d H:i, or '' when it is not a date.
	 *
	 * @param string $date Date.
	 * @return string
	 */
	private static function format_date( $date ) {
		$parsed = DateTime::createFromFormat( 'Y-m-d H:i:s', (string) $date );
		return $parsed ? $parsed->format( 'Y-m-d H:i' ) : '';
	}

	/**
	 * Remove from a name what file systems do not allow, and shorten it.
	 *
	 * @param string $value      Name.
	 * @param int    $max_length Longest result, in characters.
	 * @return string
	 */
	private static function clean_filename_part( $value, $max_length = self::MAX_NAME_LENGTH ) {
		$value = preg_replace( '#[\x00-\x1F\x7F/\\\\:*?"<>|]#u', ' ', (string) $value );
		$value = self::single_line( $value );
		if ( mb_strlen( $value ) > $max_length ) {
			$value = mb_substr( $value, 0, $max_length );
		}
		return rtrim( $value, ' .' );
	}

	/**
	 * ASCII version of a file name for old browsers.
	 *
	 * @param string $filename UTF-8 file name.
	 * @return string
	 */
	private static function ascii_filename( $filename ) {
		if ( class_exists( 'Normalizer' ) ) {
			$filename = preg_replace( '/\p{Mn}+/u', '', Normalizer::normalize( $filename, Normalizer::FORM_D ) );
		} elseif ( function_exists( 'remove_accents' ) ) {
			$filename = remove_accents( $filename );
		}
		$filename = preg_replace( '/[^\x20-\x7E]|["\\\\]/', '_', $filename );
		return '' !== trim( $filename, '_ .' ) ? $filename : 'letter.zip';
	}
}
