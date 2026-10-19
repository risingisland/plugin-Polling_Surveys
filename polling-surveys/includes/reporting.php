<?php
if (!defined('IN_GS')) { die('You cannot load this page directly.'); }

function gsps_export_survey_csv($survey_id) {
    if (!function_exists('cookie_check') || !cookie_check()) {
        header('HTTP/1.1 403 Forbidden');
        die('Forbidden');
    }
    
    $token = $_GET['token'] ?? '';
    if (!gsps_verify_token($token, 'export_survey_' . $survey_id)) {
        header('HTTP/1.1 403 Forbidden');
        die('Invalid security token.');
    }

    $survey = gsps_get_survey($survey_id);
    if (!$survey) {
        header('HTTP/1.1 404 Not Found');
        die('Survey not found.');
    }

    $filename = 'survey-' . $survey_id . '-' . date('Y-m-d-His') . '.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $out = fopen('php://output', 'w');
    // Write UTF-8 BOM for Microsoft Excel compatibility
    fputs($out, "\xEF\xBB\xBF");

    // CSV Header row: Response ID, Date, Questions...
    $headers = [
        i18n_r(GSPS_SLUG . '/lang_Header_Resp_ID'),
        i18n_r(GSPS_SLUG . '/lang_Header_Date')
    ];
    foreach ($survey['questions'] as $q) {
        $headers[] = gsps_sanitize_csv_cell($q['question_text']);
    }
    fputcsv($out, $headers);

    $db = gsps_get_db();
    $resp_stmt = $db->prepare("SELECT id, created FROM gsps_survey_responses WHERE survey_id = :sid ORDER BY id ASC");
    $resp_stmt->execute([':sid' => $survey_id]);

    $ans_stmt = $db->prepare("SELECT a.*, o.option_text 
                              FROM gsps_response_answers a 
                              LEFT JOIN gsps_question_options o ON a.option_id = o.id 
                              WHERE a.response_id = :rid");

    while ($r = $resp_stmt->fetch()) {
        $row = [
            $r['id'],
            date('Y-m-d H:i:s', (int)$r['created'])
        ];

        $ans_stmt->execute([':rid' => $r['id']]);
        $answers = $ans_stmt->fetchAll();

        $by_question = [];
        foreach ($answers as $a) {
            $qid = $a['question_id'];
            if (!isset($by_question[$qid])) {
                $by_question[$qid] = [];
            }
            if ($a['option_id'] !== null && !empty($a['option_text'])) {
                $by_question[$qid][] = $a['option_text'];
            } elseif ($a['numeric_val'] !== null) {
                $by_question[$qid][] = (string)$a['numeric_val'];
            } else {
                $by_question[$qid][] = $a['text_val'];
            }
        }

        foreach ($survey['questions'] as $q) {
            $qid = $q['id'];
            $val = isset($by_question[$qid]) ? implode(', ', $by_question[$qid]) : '';
            $row[] = gsps_sanitize_csv_cell($val);
        }

        fputcsv($out, $row);
    }

    fclose($out);
    exit;
}