<?php
/**
 * Enquiry form settings, rendering and submission handling.
 *
 * @package Bytaria_Simple_Enquiry
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register and manage the enquiry form and its administration screen.
 */
final class Bytaria_BSE_Plugin {
	const OPTION             = 'bse_settings';
	const ACTION             = 'bse_send_enquiry';
	const ADMIN_THEME_META   = 'bytaria_bse_admin_theme';
	const ADMIN_THEME_ACTION = 'bytaria_bse_save_admin_theme';

	/**
	 * Register the shortcode and WordPress hooks.
	 */
	public static function init() {
		add_shortcode( 'bytaria_enquiry_form', array( __CLASS__, 'shortcode' ) );
		add_action( 'admin_post_bse_refresh_token', array( __CLASS__, 'refresh_token' ) );
		add_action( 'admin_post_nopriv_bse_refresh_token', array( __CLASS__, 'refresh_token' ) );
		add_action( 'admin_post_bse_result', array( __CLASS__, 'result' ) );
		add_action( 'admin_post_nopriv_bse_result', array( __CLASS__, 'result' ) );
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'submit' ) );
		add_action( 'admin_post_nopriv_' . self::ACTION, array( __CLASS__, 'submit' ) );
		add_action( 'admin_post_' . self::ADMIN_THEME_ACTION, array( __CLASS__, 'save_admin_theme' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
	}

	/**
	 * Get the stored settings merged with defaults.
	 *
	 * @return array Merged plugin settings.
	 */
	private static function settings() {
		$defaults = array(
			'recipient'              => get_option( 'admin_email' ),
			'subject'                => __( 'New website enquiry', 'bytaria-simple-enquiry' ),
			'text_color'             => '#20272b',
			'background_color'       => '',
			'field_background_color' => '#ffffff',
			'button_color'           => '#20272b',
			'labels'                 => array(),
			'extras'                 => array(),
			'frontend_language'      => 'site',
			'location_enabled'       => true,
		);
		$stored   = (array) get_option( self::OPTION, array() );
		$settings = wp_parse_args( $stored, $defaults );
		// Only installations with a genuinely customised legacy palette retain custom mode.
		$legacy_custom = false;
		foreach ( self::colour_defaults() as $key => $default ) {
			$settings[ $key ] = self::safe_colour( $settings[ $key ] ?? $default, $default );
			if ( in_array( $key, array( 'text_color', 'background_color', 'field_background_color', 'button_color' ), true ) && $settings[ $key ] !== $default ) {
				$legacy_custom = true;
			}
		}
		$layout               = self::layout_defaults();
		$layout['form_style'] = $legacy_custom ? 'custom' : 'auto';
		return array_merge( $settings, self::sanitize_layout( $stored, $layout ) );
	}

	/**
	 * Default visual settings, also used to normalise existing installations.
	 *
	 * @return array Layout settings.
	 */
	private static function layout_defaults() {
		return array(
			'form_width'      => 800,
			'form_width_unit' => 'px',
			'form_alignment'  => 'center',
			'form_columns'    => 'responsive',
			'form_gap'        => 16,
			'form_style'      => 'auto',
		);
	}

	/**
	 * Default custom palette.
	 *
	 * @return array Colour settings.
	 */
	private static function colour_defaults() {
		return array(
			'text_color'             => '#20272b',
			'background_color'       => '',
			'field_background_color' => '#ffffff',
			'button_color'           => '#20272b',
			'field_text_color'       => '#20272b',
			'button_text_color'      => '#ffffff',
			'field_border_color'     => '#718694',
			'focus_color'            => '#287f91',
		);
	}

	/**
	 * Normalise a hex colour to six digits, rejecting other CSS values.
	 *
	 * @param mixed  $value Submitted colour.
	 * @param string $fallback Valid default.
	 * @return string Safe hex colour or transparent sentinel.
	 */
	private static function safe_colour( $value, $fallback ) {
		$colour = is_string( $value ) ? sanitize_hex_color( $value ) : null;
		if ( ! $colour ) {
			return $fallback;
		}
		$colour = strtolower( $colour );
		if ( 4 === strlen( $colour ) ) {
			$colour = '#' . str_repeat( $colour[1], 2 ) . str_repeat( $colour[2], 2 ) . str_repeat( $colour[3], 2 );
		}
		return $colour;
	}

	/**
	 * Validate layout settings on both read and save.
	 *
	 * @param array $input Input settings.
	 * @param array $fallback Valid current settings or defaults.
	 * @return array Safe layout settings.
	 */
	private static function sanitize_layout( $input, $fallback ) {
		$result  = array();
		$choices = array(
			'form_width_unit' => array( 'px', '%' ),
			'form_alignment'  => array( 'left', 'center', 'right' ),
			'form_columns'    => array( 'single', 'responsive' ),
			'form_style'      => array( 'auto', 'light', 'dark', 'custom', 'inherit' ),
		);
		foreach ( $choices as $key => $allowed ) {
			$result[ $key ] = isset( $input[ $key ] ) && in_array( $input[ $key ], $allowed, true ) ? $input[ $key ] : $fallback[ $key ];
		}
		$width                = self::layout_integer( $input['form_width'] ?? null, $fallback['form_width'] );
		$gap                  = self::layout_integer( $input['form_gap'] ?? null, $fallback['form_gap'] );
		$result['form_width'] = '%' === $result['form_width_unit'] ? max( 10, min( 100, $width ) ) : max( 240, min( 1920, $width ) );
		$result['form_gap']   = max( 8, min( 48, $gap ) );
		return $result;
	}

	/**
	 * Accept integer setting values only (including numeric form strings).
	 *
	 * @param mixed $value Submitted value.
	 * @param int   $fallback Valid fallback.
	 * @return int
	 */
	private static function layout_integer( $value, $fallback ) {
		return is_int( $value ) || ( is_string( $value ) && preg_match( '/^[0-9]{1,6}$/D', $value ) ) ? (int) $value : $fallback;
	}

	/**
	 * Get the translated default field labels.
	 *
	 * @return array Default labels keyed by field.
	 */
	private static function label_defaults() {
		return array(
			'name'     => __( 'Name', 'bytaria-simple-enquiry' ),
			'email'    => __( 'Email', 'bytaria-simple-enquiry' ),
			'phone'    => __( 'Phone', 'bytaria-simple-enquiry' ),
			'location' => __( 'Project location', 'bytaria-simple-enquiry' ),
			'message'  => __( 'How can we help?', 'bytaria-simple-enquiry' ),
			'submit'   => __( 'Send enquiry', 'bytaria-simple-enquiry' ),
		);
	}

	/**
	 * Merge configured field labels with defaults.
	 *
	 * @param array $settings Plugin settings.
	 * @return array Effective field labels.
	 */
	private static function labels( $settings ) {
		$labels = self::label_defaults();
		foreach ( $labels as $key => $default ) {
			if ( ! empty( $settings['labels'][ $key ] ) ) {
				$labels[ $key ] = $settings['labels'][ $key ];
			}
		}
		return $labels;
	}

	/**
	 * Get the supported frontend locale codes and names.
	 *
	 * @return array Locale codes mapped to display names.
	 */
	private static function supported_languages() {
		return array(
			'en_US' => 'English',
			'ro_RO' => 'Română',
			'et'    => 'Eesti',
			'de_DE' => 'Deutsch',
			'fr_FR' => 'Français',
			'es_ES' => 'Español',
			'it_IT' => 'Italiano',
			'pt_PT' => 'Português',
			'nl_NL' => 'Nederlands',
			'pl_PL' => 'Polski',
			'uk'    => 'Українська',
			'ru_RU' => 'Русский',
			'tr_TR' => 'Türkçe',
			'ar'    => 'العربية',
			'zh_CN' => '简体中文',
			'zh_TW' => '繁體中文',
			'ja'    => '日本語',
			'ko_KR' => '한국어',
			'hi_IN' => 'हिन्दी',
			'id_ID' => 'Bahasa Indonesia',
			'vi'    => 'Tiếng Việt',
			'th'    => 'ไทย',
			'sv_SE' => 'Svenska',
			'nb_NO' => 'Norsk bokmål',
			'da_DK' => 'Dansk',
			'fi'    => 'Suomi',
			'cs_CZ' => 'Čeština',
			'sk_SK' => 'Slovenčina',
			'hu_HU' => 'Magyar',
			'el'    => 'Ελληνικά',
			'bg_BG' => 'Български',
			'hr'    => 'Hrvatski',
			'lt_LT' => 'Lietuvių',
			'lv'    => 'Latviešu',
			'he_IL' => 'עברית',
		);
	}

	/**
	 * Determine the public form locale from the shortcode or site settings.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string Supported locale code.
	 */
	private static function frontend_locale( $atts ) {
		$supported      = self::supported_languages();
		$settings       = self::settings();
		$shortcode_lang = isset( $atts['lang'] ) ? sanitize_text_field( $atts['lang'] ) : '';
		if ( isset( $supported[ $shortcode_lang ] ) ) {
			return $shortcode_lang;
		}
		$override = isset( $settings['frontend_language'] ) ? $settings['frontend_language'] : 'site';
		if ( isset( $supported[ $override ] ) ) {
			return $override;
		}
		$site_locale = get_locale();
		if ( isset( $supported[ $site_locale ] ) ) {
			return $site_locale;
		}
		$base = strtolower( substr( $site_locale, 0, 2 ) );
		foreach ( array_keys( $supported ) as $candidate ) {
			if ( strtolower( substr( $candidate, 0, 2 ) ) === $base ) {
				return $candidate;
			}
		}
		return 'en_US';
	}

	/**
	 * Look up a public form string in the bundled translation map.
	 *
	 * @param string $english Original English string.
	 * @param string $locale  Requested locale code.
	 * @return string Translated string or the original English string.
	 */
	private static function frontend_text( $english, $locale ) {
		// Frontend translations are intentionally independent of the WordPress site locale.
		// JSON maps avoid relying on the server's gettext/MO importer, which can fail silently.
		if ( 'en_US' === $locale || 'en' === $locale ) {
			return $english;
		}
		static $translations = array();
		if ( ! array_key_exists( $locale, $translations ) ) {
			$translations[ $locale ] = array();
			if ( isset( self::supported_languages()[ $locale ] ) ) {
				$file = BYTARIA_BSE_PATH . 'languages/frontend-' . $locale . '.json';
				if ( is_readable( $file ) ) {
					// Read an allowlisted, bundled local JSON file; no network or credentials are needed.
					// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local immutable translation resource, not a remote URL.
					$data = json_decode( file_get_contents( $file ), true );
					if ( is_array( $data ) ) {
						$translations[ $locale ] = $data;
					}
				}
			}
		}
		return isset( $translations[ $locale ][ $english ] ) && is_string( $translations[ $locale ][ $english ] ) && '' !== $translations[ $locale ][ $english ]
			? $translations[ $locale ][ $english ] : $english;
	}

	/**
	 * Count Unicode characters in a string.
	 *
	 * @param string $value String to measure.
	 * @return int|false Character count, or false on a regular expression failure.
	 */
	private static function length_chars( $value ) {
		return function_exists( 'mb_strlen' ) ? mb_strlen( $value, 'UTF-8' ) : preg_match_all( '/./us', $value );
	}

	/**
	 * Limit a string to a number of Unicode characters.
	 *
	 * @param string $value String to truncate.
	 * @param int    $limit Maximum character count.
	 * @return string Truncated or original string.
	 */
	private static function truncate_chars( $value, $limit ) {
		if ( self::length_chars( $value ) <= $limit ) {
			return $value;
		}
		if ( function_exists( 'mb_substr' ) ) {
			return mb_substr( $value, 0, $limit, 'UTF-8' );
		}
		preg_match_all( '/./us', $value, $matches );
		return implode( '', array_slice( $matches[0], 0, $limit ) );
	}

	/**
	 * Register the plugin settings page.
	 */
	public static function menu() {
		add_options_page( __( 'Simple Enquiry', 'bytaria-simple-enquiry' ), __( 'Simple Enquiry', 'bytaria-simple-enquiry' ), 'manage_options', 'bytaria-simple-enquiry', array( __CLASS__, 'settings_page' ) );
	}

	/**
	 * Register the settings and their sanitization callback.
	 */
	public static function register_settings() {
		register_setting(
			'bse_group',
			self::OPTION,
			array(
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
				'default'           => array(),
			)
		);
	}

	/**
	 * Validate and sanitize the submitted form settings.
	 *
	 * @param mixed $input Submitted settings.
	 * @return array Sanitized settings.
	 */
	public static function sanitize_settings( $input ) {
		if ( ! is_array( $input ) ) {
			return self::settings();
		}
		$current       = self::settings();
		$raw_recipient = isset( $input['recipient'] ) && is_string( $input['recipient'] ) ? trim( $input['recipient'], ' ' ) : '';
		$email         = sanitize_email( $raw_recipient );
		if ( $raw_recipient !== $email || ! is_email( $email ) ) {
			add_settings_error( self::OPTION, 'bad_email', __( 'Enter a valid recipient email address.', 'bytaria-simple-enquiry' ) );
			$email = $current['recipient'];
		}
		$subject = sanitize_text_field( isset( $input['subject'] ) && is_string( $input['subject'] ) ? $input['subject'] : '' );
		$labels  = array();
		foreach ( self::label_defaults() as $key => $default ) {
			if ( isset( $input['labels'] ) && is_array( $input['labels'] ) && isset( $input['labels'][ $key ] ) && is_string( $input['labels'][ $key ] ) ) {
				$labels[ $key ] = sanitize_text_field( $input['labels'][ $key ] );
			}
		}
		$extras = array();
		foreach ( range( 1, 5 ) as $n ) {
			$row   = isset( $input['extras'] ) && is_array( $input['extras'] ) && isset( $input['extras'][ $n ] ) && is_array( $input['extras'][ $n ] ) ? $input['extras'][ $n ] : array();
			$label = isset( $row['label'] ) && is_string( $row['label'] ) ? sanitize_text_field( $row['label'] ) : '';
			if ( '' === $label ) {
				continue;
			}
			$type         = isset( $row['type'] ) && is_string( $row['type'] ) && in_array( $row['type'], array( 'text', 'textarea' ), true ) ? $row['type'] : 'text';
			$extras[ $n ] = array(
				'label'    => self::truncate_chars( $label, 80 ),
				'type'     => $type,
				'required' => ! empty( $row['required'] ),
			);
		}
		$colours = array();
		foreach ( self::colour_defaults() as $key => $default ) {
			$colours[ $key ] = array_key_exists( $key, $input ) ? self::safe_colour( $input[ $key ], $default ) : $current[ $key ];
		}

		return array_merge(
			array(
				'recipient'         => $email,
				'subject'           => '' !== $subject ? $subject : __( 'New website enquiry', 'bytaria-simple-enquiry' ),
				'labels'            => $labels,
				'location_enabled'  => isset( $input['location_enabled'] ) && in_array( $input['location_enabled'], array( '0', '1', 0, 1, false, true ), true ) ? (bool) $input['location_enabled'] : (bool) $current['location_enabled'],
				'extras'            => $extras,
				'frontend_language' => isset( $input['frontend_language'] ) && is_string( $input['frontend_language'] ) && isset( self::supported_languages()[ $input['frontend_language'] ] ) ? $input['frontend_language'] : 'site',
			),
			$colours,
			self::sanitize_layout( $input, $current )
		);
	}

	/**
	 * Get the current administrator appearance preference.
	 *
	 * @return string Light, dark or system preference.
	 */
	private static function admin_theme() {
		$theme = get_user_meta( get_current_user_id(), self::ADMIN_THEME_META, true );
		return in_array( $theme, array( 'light', 'dark', 'system' ), true ) ? $theme : 'system';
	}

	/**
	 * Save the authenticated administrator appearance preference.
	 */
	public static function save_admin_theme() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to change these settings.', 'bytaria-simple-enquiry' ), '', array( 'response' => 403 ) );
		}
		if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || ! is_string( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) {
			wp_die( esc_html__( 'Invalid request.', 'bytaria-simple-enquiry' ), '', array( 'response' => 405 ) );
		}
		check_admin_referer( self::ADMIN_THEME_ACTION );
		$theme = isset( $_POST['bytaria_bse_admin_theme'] ) && is_string( $_POST['bytaria_bse_admin_theme'] ) ? sanitize_text_field( wp_unslash( $_POST['bytaria_bse_admin_theme'] ) ) : '';
		if ( ! in_array( $theme, array( 'light', 'dark', 'system' ), true ) ) {
			wp_die( esc_html__( 'Invalid appearance preference.', 'bytaria-simple-enquiry' ), '', array( 'response' => 400 ) );
		}
		update_user_meta( get_current_user_id(), self::ADMIN_THEME_META, $theme );
		wp_safe_redirect( admin_url( 'options-general.php?page=bytaria-simple-enquiry' ) );
		exit;
	}

	/**
	 * Enqueue assets only on the plugin settings page.
	 *
	 * @param string $hook Current admin page hook suffix.
	 */
	public static function admin_assets( $hook ) {
		if ( 'settings_page_bytaria-simple-enquiry' !== $hook ) {
			return;
		}
		wp_enqueue_style( 'bytaria-bse-admin', plugins_url( 'assets/css/admin.css', BYTARIA_BSE_PATH . 'bytaria-simple-enquiry.php' ), array(), BYTARIA_BSE_VERSION . '-2' );
		wp_enqueue_script( 'bytaria-bse-admin', plugins_url( 'assets/js/admin.js', BYTARIA_BSE_PATH . 'bytaria-simple-enquiry.php' ), array(), BYTARIA_BSE_VERSION, true );
		wp_add_inline_script( 'bytaria-bse-admin', 'window.bytariaBseAdmin = ' . wp_json_encode( array( 'copied' => __( 'Copied', 'bytaria-simple-enquiry' ) ) ) . ';', 'before' );
	}

	/**
	 * Render the plugin settings page for authorized administrators.
	 */
	public static function settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s     = self::settings();
		$theme = self::admin_theme();
		?>
		<div class="wrap bytaria-bse-admin" data-bytaria-bse-theme="<?php echo esc_attr( $theme ); ?>">
		<header class="bytaria-bse-header">
			<div><span class="bytaria-bse-brand">BYTARIA</span><h1><?php esc_html_e( 'Simple Enquiry', 'bytaria-simple-enquiry' ); ?></h1><p><?php esc_html_e( 'Configure your website enquiry form.', 'bytaria-simple-enquiry' ); ?></p></div>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="bytaria-bse-theme-form">
				<input type="hidden" name="action" value="<?php echo esc_attr( self::ADMIN_THEME_ACTION ); ?>">
				<?php wp_nonce_field( self::ADMIN_THEME_ACTION ); ?>
				<label for="bytaria-bse-admin-theme"><?php esc_html_e( 'Admin appearance', 'bytaria-simple-enquiry' ); ?></label>
				<div class="bytaria-bse-controls">
					<select id="bytaria-bse-admin-theme" name="bytaria_bse_admin_theme">
						<option value="system" <?php selected( $theme, 'system' ); ?>><?php esc_html_e( 'System', 'bytaria-simple-enquiry' ); ?></option>
						<option value="light" <?php selected( $theme, 'light' ); ?>><?php esc_html_e( 'Light', 'bytaria-simple-enquiry' ); ?></option>
						<option value="dark" <?php selected( $theme, 'dark' ); ?>><?php esc_html_e( 'Dark', 'bytaria-simple-enquiry' ); ?></option>
					</select>
					<button class="button" type="submit"><?php esc_html_e( 'Save appearance', 'bytaria-simple-enquiry' ); ?></button>
				</div>
				<p><?php esc_html_e( 'Only affects your admin view. Save form changes before switching appearance.', 'bytaria-simple-enquiry' ); ?></p>
			</form>
		</header>
		<section class="bytaria-bse-panel"><h2><?php esc_html_e( 'Shortcode', 'bytaria-simple-enquiry' ); ?></h2><p><?php esc_html_e( 'Paste this into a Gutenberg Shortcode block or a shortcode widget in your page builder.', 'bytaria-simple-enquiry' ); ?></p><input id="bse-shortcode" type="text" class="regular-text" value="[bytaria_enquiry_form]" readonly aria-label="<?php echo esc_attr__( 'Simple Enquiry shortcode', 'bytaria-simple-enquiry' ); ?>"> <button type="button" class="button" id="bse-copy-shortcode"><?php esc_html_e( 'Copy shortcode', 'bytaria-simple-enquiry' ); ?></button><span id="bse-copy-feedback" role="status"></span></section>

		<form method="post" action="options.php">
			<?php settings_fields( 'bse_group' ); ?>
			<section class="bytaria-bse-panel"><h2><?php esc_html_e( 'Language and email delivery', 'bytaria-simple-enquiry' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr><th scope="row"><label for="bse-frontend-language"><?php esc_html_e( 'Frontend language', 'bytaria-simple-enquiry' ); ?></label></th>
				<td><select id="bse-frontend-language" name="<?php echo esc_attr( self::OPTION ); ?>[frontend_language]">
					<option value="site" <?php selected( $s['frontend_language'], 'site' ); ?>><?php esc_html_e( 'Use WordPress site language (default)', 'bytaria-simple-enquiry' ); ?></option>
					<?php foreach ( self::supported_languages() as $locale_code => $language_name ) : ?>
						<option value="<?php echo esc_attr( $locale_code ); ?>" <?php selected( $s['frontend_language'], $locale_code ); ?>><?php echo esc_html( $language_name . ' (' . $locale_code . ')' ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="description"><?php esc_html_e( 'Overrides the public form only. Unsupported site languages fall back to English. A shortcode lang attribute takes precedence.', 'bytaria-simple-enquiry' ); ?></p>
				<p><a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open website', 'bytaria-simple-enquiry' ); ?></a></p>
				</td></tr>
				<tr><th scope="row"><label for="bse-recipient"><?php esc_html_e( 'Recipient email', 'bytaria-simple-enquiry' ); ?></label></th>
				<td><input class="regular-text" type="email" id="bse-recipient" name="<?php echo esc_attr( self::OPTION ); ?>[recipient]" value="<?php echo esc_attr( $s['recipient'] ); ?>" required></td></tr>
				<tr><th scope="row"><label for="bse-subject"><?php esc_html_e( 'Email subject', 'bytaria-simple-enquiry' ); ?></label></th>
				<td><input class="regular-text" type="text" id="bse-subject" name="<?php echo esc_attr( self::OPTION ); ?>[subject]" value="<?php echo esc_attr( $s['subject'] ); ?>" maxlength="120"><p class="description"><?php esc_html_e( 'Subject used for incoming enquiry emails.', 'bytaria-simple-enquiry' ); ?></p></td></tr>
			</table></section>
			<section class="bytaria-bse-panel">
				<h2><?php esc_html_e( 'Form layout', 'bytaria-simple-enquiry' ); ?></h2>
				<p><?php esc_html_e( 'Control the maximum width, alignment and spacing of your public form. The form never exceeds its available container width.', 'bytaria-simple-enquiry' ); ?></p>
				<table class="form-table" role="presentation">
					<tr><th scope="row"><label for="bse-form-width"><?php esc_html_e( 'Maximum form width', 'bytaria-simple-enquiry' ); ?></label></th>
						<td><input type="number" id="bse-form-width" name="<?php echo esc_attr( self::OPTION ); ?>[form_width]" value="<?php echo esc_attr( $s['form_width'] ); ?>" min="10" max="1920" step="1" required>
						<select id="bse-form-width-unit" aria-label="<?php esc_attr_e( 'Width unit', 'bytaria-simple-enquiry' ); ?>" name="<?php echo esc_attr( self::OPTION ); ?>[form_width_unit]">
							<option value="px" <?php selected( $s['form_width_unit'], 'px' ); ?>>px</option>
							<option value="%" <?php selected( $s['form_width_unit'], '%' ); ?>>%</option>
						</select>
						<p class="description"><?php esc_html_e( '240–1920 pixels or 10–100 percent of the available width. A value of 100% fills the containing block. Percentage widths retain at least 240 pixels when space permits.', 'bytaria-simple-enquiry' ); ?></p></td></tr>
					<tr><th scope="row"><label for="bse-form-alignment"><?php esc_html_e( 'Form alignment', 'bytaria-simple-enquiry' ); ?></label></th>
						<td><select id="bse-form-alignment" name="<?php echo esc_attr( self::OPTION ); ?>[form_alignment]">
							<option value="left" <?php selected( $s['form_alignment'], 'left' ); ?>><?php esc_html_e( 'Left', 'bytaria-simple-enquiry' ); ?></option>
							<option value="center" <?php selected( $s['form_alignment'], 'center' ); ?>><?php esc_html_e( 'Centre', 'bytaria-simple-enquiry' ); ?></option>
							<option value="right" <?php selected( $s['form_alignment'], 'right' ); ?>><?php esc_html_e( 'Right', 'bytaria-simple-enquiry' ); ?></option>
						</select></td></tr>
					<tr><th scope="row"><label for="bse-form-columns"><?php esc_html_e( 'Field layout', 'bytaria-simple-enquiry' ); ?></label></th>
						<td><select id="bse-form-columns" name="<?php echo esc_attr( self::OPTION ); ?>[form_columns]">
							<option value="responsive" <?php selected( $s['form_columns'], 'responsive' ); ?>><?php esc_html_e( 'Responsive two columns', 'bytaria-simple-enquiry' ); ?></option>
							<option value="single" <?php selected( $s['form_columns'], 'single' ); ?>><?php esc_html_e( 'Single column', 'bytaria-simple-enquiry' ); ?></option>
						</select>
						<p class="description"><?php esc_html_e( 'Responsive mode automatically stacks fields in containers below 544 pixels. Long-text fields always span the full width.', 'bytaria-simple-enquiry' ); ?></p></td></tr>
					<tr><th scope="row"><label for="bse-form-gap"><?php esc_html_e( 'Field spacing', 'bytaria-simple-enquiry' ); ?></label></th>
						<td><input type="number" id="bse-form-gap" name="<?php echo esc_attr( self::OPTION ); ?>[form_gap]" value="<?php echo esc_attr( $s['form_gap'] ); ?>" min="8" max="48" step="1" required> px
						<p class="description"><?php esc_html_e( 'Space between fields, from 8 to 48 pixels.', 'bytaria-simple-enquiry' ); ?></p></td></tr>
				</table>
			</section>
			<section class="bytaria-bse-panel">
				<h2><?php esc_html_e( 'Public form appearance', 'bytaria-simple-enquiry' ); ?></h2>
				<p><?php esc_html_e( 'Your public form appearance is separate from the administration theme.', 'bytaria-simple-enquiry' ); ?></p>
				<table class="form-table" role="presentation">
					<tr><th scope="row"><label for="bse-form-style"><?php esc_html_e( 'Appearance mode', 'bytaria-simple-enquiry' ); ?></label></th>
						<td><select id="bse-form-style" name="<?php echo esc_attr( self::OPTION ); ?>[form_style]">
							<option value="auto" <?php selected( $s['form_style'], 'auto' ); ?>><?php esc_html_e( 'Automatic (website or system)', 'bytaria-simple-enquiry' ); ?></option>
							<option value="light" <?php selected( $s['form_style'], 'light' ); ?>><?php esc_html_e( 'Light preset', 'bytaria-simple-enquiry' ); ?></option>
							<option value="dark" <?php selected( $s['form_style'], 'dark' ); ?>><?php esc_html_e( 'Dark preset', 'bytaria-simple-enquiry' ); ?></option>
							<option value="custom" <?php selected( $s['form_style'], 'custom' ); ?>><?php esc_html_e( 'Custom colours', 'bytaria-simple-enquiry' ); ?></option>
							<option value="inherit" <?php selected( $s['form_style'], 'inherit' ); ?>><?php esc_html_e( 'Inherit website styling', 'bytaria-simple-enquiry' ); ?></option>
						</select>
						<p class="description"><?php esc_html_e( 'Automatic follows supported website theme switches, otherwise the visitor’s system preference. Inherit leaves visual styling to the website and retains the form layout.', 'bytaria-simple-enquiry' ); ?></p></td></tr>
				</table>
				<h3><?php esc_html_e( 'Custom palette', 'bytaria-simple-enquiry' ); ?></h3>
				<p><?php esc_html_e( 'These values apply in Custom colours mode only. They are saved even when another mode is selected. Check text contrast against the selected backgrounds.', 'bytaria-simple-enquiry' ); ?></p>
				<table class="form-table" role="presentation">
				<?php
				$colour_labels = array(
					'text_color'             => __( 'Form text colour', 'bytaria-simple-enquiry' ),
					'background_color'       => __( 'Form background colour', 'bytaria-simple-enquiry' ),
					'field_background_color' => __( 'Field background colour', 'bytaria-simple-enquiry' ),
					'field_text_color'       => __( 'Field text colour', 'bytaria-simple-enquiry' ),
					'field_border_color'     => __( 'Field border colour', 'bytaria-simple-enquiry' ),
					'button_color'           => __( 'Button background colour', 'bytaria-simple-enquiry' ),
					'button_text_color'      => __( 'Button text colour', 'bytaria-simple-enquiry' ),
					'focus_color'            => __( 'Focus outline colour', 'bytaria-simple-enquiry' ),
				);
				foreach ( $colour_labels as $key => $label ) :
					$colour_id = 'bse-colour-' . $key;
					?>
					<tr><th scope="row"><label for="<?php echo esc_attr( $colour_id ); ?>"><?php echo esc_html( $label ); ?></label></th>
						<td><input type="color" value="<?php echo esc_attr( $s[ $key ] ? $s[ $key ] : '#ffffff' ); ?>" aria-label="<?php echo esc_attr( $label ); ?>" data-bytaria-bse-target="<?php echo esc_attr( $colour_id ); ?>">
						<input type="text" id="<?php echo esc_attr( $colour_id ); ?>" class="bytaria-bse-hex" maxlength="7" spellcheck="false" pattern="#[0-9a-fA-F]{6}" name="<?php echo esc_attr( self::OPTION ); ?>[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $s[ $key ] ); ?>" placeholder="<?php echo esc_attr( self::colour_defaults()[ $key ] ); ?>">
						<?php if ( 'background_color' === $key ) : ?>
							<span class="description"><?php esc_html_e( 'Leave empty for transparent.', 'bytaria-simple-enquiry' ); ?></span>
						<?php endif; ?></td></tr>
				<?php endforeach; ?>
				</table>
			</section>
			<section class="bytaria-bse-panel"><h2><?php esc_html_e( 'Field labels', 'bytaria-simple-enquiry' ); ?></h2>
			<p><?php esc_html_e( 'Leave blank to use the translated default. Custom labels are shared across languages.', 'bytaria-simple-enquiry' ); ?></p>
			<table class="form-table" role="presentation">
			<?php foreach ( self::label_defaults() as $key => $default ) : ?>
				<tr><th scope="row"><label for="bse-label-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( 'location' === $key ? __( 'Customisable field', 'bytaria-simple-enquiry' ) : $default ); ?></label></th><td><input class="regular-text" id="bse-label-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( self::OPTION ); ?>[labels][<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $s['labels'][ $key ] ?? '' ); ?>" placeholder="<?php echo esc_attr( $default ); ?>">
				<?php if ( 'location' === $key ) : ?>
					<input type="hidden" name="<?php echo esc_attr( self::OPTION ); ?>[location_enabled]" value="0">
					<label class="bytaria-bse-field-toggle"><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[location_enabled]" value="1" <?php checked( ! empty( $s['location_enabled'] ) ); ?>> <?php esc_html_e( 'Show this field', 'bytaria-simple-enquiry' ); ?></label>
					<p class="description"><?php esc_html_e( 'Use any label for this optional text field, or hide it. When shown, it stays between Phone and the message field. The location="no" shortcode attribute can also hide it for individual forms.', 'bytaria-simple-enquiry' ); ?></p>
				<?php endif; ?>
				</td></tr>
			<?php endforeach; ?>
			</table></section>
			<section class="bytaria-bse-panel"><h2><?php esc_html_e( 'Extra fields', 'bytaria-simple-enquiry' ); ?></h2>
			<p><?php esc_html_e( 'Up to five optional text or long-text fields. Leave the label empty to disable a field.', 'bytaria-simple-enquiry' ); ?></p>
			<div class="bytaria-bse-table-scroll" tabindex="0" role="region" aria-label="<?php echo esc_attr__( 'Extra fields table', 'bytaria-simple-enquiry' ); ?>"><table class="widefat striped"><thead><tr><th><?php esc_html_e( 'Field', 'bytaria-simple-enquiry' ); ?></th><th><?php esc_html_e( 'Label', 'bytaria-simple-enquiry' ); ?></th><th><?php esc_html_e( 'Type', 'bytaria-simple-enquiry' ); ?></th><th><?php esc_html_e( 'Required', 'bytaria-simple-enquiry' ); ?></th></tr></thead><tbody>
			<?php
			foreach ( range( 1, 5 ) as $n ) :
				$extra = $s['extras'][ $n ] ?? array();
				?>
			<tr><td><?php echo esc_html( $n ); ?></td><td><input type="text" maxlength="80" aria-label="<?php /* translators: %d: extra field number. */ echo esc_attr( sprintf( __( 'Label for extra field %d', 'bytaria-simple-enquiry' ), $n ) ); ?>" name="<?php echo esc_attr( self::OPTION ); ?>[extras][<?php echo esc_attr( $n ); ?>][label]" value="<?php echo esc_attr( $extra['label'] ?? '' ); ?>"></td><td><select aria-label="<?php /* translators: %d: extra field number. */ echo esc_attr( sprintf( __( 'Type for extra field %d', 'bytaria-simple-enquiry' ), $n ) ); ?>" name="<?php echo esc_attr( self::OPTION ); ?>[extras][<?php echo esc_attr( $n ); ?>][type]"><option value="text" <?php selected( $extra['type'] ?? 'text', 'text' ); ?>><?php esc_html_e( 'Text', 'bytaria-simple-enquiry' ); ?></option><option value="textarea" <?php selected( $extra['type'] ?? '', 'textarea' ); ?>><?php esc_html_e( 'Long text', 'bytaria-simple-enquiry' ); ?></option></select></td><td><input type="checkbox" aria-label="<?php /* translators: %d: extra field number. */ echo esc_attr( sprintf( __( 'Required extra field %d', 'bytaria-simple-enquiry' ), $n ) ); ?>" name="<?php echo esc_attr( self::OPTION ); ?>[extras][<?php echo esc_attr( $n ); ?>][required]" value="1" <?php checked( ! empty( $extra['required'] ) ); ?>></td></tr>
			<?php endforeach; ?></tbody></table></div></section>
			<?php submit_button(); ?>
			<section class="bytaria-bse-panel">
				<p><strong><?php esc_html_e( 'Changes not appearing on your website?', 'bytaria-simple-enquiry' ); ?></strong></p>
				<p><?php esc_html_e( 'If changes to the form language, labels, colours or fields are not visible, clear your website cache and refresh the page.', 'bytaria-simple-enquiry' ); ?></p>
				<p><?php esc_html_e( 'You may need to clear both your WordPress caching plugin cache and your hosting provider cache.', 'bytaria-simple-enquiry' ); ?></p>
			</section>
		</form>
		<p><?php esc_html_e( 'Messages are emailed, not stored in the WordPress database. Configure reliable outgoing mail (SMTP or transactional email) and test delivery before going live.', 'bytaria-simple-enquiry' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Return a fresh signed timestamp and nonce for the public form.
	 */
	public static function refresh_token() {
		if ( 'POST' !== ( isset( $_SERVER['REQUEST_METHOD'] ) && is_string( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '' ) ) {
			wp_send_json_error( array( 'message' => 'Invalid method.' ), 405 );
		}
		nocache_headers();
		// Keep the existing three-second minimum-age anti-bot check intact.
		$ts = time() - 4;
		wp_send_json_success(
			array(
				'nonce'     => wp_create_nonce( self::ACTION ),
				'started'   => $ts,
				'signature' => hash_hmac( 'sha256', (string) $ts, wp_salt( 'auth' ) ),
			)
		);
	}

	/**
	 * Resolve a one-time result without returning enquiry contents.
	 */
	public static function result() {
		nocache_headers();
		if ( 'POST' !== ( isset( $_SERVER['REQUEST_METHOD'] ) && is_string( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '' ) ) {
			wp_send_json_error( array( 'message' => 'Invalid method.' ), 405 );
		}
		// This public, read-only endpoint uses a single-use 128-bit bearer token.
		// A WordPress nonce tied to a browser session would break cached anonymous forms.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Token is authenticated below via a one-time transient.
		$token = isset( $_POST['token'] ) && is_string( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';
		if ( ! preg_match( '/^[a-f0-9]{32}$/', $token ) ) {
			wp_send_json_error( array( 'message' => 'Invalid token.' ), 400 );
		}
		$key    = 'bse_flash_' . $token;
		$stored = get_transient( $key );
		if ( ! is_array( $stored ) || ! isset( $stored['status'] ) || ! in_array( $stored['status'], array( 'success', 'error', 'rate_limited' ), true ) ) {
			wp_send_json_error( array( 'message' => 'Expired result.' ), 404 );
		}
		delete_transient( $key );
		wp_send_json_success( array( 'status' => $stored['status'] ) );
	}

	/**
	 * Render the public enquiry form.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string Rendered form markup.
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'title'       => '',
				'privacy_url' => '',
				'location'    => 'yes',
				'lang'        => '',
			),
			$atts,
			'bytaria_enquiry_form'
		);
		wp_enqueue_script( 'bytaria-bse-token-refresh', plugins_url( 'assets/js/token-refresh.js', dirname( __DIR__ ) . '/bytaria-simple-enquiry.php' ), array(), BYTARIA_BSE_VERSION, true );
		wp_enqueue_style( 'bytaria-bse-form', plugins_url( 'assets/css/form.css', dirname( __DIR__ ) . '/bytaria-simple-enquiry.php' ), array(), BYTARIA_BSE_VERSION );
		$settings = self::settings();
		$locale   = self::frontend_locale( $atts );
		$labels   = self::labels( $settings );
		// Translate only default labels; site-owner custom labels are intentionally unchanged.
		foreach ( self::label_defaults() as $label_key => $default_label ) {
			if ( empty( $settings['labels'][ $label_key ] ) ) {
				$english_labels       = array(
					'name'     => 'Name',
					'email'    => 'Email',
					'phone'    => 'Phone',
					'location' => 'Project location',
					'message'  => 'How can we help?',
					'submit'   => 'Send enquiry',
				);
				$labels[ $label_key ] = self::frontend_text( $english_labels[ $label_key ], $locale );
			}
		}
		$id        = 'bse-' . wp_unique_id();
		$ts        = time();
		$signature = hash_hmac( 'sha256', (string) $ts, wp_salt( 'auth' ) );
		$url       = get_permalink();
		if ( ! $url ) {
			$url = home_url( '/' );
		}
		// Result notices are resolved via an uncached endpoint in JavaScript.
		$style = '--bse-layout-width:' . $settings['form_width'] . $settings['form_width_unit'] . ';--bse-layout-gap:' . $settings['form_gap'] . 'px;';
		if ( 'custom' === $settings['form_style'] ) {
			$colour_properties = array(
				'text_color'             => 'text',
				'background_color'       => 'background',
				'field_background_color' => 'field-bg',
				'field_text_color'       => 'field-text',
				'field_border_color'     => 'border',
				'button_color'           => 'button',
				'button_text_color'      => 'button-text',
				'focus_color'            => 'focus',
			);
			foreach ( $colour_properties as $key => $property ) {
				$style .= '--bse-config-' . $property . ':' . ( $settings[ $key ] ? $settings[ $key ] : 'transparent' ) . ';';
			}
		}
		ob_start();
		?>
		<div class="bse-form-wrap" data-bse-style="<?php echo esc_attr( $settings['form_style'] ); ?>" data-bse-alignment="<?php echo esc_attr( $settings['form_alignment'] ); ?>" data-bse-columns="<?php echo esc_attr( $settings['form_columns'] ); ?>" style="<?php echo esc_attr( $style ); ?>" id="<?php echo esc_attr( $id ); ?>" dir="<?php echo in_array( substr( $locale, 0, 2 ), array( 'ar', 'he', 'fa', 'ur' ), true ) ? 'rtl' : 'ltr'; ?>">
			<?php
			if ( $atts['title'] ) :
				?>
				<h2><?php echo esc_html( $atts['title'] ); ?></h2><?php endif; ?>
			<div class="bse-notice bse-result-notice" role="status" hidden
				data-bse-success="<?php echo esc_attr( self::frontend_text( 'Thank you. Your enquiry has been sent.', $locale ) ); ?>"
				data-bse-error="<?php echo esc_attr( self::frontend_text( 'Sorry, your enquiry could not be sent. Please check the fields and try again.', $locale ) ); ?>"
				data-bse-rate="<?php echo esc_attr( self::frontend_text( 'Too many enquiries have been sent. Please try again later.', $locale ) ); ?>"></div>
			<form class="bse-form" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" accept-charset="UTF-8" data-bse-refresh="<?php echo esc_url( admin_url( 'admin-post.php?action=bse_refresh_token' ) ); ?>" data-bse-result="<?php echo esc_url( admin_url( 'admin-post.php?action=bse_result' ) ); ?>" data-bse-error="<?php echo esc_attr( self::frontend_text( 'Unable to prepare the form. Please check your connection and try again.', $locale ) ); ?>">
				<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>">
				<?php wp_nonce_field( self::ACTION, 'bse_nonce' ); ?>
				<input type="hidden" name="bse_started" value="<?php echo esc_attr( $ts ); ?>">
				<input type="hidden" name="bse_signature" value="<?php echo esc_attr( $signature ); ?>">
				<input type="hidden" name="bse_return" value="<?php echo esc_url( $url ); ?>">
				<div class="bse-trap" aria-hidden="true"><label for="<?php echo esc_attr( $id ); ?>-website">Website</label><input type="text" id="<?php echo esc_attr( $id ); ?>-website" name="bse_website" tabindex="-1" autocomplete="off"></div>
				<div class="bse-grid">
					<div class="bse-field"><label for="<?php echo esc_attr( $id ); ?>-name"><?php echo esc_html( $labels['name'] ); ?> <span aria-hidden="true">*</span></label><input id="<?php echo esc_attr( $id ); ?>-name" name="bse_name" type="text" maxlength="120" autocomplete="name" required></div>
					<div class="bse-field"><label for="<?php echo esc_attr( $id ); ?>-email"><?php echo esc_html( $labels['email'] ); ?> <span aria-hidden="true">*</span></label><input id="<?php echo esc_attr( $id ); ?>-email" name="bse_email" type="email" maxlength="190" autocomplete="email" required></div>
					<div class="bse-field"><label for="<?php echo esc_attr( $id ); ?>-phone"><?php echo esc_html( $labels['phone'] ); ?></label><input id="<?php echo esc_attr( $id ); ?>-phone" name="bse_phone" type="tel" maxlength="60" autocomplete="tel"></div>
					<?php
					if ( ! empty( $settings['location_enabled'] ) && 'no' !== $atts['location'] ) :
						?>
						<div class="bse-field"><label for="<?php echo esc_attr( $id ); ?>-location"><?php echo esc_html( $labels['location'] ); ?></label><input id="<?php echo esc_attr( $id ); ?>-location" name="bse_location" type="text" maxlength="190"></div><?php endif; ?>
					<div class="bse-field bse-full"><label for="<?php echo esc_attr( $id ); ?>-message"><?php echo esc_html( $labels['message'] ); ?> <span aria-hidden="true">*</span></label><textarea id="<?php echo esc_attr( $id ); ?>-message" name="bse_message" rows="6" maxlength="5000" required></textarea></div>
					<?php foreach ( $settings['extras'] as $n => $extra ) : ?>
						<div class="bse-field <?php echo 'textarea' === $extra['type'] ? 'bse-full' : ''; ?>"><label for="<?php echo esc_attr( $id . '-extra-' . $n ); ?>"><?php echo esc_html( $extra['label'] ); ?>
						<?php
						if ( $extra['required'] ) :
							?>
							<span aria-hidden="true">*</span><?php endif; ?></label>
						<?php
						if ( 'textarea' === $extra['type'] ) :
							?>
							<textarea id="<?php echo esc_attr( $id . '-extra-' . $n ); ?>" name="bse_extra[<?php echo esc_attr( $n ); ?>]" rows="4" maxlength="2000" <?php echo $extra['required'] ? 'required' : ''; ?>></textarea>
							<?php
						else :
							?>
							<input type="text" id="<?php echo esc_attr( $id . '-extra-' . $n ); ?>" name="bse_extra[<?php echo esc_attr( $n ); ?>]" maxlength="200" <?php echo $extra['required'] ? 'required' : ''; ?>><?php endif; ?></div>
					<?php endforeach; ?>
				</div>
				<?php
				if ( $atts['privacy_url'] ) :
					?>
					<p class="bse-privacy"><?php echo wp_kses_post( sprintf( self::frontend_text( 'Your details will be used to respond to your enquiry. Read our %s.', $locale ), '<a href="' . esc_url( $atts['privacy_url'] ) . '">' . esc_html( self::frontend_text( 'privacy policy', $locale ) ) . '</a>' ) ); ?></p><?php endif; ?>
				<button class="bse-submit" type="submit"><?php echo esc_html( $labels['submit'] ); ?></button>
			</form>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Store a short-lived result and redirect to the validated return URL.
	 *
	 * @param string $status     Submission result status.
	 * @param string $return_url Requested return URL.
	 */
	private static function respond( $status, $return_url ) {
		$token = bin2hex( random_bytes( 16 ) );
		set_transient( 'bse_flash_' . $token, array( 'status' => $status ), 5 * MINUTE_IN_SECONDS );
		$return_url = wp_validate_redirect( $return_url, home_url( '/' ) );
		$return_url = remove_query_arg( array( 'bse_status', 'bse_token' ), $return_url );
		wp_safe_redirect(
			add_query_arg(
				array(
					'bse_status' => $status,
					'bse_token'  => $token,
				),
				$return_url
			)
		);
		exit;
	}

	/**
	 * Validate and process a public enquiry submission.
	 */
	public static function submit() {
		if ( 'POST' !== ( isset( $_SERVER['REQUEST_METHOD'] ) && is_string( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : '' ) ) {
			wp_die( esc_html__( 'Invalid request.', 'bytaria-simple-enquiry' ), '', array( 'response' => 405 ) );
		}
		$return = isset( $_POST['bse_return'] ) && is_string( $_POST['bse_return'] ) ? esc_url_raw( wp_unslash( $_POST['bse_return'] ) ) : home_url( '/' );
		if ( ! isset( $_POST['bse_nonce'] ) || ! is_string( $_POST['bse_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['bse_nonce'] ) ), self::ACTION ) ) {
			self::respond( 'error', $return );
		}
		// A hidden field catches unsophisticated automated submissions.
		if ( ! empty( $_POST['bse_website'] ) ) {
			self::respond( 'success', $return );
		}
		$ts       = isset( $_POST['bse_started'] ) && is_string( $_POST['bse_started'] ) ? absint( sanitize_text_field( wp_unslash( $_POST['bse_started'] ) ) ) : 0;
		$sig      = isset( $_POST['bse_signature'] ) && is_string( $_POST['bse_signature'] ) ? sanitize_text_field( wp_unslash( $_POST['bse_signature'] ) ) : '';
		$expected = hash_hmac( 'sha256', (string) $ts, wp_salt( 'auth' ) );
		if ( ! $ts || ! hash_equals( $expected, $sig ) || $ts > time() + 60 || time() - $ts < 3 || time() - $ts > DAY_IN_SECONDS ) {
			self::respond( 'error', $return );
		}
		// Per-IP throttling stores only a salted hash, never a raw IP address.
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) && is_string( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			$ip = 'unknown';
		}
		$key   = 'bse_limit_' . substr( hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) ), 0, 32 );
		$count = (int) get_transient( $key );
		if ( $count >= 3 ) {
			self::respond( 'rate_limited', $return );
		}

		$name = isset( $_POST['bse_name'] ) && is_string( $_POST['bse_name'] ) ? sanitize_text_field( wp_unslash( $_POST['bse_name'] ) ) : '';
		// Compare the raw address with its sanitized form rather than silently accepting a rewritten address.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The address is sanitized and compared immediately below, before any use.
		$raw_email    = isset( $_POST['bse_email'] ) && is_string( $_POST['bse_email'] ) ? trim( wp_unslash( $_POST['bse_email'] ), ' ' ) : '';
		$email        = sanitize_email( $raw_email );
		$phone        = isset( $_POST['bse_phone'] ) && is_string( $_POST['bse_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['bse_phone'] ) ) : '';
		$s            = self::settings();
		$has_location = ! empty( $s['location_enabled'] ) && isset( $_POST['bse_location'] ) && is_string( $_POST['bse_location'] );
		$location     = $has_location ? sanitize_text_field( wp_unslash( $_POST['bse_location'] ) ) : '';
		$message      = isset( $_POST['bse_message'] ) && is_string( $_POST['bse_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['bse_message'] ) ) : '';
		if ( ! $name || $raw_email !== $email || ! is_email( $email ) || ! $message || self::length_chars( $name ) > 120 || self::length_chars( $email ) > 190 || self::length_chars( $phone ) > 60 || self::length_chars( $location ) > 190 || self::length_chars( $message ) > 5000 ) {
			self::respond( 'error', $return );
		}
		if ( ! is_email( $s['recipient'] ) ) {
			self::respond( 'error', $return );
		}
		$lines = array(
			'Name: ' . $name,
			'Email: ' . $email,
			'Phone: ' . $phone,
		);
		if ( $has_location ) {
			$location_label = ! empty( $s['labels']['location'] ) ? $s['labels']['location'] : 'Project location';
			$lines[]        = $location_label . ': ' . $location;
		}
		$body = implode( "\n", array_merge( $lines, array( '', 'Message:', $message, '', 'Sent from: ' . home_url( '/' ) ) ) );
		// Only configured keys and string values are read; each value is sanitized below.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized per configured field type in the loop.
		$posted_extras = isset( $_POST['bse_extra'] ) && is_array( $_POST['bse_extra'] ) ? wp_unslash( $_POST['bse_extra'] ) : array();
		foreach ( $s['extras'] as $n => $extra ) {
			$raw   = isset( $posted_extras[ $n ] ) && is_string( $posted_extras[ $n ] ) ? $posted_extras[ $n ] : '';
			$value = 'textarea' === $extra['type'] ? sanitize_textarea_field( $raw ) : sanitize_text_field( $raw );
			$max   = 'textarea' === $extra['type'] ? 2000 : 200;
			if ( ( $extra['required'] && '' === trim( $value ) ) || self::length_chars( $value ) > $max ) {
				self::respond( 'error', $return );
			}
			$body .= "\n" . $extra['label'] . ': ' . $value;
		}
		$headers = array( 'Content-Type: text/plain; charset=UTF-8', 'Reply-To: ' . $email );
		$sent    = wp_mail( $s['recipient'], $s['subject'], $body, $headers );
		if ( $sent ) {
			set_transient( $key, $count + 1, 15 * MINUTE_IN_SECONDS );
		}
		self::respond( $sent ? 'success' : 'error', $return );
	}
}
