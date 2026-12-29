<?php
$comment_visibility      = ezd_get_opt( 'enable-comment', '1' );
$reading_time_visibility = ( '1' == ezd_get_opt( 'enable-reading-time', '1' ) && ! post_password_required() ) ? '1' : '0';
$views_visibility        = ezd_get_opt( 'enable-views', '1' );
$sidebar_toggle          = ezd_get_opt( 'toggle_visibility', '1' );
$layout                  = ezd_get_opt( 'docs_single_layout', 'both_sidebar' );
$is_doc_title			 = ezd_get_opt( 'is_doc_title', true );
$is_doc_contribution	 = ezd_is_promax() ? ezd_get_opt( 'is_doc_contribution', false ) : false;
$is_selected_comment 	 = ezd_get_opt( 'enable-selected-comment', false );
$is_ai_summary_meta	 = ezd_is_promax() ? ezd_get_opt( 'enable-ai-summary', false ) : false;
$selected_comment_active = $is_selected_comment == true ? 'selected-comment-active' : '';
$current_parent_id  	 = wp_get_post_parent_id( get_the_ID() );

$is_meta_visible 		 = false;
if ( $reading_time_visibility == '1' || $views_visibility == '1' || $is_doc_contribution || $is_selected_comment || $is_ai_summary_meta ) {
	$is_meta_visible = true;
}

$is_parent_doc = false;
if ( ezd_get_opt('is_parent_doc', 1) && $current_parent_id ) {
	$is_parent_doc = true;
}

if ( $sidebar_toggle == 1 ) :
	if ( ! empty( $layout == 'left_sidebar' ) || ! empty( $layout == 'both_sidebar' ) ) : ?>
        <div class="left-sidebar-toggle">
            <span class="left-arrow arrow_triangle-left" title="<?php esc_attr_e( 'Hide category', 'eazydocs' ); ?>" style="display: block;"></span>
            <span class="right-arrow arrow_triangle-right" title="<?php esc_attr_e( 'Show category', 'eazydocs' ); ?>" style="display: none;"></span>
        </div>
	<?php
	endif;
endif;
?>

<article class="shortcode_info" itemscope itemtype="http://schema.org/Article">
	<div class="doc-post-content <?php echo esc_attr( $selected_comment_active ); ?>" id="post">

		<?php 
		if ( $is_parent_doc || $is_meta_visible || $is_doc_title ) :
			?>
			<div class="shortcode_title">
				<?php
				if ( $is_parent_doc ) : ?>
					<a class="ezd-doc-badge" href="<?php the_permalink($current_parent_id) ?>">
						<?php echo esc_html(get_the_title($current_parent_id)) ?>
					</a>
					<?php
				endif;

				if ( $is_doc_title ) {
					the_title( '<h1>', '</h1>' );
				}

				if ( $is_meta_visible ) : ?>
					<div class="ezd-meta dot-sep">
						<?php
						if ( $reading_time_visibility == '1' ) : ?>
							<span class="read-time ezd-sep">
								<?php esc_html_e( 'Estimated reading: ', 'eazydocs' );
								ezd_reading_time(); ?>
							</span>
							<?php
						endif;

						if ( $views_visibility == '1' ) : ?>
							<span class="views ezd-sep">
								<?php echo esc_html(eazydocs_get_post_view()); ?>
							</span>
							<?php
						endif;

						if( ! empty( $is_doc_contribution ) ) {
							do_action( 'eazydocs_docs_contributor', get_the_ID() );
						}

						if ( $is_selected_comment ) {
							do_action( 'ezd_selected_comment_switcher_meta' );
						}

						do_action( 'eazydocs_reviewed_by_meta', get_the_ID() );

						if ( $is_ai_summary_meta ) {
							do_action( 'eazydocs_ai_summary_meta', get_the_ID() );
						}
						?>
					</div>
					<?php
				endif;
				?>
			</div>
			<?php 
		endif;
		?>

		<div class="doc-scrollable editor-content">
			<?php
			if ( has_post_thumbnail() && ezd_get_opt( 'is_featured_image' ) == '1' ) {
				the_post_thumbnail( 'full', array( 'class' => 'mb-3' ) );
			}
			?>

			<div class="doc-content-wrap">
				<?php
				if ( ezd_get_opt( 'is_excerpt' ) == '1' && has_excerpt() ) {
					?>
					<p class="doc-excerpt ezd-alert ezd-alert-info">
						<strong><?php echo esc_html( ezd_get_opt( 'excerpt_label', esc_html__( 'Summary: ', 'eazydocs' ) ) ); ?></strong>
						<?php echo wp_kses_post( get_the_excerpt() ); ?>
					</p>
					<?php
				}
				the_content();
				?>
			</div>

            <?php
            // Attachment Accordion
            if ( ezd_is_premium() ) {
                do_action( 'eazydocs_attachment_accordion', get_the_ID() );
            }
            
			// Footnote
			do_action( 'eazydocs_footnote', get_the_ID() );

            // Single Doc Home
			eazydocs_get_template_part( 'single-doc-home' );

			global $post;

			// Cheap existence check instead of rendering the whole child tree just
			// to test it for truthiness (it was rendered again below). Skipped
			// entirely when the Articles section can't show.
			$children = false;
			if ( ezd_get_opt( 'is_articles', 1 ) && $post->post_parent != 0 ) {
				$can_read_private = current_user_can( 'docs' === $post->post_type ? 'read_private_docs' : 'read_private_posts' );
				$children         = (bool) get_posts( array(
					'post_type'              => $post->post_type,
					'post_parent'            => absint( $post->ID ),
					'post_status'            => $can_read_private ? array( 'publish', 'private' ) : array( 'publish' ),
					'posts_per_page'         => 1,
					'fields'                 => 'ids',
					'no_found_rows'          => true,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
					'suppress_filters'       => false, // Let WPML/Polylang scope by language.
				) );
			}

			if ( $children ) {
				echo '<div class="details_cont ent recently_added" id="content_elements">';
				echo '<h4 class="c_head">' . esc_html( ezd_get_opt('articles_title', esc_html__( 'Articles', 'eazydocs' )) ) . '</h4>';
				echo '<ul class="article_list">';
                $args = array(
                    'title_li' => '',
                    'order' => 'menu_order',
                    'child_of' => absint($post->ID),
                    'echo' => 0,
                    'post_type' => esc_attr($post->post_type),
                );
                if ( class_exists( 'EazyDocs_Article_Walker' ) ) {
                    $args['walker'] = new EazyDocs_Article_Walker();
                }
				echo wp_kses_post(ezd_list_pages( $args ));
				echo '</ul>';
				echo '</div>';
			}
			wp_link_pages( array(
				'before' => '<div class="page-links">' . esc_html__( 'Docs:', 'eazydocs' ),
				'after'  => '</div>',
			) );
			?>
		</div>

		<?php do_action( 'ezd_selected_comment_lists', get_the_ID() ); ?>

	</div>
	<?php eazydocs_get_template_part( 'content-feedback' ); ?>
</article>

<?php
eazydocs_get_template_part( 'content-related' );

if ( $comment_visibility == '1' )  :
	if ( comments_open() || get_comments_number() )  :
		?>
        <div class="eazydocs-comments-wrap">
			<?php ezd_get_comments_template(); ?>
        </div>
	<?php
	endif;
endif;

