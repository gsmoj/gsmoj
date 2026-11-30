<?php
// 수행평가 회차별 학생 점수. 문제마다 자동 채점 점수(가장 높은 통과율 × 배점)를 보여 주고,
// 만든 사람이나 관리자가 수동 점수를 적으면 그 점수를 최종 점수로 쓴다. 칸을 비우면 자동 채점 점수로 돌아간다.
// 저장 요청(POST)은 화면을 그리기 전에 처리하고, 결과 메시지를 세션에 담아 같은 화면으로 돌아간다.
require_once("../include/db_info.inc.php");
require_once("../include/my_func.inc.php");
if (file_exists("../lang/$OJ_LANG.php")) require_once("../lang/$OJ_LANG.php");
require_once("assessment_lib.php");
require_once("../include/assessment_score.inc.php");
$MSG_ASSESSMENT = isset($MSG_ASSESSMENT) ? $MSG_ASSESSMENT : "수행평가";

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$cid = isset($_GET['cid']) ? intval($_GET['cid']) : 0;
$a = $id ? asm_get($id) : null;
$session = $a ? pdo_query("select s.group_name, c.title, c.start_time, c.end_time,
        case when c.start_time<=now() and c.end_time>now() then 'running' when c.start_time>now() then 'upcoming' else 'ended' end as state
    from assessment_session s join contest c on c.contest_id=s.contest_id where s.assessment_id=? and s.contest_id=?", $id, $cid) : array();
$session = is_array($session) && !empty($session) ? $session[0] : null;

function asc_back($id, $cid, $ok, $msg) {
    global $OJ_NAME;
    $_SESSION[$OJ_NAME.'_'.'asm_flash'] = array($ok, $msg);
    header("Location: assessment_score.php?id=".intval($id)."&cid=".intval($cid));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === "POST" && isset($_POST['action']) && $_POST['action'] === "save_scores") {
    if (!$a || !$session || !asm_can_manage($a)) exit(1);
    require_once("../include/check_post_key.php");
    $points = array();
    foreach (gs_assessment_problems($cid) as $p) $points[$p['problem_id']] = $p['points'];
    $in = isset($_POST['m']) && is_array($_POST['m']) ? $_POST['m'] : array();
    $old = gs_assessment_manual($cid);  // 바뀐 칸만 저장한다.
    $set = 0; $cleared = 0; $bad = array();
    foreach ($in as $uid => $row) {
        if (!is_array($row)) continue;
        $uid = strval($uid);
        foreach ($row as $pid => $v) {
            $pid = intval($pid);
            if (!isset($points[$pid])) continue;
            $v = trim(strval($v));
            $had = isset($old[$uid][$pid]);
            if ($v === "") {
                if (!$had) continue;
                $r = pdo_query("delete from assessment_manual_score where contest_id=? and user_id=? and problem_id=?", $cid, $uid, $pid);
                if ($r === -1) asc_back($id, $cid, false, "점수를 저장하지 못했습니다. 관리자에게 '데이터베이스 업데이트' 실행을 요청하세요.");
                $cleared++;
                continue;
            }
            if (!preg_match('/^\d+$/', $v) || intval($v) > $points[$pid]) { $bad[] = $uid; continue; }
            if ($had && $old[$uid][$pid] === intval($v)) continue;
            $r = pdo_query("insert into assessment_manual_score(contest_id,user_id,problem_id,score,updated_by,updated_at) values(?,?,?,?,?,now())
                on duplicate key update score=values(score), updated_by=values(updated_by), updated_at=now()", $cid, $uid, $pid, intval($v), asm_me());
            if ($r === -1) asc_back($id, $cid, false, "점수를 저장하지 못했습니다. 관리자에게 '데이터베이스 업데이트' 실행을 요청하세요.");
            $set++;
        }
    }
    $msg = "수동 점수 ".$set."칸을 저장했습니다.".($cleared ? " ".$cleared."칸은 자동 채점 점수로 돌렸습니다." : "");
    if ($bad) asc_back($id, $cid, false, $msg." 0부터 배점까지의 정수가 아니어서 저장하지 않은 학생: ".implode(", ", array_unique($bad)));
    asc_back($id, $cid, true, $msg);
}

require("admin-header.php");
if (!$a || !$session) {
    echo "<div class='admin-content-page'><div class='alert alert-danger'>회차를 찾을 수 없습니다. <a href='assessment_list.php'>목록으로</a></div></div>";
    exit(1);
}
if (!asm_can_manage($a)) {
    echo "<div class='admin-content-page'><div class='alert alert-danger'>만든 사람과 관리자만 점수를 볼 수 있습니다.</div></div>";
    exit(1);
}
$flash = isset($_SESSION[$OJ_NAME.'_'.'asm_flash']) ? $_SESSION[$OJ_NAME.'_'.'asm_flash'] : null;
unset($_SESSION[$OJ_NAME.'_'.'asm_flash']);

$problems = gs_assessment_problems($cid);
$auto = gs_assessment_auto($cid);
$manual = gs_assessment_manual($cid);
// 학생: 그 반 학생과 이 회차에 제출한 사람(반을 옮긴 학생 포함)
$students = array();
$r = pdo_query("select user_id, nick from users where group_name=? and defunct='N' order by user_id", $session['group_name']);
if (is_array($r)) foreach ($r as $x) $students[$x['user_id']] = $x['nick'];
$r = pdo_query("select distinct s.user_id, u.nick from solution s left join users u on u.user_id=s.user_id where s.contest_id=? order by s.user_id", $cid);
if (is_array($r)) foreach ($r as $x) if (!isset($students[$x['user_id']])) $students[$x['user_id']] = $x['nick'];
$max_total = array_sum(array_map(function ($p) { return $p['points']; }, $problems));
$state_names = array("running" => array("진행 중", "admin-badge--on"), "upcoming" => array("시행 예정", "admin-badge--info"), "ended" => array("종료", "admin-badge--off"));
$st = $state_names[$session['state']];
$result_names = array(4 => "정답", 5 => "형식 오류", 6 => "오답", 7 => "시간 초과", 8 => "메모리 초과", 9 => "출력 초과", 10 => "런타임 오류", 11 => "컴파일 오류");
?>
<title><?php echo asm_h($a['title'])?> 점수</title>
<style>
  .asc-table th, .asc-table td { vertical-align: middle !important; white-space: nowrap; }
  .asc-table th.asc-p { text-align: center; }
  .asc-table td.asc-cell { text-align: center; }
  .asc-cell .asc-auto { display: block; font-size: 11.5px; color: var(--admin-muted); margin-bottom: 4px; }
  .asc-cell input { width: 64px !important; text-align: right; display: inline-block; }
  .asc-cell input.is-manual { border-color: #6366f1 !important; background: #eef2ff !important; font-weight: 700; }
  .asc-table td.asc-total { font-weight: 700; text-align: right !important; }
  .asc-total small { display: block; font-weight: 400; color: var(--admin-muted); font-size: 11.5px; }
  .asc-name small { display: block; color: var(--admin-muted); font-size: 11.5px; }
  .asc-bar { position: sticky; bottom: 0; display: flex; flex-wrap: wrap; align-items: center; gap: 10px; padding: 12px 0; background: var(--admin-surface, #fff); border-top: 1px solid var(--admin-border); }
</style>
<div class="admin-content-page">
  <div class="admin-page-heading">
    <div>
      <h3><?php echo asm_h($a['title'])?> · <?php echo asm_h($session['group_name'])?> 점수 <span class="admin-badge <?php echo $st[1]?>"><?php echo $st[0]?></span></h3>
      <p>문제마다 위에 자동 채점 점수(가장 높은 통과율 × 배점, 정답이면 배점 전부)가 나옵니다. 칸에 수동 점수를 적으면 그 점수가 최종 점수가 되고, 칸을 비우면 자동 채점 점수로 돌아갑니다.
        총 배점 <b><?php echo $max_total?></b>점 · 점수 공개 <?php echo asm_score_open($a) ? "<span class='admin-badge admin-badge--on'>공개 중</span>" : "<span class='admin-badge admin-badge--off'>비공개</span>"?></p>
    </div>
    <a href="assessment_edit.php?id=<?php echo $id?>" class="btn btn-default"><?php echo $MSG_ASSESSMENT?>로 돌아가기</a>
  </div>
  <?php if ($flash) echo "<div class='alert alert-".($flash[0] ? "success" : "danger")."'>".asm_h($flash[1])."</div>"; ?>
  <?php if ($max_total == 0) echo "<div class='alert alert-warning'>배점이 모두 0점입니다. <a href='assessment_edit.php?id=".$id."'>".$MSG_ASSESSMENT." 화면</a>의 문제 표에서 배점을 먼저 정하세요.</div>"; ?>

  <form method="post" action="assessment_score.php?id=<?php echo $id?>&cid=<?php echo $cid?>">
    <?php require("../include/set_post_key.php"); ?><input type="hidden" name="action" value="save_scores">
    <section class="admin-card">
      <div class="admin-table-wrap">
        <table class="table asc-table">
          <thead><tr>
            <th>학생</th>
            <?php foreach ($problems as $p) { ?><th class="asc-p" title="<?php echo asm_h($p['title'])?>"><?php echo chr(65 + $p['num'])?><br><small><?php echo $p['points']?>점</small></th><?php } ?>
            <th style="text-align:right">최종 / 자동</th>
          </tr></thead>
          <tbody>
          <?php foreach ($students as $uid => $nick) {
              list($rows, $total) = gs_assessment_score_rows($problems, isset($auto[$uid]) ? $auto[$uid] : array(), isset($manual[$uid]) ? $manual[$uid] : array());
              $auto_total = array_sum(array_map(function ($x) { return $x['auto']; }, $rows));
          ?>
            <tr>
              <td class="asc-name"><b><?php echo asm_h($nick !== null && $nick !== "" ? $nick : $uid)?></b><small><?php echo asm_h($uid)?></small></td>
              <?php foreach ($rows as $x) {
                  $res = $x['result'] >= 4 && isset($result_names[$x['result']]) ? $result_names[$x['result']] : "미제출";
              ?>
              <td class="asc-cell">
                <span class="asc-auto">자동 <?php echo $x['auto']?> · <?php echo $res?></span>
                <input type="number" min="0" max="<?php echo $x['points']?>" name="m[<?php echo asm_h($uid)?>][<?php echo $x['problem_id']?>]" value="<?php echo $x['manual'] === null ? "" : $x['manual']?>" placeholder="<?php echo $x['auto']?>" class="<?php echo $x['manual'] === null ? "" : "is-manual"?>" aria-label="<?php echo asm_h($uid)?> <?php echo chr(65 + $x['num'])?> 수동 점수">
              </td>
              <?php } ?>
              <td class="asc-total"><?php echo $total?> / <?php echo $max_total?><small>자동 <?php echo $auto_total?></small></td>
            </tr>
          <?php } if (!$students) echo "<tr><td colspan='".(count($problems) + 2)."' class='admin-field-help' style='padding:16px;text-align:center'>학생이 없습니다.</td></tr>"; ?>
          </tbody>
        </table>
      </div>
      <div class="asc-bar">
        <button type="submit" class="btn btn-primary">수동 점수 저장</button>
        <span class="admin-field-help">파란 칸이 수동 점수입니다. 학생은 <?php echo $MSG_ASSESSMENT?> 화면에서 점수 공개 후 자기 최종 점수만 볼 수 있습니다.</span>
      </div>
    </section>
  </form>
</div>
<script>
  document.querySelectorAll('.asc-cell input').forEach(function (el) {
    el.addEventListener('input', function () { el.classList.toggle('is-manual', el.value.trim() !== ''); });
  });
</script>
