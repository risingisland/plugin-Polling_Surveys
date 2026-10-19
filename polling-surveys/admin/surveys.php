<?php
if (!defined('IN_GS')) { die('You cannot load this page directly.'); }

$db = gsps_get_db();

if (isset($_GET['action']) && isset($_GET['survey_id'])) {
    $action_sid = (int)$_GET['survey_id'];
    $token = $_GET['token'] ?? '';
    
    if (gsps_verify_token($token, 'survey_action_' . $action_sid)) {
        if ($_GET['action'] === 'delete') {
            $stmt = $db->prepare("DELETE FROM gsps_surveys WHERE id = :id");
            $stmt->execute([':id' => $action_sid]);
        } elseif ($_GET['action'] === 'close') {
            $stmt = $db->prepare("UPDATE gsps_surveys SET status = 'closed', updated = :now WHERE id = :id");
            $stmt->execute([':now' => time(), ':id' => $action_sid]);
        } elseif ($_GET['action'] === 'reopen') {
            $stmt = $db->prepare("UPDATE gsps_surveys SET status = 'active', end_time = NULL, updated = :now WHERE id = :id");
            $stmt->execute([':now' => time(), ':id' => $action_sid]);
        }
        echo '<script>window.location.href="load.php?id=' . GSPS_SLUG . '&view=surveys";</script>';
        exit;
    }
}

$surveys = gsps_get_all_surveys();
?>
<link rel="stylesheet" href="<?= GSPS_PLUGIN_URL ?>assets/css/admin.css">

<div id="gsps-app">
    <div class="gsps-header-bar">
        <div>
            <h2><?= i18n_r(GSPS_SLUG . '/lang_Plugin_Title') ?></h2>
            <p class="gsps-header-subtitle">Design multi-question surveys, view analytics, and export response spreadsheets.</p>
        </div>
        <div class="gsps-nav-links">
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=dashboard"><?= i18n_r(GSPS_SLUG . '/lang_Dashboard') ?></a>
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=polls"><?= i18n_r(GSPS_SLUG . '/lang_Polls') ?></a>
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=surveys" class="current"><?= i18n_r(GSPS_SLUG . '/lang_Surveys') ?></a>
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=settings"><?= i18n_r(GSPS_SLUG . '/lang_Settings') ?></a>
        </div>
    </div>

    <div class="gsps-toolbar">
        <h3><?= i18n_r(GSPS_SLUG . '/lang_Surveys') ?></h3>
        <a href="load.php?id=<?= GSPS_SLUG ?>&view=survey_edit" class="gsps-btn gsps-btn-primary">+ <?= i18n_r(GSPS_SLUG . '/lang_Create_Survey') ?></a>
    </div>

    <div class="gsps-card gsps-card-flush">
        <div class="gsps-table-responsive">
            <table class="gsps-table">
                <thead>
                    <tr>
                        <th style="width:50px;">ID</th>
                        <th>Survey Title</th>
                        <th>Status</th>
                        <th>Questions</th>
                        <th>Responses</th>
                        <th>Embed Code</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($surveys)): ?>
                    <tr>
                        <td colspan="7" class="gsps-empty-row">
                            No surveys created yet. Click "+ Create Survey" to design your first questionnaire.
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($surveys as $s): 
                            $act_token = gsps_get_token('survey_action_' . $s['id']);
                            $exp_token = gsps_get_token('export_survey_' . $s['id']);
                        ?>
                        <tr>
                            <td><strong>#<?= $s['id'] ?></strong></td>
                            <td>
                                <a class="gsps-row-title" href="load.php?id=<?= GSPS_SLUG ?>&view=survey_edit&survey_id=<?= $s['id'] ?>">
                                    <?= htmlspecialchars($s['title']) ?>
                                </a>
                                <?php if (!empty($s['description'])): ?>
                                    <div class="gsps-meta-sub"><?= htmlspecialchars(mb_strimwidth($s['description'], 0, 70, '...')) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="gsps-badge gsps-badge-<?= $s['effective_status'] ?>">
                                    <?= i18n_r(GSPS_SLUG . '/lang_Status_' . ucfirst($s['effective_status'])) ?>
                                </span>
                            </td>
                            <td><span class="gsps-count-badge"><?= (int)$s['question_count'] ?></span></td>
                            <td><span class="gsps-count-badge" style="background:#e0f2fe;color:#0369a1;"><?= (int)$s['response_count'] ?></span></td>
                            <td><code class="gsps-code-pill" title="Click to copy" onclick="gspsCopyCode(this)">{survey:<?= $s['id'] ?>}</code></td>
                            <td style="text-align:right;">
                                <div class="gsps-btn-group">
                                    <a href="?gsps_action=export_csv&survey_id=<?= $s['id'] ?>&token=<?= $exp_token ?>" class="gsps-btn gsps-btn-secondary gsps-btn-sm" title="Export CSV" style="font-weight:700;">CSV</a>
                                    <a href="load.php?id=<?= GSPS_SLUG ?>&view=results&type=survey&item_id=<?= $s['id'] ?>" class="gsps-btn gsps-btn-secondary gsps-btn-sm"><?= i18n_r(GSPS_SLUG . '/lang_Results') ?></a>
                                    <a href="load.php?id=<?= GSPS_SLUG ?>&view=survey_edit&survey_id=<?= $s['id'] ?>" class="gsps-btn gsps-btn-secondary gsps-btn-sm"><?= i18n_r(GSPS_SLUG . '/lang_Edit_Survey') ?></a>

                                    <?php if ($s['effective_status'] === 'active'): ?>
                                        <a href="load.php?id=<?= GSPS_SLUG ?>&view=surveys&action=close&survey_id=<?= $s['id'] ?>&token=<?= $act_token ?>" class="gsps-btn gsps-btn-secondary gsps-btn-sm"><?= i18n_r(GSPS_SLUG . '/lang_Close') ?></a>
                                    <?php elseif ($s['effective_status'] === 'closed'): ?>
                                        <a href="load.php?id=<?= GSPS_SLUG ?>&view=surveys&action=reopen&survey_id=<?= $s['id'] ?>&token=<?= $act_token ?>" class="gsps-btn gsps-btn-secondary gsps-btn-sm"><?= i18n_r(GSPS_SLUG . '/lang_Reopen') ?></a>
                                    <?php endif; ?>

                                    <a href="load.php?id=<?= GSPS_SLUG ?>&view=surveys&action=delete&survey_id=<?= $s['id'] ?>&token=<?= $act_token ?>" 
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
</div>

<script src="<?= GSPS_PLUGIN_URL ?>assets/js/admin.js"></script>