<?php
/**
 * Admin page, AJAX handlers and privacy text.
 *
 * @package KerblyAccessibilityChecker
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tools > Accessibility Check.
 */
class Kerbly_AC_Admin {

	const PAGE_SLUG = 'kerbly-accessibility-checker';
	const NONCE     = 'kerbly_ac';

	/**
	 * Hook everything up.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_page' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'wp_ajax_kerbly_ac_start', array( __CLASS__, 'ajax_start' ) );
		add_action( 'wp_ajax_kerbly_ac_status', array( __CLASS__, 'ajax_status' ) );
		add_action( 'admin_init', array( __CLASS__, 'privacy_policy_text' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( KERBLY_AC_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Add the page under Tools.
	 */
	public static function register_page() {
		add_management_page(
			__( 'Kerbly Accessibility Check', 'kerbly-accessibility-checker' ),
			__( 'Accessibility Check', 'kerbly-accessibility-checker' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * "Check my site" shortcut on the Plugins screen.
	 *
	 * @param string[] $links Existing links.
	 * @return string[]
	 */
	public static function action_links( $links ) {
		$link = '<a href="' . esc_url( admin_url( 'tools.php?page=' . self::PAGE_SLUG ) ) . '">'
			. esc_html__( 'Check my site', 'kerbly-accessibility-checker' ) . '</a>';
		array_unshift( $links, $link );
		return $links;
	}

	/**
	 * Load the script and styles on our page only.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public static function enqueue( $hook ) {
		if ( 'tools_page_' . self::PAGE_SLUG !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'kerbly-ac-admin',
			plugins_url( 'assets/admin.css', KERBLY_AC_FILE ),
			array(),
			KERBLY_AC_VERSION
		);
		wp_enqueue_script(
			'kerbly-ac-admin',
			plugins_url( 'assets/admin.js', KERBLY_AC_FILE ),
			array(),
			KERBLY_AC_VERSION,
			true
		);
		wp_localize_script(
			'kerbly-ac-admin',
			'kerblyAc',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( self::NONCE ),
				'i18n'    => array(
					'starting'   => __( 'Starting the scan…', 'kerbly-accessibility-checker' ),
					'scanning'   => __( 'Scanning your page. This usually takes about 30 seconds…', 'kerbly-accessibility-checker' ),
					'timeout'    => __( 'The scan is taking longer than expected. Open the full report on Kerbly to see it when it finishes.', 'kerbly-accessibility-checker' ),
					'failed'     => __( 'The scan could not be completed.', 'kerbly-accessibility-checker' ),
					'generic'    => __( 'Something went wrong. Please try again.', 'kerbly-accessibility-checker' ),
					'score'      => __( 'Accessibility score', 'kerbly-accessibility-checker' ),
					'outOf'      => __( 'out of 100', 'kerbly-accessibility-checker' ),
					'issuesFound' => __( 'issues found', 'kerbly-accessibility-checker' ),
					'topIssues'  => __( 'Most important issues', 'kerbly-accessibility-checker' ),
					'elements'   => __( 'affected elements', 'kerbly-accessibility-checker' ),
					'fullReport' => __( 'Open the full report on Kerbly', 'kerbly-accessibility-checker' ),
					'noIssues'   => __( 'No issues were found by the automated checks. Automated tools cannot find every problem, so a manual check is still worthwhile.', 'kerbly-accessibility-checker' ),
					'critical'   => __( 'Critical', 'kerbly-accessibility-checker' ),
					'serious'    => __( 'Serious', 'kerbly-accessibility-checker' ),
					'moderate'   => __( 'Moderate', 'kerbly-accessibility-checker' ),
					'minor'      => __( 'Minor', 'kerbly-accessibility-checker' ),
				),
			)
		);
	}

	/**
	 * Only pages on this site may be scanned, so the plugin cannot be used to
	 * scan other people's websites through this server.
	 *
	 * @param string $url Address entered by the administrator.
	 * @return string|WP_Error Cleaned address, or an error.
	 */
	private static function validate_url( $url ) {
		$url = esc_url_raw( trim( $url ), array( 'http', 'https' ) );
		if ( '' === $url ) {
			return new WP_Error( 'kerbly_bad_url', __( 'Please enter a valid page address starting with http:// or https://.', 'kerbly-accessibility-checker' ) );
		}

		$host      = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		$site_host = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
		$strip     = static function ( $h ) {
			return 0 === strpos( $h, 'www.' ) ? substr( $h, 4 ) : $h;
		};

		if ( '' === $host || $strip( $host ) !== $strip( $site_host ) ) {
			return new WP_Error( 'kerbly_other_site', __( 'For safety, this plugin only scans pages on this website.', 'kerbly-accessibility-checker' ) );
		}

		return $url;
	}

	/**
	 * AJAX: start a scan.
	 */
	public static function ajax_start() {
		check_ajax_referer( self::NONCE, 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to do this.', 'kerbly-accessibility-checker' ) ), 403 );
		}

		$raw = isset( $_POST['url'] ) ? sanitize_text_field( wp_unslash( $_POST['url'] ) ) : '';
		$url = self::validate_url( $raw );
		if ( is_wp_error( $url ) ) {
			wp_send_json_error( array( 'message' => $url->get_error_message() ), 400 );
		}

		$scan_id = Kerbly_AC_API::start_scan( $url );
		if ( is_wp_error( $scan_id ) ) {
			wp_send_json_error( array( 'message' => $scan_id->get_error_message() ), 502 );
		}

		wp_send_json_success(
			array(
				'scanId' => $scan_id,
				'url'    => $url,
			)
		);
	}

	/**
	 * AJAX: check on a scan and return a trimmed result.
	 */
	public static function ajax_status() {
		check_ajax_referer( self::NONCE, 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to do this.', 'kerbly-accessibility-checker' ) ), 403 );
		}

		$scan_id = isset( $_POST['scanId'] ) ? sanitize_text_field( wp_unslash( $_POST['scanId'] ) ) : '';
		$result  = Kerbly_AC_API::get_scan( $scan_id );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 502 );
		}

		if ( 'COMPLETE' === $result['status'] ) {
			update_option(
				KERBLY_AC_OPTION_LAST,
				array(
					'id'     => $result['id'],
					'score'  => $result['score'],
					'issues' => $result['totalIssues'],
					'time'   => time(),
				),
				false
			);
		}

		wp_send_json_success( $result );
	}

	/**
	 * Suggested text for Settings > Privacy > Policy Guide.
	 */
	public static function privacy_policy_text() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$text = '<p class="privacy-policy-tutorial">' . esc_html__( 'Kerbly Accessibility Checker does not collect or store visitor data and adds nothing to your public pages.', 'kerbly-accessibility-checker' ) . '</p>'
			. '<p>' . esc_html__( 'Only when an administrator starts a scan from the dashboard, this site sends the address of the page to be scanned, the address of this site, the plugin version and a tag saying the request came from this plugin to the Kerbly service (kerbly.analytihq.com). Kerbly loads that public page, runs automated accessibility checks and returns the result. No visitor or user information is sent. Terms of use: https://kerbly.analytihq.com/terms. Privacy policy: https://kerbly.analytihq.com/privacy.', 'kerbly-accessibility-checker' ) . '</p>';
		wp_add_privacy_policy_content( 'Kerbly Accessibility Checker', wp_kses_post( wpautop( $text, false ) ) );
	}

	/**
	 * Render the Tools page.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$home = home_url( '/' );
		$last = get_option( KERBLY_AC_OPTION_LAST );
		?>
		<div class="wrap kerbly-ac">
			<h1><?php echo esc_html__( 'Kerbly Accessibility Check', 'kerbly-accessibility-checker' ); ?></h1>

			<p>
				<?php echo esc_html__( 'Scan a page of your website for common accessibility problems, such as images without descriptions, low colour contrast and form fields without labels. You get a score and the most important issues, with a link to the full plain-English report.', 'kerbly-accessibility-checker' ); ?>
			</p>

			<form id="kerbly-ac-form" class="kerbly-ac__form">
				<label for="kerbly-ac-url"><?php echo esc_html__( 'Page to scan', 'kerbly-accessibility-checker' ); ?></label>
				<input type="url" id="kerbly-ac-url" class="regular-text" value="<?php echo esc_attr( $home ); ?>" required />
				<button type="submit" class="button button-primary" id="kerbly-ac-run"><?php echo esc_html__( 'Run scan', 'kerbly-accessibility-checker' ); ?></button>
			</form>
			<p class="description"><?php echo esc_html__( 'Only pages on this website can be scanned.', 'kerbly-accessibility-checker' ); ?></p>

			<div id="kerbly-ac-status" class="kerbly-ac__status" role="status" aria-live="polite"></div>
			<div id="kerbly-ac-result" class="kerbly-ac__result"></div>

			<?php if ( is_array( $last ) && ! empty( $last['id'] ) && Kerbly_AC_API::is_valid_id( $last['id'] ) ) : ?>
				<p class="kerbly-ac__last">
					<?php
					printf(
						/* translators: 1: score, 2: date and time of the last scan */
						esc_html__( 'Last scan: score %1$s on %2$s.', 'kerbly-accessibility-checker' ),
						esc_html( isset( $last['score'] ) ? (string) (int) $last['score'] : '–' ),
						esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), isset( $last['time'] ) ? (int) $last['time'] : time() ) )
					);
					?>
					<a href="<?php echo esc_url( KERBLY_AC_SERVICE_URL . 'scan/' . rawurlencode( $last['id'] ) ); ?>" target="_blank" rel="noopener">
						<?php echo esc_html__( 'Open that report', 'kerbly-accessibility-checker' ); ?>
					</a>
				</p>
			<?php endif; ?>

			<h2><?php echo esc_html__( 'What to know', 'kerbly-accessibility-checker' ); ?></h2>
			<ul class="ul-disc">
				<li><?php echo esc_html__( 'When you click "Run scan", this site sends the page address to the Kerbly service, which loads the public page and checks it. Nothing else is sent, and nothing runs in the background.', 'kerbly-accessibility-checker' ); ?></li>
				<li><?php echo esc_html__( 'Automated tools find many, but not all, accessibility problems. A scan is not a guarantee of legal compliance and is not legal advice.', 'kerbly-accessibility-checker' ); ?></li>
				<li>
					<?php
					printf(
						/* translators: 1: link to the Kerbly terms of use, 2: link to the Kerbly privacy policy */
						esc_html__( 'See the Kerbly %1$s and %2$s.', 'kerbly-accessibility-checker' ),
						'<a href="' . esc_url( KERBLY_AC_SERVICE_URL . 'terms' ) . '" target="_blank" rel="noopener">' . esc_html__( 'terms of use', 'kerbly-accessibility-checker' ) . '</a>',
						'<a href="' . esc_url( KERBLY_AC_SERVICE_URL . 'privacy' ) . '" target="_blank" rel="noopener">' . esc_html__( 'privacy policy', 'kerbly-accessibility-checker' ) . '</a>'
					);
					?>
				</li>
			</ul>
		</div>
		<?php
	}
}
