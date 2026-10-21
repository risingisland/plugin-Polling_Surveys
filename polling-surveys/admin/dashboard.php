<?php
if (!defined('IN_GS')) { die('You cannot load this page directly.'); }

$polls = gsps_get_all_polls();
$surveys = gsps_get_all_surveys();

$active_polls = count(array_filter($polls, fn($p) => $p['effective_status'] === 'active'));
$total_votes = array_sum(array_column($polls, 'vote_count'));

$active_surveys = count(array_filter($surveys, fn($s) => $s['effective_status'] === 'active'));
$total_responses = array_sum(array_column($surveys, 'response_count'));
?>
<link rel="stylesheet" href="<?= GSPS_PLUGIN_URL ?>assets/css/admin.css">

<div id="gsps-app">
    <div class="gsps-header-bar">
        <div>
            <h3><svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle;" width="1.2em" height="1.2em" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none"/><path fill="#4172d2" d="M10.25 2h3.5a2.25 2.25 0 0 1 2.236 2h1.764A2.25 2.25 0 0 1 20 6.25V13h-2.26l-.99-1.65a1.75 1.75 0 0 0-3.065.117l-.511 1.022l-1.245-4.233a1.75 1.75 0 0 0-3.244-.289L6.168 13H4V6.25A2.25 2.25 0 0 1 6.25 4h1.764a2.25 2.25 0 0 1 2.236-2m3.5 1.5h-3.5a.75.75 0 0 0 0 1.5h3.5a.75.75 0 0 0 0-1.5m3 13H20v3.25A2.25 2.25 0 0 1 17.75 22H6.25A2.25 2.25 0 0 1 4 19.75V16.5h3.25a1.75 1.75 0 0 0 1.565-.967l1.011-2.022l1.245 4.233a1.75 1.75 0 0 0 3.244.289l1.085-2.17c.33.4.823.637 1.35.637m-5.78-7.962a.75.75 0 0 0-1.39-.123L6.785 14H2.75a.75.75 0 0 0 0 1.5h4.5a.75.75 0 0 0 .67-.415l2.148-4.295l1.963 6.672a.75.75 0 0 0 1.39.123l1.889-3.778l.797 1.329a.75.75 0 0 0 .643.364h4.5a.75.75 0 0 0 0-1.5h-4.075l-1.282-2.136a.75.75 0 0 0-1.314.05l-1.647 3.296z"/></svg> <?= i18n_r(GSPS_SLUG . '/lang_Plugin_Title') ?></h3>
            <p class="gsps-header-subtitle"><?= i18n_r(GSPS_SLUG . '/lang_Plugin_Desc') ?></p>
        </div>
        <div class="gsps-nav-links">
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=dashboard" class="current"><?= i18n_r(GSPS_SLUG . '/lang_Dashboard') ?> <svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle;" width="1.2em" height="1.2em" viewBox="0 0 16 16"><path d="M0 0h16v16H0z" fill="none"/><path fill="currentColor" d="M5.75 8a.75.75 0 1 0 0-1.5a.75.75 0 0 0 0 1.5m.75 1.75a.75.75 0 1 1-1.5 0a.75.75 0 0 1 1.5 0M10.25 8a.75.75 0 1 0 0-1.5a.75.75 0 0 0 0 1.5m-1.5-.75a.75.75 0 1 1-1.5 0a.75.75 0 0 1 1.5 0M8 10.5A.75.75 0 1 0 8 9a.75.75 0 0 0 0 1.5M6.5 1a1.5 1.5 0 0 0-1.415 1H4.5A1.5 1.5 0 0 0 3 3.5v10A1.5 1.5 0 0 0 4.5 15h7a1.5 1.5 0 0 0 1.5-1.5v-10A1.5 1.5 0 0 0 11.5 2h-.585A1.5 1.5 0 0 0 9.5 1zM6 2.5a.5.5 0 0 1 .5-.5h3a.5.5 0 0 1 0 1h-3a.5.5 0 0 1-.5-.5M4.5 3h.585A1.5 1.5 0 0 0 6.5 4h3a1.5 1.5 0 0 0 1.415-1h.585a.5.5 0 0 1 .5.5v10a.5.5 0 0 1-.5.5h-7a.5.5 0 0 1-.5-.5v-10a.5.5 0 0 1 .5-.5"/></svg></a>
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=polls"><?= i18n_r(GSPS_SLUG . '/lang_Polls') ?> <svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle;" width="1.2em" height="1.2em" viewBox="0 0 32 32"><path d="M0 0h32v32H0z" fill="none"/><path fill="currentColor" d="M10.5 12A1.5 1.5 0 0 0 9 13.5v9a1.5 1.5 0 0 0 3 0v-9a1.5 1.5 0 0 0-1.5-1.5m4 3.5a1.5 1.5 0 0 1 3 0v7a1.5 1.5 0 0 1-3 0zm7 2.5a1.5 1.5 0 0 0-1.5 1.5v3a1.5 1.5 0 0 0 3 0v-3a1.5 1.5 0 0 0-1.5-1.5M19 2c1.306 0 2.418.835 2.83 2h1.67A3.5 3.5 0 0 1 27 7.5v19a3.5 3.5 0 0 1-3.5 3.5h-15A3.5 3.5 0 0 1 5 26.5v-19A3.5 3.5 0 0 1 8.5 4h1.67A3 3 0 0 1 13 2zm-6 2a1 1 0 1 0 0 2h6a1 1 0 1 0 0-2zM8.5 6A1.5 1.5 0 0 0 7 7.5v19A1.5 1.5 0 0 0 8.5 28h15a1.5 1.5 0 0 0 1.5-1.5v-19A1.5 1.5 0 0 0 23.5 6h-1.67A3 3 0 0 1 19 8h-6a3 3 0 0 1-2.83-2z"/></svg></a>
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=surveys"><?= i18n_r(GSPS_SLUG . '/lang_Surveys') ?> <svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle;" width="1.2em" height="1.2em" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none"/><path fill="currentColor" d="M8 9.75A.75.75 0 0 1 8.75 9h6.5a.75.75 0 0 1 0 1.5h-6.5A.75.75 0 0 1 8 9.75M9.75 12A1.75 1.75 0 0 0 8 13.75v2.5c0 .966.784 1.75 1.75 1.75h4.5A1.75 1.75 0 0 0 16 16.25v-2.5A1.75 1.75 0 0 0 14.25 12zm-.25 1.75a.25.25 0 0 1 .25-.25h4.5a.25.25 0 0 1 .25.25v2.5a.25.25 0 0 1-.25.25h-4.5a.25.25 0 0 1-.25-.25zM13.75 2a2.25 2.25 0 0 1 2.236 2.002V4h1.764A2.25 2.25 0 0 1 20 6.25v13.5A2.25 2.25 0 0 1 17.75 22H6.25A2.25 2.25 0 0 1 4 19.75V6.25A2.25 2.25 0 0 1 6.25 4h1.764a2.25 2.25 0 0 1 2.236-2zm2.245 2.096L16 4.25q0-.078-.005-.154M13.75 6.5h-3.5c-.78 0-1.467-.397-1.871-1H6.25a.75.75 0 0 0-.75.75v13.5c0 .414.336.75.75.75h11.5a.75.75 0 0 0 .75-.75V6.25a.75.75 0 0 0-.75-.75h-2.129c-.404.603-1.091 1-1.871 1m0-3h-3.5a.75.75 0 0 0 0 1.5h3.5a.75.75 0 0 0 0-1.5"/></svg></a>
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=settings"><?= i18n_r(GSPS_SLUG . '/lang_Settings') ?> <svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle;" width="1.2em" height="1.2em" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none"/><path fill="currentColor" d="M13.75 2a2.25 2.25 0 0 1 2.236 2h1.764A2.25 2.25 0 0 1 20 6.25v5.248a6.5 6.5 0 0 0-1.5-.422V6.25a.75.75 0 0 0-.75-.75h-2.129c-.404.603-1.091 1-1.871 1h-3.5c-.78 0-1.467-.397-1.871-1H6.25a.75.75 0 0 0-.75.75v13.5c0 .414.336.75.75.75h5.482A6.5 6.5 0 0 0 12.81 22H6.25A2.25 2.25 0 0 1 4 19.75V6.25A2.25 2.25 0 0 1 6.25 4h1.764a2.25 2.25 0 0 1 2.236-2zm2.24 2.032L15.986 4zm.005.064L16 4.25q0-.084-.006-.166zM13.75 3.5h-3.5a.75.75 0 0 0 0 1.5h3.5a.75.75 0 0 0 0-1.5m.528 10.476a2 2 0 0 1-1.441 2.496l-.584.144a5.7 5.7 0 0 0 .006 1.807l.54.13a2 2 0 0 1 1.45 2.51l-.187.632c.44.386.94.699 1.484.922l.494-.52a2 2 0 0 1 2.899.001l.498.525a5.3 5.3 0 0 0 1.483-.913l-.198-.686a2 2 0 0 1 1.441-2.496l.584-.144a5.7 5.7 0 0 0-.006-1.808l-.54-.13a2 2 0 0 1-1.45-2.51l.187-.63a5.3 5.3 0 0 0-1.484-.922l-.493.518a2 2 0 0 1-2.9 0l-.498-.525c-.544.22-1.044.53-1.483.912zM17.5 19c-.8 0-1.45-.672-1.45-1.5S16.7 16 17.5 16s1.45.672 1.45 1.5S18.3 19 17.5 19"/></svg></a>
        </div>
    </div>

    <div class="gsps-metrics-grid">
        <div class="gsps-metric-card gsps-colored">
            <span class="gsps-metric-num"><?= count($polls) ?> <svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle;" width="1em" height="1em" viewBox="0 0 32 32"><path d="M0 0h32v32H0z" fill="none"/><path fill="#4172d2" d="M10.5 12A1.5 1.5 0 0 0 9 13.5v9a1.5 1.5 0 0 0 3 0v-9a1.5 1.5 0 0 0-1.5-1.5m4 3.5a1.5 1.5 0 0 1 3 0v7a1.5 1.5 0 0 1-3 0zm7 2.5a1.5 1.5 0 0 0-1.5 1.5v3a1.5 1.5 0 0 0 3 0v-3a1.5 1.5 0 0 0-1.5-1.5M19 2c1.306 0 2.418.835 2.83 2h1.67A3.5 3.5 0 0 1 27 7.5v19a3.5 3.5 0 0 1-3.5 3.5h-15A3.5 3.5 0 0 1 5 26.5v-19A3.5 3.5 0 0 1 8.5 4h1.67A3 3 0 0 1 13 2zm-6 2a1 1 0 1 0 0 2h6a1 1 0 1 0 0-2zM8.5 6A1.5 1.5 0 0 0 7 7.5v19A1.5 1.5 0 0 0 8.5 28h15a1.5 1.5 0 0 0 1.5-1.5v-19A1.5 1.5 0 0 0 23.5 6h-1.67A3 3 0 0 1 19 8h-6a3 3 0 0 1-2.83-2z"/></svg></span>
            <span class="gsps-metric-label"><?= i18n_r(GSPS_SLUG . '/lang_Polls') ?> (<?= $active_polls ?> <?= i18n_r(GSPS_SLUG . '/lang_Status_Active') ?>)</span>
        </div>
        <div class="gsps-metric-card">
            <span class="gsps-metric-num" style="color:#0284c7;"><?= $total_votes ?> </span>
            <span class="gsps-metric-label"><?= i18n_r(GSPS_SLUG . '/lang_Total_Votes') ?> <svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle;" width="1.5em" height="1.5em" viewBox="0 0 14 14"><path d="M0 0h14v14H0z" fill="none"/><g fill="none" fill-rule="evenodd" clip-rule="evenodd"><path fill="#8fbffa" d="M2.108 13.033c3.346.13 6.437.13 9.783 0a1.46 1.46 0 0 0 1.397-1.249a14.8 14.8 0 0 0 0-4.095a1.46 1.46 0 0 0-1.397-1.249a123 123 0 0 0-9.783 0c-.694.027-1.3.535-1.397 1.25a14.8 14.8 0 0 0 0 4.094a1.46 1.46 0 0 0 1.397 1.25"/><path fill="#2859c5" d="M10.864 4.878a37 37 0 0 1-2.944 3.61a.99.99 0 0 1-1.275.154a18 18 0 0 1-2.712-2.21a.99.99 0 0 1-.106-1.28A37 37 0 0 1 6.771 1.54a.99.99 0 0 1 1.275-.154a18 18 0 0 1 2.712 2.211a.99.99 0 0 1 .106 1.28m-7.05 3.97a.625.625 0 0 0 0 1.25h6.373a.625.625 0 1 0 0-1.25z"/></g></svg></span>
        </div>
		
        <div class="gsps-metric-card gsps-colored">
            <span class="gsps-metric-num"><?= count($surveys) ?> <svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle;" width="1em" height="1em" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none"/><path fill="#4172d2" d="M8 9.75A.75.75 0 0 1 8.75 9h6.5a.75.75 0 0 1 0 1.5h-6.5A.75.75 0 0 1 8 9.75M9.75 12A1.75 1.75 0 0 0 8 13.75v2.5c0 .966.784 1.75 1.75 1.75h4.5A1.75 1.75 0 0 0 16 16.25v-2.5A1.75 1.75 0 0 0 14.25 12zm-.25 1.75a.25.25 0 0 1 .25-.25h4.5a.25.25 0 0 1 .25.25v2.5a.25.25 0 0 1-.25.25h-4.5a.25.25 0 0 1-.25-.25zM13.75 2a2.25 2.25 0 0 1 2.236 2.002V4h1.764A2.25 2.25 0 0 1 20 6.25v13.5A2.25 2.25 0 0 1 17.75 22H6.25A2.25 2.25 0 0 1 4 19.75V6.25A2.25 2.25 0 0 1 6.25 4h1.764a2.25 2.25 0 0 1 2.236-2zm2.245 2.096L16 4.25q0-.078-.005-.154M13.75 6.5h-3.5c-.78 0-1.467-.397-1.871-1H6.25a.75.75 0 0 0-.75.75v13.5c0 .414.336.75.75.75h11.5a.75.75 0 0 0 .75-.75V6.25a.75.75 0 0 0-.75-.75h-2.129c-.404.603-1.091 1-1.871 1m0-3h-3.5a.75.75 0 0 0 0 1.5h3.5a.75.75 0 0 0 0-1.5"/></svg></span>
            <span class="gsps-metric-label"><?= i18n_r(GSPS_SLUG . '/lang_Surveys') ?> (<?= $active_surveys ?> <?= i18n_r(GSPS_SLUG . '/lang_Status_Active') ?>)</span>
        </div>
        <div class="gsps-metric-card">
            <span class="gsps-metric-num" style="color:#0284c7;"><?= $total_responses ?></span>
            <span class="gsps-metric-label"><?= i18n_r(GSPS_SLUG . '/lang_Survey_Submissions') ?> <svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle;" width="1.5em" height="1.5em" viewBox="0 0 14 14"><path d="M0 0h14v14H0z" fill="none"/><g fill="none" fill-rule="evenodd" clip-rule="evenodd"><path fill="#8fbffa" d="M2.108 13.033c3.346.13 6.437.13 9.783 0a1.46 1.46 0 0 0 1.397-1.249a14.8 14.8 0 0 0 0-4.095a1.46 1.46 0 0 0-1.397-1.249a123 123 0 0 0-9.783 0c-.694.027-1.3.535-1.397 1.25a14.8 14.8 0 0 0 0 4.094a1.46 1.46 0 0 0 1.397 1.25"/><path fill="#2859c5" d="M10.864 4.878a37 37 0 0 1-2.944 3.61a.99.99 0 0 1-1.275.154a18 18 0 0 1-2.712-2.21a.99.99 0 0 1-.106-1.28A37 37 0 0 1 6.771 1.54a.99.99 0 0 1 1.275-.154a18 18 0 0 1 2.712 2.211a.99.99 0 0 1 .106 1.28m-7.05 3.97a.625.625 0 0 0 0 1.25h6.373a.625.625 0 1 0 0-1.25z"/></g></svg></span>
        </div>
    </div>

    <div class="gsps-card">
        <h4 style="margin-bottom:0.75rem;"><?= i18n_r(GSPS_SLUG . '/lang_Quick_Management') ?></h4>
        <p style="color:var(--gsps-muted);font-size:0.9rem;margin-bottom:1.25rem;">
            <?= i18n_r(GSPS_SLUG . '/lang_QM_Info') ?>
        </p>
        <div style="display:flex;gap:0.75rem;">
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=poll_edit" class="gsps-btn gsps-btn-primary">+ <?= i18n_r(GSPS_SLUG . '/lang_Create_Poll') ?></a>
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=survey_edit" class="gsps-btn gsps-btn-primary">+ <?= i18n_r(GSPS_SLUG . '/lang_Create_Survey') ?></a>
            <!--a href="load.php?id=<?= GSPS_SLUG ?>&view=settings" class="gsps-btn gsps-btn-secondary"><?= i18n_r(GSPS_SLUG . '/lang_Settings') ?></a-->
        </div>
    </div>
</div>