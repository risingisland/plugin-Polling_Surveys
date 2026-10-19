<?php
if (!defined('IN_GS')) { die('You cannot load this page directly.'); }

function gsps_get_all_surveys() {
    $db = gsps_get_db();
    $stmt = $db->query("SELECT s.*, 
        (SELECT COUNT(DISTINCT r.id) FROM gsps_survey_responses r WHERE r.survey_id = s.id) as response_count,
        (SELECT COUNT(*) FROM gsps_survey_questions q WHERE q.survey_id = s.id) as question_count
        FROM gsps_surveys s ORDER BY s.id DESC");
    $rows = $stmt->fetchAll();
    foreach ($rows as &$r) {
        $r['effective_status'] = gsps_compute_status($r);
    }
    return $rows;
}

function gsps_get_survey($id) {
    $db = gsps_get_db();
    $stmt = $db->prepare("SELECT * FROM gsps_surveys WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => (int)$id]);
    $survey = $stmt->fetch();
    if ($survey) {
        $survey['effective_status'] = gsps_compute_status($survey);
        $survey['questions'] = gsps_get_survey_questions($survey['id']);
    }
    return $survey;
}

function gsps_get_survey_questions($survey_id) {
    $db = gsps_get_db();
    $stmt = $db->prepare("SELECT * FROM gsps_survey_questions WHERE survey_id = :sid ORDER BY sort_order ASC, id ASC");
    $stmt->execute([':sid' => (int)$survey_id]);
    $questions = $stmt->fetchAll();
    foreach ($questions as &$q) {
        $q['options'] = gsps_get_question_options($q['id']);
    }
    return $questions;
}

function gsps_get_question_options($question_id) {
    $db = gsps_get_db();
    $stmt = $db->prepare("SELECT * FROM gsps_question_options WHERE question_id = :qid ORDER BY sort_order ASC, id ASC");
    $stmt->execute([':qid' => (int)$question_id]);
    return $stmt->fetchAll();
}

function gsps_has_user_answered_survey($survey, $respondent_hash) {
    $mode = $survey['restrict_mode'];
    if ($mode === 'none') {
        return false;
    }
    $db = gsps_get_db();
    if ($mode === 'cookie') {
        $stmt = $db->prepare("SELECT id FROM gsps_survey_responses WHERE survey_id = :sid AND respondent_hash = :rh LIMIT 1");
        $stmt->execute([':sid' => $survey['id'], ':rh' => $respondent_hash]);
        return (bool)$stmt->fetch();
    } elseif ($mode === 'ip') {
        $ip_hash = gsps_get_ip_hash();
        $stmt = $db->prepare("SELECT id FROM gsps_survey_responses WHERE survey_id = :sid AND ip_hash = :iph LIMIT 1");
        $stmt->execute([':sid' => $survey['id'], ':iph' => $ip_hash]);
        return (bool)$stmt->fetch();
    } elseif ($mode === 'session') {
        if (session_status() === PHP_SESSION_NONE) { @session_start(); }
        return !empty($_SESSION['gsps_answered_survey_' . $survey['id']]);
    }
    return false;
}

function gsps_submit_survey_response($survey_id, array $answers_data) {
    $survey = gsps_get_survey($survey_id);
    if (!$survey) {
        return ['ok' => false, 'msg' => i18n_r(GSPS_SLUG . '/lang_Err_Survey_Not_Found')];
    }
    if ($survey['effective_status'] !== 'active') {
        return ['ok' => false, 'msg' => i18n_r(GSPS_SLUG . '/lang_Err_Survey_Not_Active')];
    }

    $respondent_hash = gsps_get_or_set_voter_cookie('survey', $survey_id);
    if (gsps_has_user_answered_survey($survey, $respondent_hash)) {
        return ['ok' => false, 'msg' => i18n_r(GSPS_SLUG . '/lang_Err_Survey_Already_Submitted')];
    }

    // Rate limiting check
    $db = gsps_get_db();
    $rl_window = (int)gsps_get_config('rate_limit_seconds', 15);
    $check_time = time() - $rl_window;
    $ip_hash = gsps_get_ip_hash();
    $rl_stmt = $db->prepare("SELECT id FROM gsps_survey_responses WHERE ip_hash = :iph AND created > :ct LIMIT 1");
    $rl_stmt->execute([':iph' => $ip_hash, ':ct' => $check_time]);
    if ($rl_stmt->fetch()) {
        return ['ok' => false, 'msg' => i18n_r(GSPS_SLUG . '/lang_Err_Rate_Limit')];
    }

    $parsed_records = [];

    foreach ($survey['questions'] as $q) {
        $qid = (int)$q['id'];
        $val = $answers_data[$qid] ?? null;
        $is_req = (bool)$q['is_required'];

        switch ($q['question_type']) {
            case 'radio':
            case 'select':
                $opt_id = (int)$val;
                $valid_opt_ids = array_column($q['options'], 'id');
                if ($is_req && (!$opt_id || !in_array($opt_id, $valid_opt_ids, true))) {
                    return ['ok' => false, 'msg' => sprintf(i18n_r(GSPS_SLUG . '/lang_Err_Req_Question'), htmlspecialchars($q['question_text']))];
                }
                if ($opt_id && in_array($opt_id, $valid_opt_ids, true)) {
                    $parsed_records[] = ['qid' => $qid, 'opt_id' => $opt_id, 'text' => '', 'num' => null];
                }
                break;

            case 'checkbox':
                $opts = is_array($val) ? array_map('intval', $val) : [];
                $valid_opt_ids = array_column($q['options'], 'id');
                if ($is_req && empty($opts)) {
                    return ['ok' => false, 'msg' => sprintf(i18n_r(GSPS_SLUG . '/lang_Err_Req_Question'), htmlspecialchars($q['question_text']))];
                }
                foreach ($opts as $oid) {
                    if (in_array($oid, $valid_opt_ids, true)) {
                        $parsed_records[] = ['qid' => $qid, 'opt_id' => $oid, 'text' => '', 'num' => null];
                    }
                }
                break;

            case 'text':
            case 'textarea':
                $str = trim((string)$val);
                $len = mb_strlen($str, 'UTF-8');
                if ($is_req && $len === 0) {
                    return ['ok' => false, 'msg' => sprintf(i18n_r(GSPS_SLUG . '/lang_Err_Req_Question'), htmlspecialchars($q['question_text']))];
                }
                if ($q['min_length'] > 0 && $len > 0 && $len < $q['min_length']) {
                    return ['ok' => false, 'msg' => sprintf(i18n_r(GSPS_SLUG . '/lang_Err_Min_Length'), htmlspecialchars($q['question_text']), $q['min_length'])];
                }
                if ($q['max_length'] > 0 && $len > $q['max_length']) {
                    return ['ok' => false, 'msg' => sprintf(i18n_r(GSPS_SLUG . '/lang_Err_Max_Length'), htmlspecialchars($q['question_text']), $q['max_length'])];
                }
                if ($len > 0) {
                    $parsed_records[] = ['qid' => $qid, 'opt_id' => null, 'text' => strip_tags($str), 'num' => null];
                }
                break;

            case 'email':
                $email = trim((string)$val);
                if ($is_req && empty($email)) {
                    return ['ok' => false, 'msg' => sprintf(i18n_r(GSPS_SLUG . '/lang_Err_Req_Question'), htmlspecialchars($q['question_text']))];
                }
                if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    return ['ok' => false, 'msg' => sprintf(i18n_r(GSPS_SLUG . '/lang_Err_Invalid_Email'), htmlspecialchars($q['question_text']))];
                }
                if (!empty($email)) {
                    $parsed_records[] = ['qid' => $qid, 'opt_id' => null, 'text' => $email, 'num' => null];
                }
                break;

            case 'numeric':
                $num = trim((string)$val);
                if ($is_req && $num === '') {
                    return ['ok' => false, 'msg' => sprintf(i18n_r(GSPS_SLUG . '/lang_Err_Req_Question'), htmlspecialchars($q['question_text']))];
                }
                if ($num !== '') {
                    if (!is_numeric($num)) {
                        return ['ok' => false, 'msg' => sprintf(i18n_r(GSPS_SLUG . '/lang_Err_Invalid_Numeric'), htmlspecialchars($q['question_text']))];
                    }
                    $fval = (float)$num;
                    if ($q['min_val'] !== null && $fval < $q['min_val']) {
                        return ['ok' => false, 'msg' => sprintf(i18n_r(GSPS_SLUG . '/lang_Err_Min_Val'), htmlspecialchars($q['question_text']), $q['min_val'])];
                    }
                    if ($q['max_val'] !== null && $fval > $q['max_val']) {
                        return ['ok' => false, 'msg' => sprintf(i18n_r(GSPS_SLUG . '/lang_Err_Max_Val'), htmlspecialchars($q['question_text']), $q['max_val'])];
                    }
                    $parsed_records[] = ['qid' => $qid, 'opt_id' => null, 'text' => $num, 'num' => $fval];
                }
                break;

            case 'yes_no':
                $yn = strtolower(trim((string)$val));
                if ($is_req && !in_array($yn, ['yes', 'no'], true)) {
                    return ['ok' => false, 'msg' => sprintf(i18n_r(GSPS_SLUG . '/lang_Err_Req_Question'), htmlspecialchars($q['question_text']))];
                }
                if (in_array($yn, ['yes', 'no'], true)) {
                    $parsed_records[] = ['qid' => $qid, 'opt_id' => null, 'text' => $yn, 'num' => null];
                }
                break;

            case 'rating':
            case 'star':
            case 'linear_scale':
                $score = (int)$val;
                $max_steps = $q['rating_steps'] > 0 ? (int)$q['rating_steps'] : 5;
                if ($is_req && ($score < 1 || $score > $max_steps)) {
                    return ['ok' => false, 'msg' => sprintf(i18n_r(GSPS_SLUG . '/lang_Err_Req_Question'), htmlspecialchars($q['question_text']))];
                }
                if ($score >= 1 && $score <= $max_steps) {
                    $parsed_records[] = ['qid' => $qid, 'opt_id' => null, 'text' => (string)$score, 'num' => (float)$score];
                }
                break;

            case 'date':
                $dt = trim((string)$val);
                if ($is_req && empty($dt)) {
                    return ['ok' => false, 'msg' => sprintf(i18n_r(GSPS_SLUG . '/lang_Err_Req_Question'), htmlspecialchars($q['question_text']))];
                }
                if (!empty($dt)) {
                    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dt)) {
                        return ['ok' => false, 'msg' => sprintf(i18n_r(GSPS_SLUG . '/lang_Err_Invalid_Date'), htmlspecialchars($q['question_text']))];
                    }
                    $parsed_records[] = ['qid' => $qid, 'opt_id' => null, 'text' => $dt, 'num' => null];
                }
                break;
        }
    }

    try {
        $db->beginTransaction();
        $ins_resp = $db->prepare("INSERT INTO gsps_survey_responses (survey_id, respondent_hash, ip_hash, created) 
                                 VALUES (:sid, :rh, :iph, :now)");
        $ins_resp->execute([
            ':sid' => $survey_id,
            ':rh'  => $respondent_hash,
            ':iph' => $ip_hash,
            ':now' => time()
        ]);
        $resp_id = (int)$db->lastInsertId();

        $ins_ans = $db->prepare("INSERT INTO gsps_response_answers (response_id, question_id, option_id, text_val, numeric_val) 
                                VALUES (:rid, :qid, :oid, :txt, :num)");
        foreach ($parsed_records as $rec) {
            $ins_ans->execute([
                ':rid' => $resp_id,
                ':qid' => $rec['qid'],
                ':oid' => $rec['opt_id'],
                ':txt' => $rec['text'],
                ':num' => $rec['num']
            ]);
        }
        $db->commit();

        if (session_status() === PHP_SESSION_NONE) { @session_start(); }
        $_SESSION['gsps_answered_survey_' . $survey_id] = true;

        $msg = !empty($survey['completion_msg']) ? $survey['completion_msg'] : i18n_r(GSPS_SLUG . '/lang_Survey_Default_Completed');
        return ['ok' => true, 'msg' => $msg];
    } catch (\Throwable $e) {
        if ($db->inTransaction()) { $db->rollBack(); }
        return ['ok' => false, 'msg' => i18n_r(GSPS_SLUG . '/lang_Err_Response_Save') . ': ' . $e->getMessage()];
    }
}