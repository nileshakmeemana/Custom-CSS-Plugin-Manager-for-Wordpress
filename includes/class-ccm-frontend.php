<?php
/**
 * Frontend CSS output — Custom CSS Manager v2.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class CCM_Frontend {

	public function __construct() {
		add_action( 'wp_head', array( $this, 'output_css' ), 99 );
	}

	public function output_css() {
		$snippets = CCM_DB::get_snippets( array( 'enabled' => 1 ) );
		if ( empty( $snippets ) ) return;

		$current_id = $this->current_page_id();
		$output     = '';

		foreach ( $snippets as $s ) {
			if ( ! $this->should_output( $s, $current_id ) ) continue;

			$output .= "\n/* CCM: " . esc_html( $s->title ) . " */\n";

			$css      = trim( $s->css );
			$selector = trim( $s->section_selector ?? '' );

			// Section scope: wrap each CSS rule inside the selector OR just
			// prepend the selector to every rule automatically.
			if ( 'section' === $s->scope && $selector && ! empty( $s->wrap_output ) ) {
				$output .= $this->wrap_css_with_selector( $css, $selector ) . "\n";
			} else {
				$output .= $css . "\n";
			}
		}

		if ( $output ) {
			echo '<style id="custom-css-manager">' . "\n" . $output . "\n" . '</style>' . "\n"; // phpcs:ignore
		}
	}

	/**
	 * Decide whether a snippet belongs on the current page.
	 */
	private function should_output( $s, $current_id ) {
		if ( 'all' === $s->scope ) return true;

		// 'specific' and 'section' both require page matching
		if ( in_array( $s->scope, array( 'specific', 'section' ), true ) ) {
			if ( ! $current_id ) return false;
			$ids = array_filter( array_map( 'absint', explode( ',', $s->page_ids ) ) );
			// Empty page_ids on section scope = apply to all pages
			if ( empty( $ids ) ) return 'section' === $s->scope;
			return in_array( $current_id, $ids, true );
		}

		return false;
	}

	/**
	 * Wrap plain CSS rules inside a parent selector.
	 * e.g. ".hero { color:red }" becomes "#section .hero { color:red }"
	 *
	 * Supports multiple parent selectors separated by commas.
	 * Does NOT double-wrap rules that already start with the selector.
	 * Media queries are left unwrapped (passed through).
	 */
	private function wrap_css_with_selector( $css, $parent ) {
		$parents = array_map( 'trim', explode( ',', $parent ) );
		$parents = array_filter( $parents );

		if ( empty( $parents ) ) return $css;

		// Split CSS into rule blocks. Simple regex — good enough for hand-written CSS.
		$blocks  = preg_split( '/(?<=\})\s*/m', $css, -1, PREG_SPLIT_NO_EMPTY );
		$wrapped = '';

		foreach ( $blocks as $block ) {
			$block = trim( $block );
			if ( ! $block ) continue;

			// Pass media / keyframe / supports queries through unchanged
			if ( preg_match( '/^@(media|keyframes|supports|font-face)/i', $block ) ) {
				$wrapped .= $block . "\n";
				continue;
			}

			// Already scoped? pass through.
			$already = false;
			foreach ( $parents as $p ) {
				if ( strpos( $block, $p ) === 0 ) { $already = true; break; }
			}
			if ( $already ) { $wrapped .= $block . "\n"; continue; }

			// Wrap
			$prefix   = implode( ', ', $parents );
			$wrapped .= $prefix . ' ' . $block . "\n";
		}

		return $wrapped;
	}

	private function current_page_id() {
		return ( is_singular() || is_page() ) ? get_the_ID() : 0;
	}
}
