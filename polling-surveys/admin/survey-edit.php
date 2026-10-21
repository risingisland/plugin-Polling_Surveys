<?php
if (!defined('IN_GS')) { die('You cannot load this page directly.'); }

$survey_id = isset($_GET['survey_id']) ? (int)$_GET['survey_id'] : (isset($_POST['survey_id']) ? (int)$_POST['survey_id'] : 0);
$db = gsps_get_db();
$error = '';

// Handle full questionnaire submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_survey'])) {
    $token = $_POST['gsps_token'] ?? '';
    
    if (!gsps_verify_token($token, 'gsps_save_survey')) {
        $error = i18n_r(GSPS_SLUG . '/lang_Err_Invalid_Security_Token');
    } else {
        $title = trim(strip_tags($_POST['title'] ?? ''));
        $description = trim($_POST['description'] ?? '');
        $intro_text = trim($_POST['intro_text'] ?? '');
        $completion_msg = trim(strip_tags($_POST['completion_msg'] ?? ''));
        $status = in_array($_POST['status'] ?? '', ['draft', 'active', 'closed', 'archived']) ? $_POST['status'] : 'draft';
        $restrict_mode = in_array($_POST['restrict_mode'] ?? '', ['cookie', 'ip', 'session', 'none']) ? $_POST['restrict_mode'] : 'cookie';
        $show_progress = !empty($_POST['show_progress']) ? 1 : 0;
        $start_time = !empty($_POST['start_time']) ? strtotime($_POST['start_time']) : null;
        $end_time = !empty($_POST['end_time']) ? strtotime($_POST['end_time']) : null;

        $raw_questions = json_decode($_POST['questions_json'] ?? '[]', true);

        if ($title === '') {
            $error = 'Survey title is required.';
        } elseif ($start_time !== null && $end_time !== null && $end_time <= $start_time) {
            $error = 'End date/time must be strictly after the start date/time.';
        } elseif (empty($raw_questions)) {
            $error = 'At least one question must be added to the survey.';
        } else {
            try {
                $db->beginTransaction();
                $now = time();

                if ($survey_id > 0) {
                    $stmt = $db->prepare("UPDATE gsps_surveys SET 
                        title = :t, description = :d, intro_text = :it, completion_msg = :cm, 
                        status = :st, restrict_mode = :rm, show_progress = :sp, 
                        start_time = :s_time, end_time = :e_time, updated = :now WHERE id = :id");
                    $stmt->execute([
                        ':t' => $title, ':d' => $description, ':it' => $intro_text, ':cm' => $completion_msg,
                        ':st' => $status, ':rm' => $restrict_mode, ':sp' => $show_progress,
                        ':s_time' => $start_time, ':e_time' => $end_time, ':now' => $now, ':id' => $survey_id
                    ]);
                } else {
                    $stmt = $db->prepare("INSERT INTO gsps_surveys 
                        (title, description, intro_text, completion_msg, status, restrict_mode, show_progress, start_time, end_time, created, updated) 
                        VALUES (:t, :d, :it, :cm, :st, :rm, :sp, :s_time, :e_time, :now, :now)");
                    $stmt->execute([
                        ':t' => $title, ':d' => $description, ':it' => $intro_text, ':cm' => $completion_msg,
                        ':st' => $status, ':rm' => $restrict_mode, ':sp' => $show_progress,
                        ':s_time' => $start_time, ':e_time' => $end_time, ':now' => $now
                    ]);
                    $survey_id = (int)$db->lastInsertId();
                }

                $db->prepare("DELETE FROM gsps_survey_questions WHERE survey_id = :sid")->execute([':sid' => $survey_id]);

                $ins_q = $db->prepare("INSERT INTO gsps_survey_questions 
                    (survey_id, question_type, question_text, help_text, is_required, min_val, max_val, min_length, max_length, rating_steps, rating_low_label, rating_high_label, sort_order) 
                    VALUES (:sid, :qt, :qtext, :ht, :req, :min_v, :max_v, :min_l, :max_l, :r_steps, :r_low, :r_high, :so)");

                $ins_opt = $db->prepare("INSERT INTO gsps_question_options (question_id, option_text, sort_order) VALUES (:qid, :ot, :so)");

                foreach ($raw_questions as $q_idx => $q) {
                    $ins_q->execute([
                        ':sid'     => $survey_id,
                        ':qt'      => $q['type'],
                        ':qtext'   => trim(strip_tags($q['text'])),
                        ':ht'      => trim(strip_tags($q['help_text'] ?? '')),
                        ':req'     => !empty($q['required']) ? 1 : 0,
                        ':min_v'   => is_numeric($q['min_val'] ?? null) ? (int)$q['min_val'] : null,
                        ':max_v'   => is_numeric($q['max_val'] ?? null) ? (int)$q['max_val'] : null,
                        ':min_l'   => (int)($q['min_length'] ?? 0),
                        ':max_l'   => (int)($q['max_length'] ?? 0),
                        ':r_steps' => (int)($q['rating_steps'] ?? 5),
                        ':r_low'   => trim(strip_tags($q['rating_low_label'] ?? '')),
                        ':r_high'  => trim(strip_tags($q['rating_high_label'] ?? '')),
                        ':so'      => $q_idx
                    ]);
                    $new_qid = (int)$db->lastInsertId();

                    if (!empty($q['options']) && is_array($q['options'])) {
                        foreach ($q['options'] as $o_idx => $opt_str) {
                            $ot = trim(strip_tags($opt_str));
                            if ($ot !== '') {
                                $ins_opt->execute([':qid' => $new_qid, ':ot' => $ot, ':so' => $o_idx]);
                            }
                        }
                    }
                }

                $db->commit();
                echo '<script>window.location.href="load.php?id=' . GSPS_SLUG . '&view=surveys";</script>';
                exit;
            } catch (\Throwable $e) {
                if ($db->inTransaction()) { $db->rollBack(); }
                $error = 'Database error: ' . $e->getMessage();
            }
        }
    }
}

$survey = $survey_id > 0 ? gsps_get_survey($survey_id) : [
    'title' => '',
    'description' => '',
    'intro_text' => '',
    'completion_msg' => 'Thank you for participating in our survey!',
    'status' => 'active',
    'restrict_mode' => 'cookie',
    'show_progress' => 1,
    'start_time' => null,
    'end_time' => null,
    'questions' => []
];

$json_questions = [];
foreach ($survey['questions'] as $q) {
    $opts = [];
    if (!empty($q['options'])) {
        foreach ($q['options'] as $o) {
            $opts[] = $o['option_text'];
        }
    }
    $json_questions[] = [
        'id' => $q['id'],
        'type' => $q['question_type'],
        'text' => $q['question_text'],
        'help_text' => $q['help_text'],
        'required' => (bool)$q['is_required'],
        'min_val' => $q['min_val'],
        'max_val' => $q['max_val'],
        'min_length' => $q['min_length'],
        'max_length' => $q['max_length'],
        'rating_steps' => $q['rating_steps'],
        'rating_low_label' => $q['rating_low_label'],
        'rating_high_label' => $q['rating_high_label'],
        'options' => $opts
    ];
}
?>
<link rel="stylesheet" href="<?= GSPS_PLUGIN_URL ?>assets/css/admin.css">

<div id="gsps-app">
    <div class="gsps-header-bar">
        <div>
            <h3><svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle;" width="1.2em" height="1.2em" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none"/><path fill="#4172d2" d="M8 9.75A.75.75 0 0 1 8.75 9h6.5a.75.75 0 0 1 0 1.5h-6.5A.75.75 0 0 1 8 9.75M9.75 12A1.75 1.75 0 0 0 8 13.75v2.5c0 .966.784 1.75 1.75 1.75h4.5A1.75 1.75 0 0 0 16 16.25v-2.5A1.75 1.75 0 0 0 14.25 12zm-.25 1.75a.25.25 0 0 1 .25-.25h4.5a.25.25 0 0 1 .25.25v2.5a.25.25 0 0 1-.25.25h-4.5a.25.25 0 0 1-.25-.25zM13.75 2a2.25 2.25 0 0 1 2.236 2.002V4h1.764A2.25 2.25 0 0 1 20 6.25v13.5A2.25 2.25 0 0 1 17.75 22H6.25A2.25 2.25 0 0 1 4 19.75V6.25A2.25 2.25 0 0 1 6.25 4h1.764a2.25 2.25 0 0 1 2.236-2zm2.245 2.096L16 4.25q0-.078-.005-.154M13.75 6.5h-3.5c-.78 0-1.467-.397-1.871-1H6.25a.75.75 0 0 0-.75.75v13.5c0 .414.336.75.75.75h11.5a.75.75 0 0 0 .75-.75V6.25a.75.75 0 0 0-.75-.75h-2.129c-.404.603-1.091 1-1.871 1m0-3h-3.5a.75.75 0 0 0 0 1.5h3.5a.75.75 0 0 0 0-1.5"/></svg> <?= $survey_id > 0 ? i18n_r(GSPS_SLUG . '/lang_Surveys_Edit') : i18n_r(GSPS_SLUG . '/lang_Create_Survey') ?></h3>
            <p class="gsps-header-subtitle"><?= i18n_r(GSPS_SLUG . '/lang_Survey_Edit_Subtitle') ?></p>
        </div>
        <div class="gsps-nav-links">
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=dashboard"><?= i18n_r(GSPS_SLUG . '/lang_Dashboard') ?> <svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle;" width="1.2em" height="1.2em" viewBox="0 0 16 16"><path d="M0 0h16v16H0z" fill="none"/><path fill="currentColor" d="M5.75 8a.75.75 0 1 0 0-1.5a.75.75 0 0 0 0 1.5m.75 1.75a.75.75 0 1 1-1.5 0a.75.75 0 0 1 1.5 0M10.25 8a.75.75 0 1 0 0-1.5a.75.75 0 0 0 0 1.5m-1.5-.75a.75.75 0 1 1-1.5 0a.75.75 0 0 1 1.5 0M8 10.5A.75.75 0 1 0 8 9a.75.75 0 0 0 0 1.5M6.5 1a1.5 1.5 0 0 0-1.415 1H4.5A1.5 1.5 0 0 0 3 3.5v10A1.5 1.5 0 0 0 4.5 15h7a1.5 1.5 0 0 0 1.5-1.5v-10A1.5 1.5 0 0 0 11.5 2h-.585A1.5 1.5 0 0 0 9.5 1zM6 2.5a.5.5 0 0 1 .5-.5h3a.5.5 0 0 1 0 1h-3a.5.5 0 0 1-.5-.5M4.5 3h.585A1.5 1.5 0 0 0 6.5 4h3a1.5 1.5 0 0 0 1.415-1h.585a.5.5 0 0 1 .5.5v10a.5.5 0 0 1-.5.5h-7a.5.5 0 0 1-.5-.5v-10a.5.5 0 0 1 .5-.5"/></svg></a>
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=polls"><?= i18n_r(GSPS_SLUG . '/lang_Polls') ?> <svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle;" width="1.2em" height="1.2em" viewBox="0 0 32 32"><path d="M0 0h32v32H0z" fill="none"/><path fill="currentColor" d="M10.5 12A1.5 1.5 0 0 0 9 13.5v9a1.5 1.5 0 0 0 3 0v-9a1.5 1.5 0 0 0-1.5-1.5m4 3.5a1.5 1.5 0 0 1 3 0v7a1.5 1.5 0 0 1-3 0zm7 2.5a1.5 1.5 0 0 0-1.5 1.5v3a1.5 1.5 0 0 0 3 0v-3a1.5 1.5 0 0 0-1.5-1.5M19 2c1.306 0 2.418.835 2.83 2h1.67A3.5 3.5 0 0 1 27 7.5v19a3.5 3.5 0 0 1-3.5 3.5h-15A3.5 3.5 0 0 1 5 26.5v-19A3.5 3.5 0 0 1 8.5 4h1.67A3 3 0 0 1 13 2zm-6 2a1 1 0 1 0 0 2h6a1 1 0 1 0 0-2zM8.5 6A1.5 1.5 0 0 0 7 7.5v19A1.5 1.5 0 0 0 8.5 28h15a1.5 1.5 0 0 0 1.5-1.5v-19A1.5 1.5 0 0 0 23.5 6h-1.67A3 3 0 0 1 19 8h-6a3 3 0 0 1-2.83-2z"/></svg></a>
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=surveys" class="current"><?= i18n_r(GSPS_SLUG . '/lang_Surveys') ?> <svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle;" width="1.2em" height="1.2em" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none"/><path fill="currentColor" d="M8 9.75A.75.75 0 0 1 8.75 9h6.5a.75.75 0 0 1 0 1.5h-6.5A.75.75 0 0 1 8 9.75M9.75 12A1.75 1.75 0 0 0 8 13.75v2.5c0 .966.784 1.75 1.75 1.75h4.5A1.75 1.75 0 0 0 16 16.25v-2.5A1.75 1.75 0 0 0 14.25 12zm-.25 1.75a.25.25 0 0 1 .25-.25h4.5a.25.25 0 0 1 .25.25v2.5a.25.25 0 0 1-.25.25h-4.5a.25.25 0 0 1-.25-.25zM13.75 2a2.25 2.25 0 0 1 2.236 2.002V4h1.764A2.25 2.25 0 0 1 20 6.25v13.5A2.25 2.25 0 0 1 17.75 22H6.25A2.25 2.25 0 0 1 4 19.75V6.25A2.25 2.25 0 0 1 6.25 4h1.764a2.25 2.25 0 0 1 2.236-2zm2.245 2.096L16 4.25q0-.078-.005-.154M13.75 6.5h-3.5c-.78 0-1.467-.397-1.871-1H6.25a.75.75 0 0 0-.75.75v13.5c0 .414.336.75.75.75h11.5a.75.75 0 0 0 .75-.75V6.25a.75.75 0 0 0-.75-.75h-2.129c-.404.603-1.091 1-1.871 1m0-3h-3.5a.75.75 0 0 0 0 1.5h3.5a.75.75 0 0 0 0-1.5"/></svg></a>
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=settings"><?= i18n_r(GSPS_SLUG . '/lang_Settings') ?> <svg xmlns="http://www.w3.org/2000/svg" style="vertical-align:middle;" width="1.2em" height="1.2em" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none"/><path fill="currentColor" d="M13.75 2a2.25 2.25 0 0 1 2.236 2h1.764A2.25 2.25 0 0 1 20 6.25v5.248a6.5 6.5 0 0 0-1.5-.422V6.25a.75.75 0 0 0-.75-.75h-2.129c-.404.603-1.091 1-1.871 1h-3.5c-.78 0-1.467-.397-1.871-1H6.25a.75.75 0 0 0-.75.75v13.5c0 .414.336.75.75.75h5.482A6.5 6.5 0 0 0 12.81 22H6.25A2.25 2.25 0 0 1 4 19.75V6.25A2.25 2.25 0 0 1 6.25 4h1.764a2.25 2.25 0 0 1 2.236-2zm2.24 2.032L15.986 4zm.005.064L16 4.25q0-.084-.006-.166zM13.75 3.5h-3.5a.75.75 0 0 0 0 1.5h3.5a.75.75 0 0 0 0-1.5m.528 10.476a2 2 0 0 1-1.441 2.496l-.584.144a5.7 5.7 0 0 0 .006 1.807l.54.13a2 2 0 0 1 1.45 2.51l-.187.632c.44.386.94.699 1.484.922l.494-.52a2 2 0 0 1 2.899.001l.498.525a5.3 5.3 0 0 0 1.483-.913l-.198-.686a2 2 0 0 1 1.441-2.496l.584-.144a5.7 5.7 0 0 0-.006-1.808l-.54-.13a2 2 0 0 1-1.45-2.51l.187-.63a5.3 5.3 0 0 0-1.484-.922l-.493.518a2 2 0 0 1-2.9 0l-.498-.525c-.544.22-1.044.53-1.483.912zM17.5 19c-.8 0-1.45-.672-1.45-1.5S16.7 16 17.5 16s1.45.672 1.45 1.5S18.3 19 17.5 19"/></svg></a>
        </div>
    </div>

    <?php if ($error): ?>
        <div style="background:#fee2e2;border:1px solid #ef4444;border-radius:6px;padding:12px 16px;color:#991b1b;margin-bottom:1.5rem;font-weight:500;">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST" id="gsps-survey-editor-form" action="load.php?id=<?= GSPS_SLUG ?>&view=survey_edit<?= $survey_id ? '&survey_id=' . $survey_id : '' ?>">
        <input type="hidden" name="survey_id" value="<?= $survey_id ?>">
        <input type="hidden" name="gsps_token" value="<?= gsps_get_token('gsps_save_survey') ?>">
        <input type="hidden" name="questions_json" id="gsps-questions-json" value="<?= htmlspecialchars(json_encode($json_questions)) ?>">

        <div class="gsps-form-grid">
            <div class="gsps-col-main">
                <div class="gsps-card">
                    <div class="gsps-field">
                        <label><?= i18n_r(GSPS_SLUG . '/lang_Survey_Title') ?> *</label>
                        <input type="text" name="title" class="gsps-input" value="<?= htmlspecialchars($survey['title']) ?>" placeholder="<?= i18n_r(GSPS_SLUG . '/lang_Placeholder_Survey_Title') ?>" required>
                    </div>

                    <div class="gsps-field-row">
                        <div class="gsps-field" style="flex:1;">
                            <label><?= i18n_r(GSPS_SLUG . '/lang_Intro_Instructions') ?></label>
                            <textarea name="intro_text" class="gsps-textarea" rows="3" placeholder="<?= i18n_r(GSPS_SLUG . '/lang_Placeholder_Intro_Text') ?>"><?= htmlspecialchars($survey['intro_text']) ?></textarea>
                        </div>
                        <div class="gsps-field" style="flex:1;">
                            <label><?= i18n_r(GSPS_SLUG . '/lang_Completion_Message') ?></label>
                            <textarea name="completion_msg" class="gsps-textarea" rows="3" placeholder="<?= i18n_r(GSPS_SLUG . '/lang_Placeholder_Completion') ?>"><?= htmlspecialchars($survey['completion_msg']) ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="gsps-card">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;">
                        <h4 style="margin:0;"><?= i18n_r(GSPS_SLUG . '/lang_Questionnaire_Builder') ?></h4>
                        <button type="button" class="gsps-btn gsps-btn-secondary gsps-btn-sm" onclick="gspsOpenAddQuestionModal()">+ <?= i18n_r(GSPS_SLUG . '/lang_Add_Question') ?></button>
                    </div>
                    <div id="gsps-questions-container" class="gsps-questions-list"></div>
                </div>
            </div>

            <div class="gsps-col-side">
                <div class="gsps-panel">
                    <h4 style="margin-bottom:1rem;"><?= i18n_r(GSPS_SLUG . '/lang_Configuration') ?></h4>
                    
                    <div class="gsps-field">
                        <label><?= i18n_r(GSPS_SLUG . '/lang_Publication_Status') ?></label>
                        <select name="status" class="gsps-select">
                            <option value="active" <?= $survey['status'] === 'active' ? 'selected' : '' ?>><?= i18n_r(GSPS_SLUG . '/lang_Status_Active') ?></option>
                            <option value="draft" <?= $survey['status'] === 'draft' ? 'selected' : '' ?>><?= i18n_r(GSPS_SLUG . '/lang_Status_Draft') ?></option>
                            <option value="closed" <?= $survey['status'] === 'closed' ? 'selected' : '' ?>><?= i18n_r(GSPS_SLUG . '/lang_Status_Closed') ?></option>
                            <option value="archived" <?= $survey['status'] === 'archived' ? 'selected' : '' ?>><?= i18n_r(GSPS_SLUG . '/lang_Status_Archived') ?></option>
                        </select>
                    </div>

                    <div class="gsps-field">
                        <label><?= i18n_r(GSPS_SLUG . '/lang_Submission_Restriction') ?></label>
                        <select name="restrict_mode" class="gsps-select">
                            <option value="cookie" <?= $survey['restrict_mode'] === 'cookie' ? 'selected' : '' ?>><?= i18n_r(GSPS_SLUG . '/lang_Browser_Cookie') ?></option>
                            <option value="ip" <?= $survey['restrict_mode'] === 'ip' ? 'selected' : '' ?>><?= i18n_r(GSPS_SLUG . '/lang_IP_Hash') ?></option>
                            <option value="session" <?= $survey['restrict_mode'] === 'session' ? 'selected' : '' ?>><?= i18n_r(GSPS_SLUG . '/lang_Session_Only') ?></option>
                            <option value="none" <?= $survey['restrict_mode'] === 'none' ? 'selected' : '' ?>><?= i18n_r(GSPS_SLUG . '/lang_Unlimited_Votes') ?></option>
                        </select>
                    </div>

                    <div class="gsps-field">
                        <label class="gsps-checkbox-label">
                            <input type="checkbox" name="show_progress" value="1" <?= $survey['show_progress'] ? 'checked' : '' ?>>
                            <?= i18n_r(GSPS_SLUG . '/lang_Display_Progress_Bar') ?>
                        </label>
                    </div>

                    <hr style="border:0;border-top:1px solid #e2e8f0;margin:1.25rem 0;">

                    <h4 style="margin-bottom:1rem;"><?= i18n_r(GSPS_SLUG . '/lang_Scheduling_UTC') ?></h4>
                    <div class="gsps-field">
                        <label><?= i18n_r(GSPS_SLUG . '/lang_Start_Date_Time') ?></label>
                        <input type="datetime-local" name="start_time" class="gsps-input" value="<?= $survey['start_time'] ? date('Y-m-d\TH:i', (int)$survey['start_time']) : '' ?>">
                    </div>

                    <div class="gsps-field">
                        <label><?= i18n_r(GSPS_SLUG . '/lang_End_Date_Time') ?></label>
                        <input type="datetime-local" name="end_time" class="gsps-input" value="<?= $survey['end_time'] ? date('Y-m-d\TH:i', (int)$survey['end_time']) : '' ?>">
                    </div>

                    <div style="margin-top:1.5rem;">
                        <input type="submit" name="save_survey" class="gsps-btn gsps-btn-primary" value="<?= i18n_r(GSPS_SLUG . '/lang_Save') ?>" style="width:100%;">
                        <a href="load.php?id=<?= GSPS_SLUG ?>&view=surveys" class="gsps-btn gsps-btn-secondary" style="width:100%; margin-top:10px"><?= i18n_r(GSPS_SLUG . '/lang_Cancel') ?></a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Modal Container -->
<div id="gsps-q-modal" class="gsps-modal-backdrop" onclick="if(event.target===this) gspsCloseQuestionModal();">
    <div class="gsps-modal-content">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.25rem;">
            <h3 id="gsps-q-modal-title" style="margin:0;font-size:1.25rem;font-weight:700;"><?= i18n_r(GSPS_SLUG . '/lang_Add_Question') ?></h3>
            <button type="button" class="gsps-modal-close-x" onclick="gspsCloseQuestionModal()" aria-label="Close">&times;</button>
        </div>
        
        <div class="gsps-field">
            <label><?= i18n_r(GSPS_SLUG . '/lang_Question_Type') ?></label>
            <select id="gsps-qtype-select" class="gsps-select" onchange="gspsHandleQTypeChange(this.value)">
                <option value="radio"><?= i18n_r(GSPS_SLUG . '/lang_Type_Radio') ?></option>
                <option value="checkbox"><?= i18n_r(GSPS_SLUG . '/lang_Type_Checkbox') ?></option>
                <option value="select"><?= i18n_r(GSPS_SLUG . '/lang_Type_Select') ?></option>
                <option value="text"><?= i18n_r(GSPS_SLUG . '/lang_Type_Short_Text') ?></option>
                <option value="textarea"><?= i18n_r(GSPS_SLUG . '/lang_Type_Long_Text') ?></option>
                <option value="numeric"><?= i18n_r(GSPS_SLUG . '/lang_Type_Numeric') ?></option>
                <option value="email"><?= i18n_r(GSPS_SLUG . '/lang_Type_Email') ?></option>
                <option value="yes_no"><?= i18n_r(GSPS_SLUG . '/lang_Type_Yes_No') ?></option>
                <option value="rating"><?= i18n_r(GSPS_SLUG . '/lang_Type_Rating') ?></option>
                <option value="star"><?= i18n_r(GSPS_SLUG . '/lang_Type_Star') ?></option>
                <option value="linear_scale"><?= i18n_r(GSPS_SLUG . '/lang_Type_Linear_Scale') ?></option>
                <option value="date"><?= i18n_r(GSPS_SLUG . '/lang_Type_Date') ?></option>
            </select>
        </div>

        <div class="gsps-field">
            <label><?= i18n_r(GSPS_SLUG . '/lang_Question_Text') ?> *</label>
            <input type="text" id="gsps-qtext-input" class="gsps-input" placeholder="<?= i18n_r(GSPS_SLUG . '/lang_Placeholder_Question_Text') ?>">
        </div>

        <div class="gsps-field">
            <label><?= i18n_r(GSPS_SLUG . '/lang_Help_Hint_Text') ?></label>
            <input type="text" id="gsps-qhelp-input" class="gsps-input" placeholder="<?= i18n_r(GSPS_SLUG . '/lang_Placeholder_Help_Text') ?>">
        </div>

        <div class="gsps-field">
            <label class="gsps-checkbox-label">
                <input type="checkbox" id="gsps-qreq-input"> <?= i18n_r(GSPS_SLUG . '/lang_Mandatory_Required') ?>
            </label>
        </div>

        <!-- Dynamic Options Section -->
        <div id="gsps-qmodal-options-wrap" class="gsps-field">
            <label><?= i18n_r(GSPS_SLUG . '/lang_Answer_Options_Lines') ?></label>
            <textarea id="gsps-qoptions-input" class="gsps-textarea" rows="4" placeholder="<?= htmlspecialchars(i18n_r(GSPS_SLUG . '/lang_Placeholder_Options')) ?>"></textarea>
        </div>

        <!-- Dynamic Numeric Limits -->
        <div id="gsps-qmodal-numeric-wrap" class="gsps-field-row gsps-field-hidden" style="display:none;">
            <div class="gsps-field" style="flex:1;">
                <label><?= i18n_r(GSPS_SLUG . '/lang_Min_Value') ?></label>
                <input type="number" id="gsps-qminval-input" class="gsps-input">
            </div>
            <div class="gsps-field" style="flex:1;">
                <label><?= i18n_r(GSPS_SLUG . '/lang_Max_Value') ?></label>
                <input type="number" id="gsps-qmaxval-input" class="gsps-input">
            </div>
        </div>

        <!-- Dynamic Text Limits -->
        <div id="gsps-qmodal-length-wrap" class="gsps-field-row gsps-field-hidden" style="display:none;">
            <div class="gsps-field" style="flex:1;">
                <label><?= i18n_r(GSPS_SLUG . '/lang_Min_Length') ?></label>
                <input type="number" id="gsps-qminlen-input" class="gsps-input">
            </div>
            <div class="gsps-field" style="flex:1;">
                <label><?= i18n_r(GSPS_SLUG . '/lang_Max_Length') ?></label>
                <input type="number" id="gsps-qmaxlen-input" class="gsps-input">
            </div>
        </div>

        <!-- Dynamic Scale Config -->
        <div id="gsps-qmodal-scale-wrap" class="gsps-field-row gsps-field-hidden" style="display:none;">
            <div class="gsps-field" style="flex:1;">
                <label><?= i18n_r(GSPS_SLUG . '/lang_Scale_Steps') ?></label>
                <select id="gsps-qscale-steps" class="gsps-select">
                    <option value="3"><?= i18n_r(GSPS_SLUG . '/lang_Steps_1_To_3') ?></option>
                    <option value="5" selected><?= i18n_r(GSPS_SLUG . '/lang_Steps_1_To_5') ?></option>
                    <option value="7"><?= i18n_r(GSPS_SLUG . '/lang_Steps_1_To_7') ?></option>
                    <option value="10"><?= i18n_r(GSPS_SLUG . '/lang_Steps_1_To_10') ?></option>
                </select>
            </div>
            <div class="gsps-field" style="flex:1;">
                <label><?= i18n_r(GSPS_SLUG . '/lang_Low_Label') ?></label>
                <input type="text" id="gsps-qscale-low" class="gsps-input" placeholder="<?= i18n_r(GSPS_SLUG . '/lang_Placeholder_Low') ?>">
            </div>
            <div class="gsps-field" style="flex:1;">
                <label><?= i18n_r(GSPS_SLUG . '/lang_High_Label') ?></label>
                <input type="text" id="gsps-qscale-high" class="gsps-input" placeholder="<?= i18n_r(GSPS_SLUG . '/lang_Placeholder_High') ?>">
            </div>
        </div>

        <div style="display:flex;justify-content:flex-end;gap:0.75rem;margin-top:1.5rem;">
            <button type="button" class="gsps-btn gsps-btn-secondary" onclick="gspsCloseQuestionModal()"><?= i18n_r(GSPS_SLUG . '/lang_Cancel') ?></button>
            <button type="button" class="gsps-btn gsps-btn-primary" onclick="gspsSaveQuestionFromModal()"><?= i18n_r(GSPS_SLUG . '/lang_Save') ?></button>
        </div>
    </div>
</div>

<script src="<?= GSPS_PLUGIN_URL ?>assets/js/admin.js"></script>