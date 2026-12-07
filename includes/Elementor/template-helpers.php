<?php
/**
 * Template Helper Functions for EazyDocs Elementor Widgets
 * This file contains reusable functions to reduce code duplication in template files.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Render a list of doc items
 *
 * @param array  $doc_items  Array of doc post objects.
 * @param string $class      CSS class for the ul element.
 * @param string $link_class CSS class for the a elements.
 * @param array  $args       Optional rendering arguments (e.g., max_badges).
 */
function ezd_render_doc_items_list( $doc_items, $class = 'ezd-list-unstyled tag_list', $link_class = 'ezd_item_list_title', $args = [] ) {
    if ( empty( $doc_items ) ) {
        return;
    }

    $show_badges       = $args['show_badges'] ?? true;
    $responsive_badges = ! empty( $args['responsive_badges'] );
    $badge_args        = [];
    if ( isset( $args['max_badges'] ) && '' !== $args['max_badges'] ) {
        $badge_args['max_badges'] = absint( $args['max_badges'] );
    }
    if ( $responsive_badges ) {
        $badge_args['wrap'] = true;
    }

    echo '<ul class="' . esc_attr( $class ) . '">';
    foreach ( $doc_items as $doc_item ) {
        echo '<li>';
        echo '<a href="' . esc_url( get_permalink( $doc_item->ID ) ) . '" class="' . esc_attr( $link_class ) . '">';
        if ( $responsive_badges ) {
            echo '<span class="ezd-doc-item-content">';
            echo '<span class="ezd-doc-item-title">' . esc_html( $doc_item->post_title ) . '</span>';
            if ( $show_badges && function_exists( 'ezdpro_badge' ) && ezd_is_premium() ) {
                echo ezdpro_badge( $doc_item->ID, $badge_args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            }
            echo '</span>';
        } else {
            echo esc_html( $doc_item->post_title );
            if ( $show_badges && function_exists( 'ezdpro_badge' ) && ezd_is_premium() ) {
                echo ezdpro_badge( $doc_item->ID, $badge_args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            }
        }
        echo '</a>';
        echo '</li>';
    }
    echo '</ul>';
}

/**
 * Render section title with badge
 *
 * @param object $section Section post object
 * @param string $title_class CSS class for title
 * @param string $badge_text Badge text (e.g., 'Topics')
 * @param bool $show_count Show count of child docs
 */
function ezd_render_section_title( $section, $title_class = 'title', $badge_text = 'Topics', $show_count = true ) {
    if ( empty( $section->post_title ) ) {
        return;
    }

    // Shared ID→parent map instead of a full get_pages() per section card.
    $doc_count = $show_count ? ezd_count_doc_descendants( $section->ID, [ 'publish' ] ) : 0;

    echo '<h4 class="' . esc_attr( $title_class ) . '">';
    echo esc_html( $section->post_title );
    echo '</h4>';

    if ( $show_count && $doc_count > 0 ) {
        echo '<span class="ezd-badge">';
        echo esc_html( $doc_count ) . ' ' . esc_html( $badge_text );
        echo '</span>';
    }
}

/**
 * Render read more button
 *
 * @param string $url URL for the button
 * @param string $text Button text
 * @param string $class CSS class for button
 * @param string $icon Icon HTML
 */
function ezd_render_read_more_btn( $url, $text, $class = 'doc_border_btn', $icon = '<i class="arrow_right"></i>' ) {
    if ( empty( $text ) || empty( $url ) ) {
        return;
    }

    echo '<a href="' . esc_url( $url ) . '" class="' . esc_attr( $class ) . '">';
    echo esc_html( $text );
    echo wp_kses_post( $icon );
    echo '</a>';
}

/**
 * Render the Subscribe button and its modal form for a doc.
 *
 * Reuses the EazyDocs Pro subscription feature by firing the same two actions
 * the shortcode and Gutenberg blocks use. When the Pro subscription feature is
 * inactive no callbacks are attached, so nothing is output.
 *
 * @param array  $settings Widget settings (expects 'show_subscription' and 'subscription_text').
 * @param int    $doc_id   Any doc ID; the top-level parent doc is resolved automatically.
 * @param string $class    Extra CSS class for the button (compact inline variant by default).
 */
function ezd_render_doc_subscription( $settings, $doc_id, $class = 'ezd-block-subscribe' ) {
    if ( ( $settings['show_subscription'] ?? '' ) !== 'yes' || ! function_exists( 'ezd_get_doc_parent_id' ) ) {
        return;
    }

    $parent_id = ezd_get_doc_parent_id( $doc_id );
    $sub_text  = $settings['subscription_text'] ?? '';

    do_action( 'eazydocs_docs_subscription', $parent_id, $class, $sub_text );
    do_action( 'eazydocs_suscription_modal_form', $parent_id );
}

/**
 * Render private/protected doc indicators.
 *
 * Moved to includes/functions.php (always loaded) so the [eazydocs] shortcode
 * can call it on non-Elementor pages. Kept referenced here for discoverability.
 *
 * @see ezd_render_doc_indicators()
 */

/**
 * Get doc items for a section
 *
 * @param int $section_id Section post ID
 * @param array $settings Widget settings
 * @return array
 */
function ezd_get_doc_items( $section_id, $settings = [] ) {
    return get_children( [
        'post_parent'    => $section_id,
        'post_type'      => 'docs',
        'post_status'    => ezd_doc_listing_statuses(),
        'orderby'        => $settings['order_by'] ?? 'menu_order',
        'order'          => $settings['child_order'] ?? 'ASC',
        'posts_per_page' => ! empty( $settings['ppp_doc_items'] ) ? $settings['ppp_doc_items'] : -1,
    ] );
}

/**
 * Render masonry JavaScript
 *
 * @param string $selector CSS selector for masonry containers
 */
function ezd_render_masonry_script( $selector = '.ezd-masonry' ) {
    ?>
    <script>
        ;(function ($) {
            'use strict';

            $(document).ready(function () {
                function ezd_masonry() {
                    $('<?php echo esc_js( $selector ); ?>').each(function () {
                        var $masonry = $(this);
                        var masonryCols = $masonry.attr('ezd-massonry-col');
                        var masonryColumns = parseInt(masonryCols);

                        if ($(window).width() <= 1024) {
                            masonryColumns = 2;
                        }
                        if ($(window).width() <= 768) {
                            masonryColumns = 1;
                        }

                        var count = 0;
                        var content = $masonry.children();

                        var $columnsContainer = $('<div class="ezd-masonry-columns"></div>');

                        content.each(function (index) {
                            count = count + 1;
                            $(this).addClass('ezd-masonry-sort-' + count);

                            if (count === masonryColumns) {
                                count = 0;
                            }
                        });

                        for (var i = 1; i <= masonryColumns; i++) {
                            $columnsContainer.append('<div class="ezd-masonry-' + i + '"></div>');
                        }

                        for (var i = 1; i <= masonryColumns; i++) {
                            $masonry.find('.ezd-masonry-sort-' + i).appendTo($columnsContainer.find('.ezd-masonry-' + i));
                        }

                        $masonry.empty().append($columnsContainer);
                    });
                }
                ezd_masonry();
            });
        })(jQuery);
    </script>
    <?php
}

/**
 * Render background shape/image
 *
 * @param array $settings Settings array containing bg_shape
 * @param string $class CSS class for the image
 * @param string $alt Alt text
 */
function ezd_render_bg_shape( $settings, $class = 'doc_shap_one', $alt = 'curve shape' ) {
    $settings_key = $settings['bg_shape'];

    if ( ! empty( $settings_key['id'] ) ) {
        echo wp_get_attachment_image( $settings_key['id'], 'full', '', [ 'class' => $class ] );
    } elseif ( ! empty( $settings_key['url'] ) && empty( $settings_key['id'] ) ) {
        $class_attr = ! empty( $class ) ? 'class="' . esc_attr( $class ) . '"' : '';
        $img_url = isset( $settings_key['url'] ) ? esc_url( $settings_key['url'] ) : '';
        $alt_attr = isset( $alt ) ? esc_attr( $alt ) : '';

        echo '<img src="' . $img_url . '" ' . $class_attr . ' alt="' . $alt_attr . '">';
    }
}

/**
 * Render scroller buttons for tab navigation
 *
 * @param string $direction 'left' or 'right'
 * @param string $icon_class Icon class for the arrow
 */
function ezd_render_scroller_btn( $direction = 'left', $icon_class = '' ) {
    if ( empty( $icon_class ) ) {
        $icon_class = ( $direction === 'left' ) ? 'arrow_carrot-left' : 'arrow_carrot-right';
    }

    echo '<span class="scroller-btn ' . esc_attr( $direction ) . '"><i class="' . esc_attr( $icon_class ) . '"></i></span>';
}