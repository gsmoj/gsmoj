<?php 
  require_once("../include/db_info.inc.php");
  require_once("../lang/$OJ_LANG.php");
  require_once("../include/const.inc.php");

  require_once("admin-header.php");
  if(!(isset($_SESSION[$OJ_NAME.'_'.'administrator'])||isset($_SESSION[$OJ_NAME.'_'.'contest_creator']))){
    exit(1);
  }
  $page_heading = $MSG_CONTEST." - 수정";
  require_once("problem_markdown.inc.php");
  include_once("problem_md_editor.php");
  echo '<script src="../template/bs3/marked.min.js"></script>';
?>
<html>
<head>
  <meta http-equiv="Pragma" content="no-cache">
  <meta http-equiv="Cache-Control" content="no-cache">
  <meta http-equiv="Content-Language" content="ko">
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
  <title><?php echo $MSG_CONTEST?> 수정</title>
</head>
<body class="admin-form-page">
<?php
if(isset($_POST['startdate'])){
  require_once("../include/check_post_key.php");

  $starttime = $_POST['startdate']." ".intval($_POST['shour']).":".intval($_POST['sminute']).":00";
  $endtime = $_POST['enddate']." ".intval($_POST['ehour']).":".intval($_POST['eminute']).":00";
  //echo $starttime;
  //echo $endtime;
 
  $title = $_POST['title'];
  $private = $_POST['private'];
  $password = $_POST['password'];
  $description = $_POST['description'];
 
  if(false){
    $title = stripslashes($title);
    $private = stripslashes($private);    
    $password = stripslashes($password);
    $description = stripslashes($description);
  }

  $lang = $_POST['lang'];
  $langmask=0;
  foreach($lang as $t){
    $langmask += 1<<$t;
  } 

  $langmask = ((1<<count($language_ext))-1)&(~$langmask);
  //echo $langmask; 

  $subnet= $_POST['subnet'];
  $contest_types= $_POST['contest_type'];
  $contest_type=0;
  foreach($contest_types as $t){
    $contest_type |= 1<<$t;
  } 

  $cid=intval($_POST['cid']);

  if(!(isset($_SESSION[$OJ_NAME.'_'."m$cid"])||isset($_SESSION[$OJ_NAME.'_'.'administrator'])||isset($_SESSION[$OJ_NAME.'_'.'contest_creator']))) exit();

  // 전용 문제는 이미 들어 있는 회차에서만 유지할 수 있고, 다른 대회·회차로 옮겨 넣을 수 없다.
  require_once("assessment_lib.php");
  $old_problems = pdo_query("SELECT problem_id FROM `contest_problem` WHERE `contest_id`=?",$cid);
  $dedicated = array_diff(asm_dedicated_ids(explode(",", trim($_POST['cproblem']))), array_map("intval", array_column($old_problems, 'problem_id')));
  if($dedicated){
    echo "수행평가 전용 문제는 대회에 넣을 수 없습니다: ".implode(", ", $dedicated);
    exit(1);
  }

  // 수행평가 여부(9번 비트)는 수정 화면에서 바꿀 수 없다. 기존 값을 그대로 유지한다.
  $old_type = pdo_query("SELECT contest_type FROM `contest` WHERE `contest_id`=?",$cid);
  $contest_type = ($contest_type & ~512) | ((!empty($old_type) && (intval($old_type[0]['contest_type']) & 512)) ? 512 : 0);

  // 수행평가는 지정한 반의 학생만 들어갈 수 있으므로 공개 범위·비밀번호·참가자 목록 대신 반을 받는다.
  // 수행평가 관리 화면에서 만든 회차(assessment_id>0)의 반은 그 화면의 회차 구성을 따르므로 바꾸지 않는다.
  if($contest_type & 512){
    $private = 1;
    $password = "";
    $session = pdo_query("SELECT assessment_id FROM `assessment_session` WHERE `contest_id`=?",$cid);
    if(empty($session) || intval($session[0]['assessment_id']) == 0){
      $assessment_group = isset($_POST['group_name']) ? trim($_POST['group_name']) : "";
      if($assessment_group === ""){
        echo "반을 선택하세요.";
        exit(1);
      }
      pdo_query("INSERT INTO `assessment_session`(assessment_id,contest_id,group_name,created_at) VALUES(0,?,?,NOW()) ON DUPLICATE KEY UPDATE group_name=VALUES(group_name)",$cid,$assessment_group);
    }
  }

  // 마크다운으로 쓴 설명은 대회 화면에서 그려지도록 감싸고, 예전 HTML 설명은 그대로 저장한다.
  $description = content_markdown_wrap($description);
  $description = str_replace(",", "&#44;", $description);
  //echo "$subnet[$contest_type]";

  $sql = "UPDATE `contest` SET `title`=?,`description`=?,`start_time`=?,`end_time`=?,`private`=?,`langmask`=?,`password`=?,subnet=?,contest_type=? WHERE `contest_id`=?";
  //echo $sql;
  pdo_query($sql,$title,$description,$starttime,$endtime,$private,$langmask,$password,$subnet,$contest_type,$cid);

  $sql = "DELETE FROM `contest_problem` WHERE `contest_id`=?";
  pdo_query($sql,$cid);
  $plist=trim($_POST['cproblem']);
  $pieces = explode(',', $plist);

  if(count($pieces)>0 && strlen($pieces[0])>0){
    $sql_1 = "INSERT INTO `contest_problem`(`contest_id`,`problem_id`,`num`) VALUES (?,?,?)";
    
    $plist="";
    pdo_query("update solution set num=-1 where contest_id=?",$cid);
    $num=0;
    for($i=0; $i<count($pieces); $i++){
      $sql="select problem_id from problem where problem_id=?";
      $pid=intval($pieces[$i]);
      $has=pdo_query($sql,$pid);
      if(count($has) > 0) {
         if($plist) $plist.=",";
         $plist.=intval($pieces[$i]);
         pdo_query($sql_1,$cid,$pieces[$i],$num);
	 $sql="UPDATE `contest_problem` SET `c_accepted`=(select count(1) FROM `solution` WHERE `problem_id`=? and contest_id=? AND `result`=4) WHERE `problem_id`=? and contest_id=?";
	 pdo_query($sql,$pid,$cid,$pid,$cid);
	 $sql="UPDATE `contest_problem` SET `c_submit`=(select count(1) FROM `solution` WHERE `problem_id`=? and contest_id=?) WHERE `problem_id`=? and contest_id=?";
	 pdo_query($sql,$pid,$cid,$pid,$cid);
      	 $sql_2 = "update solution set num=? where contest_id=? and problem_id=?;";
      	 pdo_query($sql_2,$num,$cid,$pid);
         $num++;
      }else{
         print("존재하지 않는 문제: ".$pieces[$i]."<br>\n");
      }
    }

    // 수행평가에 넣은 문제는 공개 상태를 바꾸지 않는다. 모든 회차가 끝난 뒤 수행평가 화면의 "문제 공개"로 공개한다.
    if(!($contest_type & 512)){
      $sql = "update `problem` set defunct='N' where `problem_id` in ($plist) and defunct<>'A'";
      pdo_query($sql) ;
    }
  }

  // 수행평가의 참가 권한은 수정 화면에서 받지 않으므로 그대로 둔다.
  if(!($contest_type & 512)){
  $sql = "DELETE FROM `privilege` WHERE `rightstr`=?";
  pdo_query($sql,"c$cid");
  $pieces = explode("\n", trim($_POST['ulist']));
  $pieces = array_unique($pieces);
  if(count($pieces)>0 && strlen($pieces[0])>0){
    $sql_1 = "INSERT INTO `privilege`(`user_id`,`rightstr`) VALUES (?,?)";
    for($i=0; $i<count($pieces); $i++){
      pdo_query($sql_1,trim($pieces[$i]),"c$cid") ;
    }
  }
  }

  echo "<script>window.location.href=\"contest_list.php".(($contest_type & 512) ? "?type=assessment" : "")."\";</script>";
  exit();
}else{
  $cid = intval($_GET['cid']);
  $sql = "select * FROM `contest` WHERE `contest_id`=?";
  $result = pdo_query($sql,$cid);

  if(count($result)!=1){
    echo $MSG_NO_SUCH_CONTEST;
    exit(0);
  }

  $row = $result[0];
  $starttime = $row['start_time'];
  $endtime = $row['end_time'];
  $private = $row['private'];
  $password = $row['password'];
  $langmask = $row['langmask'];
  $subnet= $row['subnet'];
  $contest_type= $row['contest_type'];
  if (intval($contest_type) & 512) $page_heading = (isset($MSG_ASSESSMENT) ? $MSG_ASSESSMENT : "수행평가")." - 수정";
  $assessment_group = "";
  $assessment_fixed = false;
  $session = pdo_query("SELECT assessment_id, group_name FROM `assessment_session` WHERE `contest_id`=?",$cid);
  if(!empty($session)){
    $assessment_group = $session[0]['group_name'];
    $assessment_fixed = intval($session[0]['assessment_id']) > 0;
  }
  $description = str_replace("&#44;", ",", content_editor_text($row['description']));
  $title = htmlentities($row['title'],ENT_QUOTES,"UTF-8");

  $plist = "";
  $sql = "select `problem_id` FROM `contest_problem` WHERE `contest_id`=? ORDER BY `num`";
  $result=pdo_query($sql,$cid);

  foreach($result as $row){
    if($plist) $plist .= ",";
    $plist.=$row[0];
  }

  $ulist = "";
  $sql = "select `user_id` FROM `privilege` WHERE `rightstr`=? order by user_id";
  $result = pdo_query($sql,"c$cid");

  foreach($result as $row){
    if($ulist) $ulist .= "\n";
    $ulist .= $row[0];
  } 
}
?>

<div class="admin-form-shell">
  <header class="admin-form-title"><h3><?php echo htmlentities($page_heading, ENT_QUOTES, 'UTF-8')?></h3></header>
  <form method=POST class="contest-form">
    <?php require_once("../include/set_post_key.php");?>
    <input type=hidden name='cid' value=<?php echo $cid?>>
    <section class="contest-form-card"><p align=left>
      <label class="admin-field-label"><?php echo $MSG_CONTEST?> 이름</label>
      <input class="input input-xxlarge" style="width:100%;" type=text name=title value="<?php echo $title?>"><br><br>
    </p></section>
    <section class="contest-form-card"><div class="contest-form-grid"><p align=left>
      <label class="admin-field-label">시작 시간</label>
      <input class=input-large type=date name='startdate' value='<?php echo substr($starttime,0,10)?>' size=4 >
      시: <input class=input-mini type=text name=shour size=2 value='<?php echo substr($starttime,11,2)?>'>&nbsp;
      분: <input class=input-mini type=text name=sminute value='<?php echo substr($starttime,14,2)?>' size=2 >
    </p>
    <p align=left>
      <label class="admin-field-label">종료 시간</label>
      <input class=input-large type=date name='enddate' value='<?php echo substr($endtime,0,10)?>' size=4 >
      시: <input class=input-mini type=text name=ehour size=2 value='<?php echo substr($endtime,11,2)?>'>&nbsp;
      분: <input class=input-mini type=text name=eminute value='<?php echo substr($endtime,14,2)?>' size=2 >
    </p></div></section>
    <section class="contest-form-card"><p align=left>
      <label class="admin-field-label">문제 번호</label>
      <span class="admin-field-help">쉼표로 구분해 입력하세요.</span><br>
      <input id="plist" onchange="showTitles()" class=input-xxlarge type=text style="width:100%" name=cproblem value='<?php echo $plist?>'>
      <div id="ptitles"></div>
    </p>
    <label class="admin-field-label">접속 허용 IP 대역</label>
      <input class=input-xxlarge type=text style="width:100%" name=subnet value='<?php echo htmlentities($subnet)?>' placeholder='0.0.0.0/0'>
    </section>
    <section class="contest-form-card"><p align=left>
      <label class="admin-field-label"><?php echo $MSG_CONTEST?> 설명</label>
      <textarea class="problem-md-editor" data-md-mode="content" rows=13 name=description cols=80 data-placeholder="대회 안내를 입력하세요." placeholder="대회 안내를 입력하세요."><?php echo htmlentities($description,ENT_QUOTES,'UTF-8')?></textarea>
      <br>
      <table class="contest-options-table" width="100%">
        <tr>
          <td rowspan=2>
            <p aligh=left>
              <?php echo $MSG_CONTEST."-".$MSG_LANG?>
              <span class="admin-field-help">Ctrl(Windows) 또는 Cmd(macOS)를 누른 채 여러 언어를 선택할 수 있습니다.</span><br>
              <select name="lang[]" multiple="multiple" style="height:220px">
              <?php
              $lang_count = count($language_ext);
              $lang = (~((int)$langmask))&((1<<$lang_count)-1);

              if(isset($_COOKIE['lastlang'])) $lastlang=$_COOKIE['lastlang'];
              else $lastlang = 0;

              for($i=0; $i<$lang_count; $i++){
		       if( (1<<$i) & $OJ_LANGMASK ) continue;
                echo "<option value=$i ".( $lang&(1<<$i)?"selected":"").">".$language_name[$i]."</option>";
              }
              ?>
              </select>
            </p>
          </td>

          <td rowspan=2>
            <p aligh=left>
              <?php echo $MSG_FORBIDDEN?><br>
              <?php
              $locks_count = count($contest_locks);
              $contest_lock = (~((int)$contest_type))&((1<<$locks_count)-1);

              for($i=0; $i<$locks_count; $i++){
                if($i==9) continue; // 수행평가 여부는 저장 시 기존 값을 유지하므로 체크박스로 보여 주지 않는다.
                echo "<input type=checkbox name='contest_type[]'  value=$i ".( $contest_type&(1<<$i)?"checked":"").">".$contest_locks[$i]."<br>";
              }
              if($contest_type & 512) echo "<b>".$contest_locks[9]."</b><br>";
              ?>
            </p>
          </td>

          <td height="10px">
            <?php if($contest_type & 512){ ?>
            <p align=left>
              대상 반: <?php if($assessment_fixed) echo "<b>".htmlentities($assessment_group,ENT_QUOTES,"UTF-8")."</b>"; else assessment_group_select($assessment_group);?>
              <span class="admin-field-help">이 반의 학생만 이 <?php echo $MSG_CONTEST?>를 보고 들어갈 수 있습니다.</span>
              <input type=hidden name=private value=1>
              <input type=hidden name=password value="">
            </p>
            <?php } else { ?>
            <p align=left>
              <?php echo $MSG_CONTEST."-".$MSG_Public?>:
              <select name=private style="width:150px;">
                <option value=0 <?php echo $private=='0'?'selected=selected':''?>><?php echo $MSG_Public?></option>
                <option value=1 <?php echo $private=='1'?'selected=selected':''?>><?php echo $MSG_Private?></option>
              </select>
              <?php echo $MSG_CONTEST."-".$MSG_PASSWORD?>:
              <input type=text name=password style="width:150px;" value='<?php echo htmlentities($password,ENT_QUOTES,'utf-8')?>'>
            </p>
            <?php } ?>
          </td>
        </tr>
        <tr>
          <td height="*">
            <?php if(!($contest_type & 512)){ ?>
            <p align=left>
              <?php echo $MSG_CONTEST."-".$MSG_USER?>
              <span class="admin-field-help">비공개 <?php echo $MSG_CONTEST?>에 참여할 사용자 ID를 한 줄에 하나씩 입력하세요.</span>
              <br>
              <textarea name='ulist' rows='10' style='width:100%;' placeholder='user1<?php echo "\n"?>user2<?php echo "\n"?>user3<?php echo "\n"?>
              <?php echo $MSG_PRIVATE_USERS_ADD?><?php echo "\n"?>'><?php if(isset($ulist)){ echo $ulist;}?></textarea>
            </p>
            <?php } ?>
          </td>
        </tr>
      </table>

      </section>
      <div align=center class="contest-form-actions">
        <?php require_once("../include/set_post_key.php");?>
        <input class="btn btn-primary" type=submit value='<?php echo $MSG_SAVE?>' name=submit> <input class="btn btn-default" type=reset value="초기화" name=reset>
      </div>
  </form>
</div>
<script>
	function showTitles(){
		let ts=$("#ptitles");
		let pids=$("#plist").val().split(",");
		let html="";
		pids.forEach(function(v,i,a){
			let title=$.ajax({url:"ajax.php",method:"post",data:{"pid":v,"m":"problem_get_title"},async:false}).responseText;
			html+=(v)+":<a href='../problem.php?id="+v+"' target='_blank'>"+title+"</a><br>\n";
			console.log(v);
		});
		ts.html(html);
		
	}
	$(document).ready(function(){
		showTitles();
	
	});

</script>
</body>
</html>


