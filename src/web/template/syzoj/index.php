<?php $show_title="$MSG_HOME - $OJ_NAME"; ?>
<?php include("template/$OJ_TEMPLATE/header.php");?>
<head>
<link rel="stylesheet" href="<?php echo "template/$OJ_TEMPLATE";?>/css/slide.css">
<style>
    .home-hero {
        position: relative;
        overflow: hidden;
        margin: 0 0 1.5rem;
        padding: 36px 40px;
        width: 100%;
        box-sizing: border-box;
        border: 0;
        border-radius: 20px;
        color: #fff;
        background: linear-gradient(135deg, #1f2937 0%, #111827 70%, #1d4ed8 140%);
        box-shadow: none;
    }
    .home-hero::after {
        position: absolute;
        right: 38px;
        top: 50%;
        color: rgba(255, 255, 255, .12);
        content: "GSM";
        font-size: 74px;
        font-weight: 800;
        letter-spacing: 8px;
        line-height: 1;
        transform: translateY(-50%);
    }
    .home-hero h1 {
        position: relative;
        z-index: 1;
        margin: 0 0 8px;
        font-size: 30px;
        letter-spacing: -.5px;
    }
    .home-hero p {
        position: relative;
        z-index: 1;
        max-width: 620px;
        margin: 0 0 22px;
        color: #cbd5e1;
        font-size: 15px;
    }
    .home-hero-actions {
        position: relative;
        z-index: 1;
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
    }
    .home-hero-actions .button {
        margin: 0;
        border-radius: 10px;
    }
    .home-hero-actions .button.primary {
        background: #2563eb;
    }
    /* Semantic UI가 basic 버튼의 hover·focus 배경을 흰색(!important)으로 바꿔 흰 글자가 묻히므로, 상태마다 반투명 배경을 직접 준다. */
    .home-hero-actions .ui.basic.button,
    .home-hero-actions .ui.basic.button:focus {
        color: #fff !important;
        background: rgba(255, 255, 255, .06) !important;
        box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .45) !important;
        transition: background-color .15s ease, box-shadow .15s ease;
    }
    .home-hero-actions .ui.basic.button:hover {
        color: #fff !important;
        background: rgba(255, 255, 255, .16) !important;
        box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .8) !important;
    }
    .home-hero-actions .ui.basic.button:active {
        color: #fff !important;
        background: rgba(255, 255, 255, .24) !important;
    }
    .home-hero-actions .button:focus { outline: none; }
    .home-hero-actions .button:focus-visible { outline: 2px solid #93c5fd; outline-offset: 2px; }
    .home-content-grid {
        display: grid !important;
        grid-template-columns: minmax(0, 2fr) minmax(240px, 1fr);
        column-gap: 1.5rem;
        width: 100%;
        min-width: 0;
        margin: 0 !important;
    }
    /* Semantic UI의 `.ui.grid > [class*="eleven wide"].column` 너비(!important)보다 우선하도록 선택자를 구체화한다. */
    .ui.grid.home-content-grid > .wide.column {
        display: block;
        float: none !important;
        width: auto !important;
        min-width: 0;
        padding: 0 !important;
    }
    .home-content-grid .ui.top.attached.block.header {
        margin-top: 0 !important;
        padding: 1.25rem 1.5rem .25rem !important;
        border: 0 !important;
        border-radius: 20px 20px 0 0 !important;
        background: #fff !important;
        color: #111827 !important;
        font-size: 16px;
        font-weight: 600;
        box-shadow: none;
    }
    .home-content-grid .ui.top.attached.block.header {
        display: flex;
        align-items: center;
        gap: 8px;
        white-space: nowrap;
    }
    .home-content-grid .ui.top.attached.block.header > .icon {
        margin: 0;
    }
    .home-content-grid .ui.top.attached.block.header > a {
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .home-content-grid .ui.bottom.attached.segment {
        margin-bottom: 1.5rem !important;
        min-width: 0;
        padding: .5rem 1.5rem 1.25rem !important;
        border: 0 !important;
        border-radius: 0 0 20px 20px !important;
        background: #fff !important;
        box-shadow: none;
    }
    .home-content-grid .ui.bottom.attached.segment table tr {
        border-bottom: 0 !important;
    }
    .home-content-grid .ui.bottom.attached.segment table tr:last-child {
        border-bottom: 0 !important;
    }
    .home-content-grid table {
        width: 100%;
        max-width: 100%;
        table-layout: fixed;
    }
    .home-content-grid th,
    .home-content-grid td {
        min-width: 0;
        overflow-wrap: anywhere;
        word-break: break-word;
    }
    #submission {
        max-width: 100%;
    }
    @media (max-width: 767px) {
        .home-hero { margin: 0 0 1rem; padding: 28px 24px; border-radius: 16px; }
        .home-hero h1 { font-size: 25px; }
        .home-hero p { font-size: 14px; }
        .home-hero::after { right: 20px; font-size: 42px; letter-spacing: 4px; }
        .home-hero-actions { flex-direction: column; align-items: stretch; }
        .home-hero-actions .button { width: 100%; }
        .home-content-grid.ui.grid {
            display: grid !important;
            grid-template-columns: minmax(0, 1fr);
            row-gap: 0;
            margin: 0 !important;
        }
        .home-content-grid.ui.grid > .column {
            display: block;
            width: 100% !important;
            min-width: 0;
            padding: 0 !important;
        }
        .home-content-grid .ui.bottom.attached.segment { margin-bottom: 1rem !important; padding: .5rem 1rem 1rem !important; }
        .home-content-grid .ui.top.attached.block.header { padding: 1rem 1rem .25rem !important; }
        .home-content-grid .ui.bottom.attached.segment {
            overflow-x: hidden;
        }
        .home-content-grid .ui.top.attached.block.header {
            white-space: normal;
        }
        .home-content-grid th,
        .home-content-grid td {
            white-space: normal;
        }
    }
</style>
</head>
<?php
// syzoj 메인 페이지는 왼쪽 11칸, 오른쪽 5칸의 Semantic UI 그리드로 구성된다.
// 왼쪽은 공지/랭킹/메인 콘텐츠, 오른쪽은 검색/최근 문제/최근 대회를 담당한다.
?>
<div class="padding gs-plain">
    <section class="home-hero">
        <h1><?php echo htmlspecialchars($OJ_NAME, ENT_QUOTES, 'UTF-8'); ?></h1>
        <p><?php echo $MSG_HOME; ?>에서 문제를 풀고, 코드를 제출하고, 실력을 쌓아보세요.</p>
        <div class="home-hero-actions">
            <a class="ui primary button" href="problemset.php"><i class="code icon"></i><?php echo $MSG_PROBLEM; ?> 풀기</a>
            <a class="ui basic button" href="contest.php"><i class="calendar icon"></i><?php echo $MSG_CONTEST; ?> 보기</a>
            <a class="ui basic button" href="ranklist.php"><i class="trophy icon"></i><?php echo $MSG_RANKLIST; ?></a>
        </div>
    </section>

    <div class="ui grid home-content-grid">
        <div class="eleven wide column">
            
            <?php // 최근 공지 10개를 메인 영역 최상단에 노출한다. ?>
            <?php
            $sql_news = "select * FROM `news` WHERE `defunct`!='Y' AND `title`!='faqs.cn' ORDER BY `time` DESC LIMIT 5";
            $result_news = mysql_query_cache( $sql_news );
            $latest_news_id = (!empty($result_news) && isset($result_news[0]['news_id'])) ? intval($result_news[0]['news_id']) : 0;
            ?>
            <h4 class="ui top attached block header"><i class="ui info icon"></i><a href="<?php echo $latest_news_id ? 'viewnews.php?id='.$latest_news_id : '#'; ?>"><?php echo $MSG_NEWS;?></a></h4>
            <div class="ui bottom attached segment">
                <table class="ui very basic table">
                    <thead>
                        <tr>
                            <th><?php echo $MSG_TITLE;?></th>
                            <th><?php echo $MSG_TIME;?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ( $result_news ) {
                            foreach ( $result_news as $row ) {
                                echo "<tr>"."<td>"
                                    ."<a href=\"viewnews.php?id=".$row["news_id"]."\">"
                                    .$row["title"]."</a></td>"
                                    ."<td>".$row["time"]."</td>"."</tr>";
                            }
                        }else{
                            echo "공지를 불러오지 못했습니다. 데이터베이스 연결 또는 계정을 확인하세요.";
                        }
                        ?>
                    </tbody>
                </table>
            </div>

            <?php /* 이미지 슬라이드 영역.
            image/slide1.jpg, slide2.jpg ... 파일이 있으면 캐러셀을 보여주던 코드지만 현재는 비활성화되어 있다.
            <?php if(file_exists("image/slide1.jpg")){ ?>
            <h4 class="ui top attached block header"><i class="th icon"></i><?php echo $OJ_NAME ?></h4>
            <div class="ui bottom attached center aligned segment carousel">
                <div class="carousel-arrow left" onclick="prevSlide()">&lt;</div> <?php for($i=1;file_exists("image/slide$i.jpg");$i++){ ?>
                <div class="carousel-slide <?php if($i==1) echo "active";?>" style="background-image: url('image/slide<?php echo $i ?>.jpg')"></div>
                <?php } ?>
                
                <div class="carousel-arrow right" onclick="nextSlide()">&gt;</div> <div class="carousel-dots">
                    <span class="carousel-dot active" data-index="0"></span>
                    <span class="carousel-dot" data-index="1"></span>
                    <span class="carousel-dot" data-index="2"></span>
                </div>
            </div>
            <?php } ?>
            */ ?>

<?php
// 페이지네이션 영역. 현재 메인 공지 목록이 여러 페이지로 나뉠 때만 표시된다.
if(isset($pages) && $pages>1 ){
  echo "<div style='display:inline;'>";
  echo "<nav class='center'>";
  echo "<ul class='pagination pagination-sm'>";
  echo "<li class='page-item'><a href='index.php?page=".(strval(1))."'>&lt;&lt;</a></li>";
  echo "<li class='page-item'><a href='index.php?page=".($page==1?strval(1):strval($page-1))."'>&lt;</a></li>";
  for($i=$spage; $i<=$epage; $i++){
    echo "<li class='".($page==$i?"active ":"")."page-item'><a title='페이지 이동' href='index.php?page=".$i."'>".$i."</a></li>";
  }
  echo "<li class='page-item'><a href='index.php?page=".($page==$pages?strval($page):strval($page+1))."'>&gt;</a></li>";
  echo "<li class='page-item'><a href='index.php?page=".(strval($pages))."'>&gt;&gt;</a></li>";
  echo "</ul>";
  echo "</nav>";
  echo "</div>";
}
?>

<?php
/* 이달의 스타 유저.
 * 이번 달에 처음 정답 처리된 문제 수를 기준으로 TOP 10을 계산한다.
 * 진행 중인 NOIP/시험성 대회 문제는 $not_in_noip_contests 조건으로 제외된다.
 */
$month_id=mysql_query_cache("select solution_id from solution where  in_date<date_add(curdate(),interval -day(curdate())+1 DAY) order by solution_id desc limit 1;");
if(!empty( $month_id) && isset($month_id[0][0]) ) $month_id=$month_id[0][0];else $month_id=0;
$view_month_rank=mysql_query_cache("select user_id,nick,count(distinct(problem_id)) ac from solution where solution_id>$month_id and problem_id>0  $not_in_noip_contests and user_id not in (".$OJ_RANK_HIDDEN.")  and result=4 and first_time=1 group by user_id,nick order by ac desc limit 10");
            if ( !empty($view_month_rank) ) {
        ?>
            <h4 class="ui top attached block header"><i class="ui star icon"></i><?php echo "랭킹"?></h4>
            <div class="ui bottom attached segment">
                <table class="ui very basic center aligned table" style="table-layout: fixed; ">
                    <tbody>
        <?php
                            // 좁은 칸이라 티어 아이콘만 표시하고, 티어 이름은 마우스를 올리면 보이게 한다.
                            require_once(dirname(__FILE__)."/../../include/tier.inc.php");
                            gs_tier_prefetch(array_column($view_month_rank, 0));
                            foreach ( $view_month_rank as $row ) {
                                    echo "<tr>".
                                            "<td><a target='_blank' href='userinfo.php?user=".htmlentities($row[0],ENT_QUOTES,"UTF-8")."'>".htmlentities($row[0],ENT_QUOTES,"UTF-8")."</a>".gs_user_tier_badge($row[0], false, false)."</td>".
                                            "<td>".($row[1])."</td>".
                                            "<td>".($row[2])."</td>".
                                            "</tr>";
                            }
        ?>
                    </tbody>
                </table>
            </div>
        <?php
            }
/* 이달의 스타 유저 영역 끝 */
?>

            <?php // $OJ_INDEX_NEWS_TITLE과 같은 제목의 공지를 메인 안내 콘텐츠로 표시한다. ?>
            <h4 class="ui top attached block header"><i class="ui star icon"></i><?php echo $OJ_INDEX_NEWS_TITLE;?></h4>
            <div class="ui bottom attached segment">
                <table class="ui very basic left aligned table" style="table-layout: fixed; ">
                    <tbody>

                        <?php
                        $sql_news = "select * FROM `news` WHERE `defunct`!='Y' AND `title`='$OJ_INDEX_NEWS_TITLE' ORDER BY `importance` ASC,`time` DESC LIMIT 10";
                        $result_news = mysql_query_cache( $sql_news );
                        if ( $result_news ) {
                            foreach ( $result_news as $row ) {
                                echo "<tr>"."<td>"
                                    .bbcode_to_html($row["content"])."</td></tr>";
                            }
                        }
                        ?>
                         <tr><td>
                                 <center> 최근 제출 현황 :
                                         <?php echo $speed?> .
                                         <div id=submission style="width:80%;height:300px"></div>
                                 </center>

                        </td></tr>

                    </tbody>
                </table>
            </div>
        </div>
        
        <div class="right floated five wide column">
            
            <?php // 문제 번호를 바로 입력해 problem.php?id=... 로 이동하는 빠른 검색 폼. ?>
            <h4 class="ui top attached block header"><i class="ui search icon"></i><?php echo $MSG_SEARCH;?></h4>
            <div class="ui bottom attached segment">
                <form action="problem.php" method="get">
                    <div class="ui search" style="width: 100%; ">
                        <div class="ui left icon input" style="width: 100%; ">
                            <input class="prompt" style="width: 100%; " type="text" placeholder="<?php echo $MSG_PROBLEM_ID ;?> …" name="id">
                            <i class="search icon"></i>
                        </div>
                        <div class="results" style="width: 100%; "></div>
                    </div>
                </form>
            </div>

            <h4 class="ui top attached block header"><i class="ui rss icon"></i> <?php echo $MSG_RECENT_PROBLEM;?> </h4>
            <div class="ui bottom attached segment">
                <table class="ui very basic center aligned table">
                    <thead>
                        <tr>
                            <th width="60%"><?php echo $MSG_TITLE;?></th>
                            <th width="40%"><?php echo $MSG_TIME;?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                        // 현재 진행 중인 특수 올림피아드(NOIP) 모드 대회의 문항들은 유출 방지를 위해 추천 목록에서 제외한다.
                        // 진행 중인 수행평가(contest_type & 512)도 함께 제외한다. 키워드가 비어 있으면 모든 대회와 일치하므로 제목 조건은 키워드가 있을 때만 붙인다.
        $noip_title_sql = (isset($OJ_NOIP_KEYWORD) && $OJ_NOIP_KEYWORD) ? "c.title like ? or " : "";
        $noip_params = $noip_title_sql ? array("%$OJ_NOIP_KEYWORD%") : array();
        $noip_problems=array_merge(...mysql_query_cache("select problem_id from contest c left join contest_problem cp on start_time<'$now' and end_time>'$now' and  ($noip_title_sql(c.contest_type & (20|512)) >0) and c.contest_id=cp.contest_id",...$noip_params));
        $noip_problems=array_unique($noip_problems);
                         if(isset($_SESSION[$OJ_NAME."_user_id"])) $user_id=$_SESSION[$OJ_NAME."_user_id"]; else $user_id='guest';
                        // 수행평가 문제(수행평가 문제 목록이나 수행평가 회차에 들어 있는 문제)는 끝난 뒤에도 최근 문제에 보여 주지 않는다.
                        $sql_problems = "select p.problem_id,title,max_in_date from (select problem_id,min(result) best,max(in_date) max_in_date from solution
                                where user_id=? and result>=4 and problem_id>0 group by problem_id ) s inner join problem p on s.problem_id=p.problem_id
                             where s.best>4
                               and not exists (select 1 from assessment_problem ap where ap.problem_id=p.problem_id)
                               and not exists (select 1 from contest_problem cp inner join contest c on c.contest_id=cp.contest_id where cp.problem_id=p.problem_id and (c.contest_type & 512)<>0)
                             order by max_in_date desc  LIMIT 5";
                        $result_problems = mysql_query_cache( $sql_problems ,$user_id);
                        if ( !empty($result_problems) ) {
                            $i = 1;
                foreach ( $result_problems as $row ) {
                if(in_array(strval($row['problem_id']),$noip_problems)) continue;
                                echo "<tr>"."<td>"
                                    ."<a href=\"problem.php?id=".$row["problem_id"]."\">"
                                    .$row["title"]."</a></td>"
                                    ."<td>".substr($row["max_in_date"],5,5)."</td>"."</tr>";
                            }
                        }

                    ?>
                    </tbody>
                </table>
            </div>
            
            <h4 class="ui top attached block header"><i class="ui calendar icon"></i><?php echo $MSG_RECENT_CONTEST ;?></h4>
            <div class="ui bottom attached center aligned segment">
                <table class="ui very basic center aligned table">
                    <thead>
                        <tr>
                            <th><?php echo $MSG_CONTEST_NAME;?></th>
                            <th><?php echo $MSG_START_TIME;?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                        // 최근 생성된 공개 대회 5개를 보여준다. 수행평가(contest_type 9번 비트)는 제외한다.
                        $sql_contests = "select * FROM `contest` where defunct='N' and (contest_type & 512)=0 ORDER BY `contest_id` DESC LIMIT 5";
                        $result_contests = mysql_query_cache( $sql_contests );
                        if ( $result_contests ) {
                            $i = 1;
                            foreach ( $result_contests as $row ) {
                                echo "<tr>"."<td>"
                                    ."<a href=\"contest.php?cid=".$row["contest_id"]."\">"
                                    .$row["title"]."</a></td>"
                                    ."<td>".substr($row["start_time"],5,5)."</td>"."</tr>";
                            }
                        }
                    ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include("template/$OJ_TEMPLATE/footer.php");?>

<?php /*
<?php if(file_exists("image/slide1.jpg")){ ?>
    <script>
        const slides = document.querySelectorAll('.carousel-slide');
        const dots = document.querySelectorAll('.carousel-dot');
        let currentIndex = 0;
        let autoPlayInterval;

        function showSlide(index) {
            slides.forEach((slide, i) => {
                if (i === index) {
                    slide.classList.add('active');
                } else {
                    slide.classList.remove('active');
                }
            });
            dots.forEach((dot, i) => {
                if (i === index) {
                    dot.classList.add('active');
                } else {
                    dot.classList.remove('active');
                }
            });
        }

        function nextSlide() {
            currentIndex = (currentIndex + 1) % slides.length;
            showSlide(currentIndex);
        }

        function prevSlide() {
            currentIndex = (currentIndex - 1 + slides.length) % slides.length;
            showSlide(currentIndex);
        }

        autoPlayInterval = setInterval(nextSlide, 5000); 

        dots.forEach(dot => {
            dot.addEventListener('click', () => {
                const targetIndex = parseInt(dot.dataset.index);
                if (targetIndex!== currentIndex) {
                    currentIndex = targetIndex;
                    showSlide(currentIndex);
                    clearInterval(autoPlayInterval);
                    autoPlayInterval = setInterval(nextSlide, 5000);
                }
            });
        });

        const carousel = document.querySelector('.carousel');
        carousel.addEventListener('mouseenter', () => clearInterval(autoPlayInterval));
        carousel.addEventListener('mouseleave', () => autoPlayInterval = setInterval(nextSlide, 5000));
    </script>
<?php } ?>
*/ ?>

<script src="<?php echo $OJ_CDN_URL.$path_fix."template/$OJ_TEMPLATE"?>/js/echarts.min.js"></script>
        <script type="text/javascript">
            $( function () {
            var all=<?php echo json_encode(array_column($chart_data_all,1))?> ;
            var sub_echarts= echarts.init( $( "#submission" )[0]);
            var maxY=Math.max(all);
            var option = {
            tooltip: {
                trigger: 'axis',
                formatter: '{b0}({a0}): {c0}<br />{b1}({a1}): {c1}'
            },
            legend: {
            data: ['<?php echo $MSG_SUBMIT?>','<?php echo $MSG_AC?>' ]
            },
            xAxis: {
            data: <?php echo json_encode(array_column($chart_data_ac,0))?> 
            ,
            inverse:true
            },
            yAxis: [
                {
                    type: 'value',
                    name: '<?php echo $MSG_SUBMIT?>'
                }
            ],
            series: [
            {
                name: '<?php echo $MSG_SUBMIT?>',
                type: 'bar',
                data: all
                }
            ,
            {
                name: '<?php echo $MSG_AC?>',
                type: 'bar',
                data: <?php echo json_encode(array_column($chart_data_ac,1))?> 
            }]
            };
            sub_echarts.setOption(option);
                } );
        </script>
