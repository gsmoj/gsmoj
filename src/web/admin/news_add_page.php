<?php
ob_start();
require_once("admin-header.php");
if(!(isset($_SESSION[$OJ_NAME.'_'.'administrator']))){
  exit(1);
}

$page_heading = $MSG_NEWS." - ".$MSG_ADD;

require_once("problem_markdown.inc.php");
include_once("problem_md_editor.php");
echo '<script src="../template/bs3/marked.min.js"></script>';
?>

<?php
if(isset($_GET['cid'])){
  $cid = intval($_GET['cid']);
  $sql = "SELECT * FROM news WHERE `news_id`=?";
  $result = pdo_query($sql,$cid);
  $row = $result[0];
  $title = $row['title'];
  $content = content_editor_text($row['content']);
  $defunct = $row['defunct'];
}
$plist = "";
if(isset($_POST['pid'])){
	sort($_POST['pid']);
	foreach($_POST['pid'] as $i){
	  if($plist)
	    $plist.=','.intval($i);
	  else
	    $plist = intval($i);
	}
	
  if(isset($_POST['hlist']))$plist = trim($_POST['hlist']);
  $pieces = explode(",",$plist );
  $pieces = array_unique($pieces);
  if($pieces[0]=="") unset($pieces[0]);
  $plist=implode(",",$pieces);

	  $content="[plist=".$plist."]".htmlentities($_POST['keyword'],ENT_QUOTES,"utf-8")."[/plist]";
}
?>

<script>document.body.classList.add('admin-form-page');</script>
<div class="admin-form-shell">
  <header class="admin-form-title"><h3><?php echo htmlentities($page_heading, ENT_QUOTES, 'UTF-8')?></h3></header>
  <form method=POST action=news_add.php class="admin-news-form admin-card admin-card--wide">
    <div class="admin-news-field">
      <label class="admin-field-label" for="title"><?php echo $MSG_TITLE?></label>
      <input type=text name='title' id='title' value='<?php echo isset($title)?htmlentities($title." (복사본)", ENT_QUOTES, 'UTF-8'):""?>'>
    </div>
    <div class="admin-news-field">
      <label class="admin-news-check">
        <input type="checkbox" name=showInMenu />
        <?php echo $MSG_NEWS_MENU?>
      </label>
    </div>
    <div class="admin-news-field">
      <textarea class="problem-md-editor" data-md-mode="content" name=content rows=20 data-placeholder="공지 내용을 입력하세요." placeholder="공지 내용을 입력하세요."><?php echo isset($content)?htmlentities($content,ENT_QUOTES,"UTF-8"):""?></textarea>
    </div>
    <!--  <input class='btn btn-primary' id='ai_bt' type=button value='AI로 작성' onclick='ai_gen()' >  -->
    <div class="admin-form-actions">
      <input type=reset class='btn btn-default' value='<?php echo $MSG_RESET?>'>
      <input type=submit class='btn btn-primary' value='<?php echo $MSG_SAVE?>' name=submit>
    </div>
    <?php require_once("../include/set_post_key.php");?>
  </form>
</div>
<script>

	function ai_gen(filename){
		    let oldval=$('#ai_bt').val();
		    $('#ai_bt').val('AI가 생각하는 중입니다... 잠시만 기다려 주세요...');
		    $('#ai_bt').prop('disabled', true);;
		    let title=$('#title').val();
		    $.ajax({
		    	url: '../<?php echo $OJ_AI_API_URL?>', 
			type: 'GET',
			data: { title: title },
			success: function(data) {
			    console.log(title);
			    if(title==""){
				    $('#title').val(data);
			    }else{
				    let description="<span class='md'>"+(data)+"</span>";
				    let preview=$("#previewFrame").contents();
				    $("textarea").eq(0).val(description); // 假设 #file_data 是 div
			    }
		    	    $('#ai_bt').prop('disabled', false);;
			    $('#ai_bt').val('AI로 작성');
			},
			error: function() {
			    $('#ai_bt').val('데이터를 가져오지 못했습니다');
		    	    $('#ai_bt').prop('disabled', false);;
			}
		    });
	}
</script>
