<?php
/**
 * @package Show Custom Maintenance, Coming Soon Or Notice
 * @version 1.0
 */
if ( ! function_exists( 'dlck_divi_layout_has_post_wrapper' ) ) {
	/**
	 * Check the outer Divi layout wrapper before adding one.
	 */
	function dlck_divi_layout_has_post_wrapper( string $html ): bool {
		if ( ! preg_match( '/^\s*(?:<!--.*?-->\s*)*<div\b/is', $html ) ) {
			return false;
		}
		if ( class_exists( 'WP_HTML_Tag_Processor' ) && method_exists( 'WP_HTML_Tag_Processor', 'has_class' ) ) {
			$tags = new WP_HTML_Tag_Processor( $html );
			if ( ! $tags->next_tag() || $tags->get_tag() !== 'DIV' ) {
				return false;
			}
			if ( $tags->has_class( 'et-boc' ) ) {
				if ( ! $tags->next_tag() || $tags->get_tag() !== 'DIV' ) {
					return false;
				}
				if ( $tags->has_class( 'et_builder_outer_content' ) ) {
					if ( ! $tags->next_tag() || $tags->get_tag() !== 'DIV' ) {
						return false;
					}
				}
			}
			return $tags->has_class( 'et-l--post' );
		}

		// Older WordPress versions may lack the tag processor's class support.
		$offset = 0;
		for ( $i = 0; $i < 3; $i++ ) {
			if ( ! preg_match( '~\G\s*(?:<!--.*?-->\s*)*<div\b((?:[^>"\']|"[^"]*"|\'[^\']*\')*)>~is', $html, $tag, 0, $offset ) ) {
				return false;
			}
			$offset += strlen( $tag[0] );
			if ( ! preg_match( '/\sclass\s*=\s*(["\'])(.*?)\1/is', $tag[1], $class ) ) {
				return false;
			}
			$classes = preg_split( '/\s+/', trim( $class[2] ) );
			if ( in_array( 'et-l--post', $classes, true ) ) {
				return true;
			}
			if ( ! in_array( 'et-boc', $classes, true ) && ! in_array( 'et_builder_outer_content', $classes, true ) ) {
				return false;
			}
		}
		return false;
	}
}

// Ensure helper exists to render a Divi Library layout.
if ( ! function_exists( 'dlck_display_divi_section' ) ) {
	/**
	 * Render a Divi layout/section by post ID.
	 *
	 * @param int $layout_id Divi Library post ID.
	 * @return void
	 */
	function dlck_display_divi_section( $layout_id ) {
		$layout_id = absint( $layout_id );
		if ( ! $layout_id ) {
			return;
		}

		$content = get_post_field( 'post_content', $layout_id );
		if ( ! $content ) {
			return;
		}

		$rendered = apply_filters( 'the_content', $content );
		// Divi can omit the layout wrapper when the underlying page does not use the builder.
		if (
			get_post_type( $layout_id ) === 'et_pb_layout'
			&& function_exists( 'et_builder_get_layout_opening_wrapper' )
			&& function_exists( 'et_builder_get_layout_closing_wrapper' )
			&& ! dlck_divi_layout_has_post_wrapper( $rendered )
		) {
			$rendered = et_builder_get_layout_opening_wrapper( 'page' ) . $rendered . et_builder_get_layout_closing_wrapper( 'page' );
		}
		echo $rendered;
	}
}

// Only run when explicitly activated by the calling code.
if ( ! defined( 'DLCK_MAINTENANCE_LAYOUT_ACTIVE' ) || ! DLCK_MAINTENANCE_LAYOUT_ACTIVE ) {
	return;
}

$dlck_site_availability_mode = function_exists( 'dlck_get_option' ) ? sanitize_key( (string) dlck_get_option( 'dlck_site_availability_mode', 'maintenance' ) ) : 'maintenance';
if ( $dlck_site_availability_mode === 'coming_soon' ) {
	status_header( 200 );
} else {
	status_header( 503 );
	header( 'Retry-After: 240' );
}
nocache_headers();

if ( ! function_exists( 'dlck_maintenance_override_footer' ) ) {
	function dlck_maintenance_override_footer() {
		?>
  <style type="text/css">
  #main-header,#top-header, #main-footer {display:none !important;}
#page-container {padding-top:0!important;}
  </style>
		<?php
	}
}
add_action( 'wp_footer', 'dlck_maintenance_override_footer' );
get_header();
dlck_display_divi_section( $dlck_maintenance_layout_val );
get_footer();
if ( ! did_action( 'wp_footer' ) ) {
	$header_template        = locate_template( 'header.php' );
	$footer_template        = locate_template( 'footer.php' );
	$parent_header_template = trailingslashit( get_template_directory() ) . 'header.php';
	$parent_footer_template = trailingslashit( get_template_directory() ) . 'footer.php';
	$uses_parent_header = $header_template && realpath( $header_template ) === realpath( $parent_header_template );
	$uses_parent_footer = $footer_template && realpath( $footer_template ) === realpath( $parent_footer_template );
	$has_theme_builder_override = function_exists( 'et_theme_builder_overrides_layout' )
		&& defined( 'ET_THEME_BUILDER_HEADER_LAYOUT_POST_TYPE' )
		&& defined( 'ET_THEME_BUILDER_FOOTER_LAYOUT_POST_TYPE' )
		&& ( et_theme_builder_overrides_layout( ET_THEME_BUILDER_HEADER_LAYOUT_POST_TYPE ) || et_theme_builder_overrides_layout( ET_THEME_BUILDER_FOOTER_LAYOUT_POST_TYPE ) );
	if ( $uses_parent_footer && $has_theme_builder_override ) {
		if ( ! did_action( 'et_after_main_content' ) ) {
			do_action( 'et_after_main_content' );
		}
		if ( $uses_parent_header ) {
			$main_area_is_open = ! is_page_template( 'page-template-blank.php' )
				&& ( ! function_exists( 'et_builder_is_product_tour_enabled' ) || ! et_builder_is_product_tour_enabled() );
			if ( $main_area_is_open ) {
				echo '</div>';
			}
			echo '</div>';
		}
		wp_footer();
		echo '</body></html>';
	}
}
exit;
