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
            <h2><?= i18n_r(GSPS_SLUG . '/lang_Plugin_Title') ?></h2>
            <p class="gsps-header-subtitle">Build customized questionnaires, set restrictions, and manage scheduling.</p>
        </div>
        <div class="gsps-nav-links">
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=dashboard"><?= i18n_r(GSPS_SLUG . '/lang_Dashboard') ?></a>
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=polls"><?= i18n_r(GSPS_SLUG . '/lang_Polls') ?></a>
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=surveys" class="current"><?= i18n_r(GSPS_SLUG . '/lang_Surveys') ?></a>
            <a href="load.php?id=<?= GSPS_SLUG ?>&view=settings"><?= i18n_r(GSPS_SLUG . '/lang_Settings') ?></a>
        </div>
    </div>

    <div class="gsps-toolbar">
        <h3><?= $survey_id > 0 ? i18n_r(GSPS_SLUG . '/lang_Edit_Survey') : i18n_r(GSPS_SLUG . '/lang_Create_Survey') ?></h3>
        <a href="load.php?id=<?= GSPS_SLUG ?>&view=surveys" class="gsps-btn gsps-btn-secondary"><?= i18n_r(GSPS_SLUG . '/lang_Cancel') ?></a>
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
                        <label>Survey Title *</label>
                        <input type="text" name="title" class="gsps-input" value="<?= htmlspecialchars($survey['title']) ?>" placeholder="e.g. Website Satisfaction Survey" required>
                    </div>

                    <div class="gsps-field-row">
                        <div class="gsps-field" style="flex:1;">
                            <label>Introduction / Instructions (Optional)</label>
                            <textarea name="intro_text" class="gsps-textarea" rows="3" placeholder="Explain the survey goal to your visitors..."><?= htmlspecialchars($survey['intro_text']) ?></textarea>
                        </div>
                        <div class="gsps-field" style="flex:1;">
                            <label>Completion Message</label>
                            <textarea name="completion_msg" class="gsps-textarea" rows="3" placeholder="Thank you message..."><?= htmlspecialchars($survey['completion_msg']) ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="gsps-card">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;">
                        <h4 style="margin:0;">Questionnaire Builder</h4>
                        <button type="button" class="gsps-btn gsps-btn-secondary gsps-btn-sm" onclick="gspsOpenAddQuestionModal()">+ Add Question</button>
                    </div>
                    <div id="gsps-questions-container" class="gsps-questions-list"></div>
                </div>
            </div>

            <div class="gsps-col-side">
                <div class="gsps-panel">
                    <h4 style="margin-bottom:1rem;">Configuration</h4>
                    
                    <div class="gsps-field">
                        <label>Publication Status</label>
                        <select name="status" class="gsps-select">
                            <option value="active" <?= $survey['status'] === 'active' ? 'selected' : '' ?>><?= i18n_r(GSPS_SLUG . '/lang_Status_Active') ?></option>
                            <option value="draft" <?= $survey['status'] === 'draft' ? 'selected' : '' ?>><?= i18n_r(GSPS_SLUG . '/lang_Status_Draft') ?></option>
                            <option value="closed" <?= $survey['status'] === 'closed' ? 'selected' : '' ?>><?= i18n_r(GSPS_SLUG . '/lang_Status_Closed') ?></option>
                            <option value="archived" <?= $survey['status'] === 'archived' ? 'selected' : '' ?>><?= i18n_r(GSPS_SLUG . '/lang_Status_Archived') ?></option>
                        </select>
                    </div>

                    <div class="gsps-field">
                        <label>Submission Restriction</label>
                        <select name="restrict_mode" class="gsps-select">
                            <option value="cookie" <?= $survey['restrict_mode'] === 'cookie' ? 'selected' : '' ?>>Browser Cookie (Recommended)</option>
                            <option value="ip" <?= $survey['restrict_mode'] === 'ip' ? 'selected' : '' ?>>Salted IP Hash</option>
                            <option value="session" <?= $survey['restrict_mode'] === 'session' ? 'selected' : '' ?>>Browser Session Only</option>
                            <option value="none" <?= $survey['restrict_mode'] === 'none' ? 'selected' : '' ?>>None (Unlimited Submissions)</option>
                        </select>
                    </div>

                    <div class="gsps-field">
                        <label class="gsps-checkbox-label">
                            <input type="checkbox" name="show_progress" value="1" <?= $survey['show_progress'] ? 'checked' : '' ?>>
                            Display Progress Bar
                        </label>
                    </div>

                    <hr style="border:0;border-top:1px solid #e2e8f0;margin:1.25rem 0;">

                    <h4 style="margin-bottom:1rem;">Scheduling (UTC)</h4>
                    <div class="gsps-field">
                        <label>Start Date/Time (Optional)</label>
                        <input type="datetime-local" name="start_time" class="gsps-input" value="<?= $survey['start_time'] ? date('Y-m-d\TH:i', (int)$survey['start_time']) : '' ?>">
                    </div>

                    <div class="gsps-field">
                        <label>End Date/Time (Optional)</label>
                        <input type="datetime-local" name="end_time" class="gsps-input" value="<?= $survey['end_time'] ? date('Y-m-d\TH:i', (int)$survey['end_time']) : '' ?>">
                    </div>

                    <div style="margin-top:1.5rem;">
                        <input type="submit" name="save_survey" class="gsps-btn gsps-btn-primary" value="<?= i18n_r(GSPS_SLUG . '/lang_Save') ?>" style="width:100%;">
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Modal Container (Hidden by default, controlled via CSS class 'gsps-modal-open') -->
<div id="gsps-q-modal" class="gsps-modal-backdrop" onclick="if(event.target===this) gspsCloseQuestionModal();">
    <div class="gsps-modal-content">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.25rem;">
            <h3 id="gsps-q-modal-title" style="margin:0;font-size:1.25rem;font-weight:700;">Add Question</h3>
            <button type="button" class="gsps-modal-close-x" onclick="gspsCloseQuestionModal()" aria-label="Close">&times;</button>
        </div>
        
        <div class="gsps-field">
            <label>Question Type</label>
            <select id="gsps-qtype-select" class="gsps-select" onchange="gspsHandleQTypeChange(this.value)">
                <option value="radio">Single-choice (Radio buttons)</option>
                <option value="checkbox">Multiple-choice (Checkboxes)</option>
                <option value="select">Dropdown Menu (Select)</option>
                <option value="text">Short Text</option>
                <option value="textarea">Long Text (Paragraph)</option>
                <option value="numeric">Numeric Answer</option>
                <option value="email">Email Address</option>
                <option value="yes_no">Yes / No</option>
                <option value="rating">Rating Scale</option>
                <option value="star">Star Rating</option>
                <option value="linear_scale">Linear Scale</option>
                <option value="date">Date Selection</option>
            </select>
        </div>

        <div class="gsps-field">
            <label>Question Text *</label>
            <input type="text" id="gsps-qtext-input" class="gsps-input" placeholder="e.g. How satisfied are you with our service?">
        </div>

        <div class="gsps-field">
            <label>Help / Hint Text</label>
            <input type="text" id="gsps-qhelp-input" class="gsps-input" placeholder="Additional guidance for the respondent...">
        </div>

        <div class="gsps-field">
            <label class="gsps-checkbox-label">
                <input type="checkbox" id="gsps-qreq-input"> Mandatory / Required
            </label>
        </div>

        <!-- Dynamic Options Section -->
        <div id="gsps-qmodal-options-wrap" class="gsps-field">
            <label>Answer Options (One per line)</label>
            <textarea id="gsps-qoptions-input" class="gsps-textarea" rows="4" placeholder="Option 1&#10;Option 2&#10;Option 3"></textarea>
        </div>

        <!-- Dynamic Numeric Limits -->
        <div id="gsps-qmodal-numeric-wrap" class="gsps-field-row" style="display:none;">
            <div class="gsps-field" style="flex:1;">
                <label>Min Value</label>
                <input type="number" id="gsps-qminval-input" class="gsps-input">
            </div>
            <div class="gsps-field" style="flex:1;">
                <label>Max Value</label>
                <input type="number" id="gsps-qmaxval-input" class="gsps-input">
            </div>
        </div>

        <!-- Dynamic Text Limits -->
        <div id="gsps-qmodal-length-wrap" class="gsps-field-row" style="display:none;">
            <div class="gsps-field" style="flex:1;">
                <label>Min Length</label>
                <input type="number" id="gsps-qminlen-input" class="gsps-input">
            </div>
            <div class="gsps-field" style="flex:1;">
                <label>Max Length</label>
                <input type="number" id="gsps-qmaxlen-input" class="gsps-input">
            </div>
        </div>

        <!-- Dynamic Scale Config -->
        <div id="gsps-qmodal-scale-wrap" class="gsps-field-row" style="display:none;">
            <div class="gsps-field" style="flex:1;">
                <label>Scale Steps</label>
                <select id="gsps-qscale-steps" class="gsps-select">
                    <option value="3">1 to 3</option>
                    <option value="5" selected>1 to 5</option>
                    <option value="7">1 to 7</option>
                    <option value="10">1 to 10</option>
                </select>
            </div>
            <div class="gsps-field" style="flex:1;">
                <label>Low Label</label>
                <input type="text" id="gsps-qscale-low" class="gsps-input" placeholder="e.g. Poor">
            </div>
            <div class="gsps-field" style="flex:1;">
                <label>High Label</label>
                <input type="text" id="gsps-qscale-high" class="gsps-input" placeholder="e.g. Excellent">
            </div>
        </div>

        <div style="display:flex;justify-content:flex-end;gap:0.75rem;margin-top:1.5rem;">
            <button type="button" class="gsps-btn gsps-btn-secondary" onclick="gspsCloseQuestionModal()"><?= i18n_r(GSPS_SLUG . '/lang_Cancel') ?></button>
            <button type="button" class="gsps-btn gsps-btn-primary" onclick="gspsSaveQuestionFromModal()"><?= i18n_r(GSPS_SLUG . '/lang_Save') ?></button>
        </div>
    </div>
</div>

<script src="<?= GSPS_PLUGIN_URL ?>assets/js/admin.js"></script>