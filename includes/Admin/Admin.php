<?php

namespace EazyDocs\Admin;

/**
 * Cannot access directly.
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Include admin helper functions
require_once __DIR__ . '/admin-helpers.php';

// Include Antimanual integration notice
require_once __DIR__ . '/AntimanualNotice.php';

/**
 * Class Admin
 *
 * @package EazyDocs\Admin
 */
class Admin {
	/**
	 * Admin constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', [ $this, 'eazyDocs_menu' ] );
		add_action( 'admin_menu', [ $this, 'reorder_eazydocs_admin_submenu' ], 999 );
		add_filter( 'admin_body_class', [ $this, 'body_class' ] );
		add_action( 'customize_controls_print_footer_scripts', [ $this, 'body_class' ], 999 );
		add_filter( 'get_edit_post_link', [ $this, 'one_page_docs_edit_content' ], 10, 3 );

		add_action( 'wp_ajax_eaz_nestable_docs', [ $this, 'nestable_callback' ] );
		add_action( 'wp_ajax_eaz_parent_nestable_docs', [ $this, 'parent_nestable_callback' ] );
		add_filter( 'display_post_states', [ $this, 'ezd_post_states' ], 10, 2 );
		add_action( 'admin_head', [ $this, 'ezd_docs_builder_button' ] );
		
		// Initialize Antimanual notice
		AntimanualNotice::init();
	}

	/**
	 * Register Menu
	 */
	public function eazyDocs_menu() {
		$is_customizer = ezd_get_opt( 'customizer_visibility' );

		$user_id           = get_current_user_id();
		$user              = get_userdata( $user_id );
		$current_user_roles = (array) $user->roles;

		// Documentation Authors Capabilities. Use the same merged role set that
		// actually receives the doc capabilities (Documentation Authors + Docs
		// Collaboration) so menu visibility never disagrees with granted access.
		$docs_write_access = ezd_get_doc_author_roles();

		$docs_capability = 'manage_options';
		foreach ( $current_user_roles as $role ) {
			if ( in_array( $role, $docs_write_access, true ) ) {
				$docs_capability = 'edit_docs';
				break;
			}
		}

		// Settings Managers Capabilities
		$settings_capability = ezd_get_opt( 'settings-edit-access', 'manage_options' );
		if ( ! in_array( $settings_capability, [ 'manage_options', 'publish_pages', 'publish_posts' ], true ) ) {
			$settings_capability = 'manage_options';
		}

		// Analytics Viewers Capabilities
		$analytics_access = ezd_get_opt( 'analytics-access', [ 'administrator' ] );
		$analytics_access = is_array( $analytics_access ) ? $analytics_access : [ $analytics_access ];

		$analytics_capability = 'manage_options';
		foreach ( $current_user_roles as $role ) {
			if ( in_array( $role, $analytics_access, true ) ) {
				$analytics_capability = 'publish_pages';
				break;
			}
		}

		if ( ! function_exists( 'wp_get_current_user' ) ) {
			include ABSPATH . 'wp-includes/pluggable.php';
		}

		$ezd_menu_title = ezd_get_opt( 'docs_menu_title' ) ?: ( class_exists( 'EZD_EazyDocsPro' ) ? esc_html__( 'EazyDocs Pro', 'eazydocs' ) : esc_html__( 'EazyDocs', 'eazydocs' ) );

		// Add Pro banner indicator for menu title
		$menu_title_with_badge = $ezd_menu_title;
		if ( class_exists( 'EZD_EazyDocsPro' ) || ezd_is_premium() ) {
			$menu_title_with_badge = $ezd_menu_title . ' <span class="update-plugins" style="background-color: #00a32a; margin-left: 5px;"><span class="plugin-count" style="background-color: #00a32a;">PRO</span></span>';
		}

		add_menu_page( $ezd_menu_title, $menu_title_with_badge, $docs_capability, 'eazydocs', [ $this, 'eazydocs_dashboard' ], 'dashicons-media-document', 10 );

		add_submenu_page( 'eazydocs', esc_html__( 'Dashboard', 'eazydocs' ), esc_html__( 'Dashboard', 'eazydocs' ), $docs_capability, 'eazydocs', [ $this, 'eazydocs_dashboard' ] );
		add_submenu_page( 'eazydocs', esc_html__( 'Docs Builder', 'eazydocs' ), esc_html__( 'Docs Builder', 'eazydocs' ), $docs_capability, 'eazydocs-builder', [ $this, 'eazydocs_builder' ] );

		$current_theme = get_template();
		if ( 'docy' === $current_theme || 'docly' === $current_theme || ezd_is_premium() ) {
			add_submenu_page( 'eazydocs', esc_html__( 'OnePage Docs', 'eazydocs' ), esc_html__( 'OnePage Docs', 'eazydocs' ), $settings_capability, '/edit.php?post_type=onepage-docs' );
		} else {
			add_submenu_page( 'eazydocs', esc_html__( 'OnePage Doc', 'eazydocs' ), esc_html__( 'OnePage Doc', 'eazydocs' ), $settings_capability, 'ezd-onepage-presents', [ $this, 'ezd_onepage_presents' ] );
		}

		add_submenu_page( 'eazydocs', esc_html__( 'Tags', 'eazydocs' ), esc_html__( 'Tags', 'eazydocs' ), $docs_capability, '/edit-tags.php?taxonomy=doc_tag&post_type=docs' );

		if ( ezd_is_premium() ) {
			if ( $is_customizer ) {
				add_submenu_page( 'eazydocs', esc_html__( 'Customize', 'eazydocs' ), esc_html__( 'Customize', 'eazydocs' ), $settings_capability, '/customize.php?autofocus[panel]=docs-page&autofocus[section]=docs-archive-page' );
			}
		}

		if ( ezd_is_premium() ) {
			do_action( 'ezd_pro_admin_menu' );
		} else {
			add_submenu_page( 'eazydocs', esc_html__( 'Users Feedback', 'eazydocs' ), esc_html__( 'Users Feedback', 'eazydocs' ), $analytics_capability, 'ezd-user-feedback', [ $this, 'ezd_feedback_presents' ] );
			add_submenu_page( 'eazydocs', esc_html__( 'Analytics', 'eazydocs' ), esc_html__( 'Analytics', 'eazydocs' ), $analytics_capability, 'ezd-analytics', [ $this, 'ezd_analytics_presents' ] );
		}

		// Only show FAQ Builder menu if neither the free nor pro version of Advanced Accordion Block is active
		if ( ! function_exists( 'is_plugin_active' ) ) {
			include_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		if ( ! is_plugin_active( 'advanced-accordion-block/advanced-accordion-block.php' ) && ! is_plugin_active( 'advanced-accordion-block-pro/advanced-accordion-block.php' ) ) {
			add_submenu_page( 'eazydocs', esc_html__( 'FAQ Builder', 'eazydocs' ), esc_html__( 'FAQ Builder', 'eazydocs' ), $docs_capability, 'ezd-faq-builder', [ $this, 'ezd_faq_builder' ] );
		}

		add_submenu_page( 'eazydocs', esc_html__( 'Integrated Themes', 'eazydocs' ), esc_html__( 'Integrated Themes', 'eazydocs' ), $settings_capability, 'ezd-integrated-themes', [ $this, 'ezd_integrated_themes' ] );
		add_submenu_page( 'eazydocs', esc_html__( 'Setup Wizard', 'eazydocs' ), esc_html__( 'Setup Wizard', 'eazydocs' ), $settings_capability, 'eazydocs-initial-setup', [ $this, 'ezd_setup_wizard' ] );

		// Migration is now the "Migrate" tab of the Import / Export screen. The old
		// slug stays routable (hidden) so existing links keep working.
		add_submenu_page( '', esc_html__( 'Migration', 'eazydocs' ), '', $settings_capability, 'eazydocs-migration', [ $this, 'ezd_docs_migration' ] );
	}


	/**
	 * Reorder EazyDocs submenu items into requested groups and insert separators.
	 *
	 * Groups:
	 * 1) Dashboard, Docs Builder, OnePage Docs
	 * 2) Tags, Badges
	 * 3) Users Feedback, Analytics
	 * 4) API Docs, New API Doc
	 * 5) Settings, Customize, Setup Wizard
	 * 6) Tools (Import / Export), FAQ Builder, Integrated Themes
	 * 7) Rest
	 *
	 * @return void
	 */
	public function reorder_eazydocs_admin_submenu() {
		global $submenu;

		if ( empty( $submenu['eazydocs'] ) || ! is_array( $submenu['eazydocs'] ) ) {
			return;
		}

		// Remove legacy/bad separators that used '#' and any previously registered separator slugs.
		$original = [];
		foreach ( $submenu['eazydocs'] as $item ) {
			$slug = isset( $item[2] ) ? (string) $item[2] : '';
			$normalized_slug = ltrim( $slug, '/' );

			if ( '#' === $slug || 0 === strpos( $normalized_slug, 'ezd-menu-sep-' ) ) {
				continue;
			}

			$original[] = $item;
		}
		$submenu['eazydocs'] = $original;

		$remaining = $submenu['eazydocs'];

		$take = function ( array $slugs ) use ( &$remaining ) {
			$normalized_targets = array_map(
				function ( $s ) {
					return ltrim( (string) $s, '/' );
				},
				$slugs
			);

			foreach ( $remaining as $key => $item ) {
				$slug = isset( $item[2] ) ? (string) $item[2] : '';
				$normalized_slug = ltrim( $slug, '/' );

				if ( in_array( $normalized_slug, $normalized_targets, true ) ) {
					unset( $remaining[ $key ] );
					return $item;
				}
			}

			return null;
		};

		$group_1 = [];
		if ( $item = $take( [ 'eazydocs' ] ) ) { $group_1[] = $item; }
		if ( $item = $take( [ 'eazydocs-builder' ] ) ) { $group_1[] = $item; }
		if ( $item = $take( [ '/edit.php?post_type=onepage-docs', 'edit.php?post_type=onepage-docs', 'ezd-onepage-presents' ] ) ) { $group_1[] = $item; }

		$group_2 = [];
		if ( $item = $take( [ '/edit-tags.php?taxonomy=doc_tag&post_type=docs', 'edit-tags.php?taxonomy=doc_tag&post_type=docs' ] ) ) { $group_2[] = $item; }
		if ( $item = $take( [ '/edit-tags.php?taxonomy=doc_badge&post_type=docs', 'edit-tags.php?taxonomy=doc_badge&post_type=docs' ] ) ) { $group_2[] = $item; }

		$group_3 = [];
		if ( $item = $take( [ 'ezd-user-feedback' ] ) ) { $group_3[] = $item; }
		if ( $item = $take( [ 'ezd-analytics' ] ) ) { $group_3[] = $item; }

		$group_4 = [];
		if ( $item = $take( [ '/edit.php?post_type=api_docs', 'edit.php?post_type=api_docs' ] ) ) { $group_4[] = $item; }
		if ( $item = $take( [ '/post-new.php?post_type=api_docs', 'post-new.php?post_type=api_docs' ] ) ) { $group_4[] = $item; }

		$group_5 = [];
		if ( $item = $take( [ 'eazydocs-settings' ] ) ) { $group_5[] = $item; }
		if ( $item = $take( [
			'/customize.php?autofocus[panel]=docs-page&autofocus[section]=docs-archive-page',
			'customize.php?autofocus[panel]=docs-page&autofocus[section]=docs-archive-page',
		] ) ) { $group_5[] = $item; }
		if ( $item = $take( [ 'eazydocs-initial-setup' ] ) ) { $group_5[] = $item; }

		$group_6 = [];
		if ( $item = $take( [ 'eazydocs-import-export' ] ) ) { $group_6[] = $item; }
		if ( $item = $take( [ 'ezd-faq-builder' ] ) ) { $group_6[] = $item; }
		if ( $item = $take( [ 'ezd-integrated-themes' ] ) ) { $group_6[] = $item; }

		// Group 7: preserve original order for any remaining items.
		$group_7 = [];
		foreach ( $submenu['eazydocs'] as $key => $item ) {
			if ( isset( $remaining[ $key ] ) ) {
				$group_7[] = $remaining[ $key ];
			}
		}

		$groups = [ $group_1, $group_2, $group_3, $group_4, $group_5, $group_6, $group_7 ];
		$new = [];
		$sep_index = 1;

		for ( $i = 0; $i < count( $groups ); $i++ ) {
			if ( empty( $groups[ $i ] ) ) {
				continue;
			}

			foreach ( $groups[ $i ] as $item ) {
				$new[] = $item;
			}

			$has_next = false;
			for ( $j = $i + 1; $j < count( $groups ); $j++ ) {
				if ( ! empty( $groups[ $j ] ) ) {
					$has_next = true;
					break;
				}
			}

			if ( $has_next ) {
				$sep_slug = 'ezd-menu-sep-' . $sep_index;
				$sep_index++;

				add_submenu_page(
					'eazydocs',
					'',
					'<span class="ezd-menu-separator" aria-hidden="true"></span>',
					'read',
					$sep_slug,
					'__return_null'
				);

				$sep_item = null;
				foreach ( $submenu['eazydocs'] as $candidate ) {
					if ( isset( $candidate[2] ) && $candidate[2] === $sep_slug ) {
						$sep_item = $candidate;
						break;
					}
				}

				if ( ! empty( $sep_item ) ) {
					$new[] = $sep_item;
				}
			}
		}

		$submenu['eazydocs'] = $new;
	}

	/**
	 * Render the Docs Builder page.
	 *
	 * @return void
	 */
	public function eazydocs_builder() {
		include __DIR__ . '/admin-template.php';
	}

	/**
	 * Add custom classes to the admin body.
	 *
	 * @param string $classes Existing body classes.
	 * @return string Modified body classes.
	 */
	public function body_class( $classes ) {

		$current_theme = get_template();
		$classes       .= ' ' . $current_theme;
		switch ( $current_theme ) {
			case 'docy':
				$classes .= ' ' . trim( get_option( 'docy_purchase_code_status' ) );
				break;
			case 'docly':
				$classes .= ' ' . trim( get_option( 'docly_purchase_code_status' ) );
				break;
			default:
				$classes .= '';
		}

		if ( eaz_fs()->is_paying_or_trial() || ezd_is_premium() ) {
			$classes .= ' ezd-premium';
		}

		if ( eaz_fs()->is_plan( 'promax' ) ) {
			$classes .= ' ezd-promax';
		}

		if ( empty( eaz_fs()->is_plan( 'promax' ) ) ) {
			$classes .= ' ezd_no_promax';
		}

		// If current screen is Customizer;
		if ( doing_action( 'customize_controls_print_footer_scripts' ) ) {
			?>
			<script type="text/javascript">
				document.addEventListener('DOMContentLoaded', function () {
					document.body.className += ' <?php echo esc_js( trim( $classes ) ); ?>';
				});
			</script>
			<?php
			return;
		}

		return $classes;
	}

	/**
	 * OnePage Doc Pro Notice
	 *
	 * @return void
	 */
	public function ezd_onepage_presents() {
		?>
        <div class="wrap">
            <div class="ezd-blank_state">
				<?php // PHPCS - No need to escape an SVG image from the Elementor assets/images folder. 
				?>
                <img src="<?php echo esc_url( EZD_IMG . 'icon/crown.svg' ); ?>" alt="<?php esc_attr_e( 'crown icon', 'eazydocs' ); ?>" width="250px"/>
                <h3> <?php echo esc_html__( 'Add Your OnePage Doc', 'eazydocs' ); ?> </h3>
                <p class="big-p"> 
					<?php esc_html_e( 'Onepage documentation format will generate all the pages of a Doc as sections in a single page which is scrollable by sections. Visitors can find the all guides on a single page and they can navigate through the different sections very fast.','eazydocs' ); ?> 
				</p>
				<?php // PHPCS - No need to escape a URL. The query arg is sanitized. 
				?>
                <div class="button-inline">
                    <a class="button button-primary ezd-btn ezd-btn-pro btn-lg" href="<?php echo esc_url( admin_url( 'admin.php?page=eazydocs-pricing' ) ); ?>">
						<?php esc_html_e( 'Go Pro', 'eazydocs' ); ?>
                    </a>
                    <a class="button button-secondary ezd-btn btn-lg" target="_blank" href="https://wordpress-plugins.spiderthemes.net/eazydocs-pro/doc/rogan-documentation/"
                       title="<?php esc_attr_e( 'View Classic Frontend Demo', 'eazydocs' ); ?>">
						<?php esc_html_e( 'Classic Layout Demo', 'eazydocs' ); ?>
                    </a>
                    <a class="button button-secondary ezd-btn btn-lg" target="_blank" href="https://wordpress-plugins.spiderthemes.net/eazydocs-pro/doc/banca-wordpress-theme/"
                       title="<?php esc_attr_e( 'View Fullscreen Frontend Demo', 'eazydocs' ); ?>">
		                <?php esc_html_e( 'Fullscreen Layout Demo', 'eazydocs' ); ?>
                    </a>
                </div>
            </div>
        </div><!-- /.wrap -->
		<?php
	}

	public function ezd_feedback_presents() {
		// Enqueue the feedback presentation CSS.
		wp_enqueue_style(
			'ezd-feedback-presentation',
			EZD_STYLES . 'admin/teaser-feedback.css',
			[],
			EZD_VERSION
		);

		// Include the template file.
		require_once __DIR__ . '/template/feedback-presentation.php';
	}

	public function ezd_analytics_presents() {
		// Enqueue the analytics presentation CSS.
		wp_enqueue_style(
			'ezd-analytics-presentation',
			EZD_STYLES . 'admin/teaser-analytics.css',
			[],
			EZD_VERSION
		);

		// Include the template file.
		require_once __DIR__ . '/template/analytics-presentation.php';
	}

	public function ezd_setup_wizard() {
		$setup_file = __DIR__ . '/setup-wizard/setup.php';
		if ( file_exists( $setup_file ) ) {
			require_once $setup_file;
		}
	}

	/**
	 * FAQ Builder Page
	 */
	public function ezd_faq_builder() {
		wp_enqueue_style( 'ezd-faq-builder', EZD_STYLES . 'admin/teaser-aab.css', [], EZD_VERSION );
		wp_enqueue_script( 'ezd-faq-builder', EZD_ASSETS . 'js/admin/faq-builder.js', [ 'jquery' ], EZD_VERSION, true );
		
		// Localize script with necessary data
		wp_localize_script( 'ezd-faq-builder', 'ezd_faq_builder', [
			'nonce' => wp_create_nonce( 'ezd_install_accordion_nonce' ),
			'ajaxurl' => admin_url( 'admin-ajax.php' )
		]);
		
		require_once __DIR__ . '/template/faq-builder.php';
	}

	/**
	 * Integrated Themes Showcase Page
	 */
	public function ezd_integrated_themes() {
		wp_enqueue_style( 'ezd-integrated-themes', EZD_STYLES . 'admin/teaser-integrated-themes.css', [], EZD_VERSION );
		require_once __DIR__ . '/template/integrated-themes.php';
	}

	/**
	 * Modify the edit post link for OnePage Docs to include custom parameters.
	 *
	 * @param string $link    The edit link.
	 * @param int    $post_ID Post ID.
	 * @param string $context Link context ('display' or 'raw').
	 *
	 * @return string Modified edit link.
	 */
	public function one_page_docs_edit_content( $link, $post_ID, $context = 'display' ) {
		if ( ! empty( $link ) && 'onepage-docs' === get_post_type( $post_ID ) ) {
			$is_content = (string) get_post_meta( $post_ID, 'ezd_doc_left_sidebar', true );

			$raw_layout     = get_post_meta( $post_ID, 'ezd_doc_layout', true );
			$ezd_doc_layout = function_exists( 'ezd_sanitize_onepage_doc_layout' )
				? ezd_sanitize_onepage_doc_layout( $raw_layout )
				: ( in_array( sanitize_key( (string) $raw_layout ), [ 'classic-onepage-layout', 'fullscreen-layout', 'default-layout' ], true ) ? sanitize_key( (string) $raw_layout ) : '' );
			$doc_layout     = '' !== $ezd_doc_layout ? '&doc_layout=' . rawurlencode( $ezd_doc_layout ) : '';

			$raw_content_type = get_post_meta( $post_ID, 'ezd_doc_content_type', true );
			$ezd_content_type = function_exists( 'ezd_sanitize_onepage_content_type' )
				? ezd_sanitize_onepage_content_type( $raw_content_type, 'left' )
				: ( in_array( sanitize_key( (string) $raw_content_type ), [ 'widget_data', 'string_data' ], true ) ? sanitize_key( (string) $raw_content_type ) : '' );
			$content_type     = '' !== $ezd_content_type ? '&content_type=' . rawurlencode( $ezd_content_type ) : '';

			$is_content   = str_replace( '#', ';hash;', $is_content );
			$is_content   = str_replace( 'style&equals;', 'style@', $is_content );
			$content_null = '' !== $is_content ? '&content=' . rawurlencode( $is_content ) : '';

			$raw_content_type_right = get_post_meta( $post_ID, 'ezd_doc_content_type_right', true );
			$ezd_content_type_right = function_exists( 'ezd_sanitize_onepage_content_type' )
				? ezd_sanitize_onepage_content_type( $raw_content_type_right, 'right' )
				: ( in_array( sanitize_key( (string) $raw_content_type_right ), [ 'widget_data_right', 'string_data_right', 'shortcode_right' ], true ) ? sanitize_key( (string) $raw_content_type_right ) : '' );
			$content_type_right     = '' !== $ezd_content_type_right ? '&content_type_right=' . rawurlencode( $ezd_content_type_right ) : '';

			$ezd_content_right  = (string) get_post_meta( $post_ID, 'ezd_doc_content_box_right', true );
			$ezd_content_right  = str_replace( '#', ';hash;', $ezd_content_right );
			$ezd_content_right  = str_replace( 'style&equals;', 'style@', $ezd_content_right );
			$ezd_contents_right = '' !== $ezd_content_right ? '&content_right=' . rawurlencode( $ezd_content_right ) : '';

			$ezd_onepage_nonce = '&_wpnonce=' . rawurlencode( wp_create_nonce( $post_ID ) );
			$link              = $link . $ezd_onepage_nonce . $doc_layout . $content_type . $content_null . $content_type_right . $ezd_contents_right;
			$link              = 'display' === $context ? esc_url( $link ) : esc_url_raw( $link );
		}

		return $link;
	}

	/**
	 * AJAX handler for saving nested docs order.
	 *
	 * @return void Sends JSON response.
	 */
	public function nestable_callback() {
		check_ajax_referer( 'eazydocs-admin-nonce', 'security' );

		if ( ! current_user_can( 'edit_docs' ) ) {
			wp_send_json_error( [ 'message' => 'Insufficient permissions.' ] );
		}

		if ( ! isset( $_POST['data'] ) ) {
			wp_send_json_error( [ 'message' => 'Missing data parameter.' ] );
		}

		$raw_data = stripslashes( $_POST['data'] ); // Keep stripslashes since you're using it in JS
		$nestedArray = json_decode( $raw_data );

		if ( ! is_array( $nestedArray ) ) {
			wp_send_json_error( [ 'message' => 'Invalid data format.' ] );
		}

		$nestedArray = ezd_sanitize_nested_objects( $nestedArray ); // ✅ sanitize all IDs
		_prime_post_caches( $this->collect_nestable_ids( $nestedArray ), false, false );
		$seen = [];
		if ( ! $this->can_update_nestable_items( $nestedArray, null, $seen ) ) {
			wp_send_json_error( [ 'message' => 'You do not have permission to move these documents.' ], 403 );
		}

		// Optimization: Unhook expensive actions to prevent massive performance hit
		// during bulk updates (e.g. cache clearing on every single post update)
		remove_action( 'save_post', 'ezd_clear_docs_tree_cache', 10 );
		remove_action( 'save_post', 'ezd_flush_docs_tree_cache' );
		remove_action( 'save_post', 'ezd_flush_elementor_doc_ids_cache' );

		// Recursively update doc structure
		$this->update_nestable_children( $nestedArray );

		// Restore actions
		add_action( 'save_post', 'ezd_clear_docs_tree_cache', 10, 2 );
		add_action( 'save_post', 'ezd_flush_docs_tree_cache' );
		add_action( 'save_post', 'ezd_flush_elementor_doc_ids_cache' );

		// Clear cache once at the end (every language variant, not just the base key).
		ezd_delete_docs_tree_cache_all_langs( 'docs' );

		wp_send_json_success( $nestedArray );
	}

	/**
	 * Recursive function to update nestable docs.
	 *
	 * @param array    $items     Array of items to update.
	 * @param int|null $parent_id Parent ID to assign. If null, uses existing parent logic.
	 */
	private function update_nestable_children( $items, $parent_id = null ) {
		$menu_order = 0;

		foreach ( $items as $item ) {
			$menu_order++;
			$current_parent = $parent_id;

			// If no parent specified (top level), use existing parent logic
			if ( null === $current_parent ) {
				$current_parent = eaz_get_nestable_parent_id( $item->id );
			}

			$doc = get_post( $item->id );

			// Only write docs whose position actually changed. Moving one item used
			// to re-save the entire tree, firing every save_post hook (SEO, caches,
			// search indexers…) once per doc.
			if (
				$doc && 'docs' === $doc->post_type
				&& ( (int) $doc->menu_order !== $menu_order || (int) $doc->post_parent !== (int) $current_parent )
				&& current_user_can( 'edit_post', $item->id )
			) {
				wp_update_post( [
					'ID'          => $item->id,
					'menu_order'  => $menu_order,
					'post_parent' => $current_parent,
				] );
			}

			if ( ! empty( $item->children ) && is_array( $item->children ) ) {
				$this->update_nestable_children( $item->children, $item->id );
			}
		}
	}

	/** Validate the entire proposed hierarchy before making any changes. */
	private function can_update_nestable_items( $items, $parent_id, &$seen ) {
		$menu_order = 0;
		foreach ( $items as $item ) {
			++$menu_order;
			$doc = get_post( $item->id );
			if ( ! $doc || 'docs' !== $doc->post_type || isset( $seen[ $item->id ] ) ) {
				return false;
			}
			$seen[ $item->id ] = true;
			$parent = null === $parent_id ? eaz_get_nestable_parent_id( $item->id ) : $parent_id;
			$changed = (int) $doc->menu_order !== $menu_order || (int) $doc->post_parent !== (int) $parent;
			// The UI serializes the whole tree, including unchanged docs belonging
			// to other authors. Only targets that will actually change need edit access.
			if ( $changed && ! current_user_can( 'edit_post', $item->id ) ) {
				return false;
			}
			if ( $parent === $item->id || ( (int) $doc->post_parent !== (int) $parent && ( 'docs' !== get_post_type( $parent ) || ! current_user_can( 'edit_post', $parent ) ) ) ) {
				return false;
			}
			if ( ! empty( $item->children ) && ! $this->can_update_nestable_items( $item->children, $item->id, $seen ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Flatten the IDs of a sanitized nestable payload.
	 *
	 * @param array $items Items with ->id and optional ->children.
	 * @return int[]
	 */
	private function collect_nestable_ids( $items ) {
		$ids = [];
		foreach ( (array) $items as $item ) {
			$ids[] = (int) $item->id;
			if ( ! empty( $item->children ) && is_array( $item->children ) ) {
				$ids = array_merge( $ids, $this->collect_nestable_ids( $item->children ) );
			}
		}

		return $ids;
	}
	
	/**
	 * AJAX handler for saving parent docs order.
	 *
	 * @return void Sends JSON response.
	 */
	public function parent_nestable_callback() {
		check_ajax_referer( 'eazydocs-admin-nonce', 'security' );

		if ( ! current_user_can( 'edit_docs' ) ) {
			wp_send_json_error( [ 'message' => 'Insufficient permissions.' ] );
		}

		$nestedArray = isset( $_POST['data'] ) ? json_decode( wp_unslash( $_POST['data'] ) ) : null;

		if ( ! is_array( $nestedArray ) ) {
			wp_send_json_error( [ 'message' => 'Invalid data format.' ] );
		}

		$nestedArray = ezd_sanitize_nested_objects( $nestedArray );
		_prime_post_caches( wp_list_pluck( $nestedArray, 'id' ), false, false );

		$msg = [];
		$i   = 0;
		foreach ( $nestedArray as $value ) {
			$doc = get_post( $value->id );
			if ( $doc && 'docs' === $doc->post_type && current_user_can( 'edit_post', $value->id ) ) {
				$i ++;
				$msg = $value->id;

				// Skip docs already in place (see update_nestable_children()).
				if ( (int) $doc->menu_order !== $i ) {
					wp_update_post( [
						'ID'         => $value->id,
						'menu_order' => $i,
					], true );
				}
			}
		}

		ezd_delete_docs_tree_cache_all_langs( 'docs' );

		wp_send_json_success( $msg );
	}
	
	/**
	 * Render the Migration page.
	 *
	 * @return void
	 */
	public function ezd_docs_migration() {
		include __DIR__ . '/migration.php';
	}
	
	/**
	 * Add custom post states to EazyDocs pages in the admin list table.
	 *
	 * @param array   $post_states An array of post display states.
	 * @param WP_Post $post        The current post object.
	 * @return array Modified post states.
	 */
	public function ezd_post_states( $post_states, $post ) {
		if ( 'page' !== $post->post_type ) {
			return $post_states;
		}

		$docs_slug_page = ezd_get_opt( 'docs-slug' );

		if ( (int) $post->ID === (int) $docs_slug_page ) {
			$post_states['docs_archive'] = __( 'Docs Archive', 'eazydocs' );
		}

		return $post_states;
	}
	
	/**
	 * Inject a "Switch to Docs Builder" button beside the "Add Doc" heading button
	 * on the Docs post list page via an inline script.
	 *
	 * WordPress has no PHP hook for the page-title action area, so we use a small
	 * DOMContentLoaded script to insert the link after the first .page-title-action element.
	 *
	 * @return void
	 */
	public function ezd_docs_builder_button() {
		$screen = get_current_screen();

		if ( ! $screen || 'docs' !== $screen->post_type ) {
			return;
		}

		$builder_url = esc_url( admin_url( 'admin.php?page=eazydocs-builder' ) );
		$label       = esc_js( __( 'Switch to Docs Builder', 'eazydocs' ) );
		?>
		<script type="text/javascript">
			document.addEventListener( 'DOMContentLoaded', function () {
				var addDocBtn = document.querySelector( '.page-title-action' );
				if ( addDocBtn ) {
					var btn = document.createElement( 'a' );
					btn.href      = '<?php echo $builder_url; ?>';
					btn.className = 'page-title-action';
					btn.textContent = '<?php echo $label; ?>';
					addDocBtn.parentNode.insertBefore( btn, addDocBtn.nextSibling );
				}
			} );
		</script>
		<?php
	}

	/**
	 * Render the EazyDocs Dashboard page.
	 *
	 * @return void
	 */
	public function eazydocs_dashboard() {
		include __DIR__ . '/admin-dashboard.php';
	}
}
