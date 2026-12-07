<?php
if(session_status()===PHP_SESSION_NONE) session_start();
if(empty($_SESSION['admin'])){header('Location: adminlogin.php');exit;}
require_once __DIR__.'/connection.php';
require_once __DIR__.'/payment_helpers.php';
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$con->set_charset('utf8mb4');
date_default_timezone_set('Asia/Kolkata');
$con->query("SET time_zone = '+05:30'");
payDb($con);
require_once __DIR__.'/../CLIENT/booking_refunds.php';
if(isset($_GET['refresh_refunds'])) { $r=$con->query("SELECT DISTINCT email FROM booking WHERE refund_status IN ('pending','submitting')");foreach($r as $row)refreshCustomerRefunds($con,$row['email']); }

function incEsc($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function money($v){return '₹'.number_format((float)$v,2);}
function validDay($v){$d=DateTime::createFromFormat('!Y-m-d',$v);return $d && $d->format('Y-m-d')===$v;}
$today=date('Y-m-d');$yesterday=date('Y-m-d',strtotime('-1 day'));$month=date('Y-m-01');
$from=(string)($_GET['from']??$month);$to=(string)($_GET['to']??$today);$warning='';
if(!validDay($from)||!validDay($to)||$from>$to){$warning='Invalid date range. Showing current month.';$from=$month;$to=$today;}
$end=date('Y-m-d',strtotime($to.' +1 day'));
$base=" FROM (SELECT p.paid_at AS event_at, CASE WHEN p.method='cash' THEN 'cash' ELSE 'online' END AS method_name, GREATEST(0,o.subtotal-o.advance_deduction) AS amount, 1 AS bills FROM restaurant_order_payments p JOIN restaurant_orders o ON o.id=p.order_id WHERE p.status='paid' AND o.status='paid' AND p.paid_at IS NOT NULL UNION ALL SELECT advance_paid_at,'online',advance_amount,0 FROM booking WHERE advance_paid_at IS NOT NULL AND razorpay_payment_id IS NOT NULL UNION ALL SELECT refunded_at,'online',-refund_amount,0 FROM booking WHERE refund_status='processed' AND refunded_at IS NOT NULL) ledger WHERE 1=1 ";
$s=$con->prepare("SELECT COALESCE(SUM(CASE WHEN DATE(event_at)=? THEN amount ELSE 0 END),0) today_total,COALESCE(SUM(CASE WHEN DATE(event_at)=? THEN amount ELSE 0 END),0) yesterday_total,COALESCE(SUM(CASE WHEN DATE(event_at) BETWEEN ? AND ? THEN amount ELSE 0 END),0) month_total,COALESCE(SUM(amount),0) all_total $base");$s->bind_param('ssss',$today,$yesterday,$month,$today);$s->execute();$stats=$s->get_result()->fetch_assoc();$s->close();
$s=$con->prepare("SELECT method_name,SUM(amount) amount $base AND DATE(event_at)=? GROUP BY method_name");$s->bind_param('s',$today);$s->execute();$methodTotals=['cash'=>0,'online'=>0];foreach($s->get_result() as $m)$methodTotals[$m['method_name']]=$m['amount'];$s->close();$methods=[];foreach($methodTotals as $name=>$amount)$methods[]=['method_name'=>$name,'amount'=>$amount];
$s=$con->prepare("SELECT DATE(event_at) day,SUM(bills) bills,SUM(CASE WHEN method_name='cash' THEN amount ELSE 0 END) cash,SUM(CASE WHEN method_name='online' THEN amount ELSE 0 END) online,SUM(amount) total $base AND event_at>=? AND event_at<? GROUP BY DATE(event_at) ORDER BY day DESC");$s->bind_param('ss',$from,$end);$s->execute();$rows=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s->close();
$total=array_sum(array_column($rows,'total'));$cash=array_sum(array_column($rows,'cash'));$online=array_sum(array_column($rows,'online'));$bills=array_sum(array_column($rows,'bills'));
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Income & Revenue | Hotel Miramar</title><link rel="stylesheet" href="pagecss/income.css?v=<?=filemtime(__DIR__.'/pagecss/income.css')?>"></head><body>
<?php if(is_file(__DIR__.'/header.php'))include __DIR__.'/header.php';?>
<main class="income-page"><div class="inc-heading"><div><small>HOTEL MIRAMAR · MANAGEMENT</small><h1>Income & Revenue</h1><p>Track bill payments, booking advances and processed refunds.</p></div><span><?=incEsc(date('d M Y'))?> · IST</span></div>
<div class="inc-cards"><?php foreach(['Today’s Income'=>'today_total','Yesterday’s Income'=>'yesterday_total','Monthly Income'=>'month_total','Total Income'=>'all_total'] as $label=>$key):?><section><span><?=incEsc($label)?></span><strong><?=money($stats[$key])?></strong></section><?php endforeach;?></div>
<section class="inc-panel"><h2>Today's Payment Breakdown</h2><?php if(!$methods):?><p>No completed payments today.</p><?php endif;?><?php foreach($methods as $m):?><div class="inc-method"><div><span><?=incEsc(ucwords(str_replace('_',' ',$m['method_name'])))?></span><b><?=money($m['amount'])?></b></div><div class="inc-track"><span style="width:<?=max(0,min(100,100*(float)$m['amount']/max(1,(float)$stats['today_total'])))?>%"></span></div></div><?php endforeach;?></section>
<section class="inc-panel"><h2>Daily Income Report</h2><p><a href="income.php?refresh_refunds=1">Refresh Razorpay refund statuses</a></p><?php if($warning):?><p><?=incEsc($warning)?></p><?php endif;?><form method="get" class="inc-filter"><label>From Date<input type="date" name="from" value="<?=incEsc($from)?>" required></label><label>To Date<input type="date" name="to" value="<?=incEsc($to)?>" required></label><button type="submit">Show Report</button><a href="income.php">Reset</a></form><div class="inc-scroll"><table><thead><tr><th>Date</th><th>Paid Bills</th><th>Cash</th><th>Online</th><th>Total Income</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?=incEsc(date('d M Y',strtotime($r['day'])))?></td><td><?=(int)$r['bills']?></td><td><?=money($r['cash'])?></td><td><?=money($r['online'])?></td><td><?=money($r['total'])?></td></tr><?php endforeach;?><?php if(!$rows):?><tr><td colspan="5">No paid bills in this period.</td></tr><?php endif;?></tbody><tfoot><tr><th>Selected Period</th><th><?=$bills?></th><th><?=money($cash)?></th><th><?=money($online)?></th><th><?=money($total)?></th></tr></tfoot></table></div><p class="inc-note">Online income includes booking advances minus processed refunds on their recorded dates.</p></section></main></body></html>
