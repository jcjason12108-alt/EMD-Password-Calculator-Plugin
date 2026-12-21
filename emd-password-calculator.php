<?php
/**
 * Plugin Name: EMD Password & Web Deflection Calculators
 * Plugin URI: https://github.com/jcjason12108-alt/EMD-Password-Calculator-Plugin/
 * Description: EMD password and FDL, EVO, and Tier 4 web deflection and shim calculators.
 * Version: 2.3.0
 * Requires at least: 6.0
 * Tested up to: 7.1
 * Requires PHP: 7.4
 * Author: Jason Cox
 * Author URI: https://iamll706.org
 * License: GPLv2 or later
 * Text Domain: emd-password-calculator
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'EMD_PWC_VERSION', '2.3.0' );
define( 'EMD_PWC_EMD_VERSION', '2.2.10' );
define( 'EMD_PWC_URL', plugin_dir_url( __FILE__ ) );
define( 'EMD_PWC_PATH', plugin_dir_path( __FILE__ ) );

require_once __DIR__ . '/includes/web-deflection-calculator.php';

/** Let the standalone Web Deflection plugin serve its shortcode until it is deactivated. */
function emd_pwc_boot_web_deflection() {
    if ( class_exists( 'LL706_Web_Deflection_Calculator', false ) ) {
        return;
    }

    if ( ! isset( $GLOBALS['emd_pwc_web_deflection_calculator'] ) ) {
        $GLOBALS['emd_pwc_web_deflection_calculator'] = new EMD_PWC_Web_Deflection_Calculator();
    }
}
add_action( 'plugins_loaded', 'emd_pwc_boot_web_deflection', 20 );

require_once __DIR__ . '/plugin-update-checker/plugin-update-checker.php';

$emd_pwc_update_checker = \YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
    'https://github.com/jcjason12108-alt/EMD-Password-Calculator-Plugin/',
    __FILE__,
    'emd-password-calculator'
);
$emd_pwc_update_checker->setBranch( 'main' );

add_filter(
    $emd_pwc_update_checker->getUniqueName( 'vcs_update_detection_strategies' ),
    static function ( array $strategies ): array {
        return isset( $strategies['branch'] ) ? array( 'branch' => $strategies['branch'] ) : $strategies;
    }
);

$emd_pwc_github_token = '';

if ( defined( 'EMD_PWC_GITHUB_TOKEN' ) ) {
    $emd_pwc_github_token = EMD_PWC_GITHUB_TOKEN;
} elseif ( defined( 'PLUGIN_UPDATE_GITHUB_TOKEN' ) ) {
    $emd_pwc_github_token = PLUGIN_UPDATE_GITHUB_TOKEN;
} else {
    $emd_pwc_github_token = getenv( 'EMD_PWC_GITHUB_TOKEN' ) ?: getenv( 'PLUGIN_UPDATE_GITHUB_TOKEN' );
}

if ( ! empty( $emd_pwc_github_token ) ) {
    $emd_pwc_update_checker->setAuthentication( $emd_pwc_github_token );
}

/**
 * Load textdomain for translations.
 */
function emd_pwc_load_textdomain() {
    load_plugin_textdomain( 'emd-password-calculator', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'plugins_loaded', 'emd_pwc_load_textdomain' );

/**
 * Shortcode: [emd_password_calc]
 */
function emd_pwc_shortcode( $atts ) {
    // Enqueue assets only when shortcode is used
    wp_enqueue_style(
        'emd-pwc-style',
        EMD_PWC_URL . 'assets/css/emd-password-calculator.css',
        array(),
        EMD_PWC_VERSION
    );

    wp_enqueue_script(
        'emd-pwc-script',
        EMD_PWC_URL . 'assets/js/emd-password-calculator.js',
        array(),
        EMD_PWC_VERSION,
        true
    );

    // Localized/i18n strings
    wp_localize_script( 'emd-pwc-script', 'EMD_PWC_I18N', array(
        'today'            => __( "Today’s Password (UTC)", 'emd-password-calculator' ),
        'yesterday'        => __( "Yesterday’s Password (UTC)", 'emd-password-calculator' ),
        'showCalc'         => __( 'Show Calculation', 'emd-password-calculator' ),
        'hideCalc'         => __( 'Hide Calculation', 'emd-password-calculator' ),
        'loading'          => __( 'Loading…', 'emd-password-calculator' ),
        'digitSum'         => __( 'Digit sum', 'emd-password-calculator' ),
        'lastDigit'        => __( 'Last digit', 'emd-password-calculator' ),
        'yearLastDigit'    => __( 'Last digit of year', 'emd-password-calculator' ),
        'dayReversed'      => __( 'Day, reversed', 'emd-password-calculator' ),
        'password'         => __( 'Password', 'emd-password-calculator' ),
        'month'            => __( 'Month', 'emd-password-calculator' ),
        'day'              => __( 'Day', 'emd-password-calculator' ),
        'year'             => __( 'Year', 'emd-password-calculator' ),
        'example'          => __( 'Calculation', 'emd-password-calculator' ),
        'todaysDate'      => __( "Today's Date (UTC)", 'emd-password-calculator' ),
        'selectedDate'    => __( 'Selected Date (UTC)', 'emd-password-calculator' ),
        'chooseDate'      => __( 'Choose a date to see its password.', 'emd-password-calculator' ),
        'invalidDate'     => __( 'Enter a valid date.', 'emd-password-calculator' ),
        'writeDown'       => __( 'Write down the red numbers right to left', 'emd-password-calculator' ),
        'passwordEq'      => __( 'Password', 'emd-password-calculator' ),
        'legend'          => __( 'Last digit of the sum, last digit of the year, day reversed', 'emd-password-calculator' ),
    ) );

    // Server-side UTC timestamps for consistent date/password across clients
    $now_utc = time();
    wp_localize_script( 'emd-pwc-script', 'EMD_PWC_DATA', array(
        'now'       => $now_utc,
        'yesterday' => $now_utc - DAY_IN_SECONDS,
    ) );

    ob_start();
    ?>
    <div class="emd-pwc-card" role="region" aria-label="<?php echo esc_attr__( 'EMD Password Calculator', 'emd-password-calculator' ); ?>">
        <h3 class="emd-pwc-title"><?php echo esc_html__( "EMD Password Calculator", 'emd-password-calculator' ); ?></h3>

        <div class="emd-pwc-row">
            <div class="emd-pwc-col">
                <div class="emd-pwc-label" id="emd-pwc-today-label"></div>
                <div class="emd-pwc-pass" id="emd-pwc-today-pass"><?php echo esc_html__( 'Loading…', 'emd-password-calculator' ); ?></div>
                <button class="emd-pwc-toggle" aria-expanded="false" aria-controls="emd-pwc-today-calc" id="emd-pwc-today-toggle"></button>
                <div class="emd-pwc-calc" id="emd-pwc-today-calc" hidden></div>
            </div>

            <div class="emd-pwc-col">
                <div class="emd-pwc-label" id="emd-pwc-yest-label"></div>
                <div class="emd-pwc-pass" id="emd-pwc-yest-pass"><?php echo esc_html__( 'Loading…', 'emd-password-calculator' ); ?></div>
                <button class="emd-pwc-toggle" aria-expanded="false" aria-controls="emd-pwc-yest-calc" id="emd-pwc-yest-toggle"></button>
                <div class="emd-pwc-calc" id="emd-pwc-yest-calc" hidden></div>
            </div>
        </div>

        <div class="emd-pwc-selected">
            <label class="emd-pwc-label" for="emd-pwc-date"><?php echo esc_html__( 'Calculate for a date (UTC)', 'emd-password-calculator' ); ?></label>
            <input class="emd-pwc-date" type="date" id="emd-pwc-date" value="<?php echo esc_attr( gmdate( 'Y-m-d', $now_utc ) ); ?>" />
            <div class="emd-pwc-pass emd-pwc-pass-empty" id="emd-pwc-selected-pass" role="status" aria-live="polite"><?php echo esc_html__( 'Loading…', 'emd-password-calculator' ); ?></div>
            <button class="emd-pwc-toggle" type="button" aria-expanded="false" aria-controls="emd-pwc-selected-calc" id="emd-pwc-selected-toggle" hidden></button>
            <div class="emd-pwc-calc" id="emd-pwc-selected-calc" hidden></div>
        </div>

    </div>
    <?php
    return ob_get_clean();
}
add_shortcode( 'emd_password_calc', 'emd_pwc_shortcode' );


/**
 * Add shortcode info to the plugin row (Plugins page).
 */
function emd_pwc_action_links( $links ) {
    $links[] = '<span style="white-space:nowrap;">' . esc_html__( 'Shortcodes:', 'emd-password-calculator' ) . ' <code>[emd_password_calc]</code> <code>[web_deflection_calculator]</code></span>';
    return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'emd_pwc_action_links' );

/**
 * Add row meta with shortcode as well (below description).
 */
function emd_pwc_row_meta( $links, $file ) {
    if ( plugin_basename( __FILE__ ) === $file ) {
        $links[] = '<span style="white-space:nowrap;">' . esc_html__( 'Shortcodes:', 'emd-password-calculator' ) . ' <code>[emd_password_calc]</code> <code>[web_deflection_calculator]</code></span>';
    }
    return $links;
}
add_filter( 'plugin_row_meta', 'emd_pwc_row_meta', 10, 2 );


/**
 * Admin: Settings page (Settings → Locomotive Calculators)
 */
function emd_pwc_admin_menu() {
    add_options_page(
        __('EMD Password & Web Deflection Calculators', 'emd-password-calculator'),
        __('Locomotive Calculators', 'emd-password-calculator'),
        'manage_options',
        'emd-password-calculator',
        'emd_pwc_admin_page_render'
    );
}
add_action('admin_menu', 'emd_pwc_admin_menu');

/**
 * Enqueue admin assets only on our settings page.
 */
function emd_pwc_admin_enqueue($hook_suffix) {
    if ( 'settings_page_emd-password-calculator' === $hook_suffix && current_user_can( 'manage_options' ) ) {
        wp_enqueue_style('emd-pwc-admin', EMD_PWC_URL . 'assets/css/emd-pwc-admin.css', array(), EMD_PWC_VERSION);
        wp_enqueue_script('emd-pwc-admin', EMD_PWC_URL . 'assets/js/emd-pwc-admin.js', array(), EMD_PWC_VERSION, true);

        if ( 'web' === emd_pwc_admin_current_tab() ) {
            $calculator = $GLOBALS['emd_pwc_web_deflection_calculator']
                ?? $GLOBALS['ll706_web_deflection_calculator']
                ?? null;
            if ( is_object( $calculator ) && is_callable( array( $calculator, 'enqueue_assets' ) ) ) {
                $calculator->enqueue_assets();
            }
        }
    }
}
add_action('admin_enqueue_scripts', 'emd_pwc_admin_enqueue');

function emd_pwc_admin_current_tab() {
    $requested = isset( $_GET['tab'] ) ? wp_unslash( $_GET['tab'] ) : 'emd';
    $tab = is_string( $requested ) ? sanitize_key( $requested ) : 'emd';
    return in_array( $tab, array( 'emd', 'web' ), true ) ? $tab : 'emd';
}

function emd_pwc_admin_shortcode_row( $shortcode ) {
    ?>
    <div class="emd-pwc-shortcode-row">
        <input type="text" class="regular-text code emd-pwc-shortcode-input" readonly value="<?php echo esc_attr( $shortcode ); ?>" />
        <button type="button" class="button button-primary emd-pwc-copy"><?php echo esc_html__( 'Copy', 'emd-password-calculator' ); ?></button>
        <span class="emd-pwc-copied" aria-live="polite" hidden><?php echo esc_html__( 'Copied!', 'emd-password-calculator' ); ?></span>
    </div>
    <?php
}

/**
 * Render the settings page.
 */
function emd_pwc_admin_page_render() {
    if ( ! current_user_can('manage_options') ) { return; }

    $tab = emd_pwc_admin_current_tab();
    $base_url = admin_url( 'options-general.php?page=emd-password-calculator' );
    ?>
    <div class="wrap emd-pwc-admin-wrap">
        <h1><?php echo esc_html__( 'EMD Password & Web Deflection Calculators', 'emd-password-calculator' ); ?></h1>
        <p class="description"><?php echo esc_html__( 'Combined plugin version', 'emd-password-calculator' ); ?> <?php echo esc_html( EMD_PWC_VERSION ); ?></p>
        <nav class="nav-tab-wrapper" aria-label="<?php echo esc_attr__( 'Calculator settings', 'emd-password-calculator' ); ?>">
            <a class="nav-tab<?php echo 'emd' === $tab ? ' nav-tab-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'tab', 'emd', $base_url ) ); ?>" aria-current="<?php echo 'emd' === $tab ? 'page' : 'false'; ?>"><?php echo esc_html__( 'EMD Password', 'emd-password-calculator' ); ?></a>
            <a class="nav-tab<?php echo 'web' === $tab ? ' nav-tab-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'tab', 'web', $base_url ) ); ?>" aria-current="<?php echo 'web' === $tab ? 'page' : 'false'; ?>"><?php echo esc_html__( 'Web Deflection & Shim', 'emd-password-calculator' ); ?></a>
        </nav>

        <?php if ( 'web' === $tab ) : ?>
            <h2><?php echo esc_html__( 'Web Deflection & Shim Calculator', 'emd-password-calculator' ); ?></h2>
            <p><strong><?php echo esc_html__( 'Calculator version:', 'emd-password-calculator' ); ?></strong> <?php echo esc_html( EMD_PWC_Web_Deflection_Calculator::VERSION ); ?></p>
            <?php if ( class_exists( 'LL706_Web_Deflection_Calculator', false ) ) : ?>
                <div class="notice notice-info inline"><p><?php echo esc_html__( 'The standalone Web Deflection plugin is active and still serves the shortcode. This combined plugin takes over after it is deactivated.', 'emd-password-calculator' ); ?></p></div>
            <?php endif; ?>
            <p><?php echo esc_html__( 'Calculates web deflection TIR and shim adjustments for FDL, EVO, and Tier 4 locomotive engines.', 'emd-password-calculator' ); ?></p>
            <p class="description"><?php echo esc_html__( 'Use this shortcode on any page or post:', 'emd-password-calculator' ); ?></p>
            <?php emd_pwc_admin_shortcode_row( '[web_deflection_calculator]' ); ?>
            <p class="description"><?php echo esc_html__( 'Optional attributes: type="fdl", type="evo", type="tier4", and title="...".', 'emd-password-calculator' ); ?></p>
            <hr />
            <h2><?php echo esc_html__( 'Preview', 'emd-password-calculator' ); ?></h2>
            <div class="emd-pwc-preview">
                <?php echo do_shortcode( '[web_deflection_calculator]' ); ?>
            </div>
        <?php else : ?>
            <h2><?php echo esc_html__( 'EMD Password Calculator', 'emd-password-calculator' ); ?></h2>
            <p><strong><?php echo esc_html__( 'Calculator version:', 'emd-password-calculator' ); ?></strong> <?php echo esc_html( EMD_PWC_EMD_VERSION ); ?></p>
            <p><?php echo esc_html__( 'Shows the password for today, yesterday, or a selected date, with a calculation breakdown. Dates use UTC.', 'emd-password-calculator' ); ?></p>
            <p class="description"><?php echo esc_html__( 'Use this shortcode on any page or post:', 'emd-password-calculator' ); ?></p>
            <?php emd_pwc_admin_shortcode_row( '[emd_password_calc]' ); ?>
            <hr />
            <h2><?php echo esc_html__( 'Preview', 'emd-password-calculator' ); ?></h2>
            <p class="description"><?php echo esc_html__( 'Calculation and preview use UTC.', 'emd-password-calculator' ); ?></p>
            <div class="emd-pwc-preview">
                <?php echo do_shortcode( '[emd_password_calc]' ); ?>
            </div>
        <?php endif; ?>
    </div>
    <?php
}
