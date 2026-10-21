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
            <h3><svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle;" width="1.2em" height="1.2em" viewBox="0 0 32 32"><path d="M0 0h32v32H0z" fill="none"/><path fill="#4172d2" d="M10.5 12A1.5 1.5 0 0 0 9 13.5v9a1.5 1.5 0 0 0 3 0v-9a1.5 1.5 0 0 0-1.5-1.5m4 3.5a1.5 1.5 0 0 1 3 0v7a1.5 1.5 0 0 1-3 0zm7 2.5a1.5 1.5 0 0 0-1.5 1.5v3a1.5 1.5 0 0 0 3 0v-3a1.5 1.5 0 0 0-1.5-1.5M19 2c1.306 0 2.418.835 2.83 2h1.67A3.5 3.5 0 0 1 27 7.5v19a3.5 3.5 0 0 1-3.5 3.5h-15A3.5 3.5 0 0 1 5 26.5v-19A3.5 3.5 0 0 1 8.5 4h1.67A3 3 0 0 1 13 2zm-6 2a1 1 0 1 0 0 2h6a1 1 0 1 0 0-2zM8.5 6A1.5 1.5 0 0 0 7 7.5v19A1.5 1.5 0 0 0 8.5 28h15a1.5 1.5 0 0 0 1.5-1.5v-19A1.5 1.5 0 0 0 23.5 6h-1.67A3 3 0 0 1 19 8h-6a3 3 0 0 1-2.83-2z"/></svg> <?= $poll_id > 0 ? i18n_r(GSPS_SLUG . '/lang_Polls_Edit') : i18n_r(GSPS_SLUG . '/lang_Create_Poll') ?></h3>
            <p class="gsps-header-subtitle"><?= i18n_r(GSPS_SLUG . '/lang_Edit_Poll_Desc') ?></p>
        </div>
        <div class="gsps-nav-links">
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=dashboard"><?= i18n_r(GSPS_SLUG . '/lang_Dashboard') ?> <svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle;" width="1.2em" height="1.2em" viewBox="0 0 16 16"><path d="M0 0h16v16H0z" fill="none"/><path fill="currentColor" d="M5.75 8a.75.75 0 1 0 0-1.5a.75.75 0 0 0 0 1.5m.75 1.75a.75.75 0 1 1-1.5 0a.75.75 0 0 1 1.5 0M10.25 8a.75.75 0 1 0 0-1.5a.75.75 0 0 0 0 1.5m-1.5-.75a.75.75 0 1 1-1.5 0a.75.75 0 0 1 1.5 0M8 10.5A.75.75 0 1 0 8 9a.75.75 0 0 0 0 1.5M6.5 1a1.5 1.5 0 0 0-1.415 1H4.5A1.5 1.5 0 0 0 3 3.5v10A1.5 1.5 0 0 0 4.5 15h7a1.5 1.5 0 0 0 1.5-1.5v-10A1.5 1.5 0 0 0 11.5 2h-.585A1.5 1.5 0 0 0 9.5 1zM6 2.5a.5.5 0 0 1 .5-.5h3a.5.5 0 0 1 0 1h-3a.5.5 0 0 1-.5-.5M4.5 3h.585A1.5 1.5 0 0 0 6.5 4h3a1.5 1.5 0 0 0 1.415-1h.585a.5.5 0 0 1 .5.5v10a.5.5 0 0 1-.5.5h-7a.5.5 0 0 1-.5-.5v-10a.5.5 0 0 1 .5-.5"/></svg></a>
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=polls" class="current"><?= i18n_r(GSPS_SLUG . '/lang_Polls') ?> <svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle;" width="1.2em" height="1.2em" viewBox="0 0 32 32"><path d="M0 0h32v32H0z" fill="none"/><path fill="currentColor" d="M10.5 12A1.5 1.5 0 0 0 9 13.5v9a1.5 1.5 0 0 0 3 0v-9a1.5 1.5 0 0 0-1.5-1.5m4 3.5a1.5 1.5 0 0 1 3 0v7a1.5 1.5 0 0 1-3 0zm7 2.5a1.5 1.5 0 0 0-1.5 1.5v3a1.5 1.5 0 0 0 3 0v-3a1.5 1.5 0 0 0-1.5-1.5M19 2c1.306 0 2.418.835 2.83 2h1.67A3.5 3.5 0 0 1 27 7.5v19a3.5 3.5 0 0 1-3.5 3.5h-15A3.5 3.5 0 0 1 5 26.5v-19A3.5 3.5 0 0 1 8.5 4h1.67A3 3 0 0 1 13 2zm-6 2a1 1 0 1 0 0 2h6a1 1 0 1 0 0-2zM8.5 6A1.5 1.5 0 0 0 7 7.5v19A1.5 1.5 0 0 0 8.5 28h15a1.5 1.5 0 0 0 1.5-1.5v-19A1.5 1.5 0 0 0 23.5 6h-1.67A3 3 0 0 1 19 8h-6a3 3 0 0 1-2.83-2z"/></svg></a>
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=surveys"><?= i18n_r(GSPS_SLUG . '/lang_Surveys') ?> <svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle;" width="1.2em" height="1.2em" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none"/><path fill="currentColor" d="M8 9.75A.75.75 0 0 1 8.75 9h6.5a.75.75 0 0 1 0 1.5h-6.5A.75.75 0 0 1 8 9.75M9.75 12A1.75 1.75 0 0 0 8 13.75v2.5c0 .966.784 1.75 1.75 1.75h4.5A1.75 1.75 0 0 0 16 16.25v-2.5A1.75 1.75 0 0 0 14.25 12zm-.25 1.75a.25.25 0 0 1 .25-.25h4.5a.25.25 0 0 1 .25.25v2.5a.25.25 0 0 1-.25.25h-4.5a.25.25 0 0 1-.25-.25zM13.75 2a2.25 2.25 0 0 1 2.236 2.002V4h1.764A2.25 2.25 0 0 1 20 6.25v13.5A2.25 2.25 0 0 1 17.75 22H6.25A2.25 2.25 0 0 1 4 19.75V6.25A2.25 2.25 0 0 1 6.25 4h1.764a2.25 2.25 0 0 1 2.236-2zm2.245 2.096L16 4.25q0-.078-.005-.154M13.75 6.5h-3.5c-.78 0-1.467-.397-1.871-1H6.25a.75.75 0 0 0-.75.75v13.5c0 .414.336.75.75.75h11.5a.75.75 0 0 0 .75-.75V6.25a.75.75 0 0 0-.75-.75h-2.129c-.404.603-1.091 1-1.871 1m0-3h-3.5a.75.75 0 0 0 0 1.5h3.5a.75.75 0 0 0 0-1.5"/></svg></a>
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=settings"><?= i18n_r(GSPS_SLUG . '/lang_Settings') ?> <svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle;" width="1.2em" height="1.2em" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none"/><path fill="currentColor" d="M13.75 2a2.25 2.25 0 0 1 2.236 2h1.764A2.25 2.25 0 0 1 20 6.25v5.248a6.5 6.5 0 0 0-1.5-.422V6.25a.75.75 0 0 0-.75-.75h-2.129c-.404.603-1.091 1-1.871 1h-3.5c-.78 0-1.467-.397-1.871-1H6.25a.75.75 0 0 0-.75.75v13.5c0 .414.336.75.75.75h5.482A6.5 6.5 0 0 0 12.81 22H6.25A2.25 2.25 0 0 1 4 19.75V6.25A2.25 2.25 0 0 1 6.25 4h1.764a2.25 2.25 0 0 1 2.236-2zm2.24 2.032L15.986 4zm.005.064L16 4.25q0-.084-.006-.166zM13.75 3.5h-3.5a.75.75 0 0 0 0 1.5h3.5a.75.75 0 0 0 0-1.5m.528 10.476a2 2 0 0 1-1.441 2.496l-.584.144a5.7 5.7 0 0 0 .006 1.807l.54.13a2 2 0 0 1 1.45 2.51l-.187.632c.44.386.94.699 1.484.922l.494-.52a2 2 0 0 1 2.899.001l.498.525a5.3 5.3 0 0 0 1.483-.913l-.198-.686a2 2 0 0 1 1.441-2.496l.584-.144a5.7 5.7 0 0 0-.006-1.808l-.54-.13a2 2 0 0 1-1.45-2.51l.187-.63a5.3 5.3 0 0 0-1.484-.922l-.493.518a2 2 0 0 1-2.9 0l-.498-.525c-.544.22-1.044.53-1.483.912zM17.5 19c-.8 0-1.45-.672-1.45-1.5S16.7 16 17.5 16s1.45.672 1.45 1.5S18.3 19 17.5 19"/></svg></a>
        </div>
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
                        <label><?= i18n_r(GSPS_SLUG . '/lang_Poll_Title') ?> *</label>
                        <input type="text" name="title" class="gsps-input" value="<?= htmlspecialchars($poll['title']) ?>" placeholder="e.g. What is your favorite feature?" required>
                    </div>

                    <div class="gsps-field">
                        <label><?= i18n_r(GSPS_SLUG . '/lang_Description_Intro') ?></label>
                        <textarea name="description" class="gsps-textarea" rows="3" placeholder="Brief context for voters..."><?= htmlspecialchars($poll['description']) ?></textarea>
                    </div>

                    <div class="gsps-field" style="margin-top:1.5rem;">
                        <label><?= i18n_r(GSPS_SLUG . '/lang_Poll_Options') ?> *</label>
                        <div id="gsps-poll-options-box">
                            <?php foreach ($poll['options'] as $idx => $opt): ?>
                            <div class="gsps-option-row">
                                <span class="gsps-drag-handle">&#9776;</span>
                                <input type="text" name="options[]" class="gsps-input" value="<?= htmlspecialchars($opt['option_text']) ?>" placeholder="Option text" required style="flex:1;">
                                <button type="button" class="gsps-btn gsps-btn-danger gsps-btn-sm" onclick="gspsRemoveOptionRow(this)">&times;</button>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <button type="button" class="gsps-btn gsps-btn-secondary gsps-btn-sm" onclick="gspsAddOptionRow()" style="margin-top:8px;">+ <?= i18n_r(GSPS_SLUG . '/lang_Add_Option') ?></button>
                    </div>

                    <div class="gsps-field-row" style="margin-top:1.5rem;">
                        <div class="gsps-field" style="flex:1;">
                            <label><?= i18n_r(GSPS_SLUG . '/lang_Message_Before') ?></label>
                            <input type="text" name="msg_before" class="gsps-input" value="<?= htmlspecialchars($poll['msg_before']) ?>" placeholder="e.g. Voting begins shortly.">
                        </div>
                        <div class="gsps-field" style="flex:1;">
                            <label><?= i18n_r(GSPS_SLUG . '/lang_Message_After') ?></label>
                            <input type="text" name="msg_after" class="gsps-input" value="<?= htmlspecialchars($poll['msg_after']) ?>" placeholder="e.g. This poll is now closed.">
                        </div>
                    </div>
                </div>
            </div>

            <div class="gsps-col-side">
                <div class="gsps-panel">
                    <h4 style="margin-bottom:1rem;"><?= i18n_r(GSPS_SLUG . '/lang_Configuration') ?></h4>
                    
                    <div class="gsps-field">
                        <label><?= i18n_r(GSPS_SLUG . '/lang_Publication_Status') ?></label>
                        <select name="status" class="gsps-select">
                            <option value="active" <?= $poll['status'] === 'active' ? 'selected' : '' ?>><?= i18n_r(GSPS_SLUG . '/lang_Status_Active') ?></option>
                            <option value="draft" <?= $poll['status'] === 'draft' ? 'selected' : '' ?>><?= i18n_r(GSPS_SLUG . '/lang_Status_Draft') ?></option>
                            <option value="closed" <?= $poll['status'] === 'closed' ? 'selected' : '' ?>><?= i18n_r(GSPS_SLUG . '/lang_Status_Closed') ?></option>
                            <option value="archived" <?= $poll['status'] === 'archived' ? 'selected' : '' ?>><?= i18n_r(GSPS_SLUG . '/lang_Status_Archived') ?></option>
                        </select>
                    </div>

                    <div class="gsps-field">
                        <label><?= i18n_r(GSPS_SLUG . '/lang_Voting_Restriction') ?></label>
                        <select name="restrict_mode" class="gsps-select">
                            <option value="cookie" <?= $poll['restrict_mode'] === 'cookie' ? 'selected' : '' ?>><?= i18n_r(GSPS_SLUG . '/lang_Browser_Cookie') ?></option>
                            <option value="ip" <?= $poll['restrict_mode'] === 'ip' ? 'selected' : '' ?>><?= i18n_r(GSPS_SLUG . '/lang_IP_Hash') ?></option>
                            <option value="session" <?= $poll['restrict_mode'] === 'session' ? 'selected' : '' ?>><?= i18n_r(GSPS_SLUG . '/lang_Session_Only') ?></option>
                            <option value="none" <?= $poll['restrict_mode'] === 'none' ? 'selected' : '' ?>><?= i18n_r(GSPS_SLUG . '/lang_Unlimited_Votes') ?></option>
                        </select>
                    </div>

                    <div class="gsps-field">
                        <label><?= i18n_r(GSPS_SLUG . '/lang_Results_Visibility') ?></label>
                        <select name="results_visibility" class="gsps-select">
                            <option value="after_vote" <?= $poll['results_visibility'] === 'after_vote' ? 'selected' : '' ?>><?= i18n_r(GSPS_SLUG . '/lang_Visible_After') ?></option>
                            <option value="public" <?= $poll['results_visibility'] === 'public' ? 'selected' : '' ?>><?= i18n_r(GSPS_SLUG . '/lang_Publicly_Visible') ?></option>
                            <option value="after_close" <?= $poll['results_visibility'] === 'after_close' ? 'selected' : '' ?>><?= i18n_r(GSPS_SLUG . '/lang_After_Poll_Closes') ?></option>
                        </select>
                    </div>

                    <div class="gsps-field">
                        <label class="gsps-checkbox-label">
                            <input type="checkbox" name="allow_multiple" id="gsps-allow-multiple" value="1" <?= $poll['allow_multiple'] ? 'checked' : '' ?> onchange="document.getElementById('gsps-max-choices-wrap').style.display = this.checked ? 'block' : 'none';">
                            <?= i18n_r(GSPS_SLUG . '/lang_Multiple_Choices') ?>
                        </label>
                    </div>

                    <div class="gsps-field" id="gsps-max-choices-wrap" style="<?= $poll['allow_multiple'] ? '' : 'display:none;' ?>">
                        <label><?= i18n_r(GSPS_SLUG . '/lang_Max_Selectable') ?></label>
                        <input type="number" name="max_choices" class="gsps-input" min="1" max="50" value="<?= (int)$poll['max_choices'] ?>">
                    </div>

                    <hr style="border:0;border-top:1px solid #e2e8f0;margin:1.25rem 0;">

                    <h4 style="margin-bottom:1rem;"><?= i18n_r(GSPS_SLUG . '/lang_Scheduling_UTC') ?></h4>
                    <div class="gsps-field">
                        <label><?= i18n_r(GSPS_SLUG . '/lang_Start_Date_Time') ?></label>
                        <input type="datetime-local" name="start_time" class="gsps-input" value="<?= $poll['start_time'] ? date('Y-m-d\TH:i', (int)$poll['start_time']) : '' ?>">
                    </div>

                    <div class="gsps-field">
                        <label><?= i18n_r(GSPS_SLUG . '/lang_End_Date_Time') ?></label>
                        <input type="datetime-local" name="end_time" class="gsps-input" value="<?= $poll['end_time'] ? date('Y-m-d\TH:i', (int)$poll['end_time']) : '' ?>">
                    </div>

                    <div style="margin-top:1.5rem;">
                        <input type="submit" name="save_poll" class="gsps-btn gsps-btn-primary" value="<?= i18n_r(GSPS_SLUG . '/lang_Save') ?>" style="width:100%;">
						<a href="load.php?id=<?= GSPS_SLUG ?>&view=polls" class="gsps-btn gsps-btn-secondary" style="width:100%; margin-top:10px"><?= i18n_r(GSPS_SLUG . '/lang_Cancel') ?></a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script src="<?= GSPS_PLUGIN_URL ?>assets/js/admin.js"></script>