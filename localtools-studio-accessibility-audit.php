<?php
/**
 * Plugin Name:       LocalTools Studio Accessibility Audit
 * Description:       Lightweight, overlay-free WordPress accessibility auditor, markup fixer, and European Accessibility Act (EAA) statement generator. 100% local, zero tracking.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            LocalTools Studio
 * Author URI:        https://localtoolsstudio.xyz
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       localtools-studio-accessibility-audit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CLEARA11Y_VERSION', '1.0.0' );
define( 'CLEARA11Y_OPTION_KEY', 'cleara11y_settings' );
define( 'CLEARA11Y_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

class ClearA11y_Plugin {

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_admin_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_form_actions' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );

		// Lightweight frontend markup enhancements (zero overlays, zero external calls)
		add_action( 'wp_body_open', array( __CLASS__, 'render_skip_link' ), 5 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_frontend_assets' ) );
		add_filter( 'the_content', array( __CLASS__, 'enhance_content_markup' ), 20 );
	}

	public static function get_settings() {
		$defaults = array(
			'enable_skip_link'    => 1,
			'skip_target_id'      => 'main',
			'enable_focus_ring'   => 1,
			'enhance_blank_links' => 1,
			'org_name'            => get_bloginfo( 'name' ),
			'contact_email'       => get_option( 'admin_email' ),
			'standard'            => 'WCAG 2.1 Level AA / EN 301 549',
		);
		$saved = get_option( CLEARA11Y_OPTION_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, $defaults );
	}

	public static function register_admin_menu() {
		add_management_page(
			__( 'ClearA11y Audit', 'localtools-studio-accessibility-audit' ),
			__( 'ClearA11y Audit', 'localtools-studio-accessibility-audit' ),
			'manage_options',
			'cleara11y-eaa-audit',
			array( __CLASS__, 'render_admin_page' )
		);
	}

	public static function enqueue_admin_assets( $hook ) {
		if ( 'tools_page_cleara11y-eaa-audit' !== $hook ) {
			return;
		}
		wp_enqueue_style(
			'cleara11y-admin',
			CLEARA11Y_PLUGIN_URL . 'assets/admin.css',
			array(),
			CLEARA11Y_VERSION
		);
	}

	public static function handle_form_actions() {
		if ( ! isset( $_POST['cleara11y_action'] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'localtools-studio-accessibility-audit' ) );
		}

		$action = sanitize_key( wp_unslash( $_POST['cleara11y_action'] ) );

		if ( 'save_fixes' === $action ) {
			check_admin_referer( 'cleara11y_save_fixes', 'cleara11y_nonce' );
			$settings                        = self::get_settings();
			$settings['enable_skip_link']    = isset( $_POST['enable_skip_link'] ) ? 1 : 0;
			$settings['enable_focus_ring']   = isset( $_POST['enable_focus_ring'] ) ? 1 : 0;
			$settings['enhance_blank_links'] = isset( $_POST['enhance_blank_links'] ) ? 1 : 0;
			$target_id                       = isset( $_POST['skip_target_id'] ) ? sanitize_html_class( wp_unslash( $_POST['skip_target_id'] ) ) : 'main';
			$settings['skip_target_id']      = '' !== $target_id ? $target_id : 'main';

			update_option( CLEARA11Y_OPTION_KEY, $settings );
			wp_safe_redirect(
				add_query_arg(
					array(
						'page'              => 'cleara11y-eaa-audit',
						'tab'               => 'fixes',
						'cleara11y_updated' => 'fixes_saved',
					),
					admin_url( 'tools.php' )
				)
			);
			exit;
		}

		if ( 'generate_statement' === $action ) {
			check_admin_referer( 'cleara11y_generate_statement', 'cleara11y_nonce' );
			$org_name      = isset( $_POST['org_name'] ) ? sanitize_text_field( wp_unslash( $_POST['org_name'] ) ) : get_bloginfo( 'name' );
			$contact_email = isset( $_POST['contact_email'] ) ? sanitize_email( wp_unslash( $_POST['contact_email'] ) ) : get_option( 'admin_email' );
			$standard      = isset( $_POST['standard'] ) ? sanitize_text_field( wp_unslash( $_POST['standard'] ) ) : 'WCAG 2.1 Level AA / EN 301 549';

			$settings                  = self::get_settings();
			$settings['org_name']      = $org_name;
			$settings['contact_email'] = $contact_email;
			$settings['standard']      = $standard;
			update_option( CLEARA11Y_OPTION_KEY, $settings );

			$site_url   = home_url( '/' );
			$date_label = wp_date( 'F j, Y' );
			$content    = sprintf(
				"<!-- wp:paragraph -->\n<p>%s</p>\n<!-- /wp:paragraph -->\n\n" .
				"<!-- wp:heading -->\n<h2>%s</h2>\n<!-- /wp:heading -->\n" .
				"<!-- wp:paragraph -->\n<p>%s</p>\n<!-- /wp:paragraph -->\n\n" .
				"<!-- wp:heading -->\n<h2>%s</h2>\n<!-- /wp:heading -->\n" .
				"<!-- wp:paragraph -->\n<p>%s</p>\n<!-- /wp:paragraph -->\n\n" .
				"<!-- wp:heading -->\n<h2>%s</h2>\n<!-- /wp:heading -->\n" .
				"<!-- wp:paragraph -->\n<p>%s</p>\n<!-- /wp:paragraph -->",
				sprintf(
					/* translators: 1: Organization name, 2: Website URL */
					esc_html__( '%1$s is committed to ensuring digital accessibility for people with disabilities on %2$s. We continually improve the user experience for everyone and apply relevant accessibility standards under the European Accessibility Act (Directive (EU) 2019/882).', 'localtools-studio-accessibility-audit' ),
					esc_html( $org_name ),
					esc_url( $site_url )
				),
				esc_html__( 'Conformance Status', 'localtools-studio-accessibility-audit' ),
				sprintf(
					/* translators: %s: Accessibility standard */
					esc_html__( 'This website aims to conform with %s. We regularly audit templates, headings, image alternative text, form labels, and keyboard navigation.', 'localtools-studio-accessibility-audit' ),
					esc_html( $standard )
				),
				esc_html__( 'Feedback & Contact', 'localtools-studio-accessibility-audit' ),
				sprintf(
					/* translators: %s: Contact email */
					esc_html__( 'We welcome your feedback on the accessibility of this website. If you encounter accessibility barriers, please email us at %s. We aim to respond within 5 business days.', 'localtools-studio-accessibility-audit' ),
					esc_html( $contact_email )
				),
				esc_html__( 'Statement Preparation Date', 'localtools-studio-accessibility-audit' ),
				sprintf(
					/* translators: %s: Date */
					esc_html__( 'This accessibility statement was prepared on %s.', 'localtools-studio-accessibility-audit' ),
					esc_html( $date_label )
				)
			);

			$page_id = wp_insert_post(
				array(
					'post_title'   => __( 'Accessibility Statement', 'localtools-studio-accessibility-audit' ),
					'post_content' => $content,
					'post_status'  => 'draft',
					'post_type'    => 'page',
				)
			);

			wp_safe_redirect(
				add_query_arg(
					array(
						'page'              => 'cleara11y-eaa-audit',
						'tab'               => 'statement',
						'cleara11y_updated' => 'statement_created',
						'statement_id'      => absint( $page_id ),
					),
					admin_url( 'tools.php' )
				)
			);
			exit;
		}
	}

	/**
	 * Runs a fast local WCAG 2.1/2.2 AA & EAA content audit across published posts and pages.
	 */
	public static function run_site_audit( $limit = 50 ) {
		$query = new WP_Query(
			array(
				'post_type'      => array( 'page', 'post' ),
				'post_status'    => 'publish',
				'posts_per_page' => min( 100, max( 1, absint( $limit ) ) ),
				'no_found_rows'  => true,
			)
		);

		$summary = array(
			'scanned_count'     => 0,
			'total_issues'      => 0,
			'missing_alt'       => 0,
			'heading_skips'     => 0,
			'empty_links'       => 0,
			'missing_labels'    => 0,
			'tables_no_headers' => 0,
			'score'             => 100,
			'items'             => array(),
		);

		if ( empty( $query->posts ) ) {
			return $summary;
		}

		$generic_anchors = array( 'click here', 'read more', 'more', 'here', 'link' );

		foreach ( $query->posts as $post ) {
			$summary['scanned_count']++;
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WordPress filter applied intentionally to audit rendered post markup.
			$html   = apply_filters( 'the_content', $post->post_content );
			$issues = array();

			if ( '' !== trim( $html ) && class_exists( 'DOMDocument' ) ) {
				$dom  = new DOMDocument();
				$prev = libxml_use_internal_errors( true );
				$dom->loadHTML( '<?xml encoding="utf-8" ?><div>' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
				libxml_clear_errors();
				libxml_use_internal_errors( $prev );

				// 1. Check images missing alt attribute
				foreach ( $dom->getElementsByTagName( 'img' ) as $img ) {
					if ( ! $img->hasAttribute( 'alt' ) ) {
						$summary['missing_alt']++;
						$issues[] = __( 'Image missing alt attribute', 'localtools-studio-accessibility-audit' );
					}
				}

				// 2. Check heading hierarchy skips (e.g. H2 -> H4)
				$xpath    = new DOMXPath( $dom );
				$headings = $xpath->query( '//h1|//h2|//h3|//h4|//h5|//h6' );
				$last_lvl = 1;
				if ( $headings ) {
					foreach ( $headings as $h ) {
						$lvl = (int) substr( strtolower( $h->nodeName ), 1 );
						if ( $lvl > $last_lvl + 1 ) {
							$summary['heading_skips']++;
							$issues[] = sprintf(
								/* translators: 1: previous heading level, 2: current heading level */
								__( 'Skipped heading level (H%1$d to H%2$d)', 'localtools-studio-accessibility-audit' ),
								$last_lvl,
								$lvl
							);
						}
						$last_lvl = $lvl;
					}
				}

				// 3. Check empty or generic links
				foreach ( $dom->getElementsByTagName( 'a' ) as $link ) {
					$text       = trim( preg_replace( '/\s+/', ' ', $link->textContent ) );
					$aria_label = trim( (string) $link->getAttribute( 'aria-label' ) );
					$has_img    = $link->getElementsByTagName( 'img' )->length > 0;
					if ( '' === $text && '' === $aria_label && ! $has_img ) {
						$summary['empty_links']++;
						$issues[] = __( 'Empty link without text or aria-label', 'localtools-studio-accessibility-audit' );
					} elseif ( in_array( strtolower( $text ), $generic_anchors, true ) && '' === $aria_label ) {
						$summary['empty_links']++;
						$issues[] = sprintf(
							/* translators: %s: generic link text */
							__( 'Non-descriptive link text ("%s")', 'localtools-studio-accessibility-audit' ),
							$text
						);
					}
				}

				// 4. Check form inputs without labels
				$inputs = $xpath->query( '//input[not(@type="hidden") and not(@type="submit") and not(@type="button")]|//select|//textarea' );
				if ( $inputs ) {
					foreach ( $inputs as $inp ) {
						$id         = $inp->getAttribute( 'id' );
						$aria_label = trim( (string) $inp->getAttribute( 'aria-label' ) );
						$aria_by    = trim( (string) $inp->getAttribute( 'aria-labelledby' ) );
						$has_label  = ( '' !== $aria_label || '' !== $aria_by );
						if ( ! $has_label && '' !== $id ) {
							$matched = $xpath->query( sprintf( '//label[@for="%s"]', str_replace( '"', '', $id ) ) );
							if ( $matched && $matched->length > 0 ) {
								$has_label = true;
							}
						}
						if ( ! $has_label ) {
							$summary['missing_labels']++;
							$issues[] = __( 'Form control missing associated label', 'localtools-studio-accessibility-audit' );
						}
					}
				}

				// 5. Check tables missing header cells
				foreach ( $dom->getElementsByTagName( 'table' ) as $tbl ) {
					if ( 0 === $tbl->getElementsByTagName( 'th' )->length ) {
						$summary['tables_no_headers']++;
						$issues[] = __( 'Data table missing <th> header cells', 'localtools-studio-accessibility-audit' );
					}
				}
			}

			$count                    = count( $issues );
			$summary['total_issues'] += $count;
			$summary['items'][]       = array(
				'id'         => $post->ID,
				'title'      => get_the_title( $post->ID ) ? get_the_title( $post->ID ) : __( '(No title)', 'localtools-studio-accessibility-audit' ),
				'type'       => $post->post_type,
				'edit_url'   => get_edit_post_link( $post->ID, '' ),
				'view_url'   => get_permalink( $post->ID ),
				'count'      => $count,
				'highlights' => array_slice( array_unique( $issues ), 0, 3 ),
			);
		}

		// Compute simple transparent health score (0-100)
		$penalty          = min( 100, (int) round( ( $summary['total_issues'] / max( 1, $summary['scanned_count'] ) ) * 18 ) );
		$summary['score'] = max( 0, 100 - $penalty );

		usort(
			$summary['items'],
			function ( $a, $b ) {
				return $b['count'] <=> $a['count'];
			}
		);

		return $summary;
	}

	public static function render_skip_link() {
		$settings = self::get_settings();
		if ( empty( $settings['enable_skip_link'] ) ) {
			return;
		}
		$target = ! empty( $settings['skip_target_id'] ) ? $settings['skip_target_id'] : 'main';
		printf(
			'<a class="cleara11y-skip-link" href="#%s">%s</a>',
			esc_attr( $target ),
			esc_html__( 'Skip to main content', 'localtools-studio-accessibility-audit' )
		);
	}

	public static function enqueue_frontend_assets() {
		$settings = self::get_settings();
		$css      = '';

		if ( ! empty( $settings['enable_skip_link'] ) ) {
			$css .= '.cleara11y-skip-link{position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden;z-index:999999;}';
			$css .= '.cleara11y-skip-link:focus{position:fixed;left:16px;top:16px;width:auto;height:auto;padding:10px 16px;background:#0F172A;color:#FFFFFF;font-weight:700;border-radius:6px;text-decoration:none;outline:3px solid #0F766E;}';
		}

		if ( ! empty( $settings['enable_focus_ring'] ) ) {
			$css .= 'a:focus-visible,button:focus-visible,input:focus-visible,select:focus-visible,textarea:focus-visible{outline:2px solid #0F766E !important;outline-offset:2px !important;}';
		}

		if ( ! empty( $settings['enhance_blank_links'] ) ) {
			$css .= '.cleara11y-sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0;}';
		}

		if ( '' !== $css ) {
			wp_register_style( 'cleara11y-frontend', false, array(), CLEARA11Y_VERSION );
			wp_enqueue_style( 'cleara11y-frontend' );
			wp_add_inline_style( 'cleara11y-frontend', $css );
		}
	}

	public static function enhance_content_markup( $content ) {
		if ( is_admin() || '' === trim( $content ) ) {
			return $content;
		}
		$settings = self::get_settings();
		if ( empty( $settings['enhance_blank_links'] ) ) {
			return $content;
		}
		if ( false === stripos( $content, 'target="_blank"' ) && false === stripos( $content, "target='_blank'" ) ) {
			return $content;
		}
		$sr_label = '<span class="cleara11y-sr-only"> ' . esc_html__( '(opens in a new tab)', 'localtools-studio-accessibility-audit' ) . '</span>';
		return preg_replace_callback(
			'/<a\b([^>]*target=["\']_blank["\'][^>]*)>(.*?)<\/a>/is',
			function ( $m ) use ( $sr_label ) {
				if ( false !== strpos( $m[2], 'cleara11y-sr-only' ) ) {
					return $m[0];
				}
				return '<a' . $m[1] . '>' . $m[2] . $sr_label . '</a>';
			},
			$content
		);
	}

	public static function render_admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tab      = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'audit';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$updated  = isset( $_GET['cleara11y_updated'] ) ? sanitize_key( wp_unslash( $_GET['cleara11y_updated'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$stmt_id  = isset( $_GET['statement_id'] ) ? absint( $_GET['statement_id'] ) : 0;
		$settings = self::get_settings();
		?>
		<div class="wrap cleara11y-wrap">
			<h1><?php esc_html_e( 'ClearA11y — EAA & WCAG 2.2 Accessibility Audit', 'localtools-studio-accessibility-audit' ); ?></h1>
			<p class="cleara11y-lead"><?php esc_html_e( '100% local, overlay-free accessibility scanner and markup helper for WordPress.', 'localtools-studio-accessibility-audit' ); ?></p>

			<?php if ( 'fixes_saved' === $updated ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Markup fix settings saved.', 'localtools-studio-accessibility-audit' ); ?></p></div>
			<?php elseif ( 'statement_created' === $updated && $stmt_id > 0 ) : ?>
				<?php $stmt_edit_link = get_edit_post_link( $stmt_id ); ?>
				<div class="notice notice-success is-dismissible">
					<p>
						<?php esc_html_e( 'EAA Accessibility Statement draft page created!', 'localtools-studio-accessibility-audit' ); ?>
						<?php if ( $stmt_edit_link ) : ?>
							<a href="<?php echo esc_url( $stmt_edit_link ); ?>"><strong><?php esc_html_e( 'Edit & Publish Page →', 'localtools-studio-accessibility-audit' ); ?></strong></a>
						<?php endif; ?>
					</p>
				</div>
			<?php endif; ?>

			<nav class="nav-tab-wrapper">
				<a href="<?php echo esc_url( admin_url( 'tools.php?page=cleara11y-eaa-audit&tab=audit' ) ); ?>" class="nav-tab <?php echo 'audit' === $tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( '1. Site Audit', 'localtools-studio-accessibility-audit' ); ?></a>
				<a href="<?php echo esc_url( admin_url( 'tools.php?page=cleara11y-eaa-audit&tab=fixes' ) ); ?>" class="nav-tab <?php echo 'fixes' === $tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( '2. Markup Fixes (No Overlay)', 'localtools-studio-accessibility-audit' ); ?></a>
				<a href="<?php echo esc_url( admin_url( 'tools.php?page=cleara11y-eaa-audit&tab=statement' ) ); ?>" class="nav-tab <?php echo 'statement' === $tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( '3. EAA Statement Generator', 'localtools-studio-accessibility-audit' ); ?></a>
			</nav>

			<div class="cleara11y-panel">
				<?php
				if ( 'fixes' === $tab ) {
					self::render_fixes_tab( $settings );
				} elseif ( 'statement' === $tab ) {
					self::render_statement_tab( $settings );
				} else {
					self::render_audit_tab();
				}
				?>
			</div>
		</div>
		<?php
	}

	private static function render_audit_tab() {
		$audit = self::run_site_audit( 50 );
		?>
		<div class="cleara11y-kpis">
			<div class="cleara11y-kpi">
				<span class="kpi-label"><?php esc_html_e( 'Health Score', 'localtools-studio-accessibility-audit' ); ?></span>
				<strong class="kpi-val"><?php echo esc_html( $audit['score'] ); ?>/100</strong>
			</div>
			<div class="cleara11y-kpi">
				<span class="kpi-label"><?php esc_html_e( 'Pages Scanned', 'localtools-studio-accessibility-audit' ); ?></span>
				<strong class="kpi-val"><?php echo esc_html( $audit['scanned_count'] ); ?></strong>
			</div>
			<div class="cleara11y-kpi">
				<span class="kpi-label"><?php esc_html_e( 'Missing Alt', 'localtools-studio-accessibility-audit' ); ?></span>
				<strong class="kpi-val"><?php echo esc_html( $audit['missing_alt'] ); ?></strong>
			</div>
			<div class="cleara11y-kpi">
				<span class="kpi-label"><?php esc_html_e( 'Heading Skips', 'localtools-studio-accessibility-audit' ); ?></span>
				<strong class="kpi-val"><?php echo esc_html( $audit['heading_skips'] ); ?></strong>
			</div>
			<div class="cleara11y-kpi">
				<span class="kpi-label"><?php esc_html_e( 'Link / Label Issues', 'localtools-studio-accessibility-audit' ); ?></span>
				<strong class="kpi-val"><?php echo esc_html( $audit['empty_links'] + $audit['missing_labels'] ); ?></strong>
			</div>
		</div>

		<?php if ( empty( $audit['items'] ) ) : ?>
			<p><?php esc_html_e( 'No published posts or pages found to scan yet.', 'localtools-studio-accessibility-audit' ); ?></p>
		<?php else : ?>
			<table class="widefat striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Title', 'localtools-studio-accessibility-audit' ); ?></th>
						<th><?php esc_html_e( 'Type', 'localtools-studio-accessibility-audit' ); ?></th>
						<th><?php esc_html_e( 'Issues', 'localtools-studio-accessibility-audit' ); ?></th>
						<th><?php esc_html_e( 'Top Findings', 'localtools-studio-accessibility-audit' ); ?></th>
						<th><?php esc_html_e( 'Action', 'localtools-studio-accessibility-audit' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $audit['items'] as $item ) : ?>
						<tr>
							<td><strong><?php echo esc_html( $item['title'] ); ?></strong></td>
							<td><?php echo esc_html( ucfirst( $item['type'] ) ); ?></td>
							<td>
								<?php if ( 0 === $item['count'] ) : ?>
									<span class="cleara11y-badge pass"><?php esc_html_e( '0 issues', 'localtools-studio-accessibility-audit' ); ?></span>
								<?php else : ?>
									<span class="cleara11y-badge warn"><?php echo esc_html( $item['count'] ); ?></span>
								<?php endif; ?>
							</td>
							<td>
								<?php
								echo empty( $item['highlights'] )
									? esc_html__( 'Passed all content checks', 'localtools-studio-accessibility-audit' )
									: esc_html( implode( '; ', $item['highlights'] ) );
								?>
							</td>
							<td>
								<?php if ( ! empty( $item['edit_url'] ) ) : ?>
									<a href="<?php echo esc_url( $item['edit_url'] ); ?>" class="button button-small"><?php esc_html_e( 'Edit', 'localtools-studio-accessibility-audit' ); ?></a>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif;
	}

	private static function render_fixes_tab( $settings ) {
		?>
		<form method="post" action="">
			<?php wp_nonce_field( 'cleara11y_save_fixes', 'cleara11y_nonce' ); ?>
			<input type="hidden" name="cleara11y_action" value="save_fixes" />
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Skip-to-Content Link', 'localtools-studio-accessibility-audit' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="enable_skip_link" value="1" <?php checked( 1, (int) $settings['enable_skip_link'] ); ?> />
							<?php esc_html_e( 'Inject a keyboard-accessible "Skip to main content" link at the top of pages (WCAG 2.4.1).', 'localtools-studio-accessibility-audit' ); ?>
						</label>
						<p class="description">
							<?php esc_html_e( 'Target element ID (default: main):', 'localtools-studio-accessibility-audit' ); ?>
							<input type="text" name="skip_target_id" value="<?php echo esc_attr( $settings['skip_target_id'] ); ?>" class="regular-text" style="max-width:180px;margin-left:6px;" />
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Keyboard Focus Outline Guard', 'localtools-studio-accessibility-audit' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="enable_focus_ring" value="1" <?php checked( 1, (int) $settings['enable_focus_ring'] ); ?> />
							<?php esc_html_e( 'Ensure high-contrast :focus-visible outlines on links, buttons, and inputs (WCAG 2.4.7).', 'localtools-studio-accessibility-audit' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'New-Tab Screen Reader Context', 'localtools-studio-accessibility-audit' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="enhance_blank_links" value="1" <?php checked( 1, (int) $settings['enhance_blank_links'] ); ?> />
							<?php esc_html_e( 'Append screen-reader-only "(opens in a new tab)" context to target="_blank" links.', 'localtools-studio-accessibility-audit' ); ?>
						</label>
					</td>
				</tr>
			</table>
			<?php submit_button( __( 'Save Markup Fixes', 'localtools-studio-accessibility-audit' ) ); ?>
		</form>
		<?php
	}

	private static function render_statement_tab( $settings ) {
		?>
		<p><?php esc_html_e( 'Generate a clean European Accessibility Act (EAA) & WCAG Accessibility Statement as a WordPress draft page ready for review.', 'localtools-studio-accessibility-audit' ); ?></p>
		<form method="post" action="">
			<?php wp_nonce_field( 'cleara11y_generate_statement', 'cleara11y_nonce' ); ?>
			<input type="hidden" name="cleara11y_action" value="generate_statement" />
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="cleara11y_org"><?php esc_html_e( 'Organization / Site Name', 'localtools-studio-accessibility-audit' ); ?></label></th>
					<td><input id="cleara11y_org" type="text" name="org_name" value="<?php echo esc_attr( $settings['org_name'] ); ?>" class="regular-text" required /></td>
				</tr>
				<tr>
					<th scope="row"><label for="cleara11y_email"><?php esc_html_e( 'Accessibility Contact Email', 'localtools-studio-accessibility-audit' ); ?></label></th>
					<td><input id="cleara11y_email" type="email" name="contact_email" value="<?php echo esc_attr( $settings['contact_email'] ); ?>" class="regular-text" required /></td>
				</tr>
				<tr>
					<th scope="row"><label for="cleara11y_std"><?php esc_html_e( 'Target Standard', 'localtools-studio-accessibility-audit' ); ?></label></th>
					<td>
						<select id="cleara11y_std" name="standard">
							<option value="WCAG 2.1 Level AA / EN 301 549" <?php selected( $settings['standard'], 'WCAG 2.1 Level AA / EN 301 549' ); ?>>WCAG 2.1 Level AA / EN 301 549 (EAA Standard)</option>
							<option value="WCAG 2.2 Level AA" <?php selected( $settings['standard'], 'WCAG 2.2 Level AA' ); ?>>WCAG 2.2 Level AA</option>
						</select>
					</td>
				</tr>
			</table>
			<?php submit_button( __( 'Create Accessibility Statement Draft Page', 'localtools-studio-accessibility-audit' ) ); ?>
		</form>
		<?php
	}
}

ClearA11y_Plugin::init();
