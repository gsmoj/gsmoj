<?php
  
  require_once("../include/db_info.inc.php");
  require_once("../lang/$OJ_LANG.php");
  require_once("../include/const.inc.php");
  // 새 수행평가는 전용 문제를 관리하는 수행평가 화면에서만 만든다.
  if(isset($_GET['type']) && $_GET['type'] === "assessment"){
    header("Location: assessment_edit.php");
    exit;
  }
  require_once("admin-header.php");
  require_once("assessment_lib.php");
  require_once("problem_markdown.inc.php");
   header("Cache-control:private");
if(!(isset($_SESSION[$OJ_NAME.'_'.'administrator'])||isset($_SESSION[$OJ_NAME.'_'.'contest_creator']))){
    exit(1);
  }
  // ?type=assessment로 들어오면 수행평가 등록 화면으로 쓰고, 수행평가 모드 옵션(9번 비트)을 미리 켠다.
  $is_assessment = isset($_GET['type']) && $_GET['type'] === "assessment";
  $copied_type = 0;
  $page_heading = ($is_assessment ? (isset($MSG_ASSESSMENT) ? $MSG_ASSESSMENT : "수행평가") : $MSG_CONTEST)." - ".$MSG_ADD;
  
?>

<body class="admin-form-page">
<?php
$description = "";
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
  $langmask = 0;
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
  if($contest_type & 512){
    echo "수행평가는 수행평가 관리 화면에서 만드세요.";
    exit(1);
  }
  $dedicated = asm_dedicated_ids(explode(",", isset($_POST['cproblem']) ? $_POST['cproblem'] : ""));
  if($dedicated){
    echo "수행평가 전용 문제는 대회에 넣을 수 없습니다: ".implode(", ", $dedicated);
    exit(1);
  }
  // 수행평가는 지정한 반의 학생만 들어갈 수 있으므로 공개 범위·비밀번호·참가자 목록 대신 반을 받는다.
  $assessment_group = "";
  if($contest_type & 512){
    $assessment_group = isset($_POST['group_name']) ? trim($_POST['group_name']) : "";
    if($assessment_group === ""){
      echo "반을 선택하세요.";
      exit(1);
    }
    $private = 1;
    $password = "";
  }

  $sql = "INSERT INTO `contest`(`title`,`start_time`,`end_time`,`private`,`langmask`,`description`,`password`,subnet,contest_type,`user_id`)
          VALUES(?,?,?,?,?,?,?,?,?,?)";

  // 마크다운으로 쓴 설명은 대회 화면에서 그려지도록 감싸고, 예전 HTML 설명은 그대로 저장한다.
  $description = content_markdown_wrap($description);
  $description = str_replace(",", "&#44;", $description);
  $user_id=$_SESSION[$OJ_NAME.'_'.'user_id'];
 // echo $sql.$title.$starttime.$endtime.$private.$langmask.$description.$password,$user_id;
  $cid = pdo_query($sql,$title,$starttime,$endtime,$private,$langmask,$description,$password,$subnet,$contest_type,$user_id) ;
  echo "대회를 등록했습니다: ".$cid;
  // 수행평가 관리 화면에 속하지 않는 회차는 assessment_id를 0으로 둔다.
  if($contest_type & 512) pdo_query("INSERT INTO `assessment_session`(assessment_id,contest_id,group_name,created_at) VALUES(0,?,?,NOW())",$cid,$assessment_group);

  $sql = "DELETE FROM `contest_problem` WHERE `contest_id`=$cid";
  $plist = trim($_POST['cproblem']);
  $pieces = explode(",",$plist );
  $pieces = array_unique($pieces);
  if(count($pieces)>0 && intval($pieces[0])>0){
     
     
    $sql_1 = "INSERT INTO `contest_problem`(`contest_id`,`problem_id`,`num`) VALUES (?,?,?)";
    $plist="";
    $pid=0;
    for($i=0; $i<count($pieces); $i++){
      $sql="select problem_id from problem where problem_id=?";
      $has=pdo_query($sql,$pieces[$i]);
      if(count($has) > 0) {
         if($plist) $plist.=",";
         $plist.=intval($pieces[$i]);
         pdo_query($sql_1,$cid,$pieces[$i],$pid);
         $pid++;
      }else{
         print("존재하지 않는 문제: ".$pieces[$i]."<br>\n");
      }
    }
    //echo $sql_1;
    // 수행평가에 넣은 문제는 공개 상태를 바꾸지 않는다. 모든 회차가 끝난 뒤 수행평가 화면의 "문제 공개"로 공개한다.
    if(!($contest_type & 512)){
      $sql = "UPDATE `problem` SET defunct='N' WHERE `problem_id` IN ($plist) AND defunct<>'A'";
      pdo_query($sql) ;
    }
  }

  $sql = "DELETE FROM `privilege` WHERE `rightstr`=?";
  pdo_query($sql,"c$cid");

  $sql = "INSERT INTO `privilege` (`user_id`,`rightstr`) VALUES(?,?)";
  pdo_query($sql,$_SESSION[$OJ_NAME.'_'.'user_id'],"m$cid");

  $_SESSION[$OJ_NAME.'_'."m$cid"] = true;
  $pieces = explode("\n", trim(isset($_POST['ulist']) ? $_POST['ulist'] : ""));

  if(count($pieces)>0 && strlen($pieces[0])>0){
    $sql_1 = "INSERT INTO `privilege`(`user_id`,`rightstr`) VALUES (?,?)";
    for($i=0; $i<count($pieces); $i++){
      pdo_query($sql_1,trim($pieces[$i]),"c$cid") ;
    }
  }
  echo "<script>window.location.href=\"contest_list.php".(($contest_type & 512) ? "?type=assessment" : "")."\";</script>";
}
else{
  if(isset($_GET['cid'])){
    $cid = intval($_GET['cid']);
    $sql = "select * FROM contest WHERE `contest_id`=?";
    $result = pdo_query($sql,$cid);
    $row = $result[0];
    $copied_type = intval($row['contest_type']);
    if($copied_type & 512){
      echo "<script>alert('수행평가는 수행평가 관리 화면에서 복사하세요.');window.location.href='assessment_list.php';</script>";
      exit;
    }
    $title = $row['title']."-Copy";

    $private = $row['private'];
    $langmask = $row['langmask'];
    $description = str_replace("&#44;", ",", content_editor_text($row['description']));

    $plist = "";
    $sql = "select `problem_id` FROM `contest_problem` WHERE `contest_id`=? ORDER BY `num`";
    $result = pdo_query($sql,$cid);
    foreach($result as $row){
      if($plist) $plist = $plist.',';
      $plist = $plist.$row[0];
    }

    $ulist = "";
    $sql = "select `user_id` FROM `privilege` WHERE `rightstr`=? order by user_id";
    $result = pdo_query($sql,"c$cid");

    foreach($result as $row){
      if($ulist) $ulist .= "\n";
      $ulist .= $row[0];
    }
  }
  else if(isset($_POST['problem2contest'])){
    $plist = "";
    
    sort($_POST['pid']);
    foreach($_POST['pid'] as $i){       
      if($plist)
      	$plist.=','.intval($i);
      else
        $plist=intval($i);
    }
  $plist = trim($_POST['hlist'] ?? '');
  $pieces = explode(",",$plist);
  $pieces = array_unique($pieces);
  if($pieces[0]=="") unset($pieces[0]);
  // 보안 수정: SQL 삽입을 막기 위해 각 ID를 intval로 변환한다.
  $plist = implode(",", array_map('intval', $pieces));

  }else if(isset($_GET['spid'])){
    //require_once("../include/check_get_key.php");
    $spid = intval($_GET['spid']);

    $plist = "";
    $sql = "select `problem_id` FROM `problem` WHERE `problem_id`>=? AND defunct<>'A' ";
    $result = pdo_query($sql,$spid);
    foreach($result as $row){
      if($plist) $plist.=',';
      $plist.=$row[0];
    }
  }

?>
<html>
<head>
  <meta http-equiv="Pragma" content="no-cache">
  <meta http-equiv="Cache-Control" content="no-cache">
  <meta http-equiv="Content-Language" content="ko">
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
  <title><?php echo $MSG_CONTEST?> 등록</title>
</head>
<?php 
  include_once("problem_md_editor.php");
  echo '<script src="../template/bs3/marked.min.js"></script>';
?>

  <div class="admin-form-shell">
    <header class="admin-form-title"><h3><?php echo htmlentities($page_heading, ENT_QUOTES, 'UTF-8')?></h3></header>
    <form method=POST class="contest-form">
    <section class="contest-form-card">
    <p align=left>
      <label class="admin-field-label"><?php echo $MSG_CONTEST?> 이름</label>
      <input class="input input-xxlarge" style="width:100%;" type=text name=title value="<?php echo isset($title)?$title:""?>"><br><br>
    </p>
    </section>
    <section class="contest-form-card"><div class="contest-form-grid">
    <p align=left>
      <label class="admin-field-label">시작 시간</label>
      <input class=input-large type=date name='startdate' value='<?php echo date('Y').'-'. date('m').'-'.date('d')?>' size=4 >
      시: <input class=input-mini type=text name=shour size=2 value=<?php echo date('H')?>>&nbsp;
      분: <input class=input-mini type=text name=sminute value=00 size=2 >
    </p>
    <p align=left>
      <label class="admin-field-label">종료 시간</label>
      <input class=input-large type=date name='enddate' value='<?php echo date('Y').'-'. date('m').'-'.date('d')?>' size=4 >
      시: <input class=input-mini type=text name=ehour size=2 value=<?php echo (date('H')+4)%24?>>&nbsp;
      분: <input class=input-mini type=text name=eminute value=00 size=2 >
    </p>
    </div></section>
    <section class="contest-form-card"><p align=left>
      <label class="admin-field-label">문제 번호</label>
      <span class="admin-field-help">쉼표로 구분해 입력하세요.</span><br>
      <input id="plist" onchange="showTitles()" class=input-xxlarge placeholder="예: 1000, 1001, 1002" type=text style="width:100%" name=cproblem value="<?php echo isset($plist)?$plist:""?>">
      <div id="ptitles"></div>
    </p>
    <label class="admin-field-label">접속 허용 IP 대역</label>
      <input class=input-xxlarge type=text style="width:100%" name=subnet value='' placeholder='0.0.0.0/0'>
    </section>
    <section class="contest-form-card">
    <p align=left>
      <label class="admin-field-label"><?php echo $MSG_CONTEST?> 설명</label>
      <textarea class="problem-md-editor" data-md-mode="content" rows=13 name=description cols=80 data-placeholder="대회 안내를 입력하세요." placeholder="대회 안내를 입력하세요."><?php echo isset($description)?htmlentities($description,ENT_QUOTES,"UTF-8"):""?></textarea>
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
              $contest_lock = 0;
              $contest_type = 32 | (($is_assessment || ($copied_type & 512)) ? 512 : 0);
              for($i=0; $i<$locks_count; $i++){
                if($i==9) continue; // 수행평가 여부는 등록 메뉴(대회/수행평가)로 정하므로 체크박스로 보여 주지 않는다.
                echo "<input type=checkbox name='contest_type[]'  value=$i ".( $contest_type&(1<<$i)?"checked":"").">".$contest_locks[$i]."<br>";
              }
              if($contest_type & 512) echo "<input type=hidden name='contest_type[]' value=9><b>".$contest_locks[9]."</b><br>";
              ?>
            </p>
          </td>
          <td height="10px">
            <?php if($contest_type & 512){ ?>
            <p align=left>
              대상 반: <?php assessment_group_select("")?>
              <span class="admin-field-help">선택한 반의 학생만 이 <?php echo $MSG_CONTEST?>를 보고 들어갈 수 있습니다.</span>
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
              <input type=text name=password style="width:150px;" value="">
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
              <select id="copy_from" onchange="copy_user_from_contest($(this).val());" >
              <option value=0 ><?php echo $MSG_COPY_USER_LIST_FROM_CONTEST ?></option>
                        <?php
                                $contests="0";
                                foreach($_SESSION as $right=>$value){
                                        if(strpos($right,$OJ_NAME.'_m')===0){
                                        //      echo "<option>".substr($right,strlen($OJ_NAME."_m"))."[".strpos($right,$OJ_NAME.'_m')."]</option>";
                                                $contests.=",".substr($right,strlen($OJ_NAME."_m"));
                                        }
                                }
                                $contests=pdo_query("select contest_id,title from contest where contest_id in ($contests)  order by contest_id desc limit 20 ");
                                if(!empty($contests)){

                                        foreach( $contests as $contest ){
                                            echo "<option value='".$contest['contest_id']."'>".$contest['title']."</option>";
                                        }

                                }
                        ?>
                </select>

              <br>
              <textarea id="ulist" name='ulist' rows='10' style='width:100%;' placeholder='user1<?php echo "\n"?>user2<?php echo "\n"?>user3<?php echo "\n"?>
              <?php echo $MSG_PRIVATE_USERS_ADD?><?php echo "\n"?>'><?php if(isset($ulist)){ echo $ulist;}?></textarea>
            </p>
            <?php } ?>
          </td>
        </tr>
      </table>

      </section>
      <div align=center class="contest-form-actions">
        <?php require_once("../include/set_post_key.php");?>
        <input type=submit value='<?php echo $MSG_SAVE?>' name=submit>
      </div>
  </form>
</div>

<script>
  function copy_user_from_contest(cid){
      $("#ulist").val($.ajax({url:"ajax.php",method:"post",data:{"contest_id":cid,"m":"get_user_list_of_contest"},async:false}).responseText);
  }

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
<?php }

?>
</body>
</html>
