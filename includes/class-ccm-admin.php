<?php
/**
 * Admin UI — Custom CSS Manager v2.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class CCM_Admin {

	private $slug = 'custom-css-manager';

	public function __construct() {
		add_action( 'admin_menu',                     array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts',          array( $this, 'enqueue' ) );
		add_action( 'admin_post_ccm_save_snippet',    array( $this, 'handle_save' ) );
		add_action( 'admin_post_ccm_delete_snippet',  array( $this, 'handle_delete' ) );
		add_action( 'wp_ajax_ccm_toggle_snippet',     array( $this, 'ajax_toggle' ) );
		add_action( 'wp_ajax_ccm_get_page_sections',  array( $this, 'ajax_get_sections' ) );
		add_action( 'admin_notices',                  array( $this, 'admin_notices' ) );
	}

	/* ── Menu ── */
	public function register_menu() {
		add_menu_page(
			__( 'Custom CSS Manager', 'custom-css-manager' ),
			__( 'CSS Manager', 'custom-css-manager' ),
			'manage_options', $this->slug,
			array( $this, 'render_list_page' ),
			'dashicons-editor-code', 65
		);
		add_submenu_page( $this->slug, __( 'All Snippets', 'custom-css-manager' ), __( 'All Snippets', 'custom-css-manager' ), 'manage_options', $this->slug, array( $this, 'render_list_page' ) );
		add_submenu_page( $this->slug, __( 'Add New Snippet', 'custom-css-manager' ), __( 'Add New', 'custom-css-manager' ), 'manage_options', $this->slug . '-new', array( $this, 'render_edit_page' ) );
	}

	/* ── Enqueue ── */
	public function enqueue( $hook ) {
		$ok = array( 'toplevel_page_custom-css-manager', 'css-manager_page_custom-css-manager-new' );
		if ( ! in_array( $hook, $ok, true ) ) return;

		wp_enqueue_style(  'ccm-admin', CCM_PLUGIN_URL . 'assets/css/admin.css', array(), CCM_VERSION );
		wp_enqueue_code_editor( array( 'type' => 'text/css' ) );
		wp_enqueue_script( 'ccm-admin', CCM_PLUGIN_URL . 'assets/js/admin.js', array( 'jquery', 'wp-codemirror' ), CCM_VERSION, true );
		wp_localize_script( 'ccm-admin', 'ccmAdmin', array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'ccm_nonce' ),
			'i18n'    => array(
				'enabled'        => __( 'Active',    'custom-css-manager' ),
				'disabled'       => __( 'Inactive',  'custom-css-manager' ),
				'confirm_delete' => __( 'Delete this snippet? This cannot be undone.', 'custom-css-manager' ),
				'loading'        => __( 'Scanning page…', 'custom-css-manager' ),
				'no_sections'    => __( 'No IDs or named classes found on that page.', 'custom-css-manager' ),
				'select_page'    => __( 'Select a page first to scan its sections.', 'custom-css-manager' ),
			),
		) );
	}

	/* ── Pages ── */
	public function render_list_page() {
		if ( ! current_user_can( 'manage_options' ) ) wp_die( 'No access.' );
		$edit_id = isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0;
		if ( $edit_id ) { $this->render_edit_page( $edit_id ); return; }
		$snippets = CCM_DB::get_snippets();
		include CCM_PLUGIN_DIR . 'includes/views/list.php';
	}

	public function render_edit_page( $snippet_id = 0 ) {
		if ( ! current_user_can( 'manage_options' ) ) wp_die( 'No access.' );
		if ( ! $snippet_id ) $snippet_id = isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0;
		$snippet = $snippet_id ? CCM_DB::get_snippet( $snippet_id ) : null;
		$pages   = get_pages( array( 'sort_column' => 'post_title', 'sort_order' => 'ASC' ) );
		$posts   = get_posts( array( 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
		include CCM_PLUGIN_DIR . 'includes/views/edit.php';
	}

	/* ── Save ── */
	public function handle_save() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'ccm_save_snippet' ) ) wp_die( 'Security check failed.' );

		$id    = isset( $_POST['snippet_id'] ) ? absint( $_POST['snippet_id'] ) : 0;
		$scope = isset( $_POST['scope'] ) && in_array( $_POST['scope'], array( 'all', 'specific', 'section' ), true ) ? $_POST['scope'] : 'all';

		$page_ids = '';
		if ( in_array( $scope, array( 'specific', 'section' ), true ) && ! empty( $_POST['page_ids'] ) ) {
			$page_ids = implode( ',', array_filter( array_map( 'absint', (array) $_POST['page_ids'] ) ) );
		}

		$data = array(
			'title'            => isset( $_POST['title'] )            ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '',
			'css'              => isset( $_POST['css'] )              ? wp_strip_all_tags( wp_unslash( $_POST['css'] ) ) : '',
			'notes'            => isset( $_POST['notes'] )            ? sanitize_textarea_field( wp_unslash( $_POST['notes'] ) ) : '',
			'scope'            => $scope,
			'page_ids'         => $page_ids,
			'section_selector' => isset( $_POST['section_selector'] ) ? sanitize_textarea_field( wp_unslash( $_POST['section_selector'] ) ) : '',
			'wrap_output'      => isset( $_POST['wrap_output'] )      ? 1 : 0,
			'enabled'          => isset( $_POST['enabled'] )          ? 1 : 0,
			'priority'         => isset( $_POST['priority'] )         ? intval( $_POST['priority'] ) : 10,
		);

		$notice = $id ? 'updated' : 'added';
		if ( $id ) { CCM_DB::update_snippet( $id, $data ); }
		else       { CCM_DB::insert_snippet( $data ); }

		wp_redirect( add_query_arg( array( 'page' => $this->slug, 'notice' => $notice ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/* ── Delete ── */
	public function handle_delete() {
		if ( ! current_user_can( 'manage_options' ) ) wp_die( 'No access.' );
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		check_admin_referer( 'ccm_delete_' . $id );
		if ( $id ) CCM_DB::delete_snippet( $id );
		wp_redirect( add_query_arg( array( 'page' => $this->slug, 'notice' => 'deleted' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/* ── Toggle ── */
	public function ajax_toggle() {
		check_ajax_referer( 'ccm_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'No access.' );
		$id      = absint( $_POST['id']      ?? 0 );
		$enabled = absint( $_POST['enabled'] ?? 0 );
		if ( ! $id ) wp_send_json_error( 'Invalid ID.' );
		CCM_DB::toggle_snippet( $id, $enabled );
		wp_send_json_success( array( 'enabled' => $enabled ) );
	}

	/**
	 * AJAX: Fetch a page's HTML and extract all IDs and distinctive class names.
	 * Used by the Section Picker in the edit screen.
	 */
	public function ajax_get_sections() {
		check_ajax_referer( 'ccm_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'No access.' );

		$page_id = absint( $_POST['page_id'] ?? 0 );
		if ( ! $page_id ) wp_send_json_error( 'No page ID.' );

		$url = get_permalink( $page_id );
		if ( ! $url ) wp_send_json_error( 'Page not found.' );

		$response = wp_remote_get( $url, array(
			'timeout'    => 15,
			'user-agent' => 'WordPress/CCM-Section-Scanner',
			'sslverify'  => false,
		) );

		if ( is_wp_error( $response ) ) {
			wp_send_json_error( $response->get_error_message() );
		}

		$html = wp_remote_retrieve_body( $response );
		if ( empty( $html ) ) wp_send_json_error( 'Empty response.' );

		// Extract IDs
		$ids = array();
		preg_match_all( '/\bid=["\']([^"\']+)["\']/i', $html, $id_matches );
		if ( ! empty( $id_matches[1] ) ) {
			$ids = array_unique( array_filter( $id_matches[1], function( $id ) {
				// Skip WP/Elementor internal IDs
				$skip = array( 'wpadminbar', 'page', 'content', 'header', 'footer', 'masthead', 'site-navigation', 'primary', 'secondary', 'sidebar', 'menu-', 'skip-' );
				foreach ( $skip as $s ) { if ( strpos( $id, $s ) !== false ) return false; }
				return strlen( $id ) > 2;
			} ) );
			sort( $ids );
		}

		// Extract meaningful block/section class names
		$block_classes = array();
		preg_match_all( '/\bclass=["\']([^"\']+)["\']/i', $html, $class_matches );
		if ( ! empty( $class_matches[1] ) ) {
			$all_classes = array();
			foreach ( $class_matches[1] as $class_str ) {
				$parts = preg_split( '/\s+/', trim( $class_str ) );
				foreach ( $parts as $c ) {
					// Only meaningful structural classes (not Elementor internals)
					if ( strlen( $c ) < 4 ) continue;
					if ( preg_match( '/^(elementor-|e-|bis_|wp-|woocommerce|vc_|fl-)/i', $c ) ) continue;
					if ( preg_match( '/^(active|focus|hover|open|is-|has-|js-)/i', $c ) ) continue;
					$all_classes[] = $c;
				}
			}
			$counted = array_count_values( $all_classes );
			// Only classes used a small number of times (likely structural)
			foreach ( $counted as $class => $count ) {
				if ( $count <= 3 ) $block_classes[] = $class;
			}
			$block_classes = array_unique( $block_classes );
			sort( $block_classes );
		}

		wp_send_json_success( array(
			'ids'     => array_values( $ids ),
			'classes' => array_values( $block_classes ),
			'url'     => $url,
		) );
	}

	/* ── Notices ── */
	public function admin_notices() {
		$screen = get_current_screen();
		if ( ! $screen || strpos( $screen->id, $this->slug ) === false ) return;
		if ( ! isset( $_GET['notice'] ) ) return;
		$messages = array(
			'added'   => array( 'success', 'Snippet added successfully.' ),
			'updated' => array( 'success', 'Snippet updated successfully.' ),
			'deleted' => array( 'warning', 'Snippet deleted.' ),
		);
		$key = sanitize_key( $_GET['notice'] );
		if ( ! isset( $messages[ $key ] ) ) return;
		[ $type, $msg ] = $messages[ $key ];
		printf( '<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr( $type ), esc_html( $msg ) );
	}
}
