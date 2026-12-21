<?php
// Run with: php tests/web-deflection-compatibility.php.
define('ABSPATH', __DIR__ . '/');
define('EMD_PWC_URL', 'https://example.test/wp-content/plugins/emd-password-calculator/');

$GLOBALS['shortcodes'] = [];
$GLOBALS['actions'] = [];
$GLOBALS['styles'] = [];
$GLOBALS['scripts'] = [];

function add_shortcode($tag, $callback) { $GLOBALS['shortcodes'][$tag] = $callback; }
function add_action($hook, $callback) { $GLOBALS['actions'][$hook][] = $callback; }
function wp_register_style($handle, $url, $dependencies, $version) { $GLOBALS['styles'][$handle]['version'] = $version; }
function wp_enqueue_style($handle) { $GLOBALS['styles'][$handle]['enqueued'] = true; }
function wp_add_inline_style($handle, $css) { $GLOBALS['styles'][$handle]['content'] = $css; }
function wp_register_script($handle, $url, $dependencies, $version, $footer) { $GLOBALS['scripts'][$handle]['version'] = $version; }
function wp_enqueue_script($handle) { $GLOBALS['scripts'][$handle]['enqueued'] = true; }
function wp_add_inline_script($handle, $js) { $GLOBALS['scripts'][$handle]['content'] = $js; }
function shortcode_atts($defaults, $attributes, $tag) { return array_merge($defaults, (array) $attributes); }
function esc_attr($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function esc_html($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function esc_url($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function check($condition, $message) {
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

require dirname(__DIR__) . '/includes/web-deflection-calculator.php';
$calculator = new EMD_PWC_Web_Deflection_Calculator();

check(isset($GLOBALS['shortcodes']['web_deflection_calculator']), 'Existing shortcode was not registered');
check(EMD_PWC_Web_Deflection_Calculator::VERSION === '0.2.5', 'Web calculator version changed');

$html = $calculator->render_shortcode(['type' => 'tier4', 'title' => 'Test & Check']);
check(strpos($html, 'Test &amp; Check') !== false, 'Custom title was lost or not escaped');
check(strpos($html, 'value="tier4"') !== false, 'Existing type attribute was lost');
check(strpos($html, 'FDL, EVO, and Tier 4') !== false, 'Engine labels changed');
check(strpos($html, EMD_PWC_URL . 'assets/web-deflection/MicrometerReadingReference.png') !== false, 'Reference image path is missing');
check(strpos($html, EMD_PWC_URL . 'assets/web-deflection/DialIndicatorTickReading.jpg') !== false, 'Dial indicator image path is missing');

$calculator->enqueue_assets();
check(!empty($GLOBALS['styles']['ll706-web-deflection']['enqueued']), 'Web calculator styles were not enqueued');
check(!empty($GLOBALS['scripts']['ll706-web-deflection']['enqueued']), 'Web calculator script was not enqueued');
check(strpos($GLOBALS['scripts']['ll706-web-deflection']['content'], 'calculateShimAdjustments') !== false, 'Shim calculations were lost');

echo "Web deflection shortcode compatibility checks passed\n";
