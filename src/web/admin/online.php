<?php
// 관리자 메뉴 "시스템 > 접속자" 화면.
// 사이트 공용 페이지(../online.php)를 관리자 화면 안에서 열면 사이트 상단 메뉴(문제·코스·대회 등)가 함께 떠서,
// 같은 정보를 관리자 화면 모양으로 따로 보여 준다. ../online.php는 일반 사용자용으로 그대로 둔다.
require("admin-header.php");
if (!isset($_SESSION[$OJ_NAME.'_'.'administrator'])) {
  exit(1);
}
require_once("../include/online.php");

// 접속 기록을 남기고 10분 넘게 움직임이 없는 접속자를 정리한다. (../online.php와 같은 동작)
$on = new online();
$users = array_values(array_filter($on->getAll()));

$search = isset($_GET['search']) ? trim((string)$_GET['search']) : '';
$sql = "SELECT user_id,password,ip,time FROM `loginlog`";
if ($search !== '') {
  $sql .= " WHERE ip like ? ";
  $param = "%$search%";
} else {
  $sql .= " where user_id<>? ";
  $param = $_SESSION[$OJ_NAME.'_'.'user_id'];
}
$sql .= " order by `log_id` desc LIMIT 0,50";
$logs = pdo_query($sql, $param);

// IP 위치 정보 파일(QQWry.Dat)은 중국어 지명만 돌려주므로 쓰지 않고, 학교에서 구분하기 쉬운 망 종류만 보여 준다.
function admin_online_network($ip) {
  $ip = trim((string)$ip);
  if ($ip === '127.0.0.1' || $ip === '::1' || strpos($ip, '127.') === 0) return array('이 서버', 'admin-badge--off');
  if (!filter_var($ip, FILTER_VALIDATE_IP)) return array('알 수 없음', 'admin-badge--off');
  if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) return array('내부망', 'admin-badge--info');
  return array('외부', 'admin-badge--warn');
}

// loginlog.password 칸에는 비밀번호가 아니라 로그인 결과가 영어로 남는다. 화면에서만 한국어로 바꿔 보여 준다.
function admin_online_login_result($text) {
  $text = (string)$text;
  $fixed = array(
    'login ok' => array('로그인 성공', 'admin-badge--on'),
    'datagsm login ok' => array('DataGSM 로그인 성공', 'admin-badge--on'),
    'login fail' => array('로그인 실패', 'admin-badge--warn'),
    'login fail (unverified email)' => array('로그인 실패(메일 미인증)', 'admin-badge--warn'),
    'login fail (merged account)' => array('로그인 실패(통합된 계정)', 'admin-badge--warn'),
    'login fail (disabled)' => array('로그인 실패(사용 중지 계정)', 'admin-badge--warn'),
    'user added' => array('계정 추가', 'admin-badge--info'),
  );
  if (isset($fixed[$text])) return $fixed[$text];
  if (strpos($text, 'set ip by ') === 0) return array('로그인 IP 지정(' . substr($text, 10) . ')', 'admin-badge--info');
  if (strpos($text, 'merged from ') === 0) return array('계정 통합(' . substr($text, 12) . '에서)', 'admin-badge--info');
  if (strpos($text, 'datagsm fail: ') === 0) return array('DataGSM 로그인 실패: ' . substr($text, 14), 'admin-badge--warn');
  if (preg_match('/^c(\d+)$/', $text, $m)) return array('대회 ' . $m[1] . ' 첫 입장', 'admin-badge--info');
  return array($text, 'admin-badge--off');
}

function admin_online_h($s) {
  return htmlentities((string)$s, ENT_QUOTES, 'UTF-8');
}
?>
<title>접속자</title>
<script>document.body.classList.add('admin-form-page');</script>
<div class="admin-form-shell pm-page">
  <header class="admin-form-title">
    <div><h3>접속자</h3><p>최근 10분 안에 사이트를 이용한 접속자와 최근 로그인 기록을 확인합니다.</p></div>
    <div class="pm-title-actions"><a href="online.php<?php echo $search !== '' ? '?search='.urlencode($search) : ''?>" class="btn btn-default">새로고침</a></div>
  </header>

  <section class="pm-section">
    <div class="pm-card">
      <div class="pm-card-head"><h4>현재 접속자</h4><span class="pm-tag"><?php echo count($users)?>명</span></div>
      <div class="pm-card-body">
        <div class="pm-table-wrap admin-online-table">
          <table class="table">
            <thead><tr><th>IP</th><th>사용자</th><th>현재 페이지</th><th>이전 페이지</th><th>머문 시간</th><th class="pm-col-title">브라우저</th></tr></thead>
            <tbody>
            <?php if (count($users) === 0) { ?>
              <tr><td colspan="6" class="pm-empty">현재 접속자가 없습니다.</td></tr>
            <?php } ?>
            <?php foreach ($users as $u) {
              // ua 칸은 "사용자ID@브라우저 정보" 형식이며, 저장할 때 이미 HTML 이스케이프되어 있다.
              $ua_parts = explode('@', (string)$u['ua'], 2);
              $who = $ua_parts[0];
              $browser = isset($ua_parts[1]) ? $ua_parts[1] : '';
              $net = admin_online_network($u['ip']);
              $stay = max(0, intval($u['lastmove']) - intval($u['firsttime']));
            ?>
              <tr>
                <td><?php echo admin_online_h($u['ip'])?><br><span class="admin-badge <?php echo $net[1]?>"><?php echo $net[0]?></span></td>
                <td><?php echo $who === 'guest' ? '<span class="pm-date">비로그인</span>' : "<a href='../userinfo.php?user=".$who."' target='_blank'>".$who."</a>"?></td>
                <td class="admin-online-url"><?php echo admin_online_h($u['uri'])?></td>
                <td class="admin-online-url"><?php echo $u['refer'] !== null && $u['refer'] !== '' ? $u['refer'] : '<span class="pm-date">-</span>'?></td>
                <td><?php echo sprintf("%d분 %d초", intdiv($stay, 60), $stay % 60)?></td>
                <td class="pm-col-title admin-online-ua"><?php echo $browser?></td>
              </tr>
            <?php } ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </section>

  <section class="pm-section">
    <div class="pm-card">
      <div class="pm-card-head"><h4>최근 로그인 기록</h4><span class="pm-tag"><?php echo $search !== '' ? 'IP 검색 결과 ' : '최근 '?><?php echo count($logs)?>건</span></div>
      <div class="pm-card-body">
        <p><?php echo $search !== '' ? '입력한 IP가 포함된 기록을 최근 50건까지 보여 줍니다.' : '내 계정을 뺀 최근 50건을 보여 줍니다. IP로 검색할 수 있습니다.'?></p>
        <div class="pm-toolbar">
          <form method="get" class="pm-search">
            <input type="text" name="search" placeholder="IP 검색 (예: 10.0.)" value="<?php echo admin_online_h($search)?>">
            <button type="submit" class="btn btn-primary"><?php echo $MSG_SEARCH?></button>
            <?php if ($search !== '') { ?><a href="online.php" class="btn btn-default">전체 보기</a><?php } ?>
          </form>
        </div>
        <div class="pm-table-wrap admin-online-table">
          <table class="table">
            <thead><tr><th><?php echo $MSG_USER?></th><th>로그인 결과</th><th>IP</th><th><?php echo $MSG_TIME?></th></tr></thead>
            <tbody>
            <?php if (count($logs) === 0) { ?>
              <tr><td colspan="4" class="pm-empty">기록이 없습니다.</td></tr>
            <?php } ?>
            <?php foreach ($logs as $row) {
              $result = admin_online_login_result($row['password']);
              $net = admin_online_network($row['ip']);
            ?>
              <tr>
                <td><a href="../userinfo.php?user=<?php echo urlencode($row['user_id'])?>" target="_blank"><?php echo admin_online_h($row['user_id'])?></a></td>
                <td><span class="admin-badge <?php echo $result[1]?>"><?php echo admin_online_h($result[0])?></span></td>
                <td><?php echo admin_online_h($row['ip'])?> <span class="admin-badge <?php echo $net[1]?>"><?php echo $net[0]?></span></td>
                <td class="pm-date"><?php echo admin_online_h($row['time'])?></td>
              </tr>
            <?php } ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </section>
</div>
