<?php
/**
 * Cannot access directly.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ppp_column     = ! empty( $settings['ppp_column'] ) ? $settings['ppp_column'] : '3';
$articles_limit = ! empty( $settings['doc_items_articles'] ) ? absint( $settings['doc_items_articles'] ) : 4;
$show_count     = ( $settings['md_show_article_count'] ?? 'yes' ) === 'yes';
$show_rd_time   = ( $settings['md_show_read_time'] ?? 'yes' ) === 'yes';
$hide_empty     = ( $settings['md_hide_empty_docs'] ?? '' ) === 'yes';

// Restricted docs visibility / display toggles.
$show_private   = ezd_setting_enabled( $settings, 'md_show_private_docs' );
$show_protected = ezd_setting_enabled( $settings, 'md_show_protected_docs' );
$show_badge     = ezd_setting_enabled( $settings, 'md_show_status_badge' );
$show_lock      = ezd_setting_enabled( $settings, 'md_show_lock_icon' );
$doc_statuses   = ezd_doc_listing_statuses( $show_private );
?>

<div class="eazydocs_shortcode">
	<div class="ezd-grid ezd-column-<?php echo esc_attr( $ppp_column ); ?> ezd-card-grid-7">
		<?php
		$exclude_ids = array_map( 'absint', (array) $doc_exclude );

		$parent_args = new WP_Query(
			array(
				'post_type'      => 'docs',
				'posts_per_page' => $doc_number,
				'post_status'    => $doc_statuses,
				'orderby'        => $order_by ?? 'menu_order',
				'order'          => $doc_order ?? 'ASC',
				'post_parent'    => 0,
				'post__not_in'   => ! empty( $empty_doc_ids ) ? $empty_doc_ids : [],
			)
		);

		if ( ! empty( $exclude_ids ) && ! empty( $parent_args->posts ) ) {
			$parent_args->posts      = array_values(
				array_filter(
					$parent_args->posts,
					function ( $p ) use ( $exclude_ids ) {
						return ! in_array( absint( $p->ID ), $exclude_ids, true );
					}
				)
			);
			$parent_args->post_count = count( $parent_args->posts );
		}

		// Drop password-protected (and, when disabled, private) parents per the toggles.
		$parent_args->posts      = ezd_filter_doc_visibility( $parent_args->posts, $show_private, $show_protected );
		$parent_args->post_count = count( $parent_args->posts );

		if ( $parent_args->have_posts() ) :
			$parent_ids        = ! empty( $parent_args->posts ) ? wp_list_pluck( $parent_args->posts, 'ID' ) : [];
			$descendant_counts = ! empty( $parent_ids ) ? ezd_get_docs_descendant_counts( $parent_ids, $doc_statuses ) : [];
			$grouped_articles  = ! empty( $parent_ids ) ? ezd_get_children_grouped(
				$parent_ids,
				array(
					'post_status'    => $doc_statuses,
					'orderby'        => $order_by ?? 'menu_order',
					'order'          => $child_order ?? 'ASC',
					'numberposts'    => $articles_limit,
				)
			) : [];

			while ( $parent_args->have_posts() ) :
				$parent_args->the_post();
				$doc_id        = get_the_ID();
				$article_count = $descendant_counts[ $doc_id ] ?? 0;

				// Skip docs without any child docs when "Hide Empty Docs" is enabled.
				if ( $hide_empty && 0 === $article_count ) {
					continue;
				}

				// Direct children for the visible article list (limited by control).
				$direct_articles = $grouped_articles[ $doc_id ] ?? array();
				$direct_articles = ezd_filter_doc_visibility( $direct_articles, $show_private, $show_protected );

				// Avg read time: total word count across all articles ÷ 200 wpm (only computed when enabled).
				$avg_read_time = 0;
				if ( $show_rd_time && $article_count > 0 ) {
					$all_children = get_pages(
						array(
							'child_of'    => $doc_id,
							'post_type'   => 'docs',
							'post_status' => $doc_statuses,
						)
					);
					$all_children = ezd_filter_doc_visibility( $all_children, $show_private, $show_protected );
					if ( ! empty( $all_children ) ) {
						$total_words    = 0;
						$readable_count = 0;
						foreach ( $all_children as $child ) {
							if ( post_password_required( $child ) ) {
								continue;
							}
							$total_words += str_word_count( wp_strip_all_tags( $child->post_content ) );
							++$readable_count;
						}
						if ( $readable_count > 0 ) {
							$avg_read_time = max( 1, (int) ceil( ( $total_words / $readable_count ) / 200 ) );
						}
					}
				}
				?>
				<div class="ezd-docs-card <?php echo esc_attr( ezd_doc_status_classes( $doc_id ) ); ?>">

					<?php ezd_render_doc_indicators( $doc_id, $show_lock ); ?>

					<div class="ezd-docs-card__head">

						<?php if ( has_post_thumbnail( $doc_id ) ) : ?>
							<div class="ezd-docs-card__icon">
								<?php echo get_the_post_thumbnail( $doc_id, array( 52, 52 ) ); ?>
							</div>
						<?php endif; ?>

						<div class="ezd-docs-card__info">
							<h3 class="ezd-docs-card__title ezd_item_title">
								<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
							</h3>
							<?php echo ezd_doc_status_badge( $doc_id, $show_badge ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

							<?php if ( $show_count ) : ?>
								<span class="ezd-badge">
									<?php
									echo esc_html(
										$article_count . ' ' . _n( 'article', 'articles', $article_count, 'eazydocs' )
									);
									?>
								</span>
							<?php endif; ?>

							<?php if ( $show_rd_time && $avg_read_time > 0 ) : ?>
								<div class="ezd-docs-card__meta">
									<span class="ezd-docs-card__readtime">
										<?php
										echo esc_html(
											sprintf(
												/* translators: %d: average minutes to read */
												_n( '%d minute average read', '%d minutes average read', $avg_read_time, 'eazydocs' ),
												$avg_read_time
											)
										);
										?>
									</span>
								</div>
							<?php endif; ?>
						</div>

					</div><!-- /.ezd-docs-card__head -->

					<?php if ( ! empty( $direct_articles ) ) : ?>
						<div class="ezd-docs-card__sep"></div>
						<ul class="ezd-docs-card__articles ezd-list-unstyled">
							<?php
							$show_doc_badges = ( $settings['md_show_doc_badges'] ?? 'yes' ) === 'yes';
							foreach ( $direct_articles as $article ) :
								?>
								<li>
									<a href="<?php echo esc_url( get_permalink( $article->ID ) ); ?>" class="ezd_item_list_title">
										<span class="ezd-doc-item-content">
											<span class="ezd-doc-item-title"><?php echo esc_html( $article->post_title ); ?></span>
											<?php if ( $show_doc_badges && function_exists( 'ezdpro_badge' ) && ezd_is_premium() ) : ?>
												<?php
												echo ezdpro_badge(
													$article->ID,
													[
														'max_badges' => absint( $settings['md_max_badges'] ?? 2 ),
														'wrap'       => true,
													]
												); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
												?>
											<?php endif; ?>
										</span>
									</a>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>

					<?php if ( ! empty( $read_more ) ) : ?>
						<div class="ezd-docs-card__sep"></div>
						<a href="<?php the_permalink(); ?>" class="ezd-docs-card__browse ezd_btn">
							<?php echo esc_html( $read_more ); ?>
							<i class="<?php echo esc_attr( ezd_arrow() ); ?>"></i>
						</a>
					<?php endif; ?>

					<?php
					// Subscribe button (reuses the Pro subscription feature).
					ezd_render_doc_subscription( $settings, $doc_id );
					?>

				</div><!-- /.ezd-docs-card -->
			<?php
			endwhile;
			wp_reset_postdata();
		endif;
		?>
	</div>
</div>
