<?php
  // 끝난 수행평가에서 점수가 공개되었을 때 학생에게 자기 점수만 보여 주는 화면. contest-check.php에서 불러온다.
  // 필요한 값: $view_title, $gs_score_rows(문제별 배점·자동·수동·최종 점수), $gs_score_total, $gs_score_max(총 배점)
  $gs_word = isset($MSG_ASSESSMENT) ? $MSG_ASSESSMENT : "수행평가";
  $gs_my_score = isset($MSG_ASSESSMENT_MY_SCORE) ? $MSG_ASSESSMENT_MY_SCORE : "My score";
  $show_title = "$gs_my_score - $OJ_NAME";
  include(dirname(__FILE__) . "/header.php");
  $gs_pct = $gs_score_max > 0 ? round($gs_score_total / $gs_score_max * 100) : 0;
  $gs_result_names = array(
    4 => array($MSG_Accepted, "is-ac"), 5 => array($MSG_Presentation_Error, "is-wa"), 6 => array($MSG_Wrong_Answer, "is-wa"),
    7 => array($MSG_Time_Limit_Exceed, "is-tle"), 8 => array($MSG_Memory_Limit_Exceed, "is-tle"), 9 => array($MSG_Output_Limit_Exceed, "is-tle"),
    10 => array($MSG_Runtime_Error, "is-re"), 11 => array($MSG_Compile_Error, "is-re"),
  );
?>
<style>
  .gs-score { max-width: 720px; margin: 32px auto; }
  .gs-score .ui.segment { border-radius: 16px; padding: 28px 28px 24px; }
  .gs-score-head { display: flex; align-items: center; justify-content: space-between; gap: 20px; flex-wrap: wrap; }
  .gs-score-kicker { font-size: 13px; font-weight: 600; color: #4f46e5; margin-bottom: 4px; }
  .gs-score-title { margin: 0; font-size: 1.45em; font-weight: 700; word-break: keep-all; }
  .gs-score-sub { margin: 8px 0 0; color: rgba(0, 0, 0, .55); font-size: 13.5px; word-break: keep-all; }
  .gs-score-total { text-align: right; flex: 0 0 auto; }
  .gs-score-total b { font-size: 2.6em; line-height: 1; font-weight: 800; color: #111827; font-variant-numeric: tabular-nums; }
  .gs-score-total span { color: #6b7280; font-size: 15px; margin-left: 4px; }
  .gs-score-total small { display: block; color: #6b7280; font-size: 12.5px; margin-top: 6px; }
  .gs-score-bar { height: 8px; border-radius: 999px; background: #eef0f4; margin: 22px 0 6px; overflow: hidden; }
  .gs-score-bar i { display: block; height: 100%; border-radius: 999px; background: #4f46e5; }
  .gs-score-bar.is-full i { background: #16a34a; }
  .gs-score-list { margin-top: 18px; border-top: 1px solid #eef0f4; }
  .gs-score-row { display: flex; align-items: center; gap: 12px; padding: 14px 2px; border-bottom: 1px solid #eef0f4; }
  .gs-score-num { flex: 0 0 30px; height: 30px; border-radius: 8px; background: #f3f4f6; color: #374151; font-weight: 700; display: flex; align-items: center; justify-content: center; font-size: 13px; }
  .gs-score-name { flex: 1 1 auto; min-width: 0; }
  .gs-score-name div { font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .gs-score-name small { color: #6b7280; font-size: 12.5px; }
  .gs-result { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 12px; font-weight: 600; background: #f3f4f6; color: #6b7280; margin-right: 6px; }
  .gs-result.is-ac { background: #dcfce7; color: #15803d; }
  .gs-result.is-wa { background: #fee2e2; color: #b91c1c; }
  .gs-result.is-tle { background: #fef3c7; color: #b45309; }
  .gs-result.is-re { background: #ede9fe; color: #6d28d9; }
  .gs-result.is-manual { background: #e0e7ff; color: #4338ca; margin-left: 6px; }
  .gs-score-pt { flex: 0 0 auto; min-width: 72px; text-align: right; font-variant-numeric: tabular-nums; color: #6b7280; font-size: 13px; }
  .gs-score-pt b { font-size: 17px; color: #111827; }
  .gs-score-foot { margin-top: 22px; text-align: center; }
  @media (max-width: 480px) {
    .gs-score { margin: 16px auto; }
    .gs-score .ui.segment { padding: 22px 16px 18px; }
    .gs-score-total { text-align: left; }
    .gs-score-total b { font-size: 2.2em; }
  }
</style>
<div class="gs-score">
  <div class="ui segment">
    <div class="gs-score-head">
      <div>
        <div class="gs-score-kicker"><?php echo $gs_word . " · " . $gs_my_score; ?></div>
        <h2 class="gs-score-title"><?php echo $view_title; ?></h2>
        <p class="gs-score-sub"><?php echo isset($MSG_ASSESSMENT_SCORE_DETAIL) ? $MSG_ASSESSMENT_SCORE_DETAIL : ""; ?></p>
      </div>
      <div class="gs-score-total">
        <b><?php echo intval($gs_score_total); ?></b><span>/ <?php echo intval($gs_score_max); ?></span>
        <small><?php echo (isset($MSG_ASSESSMENT_TOTAL_SCORE) ? $MSG_ASSESSMENT_TOTAL_SCORE : "Total") . " · " . $gs_pct . "%"; ?></small>
      </div>
    </div>
    <div class="gs-score-bar<?php if ($gs_score_max > 0 && $gs_score_total >= $gs_score_max) echo " is-full"; ?>"><i style="width:<?php echo $gs_pct; ?>%"></i></div>
    <div class="gs-score-list">
      <?php foreach ($gs_score_rows as $r) {
        $res = isset($gs_result_names[$r['result']]) ? $gs_result_names[$r['result']] : null;
      ?>
      <div class="gs-score-row">
        <div class="gs-score-num"><?php echo isset($PID[$r['num']]) ? $PID[$r['num']] : $r['num'] + 1; ?></div>
        <div class="gs-score-name">
          <div><?php echo htmlspecialchars($r['title'], ENT_QUOTES, 'UTF-8'); ?></div>
          <small>
            <?php if ($res) { ?><span class="gs-result <?php echo $res[1]; ?>"><?php echo $res[0]; ?></span><?php echo $MSG_SUBMIT . " " . $r['submits'] . "회"; ?>
            <?php } else { ?><span class="gs-result"><?php echo isset($MSG_ASSESSMENT_NOT_SUBMITTED) ? $MSG_ASSESSMENT_NOT_SUBMITTED : "-"; ?></span><?php } ?>
            <?php if ($r['manual'] !== null) { ?><span class="gs-result is-manual"><?php echo isset($MSG_ASSESSMENT_MANUAL_SCORE) ? $MSG_ASSESSMENT_MANUAL_SCORE : "Manual"; ?></span><?php } ?>
          </small>
        </div>
        <div class="gs-score-pt"><b><?php echo $r['score']; ?></b> / <?php echo $r['points']; ?></div>
      </div>
      <?php } ?>
    </div>
    <div class="gs-score-foot">
      <a class="ui button" href="assessment.php"><?php echo isset($MSG_ASSESSMENT_LIST_BACK) ? $MSG_ASSESSMENT_LIST_BACK : $gs_word; ?></a>
    </div>
  </div>
</div>
<?php include(dirname(__FILE__) . "/footer.php"); ?>
