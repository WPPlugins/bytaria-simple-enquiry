<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Bytaria_BSE_Plugin {
    const OPTION = 'bse_settings';
    const ACTION = 'bse_send_enquiry';

    public static function init() {
        add_shortcode( 'bytaria_enquiry_form', array( __CLASS__, 'shortcode' ) );
        add_action( 'admin_post_bse_refresh_token', array( __CLASS__, 'refresh_token' ) );
        add_action( 'admin_post_nopriv_bse_refresh_token', array( __CLASS__, 'refresh_token' ) );
        add_action( 'admin_post_bse_result', array( __CLASS__, 'result' ) );
        add_action( 'admin_post_nopriv_bse_result', array( __CLASS__, 'result' ) );
        add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'submit' ) );
        add_action( 'admin_post_nopriv_' . self::ACTION, array( __CLASS__, 'submit' ) );
        add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
        add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
    }

    private static function settings() {
        $defaults = array(
            'recipient' => get_option( 'admin_email' ),
            'subject' => __( 'New website enquiry', 'bytaria-simple-enquiry' ),
            'text_color' => '#20272b',
            'background_color' => '',
            'field_background_color' => '#ffffff',
            'button_color' => '#20272b',
            'labels' => array(),
            'extras' => array(),
            'frontend_language' => 'site',
        );
        return wp_parse_args( (array) get_option( self::OPTION, array() ), $defaults );
    }


    private static function label_defaults() {
        return array(
            'name' => __( 'Name', 'bytaria-simple-enquiry' ),
            'email' => __( 'Email', 'bytaria-simple-enquiry' ),
            'phone' => __( 'Phone', 'bytaria-simple-enquiry' ),
            'location' => __( 'Project location', 'bytaria-simple-enquiry' ),
            'message' => __( 'How can we help?', 'bytaria-simple-enquiry' ),
            'submit' => __( 'Send enquiry', 'bytaria-simple-enquiry' ),
        );
    }

    private static function labels( $settings ) {
        $labels = self::label_defaults();
        foreach ( $labels as $key => $default ) {
            if ( ! empty( $settings['labels'][ $key ] ) ) { $labels[ $key ] = $settings['labels'][ $key ]; }
        }
        return $labels;
    }

    private static function supported_languages() {
        return array(
            'en_US' => 'English', 'ro_RO' => 'Română', 'et' => 'Eesti', 'de_DE' => 'Deutsch',
            'fr_FR' => 'Français', 'es_ES' => 'Español', 'it_IT' => 'Italiano',
            'pt_PT' => 'Português', 'nl_NL' => 'Nederlands', 'pl_PL' => 'Polski',
            'uk' => 'Українська', 'ru_RU' => 'Русский', 'tr_TR' => 'Türkçe',
            'ar' => 'العربية', 'zh_CN' => '简体中文', 'zh_TW' => '繁體中文',
            'ja' => '日本語', 'ko_KR' => '한국어', 'hi_IN' => 'हिन्दी',
            'id_ID' => 'Bahasa Indonesia', 'vi' => 'Tiếng Việt', 'th' => 'ไทย',
            'sv_SE' => 'Svenska', 'nb_NO' => 'Norsk bokmål', 'da_DK' => 'Dansk',
            'fi' => 'Suomi', 'cs_CZ' => 'Čeština', 'sk_SK' => 'Slovenčina',
            'hu_HU' => 'Magyar', 'el' => 'Ελληνικά', 'bg_BG' => 'Български',
            'hr' => 'Hrvatski', 'lt_LT' => 'Lietuvių', 'lv' => 'Latviešu',
            'he_IL' => 'עברית',
        );
    }

    private static function frontend_locale( $atts ) {
        $supported = self::supported_languages();
        $settings = self::settings();
        $shortcode_lang = isset( $atts['lang'] ) ? sanitize_text_field( $atts['lang'] ) : '';
        if ( isset( $supported[ $shortcode_lang ] ) ) { return $shortcode_lang; }
        $override = isset( $settings['frontend_language'] ) ? $settings['frontend_language'] : 'site';
        if ( isset( $supported[ $override ] ) ) { return $override; }
        $site_locale = get_locale();
        if ( isset( $supported[ $site_locale ] ) ) { return $site_locale; }
        $base = strtolower( substr( $site_locale, 0, 2 ) );
        foreach ( array_keys( $supported ) as $candidate ) {
            if ( strtolower( substr( $candidate, 0, 2 ) ) === $base ) { return $candidate; }
        }
        return 'en_US';
    }

    private static function frontend_text( $english, $locale ) {
        // Frontend translations are intentionally independent of the WordPress site locale.
        // JSON maps avoid relying on the server's gettext/MO importer, which can fail silently.
        if ( 'en_US' === $locale || 'en' === $locale ) { return $english; }
        static $translations = array();
        if ( ! array_key_exists( $locale, $translations ) ) {
            $translations[ $locale ] = array();
            if ( isset( self::supported_languages()[ $locale ] ) ) {
                $file = BYTARIA_BSE_PATH . 'languages/frontend-' . $locale . '.json';
                if ( is_readable( $file ) ) {
                    $data = json_decode( file_get_contents( $file ), true );
                    if ( is_array( $data ) ) { $translations[ $locale ] = $data; }
                }
            }
        }
        return isset( $translations[ $locale ][ $english ] ) && is_string( $translations[ $locale ][ $english ] ) && '' !== $translations[ $locale ][ $english ]
            ? $translations[ $locale ][ $english ] : $english;
    }

    private static function length_chars( $value ) {
        return function_exists( 'mb_strlen' ) ? mb_strlen( $value, 'UTF-8' ) : preg_match_all( '/./us', $value );
    }

    private static function truncate_chars( $value, $limit ) {
        if ( self::length_chars( $value ) <= $limit ) { return $value; }
        if ( function_exists( 'mb_substr' ) ) { return mb_substr( $value, 0, $limit, 'UTF-8' ); }
        preg_match_all( '/./us', $value, $matches );
        return implode( '', array_slice( $matches[0], 0, $limit ) );
    }

    public static function menu() {
        add_options_page( __( 'Simple Enquiry', 'bytaria-simple-enquiry' ), __( 'Simple Enquiry', 'bytaria-simple-enquiry' ), 'manage_options', 'bytaria-simple-enquiry', array( __CLASS__, 'settings_page' ) );
    }

    public static function register_settings() {
        register_setting( 'bse_group', self::OPTION, array( 'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ), 'default' => array() ) );
    }

    public static function sanitize_settings( $input ) {
        if ( ! is_array( $input ) ) { return self::settings(); }
        $current = self::settings();
        $email = sanitize_email( isset( $input['recipient'] ) && is_string( $input['recipient'] ) ? $input['recipient'] : '' );
        if ( ! is_email( $email ) ) {
            add_settings_error( self::OPTION, 'bad_email', __( 'Enter a valid recipient email address.', 'bytaria-simple-enquiry' ) );
            $email = $current['recipient'];
        }
        $subject = sanitize_text_field( isset( $input['subject'] ) && is_string( $input['subject'] ) ? $input['subject'] : '' );
        $labels = array();
        foreach ( self::label_defaults() as $key => $default ) {
            if ( isset( $input['labels'] ) && is_array( $input['labels'] ) && isset( $input['labels'][ $key ] ) && is_string( $input['labels'][ $key ] ) ) {
                $labels[ $key ] = sanitize_text_field( $input['labels'][ $key ] );
            }
        }
        $extras = array();
        foreach ( range( 1, 5 ) as $n ) {
            $row = isset( $input['extras'] ) && is_array( $input['extras'] ) && isset( $input['extras'][ $n ] ) && is_array( $input['extras'][ $n ] ) ? $input['extras'][ $n ] : array();
            $label = isset( $row['label'] ) && is_string( $row['label'] ) ? sanitize_text_field( $row['label'] ) : '';
            if ( '' === $label ) { continue; }
            $type = isset( $row['type'] ) && is_string( $row['type'] ) && in_array( $row['type'], array( 'text', 'textarea' ), true ) ? $row['type'] : 'text';
            $extras[ $n ] = array( 'label' => self::truncate_chars( $label, 80 ), 'type' => $type, 'required' => ! empty( $row['required'] ) );
        }
        return array(
            'recipient' => $email,
            'subject' => $subject !== '' ? $subject : __( 'New website enquiry', 'bytaria-simple-enquiry' ),
            'text_color' => sanitize_hex_color( isset( $input['text_color'] ) && is_string( $input['text_color'] ) ? $input['text_color'] : '' ) ?: '#20272b',
            'background_color' => sanitize_hex_color( isset( $input['background_color'] ) && is_string( $input['background_color'] ) ? $input['background_color'] : '' ) ?: '',
            'field_background_color' => sanitize_hex_color( isset( $input['field_background_color'] ) && is_string( $input['field_background_color'] ) ? $input['field_background_color'] : '' ) ?: '#ffffff',
            'button_color' => sanitize_hex_color( isset( $input['button_color'] ) && is_string( $input['button_color'] ) ? $input['button_color'] : '' ) ?: '#20272b',
            'labels' => $labels,
            'extras' => $extras,
            'frontend_language' => isset( $input['frontend_language'] ) && is_string( $input['frontend_language'] ) && isset( self::supported_languages()[ $input['frontend_language'] ] ) ? $input['frontend_language'] : 'site',
        );
    }

    public static function admin_assets( $hook ) {
        if ( 'settings_page_bytaria-simple-enquiry' !== $hook ) { return; }
        wp_enqueue_script( 'bytaria-bse-admin', plugins_url( 'assets/js/admin.js', BYTARIA_BSE_PATH . 'bytaria-simple-enquiry.php' ), array(), BYTARIA_BSE_VERSION, true );
        wp_add_inline_script( 'bytaria-bse-admin', 'window.bytariaBseAdmin = ' . wp_json_encode( array( 'copied' => __( 'Copied', 'bytaria-simple-enquiry' ) ) ) . ';', 'before' );
    }

    public static function settings_page() {
        if ( ! current_user_can( 'manage_options' ) ) { return; }
        $s = self::settings();
        ?>
        <div class="wrap"><h1><?php esc_html_e( 'Bytaria Simple Enquiry', 'bytaria-simple-enquiry' ); ?></h1>
        <div class="notice notice-info inline" style="padding:12px 16px;max-width:800px"><h2 style="margin-top:0"><?php esc_html_e( 'Shortcode', 'bytaria-simple-enquiry' ); ?></h2><p><?php esc_html_e( 'Paste this into a Gutenberg Shortcode block or a shortcode widget in your page builder.', 'bytaria-simple-enquiry' ); ?></p><input id="bse-shortcode" type="text" class="regular-text" value="[bytaria_enquiry_form]" readonly aria-label="<?php echo esc_attr__( 'Simple Enquiry shortcode', 'bytaria-simple-enquiry' ); ?>"> <button type="button" class="button" id="bse-copy-shortcode"><?php esc_html_e( 'Copy shortcode', 'bytaria-simple-enquiry' ); ?></button><span id="bse-copy-feedback" role="status" style="margin-left:8px"></span></div>

        <form method="post" action="options.php">
            <?php settings_fields( 'bse_group' ); ?>
            <table class="form-table" role="presentation">
                <tr><th scope="row"><label for="bse-frontend-language"><?php esc_html_e( 'Frontend language', 'bytaria-simple-enquiry' ); ?></label></th>
                <td><select id="bse-frontend-language" name="<?php echo esc_attr( self::OPTION ); ?>[frontend_language]">
                    <option value="site" <?php selected( $s['frontend_language'], 'site' ); ?>><?php esc_html_e( 'Use WordPress site language (default)', 'bytaria-simple-enquiry' ); ?></option>
                    <?php foreach ( self::supported_languages() as $locale_code => $language_name ) : ?>
                        <option value="<?php echo esc_attr( $locale_code ); ?>" <?php selected( $s['frontend_language'], $locale_code ); ?>><?php echo esc_html( $language_name . ' (' . $locale_code . ')' ); ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="description"><?php esc_html_e( 'Overrides the public form only. Languages without an installed translation fall back to English. A shortcode lang attribute takes precedence.', 'bytaria-simple-enquiry' ); ?></p>
                <p><a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open website to preview the form', 'bytaria-simple-enquiry' ); ?></a></p>
                </td></tr>
                <tr><th scope="row"><label for="bse-recipient"><?php esc_html_e( 'Recipient email', 'bytaria-simple-enquiry' ); ?></label></th>
                <td><input class="regular-text" type="email" id="bse-recipient" name="<?php echo esc_attr( self::OPTION ); ?>[recipient]" value="<?php echo esc_attr( $s['recipient'] ); ?>" required></td></tr>
                <tr><th scope="row"><label for="bse-subject"><?php esc_html_e( 'Email subject', 'bytaria-simple-enquiry' ); ?></label></th>
                <td><input class="regular-text" type="text" id="bse-subject" name="<?php echo esc_attr( self::OPTION ); ?>[subject]" value="<?php echo esc_attr( $s['subject'] ); ?>" maxlength="120"></td></tr>
                <tr><th scope="row"><?php esc_html_e( 'Form text colour', 'bytaria-simple-enquiry' ); ?></th><td><input type="color" value="<?php echo esc_attr( $s['text_color'] ); ?>" data-bytaria-bse-target="bse-text-value"> <input id="bse-text-value" type="text" class="regular-text" style="width:140px;max-width:100%" maxlength="7" inputmode="text" spellcheck="false" pattern="#[0-9a-fA-F]{6}" name="<?php echo esc_attr( self::OPTION ); ?>[text_color]" value="<?php echo esc_attr( $s['text_color'] ); ?>" placeholder="#20272b"></td></tr>
                <tr><th scope="row"><?php esc_html_e( 'Form background colour', 'bytaria-simple-enquiry' ); ?></th><td><input type="color" id="bse-bg-picker" value="<?php echo esc_attr( $s['background_color'] ?: '#ffffff' ); ?>" data-bytaria-bse-target="bse-bg-value"> <input id="bse-bg-value" type="text" maxlength="7" pattern="#[0-9a-fA-F]{6}" name="<?php echo esc_attr( self::OPTION ); ?>[background_color]" value="<?php echo esc_attr( $s['background_color'] ); ?>" placeholder="<?php echo esc_attr__( 'Transparent (leave empty)', 'bytaria-simple-enquiry' ); ?>"> <span class="description"><?php esc_html_e( 'Leave empty for transparent.', 'bytaria-simple-enquiry' ); ?></span></td></tr>
                <tr><th scope="row"><?php esc_html_e( 'Field background colour', 'bytaria-simple-enquiry' ); ?></th><td><input type="color" value="<?php echo esc_attr( $s['field_background_color'] ); ?>" data-bytaria-bse-target="bse-field-bg-value"> <input id="bse-field-bg-value" type="text" maxlength="7" pattern="#[0-9a-fA-F]{6}" name="<?php echo esc_attr( self::OPTION ); ?>[field_background_color]" value="<?php echo esc_attr( $s['field_background_color'] ); ?>"></td></tr>
                <tr><th scope="row"><?php esc_html_e( 'Button background colour', 'bytaria-simple-enquiry' ); ?></th><td><input type="text" class="regular-text" style="width:140px;max-width:100%" maxlength="7" inputmode="text" spellcheck="false" pattern="#[0-9a-fA-F]{6}" name="<?php echo esc_attr( self::OPTION ); ?>[button_color]" value="<?php echo esc_attr( $s['button_color'] ); ?>" placeholder="#20272b"></td></tr>
            </table>
            <h2><?php esc_html_e( 'Field labels', 'bytaria-simple-enquiry' ); ?></h2>
            <p><?php esc_html_e( 'Leave blank to use the translated default. Custom labels are shared across languages.', 'bytaria-simple-enquiry' ); ?></p>
            <table class="form-table" role="presentation">
            <?php foreach ( self::label_defaults() as $key => $default ) : ?>
                <tr><th scope="row"><label for="bse-label-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $default ); ?></label></th><td><input class="regular-text" id="bse-label-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( self::OPTION ); ?>[labels][<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $s['labels'][ $key ] ?? '' ); ?>" placeholder="<?php echo esc_attr( $default ); ?>"></td></tr>
            <?php endforeach; ?>
            </table>
            <h2><?php esc_html_e( 'Extra fields', 'bytaria-simple-enquiry' ); ?></h2>
            <p><?php esc_html_e( 'Up to five optional text or long-text fields. Leave the label empty to disable a field.', 'bytaria-simple-enquiry' ); ?></p>
            <table class="widefat striped" style="max-width:850px"><thead><tr><th><?php esc_html_e( 'Field', 'bytaria-simple-enquiry' ); ?></th><th><?php esc_html_e( 'Label', 'bytaria-simple-enquiry' ); ?></th><th><?php esc_html_e( 'Type', 'bytaria-simple-enquiry' ); ?></th><th><?php esc_html_e( 'Required', 'bytaria-simple-enquiry' ); ?></th></tr></thead><tbody>
            <?php foreach ( range( 1, 5 ) as $n ) : $extra = $s['extras'][ $n ] ?? array(); ?>
            <tr><td><?php echo esc_html( $n ); ?></td><td><input type="text" maxlength="80" name="<?php echo esc_attr( self::OPTION ); ?>[extras][<?php echo esc_attr( $n ); ?>][label]" value="<?php echo esc_attr( $extra['label'] ?? '' ); ?>"></td><td><select name="<?php echo esc_attr( self::OPTION ); ?>[extras][<?php echo esc_attr( $n ); ?>][type]"><option value="text" <?php selected( $extra['type'] ?? 'text', 'text' ); ?>><?php esc_html_e( 'Text', 'bytaria-simple-enquiry' ); ?></option><option value="textarea" <?php selected( $extra['type'] ?? '', 'textarea' ); ?>><?php esc_html_e( 'Long text', 'bytaria-simple-enquiry' ); ?></option></select></td><td><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[extras][<?php echo esc_attr( $n ); ?>][required]" value="1" <?php checked( ! empty( $extra['required'] ) ); ?>></td></tr>
            <?php endforeach; ?></tbody></table>
            <?php submit_button(); ?>
            <div class="notice notice-info inline" style="max-width:850px;margin:12px 0 0;padding:10px 14px;">
                <p><strong><?php esc_html_e( 'Changes not appearing on your website?', 'bytaria-simple-enquiry' ); ?></strong></p>
                <p><?php esc_html_e( 'If changes to the form language, labels, colours or fields are not visible, clear your website cache and refresh the page.', 'bytaria-simple-enquiry' ); ?></p>
                <p><?php esc_html_e( 'You may need to clear both your WordPress caching plugin cache and your hosting provider cache.', 'bytaria-simple-enquiry' ); ?></p>
            </div>
        </form>
        <p><?php esc_html_e( 'Messages are emailed, not stored in the WordPress database. Configure reliable outgoing mail (SMTP or transactional email) and test delivery before going live.', 'bytaria-simple-enquiry' ); ?></p>
        </div>
        <?php
    }

    /** Public, uncached endpoint: returns a short-lived token for an already rendered form. */
    public static function refresh_token() {
        if ( 'POST' !== ( isset( $_SERVER['REQUEST_METHOD'] ) && is_string( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '' ) ) {
            wp_send_json_error( array( 'message' => 'Invalid method.' ), 405 );
        }
        nocache_headers();
        // Keep the existing three-second minimum-age anti-bot check intact.
        $ts = time() - 4;
        wp_send_json_success( array(
            'nonce' => wp_create_nonce( self::ACTION ),
            'started' => $ts,
            'signature' => hash_hmac( 'sha256', (string) $ts, wp_salt( 'auth' ) ),
        ) );
    }

    /** Resolve a one-time result outside the page cache. No enquiry contents are returned. */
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
        $key = 'bse_flash_' . $token;
        $stored = get_transient( $key );
        if ( ! is_array( $stored ) || ! isset( $stored['status'] ) || ! in_array( $stored['status'], array( 'success', 'error', 'rate_limited' ), true ) ) {
            wp_send_json_error( array( 'message' => 'Expired result.' ), 404 );
        }
        delete_transient( $key );
        wp_send_json_success( array( 'status' => $stored['status'] ) );
    }

    public static function shortcode( $atts ) {
        $atts = shortcode_atts( array( 'title' => '', 'privacy_url' => '', 'location' => 'yes', 'lang' => '' ), $atts, 'bytaria_enquiry_form' );
        wp_enqueue_script( 'bytaria-bse-token-refresh', plugins_url( 'assets/js/token-refresh.js', dirname( __DIR__ ) . '/bytaria-simple-enquiry.php' ), array(), BYTARIA_BSE_VERSION, true );
        wp_enqueue_style( 'bytaria-bse-form', plugins_url( 'assets/css/form.css', dirname( __DIR__ ) . '/bytaria-simple-enquiry.php' ), array(), BYTARIA_BSE_VERSION );
        $settings = self::settings();
        $locale = self::frontend_locale( $atts );
        $labels = self::labels( $settings );
        // Translate only default labels; site-owner custom labels are intentionally unchanged.
        foreach ( self::label_defaults() as $label_key => $default_label ) {
            if ( empty( $settings['labels'][ $label_key ] ) ) {
                $english_labels = array( 'name' => 'Name', 'email' => 'Email', 'phone' => 'Phone', 'location' => 'Project location', 'message' => 'How can we help?', 'submit' => 'Send enquiry' );
                $labels[ $label_key ] = self::frontend_text( $english_labels[ $label_key ], $locale );
            }
        }
        $id = 'bse-' . wp_unique_id();
        $ts = time();
        $signature = hash_hmac( 'sha256', (string) $ts, wp_salt( 'auth' ) );
        $url = get_permalink() ?: home_url( '/' );
        // Result notices are resolved via an uncached endpoint in JavaScript.
        $colors = '--bse-text:' . $settings['text_color'] . ';--bse-button:' . $settings['button_color'] . ';--bse-field-bg:' . $settings['field_background_color'] . ';';
        if ( $settings['background_color'] ) { $colors .= '--bse-background:' . $settings['background_color'] . ';'; }
        ob_start();
        ?>
        <div class="bse-form-wrap" style="<?php echo esc_attr( $colors ); ?>" id="<?php echo esc_attr( $id ); ?>" dir="<?php echo in_array( substr( $locale, 0, 2 ), array( 'ar', 'he', 'fa', 'ur' ), true ) ? 'rtl' : 'ltr'; ?>">
            <?php if ( $atts['title'] ) : ?><h2><?php echo esc_html( $atts['title'] ); ?></h2><?php endif; ?>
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
                    <?php if ( $atts['location'] !== 'no' ) : ?><div class="bse-field"><label for="<?php echo esc_attr( $id ); ?>-location"><?php echo esc_html( $labels['location'] ); ?></label><input id="<?php echo esc_attr( $id ); ?>-location" name="bse_location" type="text" maxlength="190"></div><?php endif; ?>
                    <div class="bse-field bse-full"><label for="<?php echo esc_attr( $id ); ?>-message"><?php echo esc_html( $labels['message'] ); ?> <span aria-hidden="true">*</span></label><textarea id="<?php echo esc_attr( $id ); ?>-message" name="bse_message" rows="6" maxlength="5000" required></textarea></div>
                    <?php foreach ( $settings['extras'] as $n => $extra ) : ?>
                        <div class="bse-field <?php echo 'textarea' === $extra['type'] ? 'bse-full' : ''; ?>"><label for="<?php echo esc_attr( $id . '-extra-' . $n ); ?>"><?php echo esc_html( $extra['label'] ); ?><?php if ( $extra['required'] ) : ?> <span aria-hidden="true">*</span><?php endif; ?></label>
                        <?php if ( 'textarea' === $extra['type'] ) : ?><textarea id="<?php echo esc_attr( $id . '-extra-' . $n ); ?>" name="bse_extra[<?php echo esc_attr( $n ); ?>]" rows="4" maxlength="2000" <?php echo $extra['required'] ? 'required' : ''; ?>></textarea>
                        <?php else : ?><input type="text" id="<?php echo esc_attr( $id . '-extra-' . $n ); ?>" name="bse_extra[<?php echo esc_attr( $n ); ?>]" maxlength="200" <?php echo $extra['required'] ? 'required' : ''; ?>><?php endif; ?></div>
                    <?php endforeach; ?>
                </div>
                <?php if ( $atts['privacy_url'] ) : ?><p class="bse-privacy"><?php echo wp_kses_post( sprintf( self::frontend_text( 'Your details will be used to respond to your enquiry. Read our %s.', $locale ), '<a href="' . esc_url( $atts['privacy_url'] ) . '">' . esc_html( self::frontend_text( 'privacy policy', $locale ) ) . '</a>' ) ); ?></p><?php endif; ?>
                <button class="bse-submit" type="submit"><?php echo esc_html( $labels['submit'] ); ?></button>
            </form>
        </div>
        <?php
        return ob_get_clean();
    }

    private static function respond( $status, $return ) {
        $token = bin2hex( random_bytes( 16 ) );
        set_transient( 'bse_flash_' . $token, array( 'status' => $status ), 5 * MINUTE_IN_SECONDS );
        $return = wp_validate_redirect( $return, home_url( '/' ) );
        $return = remove_query_arg( array( 'bse_status', 'bse_token' ), $return );
        wp_safe_redirect( add_query_arg( array( 'bse_status' => $status, 'bse_token' => $token ), $return ) );
        exit;
    }

    public static function submit() {
        if ( 'POST' !== ( isset( $_SERVER['REQUEST_METHOD'] ) && is_string( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : '' ) ) {
            wp_die( esc_html__( 'Invalid request.', 'bytaria-simple-enquiry' ), '', array( 'response' => 405 ) );
        }
        $return = isset( $_POST['bse_return'] ) && is_string( $_POST['bse_return'] ) ? esc_url_raw( wp_unslash( $_POST['bse_return'] ) ) : home_url( '/' );
        if ( ! isset( $_POST['bse_nonce'] ) || ! is_string( $_POST['bse_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['bse_nonce'] ) ), self::ACTION ) ) {
            self::respond( 'error', $return );
        }
        // A hidden field catches unsophisticated automated submissions.
        if ( ! empty( $_POST['bse_website'] ) ) { self::respond( 'success', $return ); }
        $ts = isset( $_POST['bse_started'] ) ? absint( $_POST['bse_started'] ) : 0;
        $sig = isset( $_POST['bse_signature'] ) && is_string( $_POST['bse_signature'] ) ? sanitize_text_field( wp_unslash( $_POST['bse_signature'] ) ) : '';
        $expected = hash_hmac( 'sha256', (string) $ts, wp_salt( 'auth' ) );
        if ( ! $ts || ! hash_equals( $expected, $sig ) || $ts > time() + 60 || time() - $ts < 3 || time() - $ts > DAY_IN_SECONDS ) {
            self::respond( 'error', $return );
        }
        // Per-IP throttling stores only a salted hash, never a raw IP address.
        $ip = isset( $_SERVER['REMOTE_ADDR'] ) && is_string( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
        if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) { $ip = 'unknown'; }
        $key = 'bse_limit_' . substr( hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) ), 0, 32 );
        $count = (int) get_transient( $key );
        if ( $count >= 3 ) { self::respond( 'rate_limited', $return ); }

        $name = isset( $_POST['bse_name'] ) && is_string( $_POST['bse_name'] ) ? sanitize_text_field( wp_unslash( $_POST['bse_name'] ) ) : '';
        $email = isset( $_POST['bse_email'] ) && is_string( $_POST['bse_email'] ) ? sanitize_email( wp_unslash( $_POST['bse_email'] ) ) : '';
        $phone = isset( $_POST['bse_phone'] ) && is_string( $_POST['bse_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['bse_phone'] ) ) : '';
        $location = isset( $_POST['bse_location'] ) && is_string( $_POST['bse_location'] ) ? sanitize_text_field( wp_unslash( $_POST['bse_location'] ) ) : '';
        $message = isset( $_POST['bse_message'] ) && is_string( $_POST['bse_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['bse_message'] ) ) : '';
        if ( ! $name || ! is_email( $email ) || ! $message || self::length_chars( $name ) > 120 || self::length_chars( $email ) > 190 || self::length_chars( $phone ) > 60 || self::length_chars( $location ) > 190 || self::length_chars( $message ) > 5000 ) {
            self::respond( 'error', $return );
        }
        $s = self::settings();
        if ( ! is_email( $s['recipient'] ) ) { self::respond( 'error', $return ); }
        $body = implode( "\n", array(
            'Name: ' . $name,
            'Email: ' . $email,
            'Phone: ' . $phone,
            'Project location: ' . $location,
            '', 'Message:', $message,
            '', 'Sent from: ' . home_url( '/' ),
        ) );
        // Only configured keys and string values are read; each value is sanitized below.
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized per configured field type in the loop.
        $posted_extras = isset( $_POST['bse_extra'] ) && is_array( $_POST['bse_extra'] ) ? wp_unslash( $_POST['bse_extra'] ) : array();
        foreach ( $s['extras'] as $n => $extra ) {
            $raw = isset( $posted_extras[ $n ] ) && is_string( $posted_extras[ $n ] ) ? $posted_extras[ $n ] : '';
            $value = 'textarea' === $extra['type'] ? sanitize_textarea_field( $raw ) : sanitize_text_field( $raw );
            $max = 'textarea' === $extra['type'] ? 2000 : 200;
            if ( ( $extra['required'] && '' === trim( $value ) ) || self::length_chars( $value ) > $max ) { self::respond( 'error', $return ); }
            $body .= "\n" . $extra['label'] . ': ' . $value;
        }
        $headers = array( 'Content-Type: text/plain; charset=UTF-8', 'Reply-To: ' . $email );
        $sent = wp_mail( $s['recipient'], $s['subject'], $body, $headers );
        if ( $sent ) { set_transient( $key, $count + 1, 15 * MINUTE_IN_SECONDS ); }
        self::respond( $sent ? 'success' : 'error', $return );
    }
}
