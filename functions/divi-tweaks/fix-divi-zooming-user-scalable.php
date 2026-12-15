<?php
/**
 * @package Fix Divi user-scalable=”no” problem https://divilover.com/how-to-fix-the-user-scalableno-accessibility-error-in-divi-one-simple-code-snippet/
 * @version 1.0
 */

if ( ! function_exists( 'dlck_fix_divi_zooming_should_override_viewport' ) ) :
	/**
	 * Skip override inside Visual Builder so Divi controls its own viewport.
	 */
	function dlck_fix_divi_zooming_should_override_viewport(): bool {
		return ! ( function_exists( 'dlck_is_divi_visual_builder_request' ) && dlck_is_divi_visual_builder_request() );
	}
endif;

if ( ! function_exists( 'dlck_fix_divi_zooming_accessibility_can_load' ) ) :
	/**
	 * Remember the result Divi Accessibility actually uses for its pinch zoom feature.
	 */
	function dlck_fix_divi_zooming_accessibility_can_load( $can_load, $option ) {
		if ( 'pinch_zoom' === $option ) {
			$GLOBALS['dlck_divi_accessibility_pinch_zoom_can_load'] = (bool) $can_load;
		}

		return $can_load;
	}

	add_filter( 'divi_accessibility_can_load', 'dlck_fix_divi_zooming_accessibility_can_load', PHP_INT_MAX, 2 );
endif;

if ( ! function_exists( 'dlck_fix_divi_zooming_has_accessibility_viewport_callback' ) ) :
	/**
	 * Detect the standalone plugin's viewport emitter, including legacy releases.
	 */
	function dlck_fix_divi_zooming_has_accessibility_viewport_callback(): bool {
		$head = $GLOBALS['wp_filter']['wp_head'] ?? null;

		if ( ! ( $head instanceof WP_Hook ) ) {
			return false;
		}

		foreach ( $head->callbacks as $callbacks ) {
			foreach ( $callbacks as $callback ) {
				$function = $callback['function'] ?? null;

				if (
					is_array( $function ) &&
					isset( $function[0], $function[1] ) &&
					is_object( $function[0] ) &&
					'accessible_viewport_meta' === $function[1] &&
					is_a( $function[0], 'Divi_Accessibility_Public' )
				) {
					return true;
				}
			}
		}

		return false;
	}
endif;

if ( ! function_exists( 'dlck_fix_divi_zooming_remove_default_viewport_meta' ) ) :
	/**
	 * Remove Divi's default viewport meta tag when this tweak is active.
	 */
	function dlck_fix_divi_zooming_remove_default_viewport_meta(): void {
		if ( ! dlck_fix_divi_zooming_should_override_viewport() ) {
			return;
		}

		remove_action( 'wp_head', 'et_add_viewport_meta' );
	}

	add_action( 'wp_loaded', 'dlck_fix_divi_zooming_remove_default_viewport_meta' );
endif;

if ( ! function_exists( 'dlck_fix_divi_zooming_output_accessible_viewport_meta' ) ) :
	/**
	 * Output a zoom-friendly viewport meta tag.
	 */
	function dlck_fix_divi_zooming_output_accessible_viewport_meta(): void {
		static $did_output = false;

		if ( $did_output || ! dlck_fix_divi_zooming_should_override_viewport() ) {
			return;
		}

		if ( defined( 'DA11Y_VIEWPORT_META_OUTPUT_ACTION' ) ) {
			if ( did_action( DA11Y_VIEWPORT_META_OUTPUT_ACTION ) ) {
				return;
			}
		} elseif ( dlck_fix_divi_zooming_has_accessibility_viewport_callback() ) {
				$accessibility_can_load = $GLOBALS['dlck_divi_accessibility_pinch_zoom_can_load'] ?? null;

				if ( null === $accessibility_can_load || $accessibility_can_load ) {
					return;
				}
		}

		$did_output = true;
		echo '<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=1" />';
		do_action( 'lc_tweaks_accessible_viewport_meta_output' );
	}

	add_action( 'wp_head', 'dlck_fix_divi_zooming_output_accessible_viewport_meta', PHP_INT_MAX );
endif;
