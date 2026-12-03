<?php
// 수행평가(contest_type 9번 비트)는 제목과 안내 문구를 "수행평가"로 표시한다.
$gs_contest_label = (isset($is_assessment) && $is_assessment) ? (isset($MSG_ASSESSMENT) ? $MSG_ASSESSMENT : "수행평가") : $MSG_CONTEST;
$show_title=$gs_contest_label.$view_cid." - ".$view_title." - $OJ_NAME"; ?>
<?php include("template/$OJ_TEMPLATE/header.php");?>
<style>
.ui.label.pointing.below.left::before {
    left: 12%;
}

.ui.label.pointing.below.right::before {
    left: 88%;
}

.ui.label.pointing.below.left {
    margin-bottom: 0;
}

.ui.label.pointing.below.right {
    margin-bottom: 0;
    float: right;
}

#back_to_contest {
    display: none;
}
</style>

<div class="padding">
    <h1><?php echo $gs_contest_label.$view_cid?> - <?php echo $view_title ?></h1>
    <div class="ui pointing below left label"><?php echo $view_start_time?></div>
    <div class="ui pointing below right label"><?php echo $view_end_time?></div>

    <div id="timer-progress" class="ui tiny indicating progress success" data-percent="50">
        <div class="bar" style="width: 0%; transition-duration: 300ms;"></div>
    </div>

    <div class="ui grid">
        <div class="row">
            <div class="column">
                <div class="ui buttons">
                    <?php // 수행평가 순위는 관리자와 회차 관리자(교사)에게만 보여 준다. ?>
                    <?php if (!$is_assessment || isset($_SESSION[$OJ_NAME.'_'.'administrator']) || isset($_SESSION[$OJ_NAME.'_m'.$cid])) { ?>
                    <a class="ui small blue button" href="contestrank.php?cid=<?php echo $view_cid?>">ACM<?php echo $MSG_STANDING?></a>
                    <a class="ui small yellow button" href="contestrank-oi.php?cid=<?php echo $view_cid?>">OI<?php echo $MSG_STANDING?></a>
                    <?php } ?>
                    <a class="ui small positive button" href="status.php?cid=<?php echo $view_cid?>"><?php echo $MSG_STATUS?></a>
                    <!-- <a class="ui small pink button" href="conteststatistics.php?cid=<?php echo $view_cid?>"><?php echo $MSG_STATISTICS?></a> -->
                </div>
                <div class="ui buttons right floated">

                    <?php
          // 수행평가는 진행 상태·공개 여부 배지를 보여 주지 않는다(시작·종료는 위 시간 표시와 진행 막대로 안내).
          if (!$is_assessment) {
          if ($now>$end_time)
          echo "<span class=\"ui small button grey\">$MSG_Ended</span>";
          else if ($now<$start_time)
          echo "<span class=\"ui small button red\">$MSG_Contest_Pending</span>";
          else
          echo "<span class=\"ui small button green\">$MSG_Running</span>";
          if ($view_private=='0')
          echo "<span class=\"ui small button blue\">$MSG_Public</span>";
          else
          echo "<span class=\"ui small button pink\">$MSG_Private</span>";
          }
          ?>
        <?php if(isset($_SESSION[$OJ_NAME.'_'.'administrator']) || isset($_SESSION[$OJ_NAME.'_m'.$cid ])) {?>
          <a href="suspect_list.php?cid=<?php echo $view_cid?>" class="ui small blue button"><?php echo $MSG_IP_VERIFICATION?></a>
          <a href="user_set_ip.php?cid=<?php echo $view_cid?>" class="ui small green button"><?php echo $MSG_SET_LOGIN_IP?></a>
          <a target="_blank" href="../../admin/contest_edit.php?cid=<?php echo $view_cid?>" class="ui small red button"><?php echo "$MSG_EDIT"?></a>
          <?php if ($is_assessment) { ?>
          <a target="_blank" href="admin/assessment_event_list.php?cid=<?php echo $view_cid?>" class="ui small orange button"><?php echo isset($MSG_ASSESSMENT_EVENT) ? $MSG_ASSESSMENT_EVENT : "감지 기록"?></a>
          <?php } ?>
          <a target="_blank" href="group_statistics.php?list=<?php echo $pids?>" class="ui small blue button"><?php echo "$MSG_GROUP_NAME $MSG_STATISTICS"?></a>
        <?php } ?>

                    <span class="ui small button"><?php echo $MSG_Server_Time ?>:<span id=nowdate><?php echo date("Y-m-d H:i:s")?></span></span>
                </div>
            </div>
        </div>
        <?php if ($is_assessment) { ?>
        <div class="row">
            <div class="column">
                <div class="ui warning message"><?php echo isset($MSG_ASSESSMENT_NOTICE) ? $MSG_ASSESSMENT_NOTICE : "이 수행평가는 진행 중 화면 이탈, 붙여넣기, 복사, 한 번에 많은 코드 입력이 기록됩니다."?></div>
            </div>
        </div>
        <?php } ?>
        <?php if($view_description){ ?>
        <div class="row">
            <div class="column">
                <h4 class="ui top attached block header"><?php echo $MSG_Contest_Infomation ?></h4>
                <div class="ui bottom attached segment font-content">
                    <?php echo $view_description?>
                </div>
            </div>
        </div>
        <?php } ?>
        <div class="row">
            <div class="column">
                <table class="ui selectable celled table">
                    <thead>
                        <tr>
                            <th class="one wide" style="text-align: center">
                                    <?php if(isset($_SESSION[$OJ_NAME.'_'.'user_id'])) echo "상태" ?>
                            </th>
                            <th class="two wide" style="text-align: center"><?php echo $MSG_PROBLEM_ID ?></th>
                            <th><?php echo $MSG_TITLE ?></th>
                            <!-- <th><?php //echo $MSG_SOURCE ?></th>  -->
                            <th class="one wide center aligned"><?php echo $MSG_AC ?></th>
                            <th class="one wide center aligned"><?php echo $MSG_SUBMIT_NUM ?></th>
                        </tr>
                    </thead>
                    <tbody>
                   
                        <?php
                        foreach($view_problemset as $row){
                          echo "<tr>";
                          foreach($row as $table_cell){
                            echo "<td>".$table_cell."</td>";
                          }
                          echo "</tr>";
                        }
                        ?>
                       
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
$(function() {
    $('#timer-progress').progress({
        value: Date.now() / 1000 - <?php echo strtotime($view_start_time)?>,
        total: <?php echo (strtotime($view_end_time)- strtotime($view_start_time))?>
    });
});

$(function() {
    setInterval(function() {
        $('#timer-progress').progress({
            value: Date.now() / 1000 - <?php echo strtotime($view_start_time)?>,
            total: <?php echo (strtotime($view_end_time)- strtotime($view_start_time))?>
        });
    }, 5000);
});
</script>
<script src="include/sortTable.js"></script>
<script src="<?php echo $OJ_CDN_URL.$path_fix."template/bs3/"?>marked.min.js"></script>
<script>
var diff = new Date("<?php echo date("Y/m/d H:i:s")?>").getTime() - new Date().getTime();
//alert(diff);
function clock() {
    var x, h, m, s, n, xingqi, y, mon, d;
    var x = new Date(new Date().getTime() + diff);
    y = x.getYear() + 1900;
    if (y > 3000) y -= 1900;
    mon = x.getMonth() + 1;
    d = x.getDate();
    xingqi = x.getDay();
    h = x.getHours();
    m = x.getMinutes();
    s = x.getSeconds();
    n = y + "-" + mon + "-" + d + " " + (h >= 10 ? h : "0" + h) + ":" + (m >= 10 ? m : "0" + m) + ":" + (s >= 10 ? s :
        "0" + s);
    //alert(n);
    document.getElementById('nowdate').innerHTML = n;
    setTimeout("clock()", 1000);
}
clock();
    // show count down if $OJ_CONTEST_LIMIT_KEYWORD triggered 
<?php if(isset($time_left)){    ?>
    var time_left=<?php echo $time_left ;?> ;
    function count_down(){
        time_left--;
        if(time_left>0){
                let notice="<?php echo $MSG_LeftTime ?>"+":"+Math.floor(time_left/60))+
                            "<?php echo $MSG_MINUTES ?>"+(time_left % 60)+
                            "<?php echo $MSG_SECONDS ?>";
            $("#time_left").html(notice);
        }
    }
    setInterval("count_down()", 1000);
<?php }?>
    $(document).ready(function (){
                // 문제 화면과 같은 규칙으로 그린다. 동기 렌더링이어야 parse 결과가 문자열로 돌아온다.
                marked.use({
                  async: false,
                  pedantic: false,
                  gfm: true,
                  breaks: true,
                  mangle: false,
                  headerIds: false
                });
                $(".md").each(function(){
                        // 코드 블록이 있으면 <,>가 엔티티로 바뀌지 않도록 글자만 읽는다.
                        let src = $(this).html();
                        if (src.indexOf("```") != -1) src = $(this).text();
                        $(this).html(marked.parse(src));
                });
                // adding note for ```input1  ```output1 in description
                for(let i=1;i<10;i++){
                        $(".language-input"+i).parent().before("<div><?php echo $MSG_Input?>"+i+":</div>");
                        $(".language-output"+i).parent().before("<div><?php echo $MSG_Output?>"+i+":</div>");
                }
        $(".md table tr td").css({
            "border": "1px solid grey",
            "text-align": "center",
            "width": "200px",
            "height": "30px"
        });
        $(".md table th").css({
            "border": "1px solid grey",
            "width": "200px",
            "height": "30px",
            "background-color": "#9e9e9ea1",
            "text-align": "center"
        });
    });

</script>

<?php include("template/$OJ_TEMPLATE/footer.php");?>
