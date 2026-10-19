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
            <h2><?= i18n_r(GSPS_SLUG . '/lang_Plugin_Title') ?></h2>
            <p class="gsps-header-subtitle">Manage single-choice and multiple-choice voting polls.</p>
        </div>
        <div class="gsps-nav-links">
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=dashboard"><?= i18n_r(GSPS_SLUG . '/lang_Dashboard') ?></a>
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=polls" class="current"><?= i18n_r(GSPS_SLUG . '/lang_Polls') ?></a>
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=surveys"><?= i18n_r(GSPS_SLUG . '/lang_Surveys') ?></a>
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=settings"><?= i18n_r(GSPS_SLUG . '/lang_Settings') ?></a>
        </div>
    </div>

    <div class="gsps-toolbar">
        <h3><?= i18n_r(GSPS_SLUG . '/lang_Polls') ?></h3>
        <a href="load.php?id=<?= GSPS_SLUG ?>&view=poll_edit" class="gsps-btn gsps-btn-primary">+ <?= i18n_r(GSPS_SLUG . '/lang_Create_Poll') ?></a>
    </div>

    <div class="gsps-card gsps-card-flush">
        <table class="gsps-table">
            <thead>
                <tr>
                    <th style="width:60px;">ID</th>
                    <th>Title & Description</th>
                    <th>Status</th>
                    <th>Votes</th>
                    <th>Embed Code</th>
                    <th>Created</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($polls)): ?>
                <tr>
                    <td colspan="7" class="gsps-empty-row">
                        No polls created yet. Click "+ Create Poll" to get started.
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
                                <a href="load.php?id=<?= GSPS_SLUG ?>&view=poll_edit&poll_id=<?= $p['id'] ?>" class="gsps-btn gsps-btn-secondary gsps-btn-sm"><?= i18n_r(GSPS_SLUG . '/lang_Edit_Poll') ?></a>
                                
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