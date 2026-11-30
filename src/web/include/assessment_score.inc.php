<?php
// 수행평가 점수 공개. 만든 사람이나 관리자가 점수를 공개하면(assessment.settings의 score_open) 끝난 회차에서 학생이 자기 점수만 본다.
// 점수는 OI 방식으로 문제마다 가장 높은 통과율 x 100점이다(contestrank5.php와 같은 기준).
require_once(dirname(__FILE__) . "/db_info.inc.php");

// 회차(대회)가 속한 수행평가의 점수가 공개되었는지 확인한다.
function gs_assessment_score_open($cid) {
	$r = pdo_query("SELECT a.settings FROM assessment_session s INNER JOIN assessment a ON a.assessment_id=s.assessment_id WHERE s.contest_id=? AND a.defunct='N'", intval($cid));
	if (empty($r) || !$r[0][0]) return false;
	$s = json_decode($r[0][0], true);
	return is_array($s) && !empty($s['score_open']);
}

// 한 학생의 회차 점수. 문제별 [num, problem_id, title, best(최고 통과율), result(가장 좋은 결과), submits]과 합계를 돌려준다.
function gs_assessment_my_score($cid, $user_id) {
	$cid = intval($cid);
	$problems = pdo_query("SELECT cp.num, cp.problem_id, IFNULL(cp.title, p.title) title FROM contest_problem cp LEFT JOIN problem p ON p.problem_id=cp.problem_id WHERE cp.contest_id=? ORDER BY cp.num", $cid);
	$stat = pdo_query("SELECT num, MAX(pass_rate) best, MIN(CASE WHEN result>=4 THEN result ELSE 99 END) best_result, COUNT(*) submits FROM solution WHERE contest_id=? AND user_id=? AND result>=4 GROUP BY num", $cid, $user_id);
	$by_num = array();
	if (!empty($stat)) foreach ($stat as $s) $by_num[intval($s['num'])] = $s;
	$rows = array();
	$total = 0;
	if (!empty($problems)) foreach ($problems as $p) {
		$num = intval($p['num']);
		$s = isset($by_num[$num]) ? $by_num[$num] : null;
		$score = $s ? (int)round(floatval($s['best']) * 100) : 0;
		if ($s && intval($s['best_result']) == 4) $score = 100;
		$total += $score;
		$rows[] = array(
			"num" => $num,
			"problem_id" => intval($p['problem_id']),
			"title" => $p['title'],
			"score" => $score,
			"result" => $s ? intval($s['best_result']) : -1,
			"submits" => $s ? intval($s['submits']) : 0,
		);
	}
	return array($rows, $total, count($rows) * 100);
}
