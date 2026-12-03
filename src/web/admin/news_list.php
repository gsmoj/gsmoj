<?php
require("admin-header.php");
require_once("../include/set_get_key.php");

if(!isset($_SESSION[$OJ_NAME.'_'.'administrator'])){
  exit(1);
}

if(isset($OJ_LANG)){
  require_once("../lang/$OJ_LANG.php");
}
?>

<title><?php echo $MSG_NEWS." ".$MSG_LIST?></title>

<div class='padding admin-content-page'>
<div class="admin-page-heading">
  <div><h3><?php echo $MSG_NEWS." ".$MSG_LIST?></h3><p><?php echo $MSG_HELP_NEWS_LIST?></p></div>
  <a href="news_add_page.php" class="btn btn-primary"><?php echo $MSG_NEWS." ".$MSG_ADD?></a>
</div>

<?php
$sql = "SELECT COUNT('news_id') AS ids FROM `news`";
$result = pdo_query($sql);
$row = $result[0];

$ids = intval($row['ids']);

$idsperpage = 25;
$pages = intval(ceil($ids/$idsperpage));

if(isset($_GET['page'])){ $page = intval($_GET['page']);}
else{ $page = 1;}

$pagesperframe = 5;
$frame = intval(ceil($page/$pagesperframe));

$spage = ($frame-1)*$pagesperframe+1;
$epage = min($spage+$pagesperframe-1, $pages);

$sid = ($page-1)*$idsperpage;

$sql = "";
if(isset($_GET['keyword']) && $_GET['keyword']!=""){
  $keyword = $_GET['keyword'];
  $keyword = "%$keyword%";
  $sql = "SELECT `news_id`,`user_id`,`title`,`time`,`defunct`,`importance`,`menu` FROM `news` WHERE (title LIKE ?) OR (content LIKE ?) ORDER BY `news_id` DESC";
  $result = pdo_query($sql,$keyword,$keyword);
}else{
  $sql = "SELECT `news_id`,`user_id`,`title`,`time`,`defunct`,`importance`,`menu` FROM `news` ORDER BY `news_id` DESC LIMIT $sid, $idsperpage";
  $result = pdo_query($sql);
}
?>

<form action=news_list.php class="form-search form-inline admin-list-search">
  <input type="text" name='keyword' class="form-control search-query"
    value="<?php echo htmlentities($_GET['keyword']??"", ENT_QUOTES, 'UTF-8')?>"
    placeholder="<?php echo $MSG_TITLE.', '.$MSG_CONTENTS?>">
  <button type="submit" class="btn btn-primary"><?php echo $MSG_SEARCH?></button>
</form>

  <div class="admin-table-wrap">
  <table class="table admin-news-table">
    <thead>
    <tr>
      <th>번호</th>
      <th class="admin-news-title"><?php echo $MSG_TITLE?></th>
      <th>수정일</th>
      <th>게시 상태</th>
      <th>중요도</th>
      <th>메뉴 표시</th>
      <th><?php echo $MSG_COPY?></th>
    </tr>
    </thead>
    <tbody>
    <?php
    foreach($result as $row){
      echo "<tr news_id='".$row['news_id']."'>";
        echo "<td>".$row['news_id']."</td>";
        echo "<td class='admin-news-title'><a href='news_edit.php?id=".$row['news_id']."'>".htmlentities($row['title']==""?"(제목 없음)":$row['title'])."</a>"."</td>";
        echo "<td class='admin-news-time'>".$row['time']."</td>";
        echo "<td><a href=news_df_change.php?id=".$row['news_id']."&getkey=".htmlentities($_SESSION[$OJ_NAME.'_'.'getkey'], ENT_QUOTES, 'UTF-8')." title='눌러서 게시 상태 전환'>".($row['defunct']=="N"?"<span class='admin-badge admin-badge--on'>게시 중</span>":"<span class='admin-badge admin-badge--off'>숨김</span>")."</a>"."</td>";
        echo "<td fd='importance' class='admin-inline-edit' title='더블클릭하여 수정'>" . ($row['importance']). "</td>";
        echo "<td fd='menu'>" . ($row['menu'] == 1 ? "<span class='admin-badge admin-badge--info'>표시</span>" : "<span class='admin-badge admin-badge--off'>미표시</span>") . "</td>";
        echo "<td><a class='btn btn-default btn-sm' href=news_add_page.php?cid=".$row['news_id'].">".$MSG_COPY."</a></td>";
      echo "</tr>";
    }
    ?>
    </tbody>
  </table>
  </div>
<p class="admin-field-help admin-news-help"><?php echo $MSG_HELP_ADD_FAQS?></p>

<?php
if(!(isset($_GET['keyword']) && $_GET['keyword']!=""))
{
  echo "<div style='display:inline;'>";
  echo "<nav class='center'>";
  echo "<ul class='pagination pagination-sm'>";
  echo "<li class='page-item'><a href='news_list.php?page=".(strval(1))."'>&lt;&lt;</a></li>";
  echo "<li class='page-item'><a href='news_list.php?page=".($page==1?strval(1):strval($page-1))."'>&lt;</a></li>";
  for($i=$spage; $i<=$epage; $i++){
    echo "<li class='".($page==$i?"active ":"")."page-item'><a title='go to page' href='news_list.php?page=".$i."'>".$i."</a></li>";
  }
  echo "<li class='page-item'><a href='news_list.php?page=".($page==$pages?strval($page):strval($page+1))."'>&gt;</a></li>";
  echo "<li class='page-item'><a href='news_list.php?page=".(strval($pages))."'>&gt;&gt;</a></li>";
  echo "</ul>";
  echo "</nav>";
  echo "</div>";
}
?>

</div>
<script>
function admin_mod(){
	var tb_name="news";
	var fd_name="importance";
	// ajax.php는 news의 importance 필드만 인라인 수정을 허용한다. 메뉴 표시는 수정 화면에서 바꾼다.
	let fd_array = ["importance"];

	for (let fd_name of fd_array) {
		$("td[fd="+fd_name+"]").each(function(){
			let sp=$(this);
			let fd=$(this).attr("fd");
			let data_id=$(this).parent().attr(tb_name+'_id');
			$(this).dblclick(function(){
				let data=sp.text();
				sp.html("<form onsubmit='return false;'><input type=hidden name='m' value='"+tb_name+"_update_"+fd+"'><input type='hidden' name='"+tb_name+"_id' value='"+data_id+"'><input type='text' name='"+fd+"' value='"+data+"' selected='true' class='input-mini' size=20 ></form>");
				let ipt=sp.find("input[name="+fd+"]");
				ipt.focus();
				ipt[0].select();
				sp.find("input").change(function(){
					let newdata=sp.find("input[name="+fd+"]").val();
					$.post("ajax.php",sp.find("form").serialize()).done(function(){
						console.log("new "+fd );
						sp.html(newdata);
					});

				});
			});
		});
	}
}
$(document).ready(function(){
        admin_mod();
});

</script>

<?php
// 공지 등록·수정 직후 한 번만 저장 완료 안내 모달을 띄운다. (news_add.php, news_edit.php가 남긴 메시지)
$news_flash = isset($_SESSION[$OJ_NAME.'_'.'news_flash']) ? $_SESSION[$OJ_NAME.'_'.'news_flash'] : null;
unset($_SESSION[$OJ_NAME.'_'.'news_flash']);
if (is_array($news_flash)) {
  $flash_msg = htmlentities($news_flash[0], ENT_QUOTES, 'UTF-8');
  $flash_title = htmlentities($news_flash[1] === "" ? "(제목 없음)" : $news_flash[1], ENT_QUOTES, 'UTF-8');
  $flash_id = intval($news_flash[2]);
?>
<style>
  .news-save-modal { align-items: center; background: rgba(15, 23, 42, .45); display: flex; inset: 0; justify-content: center; padding: 16px; position: fixed; z-index: 2000; }
  .news-save-modal__box { background: var(--admin-surface, #fff); border-radius: 14px; box-shadow: 0 20px 50px rgba(15, 23, 42, .25); max-width: 420px; padding: 28px 24px 20px; text-align: center; width: 100%; }
  .news-save-modal__icon { align-items: center; background: #dcfce7; border-radius: 50%; color: #16a34a; display: inline-flex; font-size: 26px; font-weight: 800; height: 52px; justify-content: center; margin-bottom: 14px; width: 52px; }
  .news-save-modal__box h4 { color: var(--admin-text, #1f2937); font-size: 18px; font-weight: 700; margin: 0 0 8px; }
  .news-save-modal__box p { color: var(--admin-muted, #64748b); margin: 0 0 20px; overflow-wrap: anywhere; }
  .news-save-modal__actions { display: flex; gap: 8px; justify-content: center; }
  .news-save-modal__actions .btn { align-items: center; background-image: none; border-radius: 8px; box-shadow: none; display: inline-flex; font-weight: 600; height: 38px; justify-content: center; line-height: 1; min-width: 96px; padding: 0 16px; text-shadow: none; }
  .news-save-modal__actions .btn-default { background: #fff; border: 1px solid var(--admin-border, #dfe5ee); color: var(--admin-text, #1f2937); }
  .news-save-modal__actions .btn-default:hover { background: #f1f5f9; }
</style>
<div class="news-save-modal" id="newsSaveModal" role="dialog" aria-modal="true" aria-labelledby="newsSaveModalTitle">
  <div class="news-save-modal__box">
    <div class="news-save-modal__icon" aria-hidden="true">✓</div>
    <h4 id="newsSaveModalTitle"><?php echo $flash_msg?></h4>
    <p>‘<?php echo $flash_title?>’</p>
    <div class="news-save-modal__actions">
      <?php if ($flash_id > 0) { ?><a class="btn btn-default" href="../viewnews.php?id=<?php echo $flash_id?>" target="_blank" rel="noopener">공지 보기</a><?php } ?>
      <button type="button" class="btn btn-primary" id="newsSaveModalOk">확인</button>
    </div>
  </div>
</div>
<script>
(function () {
  var modal = document.getElementById('newsSaveModal');
  function close() { if (modal) { modal.remove(); modal = null; document.removeEventListener('keydown', onKey); } }
  function onKey(e) { if (e.key === 'Escape') close(); }
  document.getElementById('newsSaveModalOk').addEventListener('click', close);
  modal.addEventListener('click', function (e) { if (e.target === modal) close(); });
  document.addEventListener('keydown', onKey);
  document.getElementById('newsSaveModalOk').focus();
})();
</script>
<?php } ?>
