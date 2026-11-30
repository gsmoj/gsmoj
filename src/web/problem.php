<?php
$cache_time = 10;
$OJ_CACHE_SHARE = false;

require_once('./include/db_info.inc.php');
// 로그인하지 않으면 답안 작성 칸에 로그인 안내가 뜨므로, 문제 화면을 열기 전에 로그인 페이지로 보낸다.
if (!isset($_SESSION[$OJ_NAME . '_' . 'user_id']) && !(isset($OJ_GUEST) && $OJ_GUEST)) {
    header('Location: loginpage.php');
    exit(0);
}

require_once('./include/cache_start.php');
require_once('./include/db_info.inc.php');
require_once('./include/bbcode.php');
require_once('./include/const.inc.php');
require_once('./include/my_func.inc.php');
require_once('./include/setlang.php');
if (isset($OJ_LANG)) {
    require_once("./lang/$OJ_LANG.php");
}

$now = date("Y-m-d H:i", time());

if (isset($_GET['cid']))
    $ucid = "&cid=" . intval($_GET['cid']);
else
    $ucid = "";

$pr_flag = false;
$co_flag = false;

if (isset($_GET['id'])) {
    //practice
    $id = intval($_GET['id']);
    //require("oj-header.php");

    $sql = "select c.contest_id,c.title,c.contest_type,c.user_id from contest c inner join contest_problem cp on c.contest_id=cp.contest_id and cp.problem_id=?  WHERE ( c.`end_time`>'$now' and c.defunct='N' ) or c.`private`='1' ";
    $used_in_contests = pdo_query($sql, $id);

    if (isset($_SESSION[$OJ_NAME . '_' . 'administrator']) || isset($_SESSION[$OJ_NAME . '_' . 'problem_verifiter']) || isset($_SESSION[$OJ_NAME . '_' . 'contest_creator']) || isset($_SESSION[$OJ_NAME . '_' . 'problem_editor']) || isset($_SESSION[$OJ_NAME . '_p' . $id]))  // 문제 권한(pNNNN)이 있는 교사는 비공개 문제를 미리 볼 수 있다.
	{
		$sql = "SELECT * FROM `problem` WHERE `problem_id`=?";
		$result = pdo_query($sql, $id);
	}else if ($OJ_FREE_PRACTICE){
        $sql = "SELECT * FROM `problem` WHERE defunct='N' and `problem_id`=?";
		$result = pdo_query($sql, $id);
	}else{
        // 공개(published_at)한 수행평가의 회차는 비공개 대회여도 문제를 가리지 않는다.
        $sql = "SELECT * FROM `problem` WHERE `problem_id`=? AND `defunct`='N' AND NOT EXISTS (
            SELECT 1 FROM `contest_problem` cp
            INNER JOIN `contest` c ON cp.contest_id=c.contest_id
            WHERE cp.problem_id=? AND (c.end_time>'$now' AND c.defunct='N' OR c.private='1' AND NOT EXISTS (
                SELECT 1 FROM `assessment_session` gs INNER JOIN `assessment` ga ON ga.assessment_id=gs.assessment_id
                WHERE gs.contest_id=c.contest_id AND ga.published_at IS NOT NULL
            ))
        )";        //////////  people should not see the problem used in contest before they end by modifying url in browser address bar
    /////////   if you give students opportunities to test their result out side the contest ,they can bypass the penalty time of 20 mins for
    /////////   each non-AC sumbission in contest. if you give them opportunities to view problems before exam ,they will ask classmates to write
    /////////   code for them in advance, if you want to share private contest problem to practice you should modify the contest into public
		$result = pdo_query($sql, $id, $id);
	}
    $pr_flag = true;
    
} else if (isset($_GET['cid']) && isset($_GET['pid'])) {
    //contest
    $cid = intval($_GET['cid']);
    $pid = intval($_GET['pid']);
    require_once("contest-check.php");
    if (isset($_SESSION[$OJ_NAME . '_' . 'administrator']) || isset($_SESSION[$OJ_NAME . '_' . 'contest_creator']) || isset($_SESSION[$OJ_NAME . '_' . 'problem_editor']) || $gs_assessment_preview)  // 회차 관리자(교사)의 수행평가 미리 보기
        $sql = "SELECT langmask,private,defunct FROM `contest` WHERE `contest_id`=?";
    else
        $sql = "SELECT langmask,private,defunct FROM `contest` WHERE `defunct`='N' AND `contest_id`=? AND (`start_time`<='$now' AND ('$now'<`end_time` or private='N') )";

    $result = pdo_query($sql, $cid);
    $rows_cnt = empty($result) ? 0 : count($result);
    if (empty($result) && !$OJ_FREE_PRACTICE && !isset($_SESSION[$OJ_NAME . '_administrator']) && !isset($_SESSION[$OJ_NAME . "_c" . $cid])) {
        $view_errors = "<title>$MSG_CONTEST</title><h2>$MSG_NO_SUCH_CONTEST</h2>";
        require("template/" . $OJ_TEMPLATE . "/error.php");
        exit(0);
    }

    $row = ($result[0]);
    $contest_ok = true;

    if ($row[1] && !isset($_SESSION[$OJ_NAME . '_' . 'c' . $cid]) && !$gs_assessment_preview)
        $contest_ok = false;

    if ($row[2] == 'Y')
        $contest_ok = false;

    if (isset($_SESSION[$OJ_NAME . '_' . 'administrator']) || isset($_SESSION[$OJ_NAME . '_' . 'contest_creator']) || isset($_SESSION[$OJ_NAME . '_' . 'problem_editor']))
        $contest_ok = true;

    $ok_cnt = $rows_cnt == 1;
    $langmask = $row[0];

    if (!$contest_ok) {
        //not started
        $view_errors = $MSG_NO_SUCH_CONTEST;
        require("template/" . $OJ_TEMPLATE . "/error.php");
        exit(0);
    } else {
        //started
//	$sql = "SELECT * FROM `problem` WHERE `defunct`='N' AND `problem_id`=(  // <- defunct problem not in list
//	$sql = "SELECT * FROM `problem` WHERE `problem_id`=(    // <-- defunct problem in list for contest but, not in list for practice
        $sql = "SELECT * FROM `problem` WHERE `problem_id`=(
			SELECT `problem_id` FROM `contest_problem` WHERE `contest_id`=? AND `num`=?
		)";

        $result = pdo_query($sql, $cid, $pid);
        $id = $result[0]['problem_id'];
    }

    //public
    if (!$contest_ok) {
        $view_errors = $MSG_NOT_INVITED;
        require("template/" . $OJ_TEMPLATE . "/error.php");
        exit(0);
    }

    $co_flag = true;
} else {
    $view_errors = "<title>$MSG_NO_SUCH_PROBLEM</title><h2>$MSG_NO_SUCH_PROBLEM</h2>";
    require("template/" . $OJ_TEMPLATE . "/error.php");
    exit(0);
}

if (count($result) != 1) {
    $view_errors = "";

    if (isset($_GET['id'])) {
        $id = intval($_GET['id']);

        if (count($used_in_contests) > 0) {

            if (!(isset($OJ_EXAM_CONTEST_ID) || isset($OJ_ON_SITE_CONTEST_ID))) {
                // 수행평가에 쓰인 문제는 대회가 아니라 수행평가로 안내한다.
                $gs_used_assessment = 0;
                foreach ($used_in_contests as $contests) {
                    if ((intval($contests[2]) & 512) != 0) $gs_used_assessment++;
                }
                $gs_assessment_word = isset($MSG_ASSESSMENT) ? $MSG_ASSESSMENT : "수행평가";
                $gs_used_label = $gs_used_assessment == 0 ? "" : ($gs_used_assessment == count($used_in_contests) ? $gs_assessment_word : $MSG_CONTEST . "·" . $gs_assessment_word);
                $view_errors .= "<hr><br>" . ($gs_used_label == "" ? $MSG_PROBLEM_USED_IN : str_replace($MSG_CONTEST, $gs_used_label, $MSG_PROBLEM_USED_IN)) . ":";
                foreach ($used_in_contests as $contests) {
                    if ((intval($contests[2]) & 512) != 0 && !can_access_assessment($contests[0], $contests[3])) continue;  // 볼 권한이 없는 수행평가의 제목은 숨긴다.
                    $view_errors .= "<a class='label label-warning' href='contest.php?cid=" . $contests[0] . "'>" . $contests[1] . " </a><br>";

                }
                //echo "</div>";
            }

        } else {
            $view_title = "<title>$MSG_NO_SUCH_PROBLEM!</title>";
            $view_errors .= "<h2>$MSG_NO_SUCH_PROBLEM!</h2>";
        }
    } else {
        $view_title = "<title>$MSG_NO_SUCH_PROBLEM!</title>";
        $view_errors .= "<h2>$MSG_NO_SUCH_PROBLEM!</h2>";
    }
    if (!(isset($_SESSION[$OJ_NAME . '_administrator']) || isset($_SESSION[$OJ_NAME . '_problem_editor']))) {
        // 비공개 대회·수행평가에 쓰인 문제는 공용 안내 화면으로 막고, 볼 수 있는 대회·수행평가가 있으면 바로 가는 버튼을 보여 준다.
        if (isset($_GET['id']) && count($used_in_contests) > 0 && file_exists("template/" . $OJ_TEMPLATE . "/notice.php")) {
            $gs_notice_icon = "lock";
            $gs_used_assessment = 0;
            foreach ($used_in_contests as $contests) if ((intval($contests[2]) & 512) != 0) $gs_used_assessment++;
            $gs_notice_title = $gs_used_assessment > 0 && isset($MSG_ASSESSMENT_PRIVATE_PROBLEM) ? $MSG_ASSESSMENT_PRIVATE_PROBLEM : (isset($MSG_PRIVATE_PROBLEM) ? $MSG_PRIVATE_PROBLEM : $MSG_PROBLEM_USED_IN);
            $gs_notice_detail = $gs_used_assessment > 0 && isset($MSG_ASSESSMENT_PRIVATE_PROBLEM_DETAIL) ? $MSG_ASSESSMENT_PRIVATE_PROBLEM_DETAIL : (isset($MSG_PRIVATE_PROBLEM_DETAIL) ? $MSG_PRIVATE_PROBLEM_DETAIL : "");
            if (!(isset($OJ_EXAM_CONTEST_ID) || isset($OJ_ON_SITE_CONTEST_ID))) {
                $gs_notice_links = "";
                foreach ($used_in_contests as $contests) {
                    if ((intval($contests[2]) & 512) != 0 && !can_access_assessment($contests[0], $contests[3])) continue;  // 볼 권한이 없는 수행평가의 제목은 숨긴다.
                    $gs_notice_links .= "<a class='ui basic button gs-notice-link' href='contest.php?cid=" . intval($contests[0]) . "'>" . $contests[1] . "</a>";
                }
                if ($gs_notice_links !== "")
                    $gs_notice_detail .= "<span class='gs-notice-links'><small>" . (isset($MSG_PRIVATE_PROBLEM_GO) ? $MSG_PRIVATE_PROBLEM_GO : "") . "</small>" . $gs_notice_links . "</span>";
            }
            $gs_notice_back_url = "problemset.php";
            $gs_notice_back_label = isset($MSG_PROBLEM_LIST_BACK) ? $MSG_PROBLEM_LIST_BACK : $MSG_PROBLEMS;
            require("template/" . $OJ_TEMPLATE . "/notice.php");
            exit(0);
        }
        require("template/" . $OJ_TEMPLATE . "/error.php");
        exit(0);
    }
} else {
    $row = $result[0];
    $view_title = $row['title'];
}
// 일반 사용자에게는 관리자 계정의 제출(문제 등록 때 넣은 풀이 등)을 뺀 제출·정답 수를 보여 준다.
if (isset($row['problem_id'])) {
    $gs_admin_cnt = gs_admin_problem_counts(array($row['problem_id']));
    if (isset($gs_admin_cnt[intval($row['problem_id'])])) {
        list($gs_sub, $gs_ac) = $gs_admin_cnt[intval($row['problem_id'])];
        $row['submit'] = max(0, intval($row['submit']) - $gs_sub);
        $row['accepted'] = max(0, intval($row['accepted']) - $gs_ac);
    }
}
$flag = false;
if (isset($OJ_NOIP_KEYWORD) && $OJ_NOIP_KEYWORD) {
    // 현재 문제가 NOIP 모드 대회에 쓰이는지 확인하고, 쓰이면 정답 수를 표시하지 않는다. 2020.7.11 by ivan_zhou
    //$now =  date('Y-m-d H:i', time());
    $sql = "select 1 from `contest_problem` where (`problem_id`= ? ) and `contest_id` IN (select `contest_id` from `contest` where `start_time` < ? and `end_time` > ? and `title` like ?)";
    $rrs = pdo_query($sql, $id, $now, $now, "%$OJ_NOIP_KEYWORD%");
    $flag = !empty($rrs);
}
if ($flag || problem_locked($id, 28)) {
    $row['accepted'] = '<font color="red"> ? </font>';
    $row['submit'] = '<font color="red"> ? </font>';

    // $OJ_NOIP_TISHI 조건으로 힌트 표시 여부를 정한다.
    if (isset($OJ_NOIP_HINT) && $OJ_NOIP_HINT) {
        //$row['hint'] = $MSG_NOIP_NOHINT;
    } else if (!(isset($_SESSION[$OJ_NAME . '_administrator']) || isset($_SESSION[$OJ_NAME . '_contest_creator']))) {
        $row['hint'] = $MSG_NOIP_NOHINT;
    }
}

$solution_file = "$OJ_DATA/$id/output.name";

if (file_exists($solution_file)) {
    // 파일 내용을 읽는다.
    $content = file_get_contents($solution_file);

    // 확장자를 뺀 파일 이름을 추출한다.
    $filename = pathinfo($content, PATHINFO_FILENAME);

}
//if($row['spj']<=1) $row['description']=aaiw($row['description']);
/////////////////////////Template
require("template/" . $OJ_TEMPLATE . "/problem.php");
/////////////////////////Common foot
if (file_exists('./include/cache_end.php'))
    require_once('./include/cache_end.php');
?>
