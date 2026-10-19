<?php
if (!defined('IN_GS')) { die('You cannot load this page directly.'); }

$poll_id = isset($_GET['poll_id']) ? (int)$_GET['poll_id'] : (isset($_POST['poll_id']) ? (int)$_POST['poll_id'] : 0);
$db = gsps_get_db();
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_poll'])) {
    $token = $_POST['gsps_token'] ?? '';
    
    if (!gsps_verify_token($token, 'gsps_save_poll')) {
        $error = i18n_r(GSPS_SLUG . '/lang_Err_Invalid_Security_Token');
    } else {
        $title = trim(strip_tags($_POST['title'] ?? ''));
        $description = trim($_POST['description'] ?? '');
        $status = in_array($_POST['status'] ?? '', ['draft', 'active', 'closed', 'archived']) ? $_POST['status'] : 'draft';
        $allow_multiple = !empty($_POST['allow_multiple']) ? 1 : 0;
        $max_choices = max(1, (int)($_POST['max_choices'] ?? 1));
        $restrict_mode = in_array($_POST['restrict_mode'] ?? '', ['cookie', 'ip', 'session', 'none']) ? $_POST['restrict_mode'] : 'cookie';
        $results_visibility = in_array($_POST['results_visibility'] ?? '', ['after_vote', 'public', 'after_close']) ? $_POST['results_visibility'] : 'after_vote';
        $start_time = !empty($_POST['start_time']) ? strtotime($_POST['start_time']) : null;
        $end_time = !empty($_POST['end_time']) ? strtotime($_POST['end_time']) : null;
        $msg_before = trim(strip_tags($_POST['msg_before'] ?? ''));
        $msg_after = trim(strip_tags($_POST['msg_after'] ?? ''));

        $options = $_POST['options'] ?? [];
        $clean_options = [];
        foreach ($options as $opt_text) {
            $t = trim(strip_tags($opt_text));
            if ($t !== '') {
                $clean_options[] = $t;
            }
        }

        if ($title === '') {
            $error = 'Poll title is required.';
        } elseif (count($clean_options) < 2) {
            $error = 'At least two answer options are required.';
        } elseif ($start_time !== null && $end_time !== null && $end_time <= $start_time) {
            $error = 'End date/time must be strictly after the start date/time.';
        } else {
            try {
                $db->beginTransaction();
                $now = time();

                if ($poll_id > 0) {
                    $stmt = $db->prepare("UPDATE gsps_polls SET 
                        title = :t, description = :d, status = :st, allow_multiple = :am, max_choices = :mc, 
                        restrict_mode = :rm, results_visibility = :rv, start_time = :s_time, end_time = :e_time, 
                        msg_before = :mb, msg_after = :ma, updated = :now WHERE id = :id");
                    $stmt->execute([
                        ':t' => $title, ':d' => $description, ':st' => $status, ':am' => $allow_multiple,
                        ':mc' => $max_choices, ':rm' => $restrict_mode, ':rv' => $results_visibility,
                        ':s_time' => $start_time, ':e_time' => $end_time, ':mb' => $msg_before,
                        ':ma' => $msg_after, ':now' => $now, ':id' => $poll_id
                    ]);
                } else {
                    $stmt = $db->prepare("INSERT INTO gsps_polls 
                        (title, description, status, allow_multiple, max_choices, restrict_mode, results_visibility, start_time, end_time, msg_before, msg_after, created, updated) 
                        VALUES (:t, :d, :st, :am, :mc, :rm, :rv, :s_time, :e_time, :mb, :ma, :now, :now)");
                    $stmt->execute([
                        ':t' => $title, ':d' => $description, ':st' => $status, ':am' => $allow_multiple,
                        ':mc' => $max_choices, ':rm' => $restrict_mode, ':rv' => $results_visibility,
                        ':s_time' => $start_time, ':e_time' => $end_time, ':mb' => $msg_before,
                        ':ma' => $msg_after, ':now' => $now
                    ]);
                    $poll_id = (int)$db->lastInsertId();
                }

                $db->prepare("DELETE FROM gsps_poll_options WHERE poll_id = :pid")->execute([':pid' => $poll_id]);
                $ins_opt = $db->prepare("INSERT INTO gsps_poll_options (poll_id, option_text, sort_order) VALUES (:pid, :txt, :so)");
                foreach ($clean_options as $idx => $opt_val) {
                    $ins_opt->execute([':pid' => $poll_id, ':txt' => $opt_val, ':so' => $idx]);
                }

                $db->commit();
                echo '<script>window.location.href="load.php?id=' . GSPS_SLUG . '&view=polls";</script>';
                exit;
            } catch (\Throwable $e) {
                if ($db->inTransaction()) { $db->rollBack(); }
                $error = 'Database error: ' . $e->getMessage();
            }
        }
    }
}

$poll = $poll_id > 0 ? gsps_get_poll($poll_id) : [
    'title' => '',
    'description' => '',
    'status' => 'active',
    'allow_multiple' => 0,
    'max_choices' => 1,
    'restrict_mode' => 'cookie',
    'results_visibility' => 'after_vote',
    'start_time' => null,
    'end_time' => null,
    'msg_before' => '',
    'msg_after' => '',
    'options' => [
        ['option_text' => ''],
        ['option_text' => '']
    ]
];
?>
<link rel="stylesheet" href="<?= GSPS_PLUGIN_URL ?>assets/css/admin.css">

<div id="gsps-app">
    <div class="gsps-header-bar">
        <div>
            <h2><?= i18n_r(GSPS_SLUG . '/lang_Plugin_Title') ?></h2>
            <p class="gsps-header-subtitle">Create and configure voting polls with instant results reporting.</p>
        </div>
        <div class="gsps-nav-links">
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=dashboard"><?= i18n_r(GSPS_SLUG . '/lang_Dashboard') ?></a>
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=polls" class="current"><?= i18n_r(GSPS_SLUG . '/lang_Polls') ?></a>
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=surveys"><?= i18n_r(GSPS_SLUG . '/lang_Surveys') ?></a>
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=settings"><?= i18n_r(GSPS_SLUG . '/lang_Settings') ?></a>
        </div>
    </div>

    <div class="gsps-toolbar">
        <h3><?= $poll_id > 0 ? i18n_r(GSPS_SLUG . '/lang_Edit_Poll') : i18n_r(GSPS_SLUG . '/lang_Create_Poll') ?></h3>
        <a href="load.php?id=<?= GSPS_SLUG ?>&view=polls" class="gsps-btn gsps-btn-secondary"><?= i18n_r(GSPS_SLUG . '/lang_Cancel') ?></a>
    </div>

    <?php if ($error): ?>
        <div style="background:#fee2e2;border:1px solid #ef4444;border-radius:6px;padding:12px 16px;color:#991b1b;margin-bottom:1.5rem;font-weight:500;">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="load.php?id=<?= GSPS_SLUG ?>&view=poll_edit<?= $poll_id ? '&poll_id=' . $poll_id : '' ?>">
        <input type="hidden" name="poll_id" value="<?= $poll_id ?>">
        <input type="hidden" name="gsps_token" value="<?= gsps_get_token('gsps_save_poll') ?>">

        <div class="gsps-form-grid">
            <div class="gsps-col-main">
                <div class="gsps-card">
                    <div class="gsps-field">
                        <label>Poll Title *</label>
                        <input type="text" name="title" class="gsps-input" value="<?= htmlspecialchars($poll['title']) ?>" placeholder="e.g. What is your favorite feature?" required>
                    </div>

                    <div class="gsps-field">
                        <label>Description / Intro (Optional)</label>
                        <textarea name="description" class="gsps-textarea" rows="3" placeholder="Brief context for voters..."><?= htmlspecialchars($poll['description']) ?></textarea>
                    </div>

                    <div class="gsps-field" style="margin-top:1.5rem;">
                        <label>Poll Options (Minimum 2) *</label>
                        <div id="gsps-poll-options-box">
                            <?php foreach ($poll['options'] as $idx => $opt): ?>
                            <div class="gsps-option-row">
                                <span class="gsps-drag-handle">&#9776;</span>
                                <input type="text" name="options[]" class="gsps-input" value="<?= htmlspecialchars($opt['option_text']) ?>" placeholder="Option text" required style="flex:1;">
                                <button type="button" class="gsps-btn gsps-btn-danger gsps-btn-sm" onclick="gspsRemoveOptionRow(this)">&times;</button>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <button type="button" class="gsps-btn gsps-btn-secondary gsps-btn-sm" onclick="gspsAddOptionRow()" style="margin-top:8px;">+ Add Option</button>
                    </div>

                    <div class="gsps-field-row" style="margin-top:1.5rem;">
                        <div class="gsps-field" style="flex:1;">
                            <label>Message Before Opening (Scheduled)</label>
                            <input type="text" name="msg_before" class="gsps-input" value="<?= htmlspecialchars($poll['msg_before']) ?>" placeholder="e.g. Voting begins shortly.">
                        </div>
                        <div class="gsps-field" style="flex:1;">
                            <label>Message After Closing</label>
                            <input type="text" name="msg_after" class="gsps-input" value="<?= htmlspecialchars($poll['msg_after']) ?>" placeholder="e.g. This poll is now closed.">
                        </div>
                    </div>
                </div>
            </div>

            <div class="gsps-col-side">
                <div class="gsps-panel">
                    <h4 style="margin-bottom:1rem;">Configuration</h4>
                    
                    <div class="gsps-field">
                        <label>Publication Status</label>
                        <select name="status" class="gsps-select">
                            <option value="active" <?= $poll['status'] === 'active' ? 'selected' : '' ?>><?= i18n_r(GSPS_SLUG . '/lang_Status_Active') ?></option>
                            <option value="draft" <?= $poll['status'] === 'draft' ? 'selected' : '' ?>><?= i18n_r(GSPS_SLUG . '/lang_Status_Draft') ?></option>
                            <option value="closed" <?= $poll['status'] === 'closed' ? 'selected' : '' ?>><?= i18n_r(GSPS_SLUG . '/lang_Status_Closed') ?></option>
                            <option value="archived" <?= $poll['status'] === 'archived' ? 'selected' : '' ?>><?= i18n_r(GSPS_SLUG . '/lang_Status_Archived') ?></option>
                        </select>
                    </div>

                    <div class="gsps-field">
                        <label>Voting Restriction</label>
                        <select name="restrict_mode" class="gsps-select">
                            <option value="cookie" <?= $poll['restrict_mode'] === 'cookie' ? 'selected' : '' ?>>Browser Cookie (Recommended)</option>
                            <option value="ip" <?= $poll['restrict_mode'] === 'ip' ? 'selected' : '' ?>>Salted IP Hash</option>
                            <option value="session" <?= $poll['restrict_mode'] === 'session' ? 'selected' : '' ?>>Browser Session Only</option>
                            <option value="none" <?= $poll['restrict_mode'] === 'none' ? 'selected' : '' ?>>None (Unlimited Votes)</option>
                        </select>
                    </div>

                    <div class="gsps-field">
                        <label>Results Visibility</label>
                        <select name="results_visibility" class="gsps-select">
                            <option value="after_vote" <?= $poll['results_visibility'] === 'after_vote' ? 'selected' : '' ?>>Visible After Voting</option>
                            <option value="public" <?= $poll['results_visibility'] === 'public' ? 'selected' : '' ?>>Always Publicly Visible</option>
                            <option value="after_close" <?= $poll['results_visibility'] === 'after_close' ? 'selected' : '' ?>>Only After Poll Closes</option>
                        </select>
                    </div>

                    <div class="gsps-field">
                        <label class="gsps-checkbox-label">
                            <input type="checkbox" name="allow_multiple" id="gsps-allow-multiple" value="1" <?= $poll['allow_multiple'] ? 'checked' : '' ?> onchange="document.getElementById('gsps-max-choices-wrap').style.display = this.checked ? 'block' : 'none';">
                            Allow Multiple Choices
                        </label>
                    </div>

                    <div class="gsps-field" id="gsps-max-choices-wrap" style="<?= $poll['allow_multiple'] ? '' : 'display:none;' ?>">
                        <label>Max Selectable Choices</label>
                        <input type="number" name="max_choices" class="gsps-input" min="1" max="50" value="<?= (int)$poll['max_choices'] ?>">
                    </div>

                    <hr style="border:0;border-top:1px solid #e2e8f0;margin:1.25rem 0;">

                    <h4 style="margin-bottom:1rem;">Scheduling (UTC)</h4>
                    <div class="gsps-field">
                        <label>Start Date/Time (Optional)</label>
                        <input type="datetime-local" name="start_time" class="gsps-input" value="<?= $poll['start_time'] ? date('Y-m-d\TH:i', (int)$poll['start_time']) : '' ?>">
                    </div>

                    <div class="gsps-field">
                        <label>End Date/Time (Optional)</label>
                        <input type="datetime-local" name="end_time" class="gsps-input" value="<?= $poll['end_time'] ? date('Y-m-d\TH:i', (int)$poll['end_time']) : '' ?>">
                    </div>

                    <div style="margin-top:1.5rem;">
                        <input type="submit" name="save_poll" class="gsps-btn gsps-btn-primary" value="<?= i18n_r(GSPS_SLUG . '/lang_Save') ?>" style="width:100%;">
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script src="<?= GSPS_PLUGIN_URL ?>assets/js/admin.js"></script>