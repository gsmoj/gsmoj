<?php
// 모든 사용자 페이지가 공통으로 거치는 초기화 파일이다.
// 보안 헤더, 세션, DB 연결, 언어, 템플릿, 접속 IP, 로깅 기본값을 여기서 준비한다.

// XSS 보호 헤더를 켜고, 같은 출처 리소스 기준으로 브라우저 보안 정책을 제한한다.
header("X-XSS-Protection: 1; mode=block; sameorigin");
header("X-Download-Options: noopen");
header("Referrer-Policy: same-origin");
//header("X-Permitted-Cross-Domain-Policies: none");
$domain=basename($_SERVER["HTTP_HOST"]??"");
session_set_cookie_params([
          'lifetime' => 0,
            'path' => '/',
//              'domain' => $domain ,
//                'secure' => true,      // HTTPS 환경에서만 쿠키 전송
                  'httponly' => true,    // JavaScript에서 세션 쿠키 접근 방지
                    'samesite' => 'Strict'
]);
@session_start();
require_once(dirname(__FILE__)."/pdo.php");
require_once(dirname(__FILE__)."/memcache.php");

// 시간대나 URL 파라미터에 따라 야간 모드를 자동 적용할 때 쓰는 예시 코드.
//if(date('H')<5||date('H')>21||isset($_GET['dark'])) $OJ_CSS="dark.css";

// tp 파라미터나 쿠키로 템플릿을 임시 전환할 때 쓰던 레거시 코드.
/*
if(in_array($_GET['tp'],$OJ_TP)){
    $OJ_TEMPLATE=$_GET['tp'];
    setcookie("tp", $_GET['tp'], time()+3600);
}else if (in_array($_COOKIE['tp'],$OJ_TP)){
    $OJ_TEMPLATE=$_COOKIE['tp'];
}
*/

// 세션, 쿠키, URL 파라미터, 브라우저 언어 순서로 화면 언어를 결정한다.
if (isset($_SESSION[$OJ_NAME . '_' . 'OJ_LANG'])) {
	$OJ_LANG=$_SESSION[$OJ_NAME . '_' . 'OJ_LANG'];
} else if (isset($_COOKIE['lang']) && in_array($_COOKIE['lang'], array("cn", "ug", "en", 'fa', 'ko', 'th'))) {
	$OJ_LANG=$_COOKIE['lang'];
} else if (isset($_GET['lang']) && in_array($_GET['lang'], array("cn", "ug", "en", 'fa', 'ko', 'th'))) {
	$OJ_LANG=$_GET['lang'];
} else if (isset($_SERVER['HTTP_ACCEPT_LANGUAGE']) &&   $OJ_LANG != "cn") {
    $userLanguages = explode(',', $_SERVER['HTTP_ACCEPT_LANGUAGE']);
    foreach ($userLanguages as $userLang) {
        $langParts = explode(';', $userLang);
        $lang = strtolower(substr($langParts[0], 0, 2));
	if (in_array($lang, array("zh", "ug", "en", 'fa', 'ko', 'th'))) {
            $OJ_LANG = $lang;
	    if($lang=="zh") $OJ_LANG="cn";
            break;
        }
    }
}
require(dirname(__FILE__)."/../lang/$OJ_LANG.php");

// 수행평가 회차(contest_type 9번 비트) 안의 화면, 수행평가 목록(assessment.php), 수행평가 관리 화면(?type=assessment)은
// 대회 관련 문구의 "대회"를 "수행평가"로 바꿔, 수행평가가 대회로 표시되지 않게 한다.
$gs_wording_cid = isset($_GET['cid']) ? intval($_GET['cid']) : (isset($_POST['cid']) ? intval($_POST['cid']) : 0);
$gs_wording_assessment = (isset($GS_ASSESSMENT_LIST) && $GS_ASSESSMENT_LIST) || (isset($_GET['type']) && $_GET['type'] === "assessment");
// 상단 메뉴의 "대회"는 수행평가 화면에서도 대회 메뉴이므로 교체 전 값을 따로 둔다.
$MSG_CONTEST_MENU = $MSG_CONTEST;
if (!$gs_wording_assessment && $gs_wording_cid > 0) {
	$gs_wording_rows = pdo_query("SELECT contest_type FROM contest WHERE contest_id=?", abs($gs_wording_cid));
	$gs_wording_assessment = !empty($gs_wording_rows) && (intval($gs_wording_rows[0]['contest_type']) & 512) != 0;
}
if ($gs_wording_assessment && isset($MSG_ASSESSMENT)) {
	$gs_wording_from = array("대회중", "대회시작", "대회예정", "대회종료", "대회시간", "대회순위", "대회ID", "대회");
	$gs_wording_to = array("수행평가 중", "수행평가 시작", "수행평가 예정", "수행평가 종료", "수행평가 시간", "수행평가 순위", "수행평가 ID", $MSG_ASSESSMENT);
	foreach (array("MSG_CONTEST", "MSG_NOT_IN_CONTEST", "MSG_NOT_INVITED", "MSG_PRIVATE_WARNING", "MSG_TIME_WARNING",
			"MSG_WATCH_RANK", "MSG_VIEW_ALL_CONTESTS", "MSG_VIEW_MY_CONTESTS", "MSG_NOIP_WARNING", "MSG_NOIP_NOHINT", "MSG_CONTEST_ID", "MSG_CONTEST_NAME",
			"MSG_CONTEST_STATUS", "MSG_CONTEST_OPEN", "MSG_CONTEST_SUSPECT1", "MSG_CONTEST_SUSPECT2",
			"MSG_REVIEW_CONTESTRANK", "MSG_Running", "MSG_Start", "MSG_End", "MSG_TotalTime", "MSG_Ended",
			"MSG_SOURCE_NOT_ALLOWED_FOR_EXAM", "MSG_BBS_NOT_ALLOWED_FOR_EXAM", "MSG_MODIFY_NOT_ALLOWED_FOR_EXAM",
			"MSG_MAIL_NOT_ALLOWED_FOR_EXAM", "MSG_HELP_SET_LOGIN_IP", "MSG_HELP_ADD_CONTEST_USER",
			"MSG_PROBLEM_USED_IN", "MSG_COPY_USER_LIST_FROM_CONTEST", "MSG_THIS_CONTEST", "MSG_RETURN_CONTEST",
			"MSG_Contest_Infomation") as $gs_wording_name) {
		if (isset($$gs_wording_name)) $$gs_wording_name = str_replace($gs_wording_from, $gs_wording_to, $$gs_wording_name);
	}
}

if($OJ_SaaS_ENABLE){
	$DOMAIN="my.hustoj.com";   // SaaS를 사용할 경우 실제 서비스의 메인 도메인으로 바꿔야 한다.
	if(isset($_SERVER["HTTP_HOST"])) $OJ_SaaS_CONF=realpath(dirname(__FILE__)."/..")."/SaaS/".basename($_SERVER["HTTP_HOST"]).".php";
	if(isset($OJ_SaaS_CONF) && file_exists($OJ_SaaS_CONF)){
		require_once($OJ_SaaS_CONF);
	}else{
		echo "You need \$_SERVER[\"HTTP_HOST\"] to enable \$OJ_SaaS_ENABLE ";
		//exit();
	}
	if($domain==$DOMAIN)  $MSG_REG_INFO.="/MyOJ 초기화";
}else{
	$DOMAIN=$domain;
}

$UA="";
if(isset($_SERVER["HTTP_USER_AGENT"])){  // w3m 또는 구형 IE는 syzoj 대신 bs3 템플릿으로 우회한다.
    $UA=$_SERVER["HTTP_USER_AGENT"];
    if(strpos($UA,"w3m") !== false || strpos($UA,"MSIE") !== false)
        $OJ_TEMPLATE="bs3";
}

$ip = '';
if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
    $ip = $_SERVER['HTTP_CLIENT_IP'];
} else if (!empty($_SERVER['REMOTE_ADDR'])) {
    $ip = $_SERVER['REMOTE_ADDR'];
}
if (isset($_SERVER['HTTP_X_FORWARDED_FOR']) && !empty(trim($_SERVER['HTTP_X_FORWARDED_FOR']))) {
    $forwardedIps = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
    $ip = trim($forwardedIps[0]);
} else if (isset($_SERVER['HTTP_X_REAL_IP']) && !empty(trim($_SERVER['HTTP_X_REAL_IP']))) {
    $ip = trim($_SERVER['HTTP_X_REAL_IP']);
}
// 프록시 헤더에서 얻은 IP라도 최종적으로 올바른 IP 형식인지 검증한다.
$ip = filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';

if(isset($OJ_LIP_URL) && isset($_COOKIE['lip']) ){
	 $ip=long2ip(intval($_COOKIE['lip']));
}
if(isset($_SESSION[$OJ_NAME.'_user_id'])&&isset($OJ_LIMIT_TO_1_IP)&& $OJ_LIMIT_TO_1_IP){
        $sql="select ip from loginlog where user_id=? order by time desc";
        $rows=pdo_query($sql,$_SESSION[$OJ_NAME.'_user_id'] );
        $lastip=$rows[0][0];
        if($ip!=$lastip){
                unset($_SESSION[$OJ_NAME.'_'.'user_id']);
                setcookie($OJ_NAME."_user","");
                setcookie($OJ_NAME."_check","");
                session_destroy();
                $view_errors="$MSG_WARNING_LOGIN_FROM_DIFF_IP ($lastip) $MSG_AUTO_LOGOUT";
                require("template/$OJ_TEMPLATE/error.php");
                exit(0);
        }

}

// 한 계정은 마지막으로 로그인한 기기 한 곳에서만 쓴다.
// 로그인할 때 세션에 남긴 loginlog 번호(login_session.php)보다 뒤에 같은 계정의 로그인 성공 기록이 있으면,
// 다른 기기에서 새로 로그인한 것이므로 이 세션을 끝내고 로그인 화면으로 보낸다. $OJ_SINGLE_SESSION=false로 끈다.
// 관리자는 여러 기기에서 함께 쓰는 경우가 많아 제외한다.
if(isset($_SESSION[$OJ_NAME.'_user_id']) && !isset($_SESSION[$OJ_NAME.'_administrator']) && (!isset($OJ_SINGLE_SESSION) || $OJ_SINGLE_SESSION)){
	$gs_login_rows=pdo_query("select max(log_id) from loginlog where user_id=? and password in ('login ok','datagsm login ok')",$_SESSION[$OJ_NAME.'_user_id']);
	$gs_last_login_id=empty($gs_login_rows) ? 0 : intval($gs_login_rows[0][0]);
	if(!isset($_SESSION[$OJ_NAME.'_login_log_id'])){
		// 이 기능을 배포하기 전에 만들어진 세션은 지금의 마지막 로그인을 기준으로 삼아, 이후 로그인부터 적용한다.
		$_SESSION[$OJ_NAME.'_login_log_id']=$gs_last_login_id;
	}else if($gs_last_login_id > intval($_SESSION[$OJ_NAME.'_login_log_id'])){
		unset($_SESSION[$OJ_NAME.'_'.'user_id']);
		setcookie($OJ_NAME."_user","");
		setcookie($OJ_NAME."_check","");
		session_destroy();
		$gs_login_page=(in_array(basename(dirname($_SERVER['SCRIPT_NAME'])),array("admin","discuss3")) ? "../" : "")."loginpage.php?other_device=1";
		if(!headers_sent()) header("Location: ".$gs_login_page);
		echo "<script>location.href='".$gs_login_page."';</script>";
		exit(0);
	}
}



$OJ_LOG_FILE="/var/log/hustoj/{$OJ_NAME}.log";
require_once(dirname(__FILE__) . "/logger.php");

$logger=new Logger(isset($_SESSION[$OJ_NAME . '_' . 'user_id'])?$_SESSION[$OJ_NAME . '_' . 'user_id']:"guest", 
					$OJ_LOG_FILE, 
					$OJ_LOG_DATETIME_FORMAT, 
					$OJ_LOG_ENABLED, 
					$OJ_LOG_PID_ENABLED,
					$OJ_LOG_USER_ENABLED,
					$OJ_LOG_URL_ENABLED,
					$OJ_LOG_URL_HOST_ENABLED,
					$OJ_LOG_URL_PARAM_ENABLED,
					$OJ_LOG_TRACE_ENABLED);
$logger->info();
// JudgeHub 기반 SaaS 운영을 쉽게 켜기 위한 HUSTOJ 호환 옵션 묶음.
// 숫자가 높을수록 더 많은 편의 기능을 자동으로 활성화한다.
switch($OJ_FRIENDLY_LEVEL) {
	case 9:
	   $OJ_GUEST=true;
	case 8:
	   $OJ_DOWNLOAD=true;
	case 7:
	   $OJ_BBS="discuss3";
	   $OJ_FREE_PRACTICE=true;
	case 6:
	   $OJ_LONG_LOGIN=true; 
	case 5:
	   $OJ_TEST_RUN=true; 
	case 4:
	   $OJ_MAIL=true;
	   $OJ_AUTO_SHARE=true;
	case 3:
	   $OJ_SHOW_DIFF=true; 
	   $OJ_VCODE=false;
	case 2:
	   $OJ_LANG="cn";
	case 1:
	   date_default_timezone_set("Asia/Seoul");
	   pdo_query("SET time_zone ='+9:00'");
	case 0:
	   break;
	case -1:
	   $OJ_NEED_LOGIN=true;
	   $OJ_REGISTER=false;
	   
}
if(!isset($OJ_SUBMIT_COOLDOWN_TIME)) $OJ_SUBMIT_COOLDOWN_TIME=3;
// 시험 모드나 현장 대회가 켜져 있으면 자유 연습을 자동으로 끈다.
if(isset($OJ_ON_SITE_CONTEST_ID) || isset($OJ_EXAM_CONTEST_ID)) $OJ_FREE_PRACTICE=false;

// $OJ_BG="/image/bg".date('H').".jpg";  // 매 정시마다 배경을 바꿀 때 사용한다. image/bg0.jpg ~ bg23.jpg가 필요하다.
// if (time() < strtotime('2025-3-31')) $OJ_BG="http://cdn.hustoj.com/upload/bg/nz0".(date('i')%9+1).".png";  // 기간 한정 배경을 분 단위로 바꾸는 예시.

if (!empty($OJ_CDN_URL)) {
        header('Access-Control-Allow-Origin:'.$OJ_CDN_URL);
}
if(isset($_SESSION[$OJ_NAME."_user_id"])){
	 $coins=pdo_query("select coin_earned,coin_bonus,coin_spent from users where user_id=?",$_SESSION[$OJ_NAME."_user_id"])[0];
	 $coin=$coins['coin_earned']+$coins['coin_bonus']-$coins['coin_spent'];
}else{
	 $coin=0;	
}

// 관리자 계정의 제출 기록은 관리자만 본다.
// 관리자 권한(privilege.rightstr='administrator')을 가진 계정을 $OJ_RANK_HIDDEN에 더해 순위·채점 현황·사용자 정보에서 숨기고,
// 그 밖의 화면은 gs_hide_admin_sql()·gs_is_hidden_admin()으로 거른다. 관리자 본인은 모든 기록을 그대로 본다.
if(!isset($OJ_RANK_HIDDEN) || trim($OJ_RANK_HIDDEN)==="") $OJ_RANK_HIDDEN="'admin','zhblue'";
$GS_ADMIN_USERS=array();
$gs_admin_rows=mysql_query_cache("SELECT DISTINCT user_id FROM privilege WHERE rightstr='administrator'");
if(is_array($gs_admin_rows)){
	foreach($gs_admin_rows as $gs_admin_row) $GS_ADMIN_USERS[]=(string)$gs_admin_row['user_id'];
}
$GS_ADMIN_IDS=count($GS_ADMIN_USERS)>0 ? implode(",",array_map(function($u){ return "'".addslashes($u)."'"; },$GS_ADMIN_USERS)) : "''";
if(count($GS_ADMIN_USERS)>0) $OJ_RANK_HIDDEN.=",".$GS_ADMIN_IDS;
// 지금 보는 사람에게 관리자 제출을 숨겨야 하는지
function gs_hide_admin_submissions(){
	global $OJ_NAME;
	return !isset($_SESSION[$OJ_NAME.'_'.'administrator']);
}
// solution 조회 WHERE 절에 붙일 조건. $col은 사용자 ID 열 이름이다.
function gs_hide_admin_sql($col="user_id"){
	global $GS_ADMIN_IDS;
	return gs_hide_admin_submissions() ? " AND $col NOT IN ($GS_ADMIN_IDS) " : "";
}
// 이 사용자의 제출을 지금 보는 사람에게 숨겨야 하는지
function gs_is_hidden_admin($user_id){
	global $GS_ADMIN_USERS;
	return gs_hide_admin_submissions() && in_array((string)$user_id,$GS_ADMIN_USERS,true);
}
// 문제별로 관리자 계정이 낸 제출 수와 정답 수. 문제를 등록할 때 넣은 풀이가 정답·제출 수에 섞이지 않도록
// 일반 사용자에게 보여 줄 때 이 값을 뺀다. 관리자가 보거나 관리자 계정이 없으면 빈 배열을 돌려준다.
// $cid를 주면 그 대회에서 낸 제출만 센다. 반환값: array(problem_id => array(제출 수, 정답 수))
function gs_admin_problem_counts($pids,$cid=null){
	global $GS_ADMIN_IDS,$GS_ADMIN_USERS;
	$counts=array();
	if(!gs_hide_admin_submissions() || count($GS_ADMIN_USERS)==0) return $counts;
	$pids=array_values(array_filter(array_map('intval',(array)$pids),function($p){ return $p>0; }));
	if(count($pids)==0) return $counts;
	$sql="SELECT problem_id,count(1) sub,sum(result=4) ac FROM solution WHERE user_id IN ($GS_ADMIN_IDS) AND problem_id IN (".implode(",",$pids).")";
	if($cid!==null) $sql.=" AND contest_id=".intval($cid);
	$rows=pdo_query($sql." GROUP BY problem_id");
	if(is_array($rows)){
		foreach($rows as $r) $counts[intval($r['problem_id'])]=array(intval($r['sub']),intval($r['ac']));
	}
	return $counts;
}
