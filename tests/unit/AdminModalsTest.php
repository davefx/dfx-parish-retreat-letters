<?php
/**
 * Tests for the dialogs that admin.js builds (invitation message, contact log, print history...).
 *
 * @package DFXPRL
 * @subpackage Tests
 */

use PHPUnit\Framework\TestCase;

/**
 * The dialogs share one stylesheet, written by admin.js. These tests read admin.js and the
 * strings handed to it, as the other admin.js tests do.
 */
class AdminModalsTest extends TestCase {

	private function admin_js() {
		return file_get_contents( dirname( __DIR__, 2 ) . '/includes/admin.js' );
	}

	public function test_only_the_corner_cross_is_pinned_to_the_top_right_of_a_dialog() {
		// The footer buttons that close a dialog (Cancel, Close) share the dfxprl-modal-close
		// class with the cross in the corner. Pinning every dfxprl-modal-close to the corner
		// lifted the Cancel button of the invitation dialog on top of the cross.
		$js = $this->admin_js();
		$this->assertDoesNotMatchRegularExpression( "/'\\.dfxprl-modal-close \\{ position: absolute;/", $js );
		$this->assertStringContainsString( "'.dfxprl-modal-close:not(.button) { position: absolute;", $js );
		$this->assertStringContainsString( '<button class="button dfxprl-modal-close">', $js );
	}

	public function test_the_copy_button_of_the_invitation_dialog_is_translated() {
		$js = $this->admin_js();
		$this->assertStringNotContainsString( "'Copy Message' + '</button>'", $js );
		$this->assertStringContainsString( 'dfxprlAdmin.messages.copyMessage', $js );

		$admin = file_get_contents( dirname( __DIR__, 2 ) . '/includes/class-admin.php' );
		$this->assertStringContainsString( "'copyMessage' => __( 'Copy Message', 'dfx-parish-retreat-letters' ),", $admin );

		foreach ( glob( dirname( __DIR__, 2 ) . '/languages/*.po' ) as $po ) {
			$this->assertMatchesRegularExpression( '/\nmsgid "Copy Message"\nmsgstr "[^"]+"/', file_get_contents( $po ), basename( $po ) );
		}
	}
}
