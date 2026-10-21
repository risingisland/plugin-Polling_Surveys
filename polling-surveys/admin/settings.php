<?php
if (!defined('IN_GS')) { die('You cannot load this page directly.'); }

$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    $token = $_POST['gsps_token'] ?? '';
    if (!gsps_verify_token($token, 'gsps_save_settings')) {
        $err = i18n_r(GSPS_SLUG . '/lang_Err_Invalid_Security_Token');
    } else {
        $tz = trim($_POST['timezone'] ?? 'UTC');
        $rl = max(1, (int)($_POST['rate_limit_seconds'] ?? 15));

        gsps_set_config('timezone', $tz);
        gsps_set_config('rate_limit_seconds', (string)$rl);
        $msg = 'Configuration saved successfully.';
    }
}

$current_tz = gsps_get_config('timezone', 'UTC');
$current_rl = (int)gsps_get_config('rate_limit_seconds', 15);
$db_path = GSPS_DB_PATH;
$db_size = file_exists($db_path) ? round(filesize($db_path) / 1024, 2) . ' KB' : '0 KB';
?>
<link rel="stylesheet" href="<?= GSPS_PLUGIN_URL ?>assets/css/admin.css">

<div id="gsps-app">
    <div class="gsps-header-bar">
        <div>
            <h3><svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle;" width="1.2em" height="1.2em" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none"/><path fill="#4172d2" d="M13.75 2a2.25 2.25 0 0 1 2.236 2h1.764A2.25 2.25 0 0 1 20 6.25v5.248a6.5 6.5 0 0 0-1.5-.422V6.25a.75.75 0 0 0-.75-.75h-2.129c-.404.603-1.091 1-1.871 1h-3.5c-.78 0-1.467-.397-1.871-1H6.25a.75.75 0 0 0-.75.75v13.5c0 .414.336.75.75.75h5.482A6.5 6.5 0 0 0 12.81 22H6.25A2.25 2.25 0 0 1 4 19.75V6.25A2.25 2.25 0 0 1 6.25 4h1.764a2.25 2.25 0 0 1 2.236-2zm2.24 2.032L15.986 4zm.005.064L16 4.25q0-.084-.006-.166zM13.75 3.5h-3.5a.75.75 0 0 0 0 1.5h3.5a.75.75 0 0 0 0-1.5m.528 10.476a2 2 0 0 1-1.441 2.496l-.584.144a5.7 5.7 0 0 0 .006 1.807l.54.13a2 2 0 0 1 1.45 2.51l-.187.632c.44.386.94.699 1.484.922l.494-.52a2 2 0 0 1 2.899.001l.498.525a5.3 5.3 0 0 0 1.483-.913l-.198-.686a2 2 0 0 1 1.441-2.496l.584-.144a5.7 5.7 0 0 0-.006-1.808l-.54-.13a2 2 0 0 1-1.45-2.51l.187-.63a5.3 5.3 0 0 0-1.484-.922l-.493.518a2 2 0 0 1-2.9 0l-.498-.525c-.544.22-1.044.53-1.483.912zM17.5 19c-.8 0-1.45-.672-1.45-1.5S16.7 16 17.5 16s1.45.672 1.45 1.5S18.3 19 17.5 19"/></svg> <?= i18n_r(GSPS_SLUG . '/lang_Settings') ?></h3>
            <p class="gsps-header-subtitle"><?= i18n_r(GSPS_SLUG . '/lang_Settings_Subtitle') ?></p>
        </div>
        <div class="gsps-nav-links">
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=dashboard"><?= i18n_r(GSPS_SLUG . '/lang_Dashboard') ?> <svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle;" width="1.2em" height="1.2em" viewBox="0 0 16 16"><path d="M0 0h16v16H0z" fill="none"/><path fill="currentColor" d="M5.75 8a.75.75 0 1 0 0-1.5a.75.75 0 0 0 0 1.5m.75 1.75a.75.75 0 1 1-1.5 0a.75.75 0 0 1 1.5 0M10.25 8a.75.75 0 1 0 0-1.5a.75.75 0 0 0 0 1.5m-1.5-.75a.75.75 0 1 1-1.5 0a.75.75 0 0 1 1.5 0M8 10.5A.75.75 0 1 0 8 9a.75.75 0 0 0 0 1.5M6.5 1a1.5 1.5 0 0 0-1.415 1H4.5A1.5 1.5 0 0 0 3 3.5v10A1.5 1.5 0 0 0 4.5 15h7a1.5 1.5 0 0 0 1.5-1.5v-10A1.5 1.5 0 0 0 11.5 2h-.585A1.5 1.5 0 0 0 9.5 1zM6 2.5a.5.5 0 0 1 .5-.5h3a.5.5 0 0 1 0 1h-3a.5.5 0 0 1-.5-.5M4.5 3h.585A1.5 1.5 0 0 0 6.5 4h3a1.5 1.5 0 0 0 1.415-1h.585a.5.5 0 0 1 .5.5v10a.5.5 0 0 1-.5.5h-7a.5.5 0 0 1-.5-.5v-10a.5.5 0 0 1 .5-.5"/></svg></a>
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=polls"><?= i18n_r(GSPS_SLUG . '/lang_Polls') ?> <svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle;" width="1.2em" height="1.2em" viewBox="0 0 32 32"><path d="M0 0h32v32H0z" fill="none"/><path fill="currentColor" d="M10.5 12A1.5 1.5 0 0 0 9 13.5v9a1.5 1.5 0 0 0 3 0v-9a1.5 1.5 0 0 0-1.5-1.5m4 3.5a1.5 1.5 0 0 1 3 0v7a1.5 1.5 0 0 1-3 0zm7 2.5a1.5 1.5 0 0 0-1.5 1.5v3a1.5 1.5 0 0 0 3 0v-3a1.5 1.5 0 0 0-1.5-1.5M19 2c1.306 0 2.418.835 2.83 2h1.67A3.5 3.5 0 0 1 27 7.5v19a3.5 3.5 0 0 1-3.5 3.5h-15A3.5 3.5 0 0 1 5 26.5v-19A3.5 3.5 0 0 1 8.5 4h1.67A3 3 0 0 1 13 2zm-6 2a1 1 0 1 0 0 2h6a1 1 0 1 0 0-2zM8.5 6A1.5 1.5 0 0 0 7 7.5v19A1.5 1.5 0 0 0 8.5 28h15a1.5 1.5 0 0 0 1.5-1.5v-19A1.5 1.5 0 0 0 23.5 6h-1.67A3 3 0 0 1 19 8h-6a3 3 0 0 1-2.83-2z"/></svg></a>
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=surveys"><?= i18n_r(GSPS_SLUG . '/lang_Surveys') ?> <svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle;" width="1.2em" height="1.2em" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none"/><path fill="currentColor" d="M8 9.75A.75.75 0 0 1 8.75 9h6.5a.75.75 0 0 1 0 1.5h-6.5A.75.75 0 0 1 8 9.75M9.75 12A1.75 1.75 0 0 0 8 13.75v2.5c0 .966.784 1.75 1.75 1.75h4.5A1.75 1.75 0 0 0 16 16.25v-2.5A1.75 1.75 0 0 0 14.25 12zm-.25 1.75a.25.25 0 0 1 .25-.25h4.5a.25.25 0 0 1 .25.25v2.5a.25.25 0 0 1-.25.25h-4.5a.25.25 0 0 1-.25-.25zM13.75 2a2.25 2.25 0 0 1 2.236 2.002V4h1.764A2.25 2.25 0 0 1 20 6.25v13.5A2.25 2.25 0 0 1 17.75 22H6.25A2.25 2.25 0 0 1 4 19.75V6.25A2.25 2.25 0 0 1 6.25 4h1.764a2.25 2.25 0 0 1 2.236-2zm2.245 2.096L16 4.25q0-.078-.005-.154M13.75 6.5h-3.5c-.78 0-1.467-.397-1.871-1H6.25a.75.75 0 0 0-.75.75v13.5c0 .414.336.75.75.75h11.5a.75.75 0 0 0 .75-.75V6.25a.75.75 0 0 0-.75-.75h-2.129c-.404.603-1.091 1-1.871 1m0-3h-3.5a.75.75 0 0 0 0 1.5h3.5a.75.75 0 0 0 0-1.5"/></svg></a>
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=settings" class="current"><?= i18n_r(GSPS_SLUG . '/lang_Settings') ?> <svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle;" width="1.2em" height="1.2em" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none"/><path fill="currentColor" d="M13.75 2a2.25 2.25 0 0 1 2.236 2h1.764A2.25 2.25 0 0 1 20 6.25v5.248a6.5 6.5 0 0 0-1.5-.422V6.25a.75.75 0 0 0-.75-.75h-2.129c-.404.603-1.091 1-1.871 1h-3.5c-.78 0-1.467-.397-1.871-1H6.25a.75.75 0 0 0-.75.75v13.5c0 .414.336.75.75.75h5.482A6.5 6.5 0 0 0 12.81 22H6.25A2.25 2.25 0 0 1 4 19.75V6.25A2.25 2.25 0 0 1 6.25 4h1.764a2.25 2.25 0 0 1 2.236-2zm2.24 2.032L15.986 4zm.005.064L16 4.25q0-.084-.006-.166zM13.75 3.5h-3.5a.75.75 0 0 0 0 1.5h3.5a.75.75 0 0 0 0-1.5m.528 10.476a2 2 0 0 1-1.441 2.496l-.584.144a5.7 5.7 0 0 0 .006 1.807l.54.13a2 2 0 0 1 1.45 2.51l-.187.632c.44.386.94.699 1.484.922l.494-.52a2 2 0 0 1 2.899.001l.498.525a5.3 5.3 0 0 0 1.483-.913l-.198-.686a2 2 0 0 1 1.441-2.496l.584-.144a5.7 5.7 0 0 0-.006-1.808l-.54-.13a2 2 0 0 1-1.45-2.51l.187-.63a5.3 5.3 0 0 0-1.484-.922l-.493.518a2 2 0 0 1-2.9 0l-.498-.525c-.544.22-1.044.53-1.483.912zM17.5 19c-.8 0-1.45-.672-1.45-1.5S16.7 16 17.5 16s1.45.672 1.45 1.5S18.3 19 17.5 19"/></svg></a>
        </div>
    </div>

    <div class="gsps-toolbar">
        
    </div>

    <?php if ($msg): ?>
        <div style="background:#dcfce7;border:1px solid #22c55e;border-radius:6px;padding:12px 16px;color:#15803d;margin-bottom:1.5rem;font-weight:500;">
            <?= htmlspecialchars($msg) ?>
        </div>
    <?php endif; ?>
    <?php if ($err): ?>
        <div style="background:#fee2e2;border:1px solid #ef4444;border-radius:6px;padding:12px 16px;color:#991b1b;margin-bottom:1.5rem;font-weight:500;">
            <?= htmlspecialchars($err) ?>
        </div>
    <?php endif; ?>

    <!-- 1. General Options -->
    <div class="gsps-card" style="margin-bottom:1.5rem;">
        <h4 style="margin-bottom:1.25rem;"><?= i18n_r(GSPS_SLUG . '/lang_General_Options') ?></h4>
        <form method="POST" action="load.php?id=<?= GSPS_SLUG ?>&view=settings">
            <input type="hidden" name="gsps_token" value="<?= gsps_get_token('gsps_save_settings') ?>">

            <div class="gsps-field">
                <label><?= i18n_r(GSPS_SLUG . '/lang_Admin_Timezone') ?></label>
                <input type="text" name="timezone" class="gsps-input" value="<?= htmlspecialchars($current_tz) ?>" style="max-width:420px;">
                <p class="gsps-help-text" style="color:var(--gsps-muted);font-size:0.85rem;margin-top:4px;">
                    <?= i18n_r(GSPS_SLUG . '/lang_Admin_Timezone_Desc') ?>
                </p>
            </div>

            <div class="gsps-field">
                <label><?= i18n_r(GSPS_SLUG . '/lang_Rate_Limit_Window') ?></label>
                <input type="number" name="rate_limit_seconds" class="gsps-input" min="1" max="300" value="<?= $current_rl ?>" style="max-width:200px;">
                <p class="gsps-help-text" style="color:var(--gsps-muted);font-size:0.85rem;margin-top:4px;">
                    <?= i18n_r(GSPS_SLUG . '/lang_Rate_Limit_Desc') ?>
                </p>
            </div>

            <div style="margin-top:1.5rem;">
                <input type="submit" name="save_settings" class="gsps-btn gsps-btn-primary" value="<?= i18n_r(GSPS_SLUG . '/lang_Save') ?>">
            </div>
        </form>
    </div>

    <!-- 2. Diagnostics & Storage -->
    <div class="gsps-card" style="margin-bottom:1.5rem;">
        <h4 style="margin-bottom:1.25rem;"><?= i18n_r(GSPS_SLUG . '/lang_Diagnostics_Storage') ?></h4>
        <div style="font-size:0.9rem;line-height:2;">
            <div><strong><?= i18n_r(GSPS_SLUG . '/lang_Database_Engine') ?>:</strong> <?= i18n_r(GSPS_SLUG . '/lang_SQLite_Driver') ?></div>
            <div><strong><?= i18n_r(GSPS_SLUG . '/lang_Database_Location') ?>:</strong> <code class="gsps-code-pill" style="word-break:break-all;white-space:normal;"><?= htmlspecialchars($db_path) ?></code></div>
            <div><strong><?= i18n_r(GSPS_SLUG . '/lang_Current_File_Size') ?>:</strong> <?= $db_size ?></div>
            <div><strong><?= i18n_r(GSPS_SLUG . '/lang_Storage_Health') ?>:</strong> <span class="gsps-badge gsps-badge-active"><?= i18n_r(GSPS_SLUG . '/lang_Active_Protected') ?></span></div>
            <div><strong><?= i18n_r(GSPS_SLUG . '/lang_Permissions') ?>:</strong> <?= i18n_r(GSPS_SLUG . '/lang_Permissions_Desc') ?></div>
        </div>
    </div>

    <!-- 3. Embed & Usage Guide -->
    <div class="gsps-card">
        <h4 style="margin-bottom:1.25rem;"><?= i18n_r(GSPS_SLUG . '/lang_Embed_Usage_Guide') ?></h4>
        <p style="color:var(--gsps-muted);font-size:0.9rem;margin-bottom:1.25rem;">
            <?= i18n_r(GSPS_SLUG . '/lang_Embed_Guide_Desc') ?>
        </p>

        <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(280px, 1fr));gap:1.25rem;">
            <!-- Page Shortcodes -->
            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:6px;padding:1.25rem;">
                <h5 style="margin:0 0 0.5rem 0;font-size:0.95rem;color:#0f172a;"><?= i18n_r(GSPS_SLUG . '/lang_Page_Content_Shortcodes') ?></h5>
                <p style="font-size:0.85rem;color:var(--gsps-muted);margin:0 0 0.75rem 0;">
                    <?= i18n_r(GSPS_SLUG . '/lang_Page_Shortcodes_Desc') ?>
                </p>
                <div style="display:flex;flex-direction:column;gap:0.5rem;">
                    <div>
                        <span style="font-size:0.8rem;font-weight:600;color:#334155;"><?= i18n_r(GSPS_SLUG . '/lang_Embed_Poll') ?>:</span><br>
                        <code class="gsps-code-pill" onclick="gspsCopyCode(this)" title="<?= i18n_r(GSPS_SLUG . '/lang_Embed_Code') ?>">{poll:ID}</code>
                        <span style="font-size:0.75rem;color:var(--gsps-muted);margin-left:6px;"><?= i18n_r(GSPS_SLUG . '/lang_Eg') ?> <code>{poll:1}</code></span>
                    </div>
                    <div>
                        <span style="font-size:0.8rem;font-weight:600;color:#334155;"><?= i18n_r(GSPS_SLUG . '/lang_Embed_Survey') ?>:</span><br>
                        <code class="gsps-code-pill" onclick="gspsCopyCode(this)" title="<?= i18n_r(GSPS_SLUG . '/lang_Embed_Code') ?>">{survey:ID}</code>
                        <span style="font-size:0.75rem;color:var(--gsps-muted);margin-left:6px;"><?= i18n_r(GSPS_SLUG . '/lang_Eg') ?> <code>{survey:2}</code></span>
                    </div>
                </div>
            </div>

            <!-- Theme Template Tags -->
            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:6px;padding:1.25rem;">
                <h5 style="margin:0 0 0.5rem 0;font-size:0.95rem;color:#0f172a;"><?= i18n_r(GSPS_SLUG . '/lang_Theme_Template_Functions') ?></h5>
                <p style="font-size:0.85rem;color:var(--gsps-muted);margin:0 0 0.75rem 0;">
                    <?= i18n_r(GSPS_SLUG . '/lang_Theme_Functions_Desc') ?>
                </p>
                <div style="display:flex;flex-direction:column;gap:0.5rem;">
                    <div>
                        <span style="font-size:0.8rem;font-weight:600;color:#334155;"><?= i18n_r(GSPS_SLUG . '/lang_Insert_Poll') ?>:</span><br>
                        <code class="gsps-code-pill" onclick="gspsCopyCode(this)" title="<?= i18n_r(GSPS_SLUG . '/lang_Embed_Code') ?>">&lt;?php get_poll(1); ?&gt;</code>
                    </div>
                    <div>
                        <span style="font-size:0.8rem;font-weight:600;color:#334155;"><?= i18n_r(GSPS_SLUG . '/lang_Insert_Survey') ?>:</span><br>
                        <code class="gsps-code-pill" onclick="gspsCopyCode(this)" title="<?= i18n_r(GSPS_SLUG . '/lang_Embed_Code') ?>">&lt;?php get_survey(1); ?&gt;</code>
                    </div>
                </div>
            </div>
        </div>

        <div style="margin-top:1.25rem;padding:0.85rem 1rem;background:#f0f9ff;border:1px solid #bae6fd;border-radius:6px;font-size:0.85rem;color:#0369a1;">
            <strong><?= i18n_r(GSPS_SLUG . '/lang_Asset_Optimization') ?>:</strong> <?= i18n_r(GSPS_SLUG . '/lang_Asset_Optimization_Desc') ?>
        </div>
    </div>
</div>

<script src="<?= GSPS_PLUGIN_URL ?>assets/js/admin.js"></script>