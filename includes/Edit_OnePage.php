<?php
namespace EazyDocs;

/**
 * Cannot access directly.
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class Edit_OnePage
 *
 * @package EazyDocs
 */
class Edit_OnePage {
    public function __construct() {
        add_action( 'admin_init', [ $this, 'edit_doc_one_page' ] );
    }

    /**
     * Helper to clean special characters
     */
    private function ezd_chrEncode( $data ) {
        if ( ! is_string( $data ) ) {
            return $data;
        }

        $replacements = [
            'â€™'   => '&#39;',
            'Ã©'    => 'é',
            'â€'    => '-',
            '-œ'    => '&#34;',
            'â€œ'   => '&#34;',
            'Ãª'    => 'ê',
            'Ã¶'    => 'ö',
            'â€¦'   => '...',
            '-¦'    => '...',
            'â€“'   => '–',
            'â€²s'  => '’',
            '-²s'   => '’',
            'â€˜'   => '&#39;',
            '-˜'    => '&#39;',
            '-“'    => '-',
            'Ã¨'    => 'è',
            'ï¼ˆ'  => '(',
            'ï¼‰'  => ')',
            'â€¢'   => '&bull;',
            '-¢'    => '&bull;',
            'Â§ï‚§' => '&bull;',
            'Â®'    => '&reg;',
            'â„¢'   => '&trade;',
            'Ã±'    => 'ñ',
            'Å‘s'   => 'ő',
            '\\"'   => '&quot;',
            "\r"    => '',
            "\\r"   => '',
            "\n"    => '',
            "\\n"   => '',
            "\\'"   => '',
            "\\"    => '',
        ];

        return strtr( $data, $replacements );
    }

    public function edit_doc_one_page() {

        if (
            ! empty($_GET['edit_docs']) &&
            ! empty($_GET['edit_onepage']) &&
            $_GET['edit_onepage'] === 'yes' &&
            ! empty($_GET['doc_id']) &&
            ! empty($_GET['_wpnonce']) &&
            wp_verify_nonce( wp_unslash($_GET['_wpnonce']), absint($_GET['doc_id']) ) &&
            current_user_can( 'edit_post', absint( $_GET['doc_id'] ) )
        ) {

            $page_id = absint( $_GET['doc_id'] );

            $raw_layout             = ( isset( $_GET['layout'] ) && is_scalar( $_GET['layout'] ) ) ? wp_unslash( $_GET['layout'] ) : '';
            $raw_content_type       = ( isset( $_GET['content_type'] ) && is_scalar( $_GET['content_type'] ) ) ? wp_unslash( $_GET['content_type'] ) : '';
            $raw_content_type_right = ( isset( $_GET['shortcode_right'] ) && is_scalar( $_GET['shortcode_right'] ) ) ? wp_unslash( $_GET['shortcode_right'] ) : '';

            $layout = function_exists( 'ezd_sanitize_onepage_doc_layout' )
                ? ezd_sanitize_onepage_doc_layout( $raw_layout )
                : ( in_array( sanitize_key( (string) $raw_layout ), [ 'classic-onepage-layout', 'fullscreen-layout', 'default-layout' ], true ) ? sanitize_key( (string) $raw_layout ) : '' );
            $content_type = function_exists( 'ezd_sanitize_onepage_content_type' )
                ? ezd_sanitize_onepage_content_type( $raw_content_type, 'left' )
                : ( in_array( sanitize_key( (string) $raw_content_type ), [ 'widget_data', 'string_data' ], true ) ? sanitize_key( (string) $raw_content_type ) : '' );
            $content_type_right = function_exists( 'ezd_sanitize_onepage_content_type' )
                ? ezd_sanitize_onepage_content_type( $raw_content_type_right, 'right' )
                : ( in_array( sanitize_key( (string) $raw_content_type_right ), [ 'widget_data_right', 'string_data_right', 'shortcode_right' ], true ) ? sanitize_key( (string) $raw_content_type_right ) : '' );

            // --- Right-side content ---
            if ( $content_type_right === 'widget_data_right' ) {
                $shortcode_content_right = ( isset( $_GET['right_side_sidebar'] ) && is_scalar( $_GET['right_side_sidebar'] ) ) ? wp_unslash( $_GET['right_side_sidebar'] ) : '';
            } elseif ( $content_type_right === 'shortcode_right' ) {
                $shortcode_content_right = 'doc_sidebar';
            } else {
                // Keep raw slashed $_GET value for ezd_chrEncode() before 6-char &quot; trimming.
                $page_content_rights     = ( isset( $_GET['shortcode_content_right'] ) && is_scalar( $_GET['shortcode_content_right'] ) ) ? $_GET['shortcode_content_right'] : '';
                $page_content_right      = substr( $this->ezd_chrEncode( $page_content_rights ), 6 );
                $shortcode_content_right = substr_replace( $page_content_right, "", -6 );
                $shortcode_content_right = str_replace( ['style@',';hash;'], ['style=','#'], $shortcode_content_right );
            }

            // --- Left-side content ---
            if ( $content_type === 'widget_data' ) {
                $page_content = ( isset( $_GET['left_side_sidebar'] ) && is_scalar( $_GET['left_side_sidebar'] ) ) ? wp_unslash( $_GET['left_side_sidebar'] ) : '';
            } else {
                // Keep raw slashed $_GET value for ezd_chrEncode() before 6-char &quot; trimming.
                $page_contents = ( isset( $_GET['edit_content'] ) && is_scalar( $_GET['edit_content'] ) ) ? $_GET['edit_content'] : '';
                $page_content  = substr( $this->ezd_chrEncode( $page_contents ), 6 );
                $page_content  = substr_replace( $page_content, "", -6 );
                $page_content  = str_replace( ['style@',';hash;'], ['style=','#'], $page_content );
            }

            // Only edit onepage-docs type
            if ( 'onepage-docs' !== get_post_type( $page_id ) ) {
                return;
            }

            // Save metadata: store HTML & shortcodes as-is
            if ( ! empty( $layout ) ) {
                update_post_meta( $page_id, 'ezd_doc_layout', $layout );
            }
            if ( ! empty( $content_type ) ) {
                update_post_meta( $page_id, 'ezd_doc_content_type', $content_type );
            }
            $has_left_content_input = isset( $_GET['edit_content'] ) || isset( $_GET['left_side_sidebar'] );
            if ( $has_left_content_input ) {
                // Persist empty values too, so clearing the optional field removes old content.
                update_post_meta( $page_id, 'ezd_doc_left_sidebar', wp_kses_post( $page_content ) );
            }
            $has_right_content_input = isset( $_GET['shortcode_content_right'] ) || isset( $_GET['right_side_sidebar'] ) || 'shortcode_right' === $content_type_right;
            if ( $has_right_content_input ) {
                // Persist empty values too, so clearing the optional field removes old content.
                update_post_meta( $page_id, 'ezd_doc_content_box_right', wp_kses_post( $shortcode_content_right ) );
            }
            if ( ! empty( $content_type_right ) ) {
                update_post_meta( $page_id, 'ezd_doc_content_type_right', $content_type_right );
            }

            wp_safe_redirect( admin_url( 'edit.php?post_type=onepage-docs' ) );
            exit;
        }
    }
}
