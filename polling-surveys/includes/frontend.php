<?php
if (!defined('IN_GS')) { die('You cannot load this page directly.'); }

function gsps_shortcode_filter($content) {
    $content = preg_replace_callback('/\{poll:(\d+)\}/i', function($m) {
        return gsps_render_poll((int)$m[1]);
    }, $content);

    $content = preg_replace_callback('/\{survey:(\d+)\}/i', function($m) {
        return gsps_render_survey((int)$m[1]);
    }, $content);

    return $content;
}

function get_poll($id) { echo gsps_render_poll((int)$id); }
function get_survey($id) { echo gsps_render_survey((int)$id); }

function gsps_render_poll($poll_id) {
    $GLOBALS['gsps_frontend_assets_needed'] = true;
    $poll = gsps_get_poll($poll_id);
    if (!$poll) {
        return '<!-- gs_poll: poll not found -->';
    }

    $voter_cookie = gsps_get_or_set_voter_cookie('poll', $poll_id);
    $has_voted = gsps_has_user_voted_poll($poll, $voter_cookie);
    $show_results = false;

    if ($poll['results_visibility'] === 'public') {
        $show_results = true;
    } elseif ($poll['results_visibility'] === 'after_vote' && $has_voted) {
        $show_results = true;
    } elseif ($poll['results_visibility'] === 'after_close' && $poll['effective_status'] === 'closed') {
        $show_results = true;
    }

    ob_start();
    ?>
    <div class="gsps-container gsps-poll-card" id="gsps-poll-<?= $poll['id'] ?>" data-poll-id="<?= $poll['id'] ?>">
        <h3 class="gsps-title"><?= htmlspecialchars($poll['title']) ?></h3>
        <?php if (!empty($poll['description'])): ?>
            <p class="gsps-desc"><?= nl2br(htmlspecialchars($poll['description'])) ?></p>
        <?php endif; ?>

        <?php if ($poll['effective_status'] === 'scheduled'): ?>
            <div class="gsps-notice gsps-notice-info">
                <?= !empty($poll['msg_before']) ? htmlspecialchars($poll['msg_before']) : i18n_r(GSPS_SLUG . '/lang_Poll_Opens_Soon') ?>
            </div>
        <?php elseif ($poll['effective_status'] === 'closed' && !$show_results): ?>
            <div class="gsps-notice gsps-notice-warn">
                <?= !empty($poll['msg_after']) ? htmlspecialchars($poll['msg_after']) : i18n_r(GSPS_SLUG . '/lang_Poll_Is_Closed') ?>
            </div>
        <?php elseif ($show_results): ?>
            <div class="gsps-results">
                <?php
                $total_votes = array_sum(array_column($poll['options'], 'votes'));
                foreach ($poll['options'] as $opt):
                    $pct = ($total_votes > 0) ? round(($opt['votes'] / $total_votes) * 100, 1) : 0;
                ?>
                <div class="gsps-result-row" style="margin-bottom:0.75rem;">
                    <div style="display:flex;justify-content:space-between;margin-bottom:0.25rem;font-size:0.95rem;">
                        <span><?= htmlspecialchars($opt['option_text']) ?></span>
                        <span style="font-weight:700;color:var(--gsps-primary);"><?= $opt['votes'] ?> (<?= $pct ?>%)</span>
                    </div>
                    <div style="height:10px;background:#e2e8f0;border-radius:9999px;overflow:hidden;">
                        <div style="height:100%;background:var(--gsps-primary);border-radius:9999px;width:<?= $pct ?>%;"></div>
                    </div>
                </div>
                <?php endforeach; ?>
                <div style="margin-top:1rem;font-size:0.9rem;color:var(--gsps-muted);"><?= i18n_r(GSPS_SLUG . '/lang_Total_Votes') ?>: <?= $total_votes ?></div>
            </div>
        <?php else: ?>
            <form class="gsps-form gsps-poll-form" method="POST" action="?gsps_action=vote_poll">
                <input type="hidden" name="poll_id" value="<?= $poll['id'] ?>">
                <input type="hidden" name="gsps_token" value="<?= gsps_get_token('vote_poll_' . $poll['id']) ?>">
                <div class="gsps-options-list" style="margin-bottom:1.25rem;">
                    <?php foreach ($poll['options'] as $opt): ?>
                    <label class="gsps-choice-item">
                        <input type="<?= $poll['allow_multiple'] ? 'checkbox' : 'radio' ?>" 
                               name="options[]" 
                               value="<?= $opt['id'] ?>">
                        <span><?= htmlspecialchars($opt['option_text']) ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
                <button type="submit" class="gsps-btn-primary"><?= i18n_r(GSPS_SLUG . '/lang_Btn_Submit_Vote') ?></button>
            </form>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}

function gsps_render_survey($survey_id) {
    $GLOBALS['gsps_frontend_assets_needed'] = true;
    $survey = gsps_get_survey($survey_id);
    if (!$survey) {
        return '<!-- gs_survey: survey not found -->';
    }

    $respondent_hash = gsps_get_or_set_voter_cookie('survey', $survey_id);
    $has_submitted = gsps_has_user_answered_survey($survey, $respondent_hash);

    ob_start();
    ?>
    <div class="gsps-container gsps-survey-card" id="gsps-survey-<?= $survey['id'] ?>" data-survey-id="<?= $survey['id'] ?>">
        <h3 class="gsps-title"><?= htmlspecialchars($survey['title']) ?></h3>
        <?php if (!empty($survey['description'])): ?>
            <p class="gsps-desc"><?= nl2br(htmlspecialchars($survey['description'])) ?></p>
        <?php endif; ?>

        <?php if ($survey['effective_status'] === 'scheduled'): ?>
            <div class="gsps-notice gsps-notice-info"><?= i18n_r(GSPS_SLUG . '/lang_Survey_Opens_Soon') ?></div>
        <?php elseif ($survey['effective_status'] === 'closed'): ?>
            <div class="gsps-notice gsps-notice-warn"><?= i18n_r(GSPS_SLUG . '/lang_Survey_Is_Closed') ?></div>
        <?php elseif ($has_submitted): ?>
            <div class="gsps-notice gsps-notice-success">
                <?= !empty($survey['completion_msg']) ? htmlspecialchars($survey['completion_msg']) : i18n_r(GSPS_SLUG . '/lang_Survey_Default_Completed') ?>
            </div>
        <?php else: ?>
            <?php if (!empty($survey['intro_text'])): ?>
                <div class="gsps-intro"><?= nl2br(htmlspecialchars($survey['intro_text'])) ?></div>
            <?php endif; ?>

            <form class="gsps-form gsps-survey-form" method="POST" action="?gsps_action=submit_survey">
                <input type="hidden" name="survey_id" value="<?= $survey['id'] ?>">
                <input type="hidden" name="gsps_token" value="<?= gsps_get_token('submit_survey_' . $survey['id']) ?>">
                
                <div class="gsps-questions-wrapper">
                    <?php 
                    $q_idx = 1;
                    foreach ($survey['questions'] as $q): 
                        $req_attr = $q['is_required'] ? 'required' : '';
                        $req_mark = $q['is_required'] ? '<span class="gsps-req" aria-hidden="true">*</span>' : '';
                        $steps = $q['rating_steps'] > 0 ? (int)$q['rating_steps'] : 5;
                    ?>
                    <div class="gsps-question-block" data-qid="<?= $q['id'] ?>">
                        <label class="gsps-question-label">
                            <span class="gsps-q-num"><?= $q_idx++ ?>.</span>
                            <?= htmlspecialchars($q['question_text']) ?> <?= $req_mark ?>
                        </label>
                        <?php if (!empty($q['help_text'])): ?>
                            <div class="gsps-help-text"><?= htmlspecialchars($q['help_text']) ?></div>
                        <?php endif; ?>

                        <div class="gsps-input-field">
                            <?php if ($q['question_type'] === 'radio'): ?>
                                <?php foreach ($q['options'] as $opt): ?>
                                    <label class="gsps-choice-item">
                                        <input type="radio" name="answers[<?= $q['id'] ?>]" value="<?= $opt['id'] ?>" <?= $req_attr ?>>
                                        <span><?= htmlspecialchars($opt['option_text']) ?></span>
                                    </label>
                                <?php endforeach; ?>

                            <?php elseif ($q['question_type'] === 'checkbox'): ?>
                                <?php foreach ($q['options'] as $opt): ?>
                                    <label class="gsps-choice-item">
                                        <input type="checkbox" name="answers[<?= $q['id'] ?>][]" value="<?= $opt['id'] ?>">
                                        <span><?= htmlspecialchars($opt['option_text']) ?></span>
                                    </label>
                                <?php endforeach; ?>

                            <?php elseif ($q['question_type'] === 'select'): ?>
                                <select name="answers[<?= $q['id'] ?>]" class="gsps-control-select" <?= $req_attr ?>>
                                    <option value=""><?= i18n_r(GSPS_SLUG . '/lang_Select_Placeholder') ?></option>
                                    <?php foreach ($q['options'] as $opt): ?>
                                        <option value="<?= $opt['id'] ?>"><?= htmlspecialchars($opt['option_text']) ?></option>
                                    <?php endforeach; ?>
                                </select>

                            <?php elseif ($q['question_type'] === 'text'): ?>
                                <input type="text" name="answers[<?= $q['id'] ?>]" class="gsps-control-input" 
                                       <?= $q['min_length'] > 0 ? 'minlength="'.$q['min_length'].'"' : '' ?>
                                       <?= $q['max_length'] > 0 ? 'maxlength="'.$q['max_length'].'"' : '' ?>
                                       <?= $req_attr ?>>

                            <?php elseif ($q['question_type'] === 'textarea'): ?>
                                <textarea name="answers[<?= $q['id'] ?>]" class="gsps-control-textarea" rows="4"
                                          <?= $q['min_length'] > 0 ? 'minlength="'.$q['min_length'].'"' : '' ?>
                                          <?= $q['max_length'] > 0 ? 'maxlength="'.$q['max_length'].'"' : '' ?>
                                          <?= $req_attr ?>></textarea>

                            <?php elseif ($q['question_type'] === 'numeric'): ?>
                                <input type="number" step="any" name="answers[<?= $q['id'] ?>]" class="gsps-control-input"
                                       <?= $q['min_val'] !== null ? 'min="'.$q['min_val'].'"' : '' ?>
                                       <?= $q['max_val'] !== null ? 'max="'.$q['max_val'].'"' : '' ?>
                                       <?= $req_attr ?>>

                            <?php elseif ($q['question_type'] === 'email'): ?>
                                <input type="email" name="answers[<?= $q['id'] ?>]" class="gsps-control-input" <?= $req_attr ?>>

                            <?php elseif ($q['question_type'] === 'yes_no'): ?>
                                <div class="gsps-radio-row">
                                    <label class="gsps-choice-item">
                                        <input type="radio" name="answers[<?= $q['id'] ?>]" value="yes" <?= $req_attr ?>>
                                        <span><?= i18n_r(GSPS_SLUG . '/lang_Yes') ?></span>
                                    </label>
                                    <label class="gsps-choice-item">
                                        <input type="radio" name="answers[<?= $q['id'] ?>]" value="no" <?= $req_attr ?>>
                                        <span><?= i18n_r(GSPS_SLUG . '/lang_No') ?></span>
                                    </label>
                                </div>

                            <!-- 1. Rating Scale (Numeric Badges) -->
                            <?php elseif ($q['question_type'] === 'rating'): ?>
                                <div class="gsps-rating-scale-wrap">
                                    <div class="gsps-rating-badges">
                                        <?php for ($s = 1; $s <= $steps; $s++): ?>
                                        <label class="gsps-rating-badge">
                                            <input type="radio" name="answers[<?= $q['id'] ?>]" value="<?= $s ?>" <?= $req_attr ?>>
                                            <span><?= $s ?></span>
                                        </label>
                                        <?php endfor; ?>
                                    </div>
                                    <?php if (!empty($q['rating_low_label']) || !empty($q['rating_high_label'])): ?>
                                    <div class="gsps-scale-ends">
                                        <span><?= htmlspecialchars($q['rating_low_label']) ?></span>
                                        <span><?= htmlspecialchars($q['rating_high_label']) ?></span>
                                    </div>
                                    <?php endif; ?>
                                </div>

                            <!-- 2. Star Rating (Interactive Stars) -->
                            <?php elseif ($q['question_type'] === 'star'): ?>
                                <div class="gsps-stars-rating-wrap">
                                    <?php for ($s = $steps; $s >= 1; $s--): ?>
                                    <label class="gsps-star-label" title="<?= $s ?> Star<?= $s > 1 ? 's' : '' ?>">
                                        <input type="radio" name="answers[<?= $q['id'] ?>]" value="<?= $s ?>" <?= $req_attr ?>>
                                        <svg class="gsps-star-icon" viewBox="0 0 24 24">
                                            <path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/>
                                        </svg>
                                    </label>
                                    <?php endfor; ?>
                                </div>

                            <!-- 3. Linear Scale (Node Gauge Bar) -->
                            <?php elseif ($q['question_type'] === 'linear_scale'): ?>
                                <div class="gsps-linear-scale-container">
                                    <?php if (!empty($q['rating_low_label']) || !empty($q['rating_high_label'])): ?>
                                    <div class="gsps-scale-ends">
                                        <span><?= htmlspecialchars($q['rating_low_label']) ?></span>
                                        <span><?= htmlspecialchars($q['rating_high_label']) ?></span>
                                    </div>
                                    <?php endif; ?>
                                    <div class="gsps-linear-track">
                                        <?php for ($s = 1; $s <= $steps; $s++): ?>
                                        <label class="gsps-linear-node">
                                            <input type="radio" name="answers[<?= $q['id'] ?>]" value="<?= $s ?>" <?= $req_attr ?>>
                                            <span class="gsps-linear-bullet"><?= $s ?></span>
                                        </label>
                                        <?php endfor; ?>
                                    </div>
                                </div>

                            <?php elseif ($q['question_type'] === 'date'): ?>
                                <input type="date" name="answers[<?= $q['id'] ?>]" class="gsps-control-input" <?= $req_attr ?>>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div style="margin-top:1.5rem;">
                    <button type="submit" class="gsps-btn-primary"><?= i18n_r(GSPS_SLUG . '/lang_Btn_Submit_Survey') ?></button>
                </div>
            </form>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}

function gsps_handle_http_request() {
    $action = $_GET['gsps_action'] ?? $_POST['gsps_action'] ?? '';
    $is_ajax = isset($_GET['gsps_ajax']) || (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');

    if ($action === 'vote_poll') {
        $pid = (int)($_POST['poll_id'] ?? 0);
        $token = $_POST['gsps_token'] ?? '';
        if (!gsps_verify_token($token, 'vote_poll_' . $pid)) {
            $resp = ['ok' => false, 'msg' => i18n_r(GSPS_SLUG . '/lang_Err_Invalid_Security_Token')];
        } else {
            $options = $_POST['options'] ?? [];
            if (!is_array($options)) { $options = [$options]; }
            $resp = gsps_submit_poll_vote($pid, $options);
        }

        if ($is_ajax) {
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode($resp);
            exit;
        }
        $referer = $_SERVER['HTTP_REFERER'] ?? $GLOBALS['SITEURL'];
        header('Location: ' . $referer);
        exit;
    }

    if ($action === 'submit_survey') {
        $sid = (int)($_POST['survey_id'] ?? 0);
        $token = $_POST['gsps_token'] ?? '';
        if (!gsps_verify_token($token, 'submit_survey_' . $sid)) {
            $resp = ['ok' => false, 'msg' => i18n_r(GSPS_SLUG . '/lang_Err_Invalid_Security_Token')];
        } else {
            $answers = $_POST['answers'] ?? [];
            $resp = gsps_submit_survey_response($sid, $answers);
        }

        if ($is_ajax) {
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode($resp);
            exit;
        }
        $referer = $_SERVER['HTTP_REFERER'] ?? $GLOBALS['SITEURL'];
        header('Location: ' . $referer);
        exit;
    }

    if ($action === 'export_csv') {
        $sid = (int)($_GET['survey_id'] ?? 0);
        gsps_export_survey_csv($sid);
        exit;
    }
}