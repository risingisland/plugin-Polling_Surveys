<?php
if (!defined('IN_GS')) { die('You cannot load this page directly.'); }

function gsps_compute_status($item) {
    if ($item['status'] === 'archived') {
        return 'archived';
    }
    if ($item['status'] === 'closed') {
        return 'closed';
    }
    if ($item['status'] === 'draft') {
        return 'draft';
    }
    
    $now = time();
    $start = !empty($item['start_time']) ? (int)$item['start_time'] : null;
    $end   = !empty($item['end_time']) ? (int)$item['end_time'] : null;

    if ($start !== null && $now < $start) {
        return 'scheduled';
    }
    if ($end !== null && $now >= $end) {
        return 'closed';
    }
    return 'active';
}

function gsps_get_all_polls() {
    $db = gsps_get_db();
    $stmt = $db->query("SELECT p.*, 
        (SELECT COUNT(DISTINCT v.id) FROM gsps_poll_votes v WHERE v.poll_id = p.id) as vote_count,
        (SELECT COUNT(*) FROM gsps_poll_options o WHERE o.poll_id = p.id) as option_count
        FROM gsps_polls p ORDER BY p.id DESC");
    $rows = $stmt->fetchAll();
    foreach ($rows as &$r) {
        $r['effective_status'] = gsps_compute_status($r);
    }
    return $rows;
}

function gsps_get_poll($id) {
    $db = gsps_get_db();
    $stmt = $db->prepare("SELECT * FROM gsps_polls WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => (int)$id]);
    $poll = $stmt->fetch();
    if ($poll) {
        $poll['effective_status'] = gsps_compute_status($poll);
        $poll['options'] = gsps_get_poll_options($poll['id']);
    }
    return $poll;
}

function gsps_get_poll_options($poll_id) {
    $db = gsps_get_db();
    $stmt = $db->prepare("SELECT o.*, 
        (SELECT COUNT(*) FROM gsps_poll_votes v WHERE v.option_id = o.id) as votes
        FROM gsps_poll_options o WHERE o.poll_id = :pid ORDER BY o.sort_order ASC, o.id ASC");
    $stmt->execute([':pid' => (int)$poll_id]);
    return $stmt->fetchAll();
}

function gsps_has_user_voted_poll($poll, $voter_cookie_hash) {
    $mode = $poll['restrict_mode'];
    if ($mode === 'none') {
        return false;
    }
    
    $db = gsps_get_db();
    if ($mode === 'cookie') {
        $stmt = $db->prepare("SELECT id FROM gsps_poll_votes WHERE poll_id = :pid AND voter_hash = :vh LIMIT 1");
        $stmt->execute([':pid' => $poll['id'], ':vh' => $voter_cookie_hash]);
        return (bool)$stmt->fetch();
    } elseif ($mode === 'ip') {
        $ip_hash = gsps_get_ip_hash();
        $stmt = $db->prepare("SELECT id FROM gsps_poll_votes WHERE poll_id = :pid AND ip_hash = :iph LIMIT 1");
        $stmt->execute([':pid' => $poll['id'], ':iph' => $ip_hash]);
        return (bool)$stmt->fetch();
    } elseif ($mode === 'session') {
        if (session_status() === PHP_SESSION_NONE) { @session_start(); }
        return !empty($_SESSION['gsps_voted_poll_' . $poll['id']]);
    }
    return false;
}

function gsps_submit_poll_vote($poll_id, array $option_ids) {
    $poll = gsps_get_poll($poll_id);
    if (!$poll) {
        return ['ok' => false, 'msg' => i18n_r(GSPS_SLUG . '/lang_Err_Poll_Not_Found')];
    }

    if ($poll['effective_status'] !== 'active') {
        return ['ok' => false, 'msg' => i18n_r(GSPS_SLUG . '/lang_Err_Poll_Not_Active')];
    }

    $voter_cookie = gsps_get_or_set_voter_cookie('poll', $poll_id);
    if (gsps_has_user_voted_poll($poll, $voter_cookie)) {
        return ['ok' => false, 'msg' => i18n_r(GSPS_SLUG . '/lang_Err_Already_Voted')];
    }

    // Rate limiting verification
    $db = gsps_get_db();
    $rl_window = (int)gsps_get_config('rate_limit_seconds', 15);
    $check_time = time() - $rl_window;
    $ip_hash = gsps_get_ip_hash();
    $rl_stmt = $db->prepare("SELECT id FROM gsps_poll_votes WHERE ip_hash = :iph AND created > :ct LIMIT 1");
    $rl_stmt->execute([':iph' => $ip_hash, ':ct' => $check_time]);
    if ($rl_stmt->fetch()) {
        return ['ok' => false, 'msg' => i18n_r(GSPS_SLUG . '/lang_Err_Rate_Limit')];
    }

    $option_ids = array_filter(array_map('intval', $option_ids));
    if (empty($option_ids)) {
        return ['ok' => false, 'msg' => i18n_r(GSPS_SLUG . '/lang_Err_Select_Option')];
    }

    if (!$poll['allow_multiple'] && count($option_ids) > 1) {
        return ['ok' => false, 'msg' => i18n_r(GSPS_SLUG . '/lang_Err_Single_Only')];
    }

    if ($poll['allow_multiple'] && count($option_ids) > (int)$poll['max_choices']) {
        return ['ok' => false, 'msg' => i18n_r(GSPS_SLUG . '/lang_Err_Max_Choices_Exceeded')];
    }

    // Verify option ownership against poll
    $valid_opts = array_column($poll['options'], 'id');
    foreach ($option_ids as $oid) {
        if (!in_array($oid, $valid_opts, true)) {
            return ['ok' => false, 'msg' => i18n_r(GSPS_SLUG . '/lang_Err_Invalid_Option')];
        }
    }

    try {
        $db->beginTransaction();
        $ins = $db->prepare("INSERT INTO gsps_poll_votes (poll_id, option_id, voter_hash, ip_hash, created) 
                             VALUES (:pid, :oid, :vh, :iph, :now)");
        $now = time();
        foreach ($option_ids as $oid) {
            $ins->execute([
                ':pid' => $poll_id,
                ':oid' => $oid,
                ':vh'  => $voter_cookie,
                ':iph' => $ip_hash,
                ':now' => $now
            ]);
        }
        $db->commit();

        if (session_status() === PHP_SESSION_NONE) { @session_start(); }
        $_SESSION['gsps_voted_poll_' . $poll_id] = true;

        return ['ok' => true, 'msg' => i18n_r(GSPS_SLUG . '/lang_Vote_Recorded')];
    } catch (\Throwable $e) {
        if ($db->inTransaction()) { $db->rollBack(); }
        return ['ok' => false, 'msg' => i18n_r(GSPS_SLUG . '/lang_Err_Vote_Save') . ': ' . $e->getMessage()];
    }
}