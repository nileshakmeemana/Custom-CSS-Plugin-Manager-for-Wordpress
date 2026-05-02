<?php
/**
 * Database layer for Custom CSS Manager v2.
 *
 * Scope values:
 *   'all'      — every page on the site
 *   'specific' — chosen pages/posts only
 *   'section'  — specific CSS selector(s) on chosen pages
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class CCM_DB {

	public static function create_table() {
		global $wpdb;
		$table   = $wpdb->prefix . CCM_DB_TABLE;
		$charset = $wpdb->get_charset_collate();

		// section_selector: CSS selector(s) to scope the snippet inside (comma-separated)
		// wrap_output:      1 = wrap css rules with the selector automatically
		$sql = "CREATE TABLE IF NOT EXISTS {$table} (
			id               BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			title            VARCHAR(255)        NOT NULL DEFAULT '',
			css              LONGTEXT            NOT NULL,
			scope            VARCHAR(20)         NOT NULL DEFAULT 'all',
			page_ids         LONGTEXT            NOT NULL DEFAULT '',
			section_selector LONGTEXT            NOT NULL DEFAULT '',
			wrap_output      TINYINT(1)          NOT NULL DEFAULT 0,
			enabled          TINYINT(1)          NOT NULL DEFAULT 1,
			priority         INT(11)             NOT NULL DEFAULT 10,
			notes            TEXT                NOT NULL DEFAULT '',
			created_at       DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at       DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY (id)
		) {$charset};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );

		// Upgrade: add new columns to existing installs
		$columns = $wpdb->get_col( "SHOW COLUMNS FROM {$table}", 0 ); // phpcs:ignore
		if ( ! in_array( 'section_selector', $columns, true ) ) {
			$wpdb->query( "ALTER TABLE {$table} ADD COLUMN section_selector LONGTEXT NOT NULL DEFAULT '' AFTER page_ids" ); // phpcs:ignore
		}
		if ( ! in_array( 'wrap_output', $columns, true ) ) {
			$wpdb->query( "ALTER TABLE {$table} ADD COLUMN wrap_output TINYINT(1) NOT NULL DEFAULT 0 AFTER section_selector" ); // phpcs:ignore
		}
		if ( ! in_array( 'notes', $columns, true ) ) {
			$wpdb->query( "ALTER TABLE {$table} ADD COLUMN notes TEXT NOT NULL DEFAULT '' AFTER priority" ); // phpcs:ignore
		}

		update_option( 'ccm_db_version', CCM_VERSION );
	}

	public static function drop_table() {
		global $wpdb;
		$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . CCM_DB_TABLE ); // phpcs:ignore
		delete_option( 'ccm_db_version' );
	}

	public static function get_snippets( $args = array() ) {
		global $wpdb;
		$table    = $wpdb->prefix . CCM_DB_TABLE;
		$defaults = array( 'orderby' => 'priority', 'order' => 'ASC', 'enabled' => null );
		$args     = wp_parse_args( $args, $defaults );

		$where   = '';
		if ( null !== $args['enabled'] ) {
			$where = $wpdb->prepare( 'WHERE enabled = %d', (int) $args['enabled'] );
		}
		$orderby = sanitize_sql_orderby( $args['orderby'] . ' ' . $args['order'] ) ?: 'priority ASC';
		return $wpdb->get_results( "SELECT * FROM {$table} {$where} ORDER BY {$orderby}" ); // phpcs:ignore
	}

	public static function get_snippet( $id ) {
		global $wpdb;
		$table = $wpdb->prefix . CCM_DB_TABLE;
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) );
	}

	public static function insert_snippet( $data ) {
		global $wpdb;
		$wpdb->insert( $wpdb->prefix . CCM_DB_TABLE, self::sanitize( $data ) );
		return $wpdb->insert_id;
	}

	public static function update_snippet( $id, $data ) {
		global $wpdb;
		return $wpdb->update( $wpdb->prefix . CCM_DB_TABLE, self::sanitize( $data ), array( 'id' => (int) $id ) );
	}

	public static function delete_snippet( $id ) {
		global $wpdb;
		return $wpdb->delete( $wpdb->prefix . CCM_DB_TABLE, array( 'id' => (int) $id ) );
	}

	public static function toggle_snippet( $id, $enabled ) {
		global $wpdb;
		return $wpdb->update( $wpdb->prefix . CCM_DB_TABLE, array( 'enabled' => (int) $enabled ), array( 'id' => (int) $id ) );
	}

	private static function sanitize( $data ) {
		$clean = array();
		$map   = array(
			'title'            => 'sanitize_text_field',
			'notes'            => 'sanitize_textarea_field',
			'css'              => null, // handled below
			'scope'            => null,
			'page_ids'         => null,
			'section_selector' => 'sanitize_textarea_field',
			'wrap_output'      => 'absint',
			'enabled'          => 'absint',
			'priority'         => 'intval',
		);
		foreach ( $map as $key => $fn ) {
			if ( ! isset( $data[ $key ] ) ) continue;
			if ( $fn ) {
				$clean[ $key ] = $fn( $data[ $key ] );
			} elseif ( 'css' === $key ) {
				$clean['css'] = wp_strip_all_tags( $data['css'] );
			} elseif ( 'scope' === $key ) {
				$clean['scope'] = in_array( $data['scope'], array( 'all', 'specific', 'section' ), true ) ? $data['scope'] : 'all';
			} elseif ( 'page_ids' === $key ) {
				$ids = array_filter( array_map( 'absint', explode( ',', $data['page_ids'] ) ) );
				$clean['page_ids'] = implode( ',', $ids );
			}
		}
		return $clean;
	}
}
