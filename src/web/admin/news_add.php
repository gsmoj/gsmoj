<?php
ob_start();
require_once ("admin-header.php");
require_once("../include/check_post_key.php");
if(!(isset($_SESSION[$OJ_NAME.'_'.'administrator']))){
  exit(1);
}

require_once("../include/db_info.inc.php");
require_once("../include/my_func.inc.php");
require_once("problem_markdown.inc.php");

//contest_id
$title = $_POST['title'];
$content = $_POST['content'];
$showInMenu = isset($_POST['showInMenu']) ? $_POST['showInMenu'] : "";
$menu = $showInMenu == "on" ? 1 : 0;

$user_id = $_SESSION[$OJ_NAME.'_'.'user_id'];



// 마크다운으로 쓴 글은 공지 화면에서 그려지도록 감싸고, 예전 HTML 공지는 그대로 저장한다.
$content = content_markdown_wrap($content);



$sql = "INSERT INTO news(`user_id`,`title`,`content`,`time`,`menu`) VALUES(?,?,?,now(),?)";
pdo_query($sql,$user_id,$title,$content,$menu);
$sessionDataKey = $OJ_NAME.'_'."_MENU_NEWS_CACHE";
unset($_SESSION[$sessionDataKey]);

echo "<script>alert('저장했습니다.');window.location.href=\"news_list.php\";</script>";
?>
