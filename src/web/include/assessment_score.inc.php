<?php
// 수행평가 점수. 문제마다 배점(assessment_problem.points)이 있고,
// 자동 채점 점수 = 가장 높은 통과율 × 배점(정답이면 배점 전부), 선생님이 적은 수동 점수(assessment_manual_score)가 있으면 그 점수를 최종 점수로 쓴다.
// 만든 사람이 점수를 공개하면(assessment.settings의 score_open) 끝난 회차에서 학생이 자기 점수만 본다.
require_once(dirname(__FILE__) . "/db_info.inc.php");

// 회차(대회)가 속한 수행평가의 점수가 공개되었는지 확인한다.
function gs_assessment_score_open($cid) {
	$r = pdo_query("SELECT a.settings FROM assessment_session s INNER JOIN assessment a ON a.assessment_id=s.assessment_id WHERE s.contest_id=? AND a.defunct='N'", intval($cid));
	if (!is_array($r) || empty($r) || !$r[0][0]) return false;
	$s = json_decode($r[0][0], true);
	return is_array($s) && !empty($s['score_open']);
}

// 회차의 문제 목록과 배점. [num, problem_id, title, points] 배열. 배점 열이 아직 없으면(DB 업데이트 전) 0점으로 본다.
function gs_assessment_problems($cid) {
	$cid = intval($cid);
	$problems = pdo_query("SELECT cp.num, cp.problem_id, IFNULL(cp.title, p.title) title FROM contest_problem cp LEFT JOIN problem p ON p.problem_id=cp.problem_id WHERE cp.contest_id=? ORDER BY cp.num", $cid);
	$points = pdo_query("SELECT ap.problem_id, ap.points FROM assessment_problem ap INNER JOIN assessment_session s ON s.assessment_id=ap.assessment_id WHERE s.contest_id=?", $cid);
	$map = array();
	if (is_array($points)) foreach ($points as $x) $map[intval($x['problem_id'])] = intval($x['points']);
	$rows = array();
	if (is_array($problems)) foreach ($problems as $p) {
		$pid = intval($p['problem_id']);
		$rows[] = array("num" => intval($p['num']), "problem_id" => $pid, "title" => $p['title'], "points" => isset($map[$pid]) ? $map[$pid] : 0);
	}
	return $rows;
}

// 자동 채점 기록. [user_id][problem_id] => [best(최고 통과율), result(가장 좋은 결과), submits]. $user_id를 주면 그 학생만 센다.
function gs_assessment_auto($cid, $user_id = null) {
	$sql = "SELECT user_id, problem_id, MAX(pass_rate) best, MIN(result) best_result, COUNT(*) submits FROM solution WHERE contest_id=? AND result>=4";
	$args = array(intval($cid));
	if ($user_id !== null) { $sql .= " AND user_id=?"; $args[] = $user_id; }
	$r = call_user_func_array("pdo_query", array_merge(array($sql . " GROUP BY user_id, problem_id"), $args));
	$out = array();
	if (is_array($r)) foreach ($r as $x) $out[$x['user_id']][intval($x['problem_id'])] = array("best" => floatval($x['best']), "result" => intval($x['best_result']), "submits" => intval($x['submits']));
	return $out;
}

// 수동 점수. [user_id][problem_id] => 점수. 표가 아직 없으면(DB 업데이트 전) 빈 배열.
function gs_assessment_manual($cid, $user_id = null) {
	$sql = "SELECT user_id, problem_id, score FROM assessment_manual_score WHERE contest_id=?";
	$args = array(intval($cid));
	if ($user_id !== null) { $sql .= " AND user_id=?"; $args[] = $user_id; }
	$r = call_user_func_array("pdo_query", array_merge(array($sql), $args));
	$out = array();
	if (is_array($r)) foreach ($r as $x) $out[$x['user_id']][intval($x['problem_id'])] = intval($x['score']);
	return $out;
}

// 자동 채점 점수: 정답이면 배점 전부, 아니면 가장 높은 통과율 × 배점(반올림).
function gs_assessment_auto_score($auto, $points) {
	if (!$auto) return 0;
	if ($auto['result'] == 4) return $points;
	return (int)round(max(0, min(1, $auto['best'])) * $points);
}

// 학생 한 명의 회차 점수를 문제별로 계산한다. $auto, $manual은 그 학생의 [problem_id] 배열.
function gs_assessment_score_rows($problems, $auto, $manual) {
	$rows = array();
	$total = 0;
	$max = 0;
	foreach ($problems as $p) {
		$pid = $p['problem_id'];
		$a = isset($auto[$pid]) ? $auto[$pid] : null;
		$auto_score = gs_assessment_auto_score($a, $p['points']);
		$is_manual = isset($manual[$pid]);
		$score = $is_manual ? $manual[$pid] : $auto_score;
		$total += $score;
		$max += $p['points'];
		$rows[] = array_merge($p, array(
			"auto" => $auto_score,
			"manual" => $is_manual ? $manual[$pid] : null,
			"score" => $score,
			"result" => $a ? $a['result'] : -1,
			"submits" => $a ? $a['submits'] : 0,
		));
	}
	return array($rows, $total, $max);
}

// 로그인한 학생 자신의 회차 점수.
function gs_assessment_my_score($cid, $user_id) {
	$auto = gs_assessment_auto($cid, $user_id);
	$manual = gs_assessment_manual($cid, $user_id);
	return gs_assessment_score_rows(gs_assessment_problems($cid),
		isset($auto[$user_id]) ? $auto[$user_id] : array(),
		isset($manual[$user_id]) ? $manual[$user_id] : array());
}
