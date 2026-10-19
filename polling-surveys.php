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
    i18n_r(GSPS_SLUG . '/lang_Nav_Menu') . ' <svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle;" width="18" height="18" viewBox="0 0 48 48"><path d="M0 0h48v48H0z" fill="none"/><g fill="none"><path fill="#8fbffa" d="M46.5 24a2.5 2.5 0 0 0-5 0c0 4.846-1.931 9.221-5.05 12.388c-3.117 3.166-7.408 5.112-12.144 5.112c-4.173 0-8-1.51-10.984-4.035c.5-.615.958-1.237 1.354-1.85a2.387 2.387 0 0 0-1.337-3.595c-2.764-.814-6.28-1.236-8.037-1.41a2.448 2.448 0 0 0-2.684 2.701c.181 1.706.607 5.048 1.41 7.954c.426 1.54 2.227 2.298 3.628 1.385a22 22 0 0 0 2.152-1.613c3.884 3.4 8.953 5.463 14.498 5.463c6.14 0 11.697-2.531 15.707-6.604A22.6 22.6 0 0 0 46.5 24m-45 0a2.5 2.5 0 0 0 5 0c0-4.846 1.931-9.221 5.05-12.388C14.667 8.446 18.958 6.5 23.695 6.5c4.172 0 8 1.51 10.983 4.035c-.5.615-.957 1.237-1.354 1.85a2.387 2.387 0 0 0 1.337 3.595c2.764.814 6.28 1.235 8.038 1.41a2.448 2.448 0 0 0 2.683-2.701c-.181-1.706-.606-5.049-1.41-7.954c-.426-1.54-2.227-2.298-3.628-1.385a22 22 0 0 0-2.152 1.613C34.308 3.563 29.24 1.5 23.695 1.5c-6.141 0-11.697 2.531-15.708 6.604A22.6 22.6 0 0 0 1.5 24"/><path fill="#2859c5" d="M23.616 16.993c-3.438-3.051-8.927-1.18-9.919 3.338c-.655 2.813.377 5.25 1.99 7.29c1.605 2.03 3.83 3.724 5.671 5.082a4.46 4.46 0 0 0 5.284 0c1.842-1.358 4.066-3.052 5.671-5.083c1.613-2.04 2.645-4.476 1.99-7.289c-.992-4.519-6.48-6.39-9.92-3.338c-.131.116-.26.245-.383.373a7 7 0 0 0-.384-.373"/></g></svg>'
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