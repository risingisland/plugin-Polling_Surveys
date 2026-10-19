<?php
if (!defined('IN_GS')) { die('You cannot load this page directly.'); }

$type = isset($_GET['type']) ? trim($_GET['type']) : 'poll';
$item_id = isset($_GET['item_id']) ? (int)$_GET['item_id'] : 0;
$db = gsps_get_db();
?>
<link rel="stylesheet" href="<?= GSPS_PLUGIN_URL ?>assets/css/admin.css">

<div id="gsps-app">
    <div class="gsps-header-bar">
        <div>
            <h3><svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle" width="1.2em" height="1.2em" viewBox="0 0 20 20"><path d="M0 0h20v20H0z" fill="none"/><path fill="#4172d2" d="M12.854 9.854a.5.5 0 0 0-.708-.708L9 12.293l-1.146-1.147a.5.5 0 0 0-.708.708l1.5 1.5a.5.5 0 0 0 .708 0zM8.5 2a1.5 1.5 0 0 0-1.415 1H5.5A1.5 1.5 0 0 0 4 4.5v12A1.5 1.5 0 0 0 5.5 18h9a1.5 1.5 0 0 0 1.5-1.5v-12A1.5 1.5 0 0 0 14.5 3h-1.585A1.5 1.5 0 0 0 11.5 2zM8 3.5a.5.5 0 0 1 .5-.5h3a.5.5 0 0 1 0 1h-3a.5.5 0 0 1-.5-.5M5.5 4h1.585A1.5 1.5 0 0 0 8.5 5h3a1.5 1.5 0 0 0 1.415-1H14.5a.5.5 0 0 1 .5.5v12a.5.5 0 0 1-.5.5h-9a.5.5 0 0 1-.5-.5v-12a.5.5 0 0 1 .5-.5"/></svg> <?= i18n_r(GSPS_SLUG . '/lang_Results') ?></h3>
            <p class="gsps-header-subtitle">Analytics, response summaries, and live data telemetry.</p>
        </div>
        <div class="gsps-nav-links">
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=dashboard"><?= i18n_r(GSPS_SLUG . '/lang_Dashboard') ?></a>
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=polls" <?= $type === 'poll' ? 'class="current"' : '' ?>><?= i18n_r(GSPS_SLUG . '/lang_Polls') ?></a>
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=surveys" <?= $type === 'survey' ? 'class="current"' : '' ?>><?= i18n_r(GSPS_SLUG . '/lang_Surveys') ?></a>
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=settings"><?= i18n_r(GSPS_SLUG . '/lang_Settings') ?></a>
        </div>
    </div>

    <?php if ($type === 'poll'): 
        $poll = gsps_get_poll($item_id);
        if (!$poll):
            echo '<div class="gsps-card" style="color:#b91c1c;background:#fef2f2;border-color:#fca5a5;">Requested poll not found or has been removed.</div>';
        else:
            $total_votes = array_sum(array_column($poll['options'], 'votes'));
    ?>
        <div class="gsps-card" style="margin-bottom: 1.25rem;">
            <div class="gsps-toolbar" style="margin-bottom:0;">
                <div>
                    <div style="display:flex;align-items:center;gap:10px;">
                        <h3 style="margin:0;"><?= htmlspecialchars($poll['title']) ?></h3>
                        <span class="gsps-badge gsps-badge-<?= $poll['effective_status'] ?>"><?= ucfirst($poll['effective_status']) ?></span>
                    </div>
                    <div class="gsps-meta-sub" style="margin-top:6px;">
                        Total Votes: <strong><?= $total_votes ?></strong> &bull; Poll ID: <code>#<?= $poll['id'] ?></code> &bull; Embed Code: <code class="gsps-code-pill" onclick="gspsCopyCode(this)">{poll:<?= $poll['id'] ?>}</code>
                    </div>
                </div>
                <div style="display:flex;gap:6px;">
                    <a href="load.php?id=<?= GSPS_SLUG ?>&view=poll_edit&poll_id=<?= $poll['id'] ?>" class="gsps-btn gsps-btn-secondary gsps-btn-sm"><?= i18n_r(GSPS_SLUG . '/lang_Edit_Poll') ?></a>
                    <a href="load.php?id=<?= GSPS_SLUG ?>&view=polls" class="gsps-btn gsps-btn-secondary gsps-btn-sm">Back to Polls</a>
                </div>
            </div>
        </div>

        <div class="gsps-card">
            <h4 style="margin-top:0;margin-bottom:1.25rem;">Voting Distribution</h4>
            <div class="gsps-results-stack">
                <?php foreach ($poll['options'] as $opt): 
                    $pct = ($total_votes > 0) ? round(($opt['votes'] / $total_votes) * 100, 1) : 0;
                ?>
                <div class="gsps-result-item">
                    <div class="gsps-result-label-row">
                        <span class="gsps-result-name"><?= htmlspecialchars($opt['option_text']) ?></span>
                        <span class="gsps-result-stats"><strong><?= $opt['votes'] ?></strong> votes <span class="gsps-pct-tag"><?= $pct ?>%</span></span>
                    </div>
                    <div class="gsps-progress-bar">
                        <div class="gsps-progress-fill" style="width: <?= $pct ?>%;"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php elseif ($type === 'survey'): 
        $survey = gsps_get_survey($item_id);
        if (!$survey):
            echo '<div class="gsps-card" style="color:#b91c1c;background:#fef2f2;border-color:#fca5a5;">Requested survey not found or has been removed.</div>';
        else:
            $total_resp = (int)$db->query("SELECT COUNT(*) FROM gsps_survey_responses WHERE survey_id = {$survey['id']}")->fetchColumn();
            $exp_token = gsps_get_token('export_survey_' . $survey['id']);
    ?>
        <div class="gsps-card" style="margin-bottom: 1.25rem;">
            <div class="gsps-toolbar" style="margin-bottom:0;">
                <div>
                    <div style="display:flex;align-items:center;gap:10px;">
                        <h3 style="margin:0;"><?= htmlspecialchars($survey['title']) ?></h3>
                        <span class="gsps-badge gsps-badge-<?= $survey['effective_status'] ?>"><?= ucfirst($survey['effective_status']) ?></span>
                    </div>
                    <div class="gsps-meta-sub" style="margin-top:6px;">
                        Total Submissions: <strong><?= $total_resp ?></strong> &bull; Questions: <strong><?= count($survey['questions']) ?></strong> &bull; Embed: <code class="gsps-code-pill" onclick="gspsCopyCode(this)">{survey:<?= $survey['id'] ?>}</code>
                    </div>
                </div>
                <div style="display:flex;gap:6px;">
                    <a href="?gsps_action=export_csv&survey_id=<?= $survey['id'] ?>&token=<?= $exp_token ?>" class="gsps-btn gsps-btn-primary gsps-btn-sm">Export CSV</a>
                    <a href="load.php?id=<?= GSPS_SLUG ?>&view=survey_edit&survey_id=<?= $survey['id'] ?>" class="gsps-btn gsps-btn-secondary gsps-btn-sm"><?= i18n_r(GSPS_SLUG . '/lang_Edit_Survey') ?></a>
                    <a href="load.php?id=<?= GSPS_SLUG ?>&view=surveys" class="gsps-btn gsps-btn-secondary gsps-btn-sm">Back to Surveys</a>
                </div>
            </div>
        </div>

        <?php if (empty($survey['questions'])): ?>
            <div class="gsps-card" style="text-align:center;color:#64748b;padding:30px;">
                No questions have been configured for this survey.
            </div>
        <?php else: ?>
            <?php foreach ($survey['questions'] as $q_idx => $q): ?>
                <div class="gsps-card" style="margin-bottom:1.15rem;">
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:1rem;">
                        <div>
                            <h4 style="margin:0;font-size:1.02rem;">
                                <span style="color:#0284c7;margin-right:4px;">#<?= $q_idx + 1 ?>.</span> <?= htmlspecialchars($q['question_text']) ?>
                            </h4>
                            <?php if (!empty($q['help_text'])): ?>
                                <p style="margin:4px 0 0 0;font-size:0.83rem;color:#64748b;"><?= htmlspecialchars($q['help_text']) ?></p>
                            <?php endif; ?>
                        </div>
                        <span class="gsps-badge" style="background:#f1f5f9;color:#475569;border:1px solid #e2e8f0;"><?= htmlspecialchars($q['question_type']) ?></span>
                    </div>

                    <?php if (in_array($q['question_type'], ['radio', 'checkbox', 'select'])): 
                        $opts = $db->query("SELECT o.id, o.option_text, 
                            (SELECT COUNT(*) FROM gsps_response_answers a WHERE a.question_id = {$q['id']} AND a.option_id = o.id) as opt_count 
                            FROM gsps_question_options o WHERE o.question_id = {$q['id']} ORDER BY o.sort_order ASC")->fetchAll();
                        $q_total = array_sum(array_column($opts, 'opt_count'));
                    ?>
                        <div class="gsps-results-stack">
                            <?php foreach ($opts as $o): 
                                $pct = ($q_total > 0) ? round(($o['opt_count'] / $q_total) * 100, 1) : 0;
                            ?>
                            <div class="gsps-result-item">
                                <div class="gsps-result-label-row">
                                    <span class="gsps-result-name"><?= htmlspecialchars($o['option_text']) ?></span>
                                    <span class="gsps-result-stats"><strong><?= $o['opt_count'] ?></strong> selections <span class="gsps-pct-tag"><?= $pct ?>%</span></span>
                                </div>
                                <div class="gsps-progress-bar">
                                    <div class="gsps-progress-fill" style="width: <?= $pct ?>%;"></div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>

                    <?php elseif (in_array($q['question_type'], ['rating', 'star', 'linear_scale', 'numeric'])): 
                        $num_stats = $db->query("SELECT AVG(numeric_val) as avg_val, MIN(numeric_val) as min_val, MAX(numeric_val) as max_val, COUNT(*) as cnt 
                            FROM gsps_response_answers WHERE question_id = {$q['id']} AND numeric_val IS NOT NULL")->fetch();
                    ?>
                        <div class="gsps-metrics-grid" style="margin-top:0.5rem;grid-template-columns: repeat(3, 1fr);">
                            <div class="gsps-metric-card">
                                <span class="gsps-metric-num" style="color:#0284c7;"><?= round((float)$num_stats['avg_val'], 2) ?></span>
                                <span class="gsps-metric-label">Average Score</span>
                            </div>
                            <div class="gsps-metric-card">
                                <span class="gsps-metric-num"><?= $num_stats['min_val'] !== null ? $num_stats['min_val'] : 0 ?></span>
                                <span class="gsps-metric-label">Lowest Value</span>
                            </div>
                            <div class="gsps-metric-card">
                                <span class="gsps-metric-num"><?= $num_stats['max_val'] !== null ? $num_stats['max_val'] : 0 ?></span>
                                <span class="gsps-metric-label">Highest Value</span>
                            </div>
                        </div>

                    <?php else: 
                        $text_answers = $db->query("SELECT text_val FROM gsps_response_answers WHERE question_id = {$q['id']} AND text_val != '' ORDER BY id DESC LIMIT 10")->fetchAll();
                    ?>
                        <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:6px;padding:12px;">
                            <div style="font-size:0.83rem;font-weight:600;color:#64748b;margin-bottom:8px;">Recent Submissions (Showing up to 10):</div>
                            <ul class="gsps-text-answers-list">
                                <?php if (empty($text_answers)): ?>
                                    <li style="color:#94a3b8;font-style:italic;">No text entries submitted yet.</li>
                                <?php else: ?>
                                    <?php foreach ($text_answers as $ans): ?>
                                        <li><?= htmlspecialchars($ans['text_val']) ?></li>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    <?php endif; ?>
    <?php endif; ?>
</div>

<script src="<?= GSPS_PLUGIN_URL ?>assets/js/admin.js"></script>