<?php
if (!defined('IN_GS')) { die('You cannot load this page directly.'); }

$db = gsps_get_db();

if (isset($_GET['action']) && isset($_GET['poll_id'])) {
    $action_pid = (int)$_GET['poll_id'];
    $token = $_GET['token'] ?? '';
    
    if (gsps_verify_token($token, 'poll_action_' . $action_pid)) {
        if ($_GET['action'] === 'delete') {
            $stmt = $db->prepare("DELETE FROM gsps_polls WHERE id = :id");
            $stmt->execute([':id' => $action_pid]);
        } elseif ($_GET['action'] === 'close') {
            $stmt = $db->prepare("UPDATE gsps_polls SET status = 'closed', updated = :now WHERE id = :id");
            $stmt->execute([':now' => time(), ':id' => $action_pid]);
        } elseif ($_GET['action'] === 'reopen') {
            $stmt = $db->prepare("UPDATE gsps_polls SET status = 'active', end_time = NULL, updated = :now WHERE id = :id");
            $stmt->execute([':now' => time(), ':id' => $action_pid]);
        }
        echo '<script>window.location.href="load.php?id=' . GSPS_SLUG . '&view=polls";</script>';
        exit;
    }
}

$polls = gsps_get_all_polls();
?>
<link rel="stylesheet" href="<?= GSPS_PLUGIN_URL ?>assets/css/admin.css">

<div id="gsps-app">
    <div class="gsps-header-bar">
        <div>
            <h3><svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle;" width="1.2em" height="1.2em" viewBox="0 0 32 32"><path d="M0 0h32v32H0z" fill="none"/><path fill="#4172d2" d="M10.5 12A1.5 1.5 0 0 0 9 13.5v9a1.5 1.5 0 0 0 3 0v-9a1.5 1.5 0 0 0-1.5-1.5m4 3.5a1.5 1.5 0 0 1 3 0v7a1.5 1.5 0 0 1-3 0zm7 2.5a1.5 1.5 0 0 0-1.5 1.5v3a1.5 1.5 0 0 0 3 0v-3a1.5 1.5 0 0 0-1.5-1.5M19 2c1.306 0 2.418.835 2.83 2h1.67A3.5 3.5 0 0 1 27 7.5v19a3.5 3.5 0 0 1-3.5 3.5h-15A3.5 3.5 0 0 1 5 26.5v-19A3.5 3.5 0 0 1 8.5 4h1.67A3 3 0 0 1 13 2zm-6 2a1 1 0 1 0 0 2h6a1 1 0 1 0 0-2zM8.5 6A1.5 1.5 0 0 0 7 7.5v19A1.5 1.5 0 0 0 8.5 28h15a1.5 1.5 0 0 0 1.5-1.5v-19A1.5 1.5 0 0 0 23.5 6h-1.67A3 3 0 0 1 19 8h-6a3 3 0 0 1-2.83-2z"/></svg> <?= i18n_r(GSPS_SLUG . '/lang_Polls') ?></h3>
            <p class="gsps-header-subtitle"><?= i18n_r(GSPS_SLUG . '/lang_Polls') ?></p>
        </div>
        <div class="gsps-nav-links">
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=dashboard"><?= i18n_r(GSPS_SLUG . '/lang_Dashboard') ?> <svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle;" width="1.2em" height="1.2em" viewBox="0 0 16 16"><path d="M0 0h16v16H0z" fill="none"/><path fill="currentColor" d="M5.75 8a.75.75 0 1 0 0-1.5a.75.75 0 0 0 0 1.5m.75 1.75a.75.75 0 1 1-1.5 0a.75.75 0 0 1 1.5 0M10.25 8a.75.75 0 1 0 0-1.5a.75.75 0 0 0 0 1.5m-1.5-.75a.75.75 0 1 1-1.5 0a.75.75 0 0 1 1.5 0M8 10.5A.75.75 0 1 0 8 9a.75.75 0 0 0 0 1.5M6.5 1a1.5 1.5 0 0 0-1.415 1H4.5A1.5 1.5 0 0 0 3 3.5v10A1.5 1.5 0 0 0 4.5 15h7a1.5 1.5 0 0 0 1.5-1.5v-10A1.5 1.5 0 0 0 11.5 2h-.585A1.5 1.5 0 0 0 9.5 1zM6 2.5a.5.5 0 0 1 .5-.5h3a.5.5 0 0 1 0 1h-3a.5.5 0 0 1-.5-.5M4.5 3h.585A1.5 1.5 0 0 0 6.5 4h3a1.5 1.5 0 0 0 1.415-1h.585a.5.5 0 0 1 .5.5v10a.5.5 0 0 1-.5.5h-7a.5.5 0 0 1-.5-.5v-10a.5.5 0 0 1 .5-.5"/></svg></a>
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=polls" class="current"><?= i18n_r(GSPS_SLUG . '/lang_Polls') ?> <svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle;" width="1.2em" height="1.2em" viewBox="0 0 32 32"><path d="M0 0h32v32H0z" fill="none"/><path fill="currentColor" d="M10.5 12A1.5 1.5 0 0 0 9 13.5v9a1.5 1.5 0 0 0 3 0v-9a1.5 1.5 0 0 0-1.5-1.5m4 3.5a1.5 1.5 0 0 1 3 0v7a1.5 1.5 0 0 1-3 0zm7 2.5a1.5 1.5 0 0 0-1.5 1.5v3a1.5 1.5 0 0 0 3 0v-3a1.5 1.5 0 0 0-1.5-1.5M19 2c1.306 0 2.418.835 2.83 2h1.67A3.5 3.5 0 0 1 27 7.5v19a3.5 3.5 0 0 1-3.5 3.5h-15A3.5 3.5 0 0 1 5 26.5v-19A3.5 3.5 0 0 1 8.5 4h1.67A3 3 0 0 1 13 2zm-6 2a1 1 0 1 0 0 2h6a1 1 0 1 0 0-2zM8.5 6A1.5 1.5 0 0 0 7 7.5v19A1.5 1.5 0 0 0 8.5 28h15a1.5 1.5 0 0 0 1.5-1.5v-19A1.5 1.5 0 0 0 23.5 6h-1.67A3 3 0 0 1 19 8h-6a3 3 0 0 1-2.83-2z"/></svg></a>
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=surveys"><?= i18n_r(GSPS_SLUG . '/lang_Surveys') ?> <svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle;" width="1.2em" height="1.2em" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none"/><path fill="currentColor" d="M8 9.75A.75.75 0 0 1 8.75 9h6.5a.75.75 0 0 1 0 1.5h-6.5A.75.75 0 0 1 8 9.75M9.75 12A1.75 1.75 0 0 0 8 13.75v2.5c0 .966.784 1.75 1.75 1.75h4.5A1.75 1.75 0 0 0 16 16.25v-2.5A1.75 1.75 0 0 0 14.25 12zm-.25 1.75a.25.25 0 0 1 .25-.25h4.5a.25.25 0 0 1 .25.25v2.5a.25.25 0 0 1-.25.25h-4.5a.25.25 0 0 1-.25-.25zM13.75 2a2.25 2.25 0 0 1 2.236 2.002V4h1.764A2.25 2.25 0 0 1 20 6.25v13.5A2.25 2.25 0 0 1 17.75 22H6.25A2.25 2.25 0 0 1 4 19.75V6.25A2.25 2.25 0 0 1 6.25 4h1.764a2.25 2.25 0 0 1 2.236-2zm2.245 2.096L16 4.25q0-.078-.005-.154M13.75 6.5h-3.5c-.78 0-1.467-.397-1.871-1H6.25a.75.75 0 0 0-.75.75v13.5c0 .414.336.75.75.75h11.5a.75.75 0 0 0 .75-.75V6.25a.75.75 0 0 0-.75-.75h-2.129c-.404.603-1.091 1-1.871 1m0-3h-3.5a.75.75 0 0 0 0 1.5h3.5a.75.75 0 0 0 0-1.5"/></svg></a>
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=settings"><?= i18n_r(GSPS_SLUG . '/lang_Settings') ?> <svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle;" width="1.2em" height="1.2em" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none"/><path fill="currentColor" d="M13.75 2a2.25 2.25 0 0 1 2.236 2h1.764A2.25 2.25 0 0 1 20 6.25v5.248a6.5 6.5 0 0 0-1.5-.422V6.25a.75.75 0 0 0-.75-.75h-2.129c-.404.603-1.091 1-1.871 1h-3.5c-.78 0-1.467-.397-1.871-1H6.25a.75.75 0 0 0-.75.75v13.5c0 .414.336.75.75.75h5.482A6.5 6.5 0 0 0 12.81 22H6.25A2.25 2.25 0 0 1 4 19.75V6.25A2.25 2.25 0 0 1 6.25 4h1.764a2.25 2.25 0 0 1 2.236-2zm2.24 2.032L15.986 4zm.005.064L16 4.25q0-.084-.006-.166zM13.75 3.5h-3.5a.75.75 0 0 0 0 1.5h3.5a.75.75 0 0 0 0-1.5m.528 10.476a2 2 0 0 1-1.441 2.496l-.584.144a5.7 5.7 0 0 0 .006 1.807l.54.13a2 2 0 0 1 1.45 2.51l-.187.632c.44.386.94.699 1.484.922l.494-.52a2 2 0 0 1 2.899.001l.498.525a5.3 5.3 0 0 0 1.483-.913l-.198-.686a2 2 0 0 1 1.441-2.496l.584-.144a5.7 5.7 0 0 0-.006-1.808l-.54-.13a2 2 0 0 1-1.45-2.51l.187-.63a5.3 5.3 0 0 0-1.484-.922l-.493.518a2 2 0 0 1-2.9 0l-.498-.525c-.544.22-1.044.53-1.483.912zM17.5 19c-.8 0-1.45-.672-1.45-1.5S16.7 16 17.5 16s1.45.672 1.45 1.5S18.3 19 17.5 19"/></svg></a>
        </div>
    </div>

    <div class="gsps-toolbar">
        <a href="load.php?id=<?= GSPS_SLUG ?>&view=poll_edit" class="gsps-btn gsps-btn-primary">+ <?= i18n_r(GSPS_SLUG . '/lang_Create_Poll') ?></a>
    </div>

    <div class="gsps-card gsps-card-flush">
        <table class="gsps-table">
            <thead>
                <tr>
                    <th style="width:60px;"><?= i18n_r(GSPS_SLUG . '/lang_ID') ?></th>
                    <th><?= i18n_r(GSPS_SLUG . '/lang_Title_Description') ?></th>
                    <th><?= i18n_r(GSPS_SLUG . '/lang_Status') ?></th>
                    <th><?= i18n_r(GSPS_SLUG . '/lang_Votes') ?></th>
                    <th><?= i18n_r(GSPS_SLUG . '/lang_Embed_Code') ?></th>
                    <th><?= i18n_r(GSPS_SLUG . '/lang_Created') ?></th>
                    <th style="text-align:right;"><?= i18n_r(GSPS_SLUG . '/lang_Actions') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($polls)): ?>
                <tr>
                    <td colspan="7" class="gsps-empty-row">
                        <?= i18n_r(GSPS_SLUG . '/lang_No_Polls_Created') ?>
                    </td>
                </tr>
                <?php else: ?>
                    <?php foreach ($polls as $p): 
                        $act_token = gsps_get_token('poll_action_' . $p['id']);
                    ?>
                    <tr>
                        <td><strong>#<?= $p['id'] ?></strong></td>
                        <td>
                            <a class="gsps-row-title" href="load.php?id=<?= GSPS_SLUG ?>&view=poll_edit&poll_id=<?= $p['id'] ?>">
                                <?= htmlspecialchars($p['title']) ?>
                            </a>
                            <?php if (!empty($p['description'])): ?>
                                <div class="gsps-meta-sub"><?= htmlspecialchars(mb_strimwidth($p['description'], 0, 80, '...')) ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="gsps-badge gsps-badge-<?= $p['effective_status'] ?>">
                                <?= i18n_r(GSPS_SLUG . '/lang_Status_' . ucfirst($p['effective_status'])) ?>
                            </span>
                        </td>
                        <td><span class="gsps-count-badge"><?= (int)$p['vote_count'] ?></span></td>
                        <td><code class="gsps-code-pill" title="Click to copy" onclick="gspsCopyCode(this)">{poll:<?= $p['id'] ?>}</code></td>
                        <td><span style="color:#64748b;font-size:0.85rem;"><?= date('Y-m-d', (int)$p['created']) ?></span></td>
                        <td style="text-align:right;">
                            <div class="gsps-btn-group">
                                <a href="load.php?id=<?= GSPS_SLUG ?>&view=results&type=poll&item_id=<?= $p['id'] ?>" class="gsps-btn gsps-btn-secondary gsps-btn-sm"><?= i18n_r(GSPS_SLUG . '/lang_Results') ?></a>
                                <a href="load.php?id=<?= GSPS_SLUG ?>&view=poll_edit&poll_id=<?= $p['id'] ?>" class="gsps-btn gsps-btn-secondary gsps-btn-sm"><?= i18n_r(GSPS_SLUG . '/lang_Edit') ?></a>
                                
                                <?php if ($p['effective_status'] === 'active'): ?>
                                    <a href="load.php?id=<?= GSPS_SLUG ?>&view=polls&action=close&poll_id=<?= $p['id'] ?>&token=<?= $act_token ?>" class="gsps-btn gsps-btn-secondary gsps-btn-sm"><?= i18n_r(GSPS_SLUG . '/lang_Close') ?></a>
                                <?php elseif ($p['effective_status'] === 'closed'): ?>
                                    <a href="load.php?id=<?= GSPS_SLUG ?>&view=polls&action=reopen&poll_id=<?= $p['id'] ?>&token=<?= $act_token ?>" class="gsps-btn gsps-btn-secondary gsps-btn-sm"><?= i18n_r(GSPS_SLUG . '/lang_Reopen') ?></a>
                                <?php endif; ?>

                                <a href="load.php?id=<?= GSPS_SLUG ?>&view=polls&action=delete&poll_id=<?= $p['id'] ?>&token=<?= $act_token ?>" 
                                   class="gsps-btn gsps-btn-danger gsps-btn-sm" 
                                   onclick="return confirm('<?= addslashes(i18n_r(GSPS_SLUG . '/lang_Confirm_Delete')) ?>');">
                                    <?= i18n_r(GSPS_SLUG . '/lang_Delete') ?>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="<?= GSPS_PLUGIN_URL ?>assets/js/admin.js"></script>