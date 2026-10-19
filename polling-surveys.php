<?php
if (!defined('IN_GS')) { die('You cannot load this page directly.'); }

/*
Plugin Name: Polling & Questionnaire Surveys
Description: Complete, production-ready Polling and Multi-Question Survey engine with SQLite storage, flexible scheduling, and responsive forms.
Version: 1.0.0
Author: Rising Island
Author URI: https://ko-fi.com/ericmontgomery
*/

# ─── Constants ────────────────────────────────────────────────────────────────
define('GSPS_VERSION', '1.0.0');
define('GSPS_SLUG', 'polling-surveys');
define('GSPS_DB_PATH', GSDATAOTHERPATH . 'gs_polling_surveys.db');
define('GSPS_PLUGIN_DIR', GSPLUGINPATH . GSPS_SLUG . '/');
define('GSPS_PLUGIN_URL', $SITEURL . 'plugins/' . GSPS_SLUG . '/');

# ─── Load I18N ────────────────────────────────────────────────────────────────
i18n_merge(GSPS_SLUG) || i18n_merge(GSPS_SLUG, 'en_US');

# ─── Include Core Files ───────────────────────────────────────────────────────
require_once GSPS_PLUGIN_DIR . 'includes/db.php';
require_once GSPS_PLUGIN_DIR . 'includes/security.php';
require_once GSPS_PLUGIN_DIR . 'includes/polls.php';
require_once GSPS_PLUGIN_DIR . 'includes/surveys.php';
require_once GSPS_PLUGIN_DIR . 'includes/reporting.php';
require_once GSPS_PLUGIN_DIR . 'includes/frontend.php';

# ─── Register Plugin & Sidebar ────────────────────────────────────────────────
register_plugin(
    GSPS_SLUG,
    i18n_r(GSPS_SLUG . '/lang_Plugin_Title'),
    GSPS_VERSION,
    'Rising Island',
    'https://ko-fi.com/ericmontgomery',
    i18n_r(GSPS_SLUG . '/lang_Plugin_Desc'),
    'pages',
    'gsps_admin_router'
);

add_action('pages-sidebar', 'createSideMenu', array(
    GSPS_SLUG,
    i18n_r(GSPS_SLUG . '/lang_Nav_Menu') . ' <svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle;" width="18" height="18" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none"/><path fill="#4172d2" d="M10.25 2h3.5a2.25 2.25 0 0 1 2.236 2h1.764A2.25 2.25 0 0 1 20 6.25V13h-2.26l-.99-1.65a1.75 1.75 0 0 0-3.065.117l-.511 1.022l-1.245-4.233a1.75 1.75 0 0 0-3.244-.289L6.168 13H4V6.25A2.25 2.25 0 0 1 6.25 4h1.764a2.25 2.25 0 0 1 2.236-2m3.5 1.5h-3.5a.75.75 0 0 0 0 1.5h3.5a.75.75 0 0 0 0-1.5m3 13H20v3.25A2.25 2.25 0 0 1 17.75 22H6.25A2.25 2.25 0 0 1 4 19.75V16.5h3.25a1.75 1.75 0 0 0 1.565-.967l1.011-2.022l1.245 4.233a1.75 1.75 0 0 0 3.244.289l1.085-2.17c.33.4.823.637 1.35.637m-5.78-7.962a.75.75 0 0 0-1.39-.123L6.785 14H2.75a.75.75 0 0 0 0 1.5h4.5a.75.75 0 0 0 .67-.415l2.148-4.295l1.963 6.672a.75.75 0 0 0 1.39.123l1.889-3.778l.797 1.329a.75.75 0 0 0 .643.364h4.5a.75.75 0 0 0 0-1.5h-4.075l-1.282-2.136a.75.75 0 0 0-1.314.05l-1.647 3.296z"/></svg>'
));

# ─── Shortcode and Asset Hooks ───────────────────────────────────────────────
add_filter('content', 'gsps_shortcode_filter');
add_action('index-pretemplate', 'gsps_start_asset_buffer');

$GLOBALS['gsps_frontend_assets_needed'] = false;

function gsps_start_asset_buffer() {
    ob_start('gsps_inject_frontend_assets');
}

function gsps_inject_frontend_assets($html) {
    if (empty($GLOBALS['gsps_frontend_assets_needed'])) {
        return $html;
    }
    $css_url = GSPS_PLUGIN_URL . 'assets/css/frontend.css?v=' . GSPS_VERSION;
    $js_url  = GSPS_PLUGIN_URL . 'assets/js/frontend.js?v=' . GSPS_VERSION;
    
    $head = "<link rel=\"stylesheet\" href=\"{$css_url}\">\n";
    $body = "<script src=\"{$js_url}\" defer></script>\n";

    if (stripos($html, '</head>') !== false) {
        $html = preg_replace('/<\/head>/i', $head . '</head>', $html, 1);
    } else {
        $html = $head . $html;
    }

    if (stripos($html, '</body>') !== false) {
        $html = preg_replace('/<\/body>/i', $body . '</body>', $html, 1);
    } else {
        $html .= $body;
    }

    return $html;
}

# ─── Early AJAX & Submission Intercept ────────────────────────────────────────
if (isset($_GET['gsps_ajax']) || isset($_POST['gsps_action'])) {
    gsps_handle_http_request();
    exit;
}

# ─── Admin Controller Router ──────────────────────────────────────────────────
function gsps_admin_router() {
    if (!function_exists('cookie_check') || !cookie_check()) {
        die('Access denied.');
    }
    
    // Ensure DB is initialized
    $db_err = gsps_init_db();
    if ($db_err !== true) {
        echo '<div class="error" style="margin:20px 0;padding:15px;background:#fee2e2;border:1px solid #ef4444;border-radius:4px;color:#991b1b;">';
        echo '<h3>' . htmlspecialchars(i18n_r(GSPS_SLUG . '/lang_Db_Error_Title')) . '</h3>';
        echo '<p>' . htmlspecialchars($db_err) . '</p>';
        echo '</div>';
        return;
    }

    $view = isset($_GET['view']) ? trim($_GET['view']) : 'dashboard';
    switch ($view) {
        case 'polls':
            require_once GSPS_PLUGIN_DIR . 'admin/polls.php';
            break;
        case 'poll_edit':
            require_once GSPS_PLUGIN_DIR . 'admin/poll-edit.php';
            break;
        case 'surveys':
            require_once GSPS_PLUGIN_DIR . 'admin/surveys.php';
            break;
        case 'survey_edit':
            require_once GSPS_PLUGIN_DIR . 'admin/survey-edit.php';
            break;
        case 'results':
            require_once GSPS_PLUGIN_DIR . 'admin/results.php';
            break;
        case 'settings':
            require_once GSPS_PLUGIN_DIR . 'admin/settings.php';
            break;
        case 'dashboard':
        default:
            require_once GSPS_PLUGIN_DIR . 'admin/dashboard.php';
            break;
    }
}