<?php
if (!defined('IN_GS')) { die('You cannot load this page directly.'); }

function gsps_get_db() {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    if (!extension_loaded('pdo') || !extension_loaded('pdo_sqlite')) {
        throw new RuntimeException(i18n_r(GSPS_SLUG . '/lang_Err_No_SQLite_Driver'));
    }

    $dir = dirname(GSPS_DB_PATH);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }

    if (!is_writable($dir) && !file_exists(GSPS_DB_PATH)) {
        throw new RuntimeException(i18n_r(GSPS_SLUG . '/lang_Err_Db_Dir_Not_Writable') . ': ' . htmlspecialchars($dir));
    }

    $dsn = 'sqlite:' . GSPS_DB_PATH;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT            => 5,
    ];

    $pdo = new PDO($dsn, null, null, $options);
    $pdo->exec('PRAGMA foreign_keys = ON;');
    $pdo->exec('PRAGMA journal_mode = WAL;');
    $pdo->exec('PRAGMA busy_timeout = 5000;');

    return $pdo;
}

function gsps_init_db() {
    try {
        $db = gsps_get_db();
    } catch (\Throwable $e) {
        return $e->getMessage();
    }

    try {
        $db->beginTransaction();

        // 1. Config Table
        $db->exec("CREATE TABLE IF NOT EXISTS gsps_config (
            key TEXT PRIMARY KEY,
            val TEXT NOT NULL
        );");

        // 2. Polls Table
        $db->exec("CREATE TABLE IF NOT EXISTS gsps_polls (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            description TEXT NOT NULL DEFAULT '',
            status TEXT NOT NULL DEFAULT 'draft',
            allow_multiple INTEGER NOT NULL DEFAULT 0,
            max_choices INTEGER NOT NULL DEFAULT 1,
            restrict_mode TEXT NOT NULL DEFAULT 'cookie',
            results_visibility TEXT NOT NULL DEFAULT 'after_vote',
            start_time INTEGER NULL,
            end_time INTEGER NULL,
            msg_before TEXT NOT NULL DEFAULT '',
            msg_after TEXT NOT NULL DEFAULT '',
            created INTEGER NOT NULL DEFAULT (strftime('%s','now')),
            updated INTEGER NOT NULL DEFAULT (strftime('%s','now'))
        );");

        // 3. Poll Options Table
        $db->exec("CREATE TABLE IF NOT EXISTS gsps_poll_options (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            poll_id INTEGER NOT NULL REFERENCES gsps_polls(id) ON DELETE CASCADE,
            option_text TEXT NOT NULL,
            sort_order INTEGER NOT NULL DEFAULT 0
        );");

        // 4. Poll Votes Table
        $db->exec("CREATE TABLE IF NOT EXISTS gsps_poll_votes (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            poll_id INTEGER NOT NULL REFERENCES gsps_polls(id) ON DELETE CASCADE,
            option_id INTEGER NOT NULL REFERENCES gsps_poll_options(id) ON DELETE CASCADE,
            voter_hash TEXT NOT NULL DEFAULT '',
            ip_hash TEXT NOT NULL DEFAULT '',
            created INTEGER NOT NULL DEFAULT (strftime('%s','now'))
        );");

        // 5. Surveys Table
        $db->exec("CREATE TABLE IF NOT EXISTS gsps_surveys (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            description TEXT NOT NULL DEFAULT '',
            intro_text TEXT NOT NULL DEFAULT '',
            completion_msg TEXT NOT NULL DEFAULT '',
            status TEXT NOT NULL DEFAULT 'draft',
            restrict_mode TEXT NOT NULL DEFAULT 'cookie',
            show_progress INTEGER NOT NULL DEFAULT 1,
            start_time INTEGER NULL,
            end_time INTEGER NULL,
            created INTEGER NOT NULL DEFAULT (strftime('%s','now')),
            updated INTEGER NOT NULL DEFAULT (strftime('%s','now'))
        );");

        // 6. Survey Questions Table
        $db->exec("CREATE TABLE IF NOT EXISTS gsps_survey_questions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            survey_id INTEGER NOT NULL REFERENCES gsps_surveys(id) ON DELETE CASCADE,
            question_type TEXT NOT NULL,
            question_text TEXT NOT NULL,
            help_text TEXT NOT NULL DEFAULT '',
            is_required INTEGER NOT NULL DEFAULT 0,
            min_val INTEGER NULL,
            max_val INTEGER NULL,
            min_length INTEGER NOT NULL DEFAULT 0,
            max_length INTEGER NOT NULL DEFAULT 0,
            rating_steps INTEGER NOT NULL DEFAULT 5,
            rating_low_label TEXT NOT NULL DEFAULT '',
            rating_high_label TEXT NOT NULL DEFAULT '',
            sort_order INTEGER NOT NULL DEFAULT 0
        );");

        // 7. Question Options Table
        $db->exec("CREATE TABLE IF NOT EXISTS gsps_question_options (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            question_id INTEGER NOT NULL REFERENCES gsps_survey_questions(id) ON DELETE CASCADE,
            option_text TEXT NOT NULL,
            sort_order INTEGER NOT NULL DEFAULT 0
        );");

        // 8. Survey Responses Table
        $db->exec("CREATE TABLE IF NOT EXISTS gsps_survey_responses (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            survey_id INTEGER NOT NULL REFERENCES gsps_surveys(id) ON DELETE CASCADE,
            respondent_hash TEXT NOT NULL DEFAULT '',
            ip_hash TEXT NOT NULL DEFAULT '',
            created INTEGER NOT NULL DEFAULT (strftime('%s','now'))
        );");

        // 9. Response Answers Table
        $db->exec("CREATE TABLE IF NOT EXISTS gsps_response_answers (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            response_id INTEGER NOT NULL REFERENCES gsps_survey_responses(id) ON DELETE CASCADE,
            question_id INTEGER NOT NULL REFERENCES gsps_survey_questions(id) ON DELETE CASCADE,
            option_id INTEGER NULL REFERENCES gsps_question_options(id) ON DELETE CASCADE,
            text_val TEXT NOT NULL DEFAULT '',
            numeric_val REAL NULL
        );");

        // Indexes for high performance
        $db->exec("CREATE INDEX IF NOT EXISTS idx_poll_votes_poll ON gsps_poll_votes(poll_id);");
        $db->exec("CREATE INDEX IF NOT EXISTS idx_poll_votes_opt ON gsps_poll_votes(option_id);");
        $db->exec("CREATE INDEX IF NOT EXISTS idx_poll_opts_poll ON gsps_poll_options(poll_id, sort_order);");
        $db->exec("CREATE INDEX IF NOT EXISTS idx_survey_q_survey ON gsps_survey_questions(survey_id, sort_order);");
        $db->exec("CREATE INDEX IF NOT EXISTS idx_survey_resp_survey ON gsps_survey_responses(survey_id);");
        $db->exec("CREATE INDEX IF NOT EXISTS idx_resp_ans_resp ON gsps_response_answers(response_id);");
        $db->exec("CREATE INDEX IF NOT EXISTS idx_resp_ans_q ON gsps_response_answers(question_id);");

        // Default Configs
        $checkCfg = $db->prepare("SELECT val FROM gsps_config WHERE key = :k");
        $checkCfg->execute([':k' => 'db_version']);
        if (!$checkCfg->fetch()) {
            $insertCfg = $db->prepare("INSERT INTO gsps_config (key, val) VALUES (:k, :v)");
            $insertCfg->execute([':k' => 'db_version', ':v' => '1.0']);
            $insertCfg->execute([':k' => 'timezone', ':v' => 'UTC']);
            $insertCfg->execute([':k' => 'rate_limit_seconds', ':v' => '15']);
        }

        $db->commit();
        return true;
    } catch (\Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        return $e->getMessage();
    }
}

function gsps_get_config($key, $default = '') {
    try {
        $db = gsps_get_db();
        $stmt = $db->prepare("SELECT val FROM gsps_config WHERE key = :k");
        $stmt->execute([':k' => $key]);
        $row = $stmt->fetch();
        return $row ? $row['val'] : $default;
    } catch (\Throwable $e) {
        return $default;
    }
}

function gsps_set_config($key, $val) {
    $db = gsps_get_db();
    $stmt = $db->prepare("INSERT INTO gsps_config (key, val) VALUES (:k, :v) ON CONFLICT(key) DO UPDATE SET val = excluded.val");
    return $stmt->execute([':k' => $key, ':v' => (string)$val]);
}