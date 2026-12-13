<?php
/**
 * The admin interface class
 *
 * Handles all admin interface functionality for the plugin.
 *
 * @link       https://github.com/davefx/dfx-parish-retreat-letters
 * @since      1.0.0
 *
 * @package    DFXPRL
 * @subpackage DFXPRL/includes
 */

/**
 * The admin interface class.
 *
 * This class handles all admin interface functionality including menus,
 * pages, and AJAX handlers.
 *
 * @since      1.0.0
 * @package    DFXPRL
 * @subpackage DFXPRL/includes
 * @author     DaveFX
 */
class DFXPRL_Admin {

	/**
	 * The single instance of the class.
	 *
	 * @since 1.0.0
	 * @var DFXPRL_Admin|null
	 */
	private static $instance = null;

	/**
	 * The retreat model instance.
	 *
	 * @since 1.0.0
	 * @var DFXPRL_Retreat
	 */
	private $retreat_model;

	/**
	 * The attendant model instance.
	 *
	 * @since 1.0.0
	 * @var DFXPRL_Attendant
	 */
	private $attendant_model;

	/**
	 * The confidential message model instance.
	 *
	 * @since 1.2.0
	 * @var DFXPRL_ConfidentialMessage
	 */
	private $message_model;

	/**
	 * The custom attendant field model instance.
	 *
	 * @since 1.11.0
	 * @var DFXPRL_Custom_Field
	 */
	private $custom_field_model;

	/**
	 * The attendant contact log model instance.
	 *
	 * @since 1.11.0
	 * @var DFXPRL_Attendant_Log
	 */
	private $log_model;

	/**
	 * The message file model instance.
	 *
	 * @since 1.2.0
	 * @var DFXPRL_MessageFile
	 */
	private $file_model;

	/**
	 * The print log model instance.
	 *
	 * @since 1.2.0
	 * @var DFXPRL_PrintLog
	 */
	private $print_log_model;

	/**
	 * The security instance.
	 *
	 * @since 1.2.0
	 * @var DFXPRL_Security
	 */
	private $security;

	/**
	 * The GDPR compliance instance.
	 *
	 * @since 1.2.0
	 * @var DFXPRL_GDPR
	 */
	private $gdpr;

	/**
	 * The permissions management instance.
	 *
	 * @since 1.3.0
	 * @var DFXPRL_Permissions
	 */
	private $permissions;

	/**
	 * The global settings instance.
	 *
	 * @since 1.6.0
	 * @var DFXPRL_GlobalSettings
	 */
	private $global_settings;

	/**
	 * Get the single instance of the class.
	 *
	 * @since 1.0.0
	 * @return DFXPRL_Admin
	 */
	public static function get_instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	private function __construct() {
		$this->retreat_model = new DFXPRL_Retreat();
		$this->attendant_model = new DFXPRL_Attendant();
		$this->message_model = new DFXPRL_ConfidentialMessage();
		$this->custom_field_model = new DFXPRL_Custom_Field();
		$this->log_model = new DFXPRL_Attendant_Log();
		$this->file_model = new DFXPRL_MessageFile();
		$this->print_log_model = new DFXPRL_PrintLog();
		$this->security = DFXPRL_Security::get_instance();
		$this->gdpr = DFXPRL_GDPR::get_instance();
		$this->permissions = DFXPRL_Permissions::get_instance();
		$this->global_settings = DFXPRL_GlobalSettings::get_instance();
		$this->init_hooks();
	}

	/**
	 * Initialize hooks.
	 *
	 * @since 1.0.0
	 */
	private function init_hooks() {
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_init', array( $this, 'handle_admin_form_submissions' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
		add_filter( 'plugin_action_links_' . DFXPRL_PLUGIN_BASENAME, array( $this, 'add_manual_action_link' ) );
		add_action( 'in_admin_header', array( $this, 'render_manual_link' ) );
		add_action( 'admin_notices', array( $this, 'maybe_render_ie_unsupported_notice' ) );
		add_action( 'wp_ajax_dfxprl_delete_retreat', array( $this, 'ajax_delete_retreat' ) );
		add_action( 'wp_ajax_dfxprl_delete_attendant', array( $this, 'ajax_delete_attendant' ) );
		add_action( 'wp_ajax_dfxprl_withdraw_all_attendants', array( $this, 'ajax_withdraw_all_attendants' ) );
		add_action( 'wp_ajax_dfxprl_empty_retreat', array( $this, 'ajax_empty_retreat' ) );
		add_action( 'wp_ajax_dfxprl_translate_form_texts', array( $this, 'ajax_translate_form_texts' ) );
		add_action( 'wp_ajax_dfxprl_withdraw_attendant', array( $this, 'ajax_withdraw_attendant' ) );
		add_action( 'wp_ajax_dfxprl_reactivate_attendant', array( $this, 'ajax_reactivate_attendant' ) );
		add_action( 'wp_ajax_dfxprl_export_attendants_csv', array( $this, 'ajax_export_attendants_csv' ) );
		add_action( 'wp_ajax_dfxprl_generate_message_url', array( $this, 'ajax_generate_message_url' ) );
		add_action( 'wp_ajax_dfxprl_print_message', array( $this, 'ajax_print_message' ) );
		add_action( 'wp_ajax_dfxprl_download_file', array( $this, 'ajax_download_file' ) );
		add_action( 'wp_ajax_dfxprl_delete_message', array( $this, 'ajax_delete_message' ) );
		add_action( 'wp_ajax_dfxprl_return_letter_preview', array( $this, 'ajax_return_letter_preview' ) );
		add_action( 'wp_ajax_dfxprl_return_letter', array( $this, 'ajax_return_letter' ) );
		add_action( 'wp_ajax_dfxprl_get_returnable_letters', array( $this, 'ajax_get_returnable_letters' ) );
		add_action( 'wp_ajax_dfxprl_get_print_log', array( $this, 'ajax_get_print_log' ) );
		add_action( 'wp_ajax_dfxprl_log_add', array( $this, 'ajax_log_add' ) );
		add_action( 'wp_ajax_dfxprl_log_update', array( $this, 'ajax_log_update' ) );
		add_action( 'wp_ajax_dfxprl_log_delete', array( $this, 'ajax_log_delete' ) );
		add_action( 'wp_ajax_dfxprl_save_column_order', array( $this, 'ajax_save_column_order' ) );
		add_action( 'wp_ajax_dfxprl_inline_update', array( $this, 'ajax_inline_update' ) );
		add_action( 'wp_ajax_dfxprl_log_get', array( $this, 'ajax_log_get' ) );

		// Add new AJAX handlers for permission system
		add_action( 'wp_ajax_dfxprl_search_users', array( $this, 'ajax_search_users' ) );
		add_action( 'wp_ajax_dfxprl_grant_permission', array( $this, 'ajax_grant_permission' ) );
		add_action( 'wp_ajax_dfxprl_revoke_permission', array( $this, 'ajax_revoke_permission' ) );
		add_action( 'wp_ajax_dfxprl_change_permission_level', array( $this, 'ajax_change_permission_level' ) );
		add_action( 'wp_ajax_dfxprl_send_invitation', array( $this, 'ajax_send_invitation' ) );
		add_action( 'wp_ajax_dfxprl_cancel_invitation', array( $this, 'ajax_cancel_invitation' ) );
		add_action( 'wp_ajax_dfxprl_reset_rate_limits', array( $this, 'ajax_reset_rate_limits' ) );
		add_action( 'wp_ajax_dfxprl_get_invitation_message', array( $this, 'ajax_get_invitation_message' ) );

		// AJAX handler for removing encryption key from database
		add_action( 'wp_ajax_dfxprl_remove_db_encryption_key', array( $this, 'ajax_remove_db_encryption_key' ) );
	}

	/**
	 * Handle admin form submissions early to avoid header conflicts.
	 *
	 * @since 1.0.0
	 */
	public function handle_admin_form_submissions() {
		// Only process POST requests
		if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || $_SERVER['REQUEST_METHOD'] !== 'POST' ) {
			return;
		}

		// Check for our plugin pages
		$page = sanitize_text_field( wp_unslash( $_GET['page'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- URL parameter for page routing
		$allowed_pages = self::get_plugin_admin_page_slugs();

		if ( ! in_array( $page, $allowed_pages, true ) ) {
			return;
		}

		$action = sanitize_text_field( wp_unslash( $_GET['action'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- URL parameter for action routing
		$retreat_id = absint( $_GET['retreat_id'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- URL parameter for ID

		// Handle different form submissions based on page and action
		switch ( $page ) {
			case 'dfxprl-retreats':
				$this->handle_retreats_page_submissions( $action, $retreat_id );
				break;

			case 'dfxprl-retreats-add':
				$this->handle_retreat_add_edit_submissions();
				break;

			case 'dfxprl-messages':
				$this->handle_messages_page_submissions();
				break;

			case 'dfxprl-privacy':
				$this->handle_privacy_page_submissions();
				break;

			case 'dfxprl-global-settings':
				$this->handle_global_settings_page_submissions();
				break;
		}
	}

	/**
	 * Handle form submissions on the main retreats page.
	 *
	 * @since 1.0.0
	 * @param string $action The current action.
	 * @param int $retreat_id The retreat ID.
	 */
	private function handle_retreats_page_submissions( $action, $retreat_id ) {
		switch ( $action ) {
			case 'add_attendant':
				$this->handle_attendant_add_edit_submission( $retreat_id, 0 );
				break;

			case 'edit_attendant':
				$attendant_id = absint( $_GET['attendant_id'] ?? 0 );
				$this->handle_attendant_add_edit_submission( $retreat_id, $attendant_id );
				break;

			case 'attendants':
				// Handle CSV export early (it calls exit)
				$form_action = sanitize_text_field( wp_unslash( $_POST['action'] ?? '' ) );
				if ( $form_action === 'export_csv' ) {
					if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ?? '' ) ), 'dfxprl_attendants_action' ) ) {
						wp_die( esc_html__( 'Security check failed.', 'dfx-parish-retreat-letters' ) );
					}
					if ( ! $this->permissions->current_user_can_manage_retreat( $retreat_id ) ) {
						wp_die( esc_html__( 'You do not have permission to export attendants for this retreat.', 'dfx-parish-retreat-letters' ) );
					}
					$this->export_attendants_csv( $retreat_id );
					// The export method calls exit, so this won't be reached
				} else {
					$this->handle_attendant_list_actions( $retreat_id );
				}
				break;

			case 'import_attendants':
				$this->handle_csv_import( $retreat_id );
				break;

			default:
				// Main retreats list actions
				$this->handle_list_page_actions();
				break;
		}
	}

	/**
	 * Handle form submissions on the retreat add/edit page.
	 *
	 * @since 1.0.0
	 */
	private function handle_retreat_add_edit_submissions() {
		$retreat_id = absint( $_GET['edit'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- URL parameter for edit mode
		$this->handle_add_edit_submission( $retreat_id );
	}

	/**
	 * Handle form submissions on the messages page.
	 *
	 * @since 1.0.0
	 */
	private function handle_messages_page_submissions() {
		$this->handle_message_list_actions();
	}

	/**
	 * Handle form submissions on the privacy page.
	 *
	 * @since 1.0.0
	 */
	private function handle_privacy_page_submissions() {
		$this->handle_privacy_compliance_actions();
	}

	/**
	 * Add admin menu.
	 *
	 * @since 1.0.0
	 */
	public function add_admin_menu() {
		// Check if user has any level of retreat access
		if ( ! $this->user_has_retreat_access() ) {
			return;
		}

		add_menu_page(
			__( 'Retreats', 'dfx-parish-retreat-letters' ),
			__( 'Retreats', 'dfx-parish-retreat-letters' ),
			'read', // Basic capability - we'll do specific checks in pages
			'dfxprl-retreats',
			array( $this, 'retreats_list_page' ),
			'dashicons-groups',
			30
		);

		add_submenu_page(
			'dfxprl-retreats',
			__( 'All Retreats', 'dfx-parish-retreat-letters' ),
			__( 'All Retreats', 'dfx-parish-retreat-letters' ),
			'read',
			'dfxprl-retreats',
			array( $this, 'retreats_list_page' )
		);

		// Register the add/edit page for all users with retreat access (needed for retreat managers to edit their retreats)
		add_submenu_page(
			'dfxprl-retreats',
			__( 'Add New Retreat', 'dfx-parish-retreat-letters' ),
			'', // Empty menu title to hide from menu display initially
			'read', // Use basic capability since we check specific permissions in the page method
			'dfxprl-retreats-add',
			array( $this, 'retreat_add_page' )
		);

		// Only plugin administrators can see the "Add New" menu item and access privacy settings
		if ( $this->permissions->current_user_can_manage_plugin() ) {
			// Show the "Add New" menu item for plugin administrators by updating the submenu
			global $submenu;
			if ( isset( $submenu['dfxprl-retreats'] ) ) {
				foreach ( $submenu['dfxprl-retreats'] as $index => $menu_item ) {
					if ( $menu_item[2] === 'dfxprl-retreats-add' ) {
						$submenu['dfxprl-retreats'][$index][0] = __( 'Add New', 'dfx-parish-retreat-letters' );
						break;
					}
				}
			}

			add_submenu_page(
				'dfxprl-retreats',
				__( 'Privacy & Compliance', 'dfx-parish-retreat-letters' ),
				__( 'Privacy & Compliance', 'dfx-parish-retreat-letters' ),
				'read', // Use basic capability since we already check permissions above
				'dfxprl-privacy',
				array( $this, 'privacy_compliance_page' )
			);

			add_submenu_page(
				'dfxprl-retreats',
				__( 'Global Settings', 'dfx-parish-retreat-letters' ),
				__( 'Global Settings', 'dfx-parish-retreat-letters' ),
				'read', // Use basic capability since we already check permissions above
				'dfxprl-global-settings',
				array( $this, 'global_settings_page' )
			);
		}

		// User manual, in the language of the current user, for everyone with access to a retreat.
		// It is left out of the menu: every page of the plugin links to it (see render_manual_link()).
		add_submenu_page(
			'dfxprl-retreats',
			__( 'User Manual', 'dfx-parish-retreat-letters' ),
			'', // Empty menu title to hide it from the menu
			'read',
			'dfxprl-manual',
			array( $this, 'manual_page' )
		);

		// Hidden submenu page for messages (accessed only through attendant links)
		add_submenu_page(
			'dfxprl-retreats',
			__( 'Confidential Messages', 'dfx-parish-retreat-letters' ),
			'',  // Empty menu title to hide from menu display
			'read',
			'dfxprl-messages',
			array( $this, 'messages_list_page' )
		);

		// Hide the messages submenu item from displaying in the menu
		add_action( 'admin_enqueue_scripts', array( $this, 'hide_messages_submenu' ) );
	}

	/**
	 * Profiles that have their own user manual, from the most to the least permissions.
	 *
	 * Each one has a folder in manual/ with one file per locale.
	 *
	 * @since 26.11.11
	 * @return string[]
	 */
	public static function get_manual_profiles() {
		return array( 'admin', DFXPRL_Permissions::PERMISSION_MANAGER, DFXPRL_Permissions::PERMISSION_MESSAGE_MANAGER, DFXPRL_Permissions::PERMISSION_READ_ONLY );
	}

	/**
	 * Translated name of a manual profile.
	 *
	 * @since 26.11.11
	 * @param string $profile One of get_manual_profiles().
	 * @return string
	 */
	public static function get_manual_profile_label( $profile ) {
		if ( 'admin' === $profile ) {
			return __( 'Plugin Administrator', 'dfx-parish-retreat-letters' );
		}
		return DFXPRL_Permissions::get_permission_level_label( $profile );
	}

	/**
	 * Manuals the current user can read, the one for their highest profile first.
	 *
	 * Plugin administrators can read all of them, and retreat managers also the ones
	 * of the profiles they give to their team.
	 *
	 * @since 26.11.11
	 * @return string[] Manual profiles.
	 */
	public function get_current_user_manual_profiles() {
		$profiles = self::get_manual_profiles();

		if ( $this->permissions->current_user_can_manage_plugin() ) {
			return $profiles;
		}

		$levels = $this->permissions->get_user_permission_levels( get_current_user_id() );
		if ( in_array( DFXPRL_Permissions::PERMISSION_MANAGER, $levels, true ) ) {
			return array_slice( $profiles, 1 );
		}

		$levels = array_values( array_intersect( $profiles, $levels ) );
		return $levels ? $levels : array( DFXPRL_Permissions::PERMISSION_READ_ONLY );
	}

	/**
	 * Get the path of the user manual for a profile and a locale.
	 *
	 * Uses the manual written for that exact locale, or else one in the same
	 * language (e.g. es_ES for es_MX, pt_PT for pt_BR), or else the English one.
	 *
	 * @since 26.11.11
	 * @param string $locale  WordPress locale, e.g. "es_ES".
	 * @param string $profile One of get_manual_profiles(); anything else means "admin".
	 * @return string Absolute path of the manual file.
	 */
	public static function get_manual_file( $locale, $profile = 'admin' ) {
		if ( ! in_array( $profile, self::get_manual_profiles(), true ) ) {
			$profile = 'admin';
		}
		$dir    = DFXPRL_PLUGIN_DIR . 'manual/' . $profile . '/';
		$locale = preg_replace( '/[^A-Za-z_]/', '', (string) $locale );

		if ( '' !== $locale && is_readable( $dir . $locale . '.html' ) ) {
			return $dir . $locale . '.html';
		}

		$language = strtolower( strtok( $locale, '_' ) );
		if ( '' !== $language ) {
			foreach ( (array) glob( $dir . '*.html' ) as $file ) {
				if ( strtolower( strtok( basename( $file, '.html' ), '_' ) ) === $language ) {
					return $file;
				}
			}
		}

		return $dir . 'en_US.html';
	}

	/**
	 * Point the screenshots of a manual, and their links to the full size image, to the plugin URL.
	 *
	 * @since 26.11.13
	 * @param string $html Manual HTML.
	 * @return string
	 */
	public static function link_manual_images( $html ) {
		return str_replace(
			array( 'src="images/', 'href="images/' ),
			array( 'src="' . DFXPRL_PLUGIN_URL . 'manual/images/', 'href="' . DFXPRL_PLUGIN_URL . 'manual/images/' ),
			$html
		);
	}

	/**
	 * Add a link to the user manual in the plugin row of the Plugins screen.
	 *
	 * @since 26.11.11
	 * @param array $links Plugin action links.
	 * @return array
	 */
	public function add_manual_action_link( $links ) {
		$links[] = '<a href="' . esc_url( admin_url( 'admin.php?page=dfxprl-manual' ) ) . '">' . esc_html__( 'Manual', 'dfx-parish-retreat-letters' ) . '</a>';
		return $links;
	}

	/**
	 * Show a link to the user manual at the top of every admin page of the plugin.
	 *
	 * @since 26.11.11
	 */
	public function render_manual_link() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only URL parameter for page scoping
		$page_param = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';
		if ( 'dfxprl-manual' === $page_param || ! in_array( $page_param, self::get_plugin_admin_page_slugs(), true ) ) {
			return;
		}
		?>
		<div class="dfxprl-manual-link">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=dfxprl-manual' ) ); ?>"><span class="dashicons dashicons-book" aria-hidden="true"></span> <?php esc_html_e( 'Manual', 'dfx-parish-retreat-letters' ); ?></a>
		</div>
		<?php
	}

	/**
	 * Render the user manual page.
	 *
	 * @since 26.11.11
	 */
	public function manual_page() {
		$profiles = $this->get_current_user_manual_profiles();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only URL parameter to choose a manual
		$profile = isset( $_GET['profile'] ) ? sanitize_key( wp_unslash( $_GET['profile'] ) ) : '';
		if ( ! in_array( $profile, $profiles, true ) ) {
			$profile = $profiles[0];
		}

		$file = self::get_manual_file( get_user_locale(), $profile );
		// The manual ships with the plugin; it is still filtered as post content
		$content = is_readable( $file ) ? file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file bundled with the plugin
		$content = self::link_manual_images( $content );
		?>
		<div class="wrap dfxprl-manual-wrap">
			<?php if ( count( $profiles ) > 1 ) : ?>
				<nav class="nav-tab-wrapper dfxprl-manual-profiles" aria-label="<?php esc_attr_e( 'User Manual', 'dfx-parish-retreat-letters' ); ?>">
					<?php foreach ( $profiles as $tab ) : ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=dfxprl-manual&profile=' . $tab ) ); ?>" class="nav-tab<?php echo $tab === $profile ? ' nav-tab-active' : ''; ?>"<?php echo $tab === $profile ? ' aria-current="page"' : ''; ?>><?php echo esc_html( self::get_manual_profile_label( $tab ) ); ?></a>
					<?php endforeach; ?>
				</nav>
			<?php endif; ?>
			<?php echo wp_kses_post( $content ); ?>
		</div>
		<?php
	}

	/**
	 * Check if current user has any level of retreat access.
	 *
	 * @since 1.3.0
	 * @return bool True if user has retreat access.
	 */
	private function user_has_retreat_access() {
		// Plugin administrators always have access
		if ( $this->permissions->current_user_can_manage_plugin() ) {
			return true;
		}

		// Check if user has permissions for any retreats
		$accessible_retreats = $this->permissions->get_user_accessible_retreats( get_current_user_id() );
		return ! empty( $accessible_retreats );
	}

	/**
	 * Hide the messages submenu item from displaying in the admin menu.
	 *
	 * @since 1.2.1
	 */
	public function hide_messages_submenu() {
		$style = '#toplevel_page_dfxprl-retreats .wp-submenu li[class*="dfxprl-messages"],
		#toplevel_page_dfxprl-retreats .wp-submenu a[href$="page=dfxprl-messages"],
		#toplevel_page_dfxprl-retreats .wp-submenu a[href$="page=dfxprl-manual"] {
			display: none !important;
		}';

		wp_add_inline_style( 'dfxprl-admin-styles', $style );
	}

	/**
	 * Compact numeric date format for the lists, e.g. 09/04/1975.
	 *
	 * @since 26.11.14
	 * @return string PHP date format.
	 */
	public static function short_date_format() {
		/* translators: Compact numeric date shown in lists, as a PHP date format (https://www.php.net/manual/datetime.format.php), e.g. d/m/Y */
		return _x( 'm/d/Y', 'short date format', 'dfx-parish-retreat-letters' );
	}

	/**
	 * Format a UTC datetime from the database in the site timezone, with translated month and day names.
	 *
	 * get_date_from_gmt() leaves them in English.
	 *
	 * @since 26.11.13
	 * @param string $utc    UTC datetime (Y-m-d H:i:s).
	 * @param string $format PHP date format.
	 * @return string
	 */
	public static function format_utc_date( $utc, $format ) {
		$timestamp = strtotime( $utc . ' UTC' );
		return false === $timestamp ? '' : (string) wp_date( $format, $timestamp );
	}

	/**
	 * Return the list of admin page slugs registered by this plugin.
	 *
	 * Used to scope admin assets and notices to the plugin's own screens.
	 *
	 * @since 26.05.13
	 * @return array<int, string>
	 */
	public static function get_plugin_admin_page_slugs() {
		return array(
			'dfxprl-retreats',
			'dfxprl-retreats-add',
			'dfxprl-messages',
			'dfxprl-privacy',
			'dfxprl-global-settings',
			'dfxprl-manual',
		);
	}

	/**
	 * Render a warning notice on the plugin's admin pages when the user is on Internet Explorer.
	 *
	 * @since 26.05.13
	 */
	public function maybe_render_ie_unsupported_notice() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only URL parameter for page scoping
		$page_param = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';
		if ( ! in_array( $page_param, self::get_plugin_admin_page_slugs(), true ) ) {
			return;
		}

		if ( empty( $_SERVER['HTTP_USER_AGENT'] ) ) {
			return;
		}
		$ua = sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) );
		$is_ie = ( strpos( $ua, 'MSIE ' ) !== false ) || ( strpos( $ua, 'Trident/' ) !== false );
		if ( ! $is_ie ) {
			return;
		}

		?>
		<div class="notice notice-warning">
			<p>
				<strong><?php esc_html_e( 'Internet Explorer is not supported.', 'dfx-parish-retreat-letters' ); ?></strong>
				<?php esc_html_e( 'This plugin (including the letter print view) requires a modern browser. Please use Microsoft Edge, Google Chrome, Mozilla Firefox or Safari.', 'dfx-parish-retreat-letters' ); ?>
			</p>
		</div>
		<?php
	}

	/**
	 * Enqueue admin scripts and styles.
	 *
	 * @since 1.0.0
	 * @param string $hook_suffix The current admin page.
	 */
	public function enqueue_admin_scripts( $hook_suffix ) {
		$our_pages = self::get_plugin_admin_page_slugs();

		$page_param = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- URL parameter check for asset loading

		if ( ! in_array( $page_param, $our_pages, true ) ) {
			return;
		}

		wp_enqueue_script( 'jquery' );

		// Enqueue admin styles
		wp_register_style( 'dfxprl-admin-styles', false );
		wp_enqueue_style( 'dfxprl-admin-styles' );

		// Add base admin styles
		$base_styles = '
		#permission-management-section {
			margin-top: 20px;
			padding: 20px;
		}
		.permission-badge {
			display: inline-block;
			padding: 3px 8px;
			border-radius: 3px;
			font-size: 11px;
			font-weight: 600;
			text-transform: uppercase;
		}
		.permission-badge.permission-manager {
			background: #d4edda;
			color: #155724;
		}
		.permission-badge.permission-message_manager {
			background: #fff3cd;
			color: #856404;
		}
		.permission-badge.permission-read_only {
			background: #e2e3e5;
			color: #383d41;
		}
		/* Out-ranks .wp-core-ui select, which sets a bigger font and leaves the arrow over the text */
		.wp-core-ui select.dfxprl-change-permission {
			max-width: 100%;
			min-height: 26px;
			padding: 0 24px 0 8px;
			font-size: 12px;
			line-height: 2;
		}
		.dfxprl-change-permission.permission-manager {
			background-color: #d4edda;
		}
		.dfxprl-change-permission.permission-message_manager {
			background-color: #fff3cd;
		}
		.dfxprl-change-permission.permission-read_only {
			background-color: #e2e3e5;
		}
				.dfxprl-permissions-list, .dfxprl-invitations-list {
			margin-bottom: 15px;
		}
		.dfxprl-permission-item, .dfxprl-invitation-item {
			padding: 10px;
			border: 1px solid #ddd;
			border-radius: 4px;
			margin-bottom: 8px;
			background: #fff;
		}
		.dfxprl-status-grid {
			display: grid;
			grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
			gap: 20px;
			margin-bottom: 30px;
		}
		.dfxprl-status-item {
			padding: 20px;
			border: 1px solid #ddd;
			border-radius: 8px;
			background: #fff;
			text-align: center;
		}
		.dfxprl-status-item.status-good {
			border-color: #46b450;
			background: #f7fcf7;
		}
		.dfxprl-status-item.status-warning {
			border-color: #ffb900;
			background: #fffbf0;
		}
		.dfxprl-tab-wrapper {
			display: flex;
			gap: 0;
			margin-bottom: 0;
			border-bottom: 1px solid #ccc;
		}
		.dfxprl-tab-button {
			background: #f1f1f1;
			border: 1px solid #ccc;
			border-bottom: none;
			padding: 6px 14px;
			cursor: pointer;
			margin-right: 2px;
			border-radius: 3px 3px 0 0;
		}
		.dfxprl-tab-button.active {
			background: #fff;
			font-weight: 600;
			border-bottom: 1px solid #fff;
			margin-bottom: -1px;
		}
		.dfxprl-tab-content {
			display: none;
		}
		.dfxprl-tab-content.active {
			display: block;
			border: 1px solid #ccc;
			border-top: none;
			padding: 16px;
			background: #fff;
		}
	.dfxprl-stats-grid {
		display: grid;
		grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
		gap: 20px;
		margin-bottom: 30px;
	}
	.dfxprl-stat-item {
		padding: 20px;
		border: 1px solid #ddd;
		border-radius: 8px;
		background: #fff;
		text-align: center;
	}
	.dfxprl-stat-number {
		display: block;
		font-size: 2em;
		font-weight: 700;
		color: #2271b1;
	}
	.dfxprl-stat-label {
		display: block;
		font-size: 0.9em;
		color: #555;
		margin-top: 4px;
	}
	.dfxprl-privacy-tools {
		display: flex;
		flex-wrap: wrap;
		gap: 20px;
		margin-bottom: 30px;
	}
	.dfxprl-tool-section {
		flex: 1 1 300px;
		padding: 20px;
		border: 1px solid #ddd;
		border-radius: 8px;
		background: #fff;
	}
	.dfxprl-tool-section h3 {
		margin-top: 0;
	}
	.dfxprl-gdpr-tools {
		display: flex;
		flex-wrap: wrap;
		gap: 20px;
		margin-top: 10px;
	}
	.dfxprl-gdpr-export, .dfxprl-gdpr-erase {
		flex: 1 1 260px;
		display: flex;
		flex-direction: column;
		gap: 8px;
	}
	.dfxprl-user-search {
		position: relative;
	}
	#user-search-results {
		position: absolute;
		z-index: 100;
		background: #fff;
		border: 1px solid #ddd;
		border-top: none;
		width: 100%;
		max-height: 200px;
		overflow-y: auto;
	}
	.dfxprl-search-result-item {
		padding: 8px;
		border-bottom: 1px solid #eee;
		display: flex;
		align-items: center;
		gap: 8px;
		flex-wrap: wrap;
	}
	.dfxprl-search-result-item:hover {
		background: #f0f0f0;
	}
	.dfxprl-search-error, .dfxprl-no-results {
		padding: 8px;
		color: #666;
	}
	.dfxprl-search-error {
		color: #d63638;
	}

	/* Custom attendant fields editor */
	.dfxprl-cf-card {
		border: 1px solid #c3c4c7;
		border-radius: 4px;
		background: #fff;
		padding: 12px;
		margin-bottom: 12px;
	}
	.dfxprl-cf-row {
		display: flex;
		flex-wrap: wrap;
		gap: 12px 20px;
		align-items: flex-end;
		margin-bottom: 8px;
	}
	.dfxprl-cf-row > label:not(.dfxprl-cf-check) {
		display: flex;
		flex-direction: column;
		gap: 4px;
		font-weight: 600;
	}
	.dfxprl-cf-row > label input,
	.dfxprl-cf-row > label select,
	.dfxprl-cf-row > label textarea {
		font-weight: normal;
		max-width: 100%;
	}
	.dfxprl-remove-custom-field {
		margin-left: auto !important;
	}
	/* Attendants list column reordering */
	.dfxprl-column-order-help {
		clear: both;
		padding-top: 6px;
	}
	.dfxprl-attendants-table[data-retreat-id] th[data-column] {
		position: relative;
	}
	/* The drag handle floats over the header corner and only shows on hover, so it takes no room */
	.dfxprl-column-handle {
		position: absolute;
		left: 1px;
		top: 1px;
		cursor: move;
		color: #2271b1;
		background: rgba(255, 255, 255, 0.9);
		border-radius: 2px;
		font-size: 14px;
		width: 14px;
		height: 14px;
		opacity: 0;
		transition: opacity 0.1s;
	}
	.dfxprl-attendants-table th:hover .dfxprl-column-handle,
	.dfxprl-attendants-table th.ui-sortable-helper .dfxprl-column-handle {
		opacity: 1;
	}
	/* Narrow columns for counters and the contact log button */
	.dfxprl-attendants-table th[data-column="physical_letters"],
	.dfxprl-attendants-table th[data-column="total_letters"],
	.dfxprl-attendants-table th[data-column="contact_log"] {
		width: 80px;
	}
	/* The action buttons need more room than the other columns of the fixed layout */
	.dfxprl-attendants-table th.dfxprl-column-actions {
		width: 160px;
	}
	.dfxprl-attendants-table td .button-small {
		white-space: normal;
		height: auto;
		max-width: 100%;
	}
	/* Long header words (e.g. "Incompatibilities") break instead of running into the next column */
	.dfxprl-attendants-table thead th {
		overflow-wrap: break-word;
		hyphens: auto;
	}
	/* WordPress floats the label of sortable headers, which then takes the width of its longest word */
	.dfxprl-attendants-table thead th.sortable a > span:first-child,
	.dfxprl-attendants-table thead th.sorted a > span:first-child {
		max-width: 100%;
	}
	.dfxprl-attendants-table th.dfxprl-column-placeholder {
		background: #f0f6fc;
		border: 1px dashed #2271b1;
	}
	.dfxprl-attendants-table th.ui-sortable-helper {
		background: #fff;
		box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
	}
	/* Freeze the header row of the attendants list when scrolling the page.
	   The selector must out-rank two existing position rules on these cells:
	   WordPress core (.wp-list-table th.sortable, position relative) and the
	   plugin drag rule (.dfxprl-attendants-table[data-retreat-id] th[data-column],
	   position relative, specificity 0,3,1). The data-retreat-id variant below
	   matches and wins; the plain one covers the table when column reordering is
	   not available (no data-retreat-id attribute). */
	.wp-list-table.dfxprl-attendants-table thead th,
	.wp-list-table.dfxprl-attendants-table[data-retreat-id] thead th {
		position: -webkit-sticky;
		position: sticky;
		top: 0; /* the top of the scroll pane around the list */
		z-index: 11;
		background: #f6f7f7;
	}
	.wp-list-table.dfxprl-attendants-table thead th.sorted {
		background: #f0f0f1;
	}
	/* While reordering columns, drop the stickiness so jQuery UI measures offsets correctly */
	.wp-list-table.dfxprl-attendants-table.dfxprl-reordering[data-retreat-id] thead th {
		position: static;
	}
	/* On a computer the list scrolls inside its own pane, like a spreadsheet:
	   each column takes the width its content needs (no more words cut in two),
	   and the header row and the first column stay in sight */
	@media screen and (min-width: 783px) {
		.dfxprl-table-scroll {
			overflow: auto;
			max-height: calc(100vh - 150px);
			min-height: 300px;
			border: 1px solid #c3c4c7;
			background: #fff;
		}
		.dfxprl-table-scroll > .wp-list-table {
			border: none;
			table-layout: auto;
		}
		/* Dense cells, so as many columns as possible fit on the screen */
		.wp-list-table.dfxprl-attendants-table td,
		.wp-list-table.dfxprl-attendants-table th {
			padding: 6px 8px;
			overflow-wrap: normal;
			word-break: normal;
		}
		.wp-list-table.dfxprl-attendants-table thead th {
			font-size: 13px;
			line-height: 1.3;
			white-space: normal;
			hyphens: auto;
			vertical-align: bottom;
		}
		.dfxprl-attendants-table td {
			max-width: 220px;
		}
		.dfxprl-attendants-table td small {
			display: inline-block;
			line-height: 1.4;
			overflow-wrap: anywhere;
		}
		.dfxprl-attendants-table td[data-column="date_of_birth"] {
			white-space: nowrap;
		}
		/* The full name on one line, or the surnames under the name when not all the columns fit (see admin.js) */
		.dfxprl-attendants-table td[data-column="name"] {
			white-space: nowrap;
		}
		.dfxprl-attendants-table.dfxprl-compact-names td[data-column="name"] .dfxprl-card-surnames {
			display: block;
		}
		/* Whether the name column is sorted by name or by surnames, on its own line under the header */
		.dfxprl-attendants-table .dfxprl-sort-detail {
			display: block;
			clear: both;
			font-weight: 400;
		}
		.dfxprl-attendants-table td[data-column="emergency_contact"] {
			min-width: 140px;
		}
		/* Long texts wrap; empty ones take no more room than their header */
		.dfxprl-attendants-table td[data-column="notes"],
		.dfxprl-attendants-table td[data-column="internal_notes"],
		.dfxprl-attendants-table td[data-column="incompatibilities"] {
			max-width: 200px;
		}
		.dfxprl-attendants-table td[data-column="messages"] > .dfxprl-cell-value > a,
		.dfxprl-attendants-table td[data-column="messages"] > .dfxprl-cell-value > span {
			white-space: nowrap;
		}
		.dfxprl-attendants-table td[data-column="messages"] small {
			white-space: normal;
		}
		.dfxprl-attendants-table th[data-column="physical_letters"],
		.dfxprl-attendants-table th[data-column="total_letters"],
		.dfxprl-attendants-table th[data-column="contact_log"] {
			width: auto;
			min-width: 56px;
		}
		/* The actions stay at the right edge, always within reach */
		.wp-list-table.dfxprl-attendants-table th.dfxprl-column-actions,
		.dfxprl-attendants-table tbody tr > td:last-child {
			position: -webkit-sticky;
			position: sticky;
			right: 0;
			width: 190px;
			min-width: 190px;
			box-shadow: -1px 0 0 #dcdcde;
		}
		.dfxprl-attendants-table tbody tr > td:last-child {
			z-index: 2;
			background: #fff;
		}
		.dfxprl-attendants-table.striped tbody tr:nth-child(odd) > td:last-child {
			background: #f6f7f7;
		}
		.wp-list-table.dfxprl-attendants-table th.dfxprl-column-actions {
			z-index: 12;
		}
		.dfxprl-attendants-table thead th {
			white-space: normal;
			hyphens: manual;
			vertical-align: bottom;
			min-width: 60px;
		}
		/* The first column (the name, unless moved) stays put when scrolling sideways */
		.dfxprl-attendants-table tbody tr > td:first-child,
		.wp-list-table.dfxprl-attendants-table thead tr > th:first-child,
		.wp-list-table.dfxprl-attendants-table[data-retreat-id] thead tr > th:first-child {
			position: -webkit-sticky;
			position: sticky;
			left: 0;
			box-shadow: 1px 0 0 #dcdcde;
		}
		.dfxprl-attendants-table tbody tr > td:first-child {
			z-index: 2;
			background: #fff;
		}
		.dfxprl-attendants-table.striped tbody tr:nth-child(odd) > td:first-child {
			background: #f6f7f7;
		}
		.wp-list-table.dfxprl-attendants-table thead tr > th:first-child,
		.wp-list-table.dfxprl-attendants-table[data-retreat-id] thead tr > th:first-child {
			z-index: 12;
		}
		/* While reordering columns, nothing is sticky so jQuery UI measures offsets correctly */
		.wp-list-table.dfxprl-attendants-table.dfxprl-reordering thead tr > th:first-child,
		.dfxprl-attendants-table.dfxprl-reordering tbody tr > td:first-child,
		.wp-list-table.dfxprl-attendants-table.dfxprl-reordering th.dfxprl-column-actions,
		.dfxprl-attendants-table.dfxprl-reordering tbody tr > td:last-child {
			position: static;
		}
	}
	/* Inline editing in the attendants list */
	.dfxprl-attendants-table td.dfxprl-inline-editable {
		cursor: pointer;
	}
	.dfxprl-attendants-table td.dfxprl-inline-editable:not(.dfxprl-inline-editing):hover {
		background: #f0f6fc;
		box-shadow: inset 0 0 0 1px #72aee6;
	}
	.dfxprl-inline-editor .dfxprl-inline-input {
		width: 100%;
		max-width: 100%;
		box-sizing: border-box;
	}
	.dfxprl-inline-editor .dfxprl-inline-input + .dfxprl-inline-input {
		margin-top: 4px;
	}
	.dfxprl-inline-buttons {
		margin-top: 4px;
		white-space: nowrap;
	}
	/* Contact log modal */
	#dfxprl-log-modal .dfxprl-modal-dialog {
		max-width: 720px;
	}
	#dfxprl-log-modal .dfxprl-modal-header h3 {
		color: inherit;
		padding-right: 30px;
	}
	#dfxprl-log-modal .dfxprl-modal-body {
		max-height: 70vh;
		overflow-y: auto;
	}
	.dfxprl-open-log {
		display: inline-flex;
		align-items: center;
		gap: 2px;
		text-decoration: none;
	}
	.dfxprl-open-log .dashicons {
		font-size: 18px;
		width: 18px;
		height: 18px;
	}
	/* Attendant contact log */
	.dfxprl-log-entry {
		border-left: 3px solid #2271b1;
		background: #fff;
		padding: 8px 12px;
		margin-bottom: 10px;
	}
	.dfxprl-log-entry-deleted {
		border-left-color: #d63638;
		opacity: 0.75;
	}
	.dfxprl-log-entry-meta {
		color: #50575e;
		font-size: 12px;
	}
	.dfxprl-log-entry-content p {
		margin: 6px 0;
	}
	.dfxprl-log-entry-actions .button {
		margin-right: 6px;
	}
	.dfxprl-log-history ol {
		margin: 6px 0 0 20px;
		font-size: 12px;
	}
	.dfxprl-log-deleted {
		margin-top: 10px;
	}
	.dfxprl-log-deleted summary,
	.dfxprl-log-history summary {
		cursor: pointer;
	}
	/* The save buttons of the long forms stay at the bottom of the screen, so there is no need to scroll down to save */
	.dfxprl-sticky-submit {
		position: -webkit-sticky;
		position: sticky;
		bottom: 0;
		z-index: 20;
		margin: 20px -12px 0;
		padding: 12px !important;
		background: #f0f0f1;
		border-top: 1px solid #dcdcde;
		box-shadow: 0 -2px 6px rgba(0, 0, 0, 0.06);
	}
	.dfxprl-sticky-submit .button {
		margin: 0 6px 0 0;
	}
	/* On a computer the plugin credits go after the page instead of floating over its bottom part */
	.dfxprl-plugin-footer {
		margin-top: 30px;
		padding: 10px 0;
		border-top: 1px solid #dcdcde;
	}
	.dfxprl-plugin-footer p {
		margin: 0;
		color: #666;
		font-size: 12px;
		text-align: right;
	}
	.dfxprl-plugin-footer .dfxprl-footer-short {
		display: none;
	}
	/* Action buttons of the attendants list: an icon next to the words */
	.dfxprl-icon-actions {
		display: inline-flex;
		flex-wrap: wrap;
		gap: 4px;
		margin-bottom: 4px;
	}
	.wp-core-ui .button.dfxprl-icon-button {
		display: inline-flex;
		align-items: center;
		justify-content: center;
		gap: 4px;
		min-width: 30px;
		margin: 0;
		padding: 0 6px;
	}
	.dfxprl-icon-button .dashicons {
		font-size: 17px;
		width: 17px;
		height: 17px;
	}
	.wp-core-ui .button.dfxprl-icon-button.button-link-delete {
		color: #b32d2e;
		border-color: #b32d2e;
	}
	.dfxprl-icon-button.dfxprl-busy {
		cursor: progress;
		opacity: 0.6;
	}
	/* The totals of letters as big numbers only show on phones */
	.dfxprl-card-total,
	.dfxprl-retreat-total {
		display: none;
	}
	/* Mobile sort: hidden on desktop */
	.dfxprl-mobile-sort {
		display: none;
	}

	/* Responsive: convert data tables to card lists on narrow screens */
	@media screen and (max-width: 782px) {
		.dfxprl-mobile-sort {
			display: block;
			margin-bottom: 12px;
			padding: 10px;
			background: #fff;
			border: 1px solid #ddd;
			border-radius: 4px;
		}
		.dfxprl-mobile-sort label {
			font-weight: 600;
			margin-right: 8px;
		}
		.dfxprl-mobile-sort select {
			max-width: 100%;
		}
		/* Two-column layout: stack sidebar below content */
		#post-body.columns-2 {
			display: flex;
			flex-direction: column;
		}
		#post-body.columns-2 #postbox-container-1 {
			width: 100% !important;
			float: none !important;
			margin-right: 0 !important;
			order: 2;
		}
		#post-body.columns-2 #post-body-content {
			width: 100% !important;
			float: none !important;
			margin-right: 0 !important;
			order: 1;
		}

		/* form-table: stack label above input */
		.form-table th,
		.form-table td {
			display: block;
			width: 100%;
			padding-left: 0;
			padding-right: 0;
		}
		.form-table th {
			padding-bottom: 4px;
		}

		/* wp-list-table card view */
		.wp-list-table.widefat thead {
			display: none;
		}
		.wp-list-table.widefat tbody tr {
			display: block;
			border: 1px solid #ddd;
			border-radius: 6px;
			margin-bottom: 12px;
			padding: 12px;
			background: #fff;
		}
		/* Each value sits next to its label, so a card takes half the height */
		.wp-list-table.widefat tbody td {
			display: block !important;
			width: 100% !important;
			box-sizing: border-box;
			min-height: 26px;
			padding: 4px 0 4px 38%;
			border: none;
			text-align: left;
			position: relative;
			overflow-wrap: anywhere;
		}
		.wp-list-table.widefat tbody td[data-colname]::before {
			content: attr(data-colname);
			position: absolute !important;
			display: block !important;
			left: 0;
			top: 6px;
			width: 35% !important;
			white-space: normal !important;
			overflow: visible !important;
			text-overflow: clip !important;
			overflow-wrap: break-word;
			hyphens: auto;
			font-weight: 600;
			font-size: 11px;
			line-height: 1.4;
			text-transform: uppercase;
			color: #555;
		}
		.wp-list-table.widefat tbody td p {
			margin: 0 0 4px;
		}
		/* The last cell holds the action buttons: label above them, buttons across the whole card */
		.wp-list-table.widefat tbody td:last-child {
			padding: 8px 0 0;
			margin-top: 6px;
			border-top: 1px solid #eee;
		}
		.wp-list-table.widefat tbody td:last-child::before {
			position: static !important;
			width: auto !important;
			margin-bottom: 4px;
		}
		.wp-list-table.widefat tbody td:last-child .button {
			margin: 0 4px 6px 0;
		}
		/* Attendant cards: label and value side by side, each line as tall as the longer of both */
		.wp-list-table.dfxprl-attendants-table tbody td[data-colname] {
			display: flex !important;
			gap: 8px;
			padding-left: 0;
		}
		.wp-list-table.dfxprl-attendants-table tbody td[data-colname]::before {
			position: static !important;
			flex: 0 0 35%;
		}
		.wp-list-table.dfxprl-attendants-table tbody td[data-colname] > .dfxprl-cell-value {
			flex: 1 1 auto;
			min-width: 0;
		}
		.wp-list-table.dfxprl-attendants-table tbody td:last-child {
			display: block !important;
		}
		/* The attendant name is the title of the card */
		.wp-list-table.dfxprl-attendants-table tbody td[data-column="name"] {
			padding-left: 0;
			font-size: 16px;
		}
		.wp-list-table.dfxprl-attendants-table tbody td[data-column="name"]::before {
			display: none !important;
		}
		/* ...and the total of letters as a big number on the right of the title, before the rest of the fields */
		.wp-list-table.dfxprl-attendants-table tbody td[data-column="name"] > .dfxprl-cell-value {
			display: flex;
			flex-direction: row-reverse;
			justify-content: space-between;
			align-items: center;
			gap: 12px;
		}
		.wp-list-table.dfxprl-attendants-table .dfxprl-card-total {
			display: flex;
			flex-direction: column;
			align-items: center;
			flex-shrink: 0;
			min-width: 64px;
			padding: 4px 8px;
			border-radius: 6px;
			background: #f0f6fc;
			color: #1d2327;
			line-height: 1.1;
		}
		.wp-list-table.dfxprl-attendants-table .dfxprl-card-total strong {
			font-size: 28px;
			font-weight: 700;
		}
		.wp-list-table.dfxprl-attendants-table .dfxprl-card-total small {
			font-size: 10px;
			text-transform: uppercase;
			text-align: center;
			color: #50575e;
		}
		.wp-list-table.dfxprl-attendants-table tbody td[data-column="total_letters"] {
			display: none !important;
		}
		/* The total of letters of the retreat, big, above the list, with its detail in the same box */
		.dfxprl-letters-summary .dfxprl-retreat-total {
			display: block;
			margin: 4px 0 8px;
			padding: 10px 14px;
			border-radius: 6px;
			background: #f0f6fc;
			border: 1px solid #c5d9ed;
			color: #1d2327;
		}
		.dfxprl-retreat-total-number {
			display: flex;
			align-items: baseline;
			gap: 10px;
		}
		.dfxprl-letters-summary .dfxprl-retreat-total strong {
			font-size: 40px;
			font-weight: 700;
			line-height: 1;
		}
		.dfxprl-retreat-total-detail {
			display: block;
			margin-top: 6px;
			font-size: 14px;
			color: #3c434a;
		}
		.dfxprl-letters-summary .dfxprl-letters-line {
			display: none;
		}
		.dfxprl-letters-summary .dfxprl-retreat-total small {
			font-size: 13px;
			font-weight: 600;
			text-transform: uppercase;
			color: #50575e;
		}
		/* Empty values only take room on a phone */
		.wp-list-table.dfxprl-attendants-table tbody td.dfxprl-empty-cell:not(.dfxprl-inline-editing) {
			display: none !important;
		}
		/* The column headers are hidden, so there is nothing to drag */
		.dfxprl-column-order-help {
			display: none;
		}

		/* Filters and pagination. WordPress hides the actions above a list on
		   small screens, which took the attendant filters and the CSV buttons away */
		.tablenav.top .actions {
			display: block;
		}
		.tablenav {
			height: auto;
		}
		.tablenav .tablenav-pages,
		.tablenav .alignleft.actions,
		.tablenav .alignright.actions {
			float: none;
			width: 100%;
			margin: 0 0 8px;
			padding: 0;
		}
		.tablenav .actions .button {
			margin: 0 4px 6px 0;
		}
		.tablenav details .form-table input.regular-text,
		.tablenav details .form-table select {
			width: 100%;
			max-width: 100%;
		}

		/* Custom fields of the retreat: one field per line, as wide as the card */
		.dfxprl-cf-row > label:not(.dfxprl-cf-check) {
			flex: 1 1 100%;
			min-width: 0;
		}
		.dfxprl-cf-row > label input.regular-text,
		.dfxprl-cf-row > label select,
		.dfxprl-cf-row > label textarea {
			width: 100%;
			box-sizing: border-box;
		}

		.dfxprl-sticky-submit .button {
			margin-bottom: 6px;
		}
		/* The credits float at the bottom of the screen in a single short line */
		.dfxprl-plugin-footer {
			position: fixed;
			left: 0;
			right: 0;
			bottom: 0;
			z-index: 1000;
			margin: 0;
			padding: 4px 10px;
			background: #f0f0f1;
			border-top: 1px solid #dcdcde;
		}
		.dfxprl-plugin-footer .dfxprl-footer-long {
			display: none;
		}
		.dfxprl-plugin-footer .dfxprl-footer-short {
			display: block;
			overflow: hidden;
			white-space: nowrap;
			text-overflow: ellipsis;
			font-size: 11px;
			line-height: 18px;
			text-align: center;
		}
		/* Room for the credits line: the end of the page and the save buttons stay above it */
		#wpbody-content {
			padding-bottom: 40px;
		}
		.dfxprl-sticky-submit {
			bottom: 27px;
		}

		/* Access level drop-down: room for the arrow with the bigger mobile font */
		.wp-core-ui select.dfxprl-change-permission {
			padding-right: 28px;
		}
	}
			';

		wp_add_inline_style( 'dfxprl-admin-styles', $base_styles );

		// The manual page, and the link to it shown on every page of the plugin
		wp_enqueue_style( 'dfxprl-admin-manual', DFXPRL_PLUGIN_URL . 'assets/css/admin-manual.css', array(), DFXPRL_VERSION );

		// Enqueue Select2 for user management on global settings page
		if ( isset( $_GET['page'] ) && sanitize_text_field( wp_unslash( $_GET['page'] ) ) === 'dfxprl-global-settings' ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- URL parameter check for asset loading      
			wp_enqueue_script( 'select2' );
			wp_enqueue_style( 'select2' );

			// Initialize Select2 for user selection
			$placeholder_text = esc_js( __( 'Choose a user...', 'dfx-parish-retreat-letters' ) );
			$select2_init = sprintf(
				'jQuery(document).ready(function($) {
	if ($.fn.select2) {
		$(".dfxprl-user-select").select2({
			placeholder: "%s",
			allowClear: true,
			width: "100%%"
		});
	}
});',
				$placeholder_text
			);
			wp_add_inline_script( 'select2', $select2_init );
		}

		wp_enqueue_script(
			'dfxprl-retreats-admin',
			DFXPRL_PLUGIN_URL . 'includes/admin.js',
			array( 'jquery', 'jquery-ui-sortable' ),
			DFXPRL_VERSION,
			true
		);

		// Enqueue retreat edit script when editing a retreat
		$retreat_id = absint( $_GET['edit'] ?? $_GET['retreat_id'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- URL parameter check for asset loading
		if ( $retreat_id > 0 && isset( $_GET['page'] ) && sanitize_text_field( wp_unslash( $_GET['page'] ) ) === 'dfxprl-retreats-add' ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- URL parameter check for asset loading
			wp_enqueue_script(
				'dfxprl-retreat-edit',
				DFXPRL_PLUGIN_URL . 'assets/js/admin-retreat-edit.js',
				array( 'jquery' ),
				DFXPRL_VERSION,
				true
			);

			wp_localize_script(
				'dfxprl-retreat-edit',
				'dfxprlRetreatEdit',
				array(
					'nonce'     => wp_create_nonce( 'dfxprl_retreats_nonce' ),
					'retreatId' => $retreat_id,
					'i18n'      => array(
						'searchFailed'             => __( 'Search failed. Please try again.', 'dfx-parish-retreat-letters' ),
						'noUsersFound'             => __( 'No users found.', 'dfx-parish-retreat-letters' ),
						'selectRole'               => __( 'Select role...', 'dfx-parish-retreat-letters' ),
						'retreatManager'           => __( 'Retreat Manager', 'dfx-parish-retreat-letters' ),
						'messageManager'           => __( 'Message Manager', 'dfx-parish-retreat-letters' ),
						'readOnly'                 => __( 'Read Only', 'dfx-parish-retreat-letters' ),
						'grant'                    => __( 'Grant', 'dfx-parish-retreat-letters' ),
						'pleaseSelectRole'         => __( 'Please select a role.', 'dfx-parish-retreat-letters' ),
						'failedToGrantPermission'  => __( 'Failed to grant permission. Please try again.', 'dfx-parish-retreat-letters' ),
						'failedToRevokePermission' => __( 'Failed to revoke permission. Please try again.', 'dfx-parish-retreat-letters' ),
						'failedToChangePermission' => __( 'Failed to change the access level. Please try again.', 'dfx-parish-retreat-letters' ),
						'failedToSendInvitation'   => __( 'Failed to send invitation. Please try again.', 'dfx-parish-retreat-letters' ),
						'failedToCancelInvitation' => __( 'Failed to cancel invitation. Please try again.', 'dfx-parish-retreat-letters' ),
					),
				)
			);
		}

		// Enqueue GDPR tools script on privacy page
		if ( isset( $_GET['page'] ) && sanitize_text_field( wp_unslash( $_GET['page'] ) ) === 'dfxprl-privacy' ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- URL parameter check for asset loading
			wp_enqueue_script(
				'dfxprl-admin-gdpr',
				DFXPRL_PLUGIN_URL . 'assets/js/admin-gdpr.js',
				array( 'jquery' ),
				DFXPRL_VERSION,
				true
			);

			wp_localize_script(
				'dfxprl-admin-gdpr',
				'dfxprlGDPR',
				array(
					'ajaxurl' => admin_url( 'admin-ajax.php' ),
					'nonce'   => wp_create_nonce( 'dfxprl_gdpr_nonce' ),
					'i18n'    => array(
						'pleaseEnterIdentifier' => __( 'Please enter a sender name or email.', 'dfx-parish-retreat-letters' ),
						'confirmationText'      => __( 'ERASE ALL DATA', 'dfx-parish-retreat-letters' ),
						'invalidConfirmation'   => __( 'Please type "ERASE ALL DATA" to confirm.', 'dfx-parish-retreat-letters' ),
						'confirmErasure'        => __( 'Are you sure you want to permanently erase all data for this person? This action cannot be undone.', 'dfx-parish-retreat-letters' ),
						'erasing'               => __( 'Erasing...', 'dfx-parish-retreat-letters' ),
						'dataErased'            => __( 'Data has been permanently erased.', 'dfx-parish-retreat-letters' ),
						'erasureError'          => __( 'Error erasing data. Please try again.', 'dfx-parish-retreat-letters' ),
						'eraseDataButton'       => __( 'Erase Data', 'dfx-parish-retreat-letters' ),
					),
				)
			);
		}

		wp_localize_script(
			'dfxprl-retreats-admin',
			'dfxprlAdmin',
			array(
				'ajaxurl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'dfxprl_retreats_nonce' ),
				'messages' => array(
					'confirmDelete' => __( 'Are you sure you want to delete this retreat?', 'dfx-parish-retreat-letters' ),
					'confirmDeleteAttendant' => __( 'Permanently delete this attendant together with their messages, contact log and custom field values? This cannot be undone.', 'dfx-parish-retreat-letters' ),
					'pendingLettersTitle'    => __( 'Letters still to be returned', 'dfx-parish-retreat-letters' ),
					/* translators: %d: number of letters that can still be returned by email */
					'pendingLettersAttendant' => __( 'This attendant has letters still to be returned to their senders by email: %d. Return them before deleting the attendant.', 'dfx-parish-retreat-letters' ),
					/* translators: %d: number of letters that can still be returned by email */
					'pendingLettersRetreat'  => __( 'Withdrawn attendants of this retreat have letters still to be returned to their senders by email: %d. Return them before emptying the retreat.', 'dfx-parish-retreat-letters' ),
					/* translators: %d: number of letters that can still be returned by email */
					'returnPendingIntro'     => __( 'Letters of withdrawn attendants still to be returned to their senders by email: %d. Each one is sent back with its attachments and then deleted from the system. Remember to destroy the printed copies.', 'dfx-parish-retreat-letters' ),
					'returnPendingButton'    => __( 'Return the letters by email', 'dfx-parish-retreat-letters' ),
					'deleteWithoutReturnButton' => __( 'Delete without returning', 'dfx-parish-retreat-letters' ),
					/* translators: 1: number of the letter being sent, 2: total of letters */
					'returnProgress'         => __( 'Returning letter %1$d of %2$d...', 'dfx-parish-retreat-letters' ),
					'returnFailedIntro'      => __( 'These letters have not been returned and are still in the system:', 'dfx-parish-retreat-letters' ),
					/* translators: %d: number of letters */
					'forceDeleteAttendantWarning' => __( 'Letters still to be returned: %d. They will be deleted together with the attendant, and their senders will not get them back. This cannot be undone.', 'dfx-parish-retreat-letters' ),
					/* translators: %d: number of letters */
					'forceEmptyRetreatWarning' => __( 'Letters still to be returned: %d. They will be deleted when the retreat is emptied, and their senders will not get them back. This cannot be undone.', 'dfx-parish-retreat-letters' ),
					'forceConfirmCheckbox'   => __( 'I understand that these letters will be deleted without being returned', 'dfx-parish-retreat-letters' ),
					'emptyRetreatForced'     => __( 'The letters still to be returned will also be deleted without being returned.', 'dfx-parish-retreat-letters' ),
					'continueButton'         => __( 'Continue', 'dfx-parish-retreat-letters' ),
					'closeButton'            => __( 'Close', 'dfx-parish-retreat-letters' ),
					'returnLetterTitle'      => __( 'Return letter by email', 'dfx-parish-retreat-letters' ),
					'returnAllLettersTitle'  => __( 'Return all letters by email', 'dfx-parish-retreat-letters' ),
					'returnTo'               => __( 'To', 'dfx-parish-retreat-letters' ),
					'returnSubject'          => __( 'Subject', 'dfx-parish-retreat-letters' ),
					'returnAttachments'      => __( 'Attachments', 'dfx-parish-retreat-letters' ),
					'returnRecipients'       => __( 'Recipients', 'dfx-parish-retreat-letters' ),
					/* translators: %d: number of times the letter was printed */
					'returnPrintedWarning'   => __( 'This letter was printed %d times. Remember to destroy the printed copy.', 'dfx-parish-retreat-letters' ),
					'returnAllDetails'       => __( 'Each letter will be sent back to its sender with the configured email, and deleted once sent. Remember to destroy the printed copies.', 'dfx-parish-retreat-letters' ),
					'returnSendButton'       => __( 'Send and delete the letter', 'dfx-parish-retreat-letters' ),
					'returnSendAllButton'    => __( 'Send and delete the letters', 'dfx-parish-retreat-letters' ),
					'returnSending'          => __( 'Sending...', 'dfx-parish-retreat-letters' ),
					'returnError'            => __( 'The email could not be sent. The letter has not been deleted.', 'dfx-parish-retreat-letters' ),
					/* translators: 1: number of returned letters, 2: number of letters that could not be returned */
					'returnAllSummary'       => __( '%1$d letters returned and deleted. %2$d could not be returned and have been kept.', 'dfx-parish-retreat-letters' ),
					/* translators: %s: attendant name */
					'confirmWithdrawAttendant' => __( 'Withdraw %s from the retreat? They will move to the "Withdrawn attendants" tab, will not be editable and their message link will stop accepting letters. You can reactivate them at any time.', 'dfx-parish-retreat-letters' ),
					'statusChangeError' => __( 'Error updating the attendant. Please try again.', 'dfx-parish-retreat-letters' ),
					'confirmDeleteMessage' => __( 'Are you sure you want to delete this message? This action cannot be undone.', 'dfx-parish-retreat-letters' ),
					'deleteRetreatTitle' => __( 'Delete Retreat - Confirmation Required', 'dfx-parish-retreat-letters' ),
					'deleteWarning' => __( 'WARNING: This action cannot be undone!', 'dfx-parish-retreat-letters' ),
					'deleteWarningAttendants' => __( 'All attendants for this retreat will be permanently deleted', 'dfx-parish-retreat-letters' ),
					'deleteWarningLetters' => __( 'All letters and related information will be permanently deleted', 'dfx-parish-retreat-letters' ),
					'deleteWarningPermanent' => __( 'This action is irreversible and cannot be restored', 'dfx-parish-retreat-letters' ),
					'typeRetreatName' => __( 'To confirm deletion, please type the exact retreat name below:', 'dfx-parish-retreat-letters' ),
					'retreatNamePlaceholder' => __( 'Type retreat name here...', 'dfx-parish-retreat-letters' ),
					'withdrawAllAttendantsTitle' => __( 'Withdraw All Attendants - Confirmation Required', 'dfx-parish-retreat-letters' ),
					/* translators: %d: number of attendants */
					'withdrawAllAttendantsWarning' => __( 'You are about to withdraw ALL %d attendants of this retreat.', 'dfx-parish-retreat-letters' ),
					'withdrawAllAttendantsDetails' => __( 'They will move to the "Withdrawn attendants" tab, will not be editable and their message links will stop accepting letters. Nothing is deleted: you can reactivate them one by one, or delete them permanently from that tab.', 'dfx-parish-retreat-letters' ),
					'confirmationText' => __( 'WITHDRAW ALL ATTENDANTS', 'dfx-parish-retreat-letters' ),
					'typeConfirmation' => __( 'To confirm, type the text shown above exactly', 'dfx-parish-retreat-letters' ),
					'confirmationPlaceholder' => __( 'Type confirmation here...', 'dfx-parish-retreat-letters' ),
					'withdrawAllButton' => __( 'Withdraw All Attendants', 'dfx-parish-retreat-letters' ),
					'withdrawing' => __( 'Withdrawing...', 'dfx-parish-retreat-letters' ),
					'emptyRetreatTitle' => __( 'Empty Retreat - Confirmation Required', 'dfx-parish-retreat-letters' ),
					/* translators: %d: number of attendants */
					'emptyRetreatWarning' => __( 'You are about to permanently delete ALL %d attendants of this retreat, active and withdrawn.', 'dfx-parish-retreat-letters' ),
					'emptyRetreatDetails' => __( 'Their letters, files, print history, contact log and custom field values will also be deleted. The retreat, its settings, custom fields and managers are kept, so it can be reused. This cannot be undone.', 'dfx-parish-retreat-letters' ),
					'typeRetreatNameToEmpty' => __( 'To confirm, type the exact retreat name below:', 'dfx-parish-retreat-letters' ),
					'emptyRetreatButton' => __( 'Empty Retreat', 'dfx-parish-retreat-letters' ),
					'emptyingRetreat' => __( 'Emptying...', 'dfx-parish-retreat-letters' ),
					'translating' => __( 'Translating...', 'dfx-parish-retreat-letters' ),
					'translateOverwrite' => __( 'This language already has texts written. Replace them with the automatic translation?', 'dfx-parish-retreat-letters' ),
					'translateError' => __( 'The texts could not be translated. Please try again.', 'dfx-parish-retreat-letters' ),
					'deleteButton' => __( 'Delete Forever', 'dfx-parish-retreat-letters' ),
					'cancelButton' => __( 'Cancel', 'dfx-parish-retreat-letters' ),
					'deleting' => __( 'Deleting...', 'dfx-parish-retreat-letters' ),
					'deleteError' => __( 'Error deleting retreat. Please try again.', 'dfx-parish-retreat-letters' ),
					'generating' => __( 'Generating URL...', 'dfx-parish-retreat-letters' ),
					'generateError' => __( 'Error generating message URL. Please try again.', 'dfx-parish-retreat-letters' ),
					'urlGenerated' => __( 'Message URL generated successfully!', 'dfx-parish-retreat-letters' ),
					'urlCopied' => __( 'URL copied to clipboard!', 'dfx-parish-retreat-letters' ),
					'copyMessageUrl' => __( 'Copy Message URL', 'dfx-parish-retreat-letters' ),
					'copyMessage' => __( 'Copy Message', 'dfx-parish-retreat-letters' ),
					'copyError' => __( 'Failed to copy URL. Please copy it manually.', 'dfx-parish-retreat-letters' ),
					'invitationMessageTitle' => __( 'Invitation Message', 'dfx-parish-retreat-letters' ),
					'loadingMessage' => __( 'Loading message...', 'dfx-parish-retreat-letters' ),
					'loadMessageError' => __( 'Error loading invitation message. Please try again.', 'dfx-parish-retreat-letters' ),
					'messageCopied' => __( 'Message copied to clipboard!', 'dfx-parish-retreat-letters' ),
					'messageCopyError' => __( 'Failed to copy message. Please copy it manually.', 'dfx-parish-retreat-letters' ),
					'printing' => __( 'Preparing for print...', 'dfx-parish-retreat-letters' ),
					'printError' => __( 'Error preparing message for print. Please try again.', 'dfx-parish-retreat-letters' ),
					'downloading' => __( 'Downloading...', 'dfx-parish-retreat-letters' ),
					'downloadError' => __( 'Error downloading file. Please try again.', 'dfx-parish-retreat-letters' ),
					'messageDeleted' => __( 'Message deleted successfully.', 'dfx-parish-retreat-letters' ),
					'logError' => __( 'Error saving the contact log entry. Please try again.', 'dfx-parish-retreat-letters' ),
					'logEmpty' => __( 'Please enter a description.', 'dfx-parish-retreat-letters' ),
					'confirmDeleteLogEntry' => __( 'Are you sure you want to delete this contact log entry?', 'dfx-parish-retreat-letters' ),
					'save' => __( 'Save', 'dfx-parish-retreat-letters' ),
					'columnOrderError' => __( 'Error saving the column order. Please try again.', 'dfx-parish-retreat-letters' ),
					'contactLogTitle' => __( 'Contact Log', 'dfx-parish-retreat-letters' ),
					'yes' => __( 'Yes', 'dfx-parish-retreat-letters' ),
					'fieldRequired' => __( 'This field is required.', 'dfx-parish-retreat-letters' ),
					'nameLabel'     => __( 'Name', 'dfx-parish-retreat-letters' ),
					'surnamesLabel' => __( 'Surnames', 'dfx-parish-retreat-letters' ),
					'inlineError' => __( 'Error saving the field. Please try again.', 'dfx-parish-retreat-letters' ),
'confirmRemoveCustomField' => __( 'Removing this field will permanently delete its values for all attendants when the retreat is saved. Continue?', 'dfx-parish-retreat-letters' ),
				),
			)
		);

	}

	/**
	 * Display the retreats list page.
	 *
	 * @since 1.0.0
	 */
	public function retreats_list_page() {
		// Handle different actions
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- URL parameters for page routing and navigation
		$action = sanitize_text_field( wp_unslash( $_GET['action'] ?? '' ) );
		$retreat_id = absint( $_GET['retreat_id'] ?? 0 );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		switch ( $action ) {
			case 'attendants':
				$this->attendants_list_page( $retreat_id );
				break;
			case 'add_attendant':
				$this->attendant_add_page( $retreat_id );
				break;
			case 'edit_attendant':
				$attendant_id = absint( $_GET['attendant_id'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- URL parameter for attendant ID routing
				$this->attendant_edit_page( $retreat_id, $attendant_id );
				break;
			case 'import_attendants':
				$this->attendants_import_page( $retreat_id );
				break;
			default:
				$this->display_retreats_list();
				break;
		}
	}

	/**
	 * Display the main retreats list.
	 *
	 * @since 1.0.0
	 */
	private function display_retreats_list() {
		// Get query parameters
		$search   = sanitize_text_field( wp_unslash( $_GET['s'] ?? '' ) );
		$page_num = max( 1, absint( $_GET['paged'] ?? 1 ) );
		$per_page = 20;

		// Get retreats filtered by user permissions
		$get_all_options = array(
			'search'   => $search,
			'per_page' => $per_page,
			'page'     => $page_num,
			'include_attendant_count' => true,
		);

		// Filter retreats based on user permissions
		if ( ! $this->permissions->current_user_can_manage_plugin() ) {
			$accessible_retreats = $this->permissions->get_user_accessible_retreats( get_current_user_id() );
			if ( empty( $accessible_retreats ) ) {
				// User has no retreat access
				$retreats = array();
				$total_items = 0;
			} else {
				$get_all_options['retreat_ids'] = $accessible_retreats;
				$retreats = $this->retreat_model->get_all( $get_all_options );
				$total_items = $this->retreat_model->get_count( $search, $accessible_retreats );
			}
		} else {
			// Plugin administrators see all retreats
			$retreats = $this->retreat_model->get_all( $get_all_options );
			$total_items = $this->retreat_model->get_count( $search );
		}

		$total_pages = ceil( $total_items / $per_page );

		$this->render_list_page( $retreats, $search, $page_num, $total_pages, $total_items );
	}

	/**
	 * Display the add/edit retreat page.
	 *
	 * @since 1.0.0
	 */
	public function retreat_add_page() {
		$retreat_id = absint( $_GET['edit'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- URL parameter for edit ID routing
		$retreat = $retreat_id ? $this->retreat_model->get( $retreat_id ) : null;

		// Check permissions
		if ( $retreat_id ) {
			// Editing existing retreat - check if user can manage this retreat
			if ( ! $this->permissions->current_user_can_manage_retreat( $retreat_id ) ) {
				wp_die( esc_html__( 'You do not have permission to edit this retreat.', 'dfx-parish-retreat-letters' ) );
			}
		} else {
			// Adding new retreat - only plugin administrators can do this
			if ( ! $this->permissions->current_user_can_manage_plugin() ) {
				wp_die( esc_html__( 'You do not have permission to add new retreats.', 'dfx-parish-retreat-letters' ) );
			}
		}

		// Any form submission was already processed in admin_init. On success it redirects and
		// exits there; if it failed validation it falls through to here, so we render the page
		// (with the error notice and the values already typed) instead of returning a blank body.
		$this->render_add_edit_page( $retreat );
	}

	/**
	 * Whether the current request is a failed retreat add/edit submission.
	 *
	 * A successful submission redirects and exits in admin_init, so if we reach the
	 * retreat add/edit page body on a POST with a valid nonce the submission failed
	 * validation (e.g. the end date is before the start date) and we are re-rendering
	 * the form in the same request, with the submitted values still in $_POST.
	 *
	 * @since 26.11.06.3
	 * @return bool
	 */
	private function is_failed_retreat_submission() {
		if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
			return false;
		}
		return (bool) wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ?? '' ) ), 'dfxprl_retreats_add_edit' );
	}

	/**
	 * Value for a retreat form field, preferring what was just submitted on a failed save.
	 *
	 * The value is escaped at every output site (esc_attr/esc_textarea), so the raw
	 * submitted string is returned unmodified to preserve exactly what the user typed
	 * (including the HTML allowed in some fields).
	 *
	 * @since 26.11.06.3
	 * @param string $post_key POST key.
	 * @param string $fallback Value to use when there is no submission to restore.
	 * @return string
	 */
	private function retreat_form_value_or( $post_key, $fallback ) {
		if ( $this->is_failed_retreat_submission() && isset( $_POST[ $post_key ] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce verified above; the value is escaped with esc_attr()/esc_textarea() at every output site
			return (string) wp_unslash( $_POST[ $post_key ] );
		}
		return $fallback;
	}

	/**
	 * Value for a stored retreat field, preferring what was just submitted on a failed save.
	 *
	 * @since 26.11.06.3
	 * @param object|null $retreat Stored retreat, or null when adding.
	 * @param string      $key     Field name (also the POST key).
	 * @param string      $default Value when nothing is available.
	 * @return string
	 */
	private function retreat_form_value( $retreat, $key, $default = '' ) {
		return $this->retreat_form_value_or( $key, $retreat->$key ?? $default );
	}

	/**
	 * Whether a retreat form checkbox should be checked, preferring the submitted state on a failed save.
	 *
	 * @since 26.11.06.3
	 * @param string $post_key POST key of the checkbox.
	 * @param bool   $stored   Checked state derived from the stored retreat.
	 * @return bool
	 */
	private function retreat_form_checked( $post_key, $stored ) {
		if ( $this->is_failed_retreat_submission() ) {
			return isset( $_POST[ $post_key ] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified in is_failed_retreat_submission()
		}
		return $stored;
	}

	/**
	 * Handle list page actions.
	 *
	 * @since 1.0.0
	 */
	private function handle_list_page_actions() {
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ?? '' ) ), 'dfxprl_retreats_action' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'dfx-parish-retreat-letters' ) );
		}

		$action = sanitize_text_field( wp_unslash( $_POST['action'] ?? '' ) );
		$retreat_id = absint( $_POST['retreat_id'] ?? 0 );

		if ( $action === 'delete' && $retreat_id ) {
			if ( $this->retreat_model->delete( $retreat_id ) ) {
				$this->add_admin_notice( __( 'Retreat deleted successfully.', 'dfx-parish-retreat-letters' ), 'success' );
			} else {
				$this->add_admin_notice( __( 'Error deleting retreat.', 'dfx-parish-retreat-letters' ), 'error' );
			}
		}
	}

	/**
	 * Handle add/edit form submission.
	 *
	 * @since 1.0.0
	 * @param int $retreat_id Retreat ID for editing, 0 for adding.
	 */
	private function handle_add_edit_submission( $retreat_id = 0 ) {
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ?? '' ) ), 'dfxprl_retreats_add_edit' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'dfx-parish-retreat-letters' ) );
		}

		if ( $retreat_id ? ! $this->permissions->current_user_can_manage_retreat( $retreat_id ) : ! $this->permissions->current_user_can_manage_plugin() ) {
			wp_die( esc_html__( 'You do not have permission to edit this retreat.', 'dfx-parish-retreat-letters' ) );
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each definition is sanitized by DFXPRL_Custom_Field::save_definitions()
		$custom_field_definitions = isset( $_POST['custom_fields'] ) && is_array( $_POST['custom_fields'] ) ? array_values( wp_unslash( $_POST['custom_fields'] ) ) : array();

		$data = array(
			'name'                       => sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ),
			'location'                   => sanitize_text_field( wp_unslash( $_POST['location'] ?? '' ) ),
			'start_date'                 => sanitize_text_field( wp_unslash( $_POST['start_date'] ?? '' ) ),
			'end_date'                   => sanitize_text_field( wp_unslash( $_POST['end_date'] ?? '' ) ),
			'custom_message'             => wp_kses_post( wp_unslash( $_POST['custom_message'] ?? '' ) ),
			'disclaimer_text'            => wp_kses_post( wp_unslash( $_POST['disclaimer_text'] ?? '' ) ),
			'disclaimer_acceptance_text' => sanitize_text_field( wp_unslash( $_POST['disclaimer_acceptance_text'] ?? '' ) ),
			'custom_header_block_id'     => $this->parse_block_selection( sanitize_text_field( wp_unslash( $_POST['custom_header_block_id'] ?? '' ) ) ),
			'custom_footer_block_id'     => $this->parse_block_selection( sanitize_text_field( wp_unslash( $_POST['custom_footer_block_id'] ?? '' ) ) ),
			'body_classes'               => sanitize_text_field( wp_unslash( $_POST['body_classes'] ?? '' ) ),
			'notes_enabled'              => isset( $_POST['notes_enabled'] ) ? 1 : 0,
			'internal_notes_enabled'     => isset( $_POST['internal_notes_enabled'] ) ? 1 : 0,
			'message_request_template'   => sanitize_textarea_field( wp_unslash( $_POST['message_request_template'] ?? '' ) ),
			'return_email_subject'       => sanitize_text_field( wp_unslash( $_POST['return_email_subject'] ?? '' ) ),
			'return_email_template'      => sanitize_textarea_field( wp_unslash( $_POST['return_email_template'] ?? '' ) ),
			'multilingual_enabled'       => isset( $_POST['multilingual_enabled'] ) ? 1 : 0,
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by DFXPRL_Form_Languages::sanitize_manual_translations()
			'form_translations'          => isset( $_POST['form_translations'] ) && is_array( $_POST['form_translations'] ) ? wp_unslash( $_POST['form_translations'] ) : array(),
		);

		// Keep the default texts unsaved, so they follow the plugin's default (and its translation)
		if ( trim( $data['return_email_subject'] ) === DFXPRL_Retreat::get_default_return_email_subject() ) {
			$data['return_email_subject'] = '';
		}
		if ( str_replace( "\r\n", "\n", trim( $data['return_email_template'] ) ) === DFXPRL_Retreat::get_default_return_email_template() ) {
			$data['return_email_template'] = '';
		}

		if ( $retreat_id ) {
			// Update existing retreat
			if ( $this->retreat_model->update( $retreat_id, $data ) ) {
				$this->save_custom_field_definitions( $retreat_id, $custom_field_definitions );
				$this->add_admin_notice( __( 'Retreat updated successfully.', 'dfx-parish-retreat-letters' ), 'success' );
				wp_safe_redirect( admin_url( 'admin.php?page=dfxprl-retreats' ) );
				exit;
			} else {
				$this->add_admin_notice( __( 'Error updating retreat. Please check your data.', 'dfx-parish-retreat-letters' ), 'error' );
			}
		} else {
			// Create new retreat
			$new_id = $this->retreat_model->create( $data );
			if ( $new_id ) {
				$this->save_custom_field_definitions( $new_id, $custom_field_definitions );
				$this->add_admin_notice( __( 'Retreat created successfully.', 'dfx-parish-retreat-letters' ), 'success' );
				wp_safe_redirect( admin_url( 'admin.php?page=dfxprl-retreats' ) );
				exit;
			} else {
				$this->add_admin_notice( __( 'Error creating retreat. Please check your data.', 'dfx-parish-retreat-letters' ), 'error' );
			}
		}
	}

	/**
	 * Save the custom attendant field definitions submitted with the retreat form.
	 *
	 * @since 1.11.0
	 * @param int   $retreat_id  Retreat ID.
	 * @param array $definitions Raw definitions from the form.
	 */
	private function save_custom_field_definitions( $retreat_id, $definitions ) {
		$errors = $this->custom_field_model->save_definitions( $retreat_id, $definitions );
		foreach ( $errors as $error ) {
			$this->add_admin_notice( $error, 'error' );
		}
	}

	/**
	 * AJAX handler for deleting retreats.
	 *
	 * @since 1.0.0
	 */
	public function ajax_delete_retreat() {
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'dfxprl_retreats_nonce' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'dfx-parish-retreat-letters' ) );
		}

		// Only plugin administrators can delete retreats
		if ( ! $this->permissions->current_user_can_manage_plugin() ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to perform this action.', 'dfx-parish-retreat-letters' ) ) );
		}

		$retreat_id = absint( $_POST['retreat_id'] ?? 0 );
		$retreat_name = sanitize_text_field( wp_unslash( $_POST['retreat_name'] ?? '' ) );

		// Get the retreat to verify the name
		$retreat = $this->retreat_model->get( $retreat_id );
		if ( ! $retreat ) {
			wp_send_json_error( array( 'message' => __( 'Retreat not found.', 'dfx-parish-retreat-letters' ) ) );
		}

		// Verify the retreat name matches exactly
		if ( $retreat->name !== $retreat_name ) {
			wp_send_json_error( array( 'message' => __( 'Retreat name verification failed. Deletion cancelled for security.', 'dfx-parish-retreat-letters' ) ) );
		}

		if ( $this->retreat_model->delete( $retreat_id ) ) {
			wp_send_json_success( array( 'message' => __( 'Retreat deleted successfully.', 'dfx-parish-retreat-letters' ) ) );
		} else {
			wp_send_json_error( array( 'message' => __( 'Error deleting retreat.', 'dfx-parish-retreat-letters' ) ) );
		}
	}

	/**
	 * Render the list page.
	 *
	 * @since 1.0.0
	 * @param array $retreats     Array of retreat objects.
	 * @param string $search      Current search term.
	 * @param int    $page_num    Current page number.
	 * @param int    $total_pages Total number of pages.
	 * @param int    $total_items Total number of items.
	 */
	private function render_list_page( $retreats, $search, $page_num, $total_pages, $total_items ) {
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Retreats', 'dfx-parish-retreat-letters' ); ?></h1>
			<?php if ( $this->permissions->current_user_can_manage_plugin() ) : ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=dfxprl-retreats-add' ) ); ?>" class="page-title-action">
					<?php esc_html_e( 'Add New', 'dfx-parish-retreat-letters' ); ?>
				</a>
			<?php endif; ?>
			<hr class="wp-header-end">

			<?php $this->display_admin_notices(); ?>

			<form method="get" action="">
				<input type="hidden" name="page" value="dfxprl-retreats">
				<p class="search-box">
					<label class="screen-reader-text" for="retreat-search-input"><?php esc_html_e( 'Search Retreats:', 'dfx-parish-retreat-letters' ); ?></label>
					<input type="search" id="retreat-search-input" name="s" value="<?php echo esc_attr( $search ); ?>">
					<input type="submit" id="search-submit" class="button" value="<?php esc_attr_e( 'Search Retreats', 'dfx-parish-retreat-letters' ); ?>">
				</p>
			</form>

			<form method="post" action="">
				<?php wp_nonce_field( 'dfxprl_retreats_action' ); ?>
				<div class="tablenav top">
					<div class="alignleft actions">
						<p><?php
						/* translators: %d: number of retreats */
						printf( esc_html__( 'Total retreats: %d', 'dfx-parish-retreat-letters' ), esc_html( $total_items ) ); ?></p>
					</div>
					<?php if ( $total_pages > 1 ) : ?>
						<div class="tablenav-pages">
							<?php
							echo paginate_links( array( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
								'base'    => add_query_arg( 'paged', '%#%' ),
								'format'  => '',
								'current' => $page_num,
								'total'   => $total_pages,
							) );
							?>
						</div>
					<?php endif; ?>
				</div>

				<table class="wp-list-table widefat fixed striped">
					<thead>
						<tr>
							<th scope="col" class="manage-column"><?php esc_html_e( 'Name', 'dfx-parish-retreat-letters' ); ?></th>
							<th scope="col" class="manage-column"><?php esc_html_e( 'Location', 'dfx-parish-retreat-letters' ); ?></th>
							<th scope="col" class="manage-column"><?php esc_html_e( 'Start Date', 'dfx-parish-retreat-letters' ); ?></th>
							<th scope="col" class="manage-column"><?php esc_html_e( 'End Date', 'dfx-parish-retreat-letters' ); ?></th>
							<th scope="col" class="manage-column"><?php esc_html_e( 'Attendants', 'dfx-parish-retreat-letters' ); ?></th>
							<th scope="col" class="manage-column"><?php esc_html_e( 'Actions', 'dfx-parish-retreat-letters' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php if ( ! empty( $retreats ) ) : ?>
							<?php foreach ( $retreats as $retreat ) : ?>
								<tr>
									<td data-colname="<?php esc_attr_e( 'Name', 'dfx-parish-retreat-letters' ); ?>">
										<strong>
											<?php
											// Only retreat managers can open the settings; the rest go to the attendants
											$retreat_url = $this->permissions->current_user_can_manage_retreat( $retreat->id )
												? admin_url( 'admin.php?page=dfxprl-retreats-add&edit=' . $retreat->id )
												: admin_url( 'admin.php?page=dfxprl-retreats&action=attendants&retreat_id=' . $retreat->id );
											?>
											<a href="<?php echo esc_url( $retreat_url ); ?>">
												<?php echo esc_html( $retreat->name ); ?>
											</a>
										</strong>
									</td>
									<td data-colname="<?php esc_attr_e( 'Location', 'dfx-parish-retreat-letters' ); ?>"><?php echo esc_html( $retreat->location ); ?></td>
									<td data-colname="<?php esc_attr_e( 'Start Date', 'dfx-parish-retreat-letters' ); ?>"><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $retreat->start_date ) ) ); ?></td>
									<td data-colname="<?php esc_attr_e( 'End Date', 'dfx-parish-retreat-letters' ); ?>"><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $retreat->end_date ) ) ); ?></td>
									<td data-colname="<?php esc_attr_e( 'Attendants', 'dfx-parish-retreat-letters' ); ?>">
										<a href="<?php echo esc_url( admin_url( 'admin.php?page=dfxprl-retreats&action=attendants&retreat_id=' . $retreat->id ) ); ?>">
											<?php
											$count = $retreat->attendant_count ?? 0;
											printf(
												/* translators: %d: Number of attendants */
												esc_html( _n( '%d attendant', '%d attendants', $count, 'dfx-parish-retreat-letters' ) ),
												absint( $count )
											);
											?>
										</a>
									</td>
									<td data-colname="<?php esc_attr_e( 'Actions', 'dfx-parish-retreat-letters' ); ?>">
										<?php if ( $this->permissions->current_user_can_manage_retreat( $retreat->id ) ) : ?>
											<a href="<?php echo esc_url( admin_url( 'admin.php?page=dfxprl-retreats-add&edit=' . $retreat->id ) ); ?>" class="button button-small">
												<?php esc_html_e( 'Edit', 'dfx-parish-retreat-letters' ); ?>
											</a>
										<?php endif; ?>

										<?php if ( $this->permissions->current_user_can_view_retreat( $retreat->id ) ) : ?>
											<a href="<?php echo esc_url( admin_url( 'admin.php?page=dfxprl-retreats&action=attendants&retreat_id=' . $retreat->id ) ); ?>" class="button button-small">
												<?php esc_html_e( 'Attendants', 'dfx-parish-retreat-letters' ); ?>
											</a>
										<?php endif; ?>

										<?php if ( $this->permissions->current_user_can_manage_plugin() ) : ?>
											<button type="button" class="button button-small button-link-delete dfxprl-delete-retreat" data-retreat-id="<?php echo esc_attr( $retreat->id ); ?>" data-retreat-name="<?php echo esc_attr( $retreat->name ); ?>">
												<?php esc_html_e( 'Delete', 'dfx-parish-retreat-letters' ); ?>
											</button>
										<?php endif; ?>
									</td>
								</tr>
							<?php endforeach; ?>
						<?php else : ?>
							<tr>
								<td colspan="6">
									<?php if ( $search ) : ?>
										<?php esc_html_e( 'No retreats found for your search.', 'dfx-parish-retreat-letters' ); ?>
									<?php else : ?>
										<?php esc_html_e( 'No retreats found.', 'dfx-parish-retreat-letters' ); ?>
										<?php if ( $this->permissions->current_user_can_manage_plugin() ) : ?>
											<a href="<?php echo esc_url( admin_url( 'admin.php?page=dfxprl-retreats-add' ) ); ?>">
												<?php esc_html_e( 'Add the first retreat', 'dfx-parish-retreat-letters' ); ?>
											</a>
										<?php endif; ?>
									<?php endif; ?>
								</td>
							</tr>
						<?php endif; ?>
					</tbody>
				</table>
			</form>

			<?php $this->render_plugin_footer(); ?>
		</div>
		<?php
	}

	/**
	 * Render the add/edit page.
	 *
	 * @since 1.0.0
	 * @param object|null $retreat Retreat object for editing, null for adding.
	 */
	private function render_add_edit_page( $retreat = null ) {
		$is_edit = ! is_null( $retreat );
		$title = $is_edit ? __( 'Edit Retreat', 'dfx-parish-retreat-letters' ) : __( 'Add New Retreat', 'dfx-parish-retreat-letters' );
		?>
		<div class="wrap">
			<h1><?php echo esc_html( $title ); ?></h1>
			<hr class="wp-header-end">

			<?php $this->display_admin_notices(); ?>

			<div id="poststuff">
				<div id="post-body" class="metabox-holder columns-2">
					<div id="post-body-content">
						<form method="post" action="">
							<?php wp_nonce_field( 'dfxprl_retreats_add_edit' ); ?>
							<table class="form-table">
								<tbody>
									<tr>
										<th scope="row">
											<label for="name"><?php esc_html_e( 'Retreat Name', 'dfx-parish-retreat-letters' ); ?> <span class="description">(<?php esc_html_e( 'required', 'dfx-parish-retreat-letters' ); ?>)</span></label>
										</th>
										<td>
											<input type="text" id="name" name="name" value="<?php echo esc_attr( $this->retreat_form_value( $retreat, 'name' ) ); ?>" class="regular-text" required>
										</td>
									</tr>
									<tr>
										<th scope="row">
											<label for="location"><?php esc_html_e( 'Location', 'dfx-parish-retreat-letters' ); ?> <span class="description">(<?php esc_html_e( 'required', 'dfx-parish-retreat-letters' ); ?>)</span></label>
										</th>
										<td>
											<input type="text" id="location" name="location" value="<?php echo esc_attr( $this->retreat_form_value( $retreat, 'location' ) ); ?>" class="regular-text" required>
										</td>
									</tr>
									<tr>
										<th scope="row">
											<label for="start_date"><?php esc_html_e( 'Start Date', 'dfx-parish-retreat-letters' ); ?> <span class="description">(<?php esc_html_e( 'required', 'dfx-parish-retreat-letters' ); ?>)</span></label>
										</th>
										<td>
											<input type="date" id="start_date" name="start_date" value="<?php echo esc_attr( $this->retreat_form_value( $retreat, 'start_date' ) ); ?>" required>
										</td>
									</tr>
									<tr>
										<th scope="row">
											<label for="end_date"><?php esc_html_e( 'End Date', 'dfx-parish-retreat-letters' ); ?> <span class="description">(<?php esc_html_e( 'required', 'dfx-parish-retreat-letters' ); ?>)</span></label>
										</th>
										<td>
											<input type="date" id="end_date" name="end_date" value="<?php echo esc_attr( $this->retreat_form_value( $retreat, 'end_date' ) ); ?>" required>
										</td>
									</tr>
									<tr>
										<th scope="row">
											<label for="custom_message"><?php esc_html_e( 'Custom Message for Letter Senders', 'dfx-parish-retreat-letters' ); ?></label>
										</th>
										<td>
											<textarea id="custom_message" name="custom_message" rows="5" class="large-text" placeholder="<?php esc_attr_e( 'Optional message that will be displayed to senders in the letters form.', 'dfx-parish-retreat-letters' ); ?>"><?php echo esc_textarea( $this->retreat_form_value( $retreat, 'custom_message' ) ); ?></textarea>
											<p class="description"><?php esc_html_e( 'This message will be displayed before the message submission form for all attendants of this retreat. HTML is allowed.', 'dfx-parish-retreat-letters' ); ?></p>
										</td>
									</tr>
									<tr>
										<th scope="row">
											<label for="disclaimer_text"><?php esc_html_e( 'Legal Disclaimer Text', 'dfx-parish-retreat-letters' ); ?></label>
										</th>
										<td>
											<textarea id="disclaimer_text" name="disclaimer_text" rows="5" class="large-text" placeholder="<?php esc_attr_e( 'Optional legal disclaimer that users must accept before submitting messages.', 'dfx-parish-retreat-letters' ); ?>"><?php echo esc_textarea( $this->retreat_form_value( $retreat, 'disclaimer_text' ) ); ?></textarea>
											<p class="description"><?php esc_html_e( 'If provided, this disclaimer will be displayed in the message form and users must accept it to submit messages. HTML is allowed.', 'dfx-parish-retreat-letters' ); ?></p>
										</td>
									</tr>
									<tr>
										<th scope="row">
											<label for="disclaimer_acceptance_text"><?php esc_html_e( 'Disclaimer Acceptance Text', 'dfx-parish-retreat-letters' ); ?></label>
										</th>
										<td>
											<input type="text" id="disclaimer_acceptance_text" name="disclaimer_acceptance_text" value="<?php echo esc_attr( $this->retreat_form_value( $retreat, 'disclaimer_acceptance_text' ) ); ?>" class="large-text" placeholder="<?php esc_attr_e( 'I accept the terms and conditions', 'dfx-parish-retreat-letters' ); ?>">
											<p class="description"><?php esc_html_e( 'This text will appear next to the disclaimer acceptance checkbox. Only used if disclaimer text is provided.', 'dfx-parish-retreat-letters' ); ?></p>
										</td>
									</tr>
									<tr>
										<th scope="row">
											<label for="multilingual_enabled"><?php esc_html_e( 'Multilingual Form', 'dfx-parish-retreat-letters' ); ?></label>
										</th>
										<td>
											<label>
												<input type="checkbox" id="multilingual_enabled" name="multilingual_enabled" value="1" <?php checked( $this->retreat_form_checked( 'multilingual_enabled', ! $retreat || DFXPRL_Form_Languages::is_enabled_for( $retreat ) ) ); ?>>
												<?php esc_html_e( 'Let senders see the letters form in their language', 'dfx-parish-retreat-letters' ); ?>
											</label>
											<p class="description"><?php esc_html_e( 'When disabled, the form is always shown in the main language of the site, without language selector or automatic translation.', 'dfx-parish-retreat-letters' ); ?></p>
										</td>
									</tr>
									<tr class="dfxprl-form-translations-row"<?php echo ( $retreat && ! DFXPRL_Form_Languages::is_enabled_for( $retreat ) ) ? ' style="display: none;"' : ''; ?>>
										<th scope="row">
											<?php esc_html_e( 'Translations of These Texts', 'dfx-parish-retreat-letters' ); ?>
										</th>
										<td>
											<?php $this->render_form_translations_fields( $retreat ); ?>
										</td>
									</tr>
									<tr>
										<th scope="row">
											<label for="notes_enabled"><?php esc_html_e( 'Enable Notes Field', 'dfx-parish-retreat-letters' ); ?></label>
										</th>
										<td>
											<label>
												<input type="checkbox" id="notes_enabled" name="notes_enabled" value="1" <?php checked( $this->retreat_form_checked( 'notes_enabled', ! empty( $retreat->notes_enabled ) ) ); ?>>
												<?php esc_html_e( 'Enable optional notes field for attendants', 'dfx-parish-retreat-letters' ); ?>
											</label>
											<p class="description"><?php esc_html_e( 'When enabled, an optional notes field will be available for each attendant and displayed in the attendants list.', 'dfx-parish-retreat-letters' ); ?></p>
										</td>
									</tr>
									<tr>
										<th scope="row">
											<label for="internal_notes_enabled"><?php esc_html_e( 'Enable Internal Notes Field', 'dfx-parish-retreat-letters' ); ?></label>
										</th>
										<td>
											<label>
												<input type="checkbox" id="internal_notes_enabled" name="internal_notes_enabled" value="1" <?php checked( $this->retreat_form_checked( 'internal_notes_enabled', ! empty( $retreat->internal_notes_enabled ) ) ); ?>>
												<?php esc_html_e( 'Enable optional internal notes field for attendants', 'dfx-parish-retreat-letters' ); ?>
											</label>
											<p class="description"><?php esc_html_e( 'When enabled, an optional internal notes field will be available for each attendant. This field will NOT be imported or exported via CSV.', 'dfx-parish-retreat-letters' ); ?></p>
										</td>
									</tr>
									<tr>
										<th scope="row">
											<label for="message_request_template"><?php esc_html_e( 'Message Request Template', 'dfx-parish-retreat-letters' ); ?></label>
										</th>
										<td>
											<textarea id="message_request_template" name="message_request_template" rows="8" class="large-text" placeholder="<?php esc_attr_e( 'Template for requesting messages from emergency contacts...', 'dfx-parish-retreat-letters' ); ?>"><?php echo esc_textarea( $this->retreat_form_value( $retreat, 'message_request_template' ) ); ?></textarea>
											<p class="description">
												<?php esc_html_e( 'Template message to request letters from emergency contacts. Available placeholders:', 'dfx-parish-retreat-letters' ); ?>
												<br>
												<strong><?php esc_html_e( 'Attendant:', 'dfx-parish-retreat-letters' ); ?></strong>
												<code>[attendant_name]</code> <?php esc_html_e( '(First name)', 'dfx-parish-retreat-letters' ); ?>,
												<code>[attendant_surnames]</code> <?php esc_html_e( '(Surnames)', 'dfx-parish-retreat-letters' ); ?>,
												<code>[date_of_birth]</code> <?php esc_html_e( '(Date of birth)', 'dfx-parish-retreat-letters' ); ?>,
												<code>[notes]</code> <?php esc_html_e( '(Notes, if enabled)', 'dfx-parish-retreat-letters' ); ?>,
												<code>[internal_notes]</code> <?php esc_html_e( '(Internal notes, if enabled)', 'dfx-parish-retreat-letters' ); ?>
												<br>
												<strong><?php esc_html_e( 'Emergency Contact:', 'dfx-parish-retreat-letters' ); ?></strong>
												<code>[emergency_contact_name]</code> <?php esc_html_e( '(First name)', 'dfx-parish-retreat-letters' ); ?>,
												<code>[emergency_contact_surname]</code> <?php esc_html_e( '(Surname)', 'dfx-parish-retreat-letters' ); ?>,
												<code>[emergency_contact_phone]</code> <?php esc_html_e( '(Phone)', 'dfx-parish-retreat-letters' ); ?>,
												<code>[emergency_contact_email]</code> <?php esc_html_e( '(Email)', 'dfx-parish-retreat-letters' ); ?>,
												<code>[emergency_contact_relationship]</code> <?php esc_html_e( '(Relationship)', 'dfx-parish-retreat-letters' ); ?>
												<br>
												<strong><?php esc_html_e( 'Other:', 'dfx-parish-retreat-letters' ); ?></strong>
												<code>[invited_by]</code> <?php esc_html_e( '(Invited by)', 'dfx-parish-retreat-letters' ); ?>,
												<code>[incompatibilities]</code> <?php esc_html_e( '(Incompatibilities)', 'dfx-parish-retreat-letters' ); ?>,
												<code>[messages_url]</code> <?php esc_html_e( '(Message submission URL)', 'dfx-parish-retreat-letters' ); ?>
												<br>
												<strong><?php esc_html_e( 'Retreat:', 'dfx-parish-retreat-letters' ); ?></strong>
												<code>[retreat_name]</code> <?php esc_html_e( '(Name)', 'dfx-parish-retreat-letters' ); ?>,
												<code>[retreat_location]</code> <?php esc_html_e( '(Location)', 'dfx-parish-retreat-letters' ); ?>,
												<code>[retreat_start_date]</code> <?php esc_html_e( '(Start date)', 'dfx-parish-retreat-letters' ); ?>,
												<code>[retreat_end_date]</code> <?php esc_html_e( '(End date)', 'dfx-parish-retreat-letters' ); ?>
												<?php $template_fields = $is_edit ? $this->custom_field_model->get_by_retreat( $retreat->id ) : array(); ?>
												<?php if ( ! empty( $template_fields ) ) : ?>
													<br>
													<strong><?php esc_html_e( 'Custom fields:', 'dfx-parish-retreat-letters' ); ?></strong>
													<?php
													echo implode( ', ', array_map( function( $field ) {
														return '<code>[' . esc_html( $field->slug ) . ']</code> (' . esc_html( $field->name ) . ')';
													}, $template_fields ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the callback
													?>
												<?php endif; ?>
											</p>
										</td>
									</tr>
									<tr>
										<th scope="row">
											<label for="return_email_subject"><?php esc_html_e( 'Letter Return Email Subject', 'dfx-parish-retreat-letters' ); ?></label>
										</th>
										<td>
											<input type="text" id="return_email_subject" name="return_email_subject" class="large-text" maxlength="255" value="<?php echo esc_attr( $this->retreat_form_value_or( 'return_email_subject', DFXPRL_Retreat::get_return_email_subject( $retreat ?? (object) array() ) ) ); ?>">
										</td>
									</tr>
									<tr>
										<th scope="row">
											<label for="return_email_template"><?php esc_html_e( 'Letter Return Email Text', 'dfx-parish-retreat-letters' ); ?></label>
										</th>
										<td>
											<textarea id="return_email_template" name="return_email_template" rows="12" class="large-text"><?php echo esc_textarea( $this->retreat_form_value_or( 'return_email_template', DFXPRL_Retreat::get_return_email_template( $retreat ?? (object) array() ) ) ); ?></textarea>
											<p class="description">
												<?php esc_html_e( 'Email sent to the sender of a letter when the attendant has been withdrawn, with the letter attached. After sending it, the letter is deleted. If left empty, the default text is used. Available placeholders:', 'dfx-parish-retreat-letters' ); ?>
												<br>
												<code>[sender_name]</code> <?php esc_html_e( '(Sender name)', 'dfx-parish-retreat-letters' ); ?>,
												<code>[attendant_name]</code> <?php esc_html_e( '(First name)', 'dfx-parish-retreat-letters' ); ?>,
												<code>[attendant_surnames]</code> <?php esc_html_e( '(Surnames)', 'dfx-parish-retreat-letters' ); ?>,
												<code>[retreat_name]</code> <?php esc_html_e( '(Name)', 'dfx-parish-retreat-letters' ); ?>,
												<code>[retreat_location]</code> <?php esc_html_e( '(Location)', 'dfx-parish-retreat-letters' ); ?>,
												<code>[retreat_start_date]</code> <?php esc_html_e( '(Start date)', 'dfx-parish-retreat-letters' ); ?>,
												<code>[retreat_end_date]</code> <?php esc_html_e( '(End date)', 'dfx-parish-retreat-letters' ); ?>,
												<code>[message_date]</code> <?php esc_html_e( '(Date the letter was sent)', 'dfx-parish-retreat-letters' ); ?>
											</p>
										</td>
									</tr>
									<?php if ( post_type_exists( 'wp_block' ) ) : ?>
									<?php
									$per_retreat_customization_enabled = $this->global_settings->is_per_retreat_customization_enabled();
									$header_default_text = $per_retreat_customization_enabled ?
										__( 'Use default header', 'dfx-parish-retreat-letters' ) :
										__( 'Use global default header', 'dfx-parish-retreat-letters' );
									$footer_default_text = $per_retreat_customization_enabled ?
										__( 'Use default footer', 'dfx-parish-retreat-letters' ) :
										__( 'Use global default footer', 'dfx-parish-retreat-letters' );
									?>

									<?php if ( $per_retreat_customization_enabled ) : ?>
									<tr>
										<th scope="row">
											<label for="custom_header_block_id"><?php esc_html_e( 'Custom Header Block', 'dfx-parish-retreat-letters' ); ?></label>
										</th>
										<td>
											<?php $this->render_block_selector( 'custom_header_block_id', $retreat->custom_header_block_id ?? null, $header_default_text ); ?>
											<p class="description"><?php esc_html_e( 'Select a reusable block, template part, or pattern to display as custom header in the letters form page. Leave empty to use the default header.', 'dfx-parish-retreat-letters' ); ?></p>
										</td>
									</tr>
									<tr>
										<th scope="row">
											<label for="custom_footer_block_id"><?php esc_html_e( 'Custom Footer Block', 'dfx-parish-retreat-letters' ); ?></label>
										</th>
										<td>
											<?php $this->render_block_selector( 'custom_footer_block_id', $retreat->custom_footer_block_id ?? null, $footer_default_text ); ?>
											<p class="description"><?php esc_html_e( 'Select a reusable block, template part, or pattern to display as custom footer in the letters form page. Leave empty to use the default footer.', 'dfx-parish-retreat-letters' ); ?></p>
										</td>
									</tr>
									<tr>
										<th scope="row">
											<label for="body_classes"><?php esc_html_e( 'Additional Body Classes', 'dfx-parish-retreat-letters' ); ?></label>
										</th>
										<td>
											<input type="text" id="body_classes" name="body_classes" class="regular-text" value="<?php echo esc_attr( $this->retreat_form_value( $retreat, 'body_classes' ) ); ?>">
											<p class="description"><?php esc_html_e( 'Space-separated CSS class names to add to the &lt;body&gt; tag on this retreat\'s message form page. Leave empty to use only the global default classes.', 'dfx-parish-retreat-letters' ); ?></p>
										</td>
									</tr>
									<?php endif; ?>
									<?php endif; ?>
								</tbody>
							</table>

							<?php $this->render_custom_fields_editor( $retreat ); ?>

							<p class="submit dfxprl-sticky-submit">
								<input type="submit" name="submit" id="submit" class="button button-primary" value="<?php echo esc_attr( $is_edit ? __( 'Update Retreat', 'dfx-parish-retreat-letters' ) : __( 'Add Retreat', 'dfx-parish-retreat-letters' ) ); ?>">
								<?php if ( $is_edit ) : ?>
									<a href="<?php echo esc_url( admin_url( 'admin.php?page=dfxprl-retreats&action=attendants&retreat_id=' . $retreat->id ) ); ?>" class="button">
										<?php esc_html_e( 'Manage Attendants', 'dfx-parish-retreat-letters' ); ?>
									</a>
								<?php endif; ?>
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=dfxprl-retreats' ) ); ?>" class="button">
									<?php esc_html_e( 'Cancel', 'dfx-parish-retreat-letters' ); ?>
								</a>
							</p>
						</form>
					</div>

					<div id="postbox-container-1" class="postbox-container">
						<div id="side-sortables" class="meta-box-sortables">
							<?php if ( $is_edit && $this->permissions->user_can_delegate_permissions( get_current_user_id(), $retreat->id ) ) : ?>
								<?php $this->render_permission_management_sidebar( $retreat ); ?>
							<?php endif; ?>
						</div>
					</div>
				</div>
			</div>

			<?php $this->render_plugin_footer(); ?>
		</div>
		<?php
	}


	/**
	 * Render the permission management section for the sidebar.
	 *
	 * @since 1.3.0
	 * @param object $retreat Retreat object.
	 */
	private function render_permission_management_sidebar( $retreat ) {
		$permissions = $this->permissions->get_retreat_permissions( $retreat->id );
		$invitations = DFXPRL_Invitations::get_instance();
		$pending_invitations = $invitations->get_retreat_invitations( $retreat->id, 'pending' );
		?>
		<div class="postbox">
			<div class="postbox-header">
				<h2 class="hndle"><?php esc_html_e( 'Access Management', 'dfx-parish-retreat-letters' ); ?></h2>
			</div>
			<div class="inside">
				<div id="permission-notices"></div>

				<!-- Current Permissions -->
				<div class="dfxprl-permissions-current">
					<h3><?php esc_html_e( 'Current Permissions', 'dfx-parish-retreat-letters' ); ?></h3>
					<?php if ( ! empty( $permissions ) ) : ?>
						<div class="dfxprl-permissions-list">
							<?php foreach ( $permissions as $permission ) : ?>
								<div class="dfxprl-permission-item" data-user-id="<?php echo esc_attr( $permission->user_id ); ?>" data-permission="<?php echo esc_attr( $permission->permission_level ); ?>">
									<div class="dfxprl-permission-user">
										<strong><?php echo esc_html( $permission->display_name ); ?></strong>
										<small class="dfxprl-user-email"><?php echo esc_html( $permission->user_email ); ?></small>
									</div>
									<div class="dfxprl-permission-role">
										<?php if ( $this->permissions->user_can_change_permission_level( get_current_user_id(), $permission->user_id, $retreat->id ) ) : ?>
											<select class="dfxprl-change-permission permission-<?php echo esc_attr( $permission->permission_level ); ?>"
													data-user-id="<?php echo esc_attr( $permission->user_id ); ?>"
													data-current="<?php echo esc_attr( $permission->permission_level ); ?>"
													aria-label="<?php
													/* translators: %s: user's display name */
													echo esc_attr( sprintf( __( 'Access level of %s', 'dfx-parish-retreat-letters' ), $permission->display_name ) );
													?>">
												<?php foreach ( DFXPRL_Permissions::get_permission_levels() as $level ) : ?>
													<option value="<?php echo esc_attr( $level ); ?>" <?php selected( $permission->permission_level, $level ); ?>><?php echo esc_html( DFXPRL_Permissions::get_permission_level_label( $level ) ); ?></option>
												<?php endforeach; ?>
											</select>
										<?php else : ?>
											<span class="permission-badge permission-<?php echo esc_attr( $permission->permission_level ); ?>">
												<?php
												echo esc_html( DFXPRL_Permissions::get_permission_level_label( $permission->permission_level ) );
												?>
											</span>
										<?php endif; ?>
									</div>
									<div class="dfxprl-permission-meta">
										<small><?php
										/* translators: %s: name of the person who granted the permission */
										printf( esc_html__( 'By %s', 'dfx-parish-retreat-letters' ), esc_html( $permission->granted_by_name ) ); ?></small>
										<small><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $permission->granted_at ) ) ); ?></small>
									</div>
									<?php if ( (int) $permission->user_id !== get_current_user_id() ) : ?>
										<div class="dfxprl-permission-actions">
											<button type="button" class="button button-small dfxprl-revoke-permission"
													data-user-id="<?php echo esc_attr( $permission->user_id ); ?>"
													data-permission="<?php echo esc_attr( $permission->permission_level ); ?>"
													data-confirm="<?php esc_attr_e( 'Are you sure you want to revoke this permission?', 'dfx-parish-retreat-letters' ); ?>">
												<?php esc_html_e( 'Revoke', 'dfx-parish-retreat-letters' ); ?>
											</button>
										</div>
									<?php endif; ?>
								</div>
							<?php endforeach; ?>
						</div>
					<?php else : ?>
						<p class="description"><?php esc_html_e( 'No users have been granted permissions for this retreat yet.', 'dfx-parish-retreat-letters' ); ?></p>
					<?php endif; ?>
				</div>

				<!-- Pending Invitations -->
				<?php if ( ! empty( $pending_invitations ) ) : ?>
					<div class="dfxprl-permissions-invitations">
						<h3><?php esc_html_e( 'Pending Invitations', 'dfx-parish-retreat-letters' ); ?></h3>
						<div class="dfxprl-invitations-list">
							<?php foreach ( $pending_invitations as $invitation ) : ?>
								<div class="dfxprl-invitation-item" data-invitation-id="<?php echo esc_attr( $invitation->id ); ?>">
									<div class="dfxprl-invitation-user">
										<strong><?php echo esc_html( $invitation->name ); ?></strong>
										<small class="dfxprl-user-email"><?php echo esc_html( $invitation->email ); ?></small>
									</div>
									<div class="dfxprl-invitation-role">
										<span class="permission-badge permission-<?php echo esc_attr( $invitation->permission_level ); ?>">
											<?php
											echo esc_html( DFXPRL_Permissions::get_permission_level_label( $invitation->permission_level ) );
											?>
										</span>
									</div>
									<div class="dfxprl-invitation-meta">
										<small><?php
										/* translators: %s: formatted expiration date */
										printf( esc_html__( 'Expires %s', 'dfx-parish-retreat-letters' ), esc_html( date_i18n( get_option( 'date_format' ), strtotime( $invitation->expires_at ) ) ) ); ?></small>
									</div>
									<div class="dfxprl-invitation-actions">
										<button type="button" class="button button-small dfxprl-cancel-invitation"
												data-invitation-id="<?php echo esc_attr( $invitation->id ); ?>"
												data-confirm="<?php esc_attr_e( 'Are you sure you want to cancel this invitation?', 'dfx-parish-retreat-letters' ); ?>">
											<?php esc_html_e( 'Cancel', 'dfx-parish-retreat-letters' ); ?>
										</button>
									</div>
								</div>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>

				<!-- Add Permissions -->
				<div class="dfxprl-permissions-add">
					<h3><?php esc_html_e( 'Grant Access', 'dfx-parish-retreat-letters' ); ?></h3>

					<!-- Tab Navigation -->
					<div class="dfxprl-tab-wrapper">
						<button type="button" class="dfxprl-tab-button active" data-tab="existing-users">
							<?php esc_html_e( 'Existing Users', 'dfx-parish-retreat-letters' ); ?>
						</button>
						<button type="button" class="dfxprl-tab-button" data-tab="invite-users">
							<?php esc_html_e( 'Invite New Users', 'dfx-parish-retreat-letters' ); ?>
						</button>
					</div>

					<!-- Existing Users Tab -->
					<div id="existing-users" class="dfxprl-tab-content active">
						<div class="dfxprl-user-search">
							<h4><?php esc_html_e( 'Search and Grant Permission to Existing Users', 'dfx-parish-retreat-letters' ); ?></h4>
							<div class="search-form">
								<input type="text" id="user-search" placeholder="<?php esc_attr_e( 'Search by username, email, or name...', 'dfx-parish-retreat-letters' ); ?>" autocomplete="off">
								<div id="user-search-results"></div>
							</div>
						</div>
					</div>

					<!-- Invite Users Tab -->
					<div id="invite-users" class="dfxprl-tab-content" style="display:none">
						<div class="dfxprl-invite-form">
							<h4><?php esc_html_e( 'Send Invitation to New User', 'dfx-parish-retreat-letters' ); ?></h4>
							<form id="invitation-form">
								<div class="form-field">
									<label for="invite-name"><?php esc_html_e( 'Name', 'dfx-parish-retreat-letters' ); ?> <span class="required">*</span></label>
									<input type="text" id="invite-name" name="name" required>
								</div>
								<div class="form-field">
									<label for="invite-email"><?php esc_html_e( 'Email', 'dfx-parish-retreat-letters' ); ?> <span class="required">*</span></label>
									<input type="email" id="invite-email" name="email" required>
								</div>
								<div class="form-field">
									<label for="invite-permission"><?php esc_html_e( 'Role', 'dfx-parish-retreat-letters' ); ?> <span class="required">*</span></label>
									<select id="invite-permission" name="permission_level" required>
										<option value=""><?php esc_html_e( 'Select role...', 'dfx-parish-retreat-letters' ); ?></option>
										<option value="manager"><?php esc_html_e( 'Retreat Manager', 'dfx-parish-retreat-letters' ); ?></option>
										<option value="message_manager"><?php esc_html_e( 'Message Manager', 'dfx-parish-retreat-letters' ); ?></option>
										<option value="read_only"><?php esc_html_e( 'Read Only', 'dfx-parish-retreat-letters' ); ?></option>
									</select>
								</div>
								<button type="submit" class="button button-primary">
									<?php esc_html_e( 'Send Invitation', 'dfx-parish-retreat-letters' ); ?>
								</button>
							</form>
						</div>
					</div>
				</div>
			</div>
		</div>

		<?php
		// Styles for permission management sidebar are properly enqueued via enqueue_admin_scripts()
		// using wp_add_inline_style() to 'dfxprl-admin-styles' handle
		// JavaScript for permission management sidebar is now properly enqueued
		// via enqueue_admin_scripts() and loaded from assets/js/admin-retreat-edit.js
		?>
		<?php
	}

	/**
	 * Add an admin notice.
	 *
	 * @since 1.0.0
	 * @param string $message Notice message.
	 * @param string $type    Notice type (success, error, warning, info).
	 */
	public function add_admin_notice( $message, $type = 'info', $is_dismissible = true ) {
		$notices = get_transient( 'dfxprl_admin_notices' ) ?: array();
		$notices[] = array(
			'message' => $message,
			'type'    => $type,
			'dismissible' => $is_dismissible,
		);
		set_transient( 'dfxprl_admin_notices', $notices, 30 );
	}

	/**
	 * Display admin notices.
	 *
	 * @since 1.0.0
	 */
	private function display_admin_notices($is_dismissible = true) {
		$notices = get_transient( 'dfxprl_admin_notices' );
		if ( ! $notices ) {
			return;
		}

		foreach ( $notices as $notice ) {
			printf(
				'<div class="notice notice-%s %s"><p>%s</p></div>',
				esc_attr( $notice['type'] ),
				$notice['dismissible'] && $is_dismissible ? 'is-dismissible' : '',
				wp_kses_post( $notice['message'] )
			);
		}

		delete_transient( 'dfxprl_admin_notices' );
	}

	/**
	 * Display the attendants list page for a specific retreat.
	 *
	 * @since 1.0.0
	 * @param int $retreat_id Retreat ID.
	 */
	private function attendants_list_page( $retreat_id ) {
		if ( ! $retreat_id ) {
			wp_die( esc_html__( 'Invalid retreat ID.', 'dfx-parish-retreat-letters' ) );
		}

		// Check permissions
		if ( ! $this->permissions->current_user_can_view_retreat( $retreat_id ) ) {
			wp_die( esc_html__( 'You do not have permission to view this retreat.', 'dfx-parish-retreat-letters' ) );
		}

		$retreat = $this->retreat_model->get( $retreat_id );
		if ( ! $retreat ) {
			wp_die( esc_html__( 'Retreat not found.', 'dfx-parish-retreat-letters' ) );
		}

		// Get query parameters for search, sorting, and filtering
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- URL parameters for list filtering and sorting
		$search   = sanitize_text_field( wp_unslash( $_GET['s'] ?? '' ) );
		$withdrawn_view = 'withdrawn' === sanitize_key( wp_unslash( $_GET['status'] ?? '' ) );
		$orderby  = sanitize_text_field( wp_unslash( $_GET['orderby'] ?? 'name' ) );
		$order    = sanitize_text_field( wp_unslash( $_GET['order'] ?? 'ASC' ) );
		$page_num = max( 1, absint( $_GET['paged'] ?? 1 ) );
		$per_page = 100;

		// Get filter parameters
		$filter_name              = sanitize_text_field( wp_unslash( $_GET['filter_name'] ?? '' ) );
		$filter_surnames          = sanitize_text_field( wp_unslash( $_GET['filter_surnames'] ?? '' ) );
		$filter_invited_by        = sanitize_text_field( wp_unslash( $_GET['filter_invited_by'] ?? '' ) );
		$filter_incompatibilities = sanitize_text_field( wp_unslash( $_GET['filter_incompatibilities'] ?? '' ) );
		$filter_emergency_contact = sanitize_text_field( wp_unslash( $_GET['filter_emergency_contact'] ?? '' ) );
		$filter_notes             = sanitize_text_field( wp_unslash( $_GET['filter_notes'] ?? '' ) );
		$filter_internal_notes    = sanitize_text_field( wp_unslash( $_GET['filter_internal_notes'] ?? '' ) );
		// Custom fields can be filtered only by those who can see them
		$custom_filters = $this->custom_field_model->parse_list_filters( $this->custom_field_model->get_viewable_by_retreat( $retreat_id ), wp_unslash( $_GET ) );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		// Custom field sorting uses "cf_<slug>"; only allowed for sortable fields the user can see
		$custom_order_field = null;
		if ( 0 === strpos( $orderby, 'cf_' ) ) {
			$custom_order_field = $this->custom_field_model->get_by_slug( $retreat_id, substr( $orderby, 3 ) );
			if ( ! $custom_order_field || ! $custom_order_field->sortable || ! $this->custom_field_model->current_user_can_view( $custom_order_field, $retreat_id ) ) {
				$custom_order_field = null;
				$orderby = 'name';
			}
		}

		// Get attendants
		$attendants = $this->attendant_model->get_by_retreat( $retreat_id, array(
			'custom_order_field'       => $custom_order_field,
			'search'                   => $search,
			'filter_name'              => $filter_name,
			'filter_surnames'          => $filter_surnames,
			'filter_invited_by'        => $filter_invited_by,
			'filter_incompatibilities' => $filter_incompatibilities,
			'filter_emergency_contact' => $filter_emergency_contact,
			'filter_notes'             => $filter_notes,
			'filter_internal_notes'    => $filter_internal_notes,
			'custom_filters'           => $custom_filters['conditions'],
			'orderby'                  => $custom_order_field ? 'custom_field' : $orderby,
			'order'                    => $order,
			'per_page'                 => $per_page,
			'page'                     => $page_num,
			'withdrawn'                => $withdrawn_view,
		) );

		$filters = array(
			'filter_name'              => $filter_name,
			'filter_surnames'          => $filter_surnames,
			'filter_invited_by'        => $filter_invited_by,
			'filter_incompatibilities' => $filter_incompatibilities,
			'filter_emergency_contact' => $filter_emergency_contact,
			'filter_notes'             => $filter_notes,
			'filter_internal_notes'    => $filter_internal_notes,
		) + $custom_filters['params'];

		$total_items = $this->attendant_model->get_count_by_retreat( $retreat_id, $search, $filters + array(
			'withdrawn'      => $withdrawn_view,
			'custom_filters' => $custom_filters['conditions'],
		) );
		$total_pages = ceil( $total_items / $per_page );

		// Message and letter counts of the attendants shown in this tab
		$total_messages = $this->message_model->get_count_by_retreat( $retreat_id, $withdrawn_view );
		$non_printed_messages = $this->message_model->get_non_printed_count_by_retreat( $retreat_id, $withdrawn_view );
		$physical_letters = $this->attendant_model->get_physical_letters_count_by_retreat( $retreat_id, $withdrawn_view );

		$tab_counts = array(
			'active'    => $this->attendant_model->get_count_by_retreat( $retreat_id, '', array( 'withdrawn' => false ) ),
			'withdrawn' => $this->attendant_model->get_count_by_retreat( $retreat_id, '', array( 'withdrawn' => true ) ),
		);

		$this->render_attendants_list_page( $retreat, $attendants, $search, $orderby, $order, $filters, $page_num, $total_pages, $total_items, $total_messages, $non_printed_messages, $physical_letters, $withdrawn_view, $tab_counts );
	}

	/**
	 * Display the add attendant page.
	 *
	 * @since 1.0.0
	 * @param int $retreat_id Retreat ID.
	 */
	private function attendant_add_page( $retreat_id ) {
		if ( ! $retreat_id ) {
			wp_die( esc_html__( 'Invalid retreat ID.', 'dfx-parish-retreat-letters' ) );
		}

		// Check permissions - only retreat managers and plugin administrators can add attendants
		if ( ! $this->permissions->current_user_can_manage_retreat( $retreat_id ) ) {
			wp_die( esc_html__( 'You do not have permission to add attendants to this retreat.', 'dfx-parish-retreat-letters' ) );
		}

		$retreat = $this->retreat_model->get( $retreat_id );
		if ( ! $retreat ) {
			wp_die( esc_html__( 'Retreat not found.', 'dfx-parish-retreat-letters' ) );
		}

		$this->render_attendant_add_edit_page( $retreat );
	}

	/**
	 * Display the edit attendant page.
	 *
	 * @since 1.0.0
	 * @param int $retreat_id   Retreat ID.
	 * @param int $attendant_id Attendant ID.
	 */
	private function attendant_edit_page( $retreat_id, $attendant_id ) {
		if ( ! $retreat_id || ! $attendant_id ) {
			wp_die( esc_html__( 'Invalid retreat or attendant ID.', 'dfx-parish-retreat-letters' ) );
		}

		// Check permissions - message managers get a restricted version of the page, read-only users one with nothing editable
		if ( ! $this->permissions->current_user_can_view_retreat( $retreat_id ) ) {
			wp_die( esc_html__( 'You do not have permission to edit attendants for this retreat.', 'dfx-parish-retreat-letters' ) );
		}

		$retreat = $this->retreat_model->get( $retreat_id );
		$attendant = $this->attendant_model->get( $attendant_id );

		if ( ! $retreat || ! $attendant || $attendant->retreat_id != $retreat_id ) {
			wp_die( esc_html__( 'Retreat or attendant not found, or attendant does not belong to this retreat.', 'dfx-parish-retreat-letters' ) );
		}

		if ( DFXPRL_Attendant::is_withdrawn( $attendant ) ) {
			wp_die(
				esc_html__( 'This attendant has been withdrawn from the retreat and cannot be edited. Reactivate them from the "Withdrawn attendants" tab to edit their data.', 'dfx-parish-retreat-letters' ),
				esc_html__( 'Withdrawn attendant', 'dfx-parish-retreat-letters' ),
				array(
					'back_link' => true,
					'response'  => 403,
				)
			);
		}

		$this->render_attendant_add_edit_page( $retreat, $attendant );
	}

	/**
	 * Display the attendants CSV import page.
	 *
	 * @since 1.0.0
	 * @param int $retreat_id Retreat ID.
	 */
	private function attendants_import_page( $retreat_id ) {
		if ( ! $retreat_id ) {
			wp_die( esc_html__( 'Invalid retreat ID.', 'dfx-parish-retreat-letters' ) );
		}

		$retreat = $this->retreat_model->get( $retreat_id );
		if ( ! $retreat ) {
			wp_die( esc_html__( 'Retreat not found.', 'dfx-parish-retreat-letters' ) );
		}

		// Check permissions - only retreat managers and plugin administrators can import attendants
		if ( ! $this->permissions->current_user_can_manage_retreat( $retreat_id ) ) {
			wp_die( esc_html__( 'You do not have permission to import attendants for this retreat.', 'dfx-parish-retreat-letters' ) );
		}

		// Any form submission was already processed in admin_init. Render the page
		// regardless of the request method so the import result notices are shown;
		// returning early on POST left the admin body blank with no feedback.
		$this->render_csv_import_page( $retreat );
	}

	/**
	 * Handle attendant list page actions.
	 *
	 * @since 1.0.0
	 * @param int $retreat_id Retreat ID.
	 */
	private function handle_attendant_list_actions( $retreat_id ) {
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ?? '' ) ), 'dfxprl_attendants_action' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'dfx-parish-retreat-letters' ) );
		}

		$action = sanitize_text_field( wp_unslash( $_POST['action'] ?? '' ) );
		$attendant_id = absint( $_POST['attendant_id'] ?? 0 );

		if ( $action === 'delete' && $attendant_id ) {
			$attendant = $this->attendant_model->get( $attendant_id );
			if ( ! $attendant || (int) $attendant->retreat_id !== (int) $retreat_id || ! DFXPRL_Attendant::is_withdrawn( $attendant ) || ! $this->permissions->current_user_can_manage_retreat( $retreat_id ) ) {
				wp_die( esc_html__( 'Only withdrawn attendants can be deleted, and only by retreat managers.', 'dfx-parish-retreat-letters' ) );
			}
			if ( $this->attendant_model->delete( $attendant_id ) ) {
				$this->add_admin_notice( __( 'Attendant deleted successfully.', 'dfx-parish-retreat-letters' ), 'success' );
			} else {
				$this->add_admin_notice( __( 'Error deleting attendant.', 'dfx-parish-retreat-letters' ), 'error' );
			}
		}
	}

	/**
	 * Handle attendant add/edit form submission.
	 *
	 * @since 1.0.0
	 * @param int $retreat_id   Retreat ID.
	 * @param int $attendant_id Attendant ID for editing, 0 for adding.
	 */
	private function handle_attendant_add_edit_submission( $retreat_id, $attendant_id = 0 ) {
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ?? '' ) ), 'dfxprl_attendants_add_edit' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'dfx-parish-retreat-letters' ) );
		}

		// Get retreat to check which fields are enabled
		$retreat = $this->retreat_model->get( $retreat_id );
		if ( ! $retreat ) {
			wp_die( esc_html__( 'Invalid retreat.', 'dfx-parish-retreat-letters' ) );
		}

		$can_manage_retreat = $this->permissions->current_user_can_manage_retreat( $retreat_id );
		if ( ! $can_manage_retreat && ( ! $attendant_id || ! $this->permissions->current_user_can_manage_messages( $retreat_id ) ) ) {
			wp_die( esc_html__( 'You do not have permission to edit attendants for this retreat.', 'dfx-parish-retreat-letters' ) );
		}

		if ( $attendant_id ) {
			$attendant = $this->attendant_model->get( $attendant_id );
			if ( ! $attendant || (int) $attendant->retreat_id !== (int) $retreat_id ) {
				wp_die( esc_html__( 'Retreat or attendant not found, or attendant does not belong to this retreat.', 'dfx-parish-retreat-letters' ) );
			}
			if ( DFXPRL_Attendant::is_withdrawn( $attendant ) ) {
				wp_die( esc_html__( 'This attendant has been withdrawn from the retreat and cannot be edited.', 'dfx-parish-retreat-letters' ) );
			}
		}

		$physical_letters = absint( $_POST['physical_letters'] ?? 0 );
		$custom_values = $this->get_submitted_custom_field_values( $retreat_id );
		if ( is_wp_error( $custom_values ) ) {
			$this->add_admin_notice( $custom_values->get_error_message(), 'error' );
			return;
		}

		// Message managers can only change the physical letters count and the custom fields they are allowed to edit
		if ( ! $can_manage_retreat ) {
			if ( $this->attendant_model->update_physical_letters( $attendant_id, $physical_letters ) ) {
				$this->save_custom_field_values( $attendant_id, $custom_values );
				$this->add_admin_notice( __( 'Attendant updated successfully.', 'dfx-parish-retreat-letters' ), 'success' );
				wp_safe_redirect( admin_url( 'admin.php?page=dfxprl-retreats&action=attendants&retreat_id=' . $retreat_id ) );
				exit;
			}
			$this->add_admin_notice( __( 'Error updating attendant. Please check your data.', 'dfx-parish-retreat-letters' ), 'error' );
			return;
		}

		$data = array(
			'physical_letters'                => $physical_letters,
			'retreat_id'                      => $retreat_id,
			'name'                            => sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ),
			'surnames'                        => sanitize_text_field( wp_unslash( $_POST['surnames'] ?? '' ) ),
			'date_of_birth'                   => sanitize_text_field( wp_unslash( $_POST['date_of_birth'] ?? '' ) ),
			'emergency_contact_name'          => sanitize_text_field( wp_unslash( $_POST['emergency_contact_name'] ?? '' ) ),
			'emergency_contact_surname'       => sanitize_text_field( wp_unslash( $_POST['emergency_contact_surname'] ?? '' ) ),
			'emergency_contact_phone'         => sanitize_text_field( wp_unslash( $_POST['emergency_contact_phone'] ?? '' ) ),
			'emergency_contact_email'         => sanitize_email( wp_unslash( $_POST['emergency_contact_email'] ?? '' ) ),
			'emergency_contact_relationship'  => sanitize_text_field( wp_unslash( $_POST['emergency_contact_relationship'] ?? '' ) ),
			'invited_by'                      => sanitize_text_field( wp_unslash( $_POST['invited_by'] ?? '' ) ),
			'incompatibilities'               => sanitize_textarea_field( wp_unslash( $_POST['incompatibilities'] ?? '' ) ),
		);

		// Only process notes if enabled for this retreat
		if ( ! empty( $retreat->notes_enabled ) ) {
			$data['notes'] = sanitize_textarea_field( wp_unslash( $_POST['notes'] ?? '' ) );
		}

		// Only process internal_notes if enabled for this retreat
		if ( ! empty( $retreat->internal_notes_enabled ) ) {
			$data['internal_notes'] = sanitize_textarea_field( wp_unslash( $_POST['internal_notes'] ?? '' ) );
		}

		if ( $attendant_id ) {
			// Update existing attendant
			if ( $this->attendant_model->update( $attendant_id, $data ) ) {
				$this->save_custom_field_values( $attendant_id, $custom_values );
				$this->add_admin_notice( __( 'Attendant updated successfully.', 'dfx-parish-retreat-letters' ), 'success' );
				wp_safe_redirect( admin_url( 'admin.php?page=dfxprl-retreats&action=attendants&retreat_id=' . $retreat_id ) );
				exit;
			} else {
				$this->add_admin_notice( __( 'Error updating attendant. Please check your data.', 'dfx-parish-retreat-letters' ), 'error' );
			}
		} else {
			// Create new attendant
			$new_id = $this->attendant_model->create( $data );
			if ( $new_id ) {
				$this->save_custom_field_values( $new_id, $custom_values );
				$this->add_admin_notice( __( 'Attendant created successfully.', 'dfx-parish-retreat-letters' ), 'success' );
				wp_safe_redirect( admin_url( 'admin.php?page=dfxprl-retreats&action=attendants&retreat_id=' . $retreat_id ) );
				exit;
			} else {
				$this->add_admin_notice( __( 'Error creating attendant. Please check your data.', 'dfx-parish-retreat-letters' ), 'error' );
			}
		}
	}

	/**
	 * Read and validate the submitted values of the custom fields the current user can edit.
	 *
	 * @since 1.11.0
	 * @param int $retreat_id Retreat ID.
	 * @return array|WP_Error field_id => normalized value, or the first validation error.
	 */
	private function get_submitted_custom_field_values( $retreat_id ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce verified by the caller; values are normalized per field type below
		$submitted = isset( $_POST['custom_field'] ) && is_array( $_POST['custom_field'] ) ? wp_unslash( $_POST['custom_field'] ) : array();
		$values = array();

		foreach ( $this->custom_field_model->get_by_retreat( $retreat_id ) as $field ) {
			if ( ! $this->custom_field_model->current_user_can_edit( $field, $retreat_id ) ) {
				continue;
			}
			$value = $this->custom_field_model->normalize_value( $field, $submitted[ $field->slug ] ?? '' );
			if ( is_wp_error( $value ) ) {
				return $value;
			}
			$values[ $field->id ] = $value;
		}

		return $values;
	}

	/**
	 * Store custom field values for an attendant.
	 *
	 * @since 1.11.0
	 * @param int   $attendant_id Attendant ID.
	 * @param array $values       field_id => normalized value.
	 */
	private function save_custom_field_values( $attendant_id, $values ) {
		foreach ( $values as $field_id => $value ) {
			$this->custom_field_model->set_value( $field_id, $attendant_id, $value );
		}
	}

	/**
	 * Handle CSV import submission.
	 *
	 * @since 1.0.0
	 * @param int $retreat_id Retreat ID.
	 */
	private function handle_csv_import( $retreat_id ) {
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ?? '' ) ), 'dfxprl_attendants_import' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'dfx-parish-retreat-letters' ) );
		}

		if ( ! $this->permissions->current_user_can_manage_retreat( $retreat_id ) ) {
			wp_die( esc_html__( 'You do not have permission to import attendants for this retreat.', 'dfx-parish-retreat-letters' ) );
		}

		// Save the date format preference
		$date_format_preference = sanitize_text_field( wp_unslash( $_POST['date_format_preference'] ?? 'dmy' ) );
		if ( in_array( $date_format_preference, array( 'dmy', 'mdy' ), true ) ) {
			update_option( 'dfxprl_retreat_letters_date_format', $date_format_preference );
		}

		if ( ! isset( $_FILES['csv_file'] ) || ! isset( $_FILES['csv_file']['error'] ) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK ) {
			$this->add_admin_notice( __( 'Please select a valid CSV file.', 'dfx-parish-retreat-letters' ), 'error' );
			return;
		}

		$file = array_map( 'sanitize_text_field', $_FILES['csv_file'] );
		$file_path = $file['tmp_name'];

		// Basic file validation
		if ( $file['size'] > 2 * 1024 * 1024 ) { // 2MB limit
			$this->add_admin_notice( __( 'CSV file is too large. Maximum size is 2MB.', 'dfx-parish-retreat-letters' ), 'error' );
			return;
		}

		// Initialize WordPress filesystem for compatibility, though we need to use direct file operations for CSV streaming
		require_once ABSPATH . 'wp-admin/includes/file.php';
		WP_Filesystem();

		$handle = fopen( $file_path, 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		if ( ! $handle ) {
			$this->add_admin_notice( __( 'Unable to read CSV file.', 'dfx-parish-retreat-letters' ), 'error' );
			return;
		}

		$imported = 0;
		$updated = 0;
		$skipped = 0;
		$errors = 0;
		$line_number = 0;
		$error_details = array();
		$field_warnings = array();
		$withdrawn_skipped = 0;
		$ambiguous_dates = array();

		// Read header row for field mapping
		$headers = fgetcsv($handle, 0, ',', '"', '\\');
		$line_number++;

		if ( ! $headers ) {
			$this->add_admin_notice( __( 'CSV file appears to be empty or invalid.', 'dfx-parish-retreat-letters' ), 'error' );
			fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
			return;
		}

		// Create field mapping from headers
		$field_map = $this->create_field_mapping( $headers );
		$custom_field_map = $this->create_custom_field_mapping( $retreat_id, $headers );

		// Check if we have the required fields
		$missing_fields = $this->get_missing_required_fields( $field_map );
		if ( ! empty( $missing_fields ) ) {
			$this->add_admin_notice(
				sprintf(
					/* translators: %s: List of missing field names */
					__( 'Required fields missing from CSV: %s', 'dfx-parish-retreat-letters' ),
					implode( ', ', $missing_fields )
				),
				'error'
			);
			fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
			return;
		}

		while ( ( $row = fgetcsv($handle, 0, ',', '"', '\\') ) !== false ) {
			$line_number++;

			// Skip empty rows
			if ( empty( array_filter( $row ) ) ) {
				continue;
			}

			// Map row data using field mapping
			$mapped_data = $this->map_csv_row_data( $row, $field_map, $ambiguous_dates );

			if ( ! $mapped_data ) {
				$errors++;
				/* translators: %d: line number where the error occurred */
				$error_details[] = sprintf( __( 'Line %d: Invalid data format', 'dfx-parish-retreat-letters' ), $line_number );
				continue;
			}

			$mapped_data['retreat_id'] = $retreat_id;

			// Check if attendant already exists with the same name and date of birth
			$existing_attendant_id = $this->attendant_model->get_id_by_identity(
				$retreat_id,
				$mapped_data['name'],
				$mapped_data['surnames'],
				$mapped_data['date_of_birth']
			);

			if ( $existing_attendant_id && DFXPRL_Attendant::is_withdrawn( $this->attendant_model->get( $existing_attendant_id ) ) ) {
				// Withdrawn attendants are not editable, so their rows are left untouched
				$withdrawn_skipped++;
			} elseif ( $existing_attendant_id ) {
				// Update emergency contact information for existing attendant
				$emergency_contact_data = array(
					'emergency_contact_name'    => $mapped_data['emergency_contact_name'],
					'emergency_contact_surname' => $mapped_data['emergency_contact_surname'],
					'emergency_contact_phone'   => $mapped_data['emergency_contact_phone'],
					'emergency_contact_email'   => $mapped_data['emergency_contact_email'],
				);

				if ( $this->attendant_model->update_emergency_contact( $existing_attendant_id, $emergency_contact_data ) ) {
					$this->import_custom_field_values( $existing_attendant_id, $row, $custom_field_map, $line_number, $field_warnings );
					$updated++;
				} else {
					$errors++;
					/* translators: %d: line number where the error occurred */
					$error_details[] = sprintf( __( 'Line %d: Failed to update emergency contact for existing attendant', 'dfx-parish-retreat-letters' ), $line_number );
				}
			} else {
				// Create new attendant
				$new_attendant_id = $this->attendant_model->create( $mapped_data );
				if ( $new_attendant_id ) {
					$this->import_custom_field_values( $new_attendant_id, $row, $custom_field_map, $line_number, $field_warnings );
					$imported++;
				} else {
					$errors++;
					/* translators: %d: line number where the error occurred */
					$error_details[] = sprintf( __( 'Line %d: Failed to create attendant', 'dfx-parish-retreat-letters' ), $line_number );
				}
			}
		}

		fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

		if ( $imported > 0 ) {
			$this->add_admin_notice(
				sprintf(
					/* translators: %d: Number of imported attendants */
					__( 'Successfully imported %d new attendants.', 'dfx-parish-retreat-letters' ),
					$imported
				),
				'success'
			);
		}

		if ( $updated > 0 ) {
			$this->add_admin_notice(
				sprintf(
					/* translators: %d: Number of updated attendants */
					__( 'Successfully updated emergency contact information for %d existing attendants.', 'dfx-parish-retreat-letters' ),
					$updated
				),
				'success'
			);
		}

		if ( $skipped > 0 ) {
			$this->add_admin_notice(
				sprintf(
					/* translators: %d: Number of skipped attendants */
					__( '%d rows were skipped due to data issues.', 'dfx-parish-retreat-letters' ),
					$skipped
				),
				'info'
			);
		}

		if ( $errors > 0 ) {
			$error_message = sprintf(
				/* translators: %d: Number of errors */
				__( '%d rows had errors and were not imported.', 'dfx-parish-retreat-letters' ),
				$errors
			);

			// Add detailed error information if available
			if ( ! empty( $error_details ) && count( $error_details ) <= 10 ) {
				$error_message .= '<br><strong>' . esc_html__( 'Error details:', 'dfx-parish-retreat-letters' ) . '</strong><br>';
				$error_message .= implode( '<br>', array_slice( $error_details, 0, 10 ) );
				if ( count( $error_details ) > 10 ) {
					$error_message .= '<br>' . esc_html__( '...and more errors.', 'dfx-parish-retreat-letters' );
				}
			}

			$this->add_admin_notice( $error_message, 'warning' );
		}

		if ( $withdrawn_skipped > 0 ) {
			$this->add_admin_notice(
				sprintf(
					/* translators: %d: Number of CSV rows that match withdrawn attendants */
					__( '%d rows match withdrawn attendants and were not updated. Reactivate them first if you need to update their data.', 'dfx-parish-retreat-letters' ),
					$withdrawn_skipped
				),
				'info'
			);
		}

		if ( ! empty( $field_warnings ) ) {
			$warning_message = sprintf(
				/* translators: %d: Number of custom field values that could not be imported */
				__( '%d custom field values were not valid and were left unchanged.', 'dfx-parish-retreat-letters' ),
				count( $field_warnings )
			);
			$warning_message .= '<br>' . implode( '<br>', array_map( 'esc_html', array_slice( $field_warnings, 0, 10 ) ) );
			if ( count( $field_warnings ) > 10 ) {
				$warning_message .= '<br>' . esc_html__( '...and more errors.', 'dfx-parish-retreat-letters' );
			}
			$this->add_admin_notice( $warning_message, 'warning' );
		}

		// Warn about ambiguous dates if any were found
		if ( ! empty( $ambiguous_dates ) ) {
			$unique_ambiguous = array_unique( $ambiguous_dates );
			$current_preference = get_option( 'dfxprl_retreat_letters_date_format', 'dmy' );

			$preference_text = '';
			switch ( $current_preference ) {
				case 'dmy':
					$preference_text = __( 'DD/MM/YYYY (Day/Month/Year)', 'dfx-parish-retreat-letters' );
					break;
				case 'mdy':
					$preference_text = __( 'MM/DD/YYYY (Month/Day/Year)', 'dfx-parish-retreat-letters' );
					break;
				default:
					$preference_text = __( 'DD/MM/YYYY (Day/Month/Year)', 'dfx-parish-retreat-letters' );
					break;
			}

			$ambiguous_message = sprintf(
				/* translators: %1$d: Number of ambiguous dates, %2$s: Current preference */
				__( 'Warning: %1$d ambiguous date(s) were interpreted using your current preference (%2$s).', 'dfx-parish-retreat-letters' ),
				count( $unique_ambiguous ),
				$preference_text
			);

			if ( count( $unique_ambiguous ) <= 5 ) {
				$ambiguous_message .= '<br><strong>' . esc_html__( 'Ambiguous dates found:', 'dfx-parish-retreat-letters' ) . '</strong> ' . esc_html( implode( ', ', $unique_ambiguous ) );
			}

			$ambiguous_message .= '<br>' . esc_html__( 'To avoid ambiguity in future imports, consider using YYYY-MM-DD format.', 'dfx-parish-retreat-letters' );

			$this->add_admin_notice( $ambiguous_message, 'info' );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=dfxprl-retreats&action=attendants&retreat_id=' . $retreat_id ) );
		exit;
	}

	/**
	 * English CSV column names that are always accepted when importing attendants.
	 *
	 * The same lists, translated, are in create_field_mapping().
	 *
	 * @since 1.15.0
	 * @var array
	 */
	const IMPORT_COLUMN_ALIASES = array(
		'name'                           => array( 'name', 'first name' ),
		'surnames'                       => array( 'surname', 'surnames', 'last name' ),
		'date_of_birth'                  => array( 'date of birth', 'birth date', 'dob', 'birthdate' ),
		'emergency_contact_name'         => array( 'emergency contact name', 'emergency name', 'contact name', 'emergency contact first name', 'emergency first name', 'contact first name' ),
		'emergency_contact_surname'      => array( 'emergency contact surname', 'emergency surname', 'contact surname', 'emergency contact last name', 'emergency last name', 'contact last name' ),
		'emergency_contact_phone'        => array( 'emergency contact phone', 'emergency phone', 'contact phone', 'phone' ),
		'emergency_contact_email'        => array( 'emergency contact email', 'emergency email', 'contact email', 'email' ),
		'emergency_contact_relationship' => array( 'emergency contact relationship', 'relationship', 'contact relationship' ),
		'invited_by'                     => array( 'invited by', 'invited', 'inviter' ),
		'incompatibilities'              => array( 'incompatibilities', 'incompatibility', 'cannot be placed with' ),
		'notes'                          => array( 'notes', 'note', 'comments', 'comment' ),
	);

	/**
	 * Names of the CSV columns for importing attendants, in the language of the panel.
	 *
	 * @since 1.15.0
	 * @return array Field => label.
	 */
	private function get_import_column_labels() {
		return array(
			'name'                           => __( 'Name', 'dfx-parish-retreat-letters' ),
			'surnames'                       => __( 'Surnames', 'dfx-parish-retreat-letters' ),
			'date_of_birth'                  => __( 'Date of Birth', 'dfx-parish-retreat-letters' ),
			'emergency_contact_name'         => __( 'Emergency Contact Name', 'dfx-parish-retreat-letters' ),
			'emergency_contact_surname'      => __( 'Emergency Contact Surname', 'dfx-parish-retreat-letters' ),
			'emergency_contact_phone'        => __( 'Emergency Contact Phone', 'dfx-parish-retreat-letters' ),
			'emergency_contact_email'        => __( 'Emergency Contact Email', 'dfx-parish-retreat-letters' ),
			'emergency_contact_relationship' => __( 'Emergency Contact Relationship', 'dfx-parish-retreat-letters' ),
			'invited_by'                     => __( 'Invited By', 'dfx-parish-retreat-letters' ),
			'incompatibilities'              => __( 'Incompatibilities', 'dfx-parish-retreat-letters' ),
			'notes'                          => __( 'Notes', 'dfx-parish-retreat-letters' ),
		);
	}

	/**
	 * Create field mapping from CSV headers.
	 *
	 * @since 1.0.0
	 * @param array $headers CSV headers.
	 * @return array Field mapping array.
	 */
	private function create_field_mapping( $headers ) {
		$field_map = array();

		// Define field mappings for English and Spanish
		$field_mappings = array(
			/* translators: JSON array of CSV column headers that map to the "name" field when importing attendants.
			   Translate each value to the equivalent column header in your language. Keep the JSON format: ["value1", "value2"].
			   Example for Spanish: ["nombre", "nombre de pila"] */
			'name' => json_decode( __('["name", "first name"]', 'dfx-parish-retreat-letters' ), true ),
			/* translators: JSON array of CSV column headers that map to the "surnames" field when importing attendants.
			   Translate each value to the equivalent column header in your language. Keep the JSON format: ["value1", "value2"].
			   Example for Spanish: ["apellido", "apellidos"] */
			'surnames' => json_decode( __('["surname", "surnames", "last name"]', 'dfx-parish-retreat-letters' ), true ),
			/* translators: JSON array of CSV column headers that map to the "date of birth" field when importing attendants.
			   Translate each value to the equivalent column header in your language. Keep the JSON format: ["value1", "value2"].
			   Example for Spanish: ["fecha de nacimiento", "nacimiento"] */
			'date_of_birth' => json_decode( __('["date of birth", "birth date", "dob", "birthdate"]', 'dfx-parish-retreat-letters' ), true ),
			/* translators: JSON array of CSV column headers that map to the "emergency contact name" field when importing attendants.
			   Translate each value to the equivalent column header in your language. Keep the JSON format: ["value1", "value2"].
			   Example for Spanish: ["nombre del contacto de emergencia", "nombre de emergencia", "nombre del contacto"] */
			'emergency_contact_name' => json_decode( __('["emergency contact name", "emergency name", "contact name","emergency contact first name", "emergency first name", "contact first name"]', 'dfx-parish-retreat-letters' ), true ),
			/* translators: JSON array of CSV column headers that map to the "emergency contact surname" field when importing attendants.
			   Translate each value to the equivalent column header in your language. Keep the JSON format: ["value1", "value2"].
			   Example for Spanish: ["apellido del contacto de emergencia", "apellido de emergencia", "apellido del contacto"] */
			'emergency_contact_surname' => json_decode( __('["emergency contact surname", "emergency surname", "contact surname", "emergency contact last name", "emergency last name", "contact last name"]', 'dfx-parish-retreat-letters' ), true ),
			/* translators: JSON array of CSV column headers that map to the "emergency contact phone" field when importing attendants.
			   Translate each value to the equivalent column header in your language. Keep the JSON format: ["value1", "value2"].
			   Example for Spanish: ["teléfono de emergencia", "teléfono del contacto", "teléfono"] */
			'emergency_contact_phone' => json_decode( __('["emergency contact phone", "emergency phone", "contact phone", "phone"]', 'dfx-parish-retreat-letters' ), true ),
			/* translators: JSON array of CSV column headers that map to the "emergency contact email" field when importing attendants.
			   Translate each value to the equivalent column header in your language. Keep the JSON format: ["value1", "value2"].
			   Example for Spanish: ["email de emergencia", "email del contacto", "email"] */
			'emergency_contact_email' => json_decode( __('["emergency contact email", "emergency email", "contact email", "email"]', 'dfx-parish-retreat-letters' ), true ),
			/* translators: JSON array of CSV column headers that map to the "emergency contact relationship" field when importing attendants.
			   Translate each value to the equivalent column header in your language. Keep the JSON format: ["value1", "value2"].
			   Example for Spanish: ["parentesco del contacto de emergencia", "parentesco", "relación"] */
			'emergency_contact_relationship' => json_decode( __('["emergency contact relationship", "relationship", "contact relationship"]', 'dfx-parish-retreat-letters' ), true ),
			/* translators: JSON array of CSV column headers that map to the "invited by" field when importing attendants.
			   Translate each value to the equivalent column header in your language. Keep the JSON format: ["value1", "value2"].
			   Example for Spanish: ["invitado por", "invitador"] */
			'invited_by' => json_decode( __('["invited by", "invited", "inviter"]', 'dfx-parish-retreat-letters' ), true ),
			/* translators: JSON array of CSV column headers that map to the "incompatibilities" field when importing attendants.
			   Translate each value to the equivalent column header in your language. Keep the JSON format: ["value1", "value2"].
			   Example for Spanish: ["incompatibilidades", "incompatibilidad", "no puede estar con"] */
			'incompatibilities' => json_decode( __('["incompatibilities", "incompatibility", "cannot be placed with"]', 'dfx-parish-retreat-letters' ), true ),
			/* translators: JSON array of CSV column headers that map to the "notes" field when importing attendants.
			   Translate each value to the equivalent column header in your language. Keep the JSON format: ["value1", "value2"].
			   Example for Spanish: ["notas", "nota", "comentarios", "comentario"] */
			'notes' => json_decode( __('["notes", "note", "comments", "comment"]', 'dfx-parish-retreat-letters' ), true ),
		);

		// The English names and the column labels of the panel are always accepted too,
		// so a file keeps importing whatever the language of the panel is
		$field_labels = $this->get_import_column_labels();
		foreach ( $field_mappings as $field => $names ) {
			$field_mappings[ $field ] = array_values( array_unique( array_merge(
				is_array( $names ) ? $names : array(),
				self::IMPORT_COLUMN_ALIASES[ $field ],
				array( $field_labels[ $field ] )
			) ) );
		}

		// Normalize headers (lowercase, trim)
		$normalized_headers = array_map( function( $header ) {
			// Remove any BOM (Byte Order Mark) if present
			$header = preg_replace( '/^\xEF\xBB\xBF/', '', $header );
			// Convert accents to ASCII, lowercase, and trim whitespace
			$header = remove_accents( $header );
			$header = preg_replace( '/\s+/', ' ', $header ); // Replace multiple spaces with single space
			return strtolower( trim( $header ) );
		}, $headers );

		$normalized_field_mappings = array_map( function( $names ) {
			return array_map( function( $name ) {
				// Convert accents to ASCII, lowercase, and trim whitespace
				$name = remove_accents( $name );
				$name = preg_replace( '/\s+/', ' ', $name ); // Replace multiple spaces with single space
				return strtolower( trim( $name ) );
			}, $names );
		}, $field_mappings );

		// Map each field
		foreach ( $normalized_field_mappings as $field => $all_possible_names ) {

			foreach ( $normalized_headers as $index => $header ) {
				if ( in_array( $header, $all_possible_names, true ) ) {
					$field_map[ $field ] = $index;
					break;
				}
			}
		}

		return $field_map;
	}

	/**
	 * Map CSV headers to the importable custom fields of a retreat (by field name or slug).
	 *
	 * @since 1.11.0
	 * @param int   $retreat_id Retreat ID.
	 * @param array $headers    CSV headers.
	 * @return array Column index => field object.
	 */
	private function create_custom_field_mapping( $retreat_id, $headers ) {
		$normalize = function( $text ) {
			$text = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $text );
			$text = preg_replace( '/\s+/', ' ', remove_accents( $text ) );
			return strtolower( trim( $text ) );
		};

		$map = array();
		foreach ( $this->custom_field_model->get_by_retreat( $retreat_id ) as $field ) {
			if ( ! $field->importable ) {
				continue;
			}
			foreach ( $headers as $index => $header ) {
				$header = $normalize( $header );
				if ( $header === $normalize( $field->name ) || $header === $field->slug ) {
					$map[ $index ] = $field;
					break;
				}
			}
		}

		return $map;
	}

	/**
	 * Import the custom field values of one CSV row. Empty cells leave the current value untouched.
	 *
	 * @since 1.11.0
	 * @param int   $attendant_id     Attendant ID.
	 * @param array $row              CSV row.
	 * @param array $custom_field_map Column index => field object.
	 * @param int   $line_number      CSV line number (for warnings).
	 * @param array $warnings         Warnings collected so far (by reference).
	 */
	private function import_custom_field_values( $attendant_id, $row, $custom_field_map, $line_number, &$warnings ) {
		foreach ( $custom_field_map as $index => $field ) {
			$raw = trim( (string) ( $row[ $index ] ?? '' ) );
			if ( '' === $raw ) {
				continue;
			}

			if ( 'date' === $field->field_type ) {
				$parsed = $this->parse_flexible_date( $raw );
				$raw = $parsed ? $parsed : $raw;
			}

			$value = $this->custom_field_model->normalize_value( $field, $raw );
			if ( is_wp_error( $value ) ) {
				/* translators: 1: line number, 2: error message */
				$warnings[] = sprintf( __( 'Line %1$d: %2$s', 'dfx-parish-retreat-letters' ), $line_number, $value->get_error_message() );
				continue;
			}

			$this->custom_field_model->set_value( $field->id, $attendant_id, $value );
		}
	}

	/**
	 * Get missing required fields from field mapping.
	 *
	 * @since 1.0.0
	 * @param array $field_map Field mapping array.
	 * @return array Array of missing required field names.
	 */
	private function get_missing_required_fields( $field_map ) {
		$required_fields = array( 'name', 'surnames', 'date_of_birth', 'emergency_contact_name', 'emergency_contact_phone' );
		$missing_fields = array();

		foreach ( $required_fields as $field ) {
			if ( ! isset( $field_map[ $field ] ) ) {
				// Convert field name to user-friendly name
				switch ( $field ) {
					case 'name':
						$missing_fields[] = __( 'Name', 'dfx-parish-retreat-letters' );
						break;
					case 'surnames':
						$missing_fields[] = __( 'Surnames', 'dfx-parish-retreat-letters' );
						break;
					case 'date_of_birth':
						$missing_fields[] = __( 'Date of Birth', 'dfx-parish-retreat-letters' );
						break;
					case 'emergency_contact_name':
						$missing_fields[] = __( 'Emergency Contact Name', 'dfx-parish-retreat-letters' );
						break;
					case 'emergency_contact_surname':
						$missing_fields[] = __( 'Emergency Contact Surname', 'dfx-parish-retreat-letters' );
						break;
					case 'emergency_contact_phone':
						$missing_fields[] = __( 'Emergency Contact Phone', 'dfx-parish-retreat-letters' );
						break;
				}
			}
		}

		return $missing_fields;
	}

	/**
	 * Map CSV row data using field mapping.
	 *
	 * @since 1.0.0
	 * @param array $row CSV row data.
	 * @param array $field_map Field mapping array.
	 * @return array|false Mapped data or false on failure.
	 */
	private function map_csv_row_data( $row, $field_map, &$ambiguous_dates = null ) {
		$mapped_data = array();

		// Map each required field
		foreach ( $field_map as $field => $index ) {
			if ( ! isset( $row[ $index ] ) ) {
				return false;
			}
			$mapped_data[ $field ] = trim( $row[ $index ] );
		}

		// Special handling for date of birth - try to parse different formats
		if ( isset( $mapped_data['date_of_birth'] ) ) {
			// Check if date is ambiguous before parsing
			if ( is_array( $ambiguous_dates ) && $this->is_ambiguous_date( $mapped_data['date_of_birth'] ) ) {
				$ambiguous_dates[] = $mapped_data['date_of_birth'];
			}

			$parsed_date = $this->parse_flexible_date( $mapped_data['date_of_birth'] );
			if ( $parsed_date ) {
				$mapped_data['date_of_birth'] = $parsed_date;
			} else {
				// If date parsing fails, return false
				return false;
			}
		}

		// Ensure emergency_contact_email is always present (optional field)
		if ( ! isset( $mapped_data['emergency_contact_email'] ) ) {
			$mapped_data['emergency_contact_email'] = '';
		}
		
		// Ensure emergency_contact_relationship is always present (optional field)
		if ( ! isset( $mapped_data['emergency_contact_relationship'] ) ) {
			$mapped_data['emergency_contact_relationship'] = '';
		}
		
		// Ensure invited_by is always present (optional field)
		if ( ! isset( $mapped_data['invited_by'] ) ) {
			$mapped_data['invited_by'] = '';
		}
		
		// Ensure incompatibilities is always present (optional field)
		if ( ! isset( $mapped_data['incompatibilities'] ) ) {
			$mapped_data['incompatibilities'] = '';
		}
		
		// Ensure notes is always present (optional field)
		if ( ! isset( $mapped_data['notes'] ) ) {
			$mapped_data['notes'] = '';
		}

		return $mapped_data;
	}

	/**
	 * Create a DateTime from a format, accepting single-digit day/month while rejecting overflow.
	 *
	 * A plain round-trip comparison ($date->format($format) === $date_string) rejects valid
	 * dates whose day or month is written without a leading zero (e.g. "19/6/1946"), because
	 * DateTime::format() always emits two digits. Instead we validate through getLastErrors(),
	 * which still catches out-of-range parts such as "32/13/2020".
	 *
	 * @since 1.0.0
	 * @param string $format      DateTime format specifier (e.g. "d/m/Y").
	 * @param string $date_string Date string to parse.
	 * @return DateTime|false Parsed date on success, false on failure.
	 */
	private function create_date_from_format( $format, $date_string ) {
		// The "!" resets all fields not present in the format to the Unix epoch,
		// keeping the parsed date free of the current time of day.
		$date = DateTime::createFromFormat( '!' . $format, $date_string );

		if ( false === $date ) {
			return false;
		}

		$errors = DateTime::getLastErrors();
		if ( is_array( $errors ) && ( $errors['warning_count'] > 0 || $errors['error_count'] > 0 ) ) {
			return false;
		}

		return $date;
	}

	/**
	 * Parse date in various formats and return standardized format.
	 *
	 * @since 1.0.0
	 * @param string $date_string Date string in various formats.
	 * @param string $preferred_format Optional preferred format hint.
	 * @return string|false Standardized date (Y-m-d) or false on failure.
	 */
	private function parse_flexible_date( $date_string, $preferred_format = '' ) {
		if ( empty( $date_string ) ) {
			return false;
		}

		// Remove extra whitespace
		$date_string = trim( $date_string );

		// Get user's preferred date format from settings (only for ambiguous dates)
		if ( empty( $preferred_format ) ) {
			$preferred_format = get_option( 'dfxprl_retreat_letters_date_format', 'dmy' );
		}

		// Try to auto-detect format based on unambiguous dates first
		$detected_format = $this->detect_date_format( $date_string );
		if ( $detected_format ) {
			$date = $this->create_date_from_format( $detected_format, $date_string );
			if ( $date && $this->is_reasonable_date( $date ) ) {
				return $date->format( 'Y-m-d' );
			}
		}

		// For ambiguous dates, use user preference
		$formats = $this->get_date_formats_by_preference( $preferred_format );

		foreach ( $formats as $format ) {
			$date = $this->create_date_from_format( $format, $date_string );
			if ( $date && $this->is_reasonable_date( $date ) ) {
				return $date->format( 'Y-m-d' );
			}
		}

		// Try natural language parsing as last resort
		$timestamp = strtotime( $date_string );
		if ( $timestamp !== false ) {
			$date = new DateTime();
			$date->setTimestamp( $timestamp );

			if ( $this->is_reasonable_date( $date ) ) {
				return $date->format( 'Y-m-d' );
			}
		}

		return false;
	}

	/**
	 * Detect date format for unambiguous dates.
	 *
	 * @since 1.0.0
	 * @param string $date_string Date string.
	 * @return string|false Detected format or false if ambiguous.
	 */
	private function detect_date_format( $date_string ) {
		// Regular expressions for different date formats
		$patterns = array(
			'Y-m-d' => '/^(\d{4})-(\d{1,2})-(\d{1,2})$/',    // 2023-01-15
			'Y/m/d' => '/^(\d{4})\/(\d{1,2})\/(\d{1,2})$/',   // 2023/01/15
			'd/m/Y' => '/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/',   // 15/01/2023
			'm/d/Y' => '/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/',   // 01/15/2023 (same pattern as d/m/Y)
			'd-m-Y' => '/^(\d{1,2})-(\d{1,2})-(\d{4})$/',     // 15-01-2023
			'm-d-Y' => '/^(\d{1,2})-(\d{1,2})-(\d{4})$/',     // 01-15-2023 (same pattern as d-m-Y)
			'd.m.Y' => '/^(\d{1,2})\.(\d{1,2})\.(\d{4})$/',   // 15.01.2023
			'm.d.Y' => '/^(\d{1,2})\.(\d{1,2})\.(\d{4})$/',   // 01.15.2023 (same pattern as d.m.Y)
		);

		foreach ( $patterns as $format => $pattern ) {
			if ( preg_match( $pattern, $date_string, $matches ) ) {
				// For YYYY-MM-DD and YYYY/MM/DD formats, they're unambiguous
				if ( in_array( $format, array( 'Y-m-d', 'Y/m/d' ), true ) ) {
					return $format;
				}

				// For other formats, check if day > 12 to determine if it's unambiguous
				$part1 = intval( $matches[1] );
				$part2 = intval( $matches[2] );

				// If either part is > 12, we can determine the format
				if ( $part1 > 12 ) {
					// First part is day, so format is d/m/Y, d-m-Y, or d.m.Y
					if ( strpos( $format, 'd/' ) === 0 || strpos( $format, 'd-' ) === 0 || strpos( $format, 'd.' ) === 0 ) {
						return $format;
					}
				} elseif ( $part2 > 12 ) {
					// Second part is day, so format is m/d/Y, m-d-Y, or m.d.Y
					if ( strpos( $format, 'm/' ) === 0 || strpos( $format, 'm-' ) === 0 || strpos( $format, 'm.' ) === 0 ) {
						return $format;
					}
				}
			}
		}

		return false; // Ambiguous or not recognized
	}

	/**
	 * Get date formats ordered by preference.
	 *
	 * @since 1.0.0
	 * @param string $preferred_format User's preferred format.
	 * @return array Ordered array of date formats.
	 */
	private function get_date_formats_by_preference( $preferred_format ) {
		switch ( $preferred_format ) {
			case 'dmy':
				// Day/Month/Year preference - prioritize d/m/Y formats
				return array(
					'Y-m-d', 'Y/m/d', 'd/m/Y', 'd-m-Y', 'd.m.Y', 'd/m/y', 'd-m-y',
					'm/d/Y', 'm-d-Y', 'm.d.Y', 'm/d/y', 'm-d-y'
				);
			case 'mdy':
				// Month/Day/Year preference - prioritize m/d/Y formats
				return array(
					'Y-m-d', 'Y/m/d', 'm/d/Y', 'm-d-Y', 'm.d.Y', 'm/d/y', 'm-d-y',
					'd/m/Y', 'd-m-Y', 'd.m.Y', 'd/m/y', 'd-m-y'
				);
			default:
				// Default to Day/Month/Year format if invalid preference
				return array(
					'Y-m-d', 'Y/m/d', 'd/m/Y', 'd-m-Y', 'd.m.Y', 'd/m/y', 'd-m-y',
					'm/d/Y', 'm-d-Y', 'm.d.Y', 'm/d/y', 'm-d-y'
				);
		}
	}

	/**
	 * Check if a date is within reasonable bounds.
	 *
	 * @since 1.0.0
	 * @param DateTime $date Date object to validate.
	 * @return bool True if reasonable, false otherwise.
	 */
	private function is_reasonable_date( $date ) {
		$now = new DateTime();
		$min_date = new DateTime( '1900-01-01' );

		return $date <= $now && $date >= $min_date;
	}

	/**
	 * Check if a date string is ambiguous.
	 *
	 * @since 1.0.0
	 * @param string $date_string Date string to check.
	 * @return bool True if ambiguous, false if unambiguous.
	 */
	private function is_ambiguous_date( $date_string ) {
		return $this->detect_date_format( $date_string ) === false;
	}

	/**
	 * AJAX handler for deleting attendants.
	 *
	 * @since 1.0.0
	 */
	public function ajax_delete_attendant() {
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'dfxprl_retreats_nonce' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'dfx-parish-retreat-letters' ) );
		}

		$attendant = $this->get_managed_attendant_from_request();

		// Only withdrawn attendants can be deleted
		if ( ! DFXPRL_Attendant::is_withdrawn( $attendant ) ) {
			wp_send_json_error( array( 'message' => __( 'Only withdrawn attendants can be deleted. Withdraw the attendant first.', 'dfx-parish-retreat-letters' ) ) );
		}

		// Letters that can go back to their senders must be returned before the attendant is deleted,
		// unless the user chooses to delete them without returning them (for instance, after a failed return)
		$returnable = ( new DFXPRL_LetterReturn() )->get_returnable_counts( array( $attendant->id ) )[ (int) $attendant->id ] ?? 0;
		$force      = ! empty( $_POST['force'] );
		if ( $returnable > 0 && $force ) {
			$this->check_letters_can_be_deleted_without_return( $attendant->retreat_id, $attendant->id );
			$this->log_letters_deleted_without_return( $attendant->retreat_id, $returnable, $attendant->id );
		} elseif ( $returnable > 0 ) {
			wp_send_json_error( array( 'message' => sprintf(
				/* translators: %d: number of letters that can still be returned by email */
				__( "This attendant cannot be deleted yet. Letters still to be returned to their senders by email: %d. Return them first from the attendant's Messages page.", 'dfx-parish-retreat-letters' ),
				$returnable
			) ) );
		}

		if ( $this->attendant_model->delete( $attendant->id ) ) {
			wp_send_json_success( array( 'message' => __( 'Attendant deleted successfully.', 'dfx-parish-retreat-letters' ) ) );
		} else {
			wp_send_json_error( array( 'message' => __( 'Error deleting attendant.', 'dfx-parish-retreat-letters' ) ) );
		}
	}

	/**
	 * AJAX handler to withdraw an attendant from the retreat.
	 *
	 * @since 1.13.0
	 */
	public function ajax_withdraw_attendant() {
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'dfxprl_retreats_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'dfx-parish-retreat-letters' ) ) );
		}

		$attendant = $this->get_managed_attendant_from_request();

		if ( DFXPRL_Attendant::is_withdrawn( $attendant ) ) {
			wp_send_json_error( array( 'message' => __( 'This attendant has already been withdrawn.', 'dfx-parish-retreat-letters' ) ) );
		}

		if ( ! $this->attendant_model->withdraw( $attendant->id, get_current_user_id() ) ) {
			wp_send_json_error( array( 'message' => __( 'Error withdrawing the attendant. Please try again.', 'dfx-parish-retreat-letters' ) ) );
		}

		wp_send_json_success( array( 'message' => __( 'Attendant withdrawn. You can find them in the "Withdrawn attendants" tab.', 'dfx-parish-retreat-letters' ) ) );
	}

	/**
	 * AJAX handler to bring a withdrawn attendant back to the retreat.
	 *
	 * @since 1.13.0
	 */
	public function ajax_reactivate_attendant() {
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'dfxprl_retreats_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'dfx-parish-retreat-letters' ) ) );
		}

		$attendant = $this->get_managed_attendant_from_request();

		if ( ! DFXPRL_Attendant::is_withdrawn( $attendant ) ) {
			wp_send_json_error( array( 'message' => __( 'This attendant has not been withdrawn.', 'dfx-parish-retreat-letters' ) ) );
		}

		if ( ! $this->attendant_model->reactivate( $attendant->id ) ) {
			wp_send_json_error( array( 'message' => __( 'Error reactivating the attendant. Please try again.', 'dfx-parish-retreat-letters' ) ) );
		}

		wp_send_json_success( array( 'message' => __( 'Attendant reactivated.', 'dfx-parish-retreat-letters' ) ) );
	}

	/**
	 * Get the attendant of an AJAX request, checking that the current user manages its retreat.
	 *
	 * Sends a JSON error (and stops) when the attendant does not exist or the user lacks permission.
	 * The nonce must be verified by the caller.
	 *
	 * @since 1.13.0
	 * @return object Attendant object.
	 */
	private function get_managed_attendant_from_request() {
		$attendant = $this->attendant_model->get( absint( $_POST['attendant_id'] ?? 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by the caller

		if ( ! $attendant ) {
			wp_send_json_error( array( 'message' => __( 'Attendant not found.', 'dfx-parish-retreat-letters' ) ) );
		}

		if ( ! $this->permissions->current_user_can_manage_retreat( $attendant->retreat_id ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to perform this action.', 'dfx-parish-retreat-letters' ) ) );
		}

		return $attendant;
	}

	/**
	 * AJAX handler to withdraw every active attendant of a retreat.
	 * Includes security verification and a typed confirmation check.
	 *
	 * @since 1.13.0 Replaces the former "delete all attendants" action.
	 */
	public function ajax_withdraw_all_attendants() {
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'dfxprl_retreats_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'dfx-parish-retreat-letters' ) ) );
		}

		$retreat_id = absint( $_POST['retreat_id'] ?? 0 );
		$confirmation_text = sanitize_text_field( wp_unslash( $_POST['confirmation_text'] ?? '' ) );

		$retreat = $this->retreat_model->get( $retreat_id );
		if ( ! $retreat ) {
			wp_send_json_error( array( 'message' => __( 'Retreat not found.', 'dfx-parish-retreat-letters' ) ) );
		}

		if ( ! $this->permissions->current_user_can_manage_retreat( $retreat_id ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to perform this action.', 'dfx-parish-retreat-letters' ) ) );
		}

		// Verify the confirmation text matches exactly (using translatable string)
		if ( $confirmation_text !== __( 'WITHDRAW ALL ATTENDANTS', 'dfx-parish-retreat-letters' ) ) {
			wp_send_json_error( array( 'message' => __( 'Confirmation text verification failed. Action cancelled for security.', 'dfx-parish-retreat-letters' ) ) );
		}

		$withdrawn = $this->attendant_model->withdraw_all_by_retreat( $retreat_id, get_current_user_id() );
		if ( false === $withdrawn ) {
			wp_send_json_error( array( 'message' => __( 'Error withdrawing attendants. Please try again.', 'dfx-parish-retreat-letters' ) ) );
		}

		if ( class_exists( 'DFXPRL_GDPR' ) ) {
			DFXPRL_GDPR::get_instance()->log_audit_event( 'attendants_all_withdrawn', array(
				'retreat_id'       => (int) $retreat_id,
				'retreat_name'     => $retreat->name,
				'attendants_count' => (int) $withdrawn,
			) );
		}

		wp_send_json_success( array(
			'message' => sprintf(
				/* translators: %d: Number of withdrawn attendants */
				__( '%d attendants have been withdrawn. You can find them in the "Withdrawn attendants" tab.', 'dfx-parish-retreat-letters' ),
				$withdrawn
			),
		) );
	}

	/**
	 * Render the fields to write the retreat texts of the letters form in each language.
	 *
	 * @since 1.15.0
	 * @param object|null $retreat Retreat being edited, or null for a new one.
	 */
	private function render_form_translations_fields( $retreat ) {
		$main_locale  = DFXPRL_Form_Languages::get_main_locale();
		$languages    = DFXPRL_Form_Languages::get_languages();
		$translations = $retreat ? DFXPRL_Form_Languages::get_manual_translations( $retreat ) : array();
		$can_translate = DFXPRL_Translator::get_instance()->is_configured();
		?>
		<p class="description">
			<?php
			printf(
				/* translators: %s: name of the main language, e.g. "Español" */
				esc_html__( 'The texts above are written in the main language of the site (%s). Visitors can see the letters form in other languages; write here a version of these texts for each language you want. Empty fields use the automatic translation, if it is configured in the global settings, or the original text otherwise.', 'dfx-parish-retreat-letters' ),
				esc_html( $languages[ $main_locale ] )
			);
			?>
		</p>
		<?php if ( ! $can_translate && $this->permissions->current_user_can_manage_plugin() ) : ?>
			<p class="description">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=dfxprl-global-settings' ) ); ?>"><?php esc_html_e( 'Configure automatic translation', 'dfx-parish-retreat-letters' ); ?></a>
			</p>
		<?php endif; ?>
		<div class="dfxprl-form-translations">
			<?php foreach ( $languages as $locale => $name ) : ?>
				<?php
				if ( $locale === $main_locale ) {
					continue;
				}
				$values  = $translations[ $locale ] ?? array();
				$prefix  = 'form_translations[' . $locale . ']';
				$id_base = 'form_translations_' . $locale;
				?>
				<details class="dfxprl-form-translation" data-locale="<?php echo esc_attr( $locale ); ?>" style="margin: 8px 0; padding: 6px 10px; border: 1px solid #c3c4c7; background: #fff;">
					<summary style="cursor: pointer; font-weight: 600;">
						<?php echo esc_html( $name ); ?>
						<?php if ( $values ) : ?>
							<span class="description" style="font-weight: normal;"><?php esc_html_e( '(written)', 'dfx-parish-retreat-letters' ); ?></span>
						<?php endif; ?>
					</summary>
					<?php if ( $can_translate ) : ?>
						<p>
							<button type="button" class="button dfxprl-translate-form-texts" data-locale="<?php echo esc_attr( $locale ); ?>" data-retreat-id="<?php echo esc_attr( $retreat->id ?? 0 ); ?>">
								<?php esc_html_e( 'Translate automatically', 'dfx-parish-retreat-letters' ); ?>
							</button>
							<span class="description"><?php esc_html_e( 'Fills these fields from the texts above, so you can review them before saving.', 'dfx-parish-retreat-letters' ); ?></span>
						</p>
					<?php endif; ?>
					<p>
						<label for="<?php echo esc_attr( $id_base . '_custom_message' ); ?>"><?php esc_html_e( 'Custom Message for Letter Senders', 'dfx-parish-retreat-letters' ); ?></label>
						<textarea id="<?php echo esc_attr( $id_base . '_custom_message' ); ?>" name="<?php echo esc_attr( $prefix . '[custom_message]' ); ?>" data-field="custom_message" rows="4" class="large-text" lang="<?php echo esc_attr( str_replace( '_', '-', $locale ) ); ?>"><?php echo esc_textarea( $values['custom_message'] ?? '' ); ?></textarea>
					</p>
					<p>
						<label for="<?php echo esc_attr( $id_base . '_disclaimer_text' ); ?>"><?php esc_html_e( 'Legal Disclaimer Text', 'dfx-parish-retreat-letters' ); ?></label>
						<textarea id="<?php echo esc_attr( $id_base . '_disclaimer_text' ); ?>" name="<?php echo esc_attr( $prefix . '[disclaimer_text]' ); ?>" data-field="disclaimer_text" rows="4" class="large-text" lang="<?php echo esc_attr( str_replace( '_', '-', $locale ) ); ?>"><?php echo esc_textarea( $values['disclaimer_text'] ?? '' ); ?></textarea>
					</p>
					<p>
						<label for="<?php echo esc_attr( $id_base . '_disclaimer_acceptance_text' ); ?>"><?php esc_html_e( 'Disclaimer Acceptance Text', 'dfx-parish-retreat-letters' ); ?></label>
						<input type="text" id="<?php echo esc_attr( $id_base . '_disclaimer_acceptance_text' ); ?>" name="<?php echo esc_attr( $prefix . '[disclaimer_acceptance_text]' ); ?>" data-field="disclaimer_acceptance_text" class="large-text" lang="<?php echo esc_attr( str_replace( '_', '-', $locale ) ); ?>" value="<?php echo esc_attr( $values['disclaimer_acceptance_text'] ?? '' ); ?>">
					</p>
				</details>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * AJAX handler that translates the retreat texts of the letters form into a language,
	 * to fill the translation fields of the retreat form.
	 *
	 * @since 1.15.0
	 */
	public function ajax_translate_form_texts() {
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'dfxprl_retreats_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'dfx-parish-retreat-letters' ) ) );
		}

		// Editing a retreat requires managing it; creating one requires managing the plugin
		$retreat_id = absint( $_POST['retreat_id'] ?? 0 );
		$allowed    = $retreat_id ? $this->permissions->current_user_can_manage_retreat( $retreat_id ) : $this->permissions->current_user_can_manage_plugin();
		if ( ! $allowed ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to perform this action.', 'dfx-parish-retreat-letters' ) ) );
		}

		$locale = DFXPRL_Form_Languages::match_locale( sanitize_text_field( wp_unslash( $_POST['locale'] ?? '' ) ) );
		if ( ! $locale || $locale === DFXPRL_Form_Languages::get_main_locale() ) {
			wp_send_json_error( array( 'message' => __( 'Language not supported.', 'dfx-parish-retreat-letters' ) ) );
		}

		$texts = array(
			'custom_message'             => wp_kses_post( wp_unslash( $_POST['custom_message'] ?? '' ) ),
			'disclaimer_text'            => wp_kses_post( wp_unslash( $_POST['disclaimer_text'] ?? '' ) ),
			'disclaimer_acceptance_text' => sanitize_text_field( wp_unslash( $_POST['disclaimer_acceptance_text'] ?? '' ) ),
		);
		if ( '' === trim( implode( '', $texts ) ) ) {
			wp_send_json_error( array( 'message' => __( 'There are no texts to translate. Write the custom message or the legal disclaimer first.', 'dfx-parish-retreat-letters' ) ) );
		}

		$translated = DFXPRL_Translator::get_instance()->translate_retreat_texts( $texts, $locale );
		if ( is_wp_error( $translated ) ) {
			wp_send_json_error( array( 'message' => $translated->get_error_message() ) );
		}

		wp_send_json_success( array( 'translations' => $translated ) );
	}

	/**
	 * AJAX handler to empty a finished retreat: permanently delete all its attendants
	 * (active and withdrawn) with their letters and related data, keeping the retreat.
	 *
	 * @since 1.15.0
	 */
	public function ajax_empty_retreat() {
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'dfxprl_retreats_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'dfx-parish-retreat-letters' ) ) );
		}

		$retreat_id = absint( $_POST['retreat_id'] ?? 0 );
		$retreat_name = sanitize_text_field( wp_unslash( $_POST['retreat_name'] ?? '' ) );

		$retreat = $this->retreat_model->get( $retreat_id );
		if ( ! $retreat ) {
			wp_send_json_error( array( 'message' => __( 'Retreat not found.', 'dfx-parish-retreat-letters' ) ) );
		}

		if ( ! $this->permissions->current_user_can_manage_retreat( $retreat_id ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to perform this action.', 'dfx-parish-retreat-letters' ) ) );
		}

		if ( ! DFXPRL_Retreat::has_ended( $retreat ) ) {
			wp_send_json_error( array( 'message' => __( 'A retreat can only be emptied after its end date.', 'dfx-parish-retreat-letters' ) ) );
		}

		if ( $retreat->name !== $retreat_name ) {
			wp_send_json_error( array( 'message' => __( 'Retreat name verification failed. Action cancelled for security.', 'dfx-parish-retreat-letters' ) ) );
		}

		// Letters of withdrawn attendants that can go back to their senders must be returned first,
		// unless the user chooses to delete them without returning them
		$returnable = ( new DFXPRL_LetterReturn() )->get_returnable_count_by_retreat( $retreat_id );
		$force      = ! empty( $_POST['force'] );
		if ( $returnable > 0 && $force ) {
			$this->check_letters_can_be_deleted_without_return( $retreat_id );
			$this->log_letters_deleted_without_return( $retreat_id, $returnable );
		} elseif ( $returnable > 0 ) {
			wp_send_json_error( array( 'message' => sprintf(
				/* translators: %d: number of letters */
				__( 'The retreat cannot be emptied yet. Letters of withdrawn attendants still to be returned to their senders by email: %d. Return them first from the Messages page of each withdrawn attendant.', 'dfx-parish-retreat-letters' ),
				$returnable
			) ) );
		}

		$attendants_count = $this->attendant_model->get_count_by_retreat( $retreat_id, '', array( 'withdrawn' => false ) )
			+ $this->attendant_model->get_count_by_retreat( $retreat_id, '', array( 'withdrawn' => true ) );

		if ( ! $this->attendant_model->delete_by_retreat( $retreat_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Error emptying the retreat. Please try again.', 'dfx-parish-retreat-letters' ) ) );
		}

		if ( class_exists( 'DFXPRL_GDPR' ) ) {
			DFXPRL_GDPR::get_instance()->log_audit_event( 'retreat_emptied', array(
				'retreat_id'       => (int) $retreat_id,
				'retreat_name'     => $retreat->name,
				'attendants_count' => (int) $attendants_count,
			) );
		}

		wp_send_json_success( array(
			'message' => sprintf(
				/* translators: %d: Number of deleted attendants */
				__( 'Retreat emptied: %d attendants have been deleted together with their letters. The retreat and its settings are kept.', 'dfx-parish-retreat-letters' ),
				$attendants_count
			),
		) );
	}

	/**
	 * Export attendants CSV.
	 *
	 * @since 1.0.0
	 * @param int $retreat_id Retreat ID.
	 */
	private function export_attendants_csv( $retreat_id ) {
		$retreat = $this->retreat_model->get( $retreat_id );
		if ( ! $retreat ) {
			return;
		}

		// Clear any existing output buffers to prevent HTML from mixing with CSV
		while ( ob_get_level() ) {
			ob_end_clean();
		}

		$csv_data = $this->attendant_model->export_csv_data( $retreat_id );
		// translators: %1$s is the retreat name, %2$s is the current date (YYYY-MM-DD)
		$filename = sprintf(__('retreat-%1$s-attendants-%2$s.csv', 'dfx-parish-retreat-letters'),
			sanitize_file_name( $retreat->name ), gmdate( 'Y-m-d' ) );

		header( 'Content-Type: text/csv' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'Pragma: no-cache' );
		header( 'Expires: 0' );

		$output = fopen( 'php://output', 'w' );

		// Write BOM for UTF-8
		fprintf( $output, chr(0xEF).chr(0xBB).chr(0xBF) );

		// Write headers
		fputcsv($output, $csv_data['headers'], ',', '"', '\\');

		// Write data
		foreach ( $csv_data['rows'] as $row ) {
			fputcsv($output, $row, ',', '"', '\\');
		}

		fclose( $output ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}

	/**
	 * AJAX handler for CSV export.
	 *
	 * @since 1.0.0
	 */
	public function ajax_export_attendants_csv() {
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'dfxprl_retreats_nonce' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'dfx-parish-retreat-letters' ) );
		}

		$retreat_id = absint( $_POST['retreat_id'] ?? 0 );
		$this->export_attendants_csv( $retreat_id );
	}

	/**
	 * Render the filter row of a custom field in the attendants list filters.
	 *
	 * @since 26.11.11
	 * @param object $field   Field object.
	 * @param array  $filters Active filters (parameter name => value).
	 */
	private function render_custom_field_filter( $field, $filters ) {
		$params = DFXPRL_Custom_Field::get_filter_params( $field );
		$id = 'dfxprl-filter-cf-' . $field->slug;
		?>
		<tr>
			<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $field->name ); ?></label></th>
			<td>
				<?php if ( isset( $params['min'] ) ) : ?>
					<?php $input_type = 'date' === $field->field_type ? 'date' : 'number'; ?>
					<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html_x( 'From', 'start of a filter range', 'dfx-parish-retreat-letters' ); ?></label>
					<input type="<?php echo esc_attr( $input_type ); ?>" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $params['min'] ); ?>" value="<?php echo esc_attr( $filters[ $params['min'] ] ?? '' ); ?>"<?php echo 'number' === $input_type ? ' step="any" class="small-text"' : ''; ?>>
					<label for="<?php echo esc_attr( $id ); ?>-max"><?php echo esc_html_x( 'To', 'end of a filter range', 'dfx-parish-retreat-letters' ); ?></label>
					<input type="<?php echo esc_attr( $input_type ); ?>" id="<?php echo esc_attr( $id ); ?>-max" name="<?php echo esc_attr( $params['max'] ); ?>" value="<?php echo esc_attr( $filters[ $params['max'] ] ?? '' ); ?>"<?php echo 'number' === $input_type ? ' step="any" class="small-text"' : ''; ?>>
				<?php elseif ( 'checkbox' === $field->field_type ) : ?>
					<?php $current = $filters[ $params['value'] ] ?? ''; ?>
					<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $params['value'] ); ?>">
						<option value=""><?php echo esc_html_x( 'Any', 'filter option that matches every attendant', 'dfx-parish-retreat-letters' ); ?></option>
						<option value="1" <?php selected( $current, '1' ); ?>><?php esc_html_e( 'Yes', 'dfx-parish-retreat-letters' ); ?></option>
						<option value="0" <?php selected( $current, '0' ); ?>><?php esc_html_e( 'No', 'dfx-parish-retreat-letters' ); ?></option>
					</select>
				<?php elseif ( 'select' === $field->field_type ) : ?>
					<?php $current = $filters[ $params['value'] ] ?? ''; ?>
					<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $params['value'] ); ?>">
						<option value=""><?php echo esc_html_x( 'Any', 'filter option that matches every attendant', 'dfx-parish-retreat-letters' ); ?></option>
						<?php foreach ( $field->options as $option ) : ?>
							<option value="<?php echo esc_attr( $option ); ?>" <?php selected( 0 === strcasecmp( $current, $option ) ); ?>><?php echo esc_html( $option ); ?></option>
						<?php endforeach; ?>
					</select>
				<?php else : ?>
					<input type="text" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $params['value'] ); ?>" value="<?php echo esc_attr( $filters[ $params['value'] ] ?? '' ); ?>" class="regular-text">
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}

	/**
	 * Render the attendants list page.
	 *
	 * @since 1.0.0
	 * @param object $retreat              Retreat object.
	 * @param array  $attendants           Array of attendant objects.
	 * @param string $search               Current search term.
	 * @param string $orderby              Column to order by.
	 * @param string $order                Order direction (ASC/DESC).
	 * @param array  $filters              Active filters.
	 * @param int    $page_num             Current page number.
	 * @param int    $total_pages          Total number of pages.
	 * @param int    $total_items          Total number of items.
	 * @param int    $total_messages       Total messages count for this retreat.
	 * @param int    $non_printed_messages Non-printed messages count for this retreat.
	 * @param int    $physical_letters     Physical letters count for this retreat.
	 * @param bool   $withdrawn_view       Whether the "Withdrawn attendants" tab is shown.
	 * @param array  $tab_counts           Attendants in each tab: { active, withdrawn }.
	 */
	private function render_attendants_list_page( $retreat, $attendants, $search, $orderby, $order, $filters, $page_num, $total_pages, $total_items, $total_messages = 0, $non_printed_messages = 0, $physical_letters = 0, $withdrawn_view = false, $tab_counts = array() ) {
		$can_manage_retreat = $this->permissions->current_user_can_manage_retreat( $retreat->id );
		// URL parameters that keep the current tab when sorting or filtering
		$view_params = $withdrawn_view ? array( 'status' => 'withdrawn' ) : array();

		// Letters that can still be returned by email, to warn before deleting a withdrawn attendant
		$returnable_counts = $withdrawn_view ? ( new DFXPRL_LetterReturn() )->get_returnable_counts( wp_list_pluck( $attendants, 'id' ) ) : array();

		// Custom fields shown as list columns, and their values for the attendants on this page
		$list_fields = array_filter( $this->custom_field_model->get_viewable_by_retreat( $retreat->id ), function( $field ) {
			return $field->show_in_list;
		} );
		$custom_values = $list_fields ? $this->custom_field_model->get_values_for_attendants( wp_list_pluck( $attendants, 'id' ) ) : array();

		// Columns available in this list, in their default order (the Actions column always goes last)
		$available_columns = array( 'name' );
		if ( $withdrawn_view ) {
			$available_columns[] = 'withdrawal';
		}
		array_push( $available_columns, 'date_of_birth', 'emergency_contact', 'invited_by', 'incompatibilities' );
		if ( ! empty( $retreat->notes_enabled ) ) {
			$available_columns[] = 'notes';
		}
		if ( ! empty( $retreat->internal_notes_enabled ) ) {
			$available_columns[] = 'internal_notes';
		}
		$available_columns[] = 'messages';
		$available_columns[] = 'physical_letters';
		$available_columns[] = 'total_letters';
		$available_columns[] = 'contact_log';
		$list_fields_by_key = array();
		foreach ( $list_fields as $field ) {
			$available_columns[] = 'cf_' . $field->slug;
			$list_fields_by_key[ 'cf_' . $field->slug ] = $field;
		}

		$log_summaries = $this->log_model->get_summaries_for_attendants( wp_list_pluck( $attendants, 'id' ) );

		// Apply the order saved by the retreat managers
		$saved_column_order = $this->retreat_model->get_list_column_order( $retreat );
		$column_order = $this->merge_list_column_order( $saved_column_order, $available_columns );

		// Helper function to generate sortable column header URL
		$get_sort_url = function( $column, $new_order = null ) use ( $retreat, $search, $orderby, $order, $filters, $view_params ) {
			if ( null === $new_order ) {
				$new_order = ( $orderby === $column && $order === 'ASC' ) ? 'DESC' : 'ASC';
			}
			$params = array(
				'page'      => 'dfxprl-retreats',
				'action'    => 'attendants',
				'retreat_id' => $retreat->id,
				'orderby'   => $column,
				'order'     => $new_order,
			) + $view_params;
			if ( ! empty( $search ) ) {
				$params['s'] = $search;
			}
			// Add filters to URL
			foreach ( $filters as $key => $value ) {
				if ( ! empty( $value ) ) {
					$params[ $key ] = $value;
				}
			}
			return add_query_arg( $params, admin_url( 'admin.php' ) );
		};

		// Helper function to generate Messages column sort URL with 4-state cycle
		$get_messages_sort_url = function() use ( $retreat, $search, $orderby, $order, $filters, $view_params ) {
			// Cycle: non_printed_count DESC -> message_count ASC -> message_count DESC -> non_printed_count ASC -> back to start
			$next_orderby = 'non_printed_count';
			$next_order = 'DESC';
			
			if ( $orderby === 'non_printed_count' && $order === 'DESC' ) {
				$next_orderby = 'message_count';
				$next_order = 'ASC';
			} elseif ( $orderby === 'message_count' && $order === 'ASC' ) {
				$next_orderby = 'message_count';
				$next_order = 'DESC';
			} elseif ( $orderby === 'message_count' && $order === 'DESC' ) {
				$next_orderby = 'non_printed_count';
				$next_order = 'ASC';
			}
			
			$params = array(
				'page'      => 'dfxprl-retreats',
				'action'    => 'attendants',
				'retreat_id' => $retreat->id,
				'orderby'   => $next_orderby,
				'order'     => $next_order,
			) + $view_params;
			if ( ! empty( $search ) ) {
				$params['s'] = $search;
			}
			// Add filters to URL
			foreach ( $filters as $key => $value ) {
				if ( ! empty( $value ) ) {
					$params[ $key ] = $value;
				}
			}
			return add_query_arg( $params, admin_url( 'admin.php' ) );
		};

		// The name column cycles through: name ascending, surnames ascending, name descending, surnames descending
		$name_sort_cycle = array(
			'name|ASC'      => array( 'surnames', 'ASC' ),
			'surnames|ASC'  => array( 'name', 'DESC' ),
			'name|DESC'     => array( 'surnames', 'DESC' ),
			'surnames|DESC' => array( 'name', 'ASC' ),
		);
		$name_sort_next = $name_sort_cycle[ $orderby . '|' . $order ] ?? array( 'name', 'ASC' );
		$name_sorted    = in_array( $orderby, array( 'name', 'surnames' ), true );

		// Helper function to generate sort indicator
		$get_sort_indicator = function( $column ) use ( $orderby, $order ) {
			if ( $orderby === $column ) {
				return $order === 'ASC' ? ' ▲' : ' ▼';
			}
			return '';
		};

		?>
		<div class="wrap">
			<h1 class="wp-heading-inline">
				<?php
				printf(
					/* translators: %s: Retreat name */
					esc_html__( 'Attendants for %s', 'dfx-parish-retreat-letters' ),
					esc_html( $retreat->name )
				);
				?>
			</h1>
			<?php if ( $this->permissions->current_user_can_manage_retreat( $retreat->id ) ) : ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=dfxprl-retreats&action=add_attendant&retreat_id=' . $retreat->id ) ); ?>" class="page-title-action">
					<?php esc_html_e( 'Add New Attendant', 'dfx-parish-retreat-letters' ); ?>
				</a>
			<?php endif; ?>
			<hr class="wp-header-end">

			<!-- Breadcrumb -->
			<p class="description">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=dfxprl-retreats' ) ); ?>"><?php esc_html_e( 'Retreats', 'dfx-parish-retreat-letters' ); ?></a>
				&gt; <?php echo esc_html( $retreat->name ); ?>
				&gt; <?php esc_html_e( 'Attendants', 'dfx-parish-retreat-letters' ); ?>
			</p>

			<?php $this->display_admin_notices(); ?>

			<?php $attendants_url = admin_url( 'admin.php?page=dfxprl-retreats&action=attendants&retreat_id=' . $retreat->id ); ?>
			<nav class="nav-tab-wrapper dfxprl-attendant-tabs">
				<a href="<?php echo esc_url( $attendants_url ); ?>" class="nav-tab<?php echo $withdrawn_view ? '' : ' nav-tab-active'; ?>">
					<?php
					printf(
						/* translators: %d: number of active attendants */
						esc_html__( 'Attendants (%d)', 'dfx-parish-retreat-letters' ),
						esc_html( $tab_counts['active'] ?? 0 )
					);
					?>
				</a>
				<a href="<?php echo esc_url( add_query_arg( 'status', 'withdrawn', $attendants_url ) ); ?>" class="nav-tab<?php echo $withdrawn_view ? ' nav-tab-active' : ''; ?>">
					<?php
					printf(
						/* translators: %d: number of withdrawn attendants */
						esc_html__( 'Withdrawn attendants (%d)', 'dfx-parish-retreat-letters' ),
						esc_html( $tab_counts['withdrawn'] ?? 0 )
					);
					?>
				</a>
			</nav>

			<form method="get" action="">
				<input type="hidden" name="page" value="dfxprl-retreats">
				<input type="hidden" name="action" value="attendants">
				<input type="hidden" name="retreat_id" value="<?php echo esc_attr( $retreat->id ); ?>">
				<?php if ( $withdrawn_view ) : ?>
					<input type="hidden" name="status" value="withdrawn">
				<?php endif; ?>
				<p class="search-box">
					<label class="screen-reader-text" for="attendant-search-input"><?php esc_html_e( 'Search Attendants:', 'dfx-parish-retreat-letters' ); ?></label>
					<input type="search" id="attendant-search-input" name="s" value="<?php echo esc_attr( $search ); ?>">
					<input type="submit" id="search-submit" class="button" value="<?php esc_attr_e( 'Search Attendants', 'dfx-parish-retreat-letters' ); ?>">
				</p>
			</form>

			<!-- Filters Section -->
			<div class="tablenav top" style="margin-bottom: 10px;">
				<div class="alignleft actions">
					<details <?php echo ( ! empty( array_filter( $filters ) ) ) ? 'open' : ''; ?>>
						<summary style="cursor: pointer; display: inline-block; padding: 5px 10px; background: #f0f0f1; border: 1px solid #c3c4c7; border-radius: 3px;">
							<span class="dashicons dashicons-filter" style="vertical-align: middle;"></span>
							<?php esc_html_e( 'Filters', 'dfx-parish-retreat-letters' ); ?>
							<?php if ( ! empty( array_filter( $filters ) ) ) : ?>
								<span class="description"><?php esc_html_e( '(Active)', 'dfx-parish-retreat-letters' ); ?></span>
							<?php endif; ?>
						</summary>
						<div style="padding: 10px; background: #fff; border: 1px solid #c3c4c7; border-top: none; margin-top: -1px;">
							<form method="get" action="">
								<input type="hidden" name="page" value="dfxprl-retreats">
								<input type="hidden" name="action" value="attendants">
								<input type="hidden" name="retreat_id" value="<?php echo esc_attr( $retreat->id ); ?>">
								<?php if ( $withdrawn_view ) : ?>
									<input type="hidden" name="status" value="withdrawn">
								<?php endif; ?>
								<?php if ( ! empty( $search ) ) : ?>
									<input type="hidden" name="s" value="<?php echo esc_attr( $search ); ?>">
								<?php endif; ?>
								<?php if ( ! empty( $orderby ) ) : ?>
									<input type="hidden" name="orderby" value="<?php echo esc_attr( $orderby ); ?>">
								<?php endif; ?>
								<?php if ( ! empty( $order ) ) : ?>
									<input type="hidden" name="order" value="<?php echo esc_attr( $order ); ?>">
								<?php endif; ?>
								
								<table class="form-table" style="margin: 0;">
									<tr>
										<th scope="row" style="width: 150px;"><label for="filter_name"><?php esc_html_e( 'Name', 'dfx-parish-retreat-letters' ); ?></label></th>
										<td><input type="text" id="filter_name" name="filter_name" value="<?php echo esc_attr( $filters['filter_name'] ); ?>" class="regular-text"></td>
									</tr>
									<tr>
										<th scope="row"><label for="filter_surnames"><?php esc_html_e( 'Surnames', 'dfx-parish-retreat-letters' ); ?></label></th>
										<td><input type="text" id="filter_surnames" name="filter_surnames" value="<?php echo esc_attr( $filters['filter_surnames'] ); ?>" class="regular-text"></td>
									</tr>
									<tr>
										<th scope="row"><label for="filter_invited_by"><?php esc_html_e( 'Invited By', 'dfx-parish-retreat-letters' ); ?></label></th>
										<td><input type="text" id="filter_invited_by" name="filter_invited_by" value="<?php echo esc_attr( $filters['filter_invited_by'] ); ?>" class="regular-text"></td>
									</tr>
									<tr>
										<th scope="row"><label for="filter_incompatibilities"><?php esc_html_e( 'Incompatibilities', 'dfx-parish-retreat-letters' ); ?></label></th>
										<td><input type="text" id="filter_incompatibilities" name="filter_incompatibilities" value="<?php echo esc_attr( $filters['filter_incompatibilities'] ); ?>" class="regular-text"></td>
									</tr>
									<tr>
										<th scope="row"><label for="filter_emergency_contact"><?php esc_html_e( 'Emergency Contact', 'dfx-parish-retreat-letters' ); ?></label></th>
										<td><input type="text" id="filter_emergency_contact" name="filter_emergency_contact" value="<?php echo esc_attr( $filters['filter_emergency_contact'] ); ?>" class="regular-text"></td>
									</tr>
									<?php if ( ! empty( $retreat->notes_enabled ) ) : ?>
									<tr>
										<th scope="row"><label for="filter_notes"><?php esc_html_e( 'Notes', 'dfx-parish-retreat-letters' ); ?></label></th>
										<td><input type="text" id="filter_notes" name="filter_notes" value="<?php echo esc_attr( $filters['filter_notes'] ); ?>" class="regular-text"></td>
									</tr>
									<?php endif; ?>
									<?php if ( ! empty( $retreat->internal_notes_enabled ) ) : ?>
									<tr>
										<th scope="row"><label for="filter_internal_notes"><?php esc_html_e( 'Internal Notes', 'dfx-parish-retreat-letters' ); ?></label></th>
										<td><input type="text" id="filter_internal_notes" name="filter_internal_notes" value="<?php echo esc_attr( $filters['filter_internal_notes'] ); ?>" class="regular-text"></td>
									</tr>
									<?php endif; ?>
									<?php foreach ( $this->custom_field_model->get_viewable_by_retreat( $retreat->id ) as $filter_field ) : ?>
										<?php $this->render_custom_field_filter( $filter_field, $filters ); ?>
									<?php endforeach; ?>
								</table>
								
								<p class="submit" style="margin: 10px 0 0; padding: 0;">
									<input type="submit" class="button button-primary" value="<?php esc_attr_e( 'Apply Filters', 'dfx-parish-retreat-letters' ); ?>">
									<?php if ( ! empty( array_filter( $filters ) ) ) : ?>
										<a href="<?php echo esc_url( admin_url( 'admin.php?page=dfxprl-retreats&action=attendants&retreat_id=' . $retreat->id ) ); ?>" class="button">
											<?php esc_html_e( 'Clear Filters', 'dfx-parish-retreat-letters' ); ?>
										</a>
									<?php endif; ?>
								</p>
							</form>
						</div>
					</details>
				</div>
			</div>

			<form method="post" action="">
				<?php wp_nonce_field( 'dfxprl_attendants_action' ); ?>
				<div class="tablenav top">
					<div class="alignleft actions">
						<p><?php
						/* translators: %d: number of attendants */
						printf( esc_html__( 'Total attendants: %d', 'dfx-parish-retreat-letters' ), esc_html( $total_items ) ); ?></p>
						<p style="margin-top: 5px;">
							<strong><?php esc_html_e( 'Messages:', 'dfx-parish-retreat-letters' ); ?></strong>
							<?php
							printf(
								/* translators: 1: total messages count, 2: non-printed messages count */
								esc_html__( '%1$d received (%2$d unprinted)', 'dfx-parish-retreat-letters' ),
								esc_html( $total_messages ),
								esc_html( $non_printed_messages )
							);
							?>
						</p>
						<p style="margin-top: 5px;" class="dfxprl-letters-summary">
							<?php echo $this->render_letters_summary( $total_messages, $physical_letters, $non_printed_messages ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped while building the HTML ?>
						</p>
						<?php
						$pending_returns = $withdrawn_view && $this->permissions->current_user_can_manage_messages( $retreat->id ) ? ( new DFXPRL_LetterReturn() )->get_returnable_count_by_retreat( $retreat->id ) : 0;
						if ( $pending_returns > 0 ) :
							?>
							<p style="margin-top: 5px;">
								<button type="button" class="button dfxprl-return-pending-letters" data-retreat-id="<?php echo esc_attr( $retreat->id ); ?>" data-returnable-count="<?php echo esc_attr( $pending_returns ); ?>">
									<?php
									/* translators: %d: number of letters still to be returned by email */
									printf( esc_html__( 'Return pending letters by email (%d)', 'dfx-parish-retreat-letters' ), (int) $pending_returns );
									?>
								</button>
							</p>
						<?php endif; ?>
						<?php if ( $can_manage_retreat && ! $withdrawn_view ) : ?>
							<button type="submit" name="action" value="export_csv" class="button">
								<?php esc_html_e( 'Export CSV', 'dfx-parish-retreat-letters' ); ?>
							</button>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=dfxprl-retreats&action=import_attendants&retreat_id=' . $retreat->id ) ); ?>" class="button">
								<?php esc_html_e( 'Import CSV', 'dfx-parish-retreat-letters' ); ?>
							</a>
						<?php endif; ?>
					</div>
					<?php if ( $total_items > 0 && $can_manage_retreat && ! $withdrawn_view ) : ?>
						<div class="alignright actions">
							<button type="button" class="button button-link-delete dfxprl-withdraw-all-attendants"
								data-retreat-id="<?php echo esc_attr( $retreat->id ); ?>"
								data-attendant-count="<?php echo esc_attr( $tab_counts['active'] ?? $total_items ); ?>"
								style="color: #d63638;">
								<?php esc_html_e( 'Withdraw All Attendants', 'dfx-parish-retreat-letters' ); ?>
							</button>
						</div>
					<?php endif; ?>
					<?php
					$all_attendants_count = (int) ( $tab_counts['active'] ?? 0 ) + (int) ( $tab_counts['withdrawn'] ?? 0 );
					if ( $all_attendants_count > 0 && $can_manage_retreat && DFXPRL_Retreat::has_ended( $retreat ) ) :
						?>
						<div class="alignright actions">
							<button type="button" class="button button-link-delete dfxprl-empty-retreat"
								data-retreat-id="<?php echo esc_attr( $retreat->id ); ?>"
								data-retreat-name="<?php echo esc_attr( $retreat->name ); ?>"
								data-attendant-count="<?php echo esc_attr( $all_attendants_count ); ?>"
								data-returnable-count="<?php echo esc_attr( ( new DFXPRL_LetterReturn() )->get_returnable_count_by_retreat( $retreat->id ) ); ?>"
								style="color: #d63638;">
								<?php esc_html_e( 'Empty Retreat', 'dfx-parish-retreat-letters' ); ?>
							</button>
						</div>
					<?php endif; ?>
					<?php if ( $total_pages > 1 ) : ?>
						<div class="tablenav-pages">
							<?php
							$pagination_args = array(
								'base'    => add_query_arg( 'paged', '%#%' ),
								'format'  => '',
								'current' => $page_num,
								'total'   => $total_pages,
							);
							echo paginate_links( $pagination_args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							?>
						</div>
					<?php endif; ?>
				</div>

				<div class="dfxprl-mobile-sort">
					<label for="dfxprl-sort-select"><?php esc_html_e( 'Sort by:', 'dfx-parish-retreat-letters' ); ?></label>
					<select id="dfxprl-sort-select" onchange="if(this.value) window.location=this.value;">
						<option value=""><?php esc_html_e( 'Select...', 'dfx-parish-retreat-letters' ); ?></option>
						<option value="<?php echo esc_url( $get_sort_url( 'name' ) ); ?>" <?php selected( $orderby, 'name' ); ?>><?php esc_html_e( 'Name', 'dfx-parish-retreat-letters' ); ?> <?php echo $orderby === 'name' ? esc_html( $order === 'ASC' ? '↑' : '↓' ) : ''; ?></option>
						<option value="<?php echo esc_url( $get_sort_url( 'surnames' ) ); ?>" <?php selected( $orderby, 'surnames' ); ?>><?php esc_html_e( 'Surnames', 'dfx-parish-retreat-letters' ); ?> <?php echo $orderby === 'surnames' ? esc_html( $order === 'ASC' ? '↑' : '↓' ) : ''; ?></option>
						<option value="<?php echo esc_url( $get_sort_url( 'date_of_birth' ) ); ?>" <?php selected( $orderby, 'date_of_birth' ); ?>><?php esc_html_e( 'Date of Birth', 'dfx-parish-retreat-letters' ); ?> <?php echo $orderby === 'date_of_birth' ? esc_html( $order === 'ASC' ? '↑' : '↓' ) : ''; ?></option>
						<option value="<?php echo esc_url( $get_sort_url( 'emergency_contact_name' ) ); ?>" <?php selected( $orderby, 'emergency_contact_name' ); ?>><?php esc_html_e( 'Emergency Contact', 'dfx-parish-retreat-letters' ); ?> <?php echo $orderby === 'emergency_contact_name' ? esc_html( $order === 'ASC' ? '↑' : '↓' ) : ''; ?></option>
						<option value="<?php echo esc_url( $get_sort_url( 'invited_by' ) ); ?>" <?php selected( $orderby, 'invited_by' ); ?>><?php esc_html_e( 'Invited By', 'dfx-parish-retreat-letters' ); ?> <?php echo $orderby === 'invited_by' ? esc_html( $order === 'ASC' ? '↑' : '↓' ) : ''; ?></option>
						<option value="<?php echo esc_url( $get_sort_url( 'incompatibilities' ) ); ?>" <?php selected( $orderby, 'incompatibilities' ); ?>><?php esc_html_e( 'Incompatibilities', 'dfx-parish-retreat-letters' ); ?> <?php echo $orderby === 'incompatibilities' ? esc_html( $order === 'ASC' ? '↑' : '↓' ) : ''; ?></option>
						<option value="<?php echo esc_url( $get_messages_sort_url() ); ?>" <?php selected( in_array( $orderby, array( 'message_count', 'non_printed_count' ), true ) ); ?>><?php esc_html_e( 'Messages', 'dfx-parish-retreat-letters' ); ?> <?php echo in_array( $orderby, array( 'message_count', 'non_printed_count' ), true ) ? esc_html( $order === 'ASC' ? '↑' : '↓' ) : ''; ?></option>
						<option value="<?php echo esc_url( $get_sort_url( 'physical_letters' ) ); ?>" <?php selected( $orderby, 'physical_letters' ); ?>><?php esc_html_e( 'Physical Letters', 'dfx-parish-retreat-letters' ); ?> <?php echo $orderby === 'physical_letters' ? esc_html( $order === 'ASC' ? '↑' : '↓' ) : ''; ?></option>
						<option value="<?php echo esc_url( $get_sort_url( 'total_letters' ) ); ?>" <?php selected( $orderby, 'total_letters' ); ?>><?php esc_html_e( 'Total Letters', 'dfx-parish-retreat-letters' ); ?> <?php echo $orderby === 'total_letters' ? esc_html( $order === 'ASC' ? '↑' : '↓' ) : ''; ?></option>
						<?php foreach ( $list_fields as $field ) : ?>
							<?php if ( $field->sortable ) : ?>
								<?php $sort_key = 'cf_' . $field->slug; ?>
								<option value="<?php echo esc_url( $get_sort_url( $sort_key ) ); ?>" <?php selected( $orderby, $sort_key ); ?>><?php echo esc_html( $field->name ); ?> <?php echo $orderby === $sort_key ? esc_html( $order === 'ASC' ? '↑' : '↓' ) : ''; ?></option>
							<?php endif; ?>
						<?php endforeach; ?>
					</select>
				</div>

				<?php if ( $can_manage_retreat && ! $withdrawn_view ) : ?>
					<p class="description dfxprl-column-order-help">
						<?php esc_html_e( 'Drag the column headers by their handle to reorder the columns. The order is saved for everyone who uses this retreat.', 'dfx-parish-retreat-letters' ); ?>
						<button type="button" class="button-link dfxprl-reset-column-order" data-retreat-id="<?php echo esc_attr( $retreat->id ); ?>"<?php echo empty( $saved_column_order ) ? ' style="display: none;"' : ''; ?>>
							<?php esc_html_e( 'Restore default order', 'dfx-parish-retreat-letters' ); ?>
						</button>
					</p>
				<?php endif; ?>

				<div class="dfxprl-table-scroll">
				<table class="wp-list-table widefat striped dfxprl-attendants-table"<?php echo ( $can_manage_retreat && ! $withdrawn_view ) ? ' data-retreat-id="' . esc_attr( $retreat->id ) . '"' : ''; ?>>
					<thead>
						<?php $column_headers = array(); ?>
						<tr>
							<?php ob_start(); ?>
							<th scope="col" class="manage-column sortable <?php echo $name_sorted ? 'sorted ' . esc_attr( strtolower( $order ) ) : 'sortable desc'; ?>">
								<a href="<?php echo esc_url( $get_sort_url( $name_sort_next[0], $name_sort_next[1] ) ); ?>">
									<span><?php esc_html_e( 'Name and Surnames', 'dfx-parish-retreat-letters' ); ?></span>
									<?php if ( $name_sorted ) : ?>
										<small class="dfxprl-sort-detail"><?php echo 'surnames' === $orderby ? esc_html__( '(by surnames)', 'dfx-parish-retreat-letters' ) : esc_html__( '(by name)', 'dfx-parish-retreat-letters' ); ?><?php echo esc_html( $get_sort_indicator( $orderby ) ); ?></small>
									<?php endif; ?>
								</a>
							</th>
							<?php $column_headers[ 'name' ] = ob_get_clean(); ?>
							<?php ob_start(); ?>
							<th scope="col" class="manage-column sortable <?php echo $orderby === 'date_of_birth' ? 'sorted' : 'sortable'; ?> <?php echo $orderby === 'date_of_birth' ? esc_attr( strtolower( $order ) ) : 'desc'; ?>">
								<a href="<?php echo esc_url( $get_sort_url( 'date_of_birth' ) ); ?>">
									<span><?php esc_html_e( 'Date of Birth', 'dfx-parish-retreat-letters' ); ?></span>
									<span class="sorting-indicator"><?php echo esc_html( $get_sort_indicator( 'date_of_birth' ) ); ?></span>
								</a>
							</th>
							<?php $column_headers[ 'date_of_birth' ] = ob_get_clean(); ?>
							<?php ob_start(); ?>
							<th scope="col" class="manage-column sortable <?php echo $orderby === 'emergency_contact_name' ? 'sorted' : 'sortable'; ?> <?php echo $orderby === 'emergency_contact_name' ? esc_attr( strtolower( $order ) ) : 'desc'; ?>">
								<a href="<?php echo esc_url( $get_sort_url( 'emergency_contact_name' ) ); ?>">
									<span><?php esc_html_e( 'Emergency Contact', 'dfx-parish-retreat-letters' ); ?></span>
									<span class="sorting-indicator"><?php echo esc_html( $get_sort_indicator( 'emergency_contact_name' ) ); ?></span>
								</a>
							</th>
							<?php $column_headers[ 'emergency_contact' ] = ob_get_clean(); ?>
							<?php ob_start(); ?>
							<th scope="col" class="manage-column sortable <?php echo $orderby === 'invited_by' ? 'sorted' : 'sortable'; ?> <?php echo $orderby === 'invited_by' ? esc_attr( strtolower( $order ) ) : 'desc'; ?>">
								<a href="<?php echo esc_url( $get_sort_url( 'invited_by' ) ); ?>">
									<span><?php esc_html_e( 'Invited By', 'dfx-parish-retreat-letters' ); ?></span>
									<span class="sorting-indicator"><?php echo esc_html( $get_sort_indicator( 'invited_by' ) ); ?></span>
								</a>
							</th>
							<?php $column_headers[ 'invited_by' ] = ob_get_clean(); ?>
							<?php ob_start(); ?>
							<th scope="col" class="manage-column sortable <?php echo $orderby === 'incompatibilities' ? 'sorted' : 'sortable'; ?> <?php echo $orderby === 'incompatibilities' ? esc_attr( strtolower( $order ) ) : 'desc'; ?>">
								<a href="<?php echo esc_url( $get_sort_url( 'incompatibilities' ) ); ?>">
									<span><?php esc_html_e( 'Incompatibilities', 'dfx-parish-retreat-letters' ); ?></span>
									<span class="sorting-indicator"><?php echo esc_html( $get_sort_indicator( 'incompatibilities' ) ); ?></span>
								</a>
							</th>
							<?php $column_headers[ 'incompatibilities' ] = ob_get_clean(); ?>
							<?php if ( ! empty( $retreat->notes_enabled ) ) : ?>
							<?php ob_start(); ?>
							<th scope="col" class="manage-column sortable <?php echo $orderby === 'notes' ? 'sorted' : 'sortable'; ?> <?php echo $orderby === 'notes' ? esc_attr( strtolower( $order ) ) : 'desc'; ?>">
								<a href="<?php echo esc_url( $get_sort_url( 'notes' ) ); ?>">
									<span><?php esc_html_e( 'Notes', 'dfx-parish-retreat-letters' ); ?></span>
									<span class="sorting-indicator"><?php echo esc_html( $get_sort_indicator( 'notes' ) ); ?></span>
								</a>
							</th>
							<?php $column_headers[ 'notes' ] = ob_get_clean(); ?>
							<?php endif; ?>
							<?php if ( ! empty( $retreat->internal_notes_enabled ) ) : ?>
							<?php ob_start(); ?>
							<th scope="col" class="manage-column sortable <?php echo $orderby === 'internal_notes' ? 'sorted' : 'sortable'; ?> <?php echo $orderby === 'internal_notes' ? esc_attr( strtolower( $order ) ) : 'desc'; ?>">
								<a href="<?php echo esc_url( $get_sort_url( 'internal_notes' ) ); ?>">
									<span><?php esc_html_e( 'Internal Notes', 'dfx-parish-retreat-letters' ); ?></span>
									<span class="sorting-indicator"><?php echo esc_html( $get_sort_indicator( 'internal_notes' ) ); ?></span>
								</a>
							</th>
							<?php $column_headers[ 'internal_notes' ] = ob_get_clean(); ?>
							<?php endif; ?>
							<?php ob_start(); ?>
							<th scope="col" class="manage-column sortable <?php echo ( $orderby === 'message_count' || $orderby === 'non_printed_count' ) ? 'sorted' : 'sortable'; ?> <?php echo ( $orderby === 'message_count' || $orderby === 'non_printed_count' ) ? esc_attr( strtolower( $order ) ) : 'desc'; ?>">
								<a href="<?php echo esc_url( $get_messages_sort_url() ); ?>">
									<?php
									// Display label based on current sort
									if ( $orderby === 'non_printed_count' ) {
										esc_html_e( 'Messages (non-printed)', 'dfx-parish-retreat-letters' );
									} else {
										esc_html_e( 'Messages (total)', 'dfx-parish-retreat-letters' );
									}
									?>
									<span class="sorting-indicator"><?php
										// Only show indicator when actually sorting by message-related fields
										if ( $orderby === 'message_count' || $orderby === 'non_printed_count' ) {
											echo esc_html( $get_sort_indicator( $orderby ) );
										}
									?></span>
								</a>
							</th>
							<?php $column_headers[ 'messages' ] = ob_get_clean(); ?>
							<?php ob_start(); ?>
							<th scope="col" class="manage-column sortable <?php echo $orderby === 'physical_letters' ? 'sorted' : 'sortable'; ?> <?php echo $orderby === 'physical_letters' ? esc_attr( strtolower( $order ) ) : 'desc'; ?>">
								<a href="<?php echo esc_url( $get_sort_url( 'physical_letters' ) ); ?>">
									<span><?php esc_html_e( 'Physical Letters', 'dfx-parish-retreat-letters' ); ?></span>
									<span class="sorting-indicator"><?php echo esc_html( $get_sort_indicator( 'physical_letters' ) ); ?></span>
								</a>
							</th>
							<?php $column_headers[ 'physical_letters' ] = ob_get_clean(); ?>
							<?php ob_start(); ?>
							<th scope="col" class="manage-column sortable <?php echo $orderby === 'total_letters' ? 'sorted' : 'sortable'; ?> <?php echo $orderby === 'total_letters' ? esc_attr( strtolower( $order ) ) : 'desc'; ?>">
								<a href="<?php echo esc_url( $get_sort_url( 'total_letters' ) ); ?>">
									<span><?php esc_html_e( 'Total Letters', 'dfx-parish-retreat-letters' ); ?></span>
									<span class="sorting-indicator"><?php echo esc_html( $get_sort_indicator( 'total_letters' ) ); ?></span>
								</a>
							</th>
							<?php $column_headers[ 'total_letters' ] = ob_get_clean(); ?>
							<?php $column_headers[ 'contact_log' ] = '<th scope="col" class="manage-column">' . esc_html__( 'Contact Log', 'dfx-parish-retreat-letters' ) . '</th>'; ?>
							<?php $column_headers[ 'withdrawal' ] = '<th scope="col" class="manage-column">' . esc_html__( 'Status', 'dfx-parish-retreat-letters' ) . '</th>'; ?>
							<?php foreach ( $list_fields as $field ) : ?>
								<?php if ( $field->sortable ) : ?>
									<?php $sort_key = 'cf_' . $field->slug; ?>
									<?php ob_start(); ?>
									<th scope="col" class="manage-column sortable <?php echo $orderby === $sort_key ? 'sorted' : 'sortable'; ?> <?php echo $orderby === $sort_key ? esc_attr( strtolower( $order ) ) : 'desc'; ?>">
										<a href="<?php echo esc_url( $get_sort_url( $sort_key ) ); ?>">
											<span><?php echo esc_html( $field->name ); ?></span>
											<span class="sorting-indicator"><?php echo esc_html( $get_sort_indicator( $sort_key ) ); ?></span>
										</a>
									</th>
									<?php $column_headers[ 'cf_' . $field->slug ] = ob_get_clean(); ?>
								<?php else : ?>
									<?php ob_start(); ?>
									<th scope="col" class="manage-column"><?php echo esc_html( $field->name ); ?></th>
									<?php $column_headers[ 'cf_' . $field->slug ] = ob_get_clean(); ?>
								<?php endif; ?>
							<?php endforeach; ?>
							<?php
							foreach ( $column_order as $column_key ) {
								echo $this->tag_list_column( $column_headers[ $column_key ], $column_key, $can_manage_retreat && ! $withdrawn_view ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when captured
							}
							?>
							<th scope="col" class="manage-column dfxprl-column-actions"><?php esc_html_e( 'Actions', 'dfx-parish-retreat-letters' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php if ( ! empty( $attendants ) ) : ?>
							<?php foreach ( $attendants as $attendant ) : ?>
								<?php
								// Get message counts - check if they're already in the attendant object from JOIN
								if ( isset( $attendant->message_count ) ) {
									$message_count = $attendant->message_count;
									$non_printed_count = $attendant->non_printed_count;
								} else {
									// Fallback to separate queries if not using message count sorting
									$message_count = $this->message_model->get_count_by_attendant( $attendant->id );
									$non_printed_count = $this->message_model->get_non_printed_count_by_attendant( $attendant->id );
								}
								?>
								<tr>
									<?php
									foreach ( $column_order as $column_key ) {
										echo $this->render_attendant_list_cell( $column_key, $retreat, $attendant, $message_count, $non_printed_count, $custom_values[ (int) $attendant->id ] ?? array(), $list_fields_by_key, $log_summaries[ (int) $attendant->id ] ?? null ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped while building the cell
									}
									?>
									<td data-colname="<?php esc_attr_e( 'Actions', 'dfx-parish-retreat-letters' ); ?>">
										<?php if ( DFXPRL_Attendant::is_withdrawn( $attendant ) ) : ?>
											<?php // Withdrawn attendants keep access to their messages (to print them) and can only be brought back or deleted for good ?>
											<?php if ( $this->permissions->current_user_can_manage_messages( $retreat->id ) ) : ?>
												<a href="<?php echo esc_url( admin_url( 'admin.php?page=dfxprl-messages&attendant_id=' . $attendant->id ) ); ?>" class="button button-small">
													<?php esc_html_e( 'Messages', 'dfx-parish-retreat-letters' ); ?>
												</a>
											<?php endif; ?>
											<?php if ( $can_manage_retreat ) : ?>
												<button type="button" class="button button-small button-primary dfxprl-reactivate-attendant" data-attendant-id="<?php echo esc_attr( $attendant->id ); ?>">
													<?php esc_html_e( 'Reactivate', 'dfx-parish-retreat-letters' ); ?>
												</button>
												<button type="button" class="button button-small button-link-delete dfxprl-delete-attendant" data-attendant-id="<?php echo esc_attr( $attendant->id ); ?>" data-returnable-count="<?php echo esc_attr( $returnable_counts[ (int) $attendant->id ] ?? 0 ); ?>">
													<?php esc_html_e( 'Delete Permanently', 'dfx-parish-retreat-letters' ); ?>
												</button>
											<?php endif; ?>
										<?php else : ?>
										<?php
										// The everyday actions carry an icon next to their words, so they are told apart at a glance
										$edit_url     = admin_url( 'admin.php?page=dfxprl-retreats&action=edit_attendant&retreat_id=' . $retreat->id . '&attendant_id=' . $attendant->id );
										$can_messages = $this->permissions->current_user_can_manage_messages( $retreat->id );
										$can_view     = $this->permissions->current_user_can_view_retreat( $retreat->id );
										?>
										<span class="dfxprl-icon-actions">
											<?php if ( $can_messages ) : ?>
												<?php echo $this->icon_action_button( 'a', 'edit', __( 'Edit', 'dfx-parish-retreat-letters' ), 'href="' . esc_url( $edit_url ) . '"' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the helper ?>
												<?php echo $this->icon_action_button( 'a', 'email-alt', __( 'Messages', 'dfx-parish-retreat-letters' ), 'href="' . esc_url( admin_url( 'admin.php?page=dfxprl-messages&attendant_id=' . $attendant->id ) ) . '"' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the helper ?>
											<?php elseif ( $can_view ) : ?>
												<?php echo $this->icon_action_button( 'a', 'visibility', __( 'View', 'dfx-parish-retreat-letters' ), 'href="' . esc_url( $edit_url ) . '"' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the helper ?>
											<?php endif; ?>
											<?php // Read-only users can also get the letters URL and the invitation, to share them ?>
											<?php if ( $can_view && ! empty( $retreat->message_request_template ) ) : ?>
												<?php echo $this->icon_action_button( 'button', 'format-chat', __( 'Invitation Message', 'dfx-parish-retreat-letters' ), 'type="button" data-attendant-id="' . esc_attr( $attendant->id ) . '" data-retreat-id="' . esc_attr( $retreat->id ) . '"', 'dfxprl-show-invitation-message' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the helper ?>
											<?php endif; ?>
											<?php if ( $can_manage_retreat ) : ?>
												<?php echo $this->icon_action_button( 'button', 'exit', __( 'Withdraw', 'dfx-parish-retreat-letters' ), 'type="button" data-attendant-id="' . esc_attr( $attendant->id ) . '" data-attendant-name="' . esc_attr( trim( $attendant->name . ' ' . $attendant->surnames ) ) . '"', 'button-link-delete dfxprl-withdraw-attendant' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the helper ?>
											<?php endif; ?>
										</span>

										<?php if ( $can_view ) : ?>
											<?php if ( empty( $attendant->message_url_token ) ) : ?>
												<button type="button" class="button button-small dfxprl-generate-url" data-attendant-id="<?php echo esc_attr( $attendant->id ); ?>">
													<?php esc_html_e( 'Generate Message URL', 'dfx-parish-retreat-letters' ); ?>
												</button>
											<?php else : ?>
												<button type="button" class="button button-small button-primary dfxprl-copy-url" data-url="<?php echo esc_url( home_url( '/messages/' . $attendant->message_url_token ) ); ?>" data-attendant-name="<?php echo esc_attr( $attendant->name ?? '' ); ?>" data-attendant-surnames="<?php echo esc_attr( $attendant->surnames ?? '' ); ?>">
													<?php esc_html_e( 'Copy Message URL', 'dfx-parish-retreat-letters' ); ?>
												</button>
											<?php endif; ?>
										<?php endif; ?>
										<?php endif; ?>
									</td>
								</tr>
							<?php endforeach; ?>
						<?php else : ?>
							<tr>
								<td colspan="<?php echo esc_attr( count( $column_order ) + 1 ); ?>">
									<?php if ( $search || ! empty( array_filter( $filters ) ) ) : ?>
										<?php esc_html_e( 'No attendants found matching your criteria.', 'dfx-parish-retreat-letters' ); ?>
									<?php elseif ( $withdrawn_view ) : ?>
										<?php esc_html_e( 'No attendants have been withdrawn from this retreat.', 'dfx-parish-retreat-letters' ); ?>
									<?php else : ?>
										<?php esc_html_e( 'No attendants found for this retreat.', 'dfx-parish-retreat-letters' ); ?>
										<?php if ( $this->permissions->current_user_can_manage_retreat( $retreat->id ) ) : ?>
											<a href="<?php echo esc_url( admin_url( 'admin.php?page=dfxprl-retreats&action=add_attendant&retreat_id=' . $retreat->id ) ); ?>">
												<?php esc_html_e( 'Add the first attendant', 'dfx-parish-retreat-letters' ); ?>
											</a>
										<?php endif; ?>
									<?php endif; ?>
								</td>
							</tr>
						<?php endif; ?>
					</tbody>
				</table>
				</div>

				<?php if ( $total_pages > 1 ) : ?>
					<div class="notice notice-info inline" style="margin: 15px 0; padding: 10px;">
						<p>
							<strong><?php esc_html_e( 'Note:', 'dfx-parish-retreat-letters' ); ?></strong>
							<?php
							printf(
								/* translators: %1$d: current page, %2$d: total pages, %3$d: items per page */
								esc_html__( 'Showing page %1$d of %2$d. There are more attendants available. Use the pagination controls above to view all %3$d attendants per page.', 'dfx-parish-retreat-letters' ),
								esc_html( $page_num ),
								esc_html( $total_pages ),
								100
							);
							?>
						</p>
					</div>
				<?php endif; ?>
			</form>

			<?php $this->render_plugin_footer(); ?>
		</div>
		<?php
	}

	/**
	 * Whether the current request is a failed attendant add/edit submission.
	 *
	 * A successful submission redirects and exits in admin_init, so if we reach
	 * the add/edit page body on a POST with a valid nonce the submission failed
	 * validation and we are re-rendering the form in the same request. The
	 * values the user already typed are still in $_POST.
	 *
	 * @since 26.11.06.2
	 * @return bool
	 */
	private function is_failed_attendant_submission() {
		if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
			return false;
		}
		return (bool) wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ?? '' ) ), 'dfxprl_attendants_add_edit' );
	}

	/**
	 * Resolve the value to show for a core attendant field.
	 *
	 * On a failed submission the form is re-rendered in the same request, so we
	 * repopulate each field from what the user just submitted instead of wiping
	 * everything (or falling back to the stored value when editing). A field
	 * that was not submitted at all (e.g. a disabled read-only field for message
	 * managers) falls back to the stored attendant value.
	 *
	 * @since 26.11.06.2
	 * @param object|null $attendant Stored attendant, or null when adding.
	 * @param string      $key       Field name.
	 * @param string      $default   Value to use when nothing is available.
	 * @return string
	 */
	private function attendant_form_value( $attendant, $key, $default = '' ) {
		if ( $this->is_failed_attendant_submission() && isset( $_POST[ $key ] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce verified in is_failed_attendant_submission(); sanitized here
			return sanitize_textarea_field( wp_unslash( $_POST[ $key ] ) );
		}
		return $attendant->$key ?? $default;
	}

	/**
	 * Render the attendant add/edit page.
	 *
	 * @since 1.0.0
	 * @param object      $retreat   Retreat object.
	 * @param object|null $attendant Attendant object for editing, null for adding.
	 */
	private function render_attendant_add_edit_page( $retreat, $attendant = null ) {
		$is_edit = ! is_null( $attendant );
		// Read-only users can look at the attendant's data and contact log, never change them or reach the letters
		$read_only = $this->permissions->current_user_is_read_only( $retreat->id );
		if ( $read_only ) {
			$title = __( 'Attendant', 'dfx-parish-retreat-letters' );
		} else {
			$title = $is_edit ? __( 'Edit Attendant', 'dfx-parish-retreat-letters' ) : __( 'Add New Attendant', 'dfx-parish-retreat-letters' );
		}

		// Message managers can open the page but only change letters, custom fields they may edit and the contact log
		$can_edit_core = $this->permissions->current_user_can_manage_retreat( $retreat->id );
		$custom_fields = $this->custom_field_model->get_viewable_by_retreat( $retreat->id );
		// On a failed submission, repopulate the custom fields from what was just submitted (keyed by field id);
		// otherwise use the stored values when editing, or nothing when adding.
		if ( $this->is_failed_attendant_submission() ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce verified in is_failed_attendant_submission(); sanitized per field below
			$submitted_custom = isset( $_POST['custom_field'] ) && is_array( $_POST['custom_field'] ) ? wp_unslash( $_POST['custom_field'] ) : array();
			$custom_values = array();
			foreach ( $custom_fields as $field ) {
				if ( isset( $submitted_custom[ $field->slug ] ) && is_string( $submitted_custom[ $field->slug ] ) ) {
					$custom_values[ $field->id ] = sanitize_textarea_field( $submitted_custom[ $field->slug ] );
				}
			}
		} else {
			$custom_values = $is_edit ? $this->custom_field_model->get_values( $attendant->id ) : array();
		}
		?>
		<div class="wrap">
			<h1><?php echo esc_html( $title ); ?></h1>
			<hr class="wp-header-end">

			<!-- Breadcrumb -->
			<p class="description">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=dfxprl-retreats' ) ); ?>"><?php esc_html_e( 'Retreats', 'dfx-parish-retreat-letters' ); ?></a>
				&gt; <a href="<?php echo esc_url( admin_url( 'admin.php?page=dfxprl-retreats&action=attendants&retreat_id=' . $retreat->id ) ); ?>"><?php echo esc_html( $retreat->name ); ?></a>
				&gt; <?php esc_html_e( 'Attendants', 'dfx-parish-retreat-letters' ); ?>
				&gt; <?php echo esc_html( $read_only ? trim( $attendant->name . ' ' . $attendant->surnames ) : ( $is_edit ? __( 'Edit', 'dfx-parish-retreat-letters' ) : __( 'Add New', 'dfx-parish-retreat-letters' ) ) ); ?>
			</p>

			<?php $this->display_admin_notices(); ?>

			<?php if ( $read_only ) : ?>
				<div class="notice notice-info inline">
					<p><?php esc_html_e( 'You have read-only access to this retreat: you can see the attendant\'s data and contact log and get their letters URL, but not change anything.', 'dfx-parish-retreat-letters' ); ?></p>
				</div>
			<?php elseif ( ! $can_edit_core ) : ?>
				<div class="notice notice-info inline">
					<p><?php esc_html_e( 'As a message manager you can update the physical letters received, the custom fields you are allowed to edit and the contact log. The rest of the data is read-only.', 'dfx-parish-retreat-letters' ); ?></p>
				</div>
			<?php endif; ?>

			<form method="post" action="">
				<?php wp_nonce_field( 'dfxprl_attendants_add_edit' ); ?>
				<table class="form-table">
					<tbody>
						<tr>
							<th scope="row">
								<label for="name"><?php esc_html_e( 'Name', 'dfx-parish-retreat-letters' ); ?> <span class="description">(<?php esc_html_e( 'required', 'dfx-parish-retreat-letters' ); ?>)</span></label>
							</th>
							<td>
								<input type="text" id="name" name="name"<?php disabled( ! $can_edit_core ); ?> value="<?php echo esc_attr( $this->attendant_form_value( $attendant, 'name' ) ); ?>" class="regular-text" required>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="surnames"><?php esc_html_e( 'Surnames', 'dfx-parish-retreat-letters' ); ?> <span class="description">(<?php esc_html_e( 'required', 'dfx-parish-retreat-letters' ); ?>)</span></label>
							</th>
							<td>
								<input type="text" id="surnames" name="surnames"<?php disabled( ! $can_edit_core ); ?> value="<?php echo esc_attr( $this->attendant_form_value( $attendant, 'surnames' ) ); ?>" class="regular-text" required>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="date_of_birth"><?php esc_html_e( 'Date of Birth', 'dfx-parish-retreat-letters' ); ?> <span class="description">(<?php esc_html_e( 'required', 'dfx-parish-retreat-letters' ); ?>)</span></label>
							</th>
							<td>
								<input type="date" id="date_of_birth" name="date_of_birth"<?php disabled( ! $can_edit_core ); ?> value="<?php echo esc_attr( $this->attendant_form_value( $attendant, 'date_of_birth' ) ); ?>" required>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="emergency_contact_name"><?php esc_html_e( 'Emergency Contact Name', 'dfx-parish-retreat-letters' ); ?> <span class="description">(<?php esc_html_e( 'required', 'dfx-parish-retreat-letters' ); ?>)</span></label>
							</th>
							<td>
								<input type="text" id="emergency_contact_name" name="emergency_contact_name"<?php disabled( ! $can_edit_core ); ?> value="<?php echo esc_attr( $this->attendant_form_value( $attendant, 'emergency_contact_name' ) ); ?>" class="regular-text" required>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="emergency_contact_surname"><?php esc_html_e( 'Emergency Contact Surname', 'dfx-parish-retreat-letters' ); ?> <span class="description">(<?php esc_html_e( 'optional', 'dfx-parish-retreat-letters' ); ?>)</span></label>
							</th>
							<td>
								<input type="text" id="emergency_contact_surname" name="emergency_contact_surname"<?php disabled( ! $can_edit_core ); ?> value="<?php echo esc_attr( $this->attendant_form_value( $attendant, 'emergency_contact_surname' ) ); ?>" class="regular-text">
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="emergency_contact_phone"><?php esc_html_e( 'Emergency Contact Phone', 'dfx-parish-retreat-letters' ); ?> <span class="description">(<?php esc_html_e( 'required', 'dfx-parish-retreat-letters' ); ?>)</span></label>
							</th>
							<td>
								<input type="tel" id="emergency_contact_phone" name="emergency_contact_phone"<?php disabled( ! $can_edit_core ); ?> value="<?php echo esc_attr( $this->attendant_form_value( $attendant, 'emergency_contact_phone' ) ); ?>" class="regular-text" required>
								<p class="description"><?php esc_html_e( 'Enter phone number with area code.', 'dfx-parish-retreat-letters' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="emergency_contact_email"><?php esc_html_e( 'Emergency Contact Email', 'dfx-parish-retreat-letters' ); ?> <span class="description">(<?php esc_html_e( 'optional', 'dfx-parish-retreat-letters' ); ?>)</span></label>
							</th>
							<td>
								<input type="email" id="emergency_contact_email" name="emergency_contact_email"<?php disabled( ! $can_edit_core ); ?> value="<?php echo esc_attr( $this->attendant_form_value( $attendant, 'emergency_contact_email' ) ); ?>" class="regular-text">
								<p class="description"><?php esc_html_e( 'Enter email address for emergency contact.', 'dfx-parish-retreat-letters' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="emergency_contact_relationship"><?php esc_html_e( 'Emergency Contact Relationship', 'dfx-parish-retreat-letters' ); ?> <span class="description">(<?php esc_html_e( 'optional', 'dfx-parish-retreat-letters' ); ?>)</span></label>
							</th>
							<td>
								<input type="text" id="emergency_contact_relationship" name="emergency_contact_relationship"<?php disabled( ! $can_edit_core ); ?> value="<?php echo esc_attr( $this->attendant_form_value( $attendant, 'emergency_contact_relationship' ) ); ?>" class="regular-text">
								<p class="description"><?php esc_html_e( 'Relationship to the emergency contact (e.g., husband, friend, daughter).', 'dfx-parish-retreat-letters' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="invited_by"><?php esc_html_e( 'Invited By', 'dfx-parish-retreat-letters' ); ?> <span class="description">(<?php esc_html_e( 'optional', 'dfx-parish-retreat-letters' ); ?>)</span></label>
							</th>
							<td>
								<input type="text" id="invited_by" name="invited_by"<?php disabled( ! $can_edit_core ); ?> value="<?php echo esc_attr( $this->attendant_form_value( $attendant, 'invited_by' ) ); ?>" class="regular-text">
								<p class="description"><?php esc_html_e( 'Name of the person who invited this attendant.', 'dfx-parish-retreat-letters' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="incompatibilities"><?php esc_html_e( 'Incompatibilities', 'dfx-parish-retreat-letters' ); ?> <span class="description">(<?php esc_html_e( 'optional', 'dfx-parish-retreat-letters' ); ?>)</span></label>
							</th>
							<td>
								<textarea id="incompatibilities" name="incompatibilities"<?php disabled( ! $can_edit_core ); ?> rows="3" class="large-text"><?php echo esc_textarea( $this->attendant_form_value( $attendant, 'incompatibilities' ) ); ?></textarea>
								<p class="description"><?php esc_html_e( 'Names of other attendants they should not be placed with.', 'dfx-parish-retreat-letters' ); ?></p>
							</td>
						</tr>
						<?php if ( ! empty( $retreat->notes_enabled ) ) : ?>
						<tr>
							<th scope="row">
								<label for="notes"><?php esc_html_e( 'Notes', 'dfx-parish-retreat-letters' ); ?> <span class="description">(<?php esc_html_e( 'optional', 'dfx-parish-retreat-letters' ); ?>)</span></label>
							</th>
							<td>
								<textarea id="notes" name="notes"<?php disabled( ! $can_edit_core ); ?> rows="4" class="large-text"><?php echo esc_textarea( $this->attendant_form_value( $attendant, 'notes' ) ); ?></textarea>
								<p class="description"><?php esc_html_e( 'Optional notes for this attendant.', 'dfx-parish-retreat-letters' ); ?></p>
							</td>
						</tr>
						<?php endif; ?>
						<?php if ( ! empty( $retreat->internal_notes_enabled ) ) : ?>
						<tr>
							<th scope="row">
								<label for="internal_notes"><?php esc_html_e( 'Internal Notes', 'dfx-parish-retreat-letters' ); ?> <span class="description">(<?php esc_html_e( 'optional', 'dfx-parish-retreat-letters' ); ?>)</span></label>
							</th>
							<td>
								<textarea id="internal_notes" name="internal_notes"<?php disabled( ! $can_edit_core ); ?> rows="4" class="large-text"><?php echo esc_textarea( $this->attendant_form_value( $attendant, 'internal_notes' ) ); ?></textarea>
								<p class="description"><?php esc_html_e( 'Optional internal notes for this attendant. This field will NOT be imported or exported via CSV.', 'dfx-parish-retreat-letters' ); ?></p>
							</td>
						</tr>
						<?php endif; ?>
						<tr>
							<th scope="row">
								<label for="physical_letters"><?php esc_html_e( 'Physical Letters Received', 'dfx-parish-retreat-letters' ); ?></label>
							</th>
							<td>
								<input type="number" id="physical_letters" name="physical_letters"<?php disabled( $read_only ); ?> min="0" step="1" value="<?php echo esc_attr( (int) $this->attendant_form_value( $attendant, 'physical_letters', '0' ) ); ?>" class="small-text">
								<p class="description"><?php esc_html_e( 'Number of paper letters received for this attendant outside the application. They are added to the messages received to compute the total letters.', 'dfx-parish-retreat-letters' ); ?></p>
							</td>
						</tr>
						<?php foreach ( $custom_fields as $field ) : ?>
							<?php $this->render_custom_field_row( $field, $custom_values[ $field->id ] ?? '', $this->custom_field_model->current_user_can_edit( $field, $retreat->id ) ); ?>
						<?php endforeach; ?>
					</tbody>
				</table>

				<?php if ( $is_edit ) : ?>
					<?php
					// Get message count for this attendant
					$message_count = $this->message_model->get_count_by_attendant( $attendant->id );
					?>
					<hr>
					<h2><?php esc_html_e( 'Confidential Messages', 'dfx-parish-retreat-letters' ); ?></h2>
					<table class="form-table">
						<tbody>
							<tr>
								<th scope="row"><?php esc_html_e( 'Messages', 'dfx-parish-retreat-letters' ); ?></th>
								<td>
									<?php if ( $message_count > 0 && $read_only ) : ?>
										<p>
											<?php
											printf(
												/* translators: %d: Number of messages */
												esc_html( _n( '%d message', '%d messages', $message_count, 'dfx-parish-retreat-letters' ) ),
												esc_html( $message_count )
											);
											?>
										</p>
									<?php elseif ( $message_count > 0 ) : ?>
										<p>
											<a href="<?php echo esc_url( admin_url( 'admin.php?page=dfxprl-messages&attendant_id=' . $attendant->id ) ); ?>" class="button">
												<?php
												printf(
													/* translators: %d: Number of messages */
													esc_html( _n( 'View %d message', 'View %d messages', $message_count, 'dfx-parish-retreat-letters' ) ),
													esc_html( $message_count )
												);
												?>
											</a>
										</p>
									<?php else : ?>
										<p class="description"><?php esc_html_e( 'No messages received yet.', 'dfx-parish-retreat-letters' ); ?></p>
									<?php endif; ?>
								</td>
							</tr>
							<tr>
								<th scope="row"><?php esc_html_e( 'Message URL', 'dfx-parish-retreat-letters' ); ?></th>
								<td>
									<?php if ( empty( $attendant->message_url_token ) ) : ?>
										<p>
											<button type="button" class="button dfxprl-generate-url" data-attendant-id="<?php echo esc_attr( $attendant->id ); ?>">
												<?php esc_html_e( 'Generate Message URL', 'dfx-parish-retreat-letters' ); ?>
											</button>
										</p>
										<p class="description"><?php esc_html_e( 'Generate a secure URL that can be shared with this attendant to receive confidential messages.', 'dfx-parish-retreat-letters' ); ?></p>
									<?php else : ?>
										<p>
											<button type="button" class="button button-primary dfxprl-copy-url" data-url="<?php echo esc_url( home_url( '/messages/' . $attendant->message_url_token ) ); ?>" data-attendant-name="<?php echo esc_attr( $attendant->name ?? '' ); ?>" data-attendant-surnames="<?php echo esc_attr( $attendant->surnames ?? '' ); ?>">
												<?php esc_html_e( 'Copy Message URL', 'dfx-parish-retreat-letters' ); ?>
											</button>
										</p>
										<p class="description"><?php esc_html_e( 'Share this secure URL with the attendant to receive confidential messages.', 'dfx-parish-retreat-letters' ); ?></p>
									<?php endif; ?>
								</td>
							</tr>
						</tbody>
					</table>
				<?php endif; ?>

				<p class="submit dfxprl-sticky-submit">
					<?php if ( $read_only ) : ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=dfxprl-retreats&action=attendants&retreat_id=' . $retreat->id ) ); ?>" class="button">
							<?php esc_html_e( 'Back to Attendants', 'dfx-parish-retreat-letters' ); ?>
						</a>
					<?php else : ?>
						<input type="submit" name="submit" id="submit" class="button button-primary" value="<?php echo esc_attr( $is_edit ? __( 'Update Attendant', 'dfx-parish-retreat-letters' ) : __( 'Add Attendant', 'dfx-parish-retreat-letters' ) ); ?>">
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=dfxprl-retreats&action=attendants&retreat_id=' . $retreat->id ) ); ?>" class="button">
							<?php esc_html_e( 'Cancel', 'dfx-parish-retreat-letters' ); ?>
						</a>
					<?php endif; ?>
				</p>
			</form>

			<?php if ( $is_edit ) : ?>
				<?php $this->render_attendant_log_section( $retreat, $attendant ); ?>
			<?php endif; ?>

			<?php $this->render_plugin_footer(); ?>
		</div>
		<?php
	}

	/**
	 * Merge a saved column order with the columns currently available.
	 *
	 * Saved columns that no longer exist are dropped. Columns the saved order does not
	 * mention (new ones, such as a recently added custom field) are placed right after
	 * the column that precedes them in the default order.
	 *
	 * @since 1.12.0
	 * @param array $saved_order       Saved column keys.
	 * @param array $available_columns Available column keys, in default order.
	 * @return array
	 */
	private function merge_list_column_order( $saved_order, $available_columns ) {
		$order = array_values( array_unique( array_intersect( $saved_order, $available_columns ) ) );

		foreach ( $available_columns as $index => $key ) {
			if ( in_array( $key, $order, true ) ) {
				continue;
			}
			$position = 0;
			for ( $previous = $index - 1; $previous >= 0; $previous-- ) {
				$found = array_search( $available_columns[ $previous ], $order, true );
				if ( false !== $found ) {
					$position = $found + 1;
					break;
				}
			}
			array_splice( $order, $position, 0, array( $key ) );
		}

		return $order;
	}

	/**
	 * Tag a captured list header or cell with its column key.
	 *
	 * Adds a data-column attribute to the opening <th>/<td> tag and, for draggable
	 * headers, a drag handle used to reorder the columns.
	 *
	 * @since 1.12.0
	 * @param string $html      Captured header or cell HTML.
	 * @param string $key       Column key.
	 * @param bool   $draggable Whether to add the drag handle (headers only).
	 * @return string
	 */
	private function tag_list_column( $html, $key, $draggable = false ) {
		$handle = '';
		if ( $draggable ) {
			$handle = '<span class="dfxprl-column-handle dashicons dashicons-move" title="' . esc_attr__( 'Drag to reorder', 'dfx-parish-retreat-letters' ) . '" aria-hidden="true"></span>';
		}

		return preg_replace_callback(
			'/<(th|td)\b([^>]*)>/',
			function( $matches ) use ( $key, $handle ) {
				return '<' . $matches[1] . ' data-column="' . esc_attr( $key ) . '"' . $matches[2] . '>' . ( 'th' === $matches[1] ? $handle : '' );
			},
			$html,
			1
		);
	}

	/**
	 * AJAX handler for saving the column order of a retreat's attendants list.
	 *
	 * @since 1.12.0
	 */
	public function ajax_save_column_order() {
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'dfxprl_retreats_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'dfx-parish-retreat-letters' ) ) );
		}

		$retreat_id = absint( $_POST['retreat_id'] ?? 0 );
		if ( ! $retreat_id || ! $this->retreat_model->get( $retreat_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Retreat not found.', 'dfx-parish-retreat-letters' ) ) );
		}

		if ( ! $this->permissions->current_user_can_manage_retreat( $retreat_id ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to perform this action.', 'dfx-parish-retreat-letters' ) ) );
		}

		$order = isset( $_POST['order'] ) && is_array( $_POST['order'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['order'] ) ) : array();

		if ( ! $this->retreat_model->update_list_column_order( $retreat_id, $order ) ) {
			wp_send_json_error( array( 'message' => __( 'Error saving the column order.', 'dfx-parish-retreat-letters' ) ) );
		}

		wp_send_json_success();
	}

	/**
	 * Build an action button of the attendants list: an icon next to its words.
	 *
	 * @since 26.11.14
	 * @param string $tag        'a' or 'button'.
	 * @param string $icon       Dashicon name, without the "dashicons-" prefix.
	 * @param string $label      What the button does.
	 * @param string $attributes Extra attributes, already escaped.
	 * @param string $class      Extra classes.
	 * @return string
	 */
	private function icon_action_button( $tag, $icon, $label, $attributes, $class = '' ) {
		return sprintf(
			'<%1$s %2$s class="button button-small dfxprl-icon-button %3$s"><span class="dashicons dashicons-%4$s" aria-hidden="true"></span><span class="dfxprl-action-label">%5$s</span></%1$s>',
			'a' === $tag ? 'a' : 'button',
			$attributes,
			esc_attr( $class ),
			esc_attr( $icon ),
			esc_html( $label )
		);
	}

	/**
	 * Build a cell of the attendants list.
	 *
	 * The cell is tagged with its column key and, when the current user can edit
	 * that column, with the data needed for inline editing.
	 *
	 * @since 1.12.0
	 * @param string $key               Column key.
	 * @param object $retreat           Retreat object.
	 * @param object $attendant         Attendant object.
	 * @param int    $message_count     Messages received through the application.
	 * @param int    $non_printed_count Messages not printed yet.
	 * @param array  $custom_values     The attendant's custom field values (field_id => value).
	 * @param array  $list_fields       Custom fields shown in the list, keyed by column key.
	 * @param object $log_summary       Contact log summary { count }, or null when there are no entries.
	 * @return string
	 */
	private function render_attendant_list_cell( $key, $retreat, $attendant, $message_count, $non_printed_count, $custom_values, $list_fields, $log_summary = null ) {
		$field = $list_fields[ $key ] ?? null;
		// Empty values show a dash, quieter than a word repeated on every row; screen readers still hear the word
		$not_available = '<span class="description" aria-hidden="true">—</span><span class="screen-reader-text">' . esc_html__( 'N/A', 'dfx-parish-retreat-letters' ) . '</span>';
		$no_notes = '<span class="description" aria-hidden="true">—</span><span class="screen-reader-text">' . esc_html__( 'No notes', 'dfx-parish-retreat-letters' ) . '</span>';

		ob_start();
		switch ( $key ) {
			case 'name':
				$label = __( 'Name and Surnames', 'dfx-parish-retreat-letters' );
				// The mobile cards show the total of letters as a big number next to the name
				echo '<span class="dfxprl-card-total"><strong>' . esc_html( (int) $message_count + (int) $attendant->physical_letters ) . '</strong><small>' . esc_html__( 'Total Letters', 'dfx-parish-retreat-letters' ) . '</small></span>';
				if ( DFXPRL_Attendant::is_withdrawn( $attendant ) ) {
					// Withdrawn attendants cannot be edited, so there is no link to their page
					echo '<strong>' . esc_html( $attendant->name ) . ' <span class="dfxprl-card-surnames">' . esc_html( $attendant->surnames ) . '</span></strong>';
					break;
				}
				?>
				<strong>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=dfxprl-retreats&action=edit_attendant&retreat_id=' . $retreat->id . '&attendant_id=' . $attendant->id ) ); ?>">
						<?php echo esc_html( $attendant->name ); ?> <span class="dfxprl-card-surnames"><?php echo esc_html( $attendant->surnames ); ?></span>
					</a>
				</strong>
				<?php
				break;

			case 'date_of_birth':
				$label = __( 'Date of Birth', 'dfx-parish-retreat-letters' );
				// Short numeric date to save width; the long one shows on hover
				$birth = strtotime( $attendant->date_of_birth );
				echo '<span title="' . esc_attr( date_i18n( get_option( 'date_format' ), $birth ) ) . '">' . esc_html( date_i18n( self::short_date_format(), $birth ) ) . '</span>';
				break;

			case 'emergency_contact':
				$label = __( 'Emergency Contact', 'dfx-parish-retreat-letters' );
				echo esc_html( $attendant->emergency_contact_name . ' ' . $attendant->emergency_contact_surname );
				if ( ! empty( $attendant->emergency_contact_relationship ) ) {
					echo ' (' . esc_html( $attendant->emergency_contact_relationship ) . ')';
				}
				?>
				<br>
				<small><?php echo esc_html( $attendant->emergency_contact_phone ); ?></small>
				<?php if ( ! empty( $attendant->emergency_contact_email ) ) : ?>
					<br><small><?php echo esc_html( $attendant->emergency_contact_email ); ?></small>
				<?php endif; ?>
				<?php
				break;

			case 'invited_by':
				$label = __( 'Invited By', 'dfx-parish-retreat-letters' );
				echo ! empty( $attendant->invited_by ) ? esc_html( $attendant->invited_by ) : $not_available; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above
				break;

			case 'incompatibilities':
				$label = __( 'Incompatibilities', 'dfx-parish-retreat-letters' );
				echo ! empty( $attendant->incompatibilities ) ? esc_html( $attendant->incompatibilities ) : $not_available; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above
				break;

			case 'notes':
			case 'internal_notes':
				$label = 'notes' === $key ? __( 'Notes', 'dfx-parish-retreat-letters' ) : __( 'Internal Notes', 'dfx-parish-retreat-letters' );
				echo ! empty( $attendant->$key ) ? wp_kses_post( wpautop( $attendant->$key ) ) : $no_notes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above
				break;

			case 'messages':
				$label = __( 'Messages', 'dfx-parish-retreat-letters' );
				// Read-only users see how many letters there are, without a link to them
				$messages_link = $this->permissions->current_user_can_manage_messages( $retreat->id );
				if ( $message_count > 0 ) :
					?>
					<<?php echo $messages_link ? 'a href="' . esc_url( admin_url( 'admin.php?page=dfxprl-messages&attendant_id=' . $attendant->id ) ) . '"' : 'span'; ?>>
						<?php
						printf(
							/* translators: %d: Number of messages */
							esc_html( _n( '%d message', '%d messages', $message_count, 'dfx-parish-retreat-letters' ) ),
							esc_html( $message_count )
						);
						// Show non-printed count if there are any non-printed messages, on its own line to keep the column narrow
						if ( $non_printed_count > 0 ) {
							echo '<br><small>';
							printf(
								/* translators: %d: Number of non-printed messages */
								esc_html( trim( __( ' (%d non-printed)', 'dfx-parish-retreat-letters' ) ) ),
								esc_html( $non_printed_count )
							);
							echo '</small>';
						}
						?>
					<?php echo $messages_link ? '</a>' : '</span>'; ?>
					<?php
				else :
					?>
					<span class="description"><?php esc_html_e( 'No messages', 'dfx-parish-retreat-letters' ); ?></span>
					<?php
				endif;
				break;

			case 'physical_letters':
				$label = __( 'Physical Letters', 'dfx-parish-retreat-letters' );
				echo esc_html( (int) $attendant->physical_letters );
				break;

			case 'total_letters':
				$label = __( 'Total Letters', 'dfx-parish-retreat-letters' );
				echo '<strong>' . esc_html( (int) $message_count + (int) $attendant->physical_letters ) . '</strong>';
				break;

			case 'withdrawal':
				$label = __( 'Status', 'dfx-parish-retreat-letters' );
				if ( DFXPRL_Attendant::is_withdrawn( $attendant ) ) {
					echo '<strong>' . esc_html__( 'Withdrawn', 'dfx-parish-retreat-letters' ) . '</strong><br><small>';
					printf(
						/* translators: 1: date of withdrawal, 2: user who withdrew the attendant */
						esc_html__( 'On %1$s by %2$s', 'dfx-parish-retreat-letters' ),
						esc_html( self::format_utc_date( $attendant->withdrawn_at, self::short_date_format() ) ),
						esc_html( $this->get_user_display_name( $attendant->withdrawn_by ) )
					);
					echo '</small>';
				}
				break;

			case 'contact_log':
				$label = __( 'Contact Log', 'dfx-parish-retreat-letters' );
				$count = $log_summary ? (int) $log_summary->count : 0;
				/* translators: %d: number of contact log entries */
				$log_title = sprintf( _n( '%d entry', '%d entries', $count, 'dfx-parish-retreat-letters' ), $count );
				?>
				<button type="button" class="button-link dfxprl-open-log" data-attendant-id="<?php echo esc_attr( $attendant->id ); ?>" data-attendant-name="<?php echo esc_attr( trim( $attendant->name . ' ' . $attendant->surnames ) ); ?>" title="<?php echo esc_attr( $log_title ); ?>" aria-label="<?php echo esc_attr( $label . ': ' . $log_title ); ?>">
					<span class="dashicons dashicons-book-alt" aria-hidden="true"></span>
					<span class="dfxprl-log-count"><?php echo esc_html( $count ); ?></span>
				</button>
				<?php
				break;

			default:
				if ( ! $field ) {
					ob_end_clean();
					return '';
				}
				$label = $field->name;
				$field_value = (string) ( $custom_values[ $field->id ] ?? '' );
				if ( '' !== $field_value || 'checkbox' === $field->field_type ) {
					echo 'textarea' === $field->field_type ? wp_kses_post( wpautop( esc_html( $field_value ) ) ) : esc_html( $this->custom_field_model->format_value( $field, $field_value ) );
				} else {
					echo $not_available; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup
				}
				break;
		}
		$content = ob_get_clean();

		$attributes = array(
			'data-column'  => $key,
			'data-colname' => $label,
		);

		// Cells with nothing to show are left out of the cards on small screens
		$classes = array();
		if ( in_array( trim( $content ), array( $not_available, $no_notes, '' ), true ) ) {
			$classes[] = 'dfxprl-empty-cell';
		}

		$editor = $this->get_list_cell_editor( $key, $retreat, $attendant, $field, $custom_values );
		if ( $editor ) {
			$classes[] = 'dfxprl-inline-editable';
			$attributes['data-attendant-id'] = $attendant->id;
			$attributes['data-edit-type'] = $editor['type'];
			$attributes['data-value'] = $editor['value'];
			$attributes['title'] = $editor['title'];
			if ( ! empty( $editor['options'] ) ) {
				$attributes['data-options'] = wp_json_encode( $editor['options'] );
			}
			if ( ! empty( $editor['required'] ) ) {
				$attributes['data-required'] = '1';
			}
			if ( isset( $editor['surnames'] ) ) {
				$attributes['data-value-surnames'] = $editor['surnames'];
			}
		}
		if ( $classes ) {
			$attributes['class'] = implode( ' ', $classes );
		}

		$html = '<td';
		foreach ( $attributes as $name => $value ) {
			$html .= ' ' . $name . '="' . esc_attr( $value ) . '"';
		}
		// The wrapper lets the value sit next to its label in the mobile cards
		return $html . '><div class="dfxprl-cell-value">' . $content . '</div></td>';
	}

	/**
	 * Build the retreat letters summary shown above the attendants list.
	 *
	 * Phones show the total as a big number in a box, with the physical letters
	 * and the letters still to print under it; computers show the line of text.
	 *
	 * @since 1.12.0
	 * @param int $total_messages   Messages received through the application.
	 * @param int $physical_letters Physical letters received.
	 * @param int $non_printed      Messages not printed yet.
	 * @return string
	 */
	private function render_letters_summary( $total_messages, $physical_letters, $non_printed = 0 ) {
		$total = $total_messages + $physical_letters;

		$box = '<span class="dfxprl-retreat-total">'
			. '<span class="dfxprl-retreat-total-number"><strong>' . esc_html( $total ) . '</strong><small>' . esc_html__( 'Total Letters', 'dfx-parish-retreat-letters' ) . '</small></span>'
			. '<span class="dfxprl-retreat-total-detail">'
			/* translators: %d: number of physical (paper) letters */
			. esc_html( sprintf( _n( '%d physical letter', '%d physical letters', $physical_letters, 'dfx-parish-retreat-letters' ), $physical_letters ) )
			. ' · '
			/* translators: %d: number of letters received through the app that have not been printed yet */
			. esc_html( sprintf( __( '%d to print', 'dfx-parish-retreat-letters' ), $non_printed ) )
			. '</span></span>';

		return $box . '<span class="dfxprl-letters-line"><strong>' . esc_html__( 'Letters:', 'dfx-parish-retreat-letters' ) . '</strong> ' . esc_html( sprintf(
			/* translators: 1: total letters count, 2: letters received through the app, 3: physical letters count */
			__( '%1$d in total (%2$d via app, %3$d physical)', 'dfx-parish-retreat-letters' ),
			$total,
			$total_messages,
			$physical_letters
		) ) . '</span>';
	}

	/**
	 * Describe how the current user can edit a list cell inline, if at all.
	 *
	 * @since 1.12.0
	 * @param string      $key           Column key.
	 * @param object      $retreat       Retreat object.
	 * @param object      $attendant     Attendant object.
	 * @param object|null $field         Custom field for custom field columns.
	 * @param array       $custom_values The attendant's custom field values (field_id => value).
	 * @return array|null { type, value, title, options?, required? } or null when not editable.
	 */
	private function get_list_cell_editor( $key, $retreat, $attendant, $field, $custom_values ) {
		$title = __( 'Click to edit', 'dfx-parish-retreat-letters' );

		// Withdrawn attendants are not editable
		if ( DFXPRL_Attendant::is_withdrawn( $attendant ) ) {
			return null;
		}

		if ( $field ) {
			if ( ! $this->custom_field_model->current_user_can_edit( $field, $retreat->id ) ) {
				return null;
			}
			return array(
				'type'    => $field->field_type,
				'value'   => (string) ( $custom_values[ $field->id ] ?? '' ),
				'title'   => $title,
				'options' => 'select' === $field->field_type ? $field->options : array(),
			);
		}

		if ( 'physical_letters' === $key ) {
			if ( ! $this->permissions->current_user_can_manage_messages( $retreat->id ) ) {
				return null;
			}
			return array(
				'type'  => 'number',
				'value' => (string) (int) $attendant->physical_letters,
				'title' => $title,
			);
		}

		$core_editors = array(
			'name'              => array( 'name', true ),
			'date_of_birth'     => array( 'date', true ),
			'invited_by'        => array( 'text', false ),
			'incompatibilities' => array( 'textarea', false ),
			'notes'             => array( 'textarea', false ),
			'internal_notes'    => array( 'textarea', false ),
		);
		if ( ! isset( $core_editors[ $key ] ) || ! $this->permissions->current_user_can_manage_retreat( $retreat->id ) ) {
			return null;
		}

		// Notes columns only exist while they are enabled for the retreat
		if ( ( 'notes' === $key && empty( $retreat->notes_enabled ) ) || ( 'internal_notes' === $key && empty( $retreat->internal_notes_enabled ) ) ) {
			return null;
		}

		$editor = array(
			'type'     => $core_editors[ $key ][0],
			'value'    => (string) ( $attendant->$key ?? '' ),
			'title'    => $title,
			'required' => $core_editors[ $key ][1],
		);
		if ( 'name' === $key ) {
			// The name and the surnames share a column, and are edited one above the other
			$editor['surnames'] = (string) ( $attendant->surnames ?? '' );
		}
		return $editor;
	}

	/**
	 * AJAX handler for editing a single attendant field from the list.
	 *
	 * @since 1.12.0
	 */
	public function ajax_inline_update() {
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'dfxprl_retreats_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'dfx-parish-retreat-letters' ) ) );
		}

		$attendant = $this->attendant_model->get( absint( $_POST['attendant_id'] ?? 0 ) );
		$retreat = $attendant ? $this->retreat_model->get( $attendant->retreat_id ) : null;
		if ( ! $attendant || ! $retreat ) {
			wp_send_json_error( array( 'message' => __( 'Attendant not found.', 'dfx-parish-retreat-letters' ) ) );
		}

		$key = sanitize_key( wp_unslash( $_POST['column'] ?? '' ) );
		$raw_value = is_scalar( $_POST['value'] ?? null ) ? wp_unslash( $_POST['value'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized per field below

		$list_fields = array();
		foreach ( $this->custom_field_model->get_viewable_by_retreat( $retreat->id ) as $field ) {
			$list_fields[ 'cf_' . $field->slug ] = $field;
		}
		$field = $list_fields[ $key ] ?? null;
		$custom_values = $this->custom_field_model->get_values( $attendant->id );

		// The same rules that decide whether the cell shows an editor decide whether it can be saved
		if ( ! $this->get_list_cell_editor( $key, $retreat, $attendant, $field, $custom_values ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to edit this field.', 'dfx-parish-retreat-letters' ) ) );
		}

		if ( $field ) {
			$value = $this->custom_field_model->normalize_value( $field, $raw_value );
			if ( is_wp_error( $value ) ) {
				wp_send_json_error( array( 'message' => $value->get_error_message() ) );
			}
			$saved = $this->custom_field_model->set_value( $field->id, $attendant->id, $value );
		} elseif ( 'physical_letters' === $key ) {
			if ( ! preg_match( '/^\d+$/', trim( $raw_value ) ) ) {
				wp_send_json_error( array( 'message' => __( 'The number of physical letters must be a whole number, zero or greater.', 'dfx-parish-retreat-letters' ) ) );
			}
			$saved = $this->attendant_model->update_physical_letters( $attendant->id, (int) $raw_value );
		} elseif ( 'name' === $key ) {
			// The name and the surnames are saved together, and neither can be left empty
			$raw_surnames = is_scalar( $_POST['surnames'] ?? null ) ? wp_unslash( $_POST['surnames'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by update_field()
			if ( '' === trim( sanitize_text_field( $raw_value ) ) || '' === trim( sanitize_text_field( $raw_surnames ) ) ) {
				wp_send_json_error( array( 'message' => __( 'This field is required.', 'dfx-parish-retreat-letters' ) ) );
			}
			$saved = $this->attendant_model->update_field( $attendant->id, 'name', $raw_value );
			if ( ! is_wp_error( $saved ) && $saved ) {
				$saved = $this->attendant_model->update_field( $attendant->id, 'surnames', $raw_surnames );
			}
			if ( is_wp_error( $saved ) ) {
				wp_send_json_error( array( 'message' => $saved->get_error_message() ) );
			}
		} else {
			$saved = $this->attendant_model->update_field( $attendant->id, $key, $raw_value );
			if ( is_wp_error( $saved ) ) {
				wp_send_json_error( array( 'message' => $saved->get_error_message() ) );
			}
		}

		if ( ! $saved ) {
			wp_send_json_error( array( 'message' => __( 'Error saving the field. Please try again.', 'dfx-parish-retreat-letters' ) ) );
		}

		// Render the updated cell with fresh data
		$attendant = $this->attendant_model->get( $attendant->id );
		$message_count = $this->message_model->get_count_by_attendant( $attendant->id );
		$non_printed_count = $this->message_model->get_non_printed_count_by_attendant( $attendant->id );
		$custom_values = $this->custom_field_model->get_values( $attendant->id );

		$response = array(
			'html' => $this->render_attendant_list_cell( $key, $retreat, $attendant, $message_count, $non_printed_count, $custom_values, $list_fields ),
		);
		if ( 'physical_letters' === $key ) {
			// Other cells of the row and the retreat summary that depend on the physical letters
			$response['related_cells'] = array(
				$this->render_attendant_list_cell( 'total_letters', $retreat, $attendant, $message_count, $non_printed_count, $custom_values, $list_fields ),
				// The name cell carries the total for the mobile cards
				$this->render_attendant_list_cell( 'name', $retreat, $attendant, $message_count, $non_printed_count, $custom_values, $list_fields ),
			);
			// Only active attendants can be edited, so the summary is the one of the active tab
			$response['letters_summary'] = $this->render_letters_summary(
				$this->message_model->get_count_by_retreat( $retreat->id, false ),
				$this->attendant_model->get_physical_letters_count_by_retreat( $retreat->id, false ),
				$this->message_model->get_non_printed_count_by_retreat( $retreat->id, false )
			);
		}
		wp_send_json_success( $response );
	}

	/**
	 * Render a custom field row in the attendant add/edit form.
	 *
	 * @since 1.11.0
	 * @param object $field    Field object.
	 * @param string $value    Current value.
	 * @param bool   $editable Whether the current user can change it.
	 */
	private function render_custom_field_row( $field, $value, $editable ) {
		$input_id = 'custom_field_' . $field->slug;
		$input_name = 'custom_field[' . $field->slug . ']';
		$value = (string) $value;
		?>
		<tr>
			<th scope="row">
				<label for="<?php echo esc_attr( $input_id ); ?>"><?php echo esc_html( $field->name ); ?></label>
			</th>
			<td>
				<?php
				switch ( $field->field_type ) {
					case 'textarea':
						?>
						<textarea id="<?php echo esc_attr( $input_id ); ?>" name="<?php echo esc_attr( $input_name ); ?>" rows="3" class="large-text"<?php disabled( ! $editable ); ?>><?php echo esc_textarea( $value ); ?></textarea>
						<?php
						break;

					case 'number':
						?>
						<input type="number" step="any" id="<?php echo esc_attr( $input_id ); ?>" name="<?php echo esc_attr( $input_name ); ?>" value="<?php echo esc_attr( $value ); ?>" class="small-text"<?php disabled( ! $editable ); ?>>
						<?php
						break;

					case 'date':
						?>
						<input type="date" id="<?php echo esc_attr( $input_id ); ?>" name="<?php echo esc_attr( $input_name ); ?>" value="<?php echo esc_attr( $value ); ?>"<?php disabled( ! $editable ); ?>>
						<?php
						break;

					case 'checkbox':
						?>
						<label>
							<input type="checkbox" id="<?php echo esc_attr( $input_id ); ?>" name="<?php echo esc_attr( $input_name ); ?>" value="1" <?php checked( '1', $value ); ?><?php disabled( ! $editable ); ?>>
							<?php esc_html_e( 'Yes', 'dfx-parish-retreat-letters' ); ?>
						</label>
						<?php
						break;

					case 'select':
						$options = $field->options;
						// Keep showing a stored value even if it was removed from the options list
						if ( '' !== $value && ! in_array( $value, $options, true ) ) {
							$options[] = $value;
						}
						?>
						<select id="<?php echo esc_attr( $input_id ); ?>" name="<?php echo esc_attr( $input_name ); ?>"<?php disabled( ! $editable ); ?>>
							<option value=""><?php esc_html_e( '— Select —', 'dfx-parish-retreat-letters' ); ?></option>
							<?php foreach ( $options as $option ) : ?>
								<option value="<?php echo esc_attr( $option ); ?>" <?php selected( $value, $option ); ?>><?php echo esc_html( $option ); ?></option>
							<?php endforeach; ?>
						</select>
						<?php
						break;

					default:
						?>
						<input type="text" id="<?php echo esc_attr( $input_id ); ?>" name="<?php echo esc_attr( $input_name ); ?>" value="<?php echo esc_attr( $value ); ?>" class="regular-text"<?php disabled( ! $editable ); ?>>
						<?php
						break;
				}
				?>
			</td>
		</tr>
		<?php
	}

	/**
	 * Render the custom attendant fields editor of the retreat form.
	 *
	 * @since 1.11.0
	 * @param object|null $retreat Retreat object (null when adding a retreat).
	 */
	private function render_custom_fields_editor( $retreat ) {
		$fields = $retreat ? $this->custom_field_model->get_by_retreat( $retreat->id ) : array();
		?>
		<h2><?php esc_html_e( 'Custom Attendant Fields', 'dfx-parish-retreat-letters' ); ?></h2>
		<p class="description">
			<?php esc_html_e( 'Define additional fields for the attendants of this retreat. The slug identifies the field in CSV files and can be used as a placeholder in the message request template, e.g. [my_field].', 'dfx-parish-retreat-letters' ); ?>
		</p>
		<div id="dfxprl-custom-fields">
			<?php
			foreach ( $fields as $index => $field ) {
				$this->render_custom_field_editor_card( $index, $field );
			}
			?>
		</div>
		<p>
			<button type="button" class="button dfxprl-add-custom-field"><?php esc_html_e( 'Add Field', 'dfx-parish-retreat-letters' ); ?></button>
		</p>
		<script type="text/html" id="dfxprl-custom-field-template">
			<?php $this->render_custom_field_editor_card( '__INDEX__', null ); ?>
		</script>
		<?php
	}

	/**
	 * Render the editor card of one custom field definition.
	 *
	 * @since 1.11.0
	 * @param int|string  $index Row index (or the __INDEX__ template placeholder).
	 * @param object|null $field Field object, or null for a new field.
	 */
	private function render_custom_field_editor_card( $index, $field ) {
		$prefix = 'custom_fields[' . $index . ']';
		$type = $field->field_type ?? 'text';
		$view = $field->view_permission ?? DFXPRL_Custom_Field::ACCESS_MESSAGE_MANAGER;
		$edit = $field->edit_permission ?? DFXPRL_Custom_Field::ACCESS_MANAGER;
		$access_levels = array(
			DFXPRL_Custom_Field::ACCESS_MANAGER         => __( 'Retreat managers only', 'dfx-parish-retreat-letters' ),
			DFXPRL_Custom_Field::ACCESS_MESSAGE_MANAGER => __( 'Retreat managers and message managers', 'dfx-parish-retreat-letters' ),
		);
		?>
		<div class="dfxprl-cf-card<?php echo $field ? '' : ' dfxprl-cf-new'; ?>">
			<input type="hidden" name="<?php echo esc_attr( $prefix ); ?>[id]" value="<?php echo esc_attr( $field->id ?? '' ); ?>">
			<input type="hidden" name="<?php echo esc_attr( $prefix ); ?>[delete]" value="" class="dfxprl-cf-delete">
			<div class="dfxprl-cf-row">
				<label>
					<?php esc_html_e( 'Name', 'dfx-parish-retreat-letters' ); ?>
					<input type="text" name="<?php echo esc_attr( $prefix ); ?>[name]" value="<?php echo esc_attr( $field->name ?? '' ); ?>" class="regular-text dfxprl-cf-name">
				</label>
				<label>
					<?php esc_html_e( 'Slug', 'dfx-parish-retreat-letters' ); ?>
					<input type="text" name="<?php echo esc_attr( $prefix ); ?>[slug]" value="<?php echo esc_attr( $field->slug ?? '' ); ?>" class="dfxprl-cf-slug" pattern="[a-z0-9_]*" maxlength="64">
				</label>
				<label>
					<?php esc_html_e( 'Type', 'dfx-parish-retreat-letters' ); ?>
					<select name="<?php echo esc_attr( $prefix ); ?>[field_type]" class="dfxprl-cf-type">
						<?php foreach ( DFXPRL_Custom_Field::get_types() as $type_key => $type_label ) : ?>
							<option value="<?php echo esc_attr( $type_key ); ?>" <?php selected( $type, $type_key ); ?>><?php echo esc_html( $type_label ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			</div>
			<div class="dfxprl-cf-row dfxprl-cf-options"<?php echo 'select' === $type ? '' : ' style="display: none;"'; ?>>
				<label>
					<?php esc_html_e( 'Options (one per line)', 'dfx-parish-retreat-letters' ); ?>
					<textarea name="<?php echo esc_attr( $prefix ); ?>[options]" rows="3" class="regular-text"><?php echo esc_textarea( implode( "\n", $field->options ?? array() ) ); ?></textarea>
				</label>
			</div>
			<div class="dfxprl-cf-row">
				<label>
					<?php esc_html_e( 'Visible to', 'dfx-parish-retreat-letters' ); ?>
					<select name="<?php echo esc_attr( $prefix ); ?>[view_permission]" class="dfxprl-cf-view">
						<?php foreach ( $access_levels as $level => $label ) : ?>
							<option value="<?php echo esc_attr( $level ); ?>" <?php selected( $view, $level ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label>
					<?php esc_html_e( 'Editable by', 'dfx-parish-retreat-letters' ); ?>
					<select name="<?php echo esc_attr( $prefix ); ?>[edit_permission]" class="dfxprl-cf-edit">
						<?php foreach ( $access_levels as $level => $label ) : ?>
							<option value="<?php echo esc_attr( $level ); ?>" <?php selected( $edit, $level ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			</div>
			<div class="dfxprl-cf-row">
				<label class="dfxprl-cf-check">
					<input type="checkbox" name="<?php echo esc_attr( $prefix ); ?>[show_in_list]" value="1" class="dfxprl-cf-show-in-list" <?php checked( ! empty( $field->show_in_list ) ); ?>>
					<?php esc_html_e( 'Show in attendants list', 'dfx-parish-retreat-letters' ); ?>
				</label>
				<label class="dfxprl-cf-check">
					<input type="checkbox" name="<?php echo esc_attr( $prefix ); ?>[sortable]" value="1" class="dfxprl-cf-sortable" <?php checked( ! empty( $field->sortable ) ); ?><?php disabled( empty( $field->show_in_list ) ); ?>>
					<?php esc_html_e( 'Sortable', 'dfx-parish-retreat-letters' ); ?>
				</label>
				<label class="dfxprl-cf-check">
					<input type="checkbox" name="<?php echo esc_attr( $prefix ); ?>[importable]" value="1" <?php checked( $field ? ! empty( $field->importable ) : true ); ?>>
					<?php esc_html_e( 'Import from CSV', 'dfx-parish-retreat-letters' ); ?>
				</label>
				<label class="dfxprl-cf-check">
					<input type="checkbox" name="<?php echo esc_attr( $prefix ); ?>[exportable]" value="1" <?php checked( $field ? ! empty( $field->exportable ) : true ); ?>>
					<?php esc_html_e( 'Export to CSV', 'dfx-parish-retreat-letters' ); ?>
				</label>
				<button type="button" class="button-link button-link-delete dfxprl-remove-custom-field"><?php esc_html_e( 'Remove field', 'dfx-parish-retreat-letters' ); ?></button>
			</div>
		</div>
		<?php
	}

	/**
	 * Render the contact log section of the attendant page.
	 *
	 * @since 1.11.0
	 * @param object $retreat   Retreat object.
	 * @param object $attendant Attendant object.
	 */
	private function render_attendant_log_section( $retreat, $attendant ) {
		?>
		<hr>
		<h2><?php esc_html_e( 'Contact Log', 'dfx-parish-retreat-letters' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Record the contacts and conversations held with this attendant\'s contact person.', 'dfx-parish-retreat-letters' ); ?></p>
		<?php
		echo $this->render_attendant_log_panel( $retreat, $attendant ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped while building the HTML
	}

	/**
	 * Build the contact log panel (new entry form and entries), shared by the attendant page and the list modal.
	 *
	 * @since 1.12.0
	 * @param object $retreat   Retreat object.
	 * @param object $attendant Attendant object.
	 * @return string
	 */
	private function render_attendant_log_panel( $retreat, $attendant ) {
		ob_start();
		?>
		<div class="dfxprl-attendant-log" data-attendant-id="<?php echo esc_attr( $attendant->id ); ?>">
			<?php if ( $this->permissions->current_user_can_manage_messages( $retreat->id ) ) : ?>
			<div class="dfxprl-log-new">
				<p>
					<label>
						<?php esc_html_e( 'Date', 'dfx-parish-retreat-letters' ); ?><br>
						<input type="date" class="dfxprl-log-date" value="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>">
					</label>
				</p>
				<p>
					<label>
						<?php esc_html_e( 'Description', 'dfx-parish-retreat-letters' ); ?><br>
						<textarea class="large-text dfxprl-log-content" rows="3"></textarea>
					</label>
				</p>
				<p>
					<button type="button" class="button button-secondary dfxprl-log-add"><?php esc_html_e( 'Add Entry', 'dfx-parish-retreat-letters' ); ?></button>
				</p>
			</div>
			<?php endif; ?>

			<div class="dfxprl-log-entries">
				<?php echo $this->render_attendant_log_entries( $retreat->id, $attendant->id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped while building the HTML ?>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Build the JSON response of the contact log AJAX handlers: the entries and the updated list cell.
	 *
	 * @since 1.12.0
	 * @param object $attendant Attendant object.
	 * @return array
	 */
	private function get_log_response( $attendant ) {
		$retreat = $this->retreat_model->get( $attendant->retreat_id );
		$summaries = $this->log_model->get_summaries_for_attendants( array( $attendant->id ) );

		return array(
			'html' => $this->render_attendant_log_entries( $attendant->retreat_id, $attendant->id ),
			'cell' => $this->render_attendant_list_cell( 'contact_log', $retreat, $attendant, 0, 0, array(), array(), $summaries[ (int) $attendant->id ] ?? null ),
		);
	}

	/**
	 * AJAX handler returning the contact log panel of an attendant (for the list modal).
	 *
	 * @since 1.12.0
	 */
	public function ajax_log_get() {
		$attendant = $this->get_log_request_attendant( absint( $_POST['attendant_id'] ?? 0 ), true ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in get_log_request_attendant()
		$retreat = $this->retreat_model->get( $attendant->retreat_id );

		wp_send_json_success( array( 'html' => $this->render_attendant_log_panel( $retreat, $attendant ) ) );
	}

	/**
	 * Build the HTML of an attendant's contact log entries.
	 *
	 * @since 1.11.0
	 * @param int $retreat_id   Retreat ID.
	 * @param int $attendant_id Attendant ID.
	 * @return string
	 */
	private function render_attendant_log_entries( $retreat_id, $attendant_id ) {
		$can_see_history = $this->permissions->current_user_can_manage_retreat( $retreat_id );
		$entries = $this->log_model->get_by_attendant( $attendant_id, $can_see_history );
		$revisions = $can_see_history ? $this->log_model->get_revisions_for_entries( wp_list_pluck( $entries, 'id' ) ) : array();

		$active = array_filter( $entries, function( $entry ) {
			return empty( $entry->deleted_at );
		} );
		$deleted = array_filter( $entries, function( $entry ) {
			return ! empty( $entry->deleted_at );
		} );

		ob_start();

		if ( empty( $active ) ) {
			echo '<p class="description">' . esc_html__( 'No contact log entries yet.', 'dfx-parish-retreat-letters' ) . '</p>';
		}

		foreach ( $active as $entry ) {
			$this->render_attendant_log_entry( $entry, $retreat_id, $revisions[ (int) $entry->id ] ?? array() );
		}

		if ( $can_see_history && ! empty( $deleted ) ) {
			?>
			<details class="dfxprl-log-deleted">
				<summary>
					<?php
					printf(
						/* translators: %d: number of deleted contact log entries */
						esc_html__( 'Deleted entries (%d)', 'dfx-parish-retreat-letters' ),
						count( $deleted )
					);
					?>
				</summary>
				<?php
				foreach ( $deleted as $entry ) {
					$this->render_attendant_log_entry( $entry, $retreat_id, $revisions[ (int) $entry->id ] ?? array() );
				}
				?>
			</details>
			<?php
		}

		return ob_get_clean();
	}

	/**
	 * Render one contact log entry.
	 *
	 * @since 1.11.0
	 * @param object $entry      Entry object.
	 * @param int    $retreat_id Retreat ID.
	 * @param array  $revisions  Entry revisions (only passed to users allowed to see them).
	 */
	private function render_attendant_log_entry( $entry, $retreat_id, $revisions ) {
		$datetime_format = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
		$can_edit = $this->log_model->current_user_can_edit( $entry, $retreat_id );
		$can_delete = $this->log_model->current_user_can_delete( $entry, $retreat_id );
		$is_manager = $this->permissions->current_user_can_manage_retreat( $retreat_id );
		?>
		<div class="dfxprl-log-entry<?php echo empty( $entry->deleted_at ) ? '' : ' dfxprl-log-entry-deleted'; ?>" data-entry-id="<?php echo esc_attr( $entry->id ); ?>" data-entry-date="<?php echo esc_attr( $entry->entry_date ); ?>" data-content="<?php echo esc_attr( $entry->content ); ?>">
			<div class="dfxprl-log-entry-meta">
				<strong><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $entry->entry_date ) ) ); ?></strong>
				&middot; <?php echo esc_html( $this->get_user_display_name( $entry->user_id ) ); ?>
				&middot; <span title="<?php esc_attr_e( 'Written on', 'dfx-parish-retreat-letters' ); ?>"><?php echo esc_html( self::format_utc_date( $entry->created_at, $datetime_format ) ); ?></span>
				<?php if ( ! empty( $entry->updated_at ) ) : ?>
					<?php
					$edited_title = sprintf(
						/* translators: 1: date and time of the last edit, 2: user who made it */
						__( 'Last edited on %1$s by %2$s', 'dfx-parish-retreat-letters' ),
						self::format_utc_date( $entry->updated_at, $datetime_format ),
						$this->get_user_display_name( $entry->updated_by )
					);
					?>
					&middot; <em class="dfxprl-log-edited" title="<?php echo esc_attr( $edited_title ); ?>"><?php esc_html_e( '(edited)', 'dfx-parish-retreat-letters' ); ?></em>
				<?php endif; ?>
				<?php if ( ! empty( $entry->deleted_at ) ) : ?>
					&middot; <em>
						<?php
						printf(
							/* translators: 1: date and time of the deletion, 2: user who deleted the entry */
							esc_html__( 'Deleted on %1$s by %2$s', 'dfx-parish-retreat-letters' ),
							esc_html( self::format_utc_date( $entry->deleted_at, $datetime_format ) ),
							esc_html( $this->get_user_display_name( $entry->deleted_by ) )
						);
						?>
					</em>
				<?php endif; ?>
			</div>
			<div class="dfxprl-log-entry-content"><?php echo wp_kses_post( wpautop( esc_html( $entry->content ) ) ); ?></div>
			<?php if ( $can_edit || $can_delete ) : ?>
				<div class="dfxprl-log-entry-actions">
					<?php if ( $can_edit ) : ?>
						<button type="button" class="button button-small dfxprl-log-edit"><?php esc_html_e( 'Edit', 'dfx-parish-retreat-letters' ); ?></button>
						<?php if ( ! $is_manager ) : ?>
							<?php $minutes_left = max( 1, (int) ceil( $this->log_model->get_edit_seconds_left( $entry ) / MINUTE_IN_SECONDS ) ); ?>
							<span class="description">
								<?php
								printf(
									/* translators: %d: minutes left to edit the entry */
									esc_html( _n( '(editable for %d more minute)', '(editable for %d more minutes)', $minutes_left, 'dfx-parish-retreat-letters' ) ),
									esc_html( $minutes_left )
								);
								?>
							</span>
						<?php endif; ?>
					<?php endif; ?>
					<?php if ( $can_delete ) : ?>
						<button type="button" class="button button-small button-link-delete dfxprl-log-delete"><?php esc_html_e( 'Delete', 'dfx-parish-retreat-letters' ); ?></button>
					<?php endif; ?>
				</div>
			<?php endif; ?>
			<?php if ( count( $revisions ) > 1 ) : ?>
				<details class="dfxprl-log-history">
					<summary><?php esc_html_e( 'Change history', 'dfx-parish-retreat-letters' ); ?></summary>
					<ol>
						<?php foreach ( $revisions as $revision ) : ?>
							<li>
								<strong>
									<?php
									$action_labels = array(
										'created' => __( 'Created', 'dfx-parish-retreat-letters' ),
										'edited'  => __( 'Edited', 'dfx-parish-retreat-letters' ),
										'deleted' => __( 'Deleted', 'dfx-parish-retreat-letters' ),
									);
									echo esc_html( $action_labels[ $revision->action ] ?? $revision->action );
									?>
								</strong>
								&middot; <?php echo esc_html( self::format_utc_date( $revision->changed_at, $datetime_format ) ); ?>
								&middot; <?php echo esc_html( $this->get_user_display_name( $revision->user_id ) ); ?>
								<br>
								<span class="description"><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $revision->entry_date ) ) ); ?>:</span>
								<?php echo esc_html( $revision->content ); ?>
							</li>
						<?php endforeach; ?>
					</ol>
				</details>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Get a user's display name, cached per request.
	 *
	 * @since 1.11.0
	 * @param int $user_id User ID.
	 * @return string
	 */
	private function get_user_display_name( $user_id ) {
		static $names = array();

		$user_id = (int) $user_id;
		if ( ! isset( $names[ $user_id ] ) ) {
			$user = $user_id ? get_userdata( $user_id ) : false;
			$names[ $user_id ] = $user ? ( $user->display_name ?: $user->user_login ) : __( 'Unknown User', 'dfx-parish-retreat-letters' );
		}

		return $names[ $user_id ];
	}

	/**
	 * Validate a contact log AJAX request and return the attendant it refers to.
	 *
	 * Sends a JSON error (and stops) when the request is not valid.
	 *
	 * @since 1.11.0
	 * @param int  $attendant_id Attendant ID.
	 * @param bool $for_reading  Whether the request only reads the log (read-only users allowed).
	 * @return object Attendant object.
	 */
	private function get_log_request_attendant( $attendant_id, $for_reading = false ) {
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'dfxprl_retreats_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'dfx-parish-retreat-letters' ) ) );
		}

		$attendant = $attendant_id ? $this->attendant_model->get( $attendant_id ) : null;
		if ( ! $attendant ) {
			wp_send_json_error( array( 'message' => __( 'Attendant not found.', 'dfx-parish-retreat-letters' ) ) );
		}

		// Read-only users can read the contact log, never write to it
		$allowed = $for_reading
			? $this->permissions->current_user_can_view_retreat( $attendant->retreat_id )
			: $this->permissions->current_user_can_manage_messages( $attendant->retreat_id );
		if ( ! $allowed ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to access this retreat.', 'dfx-parish-retreat-letters' ) ) );
		}

		return $attendant;
	}

	/**
	 * Read and validate the date and description of a contact log entry from the request.
	 *
	 * Sends a JSON error (and stops) when they are not valid.
	 *
	 * @since 1.11.0
	 * @return array { entry_date, content }
	 */
	private function get_log_request_entry_data() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce verified in get_log_request_attendant()
		$entry_date = sanitize_text_field( wp_unslash( $_POST['entry_date'] ?? '' ) );
		$content = sanitize_textarea_field( wp_unslash( $_POST['content'] ?? '' ) );
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$date = DateTime::createFromFormat( '!Y-m-d', $entry_date );
		if ( ! $date || $date->format( 'Y-m-d' ) !== $entry_date ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a valid date.', 'dfx-parish-retreat-letters' ) ) );
		}

		if ( '' === trim( $content ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a description.', 'dfx-parish-retreat-letters' ) ) );
		}

		return array(
			'entry_date' => $entry_date,
			'content'    => $content,
		);
	}

	/**
	 * AJAX handler for adding a contact log entry.
	 *
	 * @since 1.11.0
	 */
	public function ajax_log_add() {
		$attendant = $this->get_log_request_attendant( absint( $_POST['attendant_id'] ?? 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in get_log_request_attendant()
		$data = $this->get_log_request_entry_data();

		if ( ! $this->log_model->add( $attendant->id, $data['entry_date'], $data['content'], get_current_user_id() ) ) {
			wp_send_json_error( array( 'message' => __( 'Error saving the contact log entry.', 'dfx-parish-retreat-letters' ) ) );
		}

		wp_send_json_success( $this->get_log_response( $attendant ) );
	}

	/**
	 * AJAX handler for editing a contact log entry.
	 *
	 * @since 1.11.0
	 */
	public function ajax_log_update() {
		$entry = $this->log_model->get( absint( $_POST['entry_id'] ?? 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in get_log_request_attendant()
		$attendant = $this->get_log_request_attendant( $entry ? (int) $entry->attendant_id : 0 );
		$data = $this->get_log_request_entry_data();

		if ( ! $this->log_model->current_user_can_edit( $entry, $attendant->retreat_id ) ) {
			wp_send_json_error( array( 'message' => __( 'You cannot edit this entry.', 'dfx-parish-retreat-letters' ) ) );
		}

		if ( ! $this->log_model->update( $entry->id, $data['entry_date'], $data['content'], get_current_user_id() ) ) {
			wp_send_json_error( array( 'message' => __( 'Error saving the contact log entry.', 'dfx-parish-retreat-letters' ) ) );
		}

		wp_send_json_success( $this->get_log_response( $attendant ) );
	}

	/**
	 * AJAX handler for deleting a contact log entry.
	 *
	 * @since 1.11.0
	 */
	public function ajax_log_delete() {
		$entry = $this->log_model->get( absint( $_POST['entry_id'] ?? 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in get_log_request_attendant()
		$attendant = $this->get_log_request_attendant( $entry ? (int) $entry->attendant_id : 0 );

		if ( ! $this->log_model->current_user_can_delete( $entry, $attendant->retreat_id ) ) {
			wp_send_json_error( array( 'message' => __( 'You cannot delete this entry.', 'dfx-parish-retreat-letters' ) ) );
		}

		if ( ! $this->log_model->delete( $entry->id, get_current_user_id() ) ) {
			wp_send_json_error( array( 'message' => __( 'Error deleting the contact log entry.', 'dfx-parish-retreat-letters' ) ) );
		}

		wp_send_json_success( $this->get_log_response( $attendant ) );
	}

	/**
	 * Render the CSV import page.
	 *
	 * @since 1.0.0
	 * @param object $retreat Retreat object.
	 */
	private function render_csv_import_page( $retreat ) {
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Import Attendants from CSV', 'dfx-parish-retreat-letters' ); ?></h1>
			<hr class="wp-header-end">

			<!-- Breadcrumb -->
			<p class="description">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=dfxprl-retreats' ) ); ?>"><?php esc_html_e( 'Retreats', 'dfx-parish-retreat-letters' ); ?></a>
				&gt; <a href="<?php echo esc_url( admin_url( 'admin.php?page=dfxprl-retreats&action=attendants&retreat_id=' . $retreat->id ) ); ?>"><?php echo esc_html( $retreat->name ); ?></a>
				&gt; <?php esc_html_e( 'Attendants', 'dfx-parish-retreat-letters' ); ?>
				&gt; <?php esc_html_e( 'Import CSV', 'dfx-parish-retreat-letters' ); ?>
			</p>

			<?php $this->display_admin_notices(); ?>

			<div class="notice notice-info">
				<p><strong><?php esc_html_e( 'CSV Import Instructions', 'dfx-parish-retreat-letters' ); ?></strong></p>
				<p><?php esc_html_e( 'Your CSV file should contain the following required columns. Column order is flexible and the system will automatically identify columns by their names:', 'dfx-parish-retreat-letters' ); ?></p>
				<ul>
					<?php
					// Columns can also be named in English: show it when the panel is in another language
					$labels         = $this->get_import_column_labels();
					$show_english   = 0 !== strpos( determine_locale(), 'en' );
					$english_names  = array(
						'name'                      => 'Name',
						'surnames'                  => 'Surnames',
						'date_of_birth'             => 'Date of Birth',
						'emergency_contact_name'    => 'Emergency Contact Name',
						'emergency_contact_surname' => 'Emergency Contact Surname',
						'emergency_contact_phone'   => 'Emergency Contact Phone',
						'emergency_contact_email'   => 'Emergency Contact Email',
					);
					foreach ( $english_names as $field => $english ) :
						$optional = 'emergency_contact_email' === $field;
						if ( $show_english && $labels[ $field ] !== $english ) {
							$hint = $optional
								/* translators: %s: column name in English */
								? sprintf( __( '(optional, or "%s")', 'dfx-parish-retreat-letters' ), $english )
								/* translators: %s: column name in English */
								: sprintf( __( '(or "%s")', 'dfx-parish-retreat-letters' ), $english );
						} else {
							$hint = $optional ? __( '(optional)', 'dfx-parish-retreat-letters' ) : '';
						}
						?>
					<li><strong><?php echo esc_html( $labels[ $field ] ); ?></strong> <?php echo esc_html( $hint ); ?></li>
					<?php endforeach; ?>
					<li><strong><?php esc_html_e( 'Emergency Contact Relationship', 'dfx-parish-retreat-letters' ); ?></strong> <?php esc_html_e( '(optional)', 'dfx-parish-retreat-letters' ); ?></li>
					<li><strong><?php esc_html_e( 'Invited By', 'dfx-parish-retreat-letters' ); ?></strong> <?php esc_html_e( '(optional)', 'dfx-parish-retreat-letters' ); ?></li>
					<li><strong><?php esc_html_e( 'Incompatibilities', 'dfx-parish-retreat-letters' ); ?></strong> <?php esc_html_e( '(optional)', 'dfx-parish-retreat-letters' ); ?></li>
				</ul>
				<p><?php esc_html_e( 'Additional features:', 'dfx-parish-retreat-letters' ); ?></p>
				<ul>
					<li><?php esc_html_e( 'Column order can be any order', 'dfx-parish-retreat-letters' ); ?></li>
					<li><?php esc_html_e( 'Extra columns are allowed and will be ignored', 'dfx-parish-retreat-letters' ); ?></li>
					<li><?php esc_html_e( 'Date formats supported: YYYY-MM-DD, DD/MM/YYYY, MM/DD/YYYY, DD-MM-YYYY, MM-DD-YYYY, DD.MM.YYYY', 'dfx-parish-retreat-letters' ); ?></li>
					<li><?php esc_html_e( 'Column names can be in English or in the language of the panel', 'dfx-parish-retreat-letters' ); ?></li>
					<li><?php esc_html_e( 'The first row must contain column headers', 'dfx-parish-retreat-letters' ); ?></li>
				</ul>
				<div class="notice notice-warning">
					<p><strong><?php esc_html_e( 'Important Note about Date Formats:', 'dfx-parish-retreat-letters' ); ?></strong></p>
					<p><?php esc_html_e( 'For ambiguous dates like "01/10/2025", the system cannot determine if this means "January 10th" or "October 1st". To avoid confusion:', 'dfx-parish-retreat-letters' ); ?></p>
					<ul>
						<li><?php esc_html_e( 'Use unambiguous formats like YYYY-MM-DD (2025-01-10)', 'dfx-parish-retreat-letters' ); ?></li>
						<li><?php esc_html_e( 'Set your preferred date format below to ensure consistent interpretation', 'dfx-parish-retreat-letters' ); ?></li>
					</ul>
				</div>
			</div>

			<form method="post" enctype="multipart/form-data">
				<?php wp_nonce_field( 'dfxprl_attendants_import' ); ?>
				<table class="form-table">
					<tbody>
						<tr>
							<th scope="row">
								<label for="date_format_preference"><?php esc_html_e( 'Date Format Preference', 'dfx-parish-retreat-letters' ); ?></label>
							</th>
							<td>
								<?php $current_preference = get_option( 'dfxprl_retreat_letters_date_format', 'dmy' ); ?>
								<select id="date_format_preference" name="date_format_preference">
									<option value="dmy" <?php selected( $current_preference, 'dmy' ); ?>><?php esc_html_e( 'DD/MM/YYYY (Day/Month/Year)', 'dfx-parish-retreat-letters' ); ?></option>
									<option value="mdy" <?php selected( $current_preference, 'mdy' ); ?>><?php esc_html_e( 'MM/DD/YYYY (Month/Day/Year)', 'dfx-parish-retreat-letters' ); ?></option>
								</select>
								<p class="description">
									<?php esc_html_e( 'This preference is used to interpret ambiguous dates like "01/10/2025". Unambiguous dates are always parsed correctly regardless of this setting.', 'dfx-parish-retreat-letters' ); ?>
								</p>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="csv_file"><?php esc_html_e( 'CSV File', 'dfx-parish-retreat-letters' ); ?> <span class="description">(<?php esc_html_e( 'required', 'dfx-parish-retreat-letters' ); ?>)</span></label>
							</th>
							<td>
								<input type="file" id="csv_file" name="csv_file" accept=".csv" required>
								<p class="description"><?php esc_html_e( 'Select a CSV file to import. Maximum file size: 2MB.', 'dfx-parish-retreat-letters' ); ?></p>
							</td>
						</tr>
					</tbody>
				</table>

				<p class="submit">
					<input type="submit" name="submit" id="submit" class="button button-primary" value="<?php esc_attr_e( 'Import Attendants', 'dfx-parish-retreat-letters' ); ?>">
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=dfxprl-retreats&action=attendants&retreat_id=' . $retreat->id ) ); ?>" class="button">
						<?php esc_html_e( 'Cancel', 'dfx-parish-retreat-letters' ); ?>
					</a>
				</p>
			</form>

			<?php $this->render_plugin_footer(); ?>
		</div>
		<?php
	}

	/**
	 * AJAX handler for generating message URLs.
	 *
	 * @since 1.2.0
	 */
	public function ajax_generate_message_url() {
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'dfxprl_retreats_nonce' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'dfx-parish-retreat-letters' ) );
		}

		$attendant_id = absint( $_POST['attendant_id'] ?? 0 );
		if ( ! $attendant_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid attendant ID.', 'dfx-parish-retreat-letters' ) ) );
		}

		// Check if attendant exists
		$attendant = $this->attendant_model->get( $attendant_id );
		if ( ! $attendant ) {
			wp_send_json_error( array( 'message' => __( 'Attendant not found.', 'dfx-parish-retreat-letters' ) ) );
		}

		// Check permissions: read-only users can also get the URL, so they can share it
		if ( ! $this->permissions->current_user_can_view_retreat( $attendant->retreat_id ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to access this retreat.', 'dfx-parish-retreat-letters' ) ) );
		}

		// Read-only users never replace an existing URL (that would break the link already shared):
		// they get the current one, and only an attendant without one gets it generated
		if ( ! empty( $attendant->message_url_token ) && $this->permissions->current_user_is_read_only( $attendant->retreat_id ) ) {
			wp_send_json_success( array(
				'message'            => __( 'Message URL generated successfully.', 'dfx-parish-retreat-letters' ),
				'url'                => home_url( '/messages/' . $attendant->message_url_token ),
				'attendant_name'     => $attendant->name ?? '',
				'attendant_surnames' => $attendant->surnames ?? '',
			) );
		}

		// Generate unique token
		$token = $this->security->generate_unique_message_token();

		// Update attendant with token
		global $wpdb;
		$database = DFXPRL_Database::get_instance();
		
		// Direct database query needed for atomic token update with custom table
		// Cache isn't applicable for this security-sensitive operation
		$result = $wpdb->update(
			$database->get_attendants_table(),
			array( 'message_url_token' => $token ),
			array( 'id' => $attendant_id ),
			array( '%s' ),
			array( '%d' )
		);

		if ( $result === false ) {
			wp_send_json_error( array( 'message' => __( 'Failed to generate message URL.', 'dfx-parish-retreat-letters' ) ) );
		}

		$message_url = home_url( '/messages/' . $token );

		wp_send_json_success( array(
			'message' => __( 'Message URL generated successfully.', 'dfx-parish-retreat-letters' ),
			'url' => $message_url,
			'attendant_name' => $attendant->name ?? '',
			'attendant_surnames' => $attendant->surnames ?? ''
		) );
	}

	/**
	 * Display the messages list page.
	 *
	 * @since 1.2.0
	 */
	public function messages_list_page() {
		// Get query parameters
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- URL parameters for list filtering and sorting
		$search = sanitize_text_field( wp_unslash( $_GET['s'] ?? '' ) );
		$retreat_id = absint( $_GET['retreat_id'] ?? 0 );
		$attendant_id = absint( $_GET['attendant_id'] ?? 0 );
		$message_type = sanitize_text_field( wp_unslash( $_GET['message_type'] ?? '' ) );
		$page_num = max( 1, absint( $_GET['paged'] ?? 1 ) );
		$orderby = sanitize_text_field( wp_unslash( $_GET['orderby'] ?? 'submitted_at' ) );
		$order   = sanitize_text_field( wp_unslash( $_GET['order'] ?? 'DESC' ) );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		$per_page = 100;

		// Messages can only be accessed through attendants - redirect if no attendant_id
		if ( ! $attendant_id ) {
			wp_safe_redirect( admin_url( 'admin.php?page=dfxprl-retreats' ) );
			exit;
		}

		// Get attendant info for breadcrumb and validation
		$attendant = $this->attendant_model->get( $attendant_id );
		if ( ! $attendant ) {
			wp_safe_redirect( admin_url( 'admin.php?page=dfxprl-retreats' ) );
			exit;
		}

		// Only the retreat's managers and message managers can see its letters (never read-only users)
		if ( ! $this->permissions->current_user_can_manage_messages( $attendant->retreat_id ) ) {
			wp_die( esc_html__( 'You do not have permission to access the messages of this retreat.', 'dfx-parish-retreat-letters' ) );
		}

		// Get messages with metadata
		$args = array(
			'search'       => $search,
			'message_type' => $message_type,
			'per_page'     => $per_page,
			'page'         => $page_num,
			'orderby'      => $orderby,
			'order'        => $order,
		);

		$messages = $this->message_model->get_by_attendant( $attendant_id, $args );
		$total_items = $this->message_model->get_count_by_attendant( $attendant_id, $args );
		$total_pages = ceil( $total_items / $per_page );

		$this->render_messages_list_page( $messages, array(), $search, 0, $attendant_id, $message_type, $page_num, $total_pages, $total_items, $attendant, $orderby, $order );
	}

	/**
	 * Render the messages list page.
	 *
	 * @since 1.2.0
	 * @param array  $messages     Array of message objects.
	 * @param array  $retreats     Array of retreat objects for filter.
	 * @param string $search       Current search term.
	 * @param int    $retreat_id   Current retreat filter.
	 * @param int    $attendant_id Current attendant filter.
	 * @param string $message_type Current message type filter.
	 * @param int    $page_num     Current page number.
	 * @param int    $total_pages  Total number of pages.
	 * @param int    $total_items  Total number of items.
	 * @param object $attendant    Attendant object if filtering by attendant.
	 * @param string $orderby      Column to order by.
	 * @param string $order        Sort direction (ASC or DESC).
	 */
	private function render_messages_list_page( $messages, $retreats, $search, $retreat_id, $attendant_id, $message_type, $page_num, $total_pages, $total_items, $attendant = null, $orderby = 'submitted_at', $order = 'DESC' ) {
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline">
				<?php
				if ( $attendant ) {
					printf(
						/* translators: %s: Attendant name */
						esc_html__( 'Messages for %s', 'dfx-parish-retreat-letters' ),
						esc_html( $attendant->name . ' ' . $attendant->surnames )
					);
				} else {
					esc_html_e( 'Confidential Messages', 'dfx-parish-retreat-letters' );
				}
				?>
			</h1>
			<hr class="wp-header-end">

			<?php if ( $attendant ) : ?>
				<?php
				// Get retreat information for breadcrumb
				$retreat = $this->retreat_model->get( $attendant->retreat_id );
				?>
				<!-- Breadcrumb -->
				<p class="description">
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=dfxprl-retreats' ) ); ?>"><?php esc_html_e( 'Retreats', 'dfx-parish-retreat-letters' ); ?></a>
					<?php if ( $retreat ) : ?>
						&gt; <a href="<?php echo esc_url( admin_url( 'admin.php?page=dfxprl-retreats&action=attendants&retreat_id=' . $retreat->id ) ); ?>"><?php echo esc_html( $retreat->name ); ?></a>
					<?php endif; ?>
					&gt; <?php echo esc_html( $attendant->name . ' ' . $attendant->surnames ); ?>
				</p>
			<?php endif; ?>

			<?php $this->display_admin_notices(); ?>

			<!-- Security Notice -->
			<div class="notice notice-warning">
				<p><strong><?php esc_html_e( 'Security Notice:', 'dfx-parish-retreat-letters' ); ?></strong> <?php esc_html_e( 'Message content is encrypted and can only be viewed when printed. This page shows metadata only for privacy and security compliance.', 'dfx-parish-retreat-letters' ); ?></p>
			</div>

			<?php
			// Letters of withdrawn attendants can be returned to their senders by email
			$can_return_letters = $attendant && DFXPRL_Attendant::is_withdrawn( $attendant ) && $this->permissions->current_user_can_manage_messages( $attendant->retreat_id );
			$returnable_count = $can_return_letters ? ( ( new DFXPRL_LetterReturn() )->get_returnable_counts( array( $attendant->id ) )[ (int) $attendant->id ] ?? 0 ) : 0;
			?>
			<?php if ( $can_return_letters ) : ?>
				<div class="notice notice-info dfxprl-return-letters-notice">
					<p>
						<?php esc_html_e( 'This attendant has been withdrawn. You can return by email the letters whose sender gave their address; once returned, they are deleted from the system.', 'dfx-parish-retreat-letters' ); ?>
						<?php if ( $returnable_count > 1 ) : ?>
							<button type="button" class="button button-primary dfxprl-return-all-letters" style="margin-left: 8px;">
								<?php
								printf(
									/* translators: %d: number of letters that can be returned */
									esc_html__( 'Return all by email (%d)', 'dfx-parish-retreat-letters' ),
									(int) $returnable_count
								);
								?>
							</button>
						<?php endif; ?>
					</p>
				</div>
			<?php endif; ?>

			<!-- Filters -->
			<form method="get" action="">
				<input type="hidden" name="page" value="dfxprl-messages">
				<input type="hidden" name="attendant_id" value="<?php echo esc_attr( $attendant_id ); ?>">

				<div class="tablenav top">
					<div class="alignleft actions">
						<select name="message_type">
							<option value=""><?php esc_html_e( 'All Types', 'dfx-parish-retreat-letters' ); ?></option>
							<option value="text" <?php selected( $message_type, 'text' ); ?>><?php esc_html_e( 'Text Messages', 'dfx-parish-retreat-letters' ); ?></option>
							<option value="file" <?php selected( $message_type, 'file' ); ?>><?php esc_html_e( 'Messages with Files', 'dfx-parish-retreat-letters' ); ?></option>
						</select>

						<input type="submit" class="button" value="<?php esc_attr_e( 'Filter', 'dfx-parish-retreat-letters' ); ?>">
					</div>

					<p class="search-box">
						<label class="screen-reader-text" for="message-search-input"><?php esc_html_e( 'Search Messages:', 'dfx-parish-retreat-letters' ); ?></label>
						<input type="search" id="message-search-input" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search by sender...', 'dfx-parish-retreat-letters' ); ?>">
						<input type="submit" id="search-submit" class="button" value="<?php esc_attr_e( 'Search Messages', 'dfx-parish-retreat-letters' ); ?>">
					</p>
				</div>
			</form>

			<form method="post" action="">
				<?php wp_nonce_field( 'dfxprl_messages_action' ); ?>
				<div class="tablenav top">
					<div class="alignleft actions">
						<p><?php
						/* translators: %d: number of messages */
						printf( esc_html__( 'Total messages: %d', 'dfx-parish-retreat-letters' ), esc_html( $total_items ) ); ?></p>
					</div>
					<?php if ( $total_pages > 1 ) : ?>
						<div class="tablenav-pages">
							<?php
							echo paginate_links( array( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
								'base'    => add_query_arg( 'paged', '%#%' ),
								'format'  => '',
								'current' => $page_num,
								'total'   => $total_pages,
							) );
							?>
						</div>
					<?php endif; ?>
				</div>

				<?php
				$msg_sort_url = function( $column ) use ( $attendant_id, $message_type, $search, $orderby, $order ) {
					$new_order = ( $orderby === $column && $order === 'ASC' ) ? 'DESC' : 'ASC';
					$params = array(
						'page'         => 'dfxprl-messages',
						'attendant_id' => $attendant_id,
						'orderby'      => $column,
						'order'        => $new_order,
					);
					if ( ! empty( $search ) ) {
						$params['s'] = $search;
					}
					if ( ! empty( $message_type ) ) {
						$params['message_type'] = $message_type;
					}
					return add_query_arg( $params, admin_url( 'admin.php' ) );
				};
				?>
				<div class="dfxprl-mobile-sort">
					<label for="dfxprl-msg-sort-select"><?php esc_html_e( 'Sort by:', 'dfx-parish-retreat-letters' ); ?></label>
					<select id="dfxprl-msg-sort-select" onchange="if(this.value) window.location=this.value;">
						<option value=""><?php esc_html_e( 'Select...', 'dfx-parish-retreat-letters' ); ?></option>
						<option value="<?php echo esc_url( $msg_sort_url( 'sender_name' ) ); ?>" <?php selected( $orderby, 'sender_name' ); ?>><?php esc_html_e( 'From', 'dfx-parish-retreat-letters' ); ?> <?php echo $orderby === 'sender_name' ? esc_html( $order === 'ASC' ? '↑' : '↓' ) : ''; ?></option>
						<option value="<?php echo esc_url( $msg_sort_url( 'message_type' ) ); ?>" <?php selected( $orderby, 'message_type' ); ?>><?php esc_html_e( 'Type', 'dfx-parish-retreat-letters' ); ?> <?php echo $orderby === 'message_type' ? esc_html( $order === 'ASC' ? '↑' : '↓' ) : ''; ?></option>
						<option value="<?php echo esc_url( $msg_sort_url( 'submitted_at' ) ); ?>" <?php selected( $orderby, 'submitted_at' ); ?>><?php esc_html_e( 'Submitted', 'dfx-parish-retreat-letters' ); ?> <?php echo $orderby === 'submitted_at' ? esc_html( $order === 'ASC' ? '↑' : '↓' ) : ''; ?></option>
						<option value="<?php echo esc_url( $msg_sort_url( 'print_count' ) ); ?>" <?php selected( $orderby, 'print_count' ); ?>><?php esc_html_e( 'Print Status', 'dfx-parish-retreat-letters' ); ?> <?php echo $orderby === 'print_count' ? esc_html( $order === 'ASC' ? '↑' : '↓' ) : ''; ?></option>
					</select>
				</div>

				<table class="wp-list-table widefat fixed striped">
					<thead>
						<tr>
							<th scope="col" class="manage-column <?php echo $orderby === 'sender_name' ? 'sorted' : 'sortable'; ?> <?php echo $orderby === 'sender_name' ? esc_attr( strtolower( $order ) ) : 'desc'; ?>">
								<a href="<?php echo esc_url( $msg_sort_url( 'sender_name' ) ); ?>">
									<span><?php esc_html_e( 'From', 'dfx-parish-retreat-letters' ); ?></span>
									<span class="sorting-indicators"><span class="sorting-indicator asc" aria-hidden="true"></span><span class="sorting-indicator desc" aria-hidden="true"></span></span>
								</a>
							</th>
							<th scope="col" class="manage-column <?php echo $orderby === 'message_type' ? 'sorted' : 'sortable'; ?> <?php echo $orderby === 'message_type' ? esc_attr( strtolower( $order ) ) : 'desc'; ?>">
								<a href="<?php echo esc_url( $msg_sort_url( 'message_type' ) ); ?>">
									<span><?php esc_html_e( 'Type', 'dfx-parish-retreat-letters' ); ?></span>
									<span class="sorting-indicators"><span class="sorting-indicator asc" aria-hidden="true"></span><span class="sorting-indicator desc" aria-hidden="true"></span></span>
								</a>
							</th>
							<th scope="col" class="manage-column <?php echo $orderby === 'submitted_at' ? 'sorted' : 'sortable'; ?> <?php echo $orderby === 'submitted_at' ? esc_attr( strtolower( $order ) ) : 'desc'; ?>">
								<a href="<?php echo esc_url( $msg_sort_url( 'submitted_at' ) ); ?>">
									<span><?php esc_html_e( 'Submitted', 'dfx-parish-retreat-letters' ); ?></span>
									<span class="sorting-indicators"><span class="sorting-indicator asc" aria-hidden="true"></span><span class="sorting-indicator desc" aria-hidden="true"></span></span>
								</a>
							</th>
							<th scope="col" class="manage-column <?php echo $orderby === 'print_count' ? 'sorted' : 'sortable'; ?> <?php echo $orderby === 'print_count' ? esc_attr( strtolower( $order ) ) : 'asc'; ?>">
								<a href="<?php echo esc_url( $msg_sort_url( 'print_count' ) ); ?>">
									<span><?php esc_html_e( 'Print Status', 'dfx-parish-retreat-letters' ); ?></span>
									<span class="sorting-indicators"><span class="sorting-indicator asc" aria-hidden="true"></span><span class="sorting-indicator desc" aria-hidden="true"></span></span>
								</a>
							</th>
							<th scope="col" class="manage-column"><?php esc_html_e( 'Actions', 'dfx-parish-retreat-letters' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php if ( ! empty( $messages ) ) : ?>
							<?php foreach ( $messages as $message ) : ?>
								<tr>
									<?php $sender_email = $this->message_model->get_sender_email( $message ); ?>
									<td data-colname="<?php esc_attr_e( 'From', 'dfx-parish-retreat-letters' ); ?>">
										<?php echo esc_html( $message->sender_name ?: __( 'Anonymous', 'dfx-parish-retreat-letters' ) ); ?>
										<?php if ( '' !== $sender_email ) : ?>
											<br><a href="mailto:<?php echo esc_attr( $sender_email ); ?>" class="description"><?php echo esc_html( $sender_email ); ?></a>
										<?php endif; ?>
									</td>
									<td data-colname="<?php esc_attr_e( 'Type', 'dfx-parish-retreat-letters' ); ?>">
										<?php if ( $message->message_type === 'text' ) : ?>
											<span class="dashicons dashicons-text" title="<?php esc_attr_e( 'Text Message', 'dfx-parish-retreat-letters' ); ?>"></span>
											<?php esc_html_e( 'Text', 'dfx-parish-retreat-letters' ); ?>
										<?php else : ?>
											<span class="dashicons dashicons-paperclip" title="<?php esc_attr_e( 'Message with Files', 'dfx-parish-retreat-letters' ); ?>"></span>
											<?php esc_html_e( 'Files', 'dfx-parish-retreat-letters' ); ?>
											<?php if ( $message->file_count > 0 ) : ?>
												(<?php echo esc_html( $message->file_count ); ?>)
											<?php endif; ?>
										<?php endif; ?>
									</td>
									<td data-colname="<?php esc_attr_e( 'Submitted', 'dfx-parish-retreat-letters' ); ?>">
										<?php echo esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $message->submitted_at ) ) ); ?>
									</td>
									<td data-colname="<?php esc_attr_e( 'Print Status', 'dfx-parish-retreat-letters' ); ?>" class="dfxprl-print-status-cell">
										<?php
										echo $this->render_print_status_cell( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
											(int) $message->id,
											(int) $message->print_count,
											$message->first_printed_at
										);
										?>
									</td>
									<td data-colname="<?php esc_attr_e( 'Actions', 'dfx-parish-retreat-letters' ); ?>">
										<button type="button" class="button button-small button-primary dfxprl-print-message" data-message-id="<?php echo esc_attr( $message->id ); ?>">
											<?php esc_html_e( 'Print', 'dfx-parish-retreat-letters' ); ?>
										</button>

										<?php
										// Check if user can delete messages for this retreat
										$can_delete = false;
										if ( $attendant ) {
											// Message managers and retreat managers can delete messages
											$can_delete = $this->permissions->current_user_can_manage_messages( $attendant->retreat_id );
										} else {
											// If no specific attendant, we need to check the message's attendant retreat
											// For now, allow plugin administrators to delete any message
											$can_delete = $this->permissions->current_user_can_manage_plugin();
										}
										?>

										<?php if ( $can_return_letters ) : ?>
											<?php if ( '' !== $sender_email ) : ?>
												<button type="button" class="button button-small dfxprl-return-letter" data-message-id="<?php echo esc_attr( $message->id ); ?>" data-email="<?php echo esc_attr( $sender_email ); ?>" data-attendant="<?php echo esc_attr( trim( $attendant->name . ' ' . $attendant->surnames ) ); ?>">
													<?php esc_html_e( 'Return by email', 'dfx-parish-retreat-letters' ); ?>
												</button>
											<?php else : ?>
												<span class="description"><?php esc_html_e( 'No email: cannot be returned', 'dfx-parish-retreat-letters' ); ?></span>
											<?php endif; ?>
										<?php endif; ?>

										<?php if ( $can_delete ) : ?>
											<button type="button" class="button button-small button-link-delete dfxprl-delete-message" data-message-id="<?php echo esc_attr( $message->id ); ?>">
												<?php esc_html_e( 'Delete', 'dfx-parish-retreat-letters' ); ?>
											</button>
										<?php endif; ?>
									</td>
								</tr>
							<?php endforeach; ?>
						<?php else : ?>
							<tr>
								<td colspan="5">
									<?php if ( $search || $retreat_id || $message_type ) : ?>
										<?php esc_html_e( 'No messages found for your search/filter criteria.', 'dfx-parish-retreat-letters' ); ?>
									<?php else : ?>
										<?php esc_html_e( 'No confidential messages have been received yet.', 'dfx-parish-retreat-letters' ); ?>
									<?php endif; ?>
								</td>
							</tr>
						<?php endif; ?>
					</tbody>
				</table>

				<?php if ( $total_pages > 1 ) : ?>
					<div class="notice notice-info inline" style="margin: 15px 0; padding: 10px;">
						<p>
							<strong><?php esc_html_e( 'Note:', 'dfx-parish-retreat-letters' ); ?></strong>
							<?php
							printf(
								/* translators: %1$d: current page, %2$d: total pages, %3$d: items per page */
								esc_html__( 'Showing page %1$d of %2$d. There are more messages available. Use the pagination controls above to view all %3$d messages per page.', 'dfx-parish-retreat-letters' ),
								esc_html( $page_num ),
								esc_html( $total_pages ),
								100
							);
							?>
						</p>
					</div>
				<?php endif; ?>
			</form>

			<?php $this->render_plugin_footer(); ?>
		</div>
		<?php
	}

	/**
	 * Handle message list page actions.
	 *
	 * @since 1.2.0
	 */
	private function handle_message_list_actions() {
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ?? '' ) ), 'dfxprl_messages_action' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'dfx-parish-retreat-letters' ) );
		}

		$action = sanitize_text_field( wp_unslash( $_POST['action'] ?? '' ) );
		$message_id = absint( $_POST['message_id'] ?? 0 );

		if ( $action === 'delete' && $message_id ) {
			$message = $this->message_model->get( $message_id );
			if ( ! $message || ! $this->permissions->current_user_can_manage_messages( $message->retreat_id ) ) {
				wp_die( esc_html__( 'You do not have permission to delete messages for this retreat.', 'dfx-parish-retreat-letters' ) );
			}
			if ( $this->message_model->delete( $message_id ) ) {
				$this->add_admin_notice( __( 'Message deleted successfully.', 'dfx-parish-retreat-letters' ), 'success' );
			} else {
				$this->add_admin_notice( __( 'Error deleting message.', 'dfx-parish-retreat-letters' ), 'error' );
			}
		}
	}

	/**
	 * AJAX handler for printing messages.
	 *
	 * @since 1.2.0
	 */
	public function ajax_print_message() {
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'dfxprl_retreats_nonce' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'dfx-parish-retreat-letters' ) );
		}

		$message_id = absint( $_POST['message_id'] ?? 0 );
		if ( ! $message_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid message ID.', 'dfx-parish-retreat-letters' ) ) );
		}

		$this->require_message_access( $message_id );

		// Generate a secure token for the print URL
		$print_token = wp_generate_password( 32, false );

		// Store the print token temporarily (valid for 5 minutes)
		set_transient( 'dfxprl_print_token_' . $print_token, $message_id, 5 * MINUTE_IN_SECONDS );

		// Log the print operation
		$this->print_log_model->log_print( $message_id, get_current_user_id() );

		// Build refreshed print-status cell so the UI reflects this print without a reload.
		$print_count       = $this->print_log_model->get_print_count( $message_id );
		$first_printed_at  = $this->print_log_model->get_first_print_date( $message_id );
		$print_status_html = $this->render_print_status_cell( $message_id, $print_count, $first_printed_at );

		// Return the print URL - use clean URL instead of admin interface
		$print_url = home_url( '/print/' . $print_token );
		wp_send_json_success( array(
			'print_url'         => $print_url,
			'message_id'        => $message_id,
			'print_status_html' => $print_status_html,
			'print_count'       => $print_count,
		) );
	}

	/**
	 * Stop an AJAX request unless the current user can manage the messages of the message's retreat.
	 *
	 * Read-only users never get past this check.
	 *
	 * @since 26.11.08
	 * @param int $message_id Message ID.
	 */
	private function require_message_access( $message_id ) {
		$message = $this->message_model->get( $message_id );
		if ( ! $message ) {
			wp_send_json_error( array( 'message' => __( 'Message not found.', 'dfx-parish-retreat-letters' ) ) );
		}

		if ( ! $this->permissions->current_user_can_manage_messages( $message->retreat_id ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to access the messages of this retreat.', 'dfx-parish-retreat-letters' ) ) );
		}
	}

	/**
	 * Render the print-status table cell content for a message.
	 *
	 * @since 26.05.13
	 * @param int         $message_id       Message ID (used for the print-log link).
	 * @param int         $print_count      How many times the message has been printed.
	 * @param string|null $first_printed_at Date of the first print, or null if never printed.
	 * @return string Rendered HTML for the cell content (without the wrapping <td>).
	 */
	private function render_print_status_cell( $message_id, $print_count, $first_printed_at ) {
		$message_id  = (int) $message_id;
		$print_count = (int) $print_count;

		ob_start();
		if ( $print_count > 0 ) :
			?>
			<span class="dashicons dashicons-yes-alt" style="color: #46b450;" title="<?php esc_attr_e( 'Printed', 'dfx-parish-retreat-letters' ); ?>"></span>
			<a href="#" class="dfxprl-view-print-log" data-message-id="<?php echo esc_attr( $message_id ); ?>" style="text-decoration: none;">
				<?php
				printf(
					/* translators: %1$d: Print count, %2$s: First print date */
					esc_html( _n(
						'Printed %1$d time, first: %2$s.',
						'Printed %1$d times, first: %2$s.',
						$print_count,
						'dfx-parish-retreat-letters'
					) ),
					esc_html( $print_count ),
					esc_html( date_i18n(
						get_option( 'date_format' ) . ' ' . get_option( 'time_format' ),
						strtotime( $first_printed_at )
					) )
				);
				?>
			</a>
			<small style="display: block; margin-top: 2px; color: #666;">
				<?php esc_html_e( 'Click to view print history', 'dfx-parish-retreat-letters' ); ?>
			</small>
			<?php
		else :
			?>
			<span class="dashicons dashicons-warning" style="color: #dba617;" title="<?php esc_attr_e( 'Not Printed', 'dfx-parish-retreat-letters' ); ?>"></span>
			<?php esc_html_e( 'Not printed', 'dfx-parish-retreat-letters' ); ?>
			<?php
		endif;
		return ob_get_clean();
	}

	/**
	 * AJAX handler for downloading files.
	 *
	 * @since 1.2.0
	 */
	public function ajax_download_file() {
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'dfxprl_retreats_nonce' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'dfx-parish-retreat-letters' ) );
		}

		$file_id = absint( $_POST['file_id'] ?? 0 );
		if ( ! $file_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid file ID.', 'dfx-parish-retreat-letters' ) ) );
		}

		// Serve the file (this will exit)
		$this->file_model->serve_file( $file_id, get_current_user_id() );

		// If we get here, file serving failed
		wp_send_json_error( array( 'message' => __( 'File not found or access denied.', 'dfx-parish-retreat-letters' ) ) );
	}

	/**
	 * AJAX handler for deleting messages.
	 *
	 * @since 1.2.0
	 */
	public function ajax_delete_message() {
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'dfxprl_retreats_nonce' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'dfx-parish-retreat-letters' ) );
		}

		$message_id = absint( $_POST['message_id'] ?? 0 );
		if ( ! $message_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid message ID.', 'dfx-parish-retreat-letters' ) ) );
		}

		// Get message to check permissions
		$message = $this->message_model->get( $message_id );
		if ( ! $message ) {
			wp_send_json_error( array( 'message' => __( 'Message not found.', 'dfx-parish-retreat-letters' ) ) );
		}

		// Check if user has permission to delete messages for this retreat
		if ( ! $this->permissions->current_user_can_manage_messages( $message->retreat_id ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to delete messages for this retreat.', 'dfx-parish-retreat-letters' ) ) );
		}

		if ( $this->message_model->delete( $message_id ) ) {
			wp_send_json_success( array( 'message' => __( 'Message deleted successfully.', 'dfx-parish-retreat-letters' ) ) );
		} else {
			wp_send_json_error( array( 'message' => __( 'Error deleting message.', 'dfx-parish-retreat-letters' ) ) );
		}
	}

	/**
	 * Check the request to return a letter and get its message ID.
	 *
	 * Sends a JSON error and stops when the request is not valid or the user cannot manage the retreat's messages.
	 *
	 * @since 1.14.0
	 * @return int Message ID.
	 */
	private function get_returnable_message_id_from_request() {
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'dfxprl_retreats_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'dfx-parish-retreat-letters' ) ) );
		}

		$message_id = absint( $_POST['message_id'] ?? 0 );
		$message = $message_id ? $this->message_model->get( $message_id ) : null;
		if ( ! $message ) {
			wp_send_json_error( array( 'message' => __( 'Message not found.', 'dfx-parish-retreat-letters' ) ) );
		}

		if ( ! $this->permissions->current_user_can_manage_messages( $message->retreat_id ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to manage messages for this retreat.', 'dfx-parish-retreat-letters' ) ) );
		}

		return $message_id;
	}

	/**
	 * AJAX handler that shows the email that would return a letter to its sender.
	 *
	 * @since 1.14.0
	 */
	public function ajax_return_letter_preview() {
		$message_id = $this->get_returnable_message_id_from_request();

		$email = ( new DFXPRL_LetterReturn() )->build( $message_id, false );
		if ( is_wp_error( $email ) ) {
			wp_send_json_error( array( 'message' => $email->get_error_message() ) );
		}

		wp_send_json_success( array(
			'to'          => $email['to'],
			'subject'     => $email['subject'],
			'html'        => $email['html'],
			'attachments' => wp_list_pluck( $email['attachments'], 'filename' ),
			'print_count' => $email['print_count'],
		) );
	}

	/**
	 * AJAX handler that lists the letters of withdrawn attendants that can still be returned.
	 *
	 * @since 26.11.23
	 */
	public function ajax_get_returnable_letters() {
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'dfxprl_retreats_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'dfx-parish-retreat-letters' ) ) );
		}

		$retreat_id   = absint( $_POST['retreat_id'] ?? 0 );
		$attendant_id = absint( $_POST['attendant_id'] ?? 0 );

		if ( $attendant_id ) {
			$attendant  = $this->attendant_model->get( $attendant_id );
			$retreat_id = $attendant ? (int) $attendant->retreat_id : 0;
		}

		if ( ! $retreat_id || ! $this->permissions->current_user_can_manage_messages( $retreat_id ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to manage messages for this retreat.', 'dfx-parish-retreat-letters' ) ) );
		}

		wp_send_json_success( array( 'letters' => ( new DFXPRL_LetterReturn() )->get_returnable_letters( $retreat_id, $attendant_id ) ) );
	}

	/**
	 * Stop (with a JSON error) unless returning every pending letter has been tried and failed.
	 *
	 * @since 26.11.23
	 * @param int $retreat_id   Retreat ID.
	 * @param int $attendant_id Attendant ID, or 0 for every withdrawn attendant of the retreat.
	 */
	private function check_letters_can_be_deleted_without_return( $retreat_id, $attendant_id = 0 ) {
		if ( ( new DFXPRL_LetterReturn() )->get_untried_count( $retreat_id, $attendant_id ) > 0 ) {
			wp_send_json_error( array( 'message' => __( 'Letters can only be deleted without being returned after trying to return them has failed. Return the letters by email first.', 'dfx-parish-retreat-letters' ) ) );
		}
	}

	/**
	 * Record in the audit log that letters were deleted without being returned to their senders.
	 *
	 * @since 26.11.23
	 * @param int $retreat_id    Retreat ID.
	 * @param int $letters_count Number of letters that could still have been returned.
	 * @param int $attendant_id  Attendant ID, or 0 when the whole retreat is emptied.
	 */
	private function log_letters_deleted_without_return( $retreat_id, $letters_count, $attendant_id = 0 ) {
		if ( ! class_exists( 'DFXPRL_GDPR' ) ) {
			return;
		}
		$data = array(
			'retreat_id'    => (int) $retreat_id,
			'letters_count' => (int) $letters_count,
		);
		if ( $attendant_id ) {
			$data['attendant_id'] = (int) $attendant_id;
		}
		DFXPRL_GDPR::get_instance()->log_audit_event( 'letters_deleted_without_return', $data );
	}

	/**
	 * AJAX handler that returns a letter to its sender by email and then deletes it.
	 *
	 * @since 1.14.0
	 */
	public function ajax_return_letter() {
		$message_id = $this->get_returnable_message_id_from_request();

		$result = ( new DFXPRL_LetterReturn() )->send( $message_id );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		$text = sprintf(
			/* translators: %s: email address */
			__( 'Letter returned to %s and deleted from the system.', 'dfx-parish-retreat-letters' ),
			$result['to']
		);
		if ( $result['print_count'] > 0 ) {
			$text .= ' ' . __( 'Remember to destroy the printed copy.', 'dfx-parish-retreat-letters' );
		}

		wp_send_json_success( array( 'message' => $text ) );
	}

	/**
	 * AJAX handler for getting message print log.
	 *
	 * @since 1.2.1
	 */
	public function ajax_get_print_log() {
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'dfxprl_retreats_nonce' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'dfx-parish-retreat-letters' ) );
		}

		$message_id = absint( $_POST['message_id'] ?? 0 );
		if ( ! $message_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid message ID.', 'dfx-parish-retreat-letters' ) ) );
		}

		$this->require_message_access( $message_id );

		// Get print logs for this message
		$print_log_model = new DFXPRL_PrintLog();
		$print_logs = $print_log_model->get_by_message( $message_id, array( 'per_page' => 100 ) );

		// Format the data for display
		$formatted_logs = array();
		foreach ( $print_logs as $log ) {
			$formatted_logs[] = array(
				'user_name' => $log->display_name ?: $log->user_login ?: __( 'Unknown User', 'dfx-parish-retreat-letters' ),
				'printed_at' => date_i18n(
					get_option( 'date_format' ) . ' ' . get_option( 'time_format' ),
					strtotime( $log->printed_at )
				),
				'ip_address' => $log->ip_address,
			);
		}

		wp_send_json_success( array(
			'logs' => $formatted_logs,
			'total_count' => count( $formatted_logs )
		) );
	}

	/**
	 * AJAX handler for searching users.
	 *
	 * @since 1.3.0
	 */
	public function ajax_search_users() {
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'dfxprl_retreats_nonce' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'dfx-parish-retreat-letters' ) );
		}

		$retreat_id = absint( $_POST['retreat_id'] ?? 0 );
		if ( ! $retreat_id || ! $this->permissions->user_can_delegate_permissions( get_current_user_id(), $retreat_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'dfx-parish-retreat-letters' ) ) );
		}

		$search_term = sanitize_text_field( wp_unslash( $_POST['search'] ?? '' ) );
		if ( strlen( $search_term ) < 2 ) {
			wp_send_json_error( array( 'message' => __( 'Search term must be at least 2 characters.', 'dfx-parish-retreat-letters' ) ) );
		}

		// Search users by username, email, or display name
		$users = get_users( array(
			'search'         => '*' . esc_attr( $search_term ) . '*',
			'search_columns' => array( 'user_login', 'user_email', 'display_name' ),
			'number'         => 10,
			'fields'         => array( 'ID', 'user_login', 'user_email', 'display_name' ),
		) );

		$results = array();
		foreach ( $users as $user ) {
			// Skip users who already have permissions for this retreat
			if ( $this->permissions->user_has_retreat_permission( $user->ID, $retreat_id, 'manager' ) ||
				 $this->permissions->user_has_retreat_permission( $user->ID, $retreat_id, 'message_manager' ) ||
				 $this->permissions->user_has_retreat_permission( $user->ID, $retreat_id, 'read_only' ) ) {
				continue;
			}

			$results[] = array(
				'id'           => $user->ID,
				'username'     => $user->user_login,
				'email'        => $user->user_email,
				'display_name' => $user->display_name ?: $user->user_login,
			);
		}

		wp_send_json_success( array( 'users' => $results ) );
	}

	/**
	 * AJAX handler for granting permissions.
	 *
	 * @since 1.3.0
	 */
	public function ajax_grant_permission() {
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'dfxprl_retreats_nonce' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'dfx-parish-retreat-letters' ) );
		}

		$retreat_id = absint( $_POST['retreat_id'] ?? 0 );
		$user_id = absint( $_POST['user_id'] ?? 0 );
		$permission_level = sanitize_text_field( wp_unslash( $_POST['permission_level'] ?? '' ) );

		if ( ! $retreat_id || ! $user_id || ! DFXPRL_Permissions::is_valid_permission_level( $permission_level ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid parameters.', 'dfx-parish-retreat-letters' ) ) );
		}

		if ( ! $this->permissions->user_can_delegate_permissions( get_current_user_id(), $retreat_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'dfx-parish-retreat-letters' ) ) );
		}

		$result = $this->permissions->grant_permission( $user_id, $retreat_id, $permission_level, get_current_user_id() );

		if ( $result ) {
			$user = get_user_by( 'id', $user_id );
			$permission_name = DFXPRL_Permissions::get_permission_level_label( $permission_level );

			wp_send_json_success( array(
				'message' => sprintf(
					/* translators: %1$s: user's display name, %2$s: permission level name */
					__( 'Permission granted to %1$s as %2$s.', 'dfx-parish-retreat-letters' ),
					$user->display_name,
					$permission_name
				),
				'user' => array(
					'id'           => $user->ID,
					'display_name' => $user->display_name,
					'email'        => $user->user_email,
					'permission'   => $permission_level,
				),
			) );
		} else {
			wp_send_json_error( array( 'message' => __( 'Failed to grant permission.', 'dfx-parish-retreat-letters' ) ) );
		}
	}

	/**
	 * AJAX handler for revoking permissions.
	 *
	 * @since 1.3.0
	 */
	public function ajax_revoke_permission() {
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'dfxprl_retreats_nonce' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'dfx-parish-retreat-letters' ) );
		}

		$retreat_id = absint( $_POST['retreat_id'] ?? 0 );
		$user_id = absint( $_POST['user_id'] ?? 0 );
		$permission_level = sanitize_text_field( wp_unslash( $_POST['permission_level'] ?? '' ) );

		if ( ! $retreat_id || ! $user_id || ! DFXPRL_Permissions::is_valid_permission_level( $permission_level ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid parameters.', 'dfx-parish-retreat-letters' ) ) );
		}

		if ( ! $this->permissions->user_can_delegate_permissions( get_current_user_id(), $retreat_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'dfx-parish-retreat-letters' ) ) );
		}

		// Prevent users from revoking their own permissions
		if ( $user_id === get_current_user_id() ) {
			wp_send_json_error( array( 'message' => __( 'You cannot revoke your own permissions.', 'dfx-parish-retreat-letters' ) ) );
		}

		$result = $this->permissions->revoke_permission( $user_id, $retreat_id, $permission_level, get_current_user_id() );

		if ( $result ) {
			$user = get_user_by( 'id', $user_id );
			wp_send_json_success( array(
				'message' => sprintf(
					/* translators: %s: user's display name */
					__( 'Permission revoked from %s.', 'dfx-parish-retreat-letters' ),
					$user->display_name
				),
			) );
		} else {
			wp_send_json_error( array( 'message' => __( 'Failed to revoke permission.', 'dfx-parish-retreat-letters' ) ) );
		}
	}

	/**
	 * AJAX handler for changing the access level of a user already assigned to a retreat.
	 *
	 * @since 26.11.12
	 */
	public function ajax_change_permission_level() {
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'dfxprl_retreats_nonce' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'dfx-parish-retreat-letters' ) );
		}

		$retreat_id = absint( $_POST['retreat_id'] ?? 0 );
		$user_id = absint( $_POST['user_id'] ?? 0 );
		$permission_level = sanitize_text_field( wp_unslash( $_POST['permission_level'] ?? '' ) );

		if ( ! $retreat_id || ! $user_id || ! DFXPRL_Permissions::is_valid_permission_level( $permission_level ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid parameters.', 'dfx-parish-retreat-letters' ) ) );
		}

		$current_user_id = get_current_user_id();
		if ( ! $this->permissions->user_can_delegate_permissions( $current_user_id, $retreat_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'dfx-parish-retreat-letters' ) ) );
		}

		if ( $user_id === $current_user_id ) {
			wp_send_json_error( array( 'message' => __( 'You cannot change your own access level.', 'dfx-parish-retreat-letters' ) ) );
		}

		if ( ! $this->permissions->user_can_change_permission_level( $current_user_id, $user_id, $retreat_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Only a plugin administrator can change the access level of another retreat manager.', 'dfx-parish-retreat-letters' ) ) );
		}

		$user = get_user_by( 'id', $user_id );
		if ( ! $user || ! $this->permissions->get_user_retreat_levels( $user_id, $retreat_id ) ) {
			wp_send_json_error( array( 'message' => __( 'This user has no access to this retreat.', 'dfx-parish-retreat-letters' ) ) );
		}

		if ( ! $this->permissions->change_permission_level( $user_id, $retreat_id, $permission_level, $current_user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Failed to change the access level. Please try again.', 'dfx-parish-retreat-letters' ) ) );
		}

		wp_send_json_success( array(
			'message' => sprintf(
				/* translators: %1$s: user's display name, %2$s: permission level name */
				__( '%1$s is now %2$s.', 'dfx-parish-retreat-letters' ),
				$user->display_name,
				DFXPRL_Permissions::get_permission_level_label( $permission_level )
			),
		) );
	}

	/**
	 * AJAX handler for sending invitations.
	 *
	 * @since 1.3.0
	 */
	public function ajax_send_invitation() {
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'dfxprl_retreats_nonce' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'dfx-parish-retreat-letters' ) );
		}

		$retreat_id = absint( $_POST['retreat_id'] ?? 0 );
		$email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
		$name = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
		$permission_level = sanitize_text_field( wp_unslash( $_POST['permission_level'] ?? '' ) );

		if ( ! $retreat_id || ! $email || ! $name || ! DFXPRL_Permissions::is_valid_permission_level( $permission_level ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid parameters.', 'dfx-parish-retreat-letters' ) ) );
		}

		if ( ! $this->permissions->user_can_delegate_permissions( get_current_user_id(), $retreat_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'dfx-parish-retreat-letters' ) ) );
		}

		$invitations = DFXPRL_Invitations::get_instance();
		$result = $invitations->send_invitation( $retreat_id, $email, $name, $permission_level, get_current_user_id() );

		if ( $result['success'] ) {
			wp_send_json_success( array( 'message' => $result['message'] ) );
		} else {
			wp_send_json_error( array( 'message' => $result['message'] ) );
		}
	}

	/**
	 * AJAX handler for cancelling invitations.
	 *
	 * @since 1.3.0
	 */
	public function ajax_cancel_invitation() {
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'dfxprl_retreats_nonce' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'dfx-parish-retreat-letters' ) );
		}

		$invitation_id = absint( $_POST['invitation_id'] ?? 0 );
		$retreat_id = absint( $_POST['retreat_id'] ?? 0 );

		if ( ! $invitation_id || ! $retreat_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid parameters.', 'dfx-parish-retreat-letters' ) ) );
		}

		if ( ! $this->permissions->user_can_delegate_permissions( get_current_user_id(), $retreat_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'dfx-parish-retreat-letters' ) ) );
		}

		$invitations = DFXPRL_Invitations::get_instance();
		$result = $invitations->cancel_invitation( $invitation_id, get_current_user_id() );

		if ( $result ) {
			wp_send_json_success( array( 'message' => __( 'Invitation cancelled successfully.', 'dfx-parish-retreat-letters' ) ) );
		} else {
			wp_send_json_error( array( 'message' => __( 'Failed to cancel invitation.', 'dfx-parish-retreat-letters' ) ) );
		}
	}

	/**
	 * Display the privacy and compliance page.
	 *
	 * @since 1.2.0
	 */
	public function privacy_compliance_page() {
		// Any form submission was already processed in admin_init, which never redirects here.
		// Render the page regardless of the request method so its result notices are shown;
		// returning early on POST left the admin body blank on every submission.
		$compliance_status = $this->gdpr->get_privacy_compliance_status();
		$retention_settings = $this->gdpr->get_retention_settings();
		$recent_audit_logs = $this->gdpr->get_audit_logs( array( 'limit' => 10 ) );

		$this->render_privacy_compliance_page( $compliance_status, $retention_settings, $recent_audit_logs );
	}

	/**
	 * Handle privacy compliance page actions.
	 *
	 * @since 1.2.0
	 */
	private function handle_privacy_compliance_actions() {
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ?? '' ) ), 'dfxprl_privacy_action' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'dfx-parish-retreat-letters' ) );
		}

		$action = sanitize_text_field( wp_unslash( $_POST['action'] ?? '' ) );

		switch ( $action ) {
			case 'update_retention':
				$settings = array(
					'message_retention_days' => absint( $_POST['message_retention_days'] ?? 365 ),
					'audit_log_retention_days' => absint( $_POST['audit_log_retention_days'] ?? 730 ),
				);

				if ( $this->gdpr->update_retention_settings( $settings ) ) {
					$this->add_admin_notice( __( 'Retention settings updated successfully.', 'dfx-parish-retreat-letters' ), 'success' );
				} else {
					$this->add_admin_notice( __( 'Error updating retention settings. Please check your values.', 'dfx-parish-retreat-letters' ), 'error' );
				}
				break;

			case 'run_cleanup':
				$this->gdpr->run_daily_cleanup();
				$this->add_admin_notice( __( 'Privacy cleanup completed successfully.', 'dfx-parish-retreat-letters' ), 'success' );
				break;
		}
	}

	/**
	 * Render the privacy compliance page.
	 *
	 * @since 1.2.0
	 * @param array $compliance_status Privacy compliance status.
	 * @param array $retention_settings Data retention settings.
	 * @param array $recent_audit_logs Recent audit log entries.
	 */
	private function render_privacy_compliance_page( $compliance_status, $retention_settings, $recent_audit_logs ) {
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Privacy & Compliance', 'dfx-parish-retreat-letters' ); ?></h1>
			<hr class="wp-header-end">

			<?php $this->display_admin_notices(); ?>

			<!-- Compliance Status Overview -->
			<div class="dfxprl-compliance-overview">
				<h2><?php esc_html_e( 'Compliance Status Overview', 'dfx-parish-retreat-letters' ); ?></h2>
				<div class="dfxprl-status-grid">
					<div class="dfxprl-status-item <?php echo $compliance_status['encryption_enabled'] ? 'status-good' : 'status-warning'; ?>">
						<span class="dashicons <?php echo $compliance_status['encryption_enabled'] ? 'dashicons-yes-alt' : 'dashicons-warning'; ?>"></span>
						<strong><?php esc_html_e( 'Encryption', 'dfx-parish-retreat-letters' ); ?></strong>
						<p><?php echo $compliance_status['encryption_enabled'] ? esc_html__( 'AES-256 encryption active', 'dfx-parish-retreat-letters' ) : esc_html__( 'Encryption requirements not met', 'dfx-parish-retreat-letters' ); ?></p>
					</div>

					<div class="dfxprl-status-item <?php echo $compliance_status['ip_anonymization_active'] ? 'status-good' : 'status-warning'; ?>">
						<span class="dashicons <?php echo $compliance_status['ip_anonymization_active'] ? 'dashicons-yes-alt' : 'dashicons-warning'; ?>"></span>
						<strong><?php esc_html_e( 'IP Anonymization', 'dfx-parish-retreat-letters' ); ?></strong>
						<p><?php esc_html_e( 'IPs anonymized after 30 days', 'dfx-parish-retreat-letters' ); ?></p>
					</div>

					<div class="dfxprl-status-item <?php echo $compliance_status['retention_policy_configured'] ? 'status-good' : 'status-warning'; ?>">
						<span class="dashicons <?php echo $compliance_status['retention_policy_configured'] ? 'dashicons-yes-alt' : 'dashicons-warning'; ?>"></span>
						<strong><?php esc_html_e( 'Data Retention', 'dfx-parish-retreat-letters' ); ?></strong>
						<p><?php echo $compliance_status['retention_policy_configured'] ? esc_html__( 'Policy configured', 'dfx-parish-retreat-letters' ) : esc_html__( 'Policy needs configuration', 'dfx-parish-retreat-letters' ); ?></p>
					</div>

					<div class="dfxprl-status-item <?php echo $compliance_status['audit_logging_active'] ? 'status-good' : 'status-warning'; ?>">
						<span class="dashicons <?php echo $compliance_status['audit_logging_active'] ? 'dashicons-yes-alt' : 'dashicons-warning'; ?>"></span>
						<strong><?php esc_html_e( 'Audit Logging', 'dfx-parish-retreat-letters' ); ?></strong>
						<p><?php esc_html_e( 'All actions are logged', 'dfx-parish-retreat-letters' ); ?></p>
					</div>
				</div>
			</div>

			<!-- Data Statistics -->
			<div class="dfxprl-data-stats">
				<h2><?php esc_html_e( 'Data Statistics', 'dfx-parish-retreat-letters' ); ?></h2>
				<div class="dfxprl-stats-grid">
					<div class="dfxprl-stat-item">
						<span class="dfxprl-stat-number"><?php echo esc_html( $compliance_status['messages_count'] ); ?></span>
						<span class="dfxprl-stat-label"><?php esc_html_e( 'Confidential Messages', 'dfx-parish-retreat-letters' ); ?></span>
					</div>
					<div class="dfxprl-stat-item">
						<span class="dfxprl-stat-number"><?php echo esc_html( $compliance_status['files_count'] ); ?></span>
						<span class="dfxprl-stat-label"><?php esc_html_e( 'Encrypted Files', 'dfx-parish-retreat-letters' ); ?></span>
					</div>
					<div class="dfxprl-stat-item">
						<span class="dfxprl-stat-number"><?php echo esc_html( $compliance_status['audit_logs_count'] ); ?></span>
						<span class="dfxprl-stat-label"><?php esc_html_e( 'Audit Log Entries', 'dfx-parish-retreat-letters' ); ?></span>
					</div>
					<div class="dfxprl-stat-item">
						<span class="dfxprl-stat-number"><?php echo $compliance_status['last_cleanup'] ? esc_html( human_time_diff( $compliance_status['last_cleanup'] ) . ' ago' ) : esc_html__( 'Never', 'dfx-parish-retreat-letters' ); ?></span>
						<span class="dfxprl-stat-label"><?php esc_html_e( 'Last Cleanup', 'dfx-parish-retreat-letters' ); ?></span>
					</div>
				</div>
			</div>

			<!-- Data Retention Settings -->
			<form method="post" action="">
				<?php wp_nonce_field( 'dfxprl_privacy_action' ); ?>
				<input type="hidden" name="action" value="update_retention">

				<h2><?php esc_html_e( 'Data Retention Policy', 'dfx-parish-retreat-letters' ); ?></h2>
				<table class="form-table">
					<tbody>
						<tr>
							<th scope="row">
								<label for="message_retention_days"><?php esc_html_e( 'Message Retention Period', 'dfx-parish-retreat-letters' ); ?></label>
							</th>
							<td>
								<input type="number" id="message_retention_days" name="message_retention_days" value="<?php echo esc_attr( $retention_settings['message_retention_days'] ); ?>" min="30" max="3650" required>
								<p class="description"><?php esc_html_e( 'Number of days to keep confidential messages (30-3650 days). Set to 0 to keep indefinitely.', 'dfx-parish-retreat-letters' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="audit_log_retention_days"><?php esc_html_e( 'Audit Log Retention Period', 'dfx-parish-retreat-letters' ); ?></label>
							</th>
							<td>
								<input type="number" id="audit_log_retention_days" name="audit_log_retention_days" value="<?php echo esc_attr( $retention_settings['audit_log_retention_days'] ); ?>" min="365" max="3650" required>
								<p class="description"><?php esc_html_e( 'Number of days to keep audit logs (365-3650 days).', 'dfx-parish-retreat-letters' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php esc_html_e( 'IP Address Anonymization', 'dfx-parish-retreat-letters' ); ?>
							</th>
							<td>
								<p><strong><?php esc_html_e( '30 days (Fixed for GDPR compliance)', 'dfx-parish-retreat-letters' ); ?></strong></p>
								<p class="description"><?php esc_html_e( 'IP addresses are automatically anonymized after 30 days to comply with GDPR requirements.', 'dfx-parish-retreat-letters' ); ?></p>
							</td>
						</tr>
					</tbody>
				</table>

				<p class="submit">
					<input type="submit" class="button button-primary" value="<?php esc_attr_e( 'Update Retention Settings', 'dfx-parish-retreat-letters' ); ?>">
				</p>
			</form>

			<!-- Privacy Tools -->
			<h2><?php esc_html_e( 'Privacy Tools', 'dfx-parish-retreat-letters' ); ?></h2>
			<div class="dfxprl-privacy-tools">
				<div class="dfxprl-tool-section">
					<h3><?php esc_html_e( 'Manual Cleanup', 'dfx-parish-retreat-letters' ); ?></h3>
					<p><?php esc_html_e( 'Run manual privacy cleanup to anonymize old IP addresses and clean up expired data.', 'dfx-parish-retreat-letters' ); ?></p>
					<form method="post" action="" style="display: inline;">
						<?php wp_nonce_field( 'dfxprl_privacy_action' ); ?>
						<input type="hidden" name="action" value="run_cleanup">
						<input type="submit" class="button" value="<?php esc_attr_e( 'Run Cleanup Now', 'dfx-parish-retreat-letters' ); ?>" onclick="return confirm('<?php esc_attr_e( 'Are you sure you want to run the privacy cleanup?', 'dfx-parish-retreat-letters' ); ?>');">
					</form>
				</div>

				<div class="dfxprl-tool-section">
					<h3><?php esc_html_e( 'Rate Limit Management', 'dfx-parish-retreat-letters' ); ?></h3>
					<p><?php esc_html_e( 'Reset message submission rate limits to allow users to submit messages again after encountering errors.', 'dfx-parish-retreat-letters' ); ?></p>
					<button type="button" id="reset-rate-limits-btn" class="button"><?php esc_html_e( 'Reset All Rate Limits', 'dfx-parish-retreat-letters' ); ?></button>
				</div>

				<div class="dfxprl-tool-section">
					<h3><?php esc_html_e( 'Personal Data Export/Erasure', 'dfx-parish-retreat-letters' ); ?></h3>
					<p><?php esc_html_e( 'Export or erase personal data by sender name for GDPR compliance.', 'dfx-parish-retreat-letters' ); ?></p>

					<div class="dfxprl-gdpr-tools">
						<div class="dfxprl-gdpr-export">
							<h4><?php esc_html_e( 'Export Personal Data', 'dfx-parish-retreat-letters' ); ?></h4>
							<input type="text" id="export-identifier" placeholder="<?php esc_attr_e( 'Enter sender name or email', 'dfx-parish-retreat-letters' ); ?>">
							<button type="button" id="export-data-btn" class="button"><?php esc_html_e( 'Export Data', 'dfx-parish-retreat-letters' ); ?></button>
						</div>

						<div class="dfxprl-gdpr-erase">
							<h4><?php esc_html_e( 'Erase Personal Data', 'dfx-parish-retreat-letters' ); ?></h4>
							<input type="text" id="erase-identifier" placeholder="<?php esc_attr_e( 'Enter sender name or email', 'dfx-parish-retreat-letters' ); ?>">
							<input type="text" id="erase-confirm" placeholder="<?php echo esc_attr( sprintf( /* translators: %s: text to type, e.g. "ERASE ALL DATA" */ __( 'Type %s to confirm', 'dfx-parish-retreat-letters' ), __( 'ERASE ALL DATA', 'dfx-parish-retreat-letters' ) ) ); ?>">
							<button type="button" id="erase-data-btn" class="button button-link-delete"><?php esc_html_e( 'Erase Data', 'dfx-parish-retreat-letters' ); ?></button>
						</div>
					</div>
				</div>
			</div>

			<!-- Recent Audit Logs -->
			<h2><?php esc_html_e( 'Recent Audit Activity', 'dfx-parish-retreat-letters' ); ?></h2>
			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Date/Time', 'dfx-parish-retreat-letters' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Event Type', 'dfx-parish-retreat-letters' ); ?></th>
						<th scope="col"><?php esc_html_e( 'User', 'dfx-parish-retreat-letters' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Details', 'dfx-parish-retreat-letters' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( ! empty( $recent_audit_logs ) ) : ?>
						<?php foreach ( $recent_audit_logs as $log ) : ?>
							<tr>
								<td data-colname="<?php esc_attr_e( 'Date/Time', 'dfx-parish-retreat-letters' ); ?>"><?php echo esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $log['timestamp'] ) ); ?></td>
								<td data-colname="<?php esc_attr_e( 'Event Type', 'dfx-parish-retreat-letters' ); ?>"><?php echo esc_html( ucwords( str_replace( '_', ' ', (string) ( $log['event_type'] ?? '' ) ) ) ); ?></td>
								<td data-colname="<?php esc_attr_e( 'User', 'dfx-parish-retreat-letters' ); ?>">
									<?php
									if ( $log['user_id'] ) {
										$user = get_user_by( 'id', $log['user_id'] );
										echo esc_html( $user ? $user->display_name : __( 'Unknown User', 'dfx-parish-retreat-letters' ) );
									} else {
										esc_html_e( 'System', 'dfx-parish-retreat-letters' );
									}
									?>
								</td>
								<td data-colname="<?php esc_attr_e( 'Details', 'dfx-parish-retreat-letters' ); ?>">
									<?php
									if ( ! empty( $log['data'] ) ) {
										echo esc_html( wp_json_encode( $log['data'] ) );
									} else {
										echo '<em>' . esc_html__( 'No additional details', 'dfx-parish-retreat-letters' ) . '</em>';
									}
									?>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php else : ?>
						<tr>
							<td colspan="4"><?php esc_html_e( 'No audit logs found.', 'dfx-parish-retreat-letters' ); ?></td>
						</tr>
					<?php endif; ?>
				</tbody>
			</table>

			<?php $this->render_plugin_footer(); ?>
		</div>

		<?php
		// Styles for privacy compliance page are properly enqueued via enqueue_admin_scripts()
		// using wp_add_inline_style() to 'dfxprl-admin-styles' handle
		// JavaScript for GDPR tools is now properly enqueued
		// via enqueue_admin_scripts() and loaded from assets/js/admin-gdpr.js
		?>
		<?php
	}

	/**
	 * AJAX handler for resetting rate limits.
	 *
	 * @since 1.2.0
	 */
	public function ajax_reset_rate_limits() {
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'dfxprl_retreats_nonce' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'dfx-parish-retreat-letters' ) );
		}

		// Only plugin administrators can reset rate limits
		if ( ! $this->permissions->current_user_can_manage_plugin() ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to reset rate limits.', 'dfx-parish-retreat-letters' ) ) );
		}

		$count = $this->security->reset_all_rate_limits();

		wp_send_json_success( array(
			'message' => sprintf(
				/* translators: %d: number of rate limits that were reset */
				__( 'Successfully reset %d rate limit(s).', 'dfx-parish-retreat-letters' ),
				absint( $count )
			)
		) );
	}

	/**
	 * AJAX handler for removing the encryption key from the database.
	 *
	 * This allows administrators to resolve encryption key mismatches by removing
	 * the database key and using only the wp-config.php key.
	 *
	 * @since 25.11.28
	 */
	public function ajax_remove_db_encryption_key() {
		// Verify nonce
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'dfxprl_remove_db_encryption_key' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'dfx-parish-retreat-letters' ) ) );
		}

		// Only administrators can perform this action
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to perform this action.', 'dfx-parish-retreat-letters' ) ) );
		}

		// Verify that a wp-config.php key is defined (otherwise we shouldn't remove the database key).
		// Support both the current and legacy constant names, matching get_encryption_key() logic.
		if ( ! defined( 'DFXPRL_ENCRYPTION_KEY' ) && ! defined( 'DFX_PARISH_RETREAT_LETTERS_ENCRYPTION_KEY' ) ) {
			wp_send_json_error( array( 'message' => __( 'Cannot remove database key: no encryption key is defined in wp-config.php.', 'dfx-parish-retreat-letters' ) ) );
		}

		// Remove the encryption key from the database
		if ( $this->security->remove_encryption_key_from_database() ) {
			wp_send_json_success( array(
				'message' => __( 'Database encryption key removed successfully. The plugin will now use the key from wp-config.php.', 'dfx-parish-retreat-letters' )
			) );
		} else {
			wp_send_json_error( array( 'message' => __( 'Failed to remove the database encryption key. It may have already been removed.', 'dfx-parish-retreat-letters' ) ) );
		}
	}

	/**
	 * AJAX handler for getting expanded invitation message.
	 *
	 * @since 1.0.0
	 */
	public function ajax_get_invitation_message() {
		// Verify nonce
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'dfxprl_retreats_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'dfx-parish-retreat-letters' ) ) );
		}

		// Get and validate attendant ID and retreat ID
		$attendant_id = isset( $_POST['attendant_id'] ) ? absint( $_POST['attendant_id'] ) : 0;
		$retreat_id = isset( $_POST['retreat_id'] ) ? absint( $_POST['retreat_id'] ) : 0;

		if ( ! $attendant_id || ! $retreat_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid attendant or retreat ID.', 'dfx-parish-retreat-letters' ) ) );
		}

		// Check permissions (read-only users can also copy the invitation, which only reads data)
		if ( ! $this->permissions->current_user_can_view_retreat( $retreat_id ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to access this retreat.', 'dfx-parish-retreat-letters' ) ) );
		}

		// Get attendant and retreat data
		$attendant = $this->attendant_model->get( $attendant_id );
		$retreat = $this->retreat_model->get( $retreat_id );

		if ( ! $attendant || ! $retreat ) {
			wp_send_json_error( array( 'message' => __( 'Attendant or retreat not found.', 'dfx-parish-retreat-letters' ) ) );
		}

		// Verify attendant belongs to the retreat
		if ( (int) $attendant->retreat_id !== (int) $retreat_id ) {
			wp_send_json_error( array( 'message' => __( 'Attendant does not belong to this retreat.', 'dfx-parish-retreat-letters' ) ) );
		}

		// Check if template exists
		if ( empty( $retreat->message_request_template ) ) {
			wp_send_json_error( array( 'message' => __( 'No message request template configured for this retreat.', 'dfx-parish-retreat-letters' ) ) );
		}

		// Expand the template
		$expanded_message = $this->expand_invitation_template( $retreat, $attendant );

		wp_send_json_success( array(
			'message' => $expanded_message,
		) );
	}

	/**
	 * Generate initials suffix from attendant name and surnames.
	 *
	 * Creates a URL-safe anchor/hash from the attendant's full name by taking
	 * the first letter of each word, converting to lowercase, and removing diacritics.
	 *
	 * @since 1.5.4
	 * @param string $name     The attendant's first name.
	 * @param string $surnames The attendant's surnames.
	 * @return string The initials suffix (e.g., '/#jds' for 'John Doe Smith') or empty string.
	 */
	private function generate_initials_suffix( $name, $surnames ) {
		// Combine name and surnames
		$full_name = trim( ( $name ?? '' ) . ' ' . ( $surnames ?? '' ) );

		// Return empty string if no name provided
		if ( empty( $full_name ) ) {
			return '';
		}

		// Normalize Unicode characters to decomposed form and remove diacritics
		// This converts accented characters to their base forms (e.g., é -> e, ñ -> n)
		if ( class_exists( 'Normalizer' ) ) {
			$normalized = Normalizer::normalize( $full_name, Normalizer::FORM_D );
			if ( $normalized !== false ) {
				$normalized = preg_replace( '/[\x{0300}-\x{036f}]/u', '', $normalized );
			} else {
				$normalized = $full_name;
			}
		} else {
			// Fallback: use transliterator if available, otherwise manual conversion
			if ( function_exists( 'transliterator_transliterate' ) ) {
				$result = transliterator_transliterate( 'NFD; [:Nonspacing Mark:] Remove; NFC', $full_name );
				// Fallback to manual conversion if transliterator fails
				if ( $result === false ) {
					$normalized = strtr(
						$full_name,
						array(
							'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u',
							'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U',
							'ñ' => 'n', 'Ñ' => 'N', 'ü' => 'u', 'Ü' => 'U',
							'à' => 'a', 'è' => 'e', 'ì' => 'i', 'ò' => 'o', 'ù' => 'u',
							'À' => 'A', 'È' => 'E', 'Ì' => 'I', 'Ò' => 'O', 'Ù' => 'U',
							'â' => 'a', 'ê' => 'e', 'î' => 'i', 'ô' => 'o', 'û' => 'u',
							'Â' => 'A', 'Ê' => 'E', 'Î' => 'I', 'Ô' => 'O', 'Û' => 'U',
							'ä' => 'a', 'ë' => 'e', 'ï' => 'i', 'ö' => 'o',
							'Ä' => 'A', 'Ë' => 'E', 'Ï' => 'I', 'Ö' => 'O',
							'ç' => 'c', 'Ç' => 'C',
						)
					);
				} else {
					$normalized = $result;
				}
			} else {
				// Simple fallback for common accented characters
				$normalized = strtr(
					$full_name,
					array(
						'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u',
						'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U',
						'ñ' => 'n', 'Ñ' => 'N', 'ü' => 'u', 'Ü' => 'U',
						'à' => 'a', 'è' => 'e', 'ì' => 'i', 'ò' => 'o', 'ù' => 'u',
						'À' => 'A', 'È' => 'E', 'Ì' => 'I', 'Ò' => 'O', 'Ù' => 'U',
						'â' => 'a', 'ê' => 'e', 'î' => 'i', 'ô' => 'o', 'û' => 'u',
						'Â' => 'A', 'Ê' => 'E', 'Î' => 'I', 'Ô' => 'O', 'Û' => 'U',
						'ä' => 'a', 'ë' => 'e', 'ï' => 'i', 'ö' => 'o',
						'Ä' => 'A', 'Ë' => 'E', 'Ï' => 'I', 'Ö' => 'O',
						'ç' => 'c', 'Ç' => 'C',
					)
				);
			}
		}

		// Split into words and extract first letter of each word
		$words = preg_split( '/\s+/', $normalized );
		$initials = '';

		foreach ( $words as $word ) {
			if ( empty( $word ) ) {
				continue;
			}
			$first_char = mb_strtolower( mb_substr( $word, 0, 1, 'UTF-8' ), 'UTF-8' );
			// Only keep single alphanumeric initials
			if ( preg_match( '/^[a-z0-9]$/', $first_char ) ) {
				$initials .= $first_char;
			}
		}

		return ! empty( $initials ) ? '/#' . $initials : '';
	}

	/**
	 * Expand invitation template with attendant data.
	 *
	 * @since 1.0.0
	 * @param object $retreat   The retreat object.
	 * @param object $attendant The attendant object.
	 * @return string The expanded message.
	 */
	private function expand_invitation_template( $retreat, $attendant ) {
		$template = $retreat->message_request_template;

		// Build the messages URL with initials suffix
		$messages_url = '';
		if ( ! empty( $attendant->message_url_token ) ) {
			$initials_suffix = $this->generate_initials_suffix( $attendant->name ?? '', $attendant->surnames ?? '' );
			$messages_url = home_url( '/messages/' . $attendant->message_url_token ) . $initials_suffix;
		}

		// Define all available placeholders
		$placeholders = array(
			'[attendant_name]'                  => $attendant->name ?? '',
			'[attendant_surnames]'              => $attendant->surnames ?? '',
			'[date_of_birth]'                   => ! empty( $attendant->date_of_birth ) ? date_i18n( get_option( 'date_format' ), strtotime( $attendant->date_of_birth ) ) : '',
			'[emergency_contact_name]'          => $attendant->emergency_contact_name ?? '',
			'[emergency_contact_surname]'       => $attendant->emergency_contact_surname ?? '',
			'[emergency_contact_phone]'         => $attendant->emergency_contact_phone ?? '',
			'[emergency_contact_email]'         => $attendant->emergency_contact_email ?? '',
			'[emergency_contact_relationship]'  => $attendant->emergency_contact_relationship ?? '',
			'[invited_by]'                      => $attendant->invited_by ?? '',
			'[incompatibilities]'               => $attendant->incompatibilities ?? '',
			'[notes]'                           => ! empty( $retreat->notes_enabled ) ? ( $attendant->notes ?? '' ) : '',
			'[internal_notes]'                  => ! empty( $retreat->internal_notes_enabled ) ? ( $attendant->internal_notes ?? '' ) : '',
			'[messages_url]'                    => $messages_url,
			'[retreat_name]'                    => $retreat->name ?? '',
			'[retreat_location]'                => $retreat->location ?? '',
			'[retreat_start_date]'              => ! empty( $retreat->start_date ) ? date_i18n( get_option( 'date_format' ), strtotime( $retreat->start_date ) ) : '',
			'[retreat_end_date]'                => ! empty( $retreat->end_date ) ? date_i18n( get_option( 'date_format' ), strtotime( $retreat->end_date ) ) : '',
		);

		// Custom field placeholders use the field slug; fields the current user cannot see expand to nothing
		$custom_values = $this->custom_field_model->get_values( $attendant->id );
		foreach ( $this->custom_field_model->get_by_retreat( $retreat->id ) as $field ) {
			$value = '';
			if ( $this->custom_field_model->current_user_can_view( $field, $retreat->id ) ) {
				$value = $this->custom_field_model->format_value( $field, $custom_values[ $field->id ] ?? '' );
			}
			$placeholders[ '[' . $field->slug . ']' ] = $value;
		}

		// Replace all placeholders
		$expanded = str_replace( array_keys( $placeholders ), array_values( $placeholders ), $template );

		return $expanded;
	}

	/**
	 * Parse block selection from form input.
	 * Handles both new prefixed format and legacy numeric format.
	 *
	 * @since 1.5.1
	 * @param string $selection The block selection value from the form.
	 * @return string|null The formatted block identifier or null if empty.
	 */
	private function parse_block_selection( $selection ) {
		if ( empty( $selection ) ) {
			return null;
		}

		// If it starts with a prefix, return as-is
		if ( strpos( $selection, 'block_' ) === 0 ||
			 strpos( $selection, 'templatepart_' ) === 0 ||
			 strpos( $selection, 'pattern_' ) === 0 ||
			 strpos( $selection, 'registered_' ) === 0 ) {
			return sanitize_text_field( $selection );
		}

		// Legacy numeric format - convert to block_ prefix for backward compatibility
		if ( is_numeric( $selection ) ) {
			return 'block_' . absint( $selection );
		}

		return null;
	}

	/**
	 * Get the actual block/pattern ID from a stored selection.
	 *
	 * @since 1.5.1
	 * @param string|null $selection The stored block selection.
	 * @return int|string|null The actual ID or pattern name.
	 */
	private function get_block_id_from_selection( $selection ) {
		if ( empty( $selection ) ) {
			return null;
		}

		// Handle prefixed format
		if ( strpos( $selection, 'block_' ) === 0 ) {
			return absint( str_replace( 'block_', '', $selection ) );
		}

		if ( strpos( $selection, 'templatepart_' ) === 0 ) {
			return absint( str_replace( 'templatepart_', '', $selection ) );
		}

		if ( strpos( $selection, 'pattern_' ) === 0 ) {
			return absint( str_replace( 'pattern_', '', $selection ) );
		}

		if ( strpos( $selection, 'registered_' ) === 0 ) {
			return str_replace( 'registered_', '', $selection );
		}

		// Legacy numeric format
		if ( is_numeric( $selection ) ) {
			return absint( $selection );
		}

		return $selection;
	}

	/**
	 * Get available reusable blocks, patterns, and template parts for header/footer selection.
	 *
	 * @since 1.5.0
	 * @return array Array of reusable blocks, patterns, and template parts with id and title.
	 */
	private function get_available_blocks() {
		$block_options = array();

		// Get reusable blocks (wp_block post type)
		$blocks = get_posts( array(
			'post_type'      => 'wp_block',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
		) );

		foreach ( $blocks as $block ) {
			$reusable_block = __( 'Reusable Block', 'dfx-parish-retreat-letters' );
			$block_options[ 'block_' . $block->ID ] = $block->post_title . ' [' . $reusable_block . ']';
		}

		// Get template parts (wp_template_part post type)
		if ( post_type_exists( 'wp_template_part' ) ) {
			$template_parts = get_posts( array(
				'post_type'      => 'wp_template_part',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'title',
				'order'          => 'ASC',
			) );

			foreach ( $template_parts as $template_part ) {
				// Get template part area for better identification
				$area = get_post_meta( $template_part->ID, 'area', true );
				$area_label = '';
				if ( $area ) {
					$area_label = ' (' . ucfirst( $area ) . ')';
				}

				$template_part_string = __( 'Template Part', 'dfx-parish-retreat-letters' );
				$block_options[ 'templatepart_' . $template_part->ID ] = $template_part->post_title . $area_label . ' [' . $template_part_string . ']';
			}
		}

		// Get block patterns (wp_block_pattern post type, if it exists)
		// This post type was introduced in WordPress 6.0+ for user-created patterns
		if ( post_type_exists( 'wp_block_pattern' ) ) {
			$patterns = get_posts( array(
				'post_type'      => 'wp_block_pattern',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'title',
				'order'          => 'ASC',
			) );

			foreach ( $patterns as $pattern ) {
				$block_pattern = __( 'Block Pattern', 'dfx-parish-retreat-letters' );
				$block_options[ 'pattern_' . $pattern->ID ] = $pattern->post_title  . ' [' . $block_pattern . ']';
			}
		}

		// Try to get registered block patterns if the functions exist
		if ( function_exists( 'WP_Block_Patterns_Registry' ) ) {
			$pattern_registry = WP_Block_Patterns_Registry::get_instance();
			if ( method_exists( $pattern_registry, 'get_all_registered' ) ) {
				$registered_patterns = $pattern_registry->get_all_registered();

				foreach ( $registered_patterns as $pattern_name => $pattern_data ) {
					// Focus on header and footer patterns
					if ( isset( $pattern_data['categories'] ) &&
						 ( in_array( 'header', $pattern_data['categories'] ) ||
						   in_array( 'footer', $pattern_data['categories'] ) ) ) {
						$title = isset( $pattern_data['title'] ) ? $pattern_data['title'] : $pattern_name;
						$registered_pattern = __( 'Registered Pattern', 'dfx-parish-retreat-letters' );
						$block_options[ 'registered_' . $pattern_name ] = $title . ' [' . $registered_pattern . ']';
					}
				}
			}
		}

		return $block_options;
	}

	/**
	 * Render a block selection dropdown.
	 *
	 * @since 1.5.0
	 * @param string $name Field name.
	 * @param string|int|null $selected_value Currently selected block ID or selection string.
	 * @param string $default_text Default option text.
	 */
	private function render_block_selector( $name, $selected_value = null, $default_text = '' ) {
		$blocks = $this->get_available_blocks();

		// Convert legacy numeric values to new format for comparison
		$normalized_selected = null;
		if ( ! empty( $selected_value ) ) {
			if ( is_numeric( $selected_value ) ) {
				// Legacy format - convert to new prefixed format
				$normalized_selected = 'block_' . absint( $selected_value );
			} else {
				$normalized_selected = $selected_value;
			}
		}

		echo '<select id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" class="regular-text">';
		echo '<option value="">' . esc_html( $default_text ) . '</option>';

		if ( empty( $blocks ) ) {
			echo '<option value="" disabled>' . esc_html__( 'No reusable blocks or patterns found - create one first', 'dfx-parish-retreat-letters' ) . '</option>';
		} else {
			foreach ( $blocks as $block_id => $block_title ) {
				$selected = selected( $normalized_selected, $block_id, false );
				echo '<option value="' . esc_attr( $block_id ) . '"' . esc_attr( $selected ) . '>';
				echo esc_html( $block_title );
				echo '</option>';
			}
		}

		echo '</select>';

		// Add helpful information about how to create reusable blocks and patterns
		if ( empty( $blocks ) ) {
			echo '<br><small class="description">';
			echo wp_kses_post( 
				sprintf( 
					/* translators: %s: URL to WordPress documentation about reusable blocks */
					__( 'To create reusable blocks: Go to <strong>Appearance > Editor > Patterns</strong> or edit any page/post and create a block, then save it as a reusable block. For template parts, use <strong>Appearance > Editor > Patterns > Template Parts</strong>. For block patterns, use the Site Editor. <a href="%s" target="_blank">Learn more</a>', 'dfx-parish-retreat-letters' ),
					'https://wordpress.org/documentation/article/reusable-blocks/'
				)
			);
			echo '</small>';
		}
	}

	/**
	 * Display the global settings page.
	 *
	 * @since 1.6.0
	 */
	public function global_settings_page() {
		// Check permissions - only plugin administrators can access this page
		if ( ! $this->permissions->current_user_can_manage_plugin() ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'dfx-parish-retreat-letters' ) );
		}

		// Display admin notices
		$this->display_admin_notices();

		// Get current settings
		$default_header = $this->global_settings->get_default_header();
		$default_footer = $this->global_settings->get_default_footer();
		$body_classes = $this->global_settings->get_body_classes();
		$per_retreat_customization_enabled = $this->global_settings->is_per_retreat_customization_enabled();
		$pdf_header_enabled = $this->global_settings->is_pdf_header_enabled();
		$translator = DFXPRL_Translator::get_instance();

		?>
		<div class="wrap">
			<h1 class="wp-heading-inline">
				<?php esc_html_e( 'Global Settings', 'dfx-parish-retreat-letters' ); ?>
			</h1>
			<hr class="wp-header-end">

			<form method="post" action="">
				<?php wp_nonce_field( 'dfxprl_global_settings_nonce' ); ?>

				<table class="form-table">
					<tbody>
						<tr>
							<th scope="row">
								<label for="enable_per_retreat_customization"><?php esc_html_e( 'Per-Retreat Customization', 'dfx-parish-retreat-letters' ); ?></label>
							</th>
							<td>
								<input type="checkbox" id="enable_per_retreat_customization" name="enable_per_retreat_customization" value="1" <?php checked( $per_retreat_customization_enabled ); ?>>
								<label for="enable_per_retreat_customization"><?php esc_html_e( 'Allow individual retreats to customize headers, footers, and CSS', 'dfx-parish-retreat-letters' ); ?></label>
								<p class="description"><?php esc_html_e( 'When disabled, all retreats will use the global default settings defined below.', 'dfx-parish-retreat-letters' ); ?></p>
							</td>
						</tr>

						<?php if ( post_type_exists( 'wp_block' ) ) : ?>
						<tr>
							<th scope="row">
								<label for="default_header_block_id"><?php esc_html_e( 'Default Header Block', 'dfx-parish-retreat-letters' ); ?></label>
							</th>
							<td>
								<?php $this->render_block_selector( 'default_header_block_id', $default_header, __( 'Use default WordPress header', 'dfx-parish-retreat-letters' ) ); ?>
								<p class="description"><?php esc_html_e( 'Select a reusable block, template part, or pattern to display as the default header in all retreat message form pages.', 'dfx-parish-retreat-letters' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="default_footer_block_id"><?php esc_html_e( 'Default Footer Block', 'dfx-parish-retreat-letters' ); ?></label>
							</th>
							<td>
								<?php $this->render_block_selector( 'default_footer_block_id', $default_footer, __( 'Use default WordPress footer', 'dfx-parish-retreat-letters' ) ); ?>
								<p class="description"><?php esc_html_e( 'Select a reusable block, template part, or pattern to display as the default footer in all retreat message form pages.', 'dfx-parish-retreat-letters' ); ?></p>
							</td>
						</tr>
						<?php endif; ?>

						<tr>
							<th scope="row">
								<label for="body_classes"><?php esc_html_e( 'Additional Body Classes', 'dfx-parish-retreat-letters' ); ?></label>
							</th>
							<td>
								<input type="text" id="body_classes" name="body_classes" class="regular-text" value="<?php echo esc_attr( $body_classes ); ?>">
								<p class="description"><?php esc_html_e( 'Space-separated CSS class names to add to the &lt;body&gt; tag on all retreat message form pages.', 'dfx-parish-retreat-letters' ); ?></p>
							</td>
						</tr>

						<tr>
							<th scope="row">
								<label for="enable_pdf_header"><?php esc_html_e( 'Add PDF Header', 'dfx-parish-retreat-letters' ); ?></label>
							</th>
							<td>
								<input type="checkbox" id="enable_pdf_header" name="enable_pdf_header" value="1" <?php checked( $pdf_header_enabled ); ?>>
								<label for="enable_pdf_header"><?php esc_html_e( 'Add a From/To header to PDF letters when printing', 'dfx-parish-retreat-letters' ); ?></label>
								<p class="description"><?php esc_html_e( 'Enabled by default. The From/To header is added on the recipient&#8217;s browser (no server memory cost). If the browser cannot do it, the unmodified PDF is printed.', 'dfx-parish-retreat-letters' ); ?></p>
							</td>
						</tr>

						<tr>
							<th scope="row">
								<label for="deepl_api_key"><?php esc_html_e( 'DeepL API Key', 'dfx-parish-retreat-letters' ); ?></label>
							</th>
							<td>
								<?php if ( defined( 'DFXPRL_DEEPL_API_KEY' ) && DFXPRL_DEEPL_API_KEY ) : ?>
									<p><?php esc_html_e( 'The key is defined in wp-config.php (DFXPRL_DEEPL_API_KEY).', 'dfx-parish-retreat-letters' ); ?></p>
								<?php else : ?>
									<input type="password" id="deepl_api_key" name="deepl_api_key" class="regular-text" autocomplete="off" value=""
										placeholder="<?php echo $translator->is_configured() ? esc_attr__( 'Saved. Leave blank to keep it.', 'dfx-parish-retreat-letters' ) : ''; ?>">
									<?php if ( $translator->is_configured() ) : ?>
										<label><input type="checkbox" name="delete_deepl_api_key" value="1"> <?php esc_html_e( 'Delete the saved key', 'dfx-parish-retreat-letters' ); ?></label>
									<?php endif; ?>
								<?php endif; ?>
								<p class="description"><?php esc_html_e( 'Optional. The letters form can be shown in Spanish, Catalan, Basque, Galician, English, Portuguese, French, Italian and German. With this key, the texts configured for each retreat (custom message and legal disclaimer) are translated automatically into the language of the visitor when the retreat has no version written for that language. Each translation is done once and cached, and done again only if the original text changes. Only those retreat texts are sent to DeepL, never letters or personal data. The free plan, DeepL API Free, translates up to 500,000 characters a month.', 'dfx-parish-retreat-letters' ); ?></p>
								<?php $translation_error = get_transient( DFXPRL_Translator::ERROR_TRANSIENT ); ?>
								<?php if ( $translation_error ) : ?>
									<p class="description" style="color: #d63638;"><?php echo esc_html( $translation_error ); ?></p>
								<?php endif; ?>
							</td>
						</tr>
					</tbody>
				</table>

				<p class="submit dfxprl-sticky-submit">
					<input type="submit" name="submit" id="submit" class="button button-primary" value="<?php esc_attr_e( 'Save Settings', 'dfx-parish-retreat-letters' ); ?>">
				</p>
			</form>

			<hr>

			<h2><?php esc_html_e( 'User Management', 'dfx-parish-retreat-letters' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Grant or revoke global retreat management permissions. Users with this permission can manage all retreats and create new ones.', 'dfx-parish-retreat-letters' ); ?></p>

			<?php
			// Get current global retreat managers
			$global_managers = $this->permissions->get_global_retreat_managers();
			$non_admin_users = $this->permissions->get_non_admin_users();
			?>

			<?php if ( ! empty( $global_managers ) ) : ?>
			<h3><?php esc_html_e( 'Current Global Retreat Managers', 'dfx-parish-retreat-letters' ); ?></h3>
			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'User', 'dfx-parish-retreat-letters' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Email', 'dfx-parish-retreat-letters' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Role', 'dfx-parish-retreat-letters' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Actions', 'dfx-parish-retreat-letters' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $global_managers as $manager ) : ?>
					<tr>
						<td data-colname="<?php esc_attr_e( 'User', 'dfx-parish-retreat-letters' ); ?>"><strong><?php echo esc_html( $manager->display_name ); ?></strong></td>
						<td data-colname="<?php esc_attr_e( 'Email', 'dfx-parish-retreat-letters' ); ?>"><?php echo esc_html( $manager->user_email ); ?></td>
						<td data-colname="<?php esc_attr_e( 'Role', 'dfx-parish-retreat-letters' ); ?>"><?php echo esc_html( implode( ', ', $manager->roles ) ); ?></td>
						<td data-colname="<?php esc_attr_e( 'Actions', 'dfx-parish-retreat-letters' ); ?>">
							<form method="post" style="display: inline-block;">
								<?php wp_nonce_field( 'dfxprl_user_management_nonce' ); ?>
								<input type="hidden" name="user_management_action" value="revoke">
								<input type="hidden" name="user_id" value="<?php echo esc_attr( $manager->ID ); ?>">
								<button type="submit" class="button button-small" onclick="return confirm('<?php esc_attr_e( 'Are you sure you want to revoke global retreat management access from this user?', 'dfx-parish-retreat-letters' ); ?>')">
									<?php esc_html_e( 'Revoke Access', 'dfx-parish-retreat-letters' ); ?>
								</button>
							</form>
						</td>
					</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<br>
			<?php endif; ?>

			<h3><?php esc_html_e( 'Grant Global Retreat Management Access', 'dfx-parish-retreat-letters' ); ?></h3>

			<?php if ( empty( $non_admin_users ) ) : ?>
				<p><em><?php esc_html_e( 'No non-administrator users available.', 'dfx-parish-retreat-letters' ); ?></em></p>
			<?php else : ?>
				<form method="post">
					<?php wp_nonce_field( 'dfxprl_user_management_nonce' ); ?>
					<input type="hidden" name="user_management_action" value="grant">

					<table class="form-table">
						<tr>
							<th scope="row">
								<label for="user_id"><?php esc_html_e( 'Select User', 'dfx-parish-retreat-letters' ); ?></label>
							</th>
							<td>
								<select name="user_id" id="user_id" class="dfxprl-user-select" style="width: 300px;" required>
									<option value=""><?php esc_html_e( 'Choose a user...', 'dfx-parish-retreat-letters' ); ?></option>
									<?php foreach ( $non_admin_users as $user ) : ?>
										<?php if ( ! $user->has_cap( 'manage_retreat_plugin' ) ) : ?>
										<option value="<?php echo esc_attr( $user->ID ); ?>">
											<?php echo esc_html( $user->display_name . ' (' . $user->user_email . ')' ); ?>
										</option>
										<?php endif; ?>
									<?php endforeach; ?>
								</select>
								<p class="description"><?php esc_html_e( 'Select a user to grant global retreat management permissions.', 'dfx-parish-retreat-letters' ); ?></p>
							</td>
						</tr>
					</table>

					<p class="submit">
						<button type="submit" class="button button-primary">
							<?php esc_html_e( 'Grant Access', 'dfx-parish-retreat-letters' ); ?>
						</button>
					</p>
				</form>
			<?php endif; ?>

			<hr>

			<h3><?php esc_html_e( 'Per-Retreat Permissions', 'dfx-parish-retreat-letters' ); ?></h3>
			<p class="description"><?php esc_html_e( 'For retreat-specific permissions (individual retreat management), use the corresponding retreat edition page', 'dfx-parish-retreat-letters' ); ?></p>

			<?php $this->render_plugin_footer(); ?>
		</div>
		<?php
	}

	/**
	 * Handle global settings page form submissions.
	 *
	 * @since 1.6.0
	 */
	private function handle_global_settings_page_submissions() {
		// Check permissions first
		if ( ! $this->permissions->current_user_can_manage_plugin() ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'dfx-parish-retreat-letters' ) );
		}

		// Handle user management actions
		if ( isset( $_POST['user_management_action'] ) ) {
			$this->handle_user_management_actions();
			return;
		}

		// Handle global settings form submission
		if ( ! isset( $_POST['submit'] ) ) {
			return;
		}

		// Verify nonce
		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'dfxprl_global_settings_nonce' ) ) {
			$this->add_admin_notice( __( 'Security check failed. Please try again.', 'dfx-parish-retreat-letters' ), 'error' );
			return;
		}

		// Process form submission
		$per_retreat_customization = isset( $_POST['enable_per_retreat_customization'] ) ? 1 : 0;
		$pdf_header_enabled = isset( $_POST['enable_pdf_header'] ) ? 1 : 0;
		$default_header = $this->parse_block_selection( sanitize_text_field( wp_unslash( $_POST['default_header_block_id'] ?? '' ) ) );
		$default_footer = $this->parse_block_selection( sanitize_text_field( wp_unslash( $_POST['default_footer_block_id'] ?? '' ) ) );
		$body_classes = sanitize_text_field( wp_unslash( $_POST['body_classes'] ?? '' ) );

		// Save settings
		$success = true;
		$success = $this->global_settings->set_per_retreat_customization_enabled( $per_retreat_customization ) && $success;
		$success = $this->global_settings->set_pdf_header_enabled( $pdf_header_enabled ) && $success;
		$success = $this->global_settings->set_default_header( $default_header ) && $success;
		$success = $this->global_settings->set_default_footer( $default_footer ) && $success;
		$success = $this->global_settings->set_body_classes( $body_classes ) && $success;

		// The saved API key is never shown: a blank field keeps it
		$api_key = trim( sanitize_text_field( wp_unslash( $_POST['deepl_api_key'] ?? '' ) ) );
		if ( '' !== $api_key ) {
			$success = $this->global_settings->set( 'deepl_api_key', $api_key ) && $success;
			delete_transient( DFXPRL_Translator::ERROR_TRANSIENT );
		} elseif ( isset( $_POST['delete_deepl_api_key'] ) ) {
			$this->global_settings->delete( 'deepl_api_key' );
		}

		if ( $success ) {
			$this->add_admin_notice( __( 'Global settings saved successfully.', 'dfx-parish-retreat-letters' ), 'success' );
		} else {
			$this->add_admin_notice( __( 'Error saving global settings. Please try again.', 'dfx-parish-retreat-letters' ), 'error' );
		}
	}

	/**
	 * Handle user management actions.
	 *
	 * @since 1.6.1
	 */
	private function handle_user_management_actions() {
		// Verify nonce
		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'dfxprl_user_management_nonce' ) ) {
			$this->add_admin_notice( __( 'Security check failed. Please try again.', 'dfx-parish-retreat-letters' ), 'error' );
			return;
		}

		$action = isset( $_POST['user_management_action'] ) ? sanitize_text_field( wp_unslash( $_POST['user_management_action'] ) ) : '';
		$user_id = absint( $_POST['user_id'] ?? 0 );

		if ( ! $action ) {
			$this->add_admin_notice( __( 'Invalid action.', 'dfx-parish-retreat-letters' ), 'error' );
			return;
		}

		if ( ! $user_id ) {
			$this->add_admin_notice( __( 'Invalid user selected.', 'dfx-parish-retreat-letters' ), 'error' );
			return;
		}

		$user = get_user_by( 'id', $user_id );
		if ( ! $user ) {
			$this->add_admin_notice( __( 'User not found.', 'dfx-parish-retreat-letters' ), 'error' );
			return;
		}

		// Don't allow managing administrators
		if ( $user->has_cap( 'manage_options' ) ) {
			$this->add_admin_notice( __( 'Cannot modify permissions for administrators.', 'dfx-parish-retreat-letters' ), 'error' );
			return;
		}

		switch ( $action ) {
			case 'grant':
				if ( $this->permissions->grant_global_retreat_management( $user_id ) ) {
					/* translators: %s: User display name */
					$this->add_admin_notice( sprintf( esc_html__( 'Global retreat management access granted to %s.', 'dfx-parish-retreat-letters' ), esc_html( $user->display_name ) ), 'success' );
				} else {
					$this->add_admin_notice( __( 'Failed to grant global retreat management access.', 'dfx-parish-retreat-letters' ), 'error' );
				}
				break;

			case 'revoke':
				if ( $this->permissions->revoke_global_retreat_management( $user_id ) ) {
					/* translators: %s: User display name */
					$this->add_admin_notice( sprintf( esc_html__( 'Global retreat management access revoked from %s.', 'dfx-parish-retreat-letters' ), esc_html( $user->display_name ) ), 'success' );
				} else {
					$this->add_admin_notice( __( 'Failed to revoke global retreat management access.', 'dfx-parish-retreat-letters' ), 'error' );
				}
				break;

			default:
				$this->add_admin_notice( __( 'Invalid action.', 'dfx-parish-retreat-letters' ), 'error' );
				break;
		}
	}

	/**
	 * Render the plugin footer for admin pages.
	 *
	 * @since 1.0.0
	 */
	private function render_plugin_footer() {
		?>
		<?php $author_link = sprintf( '<a href="%s">David Marín Carreño</a>', esc_url( __( 'https://davefx.com/en/wordpress-plugins/', 'dfx-parish-retreat-letters' ) ) ); ?>
		<div class="dfxprl-plugin-footer">
			<p class="dfxprl-footer-long">
				<?php
				echo wp_kses_post( sprintf(
					/* translators: %1$s: Plugin name, %2$s: Author link */
					__( 'Retreat letters management features provided via %1$s plugin by %2$s. A.M.D.G.', 'dfx-parish-retreat-letters' ),
					'<strong>DFX Parish Retreat Letters</strong>',
					$author_link
				) );
				?>
			</p>
			<?php // Phones keep the credits in a single line at the bottom of the screen ?>
			<p class="dfxprl-footer-short">
				<?php echo wp_kses_post( '<strong>DFX Parish Retreat Letters</strong> · ' . $author_link . ' · A.M.D.G.' ); ?>
			</p>
		</div>
		<?php
	}
}
