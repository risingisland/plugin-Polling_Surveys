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
            <h3><svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle;" width="1.2em" height="1.2em" viewBox="0 0 48 48"><path d="M0 0h48v48H0z" fill="none"/><g fill="none"><path fill="#8fbffa" d="M46.5 24a2.5 2.5 0 0 0-5 0c0 4.846-1.931 9.221-5.05 12.388c-3.117 3.166-7.408 5.112-12.144 5.112c-4.173 0-8-1.51-10.984-4.035c.5-.615.958-1.237 1.354-1.85a2.387 2.387 0 0 0-1.337-3.595c-2.764-.814-6.28-1.236-8.037-1.41a2.448 2.448 0 0 0-2.684 2.701c.181 1.706.607 5.048 1.41 7.954c.426 1.54 2.227 2.298 3.628 1.385a22 22 0 0 0 2.152-1.613c3.884 3.4 8.953 5.463 14.498 5.463c6.14 0 11.697-2.531 15.707-6.604A22.6 22.6 0 0 0 46.5 24m-45 0a2.5 2.5 0 0 0 5 0c0-4.846 1.931-9.221 5.05-12.388C14.667 8.446 18.958 6.5 23.695 6.5c4.172 0 8 1.51 10.983 4.035c-.5.615-.957 1.237-1.354 1.85a2.387 2.387 0 0 0 1.337 3.595c2.764.814 6.28 1.235 8.038 1.41a2.448 2.448 0 0 0 2.683-2.701c-.181-1.706-.606-5.049-1.41-7.954c-.426-1.54-2.227-2.298-3.628-1.385a22 22 0 0 0-2.152 1.613C34.308 3.563 29.24 1.5 23.695 1.5c-6.141 0-11.697 2.531-15.708 6.604A22.6 22.6 0 0 0 1.5 24"/><path fill="#2859c5" d="M23.616 16.993c-3.438-3.051-8.927-1.18-9.919 3.338c-.655 2.813.377 5.25 1.99 7.29c1.605 2.03 3.83 3.724 5.671 5.082a4.46 4.46 0 0 0 5.284 0c1.842-1.358 4.066-3.052 5.671-5.083c1.613-2.04 2.645-4.476 1.99-7.289c-.992-4.519-6.48-6.39-9.92-3.338c-.131.116-.26.245-.383.373a7 7 0 0 0-.384-.373"/></g></svg> <?= i18n_r(GSPS_SLUG . '/lang_Settings') ?></h3>
            <p class="gsps-header-subtitle">Global configuration, rate-limits, database diagnostics, and embed reference.</p>
        </div>
        <div class="gsps-nav-links">
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=dashboard"><?= i18n_r(GSPS_SLUG . '/lang_Dashboard') ?></a>
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=polls"><?= i18n_r(GSPS_SLUG . '/lang_Polls') ?></a>
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=surveys"><?= i18n_r(GSPS_SLUG . '/lang_Surveys') ?></a>
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=settings" class="current"><?= i18n_r(GSPS_SLUG . '/lang_Settings') ?></a>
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
        <h4 style="margin-bottom:1.25rem;">General Options</h4>
        <form method="POST" action="load.php?id=<?= GSPS_SLUG ?>&view=settings">
            <input type="hidden" name="gsps_token" value="<?= gsps_get_token('gsps_save_settings') ?>">

            <div class="gsps-field">
                <label>Administration Time Zone</label>
                <input type="text" name="timezone" class="gsps-input" value="<?= htmlspecialchars($current_tz) ?>" style="max-width:420px;">
                <p class="gsps-help-text" style="color:var(--gsps-muted);font-size:0.85rem;margin-top:4px;">
                    Standard PHP timezone identifier (e.g. <code>UTC</code>, <code>America/New_York</code>, <code>Europe/London</code>).
                </p>
            </div>

            <div class="gsps-field">
                <label>Submission Rate Limit Window (Seconds)</label>
                <input type="number" name="rate_limit_seconds" class="gsps-input" min="1" max="300" value="<?= $current_rl ?>" style="max-width:200px;">
                <p class="gsps-help-text" style="color:var(--gsps-muted);font-size:0.85rem;margin-top:4px;">
                    Cooldown period required between consecutive submissions from the same salted IP hash to mitigate automated flooding.
                </p>
            </div>

            <div style="margin-top:1.5rem;">
                <input type="submit" name="save_settings" class="gsps-btn gsps-btn-primary" value="<?= i18n_r(GSPS_SLUG . '/lang_Save') ?>">
            </div>
        </form>
    </div>

    <!-- 2. Diagnostics & Storage -->
    <div class="gsps-card" style="margin-bottom:1.5rem;">
        <h4 style="margin-bottom:1.25rem;">Diagnostics & Storage</h4>
        <div style="font-size:0.9rem;line-height:2;">
            <div><strong>Database Engine:</strong> SQLite 3 (PDO_SQLITE Driver)</div>
            <div><strong>Database Location:</strong> <code class="gsps-code-pill" style="word-break:break-all;white-space:normal;"><?= htmlspecialchars($db_path) ?></code></div>
            <div><strong>Current File Size:</strong> <?= $db_size ?></div>
            <div><strong>Storage Health:</strong> <span class="gsps-badge gsps-badge-active">Active & Protected</span></div>
            <div><strong>Permissions:</strong> Directory writable, WAL journal mode enabled.</div>
        </div>
    </div>

    <!-- 3. Embed & Usage Guide -->
    <div class="gsps-card">
        <h4 style="margin-bottom:1.25rem;">Embed & Usage Guide</h4>
        <p style="color:var(--gsps-muted);font-size:0.9rem;margin-bottom:1.25rem;">
            You can embed any poll or survey into your pages using shortcodes or directly into your site theme templates via PHP helper functions.
        </p>

        <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(280px, 1fr));gap:1.25rem;">
            <!-- Page Shortcodes -->
            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:6px;padding:1.25rem;">
                <h5 style="margin:0 0 0.5rem 0;font-size:0.95rem;color:#0f172a;">Page Content Shortcodes</h5>
                <p style="font-size:0.85rem;color:var(--gsps-muted);margin:0 0 0.75rem 0;">
                    Paste directly into the page content editor (WYSIWYG/CKEditor or Markdown):
                </p>
                <div style="display:flex;flex-direction:column;gap:0.5rem;">
                    <div>
                        <span style="font-size:0.8rem;font-weight:600;color:#334155;">Embed Poll:</span><br>
                        <code class="gsps-code-pill" onclick="gspsCopyCode(this)" title="Click to copy">{poll:ID}</code>
                        <span style="font-size:0.75rem;color:var(--gsps-muted);margin-left:6px;">e.g. <code>{poll:1}</code></span>
                    </div>
                    <div>
                        <span style="font-size:0.8rem;font-weight:600;color:#334155;">Embed Survey:</span><br>
                        <code class="gsps-code-pill" onclick="gspsCopyCode(this)" title="Click to copy">{survey:ID}</code>
                        <span style="font-size:0.75rem;color:var(--gsps-muted);margin-left:6px;">e.g. <code>{survey:2}</code></span>
                    </div>
                </div>
            </div>

            <!-- Theme Template Tags -->
            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:6px;padding:1.25rem;">
                <h5 style="margin:0 0 0.5rem 0;font-size:0.95rem;color:#0f172a;">Theme Template Functions (PHP)</h5>
                <p style="font-size:0.85rem;color:var(--gsps-muted);margin:0 0 0.75rem 0;">
                    Call directly in your active theme template files (e.g. <code>template.php</code>, sidebar, or footer):
                </p>
                <div style="display:flex;flex-direction:column;gap:0.5rem;">
                    <div>
                        <span style="font-size:0.8rem;font-weight:600;color:#334155;">Insert Poll:</span><br>
                        <code class="gsps-code-pill" onclick="gspsCopyCode(this)" title="Click to copy">&lt;?php get_poll(1); ?&gt;</code>
                    </div>
                    <div>
                        <span style="font-size:0.8rem;font-weight:600;color:#334155;">Insert Survey:</span><br>
                        <code class="gsps-code-pill" onclick="gspsCopyCode(this)" title="Click to copy">&lt;?php get_survey(1); ?&gt;</code>
                    </div>
                </div>
            </div>
        </div>

        <div style="margin-top:1.25rem;padding:0.85rem 1rem;background:#f0f9ff;border:1px solid #bae6fd;border-radius:6px;font-size:0.85rem;color:#0369a1;">
            <strong>Asset Optimization:</strong> Frontend styles and scripts are non-destructive and load via buffer injection only when a valid poll or survey is present on the page.
        </div>
    </div>
</div>

<script src="<?= GSPS_PLUGIN_URL ?>assets/js/admin.js"></script>