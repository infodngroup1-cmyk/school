<?php
session_start();
require_once 'db.php';

if (empty($_SESSION['parent_verified']) || empty($_SESSION['parent_student_id'])) {
    header("Location: parent-login.php"); exit;
}
$student_id = (int)$_SESSION['parent_student_id'];
$school_id  = (int)($_SESSION['parent_school_id'] ?? 0);

function col_exists($conn, $table, $col) {
    $t = mysqli_real_escape_string($conn, $table);
    $c = mysqli_real_escape_string($conn, $col);
    $r = @mysqli_query($conn, "SHOW COLUMNS FROM `{$t}` LIKE '{$c}'");
    return ($r && mysqli_num_rows($r) > 0);
}
function get_setting($conn,$sid,$k,$d='0'){
    $q = mysqli_prepare($conn,"SELECT setting_value FROM school_settings WHERE school_id=? AND setting_key=? LIMIT 1");
    if(!$q) return $d;
    mysqli_stmt_bind_param($q,"is",$sid,$k);
    mysqli_stmt_execute($q);
    $r = mysqli_fetch_assoc(mysqli_stmt_get_result($q));
    mysqli_stmt_close($q);
    return $r ? $r['setting_value'] : $d;
}
function fmt_m($v){ if($v===null||$v==='') return '-'; $s=number_format((float)$v,1,'.',''); return rtrim(rtrim($s,'0'),'.'); }

$allow_view  = (int)get_setting($conn,$school_id,'allow_parent_view_marks','0') === 1;
$allow_print = (int)get_setting($conn,$school_id,'allow_parent_print','0')      === 1;

if (!$allow_print) {
    http_response_code(403);
    echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Printing blocked</title><style>body{font-family:Inter,sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;background:#f1f5f9;padding:20px}div{max-width:460px;background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:32px;text-align:center;box-shadow:0 20px 45px rgba(15,23,42,.1)}h1{font-family:Poppins,sans-serif;font-size:20px;margin-bottom:8px}p{color:#64748b;line-height:1.6;font-size:14px}a{display:inline-block;margin-top:18px;padding:10px 20px;background:#2563eb;color:#fff;text-decoration:none;border-radius:10px;font-weight:700;font-size:14px}</style></head><body><div><h1>Printing is not allowed</h1><p>Your school has not enabled report card printing for parents. Please contact the school administration.</p><a href="parent-dashboard.php">Back to dashboard</a></div></body></html>';
    exit;
}

$year = trim($_GET['year'] ?? '');
if ($year === '') $year = get_setting($conn,$school_id,'current_academic_year',date('Y').'-'.(date('Y')+1));
$term_view = (int)($_GET['term'] ?? 0);
if ($term_view < 0 || $term_view > 3) $term_view = 0;

/* student */
$st = mysqli_prepare($conn, "SELECT s.*, c.class_name, c.level AS class_level, c.section
    FROM students s LEFT JOIN classes c ON c.id = s.class_id
    WHERE s.id = ? AND s.school_id = ? LIMIT 1");
mysqli_stmt_bind_param($st,"ii",$student_id,$school_id);
mysqli_stmt_execute($st);
$student = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
mysqli_stmt_close($st);
if (!$student) { header("Location: parent-dashboard.php"); exit; }

/* school */
$ss = mysqli_prepare($conn,"SELECT * FROM schools WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($ss,"i",$school_id);
mysqli_stmt_execute($ss);
$school = mysqli_fetch_assoc(mysqli_stmt_get_result($ss)) ?: [];
mysqli_stmt_close($ss);

/* subjects */
$has_components = col_exists($conn,'subject_classes','max_ast');
$subjects = [];
$sql = "SELECT s.id, s.subject_name,
        COALESCE(NULLIF(sc.max_marks,0), NULLIF(s.max_marks,0), 100) AS max_marks,
        ".($has_components?"sc.max_ast, sc.max_cat, sc.max_fat, sc.max_practical":"NULL AS max_ast, NULL AS max_cat, NULL AS max_fat, NULL AS max_practical")."
        FROM subjects s
        INNER JOIN subject_classes sc ON sc.subject_id = s.id AND sc.class_id = ?
        WHERE s.school_id = ? AND s.status = 'active'
        ORDER BY s.subject_name ASC";
$q = mysqli_prepare($conn,$sql);
mysqli_stmt_bind_param($q,"ii",$student['class_id'],$school_id);
mysqli_stmt_execute($q);
$r = mysqli_stmt_get_result($q);
while ($row = mysqli_fetch_assoc($r)) {
    $mx = (float)$row['max_marks'];
    $has = ($row['max_ast']!==null)||($row['max_cat']!==null)||($row['max_fat']!==null)||($row['max_practical']!==null);
    if ($has) {
        $ast=(float)($row['max_ast']??0); $cat=(float)($row['max_cat']??0);
        $fat=(float)($row['max_fat']??0); $prac=(float)($row['max_practical']??0);
        $tot=$ast+$cat+$fat+$prac;
    } else {
        $ast=round($mx*0.20); $cat=round($mx*0.30); $fat=$mx-$ast-$cat; $prac=0; $tot=$mx;
    }
    $row['module'] = ['ast'=>$ast,'cat'=>$cat,'fat'=>$fat,'practical'=>$prac,'tot'=>$tot];
    $subjects[(int)$row['id']] = $row;
}
mysqli_stmt_close($q);

/* marks */
$marks = [];
if ($allow_view) {
    $mq = mysqli_prepare($conn,"SELECT subject_id,term,ast,cat,fat,practical,tot FROM marks
        WHERE school_id=? AND student_id=? AND academic_year=?");
    mysqli_stmt_bind_param($mq,"iis",$school_id,$student_id,$year);
    mysqli_stmt_execute($mq);
    $mr = mysqli_stmt_get_result($mq);
    while ($row = mysqli_fetch_assoc($mr)) $marks[(int)$row['subject_id']][(int)$row['term']] = $row;
    mysqli_stmt_close($mq);
}

/* totals */
$term_max = 0; foreach ($subjects as $s) $term_max += $s['module']['tot'];
$term_total = [1=>0.0,2=>0.0,3=>0.0]; $term_has=[1=>false,2=>false,3=>false];
$annual_total = 0.0; $annual_n = 0;
if ($allow_view) {
    foreach ([1,2,3] as $t) {
        foreach ($subjects as $subid=>$s) {
            if (isset($marks[$subid][$t])) $term_total[$t] += (float)$marks[$subid][$t]['tot'];
        }
        $term_has[$t] = $term_total[$t] > 0;
        if ($term_has[$t]) { $annual_total += $term_total[$t]; $annual_n++; }
    }
}
$annual_pct = ($annual_n>0 && $term_max>0) ? $annual_total/($annual_n*$term_max)*100 : null;
$pass_mark  = (float)get_setting($conn,$school_id,'promotion_pass_mark','50');
$decision   = $annual_pct !== null ? ($annual_pct >= $pass_mark ? 'Promote' : 'Repeat') : '—';

/* rank */
$class_rank = null; $class_size = 0;
if ($allow_view && !empty($student['class_id']) && $annual_n > 0) {
    $rq = mysqli_prepare($conn,"SELECT student_id, SUM(tot) AS ts FROM marks
        WHERE school_id=? AND class_id=? AND academic_year=? GROUP BY student_id ORDER BY ts DESC");
    mysqli_stmt_bind_param($rq,"iis",$school_id,$student['class_id'],$year);
    mysqli_stmt_execute($rq);
    $rr = mysqli_stmt_get_result($rq);
    $pos = 0;
    while ($row = mysqli_fetch_assoc($rr)) {
        $pos++;
        if ((int)$row['student_id']===$student_id) $class_rank = $pos;
        $class_size++;
    }
    mysqli_stmt_close($rq);
}

$full_name = trim(($student['first_name']??'').' '.($student['last_name']??''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Report Card · <?= htmlspecialchars($full_name) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'Inter',sans-serif;background:#e2e8f0;padding:16px;color:#0f172a;-webkit-print-color-adjust:exact;print-color-adjust:exact}
.toolbar{max-width:210mm;margin:0 auto 12px;display:flex;justify-content:flex-end;gap:8px}
.btn{padding:9px 16px;background:#2563eb;color:#fff;border:none;border-radius:9px;font-weight:700;font-size:13px;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:8px}
.btn.ghost{background:#fff;color:#2563eb;border:1.5px solid #cbd5e1}
.page{background:#fff;max-width:210mm;margin:0 auto;padding:10mm;border:1px solid #94a3b8;border-radius:6px;box-shadow:0 8px 26px rgba(15,23,42,.12);font-size:10.5px;line-height:1.4}
.hdr{display:grid;grid-template-columns:1fr auto 1fr;gap:12px;align-items:center;padding-bottom:10px;border-bottom:3px solid #123a6b}
.gov{font-size:8.5px;font-weight:600;text-transform:uppercase;line-height:1.55;color:#475569}
.gov b{display:block;font-size:10px;color:#123a6b;letter-spacing:.3px}
.ttl{text-align:center;background:#123a6b;color:#fff;padding:8px 26px;border-radius:6px;font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.6px}
.ttl small{display:block;font-size:8px;opacity:.85;margin-top:2px;text-transform:none;font-weight:600}
.photo{justify-self:end;width:60px;height:72px;border:1.5px solid #94a3b8;border-radius:5px;background:#f1f5f9;display:flex;align-items:center;justify-content:center;color:#94a3b8;font-size:26px;overflow:hidden}
.photo img{width:100%;height:100%;object-fit:cover}
.info{display:grid;grid-template-columns:1.4fr 1fr;margin-top:10px;border:1px solid #cbd5e1;border-radius:5px;overflow:hidden;font-size:9.5px}
.info .cell{padding:6px 10px;border-bottom:1px solid #e2e8f0}
.info .cell:nth-child(odd){background:#f8fafc}
.info .cell:nth-last-child(-n+2){border-bottom:none}
.info .k{display:block;font-size:7.5px;font-weight:800;text-transform:uppercase;letter-spacing:.5px;color:#64748b;margin-bottom:1px}
.info .v{font-weight:700}
table{width:100%;border-collapse:collapse;margin-top:10px;text-align:center;font-size:9px}
table th,table td{border:1px solid #94a3b8;padding:3px 2px}
table th{background:#123a6b;color:#fff;font-size:8.5px;text-transform:uppercase;letter-spacing:.3px;font-weight:800}
table th.term{background:#1d4ed8}
table th.subj{text-align:left;padding-left:7px}
table th.annual{background:#0f2e5c}
table td.left{text-align:left;padding-left:7px;font-weight:700;max-width:170px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
table td.tot{font-weight:800;background:#eef2ff;color:#1e3a8a}
table td.annual{font-weight:800;background:#e0e7ff;color:#1e3a8a}
table tr.subjmax td{background:#f1f5f9;font-size:7.8px;font-style:italic;font-weight:700;color:#475569;padding:2px}
table tr.subjmax td.left{font-style:normal;font-weight:800;text-transform:uppercase;font-size:7.6px;letter-spacing:.3px}
table tr.sum td{background:#f8fafc;font-weight:800;color:#123a6b;font-size:9px}
table tr.sum td.left{background:#e2e8f0;color:#0f172a}
table tr.sum td.blank{background:#fff}
.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:6px;margin-top:8px}
.stat{display:flex;align-items:center;justify-content:space-between;padding:5px 9px;border:1px solid #cbd5e1;border-radius:5px;background:#f8fafc;font-size:8.5px}
.stat .lbl{font-weight:800;text-transform:uppercase;letter-spacing:.4px;color:#64748b;font-size:7.8px}
.stat .val{font-weight:800;color:#123a6b;font-size:10px}
.stat.hi{background:#dbeafe;border-color:#93c5fd}
.abbr{margin-top:8px;padding:5px 9px;border:1px solid #e2e8f0;border-radius:5px;background:#f8fafc;font-size:8px;color:#475569;line-height:1.6}
.abbr b{color:#123a6b}
.foot{display:grid;grid-template-columns:1.3fr 1fr 1fr 1.3fr;gap:7px;margin-top:8px}
.box{border:1px solid #94a3b8;border-radius:5px;overflow:hidden;min-height:68px;display:flex;flex-direction:column}
.box .bt{background:#123a6b;color:#fff;font-size:8px;font-weight:800;text-transform:uppercase;letter-spacing:.5px;text-align:center;padding:3px 4px}
.box .bb{flex:1;padding:6px 8px;display:flex;flex-direction:column;justify-content:center}
.dec{text-align:center;font-size:14px;font-weight:800;color:#123a6b;padding:8px 0}
.sign{margin-top:auto;border-top:1px dashed #94a3b8;padding-top:3px;font-size:7.8px;color:#64748b;text-align:center}
.head-nm{text-align:center;font-weight:800;font-size:10px;margin-bottom:6px}
.lock{background:#fff7ed;border:1px dashed #f59e0b;border-radius:6px;padding:16px;text-align:center;color:#92400e;font-size:11px;font-weight:700;margin-top:10px}
@media print{body{background:#fff;padding:0}.page{border:none;box-shadow:none;border-radius:0;max-width:none;padding:0}.toolbar{display:none!important}}
@page{size:A4 portrait;margin:6mm}
</style>
</head>
<body>

<div class="toolbar">
    <a href="parent-dashboard.php" class="btn ghost">← Back</a>
    <button class="btn" onclick="window.print()">🖨 Print</button>
</div>

<div class="page">

    <div class="hdr">
        <div class="gov">
            <b>Republic of Rwanda</b>
            Ministry of Education<br>
            <?php if(!empty($school['district'])): ?>District: <?= htmlspecialchars($school['district']) ?><br><?php endif; ?>
            <?= htmlspecialchars($school['name'] ?? 'School') ?><br>
            <?php if(!empty($school['school_code'])): ?>Code: <?= htmlspecialchars($school['school_code']) ?><?php endif; ?>
        </div>
        <div class="ttl">
            Student Report Card
            <small><?= htmlspecialchars($student['class_level'] ?? 'Academic') ?></small>
        </div>
        <div class="photo">
            <?php if (!empty($student['avatar'])): ?>
                <img src="<?= htmlspecialchars($student['avatar']) ?>" alt="">
            <?php else: ?>👤<?php endif; ?>
        </div>
    </div>

    <div class="info">
        <div class="cell"><span class="k">Student Names</span><span class="v"><?= htmlspecialchars(strtoupper($full_name)) ?></span></div>
        <div class="cell"><span class="k">Registration ID</span><span class="v"><?= htmlspecialchars($student['student_code'] ?: 'N/A') ?></span></div>
        <div class="cell"><span class="k">Class / Combination</span><span class="v"><?= htmlspecialchars($student['class_name'] ?: '—') ?><?= !empty($student['section']) ? ' · '.htmlspecialchars($student['section']) : '' ?></span></div>
        <div class="cell"><span class="k">Academic Year</span><span class="v"><?= htmlspecialchars($year) ?></span></div>
    </div>

    <?php if (!$allow_view): ?>
        <div class="lock">🔒 Marks are hidden by the school. Only subjects are shown on this report.</div>
        <table style="margin-top:10px">
            <thead><tr><th class="subj">Subject</th><th>AST</th><th>CAT</th><th>FAT</th><th>PR</th><th>TOT</th></tr></thead>
            <tbody>
                <?php foreach ($subjects as $s): ?>
                    <tr><td class="left"><?= htmlspecialchars($s['subject_name']) ?></td>
                        <td><?= fmt_m($s['module']['ast']) ?></td>
                        <td><?= fmt_m($s['module']['cat']) ?></td>
                        <td><?= fmt_m($s['module']['fat']) ?></td>
                        <td><?= fmt_m($s['module']['practical']) ?></td>
                        <td class="tot"><?= fmt_m($s['module']['tot']) ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>

        <table>
            <thead>
                <tr>
                    <th class="subj" rowspan="2">Subject</th>
                    <th class="term" colspan="5">Term 1</th>
                    <th class="term" colspan="5">Term 2</th>
                    <th class="term" colspan="5">Term 3</th>
                    <th class="annual" rowspan="2">Annual</th>
                </tr>
                <tr>
                    <?php for($i=0;$i<3;$i++): ?>
                        <th>AST</th><th>CAT</th><th>FAT</th><th>PR</th><th>TOT</th>
                    <?php endfor; ?>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($subjects as $subid=>$s):
                $m = $s['module'];
                $row_tot=0; $row_n=0;
                foreach([1,2,3] as $t){ if(isset($marks[$subid][$t])){ $row_tot += (float)$marks[$subid][$t]['tot']; $row_n++; } }
                $row_avg = $row_n>0 ? $row_tot/$row_n : null;
            ?>
                <tr>
                    <td class="left"><?= htmlspecialchars($s['subject_name']) ?></td>
                    <?php foreach([1,2,3] as $t):
                        $mm = $marks[$subid][$t] ?? null;
                        if ($mm): ?>
                            <td><?= fmt_m($mm['ast']) ?></td>
                            <td><?= fmt_m($mm['cat']) ?></td>
                            <td><?= fmt_m($mm['fat']) ?></td>
                            <td><?= fmt_m($mm['practical']) ?></td>
                            <td class="tot"><?= fmt_m($mm['tot']) ?></td>
                        <?php else: ?>
                            <td>-</td><td>-</td><td>-</td><td>-</td><td class="tot">-</td>
                        <?php endif;
                    endforeach; ?>
                    <td class="annual"><?= $row_avg!==null ? fmt_m($row_avg) : '-' ?></td>
                </tr>
                <tr class="subjmax">
                    <td class="left">Max</td>
                    <?php for($i=0;$i<3;$i++): ?>
                        <td><?= fmt_m($m['ast']) ?></td>
                        <td><?= fmt_m($m['cat']) ?></td>
                        <td><?= fmt_m($m['fat']) ?></td>
                        <td><?= fmt_m($m['practical']) ?></td>
                        <td><?= fmt_m($m['tot']) ?></td>
                    <?php endfor; ?>
                    <td><?= fmt_m($m['tot']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="sum">
                    <td class="left">TOTAL</td>
                    <?php foreach([1,2,3] as $t): ?>
                        <td class="blank" colspan="4"></td>
                        <td><?= $term_has[$t] ? fmt_m($term_total[$t]) : '-' ?></td>
                    <?php endforeach; ?>
                    <td class="annual"><?= $annual_n>0 ? fmt_m($annual_total) : '-' ?></td>
                </tr>
                <tr class="sum">
                    <td class="left">PERCENTAGE</td>
                    <?php foreach([1,2,3] as $t): ?>
                        <td class="blank" colspan="4"></td>
                        <td><?= $term_has[$t] && $term_max>0 ? number_format($term_total[$t]/$term_max*100,1).'%' : '-' ?></td>
                    <?php endforeach; ?>
                    <td class="annual"><?= $annual_pct!==null ? number_format($annual_pct,1).'%' : '-' ?></td>
                </tr>
                <tr class="sum">
                    <td class="left">POSITION</td>
                    <?php foreach([1,2,3] as $t): ?>
                        <td class="blank" colspan="4"></td>
                        <td><?= $class_rank ? $class_rank.' / '.$class_size : '-' ?></td>
                    <?php endforeach; ?>
                    <td class="annual"><?= $class_rank ? $class_rank.' / '.$class_size : '-' ?></td>
                </tr>
            </tfoot>
        </table>

        <div class="stats">
            <div class="stat"><span class="lbl">Subjects</span><span class="val"><?= count($subjects) ?></span></div>
            <div class="stat"><span class="lbl">Terms with data</span><span class="val"><?= $annual_n ?>/3</span></div>
            <div class="stat"><span class="lbl">Annual %</span><span class="val"><?= $annual_pct!==null ? number_format($annual_pct,1).'%' : '-' ?></span></div>
            <div class="stat hi"><span class="lbl">Decision</span><span class="val"><?= htmlspecialchars($decision) ?></span></div>
        </div>

    <?php endif; ?>

    <div class="abbr">
        <b>AST</b>: Assignment Test &nbsp;·&nbsp;
        <b>CAT</b>: Continuous Assessment &nbsp;·&nbsp;
        <b>FAT</b>: Final Assessment Test &nbsp;·&nbsp;
        <b>PR</b>: Practical &nbsp;·&nbsp;
        <b>TOT</b>: Total &nbsp;·&nbsp;
        <b>Pass mark</b>: <?= fmt_m($pass_mark) ?>%
    </div>

    <div class="foot">
        <div class="box">
            <div class="bt">Final Decision</div>
            <div class="bb"><div class="dec"><?= htmlspecialchars($decision) ?></div></div>
        </div>
        <div class="box">
            <div class="bt">Class Teacher</div>
            <div class="bb"><div class="sign" style="width:100%">Signature</div></div>
        </div>
        <div class="box">
            <div class="bt">Parent / Guardian</div>
            <div class="bb"><div class="sign" style="width:100%">Signature</div></div>
        </div>
        <div class="box">
            <div class="bt">Head Teacher</div>
            <div class="bb">
                <div class="head-nm"><?= htmlspecialchars($school['admin_name'] ?? 'Head Teacher') ?></div>
                <div class="sign">Signature &amp; stamp</div>
            </div>
        </div>
    </div>

</div>
</body>
</html>